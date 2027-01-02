<?php
/**
 * Pont Pont Handbag Shop - Core REST API
 * Compatible with Next.js API, Flutter Mobile App, and Bluehost Web Hosting
 */

// Enable error reporting for debugging if needed, but output clean JSON
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
ini_set('display_errors', 0);

// Setup CORS and JSON headers (Strict Origin Allowlist to prevent credentialed CSRF/CORS abuse)
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowedHosts = ['pontpontbagshop.com', 'www.pontpontbagshop.com', 'fgk.ije.mybluehost.me', 'localhost', '127.0.0.1'];
if (!empty($_SERVER['HTTP_HOST'])) {
    $currentHost = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST']));
    if ($currentHost !== '') $allowedHosts[] = $currentHost;
}
$originAllowed = false;
if ($origin !== '') {
    $parsedOrigin = parse_url($origin);
    $originHost = strtolower($parsedOrigin['host'] ?? '');
    $originScheme = strtolower($parsedOrigin['scheme'] ?? '');
    if (in_array($originScheme, ['http', 'https'], true) && in_array($originHost, $allowedHosts, true)) {
        $originAllowed = true;
    }
}

if ($originAllowed) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
} elseif ($origin === '') {
    header('Access-Control-Allow-Origin: *');
}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, Cookie');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    if ($origin !== '' && !$originAllowed) {
        http_response_code(403);
        exit;
    }
    http_response_code(204);
    exit;
}

// Block untrusted cross-origin state-changing POST requests from browsers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $origin !== '' && !$originAllowed) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Forbidden: Untrusted origin.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/ai_helper.php';

$SESSION_COOKIE_NAME = 'pontpont_session';

// Helper: Determine if current connection is HTTPS
function isHttpsRequest() {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
}

// Supported cities (delivery fees abolished)
$CITIES = [
    ['name' => 'Mandalay (မန္တလေး - မြို့တွင်း)', 'fee' => 0],
    ['name' => 'Pyin Oo Lwin (ပြင်ဦးလွင်)', 'fee' => 0],
    ['name' => 'Sagaing / Monywa (စစ်ကိုင်း / မုံရွာ)', 'fee' => 0],
    ['name' => 'Yangon (ရန်ကုန်)', 'fee' => 0],
    ['name' => 'Naypyidaw (နေပြည်တော်)', 'fee' => 0],
    ['name' => 'Taunggyi (တောင်ကြီး)', 'fee' => 0],
    ['name' => 'Magway / Pakokku (မကွေး / ပခုက္ကူ)', 'fee' => 0],
    ['name' => 'Other Cities / ကားဂိတ်တင် (အခြားမြို့များ)', 'fee' => 0],
];

// Helper: Return city list with zero delivery fee (Delivery Fee & Zones abolished)
function getDeliveryConfig($pdo, $defaultCities) {
    return [
        'zones'         => $defaultCities,
        'freeEnabled'   => false,
        'freeThreshold' => 0,
    ];
}

// Helper: Sign session token
function createSessionToken($userId) {
    $payload = $userId . '.' . time();
    $sig = hash_hmac('sha256', $payload, APP_SECRET_KEY);
    return $payload . '.' . $sig;
}

// Helper: Verify session token (with expiration check)
function verifySessionToken($token) {
    if (!$token || !is_string($token)) return null;
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;
    list($userId, $timestamp, $sig) = $parts;

    // Enforce token validity: 7 days (604800 seconds)
    $time = (int)$timestamp;
    $now = time();
    if ($now - $time > 604800 || $time > $now + 300) {
        return null;
    }

    $payload = $userId . '.' . $timestamp;
    $expectedSig = hash_hmac('sha256', $payload, APP_SECRET_KEY);
    if (hash_equals($expectedSig, $sig)) {
        return $userId;
    }
    return null;
}

// Helper: Get authenticated user from session cookie or headers
function getAuthenticatedUser($pdo) {
    global $SESSION_COOKIE_NAME;

    $token = null;
    if (!empty($_COOKIE[$SESSION_COOKIE_NAME])) {
        $token = $_COOKIE[$SESSION_COOKIE_NAME];
    } elseif (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        $auth = trim($_SERVER['HTTP_AUTHORIZATION']);
        if (preg_match('/Bearer\s+(\S+)/i', $auth, $matches)) {
            $token = $matches[1];
        }
    } elseif (!empty($_SERVER['HTTP_COOKIE'])) {
        if (preg_match('/' . preg_quote($SESSION_COOKIE_NAME) . '=([^;]+)/', $_SERVER['HTTP_COOKIE'], $matches)) {
            $token = urldecode($matches[1]);
        }
    }

    $userId = verifySessionToken($token);

    if ($userId) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if ($user) {
            return $user;
        }
    }

    return null;
}

// Helper: Sanitize user object (remove password)
function sanitizeUser($user) {
    if (!$user) return null;
    $safe = $user;
    unset($safe['password']);
    return $safe;
}

// Helper: Send Telegram Order Notification Alert
function sendTelegramOrderAlert($pdo, $order) {
    try {
        $stmt = $pdo->prepare("SELECT `key`, `value` FROM settings WHERE `key` IN ('telegram_bot_token', 'telegram_chat_id', 'telegram_enabled')");
        $stmt->execute();
        $settings = [];
        while ($row = $stmt->fetch()) {
            $settings[$row['key']] = $row['value'];
        }

        if (empty($settings['telegram_enabled']) || $settings['telegram_enabled'] !== '1') {
            return;
        }

        $botToken = trim($settings['telegram_bot_token'] ?? '');
        $chatIdRaw = trim($settings['telegram_chat_id'] ?? '');
        $chatIds = array_values(array_unique(array_filter(preg_split('/[\s,;]+/', $chatIdRaw) ?: [], static function ($id) {
            return trim((string)$id) !== '';
        })));

        if (!$botToken || empty($chatIds)) {
            return;
        }

        $itemsText = "";
        if (!empty($order['items']) && is_array($order['items'])) {
            foreach ($order['items'] as $idx => $it) {
                $num = $idx + 1;
                $codePrefix = !empty($it['productCode']) ? "[{$it['productCode']}] " : "";
                $name = !empty($it['nameMm']) ? $it['nameMm'] : (!empty($it['nameEn']) ? $it['nameEn'] : 'Handbag');
                $color = !empty($it['selectedColor']) ? " ({$it['selectedColor']})" : "";
                $qty = $it['quantity'] ?? 1;
                $price = number_format($it['price'] ?? 0);
                $itemsText .= "  {$num}. {$codePrefix}{$name}{$color} x {$qty} = {$price} Ks\n";
            }
        }

        $msg = "🛍️ <b>အော်ဒါအသစ် ရောက်ရှိပါသည်! (New Order)</b>\n\n";
        $msg .= "🆔 <b>Order ID:</b> <code>{$order['id']}</code>\n";
        $msg .= "👤 <b>ဝယ်သူအမည်:</b> " . htmlspecialchars($order['customerName'] ?? '') . "\n";
        $msg .= "📞 <b>ဖုန်းနံပါတ်:</b> " . htmlspecialchars($order['phone'] ?? '') . "\n";
        $msg .= "📍 <b>မြို့နယ်:</b> " . htmlspecialchars($order['city'] ?? '') . "\n";
        $msg .= "🏠 <b>လိပ်စာ:</b> " . htmlspecialchars($order['address'] ?? '') . "\n";
        if (!empty($order['note'])) {
            $msg .= "📝 <b>မှတ်ချက်:</b> " . htmlspecialchars($order['note']) . "\n";
        }
        $msg .= "💳 <b>ငွေချေစနစ်:</b> " . ($order['paymentMethod'] ?? 'COD') . "\n";
        if (!empty($order['transactionRef'])) {
            $msg .= "🔢 <b>Transaction Ref:</b> <code>" . htmlspecialchars($order['transactionRef']) . "</code>\n";
        }
        if (!empty($order['couponCode'])) {
            $msg .= "🏷️ <b>ကူပွန်:</b> <code>" . htmlspecialchars($order['couponCode']) . "</code>\n";
        }
        if (!empty($order['paymentSlip'])) {
            $msg .= "🖼️ <b>ငွေလွှဲပြေစာ:</b> ပါရှိပါသည်\n";
        }
        $msg .= "\n📦 <b>မှာယူထားသော ပစ္စည်းများ:</b>\n{$itemsText}\n";
        $msg .= "💰 <b>စုစုပေါင်း ကျသင့်ငွေ:</b> <b>" . number_format($order['total'] ?? 0) . " Ks</b>\n";
        $msg .= "📅 <b>အချိန်:</b> " . gmdate('Y-m-d H:i:s') . " UTC\n";

        $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
        foreach ($chatIds as $targetChatId) {
            $postData = http_build_query([
                'chat_id' => $targetChatId,
                'text' => $msg,
                'parse_mode' => 'HTML'
            ]);

            $opts = [
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                    'content' => $postData,
                    'timeout' => 5
                ]
            ];
            $context = stream_context_create($opts);
            @file_get_contents($url, false, $context);
        }
    } catch (\Throwable $t) {
        error_log('Telegram alert error: ' . $t->getMessage());
    }
}

// Helper: Handle secure image uploads (file or base64 data)
/**
 * Resize and compress an uploaded image in place when PHP GD is available.
 */
function optimizeUploadedImage($filePath, $mime, $maxDim = 1600) {
    if (!function_exists('imagecreatetruecolor') || !file_exists($filePath)) {
        return;
    }
    $info = @getimagesize($filePath);
    if (!$info || empty($info[0]) || empty($info[1])) {
        return;
    }
    $w = (int)$info[0];
    $h = (int)$info[1];

    $src = null;
    if ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
        $src = @imagecreatefromjpeg($filePath);
    } elseif ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
        $src = @imagecreatefrompng($filePath);
    } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
        $src = @imagecreatefromwebp($filePath);
    }
    if (!$src) {
        return;
    }

    $scale = 1.0;
    if ($w > $maxDim || $h > $maxDim) {
        $scale = min($maxDim / $w, $maxDim / $h);
    }
    $newW = max(1, (int)round($w * $scale));
    $newH = max(1, (int)round($h * $scale));

    $dst = imagecreatetruecolor($newW, $newH);
    if ($mime === 'image/png' || $mime === 'image/webp') {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $newW, $newH, $transparent);
    }
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);

    if ($mime === 'image/jpeg') {
        @imagejpeg($dst, $filePath, 82);
    } elseif ($mime === 'image/png') {
        @imagepng($dst, $filePath, 6);
    } elseif ($mime === 'image/webp' && function_exists('imagewebp')) {
        @imagewebp($dst, $filePath, 82);
    }

    imagedestroy($src);
    imagedestroy($dst);
}

function handleSecureImageUpload($fileOrBase64, $subDir, $prefix = 'img') {
    $uploadDir = __DIR__ . '/../assets/uploads/' . $subDir . '/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0775, true);
    }

    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];

    // Case 1: Standard $_FILES upload
    if (is_array($fileOrBase64) && isset($fileOrBase64['tmp_name'])) {
        if ($fileOrBase64['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Upload error code: ' . $fileOrBase64['error']];
        }
        if ($fileOrBase64['size'] > 5 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'ပုံအရွယ်အစားသည် 5MB ထက် မကျော်ရပါ'];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $fileOrBase64['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowedMimes)) {
            return ['ok' => false, 'error' => 'လက်ခံသော ပုံအမျိုးအစားများမှာ JPG, PNG, WEBP သာ ဖြစ်ပါသည်'];
        }

        $ext = strtolower(pathinfo($fileOrBase64['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts)) {
            $ext = ($mime === 'image/png') ? 'png' : (($mime === 'image/webp') ? 'webp' : 'jpg');
        }

        $filename = $prefix . '_' . bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
        $destPath = $uploadDir . $filename;

        if (move_uploaded_file($fileOrBase64['tmp_name'], $destPath)) {
            optimizeUploadedImage($destPath, $mime);
            chmod($destPath, 0664);
            return ['ok' => true, 'url' => 'assets/uploads/' . $subDir . '/' . $filename];
        }
        return ['ok' => false, 'error' => 'ဖိုင်သိမ်းဆည်းမှု မအောင်မြင်ပါ'];
    }

    // Case 2: Base64 data string (data:image/png;base64,...)
    if (is_string($fileOrBase64) && !empty($fileOrBase64)) {
        if (preg_match('/^data:image\/([a-zA-Z0-9]+);base64,(.+)$/s', $fileOrBase64, $matches)) {
            $base64Data = $matches[2];
        } else {
            $base64Data = $fileOrBase64;
        }

        $decoded = base64_decode($base64Data, true);
        if ($decoded === false || strlen($decoded) === 0) {
            return ['ok' => false, 'error' => 'Invalid image data'];
        }

        if (strlen($decoded) > 5 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'ပုံအရွယ်အစားသည် 5MB ထက် မကျော်ရပါ'];
        }

        // Verify actual image bytes via finfo and getimagesizefromstring (prevents HTML/SVG/polyglot uploads)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_buffer($finfo, $decoded) : '';
        if ($finfo) finfo_close($finfo);
        $imgInfo = @getimagesizefromstring($decoded);
        if (!in_array($mime, $allowedMimes, true) || $imgInfo === false) {
            return ['ok' => false, 'error' => 'လက်ခံသော ပုံအမျိုးအစားများမှာ JPG, PNG, WEBP သာ ဖြစ်ပါသည်'];
        }

        $ext = ($mime === 'image/png') ? 'png' : (($mime === 'image/webp') ? 'webp' : 'jpg');
        $filename = $prefix . '_' . bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
        $destPath = $uploadDir . $filename;

        if (file_put_contents($destPath, $decoded)) {
            optimizeUploadedImage($destPath, $mime);
            chmod($destPath, 0664);
            return ['ok' => true, 'url' => 'assets/uploads/' . $subDir . '/' . $filename];
        }
        return ['ok' => false, 'error' => 'ဖိုင်သိမ်းဆည်းမှု မအောင်မြင်ပါ'];
    }

    return ['ok' => false, 'error' => 'ပုံဖိုင် မတွေ့ရှိပါ'];
}

// Helper: Handle secure mouse-over video uploads (MP4, WebM, MOV up to 25MB)
function handleSecureVideoUpload($file, $subDir = 'videos', $prefix = 'vid') {
    if (!is_array($file) || !isset($file['error'])) {
        return ['ok' => false, 'error' => 'ဗီဒီယိုဖိုင် မတွေ့ရှိပါ'];
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'ဗီဒီယိုဖိုင်သည် Server ခွင့်ပြုထားသော Upload Size ထက် ကြီးနေပါသည် (25MB အောက် ချုံ့၍ တင်ပေးပါ)'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'Video upload error code: ' . $file['error']];
    }
    if ($file['size'] > 25 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'ဗီဒီယိုဖိုင် အရွယ်အစားသည် 25MB ထက် မကျော်ရပါ'];
    }

    $allowedExts = ['mp4', 'webm', 'mov'];
    $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return ['ok' => false, 'error' => 'လက်ခံသော ဗီဒီယိုဖိုင်များမှာ MP4, WEBM, MOV သာ ဖြစ်ပါသည်'];
    }

    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string)finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo) finfo_close($finfo);
    }
    $allowedMimes = ['video/mp4', 'video/webm', 'video/quicktime', 'application/mp4', 'video/x-m4v'];
    $mimeOk = in_array($mime, $allowedMimes, true);
    if (!$mimeOk) {
        // Fallback header signature check for MP4/MOV (ftyp) or WebM (EBML) when libmagic reports octet-stream
        $head = @file_get_contents($file['tmp_name'], false, null, 0, 16);
        if ($head !== false && strlen($head) >= 8) {
            if (($ext === 'mp4' || $ext === 'mov') && substr($head, 4, 4) === 'ftyp') {
                $mimeOk = true;
            } elseif ($ext === 'webm' && substr($head, 0, 4) === "\x1A\x45\xDF\xA3") {
                $mimeOk = true;
            }
        }
    }
    if (!$mimeOk) {
        return ['ok' => false, 'error' => 'ဗီဒီယိုဖိုင် Format မမှန်ကန်ပါ (MP4, WEBM, MOV ဖိုင်အစစ်သာ တင်ပေးပါ)'];
    }

    $uploadDir = __DIR__ . '/../assets/uploads/' . $subDir . '/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0775, true);
    }

    $filename = $prefix . '_' . bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
    $destPath = $uploadDir . $filename;

    if (move_uploaded_file($file['tmp_name'], $destPath)) {
        @chmod($destPath, 0664);
        return ['ok' => true, 'url' => 'assets/uploads/' . $subDir . '/' . $filename];
    }
    return ['ok' => false, 'error' => 'ဗီဒီယိုဖိုင် သိမ်းဆည်းမှု မအောင်မြင်ပါ'];
}

function sanitizeProductHoverVideo($val) {
    $v = trim((string)$val);
    if ($v === '') {
        return null;
    }
    if (preg_match('#^(assets/uploads/videos/|https?://)#i', $v)) {
        return mb_substr($v, 0, 500);
    }
    return null;
}

function sanitizePaymentSlipPath($rawVal) {
    $v = trim((string)$rawVal);
    if ($v === '' || strpos($v, '..') !== false) {
        return null;
    }
    if (preg_match('#(?:^|/)(assets/uploads/slips/[a-zA-Z0-9_.\-]+)(?:\?.*)?$#', $v, $m)) {
        return mb_substr($m[1], 0, 250);
    }
    return null;
}

// Helper: Check if a product has a real uploaded image (not empty and not default placeholder logo)
function productHasUploadedImage($image, $colors = []) {
    $img = trim((string)$image);
    if ($img !== '' && stripos($img, 'pontpont_logo.jpg') === false) {
        return true;
    }
    if (is_array($colors)) {
        foreach ($colors as $c) {
            if (!is_array($c)) continue;
            $cImg = trim((string)($c['image'] ?? ''));
            if ($cImg !== '' && stripos($cImg, 'pontpont_logo.jpg') === false) {
                return true;
            }
        }
    }
    return false;
}

