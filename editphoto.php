<?php
/**
 * Pont Pont Handbag Shop - Bag Photo Extractor Studio (editphoto.php)
 * Supports BOTH:
 *   Method 1: PHP Backend + Cloud Prompt-Based Segmentation API (Google Gemini 2.5 Flash / fal.ai EVF-SAM / Replicate Grounded-SAM / remove.bg)
 *   Method 2: Browser-Side Free AI (Transformers.js Object Detection for Handbags + RMBG-1.4 Segmentation + Interactive Refinement)
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/ai_helper.php';

$SESSION_COOKIE_NAME = 'pontpont_session';

function editphotoVerifySessionToken($token) {
    if (!$token || !is_string($token)) return null;
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;
    list($userId, $timestamp, $sig) = $parts;
    $time = (int)$timestamp;
    $now = time();
    if ($now - $time > 604800 || $time > $now + 300) {
        return null;
    }
    $payload = $userId . '.' . $timestamp;
    $expectedSig = hash_hmac('sha256', $payload, APP_SECRET_KEY);
    return hash_equals($expectedSig, $sig) ? $userId : null;
}

function editphotoGetAdminUser($pdo) {
    global $SESSION_COOKIE_NAME;
    $token = $_COOKIE[$SESSION_COOKIE_NAME] ?? null;
    $userId = editphotoVerifySessionToken($token);
    if (!$userId) return null;
    $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($u && in_array($u['role'], ['admin', 'sale_admin'], true)) {
        return $u;
    }
    return null;
}

function editphotoLoadSettings($pdo) {
    $out = [
        'editphoto_provider' => 'gemini_seg',
        'editphoto_prompt' => 'handbag, purse, bag',
        'editphoto_replicate_version' => 'ee871c19efb1941f55f66a3d7d960428c8a5afcb77449547fe8e5a3ab9ebc21c',
        'editphoto_api_key' => '',
        'chatbot_gemini_api_key' => '',
    ];
    try {
        $stmt = $pdo->query("SELECT `key`, `value` FROM settings WHERE `key` IN ('editphoto_provider', 'editphoto_prompt', 'editphoto_replicate_version', 'editphoto_api_key')");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $out[$row['key']] = (string)$row['value'];
        }
    } catch (\Throwable $e) {}
    try {
        $cStmt = $pdo->query("SELECT provider, apiKey FROM chatbot_config WHERE id = 1 LIMIT 1");
        $cRow = $cStmt->fetch(PDO::FETCH_ASSOC);
        if ($cRow && ($cRow['provider'] ?? '') === 'gemini' && !empty($cRow['apiKey'])) {
            $out['chatbot_gemini_api_key'] = trim((string)$cRow['apiKey']);
        }
    } catch (\Throwable $e) {}
    return $out;
}

function editphotoJsonResponse($payload, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function editphotoSaveSetting($pdo, $key, $value) {
    $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = ?");
    $stmt->execute([$key, $value, $value]);
}

function editphotoCallGeminiWithFallback($apiKey, $payload, $modelsToTry, $discoveryKeyword = 'flash', $timeout = 45) {
    $callModel = function ($modelId) use ($apiKey, $payload, $timeout) {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($modelId) . ':generateContent?key=' . urlencode($apiKey);
        return makeHttpRequest($url, 'POST', [
            'Content-Type' => 'application/json',
            'x-goog-api-key' => $apiKey,
        ], json_encode($payload), $timeout);
    };

    $lastHttpStatus = 502;
    $lastErrMsg = '';
    $priorityStatus = 0;
    $priorityErr = '';
    $attemptSummary = [];

    foreach ($modelsToTry as $tryModel) {
        $tryRes = $callModel($tryModel);
        $tryJson = json_decode((string)$tryRes['body'], true);
        if ($tryRes['status'] >= 200 && $tryRes['status'] < 300 && is_array($tryJson)) {
            return ['ok' => true, 'data' => $tryJson, 'model' => $tryModel];
        }
        $lastHttpStatus = (int)$tryRes['status'];
        $lastErrMsg = is_array($tryJson) ? ($tryJson['error']['message'] ?? '') : substr((string)$tryRes['body'], 0, 220);
        $attemptSummary[] = $tryModel . ' (HTTP ' . $lastHttpStatus . ')';
        // Preserve the first non-404 error (e.g., 429 quota/billing or 400/403) so later 404s don't hide it
        if ($lastHttpStatus !== 404 && $priorityStatus === 0) {
            $priorityStatus = $lastHttpStatus;
            $priorityErr = $tryModel . ': ' . $lastErrMsg;
        }
        // Stop early on auth/invalid-key errors
        if (in_array($lastHttpStatus, [400, 401, 403], true)
            && stripos($lastErrMsg, 'schema') === false
            && stripos($lastErrMsg, 'thinking') === false
            && stripos($lastErrMsg, 'responseModalities') === false
            && stripos($lastErrMsg, 'not supported') === false) {
            break;
        }
    }

    $keywords = is_array($discoveryKeyword) ? $discoveryKeyword : ($discoveryKeyword !== '' ? [$discoveryKeyword] : []);
    $discoveredNames = [];
    if (!empty($keywords) && $priorityStatus === 0) {
        $listUrl = 'https://generativelanguage.googleapis.com/v1beta/models?key=' . urlencode($apiKey);
        $listRes = makeHttpRequest($listUrl, 'GET', ['x-goog-api-key' => $apiKey], null, 15);
        $listJson = json_decode((string)$listRes['body'], true);
        if (!empty($listJson['models']) && is_array($listJson['models'])) {
            foreach ($listJson['models'] as $mInfo) {
                $mName = str_replace('models/', '', (string)($mInfo['name'] ?? ''));
                $methods = $mInfo['supportedGenerationMethods'] ?? [];
                if (!$mName || !in_array('generateContent', $methods, true)) {
                    continue;
                }
                $matched = false;
                foreach ($keywords as $kw) {
                    if ($kw !== '' && stripos($mName, $kw) !== false) {
                        $matched = true;
                        break;
                    }
                }
                if ($matched) {
                    $discoveredNames[] = $mName;
                    if (!in_array($mName, $modelsToTry, true)) {
                        $tryRes = $callModel($mName);
                        $tryJson = json_decode((string)$tryRes['body'], true);
                        if ($tryRes['status'] >= 200 && $tryRes['status'] < 300 && is_array($tryJson)) {
                            return ['ok' => true, 'data' => $tryJson, 'model' => $mName];
                        }
                        $dStatus = (int)$tryRes['status'];
                        $dMsg = is_array($tryJson) ? ($tryJson['error']['message'] ?? '') : substr((string)$tryRes['body'], 0, 180);
                        if ($dStatus !== 404 && $priorityStatus === 0) {
                            $priorityStatus = $dStatus;
                            $priorityErr = $mName . ': ' . $dMsg;
                        }
                    }
                }
            }
        }
    }

    $finalStatus = $priorityStatus ?: ($lastHttpStatus ?: 502);
    $finalErr = $priorityErr ?: ($lastErrMsg ?: 'No compatible Gemini model responded.');
    if (!$priorityErr && !empty($discoveredNames)) {
        $finalErr .= ' [Available matching models: ' . implode(', ', array_slice($discoveredNames, 0, 8)) . ']';
    } elseif (!$priorityErr && !empty($keywords)) {
        $finalErr .= ' [No active image-generation model found in ListModels for this API key — check Paid Billing or use "Google Gemini (Detect Bag + Transparent Cutout)". Tried: ' . implode(', ', $attemptSummary) . ']';
    }

    return [
        'ok' => false,
        'status' => $finalStatus,
        'error' => $finalErr,
    ];
}

function editphotoFetchBinaryFromUrl($url) {
    if (!isSafeExternalUrl($url)) {
        return ['ok' => false, 'error' => 'Unsafe external URL blocked.'];
    }
    $res = makeHttpRequest($url, 'GET', [], null, 35);
    if ($res['status'] < 200 || $res['status'] >= 300 || empty($res['body'])) {
        return ['ok' => false, 'error' => 'Failed downloading generated mask/image (HTTP ' . $res['status'] . ').'];
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_buffer($finfo, $res['body']) : 'image/png';
    if ($finfo) finfo_close($finfo);
    if (!in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
        $mime = 'image/png';
    }
    return [
        'ok' => true,
        'binary' => $res['body'],
        'dataUrl' => 'data:' . $mime . ';base64,' . base64_encode($res['body']),
    ];
}

/**
 * Optional PHP GD server-side mask application (keeps transparency cleanly when GD is available).
 */
function editphotoApplyMaskPhpGd($sourceDataUrl, $maskBinary) {
    if (!function_exists('imagecreatefromstring') || !function_exists('imagealphablending')) {
        return null;
    }
    if (!preg_match('/^data:image\/[a-zA-Z0-9]+;base64,(.+)$/s', $sourceDataUrl, $m)) {
        return null;
    }
    $srcBin = base64_decode($m[1], true);
    if ($srcBin === false) return null;

    $srcImg = @imagecreatefromstring($srcBin);
    $maskImg = @imagecreatefromstring($maskBinary);
    if (!$srcImg || !$maskImg) {
        if ($srcImg) imagedestroy($srcImg);
        if ($maskImg) imagedestroy($maskImg);
        return null;
    }

    $w = imagesx($srcImg);
    $h = imagesy($srcImg);
    $mw = imagesx($maskImg);
    $mh = imagesy($maskImg);

    $resizedMask = imagecreatetruecolor($w, $h);
    imagecopyresampled($resizedMask, $maskImg, 0, 0, 0, 0, $w, $h, $mw, $mh);

    $outImg = imagecreatetruecolor($w, $h);
    imagealphablending($outImg, false);
    imagesavealpha($outImg, true);
    $transparent = imagecolorallocatealpha($outImg, 0, 0, 0, 127);
    imagefilledrectangle($outImg, 0, 0, $w, $h, $transparent);

    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $rgb = imagecolorat($srcImg, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;

            $mRgb = imagecolorat($resizedMask, $x, $y);
            $mr = ($mRgb >> 16) & 0xFF;
            $mg = ($mRgb >> 8) & 0xFF;
            $mb = $mRgb & 0xFF;
            $lum = ($mr + $mg + $mb) / 3; // 0 (black/bg) .. 255 (white/bag)
            $alpha = (int)round(127 - ($lum / 255) * 127);
            $alpha = max(0, min(127, $alpha));

            $col = imagecolorallocatealpha($outImg, $r, $g, $b, $alpha);
            imagesetpixel($outImg, $x, $y, $col);
        }
    }

    ob_start();
    imagepng($outImg);
    $pngData = ob_get_clean();

    imagedestroy($srcImg);
    imagedestroy($maskImg);
    imagedestroy($resizedMask);
    imagedestroy($outImg);

    return $pngData ? ('data:image/png;base64,' . base64_encode($pngData)) : null;
}

try {
    $pdo = getDb();
    $pdo->query("SELECT 1 FROM users LIMIT 1");
} catch (Exception $e) {
    header("Location: install.php");
    exit;
}

$adminUser = editphotoGetAdminUser($pdo);
$savedSettings = editphotoLoadSettings($pdo);

