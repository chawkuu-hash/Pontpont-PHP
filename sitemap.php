<?php
/**
 * Pont Pont Handbag Shop (ပုံ့ပုံ့ အိတ်ဆိုင် - မန္တလေး)
 * Dynamic XML Sitemap Generator (/sitemap.xml via .htaccess -> sitemap.php)
 */

define('PONTPONT_SKIP_SESSION', true);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/seo_helper.php';

header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: public, max-age=3600');
header('X-Content-Type-Options: nosniff');

$pdo = null;
try {
    $pdo = getDb();
} catch (\Throwable $e) {
    $pdo = null;
}

$baseUrl = resolveSeoBaseUrl($pdo);
$today = gmdate('Y-m-d');

$categories = [];
$products = [];
if ($pdo) {
    try {
        $catStmt = $pdo->query("SELECT id FROM categories ORDER BY sortOrder ASC");
        $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (\Throwable $e) {}
    try {
        $prodStmt = $pdo->query("SELECT id, nameEn, nameMm, image FROM products ORDER BY sortOrder ASC");
        $products = $prodStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (\Throwable $e) {}
}

$xmlEsc = function ($val) {
    return htmlspecialchars((string)$val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
};

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
    <url>
        <loc><?php echo $xmlEsc($baseUrl . '/'); ?></loc>
        <lastmod><?php echo $today; ?></lastmod>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>
    <url>
        <loc><?php echo $xmlEsc($baseUrl . '/promotions.php'); ?></loc>
        <lastmod><?php echo $today; ?></lastmod>
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
    </url>
    <url>
        <loc><?php echo $xmlEsc($baseUrl . '/privacy-policy.php'); ?></loc>
        <lastmod><?php echo $today; ?></lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.4</priority>
    </url>
    <url>
        <loc><?php echo $xmlEsc($baseUrl . '/data-deletion'); ?></loc>
        <lastmod><?php echo $today; ?></lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.3</priority>
    </url>
<?php foreach ($categories as $cat):
    $cid = trim((string)($cat['id'] ?? ''));
    if ($cid === '' || strcasecmp($cid, 'All') === 0) continue;
?>
    <url>
        <loc><?php echo $xmlEsc($baseUrl . '/?category=' . rawurlencode($cid)); ?></loc>
        <lastmod><?php echo $today; ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
<?php endforeach; ?>
<?php foreach ($products as $prod):
    $pid = trim((string)($prod['id'] ?? ''));
    if ($pid === '') continue;
    $imgUrl = toAbsoluteSeoUrl($prod['image'] ?? '', $baseUrl);
    $imgTitle = trim((string)($prod['nameEn'] ?? '')) . (!empty($prod['nameMm']) ? ' (' . trim((string)$prod['nameMm']) . ')' : '');
?>
    <url>
        <loc><?php echo $xmlEsc($baseUrl . '/?product=' . rawurlencode($pid)); ?></loc>
        <lastmod><?php echo $today; ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
        <image:image>
            <image:loc><?php echo $xmlEsc($imgUrl); ?></image:loc>
            <image:title><?php echo $xmlEsc($imgTitle); ?></image:title>
        </image:image>
    </url>
<?php endforeach; ?>
</urlset>
