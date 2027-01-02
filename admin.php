<?php
/**
 * Pont Pont Handbag Shop - Standalone Admin Dashboard
 * (ပုံ့ပုံ့ အိတ်ဆိုင် - သီးသန့် စီမံခန့်ခွဲမှု စာမျက်နှာ)
 */
require_once __DIR__ . '/config/db.php';
?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/jpeg" href="assets/images/pontpont_logo.jpg">
    <title>Admin Dashboard - ပုံ့ပုံ့ အိတ်ဆိုင် (Pont Pont Shop)</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Padauk:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/admin.css?v=<?php echo filemtime(__DIR__ . '/assets/css/admin.css'); ?>">
</head>
<body class="bg-stone-100 text-stone-900 min-h-screen flex flex-col md:flex-row antialiased overflow-x-hidden">

    <!-- =================================================================== -->
    <!-- LOGIN SCREEN (Shown if not logged in as Admin) -->
    <!-- =================================================================== -->
    <div id="loginScreen" class="fixed inset-0 z-50 bg-stone-900/90 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl border border-stone-200 text-center">
            <div class="w-14 h-14 rounded-2xl bg-stone-900 text-amber-400 flex items-center justify-center mx-auto mb-4 shadow-lg shadow-amber-500/10">
                <i data-lucide="shield-check" class="w-8 h-8"></i>
            </div>
            <h2 class="text-xl font-black text-stone-900">Admin Dashboard</h2>
            <p class="text-xs text-stone-500 mt-1 mb-6">ပုံ့ပုံ့ အိတ်ဆိုင် စီမံခန့်ခွဲမှုစနစ်သို့ ဝင်ရောက်ရန်</p>

            <div id="loginError" class="hidden mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold text-left"></div>

            <form onsubmit="handleAdminLogin(event)" class="space-y-4 text-left">
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">အီးမေးလ် သို့မဟုတ် ဖုန်းနံပါတ် (Email / Phone)</label>
                    <input type="text" id="loginEmail" required placeholder="admin@pontpont.com / 09xxxxxxxxx" autocomplete="username" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">စကားဝှက် (Password)</label>
                    <input type="password" id="loginPassword" required placeholder="••••••••" autocomplete="current-password" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <button type="submit" id="loginSubmitBtn" class="w-full py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-sm shadow-lg shadow-amber-600/30 transition flex items-center justify-center gap-2">
                    <i data-lucide="log-in" class="w-4 h-4"></i>
                    <span>အကောင့်ဝင်မည်</span>
                </button>
            </form>

            <div class="mt-6 pt-4 border-t border-stone-100 flex items-center justify-between text-xs gap-2">
                <a href="index.php" class="text-stone-500 hover:text-stone-900 flex items-center gap-1 font-semibold">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> စတိုးဆိုင်သို့
                </a>
                <a href="admin-guide.php" class="text-teal-700 hover:text-teal-800 flex items-center gap-1 font-bold">
                    <i data-lucide="book-open" class="w-3.5 h-3.5"></i> admin လမ်းညွှန်
                </a>
            </div>
        </div>
    </div>

    <!-- Mobile Sidebar Backdrop -->
    <div id="adminSidebarBackdrop" onclick="toggleAdminSidebar(false)" class="fixed inset-0 z-30 bg-black/60 backdrop-blur-xs hidden md:hidden"></div>

    <!-- =================================================================== -->
    <!-- SIDEBAR NAVIGATION -->
    <!-- =================================================================== -->
    <aside id="adminSidebar" class="fixed inset-y-0 left-0 z-40 w-72 -translate-x-full md:translate-x-0 md:static md:w-64 bg-stone-900 text-stone-300 flex-shrink-0 flex flex-col justify-between border-r border-stone-800 transition-transform duration-200 ease-out overflow-y-auto">
        <div>
            <!-- Brand -->
            <div class="p-4 sm:p-5 border-b border-stone-800 flex items-center justify-between gap-2">
                <a href="admin.php" class="flex flex-col gap-1.5 flex-1 min-w-0 mr-1">
                    <div class="bg-white rounded-xl p-1.5 shadow-xs flex items-center justify-center">
                        <img id="adminBrandBannerImg" src="assets/images/pontpont_logo.jpg" alt="Pont Pont Admin" class="h-8 w-auto max-w-full object-contain">
                    </div>
                    <div class="flex items-center justify-between px-0.5">
                        <span id="adminBrandTitle" class="text-xs font-bold text-stone-300">Admin Panel</span>
                        <span id="adminBrandSubtitle" class="text-[10px] text-amber-400 font-medium">မန္တလေး</span>
                    </div>
                </a>
                <a href="index.php" title="စတိုးဆိုင် ကြည့်မည်" class="p-2 rounded-lg bg-stone-800 hover:bg-stone-700 text-stone-300 transition shrink-0">
                    <i data-lucide="external-link" class="w-4 h-4"></i>
                </a>
                <button type="button" onclick="toggleAdminSidebar(false)" title="မီနူးပိတ်မည်" class="md:hidden p-2 rounded-lg bg-stone-800 hover:bg-stone-700 text-stone-300 transition shrink-0">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Current Admin User Badge -->
            <div class="px-4 py-3 mx-3 my-3 rounded-2xl bg-stone-800/80 border border-stone-700/60 flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-amber-500/20 text-amber-400 flex items-center justify-center font-bold text-xs">
                    <i data-lucide="user-check" class="w-4 h-4"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-1.5">
                        <p id="adminUserName" class="text-xs font-bold text-white truncate">မပုံ့ (Admin)</p>
                        <span id="adminUserRoleBadge" class="px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-300 text-[9px] font-extrabold whitespace-nowrap">Main Admin</span>
                    </div>
                    <p id="adminUserEmail" class="text-[10px] text-stone-400 truncate">admin@pontpont.com</p>
                </div>
            </div>

            <!-- Nav Links -->
            <nav class="p-3 space-y-1 text-xs font-bold">
                <button onclick="switchTab('overview')" id="nav-overview" class="nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition bg-amber-600 text-white">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                    <span>ခြုံငုံသုံးသပ်ချက် (Overview)</span>
                </button>
                <button onclick="switchTab('orders')" id="nav-orders" class="nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition text-stone-400 hover:bg-stone-800 hover:text-white">
                    <div class="flex items-center gap-3">
                        <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                        <span>အော်ဒါများ (Orders)</span>
                    </div>
                    <span id="badgeOrdersCount" class="bg-amber-500 text-stone-900 text-[10px] px-2 py-0.5 rounded-full font-extrabold">0</span>
                </button>
                <button onclick="switchTab('reports')" id="nav-reports" class="nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition text-stone-400 hover:bg-stone-800 hover:text-white">
                    <div class="flex items-center gap-3">
                        <i data-lucide="bar-chart-3" class="w-4 h-4 text-emerald-400"></i>
                        <span>စာရင်းချုပ် (Reports)</span>
                    </div>
                    <span class="bg-emerald-950 text-emerald-400 border border-emerald-800 text-[10px] px-2 py-0.5 rounded-full font-bold">အပတ်စဉ်/လစဉ်</span>
                </button>
                <button onclick="switchTab('products')" id="nav-products" class="nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition text-stone-400 hover:bg-stone-800 hover:text-white">
                    <div class="flex items-center gap-3">
                        <i data-lucide="package" class="w-4 h-4"></i>
                        <span>ပစ္စည်းများ (Products)</span>
                    </div>
                    <span id="badgeProductsCount" class="bg-stone-800 text-stone-300 text-[10px] px-2 py-0.5 rounded-full font-bold">0</span>
                </button>
                <button onclick="switchTab('product-records')" id="nav-product-records" class="nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition text-stone-400 hover:bg-stone-800 hover:text-white">
                    <div class="flex items-center gap-3 min-w-0">
                        <i data-lucide="calendar-check" class="w-4 h-4 text-emerald-400 shrink-0"></i>
                        <span class="truncate">ယနေ့တင်သော Product များ (Record)</span>
                    </div>
                    <span id="badgeTodayProductsCount" class="bg-emerald-950 text-emerald-300 border border-emerald-800 text-[10px] px-2 py-0.5 rounded-full font-extrabold shrink-0">0</span>
                </button>
                <button onclick="switchTab('categories')" id="nav-categories" class="nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition text-stone-400 hover:bg-stone-800 hover:text-white">
                    <div class="flex items-center gap-3">
                        <i data-lucide="tags" class="w-4 h-4"></i>
                        <span>အမျိုးအစားများ (Categories)</span>
                    </div>
                    <span id="badgeCategoriesCount" class="bg-stone-800 text-stone-300 text-[10px] px-2 py-0.5 rounded-full font-bold">0</span>
                </button>
                <button onclick="switchTab('announcements')" id="nav-announcements" class="nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition text-stone-400 hover:bg-stone-800 hover:text-white">
                    <i data-lucide="megaphone" class="w-4 h-4"></i>
                    <span>ကြေညာချက်များ (News)</span>
                </button>
                <button onclick="switchTab('chat-history')" id="nav-chat-history" class="nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition text-stone-400 hover:bg-stone-800 hover:text-white">
                    <div class="flex items-center gap-3">
                        <i data-lucide="message-square-text" class="w-4 h-4 text-sky-400"></i>
                        <span>AI Chat မှတ်တမ်း</span>
                    </div>
                    <span id="badgeChatSessionsCount" class="bg-stone-800 text-stone-300 text-[10px] px-2 py-0.5 rounded-full font-bold">0</span>
                </button>
                <button onclick="switchTab('users')" id="nav-users" class="nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition text-stone-400 hover:bg-stone-800 hover:text-white">
                    <i data-lucide="users" class="w-4 h-4"></i>
                    <span>အသုံးပြုသူများ (Users)</span>
                </button>
                <button onclick="switchTab('coupons')" id="nav-coupons" class="nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition text-stone-400 hover:bg-stone-800 hover:text-white">
                    <div class="flex items-center gap-3">
                        <i data-lucide="ticket" class="w-4 h-4"></i>
                        <span>ကူပွန်များ (Coupons)</span>
                    </div>
                    <span id="badgeCouponsCount" class="bg-stone-800 text-stone-300 text-[10px] px-2 py-0.5 rounded-full font-bold">0</span>
                </button>
                <button onclick="switchTab('payments')" id="nav-payments" class="nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition text-stone-400 hover:bg-stone-800 hover:text-white">
                    <div class="flex items-center gap-3">
                        <i data-lucide="credit-card" class="w-4 h-4 text-amber-400"></i>
                        <span>ငွေပေးချေမှု နည်းလမ်းများ</span>
                    </div>
                    <span id="badgePaymentsCount" class="bg-stone-800 text-stone-300 text-[10px] px-2 py-0.5 rounded-full font-bold">0</span>
                </button>
                <button onclick="switchTab('theme')" id="nav-theme" class="nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition text-stone-400 hover:bg-stone-800 hover:text-white">
                    <i data-lucide="palette" class="w-4 h-4"></i>
                    <span>ဆိုင် Theme ဒီဇိုင်း</span>
                </button>
                <button onclick="switchTab('settings')" id="nav-settings" class="nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition text-stone-400 hover:bg-stone-800 hover:text-white">
                    <i data-lucide="settings" class="w-4 h-4"></i>
                    <span>ဆိုင် ဆက်တင်များ (Settings)</span>
                </button>
                <button onclick="switchTab('chatbot')" id="nav-chatbot" class="nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition text-stone-400 hover:bg-stone-800 hover:text-white">
                    <div class="flex items-center gap-3">
                        <i data-lucide="bot" class="w-4 h-4 text-emerald-400"></i>
                        <span>AI Chatbot ဆက်တင်များ</span>
                    </div>
                    <span id="badgeChatbotStatus" class="bg-emerald-950 text-emerald-400 border border-emerald-800 text-[10px] px-2 py-0.5 rounded-full font-bold">Active</span>
                </button>
                <button onclick="switchTab('marketing')" id="nav-marketing" class="nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition text-stone-400 hover:bg-stone-800 hover:text-white">
                    <div class="flex items-center gap-3">
                        <i data-lucide="sparkles" class="w-4 h-4 text-fuchsia-400"></i>
                        <span>AI Marketing Plan</span>
                    </div>
                    <span class="bg-fuchsia-950 text-fuchsia-300 border border-fuchsia-800 text-[10px] px-2 py-0.5 rounded-full font-bold">Gemini</span>
                </button>
                <button onclick="switchTab('community')" id="nav-community" class="nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition text-stone-400 hover:bg-stone-800 hover:text-white">
                    <div class="flex items-center gap-3">
                        <i data-lucide="shield-alert" class="w-4 h-4 text-purple-400"></i>
                        <span>Community ထိန်းသိမ်းရေး</span>
                    </div>
                    <span id="badgeCommReports" class="hidden bg-rose-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold">0</span>
                </button>
            </nav>
        </div>

        <!-- Bottom Actions -->
        <div class="p-3 border-t border-stone-800 space-y-1 text-xs font-bold">
            <a href="editphoto.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-amber-300 hover:bg-stone-800 hover:text-amber-200 transition">
                <i data-lucide="scissors" class="w-4 h-4 text-amber-400"></i>
                <span>ပုံနောက်ခံဖြတ် Studio</span>
            </a>
            <div class="flex items-center gap-1">
                <a href="admin-guide.php" class="flex-1 flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-teal-300 hover:bg-stone-800 hover:text-teal-200 transition min-w-0">
                    <i data-lucide="book-open" class="w-4 h-4 text-teal-400 shrink-0"></i>
                    <span class="truncate">admin လမ်းညွှန်</span>
                </a>
                <a href="PontPont_Admin_Guide.pdf" download="PontPont_Admin_Guide.pdf" title="Admin လမ်းညွှန် PDF ဒေါင်းလုဒ်" class="px-2.5 py-2.5 rounded-xl bg-stone-800 hover:bg-amber-600 text-amber-300 hover:text-white transition shrink-0 flex items-center gap-1 text-[10px] font-extrabold">
                    <i data-lucide="file-down" class="w-3.5 h-3.5"></i>
                    <span>PDF</span>
                </a>
            </div>
            <a href="index.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-stone-400 hover:bg-stone-800 hover:text-white transition">
                <i data-lucide="store" class="w-4 h-4 text-amber-400"></i>
                <span>စတိုးဆိုင်သို့ သွားမည်</span>
            </a>
            <button onclick="handleLogout()" class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-red-400 hover:bg-red-950/40 hover:text-red-300 transition">
                <i data-lucide="log-out" class="w-4 h-4"></i>
                <span>အကောင့်ထွက်မည် (Logout)</span>
            </button>
        </div>
    </aside>

    <!-- =================================================================== -->
    <!-- MAIN CONTENT AREA -->
    <!-- =================================================================== -->
    <main class="flex-1 min-w-0 flex flex-col min-h-screen">
        <!-- Top Bar -->
        <header class="bg-white border-b border-stone-200 px-4 sm:px-6 py-3 sm:py-4 flex items-center justify-between gap-2 sticky top-0 z-20">
            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <button type="button" onclick="toggleAdminSidebar(true)" title="မီနူးဖွင့်မည်" class="md:hidden p-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-800 transition shrink-0">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div class="min-w-0">
                    <h2 id="pageTitle" class="text-sm sm:text-lg font-black text-stone-900 truncate">ခြုံငုံသုံးသပ်ချက် (Overview)</h2>
                    <p id="pageSubtitle" class="text-[11px] sm:text-xs text-stone-500 truncate">အရောင်းအချက်အလက်များနှင့် လုပ်ငန်းအကျဉ်းချုပ်</p>
                </div>
            </div>
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <a id="topAdminGuideLink" href="admin-guide.php#sec-2" title="ယခုကဏ္ဍ အသုံးပြုနည်း လမ်းညွှန် ဖတ်ရှုရန်" class="px-3 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-xs">
                    <i data-lucide="book-open" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">admin လမ်းညွှန်</span>
                </a>
                <button onclick="loadData(true)" title="Data ပြန်လည် Refresh လုပ်မည်" class="p-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold transition flex items-center gap-1.5">
                    <i data-lucide="refresh-cw" class="w-4 h-4" id="refreshIcon"></i>
                    <span class="hidden sm:inline">Refresh</span>
                </button>
                <a href="index.php" class="px-3.5 py-2 rounded-xl bg-stone-900 hover:bg-black text-amber-400 text-xs font-bold transition flex items-center gap-1.5 shadow-xs">
                    <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">View Shop</span>
                </a>
            </div>
        </header>

        <!-- Dynamic Panes -->
        <div class="flex-1 p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl w-full">

            <!-- ----------------------------------------------------------- -->
            <!-- 1. OVERVIEW PANE -->
            <!-- ----------------------------------------------------------- -->
            <section id="pane-overview" class="pane space-y-6">
                <!-- Stats Grid -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-5 rounded-3xl bg-white border border-stone-200 shadow-sm flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold">
                            <i data-lucide="dollar-sign" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <span class="text-xs font-bold text-stone-500">စုစုပေါင်း အရောင်းရငွေ</span>
                            <h3 id="statRevenue" class="text-lg sm:text-2xl font-black text-stone-900 mt-0.5">0 Ks</h3>
                        </div>
                    </div>

                    <div class="p-5 rounded-3xl bg-white border border-stone-200 shadow-sm flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-blue-100 text-blue-700 flex items-center justify-center font-bold">
                            <i data-lucide="shopping-bag" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <span class="text-xs font-bold text-stone-500">စုစုပေါင်း အော်ဒါ</span>
                            <h3 id="statOrders" class="text-lg sm:text-2xl font-black text-stone-900 mt-0.5">0</h3>
                        </div>
                    </div>

                    <div class="p-5 rounded-3xl bg-white border border-stone-200 shadow-sm flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold">
                            <i data-lucide="package" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <span class="text-xs font-bold text-stone-500">တင်ထားသော ပစ္စည်း</span>
                            <h3 id="statProducts" class="text-lg sm:text-2xl font-black text-stone-900 mt-0.5">0</h3>
                        </div>
                    </div>

                    <div class="p-5 rounded-3xl bg-white border border-stone-200 shadow-sm flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-purple-100 text-purple-700 flex items-center justify-center font-bold">
                            <i data-lucide="users" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <span class="text-xs font-bold text-stone-500">အကောင့်ဖွင့်ထားသူ</span>
                            <h3 id="statUsers" class="text-lg sm:text-2xl font-black text-stone-900 mt-0.5">0</h3>
                        </div>
                    </div>
                </div>

                <!-- Web Traffic & Visitor Analytics -->
                <div class="bg-white rounded-3xl border border-stone-200 shadow-sm p-5 sm:p-6 space-y-4">
                    <div class="flex items-center justify-between flex-wrap gap-2 border-b border-stone-100 pb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-sky-100 text-sky-700 flex items-center justify-center">
                                <i data-lucide="globe" class="w-5 h-5"></i>
                            </span>
                            <div>
                                <h4 class="font-black text-sm text-stone-900">🌐 Website ဝင်ရောက်ကြည့်ရှုမှု (Web Traffic)</h4>
                                <p class="text-[11px] text-stone-500">ဝဘ်ဆိုက်သို့ ဝင်ရောက်ကြည့်ရှုသူ အရေအတွက်နှင့် စာမျက်နှာ ကြည့်ရှုမှု မှတ်တမ်း</p>
                            </div>
                        </div>
                        <span id="statTrafficSplit" class="text-[11px] font-bold text-stone-600 bg-stone-100 px-3 py-1 rounded-full">Home: 0 • Promotions: 0</span>
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="p-3.5 rounded-2xl bg-sky-50/70 border border-sky-200/80">
                            <span class="text-[11px] font-bold text-sky-700 block">ယနေ့ ကြည့်ရှုသူ (Today)</span>
                            <div class="flex items-baseline gap-2 mt-1">
                                <h4 id="statTrafficTodayVisitors" class="text-xl font-black text-stone-900">0 ဦး</h4>
                                <span id="statTrafficTodayViews" class="text-[11px] font-semibold text-stone-500">(0 ကြိမ်)</span>
                            </div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-200/80">
                            <span class="text-[11px] font-bold text-indigo-700 block">၇ ရက်အတွင်း (7 Days)</span>
                            <div class="flex items-baseline gap-2 mt-1">
                                <h4 id="statTrafficWeekVisitors" class="text-xl font-black text-stone-900">0 ဦး</h4>
                                <span id="statTrafficWeekViews" class="text-[11px] font-semibold text-stone-500">(0 ကြိမ်)</span>
                            </div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-teal-50/70 border border-teal-200/80">
                            <span class="text-[11px] font-bold text-teal-700 block">ဒီလ (This Month)</span>
                            <div class="flex items-baseline gap-2 mt-1">
                                <h4 id="statTrafficMonthVisitors" class="text-xl font-black text-stone-900">0 ဦး</h4>
                                <span id="statTrafficMonthViews" class="text-[11px] font-semibold text-stone-500">(0 ကြိမ်)</span>
                            </div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200/80">
                            <span class="text-[11px] font-bold text-amber-800 block">စုစုပေါင်း (All-Time)</span>
                            <div class="flex items-baseline gap-2 mt-1">
                                <h4 id="statTrafficTotalVisitors" class="text-xl font-black text-stone-900">0 ဦး</h4>
                                <span id="statTrafficTotalViews" class="text-[11px] font-semibold text-stone-500">(0 ကြိမ်)</span>
                            </div>
                        </div>
                    </div>

                    <!-- 7-Day Daily Traffic Mini Chart -->
                    <div>
                        <div class="flex items-center justify-between text-[11px] font-bold text-stone-500 mb-2">
                            <span>နောက်ဆုံး ၇ ရက်အတွင်း နေ့အလိုက် ဝင်ရောက်ကြည့်ရှုမှု</span>
                            <span class="text-sky-700">Unique Visitors / Page Views</span>
                        </div>
                        <div id="overviewTrafficChart" class="grid grid-cols-7 gap-2 items-end h-28 bg-stone-50 rounded-2xl p-3 border border-stone-200/70"></div>
                    </div>
                </div>

                <!-- Weekly & Monthly Quick Accounting Summary Banner -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- This Week Card -->
                    <div class="p-5 rounded-3xl bg-gradient-to-br from-amber-500/10 via-amber-500/5 to-white border border-amber-200/80 shadow-xs flex flex-col justify-between">
                        <div class="flex items-center justify-between pb-3 border-b border-amber-200/60">
                            <div class="flex items-center gap-2.5">
                                <span class="p-2 bg-amber-600 text-white rounded-xl shadow-xs"><i data-lucide="calendar" class="w-4 h-4"></i></span>
                                <div>
                                    <h4 class="font-black text-sm text-stone-900">ဒီအပတ် စာရင်းချုပ် (This Week)</h4>
                                    <p id="overviewWeekRange" class="text-[11px] text-stone-500">ယခုအပတ် တနင်္လာ မှ တနင်္ဂနွေ အထိ</p>
                                </div>
                            </div>
                            <span class="bg-amber-100 text-amber-800 text-[10px] px-2 py-0.5 rounded-full font-bold">This Week</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 py-3.5 text-center">
                            <div>
                                <span class="text-[10px] font-bold text-stone-400 block uppercase">ရောင်းရငွေ</span>
                                <span id="overviewWeekRev" class="text-base sm:text-lg font-black text-amber-700">0 Ks</span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold text-stone-400 block uppercase">အော်ဒါ</span>
                                <span id="overviewWeekOrders" class="text-base sm:text-lg font-black text-stone-900">0</span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold text-stone-400 block uppercase">ပို့ပြီး</span>
                                <span id="overviewWeekDelivered" class="text-base sm:text-lg font-black text-emerald-600">0</span>
                            </div>
                        </div>
                        <button onclick="switchTab('reports'); setReportMode('weekly');" class="w-full py-2 bg-white hover:bg-amber-50 text-amber-800 text-xs font-bold rounded-xl border border-amber-300 transition flex items-center justify-center gap-1.5 shadow-2xs">
                            <span>အပတ်စဉ် အသေးစိတ် စာရင်းချုပ် ကြည့်မည်</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>

                    <!-- This Month Card -->
                    <div class="p-5 rounded-3xl bg-gradient-to-br from-emerald-500/10 via-emerald-500/5 to-white border border-emerald-200/80 shadow-xs flex flex-col justify-between">
                        <div class="flex items-center justify-between pb-3 border-b border-emerald-200/60">
                            <div class="flex items-center gap-2.5">
                                <span class="p-2 bg-emerald-600 text-white rounded-xl shadow-xs"><i data-lucide="bar-chart-2" class="w-4 h-4"></i></span>
                                <div>
                                    <h4 class="font-black text-sm text-stone-900">ဒီလ စာရင်းချုပ် (This Month)</h4>
                                    <p id="overviewMonthRange" class="text-[11px] text-stone-500">ယခုလ ၁ ရက်နေ့ မှ လကုန် အထိ</p>
                                </div>
                            </div>
                            <span class="bg-emerald-100 text-emerald-800 text-[10px] px-2 py-0.5 rounded-full font-bold">This Month</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 py-3.5 text-center">
                            <div>
                                <span class="text-[10px] font-bold text-stone-400 block uppercase">ရောင်းရငွေ</span>
                                <span id="overviewMonthRev" class="text-base sm:text-lg font-black text-emerald-700">0 Ks</span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold text-stone-400 block uppercase">အော်ဒါ</span>
                                <span id="overviewMonthOrders" class="text-base sm:text-lg font-black text-stone-900">0</span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold text-stone-400 block uppercase">ပို့ပြီး</span>
                                <span id="overviewMonthDelivered" class="text-base sm:text-lg font-black text-emerald-600">0</span>
                            </div>
                        </div>
                        <button onclick="switchTab('reports'); setReportMode('monthly');" class="w-full py-2 bg-white hover:bg-emerald-50 text-emerald-800 text-xs font-bold rounded-xl border border-emerald-300 transition flex items-center justify-center gap-1.5 shadow-2xs">
                            <span>လစဉ် အသေးစိတ် စာရင်းချုပ် ကြည့်မည်</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                </div>

                <!-- Recent Orders in Overview -->
                <div class="bg-white rounded-3xl border border-stone-200 shadow-sm p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h4 class="font-extrabold text-stone-900 text-sm">လတ်တလော အော်ဒါများ</h4>
                        <button onclick="switchTab('orders')" class="text-xs font-bold text-amber-600 hover:text-amber-700">အကုန်ကြည့်မည် →</button>
                    </div>
                    <div id="overviewRecentOrders" class="space-y-3"></div>
                </div>
            </section>

            <!-- ----------------------------------------------------------- -->
            <!-- 2. ORDERS PANE -->
            <!-- ----------------------------------------------------------- -->
            <section id="pane-orders" class="pane space-y-4 hidden">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <!-- Filter Tabs -->
                    <div class="flex gap-1.5 overflow-x-auto hide-scrollbar bg-stone-200/70 p-1.5 rounded-2xl text-xs font-bold">
                        <button onclick="filterOrders('ALL')" id="filter-ALL" class="order-filter-btn px-3 py-1.5 rounded-xl bg-white text-stone-900 shadow-xs flex items-center gap-1.5">
                            <span>အားလုံး</span>
                            <span id="badgeOrderAll" class="bg-stone-100 text-stone-600 text-[10px] px-1.5 py-0.5 rounded-full">0</span>
                        </button>
                        <button onclick="filterOrders('Pending')" id="filter-Pending" class="order-filter-btn px-3 py-1.5 rounded-xl text-stone-600 hover:text-stone-900 flex items-center gap-1.5 whitespace-nowrap">
                            <span>စစ်ဆေးဆဲ (Pending)</span>
                            <span id="badgeOrderPending" class="bg-amber-100 text-amber-800 text-[10px] px-1.5 py-0.5 rounded-full">0</span>
                        </button>
                        <button onclick="filterOrders('SlipPending')" id="filter-SlipPending" class="order-filter-btn px-3 py-1.5 rounded-xl text-stone-600 hover:text-stone-900 flex items-center gap-1.5 whitespace-nowrap">
                            <span class="text-blue-700 font-extrabold">🧾 ပြေစာ စစ်ဆေးရန်</span>
                            <span id="badgeOrderSlipPending" class="bg-blue-100 text-blue-800 text-[10px] px-1.5 py-0.5 rounded-full font-bold">0</span>
                        </button>
                        <button onclick="filterOrders('HasSlip')" id="filter-HasSlip" class="order-filter-btn px-3 py-1.5 rounded-xl text-stone-600 hover:text-stone-900 flex items-center gap-1.5 whitespace-nowrap">
                            <span>🖼️ ပြေစာပါ အော်ဒါ</span>
                            <span id="badgeOrderHasSlip" class="bg-sky-100 text-sky-800 text-[10px] px-1.5 py-0.5 rounded-full">0</span>
                        </button>
                        <button onclick="filterOrders('Confirmed')" id="filter-Confirmed" class="order-filter-btn px-3 py-1.5 rounded-xl text-stone-600 hover:text-stone-900 flex items-center gap-1.5">
                            <span>အတည်ပြုပြီး (Confirmed)</span>
                            <span id="badgeOrderConfirmed" class="bg-blue-100 text-blue-800 text-[10px] px-1.5 py-0.5 rounded-full">0</span>
                        </button>
                        <button onclick="filterOrders('Shipped')" id="filter-Shipped" class="order-filter-btn px-3 py-1.5 rounded-xl text-stone-600 hover:text-stone-900 flex items-center gap-1.5">
                            <span>ဂိတ်တင်ပြီး (Shipped)</span>
                            <span id="badgeOrderShipped" class="bg-purple-100 text-purple-800 text-[10px] px-1.5 py-0.5 rounded-full">0</span>
                        </button>
                        <button onclick="filterOrders('Delivered')" id="filter-Delivered" class="order-filter-btn px-3 py-1.5 rounded-xl text-stone-600 hover:text-stone-900 flex items-center gap-1.5">
                            <span>ရောက်ရှိပြီး (Delivered)</span>
                            <span id="badgeOrderDelivered" class="bg-teal-100 text-teal-800 text-[10px] px-1.5 py-0.5 rounded-full">0</span>
                        </button>
                        <button onclick="filterOrders('Completed')" id="filter-Completed" class="order-filter-btn px-3 py-1.5 rounded-xl text-stone-600 hover:text-stone-900 flex items-center gap-1.5">
                            <span class="text-emerald-700 font-extrabold">✓ Complete Order (ပြီးစီးပြီး)</span>
                            <span id="badgeOrderCompleted" class="bg-emerald-100 text-emerald-800 text-[10px] px-1.5 py-0.5 rounded-full font-bold">0</span>
                        </button>
                        <button onclick="filterOrders('Cancelled')" id="filter-Cancelled" class="order-filter-btn px-3 py-1.5 rounded-xl text-stone-600 hover:text-stone-900 flex items-center gap-1.5">
                            <span>ပယ်ဖျက် (Cancelled)</span>
                            <span id="badgeOrderCancelled" class="bg-red-100 text-red-800 text-[10px] px-1.5 py-0.5 rounded-full">0</span>
                        </button>
                    </div>
                    <!-- Order Search -->
                    <div class="relative w-full sm:w-64">
                        <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-stone-400"></i>
                        <input type="text" id="orderSearchInput" placeholder="Order ID / ဖုန်း / Ref No ရှာရန်..." oninput="handleOrderSearch(this.value)" class="w-full pl-9 pr-3 py-2 rounded-xl border border-stone-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    </div>
                </div>

                <!-- Alert Banner for Unverified Customer Payment Slips -->
                <div id="slipPendingAlertBar" class="hidden p-3.5 rounded-2xl bg-blue-50 border border-blue-200 flex flex-wrap items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-2.5 text-blue-950">
                        <span class="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                            <i data-lucide="receipt" class="w-4 h-4"></i>
                        </span>
                        <div>
                            <p class="font-extrabold text-blue-950">Customer တင်ထားသော ငွေလွှဲပြေစာ <span id="slipPendingAlertCount" class="underline">0</span> ခု စစ်ဆေးရန် ကျန်ရှိနေပါသည်</p>
                            <p class="text-[11px] text-blue-700">ပြေစာပုံ၊ Transaction Ref နှင့် ကျသင့်ငွေ ပမာဏ ကိုက်ညီမှု ရှိ/မရှိ တိုက်ဆိုင်စစ်ဆေးပြီး အတည်ပြုပေးပါ။</p>
                        </div>
                    </div>
                    <button type="button" onclick="filterOrders('SlipPending')" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold transition shadow-xs flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="scan-eye" class="w-3.5 h-3.5"></i>
                        <span>ပြေစာများ စစ်ဆေးမည်</span>
                    </button>
                </div>

                <!-- Hidden File Input for Admin Attaching/Replacing Slip -->
                <input type="file" id="adminOrderSlipUploadInput" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="handleAdminAttachSlipFile(event)">

                <div id="adminOrdersContainer" class="space-y-3">
                    <!-- Populated dynamically -->
                </div>
            </section>

            <!-- ----------------------------------------------------------- -->
            <!-- 2.1. REPORTS PANE (စာရင်းချုပ် - အပတ်စဉ် နှင့် လစဉ်) -->
            <!-- ----------------------------------------------------------- -->
            <section id="pane-reports" class="pane space-y-6 hidden">
                <!-- Top Control Header -->
                <div class="bg-white p-5 rounded-3xl border border-stone-200 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div>
                        <h4 class="font-extrabold text-stone-900 text-sm flex items-center gap-2">
                            <span class="p-1.5 bg-emerald-600 text-white rounded-xl shadow-xs"><i data-lucide="bar-chart-3" class="w-4 h-4"></i></span>
                            📊 အရောင်းနှင့် ဘဏ္ဍာရေး စာရင်းချုပ် (Financial Reports)
                        </h4>
                        <p class="text-xs text-stone-500 mt-0.5">အပတ်စဉ်၊ လစဉ် အရောင်းရငွေ၊ ပို့ခ၊ လျှော့ဈေးနှင့် အမြတ်ငွေ စာရင်းချုပ်များ</p>
                    </div>

                    <!-- Period Filter Switcher & Actions -->
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="flex bg-stone-100 p-1 rounded-2xl text-xs font-bold border border-stone-200">
                            <button onclick="setReportMode('weekly')" id="btnReportWeekly" class="report-mode-btn px-3 py-1.5 rounded-xl bg-white text-stone-900 shadow-xs">📅 အပတ်စဉ် စာရင်းချုပ်</button>
                            <button onclick="setReportMode('monthly')" id="btnReportMonthly" class="report-mode-btn px-3 py-1.5 rounded-xl text-stone-600 hover:text-stone-900">🗓️ လစဉ် စာရင်းချုပ်</button>
                            <button onclick="setReportMode('custom')" id="btnReportCustom" class="report-mode-btn px-3 py-1.5 rounded-xl text-stone-600 hover:text-stone-900">📆 စိတ်ကြိုက်ရက်စွဲ</button>
                        </div>

                        <div class="flex items-center gap-2">
                            <button onclick="exportReportCSV()" class="px-3.5 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-300 rounded-xl text-xs font-bold transition flex items-center gap-1.5">
                                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                <span>Excel / CSV ထုတ်ယူမည်</span>
                            </button>
                            <button onclick="openReportPrintModal()" class="px-3.5 py-2 bg-stone-900 hover:bg-black text-amber-300 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shadow-xs">
                                <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                <span>Print စာရင်းချုပ်</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Custom Date Range Bar (shown when custom mode active) -->
                <div id="customDateFilterBar" class="p-4 bg-amber-50/80 border border-amber-200 rounded-2xl flex flex-wrap items-center gap-3 text-xs hidden">
                    <span class="font-bold text-stone-700 flex items-center gap-1.5"><i data-lucide="calendar" class="w-4 h-4 text-amber-600"></i> ရက်စွဲအလိုက် စာရင်းချုပ်ရန်:</span>
                    <div class="flex items-center gap-2">
                        <label class="text-stone-600 font-bold">မှ:</label>
                        <input type="date" id="repStartDate" class="px-3 py-1.5 rounded-xl border border-stone-300 bg-white font-mono text-xs">
                    </div>
                    <div class="flex items-center gap-2">
                        <label class="text-stone-600 font-bold">ထိ:</label>
                        <input type="date" id="repEndDate" class="px-3 py-1.5 rounded-xl border border-stone-300 bg-white font-mono text-xs">
                    </div>
                    <button onclick="applyCustomDateFilter()" class="px-4 py-1.5 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-xl transition shadow-xs">စာရင်းတွက်မည်</button>
                </div>

                <!-- KPI Period Summary Cards -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="p-5 rounded-3xl bg-white border border-stone-200 shadow-xs space-y-1">
                        <span class="text-xs font-bold text-stone-500 uppercase tracking-wider">စုစုပေါင်း အရောင်းရငွေ</span>
                        <h3 id="repStatTotalRev" class="text-xl sm:text-2xl font-black text-amber-700">0 Ks</h3>
                        <p id="repStatTotalRevSub" class="text-[11px] text-stone-400">ကာလအတွင်း စုစုပေါင်းရောင်းရငွေ</p>
                    </div>

                    <div class="p-5 rounded-3xl bg-white border border-stone-200 shadow-xs space-y-1">
                        <span class="text-xs font-bold text-stone-500 uppercase tracking-wider">အတည်ပြု အောင်မြင်ရငွေ</span>
                        <h3 id="repStatRealizedRev" class="text-xl sm:text-2xl font-black text-emerald-600">0 Ks</h3>
                        <p id="repStatRealizedRevSub" class="text-[11px] text-stone-400">ပို့ပြီး/အတည်ပြုပြီး အော်ဒါများ</p>
                    </div>

                    <div class="p-5 rounded-3xl bg-white border border-stone-200 shadow-xs space-y-1">
                        <span class="text-xs font-bold text-stone-500 uppercase tracking-wider">စုစုပေါင်း အော်ဒါအရေအတွက်</span>
                        <h3 id="repStatOrdersCount" class="text-xl sm:text-2xl font-black text-stone-900">0</h3>
                        <p id="repStatOrdersSub" class="text-[11px] text-stone-400">အောင်မြင် 0 • ပယ်ဖျက် 0</p>
                    </div>

                    <div class="p-5 rounded-3xl bg-white border border-stone-200 shadow-xs space-y-1">
                        <span class="text-xs font-bold text-stone-500 uppercase tracking-wider">ပို့ဆောင်ခနှင့် လျှော့ဈေး</span>
                        <h3 id="repStatDeliveryAndDiscount" class="text-xl sm:text-2xl font-black text-blue-700">0 Ks</h3>
                        <p id="repStatDelDiscSub" class="text-[11px] text-stone-400">ပို့ခ: 0 Ks • လျှော့ငွေ: 0 Ks</p>
                    </div>
                </div>

                <!-- Grouped Report Table -->
                <div class="bg-white rounded-3xl border border-stone-200 shadow-xs overflow-hidden">
                    <div class="p-5 border-b border-stone-200 flex items-center justify-between">
                        <div>
                            <h4 id="repTableTitle" class="font-extrabold text-sm text-stone-900">အပတ်စဉ် အသေးစိတ် စာရင်းချုပ် ဇယား</h4>
                            <p id="repTableSubtitle" class="text-xs text-stone-500">ရက်သတ္တပတ်အလိုက် အော်ဒါအရေအတွက်၊ ပို့ဆောင်ခနှင့် အရောင်းရငွေများ</p>
                        </div>
                        <span id="repTableCountBadge" class="bg-stone-100 text-stone-700 text-xs px-2.5 py-1 rounded-xl font-bold">0 Weeks</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="bg-stone-50 text-stone-600 uppercase text-[11px] font-bold border-b border-stone-200">
                                <tr>
                                    <th class="p-3.5" id="repColHeaderPeriod">ရက်သတ္တပတ် (Period)</th>
                                    <th class="p-3.5">ရက်စွဲ (Date Range)</th>
                                    <th class="p-3.5 text-center">အော်ဒါ (Orders)</th>
                                    <th class="p-3.5 text-center">ပို့ပြီး (Delivered)</th>
                                    <th class="p-3.5 text-center">ပယ်ဖျက် (Cancelled)</th>
                                    <th class="p-3.5 text-right">ပို့ခ စုစုပေါင်း</th>
                                    <th class="p-3.5 text-right">လျှော့ငွေ</th>
                                    <th class="p-3.5 text-right font-black">စုစုပေါင်း ရောင်းရငွေ (Ks)</th>
                                </tr>
                            </thead>
                            <tbody id="repTableBody" class="divide-y divide-stone-100 font-medium">
                                <!-- Populated dynamically -->
                            </tbody>
                            <tfoot id="repTableFoot" class="bg-stone-50 font-bold border-t-2 border-stone-200 text-xs">
                                <!-- Totals -->
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Additional Breakdown: Payment Method & Top Selling Bags -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Payment Methods Distribution -->
                    <div class="bg-white p-5 rounded-3xl border border-stone-200 shadow-xs space-y-4">
                        <h4 class="font-bold text-sm text-stone-900 flex items-center gap-2 border-b pb-3">
                            <i data-lucide="credit-card" class="w-4 h-4 text-amber-600"></i> ငွေပေးချေမှု နည်းလမ်းအလိုက် ခွဲခြမ်းစိတ်ဖြာမှု
                        </h4>
                        <div id="repPaymentMethodsList" class="space-y-3 text-xs">
                            <!-- Populated dynamically -->
                        </div>
                    </div>

                    <!-- Top Selling Handbags in Period -->
                    <div class="bg-white p-5 rounded-3xl border border-stone-200 shadow-xs space-y-4">
                        <h4 class="font-bold text-sm text-stone-900 flex items-center gap-2 border-b pb-3">
                            <i data-lucide="award" class="w-4 h-4 text-amber-600"></i> ရောင်းအားအကောင်းဆုံး အိတ်များ (Top Products)
                        </h4>
                        <div id="repTopProductsList" class="space-y-2.5 text-xs">
                            <!-- Populated dynamically -->
                        </div>
                    </div>
                </div>
            </section>

            <!-- ----------------------------------------------------------- -->
            <!-- 3. PRODUCTS PANE -->
            <!-- ----------------------------------------------------------- -->
            <section id="pane-products" class="pane space-y-4 hidden">
                <div class="flex items-center justify-between flex-wrap gap-3">
                    <div>
                        <h4 class="font-extrabold text-stone-900 text-sm">ကုန်ပစ္စည်းများ စီမံခြင်း</h4>
                        <p class="text-xs text-stone-500">ပစ္စည်းအသစ်ထည့်သွင်းခြင်း၊ ဈေးနှုန်းနှင့် ပစ္စည်းအခြေအနေ (Out of Stock) စီမံခြင်း</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button" id="btnBackupProductsFullZip" onclick="downloadFullProductsBackupZip()" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 px-3.5 rounded-xl text-xs transition flex items-center gap-1.5 shadow-sm">
                            <i data-lucide="archive" class="w-4 h-4"></i> Full Backup (.zip = Excel + ပုံ/Video)
                        </button>
                        <button type="button" id="btnExportProductsExcel" onclick="exportProductsExcel()" class="bg-sky-600 hover:bg-sky-700 text-white font-bold py-2.5 px-3.5 rounded-xl text-xs transition flex items-center gap-1.5 shadow-sm">
                            <i data-lucide="file-spreadsheet" class="w-4 h-4"></i> Excel (.xlsx)
                        </button>
                        <button type="button" id="btnBackupProductsJson" onclick="downloadProductsBackupJSON()" class="bg-stone-100 hover:bg-stone-200 text-stone-800 border border-stone-300 font-bold py-2.5 px-3.5 rounded-xl text-xs transition flex items-center gap-1.5">
                            <i data-lucide="database-backup" class="w-4 h-4"></i> Backup (JSON)
                        </button>
                        <button type="button" onclick="openProductsRestoreModal()" class="bg-stone-800 hover:bg-stone-900 text-white font-bold py-2.5 px-3.5 rounded-xl text-xs transition flex items-center gap-1.5">
                            <i data-lucide="upload" class="w-4 h-4"></i> Restore (.zip / .json)
                        </button>
                        <a href="editphoto.php" target="_blank" class="bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 font-bold py-2.5 px-3.5 rounded-xl text-xs transition flex items-center gap-1.5">
                            <i data-lucide="scissors" class="w-4 h-4 text-amber-700"></i> ပုံနောက်ခံဖြတ် Studio
                        </a>
                        <button type="button" onclick="switchTab('product-records')" class="bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-300 font-bold py-2.5 px-3.5 rounded-xl text-xs transition flex items-center gap-1.5">
                            <i data-lucide="calendar-check" class="w-4 h-4"></i> ယနေ့တင်သော Record
                        </button>
                        <button onclick="openProductForm()" class="bg-amber-600 hover:bg-amber-700 text-white font-bold py-2.5 px-4 rounded-xl text-xs transition flex items-center gap-2 shadow-md shadow-amber-600/20">
                            <i data-lucide="plus" class="w-4 h-4"></i> ပစ္စည်းအသစ် ထည့်မည်
                        </button>
                    </div>
                </div>

                <!-- Products Backup Status Strip -->
                <div class="bg-emerald-50/70 border border-emerald-200/80 rounded-2xl px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-[11px] text-emerald-900">
                    <div class="flex items-center gap-2">
                        <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                        <span><strong>Products Backup စနစ်:</strong> <strong>Full Backup (.zip)</strong> ဖြင့် Excel (`.xlsx`) + မူရင်းအိတ်ပုံဖိုင်များ (`images/`) + Video ဖိုင်အပြည့်အစုံ (`videos/`) + JSON Backup တို့ကို တစ်ပေါင်းတည်း သိမ်းဆည်းပြီး <strong>Restore (.zip / .json)</strong> ဖြင့် ပြန်တင်နိုင်ပါသည်။</span>
                    </div>
                    <span id="lastProductsBackupLabel" class="font-bold text-emerald-700 whitespace-nowrap">နောက်ဆုံး Backup: မဆွဲရသေးပါ</span>
                </div>

                <!-- Product Add/Edit Form Card -->
                <div id="productFormCard" class="hidden bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-4 text-xs">
                    <div class="flex items-center justify-between border-b pb-3">
                        <h5 class="font-black text-sm text-stone-900" id="productFormTitle">ပစ္စည်းအသစ် ထည့်သွင်းခြင်း</h5>
                        <button onclick="closeProductForm()" class="text-stone-400 hover:text-stone-700">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <form onsubmit="handleSaveProduct(event)" class="space-y-4">
                        <input type="hidden" id="pFormId">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <div id="pFormProductCodeBlock">
                                <label class="block font-bold mb-1">Product ID Code</label>
                                <input type="text" id="pFormProductCode" placeholder="ဥပမာ - 700113" class="w-full px-3 py-2 rounded-xl border border-stone-300 font-mono">
                            </div>
                            <div id="pFormNewProductCodeBlock">
                                <label class="block font-bold mb-1 text-teal-800">New Product Code</label>
                                <input type="text" id="pFormNewProductCode" placeholder="ဥပမာ - 0106-OL-C&K-N0113" class="w-full px-3 py-2 rounded-xl border border-teal-300 bg-teal-50/40 font-mono">
                            </div>
                            <div>
                                <label class="block font-bold mb-1">အင်္ဂလိပ် အမည် (Name En) *</label>
                                <input type="text" id="pFormNameEn" required class="w-full px-3 py-2 rounded-xl border border-stone-300">
                            </div>
                            <div>
                                <label class="block font-bold mb-1">မြန်မာ အမည် (Name Mm) *</label>
                                <input type="text" id="pFormNameMm" required class="w-full px-3 py-2 rounded-xl border border-stone-300">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block font-bold">အမျိုးအစား (Category) *</label>
                                    <button type="button" onclick="switchTab('categories'); openCategoryForm();" class="text-amber-600 hover:underline text-[11px] font-bold">+ အသစ်ထည့်ရန်</button>
                                </div>
                                <select id="pFormCategory" class="w-full px-3 py-2 rounded-xl border border-stone-300 bg-white">
                                    <!-- Populated dynamically from shopData.categories -->
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold mb-1">ဈေးနှုန်း (Price MMK) *</label>
                                <input type="number" id="pFormPrice" required class="w-full px-3 py-2 rounded-xl border border-stone-300">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold mb-1">ပစ္စည်းအခြေအနေ (Availability)</label>
                                <label class="flex items-center gap-2.5 w-full px-3 py-2 rounded-xl border border-stone-300 bg-stone-50 cursor-pointer hover:bg-stone-100 transition select-none">
                                    <input type="checkbox" id="pFormOutOfStock" class="w-4 h-4 accent-red-600 rounded">
                                    <span class="font-bold text-stone-700">Out of Stock (ပစ္စည်းပြတ်)</span>
                                </label>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-amber-200 bg-amber-50/70 cursor-pointer hover:bg-amber-100/70 transition select-none">
                                <input type="checkbox" id="pFormIsPromotion" onchange="togglePromotionDatePicker()" class="w-4 h-4 accent-amber-600 rounded">
                                <span class="font-bold text-amber-900">🔥 Promotion Item စာမျက်နှာတွင် ပြသမည် (Featured Promotion)</span>
                            </label>
                            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-purple-200 bg-purple-50/70 cursor-pointer hover:bg-purple-100/70 transition select-none">
                                <input type="checkbox" id="pFormHidePrice" class="w-4 h-4 accent-purple-600 rounded">
                                <span class="font-bold text-purple-900">🙈 Hide Price (ဈေးနှုန်းဖျောက်ပြီး ဈေးနှုန်းမေးရန် ဖော်ပြမည်)</span>
                            </label>
                            <div id="pFormPromotionPriceBox" class="hidden flex flex-wrap items-center gap-2 bg-amber-50 border border-amber-300 px-3 py-1.5 rounded-xl">
                                <label for="pFormPromoPrice" class="font-bold text-amber-900 whitespace-nowrap">🏷️ Promotion ဈေး (MMK):</label>
                                <input type="number" id="pFormPromoPrice" min="1" placeholder="ဥပမာ - 35000" class="w-36 px-2.5 py-1 rounded-lg border border-amber-300 bg-white text-xs font-bold text-stone-800">
                                <span class="text-[10px] text-amber-700 font-medium">(မူလဈေးထက် လျှော့ဈေးထည့်ရန်)</span>
                            </div>
                            <div id="pFormPromotionDateBox" class="hidden flex items-center gap-2 bg-rose-50/80 border border-rose-200 px-3 py-1.5 rounded-xl">
                                <label for="pFormPromotionEndDate" class="font-bold text-rose-900 whitespace-nowrap">📅 ကုန်ဆုံးမည့်ရက်:</label>
                                <input type="date" id="pFormPromotionEndDate" class="px-2.5 py-1 rounded-lg border border-rose-300 bg-white text-xs font-semibold text-stone-800">
                                <span class="text-[10px] text-rose-700 font-medium">(ရက်ကျော်လွန်ပါက အလိုအလျောက် ဖယ်ရှားမည်)</span>
                            </div>
                        </div>

                        <!-- Colors & Per-Color Images -->
                        <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <label class="block font-bold text-stone-800">🎨 အရောင် ရွေးချယ်ရန်နှင့် အရောင်အလိုက် ID Code + ဓာတ်ပုံများ</label>
                                    <p class="text-[11px] text-stone-500">အရောင် ၃ ရောင် ရွေးထားပါက ID Code ၃ ခုနှင့် ပုံ ၃ ပုံ (တစ်ရောင်လျှင် ID Code ၁ ခု + ပုံ ၁ ပုံစီ) မဖြစ်မနေ ထည့်သွင်းပေးရပါမည်။</p>
                                </div>
                                <span id="pFormColorImageStatus" class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-stone-200 text-stone-700"></span>
                            </div>

                            <!-- Quick Preset Color Chips -->
                            <div id="pFormColorPresets" class="flex flex-wrap gap-1.5"></div>

                            <!-- Custom Color Input -->
                            <div class="flex flex-wrap items-center gap-2">
                                <input type="color" id="pFormCustomColorHex" value="#9C5B34" class="w-9 h-9 p-0.5 rounded-lg border border-stone-300 bg-white cursor-pointer" title="အရောင်ကုဒ် ရွေးရန်">
                                <input type="text" id="pFormCustomColorName" placeholder="အခြား အရောင်အမည် (ဥပမာ- Mint Green, Wine Red)" class="flex-1 min-w-[180px] px-3 py-1.5 rounded-xl border border-stone-300 bg-white text-xs">
                                <button type="button" onclick="addCustomColorVariant()" class="px-3 py-1.5 rounded-xl bg-stone-900 hover:bg-black text-white font-bold text-xs whitespace-nowrap transition">+ အရောင်ထည့်မည်</button>
                            </div>

                            <!-- Selected Colors with Required Image Slots -->
                            <div id="pFormColorVariantsList" class="space-y-2"></div>
                        </div>

                        <div id="pFormMainImageBlock">
                            <div class="flex items-center justify-between mb-1">
                                <label class="block font-bold">ဓာတ်ပုံ (Product Image) *</label>
                                <a href="editphoto.php" target="_blank" class="text-amber-700 hover:underline text-[11px] font-bold inline-flex items-center gap-1">
                                    <i data-lucide="scissors" class="w-3 h-3"></i> ပုံနောက်ခံဖြတ်ရန် (Photo Studio) ↗
                                </a>
                            </div>
                            <div class="flex gap-2">
                                <input type="text" id="pFormImage" required placeholder="https://... သို့မဟုတ် Upload ပုံတင်ပါ" class="flex-1 px-3 py-2 rounded-xl border border-stone-300" oninput="updateProductImagePreview(this.value)">
                                <label class="bg-stone-800 hover:bg-stone-900 text-white font-bold px-3 py-2 rounded-xl text-xs flex items-center gap-1.5 cursor-pointer whitespace-nowrap">
                                    <i data-lucide="upload" class="w-4 h-4"></i>
                                    <span>Upload ပုံတင်မည်</span>
                                    <input type="file" id="pFormUploadFile" accept="image/*" class="hidden" onchange="handleProductImageUpload(event)">
                                </label>
                            </div>
                            <div id="pFormImagePreviewBox" class="mt-2 hidden">
                                <img id="pFormImagePreview" class="h-20 w-20 object-cover rounded-xl border border-stone-200 shadow-xs" src="" alt="Preview">
                            </div>
                        </div>

                        <!-- Mouse-Over / Touch Video Upload (Optional) -->
                        <div class="p-3.5 rounded-2xl bg-sky-50/60 border border-sky-200 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <label class="block font-bold text-stone-800">🎬 Mouse-Over ဗီဒီယို တင်ရန် (Product ပေါ် Mouse တင်/ထိလျှင် ပေါ်မည့် Video)</label>
                                    <p class="text-[11px] text-stone-500">MP4, WEBM, MOV ဗီဒီယို (25MB အထိ) တိုက်ရိုက် Upload တင်နိုင်သည် (သို့) Video URL ထည့်နိုင်ပါသည်။</p>
                                </div>
                                <span id="pFormVideoUploadStatus" class="hidden text-[11px] font-bold px-2.5 py-1 rounded-full bg-sky-100 text-sky-800"></span>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <input type="text" id="pFormHoverVideo" placeholder="assets/uploads/videos/... သို့မဟုတ် https://... (.mp4 / .webm)" class="flex-1 min-w-[200px] px-3 py-2 rounded-xl border border-stone-300 bg-white font-mono text-xs" oninput="updateProductHoverVideoPreview(this.value)">
                                <label id="pFormUploadVideoLabel" class="bg-sky-600 hover:bg-sky-700 text-white font-bold px-3.5 py-2 rounded-xl text-xs flex items-center gap-1.5 cursor-pointer whitespace-nowrap transition shadow-xs">
                                    <i data-lucide="video" class="w-4 h-4"></i>
                                    <span>Upload Video တင်မည်</span>
                                    <input type="file" id="pFormUploadVideoFile" accept="video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov" class="hidden" onchange="handleProductVideoUpload(event)">
                                </label>
                                <button type="button" id="pFormClearVideoBtn" onclick="clearProductHoverVideo()" class="hidden px-3 py-2 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 font-bold text-xs whitespace-nowrap transition">
                                    ဖယ်ရှားမည်
                                </button>
                            </div>
                            <div id="pFormHoverVideoPreviewBox" class="hidden pt-1">
                                <video id="pFormHoverVideoPreview" class="h-32 w-48 object-cover rounded-xl border border-sky-200 bg-black shadow-xs" muted loop playsinline controls></video>
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold mb-1">မြန်မာ ဖော်ပြချက် (Description Mm)</label>
                            <textarea id="pFormDescMm" rows="2" class="w-full px-3 py-2 rounded-xl border border-stone-300"></textarea>
                        </div>

                        <div class="flex gap-2 pt-2">
                            <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white font-bold py-2.5 px-5 rounded-xl transition">
                                သိမ်းဆည်းမည်
                            </button>
                            <button type="button" onclick="closeProductForm()" class="bg-stone-200 hover:bg-stone-300 text-stone-700 font-bold py-2.5 px-5 rounded-xl transition">
                                မလုပ်တော့ပါ
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Products Filter & Search Bar -->
                <div class="bg-white p-4 rounded-3xl border border-stone-200 shadow-sm space-y-3 text-xs">
                    <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between">
                        <!-- Search Bar -->
                        <div class="relative flex-1">
                            <i data-lucide="search" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400"></i>
                            <input type="text" id="adminProductSearch" oninput="handleAdminProductFilter()" placeholder="အိတ်အမည်၊ အမျိုးအစား၊ Code / New Product Code ဖြင့် ရှာဖွေရန်..." class="w-full pl-9 pr-9 py-2.5 rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-amber-500 text-xs transition">
                            <button type="button" id="clearAdminProductSearch" onclick="clearAdminProductSearchInput()" class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-700">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>

                        <!-- Category Filter Dropdown -->
                        <div class="flex items-center gap-2">
                            <label for="adminProductCategoryFilter" class="font-bold text-stone-700 whitespace-nowrap flex items-center gap-1.5">
                                <i data-lucide="filter" class="w-4 h-4 text-amber-600"></i> အမျိုးအစား:
                            </label>
                            <select id="adminProductCategoryFilter" onchange="handleAdminProductFilter()" class="py-2.5 px-3.5 rounded-xl border border-stone-300 bg-white font-semibold text-xs focus:outline-none focus:ring-2 focus:ring-amber-500">
                                <option value="ALL">အမျိုးအစား အားလုံး (All Categories)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Photo / Edit Status Quick Filter Pills -->
                    <div id="adminProductStatusPills" class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                        <div class="flex flex-wrap items-center gap-1.5" id="adminProductStatusButtons">
                            <!-- Populated dynamically -->
                        </div>
                        <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-full inline-flex items-center gap-1">
                            <i data-lucide="arrow-up-wide-narrow" class="w-3.5 h-3.5"></i>
                            ပုံတင်ပြီး / Edit ထားသော Product များ ထိပ်ဆုံးတွင် စီထားပါသည်
                        </span>
                    </div>

                    <!-- Category Pills Quick Bar -->
                    <div id="adminCategoryPills" class="flex items-center gap-1.5 overflow-x-auto pb-1 pt-0.5 no-scrollbar">
                        <!-- Populated dynamically -->
                    </div>

                    <!-- Filter Count & Status Bar -->
                    <div class="flex items-center justify-between pt-2 border-t border-stone-100 text-[11px] text-stone-500">
                        <span id="adminProductsCountDisplay">ပြသထားသော ကုန်ပစ္စည်း: <strong class="text-stone-800">0</strong> မျိုး</span>
                        <span id="adminProductsFilterState" class="font-bold text-amber-700"></span>
                    </div>
                </div>

                <!-- Products Table / List -->
                <div id="adminProductsContainer" class="space-y-3">
                    <!-- Populated dynamically -->
                </div>
            </section>

            <!-- ----------------------------------------------------------- -->
            <!-- 3b. TODAY'S UPLOADED PRODUCTS RECORD PANE -->
            <!-- ----------------------------------------------------------- -->
            <section id="pane-product-records" class="pane space-y-5 hidden">
                <div class="flex items-center justify-between flex-wrap gap-3">
                    <div>
                        <h4 class="font-extrabold text-stone-900 text-sm flex items-center gap-2">
                            <i data-lucide="calendar-check" class="w-4 h-4 text-emerald-600"></i>
                            <span>ယနေ့တင်သော Product များ (Record)</span>
                        </h4>
                        <p class="text-xs text-stone-500">နေ့စဉ် အသစ်ထည့်သွင်းခြင်းနှင့် ပုံတင် / Edit ပြုလုပ်ထားသော Product မှတ်တမ်းများကို Date အလိုက် Record ကြည့်ရှုနိုင်ပါသည်</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button" onclick="switchTab('products')" class="bg-stone-100 hover:bg-stone-200 text-stone-800 border border-stone-300 font-bold py-2.5 px-3.5 rounded-xl text-xs transition flex items-center gap-1.5">
                            <i data-lucide="package" class="w-4 h-4"></i> Products စာရင်းသို့
                        </button>
                        <button type="button" onclick="switchTab('products'); openProductForm();" class="bg-amber-600 hover:bg-amber-700 text-white font-bold py-2.5 px-4 rounded-xl text-xs transition flex items-center gap-1.5 shadow-md shadow-amber-600/20">
                            <i data-lucide="plus" class="w-4 h-4"></i> ပစ္စည်းအသစ် ထည့်မည်
                        </button>
                    </div>
                </div>

                <!-- Record Summary Stats -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div class="p-4 rounded-3xl bg-gradient-to-br from-emerald-50 to-white border border-emerald-200 shadow-sm flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-2xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                            <i data-lucide="calendar-days" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold text-emerald-800 block truncate">ယနေ့တင်သော Product</span>
                            <h3 id="recStatToday" class="text-xl font-black text-emerald-950 leading-tight mt-0.5">0 မျိုး</h3>
                            <span id="recStatTodayDate" class="text-[10px] font-semibold text-emerald-700">-</span>
                        </div>
                    </div>

                    <div class="p-4 rounded-3xl bg-white border border-stone-200 shadow-sm flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                            <i data-lucide="image-plus" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold text-stone-500 block truncate">ယနေ့ Record အသေးစိတ်</span>
                            <h3 id="recStatTodayBreakdown" class="text-sm font-black text-stone-900 leading-tight mt-1">အသစ် 0 • Edit 0</h3>
                            <span id="recStatTodayPhotos" class="text-[10px] font-semibold text-amber-700">📷 ပုံတင်ပြီး: 0</span>
                        </div>
                    </div>

                    <div class="p-4 rounded-3xl bg-white border border-stone-200 shadow-sm flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-2xl bg-sky-100 text-sky-700 flex items-center justify-center shrink-0">
                            <i data-lucide="history" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold text-stone-500 block truncate">Record ရှိသော ရက်ပေါင်း</span>
                            <h3 id="recStatTotalDays" class="text-xl font-black text-stone-900 leading-tight mt-0.5">0 ရက်</h3>
                            <span class="text-[10px] font-semibold text-stone-400">Date အလိုက် စုစည်းထား</span>
                        </div>
                    </div>

                    <div class="p-4 rounded-3xl bg-white border border-stone-200 shadow-sm flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-2xl bg-purple-100 text-purple-700 flex items-center justify-center shrink-0">
                            <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold text-stone-500 block truncate">စုစုပေါင်း Record</span>
                            <h3 id="recStatTotalCount" class="text-xl font-black text-stone-900 leading-tight mt-0.5">0 ခု</h3>
                            <span id="recStatTotalUploaded" class="text-[10px] font-semibold text-purple-700">ပုံတင်ပြီး Product: 0</span>
                        </div>
                    </div>
                </div>

                <!-- Record Date & Search Filter Bar -->
                <div class="bg-white p-4 rounded-3xl border border-stone-200 shadow-sm space-y-3 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <!-- Quick Date Range Pills -->
                        <div class="flex flex-wrap items-center gap-1.5" id="recordRangeButtons">
                            <button type="button" data-range="all" onclick="setProductRecordRange('all')" class="rec-range-btn px-3 py-1.5 rounded-xl font-bold transition bg-emerald-600 text-white shadow-xs">📅 Date အလိုက် အားလုံး</button>
                            <button type="button" data-range="today" onclick="setProductRecordRange('today')" class="rec-range-btn px-3 py-1.5 rounded-xl font-bold transition bg-stone-100 hover:bg-stone-200 text-stone-700">ယနေ့ (Today)</button>
                            <button type="button" data-range="yesterday" onclick="setProductRecordRange('yesterday')" class="rec-range-btn px-3 py-1.5 rounded-xl font-bold transition bg-stone-100 hover:bg-stone-200 text-stone-700">မနေ့က (Yesterday)</button>
                            <button type="button" data-range="7days" onclick="setProductRecordRange('7days')" class="rec-range-btn px-3 py-1.5 rounded-xl font-bold transition bg-stone-100 hover:bg-stone-200 text-stone-700">၇ ရက်အတွင်း</button>
                        </div>

                        <!-- Exact Date Picker -->
                        <div class="flex flex-wrap items-center gap-2">
                            <label for="recordDatePicker" class="font-bold text-stone-700 whitespace-nowrap flex items-center gap-1">
                                <i data-lucide="calendar" class="w-3.5 h-3.5 text-emerald-600"></i> ရက်စွဲရွေးရန်:
                            </label>
                            <input type="date" id="recordDatePicker" onchange="handleProductRecordDatePick()" class="px-3 py-1.5 rounded-xl border border-stone-300 bg-white text-xs font-bold text-stone-800 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            <button type="button" id="btnClearRecordDate" onclick="clearProductRecordDatePick()" class="hidden px-2.5 py-1.5 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold text-[11px] transition">
                                ရက်စွဲဖျက်မည်
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-2.5 items-stretch sm:items-center">
                        <div class="relative flex-1">
                            <i data-lucide="search" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400"></i>
                            <input type="text" id="recordSearchInput" oninput="renderProductRecords()" placeholder="Product အမည်၊ Code၊ အမျိုးအစား၊ တင်သူအမည် ဖြင့် ရှာဖွေရန်..." class="w-full pl-9 pr-3 py-2 rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-emerald-500 text-xs transition">
                        </div>
                        <select id="recordActionFilter" onchange="renderProductRecords()" class="py-2 px-3 rounded-xl border border-stone-300 bg-white font-bold text-xs text-stone-700 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            <option value="ALL">Record အားလုံး (All)</option>
                            <option value="added">➕ အသစ်ထည့်ထားသော (New)</option>
                            <option value="edited">✏️ Edit / ပုံတင်ထားသော (Edited)</option>
                            <option value="has_photo">📷 ပုံတင်ပြီးသားသာ (With Photo)</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-stone-100 text-[11px] text-stone-500">
                        <span id="recordFilterSummary">ပြသထားသော Record: <strong class="text-stone-900">0</strong> ခု</span>
                        <span id="recordActiveDateLabel" class="font-bold text-emerald-700"></span>
                    </div>
                </div>

                <!-- Date-Grouped Product Records Container -->
                <div id="productRecordsContainer" class="space-y-4">
                    <!-- Populated dynamically -->
                </div>
            </section>

            <!-- ----------------------------------------------------------- -->
            <!-- 4. CATEGORIES PANE -->
            <!-- ----------------------------------------------------------- -->
            <section id="pane-categories" class="pane space-y-6 hidden">
                <div class="flex items-center justify-between flex-wrap gap-3">
                    <div>
                        <h4 class="font-extrabold text-stone-900 text-sm">အမျိုးအစားများ စီမံခန့်ခွဲခြင်း (Categories)</h4>
                        <p class="text-xs text-stone-500">အိတ်အမျိုးအစား အသစ်ထည့်သွင်းခြင်းနှင့် ရှိပြီးသား အမျိုးအစားများကို စီမံခြင်း</p>
                    </div>
                    <button onclick="openCategoryForm()" class="bg-amber-600 hover:bg-amber-700 text-white font-bold py-2.5 px-4 rounded-xl text-xs transition flex items-center gap-2 shadow-md shadow-amber-600/20 shrink-0">
                        <i data-lucide="plus" class="w-4 h-4"></i> အမျိုးအစားအသစ် ထည့်မည်
                    </button>
                </div>

                <!-- Add Category Form Card -->
                <div id="categoryFormCard" class="hidden bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-4 text-xs">
                    <div class="flex items-center justify-between border-b pb-3">
                        <h5 class="font-black text-sm text-stone-900" id="categoryFormTitle">အမျိုးအစားအသစ် ထည့်သွင်းခြင်း</h5>
                        <button onclick="closeCategoryForm()" class="text-stone-400 hover:text-stone-700">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>
                    <form onsubmit="handleSaveCategory(event)" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold mb-1">အင်္ဂလိပ် အမည် (Name En) *</label>
                                <input type="text" id="catFormLabelEn" required placeholder="ဥပမာ: Travel & Duffel Bags" class="w-full px-3.5 py-2 rounded-xl border border-stone-300">
                            </div>
                            <div>
                                <label class="block font-bold mb-1">မြန်မာ အမည် (Name Mm) *</label>
                                <input type="text" id="catFormLabelMm" required placeholder="ဥပမာ: ခရီးဆောင်အိတ်ကြီးများ" class="w-full px-3.5 py-2 rounded-xl border border-stone-300">
                            </div>
                        </div>
                        <div class="flex gap-2 pt-2">
                            <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white font-bold py-2.5 px-5 rounded-xl transition">
                                သိမ်းဆည်းမည်
                            </button>
                            <button type="button" onclick="closeCategoryForm()" class="bg-stone-200 hover:bg-stone-300 text-stone-700 font-bold py-2.5 px-5 rounded-xl transition">
                                မလုပ်တော့ပါ
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Category List -->
                <div id="adminCategoriesContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <!-- Populated dynamically -->
                </div>
            </section>

            <!-- ----------------------------------------------------------- -->
            <!-- 4. ANNOUNCEMENTS PANE -->
            <!-- ----------------------------------------------------------- -->
            <section id="pane-announcements" class="pane space-y-6 hidden">
                <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-4 text-xs">
                    <h4 class="font-extrabold text-stone-900 text-sm">ကြေညာချက်အသစ် တင်မည်</h4>
                    <form onsubmit="handleAddAnnouncement(event)" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold mb-1">ခေါင်းစဉ် (Title) *</label>
                                <input type="text" id="annTitle" required placeholder="ဥပမာ: Promotion အထူးအစီအစဉ်..." class="w-full px-3.5 py-2 rounded-xl border border-stone-300">
                            </div>
                            <div>
                                <label class="block font-bold mb-1">Tag *</label>
                                <select id="annTag" class="w-full px-3.5 py-2 rounded-xl border border-stone-300 bg-white">
                                    <option value="Promotion">Promotion</option>
                                    <option value="New Arrival">New Arrival</option>
                                    <option value="Wholesale">Wholesale</option>
                                    <option value="Notice">Notice</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">အသေးစိတ် အကြောင်းအရာ *</label>
                            <textarea id="annContent" required rows="3" placeholder="ကြေညာချက် သို့မဟုတ် ပရိုမိုးရှင်း အသေးစိတ် ဖော်ပြချက်..." class="w-full px-3.5 py-2 rounded-xl border border-stone-300"></textarea>
                        </div>

                        <!-- Announcement Image Upload Area -->
                        <div class="space-y-2">
                            <label class="block font-bold text-stone-800">ကြေညာချက် ဓာတ်ပုံ (Slide Show တွင် ပြသမည့် ပုံ)</label>
                            
                            <div class="flex flex-col sm:flex-row gap-4 items-start">
                                <!-- Upload Box -->
                                <div class="flex-1 w-full space-y-2">
                                    <div id="annDropZone" onclick="document.getElementById('annImageFile').click()" class="border-2 border-dashed border-stone-300 hover:border-amber-500 rounded-2xl p-4 text-center cursor-pointer transition bg-stone-50 hover:bg-amber-50/40 flex flex-col items-center justify-center gap-1.5 min-h-[110px]">
                                        <i data-lucide="image-plus" class="w-6 h-6 text-amber-600"></i>
                                        <p class="font-bold text-stone-800 text-xs">ပုံဖိုင် ရွေးချယ်တင်ရန် နှိပ်ပါ (သို့မဟုတ် Drag & Drop)</p>
                                        <p class="text-[10px] text-stone-400">JPG, PNG, WEBP (အများဆုံး 5MB)</p>
                                        <input type="file" id="annImageFile" accept="image/*" class="hidden" onchange="handleAnnouncementImageSelect(event)">
                                    </div>
                                    <input type="text" id="annImage" placeholder="သို့မဟုတ် ပုံ URL လင့်ခ် ထည့်သွင်းပါ (ဥပမာ: https://...)" class="w-full px-3.5 py-2 rounded-xl border border-stone-300 text-xs" oninput="updateAnnouncementImagePreview(this.value)">
                                </div>

                                <!-- Image Preview Box -->
                                <div id="annImagePreviewWrapper" class="hidden w-40 h-28 rounded-2xl border border-stone-200 overflow-hidden bg-stone-100 relative shrink-0 shadow-xs">
                                    <img id="annImagePreview" src="" alt="Preview" class="w-full h-full object-cover">
                                    <button type="button" onclick="clearAnnouncementImagePreview()" title="ပုံဖျက်မည်" class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-red-600 text-white flex items-center justify-center text-xs hover:bg-red-700 shadow transition">
                                        ✕
                                    </button>
                                </div>
                            </div>
                        </div>

                        <button type="submit" id="btnSubmitAnn" class="bg-amber-600 hover:bg-amber-700 text-white font-bold py-2.5 px-6 rounded-xl transition flex items-center gap-2">
                            <i data-lucide="send" class="w-4 h-4"></i>
                            <span>ကြေညာချက် တင်မည်</span>
                        </button>
                    </form>
                </div>

                <div class="space-y-3">
                    <h4 class="font-extrabold text-stone-900 text-sm">လက်ရှိ ကြေညာချက်များ (News & Announcements)</h4>
                    <div id="adminAnnouncementsContainer" class="space-y-3"></div>
                </div>
            </section>

            <!-- ----------------------------------------------------------- -->
            <!-- 4b. AI CHAT HISTORY PANE (Main Admin & Sale Admin) -->
            <!-- ----------------------------------------------------------- -->
            <section id="pane-chat-history" class="pane space-y-4 hidden">
                <div class="bg-white p-4 rounded-3xl border border-stone-200 shadow-sm flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between text-xs">
                    <div class="relative flex-1">
                        <i data-lucide="search" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400"></i>
                        <input type="text" id="chatHistorySearch" oninput="renderChatSessions()" placeholder="User အမည်၊ Email သို့မဟုတ် မေးမြန်းထားသော စာသားဖြင့် ရှာဖွေရန်..." class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-stone-300 focus:outline-none focus:ring-2 focus:ring-amber-500 text-xs">
                    </div>
                    <div class="flex items-center gap-2">
                        <select id="chatHistoryChannelFilter" onchange="renderChatSessions()" class="py-2.5 px-3 rounded-xl border border-stone-300 bg-white font-bold text-xs focus:outline-none focus:ring-2 focus:ring-amber-500">
                            <option value="ALL">Channel အားလုံး</option>
                            <option value="web">🌐 Website Live Chat</option>
                            <option value="facebook">💬 Facebook Messenger</option>
                            <option value="manychat">🤖 ManyChat</option>
                            <option value="telegram">✈️ Telegram Bot</option>
                        </select>
                        <button type="button" onclick="loadChatLogs(true)" class="px-3.5 py-2.5 bg-stone-900 hover:bg-black text-amber-400 rounded-xl font-bold text-xs flex items-center gap-1.5 transition shrink-0">
                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                            <span>Refresh</span>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                    <!-- Left: Conversation Sessions List -->
                    <div class="lg:col-span-5 bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden">
                        <div class="px-4 py-3 border-b border-stone-100 flex items-center justify-between bg-stone-50/70">
                            <h5 class="font-extrabold text-stone-900 text-xs">စကားပြောဆိုမှု စာရင်းများ (<span id="chatSessionsShownCount">0</span>)</h5>
                            <span class="text-[10px] text-stone-400 font-semibold">၁၀ ရက် • စာကြောင်း ၂၀၀ ထိ</span>
                        </div>
                        <div id="chatSessionsList" class="divide-y divide-stone-100 max-h-[600px] overflow-y-auto">
                            <div class="p-8 text-center text-xs text-stone-400">ဖတ်ယူနေပါသည်...</div>
                        </div>
                    </div>

                    <!-- Right: Selected Conversation Thread -->
                    <div class="lg:col-span-7 bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden flex flex-col min-h-[420px] max-h-[660px]">
                        <div id="chatThreadHeader" class="px-5 py-3.5 border-b border-stone-100 bg-stone-50/70 flex items-center justify-between gap-3">
                            <div>
                                <h5 class="font-extrabold text-stone-900 text-xs">စကားပြောဆိုမှု အသေးစိတ်</h5>
                                <p class="text-[11px] text-stone-500">ဘယ်ဘက်စာရင်းမှ User တစ်ဦးကို ရွေးချယ်ကြည့်ရှုပါ</p>
                            </div>
                        </div>
                        <div id="chatThreadMessages" class="flex-1 p-4 sm:p-5 space-y-4 overflow-y-auto bg-stone-50/40 text-xs">
                            <div class="h-full min-h-[300px] flex flex-col items-center justify-center text-stone-400 text-center space-y-2">
                                <i data-lucide="message-square-text" class="w-10 h-10 text-stone-300"></i>
                                <p class="text-xs font-semibold">User နှင့် AI Chatbot စကားပြောဆိုထားသည့် မှတ်တမ်းများကို ဤနေရာတွင် ကြည့်ရှုနိုင်ပါသည်</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ----------------------------------------------------------- -->
            <!-- 5. USERS PANE -->
            <!-- ----------------------------------------------------------- -->
            <section id="pane-users" class="pane space-y-4 hidden">
                <div>
                    <h4 class="font-extrabold text-stone-900 text-sm">အသုံးပြုသူ စာရင်းနှင့် Role သတ်မှတ်ခြင်း</h4>
                    <p class="text-xs text-stone-500">Admin နှင့် Customer Role ခွဲခြားသတ်မှတ်ခြင်း</p>
                </div>
                <div id="adminUsersContainer" class="space-y-2"></div>
            </section>

            <!-- ----------------------------------------------------------- -->
            <!-- 6. THEME PANE -->
            <!-- ----------------------------------------------------------- -->
            <section id="pane-theme" class="pane space-y-4 hidden">
                <div>
                    <h4 class="font-extrabold text-stone-900 text-sm">ဆိုင်ပုံစံ ဒီဇိုင်း (Store Theme) ရွေးချယ်ပါ</h4>
                    <p class="text-xs text-stone-500">ရွေးချယ်လိုက်သော Theme သည် စတိုးဆိုင် Web Frontend တွင် ချက်ချင်းပြောင်းလဲသွားပါမည်</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4">
                    <div onclick="setShopTheme('luxury-gold')" id="theme-luxury-gold" class="theme-card p-5 rounded-3xl border-2 cursor-pointer transition hover:scale-102 bg-white">
                        <div class="h-20 rounded-2xl bg-gradient-to-r from-stone-900 to-amber-900 mb-3 flex items-center justify-center text-amber-300 font-bold text-sm shadow-inner">
                            Luxury Gold
                        </div>
                        <h5 class="font-bold text-sm text-stone-900">1. Classic Luxury Gold</h5>
                        <p class="text-xs text-stone-500 mt-1">ရွှေအိုရောင် ဇိမ်ခံဒီဇိုင်း (မူလ ပုံစံ)</p>
                    </div>

                    <div onclick="setShopTheme('rose-paris')" id="theme-rose-paris" class="theme-card p-5 rounded-3xl border-2 cursor-pointer transition hover:scale-102 bg-white">
                        <div class="h-20 rounded-2xl bg-gradient-to-r from-rose-900 to-pink-700 mb-3 flex items-center justify-center text-pink-200 font-bold text-sm shadow-inner">
                            Parisian Rose
                        </div>
                        <h5 class="font-bold text-sm text-stone-900">2. Parisian Rose</h5>
                        <p class="text-xs text-stone-500 mt-1">နူးညံ့လှပသော ပန်းနုရောင် ဖက်ရှင်စတိုင်</p>
                    </div>

                    <div onclick="setShopTheme('minimal-noir')" id="theme-minimal-noir" class="theme-card p-5 rounded-3xl border-2 cursor-pointer transition hover:scale-102 bg-white">
                        <div class="h-20 rounded-2xl bg-gradient-to-r from-stone-950 to-emerald-900 mb-3 flex items-center justify-center text-emerald-300 font-bold text-sm shadow-inner">
                            Editorial Noir
                        </div>
                        <h5 class="font-bold text-sm text-stone-900">3. Modern Noir & Emerald</h5>
                        <p class="text-xs text-stone-500 mt-1">ခေတ်မီ အနက်နှင့် မြစိမ်းရောင် မဂ္ဂဇင်းစတိုင်</p>
                    </div>

                    <div onclick="setShopTheme('christmas-snow')" id="theme-christmas-snow" class="theme-card p-5 rounded-3xl border-2 cursor-pointer transition hover:scale-102 bg-white">
                        <div class="h-20 rounded-2xl bg-cover bg-center mb-3 flex items-center justify-center text-white font-bold text-sm shadow-inner relative overflow-hidden" style="background-image: linear-gradient(135deg, rgba(15, 23, 42, 0.45), rgba(127, 29, 29, 0.35)), url('assets/images/christmas_village_bg.webp');">
                            <span class="drop-shadow">❄️ Christmas Village</span>
                        </div>
                        <h5 class="font-bold text-sm text-stone-900">4. Christmas Winter Magic</h5>
                        <p class="text-xs text-stone-500 mt-1">နှင်းကျေးရွာနောက်ခံနှင့် ဆောင်းတွင်း ခရစ္စမတ်စတိုင်</p>
                    </div>

                    <div onclick="setShopTheme('charles-keith')" id="theme-charles-keith" class="theme-card p-5 rounded-3xl border-2 cursor-pointer transition hover:scale-102 bg-white">
                        <div class="h-20 rounded-sm bg-gradient-to-r from-neutral-950 via-neutral-800 to-stone-700 mb-3 flex flex-col items-center justify-center text-white border border-neutral-300 shadow-inner">
                            <span class="font-bold text-[11px] tracking-[0.22em] uppercase">CHARLES &amp; KEITH</span>
                            <span class="text-[9px] tracking-[0.18em] text-neutral-300 uppercase mt-1">MONOCHROME EDIT</span>
                        </div>
                        <h5 class="font-bold text-sm text-stone-900">5. Charles &amp; Keith Editorial</h5>
                        <p class="text-xs text-stone-500 mt-1">ခေတ်မီ Luxury Monochrome ဖက်ရှင် မဂ္ဂဇင်းစတိုင်</p>
                    </div>
                </div>
            </section>

            <!-- ----------------------------------------------------------- -->
            <!-- 7. COUPONS PANE -->
            <!-- ----------------------------------------------------------- -->
            <section id="pane-coupons" class="pane space-y-4 hidden">
                <div class="flex items-center justify-between flex-wrap gap-3">
                    <div>
                        <h4 class="font-extrabold text-stone-900 text-sm">လျှော့ဈေး ကူပွန်များ (Coupons)</h4>
                        <p class="text-xs text-stone-500">ဝယ်ယူသူများ အသုံးပြုနိုင်သော Promotion Coupon ကုဒ်များ ဖန်တီးခြင်း</p>
                    </div>
                    <button onclick="openCouponModal()" class="bg-amber-600 hover:bg-amber-700 text-white font-bold py-2.5 px-4 rounded-xl text-xs transition flex items-center gap-2 shadow-md shadow-amber-600/20 shrink-0">
                        <i data-lucide="plus" class="w-4 h-4"></i> ကူပွန်အသစ် ထည့်မည်
                    </button>
                </div>

                <!-- Coupons Table -->
                <div class="bg-white rounded-3xl border border-stone-200 shadow-sm overflow-hidden text-xs">
                    <div class="overflow-x-auto">
                    <table class="w-full text-left min-w-[640px]">
                        <thead class="bg-stone-50 text-stone-500 font-bold border-b border-stone-200">
                            <tr>
                                <th class="p-3.5">ကူပွန်ကုဒ်</th>
                                <th class="p-3.5">အမျိုးအစား</th>
                                <th class="p-3.5">လျှော့ပေးနှုန်း</th>
                                <th class="p-3.5">အနည်းဆုံးဝယ်ယူငွေ</th>
                                <th class="p-3.5">အသုံးပြုမှု / ကန့်သတ်ချက်</th>
                                <th class="p-3.5">အခြေအနေ</th>
                                <th class="p-3.5 text-right">လုပ်ဆောင်ချက်</th>
                            </tr>
                        </thead>
                        <tbody id="couponsTableBody" class="divide-y divide-stone-100">
                            <!-- Populated dynamically -->
                        </tbody>
                    </table>
                    </div>
                </div>
            </section>

            <!-- ----------------------------------------------------------- -->
            <!-- 7.5. PAYMENT METHODS PANE (ငွေပေးချေမှု နည်းလမ်းများ စီမံခြင်း) -->
            <!-- ----------------------------------------------------------- -->
            <section id="pane-payments" class="pane space-y-4 hidden">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h4 class="font-extrabold text-stone-900 text-sm">ငွေပေးချေမှု နည်းလမ်းများ (Payment Methods)</h4>
                        <p class="text-xs text-stone-500">KPay, WavePay, ဘဏ်အကောင့်၊ COD စသည့် ငွေချေစနစ်များကို ကိုယ်တိုင် ထည့်သွင်းပြင်ဆင်ခြင်း</p>
                    </div>
                    <button onclick="openPaymentModal()" class="bg-amber-600 hover:bg-amber-700 text-white font-bold py-2.5 px-4 rounded-xl text-xs transition flex items-center gap-2 shadow-md shadow-amber-600/20 self-start sm:self-auto">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i> ငွေချေနည်းလမ်း အသစ်ထည့်မည်
                    </button>
                </div>

                <!-- Payment Methods Info / Stats Cards -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div class="bg-white p-3.5 rounded-2xl border border-stone-200 shadow-sm flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold">
                            <i data-lucide="credit-card" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-[10px] text-stone-400 font-bold uppercase">စုစုပေါင်း နည်းလမ်း</p>
                            <p id="statPmTotal" class="text-base font-black text-stone-900">0</p>
                        </div>
                    </div>
                    <div class="bg-white p-3.5 rounded-2xl border border-stone-200 shadow-sm flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                            <i data-lucide="check-circle" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-[10px] text-stone-400 font-bold uppercase">လက်ရှိ အသုံးပြုနေသည်</p>
                            <p id="statPmActive" class="text-base font-black text-emerald-600">0</p>
                        </div>
                    </div>
                    <div class="bg-white p-3.5 rounded-2xl border border-stone-200 shadow-sm flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                            <i data-lucide="smartphone" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-[10px] text-stone-400 font-bold uppercase">မိုဘိုင်း / ငွေလွှဲ</p>
                            <p id="statPmTransfer" class="text-base font-black text-blue-600">0</p>
                        </div>
                    </div>
                    <div class="bg-white p-3.5 rounded-2xl border border-stone-200 shadow-sm flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-stone-100 text-stone-700 flex items-center justify-center font-bold">
                            <i data-lucide="truck" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-[10px] text-stone-400 font-bold uppercase">အိမ်ရောက်ငွေချေ (COD)</p>
                            <p id="statPmCod" class="text-base font-black text-stone-800">0</p>
                        </div>
                    </div>
                </div>

                <!-- Payment Methods Grid / Cards -->
                <div id="paymentMethodsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <!-- Populated dynamically via renderPaymentMethods() -->
                </div>
            </section>

            <!-- ----------------------------------------------------------- -->
            <!-- 8. SETTINGS PANE -->
            <!-- ----------------------------------------------------------- -->
            <section id="pane-settings" class="pane space-y-6 hidden">
                <div>
                    <h4 class="font-extrabold text-stone-900 text-sm">ဆိုင် ဆက်တင်များနှင့် Telegram အသိပေးစနစ်</h4>
                    <p class="text-xs text-stone-500">ဆိုင်အချက်အလက်များနှင့် အော်ဒါအသစ်ဝင်ပါက Telegram သို့ ချက်ချင်းအသိပေးသည့် စနစ်</p>
                </div>

                <form onsubmit="handleSaveSettings(event)" class="space-y-6">
                    <!-- Shop Branding, Logo & Title Bar Settings -->
                    <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-4 text-xs">
                        <h5 class="font-bold text-sm text-stone-900 flex items-center gap-2 border-b pb-3">
                            <i data-lucide="layout" class="w-4 h-4 text-amber-600"></i> ဆိုင် Logo နှင့် Title Bar ဆက်တင်များ (Branding & Display)
                        </h5>

                        <!-- Title Bar Setting -->
                        <div>
                            <label class="block font-bold mb-1">ဝဘ်ဆိုက် ခေါင်းစဉ် / Title Bar (Browser Tab & Header Title)</label>
                            <input type="text" id="setTitleBar" placeholder="Pont Pont Handbag Shop | ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး (မန္တလေး)" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-medium">
                            <span class="text-[11px] text-stone-400">Browser tab နှင့် ဝဘ်ဆိုက် ထိပ်စီးတွင် ပြသမည့် ခေါင်းစဉ် (Title Bar)</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Shop Subtitle / Tagline -->
                            <div>
                                <label class="block font-bold mb-1">ဆိုင် ခေါင်းစဉ်ခွဲ (Tagline / Subtitle)</label>
                                <input type="text" id="setShopSubtitle" placeholder="ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300">
                                <span class="text-[11px] text-stone-400">ဆိုင် Logo/အမည်အောက်တွင် ပြသမည့် စာတန်း</span>
                            </div>

                            <!-- Shop Top Announcement Bar -->
                            <div>
                                <label class="block font-bold mb-1">ဆိုင် အပေါ်ဘား အသိပေးစာတန်း (Top Announcement)</label>
                                <input type="text" id="setAnnouncement" placeholder="✨ PONTPONT10 ကူပွန်ဖြင့် 10% OFF • နေ့ချင်း ကားဂိတ်ပို့" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300">
                                <span class="text-[11px] text-stone-400">ဝဘ်ဆိုက်ထိပ်ဆုံး အနက်ရောင်ဘားတွင် ပြသမည့် စာတန်း</span>
                            </div>
                        </div>

                        <!-- Shop Logo Setting -->
                        <div class="pt-3 border-t border-stone-100">
                            <label class="block font-bold mb-1.5">ဆိုင် Logo (Shop Logo)</label>
                            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                                <!-- Logo Preview Box (Wide Horizontal Banner) -->
                                <div id="setShopLogoPreviewBox" class="w-56 sm:w-64 h-20 rounded-2xl border-2 border-dashed border-stone-300 flex items-center justify-center bg-white overflow-hidden flex-shrink-0 relative group shadow-xs p-2">
                                    <img id="setShopLogoPreview" src="assets/images/pontpont_logo.jpg" alt="Logo Preview" class="w-full h-full object-contain">
                                    <div id="setShopLogoPlaceholder" class="text-stone-400 flex flex-col items-center justify-center text-center p-2 hidden">
                                        <i data-lucide="image" class="w-6 h-6 mb-1 text-stone-300"></i>
                                        <span class="text-[10px] font-bold text-stone-400">No Logo</span>
                                    </div>
                                </div>
                                
                                <div class="flex-1 w-full space-y-2">
                                    <div class="flex gap-2">
                                        <input type="text" id="setShopLogo" placeholder="Logo ပုံ URL (https://...) သို့မဟုတ် Upload တင်ပါ" class="flex-1 px-3.5 py-2.5 rounded-xl border border-stone-300 text-xs font-mono" oninput="updateLogoPreview(this.value)">
                                        <label class="bg-amber-600 hover:bg-amber-700 text-white font-bold px-3.5 py-2.5 rounded-xl text-xs flex items-center gap-1.5 cursor-pointer whitespace-nowrap transition shadow-xs">
                                            <i data-lucide="upload" class="w-4 h-4"></i>
                                            <span>Upload Logo</span>
                                            <input type="file" id="setLogoUploadFile" accept="image/*" class="hidden" onchange="handleLogoUpload(event)">
                                        </label>
                                        <button type="button" onclick="clearLogo()" class="px-3.5 py-2.5 bg-stone-100 hover:bg-red-50 text-stone-600 hover:text-red-700 border border-stone-200 rounded-xl text-xs font-bold transition">
                                            ဖျက်မည်
                                        </button>
                                    </div>
                                    <p class="text-[11px] text-stone-400">PNG, JPG, SVG, WEBP အမျိုးအစားများ လက်ခံပါသည် (စတုရန်းပုံ သို့မဟုတ် အလျားလိုက် Transparent Logo အဆင်ပြေပါသည်)</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- General Shop Contact Info & Social Media -->
                    <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-5 text-xs">
                        <h5 class="font-bold text-sm text-stone-900 flex items-center gap-2 border-b pb-3">
                            <i data-lucide="store" class="w-4 h-4 text-amber-600"></i> ဆိုင် ဆက်သွယ်ရန် အချက်အလက်များ နှင့် Social Media
                        </h5>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-bold mb-1">ဆိုင်အမည် (English)</label>
                                <input type="text" id="setShopName" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300">
                            </div>
                            <div>
                                <label class="block font-bold mb-1">ဆိုင်အမည် (မြန်မာ)</label>
                                <input type="text" id="setShopNameMm" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300">
                            </div>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">KPay / WavePay အကောင့် အချက်အလက်</label>
                            <input type="text" id="setKpayAccount" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300">
                        </div>

                        <!-- Dynamic Contact Phones -->
                        <div class="pt-3 border-t border-stone-100 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <div>
                                    <label class="font-bold text-stone-800 block">📞 ဆက်သွယ်ရန် ဖုန်းနံပါတ်များ (Contact Phones)</label>
                                    <span class="text-[11px] text-stone-400">Website ထိပ်ဘားနှင့် Footer တွင် ပြသမည့် ဖုန်းနံပါတ်များကို စိတ်ကြိုက် ထည့်/ဖျက်နိုင်ပါသည်</span>
                                </div>
                                <button type="button" onclick="addContactPhoneRow()" class="px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-xl font-bold flex items-center gap-1 transition">
                                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> ဖုန်းနံပါတ် ထည့်မည်
                                </button>
                            </div>
                            <div id="contactPhonesList" class="space-y-2"></div>
                        </div>

                        <!-- Dynamic Social Media Accounts -->
                        <div class="pt-3 border-t border-stone-100 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <div>
                                    <label class="font-bold text-stone-800 block">🌐 Social Media Accounts (Facebook, TikTok, Viber, Telegram...)</label>
                                    <span class="text-[11px] text-stone-400">ဝဘ်ဆိုက် Footer နှင့် ဆက်သွယ်ရန်နေရာများတွင် Social Icon များဖြင့် ပြသပေးပါမည်</span>
                                </div>
                                <button type="button" onclick="addSocialLinkRow()" class="px-3 py-1.5 bg-stone-900 hover:bg-black text-white rounded-xl font-bold flex items-center gap-1 transition">
                                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> Social Account ထည့်မည်
                                </button>
                            </div>
                            <div id="socialLinksList" class="space-y-2"></div>
                        </div>
                    </div>

                    <!-- Social Media BOX (Pop-up Contact Box) Settings -->
                    <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-5 text-xs">
                        <div class="flex items-center justify-between border-b pb-3">
                            <h5 class="font-bold text-sm text-stone-900 flex items-center gap-2">
                                <i data-lucide="message-square-heart" class="w-4 h-4 text-purple-600"></i> Social Media BOX (Pop-up Contact Box Setting)
                            </h5>
                            <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-purple-50 text-purple-700 border border-purple-200">Pop-up Widget</span>
                        </div>

                        <div class="flex items-center gap-2">
                            <input type="checkbox" id="setSocialBoxEnabled" class="w-4 h-4 rounded text-purple-600 focus:ring-purple-500">
                            <label for="setSocialBoxEnabled" class="font-bold text-stone-800 cursor-pointer">Website တွင် Social Media Contact Box (Pop-up) ကို ပြသမည်</label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-bold mb-1">Box ခေါင်းစဉ် (Title)</label>
                                <input type="text" id="setSocialBoxTitle" placeholder="ဆက်သွယ်ရန် • Contact Box" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300">
                            </div>
                            <div>
                                <label class="block font-bold mb-1">Box အကြောင်းအရာ (Subtitle)</label>
                                <input type="text" id="setSocialBoxSubtitle" placeholder="Viber နှင့် Social Media များမှ တိုက်ရိုက် ဆက်သွယ်နိုင်ပါသည်" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300">
                            </div>
                        </div>

                        <!-- Viber Numbers for Social Media BOX -->
                        <div class="pt-3 border-t border-stone-100 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <label class="font-bold text-stone-800 block">💜 Viber နံပါတ်များ (Viber Numbers)</label>
                                    <span class="text-[11px] text-stone-400">Pop-up Box ထဲတွင် တိုက်ရိုက် Viber Chat ဖွင့်ရန်နှင့် နံပါတ် Copy ယူရန် ပြသပေးပါမည်</span>
                                </div>
                                <button type="button" onclick="addSocialBoxViberRow()" class="px-3 py-1.5 bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-200 rounded-xl font-bold flex items-center gap-1 transition">
                                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> Viber နံပါတ် ထည့်မည်
                                </button>
                            </div>
                            <div id="socialBoxVibersList" class="space-y-2"></div>
                        </div>

                        <!-- Social Media Links for Social Media BOX -->
                        <div class="pt-3 border-t border-stone-100 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <label class="font-bold text-stone-800 block">🔗 Social Media Links (Facebook, Messenger, Telegram, TikTok...)</label>
                                    <span class="text-[11px] text-stone-400">Pop-up Box ထဲတွင် ပြသမည့် Social Media Link များကို စိတ်ကြိုက် ထည့်/ဖျက်နိုင်ပါသည်</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" onclick="importFooterSocialsToBox()" class="px-3 py-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 border border-stone-200 rounded-xl font-bold flex items-center gap-1 transition">
                                        <i data-lucide="copy" class="w-3.5 h-3.5"></i> Footer မှ ကူးယူမည်
                                    </button>
                                    <button type="button" onclick="addSocialBoxLinkRow()" class="px-3 py-1.5 bg-stone-900 hover:bg-black text-white rounded-xl font-bold flex items-center gap-1 transition">
                                        <i data-lucide="plus" class="w-3.5 h-3.5"></i> Link ထည့်မည်
                                    </button>
                                </div>
                            </div>
                            <div id="socialBoxLinksList" class="space-y-2"></div>
                        </div>
                    </div>

                    <!-- TikTok Videos Showcase Settings -->
                    <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-4 text-xs">
                        <div class="flex items-center justify-between border-b pb-3">
                            <h5 class="font-bold text-sm text-stone-900 flex items-center gap-2">
                                <i data-lucide="video" class="w-4 h-4 text-pink-600"></i> TikTok ဗီဒီယိုများ (Home Page Showcase)
                            </h5>
                            <button type="button" onclick="addTiktokVideoRow()" class="px-3 py-1.5 bg-pink-50 hover:bg-pink-100 text-pink-700 border border-pink-200 rounded-xl font-bold flex items-center gap-1 transition">
                                <i data-lucide="plus" class="w-3.5 h-3.5"></i> TikTok Video ထည့်မည်
                            </button>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="checkbox" id="setTiktokEnabled" class="w-4 h-4 rounded text-pink-600 focus:ring-pink-500">
                            <label for="setTiktokEnabled" class="font-bold text-stone-800 cursor-pointer">Home Page တွင် TikTok ဗီဒီယိုများကို ပြသမည်</label>
                        </div>
                        <p class="text-[11px] text-stone-400">TikTok Video URL အပြည့်အစုံ (ဥပမာ - <code class="bg-stone-100 px-1.5 py-0.5 rounded">https://www.tiktok.com/@username/video/7123456789012345678</code>) ကို ထည့်သွင်းပါက Home Page တွင် ဗီဒီယို Player ဖြင့် တိုက်ရိုက် ကြည့်ရှုနိုင်ပါမည်။</p>
                        <div id="tiktokVideosList" class="space-y-2.5"></div>
                    </div>

                    <!-- Telegram Notification Settings -->
                    <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-4 text-xs">
                        <div class="flex items-center justify-between border-b pb-3">
                            <h5 class="font-bold text-sm text-stone-900 flex items-center gap-2">
                                <i data-lucide="bell-ring" class="w-4 h-4 text-blue-600"></i> Telegram အော်ဒါ အသိပေးစနစ် (Instant Alert)
                            </h5>
                            <button type="button" onclick="testTelegramAlert()" class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-100 rounded-xl font-bold flex items-center gap-1.5 transition">
                                <i data-lucide="send" class="w-3.5 h-3.5"></i> စမ်းသပ် ပေးပို့မည် (Test)
                            </button>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="checkbox" id="setTelegramEnabled" class="w-4 h-4 rounded text-blue-600 focus:ring-blue-500">
                            <label for="setTelegramEnabled" class="font-bold text-stone-800 cursor-pointer">ဝဘ်ဆိုက်မှ အော်ဒါအသစ် တက်လာပါက Telegram သို့ ချက်ချင်း အသိပေးချက် ပို့မည်</label>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                            <div>
                                <label class="block font-bold mb-1">Telegram Bot Token</label>
                                <input type="text" id="setTelegramBotToken" placeholder="123456789:ABCdefGHIjkl..." class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono">
                                <span class="text-[11px] text-stone-400">@BotFather မှ ရရှိသော API Token</span>
                            </div>
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block font-bold">Telegram Chat ID / Group ID</label>
                                    <button type="button" onclick="addTelegramChatIdRow()" class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 font-bold text-[11px] flex items-center gap-1 transition">
                                        <span>+ Add ID</span>
                                    </button>
                                </div>
                                <div id="telegramChatIdList" class="space-y-2">
                                    <div class="telegram-chat-id-row flex items-center gap-2">
                                        <input type="text" class="telegram-chat-id-input w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono" placeholder="12345678 သို့မဟုတ် -10012345678">
                                        <button type="button" onclick="removeTelegramChatIdRow(this)" title="ဖျက်မည်" class="px-2.5 py-2.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 font-bold transition shrink-0">✕</button>
                                    </div>
                                </div>
                                <span class="text-[11px] text-stone-400 mt-1 block">အသိပေးချက် လက်ခံမည့် Telegram Chat ID / Group ID များကို + Add ID နှိပ်၍ တစ်ခုထက်ပိုထည့်နိုင်ပါသည်</span>
                            </div>
                        </div>

                        <!-- Telegram Group Admin Commands Settings & Quick Moderation -->
                        <div class="pt-3 mt-2 border-t border-stone-200 space-y-3">
                            <div class="flex items-center gap-2">
                                <input type="checkbox" id="setTelegramGroupCmdsEnabled" checked class="w-4 h-4 rounded text-blue-600 focus:ring-blue-500">
                                <label for="setTelegramGroupCmdsEnabled" class="font-bold text-stone-800 cursor-pointer">
                                    🛡️ Telegram Group Admin Commands (/ban, /unban, /mute, /unmute, /kick, /del, /pin, /admincmds) ကို Bot Webhook တွင် ဖွင့်ထားမည်
                                </label>
                            </div>
                            <div class="p-3.5 rounded-2xl bg-blue-50/60 border border-blue-200/80 space-y-2.5">
                                <div class="text-[11px] text-blue-950 font-bold">
                                    Telegram Group ထဲတွင် Reply + <code>/ban</code>, <code>/mute 24</code>, <code>/unmute</code>, <code>/kick</code>, <code>/del</code>, <code>/pin</code>, <code>/admincmds</code> ရိုက်၍ တိုက်ရိုက်သုံးနိုင်သလို ဤနေရာမှလည်း ထိန်းချုပ်နိုင်ပါသည်:
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <select id="tgModGroupId" class="px-3 py-2 rounded-xl border border-blue-200 bg-white font-mono text-xs">
                                        <option value="">Group ID ရွေးပါ...</option>
                                    </select>
                                    <input type="text" id="tgModTargetUserId" placeholder="Target Telegram User ID (e.g. 123456789)" class="px-3 py-2 rounded-xl border border-blue-200 bg-white font-mono text-xs">
                                    <input type="number" id="tgModMuteHours" value="24" min="1" max="8760" placeholder="Mute နာရီ (24)" class="px-3 py-2 rounded-xl border border-blue-200 bg-white font-mono text-xs">
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" onclick="runTelegramGroupAdminCmd('ban')" class="px-3 py-1.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-[11px] transition">🚫 Ban</button>
                                    <button type="button" onclick="runTelegramGroupAdminCmd('unban')" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] transition">✅ Unban</button>
                                    <button type="button" onclick="runTelegramGroupAdminCmd('mute')" class="px-3 py-1.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-[11px] transition">🔇 Mute</button>
                                    <button type="button" onclick="runTelegramGroupAdminCmd('unmute')" class="px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold text-[11px] transition">🔊 Unmute</button>
                                    <button type="button" onclick="runTelegramGroupAdminCmd('kick')" class="px-3 py-1.5 rounded-xl bg-stone-800 hover:bg-stone-900 text-white font-bold text-[11px] transition">👢 Kick</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SEO & Search Engine Optimization Settings -->
                    <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-4 text-xs">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b pb-3">
                            <h5 class="font-bold text-sm text-stone-900 flex items-center gap-2">
                                <i data-lucide="search" class="w-4 h-4 text-emerald-600"></i> SEO ဆက်တင်များ (Google Search &amp; Social Sharing)
                            </h5>
                            <div class="flex items-center gap-2 text-[11px]">
                                <a href="sitemap.xml" target="_blank" class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold border border-emerald-200 transition">sitemap.xml ↗</a>
                                <a href="robots.txt" target="_blank" class="px-2.5 py-1 rounded-lg bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold border border-stone-200 transition">robots.txt ↗</a>
                            </div>
                        </div>

                        <!-- Live Google Search Snippet Preview -->
                        <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200/80 space-y-1">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Google Search Preview</span>
                            <div class="text-[11px] text-emerald-700 font-medium">https://pontpontbagshop.com</div>
                            <div id="seoPreviewTitle" class="text-sm font-bold text-blue-700 leading-snug">Pont Pont Handbag Shop | ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး (မန္တလေး)</div>
                            <p id="seoPreviewDesc" class="text-xs text-stone-600 leading-relaxed line-clamp-2">မန္တလေးမြို့၏ နာမည်ကျော် အမျိုးသမီးနှင့် အမျိုးသား လက်ကိုင်အိတ်၊ ဘေးလွယ်အိတ်၊ ကျောပိုးအိတ်၊ ပွဲတက်အိတ် လက်လီ/လက်ကား ရောင်းဝယ်ရေး။</p>
                        </div>

                        <div>
                            <label class="block font-bold mb-1">SEO Meta Title (Google တွင် ပြသမည့် ခေါင်းစဉ်)</label>
                            <input type="text" id="setSeoTitle" oninput="updateSeoPreview()" placeholder="Pont Pont Handbag Shop | ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး (မန္တလေး)" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300">
                            <span class="text-[11px] text-stone-400">အလွတ်ထားပါက Title Bar စာသားကို အလိုအလျောက် အသုံးပြုပါမည် (အကြံပြု စာလုံး 50–65 လုံး)</span>
                        </div>

                        <div>
                            <label class="block font-bold mb-1">SEO Meta Description (Google ရှာဖွေမှု အောက်တွင် ပြသမည့် အကြောင်းအရာ)</label>
                            <textarea id="setSeoDescription" rows="2" oninput="updateSeoPreview()" placeholder="မန္တလေးမြို့၏ နာမည်ကျော် အမျိုးသမီးနှင့် အမျိုးသား လက်ကိုင်အိတ်၊ ဘေးလွယ်အိတ်၊ ကျောပိုးအိတ် လက်လီ/လက်ကား ရောင်းဝယ်ရေး..." class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300"></textarea>
                            <span class="text-[11px] text-stone-400">အကြံပြု စာလုံး 120–160 လုံး (မြန်မာ + English စာသား)</span>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label class="block font-bold mb-1">SEO Keywords (ကော်မာ `,` ခြား၍ ထည့်ပါ)</label>
                                <input type="text" id="setSeoKeywords" placeholder="Pont Pont Handbag Shop, ပုံ့ပုံ့ အိတ်ဆိုင်, မန္တလေး အိတ်ဆိုင်, လက်ကိုင်အိတ်" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300">
                            </div>

                            <!-- Social Share Image (OG Image) Upload + Preview -->
                            <div class="p-4 rounded-2xl bg-stone-50 border border-stone-200/80 space-y-3">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <label class="block font-bold text-stone-800">Social Share Image (Facebook / Viber / Telegram Link Preview ပုံ)</label>
                                        <span class="text-[11px] text-stone-400">Facebook, Viber, Telegram တို့တွင် Website Link မျှဝေသည့်အခါ ပေါ်မည့်ပုံ (အကြံပြု 1200×630 px, PNG/JPG/WEBP)</span>
                                    </div>
                                </div>
                                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                                    <div class="w-44 h-24 rounded-xl bg-white border-2 border-dashed border-stone-300 flex items-center justify-center overflow-hidden shrink-0">
                                        <img id="setSeoOgImagePreview" src="" alt="SEO Social Share Image Preview" class="w-full h-full object-cover hidden">
                                        <span id="setSeoOgImagePlaceholder" class="text-stone-400 text-[11px] font-bold text-center px-2">No Image</span>
                                    </div>
                                    <div class="flex-1 w-full space-y-2">
                                        <div class="flex flex-wrap sm:flex-nowrap gap-2">
                                            <input type="text" id="setSeoOgImage" oninput="updateSeoOgImagePreview(this.value)" placeholder="assets/images/pontpont_logo.jpg သို့မဟုတ် https://..." class="flex-1 min-w-0 px-3.5 py-2.5 rounded-xl border border-stone-300 bg-white text-xs font-mono">
                                            <label class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-3.5 py-2.5 rounded-xl text-xs flex items-center gap-1.5 cursor-pointer whitespace-nowrap transition shadow-xs">
                                                <i data-lucide="upload" class="w-4 h-4"></i>
                                                <span>Upload Image</span>
                                                <input type="file" id="setSeoOgImageUploadFile" accept="image/*" class="hidden" onchange="handleSeoOgImageUpload(event)">
                                            </label>
                                            <button type="button" onclick="clearSeoOgImage()" class="px-3.5 py-2.5 bg-white hover:bg-red-50 text-stone-600 hover:text-red-700 border border-stone-200 rounded-xl text-xs font-bold transition">
                                                ဖျက်မည်
                                            </button>
                                        </div>
                                        <p class="text-[11px] text-stone-400">အလွတ်ထားပါက ဆိုင် Logo ပုံကို အလိုအလျောက် အသုံးပြုပါမည်။</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-stone-100">
                            <div>
                                <label class="block font-bold mb-1">Google Search Console Verification Code</label>
                                <input type="text" id="setGoogleSiteVerification" placeholder="google-site-verification content value" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono">
                                <span class="text-[11px] text-stone-400">Google Search Console &gt; HTML tag ထဲမှ `content="..."` တန်ဖိုး</span>
                            </div>
                            <div>
                                <label class="block font-bold mb-1">Facebook Domain Verification Code</label>
                                <input type="text" id="setFacebookDomainVerification" placeholder="facebook-domain-verification content value" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono">
                                <span class="text-[11px] text-stone-400">Meta Business Suite &gt; Domain Verification ထဲမှ ကုဒ်</span>
                            </div>
                        </div>
                    </div>

                    <div class="text-right">
                        <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white font-bold py-3 px-6 rounded-2xl text-xs transition shadow-lg shadow-amber-600/30 flex items-center gap-2 ml-auto">
                            <i data-lucide="save" class="w-4 h-4"></i> 💾 ဆက်တင်များ အားလုံး သိမ်းဆည်းမည်
                        </button>
                    </div>
                </form>
            </section>

            <!-- ----------------------------------------------------------- -->
            <!-- 10. AI CHATBOT PANE -->
            <!-- ----------------------------------------------------------- -->
            <section id="pane-chatbot" class="pane space-y-6 hidden">
                <div class="p-5 bg-gradient-to-r from-emerald-50 via-teal-50 to-amber-50 border border-emerald-200 rounded-3xl flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
                    <div>
                        <h4 class="font-extrabold text-stone-900 text-sm flex items-center gap-2">
                            <span class="p-1.5 bg-emerald-600 text-white rounded-xl shadow-xs"><i data-lucide="bot" class="w-4 h-4"></i></span>
                            🤖 AI Chatbot Configuration (ဉာဏ်ရည်တု အကူအညီ စီမံခန့်ခွဲမှု)
                        </h4>
                        <p class="text-xs text-stone-600 mt-1">
                            ဝယ်ယူသူများ မေးမြန်းသမျှကို ၂၄ နာရီ မနားတမ်း ပြန်လည်ဖြေကြားပေးမည့် AI Provider (Gemini / OpenAI / Groq)၊ API Key နှင့် Prompt များကို စီမံနိုင်ပါသည်။
                        </p>
                    </div>
                    <label class="flex items-center gap-2.5 text-xs font-bold text-stone-800 cursor-pointer bg-white/90 px-4 py-2.5 rounded-2xl border border-emerald-200 shadow-xs shrink-0">
                        <input type="checkbox" id="adminBotEnabled" checked class="w-4 h-4 text-emerald-600 rounded focus:ring-emerald-500">
                        <span>Chatbot ဖွင့်ထားမည် (Active)</span>
                    </label>
                </div>

                <form onsubmit="handleSaveChatbot(event)" class="space-y-6">
                    <!-- AI Provider & Model -->
                    <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-xs space-y-4 text-xs">
                        <h5 class="font-bold text-sm text-stone-900 flex items-center gap-2 border-b pb-3">
                            <i data-lucide="cpu" class="w-4 h-4 text-emerald-600"></i> AI Provider နှင့် Model ရွေးချယ်ခြင်း
                        </h5>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-bold mb-1.5 uppercase tracking-wider text-stone-700">AI ဝန်ဆောင်မှု ပံ့ပိုးသူ (Provider)</label>
                                <select id="adminBotProvider" onchange="handleBotProviderChange()" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-white font-bold text-stone-800 focus:ring-2 focus:ring-emerald-500">
                                    <option value="gemini">Google Gemini API (အကြံပြုချက် - မြန်မာစာကျွမ်းကျင်ပြီး အခမဲ့ Key ရရှိနိုင်)</option>
                                    <option value="bedrock">Amazon Bedrock (AWS Bearer Token - ABSK...)</option>
                                    <option value="groq">Groq (Llama 3.3 70B - Ultra Fast အလွန်မြန်ဆန်)</option>
                                    <option value="openai">OpenAI (GPT-4o-mini / GPT-4o)</option>
                                    <option value="mock">Built-in Rule Engine (API Key မလိုပါ - မူလစနစ်)</option>
                                    <option value="custom">Custom OpenAI-Compatible API (OpenWebUI, Ollama, LM Studio)</option>
                                </select>
                                <p id="providerHintText" class="text-[11px] text-stone-500 mt-1.5"></p>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="block font-bold uppercase tracking-wider text-stone-700">Model Name (မော်ဒယ်အမည်)</label>
                                    <span id="modelStatusBadge" class="text-[11px] text-emerald-700 font-bold hidden"></span>
                                </div>
                                <div class="space-y-2">
                                    <div class="flex gap-2">
                                        <input type="text" id="adminBotModel" value="" placeholder="မော်ဒယ်အမည် ရိုက်ထည့်ပါ (သို့မဟုတ် Fetch Models နှိပ်ပါ)" class="flex-1 px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-stone-800">
                                        <select id="adminBotModelSelect" onchange="document.getElementById('adminBotModel').value = this.value;" class="flex-1 px-3.5 py-2.5 rounded-xl border border-emerald-400 bg-emerald-50 font-mono font-bold hidden">
                                            <!-- Dynamically populated from API -->
                                        </select>
                                        <button type="button" onclick="fetchAvailableModels()" id="btnFetchModels" class="px-3 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 border border-stone-300 rounded-xl font-bold flex items-center gap-1.5 transition shrink-0">
                                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5" id="fetchModelsIcon"></i>
                                            <span id="btnFetchModelsText">Fetch Models</span>
                                        </button>
                                        <button type="button" onclick="testAiConnection()" id="btnTestAiKey" class="px-3 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-300 rounded-xl font-bold flex items-center gap-1.5 transition shrink-0">
                                            <i data-lucide="zap" class="w-3.5 h-3.5"></i>
                                            <span id="btnTestAiKeyText">Test Key</span>
                                        </button>
                                    </div>
                                    <div id="aiConnectionTestResult" class="hidden p-2.5 rounded-xl text-xs font-semibold"></div>
                                    <p class="text-[11px] text-stone-400">Fetch Models ခလုတ်ကို နှိပ်၍ Provider API မှ Live Models များကို ဆွဲယူနိုင်ပါသည် (သို့မဟုတ် မိမိစိတ်ကြိုက် မော်ဒယ်အမည် ရိုက်ထည့်နိုင်ပါသည်)</p>
                                </div>
                            </div>
                        </div>

                        <!-- API Key, Region & Custom URL Containers -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                            <div id="adminApiKeyContainer">
                                <label class="block font-bold mb-1.5 uppercase tracking-wider text-stone-700 flex items-center justify-between">
                                    <span>API Key</span>
                                    <span id="apiKeyStatusBadge" class="text-[11px] font-normal text-stone-500"></span>
                                </label>
                                <div class="relative">
                                    <input type="password" id="adminBotApiKey" oninput="checkApiKeyMismatch()" placeholder="AI Provider မှ API Key ထည့်ပါ" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-stone-800 pr-10">
                                    <button type="button" onclick="toggleApiKeyVisibility()" class="absolute right-3 top-2.5 text-stone-400 hover:text-stone-700 p-1">
                                        <i data-lucide="eye" id="apiKeyEyeIcon" class="w-4 h-4"></i>
                                    </button>
                                </div>
                                <div id="apiKeyMismatchWarning" class="hidden mt-2 p-2.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs font-semibold leading-relaxed"></div>
                                <div class="flex items-center justify-between text-[11px] text-stone-500 mt-1.5">
                                    <span id="apiKeyLinkText"></span>
                                    <span class="text-stone-400">Database (fgkijemy_pontpont) တွင် လုံခြုံစွာ သိမ်းဆည်းပါသည်</span>
                                </div>
                            </div>

                            <div id="adminBedrockRegionContainer" class="hidden">
                                <label class="block font-bold mb-1.5 uppercase tracking-wider text-stone-700">AWS Bedrock Region</label>
                                <select id="adminBotRegion" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-stone-800 bg-white">
                                    <option value="us-east-1">us-east-1 (N. Virginia - အကြံပြုချက်)</option>
                                    <option value="us-west-2">us-west-2 (Oregon)</option>
                                    <option value="ap-southeast-1">ap-southeast-1 (Singapore)</option>
                                    <option value="eu-central-1">eu-central-1 (Frankfurt)</option>
                                </select>
                                <span class="text-[11px] text-stone-400 block mt-1.5">Amazon Bedrock မော်ဒယ်များ ခွင့်ပြုထားသော AWS Region</span>
                            </div>

                            <div id="adminApiUrlContainer" class="hidden">
                                <label class="block font-bold mb-1.5 uppercase tracking-wider text-stone-700">Custom API Base URL</label>
                                <input type="text" id="adminBotApiUrl" placeholder="https://api.example.com/v1" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-stone-800">
                                <span class="text-[11px] text-stone-400 block mt-1.5">OpenWebUI, Ollama သို့မဟုတ် Local LLM Base URL</span>
                            </div>
                        </div>
                    </div>

                    <!-- Bot Persona & Welcome Message -->
                    <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-xs space-y-4 text-xs">
                        <h5 class="font-bold text-sm text-stone-900 flex items-center gap-2 border-b pb-3">
                            <i data-lucide="message-square" class="w-4 h-4 text-amber-600"></i> Bot အချက်အလက်နှင့် ကြိုဆိုစကား
                        </h5>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-bold mb-1.5 uppercase tracking-wider text-stone-700">Bot အမည် (Bot Name)</label>
                                <input type="text" id="adminBotName" value="ပုံ့ပုံ့ AI အကူအညီ" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-bold text-stone-800">
                            </div>
                            <div>
                                <label class="block font-bold mb-1.5 uppercase tracking-wider text-stone-700">ပထမဆုံး နှုတ်ဆက်မည့် စကား (Welcome Message)</label>
                                <input type="text" id="adminBotWelcome" value="မင်္ဂလာပါရှင် 👋 ပုံ့ပုံ့ အိတ်ဆိုင် (မန္တလေး) မှ ကြိုဆိုပါတယ်။ ဘာများ ကူညီပေးရမလဲရှင်။" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-stone-800">
                            </div>
                        </div>
                    </div>

                    <!-- System Prompt Instructions -->
                    <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-xs space-y-4 text-xs">
                        <div class="flex items-center justify-between border-b pb-3">
                            <div>
                                <h5 class="font-bold text-sm text-stone-900 flex items-center gap-2">
                                    <i data-lucide="sparkles" class="w-4 h-4 text-purple-600"></i> AI System Prompt (လမ်းညွှန်ချက်များနှင့် ဆိုင်အချက်အလက်)
                                </h5>
                                <p class="text-xs text-stone-500 mt-0.5">AI က ဆိုင်အကြောင်း မေးခွန်းများ ဖြေကြားရာတွင် လိုက်နာရမည့် ဆိုင်လိပ်စာ၊ ဖုန်းနှင့် စည်းမျဉ်းများ</p>
                            </div>
                            <button type="button" onclick="resetDefaultPrompt()" class="px-3 py-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-xl font-bold flex items-center gap-1.5 transition">
                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i> မူလအတိုင်း ပြန်ထားမည်
                            </button>
                        </div>
                        <textarea id="adminBotSystemPrompt" rows="8" class="w-full p-3.5 rounded-2xl border border-stone-300 font-mono text-xs text-stone-800 leading-relaxed"></textarea>
                    </div>

                    <!-- Live Test Chat Box -->
                    <div class="bg-stone-900 text-white p-6 rounded-3xl border border-stone-800 shadow-md space-y-4 text-xs">
                        <div class="flex items-center justify-between border-b border-stone-800 pb-3">
                            <div class="flex items-center gap-2.5">
                                <span class="p-1.5 bg-emerald-500/20 text-emerald-400 rounded-xl"><i data-lucide="message-circle" class="w-4 h-4"></i></span>
                                <h5 class="font-black text-sm text-white">AI Chatbot စမ်းသပ်စကားပြောကြည့်ရန် (Live Test Chat)</h5>
                            </div>
                            <span class="text-[11px] text-stone-400">ဆက်တင်မသိမ်းမီ သို့မဟုတ် သိမ်းပြီးနောက် စမ်းသပ်နိုင်ပါသည်</span>
                        </div>
                        
                        <div id="adminTestChatOutput" class="min-h-[100px] max-h-[220px] overflow-y-auto p-4 bg-stone-950/70 rounded-2xl border border-stone-800/80 space-y-2.5 text-xs">
                            <div class="flex items-start gap-2">
                                <span class="text-emerald-400 font-bold shrink-0">🤖 Bot:</span>
                                <span class="text-stone-300">မင်္ဂလာပါရှင်! AI Chatbot ချိတ်ဆက်မှု အဆင်ပြေမပြေ စမ်းသပ်မေးမြန်းနိုင်ပါပြီရှင်။ (ဥပမာ- "ဆိုင်လိပ်စာ သိချင်ပါတယ်" သို့မဟုတ် "ပို့ခ ဘယ်လောက်လဲ")</span>
                            </div>
                        </div>

                        <div class="flex gap-2">
                            <input type="text" id="adminTestQuery" placeholder="စမ်းသပ်မေးခွန်း ရိုက်ထည့်ပါ (ဥပမာ- မင်္ဂလာပါ ဆိုင်ဘယ်မှာရှိလဲ)..." onkeydown="if(event.key==='Enter'){event.preventDefault();testAdminChatbot();}" class="flex-1 px-4 py-2.5 rounded-xl bg-stone-800 border border-stone-700 text-white text-xs placeholder:text-stone-500 focus:ring-2 focus:ring-emerald-500">
                            <button type="button" onclick="testAdminChatbot()" id="btnTestChat" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-bold flex items-center gap-1.5 transition shrink-0">
                                <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                <span id="btnTestChatText">စမ်းသပ်မေးမည်</span>
                            </button>
                        </div>
                    </div>

                    <!-- Facebook Messenger Integration Card -->
                    <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-xs space-y-5 text-xs">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b pb-4">
                            <div>
                                <h5 class="font-bold text-sm text-stone-900 flex items-center gap-2">
                                    <span class="p-1.5 bg-blue-600 text-white rounded-xl shadow-xs"><i data-lucide="facebook" class="w-4 h-4"></i></span>
                                    📱 Facebook Page Auto Messaging (Messenger AI ချိတ်ဆက်မှု)
                                </h5>
                                <p class="text-xs text-stone-500 mt-1">
                                    Facebook Page Messenger သို့ customer များ လာရောက်မေးမြန်းသမျှကို ဤ Live Chatbot AI ဖြင့် ၂၄ နာရီ Auto-Reply ပေးမည်။ အိတ်ပုံတောင်းပါကလည်း ဓာတ်ပုံနှင့်ဈေးနှုန်းများကို Carousel ဖြင့် အလိုအလျောက် ပြသပေးပါမည်။
                                </p>
                            </div>
                            <label class="flex items-center gap-2.5 text-xs font-bold text-blue-900 cursor-pointer bg-blue-50/80 px-4 py-2.5 rounded-2xl border border-blue-200 shadow-xs shrink-0">
                                <input type="checkbox" id="adminFbEnabled" class="w-4 h-4 text-blue-600 rounded focus:ring-blue-500">
                                <span>Facebook Auto-Reply ဖွင့်မည်</span>
                            </label>
                        </div>

                        <!-- Webhook URL & Verify Token (Meta App Setup) -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-bold mb-1.5 uppercase tracking-wider text-stone-700 flex items-center justify-between">
                                    <span>Webhook Callback URL (Meta Portal တွင် ထည့်ရန်)</span>
                                </label>
                                <div class="flex gap-2">
                                    <input type="text" id="adminFbWebhookUrl" readonly class="flex-1 px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-stone-800 bg-stone-50 text-[11px]" value="https://fgk.ije.mybluehost.me/api/webhook_facebook.php">
                                    <button type="button" onclick="copyFbWebhookUrl()" class="px-3 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 border border-stone-300 rounded-xl font-bold flex items-center gap-1.5 transition shrink-0">
                                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                        <span>Copy</span>
                                    </button>
                                </div>
                                <span class="text-[11px] text-stone-500 block mt-1.5">
                                    💡 Meta App Webhook Callback URL: <code>https://fgk.ije.mybluehost.me/api/webhook_facebook.php</code> (Bluehost Direct Server) သို့မဟုတ် <code>https://pontpontbagshop.com/api/webhook_facebook.php</code> ကို ထည့်သွင်းနိုင်ပါသည်
                                </span>
                            </div>

                            <div>
                                <label class="block font-bold mb-1.5 uppercase tracking-wider text-stone-700">Verify Token (Meta Verify စစ်ဆေးရန် ကုဒ်)</label>
                                <input type="text" id="adminFbVerifyToken" value="pontpont_fb_verify_2026" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-stone-800">
                                <span class="text-[11px] text-stone-400 block mt-1.5">Meta Portal တွင် Webhook Verify Token အဖြစ် ဤကုဒ်ကို ထည့်ပေးပါ</span>
                            </div>
                        </div>

                        <!-- Facebook Page Access Token & Verify Button -->
                        <div class="space-y-2">
                            <label class="block font-bold uppercase tracking-wider text-stone-700 flex items-center justify-between">
                                <span>Facebook Page Access Token (Page ချိတ်ဆက်မှု Token)</span>
                                <span id="fbTokenStatusBadge" class="text-[11px] font-normal text-stone-500"></span>
                            </label>
                            <div class="flex gap-2">
                                <div class="relative flex-1">
                                    <input type="password" id="adminFbToken" autocomplete="new-password" placeholder="EAA... (Meta Developer မှ Page Access Token ထည့်ပါ)" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-stone-800 pr-10 text-[11px]">
                                    <button type="button" onclick="toggleFbTokenVisibility()" class="absolute right-3 top-2.5 text-stone-400 hover:text-stone-700 p-1">
                                        <i data-lucide="eye" id="fbTokenEyeIcon" class="w-4 h-4"></i>
                                    </button>
                                </div>
                                <button type="button" onclick="testFacebookTokenConnection()" id="btnTestFbToken" class="px-4 py-2.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-xl font-bold flex items-center gap-1.5 transition shrink-0">
                                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                                    <span id="btnTestFbTokenText">ချိတ်ဆက်မှု စစ်ဆေးမည်</span>
                                </button>
                            </div>
                            <div id="fbTokenTestResult" class="hidden mt-2 p-3 rounded-2xl text-xs font-semibold"></div>
                            <span class="text-[11px] text-stone-400 block">Meta Developer > Messenger > Generate Token မှ မိမိ Page ရဲ့ Page Access Token ကို ထည့်ပါ (လမ်းညွှန်ကို connect facebook developer app.md တွင် ကြည့်နိုင်ပါသည်)</span>
                        </div>

                        <!-- Facebook App ID, App Secret & Meta App Review URLs -->
                        <div class="pt-3 border-t border-blue-200/70 space-y-3">
                            <div class="grid md:grid-cols-3 gap-3">
                                <div>
                                    <label class="block font-bold mb-1.5 uppercase tracking-wider text-stone-700">Facebook App ID (Meta App ID / fb:app_id)</label>
                                    <input type="text" id="adminFbAppId" autocomplete="off" inputmode="numeric" placeholder="1008552955061918" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-stone-800 text-[11px]">
                                    <span class="text-[11px] text-stone-400 block mt-1">Facebook Sharing (<code>fb:app_id</code>) နှင့် Facebook JS SDK (v27.0) အတွက်။</span>
                                </div>
                                <div>
                                    <label class="block font-bold mb-1.5 uppercase tracking-wider text-stone-700">Facebook Login Config ID (<code>config_id</code>)</label>
                                    <input type="text" id="adminFbLoginConfigId" autocomplete="off" inputmode="numeric" placeholder="Optional: Facebook Login for Business config_id" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-stone-800 text-[11px]">
                                    <span class="text-[11px] text-stone-400 block mt-1"><code>&lt;fb:login-button config_id="..."&gt;</code> အသုံးပြုလိုပါက Configuration ID ထည့်ပါ။</span>
                                </div>
                                <div>
                                    <label class="block font-bold mb-1.5 uppercase tracking-wider text-stone-700">Facebook App Secret (Data Deletion &amp; Webhook)</label>
                                    <div class="relative">
                                        <input type="password" id="adminFbAppSecret" autocomplete="new-password" placeholder="Meta App Dashboard > App Settings > Basic > App Secret" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-stone-800 pr-10 text-[11px]">
                                        <button type="button" onclick="toggleInputPasswordVisibility('adminFbAppSecret', 'fbSecretEyeIcon')" class="absolute right-3 top-2.5 text-stone-400 hover:text-stone-700 p-1">
                                            <i data-lucide="eye" id="fbSecretEyeIcon" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                    <span class="text-[11px] text-stone-400 block mt-1">Data Deletion (<code>signed_request</code>) နှင့် Webhook Signature စစ်ရန်။</span>
                                </div>
                            </div>

                            <div class="grid md:grid-cols-2 gap-3 text-[11px]">
                                <div>
                                    <label class="block font-bold mb-1 uppercase tracking-wider text-stone-700">Privacy Policy URL (Meta App Basic)</label>
                                    <div class="flex gap-1.5">
                                        <input type="text" id="adminFbPrivacyUrl" readonly value="https://pontpontbagshop.com/privacy-policy.php" class="w-full px-3 py-2 rounded-xl border border-stone-200 bg-stone-50 font-mono text-stone-700">
                                        <button type="button" onclick="copyAdminInputValue('adminFbPrivacyUrl', 'Privacy Policy URL')" class="px-3 py-2 bg-stone-200 hover:bg-stone-300 rounded-xl font-bold text-stone-700 shrink-0">Copy</button>
                                    </div>
                                </div>
                                <div>
                                    <label class="block font-bold mb-1 uppercase tracking-wider text-stone-700">Data Deletion Callback URL (Meta App Basic)</label>
                                    <div class="flex gap-1.5">
                                        <input type="text" id="adminFbDeletionCallbackUrl" readonly value="https://fgk.ije.mybluehost.me/api/data_deletion.php" class="w-full px-3 py-2 rounded-xl border border-stone-200 bg-stone-50 font-mono text-stone-700">
                                        <button type="button" onclick="copyAdminInputValue('adminFbDeletionCallbackUrl', 'Data Deletion Callback URL')" class="px-3 py-2 bg-stone-200 hover:bg-stone-300 rounded-xl font-bold text-stone-700 shrink-0">Copy</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Telegram Bot AI Auto Messaging Integration Card -->
                    <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-xs space-y-5 text-xs">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b pb-4">
                            <div>
                                <h5 class="font-bold text-sm text-stone-900 flex items-center gap-2">
                                    <span class="p-1.5 bg-sky-600 text-white rounded-xl shadow-xs"><i data-lucide="send" class="w-4 h-4"></i></span>
                                    ✈️ Telegram Bot Auto Messaging (Order Bot + Website AI ချိတ်ဆက်မှု)
                                </h5>
                                <p class="text-xs text-stone-500 mt-1">
                                    Order အချက်ပြ Telegram Bot ထံသို့ ဝယ်ယူသူများ စာပို့မေးမြန်းသမျှကို ဤ Website AI Chatbot ဖြင့် ၂၄ နာရီ Auto-Reply ဖြေကြားပေးမည်။ အိတ်ပုံတောင်းပါကလည်း ဓာတ်ပုံ၊ ဈေးနှုန်းနှင့် ဝဘ်ဆိုက်လင့်ခ်များကို အလိုအလျောက် ပေးပို့ပေးပါမည်။
                                </p>
                            </div>
                            <label class="flex items-center gap-2.5 text-xs font-bold text-sky-900 cursor-pointer bg-sky-50/80 px-4 py-2.5 rounded-2xl border border-sky-200 shadow-xs shrink-0">
                                <input type="checkbox" id="adminTgAiEnabled" class="w-4 h-4 text-sky-600 rounded focus:ring-sky-500">
                                <span>Telegram AI Auto-Reply ဖွင့်မည်</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-bold mb-1.5 uppercase tracking-wider text-stone-700">
                                    Telegram Webhook URL (HTTPS လိုအပ်သည်)
                                </label>
                                <div class="flex gap-2">
                                    <input type="text" id="adminTgWebhookUrl" class="flex-1 px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-stone-800 bg-stone-50 text-[11px]" value="https://pontpontbagshop.com/api/webhook_telegram.php">
                                    <button type="button" onclick="copyTgWebhookUrl()" class="px-3 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 border border-stone-300 rounded-xl font-bold flex items-center gap-1.5 transition shrink-0">
                                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                        <span>Copy</span>
                                    </button>
                                </div>
                                <span class="text-[11px] text-stone-500 block mt-1.5">
                                    💡 ဤ URL ကို Telegram Bot API တွင် Webhook အဖြစ် တစ်ချက်နှိပ်ရုံဖြင့် ချိတ်ဆက်ပေးပါမည်
                                </span>
                            </div>

                            <div>
                                <label class="block font-bold mb-1.5 uppercase tracking-wider text-stone-700">Webhook Secret Token (လုံခြုံရေး ကုဒ်)</label>
                                <input type="text" id="adminTgWebhookSecret" placeholder="အလွတ်ထားပါက အလိုအလျောက် ဖန်တီးပေးမည်" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-stone-800 text-[11px]">
                                <span class="text-[11px] text-stone-400 block mt-1.5">Telegram မှ ပို့သော Webhook request အစစ်အမှန် ဟုတ်/မဟုတ် စစ်ဆေးရန် Secret Token</span>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="block font-bold uppercase tracking-wider text-stone-700 flex items-center justify-between">
                                <span>Telegram Bot Token (Order Alert Bot Token နှင့် တူညီသည်)</span>
                                <span id="tgTokenStatusBadge" class="text-[11px] font-normal text-stone-500"></span>
                            </label>
                            <div class="flex flex-wrap gap-2">
                                <div class="relative flex-1 min-w-[220px]">
                                    <input type="password" id="adminTgBotToken" placeholder="123456789:ABCdefGHIjkl... (@BotFather မှ Token)" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-stone-800 pr-10 text-[11px]">
                                    <button type="button" onclick="toggleTgTokenVisibility()" class="absolute right-3 top-2.5 text-stone-400 hover:text-stone-700 p-1">
                                        <i data-lucide="eye" id="tgTokenEyeIcon" class="w-4 h-4"></i>
                                    </button>
                                </div>
                                <button type="button" onclick="setupTelegramWebhook()" id="btnSetupTgWebhook" class="px-4 py-2.5 bg-sky-600 hover:bg-sky-700 text-white rounded-xl font-bold flex items-center gap-1.5 transition shrink-0 shadow-xs">
                                    <i data-lucide="link" class="w-3.5 h-3.5"></i>
                                    <span id="btnSetupTgWebhookText">Webhook ချိတ်ဆက်မည်</span>
                                </button>
                                <button type="button" onclick="checkTelegramWebhookStatus()" id="btnCheckTgWebhook" class="px-3.5 py-2.5 bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 rounded-xl font-bold flex items-center gap-1.5 transition shrink-0">
                                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                                    <span id="btnCheckTgWebhookText">အခြေအနေ စစ်ဆေးမည်</span>
                                </button>
                            </div>
                            <div id="tgWebhookTestResult" class="hidden mt-2 p-3 rounded-2xl text-xs font-semibold"></div>
                            <span class="text-[11px] text-stone-400 block">Order Alert Settings တွင် ထည့်ထားသော Bot Token ကို အလိုအလျောက် မျှဝေသုံးစွဲပါသည် — Order Notification များကို Admin Chat ID သို့သာ ဆက်လက်ပေးပို့ပြီး Customer Chat များကို AI က သီးသန့် ပြန်လည်ဖြေကြားပေးပါမည်။</span>
                        </div>
                    </div>

                    <!-- Make.com AI Webhook Integration -->
                    <div class="bg-gradient-to-br from-violet-50 to-purple-50/40 border border-violet-200 rounded-3xl p-5 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-violet-200/60 pb-3">
                            <div>
                                <h4 class="text-sm font-black text-violet-950 flex items-center gap-2">
                                    <i data-lucide="workflow" class="w-4 h-4 text-violet-600"></i>
                                    ⚡ Make.com AI Webhook ချိတ်ဆက်မှု (Website AI Chatbot API)
                                </h4>
                                <p class="text-[11px] text-violet-700 mt-0.5">Make.com Scenario (HTTP Request Module) မှ Website AI Chatbot ကို တိုက်ရိုက် ချိတ်ဆက်မေးမြန်းနိုင်ပါသည်</p>
                            </div>
                            <label class="flex items-center gap-2 cursor-pointer shrink-0 bg-white px-3 py-1.5 rounded-xl border border-violet-200 shadow-xs">
                                <input type="checkbox" id="adminMakeAiEnabled" checked class="w-4 h-4 accent-violet-600 rounded">
                                <span class="text-xs font-bold text-violet-900">Make.com AI ဖွင့်ထားမည်</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                            <div class="bg-white p-3.5 rounded-2xl border border-violet-100">
                                <label class="block font-bold mb-1.5 uppercase tracking-wider text-stone-700">Make.com Webhook URL (POST)</label>
                                <div class="flex gap-2">
                                    <input type="text" id="adminMakeWebhookUrl" readonly class="flex-1 px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-stone-800 bg-stone-50 text-[11px]" value="https://pontpontbagshop.com/api/webhook_make.php">
                                    <button type="button" onclick="copyMakeWebhookUrl()" class="px-3 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 border border-stone-300 rounded-xl font-bold flex items-center gap-1.5 transition shrink-0">
                                        <i data-lucide="copy" class="w-3.5 h-3.5"></i> Copy
                                    </button>
                                </div>
                                <span class="text-[11px] text-stone-400 block mt-1.5">Make.com &gt; HTTP &gt; Make a request (Method: <code>POST</code>, Body type: <code>Raw / JSON</code>) တွင် ထည့်ပါ</span>
                            </div>

                            <div class="bg-white p-3.5 rounded-2xl border border-violet-100">
                                <label class="block font-bold mb-1.5 uppercase tracking-wider text-stone-700">Webhook Secret Token (Optional လုံခြုံရေးကုဒ်)</label>
                                <div class="flex gap-2">
                                    <input type="text" id="adminMakeWebhookSecret" placeholder="အလွတ်ထားပါက Secret မလိုဘဲ တိုက်ရိုက်သုံးနိုင်သည်" class="flex-1 px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-stone-800 text-[11px]">
                                    <button type="button" onclick="generateMakeWebhookSecret()" class="px-3 py-2 bg-violet-50 hover:bg-violet-100 text-violet-700 border border-violet-200 rounded-xl font-bold shrink-0 transition">
                                        Generate
                                    </button>
                                </div>
                                <span class="text-[11px] text-stone-400 block mt-1.5">ထည့်ထားပါက Make.com Header <code>X-Webhook-Secret</code> တွင် တူညီအောင် ထည့်ပေးရပါမည်</span>
                            </div>
                        </div>

                        <div class="bg-white p-3.5 rounded-2xl border border-violet-100 space-y-2 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="text-[11px] text-stone-600">
                                    <b>JSON Body ဥပမာ:</b> <code class="bg-stone-100 px-2 py-0.5 rounded">{"message": "ဘေးလွယ်အိတ် ဈေးဘယ်လောက်လဲ", "sessionId": "make-user-1", "userName": "Customer"}</code>
                                </div>
                                <button type="button" onclick="testMakeWebhook()" id="btnTestMakeWebhook" class="px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white rounded-xl font-bold flex items-center gap-1.5 transition shrink-0 shadow-xs">
                                    <i data-lucide="play" class="w-3.5 h-3.5"></i>
                                    <span id="btnTestMakeWebhookText">Make.com Webhook စမ်းသပ်မည်</span>
                                </button>
                            </div>
                            <div id="makeWebhookTestResult" class="hidden mt-2 p-3 rounded-2xl text-xs font-semibold"></div>
                        </div>
                    </div>

                    <!-- ManyChat AI Webhook Integration -->
                    <div class="bg-gradient-to-br from-emerald-50 to-teal-50/40 border border-emerald-200 rounded-3xl p-5 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-emerald-200/60 pb-3">
                            <div>
                                <h4 class="text-sm font-black text-emerald-950 flex items-center gap-2">
                                    <i data-lucide="bot" class="w-4 h-4 text-emerald-600"></i>
                                    🤖 ManyChat AI Webhook ချိတ်ဆက်မှု (Facebook Auto-Reply + Website AI)
                                </h4>
                                <p class="text-[11px] text-emerald-700 mt-0.5">ManyChat External Request (Dynamic Content v2) မှတစ်ဆင့် Facebook Messenger Auto-Reply ကို Website AI Chatbot နှင့် တိုက်ရိုက် ချိတ်ဆက်နိုင်ပါသည်</p>
                            </div>
                            <label class="flex items-center gap-2 cursor-pointer shrink-0 bg-white px-3 py-1.5 rounded-xl border border-emerald-200 shadow-xs">
                                <input type="checkbox" id="adminManychatAiEnabled" checked class="w-4 h-4 accent-emerald-600 rounded">
                                <span class="text-xs font-bold text-emerald-900">ManyChat AI ဖွင့်ထားမည်</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                            <div class="bg-white p-3.5 rounded-2xl border border-emerald-100">
                                <label class="block font-bold mb-1.5 uppercase tracking-wider text-stone-700">ManyChat External Request URL (POST)</label>
                                <div class="flex gap-2">
                                    <input type="text" id="adminManychatWebhookUrl" readonly class="flex-1 px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-stone-800 bg-stone-50 text-[11px]" value="https://pontpontbagshop.com/api/webhook_manychat.php">
                                    <button type="button" onclick="copyManychatWebhookUrl()" class="px-3 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 border border-stone-300 rounded-xl font-bold flex items-center gap-1.5 transition shrink-0">
                                        <i data-lucide="copy" class="w-3.5 h-3.5"></i> Copy
                                    </button>
                                </div>
                                <span class="text-[11px] text-stone-400 block mt-1.5">ManyChat &gt; Actions &gt; External Request (Request Type: <code>POST</code>) တွင် ထည့်ပါ</span>
                            </div>

                            <div class="bg-white p-3.5 rounded-2xl border border-emerald-100">
                                <label class="block font-bold mb-1.5 uppercase tracking-wider text-stone-700">Webhook Secret Token (Optional လုံခြုံရေးကုဒ်)</label>
                                <div class="flex gap-2">
                                    <input type="text" id="adminManychatWebhookSecret" placeholder="အလွတ်ထားပါက Secret မလိုဘဲ တိုက်ရိုက်သုံးနိုင်သည်" class="flex-1 px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-stone-800 text-[11px]">
                                    <button type="button" onclick="generateManychatWebhookSecret()" class="px-3 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-xl font-bold shrink-0 transition">
                                        Generate
                                    </button>
                                </div>
                                <span class="text-[11px] text-stone-400 block mt-1.5">ထည့်ထားပါက ManyChat Header <code>X-Webhook-Secret</code> တွင် တူညီအောင် ထည့်ပေးရပါမည်</span>
                            </div>
                        </div>

                        <div class="bg-white p-3.5 rounded-2xl border border-emerald-100 space-y-2 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="text-[11px] text-stone-600 leading-relaxed">
                                    <b>ManyChat Body (JSON):</b> <code class="bg-stone-100 px-2 py-0.5 rounded">{"message": "{{last_input_text}}", "user_id": "{{user_id}}", "name": "{{full_name}}"}</code><br>
                                    <span class="text-stone-500">Response Mapping တွင် <code>$.replyPlain</code> (သို့မဟုတ်) Dynamic Content (<code>v2</code>) ဖြင့် အိတ်ပုံ Gallery Card များပါ တိုက်ရိုက်ပြသနိုင်ပါသည်။</span>
                                </div>
                                <button type="button" onclick="testManychatWebhook()" id="btnTestManychatWebhook" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold flex items-center gap-1.5 transition shrink-0 shadow-xs">
                                    <i data-lucide="play" class="w-3.5 h-3.5"></i>
                                    <span id="btnTestManychatWebhookText">ManyChat Webhook စမ်းသပ်မည်</span>
                                </button>
                            </div>
                            <div id="manychatWebhookTestResult" class="hidden mt-2 p-3 rounded-2xl text-xs font-semibold"></div>
                        </div>
                    </div>

                    <!-- Submit Actions -->
                    <div class="text-right">
                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 px-7 rounded-2xl text-xs transition shadow-lg shadow-emerald-600/30 flex items-center gap-2 ml-auto">
                            <i data-lucide="save" class="w-4 h-4"></i> 💾 AI Chatbot ဆက်တင်များ သိမ်းဆည်းမည်
                        </button>
                    </div>
                </form>
            </section>

            <!-- ----------------------------------------------------------- -->
            <!-- 11. COMMUNITY MODERATION PANE -->
            <!-- ----------------------------------------------------------- -->
            <section id="pane-community" class="pane space-y-6 hidden">
                <!-- Moderation Rules & Settings -->
                <form onsubmit="saveCommunityModerationSettings(event)" class="bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-4 text-xs">
                    <div class="flex items-center justify-between border-b pb-3">
                        <h5 class="font-bold text-sm text-stone-900 flex items-center gap-2">
                            <i data-lucide="shield-alert" class="w-4 h-4 text-purple-600"></i> Community Social Network စည်းကမ်း နှင့် ထိန်းသိမ်းရေး ဆက်တင်များ
                        </h5>
                        <button type="button" onclick="loadCommunityModerationData()" class="px-3 py-1.5 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold transition">↻ Refresh</button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-center gap-2.5 p-3 rounded-2xl bg-stone-50 border border-stone-200 cursor-pointer">
                            <input type="checkbox" id="setCommEnabled" class="w-4 h-4 accent-purple-600 rounded">
                            <span class="font-bold text-stone-800">Community Social Network ကို ဖွင့်ထားမည်</span>
                        </label>
                        <label class="flex items-center gap-2.5 p-3 rounded-2xl bg-stone-50 border border-stone-200 cursor-pointer">
                            <input type="checkbox" id="setCommAllowCreateGroup" class="w-4 h-4 accent-purple-600 rounded">
                            <span class="font-bold text-stone-800">Customer များ Group Chat အသစ် ဖန်တီးခွင့်ပြုမည်</span>
                        </label>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">တားမြစ်ထားသော ရိုင်းစိုင်းသည့် စကားလုံးများ (Blocked Words — ကော်မာ `,` သို့မဟုတ် Line ခြား၍ ထည့်ပါ)</label>
                        <textarea id="setCommBlockedWords" rows="2" placeholder="ဥပမာ - spam, scam, ရိုင်းစိုင်းသည့်စကားလုံး..." class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono text-xs"></textarea>
                        <span class="text-[11px] text-stone-400">ဤစကားလုံးများ ပါဝင်သည့် မက်ဆေ့ချ်များကို Group Chat နှင့် Private Chat တွင် အလိုအလျောက် ပိတ်ပင်တားမြစ်ပေးပါမည်။</span>
                    </div>
                    <div class="text-right">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold shadow-sm transition">
                            💾 Community ဆက်တင် သိမ်းဆည်းမည်
                        </button>
                    </div>
                </form>

                <!-- User Reports Queue -->
                <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-3 text-xs">
                    <h5 class="font-bold text-sm text-stone-900 flex items-center gap-2 border-b pb-3">
                        <i data-lucide="flag" class="w-4 h-4 text-rose-600"></i> တိုင်ကြားထားသော မက်ဆေ့ချ်များ နှင့် အသုံးပြုသူများ (User Reports)
                    </h5>
                    <div id="commAdminReportsList" class="space-y-2.5 max-h-80 overflow-y-auto">
                        <p class="text-stone-400 italic">Loading reports...</p>
                    </div>
                </div>

                <!-- Members Moderation (Ban / Unban / Mute) -->
                <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-3 text-xs">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b pb-3">
                        <h5 class="font-bold text-sm text-stone-900 flex items-center gap-2">
                            <i data-lucide="users" class="w-4 h-4 text-amber-600"></i> အသုံးပြုသူများ ထိန်းချုပ်ရန် (Ban / Mute / Unban Members)
                        </h5>
                        <input type="text" id="commModMemberSearch" oninput="renderCommunityModerationMembers()" placeholder="အမည် သို့မဟုတ် Email ဖြင့် ရှာရန်..." class="sm:w-64 px-3 py-1.5 rounded-xl border border-stone-300 text-xs">
                    </div>
                    <div id="commAdminMembersList" class="space-y-2 max-h-96 overflow-y-auto">
                        <p class="text-stone-400 italic">Loading members...</p>
                    </div>
                </div>

                <!-- Recent Group Messages Moderation -->
                <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-3 text-xs">
                    <h5 class="font-bold text-sm text-stone-900 flex items-center gap-2 border-b pb-3">
                        <i data-lucide="message-square-warning" class="w-4 h-4 text-stone-700"></i> နောက်ဆုံး Group Chat မက်ဆေ့ချ်များ စစ်ဆေး/ဖျက်ရန်
                    </h5>
                    <div id="commAdminMessagesList" class="space-y-2 max-h-80 overflow-y-auto">
                        <p class="text-stone-400 italic">Loading messages...</p>
                    </div>
                </div>
            </section>

            <!-- ----------------------------------------------------------- -->
            <!-- 12. AI DIGITAL MARKETING PLAN TOOLS PANE -->
            <!-- ----------------------------------------------------------- -->
            <section id="pane-marketing" class="pane space-y-6 hidden">
                <!-- Gemini API Connection Status Banner -->
                <div id="mktGeminiStatusBanner" class="p-4 rounded-2xl border bg-stone-50 border-stone-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-fuchsia-100 text-fuchsia-700 flex items-center justify-center shrink-0">
                            <i data-lucide="sparkles" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h5 class="font-bold text-stone-900 text-sm">AI Digital Marketing Studio (Gemini API)</h5>
                            <p id="mktGeminiStatusText" class="text-stone-500 mt-0.5">Chat အတွက် ထည့်သွင်းထားသော Gemini API Key နှင့် ဆိုင်၏ Live Product/Price ဒေတာများကို တိုက်ရိုက်ချိတ်ဆက် အသုံးပြုပါသည်။</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" onclick="loadMarketingPlans(true)" class="px-3 py-1.5 rounded-xl bg-white border border-stone-300 hover:bg-stone-100 text-stone-700 font-bold transition">↻ Refresh</button>
                        <button type="button" id="mktGoChatbotBtn" onclick="switchTab('chatbot')" class="hidden px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold transition">⚙️ Gemini Key ထည့်ရန်</button>
                    </div>
                </div>

                <!-- Tool Selector Pills -->
                <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                    <button type="button" onclick="selectMarketingTool('full_plan')" id="mktToolBtn-full_plan" class="mkt-tool-btn p-3.5 rounded-2xl border-2 border-fuchsia-600 bg-fuchsia-50 text-left transition shadow-xs">
                        <div class="flex items-center gap-2 font-extrabold text-xs text-fuchsia-900">
                            <span>🎯</span>
                            <span>Full Marketing Plan</span>
                        </div>
                        <p class="text-[11px] text-fuchsia-700/80 mt-1">Campaign နှင့် ၃၀ ရက်စာ Marketing Plan အပြည့်အစုံ</p>
                    </button>
                    <button type="button" onclick="selectMarketingTool('content_calendar')" id="mktToolBtn-content_calendar" class="mkt-tool-btn p-3.5 rounded-2xl border border-stone-200 bg-white hover:border-stone-300 text-left transition">
                        <div class="flex items-center gap-2 font-extrabold text-xs text-stone-800">
                            <span>📅</span>
                            <span>Content Calendar</span>
                        </div>
                        <p class="text-[11px] text-stone-500 mt-1">Facebook / TikTok နေ့စဉ် Post အစီအစဉ် ဇယား</p>
                    </button>
                    <button type="button" onclick="selectMarketingTool('ad_copy')" id="mktToolBtn-ad_copy" class="mkt-tool-btn p-3.5 rounded-2xl border border-stone-200 bg-white hover:border-stone-300 text-left transition">
                        <div class="flex items-center gap-2 font-extrabold text-xs text-stone-800">
                            <span>✍️</span>
                            <span>Ad Copy & Captions</span>
                        </div>
                        <p class="text-[11px] text-stone-500 mt-1">ကြော်ငြာစာသား နှင့် TikTok Video Script ၃ မျိုး</p>
                    </button>
                    <button type="button" onclick="selectMarketingTool('promo_strategy')" id="mktToolBtn-promo_strategy" class="mkt-tool-btn p-3.5 rounded-2xl border border-stone-200 bg-white hover:border-stone-300 text-left transition">
                        <div class="flex items-center gap-2 font-extrabold text-xs text-stone-800">
                            <span>🎁</span>
                            <span>Promo & Sales Boost</span>
                        </div>
                        <p class="text-[11px] text-stone-500 mt-1">Bundle, Flash Sale နှင့် ရောင်းအားမြှင့် နည်းဗျူဟာ</p>
                    </button>
                    <button type="button" onclick="selectMarketingTool('image_gen')" id="mktToolBtn-image_gen" class="mkt-tool-btn p-3.5 rounded-2xl border border-stone-200 bg-white hover:border-stone-300 text-left transition">
                        <div class="flex items-center gap-2 font-extrabold text-xs text-stone-800">
                            <span>🖼️</span>
                            <span>AI Image Studio</span>
                        </div>
                        <p class="text-[11px] text-stone-500 mt-1">ကြော်ငြာပုံ၊ Product Poster နှင့် Lifestyle ပုံများ ဖန်တီးရန်</p>
                    </button>
                    <button type="button" onclick="selectMarketingTool('video_gen')" id="mktToolBtn-video_gen" class="mkt-tool-btn p-3.5 rounded-2xl border border-stone-200 bg-white hover:border-stone-300 text-left transition">
                        <div class="flex items-center gap-2 font-extrabold text-xs text-stone-800">
                            <span>🎬</span>
                            <span>AI Video Studio (Veo)</span>
                        </div>
                        <p class="text-[11px] text-stone-500 mt-1">TikTok / Reels / FB ကြော်ငြာ Video Clip များ ဖန်တီးရန်</p>
                    </button>
                </div>

                <!-- Generator Form + Output Grid (Text Marketing Tools) -->
                <div id="mktTextPlanGrid" class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                    <!-- Left: Generator Inputs -->
                    <form onsubmit="generateMarketingPlan(event)" class="xl:col-span-5 bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-4 text-xs">
                        <div class="flex items-center justify-between border-b pb-3">
                            <h5 id="mktFormTitle" class="font-bold text-sm text-stone-900 flex items-center gap-2">
                                <i data-lucide="wand-2" class="w-4 h-4 text-fuchsia-600"></i> Full Marketing Plan ဆွဲရန်
                            </h5>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-stone-100 text-stone-600">Live Shop Data ချိတ်ဆက်ပြီး</span>
                        </div>

                        <div>
                            <label class="block font-bold text-stone-700 mb-1">အဓိက ဦးစားပေး ပစ္စည်း (Focus Product)</label>
                            <select id="mktProductId" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-white focus:ring-2 focus:ring-fuchsia-500 focus:outline-none">
                                <option value="all">ဆိုင်ရှိ ပစ္စည်းအားလုံး / Best Sellers (All Products)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-stone-700 mb-1">ရည်မှန်းချက် (Campaign Goal)</label>
                            <select id="mktGoal" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-white focus:ring-2 focus:ring-fuchsia-500 focus:outline-none">
                                <option value="အရောင်းမြှင့်တင်ရန် (Sales Boost & Direct Orders)">အရောင်းမြှင့်တင်ရန် (Sales Boost & Direct Orders)</option>
                                <option value="အိတ်ဒီဇိုင်းအသစ် မိတ်ဆက်ရန် (New Arrival Launch)">အိတ်ဒီဇိုင်းအသစ် မိတ်ဆက်ရန် (New Arrival Launch)</option>
                                <option value="ဆိုင် Brand လူသိများစေရန် (Brand Awareness & Followers)">ဆိုင် Brand လူသိများစေရန် (Brand Awareness & Followers)</option>
                                <option value="လက်ကား ဝယ်ယူသူ/ကိုယ်စားလှယ် ရှာဖွေရန် (Wholesale 5+ pcs Push)">လက်ကား ဝယ်ယူသူ/ကိုယ်စားလှယ် ရှာဖွေရန် (Wholesale 5+ pcs)</option>
                                <option value="လစဉ်/ရာသီပွဲတော် Promotion (Seasonal / Payday Sale)">လစဉ်/ရာသီပွဲတော် Promotion (Seasonal / Payday Sale)</option>
                                <option value="Stock ကျန်ပစ္စည်းများ အမြန်ရောင်းထုတ်ရန် (Stock Clearance)">Stock ကျန်ပစ္စည်းများ အမြန်ရောင်းထုတ်ရန် (Stock Clearance)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-stone-700 mb-1">ပစ်မှတ်ထားမည့် ဖောက်သည် (Target Audience)</label>
                            <input type="text" id="mktAudience" value="ရုံးဝန်ထမ်း အမျိုးသမီးများနှင့် ဖက်ရှင်စိတ်ဝင်စားသူများ (အသက် ၂၀-၄၀)" placeholder="ဥပမာ - တက္ကသိုလ်ကျောင်းသူများ၊ ရုံးတက်အမျိုးသမီးများ..." class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 focus:ring-2 focus:ring-fuchsia-500 focus:outline-none">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-stone-700 mb-1">Platform များ</label>
                                <select id="mktPlatforms" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-white focus:ring-2 focus:ring-fuchsia-500 focus:outline-none">
                                    <option value="Facebook, TikTok & Telegram">Facebook + TikTok + Telegram</option>
                                    <option value="Facebook Page & Messenger">Facebook Page & Messenger</option>
                                    <option value="TikTok (Short Videos & Live)">TikTok (Short Videos & Live)</option>
                                    <option value="Facebook, Instagram & TikTok">Facebook + Instagram + TikTok</option>
                                    <option value="Telegram Channel & Broadcast">Telegram Channel & Broadcast</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-stone-700 mb-1">ကာလအပိုင်းအခြား (Duration)</label>
                                <select id="mktDuration" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-white focus:ring-2 focus:ring-fuchsia-500 focus:outline-none">
                                    <option value="30 Days (1 Month)">၃၀ ရက်စာ (30 Days)</option>
                                    <option value="14 Days (2 Weeks)">၁၄ ရက်စာ (14 Days)</option>
                                    <option value="7 Days (1 Week)">၇ ရက်စာ (7 Days)</option>
                                    <option value="3-Day Flash Campaign">၃ ရက် Flash Sale</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-stone-700 mb-1">ကြော်ငြာ Budget (Ad Budget)</label>
                                <select id="mktBudget" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-white focus:ring-2 focus:ring-fuchsia-500 focus:outline-none">
                                    <option value="Organic Only (0 Ks - Boost မသုံးပါ)">Organic Only (Boost မသုံးပါ)</option>
                                    <option value="Starter (100,000 - 300,000 Ks/month)">Starter (၁ သိန်း - ၃ သိန်း ကျပ်)</option>
                                    <option value="Medium (300,000 - 800,000 Ks/month)" selected>Medium (၃ သိန်း - ၈ သိန်း ကျပ်)</option>
                                    <option value="Growth (800,000 - 2,000,000 Ks/month)">Growth (၈ သိန်း - ၂၀ သိန်း ကျပ်)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-stone-700 mb-1">စာသားပုံစံ (Tone & Language)</label>
                                <select id="mktLanguage" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-white focus:ring-2 focus:ring-fuchsia-500 focus:outline-none">
                                    <option value="my">မြန်မာစာ (Burmese Primary)</option>
                                    <option value="bilingual">မြန်မာ + English တွဲဖက်</option>
                                    <option value="en">English Only</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-stone-700 mb-1">စတိုင် (Brand Tone)</label>
                            <select id="mktTone" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-white focus:ring-2 focus:ring-fuchsia-500 focus:outline-none">
                                <option value="Friendly, Trendy & Trustworthy (ရင်းနှီးဖော်ရွေပြီး ခေတ်မီသော)">ရင်းနှီးဖော်ရွေပြီး ခေတ်မီသော (Friendly & Trendy)</option>
                                <option value="Luxury, Elegant & Premium (တန်ဖိုးမြင့် အဆင့်အတန်းရှိသော)">တန်ဖိုးမြင့် အဆင့်အတန်းရှိသော (Luxury & Elegant)</option>
                                <option value="Urgent Promo & High Energy (အထူးလျှော့ဈေး ဆွဲဆောင်မှုပြင်းသော)">အထူးလျှော့ဈေး ဆွဲဆောင်မှုပြင်းသော (Urgent Promo)</option>
                                <option value="Informative & Wholesale B2B (လက်ကားစီးပွားရေး အကျိုးအမြတ်ပြသော)">လက်ကားစီးပွားရေး အကျိုးအမြတ်ပြသော (Wholesale B2B)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-stone-700 mb-1">ထပ်ဆောင်း မှတ်ချက် / Special Offer (Optional)</label>
                            <textarea id="mktExtraNotes" rows="2" placeholder="ဥပမာ - မန္တလေးမြို့တွင်း Free Delivery ပေးမည်၊ ၅၀,၀၀၀ ကျပ်အထက် ဝယ်လျှင် ၁၀% လျှော့ပေးမည်..." class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 focus:ring-2 focus:ring-fuchsia-500 focus:outline-none"></textarea>
                        </div>

                        <button type="submit" id="mktGenerateBtn" class="w-full py-3 rounded-xl bg-gradient-to-r from-fuchsia-600 to-purple-600 hover:from-fuchsia-700 hover:to-purple-700 text-white font-extrabold text-xs shadow-md transition flex items-center justify-center gap-2">
                            <i data-lucide="sparkles" class="w-4 h-4"></i>
                            <span>Gemini AI ဖြင့် Marketing Plan ရေးဆွဲမည်</span>
                        </button>
                    </form>

                    <!-- Right: Generated Output Preview -->
                    <div class="xl:col-span-7 bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-3">
                            <div>
                                <h5 id="mktOutputTitle" class="font-bold text-sm text-stone-900">AI Marketing Plan ရလဒ်</h5>
                                <p id="mktOutputMeta" class="text-[11px] text-stone-400">ဘယ်ဘက်မှ အချက်အလက်များ ရွေးချယ်ပြီး Generate ခလုတ်ကို နှိပ်ပါ။</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="copyMarketingOutput()" id="mktCopyBtn" class="hidden px-3 py-1.5 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold transition">📋 Copy</button>
                                <button type="button" onclick="downloadMarketingOutput()" id="mktDownloadBtn" class="hidden px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition">⬇️ Download (.md)</button>
                            </div>
                        </div>

                        <div id="mktOutputLoading" class="hidden py-16 text-center space-y-3">
                            <div class="w-10 h-10 border-4 border-fuchsia-200 border-t-fuchsia-600 rounded-full animate-spin mx-auto"></div>
                            <p class="text-xs font-bold text-fuchsia-700">Gemini AI သည် ဆိုင်၏ Live Product/Price များကို ဖတ်ရှုပြီး Marketing Plan ရေးဆွဲနေပါသည်...</p>
                            <p class="text-[11px] text-stone-400">ခေတ္တ (၁၀ - ၂၅ စက္ကန့်ခန့်) စောင့်ဆိုင်းပေးပါ</p>
                        </div>

                        <div id="mktOutputError" class="hidden p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold"></div>

                        <div id="mktOutputBody" class="prose prose-sm max-w-none text-stone-800 text-xs leading-relaxed min-h-[320px] max-h-[680px] overflow-y-auto pr-1">
                            <div class="py-16 text-center text-stone-400 space-y-2">
                                <i data-lucide="sparkles" class="w-10 h-10 mx-auto text-stone-300"></i>
                                <p class="font-bold text-stone-500">Digital Marketing Plan မထုတ်ရသေးပါ</p>
                                <p class="text-[11px]">Full Plan, Content Calendar, Ad Copy သို့မဟုတ် Promo Strategy တစ်ခုခုကို ရွေးချယ်၍ ထုတ်ယူနိုင်ပါသည်။</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- AI Image & Video Studio Grid (Shown when image_gen or video_gen is selected) -->
                <div id="mktMediaStudioGrid" class="hidden grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                    <!-- Left: Image / Video Form -->
                    <form onsubmit="generateMarketingMedia(event)" class="xl:col-span-5 bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-4 text-xs">
                        <div class="flex items-center justify-between border-b pb-3">
                            <h5 id="mktMediaFormTitle" class="font-bold text-sm text-stone-900 flex items-center gap-2">
                                <i data-lucide="image" class="w-4 h-4 text-fuchsia-600"></i> AI Image Studio
                            </h5>
                            <span id="mktMediaEngineBadge" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-fuchsia-100 text-fuchsia-800">Gemini Image</span>
                        </div>

                        <div>
                            <label class="block font-bold text-stone-700 mb-1">အိတ်/ကုန်ပစ္စည်း ရွေးချယ်ရန် (Optional Focus Product)</label>
                            <select id="mktMediaProductId" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-white focus:ring-2 focus:ring-fuchsia-500 focus:outline-none">
                                <option value="all">အထွေထွေ ဖက်ရှင်/အိတ် ကြော်ငြာ (General Brand Visual)</option>
                            </select>
                        </div>

                        <div id="mktMediaUseRefWrap" class="p-3 rounded-2xl bg-fuchsia-50/70 border border-fuchsia-200 flex items-center gap-2.5">
                            <input type="checkbox" id="mktMediaUseRef" checked class="w-4 h-4 accent-fuchsia-600 rounded">
                            <label for="mktMediaUseRef" class="font-bold text-fuchsia-950 cursor-pointer">
                                ရွေးချယ်ထားသော အိတ်ပုံအစစ်ကို Reference အဖြစ် ထည့်သုံးမည် (Product Photo Fusion)
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-stone-700 mb-1">စတိုင် (Visual Style)</label>
                                <select id="mktMediaStyle" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-white focus:ring-2 focus:ring-fuchsia-500 focus:outline-none">
                                    <option value="Luxury Studio Product Photography, warm golden lighting, marble podium">Luxury Studio (စတူဒီယို အဆင့်မြင့်)</option>
                                    <option value="Chic Lifestyle Cafe & City Street Fashion, natural sunlight">Lifestyle Cafe / Street Fashion</option>
                                    <option value="Modern Social Media Sale Poster, clean pastel aesthetic, high contrast">Social Media Promo Poster</option>
                                    <option value="Minimalist Editorial Boutique Display, soft cream & beige tones">Minimalist Editorial (ရိုးရှင်းခန့်ညား)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-stone-700 mb-1">အချိုးအစား (Aspect Ratio)</label>
                                <select id="mktMediaAspectRatio" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-white focus:ring-2 focus:ring-fuchsia-500 focus:outline-none">
                                    <option value="1:1">1:1 (Facebook / IG Square Post)</option>
                                    <option value="4:5">4:5 (Facebook / IG Portrait)</option>
                                    <option value="9:16">9:16 (TikTok / Reels / Story)</option>
                                    <option value="16:9">16:9 (Facebook Cover / YouTube)</option>
                                </select>
                            </div>
                        </div>

                        <div id="mktVideoDurationWrap" class="hidden">
                            <label class="block font-bold text-stone-700 mb-1">ဗီဒီယို ကြာချိန် (Video Duration)</label>
                            <select id="mktVideoDuration" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 bg-white focus:ring-2 focus:ring-fuchsia-500 focus:outline-none">
                                <option value="8">8 Seconds (Full Commercial Clip)</option>
                                <option value="5">5 Seconds (Fast Social Hook)</option>
                            </select>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="font-bold text-stone-700">မြင်ကွင်း ဖော်ပြချက် (Prompt)</label>
                                <button type="button" onclick="fillSampleMediaPrompt()" class="text-[11px] font-bold text-fuchsia-700 hover:underline">✨ Sample Prompt ထည့်ရန်</button>
                            </div>
                            <textarea id="mktMediaPrompt" rows="4" placeholder="ဥပမာ - A stylish woman holding a luxury cream leather tote bag walking in a sunlit modern boutique, warm cinematic lighting, 4k..." class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 focus:ring-2 focus:ring-fuchsia-500 focus:outline-none"></textarea>
                            <span class="text-[10px] text-stone-400">အင်္ဂလိပ် သို့မဟုတ် မြန်မာဘာသာဖြင့် မြင်ကွင်းကို ရေးသားနိုင်ပါသည် (English prompt သည် ပိုမိုတိကျသော ပုံ/ဗီဒီယို ရလဒ်ရရှိစေပါသည်)။</span>
                        </div>

                        <button type="submit" id="mktMediaGenerateBtn" class="w-full py-3 rounded-xl bg-gradient-to-r from-fuchsia-600 to-indigo-600 hover:from-fuchsia-700 hover:to-indigo-700 text-white font-extrabold text-xs shadow-md transition flex items-center justify-center gap-2">
                            <i data-lucide="image-plus" class="w-4 h-4"></i>
                            <span>Gemini AI ဖြင့် ပုံဖန်တီးမည်</span>
                        </button>
                    </form>

                    <!-- Right: Media Preview -->
                    <div class="xl:col-span-7 bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-3">
                            <div>
                                <h5 id="mktMediaOutputTitle" class="font-bold text-sm text-stone-900">AI Media Preview</h5>
                                <p id="mktMediaOutputMeta" class="text-[11px] text-stone-400">ဖန်တီးလိုက်သော ပုံ သို့မဟုတ် ဗီဒီယိုကို ဤနေရာတွင် တိုက်ရိုက်ကြည့်ရှုနိုင်ပါသည်။</p>
                            </div>
                            <a id="mktMediaDownloadBtn" href="#" download class="hidden px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition">⬇️ Download</a>
                        </div>

                        <div id="mktMediaLoading" class="hidden py-16 text-center space-y-3">
                            <div class="w-10 h-10 border-4 border-fuchsia-200 border-t-fuchsia-600 rounded-full animate-spin mx-auto"></div>
                            <p id="mktMediaLoadingTitle" class="text-xs font-bold text-fuchsia-700">Gemini AI ဖြင့် ဖန်တီးနေပါသည်...</p>
                            <p id="mktMediaLoadingSub" class="text-[11px] text-stone-400">ခေတ္တ စောင့်ဆိုင်းပေးပါ</p>
                        </div>

                        <div id="mktMediaError" class="hidden p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold"></div>

                        <div id="mktMediaPreviewBody" class="min-h-[320px] flex items-center justify-center rounded-2xl bg-stone-50 border border-dashed border-stone-200 p-4 overflow-hidden">
                            <div class="py-12 text-center text-stone-400 space-y-2">
                                <i data-lucide="film" class="w-10 h-10 mx-auto text-stone-300"></i>
                                <p class="font-bold text-stone-500 text-xs">ပုံ သို့မဟုတ် ဗီဒီယို မထုတ်ရသေးပါ</p>
                                <p class="text-[11px]">ဘယ်ဘက်မှ Prompt ရေးသားပြီး Generate ခလုတ်ကို နှိပ်ပါ။</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Generated Media Gallery -->
                <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-4 text-xs">
                    <div class="flex items-center justify-between border-b pb-3">
                        <h5 class="font-bold text-sm text-stone-900 flex items-center gap-2">
                            <i data-lucide="gallery-horizontal-end" class="w-4 h-4 text-indigo-600"></i> AI ဖြင့် ဖန်တီးထားသော ပုံနှင့် ဗီဒီယိုများ (Media Gallery)
                        </h5>
                        <span id="mktMediaCountBadge" class="px-2.5 py-0.5 rounded-full bg-stone-100 text-stone-600 font-bold text-[11px]">0 items</span>
                    </div>
                    <div id="mktMediaGalleryList" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                        <p class="text-stone-400 italic">Loading media...</p>
                    </div>
                </div>

                <!-- Saved Plans History -->
                <div class="bg-white p-6 rounded-3xl border border-stone-200 shadow-sm space-y-4 text-xs">
                    <div class="flex items-center justify-between border-b pb-3">
                        <h5 class="font-bold text-sm text-stone-900 flex items-center gap-2">
                            <i data-lucide="history" class="w-4 h-4 text-fuchsia-600"></i> သိမ်းဆည်းထားသော Marketing Plan မှတ်တမ်းများ
                        </h5>
                        <span id="mktSavedCountBadge" class="px-2.5 py-0.5 rounded-full bg-stone-100 text-stone-600 font-bold text-[11px]">0 plans</span>
                    </div>
                    <div id="mktSavedPlansList" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <p class="text-stone-400 italic">Loading saved plans...</p>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Slip Inspection & Verification Modal -->
    <div id="slipViewModal" onclick="if(event.target===this)closeSlipModal()" class="fixed inset-0 z-50 bg-stone-900/80 backdrop-blur-sm flex items-start sm:items-center justify-center p-2 sm:p-4 hidden overflow-y-auto">
        <div class="bg-white max-w-4xl w-full rounded-3xl p-4 sm:p-6 shadow-2xl border border-stone-200 space-y-4 my-auto max-h-[94vh] overflow-y-auto">
            <!-- Modal Header -->
            <div class="flex items-center justify-between gap-3 border-b border-stone-200 pb-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                        <i data-lucide="scan-eye" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h5 class="font-black text-sm sm:text-base text-stone-900">ငွေလွှဲပြေစာ တိုက်ဆိုင်စစ်ဆေးခြင်း (Payment Slip Verification)</h5>
                            <span id="slipModalOrderStatusBadge" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Pending</span>
                        </div>
                        <p class="text-xs text-stone-500 truncate" id="slipModalOrderInfo"></p>
                    </div>
                </div>
                <button type="button" onclick="closeSlipModal()" class="p-2 text-stone-400 hover:text-stone-700 rounded-xl hover:bg-stone-100 transition cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Two-Column Inspection Body -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- Left Column: Interactive Slip Image Viewer -->
                <div class="lg:col-span-7 flex flex-col space-y-2.5">
                    <!-- Image Controls Toolbar -->
                    <div class="flex flex-wrap items-center justify-between gap-2 bg-stone-100 px-3 py-2 rounded-2xl border border-stone-200 text-xs">
                        <div class="flex items-center gap-1">
                            <button type="button" onclick="adjustSlipZoom(-0.25)" title="Zoom Out" class="p-1.5 rounded-lg bg-white hover:bg-stone-200 border border-stone-200 text-stone-700 font-bold transition cursor-pointer">
                                <i data-lucide="zoom-out" class="w-3.5 h-3.5"></i>
                            </button>
                            <span id="slipZoomLevelText" class="px-2 font-mono font-bold text-[11px] text-stone-700 min-w-[46px] text-center">100%</span>
                            <button type="button" onclick="adjustSlipZoom(0.25)" title="Zoom In" class="p-1.5 rounded-lg bg-white hover:bg-stone-200 border border-stone-200 text-stone-700 font-bold transition cursor-pointer">
                                <i data-lucide="zoom-in" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button" onclick="rotateSlipImage()" title="Rotate 90°" class="px-2 py-1.5 rounded-lg bg-white hover:bg-stone-200 border border-stone-200 text-stone-700 font-bold flex items-center gap-1 transition cursor-pointer ml-1">
                                <i data-lucide="rotate-cw" class="w-3.5 h-3.5"></i>
                                <span class="text-[11px]">လှည့်မည်</span>
                            </button>
                            <button type="button" onclick="resetSlipTransform()" title="Reset View" class="px-2 py-1.5 rounded-lg bg-white hover:bg-stone-200 border border-stone-200 text-stone-600 text-[11px] font-bold transition cursor-pointer">
                                Reset
                            </button>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <a id="slipModalOpenFullLink" href="#" target="_blank" rel="noopener" class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-blue-50 border border-stone-200 text-blue-700 font-bold text-[11px] flex items-center gap-1 transition">
                                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                <span>ပုံအပြည့်</span>
                            </a>
                            <a id="slipModalDownloadLink" href="#" download class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-stone-200 border border-stone-200 text-stone-700 font-bold text-[11px] flex items-center gap-1 transition">
                                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                <span>Save</span>
                            </a>
                            <button type="button" id="slipModalReplaceBtn" onclick="triggerAdminAttachSlip(activeSlipOrderId)" class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-amber-50 border border-stone-200 text-amber-800 font-bold text-[11px] flex items-center gap-1 transition cursor-pointer">
                                <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                                <span>ပုံလဲမည်</span>
                            </button>
                        </div>
                    </div>

                    <!-- Slip Image Stage -->
                    <div id="slipImageViewport" class="bg-stone-900 rounded-2xl p-3 min-h-[300px] max-h-[62vh] overflow-auto flex items-center justify-center relative border border-stone-800">
                        <img id="slipModalImg" src="" alt="Customer Payment Slip" onclick="toggleSlipQuickZoom()" class="max-w-full max-h-[56vh] mx-auto rounded-xl shadow-lg transition-transform duration-200 cursor-zoom-in select-none" onerror="handleSlipModalImgError()" onload="handleSlipModalImgLoad()">
                        <div id="slipModalNoImgBox" class="hidden text-center py-12 px-4 space-y-3 text-stone-300">
                            <i data-lucide="image-off" class="w-10 h-10 mx-auto text-stone-500"></i>
                            <p id="slipModalNoImgText" class="text-xs font-bold">ဤအော်ဒါတွင် ငွေလွှဲပြေစာပုံ မရှိသေးပါ (သို့မဟုတ်) ပုံဖိုင် ဖတ်၍မရပါ။</p>
                            <button type="button" onclick="triggerAdminAttachSlip(activeSlipOrderId)" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold inline-flex items-center gap-1.5 transition cursor-pointer">
                                <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                                <span>ပြေစာပုံ တွဲတင်မည်</span>
                            </button>
                        </div>
                    </div>
                    <p class="text-[11px] text-stone-400 text-center">💡 ပုံကို နှိပ်၍ အကြီးချဲ့ကြည့်နိုင်သည် (Click image to zoom in/out)</p>
                </div>

                <!-- Right Column: Order & Payment Cross-Check & Verification Actions -->
                <div class="lg:col-span-5 flex flex-col justify-between space-y-3.5 text-xs">
                    <div class="space-y-3">
                        <!-- Expected Transfer Amount Box -->
                        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold text-amber-900 uppercase tracking-wider">စစ်ဆေးရမည့် ကျသင့်ငွေ ပမာဏ</span>
                                <span id="slipModalPaymentMethodBadge" class="px-2.5 py-0.5 rounded-lg bg-blue-600 text-white font-extrabold text-[11px]">KPay</span>
                            </div>
                            <p id="slipModalExpectedTotal" class="text-2xl font-black text-amber-800">0 Ks</p>
                            <p id="slipModalAmountBreakdown" class="text-[11px] text-amber-700 hidden"></p>
                        </div>

                        <!-- Transaction Reference & Customer Summary -->
                        <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200 space-y-2 text-stone-700">
                            <div class="flex items-center justify-between gap-2 pb-2 border-b border-stone-200/80">
                                <div>
                                    <span class="text-[10px] font-bold text-stone-400 uppercase block">Transaction Ref (နောက်ဆုံး ၆ လုံး)</span>
                                    <span id="slipModalTxRef" class="font-mono font-black text-sm text-stone-900">N/A</span>
                                </div>
                                <button type="button" id="slipModalCopyRefBtn" onclick="copySlipModalTxRef()" class="px-2.5 py-1 rounded-lg bg-white hover:bg-stone-100 border border-stone-300 text-[11px] font-bold text-stone-700 flex items-center gap-1 transition cursor-pointer">
                                    <i data-lucide="copy" class="w-3 h-3"></i>
                                    <span>Copy</span>
                                </button>
                            </div>
                            <div class="space-y-1 text-[11px]">
                                <p><strong class="text-stone-900">ဝယ်ယူသူ:</strong> <span id="slipModalCustomerName"></span> (<a id="slipModalCustomerPhone" href="#" class="text-amber-700 font-bold underline"></a>)</p>
                                <p><strong class="text-stone-900">လိပ်စာ:</strong> <span id="slipModalCustomerAddress"></span></p>
                                <p><strong class="text-stone-900">အော်ဒါတင်ချိန်:</strong> <span id="slipModalCreatedAt"></span></p>
                                <p><strong class="text-stone-900">မှာယူသည့်ပစ္စည်း:</strong> <span id="slipModalItemsSummary" class="text-stone-600"></span></p>
                            </div>
                        </div>

                        <!-- Current Slip Verification Status -->
                        <div id="slipModalVerifyStatusBox" class="p-3 rounded-2xl border text-xs space-y-1"></div>

                        <!-- Verification Note -->
                        <div>
                            <label for="slipModalNoteInput" class="block font-bold text-stone-700 mb-1">စစ်ဆေးချက် မှတ်စု (Optional Note)</label>
                            <input type="text" id="slipModalNoteInput" placeholder="ဥပမာ - KPay ငွေဝင်ပြီး မှန်ကန်သည် / ငွေပမာဏ မကိုက်ညီပါ..." class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        </div>
                    </div>

                    <!-- Verification Action Buttons -->
                    <div class="space-y-2 pt-3 border-t border-stone-200">
                        <button type="button" id="btnSlipApproveAndConfirm" onclick="handleVerifySlipFromModal('verified', true)" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-md shadow-emerald-600/20 flex items-center justify-center gap-2 transition cursor-pointer">
                            <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                            <span>ပြေစာ မှန်ကန်သည် + Order အတည်ပြုမည် (Confirm)</span>
                        </button>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" id="btnSlipApproveOnly" onclick="handleVerifySlipFromModal('verified', false)" class="py-2 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-300 font-bold text-xs flex items-center justify-center gap-1.5 transition cursor-pointer">
                                <i data-lucide="shield-check" class="w-3.5 h-3.5 text-emerald-600"></i>
                                <span>ပြေစာသာ အတည်ပြုမည်</span>
                            </button>
                            <button type="button" id="btnSlipReject" onclick="handleVerifySlipFromModal('rejected', false)" class="py-2 px-3 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-bold text-xs flex items-center justify-center gap-1.5 transition cursor-pointer">
                                <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                                <span>ပြေစာ ပယ်ချမည်</span>
                            </button>
                        </div>
                        <div class="flex items-center justify-between pt-1">
                            <button type="button" id="btnSlipResetPending" onclick="handleVerifySlipFromModal('pending', false)" class="text-[11px] font-bold text-stone-500 hover:text-stone-800 underline cursor-pointer hidden">
                                ↺ စစ်ဆေးဆဲ (Unverified) သို့ ပြန်ထားမည်
                            </button>
                            <button type="button" onclick="closeSlipModal()" class="ml-auto px-4 py-1.5 bg-stone-200 hover:bg-stone-300 text-stone-800 font-bold rounded-xl transition cursor-pointer">
                                ပိတ်မည် (Close)
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Invoice Printable Modal -->
    <div id="invoiceModal" class="fixed inset-0 z-50 bg-stone-900/80 backdrop-blur-sm flex items-start sm:items-center justify-center p-2 sm:p-4 hidden overflow-y-auto">
        <div class="bg-white max-w-2xl w-full rounded-3xl p-4 sm:p-6 md:p-8 shadow-2xl border border-stone-200 max-h-[92vh] overflow-y-auto space-y-5 my-auto">
            <div class="flex items-center justify-between flex-wrap gap-2 border-b pb-3 no-print">
                <div class="flex items-center gap-2">
                    <i data-lucide="printer" class="w-5 h-5 text-amber-600"></i>
                    <h5 class="font-black text-sm sm:text-base text-stone-900">အော်ဒါ ပြေစာ (Order Invoice)</h5>
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="window.print()" class="px-3 sm:px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-md shadow-amber-600/20">
                        <i data-lucide="printer" class="w-4 h-4"></i> 🖨️ ပုံနှိပ်မည် (Print)
                    </button>
                    <button onclick="closeInvoiceModal()" class="p-2 text-stone-400 hover:text-stone-700 rounded-xl hover:bg-stone-100">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            <!-- Printable Area -->
            <div id="invoicePrintArea" class="bg-white p-1 sm:p-2 md:p-4 text-stone-800 space-y-5 font-sans">
                <!-- Shop Header -->
                <div class="flex flex-col sm:flex-row justify-between items-start gap-4 border-b-2 border-amber-600 pb-4">
                    <div class="space-y-1">
                        <img id="invShopLogo" src="assets/images/pontpont_logo.jpg" alt="Pont Pont Bag Shop" class="h-12 sm:h-14 w-auto max-w-[220px] object-contain mb-1.5" onerror="this.src='assets/images/pontpont_logo.jpg'">
                        <div class="text-[11px] text-stone-600 space-y-0.5 leading-snug">
                            <p><strong class="text-stone-800">ပင်မဆိုင်:</strong> ၆၅ လမ်း၊ ၁၀၇ လမ်းနှင့် ၁၀၈ လမ်းကြား၊ မန္တလေးမြို့။</p>
                            <p><strong class="text-stone-800">ဆိုင်ခွဲ (၂):</strong> ၇၃ လမ်း၊ ၃၆ လမ်းနှင့် ၃၇ လမ်းကြား၊ မန္တလေးမြို့။</p>
                            <p><strong class="text-stone-800">ဆိုင်ခွဲ (၃):</strong> ၇၈ လမ်း (ရန်ကုန်-မန္တလေး လမ်းမကြီး)၊ တံခွန်တိုင်ဈေးအနီး၊ မန္တလေးမြို့။</p>
                        </div>
                        <p class="text-xs text-stone-600 pt-0.5">ဖုန်း: <span id="invShopPhones" class="font-bold">09-963000502, 09-750072752</span></p>
                    </div>
                    <div class="sm:text-right">
                        <span class="inline-block bg-amber-100 text-amber-900 text-xs font-black uppercase px-3 py-1 rounded-full mb-1">INVOICE / ပြေစာ</span>
                        <p class="font-mono font-bold text-sm text-stone-900 mt-1" id="invOrderId">#PP-2026-0000</p>
                        <p class="text-[11px] text-stone-500" id="invDate">Date: 2026-11-23</p>
                        <p class="text-xs font-bold mt-1"><span class="px-2 py-0.5 rounded text-[11px]" id="invStatusBadge">Confirmed</span></p>
                    </div>
                </div>

                <!-- Customer Details -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs bg-stone-50 p-4 rounded-2xl border border-stone-200">
                    <div>
                        <p class="text-stone-400 text-[10px] font-bold uppercase tracking-wider mb-1">ပို့ဆောင်မည့်သူ (Deliver To)</p>
                        <p class="font-bold text-stone-900 text-sm" id="invCustomerName"></p>
                        <p class="text-stone-600 mt-0.5" id="invCustomerPhone"></p>
                        <p class="text-stone-600 mt-0.5" id="invCustomerAddress"></p>
                    </div>
                    <div class="sm:text-right">
                        <p class="text-stone-400 text-[10px] font-bold uppercase tracking-wider mb-1">ငွေချေမှု အချက်အလက် (Payment)</p>
                        <p class="font-bold text-stone-900" id="invPaymentMethod"></p>
                        <p class="font-mono text-stone-600 text-[11px]" id="invTxRef"></p>
                        <p class="text-stone-500 italic mt-1 text-[11px]" id="invNote"></p>
                    </div>
                </div>

                <!-- Items Table -->
                <div class="overflow-x-auto">
                <table class="w-full text-xs text-left min-w-[480px]">
                    <thead>
                        <tr class="border-b-2 border-stone-200 text-stone-500 font-bold text-[11px]">
                            <th class="py-2.5">စဉ်</th>
                            <th class="py-2.5">ID Code</th>
                            <th class="py-2.5">ပစ္စည်းအမည်</th>
                            <th class="py-2.5">အရောင်</th>
                            <th class="py-2.5 text-center">အရေအတွက်</th>
                            <th class="py-2.5 text-right">နှုန်း (Ks)</th>
                            <th class="py-2.5 text-right">ကျသင့်ငွေ (Ks)</th>
                        </tr>
                    </thead>
                    <tbody id="invItemsTable" class="divide-y divide-stone-100">
                    </tbody>
                </table>
                </div>

                <!-- Summary -->
                <div class="flex justify-end pt-2">
                    <div class="w-64 space-y-1.5 text-xs text-stone-600">
                        <div class="flex justify-between">
                            <span>ပစ္စည်းစုစုပေါင်း:</span>
                            <span class="font-bold text-stone-900" id="invSubtotal">0 Ks</span>
                        </div>
                        <div class="flex justify-between text-emerald-600" id="invDiscountRow">
                            <span>လျှော့ဈေး (Discount):</span>
                            <span class="font-bold" id="invDiscount">-0 Ks</span>
                        </div>
                        <div class="flex justify-between" id="invDeliveryFeeRow">
                            <span>ပို့ဆောင်ခ (Delivery Fee):</span>
                            <span class="font-bold text-stone-900" id="invDeliveryFee">0 Ks</span>
                        </div>
                        <div class="flex justify-between border-t-2 border-stone-900 pt-2 text-sm font-black text-amber-700">
                            <span>စုစုပေါင်း ကျသင့်ငွေ:</span>
                            <span id="invTotal">0 Ks</span>
                        </div>
                    </div>
                </div>

                <!-- Footer Policies -->
                <div class="border-t border-stone-200 pt-4 text-center text-[11px] text-stone-500 space-y-1">
                    <p class="font-bold text-stone-700">ပုံ့ပုံ့ အိတ်ဆိုင်အား အားပေးမှုကို အထူးပင် ကျေးဇူးတင်ရှိပါသည်! 🙏</p>
                    <p>ပစ္စည်းချို့ယွင်းချက် တစ်စုံတစ်ရာ ရှိပါက ပစ္စည်းလက်ခံရရှိပြီး (၃) ရက်အတွင်း ဆက်သွယ်လဲလှယ်နိုင်ပါသည်။</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Print Modal (A4 Printable Accounting Report) -->
    <div id="reportPrintModal" class="fixed inset-0 z-50 bg-stone-900/80 backdrop-blur-sm flex items-start sm:items-center justify-center p-2 sm:p-4 hidden overflow-y-auto">
        <div class="bg-white max-w-3xl w-full rounded-3xl p-4 sm:p-6 md:p-8 shadow-2xl border border-stone-200 space-y-6 my-auto text-stone-900 text-xs max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between flex-wrap gap-2 border-b pb-4 no-print">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 bg-amber-600 text-white rounded-xl"><i data-lucide="printer" class="w-4 h-4"></i></span>
                    <h4 class="font-black text-sm text-stone-900">စာရင်းချုပ် Print အစမ်းကြည့်ရှုခြင်း (Print Preview)</h4>
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="window.print()" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-xl transition flex items-center gap-1.5 shadow-xs">
                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                        <span>Print အခုထုတ်မည်</span>
                    </button>
                    <button onclick="closeReportPrintModal()" class="p-2 text-stone-400 hover:text-stone-700 rounded-xl hover:bg-stone-100 transition">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <!-- Printable Sheet Area -->
            <div id="reportPrintArea" class="space-y-6">
                <!-- Shop Header -->
                <div class="flex flex-col sm:flex-row items-start justify-between gap-3 border-b-2 border-stone-900 pb-4">
                    <div>
                        <h2 class="text-xl font-black text-stone-900">ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး</h2>
                        <p class="text-xs text-stone-600 mt-0.5">ပင်မဆိုင်: ၆၅ လမ်း၊ ၁၀၇×၁၀၈ လမ်းကြား၊ မန္တလေးမြို့ • ဖုန်း: 09-963000502</p>
                        <p class="text-[11px] text-stone-500 font-mono mt-0.5">Pont Pont Luxury Handbags • Accounting & Sales Statement</p>
                    </div>
                    <div class="sm:text-right">
                        <span class="inline-block bg-stone-900 text-amber-400 px-3 py-1 rounded-lg text-xs font-black uppercase" id="printReportTitleBadge">အပတ်စဉ် စာရင်းချုပ်</span>
                        <p class="text-[11px] text-stone-500 mt-1" id="printReportDateGenerated"></p>
                    </div>
                </div>

                <!-- Period Summary Details -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-stone-50 p-4 rounded-2xl border border-stone-200 text-center">
                    <div>
                        <span class="text-[10px] text-stone-500 font-bold block uppercase">စုစုပေါင်း ရောင်းရငွေ</span>
                        <span id="printRepRev" class="text-base font-black text-stone-900">0 Ks</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-stone-500 font-bold block uppercase">အော်ဒါအရေအတွက်</span>
                        <span id="printRepOrders" class="text-base font-black text-stone-900">0</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-stone-500 font-bold block uppercase">ပို့ပြီး (Delivered)</span>
                        <span id="printRepDelivered" class="text-base font-black text-emerald-700">0</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-stone-500 font-bold block uppercase">ပို့ခ စုစုပေါင်း</span>
                        <span id="printRepDeliveryFee" class="text-base font-black text-blue-700">0 Ks</span>
                    </div>
                </div>

                <!-- Breakdown Table for Print -->
                <div>
                    <h5 class="font-bold text-xs uppercase tracking-wider text-stone-700 mb-2">အသေးစိတ် ဇယားချုပ်:</h5>
                    <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-[11px] min-w-[520px]">
                        <thead>
                            <tr class="bg-stone-100 border-b border-stone-300 font-bold">
                                <th class="p-2" id="printThPeriod">ကာလ (Period)</th>
                                <th class="p-2">ရက်စွဲ (Dates)</th>
                                <th class="p-2 text-center">အော်ဒါ</th>
                                <th class="p-2 text-center">ပို့ပြီး</th>
                                <th class="p-2 text-right">ပို့ခ</th>
                                <th class="p-2 text-right">လျှော့ငွေ</th>
                                <th class="p-2 text-right font-black">ရောင်းရငွေ (Ks)</th>
                            </tr>
                        </thead>
                        <tbody id="printRepTableBody" class="divide-y divide-stone-200">
                        </tbody>
                        <tfoot id="printRepTableFoot" class="border-t-2 border-stone-900 font-black">
                        </tfoot>
                    </table>
                    </div>
                </div>

                <!-- Signatures -->
                <div class="pt-8 grid grid-cols-2 gap-8 text-center text-xs">
                    <div>
                        <p class="text-stone-400 mb-10">......................................................</p>
                        <p class="font-bold text-stone-800">စာရင်းစစ်ဆေးသူ (Accountant)</p>
                    </div>
                    <div>
                        <p class="text-stone-400 mb-10">......................................................</p>
                        <p class="font-bold text-stone-800">ဆိုင်ရှင် / မန်နေဂျာ (Shop Owner)</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Coupon Modal -->
    <div id="couponModal" class="fixed inset-0 z-50 bg-stone-900/80 backdrop-blur-sm flex items-center justify-center p-4 hidden">
        <div class="bg-white max-w-md w-full rounded-3xl p-6 shadow-2xl border border-stone-200 space-y-4 text-xs">
            <div class="flex items-center justify-between border-b pb-3">
                <h5 class="font-black text-sm text-stone-900">ကူပွန်အသစ် ထည့်သွင်းခြင်း</h5>
                <button onclick="closeCouponModal()" class="text-stone-400 hover:text-stone-700">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <form onsubmit="handleSaveCoupon(event)" class="space-y-3">
                <div>
                    <label class="block font-bold mb-1">ကူပွန်ကုဒ် (Coupon Code) *</label>
                    <input type="text" id="cpnCode" placeholder="ဥပမာ: SUMMER20" required class="w-full px-3 py-2 rounded-xl border border-stone-300 font-mono uppercase font-bold">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold mb-1">အမျိုးအစား (Type)</label>
                        <select id="cpnType" class="w-full px-3 py-2 rounded-xl border border-stone-300 bg-white">
                            <option value="percent">ရာခိုင်နှုန်း (%)</option>
                            <option value="fixed">ငွေပမာဏ (Ks)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">လျှော့ပေးနှုန်း (Value) *</label>
                        <input type="number" id="cpnValue" placeholder="10 သို့မဟုတ် 5000" required class="w-full px-3 py-2 rounded-xl border border-stone-300">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold mb-1">အနည်းဆုံး ဝယ်ယူငွေ (Ks)</label>
                        <input type="number" id="cpnMinOrder" value="0" class="w-full px-3 py-2 rounded-xl border border-stone-300">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">အသုံးပြုခွင့် အကြိမ် (Limit)</label>
                        <input type="number" id="cpnLimit" value="0" placeholder="0 = အကန့်အသတ်မရှိ" class="w-full px-3 py-2 rounded-xl border border-stone-300">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t">
                    <button type="button" onclick="closeCouponModal()" class="px-4 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 font-bold">မလုပ်တော့ပါ</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold shadow-md shadow-amber-600/20">သိမ်းဆည်းမည်</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add/Edit Payment Method Modal -->
    <div id="paymentModal" class="fixed inset-0 z-50 bg-stone-900/80 backdrop-blur-sm flex items-center justify-center p-4 hidden">
        <div class="bg-white max-w-lg w-full rounded-3xl p-6 shadow-2xl border border-stone-200 space-y-4 text-xs max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b pb-3">
                <h5 id="paymentModalTitle" class="font-black text-sm text-stone-900">ငွေချေနည်းလမ်း အသစ်ထည့်သွင်းခြင်း</h5>
                <button type="button" onclick="closePaymentModal()" class="text-stone-400 hover:text-stone-700">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <form onsubmit="handleSavePaymentMethod(event)" class="space-y-3.5">
                <input type="hidden" id="pmId">
                <input type="hidden" id="pmQrCodeUrl">

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold mb-1 text-stone-700">ကုဒ် (Code / Identifier) *</label>
                        <input type="text" id="pmCode" placeholder="ဥပမာ: KPay, Wave, CBPay" required class="w-full px-3 py-2 rounded-xl border border-stone-300 font-mono font-bold">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-stone-700">အမျိုးအစား (Type) *</label>
                        <select id="pmType" onchange="handlePaymentTypeChange()" class="w-full px-3 py-2 rounded-xl border border-stone-300 bg-white font-medium">
                            <option value="transfer">မိုဘိုင်းပိုက်ဆံအိတ် / ငွေလွှဲ (KPay, Wave)</option>
                            <option value="banking">ဘဏ်ငွေလွှဲ (CB, AYA, KBZ Bank)</option>
                            <option value="cod">အိမ်အရောက်ငွေချေ (Cash on Delivery)</option>
                            <option value="other">အခြားနည်းလမ်း (Other)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold mb-1 text-stone-700">နည်းလမ်းအမည် (မြန်မာ) *</label>
                        <input type="text" id="pmNameMm" placeholder="ဥပမာ: KBZPay (ငွေလွှဲ)" required class="w-full px-3 py-2 rounded-xl border border-stone-300">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-stone-700">နည်းလမ်းအမည် (English) *</label>
                        <input type="text" id="pmName" placeholder="ဥပမာ: KBZPay / WavePay" required class="w-full px-3 py-2 rounded-xl border border-stone-300">
                    </div>
                </div>

                <div id="pmAccountFields" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold mb-1 text-stone-700">အကောင့်ပိုင်ရှင်အမည် (Account Name)</label>
                        <input type="text" id="pmAccountName" placeholder="ဥပမာ: Ma Pont Pont (မပုံ့)" class="w-full px-3 py-2 rounded-xl border border-stone-300">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-stone-700">အကောင့် / ဖုန်းနံပါတ် (Account / Phone)</label>
                        <input type="text" id="pmAccountNumber" placeholder="ဥပမာ: 09963000502" class="w-full px-3 py-2 rounded-xl border border-stone-300 font-mono font-bold">
                    </div>
                </div>

                <div>
                    <label class="block font-bold mb-1 text-stone-700">ငွေပေးချေရန် လမ်းညွှန်ချက် (Instructions)</label>
                    <textarea id="pmInstructions" rows="2" placeholder="ဥပမာ: KBZPay ဖြင့် ငွေလွှဲပြီးပါက ပြေစာ Screenshot တင်ပေးပါရန်" class="w-full px-3 py-2 rounded-xl border border-stone-300"></textarea>
                </div>

                <div id="pmQrSection" class="p-3 bg-stone-50 rounded-2xl border border-stone-200 space-y-2">
                    <label class="block font-bold text-stone-700">ငွေလွှဲ QR Code ပုံ (QR Code Image - Optional)</label>
                    <div class="flex items-center gap-3">
                        <div id="pmQrPreviewWrapper" class="w-16 h-16 bg-white border border-stone-300 rounded-xl flex items-center justify-center overflow-hidden shrink-0 relative">
                            <img id="pmQrPreviewImg" src="" alt="QR" class="w-full h-full object-contain hidden">
                            <i id="pmQrPreviewPlaceholder" data-lucide="qr-code" class="w-8 h-8 text-stone-400"></i>
                        </div>
                        <div class="flex-1 space-y-1">
                            <input type="file" id="pmQrFileInput" accept="image/*" onchange="handleQrFileSelect(event)" class="text-[11px] text-stone-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-amber-600 file:text-white hover:file:bg-amber-700 cursor-pointer">
                            <div class="flex gap-2">
                                <button type="button" id="btnRemoveQr" onclick="removePmQr()" class="text-[11px] text-red-600 font-bold hover:underline hidden">QR ဖျက်မည်</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-1">
                    <div>
                        <label class="block font-bold mb-1 text-stone-700">ဦးစားပေး အစဉ်လိုက် (Sort Order)</label>
                        <input type="number" id="pmSortOrder" value="1" min="0" class="w-full px-3 py-2 rounded-xl border border-stone-300">
                    </div>
                    <div class="space-y-2 pt-4">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" id="pmRequiresSlip" class="w-4 h-4 rounded text-amber-600 focus:ring-amber-500">
                            <span class="font-bold text-stone-800">ပြေစာ Slip တင်ရန် လိုအပ်သည်</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" id="pmIsActive" checked class="w-4 h-4 rounded text-amber-600 focus:ring-amber-500">
                            <span class="font-bold text-emerald-700">ဖွင့်ထားမည် (Active)</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t">
                    <button type="button" onclick="closePaymentModal()" class="px-4 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 font-bold text-stone-700">မလုပ်တော့ပါ</button>
                    <button type="submit" id="btnSavePm" class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold shadow-md shadow-amber-600/20 flex items-center gap-1.5">
                        <i data-lucide="save" class="w-4 h-4"></i> သိမ်းဆည်းမည်
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- PRODUCTS BACKUP RESTORE MODAL -->
    <div id="productsRestoreModal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-stone-200 text-xs my-auto">
            <div class="flex items-center justify-between border-b border-stone-200 pb-3">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
                        <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h4 class="font-black text-sm text-stone-900">Products Backup ပြန်တင်ခြင်း (Restore)</h4>
                        <p class="text-[11px] text-stone-500">သိမ်းဆည်းထားသော `.zip` (Full Backup + ပုံ/Video) သို့မဟုတ် `.json` ဖိုင်မှ ပြန်လည်ထည့်သွင်းမည်</p>
                    </div>
                </div>
                <button type="button" onclick="closeProductsRestoreModal()" class="text-stone-400 hover:text-stone-700 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="space-y-3">
                <div>
                    <label class="block font-bold text-stone-800 mb-1.5">1. Backup ဖိုင် ရွေးချယ်ပါ (.zip သို့မဟုတ် .json)</label>
                    <input type="file" id="restoreProductsFileInput" accept=".zip,.json,application/zip,application/json" onchange="handleRestoreFileSelect(event)" class="w-full px-3 py-2.5 rounded-xl border border-stone-300 bg-stone-50 text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-amber-600 file:text-white hover:file:bg-amber-700 cursor-pointer">
                </div>

                <!-- Parsed Preview -->
                <div id="restorePreviewBox" class="hidden p-3.5 rounded-2xl bg-stone-50 border border-stone-200 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-stone-800">Backup ဖိုင် အချက်အလက်</span>
                        <span id="restorePreviewCount" class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[11px]">0 items</span>
                    </div>
                    <p id="restorePreviewMeta" class="text-[11px] text-stone-600"></p>
                    <p id="restorePreviewSample" class="text-[11px] text-stone-500 line-clamp-2"></p>
                </div>

                <!-- Restore Mode -->
                <div class="space-y-2">
                    <label class="block font-bold text-stone-800">2. ပြန်ထည့်မည့် ပုံစံ (Restore Mode)</label>
                    <label class="flex items-start gap-2.5 p-3 rounded-xl border border-stone-200 hover:bg-stone-50 cursor-pointer">
                        <input type="radio" name="restoreMode" value="merge" checked onchange="toggleReplaceConfirmBox()" class="mt-0.5 accent-amber-600">
                        <div>
                            <div class="font-bold text-stone-900">Merge &amp; Update (ရှိပြီးသား Update + အသစ်ထည့်မည်)</div>
                            <div class="text-[11px] text-stone-500">လက်ရှိပစ္စည်းများ မပျက်စေဘဲ ID တူလျှင် Update လုပ်ပြီး အသစ်များကို ထပ်ထည့်ပေးပါမည်။ (Recommended)</div>
                        </div>
                    </label>
                    <label id="restoreReplaceOptionLabel" class="flex items-start gap-2.5 p-3 rounded-xl border border-red-200 bg-red-50/40 hover:bg-red-50/70 cursor-pointer">
                        <input type="radio" name="restoreMode" id="restoreModeReplaceRadio" value="replace" onchange="toggleReplaceConfirmBox()" class="mt-0.5 accent-red-600">
                        <div>
                            <div class="font-bold text-red-800">Replace All (လက်ရှိ Products အားလုံးဖျက်ပြီး Backup အတိုင်း အစားထိုးမည်)</div>
                            <div class="text-[11px] text-red-700/80">Main Admin သာ အသုံးပြုနိုင်သည်။ ယခု DB ထဲရှိ Products အားလုံးကို ဖျက်ပြီး Backup ဖိုင်အတိုင်း ပြန်ထည့်ပါမည်။</div>
                        </div>
                    </label>
                </div>

                <div id="replaceConfirmWarningBox" class="hidden p-3 rounded-xl bg-red-50 border border-red-300">
                    <label class="flex items-start gap-2 cursor-pointer text-red-800 font-bold">
                        <input type="checkbox" id="confirmReplaceAllProducts" class="mt-0.5 accent-red-600">
                        <span>လက်ရှိ Products များအားလုံးကို ဖျက်၍ Backup ဖိုင်ဖြင့် အစားထိုးမည်ဖြစ်ကြောင်း သေချာပါသည်။</span>
                    </label>
                </div>

                <label class="flex items-center gap-2 pt-1 cursor-pointer text-stone-700 font-semibold">
                    <input type="checkbox" id="restoreCategoriesCheck" checked class="w-4 h-4 accent-amber-600 rounded">
                    <span>Categories နှင့် Brand စာရင်း မရှိသေးပါက အတူတကွ ပြန်ထည့်မည်</span>
                </label>

                <div id="restoreStatusBox" class="hidden p-3 rounded-xl text-xs font-bold"></div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-stone-200">
                <button type="button" onclick="closeProductsRestoreModal()" class="px-4 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 font-bold text-stone-700">ပိတ်မည်</button>
                <button type="button" id="btnExecuteProductRestore" onclick="executeProductsRestore()" disabled class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold shadow-md shadow-amber-600/20 flex items-center gap-1.5">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i> Restore စတင်မည်
                </button>
            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- JAVASCRIPT LOGIC -->
    <!-- =================================================================== -->
    <script src="assets/js/admin.js?v=<?php echo filemtime(__DIR__ . '/assets/js/admin.js'); ?>"></script>
</body>
</html>
