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
            'productCode'      => !empty($p['productCode']) ? (string)$p['productCode'] : null,
            'nameEn'           => (string)($p['nameEn'] ?? ''),
            'nameMm'           => (string)($p['nameMm'] ?? ''),
            'category'         => (string)($p['category'] ?? ''),
            'categoryMm'       => (string)($p['categoryMm'] ?? ''),
            'price'            => (int)($p['price'] ?? 0),
            'originalPrice'    => $p['originalPrice'] !== null ? (int)$p['originalPrice'] : null,
            'wholesalePrice'   => $p['wholesalePrice'] !== null ? (int)$p['wholesalePrice'] : null,
            'image'            => (string)($p['image'] ?? ''),
            'hoverVideo'       => !empty($p['hoverVideo']) ? (string)$p['hoverVideo'] : null,
            'colors'           => $colors,
            'badge'            => !empty($p['badge']) ? (string)$p['badge'] : null,
            'rating'           => (float)($p['rating'] ?? 5.0),
            'reviewsCount'     => (int)($p['reviewsCount'] ?? 1),
            'stock'            => $isOutOfStock ? 0 : 1,
            'outOfStock'       => $isOutOfStock,
            'isPromotion'      => !empty($p['isPromotion']),
            'promotionEndDate' => !empty($p['promotionEndDate']) ? (string)$p['promotionEndDate'] : null,
            'material'         => (string)($p['material'] ?? ''),
            'dimensions'       => (string)($p['dimensions'] ?? ''),
            'descriptionEn'    => (string)($p['descriptionEn'] ?? ''),
            'descriptionMm'    => (string)($p['descriptionMm'] ?? ''),
            'sortOrder'        => (int)($p['sortOrder'] ?? 0),
        ];
    }

    if (empty($backupProducts)) {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Backup ထုတ်ရန် ကုန်ပစ္စည်း မရှိသေးပါ။'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $catStmt = $pdo->query("SELECT id, labelEn, labelMm, sortOrder FROM categories ORDER BY sortOrder ASC");
    $backupCategories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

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
    $stamp = gmdate('Y-m-d', $mmNow);
    $meta = [
        'exportedAtLocal' => gmdate('Y-m-d H:i:s', $mmNow) . ' +06:30',
        'exportedBy'      => (string)($sessionUser['email'] ?? 'admin'),
    ];

    $mode = strtolower(trim((string)($_GET['mode'] ?? ($_POST['mode'] ?? 'xlsx'))));
    $shopBaseUrl = function_exists('getShopBaseUrl') ? getShopBaseUrl($pdo) : 'https://pontpontbagshop.com';

    if ($mode === 'zip') {
        $xlsx = buildProductsExcelBackupXlsx($backupProducts, $backupCategories, $meta, __DIR__ . '/..', $shopBaseUrl, [
            'localMediaLinks' => true
        ]);
        $xlsxPath = $xlsx['filePath'];
        $stats = $xlsx['stats'];
        $xlsxEntryName = "pontpont_products_backup_{$stamp}.xlsx";

        $jsonBackupPayload = [
            'backupType'      => 'pontpont_products_backup',
            'schemaVersion'   => 2,
            'exportedAt'      => gmdate('Y-m-d\TH:i:s\Z'),
            'exportedAtLocal' => $meta['exportedAtLocal'],
            'exportedBy'      => $meta['exportedBy'],
            'productCount'    => count($backupProducts),
            'categoryCount'   => count($backupCategories),
            'categories'      => $backupCategories,
            'productBadges'   => $productBadges,
            'products'        => $backupProducts,
        ];

        $readmeText = "Pont Pont Handbag Shop - Full Products Backup Package\r\n"
            . "Exported At: {$meta['exportedAtLocal']}\r\n"
            . "Products: {$stats['products']} | Color Variants: {$stats['colorVariants']} | Images: {$stats['rawImagesCount']} | Videos: {$stats['uniqueVideos']}\r\n\r\n"
            . "Contents:\r\n"
            . "1. {$xlsxEntryName} - Excel file with embedded bag photos & offline video links (extract ZIP first so Excel opens videos/ files locally)\r\n"
            . "2. videos/ - All full product mouse-over video files (.mp4 / .webm / .mov)\r\n"
            . "3. images/ - All original product & color variant image files\r\n"
            . "4. products_backup.json - Full database JSON backup\r\n\r\n"
            . "Restore: Upload this entire .zip file in Admin Dashboard > Products > Restore (.zip / .json) to restore all products, categories, images, and videos.\r\n";

        $zipStringEntries = [
            'products_backup.json' => json_encode($jsonBackupPayload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            'README_BACKUP.txt'    => $readmeText,
        ];
        $zipFileEntries = array_merge(
            [$xlsxEntryName => $xlsxPath],
            $xlsx['rawImageFiles'] ?? [],
            $xlsx['rawVideoFiles'] ?? []
        );

        $fullZipPath = xlsxPackZipToFile($zipStringEntries, $zipFileEntries);
        @unlink($xlsxPath);

        $zipFilename = "pontpont_products_full_backup_{$stamp}.zip";
        $zipSize = (int)filesize($fullZipPath);

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
        header('Content-Length: ' . $zipSize);
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('X-Content-Type-Options: nosniff');
        header('X-Backup-Products-Count: ' . (int)$stats['products']);
        header('X-Backup-Colors-Count: ' . (int)$stats['colorVariants']);
        header('X-Backup-Images-Count: ' . (int)($stats['rawImagesCount'] ?? $stats['uniqueImages']));
        header('X-Backup-Videos-Count: ' . (int)($stats['uniqueVideos'] ?? 0));

        readfile($fullZipPath);
        @unlink($fullZipPath);
        exit;
    }

    $xlsx = buildProductsExcelBackupXlsx($backupProducts, $backupCategories, $meta, __DIR__ . '/..', $shopBaseUrl);
    $filePath = $xlsx['filePath'];
    $stats = $xlsx['stats'];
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
