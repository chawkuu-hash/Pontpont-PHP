<?php
/**
 * Pont Pont Bag Shop (ပုံ့ပုံ့ အိတ်ဆိုင် - မန္တလေး)
 * Customer User Guide Page (customer လမ်းညွှန်)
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
?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer လမ်းညွှန် | <?php echo htmlspecialchars($shopName); ?></title>
    <meta name="description" content="Pont Pont Bag Shop Website နှင့် App အသုံးပြုနည်း Customer လမ်းညွှန် — Sign Up, Login, ဈေးဝယ်ခြင်းနှင့် Order တင်နည်း အဆင့်ဆင့်။">
    <link rel="canonical" href="<?php echo htmlspecialchars(rtrim($baseUrl, '/') . '/guide.php'); ?>">
    <link rel="icon" href="assets/images/pontpont_logo.jpg" type="image/jpeg">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Padauk:wght@400;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', 'Padauk', sans-serif;
            background-color: #fafaf9;
        }
    </style>
</head>
<body class="text-stone-800 antialiased min-h-screen flex flex-col">

    <!-- Top Header -->
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-stone-200">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <a href="index.php" class="flex items-center gap-2.5 min-w-0">
                <img src="assets/images/pontpont_logo.jpg" alt="<?php echo htmlspecialchars($shopName); ?>" class="h-10 w-auto object-contain rounded-lg">
                <span class="font-extrabold text-sm sm:text-base text-stone-900 truncate">Customer လမ်းညွှန်</span>
            </a>
            <div class="flex items-center gap-2 shrink-0">
                <a href="PontPont_User_Guide.pdf" download="PontPont_User_Guide.pdf" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-sm transition">
                    <i data-lucide="file-down" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">PDF ဒေါင်းလုဒ်</span>
                    <span class="sm:hidden">PDF</span>
                </a>
                <a href="index.php" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-bold border border-stone-200 transition">
                    <i data-lucide="arrow-left" class="w-4 h-4 text-amber-600"></i>
                    <span>ဆိုင်သို့ ပြန်သွားမည်</span>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-8 space-y-6">

        <!-- Hero Banner -->
        <div class="rounded-3xl p-6 sm:p-8 text-white bg-gradient-to-r from-stone-900 via-stone-800 to-amber-950 shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-500/20 border border-amber-400/30 text-amber-300 text-[11px] font-bold">
                    <i data-lucide="book-open" class="w-3.5 h-3.5"></i> Customer User Guide
                </span>
                <h1 class="text-xl sm:text-2xl font-extrabold text-amber-300">Customer လမ်းညွှန် (အသုံးပြုနည်း အဆင့်ဆင့်)</h1>
                <p class="text-xs sm:text-sm text-stone-300">
                    <?php echo htmlspecialchars($shopNameMm); ?> ဝက်ဘ်ဆိုက်တွင် Sign Up ဖွင့်ခြင်းမှစ၍ ဈေးဝယ်အော်ဒါတင်ခြင်းအထိ အသုံးပြုနည်း လမ်းညွှန်ဖြစ်ပါသည်။
                </p>
            </div>
            <a href="PontPont_User_Guide.pdf" download="PontPont_User_Guide.pdf" class="shrink-0 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-stone-950 text-xs font-extrabold shadow-md transition">
                <i data-lucide="download" class="w-4 h-4"></i>
                <span>PDF ဖိုင် ဒေါင်းလုဒ်ဆွဲမည်</span>
            </a>
        </div>

        <!-- 1. Sign Up -->
        <section class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-6 shadow-xs space-y-3">
            <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2 border-b border-amber-100 pb-2">
                <i data-lucide="user-plus" class="w-5 h-5 text-amber-600"></i>
                <span>၁။ အကောင့်သစ် ဖွင့်နည်း (Sign Up)</span>
            </h2>
            <ol class="list-decimal pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li>ဝက်ဘ်ဆိုက်၏ အပေါ်ညာဘက်ထောင့်ရှိ <span class="px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-amber-900 font-bold">အကောင့်ဝင်ရန်</span> ခလုတ်ကို နှိပ်ပါ။</li>
                <li>ပေါ်လာသော Box ထဲတွင် <span class="px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-amber-900 font-bold">အကောင့်သစ်ဖွင့်ရန် (Sign Up)</span> tab ကို ရွေးပါ။</li>
                <li>အောက်ပါ အချက်အလက်များကို ဖြည့်စွက်ပါ (<strong>*</strong> ပါသော အကွက်များ မဖြစ်မနေ ဖြည့်ရပါမည်)-
                    <ul class="list-disc pl-5 mt-1.5 space-y-1 text-stone-600">
                        <li><strong>အမည် (Full Name) *</strong> — ဥပမာ: မပုံ့ပုံ့</li>
                        <li><strong>အီးမေးလ် (Email)</strong> — ဥပမာ: name@gmail.com (မထည့်လည်းရပါသည်)</li>
                        <li><strong>စကားဝှက် (Password) *</strong> — အနည်းဆုံး ၆ လုံး ထည့်ပါ</li>
                        <li><strong>ဖုန်းနံပါတ် (Phone Number) *</strong> — ဥပမာ: 09xxxxxxxxx</li>
                        <li><strong>မြို့ (City)</strong> နှင့် <strong>လိပ်စာ (Address)</strong> — ပစ္စည်းပို့ပေးရမည့် လိပ်စာ (မဖြည့်လည်းရပါသည်)</li>
                    </ul>
                </li>
                <li><span class="px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-amber-900 font-bold">အကောင့်သစ် ဖွင့်မည်</span> ခလုတ်ကို နှိပ်ပါက အကောင့်ဖွင့်ခြင်း အောင်မြင်ပြီး အလိုအလျောက် Login ဝင်ပြီးသား ဖြစ်သွားပါမည်။</li>
            </ol>
            <div class="p-3 rounded-2xl bg-amber-50 border-l-4 border-amber-500 text-xs text-amber-900">
                <strong>Facebook ဖြင့် ဝင်ရန်:</strong> Sign Up မလုပ်ဘဲ <strong>「Facebook ဖြင့် အကောင့်ဝင်မည်」</strong> ခလုတ်ကို နှိပ်၍လည်း တစ်ခါတည်း ဝင်ရောက်နိုင်ပါသည်။
            </div>
        </section>

        <!-- 2. Login -->
        <section class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-6 shadow-xs space-y-3">
            <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2 border-b border-amber-100 pb-2">
                <i data-lucide="log-in" class="w-5 h-5 text-amber-600"></i>
                <span>၂။ အကောင့်ဝင်နည်း (Login)</span>
            </h2>
            <ol class="list-decimal pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li><span class="px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-amber-900 font-bold">အကောင့်ဝင်ရန်</span> ခလုတ်ကို နှိပ်ပြီး <strong>Login</strong> tab တွင် နေပါ။</li>
                <li><strong>「အီးမေးလ် သို့မဟုတ် ဖုန်းနံပါတ် (Email / Phone)」</strong> အကွက်တွင် မိမိ Sign Up လုပ်ခဲ့သော <strong>Email</strong> (သို့မဟုတ်) <strong>Phone Number (09xxxxxxxxx)</strong> ကို ရိုက်ထည့်ပါ။</li>
                <li><strong>စကားဝှက် (Password)</strong> ကို ရိုက်ထည့်ပြီး <span class="px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-amber-900 font-bold">အကောင့်ဝင်မည်</span> ခလုတ်ကို နှိပ်ပါ။</li>
            </ol>
        </section>

        <!-- 3. Browse & Search -->
        <section class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-6 shadow-xs space-y-3">
            <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2 border-b border-amber-100 pb-2">
                <i data-lucide="search" class="w-5 h-5 text-amber-600"></i>
                <span>၃။ အိတ်များ ရှာဖွေကြည့်ရှုနည်း</span>
            </h2>
            <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li><strong>ဘာသာစကားပြောင်းရန်:</strong> အပေါ်ဘားရှိ <strong>MM / EN</strong> ခလုတ်ဖြင့် မြန်မာ / အင်္ဂလိပ် ပြောင်းကြည့်နိုင်ပါသည်။</li>
                <li><strong>ရှာဖွေရန် (Search):</strong> Search Bar တွင် အိတ်အမည်၊ ကုဒ်နံပါတ် (Product Code) သို့မဟုတ် အမျိုးအစား ရိုက်ထည့်၍ ရှာနိုင်ပါသည်။</li>
                <li><strong>အမျိုးအစားရွေးရန်:</strong> <strong>ပစ္စည်းအမျိုးအစားများ</strong> အောက်ရှိ Category tab များ (သို့မဟုတ် ဘယ်ဘက် <strong>မီနူး</strong>) မှ ရွေးချယ်နိုင်ပါသည်။</li>
                <li><strong>စာမျက်နှာခွဲကြည့်ရန်:</strong> တစ်တန်းလျှင် ၅ ခု၊ တစ်မျက်နှာလျှင် ၂၅ ခု (၅ တန်း) ပြသပေးထားပြီး အောက်ခြေရှိ <strong>Page 1, 2, 3...</strong> ခလုတ်များဖြင့် ဆက်လက်ကြည့်ရှုနိုင်ပါသည်။</li>
                <li><strong>အရောင်ရွေးကြည့်ရန်:</strong> Product Card ပေါ်ရှိ အရောင်အစက်လေးများကို နှိပ်၍ အရောင်အလိုက် ပုံနှင့် ကုဒ်နံပါတ်ကို ကြိုတင်ကြည့်နိုင်ပါသည်။</li>
                <li><strong>Promotions / Best Sellers:</strong> အပေါ်မီနူးရှိ <strong>Promotions</strong> ခလုတ်မှ လျှော့ဈေးပစ္စည်းများကို သီးသန့်ကြည့်နိုင်ပါသည်။</li>
            </ul>
        </section>

        <!-- 4. Cart & Checkout -->
        <section class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-6 shadow-xs space-y-3">
            <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2 border-b border-amber-100 pb-2">
                <i data-lucide="shopping-bag" class="w-5 h-5 text-amber-600"></i>
                <span>၄။ ဈေးဝယ်ခြင်းနှင့် Order တင်နည်း (Checkout)</span>
            </h2>
            <ol class="list-decimal pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li>နှစ်သက်ရာ အိတ် Card ပေါ်ရှိ <span class="px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-amber-900 font-bold">ခြင်းတောင်းထဲ ထည့်မည်</span> ခလုတ်ကို နှိပ်ပါ (သို့မဟုတ်) ပုံကို နှိပ်၍ အသေးစိတ်ကြည့်ပြီး အရောင်နှင့် အရေအတွက် ရွေးကာ ထည့်ပါ။</li>
                <li>ညာဘက်အပေါ်ထောင့်ရှိ <span class="px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-amber-900 font-bold">ခြင်းတောင်း</span> ခလုတ်ကို နှိပ်၍ မှာယူမည့် ပစ္စည်းများကို စစ်ဆေးပါ။</li>
                <li><strong>ကူပွန်ကုဒ် (Coupon)</strong> ရှိပါက Coupon အကွက်တွင် ထည့်သွင်း၍ လျှော့ဈေး ယူနိုင်ပါသည် (ဥပမာ: <strong>PONTPONT10</strong>)။</li>
                <li>ဝယ်ယူသူ အချက်အလက်များ (<strong>အမည် *</strong>, <strong>ဖုန်းနံပါတ် *</strong>, <strong>မြို့နယ် *</strong>, <strong>အသေးစိတ် လိပ်စာ *</strong>, <strong>မှတ်ချက်</strong>) ဖြည့်စွက်ပါ။</li>
                <li><strong>ငွေပေးချေမှု နည်းလမ်း</strong> ရွေးချယ်ပါ-
                    <ul class="list-disc pl-5 mt-1.5 space-y-1 text-stone-600">
                        <li><strong>KBZPay / WavePay (ငွေလွှဲ):</strong> ဖုန်းနံပါတ် (<?php echo htmlspecialchars($phone1); ?>) သို့မဟုတ် QR Code မှ ငွေလွှဲပြီး <strong>Transaction Ref (နောက်ဆုံး ၆ လုံး)</strong> သို့မဟုတ် <strong>ငွေလွှဲပြေစာ Screenshot ပုံ</strong> တင်ပေးပါ။</li>
                        <li><strong>COD (အိမ်ရောက်ချေ):</strong> မန္တလေးမြို့တွင်း အိမ်အရောက်ငွေချေစနစ်။</li>
                    </ul>
                </li>
                <li>Order အတည်ပြုခလုတ်ကို နှိပ်လိုက်ပါက <strong>Order ID</strong> ထွက်ပေါ်လာပြီး အော်ဒါတင်ခြင်း ပြီးမြောက်ပါမည်။</li>
            </ol>
            <div class="p-3 rounded-2xl bg-amber-50 border-l-4 border-amber-500 text-xs text-amber-900">
                <strong>ပို့ဆောင်ခ (Delivery Fee):</strong> ပို့ဆောင်ခနှုန်းထားများသည် နေရာဒေသအလိုက် ကွာခြားနိုင်ပါသဖြင့် ဖုန်း <strong><?php echo htmlspecialchars($phone1); ?></strong> သို့ ဆက်သွယ်မေးမြန်းနိုင်ပါသည်။
            </div>
        </section>

        <!-- 5. Profile, Community & Live Chat -->
        <section class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-6 shadow-xs space-y-3">
            <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2 border-b border-amber-100 pb-2">
                <i data-lucide="message-circle" class="w-5 h-5 text-amber-600"></i>
                <span>၅။ Profile, Order မှတ်တမ်း, Community &amp; Live Chat</span>
            </h2>
            <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li><strong>Profile &amp; Orders:</strong> Login ဝင်ပြီးပါက အပေါ်ညာဘက်ထောင့်ရှိ မိမိအမည်ကို နှိပ်၍ ကိုယ်ရေးအချက်အလက် ပြင်ဆင်ခြင်းနှင့် မှာယူထားသော Order Status (<em>Pending, Confirmed, Shipped, Delivered, Completed</em>) များကို စစ်ဆေးနိုင်ပါသည်။</li>
                <li><strong>Community:</strong> အပေါ်မီနူးရှိ <a href="community.php" class="text-purple-700 font-bold underline">Community</a> မှတစ်ဆင့် အခြား Customer များနှင့် Group Chat / Private Chat စကားပြောနိုင်ပါသည်။</li>
                <li><strong>Live Chat:</strong> ညာဘက်အောက်ထောင့်ရှိ <strong>Live Chat</strong> ခလုတ်ကို နှိပ်၍ အိတ်ဒီဇိုင်း၊ ဈေးနှုန်းနှင့် ဆိုင်လိပ်စာများကို ၂၄ နာရီ မေးမြန်းနိုင်ပါသည်။</li>
            </ul>
        </section>

        <!-- 6. App Downloads & Branches -->
        <section class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-6 shadow-xs space-y-3">
                <h2 class="text-base font-extrabold text-amber-800 flex items-center gap-2 border-b border-amber-100 pb-2">
                    <i data-lucide="smartphone" class="w-5 h-5 text-emerald-600"></i>
                    <span>၆။ Android &amp; Windows App (v1.0.2)</span>
                </h2>
                <p class="text-xs text-stone-600 leading-relaxed">
                    ဖုန်းနှင့် ကွန်ပျူတာများတွင် ပိုမိုမြန်ဆန်စွာ အသုံးပြုနိုင်ရန် App ကို တိုက်ရိုက်ဒေါင်းလုဒ်ဆွဲနိုင်ပါသည်-
                </p>
                <div class="space-y-2 pt-1">
                    <a href="downloads/pontpont-bag-shop-v1.0.2.apk" download="PontPontBagShop-v1.0.2.apk" class="flex items-center justify-between p-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                        <span>Android App (APK v1.0.2) ဒေါင်းလုဒ်</span>
                        <i data-lucide="download" class="w-4 h-4"></i>
                    </a>
                    <a href="downloads/PontPontShop-Windows-v1.0.2.zip" download="PontPontShop-Windows-v1.0.2.zip" class="flex items-center justify-between p-3 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition">
                        <span>Windows App (ZIP v1.0.2) ဒေါင်းလုဒ်</span>
                        <i data-lucide="download" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>

            <div class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-6 shadow-xs space-y-3">
                <h2 class="text-base font-extrabold text-amber-800 flex items-center gap-2 border-b border-amber-100 pb-2">
                    <i data-lucide="map-pin" class="w-5 h-5 text-amber-600"></i>
                    <span>၇။ ဆိုင်ခွဲလိပ်စာနှင့် ဆက်သွယ်ရန်</span>
                </h2>
                <ul class="space-y-1.5 text-xs text-stone-700 leading-relaxed">
                    <li><strong>ပင်မဆိုင်:</strong> ၆၅ လမ်း၊ ၁၀၇×၁၀၈ လမ်းကြား၊ မန္တလေးမြို့</li>
                    <li><strong>ဆိုင်ခွဲ (၂):</strong> ၇၃ လမ်း၊ ၃၆×၃၇ လမ်းကြား၊ မန္တလေးမြို့</li>
                    <li><strong>ဆိုင်ခွဲ (၃):</strong> ၇၈ လမ်း၊ တံခွန်တိုင်ဈေးအနီး၊ မန္တလေးမြို့</li>
                    <li><strong>ဖုန်း / Viber:</strong> <a href="tel:09963000502" class="text-amber-700 font-bold underline"><?php echo htmlspecialchars($phone1); ?></a>, <?php echo htmlspecialchars($phone2); ?>, <?php echo htmlspecialchars($phone3); ?></li>
                    <li><strong>ဆိုင်ဖွင့်ချိန်:</strong> နေ့စဉ် မနက် 8:00 AM – ည 7:00 PM</li>
                </ul>
            </div>
        </section>

    </main>

    <footer class="border-t border-stone-200 bg-white py-5 text-center text-xs text-stone-500">
        © <?php echo date('Y'); ?> <?php echo htmlspecialchars($shopName); ?> • <a href="index.php" class="text-amber-700 font-bold hover:underline">ပင်မစာမျက်နှာသို့</a>
    </footer>

    <script>
        if (window.lucide) lucide.createIcons();
    </script>
</body>
</html>
