<?php
/**
 * Pont Pont Handbag Shop (ပုံ့ပုံ့ အိတ်ဆိုင် - မန္တလေး)
 * ManyChat External Request / AI Chatbot Webhook Endpoint
 *
 * Handles:
 * 1. GET: Health check & ManyChat External Request setup guide (HTML or ?format=json)
 * 2. POST: Incoming ManyChat External Request -> Website AI (`processAiChatbotQuery`) -> ManyChat v2 Dynamic Content + JSON fields
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/ai_helper.php';

$pdo = null;
try {
    $pdo = getDb();
} catch (\Throwable $e) {
    error_log('ManyChat Webhook DB connection error: ' . $e->getMessage());
}

header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Handle CORS preflight if needed
if ($method === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Webhook-Secret, X-ManyChat-Secret');
    http_response_code(204);
    exit;
}

/**
 * Convert a relative asset path into an absolute shop URL.
 */
function manychatAbsoluteShopUrl($path, $shopBaseUrl) {
    $path = trim((string)$path);
    if ($path === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return rtrim($shopBaseUrl, '/') . '/' . ltrim($path, '/');
}

// --------------------------------------------------------------------------
// 1. GET: HEALTH CHECK & MANYCHAT SETUP GUIDE
// --------------------------------------------------------------------------
if ($method === 'GET') {
    $shopBaseUrl = getShopBaseUrl($pdo);
    $webhookUrl = $shopBaseUrl . '/api/webhook_manychat.php';
    $wantsJson = (($_GET['format'] ?? '') === 'json')
        || (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'         => true,
            'service'    => 'Pont Pont ManyChat AI Webhook',
            'webhookUrl' => $webhookUrl,
            'method'     => 'POST',
            'status'     => 'active',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    header('Content-Type: text/html; charset=utf-8');
    $safeUrl = htmlspecialchars($webhookUrl, ENT_QUOTES, 'UTF-8');
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Pont Pont ManyChat AI Webhook</title><style>body{font-family:system-ui,sans-serif;padding:40px;background:#f8fafc;color:#1e293b;max-width:680px;margin:auto;line-height:1.6;}h1{color:#059669;font-size:22px;}code,pre{background:#f1f5f9;padding:2px 6px;border-radius:6px;font-size:12px;}pre{padding:14px;overflow-x:auto;border:1px solid #e2e8f0;}.card{background:#fff;padding:24px;border-radius:16px;border:1px solid #cbd5e1;box-shadow:0 4px 6px -1px rgb(0 0 0 / 0.1);}</style></head><body><div class='card'><h1>🤖 Pont Pont ManyChat AI Webhook</h1><p>ဤ Webhook Endpoint သည် ManyChat External Request မှတစ်ဆင့် Facebook Messenger Auto-Reply ကို Website AI Chatbot နှင့် တိုက်ရိုက် ချိတ်ဆက်အသုံးပြုရန် အဆင်သင့် ဖြစ်နေပါပြီရှင်။</p><ul><li><b>Webhook URL:</b> <code>{$safeUrl}</code></li><li><b>Method:</b> <code>POST</code> (<code>Content-Type: application/json</code>)</li><li><b>Optional Header:</b> <code>X-Webhook-Secret: YOUR_SECRET</code> (Admin Dashboard တွင် Secret သတ်မှတ်ထားပါက)</li></ul><p><b>ManyChat External Request Body (JSON):</b></p><pre>{\n  \"message\": \"{{last_input_text}}\",\n  \"user_id\": \"{{user_id}}\",\n  \"name\": \"{{full_name}}\"\n}</pre><p style='color:#64748b;font-size:12px;'>Status: Active &amp; Ready for ManyChat External Requests (supports ManyChat v2 Dynamic Content &amp; Response Mapping).</p></div></body></html>";
    exit;
}

// --------------------------------------------------------------------------
// 2. POST: INCOMING MANYCHAT EXTERNAL REQUEST
// --------------------------------------------------------------------------
if ($method === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    $rawInput = file_get_contents('php://input');
    $payload = json_decode($rawInput, true);

    if (!is_array($payload) && !empty($_POST)) {
        $payload = $_POST;
    }

    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode([
            'ok'    => false,
            'error' => 'Invalid JSON or form payload.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!$pdo) {
        http_response_code(500);
        echo json_encode([
            'ok'    => false,
            'error' => 'Database unavailable.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Load ManyChat webhook settings from MySQL (enabled by default unless explicitly '0')
    $mcSettings = [
        'enabled' => '1',
        'secret'  => '',
    ];
    try {
        $st = $pdo->query("SELECT `key`, `value` FROM `settings` WHERE `key` IN ('manychat_ai_enabled', 'manychat_webhook_secret')");
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            if ($r['key'] === 'manychat_ai_enabled') {
                $mcSettings['enabled'] = trim((string)$r['value']);
            }
            if ($r['key'] === 'manychat_webhook_secret') {
                $mcSettings['secret'] = trim((string)$r['value']);
            }
        }
    } catch (\Throwable $e) {
        error_log('ManyChat settings read error: ' . $e->getMessage());
    }

    // Verify optional webhook secret when configured in Admin Dashboard
    if ($mcSettings['secret'] !== '') {
        $providedSecret = $_SERVER['HTTP_X_WEBHOOK_SECRET']
            ?? ($_SERVER['HTTP_X_MANYCHAT_SECRET'] ?? '');

        if ($providedSecret === '' && !empty($_SERVER['HTTP_AUTHORIZATION'])) {
            if (preg_match('/^Bearer\s+(.+)$/i', trim($_SERVER['HTTP_AUTHORIZATION']), $m)) {
                $providedSecret = trim($m[1]);
            }
        }
        if ($providedSecret === '') {
            $providedSecret = trim((string)($_GET['secret'] ?? ($payload['secret'] ?? ($payload['apiKey'] ?? ($payload['token'] ?? '')))));
        }

        if ($providedSecret === '' || !hash_equals($mcSettings['secret'], $providedSecret)) {
            http_response_code(403);
            echo json_encode([
                'ok'    => false,
                'error' => 'Invalid or missing ManyChat webhook secret.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    if ($mcSettings['enabled'] === '0') {
        $disabledMsg = 'ManyChat AI Webhook ဝန်ဆောင်မှုကို Admin Dashboard မှ ခေတ္တပိတ်ထားပါသည်ရှင်။';
        http_response_code(200);
        echo json_encode([
            'ok'       => false,
            'disabled' => true,
            'reply'    => $disabledMsg,
            'replyPlain' => $disabledMsg,
            'products' => [],
            'version'  => 'v2',
            'content'  => [
                'messages' => [
                    ['type' => 'text', 'text' => $disabledMsg]
                ]
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Extract customer message (supports both custom JSON & ManyChat "Add Full Contact Data" payload)
    $message = '';
    foreach (['message', 'last_input_text', 'text', 'query', 'prompt', 'userMessage', 'content', 'body'] as $field) {
        if (isset($payload[$field]) && is_string($payload[$field]) && trim($payload[$field]) !== '') {
            $message = trim($payload[$field]);
            break;
        }
    }

    if ($message === '') {
        http_response_code(400);
        echo json_encode([
            'ok'    => false,
            'error' => 'Missing message text. Send JSON {"message": "{{last_input_text}}"}.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Extract ManyChat subscriber/user ID & session ID
    $rawUserId = '';
    foreach (['user_id', 'userId', 'subscriber_id', 'id', 'senderId', 'sender_id'] as $field) {
        if (isset($payload[$field]) && (is_string($payload[$field]) || is_numeric($payload[$field])) && trim((string)$payload[$field]) !== '') {
            $rawUserId = trim((string)$payload[$field]);
            break;
        }
    }

    $rawSessionId = '';
    foreach (['sessionId', 'session_id', 'threadId', 'thread_id', 'conversationId'] as $field) {
        if (isset($payload[$field]) && (is_string($payload[$field]) || is_numeric($payload[$field])) && trim((string)$payload[$field]) !== '') {
            $rawSessionId = trim((string)$payload[$field]);
            break;
        }
    }

    if ($rawSessionId !== '') {
        $sessionId = (strpos($rawSessionId, 'mc-') === 0) ? $rawSessionId : ('mc-' . $rawSessionId);
    } elseif ($rawUserId !== '') {
        $sessionId = 'mc-' . $rawUserId;
    } else {
        $sessionId = 'mc-default';
    }
    $sessionId = substr($sessionId, 0, 80);

    $userId = $rawUserId !== '' ? substr($rawUserId, 0, 50) : null;

    // Extract customer display name (supports full_name, name, first_name + last_name)
    $userName = 'ManyChat User';
    foreach (['name', 'full_name', 'userName', 'user_name', 'senderName'] as $field) {
        if (isset($payload[$field]) && is_string($payload[$field]) && trim($payload[$field]) !== '') {
            $userName = substr(trim($payload[$field]), 0, 100);
            break;
        }
    }
    if ($userName === 'ManyChat User' && (!empty($payload['first_name']) || !empty($payload['last_name']))) {
        $combined = trim((string)($payload['first_name'] ?? '') . ' ' . (string)($payload['last_name'] ?? ''));
        if ($combined !== '') {
            $userName = substr($combined, 0, 100);
        }
    }

    $userEmail = null;
    foreach (['email', 'userEmail', 'user_email'] as $field) {
        if (isset($payload[$field]) && is_string($payload[$field]) && trim($payload[$field]) !== '') {
            $userEmail = substr(trim($payload[$field]), 0, 150);
            break;
        }
    }

    $channel = 'manychat';
    if (isset($payload['channel']) && is_string($payload['channel']) && trim($payload['channel']) !== '') {
        $sanitizedChannel = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($payload['channel']));
        if ($sanitizedChannel !== '') {
            $channel = substr($sanitizedChannel, 0, 20);
        }
    }

    // Load recent conversation history for multi-turn context
    $history = [];
    if (!empty($payload['history']) && is_array($payload['history'])) {
        foreach (array_slice($payload['history'], -8) as $turn) {
            if (!is_array($turn) || empty($turn['text']) || !is_string($turn['text'])) {
                continue;
            }
            $role = (($turn['role'] ?? 'user') === 'bot' || ($turn['role'] ?? '') === 'assistant') ? 'bot' : 'user';
            $history[] = ['role' => $role, 'text' => trim($turn['text'])];
        }
    } else {
        $history = getRecentChatHistory($pdo, $sessionId, 6);
    }

    // Query unified Website AI Chatbot engine
    $aiResult = processAiChatbotQuery($pdo, $message, $history);
    $replyText = $aiResult['reply'] ?? 'မင်္ဂလာပါရှင့် 🙏 ပုံ့ပုံ့ အိတ်ဆိုင် (မန္တလေး) မှ ကြိုဆိုပါတယ်ရှင့်။ ဘာများ ကူညီပေးရမလဲရှင်။';
    $rawProducts = is_array($aiResult['products'] ?? null) ? $aiResult['products'] : [];

    // Log conversation turn into ai_chat_logs
    logAiChatTurn($pdo, [
        'sessionId'   => $sessionId,
        'channel'     => $channel,
        'userId'      => $userId,
        'userName'    => $userName,
        'userEmail'   => $userEmail,
        'userMessage' => $message,
        'botReply'    => $replyText,
        'provider'    => $aiResult['provider'] ?? null,
        'model'       => $aiResult['model'] ?? null,
    ]);

    // Format plain text & UTF-8 safe chunks for Facebook Messenger
    $plainReply = formatFacebookPlainText($replyText);
    $textChunks = splitFacebookMessageChunks($plainReply, 1850);
    if (empty($textChunks) && $plainReply !== '') {
        $textChunks = [$plainReply];
    }

    $mcMessages = [];
    foreach ($textChunks as $chunk) {
        $mcMessages[] = [
            'type' => 'text',
            'text' => $chunk,
        ];
    }

    // Normalize products & build ManyChat Dynamic Content v2 Gallery Cards
    $shopBaseUrl = getShopBaseUrl($pdo);
    $products = [];
    $productImages = [];
    $mcCardElements = [];

    foreach (array_slice($rawProducts, 0, 10) as $p) {
        if (!is_array($p)) {
            continue;
        }
        $rawImgVal = trim((string)($p['image'] ?? ''));
        $hasRealPhoto = !isPlaceholderProductImage($rawImgVal);
        $imgUrl = $hasRealPhoto ? manychatAbsoluteShopUrl($rawImgVal, $shopBaseUrl) : '';
        $hoverVideoUrl = manychatAbsoluteShopUrl($p['hoverVideo'] ?? '', $shopBaseUrl);
        $pid = isset($p['id']) ? trim((string)$p['id']) : '';
        $prodUrl = $pid !== '' ? (rtrim($shopBaseUrl, '/') . '/index.php?product=' . rawurlencode($pid)) : $shopBaseUrl;
        $title = trim((string)($p['nameMm'] ?? ($p['name'] ?? ($p['nameEn'] ?? 'ပုံ့ပုံ့ အိတ်'))));
        $codeVal = trim((string)($p['code'] ?? ($p['productCode'] ?? '')));
        $hidePrice = !empty($p['hidePrice']) || ((int)($p['price'] ?? 0) <= 0);
        $price = $hidePrice ? 0 : (int)($p['price'] ?? 0);
        $wholesalePrice = (!$hidePrice && isset($p['wholesalePrice'])) ? (int)$p['wholesalePrice'] : 0;

        if ($imgUrl !== '') {
            $productImages[] = $imgUrl;
        }
        $products[] = [
            'id'             => $pid,
            'name'           => $title,
            'code'           => $codeVal,
            'category'       => (string)($p['categoryMm'] ?? ($p['category'] ?? '')),
            'price'          => $price,
            'hidePrice'      => $hidePrice,
            'wholesalePrice' => $wholesalePrice,
            'stock'          => isset($p['stock']) ? (int)$p['stock'] : 0,
            'hasPhoto'       => $hasRealPhoto,
            'image'          => $imgUrl,
            'hoverVideo'     => $hoverVideoUrl,
            'url'            => $prodUrl,
        ];

        $subtitleParts = [];
        if ($codeVal !== '') {
            $subtitleParts[] = 'Code: ' . $codeVal;
        }
        $subtitleParts[] = $hidePrice ? 'ဈေးနှုန်းမေးရန်' : ('ဈေးနှုန်း: ' . number_format($price) . ' Ks');
        if ($wholesalePrice > 0) {
            $subtitleParts[] = 'လက်ကား: ' . number_format($wholesalePrice) . ' Ks';
        }
        if (!$hasRealPhoto) {
            $subtitleParts[] = 'ပုံမရှိသေးပါ';
        }
        $cardImg = $imgUrl !== '' ? $imgUrl : (rtrim($shopBaseUrl, '/') . '/assets/images/pontpont_logo.jpg');
        $mcCardElements[] = [
            'title'      => function_exists('mb_substr') ? mb_substr($title, 0, 75, 'UTF-8') : substr($title, 0, 75),
            'subtitle'   => function_exists('mb_substr') ? mb_substr(implode(' | ', $subtitleParts), 0, 75, 'UTF-8') : substr(implode(' | ', $subtitleParts), 0, 75),
            'image_url'  => $cardImg,
            'action_url' => $prodUrl,
            'buttons'    => [
                [
                    'type'    => 'url',
                    'caption' => '🛍️ အိတ်ကြည့်မည်',
                    'url'     => $prodUrl,
                ],
            ],
        ];
    }

    if (!empty($mcCardElements)) {
        $mcMessages[] = [
            'type'               => 'cards',
            'elements'           => $mcCardElements,
            'image_aspect_ratio' => 'square',
        ];
    }

    http_response_code(200);
    echo json_encode([
        // ManyChat Dynamic Content v2 format
        'version'       => 'v2',
        'content'       => [
            'messages' => $mcMessages,
        ],
        // Standard JSON fields for ManyChat Response Mapping
        'ok'            => !empty($aiResult['ok']),
        'reply'         => $replyText,
        'replyPlain'    => $plainReply,
        'sessionId'     => $sessionId,
        'channel'       => $channel,
        'provider'      => $aiResult['provider'] ?? null,
        'model'         => $aiResult['model'] ?? null,
        'fallback'      => !empty($aiResult['fallback']),
        'products'      => $products,
        'productCount'  => count($products),
        'productImages' => $productImages,
        'timestamp'     => gmdate('c'),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

http_response_code(405);
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'ok'    => false,
    'error' => 'Method Not Allowed',
], JSON_UNESCAPED_UNICODE);