// =========================================================================
// PHP BACKEND API ENDPOINTS (Method 1 & Config)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['api'])) {
    if (!$adminUser) {
        editphotoJsonResponse(['ok' => false, 'error' => 'Admin authentication required. Please log in first.'], 401);
    }

    $rawBody = file_get_contents('php://input');
    $body = json_decode($rawBody ?: '{}', true);
    if (!is_array($body)) {
        editphotoJsonResponse(['ok' => false, 'error' => 'Invalid JSON payload.'], 400);
    }

    $action = trim((string)($body['action'] ?? ''));

    if ($action === 'SAVE_CLOUD_CONFIG') {
        if ($adminUser['role'] !== 'admin') {
            editphotoJsonResponse(['ok' => false, 'error' => 'Main Admin permission required to save API keys.'], 403);
        }
        $provider = trim((string)($body['provider'] ?? 'gemini_seg'));
        if (!in_array($provider, ['gemini_seg', 'gemini_generate', 'fal_evf_sam', 'replicate_grounded_sam', 'removebg_product'], true)) {
            $provider = 'gemini_seg';
        }
        $prompt = trim((string)($body['prompt'] ?? 'handbag, purse, bag'));
        $repVer = trim((string)($body['replicateVersion'] ?? 'ee871c19efb1941f55f66a3d7d960428c8a5afcb77449547fe8e5a3ab9ebc21c'));
        $apiKey = trim((string)($body['apiKey'] ?? ''));

        editphotoSaveSetting($pdo, 'editphoto_provider', $provider);
        editphotoSaveSetting($pdo, 'editphoto_prompt', $prompt ?: 'handbag, purse, bag');
        if ($repVer !== '') {
            editphotoSaveSetting($pdo, 'editphoto_replicate_version', $repVer);
        }
        if ($apiKey !== '') {
            editphotoSaveSetting($pdo, 'editphoto_api_key', $apiKey);
        }

        $isGeminiProv = in_array($provider, ['gemini_seg', 'gemini_generate'], true);
        editphotoJsonResponse([
            'ok' => true,
            'hasApiKey' => ($apiKey !== '' || !empty($savedSettings['editphoto_api_key']) || ($isGeminiProv && !empty($savedSettings['chatbot_gemini_api_key']))),
            'provider' => $provider,
        ]);
    }

    if ($action === 'CLOUD_SEGMENT') {
        $provider = trim((string)($body['provider'] ?? $savedSettings['editphoto_provider']));
        if (!in_array($provider, ['gemini_seg', 'gemini_generate', 'fal_evf_sam', 'replicate_grounded_sam', 'removebg_product'], true)) {
            $provider = 'gemini_seg';
        }
        $prompt = trim((string)($body['prompt'] ?? $savedSettings['editphoto_prompt'])) ?: 'handbag, purse, bag';
        $repVersion = trim((string)($body['replicateVersion'] ?? $savedSettings['editphoto_replicate_version'])) ?: 'ee871c19efb1941f55f66a3d7d960428c8a5afcb77449547fe8e5a3ab9ebc21c';
        $inlineKey = trim((string)($body['apiKey'] ?? ''));
        $savedKey = trim((string)$savedSettings['editphoto_api_key']);
        $botGeminiKey = trim((string)($savedSettings['chatbot_gemini_api_key'] ?? ''));
        $savedIsGemini = in_array($savedSettings['editphoto_provider'], ['gemini_seg', 'gemini_generate'], true);
        if ($inlineKey !== '') {
            $apiKey = $inlineKey;
        } elseif (in_array($provider, ['gemini_seg', 'gemini_generate'], true)) {
            $apiKey = ($savedIsGemini && $savedKey !== '') ? $savedKey : $botGeminiKey;
        } else {
            $apiKey = $savedKey;
        }
        $imageData = trim((string)($body['imageData'] ?? ''));

        if ($apiKey === '') {
            editphotoJsonResponse(['ok' => false, 'error' => 'API Key ထည့်သွင်းပေးပါ (သို့မဟုတ် Save Key လုပ်ထားပါ)။'], 400);
        }
        if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,([A-Za-z0-9+\/=]+)$/s', $imageData, $imgMatch)) {
            editphotoJsonResponse(['ok' => false, 'error' => 'Invalid image data format.'], 400);
        }
        if (strlen($imageData) > 10 * 1024 * 1024) {
            editphotoJsonResponse(['ok' => false, 'error' => 'Image payload is too large (max ~7MB).'], 400);
        }

        // Provider 0A: Google Gemini (3.5 Flash-Lite / active Flash -> Bag Bounding Box Detection -> Browser RMBG-1.4 Transparent PNG)
        if ($provider === 'gemini_seg') {
            $mime = 'image/' . ($imgMatch[1] === 'jpg' ? 'jpeg' : strtolower($imgMatch[1]));
            $detPrompt = "Detect ONLY the {$prompt} in this image (exclude human hands, arms, body, person, clothing, shoes, and background furniture). Output a JSON list where each item has \"box_2d\" as [ymin, xmin, ymax, xmax] integers normalized to 0-1000 tightly wrapping the bag itself, and \"label\".";
            $payload = [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            [
                                'inline_data' => [
                                    'mime_type' => $mime,
                                    'data' => $imgMatch[2],
                                ],
                            ],
                            ['text' => $detPrompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.1,
                    'responseMimeType' => 'application/json',
                    'responseSchema' => [
                        'type' => 'ARRAY',
                        'items' => [
                            'type' => 'OBJECT',
                            'properties' => [
                                'box_2d' => [
                                    'type' => 'ARRAY',
                                    'items' => ['type' => 'INTEGER'],
                                ],
                                'label' => ['type' => 'STRING'],
                            ],
                            'required' => ['box_2d', 'label'],
                        ],
                    ],
                ],
            ];

            $gRes = editphotoCallGeminiWithFallback($apiKey, $payload, [
                'gemini-3.5-flash-lite',
                'gemini-flash-lite-latest',
                'gemini-3-flash-preview',
                'gemini-3.1-flash-lite',
                'gemini-3.5-flash',
            ], 'flash', 45);

            if (!$gRes['ok']) {
                editphotoJsonResponse([
                    'ok' => false,
                    'error' => 'Gemini API Error (HTTP ' . $gRes['status'] . '): ' . $gRes['error'],
                ], 502);
            }
            $gData = $gRes['data'];
            $usedModel = $gRes['model'];

            $parts = $gData['candidates'][0]['content']['parts'] ?? [];
            $textOut = '';
            foreach ($parts as $p) {
                if (empty($p['thought']) && isset($p['text'])) {
                    $textOut .= $p['text'];
                }
            }
            $cleanJson = trim($textOut);
            if (preg_match('/```(?:json)?\s*([\s\S]*?)```/i', $cleanJson, $jm)) {
                $cleanJson = trim($jm[1]);
            } elseif (preg_match('/(\[[\s\S]*\])/', $cleanJson, $jm)) {
                $cleanJson = $jm[1];
            }
            $items = json_decode($cleanJson, true);
            if (!is_array($items) || empty($items)) {
                editphotoJsonResponse([
                    'ok' => false,
                    'error' => 'Gemini (' . $usedModel . ') မှ "' . $prompt . '" နေရာကို ရှာမတွေ့ပါ — Prompt ကို ပြောင်းပြီး ထပ်စမ်းကြည့်ပါ။',
                ], 502);
            }

            $detections = [];
            foreach ($items as $it) {
                if (!is_array($it) || empty($it['box_2d']) || !is_array($it['box_2d']) || count($it['box_2d']) !== 4) {
                    continue;
                }
                $vals = array_map(function ($v) {
                    return max(0, min(1000, (float)$v));
                }, $it['box_2d']);
                if ($vals[2] <= $vals[0] || $vals[3] <= $vals[1]) {
                    continue;
                }
                $detections[] = [
                    'box_2d' => $vals,
                    'label' => trim((string)($it['label'] ?? $prompt)) ?: 'handbag',
                ];
            }
            if (empty($detections)) {
                editphotoJsonResponse([
                    'ok' => false,
                    'error' => 'Gemini (' . $usedModel . ') မှ မှန်ကန်သော Bag Box coordinate မရရှိပါ။',
                ], 502);
            }

            editphotoJsonResponse([
                'ok' => true,
                'provider' => 'gemini_seg',
                'model' => $usedModel,
                'mode' => 'gemini_bbox',
                'detections' => $detections,
            ]);
        }

        // Provider 0B: Google Gemini Image Auto-Generate (Reconstruct isolated studio bag -> Browser RMBG-1.4 Transparent PNG)
        if ($provider === 'gemini_generate') {
            $mime = 'image/' . ($imgMatch[1] === 'jpg' ? 'jpeg' : strtolower($imgMatch[1]));
            $genPrompt = "Using the {$prompt} shown in the reference photo as the exact product reference, generate a clean isolated e-commerce studio photograph of ONLY that single bag upright and centered. Completely remove all hands, arms, person, clothes, props, and background clutter, naturally reconstructing any hidden parts of the bag while keeping the exact silhouette, leather/material texture, stitching, hardware, color, and logo faithful to the reference bag. Place it on a completely flat, solid pure white (#FFFFFF) background with no floor lines or tabletop.";
            $payload = [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            [
                                'inline_data' => [
                                    'mime_type' => $mime,
                                    'data' => $imgMatch[2],
                                ],
                            ],
                            ['text' => $genPrompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'responseModalities' => ['TEXT', 'IMAGE'],
                ],
            ];

            $gRes = editphotoCallGeminiWithFallback($apiKey, $payload, [
                'gemini-3.1-flash-image',
                'gemini-3.1-flash-lite-image',
                'gemini-3.1-flash-image-preview',
                'gemini-2.5-flash-image',
                'gemini-3-pro-image',
                'gemini-3-pro-image-preview',
                'gemini-nano-banana-2.1',
            ], ['image', 'banana'], 60);

            if (!$gRes['ok']) {
                editphotoJsonResponse([
                    'ok' => false,
                    'error' => 'Gemini Image Generate Error (HTTP ' . $gRes['status'] . '): ' . $gRes['error'],
                ], 502);
            }

            $gData = $gRes['data'];
            $usedModel = $gRes['model'];
            $parts = $gData['candidates'][0]['content']['parts'] ?? [];
            $imgB64 = null;
            $imgMime = 'image/png';
            foreach ($parts as $p) {
                $inline = $p['inlineData'] ?? ($p['inline_data'] ?? null);
                if (is_array($inline) && !empty($inline['data'])) {
                    $imgB64 = $inline['data'];
                    $imgMime = $inline['mimeType'] ?? ($inline['mime_type'] ?? 'image/png');
                    break;
                }
            }
            if (!$imgB64) {
                editphotoJsonResponse([
                    'ok' => false,
                    'error' => 'Gemini (' . $usedModel . ') မှ ပုံအသစ် ပြန်မထုတ်ပေးပါ (Billing/Paid API key လိုအပ်နိုင်ပါသည်)။',
                ], 502);
            }

            editphotoJsonResponse([
                'ok' => true,
                'provider' => 'gemini_generate',
                'model' => $usedModel,
                'mode' => 'gemini_generated',
                'generatedDataUrl' => 'data:' . $imgMime . ';base64,' . $imgB64,
            ]);
        }

        // Provider 1: fal.ai EVF-SAM (Prompt-based single object segmentation)
        if ($provider === 'fal_evf_sam') {
            $payload = [
                'prompt' => $prompt,
                'image_url' => $imageData,
                'mask_only' => true,
                'fill_holes' => true,
                'use_grounding_dino' => true,
            ];
            $res = makeHttpRequest('https://fal.run/fal-ai/evf-sam', 'POST', [
                'Authorization' => 'Key ' . $apiKey,
                'Content-Type' => 'application/json',
            ], json_encode($payload), 55);

            $data = json_decode((string)$res['body'], true);
            if ($res['status'] < 200 || $res['status'] >= 300 || !is_array($data)) {
                $errDetail = is_array($data) ? ($data['detail'] ?? $data['error'] ?? $data['message'] ?? '') : '';
                if (is_array($errDetail)) $errDetail = json_encode($errDetail, JSON_UNESCAPED_UNICODE);
                editphotoJsonResponse([
                    'ok' => false,
                    'error' => 'fal.ai API Error (HTTP ' . $res['status'] . '): ' . ($errDetail ?: substr((string)$res['body'], 0, 220))
                ], 502);
            }

            $maskUrl = $data['image']['url'] ?? $data['mask']['url'] ?? ($data['images'][0]['url'] ?? null);
            if (!$maskUrl) {
                editphotoJsonResponse(['ok' => false, 'error' => 'fal.ai မှ Mask URL ပြန်မရပါ။'], 502);
            }

            $dl = editphotoFetchBinaryFromUrl($maskUrl);
            if (!$dl['ok']) {
                editphotoJsonResponse(['ok' => false, 'error' => $dl['error']], 502);
            }

            $gdCutout = editphotoApplyMaskPhpGd($imageData, $dl['binary']);
            editphotoJsonResponse([
                'ok' => true,
                'provider' => 'fal_evf_sam',
                'mode' => 'mask',
                'maskDataUrl' => $dl['dataUrl'],
                'cutoutDataUrl' => $gdCutout,
                'gdUsed' => $gdCutout !== null,
            ]);
        }

        // Provider 2: Replicate Grounded-SAM / Lang-SAM
        if ($provider === 'replicate_grounded_sam') {
            $payload = [
                'version' => $repVersion,
                'input' => [
                    'image' => $imageData,
                    'text_prompt' => $prompt,
                ],
            ];
            $res = makeHttpRequest('https://api.replicate.com/v1/predictions', 'POST', [
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
                'Prefer' => 'wait=60',
            ], json_encode($payload), 60);

            $pred = json_decode((string)$res['body'], true);
            if ($res['status'] < 200 || $res['status'] >= 300 || !is_array($pred)) {
                $errDetail = is_array($pred) ? ($pred['detail'] ?? $pred['error'] ?? '') : '';
                editphotoJsonResponse([
                    'ok' => false,
                    'error' => 'Replicate API Error (HTTP ' . $res['status'] . '): ' . ($errDetail ?: substr((string)$res['body'], 0, 220))
                ], 502);
            }

            // Poll briefly if still running
            $attempts = 0;
            while (in_array($pred['status'] ?? '', ['starting', 'processing'], true) && !empty($pred['urls']['get']) && $attempts < 10) {
                if (!isSafeExternalUrl($pred['urls']['get'])) break;
                sleep(2);
                $poll = makeHttpRequest($pred['urls']['get'], 'GET', [
                    'Authorization' => 'Bearer ' . $apiKey,
                ], null, 20);
                $pollJson = json_decode((string)$poll['body'], true);
                if (is_array($pollJson)) $pred = $pollJson;
                $attempts++;
            }

            if (($pred['status'] ?? '') !== 'succeeded') {
                editphotoJsonResponse([
                    'ok' => false,
                    'error' => 'Replicate status: ' . ($pred['status'] ?? 'unknown') . (!empty($pred['error']) ? ' - ' . $pred['error'] : '')
                ], 502);
            }

            $out = $pred['output'] ?? null;
            $maskUrl = null;
            if (is_string($out)) {
                $maskUrl = $out;
            } elseif (is_array($out) && count($out) > 0) {
                // Grounded-SAM typically outputs [annotated_img, mask_img] (last item is mask)
                $maskUrl = end($out);
            }
            if (!$maskUrl || !is_string($maskUrl)) {
                editphotoJsonResponse(['ok' => false, 'error' => 'Replicate မှ Mask URL မတွေ့ပါ။'], 502);
            }

            $dl = editphotoFetchBinaryFromUrl($maskUrl);
            if (!$dl['ok']) {
                editphotoJsonResponse(['ok' => false, 'error' => $dl['error']], 502);
            }
            $gdCutout = editphotoApplyMaskPhpGd($imageData, $dl['binary']);
            editphotoJsonResponse([
                'ok' => true,
                'provider' => 'replicate_grounded_sam',
                'mode' => 'mask',
                'maskDataUrl' => $dl['dataUrl'],
                'cutoutDataUrl' => $gdCutout,
                'gdUsed' => $gdCutout !== null,
            ]);
        }

        // Provider 3: remove.bg (type=product)
        if ($provider === 'removebg_product') {
            $rawB64 = $imgMatch[2];
            $postFields = http_build_query([
                'image_file_b64' => $rawB64,
                'size' => 'auto',
                'type' => 'product',
                'format' => 'png',
            ]);
            $res = makeHttpRequest('https://api.remove.bg/v1.0/removebg', 'POST', [
                'X-Api-Key' => $apiKey,
                'Content-Type' => 'application/x-www-form-urlencoded',
            ], $postFields, 45);

            if ($res['status'] < 200 || $res['status'] >= 300 || empty($res['body'])) {
                $errJson = json_decode((string)$res['body'], true);
                $errMsg = $errJson['errors'][0]['title'] ?? substr((string)$res['body'], 0, 200);
                editphotoJsonResponse([
                    'ok' => false,
                    'error' => 'remove.bg Error (HTTP ' . $res['status'] . '): ' . $errMsg
                ], 502);
            }

            $cutoutUrl = 'data:image/png;base64,' . base64_encode($res['body']);
            editphotoJsonResponse([
                'ok' => true,
                'provider' => 'removebg_product',
                'mode' => 'cutout',
                'cutoutDataUrl' => $cutoutUrl,
                'gdUsed' => false,
            ]);
        }
    }

    editphotoJsonResponse(['ok' => false, 'error' => 'Unknown API action.'], 400);
}

