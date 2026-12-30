<?php
/**
 * Pont Pont Bag Shop (ပုံ့ပုံ့ အိတ်ဆိုင် - မန္တလေး)
 * Admin Dashboard User Guide Page (admin လမ်းညွှန်)
 */

$shopName = 'Pont Pont Handbag Shop';
$shopNameMm = 'ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး (မန္တလေး)';
$phone1 = '09-963000502';
$baseUrl = 'https://pontpontbagshop.com';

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
    <title>Admin လမ်းညွှန် | <?php echo htmlspecialchars($shopName); ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="assets/images/pontpont_logo.jpg" type="image/jpeg">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Padauk:wght@400;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', 'Padauk', sans-serif;
            background-color: #f5f5f4;
        }
    </style>
</head>
<body class="text-stone-800 antialiased min-h-screen flex flex-col">

    <!-- Top Header -->
    <header class="sticky top-0 z-30 bg-stone-900 text-white border-b border-stone-800">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <a href="admin.php" class="flex items-center gap-2.5 min-w-0">
                <img src="assets/images/pontpont_logo.jpg" alt="<?php echo htmlspecialchars($shopName); ?>" class="h-9 w-auto object-contain rounded-lg bg-white p-0.5">
                <span class="font-extrabold text-sm sm:text-base text-amber-400 truncate">admin လမ်းညွှန်</span>
            </a>
            <div class="flex items-center gap-2 shrink-0">
                <a href="PontPont_Admin_Guide.pdf" download="PontPont_Admin_Guide.pdf" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-sm transition">
                    <i data-lucide="file-down" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">PDF ဒေါင်းလုဒ်</span>
                    <span class="sm:hidden">PDF</span>
                </a>
                <a href="admin.php" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-stone-800 hover:bg-stone-700 text-stone-100 text-xs font-bold border border-stone-700 transition">
                    <i data-lucide="arrow-left" class="w-4 h-4 text-amber-400"></i>
                    <span>Admin Dashboard သို့</span>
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
                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i> Admin Panel User Guide
                </span>
                <h1 class="text-xl sm:text-2xl font-extrabold text-amber-300">Admin Dashboard အသုံးပြုနည်း လမ်းညွှန်</h1>
                <p class="text-xs sm:text-sm text-stone-300">
                    <?php echo htmlspecialchars($shopNameMm); ?> ၏ အော်ဒါများ၊ ပစ္စည်းစာရင်း၊ ငွေလွှဲပြေစာ၊ စာရင်းချုပ်နှင့် ဆိုင်ဆက်တင်များ စီမံခန့်ခွဲနည်း လမ်းညွှန်ဖြစ်ပါသည်။
                </p>
            </div>
            <a href="PontPont_Admin_Guide.pdf" download="PontPont_Admin_Guide.pdf" class="shrink-0 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-stone-950 text-xs font-extrabold shadow-md transition">
                <i data-lucide="download" class="w-4 h-4"></i>
                <span>PDF ဖိုင် ဒေါင်းလုဒ်ဆွဲမည်</span>
            </a>
        </div>

        <!-- 1. Admin Login & Roles -->
        <section class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-6 shadow-xs space-y-3">
            <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2 border-b border-amber-100 pb-2">
                <i data-lucide="key-round" class="w-5 h-5 text-amber-600"></i>
                <span>၁။ Admin Dashboard ဝင်ရောက်နည်းနှင့် အခန်းကဏ္ဍများ (Roles)</span>
            </h2>
            <ol class="list-decimal pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li><strong>Admin Panel ဝင်ရန်:</strong> <code class="px-1.5 py-0.5 rounded bg-stone-100 text-stone-800 font-mono text-xs">/admin.php</code> (သို့မဟုတ် Storefront ထိပ်ဘားရှိ <strong>Admin Dashboard</strong> ခလုတ်) မှ ဝင်ရောက်ပါ။</li>
                <li><strong>Email / Phone ဖြင့် Login:</strong> Admin အကောင့်၏ <strong>Email</strong> သို့မဟုတ် <strong>Phone Number</strong> နှင့် <strong>Password</strong> ရိုက်ထည့်၍ ဝင်ရောက်နိုင်ပါသည်။</li>
                <li><strong>Admin အဆင့် (Roles):</strong>
                    <ul class="list-disc pl-5 mt-1 space-y-1 text-stone-600">
                        <li><strong>Main Admin:</strong> စနစ်တစ်ခုလုံး (Settings, AI Chatbot, Users, Theme, Payments, Reports, Products, Orders) ကို အပြည့်အဝ စီမံခွင့်ရှိပါသည်။</li>
                        <li><strong>Sale Admin:</strong> အော်ဒါစစ်ဆေးခြင်း၊ ပစ္စည်းထည့်/ပြင်ခြင်းနှင့် နေ့စဉ်အရောင်းပိုင်းများကို စီမံခွင့်ရှိပါသည်။</li>
                    </ul>
                </li>
            </ol>
        </section>

        <!-- 2. Overview & Reports -->
        <section class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-6 shadow-xs space-y-3">
            <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2 border-b border-amber-100 pb-2">
                <i data-lucide="bar-chart-3" class="w-5 h-5 text-emerald-600"></i>
                <span>၂။ ခြုံငုံသုံးသပ်ချက် (Overview) နှင့် စာရင်းချုပ် (Reports)</span>
            </h2>
            <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li><strong>Overview:</strong> စုစုပေါင်း အရောင်းရငွေ၊ အော်ဒါအရေအတွက်၊ ပစ္စည်းအရေအတွက်နှင့် Website ဝင်ရောက်ကြည့်ရှုမှု (Traffic Views &amp; Visitors) တို့ကို တစ်နေရာတည်းတွင် ကြည့်နိုင်ပါသည်။</li>
                <li><strong>Reports (အပတ်စဉ် / လစဉ်):</strong> အပတ်စဉ်၊ လစဉ် အော်ဒါအရေအတွက်၊ လျှော့ဈေးနှင့် ရောင်းရငွေ စာရင်းချုပ်ဇယားများကို စစ်ဆေးနိုင်ပြီး <strong>CSV / Print</strong> ထုတ်ယူနိုင်ပါသည်။</li>
            </ul>
        </section>

        <!-- 3. Orders Management -->
        <section class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-6 shadow-xs space-y-3">
            <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2 border-b border-amber-100 pb-2">
                <i data-lucide="shopping-bag" class="w-5 h-5 text-amber-600"></i>
                <span>၃။ အော်ဒါများ စီမံခန့်ခွဲမှု (Orders &amp; Payment Slip)</span>
            </h2>
            <ol class="list-decimal pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li><strong>မှာယူထားသော ပစ္စည်းများ စစ်ဆေးခြင်း:</strong> Order Card တစ်ခုချင်းစီရှိ <strong>「မှာယူထားသော ပစ္စည်းများ:」</strong> တွင် မှာယူသည့် အိတ်ပုံ (Thumbnail)၊ ပစ္စည်းကုဒ်၊ အရောင်နှင့် အရေအတွက်ကို တိုက်ရိုက်ကြည့်ရှု စစ်ဆေးနိုင်ပါသည်။</li>
                <li><strong>ငွေလွှဲပြေစာ စစ်ဆေးခြင်း:</strong> Customer တင်ထားသော ငွေလွှဲပြေစာပုံ (Payment Slip) ကို <span class="px-2 py-0.5 rounded bg-blue-50 border border-blue-200 text-blue-800 font-bold">ပြေစာ စစ်ဆေးမည်</span> နှိပ်၍ အကြီးချဲ့စစ်ဆေးပြီး <strong>ပြေစာမှန် + Order Confirm</strong> (သို့မဟုတ်) <strong>ပယ်ချ</strong> ပြုလုပ်နိုင်ပါသည်။</li>
                <li><strong>Order Status ပြောင်းလဲခြင်း:</strong> <code class="px-1.5 py-0.5 rounded bg-stone-100 text-xs">Pending (စစ်ဆေးဆဲ)</code> → <code class="px-1.5 py-0.5 rounded bg-stone-100 text-xs">Confirmed (အတည်ပြုပြီး)</code> → <code class="px-1.5 py-0.5 rounded bg-stone-100 text-xs">Shipped (ဂိတ်တင်ပြီး)</code> → <code class="px-1.5 py-0.5 rounded bg-stone-100 text-xs">Delivered (ရောက်ရှိပြီး)</code> → <code class="px-1.5 py-0.5 rounded bg-stone-100 text-xs">Completed (ပြီးစီးပြီး)</code> အဆင့်ဆင့် ပြောင်းလဲနိုင်ပါသည်။</li>
                <li><strong>ပြေစာ (Invoice) ထုတ်ခြင်း:</strong> <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 font-bold">🖨️ ပြေစာ ထုတ်မည်</span> ခလုတ်မှတစ်ဆင့် Customer အတွက် Invoice Print/Save ထုတ်ပေးနိုင်ပါသည်။</li>
            </ol>
        </section>

        <!-- 4. Products & Daily Record -->
        <section class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-6 shadow-xs space-y-3">
            <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2 border-b border-amber-100 pb-2">
                <i data-lucide="package" class="w-5 h-5 text-amber-600"></i>
                <span>၄။ ပစ္စည်းများ စီမံခန့်ခွဲမှု (Products) နှင့် နေ့စဉ် Record</span>
            </h2>
            <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li><strong>ပစ္စည်းအသစ် ထည့်ခြင်း / ပြင်ခြင်း:</strong> <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-900 font-bold">+ ပစ္စည်းအသစ် ထည့်မည်</span> ခလုတ်ကို နှိပ်၍ Product Code၊ အမည် (En/Mm)၊ အမျိုးအစား၊ ဈေးနှုန်း၊ အရောင်တစ်ခုချင်းစီအလိုက် ပုံနှင့် Code များ ထည့်သွင်းနိုင်ပါသည်။</li>
                <li><strong>Out of Stock / Promotion / Hide Price:</strong> ပစ္စည်းပြတ်လျှင် <strong>Out of Stock</strong>၊ Promotion စာမျက်နှာတွင် ပြလိုလျှင် <strong>Promotion Item</strong> (ကုန်ဆုံးမည့်ရက်နှင့်တကွ)၊ ဈေးနှုန်းဖျောက်ပြီး ဖုန်းမေးစေလိုလျှင် <strong>Hide Price</strong> တို့ကို Checkbox ဖြင့် အလွယ်တကူ ဖွင့်/ပိတ်နိုင်ပါသည်။</li>
                <li><strong>Excel / CSV Backup &amp; Import:</strong> ကုန်ပစ္စည်းစာရင်းအားလုံးကို <strong>Excel (.xlsx) / CSV</strong> ဖြင့် Backup ထုတ်ယူနိုင်သလို Excel မှ ပြန်လည် Import တင်နိုင်ပါသည်။</li>
                <li><strong>ယနေ့တင်သော Product များ (Record):</strong> နေ့စဉ် Product အသစ်ထည့်ခြင်း၊ Edit လုပ်ခြင်းနှင့် ပုံတင်ခြင်း မှတ်တမ်းများကို ရက်စွဲအလိုက် ပြန်လည်စစ်ဆေးနိုင်ပါသည်။</li>
            </ul>
        </section>

        <!-- 5. Categories, News, Coupons, Payments, Users -->
        <section class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-6 shadow-xs space-y-3">
            <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2 border-b border-amber-100 pb-2">
                <i data-lucide="layers" class="w-5 h-5 text-amber-600"></i>
                <span>၅။ Categories, News, Coupons, Payments နှင့် Users</span>
            </h2>
            <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li><strong>အမျိုးအစားများ (Categories):</strong> အိတ်အမျိုးအစား (ဥပမာ: Tote, Crossbody, Shoulder, Backpack) များကို အသစ်ထည့်/ပြင်/ဖျက် စီမံနိုင်ပါသည်။</li>
                <li><strong>ကြေညာချက်များ (News):</strong> ဆိုင်၏ သတင်းနှင့် Promotion ကြေညာချက်များကို ပုံနှင့်တကွ တင်နိုင်ပါသည်။</li>
                <li><strong>ကူပွန်များ (Coupons):</strong> လျှော့ဈေး % သို့မဟုတ် ကျပ်ပမာဏဖြင့် Coupon Code (ဥပမာ: <strong>PONTPONT10</strong>) များ ဖန်တီး/ပိတ်သိမ်းနိုင်ပါသည်။</li>
                <li><strong>ငွေပေးချေမှု နည်းလမ်းများ (Payments):</strong> KBZPay, WavePay, AYAPay, COD စသည့် ငွေလွှဲအကောင့်နံပါတ်၊ အမည်နှင့် QR Code ပုံများကို စီမံနိုင်ပါသည်။</li>
                <li><strong>အသုံးပြုသူများ (Users):</strong> စာရင်းသွင်းထားသော Customer များနှင့် Admin အကောင့်များကို ကြည့်ရှုစီမံနိုင်ပါသည်။</li>
            </ul>
        </section>

        <!-- 6. Theme, Settings, AI & Community -->
        <section class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-6 shadow-xs space-y-3">
            <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2 border-b border-amber-100 pb-2">
                <i data-lucide="sparkles" class="w-5 h-5 text-fuchsia-600"></i>
                <span>၆။ Theme, Settings, AI Chatbot, Marketing &amp; Community</span>
            </h2>
            <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li><strong>ဆိုင် Theme ဒီဇိုင်း &amp; Settings:</strong> ဝက်ဘ်ဆိုက် Theme ဒီဇိုင်းပြောင်းလဲခြင်း၊ အပေါ်ဆုံး Announcement Bar စာသား၊ ဖုန်းနံပါတ်များနှင့် Social Media Link များကို ပြင်ဆင်နိုင်ပါသည်။</li>
                <li><strong>AI Chatbot &amp; Chat မှတ်တမ်း:</strong> Chatbot ဖြေကြားမည့် System Prompt နှင့် API Key များ ထည့်သွင်းခြင်း၊ Customer များ မေးမြန်းထားသော AI Chat မှတ်တမ်းများကို စစ်ဆေးခြင်းများ ပြုလုပ်နိုင်ပါသည်။</li>
                <li><strong>AI Marketing Plan:</strong> Gemini AI ဖြင့် Marketing အကြံဉာဏ်နှင့် Promotion Post များ ရေးသားနိုင်ပါသည်။</li>
                <li><strong>Community ထိန်းသိမ်းရေး:</strong> Customer Community မှ Report တက်လာသော Post/Message များကို စစ်ဆေးဖျက်သိမ်းနိုင်ပါသည်။</li>
            </ul>
        </section>

    </main>

    <footer class="border-t border-stone-200 bg-white py-5 text-center text-xs text-stone-500">
        © <?php echo date('Y'); ?> <?php echo htmlspecialchars($shopName); ?> • <a href="admin.php" class="text-amber-700 font-bold hover:underline">Admin Dashboard သို့</a>
    </footer>

    <script>
        if (window.lucide) lucide.createIcons();
    </script>
</body>
</html>
