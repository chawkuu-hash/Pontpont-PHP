<?php
/**
 * Pont Pont Handbag Shop (ပုံ့ပုံ့ အိတ်ဆိုင် - မန္တလေး)
 * Privacy Policy Page (Required for Meta / Facebook App Review & Customer Transparency)
 */

$shopName = 'Pont Pont Handbag Shop';
$shopNameMm = 'ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး (မန္တလေး)';
$phone1 = '09-963000502';
$phone2 = '09-750072752';
$phone3 = '09-404448881';
$baseUrl = 'https://pontpontbagshop.com';
$pdo = null;

try {
    require_once __DIR__ . '/config/db.php';
    require_once __DIR__ . '/config/ai_helper.php';
    $baseUrl = getShopBaseUrl();
    $pdo = getDb();
    $stmt = $pdo->query("SELECT `key`, `value` FROM settings WHERE `key` IN ('shop_name', 'shop_name_mm', 'phone_1', 'phone_2')");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($row['key'] === 'shop_name' && trim($row['value']) !== '') $shopName = trim($row['value']);
        if ($row['key'] === 'shop_name_mm' && trim($row['value']) !== '') $shopNameMm = trim($row['value']);
        if ($row['key'] === 'phone_1' && trim($row['value']) !== '') $phone1 = trim($row['value']);
        if ($row['key'] === 'phone_2' && trim($row['value']) !== '') $phone2 = trim($row['value']);
    }
} catch (\Throwable $e) {
    if (!empty($_SERVER['HTTP_HOST'])) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $baseUrl = $scheme . '://' . $_SERVER['HTTP_HOST'];
    }
}
require_once __DIR__ . '/config/seo_helper.php';
$seoSettings = loadShopSeoSettings($pdo);
$seoKeywords = trim($seoSettings['seo_keywords'] ?? '')
    ?: 'Pont Pont Handbag Shop, ပုံ့ပုံ့ အိတ်ဆိုင်, မန္တလေး အိတ်ဆိုင်, Privacy Policy';
$logoRel = trim($seoSettings['shop_logo'] ?? '') ?: 'assets/images/pontpont_logo.jpg';
$logoAbs = toAbsoluteSeoUrl($logoRel, $baseUrl);
$defaultOgRel = file_exists(__DIR__ . '/assets/images/og_share_banner.jpg') ? 'assets/images/og_share_banner.jpg' : $logoRel;
$ogImageAbs = toAbsoluteSeoUrl(trim($seoSettings['seo_og_image'] ?? '') ?: $defaultOgRel, $baseUrl);

