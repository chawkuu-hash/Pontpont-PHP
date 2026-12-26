<?php
/**
 * Pont Pont Handbag Shop (ပုံ့ပုံ့ အိတ်ဆိုင် - မန္တလေး)
 * Meta / Facebook User Data Deletion Callback Endpoint
 *
 * Implements Meta's Data Deletion Request Callback specification:
 * - Receives POST with `signed_request`
 * - Verifies HMAC-SHA256 signature using `facebook_app_secret`
 * - Records deletion completion and returns `{ "url": "...", "confirmation_code": "..." }`
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/ai_helper.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

if (!function_exists('base64UrlDecodeSafe')) {
    function base64UrlDecodeSafe($input) {
        $remainder = strlen($input) % 4;
        if ($remainder) {
            $input .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($input, '-_', '+/'), true);
    }
}

if (!function_exists('parseFacebookSignedRequest')) {
    function parseFacebookSignedRequest($signedRequest, $appSecret) {
        $parts = explode('.', (string)$signedRequest, 2);
        if (count($parts) !== 2) {
            return ['ok' => false, 'error' => 'Malformed signed_request'];
        }

        [$encodedSig, $encodedPayload] = $parts;
        $sig = base64UrlDecodeSafe($encodedSig);
        $payloadRaw = base64UrlDecodeSafe($encodedPayload);

        if ($sig === false || $payloadRaw === false) {
            return ['ok' => false, 'error' => 'Invalid base64url encoding in signed_request'];
        }

        $data = json_decode($payloadRaw, true);
        if (!is_array($data)) {
            return ['ok' => false, 'error' => 'Invalid JSON payload in signed_request'];
        }

        if (strtoupper((string)($data['algorithm'] ?? '')) !== 'HMAC-SHA256') {
            return ['ok' => false, 'error' => 'Unknown algorithm. Expected HMAC-SHA256'];
        }

        $expectedSig = hash_hmac('sha256', $encodedPayload, $appSecret, true);
        if (!hash_equals($expectedSig, $sig)) {
            return ['ok' => false, 'error' => 'Invalid signed_request signature'];
        }

        return ['ok' => true, 'data' => $data];
    }
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $baseUrl = rtrim(getShopBaseUrl(), '/');
    echo json_encode([
        'ok' => true,
        'service' => 'Pont Pont Handbag Shop - Meta Data Deletion Callback',
        'instructions_url' => $baseUrl . '/data-deletion.php',
        'privacy_policy_url' => $baseUrl . '/privacy-policy.php',
        'usage' => 'Send POST with form parameter signed_request from Meta Platform.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

$pdo = null;
$appSecret = trim((string)(getenv('FACEBOOK_APP_SECRET') ?: ''));
try {
    $pdo = getDb();
    $st = $pdo->prepare("SELECT `value` FROM `settings` WHERE `key` = 'facebook_app_secret' LIMIT 1");
    $st->execute();
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row && trim((string)$row['value']) !== '') {
        $appSecret = trim((string)$row['value']);
    }
} catch (\Throwable $e) {
    error_log('Data deletion DB init warning: ' . $e->getMessage());
}

if ($appSecret === '') {
    http_response_code(500);
    echo json_encode([
        'error' => 'Facebook App Secret is not configured. Save facebook_app_secret in Admin Dashboard > AI Chatbot > Facebook Page Auto Messaging.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$signedRequest = $_POST['signed_request'] ?? '';
if ($signedRequest === '') {
    $rawBody = file_get_contents('php://input');
    $jsonBody = json_decode($rawBody, true);
    if (is_array($jsonBody) && !empty($jsonBody['signed_request'])) {
        $signedRequest = $jsonBody['signed_request'];
    } else {
        parse_str($rawBody, $parsedBody);
        if (!empty($parsedBody['signed_request'])) {
            $signedRequest = $parsedBody['signed_request'];
        }
    }
}

if ($signedRequest === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Missing signed_request parameter']);
    exit;
}

$parsed = parseFacebookSignedRequest($signedRequest, $appSecret);
if (!$parsed['ok']) {
    http_response_code(403);
    echo json_encode(['error' => $parsed['error']]);
    exit;
}

$fbUserId = (string)($parsed['data']['user_id'] ?? 'unknown');
$confirmationCode = 'DEL-' . strtoupper(bin2hex(random_bytes(5)));
$nowUtc = gmdate('Y-m-d\TH:i:s\Z');

// Note: Pont Pont Messenger webhook processes incoming PSIDs statelessly without storing personal Facebook data in MySQL.
// Record the deletion confirmation so the user and Meta can inspect status on data-deletion.php.
if ($pdo) {
    try {
        $deletionDetails = 'Meta signed_request verified; no persistent Facebook user record found.';
        if ($fbUserId !== '' && $fbUserId !== 'unknown') {
            $uStmt = $pdo->prepare("SELECT id, email, role FROM `users` WHERE `facebookId` = ? LIMIT 1");
            $uStmt->execute([$fbUserId]);
            $fbLinkedUser = $uStmt->fetch(PDO::FETCH_ASSOC);
            if ($fbLinkedUser) {
                if (($fbLinkedUser['role'] ?? 'customer') === 'customer' && strpos((string)$fbLinkedUser['email'], '@facebook.pontpontbagshop.com') !== false) {
                    $delStmt = $pdo->prepare("DELETE FROM `users` WHERE `id` = ?");
                    $delStmt->execute([$fbLinkedUser['id']]);
                    $deletionDetails = 'Meta signed_request verified; Facebook Login customer profile deleted.';
                } else {
                    $unStmt = $pdo->prepare("UPDATE `users` SET `facebookId` = NULL WHERE `id` = ?");
                    $unStmt->execute([$fbLinkedUser['id']]);
                    $deletionDetails = 'Meta signed_request verified; Facebook Login link and Facebook data removed from account.';
                }
            }
        }
        $ins = $pdo->prepare("INSERT INTO `data_deletion_requests` (`confirmation_code`, `fb_user_id`, `status`, `details`, `requested_at`, `completed_at`) VALUES (?, ?, 'completed', ?, ?, ?)");
        $ins->execute([
            $confirmationCode,
            substr($fbUserId, 0, 128),
            $deletionDetails,
            $nowUtc,
            $nowUtc
        ]);
    } catch (\Throwable $e) {
        error_log('Data deletion log insert warning: ' . $e->getMessage());
    }
}

$baseUrl = rtrim(getShopBaseUrl($pdo), '/');
$statusUrl = $baseUrl . '/data-deletion.php?code=' . urlencode($confirmationCode);

http_response_code(200);
echo json_encode([
    'url' => $statusUrl,
    'confirmation_code' => $confirmationCode
], JSON_UNESCAPED_SLASHES);
