<?php
/**
 * Pont Pont Handbag Shop (ပုံ့ပုံ့ အိတ်ဆိုင် - မန္တလေး)
 * Make.com AI Chatbot Webhook Endpoint
 *
 * Handles:
 * 1. GET: Health check & Make.com integration guide (HTML or ?format=json)
 * 2. POST: Incoming Make.com HTTP/Webhook request -> Website AI (`processAiChatbotQuery`) -> JSON reply + product cards
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/ai_helper.php';

$pdo = null;
try {
    $pdo = getDb();
} catch (\Throwable $e) {
    error_log('Make.com Webhook DB connection error: ' . $e->getMessage());
}

header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Handle CORS preflight if needed
if ($method === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Webhook-Secret, X-Make-Secret');
    http_response_code(204);
    exit;
}

/**
 * Convert a relative asset path into an absolute shop URL.
 */
function makeAbsoluteShopUrl($path, $shopBaseUrl) {
    $path = trim((string)$path);
    if ($path === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return rtrim($shopBaseUrl, '/') . '/' . ltrim($path, '/');
}

/**
 * Strip basic Markdown syntax for plain-text messaging channels.
 */
function makePlainTextReply($text) {
    $plain = (string)$text;
    // Remove markdown image/video embeds ![alt](url) -> keep alt or remove
    $plain = preg_replace('/!\[([^\]]*)\]\([^)]+\)/u', '', $plain);
    // Convert markdown links [label](url) -> label (url)
    $plain = preg_replace('/\[([^\]]+)\]\(([^)]+)\)/u', '$1 ($2)', $plain);
    // Strip bold/italic/code backticks
    $plain = str_replace(['**', '__', '`'], '', $plain);
    // Collapse excessive blank lines
    $plain = preg_replace("/\n{3,}/", "\n\n", $plain);
    return trim($plain);
}

// --------------------------------------------------------------------------
// 1. GET: HEALTH CHECK & SETUP GUIDE
// --------------------------------------------------------------------------
if ($method === 'GET') {
    $shopBaseUrl = getShopBaseUrl($pdo);
    $webhookUrl = $shopBaseUrl . '/api/webhook_make.php';
    $wantsJson = (($_GET['format'] ?? '') === 'json')
        || (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'         => true,
            'service'    => 'Pont Pont Make.com AI Webhook',
            'webhookUrl' => $webhookUrl,
            'method'     => 'POST',
            'status'     => 'active',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    header('Content-Type: text/html; charset=utf-8');
    $safeUrl = htmlspecialchars($webhookUrl, ENT_QUOTES, 'UTF-8');
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Pont Pont Make.com AI Webhook</title><style>body{font-family:system-ui,sans-serif;padding:40px;background:#f8fafc;color:#1e293b;max-width:680px;margin:auto;line-height:1.6;}h1{color:#7c3aed;font-size:22px;}code,pre{background:#f1f5f9;padding:2px 6px;border-radius:6px;font-size:12px;}pre{padding:14px;overflow-x:auto;border:1px solid #e2e8f0;}.card{background:#fff;padding:24px;border-radius:16px;border:1px solid #cbd5e1;box-shadow:0 4px 6px -1px rgb(0 0 0 / 0.1);}</style></head><body><div class='card'><h1>⚡ Pont Pont Make.com AI Webhook</h1><p>ဤ Webhook Endpoint သည် Make.com (Integromat) Scenario များနှင့် Website AI Chatbot ကို တိုက်ရိုက် ချိတ်ဆက်အသုံးပြုရန် အဆင်သင့် ဖြစ်နေပါပြီရှင်။</p><ul><li><b>Webhook URL:</b> <code>{$safeUrl}</code></li><li><b>Method:</b> <code>POST</code> (<code>Content-Type: application/json</code>)</li><li><b>Optional Header:</b> <code>X-Webhook-Secret: YOUR_SECRET</code> (Admin Dashboard တွင် Secret သတ်မှတ်ထားပါက)</li></ul><p><b>Sample JSON Request Body:</b></p><pre>{\n  \"message\": \"ဘေးလွယ်အိတ် ဈေးဘယ်လောက်လဲ\",\n  \"sessionId\": \"make-user-123\",\n  \"userName\": \"Customer\",\n  \"channel\": \"make\"\n}</pre><p style='color:#64748b;font-size:12px;'>Status: Active &amp; Ready for Make.com HTTP / Webhook Requests.</p></div></body></html>";
    exit;
}

// --------------------------------------------------------------------------
// 2. POST: INCOMING MAKE.COM AI CHATBOT QUERY
// --------------------------------------------------------------------------
if ($method === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    $rawInput = file_get_contents('php://input');
    $payload = json_decode($rawInput, true);

    // Fallback to form-encoded POST if JSON body was not sent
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

    // Load Make.com webhook settings from MySQL (enabled by default unless explicitly set to '0')
    $makeSettings = [
        'enabled' => '1',
        'secret'  => '',
    ];
    try {
        $st = $pdo->query("SELECT `key`, `value` FROM `settings` WHERE `key` IN ('make_ai_enabled', 'make_webhook_secret')");
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            if ($r['key'] === 'make_ai_enabled') {
                $makeSettings['enabled'] = trim((string)$r['value']);
            }
            if ($r['key'] === 'make_webhook_secret') {
                $makeSettings['secret'] = trim((string)$r['value']);
            }
        }
    } catch (\Throwable $e) {
        error_log('Make.com settings read error: ' . $e->getMessage());
    }

    // Verify optional webhook secret when configured in Admin Dashboard
    if ($makeSettings['secret'] !== '') {
        $providedSecret = $_SERVER['HTTP_X_WEBHOOK_SECRET']
            ?? ($_SERVER['HTTP_X_MAKE_SECRET'] ?? '');

        if ($providedSecret === '' && !empty($_SERVER['HTTP_AUTHORIZATION'])) {
            if (preg_match('/^Bearer\s+(.+)$/i', trim($_SERVER['HTTP_AUTHORIZATION']), $m)) {
                $providedSecret = trim($m[1]);
            }
        }
        if ($providedSecret === '') {
            $providedSecret = trim((string)($_GET['secret'] ?? ($payload['secret'] ?? ($payload['apiKey'] ?? ($payload['token'] ?? '')))));
        }

        if ($providedSecret === '' || !hash_equals($makeSettings['secret'], $providedSecret)) {
            http_response_code(403);
            echo json_encode([
                'ok'    => false,
                'error' => 'Invalid or missing Make.com webhook secret.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    if ($makeSettings['enabled'] === '0') {
        http_response_code(200);
        echo json_encode([
            'ok'       => false,
            'disabled' => true,
            'reply'    => 'Make.com AI Webhook ဝန်ဆောင်မှုကို Admin Dashboard မှ ခေတ္တပိတ်ထားပါသည်ရှင်။',
            'products' => [],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Extract customer message from common Make.com field names
    $message = '';
    foreach (['message', 'text', 'query', 'prompt', 'userMessage', 'content', 'body'] as $field) {
        if (isset($payload[$field]) && is_string($payload[$field]) && trim($payload[$field]) !== '') {
            $message = trim($payload[$field]);
            break;
        }
    }

    if ($message === '') {
        http_response_code(400);
        echo json_encode([
            'ok'    => false,
            'error' => 'Missing message text. Send JSON {"message": "..."}.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Extract optional sender / session metadata
    $rawUserId = '';
    foreach (['userId', 'user_id', 'senderId', 'sender_id', 'chatId', 'chat_id'] as $field) {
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
        $sessionId = (strpos($rawSessionId, 'make-') === 0) ? $rawSessionId : ('make-' . $rawSessionId);
    } elseif ($rawUserId !== '') {
        $sessionId = 'make-' . $rawUserId;
    } else {
        $sessionId = 'make-default';
    }
    $sessionId = substr($sessionId, 0, 80);

    $userId = $rawUserId !== '' ? substr($rawUserId, 0, 50) : null;

    $userName = 'Make.com User';
    foreach (['userName', 'user_name', 'senderName', 'sender_name', 'name'] as $field) {
        if (isset($payload[$field]) && is_string($payload[$field]) && trim($payload[$field]) !== '') {
            $userName = substr(trim($payload[$field]), 0, 100);
            break;
        }
    }

    $userEmail = null;
    foreach (['userEmail', 'user_email', 'email'] as $field) {
        if (isset($payload[$field]) && is_string($payload[$field]) && trim($payload[$field]) !== '') {
            $userEmail = substr(trim($payload[$field]), 0, 150);
            break;
        }
    }

    $channel = 'make';
    if (isset($payload['channel']) && is_string($payload['channel']) && trim($payload['channel']) !== '') {
        $sanitizedChannel = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($payload['channel']));
        if ($sanitizedChannel !== '') {
            $channel = substr($sanitizedChannel, 0, 20);
        }
    }

    // Use provided history array or load recent turns from ai_chat_logs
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
        $history = getRecentTelegramChatHistory($pdo, $sessionId, 6);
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

    // Normalize product list with absolute URLs for Make.com scenarios
    $shopBaseUrl = getShopBaseUrl($pdo);
    $products = [];
    $productImages = [];
    foreach ($rawProducts as $p) {
        if (!is_array($p)) {
            continue;
        }
        $rawImgVal = trim((string)($p['image'] ?? ''));
        $hasRealPhoto = !isPlaceholderProductImage($rawImgVal);
        $imgUrl = $hasRealPhoto ? makeAbsoluteShopUrl($rawImgVal, $shopBaseUrl) : '';
        $hoverVideoUrl = makeAbsoluteShopUrl($p['hoverVideo'] ?? '', $shopBaseUrl);
        $pid = isset($p['id']) ? trim((string)$p['id']) : '';
        $hidePrice = !empty($p['hidePrice']) || ((int)($p['price'] ?? 0) <= 0);
        if ($imgUrl !== '') {
            $productImages[] = $imgUrl;
        }
        $products[] = [
            'id'             => $pid,
            'name'           => (string)($p['nameMm'] ?? ($p['name'] ?? ($p['nameEn'] ?? ''))),
            'code'           => (string)($p['productCode'] ?? ($p['code'] ?? '')),
            'category'       => (string)($p['categoryMm'] ?? ($p['category'] ?? '')),
            'price'          => $hidePrice ? 0 : (int)($p['price'] ?? 0),
            'hidePrice'      => $hidePrice,
            'priceText'      => (string)($p['priceText'] ?? ($hidePrice ? 'ဈေးနှုန်းမေးရန်' : (number_format((int)($p['price'] ?? 0)) . ' Ks'))),
            'wholesalePrice' => (!$hidePrice && isset($p['wholesalePrice'])) ? (int)$p['wholesalePrice'] : 0,
            'stock'          => isset($p['stock']) ? (int)$p['stock'] : 0,
            'hasPhoto'       => $hasRealPhoto,
            'image'          => $imgUrl,
            'hoverVideo'     => $hoverVideoUrl,
            'url'            => $pid !== '' ? (rtrim($shopBaseUrl, '/') . '/?product=' . rawurlencode($pid)) : $shopBaseUrl,
        ];
    }

    http_response_code(200);
    echo json_encode([
        'ok'            => !empty($aiResult['ok']),
        'reply'         => $replyText,
        'replyPlain'    => makePlainTextReply($replyText),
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
