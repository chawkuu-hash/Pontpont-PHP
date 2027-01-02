<?php
/**
 * Pont Pont Handbag Shop (ပုံ့ပုံ့ အိတ်ဆိုင် - မန္တလေး)
 * Main Web Storefront for Bluehost Shared Hosting
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/seo_helper.php';

// Safe check if database is set up
try {
    $pdo = getDb();
    // Test if products table exists
    $pdo->query("SELECT 1 FROM products LIMIT 1");
} catch (Exception $e) {
    header("Location: install.php");
    exit;
}

$isPromoPage = defined('PONTPONT_PAGE_MODE') && PONTPONT_PAGE_MODE === 'promotions';
$seo = buildStorefrontSeoContext($pdo, [
    'isPromoPage' => $isPromoPage,
    'productId'   => $_GET['product'] ?? '',
    'categoryId'  => $_GET['category'] ?? '',
    'searchQuery' => $_GET['q'] ?? '',
]);
?>
<!DOCTYPE html>
<html lang="my" class="scroll-smooth overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php echo renderSeoHeadTags($seo); ?>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        gold: {
                            50: '#fdfbf7',
                            100: '#fbf7ee',
                            200: '#f5ebd3',
                            300: '#ebd8ad',
                            400: '#dfbf7e',
                            500: '#d4a353',
                            600: '#c58b38',
                            700: '#a46f2c',
                            800: '#855828',
                            900: '#6d4824',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Padauk:wght@400;700&display=swap" rel="stylesheet">

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Bilingual i18n (Myanmar / English) -->
    <script src="assets/js/i18n.js?v=<?php echo filemtime(__DIR__ . '/assets/js/i18n.js'); ?>"></script>

    <link rel="stylesheet" href="assets/css/storefront.css?v=<?php echo filemtime(__DIR__ . '/assets/css/storefront.css'); ?>">
</head>
<body class="text-stone-800 antialiased min-h-screen flex flex-col selection:bg-amber-200 selection:text-amber-900 overflow-x-hidden" id="appBody">

    <!-- Facebook JavaScript SDK -->
    <?php $fbLoginConfigId = (!empty($seo['facebookLoginConfigId']) && preg_match('/^\d+$/', $seo['facebookLoginConfigId'])) ? $seo['facebookLoginConfigId'] : ''; ?>
    <div id="fb-root"></div>
    <script>
      window.PONTPONT_FB_CONFIG_ID = '<?php echo htmlspecialchars($fbLoginConfigId, ENT_QUOTES, 'UTF-8'); ?>';
      window.fbAuthStatusResponse = null;
      window.__fbManualLoginTrigger = false;

      function statusChangeCallback(response) {
        window.fbAuthStatusResponse = response || null;
        var isManual = Boolean(window.__fbManualLoginTrigger);
        window.__fbManualLoginTrigger = false;
        if (response && response.status === 'connected' && response.authResponse) {
          if (typeof window.onFbConnected === 'function') {
            window.onFbConnected(response, isManual);
          }
        }
        if (typeof window.onFacebookStatusChange === 'function') {
          window.onFacebookStatusChange(response);
        }
      }

      function checkLoginState() {
        window.__fbManualLoginTrigger = true;
        try { localStorage.removeItem('pontpont_fb_manual_logout'); } catch (e) {}
        if (typeof FB !== 'undefined' && typeof FB.getLoginStatus === 'function') {
          FB.getLoginStatus(function(response) {
            statusChangeCallback(response);
          });
        }
      }

      window.fbAsyncInit = function() {
        FB.init({
          appId      : '<?php echo htmlspecialchars((!empty($seo['facebookAppId']) && preg_match('/^\d+$/', $seo['facebookAppId'])) ? $seo['facebookAppId'] : '1008552955061918', ENT_QUOTES, 'UTF-8'); ?>',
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

    <!-- Fixed Full-Screen Christmas Background (Visible Only When christmas-snow Theme Active) -->
    <div id="christmasGlobalBg" class="christmas-global-bg hidden fixed inset-0 pointer-events-none" style="z-index: 0;" aria-hidden="true">
        <div class="christmas-bg-veil absolute inset-0"></div>
    </div>

    <!-- Falling Snow Overlay (Visible Only When christmas-snow Theme Active) -->
    <div id="christmasSnowLayer" class="hidden fixed inset-0 pointer-events-none overflow-hidden" style="z-index: 35;" aria-hidden="true"></div>

    <!-- Top Announcement Bar -->
    <div id="topAnnouncementBar" class="relative z-10 bg-stone-900 text-stone-200 text-xs py-2 px-3 sm:px-6 lg:px-10 xl:px-12 border-b border-stone-800">
        <div class="w-full mx-auto flex flex-col sm:flex-row items-center justify-between gap-1.5 sm:gap-2">
            <div class="flex items-center gap-2 min-w-0 max-w-full overflow-hidden text-center sm:text-left">
                <span data-i18n="top.promoBadge" class="bg-amber-500 text-stone-950 font-extrabold text-[10px] px-2 py-0.5 rounded-full uppercase tracking-wider flex-shrink-0">Promotion</span>
                <span id="topAnnouncementText" class="truncate text-[11px] sm:text-xs">✨ PONTPONT10 ကူပွန်ဖြင့် 10% OFF • နေ့ချင်း ကားဂိတ်ပို့</span>
            </div>
            <div class="flex items-center gap-4 text-[11px] text-stone-400">
                <a id="topPhoneLink" href="tel:09963000502" class="hover:text-amber-400 transition flex items-center gap-1">
                    <i data-lucide="phone" class="w-3.5 h-3.5 text-amber-400"></i>
                    <span id="topPhoneText">09-963000502</span>
                </a>
                <span class="hidden md:inline">|</span>
                <span data-i18n="top.branchesBadge" class="hidden md:inline">မန္တလေးမြို့ ဆိုင်ခွဲ (၃) ဆိုင်</span>
            </div>
        </div>
    </div>

    <!-- Navigation Bar -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-stone-200/80 shadow-xs">
        <div class="w-full mx-auto px-3 sm:px-6 lg:px-10 xl:px-12 h-16 sm:h-20 flex items-center justify-between gap-2 sm:gap-4">
            <!-- Left Side Menu Trigger + Brand Logo Area -->
            <div class="flex items-center gap-2 sm:gap-3 flex-shrink-0 min-w-0">
                <button type="button" id="leftMenuToggleBtn" onclick="toggleSideMenu(true)" aria-label="Open Left Menu" aria-controls="sideMenuDrawer" aria-expanded="false" class="inline-flex items-center gap-1.5 px-2.5 py-2 sm:px-3 sm:py-2.5 rounded-xl border border-stone-200 bg-stone-50 hover:bg-stone-100 text-stone-800 text-xs font-bold transition shadow-2xs cursor-pointer shrink-0">
                    <i data-lucide="menu" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                    <span data-i18n="menu.title" class="hidden sm:inline">မီနူး (Menu)</span>
                </button>

                <!-- Brand Logo & Shop Name Area -->
                <a href="index.php" id="brandHeaderLink" class="flex items-center group flex-shrink-0 min-w-0" title="Pont Pont Handbag Shop">
                <!-- Wide Banner Logo (Replaces separate logo icon and text) -->
                <div id="brandBannerWrapper" class="h-10 sm:h-16 flex items-center">
                    <img id="brandBannerImg" src="assets/images/pontpont_logo.jpg" alt="Pont Pont Bag Shop" class="h-9 sm:h-14 w-auto max-w-[105px] sm:max-w-[260px] object-contain transition duration-200 group-hover:scale-[1.02]">
                </div>
                <!-- Default Fallback Icon + Text (Only shown if logo image is removed) -->
                <div id="brandDefaultWrapper" class="hidden items-center gap-3">
                    <div id="brandLogoContainer" class="w-12 h-12 rounded-2xl bg-white border border-stone-200 text-amber-600 flex items-center justify-center shadow-xs group-hover:scale-105 transition overflow-hidden p-1">
                        <i data-lucide="shopping-bag" class="w-6 h-6 text-amber-600"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span id="brandShopName" class="text-xl font-extrabold tracking-tight text-stone-900">Pont Pont</span>
                            <span class="text-xs bg-amber-100 text-amber-900 font-bold px-2 py-0.5 rounded-md">Mandalay</span>
                        </div>
                        <p id="brandShopSubtitle" data-i18n="brand.subtitle" class="text-xs text-stone-500 font-medium">ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး</p>
                    </div>
                </div>
            </a>
            </div>

            <!-- Search Bar (Desktop) -->
            <div class="hidden md:flex flex-1 max-w-xl mx-4">
                <div class="relative w-full">
                    <i data-lucide="search" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400"></i>
                    <input type="text" id="searchInput" data-i18n-placeholder="search.desktopPlaceholder" placeholder="အိတ်အမည်၊ အမျိုးအစား ရှာဖွေရန်..." oninput="handleSearch(this.value)" class="w-full pl-10 pr-4 py-2.5 rounded-full bg-stone-100 border-none text-sm focus:bg-white focus:ring-2 focus:ring-amber-500 focus:outline-none transition">
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                <!-- Language Switcher (Myanmar / English) -->
                <div id="langSwitcher" class="hidden sm:inline-flex items-center rounded-xl bg-stone-100 border border-stone-200 p-0.5 text-[10px] sm:text-[11px] font-extrabold" role="group" aria-label="Language Switcher">
                    <button type="button" id="langBtnMy" onclick="setSiteLang('my')" class="px-2 py-1 rounded-lg transition cursor-pointer" title="မြန်မာဘာသာ">MM</button>
                    <button type="button" id="langBtnEn" onclick="setSiteLang('en')" class="px-2 py-1 rounded-lg transition cursor-pointer" title="English">EN</button>
                </div>

                <?php if ($isPromoPage): ?>
                <a href="index.php" class="px-2.5 sm:px-3.5 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-800 text-[11px] sm:text-xs font-bold transition flex items-center gap-1.5 border border-stone-200">
                    <i data-lucide="home" class="w-4 h-4 text-amber-600"></i>
                    <span data-i18n="nav.home" class="hidden sm:inline">ပင်မစာမျက်နှာ</span>
                </a>
                <span class="hidden sm:inline-flex px-3.5 py-2 rounded-xl bg-gradient-to-r from-rose-600 to-amber-600 text-white text-xs font-extrabold items-center gap-1.5 shadow-md shadow-rose-600/20">
                    <i data-lucide="flame" class="w-4 h-4"></i>
                    <span data-i18n="nav.promotions">Promotions</span>
                </span>
                <?php else: ?>
                <!-- Promotion Items Page Link -->
                <a href="promotions.php" title="Promotions" class="p-2 sm:px-3.5 sm:py-2 rounded-xl bg-gradient-to-r from-rose-600 to-amber-600 hover:from-rose-700 hover:to-amber-700 text-white text-[10px] sm:text-xs font-extrabold transition flex items-center gap-1 sm:gap-1.5 shadow-md shadow-rose-600/20">
                    <i data-lucide="flame" class="w-4 h-4"></i>
                    <span data-i18n="nav.promotions" class="hidden sm:inline">Promotions</span>
                </a>
                <?php endif; ?>

                <!-- Community Social Network Link -->
                <a href="community.php" class="hidden md:flex px-3.5 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-extrabold transition items-center gap-1.5 shadow-md shadow-purple-600/20" title="Customer Community &amp; Chat">
                    <i data-lucide="users" class="w-4 h-4"></i>
                    <span>Community</span>
                </a>

                <!-- Customer Guide Link -->
                <a href="guide.php" class="hidden md:flex px-3.5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-extrabold transition items-center gap-1.5 shadow-md shadow-teal-600/20" title="Customer လမ်းညွှန်">
                    <i data-lucide="book-open" class="w-4 h-4"></i>
                    <span class="hidden lg:inline">customer လမ်းညွှန်</span>
                </a>

                <!-- Admin Dashboard Button (shown when admin logged in) -->
                <a id="adminBtn" href="admin.php" class="hidden p-2 sm:px-3.5 sm:py-2 rounded-xl bg-stone-900 hover:bg-black text-amber-400 text-xs font-bold transition flex items-center gap-1.5 shadow-xs" title="Admin Dashboard">
                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                    <span data-i18n="nav.adminDashboard" class="hidden sm:inline">Admin Dashboard</span>
                </a>

                <!-- User Account Button -->
                <button id="userBtn" onclick="handleUserBtnClick()" class="p-2 sm:px-4 sm:py-2.5 rounded-xl border border-stone-200 bg-stone-50 hover:bg-stone-100 text-stone-800 text-xs font-bold transition flex items-center gap-2">
                    <img id="userBtnAvatar" src="" alt="Avatar" class="w-5 h-5 rounded-full object-cover hidden border border-amber-300">
                    <i id="userBtnIcon" data-lucide="user" class="w-4 h-4 text-stone-600"></i>
                    <span id="userBtnText" class="hidden sm:inline">အကောင့်ဝင်ရန်</span>
                </button>

                <!-- Cart Button -->
                <button onclick="toggleCartDrawer(true)" class="relative p-2 sm:px-4 sm:py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition flex items-center gap-1.5 sm:gap-2 shadow-md shadow-amber-600/20">
                    <i data-lucide="shopping-cart" class="w-4 h-4"></i>
                    <span data-i18n="nav.cart" class="hidden sm:inline">ခြင်းတောင်း</span>
                    <span id="cartCountBadge" class="bg-stone-900 text-amber-300 text-[10px] sm:text-[11px] font-extrabold px-1.5 sm:px-2 py-0.5 rounded-full">0</span>
                </button>
            </div>
        </div>

        <!-- Mobile Search Bar -->
        <div class="md:hidden px-4 pb-3">
            <div class="relative w-full">
                <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-stone-400"></i>
                <input type="text" id="mobileSearchInput" data-i18n-placeholder="search.mobilePlaceholder" placeholder="အိတ်အမည် ရှာရန်..." oninput="handleSearch(this.value)" class="w-full pl-9 pr-4 py-2 rounded-xl bg-stone-100 border-none text-xs focus:bg-white focus:ring-2 focus:ring-amber-500 focus:outline-none transition">
            </div>
        </div>

        <!-- Charles & Keith Editorial Desktop Header Navigation & Mega-Menu (Visible Only in charles-keith Theme) -->
        <nav id="ckHeaderNav" aria-label="Editorial Navigation" class="hidden border-t border-neutral-200 bg-white relative" onmouseleave="closeCkMegaMenu()">
            <div class="w-full mx-auto px-6 lg:px-10 xl:px-12 h-11 flex items-center justify-center gap-8 text-[11px] font-semibold tracking-[0.14em] uppercase text-neutral-700">
                <button type="button" onclick="navigateHeroMenu('announcements')" class="ck-header-link py-3 border-b-2 border-transparent hover:text-black hover:border-black transition cursor-pointer" data-i18n="ck.navNewIn">New In</button>
                <button type="button" id="ckBagsMegaTrigger" onmouseenter="openCkMegaMenu()" onclick="toggleCkMegaMenu(event)" aria-expanded="false" aria-controls="ckMegaMenu" class="ck-header-link py-3 border-b-2 border-black text-black font-bold inline-flex items-center gap-1 cursor-pointer">
                    <span data-i18n="ck.navBags">Bags</span>
                    <i data-lucide="chevron-down" id="ckMegaChevron" class="w-3 h-3 transition-transform duration-200"></i>
                </button>
                <button type="button" onclick="navigateHeroMenu('bestSellers')" class="ck-header-link py-3 border-b-2 border-transparent hover:text-black hover:border-black transition cursor-pointer" data-i18n="ck.navBestSellers">Best Sellers</button>
                <a href="promotions.php" class="ck-header-link py-3 border-b-2 <?php echo $isPromoPage ? 'border-black text-black font-bold' : 'border-transparent hover:text-black hover:border-black'; ?> transition" data-i18n="ck.navPromotions">Promotions</a>
                <button type="button" id="ckHeaderTiktokBtn" onclick="navigateHeroMenu('tiktok')" class="hidden ck-header-link py-3 border-b-2 border-transparent hover:text-black hover:border-black transition cursor-pointer" data-i18n="ck.navTiktok">TikTok</button>
                <button type="button" onclick="navigateHeroMenu('branches')" class="ck-header-link py-3 border-b-2 border-transparent hover:text-black hover:border-black transition cursor-pointer" data-i18n="ck.navStores">Stores</button>
            </div>

            <!-- Full-Width Charles & Keith Mega-Menu Panel -->
            <div id="ckMegaMenu" class="hidden absolute left-0 right-0 top-full bg-white border-y border-neutral-200 shadow-xl z-50">
                <div class="w-full mx-auto px-6 lg:px-10 xl:px-12 py-7 grid grid-cols-12 gap-8">
                    <div class="col-span-8">
                        <p data-i18n="ck.shopByCategory" class="text-[10px] font-bold tracking-[0.16em] uppercase text-neutral-400 mb-4">Shop By Category</p>
                        <div id="ckMegaCategoriesGrid" class="grid grid-cols-3 gap-x-6 gap-y-2.5 text-xs">
                            <!-- Populated dynamically by renderCkMenus() -->
                        </div>
                    </div>
                    <div class="col-span-4 border-l border-neutral-200 pl-8 flex flex-col justify-between">
                        <div>
                            <p data-i18n="ck.featuredEdits" class="text-[10px] font-bold tracking-[0.16em] uppercase text-neutral-400 mb-4">Featured Edits</p>
                            <ul class="space-y-2.5 text-xs font-medium text-neutral-700">
                                <li><button type="button" onclick="selectMenuCategory('All'); closeCkMegaMenu();" class="hover:text-black hover:underline underline-offset-4 cursor-pointer" data-i18n="ck.viewAllBags">View All Bags</button></li>
                                <li><button type="button" onclick="navigateHeroMenu('bestSellers'); closeCkMegaMenu();" class="hover:text-black hover:underline underline-offset-4 cursor-pointer" data-i18n="ck.navBestSellers">Best Sellers</button></li>
                                <li><a href="promotions.php" class="hover:text-black hover:underline underline-offset-4" data-i18n="ck.navPromotions">Promotions</a></li>
                                <li><button type="button" onclick="navigateHeroMenu('branches'); closeCkMegaMenu();" class="hover:text-black hover:underline underline-offset-4 cursor-pointer" data-i18n="ck.wholesaleHighlight">Wholesale (5+ Pieces)</button></li>
                            </ul>
                        </div>
                        <div class="mt-6 pt-4 border-t border-neutral-100 text-[11px] text-neutral-500 flex items-center justify-between">
                            <span data-i18n="top.branchesBadge">3 Branches in Mandalay</span>
                            <span data-i18n="menu.openHoursShort">Daily 8:00 AM - 7:00 PM</span>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <!-- Main Content Area (Full-Screen Width) -->
    <main class="relative z-10 flex-1 w-full mx-auto px-3 sm:px-6 lg:px-10 xl:px-12 py-4 sm:py-6 pb-20 sm:pb-8 space-y-6 sm:space-y-8">

        <?php if ($isPromoPage): ?>
        <!-- Promotion Hero Banner -->
        <div id="heroBanner" class="rounded-3xl p-6 sm:p-10 text-white relative overflow-hidden shadow-2xl bg-gradient-to-r from-rose-950 via-stone-900 to-amber-950">
            <!-- Christmas Snow Cap (Only shown for christmas-snow theme) -->
            <div id="christmasPromoHeroDecor" class="hidden pointer-events-none" aria-hidden="true">
                <svg class="absolute top-0 left-0 w-full h-5 sm:h-6 z-20" viewBox="0 0 1200 32" preserveAspectRatio="none">
                    <path d="M0,0 L1200,0 L1200,10 C1150,24 1095,8 1040,17 C980,27 920,9 860,16 C800,24 745,7 685,18 C625,28 570,10 510,16 C450,23 390,8 330,17 C270,26 215,9 155,16 C95,24 45,10 0,14 Z" fill="rgba(240,249,255,0.90)"/>
                    <path d="M0,0 L1200,0 L1200,6 C1130,15 1060,4 990,11 C910,19 830,5 750,12 C660,20 570,5 480,12 C390,19 300,5 210,12 C130,18 60,6 0,10 Z" fill="#ffffff"/>
                </svg>
            </div>
            <!-- Perimeter Twinkling Fairy Lights (Only shown for christmas-snow theme) -->
            <div id="christmasHeroLights" class="hidden absolute inset-0 pointer-events-none z-20" aria-hidden="true"></div>
            <div class="relative z-10 max-w-3xl space-y-4">
                <div class="inline-flex items-center gap-2 bg-rose-500/25 text-rose-200 border border-rose-400/40 px-3 py-1 rounded-full text-xs font-bold">
                    <i data-lucide="flame" class="w-3.5 h-3.5 text-amber-300"></i>
                    <span data-i18n="promoHero.badge">အထူး Promotion နှင့် Discount ပစ္စည်းများ</span>
                </div>
                <h1 data-i18n="promoHero.title" class="text-2xl sm:text-4xl font-extrabold tracking-tight leading-tight">
                    🔥 Promotion Items &amp; Special Deals
                </h1>
                <p data-i18n="promoHero.desc" class="text-stone-300 text-sm sm:text-base leading-relaxed">
                    လျှော့ဈေးပေးထားသော အိတ်များနှင့် Promotion ပစ္စည်းများအားလုံးကို တစ်နေရာတည်းတွင် ရွေးချယ်မှာယူနိုင်ပါပြီ။ Checkout တွင် Active Coupon ကုဒ်များကိုလည်း ထပ်မံအသုံးပြုနိုင်ပါသည်။
                </p>
                <div id="promoActiveCouponsBar" class="flex flex-wrap gap-2 pt-1"></div>
                <div class="pt-1">
                    <a href="index.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/20 transition">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i> <span data-i18n="promoHero.backHome">ပင်မစာမျက်နှာ (ပစ္စည်းအားလုံး) သို့ ပြန်သွားမည်</span>
                    </a>
                </div>
            </div>
            <div class="absolute -right-10 -bottom-10 w-80 h-80 bg-rose-500/15 rounded-full blur-3xl pointer-events-none"></div>
        </div>
        <?php else: ?>
        <!-- Hero Section (Compact) -->
        <div id="heroBanner" class="rounded-2xl sm:rounded-3xl p-4 sm:p-6 text-white relative overflow-hidden shadow-lg bg-gradient-to-r from-stone-900 via-stone-800 to-amber-950">
            <!-- Christmas Snow Cap (Only shown for christmas-snow theme) -->
            <div id="christmasHeroDecor" class="hidden pointer-events-none" aria-hidden="true">
                <svg class="absolute top-0 left-0 w-full h-4 sm:h-5 z-20" viewBox="0 0 1200 28" preserveAspectRatio="none">
                    <path d="M0,0 L1200,0 L1200,9 C1140,22 1080,7 1020,15 C955,24 895,7 835,14 C770,22 710,6 645,16 C580,25 515,8 450,14 C385,21 325,7 260,15 C195,23 135,8 75,14 C35,18 15,10 0,12 Z" fill="rgba(240,249,255,0.88)"/>
                    <path d="M0,0 L1200,0 L1200,5 C1120,13 1040,4 960,10 C875,16 795,4 715,10 C630,17 545,4 460,10 C375,16 290,4 205,10 C125,15 55,5 0,8 Z" fill="#ffffff"/>
                </svg>
            </div>
            <!-- Perimeter Twinkling Fairy Lights (Only shown for christmas-snow theme) -->
            <div id="christmasHeroLights" class="hidden absolute inset-0 pointer-events-none z-20" aria-hidden="true"></div>
            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-2 max-w-2xl">
                    <h1 data-i18n="hero.title" class="text-xl sm:text-2xl lg:text-3xl font-extrabold tracking-tight leading-snug">
                        Pont Pont Bag Shop
                    </h1>
                    <p data-i18n="hero.desc" class="text-stone-300 text-xs sm:text-sm leading-relaxed line-clamp-2">
                        ရုံးတက်၊ ကျောင်းတက်၊ ပွဲတက်နှင့် နေ့စဉ်သုံး လက်ကိုင်အိတ်၊ ဘေးလွယ်အိတ်၊ ကျောပိုးအိတ်များကို မန္တလေးမြို့ ဆိုင်ခွဲ (၃) ဆိုင်မှ လက်လီ/လက်ကား စိတ်ကြိုက်ရွေးချယ် မှာယူနိုင်ပါပြီ။
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row lg:flex-col items-start lg:items-end gap-2.5 flex-shrink-0">
                    <div class="flex flex-wrap gap-1.5">
                        <span class="inline-flex items-center gap-1 bg-stone-800/80 px-2.5 py-1 rounded-lg text-[11px] text-amber-200">
                            <i data-lucide="truck" class="w-3 h-3 text-amber-400"></i> <span data-i18n="hero.pillShipping">ကားဂိတ်ပို့</span>
                        </span>
                        <span class="inline-flex items-center gap-1 bg-stone-800/80 px-2.5 py-1 rounded-lg text-[11px] text-amber-200">
                            <i data-lucide="check-circle-2" class="w-3 h-3 text-amber-400"></i> <span data-i18n="hero.pillWholesale">လက်ကား (၅) လုံး+</span>
                        </span>
                        <span class="inline-flex items-center gap-1 bg-stone-800/80 px-2.5 py-1 rounded-lg text-[11px] text-amber-200">
                            <i data-lucide="shield-check" class="w-3 h-3 text-amber-400"></i> <span data-i18n="hero.pillPayment">KPay / Wave / COD</span>
                        </span>
                    </div>
                    <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2 w-full sm:w-auto">
                        <a href="promotions.php" class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-4 py-2 rounded-xl bg-gradient-to-r from-rose-500 to-amber-500 hover:from-rose-600 hover:to-amber-600 text-white text-[11px] sm:text-xs font-extrabold shadow-md transition">
                            <i data-lucide="flame" class="w-3.5 h-3.5 shrink-0"></i> <span data-i18n="hero.ctaPromos" class="truncate">Promotion ပစ္စည်းများ</span>
                        </a>
                        <a href="#bestSellersSection" class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 text-[11px] sm:text-xs font-bold backdrop-blur-xs transition">
                            <i data-lucide="award" class="w-3.5 h-3.5 text-amber-300 shrink-0"></i> <span data-i18n="hero.ctaBestSellers" class="truncate">အရောင်းရဆုံးများ</span>
                        </a>
                        <a href="downloads/pontpont-bag-shop-v1.0.2.apk" download="PontPontBagShop-v1.0.2.apk" class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] sm:text-xs font-extrabold shadow-md transition">
                            <i data-lucide="smartphone" class="w-3.5 h-3.5 shrink-0"></i> <span data-i18n="hero.ctaAndroidApk" class="truncate">Android App (APK)</span>
                        </a>
                        <a href="downloads/PontPontShop-Windows-v1.0.2.zip" download="PontPontShop-Windows-v1.0.2.zip" class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-[11px] sm:text-xs font-extrabold shadow-md transition">
                            <i data-lucide="monitor" class="w-3.5 h-3.5 shrink-0"></i> <span data-i18n="hero.ctaWindowsApp" class="truncate">Windows App (ZIP)</span>
                        </a>
                    </div>
                </div>
            </div>
            <!-- Decorative circle -->
            <div class="absolute -right-10 -bottom-10 w-60 h-60 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>
        </div>
        <?php endif; ?>

        <!-- Social Media Contact Cards (Below Hero Banner) -->
        <div id="catalogSocialIconsBar" class="hidden space-y-3">
            <div class="flex items-center justify-between gap-2 px-1">
                <span class="text-sm font-extrabold text-stone-800 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    ဆက်သွယ်ရန်
                </span>
                <span class="text-xs text-stone-500 hidden sm:inline">Viber နှင့် Social Media များမှ တိုက်ရိုက် မေးမြန်းနိုင်ပါသည်</span>
            </div>
            <div id="catalogSocialIconsList" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <!-- Dynamic social media contact cards injected by renderCatalogSocialBar() -->
            </div>
        </div>

        <!-- Storefront Menu Bar (Below Hero Banner) -->
        <nav id="heroMenuBar" aria-label="Storefront Menu Bar" class="relative z-30 rounded-2xl bg-white/95 backdrop-blur-md border border-stone-200/80 shadow-xs px-2.5 py-2 sm:px-4 sm:py-2.5">
            <div id="defaultHeroMenuInner" class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5 sm:gap-2 flex-1 min-w-0">
                    <!-- Categories Dropdown Button -->
                    <div class="relative shrink-0">
                        <button type="button" id="menuCategoriesBtn" onclick="toggleMenuCategoriesDropdown(event)" aria-expanded="false" aria-controls="menuCategoriesDropdown" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-stone-900 hover:bg-black text-amber-300 text-xs font-bold transition shadow-xs cursor-pointer">
                            <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
                            <span data-i18n="menu.categories">အမျိုးအစားများ</span>
                            <i data-lucide="chevron-down" id="menuCategoriesChevron" class="w-3.5 h-3.5 transition-transform duration-200"></i>
                        </button>
                    </div>

                    <!-- Scrollable Menu Links -->
                    <div class="flex items-center gap-1 sm:gap-1.5 overflow-x-auto hide-scrollbar flex-1 min-w-0">
                        <a href="index.php" data-menu-key="home" class="hero-menu-item <?php echo !$isPromoPage ? 'hero-menu-active bg-amber-600 text-white shadow-xs' : 'bg-stone-100/80 hover:bg-stone-200/80 text-stone-700'; ?> px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition inline-flex items-center gap-1.5 shrink-0">
                            <i data-lucide="home" class="w-3.5 h-3.5"></i>
                            <span data-i18n="menu.home">ပင်မ</span>
                        </a>
                        <button type="button" onclick="navigateHeroMenu('catalog')" data-menu-key="catalog" class="hero-menu-item bg-stone-100/80 hover:bg-stone-200/80 text-stone-700 px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer">
                            <i data-lucide="shopping-bag" class="w-3.5 h-3.5 text-amber-600"></i>
                            <span data-i18n="menu.allBags">အိတ်အားလုံး</span>
                        </button>
                        <button type="button" onclick="navigateHeroMenu('bestSellers')" data-menu-key="bestSellers" class="hero-menu-item bg-stone-100/80 hover:bg-stone-200/80 text-stone-700 px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer">
                            <i data-lucide="award" class="w-3.5 h-3.5 text-amber-600"></i>
                            <span data-i18n="menu.bestSellers">အရောင်းရဆုံး</span>
                        </button>
                        <a href="promotions.php" data-menu-key="promotions" class="hero-menu-item <?php echo $isPromoPage ? 'hero-menu-active bg-gradient-to-r from-rose-600 to-amber-600 text-white shadow-xs' : 'bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200/70'; ?> px-3 py-2 rounded-xl text-xs font-extrabold whitespace-nowrap transition inline-flex items-center gap-1.5 shrink-0">
                            <i data-lucide="flame" class="w-3.5 h-3.5"></i>
                            <span data-i18n="menu.promotions">Promotions</span>
                        </a>
                        <a href="community.php" data-menu-key="community" class="hero-menu-item bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-200/80 px-3 py-2 rounded-xl text-xs font-extrabold whitespace-nowrap transition inline-flex items-center gap-1.5 shrink-0">
                            <i data-lucide="users" class="w-3.5 h-3.5 text-purple-600"></i>
                            <span>Community</span>
                        </a>
                        <a href="guide.php" data-menu-key="guide" class="hero-menu-item bg-teal-50 hover:bg-teal-100 text-teal-800 border border-teal-200/80 px-3 py-2 rounded-xl text-xs font-extrabold whitespace-nowrap transition inline-flex items-center gap-1.5 shrink-0">
                            <i data-lucide="book-open" class="w-3.5 h-3.5 text-teal-600"></i>
                            <span>customer လမ်းညွှန်</span>
                        </a>
                        <button type="button" onclick="navigateHeroMenu('announcements')" data-menu-key="announcements" class="hero-menu-item bg-stone-100/80 hover:bg-stone-200/80 text-stone-700 px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer">
                            <i data-lucide="sparkles" class="w-3.5 h-3.5 text-amber-600"></i>
                            <span data-i18n="menu.announcements">သတင်းနှင့် အစီအစဉ်</span>
                        </button>
                        <button type="button" id="heroMenuTiktokBtn" onclick="navigateHeroMenu('tiktok')" data-menu-key="tiktok" class="hero-menu-item hidden bg-stone-100/80 hover:bg-stone-200/80 text-stone-700 px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer">
                            <i data-lucide="video" class="w-3.5 h-3.5 text-pink-600"></i>
                            <span data-i18n="menu.tiktok">TikTok ဗီဒီယို</span>
                        </button>
                        <button type="button" onclick="navigateHeroMenu('branches')" data-menu-key="branches" class="hero-menu-item bg-stone-100/80 hover:bg-stone-200/80 text-stone-700 px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer">
                            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-amber-600"></i>
                            <span data-i18n="menu.branches">ဆိုင်ခွဲများနှင့် ဆက်သွယ်ရန်</span>
                        </button>
                    </div>
                </div>

                <div class="hidden xl:flex items-center gap-1.5 text-[11px] font-semibold text-stone-500 pl-3 border-l border-stone-200 shrink-0">
                    <i data-lucide="clock" class="w-3.5 h-3.5 text-amber-600"></i>
                    <span data-i18n="menu.openHoursShort">နေ့စဉ် 8:00 AM - 7:00 PM</span>
                </div>
            </div>

            <!-- Charles & Keith Editorial Horizontal Category Strip (Visible Only in charles-keith Theme) -->
            <div id="ckHeroMenuInner" class="hidden items-center justify-between gap-4">
                <div id="ckHeroMenuLinks" class="flex items-center gap-5 sm:gap-7 overflow-x-auto hide-scrollbar flex-1 min-w-0">
                    <!-- Populated dynamically by renderCkMenus() -->
                </div>
                <div class="hidden lg:flex items-center gap-5 shrink-0 text-[11px] font-semibold tracking-[0.11em] uppercase text-neutral-600">
                    <button type="button" onclick="navigateHeroMenu('bestSellers')" class="hover:text-black transition cursor-pointer" data-i18n="ck.navBestSellers">Best Sellers</button>
                    <a href="promotions.php" class="<?php echo $isPromoPage ? 'text-black font-bold underline underline-offset-4' : 'hover:text-black'; ?> transition" data-i18n="ck.navPromotions">Promotions</a>
                    <button type="button" onclick="navigateHeroMenu('branches')" class="hover:text-black transition cursor-pointer" data-i18n="ck.navStores">Stores</button>
                </div>
            </div>

            <!-- Categories Dropdown Panel (Not clipped by horizontal scroll container) -->
            <div id="menuCategoriesDropdown" class="hidden absolute left-0 right-0 sm:right-auto w-[calc(100vw-1.5rem)] sm:w-[460px] max-w-full top-full mt-2 z-40 bg-white rounded-2xl border border-stone-200 shadow-2xl p-3">
                <div id="menuCategoriesList" class="grid grid-cols-2 gap-1.5 max-h-72 overflow-y-auto">
                    <!-- Dynamic categories injected by renderMenuCategories() -->
                </div>
            </div>
        </nav>

        <?php if (!$isPromoPage): ?>

        <!-- TikTok Video Section (Below Hero Banner) -->
        <section id="tiktokSection" class="space-y-3 hidden">
            <div class="xmas-section-bar flex items-center justify-between flex-wrap gap-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-stone-900 text-pink-400 flex items-center justify-center shadow-xs">
                        <i data-lucide="video" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h2 data-i18n="tiktok.title" class="text-base sm:text-lg font-extrabold text-stone-900">🎵 TikTok ဗီဒီယိုများ</h2>
                        <p data-i18n="tiktok.subtitle" class="text-[11px] text-stone-500 font-medium">အိတ်ဒီဇိုင်းအသစ်များနှင့် အပြင်ပုံစံ ဗီဒီယိုများကို တိုက်ရိုက်ကြည့်ရှုပါ</p>
                    </div>
                </div>
                <a id="tiktokProfileFollowBtn" href="#" target="_blank" rel="noopener" class="hidden inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-pink-600 hover:bg-pink-700 text-white text-xs font-bold transition shadow-xs">
                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i> <span data-i18n="tiktok.followBtn">TikTok Follow လုပ်မည်</span>
                </a>
            </div>
            <div id="tiktokVideosGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- TikTok autoplay videos injected dynamically -->
            </div>
        </section>

        <!-- Announcements / Promotion Slideshow -->
        <div id="announcementsSection" class="space-y-3">
            <div class="xmas-section-bar flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i data-lucide="sparkles" class="w-5 h-5 text-amber-600"></i>
                    <h2 data-i18n="ann.title" class="text-lg font-bold text-stone-900">ဆိုင်သတင်းနှင့် အထူးအစီအစဉ်များ</h2>
                </div>
                <!-- Slider Nav Controls -->
                <div id="announcementNavControls" class="flex items-center gap-2">
                    <button id="annPrevBtn" onclick="prevAnnouncementSlide()" data-i18n-title="ann.prevTitle" title="ရှေ့သို့" class="w-8 h-8 rounded-full bg-white border border-stone-200 text-stone-700 hover:bg-stone-100 flex items-center justify-center shadow-xs transition active:scale-95">
                        <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    </button>
                    <button id="annNextBtn" onclick="nextAnnouncementSlide()" data-i18n-title="ann.nextTitle" title="နောက်သို့" class="w-8 h-8 rounded-full bg-white border border-stone-200 text-stone-700 hover:bg-stone-100 flex items-center justify-center shadow-xs transition active:scale-95">
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <!-- Slideshow Container -->
            <div id="announcementsSliderWrapper" class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-stone-900 via-stone-800 to-amber-950 text-white shadow-xl border border-stone-850">
                <div id="announcementsTrack" class="flex transition-transform duration-500 ease-out w-full">
                    <!-- Slides injected dynamically -->
                </div>

                <!-- Slide Dots Indicators -->
                <div id="announcementDots" class="absolute bottom-3 left-1/2 -translate-x-1/2 flex items-center gap-1.5 z-10 bg-black/40 backdrop-blur-sm px-3 py-1 rounded-full">
                    <!-- Dots injected dynamically -->
                </div>
            </div>
        </div>

        <!-- Best Selling Products Showcase (Slideshow up to 10 Items) -->
        <section id="bestSellersSection" class="space-y-2.5 hidden">
            <div class="flex items-center justify-between flex-wrap gap-2 bg-gradient-to-r from-amber-50 via-white to-rose-50 px-4 py-2.5 rounded-2xl border border-amber-200/70">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-amber-600 text-white flex items-center justify-center shadow-xs">
                        <i data-lucide="award" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h2 data-i18n="best.title" class="text-sm sm:text-base font-extrabold text-stone-900">🔥 အရောင်းရဆုံး အိတ်များ (Best Sellers)</h2>
                        <p data-i18n="best.subtitle" class="text-[11px] text-stone-500 font-medium">အော်ဒါအတက်ဆုံး Top 10 ဒီဇိုင်းများ (Slideshow)</p>
                    </div>
                </div>
                <div id="bestSellersNavControls" class="flex items-center gap-1.5">
                    <button type="button" id="bestSellerPrevBtn" onclick="prevBestSellerSlide()" data-i18n-title="ann.prevTitle" title="ရှေ့သို့" class="w-8 h-8 rounded-full bg-white border border-amber-200 text-stone-700 hover:bg-amber-50 flex items-center justify-center shadow-xs transition active:scale-95">
                        <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    </button>
                    <button type="button" id="bestSellerNextBtn" onclick="nextBestSellerSlide()" data-i18n-title="ann.nextTitle" title="နောက်သို့" class="w-8 h-8 rounded-full bg-white border border-amber-200 text-stone-700 hover:bg-amber-50 flex items-center justify-center shadow-xs transition active:scale-95">
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
            <div id="bestSellersSliderWrapper" class="relative overflow-hidden py-0.5" onmouseenter="pauseBestSellerAutoSlide()" onmouseleave="startBestSellerAutoSlide()">
                <div id="bestSellersTrack" class="flex -mx-1.5 transition-transform duration-500 ease-out">
                    <!-- Best seller slides injected dynamically -->
                </div>
            </div>
            <div id="bestSellersDots" class="flex items-center justify-center gap-1.5 pt-0.5">
                <!-- Slide dots injected dynamically -->
            </div>
        </section>

        <!-- Category-wise Products Showcases (Slideshow per Category right below Best Sellers) -->
        <section id="categorySlideshowsSection" class="space-y-5 hidden">
            <!-- Category slideshows injected dynamically -->
        </section>

        <!-- Promotion Products Preview (4 Items + Link to Promotions Page) -->
        <section id="homePromotionsSection" class="space-y-2.5 hidden">
            <div class="flex items-center justify-between flex-wrap gap-2 bg-gradient-to-r from-rose-50 via-white to-amber-50 px-4 py-2.5 rounded-2xl border border-rose-200/70">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-gradient-to-r from-rose-600 to-amber-600 text-white flex items-center justify-center shadow-xs">
                        <i data-lucide="flame" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h2 data-i18n="homePromo.title" class="text-sm sm:text-base font-extrabold text-stone-900">🎁 Promotion ပေးထားသော အိတ်များ</h2>
                        <p data-i18n="homePromo.subtitle" class="text-[11px] text-stone-500 font-medium">အထူးလျှော့ဈေးနှင့် Promotion ပေးထားသော ဒီဇိုင်းများ</p>
                    </div>
                </div>
                <a href="promotions.php" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-rose-600 to-amber-600 hover:from-rose-700 hover:to-amber-700 text-white text-[11px] font-extrabold transition shadow-xs">
                    <span data-i18n="homePromo.viewAll">ဆက်လက်ကြည့်ရှုရန်</span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>
            <div id="homePromotionsGrid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <!-- 4 promotion products injected dynamically -->
            </div>
        </section>
        <?php endif; ?>

        <!-- Categories Filter Tabs -->
        <div id="catalogSection" class="space-y-4">
            <div class="xmas-section-bar flex items-center justify-between flex-wrap gap-3">
                <div class="flex items-center gap-2">
                    <i data-lucide="<?php echo $isPromoPage ? 'flame' : 'layout-grid'; ?>" class="w-5 h-5 <?php echo $isPromoPage ? 'text-rose-600' : 'text-amber-600'; ?>"></i>
                    <h2 data-i18n="<?php echo $isPromoPage ? 'catalog.promoTitle' : 'catalog.title'; ?>" class="text-xl font-extrabold text-stone-900"><?php echo $isPromoPage ? 'Promotion ပေးထားသော ကုန်ပစ္စည်းများ' : 'ပစ္စည်းအမျိုးအစားများ'; ?></h2>
                </div>
                <div class="flex items-center gap-2">
                    <label data-i18n="catalog.sortLabel" class="text-xs text-stone-500 font-medium">အစီအစဉ် -</label>
                    <select id="sortBy" onchange="currentProductPage = 1; renderProducts();" class="bg-white border border-stone-200 rounded-xl px-3 py-1.5 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                        <option value="featured" data-i18n="catalog.sortFeatured">အထူးအကြံပြု (Featured)</option>
                        <option value="price-asc" data-i18n="catalog.sortPriceAsc">ဈေးနှုန်း: အနိမ့်မှ အမြင့်</option>
                        <option value="price-desc" data-i18n="catalog.sortPriceDesc">ဈေးနှုန်း: အမြင့်မှ အနိမ့်</option>
                        <option value="rating" data-i18n="catalog.sortRating">သုံးသပ်ချက် အများဆုံး</option>
                    </select>
                </div>
            </div>

            <!-- Categories Tabs List -->
            <div id="categoryTabs" class="flex gap-2 overflow-x-auto pb-2 hide-scrollbar">
                <!-- Dynamically filled categories -->
            </div>
        </div>

        <!-- Products Grid -->
        <div>
            <div id="productsGrid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-2.5 sm:gap-4">
                <!-- Dynamically filled products -->
            </div>
            <div id="productsPagination" class="hidden mt-8 flex flex-col items-center gap-3"></div>
            <noscript>
                <div class="bg-white rounded-3xl border border-stone-200 p-6 space-y-4">
                    <h2 class="text-lg font-extrabold text-stone-900"><?php echo htmlspecialchars($seo['shopName'] . ' - ' . $seo['shopNameMm']); ?></h2>
                    <p class="text-sm text-stone-600"><?php echo htmlspecialchars($seo['description']); ?></p>
                    <?php if (!empty($seo['categories'])): ?>
                    <div class="flex flex-wrap gap-2 text-xs">
                        <?php foreach ($seo['categories'] as $cat): ?>
                        <a href="?category=<?php echo urlencode($cat['id']); ?>" class="px-3 py-1 rounded-full bg-stone-100 text-stone-800 font-semibold">
                            <?php echo htmlspecialchars($cat['labelEn'] . (!empty($cat['labelMm']) ? ' (' . $cat['labelMm'] . ')' : '')); ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($seo['products'])): ?>
                    <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                        <?php foreach ($seo['products'] as $sp): ?>
                        <li class="border border-stone-200 rounded-2xl p-4">
                            <a href="?product=<?php echo urlencode($sp['id']); ?>" class="font-bold text-stone-900 hover:underline">
                                <?php echo htmlspecialchars($sp['nameEn'] . ' - ' . $sp['nameMm']); ?>
                            </a>
                            <p class="text-xs text-stone-600 mt-1"><?php echo htmlspecialchars(seoTruncateText($sp['descriptionMm'] ?: $sp['descriptionEn'], 120)); ?></p>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
            </noscript>
            <div id="emptyState" class="hidden text-center py-16 bg-white rounded-3xl border border-stone-200/80 p-8">
                <div class="w-16 h-16 bg-stone-100 text-stone-400 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i data-lucide="search-x" class="w-8 h-8"></i>
                </div>
                <h3 data-i18n="catalog.emptyTitle" class="text-base font-bold text-stone-800">ရှာဖွေထားသော အိတ် မတွေ့ရှိပါ</h3>
                <p data-i18n="catalog.emptyDesc" class="text-xs text-stone-500 mt-1">အခြား အမည် သို့မဟုတ် အမျိုးအစားတစ်ခုခုကို ရွေးချယ်ကြည့်ပါ။</p>
            </div>
        </div>

    </main>

    <!-- Footer & Shop Info -->
    <footer id="shopFooter" class="relative z-10 bg-stone-900 text-stone-300 mt-16 border-t border-stone-800">
        <div class="w-full mx-auto px-4 sm:px-6 lg:px-10 xl:px-12 py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <!-- Col 1: Brand Info -->
                <div class="space-y-3">
                    <div class="flex items-center">
                        <div id="footerBrandLogoWrapper" class="bg-white rounded-2xl p-2 shadow-xs inline-flex items-center">
                            <img id="footerBrandLogoImg" src="assets/images/pontpont_logo.jpg" alt="Pont Pont Handbag" class="h-10 sm:h-12 w-auto max-w-[200px] object-contain">
                        </div>
                    </div>
                    <p data-i18n="footer.about" class="text-xs text-stone-400 leading-relaxed">
                        မန္တလေးမြို့၏ နာမည်ကျော် အမျိုးသမီးနှင့် အမျိုးသား လက်ကိုင်အိတ်၊ ဘေးလွယ်အိတ်၊ ကျောပိုးအိတ် လက်လီ/လက်ကား အရောင်းဆိုင်ကြီး။
                    </p>
                    <p data-i18n="footer.hours" class="text-xs text-amber-400 font-semibold">
                        ဆိုင်ဖွင့်ချိန်: နေ့စဉ် မနက် 8:00 AM မှ ည 7:00 PM အထိ
                    </p>
                </div>

                <!-- Col 2: Branches -->
                <div class="space-y-3">
                    <h4 data-i18n="footer.branchesTitle" class="text-sm font-bold text-white uppercase tracking-wider">မန္တလေး ဆိုင်ခွဲ (၃) ဆိုင်</h4>
                    <ul class="text-xs space-y-2.5 text-stone-400">
                        <li>
                            <strong data-i18n="footer.b1Name" class="text-stone-200 block">ပင်မဆိုင် - ၆၅ လမ်း</strong>
                            <span data-i18n="footer.b1Addr">၆၅ လမ်း၊ ၁၀၇ လမ်းနှင့် ၁၀၈ လမ်းကြား၊ မန္တလေးမြို့။</span>
                        </li>
                        <li>
                            <strong data-i18n="footer.b2Name" class="text-stone-200 block">ဆိုင်ခွဲ (၂) - ၇၃ လမ်း</strong>
                            <span data-i18n="footer.b2Addr">၇၃ လမ်း၊ ၃၆ လမ်းနှင့် ၃၇ လမ်းကြား၊ မန္တလေးမြို့။</span>
                        </li>
                        <li>
                            <strong data-i18n="footer.b3Name" class="text-stone-200 block">ဆိုင်ခွဲ (၃) - တံခွန်တိုင်</strong>
                            <span data-i18n="footer.b3Addr">၇၈ လမ်း (ရန်ကုန်-မန္တလေး လမ်းမကြီး)၊ တံခွန်တိုင်ဈေးအနီး၊ မန္တလေးမြို့။</span>
                        </li>
                    </ul>
                </div>

                <!-- Col 3: Contact, Social & Payments -->
                <div class="space-y-3">
                    <h4 data-i18n="footer.phonesTitle" class="text-sm font-bold text-white uppercase tracking-wider">ဆက်သွယ်ရန် ဖုန်းနံပါတ်များ</h4>
                    <div id="footerPhonesList" class="space-y-1.5 text-xs">
                        <a href="tel:09963000502" class="block text-amber-400 font-bold hover:underline">📞 09-963000502</a>
                        <a href="tel:09750072752" class="block text-stone-300 hover:text-white">📞 09-750072752</a>
                        <a href="tel:09404448881" class="block text-stone-300 hover:text-white">📞 09-404448881</a>
                    </div>
                    <div id="footerSocialLinksSection" class="pt-2 hidden">
                        <h5 data-i18n="footer.socialsTitle" class="text-xs font-semibold text-stone-300 mb-2">Social Media Accounts</h5>
                        <div id="footerSocialLinks" class="flex flex-wrap gap-2"></div>
                    </div>
                    <div class="pt-2">
                        <h5 data-i18n="footer.paymentsTitle" class="text-xs font-semibold text-stone-300 mb-1.5">ငွေပေးချေမှု နည်းလမ်းများ</h5>
                        <div class="flex gap-2">
                            <span class="bg-blue-900/60 text-blue-300 border border-blue-700/50 text-[10px] font-bold px-2 py-1 rounded">KBZPay</span>
                            <span class="bg-amber-900/60 text-amber-300 border border-amber-700/50 text-[10px] font-bold px-2 py-1 rounded">WavePay</span>
                            <span data-i18n="footer.codBadge" class="bg-stone-800 text-stone-300 border border-stone-700 text-[10px] font-bold px-2 py-1 rounded">COD အိမ်ရောက်ငွေချေ</span>
                        </div>
                    </div>
                </div>

                <!-- Col 4: Wholesale Info -->
                <div class="space-y-3">
                    <h4 data-i18n="footer.wholesaleTitle" class="text-sm font-bold text-white uppercase tracking-wider">လက်ကား မှာယူလိုသူများအတွက်</h4>
                    <p data-i18n="footer.wholesaleDesc" class="text-xs text-stone-400 leading-relaxed">
                        နယ်ဝေးမှ ပြန်လည်ရောင်းချလိုသော လက်ကားမိတ်ဆွေများအတွက် အိတ် (၅) လုံးနှင့်အထက် လက်ကားဈေးနှုန်း သီးသန့်ဖြင့် မန္တလေးမှ နေ့ချင်း ကားဂိတ်တင်ပေးပါသည်။
                    </p>
                    <div data-i18n="footer.wholesaleNote" class="p-3 rounded-xl bg-stone-800/80 border border-stone-700/60 text-xs text-amber-300">
                        ✨ လက်ကားဈေးနှုန်းများကို အိတ်တစ်ခုချင်းစီတွင် ကြည့်ရှုနိုင်ပါသည်။
                    </div>
                    <div class="pt-1 space-y-2">
                        <a href="downloads/pontpont-bag-shop-v1.0.2.apk" download="PontPontBagShop-v1.0.2.apk" class="flex items-center justify-between gap-2 p-3 rounded-xl bg-emerald-950/70 hover:bg-emerald-900/80 border border-emerald-700/60 text-xs text-emerald-200 transition">
                            <span class="flex items-center gap-2 font-bold">
                                <i data-lucide="smartphone" class="w-4 h-4 text-emerald-400 shrink-0"></i>
                                <span>Pont Pont Bag Shop APK (Android v1.0.2)</span>
                            </span>
                            <i data-lucide="download" class="w-4 h-4 text-emerald-400 shrink-0"></i>
                        </a>
                        <a href="downloads/PontPontShop-Windows-v1.0.2.zip" download="PontPontShop-Windows-v1.0.2.zip" class="flex items-center justify-between gap-2 p-3 rounded-xl bg-sky-950/70 hover:bg-sky-900/80 border border-sky-700/60 text-xs text-sky-200 transition">
                            <span class="flex items-center gap-2 font-bold">
                                <i data-lucide="monitor" class="w-4 h-4 text-sky-400 shrink-0"></i>
                                <span>Pont Pont Shop Windows (v1.0.2)</span>
                            </span>
                            <i data-lucide="download" class="w-4 h-4 text-sky-400 shrink-0"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="mt-12 pt-6 border-t border-stone-800 flex flex-col sm:flex-row items-center justify-between text-xs text-stone-500 gap-3">
                <p data-i18n="footer.copyright">© 2027 Pont Pont bag Shop (မန္တလေး). All rights reserved.</p>
                <div class="flex flex-wrap items-center gap-4">
                    <a href="guide.php" class="text-stone-400 hover:text-amber-300 transition">customer လမ်းညွှန်</a>
                    <a href="privacy-policy.php" data-i18n="footer.privacy" class="text-stone-400 hover:text-amber-300 transition">Privacy Policy</a>
                    <a href="data-deletion.php" data-i18n="footer.dataDeletion" class="text-stone-400 hover:text-amber-300 transition">User Data Deletion</a>
                    <span>Designed By ZML</span>
                </div>
            </div>
        </div>
    </footer>

    <!-- =================================================================== -->
    <!-- MODALS & DRAWERS -->
    <!-- =================================================================== -->

    <!-- 0. LEFT SLIDE-OUT SIDEBAR MENU DRAWER -->
    <div id="sideMenuDrawer" class="fixed inset-0 z-50 pointer-events-none hidden" role="dialog" aria-modal="true" aria-label="Sidebar Navigation">
        <!-- Backdrop -->
        <div id="sideMenuBackdrop" onclick="toggleSideMenu(false)" class="fixed inset-0 bg-black/55 backdrop-blur-xs opacity-0 transition-opacity duration-300"></div>

        <!-- Left Slide-Out Panel -->
        <aside id="sideMenuPanel" class="fixed inset-y-0 left-0 w-[300px] sm:w-[340px] max-w-[88vw] bg-white shadow-2xl border-r border-stone-200 flex flex-col transform -translate-x-full transition-transform duration-300 ease-out">
            <!-- Sidebar Header -->
            <div class="p-4 border-b border-stone-200 flex items-center justify-between bg-stone-50/90">
                <a href="index.php" class="flex items-center gap-2.5 min-w-0">
                    <img src="assets/images/pontpont_logo.jpg" alt="Pont Pont Handbag" class="h-9 w-auto max-w-[140px] object-contain">
                </a>
                <div class="flex items-center gap-2 shrink-0">
                    <div id="sideMenuLangSwitcher" class="inline-flex items-center rounded-xl bg-stone-200/70 border border-stone-200 p-0.5 text-[10px] font-extrabold">
                        <button type="button" id="sideLangBtnMy" onclick="setSiteLang('my')" class="px-2 py-1 rounded-lg transition cursor-pointer">MM</button>
                        <button type="button" id="sideLangBtnEn" onclick="setSiteLang('en')" class="px-2 py-1 rounded-lg transition cursor-pointer">EN</button>
                    </div>
                    <button type="button" onclick="toggleSideMenu(false)" aria-label="Close Menu" class="p-2 rounded-xl text-stone-500 hover:text-stone-900 hover:bg-stone-200/80 transition cursor-pointer">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            <!-- Sidebar Body -->
            <div class="flex-1 overflow-y-auto p-4 space-y-6">
                <!-- Quick Navigation Links -->
                <div class="space-y-1.5">
                    <p data-i18n="menu.title" class="text-[10px] font-extrabold uppercase tracking-widest text-stone-400 px-2 mb-2">မီနူး (Menu)</p>
                    <a href="index.php" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold transition <?php echo !$isPromoPage ? 'bg-amber-600 text-white shadow-xs' : 'text-stone-800 hover:bg-stone-100'; ?>">
                        <i data-lucide="home" class="w-4 h-4 shrink-0"></i>
                        <span data-i18n="menu.home">ပင်မ</span>
                    </a>
                    <button type="button" onclick="sideMenuGo('catalog')" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold text-stone-800 hover:bg-stone-100 transition text-left cursor-pointer">
                        <i data-lucide="shopping-bag" class="w-4 h-4 text-amber-600 shrink-0"></i>
                        <span data-i18n="menu.allBags">အိတ်အားလုံး</span>
                    </button>
                    <button type="button" onclick="sideMenuGo('bestSellers')" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold text-stone-800 hover:bg-stone-100 transition text-left cursor-pointer">
                        <i data-lucide="award" class="w-4 h-4 text-amber-600 shrink-0"></i>
                        <span data-i18n="menu.bestSellers">အရောင်းရဆုံး</span>
                    </button>
                    <a href="promotions.php" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-extrabold transition <?php echo $isPromoPage ? 'bg-amber-600 text-white shadow-xs' : 'text-rose-700 bg-rose-50 hover:bg-rose-100'; ?>">
                        <i data-lucide="flame" class="w-4 h-4 shrink-0"></i>
                        <span data-i18n="menu.promotions">Promotions</span>
                    </a>
                    <a href="community.php" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-extrabold text-purple-800 bg-purple-50 hover:bg-purple-100 transition">
                        <i data-lucide="users" class="w-4 h-4 text-purple-600 shrink-0"></i>
                        <span>Community (Group &amp; Private Chat)</span>
                    </a>
                    <a href="guide.php" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-extrabold text-teal-800 bg-teal-50 hover:bg-teal-100 transition">
                        <i data-lucide="book-open" class="w-4 h-4 text-teal-600 shrink-0"></i>
                        <span>customer လမ်းညွှန်</span>
                    </a>
                    <button type="button" onclick="sideMenuGo('announcements')" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold text-stone-800 hover:bg-stone-100 transition text-left cursor-pointer">
                        <i data-lucide="sparkles" class="w-4 h-4 text-amber-600 shrink-0"></i>
                        <span data-i18n="menu.announcements">သတင်းနှင့် အစီအစဉ်</span>
                    </button>
                    <button type="button" id="sideMenuTiktokBtn" onclick="sideMenuGo('tiktok')" class="hidden w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold text-stone-800 hover:bg-stone-100 transition text-left cursor-pointer">
                        <i data-lucide="video" class="w-4 h-4 text-pink-600 shrink-0"></i>
                        <span data-i18n="menu.tiktok">TikTok ဗီဒီယို</span>
                    </button>
                    <button type="button" onclick="sideMenuGo('branches')" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold text-stone-800 hover:bg-stone-100 transition text-left cursor-pointer">
                        <i data-lucide="map-pin" class="w-4 h-4 text-amber-600 shrink-0"></i>
                        <span data-i18n="menu.branches">ဆိုင်ခွဲများနှင့် ဆက်သွယ်ရန်</span>
                    </button>
                    <a href="downloads/pontpont-bag-shop-v1.0.2.apk" download="PontPontBagShop-v1.0.2.apk" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-extrabold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 transition">
                        <i data-lucide="smartphone" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                        <span>Android App (APK v1.0.2)</span>
                    </a>
                    <a href="downloads/PontPontShop-Windows-v1.0.2.zip" download="PontPontShop-Windows-v1.0.2.zip" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-extrabold text-sky-800 bg-sky-50 hover:bg-sky-100 transition">
                        <i data-lucide="monitor" class="w-4 h-4 text-sky-600 shrink-0"></i>
                        <span>Windows App (v1.0.2)</span>
                    </a>
                    <div id="sideMenuAdminGroup" class="hidden pt-2 mt-2 border-t border-stone-200 space-y-1.5">
                        <a href="admin.php" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-extrabold text-amber-300 bg-stone-900 hover:bg-black transition">
                            <i data-lucide="shield-check" class="w-4 h-4 text-amber-400 shrink-0"></i>
                            <span>Admin Dashboard</span>
                        </a>
                        <a href="admin-guide.php" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-extrabold text-teal-800 bg-teal-50 hover:bg-teal-100 border border-teal-200 transition">
                            <i data-lucide="book-open" class="w-4 h-4 text-teal-600 shrink-0"></i>
                            <span>admin လမ်းညွှန် (အသေးစိတ်)</span>
                        </a>
                        <a href="editphoto.php" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-extrabold text-amber-900 bg-amber-50 hover:bg-amber-100 border border-amber-200 transition">
                            <i data-lucide="scissors" class="w-4 h-4 text-amber-700 shrink-0"></i>
                            <span>ပုံနောက်ခံဖြတ် Studio</span>
                        </a>
                    </div>
                </div>

                <!-- Categories Section -->
                <div class="pt-4 border-t border-stone-200 space-y-2">
                    <p data-i18n="menu.categories" class="text-[10px] font-extrabold uppercase tracking-widest text-stone-400 px-2">အမျိုးအစားများ</p>
                    <div id="sideMenuCategoriesList" class="space-y-1.5">
                        <!-- Dynamic categories injected by renderSideMenuCategories() -->
                    </div>
                </div>
            </div>

            <!-- Sidebar Footer -->
            <div class="p-4 border-t border-stone-200 bg-stone-50 text-xs space-y-2">
                <div class="flex items-center justify-between text-[11px] text-stone-500">
                    <span data-i18n="menu.openHoursShort">နေ့စဉ် 8:00 AM - 7:00 PM</span>
                    <a id="sideMenuPhoneLink" href="tel:09963000502" class="font-bold text-amber-700 hover:underline">09-963000502</a>
                </div>
                <button type="button" onclick="toggleSideMenu(false); handleUserBtnClick();" class="w-full py-2.5 px-3 rounded-xl border border-stone-300 bg-white hover:bg-stone-100 text-stone-800 font-bold flex items-center justify-center gap-2 transition cursor-pointer">
                    <i data-lucide="user" class="w-4 h-4"></i>
                    <span id="sideMenuUserText" data-i18n="nav.login">အကောင့်ဝင်ရန်</span>
                </button>
            </div>
        </aside>
    </div>

    <!-- 1. PRODUCT DETAIL MODAL -->
    <div id="productModal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-start sm:items-center justify-center p-2 sm:p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-5xl w-full overflow-hidden shadow-2xl border border-stone-200 animate-in fade-in zoom-in-95 duration-150 my-auto max-h-[92vh] overflow-y-auto">
            <div class="relative">
                <button onclick="closeProductModal()" class="absolute right-3 top-3 sm:right-4 sm:top-4 z-10 w-9 h-9 rounded-full bg-black/50 text-white hover:bg-black/70 flex items-center justify-center transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
                <div class="grid grid-cols-1 md:grid-cols-12">
                    <!-- Image / Hover Video -->
                    <div class="md:col-span-7 min-h-[300px] sm:min-h-[380px] md:min-h-[520px] max-h-[78vh] bg-stone-100 relative flex items-center justify-center p-2">
                        <img id="modalProductImage" src="" alt="" class="w-full h-full max-h-[75vh] object-contain">
                        <video id="modalProductVideo" src="" class="hidden w-full h-full max-h-[75vh] object-contain rounded-xl bg-black" controls playsinline loop></video>
                        <span id="modalProductBadge" class="absolute top-4 left-4 bg-amber-500 text-stone-950 text-xs font-black px-2.5 py-1 rounded-full shadow-md"></span>
                        <button type="button" id="modalMediaToggleBtn" onclick="toggleModalProductMedia()" class="hidden absolute bottom-4 left-4 z-10 bg-stone-900/85 hover:bg-stone-900 text-white text-xs font-bold px-3.5 py-2 rounded-full shadow-lg flex items-center gap-1.5 backdrop-blur-xs transition">
                            <i data-lucide="play-circle" class="w-4 h-4 text-amber-400"></i>
                            <span id="modalMediaToggleText">🎬 ဗီဒီယို ကြည့်မည်</span>
                        </button>
                    </div>

                    <!-- Details -->
                    <div class="md:col-span-5 p-4 sm:p-6 space-y-4">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span id="modalProductCategory" class="text-xs font-bold text-amber-600 uppercase tracking-wider"></span>
                                <span id="modalProductCode" class="hidden text-[11px] font-mono font-bold bg-stone-900 text-amber-300 px-2 py-0.5 rounded"></span>
                            </div>
                            <h3 id="modalProductNameEn" class="text-lg font-extrabold text-stone-900 mt-0.5"></h3>
                            <h4 id="modalProductNameMm" class="text-sm font-semibold text-stone-600"></h4>
                        </div>

                        <!-- Price box -->
                        <div class="p-3 rounded-2xl bg-amber-50/70 border border-amber-200/80 space-y-1">
                            <div class="flex items-baseline gap-2">
                                <span id="modalProductPrice" class="text-2xl font-black text-amber-900"></span>
                                <span id="modalProductOriginalPrice" class="text-xs text-stone-400 line-through"></span>
                            </div>
                            <div id="modalWholesalePriceBox" class="text-xs font-bold text-amber-800 flex items-center gap-1.5 pt-1 border-t border-amber-200/60">
                                <i data-lucide="tag" class="w-3.5 h-3.5"></i>
                                <span id="modalWholesalePriceText"></span>
                            </div>
                        </div>

                        <!-- Colors Selection -->
                        <div>
                            <label class="block text-xs font-bold text-stone-700 mb-2"><span data-i18n="product.selectColor">အရောင် ရွေးချယ်ရန် (Colors) - </span><span id="selectedColorName" class="text-amber-600"></span></label>
                            <div id="modalColorsList" class="flex flex-wrap gap-2"></div>
                        </div>

                        <!-- Specs -->
                        <div class="text-xs space-y-1 text-stone-600 bg-stone-50 p-3 rounded-xl border border-stone-200/60">
                            <p><strong data-i18n="product.materialLabel">သားရေအမျိုးအစား:</strong> <span id="modalProductMaterial"></span></p>
                            <p><strong data-i18n="product.dimensionsLabel">ဆိုဒ်အတိုင်းအတာ:</strong> <span id="modalProductDimensions"></span></p>
                            <p><strong data-i18n="product.stockLabel">ပစ္စည်းအခြေအနေ:</strong> <span id="modalProductStock" class="font-bold text-emerald-600"></span></p>
                        </div>

                        <!-- Description -->
                        <p id="modalProductDescMm" class="text-xs text-stone-600 leading-relaxed"></p>

                        <!-- Actions -->
                        <div class="flex flex-col sm:flex-row gap-2 pt-2">
                            <button id="modalAddToCartBtn" onclick="addModalProductToCart()" class="flex-1 bg-amber-600 hover:bg-amber-700 text-white font-bold py-3 px-4 rounded-xl text-xs transition shadow-md shadow-amber-600/20 flex items-center justify-center gap-2">
                                <i data-lucide="shopping-cart" class="w-4 h-4"></i>
                                <span data-i18n="product.addToCart">ခြင်းတောင်းထဲ ထည့်မည်</span>
                            </button>
                            <button id="modalBuyNowBtn" onclick="buyNowModalProduct()" data-i18n="product.buyNow" class="w-full sm:w-auto px-5 bg-stone-900 hover:bg-black text-white font-bold py-3 rounded-xl text-xs transition">
                                တန်းဝယ်မည်
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. CART & CHECKOUT DRAWER -->
    <div id="cartDrawer" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs">
        <div class="absolute inset-y-0 right-0 max-w-md w-full bg-white shadow-2xl flex flex-col h-full transform transition ease-in-out duration-300">
            <!-- Header -->
            <div class="p-4 border-b border-stone-200 flex items-center justify-between bg-stone-50">
                <div class="flex items-center gap-2">
                    <i data-lucide="shopping-cart" class="w-5 h-5 text-amber-600"></i>
                    <h3 class="font-extrabold text-stone-900" id="cartDrawerTitle">ဝယ်ယူမည့် ခြင်းတောင်း</h3>
                </div>
                <button onclick="toggleCartDrawer(false)" class="p-2 rounded-xl text-stone-400 hover:text-stone-700 hover:bg-stone-200 transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Drawer Body -->
            <div class="flex-1 overflow-y-auto p-4 space-y-4" id="cartDrawerBody">
                <!-- Cart Items List (Step 1) -->
                <div id="cartStepItems" class="space-y-3">
                    <div id="cartItemList" class="space-y-3"></div>

                    <!-- Promo Code Box -->
                    <div class="p-3 rounded-2xl bg-stone-50 border border-stone-200 space-y-2">
                        <label data-i18n="cart.promoLabel" class="block text-xs font-bold text-stone-700">လျှော့ဈေးကူပွန် ကုဒ် (Promo Code)</label>
                        <div class="flex gap-2">
                            <input type="text" id="promoInput" data-i18n-placeholder="cart.promoPlaceholder" placeholder="ဥပမာ: PONTPONT10" class="flex-1 px-3 py-1.5 rounded-xl border border-stone-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none uppercase font-mono">
                            <button onclick="applyPromoCode()" data-i18n="cart.promoApply" class="px-3 py-1.5 bg-stone-800 hover:bg-stone-900 text-white rounded-xl text-xs font-bold transition">Apply</button>
                        </div>
                        <p id="promoMessage" class="text-[11px] font-semibold text-emerald-600 hidden"></p>
                    </div>

                    <!-- Pricing Summary -->
                    <div class="bg-stone-50 p-4 rounded-2xl border border-stone-200 space-y-2 text-xs">
                        <div class="flex justify-between text-stone-600">
                            <span data-i18n="cart.subtotalLabel">ပစ္စည်းစုစုပေါင်း:</span>
                            <span id="cartSubtotalText" class="font-bold">0 Ks</span>
                        </div>
                        <div id="cartDiscountRow" class="flex justify-between text-emerald-600 hidden">
                            <span data-i18n="cart.discountLabel">ကူပွန်လျှော့ဈေး:</span>
                            <span id="cartDiscountText" class="font-bold">-0 Ks</span>
                        </div>
                        <div class="border-t border-stone-200 pt-2 flex justify-between text-sm font-extrabold text-stone-900">
                            <span data-i18n="cart.totalLabel">ကျသင့်ငွေ စုစုပေါင်း:</span>
                            <span id="cartTotalText" class="text-amber-700">0 Ks</span>
                        </div>
                    </div>
                </div>

                <!-- Checkout Form (Step 2) -->
                <div id="cartStepCheckout" class="space-y-4 hidden">
                    <button onclick="switchCartStep('items')" class="text-xs text-amber-600 font-bold hover:underline flex items-center gap-1 mb-2">
                        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> <span data-i18n="cart.backToCart">ခြင်းတောင်းသို့ ပြန်သွားမည်</span>
                    </button>

                    <h4 data-i18n="cart.shippingHeading" class="text-sm font-extrabold text-stone-900 border-b pb-2">ပို့ဆောင်ရမည့် လိပ်စာ ဖြည့်စွက်ပါ</h4>

                    <div class="space-y-3 text-xs">
                        <div>
                            <label data-i18n="cart.nameLabel" class="block font-bold text-stone-700 mb-1">အမည် (Customer Name) *</label>
                            <input type="text" id="orderCustomerName" data-i18n-placeholder="cart.namePlaceholder" placeholder="မပုံ့ပုံ့" class="w-full px-3 py-2 rounded-xl border border-stone-300 focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        </div>
                        <div>
                            <label data-i18n="cart.phoneLabel" class="block font-bold text-stone-700 mb-1">ဖုန်းနံပါတ် (Phone Number) *</label>
                            <input type="tel" id="orderPhone" placeholder="09xxxxxxxxx" class="w-full px-3 py-2 rounded-xl border border-stone-300 focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        </div>
                        <div>
                            <label data-i18n="cart.cityLabel" class="block font-bold text-stone-700 mb-1">မြို့နယ် (City) *</label>
                            <select id="orderCity" class="w-full px-3 py-2 rounded-xl border border-stone-300 focus:ring-2 focus:ring-amber-500 focus:outline-none bg-white">
                                <option value="Mandalay (မန္တလေး - မြို့တွင်း)">Mandalay (မန္တလေး - မြို့တွင်း)</option>
                                <option value="Pyin Oo Lwin (ပြင်ဦးလွင်)">Pyin Oo Lwin (ပြင်ဦးလွင်)</option>
                                <option value="Sagaing / Monywa (စစ်ကိုင်း / မုံရွာ)">Sagaing / Monywa (စစ်ကိုင်း / မုံရွာ)</option>
                                <option value="Yangon (ရန်ကုန်)">Yangon (ရန်ကုန်)</option>
                                <option value="Naypyidaw (နေပြည်တော်)">Naypyidaw (နေပြည်တော်)</option>
                                <option value="Taunggyi (တောင်ကြီး)">Taunggyi (တောင်ကြီး)</option>
                                <option value="Magway / Pakokku (မကွေး / ပခုက္ကူ)">Magway / Pakokku (မကွေး / ပခုက္ကူ)</option>
                                <option value="Other Cities / ကားဂိတ်တင် (အခြားမြို့များ)">Other Cities / ကားဂိတ်တင် (အခြားမြို့များ)</option>
                            </select>
                        </div>
                        <div>
                            <label data-i18n="cart.addressLabel" class="block font-bold text-stone-700 mb-1">အသေးစိတ် လိပ်စာ / အိမ်နံပါတ် / လမ်း *</label>
                            <textarea id="orderAddress" rows="2" data-i18n-placeholder="cart.addressPlaceholder" placeholder="အမှတ် (၁၂)၊ ၇၃ လမ်း၊ ..." class="w-full px-3 py-2 rounded-xl border border-stone-300 focus:ring-2 focus:ring-amber-500 focus:outline-none"></textarea>
                        </div>
                        <div>
                            <label data-i18n="cart.noteLabel" class="block font-bold text-stone-700 mb-1">မှတ်ချက် (Optional Note)</label>
                            <input type="text" id="orderNote" data-i18n-placeholder="cart.notePlaceholder" placeholder="ကားဂိတ်တင်ပေးရန် သို့မဟုတ် ဆက်သွယ်ရန်အချိန်" class="w-full px-3 py-2 rounded-xl border border-stone-300 focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        </div>

                        <!-- Payment Method Selection -->
                        <div class="pt-2">
                            <label data-i18n="cart.paymentMethodLabel" class="block font-bold text-stone-700 mb-1.5">ငွေပေးချေမှု နည်းလမ်း ရွေးချယ်ပါ *</label>
                            <div id="checkoutPaymentMethodsContainer" class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                <label class="payment-card border border-amber-500 bg-amber-50/30 rounded-xl p-2.5 text-center cursor-pointer hover:border-amber-500 transition">
                                    <input type="radio" name="paymentMethod" value="KPay" checked onchange="togglePaymentDetails()" class="hidden">
                                    <div class="font-bold text-blue-700">KBZPay</div>
                                    <div class="text-[10px] text-stone-500">ငွေလွှဲ</div>
                                </label>
                                <label class="payment-card border border-stone-200 rounded-xl p-2.5 text-center cursor-pointer hover:border-amber-500 transition">
                                    <input type="radio" name="paymentMethod" value="WavePay" onchange="togglePaymentDetails()" class="hidden">
                                    <div class="font-bold text-amber-600">WavePay</div>
                                    <div class="text-[10px] text-stone-500">ငွေလွှဲ</div>
                                </label>
                                <label class="payment-card border border-stone-200 rounded-xl p-2.5 text-center cursor-pointer hover:border-amber-500 transition">
                                    <input type="radio" name="paymentMethod" value="COD" onchange="togglePaymentDetails()" class="hidden">
                                    <div class="font-bold text-stone-800">COD</div>
                                    <div class="text-[10px] text-stone-500">အိမ်ရောက်ချေ</div>
                                </label>
                            </div>
                        </div>

                        <!-- Dynamic Transfer / Payment Info Box -->
                        <div id="transferInfoBox" class="p-3.5 rounded-2xl bg-blue-50 border border-blue-200 text-xs space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-blue-900" id="transferTitle">KPay အကောင့်နံပါတ်</span>
                                <button type="button" id="btnCopyAccount" onclick="copyAccountNo()" data-i18n="cart.copyAccBtn" class="bg-white border border-blue-200 px-2.5 py-1 rounded-lg text-[11px] font-bold text-blue-800 hover:bg-blue-100 transition">
                                    📋 Copy နံပါတ်
                                </button>
                            </div>
                            <p class="font-extrabold text-stone-900 text-sm" id="transferPhoneDisplay">09-963000502</p>
                            <p class="text-[11px] text-stone-600" id="transferNameRow"><span data-i18n="cart.accountNamePrefix">Account Name:</span> <strong id="transferNameDisplay">Ma Pont Pont (မပုံ့)</strong></p>
                            <p id="transferInstructions" class="text-[11px] text-stone-600 bg-white/70 p-2 rounded-xl border border-blue-100 leading-relaxed hidden"></p>
                            
                            <!-- QR Code Preview if configured -->
                            <div id="transferQrBox" class="p-2 bg-white rounded-xl border border-blue-200 flex items-center gap-3 hidden">
                                <img id="transferQrImg" src="" alt="QR" class="w-16 h-16 object-contain rounded-lg border border-stone-200">
                                <div class="text-[11px] text-stone-600 space-y-0.5">
                                    <span data-i18n="cart.qrHeading" class="font-bold text-stone-900 block">QR Code Scan ၍ ပေးချေနိုင်ပါသည်</span>
                                    <a id="transferQrLink" href="" target="_blank" data-i18n="cart.qrViewFull" class="inline-flex items-center gap-1 text-blue-600 hover:text-blue-800 font-bold underline">ပုံကြီးကြည့်ရန် ↗</a>
                                </div>
                            </div>

                            <div id="transferTxRefRow">
                                <label class="block font-bold text-blue-950 mt-2 mb-1" id="labelTxRef">ငွေလွှဲပြေစာ နောက်ဆုံး (၆) လုံး (Transaction Ref) *</label>
                                <input type="text" id="orderTxRef" data-i18n-placeholder="cart.txRefPlaceholder" placeholder="ဥပမာ: 849201" class="w-full px-3 py-1.5 rounded-xl border border-blue-300 bg-white focus:ring-2 focus:ring-blue-500 focus:outline-none">
                            </div>
                            <!-- Payment Slip Upload -->
                            <div class="pt-2 border-t border-blue-200/60" id="transferSlipRow">
                                <label class="block font-bold text-blue-950 mb-1" id="labelSlipUpload" data-i18n="cart.slipLabel">ငွေလွှဲပြေစာ Screenshot ပုံတင်ရန် (Payment Slip)</label>
                                <input type="file" id="orderSlipInput" accept="image/*" onchange="handleSlipFileSelect(event)" class="w-full text-xs text-stone-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer">
                                <div id="slipPreviewContainer" class="mt-2 relative inline-block hidden">
                                    <img id="slipPreviewImg" class="w-20 h-24 object-cover rounded-lg border border-blue-300 shadow-sm" src="" alt="Slip Preview">
                                    <button type="button" onclick="clearSlipFile()" class="absolute -top-1.5 -right-1.5 bg-red-600 text-white rounded-full w-5 h-5 flex items-center justify-center text-[10px] font-bold hover:bg-red-700">✕</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Order Success Confirmation (Step 3) -->
                <div id="cartStepSuccess" class="space-y-4 text-center py-6 hidden">
                    <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto">
                        <i data-lucide="check-circle" class="w-10 h-10"></i>
                    </div>
                    <h3 data-i18n="cart.successTitle" class="text-xl font-extrabold text-stone-900">အော်ဒါမှာယူမှု အောင်မြင်ပါသည်! 🎉</h3>
                    <p data-i18n="cart.successDesc" class="text-xs text-stone-600 leading-relaxed">
                        ပုံ့ပုံ့ အိတ်ဆိုင်အား အားပေးမှုကို ကျေးဇူးတင်ရှိပါသည်။ ဆိုင်ဝန်ထမ်းမှ မကြာမီ ဖုန်းဆက်သွယ်ပြီး အော်ဒါအတည်ပြုပေးပါမည်။
                    </p>
                    <div class="bg-stone-50 p-4 rounded-2xl border border-stone-200 text-left text-xs space-y-1.5">
                        <div class="flex justify-between">
                            <span data-i18n="cart.successOrderId" class="text-stone-500">Order ID:</span>
                            <span id="successOrderId" class="font-mono font-bold text-amber-700"></span>
                        </div>
                        <div class="flex justify-between">
                            <span data-i18n="cart.successTotal" class="text-stone-500">စုစုပေါင်း ကျသင့်ငွေ:</span>
                            <span id="successOrderTotal" class="font-bold text-stone-900"></span>
                        </div>
                        <div class="flex justify-between">
                            <span data-i18n="cart.successPayment" class="text-stone-500">ငွေပေးချေမှု:</span>
                            <span id="successOrderPayment" class="font-bold text-stone-900"></span>
                        </div>
                    </div>
                    <button onclick="toggleCartDrawer(false); location.reload();" data-i18n="cart.continueShopping" class="w-full bg-amber-600 hover:bg-amber-700 text-white font-bold py-3 rounded-xl text-xs transition shadow-md shadow-amber-600/20">
                        ဈေးဝယ်ခြင်း ဆက်လုပ်မည်
                    </button>
                </div>
            </div>

            <!-- Drawer Footer Buttons -->
            <div id="cartDrawerFooter" class="p-4 border-t border-stone-200 bg-stone-50">
                <button id="cartNextBtn" onclick="proceedToCheckout()" class="w-full bg-amber-600 hover:bg-amber-700 text-white font-bold py-3.5 rounded-xl text-xs transition shadow-md shadow-amber-600/20 flex items-center justify-center gap-2">
                    <span data-i18n="cart.proceedBtn">ငွေရှင်းမည် (Proceed to Checkout)</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
                <button id="cartSubmitBtn" onclick="submitOrder()" class="hidden w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3.5 rounded-xl text-xs transition shadow-md shadow-emerald-600/20 flex items-center justify-center gap-2">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span data-i18n="cart.confirmBtn">အော်ဒါ အတည်ပြုမည် (Confirm Order)</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 3. AUTH MODAL (LOGIN / REGISTER) -->
    <div id="authModal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl border border-stone-200 relative">
            <button onclick="closeAuthModal()" class="absolute right-4 top-4 text-stone-400 hover:text-stone-700">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>

            <!-- Tabs -->
            <div class="flex border-b border-stone-200 mb-5">
                <button id="authTabLogin" onclick="switchAuthTab('login')" data-i18n="auth.tabLogin" class="flex-1 pb-3 text-sm font-bold text-amber-600 border-b-2 border-amber-600 text-center">
                    အကောင့်ဝင်ရန် (Login)
                </button>
                <button id="authTabRegister" onclick="switchAuthTab('register')" data-i18n="auth.tabRegister" class="flex-1 pb-3 text-sm font-bold text-stone-500 border-b-2 border-transparent text-center hover:text-stone-800">
                    အကောင့်သစ်ဖွင့်ရန် (Sign Up)
                </button>
            </div>

            <!-- Facebook One-Click Login & Official XFBML fb:login-button -->
            <div id="fbAuthContainer" class="space-y-3 mb-4">
                <button type="button" id="fbLoginBtn" onclick="loginWithFacebook()" class="w-full bg-[#1877F2] hover:bg-[#166FE5] text-white font-bold py-3 px-4 rounded-xl text-sm transition shadow-md shadow-blue-600/20 flex items-center justify-center gap-2.5 cursor-pointer">
                    <svg class="w-5 h-5 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                    <span id="fbLoginBtnText" data-i18n="auth.fbLoginBtn">Facebook ဖြင့် အကောင့်ဝင်မည်</span>
                </button>
                <div class="flex justify-center">
                    <?php if ($fbLoginConfigId !== ''): ?>
                    <fb:login-button
                      config_id="<?php echo htmlspecialchars($fbLoginConfigId, ENT_QUOTES, 'UTF-8'); ?>"
                      size="large"
                      button_type="continue_with"
                      onlogin="checkLoginState();">
                    </fb:login-button>
                    <?php else: ?>
                    <fb:login-button
                      scope="public_profile,email"
                      size="large"
                      button_type="continue_with"
                      onlogin="checkLoginState();">
                    </fb:login-button>
                    <?php endif; ?>
                </div>
                <div class="relative flex items-center justify-center pt-1">
                    <div class="border-t border-stone-200 w-full"></div>
                    <span data-i18n="auth.fbOrEmail" class="bg-white px-3 text-[11px] font-semibold text-stone-400 whitespace-nowrap">သို့မဟုတ် အီးမေးလ် / ဖုန်းဖြင့်</span>
                    <div class="border-t border-stone-200 w-full"></div>
                </div>
            </div>

            <!-- Login Form -->
            <form id="loginForm" onsubmit="handleLogin(event)" class="space-y-4">
                <div>
                    <label data-i18n="auth.email" class="block text-xs font-bold text-stone-700 mb-1">အီးမေးလ် သို့မဟုတ် ဖုန်းနံပါတ် (Email / Phone)</label>
                    <input type="text" id="loginEmail" required autocomplete="username" placeholder="name@gmail.com / 09xxxxxxxxx" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label data-i18n="auth.password" class="block text-xs font-bold text-stone-700 mb-1">စကားဝှက် (Password)</label>
                    <input type="password" id="loginPassword" required placeholder="••••••••" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <button type="submit" data-i18n="auth.loginBtn" class="w-full bg-amber-600 hover:bg-amber-700 text-white font-bold py-3 rounded-xl text-sm transition shadow-md shadow-amber-600/20">
                    အကောင့်ဝင်မည်
                </button>
            </form>

            <!-- Register Form -->
            <form id="registerForm" onsubmit="handleRegister(event)" class="space-y-3 hidden">
                <div>
                    <label data-i18n="auth.regName" class="block text-xs font-bold text-stone-700 mb-1">အမည် (Full Name) *</label>
                    <input type="text" id="regName" required placeholder="မပုံ့ပုံ့" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label data-i18n="auth.regEmail" class="block text-xs font-bold text-stone-700 mb-1">အီးမေးလ် (Email - မထည့်လည်းရပါသည်)</label>
                    <input type="email" id="regEmail" placeholder="name@gmail.com (Optional)" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label data-i18n="auth.regPassword" class="block text-xs font-bold text-stone-700 mb-1">စကားဝှက် (Password - အနည်းဆုံး ၆ လုံး) *</label>
                    <input type="password" id="regPassword" required minlength="6" placeholder="••••••••" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label data-i18n="auth.regPhone" class="block text-xs font-bold text-stone-700 mb-1">ဖုန်းနံပါတ် (Phone Number) *</label>
                    <input type="tel" id="regPhone" required placeholder="09xxxxxxxxx" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label data-i18n="auth.regCity" class="block text-xs font-bold text-stone-700 mb-1">မြို့ (City)</label>
                    <input type="text" id="regCity" placeholder="Mandalay" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label data-i18n="auth.regAddress" class="block text-xs font-bold text-stone-700 mb-1">လိပ်စာ (Address)</label>
                    <input type="text" id="regAddress" placeholder="၇၃ လမ်း၊ မန္တလေး" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <button type="submit" data-i18n="auth.regBtn" class="w-full bg-amber-600 hover:bg-amber-700 text-white font-bold py-3 rounded-xl text-xs transition shadow-md shadow-amber-600/20">
                    အကောင့်သစ် ဖွင့်မည်
                </button>
            </form>
        </div>
    </div>

    <!-- 4. USER PROFILE & MY ORDERS MODAL -->
    <div id="profileModal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl border border-stone-200 relative max-h-[90vh] overflow-y-auto">
            <button onclick="closeProfileModal()" class="absolute right-4 top-4 text-stone-400 hover:text-stone-700">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>

            <div class="flex items-center gap-3 border-b border-stone-100 pb-4 mb-6">
                <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold text-lg">
                    <i data-lucide="user" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 id="profileName" class="text-lg font-extrabold text-stone-900"></h3>
                    <p id="profileEmail" class="text-xs text-stone-500"></p>
                </div>
                <button onclick="handleLogout()" class="ml-auto text-xs text-red-600 hover:bg-red-50 font-bold px-3 py-1.5 rounded-xl border border-red-200 transition">
                    အကောင့်ထွက်မည် (Logout)
                </button>
            </div>

            <!-- Profile Info Form -->
            <form onsubmit="handleUpdateProfile(event)" class="space-y-3 mb-8 bg-stone-50 p-4 rounded-2xl border border-stone-200/80 text-xs">
                <h4 class="font-bold text-stone-900 text-sm">ကိုယ်ရေးအချက်အလက် ပြင်ဆင်ရန်</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-stone-700 mb-1">အမည်</label>
                        <input type="text" id="editName" class="w-full px-3 py-1.5 rounded-xl border border-stone-300">
                    </div>
                    <div>
                        <label class="block font-semibold text-stone-700 mb-1">ဖုန်းနံပါတ်</label>
                        <input type="tel" id="editPhone" class="w-full px-3 py-1.5 rounded-xl border border-stone-300">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-stone-700 mb-1">မြို့နယ်</label>
                    <input type="text" id="editCity" class="w-full px-3 py-1.5 rounded-xl border border-stone-300">
                </div>
                <div>
                    <label class="block font-semibold text-stone-700 mb-1">လိပ်စာ</label>
                    <input type="text" id="editAddress" class="w-full px-3 py-1.5 rounded-xl border border-stone-300">
                </div>
                <div>
                    <label class="block font-semibold text-stone-700 mb-1">လက်ရှိ စကားဝှက် (စကားဝှက်ပြောင်းလိုမှသာ ဖြည့်ပါ)</label>
                    <input type="password" id="editCurrentPassword" placeholder="••••••••" class="w-full px-3 py-1.5 rounded-xl border border-stone-300">
                </div>
                <div>
                    <label class="block font-semibold text-stone-700 mb-1">စကားဝှက်အသစ် (မပြောင်းလိုပါက အလွတ်ထားပါ)</label>
                    <input type="password" id="editPassword" placeholder="အနည်းဆုံး ၆ လုံး" class="w-full px-3 py-1.5 rounded-xl border border-stone-300">
                </div>
                <button type="submit" class="bg-stone-800 hover:bg-stone-900 text-white font-bold py-2 px-4 rounded-xl text-xs transition">
                    အချက်အလက် သိမ်းဆည်းမည်
                </button>
            </form>

            <!-- Order History List -->
            <div>
                <h4 class="font-extrabold text-stone-900 text-base mb-3 flex items-center gap-2">
                    <i data-lucide="package" class="w-5 h-5 text-amber-600"></i>
                    <span>မှာယူထားသော အော်ဒါမှတ်တမ်းများ (My Orders)</span>
                </h4>
                <div id="profileOrdersList" class="space-y-3">
                    <!-- Populated dynamically -->
                </div>
            </div>
        </div>
    </div>

    <!-- 5. ADMIN DASHBOARD MODAL -->
    <div id="adminModal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-2 sm:p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-5xl w-full p-4 sm:p-6 shadow-2xl border border-stone-200 relative max-h-[95vh] flex flex-col">
            <!-- Header -->
            <div class="flex items-center justify-between border-b border-stone-100 pb-4 mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-stone-900 text-amber-400 flex items-center justify-center font-bold">
                        <i data-lucide="shield-check" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-black text-stone-900">Pont Pont Shop Admin Center</h3>
                        <p class="text-xs text-stone-500">အော်ဒါများ၊ ပစ္စည်းများနှင့် ဆိုင်ဆက်တင်များ စီမံခန့်ခွဲမှု</p>
                    </div>
                </div>
                <button onclick="closeAdminModal()" class="text-stone-400 hover:text-stone-700">
                    <i data-lucide="x" class="w-6 h-6"></i>
                </button>
            </div>

            <!-- Admin Nav Tabs -->
            <div class="flex gap-2 border-b border-stone-200 pb-2 mb-4 overflow-x-auto hide-scrollbar text-xs font-bold">
                <button onclick="switchAdminTab('overview')" id="adminTaboverview" class="admin-tab-btn px-4 py-2 rounded-xl bg-amber-600 text-white">ခြုံငုံသုံးသပ်ချက် (Overview)</button>
                <button onclick="switchAdminTab('orders')" id="adminTaborders" class="admin-tab-btn px-4 py-2 rounded-xl bg-stone-100 text-stone-700 hover:bg-stone-200">အော်ဒါများ (Orders)</button>
                <button onclick="switchAdminTab('products')" id="adminTabproducts" class="admin-tab-btn px-4 py-2 rounded-xl bg-stone-100 text-stone-700 hover:bg-stone-200">ပစ္စည်းများ (Products)</button>
                <button onclick="switchAdminTab('categories')" id="adminTabcategories" class="admin-tab-btn px-4 py-2 rounded-xl bg-stone-100 text-stone-700 hover:bg-stone-200">🏷️ ကဏ္ဍများ (Categories)</button>
                <button onclick="switchAdminTab('announcements')" id="adminTabannouncements" class="admin-tab-btn px-4 py-2 rounded-xl bg-stone-100 text-stone-700 hover:bg-stone-200">ကြေညာချက်များ (News)</button>
                <button onclick="switchAdminTab('users')" id="adminTabusers" class="admin-tab-btn px-4 py-2 rounded-xl bg-stone-100 text-stone-700 hover:bg-stone-200">အသုံးပြုသူများ (Users)</button>
                <button onclick="switchAdminTab('theme')" id="adminTabtheme" class="admin-tab-btn px-4 py-2 rounded-xl bg-stone-100 text-stone-700 hover:bg-stone-200">ဒီဇိုင်း Theme</button>
                <button onclick="switchAdminTab('chatbot')" id="adminTabchatbot" class="admin-tab-btn px-4 py-2 rounded-xl bg-stone-100 text-stone-700 hover:bg-stone-200">🤖 AI Chatbot ဆက်တင်</button>
            </div>

            <!-- Content Area -->
            <div class="flex-1 overflow-y-auto space-y-4" id="adminContent">
                <!-- Overview Pane -->
                <div id="adminPaneoverview" class="admin-pane space-y-4">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-950">
                            <span class="text-xs font-bold text-amber-700">စုစုပေါင်း အရောင်းရငွေ</span>
                            <h4 id="statRevenue" class="text-xl font-black mt-1">0 Ks</h4>
                        </div>
                        <div class="p-4 rounded-2xl bg-blue-50 border border-blue-200 text-blue-950">
                            <span class="text-xs font-bold text-blue-700">စုစုပေါင်း အော်ဒါ</span>
                            <h4 id="statOrders" class="text-xl font-black mt-1">0</h4>
                        </div>
                        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-950">
                            <span class="text-xs font-bold text-emerald-700">တင်ထားသော ပစ္စည်း</span>
                            <h4 id="statProducts" class="text-xl font-black mt-1">0</h4>
                        </div>
                        <div class="p-4 rounded-2xl bg-purple-50 border border-purple-200 text-purple-950">
                            <span class="text-xs font-bold text-purple-700">အကောင့်ဖွင့်ထားသူ</span>
                            <h4 id="statUsers" class="text-xl font-black mt-1">0</h4>
                        </div>
                    </div>
                </div>

                <!-- Orders Pane -->
                <div id="adminPaneorders" class="admin-pane space-y-3 hidden">
                    <div class="flex justify-between items-center">
                        <h4 class="font-extrabold text-stone-900 text-sm">အော်ဒါများ စာရင်း</h4>
                    </div>
                    <div id="adminOrdersTable" class="space-y-3">
                        <!-- Populated dynamically -->
                    </div>
                </div>

                <!-- Products Pane -->
                <div id="adminPaneproducts" class="admin-pane space-y-4 hidden">
                    <div class="flex justify-between items-center">
                        <h4 class="font-extrabold text-stone-900 text-sm">ကုန်ပစ္စည်းများ စီမံရန်</h4>
                        <button onclick="openAddProductForm()" class="bg-amber-600 hover:bg-amber-700 text-white font-bold py-2 px-3 rounded-xl text-xs transition flex items-center gap-1.5 shadow-sm">
                            <i data-lucide="plus" class="w-4 h-4"></i> ပစ္စည်းအသစ် ထည့်မည်
                        </button>
                    </div>

                    <!-- Add/Edit Product Inline Form -->
                    <div id="productFormContainer" class="hidden p-4 rounded-2xl bg-stone-50 border border-stone-200 space-y-3 text-xs">
                        <h5 class="font-bold text-stone-900" id="productFormTitle">ပစ္စည်းအသစ် ထည့်သွင်းခြင်း</h5>
                        <form onsubmit="handleSaveProduct(event)" class="space-y-3">
                            <input type="hidden" id="pFormId">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div id="inlineProductCodeBlock">
                                    <label class="block font-bold mb-1">Product ID Code</label>
                                    <input type="text" id="pFormProductCode" placeholder="ဥပမာ - PP-001" class="w-full px-3 py-1.5 rounded-xl border border-stone-300 font-mono">
                                </div>
                                <div>
                                    <label class="block font-bold mb-1">အင်္ဂလိပ် အမည် (Name En)</label>
                                    <input type="text" id="pFormNameEn" required class="w-full px-3 py-1.5 rounded-xl border border-stone-300">
                                </div>
                                <div>
                                    <label class="block font-bold mb-1">မြန်မာ အမည် (Name Mm)</label>
                                    <input type="text" id="pFormNameMm" required class="w-full px-3 py-1.5 rounded-xl border border-stone-300">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-bold mb-1">အမျိုးအစား (Category)</label>
                                    <select id="pFormCategory" class="w-full px-3 py-1.5 rounded-xl border border-stone-300 bg-white">
                                        <option value="Tote">Tote & Handbags</option>
                                        <option value="Crossbody">Sling & Crossbody</option>
                                        <option value="Shoulder">Shoulder Bags</option>
                                        <option value="Clutch">Wallets & Purses</option>
                                        <option value="Backpack">Backpacks</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold mb-1">ဈေးနှုန်း (Price MMK)</label>
                                    <input type="number" id="pFormPrice" required class="w-full px-3 py-1.5 rounded-xl border border-stone-300">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-bold mb-1">ပစ္စည်းအခြေအနေ</label>
                                    <label class="flex items-center gap-2 w-full px-3 py-1.5 rounded-xl border border-stone-300 bg-white cursor-pointer select-none">
                                        <input type="checkbox" id="pFormOutOfStock" class="w-4 h-4 accent-red-600 rounded">
                                        <span class="font-bold text-stone-700 text-xs">Out of Stock</span>
                                    </label>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <label class="inline-flex items-center gap-2 text-xs font-bold text-amber-900 bg-amber-50 px-3 py-1.5 rounded-xl border border-amber-200 cursor-pointer">
                                    <input type="checkbox" id="pFormIsPromotion" onchange="toggleInlinePromoDatePicker()" class="w-4 h-4 accent-amber-600 rounded">
                                    <span>🔥 Promotion Item စာမျက်နှာတွင် ပြသမည်</span>
                                </label>
                                <div id="pFormPromotionPriceBox" class="hidden flex items-center gap-1.5 bg-amber-50 border border-amber-300 px-2.5 py-1 rounded-xl text-xs">
                                    <label for="pFormPromoPrice" class="font-bold text-amber-900">Promotion ဈေး:</label>
                                    <input type="number" id="pFormPromoPrice" min="1" placeholder="ဥပမာ - 35000" class="w-28 px-2 py-0.5 rounded-lg border border-amber-300 bg-white text-xs font-bold">
                                </div>
                                <div id="pFormPromotionDateBox" class="hidden flex items-center gap-1.5 bg-rose-50 border border-rose-200 px-2.5 py-1 rounded-xl text-xs">
                                    <label for="pFormPromotionEndDate" class="font-bold text-rose-900">ကုန်ဆုံးရက်:</label>
                                    <input type="date" id="pFormPromotionEndDate" class="px-2 py-0.5 rounded-lg border border-rose-300 bg-white text-xs">
                                </div>
                            </div>
                            <div class="p-3 rounded-2xl bg-white border border-stone-200 space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="font-bold text-stone-800 text-xs">🎨 အရောင်များ ရွေးရန် (၃ ရောင်ထည့်လျှင် ID Code ၃ ခုနှင့် ပုံ ၃ ပုံ ထည့်ရမည်)</label>
                                    <span id="inlineColorImageStatus" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-stone-200 text-stone-700"></span>
                                </div>
                                <div id="inlineColorPresets" class="flex flex-wrap gap-1.5"></div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <input type="color" id="inlineCustomColorHex" value="#9C5B34" class="w-7 h-7 p-0.5 rounded-lg border border-stone-300 bg-white cursor-pointer">
                                    <input type="text" id="inlineCustomColorName" placeholder="အခြား အရောင်အမည်" class="flex-1 min-w-[140px] px-2.5 py-1 rounded-xl border border-stone-300 text-xs">
                                    <button type="button" onclick="addInlineCustomColorVariant()" class="px-2.5 py-1 rounded-xl bg-stone-900 text-white font-bold text-xs">+ ထည့်မည်</button>
                                </div>
                                <div id="inlineColorVariantsList" class="space-y-1.5"></div>
                            </div>
                            <div id="inlineMainImageBlock">
                                <label class="block font-bold mb-1">ဓာတ်ပုံ URL (Image URL)</label>
                                <input type="url" id="pFormImage" required class="w-full px-3 py-1.5 rounded-xl border border-stone-300">
                            </div>
                            <div>
                                <label class="block font-bold mb-1">မြန်မာ ဖော်ပြချက် (Description Mm)</label>
                                <textarea id="pFormDescMm" rows="2" class="w-full px-3 py-1.5 rounded-xl border border-stone-300"></textarea>
                            </div>
                            <div class="flex gap-2">
                                <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white font-bold py-2 px-4 rounded-xl transition">သိမ်းဆည်းမည်</button>
                                <button type="button" onclick="document.getElementById('productFormContainer').classList.add('hidden')" class="bg-stone-200 text-stone-700 font-bold py-2 px-4 rounded-xl transition">မလုပ်တော့ပါ</button>
                            </div>
                        </form>
                    </div>

                    <div id="adminProductsTable" class="space-y-3">
                        <!-- Populated dynamically -->
                    </div>
                </div>

                <!-- Categories Pane -->
                <div id="adminPanecategories" class="admin-pane space-y-4 hidden">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
                        <!-- Add Category Form -->
                        <div class="md:col-span-5 bg-stone-50 p-5 rounded-2xl border border-stone-200 space-y-3 h-fit">
                            <h4 class="font-bold text-stone-900 text-sm flex items-center gap-2">
                                <i data-lucide="tag" class="w-4 h-4 text-amber-700"></i>
                                Category အသစ်ထည့်ရန်
                            </h4>
                            <form onsubmit="handleAddCategory(event)" class="space-y-3 text-xs">
                                <div>
                                    <label class="block font-bold mb-1">Category အမည် (English Label) *</label>
                                    <input type="text" id="catLabelEn" required placeholder="e.g. Travel & Luggage, Luxury Clutches" class="w-full px-3 py-2 rounded-xl border border-stone-300 bg-white">
                                </div>
                                <div>
                                    <label class="block font-bold mb-1">မြန်မာ အမည် (Myanmar Label) *</label>
                                    <input type="text" id="catLabelMm" required placeholder="ဥပမာ - ခရီးဆောင်အိတ်များ" class="w-full px-3 py-2 rounded-xl border border-stone-300 bg-white">
                                </div>
                                <button type="submit" class="w-full bg-stone-900 hover:bg-black text-white font-bold py-2.5 px-4 rounded-xl transition flex items-center justify-center gap-1.5 shadow-xs">
                                    <i data-lucide="plus" class="w-4 h-4"></i>
                                    <span>Category ထည့်သွင်းမည်</span>
                                </button>
                            </form>
                        </div>

                        <!-- Active Categories List -->
                        <div class="md:col-span-7 bg-white p-5 rounded-2xl border border-stone-200 space-y-3">
                            <div class="flex items-center justify-between border-b border-stone-200 pb-2">
                                <h4 class="font-bold text-stone-900 text-sm">လက်ရှိ Category စာရင်းများ</h4>
                                <span class="text-[11px] text-stone-500">ဆိုင်မျက်နှာစာတွင် အသုံးပြုနေသော ကဏ္ဍများ</span>
                            </div>
                            <div id="adminCategoriesList" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <!-- Populated dynamically -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Announcements Pane -->
                <div id="adminPaneannouncements" class="admin-pane space-y-4 hidden">
                    <div class="flex justify-between items-center">
                        <h4 class="font-extrabold text-stone-900 text-sm">ဆိုင်သတင်းနှင့် ပရိုမိုးရှင်းများ</h4>
                    </div>
                    <!-- Add announcement form -->
                    <form onsubmit="handleAddAnnouncement(event)" class="p-4 rounded-2xl bg-stone-50 border border-stone-200 space-y-3 text-xs">
                        <h5 class="font-bold text-stone-900">ကြေညာချက်အသစ် တင်မည်</h5>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold mb-1">ခေါင်းစဉ် (Title)</label>
                                <input type="text" id="annTitle" required placeholder="Promotion အကြောင်းအရာ..." class="w-full px-3 py-1.5 rounded-xl border border-stone-300">
                            </div>
                            <div>
                                <label class="block font-bold mb-1">Tag</label>
                                <select id="annTag" class="w-full px-3 py-1.5 rounded-xl border border-stone-300 bg-white">
                                    <option value="Promotion">Promotion</option>
                                    <option value="New Arrival">New Arrival</option>
                                    <option value="Wholesale">Wholesale</option>
                                    <option value="Notice">Notice</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">အသေးစိတ် အကြောင်းအရာ</label>
                            <textarea id="annContent" required rows="2" class="w-full px-3 py-1.5 rounded-xl border border-stone-300"></textarea>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">ကြေညာချက် ဓာတ်ပုံ (Slide Show ပုံ)</label>
                            <div class="flex items-center gap-2">
                                <label class="cursor-pointer px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 rounded-xl font-bold transition flex items-center gap-1.5 text-xs">
                                    <i data-lucide="image-plus" class="w-3.5 h-3.5"></i>
                                    <span>ပုံရွေးချယ်တင်မည်</span>
                                    <input type="file" id="annImageFileModal" accept="image/*" class="hidden" onchange="handleModalAnnImageSelect(event)">
                                </label>
                                <input type="text" id="annImage" placeholder="သို့မဟုတ် ပုံ URL လင့်ခ် ထည့်ပါ..." class="flex-1 px-3 py-1.5 rounded-xl border border-stone-300 text-xs">
                            </div>
                            <div id="annModalPreviewWrapper" class="hidden mt-2 w-28 h-20 rounded-xl border border-stone-200 overflow-hidden relative shadow-xs">
                                <img id="annModalPreview" src="" alt="Preview" class="w-full h-full object-cover">
                                <button type="button" onclick="clearModalAnnImagePreview()" class="absolute top-1 right-1 w-5 h-5 bg-red-600 text-white rounded-full flex items-center justify-center text-[10px]">✕</button>
                            </div>
                        </div>
                        <button type="submit" id="btnSubmitModalAnn" class="bg-amber-600 hover:bg-amber-700 text-white font-bold py-2 px-4 rounded-xl transition">ကြေညာချက် တင်မည်</button>
                    </form>
                    <div id="adminAnnouncementsList" class="space-y-3"></div>
                </div>

                <!-- Users Pane -->
                <div id="adminPaneusers" class="admin-pane space-y-3 hidden">
                    <h4 class="font-extrabold text-stone-900 text-sm">အသုံးပြုသူ စာရင်းနှင့် Role သတ်မှတ်ခြင်း</h4>
                    <div id="adminUsersList" class="space-y-2"></div>
                </div>

                <!-- Theme Pane -->
                <div id="adminPanetheme" class="admin-pane space-y-4 hidden">
                    <h4 class="font-extrabold text-stone-900 text-sm">ဆိုင်ပုံစံ ဒီဇိုင်း (Store Theme) ရွေးချယ်ပါ</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        <div id="inline-theme-luxury-gold" onclick="setShopTheme('luxury-gold')" class="inline-theme-card p-4 rounded-2xl border-2 cursor-pointer transition hover:scale-102 border-amber-500 bg-amber-50/50">
                            <div class="h-16 rounded-xl bg-gradient-to-r from-stone-900 to-amber-900 mb-3 flex items-center justify-center text-amber-300 font-bold text-xs">
                                Luxury Gold
                            </div>
                            <h5 class="font-bold text-sm text-stone-900">1. Classic Luxury Gold</h5>
                            <p class="text-xs text-stone-500 mt-1">ရွှေအိုရောင် ဇိမ်ခံဒီဇိုင်း (မူလ ပုံစံ)</p>
                        </div>
                        <div id="inline-theme-rose-paris" onclick="setShopTheme('rose-paris')" class="inline-theme-card p-4 rounded-2xl border-2 cursor-pointer transition hover:scale-102 border-stone-200 hover:border-pink-500">
                            <div class="h-16 rounded-xl bg-gradient-to-r from-rose-900 to-pink-700 mb-3 flex items-center justify-center text-pink-200 font-bold text-xs">
                                Parisian Rose
                            </div>
                            <h5 class="font-bold text-sm text-stone-900">2. Parisian Rose</h5>
                            <p class="text-xs text-stone-500 mt-1">နူးညံ့လှပသော ပန်းနုရောင် ဖက်ရှင်စတိုင်</p>
                        </div>
                        <div id="inline-theme-minimal-noir" onclick="setShopTheme('minimal-noir')" class="inline-theme-card p-4 rounded-2xl border-2 cursor-pointer transition hover:scale-102 border-stone-200 hover:border-emerald-500">
                            <div class="h-16 rounded-xl bg-gradient-to-r from-stone-950 to-emerald-900 mb-3 flex items-center justify-center text-emerald-300 font-bold text-xs">
                                Editorial Noir
                            </div>
                            <h5 class="font-bold text-sm text-stone-900">3. Modern Noir & Emerald</h5>
                            <p class="text-xs text-stone-500 mt-1">ခေတ်မီ အနက်နှင့် မြစိမ်းရောင် မဂ္ဂဇင်းစတိုင်</p>
                        </div>
                        <div id="inline-theme-christmas-snow" onclick="setShopTheme('christmas-snow')" class="inline-theme-card p-4 rounded-2xl border-2 cursor-pointer transition hover:scale-102 border-stone-200 hover:border-sky-500">
                            <div class="h-16 rounded-xl bg-cover bg-center mb-3 flex items-center justify-center text-white font-bold text-xs" style="background-image: linear-gradient(135deg, rgba(15, 23, 42, 0.45), rgba(127, 29, 29, 0.35)), url('assets/images/christmas_village_bg.webp');">
                                <span class="drop-shadow">❄️ Christmas Village</span>
                            </div>
                            <h5 class="font-bold text-sm text-stone-900">4. Christmas Winter Magic</h5>
                            <p class="text-xs text-stone-500 mt-1">နှင်းကျေးရွာနောက်ခံနှင့် ဆောင်းတွင်း ခရစ္စမတ်စတိုင်</p>
                        </div>
                        <div id="inline-theme-charles-keith" onclick="setShopTheme('charles-keith')" class="inline-theme-card p-4 rounded-2xl border-2 cursor-pointer transition hover:scale-102 border-stone-200 hover:border-neutral-900">
                            <div class="h-16 rounded-sm bg-gradient-to-r from-neutral-950 via-neutral-800 to-stone-700 mb-3 flex flex-col items-center justify-center text-white border border-neutral-300">
                                <span class="font-bold text-[10px] tracking-[0.2em] uppercase">CHARLES &amp; KEITH</span>
                                <span class="text-[8px] tracking-[0.15em] text-neutral-300 uppercase mt-0.5">MONOCHROME EDIT</span>
                            </div>
                            <h5 class="font-bold text-sm text-stone-900">5. Charles &amp; Keith Editorial</h5>
                            <p class="text-xs text-stone-500 mt-1">ခေတ်မီ Luxury Monochrome ဖက်ရှင် မဂ္ဂဇင်းစတိုင်</p>
                        </div>
                    </div>
                </div>

                <!-- Chatbot Configuration Pane -->
                <div id="adminPanechatbot" class="admin-pane space-y-5 hidden">
                    <div class="p-4 bg-amber-50/70 border border-amber-200 rounded-2xl flex items-center justify-between">
                        <div>
                            <h4 class="font-extrabold text-stone-900 text-sm flex items-center gap-2">
                                🤖 AI Chatbot Configuration (ဆက်တင်များ)
                            </h4>
                            <p class="text-xs text-stone-600 mt-0.5">
                                AI Provider (Gemini / OpenAI / Groq)၊ API Key နှင့် မေးခွန်းများဖြေကြားမည့် System Prompt များကို ပြင်ဆင်နိုင်ပါသည်။
                            </p>
                        </div>
                        <label class="flex items-center gap-2 text-xs font-bold text-stone-800 cursor-pointer">
                            <input type="checkbox" id="adminBotEnabled" checked class="w-4 h-4 text-amber-600 rounded">
                            <span>Chatbot ဖွင့်ထားမည်</span>
                        </label>
                    </div>

                    <form id="adminChatbotForm" onsubmit="saveChatbotConfig(event)" class="space-y-4 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-bold text-stone-700 mb-1.5 uppercase">AI Provider (ဝန်ဆောင်မှု ရွေးချယ်ရန်)</label>
                                <select id="adminBotProvider" onchange="handleBotProviderChange()" class="w-full px-3 py-2 rounded-xl border border-stone-300 bg-white font-bold">
                                    <option value="mock">Built-in Rule Engine (API Key မလိုပါ - မူလစနစ်)</option>
                                    <option value="gemini">Google Gemini API (အကြံပြုချက် - မြန်မာစာကျွမ်းကျင်)</option>
                                    <option value="openai">OpenAI (GPT-4o-mini / GPT-4o)</option>
                                    <option value="groq">Groq (Llama 3.3 / Ultra-fast)</option>
                                    <option value="custom">Custom OpenAI-Compatible API (OpenWebUI, Ollama, LM Studio)</option>
                                </select>
                            </div>
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="block font-bold text-stone-700 uppercase">Model Name (မော်ဒယ်အမည်)</label>
                                    <span id="modelStatusBadge" class="text-[10px] text-amber-700 font-bold hidden"></span>
                                </div>
                                <div id="modelInputContainer">
                                    <input type="text" id="adminBotModel" value="gemini-1.5-flash" placeholder="e.g. gemini-1.5-flash, gpt-4o-mini" class="w-full px-3 py-2 rounded-xl border border-stone-300 font-mono">
                                    <select id="adminBotModelSelect" onchange="document.getElementById('adminBotModel').value = this.value;" class="w-full px-3 py-2 rounded-xl border border-emerald-400 bg-emerald-50/60 font-mono font-bold hidden">
                                        <!-- Populated from Fetch Models -->
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Custom API URL (shown for custom provider) -->
                        <div id="adminApiUrlContainer" class="p-3.5 bg-blue-50/50 rounded-2xl border border-blue-200 space-y-1.5 hidden">
                            <label class="block font-bold text-blue-900 uppercase">Custom API URL (Endpoint)</label>
                            <input type="text" id="adminBotApiUrl" placeholder="e.g. http://localhost:11434/v1 or https://my-open-webui.com/api" class="w-full px-3 py-2 rounded-xl border border-blue-300 bg-white font-mono text-xs">
                            <p class="text-[11px] text-blue-700">OpenAI-compatible chat completions endpoint (စနစ်မှ /chat/completions ကို လိုအပ်ပါက အလိုအလျောက် ပေါင်းထည့်ပေးပါမည်)။</p>
                        </div>

                        <!-- API Key & Fetch Models -->
                        <div id="adminApiKeyContainer" class="p-3.5 bg-stone-50 rounded-2xl border border-stone-200 space-y-2 hidden">
                            <label class="block font-bold text-stone-800 uppercase">AI API Key</label>
                            <div class="flex gap-2">
                                <input type="password" id="adminBotApiKey" placeholder="AIzaSy... သို့မဟုတ် sk-..." class="flex-1 px-3 py-2 rounded-xl border border-stone-300 bg-white font-mono text-xs">
                                <button type="button" id="btnFetchModels" onclick="fetchAvailableModels()" class="px-3.5 py-2 bg-amber-700 hover:bg-amber-800 text-white rounded-xl text-xs font-bold transition flex items-center gap-1.5 shrink-0 shadow-xs">
                                    <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                                    <span id="btnFetchModelsText">Fetch Models</span>
                                </button>
                            </div>
                            <p class="text-[11px] text-stone-500">🔒 API Key သည် Bluehost MySQL Database ထဲတွင် လုံခြုံစွာ သိမ်းဆည်းထားပြီး ဧည့်သည်များထံ ပေါက်ကြားခြင်း မရှိပါ။</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-bold text-stone-700 mb-1.5 uppercase">Chatbot အမည်</label>
                                <input type="text" id="adminBotName" value="Pont Pont AI Assistant" class="w-full px-3 py-2 rounded-xl border border-stone-300">
                            </div>
                            <div>
                                <label class="block font-bold text-stone-700 mb-1.5 uppercase">စတင်နှုတ်ဆက်စာ (Welcome Message)</label>
                                <input type="text" id="adminBotWelcome" value="မင်္ဂလာပါရှင် 👋 ပုံ့ပုံ့ အိတ်ဆိုင် (မန္တလေး) မှ ကြိုဆိုပါတယ်။" class="w-full px-3 py-2 rounded-xl border border-stone-300">
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1.5">
                                <label class="block font-bold text-stone-700 uppercase">AI System Prompt (ဆိုင်အချက်အလက်များနှင့် လမ်းညွှန်ချက်များ)</label>
                                <button type="button" onclick="resetDefaultPrompt()" class="text-[11px] text-amber-700 underline font-bold">Default Prompt ပြန်ထားမည်</button>
                            </div>
                            <textarea id="adminBotSystemPrompt" rows="8" class="w-full p-3 rounded-2xl border border-stone-300 font-mono leading-relaxed bg-stone-50 text-[11px]"></textarea>
                            <p class="text-[11px] text-stone-500 mt-1">ပင်မဆိုင် (၆၅ လမ်း၊ ၁၀၇×၁၀၈ လမ်းကြား၊ မန္တလေးမြို့) နှင့် ဆက်သွယ်ရမည့် ဖုန်းနံပါတ် 09-963000502 များကို ဤ System Prompt တွင် ထည့်သွင်းထားပါသည်။</p>
                        </div>

                        <div class="pt-2 flex justify-end">
                            <button type="submit" class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-xl shadow-md transition">
                                💾 Chatbot ဆက်တင်များ သိမ်းဆည်းမည်
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- JAVASCRIPT APP LOGIC -->
    <!-- =================================================================== -->
    <script>const IS_PROMO_PAGE = <?php echo $isPromoPage ? 'true' : 'false'; ?>;</script>
    <script src="assets/js/storefront.js?v=<?php echo filemtime(__DIR__ . '/assets/js/storefront.js'); ?>"></script>

    <!-- Floating Social Media Contact Box Trigger -->
    <button id="socialContactToggleBtn" type="button" onclick="toggleSocialContactPopup()" aria-expanded="false" class="hidden fixed bottom-3 left-3 sm:bottom-6 sm:left-5 z-40 group flex items-center gap-1.5 sm:gap-2 bg-gradient-to-r from-purple-700 via-fuchsia-600 to-amber-600 text-white px-3 py-2 sm:px-4 sm:py-3 rounded-full shadow-2xl hover:scale-105 active:scale-95 transition-all duration-150 border border-purple-300/40 select-none" title="Viber နှင့် Social Media များမှ ဆက်သွယ်ရန်">
        <span class="relative flex h-2 w-2 sm:h-2.5 sm:w-2.5">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-300 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-2 w-2 sm:h-2.5 sm:w-2.5 bg-amber-300"></span>
        </span>
        <i data-lucide="share-2" class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-white"></i>
        <span class="text-[11px] sm:text-xs font-bold tracking-wide">ဆက်သွယ်ရန်</span>
    </button>

    <!-- Social Media Contact Box Pop-up -->
    <div id="socialContactPopup" class="hidden fixed bottom-16 left-3 right-3 sm:right-auto sm:bottom-20 sm:left-5 z-40 w-auto sm:w-80 max-h-[75vh] bg-white rounded-3xl shadow-2xl border border-stone-200 flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
        <div class="bg-gradient-to-r from-stone-900 via-stone-800 to-purple-950 text-white px-4 py-3.5 flex items-start justify-between gap-2 shadow-md">
            <div class="min-w-0">
                <h3 id="socialContactBoxTitle" class="font-bold text-sm tracking-tight truncate">ဆက်သွယ်ရန် • Contact Box</h3>
                <p id="socialContactBoxSubtitle" class="text-[11px] text-purple-200/90 mt-0.5 leading-snug">Viber နှင့် Social Media များမှ တိုက်ရိုက် ဆက်သွယ်နိုင်ပါသည်</p>
            </div>
            <button type="button" onclick="toggleSocialContactPopup(false)" class="p-1.5 rounded-full hover:bg-white/10 text-stone-300 hover:text-white transition shrink-0">✕</button>
        </div>
        <div class="p-3.5 overflow-y-auto space-y-3.5 bg-stone-50/60">
            <div id="socialContactViberSection" class="space-y-2 hidden">
                <p class="text-[11px] font-extrabold text-purple-800 uppercase tracking-wider px-1">Viber ဖြင့် ဆက်သွယ်ရန်</p>
                <div id="socialContactViberList" class="space-y-2"></div>
            </div>
            <div id="socialContactLinksSection" class="space-y-2 hidden">
                <p class="text-[11px] font-extrabold text-stone-600 uppercase tracking-wider px-1">Social Media & Links</p>
                <div id="socialContactLinksList" class="space-y-2"></div>
            </div>
            <div id="socialContactPhoneFooter" class="pt-1 hidden"></div>
        </div>
    </div>

    <!-- Floating Live Chat Toggle Button (Draggable) -->
    <button id="chatbotToggleBtn" data-i18n-title="chat.toggleTitle" class="fixed bottom-3 right-3 sm:bottom-6 sm:right-5 z-50 group flex items-center gap-1.5 sm:gap-2.5 bg-gradient-to-r from-amber-600 via-rose-600 to-amber-700 text-white px-3 py-2 sm:px-4 sm:py-3 rounded-full shadow-2xl hover:scale-105 active:scale-95 transition-all duration-150 border border-amber-300/40 cursor-grab active:cursor-grabbing select-none" title="Live Chat ဖွင့်ရန် နှိပ်ပါ (မောက်စ်ဖြင့် ဖိဆွဲ၍ နေရာရွှေ့နိုင်ပါသည်)">
        <span class="relative flex h-2.5 w-2.5 sm:h-3 sm:w-3">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-2.5 w-2.5 sm:h-3 sm:w-3 bg-emerald-400"></span>
        </span>
        <i data-lucide="message-circle" class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-white"></i>
        <span class="text-[11px] sm:text-xs font-bold tracking-wide">Live Chat</span>
    </button>

    <!-- Chatbot Window (Draggable Header) -->
    <div id="chatbotWindow" class="hidden fixed bottom-3 left-3 right-3 sm:left-auto sm:bottom-6 sm:right-6 z-50 w-auto sm:w-96 max-h-[85vh] h-[75vh] sm:h-[520px] bg-white rounded-3xl shadow-2xl border border-stone-200 flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
        <!-- Header (Draggable Handle) -->
        <div id="chatHeaderDragHandle" class="bg-gradient-to-r from-stone-900 via-stone-800 to-amber-950 text-white px-4 py-3.5 flex items-center justify-between shadow-md cursor-grab active:cursor-grabbing select-none" title="မောက်စ်ဖြင့် ဖိဆွဲ၍ နေရာရွှေ့နိုင်ပါသည် (Drag to move)">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-amber-500/20 border border-amber-400/40 flex items-center justify-center text-amber-400">
                    <i data-lucide="message-circle" class="w-4 h-4"></i>
                </div>
                <div>
                    <h3 id="chatbotTitle" class="font-bold text-sm tracking-tight flex items-center gap-1.5">
                        Live Chat • ပုံ့ပုံ့ အိတ်ဆိုင်
                    </h3>
                    <p class="text-[10px] text-emerald-400 font-medium flex items-center gap-1">
                        <span class="inline-block w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span> <span data-i18n="chat.onlineStatus">အွန်လိုင်းရှိပါသည် • မေးမြန်းနိုင်ပါသည်</span>
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <span class="text-[10px] text-stone-400 mr-1 hidden sm:inline" title="မောက်စ်ဖြင့် ဖိဆွဲ၍ နေရာရွှေ့နိုင်ပါသည်">⠿ Drag</span>
                <button onclick="clearChatHistory()" data-i18n-title="chat.clearTitle" title="စကားဝိုင်းအသစ်စမည်" class="p-1.5 rounded-full hover:bg-white/10 text-stone-300 hover:text-white transition text-xs">
                    🗑️
                </button>
                <button onclick="toggleChatbot()" class="p-1.5 rounded-full hover:bg-white/10 text-stone-300 hover:text-white transition">
                    ✕
                </button>
            </div>
        </div>

        <!-- Messages Area -->
        <div id="chatMessages" class="flex-1 overflow-y-auto p-4 space-y-3 bg-stone-50/70 text-xs">
            <div class="flex gap-2 justify-start">
                <div class="w-7 h-7 rounded-xl bg-gradient-to-tr from-amber-600 to-amber-500 text-white flex items-center justify-center shrink-0 mt-0.5 text-[10px] font-extrabold shadow-xs">PP</div>
                <div class="max-w-[80%] bg-white border border-stone-200 text-stone-800 rounded-2xl rounded-bl-none px-3.5 py-2.5 shadow-sm text-xs">
                    <p id="chatbotWelcomeMsg" data-i18n="chat.welcomeDefault">မင်္ဂလာပါရှင် 👋 ပုံ့ပုံ့ အိတ်ဆိုင် Live Chat မှ ကြိုဆိုပါတယ်။ အိတ်ဒီဇိုင်းများ၊ ဈေးနှုန်း၊ ပို့ဆောင်ခ၊ ဆိုင်လိပ်စာနှင့် ဖုန်းနံပါတ်များ စိတ်ကြိုက်မေးမြန်းနိုင်ပါတယ်ရှင်။</p>
                </div>
            </div>
        </div>

        <!-- Quick Prompts -->
        <div class="px-3 py-2 bg-stone-100 border-t border-stone-200 overflow-x-auto flex gap-1.5 no-scrollbar">
            <button onclick="sendChatPrompt(t('chat.quickAddrPrompt'))" data-i18n="chat.quickAddrLabel" class="whitespace-nowrap px-2.5 py-1 rounded-full bg-white text-stone-700 hover:bg-amber-50 hover:text-amber-800 text-[11px] font-medium border border-stone-200 transition">📍 ပင်မဆိုင်လိပ်စာ</button>
            <button onclick="sendChatPrompt(t('chat.quickBagsPrompt'))" data-i18n="chat.quickBagsLabel" class="whitespace-nowrap px-2.5 py-1 rounded-full bg-white text-stone-700 hover:bg-amber-50 hover:text-amber-800 text-[11px] font-medium border border-stone-200 transition">👜 အိတ်ပုံများ ကြည့်မည်</button>
            <button onclick="sendChatPrompt(t('chat.quickDeliPrompt'))" data-i18n="chat.quickDeliLabel" class="whitespace-nowrap px-2.5 py-1 rounded-full bg-white text-stone-700 hover:bg-amber-50 hover:text-amber-800 text-[11px] font-medium border border-stone-200 transition">🚚 ပို့ဆောင်ခ</button>
            <button onclick="sendChatPrompt(t('chat.quickPhonePrompt'))" data-i18n="chat.quickPhoneLabel" class="whitespace-nowrap px-2.5 py-1 rounded-full bg-white text-stone-700 hover:bg-amber-50 hover:text-amber-800 text-[11px] font-medium border border-stone-200 transition">📞 ဖုန်းနံပါတ်</button>
        </div>

        <!-- Input Box -->
        <form onsubmit="handleChatSubmit(event)" class="p-3 bg-white border-t border-stone-200 flex items-center gap-2">
            <input type="text" id="chatInput" data-i18n-placeholder="chat.inputPlaceholder" placeholder="အိတ်များ၊ ဆိုင်လိပ်စာ၊ ပို့ဆောင်ခ မေးပါ..." class="flex-1 bg-stone-100 text-stone-900 text-xs px-3.5 py-2.5 rounded-xl border border-stone-200 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white transition" />
            <button type="submit" data-i18n="chat.sendBtn" class="px-3.5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-xl shadow-md transition">
                Send
            </button>
        </form>
    </div>

    <!-- Storefront / Inline Admin Slip View & Verify Modal -->
    <div id="storefrontSlipModal" onclick="if(event.target===this)closeStorefrontSlipModal()" class="fixed inset-0 z-50 bg-stone-900/80 backdrop-blur-sm flex items-center justify-center p-4 hidden">
        <div class="bg-white max-w-lg w-full rounded-3xl p-5 shadow-2xl border border-stone-200 space-y-4">
            <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                <div class="min-w-0">
                    <h5 class="font-black text-sm text-stone-900">ငွေလွှဲပြေစာ စစ်ဆေးခြင်း (Payment Slip)</h5>
                    <p id="sfSlipOrderInfo" class="text-xs text-stone-500 truncate"></p>
                </div>
                <button type="button" onclick="closeStorefrontSlipModal()" class="p-1.5 text-stone-400 hover:text-stone-700 rounded-xl hover:bg-stone-100 cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="text-center bg-stone-900 rounded-2xl p-2 max-h-[60vh] overflow-auto">
                <img id="sfSlipImg" src="" alt="Payment Slip" class="max-w-full max-h-[54vh] mx-auto rounded-xl shadow">
            </div>
            <div class="flex items-center justify-between flex-wrap gap-2 text-xs">
                <span id="sfSlipTxRef" class="font-mono font-bold bg-amber-100 text-amber-900 px-3 py-1 rounded-lg"></span>
                <span id="sfSlipStatusBadge" class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-900 font-bold text-[11px]"></span>
            </div>
            <div id="sfSlipAdminActions" class="hidden pt-2 border-t border-stone-100 flex flex-wrap gap-2">
                <button type="button" onclick="handleStorefrontVerifySlip('verified', true)" class="flex-1 py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs cursor-pointer transition">✅ ပြေစာမှန် + Order Confirm</button>
                <button type="button" onclick="handleStorefrontVerifySlip('rejected', false)" class="py-2 px-3 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-bold text-xs cursor-pointer transition">✕ ပယ်ချမည်</button>
            </div>
        </div>
    </div>
</body>
</html>