$seoPrivacy = [
    'title' => 'Privacy Policy | ' . $shopName,
    'description' => 'Privacy Policy for ' . $shopName . ' (' . $shopNameMm . ') website, mobile services, and Facebook Messenger customer support integration.',
    'keywords' => $seoKeywords,
    'canonical' => rtrim($baseUrl, '/') . '/privacy-policy.php',
    'robots' => 'index, follow',
    'ogType' => 'website',
    'shopName' => $shopName,
    'logoAbs' => $logoAbs,
    'ogImage' => $ogImageAbs,
    'googleSiteVerification' => trim($seoSettings['google_site_verification'] ?? ''),
    'facebookDomainVerification' => trim($seoSettings['facebook_domain_verification'] ?? ''),
    'facebookAppId' => preg_match('/^\d+$/', trim($seoSettings['facebook_app_id'] ?? '')) ? trim($seoSettings['facebook_app_id']) : '1008552955061918',
    'jsonLd' => encodeJsonLd([
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => rtrim($baseUrl, '/') . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Privacy Policy', 'item' => rtrim($baseUrl, '/') . '/privacy-policy.php'],
        ],
    ]),
];
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php echo renderSeoHeadTags($seoPrivacy); ?>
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
          appId      : '<?php echo htmlspecialchars($seoPrivacy['facebookAppId'], ENT_QUOTES, 'UTF-8'); ?>',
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
                <a href="data-deletion.php" class="px-3 py-1.5 rounded-lg bg-stone-800 hover:bg-stone-700 text-stone-200 font-semibold transition">Data Deletion</a>
                <a href="index.php" class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-500 text-white font-bold transition">Back to Shop</a>
            </div>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 sm:px-6 py-10 space-y-6">
        <div class="bg-white rounded-3xl shadow-sm border border-stone-200 p-6 sm:p-10 space-y-8">
            <div class="border-b border-stone-200 pb-6">
                <span class="inline-block px-3 py-1 rounded-full bg-amber-100 text-amber-900 text-xs font-bold mb-3">Legal &amp; Meta Platform Compliance</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900">Privacy Policy (ကိုယ်ရေးအချက်အလက် မူဝါဒ)</h1>
                <p class="text-xs sm:text-sm text-stone-500 mt-2">Effective Date: November 29, 2026 &middot; Last Updated: November 29, 2026</p>
                <p class="text-sm text-stone-600 mt-3 leading-relaxed">
                    <strong><?php echo htmlspecialchars($shopName); ?></strong> (<?php echo htmlspecialchars($shopNameMm); ?>) operates the website
                    <a href="<?php echo htmlspecialchars($baseUrl); ?>" class="text-amber-700 underline"><?php echo htmlspecialchars($baseUrl); ?></a>
                    and our official Facebook Page Messenger automated customer service integration. This Privacy Policy explains how we collect, use, store, and delete personal data.
                </p>
            </div>

            <section class="space-y-2.5">
                <h2 class="text-lg font-bold text-stone-900">1. Information We Collect (ကျွန်ုပ်တို့ စုဆောင်းသော အချက်အလက်များ)</h2>
                <ul class="list-disc pl-5 text-sm text-stone-700 space-y-2 leading-relaxed">
                    <li><strong>Website &amp; Order Information:</strong> When you register or place an order on our storefront, we collect your name, phone number, delivery address, selected products, and optional payment transfer reference/slip solely to fulfill and deliver your order.</li>
                    <li><strong>Facebook Login (<code>public_profile</code>, <code>email</code>):</strong> When you choose to sign in using Facebook Login, we receive your app-scoped Facebook User ID, display name, profile picture, and email address (if shared) solely to authenticate your customer account on our storefront and community.</li>
                    <li><strong>Facebook Messenger Data (<code>pages_messaging</code>):</strong> When you message our official Facebook Page, Meta sends us your Page-Scoped User ID (PSID) and the text or postback payload of your inquiry so our automated assistant can reply in real time.</li>
                    <li><strong>Technical Logs:</strong> Basic server request logs (such as IP address for login rate limiting and security) are maintained temporarily to protect our service against abuse.</li>
                </ul>
                <p class="text-xs text-stone-500 leading-relaxed">
                    မြန်မာဘာသာ — ဝဘ်ဆိုက်မှ အော်ဒါတင်ရာတွင် အမည်၊ ဖုန်းနံပါတ်၊ ပို့ဆောင်မည့်လိပ်စာနှင့် ငွေလွှဲပြေစာတို့ကို ပစ္စည်းပို့ဆောင်ရန်အတွက်သာ သိမ်းဆည်းပါသည်။ Facebook Page Messenger မှ စာပို့မေးမြန်းရာတွင်လည်း သင့်မေးခွန်းနှင့် Page-Scoped ID (PSID) ကို ဈေးနှုန်းနှင့် အိတ်ပုံများ ချက်ချင်းပြန်ဖြေပေးရန်အတွက်သာ အသုံးပြုပါသည်။
                </p>
            </section>

            <section class="space-y-2.5">
                <h2 class="text-lg font-bold text-stone-900">2. How We Use Your Data (အချက်အလက် အသုံးပြုပုံ)</h2>
                <ul class="list-disc pl-5 text-sm text-stone-700 space-y-2 leading-relaxed">
                    <li>To respond immediately to customer questions on Facebook Messenger regarding bag designs, availability, retail/wholesale prices, delivery fees, and store locations.</li>
                    <li>To process purchases, verify payments, update order status, and arrange delivery across Myanmar.</li>
                    <li>To generate automated AI customer-support replies using our live product catalog. Incoming Messenger text may be forwarded securely to our configured AI provider solely to formulate the customer support answer.</li>
                    <li>We <strong>never sell, rent, or trade</strong> your personal data or Facebook Messenger conversations to third parties, and we do not send unsolicited promotional spam.</li>
                </ul>
            </section>

            <section class="space-y-2.5">
                <h2 class="text-lg font-bold text-stone-900">3. Data Retention &amp; Security (ထိန်းသိမ်းမှုနှင့် လုံခြုံရေး)</h2>
                <p class="text-sm text-stone-700 leading-relaxed">
                    Facebook Messenger webhook messages are processed in real time to generate replies and product cards and are <strong>not permanently stored</strong> in our database beyond transient server logs. Storefront order records are retained only as long as necessary for order fulfillment, accounting, and customer support. All passwords are encrypted and database access is protected behind strict access controls.
                </p>
            </section>

            <section class="space-y-2.5">
                <h2 class="text-lg font-bold text-stone-900">4. User Data Deletion (အချက်အလက် ဖျက်သိမ်းခြင်း)</h2>
                <p class="text-sm text-stone-700 leading-relaxed">
                    You have the right to request deletion of any personal data associated with your Facebook account or storefront account at any time:
                </p>
                <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-sm text-stone-800 space-y-1.5">
                    <p><strong>Online Instructions &amp; Status Page:</strong> <a href="<?php echo htmlspecialchars($baseUrl . '/data-deletion.php'); ?>" class="text-amber-800 font-bold underline"><?php echo htmlspecialchars($baseUrl . '/data-deletion.php'); ?></a></p>
                    <p><strong>Meta Automated Deletion Callback URL:</strong> <code class="text-xs bg-white px-2 py-0.5 rounded border border-amber-200"><?php echo htmlspecialchars($baseUrl . '/api/data_deletion.php'); ?></code></p>
                </div>
            </section>

            <section class="space-y-2.5">
                <h2 class="text-lg font-bold text-stone-900">5. Contact Us (ဆက်သွယ်ရန်)</h2>
                <div class="text-sm text-stone-700 space-y-1.5 bg-stone-50 p-4 rounded-2xl border border-stone-200">
                    <p><strong>Business Name:</strong> <?php echo htmlspecialchars($shopName); ?> (<?php echo htmlspecialchars($shopNameMm); ?>)</p>
                    <p><strong>Main Branch:</strong> 65th Street, Between 107th &amp; 108th Street, Mandalay, Myanmar</p>
                    <p><strong>Branch 2:</strong> 73rd Street, Between 36th &amp; 37th Street, Mandalay, Myanmar</p>
                    <p><strong>Branch 3:</strong> 78th Street (Yangon-Mandalay Highway), Near Tagon Daing Market, Mandalay, Myanmar</p>
                    <p><strong>Phone / Viber:</strong> <?php echo htmlspecialchars($phone1); ?>, <?php echo htmlspecialchars($phone2); ?>, <?php echo htmlspecialchars($phone3); ?></p>
                    <p><strong>Website:</strong> <a href="<?php echo htmlspecialchars($baseUrl); ?>" class="text-amber-700 underline"><?php echo htmlspecialchars($baseUrl); ?></a></p>
                </div>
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