// Helper: Record product upload / edit activity per date (Myanmar Time UTC+6:30)
function recordProductActivity($pdo, $prodData, $actionType, $sessionUser, $nowIso = null) {
    try {
        $ts = time();
        $nowIso = $nowIso ?: gmdate('Y-m-d\TH:i:s\Z', $ts);
        $mmDate = gmdate('Y-m-d', $ts + 23400);
        $colors = isset($prodData['colors']) && is_array($prodData['colors']) ? $prodData['colors'] : [];
        $hasImg = productHasUploadedImage($prodData['image'] ?? '', $colors) ? 1 : 0;
        $actorName = trim((string)($sessionUser['name'] ?? ($sessionUser['email'] ?? 'Admin')));
        $actorEmail = !empty($sessionUser['email']) ? trim((string)$sessionUser['email']) : null;
        $act = ($actionType === 'added') ? 'added' : 'edited';

        $stmt = $pdo->prepare("
            INSERT INTO product_records
                (productId, productCode, nameEn, nameMm, category, categoryMm, price, image, hasUploadedImage, actionType, recordDate, actorName, actorEmail, createdAt)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                productCode = VALUES(productCode),
                nameEn = VALUES(nameEn),
                nameMm = VALUES(nameMm),
                category = VALUES(category),
                categoryMm = VALUES(categoryMm),
                price = VALUES(price),
                image = VALUES(image),
                hasUploadedImage = VALUES(hasUploadedImage),
                actionType = IF(actionType = 'added', 'added', VALUES(actionType)),
                actorName = VALUES(actorName),
                actorEmail = VALUES(actorEmail),
                createdAt = VALUES(createdAt)
        ");
        $stmt->execute([
            (string)($prodData['id'] ?? ''),
            !empty($prodData['productCode']) ? (string)$prodData['productCode'] : null,
            (string)($prodData['nameEn'] ?? ''),
            (string)($prodData['nameMm'] ?? ''),
            (string)($prodData['category'] ?? ''),
            (string)($prodData['categoryMm'] ?? ''),
            (int)($prodData['price'] ?? 0),
            (string)($prodData['image'] ?? ''),
            $hasImg,
            $act,
            $mmDate,
            $actorName,
            $actorEmail,
            $nowIso
        ]);
    } catch (\Throwable $e) {
        error_log('recordProductActivity error: ' . $e->getMessage());
    }
}

// Helper: Build complete scoped database response
function buildScopedResponse($pdo, $sessionUser) {
    // 0. Auto-expire scheduled product promotions once promotionEndDate has passed (Myanmar Time UTC+6:30)
    $mmToday = gmdate('Y-m-d', time() + 23400);
    try {
        $expStmt = $pdo->prepare("
            UPDATE products
            SET isPromotion = 0,
                promotionEndDate = NULL
            WHERE isPromotion = 1
              AND promotionEndDate IS NOT NULL
              AND promotionEndDate != ''
              AND promotionEndDate < ?
        ");
        $expStmt->execute([$mmToday]);
    } catch (\Throwable $e) {}

    // 1. Categories
    $catStmt = $pdo->query("SELECT id, labelEn, labelMm, sortOrder FROM categories ORDER BY sortOrder ASC");
    $categories = $catStmt->fetchAll();

    // 2. Products + aggregated order sales counts for Best Sellers
    $salesCounts = [];
    try {
        $salesStmt = $pdo->query("SELECT itemsJson FROM orders WHERE LOWER(status) != 'cancelled'");
        while ($oRow = $salesStmt->fetch()) {
            $items = json_decode($oRow['itemsJson'] ?: '[]', true);
            if (!is_array($items)) continue;
            foreach ($items as $it) {
                $pid = (string)($it['productId'] ?? '');
                if ($pid !== '') {
                    $salesCounts[$pid] = ($salesCounts[$pid] ?? 0) + max(1, (int)($it['quantity'] ?? 1));
                }
            }
        }
    } catch (\Throwable $e) {}

    $prodStmt = $pdo->query("SELECT * FROM products ORDER BY sortOrder ASC");
    $rawProducts = $prodStmt->fetchAll();
    $products = [];
    foreach ($rawProducts as $p) {
        $colors = json_decode($p['colorsJson'] ?: '[]', true);
        if (!is_array($colors)) $colors = [];

        $isOutOfStock = isset($p['outOfStock']) ? ((int)$p['outOfStock'] === 1) : ((int)$p['stock'] <= 0);
        $isPromotion = !empty($p['isPromotion']);

        $products[] = [
            'id'             => (string)$p['id'],
            'productCode'    => !empty($p['productCode']) ? (string)$p['productCode'] : null,
            'newProductCode' => !empty($p['newProductCode']) ? (string)$p['newProductCode'] : null,
            'nameEn'         => (string)$p['nameEn'],
            'nameMm'         => (string)$p['nameMm'],
            'category'       => (string)$p['category'],
            'categoryMm'     => (string)$p['categoryMm'],
            'price'          => (int)$p['price'],
            'originalPrice'  => null,
            'wholesalePrice' => null,
            'image'          => (string)$p['image'],
            'hoverVideo'     => !empty($p['hoverVideo']) ? (string)$p['hoverVideo'] : null,
            'colors'         => $colors,
            'badge'          => null,
            'rating'         => (float)$p['rating'],
            'reviewsCount'   => (int)$p['reviewsCount'],
            'outOfStock'       => $isOutOfStock,
            'isPromotion'      => !empty($p['isPromotion']),
            'promotionEndDate' => !empty($p['promotionEndDate']) ? (string)$p['promotionEndDate'] : null,
            'hidePrice'        => !empty($p['hidePrice']),
            'isOnPromotion'    => $isPromotion,
            'salesCount'     => (int)($salesCounts[(string)$p['id']] ?? 0),
            'stock'          => $isOutOfStock ? 0 : 1,
            'material'         => (string)$p['material'],
            'dimensions'       => (string)$p['dimensions'],
            'descriptionEn'    => (string)$p['descriptionEn'],
            'descriptionMm'    => (string)$p['descriptionMm'],
            'sortOrder'        => (int)($p['sortOrder'] ?? 0),
            'hasUploadedImage' => productHasUploadedImage($p['image'] ?? '', $colors),
            'createdAt'        => !empty($p['createdAt']) ? (string)$p['createdAt'] : null,
            'updatedAt'        => !empty($p['updatedAt']) ? (string)$p['updatedAt'] : null,
            'updatedBy'        => !empty($p['updatedBy']) ? (string)$p['updatedBy'] : null,
            'lastAction'       => !empty($p['lastAction']) ? (string)$p['lastAction'] : null,
        ];
    }

    // 3. Announcements
    $annStmt = $pdo->query("SELECT * FROM announcements ORDER BY createdAt DESC");
    $announcements = $annStmt->fetchAll();

    // 4. Orders (Scoped based on role)
    $isAnyAdmin = $sessionUser && in_array($sessionUser['role'], ['admin', 'sale_admin'], true);
    $isMainAdmin = $sessionUser && ($sessionUser['role'] === 'admin');
    if ($isAnyAdmin) {
        $orderStmt = $pdo->query("SELECT * FROM orders ORDER BY createdAt DESC");
        $rawOrders = $orderStmt->fetchAll();
    } elseif ($sessionUser) {
        $uPhone = trim((string)($sessionUser['phone'] ?? ''));
        if ($uPhone !== '') {
            $orderStmt = $pdo->prepare("SELECT * FROM orders WHERE (userEmail = ? OR phone = ?) ORDER BY createdAt DESC");
            $orderStmt->execute([$sessionUser['email'], $uPhone]);
        } else {
            $orderStmt = $pdo->prepare("SELECT * FROM orders WHERE userEmail = ? ORDER BY createdAt DESC");
            $orderStmt->execute([$sessionUser['email']]);
        }
        $rawOrders = $orderStmt->fetchAll();
    } else {
        $rawOrders = [];
    }

    $productCodeById = [];
    $productColorCodesById = [];
    foreach ($products as $prodItem) {
        if (!empty($prodItem['productCode'])) {
            $productCodeById[$prodItem['id']] = $prodItem['productCode'];
        }
        if (!empty($prodItem['colors']) && is_array($prodItem['colors'])) {
            foreach ($prodItem['colors'] as $clr) {
                if (!empty($clr['name']) && !empty($clr['code'])) {
                    $productColorCodesById[$prodItem['id']][strtolower(trim((string)$clr['name']))] = (string)$clr['code'];
                }
            }
        }
    }

    $orders = [];
    foreach ($rawOrders as $o) {
        $items = json_decode($o['itemsJson'] ?: '[]', true);
        if (!is_array($items)) $items = [];
        foreach ($items as &$it) {
            if (empty($it['productCode']) && !empty($it['productId'])) {
                $pid = (string)$it['productId'];
                $clrKey = strtolower(trim((string)($it['selectedColor'] ?? '')));
                if ($clrKey !== '' && isset($productColorCodesById[$pid][$clrKey])) {
                    $it['productCode'] = $productColorCodesById[$pid][$clrKey];
                } elseif (isset($productCodeById[$pid])) {
                    $it['productCode'] = $productCodeById[$pid];
                }
            }
        }
        unset($it);

        $hasSlip = !empty($o['paymentSlip']);
        $rawSlipStatus = !empty($o['slipStatus']) ? strtolower(trim((string)$o['slipStatus'])) : '';
        if (!in_array($rawSlipStatus, ['pending', 'verified', 'rejected', 'none'], true)) {
            $rawSlipStatus = $hasSlip ? 'pending' : 'none';
        } elseif (!$hasSlip && $rawSlipStatus === 'pending') {
            $rawSlipStatus = 'none';
        }

        $orders[] = [
            'id'             => (string)$o['id'],
            'customerName'   => (string)$o['customerName'],
            'phone'          => (string)$o['phone'],
            'city'           => (string)$o['city'],
            'address'        => (string)$o['address'],
            'note'           => $o['note'] ?: null,
            'paymentMethod'  => (string)$o['paymentMethod'],
            'transactionRef' => $o['transactionRef'] ?: null,
            'paymentSlip'    => $hasSlip ? (string)$o['paymentSlip'] : null,
            'slipStatus'     => $rawSlipStatus,
            'slipVerifiedBy' => !empty($o['slipVerifiedBy']) ? (string)$o['slipVerifiedBy'] : null,
            'slipVerifiedAt' => !empty($o['slipVerifiedAt']) ? (string)$o['slipVerifiedAt'] : null,
            'slipNote'       => !empty($o['slipNote']) ? (string)$o['slipNote'] : null,
            'couponCode'     => !empty($o['couponCode']) ? (string)$o['couponCode'] : null,
            'items'          => $items,
            'subtotal'       => (int)$o['subtotal'],
            'discount'       => (int)$o['discount'],
            'deliveryFee'    => (int)$o['deliveryFee'],
            'total'          => (int)$o['total'],
            'status'         => (string)$o['status'],
            'createdAt'      => (string)$o['createdAt'],
            'userEmail'      => $o['userEmail'] ?: null,
        ];
    }

    // 5. Users count & list (users list only visible to Main Admin)
    $userCountStmt = $pdo->query("SELECT COUNT(*) AS c FROM users");
    $usersCount = (int)$userCountStmt->fetch()['c'];

    $users = [];
    if ($isMainAdmin) {
        $usersStmt = $pdo->query("SELECT * FROM users ORDER BY createdAt ASC");
        $rawUsers = $usersStmt->fetchAll();
        foreach ($rawUsers as $u) {
            $users[] = sanitizeUser($u);
        }
    }

    // 6. Coupons
    $coupons = [];
    try {
        if ($isAnyAdmin) {
            $cpnStmt = $pdo->query("SELECT * FROM coupons ORDER BY createdAt DESC");
            $coupons = $cpnStmt->fetchAll();
        } else {
            $cpnStmt = $pdo->query("SELECT id, code, discountType, discountValue, minOrderAmount FROM coupons WHERE isActive = 1 ORDER BY createdAt DESC");
            $coupons = $cpnStmt->fetchAll();
        }
    } catch (\Throwable $e) {}

    // 7. Settings
    $settings = [];
    try {
        $setStmt = $pdo->query("SELECT `key`, `value` FROM settings");
        while ($sRow = $setStmt->fetch()) {
            if (!$isMainAdmin && in_array($sRow['key'], ['telegram_bot_token', 'telegram_chat_id', 'telegram_webhook_secret', 'facebook_page_access_token', 'facebook_app_secret', 'make_webhook_secret', 'manychat_webhook_secret'])) {
                continue;
            }
            $settings[$sRow['key']] = $sRow['value'];
        }
    } catch (\Throwable $e) {}

    $theme = $settings['theme'] ?? 'luxury-gold';

    // 7. Chatbot Config
    $chatbotConfig = null;
    try {
        $botStmt = $pdo->query("SELECT * FROM chatbot_config WHERE id = 1 LIMIT 1");
        $botRow = $botStmt->fetch();
        if ($botRow) {
            if ($isMainAdmin) {
                $chatbotConfig = [
                    'provider'         => (string)$botRow['provider'],
                    'apiUrl'           => (string)($botRow['apiUrl'] ?? ''),
                    'region'           => (string)($botRow['region'] ?? 'us-east-1'),
                    'apiKey'           => (string)($botRow['apiKey'] ?? ''),
                    'model'            => (string)$botRow['model'],
                    'systemPrompt'     => (string)$botRow['systemPrompt'],
                    'botName'          => (string)$botRow['botName'],
                    'welcomeMessageMm' => (string)$botRow['welcomeMessageMm'],
                    'welcomeMessageEn' => (string)$botRow['welcomeMessageEn'],
                    'enabled'          => (bool)$botRow['enabled'],
                    'hasApiKey'        => !empty($botRow['apiKey']),
                ];
            } else {
                $chatbotConfig = [
                    'provider'         => (string)$botRow['provider'],
                    'model'            => (string)$botRow['model'],
                    'botName'          => (string)$botRow['botName'],
                    'welcomeMessageMm' => (string)$botRow['welcomeMessageMm'],
                    'welcomeMessageEn' => (string)$botRow['welcomeMessageEn'],
                    'enabled'          => (bool)$botRow['enabled'],
                    'hasApiKey'        => !empty($botRow['apiKey']),
                ];
            }
        }
    } catch (Exception $e) {
        // Table may not exist yet
    }

    if (!$chatbotConfig) {
        $chatbotConfig = [
            'provider'         => 'mock',
            'model'            => 'gemini-1.5-flash',
            'botName'          => 'ပုံ့ပုံ့ AI အကူအညီ',
            'welcomeMessageMm' => 'မင်္ဂလာပါရှင် 👋 ပုံ့ပုံ့ အိတ်ဆိုင် (မန္တလေး) မှ ကြိုဆိုပါတယ်။ ဘာများ ကူညီပေးရမလဲရှင်။',
            'welcomeMessageEn' => 'Hello! Welcome to Pont Pont Handbag Shop Mandalay.',
            'enabled'          => true,
            'hasApiKey'        => false,
        ];
        if ($isMainAdmin) {
            $chatbotConfig['apiUrl'] = '';
            $chatbotConfig['apiKey'] = '';
            $chatbotConfig['systemPrompt'] = 'You are "Pont Pont AI" (ပုံ့ပုံ့ AI အကူအညီ), the polite, friendly customer assistant for "Pont Pont Handbag Shop" (ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး) based in Mandalay, Myanmar.';
        }
    }

    $deliveryConfig = getDeliveryConfig($pdo, $GLOBALS['CITIES']);

    return [
        'products'       => $products,
        'categories'     => $categories,
        'announcements'  => $announcements,
        'orders'         => $orders,
        'users'          => $users,
        'usersCount'     => $usersCount,
        'coupons'        => $coupons,
        'settings'       => $settings,
        'deliveryZones'  => $deliveryConfig['zones'],
        'deliveryConfig' => $deliveryConfig,
        'currentUser'    => sanitizeUser($sessionUser),
        'theme'         => $theme,
        'traffic'       => (function() use ($pdo, $isAnyAdmin) {
            if (!$isAnyAdmin) return null;
            $mmNow = time() + 23400; // UTC+6:30 Myanmar Time
            $today = gmdate('Y-m-d', $mmNow);
            $weekStart = gmdate('Y-m-d', $mmNow - (6 * 86400));
            $monthStart = gmdate('Y-m-01', $mmNow);

            $summary = [
                'todayViews'    => 0,
                'todayVisitors' => 0,
                'weekViews'     => 0,
                'weekVisitors'  => 0,
                'monthViews'    => 0,
                'monthVisitors' => 0,
                'totalViews'    => 0,
                'totalVisitors' => 0,
                'homeViews'     => 0,
                'promoViews'    => 0,
                'daily'         => [],
            ];

            try {
                $totStmt = $pdo->query("SELECT COALESCE(SUM(pageViews),0) AS pv, COALESCE(SUM(uniqueVisitors),0) AS uv, COALESCE(SUM(homeViews),0) AS hv, COALESCE(SUM(promoViews),0) AS prv FROM traffic_daily");
                if ($tot = $totStmt->fetch()) {
                    $summary['totalViews'] = (int)$tot['pv'];
                    $summary['totalVisitors'] = (int)$tot['uv'];
                    $summary['homeViews'] = (int)$tot['hv'];
                    $summary['promoViews'] = (int)$tot['prv'];
                }

                $moStmt = $pdo->prepare("SELECT COALESCE(SUM(pageViews),0) AS pv, COALESCE(SUM(uniqueVisitors),0) AS uv FROM traffic_daily WHERE visitDate >= ?");
                $moStmt->execute([$monthStart]);
                if ($mo = $moStmt->fetch()) {
                    $summary['monthViews'] = (int)$mo['pv'];
                    $summary['monthVisitors'] = (int)$mo['uv'];
                }

                $wkStmt = $pdo->prepare("SELECT COALESCE(SUM(pageViews),0) AS pv, COALESCE(SUM(uniqueVisitors),0) AS uv FROM traffic_daily WHERE visitDate >= ?");
                $wkStmt->execute([$weekStart]);
                if ($wk = $wkStmt->fetch()) {
                    $summary['weekViews'] = (int)$wk['pv'];
                    $summary['weekVisitors'] = (int)$wk['uv'];
                }

                $dayStmt = $pdo->prepare("SELECT visitDate, pageViews, uniqueVisitors, homeViews, promoViews FROM traffic_daily WHERE visitDate >= ? ORDER BY visitDate ASC");
                $dayStmt->execute([$weekStart]);
                $byDate = [];
                foreach ($dayStmt->fetchAll() as $r) {
                    $byDate[$r['visitDate']] = $r;
                }
                if (isset($byDate[$today])) {
                    $summary['todayViews'] = (int)$byDate[$today]['pageViews'];
                    $summary['todayVisitors'] = (int)$byDate[$today]['uniqueVisitors'];
                }

                for ($i = 6; $i >= 0; $i--) {
                    $ts = $mmNow - ($i * 86400);
                    $dKey = gmdate('Y-m-d', $ts);
                    $row = $byDate[$dKey] ?? null;
                    $summary['daily'][] = [
                        'date'           => $dKey,
                        'label'          => gmdate('d/m', $ts),
                        'pageViews'      => $row ? (int)$row['pageViews'] : 0,
                        'uniqueVisitors' => $row ? (int)$row['uniqueVisitors'] : 0,
                    ];
                }
            } catch (\Throwable $e) {}

            return $summary;
        })(),
        'chatSessionsCount' => (function() use ($pdo, $isAnyAdmin) {
            if (!$isAnyAdmin) return 0;
            try {
                $cutoff = gmdate('Y-m-d\TH:i:s\Z', time() - (10 * 86400));
                $st = $pdo->prepare("SELECT COUNT(DISTINCT sessionId) AS c FROM ai_chat_logs WHERE createdAt >= ?");
                $st->execute([$cutoff]);
                $r = $st->fetch();
                return $r ? (int)$r['c'] : 0;
            } catch (\Throwable $e) {
                return 0;
            }
        })(),
        'myChatHistory' => (function() use ($pdo, $sessionUser) {
            if (!$sessionUser) return [];
            try {
                $cutoff = gmdate('Y-m-d\TH:i:s\Z', time() - (10 * 86400));
                $st = $pdo->prepare("SELECT sessionId, userMessage, botReply, createdAt FROM ai_chat_logs WHERE userId = ? AND createdAt >= ? ORDER BY id DESC LIMIT 100");
                $st->execute([$sessionUser['id'], $cutoff]);
                $rows = array_reverse($st->fetchAll(PDO::FETCH_ASSOC));
                return $rows;
            } catch (\Throwable $e) {
                return [];
            }
        })(),
        'chatbotConfig' => $chatbotConfig,
        'paymentMethods' => (function() use ($pdo, $isAnyAdmin) {
            $methods = [];
            try {
                if ($isAnyAdmin) {
                    $stmt = $pdo->query("SELECT * FROM payment_methods ORDER BY sortOrder ASC, createdAt ASC");
                } else {
                    $stmt = $pdo->query("SELECT * FROM payment_methods WHERE isActive = 1 ORDER BY sortOrder ASC, createdAt ASC");
                }
                while ($pm = $stmt->fetch()) {
                    $methods[] = [
                        'id'            => (string)$pm['id'],
                        'code'          => (string)$pm['code'],
                        'name'          => (string)$pm['name'],
                        'nameMm'        => (string)$pm['nameMm'],
                        'type'          => (string)$pm['type'],
                        'accountName'   => $pm['accountName'] ? (string)$pm['accountName'] : '',
                        'accountNumber' => $pm['accountNumber'] ? (string)$pm['accountNumber'] : '',
                        'instructions'  => $pm['instructions'] ? (string)$pm['instructions'] : '',
                        'qrCodeUrl'     => $pm['qrCodeUrl'] ? (string)$pm['qrCodeUrl'] : null,
                        'requiresSlip'  => (bool)$pm['requiresSlip'],
                        'isActive'      => (bool)$pm['isActive'],
                        'sortOrder'     => (int)$pm['sortOrder'],
                        'createdAt'     => (string)$pm['createdAt'],
                    ];
                }
            } catch (\Throwable $e) {}
            return $methods;
        })(),
        'todayDateMm' => $mmToday,
        'productRecords' => (function() use ($pdo, $isAnyAdmin) {
            if (!$isAnyAdmin) return [];
            try {
                $stmt = $pdo->query("SELECT id, productId, productCode, nameEn, nameMm, category, categoryMm, price, image, hasUploadedImage, actionType, recordDate, actorName, actorEmail, createdAt FROM product_records ORDER BY recordDate DESC, createdAt DESC, id DESC LIMIT 3000");
                $rows = [];
                while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $rows[] = [
                        'id'               => (int)$r['id'],
                        'productId'        => (string)$r['productId'],
                        'productCode'      => !empty($r['productCode']) ? (string)$r['productCode'] : null,
                        'nameEn'           => (string)$r['nameEn'],
                        'nameMm'           => (string)$r['nameMm'],
                        'category'         => (string)$r['category'],
                        'categoryMm'       => !empty($r['categoryMm']) ? (string)$r['categoryMm'] : '',
                        'price'            => (int)$r['price'],
                        'image'            => (string)$r['image'],
                        'hasUploadedImage' => (bool)$r['hasUploadedImage'],
                        'actionType'       => (string)$r['actionType'],
                        'recordDate'       => (string)$r['recordDate'],
                        'actorName'        => !empty($r['actorName']) ? (string)$r['actorName'] : 'Admin',
                        'actorEmail'       => !empty($r['actorEmail']) ? (string)$r['actorEmail'] : null,
                        'createdAt'        => (string)$r['createdAt'],
                    ];
                }
                return $rows;
            } catch (\Throwable $e) {
                return [];
            }
        })(),
    ];
}

function recordWebTraffic($pdo, $pageType) {
    if (!in_array($pageType, ['home', 'promotions'], true)) return;
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua !== '' && preg_match('/bot|crawl|spider|slurp|mediapartners/i', $ua)) {
        return;
    }

    $mmNow = time() + 23400; // UTC+6:30 Myanmar Time
    $visitDate = gmdate('Y-m-d', $mmNow);
    $rawIp = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $ip = trim(explode(',', (string)$rawIp)[0]);
    $visitorHash = hash('sha256', $ip . '|' . $ua . '|' . APP_SECRET_KEY);

    try {
        $visStmt = $pdo->prepare("INSERT IGNORE INTO traffic_visitors (visitDate, visitorHash, firstSeenAt) VALUES (?, ?, ?)");
        $visStmt->execute([$visitDate, $visitorHash, gmdate('Y-m-d\TH:i:s\Z')]);
        $isUnique = ($visStmt->rowCount() > 0) ? 1 : 0;

        $isHome = ($pageType === 'home') ? 1 : 0;
        $isPromo = ($pageType === 'promotions') ? 1 : 0;

        $dailyStmt = $pdo->prepare("
            INSERT INTO traffic_daily (visitDate, pageViews, uniqueVisitors, homeViews, promoViews)
            VALUES (?, 1, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                pageViews = pageViews + 1,
                uniqueVisitors = uniqueVisitors + ?,
                homeViews = homeViews + ?,
                promoViews = promoViews + ?
        ");
        $dailyStmt->execute([$visitDate, $isUnique, $isHome, $isPromo, $isUnique, $isHome, $isPromo]);
    } catch (\Throwable $e) {}
}

$pdo = getDb();

// --------------------------------------------------------------------------
// GET Request: Return full scoped shop data (and optionally track storefront visit)
// --------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!empty($_GET['track'])) {
        recordWebTraffic($pdo, trim((string)$_GET['track']));
    }
    $sessionUser = getAuthenticatedUser($pdo);
    echo json_encode(buildScopedResponse($pdo, $sessionUser), JSON_UNESCAPED_UNICODE);
    exit;
}

