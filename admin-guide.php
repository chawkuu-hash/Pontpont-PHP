<?php
/**
 * Pont Pont Bag Shop (ပုံ့ပုံ့ အိတ်ဆိုင် - မန္တလေး)
 * Comprehensive Admin Dashboard User Guide Page (admin လမ်းညွှန် အသေးစိတ်)
 */

$shopName = 'Pont Pont Handbag Shop';
$shopNameMm = 'ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး (မန္တလေး)';
$phone1 = '09-963000502';
$phone2 = '09-750072752';
$baseUrl = 'https://pontpontbagshop.com';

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
$pdfVersion = file_exists(__DIR__ . '/PontPont_Admin_Guide.pdf') ? filemtime(__DIR__ . '/PontPont_Admin_Guide.pdf') : time();
?>
<!DOCTYPE html>
<html lang="my" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin အသုံးပြုနည်း လမ်းညွှန် (အသေးစိတ်) | <?php echo htmlspecialchars($shopName); ?></title>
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
        section[id] {
            scroll-margin-top: 5.5rem;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
            section { break-inside: avoid-page; box-shadow: none !important; border-color: #d6d3d1 !important; }
        }
    </style>
</head>
<body class="text-stone-800 antialiased min-h-screen flex flex-col">

    <!-- Top Sticky Header -->
    <header class="sticky top-0 z-30 bg-stone-900 text-white border-b border-stone-800 no-print">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <a href="admin.php" class="flex items-center gap-2.5 min-w-0">
                <img src="assets/images/pontpont_logo.jpg" alt="<?php echo htmlspecialchars($shopName); ?>" class="h-9 w-auto object-contain rounded-lg bg-white p-0.5">
                <div class="min-w-0">
                    <span class="font-extrabold text-sm sm:text-base text-amber-400 block truncate">Admin လမ်းညွှန် (အသေးစိတ်)</span>
                    <span class="text-[10px] text-stone-400 hidden sm:block truncate">Complete Admin Dashboard Manual</span>
                </div>
            </a>
            <div class="flex items-center gap-2 shrink-0">
                <a href="guide.php" class="hidden lg:inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-stone-800 hover:bg-stone-700 text-teal-300 text-xs font-bold border border-stone-700 transition">
                    <i data-lucide="book-open" class="w-4 h-4"></i>
                    <span>Customer လမ်းညွှန်</span>
                </a>
                <button type="button" onclick="window.print()" class="hidden md:inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-stone-800 hover:bg-stone-700 text-stone-200 text-xs font-bold border border-stone-700 transition">
                    <i data-lucide="printer" class="w-4 h-4 text-stone-300"></i>
                    <span>Print</span>
                </button>
                <a href="PontPont_Admin_Guide.pdf?v=<?php echo $pdfVersion; ?>" download="PontPont_Admin_Guide.pdf" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-sm transition">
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

    <!-- Main Container -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">

        <!-- Hero Banner -->
        <div class="rounded-3xl p-6 sm:p-8 text-white bg-gradient-to-br from-stone-900 via-stone-800 to-amber-950 shadow-lg flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="space-y-2 max-w-3xl">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-500/20 border border-amber-400/30 text-amber-300 text-[11px] font-bold">
                        <i data-lucide="shield-check" class="w-3.5 h-3.5"></i> Complete Admin User Manual
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-[11px] font-bold">
                        ကဏ္ဍ (၁၆) ခု အပြည့်အစုံ
                    </span>
                </div>
                <h1 class="text-xl sm:text-3xl font-extrabold text-amber-300 leading-snug">Admin Dashboard အသုံးပြုနည်း လမ်းညွှန်ချုပ်</h1>
                <p class="text-xs sm:text-sm text-stone-300 leading-relaxed">
                    <?php echo htmlspecialchars($shopNameMm); ?> ဝက်ဘ်ဆိုက်၏ အော်ဒါစစ်ဆေးခြင်း၊ ငွေလွှဲပြေစာ အတည်ပြုခြင်း၊ ကုန်ပစ္စည်းနှင့် အရောင်ခွဲပုံများ တင်ခြင်း၊ Backup/Restore၊ ဘဏ္ဍာရေးစာရင်းချုပ်၊ AI Chatbot (Messenger / Telegram / ManyChat / Make)၊ AI Marketing Studio နှင့် Community ထိန်းသိမ်းရေး လုပ်ဆောင်ချက်အားလုံးကို အဆင့်ဆင့် အသေးစိတ် ရှင်းလင်းဖော်ပြထားပါသည်။
                </p>
            </div>
            <div class="flex flex-wrap sm:flex-nowrap lg:flex-col gap-2.5 shrink-0 no-print">
                <a href="PontPont_Admin_Guide.pdf?v=<?php echo $pdfVersion; ?>" download="PontPont_Admin_Guide.pdf" class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-3 rounded-2xl bg-amber-500 hover:bg-amber-400 text-stone-950 text-xs font-extrabold shadow-md transition whitespace-nowrap">
                    <i data-lucide="download" class="w-4 h-4"></i>
                    <span>PDF လမ်းညွှန် ဒေါင်းလုဒ်ဆွဲမည်</span>
                </a>
                <a href="editphoto.php" class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-2xl bg-white/10 hover:bg-white/20 text-amber-200 border border-white/15 text-xs font-bold transition whitespace-nowrap">
                    <i data-lucide="scissors" class="w-4 h-4"></i>
                    <span>ပုံနောက်ခံဖြတ် Studio သို့</span>
                </a>
            </div>
        </div>

        <!-- Quick Jump Table of Contents -->
        <nav aria-label="မာတိကာ" class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-6 shadow-xs space-y-3 no-print">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 pb-2.5">
                <h2 class="text-sm sm:text-base font-extrabold text-stone-900 flex items-center gap-2">
                    <i data-lucide="list-tree" class="w-4 h-4 text-amber-600"></i>
                    <span>မာတိကာ — အမြန်သွားရန် (Quick Navigation)</span>
                </h2>
                <div class="flex items-center gap-2 text-[11px]">
                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold">Main + Sale Admin သုံးနိုင်သည်</span>
                    <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-900 border border-amber-300 font-bold">Main Admin သီးသန့်</span>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 text-xs font-bold">
                <a href="#sec-1" class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-amber-50 hover:text-amber-800 border border-stone-200/80 transition truncate">၁။ Login နှင့် Admin Roles</a>
                <a href="#sec-2" class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-amber-50 hover:text-amber-800 border border-stone-200/80 transition truncate">၂။ ခြုံငုံသုံးသပ်ချက် (Overview)</a>
                <a href="#sec-3" class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-amber-50 hover:text-amber-800 border border-stone-200/80 transition truncate">၃။ အော်ဒါ နှင့် ငွေလွှဲပြေစာ စစ်ဆေးခြင်း</a>
                <a href="#sec-4" class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-amber-50 hover:text-amber-800 border border-stone-200/80 transition truncate">၄။ စာရင်းချုပ် (Financial Reports)</a>
                <a href="#sec-5" class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-amber-50 hover:text-amber-800 border border-stone-200/80 transition truncate">၅။ ကုန်ပစ္စည်းများ နှင့် Backup/Restore</a>
                <a href="#sec-6" class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-amber-50 hover:text-amber-800 border border-stone-200/80 transition truncate">၆။ ယနေ့တင်သော Product Record</a>
                <a href="#sec-7" class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-amber-50 hover:text-amber-800 border border-stone-200/80 transition truncate">၇။ ပုံနောက်ခံဖြတ် Studio (editphoto)</a>
                <a href="#sec-8" class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-amber-50 hover:text-amber-800 border border-stone-200/80 transition truncate">၈။ Categories နှင့် News ကြေညာချက်</a>
                <a href="#sec-9" class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-amber-50 hover:text-amber-800 border border-stone-200/80 transition truncate">၉။ ကူပွန်များ နှင့် ငွေပေးချေမှုစနစ်</a>
                <a href="#sec-10" class="px-3 py-2 rounded-xl bg-amber-50/60 hover:bg-amber-100/70 text-amber-950 border border-amber-200 transition truncate">၁၀။ Users နှင့် Role သတ်မှတ်ခြင်း ★</a>
                <a href="#sec-11" class="px-3 py-2 rounded-xl bg-amber-50/60 hover:bg-amber-100/70 text-amber-950 border border-amber-200 transition truncate">၁၁။ ဆိုင် Theme နှင့် Settings ★</a>
                <a href="#sec-12" class="px-3 py-2 rounded-xl bg-amber-50/60 hover:bg-amber-100/70 text-amber-950 border border-amber-200 transition truncate">၁၂။ AI Chatbot &amp; Messenger/TG ★</a>
                <a href="#sec-13" class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-amber-50 hover:text-amber-800 border border-stone-200/80 transition truncate">၁၃။ AI Chat မှတ်တမ်း စစ်ဆေးခြင်း</a>
                <a href="#sec-14" class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-amber-50 hover:text-amber-800 border border-stone-200/80 transition truncate">၁၄။ AI Digital Marketing Studio</a>
                <a href="#sec-15" class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-amber-50 hover:text-amber-800 border border-stone-200/80 transition truncate">၁၅။ Community ထိန်းသိမ်းရေး</a>
                <a href="#sec-16" class="px-3 py-2 rounded-xl bg-stone-50 hover:bg-amber-50 hover:text-amber-800 border border-stone-200/80 transition truncate">၁၆။ နေ့စဉ် Checklist &amp; အဖြေရှာနည်း</a>
            </div>
        </nav>

        <!-- =============================================================== -->
        <!-- SECTION 1: LOGIN, NAVIGATION & ADMIN ROLES -->
        <!-- =============================================================== -->
        <section id="sec-1" class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-7 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-3">
                <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2">
                    <i data-lucide="key-round" class="w-5 h-5 text-amber-600 shrink-0"></i>
                    <span>၁။ Admin Dashboard ဝင်ရောက်နည်း၊ မီနူးဖွဲ့စည်းပုံ နှင့် Admin Roles</span>
                </h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold">Main + Sale Admin</span>
                    <a href="admin.php" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-bold transition">
                        <span>Admin Login သို့</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <div class="space-y-2.5">
                    <h3 class="font-extrabold text-stone-900 text-sm">၁.၁။ Admin Panel သို့ Login ဝင်ရောက်နည်း</h3>
                    <ol class="list-decimal pl-5 space-y-2">
                        <li>Browser တွင် <a href="admin.php" class="px-1.5 py-0.5 rounded bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-900 font-mono font-bold text-xs underline"><?php echo htmlspecialchars(rtrim($baseUrl, '/')); ?>/admin.php</a> သို့ တိုက်ရိုက်သွားပါ (သို့မဟုတ်) ဆိုင်မျက်နှာပြင်တွင် Admin အကောင့်ဝင်ထားပြီးသားဖြစ်ပါက ထိပ်ဘားရှိ <strong>Admin Dashboard</strong> ခလုတ်ကို နှိပ်ပါ။</li>
                        <li><strong>အီးမေးလ် သို့မဟုတ် ဖုန်းနံပါတ် (Email / Phone):</strong> Admin အဖြစ် သတ်မှတ်ထားသော <strong>Email</strong> (ဥပမာ <code class="px-1 rounded bg-stone-100 font-mono text-xs">admin@pontpont.com</code>) သို့မဟုတ် <strong>ဖုန်းနံပါတ်</strong> (<code class="px-1 rounded bg-stone-100 font-mono text-xs">09xxxxxxxxx</code>) ကို ရိုက်ထည့်ပါ။</li>
                        <li><strong>စကားဝှက် (Password):</strong> စကားဝှက် ရိုက်ထည့်ပြီး <span class="px-2 py-0.5 rounded bg-amber-600 text-white text-xs font-bold">အကောင့်ဝင်မည်</span> ကို နှိပ်ပါ။</li>
                        <li>အလုပ်ပြီးဆုံး၍ ထွက်လိုပါက ဘယ်ဘက် Sidebar အောက်ခြေရှိ <span class="px-2 py-0.5 rounded bg-red-50 text-red-700 border border-red-200 text-xs font-bold">အကောင့်ထွက်မည် (Logout)</span> ကို နှိပ်ပါ။</li>
                    </ol>
                </div>

                <div class="space-y-2.5">
                    <h3 class="font-extrabold text-stone-900 text-sm">၁.၂။ မျက်နှာပြင် အသုံးပြုပုံ (Navigation &amp; Top Bar)</h3>
                    <ul class="list-disc pl-5 space-y-2">
                        <li><strong>ဘယ်ဘက် Sidebar မီနူး:</strong> ကွန်ပျူတာတွင် ဘယ်ဘက်အခြမ်း၌ အမြဲပေါ်နေပြီး၊ ဖုန်း/Tablet တွင် အပေါ်ဘယ်ဘက်ရှိ <strong>☰ (Menu)</strong> ခလုတ်ကို နှိပ်၍ ဖွင့်နိုင်ပါသည်။</li>
                        <li><strong>အရေအတွက်ပြ Badge များ:</strong> <code class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-xs font-bold">Orders</code>၊ <code class="px-1.5 py-0.5 rounded bg-stone-100 text-xs font-bold">Products</code>၊ <code class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-900 text-xs font-bold">ယနေ့တင်သော Product</code> နှင့် <code class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 text-xs font-bold">Community Reports</code> တို့တွင် လက်ရှိအရေအတွက်ကို အလိုအလျောက် ပြသပေးပါသည်။</li>
                        <li><strong>Refresh ခလုတ်:</strong> အပေါ်ညာဘက်ထောင့်ရှိ <strong>Refresh</strong> ကို နှိပ်၍ အော်ဒါအသစ်နှင့် ဒေတာအသစ်များကို ချက်ချင်း ဆွဲယူနိုင်ပါသည်။</li>
                        <li><strong>View Shop:</strong> Customer များ မြင်ရသည့် စတိုးဆိုင် ပင်မစာမျက်နှာသို့ ချက်ချင်း သွားရောက်ကြည့်ရှုနိုင်ပါသည်။</li>
                    </ul>
                </div>
            </div>

            <!-- Role Comparison Table -->
            <div class="pt-2 space-y-2">
                <h3 class="font-extrabold text-stone-900 text-sm">၁.၃။ Admin အဆင့် (၂) မျိုးနှင့် လုပ်ပိုင်ခွင့် ကွာခြားချက် (Main Admin vs Sale Admin)</h3>
                <div class="overflow-x-auto rounded-2xl border border-stone-200">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-stone-100 text-stone-700 font-extrabold border-b border-stone-200">
                            <tr>
                                <th class="p-3">အခန်းကဏ္ဍ (Role)</th>
                                <th class="p-3">အသုံးပြုနိုင်သော မီနူးများ</th>
                                <th class="p-3">အထူး လုပ်ပိုင်ခွင့်နှင့် ကန့်သတ်ချက်များ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100 text-stone-700">
                            <tr class="bg-amber-50/30">
                                <td class="p-3 font-extrabold text-amber-900 whitespace-nowrap">Main Admin (<code class="font-mono">admin</code>)</td>
                                <td class="p-3">မီနူး <strong>(၁၆) ခုလုံး</strong> အပြည့်အဝ သုံးနိုင်သည်</td>
                                <td class="p-3">Users Role ပြောင်းခြင်း/ဖျက်ခြင်း၊ Store Theme ပြောင်းခြင်း၊ ဆိုင် Settings / SEO / Telegram ပြင်ခြင်း၊ AI Chatbot API Key &amp; Webhook ချိတ်ခြင်း၊ Chat မှတ်တမ်းဖျက်ခြင်း၊ Products Backup <strong>Replace All</strong> လုပ်ခြင်း အားလုံး ပြုလုပ်နိုင်သည်။</td>
                            </tr>
                            <tr>
                                <td class="p-3 font-extrabold text-sky-900 whitespace-nowrap">Sale Admin (<code class="font-mono">sale_admin</code>)</td>
                                <td class="p-3">အရောင်းနှင့် ပစ္စည်းစီမံမှု မီနူး <strong>(၁၂) ခု</strong> + <code class="font-mono">editphoto.php</code></td>
                                <td class="p-3">Overview, Orders, ပြေစာစစ်ခြင်း, Invoice, Reports, Products, ယနေ့ Record, Categories, News, AI Chat မှတ်တမ်း (ကြည့်ရန်), Coupons, Payments, AI Marketing Plan နှင့် Community ထိန်းသိမ်းရေးတို့ကို သုံးနိုင်သည်။ (<strong>Users, Theme, Settings, AI Chatbot ဆက်တင်</strong> ၄ ခုကို ဖျောက်ထားပါသည်။)</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- SECTION 2: OVERVIEW -->
        <!-- =============================================================== -->
        <section id="sec-2" class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-7 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-3">
                <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2">
                    <i data-lucide="layout-dashboard" class="w-5 h-5 text-amber-600 shrink-0"></i>
                    <span>၂။ ခြုံငုံသုံးသပ်ချက် (Overview) ကြည့်ရှုနည်း</span>
                </h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold">Main + Sale Admin</span>
                    <a href="admin.php?tab=overview" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-stone-900 hover:bg-black text-amber-300 text-[11px] font-bold transition">
                        <span>Overview သို့</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>
            <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li><strong>ထိပ်ဆုံး အနှစ်ချုပ် ကတ် (၄) ခု:</strong> <strong>စုစုပေါင်း အရောင်းရငွေ</strong> (Cancelled အော်ဒါများ မပါဝင်ပါ)၊ <strong>စုစုပေါင်း အော်ဒါအရေအတွက်</strong>၊ <strong>တင်ထားသော ပစ္စည်းအရေအတွက်</strong> နှင့် <strong>အကောင့်ဖွင့်ထားသူဦးရေ</strong> တို့ကို ချက်ချင်း ကြည့်ရှုနိုင်ပါသည်။</li>
                <li><strong>🌐 Website ဝင်ရောက်ကြည့်ရှုမှု (Web Traffic):</strong> ဝက်ဘ်ဆိုက်သို့ လာရောက်ကြည့်ရှုသူ လူဦးရေ (<strong>Unique Visitors</strong>) နှင့် စာမျက်နှာကြည့်ရှုမှု အကြိမ်ရေ (<strong>Page Views</strong>) ကို <em>ယနေ့ (Today)</em>၊ <em>၇ ရက်အတွင်း</em>၊ <em>ဒီလ (This Month)</em> နှင့် <em>စုစုပေါင်း (All-Time)</em> အဖြစ် နေ့စဉ် Bar Chart ဂရပ်နှင့်တကွ ဖော်ပြပေးပါသည်။</li>
                <li><strong>ဒီအပတ် / ဒီလ စာရင်းချုပ် ကတ်များ:</strong> ယခုရက်သတ္တပတ် နှင့် ယခုလအတွင်း ရောင်းရငွေနှင့် အော်ဒါအရေအတွက်ကို နှိုင်းယှဉ်ပြသထားပြီး အောက်ရှိ ခလုတ်မှ အသေးစိတ် <strong>Reports</strong> သို့ တိုက်ရိုက်သွားနိုင်ပါသည်။</li>
                <li><strong>လတ်တလော အော်ဒါများ:</strong> နောက်ဆုံး ဝင်ထားသော အော်ဒါများကို တစ်နေရာတည်းတွင် အမြန်စစ်ဆေးနိုင်ပါသည်။</li>
            </ul>
        </section>

        <!-- =============================================================== -->
        <!-- SECTION 3: ORDERS & PAYMENT SLIP VERIFICATION -->
        <!-- =============================================================== -->
        <section id="sec-3" class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-7 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-3">
                <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2">
                    <i data-lucide="shopping-bag" class="w-5 h-5 text-amber-600 shrink-0"></i>
                    <span>၃။ အော်ဒါများ စီမံခန့်ခွဲမှု နှင့် ငွေလွှဲပြေစာ စစ်ဆေးခြင်း (Orders &amp; Payment Slips)</span>
                </h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold">Main + Sale Admin</span>
                    <a href="admin.php?tab=orders" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-stone-900 hover:bg-black text-amber-300 text-[11px] font-bold transition">
                        <span>Orders သို့</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>

            <div class="space-y-3 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <h3 class="font-extrabold text-stone-900 text-sm">၃.၁။ အော်ဒါ ရှာဖွေခြင်းနှင့် အမျိုးအစားခွဲ စစ်ထုတ်ခြင်း (Filter &amp; Search)</h3>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>ထိပ်ဘားရှိ Filter Tab များဖြစ်သော <strong>အားလုံး</strong>၊ <strong>စစ်ဆေးဆဲ (Pending)</strong>၊ <strong class="text-blue-700">🧾 ပြေစာ စစ်ဆေးရန်</strong> (Slip စစ်ရန်ကျန်သော အော်ဒါများ)၊ <strong>🖼️ ပြေစာပါ အော်ဒါ</strong>၊ <strong>အတည်ပြုပြီး (Confirmed)</strong>၊ <strong>ဂိတ်တင်ပြီး (Shipped)</strong>၊ <strong>ရောက်ရှိပြီး (Delivered)</strong>၊ <strong class="text-emerald-700">✓ Complete Order (ပြီးစီးပြီး)</strong> နှင့် <strong>ပယ်ဖျက် (Cancelled)</strong> တို့ဖြင့် အမြန်စစ်ထုတ်နိုင်ပါသည်။</li>
                    <li>ညာဘက် Search အကွက်တွင် <strong>Order ID</strong> (ဥပမာ <code class="px-1 rounded bg-stone-100 font-mono text-xs">PP-...</code>)၊ <strong>ဝယ်ယူသူ ဖုန်းနံပါတ်</strong> သို့မဟုတ် <strong>Transaction Ref နံပါတ်</strong> ရိုက်ထည့်၍ ရှာဖွေနိုင်ပါသည်။</li>
                    <li>Order Card တစ်ခုချင်းစီရှိ <strong>「မှာယူထားသော ပစ္စည်းများ:」</strong> အကွက်တွင် မှာယူထားသည့် <strong>အိတ်ပုံ (Thumbnail)</strong>၊ <strong>Product ID Code</strong>၊ <strong>အရောင်</strong>၊ <strong>အရေအတွက်</strong> နှင့် <strong>ဈေးနှုန်း</strong> တို့ကို မှားယွင်းမှုမရှိစေရန် တိုက်ရိုက် မြင်တွေ့စစ်ဆေးနိုင်ပါသည်။</li>
                </ul>

                <h3 class="font-extrabold text-stone-900 text-sm pt-2">၃.၂။ ငွေလွှဲပြေစာ တိုက်ဆိုင်စစ်ဆေးနည်း အဆင့်ဆင့် (Payment Slip Verification)</h3>
                <ol class="list-decimal pl-5 space-y-2">
                    <li>စစ်ဆေးရန် ငွေလွှဲပြေစာအသစ် ရှိနေပါက အပြာရောင် သတိပေးဘား ပေါ်လာပါမည်။ Order Card ပေါ်ရှိ <span class="px-2 py-0.5 rounded bg-blue-600 text-white text-xs font-bold">ပြေစာ စစ်ဆေးမည်</span> ခလုတ်ကို နှိပ်ပါ။</li>
                    <li><strong>ဘယ်ဘက် ပြေစာပုံ ကြည့်ရှုသည့်အကွက်:</strong>
                        <ul class="list-disc pl-5 mt-1 space-y-1 text-stone-600">
                            <li>ပြေစာပုံပေါ် တစ်ချက်နှိပ်၍ (သို့မဟုတ် <strong>+ / -</strong> ခလုတ်ဖြင့်) <strong>Zoom အကြီးချဲ့</strong> စစ်ဆေးနိုင်ပြီး ပုံစောင်းနေပါက <strong>လှည့်မည် (Rotate 90°)</strong> ကို နှိပ်နိုင်ပါသည်။</li>
                            <li>Customer က Viber / Messenger မှ သီးသန့်ပို့လာသော ပြေစာပုံကို Admin က တွဲတင်ပေးလိုပါက <strong>「ပြေစာပုံ တွဲတင်မည် / ပုံလဲမည်」</strong> ခလုတ်ဖြင့် တင်ပေးနိုင်ပါသည်။</li>
                        </ul>
                    </li>
                    <li><strong>ညာဘက် ငွေပမာဏနှင့် Ref တိုက်ဆိုင်စစ်ဆေးခြင်း:</strong> <strong>စစ်ဆေးရမည့် ကျသင့်ငွေ ပမာဏ</strong> နှင့် <strong>Transaction Ref (နောက်ဆုံး ၆ လုံး)</strong> ကို မိမိ KPay / WavePay / Bank အကောင့်ထဲရှိ ငွေဝင်စာရင်းနှင့် တိုက်ဆိုင်စစ်ဆေးပါ။ လိုအပ်ပါက <em>စစ်ဆေးချက် မှတ်စု</em> ရေးမှတ်နိုင်ပါသည်။</li>
                    <li><strong>အတည်ပြုခလုတ် ရွေးချယ်နှိပ်ခြင်း:</strong>
                        <ul class="list-disc pl-5 mt-1 space-y-1 text-stone-600">
                            <li><span class="px-2 py-0.5 rounded bg-emerald-600 text-white text-xs font-bold">ပြေစာ မှန်ကန်သည် + Order အတည်ပြုမည် (Confirm)</span> — ပြေစာကို Verified မှတ်သားပြီး Order Status ကိုပါ တစ်ခါတည်း <strong>Confirmed</strong> သို့ ပြောင်းပေးပါသည်။</li>
                            <li><span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-300 text-xs font-bold">ပြေစာသာ အတည်ပြုမည်</span> — Order Status မပြောင်းသေးဘဲ ပြေစာမှန်ကန်ကြောင်းသာ မှတ်သားပါသည်။</li>
                            <li><span class="px-2 py-0.5 rounded bg-red-50 text-red-700 border border-red-200 text-xs font-bold">ပြေစာ ပယ်ချမည်</span> — ငွေမဝင်သေးပါက သို့မဟုတ် ပမာဏမကိုက်ညီပါက Rejected အဖြစ် သတ်မှတ်ပါသည်။</li>
                        </ul>
                    </li>
                </ol>

                <h3 class="font-extrabold text-stone-900 text-sm pt-2">၃.၃။ Order Status အဆင့်ဆင့် ပြောင်းလဲခြင်း နှင့် A4 ပြေစာ (Invoice) ထုတ်ခြင်း</h3>
                <ul class="list-disc pl-5 space-y-2">
                    <li><strong>Status လမ်းကြောင်း:</strong> <code class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 text-xs font-bold">Pending (စစ်ဆေးဆဲ)</code> → <code class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-800 text-xs font-bold">Confirmed (အတည်ပြုပြီး)</code> → <code class="px-1.5 py-0.5 rounded bg-purple-50 text-purple-800 text-xs font-bold">Shipped (ဂိတ်တင်ပြီး)</code> → <code class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-800 text-xs font-bold">Delivered (ရောက်ရှိပြီး)</code> → <code class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-800 text-xs font-bold">Completed (ပြီးစီးပြီး)</code> (ပယ်ဖျက်လိုပါက <code class="px-1.5 py-0.5 rounded bg-red-50 text-red-700 text-xs font-bold">Cancelled</code>)။ Status ပြောင်းတိုင်း Customer ၏ Profile Order မှတ်တမ်းတွင် အလိုအလျောက် Update ဖြစ်ပါသည်။</li>
                    <li><strong>🖨️ ပြေစာ ထုတ်မည် (Order Invoice):</strong> Order Card ပေါ်ရှိ <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-900 border border-amber-200 text-xs font-bold">🖨️ ပြေစာ ထုတ်မည်</span> ကို နှိပ်ပါက ဆိုင်ခွဲ (၃) ခုလုံး၏ လိပ်စာ၊ ဖုန်း၊ ဝယ်ယူသူအချက်အလက်၊ ပစ္စည်း ID Code / အရောင် / အရေအတွက် / လျှော့ဈေး / ပို့ဆောင်ခ အပြည့်အစုံပါသော A4 ပြေစာ ပွင့်လာပြီး <strong>ပုံနှိပ်မည် (Print / Save as PDF)</strong> ထုတ်ပေးနိုင်ပါသည်။</li>
                </ul>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- SECTION 4: FINANCIAL REPORTS -->
        <!-- =============================================================== -->
        <section id="sec-4" class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-7 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-3">
                <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2">
                    <i data-lucide="bar-chart-3" class="w-5 h-5 text-emerald-600 shrink-0"></i>
                    <span>၄။ အရောင်းနှင့် ဘဏ္ဍာရေး စာရင်းချုပ် (Financial Reports)</span>
                </h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold">Main + Sale Admin</span>
                    <a href="admin.php?tab=reports" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-stone-900 hover:bg-black text-amber-300 text-[11px] font-bold transition">
                        <span>Reports သို့</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>
            <ol class="list-decimal pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li><strong>ကာလ ရွေးချယ်ခြင်း:</strong> ထိပ်ဘားတွင် <strong>📅 အပတ်စဉ် စာရင်းချုပ်</strong>၊ <strong>🗓️ လစဉ် စာရင်းချုပ်</strong> သို့မဟုတ် <strong>📆 စိတ်ကြိုက်ရက်စွဲ</strong> (စတင်ရက် <code>မှ</code> – ပြီးဆုံးရက် <code>ထိ</code> ရွေး၍ <strong>စာရင်းတွက်မည်</strong> နှိပ်ပါ) တို့ကို လိုသလို ပြောင်းကြည့်နိုင်ပါသည်။</li>
                <li><strong>ဘဏ္ဍာရေး KPI (၄) ချက်:</strong> ကာလအတွင်း <strong>စုစုပေါင်း အရောင်းရငွေ</strong>၊ <strong>အတည်ပြု အောင်မြင်ရငွေ</strong> (ပို့ပြီး/အတည်ပြုပြီး အော်ဒါများ)၊ <strong>အောင်မြင်/ပယ်ဖျက် အော်ဒါအရေအတွက်</strong> နှင့် <strong>ပို့ဆောင်ခ + လျှော့ဈေး စုစုပေါင်း</strong> တို့ကို တွက်ချက်ပြသပေးပါသည်။</li>
                <li><strong>အသေးစိတ် ခွဲခြမ်းစိတ်ဖြာမှု:</strong> ဇယားအောက်တွင် <strong>ငွေပေးချေမှု နည်းလမ်းအလိုက် ရောင်းရငွေ</strong> (KPay, WavePay, COD စသည်) နှင့် <strong>ရောင်းအားအကောင်းဆုံး အိတ်များ (Top Selling Products)</strong> စာရင်းကို ကြည့်ရှုနိုင်ပါသည်။</li>
                <li><strong>Excel / CSV နှင့် A4 Print:</strong> <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-300 text-xs font-bold">Excel / CSV ထုတ်ယူမည်</span> ဖြင့် စာရင်းဖိုင် ဒေါင်းလုဒ်ဆွဲနိုင်ပြီး <span class="px-2 py-0.5 rounded bg-stone-900 text-amber-300 text-xs font-bold">Print စာရင်းချုပ်</span> ဖြင့် စာရင်းစစ်ဆေးသူနှင့် ဆိုင်ရှင် လက်မှတ်ထိုးရန် နေရာပါသော တရားဝင် A4 စာရင်းချုပ် ထုတ်ယူနိုင်ပါသည်။</li>
            </ol>
        </section>

        <!-- =============================================================== -->
        <!-- SECTION 5: PRODUCTS MANAGEMENT & BACKUP/RESTORE -->
        <!-- =============================================================== -->
        <section id="sec-5" class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-7 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-3">
                <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2">
                    <i data-lucide="package" class="w-5 h-5 text-amber-600 shrink-0"></i>
                    <span>၅။ ကုန်ပစ္စည်းများ စီမံခန့်ခွဲမှု (Products) နှင့် Full Backup / Restore</span>
                </h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold">Main + Sale Admin</span>
                    <a href="admin.php?tab=products" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-stone-900 hover:bg-black text-amber-300 text-[11px] font-bold transition">
                        <span>Products သို့</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>

            <div class="space-y-3 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <h3 class="font-extrabold text-stone-900 text-sm">၅.၁။ ပစ္စည်းအသစ် ထည့်သွင်းနည်း / ပြင်ဆင်နည်း အဆင့်ဆင့်</h3>
                <ol class="list-decimal pl-5 space-y-2">
                    <li>ညာဘက်အပေါ်ရှိ <span class="px-2 py-0.5 rounded bg-amber-600 text-white text-xs font-bold">+ ပစ္စည်းအသစ် ထည့်မည်</span> ခလုတ်ကို နှိပ်ပါ (ရှိပြီးသား ပစ္စည်းကို ပြင်လိုပါက ပစ္စည်းဘေးရှိ <strong>Edit</strong> ကို နှိပ်ပါ)။</li>
                    <li><strong>အခြေခံ အချက်အလက်:</strong> <strong>Product ID Code</strong> (ဥပမာ <code class="px-1 rounded bg-stone-100 font-mono text-xs">PP-001</code>)၊ <strong>အင်္ဂလိပ် အမည် (Name En) *</strong>၊ <strong>မြန်မာ အမည် (Name Mm) *</strong>၊ <strong>အမျိုးအစား (Category) *</strong> နှင့် <strong>ဈေးနှုန်း (Price MMK) *</strong> တို့ကို ဖြည့်ပါ။</li>
                    <li><strong>အထူး Checkbox (၃) မျိုး:</strong>
                        <ul class="list-disc pl-5 mt-1 space-y-1 text-stone-600">
                            <li><strong>Out of Stock (ပစ္စည်းပြတ်):</strong> ပစ္စည်းပြတ်နေပါက အမှန်ခြစ်ပါ (သို့မဟုတ် ပစ္စည်းစာရင်းပေါ်မှ တစ်ချက်နှိပ် ပြောင်းနိုင်သည်)။ Customer ဘက်တွင် ဝယ်ယူ၍ မရအောင် အလိုအလျောက် ပိတ်ပေးပါသည်။</li>
                            <li><strong>🔥 Promotion Item စာမျက်နှာတွင် ပြသမည်:</strong> အမှန်ခြစ်လိုက်ပါက <strong>🏷️ Promotion ဈေး (MMK)</strong> (မူလဈေးထက် လျှော့ဈေး) နှင့် <strong>📅 ကုန်ဆုံးမည့်ရက်</strong> ရွေးချယ်နိုင်ပါသည်။ သတ်မှတ်ရက် ကျော်လွန်သည်နှင့် Promotion စာမျက်နှာမှ အလိုအလျောက် ဖယ်ရှားပေးပါသည်။</li>
                            <li><strong>🙈 Hide Price (ဈေးနှုန်းဖျောက်မည်):</strong> ဈေးနှုန်းမပြဘဲ ဖုန်း/Chat မှ မေးမြန်းစေလိုသော အထူးအိတ်များအတွက် အမှန်ခြစ်ထားနိုင်ပါသည်။</li>
                        </ul>
                    </li>
                    <li><strong>🎨 အရောင်ခွဲများနှင့် အရောင်အလိုက် ID Code + ဓာတ်ပုံ ထည့်နည်း:</strong>
                        <ul class="list-disc pl-5 mt-1 space-y-1 text-stone-600">
                            <li>အသင့်ပါသော အရောင် Chip များကို နှိပ်၍ဖြစ်စေ၊ Color Picker ဖြင့် အရောင်ရွေး + အရောင်အမည် ရိုက်ထည့်ကာ <strong>+ အရောင်ထည့်မည်</strong> နှိပ်၍ဖြစ်စေ ရွေးချယ်နိုင်ပါသည်။</li>
                            <li><strong>အရေးကြီး စည်းမျဉ်း:</strong> အရောင် ရွေးချယ်ထားပါက အရောင်တစ်ခုချင်းစီအတွက် <strong>သီးသန့် ID Code (၁) ခု</strong> နှင့် <strong>ဓာတ်ပုံ (၁) ပုံစီ</strong> မဖြစ်မနေ တွဲထည့်ပေးရပါမည် (ဥပမာ အရောင် ၃ ရောင်ရွေးထားပါက ID Code ၃ ခု နှင့် ပုံ ၃ ပုံ စုံလင်မှ သိမ်းဆည်းနိုင်ပါမည်)။</li>
                        </ul>
                    </li>
                    <li><strong>ပင်မဓာတ်ပုံ နှင့် 🎬 Mouse-Over ဗီဒီယို:</strong> အရောင်ခွဲ မရွေးပါက <strong>Upload ပုံတင်မည်</strong> မှ ပင်မအိတ်ပုံ တင်ပါ။ Customer က အိတ်ပေါ် Mouse တင်/ထိလိုက်ချိန်တွင် Video ပြသလိုပါက <strong>Upload Video တင်မည်</strong> မှ MP4 / WEBM / MOV (အများဆုံး 25MB) တင်နိုင်ပါသည်။</li>
                    <li><strong>မြန်မာ ဖော်ပြချက် (Description Mm)</strong> ရေးသားပြီး <span class="px-2 py-0.5 rounded bg-amber-600 text-white text-xs font-bold">သိမ်းဆည်းမည်</span> ကို နှိပ်ပါ။</li>
                </ol>

                <h3 class="font-extrabold text-stone-900 text-sm pt-2">၅.၂။ Products Backup &amp; Restore စနစ် (ဒေတာ လုံခြုံရေး)</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200 space-y-1.5 text-xs">
                        <p class="font-extrabold text-emerald-950">📦 Backup ထုတ်ယူရန် ခလုတ် (၃) မျိုး</p>
                        <ul class="list-disc pl-4 space-y-1 text-emerald-900">
                            <li><strong>Full Backup (.zip):</strong> Excel (<code>.xlsx</code>) + မူရင်းအိတ်ပုံအားလုံး (<code>images/</code>) + Video အားလုံး (<code>videos/</code>) + JSON တို့ကို တစ်ပေါင်းတည်း ZIP ဖြင့် သိမ်းပေးသည် (အကြံပြုချက်)။</li>
                            <li><strong>Excel (.xlsx):</strong> ကုန်ပစ္စည်းစာရင်းဇယားကို Excel ဖြင့် ထုတ်ယူရန်။</li>
                            <li><strong>Backup (JSON):</strong> ဒေတာသီးသန့် အမြန် Backup ဆွဲရန်။</li>
                        </ul>
                    </div>
                    <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200 space-y-1.5 text-xs">
                        <p class="font-extrabold text-stone-900">♻️ Restore (.zip / .json) ပြန်တင်ရန် Mode (၂) မျိုး</p>
                        <ul class="list-disc pl-4 space-y-1 text-stone-700">
                            <li><strong>Merge &amp; Update (Recommended):</strong> လက်ရှိပစ္စည်းများ မပျက်ဘဲ ID တူလျှင် Update လုပ်ပြီး အသစ်များကို ထပ်ပေါင်းထည့်ပေးသည်။</li>
                            <li><strong>Replace All (Main Admin သီးသန့်):</strong> လက်ရှိ Products အားလုံးကို ဖျက်ပြီး Backup ဖိုင်အတိုင်း အစားထိုးပြန်ထည့်ပေးသည်။</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- SECTION 6: DAILY PRODUCT RECORDS -->
        <!-- =============================================================== -->
        <section id="sec-6" class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-7 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-3">
                <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2">
                    <i data-lucide="calendar-check" class="w-5 h-5 text-emerald-600 shrink-0"></i>
                    <span>၆။ ယနေ့တင်သော Product များ မှတ်တမ်း (Daily Product Upload &amp; Edit Record)</span>
                </h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold">Main + Sale Admin</span>
                    <a href="admin.php?tab=product-records" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-stone-900 hover:bg-black text-amber-300 text-[11px] font-bold transition">
                        <span>ယနေ့ Record သို့</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>
            <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li>နေ့စဉ် မည်သည့် Admin က မည်သည့်အိတ်များ အသစ်ထည့်ခဲ့သည်၊ ပုံတင်ခဲ့သည် သို့မဟုတ် ပြင်ဆင် (Edit) ခဲ့သည်ကို ရက်စွဲအလိုက် အသေးစိတ် စစ်ဆေးနိုင်သော မှတ်တမ်းစနစ် ဖြစ်ပါသည်။</li>
                <li>ထိပ်ပိုင်းတွင် <strong>ယနေ့တင်သော Product အရေအတွက်</strong>၊ <strong>အသစ် / Edit / ပုံတင်ပြီး အသေးစိတ်</strong>၊ <strong>Record ရှိသော ရက်ပေါင်း</strong> နှင့် <strong>စုစုပေါင်း Record</strong> တို့ကို ပြသထားပါသည်။</li>
                <li><strong>ရက်စွဲနှင့် အမျိုးအစား စစ်ထုတ်ခြင်း:</strong> <em>Date အလိုက် အားလုံး</em>၊ <em>ယနေ့ (Today)</em>၊ <em>မနေ့က (Yesterday)</em>၊ <em>၇ ရက်အတွင်း</em> သို့မဟုတ် Calendar မှ <strong>ရက်စွဲအတိအကျ</strong> ရွေးချယ်ကြည့်ရှုနိုင်ပြီး <code>အသစ်ထည့်ထားသော</code>၊ <code>Edit / ပုံတင်ထားသော</code>၊ <code>ပုံတင်ပြီးသားသာ</code> ဟူ၍ ခွဲထုတ်ရှာဖွေနိုင်ပါသည်။</li>
            </ul>
        </section>

        <!-- =============================================================== -->
        <!-- SECTION 7: BAG PHOTO EXTRACTOR STUDIO (editphoto.php) -->
        <!-- =============================================================== -->
        <section id="sec-7" class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-7 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-3">
                <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2">
                    <i data-lucide="scissors" class="w-5 h-5 text-amber-600 shrink-0"></i>
                    <span>၇။ အိတ်ပုံ နောက်ခံဖြတ် စတူဒီယို — Bag Photo Extractor (<code class="font-mono text-sm">/editphoto.php</code>)</span>
                </h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold">Main + Sale Admin</span>
                    <a href="editphoto.php" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-bold transition">
                        <span>Photo Studio ဖွင့်ရန်</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>
            <p class="text-xs sm:text-sm text-stone-700 leading-relaxed">
                Admin အကောင့် ဝင်ထားပြီး <a href="editphoto.php" class="text-amber-700 font-bold underline">/editphoto.php</a> သို့ သွားရောက်ကာ ရိုက်ကူးထားသော အိတ်ဓာတ်ပုံများမှ နောက်ခံရှုပ်ထွေးမှုများကို ဖယ်ရှားပြီး <strong>အိတ်သီးသန့် Transparent PNG</strong> အဖြစ် သန့်ရှင်းသပ်ရပ်စွာ ထုတ်ယူနိုင်ပါသည်-
            </p>
            <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li><strong>နည်းလမ်း (၁) Cloud AI Cutout:</strong> Google Gemini (AI Chatbot တွင် ထည့်ထားသော Gemini Key ကို တိုက်ရိုက်မျှဝေသုံးနိုင်သည်)၊ fal.ai EVF-SAM၊ Replicate Grounded-SAM သို့မဟုတ် remove.bg တို့ဖြင့် အိတ်နေရာကို အလိုအလျောက် ရှာဖွေဖြတ်ထုတ်ပေးပါသည်။</li>
                <li><strong>နည်းလမ်း (၂) Browser Free AI &amp; Brush ပြင်ဆင်ခြင်း:</strong> API Key မလိုဘဲ Browser AI ဖြင့် နောက်ခံဖြတ်နိုင်သည့်အပြင် Eraser / Restore စုတ်တံ (Brush) ဖြင့် အနားသတ်များကို စိတ်ကြိုက် ပြန်လည်ချောမွေ့အောင် ပြင်ဆင်ပြီး PNG ဒေါင်းလုဒ်ဆွဲ၍ Product ပုံအဖြစ် တင်နိုင်ပါသည်။</li>
            </ul>
        </section>

        <!-- =============================================================== -->
        <!-- SECTION 8: CATEGORIES & NEWS ANNOUNCEMENTS -->
        <!-- =============================================================== -->
        <section id="sec-8" class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-7 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-3">
                <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2">
                    <i data-lucide="tags" class="w-5 h-5 text-amber-600 shrink-0"></i>
                    <span>၈။ အမျိုးအစားများ (Categories) နှင့် ကြေညာချက်များ (News &amp; Announcements)</span>
                </h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold">Main + Sale Admin</span>
                    <a href="admin.php?tab=categories" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-stone-900 hover:bg-black text-amber-300 text-[11px] font-bold transition">
                        <span>Categories</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                    <a href="admin.php?tab=announcements" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-stone-900 hover:bg-black text-amber-300 text-[11px] font-bold transition">
                        <span>News</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <div class="space-y-2">
                    <h3 class="font-extrabold text-stone-900 text-sm">၈.၁။ အမျိုးအစားများ (Categories)</h3>
                    <ol class="list-decimal pl-5 space-y-1.5">
                        <li><span class="px-2 py-0.5 rounded bg-amber-600 text-white text-xs font-bold">+ အမျိုးအစားအသစ် ထည့်မည်</span> ကို နှိပ်ပါ။</li>
                        <li><strong>အင်္ဂလိပ် အမည် (Name En)</strong> (ဥပမာ <em>Travel &amp; Duffel Bags</em>) နှင့် <strong>မြန်မာ အမည် (Name Mm)</strong> (ဥပမာ <em>ခရီးဆောင်အိတ်ကြီးများ</em>) ဖြည့်၍ <strong>သိမ်းဆည်းမည်</strong> နှိပ်ပါ။</li>
                        <li>ရှိပြီးသား Category ကတ်များပေါ်တွင် ပစ္စည်းအရေအတွက် ပြသထားပြီး အမည်ပြန်ပြင်ခြင်း သို့မဟုတ် ဖျက်ခြင်း ပြုလုပ်နိုင်ပါသည် (မူလ Default Category ကိုမူ ဖျက်၍မရပါ)။</li>
                    </ol>
                </div>
                <div class="space-y-2">
                    <h3 class="font-extrabold text-stone-900 text-sm">၈.၂။ ကြေညာချက်များ (News Slideshow)</h3>
                    <ol class="list-decimal pl-5 space-y-1.5">
                        <li>Home Page ထိပ်ပိုင်း Slideshow တွင် ပြသရန် <strong>ခေါင်းစဉ် (Title)</strong> နှင့် <strong>Tag</strong> (<code>Promotion</code>, <code>New Arrival</code>, <code>Wholesale</code>, <code>Notice</code>) ရွေးပါ။</li>
                        <li><strong>အသေးစိတ် အကြောင်းအရာ</strong> ရေးပြီး <strong>ကြေညာချက် ဓာတ်ပုံ</strong> (Drag &amp; Drop ဖိုင်တင်ခြင်း သို့မဟုတ် URL) ထည့်ပါ။</li>
                        <li><span class="px-2 py-0.5 rounded bg-amber-600 text-white text-xs font-bold">ကြေညာချက် တင်မည်</span> ကို နှိပ်ပါ။ အောက်ဘက်စာရင်းမှ ကြေညာချက်ဟောင်းများကို အချိန်မရွေး ပြန်ဖျက်နိုင်ပါသည်။</li>
                    </ol>
                </div>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- SECTION 9: COUPONS & PAYMENT METHODS -->
        <!-- =============================================================== -->
        <section id="sec-9" class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-7 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-3">
                <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2">
                    <i data-lucide="credit-card" class="w-5 h-5 text-amber-600 shrink-0"></i>
                    <span>၉။ လျှော့ဈေး ကူပွန်များ (Coupons) နှင့် ငွေပေးချေမှု နည်းလမ်းများ (Payments)</span>
                </h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold">Main + Sale Admin</span>
                    <a href="admin.php?tab=coupons" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-stone-900 hover:bg-black text-amber-300 text-[11px] font-bold transition">
                        <span>Coupons</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                    <a href="admin.php?tab=payments" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-stone-900 hover:bg-black text-amber-300 text-[11px] font-bold transition">
                        <span>Payments</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <div class="space-y-2">
                    <h3 class="font-extrabold text-stone-900 text-sm">၉.၁။ လျှော့ဈေး ကူပွန်များ (Coupons)</h3>
                    <ul class="list-disc pl-5 space-y-1.5">
                        <li><span class="px-2 py-0.5 rounded bg-amber-600 text-white text-xs font-bold">+ ကူပွန်အသစ် ထည့်မည်</span> ကို နှိပ်၍ <strong>ကူပွန်ကုဒ်</strong> (ဥပမာ <code class="px-1 rounded bg-stone-100 font-mono text-xs">PONTPONT10</code>) ထည့်ပါ။</li>
                        <li><strong>အမျိုးအစား:</strong> <code>ရာခိုင်နှုန်း (%)</code> သို့မဟုတ် <code>ငွေပမာဏ (Ks)</code> ရွေးပြီး <strong>လျှော့ပေးနှုန်း</strong> ထည့်ပါ။</li>
                        <li><strong>အနည်းဆုံး ဝယ်ယူငွေ (Ks)</strong> နှင့် <strong>အသုံးပြုခွင့် အကြိမ် (Limit)</strong> (<code>0</code> = အကန့်အသတ်မရှိ) သတ်မှတ်၍ သိမ်းဆည်းနိုင်ပြီး မသုံးလိုတော့ပါက <strong>ဖျက်မည်</strong> နှိပ်နိုင်ပါသည်။</li>
                    </ul>
                </div>
                <div class="space-y-2">
                    <h3 class="font-extrabold text-stone-900 text-sm">၉.၂။ ငွေပေးချေမှု နည်းလမ်းများ (Payment Methods)</h3>
                    <ul class="list-disc pl-5 space-y-1.5">
                        <li><span class="px-2 py-0.5 rounded bg-amber-600 text-white text-xs font-bold">+ ငွေချေနည်းလမ်း အသစ်ထည့်မည်</span> မှ KPay, WavePay, CB/AYA/KBZ Bank, COD စသည်ဖြင့် ထည့်သွင်းပြင်ဆင်နိုင်ပါသည်။</li>
                        <li>အကောင့်ပိုင်ရှင်အမည်၊ ဖုန်း/ဘဏ်နံပါတ်၊ လမ်းညွှန်ချက်နှင့် <strong>ငွေလွှဲ QR Code ပုံ</strong> တင်ပေးနိုင်ပါသည်။</li>
                        <li><strong>「ပြေစာ Slip တင်ရန် လိုအပ်သည်」</strong> ကို အမှန်ခြစ်ထားပါက Customer ငွေရှင်းချိန်တွင် ပြေစာတင်ရန် တောင်းခံပေးပြီး <strong>「ဖွင့်ထားမည် (Active)」</strong> ဖြင့် အဖွင့်/အပိတ် ထိန်းချုပ်နိုင်ပါသည်။</li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- SECTION 10: USERS & ROLE MANAGEMENT (MAIN ADMIN ONLY) -->
        <!-- =============================================================== -->
        <section id="sec-10" class="bg-white rounded-3xl border border-amber-200 p-5 sm:p-7 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-3">
                <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2">
                    <i data-lucide="users" class="w-5 h-5 text-amber-600 shrink-0"></i>
                    <span>၁၀။ အသုံးပြုသူများ စီမံခြင်း နှင့် Admin Role သတ်မှတ်နည်း (Users)</span>
                </h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-300 text-[11px] font-extrabold">★ Main Admin သီးသန့်</span>
                    <a href="admin.php?tab=users" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-stone-900 hover:bg-black text-amber-300 text-[11px] font-bold transition">
                        <span>Users သို့</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>
            <ol class="list-decimal pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li><strong>အသုံးပြုသူများ (Users)</strong> မီနူးတွင် Website ၌ Sign Up လုပ်ထားသော အကောင့်အားလုံး၏ အမည်၊ Email၊ ဖုန်းနံပါတ်၊ မြို့နှင့် လက်ရှိ Role တို့ကို စစ်ဆေးနိုင်ပါသည်။</li>
                <li>ဝန်ထမ်းအသစ်အား Admin ခန့်အပ်လိုပါက ဦးစွာ Website တွင် ပုံမှန် Sign Up ဖွင့်စေပြီးနောက် ဤစာရင်းရှိ ၎င်းအကောင့်ဘေးမှ Dropdown တွင် <strong>Sale Admin</strong> (အရောင်းဝန်ထမ်း) သို့မဟုတ် <strong>Main Admin</strong> သို့ ပြောင်းလဲသတ်မှတ်ပေးနိုင်ပါသည်။</li>
                <li>Admin အဖြစ်မှ ပြန်ရုပ်သိမ်းလိုပါက <strong>Customer</strong> သို့ ပြန်ပြောင်းနိုင်သည် (သို့မဟုတ်) အကောင့်ကို <strong>Delete</strong> နှိပ်၍ ဖျက်သိမ်းနိုင်ပါသည်။ <em>(မှတ်ချက် - မိမိလက်ရှိ Login ဝင်ထားသော အကောင့်ကို မှားယွင်းမဖျက်မိစေရန် ကာကွယ်ပေးထားပါသည်။)</em></li>
            </ol>
        </section>

        <!-- =============================================================== -->
        <!-- SECTION 11: STORE THEME & SETTINGS (MAIN ADMIN ONLY) -->
        <!-- =============================================================== -->
        <section id="sec-11" class="bg-white rounded-3xl border border-amber-200 p-5 sm:p-7 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-3">
                <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2">
                    <i data-lucide="settings" class="w-5 h-5 text-amber-600 shrink-0"></i>
                    <span>၁၁။ ဆိုင် Theme ဒီဇိုင်း၊ ဆိုင် ဆက်တင်များ၊ Telegram Alert နှင့် SEO</span>
                </h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-300 text-[11px] font-extrabold">★ Main Admin သီးသန့်</span>
                    <a href="admin.php?tab=theme" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-stone-900 hover:bg-black text-amber-300 text-[11px] font-bold transition">
                        <span>Theme</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                    <a href="admin.php?tab=settings" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-stone-900 hover:bg-black text-amber-300 text-[11px] font-bold transition">
                        <span>Settings</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>

            <div class="space-y-3 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <h3 class="font-extrabold text-stone-900 text-sm">၁၁.၁။ ဆိုင် Theme ဒီဇိုင်း (၅) မျိုး ပြောင်းလဲခြင်း</h3>
                <p><strong>ဆိုင် Theme ဒီဇိုင်း</strong> မီနူးတွင် <strong>1. Classic Luxury Gold</strong> (ရွှေအိုရောင်)၊ <strong>2. Parisian Rose</strong> (ပန်းနုရောင်)၊ <strong>3. Modern Noir &amp; Emerald</strong> (အနက်နှင့် မြစိမ်းရောင်)၊ <strong>4. Christmas Winter Magic</strong> (ဆောင်းတွင်း ခရစ္စမတ်) နှင့် <strong>5. Charles &amp; Keith Editorial</strong> (Luxury Monochrome) တို့အနက် နှစ်သက်ရာကတ်ကို တစ်ချက်နှိပ်ရုံဖြင့် ဆိုင်တစ်ခုလုံး၏ ဒီဇိုင်း ချက်ချင်းပြောင်းလဲသွားပါမည်။</p>

                <h3 class="font-extrabold text-stone-900 text-sm pt-1">၁၁.၂။ ဆိုင် ဆက်တင်များ (Settings) ရှိ ကဏ္ဍခွဲ (၆) ခု</h3>
                <ul class="list-disc pl-5 space-y-2">
                    <li><strong>Branding, Logo &amp; Title Bar:</strong> Browser Title Bar၊ ဆိုင်ခေါင်းစဉ်ခွဲ (Subtitle)၊ ထိပ်ဆုံး အနက်ရောင်ဘားရှိ အသိပေးစာတန်း (Top Announcement) နှင့် ဆိုင် Logo ပုံ တင်ခြင်း။</li>
                    <li><strong>ဆက်သွယ်ရန် နှင့် Social Media:</strong> ဆိုင်အမည် (EN/MM)၊ <code>+ ဖုန်းနံပါတ် ထည့်မည်</code> နှင့် <code>+ Social Account ထည့်မည်</code> မှ Facebook, TikTok, Viber, Telegram လင့်ခ်များ ထည့်သွင်းခြင်း။</li>
                    <li><strong>Social Media BOX (Pop-up Contact Widget):</strong> Website တွင် ပေါ်မည့် ဆက်သွယ်ရန် Pop-up Box ဖွင့်/ပိတ်ခြင်း၊ Viber နံပါတ်များနှင့် Social Links များ (<code>Footer မှ ကူးယူမည်</code> ခလုတ်ပါရှိသည်) စီမံခြင်း။</li>
                    <li><strong>TikTok ဗီဒီယိုများ (Home Page Showcase):</strong> Home Page တွင် တိုက်ရိုက်ကြည့်ရှုနိုင်မည့် TikTok Video URL လင့်ခ်များ ထည့်သွင်းပြသခြင်း။</li>
                    <li><strong>🔔 Telegram အော်ဒါ အသိပေးစနစ် နှင့် Group Moderation:</strong> <code>@BotFather</code> မှ <strong>Bot Token</strong> နှင့် အသိပေးချက် လက်ခံမည့် <strong>Chat ID / Group ID</strong> များ (<code>+ Add ID</code> ဖြင့် အကောင့်/Group အများအပြား ထည့်နိုင်သည်) ထည့်သွင်းပြီး <strong>စမ်းသပ် ပေးပို့မည် (Test)</strong> ဖြင့် စစ်ဆေးနိုင်သည်။ Telegram Group အတွင်း <code>/ban</code>, <code>/unban</code>, <code>/mute</code>, <code>/unmute</code>, <code>/kick</code>, <code>/del</code>, <code>/pin</code> Command များ သုံးနိုင်သလို Dashboard မှလည်း တိုက်ရိုက် Ban / Mute / Kick ပြုလုပ်နိုင်ပါသည်။</li>
                    <li><strong>🔍 SEO ဆက်တင်များ:</strong> Google Search Preview ကို တိုက်ရိုက်ကြည့်ရှုရင်း Meta Title, Description, Keywords, Social Share ပုံ (OG Image 1200×630 px), Google Search Console နှင့် Facebook Domain Verification ကုဒ်များ ထည့်သွင်းနိုင်ပါသည်။</li>
                </ul>

                <div class="p-3.5 rounded-2xl bg-amber-50 border-l-4 border-amber-500 text-xs text-amber-950 font-medium">
                    <strong>အရေးကြီး သတိပြုရန်:</strong> Settings စာမျက်နှာတွင် အချက်အလက် ပြင်ဆင်ပြီးတိုင်း စာမျက်နှာ အောက်ဆုံးရှိ <strong>「💾 ဆက်တင်များ အားလုံး သိမ်းဆည်းမည်」</strong> ခလုတ်ကို မဖြစ်မနေ နှိပ်ပေးပါ။
                </div>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- SECTION 12: AI CHATBOT & OMNI-CHANNEL INTEGRATIONS -->
        <!-- =============================================================== -->
        <section id="sec-12" class="bg-white rounded-3xl border border-amber-200 p-5 sm:p-7 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-3">
                <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2">
                    <i data-lucide="bot" class="w-5 h-5 text-emerald-600 shrink-0"></i>
                    <span>၁၂။ AI Chatbot ဆက်တင်များ နှင့် Messenger / Telegram / ManyChat / Make ချိတ်ဆက်မှု</span>
                </h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-300 text-[11px] font-extrabold">★ Main Admin သီးသန့်</span>
                    <a href="admin.php?tab=chatbot" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-stone-900 hover:bg-black text-amber-300 text-[11px] font-bold transition">
                        <span>AI Chatbot သို့</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>

            <div class="space-y-3 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <ol class="list-decimal pl-5 space-y-2">
                    <li><strong>AI Provider နှင့် Model ရွေးချယ်ခြင်း:</strong> <strong>Google Gemini API</strong> (အကြံပြုချက်)၊ Amazon Bedrock၊ Groq၊ OpenAI၊ Built-in Rule Engine သို့မဟုတ် Custom API ရွေးပြီး API Key ထည့်ပါ။ <strong>Fetch Models</strong> ကို နှိပ်၍ မော်ဒယ်ရွေးချယ်ပြီး <strong>⚡ Test Key</strong> ဖြင့် ချိတ်ဆက်မှု စစ်ဆေးပါ။</li>
                    <li><strong>Bot အမည်၊ ကြိုဆိုစကား နှင့် System Prompt:</strong> Bot အမည်၊ ပထမဆုံး နှုတ်ဆက်စကားနှင့် ဆိုင်စည်းမျဉ်း/လိပ်စာများ ပါဝင်သော <strong>AI System Prompt</strong> ကို စိတ်ကြိုက်ပြင်ဆင်နိုင်ပြီး <strong>Live Test Chat</strong> အကွက်တွင် ချက်ချင်း စမ်းသပ်မေးမြန်းနိုင်ပါသည်။</li>
                    <li><strong>Multi-Channel Auto-Reply ချိတ်ဆက်မှု (၄) မျိုး:</strong>
                        <ul class="list-disc pl-5 mt-1.5 space-y-1.5 text-stone-600">
                            <li><strong>📱 Facebook Page Auto Messaging (Messenger):</strong> <code>Facebook Auto-Reply ဖွင့်မည်</code> ကို အမှန်ခြစ်ပြီး Meta Developer မှ <code>Page Access Token</code>, <code>Verify Token</code>, <code>App ID</code>, <code>App Secret</code> ထည့်ကာ <strong>ချိတ်ဆက်မှု စစ်ဆေးမည်</strong> နှိပ်ပါ။ Callback URL (<code>.../api/webhook_facebook.php</code>) ကို Meta Portal တွင် ထည့်သွင်းပြီးပါက Page Messenger မှ မေးသမျှကို အိတ်ပုံ Carousel ကတ်များနှင့်တကွ ၂၄ နာရီ Auto-Reply ပြန်ပေးပါသည်။</li>
                            <li><strong>✈️ Telegram Bot Auto Messaging:</strong> <code>Telegram AI Auto-Reply ဖွင့်မည်</code> ကို အမှန်ခြစ်ပြီး <strong>Webhook ချိတ်ဆက်မည်</strong> ခလုတ်ကို တစ်ချက်နှိပ်ရုံဖြင့် Telegram Bot သို့ Customer များ စာပို့မေးမြန်းသမျှကို AI က အိတ်ပုံ၊ ဈေးနှုန်းနှင့်တကွ အလိုအလျောက် ဖြေကြားပေးပါသည်။</li>
                            <li><strong>⚡ Make.com AI Webhook:</strong> Make.com HTTP POST Module မှ <code>/api/webhook_make.php</code> သို့ ချိတ်ဆက်မေးမြန်းနိုင်ပြီး <strong>Make.com Webhook စမ်းသပ်မည်</strong> ဖြင့် တိုက်ရိုက် စစ်ဆေးနိုင်ပါသည်။</li>
                            <li><strong>🤖 ManyChat AI Webhook:</strong> ManyChat External Request မှ <code>/api/webhook_manychat.php</code> သို့ ချိတ်ဆက်၍ Dynamic Content (<code>v2</code>) အိတ်ပုံ Gallery Card များဖြင့် Auto-Reply ပြန်ကြားနိုင်ပါသည်။</li>
                        </ul>
                    </li>
                    <li>ပြင်ဆင်ပြီးပါက အောက်ခြေရှိ <span class="px-2 py-0.5 rounded bg-emerald-600 text-white text-xs font-bold">💾 AI Chatbot ဆက်တင်များ သိမ်းဆည်းမည်</span> ခလုတ်ကို နှိပ်ပါ။</li>
                </ol>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- SECTION 13: AI CHAT HISTORY -->
        <!-- =============================================================== -->
        <section id="sec-13" class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-7 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-3">
                <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2">
                    <i data-lucide="message-square-text" class="w-5 h-5 text-sky-600 shrink-0"></i>
                    <span>၁၃။ AI Chat မှတ်တမ်း စစ်ဆေးခြင်း (AI Chat History)</span>
                </h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold">Main + Sale Admin</span>
                    <a href="admin.php?tab=chat-history" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-stone-900 hover:bg-black text-amber-300 text-[11px] font-bold transition">
                        <span>Chat မှတ်တမ်းသို့</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>
            <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li><strong>Channel အလိုက် စစ်ထုတ်ခြင်း:</strong> <code>🌐 Website Live Chat</code>၊ <code>💬 Facebook Messenger</code>၊ <code>🤖 ManyChat</code> နှင့် <code>✈️ Telegram Bot</code> တို့မှ Customer များ မေးမြန်းထားသမျှကို တစ်နေရာတည်းတွင် ခွဲခြားကြည့်ရှုနိုင်ပါသည်။</li>
                <li><strong>ရှာဖွေဖတ်ရှုခြင်း:</strong> User အမည်၊ Email သို့မဟုတ် မေးမြန်းထားသော စာသားဖြင့် ရှာဖွေပြီး ဘယ်ဘက်စာရင်းမှ User ကို နှိပ်ကာ ညာဘက်တွင် အပြန်အလှန် စကားပြောဆိုမှု အပြည့်အစုံကို စစ်ဆေးနိုင်ပါသည် (Main Admin သည် Session ဖျက်ခြင်းပါ ပြုလုပ်နိုင်သည်)။</li>
            </ul>
        </section>

        <!-- =============================================================== -->
        <!-- SECTION 14: AI DIGITAL MARKETING STUDIO -->
        <!-- =============================================================== -->
        <section id="sec-14" class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-7 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-3">
                <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2">
                    <i data-lucide="sparkles" class="w-5 h-5 text-fuchsia-600 shrink-0"></i>
                    <span>၁၄။ AI Digital Marketing Studio (Marketing Plan, AI Image &amp; Video)</span>
                </h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold">Main + Sale Admin</span>
                    <a href="admin.php?tab=marketing" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-fuchsia-700 hover:bg-fuchsia-800 text-white text-[11px] font-bold transition">
                        <span>Marketing Studio သို့</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>
            <p class="text-xs sm:text-sm text-stone-700 leading-relaxed">
                AI Chatbot တွင် ထည့်သွင်းထားသော <strong>Gemini API Key</strong> နှင့် ဆိုင်၏ <strong>Live Product / Price ဒေတာ</strong> များကို အသုံးပြု၍ အောက်ပါ Marketing Tools (၆) မျိုးကို ထုတ်ယူနိုင်ပါသည်-
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs text-stone-700">
                <div class="p-3.5 rounded-2xl bg-fuchsia-50/50 border border-fuchsia-200/80">
                    <p class="font-extrabold text-fuchsia-950">🎯 1. Full Marketing Plan</p>
                    <p class="mt-1">ရက် ၃၀ / ၁၄ / ၇ / ၃ ရက် Flash Sale အတွက် ရည်မှန်းချက်၊ Budget နှင့် Target Audience အလိုက် Campaign Plan အပြည့်အစုံ။</p>
                </div>
                <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200">
                    <p class="font-extrabold text-stone-900">📅 2. Content Calendar</p>
                    <p class="mt-1">Facebook, TikTok, Telegram အတွက် နေ့စဉ် တင်ရမည့် Post အစီအစဉ် ဇယား။</p>
                </div>
                <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200">
                    <p class="font-extrabold text-stone-900">✍️ 3. Ad Copy &amp; Captions</p>
                    <p class="mt-1">ဆွဲဆောင်မှုရှိသော Facebook ကြော်ငြာစာသားနှင့် TikTok Video Script (၃) မျိုး။</p>
                </div>
                <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200">
                    <p class="font-extrabold text-stone-900">🎁 4. Promo &amp; Sales Boost</p>
                    <p class="mt-1">Bundle တွဲရောင်းနည်း၊ လက်ကား (Wholesale) နှင့် Stock ရှင်း ရောင်းအားမြှင့် နည်းဗျူဟာ။</p>
                </div>
                <div class="p-3.5 rounded-2xl bg-indigo-50/50 border border-indigo-200/80">
                    <p class="font-extrabold text-indigo-950">🖼️ 5. AI Image Studio</p>
                    <p class="mt-1">ဆိုင်ရှိ အိတ်ပုံအစစ်ကို Reference ယူ၍ (Product Photo Fusion) Luxury Studio / Lifestyle / Promo Poster ပုံများ (1:1, 4:5, 9:16, 16:9) ဖန်တီးခြင်း။</p>
                </div>
                <div class="p-3.5 rounded-2xl bg-indigo-50/50 border border-indigo-200/80">
                    <p class="font-extrabold text-indigo-950">🎬 6. AI Video Studio (Veo)</p>
                    <p class="mt-1">TikTok / Reels / Story အတွက် ၅ စက္ကန့် သို့မဟုတ် ၈ စက္ကန့် ကြော်ငြာ Video Clip များ ဖန်တီးခြင်း။</p>
                </div>
            </div>
            <p class="text-xs text-stone-600">
                ထုတ်ယူပြီးသော စာသားများကို <strong>📋 Copy</strong> ကူးယူခြင်း၊ <strong>⬇️ Download (.md)</strong> ဆွဲခြင်းနှင့် အောက်ခြေရှိ <strong>Media Gallery</strong> နှင့် <strong>သိမ်းဆည်းထားသော Marketing Plan မှတ်တမ်းများ</strong> တွင် အချိန်မရွေး ပြန်ကြည့်နိုင်ပါသည်။
            </p>
        </section>

        <!-- =============================================================== -->
        <!-- SECTION 15: COMMUNITY MODERATION -->
        <!-- =============================================================== -->
        <section id="sec-15" class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-7 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-3">
                <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2">
                    <i data-lucide="shield-alert" class="w-5 h-5 text-purple-600 shrink-0"></i>
                    <span>၁၅။ Community ထိန်းသိမ်းရေး (Community Moderation)</span>
                </h2>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold">Main + Sale Admin</span>
                    <a href="admin.php?tab=community" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-stone-900 hover:bg-black text-amber-300 text-[11px] font-bold transition">
                        <span>Moderation သို့</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                    <a href="community.php" class="no-print inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-purple-100 hover:bg-purple-200 text-purple-900 text-[11px] font-bold transition">
                        <span>Community</span><i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>
            <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <li><strong>Community စည်းကမ်း ဆက်တင်များ:</strong> Community Social Network ကို ဖွင့်/ပိတ်ခြင်း၊ Customer များ Group Chat အသစ် ဖန်တီးခွင့် ပေး/မပေး သတ်မှတ်ခြင်းနှင့် <strong>တားမြစ်စကားလုံးများ (Blocked Words)</strong> ထည့်သွင်း၍ ရိုင်းစိုင်းသော/Spam မက်ဆေ့ချ်များကို အလိုအလျောက် တားဆီးခြင်းများ ပြုလုပ်ပြီး <strong>💾 Community ဆက်တင် သိမ်းဆည်းမည်</strong> ကို နှိပ်ပါ။</li>
                <li><strong>တိုင်ကြားချက်များ (User Reports):</strong> Customer အချင်းချင်း Report တင်ထားသော မက်ဆေ့ချ်များနှင့် အသုံးပြုသူများကို စစ်ဆေးအရေးယူနိုင်ပါသည်။</li>
                <li><strong>Ban / Mute / Message ဖျက်ခြင်း:</strong> စည်းကမ်းဖောက်ဖျက်သူကို အမည် သို့မဟုတ် Email ဖြင့် ရှာဖွေ၍ <strong>Ban / Mute / Unban</strong> ပြုလုပ်နိုင်သလို နောက်ဆုံး Group Chat မက်ဆေ့ချ်များကိုလည်း တိုက်ရိုက် ဖျက်သိမ်းနိုင်ပါသည်။</li>
            </ul>
        </section>

        <!-- =============================================================== -->
        <!-- SECTION 16: DAILY CHECKLIST & TROUBLESHOOTING -->
        <!-- =============================================================== -->
        <section id="sec-16" class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-7 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-3">
                <h2 class="text-base sm:text-lg font-extrabold text-amber-800 flex items-center gap-2">
                    <i data-lucide="check-check" class="w-5 h-5 text-emerald-600 shrink-0"></i>
                    <span>၁၆။ နေ့စဉ် လုပ်ငန်းခွင် Checklist နှင့် အဖြစ်များသော ပြဿနာ ဖြေရှင်းနည်းများ</span>
                </h2>
                <span class="px-2.5 py-0.5 rounded-full bg-stone-100 text-stone-700 border border-stone-200 text-[11px] font-bold">အကြံပြုချက်</span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 text-xs sm:text-sm text-stone-700 leading-relaxed">
                <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200 space-y-2">
                    <h3 class="font-extrabold text-stone-900 text-sm">✅ နေ့စဉ် / အပတ်စဉ် Admin စစ်ဆေးရန် Checklist</h3>
                    <ol class="list-decimal pl-5 space-y-1.5 text-xs">
                        <li><strong>မနက်ဆိုင်ဖွင့်ချိန်:</strong> <code>Orders</code> → <code>🧾 ပြေစာ စစ်ဆေးရန်</code> နှင့် <code>Pending</code> အော်ဒါများကို စစ်ဆေးအတည်ပြုပြီး Invoice ထုတ်ခြင်း။</li>
                        <li><strong>ကားဂိတ်/Delivery ပို့ပြီးချိန်:</strong> ပို့ပြီးသော အော်ဒါများကို <code>Shipped</code> → <code>Delivered</code> → <code>Completed</code> အဆင့်ဆင့် ပြောင်းပေးခြင်း။</li>
                        <li><strong>ပစ္စည်းအသစ်/လက်ကျန် စစ်ချိန်:</strong> ရောင်းကုန်သွားသော အိတ်များကို <code>Out of Stock</code> ချက်ချင်းပိတ်ခြင်းနှင့် <code>ယနေ့တင်သော Record</code> တွင် ပြန်စစ်ခြင်း။</li>
                        <li><strong>Customer မေးခွန်းနှင့် Community:</strong> <code>AI Chat မှတ်တမ်း</code> နှင့် <code>Community ထိန်းသိမ်းရေး</code> ရှိ Report များကို စစ်ဆေးခြင်း။</li>
                        <li><strong>အပတ်စဉ် စာရင်းပိတ်ချိန်:</strong> <code>Reports</code> မှ အပတ်စဉ် စာရင်းချုပ် CSV/Print ထုတ်ခြင်းနှင့် <code>Products</code> → <strong>Full Backup (.zip)</strong> ဒေါင်းလုဒ်ဆွဲ သိမ်းဆည်းထားခြင်း။</li>
                    </ol>
                </div>

                <div class="p-4 rounded-2xl bg-amber-50/50 border border-amber-200/80 space-y-2">
                    <h3 class="font-extrabold text-amber-950 text-sm">🛠️ အဖြစ်များသော ပြဿနာများနှင့် ဖြေရှင်းနည်း</h3>
                    <ul class="list-disc pl-5 space-y-1.5 text-xs text-stone-700">
                        <li><strong>Admin Login ဝင်မရခြင်း:</strong> ၎င်းအကောင့်သည် <code>Main Admin</code> သို့မဟုတ် <code>Sale Admin</code> Role သတ်မှတ်ထားပြီးသား ဟုတ်/မဟုတ် Main Admin ထံတွင် စစ်ဆေးပါ။ Email သို့မဟုတ် Phone Number နှစ်မျိုးလုံးဖြင့် ဝင်နိုင်ပါသည်။</li>
                        <li><strong>Product အရောင်ရွေးပြီး သိမ်းမရခြင်း:</strong> ရွေးထားသော အရောင်တစ်ခုချင်းစီအတွက် <strong>ID Code (၁) ခု</strong> နှင့် <strong>ဓာတ်ပုံ (၁) ပုံစီ</strong> အပြည့်အစုံ ထည့်ထားခြင်း ရှိ/မရှိ စစ်ဆေးပါ။</li>
                        <li><strong>Settings / Chatbot ပြင်ပြီး မပြောင်းလဲခြင်း:</strong> စာမျက်နှာ အောက်ဆုံးရှိ <strong>သိမ်းဆည်းမည် (Save)</strong> ခလုတ်ကို နှိပ်ရန် မမေ့ပါနှင့်။</li>
                        <li><strong>Users / Settings မီနူး မပေါ်ခြင်း:</strong> <code>Sale Admin</code> အကောင့်ဖြင့် ဝင်ထားပါက လုံခြုံရေးအရ ၎င်းမီနူး (၄) ခုကို ဖျောက်ထားပါသည်။ <code>Main Admin</code> အကောင့်ဖြင့် ဝင်ရောက်ပါ။</li>
                    </ul>
                </div>
            </div>
        </section>

    </main>

    <footer class="border-t border-stone-200 bg-white py-5 px-4 text-center text-xs text-stone-500 no-print space-y-2">
        <div class="flex flex-wrap items-center justify-center gap-3 font-bold">
            <a href="admin.php" class="text-amber-700 hover:underline">Admin Dashboard</a>
            <span class="text-stone-300">•</span>
            <a href="editphoto.php" class="text-amber-700 hover:underline">ပုံနောက်ခံဖြတ် Studio</a>
            <span class="text-stone-300">•</span>
            <a href="PontPont_Admin_Guide.pdf?v=<?php echo $pdfVersion; ?>" download="PontPont_Admin_Guide.pdf" class="text-teal-700 hover:underline">Admin Guide PDF</a>
            <span class="text-stone-300">•</span>
            <a href="guide.php" class="text-teal-700 hover:underline">Customer လမ်းညွှန်</a>
            <span class="text-stone-300">•</span>
            <a href="index.php" class="text-stone-700 hover:underline">စတိုးဆိုင် ပင်မစာမျက်နှာ</a>
        </div>
        <div>© <?php echo date('Y'); ?> <?php echo htmlspecialchars($shopName); ?> (<?php echo htmlspecialchars($phone1); ?>, <?php echo htmlspecialchars($phone2); ?>)</div>
    </footer>

    <script>
        if (window.lucide) lucide.createIcons();
    </script>
</body>
</html>
