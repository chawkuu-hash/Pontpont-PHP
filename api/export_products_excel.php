<?php
/**
 * Pont Pont Handbag Shop - Export Products Backup as Excel (.xlsx) with Embedded Bag Images
 */

error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
ini_set('display_errors', 0);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/ai_helper.php';
require_once __DIR__ . '/../config/xlsx_helper.php';

$SESSION_COOKIE_NAME = 'pontpont_session';

function verifyExcelSessionToken($token) {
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
    if (hash_equals($expectedSig, $sig)) {
        return $userId;
    }
    return null;
}

function getAuthenticatedAdminForExcel($pdo) {
    global $SESSION_COOKIE_NAME;
    $token = null;
    if (!empty($_COOKIE[$SESSION_COOKIE_NAME])) {
        $token = $_COOKIE[$SESSION_COOKIE_NAME];
    } elseif (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        if (preg_match('/Bearer\s+(\S+)/i', trim($_SERVER['HTTP_AUTHORIZATION']), $m)) {
            $token = $m[1];
        }
    } elseif (!empty($_SERVER['HTTP_COOKIE'])) {
        if (preg_match('/' . preg_quote($SESSION_COOKIE_NAME) . '=([^;]+)/', $_SERVER['HTTP_COOKIE'], $m)) {
            $token = urldecode($m[1]);
        }
    }
    $userId = verifyExcelSessionToken($token);
    if (!$userId) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$userId]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
    exit;
}

try {
    $pdo = getDb();
    $sessionUser = getAuthenticatedAdminForExcel($pdo);

    if (!$sessionUser || !in_array($sessionUser['role'] ?? '', ['admin', 'sale_admin'], true)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Forbidden: Admin privileges required.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    @set_time_limit(120);

    $prodStmt = $pdo->query("SELECT * FROM products ORDER BY sortOrder ASC, id ASC");
    $rawProducts = $prodStmt->fetchAll(PDO::FETCH_ASSOC);
    $backupProducts = [];

    foreach ($rawProducts as $p) {
        $colors = json_decode((string)($p['colorsJson'] ?? '[]'), true);
        if (!is_array($colors)) $colors = [];
        $isOutOfStock = isset($p['outOfStock']) ? ((int)$p['outOfStock'] === 1) : ((int)($p['stock'] ?? 1) <= 0);
        $backupProducts[] = [
            'id'               => (string)$p['id'],
            'productCode'      => !empty($p['productCode']) ? (string)$p['productCode'] : '',
            'nameEn'           => (string)($p['nameEn'] ?? ''),
            'nameMm'           => (string)($p['nameMm'] ?? ''),
            'category'         => (string)($p['category'] ?? ''),
            'categoryMm'       => (string)($p['categoryMm'] ?? ''),
            'price'            => (int)($p['price'] ?? 0),
            'originalPrice'    => $p['originalPrice'] !== null ? (int)$p['originalPrice'] : null,
            'wholesalePrice'   => $p['wholesalePrice'] !== null ? (int)$p['wholesalePrice'] : null,
            'image'            => (string)($p['image'] ?? ''),
            'hoverVideo'       => !empty($p['hoverVideo']) ? (string)$p['hoverVideo'] : '',
            'colors'           => $colors,
            'badge'            => !empty($p['badge']) ? (string)$p['badge'] : '',
            'rating'           => (float)($p['rating'] ?? 5.0),
            'reviewsCount'     => (int)($p['reviewsCount'] ?? 1),
            'outOfStock'       => $isOutOfStock,
            'isPromotion'      => !empty($p['isPromotion']),
            'promotionEndDate' => !empty($p['promotionEndDate']) ? (string)$p['promotionEndDate'] : '',
            'material'         => (string)($p['material'] ?? ''),
            'dimensions'       => (string)($p['dimensions'] ?? ''),
            'descriptionEn'    => (string)($p['descriptionEn'] ?? ''),
            'descriptionMm'    => (string)($p['descriptionMm'] ?? ''),
        ];
    }

    if (empty($backupProducts)) {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Excel Export ထုတ်ရန် ကုန်ပစ္စည်း မရှိသေးပါ။'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $catStmt = $pdo->query("SELECT id, labelEn, labelMm, sortOrder FROM categories ORDER BY sortOrder ASC");
    $backupCategories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

    $mmNow = time() + 23400; // UTC+6:30 Myanmar Time
    $meta = [
        'exportedAtLocal' => gmdate('Y-m-d H:i:s', $mmNow) . ' +06:30',
        'exportedBy'      => (string)($sessionUser['email'] ?? 'admin'),
    ];

    $shopBaseUrl = function_exists('getShopBaseUrl') ? getShopBaseUrl($pdo) : 'https://pontpontbagshop.com';
    $xlsx = buildProductsExcelBackupXlsx($backupProducts, $backupCategories, $meta, __DIR__ . '/..', $shopBaseUrl);
    $filePath = $xlsx['filePath'];
    $stats = $xlsx['stats'];
    $stamp = gmdate('Y-m-d', $mmNow);
    $filename = "pontpont_products_backup_{$stamp}.xlsx";
    $fileSize = (int)filesize($filePath);

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . $fileSize);
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');
    header('X-Backup-Products-Count: ' . (int)$stats['products']);
    header('X-Backup-Colors-Count: ' . (int)$stats['colorVariants']);
    header('X-Backup-Images-Count: ' . (int)$stats['uniqueImages']);
    header('X-Backup-Videos-Count: ' . (int)($stats['uniqueVideos'] ?? 0));

    readfile($filePath);
    @unlink($filePath);
    exit;
} catch (\Throwable $e) {
    error_log('EXPORT_PRODUCTS_EXCEL error: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Excel Backup ထုတ်ရာတွင် အမှားဖြစ်ပွားပါသည်: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
}