$hasSavedApiKey = !empty($savedSettings['editphoto_api_key']);
$hasChatbotGeminiKey = !empty($savedSettings['chatbot_gemini_api_key']);
$gdSupported = function_exists('imagecreatefromstring') && function_exists('imagealphablending');
?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/jpeg" href="assets/images/pontpont_logo.jpg">
    <title>Bag Photo Extractor Studio (editphoto) | Pont Pont Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Padauk:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', 'Padauk', sans-serif;
        }
        .checkerboard-bg {
            background-color: #f8fafc;
            background-image:
                linear-gradient(45deg, #e2e8f0 25%, transparent 25%),
                linear-gradient(-45deg, #e2e8f0 25%, transparent 25%),
                linear-gradient(45deg, transparent 75%, #e2e8f0 75%),
                linear-gradient(-45deg, transparent 75%, #e2e8f0 75%);
            background-size: 20px 20px;
            background-position: 0 0, 0 10px, 10px -10px, -10px 0px;
        }
    </style>
</head>
<body class="bg-stone-100 text-stone-900 min-h-screen flex flex-col antialiased">

<?php if (!$adminUser): ?>
    <!-- ADMIN LOGIN GATE -->
    <div class="fixed inset-0 z-50 bg-stone-900/90 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl border border-stone-200 text-center">
            <div class="w-14 h-14 rounded-2xl bg-stone-900 text-amber-400 flex items-center justify-center mx-auto mb-4 shadow-lg">
                <i data-lucide="scissors" class="w-7 h-7"></i>
            </div>
            <h1 class="text-xl font-black text-stone-900">Bag Photo Extractor Studio</h1>
            <p class="text-xs text-stone-500 mt-1 mb-6">Admin (သို့) Sale Admin အကောင့်ဖြင့် ဝင်ရောက်ပြီး အိတ်ပုံသီးသန့် ဖြတ်ထုတ် Tool ကို အသုံးပြုပါ</p>

            <div id="gateLoginError" class="hidden mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold text-left"></div>

            <form onsubmit="handleGateLogin(event)" class="space-y-4 text-left">
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">အီးမေးလ် သို့မဟုတ် ဖုန်းနံပါတ် (Email / Phone)</label>
                    <input type="text" id="gateEmail" required placeholder="admin@pontpont.com / 09xxxxxxxxx" autocomplete="username" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">စကားဝှက် (Password)</label>
                    <input type="password" id="gatePassword" required placeholder="••••••••" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <button type="submit" class="w-full bg-stone-900 hover:bg-black text-white font-bold py-3 rounded-xl text-sm transition cursor-pointer">
                    ဝင်ရောက်မည် (Login)
                </button>
            </form>
            <div class="mt-4 pt-4 border-t border-stone-100 flex items-center justify-center gap-3 text-xs flex-wrap">
                <a href="admin.php" class="text-amber-700 font-bold hover:underline">Admin Dashboard</a>
                <span class="text-stone-300">|</span>
                <a href="admin-guide.php#sec-7" class="text-teal-700 font-bold hover:underline">admin လမ်းညွှန်</a>
                <span class="text-stone-300">|</span>
                <a href="index.php" class="text-stone-500 font-semibold hover:underline">Storefront</a>
            </div>
        </div>
    </div>
    <script>
        lucide.createIcons();
        async function handleGateLogin(e) {
            e.preventDefault();
            const errEl = document.getElementById('gateLoginError');
            errEl.classList.add('hidden');
            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'LOGIN',
                        email: document.getElementById('gateEmail').value.trim(),
                        password: document.getElementById('gatePassword').value
                    })
                });
                const data = await res.json();
                if (data.ok && data.user && (data.user.role === 'admin' || data.user.role === 'sale_admin')) {
                    location.reload();
                } else {
                    errEl.textContent = data.error || 'Admin အကောင့် မဟုတ်ပါ သို့မဟုတ် Password မှားနေပါသည်။';
                    errEl.classList.remove('hidden');
                }
            } catch (err) {
                errEl.textContent = 'Server ချိတ်ဆက်မှု မအောင်မြင်ပါ: ' + err.message;
                errEl.classList.remove('hidden');
            }
        }
    </script>
