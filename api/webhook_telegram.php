<?php
/**
 * Pont Pont Handbag Shop (ပုံ့ပုံ့ အိတ်ဆိုင် - မန္တလေး)
 * Telegram Bot Webhook Endpoint (AI Live Chatbot Auto-Response)
 *
 * Handles:
 * 1. GET: Health check & Webhook setup instructions
 * 2. POST: Incoming Telegram Bot API updates -> Website AI (`processAiChatbotQuery`) -> Reply & Product Photos
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/ai_helper.php';

$pdo = null;
try {
    $pdo = getDb();
} catch (\Throwable $e) {
    error_log('Telegram Webhook DB connection error: ' . $e->getMessage());
}

header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// --------------------------------------------------------------------------
// 1. GET: HEALTH CHECK PAGE
// --------------------------------------------------------------------------
if ($method === 'GET') {
    header('Content-Type: text/html; charset=utf-8');
    $webhookUrl = htmlspecialchars(getShopBaseUrl($pdo) . '/api/webhook_telegram.php', ENT_QUOTES, 'UTF-8');
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Pont Pont Telegram AI Webhook</title><style>body{font-family:system-ui,sans-serif;padding:40px;background:#f8fafc;color:#1e293b;max-width:620px;margin:auto;line-height:1.6;}h1{color:#0284c7;font-size:22px;}code{background:#e2e8f0;padding:2px 6px;border-radius:4px;font-size:13px;}.card{background:#fff;padding:24px;border-radius:16px;border:1px solid #cbd5e1;box-shadow:0 4px 6px -1px rgb(0 0 0 / 0.1);}</style></head><body><div class='card'><h1>✈️ Pont Pont Telegram AI Webhook</h1><p>ဤ Webhook Endpoint သည် ပုံ့ပုံ့ အိတ်ဆိုင် Telegram Bot နှင့် Website AI Chatbot ချိတ်ဆက်မှုအတွက် အဆင်သင့် ဖြစ်နေပါပြီရှင်။</p><ul><li><b>Webhook URL:</b> <code>{$webhookUrl}</code></li><li><b>Setup:</b> Admin Dashboard &gt; AI Chatbot &gt; Telegram Bot Auto Messaging တွင် &quot;Webhook ချိတ်ဆက်မည်&quot; ကို နှိပ်၍ တိုက်ရိုက် ချိတ်ဆက်နိုင်ပါသည်</li></ul><p style='color:#64748b;font-size:12px;'>Status: Active &amp; Waiting for Telegram Bot Updates.</p></div></body></html>";
    exit;
}

// --------------------------------------------------------------------------
// 2. POST: INCOMING TELEGRAM WEBHOOK UPDATES
// --------------------------------------------------------------------------
if ($method === 'POST') {
    $rawInput = file_get_contents('php://input');
    $update = json_decode($rawInput, true);

    if (!is_array($update)) {
        http_response_code(400);
        echo 'INVALID_PAYLOAD';
        exit;
    }

    if (!$pdo) {
        http_response_code(500);
        echo 'DB_UNAVAILABLE';
        exit;
    }

    // Load Telegram Bot & AI Auto-Reply settings from MySQL
    $tgSettings = [
        'token'   => '',
        'enabled' => '0',
        'secret'  => '',
    ];
    try {
        $st = $pdo->query("SELECT `key`, `value` FROM `settings` WHERE `key` IN ('telegram_bot_token', 'telegram_ai_enabled', 'telegram_webhook_secret')");
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            if ($r['key'] === 'telegram_bot_token') $tgSettings['token'] = trim((string)$r['value']);
            if ($r['key'] === 'telegram_ai_enabled') $tgSettings['enabled'] = trim((string)$r['value']);
            if ($r['key'] === 'telegram_webhook_secret') $tgSettings['secret'] = trim((string)$r['value']);
        }
    } catch (\Throwable $e) {
        error_log('Telegram settings read error: ' . $e->getMessage());
    }

    // Verify Telegram X-Telegram-Bot-Api-Secret-Token when configured
    if ($tgSettings['secret'] !== '') {
        $headerSecret = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';
        if ($headerSecret === '' || !hash_equals($tgSettings['secret'], $headerSecret)) {
            http_response_code(403);
            echo 'INVALID_SECRET_TOKEN';
            exit;
        }
    }

    // Acknowledge immediately if Telegram AI auto-reply is disabled or token is missing
    if ($tgSettings['enabled'] !== '1' || $tgSettings['token'] === '') {
        http_response_code(200);
        echo 'EVENT_RECEIVED_AUTOREPLY_DISABLED';
        exit;
    }

    $msg = $update['message'] ?? null;
    if (!is_array($msg) || empty($msg['chat']['id'])) {
        http_response_code(200);
        echo 'NO_MESSAGE';
        exit;
    }

    // Ignore messages sent by bots
    if (!empty($msg['from']['is_bot'])) {
        http_response_code(200);
        echo 'IGNORED_BOT';
        exit;
    }

    $botToken = $tgSettings['token'];
    $chatId = $msg['chat']['id'];
    $chatType = $msg['chat']['type'] ?? 'private';
    $messageId = $msg['message_id'] ?? null;

    // Extract text or media caption
    $userText = '';
    if (isset($msg['text']) && is_string($msg['text'])) {
        $userText = trim($msg['text']);
    } elseif (isset($msg['caption']) && is_string($msg['caption'])) {
        $userText = trim($msg['caption']);
    } elseif (!empty($msg['photo'])) {
        $userText = 'အိတ်ဒီဇိုင်းများနှင့် ပုံများ ကြည့်ရှုလိုပါသည်';
    }

    if ($userText === '') {
        http_response_code(200);
        echo 'EMPTY_MESSAGE';
        exit;
    }

    // In group/supergroup chats (e.g. if sharing with Order Alert group), only reply to /commands or replies to the bot
    if ($chatType !== 'private') {
        $isCommand = (strpos($userText, '/') === 0);
        $isReplyToBot = !empty($msg['reply_to_message']['from']['is_bot']);
        if (!$isCommand && !$isReplyToBot) {
            http_response_code(200);
            echo 'IGNORED_GROUP_CHAT';
            exit;
        }
    }

    // Build readable sender display name for Admin Chat History
    $from = $msg['from'] ?? [];
    $fullName = trim(($from['first_name'] ?? '') . ' ' . ($from['last_name'] ?? ''));
    $tgUsername = !empty($from['username']) ? '@' . $from['username'] : '';
    if ($fullName !== '' && $tgUsername !== '') {
        $displayName = "{$fullName} ({$tgUsername})";
    } elseif ($fullName !== '') {
        $displayName = $fullName;
    } elseif ($tgUsername !== '') {
        $displayName = $tgUsername;
    } else {
        $displayName = 'Telegram (' . $chatId . ')';
    }

    $sessionId = 'tg-' . $chatId;
    $userId = isset($from['id']) ? (string)$from['id'] : (string)$chatId;
    $shopBaseUrl = getShopBaseUrl($pdo);

    // Show "typing..." status in Telegram
    sendTelegramChatAction($botToken, $chatId, 'typing');

    // Handle /start and /help commands cleanly
    if (preg_match('#^/(start|help)(?:@\S+)?(?:\s+.*)?$#i', $userText)) {
        $welcomeMsg = "မင်္ဂလာပါရှင် 👋 ပုံ့ပုံ့ အိတ်ဆိုင် (မန္တလေး) မှ ကြိုဆိုပါတယ်။";
        try {
            $cfgStmt = $pdo->query("SELECT `welcomeMessageMm` FROM `chatbot_config` WHERE `id` = 1 LIMIT 1");
            $cfgRow = $cfgStmt->fetch(PDO::FETCH_ASSOC);
            if ($cfgRow && trim((string)$cfgRow['welcomeMessageMm']) !== '') {
                $welcomeMsg = trim((string)$cfgRow['welcomeMessageMm']);
            }
        } catch (\Throwable $e) {}

        $replyText = $welcomeMsg . "\n\n"
            . "မေးမြန်းနိုင်သော အကြောင်းအရာများ:\n"
            . "• 👜 အိတ်ဒီဇိုင်းများနှင့် ဈေးနှုန်း/ပုံများ (ဥပမာ - 'အိတ်ပုံပြပါ', 'ဘေးလွယ်အိတ် ဈေးဘယ်လောက်လဲ')\n"
            . "• 📦 လက်ကားဈေးနှုန်းနှင့် ကူပွန်လျှော့ဈေးများ\n"
            . "• 🚚 မန္တလေး/ရန်ကုန်/နယ် ပို့ဆောင်ခနှင့် ကားဂိတ်\n"
            . "• 📍 ဆိုင်လိပ်စာ၊ ဖုန်းနံပါတ်နှင့် KPay/WavePay";

        logAiChatTurn($pdo, [
            'sessionId'   => $sessionId,
            'channel'     => 'telegram',
            'userId'      => $userId,
            'userName'    => $displayName,
            'userEmail'   => null,
            'userMessage' => $userText,
            'botReply'    => $replyText,
            'provider'    => 'system',
            'model'       => 'telegram-welcome',
        ]);

        sendTelegramTextReply($botToken, $chatId, $replyText, $chatType !== 'private' ? $messageId : null);
        http_response_code(200);
        echo 'OK';
        exit;
    }

    // Load recent conversation turns for context
    $history = getRecentTelegramChatHistory($pdo, $sessionId, 6);

    // Strip leading /command prefix if used in groups (e.g. "/ai price")
    $cleanQuery = preg_replace('#^/[a-z0-9_]+(?:@\S+)?\s*#i', '', $userText);
    if ($cleanQuery === '') {
        $cleanQuery = $userText;
    }

    // Query unified Website AI Chatbot engine (Live MySQL Shop Context only)
    $aiResult = processAiChatbotQuery($pdo, $cleanQuery, $history);
    $replyText = $aiResult['reply'] ?? 'မင်္ဂလာပါရှင့် 🙏 ပုံ့ပုံ့ အိတ်ဆိုင် (မန္တလေး) မှ ကြိုဆိုပါတယ်ရှင့်။ ဘာများ ကူညီပေးရမလဲရှင်။';
    $products = $aiResult['products'] ?? [];

    logAiChatTurn($pdo, [
        'sessionId'   => $sessionId,
        'channel'     => 'telegram',
        'userId'      => $userId,
        'userName'    => $displayName,
        'userEmail'   => null,
        'userMessage' => $userText,
        'botReply'    => $replyText,
        'provider'    => $aiResult['provider'] ?? null,
        'model'       => $aiResult['model'] ?? null,
    ]);

    sendTelegramTextReply($botToken, $chatId, $replyText, $chatType !== 'private' ? $messageId : null);

    if (!empty($products)) {
        sendTelegramProductCards($botToken, $chatId, $products, $shopBaseUrl);
    }

    http_response_code(200);
    echo 'OK';
    exit;
}

http_response_code(405);
echo 'Method Not Allowed';