// --------------------------------------------------------------------------
// POST Request: Handle actions
// --------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    if (empty($rawInput) && php_sapi_name() === 'cli') {
        $rawInput = file_get_contents('php://stdin');
    }
    $body = json_decode($rawInput, true);
    if (!is_array($body)) {
        $body = $_POST;
    }
    if (empty($body) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0 && empty($rawInput)) {
        http_response_code(413);
        echo json_encode(['ok' => false, 'error' => 'တင်လိုက်သော ဖိုင်အရွယ်အစားသည် Server ခွင့်ပြုထားသော Upload limit ထက် ကြီးနေပါသည် (ပိုသေးသော ဗီဒီယိုဖိုင် ရွေးချယ်တင်ပေးပါ)'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $action = isset($body['action']) ? trim($body['action']) : '';
    $sessionUser = getAuthenticatedUser($pdo);

    // 1. LOGOUT
    if ($action === 'LOGOUT') {
        setcookie($SESSION_COOKIE_NAME, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'secure'   => isHttpsRequest(),
            'samesite' => 'Lax'
        ]);
        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, null)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 2. REGISTER (Email is optional; Name, Phone, Password required)
    if ($action === 'REGISTER') {
        $name = trim($body['name'] ?? '');
        $email = strtolower(trim($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');
        $phone = trim($body['phone'] ?? '');
        $city = trim($body['city'] ?? 'Mandalay (မန္တလေး - မြို့တွင်း)');
        $address = trim($body['address'] ?? ($city ?: ''));

        if (!$name || !$password || !$phone) {
        http_response_code(400);
            echo json_encode(['error' => 'အမည်၊ ဖုန်းနံပါတ်နှင့် စကားဝှက်တို့ကို ဖြည့်စွက်ပေးပါ။'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['error' => 'အီးမေးလ် ပုံစံ မှန်ကန်မှု မရှိပါ။'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (mb_strlen($password) < 6) {
        http_response_code(400);
            echo json_encode(['error' => 'စကားဝှက်သည် အနည်းဆုံး (၆) လုံး ရှိရပါမည်။'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Check if email already registered (when provided)
        if ($email !== '') {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                http_response_code(400);
                echo json_encode(['error' => 'ဤအီးမေးလ်ဖြင့် အကောင့်ဖွင့်ထားပြီးသား ဖြစ်ပါသည်။ အကောင့်ဝင်ရန် (Login) ကို နှိပ်ပါ။'], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }

        // Check if phone already registered
        $digitsOnly = preg_replace('/[^0-9]/', '', $phone);
        if ($digitsOnly !== '') {
            $phoneVariants = [$digitsOnly];
            if (strpos($digitsOnly, '959') === 0) {
                $phoneVariants[] = '09' . substr($digitsOnly, 3);
            } elseif (strpos($digitsOnly, '09') === 0) {
                $phoneVariants[] = '959' . substr($digitsOnly, 2);
            }
            $phoneVariants = array_values(array_unique($phoneVariants));
            $placeholders = implode(',', array_fill(0, count($phoneVariants), '?'));
            $normExpr = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(phone, ''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', '')";
            $pStmt = $pdo->prepare("SELECT id FROM users WHERE $normExpr IN ($placeholders) LIMIT 1");
            $pStmt->execute($phoneVariants);
            if ($pStmt->fetch()) {
                http_response_code(400);
                echo json_encode(['error' => 'ဤဖုန်းနံပါတ်ဖြင့် အကောင့်ဖွင့်ထားပြီးသား ဖြစ်ပါသည်။ အကောင့်ဝင်ရန် (Login) ကို နှိပ်ပါ။'], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }

        // First registered user is automatically admin
        $countStmt = $pdo->query("SELECT COUNT(*) AS c FROM users");
        $totalUsers = (int)$countStmt->fetch()['c'];
        $role = ($totalUsers === 0) ? 'admin' : 'customer';

        $userId = 'usr-' . round(microtime(true) * 1000);
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $createdAt = gmdate('Y-m-d\TH:i:s\Z');
        $emailDb = ($email !== '') ? mb_substr($email, 0, 120) : null;

        $ins = $pdo->prepare("INSERT INTO users (id, name, email, password, phone, city, address, role, createdAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $ins->execute([
            $userId,
            mb_substr($name, 0, 80),
            $emailDb,
            $hashedPassword,
            mb_substr($phone, 0, 30),
            $city,
            mb_substr($address, 0, 250),
            $role,
            $createdAt
        ]);

        $newUser = [
            'id' => $userId,
            'name' => $name,
            'email' => $emailDb ?? '',
            'phone' => $phone,
            'city' => $city,
            'address' => $address,
            'role' => $role,
            'createdAt' => $createdAt
        ];

        $token = createSessionToken($userId);
        setcookie($SESSION_COOKIE_NAME, $token, [
            'expires'  => time() + (86400 * 7),
            'path'     => '/',
            'httponly' => true,
            'secure'   => isHttpsRequest(),
            'samesite' => 'Lax'
        ]);

        echo json_encode([
            'ok' => true,
            'token' => $token,
            'user' => sanitizeUser($newUser),
            'db' => buildScopedResponse($pdo, $newUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 3. LOGIN (Email or Phone Number)
    if ($action === 'LOGIN') {
        $identifier = trim((string)($body['identifier'] ?? $body['email'] ?? $body['phone'] ?? ''));
        $email = strtolower($identifier);
        $password = (string)($body['password'] ?? '');

        // Database-backed rate limiting per IP to prevent session-clearing bypass
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $now = time();
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
                ip VARCHAR(45) NOT NULL PRIMARY KEY,
                attempts INT NOT NULL DEFAULT 1,
                lastAttempt INT NOT NULL
            ) ENGINE=InnoDB");

            $rateStmt = $pdo->prepare("SELECT attempts, lastAttempt FROM login_attempts WHERE ip = ?");
            $rateStmt->execute([$clientIp]);
            $rateRow = $rateStmt->fetch();

            if ($rateRow) {
                if (($now - (int)$rateRow['lastAttempt'] < 300) && (int)$rateRow['attempts'] >= 10) {
                    http_response_code(429);
                    echo json_encode(['error' => 'စကားဝှက် မှားယွင်းမှု များနေပါသဖြင့် ၅ မိနစ်ခန့် စောင့်ဆိုင်းပြီးမှ ပြန်လည်ကြိုးစားပါ။'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
        } catch (Exception $e) {}

        $candidates = [];
        if ($identifier !== '') {
            if (strpos($identifier, '@') !== false) {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(email) = ? LIMIT 5");
                $stmt->execute([$email]);
                $candidates = $stmt->fetchAll();
            } else {
                $digitsOnly = preg_replace('/[^0-9]/', '', $identifier);
                $phoneVariants = [];
                if ($digitsOnly !== '') {
                    $phoneVariants[] = $digitsOnly;
                    if (strpos($digitsOnly, '959') === 0) {
                        $phoneVariants[] = '09' . substr($digitsOnly, 3);
                    } elseif (strpos($digitsOnly, '09') === 0) {
                        $phoneVariants[] = '959' . substr($digitsOnly, 2);
                    }
                    $phoneVariants = array_values(array_unique($phoneVariants));
                }

                if (!empty($phoneVariants)) {
                    $placeholders = implode(',', array_fill(0, count($phoneVariants), '?'));
                    $normExpr = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(phone, ''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', '')";
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(email) = ? OR $normExpr IN ($placeholders) LIMIT 10");
                    $stmt->execute(array_merge([$email], $phoneVariants));
                    $candidates = $stmt->fetchAll();
                } else {
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(email) = ? LIMIT 5");
                    $stmt->execute([$email]);
                    $candidates = $stmt->fetchAll();
                }
            }
        }

        $foundUser = null;
        $valid = false;
        foreach ($candidates as $cand) {
            $stored = $cand['password'];
            if (password_verify($password, $stored)) {
                $foundUser = $cand;
                $valid = true;
                break;
            } elseif ($stored === $password) { // plaintext fallback & auto-upgrade
                $foundUser = $cand;
                $valid = true;
                $newHash = password_hash($password, PASSWORD_BCRYPT);
                $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $upd->execute([$newHash, $cand['id']]);
                break;
            }
        }

        if (!$foundUser || !$valid) {
            try {
                $updRate = $pdo->prepare("INSERT INTO login_attempts (ip, attempts, lastAttempt) VALUES (?, 1, ?)
                    ON DUPLICATE KEY UPDATE attempts = IF(? - lastAttempt > 300, 1, attempts + 1), lastAttempt = ?");
                $updRate->execute([$clientIp, $now, $now, $now]);
            } catch (Exception $e) {}

            http_response_code(401);
            echo json_encode(['error' => 'အီးမေးလ်/ဖုန်းနံပါတ် သို့မဟုတ် စကားဝှက် မှားယွင်းနေပါသည်။ အကောင့်မရှိသေးပါက Sign Up လုပ်ပေးပါ။'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        try {
            $clrRate = $pdo->prepare("DELETE FROM login_attempts WHERE ip = ?");
            $clrRate->execute([$clientIp]);
        } catch (Exception $e) {}

        $token = createSessionToken($foundUser['id']);
        setcookie($SESSION_COOKIE_NAME, $token, [
            'expires'  => time() + (86400 * 7),
            'path'     => '/',
            'httponly' => true,
            'secure'   => isHttpsRequest(),
            'samesite' => 'Lax'
        ]);

        echo json_encode([
            'ok' => true,
            'token' => $token,
            'user' => sanitizeUser($foundUser),
            'db' => buildScopedResponse($pdo, $foundUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 3b. FACEBOOK_LOGIN (Verify Facebook JS SDK authResponse via Graph API v27.0 & Sign In)
    if ($action === 'FACEBOOK_LOGIN') {
        $accessToken = trim((string)($body['accessToken'] ?? ''));
        $claimedUserId = trim((string)($body['userID'] ?? ''));

        if ($accessToken === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Missing Facebook accessToken.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Helper for Graph API GET request
        $fbGraphGet = static function ($url) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
            ]);
            $raw = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);
            if ($raw === false) {
                return ['ok' => false, 'httpCode' => $httpCode, 'error' => $curlErr ?: 'Network error contacting Facebook Graph API'];
            }
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                return ['ok' => false, 'httpCode' => $httpCode, 'error' => 'Invalid JSON from Facebook Graph API'];
            }
            if ($httpCode >= 400 || !empty($decoded['error'])) {
                $errMsg = $decoded['error']['message'] ?? 'Facebook token verification failed';
                return ['ok' => false, 'httpCode' => $httpCode, 'error' => $errMsg];
            }
            return ['ok' => true, 'httpCode' => $httpCode, 'data' => $decoded];
        };

        // 1) Confirm accessToken was issued specifically for our Facebook App ID
        $expectedAppId = '1008552955061918';
        try {
            $stApp = $pdo->prepare("SELECT `value` FROM settings WHERE `key` = 'facebook_app_id' LIMIT 1");
            $stApp->execute();
            $cfgAppId = trim((string)($stApp->fetchColumn() ?: ''));
            if (preg_match('/^\d+$/', $cfgAppId)) {
                $expectedAppId = $cfgAppId;
            }
        } catch (\Throwable $e) {}

        $appCheck = $fbGraphGet('https://graph.facebook.com/v27.0/app?fields=id,name&access_token=' . urlencode($accessToken));
        if (!$appCheck['ok'] || empty($appCheck['data']['id'])) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Facebook Login token အတည်ပြုမှု မအောင်မြင်ပါ။ ထပ်မံကြိုးစားပေးပါ။'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ((string)$appCheck['data']['id'] !== $expectedAppId) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Facebook App ID ကိုက်ညီမှု မရှိပါ။'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 2) Fetch verified user identity from Graph API /me
        $meCheck = $fbGraphGet('https://graph.facebook.com/v27.0/me?fields=id,name,email,picture.width(320).height(320)&access_token=' . urlencode($accessToken));
        if (!$meCheck['ok'] || empty($meCheck['data']['id'])) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Facebook အကောင့်အချက်အလက် ရယူ၍မရပါ။'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $me = $meCheck['data'];
        $fbId = trim((string)$me['id']);
        if ($claimedUserId !== '' && $claimedUserId !== $fbId) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Facebook User ID ကိုက်ညီမှု မရှိပါ။'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $fbName = trim((string)($me['name'] ?? '')) ?: 'Facebook User';
        $fbEmail = strtolower(trim((string)($me['email'] ?? '')));
        $fbAvatar = '';
        if (!empty($me['picture']['data']['url']) && empty($me['picture']['data']['is_silhouette'])) {
            $fbAvatar = trim((string)$me['picture']['data']['url']);
        }

        // 3) Find or create local customer user
        $foundUser = null;
        $stmtFb = $pdo->prepare("SELECT * FROM users WHERE facebookId = ? LIMIT 1");
        $stmtFb->execute([$fbId]);
        $foundUser = $stmtFb->fetch();

        if (!$foundUser && $fbEmail !== '') {
            $stmtEm = $pdo->prepare("SELECT * FROM users WHERE LOWER(email) = ? LIMIT 1");
            $stmtEm->execute([$fbEmail]);
            $emailCandidate = $stmtEm->fetch();
            if ($emailCandidate) {
                if (($emailCandidate['role'] ?? 'customer') === 'customer') {
                    $foundUser = $emailCandidate;
                } else {
                    // Do not auto-link admin/sale_admin accounts via OAuth email match
                    $fbEmail = 'fb_' . preg_replace('/[^0-9a-zA-Z]/', '', $fbId) . '@facebook.pontpontbagshop.com';
                }
            }
        }

        $fallbackEmail = 'fb_' . preg_replace('/[^0-9a-zA-Z]/', '', $fbId) . '@facebook.pontpontbagshop.com';
        $emailToUse = ($fbEmail !== '') ? $fbEmail : $fallbackEmail;

        if (!$foundUser) {
            $stmtFbEm = $pdo->prepare("SELECT * FROM users WHERE LOWER(email) = ? LIMIT 1");
            $stmtFbEm->execute([$emailToUse]);
            $existingFallback = $stmtFbEm->fetch();
            if ($existingFallback && ($existingFallback['role'] ?? 'customer') === 'customer') {
                $foundUser = $existingFallback;
            }
        }

        if ($foundUser) {
            $newAvatar = $foundUser['avatar'] ?? null;
            if ((empty($newAvatar) || strpos((string)$newAvatar, 'http') === 0) && $fbAvatar !== '') {
                $newAvatar = mb_substr($fbAvatar, 0, 500);
            }
            $upd = $pdo->prepare("UPDATE users SET facebookId = ?, avatar = ? WHERE id = ?");
            $upd->execute([$fbId, $newAvatar, $foundUser['id']]);
            $foundUser['facebookId'] = $fbId;
            $foundUser['avatar'] = $newAvatar;
        } else {
            $cleanFbId = preg_replace('/[^0-9a-zA-Z]/', '', $fbId);
            $userId = 'usr-fb-' . substr($cleanFbId, 0, 36);
            $chkId = $pdo->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
            $chkId->execute([$userId]);
            if ($chkId->fetch()) {
                $userId = 'usr-fb-' . round(microtime(true) * 1000);
            }
            $hashedPassword = password_hash(bin2hex(random_bytes(24)), PASSWORD_BCRYPT);
            $defaultCity = 'Mandalay (မန္တလေး - မြို့တွင်း)';
            $createdAt = gmdate('Y-m-d\TH:i:s\Z');
            $avatarVal = ($fbAvatar !== '') ? mb_substr($fbAvatar, 0, 500) : null;

            $ins = $pdo->prepare("INSERT INTO users (id, name, email, password, phone, city, address, avatar, facebookId, role, createdAt) VALUES (?, ?, ?, ?, '', ?, '', ?, ?, 'customer', ?)");
            $ins->execute([
                $userId,
                mb_substr($fbName, 0, 80),
                mb_substr($emailToUse, 0, 140),
                $hashedPassword,
                $defaultCity,
                $avatarVal,
                $fbId,
                $createdAt
            ]);

            $stmtNew = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
            $stmtNew->execute([$userId]);
            $foundUser = $stmtNew->fetch();
        }

        $token = createSessionToken($foundUser['id']);
        setcookie($SESSION_COOKIE_NAME, $token, [
            'expires'  => time() + (86400 * 7),
            'path'     => '/',
            'httponly' => true,
            'secure'   => isHttpsRequest(),
            'samesite' => 'Lax'
        ]);

        echo json_encode([
            'ok' => true,
            'token' => $token,
            'user' => sanitizeUser($foundUser),
            'db' => buildScopedResponse($pdo, $foundUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 4. UPDATE_PROFILE
    if ($action === 'UPDATE_PROFILE') {
        $userId = trim($body['userId'] ?? '');
        if (!$sessionUser || ($sessionUser['id'] !== $userId && $sessionUser['role'] !== 'admin')) {
            http_response_code(403);
            echo json_encode(['error' => 'Unauthorized profile update'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $existing = $stmt->fetch();
        if (!$existing) {
            http_response_code(404);
            echo json_encode(['error' => 'User not found'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $name = !empty($body['name']) ? mb_substr(trim($body['name']), 0, 80) : $existing['name'];
        $phone = !empty($body['phone']) ? mb_substr(trim($body['phone']), 0, 30) : $existing['phone'];
        $city = !empty($body['city']) ? trim($body['city']) : $existing['city'];
        $address = isset($body['address']) ? mb_substr(trim($body['address']), 0, 250) : $existing['address'];

        $password = $existing['password'];
        if (!empty($body['newPassword'])) {
            $newPwd = trim($body['newPassword']);
            if (mb_strlen($newPwd) < 6) {
                http_response_code(400);
                echo json_encode(['error' => 'စကားဝှက်အသစ်သည် အနည်းဆုံး ၆ လုံး ရှိရပါမည်'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $isSelfUpdate = ($sessionUser['id'] === $userId);
            if ($isSelfUpdate) {
                $curPwd = (string)($body['currentPassword'] ?? '');
                if ($curPwd === '' || !password_verify($curPwd, $existing['password'])) {
                    http_response_code(400);
                    echo json_encode(['error' => 'လက်ရှိစကားဝှက် မှားယွင်းနေပါသည်'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
            $password = password_hash($newPwd, PASSWORD_BCRYPT);
        }

        $upd = $pdo->prepare("UPDATE users SET name = ?, phone = ?, city = ?, address = ?, password = ? WHERE id = ?");
        $upd->execute([$name, $phone, $city, $address, $password, $userId]);

        $stmt->execute([$userId]);
        $updatedUser = $stmt->fetch();

        echo json_encode([
            'ok' => true,
            'user' => sanitizeUser($updatedUser),
            'db' => buildScopedResponse($pdo, $updatedUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 4.1 UPLOAD_AVATAR (Authenticated User Profile Picture)
    if ($action === 'UPLOAD_AVATAR') {
        if (!$sessionUser) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'အကောင့်ဝင်ပြီးမှသာ ပုံတင်နိုင်ပါသည်'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $targetUserId = trim($_POST['userId'] ?? ($body['userId'] ?? $sessionUser['id']));
        if ($targetUserId !== $sessionUser['id'] && $sessionUser['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Unauthorized avatar update'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $file = $_FILES['avatar'] ?? ($body['avatar_data'] ?? null);
        $res = handleSecureImageUpload($file, 'avatars', 'avatar');
        if (!$res['ok']) {
        http_response_code(400);
            echo json_encode(['ok' => false, 'error' => $res['error']], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$targetUserId]);
        $existing = $stmt->fetch();
        if (!$existing) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'User not found'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Remove previous local avatar file if it exists
        if (!empty($existing['avatar']) && strpos($existing['avatar'], 'assets/uploads/avatars/') === 0) {
            $oldFile = __DIR__ . '/../' . $existing['avatar'];
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }

        $upd = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
        $upd->execute([$res['url'], $targetUserId]);

        $stmt->execute([$targetUserId]);
        $updatedUser = $stmt->fetch();

        echo json_encode([
            'ok' => true,
            'url' => $res['url'],
            'user' => sanitizeUser($updatedUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 4.2 REMOVE_AVATAR (Authenticated User)
    if ($action === 'REMOVE_AVATAR') {
        if (!$sessionUser) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $targetUserId = trim($body['userId'] ?? $sessionUser['id']);
        if ($targetUserId !== $sessionUser['id'] && $sessionUser['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$targetUserId]);
        $existing = $stmt->fetch();
        if ($existing && !empty($existing['avatar']) && strpos($existing['avatar'], 'assets/uploads/avatars/') === 0) {
            $oldFile = __DIR__ . '/../' . $existing['avatar'];
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }

        $upd = $pdo->prepare("UPDATE users SET avatar = NULL WHERE id = ?");
        $upd->execute([$targetUserId]);

        $stmt->execute([$targetUserId]);
        $updatedUser = $stmt->fetch();

        echo json_encode([
            'ok' => true,
            'user' => sanitizeUser($updatedUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 5. CREATE_ORDER
    if ($action === 'CREATE_ORDER') {
        $incoming = $body['order'] ?? null;
        if (!is_array($incoming) || empty($incoming['items']) || !is_array($incoming['items'])) {
        http_response_code(400);
            echo json_encode(['error' => 'Invalid order details.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Server-side calculation to prevent price tampering
            $calculatedSubtotal = 0;
            $verifiedItems = [];

            foreach ($incoming['items'] as $item) {
                $qty = max(1, min(99, (int)($item['quantity'] ?? 1)));
                $productId = $item['productId'] ?? '';

                $pStmt = $pdo->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
                $pStmt->execute([$productId]);
                $product = $pStmt->fetch();

                $unitPrice = $product ? (int)$product['price'] : max(0, (int)($item['price'] ?? 0));
                $calculatedSubtotal += $unitPrice * $qty;

                // Reject out-of-stock products (stock quantities are no longer tracked)
                if ($product) {
                    $isOutOfStock = isset($product['outOfStock'])
                        ? ((int)$product['outOfStock'] === 1)
                        : ((int)$product['stock'] <= 0);
                    if ($isOutOfStock) {
                        $pdo->rollBack();
                    http_response_code(400);
                        $pName = $product['nameMm'] ?: $product['nameEn'];
                        echo json_encode([
                            'ok' => false,
                            'error' => "{$pName} သည် လက်ရှိ ပစ္စည်းပြတ် (Out of Stock) ဖြစ်နေပါသည်"
                        ], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                }

                $selColorName = mb_substr((string)($item['selectedColor'] ?? 'Default'), 0, 40);
                $matchedColorCode = null;
                $matchedColorImg = null;
                $matchedColorOutOfStock = false;
                if ($product && !empty($product['colorsJson'])) {
                    $prodColorsArr = json_decode($product['colorsJson'], true);
                    if (is_array($prodColorsArr)) {
                        foreach ($prodColorsArr as $pc) {
                            if (strcasecmp(trim((string)($pc['name'] ?? '')), trim($selColorName)) === 0) {
                                if (!empty($pc['code'])) $matchedColorCode = trim((string)$pc['code']);
                                if (!empty($pc['image'])) $matchedColorImg = trim((string)$pc['image']);
                                if (!empty($pc['outOfStock'])) $matchedColorOutOfStock = true;
                                break;
                            }
                        }
                    }
                }

                if ($matchedColorOutOfStock) {
                    $pdo->rollBack();
                    http_response_code(400);
                    $pName = $product['nameMm'] ?: $product['nameEn'];
                    echo json_encode([
                        'ok' => false,
                        'error' => "{$pName} (အရောင်: {$selColorName}) သည် လက်ရှိ ပစ္စည်းပြတ် (Out of Stock) ဖြစ်နေပါသည်"
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                $verifiedItems[] = [
                    'productId'     => $productId,
                    'productCode'   => $matchedColorCode ?: ($product ? (!empty($product['productCode']) ? (string)$product['productCode'] : null) : (!empty($item['productCode']) ? trim((string)$item['productCode']) : null)),
                    'nameEn'        => $product ? $product['nameEn'] : (string)($item['nameEn'] ?? ''),
                    'nameMm'        => $product ? $product['nameMm'] : (string)($item['nameMm'] ?? ''),
                    'price'         => $unitPrice,
                    'quantity'      => $qty,
                    'selectedColor' => $selColorName,
                    'image'         => $matchedColorImg ?: ($product ? $product['image'] : (string)($item['image'] ?? '')),
                ];
            }

            // Coupon calculation
            $couponCode = !empty($incoming['couponCode']) ? strtoupper(trim($incoming['couponCode'])) : null;
            $discount = 0;
            if ($couponCode) {
                $cpnStmt = $pdo->prepare("SELECT * FROM coupons WHERE UPPER(code) = ? AND isActive = 1 LIMIT 1");
                $cpnStmt->execute([$couponCode]);
                $coupon = $cpnStmt->fetch();
                if ($coupon) {
                    $isExpired = !empty($coupon['expiresAt']) && strtotime($coupon['expiresAt']) < time();
                    $isLimitReached = ($coupon['usageLimit'] > 0) && ($coupon['usedCount'] >= $coupon['usageLimit']);
                    $isAmountMet = $calculatedSubtotal >= (int)$coupon['minOrderAmount'];

                    if (!$isExpired && !$isLimitReached && $isAmountMet) {
                        if ($coupon['discountType'] === 'percent') {
                            $discount = (int)round($calculatedSubtotal * ((int)$coupon['discountValue'] / 100));
                        } else {
                            $discount = min($calculatedSubtotal, (int)$coupon['discountValue']);
                        }
                        // Increment used count
                        $incCpn = $pdo->prepare("UPDATE coupons SET usedCount = usedCount + 1 WHERE id = ?");
                        $incCpn->execute([$coupon['id']]);
                    }
                }
            }

            // Delivery fee abolished (always 0)
            $cityName = trim((string)($incoming['city'] ?? ($CITIES[0]['name'] ?? 'Mandalay')));
            $deliveryFee = 0;
            $calculatedTotal = max(0, $calculatedSubtotal - $discount);

            $orderId = 'PP-2026-' . rand(1000, 9999);
            $createdAt = gmdate('Y-m-d\TH:i:s\Z');
            $customerName = mb_substr(trim($incoming['customerName'] ?? ''), 0, 80);
            $phone = mb_substr(trim($incoming['phone'] ?? ''), 0, 30);
            $address = mb_substr(trim($incoming['address'] ?? ''), 0, 250);
            $note = !empty($incoming['note']) ? mb_substr(trim($incoming['note']), 0, 200) : null;
            $allowedMethods = ['KPay', 'WavePay', 'AYAPay', 'COD'];
            try {
                $pmCodes = $pdo->query("SELECT code FROM payment_methods WHERE isActive = 1")->fetchAll(PDO::FETCH_COLUMN);
                if (!empty($pmCodes)) {
                    $allowedMethods = array_values(array_unique(array_merge($allowedMethods, $pmCodes)));
                }
            } catch (\Throwable $e) {}
            $paymentMethod = in_array($incoming['paymentMethod'] ?? '', $allowedMethods, true)
                ? $incoming['paymentMethod']
                : 'COD';
            $transactionRef = !empty($incoming['transactionRef'])
                ? mb_substr(trim($incoming['transactionRef']), 0, 50)
                : null;
            $rawSlip = $incoming['paymentSlip'] ?? ($incoming['slipUrl'] ?? ($incoming['slip_url'] ?? ''));
            $paymentSlip = sanitizePaymentSlipPath($rawSlip);
            if (!$paymentSlip && (!empty($incoming['slip_data']) || !empty($incoming['slipData']))) {
                $inlineSlipUpload = handleSecureImageUpload($incoming['slip_data'] ?? $incoming['slipData'], 'slips', 'slip');
                if (!empty($inlineSlipUpload['ok']) && !empty($inlineSlipUpload['url'])) {
                    $paymentSlip = sanitizePaymentSlipPath($inlineSlipUpload['url']);
                }
            }
            $initialSlipStatus = $paymentSlip ? 'pending' : 'none';
            $userEmail = $sessionUser ? $sessionUser['email'] : null;

            $insOrder = $pdo->prepare("INSERT INTO orders (id, customerName, phone, city, address, note, paymentMethod, transactionRef, paymentSlip, slipStatus, couponCode, itemsJson, subtotal, discount, deliveryFee, total, status, createdAt, userEmail) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $insOrder->execute([
                $orderId,
                $customerName,
                $phone,
                $cityName,
                $address,
                $note,
                $paymentMethod,
                $transactionRef,
                $paymentSlip,
                $initialSlipStatus,
                $couponCode,
                json_encode($verifiedItems, JSON_UNESCAPED_UNICODE),
                $calculatedSubtotal,
                $discount,
                $deliveryFee,
                $calculatedTotal,
                'Pending',
                $createdAt,
                $userEmail
            ]);

            $pdo->commit();

            $safeOrder = [
                'id'             => $orderId,
                'customerName'   => $customerName,
                'phone'          => $phone,
                'city'           => $cityName,
                'address'        => $address,
                'note'           => $note,
                'paymentMethod'  => $paymentMethod,
                'transactionRef' => $transactionRef,
                'paymentSlip'    => $paymentSlip,
                'slipStatus'     => $initialSlipStatus,
                'slipVerifiedBy' => null,
                'slipVerifiedAt' => null,
                'slipNote'       => null,
                'couponCode'     => $couponCode,
                'items'          => $verifiedItems,
                'subtotal'       => $calculatedSubtotal,
                'discount'       => $discount,
                'deliveryFee'    => $deliveryFee,
                'total'          => $calculatedTotal,
                'status'         => 'Pending',
                'createdAt'      => $createdAt,
                'userEmail'      => $userEmail,
            ];

            // Send Telegram alert if configured
            sendTelegramOrderAlert($pdo, $safeOrder);

            echo json_encode([
                'ok' => true,
                'order' => $safeOrder,
                'db' => buildScopedResponse($pdo, $sessionUser)
            ], JSON_UNESCAPED_UNICODE);
            exit;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Order creation error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'အော်ဒါတင်ခြင်း မအောင်မြင်ပါ: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // 5.1 VALIDATE_COUPON (Public / Customer)
    if ($action === 'VALIDATE_COUPON') {
        $code = strtoupper(trim($body['code'] ?? ''));
        $subtotal = max(0, (int)($body['subtotal'] ?? 0));

        if (!$code) {
        http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'ကျေးဇူးပြု၍ ကူပွန်ကုဒ် ရိုက်ထည့်ပါ'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM coupons WHERE UPPER(code) = ? LIMIT 1");
        $stmt->execute([$code]);
        $cpn = $stmt->fetch();

        if (!$cpn || (int)$cpn['isActive'] !== 1) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'ကူပွန်ကုဒ် မမှန်ကန်ပါ သို့မဟုတ် သက်တမ်းကုန်သွားပါပြီ'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (!empty($cpn['expiresAt']) && strtotime($cpn['expiresAt']) < time()) {
        http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'ဤကူပွန်သည် သက်တမ်းကုန်ဆုံးသွားပါပြီ'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($cpn['usageLimit'] > 0 && (int)$cpn['usedCount'] >= (int)$cpn['usageLimit']) {
        http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'ဤကူပွန်သည် အသုံးပြုခွင့် အရေအတွက် ပြည့်သွားပါပြီ'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($subtotal < (int)$cpn['minOrderAmount']) {
        http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'ဤကူပွန် အသုံးပြုရန် အနည်းဆုံး ' . number_format($cpn['minOrderAmount']) . ' ကျပ်ဖိုး ဝယ်ယူရပါမည်'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $calculatedDiscount = 0;
        if ($cpn['discountType'] === 'percent') {
            $calculatedDiscount = (int)round($subtotal * ((int)$cpn['discountValue'] / 100));
        } else {
            $calculatedDiscount = min($subtotal, (int)$cpn['discountValue']);
        }

        echo json_encode([
            'ok' => true,
            'coupon' => [
                'code' => $cpn['code'],
                'discountType' => $cpn['discountType'],
                'discountValue' => (int)$cpn['discountValue'],
                'discountAmount' => $calculatedDiscount,
                'minOrderAmount' => (int)$cpn['minOrderAmount'],
            ]
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 5.2 UPLOAD_SLIP (Public / Customer for Checkout with per-IP rate limiting)
    if ($action === 'UPLOAD_SLIP') {
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $now = time();
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS upload_attempts (
                ip VARCHAR(45) NOT NULL PRIMARY KEY,
                attempts INT NOT NULL DEFAULT 1,
                lastAttempt INT NOT NULL
            ) ENGINE=InnoDB");
            $uRate = $pdo->prepare("SELECT attempts, lastAttempt FROM upload_attempts WHERE ip = ?");
            $uRate->execute([$clientIp]);
            $uRow = $uRate->fetch();
            if ($uRow && ($now - (int)$uRow['lastAttempt'] < 600) && (int)$uRow['attempts'] >= 20) {
                http_response_code(429);
                echo json_encode(['ok' => false, 'error' => 'Upload အကြိမ်ရေ များနေပါသဖြင့် ခေတ္တစောင့်ဆိုင်းပေးပါ'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $pdo->prepare("INSERT INTO upload_attempts (ip, attempts, lastAttempt) VALUES (?, 1, ?)
                ON DUPLICATE KEY UPDATE attempts = IF(? - lastAttempt > 600, 1, attempts + 1), lastAttempt = ?")
                ->execute([$clientIp, $now, $now, $now]);
        } catch (\Throwable $e) {}

        $file = $_FILES['slip'] ?? ($_FILES['image'] ?? ($body['slip_data'] ?? ($body['image_data'] ?? ($body['image'] ?? null))));
        $res = handleSecureImageUpload($file, 'slips', 'slip');
        if ($res['ok']) {
            echo json_encode(['ok' => true, 'url' => $res['url']], JSON_UNESCAPED_UNICODE);
        } else {
        http_response_code(400);
            echo json_encode(['ok' => false, 'error' => $res['error']], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    // 5.2b ATTACH_ORDER_SLIP (Customer for own order, or Admin / Sale Admin for any order)
    if ($action === 'ATTACH_ORDER_SLIP') {
        if (!$sessionUser) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'ပြေစာပုံ တင်ရန် အကောင့်ဝင်ထားရန် လိုအပ်ပါသည်'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $orderId = trim((string)($body['orderId'] ?? ''));
        if ($orderId === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Order ID လိုအပ်ပါသည်'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $ordStmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");
        $ordStmt->execute([$orderId]);
        $existingOrder = $ordStmt->fetch();
        if (!$existingOrder) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'အော်ဒါ မတွေ့ရှိပါ'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $isOrderAdmin = in_array($sessionUser['role'] ?? '', ['admin', 'sale_admin'], true);
        if (!$isOrderAdmin) {
            $uEmail = strtolower(trim((string)($sessionUser['email'] ?? '')));
            $uPhone = trim((string)($sessionUser['phone'] ?? ''));
            $oEmail = strtolower(trim((string)($existingOrder['userEmail'] ?? '')));
            $oPhone = trim((string)($existingOrder['phone'] ?? ''));
            $ownsByEmail = ($uEmail !== '' && $oEmail !== '' && $uEmail === $oEmail);
            $ownsByPhone = ($uPhone !== '' && $oPhone !== '' && $uPhone === $oPhone);
            if (!$ownsByEmail && !$ownsByPhone) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'error' => 'ဤအော်ဒါအတွက် ပြင်ဆင်ခွင့် မရှိပါ'], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }

        $newSlipUrl = sanitizePaymentSlipPath($body['paymentSlip'] ?? ($body['slipUrl'] ?? ''));
        if (!$newSlipUrl) {
            $file = $_FILES['slip'] ?? ($_FILES['image'] ?? ($body['slip_data'] ?? ($body['image_data'] ?? null)));
            $upRes = handleSecureImageUpload($file, 'slips', 'slip');
            if (empty($upRes['ok']) || empty($upRes['url'])) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => $upRes['error'] ?? 'ပြေစာပုံ တင်ခြင်း မအောင်မြင်ပါ'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $newSlipUrl = sanitizePaymentSlipPath($upRes['url']);
        }

        if (!$newSlipUrl) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'ပြေစာပုံ လမ်းကြောင်း မမှန်ကန်ပါ'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $txRefToSave = isset($body['transactionRef']) && trim((string)$body['transactionRef']) !== ''
            ? mb_substr(trim((string)$body['transactionRef']), 0, 50)
            : ($existingOrder['transactionRef'] ?: null);

        $autoVerify = $isOrderAdmin && !empty($body['autoVerify']);
        $nextSlipStatus = $autoVerify ? 'verified' : 'pending';
        $verifiedBy = $autoVerify ? mb_substr(trim((string)($sessionUser['name'] ?? ($sessionUser['email'] ?? 'Admin'))), 0, 100) : null;
        $verifiedAt = $autoVerify ? gmdate('Y-m-d\TH:i:s\Z') : null;

        $updSlip = $pdo->prepare("UPDATE orders SET paymentSlip = ?, transactionRef = ?, slipStatus = ?, slipVerifiedBy = ?, slipVerifiedAt = ?, slipNote = NULL WHERE id = ?");
        $updSlip->execute([$newSlipUrl, $txRefToSave, $nextSlipStatus, $verifiedBy, $verifiedAt, $orderId]);

        $oldSlip = trim((string)($existingOrder['paymentSlip'] ?? ''));
        if ($oldSlip !== '' && $oldSlip !== $newSlipUrl && strpos($oldSlip, 'assets/uploads/slips/') === 0) {
            $slipsRoot = realpath(__DIR__ . '/../assets/uploads/slips');
            $oldRealPath = realpath(__DIR__ . '/../' . $oldSlip);
            if ($slipsRoot && $oldRealPath && strpos($oldRealPath, $slipsRoot . DIRECTORY_SEPARATOR) === 0 && is_file($oldRealPath)) {
                @unlink($oldRealPath);
            }
        }

        echo json_encode([
            'ok' => true,
            'paymentSlip' => $newSlipUrl,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 17b. UPLOAD_VIDEO (Admin Product Mouse-Over Video Upload)
    if ($action === 'UPLOAD_VIDEO') {
        $file = $_FILES['video'] ?? null;
        $res = handleSecureVideoUpload($file, 'videos', 'prod_vid');
        if ($res['ok']) {
            echo json_encode(['ok' => true, 'url' => $res['url']], JSON_UNESCAPED_UNICODE);
        } else {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => $res['error']], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    // 5.3 CHECK_VERSION (Public / Mobile App)
    if ($action === 'CHECK_VERSION') {
        $stmt = $pdo->query("SELECT `key`, `value` FROM settings WHERE `key` IN ('app_version', 'app_min_version', 'app_download_url')");
        $verSettings = [];
        while ($r = $stmt->fetch()) {
            $verSettings[$r['key']] = $r['value'];
        }
        echo json_encode([
            'ok' => true,
            'latestVersion' => $verSettings['app_version'] ?? '1.2.0',
            'minSupportedVersion' => $verSettings['app_min_version'] ?? '1.0.0',
            'downloadUrl' => $verSettings['app_download_url'] ?? 'https://pontpont.com/download'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

// --------------------------------------------------------------------------
// 5.1. CHAT_MESSAGE (Customer Chatbot Query)
    if ($action === 'CHAT_MESSAGE') {
        $message = trim($body['message'] ?? '');
        if (!$message) {
        http_response_code(400);
            echo json_encode(['error' => 'Message cannot be empty.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Sanitize optional temporary chat history (max last 8 turns)
        $rawHistory = is_array($body['history'] ?? null) ? array_slice($body['history'], -8) : [];
        $cleanHistory = [];
        foreach ($rawHistory as $h) {
            if (!is_array($h)) continue;
            $hText = trim((string)($h['text'] ?? ''));
            if ($hText === '') continue;
            $hRole = (($h['role'] ?? '') === 'user') ? 'user' : 'bot';
            $cleanHistory[] = ['role' => $hRole, 'text' => mb_substr($hText, 0, 1500)];
        }

        $overrideConfig = null;
        if ($sessionUser && $sessionUser['role'] === 'admin' && is_array($body['overrideConfig'] ?? null)) {
            $overrideConfig = $body['overrideConfig'];
        }

        $res = processAiChatbotQuery($pdo, $message, $cleanHistory, $overrideConfig);

        // Log customer/visitor AI conversation turn (skip admin test overrides)
        if ($overrideConfig === null && !empty($res['reply'])) {
            $clientSessionId = trim((string)($body['sessionId'] ?? ''));
            if ($clientSessionId === '') {
                $clientSessionId = $sessionUser
                    ? ('usr-' . $sessionUser['id'])
                    : ('web-' . substr(hash('sha256', session_id() ?: ($_SERVER['REMOTE_ADDR'] ?? 'guest')), 0, 16));
            }
            logAiChatTurn($pdo, [
                'sessionId'   => $clientSessionId,
                'channel'     => 'web',
                'userId'      => $sessionUser['id'] ?? null,
                'userName'    => $sessionUser['name'] ?? 'Guest Visitor',
                'userEmail'   => $sessionUser['email'] ?? null,
                'userMessage' => $message,
                'botReply'    => (string)$res['reply'],
                'provider'    => $res['provider'] ?? null,
                'model'       => $res['model'] ?? null,
            ]);
        }

        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }



    // 5.2. FETCH_AI_MODELS (Fetch AI Models dynamically from Provider API)
    if ($action === 'FETCH_AI_MODELS') {
        if (!$sessionUser || $sessionUser['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Forbidden: Main Admin privileges required.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $provider = trim($body['provider'] ?? '');
        $apiKey = trim($body['apiKey'] ?? '');
        $apiUrl = trim($body['apiUrl'] ?? '');
        $models = [];
        $apiError = null;

        // If admin left API key blank, reuse saved key from DB
        if ($apiKey === '' && $sessionUser && $sessionUser['role'] === 'admin') {
            try {
                $kStmt = $pdo->query("SELECT apiKey FROM chatbot_config WHERE id = 1 LIMIT 1");
                $kRow = $kStmt->fetch();
                if ($kRow && !empty($kRow['apiKey'])) {
                    $apiKey = trim((string)$kRow['apiKey']);
                }
            } catch (\Throwable $e) {}
        }

        if ($provider === 'bedrock') {
            echo json_encode([
                'ok' => false,
                'models' => [],
                'error' => 'Amazon Bedrock သည် API Key (Bearer Token) ဖြင့် Models စာရင်း အလိုအလျောက် ဆွဲယူခြင်းကို မပံ့ပိုးပါ။ မော်ဒယ်အမည်ကို Input တွင် တိုက်ရိုက် ရိုက်ထည့်ပေးပါရန်။'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($provider === 'mock') {
            echo json_encode([
                'ok' => false,
                'models' => [],
                'error' => 'Built-in Rule Engine အတွက် ပြင်ပ AI Model မလိုအပ်ပါ။'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        try {
            $isGeminiKey = (strpos($apiKey, 'AIzaSy') === 0 || strpos($apiKey, 'AQ.') === 0);
            $effectiveApiUrl = ($provider === 'custom') ? $apiUrl : '';
            if ($provider === 'gemini' || (!$provider && $isGeminiKey)) {
                if (!$apiKey) {
                    echo json_encode(['ok' => false, 'models' => [], 'error' => 'Google Gemini API Key ဖြည့်သွင်းရန် လိုအပ်ပါသည်။'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                $url = "https://generativelanguage.googleapis.com/v1beta/models?key=" . urlencode($apiKey);
                $res = makeHttpRequest($url, 'GET', ['x-goog-api-key' => $apiKey], null, 15);
                if ($res['status'] === 200 && $res['body']) {
                    $data = json_decode($res['body'], true);
                    if (isset($data['models']) && is_array($data['models'])) {
                        foreach ($data['models'] as $m) {
                            $methods = $m['supportedGenerationMethods'] ?? [];
                            $name = $m['name'] ?? '';
                            if (in_array('generateContent', $methods) || strpos($name, 'gemini') !== false) {
                                $cleanName = str_replace('models/', '', $name);
                                if ($cleanName && !preg_match('/(tts|image|nano-banana|embedding|imagen|veo)/i', $cleanName)) {
                                    $models[] = $cleanName;
                                }
                            }
                        }
                        // Prioritize fast reliable text chat models at the top
                        $preferred = ['gemini-flash-lite-latest', 'gemini-3.1-flash-lite', 'gemini-3-flash-preview', 'gemini-3.1-flash-lite-preview'];
                        usort($models, function($a, $b) use ($preferred) {
                            $ia = array_search($a, $preferred, true);
                            $ib = array_search($b, $preferred, true);
                            $pa = ($ia === false) ? 999 : $ia;
                            $pb = ($ib === false) ? 999 : $ib;
                            return $pa <=> $pb;
                        });
                    } elseif (!empty($res['body'])) {
                        $snippet = mb_substr(trim(strip_tags($res['body'])), 0, 160);
                        $apiError = "Gemini API မှ JSON မဟုတ်သော တုံ့ပြန်မှု ရရှိပါသည်: {$snippet}";
                    }
                } else {
                    $errDec = json_decode($res['body'], true);
                    $fallbackBody = mb_substr(trim(strip_tags((string)($res['body'] ?? ''))), 0, 160);
                    $apiError = $errDec['error']['message'] ?? ("HTTP " . $res['status'] . ": " . ($fallbackBody ?: 'Google Gemini API မှ Models ဆွဲယူ၍ မရရှိပါ'));
                }
            } else {
                $url = $effectiveApiUrl;
                if (!$url) {
                    $url = ($provider === 'groq') ? 'https://api.groq.com/openai/v1/models' : 'https://api.openai.com/v1/models';
                } else {
                    if (substr($url, -7) !== '/models') {
                        $url = rtrim($url, '/') . '/models';
                    }
                }
                if (!isSafeExternalUrl($url)) {
                    echo json_encode(['ok' => false, 'models' => [], 'error' => 'Invalid or disallowed API URL.'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                $headers = [];
                if ($apiKey) {
                    $headers['Authorization'] = "Bearer {$apiKey}";
                }
                $res = makeHttpRequest($url, 'GET', $headers, null, 15);
                if ($res['status'] === 200 && $res['body']) {
                    $data = json_decode($res['body'], true);
                    if (isset($data['data']) && is_array($data['data'])) {
                        foreach ($data['data'] as $m) {
                            if (!empty($m['id'])) $models[] = $m['id'];
                        }
                    } elseif (isset($data['models']) && is_array($data['models'])) {
                        foreach ($data['models'] as $m) {
                            if (!empty($m['id'])) $models[] = $m['id'];
                            elseif (!empty($m['name'])) $models[] = $m['name'];
                        }
                    } elseif (!empty($res['body'])) {
                        $snippet = mb_substr(trim(strip_tags($res['body'])), 0, 160);
                        $apiError = "Provider API မှ JSON မဟုတ်သော တုံ့ပြန်မှု ရရှိပါသည်: {$snippet}";
                    }
                } else {
                    $errDec = json_decode($res['body'], true);
                    $fallbackBody = mb_substr(trim(strip_tags((string)($res['body'] ?? ''))), 0, 160);
                    $apiError = $errDec['error']['message'] ?? ("HTTP " . $res['status'] . ": " . ($fallbackBody ?: 'API မှ Models ဆွဲယူ၍ မရရှိပါ'));
                }
            }
        } catch (Exception $e) {
            $apiError = $e->getMessage();
        }

        $models = array_values(array_unique($models));

        if (!empty($models)) {
            echo json_encode(['ok' => true, 'models' => $models], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(['ok' => false, 'models' => [], 'error' => $apiError ?: 'API မှ Models များ မရရှိပါ (API Key နှင့် Provider ကို စစ်ဆေးပါ)'], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    // --------------------------------------------------------------------------
    // ALL REMAINING ACTIONS REQUIRE ADMIN PRIVILEGES (Main Admin or Sale Admin)
    // --------------------------------------------------------------------------
    if (!$sessionUser || !in_array($sessionUser['role'], ['admin', 'sale_admin'], true)) {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden: Admin privileges required.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Actions restricted exclusively to Main Admin (disabled for Sale Admin)
    $mainAdminOnlyActions = [
        'UPDATE_USER_ROLE',
        'DELETE_USER',
        'UPDATE_THEME',
        'UPDATE_CHATBOT_CONFIG',
        'DELETE_CHAT_SESSION',
        'TEST_TELEGRAM',
        'SETUP_TELEGRAM_WEBHOOK',
        'CHECK_TELEGRAM_WEBHOOK',
        'TELEGRAM_GROUP_ADMIN_CMD',
        'TEST_FACEBOOK_CONNECTION',
        'TEST_CHATBOT_CONNECTION',
    ];
    if (in_array($action, $mainAdminOnlyActions, true) && $sessionUser['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden: Main Admin privileges required.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'UPDATE_SETTINGS' && $sessionUser['role'] !== 'admin') {
        $incomingKeys = is_array($body['settings'] ?? null) ? array_keys($body['settings']) : [];
        if (empty($incomingKeys) || array_diff($incomingKeys, ['product_badges'])) {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden: Main Admin privileges required.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // 6. UPDATE_ORDER_STATUS
    if ($action === 'UPDATE_ORDER_STATUS') {
        $orderId = trim($body['orderId'] ?? '');
        $status = trim($body['status'] ?? '');
        $allowed = ['Pending', 'Confirmed', 'Shipped', 'Delivered', 'Completed', 'Cancelled'];
        if (in_array($status, $allowed)) {
            $upd = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $upd->execute([$status, $orderId]);
        }
        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 6a. VERIFY_ORDER_SLIP (Admin / Sale Admin checks & verifies or rejects customer payment slip)
    if ($action === 'VERIFY_ORDER_SLIP') {
        $orderId = trim((string)($body['orderId'] ?? ''));
        $slipStatus = strtolower(trim((string)($body['slipStatus'] ?? 'verified')));
        $slipNote = isset($body['slipNote']) ? mb_substr(trim((string)$body['slipNote']), 0, 250) : '';
        $orderStatus = isset($body['orderStatus']) ? trim((string)$body['orderStatus']) : '';

        if ($orderId === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Order ID is required.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (!in_array($slipStatus, ['pending', 'verified', 'rejected'], true)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Invalid slip verification status.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $findStmt = $pdo->prepare("SELECT id, status FROM orders WHERE id = ? LIMIT 1");
        $findStmt->execute([$orderId]);
        $ordRow = $findStmt->fetch();
        if (!$ordRow) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Order not found.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $verifiedBy = ($slipStatus === 'pending')
            ? null
            : mb_substr(trim((string)($sessionUser['name'] ?? ($sessionUser['email'] ?? 'Admin'))), 0, 100);
        $verifiedAt = ($slipStatus === 'pending') ? null : gmdate('Y-m-d\TH:i:s\Z');
        $noteVal = ($slipNote !== '') ? $slipNote : null;

        $allowedOrderStatuses = ['Pending', 'Confirmed', 'Shipped', 'Delivered', 'Completed', 'Cancelled'];
        if ($orderStatus !== '' && in_array($orderStatus, $allowedOrderStatuses, true)) {
            $upd = $pdo->prepare("UPDATE orders SET slipStatus = ?, slipVerifiedBy = ?, slipVerifiedAt = ?, slipNote = ?, status = ? WHERE id = ?");
            $upd->execute([$slipStatus, $verifiedBy, $verifiedAt, $noteVal, $orderStatus, $orderId]);
        } else {
            $upd = $pdo->prepare("UPDATE orders SET slipStatus = ?, slipVerifiedBy = ?, slipVerifiedAt = ?, slipNote = ? WHERE id = ?");
            $upd->execute([$slipStatus, $verifiedBy, $verifiedAt, $noteVal, $orderId]);
        }

        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 6b. DELETE_ORDER
    if ($action === 'DELETE_ORDER') {
        $orderId = trim($body['orderId'] ?? '');
        if ($orderId === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Order ID is required.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $findOrder = $pdo->prepare("SELECT id, paymentSlip FROM orders WHERE id = ? LIMIT 1");
        $findOrder->execute([$orderId]);
        $existingOrder = $findOrder->fetch();
        if (!$existingOrder) {
            http_response_code(404);
            echo json_encode(['error' => 'Order not found.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $del = $pdo->prepare("DELETE FROM orders WHERE id = ?");
        $del->execute([$orderId]);

        $slip = trim((string)($existingOrder['paymentSlip'] ?? ''));
        if ($slip !== '' && strpos($slip, 'assets/uploads/slips/') === 0) {
            $slipsRoot = realpath(__DIR__ . '/../assets/uploads/slips');
            $slipRealPath = realpath(__DIR__ . '/../' . $slip);
            if ($slipsRoot && $slipRealPath && strpos($slipRealPath, $slipsRoot . DIRECTORY_SEPARATOR) === 0 && is_file($slipRealPath)) {
                @unlink($slipRealPath);
            }
        }

        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Helper: Normalize and validate per-color images and ID codes when named colors are configured
    function normalizeAndValidateProductColors(array $p, ?string &$errorMsg = null): array {
        $errorMsg = null;
        $rawColors = $p['colors'] ?? null;
        if (!is_array($rawColors)) {
            $decoded = json_decode((string)($p['colorsJson'] ?? '[]'), true);
            $rawColors = is_array($decoded) ? $decoded : [];
        }
        $normalized = [];
        foreach ($rawColors as $c) {
            if (!is_array($c)) continue;
            $name    = trim((string)($c['name'] ?? ''));
            $hex     = trim((string)($c['hex'] ?? '#9C5B34'));
            $img     = trim((string)($c['image'] ?? ''));
            $code    = trim((string)($c['code'] ?? ''));
            $newCode = trim((string)($c['newCode'] ?? ''));
            if ($name === '') continue;
            if (!preg_match('/^#[0-9A-Fa-f]{3,8}$/', $hex)) {
                $hex = '#9C5B34';
            }
            $item = ['name' => mb_substr($name, 0, 50), 'hex' => $hex, 'outOfStock' => !empty($c['outOfStock'])];
            if ($code !== '') {
                $item['code'] = mb_substr($code, 0, 50);
            }
            if ($newCode !== '') {
                $item['newCode'] = mb_substr($newCode, 0, 80);
            }
            if ($img !== '') {
                $item['image'] = $img;
            }
            $normalized[] = $item;
        }

        $hasNamedColors = count($normalized) > 1 || (count($normalized) === 1 && strcasecmp($normalized[0]['name'], 'Default') !== 0);
        if ($hasNamedColors) {
            $count = count($normalized);
            $missingCodes = [];
            $missingImages = [];
            foreach ($normalized as $c) {
                if (empty($c['code'])) {
                    $missingCodes[] = $c['name'];
                }
                if (empty($c['image'])) {
                    $missingImages[] = $c['name'];
                }
            }
            if (!empty($missingCodes)) {
                $errorMsg = "ရွေးထားသော အရောင် {$count} ရောင်အတွက် ID Code {$count} ခု အပြည့်အစုံ ထည့်သွင်းပေးပါ (ID Code မပါသေးသော အရောင်: " . implode(', ', $missingCodes) . ")";
                return [];
            }
            if (!empty($missingImages)) {
                $errorMsg = "ရွေးထားသော အရောင် {$count} ရောင်အတွက် ဓာတ်ပုံ {$count} ပုံ အပြည့်အစုံ ထည့်သွင်းပေးပါ (ပုံမပါသေးသော အရောင်: " . implode(', ', $missingImages) . ")";
                return [];
            }
        }
        return $normalized;
    }

    function deriveSummaryProductCode(array $p, array $normalizedColors): ?string {
        $codes = [];
        foreach ($normalizedColors as $c) {
            if (!empty($c['code'])) {
                $codes[] = trim((string)$c['code']);
            }
        }
        $codes = array_values(array_unique($codes));
        if (!empty($codes)) {
            return mb_substr(implode(', ', $codes), 0, 500);
        }
        $single = trim((string)($p['productCode'] ?? ''));
        return $single !== '' ? mb_substr($single, 0, 500) : null;
    }

    function deriveSummaryNewProductCode(array $p, array $normalizedColors): ?string {
        $codes = [];
        foreach ($normalizedColors as $c) {
            if (!empty($c['newCode'])) {
                $codes[] = trim((string)$c['newCode']);
            }
        }
        $codes = array_values(array_unique($codes));
        if (!empty($codes)) {
            return implode(', ', $codes);
        }
        $single = trim((string)($p['newProductCode'] ?? ''));
        return $single !== '' ? $single : null;
    }

    // 7. ADD_PRODUCT
    if ($action === 'ADD_PRODUCT') {
        $p = $body['product'] ?? [];
        $colorError = null;
        $normalizedColors = normalizeAndValidateProductColors($p, $colorError);
        if ($colorError !== null) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => $colorError], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $id = !empty($p['id']) ? trim($p['id']) : ('pp-bag-' . time());
        $productCode = deriveSummaryProductCode($p, $normalizedColors);
        $newProductCode = deriveSummaryNewProductCode($p, $normalizedColors);
        $nameEn = trim($p['nameEn'] ?? 'New Pont Pont Handbag');
        $nameMm = trim($p['nameMm'] ?? 'ပုံ့ပုံ့ ဒီဇိုင်းသစ် အိတ်');
        $category = trim($p['category'] ?? 'Tote');
        $categoryMm = trim($p['categoryMm'] ?? 'လက်ဆွဲအိတ်');
        $price = max(0, (int)($p['price'] ?? 0));
        $rawOriginal = !empty($p['originalPrice']) ? (int)$p['originalPrice'] : null;
        $originalPrice = ($rawOriginal !== null && $rawOriginal > $price) ? $rawOriginal : null;
        $wholesalePrice = !empty($p['wholesalePrice']) ? (int)$p['wholesalePrice'] : null;
        $firstColorImg = (!empty($normalizedColors[0]['image'])) ? trim((string)$normalizedColors[0]['image']) : '';
        $image = !empty($p['image']) ? trim($p['image']) : ($firstColorImg ?: 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?auto=format&fit=crop&w=900&q=80');
        $hoverVideo = sanitizeProductHoverVideo($p['hoverVideo'] ?? '');
        $colorsJson = json_encode($normalizedColors, JSON_UNESCAPED_UNICODE);
        $badge = !empty($p['badge']) ? trim($p['badge']) : null;
        $rating = !empty($p['rating']) ? (float)$p['rating'] : 5.0;
        $reviewsCount = !empty($p['reviewsCount']) ? (int)$p['reviewsCount'] : 1;
        $outOfStock = !empty($p['outOfStock']) ? 1 : 0;
        if (!empty($normalizedColors)) {
            $allColorsOut = true;
            foreach ($normalizedColors as $nc) {
                if (empty($nc['outOfStock'])) {
                    $allColorsOut = false;
                    break;
                }
            }
            if ($allColorsOut) {
                $outOfStock = 1;
            }
        }
        $isPromotion = !empty($p['isPromotion']) ? 1 : 0;
        $rawPromoDate = trim((string)($p['promotionEndDate'] ?? ''));
        $promotionEndDate = ($isPromotion && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawPromoDate)) ? $rawPromoDate : null;
        $hidePrice = !empty($p['hidePrice']) ? 1 : 0;
        $stock = $outOfStock ? 0 : 1;
        $material = trim($p['material'] ?? 'High-Grade PU Leather');
        $dimensions = trim($p['dimensions'] ?? 'Standard');
        $descriptionEn = trim($p['descriptionEn'] ?? '');
        $descriptionMm = trim($p['descriptionMm'] ?? '');

        $nowIso = gmdate('Y-m-d\TH:i:s\Z');
        $actorName = trim((string)($sessionUser['name'] ?? ($sessionUser['email'] ?? 'Admin')));

        $insProd = $pdo->prepare("INSERT INTO products (id, productCode, newProductCode, nameEn, nameMm, category, categoryMm, price, image, hoverVideo, colorsJson, rating, reviewsCount, stock, outOfStock, isPromotion, promotionEndDate, hidePrice, material, dimensions, descriptionEn, descriptionMm, sortOrder, createdAt, updatedAt, updatedBy, lastAction) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, 'added')");
        $insProd->execute([
            $id, $productCode, $newProductCode, $nameEn, $nameMm, $category, $categoryMm, $price,
            $image, $hoverVideo, $colorsJson, $rating, $reviewsCount,
            $stock, $outOfStock, $isPromotion, $promotionEndDate, $hidePrice, $material, $dimensions, $descriptionEn, $descriptionMm,
            $nowIso, $nowIso, $actorName
        ]);

        recordProductActivity($pdo, [
            'id'          => $id,
            'productCode' => $productCode,
            'nameEn'      => $nameEn,
            'nameMm'      => $nameMm,
            'category'    => $category,
            'categoryMm'  => $categoryMm,
            'price'       => $price,
            'image'       => $image,
            'colors'      => $normalizedColors,
        ], 'added', $sessionUser, $nowIso);

        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 8. UPDATE_PRODUCT
    if ($action === 'UPDATE_PRODUCT') {
        $p = $body['product'] ?? [];
        $id = trim($p['id'] ?? '');
        if ($id) {
            $colorError = null;
            $normalizedColors = normalizeAndValidateProductColors($p, $colorError);
            if ($colorError !== null) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => $colorError], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $productCode = deriveSummaryProductCode($p, $normalizedColors);
            $newProductCode = deriveSummaryNewProductCode($p, $normalizedColors);
            $nameEn = trim($p['nameEn'] ?? '');
            $nameMm = trim($p['nameMm'] ?? '');
            $category = trim($p['category'] ?? '');
            $categoryMm = trim($p['categoryMm'] ?? '');
            $price = max(0, (int)($p['price'] ?? 0));
            $rawOriginal = !empty($p['originalPrice']) ? (int)$p['originalPrice'] : null;
            $originalPrice = ($rawOriginal !== null && $rawOriginal > $price) ? $rawOriginal : null;
            $wholesalePrice = !empty($p['wholesalePrice']) ? (int)$p['wholesalePrice'] : null;
            $firstColorImg = (!empty($normalizedColors[0]['image'])) ? trim((string)$normalizedColors[0]['image']) : '';
            $image = !empty($p['image']) ? trim($p['image']) : $firstColorImg;
            $hoverVideo = sanitizeProductHoverVideo($p['hoverVideo'] ?? '');
            $colorsJson = json_encode($normalizedColors, JSON_UNESCAPED_UNICODE);
            $badge = !empty($p['badge']) ? trim($p['badge']) : null;
            $rating = !empty($p['rating']) ? (float)$p['rating'] : 5.0;
            $reviewsCount = !empty($p['reviewsCount']) ? (int)$p['reviewsCount'] : 1;
            $outOfStock = !empty($p['outOfStock']) ? 1 : 0;
            if (!empty($normalizedColors)) {
                $allColorsOut = true;
                foreach ($normalizedColors as $nc) {
                    if (empty($nc['outOfStock'])) {
                        $allColorsOut = false;
                        break;
                    }
                }
                if ($allColorsOut) {
                    $outOfStock = 1;
                }
            }
            $isPromotion = !empty($p['isPromotion']) ? 1 : 0;
            $rawPromoDate = trim((string)($p['promotionEndDate'] ?? ''));
            $promotionEndDate = ($isPromotion && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawPromoDate)) ? $rawPromoDate : null;
            $hidePrice = !empty($p['hidePrice']) ? 1 : 0;
            $stock = $outOfStock ? 0 : 1;
            $material = trim($p['material'] ?? '');
            $dimensions = trim($p['dimensions'] ?? '');
            $descriptionEn = trim($p['descriptionEn'] ?? '');
            $descriptionMm = trim($p['descriptionMm'] ?? '');
            $nowIso = gmdate('Y-m-d\TH:i:s\Z');
            $actorName = trim((string)($sessionUser['name'] ?? ($sessionUser['email'] ?? 'Admin')));

            $updProd = $pdo->prepare("UPDATE products SET productCode = ?, newProductCode = ?, nameEn = ?, nameMm = ?, category = ?, categoryMm = ?, price = ?, image = ?, hoverVideo = ?, colorsJson = ?, rating = ?, reviewsCount = ?, stock = ?, outOfStock = ?, isPromotion = ?, promotionEndDate = ?, hidePrice = ?, material = ?, dimensions = ?, descriptionEn = ?, descriptionMm = ?, createdAt = COALESCE(createdAt, ?), updatedAt = ?, updatedBy = ?, lastAction = 'edited' WHERE id = ?");
            $updProd->execute([
                $productCode, $newProductCode, $nameEn, $nameMm, $category, $categoryMm, $price,
                $image, $hoverVideo, $colorsJson, $rating, $reviewsCount,
                $stock, $outOfStock, $isPromotion, $promotionEndDate, $hidePrice, $material, $dimensions, $descriptionEn, $descriptionMm,
                $nowIso, $nowIso, $actorName, $id
            ]);

            recordProductActivity($pdo, [
                'id'          => $id,
                'productCode' => $productCode,
                'nameEn'      => $nameEn,
                'nameMm'      => $nameMm,
                'category'    => $category,
                'categoryMm'  => $categoryMm,
                'price'       => $price,
                'image'       => $image,
                'colors'      => $normalizedColors,
            ], 'edited', $sessionUser, $nowIso);
        }

        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 8a. GET_PRODUCT_RECORDS (Fetch daily product upload/edit records)
    if ($action === 'GET_PRODUCT_RECORDS') {
        $dateFilter = trim((string)($body['date'] ?? ''));
        if ($dateFilter !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
            $stmt = $pdo->prepare("SELECT id, productId, productCode, nameEn, nameMm, category, categoryMm, price, image, hasUploadedImage, actionType, recordDate, actorName, actorEmail, createdAt FROM product_records WHERE recordDate = ? ORDER BY createdAt DESC, id DESC");
            $stmt->execute([$dateFilter]);
        } else {
            $stmt = $pdo->query("SELECT id, productId, productCode, nameEn, nameMm, category, categoryMm, price, image, hasUploadedImage, actionType, recordDate, actorName, actorEmail, createdAt FROM product_records ORDER BY recordDate DESC, createdAt DESC, id DESC LIMIT 3000");
        }
        $rows = [];
        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $rows[] = [
                'id'               => (int)$r['id'],
                'productId'        => (string)$r['productId'],
                'productCode'      => !empty($r['productCode']) ? (string)$r['productCode'] : null,
                'nameEn'           => (string)$r['nameEn'],
                'nameMm'           => (string)$r['nameMm'],
                'category'         => (string)$r['category'],
                'categoryMm'       => !empty($r['categoryMm']) ? (string)$r['categoryMm'] : '',
                'price'            => (int)$r['price'],
                'image'            => (string)$r['image'],
                'hasUploadedImage' => (bool)$r['hasUploadedImage'],
                'actionType'       => (string)$r['actionType'],
                'recordDate'       => (string)$r['recordDate'],
                'actorName'        => !empty($r['actorName']) ? (string)$r['actorName'] : 'Admin',
                'actorEmail'       => !empty($r['actorEmail']) ? (string)$r['actorEmail'] : null,
                'createdAt'        => (string)$r['createdAt'],
            ];
        }
        echo json_encode([
            'ok'          => true,
            'todayDateMm' => gmdate('Y-m-d', time() + 23400),
            'records'     => $rows,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 8b. TOGGLE_PRODUCT_OUT_OF_STOCK
    if ($action === 'TOGGLE_PRODUCT_OUT_OF_STOCK') {
        $productId = trim($body['productId'] ?? '');
        $outOfStock = !empty($body['outOfStock']) ? 1 : 0;
        $stock = $outOfStock ? 0 : 1;
        if ($productId) {
            $upd = $pdo->prepare("UPDATE products SET outOfStock = ?, stock = ? WHERE id = ?");
            $upd->execute([$outOfStock, $stock, $productId]);
        }
        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 8c. TOGGLE_COLOR_OUT_OF_STOCK (Per-color Out of Stock quick toggle)
    if ($action === 'TOGGLE_COLOR_OUT_OF_STOCK') {
        $productId = trim((string)($body['productId'] ?? ''));
        $colorIndex = isset($body['colorIndex']) ? (int)$body['colorIndex'] : -1;
        $colorName = trim((string)($body['colorName'] ?? ''));
        $colorOut = !empty($body['outOfStock']);

        if ($productId !== '') {
            $pStmt = $pdo->prepare("SELECT id, colorsJson, outOfStock FROM products WHERE id = ? LIMIT 1");
            $pStmt->execute([$productId]);
            $prodRow = $pStmt->fetch(PDO::FETCH_ASSOC);
            if ($prodRow) {
                $colorsArr = json_decode((string)($prodRow['colorsJson'] ?? '[]'), true);
                if (is_array($colorsArr) && !empty($colorsArr)) {
                    $updatedAny = false;
                    foreach ($colorsArr as $idx => &$clr) {
                        if (!is_array($clr)) continue;
                        $matchIdx = ($colorIndex >= 0 && $idx === $colorIndex);
                        $matchName = ($colorName !== '' && strcasecmp(trim((string)($clr['name'] ?? '')), $colorName) === 0);
                        if ($matchIdx || $matchName) {
                            $clr['outOfStock'] = $colorOut;
                            $updatedAny = true;
                            if ($matchIdx) break;
                        }
                    }
                    unset($clr);

                    if ($updatedAny) {
                        $allOut = true;
                        foreach ($colorsArr as $clr) {
                            if (empty($clr['outOfStock'])) {
                                $allOut = false;
                                break;
                            }
                        }
                        $prodOut = $allOut ? 1 : ($colorOut ? (int)$prodRow['outOfStock'] : 0);
                        $prodStock = $prodOut ? 0 : 1;
                        $upd = $pdo->prepare("UPDATE products SET colorsJson = ?, outOfStock = ?, stock = ? WHERE id = ?");
                        $upd->execute([json_encode($colorsArr, JSON_UNESCAPED_UNICODE), $prodOut, $prodStock, $productId]);
                    }
                }
            }
        }
        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 9. DELETE_PRODUCT
    if ($action === 'DELETE_PRODUCT') {
        $productId = trim($body['productId'] ?? '');
        $del = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $del->execute([$productId]);
        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 9b. BACKUP_PRODUCTS (Full JSON Backup of Products, Categories & Product Brands)
    if ($action === 'BACKUP_PRODUCTS') {
        $prodStmt = $pdo->query("SELECT * FROM products ORDER BY sortOrder ASC, id ASC");
        $rawProducts = $prodStmt->fetchAll(PDO::FETCH_ASSOC);
        $backupProducts = [];
        foreach ($rawProducts as $p) {
            $colors = json_decode((string)($p['colorsJson'] ?? '[]'), true);
            if (!is_array($colors)) $colors = [];
            $isOutOfStock = isset($p['outOfStock']) ? ((int)$p['outOfStock'] === 1) : ((int)($p['stock'] ?? 1) <= 0);
            $backupProducts[] = [
                'id'               => (string)$p['id'],
                'productCode'      => !empty($p['productCode']) ? (string)$p['productCode'] : null,
                'nameEn'           => (string)($p['nameEn'] ?? ''),
                'nameMm'           => (string)($p['nameMm'] ?? ''),
                'category'         => (string)($p['category'] ?? ''),
                'categoryMm'       => (string)($p['categoryMm'] ?? ''),
                'price'            => (int)($p['price'] ?? 0),
                'image'            => (string)($p['image'] ?? ''),
                'hoverVideo'       => !empty($p['hoverVideo']) ? (string)$p['hoverVideo'] : null,
                'colors'           => $colors,
                'rating'           => (float)($p['rating'] ?? 5.0),
                'reviewsCount'     => (int)($p['reviewsCount'] ?? 1),
                'stock'            => $isOutOfStock ? 0 : 1,
                'outOfStock'       => $isOutOfStock,
                'isPromotion'      => !empty($p['isPromotion']),
                'promotionEndDate' => !empty($p['promotionEndDate']) ? (string)$p['promotionEndDate'] : null,
                'hidePrice'        => !empty($p['hidePrice']),
                'material'         => (string)($p['material'] ?? ''),
                'dimensions'       => (string)($p['dimensions'] ?? ''),
                'descriptionEn'    => (string)($p['descriptionEn'] ?? ''),
                'descriptionMm'    => (string)($p['descriptionMm'] ?? ''),
                'sortOrder'        => (int)($p['sortOrder'] ?? 0),
                'createdAt'        => !empty($p['createdAt']) ? (string)$p['createdAt'] : null,
                'updatedAt'        => !empty($p['updatedAt']) ? (string)$p['updatedAt'] : null,
                'updatedBy'        => !empty($p['updatedBy']) ? (string)$p['updatedBy'] : null,
                'lastAction'       => !empty($p['lastAction']) ? (string)$p['lastAction'] : null,
            ];
        }

        $catStmt = $pdo->query("SELECT id, labelEn, labelMm, sortOrder FROM categories ORDER BY sortOrder ASC");
        $backupCategories = [];
        foreach ($catStmt->fetchAll(PDO::FETCH_ASSOC) as $cat) {
            $backupCategories[] = [
                'id'        => (string)$cat['id'],
                'labelEn'   => (string)($cat['labelEn'] ?? ''),
                'labelMm'   => (string)($cat['labelMm'] ?? ''),
                'sortOrder' => (int)($cat['sortOrder'] ?? 0),
            ];
        }

        $productBadges = [];
        try {
            $badgeStmt = $pdo->prepare("SELECT `value` FROM settings WHERE `key` = 'product_badges' LIMIT 1");
            $badgeStmt->execute();
            $badgeVal = $badgeStmt->fetchColumn();
            if ($badgeVal) {
                $decodedBadges = json_decode((string)$badgeVal, true);
                if (is_array($decodedBadges)) {
                    $productBadges = array_values(array_filter(array_map('strval', $decodedBadges)));
                }
            }
        } catch (\Throwable $e) {}

        $mmNow = time() + 23400; // UTC+6:30 Myanmar Time
        echo json_encode([
            'ok'     => true,
            'backup' => [
                'backupType'      => 'pontpont_products_backup',
                'schemaVersion'   => 1,
                'exportedAt'      => gmdate('Y-m-d\TH:i:s\Z'),
                'exportedAtLocal' => gmdate('Y-m-d H:i:s', $mmNow) . ' +06:30',
                'exportedBy'      => (string)($sessionUser['email'] ?? 'admin'),
                'productCount'    => count($backupProducts),
                'categoryCount'   => count($backupCategories),
                'categories'      => $backupCategories,
                'productBadges'   => $productBadges,
                'products'        => $backupProducts,
            ]
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 9c. RESTORE_PRODUCTS_BACKUP (Restore Products from JSON or Full ZIP Backup with Images & Videos)
    if ($action === 'RESTORE_PRODUCTS_BACKUP') {
        $backup = $body['backup'] ?? null;
        $mode = (($body['mode'] ?? 'merge') === 'replace') ? 'replace' : 'merge';
        $restoreCategories = !isset($body['restoreCategories']) || (is_string($body['restoreCategories']) ? !in_array(strtolower($body['restoreCategories']), ['0', 'false', ''], true) : !empty($body['restoreCategories']));

        if ($mode === 'replace' && ($sessionUser['role'] ?? '') !== 'admin') {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Forbidden: Replace All mode requires Main Admin privileges.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $imagesRestored = 0;
        $videosRestored = 0;

        if (!empty($_FILES['backupZip']) && isset($_FILES['backupZip']['tmp_name'])) {
            $zipFile = $_FILES['backupZip'];
            if ($zipFile['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($zipFile['tmp_name'])) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'ZIP Backup ဖိုင် Upload တင်ရာတွင် အမှားဖြစ်ပွားပါသည် (Code: ' . (int)$zipFile['error'] . ')'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            require_once __DIR__ . '/../config/xlsx_helper.php';
            $prodUploadDir = __DIR__ . '/../assets/uploads/products/';
            $vidUploadDir = __DIR__ . '/../assets/uploads/videos/';
            if (!is_dir($prodUploadDir)) @mkdir($prodUploadDir, 0775, true);
            if (!is_dir($vidUploadDir)) @mkdir($vidUploadDir, 0775, true);

            try {
                xlsxReadZipEntries($zipFile['tmp_name'], static function ($entryName, $tmpEntryPath) use (&$backup, &$imagesRestored, &$videosRestored, $prodUploadDir, $vidUploadDir) {
                    $normName = ltrim(str_replace('\\', '/', $entryName), '/');
                    $base = basename($normName);
                    if ($base === '' || $base === '.' || $base === '..') {
                        return;
                    }

                    if ($normName === 'products_backup.json' || substr($normName, -21) === '/products_backup.json') {
                        $rawJson = @file_get_contents($tmpEntryPath);
                        $decoded = json_decode((string)$rawJson, true);
                        if (is_array($decoded)) {
                            $backup = $decoded;
                        }
                        return;
                    }

                    $safeBase = preg_replace('/[^a-zA-Z0-9._-]/', '_', $base);
                    $ext = strtolower(pathinfo($safeBase, PATHINFO_EXTENSION));

                    if ((strpos($normName, 'images/') === 0 || strpos($normName, '/images/') !== false) && in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                        $bytes = @file_get_contents($tmpEntryPath);
                        if ($bytes !== false && @getimagesizefromstring($bytes) !== false) {
                            if (@copy($tmpEntryPath, $prodUploadDir . $safeBase)) {
                                @chmod($prodUploadDir . $safeBase, 0664);
                                $imagesRestored++;
                            }
                        }
                        return;
                    }

                    if ((strpos($normName, 'videos/') === 0 || strpos($normName, '/videos/') !== false) && in_array($ext, ['mp4', 'webm', 'mov'], true)) {
                        $head = @file_get_contents($tmpEntryPath, false, null, 0, 16);
                        $validVid = false;
                        if ($head !== false && strlen($head) >= 8) {
                            if (($ext === 'mp4' || $ext === 'mov') && substr($head, 4, 4) === 'ftyp') {
                                $validVid = true;
                            } elseif ($ext === 'webm' && substr($head, 0, 4) === "\x1A\x45\xDF\xA3") {
                                $validVid = true;
                            }
                        }
                        if ($validVid) {
                            if (@copy($tmpEntryPath, $vidUploadDir . $safeBase)) {
                                @chmod($vidUploadDir . $safeBase, 0664);
                                $videosRestored++;
                            }
                        }
                    }
                });
            } catch (\Throwable $ze) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'ZIP ဖိုင် ဖတ်ယူရာတွင် အမှားဖြစ်ပွားပါသည်: ' . $ze->getMessage()], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }

        if (!is_array($backup) || !isset($backup['products']) || !is_array($backup['products']) || count($backup['products']) === 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Backup ဖိုင်ထဲတွင် products အချက်အလက် မတွေ့ရှိပါ။'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (isset($backup['backupType']) && $backup['backupType'] !== 'pontpont_products_backup') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Backup ဖိုင်အမျိုးအစား မှားယွင်းနေပါသည်။'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (count($backup['products']) > 5000) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Backup တွင် ပစ္စည်းအရေအတွက် 5000 ထက် ကျော်လွန်နေပါသည်။'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $categoriesAdded = 0;

        try {
            $pdo->beginTransaction();

            // Optionally restore missing categories
            if ($restoreCategories && !empty($backup['categories']) && is_array($backup['categories'])) {
                $catIns = $pdo->prepare("INSERT IGNORE INTO categories (id, labelEn, labelMm, sortOrder) VALUES (?, ?, ?, ?)");
                foreach ($backup['categories'] as $idx => $cat) {
                    if (!is_array($cat)) continue;
                    $cid = mb_substr(trim((string)($cat['id'] ?? '')), 0, 50);
                    $cEn = mb_substr(trim((string)($cat['labelEn'] ?? '')), 0, 100);
                    $cMm = mb_substr(trim((string)($cat['labelMm'] ?? $cEn)), 0, 100);
                    if ($cid === '' || $cEn === '') continue;
                    $catIns->execute([$cid, $cEn, $cMm, (int)($cat['sortOrder'] ?? $idx)]);
                    if ($catIns->rowCount() > 0) $categoriesAdded++;
                }
            }

            // Optionally merge productBadges setting
            if (!empty($backup['productBadges']) && is_array($backup['productBadges'])) {
                $existingBadges = [];
                $bStmt = $pdo->prepare("SELECT `value` FROM settings WHERE `key` = 'product_badges' LIMIT 1");
                $bStmt->execute();
                $bVal = $bStmt->fetchColumn();
                if ($bVal) {
                    $dec = json_decode((string)$bVal, true);
                    if (is_array($dec)) $existingBadges = $dec;
                }
                $mergedBadges = array_values(array_unique(array_filter(array_map(function($b) {
                    return mb_substr(trim((string)$b), 0, 50);
                }, array_merge($existingBadges, $backup['productBadges'])))));
                $updBadge = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES ('product_badges', ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
                $updBadge->execute([json_encode($mergedBadges, JSON_UNESCAPED_UNICODE)]);
            }

            if ($mode === 'replace') {
                $pdo->exec("DELETE FROM products");
                $existingIds = [];
            } else {
                $existingIds = array_flip($pdo->query("SELECT id FROM products")->fetchAll(PDO::FETCH_COLUMN));
            }

            $upsert = $pdo->prepare("
                INSERT INTO products (id, productCode, newProductCode, nameEn, nameMm, category, categoryMm, price, image, hoverVideo, colorsJson, rating, reviewsCount, stock, outOfStock, isPromotion, promotionEndDate, hidePrice, material, dimensions, descriptionEn, descriptionMm, sortOrder, createdAt, updatedAt, updatedBy, lastAction)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    productCode = VALUES(productCode),
                    newProductCode = COALESCE(VALUES(newProductCode), newProductCode),
                    nameEn = VALUES(nameEn),
                    nameMm = VALUES(nameMm),
                    category = VALUES(category),
                    categoryMm = VALUES(categoryMm),
                    price = VALUES(price),
                    image = VALUES(image),
                    hoverVideo = VALUES(hoverVideo),
                    colorsJson = VALUES(colorsJson),
                    rating = VALUES(rating),
                    reviewsCount = VALUES(reviewsCount),
                    stock = VALUES(stock),
                    outOfStock = VALUES(outOfStock),
                    isPromotion = VALUES(isPromotion),
                    promotionEndDate = VALUES(promotionEndDate),
                    hidePrice = VALUES(hidePrice),
                    material = VALUES(material),
                    dimensions = VALUES(dimensions),
                    descriptionEn = VALUES(descriptionEn),
                    descriptionMm = VALUES(descriptionMm),
                    sortOrder = VALUES(sortOrder),
                    createdAt = COALESCE(VALUES(createdAt), createdAt),
                    updatedAt = COALESCE(VALUES(updatedAt), updatedAt),
                    updatedBy = COALESCE(VALUES(updatedBy), updatedBy),
                    lastAction = COALESCE(VALUES(lastAction), lastAction)
            ");

            foreach ($backup['products'] as $idx => $rawProd) {
                if (!is_array($rawProd)) {
                    $skipped++;
                    continue;
                }
                $nameEn = mb_substr(trim((string)($rawProd['nameEn'] ?? '')), 0, 255);
                $nameMm = mb_substr(trim((string)($rawProd['nameMm'] ?? '')), 0, 255);
                if ($nameEn === '' && $nameMm === '') {
                    $skipped++;
                    continue;
                }
                if ($nameEn === '') $nameEn = $nameMm;
                if ($nameMm === '') $nameMm = $nameEn;

                $id = mb_substr(trim((string)($rawProd['id'] ?? '')), 0, 50);
                if ($id === '') {
                    $id = 'pp-bag-' . time() . '-' . $idx;
                }

                // Sanitize colors array without dropping legacy rows
                $rawColors = $rawProd['colors'] ?? null;
                if (!is_array($rawColors)) {
                    $decodedColors = json_decode((string)($rawProd['colorsJson'] ?? '[]'), true);
                    $rawColors = is_array($decodedColors) ? $decodedColors : [];
                }
                $safeColors = [];
                foreach ($rawColors as $c) {
                    if (!is_array($c)) continue;
                    $cName = mb_substr(trim((string)($c['name'] ?? '')), 0, 50);
                    if ($cName === '') continue;
                    $cHex = trim((string)($c['hex'] ?? '#9C5B34'));
                    if (!preg_match('/^#[0-9A-Fa-f]{3,8}$/', $cHex)) $cHex = '#9C5B34';
                    $cItem = ['name' => $cName, 'hex' => $cHex, 'outOfStock' => !empty($c['outOfStock'])];
                    $cCode = mb_substr(trim((string)($c['code'] ?? '')), 0, 50);
                    if ($cCode !== '') $cItem['code'] = $cCode;
                    $cNewCode = mb_substr(trim((string)($c['newCode'] ?? '')), 0, 80);
                    if ($cNewCode !== '') $cItem['newCode'] = $cNewCode;
                    $cImg = trim((string)($c['image'] ?? ''));
                    if ($cImg !== '') $cItem['image'] = $cImg;
                    $safeColors[] = $cItem;
                }

                $productCode = deriveSummaryProductCode($rawProd, $safeColors);
                $newProductCode = deriveSummaryNewProductCode($rawProd, $safeColors);
                $category = mb_substr(trim((string)($rawProd['category'] ?? 'Tote')), 0, 50) ?: 'Tote';
                $categoryMm = mb_substr(trim((string)($rawProd['categoryMm'] ?? $category)), 0, 100);
                $price = max(0, (int)($rawProd['price'] ?? 0));
                $rawOriginal = isset($rawProd['originalPrice']) && $rawProd['originalPrice'] !== null && $rawProd['originalPrice'] !== '' ? (int)$rawProd['originalPrice'] : null;
                $originalPrice = ($rawOriginal !== null && $rawOriginal > $price) ? $rawOriginal : null;
                $rawWholesale = isset($rawProd['wholesalePrice']) && $rawProd['wholesalePrice'] !== null && $rawProd['wholesalePrice'] !== '' ? (int)$rawProd['wholesalePrice'] : null;
                $wholesalePrice = ($rawWholesale !== null && $rawWholesale > 0) ? $rawWholesale : null;
                $firstColorImg = (!empty($safeColors[0]['image'])) ? trim((string)$safeColors[0]['image']) : '';
                $image = trim((string)($rawProd['image'] ?? '')) ?: ($firstColorImg ?: 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?auto=format&fit=crop&w=900&q=80');
                $hoverVideo = sanitizeProductHoverVideo($rawProd['hoverVideo'] ?? '');
                $colorsJson = json_encode($safeColors, JSON_UNESCAPED_UNICODE);
                $badgeRaw = trim((string)($rawProd['badge'] ?? ''));
                $badge = $badgeRaw !== '' ? mb_substr($badgeRaw, 0, 50) : null;
                $rating = isset($rawProd['rating']) ? max(0, min(5, (float)$rawProd['rating'])) : 5.0;
                $reviewsCount = max(0, (int)($rawProd['reviewsCount'] ?? 1));
                $outOfStock = !empty($rawProd['outOfStock']) || (isset($rawProd['stock']) && (int)$rawProd['stock'] <= 0) ? 1 : 0;
                $stock = $outOfStock ? 0 : 1;
                $isPromotion = !empty($rawProd['isPromotion']) ? 1 : 0;
                $rawPromoDate = trim((string)($rawProd['promotionEndDate'] ?? ''));
                $promotionEndDate = ($isPromotion && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawPromoDate)) ? $rawPromoDate : null;
                $hidePrice = !empty($rawProd['hidePrice']) ? 1 : 0;
                $material = mb_substr(trim((string)($rawProd['material'] ?? '')), 0, 255);
                $dimensions = mb_substr(trim((string)($rawProd['dimensions'] ?? '')), 0, 100);
                $descriptionEn = trim((string)($rawProd['descriptionEn'] ?? ''));
                $descriptionMm = trim((string)($rawProd['descriptionMm'] ?? ''));
                $sortOrder = (int)($rawProd['sortOrder'] ?? 0);
                $createdAt = !empty($rawProd['createdAt']) ? mb_substr(trim((string)$rawProd['createdAt']), 0, 50) : null;
                $updatedAt = !empty($rawProd['updatedAt']) ? mb_substr(trim((string)$rawProd['updatedAt']), 0, 50) : null;
                $updatedBy = !empty($rawProd['updatedBy']) ? mb_substr(trim((string)$rawProd['updatedBy']), 0, 100) : null;
                $lastAction = !empty($rawProd['lastAction']) ? mb_substr(trim((string)$rawProd['lastAction']), 0, 20) : null;

                $isExisting = isset($existingIds[$id]);
                $upsert->execute([
                    $id, $productCode, $newProductCode, $nameEn, $nameMm, $category, $categoryMm, $price,
                    $image, $hoverVideo, $colorsJson, $rating, $reviewsCount,
                    $stock, $outOfStock, $isPromotion, $promotionEndDate, $hidePrice, $material, $dimensions,
                    $descriptionEn, $descriptionMm, $sortOrder, $createdAt, $updatedAt, $updatedBy, $lastAction
                ]);

                if ($isExisting) {
                    $updated++;
                } else {
                    $existingIds[$id] = true;
                    $inserted++;
                }
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('RESTORE_PRODUCTS_BACKUP error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'Backup ပြန်ထည့်ရာတွင် အမှားဖြစ်ပွားပါသည်: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode([
            'ok'      => true,
            'summary' => [
                'inserted'        => $inserted,
                'updated'         => $updated,
                'skipped'         => $skipped,
                'totalProcessed'  => $inserted + $updated,
                'categoriesAdded' => $categoriesAdded,
                'imagesRestored'  => $imagesRestored,
                'videosRestored'  => $videosRestored,
                'mode'            => $mode,
            ],
            'db'      => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 10. ADD_ANNOUNCEMENT
    if ($action === 'ADD_ANNOUNCEMENT') {
        $a = $body['announcement'] ?? [];
        $id = !empty($a['id']) ? trim($a['id']) : ('ann-' . time());
        $title = trim($a['title'] ?? '');
        $content = trim($a['content'] ?? '');
        $tag = trim($a['tag'] ?? 'Notice');
        $image = !empty($a['image']) ? trim($a['image']) : null;
        $createdAt = gmdate('Y-m-d\TH:i:s\Z');
        $authorName = !empty($a['authorName']) ? trim($a['authorName']) : 'မပုံ့ (Admin)';

        $insAnn = $pdo->prepare("INSERT INTO announcements (id, title, content, tag, image, createdAt, authorName) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insAnn->execute([$id, $title, $content, $tag, $image, $createdAt, $authorName]);

        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 11. DELETE_ANNOUNCEMENT
    if ($action === 'DELETE_ANNOUNCEMENT') {
        $announcementId = trim($body['announcementId'] ?? '');
        $del = $pdo->prepare("DELETE FROM announcements WHERE id = ?");
        $del->execute([$announcementId]);
        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 12. ADD_CATEGORY
    if ($action === 'ADD_CATEGORY') {
        $cat = $body['category'] ?? [];
        $id = trim($cat['id'] ?? '');
        $labelEn = trim($cat['labelEn'] ?? $id);
        $labelMm = trim($cat['labelMm'] ?? $labelEn);

        if (!$id && $labelEn) {
            $id = preg_replace('/[^a-zA-Z0-9_\-]/', '', ucwords($labelEn));
            if (!$id) {
                $id = 'cat-' . substr(md5($labelEn . microtime(true)), 0, 8);
            }
        }

        if ($id && $labelEn) {
            $checkName = $pdo->prepare("SELECT id FROM categories WHERE LOWER(labelEn) = ? LIMIT 1");
            $checkName->execute([strtolower($labelEn)]);
            if (!$checkName->fetch()) {
                // Ensure generated ID is unique if slug collides with a differently named category
                $baseId = substr($id, 0, 42);
                $uniqueId = $baseId;
                $suffix = 2;
                $idCheckStmt = $pdo->prepare("SELECT id FROM categories WHERE LOWER(id) = ? LIMIT 1");
                while (true) {
                    $idCheckStmt->execute([strtolower($uniqueId)]);
                    if (!$idCheckStmt->fetch()) break;
                    $uniqueId = $baseId . '-' . $suffix;
                    $suffix++;
                }

                $maxSort = $pdo->query("SELECT MAX(sortOrder) as m FROM categories")->fetch();
                $sort = ($maxSort ? (int)$maxSort['m'] : 0) + 1;
                $ins = $pdo->prepare("INSERT INTO categories (id, labelEn, labelMm, sortOrder) VALUES (?, ?, ?, ?)");
                $ins->execute([$uniqueId, $labelEn, $labelMm, $sort]);
            }
        }
        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 13. DELETE_CATEGORY
    if ($action === 'DELETE_CATEGORY') {
        $categoryId = trim($body['categoryId'] ?? '');
        if ($categoryId && $categoryId !== 'All') {
            $del = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $del->execute([$categoryId]);
        }
        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 14. UPDATE_USER_ROLE
    if ($action === 'UPDATE_USER_ROLE') {
        $targetUserId = trim($body['userId'] ?? '');
        $role = trim($body['role'] ?? '');
        if ($targetUserId === $sessionUser['id']) {
        http_response_code(400);
            echo json_encode(['error' => 'Cannot change your own admin role'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (in_array($role, ['admin', 'sale_admin', 'customer'], true)) {
            $upd = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            $upd->execute([$role, $targetUserId]);
        }
        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 15. DELETE_USER
    if ($action === 'DELETE_USER') {
        $targetUserId = trim($body['userId'] ?? '');
        if ($targetUserId === $sessionUser['id']) {
        http_response_code(400);
            echo json_encode(['error' => 'Cannot delete your own admin account'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $del = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $del->execute([$targetUserId]);
        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 16. UPDATE_THEME
    if ($action === 'UPDATE_THEME') {
        $theme = trim($body['theme'] ?? '');
        if (in_array($theme, ['luxury-gold', 'rose-paris', 'minimal-noir', 'christmas-snow', 'charles-keith'])) {
            $upd = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES ('theme', ?) ON DUPLICATE KEY UPDATE `value` = ?");
            $upd->execute([$theme, $theme]);
        }
        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 17. UPLOAD_IMAGE (Admin Product, Logo, Banner & Announcements Upload)
    if ($action === 'UPLOAD_IMAGE') {
        $file = $_FILES['image'] ?? ($body['image_data'] ?? null);
        $folder = in_array($body['folder'] ?? '', ['products', 'logos', 'banners', 'slips', 'announcements']) ? $body['folder'] : 'products';
        $prefix = ($folder === 'logos') ? 'logo' : (($folder === 'banners') ? 'banner' : (($folder === 'announcements') ? 'ann' : 'prod'));
        $res = handleSecureImageUpload($file, $folder, $prefix);
        if ($res['ok']) {
            echo json_encode(['ok' => true, 'url' => $res['url']], JSON_UNESCAPED_UNICODE);
        } else {
        http_response_code(400);
            echo json_encode(['ok' => false, 'error' => $res['error']], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    // 17b. UPLOAD_VIDEO (Admin Product Mouse-Over Video Upload)
    if ($action === 'UPLOAD_VIDEO') {
        $file = $_FILES['video'] ?? null;
        $res = handleSecureVideoUpload($file, 'videos', 'prod_vid');
        if ($res['ok']) {
            echo json_encode(['ok' => true, 'url' => $res['url']], JSON_UNESCAPED_UNICODE);
        } else {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => $res['error']], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    // UPDATE_ANNOUNCEMENT_IMAGE
    if ($action === 'UPDATE_ANNOUNCEMENT_IMAGE') {
        $announcementId = trim($body['announcementId'] ?? '');
        $image = trim($body['image'] ?? '');
        if ($announcementId) {
            $upd = $pdo->prepare("UPDATE announcements SET image = ? WHERE id = ?");
            $upd->execute([$image ?: null, $announcementId]);
        }
        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 18. ADD_COUPON
    if ($action === 'ADD_COUPON') {
        $cpn = $body['coupon'] ?? [];
        $code = strtoupper(trim($cpn['code'] ?? ''));
        if (!$code) {
        http_response_code(400);
            echo json_encode(['error' => 'Coupon code is required'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $id = !empty($cpn['id']) ? trim($cpn['id']) : ('cpn-' . time());
        $type = in_array($cpn['discountType'] ?? '', ['percent', 'fixed']) ? $cpn['discountType'] : 'percent';
        $val = max(1, (int)($cpn['discountValue'] ?? 10));
        $min = max(0, (int)($cpn['minOrderAmount'] ?? 0));
        $limit = max(0, (int)($cpn['usageLimit'] ?? 0));
        $expires = !empty($cpn['expiresAt']) ? trim($cpn['expiresAt']) : null;
        $active = isset($cpn['isActive']) ? (int)$cpn['isActive'] : 1;
        $now = gmdate('Y-m-d\TH:i:s\Z');

        $ins = $pdo->prepare("INSERT INTO coupons (id, code, discountType, discountValue, minOrderAmount, usageLimit, usedCount, expiresAt, isActive, createdAt) VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?) ON DUPLICATE KEY UPDATE discountType=?, discountValue=?, minOrderAmount=?, usageLimit=?, expiresAt=?, isActive=?");
        $ins->execute([$id, $code, $type, $val, $min, $limit, $expires, $active, $now, $type, $val, $min, $limit, $expires, $active]);

        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 19. DELETE_COUPON
    if ($action === 'DELETE_COUPON') {
        $cpnId = trim($body['couponId'] ?? '');
        $del = $pdo->prepare("DELETE FROM coupons WHERE id = ?");
        $del->execute([$cpnId]);
        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 20. UPDATE_SETTINGS (Admin General, Contact & Telegram Settings)
    if ($action === 'UPDATE_SETTINGS') {
        $incomingSettings = $body['settings'] ?? [];
        if (is_array($incomingSettings)) {
            $allowedKeys = [
                'shop_name', 'shop_name_mm', 'phone_1', 'phone_2', 'kpay_account',
                'telegram_bot_token', 'telegram_chat_id', 'telegram_enabled',
                'telegram_ai_enabled', 'telegram_group_cmds_enabled', 'telegram_webhook_secret',
                'make_ai_enabled', 'make_webhook_secret',
                'manychat_ai_enabled', 'manychat_webhook_secret',
                'facebook_messenger_enabled', 'facebook_page_access_token', 'facebook_verify_token', 'facebook_app_id', 'facebook_login_config_id', 'facebook_app_secret',
                'app_version', 'app_min_version', 'app_download_url',
                'shop_logo', 'title_bar', 'shop_subtitle', 'announcement',
                'tiktok_enabled', 'tiktok_videos', 'contact_phones', 'social_links', 'product_badges',
                'social_box_enabled', 'social_box_title', 'social_box_subtitle', 'social_box_vibers', 'social_box_links',
                'community_enabled', 'community_allow_create_group', 'community_blocked_words',
                'seo_title', 'seo_description', 'seo_keywords', 'seo_og_image',
                'google_site_verification', 'facebook_domain_verification'
            ];
            $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = ?");
            foreach ($incomingSettings as $k => $v) {
                if (in_array($k, $allowedKeys)) {
                    $valStr = (string)$v;
                    if ($k === 'facebook_app_id' || $k === 'facebook_login_config_id') {
                        $valStr = trim($valStr);
                        // Ignore accidental browser-autofilled emails/non-numeric strings
                        if ($valStr !== '' && !preg_match('/^\d+$/', $valStr)) {
                            continue;
                        }
                    }
                    $stmt->execute([$k, $valStr, $valStr]);
                }
            }
        }
        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 21. UPDATE_CHATBOT_CONFIG (Admin Update AI Chatbot Settings)
    if ($action === 'UPDATE_CHATBOT_CONFIG') {
        $cfg = $body['chatbotConfig'] ?? [];
        $provider = in_array($cfg['provider'] ?? '', ['mock', 'gemini', 'openai', 'groq', 'bedrock', 'custom']) ? $cfg['provider'] : 'mock';
        $apiUrl = ($provider === 'custom') ? trim($cfg['apiUrl'] ?? '') : '';
        if ($provider === 'custom' && $apiUrl !== '' && !isSafeExternalUrl($apiUrl)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Invalid or disallowed Custom API URL.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $region = trim($cfg['region'] ?? 'us-east-1');
        $apiKey = trim($cfg['apiKey'] ?? '');
        $model = trim($cfg['model'] ?? '');
        if (!$model && $provider === 'gemini') {
            $model = 'gemini-flash-lite-latest';
        } elseif (!$model) {
            $model = 'gemini-flash-lite-latest';
        }
        $systemPrompt = trim($cfg['systemPrompt'] ?? '');
        $botName = trim($cfg['botName'] ?? 'ပုံ့ပုံ့ AI အကူအညီ');
        $welcomeMm = trim($cfg['welcomeMessageMm'] ?? 'မင်္ဂလာပါရှင် 👋 ပုံ့ပုံ့ အိတ်ဆိုင် (မန္တလေး) မှ ကြိုဆိုပါတယ်။');
        $welcomeEn = trim($cfg['welcomeMessageEn'] ?? 'Hello! Welcome to Pont Pont Handbag Shop Mandalay.');
        $enabled = !empty($cfg['enabled']) ? 1 : 0;
        $updatedAt = gmdate('Y-m-d\TH:i:s\Z');

        // Check if table exists, create if not
        $pdo->exec("CREATE TABLE IF NOT EXISTS `chatbot_config` (
          `id` INT NOT NULL PRIMARY KEY DEFAULT 1,
          `provider` VARCHAR(50) NOT NULL DEFAULT 'mock',
          `apiUrl` TEXT DEFAULT NULL,
          `region` VARCHAR(50) DEFAULT 'us-east-1',
          `apiKey` TEXT DEFAULT NULL,
          `model` VARCHAR(100) NOT NULL DEFAULT 'gemini-flash-lite-latest',
          `systemPrompt` TEXT NOT NULL,
          `botName` VARCHAR(100) NOT NULL DEFAULT 'ပုံ့ပုံ့ AI အကူအညီ',
          `welcomeMessageMm` TEXT NOT NULL,
          `welcomeMessageEn` TEXT NOT NULL,
          `enabled` TINYINT(1) NOT NULL DEFAULT 1,
          `updatedAt` VARCHAR(50) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $colRegion = $pdo->query("SHOW COLUMNS FROM `chatbot_config` LIKE 'region'");
        if (!$colRegion->fetch()) {
            $pdo->exec("ALTER TABLE `chatbot_config` ADD COLUMN `region` VARCHAR(50) DEFAULT 'us-east-1' AFTER `apiUrl`");
        }

        // If existing apiKey was not provided (empty string submitted), keep old apiKey
        if (empty($apiKey)) {
            $oldStmt = $pdo->query("SELECT apiKey FROM chatbot_config WHERE id = 1 LIMIT 1");
            $oldRow = $oldStmt->fetch();
            if ($oldRow && !empty($oldRow['apiKey'])) {
                $apiKey = $oldRow['apiKey'];
            }
        }

        $upsert = $pdo->prepare("INSERT INTO chatbot_config (id, provider, apiUrl, region, apiKey, model, systemPrompt, botName, welcomeMessageMm, welcomeMessageEn, enabled, updatedAt) VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE provider=VALUES(provider), apiUrl=VALUES(apiUrl), region=VALUES(region), apiKey=VALUES(apiKey), model=VALUES(model), systemPrompt=VALUES(systemPrompt), botName=VALUES(botName), welcomeMessageMm=VALUES(welcomeMessageMm), welcomeMessageEn=VALUES(welcomeMessageEn), enabled=VALUES(enabled), updatedAt=VALUES(updatedAt)");
        $upsert->execute([
            $provider,
            $apiUrl,
            $region,
            $apiKey,
            $model,
            $systemPrompt,
            $botName,
            $welcomeMm,
            $welcomeEn,
            $enabled,
            $updatedAt
        ]);

        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 22. SAVE_PAYMENT_METHOD (Admin Create or Update Payment Method)
    if ($action === 'SAVE_PAYMENT_METHOD') {
        $pm = $body['paymentMethod'] ?? [];
        $id = !empty($pm['id']) ? trim($pm['id']) : ('pm-' . time());
        $code = trim($pm['code'] ?? 'KPay');
        $name = trim($pm['name'] ?? $code);
        $nameMm = trim($pm['nameMm'] ?? $name);
        $type = trim($pm['type'] ?? 'transfer');
        $accountName = trim($pm['accountName'] ?? '');
        $accountNumber = trim($pm['accountNumber'] ?? '');
        $instructions = trim($pm['instructions'] ?? '');
        $qrCodeUrl = !empty($pm['qrCodeUrl']) ? trim($pm['qrCodeUrl']) : null;
        $requiresSlip = isset($pm['requiresSlip']) ? ($pm['requiresSlip'] ? 1 : 0) : 1;
        $isActive = isset($pm['isActive']) ? ($pm['isActive'] ? 1 : 0) : 1;
        $sortOrder = isset($pm['sortOrder']) ? (int)$pm['sortOrder'] : 0;
        $createdAt = !empty($pm['createdAt']) ? $pm['createdAt'] : gmdate('Y-m-d\TH:i:s\Z');

        $stmt = $pdo->prepare("INSERT INTO payment_methods (id, code, name, nameMm, type, accountName, accountNumber, instructions, qrCodeUrl, requiresSlip, isActive, sortOrder, createdAt)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            code=VALUES(code), name=VALUES(name), nameMm=VALUES(nameMm), type=VALUES(type),
            accountName=VALUES(accountName), accountNumber=VALUES(accountNumber),
            instructions=VALUES(instructions), qrCodeUrl=VALUES(qrCodeUrl),
            requiresSlip=VALUES(requiresSlip), isActive=VALUES(isActive), sortOrder=VALUES(sortOrder)");
        $stmt->execute([
            $id, $code, $name, $nameMm, $type, $accountName, $accountNumber,
            $instructions, $qrCodeUrl, $requiresSlip, $isActive, $sortOrder, $createdAt
        ]);

        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 23. DELETE_PAYMENT_METHOD
    if ($action === 'DELETE_PAYMENT_METHOD') {
        $id = trim($body['paymentMethodId'] ?? '');
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM payment_methods WHERE id = ?");
            $stmt->execute([$id]);
        }
        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 24. TOGGLE_PAYMENT_METHOD
    if ($action === 'TOGGLE_PAYMENT_METHOD') {
        $id = trim($body['paymentMethodId'] ?? '');
        if ($id) {
            $stmt = $pdo->prepare("UPDATE payment_methods SET isActive = NOT isActive WHERE id = ?");
            $stmt->execute([$id]);
        }
        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 25. TEST_TELEGRAM (Send test message to verify Telegram Bot)
    if ($action === 'TEST_TELEGRAM') {
        $testOrder = [
            'id' => 'TEST-' . rand(100, 999),
            'customerName' => 'စမ်းသပ်အသုံးပြုသူ (Test User)',
            'phone' => '09-963000502',
            'city' => 'Mandalay (မန္တလေး)',
            'address' => '၇၃ လမ်း၊ မန္တလေးမြို့',
            'note' => 'Telegram Bot ချိတ်ဆက်မှု စမ်းသပ်ခြင်း ဖြစ်ပါသည်',
            'paymentMethod' => 'KPay',
            'transactionRef' => 'TEST123456',
            'couponCode' => 'PONTPONT10',
            'items' => [
                ['nameMm' => 'ပုံ့ပုံ့ စိန်ကွက်ဖော် ရွှေကြိုးချိတ် ဘေးလွယ်အိတ်', 'selectedColor' => 'Onyx Black', 'quantity' => 1, 'price' => 29500]
            ],
            'total' => 29500
        ];
        sendTelegramOrderAlert($pdo, $testOrder);
        echo json_encode(['ok' => true, 'message' => 'Telegram စမ်းသပ်အကြောင်းကြားချက် ပေးပို့ပြီးပါပြီ']);
        exit;
    }

    // 25b. SETUP_TELEGRAM_WEBHOOK (Verify Bot Token & Register Telegram AI Webhook)
    if ($action === 'SETUP_TELEGRAM_WEBHOOK') {
        $botToken = trim((string)($body['botToken'] ?? ''));
        if ($botToken === '') {
            $st = $pdo->prepare("SELECT `value` FROM settings WHERE `key` = 'telegram_bot_token' LIMIT 1");
            $st->execute();
            $r = $st->fetch();
            $botToken = $r ? trim((string)$r['value']) : '';
        }

        if ($botToken === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'ကျေးဇူးပြု၍ Telegram Bot Token ထည့်သွင်းပါ'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $webhookUrl = trim((string)($body['webhookUrl'] ?? ''));
        if ($webhookUrl === '') {
            $base = getShopBaseUrl($pdo);
            if (stripos($base, 'http://') === 0) {
                $base = 'https://' . substr($base, 7);
            }
            $webhookUrl = rtrim($base, '/') . '/api/webhook_telegram.php';
        }
        if (stripos($webhookUrl, 'https://') !== 0 || !isSafeExternalUrl($webhookUrl)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Telegram Webhook URL သည် တရားဝင် HTTPS URL ဖြစ်ရန် လိုအပ်ပါသည်'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $secret = trim((string)($body['secret'] ?? ''));
        if ($secret === '') {
            $st = $pdo->prepare("SELECT `value` FROM settings WHERE `key` = 'telegram_webhook_secret' LIMIT 1");
            $st->execute();
            $r = $st->fetch();
            $secret = $r ? trim((string)$r['value']) : '';
        }
        if ($secret === '') {
            $secret = bin2hex(random_bytes(16));
        }

        // Persist token, secret, and optional AI enable flag before Telegram verifies webhook
        $upsertStmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = ?");
        $upsertStmt->execute(['telegram_bot_token', $botToken, $botToken]);
        $upsertStmt->execute(['telegram_webhook_secret', $secret, $secret]);
        if (!empty($body['enableAi'])) {
            $upsertStmt->execute(['telegram_ai_enabled', '1', '1']);
        }

        $setupRes = setupTelegramBotWebhook($botToken, $webhookUrl, $secret);
        $setupRes['secret'] = $secret;
        $setupRes['db'] = buildScopedResponse($pdo, $sessionUser);
        echo json_encode($setupRes, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 25c. CHECK_TELEGRAM_WEBHOOK (Inspect Bot & Webhook Status)
    if ($action === 'CHECK_TELEGRAM_WEBHOOK') {
        $botToken = trim((string)($body['botToken'] ?? ''));
        if ($botToken === '') {
            $st = $pdo->prepare("SELECT `value` FROM settings WHERE `key` = 'telegram_bot_token' LIMIT 1");
            $st->execute();
            $r = $st->fetch();
            $botToken = $r ? trim((string)$r['value']) : '';
        }

        if ($botToken === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'ကျေးဇူးပြု၍ Telegram Bot Token ထည့်သွင်းပါ'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $statusRes = getTelegramBotWebhookStatus($botToken);
        echo json_encode($statusRes, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 25d. TELEGRAM_GROUP_ADMIN_CMD (Execute ban/unban/mute/unmute/kick on a Telegram Group from Admin Settings)
    if ($action === 'TELEGRAM_GROUP_ADMIN_CMD') {
        $botToken = trim((string)($body['botToken'] ?? ''));
        if ($botToken === '') {
            $st = $pdo->prepare("SELECT `value` FROM settings WHERE `key` = 'telegram_bot_token' LIMIT 1");
            $st->execute();
            $r = $st->fetch();
            $botToken = $r ? trim((string)$r['value']) : '';
        }
        $chatId = trim((string)($body['chatId'] ?? ''));
        $cmd = trim((string)($body['cmd'] ?? ''));
        $targetUserId = trim((string)($body['targetUserId'] ?? ''));
        $hours = (int)($body['hours'] ?? 24);

        $res = executeTelegramGroupModeration($botToken, $chatId, $cmd, $targetUserId, $hours);
        if (empty($res['ok'])) {
            http_response_code(400);
        }
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 26. TEST_FACEBOOK_CONNECTION (Verify Meta Facebook Page Token & Status)
    if ($action === 'TEST_FACEBOOK_CONNECTION') {
        $token = trim($body['token'] ?? '');
        if (!$token) {
            $st = $pdo->prepare("SELECT `value` FROM settings WHERE `key` = 'facebook_page_access_token' LIMIT 1");
            $st->execute();
            $r = $st->fetch();
            $token = $r ? trim($r['value']) : '';
        }

        if (!$token) {
        http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'ကျေးဇူးပြု၍ Facebook Page Access Token ထည့်သွင်းပါ'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $verifyRes = verifyFacebookPageAccessToken($token);
        echo json_encode($verifyRes, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 27. TEST_CHATBOT_CONNECTION (Verify AI Provider API Key & Model)
    if ($action === 'TEST_CHATBOT_CONNECTION') {
        $override = is_array($body['chatbotConfig'] ?? null) ? $body['chatbotConfig'] : [];
        if (($override['provider'] ?? '') !== 'custom') {
            $override['apiUrl'] = '';
        }
        $res = processAiChatbotQuery($pdo, 'Reply with only the word OK.', [], $override);
        if (!empty($res['ok']) && empty($res['fallback'])) {
            echo json_encode([
                'ok'       => true,
                'provider' => $res['provider'] ?? 'gemini',
                'model'    => $res['model'] ?? '',
                'reply'    => $res['reply'] ?? 'OK'
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode([
                'ok'    => false,
                'error' => $res['aiError'] ?? 'AI API ချိတ်ဆက်မှု မအောင်မြင်ပါ (API Key နှင့် Provider ကို စစ်ဆေးပါ)'
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
    // 28. GET_CHAT_LOGS (Admin & Sale Admin view AI chat history - 10 days retention)
    if ($action === 'GET_CHAT_LOGS') {
        $logs = [];
        try {
            pruneAiChatLogs($pdo);
            $cutoff = gmdate('Y-m-d\TH:i:s\Z', time() - (10 * 86400));
            $stmt = $pdo->prepare("SELECT id, sessionId, channel, userId, userName, userEmail, userMessage, botReply, provider, model, createdAt FROM ai_chat_logs WHERE createdAt >= ? ORDER BY id DESC LIMIT 1000");
            $stmt->execute([$cutoff]);
            $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {}

        echo json_encode([
            'ok'   => true,
            'logs' => $logs
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 29. DELETE_CHAT_SESSION (Main Admin only)
    if ($action === 'DELETE_CHAT_SESSION') {
        $sid = trim((string)($body['sessionId'] ?? ''));
        if ($sid !== '') {
            $del = $pdo->prepare("DELETE FROM ai_chat_logs WHERE sessionId = ?");
            $del->execute([$sid]);
        }
        echo json_encode([
            'ok' => true,
            'db' => buildScopedResponse($pdo, $sessionUser)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 30. GENERATE_MARKETING_PLAN (Admin & Sale Admin - uses Chat's Gemini API Key)
    if ($action === 'GENERATE_MARKETING_PLAN') {
        $toolType = trim((string)($body['toolType'] ?? 'full_plan'));
        $params = is_array($body['params'] ?? null) ? $body['params'] : [];
        $title = trim((string)($body['title'] ?? ''));
        if ($title === '') {
            $toolLabels = [
                'full_plan'        => 'Digital Marketing Plan',
                'content_calendar' => 'Content Calendar',
                'ad_copy'          => 'Ad Copy & Captions',
                'promo_strategy'   => 'Promo & Sales Strategy'
            ];
            $goalPart = trim((string)($params['goal'] ?? ''));
            $title = ($toolLabels[$toolType] ?? 'Marketing Plan') . ($goalPart !== '' ? " — {$goalPart}" : '');
        }
        $title = mb_substr($title, 0, 240);

        $res = generateDigitalMarketingPlanWithGemini($pdo, $toolType, $params);
        if (!empty($res['ok'])) {
            $planRow = null;
            try {
                $summaryParts = array_filter([
                    !empty($params['platforms']) ? 'Platforms: ' . $params['platforms'] : '',
                    !empty($params['duration']) ? 'Duration: ' . $params['duration'] : '',
                    !empty($params['audience']) ? 'Audience: ' . $params['audience'] : '',
                ]);
                $promptSummary = mb_substr(implode(' | ', $summaryParts), 0, 500);
                $createdBy = trim((string)($sessionUser['name'] ?? $sessionUser['email'] ?? 'Admin'));
                $createdAt = gmdate('Y-m-d\TH:i:s\Z');

                $ins = $pdo->prepare("INSERT INTO marketing_plans (toolType, title, promptSummary, content, model, createdBy, createdAt) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $ins->execute([
                    $toolType,
                    $title,
                    $promptSummary,
                    $res['content'],
                    $res['model'] ?? 'gemini',
                    $createdBy,
                    $createdAt
                ]);
                $newId = (int)$pdo->lastInsertId();
                $planRow = [
                    'id'            => $newId,
                    'toolType'      => $toolType,
                    'title'         => $title,
                    'promptSummary' => $promptSummary,
                    'content'       => $res['content'],
                    'model'         => $res['model'] ?? 'gemini',
                    'createdBy'     => $createdBy,
                    'createdAt'     => $createdAt
                ];
            } catch (\Throwable $e) {}

            echo json_encode([
                'ok'      => true,
                'content' => $res['content'],
                'model'   => $res['model'] ?? 'gemini',
                'plan'    => $planRow
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode([
                'ok'    => false,
                'error' => $res['error'] ?? 'Marketing Plan ဖန်တီး၍ မရရှိပါ'
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    // 31. GET_MARKETING_PLANS (List saved marketing plans & Gemini key status without exposing key)
    if ($action === 'GET_MARKETING_PLANS') {
        $plans = [];
        $hasGeminiKey = false;
        $configuredModel = 'gemini-flash-lite-latest';
        $configuredProvider = 'mock';
        try {
            $cfgRow = $pdo->query("SELECT provider, apiKey, model FROM chatbot_config WHERE id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if ($cfgRow) {
                $hasGeminiKey = trim((string)($cfgRow['apiKey'] ?? '')) !== '';
                $configuredModel = trim((string)($cfgRow['model'] ?? 'gemini-flash-lite-latest'));
                $configuredProvider = trim((string)($cfgRow['provider'] ?? 'mock'));
            }
        } catch (\Throwable $e) {}

        try {
            $stmt = $pdo->query("SELECT id, toolType, title, promptSummary, content, model, createdBy, createdAt FROM marketing_plans ORDER BY id DESC LIMIT 50");
            $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {}

        $media = [];
        try {
            $mStmt = $pdo->query("SELECT id, mediaType, title, prompt, filePath, mimeType, aspectRatio, model, createdBy, createdAt FROM marketing_media ORDER BY id DESC LIMIT 40");
            $media = $mStmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {}

        echo json_encode([
            'ok'                 => true,
            'hasGeminiKey'       => $hasGeminiKey,
            'configuredModel'    => $configuredModel,
            'configuredProvider' => $configuredProvider,
            'plans'              => $plans,
            'media'              => $media
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 32. DELETE_MARKETING_PLAN
    if ($action === 'DELETE_MARKETING_PLAN') {
        $planId = (int)($body['planId'] ?? 0);
        if ($planId > 0) {
            try {
                $del = $pdo->prepare("DELETE FROM marketing_plans WHERE id = ?");
                $del->execute([$planId]);
            } catch (\Throwable $e) {}
        }
        echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 33. GENERATE_MARKETING_IMAGE (Gemini Image Generation using Chat Gemini API Key)
    if ($action === 'GENERATE_MARKETING_IMAGE') {
        $params = is_array($body['params'] ?? null) ? $body['params'] : [];
        $title = trim((string)($body['title'] ?? ''));
        if ($title === '') {
            $title = 'AI Marketing Image — ' . trim((string)($params['style'] ?? 'Promo'));
        }
        $title = mb_substr($title, 0, 240);

        $res = generateMarketingImageWithGemini($pdo, $params);
        if (!empty($res['ok'])) {
            $mediaRow = null;
            try {
                $createdBy = trim((string)($sessionUser['name'] ?? $sessionUser['email'] ?? 'Admin'));
                $createdAt = gmdate('Y-m-d\TH:i:s\Z');
                $ins = $pdo->prepare("INSERT INTO marketing_media (mediaType, title, prompt, filePath, mimeType, aspectRatio, model, createdBy, createdAt) VALUES ('image', ?, ?, ?, ?, ?, ?, ?, ?)");
                $ins->execute([
                    $title,
                    $res['prompt'] ?? ($params['prompt'] ?? ''),
                    $res['filePath'],
                    $res['mimeType'] ?? 'image/png',
                    $res['aspectRatio'] ?? '1:1',
                    $res['model'] ?? 'gemini',
                    $createdBy,
                    $createdAt
                ]);
                $mediaRow = [
                    'id'          => (int)$pdo->lastInsertId(),
                    'mediaType'   => 'image',
                    'title'       => $title,
                    'prompt'      => $res['prompt'] ?? '',
                    'filePath'    => $res['filePath'],
                    'mimeType'    => $res['mimeType'] ?? 'image/png',
                    'aspectRatio' => $res['aspectRatio'] ?? '1:1',
                    'model'       => $res['model'] ?? 'gemini',
                    'createdBy'   => $createdBy,
                    'createdAt'   => $createdAt
                ];
            } catch (\Throwable $e) {}

            echo json_encode([
                'ok'    => true,
                'media' => $mediaRow ?: [
                    'mediaType' => 'image',
                    'title'     => $title,
                    'filePath'  => $res['filePath'],
                    'model'     => $res['model'] ?? 'gemini'
                ]
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode([
                'ok'    => false,
                'error' => $res['error'] ?? 'AI ပုံဖန်တီး၍ မရရှိပါ'
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    // 34. START_MARKETING_VIDEO (Start Veo Video Generation using Chat Gemini API Key)
    if ($action === 'START_MARKETING_VIDEO') {
        $params = is_array($body['params'] ?? null) ? $body['params'] : [];
        $res = startMarketingVideoWithVeo($pdo, $params);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 35. POLL_MARKETING_VIDEO (Poll Veo operation & save MP4 when ready)
    if ($action === 'POLL_MARKETING_VIDEO') {
        $operationName = trim((string)($body['operationName'] ?? ''));
        $title = trim((string)($body['title'] ?? 'AI Marketing Video'));
        $prompt = trim((string)($body['prompt'] ?? ''));
        $aspectRatio = trim((string)($body['aspectRatio'] ?? '9:16'));
        $model = trim((string)($body['model'] ?? 'veo'));

        $res = pollMarketingVideoWithVeo($pdo, $operationName);
        if (!empty($res['ok']) && !empty($res['done']) && !empty($res['filePath'])) {
            $mediaRow = null;
            try {
                $createdBy = trim((string)($sessionUser['name'] ?? $sessionUser['email'] ?? 'Admin'));
                $createdAt = gmdate('Y-m-d\TH:i:s\Z');
                $ins = $pdo->prepare("INSERT INTO marketing_media (mediaType, title, prompt, filePath, mimeType, aspectRatio, model, createdBy, createdAt) VALUES ('video', ?, ?, ?, ?, ?, ?, ?, ?)");
                $ins->execute([
                    mb_substr($title, 0, 240),
                    $prompt,
                    $res['filePath'],
                    'video/mp4',
                    $aspectRatio,
                    $model,
                    $createdBy,
                    $createdAt
                ]);
                $mediaRow = [
                    'id'          => (int)$pdo->lastInsertId(),
                    'mediaType'   => 'video',
                    'title'       => mb_substr($title, 0, 240),
                    'prompt'      => $prompt,
                    'filePath'    => $res['filePath'],
                    'mimeType'    => 'video/mp4',
                    'aspectRatio' => $aspectRatio,
                    'model'       => $model,
                    'createdBy'   => $createdBy,
                    'createdAt'   => $createdAt
                ];
            } catch (\Throwable $e) {}

            echo json_encode([
                'ok'    => true,
                'done'  => true,
                'media' => $mediaRow ?: [
                    'mediaType' => 'video',
                    'title'     => $title,
                    'filePath'  => $res['filePath'],
                    'model'     => $model
                ]
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    // 36. DELETE_MARKETING_MEDIA
    if ($action === 'DELETE_MARKETING_MEDIA') {
        $mediaId = (int)($body['mediaId'] ?? 0);
        if ($mediaId > 0) {
            try {
                $stmt = $pdo->prepare("SELECT filePath FROM marketing_media WHERE id = ? LIMIT 1");
                $stmt->execute([$mediaId]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row && !empty($row['filePath'])) {
                    $rel = ltrim((string)$row['filePath'], '/');
                    if (strpos($rel, 'assets/uploads/marketing/') === 0) {
                        $abs = dirname(__DIR__) . '/' . $rel;
                        if (is_file($abs)) {
                            @unlink($abs);
                        }
                    }
                }
                $del = $pdo->prepare("DELETE FROM marketing_media WHERE id = ?");
                $del->execute([$mediaId]);
            } catch (\Throwable $e) {}
        }
        echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'Unknown action: ' . $action], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