<?php else: ?>

    <!-- TOP HEADER -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-stone-200 shadow-2xs">
        <div class="w-full mx-auto px-4 sm:px-6 lg:px-10 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-stone-900 text-amber-400 flex items-center justify-center shrink-0">
                    <i data-lucide="scissors" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-base font-black text-stone-900 truncate">Bag Photo Extractor Studio (editphoto.php)</h1>
                    <p class="text-[11px] text-stone-500 truncate">လူကိုင်ထားသောပုံ / ပစ္စည်းများစွာပါသောပုံမှ <strong class="text-stone-800">အိတ်တစ်ခုတည်း</strong> ကို ဖြတ်ထုတ်ရန်</p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0 text-xs">
                <span class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold text-[11px]">
                    <i data-lucide="cpu" class="w-3.5 h-3.5"></i>
                    PHP GD: <?php echo $gdSupported ? 'Ready' : 'Browser Fallback'; ?>
                </span>
                <a href="admin-guide.php#sec-7" title="ပုံနောက်ခံဖြတ် Studio အသုံးပြုနည်း လမ်းညွှန်" class="px-3 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold transition flex items-center gap-1.5">
                    <i data-lucide="book-open" class="w-3.5 h-3.5"></i>
                    <span class="hidden sm:inline">admin လမ်းညွှန်</span>
                </a>
                <a href="admin.php?tab=products" class="px-3 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-800 font-bold transition flex items-center gap-1.5">
                    <i data-lucide="layout-dashboard" class="w-3.5 h-3.5"></i>
                    <span class="hidden sm:inline">Admin</span>
                </a>
                <a href="index.php" class="px-3 py-2 rounded-xl bg-stone-900 hover:bg-black text-white font-bold transition flex items-center gap-1.5">
                    <i data-lucide="store" class="w-3.5 h-3.5 text-amber-400"></i>
                    <span class="hidden sm:inline">Shop</span>
                </a>
            </div>
        </div>
    </header>

    <!-- MAIN WORKSPACE -->
    <main class="flex-1 w-full mx-auto px-4 sm:px-6 lg:px-10 py-6 space-y-6">

        <!-- STEP 1: IMAGE UPLOAD & METHOD SELECTOR -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

            <!-- LEFT CONTROL COLUMN (4 cols) -->
            <div class="xl:col-span-4 space-y-5">

                <!-- 1. Upload Box -->
                <section class="bg-white rounded-2xl border border-stone-200 p-4 sm:p-5 space-y-3 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-extrabold text-stone-900 flex items-center gap-2">
                            <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center text-xs font-black">1</span>
                            <span>ပုံတင်ရန် (Upload Photo)</span>
                        </h2>
                        <span id="sourceDimBadge" class="hidden text-[11px] font-mono bg-stone-100 text-stone-600 px-2 py-0.5 rounded"></span>
                    </div>

                    <label id="dropZone" for="photoFileInput" class="block border-2 border-dashed border-stone-300 hover:border-amber-500 rounded-2xl p-5 text-center cursor-pointer transition bg-stone-50/70 hover:bg-amber-50/30">
                        <i data-lucide="image-plus" class="w-8 h-8 text-amber-600 mx-auto mb-2"></i>
                        <p class="text-xs font-bold text-stone-800">ပုံရွေးရန် နှိပ်ပါ (သို့) ဤနေရာသို့ ဆွဲချပါ</p>
                        <p class="text-[11px] text-stone-500 mt-1">JPG, PNG, WEBP • Ctrl+V (Paste) ဖြင့်လည်း ထည့်နိုင်သည်</p>
                        <input type="file" id="photoFileInput" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="handlePhotoFile(event)">
                    </label>
                </section>

                <!-- 2. Choose Extraction Method (1 or 2) -->
                <section class="bg-white rounded-2xl border border-stone-200 p-4 sm:p-5 space-y-4 shadow-2xs">
                    <h2 class="text-sm font-extrabold text-stone-900 flex items-center gap-2">
                        <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center text-xs font-black">2</span>
                        <span>နည်းလမ်း ရွေးချယ်စမ်းသပ်ရန်</span>
                    </h2>

                    <!-- Method Tabs -->
                    <div class="grid grid-cols-2 gap-2 bg-stone-100 p-1 rounded-xl">
                        <button type="button" id="tabMethod2Btn" onclick="switchMethodTab(2)" class="py-2 px-3 rounded-lg text-xs font-extrabold transition bg-stone-900 text-white shadow-xs cursor-pointer">
                            နည်းလမ်း (၂) Free AI
                        </button>
                        <button type="button" id="tabMethod1Btn" onclick="switchMethodTab(1)" class="py-2 px-3 rounded-lg text-xs font-extrabold transition text-stone-600 hover:text-stone-900 cursor-pointer">
                            နည်းလမ်း (၁) PHP + API
                        </button>
                    </div>

                    <!-- METHOD 2 PANEL: Browser-Side Free AI -->
                    <div id="method2Panel" class="space-y-3 text-xs">
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 space-y-1">
                            <p class="font-extrabold flex items-center gap-1.5">
                                <i data-lucide="sparkles" class="w-4 h-4 text-emerald-700"></i>
                                Browser-Side AI (API ကြေး လုံးဝမကုန်)
                            </p>
                            <p class="text-[11px] leading-relaxed text-emerald-800">
                                1) <strong>DETR Object Detection</strong> ဖြင့် ပုံထဲမှ <code>handbag / backpack / suitcase</code> နေရာကို ရှာပြီး Box ဖြတ်ပါမည်။<br>
                                2) <strong>RMBG-1.4 AI</strong> ဖြင့် အိတ်ပတ်လည် Background ကို ဖြတ်ထုတ်ပေးပါမည်။
                            </p>
                        </div>

                        <div class="space-y-2">
                            <label class="flex items-center justify-between text-[11px] font-bold text-stone-700">
                                <span>Box Padding (အိတ်ဘေး အနားသတ်ချန်မှု)</span>
                                <span id="boxPadVal" class="font-mono text-amber-700">6%</span>
                            </label>
                            <input type="range" id="boxPaddingRange" min="0" max="18" value="6" oninput="document.getElementById('boxPadVal').innerText = this.value + '%'" class="w-full accent-amber-600">
                        </div>

                        <div class="flex items-center gap-2">
                            <input type="checkbox" id="detectAllObjectsChk" class="rounded accent-amber-600">
                            <label for="detectAllObjectsChk" class="text-[11px] font-semibold text-stone-700 cursor-pointer">
                                အိတ်အပြင် တခြား Detect မိတဲ့ Object များပါ Box ပြမည်
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                            <button type="button" id="btnM2Detect" onclick="runMethod2Detect()" class="py-2.5 px-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold flex items-center justify-center gap-1.5 transition shadow-xs cursor-pointer disabled:opacity-50">
                                <i data-lucide="scan-search" class="w-4 h-4"></i>
                                <span>1. အိတ်ရှာ (Detect Bag)</span>
                            </button>
                            <button type="button" id="btnM2Segment" onclick="runMethod2Segment()" class="py-2.5 px-3 rounded-xl bg-stone-900 hover:bg-black text-white font-bold flex items-center justify-center gap-1.5 transition shadow-xs cursor-pointer disabled:opacity-50">
                                <i data-lucide="scissors" class="w-4 h-4 text-amber-400"></i>
                                <span>2. အိတ်ဖြတ်ထုတ်မည်</span>
                            </button>
                        </div>

                        <button type="button" onclick="runMethod2FullPipeline()" class="w-full py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-extrabold flex items-center justify-center gap-2 transition shadow-sm cursor-pointer">
                            <i data-lucide="zap" class="w-4 h-4"></i>
                            <span>Auto Detect + အိတ်ဖြတ်ထုတ် (1-Click)</span>
                        </button>

                        <div id="m2DetectionsList" class="hidden space-y-1.5 pt-2 border-t border-stone-100">
                            <p class="text-[11px] font-bold text-stone-700">တွေ့ရှိသော Object များ (နှိပ်၍ ရွေးနိုင်သည်):</p>
                            <div id="m2DetectionChips" class="flex flex-wrap gap-1.5"></div>
                        </div>
                    </div>

                    <!-- METHOD 1 PANEL: PHP Backend + Cloud Prompt API -->
                    <div id="method1Panel" class="hidden space-y-3 text-xs">
                        <div class="p-3 rounded-xl bg-blue-50 border border-blue-200 text-blue-950 space-y-1">
                            <p class="font-extrabold flex items-center gap-1.5">
                                <i data-lucide="cloud" class="w-4 h-4 text-blue-700"></i>
                                PHP Backend + Cloud Segmentation API
                            </p>
                            <p class="text-[11px] leading-relaxed text-blue-900">
                                PHP Server (<code>editphoto.php</code>) မှတစ်ဆင့် <strong>Google Gemini 3.5 Flash-Lite</strong> (အိတ်နေရာ ရှာ + Browser AI ဖြင့် Transparent ဖြတ်) သို့မဟုတ် <strong>fal.ai / Replicate / remove.bg</strong> ဖြင့် <strong>အိတ်တစ်ခုတည်း Transparent PNG</strong> ထုတ်ပေးပါသည်။
                            </p>
                        </div>

                        <div>
                            <label class="block font-bold text-stone-700 mb-1">Cloud Provider ရွေးချယ်ရန်</label>
                            <select id="cloudProvider" onchange="handleCloudProviderChange()" class="w-full px-3 py-2 rounded-xl border border-stone-300 bg-white font-semibold">
                                <option value="gemini_seg" <?php echo $savedSettings['editphoto_provider'] === 'gemini_seg' ? 'selected' : ''; ?>>Google Gemini (Detect Bag + Transparent Cutout • Free Tier ရှိ)</option>
                                <option value="gemini_generate" <?php echo $savedSettings['editphoto_provider'] === 'gemini_generate' ? 'selected' : ''; ?>>Google Gemini Auto-Generate (AI Reconstruct + Transparent • Paid Key)</option>
                                <option value="fal_evf_sam" <?php echo $savedSettings['editphoto_provider'] === 'fal_evf_sam' ? 'selected' : ''; ?>>fal.ai EVF-SAM (Prompt-based)</option>
                                <option value="replicate_grounded_sam" <?php echo $savedSettings['editphoto_provider'] === 'replicate_grounded_sam' ? 'selected' : ''; ?>>Replicate Grounded-SAM (Prompt-based)</option>
                                <option value="removebg_product" <?php echo $savedSettings['editphoto_provider'] === 'removebg_product' ? 'selected' : ''; ?>>remove.bg (type=product)</option>
                            </select>
                        </div>

                        <div id="cloudPromptRow">
                            <label class="block font-bold text-stone-700 mb-1">Object Prompt (ထုတ်ယူလိုသော အရာ)</label>
                            <input type="text" id="cloudPrompt" value="<?php echo htmlspecialchars($savedSettings['editphoto_prompt']); ?>" placeholder="handbag, purse, bag" class="w-full px-3 py-2 rounded-xl border border-stone-300 focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            <p class="text-[10px] text-stone-500 mt-0.5">ဥပမာ: <code>handbag</code>, <code>leather tote bag</code>, <code>crossbody bag</code></p>
                        </div>

                        <div id="replicateVersionRow" class="<?php echo $savedSettings['editphoto_provider'] === 'replicate_grounded_sam' ? '' : 'hidden'; ?>">
                            <label class="block font-bold text-stone-700 mb-1">Replicate Model Version ID</label>
                            <input type="text" id="replicateVersion" value="<?php echo htmlspecialchars($savedSettings['editphoto_replicate_version']); ?>" class="w-full px-3 py-2 rounded-xl border border-stone-300 font-mono text-[11px]">
                        </div>

                        <div>
                            <label class="block font-bold text-stone-700 mb-1">
                                API Key
                                <span id="savedKeyBadge" class="<?php echo $hasSavedApiKey ? '' : 'hidden'; ?> ml-1 text-[10px] font-bold text-emerald-700 bg-emerald-100 px-1.5 py-0.5 rounded">Database တွင် သိမ်းထားပြီး ✓</span>
                                <span id="chatbotGeminiKeyBadge" class="<?php echo ($hasChatbotGeminiKey && in_array($savedSettings['editphoto_provider'], ['gemini_seg', 'gemini_generate'], true)) ? '' : 'hidden'; ?> ml-1 text-[10px] font-bold text-blue-700 bg-blue-100 px-1.5 py-0.5 rounded">Chatbot Gemini Key အသုံးပြုမည် ✓</span>
                            </label>
                            <div class="flex gap-2">
                                <input type="password" id="cloudApiKey" placeholder="<?php echo ($hasSavedApiKey || $hasChatbotGeminiKey) ? '●●●●●●●● (အသစ်ပြောင်းလိုမှသာ ရိုက်ပါ)' : 'AIzaSy... / fal_... / r8_...'; ?>" class="flex-1 px-3 py-2 rounded-xl border border-stone-300 font-mono text-xs">
                                <?php if ($adminUser['role'] === 'admin'): ?>
                                <button type="button" onclick="saveCloudConfig()" class="px-3 py-2 rounded-xl bg-stone-200 hover:bg-stone-300 text-stone-800 font-bold shrink-0 cursor-pointer">
                                    Save Key
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <button type="button" id="btnM1Extract" onclick="runMethod1CloudExtract()" class="w-full py-2.5 px-4 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-extrabold flex items-center justify-center gap-2 transition shadow-sm cursor-pointer disabled:opacity-50">
                            <i data-lucide="wand-2" class="w-4 h-4"></i>
                            <span>PHP + Cloud API ဖြင့် အိတ်ဖြတ်ထုတ်မည်</span>
                        </button>
                    </div>

                    <!-- Shared Progress / Status Banner -->
                    <div id="statusBox" class="hidden p-3 rounded-xl border text-xs space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span id="statusText" class="font-bold"></span>
                            <span id="statusPct" class="font-mono text-[11px]"></span>
                        </div>
                        <div id="statusBarWrap" class="hidden w-full h-1.5 bg-stone-200 rounded-full overflow-hidden">
                            <div id="statusBarFill" class="h-full bg-amber-600 transition-all duration-200" style="width: 0%"></div>
                        </div>
                    </div>
                </section>

                <!-- 3. Studio Framing & Export Options -->
                <section class="bg-white rounded-2xl border border-stone-200 p-4 sm:p-5 space-y-4 shadow-2xs">
                    <h2 class="text-sm font-extrabold text-stone-900 flex items-center gap-2">
                        <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center text-xs font-black">3</span>
                        <span>Studio Frame &amp; သိမ်းဆည်းရန်</span>
                    </h2>

                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div>
                            <label class="block font-bold text-stone-700 mb-1">နောက်ခံ (Background)</label>
                            <div class="w-full px-2.5 py-2 rounded-xl border border-stone-200 bg-stone-50 text-stone-700 font-bold flex items-center gap-1.5">
                                <span class="w-3.5 h-3.5 rounded checkerboard-bg border border-stone-300 inline-block shrink-0"></span>
                                <span>Transparent (PNG)</span>
                            </div>
                        </div>
                        <div>
                            <label class="block font-bold text-stone-700 mb-1">Frame အချိုး</label>
                            <select id="outputAspectMode" onchange="renderFinalStudioOutput()" class="w-full px-2.5 py-2 rounded-xl border border-stone-300 bg-white font-semibold">
                                <option value="square">1:1 Square (1200×1200)</option>
                                <option value="portrait">4:5 Editorial (1080×1350)</option>
                                <option value="tight">Tight Auto-Trim</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="flex items-center justify-between text-[11px] font-bold text-stone-700">
                            <span>Studio Margin Padding</span>
                            <span id="studioPadVal" class="font-mono text-amber-700">8%</span>
                        </label>
                        <input type="range" id="studioMarginRange" min="0" max="20" value="8" oninput="document.getElementById('studioPadVal').innerText = this.value + '%'; renderFinalStudioOutput();" class="w-full accent-amber-600">
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-1 text-xs">
                        <button type="button" id="btnDownloadPng" onclick="downloadFinalPng()" disabled class="py-2.5 px-3 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-900 font-bold flex items-center justify-center gap-1.5 transition cursor-pointer disabled:opacity-40">
                            <i data-lucide="download" class="w-4 h-4"></i>
                            <span>Download PNG</span>
                        </button>
                        <button type="button" id="btnSaveToShop" onclick="saveCutoutToShop()" disabled class="py-2.5 px-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold flex items-center justify-center gap-1.5 transition shadow-xs cursor-pointer disabled:opacity-40">
                            <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                            <span>Save to Shop</span>
                        </button>
                    </div>

                    <!-- Saved Server URL Display -->
                    <div id="savedUrlBox" class="hidden p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs space-y-1.5">
                        <p class="font-bold text-emerald-900">✓ Server (products) ထဲသို့ သိမ်းဆည်းပြီးပါပြီ</p>
                        <div class="flex gap-1.5">
                            <input type="text" id="savedImageUrlInput" readonly class="flex-1 px-2.5 py-1.5 rounded-lg border border-emerald-300 bg-white font-mono text-[11px]">
                            <button type="button" onclick="copySavedImageUrl()" class="px-2.5 py-1.5 rounded-lg bg-emerald-700 text-white font-bold text-[11px] cursor-pointer">Copy</button>
                        </div>
                    </div>
                </section>
            </div>

            <!-- RIGHT CANVAS WORKSPACE (8 cols) -->
            <div class="xl:col-span-8 space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

                    <!-- ORIGINAL IMAGE + INTERACTIVE CROP BOX CANVAS -->
                    <div class="bg-white rounded-2xl border border-stone-200 p-4 space-y-3 shadow-2xs">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div>
                                <h3 class="text-sm font-extrabold text-stone-900">မူရင်းပုံ &amp; အိတ် Box ရွေးရန်</h3>
                                <p class="text-[11px] text-stone-500">AI Detect ဖြင့် Box ချပေးမည် (သို့) မောက်စ်ဖြင့် ဖိဆွဲ၍ Manual Box ချနိုင်သည်</p>
                            </div>
                            <button type="button" onclick="clearCustomCropBox()" class="px-2.5 py-1 rounded-lg bg-stone-100 hover:bg-stone-200 text-stone-700 text-[11px] font-bold cursor-pointer">
                                Reset Box
                            </button>
                        </div>
                        <div class="relative w-full min-h-[340px] sm:min-h-[420px] bg-stone-100 rounded-xl border border-stone-200 flex items-center justify-center overflow-hidden">
                            <p id="sourcePlaceholder" class="text-xs text-stone-400 font-semibold px-4 text-center">ဘယ်ဘက်မှ ပုံတစ်ပုံ တင်ပေးပါ</p>
                            <canvas id="sourceCanvas" class="hidden max-w-full max-h-[520px] cursor-crosshair touch-none"></canvas>
                        </div>
                    </div>

                    <!-- EXTRACTED BAG RESULT + ERASER/RESTORE BRUSH -->
                    <div class="bg-white rounded-2xl border border-stone-200 p-4 space-y-3 shadow-2xs">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div>
                                <h3 class="text-sm font-extrabold text-stone-900">ထုတ်ယူထားသော အိတ်ပုံ (Bag Cutout)</h3>
                                <p class="text-[11px] text-stone-500">လက်/အစွန်း ကျန်နေပါက Brush ဖြင့် ဖျက်/ပြန်ဖြည့်နိုင်သည်</p>
                            </div>
                            <div class="flex items-center gap-1.5 text-[11px]">
                                <button type="button" id="brushModeViewBtn" onclick="setBrushMode('view')" class="px-2 py-1 rounded-lg bg-stone-900 text-white font-bold cursor-pointer">View</button>
                                <button type="button" id="brushModeEraseBtn" onclick="setBrushMode('erase')" class="px-2 py-1 rounded-lg bg-stone-100 text-stone-700 font-bold cursor-pointer">🧹 Erase</button>
                                <button type="button" id="brushModeRestoreBtn" onclick="setBrushMode('restore')" class="px-2 py-1 rounded-lg bg-stone-100 text-stone-700 font-bold cursor-pointer">🖌️ Restore</button>
                                <button type="button" onclick="undoBrushStroke()" class="px-2 py-1 rounded-lg bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold cursor-pointer" title="Undo">↩ Undo</button>
                            </div>
                        </div>

                        <div id="brushSizeRow" class="hidden flex items-center gap-3 text-[11px] bg-stone-50 px-3 py-2 rounded-xl border border-stone-200">
                            <span class="font-bold text-stone-700">Brush Size:</span>
                            <input type="range" id="brushSizeInput" min="6" max="80" value="28" oninput="document.getElementById('brushSizeLabel').innerText = this.value + 'px'" class="flex-1 accent-amber-600">
                            <span id="brushSizeLabel" class="font-mono font-bold text-amber-800">28px</span>
                        </div>

                        <div id="resultCanvasStage" class="relative w-full min-h-[340px] sm:min-h-[420px] checkerboard-bg rounded-xl border border-stone-200 flex items-center justify-center overflow-hidden">
                            <p id="resultPlaceholder" class="text-xs text-stone-500 font-semibold px-4 text-center">နည်းလမ်း (၁) သို့ (၂) ဖြင့် အိတ်ပုံ ဖြတ်ထုတ်ပါ</p>
                            <canvas id="resultCanvas" class="hidden max-w-full max-h-[520px] touch-none"></canvas>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </main>

    <!-- Hidden Working Canvases -->
    <canvas id="workCutoutCanvas" class="hidden"></canvas>
    <canvas id="workOrigCropCanvas" class="hidden"></canvas>
    <canvas id="workExportCanvas" class="hidden"></canvas>

    <script>
        lucide.createIcons();

        // ==================== APP STATE ====================
        let sourceImg = null; // HTMLImageElement
        let sourceResizedDataUrl = '';
        let detectedBoxes = []; // [{ label, score, box: { xmin, ymin, xmax, ymax } }]
        let activeCropBox = null; // { xmin, ymin, xmax, ymax } in natural sourceImg pixels
        let isDraggingBox = false;
        let dragStartPt = null;

        let brushMode = 'view'; // 'view' | 'erase' | 'restore'
        let isBrushing = false;
        let lastBrushPt = null;
        let cutoutHistory = []; // stack of ImageData on workCutoutCanvas
        let hasCutoutResult = false;

        // ==================== TAB & UI HELPERS ====================
        function switchMethodTab(methodNum) {
            const m1Panel = document.getElementById('method1Panel');
            const m2Panel = document.getElementById('method2Panel');
            const m1Btn = document.getElementById('tabMethod1Btn');
            const m2Btn = document.getElementById('tabMethod2Btn');

            const activeCls = 'py-2 px-3 rounded-lg text-xs font-extrabold transition bg-stone-900 text-white shadow-xs cursor-pointer';
            const inactiveCls = 'py-2 px-3 rounded-lg text-xs font-extrabold transition text-stone-600 hover:text-stone-900 cursor-pointer';

            if (methodNum === 1) {
                m1Panel.classList.remove('hidden');
                m2Panel.classList.add('hidden');
                m1Btn.className = activeCls;
                m2Btn.className = inactiveCls;
            } else {
                m2Panel.classList.remove('hidden');
                m1Panel.classList.add('hidden');
                m2Btn.className = activeCls;
                m1Btn.className = inactiveCls;
            }
        }

        const HAS_CHATBOT_GEMINI_KEY = <?php echo $hasChatbotGeminiKey ? 'true' : 'false'; ?>;
        function handleCloudProviderChange() {
            const prov = document.getElementById('cloudProvider').value;
            document.getElementById('cloudPromptRow').classList.toggle('hidden', prov === 'removebg_product');
            document.getElementById('replicateVersionRow').classList.toggle('hidden', prov !== 'replicate_grounded_sam');
            const botBadge = document.getElementById('chatbotGeminiKeyBadge');
            if (botBadge) botBadge.classList.toggle('hidden', !(HAS_CHATBOT_GEMINI_KEY && (prov === 'gemini_seg' || prov === 'gemini_generate')));
        }

        function setStatus(msg, type = 'info', pct = null) {
            const box = document.getElementById('statusBox');
            const txt = document.getElementById('statusText');
            const pctEl = document.getElementById('statusPct');
            const barWrap = document.getElementById('statusBarWrap');
            const barFill = document.getElementById('statusBarFill');

            const styles = {
                info: 'p-3 rounded-xl border text-xs space-y-1.5 bg-amber-50 border-amber-200 text-amber-950',
                success: 'p-3 rounded-xl border text-xs space-y-1.5 bg-emerald-50 border-emerald-200 text-emerald-900',
                error: 'p-3 rounded-xl border text-xs space-y-1.5 bg-red-50 border-red-200 text-red-800',
            };
            box.className = styles[type] || styles.info;
            txt.textContent = msg;

            if (pct !== null && !isNaN(pct)) {
                const clamped = Math.max(0, Math.min(100, Math.round(pct)));
                pctEl.textContent = clamped + '%';
                barWrap.classList.remove('hidden');
                barFill.style.width = clamped + '%';
            } else {
                pctEl.textContent = '';
                barWrap.classList.add('hidden');
            }
        }

        // ==================== FILE UPLOAD & PASTE ====================
        const dropZone = document.getElementById('dropZone');
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('border-amber-500', 'bg-amber-50/40');
        });
        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('border-amber-500', 'bg-amber-50/40');
        });
        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('border-amber-500', 'bg-amber-50/40');
            if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                loadImageFile(e.dataTransfer.files[0]);
            }
        });
        document.addEventListener('paste', (e) => {
            const items = e.clipboardData && e.clipboardData.items ? Array.from(e.clipboardData.items) : [];
            const imgItem = items.find(i => i.type && i.type.startsWith('image/'));
            if (imgItem) {
                const file = imgItem.getAsFile();
                if (file) loadImageFile(file);
            }
        });

        function handlePhotoFile(e) {
            if (e.target.files && e.target.files[0]) {
                loadImageFile(e.target.files[0]);
            }
        }

        function loadImageFile(file) {
            const reader = new FileReader();
            reader.onload = (ev) => {
                const img = new Image();
                img.onload = () => {
                    // Normalize very huge photos to max 1600px on longest side for fast AI processing
                    const maxDim = 1600;
                    let w = img.naturalWidth;
                    let h = img.naturalHeight;
                    if (w > maxDim || h > maxDim) {
                        const ratio = Math.min(maxDim / w, maxDim / h);
                        w = Math.round(w * ratio);
                        h = Math.round(h * ratio);
                    }
                    const tmp = document.createElement('canvas');
                    tmp.width = w;
                    tmp.height = h;
                    tmp.getContext('2d').drawImage(img, 0, 0, w, h);
                    sourceResizedDataUrl = tmp.toDataURL('image/jpeg', 0.92);

                    const normImg = new Image();
                    normImg.onload = () => {
                        sourceImg = normImg;
                        detectedBoxes = [];
                        activeCropBox = null;
                        hasCutoutResult = false;
                        cutoutHistory = [];
                        document.getElementById('m2DetectionsList').classList.add('hidden');
                        document.getElementById('savedUrlBox').classList.add('hidden');
                        document.getElementById('btnDownloadPng').disabled = true;
                        document.getElementById('btnSaveToShop').disabled = true;
                        document.getElementById('resultCanvas').classList.add('hidden');
                        document.getElementById('resultPlaceholder').classList.remove('hidden');

                        const dimBadge = document.getElementById('sourceDimBadge');
                        dimBadge.textContent = `${w} × ${h}px`;
                        dimBadge.classList.remove('hidden');

                        drawSourceCanvas();
                        setStatus('ပုံတင်ပြီးပါပြီ! နည်းလမ်း (၁) သို့မဟုတ် (၂) ဖြင့် အိတ်ပုံ ဖြတ်ထုတ်နိုင်ပါသည်။', 'success');
                    };
                    normImg.src = sourceResizedDataUrl;
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        }

        // ==================== SOURCE CANVAS & CROP BOX ====================
        function drawSourceCanvas() {
            if (!sourceImg) return;
            const canvas = document.getElementById('sourceCanvas');
            const ph = document.getElementById('sourcePlaceholder');
            ph.classList.add('hidden');
            canvas.classList.remove('hidden');

            canvas.width = sourceImg.naturalWidth;
            canvas.height = sourceImg.naturalHeight;
            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(sourceImg, 0, 0);

            // Draw all detected boxes lightly
            detectedBoxes.forEach((d) => {
                const b = d.box;
                ctx.save();
                ctx.strokeStyle = 'rgba(217, 119, 6, 0.55)';
                ctx.lineWidth = Math.max(2, Math.round(canvas.width / 350));
                ctx.setLineDash([8, 6]);
                ctx.strokeRect(b.xmin, b.ymin, b.xmax - b.xmin, b.ymax - b.ymin);
                ctx.restore();
            });

            // Draw active selected/manual crop box prominently
            if (activeCropBox) {
                const padPct = (Number(document.getElementById('boxPaddingRange')?.value || 0)) / 100;
                const padded = getPaddedCropBox(activeCropBox, padPct);
                ctx.save();
                ctx.fillStyle = 'rgba(0, 0, 0, 0.38)';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.clearRect(padded.xmin, padded.ymin, padded.xmax - padded.xmin, padded.ymax - padded.ymin);
                ctx.drawImage(
                    sourceImg,
                    padded.xmin, padded.ymin, padded.xmax - padded.xmin, padded.ymax - padded.ymin,
                    padded.xmin, padded.ymin, padded.xmax - padded.xmin, padded.ymax - padded.ymin
                );
                ctx.strokeStyle = '#10b981';
                ctx.lineWidth = Math.max(3, Math.round(canvas.width / 260));
                ctx.strokeRect(padded.xmin, padded.ymin, padded.xmax - padded.xmin, padded.ymax - padded.ymin);
                ctx.restore();
            }
        }

        function getPaddedCropBox(box, padPct) {
            if (!sourceImg || !box) return box;
            const bw = box.xmax - box.xmin;
            const bh = box.ymax - box.ymin;
            const px = Math.round(bw * padPct);
            const py = Math.round(bh * padPct);
            return {
                xmin: Math.max(0, Math.round(box.xmin - px)),
                ymin: Math.max(0, Math.round(box.ymin - py)),
                xmax: Math.min(sourceImg.naturalWidth, Math.round(box.xmax + px)),
                ymax: Math.min(sourceImg.naturalHeight, Math.round(box.ymax + py)),
            };
        }

        function clearCustomCropBox() {
            activeCropBox = null;
            drawSourceCanvas();
        }

        function getCanvasPoint(canvas, ev) {
            const rect = canvas.getBoundingClientRect();
            const clientX = ev.touches ? ev.touches[0].clientX : ev.clientX;
            const clientY = ev.touches ? ev.touches[0].clientY : ev.clientY;
            const scaleX = canvas.width / rect.width;
            const scaleY = canvas.height / rect.height;
            return {
                x: Math.max(0, Math.min(canvas.width, (clientX - rect.left) * scaleX)),
                y: Math.max(0, Math.min(canvas.height, (clientY - rect.top) * scaleY)),
            };
        }

        (function initSourceBoxDrag() {
            const sc = document.getElementById('sourceCanvas');
            const onDown = (e) => {
                if (!sourceImg) return;
                isDraggingBox = true;
                dragStartPt = getCanvasPoint(sc, e);
            };
            const onMove = (e) => {
                if (!isDraggingBox || !dragStartPt) return;
                if (e.cancelable) e.preventDefault();
                const pt = getCanvasPoint(sc, e);
                activeCropBox = {
                    xmin: Math.min(dragStartPt.x, pt.x),
                    ymin: Math.min(dragStartPt.y, pt.y),
                    xmax: Math.max(dragStartPt.x, pt.x),
                    ymax: Math.max(dragStartPt.y, pt.y),
                };
                drawSourceCanvas();
            };
            const onUp = () => {
                if (!isDraggingBox) return;
                isDraggingBox = false;
                if (activeCropBox && (activeCropBox.xmax - activeCropBox.xmin < 16 || activeCropBox.ymax - activeCropBox.ymin < 16)) {
                    activeCropBox = null;
                    drawSourceCanvas();
                }
            };
            sc.addEventListener('mousedown', onDown);
            window.addEventListener('mousemove', onMove);
            window.addEventListener('mouseup', onUp);
            sc.addEventListener('touchstart', onDown, { passive: true });
            window.addEventListener('touchmove', onMove, { passive: false });
            window.addEventListener('touchend', onUp);
        })();

        // ==================== RESULT / CUTOUT COMPOSITING & BRUSH ====================
        function applyMaskAndBaseToWorkCanvas(baseCanvas, maskImgOrRaw) {
            const w = baseCanvas.width;
            const h = baseCanvas.height;

            const origCanvas = document.getElementById('workOrigCropCanvas');
            origCanvas.width = w;
            origCanvas.height = h;
            origCanvas.getContext('2d').drawImage(baseCanvas, 0, 0);

            const work = document.getElementById('workCutoutCanvas');
            work.width = w;
            work.height = h;
            const wctx = work.getContext('2d');
            wctx.clearRect(0, 0, w, h);
            wctx.drawImage(baseCanvas, 0, 0);

            const imgData = wctx.getImageData(0, 0, w, h);
            const pixels = imgData.data;

            // Resize mask to exact (w, h) using temporary canvas
            const mCanvas = document.createElement('canvas');
            mCanvas.width = w;
            mCanvas.height = h;
            const mctx = mCanvas.getContext('2d');

            if (maskImgOrRaw instanceof HTMLImageElement || maskImgOrRaw instanceof HTMLCanvasElement) {
                mctx.drawImage(maskImgOrRaw, 0, 0, w, h);
                const mData = mctx.getImageData(0, 0, w, h).data;
                for (let i = 0; i < pixels.length; i += 4) {
                    const lum = (mData[i] + mData[i + 1] + mData[i + 2]) / 3;
                    pixels[i + 3] = Math.round(lum);
                }
            } else if (maskImgOrRaw && maskImgOrRaw.data) {
                // Transformers.js RawImage mask (Uint8Array 0..255 or Float32Array 0..1)
                const mData = maskImgOrRaw.data;
                const channels = maskImgOrRaw.channels || 1;
                const isFloat = (mData instanceof Float32Array || mData instanceof Float64Array);
                for (let i = 0; i < w * h; i++) {
                    const rawVal = mData[i * channels];
                    const alpha = isFloat ? (rawVal * 255) : rawVal;
                    pixels[i * 4 + 3] = Math.max(0, Math.min(255, Math.round(alpha)));
                }
            }

            wctx.putImageData(imgData, 0, 0);
            cutoutHistory = [wctx.getImageData(0, 0, w, h)];
            hasCutoutResult = true;
            renderFinalStudioOutput();
        }

        function setDirectCutoutToWorkCanvas(cutoutImg, origCanvasForRestore = null) {
            const w = cutoutImg.naturalWidth || cutoutImg.width;
            const h = cutoutImg.naturalHeight || cutoutImg.height;

            const origCanvas = document.getElementById('workOrigCropCanvas');
            origCanvas.width = w;
            origCanvas.height = h;
            const octx = origCanvas.getContext('2d');
            octx.clearRect(0, 0, w, h);
            if (origCanvasForRestore) {
                octx.drawImage(origCanvasForRestore, 0, 0, w, h);
            } else {
                octx.drawImage(cutoutImg, 0, 0, w, h);
            }

            const work = document.getElementById('workCutoutCanvas');
            work.width = w;
            work.height = h;
            const wctx = work.getContext('2d');
            wctx.clearRect(0, 0, w, h);
            wctx.drawImage(cutoutImg, 0, 0, w, h);

            cutoutHistory = [wctx.getImageData(0, 0, w, h)];
            hasCutoutResult = true;
            renderFinalStudioOutput();
        }

        function findNonTransparentBounds(canvas) {
            const w = canvas.width;
            const h = canvas.height;
            const data = canvas.getContext('2d').getImageData(0, 0, w, h).data;
            let minX = w, minY = h, maxX = -1, maxY = -1;
            for (let y = 0; y < h; y++) {
                for (let x = 0; x < w; x++) {
                    const a = data[(y * w + x) * 4 + 3];
                    if (a > 12) {
                        if (x < minX) minX = x;
                        if (x > maxX) maxX = x;
                        if (y < minY) minY = y;
                        if (y > maxY) maxY = y;
                    }
                }
            }
            if (maxX < minX || maxY < minY) {
                return { x: 0, y: 0, w, h };
            }
            return { x: minX, y: minY, w: maxX - minX + 1, h: maxY - minY + 1 };
        }

        function renderFinalStudioOutput() {
            if (!hasCutoutResult) return;
            const work = document.getElementById('workCutoutCanvas');
            const resultCanvas = document.getElementById('resultCanvas');
            const resultPh = document.getElementById('resultPlaceholder');

            resultPh.classList.add('hidden');
            resultCanvas.classList.remove('hidden');

            // When in brush editing mode, show raw workCutoutCanvas at 1:1 so brush coordinates map directly!
            if (brushMode !== 'view') {
                resultCanvas.width = work.width;
                resultCanvas.height = work.height;
                const rctx = resultCanvas.getContext('2d');
                rctx.clearRect(0, 0, resultCanvas.width, resultCanvas.height);
                rctx.drawImage(work, 0, 0);
            } else {
                const exportCanvas = buildFramedExportCanvas();
                resultCanvas.width = exportCanvas.width;
                resultCanvas.height = exportCanvas.height;
                const rctx = resultCanvas.getContext('2d');
                rctx.clearRect(0, 0, resultCanvas.width, resultCanvas.height);
                rctx.drawImage(exportCanvas, 0, 0);
            }

            document.getElementById('btnDownloadPng').disabled = false;
            document.getElementById('btnSaveToShop').disabled = false;
        }

        function buildFramedExportCanvas() {
            const work = document.getElementById('workCutoutCanvas');
            const bounds = findNonTransparentBounds(work);
            const aspect = document.getElementById('outputAspectMode').value;
            const marginPct = Number(document.getElementById('studioMarginRange').value || 8) / 100;

            let outW, outH;
            if (aspect === 'square') {
                outW = 1200;
                outH = 1200;
            } else if (aspect === 'portrait') {
                outW = 1080;
                outH = 1350;
            } else {
                const padX = Math.round(bounds.w * marginPct);
                const padY = Math.round(bounds.h * marginPct);
                outW = Math.max(64, bounds.w + padX * 2);
                outH = Math.max(64, bounds.h + padY * 2);
            }

            const exp = document.getElementById('workExportCanvas');
            exp.width = outW;
            exp.height = outH;
            const ctx = exp.getContext('2d');
            ctx.clearRect(0, 0, outW, outH);

            const availW = outW * (1 - marginPct * 2);
            const availH = outH * (1 - marginPct * 2);
            const scale = Math.min(availW / bounds.w, availH / bounds.h);
            const drawW = bounds.w * scale;
            const drawH = bounds.h * scale;
            const dx = (outW - drawW) / 2;
            const dy = (outH - drawH) / 2;

            ctx.drawImage(work, bounds.x, bounds.y, bounds.w, bounds.h, dx, dy, drawW, drawH);
            return exp;
        }

        function setBrushMode(mode) {
            brushMode = mode;
            document.getElementById('brushSizeRow').classList.toggle('hidden', mode === 'view');
            const rc = document.getElementById('resultCanvas');
            rc.style.cursor = mode === 'view' ? 'default' : 'crosshair';

            const active = 'px-2 py-1 rounded-lg bg-stone-900 text-white font-bold cursor-pointer';
            const inactive = 'px-2 py-1 rounded-lg bg-stone-100 text-stone-700 font-bold cursor-pointer';
            document.getElementById('brushModeViewBtn').className = mode === 'view' ? active : inactive;
            document.getElementById('brushModeEraseBtn').className = mode === 'erase' ? active : inactive;
            document.getElementById('brushModeRestoreBtn').className = mode === 'restore' ? active : inactive;

            if (hasCutoutResult) renderFinalStudioOutput();
        }

        function applyBrushAt(x, y) {
            const work = document.getElementById('workCutoutCanvas');
            const orig = document.getElementById('workOrigCropCanvas');
            const wctx = work.getContext('2d');
            const r = Number(document.getElementById('brushSizeInput').value || 28) / 2;

            wctx.save();
            wctx.beginPath();
            wctx.arc(x, y, r, 0, Math.PI * 2);
            wctx.clip();
            if (brushMode === 'erase') {
                wctx.clearRect(x - r - 1, y - r - 1, r * 2 + 2, r * 2 + 2);
            } else if (brushMode === 'restore') {
                wctx.drawImage(orig, 0, 0);
            }
            wctx.restore();
            renderFinalStudioOutput();
        }

        function undoBrushStroke() {
            if (cutoutHistory.length <= 1) return;
            cutoutHistory.pop();
            const prev = cutoutHistory[cutoutHistory.length - 1];
            const work = document.getElementById('workCutoutCanvas');
            work.getContext('2d').putImageData(prev, 0, 0);
            renderFinalStudioOutput();
        }

        (function initResultBrush() {
            const rc = document.getElementById('resultCanvas');
            const start = (e) => {
                if (!hasCutoutResult || brushMode === 'view') return;
                isBrushing = true;
                const pt = getCanvasPoint(rc, e);
                lastBrushPt = pt;
                applyBrushAt(pt.x, pt.y);
            };
            const move = (e) => {
                if (!isBrushing || brushMode === 'view') return;
                if (e.cancelable) e.preventDefault();
                const pt = getCanvasPoint(rc, e);
                const dist = Math.hypot(pt.x - lastBrushPt.x, pt.y - lastBrushPt.y);
                const step = Math.max(2, Number(document.getElementById('brushSizeInput').value || 28) / 4);
                const steps = Math.ceil(dist / step);
                for (let s = 1; s <= steps; s++) {
                    const ix = lastBrushPt.x + ((pt.x - lastBrushPt.x) * s) / steps;
                    const iy = lastBrushPt.y + ((pt.y - lastBrushPt.y) * s) / steps;
                    applyBrushAt(ix, iy);
                }
                lastBrushPt = pt;
            };
            const end = () => {
                if (!isBrushing) return;
                isBrushing = false;
                const work = document.getElementById('workCutoutCanvas');
                cutoutHistory.push(work.getContext('2d').getImageData(0, 0, work.width, work.height));
                if (cutoutHistory.length > 25) cutoutHistory.shift();
            };
            rc.addEventListener('mousedown', start);
            window.addEventListener('mousemove', move);
            window.addEventListener('mouseup', end);
            rc.addEventListener('touchstart', start, { passive: true });
            window.addEventListener('touchmove', move, { passive: false });
            window.addEventListener('touchend', end);
        })();

        // ==================== DOWNLOAD & SAVE TO SHOP ====================
        function downloadFinalPng() {
            if (!hasCutoutResult) return;
            const exp = buildFramedExportCanvas();
            const link = document.createElement('a');
            link.download = 'pontpont-bag-cutout-' + Date.now() + '.png';
            link.href = exp.toDataURL('image/png');
            link.click();
        }

        async function saveCutoutToShop() {
            if (!hasCutoutResult) return;
            const btn = document.getElementById('btnSaveToShop');
            btn.disabled = true;
            setStatus('Server (assets/uploads/products/) ထဲသို့ သိမ်းဆည်းနေပါသည်...', 'info');
            try {
                const exp = buildFramedExportCanvas();
                let dataUrl = exp.toDataURL('image/png');
                // Ensure size fits api/shop.php 5MB limit cleanly
                if (dataUrl.length > 6.4 * 1024 * 1024) {
                    const scaled = document.createElement('canvas');
                    scaled.width = 900;
                    scaled.height = Math.round(900 * (exp.height / exp.width));
                    scaled.getContext('2d').drawImage(exp, 0, 0, scaled.width, scaled.height);
                    dataUrl = scaled.toDataURL('image/png');
                }
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'UPLOAD_IMAGE',
                        folder: 'products',
                        image_data: dataUrl
                    })
                });
                const data = await res.json();
                if (data.ok && data.url) {
                    document.getElementById('savedImageUrlInput').value = data.url;
                    document.getElementById('savedUrlBox').classList.remove('hidden');
                    setStatus('✓ Server ထဲသို့ အိတ်ပုံ သိမ်းဆည်းပြီးပါပြီ!', 'success');
                } else {
                    setStatus('Save Error: ' + (data.error || 'Upload failed'), 'error');
                }
            } catch (err) {
                setStatus('Server ချိတ်ဆက်မှု မအောင်မြင်ပါ: ' + err.message, 'error');
            } finally {
                btn.disabled = false;
            }
        }

        function copySavedImageUrl() {
            const inp = document.getElementById('savedImageUrlInput');
            if (!inp || !inp.value) return;
            navigator.clipboard.writeText(inp.value);
            setStatus('URL ကို Copy ကူးပြီးပါပြီ: ' + inp.value, 'success');
        }

        // ==================== METHOD 1: PHP + CLOUD API ====================
        async function saveCloudConfig() {
            const provider = document.getElementById('cloudProvider').value;
            const prompt = document.getElementById('cloudPrompt').value.trim();
            const replicateVersion = document.getElementById('replicateVersion').value.trim();
            const apiKey = document.getElementById('cloudApiKey').value.trim();

            try {
                const res = await fetch('editphoto.php?api=1', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'SAVE_CLOUD_CONFIG',
                        provider,
                        prompt,
                        replicateVersion,
                        apiKey
                    })
                });
                const data = await res.json();
                if (data.ok) {
                    if (data.hasApiKey) document.getElementById('savedKeyBadge').classList.remove('hidden');
                    document.getElementById('cloudApiKey').value = '';
                    setStatus('✓ Cloud API Settings ကို Database ထဲ သိမ်းဆည်းပြီးပါပြီ!', 'success');
                } else {
                    setStatus('Config Error: ' + (data.error || 'Failed'), 'error');
                }
            } catch (err) {
                setStatus('Error: ' + err.message, 'error');
            }
        }

        async function runMethod1CloudExtract() {
            if (!sourceImg) {
                setStatus('အရင်ဆုံး ပုံတစ်ပုံ တင်ပေးပါရှင်။', 'error');
                return;
            }
            const btn = document.getElementById('btnM1Extract');
            btn.disabled = true;
            setStatus('PHP Server မှ Cloud AI API ဆီ ပို့ပြီး အိတ်ပုံ ဖြတ်ထုတ်နေပါသည်...', 'info', 45);

            try {
                // If user drew/selected a crop box, crop before sending to cloud API for extra precision!
                // Cap max dimension at 1400px so cloud upload & server processing stay fast while staying crisp for 1200px output.
                const baseCanvas = document.createElement('canvas');
                let sx = 0, sy = 0, sw = sourceImg.naturalWidth, sh = sourceImg.naturalHeight;
                if (activeCropBox) {
                    const padPct = (Number(document.getElementById('boxPaddingRange')?.value || 0)) / 100;
                    const box = getPaddedCropBox(activeCropBox, padPct);
                    sx = box.xmin;
                    sy = box.ymin;
                    sw = Math.max(1, box.xmax - box.xmin);
                    sh = Math.max(1, box.ymax - box.ymin);
                }
                const cloudMaxSide = 1400;
                const scaleFactor = Math.min(1, cloudMaxSide / Math.max(sw, sh));
                baseCanvas.width = Math.max(1, Math.round(sw * scaleFactor));
                baseCanvas.height = Math.max(1, Math.round(sh * scaleFactor));
                baseCanvas.getContext('2d').drawImage(sourceImg, sx, sy, sw, sh, 0, 0, baseCanvas.width, baseCanvas.height);

                const sendDataUrl = baseCanvas.toDataURL('image/jpeg', 0.92);
                const res = await fetch('editphoto.php?api=1', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'CLOUD_SEGMENT',
                        provider: document.getElementById('cloudProvider').value,
                        prompt: document.getElementById('cloudPrompt').value.trim(),
                        replicateVersion: document.getElementById('replicateVersion').value.trim(),
                        apiKey: document.getElementById('cloudApiKey').value.trim(),
                        imageData: sendDataUrl
                    })
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    setStatus(data.error || 'Cloud segmentation failed.', 'error');
                    return;
                }

                if (data.mode === 'gemini_generated' && data.generatedDataUrl) {
                    setStatus(`✓ Gemini (${data.model || 'image'}) ဖြင့် အိတ်ပုံအသစ် Generate ထုတ်ပြီးပါပြီ — Transparent PNG ပြောင်းနေပါသည်...`, 'info', 70);
                    const gImg = await new Promise((resolve, reject) => {
                        const img = new Image();
                        img.onload = () => resolve(img);
                        img.onerror = () => reject(new Error('Generated image failed to decode.'));
                        img.src = data.generatedDataUrl;
                    });
                    const genCanvas = document.createElement('canvas');
                    genCanvas.width = gImg.naturalWidth || gImg.width;
                    genCanvas.height = gImg.naturalHeight || gImg.height;
                    genCanvas.getContext('2d').drawImage(gImg, 0, 0);
                    if (typeof window.segmentCanvasToWorkCutout !== 'function') {
                        throw new Error('Transparent cutout module is still loading. Please try again in a moment.');
                    }
                    await window.segmentCanvasToWorkCutout(genCanvas);
                    setStatus(`✓ Gemini Auto-Generate (${data.model}) ဖြင့် Transparent PNG အိတ်ပုံ ထုတ်ယူပြီးပါပြီ!`, 'success', 100);
                } else if (data.mode === 'gemini_bbox' && Array.isArray(data.detections) && data.detections.length > 0) {
                    detectedBoxes = data.detections.map((d) => {
                        const [ymin, xmin, ymax, xmax] = d.box_2d;
                        return {
                            label: d.label || 'handbag',
                            score: 0.99,
                            box: {
                                xmin: Math.max(0, Math.round(sx + (xmin / 1000) * sw)),
                                ymin: Math.max(0, Math.round(sy + (ymin / 1000) * sh)),
                                xmax: Math.min(sourceImg.naturalWidth, Math.round(sx + (xmax / 1000) * sw)),
                                ymax: Math.min(sourceImg.naturalHeight, Math.round(sy + (ymax / 1000) * sh))
                            }
                        };
                    });
                    activeCropBox = { ...detectedBoxes[0].box };
                    drawSourceCanvas();
                    if (typeof window.renderDetectionChips === 'function') {
                        window.renderDetectionChips(detectedBoxes);
                    }
                    setStatus(`✓ Gemini (${data.model || '3.5-flash-lite'}) ဖြင့် "${detectedBoxes[0].label}" နေရာတွေ့ပါပြီ — Transparent Background ဖြတ်ထုတ်နေပါသည်...`, 'info', 65);
                    if (typeof window.runMethod2Segment !== 'function') {
                        throw new Error('Transparent cutout module is still loading. Please try again in a moment.');
                    }
                    await window.runMethod2Segment();
                } else if (data.cutoutDataUrl) {
                    const cImg = new Image();
                    cImg.onload = () => {
                        setDirectCutoutToWorkCanvas(cImg, baseCanvas);
                        setStatus(`✓ နည်းလမ်း (၁) (${data.provider}) ဖြင့် အိတ်ပုံ ဖြတ်ထုတ်ပြီးပါပြီ!`, 'success', 100);
                    };
                    cImg.src = data.cutoutDataUrl;
                } else if (data.maskDataUrl) {
                    const mImg = new Image();
                    mImg.onload = () => {
                        applyMaskAndBaseToWorkCanvas(baseCanvas, mImg);
                        setStatus(`✓ နည်းလမ်း (၁) (${data.provider}) ဖြင့် အိတ်ပုံ ဖြတ်ထုတ်ပြီးပါပြီ!`, 'success', 100);
                    };
                    mImg.src = data.maskDataUrl;
                } else if (Array.isArray(data.geminiItems) && data.geminiItems.length > 0) {
                    const fullMaskCanvas = document.createElement('canvas');
                    fullMaskCanvas.width = baseCanvas.width;
                    fullMaskCanvas.height = baseCanvas.height;
                    const fmCtx = fullMaskCanvas.getContext('2d');
                    fmCtx.fillStyle = '#000000';
                    fmCtx.fillRect(0, 0, fullMaskCanvas.width, fullMaskCanvas.height);
                    fmCtx.globalCompositeOperation = 'lighten';

                    await Promise.all(data.geminiItems.map(item => new Promise((resolve) => {
                        const img = new Image();
                        img.onload = () => {
                            const [ymin, xmin, ymax, xmax] = item.box_2d;
                            const px1 = Math.max(0, Math.floor((xmin / 1000) * fullMaskCanvas.width));
                            const py1 = Math.max(0, Math.floor((ymin / 1000) * fullMaskCanvas.height));
                            const px2 = Math.min(fullMaskCanvas.width, Math.ceil((xmax / 1000) * fullMaskCanvas.width));
                            const py2 = Math.min(fullMaskCanvas.height, Math.ceil((ymax / 1000) * fullMaskCanvas.height));
                            fmCtx.drawImage(img, px1, py1, Math.max(1, px2 - px1), Math.max(1, py2 - py1));
                            resolve();
                        };
                        img.onerror = () => resolve();
                        img.src = item.maskDataUrl;
                    })));
                    applyMaskAndBaseToWorkCanvas(baseCanvas, fullMaskCanvas);
                    setStatus(`✓ နည်းလမ်း (၁) (${data.provider}) ဖြင့် အိတ်ပုံ ဖြတ်ထုတ်ပြီးပါပြီ!`, 'success', 100);
                }
            } catch (err) {
                setStatus('Cloud API ချိတ်ဆက်မှု အမှား: ' + err.message, 'error');
            } finally {
                btn.disabled = false;
            }
        }
    </script>

    <!-- METHOD 2: BROWSER-SIDE FREE AI (Transformers.js ES Module) -->
    <script type="module">
        import { pipeline, RawImage, env } from 'https://cdn.jsdelivr.net/npm/@huggingface/transformers@3.4.0';

        env.allowLocalModels = false;

        let detectorPipe = null;
        let segmenterPipe = null;
        let forceWasm = false;
        let detectorDevice = 'wasm';
        let segmenterDevice = 'wasm';
        const BAG_LABELS = ['handbag', 'backpack', 'suitcase'];

        async function resolveInferenceDevice() {
            if (forceWasm) return 'wasm';
            if (typeof navigator !== 'undefined' && navigator.gpu && typeof navigator.gpu.requestAdapter === 'function') {
                try {
                    const adapter = await navigator.gpu.requestAdapter();
                    if (adapter) return 'webgpu';
                } catch (_) {
                    // Fallback to WASM when WebGPU adapter check fails
                }
            }
            return 'wasm';
        }

        async function loadPipelineWithFallback(task, modelId, labelPrefix) {
            const preferredDevice = await resolveInferenceDevice();
            const attempts = preferredDevice === 'webgpu'
                ? [
                    { device: 'webgpu', dtype: 'q8' },
                    { device: 'wasm', dtype: 'q8' },
                    { device: 'wasm' }
                ]
                : [
                    { device: 'wasm', dtype: 'q8' },
                    { device: 'wasm' }
                ];

            let lastErr = null;
            for (const cfg of attempts) {
                try {
                    const opts = {
                        device: cfg.device,
                        progress_callback: (p) => {
                            if (p && typeof p.progress === 'number') {
                                setStatus(`${labelPrefix} (${cfg.device.toUpperCase()}${cfg.dtype ? ' ' + cfg.dtype : ''}: ${p.file || 'model'})...`, 'info', p.progress);
                            }
                        }
                    };
                    if (cfg.dtype) opts.dtype = cfg.dtype;
                    const pipe = await pipeline(task, modelId, opts);
                    return { pipe, device: cfg.device };
                } catch (err) {
                    lastErr = err;
                    if (cfg.device === 'webgpu') forceWasm = true;
                }
            }
            throw lastErr || new Error(`Failed to load ${modelId}`);
        }

        async function getDetector() {
            if (detectorPipe) return detectorPipe;
            setStatus('AI Bag Detector (Xenova/detr-resnet-50 q8 ~43MB) ကို Browser ထဲ Download လုပ်နေပါသည် (ပထမအကြိမ်သာ ကြာပါမည်)...', 'info', 10);
            const loaded = await loadPipelineWithFallback('object-detection', 'Xenova/detr-resnet-50', 'Bag Detector Loading');
            detectorPipe = loaded.pipe;
            detectorDevice = loaded.device;
            return detectorPipe;
        }

        async function getSegmenter() {
            if (segmenterPipe) return segmenterPipe;
            setStatus('AI Background Cutout (briaai/RMBG-1.4 q8 ~44MB) ကို Browser ထဲ Download လုပ်နေပါသည် (ပထမအကြိမ်သာ ကြာပါမည်)...', 'info', 10);
            const loaded = await loadPipelineWithFallback('image-segmentation', 'briaai/RMBG-1.4', 'RMBG-1.4 Loading');
            segmenterPipe = loaded.pipe;
            segmenterDevice = loaded.device;
            return segmenterPipe;
        }

        async function runWithWasmFallback(kind, getPipeFn, invokeFn) {
            let pipe = await getPipeFn();
            try {
                return await invokeFn(pipe);
            } catch (err) {
                const activeDevice = kind === 'detector' ? detectorDevice : segmenterDevice;
                if (activeDevice === 'webgpu' || /webgpu|gpu adapter|no available backend/i.test(err?.message || '')) {
                    forceWasm = true;
                    if (kind === 'detector') detectorPipe = null;
                    else segmenterPipe = null;
                    setStatus('WebGPU မရသောကြောင့် CPU (WASM) Mode သို့ အလိုအလျောက် ပြောင်းပြီး ထပ်မံစစ်ဆေးနေပါသည်...', 'info', 45);
                    pipe = await getPipeFn();
                    return await invokeFn(pipe);
                }
                throw err;
            }
        }

        function renderDetectionChips(items) {
            const wrap = document.getElementById('m2DetectionsList');
            const chips = document.getElementById('m2DetectionChips');
            if (!items || items.length === 0) {
                wrap.classList.add('hidden');
                chips.innerHTML = '';
                return;
            }
            wrap.classList.remove('hidden');
            chips.innerHTML = items.map((d, idx) => {
                const isBag = BAG_LABELS.includes((d.label || '').toLowerCase());
                const pct = Math.round((d.score || 0) * 100);
                return `
                    <button type="button" onclick="window.__selectDetectedBox(${idx})" class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition cursor-pointer ${isBag ? 'bg-amber-50 border-amber-400 text-amber-900 hover:bg-amber-100' : 'bg-stone-50 border-stone-200 text-stone-700 hover:bg-stone-100'}">
                        ${isBag ? '👜 ' : ''}${d.label} (${pct}%)
                    </button>
                `;
            }).join('');
        }

        window.renderDetectionChips = renderDetectionChips;
        window.__selectDetectedBox = (idx) => {
            if (!detectedBoxes[idx]) return;
            activeCropBox = { ...detectedBoxes[idx].box };
            drawSourceCanvas();
        };

        window.runMethod2Detect = async function () {
            if (!sourceImg) {
                setStatus('အရင်ဆုံး ပုံတစ်ပုံ တင်ပေးပါရှင်။', 'error');
                return false;
            }
            const btn = document.getElementById('btnM2Detect');
            btn.disabled = true;
            try {
                await getDetector();
                setStatus('ပုံထဲမှ အိတ်နေရာကို AI ဖြင့် ရှာဖွေနေပါသည်...', 'info', 70);
                const rawImg = await RawImage.fromURL(sourceResizedDataUrl);
                const results = await runWithWasmFallback('detector', getDetector, (det) => det(rawImg, { threshold: 0.35, percentage: false }));

                const showAll = document.getElementById('detectAllObjectsChk').checked;
                const bagOnly = (results || []).filter(r => BAG_LABELS.includes((r.label || '').toLowerCase()));
                const listToShow = showAll ? (results || []) : (bagOnly.length > 0 ? bagOnly : (results || []));

                detectedBoxes = listToShow;
                renderDetectionChips(listToShow);

                if (bagOnly.length > 0) {
                    // Auto-pick the highest-scoring bag
                    bagOnly.sort((a, b) => (b.score || 0) - (a.score || 0));
                    activeCropBox = { ...bagOnly[0].box };
                    drawSourceCanvas();
                    setStatus(`✓ "${bagOnly[0].label}" (${Math.round(bagOnly[0].score * 100)}%) ကို တွေ့ရှိပြီး Box ရွေးထားပါသည်။`, 'success', 100);
                    return true;
                } else {
                    drawSourceCanvas();
                    setStatus('အိတ် (handbag/backpack) ကို Auto-detect မမိပါ — ပုံပေါ်တွင် မောက်စ်ဖြင့် ဖိဆွဲ၍ Box ချပြီး ဖြတ်ထုတ်နိုင်ပါသည်။', 'error');
                    return false;
                }
            } catch (err) {
                setStatus('Detect Error: ' + err.message, 'error');
                return false;
            } finally {
                btn.disabled = false;
            }
        };

        window.segmentCanvasToWorkCutout = async function (baseCanvas) {
            await getSegmenter();
            setStatus('ရွေးထားသော အိတ်ပုံမှ Background ကို Transparent PNG ဖြတ်ထုတ်နေပါသည်...', 'info', 80);
            const cropDataUrl = baseCanvas.toDataURL('image/png');
            const rawCrop = await RawImage.fromURL(cropDataUrl);
            const segOut = await runWithWasmFallback('segmenter', getSegmenter, (seg) => seg(rawCrop));
            const maskObj = Array.isArray(segOut) ? segOut[0]?.mask : segOut?.mask;
            if (!maskObj) {
                throw new Error('Segmentation mask could not be generated.');
            }
            const resizedMask = await maskObj.resize(baseCanvas.width, baseCanvas.height);
            applyMaskAndBaseToWorkCanvas(baseCanvas, resizedMask);
        };

        window.runMethod2Segment = async function () {
            if (!sourceImg) {
                setStatus('အရင်ဆုံး ပုံတစ်ပုံ တင်ပေးပါရှင်။', 'error');
                return;
            }
            const btn = document.getElementById('btnM2Segment');
            btn.disabled = true;
            try {
                const baseCanvas = document.createElement('canvas');
                if (activeCropBox) {
                    const padPct = (Number(document.getElementById('boxPaddingRange')?.value || 0)) / 100;
                    const box = getPaddedCropBox(activeCropBox, padPct);
                    baseCanvas.width = Math.max(1, box.xmax - box.xmin);
                    baseCanvas.height = Math.max(1, box.ymax - box.ymin);
                    baseCanvas.getContext('2d').drawImage(sourceImg, box.xmin, box.ymin, baseCanvas.width, baseCanvas.height, 0, 0, baseCanvas.width, baseCanvas.height);
                } else {
                    baseCanvas.width = sourceImg.naturalWidth;
                    baseCanvas.height = sourceImg.naturalHeight;
                    baseCanvas.getContext('2d').drawImage(sourceImg, 0, 0);
                }

                await window.segmentCanvasToWorkCutout(baseCanvas);
                setStatus('✓ နည်းလမ်း (၂) Free Browser AI ဖြင့် အိတ်ပုံသီးသန့် ထုတ်ယူပြီးပါပြီ!', 'success', 100);
            } catch (err) {
                setStatus('Segmentation Error: ' + err.message, 'error');
            } finally {
                btn.disabled = false;
            }
        };

        window.runMethod2FullPipeline = async function () {
            if (!sourceImg) {
                setStatus('အရင်ဆုံး ပုံတစ်ပုံ တင်ပေးပါရှင်။', 'error');
                return;
            }
            if (!activeCropBox) {
                await window.runMethod2Detect();
            }
            await window.runMethod2Segment();
        };
    </script>

<?php endif; ?>
</body>
</html>
