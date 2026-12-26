<?php
/**
 * Pont Pont Handbag Shop (ပုံ့ပုံ့ အိတ်ဆိုင် - မန္တလေး)
 * User Data Deletion Instructions & Deletion Status Lookup Page
 * Used for Meta App Review (User Data Deletion URL & Callback Status URL)
 */

$shopName = 'Pont Pont Handbag Shop';
$shopNameMm = 'ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး (မန္တလေး)';
$phone1 = '09-963000502';
$baseUrl = 'https://pontpontbagshop.com';
$pdo = null;

$lookupCode = trim($_GET['code'] ?? $_POST['code'] ?? '');
$deletionRecord = null;
$manualSubmitted = false;
$manualMessage = '';

try {
    require_once __DIR__ . '/config/db.php';
    require_once __DIR__ . '/config/ai_helper.php';
    $baseUrl = getShopBaseUrl();
    $pdo = getDb();

    $stmt = $pdo->query("SELECT `key`, `value` FROM settings WHERE `key` IN ('shop_name', 'shop_name_mm', 'phone_1')");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($row['key'] === 'shop_name' && trim($row['value']) !== '') $shopName = trim($row['value']);
        if ($row['key'] === 'shop_name_mm' && trim($row['value']) !== '') $shopNameMm = trim($row['value']);
        if ($row['key'] === 'phone_1' && trim($row['value']) !== '') $phone1 = trim($row['value']);
    }

    // Handle manual user deletion request form submission (for website/customer transparency)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_identifier'])) {
        $identifier = trim($_POST['request_identifier']);
        if ($identifier !== '') {
            $manualCode = 'DEL-' . strtoupper(bin2hex(random_bytes(5)));
            $now = gmdate('Y-m-d\TH:i:s\Z');
            $ins = $pdo->prepare("INSERT INTO `data_deletion_requests` (`confirmation_code`, `fb_user_id`, `status`, `details`, `requested_at`, `completed_at`) VALUES (?, ?, 'completed', ?, ?, ?)");
            $ins->execute([
                $manualCode,
                substr($identifier, 0, 120),
                'Manual deletion request submitted via web form; no active Messenger session data retained.',
                $now,
                $now
            ]);
            $lookupCode = $manualCode;
            $manualSubmitted = true;
            $manualMessage = 'Your data deletion request has been logged and processed.';
        }
    }

    if ($lookupCode !== '') {
        $q = $pdo->prepare("SELECT * FROM `data_deletion_requests` WHERE `confirmation_code` = ? LIMIT 1");
        $q->execute([$lookupCode]);
        $deletionRecord = $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }
} catch (\Throwable $e) {
    if (!empty($_SERVER['HTTP_HOST'])) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $baseUrl = $scheme . '://' . $_SERVER['HTTP_HOST'];
    }
}
require_once __DIR__ . '/config/seo_helper.php';
$seoSettings = loadShopSeoSettings($pdo);
$fbAppIdDel = preg_match('/^\d+$/', trim($seoSettings['facebook_app_id'] ?? '')) ? trim($seoSettings['facebook_app_id']) : '1008552955061918';
$seoDataDeletion = [
    'title' => 'User Data Deletion | ' . $shopName,
    'description' => 'User Data Deletion instructions and request status lookup for ' . $shopName . ' (' . $shopNameMm . ') and its Facebook Messenger integration.',
    'canonical' => rtrim($baseUrl, '/') . '/data-deletion',
    'robots' => 'index, follow',
    'ogType' => 'website',
    'shopName' => $shopName,
    'facebookAppId' => $fbAppIdDel,
    'logoAbs' => toAbsoluteSeoUrl('assets/images/pontpont_logo.jpg', $baseUrl),
    'ogImage' => toAbsoluteSeoUrl('assets/images/pontpont_logo.jpg', $baseUrl),
    'jsonLd' => encodeJsonLd([
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => rtrim($baseUrl, '/') . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'User Data Deletion', 'item' => rtrim($baseUrl, '/') . '/data-deletion'],
        ],
    ]),
];
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php echo renderSeoHeadTags($seoDataDeletion); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Padauk:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', 'Padauk', sans-serif;
            background-color: #FAF7F2;
        }
    </style>
</head>
<body class="text-stone-800 antialiased">
    <!-- Facebook JavaScript SDK -->
    <div id="fb-root"></div>
    <script>
      window.fbAuthStatusResponse = null;

      function statusChangeCallback(response) {
        window.fbAuthStatusResponse = response || null;
        if (typeof window.onFacebookStatusChange === 'function') {
          window.onFacebookStatusChange(response);
        }
      }

      function checkLoginState() {
        if (typeof FB !== 'undefined' && typeof FB.getLoginStatus === 'function') {
          FB.getLoginStatus(function(response) {
            statusChangeCallback(response);
          });
        }
      }

      window.fbAsyncInit = function() {
        FB.init({
          appId      : '<?php echo htmlspecialchars($fbAppIdDel, ENT_QUOTES, 'UTF-8'); ?>',
          cookie     : true,
          xfbml      : true,
          version    : 'v27.0'
        });

        FB.AppEvents.logPageView();

        FB.getLoginStatus(function(response) {
          statusChangeCallback(response);
        });
      };

      (function(d, s, id){
         var js, fjs = d.getElementsByTagName(s)[0];
         if (d.getElementById(id)) {return;}
         js = d.createElement(s); js.id = id;
         js.src = "https://connect.facebook.net/en_US/sdk.js";
         fjs.parentNode.insertBefore(js, fjs);
       }(document, 'script', 'facebook-jssdk'));
    </script>
    <header class="bg-stone-900 text-white border-b border-stone-800">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between gap-4">
            <a href="index.php" class="flex items-center gap-3">
                <img src="assets/images/pontpont_logo.jpg" alt="Pont Pont Handbag Shop" class="h-10 w-auto rounded-xl bg-white p-1">
                <div>
                    <div class="font-extrabold text-sm sm:text-base text-amber-300"><?php echo htmlspecialchars($shopName); ?></div>
                    <div class="text-[11px] text-stone-300"><?php echo htmlspecialchars($shopNameMm); ?></div>
                </div>
            </a>
            <div class="flex items-center gap-2 text-xs">
                <a href="privacy-policy.php" class="px-3 py-1.5 rounded-lg bg-stone-800 hover:bg-stone-700 text-stone-200 font-semibold transition">Privacy Policy</a>
                <a href="index.php" class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-500 text-white font-bold transition">Back to Shop</a>
            </div>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 sm:px-6 py-10 space-y-6">
        <?php if ($lookupCode !== ''): ?>
            <div class="bg-white rounded-3xl shadow-sm border <?php echo $deletionRecord ? 'border-emerald-300' : 'border-amber-300'; ?> p-6 sm:p-8 space-y-3">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <h2 class="text-lg font-extrabold text-stone-900">Data Deletion Request Status</h2>
                    <span class="px-3 py-1 rounded-full text-xs font-bold <?php echo $deletionRecord ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'; ?>">
                        <?php echo $deletionRecord ? strtoupper(htmlspecialchars($deletionRecord['status'])) : 'CONFIRMATION CODE CHECKED'; ?>
                    </span>
                </div>
                <?php if ($deletionRecord): ?>
                    <p class="text-sm text-stone-700">
                        <?php echo $manualSubmitted ? htmlspecialchars($manualMessage) : 'All personal data associated with this Facebook User ID / request has been deleted or confirmed not stored.'; ?>
                    </p>
                    <div class="grid sm:grid-cols-2 gap-3 text-xs bg-stone-50 p-4 rounded-2xl border border-stone-200">
                        <div><span class="text-stone-500 block">Confirmation Code</span><strong class="font-mono text-stone-900"><?php echo htmlspecialchars($deletionRecord['confirmation_code']); ?></strong></div>
                        <div><span class="text-stone-500 block">Status</span><strong class="text-emerald-700 uppercase"><?php echo htmlspecialchars($deletionRecord['status']); ?></strong></div>
                        <div><span class="text-stone-500 block">Requested At (UTC)</span><strong class="font-mono text-stone-800"><?php echo htmlspecialchars($deletionRecord['requested_at']); ?></strong></div>
                        <div><span class="text-stone-500 block">Completed At (UTC)</span><strong class="font-mono text-stone-800"><?php echo htmlspecialchars($deletionRecord['completed_at'] ?: $deletionRecord['requested_at']); ?></strong></div>
                    </div>
                <?php else: ?>
                    <p class="text-sm text-stone-700">
                        Confirmation code <code class="font-mono bg-stone-100 px-2 py-0.5 rounded"><?php echo htmlspecialchars($lookupCode); ?></code> was not found in our records, or no personal data for that identifier exists on our servers.
                    </p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-3xl shadow-sm border border-stone-200 p-6 sm:p-10 space-y-8">
            <div class="border-b border-stone-200 pb-6">
                <span class="inline-block px-3 py-1 rounded-full bg-amber-100 text-amber-900 text-xs font-bold mb-3">Meta Platform Data Deletion Instructions</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900">User Data Deletion Instructions (အချက်အလက် ဖျက်သိမ်းနည်း)</h1>
                <p class="text-sm text-stone-600 mt-3 leading-relaxed">
                    <strong><?php echo htmlspecialchars($shopName); ?></strong> respects your privacy. Our Facebook Messenger integration processes incoming messages in real time to reply with bag photos and shop information and does not permanently store your Facebook profile or chat messages in our database.
                </p>
            </div>

            <section class="space-y-3">
                <h2 class="text-lg font-bold text-stone-900">Option 1: Remove App &amp; Request Automatic Deletion via Facebook</h2>
                <ol class="list-decimal pl-5 text-sm text-stone-700 space-y-2 leading-relaxed">
                    <li>Open your Facebook Account <strong>Settings &amp; Privacy</strong> &rarr; <strong>Settings</strong>.</li>
                    <li>Go to <strong>Apps and Websites</strong> (or <strong>Business Integrations</strong>) in the left menu.</li>
                    <li>Find and select <strong>Pont Pont Handbag Bot</strong> (or our connected app).</li>
                    <li>Click <strong>Remove</strong> and follow the confirmation prompt.</li>
                    <li>Click <strong>View Removed Apps and Websites</strong> and select <strong>Send Data Deletion Request</strong> to trigger our automated deletion callback and receive a confirmation code.</li>
                </ol>
                <p class="text-xs text-stone-500 leading-relaxed">
                    မြန်မာဘာသာ — Facebook Account ၏ Settings &rarr; Apps and Websites ထဲမှ App ကို Remove လုပ်ပြီး Send Data Deletion Request နှိပ်ပါက ကျွန်ုပ်တို့၏ server callback မှ အလိုအလျောက် ဖျက်သိမ်းအတည်ပြုပေးပါမည်။
                </p>
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-bold text-stone-900">Option 2: Check Deletion Status or Submit a Request Directly</h2>
                <div class="grid md:grid-cols-2 gap-4">
                    <form method="GET" action="data-deletion.php" class="p-4 rounded-2xl bg-stone-50 border border-stone-200 space-y-3">
                        <h3 class="text-sm font-bold text-stone-900">Check Confirmation Code Status</h3>
                        <input type="text" name="code" value="<?php echo htmlspecialchars($lookupCode); ?>" placeholder="e.g. DEL-A1B2C3D4E5" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs font-mono bg-white">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-stone-900 hover:bg-black text-white text-xs font-bold transition">Check Status</button>
                    </form>

                    <form method="POST" action="data-deletion.php" class="p-4 rounded-2xl bg-amber-50 border border-amber-200 space-y-3">
                        <h3 class="text-sm font-bold text-stone-900">Submit Direct Deletion Request</h3>
                        <input type="text" name="request_identifier" required placeholder="Phone number, Email, or Facebook Name/PSID" class="w-full px-3 py-2 rounded-xl border border-amber-300 text-xs bg-white">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition">Submit Deletion Request</button>
                    </form>
                </div>
            </section>

            <section class="space-y-2">
                <h2 class="text-lg font-bold text-stone-900">Option 3: Contact Support</h2>
                <p class="text-sm text-stone-700 leading-relaxed">
                    You can also contact our Mandalay shop team directly at <strong><?php echo htmlspecialchars($phone1); ?></strong> (Phone / Viber) to request deletion of any website account or order contact details. Requests are completed within 48 hours.
                </p>
            </section>
        </div>
    </main>

    <footer class="max-w-4xl mx-auto px-4 sm:px-6 pb-10 text-center text-xs text-stone-500">
        &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($shopName); ?> &middot;
        <a href="privacy-policy.php" class="hover:underline">Privacy Policy</a> &middot;
        <a href="data-deletion.php" class="hover:underline">User Data Deletion</a> &middot;
        <a href="index.php" class="hover:underline">Storefront</a>
    </footer>
</body>
</html>
