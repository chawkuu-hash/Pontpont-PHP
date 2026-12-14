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
<html lang="my" class="scroll-smooth">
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
    <script src="assets/js/i18n.js?v=3"></script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', 'Padauk', sans-serif;
            background-color: var(--theme-bg, #FAF7F2);
        }
        .theme-luxury-gold {
            --theme-bg: #FAF7F2;
            --theme-hero: linear-gradient(135deg, #1c1917, #451a03);
            --theme-accent: #d4a353;
        }
        .theme-rose-paris {
            --theme-bg: #FFF5F7;
            --theme-hero: linear-gradient(135deg, #881337, #be185d, #4c0519);
            --theme-accent: #f43f5e;
        }
        .theme-minimal-noir {
            --theme-bg: #F4F6F8;
            --theme-hero: linear-gradient(135deg, #09090b, #064e3b);
            --theme-accent: #10b981;
        }
        .theme-christmas-snow {
            --theme-bg: #EAF2FA;
            --theme-hero: linear-gradient(135deg, #0f172a, #7f1d1d, #451a03);
            --theme-accent: #38bdf8;
        }
        .theme-charles-keith {
            --theme-bg: #FFFFFF;
            --theme-hero: linear-gradient(135deg, #111111, #262626);
            --theme-accent: #111111;
            color: #111111;
        }
        /* Charles & Keith Editorial Theme (Monochrome Luxury + Warm Studio Neutrals) */
        body.theme-charles-keith #topAnnouncementBar {
            background-color: #0a0a0a !important;
            color: #f5f5f5 !important;
            border-bottom-color: #262626 !important;
            letter-spacing: 0.04em;
        }
        body.theme-charles-keith #topAnnouncementBar [data-i18n="top.promoBadge"] {
            background-color: #ffffff !important;
            color: #111111 !important;
            border-radius: 2px !important;
            letter-spacing: 0.12em;
        }
        body.theme-charles-keith #topAnnouncementBar #topPhoneLink svg,
        body.theme-charles-keith #topAnnouncementBar #topPhoneLink:hover {
            color: #ffffff !important;
        }
        body.theme-charles-keith header {
            background-color: rgba(255, 255, 255, 0.98) !important;
            border-bottom: 1px solid #e5e5e5 !important;
            box-shadow: none !important;
        }
        body.theme-charles-keith header input#searchInput,
        body.theme-charles-keith header input#mobileSearchInput {
            border-radius: 2px !important;
            background-color: #f5f5f5 !important;
            border: 1px solid #e5e5e5 !important;
            color: #111111 !important;
        }
        body.theme-charles-keith header input#searchInput:focus,
        body.theme-charles-keith header input#mobileSearchInput:focus {
            background-color: #ffffff !important;
            border-color: #111111 !important;
            --tw-ring-color: #111111 !important;
        }
        body.theme-charles-keith #langSwitcher {
            border-radius: 2px !important;
            background-color: #f5f5f5 !important;
            border-color: #e5e5e5 !important;
        }
        body.theme-charles-keith #langSwitcher button {
            border-radius: 2px !important;
        }
        body.theme-charles-keith #langSwitcher button[aria-pressed="true"] {
            background-color: #111111 !important;
            color: #ffffff !important;
        }
        body.theme-charles-keith header a[href="promotions.php"],
        body.theme-charles-keith header button[onclick*="toggleCartDrawer"] {
            border-radius: 2px !important;
            background: #111111 !important;
            background-image: none !important;
            color: #ffffff !important;
            box-shadow: none !important;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        body.theme-charles-keith header a[href="promotions.php"]:hover,
        body.theme-charles-keith header button[onclick*="toggleCartDrawer"]:hover {
            background: #262626 !important;
        }
        body.theme-charles-keith header #cartCountBadge {
            background-color: #ffffff !important;
            color: #111111 !important;
            border-radius: 2px !important;
        }
        body.theme-charles-keith header #userBtn,
        body.theme-charles-keith header a[href="index.php"]:not(#brandHeaderLink) {
            border-radius: 2px !important;
            border-color: #d4d4d8 !important;
            background-color: #ffffff !important;
            color: #111111 !important;
        }
        body.theme-charles-keith #heroBanner {
            border-radius: 2px !important;
            box-shadow: none !important;
            border: 1px solid #262626 !important;
        }
        body.theme-charles-keith #heroBanner h1 {
            letter-spacing: 0.04em;
            text-transform: uppercase;
            font-weight: 700;
        }
        body.theme-charles-keith #heroBanner .rounded-full {
            border-radius: 2px !important;
            background-color: rgba(255, 255, 255, 0.12) !important;
            border-color: rgba(255, 255, 255, 0.28) !important;
            color: #f5f5f4 !important;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        body.theme-charles-keith #heroBanner .rounded-lg,
        body.theme-charles-keith #heroBanner .rounded-xl {
            border-radius: 2px !important;
        }
        body.theme-charles-keith #heroBanner a[href="promotions.php"] {
            background: #ffffff !important;
            background-image: none !important;
            color: #111111 !important;
            box-shadow: none !important;
            text-transform: uppercase;
            letter-spacing: 0.07em;
        }
        body.theme-charles-keith #heroBanner a[href="promotions.php"]:hover {
            background: #e5e5e5 !important;
        }
        body.theme-charles-keith #heroBanner .rounded-lg {
            background-color: rgba(255, 255, 255, 0.08) !important;
            color: #e5e5e5 !important;
            border: 1px solid rgba(255, 255, 255, 0.16);
        }
        body.theme-charles-keith #heroBanner svg {
            color: currentColor !important;
        }
        body.theme-charles-keith #heroMenuBar {
            border-radius: 0 !important;
            background-color: transparent !important;
            border: none !important;
            border-bottom: 1px solid #e5e5e5 !important;
            box-shadow: none !important;
            padding: 0 !important;
        }
        body.theme-charles-keith #defaultHeroMenuInner,
        body.theme-charles-keith #menuCategoriesDropdown {
            display: none !important;
        }
        body.theme-charles-keith #ckHeroMenuInner {
            display: flex !important;
        }
        @media (min-width: 1024px) {
            body.theme-charles-keith #ckHeaderNav {
                display: block !important;
            }
        }
        body.theme-charles-keith #ckHeroMenuInner .ck-cat-tab {
            position: relative;
            padding: 0.7rem 0.25rem;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.11em;
            text-transform: uppercase;
            white-space: nowrap;
            border-bottom: 2px solid transparent;
            color: #52525b;
            transition: color 0.18s ease, border-color 0.18s ease;
        }
        body.theme-charles-keith #ckHeroMenuInner .ck-cat-tab:hover {
            color: #111111;
            border-bottom-color: #a1a1aa;
        }
        body.theme-charles-keith #ckHeroMenuInner .ck-cat-tab.is-active {
            color: #111111;
            font-weight: 700;
            border-bottom-color: #111111;
        }
        body.theme-charles-keith .xmas-section-bar,
        body.theme-charles-keith #bestSellersSection > div:first-child,
        body.theme-charles-keith #homePromotionsSection > div:first-child {
            background: transparent !important;
            background-image: none !important;
            border: none !important;
            border-bottom: 1px solid #e5e5e5 !important;
            border-radius: 0 !important;
            padding: 0 0 0.75rem 0 !important;
        }
        body.theme-charles-keith .xmas-section-bar h2,
        body.theme-charles-keith #bestSellersSection > div:first-child h2,
        body.theme-charles-keith #homePromotionsSection > div:first-child h2 {
            color: #111111 !important;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            font-weight: 700;
        }
        body.theme-charles-keith #bestSellersSection > div:first-child .w-8,
        body.theme-charles-keith #homePromotionsSection > div:first-child .w-8,
        body.theme-charles-keith #tiktokSection > div:first-child .w-8 {
            border-radius: 2px !important;
            background: #111111 !important;
            background-image: none !important;
            color: #ffffff !important;
        }
        body.theme-charles-keith .xmas-section-bar svg {
            color: #111111 !important;
        }
        body.theme-charles-keith #homePromotionsSection > div:first-child a[href="promotions.php"] {
            border-radius: 2px !important;
            background: #111111 !important;
            background-image: none !important;
            color: #ffffff !important;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        body.theme-charles-keith #sortBy {
            border-radius: 2px !important;
            border-color: #d4d4d8 !important;
        }
        body.theme-charles-keith #categoryTabs button {
            border-radius: 2px !important;
            letter-spacing: 0.04em;
        }
        body.theme-charles-keith #categoryTabs button.bg-amber-600 {
            background-color: #111111 !important;
            color: #ffffff !important;
            box-shadow: none !important;
        }
        body.theme-charles-keith #categoryTabs button.bg-white {
            border-color: #d4d4d8 !important;
            color: #27272a !important;
        }
        body.theme-charles-keith #categoryTabs button.bg-white:hover {
            border-color: #111111 !important;
        }
        body.theme-charles-keith #productsGrid > div,
        body.theme-charles-keith #bestSellersTrack > div > div,
        body.theme-charles-keith #homePromotionsGrid > div,
        body.theme-charles-keith #tiktokVideosGrid > div,
        body.theme-charles-keith #emptyState {
            border-radius: 2px !important;
            border: 1px solid #e5e5e5 !important;
            box-shadow: none !important;
            background-color: #ffffff !important;
            transition: border-color 0.2s ease, box-shadow 0.25s ease;
        }
        body.theme-charles-keith #productsGrid > div:hover,
        body.theme-charles-keith #bestSellersTrack > div > div:hover,
        body.theme-charles-keith #homePromotionsGrid > div:hover {
            border-color: #171717 !important;
            box-shadow: 0 12px 30px -14px rgba(0, 0, 0, 0.16) !important;
        }
        body.theme-charles-keith #productsGrid > div > div:first-child > div:first-child,
        body.theme-charles-keith #bestSellersTrack > div > div > div:first-child,
        body.theme-charles-keith #homePromotionsGrid > div > div:first-child {
            background-color: #f6f5f3 !important;
            border-radius: 0 !important;
        }
        body.theme-charles-keith #productsGrid > div h3,
        body.theme-charles-keith #bestSellersTrack > div > div h3,
        body.theme-charles-keith #homePromotionsGrid > div h3 {
            color: #111111 !important;
            font-weight: 600;
            letter-spacing: 0.01em;
        }
        body.theme-charles-keith #productsGrid > div .text-amber-900,
        body.theme-charles-keith #bestSellersTrack > div > div .text-amber-900,
        body.theme-charles-keith #homePromotionsGrid > div .text-amber-900 {
            color: #111111 !important;
            font-weight: 700;
        }
        body.theme-charles-keith #productsGrid > div .bg-amber-500,
        body.theme-charles-keith #bestSellersTrack > div > div .bg-amber-500 {
            background: #ffffff !important;
            background-image: none !important;
            color: #111111 !important;
            border: 1px solid #d4d4d8 !important;
            border-radius: 2px !important;
            box-shadow: none !important;
            letter-spacing: 0.08em;
        }
        body.theme-charles-keith #productsGrid > div .bg-purple-50 {
            background-color: #f5f5f4 !important;
            color: #3f3f46 !important;
            border: 1px solid #e4e4e7;
            border-radius: 2px !important;
        }
        body.theme-charles-keith #productsGrid > div button[onclick*="quickAddToCart"] {
            border-radius: 2px !important;
            background-color: #111111 !important;
            color: #ffffff !important;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-weight: 700;
            box-shadow: none !important;
        }
        body.theme-charles-keith #productsGrid > div button[onclick*="quickAddToCart"]:hover {
            background-color: #27272a !important;
        }
        body.theme-charles-keith #productsGrid > div button[onclick*="quickAddToCart"] svg {
            color: #ffffff !important;
        }
        body.theme-charles-keith #announcementsSliderWrapper {
            border-radius: 2px !important;
            background: linear-gradient(135deg, #111111, #262626) !important;
            border-color: #262626 !important;
            box-shadow: none !important;
        }
        body.theme-charles-keith #announcementsSliderWrapper .rounded-2xl {
            border-radius: 2px !important;
        }
        body.theme-charles-keith #announcementsSliderWrapper a[href^="tel:"] {
            border-radius: 2px !important;
            background-color: #ffffff !important;
            color: #111111 !important;
        }
        body.theme-charles-keith #shopFooter {
            background-color: #0a0a0a !important;
            border-top-color: #262626 !important;
        }
        body.theme-charles-keith #shopFooter .text-amber-400,
        body.theme-charles-keith #shopFooter .text-amber-300 {
            color: #e5e5e5 !important;
        }
        body.theme-charles-keith #chatbotToggleBtn {
            border-radius: 2px !important;
            background: #111111 !important;
            background-image: none !important;
            border-color: #3f3f46 !important;
        }
        body.theme-charles-keith #chatbotWindow,
        body.theme-charles-keith #productModal > div,
        body.theme-charles-keith #authModal > div {
            border-radius: 2px !important;
        }
        body.theme-charles-keith #chatHeaderDragHandle {
            background: #111111 !important;
            background-image: none !important;
        }
        body.theme-charles-keith #modalAddToCartBtn,
        body.theme-charles-keith #cartNextBtn,
        body.theme-charles-keith #cartDrawer button[onclick*="toggleCartDrawer(false); location.reload"],
        body.theme-charles-keith #authModal button[type="submit"],
        body.theme-charles-keith #chatbotWindow button[type="submit"] {
            border-radius: 2px !important;
            background-color: #111111 !important;
            box-shadow: none !important;
        }
        body.theme-charles-keith #modalAddToCartBtn:hover,
        body.theme-charles-keith #cartNextBtn:hover,
        body.theme-charles-keith #authModal button[type="submit"]:hover {
            background-color: #27272a !important;
        }
        body.theme-charles-keith #leftMenuToggleBtn {
            border-radius: 2px !important;
            border-color: #d4d4d8 !important;
            background-color: #ffffff !important;
            color: #111111 !important;
        }
        body.theme-charles-keith #leftMenuToggleBtn:hover {
            border-color: #111111 !important;
            background-color: #f5f5f5 !important;
        }
        body.theme-charles-keith #sideMenuPanel {
            border-radius: 0 !important;
            border-right-color: #e5e5e5 !important;
        }
        body.theme-charles-keith #sideMenuPanel button,
        body.theme-charles-keith #sideMenuPanel a {
            border-radius: 2px !important;
        }
        body.theme-charles-keith #sideMenuPanel .bg-amber-600 {
            background-color: #111111 !important;
            color: #ffffff !important;
        }
        body.theme-charles-keith #sideMenuLangSwitcher button[aria-pressed="true"] {
            background-color: #111111 !important;
            color: #ffffff !important;
        }
        .christmas-global-bg {
            background-image: url('assets/images/christmas_village_bg.webp');
            background-position: center center;
            background-repeat: no-repeat;
            background-size: cover;
            opacity: 0.62;
            filter: saturate(1.04);
        }
        .christmas-bg-veil {
            background: linear-gradient(180deg, rgba(240, 247, 255, 0.34) 0%, rgba(240, 247, 255, 0.16) 45%, rgba(240, 247, 255, 0.36) 100%);
        }
        body.theme-christmas-snow header {
            background-color: rgba(255, 255, 255, 0.68) !important;
            backdrop-filter: blur(16px) saturate(160%);
            -webkit-backdrop-filter: blur(16px) saturate(160%);
            border-bottom: 1.5px solid rgba(255, 255, 255, 0.72) !important;
            box-shadow: 0 8px 26px -6px rgba(15, 23, 42, 0.14);
        }
        body.theme-christmas-snow .xmas-section-bar,
        body.theme-christmas-snow #heroMenuBar,
        body.theme-christmas-snow #bestSellersSection > div:first-child,
        body.theme-christmas-snow #homePromotionsSection > div:first-child {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.36), rgba(224, 242, 254, 0.22)) !important;
            background-image: linear-gradient(135deg, rgba(255, 255, 255, 0.36), rgba(224, 242, 254, 0.22)) !important;
            backdrop-filter: blur(14px) saturate(160%);
            -webkit-backdrop-filter: blur(14px) saturate(160%);
            padding: 0.65rem 1rem;
            border-radius: 1.15rem;
            border: 1px solid rgba(255, 255, 255, 0.58) !important;
            box-shadow: 0 8px 28px rgba(15, 23, 42, 0.10), inset 0 1px 0 rgba(255, 255, 255, 0.68);
        }
        body.theme-christmas-snow .xmas-section-bar h2,
        body.theme-christmas-snow #bestSellersSection > div:first-child h2,
        body.theme-christmas-snow #homePromotionsSection > div:first-child h2 {
            color: #0f172a;
            text-shadow: 0 1px 2px rgba(255, 255, 255, 0.7);
        }
        body.theme-christmas-snow .xmas-section-bar p,
        body.theme-christmas-snow .xmas-section-bar label,
        body.theme-christmas-snow #bestSellersSection > div:first-child p,
        body.theme-christmas-snow #homePromotionsSection > div:first-child p {
            color: #1e293b;
        }
        body.theme-christmas-snow .xmas-section-bar select,
        body.theme-christmas-snow .xmas-section-bar button,
        body.theme-christmas-snow #heroMenuBar .hero-menu-item:not(.hero-menu-active),
        body.theme-christmas-snow #heroMenuBar #menuCategoriesBtn,
        body.theme-christmas-snow #bestSellersNavControls button,
        body.theme-christmas-snow #categoryTabs button.bg-white {
            background-color: rgba(255, 255, 255, 0.45) !important;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-color: rgba(255, 255, 255, 0.65) !important;
            color: #0f172a;
        }
        body.theme-christmas-snow #productsGrid > div,
        body.theme-christmas-snow #tiktokVideosGrid > div,
        body.theme-christmas-snow #bestSellersTrack > div > div,
        body.theme-christmas-snow #homePromotionsGrid > div,
        body.theme-christmas-snow #emptyState {
            background-color: rgba(255, 255, 255, 0.80);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-color: rgba(255, 255, 255, 0.75);
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.85);
        }
        .christmas-snow-flake {
            position: fixed;
            top: -12vh;
            color: #ffffff;
            text-shadow: 0 1px 4px rgba(30, 41, 59, 0.45), 0 0 8px rgba(224, 242, 254, 0.9);
            user-select: none;
            pointer-events: none;
            will-change: transform, opacity;
            animation-name: xmasSnowFall, xmasSnowSway;
            animation-timing-function: linear, ease-in-out;
            animation-iteration-count: infinite, infinite;
        }
        @keyframes xmasSnowFall {
            0% { transform: translateY(-10vh); opacity: 0; }
            10% { opacity: var(--flake-opacity, 0.78); }
            88% { opacity: var(--flake-opacity, 0.78); }
            100% { transform: translateY(110vh); opacity: 0; }
        }
        @keyframes xmasSnowSway {
            0%, 100% { margin-left: 0px; }
            50% { margin-left: var(--flake-sway, 18px); }
        }
        @keyframes xmasTwinkle {
            0%, 100% {
                opacity: 0.72;
                transform: scale(0.92);
                filter: brightness(0.95);
            }
            50% {
                opacity: 1;
                transform: scale(1.26);
                filter: brightness(1.45);
            }
        }
        .xmas-twinkle {
            animation: xmasTwinkle 2.6s ease-in-out infinite;
        }
        .xmas-bulb {
            position: absolute;
            width: 9px;
            height: 9px;
            border-radius: 9999px;
            background: radial-gradient(circle at 35% 35%, #ffffff 0%, var(--bulb-core, #fde047) 48%, var(--bulb-edge, #f59e0b) 100%);
            box-shadow: 0 0 6px rgba(255, 255, 255, 0.95), 0 0 14px var(--bulb-glow, #fbbf24), 0 0 26px var(--bulb-glow, #fbbf24);
            will-change: transform, opacity, filter;
            animation: xmasTwinkle var(--bulb-dur, 2.6s) ease-in-out infinite;
        }
        @media (min-width: 640px) {
            .xmas-bulb {
                width: 11px;
                height: 11px;
            }
        }
        .xmas-light-wire {
            position: absolute;
            inset: 7px;
            border-radius: 1.25rem;
            border: 1px dashed rgba(255, 255, 255, 0.24);
            box-shadow: inset 0 0 24px rgba(253, 224, 71, 0.12), 0 0 18px rgba(251, 191, 36, 0.16);
        }
        @media (prefers-reduced-motion: reduce) {
            .christmas-snow-flake {
                animation: none !important;
                display: none;
            }
            .xmas-twinkle, .xmas-bulb {
                animation: none !important;
            }
            body.theme-luxury-gold .apple-reveal-item,
            body.theme-luxury-gold .apple-reveal-text,
            body.theme-luxury-gold .apple-reveal-media,
            body.theme-christmas-snow .apple-reveal-item,
            body.theme-christmas-snow .apple-reveal-text,
            body.theme-christmas-snow .apple-reveal-media {
                opacity: 1 !important;
                transform: none !important;
                filter: none !important;
                transition: none !important;
            }
        }
        /* Apple iPhone Duo Inspired Staggered Scroll & Entrance Reveal */
        body.theme-luxury-gold .apple-reveal-item,
        body.theme-christmas-snow .apple-reveal-item {
            opacity: 0;
            transform: translate3d(0, 34px, 0) scale(0.97);
            filter: blur(4px);
            transition:
                opacity 1.35s cubic-bezier(0.16, 1, 0.3, 1) var(--apple-delay, 0ms),
                transform 1.25s cubic-bezier(0.16, 1, 0.3, 1) var(--apple-delay, 0ms),
                filter 1.15s cubic-bezier(0.16, 1, 0.3, 1) var(--apple-delay, 0ms);
            will-change: opacity, transform, filter;
        }
        body.theme-luxury-gold .apple-reveal-item.is-revealed,
        body.theme-christmas-snow .apple-reveal-item.is-revealed {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
            filter: blur(0);
            will-change: auto;
        }
        body.theme-luxury-gold .apple-reveal-text,
        body.theme-christmas-snow .apple-reveal-text {
            opacity: 0;
            transform: translate3d(0, 26px, 0);
            filter: blur(3px);
            transition:
                opacity 1.3s cubic-bezier(0.16, 1, 0.3, 1) var(--apple-text-delay, 0ms),
                transform 1.18s cubic-bezier(0.16, 1, 0.3, 1) var(--apple-text-delay, 0ms),
                filter 1.1s cubic-bezier(0.16, 1, 0.3, 1) var(--apple-text-delay, 0ms);
        }
        body.theme-luxury-gold .is-revealed .apple-reveal-text,
        body.theme-luxury-gold .apple-reveal-text.is-revealed,
        body.theme-christmas-snow .is-revealed .apple-reveal-text,
        body.theme-christmas-snow .apple-reveal-text.is-revealed {
            opacity: 1;
            transform: translate3d(0, 0, 0);
            filter: blur(0);
        }
        body.theme-luxury-gold .apple-reveal-media,
        body.theme-christmas-snow .apple-reveal-media {
            opacity: 0.01;
            transform: scale(1.08);
            filter: blur(5px);
            transition:
                opacity 1.4s cubic-bezier(0.16, 1, 0.3, 1) var(--apple-media-delay, 120ms),
                transform 1.55s cubic-bezier(0.16, 1, 0.3, 1) var(--apple-media-delay, 120ms),
                filter 1.25s cubic-bezier(0.16, 1, 0.3, 1) var(--apple-media-delay, 120ms);
            will-change: opacity, transform, filter;
        }
        body.theme-luxury-gold .is-revealed .apple-reveal-media,
        body.theme-luxury-gold .apple-reveal-media.is-revealed,
        body.theme-christmas-snow .is-revealed .apple-reveal-media,
        body.theme-christmas-snow .apple-reveal-media.is-revealed {
            opacity: 1;
            transform: scale(1);
            filter: blur(0);
            will-change: auto;
        }
        .hide-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .hide-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>
<body class="text-stone-800 antialiased min-h-screen flex flex-col selection:bg-amber-200 selection:text-amber-900 overflow-x-hidden" id="appBody">

    <!-- Facebook JavaScript SDK -->
    <div id="fb-root"></div>
    <script>
      window.fbAsyncInit = function() {
        FB.init({
          appId      : '1682127363554400',
          xfbml      : true,
          version    : 'v27.0'
        });
        FB.AppEvents.logPageView();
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
                <span id="topAnnouncementText" class="truncate text-[11px] sm:text-xs">✨ PONTPONT10 ကူပွန်ဖြင့် 10% OFF • ၁ သိန်းအထက် Free Delivery • နေ့ချင်း ကားဂိတ်ပို့</span>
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
                <div id="langSwitcher" class="inline-flex items-center rounded-xl bg-stone-100 border border-stone-200 p-0.5 text-[10px] sm:text-[11px] font-extrabold" role="group" aria-label="Language Switcher">
                    <button type="button" id="langBtnMy" onclick="setSiteLang('my')" class="px-2 py-1 rounded-lg transition cursor-pointer" title="မြန်မာဘာသာ">MM</button>
                    <button type="button" id="langBtnEn" onclick="setSiteLang('en')" class="px-2 py-1 rounded-lg transition cursor-pointer" title="English">EN</button>
                </div>

                <?php if ($isPromoPage): ?>
                <a href="index.php" class="px-2.5 sm:px-3.5 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-800 text-[11px] sm:text-xs font-bold transition flex items-center gap-1.5 border border-stone-200">
                    <i data-lucide="home" class="w-4 h-4 text-amber-600"></i>
                    <span data-i18n="nav.home">ပင်မစာမျက်နှာ</span>
                </a>
                <span class="hidden sm:inline-flex px-3.5 py-2 rounded-xl bg-gradient-to-r from-rose-600 to-amber-600 text-white text-xs font-extrabold items-center gap-1.5 shadow-md shadow-rose-600/20">
                    <i data-lucide="flame" class="w-4 h-4"></i>
                    <span data-i18n="nav.promotions">Promotions</span>
                </span>
                <?php else: ?>
                <!-- Promotion Items Page Link -->
                <a href="promotions.php" class="px-2 sm:px-3.5 py-2 rounded-xl bg-gradient-to-r from-rose-600 to-amber-600 hover:from-rose-700 hover:to-amber-700 text-white text-[10px] sm:text-xs font-extrabold transition flex items-center gap-1 sm:gap-1.5 shadow-md shadow-rose-600/20">
                    <i data-lucide="flame" class="w-3.5 h-3.5 sm:w-4 sm:h-4"></i>
                    <span data-i18n="nav.promotions">Promotions</span>
                </a>
                <?php endif; ?>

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
    <main class="relative z-10 flex-1 w-full mx-auto px-3 sm:px-6 lg:px-10 xl:px-12 py-6 space-y-8">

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
                    <div class="flex flex-wrap gap-2">
                        <a href="promotions.php" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-rose-500 to-amber-500 hover:from-rose-600 hover:to-amber-600 text-white text-xs font-extrabold shadow-md transition">
                            <i data-lucide="flame" class="w-3.5 h-3.5"></i> <span data-i18n="hero.ctaPromos">Promotion ပစ္စည်းများ</span>
                        </a>
                        <a href="#bestSellersSection" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 text-xs font-bold backdrop-blur-xs transition">
                            <i data-lucide="award" class="w-3.5 h-3.5 text-amber-300"></i> <span data-i18n="hero.ctaBestSellers">အရောင်းရဆုံးများ</span>
                        </a>
                    </div>
                </div>
            </div>
            <!-- Decorative circle -->
            <div class="absolute -right-10 -bottom-10 w-60 h-60 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>
        </div>
        <?php endif; ?>

        <!-- Social Media Contact Cards (Below Hero Banner) -->
        <div id="catalogSocialIconsBar" class="hidden space-y-2.5">
            <div class="flex items-center justify-between gap-2 px-1">
                <span class="text-xs font-extrabold text-stone-700 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    ဆက်သွယ်ရန်
                </span>
                <span class="text-[11px] text-stone-400 hidden sm:inline">Viber နှင့် Social Media များမှ တိုက်ရိုက် မေးမြန်းနိုင်ပါသည်</span>
            </div>
            <div id="catalogSocialIconsList" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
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
            <div id="menuCategoriesDropdown" class="hidden absolute left-0 right-0 sm:right-auto sm:w-[460px] top-full mt-2 z-40 bg-white rounded-2xl border border-stone-200 shadow-2xl p-3">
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
                    <select id="sortBy" onchange="renderProducts()" class="bg-white border border-stone-200 rounded-xl px-3 py-1.5 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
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
            <div id="productsGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-4 sm:gap-6 lg:gap-7">
                <!-- Dynamically filled products -->
            </div>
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
                            <div class="text-amber-800 font-bold mt-1"><?php echo number_format((int)$sp['price']); ?> Ks</div>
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
                </div>
            </div>

            <div class="mt-12 pt-6 border-t border-stone-800 flex flex-col sm:flex-row items-center justify-between text-xs text-stone-500 gap-3">
                <p data-i18n="footer.copyright">© 2027 Pont Pont bag Shop (မန္တလေး). All rights reserved.</p>
                <div class="flex flex-wrap items-center gap-4">
                    <a href="privacy.php" data-i18n="footer.privacy" class="text-stone-400 hover:text-amber-300 transition">Privacy Policy</a>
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
            <div class="flex border-b border-stone-200 mb-6">
                <button id="authTabLogin" onclick="switchAuthTab('login')" data-i18n="auth.tabLogin" class="flex-1 pb-3 text-sm font-bold text-amber-600 border-b-2 border-amber-600 text-center">
                    အကောင့်ဝင်ရန် (Login)
                </button>
                <button id="authTabRegister" onclick="switchAuthTab('register')" data-i18n="auth.tabRegister" class="flex-1 pb-3 text-sm font-bold text-stone-500 border-b-2 border-transparent text-center hover:text-stone-800">
                    အကောင့်သစ်ဖွင့်ရန် (Sign Up)
                </button>
            </div>

            <!-- Login Form -->
            <form id="loginForm" onsubmit="handleLogin(event)" class="space-y-4">
                <div>
                    <label data-i18n="auth.email" class="block text-xs font-bold text-stone-700 mb-1">အီးမေးလ် (Email)</label>
                    <input type="email" id="loginEmail" required placeholder="admin@pontpont.com" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label data-i18n="auth.password" class="block text-xs font-bold text-stone-700 mb-1">စကားဝှက် (Password)</label>
                    <input type="password" id="loginPassword" required placeholder="••••••••" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div class="bg-amber-50 border border-amber-200 p-3 rounded-xl text-[11px] text-amber-900">
                    <p data-i18n="auth.demoTitle" class="font-bold">🔑 စမ်းသပ်ရန် Demo Accounts:</p>
                    <div class="flex justify-between mt-1">
                        <span>Admin: <code>admin@pontpont.com</code></span>
                        <button type="button" onclick="fillDemo('admin@pontpont.com', 'admin123')" data-i18n="auth.fill" class="text-amber-700 font-bold underline">Fill</button>
                    </div>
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
                    <label data-i18n="auth.regEmail" class="block text-xs font-bold text-stone-700 mb-1">အီးမေးလ် (Email) *</label>
                    <input type="email" id="regEmail" required placeholder="name@gmail.com" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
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
                                <div>
                                    <label class="block font-bold mb-1">Brand (အမှတ်တံဆိပ်)</label>
                                    <select id="pFormBadge" class="w-full px-3 py-1.5 rounded-xl border border-stone-300 bg-white">
                                        <option value="">None</option>
                                        <option value="Best Seller">Best Seller</option>
                                        <option value="Wholesale Hot">Wholesale Hot</option>
                                        <option value="New Arrival">New Arrival</option>
                                        <option value="Sale">Sale</option>
                                        <option value="Promotion">Promotion</option>
                                    </select>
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
                            <p class="text-[11px] text-stone-500 mt-1">ပင်မဆိုင် (၆၅ လမ်း၊ ၁၀၇×၁၀၈ လမ်းကြား၊ မန္တလေးမြို့)၊ ပို့ဆောင်ခနှုန်းထားများနှင့် ဆက်သွယ်ရမည့် ဖုန်းနံပါတ် 09-963000502 များကို ဤ System Prompt တွင် ထည့်သွင်းထားပါသည်။</p>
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
    <script>
        // Security Helper: Escape HTML special characters to prevent XSS
        function escapeHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function sanitizeSafeUrl(url) {
            const raw = String(url || '').trim();
            if (!raw) return '#';
            if (/^(https?:\/\/|tel:|mailto:|viber:\/\/|tg:\/\/|assets\/)/i.test(raw)) return raw;
            return '#';
        }

        // Global App State
        let shopData = {
            products: [],
            categories: [],
            announcements: [],
            orders: [],
            users: [],
            currentUser: null,
            theme: 'luxury-gold'
        };

        const IS_PROMO_PAGE = <?php echo $isPromoPage ? 'true' : 'false'; ?>;
        let hasTrackedVisit = false;
        let activeCategory = 'All';
        let searchQuery = '';
        let cart = []; // Array of { productId, quantity, selectedColor }
        let selectedProductForModal = null;
        let selectedColorForModal = '';
        let appliedPromo = false;
        let appliedCoupon = null;
        let selectedSlipBase64 = null;
        const initialUrlParams = new URLSearchParams(window.location.search);
        let initialProductParam = initialUrlParams.get('product') || '';
        const initialCategoryParam = initialUrlParams.get('category') || '';
        const initialSearchParam = initialUrlParams.get('q') || '';
        let defaultDocumentTitle = document.title;

        // Initialize App
        document.addEventListener('DOMContentLoaded', () => {
            if (window.location.search.includes('admin=1')) {
                window.location.href = 'admin.php';
                return;
            }
            if (window.pontPontI18n) {
                window.pontPontI18n.applyTranslations(document);
            }
            if (initialSearchParam) {
                searchQuery = initialSearchParam.trim().toLowerCase();
                const desktopSearch = document.getElementById('searchInput');
                if (desktopSearch) desktopSearch.value = initialSearchParam;
                const mobileSearch = document.getElementById('mobileSearchInput');
                if (mobileSearch) mobileSearch.value = initialSearchParam;
            }
            loadShopData();
            loadCartFromStorage();

            document.addEventListener('click', (e) => {
                const menuBar = document.getElementById('heroMenuBar');
                if (menuBar && !menuBar.contains(e.target)) {
                    closeMenuCategoriesDropdown();
                }
                const ckNav = document.getElementById('ckHeaderNav');
                if (ckNav && !ckNav.contains(e.target)) {
                    closeCkMegaMenu();
                }
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeMenuCategoriesDropdown();
                    closeCkMegaMenu();
                    toggleSideMenu(false);
                }
            });
        });

        function applyDynamicAnnouncementText() {
            const s = (shopData && shopData.settings) ? shopData.settings : {};
            const annEl = document.getElementById('topAnnouncementText');
            if (!annEl) return;
            const lang = window.pontPontI18n ? window.pontPontI18n.getLang() : 'my';
            if (lang === 'en') {
                if (s.announcement_en && s.announcement_en.trim()) {
                    annEl.innerText = s.announcement_en.trim();
                } else if (!s.announcement || s.announcement.includes('PONTPONT10')) {
                    annEl.innerText = t('top.defaultAnnouncement');
                } else {
                    annEl.innerText = s.announcement;
                }
            } else {
                annEl.innerText = (s.announcement && s.announcement.trim()) ? s.announcement.trim() : t('top.defaultAnnouncement');
            }
        }

        function applyDynamicChatbotTexts() {
            const cfg = (shopData && shopData.chatbotConfig) ? shopData.chatbotConfig : {};
            const lang = window.pontPontI18n ? window.pontPontI18n.getLang() : 'my';
            const botTitleEl = document.getElementById('chatbotTitle');
            if (botTitleEl) {
                const customName = (cfg.botName || '').replace(/AI|Bot|bot/gi, '').trim();
                if (lang === 'en') {
                    botTitleEl.innerText = 'Live Chat • Pont Pont Shop';
                } else {
                    botTitleEl.innerText = customName ? `Live Chat • ${customName}` : 'Live Chat • ပုံ့ပုံ့ အိတ်ဆိုင်';
                }
            }
            const botWelcomeEl = document.getElementById('chatbotWelcomeMsg');
            if (botWelcomeEl) {
                if (lang === 'en') {
                    botWelcomeEl.innerText = (cfg.welcomeMessageEn && cfg.welcomeMessageEn.trim() && !cfg.welcomeMessageEn.startsWith('Hello! Welcome to Pont Pont Handbag Shop Mandalay.'))
                        ? cfg.welcomeMessageEn
                        : t('chat.welcomeDefault');
                } else {
                    botWelcomeEl.innerText = (cfg.welcomeMessageMm && cfg.welcomeMessageMm.trim())
                        ? cfg.welcomeMessageMm
                        : t('chat.welcomeDefault');
                }
            }
        }

        window.onPontPontLangChange = function () {
            applyDynamicAnnouncementText();
            applyDynamicChatbotTexts();
            renderCategories();
            renderMenuCategories();
            renderSideMenuCategories();
            renderCkMenus();
            updateHeroMenuActiveState();
            if (IS_PROMO_PAGE) {
                renderPromoCouponsBar();
            } else {
                renderAnnouncements();
                renderBestSellers();
                renderHomePromotions();
                renderTiktokVideos();
            }
            renderProducts();
            if (selectedProductForModal) {
                openProductModal(selectedProductForModal.id, selectedColorForModal);
            }
            updateCartUI();
            renderCheckoutPaymentMethods();
            updateUserUI();
            lucide.createIcons();
        };

        // Fetch Shop Data from REST API
        async function loadShopData() {
            try {
                const trackParam = !hasTrackedVisit ? ('?track=' + (IS_PROMO_PAGE ? 'promotions' : 'home')) : '';
                hasTrackedVisit = true;
                const res = await fetch('api/shop.php' + trackParam);
                const data = await res.json();
                shopData = data;
                applyTheme(data.theme);

                // Apply Branding, Title Bar & Settings
                if (data.settings) {
                    const s = data.settings;
                    const configuredTitle = (s.seo_title && s.seo_title.trim()) ? s.seo_title.trim() : (s.title_bar || '');
                    if (configuredTitle) {
                        defaultDocumentTitle = IS_PROMO_PAGE ? ('Promotions - ' + configuredTitle) : configuredTitle;
                        if (!initialProductParam && !selectedProductForModal) {
                            document.title = defaultDocumentTitle;
                        }
                    }
                    applyDynamicAnnouncementText();
                    applyDynamicContactsAndSocials(s);
                    if (s.shop_name) {
                        const nameEl = document.getElementById('brandShopName');
                        if (nameEl) nameEl.innerText = s.shop_name;
                    }
                    if (s.shop_subtitle || s.shop_name_mm) {
                        const subEl = document.getElementById('brandShopSubtitle');
                        if (subEl) subEl.innerText = s.shop_subtitle || s.shop_name_mm;
                    }
                    
                    const bannerWrapper = document.getElementById('brandBannerWrapper');
                    const bannerImg = document.getElementById('brandBannerImg');
                    const defaultWrapper = document.getElementById('brandDefaultWrapper');
                    const logoUrl = (s.shop_logo && s.shop_logo.trim()) ? s.shop_logo.trim() : 'assets/images/pontpont_logo.jpg';

                    if (bannerImg) {
                        bannerImg.src = logoUrl;
                    }

                    if (bannerWrapper && defaultWrapper) {
                        if (logoUrl) {
                            bannerWrapper.classList.remove('hidden');
                            bannerWrapper.classList.add('flex');
                            defaultWrapper.classList.add('hidden');
                            defaultWrapper.classList.remove('flex');
                        } else {
                            bannerWrapper.classList.add('hidden');
                            bannerWrapper.classList.remove('flex');
                            defaultWrapper.classList.remove('hidden');
                            defaultWrapper.classList.add('flex');
                        }
                    }

                    const footerLogoImg = document.getElementById('footerBrandLogoImg');
                    if (footerLogoImg) {
                        footerLogoImg.src = logoUrl;
                    }
                }

                if (initialCategoryParam && Array.isArray(data.categories)) {
                    const matchedCat = data.categories.find(c => String(c.id).toLowerCase() === initialCategoryParam.trim().toLowerCase());
                    if (matchedCat) {
                        activeCategory = matchedCat.id;
                    }
                }

                renderCategories();
                renderMenuCategories();
                renderSideMenuCategories();
                renderCkMenus();
                updateHeroMenuActiveState();
                if (IS_PROMO_PAGE) {
                    renderPromoCouponsBar();
                    const s = data.settings || {};
                    const vids = safeParseJsonArray(s.tiktok_videos, []).filter(v => v && v.url);
                    const hideTiktok = (s.tiktok_enabled === '0' || vids.length === 0);
                    const ttMenuBtn = document.getElementById('heroMenuTiktokBtn');
                    if (ttMenuBtn) ttMenuBtn.classList.toggle('hidden', hideTiktok);
                    const ckTtBtn = document.getElementById('ckHeaderTiktokBtn');
                    if (ckTtBtn) ckTtBtn.classList.toggle('hidden', hideTiktok);
                    const sideTtBtn = document.getElementById('sideMenuTiktokBtn');
                    if (sideTtBtn) sideTtBtn.classList.toggle('hidden', hideTiktok);
                } else {
                    renderAnnouncements();
                    renderBestSellers();
                    renderHomePromotions();
                    renderTiktokVideos();
                }
                renderProducts();
                if (initialProductParam) {
                    const deepLinkId = initialProductParam;
                    initialProductParam = '';
                    openProductModal(deepLinkId);
                }
                renderCheckoutPaymentMethods();
                updateUserUI();

                if (data.chatbotConfig) {
                    applyDynamicChatbotTexts();
                    const botBtn = document.getElementById('chatbotToggleBtn');
                    if (botBtn && data.chatbotConfig.enabled === false) {
                        botBtn.classList.add('hidden');
                    } else if (botBtn && !chatbotOpen) {
                        botBtn.classList.remove('hidden');
                    }
                }
                if (Array.isArray(data.myChatHistory) && data.myChatHistory.length > 0) {
                    syncServerChatHistoryIfNeeded(data.myChatHistory);
                }
            } catch (err) {
                console.error("Failed loading shop data:", err);
            }
        }

        // Apply Theme Styles
        function syncChristmasSnowfall(enabled) {
            const layer = document.getElementById('christmasSnowLayer');
            if (!layer) return;
            if (!enabled || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                layer.classList.add('hidden');
                layer.innerHTML = '';
                return;
            }
            layer.classList.remove('hidden');
            if (layer.childElementCount > 0) return;

            const glyphs = ['❄', '❅', '•', '✻'];
            const count = window.innerWidth < 640 ? 18 : 28;
            for (let i = 0; i < count; i++) {
                const flake = document.createElement('span');
                flake.className = 'christmas-snow-flake';
                const glyph = glyphs[i % glyphs.length];
                const size = glyph === '•' ? (6 + (i % 5)) : (11 + (i % 10));
                const left = ((i * 37) % 100);
                const fallDur = 9 + (i % 8) * 1.4;
                const swayDur = 3.2 + (i % 4) * 0.8;
                const delay = -((i * 1.3) % 14);
                const opacity = (0.48 + ((i % 4) * 0.11)).toFixed(2);
                const swayPx = ((i % 2 === 0 ? 1 : -1) * (12 + (i % 4) * 6)) + 'px';
                flake.textContent = glyph;
                flake.style.left = left + 'vw';
                flake.style.fontSize = size + 'px';
                flake.style.animationDuration = `${fallDur}s, ${swayDur}s`;
                flake.style.animationDelay = `${delay}s, ${delay / 2}s`;
                flake.style.setProperty('--flake-opacity', opacity);
                flake.style.setProperty('--flake-sway', swayPx);
                layer.appendChild(flake);
            }
        }

        function syncChristmasBannerLights(enabled) {
            const container = document.getElementById('christmasHeroLights');
            if (!container) return;
            if (!enabled) {
                container.classList.add('hidden');
                container.innerHTML = '';
                return;
            }
            container.classList.remove('hidden');
            if (container.childElementCount > 0) return;

            const wire = document.createElement('div');
            wire.className = 'xmas-light-wire';
            container.appendChild(wire);

            const palette = [
                { core: '#fef08a', edge: '#f59e0b', glow: '#fbbf24' }, // Warm Gold
                { core: '#fda4af', edge: '#f43f5e', glow: '#fb7185' }, // Festive Rose Red
                { core: '#6ee7b7', edge: '#10b981', glow: '#34d399' }, // Emerald Green
                { core: '#bae6fd', edge: '#38bdf8', glow: '#38bdf8' }, // Ice Sky Blue
                { core: '#fed7aa', edge: '#fb923c', glow: '#f97316' }  // Amber Glow
            ];

            const isMobile = window.innerWidth < 640;
            const horizCount = isMobile ? 11 : 21;
            const vertCount = isMobile ? 4 : 6;
            let idx = 0;

            function addBulb(leftStyle, topStyle, rightStyle, bottomStyle) {
                const c = palette[idx % palette.length];
                const bulb = document.createElement('span');
                bulb.className = 'xmas-bulb';
                if (leftStyle !== null) bulb.style.left = leftStyle;
                if (topStyle !== null) bulb.style.top = topStyle;
                if (rightStyle !== null) bulb.style.right = rightStyle;
                if (bottomStyle !== null) bulb.style.bottom = bottomStyle;
                bulb.style.setProperty('--bulb-core', c.core);
                bulb.style.setProperty('--bulb-edge', c.edge);
                bulb.style.setProperty('--bulb-glow', c.glow);
                bulb.style.setProperty('--bulb-dur', (2.15 + (idx % 5) * 0.32).toFixed(2) + 's');
                bulb.style.animationDelay = ((idx * 0.28) % 2.2).toFixed(2) + 's';
                container.appendChild(bulb);
                idx++;
            }

            // Top & Bottom perimeter edges
            for (let i = 0; i < horizCount; i++) {
                const pct = (3 + (i / (horizCount - 1)) * 94).toFixed(2) + '%';
                addBulb(`calc(${pct} - 5px)`, '5px', null, null);
                addBulb(`calc(${pct} - 5px)`, null, null, '4px');
            }

            // Left & Right perimeter edges (between corners)
            for (let j = 1; j <= vertCount; j++) {
                const pct = ((j / (vertCount + 1)) * 100).toFixed(2) + '%';
                addBulb('4px', `calc(${pct} - 5px)`, null, null);
                addBulb(null, `calc(${pct} - 5px)`, '4px', null);
            }
        }

        let appleRevealObserver = null;

        function isAppleRevealTheme(theme) {
            const active = theme || 'luxury-gold';
            return active === 'luxury-gold' || active === 'christmas-snow';
        }

        function resetAppleRevealAnimations() {
            if (appleRevealObserver) {
                appleRevealObserver.disconnect();
                appleRevealObserver = null;
            }
            document.querySelectorAll('.apple-reveal-item, .apple-reveal-text, .apple-reveal-media, .is-revealed').forEach(el => {
                el.classList.remove('apple-reveal-item', 'apple-reveal-text', 'apple-reveal-media', 'is-revealed');
                el.style.removeProperty('--apple-delay');
                el.style.removeProperty('--apple-text-delay');
                el.style.removeProperty('--apple-media-delay');
            });
        }

        function markAppleRevealItem(el, delayMs = 0) {
            if (!el) return;
            el.classList.add('apple-reveal-item');
            el.style.setProperty('--apple-delay', `${delayMs}ms`);
        }

        function markAppleRevealText(el, delayMs = 0) {
            if (!el) return;
            el.classList.add('apple-reveal-text');
            el.style.setProperty('--apple-text-delay', `${delayMs}ms`);
        }

        function markAppleRevealMedia(el, delayMs = 80) {
            if (!el) return;
            el.classList.add('apple-reveal-media');
            el.style.setProperty('--apple-media-delay', `${delayMs}ms`);
        }

        function syncAppleRevealAnimations(enabled) {
            if (!enabled) {
                resetAppleRevealAnimations();
                return;
            }

            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
                resetAppleRevealAnimations();
                return;
            }

            // Hero text & action stagger
            const hero = document.getElementById('heroBanner');
            if (hero) {
                markAppleRevealItem(hero, 0);
                hero.querySelectorAll('h1, p, .inline-flex').forEach((el, idx) => {
                    if (!el.closest('#christmasHeroLights')) {
                        markAppleRevealText(el, Math.min(idx * 150, 650));
                    }
                });
            }

            const heroMenuBar = document.getElementById('heroMenuBar');
            if (heroMenuBar) {
                markAppleRevealItem(heroMenuBar, 70);
            }

            // Section header bars
            document.querySelectorAll('.xmas-section-bar').forEach(bar => {
                markAppleRevealItem(bar, 0);
                bar.querySelectorAll('h2, p').forEach((el, idx) => {
                    markAppleRevealText(el, idx * 140);
                });
            });

            // Announcements container & slides
            const annWrap = document.getElementById('announcementsSliderWrapper');
            if (annWrap) {
                markAppleRevealItem(annWrap, 90);
                annWrap.querySelectorAll('#announcementsTrack > div').forEach(slide => {
                    slide.querySelectorAll('h3, p').forEach((el, idx) => markAppleRevealText(el, idx * 150));
                    slide.querySelectorAll('img').forEach(img => markAppleRevealMedia(img, 180));
                });
            }

            // Section cards (TikTok, Best Sellers, Home Promotions, Products Grid)
            document.querySelectorAll('#tiktokVideosGrid > *').forEach((card, idx) => {
                markAppleRevealItem(card, (idx % 4) * 160);
                card.querySelectorAll('span, p').forEach((el, tIdx) => markAppleRevealText(el, (idx % 4) * 160 + tIdx * 100));
            });

            const bestSellerSection = document.getElementById('bestSellersSection');
            if (bestSellerSection && !bestSellerSection.classList.contains('hidden')) {
                markAppleRevealItem(bestSellerSection, 0);
                bestSellerSection.querySelectorAll('#bestSellersTrack > div').forEach((slide, idx) => {
                    const mediaDelay = Math.min(idx, 3) * 150 + 130;
                    slide.querySelectorAll('img').forEach(img => markAppleRevealMedia(img, mediaDelay));
                });
            }

            document.querySelectorAll('#homePromotionsGrid > div').forEach((card, idx) => {
                const delay = (idx % 4) * 155;
                markAppleRevealItem(card, delay);
                card.querySelectorAll('img').forEach(img => markAppleRevealMedia(img, delay + 130));
            });

            document.querySelectorAll('#productsGrid > div').forEach((card, idx) => {
                const delay = (idx % 4) * 150;
                markAppleRevealItem(card, delay);
                card.querySelectorAll('.card-main-img').forEach(img => markAppleRevealMedia(img, delay + 140));
                card.querySelectorAll('h3, p').forEach((el, tIdx) => markAppleRevealText(el, delay + 110 + tIdx * 95));
            });

            document.querySelectorAll('footer .grid > div').forEach((col, idx) => {
                markAppleRevealItem(col, (idx % 4) * 150);
            });

            if (!appleRevealObserver) {
                appleRevealObserver = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-revealed');
                            appleRevealObserver.unobserve(entry.target);
                        }
                    });
                }, {
                    threshold: 0.06,
                    rootMargin: '0px 0px -4% 0px'
                });
            }

            const viewH = window.innerHeight || document.documentElement.clientHeight;
            document.querySelectorAll('.apple-reveal-item:not(.is-revealed)').forEach(el => {
                const rect = el.getBoundingClientRect();
                if (rect.top < viewH * 0.94 && rect.bottom > 0) {
                    requestAnimationFrame(() => requestAnimationFrame(() => el.classList.add('is-revealed')));
                } else {
                    appleRevealObserver.observe(el);
                }
            });
        }

        function applyTheme(theme) {
            const activeTheme = theme || 'luxury-gold';
            const body = document.getElementById('appBody');
            body.className = body.className.replace(/theme-[a-z-]+/g, '').trim();
            body.classList.add('theme-' + activeTheme);

            const isChristmas = activeTheme === 'christmas-snow';
            const bgEl = document.getElementById('christmasGlobalBg');
            if (bgEl) bgEl.classList.toggle('hidden', !isChristmas);

            const heroDecor = document.getElementById('christmasHeroDecor');
            if (heroDecor) heroDecor.classList.toggle('hidden', !isChristmas);
            const promoDecor = document.getElementById('christmasPromoHeroDecor');
            if (promoDecor) promoDecor.classList.toggle('hidden', !isChristmas);

            syncChristmasSnowfall(isChristmas);
            syncChristmasBannerLights(isChristmas);

            const hero = document.getElementById('heroBanner');
            if (hero) {
                const defaultPad = IS_PROMO_PAGE ? 'p-6 sm:p-10' : 'p-4 sm:p-6';
                const baseHero = IS_PROMO_PAGE
                    ? 'rounded-3xl text-white relative overflow-hidden shadow-2xl'
                    : 'rounded-2xl sm:rounded-3xl text-white relative overflow-hidden shadow-lg';

                if (activeTheme === 'rose-paris') {
                    hero.className = `${baseHero} ${defaultPad} bg-gradient-to-r from-rose-950 via-rose-900 to-pink-900`;
                } else if (activeTheme === 'minimal-noir') {
                    hero.className = `${baseHero} ${defaultPad} bg-gradient-to-r from-stone-950 via-neutral-900 to-emerald-950`;
                } else if (activeTheme === 'charles-keith') {
                    const ckPad = IS_PROMO_PAGE ? 'px-6 py-8 sm:px-10 sm:py-11' : 'px-5 py-6 sm:px-8 sm:py-7';
                    hero.className = `rounded-sm text-white relative overflow-hidden ${ckPad} bg-gradient-to-r from-neutral-950 via-neutral-900 to-stone-800 border border-neutral-800`;
                } else if (isChristmas) {
                    const xmasPad = IS_PROMO_PAGE
                        ? 'px-7 py-8 sm:px-10 sm:py-11'
                        : 'px-6 py-6 sm:px-8 sm:py-8';
                    hero.className = `${baseHero} ${xmasPad} bg-gradient-to-r from-slate-950/95 via-rose-950/95 to-amber-950/95 border border-amber-200/45 shadow-2xl`;
                } else {
                    hero.className = `${baseHero} ${defaultPad} bg-gradient-to-r from-stone-900 via-stone-800 to-amber-950`;
                }
            }

            document.querySelectorAll('.inline-theme-card').forEach(card => {
                card.classList.remove('border-amber-500', 'bg-amber-50/50', 'border-sky-500', 'bg-sky-50/50', 'border-neutral-900', 'bg-neutral-100');
                card.classList.add('border-stone-200');
            });
            const activeCard = document.getElementById('inline-theme-' + activeTheme);
            if (activeCard) {
                activeCard.classList.remove('border-stone-200');
                if (isChristmas) {
                    activeCard.classList.add('border-sky-500', 'bg-sky-50/50');
                } else if (activeTheme === 'charles-keith') {
                    activeCard.classList.add('border-neutral-900', 'bg-neutral-100');
                } else {
                    activeCard.classList.add('border-amber-500', 'bg-amber-50/50');
                }
            }

            syncAppleRevealAnimations(isAppleRevealTheme(activeTheme));
        }

        // ==================== ANNOUNCEMENTS SLIDESHOW ====================
        let currentAnnSlide = 0;
        let annSlideTimer = null;

        function renderAnnouncements() {
            const track = document.getElementById('announcementsTrack');
            const dotsContainer = document.getElementById('announcementDots');
            const navControls = document.getElementById('announcementNavControls');
            const section = document.getElementById('announcementsSection');
            if (!track || !section) return;

            track.innerHTML = '';
            if (dotsContainer) dotsContainer.innerHTML = '';

            const list = shopData.announcements || [];
            if (list.length === 0) {
                section.classList.add('hidden');
                return;
            }
            section.classList.remove('hidden');

            list.forEach((ann, idx) => {
                const slide = document.createElement('div');
                slide.className = 'w-full flex-shrink-0 min-w-full flex flex-col md:flex-row items-center justify-between p-6 sm:p-8 gap-6';

                const tagClass = ann.tag === 'Promotion' 
                    ? 'bg-amber-500/25 text-amber-300 border border-amber-400/40' 
                    : (ann.tag === 'Wholesale' ? 'bg-purple-500/25 text-purple-300 border border-purple-400/40' : 'bg-blue-500/25 text-blue-300 border border-blue-400/40');

                const imgHtml = ann.image ? `
                    <div class="w-full md:w-80 lg:w-96 h-48 sm:h-56 rounded-2xl overflow-hidden shrink-0 border border-white/15 shadow-xl bg-stone-950/70 flex items-center justify-center relative">
                        <img src="${escapeHtml(ann.image)}" alt="${escapeHtml(ann.title)}" class="w-full h-full object-cover hover:scale-105 transition duration-500">
                    </div>
                ` : `
                    <div class="w-full md:w-80 lg:w-96 h-48 sm:h-56 rounded-2xl overflow-hidden shrink-0 border border-amber-500/20 shadow-xl bg-gradient-to-br from-stone-900 via-stone-850 to-amber-950/60 flex flex-col items-center justify-center p-6 text-center relative">
                        <img src="assets/images/pontpont_logo.jpg" alt="Pont Pont Bag Shop" class="h-16 w-auto object-contain mb-2.5 opacity-90 drop-shadow">
                        <span class="text-xs text-amber-300 font-bold uppercase tracking-wider">${escapeHtml(ann.tag)}</span>
                        <span class="text-[11px] text-stone-400 mt-1">Pont Pont Handbag • Mandalay</span>
                    </div>
                `;

                slide.innerHTML = `
                    <div class="flex-1 space-y-3 z-10 w-full">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <span class="text-[11px] font-extrabold uppercase px-2.5 py-1 rounded-full ${tagClass}">
                                ${escapeHtml(ann.tag)}
                            </span>
                            <span class="text-xs text-amber-200/80 font-medium">✨ ${escapeHtml(ann.authorName || 'မပုံ့ (Admin)')}</span>
                        </div>
                        <h3 class="text-lg sm:text-2xl font-extrabold text-white leading-snug tracking-tight">
                            ${escapeHtml(ann.title)}
                        </h3>
                        <p class="text-xs sm:text-sm text-stone-300 leading-relaxed max-w-xl">
                            ${escapeHtml(ann.content)}
                        </p>
                        <div class="pt-2 flex items-center gap-3 flex-wrap">
                            <a href="tel:${escapeHtml(getPrimaryShopPhone().replace(/[^0-9+]/g, ''))}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold shadow-md transition active:scale-95">
                                <i data-lucide="phone-call" class="w-3.5 h-3.5"></i> ${escapeHtml(t('ann.callBtn', { phone: getPrimaryShopPhone() }))}
                            </a>
                            <button onclick="toggleChatbot()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold backdrop-blur-xs transition">
                                <i data-lucide="message-circle" class="w-3.5 h-3.5"></i> ${escapeHtml(t('ann.chatBtn'))}
                            </button>
                        </div>
                    </div>
                    ${imgHtml}
                `;
                track.appendChild(slide);

                if (dotsContainer) {
                    const dot = document.createElement('button');
                    dot.className = `h-2 rounded-full transition-all duration-300 ${idx === 0 ? 'w-6 bg-amber-400' : 'w-2 bg-white/40 hover:bg-white/80'}`;
                    dot.title = `Slide ${idx + 1}`;
                    dot.onclick = () => goToAnnouncementSlide(idx);
                    dotsContainer.appendChild(dot);
                }
            });

            if (navControls) {
                navControls.style.display = list.length > 1 ? 'flex' : 'none';
            }
            if (dotsContainer) {
                dotsContainer.style.display = list.length > 1 ? 'flex' : 'none';
            }

            goToAnnouncementSlide(0);
            startAnnouncementAutoPlay();
            initAnnouncementTouchSwipe();
            lucide.createIcons();
            syncAppleRevealAnimations(isAppleRevealTheme(shopData.theme));
        }

        function goToAnnouncementSlide(idx) {
            const list = shopData.announcements || [];
            if (list.length === 0) return;
            currentAnnSlide = (idx + list.length) % list.length;
            const track = document.getElementById('announcementsTrack');
            if (track) {
                track.style.transform = `translateX(-${currentAnnSlide * 100}%)`;
            }
            const dots = document.querySelectorAll('#announcementDots button');
            dots.forEach((d, i) => {
                if (i === currentAnnSlide) {
                    d.className = 'w-6 h-2 rounded-full bg-amber-400 transition-all duration-300';
                } else {
                    d.className = 'w-2 h-2 rounded-full bg-white/40 hover:bg-white/80 transition-all duration-300';
                }
            });
        }

        function nextAnnouncementSlide() {
            goToAnnouncementSlide(currentAnnSlide + 1);
        }

        function prevAnnouncementSlide() {
            goToAnnouncementSlide(currentAnnSlide - 1);
        }

        function startAnnouncementAutoPlay() {
            stopAnnouncementAutoPlay();
            if ((shopData.announcements || []).length > 1) {
                annSlideTimer = setInterval(() => {
                    nextAnnouncementSlide();
                }, 4500);
            }
        }

        function stopAnnouncementAutoPlay() {
            if (annSlideTimer) {
                clearInterval(annSlideTimer);
                annSlideTimer = null;
            }
        }

        function pauseAnnouncementSlider() {
            stopAnnouncementAutoPlay();
        }

        function resumeAnnouncementSlider() {
            startAnnouncementAutoPlay();
        }

        function initAnnouncementTouchSwipe() {
            const slider = document.getElementById('announcementsSliderWrapper');
            if (!slider || slider.dataset.swipeInit) return;
            slider.dataset.swipeInit = 'true';
            let touchStartX = 0;
            slider.addEventListener('touchstart', (e) => {
                touchStartX = e.touches[0].clientX;
                pauseAnnouncementSlider();
            }, { passive: true });
            slider.addEventListener('touchend', (e) => {
                const diffX = e.changedTouches[0].clientX - touchStartX;
                if (Math.abs(diffX) > 40) {
                    if (diffX < 0) nextAnnouncementSlide();
                    else prevAnnouncementSlide();
                }
                resumeAnnouncementSlider();
            }, { passive: true });
            slider.addEventListener('mouseenter', pauseAnnouncementSlider);
            slider.addEventListener('mouseleave', resumeAnnouncementSlider);
        }

        // Render Categories Tabs
        function renderCategories() {
            const container = document.getElementById('categoryTabs');
            if (!container) return;
            container.innerHTML = '';

            const lang = window.pontPontI18n ? window.pontPontI18n.getLang() : 'my';
            const cats = [{ id: 'All', labelEn: 'All Bags', labelMm: 'အားလုံး' }, ...(shopData.categories || []).filter(c => c.id !== 'All')];

            cats.forEach(c => {
                const isActive = (c.id === activeCategory);
                const btn = document.createElement('button');
                btn.className = `px-4 py-2 rounded-full text-xs font-bold whitespace-nowrap transition ${isActive ? 'bg-amber-600 text-white shadow-md shadow-amber-600/20' : 'bg-white border border-stone-200 text-stone-700 hover:border-amber-400'}`;
                if (lang === 'en') {
                    btn.innerHTML = `<span>${escapeHtml(c.labelEn)}</span>`;
                } else {
                    btn.innerHTML = `<span>${escapeHtml(c.labelEn)}</span>${c.labelMm ? ` <span class="opacity-75 font-medium text-[11px]">(${escapeHtml(c.labelMm)})</span>` : ''}`;
                }
                btn.onclick = () => {
                    activeCategory = c.id;
                    renderCategories();
                    renderMenuCategories();
                    renderSideMenuCategories();
                    renderCkMenus();
                    renderProducts();
                };
                container.appendChild(btn);
            });
        }

        // ==================== HERO MENU BAR & CATEGORIES DROPDOWN ====================
        let activeMenuKey = IS_PROMO_PAGE ? 'promotions' : 'home';

        function scrollToSectionSmooth(targetId) {
            const el = document.getElementById(targetId);
            if (!el) return;
            const y = el.getBoundingClientRect().top + window.scrollY - 92;
            window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' });
        }

        function updateHeroMenuActiveState() {
            const bar = document.getElementById('heroMenuBar');
            if (!bar) return;
            bar.querySelectorAll('.hero-menu-item').forEach(item => {
                const key = item.getAttribute('data-menu-key');
                const isActive = (key === activeMenuKey);
                item.classList.toggle('hero-menu-active', isActive);
                if (key === 'promotions') {
                    item.className = isActive
                        ? 'hero-menu-item hero-menu-active bg-gradient-to-r from-rose-600 to-amber-600 text-white shadow-xs px-3 py-2 rounded-xl text-xs font-extrabold whitespace-nowrap transition inline-flex items-center gap-1.5 shrink-0'
                        : 'hero-menu-item bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200/70 px-3 py-2 rounded-xl text-xs font-extrabold whitespace-nowrap transition inline-flex items-center gap-1.5 shrink-0';
                } else {
                    item.className = isActive
                        ? 'hero-menu-item hero-menu-active bg-amber-600 text-white shadow-xs px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer'
                        : 'hero-menu-item bg-stone-100/80 hover:bg-stone-200/80 text-stone-700 px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer';
                }
            });
        }

        function toggleMenuCategoriesDropdown(ev) {
            if (ev) ev.stopPropagation();
            const dd = document.getElementById('menuCategoriesDropdown');
            const btn = document.getElementById('menuCategoriesBtn');
            const chev = document.getElementById('menuCategoriesChevron');
            if (!dd) return;
            const willOpen = dd.classList.contains('hidden');
            dd.classList.toggle('hidden', !willOpen);
            if (btn) btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            if (chev) chev.classList.toggle('rotate-180', willOpen);
        }

        function closeMenuCategoriesDropdown() {
            const dd = document.getElementById('menuCategoriesDropdown');
            const btn = document.getElementById('menuCategoriesBtn');
            const chev = document.getElementById('menuCategoriesChevron');
            if (dd && !dd.classList.contains('hidden')) {
                dd.classList.add('hidden');
                if (btn) btn.setAttribute('aria-expanded', 'false');
                if (chev) chev.classList.remove('rotate-180');
            }
        }

        function renderMenuCategories() {
            const listEl = document.getElementById('menuCategoriesList');
            if (!listEl) return;
            const lang = window.pontPontI18n ? window.pontPontI18n.getLang() : 'my';
            const baseProducts = IS_PROMO_PAGE
                ? (shopData.products || []).filter(p => Boolean(p.isOnPromotion))
                : (shopData.products || []);
            const cats = [{ id: 'All', labelEn: 'All Bags', labelMm: 'အားလုံး' }, ...(shopData.categories || []).filter(c => c.id !== 'All')];

            listEl.innerHTML = cats.map(c => {
                const count = c.id === 'All'
                    ? baseProducts.length
                    : baseProducts.filter(p => p.category.toLowerCase() === c.id.toLowerCase()).length;
                const isActive = activeCategory === c.id;
                const labelText = lang === 'en' ? c.labelEn : (c.labelMm || c.labelEn);
                const subText = (lang === 'my' && c.labelMm && c.labelEn && c.labelMm !== c.labelEn)
                    ? `<span class="text-[10px] opacity-70 truncate block">${escapeHtml(c.labelEn)}</span>`
                    : '';
                return `
                    <button type="button" onclick="selectMenuCategory('${escapeHtml(c.id)}')" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-left text-xs font-bold transition cursor-pointer ${isActive ? 'bg-amber-600 text-white shadow-xs' : 'bg-stone-50 hover:bg-amber-50 text-stone-800 border border-stone-200/70'}">
                        <div class="min-w-0">
                            <span class="block truncate">${escapeHtml(labelText)}</span>
                            ${subText}
                        </div>
                        <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded-full shrink-0 ${isActive ? 'bg-white/20 text-white' : 'bg-stone-200/80 text-stone-700'}">${count}</span>
                    </button>
                `;
            }).join('');
        }

        // ==================== CHARLES & KEITH EDITORIAL MENUS ====================
        function openCkMegaMenu() {
            const panel = document.getElementById('ckMegaMenu');
            const trigger = document.getElementById('ckBagsMegaTrigger');
            const chev = document.getElementById('ckMegaChevron');
            if (!panel) return;
            panel.classList.remove('hidden');
            if (trigger) trigger.setAttribute('aria-expanded', 'true');
            if (chev) chev.classList.add('rotate-180');
        }

        function closeCkMegaMenu() {
            const panel = document.getElementById('ckMegaMenu');
            const trigger = document.getElementById('ckBagsMegaTrigger');
            const chev = document.getElementById('ckMegaChevron');
            if (panel && !panel.classList.contains('hidden')) {
                panel.classList.add('hidden');
                if (trigger) trigger.setAttribute('aria-expanded', 'false');
                if (chev) chev.classList.remove('rotate-180');
            }
        }

        function toggleCkMegaMenu(ev) {
            if (ev) ev.stopPropagation();
            const panel = document.getElementById('ckMegaMenu');
            if (!panel) return;
            if (panel.classList.contains('hidden')) openCkMegaMenu();
            else closeCkMegaMenu();
        }

        function renderCkMenus() {
            const heroLinksEl = document.getElementById('ckHeroMenuLinks');
            const megaGridEl = document.getElementById('ckMegaCategoriesGrid');
            const lang = window.pontPontI18n ? window.pontPontI18n.getLang() : 'my';
            const baseProducts = IS_PROMO_PAGE
                ? (shopData.products || []).filter(p => Boolean(p.isOnPromotion))
                : (shopData.products || []);
            const cats = [
                { id: 'All', labelEn: 'View All Bags', labelMm: 'အိတ်အားလုံး' },
                ...(shopData.categories || []).filter(c => c.id !== 'All')
            ];

            if (heroLinksEl) {
                heroLinksEl.innerHTML = cats.map(c => {
                    const isActive = (activeCategory.toLowerCase() === c.id.toLowerCase());
                    const label = lang === 'en' ? c.labelEn : (c.labelMm || c.labelEn);
                    return `
                        <button type="button" onclick="selectMenuCategory('${escapeHtml(c.id)}')" class="ck-cat-tab shrink-0 cursor-pointer ${isActive ? 'is-active' : ''}">
                            ${escapeHtml(label)}
                        </button>
                    `;
                }).join('');
            }

            if (megaGridEl) {
                megaGridEl.innerHTML = cats.map(c => {
                    const count = c.id === 'All'
                        ? baseProducts.length
                        : baseProducts.filter(p => p.category.toLowerCase() === c.id.toLowerCase()).length;
                    const isActive = (activeCategory.toLowerCase() === c.id.toLowerCase());
                    const label = lang === 'en' ? c.labelEn : (c.labelMm || c.labelEn);
                    return `
                        <button type="button" onclick="selectMenuCategory('${escapeHtml(c.id)}'); closeCkMegaMenu();" class="flex items-center justify-between py-1.5 text-left border-b border-transparent hover:border-neutral-300 transition cursor-pointer ${isActive ? 'text-black font-bold underline underline-offset-4' : 'text-neutral-600 hover:text-black font-medium'}">
                            <span class="truncate pr-2">${escapeHtml(label)}</span>
                            <span class="text-[10px] text-neutral-400 font-semibold">${count}</span>
                        </button>
                    `;
                }).join('');
            }
        }

        // ==================== LEFT SLIDE-OUT SIDEBAR MENU ====================
        function toggleSideMenu(open) {
            const drawer = document.getElementById('sideMenuDrawer');
            const backdrop = document.getElementById('sideMenuBackdrop');
            const panel = document.getElementById('sideMenuPanel');
            const trigger = document.getElementById('leftMenuToggleBtn');
            if (!drawer || !backdrop || !panel) return;

            if (open) {
                drawer.classList.remove('hidden', 'pointer-events-none');
                drawer.classList.add('pointer-events-auto');
                requestAnimationFrame(() => {
                    backdrop.classList.remove('opacity-0');
                    backdrop.classList.add('opacity-100');
                    panel.classList.remove('-translate-x-full');
                    panel.classList.add('translate-x-0');
                });
                if (trigger) trigger.setAttribute('aria-expanded', 'true');
                document.body.style.overflow = 'hidden';
                lucide.createIcons();
            } else {
                backdrop.classList.remove('opacity-100');
                backdrop.classList.add('opacity-0');
                panel.classList.remove('translate-x-0');
                panel.classList.add('-translate-x-full');
                if (trigger) trigger.setAttribute('aria-expanded', 'false');
                document.body.style.overflow = '';
                setTimeout(() => {
                    if (panel.classList.contains('-translate-x-full')) {
                        drawer.classList.add('hidden', 'pointer-events-none');
                        drawer.classList.remove('pointer-events-auto');
                    }
                }, 280);
            }
        }

        function sideMenuGo(target) {
            toggleSideMenu(false);
            setTimeout(() => navigateHeroMenu(target), 120);
        }

        function renderSideMenuCategories() {
            const listEl = document.getElementById('sideMenuCategoriesList');
            if (!listEl) return;
            const lang = window.pontPontI18n ? window.pontPontI18n.getLang() : 'my';
            const baseProducts = IS_PROMO_PAGE
                ? (shopData.products || []).filter(p => Boolean(p.isOnPromotion))
                : (shopData.products || []);
            const cats = [
                { id: 'All', labelEn: 'All Bags', labelMm: 'အားလုံး' },
                ...(shopData.categories || []).filter(c => c.id !== 'All')
            ];

            listEl.innerHTML = cats.map(c => {
                const count = c.id === 'All'
                    ? baseProducts.length
                    : baseProducts.filter(p => p.category.toLowerCase() === c.id.toLowerCase()).length;
                const isActive = activeCategory.toLowerCase() === c.id.toLowerCase();
                const labelText = lang === 'en' ? c.labelEn : (c.labelMm || c.labelEn);
                const subText = (lang === 'my' && c.labelMm && c.labelEn && c.labelMm !== c.labelEn)
                    ? `<span class="text-[10px] opacity-70 truncate block">${escapeHtml(c.labelEn)}</span>`
                    : '';
                return `
                    <button type="button" onclick="selectMenuCategory('${escapeHtml(c.id)}')" class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-left text-xs font-bold transition cursor-pointer ${isActive ? 'bg-amber-600 text-white shadow-xs' : 'bg-stone-50 hover:bg-stone-100 text-stone-800 border border-stone-200/70'}">
                        <div class="min-w-0">
                            <span class="block truncate">${escapeHtml(labelText)}</span>
                            ${subText}
                        </div>
                        <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full shrink-0 ${isActive ? 'bg-white/20 text-white' : 'bg-stone-200/80 text-stone-700'}">${count}</span>
                    </button>
                `;
            }).join('');
        }

        function selectMenuCategory(catId) {
            closeMenuCategoriesDropdown();
            closeCkMegaMenu();
            toggleSideMenu(false);
            if (IS_PROMO_PAGE) {
                activeCategory = catId;
                renderCategories();
                renderMenuCategories();
                renderSideMenuCategories();
                renderCkMenus();
                renderProducts();
                scrollToSectionSmooth('catalogSection');
                return;
            }
            activeCategory = catId;
            activeMenuKey = 'catalog';
            updateHeroMenuActiveState();
            renderCategories();
            renderMenuCategories();
            renderSideMenuCategories();
            renderCkMenus();
            renderProducts();
            scrollToSectionSmooth('catalogSection');
        }

        function navigateHeroMenu(target) {
            closeMenuCategoriesDropdown();
            closeCkMegaMenu();
            if (target === 'branches') {
                activeMenuKey = 'branches';
                updateHeroMenuActiveState();
                scrollToSectionSmooth('shopFooter');
                return;
            }
            if (IS_PROMO_PAGE) {
                if (target === 'catalog') window.location.href = 'index.php#catalogSection';
                else if (target === 'bestSellers') window.location.href = 'index.php#bestSellersSection';
                else if (target === 'announcements') window.location.href = 'index.php#announcementsSection';
                else if (target === 'tiktok') window.location.href = 'index.php#tiktokSection';
                return;
            }
            activeMenuKey = target;
            updateHeroMenuActiveState();
            if (target === 'catalog') {
                activeCategory = 'All';
                renderCategories();
                renderMenuCategories();
                renderSideMenuCategories();
                renderCkMenus();
                renderProducts();
                scrollToSectionSmooth('catalogSection');
            } else if (target === 'bestSellers') {
                scrollToSectionSmooth('bestSellersSection');
            } else if (target === 'announcements') {
                scrollToSectionSmooth('announcementsSection');
            } else if (target === 'tiktok') {
                scrollToSectionSmooth('tiktokSection');
            }
        }

        // Handle Search Input
        function handleSearch(val) {
            searchQuery = val.trim().toLowerCase();
            renderProducts();
        }

        function safeParseJsonArray(raw, fallback = []) {
            if (!raw) return fallback;
            try {
                const parsed = JSON.parse(raw);
                return Array.isArray(parsed) ? parsed : fallback;
            } catch (e) {
                return fallback;
            }
        }

        function getPrimaryShopPhone() {
            const s = shopData.settings || {};
            const phones = safeParseJsonArray(s.contact_phones, []);
            if (phones.length > 0 && phones[0].number) return phones[0].number;
            return s.phone_1 || '09-963000502';
        }

        function normalizeViberNumber(rawNum) {
            let cleaned = String(rawNum || '').trim().replace(/[\s\-()]/g, '');
            if (!cleaned) return '';
            if (cleaned.startsWith('09')) {
                cleaned = '+959' + cleaned.slice(2);
            } else if (cleaned.startsWith('959')) {
                cleaned = '+' + cleaned;
            }
            return cleaned;
        }

        function normalizeSocialUrl(platform, rawUrl) {
            const val = String(rawUrl || '').trim();
            if (!val) return '#';
            if (/^https?:\/\//i.test(val) || val.startsWith('viber://') || val.startsWith('tg://')) return val;
            const clean = val.replace(/^@/, '');
            if (platform === 'Telegram') return 'https://t.me/' + clean;
            if (platform === 'TikTok') return 'https://www.tiktok.com/@' + clean;
            if (platform === 'Viber') return 'viber://chat?number=' + encodeURIComponent(normalizeViberNumber(val));
            if (platform === 'Messenger') return 'https://m.me/' + clean;
            if (platform === 'Line') return 'https://line.me/ti/p/~' + clean;
            return 'https://' + val;
        }

        function applyDynamicContactsAndSocials(s) {
            const phones = safeParseJsonArray(s.contact_phones, []);
            const finalPhones = phones.length > 0 ? phones : [
                ...(s.phone_1 ? [{ label: '', number: s.phone_1 }] : []),
                ...(s.phone_2 ? [{ label: '', number: s.phone_2 }] : [])
            ];

            if (finalPhones.length > 0) {
                const primary = finalPhones[0].number;
                const phoneEl = document.getElementById('topPhoneText');
                const phoneLink = document.getElementById('topPhoneLink');
                const sidePhoneLink = document.getElementById('sideMenuPhoneLink');
                if (phoneEl) phoneEl.innerText = primary;
                if (phoneLink) phoneLink.href = 'tel:' + primary.replace(/[^0-9+]/g, '');
                if (sidePhoneLink) {
                    sidePhoneLink.innerText = primary;
                    sidePhoneLink.href = 'tel:' + primary.replace(/[^0-9+]/g, '');
                }

                const footerPhones = document.getElementById('footerPhonesList');
                if (footerPhones) {
                    footerPhones.innerHTML = finalPhones.map((ph, idx) => {
                        const cleanTel = String(ph.number || '').replace(/[^0-9+]/g, '');
                        const labelHtml = ph.label ? `<span class="text-stone-400 font-normal">(${escapeHtml(ph.label)})</span> ` : '';
                        return `<a href="tel:${escapeHtml(cleanTel)}" class="block ${idx === 0 ? 'text-amber-400 font-bold' : 'text-stone-300'} hover:text-white hover:underline">📞 ${labelHtml}${escapeHtml(ph.number)}</a>`;
                    }).join('');
                }
            }

            const socials = safeParseJsonArray(s.social_links, []);
            const socialSection = document.getElementById('footerSocialLinksSection');
            const socialBox = document.getElementById('footerSocialLinks');
            if (socialSection && socialBox) {
                if (socials.length === 0) {
                    socialSection.classList.add('hidden');
                } else {
                    socialSection.classList.remove('hidden');
                    const styleMap = {
                        Facebook: 'bg-blue-600/20 text-blue-300 border-blue-500/40 hover:bg-blue-600 hover:text-white',
                        TikTok: 'bg-pink-600/20 text-pink-300 border-pink-500/40 hover:bg-pink-600 hover:text-white',
                        Viber: 'bg-purple-600/20 text-purple-300 border-purple-500/40 hover:bg-purple-600 hover:text-white',
                        Telegram: 'bg-sky-600/20 text-sky-300 border-sky-500/40 hover:bg-sky-600 hover:text-white',
                        Messenger: 'bg-indigo-600/20 text-indigo-300 border-indigo-500/40 hover:bg-indigo-600 hover:text-white',
                        Instagram: 'bg-rose-600/20 text-rose-300 border-rose-500/40 hover:bg-rose-600 hover:text-white',
                        YouTube: 'bg-red-600/20 text-red-300 border-red-500/40 hover:bg-red-600 hover:text-white'
                    };
                    socialBox.innerHTML = socials.map(item => {
                        const cls = styleMap[item.platform] || 'bg-stone-800 text-stone-200 border-stone-700 hover:bg-stone-700';
                        const href = sanitizeSafeUrl(normalizeSocialUrl(item.platform, item.url));
                        const txt = item.label ? `${item.platform}: ${item.label}` : item.platform;
                        return `<a href="${escapeHtml(href)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-bold transition ${cls}">${escapeHtml(txt)}</a>`;
                    }).join('');
                }
            }

            // Update TikTok profile follow CTA if configured
            const tiktokAccount = socials.find(item => item.platform === 'TikTok' && item.url);
            const ttFollowBtn = document.getElementById('tiktokProfileFollowBtn');
            if (ttFollowBtn) {
                if (tiktokAccount) {
                    ttFollowBtn.href = normalizeSocialUrl('TikTok', tiktokAccount.url);
                    ttFollowBtn.classList.remove('hidden');
                } else {
                    ttFollowBtn.classList.add('hidden');
                }
            }

            renderSocialContactBox(s);
        }

        function toggleSocialContactPopup(forceState) {
            const popup = document.getElementById('socialContactPopup');
            const btn = document.getElementById('socialContactToggleBtn');
            if (!popup) return;
            const isHidden = popup.classList.contains('hidden');
            const shouldOpen = typeof forceState === 'boolean' ? forceState : isHidden;
            if (shouldOpen) {
                popup.classList.remove('hidden');
                popup.classList.add('flex');
                if (btn) btn.setAttribute('aria-expanded', 'true');
            } else {
                popup.classList.add('hidden');
                popup.classList.remove('flex');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            }
        }

        function copyViberNumber(num, btnEl) {
            const text = String(num || '').trim();
            if (!text) return;
            const onDone = () => {
                if (!btnEl) return;
                const orig = btnEl.innerHTML;
                btnEl.innerHTML = '✓ Copied';
                btnEl.classList.add('bg-emerald-600', 'text-white', 'border-emerald-600');
                setTimeout(() => {
                    btnEl.innerHTML = orig;
                    btnEl.classList.remove('bg-emerald-600', 'text-white', 'border-emerald-600');
                }, 1500);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(onDone).catch(() => {});
            } else {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); onDone(); } catch (e) {}
                document.body.removeChild(ta);
            }
        }

        function getSocialPlatformMeta(platform) {
            const map = {
                Facebook: { bg: 'bg-blue-50 hover:bg-blue-100/80 border-blue-200 text-blue-900', badge: 'bg-blue-600 text-white', abbr: 'f' },
                Messenger: { bg: 'bg-indigo-50 hover:bg-indigo-100/80 border-indigo-200 text-indigo-900', badge: 'bg-gradient-to-tr from-blue-600 to-purple-600 text-white', abbr: 'M' },
                Viber: { bg: 'bg-purple-50 hover:bg-purple-100/80 border-purple-200 text-purple-900', badge: 'bg-purple-600 text-white', abbr: 'V' },
                Telegram: { bg: 'bg-sky-50 hover:bg-sky-100/80 border-sky-200 text-sky-900', badge: 'bg-sky-500 text-white', abbr: '✈' },
                TikTok: { bg: 'bg-pink-50 hover:bg-pink-100/80 border-pink-200 text-stone-900', badge: 'bg-stone-900 text-white', abbr: '♪' },
                Instagram: { bg: 'bg-rose-50 hover:bg-rose-100/80 border-rose-200 text-rose-900', badge: 'bg-gradient-to-tr from-amber-500 via-rose-500 to-purple-600 text-white', abbr: 'IG' },
                YouTube: { bg: 'bg-red-50 hover:bg-red-100/80 border-red-200 text-red-900', badge: 'bg-red-600 text-white', abbr: '▶' },
                Line: { bg: 'bg-emerald-50 hover:bg-emerald-100/80 border-emerald-200 text-emerald-900', badge: 'bg-emerald-500 text-white', abbr: 'L' },
                Website: { bg: 'bg-amber-50 hover:bg-amber-100/80 border-amber-200 text-amber-950', badge: 'bg-amber-600 text-white', abbr: '🌐' }
            };
            return map[platform] || { bg: 'bg-stone-50 hover:bg-stone-100 border-stone-200 text-stone-900', badge: 'bg-stone-700 text-white', abbr: '🔗' };
        }

        function getSocialSvgIcon(platform) {
            const svgs = {
                Facebook: '<svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M22 12c0-5.52-4.48-10-10-10S2 6.48 2 12c0 4.99 3.66 9.13 8.44 9.88v-6.99H7.9V12h2.54V9.8c0-2.51 1.49-3.89 3.78-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.77l-.44 2.89h-2.33v6.99C18.34 21.13 22 16.99 22 12z"/></svg>',
                Messenger: '<svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.14 2 11.25c0 2.91 1.45 5.51 3.73 7.21V22l3.42-1.88c.91.25 1.87.39 2.85.39 5.52 0 10-4.14 10-9.25S17.52 2 12 2zm1 12.46l-2.55-2.72-4.97 2.72 5.47-5.81 2.61 2.72 4.91-2.72-5.47 5.81z"/></svg>',
                Viber: '<svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M19.8 4.2C17.9 2.5 15.2 1.8 12 1.8c-3.3 0-6.1.8-8.1 2.4C2 5.7 1.2 7.9 1.2 10.6c0 2.5.9 4.7 2.7 6.3l-.3 3.7c0 .4.4.7.8.5l3.5-1.9c1.3.4 2.7.6 4.1.6 3.3 0 6.1-.8 8.1-2.4 1.9-1.5 2.7-3.7 2.7-6.4 0-2.8-1-5.1-3-6.8zm-3.1 10.6c-.4.9-1.4 1.5-2.3 1.5-.6 0-1.7-.3-3.5-1.3-2.3-1.2-4-3.1-4.8-5.1-.4-.9-.3-1.8.4-2.4.4-.4.9-.6 1.4-.5.4 0 .7.3.9.7l.7 1.5c.2.4.1.8-.2 1.1l-.5.5c.5.9 1.3 1.7 2.3 2.2l.5-.5c.3-.3.7-.4 1.1-.2l1.5.7c.4.2.7.5.7.9.1.4 0 .7-.2.9z"/></svg>',
                Telegram: '<svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M9.78 18.65l.28-4.23 7.68-6.92c.34-.31-.07-.46-.52-.19L7.74 13.3 3.64 12c-.88-.25-.89-.86.2-1.3l15.97-6.16c.73-.33 1.43.18 1.15 1.3l-2.72 12.81c-.19.91-.74 1.13-1.5.71L12.6 16.3l-1.99 1.93c-.23.23-.42.42-.83.42z"/></svg>',
                TikTok: '<svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1V9.01a6.33 6.33 0 0 0-.79-.05 6.34 6.34 0 0 0-6.34 6.34 6.34 6.34 0 0 0 6.34 6.34 6.34 6.34 0 0 0 6.33-6.34V8.69a8.18 8.18 0 0 0 4.78 1.52V6.75a4.85 4.85 0 0 1-1.01-.06z"/></svg>',
                Instagram: '<svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M7.8 2h8.4C19.4 2 22 4.6 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8C4.6 22 2 19.4 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2zm-.2 2A3.6 3.6 0 0 0 4 7.6v8.8C4 18.39 5.61 20 7.6 20h8.8a3.6 3.6 0 0 0 3.6-3.6V7.6C20 5.61 18.39 4 16.4 4H7.6zm9.65 1.5a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5zM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/></svg>',
                YouTube: '<svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M23.5 6.19a3.02 3.02 0 0 0-2.12-2.14C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.38.55A3.02 3.02 0 0 0 .5 6.19C0 8.07 0 12 0 12s0 3.93.5 5.81a3.02 3.02 0 0 0 2.12 2.14c1.88.55 9.38.55 9.38.55s7.5 0 9.38-.55a3.02 3.02 0 0 0 2.12-2.14C24 15.93 24 12 24 12s0-3.93-.5-5.81zM9.54 15.57V8.43L15.82 12l-6.28 3.57z"/></svg>',
                Line: '<svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386a.63.63 0 0 1-.63-.629V8.108a.63.63 0 0 1 .63-.63h2.386c.349 0 .63.285.63.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016a.63.63 0 0 1-.63.631.63.63 0 0 1-.51-.262l-2.417-3.32v2.952a.63.63 0 0 1-1.26 0V8.108a.63.63 0 0 1 .63-.63c.2 0 .388.096.507.258l2.42 3.322V8.108a.63.63 0 0 1 1.26 0v4.771zm-5.741 0a.63.63 0 0 1-1.26 0V8.108a.63.63 0 0 1 1.26 0v4.771zm-2.466.631H4.917a.63.63 0 0 1-.63-.631V8.108a.63.63 0 0 1 1.26 0v4.141h1.756c.348 0 .63.283.63.631zM12 1C5.373 1 0 5.182 0 10.334c0 4.614 4.243 8.48 9.97 9.211.388.084.916.256 1.049.588.12.301.078.773.039 1.077l-.17 1.022c-.051.302-.24 1.183 1.036.645 1.277-.538 6.891-4.058 9.403-6.946C23.09 14.01 24 12.268 24 10.334 24 5.182 18.627 1 12 1z"/></svg>',
                Website: '<svg class="w-4 h-4 fill-none stroke-current stroke-2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>'
            };
            return svgs[platform] || svgs.Website;
        }

        function renderCatalogSocialBar(vibers, boxLinks, enabled) {
            const bar = document.getElementById('catalogSocialIconsBar');
            const list = document.getElementById('catalogSocialIconsList');
            if (!bar || !list) return;
            if (!enabled || (vibers.length === 0 && boxLinks.length === 0)) {
                bar.classList.add('hidden');
                list.innerHTML = '';
                return;
            }
            const itemsHtml = [];
            vibers.forEach(v => {
                const href = sanitizeSafeUrl('viber://chat?number=' + encodeURIComponent(normalizeViberNumber(v.number)));
                const titleTxt = v.label || 'Viber';
                itemsHtml.push(`
                    <a href="${escapeHtml(href)}" title="${escapeHtml(titleTxt + ': ' + v.number)}" class="group rounded-2xl bg-white hover:bg-purple-50/90 border border-purple-200/90 p-2.5 sm:p-3 flex items-center gap-2.5 shadow-2xs hover:shadow-md hover:-translate-y-0.5 transition-all min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-purple-600 text-white flex items-center justify-center shrink-0 shadow-xs group-hover:scale-105 transition">${getSocialSvgIcon('Viber')}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-extrabold text-purple-950 truncate">${escapeHtml(titleTxt)}</p>
                            <p class="text-[11px] font-mono font-semibold text-purple-700 truncate">${escapeHtml(v.number)}</p>
                        </div>
                        <span class="text-xs font-bold text-purple-400 group-hover:text-purple-700 shrink-0">↗</span>
                    </a>
                `);
            });
            boxLinks.forEach(item => {
                const meta = getSocialPlatformMeta(item.platform);
                const href = sanitizeSafeUrl(normalizeSocialUrl(item.platform, item.url));
                const titleTxt = item.label || item.platform;
                itemsHtml.push(`
                    <a href="${escapeHtml(href)}" target="_blank" rel="noopener noreferrer" title="${escapeHtml(titleTxt)}" class="group rounded-2xl border p-2.5 sm:p-3 flex items-center gap-2.5 shadow-2xs hover:shadow-md hover:-translate-y-0.5 transition-all min-w-0 ${meta.bg}">
                        <span class="w-9 h-9 rounded-xl ${meta.badge} flex items-center justify-center shrink-0 shadow-xs group-hover:scale-105 transition">${getSocialSvgIcon(item.platform)}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-extrabold truncate">${escapeHtml(titleTxt)}</p>
                            <p class="text-[11px] opacity-75 truncate">${escapeHtml(item.platform)}</p>
                        </div>
                        <span class="text-xs font-bold opacity-50 group-hover:opacity-100 shrink-0">↗</span>
                    </a>
                `);
            });
            list.innerHTML = itemsHtml.join('');
            bar.classList.remove('hidden');
        }

        function renderSocialContactBox(s) {
            const btn = document.getElementById('socialContactToggleBtn');
            const popup = document.getElementById('socialContactPopup');
            const titleEl = document.getElementById('socialContactBoxTitle');
            const subEl = document.getElementById('socialContactBoxSubtitle');
            const viberWrap = document.getElementById('socialContactViberSection');
            const viberList = document.getElementById('socialContactViberList');
            const linksWrap = document.getElementById('socialContactLinksSection');
            const linksList = document.getElementById('socialContactLinksList');
            const phoneWrap = document.getElementById('socialContactPhoneFooter');
            if (!btn || !popup) return;

            if (s.social_box_enabled === '0') {
                btn.classList.add('hidden');
                toggleSocialContactPopup(false);
                renderCatalogSocialBar([], [], false);
                return;
            }

            let vibers = safeParseJsonArray(s.social_box_vibers, []).filter(v => v && v.number);
            let boxLinks = safeParseJsonArray(s.social_box_links, []).filter(l => l && l.url);

            // Fallback to footer social_links if Social Media BOX has not been populated yet
            if (vibers.length === 0 && boxLinks.length === 0) {
                const fallbackSocials = safeParseJsonArray(s.social_links, []).filter(item => item && item.url);
                fallbackSocials.forEach(item => {
                    if (item.platform === 'Viber') {
                        vibers.push({ label: item.label || 'Viber', number: item.url });
                    } else {
                        boxLinks.push(item);
                    }
                });
            }

            if (vibers.length === 0 && boxLinks.length === 0) {
                btn.classList.add('hidden');
                toggleSocialContactPopup(false);
                renderCatalogSocialBar([], [], false);
                return;
            }

            renderCatalogSocialBar(vibers, boxLinks, true);

            btn.classList.remove('hidden');
            if (titleEl) titleEl.innerText = s.social_box_title || 'ဆက်သွယ်ရန် • Contact Box';
            if (subEl) subEl.innerText = s.social_box_subtitle || 'Viber နှင့် Social Media များမှ တိုက်ရိုက် ဆက်သွယ်နိုင်ပါသည်';

            if (viberWrap && viberList) {
                if (vibers.length === 0) {
                    viberWrap.classList.add('hidden');
                } else {
                    viberWrap.classList.remove('hidden');
                    viberList.innerHTML = vibers.map(v => {
                        const viberHref = sanitizeSafeUrl('viber://chat?number=' + encodeURIComponent(normalizeViberNumber(v.number)));
                        const safeNum = escapeHtml(v.number);
                        const safeLabel = escapeHtml(v.label || 'Viber');
                        return `
                            <div class="bg-purple-50/80 border border-purple-200 rounded-2xl p-2.5 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-8 h-8 rounded-xl bg-purple-600 text-white font-extrabold text-xs flex items-center justify-center shrink-0 shadow-xs">V</span>
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-bold text-purple-950 truncate">${safeLabel}</p>
                                        <p class="text-xs font-mono font-bold text-purple-700 truncate">${safeNum}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button type="button" onclick="copyViberNumber('${safeNum}', this)" class="px-2 py-1.5 rounded-lg bg-white hover:bg-purple-100 text-purple-800 border border-purple-200 text-[10px] font-bold transition">Copy</button>
                                    <a href="${escapeHtml(viberHref)}" class="px-2.5 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white text-[10px] font-bold shadow-xs transition">Chat</a>
                                </div>
                            </div>
                        `;
                    }).join('');
                }
            }

            if (linksWrap && linksList) {
                if (boxLinks.length === 0) {
                    linksWrap.classList.add('hidden');
                } else {
                    linksWrap.classList.remove('hidden');
                    linksList.innerHTML = boxLinks.map(item => {
                        const meta = getSocialPlatformMeta(item.platform);
                        const href = sanitizeSafeUrl(normalizeSocialUrl(item.platform, item.url));
                        const displayTitle = item.label ? item.label : item.platform;
                        return `
                            <a href="${escapeHtml(href)}" target="_blank" rel="noopener noreferrer" class="rounded-2xl p-2.5 border flex items-center justify-between gap-2.5 transition hover:scale-[1.01] ${meta.bg}">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-8 h-8 rounded-xl ${meta.badge} font-extrabold text-xs flex items-center justify-center shrink-0 shadow-xs">${meta.abbr}</span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold truncate">${escapeHtml(displayTitle)}</p>
                                        <p class="text-[10px] opacity-75 truncate">${escapeHtml(item.platform)}</p>
                                    </div>
                                </div>
                                <span class="text-xs font-bold opacity-70 shrink-0">↗</span>
                            </a>
                        `;
                    }).join('');
                }
            }

            if (phoneWrap) {
                const primaryPhone = getPrimaryShopPhone();
                const cleanTel = String(primaryPhone || '').replace(/[^0-9+]/g, '');
                if (primaryPhone && cleanTel) {
                    phoneWrap.classList.remove('hidden');
                    phoneWrap.innerHTML = `<a href="tel:${escapeHtml(cleanTel)}" class="w-full flex items-center justify-center gap-1.5 py-2 rounded-xl bg-stone-100 hover:bg-amber-50 text-stone-800 hover:text-amber-800 border border-stone-200 text-[11px] font-bold transition">📞 ဖုန်းခေါ်ဆိုရန်: ${escapeHtml(primaryPhone)}</a>`;
                } else {
                    phoneWrap.classList.add('hidden');
                }
            }
        }

        document.addEventListener('click', function(e) {
            const popup = document.getElementById('socialContactPopup');
            const btn = document.getElementById('socialContactToggleBtn');
            if (!popup || popup.classList.contains('hidden')) return;
            if (!popup.contains(e.target) && (!btn || !btn.contains(e.target))) {
                toggleSocialContactPopup(false);
            }
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') toggleSocialContactPopup(false);
        });

        function extractTiktokVideoId(url) {
            const match = String(url || '').match(/\/video\/(\d+)/);
            return match ? match[1] : null;
        }

        function renderTiktokVideos() {
            const section = document.getElementById('tiktokSection');
            const grid = document.getElementById('tiktokVideosGrid');
            const ttMenuBtn = document.getElementById('heroMenuTiktokBtn');
            const ckTtBtn = document.getElementById('ckHeaderTiktokBtn');
            const sideTtBtn = document.getElementById('sideMenuTiktokBtn');
            if (!section || !grid) return;

            const s = shopData.settings || {};
            if (s.tiktok_enabled === '0') {
                section.classList.add('hidden');
                if (ttMenuBtn) ttMenuBtn.classList.add('hidden');
                if (ckTtBtn) ckTtBtn.classList.add('hidden');
                if (sideTtBtn) sideTtBtn.classList.add('hidden');
                return;
            }
            const videos = safeParseJsonArray(s.tiktok_videos, []).filter(v => v && v.url);
            if (videos.length === 0) {
                section.classList.add('hidden');
                if (ttMenuBtn) ttMenuBtn.classList.add('hidden');
                if (ckTtBtn) ckTtBtn.classList.add('hidden');
                if (sideTtBtn) sideTtBtn.classList.add('hidden');
                return;
            }

            section.classList.remove('hidden');
            if (ttMenuBtn) ttMenuBtn.classList.remove('hidden');
            if (ckTtBtn) ckTtBtn.classList.remove('hidden');
            if (sideTtBtn) sideTtBtn.classList.remove('hidden');
            grid.innerHTML = videos.map(v => {
                const videoId = extractTiktokVideoId(v.url);
                if (videoId) {
                    const playerUrl = `https://www.tiktok.com/player/v1/${escapeHtml(videoId)}?autoplay=1&muted=1&loop=1`;
                    return `
                        <div class="bg-white rounded-3xl border border-stone-200 overflow-hidden shadow-xs hover:shadow-lg transition flex flex-col">
                            <div class="relative w-full h-[360px] bg-stone-950">
                                <iframe src="${playerUrl}" class="w-full h-full border-0" allow="autoplay; encrypted-media; fullscreen" allowfullscreen loading="lazy"></iframe>
                            </div>
                            <div class="p-3 flex items-center justify-between gap-2 border-t border-stone-100">
                                <span class="text-xs font-bold text-stone-800 truncate">${escapeHtml(v.title || 'Pont Pont TikTok')}</span>
                                <a href="${escapeHtml(v.url)}" target="_blank" rel="noopener" class="text-[11px] font-bold text-pink-600 hover:underline whitespace-nowrap">TikTok ↗</a>
                            </div>
                        </div>
                    `;
                }
                return `
                    <a href="${escapeHtml(v.url)}" target="_blank" rel="noopener" class="bg-gradient-to-br from-stone-900 via-stone-800 to-pink-950 text-white rounded-3xl p-6 flex flex-col items-center justify-center text-center gap-3 h-[360px] shadow-md hover:shadow-xl transition group">
                        <div class="w-14 h-14 rounded-2xl bg-pink-600/25 border border-pink-400/40 flex items-center justify-center group-hover:scale-110 transition">
                            <i data-lucide="play" class="w-7 h-7 text-pink-300"></i>
                        </div>
                        <p class="font-extrabold text-sm line-clamp-2">${escapeHtml(v.title || t('tiktok.watchDefault'))}</p>
                        <span class="text-xs text-pink-300 font-semibold">${escapeHtml(t('tiktok.openBtn'))}</span>
                    </a>
                `;
            }).join('');
            lucide.createIcons();
            syncAppleRevealAnimations(isAppleRevealTheme(shopData.theme));
        }

        function getLocalizedCategoryLabel(catId) {
            const cat = (shopData.categories || []).find(c => String(c.id).toLowerCase() === String(catId || '').toLowerCase());
            const lang = window.pontPontI18n ? window.pontPontI18n.getLang() : 'my';
            if (cat) {
                return lang === 'en' ? (cat.labelEn || cat.id) : (cat.labelMm || cat.labelEn || cat.id);
            }
            return catId || '';
        }

        function isWholeProductOutOfStock(p) {
            if (!p) return false;
            if (Boolean(p.outOfStock)) return true;
            const cols = Array.isArray(p.colors) ? p.colors : [];
            return cols.length > 0 && cols.every(c => Boolean(c && c.outOfStock));
        }

        function isProductColorOutOfStock(p, colorName) {
            if (!p) return false;
            if (isWholeProductOutOfStock(p)) return true;
            const cols = Array.isArray(p.colors) ? p.colors : [];
            if (!cols.length || !colorName) return false;
            const target = String(colorName).trim().toLowerCase();
            const matched = cols.find(c => String(c.name || '').trim().toLowerCase() === target);
            return Boolean(matched && matched.outOfStock);
        }

        function getFirstAvailableColor(p) {
            const cols = (p && Array.isArray(p.colors)) ? p.colors : [];
            if (!cols.length) return null;
            return cols.find(c => !c.outOfStock) || cols[0];
        }

        function buildProductCard(p, options = {}) {
            const card = document.createElement('div');
            card.className = 'group bg-white rounded-3xl border border-stone-200/80 overflow-hidden shadow-xs hover:shadow-xl transition-all duration-300 flex flex-col justify-between';

            const lang = window.pontPontI18n ? window.pontPontI18n.getLang() : 'my';
            const colorsArr = Array.isArray(p.colors) ? p.colors : [];
            const defaultColorObj = getFirstAvailableColor(p);
            const defaultColorIdx = defaultColorObj ? Math.max(0, colorsArr.indexOf(defaultColorObj)) : 0;
            if (defaultColorObj) {
                card.dataset.activeColor = defaultColorObj.name;
            }

            const colorsDots = colorsArr.map((c, idx) => {
                const cOut = Boolean(p.outOfStock || c.outOfStock);
                const isActive = idx === defaultColorIdx;
                const borderCls = isActive
                    ? (cOut ? 'border-red-600 ring-2 ring-red-400/50' : 'border-amber-600 ring-2 ring-amber-400/50')
                    : (cOut ? 'border-red-300 opacity-50' : 'border-stone-300');
                return `<button type="button" onclick="previewProductCardColor(event, this, '${escapeHtml(p.id)}', ${idx})" class="relative w-4 h-4 sm:w-5 sm:h-5 rounded-full border ${borderCls} inline-block transition hover:scale-110" style="background-color: ${escapeHtml(c.hex)};" title="${escapeHtml(c.name)}${cOut ? ' (Out of Stock)' : ''}">${cOut ? '<span class="absolute inset-0 flex items-center justify-center"><span class="w-full h-[1.5px] bg-red-600 rotate-45 block"></span></span>' : ''}</button>`;
            }).join('');

            const isOutOfStock = isProductColorOutOfStock(p, defaultColorObj ? defaultColorObj.name : null);
            const initialImg = (defaultColorObj && defaultColorObj.image) ? defaultColorObj.image : p.image;
            const initialCode = (defaultColorObj && defaultColorObj.code) ? defaultColorObj.code : p.productCode;
            const hasDiscount = p.originalPrice && p.originalPrice > p.price;
            const discountPct = hasDiscount ? Math.round(((p.originalPrice - p.price) / p.originalPrice) * 100) : 0;
            const rankTag = options.rankLabel
                ? `<span class="absolute top-3 left-3 bg-gradient-to-r from-amber-500 to-orange-500 text-stone-950 font-black text-[10px] px-2.5 py-1 rounded-full shadow-md uppercase tracking-wider">${escapeHtml(options.rankLabel)}</span>`
                : (discountPct > 0 && IS_PROMO_PAGE
                    ? `<span class="absolute top-3 left-3 bg-rose-600 text-white font-black text-[10px] px-2.5 py-1 rounded-full shadow-md uppercase tracking-wider">-${discountPct}% OFF</span>`
                    : (p.badge ? `<span class="absolute top-3 left-3 bg-amber-500 text-stone-950 font-black text-[10px] px-2.5 py-1 rounded-full shadow-md uppercase tracking-wider">${escapeHtml(p.badge)}</span>` : ''));

            const subTitle = lang === 'en'
                ? (p.descriptionEn && p.descriptionEn.trim() ? p.descriptionEn.trim() : getLocalizedCategoryLabel(p.category))
                : p.nameMm;
            const hoverVideoUrl = p.hoverVideo ? String(p.hoverVideo).trim() : '';

            card.innerHTML = `
                <div>
                    <!-- Image Container -->
                    <div class="card-media-box relative h-80 sm:h-[340px] lg:h-[380px] xl:h-[400px] w-full bg-stone-50 overflow-hidden cursor-pointer flex items-center justify-center" onclick="openProductModal('${escapeHtml(p.id)}', this.closest('.group')?.dataset?.activeColor || null)">
                        <img src="${escapeHtml(initialImg)}" alt="${escapeHtml(p.nameEn)}${p.nameMm ? ' - ' + escapeHtml(p.nameMm) : ''}" loading="lazy" class="card-main-img w-full h-full object-contain p-2 group-hover:scale-105 transition duration-500 ${isOutOfStock ? 'opacity-65 grayscale-[25%]' : ''}">
                        ${hoverVideoUrl ? `<video class="card-hover-video absolute inset-0 w-full h-full object-contain p-2 bg-stone-50 opacity-0 pointer-events-none transition-opacity duration-300" muted loop playsinline preload="none" data-hover-video-src="${escapeHtml(hoverVideoUrl)}"></video>` : ''}
                        ${rankTag}
                        <span class="card-oos-badge ${isOutOfStock ? '' : 'hidden'} absolute top-3 right-3 bg-red-600 text-white font-black text-[10px] px-2.5 py-1 rounded-full shadow-md uppercase tracking-wider">${escapeHtml(t('product.outOfStock'))}</span>
                        ${hoverVideoUrl ? `
                            <button type="button" onclick="toggleCardHoverVideo(event, this)" class="card-video-badge absolute bottom-3 left-3 z-10 bg-stone-900/80 hover:bg-stone-900 text-white backdrop-blur-xs px-2.5 py-1 rounded-full text-[10px] sm:text-xs font-bold flex items-center gap-1 shadow-md transition">
                                <i data-lucide="play-circle" class="w-3.5 h-3.5 text-amber-400"></i>
                                <span class="card-video-badge-text">Video</span>
                            </button>
                        ` : ''}
                        <div class="absolute bottom-3 right-3 bg-white/90 backdrop-blur-xs px-2.5 py-1 rounded-lg text-[10px] sm:text-xs font-bold text-stone-800 flex items-center gap-1 shadow-xs">
                            <i data-lucide="star" class="w-3 h-3 sm:w-3.5 sm:h-3.5 text-amber-500 fill-amber-500"></i> ${p.rating} (${p.reviewsCount})
                        </div>
                    </div>

                    <!-- Content -->
                    <div class="p-4 sm:p-5 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5">${colorsDots}</div>
                            ${options.showSalesCount && p.salesCount > 0 ? `<span class="text-[10px] sm:text-xs font-bold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-full">🔥 ${escapeHtml(t('best.soldCount', { count: p.salesCount }))}</span>` : ''}
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                ${initialCode ? `<span class="card-product-code text-[10px] sm:text-[11px] font-mono font-bold text-stone-700 bg-stone-100 px-1.5 py-0.5 rounded flex-shrink-0">${escapeHtml(initialCode)}</span>` : ''}
                                <h3 class="font-extrabold text-stone-900 text-base sm:text-lg line-clamp-1 group-hover:text-amber-700 transition cursor-pointer" onclick="openProductModal('${escapeHtml(p.id)}', this.closest('.group')?.dataset?.activeColor || null)">${escapeHtml(p.nameEn)}</h3>
                            </div>
                            <p class="text-xs sm:text-sm text-stone-500 line-clamp-1 font-medium mt-0.5">${escapeHtml(subTitle)}</p>
                        </div>

                        <div class="pt-1">
                            <div class="flex items-baseline gap-2 flex-wrap">
                                <span class="text-lg sm:text-xl font-black text-amber-900">${p.price.toLocaleString()} Ks</span>
                                ${p.originalPrice ? `<span class="text-xs sm:text-sm text-stone-400 line-through">${p.originalPrice.toLocaleString()} Ks</span>` : ''}
                            </div>
                            ${p.wholesalePrice ? `
                                <div class="text-[11px] sm:text-xs font-extrabold text-purple-700 bg-purple-50 px-2.5 py-1 rounded-md inline-block mt-1.5">
                                    ${escapeHtml(t('product.wholesaleBadge', { price: p.wholesalePrice.toLocaleString() }))}
                                </div>
                            ` : ''}
                        </div>
                    </div>
                </div>

                <!-- Footer Action -->
                <div class="card-footer-action p-4 sm:p-5 pt-0">
                    ${isOutOfStock ? `
                        <button disabled class="w-full py-3 px-4 rounded-xl bg-stone-200 text-stone-500 text-xs sm:text-sm font-bold flex items-center justify-center gap-2 cursor-not-allowed">
                            <i data-lucide="ban" class="w-4 h-4"></i>
                            <span class="truncate">${escapeHtml(t('product.outOfStock'))}</span>
                        </button>
                    ` : `
                    <button onclick="quickAddToCart('${escapeHtml(p.id)}', this)" class="w-full py-3 px-4 rounded-xl bg-stone-900 hover:bg-black text-white text-xs sm:text-sm font-bold transition flex items-center justify-center gap-2 shadow-xs">
                            <i data-lucide="shopping-bag" class="w-4 h-4 text-amber-400 shrink-0"></i>
                            <span class="truncate">${escapeHtml(t('product.addToCart'))}</span>
                        </button>
                    `}
                </div>
            `;
            if (hoverVideoUrl) {
                bindCardHoverVideoEvents(card);
            }
            return card;
        }

        function playCardHoverVideo(card) {
            if (!card) return;
            const vid = card.querySelector('.card-hover-video');
            if (!vid) return;
            const src = vid.dataset.hoverVideoSrc;
            if (src && !vid.getAttribute('src')) {
                vid.src = src;
            }
            vid.classList.remove('opacity-0');
            vid.classList.add('opacity-100');
            const badgeText = card.querySelector('.card-video-badge-text');
            if (badgeText) badgeText.innerText = 'Playing';
            const playPromise = vid.play();
            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(() => {});
            }
        }

        function stopCardHoverVideo(card) {
            if (!card) return;
            const vid = card.querySelector('.card-hover-video');
            if (!vid) return;
            vid.classList.remove('opacity-100');
            vid.classList.add('opacity-0');
            vid.pause();
            try {
                vid.currentTime = 0;
            } catch (e) {}
            const badgeText = card.querySelector('.card-video-badge-text');
            if (badgeText) badgeText.innerText = 'Video';
        }

        function toggleCardHoverVideo(ev, btnEl) {
            if (ev) ev.stopPropagation();
            const card = btnEl ? btnEl.closest('.group') : null;
            const vid = card ? card.querySelector('.card-hover-video') : null;
            if (!card || !vid) return;
            if (vid.classList.contains('opacity-100') && !vid.paused) {
                stopCardHoverVideo(card);
            } else {
                playCardHoverVideo(card);
            }
        }

        function bindCardHoverVideoEvents(card) {
            const mediaBox = card.querySelector('.card-media-box');
            if (!mediaBox) return;

            card.addEventListener('pointerenter', (e) => {
                if (e.pointerType === 'mouse' || !e.pointerType) {
                    playCardHoverVideo(card);
                }
            });
            card.addEventListener('pointerleave', (e) => {
                if (e.pointerType === 'mouse' || !e.pointerType) {
                    stopCardHoverVideo(card);
                }
            });

            // Touch-and-hold preview support on mobile/tablet
            let touchTimer = null;
            mediaBox.addEventListener('touchstart', () => {
                touchTimer = setTimeout(() => {
                    playCardHoverVideo(card);
                }, 260);
            }, { passive: true });
            const cancelTouchTimer = () => {
                if (touchTimer) {
                    clearTimeout(touchTimer);
                    touchTimer = null;
                }
            };
            mediaBox.addEventListener('touchmove', cancelTouchTimer, { passive: true });
            mediaBox.addEventListener('touchend', cancelTouchTimer, { passive: true });
            mediaBox.addEventListener('touchcancel', cancelTouchTimer, { passive: true });
        }

        function buildCompactShowcaseCard(p, options = {}) {
            const card = document.createElement('div');
            card.className = 'group bg-white rounded-2xl border border-stone-200/80 p-3.5 shadow-xs hover:shadow-md hover:border-amber-300 transition flex items-center gap-3.5';
            const lang = window.pontPontI18n ? window.pontPontI18n.getLang() : 'my';
            const subTitle = lang === 'en' ? getLocalizedCategoryLabel(p.category) : p.nameMm;
            const tagHtml = options.tagText
                ? `<span class="absolute top-1.5 left-1.5 ${options.tagClass || 'bg-amber-500 text-stone-950'} font-black text-[9px] px-1.5 py-0.5 rounded-full leading-none shadow-xs">${escapeHtml(options.tagText)}</span>`
                : '';
            const isOutOfStock = isWholeProductOutOfStock(p);
            const hoverVideoUrl = p.hoverVideo ? String(p.hoverVideo).trim() : '';
            card.innerHTML = `
                <div class="card-media-box relative w-24 h-24 sm:w-28 sm:h-28 rounded-xl bg-stone-50 overflow-hidden flex-shrink-0 cursor-pointer flex items-center justify-center" onclick="openProductModal('${escapeHtml(p.id)}')">
                    <img src="${escapeHtml(p.image)}" alt="${escapeHtml(p.nameEn)}" class="w-full h-full object-contain p-1 group-hover:scale-105 transition duration-300 ${isOutOfStock ? 'opacity-65 grayscale-[25%]' : ''}">
                    ${hoverVideoUrl ? `<video class="card-hover-video absolute inset-0 w-full h-full object-contain p-1 bg-stone-50 opacity-0 pointer-events-none transition-opacity duration-300" muted loop playsinline preload="none" data-hover-video-src="${escapeHtml(hoverVideoUrl)}"></video>` : ''}
                    ${tagHtml}
                    ${hoverVideoUrl ? `<span class="absolute bottom-1 right-1 bg-stone-900/80 text-white text-[9px] font-bold px-1.5 py-0.5 rounded-full leading-none">▶</span>` : ''}
                </div>
                <div class="flex-1 min-w-0 cursor-pointer" onclick="openProductModal('${escapeHtml(p.id)}')">
                    <h3 class="font-extrabold text-stone-900 text-xs sm:text-sm truncate group-hover:text-amber-700 transition">${escapeHtml(p.nameEn)}</h3>
                    <p class="text-[11px] sm:text-xs text-stone-500 truncate mt-0.5">${escapeHtml(subTitle)}</p>
                    <div class="flex items-center gap-1.5 mt-1.5 flex-wrap">
                        <span class="text-sm sm:text-base font-black text-amber-900">${p.price.toLocaleString()} Ks</span>
                        ${options.showOriginal && p.originalPrice ? `<span class="text-[11px] text-stone-400 line-through">${p.originalPrice.toLocaleString()} Ks</span>` : ''}
                        ${options.extraPill || ''}
                    </div>
                </div>
                ${isOutOfStock
                    ? `<span class="text-[10px] font-bold text-red-600 bg-red-50 px-2 py-1 rounded-lg flex-shrink-0">Out</span>`
                    : `<button type="button" onclick="quickAddToCart('${escapeHtml(p.id)}')" title="${escapeHtml(t('product.addToCart'))}" class="w-9 h-9 rounded-xl bg-stone-900 hover:bg-black text-amber-400 flex items-center justify-center flex-shrink-0 transition shadow-xs">
                        <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                    </button>`
                }
            `;
            if (hoverVideoUrl) {
                bindCardHoverVideoEvents(card);
            }
            return card;
        }

        let bestSellerSlideIndex = 0;
        let bestSellerTotalItems = 0;
        let bestSellerAutoTimer = null;

        function getBestSellerVisibleCount() {
            if (window.innerWidth >= 1280) return 4;
            if (window.innerWidth >= 1024) return 3;
            if (window.innerWidth >= 640) return 2;
            return 1;
        }

        function updateBestSellerSlidePosition() {
            const track = document.getElementById('bestSellersTrack');
            const dotsEl = document.getElementById('bestSellersDots');
            const navControls = document.getElementById('bestSellersNavControls');
            if (!track) return;

            const visible = getBestSellerVisibleCount();
            const maxIdx = Math.max(0, bestSellerTotalItems - visible);
            if (bestSellerSlideIndex > maxIdx) bestSellerSlideIndex = 0;
            if (bestSellerSlideIndex < 0) bestSellerSlideIndex = maxIdx;

            const stepPct = 100 / visible;
            track.style.transform = `translateX(-${bestSellerSlideIndex * stepPct}%)`;

            if (navControls) {
                if (maxIdx === 0) navControls.classList.add('hidden');
                else navControls.classList.remove('hidden');
            }

            if (dotsEl) {
                if (maxIdx <= 0) {
                    dotsEl.innerHTML = '';
                } else {
                    const totalPositions = maxIdx + 1;
                    dotsEl.innerHTML = Array.from({ length: totalPositions }, (_, idx) => {
                        const active = idx === bestSellerSlideIndex;
                        return `<button type="button" onclick="goToBestSellerSlide(${idx})" aria-label="Slide ${idx + 1}" class="h-1.5 rounded-full transition-all ${active ? 'w-5 bg-amber-600' : 'w-1.5 bg-stone-300 hover:bg-amber-400'}"></button>`;
                    }).join('');
                }
            }
        }

        function nextBestSellerSlide() {
            const visible = getBestSellerVisibleCount();
            const maxIdx = Math.max(0, bestSellerTotalItems - visible);
            if (maxIdx === 0) return;
            bestSellerSlideIndex = (bestSellerSlideIndex >= maxIdx) ? 0 : bestSellerSlideIndex + 1;
            updateBestSellerSlidePosition();
        }

        function prevBestSellerSlide() {
            const visible = getBestSellerVisibleCount();
            const maxIdx = Math.max(0, bestSellerTotalItems - visible);
            if (maxIdx === 0) return;
            bestSellerSlideIndex = (bestSellerSlideIndex <= 0) ? maxIdx : bestSellerSlideIndex - 1;
            updateBestSellerSlidePosition();
        }

        function goToBestSellerSlide(idx) {
            bestSellerSlideIndex = idx;
            updateBestSellerSlidePosition();
            startBestSellerAutoSlide();
        }

        function pauseBestSellerAutoSlide() {
            if (bestSellerAutoTimer) {
                clearInterval(bestSellerAutoTimer);
                bestSellerAutoTimer = null;
            }
        }

        function startBestSellerAutoSlide() {
            pauseBestSellerAutoSlide();
            const visible = getBestSellerVisibleCount();
            if (bestSellerTotalItems > visible) {
                bestSellerAutoTimer = setInterval(nextBestSellerSlide, 4000);
            }
        }

        window.addEventListener('resize', () => {
            if (bestSellerTotalItems > 0) {
                updateBestSellerSlidePosition();
            }
        });

        function renderBestSellers() {
            const section = document.getElementById('bestSellersSection');
            const track = document.getElementById('bestSellersTrack');
            if (!section || !track) return;

            const products = [...(shopData.products || [])].filter(p => !p.outOfStock);
            if (products.length === 0) {
                section.classList.add('hidden');
                pauseBestSellerAutoSlide();
                return;
            }

            const ranked = products.sort((a, b) => {
                const salesDiff = (b.salesCount || 0) - (a.salesCount || 0);
                if (salesDiff !== 0) return salesDiff;
                const aBest = (a.badge || '').toLowerCase() === 'best seller' ? 1 : 0;
                const bBest = (b.badge || '').toLowerCase() === 'best seller' ? 1 : 0;
                if (bBest !== aBest) return bBest - aBest;
                return (b.reviewsCount || 0) - (a.reviewsCount || 0);
            }).slice(0, 10);

            bestSellerTotalItems = ranked.length;
            bestSellerSlideIndex = 0;

            section.classList.remove('hidden');
            track.innerHTML = '';
            ranked.forEach((p, idx) => {
                const slide = document.createElement('div');
                slide.className = 'w-full sm:w-1/2 lg:w-1/3 xl:w-1/4 flex-shrink-0 px-2';
                slide.appendChild(buildCompactShowcaseCard(p, {
                    tagText: `#${idx + 1}`,
                    tagClass: 'bg-amber-500 text-stone-950',
                    showOriginal: true,
                    extraPill: p.salesCount > 0 ? `<span class="text-[10px] font-bold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded">${escapeHtml(t('best.soldCount', { count: p.salesCount }))}</span>` : ''
                }));
                track.appendChild(slide);
            });

            updateBestSellerSlidePosition();
            startBestSellerAutoSlide();
            lucide.createIcons();
            syncAppleRevealAnimations(isAppleRevealTheme(shopData.theme));
        }

        function renderHomePromotions() {
            const section = document.getElementById('homePromotionsSection');
            const grid = document.getElementById('homePromotionsGrid');
            if (!section || !grid) return;

            const promoAll = [...(shopData.products || [])].filter(p => Boolean(p.isOnPromotion));
            const inStockFirst = [
                ...promoAll.filter(p => !p.outOfStock),
                ...promoAll.filter(p => p.outOfStock)
            ].slice(0, 4);

            if (inStockFirst.length === 0) {
                section.classList.add('hidden');
                return;
            }

            section.classList.remove('hidden');
            grid.innerHTML = '';
            inStockFirst.forEach(p => {
                const hasDisc = p.originalPrice && p.originalPrice > p.price;
                const pct = hasDisc ? Math.round(((p.originalPrice - p.price) / p.originalPrice) * 100) : 0;
                grid.appendChild(buildCompactShowcaseCard(p, {
                    tagText: pct > 0 ? `-${pct}%` : 'PROMO',
                    tagClass: 'bg-rose-600 text-white',
                    showOriginal: true
                }));
            });
            lucide.createIcons();
            syncAppleRevealAnimations(isAppleRevealTheme(shopData.theme));
        }

        function renderPromoCouponsBar() {
            const bar = document.getElementById('promoActiveCouponsBar');
            if (!bar) return;
            const activeCoupons = (shopData.coupons || []).filter(c => c.isActive);
            if (activeCoupons.length === 0) {
                bar.innerHTML = '';
                return;
            }
            bar.innerHTML = activeCoupons.map(c => {
                const disc = c.discountType === 'percent' ? `${c.discountValue}% OFF` : `${Number(c.discountValue).toLocaleString()} Ks OFF`;
                return `
                    <button type="button" onclick="navigator.clipboard && navigator.clipboard.writeText('${escapeHtml(c.code)}'); alert(t('cart.couponCopyAlert', { code: '${escapeHtml(c.code)}' }));" class="inline-flex items-center gap-2 bg-white/15 hover:bg-white/25 border border-amber-300/40 px-3 py-1.5 rounded-xl text-xs font-bold text-amber-200 transition" title="Copy coupon code">
                        <span class="bg-amber-400 text-stone-950 px-2 py-0.5 rounded font-mono font-black">${escapeHtml(c.code)}</span>
                        <span>${escapeHtml(disc)}</span>
                    </button>
                `;
            }).join('');
        }

        // Render Products Grid
        function renderProducts() {
            const container = document.getElementById('productsGrid');
            const empty = document.getElementById('emptyState');
            const sortBy = document.getElementById('sortBy').value;

            let filtered = [...(shopData.products || [])];
            if (IS_PROMO_PAGE) {
                filtered = filtered.filter(p => Boolean(p.isOnPromotion));
            }

            // Filter by Category
            if (activeCategory !== 'All') {
                filtered = filtered.filter(p => p.category.toLowerCase() === activeCategory.toLowerCase());
            }

            // Filter by Search Query
            if (searchQuery) {
                filtered = filtered.filter(p =>
                    p.nameEn.toLowerCase().includes(searchQuery) ||
                    p.nameMm.toLowerCase().includes(searchQuery) ||
                    p.descriptionMm.toLowerCase().includes(searchQuery) ||
                    p.category.toLowerCase().includes(searchQuery) ||
                    (p.productCode && p.productCode.toLowerCase().includes(searchQuery)) ||
                    (Array.isArray(p.colors) && p.colors.some(c => c.code && c.code.toLowerCase().includes(searchQuery))) ||
                    (p.badge && p.badge.toLowerCase().includes(searchQuery))
                );
            }

            // Sort
            if (sortBy === 'price-asc') {
                filtered.sort((a, b) => a.price - b.price);
            } else if (sortBy === 'price-desc') {
                filtered.sort((a, b) => b.price - a.price);
            } else if (sortBy === 'rating') {
                filtered.sort((a, b) => b.rating - a.rating);
            }

            container.innerHTML = '';
            if (filtered.length === 0) {
                empty.classList.remove('hidden');
                return;
            } else {
                empty.classList.add('hidden');
            }

            filtered.forEach(p => {
                container.appendChild(buildProductCard(p));
            });

            lucide.createIcons();
            syncAppleRevealAnimations(isAppleRevealTheme(shopData.theme));
        }

        function previewProductCardColor(ev, btnEl, productId, colorIdx) {
            if (ev) ev.stopPropagation();
            const p = (shopData.products || []).find(item => item.id === productId);
            if (!p || !Array.isArray(p.colors) || !p.colors[colorIdx]) return;
            const c = p.colors[colorIdx];
            const card = btnEl.closest('.group');
            if (!card) return;
            stopCardHoverVideo(card);
            card.dataset.activeColor = c.name;
            const colorOos = isProductColorOutOfStock(p, c.name);

            const imgEl = card.querySelector('.card-main-img');
            if (imgEl) {
                if (c.image) imgEl.src = c.image;
                imgEl.classList.toggle('opacity-65', colorOos);
                imgEl.classList.toggle('grayscale-[25%]', colorOos);
            }
            const oosBadge = card.querySelector('.card-oos-badge');
            if (oosBadge) {
                oosBadge.classList.toggle('hidden', !colorOos);
            }
            const codeEl = card.querySelector('.card-product-code');
            if (codeEl && (c.code || p.productCode)) {
                codeEl.innerText = c.code || p.productCode;
            }
            const footerAction = card.querySelector('.card-footer-action');
            if (footerAction) {
                footerAction.innerHTML = colorOos
                    ? `<button disabled class="w-full py-3 px-4 rounded-xl bg-stone-200 text-stone-500 text-xs sm:text-sm font-bold flex items-center justify-center gap-2 cursor-not-allowed">
                            <i data-lucide="ban" class="w-4 h-4"></i>
                            <span class="truncate">${escapeHtml(t('product.outOfStock'))}</span>
                       </button>`
                    : `<button onclick="quickAddToCart('${escapeHtml(p.id)}', this)" class="w-full py-3 px-4 rounded-xl bg-stone-900 hover:bg-black text-white text-xs sm:text-sm font-bold transition flex items-center justify-center gap-2 shadow-xs">
                            <i data-lucide="shopping-bag" class="w-4 h-4 text-amber-400 shrink-0"></i>
                            <span class="truncate">${escapeHtml(t('product.addToCart'))}</span>
                       </button>`;
                if (window.lucide) lucide.createIcons();
            }

            const siblings = btnEl.parentElement ? Array.from(btnEl.parentElement.querySelectorAll('button')) : [];
            siblings.forEach((b, i) => {
                const sibColor = p.colors[i];
                const sibOut = Boolean(p.outOfStock || (sibColor && sibColor.outOfStock));
                const ringCls = (i === colorIdx)
                    ? (sibOut ? 'border-red-600 ring-2 ring-red-400/50' : 'border-amber-600 ring-2 ring-amber-400/50')
                    : (sibOut ? 'border-red-300 opacity-50' : 'border-stone-300');
                b.className = `relative w-4 h-4 sm:w-5 sm:h-5 rounded-full border ${ringCls} inline-block transition hover:scale-110`;
            });
        }

        // Open Product Detail Modal
        function openProductModal(productId, initialColorName = null, showVideoFirst = false) {
            const p = shopData.products.find(item => item.id === productId);
            if (!p) return;
            selectedProductForModal = p;
            const colorsArr = Array.isArray(p.colors) ? p.colors : [];
            const matchedInitial = initialColorName ? colorsArr.find(c => c.name === initialColorName) : null;
            const activeColorObj = matchedInitial || getFirstAvailableColor(p) || colorsArr[0] || null;
            selectedColorForModal = activeColorObj ? activeColorObj.name : 'Default';

            const modalImg = document.getElementById('modalProductImage');
            modalImg.src = (activeColorObj && activeColorObj.image) ? activeColorObj.image : p.image;
            modalImg.alt = `${p.nameEn}${p.nameMm ? ' - ' + p.nameMm : ''}`;

            const modalVid = document.getElementById('modalProductVideo');
            const modalToggleBtn = document.getElementById('modalMediaToggleBtn');
            const modalToggleTxt = document.getElementById('modalMediaToggleText');
            const openWithVideo = Boolean(showVideoFirst && p.hoverVideo);
            if (modalVid) {
                modalVid.pause();
                if (p.hoverVideo) {
                    modalVid.src = p.hoverVideo;
                } else {
                    modalVid.removeAttribute('src');
                    modalVid.load();
                }
                modalVid.classList.toggle('hidden', !openWithVideo);
                if (openWithVideo) {
                    const vp = modalVid.play();
                    if (vp && typeof vp.catch === 'function') vp.catch(() => {});
                }
            }
            modalImg.classList.toggle('hidden', openWithVideo);
            if (modalToggleBtn) {
                modalToggleBtn.classList.toggle('hidden', !p.hoverVideo);
                if (modalToggleTxt) modalToggleTxt.innerText = openWithVideo ? '📷 ဓာတ်ပုံ ကြည့်မည်' : '🎬 ဗီဒီယို ကြည့်မည်';
            }
            document.getElementById('modalProductBadge').innerText = p.badge || 'Popular';
            document.getElementById('modalProductBadge').style.display = p.badge ? 'inline-block' : 'none';
            document.getElementById('modalProductCategory').innerText = p.category;
            const modalCodeEl = document.getElementById('modalProductCode');
            const activeCode = (activeColorObj && activeColorObj.code) ? activeColorObj.code : p.productCode;
            if (modalCodeEl) {
                if (activeCode) {
                    modalCodeEl.innerText = 'ID: ' + activeCode;
                    modalCodeEl.classList.remove('hidden');
                } else {
                    modalCodeEl.innerText = '';
                    modalCodeEl.classList.add('hidden');
                }
            }
            const lang = window.pontPontI18n ? window.pontPontI18n.getLang() : 'my';
            document.getElementById('modalProductNameEn').innerText = p.nameEn;
            const modalNameMmEl = document.getElementById('modalProductNameMm');
            if (modalNameMmEl) {
                modalNameMmEl.innerText = p.nameMm || '';
                modalNameMmEl.classList.toggle('hidden', lang === 'en' && !p.nameMm);
            }
            document.getElementById('modalProductPrice').innerText = p.price.toLocaleString() + ' Ks';
            document.getElementById('modalProductOriginalPrice').innerText = p.originalPrice ? (p.originalPrice.toLocaleString() + ' Ks') : '';
            document.getElementById('modalProductMaterial').innerText = p.material;
            document.getElementById('modalProductDimensions').innerText = p.dimensions;
            const modalStockEl = document.getElementById('modalProductStock');
            const addBtn = document.getElementById('modalAddToCartBtn');
            const buyBtn = document.getElementById('modalBuyNowBtn');
            const isActiveColorOut = isProductColorOutOfStock(p, selectedColorForModal);
            const isWholeOut = isWholeProductOutOfStock(p);
            if (isActiveColorOut) {
                modalStockEl.innerText = isWholeOut
                    ? t('product.outOfStockModal')
                    : `${t('product.outOfStockModal')} (${selectedColorForModal})`;
                modalStockEl.className = 'font-bold text-red-600';
                if (addBtn) {
                    addBtn.disabled = true;
                    addBtn.className = 'flex-1 bg-stone-200 text-stone-500 font-bold py-3 px-4 rounded-xl text-xs flex items-center justify-center gap-2 cursor-not-allowed';
                    addBtn.innerHTML = `<i data-lucide="ban" class="w-4 h-4"></i><span>${escapeHtml(t('product.outOfStockBtn'))}</span>`;
                }
                if (buyBtn) {
                    buyBtn.disabled = true;
                    buyBtn.className = 'px-5 bg-stone-200 text-stone-400 font-bold py-3 rounded-xl text-xs cursor-not-allowed';
                    buyBtn.innerText = t('product.buyNow');
                }
            } else {
                modalStockEl.innerText = t('product.inStockModal');
                modalStockEl.className = 'font-bold text-emerald-600';
                if (addBtn) {
                    addBtn.disabled = false;
                    addBtn.className = 'flex-1 bg-amber-600 hover:bg-amber-700 text-white font-bold py-3 px-4 rounded-xl text-xs transition shadow-md shadow-amber-600/20 flex items-center justify-center gap-2';
                    addBtn.innerHTML = `<i data-lucide="shopping-cart" class="w-4 h-4"></i><span>${escapeHtml(t('product.addToCart'))}</span>`;
                }
                if (buyBtn) {
                    buyBtn.disabled = false;
                    buyBtn.className = 'px-5 bg-stone-900 hover:bg-black text-white font-bold py-3 rounded-xl text-xs transition';
                    buyBtn.innerText = t('product.buyNow');
                }
            }
            document.getElementById('modalProductDescMm').innerText = (lang === 'en' && p.descriptionEn && p.descriptionEn.trim())
                ? p.descriptionEn
                : (p.descriptionMm || p.descriptionEn || '');
            document.getElementById('selectedColorName').innerText = selectedColorForModal;

            if (p.wholesalePrice) {
                document.getElementById('modalWholesalePriceBox').style.display = 'flex';
                document.getElementById('modalWholesalePriceText').innerText = t('product.wholesaleModal', { price: p.wholesalePrice.toLocaleString() });
            } else {
                document.getElementById('modalWholesalePriceBox').style.display = 'none';
            }

            // Colors List
            const colorsList = document.getElementById('modalColorsList');
            colorsList.innerHTML = '';
            (p.colors || []).forEach(c => {
                const btn = document.createElement('button');
                btn.type = 'button';
                const isSelected = c.name === selectedColorForModal;
                const isColorOut = Boolean(p.outOfStock || c.outOfStock);
                btn.className = `flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-semibold transition ${
                    isSelected
                        ? (isColorOut ? 'border-red-500 bg-red-50 text-red-900 ring-2 ring-red-400/30' : 'border-amber-600 bg-amber-50 text-amber-950 ring-2 ring-amber-600/20')
                        : (isColorOut ? 'border-red-200 bg-red-50/40 text-stone-500 opacity-75 hover:opacity-100' : 'border-stone-300 bg-white hover:border-stone-400 text-stone-700')
                }`;
                const imgThumb = c.image
                    ? `<img src="${escapeHtml(c.image)}" alt="${escapeHtml(c.name)}" class="w-5 h-5 rounded-md object-cover border border-black/15 ${isColorOut ? 'grayscale opacity-65' : ''}"><span class="w-2.5 h-2.5 rounded-full border border-black/20" style="background-color:${escapeHtml(c.hex)}"></span>`
                    : `<span class="w-3.5 h-3.5 rounded-full border border-black/20" style="background-color:${escapeHtml(c.hex)}"></span>`;
                const outTag = isColorOut ? `<span class="text-[10px] font-black text-red-600 bg-red-100 px-1.5 py-0.5 rounded">Out</span>` : '';
                btn.innerHTML = `${imgThumb} <span class="${isColorOut ? 'line-through' : ''}">${escapeHtml(c.name)}</span> ${outTag}`;
                btn.onclick = () => {
                    openProductModal(productId, c.name);
                };
                colorsList.appendChild(btn);
            });

            document.getElementById('productModal').classList.remove('hidden');
            const shopTitleName = (shopData.settings && shopData.settings.shop_name) ? shopData.settings.shop_name : 'Pont Pont Handbag Shop';
            document.title = `${p.nameEn}${p.nameMm ? ' (' + p.nameMm + ')' : ''} | ${shopTitleName}`;
            if (!IS_PROMO_PAGE && window.history && typeof window.history.replaceState === 'function') {
                const nextUrl = new URL(window.location.href);
                nextUrl.searchParams.set('product', p.id);
                window.history.replaceState({}, '', nextUrl.toString());
            }
            lucide.createIcons();
        }

        function toggleModalProductMedia() {
            const modalImg = document.getElementById('modalProductImage');
            const modalVid = document.getElementById('modalProductVideo');
            const modalToggleTxt = document.getElementById('modalMediaToggleText');
            if (!modalImg || !modalVid) return;
            const showingVideo = !modalVid.classList.contains('hidden');
            if (showingVideo) {
                modalVid.pause();
                modalVid.classList.add('hidden');
                modalImg.classList.remove('hidden');
                if (modalToggleTxt) modalToggleTxt.innerText = '🎬 ဗီဒီယို ကြည့်မည်';
            } else {
                modalImg.classList.add('hidden');
                modalVid.classList.remove('hidden');
                const p = modalVid.play();
                if (p && typeof p.catch === 'function') p.catch(() => {});
                if (modalToggleTxt) modalToggleTxt.innerText = '📷 ဓာတ်ပုံ ကြည့်မည်';
            }
        }

        function closeProductModal() {
            const modalVid = document.getElementById('modalProductVideo');
            if (modalVid) {
                modalVid.pause();
                modalVid.classList.add('hidden');
            }
            const modalImg = document.getElementById('modalProductImage');
            if (modalImg) modalImg.classList.remove('hidden');
            document.getElementById('productModal').classList.add('hidden');
            selectedProductForModal = null;
            document.title = defaultDocumentTitle;
            if (!IS_PROMO_PAGE && window.history && typeof window.history.replaceState === 'function') {
                const nextUrl = new URL(window.location.href);
                if (nextUrl.searchParams.has('product')) {
                    nextUrl.searchParams.delete('product');
                    window.history.replaceState({}, '', nextUrl.pathname + (nextUrl.search ? nextUrl.search : ''));
                }
            }
        }

        // Add to Cart
        function quickAddToCart(productId, btnEl = null) {
            const p = shopData.products.find(item => item.id === productId);
            if (!p) return;
            const card = btnEl ? btnEl.closest('.group') : null;
            const activeColor = card && card.dataset && card.dataset.activeColor ? card.dataset.activeColor : null;
            const fallbackColorObj = getFirstAvailableColor(p);
            const chosenColor = activeColor || (fallbackColorObj ? fallbackColorObj.name : 'Default');
            if (isProductColorOutOfStock(p, chosenColor)) {
                alert(`${p.nameMm || p.nameEn} (${chosenColor}) သည် လက်ရှိ ပစ္စည်းပြတ် (Out of Stock) ဖြစ်နေပါသည်`);
                return;
            }
            addToCart(p, chosenColor, 1);
            toggleCartDrawer(true);
        }

        function addModalProductToCart() {
            if (!selectedProductForModal || isProductColorOutOfStock(selectedProductForModal, selectedColorForModal)) return;
            addToCart(selectedProductForModal, selectedColorForModal, 1);
            closeProductModal();
            toggleCartDrawer(true);
        }

        function buyNowModalProduct() {
            if (!selectedProductForModal || isProductColorOutOfStock(selectedProductForModal, selectedColorForModal)) return;
            addToCart(selectedProductForModal, selectedColorForModal, 1);
            closeProductModal();
            toggleCartDrawer(true);
            proceedToCheckout();
        }

        function addToCart(product, color, qty) {
            const existing = cart.find(item => item.productId === product.id && item.selectedColor === color);
            if (existing) {
                existing.quantity += qty;
            } else {
                cart.push({
                    productId: product.id,
                    selectedColor: color,
                    quantity: qty
                });
            }
            saveCartToStorage();
            updateCartUI();
        }

        function updateCartQty(productId, color, delta) {
            const item = cart.find(i => i.productId === productId && i.selectedColor === color);
            if (!item) return;
            item.quantity += delta;
            if (item.quantity <= 0) {
                cart = cart.filter(i => !(i.productId === productId && i.selectedColor === color));
            }
            saveCartToStorage();
            updateCartUI();
        }

        function removeCartItem(productId, color) {
            cart = cart.filter(i => !(i.productId === productId && i.selectedColor === color));
            saveCartToStorage();
            updateCartUI();
        }

        function saveCartToStorage() {
            localStorage.setItem('pontpont_cart', JSON.stringify(cart));
        }

        function loadCartFromStorage() {
            try {
                const saved = localStorage.getItem('pontpont_cart');
                if (saved) cart = JSON.parse(saved);
            } catch {}
            updateCartUI();
        }

        // Update Cart Drawer UI
        function updateCartUI() {
            const totalCount = cart.reduce((sum, item) => sum + item.quantity, 0);
            document.getElementById('cartCountBadge').innerText = totalCount;

            const list = document.getElementById('cartItemList');
            list.innerHTML = '';

            let subtotal = 0;

            if (cart.length === 0) {
                list.innerHTML = `
                    <div class="text-center py-10 text-stone-400">
                        <i data-lucide="shopping-bag" class="w-12 h-12 mx-auto mb-2 opacity-50"></i>
                        <p class="text-xs font-semibold">${escapeHtml(t('cart.empty'))}</p>
                    </div>
                `;
                document.getElementById('cartNextBtn').disabled = true;
                document.getElementById('cartNextBtn').classList.add('opacity-50');
            } else {
                document.getElementById('cartNextBtn').disabled = false;
                document.getElementById('cartNextBtn').classList.remove('opacity-50');

                cart.forEach(item => {
                    const prod = shopData.products.find(p => p.id === item.productId);
                    if (!prod) return;
                    const itemTotal = prod.price * item.quantity;
                    subtotal += itemTotal;

                    const matchedColorObj = (prod.colors || []).find(c => c.name === item.selectedColor);
                    const cartThumb = (matchedColorObj && matchedColorObj.image) ? matchedColorObj.image : prod.image;
                    const row = document.createElement('div');
                    row.className = 'flex gap-3 p-3 rounded-2xl bg-stone-50 border border-stone-200/80 items-center';
                    row.innerHTML = `
                        <img src="${escapeHtml(cartThumb)}" class="w-14 h-14 object-cover rounded-xl border border-stone-200">
                        <div class="flex-1 min-w-0">
                            <h4 class="font-bold text-xs text-stone-900 truncate">${escapeHtml(prod.nameEn)}</h4>
                            <p class="text-[11px] text-stone-500">${escapeHtml(t('cart.colorLabel'))} ${escapeHtml(item.selectedColor)}</p>
                            <p class="text-xs font-extrabold text-amber-700">${prod.price.toLocaleString()} Ks</p>
                        </div>
                        <div class="flex items-center gap-1.5 bg-white border border-stone-200 rounded-xl px-2 py-1">
                            <button onclick="updateCartQty('${escapeHtml(item.productId)}', '${escapeHtml(item.selectedColor)}', -1)" class="text-stone-500 hover:text-stone-900 font-bold px-1 text-xs">-</button>
                            <span class="text-xs font-bold w-4 text-center">${item.quantity}</span>
                            <button onclick="updateCartQty('${escapeHtml(item.productId)}', '${escapeHtml(item.selectedColor)}', 1)" class="text-stone-500 hover:text-stone-900 font-bold px-1 text-xs">+</button>
                        </div>
                        <button onclick="removeCartItem('${escapeHtml(item.productId)}', '${escapeHtml(item.selectedColor)}')" class="text-stone-400 hover:text-red-600 p-1">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    `;
                    list.appendChild(row);
                });
            }

            let discount = 0;
            if (appliedCoupon) {
                if (appliedCoupon.discountType === 'percent') {
                    discount = Math.round(subtotal * (appliedCoupon.discountValue / 100));
                } else {
                    discount = Math.min(subtotal, appliedCoupon.discountAmount || appliedCoupon.discountValue);
                }
            } else if (appliedPromo) {
                discount = Math.round(subtotal * 0.1);
            }
            const total = Math.max(0, subtotal - discount);

            document.getElementById('cartSubtotalText').innerText = subtotal.toLocaleString() + ' Ks';
            document.getElementById('cartDiscountText').innerText = '-' + discount.toLocaleString() + ' Ks';
            document.getElementById('cartDiscountRow').style.display = (discount > 0) ? 'flex' : 'none';
            document.getElementById('cartTotalText').innerText = total.toLocaleString() + ' Ks';

            lucide.createIcons();
        }

        function handleSlipFileSelect(event) {
            const file = event.target.files[0];
            if (!file) {
                clearSlipFile();
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                alert(t('cart.slipTooLarge'));
                event.target.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = function(e) {
                selectedSlipBase64 = e.target.result;
                const previewImg = document.getElementById('slipPreviewImg');
                const previewBox = document.getElementById('slipPreviewContainer');
                if (previewImg && previewBox) {
                    previewImg.src = selectedSlipBase64;
                    previewBox.classList.remove('hidden');
                }
            };
            reader.readAsDataURL(file);
        }

        function clearSlipFile() {
            selectedSlipBase64 = null;
            const input = document.getElementById('orderSlipInput');
            if (input) input.value = '';
            const previewBox = document.getElementById('slipPreviewContainer');
            if (previewBox) previewBox.classList.add('hidden');
        }

        async function applyPromoCode() {
            const codeInput = document.getElementById('promoInput');
            const code = codeInput ? codeInput.value.trim().toUpperCase() : '';
            const msg = document.getElementById('promoMessage');
            if (!code) {
                appliedCoupon = null;
                appliedPromo = false;
                msg.classList.add('hidden');
                updateCartUI();
                return;
            }

            // Calculate current subtotal
            let subtotal = 0;
            cart.forEach(item => {
                const prod = shopData.products.find(p => p.id === item.productId);
                if (prod) subtotal += prod.price * item.quantity;
            });

            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'VALIDATE_COUPON', code: code, subtotal: subtotal })
                });
                const data = await res.json();
                if (data.ok && data.coupon) {
                    appliedCoupon = data.coupon;
                    appliedPromo = true;
                    const discountText = appliedCoupon.discountType === 'percent'
                        ? `${appliedCoupon.discountValue}%`
                        : `${appliedCoupon.discountAmount.toLocaleString()} Ks`;
                    msg.innerText = t('cart.promoSuccess', { discount: discountText });
                    msg.classList.remove('hidden', 'text-red-600');
                    msg.classList.add('text-emerald-600');
                } else {
                    appliedCoupon = null;
                    appliedPromo = false;
                    msg.innerText = `❌ ${data.error || t('cart.promoInvalid')}`;
                    msg.classList.remove('hidden', 'text-emerald-600');
                    msg.classList.add('text-red-600');
                }
            } catch (err) {
                appliedCoupon = null;
                appliedPromo = false;
                msg.innerText = t('cart.promoError');
                msg.classList.remove('hidden', 'text-emerald-600');
                msg.classList.add('text-red-600');
            }
            updateCartUI();
        }

        function toggleCartDrawer(open) {
            const drawer = document.getElementById('cartDrawer');
            if (open) {
                drawer.classList.remove('hidden');
                switchCartStep('items');
                updateCartUI();
            } else {
                drawer.classList.add('hidden');
            }
        }

        function switchCartStep(step) {
            document.getElementById('cartStepItems').classList.toggle('hidden', step !== 'items');
            document.getElementById('cartStepCheckout').classList.toggle('hidden', step !== 'checkout');
            document.getElementById('cartStepSuccess').classList.toggle('hidden', step !== 'success');

            document.getElementById('cartNextBtn').classList.toggle('hidden', step !== 'items');
            document.getElementById('cartSubmitBtn').classList.toggle('hidden', step !== 'checkout');
            document.getElementById('cartDrawerFooter').classList.toggle('hidden', step === 'success');

            if (step === 'checkout') {
                document.getElementById('cartDrawerTitle').innerText = t('cart.checkoutTitle');
                if (shopData.currentUser) {
                    document.getElementById('orderCustomerName').value = shopData.currentUser.name || '';
                    document.getElementById('orderPhone').value = shopData.currentUser.phone || '';
                    document.getElementById('orderAddress').value = shopData.currentUser.address || '';
                }
                renderCheckoutPaymentMethods();
            } else if (step === 'items') {
                document.getElementById('cartDrawerTitle').innerText = t('cart.title');
            }
        }

        function proceedToCheckout() {
            if (cart.length === 0) return;
            switchCartStep('checkout');
        }

        let activeCheckoutAccountNumber = '09963000502';

        function renderCheckoutPaymentMethods() {
            const container = document.getElementById('checkoutPaymentMethodsContainer');
            if (!container) return;
            container.innerHTML = '';

            const methods = (shopData.paymentMethods && shopData.paymentMethods.length > 0)
                ? shopData.paymentMethods.filter(m => m.isActive)
                : [
                    { id: 'pm-kpay', code: 'KPay', name: 'KBZPay', nameMm: 'KBZPay (ငွေလွှဲ)', type: 'transfer', accountNumber: '09963000502', accountName: 'Ma Pont Pont (မပုံ့)', instructions: 'KBZPay ဖြင့် ငွေလွှဲပြီးပါက ပြေစာ Screenshot တင်ပေးပါရန်', requiresSlip: true },
                    { id: 'pm-wave', code: 'WavePay', name: 'WavePay', nameMm: 'WavePay (ငွေလွှဲ)', type: 'transfer', accountNumber: '09963000502', accountName: 'Ma Pont Pont (မပုံ့)', instructions: 'WavePay ဖြင့် ငွေလွှဲပြီးပါက ပြေစာ Screenshot တင်ပေးပါရန်', requiresSlip: true },
                    { id: 'pm-cod', code: 'COD', name: 'Cash on Delivery', nameMm: 'အိမ်အရောက်ငွေချေ (COD)', type: 'cod', accountNumber: '', accountName: '', instructions: 'မန္တလေးမြို့တွင်း ပစ္စည်းရောက်မှ ငွေချေစနစ် ဖြစ်ပါသည်', requiresSlip: false }
                ];

            methods.forEach((pm, idx) => {
                const label = document.createElement('label');
                const isFirst = (idx === 0);
                label.className = `payment-card border border-stone-200 rounded-xl p-2.5 text-center cursor-pointer hover:border-amber-500 transition relative flex flex-col items-center justify-center text-xs ${isFirst ? 'border-amber-500 bg-amber-50/30' : ''}`;
                
                let textColor = 'text-stone-800';
                const codeUpper = (pm.code || '').toUpperCase();
                if (codeUpper.includes('KPAY') || codeUpper.includes('KBZ')) textColor = 'text-blue-700';
                else if (codeUpper.includes('WAVE')) textColor = 'text-amber-600';
                else if (codeUpper.includes('AYA')) textColor = 'text-red-700';
                else if (codeUpper.includes('CB')) textColor = 'text-sky-700';

                let subText = t('cart.paySubTransfer');
                if (pm.type === 'cod') subText = t('cart.paySubCod');
                else if (pm.type === 'banking') subText = t('cart.paySubBank');

                label.innerHTML = `
                    <input type="radio" name="paymentMethod" value="${escapeHtml(pm.code)}" data-pm-id="${escapeHtml(pm.id)}" ${isFirst ? 'checked' : ''} onchange="togglePaymentDetails()" class="hidden">
                    <div class="font-bold ${textColor}">${escapeHtml(pm.name || pm.code)}</div>
                    <div class="text-[10px] text-stone-500">${escapeHtml(subText)}</div>
                `;
                container.appendChild(label);
            });

            togglePaymentDetails();
        }

        function togglePaymentDetails() {
            const checkedRadio = document.querySelector('input[name="paymentMethod"]:checked');
            if (!checkedRadio) return;
            const selectedCode = checkedRadio.value;
            const pmId = checkedRadio.getAttribute('data-pm-id');
            const lang = window.pontPontI18n ? window.pontPontI18n.getLang() : 'my';

            // Update card styling
            document.querySelectorAll('#checkoutPaymentMethodsContainer .payment-card').forEach(card => {
                const radio = card.querySelector('input[type="radio"]');
                if (radio && radio.checked) {
                    card.classList.add('border-amber-500', 'bg-amber-50/30');
                    card.classList.remove('border-stone-200');
                } else {
                    card.classList.remove('border-amber-500', 'bg-amber-50/30');
                    card.classList.add('border-stone-200');
                }
            });

            // Find payment method object
            const methods = shopData.paymentMethods || [];
            const pm = methods.find(m => m.id === pmId || m.code === selectedCode) || {
                code: selectedCode,
                name: selectedCode,
                type: selectedCode === 'COD' ? 'cod' : 'transfer',
                accountNumber: '09963000502',
                accountName: 'Ma Pont Pont (ပုံ့ပုံ့ အိတ်ဆိုင် - မန္တလေး)',
                instructions: '',
                requiresSlip: selectedCode !== 'COD'
            };

            const box = document.getElementById('transferInfoBox');
            if (!box) return;

            if (pm.type === 'cod') {
                box.classList.remove('bg-blue-50', 'border-blue-200');
                box.classList.add('bg-stone-50', 'border-stone-200');
                document.getElementById('transferTitle').innerText = t('cart.codTitle');
                document.getElementById('transferPhoneDisplay').innerText = t('cart.codDesc');
                document.getElementById('btnCopyAccount').classList.add('hidden');
                document.getElementById('transferNameRow').classList.add('hidden');
                document.getElementById('transferTxRefRow').classList.add('hidden');
                document.getElementById('transferSlipRow').classList.add('hidden');
                document.getElementById('transferQrBox').classList.add('hidden');
                if (pm.instructions) {
                    document.getElementById('transferInstructions').innerText = pm.instructions;
                    document.getElementById('transferInstructions').classList.remove('hidden');
                } else {
                    document.getElementById('transferInstructions').classList.add('hidden');
                }
            } else {
                box.classList.add('bg-blue-50', 'border-blue-200');
                box.classList.remove('bg-stone-50', 'border-stone-200');
                const pmDisplayName = lang === 'en' ? (pm.name || pm.code) : (pm.nameMm || pm.name || pm.code);
                document.getElementById('transferTitle').innerText = t('cart.accountTitle', { name: pmDisplayName });
                activeCheckoutAccountNumber = pm.accountNumber || '';
                document.getElementById('transferPhoneDisplay').innerText = pm.accountNumber || '09-963000502';
                
                if (pm.accountNumber) {
                    document.getElementById('btnCopyAccount').classList.remove('hidden');
                } else {
                    document.getElementById('btnCopyAccount').classList.add('hidden');
                }

                if (pm.accountName) {
                    document.getElementById('transferNameDisplay').innerText = pm.accountName;
                    document.getElementById('transferNameRow').classList.remove('hidden');
                } else {
                    document.getElementById('transferNameRow').classList.add('hidden');
                }

                if (pm.instructions) {
                    document.getElementById('transferInstructions').innerText = pm.instructions;
                    document.getElementById('transferInstructions').classList.remove('hidden');
                } else {
                    document.getElementById('transferInstructions').classList.add('hidden');
                }

                // QR Code
                if (pm.qrCodeUrl) {
                    document.getElementById('transferQrImg').src = pm.qrCodeUrl;
                    document.getElementById('transferQrLink').href = pm.qrCodeUrl;
                    document.getElementById('transferQrBox').classList.remove('hidden');
                } else {
                    document.getElementById('transferQrBox').classList.add('hidden');
                }

                document.getElementById('transferTxRefRow').classList.remove('hidden');
                document.getElementById('transferSlipRow').classList.remove('hidden');

                const labelTx = document.getElementById('labelTxRef');
                if (labelTx) {
                    labelTx.innerText = pm.requiresSlip
                        ? t('cart.txRefRequired')
                        : t('cart.txRefOptional');
                }
            }
        }

        function copyAccountNo() {
            const acc = activeCheckoutAccountNumber || '09963000502';
            navigator.clipboard.writeText(acc);
            alert(t('cart.copyAccAlert', { acc }));
        }

        // Submit Order to API
        async function submitOrder() {
            const name = document.getElementById('orderCustomerName').value.trim();
            const phone = document.getElementById('orderPhone').value.trim();
            const city = document.getElementById('orderCity').value;
            const address = document.getElementById('orderAddress').value.trim();
            const note = document.getElementById('orderNote').value.trim();
            const checkedPaymentRadio = document.querySelector('input[name="paymentMethod"]:checked');
            const paymentMethod = checkedPaymentRadio ? checkedPaymentRadio.value : 'KPay';
            const pmId = checkedPaymentRadio ? checkedPaymentRadio.getAttribute('data-pm-id') : null;
            const txRef = document.getElementById('orderTxRef').value.trim();

            if (!name || !phone || !address) {
                alert(t('cart.validationMissing'));
                return;
            }

            // Find current payment method config
            const methods = shopData.paymentMethods || [];
            const currentPm = methods.find(m => m.id === pmId || m.code === paymentMethod) || {
                type: paymentMethod === 'COD' ? 'cod' : 'transfer',
                requiresSlip: paymentMethod !== 'COD'
            };

            if (currentPm.type !== 'cod' && currentPm.requiresSlip) {
                if (txRef.length < 4 && !selectedSlipBase64) {
                    alert(t('cart.validationSlip'));
                    return;
                }
            }

            // Upload slip if selected
            let uploadedSlipUrl = null;
            if (selectedSlipBase64 && paymentMethod !== 'COD') {
                try {
                    const slipRes = await fetch('api/shop.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'UPLOAD_SLIP', slip_data: selectedSlipBase64 })
                    });
                    const slipData = await slipRes.json();
                    if (slipData.ok && slipData.url) {
                        uploadedSlipUrl = slipData.url;
                    }
                } catch (e) {
                    console.error('Slip upload warning:', e);
                }
            }

            const items = cart.map(item => {
                const prod = shopData.products.find(p => p.id === item.productId);
                const matchedColorObj = (prod && Array.isArray(prod.colors)) ? prod.colors.find(c => c.name === item.selectedColor) : null;
                return {
                    productId: item.productId,
                    productCode: (matchedColorObj && matchedColorObj.code) ? matchedColorObj.code : (prod ? (prod.productCode || null) : null),
                    nameEn: prod ? prod.nameEn : '',
                    nameMm: prod ? prod.nameMm : '',
                    price: prod ? prod.price : 0,
                    quantity: item.quantity,
                    selectedColor: item.selectedColor,
                    image: (matchedColorObj && matchedColorObj.image) ? matchedColorObj.image : (prod ? prod.image : '')
                };
            });

            const orderPayload = {
                action: 'CREATE_ORDER',
                order: {
                    customerName: name,
                    phone: phone,
                    city: city,
                    address: address,
                    note: note,
                    paymentMethod: paymentMethod,
                    transactionRef: txRef,
                    paymentSlip: uploadedSlipUrl,
                    couponCode: appliedCoupon ? appliedCoupon.code : null,
                    items: items
                }
            };

            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(orderPayload)
                });
                const data = await res.json();
                if (data.ok && data.order) {
                    // Clear cart & slip
                    cart = [];
                    clearSlipFile();
                    appliedCoupon = null;
                    appliedPromo = false;
                    saveCartToStorage();
                    updateCartUI();

                    document.getElementById('successOrderId').innerText = data.order.id;
                    document.getElementById('successOrderTotal').innerText = data.order.total.toLocaleString() + ' Ks';
                    document.getElementById('successOrderPayment').innerText = data.order.paymentMethod;
                    switchCartStep('success');
                } else {
                    alert('Order Error: ' + (data.error || 'Server error'));
                }
            } catch (err) {
                alert(t('cart.networkError') + err);
            }
        }

        // ===================================================================
        // AUTH & USER LOGIC
        // ===================================================================
        function handleUserBtnClick() {
            if (shopData.currentUser) {
                window.location.href = 'profile.php';
            } else {
                openAuthModal();
            }
        }

        function openAuthModal() {
            document.getElementById('authModal').classList.remove('hidden');
            switchAuthTab('login');
        }

        function closeAuthModal() {
            document.getElementById('authModal').classList.add('hidden');
        }

        function switchAuthTab(tab) {
            document.getElementById('loginForm').classList.toggle('hidden', tab !== 'login');
            document.getElementById('registerForm').classList.toggle('hidden', tab !== 'register');
            document.getElementById('authTabLogin').className = tab === 'login' ? 'flex-1 pb-3 text-sm font-bold text-amber-600 border-b-2 border-amber-600 text-center' : 'flex-1 pb-3 text-sm font-bold text-stone-500 border-b-2 border-transparent text-center hover:text-stone-800';
            document.getElementById('authTabRegister').className = tab === 'register' ? 'flex-1 pb-3 text-sm font-bold text-amber-600 border-b-2 border-amber-600 text-center' : 'flex-1 pb-3 text-sm font-bold text-stone-500 border-b-2 border-transparent text-center hover:text-stone-800';
        }

        function fillDemo(email, pass) {
            document.getElementById('loginEmail').value = email;
            document.getElementById('loginPassword').value = pass;
        }

        async function handleLogin(e) {
            e.preventDefault();
            const email = document.getElementById('loginEmail').value.trim();
            const password = document.getElementById('loginPassword').value;

            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'LOGIN', email, password })
                });
                const data = await res.json();
                if (data.ok) {
                    shopData.currentUser = data.user;
                    closeAuthModal();
                    loadShopData();
                    alert(t('auth.loginSuccess', { name: data.user.name }));
                } else {
                    alert(data.error || t('auth.loginError'));
                }
            } catch (err) {
                alert('Error: ' + err);
            }
        }

        async function handleRegister(e) {
            e.preventDefault();
            const name = document.getElementById('regName').value.trim();
            const email = document.getElementById('regEmail').value.trim();
            const password = document.getElementById('regPassword').value;
            const phone = document.getElementById('regPhone').value.trim();
            const city = document.getElementById('regCity').value.trim();
            const address = document.getElementById('regAddress').value.trim();

            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'REGISTER', name, email, password, phone, city, address })
                });
                const data = await res.json();
                if (data.ok) {
                    shopData.currentUser = data.user;
                    closeAuthModal();
                    loadShopData();
                    alert(t('auth.regSuccess'));
                } else {
                    alert(data.error || t('auth.regError'));
                }
            } catch (err) {
                alert('Error: ' + err);
            }
        }

        async function handleLogout() {
            try {
                await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'LOGOUT' })
                });
                shopData.currentUser = null;
                closeProfileModal();
                loadShopData();
                location.reload();
            } catch (err) {
                location.reload();
            }
        }

        function updateUserUI() {
            const btnText = document.getElementById('userBtnText');
            const sideUserText = document.getElementById('sideMenuUserText');
            const adminBtn = document.getElementById('adminBtn');
            const avatarImg = document.getElementById('userBtnAvatar');
            const avatarIcon = document.getElementById('userBtnIcon');

            if (shopData.currentUser) {
                btnText.innerText = shopData.currentUser.name;
                if (sideUserText) sideUserText.innerText = shopData.currentUser.name;
                if (shopData.currentUser.avatar && avatarImg && avatarIcon) {
                    avatarImg.src = shopData.currentUser.avatar;
                    avatarImg.classList.remove('hidden');
                    avatarIcon.classList.add('hidden');
                } else if (avatarImg && avatarIcon) {
                    avatarImg.classList.add('hidden');
                    avatarIcon.classList.remove('hidden');
                }
                if (shopData.currentUser.role === 'admin' || shopData.currentUser.role === 'sale_admin') {
                    adminBtn.classList.remove('hidden');
                } else {
                    adminBtn.classList.add('hidden');
                }
            } else {
                btnText.innerText = t('nav.login');
                if (sideUserText) sideUserText.innerText = t('nav.login');
                if (avatarImg && avatarIcon) {
                    avatarImg.classList.add('hidden');
                    avatarIcon.classList.remove('hidden');
                }
                adminBtn.classList.add('hidden');
            }
        }

        // ===================================================================
        // PROFILE & ORDERS
        // ===================================================================
        function openProfileModal() {
            if (!shopData.currentUser) return;
            const u = shopData.currentUser;
            document.getElementById('profileName').innerText = u.name;
            document.getElementById('profileEmail').innerText = u.email + ' (' + u.role + ')';
            document.getElementById('editName').value = u.name;
            document.getElementById('editPhone').value = u.phone;
            document.getElementById('editCity').value = u.city;
            document.getElementById('editAddress').value = u.address;

            renderProfileOrders();
            document.getElementById('profileModal').classList.remove('hidden');
            lucide.createIcons();
        }

        function closeProfileModal() {
            document.getElementById('profileModal').classList.add('hidden');
        }

        async function handleUpdateProfile(e) {
            e.preventDefault();
            const name = document.getElementById('editName').value.trim();
            const phone = document.getElementById('editPhone').value.trim();
            const city = document.getElementById('editCity').value.trim();
            const address = document.getElementById('editAddress').value.trim();
            const currentPassword = document.getElementById('editCurrentPassword') ? document.getElementById('editCurrentPassword').value : '';
            const newPassword = document.getElementById('editPassword').value;

            if (newPassword && !currentPassword) {
                alert('စကားဝှက်ပြောင်းရန် လက်ရှိစကားဝှက်ကို ထည့်သွင်းပေးပါ');
                return;
            }

            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'UPDATE_PROFILE',
                        userId: shopData.currentUser.id,
                        name, phone, city, address, currentPassword, newPassword
                    })
                });
                const data = await res.json();
                if (data.ok) {
                    if (document.getElementById('editCurrentPassword')) document.getElementById('editCurrentPassword').value = '';
                    document.getElementById('editPassword').value = '';
                    shopData.currentUser = data.user;
                    alert('ကိုယ်ရေးအချက်အလက်များကို သိမ်းဆည်းပြီးပါပြီ။');
                    openProfileModal();
                } else {
                    alert(data.error);
                }
            } catch (err) {
                alert(err);
            }
        }

        function renderProfileOrders() {
            const list = document.getElementById('profileOrdersList');
            list.innerHTML = '';
            const orders = shopData.orders || [];

            if (orders.length === 0) {
                list.innerHTML = `<p class="text-xs text-stone-400 py-4 text-center">မှာယူထားသော အော်ဒါမှတ်တမ်း မရှိသေးပါ။</p>`;
                return;
            }

            orders.forEach(o => {
                const statusColors = {
                    'Pending': 'bg-amber-100 text-amber-800',
                    'Confirmed': 'bg-blue-100 text-blue-800',
                    'Shipped': 'bg-purple-100 text-purple-800',
                    'Delivered': 'bg-emerald-100 text-emerald-800',
                    'Cancelled': 'bg-red-100 text-red-800'
                };
                const card = document.createElement('div');
                card.className = 'p-3 rounded-2xl bg-white border border-stone-200 text-xs space-y-2';
                const itemsText = o.items.map(i => `${escapeHtml(i.nameEn)} (${escapeHtml(i.selectedColor)}) x ${Number(i.quantity) || 1}`).join(', ');
                card.innerHTML = `
                    <div class="flex items-center justify-between">
                        <span class="font-mono font-bold text-stone-900">${escapeHtml(o.id)}</span>
                        <span class="px-2.5 py-0.5 rounded-full font-bold ${statusColors[o.status] || 'bg-stone-100'}">${escapeHtml(o.status)}</span>
                    </div>
                    <div class="text-stone-600">
                        <p>${itemsText}</p>
                        <p class="mt-1 font-bold text-stone-900">ကျသင့်ငွေ: ${Number(o.total || 0).toLocaleString()} Ks (${escapeHtml(o.paymentMethod)})</p>
                    </div>
                `;
                list.appendChild(card);
            });
        }

        // ===================================================================
        // ADMIN DASHBOARD
        // ===================================================================
        function isInlineMainAdmin() {
            return Boolean(shopData.currentUser && shopData.currentUser.role === 'admin');
        }

        function openAdminModal() {
            if (!shopData.currentUser || (shopData.currentUser.role !== 'admin' && shopData.currentUser.role !== 'sale_admin')) return;
            const mainAdmin = isInlineMainAdmin();
            ['users', 'theme', 'chatbot'].forEach(t => {
                const tabBtn = document.getElementById('adminTab' + t);
                if (tabBtn) {
                    if (mainAdmin) tabBtn.classList.remove('hidden');
                    else tabBtn.classList.add('hidden');
                }
            });
            document.getElementById('adminModal').classList.remove('hidden');
            switchAdminTab('overview');
            updateAdminStats();
            renderAdminOrders();
            renderAdminProducts();
            renderAdminCategories();
            renderAdminAnnouncements();
            if (mainAdmin) {
                renderAdminUsers();
            }
            lucide.createIcons();
        }

        function closeAdminModal() {
            document.getElementById('adminModal').classList.add('hidden');
        }

        function switchAdminTab(tab) {
            if (!isInlineMainAdmin() && ['users', 'theme', 'chatbot'].includes(tab)) {
                tab = 'overview';
            }
            document.querySelectorAll('.admin-pane').forEach(el => el.classList.add('hidden'));
            const targetPane = document.getElementById('adminPane' + tab);
            if (targetPane) targetPane.classList.remove('hidden');

            document.querySelectorAll('.admin-tab-btn').forEach(btn => {
                btn.className = 'admin-tab-btn px-4 py-2 rounded-xl bg-stone-100 text-stone-700 hover:bg-stone-200';
            });
            const activeBtn = document.getElementById('adminTab' + tab);
            if (activeBtn) activeBtn.className = 'admin-tab-btn px-4 py-2 rounded-xl bg-amber-600 text-white';

            if (tab === 'categories') {
                renderAdminCategories();
            } else if (tab === 'chatbot') {
                loadChatbotSettingsIntoForm();
            }
            lucide.createIcons();
        }

        // Categories Management
        function renderAdminCategories() {
            const container = document.getElementById('adminCategoriesList');
            if (!container) return;
            container.innerHTML = '';
            const cats = (shopData.categories || []).filter(c => c.id !== 'All');

            cats.forEach(cat => {
                const count = (shopData.products || []).filter(p => p.category.toLowerCase() === cat.id.toLowerCase()).length;
                const div = document.createElement('div');
                div.className = 'p-3.5 rounded-2xl border border-stone-200 bg-stone-50 flex items-center justify-between text-xs';
                div.innerHTML = `
                    <div>
                        <span class="text-[10px] font-bold uppercase text-amber-800 bg-amber-100 px-2 py-0.5 rounded-md">${escapeHtml(cat.id)}</span>
                        <h5 class="font-bold text-stone-900 mt-1">${escapeHtml(cat.labelEn)}</h5>
                        <p class="text-[11px] text-stone-500">${count} items</p>
                    </div>
                    <div>
                        <button onclick="handleDeleteCategory('${escapeHtml(cat.id)}')" class="px-2.5 py-1 text-red-600 hover:bg-red-50 rounded-lg text-xs font-bold transition">Delete</button>
                    </div>
                `;
                container.appendChild(div);
            });
            lucide.createIcons();
        }

        async function handleAddCategory(e) {
            e.preventDefault();
            const label = document.getElementById('catLabelEn').value.trim();
            const labelMmEl = document.getElementById('catLabelMm');
            const labelMm = labelMmEl ? (labelMmEl.value.trim() || label) : label;
            if (!label) return;

            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'ADD_CATEGORY',
                        category: { labelEn: label, labelMm: labelMm }
                    })
                });
                const data = await res.json();
                if (data.ok) {
                    document.getElementById('catLabelEn').value = '';
                    if (labelMmEl) labelMmEl.value = '';
                    await loadShopData();
                    renderAdminCategories();
                    alert('Category အသစ် အောင်မြင်စွာ ထည့်သွင်းပြီးပါပြီ။');
                } else {
                    alert('Error: ' + (data.error || 'Server error'));
                }
            } catch (err) {
                alert(err);
            }
        }

        async function handleDeleteCategory(catId) {
            if (!confirm(`"${catId}" category အား ဖျက်ရန် သေချာပါသလား?`)) return;
            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'DELETE_CATEGORY', categoryId: catId })
                });
                const data = await res.json();
                if (data.ok) {
                    await loadShopData();
                    renderAdminCategories();
                } else {
                    alert('Error: ' + (data.error || 'Server error'));
                }
            } catch (err) {
                alert(err);
            }
        }

        const DEFAULT_PROMPT_TEMPLATE = `You are "Pont Pont AI" (ပုံ့ပုံ့ AI အကူအညီ), the polite, friendly customer assistant for "Pont Pont Handbag Shop" (ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး) based in Mandalay, Myanmar.

Store Information:
- Owner: Ma Pont Pont (မပုံ့)
- Main Branch (ပင်မဆိုင်): 65th Street, Between 107th & 108th Streets, Mandalay (၆၅ လမ်း၊ ၁၀၇×၁၀၈ လမ်းကြား၊ မန္တလေးမြို့)
- Branch (2): 73rd Street, Between 36th & 37th Streets, Mandalay (၇၃ လမ်း၊ ၃၆×၃၇ လမ်းကြား၊ မန္တလေးမြို့)
- Branch (3): 78th Street, Near Thakhun Taing Market, Mandalay (၇၈ လမ်း၊ တံခွန်တိုင်ဈေးအနီး)
- Opening Hours: Daily 8:00 AM – 7:00 PM (နေ့စဉ် မနက် 8:00 မှ ည 7:00 အထိ)
- Contact Phones / Viber: 09-963000502, 09-750072752, 09-404448881
- Delivery: Mandalay downtown 2,500 MMK (COD available), Yangon 3,500 MMK, Naypyitaw 3,500 MMK, other cities 4,000 MMK via Bus Gates. Free delivery over 100,000 MMK.
- Payment Methods: KBZPay (09-963000502), WavePay (09-963000502), Mobile Banking. No extra percentage fee.
- Wholesale: Minimum 5-10 bags for wholesale discount. Resellers can contact 09-963000502 directly.`;

        function handleBotProviderChange() {
            const prov = document.getElementById('adminBotProvider').value;
            const keyBox = document.getElementById('adminApiKeyContainer');
            const urlBox = document.getElementById('adminApiUrlContainer');
            const modelInp = document.getElementById('adminBotModel');

            if (prov === 'mock') {
                keyBox.classList.add('hidden');
                urlBox.classList.add('hidden');
                modelInp.value = 'built-in';
            } else if (prov === 'custom') {
                keyBox.classList.remove('hidden');
                urlBox.classList.remove('hidden');
                if (!modelInp.value || modelInp.value === 'built-in') modelInp.value = 'gpt-3.5-turbo';
            } else {
                keyBox.classList.remove('hidden');
                urlBox.classList.add('hidden');
                if (prov === 'gemini') modelInp.value = 'gemini-1.5-flash';
                else if (prov === 'openai') modelInp.value = 'gpt-4o-mini';
                else if (prov === 'groq') modelInp.value = 'llama-3.3-70b-versatile';
            }
        }

        async function fetchAvailableModels() {
            const prov = document.getElementById('adminBotProvider').value;
            const apiKey = document.getElementById('adminBotApiKey').value.trim();
            const apiUrl = document.getElementById('adminBotApiUrl').value.trim();
            const btnText = document.getElementById('btnFetchModelsText');
            const badge = document.getElementById('modelStatusBadge');
            const select = document.getElementById('adminBotModelSelect');
            const inp = document.getElementById('adminBotModel');

            if (!apiKey && prov !== 'custom') {
                alert('Models များ ဆွဲယူရန် API Key အရင် ဖြည့်သွင်းပေးပါရှင်။');
                return;
            }

            btnText.innerText = 'Loading...';
            badge.innerText = '⚡ Models ဆွဲယူနေပါသည်...';
            badge.classList.remove('hidden');

            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'FETCH_AI_MODELS',
                        provider: prov,
                        apiKey: apiKey,
                        apiUrl: apiUrl
                    })
                });
                const data = await res.json();
                if (data.ok && Array.isArray(data.models) && data.models.length > 0) {
                    select.innerHTML = '';
                    data.models.forEach(m => {
                        const opt = document.createElement('option');
                        opt.value = m;
                        opt.innerText = m;
                        if (m === inp.value) opt.selected = true;
                        select.appendChild(opt);
                    });
                    select.classList.remove('hidden');
                    inp.classList.add('hidden');
                    inp.value = select.value;
                    badge.innerText = `✓ Models (${data.models.length}) ခု အသင့်ရရှိပါသည်`;
                    badge.className = 'text-[10px] text-emerald-700 font-bold';
                } else {
                    badge.innerText = '⚠️ Models မတွေ့ပါ (Input ထဲတွင် တိုက်ရိုက် ရိုက်ထည့်နိုင်ပါသည်)';
                    badge.className = 'text-[10px] text-amber-700 font-bold';
                }
            } catch (err) {
                badge.innerText = '⚠️ API ချိတ်ဆက်မှု မအောင်မြင်ပါ';
            } finally {
                btnText.innerText = 'Fetch Models';
            }
        }

        function resetDefaultPrompt() {
            document.getElementById('adminBotSystemPrompt').value = DEFAULT_PROMPT_TEMPLATE;
        }

        function loadChatbotSettingsIntoForm() {
            const cfg = shopData.chatbotConfig || {};

            document.getElementById('adminBotProvider').value = cfg.provider || 'mock';
            document.getElementById('adminBotModel').value = cfg.model || 'gemini-1.5-flash';
            document.getElementById('adminBotApiUrl').value = cfg.apiUrl || '';
            document.getElementById('adminBotApiKey').value = cfg.apiKey || '';
            if (cfg.hasApiKey && !cfg.apiKey) {
                document.getElementById('adminBotApiKey').placeholder = '●●●●●●●● (Database တွင် သိမ်းဆည်းပြီးသား)';
            }
            document.getElementById('adminBotName').value = cfg.botName || 'ပုံ့ပုံ့ AI အကူအညီ';
            document.getElementById('adminBotWelcome').value = cfg.welcomeMessageMm || 'မင်္ဂလာပါရှင် 👋 ပုံ့ပုံ့ အိတ်ဆိုင် (မန္တလေး) မှ ကြိုဆိုပါတယ်။ ဘာများ ကူညီပေးရမလဲရှင်။';
            document.getElementById('adminBotSystemPrompt').value = cfg.systemPrompt || DEFAULT_PROMPT_TEMPLATE;
            document.getElementById('adminBotEnabled').checked = cfg.enabled !== false;
            handleBotProviderChange();
        }

        async function saveChatbotConfig(e) {
            e.preventDefault();
            const provider = document.getElementById('adminBotProvider').value;
            const model = document.getElementById('adminBotModel').value.trim();
            const apiUrl = document.getElementById('adminBotApiUrl').value.trim();
            const apiKey = document.getElementById('adminBotApiKey').value.trim();
            const botName = document.getElementById('adminBotName').value.trim();
            const welcomeMessageMm = document.getElementById('adminBotWelcome').value.trim();
            const systemPrompt = document.getElementById('adminBotSystemPrompt').value.trim();
            const enabled = document.getElementById('adminBotEnabled').checked;

            const payload = {
                action: 'UPDATE_CHATBOT_CONFIG',
                chatbotConfig: {
                    provider,
                    model,
                    apiUrl,
                    apiKey,
                    botName,
                    welcomeMessageMm,
                    welcomeMessageEn: 'Hello! Welcome to Pont Pont Handbag Shop Mandalay.',
                    systemPrompt,
                    enabled
                }
            };

            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.ok) {
                    if (data.db && data.db.chatbotConfig) {
                        shopData.chatbotConfig = data.db.chatbotConfig;
                    }
                    alert('AI Chatbot ဆက်တင်များကို Bluehost MySQL Database ထဲသို့ အောင်မြင်စွာ သိမ်းဆည်းပြီးပါပြီရှင်။');
                } else {
                    alert('Error: ' + (data.error || 'Server error'));
                }
            } catch (err) {
                alert('သိမ်းဆည်းမှု မအောင်မြင်ပါ: ' + err);
            }
        }

        function updateAdminStats() {
            const rev = (shopData.orders || []).reduce((sum, o) => sum + (o.status !== 'Cancelled' ? o.total : 0), 0);
            document.getElementById('statRevenue').innerText = rev.toLocaleString() + ' Ks';
            document.getElementById('statOrders').innerText = (shopData.orders || []).length;
            document.getElementById('statProducts').innerText = (shopData.products || []).length;
            document.getElementById('statUsers').innerText = shopData.usersCount || 0;
        }

        function renderAdminOrders() {
            const container = document.getElementById('adminOrdersTable');
            container.innerHTML = '';
            (shopData.orders || []).forEach(o => {
                const div = document.createElement('div');
                div.className = 'p-3.5 rounded-2xl bg-stone-50 border border-stone-200 text-xs space-y-2';
                const itemsText = (o.items || []).map(i => `${escapeHtml(i.nameEn)} (${escapeHtml(i.selectedColor)}) x ${Number(i.quantity) || 1}`).join(', ');
                const refText = o.transactionRef ? `(Ref: ${escapeHtml(o.transactionRef)})` : '';
                div.innerHTML = `
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div>
                            <span class="font-mono font-bold text-stone-900 text-sm">${escapeHtml(o.id)}</span>
                            <span class="text-stone-500 ml-2">ဝယ်သူ: <strong>${escapeHtml(o.customerName)}</strong> (${escapeHtml(o.phone)})</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <select onchange="handleUpdateOrderStatus('${escapeHtml(o.id)}', this.value)" class="bg-white border border-stone-300 rounded-lg px-2.5 py-1 font-bold text-xs">
                                <option value="Pending" ${o.status === 'Pending' ? 'selected' : ''}>Pending (စစ်ဆေးဆဲ)</option>
                                <option value="Confirmed" ${o.status === 'Confirmed' ? 'selected' : ''}>Confirmed (အတည်ပြုပြီး)</option>
                                <option value="Shipped" ${o.status === 'Shipped' ? 'selected' : ''}>Shipped (ဂိတ်တင်ပြီး)</option>
                                <option value="Delivered" ${o.status === 'Delivered' ? 'selected' : ''}>Delivered (ရောက်ရှိပြီး)</option>
                                <option value="Cancelled" ${o.status === 'Cancelled' ? 'selected' : ''}>Cancelled (ပယ်ဖျက်)</option>
                            </select>
                            <button onclick="handleDeleteOrder('${escapeHtml(o.id)}')" class="px-2.5 py-1 bg-red-50 text-red-700 border border-red-200 rounded-lg font-bold hover:bg-red-100">Delete</button>
                        </div>
                    </div>
                    <div class="text-stone-600">
                        <p><strong>လိပ်စာ:</strong> ${escapeHtml(o.address)}, ${escapeHtml(o.city)}</p>
                        <p><strong>ပစ္စည်းများ:</strong> ${itemsText}</p>
                        <p class="font-bold text-stone-900 mt-1">ကျသင့်ငွေ: ${Number(o.total || 0).toLocaleString()} Ks • ငွေပေးချေမှု: ${escapeHtml(o.paymentMethod)} ${refText}</p>
                    </div>
                `;
                container.appendChild(div);
            });
        }

        async function handleUpdateOrderStatus(orderId, status) {
            try {
                await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'UPDATE_ORDER_STATUS', orderId, status })
                });
                loadShopData();
            } catch (err) {
                alert(err);
            }
        }

        async function handleDeleteOrder(orderId) {
            if (!confirm(`ဤအော်ဒါ (${orderId}) ကို အပြီးတိုင် ဖျက်ပစ်ရန် သေချာပါသလား?`)) return;
            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'DELETE_ORDER', orderId })
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    alert(data.error || 'အော်ဒါ ဖျက်ပစ်မှု မအောင်မြင်ပါ။');
                    return;
                }
                loadShopData();
            } catch (err) {
                alert(err);
            }
        }

        function renderAdminProducts() {
            const container = document.getElementById('adminProductsTable');
            container.innerHTML = '';
            (shopData.products || []).forEach(p => {
                const div = document.createElement('div');
                div.className = 'flex items-center gap-3 p-3 rounded-2xl bg-stone-50 border border-stone-200 text-xs';
                div.innerHTML = `
                    <img src="${escapeHtml(p.image)}" class="w-12 h-12 rounded-xl object-cover border border-stone-200">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            ${p.productCode ? `<span class="bg-stone-900 text-amber-300 font-mono font-bold px-1.5 py-0.5 rounded text-[10px]">${escapeHtml(p.productCode)}</span>` : ''}
                            <h5 class="font-bold text-stone-900 truncate">${escapeHtml(p.nameEn)}</h5>
                        </div>
                        <p class="text-stone-500">${escapeHtml(p.category)} • ဈေးနှုန်း: ${p.price.toLocaleString()} Ks${(p.originalPrice && p.originalPrice > p.price) ? ` <span class="line-through text-stone-400">${p.originalPrice.toLocaleString()} Ks</span>` : ''} • ${p.outOfStock ? '<span class="text-red-600 font-bold">Out of Stock</span>' : '<span class="text-emerald-700 font-bold">In Stock</span>'}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button onclick="editProduct('${escapeHtml(p.id)}')" class="px-3 py-1 bg-white border border-stone-300 rounded-lg font-bold hover:bg-stone-100">Edit</button>
                        <button onclick="deleteProduct('${escapeHtml(p.id)}')" class="px-3 py-1 bg-red-50 text-red-700 border border-red-200 rounded-lg font-bold hover:bg-red-100">Delete</button>
                    </div>
                `;
                container.appendChild(div);
            });
        }

        function toggleInlinePromoDatePicker() {
            const cb = document.getElementById('pFormIsPromotion');
            const box = document.getElementById('pFormPromotionDateBox');
            const priceBox = document.getElementById('pFormPromotionPriceBox');
            const inp = document.getElementById('pFormPromotionEndDate');
            const promoPriceInp = document.getElementById('pFormPromoPrice');
            if (!cb) return;
            if (cb.checked) {
                if (box) box.classList.remove('hidden');
                if (priceBox) priceBox.classList.remove('hidden');
            } else {
                if (box) box.classList.add('hidden');
                if (priceBox) priceBox.classList.add('hidden');
                if (inp) inp.value = '';
                if (promoPriceInp) promoPriceInp.value = '';
            }
        }

        const INLINE_COLOR_PRESETS = [
            { name: 'Black (အနက်)', hex: '#1C1917' },
            { name: 'Brown (အညို)', hex: '#9C5B34' },
            { name: 'Cream (ခရင်မ်)', hex: '#E7DCCB' },
            { name: 'White (အဖြူ)', hex: '#F8FAFC' },
            { name: 'Red (အနီ)', hex: '#991B1B' },
            { name: 'Pink (ပန်းရောင်)', hex: '#F472B6' },
            { name: 'Navy (နီဗီပြာ)', hex: '#1E3A8A' },
            { name: 'Green (အစိမ်း)', hex: '#065F46' },
            { name: 'Grey (မီးခိုး)', hex: '#6B7280' },
            { name: 'Gold (ရွှေရောင်)', hex: '#D4AF37' }
        ];
        let inlineColorVariants = [];

        function toggleInlinePresetColor(name, hex) {
            const idx = inlineColorVariants.findIndex(c => c.name.toLowerCase() === name.toLowerCase());
            if (idx !== -1) {
                inlineColorVariants.splice(idx, 1);
            } else {
                const mainImg = document.getElementById('pFormImage') ? document.getElementById('pFormImage').value.trim() : '';
                const mainCode = document.getElementById('pFormProductCode') ? document.getElementById('pFormProductCode').value.trim() : '';
                inlineColorVariants.push({
                    name,
                    hex,
                    code: (inlineColorVariants.length === 0 && mainCode) ? mainCode : '',
                    image: (inlineColorVariants.length === 0 && mainImg) ? mainImg : ''
                });
            }
            renderInlineColorVariantsManager();
        }

        function addInlineCustomColorVariant() {
            const nameEl = document.getElementById('inlineCustomColorName');
            const hexEl = document.getElementById('inlineCustomColorHex');
            const name = nameEl ? nameEl.value.trim() : '';
            const hex = hexEl ? hexEl.value : '#9C5B34';
            if (!name) {
                alert('အရောင်အမည် ဖြည့်သွင်းပေးပါရှင်။');
                if (nameEl) nameEl.focus();
                return;
            }
            if (inlineColorVariants.some(c => c.name.toLowerCase() === name.toLowerCase())) {
                alert('ဤအရောင်ကို ရွေးချယ်ပြီးသား ဖြစ်ပါသည်။');
                return;
            }
            const mainImg = document.getElementById('pFormImage') ? document.getElementById('pFormImage').value.trim() : '';
            const mainCode = document.getElementById('pFormProductCode') ? document.getElementById('pFormProductCode').value.trim() : '';
            inlineColorVariants.push({
                name,
                hex,
                code: (inlineColorVariants.length === 0 && mainCode) ? mainCode : '',
                image: (inlineColorVariants.length === 0 && mainImg) ? mainImg : ''
            });
            if (nameEl) nameEl.value = '';
            renderInlineColorVariantsManager();
        }

        function removeInlineColorVariant(idx) {
            inlineColorVariants.splice(idx, 1);
            renderInlineColorVariantsManager();
        }

        function updateInlineColorField(idx, field, val) {
            if (!inlineColorVariants[idx]) return;
            inlineColorVariants[idx][field] = val;
            if (field === 'image' || field === 'code') updateInlineColorStatusOnly();
        }

        function updateInlineColorStatusOnly() {
            const statusEl = document.getElementById('inlineColorImageStatus');
            const mainBlock = document.getElementById('inlineMainImageBlock');
            const mainInp = document.getElementById('pFormImage');
            const codeBlock = document.getElementById('inlineProductCodeBlock');
            const total = inlineColorVariants.length;
            const filledImgs = inlineColorVariants.filter(c => (c.image || '').trim() !== '').length;
            const filledCodes = inlineColorVariants.filter(c => (c.code || '').trim() !== '').length;
            if (mainBlock && mainInp) {
                if (total > 0) {
                    mainBlock.classList.add('hidden');
                    mainInp.required = false;
                } else {
                    mainBlock.classList.remove('hidden');
                    mainInp.required = true;
                }
            }
            if (codeBlock) {
                if (total > 0) codeBlock.classList.add('hidden');
                else codeBlock.classList.remove('hidden');
            }
            if (!statusEl) return;
            if (total === 0) {
                statusEl.innerText = 'ID Code ၁ ခု + ပုံ ၁ ပုံသာ ထည့်မည်';
                statusEl.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-stone-200 text-stone-700';
            } else if (filledImgs === total && filledCodes === total) {
                statusEl.innerText = `✓ ${total} ရောင် | ID ${filledCodes}/${total} | ပုံ ${filledImgs}/${total}`;
                statusEl.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800';
            } else {
                statusEl.innerText = `⚠️ ${total} ရောင် → ID ${filledCodes}/${total} | ပုံ ${filledImgs}/${total}`;
                statusEl.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-900';
            }
        }

        function renderInlineColorVariantsManager() {
            const presetsEl = document.getElementById('inlineColorPresets');
            const listEl = document.getElementById('inlineColorVariantsList');
            if (presetsEl) {
                presetsEl.innerHTML = INLINE_COLOR_PRESETS.map(p => {
                    const active = inlineColorVariants.some(c => c.name.toLowerCase() === p.name.toLowerCase());
                    return `<button type="button" onclick="toggleInlinePresetColor('${escapeHtml(p.name).replace(/'/g, "\\'")}', '${escapeHtml(p.hex)}')" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[10px] font-bold ${active ? 'bg-amber-100 border-amber-500 text-amber-950' : 'bg-white border-stone-300 text-stone-700'}"><span class="w-2.5 h-2.5 rounded-full border border-black/20" style="background-color:${escapeHtml(p.hex)}"></span>${escapeHtml(p.name)}</button>`;
                }).join('');
            }
            if (listEl) {
                listEl.innerHTML = inlineColorVariants.map((c, idx) => `
                    <div class="flex flex-wrap sm:flex-nowrap items-center gap-1.5 bg-stone-50 p-1.5 rounded-xl border border-stone-200">
                        <input type="color" value="${escapeHtml(c.hex || '#9C5B34')}" oninput="updateInlineColorField(${idx}, 'hex', this.value)" class="w-7 h-7 p-0.5 rounded border border-stone-300 shrink-0">
                        <input type="text" value="${escapeHtml(c.name)}" oninput="updateInlineColorField(${idx}, 'name', this.value)" class="w-28 px-2 py-1 rounded-lg border border-stone-300 text-[11px] font-bold">
                        <input type="text" value="${escapeHtml(c.code || '')}" oninput="updateInlineColorField(${idx}, 'code', this.value)" placeholder="ID Code ${idx + 1} *" class="w-24 px-2 py-1 rounded-lg border border-stone-300 text-[11px] font-mono font-bold">
                        <input type="url" value="${escapeHtml(c.image || '')}" oninput="updateInlineColorField(${idx}, 'image', this.value)" placeholder="ပုံ ${idx + 1} URL *" class="flex-1 min-w-[140px] px-2 py-1 rounded-lg border border-stone-300 text-[11px]">
                        <button type="button" onclick="removeInlineColorVariant(${idx})" class="px-2 py-1 rounded-lg bg-red-50 text-red-600 font-bold text-xs">&times;</button>
                    </div>
                `).join('');
            }
            updateInlineColorStatusOnly();
        }

        function openAddProductForm() {
            populateInlineBadgeSelect('');
            document.getElementById('pFormId').value = '';
            if (document.getElementById('pFormProductCode')) document.getElementById('pFormProductCode').value = '';
            document.getElementById('pFormNameEn').value = '';
            document.getElementById('pFormNameMm').value = '';
            document.getElementById('pFormPrice').value = '';
            document.getElementById('pFormOutOfStock').checked = false;
            document.getElementById('pFormIsPromotion').checked = false;
            if (document.getElementById('pFormPromoPrice')) document.getElementById('pFormPromoPrice').value = '';
            if (document.getElementById('pFormPromotionEndDate')) document.getElementById('pFormPromotionEndDate').value = '';
            toggleInlinePromoDatePicker();
            document.getElementById('pFormImage').value = '';
            inlineColorVariants = [];
            renderInlineColorVariantsManager();
            document.getElementById('pFormDescMm').value = '';
            document.getElementById('productFormTitle').innerText = 'ပစ္စည်းအသစ် ထည့်သွင်းခြင်း';
            document.getElementById('productFormContainer').classList.remove('hidden');
        }

        function populateInlineBadgeSelect(selectedVal = '') {
            const sel = document.getElementById('pFormBadge');
            if (!sel) return;
            const defaults = ['Best Seller', 'Wholesale Hot', 'New Arrival', 'Sale', 'Promotion'];
            const fromSettings = safeParseJsonArray(shopData.settings && shopData.settings.product_badges, defaults);
            const badges = fromSettings.length ? [...fromSettings] : [...defaults];
            (shopData.products || []).forEach(p => { if (p.badge && !badges.includes(p.badge)) badges.push(p.badge); });
            if (selectedVal && !badges.includes(selectedVal)) badges.push(selectedVal);
            sel.innerHTML = `<option value="">None</option>` + badges.map(b => `<option value="${escapeHtml(b)}" ${b === selectedVal ? 'selected' : ''}>${escapeHtml(b)}</option>`).join('');
        }

        function editProduct(productId) {
            const p = shopData.products.find(item => item.id === productId);
            if (!p) return;
            const hasPromoDiscount = p.originalPrice && Number(p.originalPrice) > Number(p.price);
            populateInlineBadgeSelect(p.badge || '');
            document.getElementById('pFormId').value = p.id;
            if (document.getElementById('pFormProductCode')) document.getElementById('pFormProductCode').value = p.productCode || '';
            document.getElementById('pFormNameEn').value = p.nameEn;
            document.getElementById('pFormNameMm').value = p.nameMm;
            document.getElementById('pFormCategory').value = p.category;
            document.getElementById('pFormPrice').value = hasPromoDiscount ? p.originalPrice : p.price;
            document.getElementById('pFormOutOfStock').checked = Boolean(p.outOfStock);
            document.getElementById('pFormIsPromotion').checked = Boolean(p.isPromotion || hasPromoDiscount);
            if (document.getElementById('pFormPromoPrice')) {
                document.getElementById('pFormPromoPrice').value = hasPromoDiscount ? p.price : '';
            }
            if (document.getElementById('pFormPromotionEndDate')) document.getElementById('pFormPromotionEndDate').value = p.promotionEndDate || '';
            toggleInlinePromoDatePicker();
            document.getElementById('pFormBadge').value = p.badge || '';
            document.getElementById('pFormImage').value = p.image;
            const rawColors = Array.isArray(p.colors) ? p.colors : [];
            const hasNamedColors = rawColors.length > 1 || (rawColors.length === 1 && String(rawColors[0].name || '').toLowerCase() !== 'default');
            inlineColorVariants = hasNamedColors
                ? rawColors.map((c, idx) => ({
                    name: c.name || `Color ${idx + 1}`,
                    hex: c.hex || '#9C5B34',
                    code: c.code || (idx === 0 ? (p.productCode ? String(p.productCode).split(',')[0].trim() : '') : ''),
                    image: c.image || (idx === 0 ? (p.image || '') : '')
                }))
                : [];
            renderInlineColorVariantsManager();
            document.getElementById('pFormDescMm').value = p.descriptionMm;
            document.getElementById('productFormTitle').innerText = 'ပစ္စည်း ပြင်ဆင်ခြင်း';
            document.getElementById('productFormContainer').classList.remove('hidden');
        }

        async function handleSaveProduct(e) {
            e.preventDefault();
            const id = document.getElementById('pFormId').value;
            const isPromoChecked = document.getElementById('pFormIsPromotion').checked;
            const promoEndVal = document.getElementById('pFormPromotionEndDate') ? document.getElementById('pFormPromotionEndDate').value : '';
            const regularPrice = parseInt(document.getElementById('pFormPrice').value, 10) || 0;
            const rawPromoPrice = document.getElementById('pFormPromoPrice') ? document.getElementById('pFormPromoPrice').value.trim() : '';
            const promoPriceVal = rawPromoPrice !== '' ? parseInt(rawPromoPrice, 10) : null;

            if (isPromoChecked && promoPriceVal !== null) {
                if (isNaN(promoPriceVal) || promoPriceVal <= 0) {
                    alert('Promotion ဈေးနှုန်းသည် 0 ထက် ကြီးရပါမည်။');
                    return;
                }
                if (regularPrice > 0 && promoPriceVal >= regularPrice) {
                    alert(`Promotion ဈေးနှုန်းသည် မူလဈေးနှုန်း (${regularPrice.toLocaleString()} Ks) ထက် နည်းရပါမည်။`);
                    return;
                }
            }

            let finalColors = [];
            let finalMainImage = document.getElementById('pFormImage').value.trim();
            let finalProductCode = document.getElementById('pFormProductCode') ? (document.getElementById('pFormProductCode').value.trim() || null) : null;
            if (inlineColorVariants.length > 0) {
                const count = inlineColorVariants.length;
                const missingCodes = inlineColorVariants.filter(c => !(c.code || '').trim());
                if (missingCodes.length > 0) {
                    alert(`ရွေးချယ်ထားသော အရောင် (${count} ရောင်) အတွက် ID Code ${count} ခု အပြည့်အစုံ ထည့်သွင်းပေးပါရှင်။`);
                    return;
                }
                const missing = inlineColorVariants.filter(c => !(c.image || '').trim());
                if (missing.length > 0) {
                    alert(`ရွေးချယ်ထားသော အရောင် (${count} ရောင်) အတွက် ဓာတ်ပုံ ${count} ပုံ အပြည့်အစုံ ထည့်သွင်းပေးပါရှင်။`);
                    return;
                }
                finalColors = inlineColorVariants.map(c => ({
                    name: c.name.trim() || 'Color',
                    hex: c.hex || '#9C5B34',
                    code: c.code.trim(),
                    image: c.image.trim()
                }));
                finalMainImage = finalColors[0].image;
                finalProductCode = finalColors.map(c => c.code).join(', ').slice(0, 100);
            } else {
                if (!finalMainImage) {
                    alert('ဓာတ်ပုံ URL ထည့်သွင်းပေးပါရှင်။');
                    return;
                }
                finalColors = [{ name: 'Default', hex: '#9C5B34', code: finalProductCode || '', image: finalMainImage }];
            }

            const hasValidPromoPrice = isPromoChecked && promoPriceVal !== null && promoPriceVal > 0 && (regularPrice <= 0 || promoPriceVal < regularPrice);
            const finalPrice = hasValidPromoPrice ? promoPriceVal : regularPrice;
            const finalOriginalPrice = (hasValidPromoPrice && regularPrice > 0) ? regularPrice : null;

            const product = {
                id: id || ('pp-bag-' + Date.now()),
                productCode: finalProductCode,
                nameEn: document.getElementById('pFormNameEn').value.trim(),
                nameMm: document.getElementById('pFormNameMm').value.trim(),
                category: document.getElementById('pFormCategory').value,
                categoryMm: 'အိတ်',
                price: finalPrice,
                wholesalePrice: null,
                originalPrice: finalOriginalPrice,
                outOfStock: document.getElementById('pFormOutOfStock').checked,
                isPromotion: isPromoChecked,
                promotionEndDate: (isPromoChecked && promoEndVal) ? promoEndVal : null,
                badge: document.getElementById('pFormBadge').value || null,
                image: finalMainImage,
                descriptionMm: document.getElementById('pFormDescMm').value.trim(),
                descriptionEn: '',
                colors: finalColors
            };

            const action = id ? 'UPDATE_PRODUCT' : 'ADD_PRODUCT';
            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action, product })
                });
                const data = await res.json();
                if (!res.ok || data.ok === false) {
                    alert(data.error || 'သိမ်းဆည်းမှု မအောင်မြင်ပါ');
                    return;
                }
                document.getElementById('productFormContainer').classList.add('hidden');
                loadShopData();
                renderAdminProducts();
            } catch (err) {
                alert(err);
            }
        }

        async function deleteProduct(productId) {
            if (!confirm('ဤပစ္စည်းအား ဖျက်ရန် သေချာပါသလား?')) return;
            try {
                await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'DELETE_PRODUCT', productId })
                });
                loadShopData();
                renderAdminProducts();
            } catch (err) {
                alert(err);
            }
        }

        function renderAdminAnnouncements() {
            const container = document.getElementById('adminAnnouncementsList');
            container.innerHTML = '';
            (shopData.announcements || []).forEach(a => {
                const div = document.createElement('div');
                div.className = 'flex items-center justify-between p-3 rounded-2xl bg-stone-50 border border-stone-200 text-xs';
                div.innerHTML = `
                    <div>
                        <span class="font-bold text-stone-900">${escapeHtml(a.title)}</span>
                        <span class="text-stone-500 ml-2">(${escapeHtml(a.tag)})</span>
                    </div>
                    <button onclick="deleteAnnouncement('${escapeHtml(a.id)}')" class="px-3 py-1 bg-red-50 text-red-700 border border-red-200 rounded-lg font-bold">Delete</button>
                `;
                container.appendChild(div);
            });
        }

        let selectedModalAnnImageBase64 = null;

        function handleModalAnnImageSelect(event) {
            const file = event.target.files[0];
            if (!file) return;
            if (file.size > 5 * 1024 * 1024) {
                alert('ပုံအရွယ်အစားသည် 5MB ထက် မကျော်ရပါ');
                return;
            }
            const reader = new FileReader();
            reader.onload = function(e) {
                selectedModalAnnImageBase64 = e.target.result;
                const previewImg = document.getElementById('annModalPreview');
                const wrapper = document.getElementById('annModalPreviewWrapper');
                if (previewImg && wrapper) {
                    previewImg.src = selectedModalAnnImageBase64;
                    wrapper.classList.remove('hidden');
                }
            };
            reader.readAsDataURL(file);
        }

        function clearModalAnnImagePreview() {
            selectedModalAnnImageBase64 = null;
            const fileInput = document.getElementById('annImageFileModal');
            if (fileInput) fileInput.value = '';
            const urlInput = document.getElementById('annImage');
            if (urlInput) urlInput.value = '';
            const wrapper = document.getElementById('annModalPreviewWrapper');
            if (wrapper) wrapper.classList.add('hidden');
        }

        async function handleAddAnnouncement(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSubmitModalAnn');
            if (btn) btn.disabled = true;

            try {
                let imageUrl = document.getElementById('annImage').value.trim() || null;

                if (selectedModalAnnImageBase64) {
                    const upRes = await fetch('api/shop.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'UPLOAD_IMAGE', image_data: selectedModalAnnImageBase64, folder: 'announcements' })
                    });
                    const upData = await upRes.json();
                    if (upData.ok && upData.url) {
                        imageUrl = upData.url;
                    }
                }

                const ann = {
                    id: 'ann-' + Date.now(),
                    title: document.getElementById('annTitle').value.trim(),
                    tag: document.getElementById('annTag').value,
                    content: document.getElementById('annContent').value.trim(),
                    image: imageUrl,
                    authorName: shopData.currentUser ? shopData.currentUser.name : 'မပုံ့ (Admin)'
                };

                await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'ADD_ANNOUNCEMENT', announcement: ann })
                });

                document.getElementById('annTitle').value = '';
                document.getElementById('annContent').value = '';
                clearModalAnnImagePreview();
                alert('ကြေညာချက် တင်ပြီးပါပြီ! ✅');
                loadShopData();
                renderAdminAnnouncements();
            } catch (err) {
                alert(err);
            } finally {
                if (btn) btn.disabled = false;
            }
        }

        async function deleteAnnouncement(announcementId) {
            if (!confirm('ဤကြေညာချက်အား ဖျက်ရန် သေချာပါသလား?')) return;
            try {
                await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'DELETE_ANNOUNCEMENT', announcementId })
                });
                loadShopData();
                renderAdminAnnouncements();
            } catch (err) {
                alert(err);
            }
        }

        function renderAdminUsers() {
            const container = document.getElementById('adminUsersList');
            if (!container) return;
            container.innerHTML = '';
            (shopData.users || []).forEach(u => {
                const roleLabel = u.role === 'admin' ? 'Main Admin' : (u.role === 'sale_admin' ? 'Sale Admin' : 'Customer');
                const roleClass = u.role === 'admin' ? 'text-amber-700' : (u.role === 'sale_admin' ? 'text-sky-700' : 'text-stone-500');
                const div = document.createElement('div');
                div.className = 'flex items-center justify-between p-3 rounded-2xl bg-stone-50 border border-stone-200 text-xs';
                div.innerHTML = `
                    <div>
                        <span class="font-bold text-stone-900">${escapeHtml(u.name)}</span>
                        <span class="text-stone-500 ml-2">${escapeHtml(u.email)} (${escapeHtml(u.phone)})</span>
                        <span class="ml-2 font-bold ${roleClass}">[${roleLabel}]</span>
                    </div>
                    <div class="flex gap-2">
                        ${u.id !== shopData.currentUser.id ? `
                            <select onchange="updateUserRole('${escapeHtml(u.id)}', this.value)" class="px-2.5 py-1 bg-white border border-stone-300 rounded-lg font-bold text-xs">
                                <option value="customer" ${u.role === 'customer' ? 'selected' : ''}>Customer</option>
                                <option value="sale_admin" ${u.role === 'sale_admin' ? 'selected' : ''}>Sale Admin</option>
                                <option value="admin" ${u.role === 'admin' ? 'selected' : ''}>Main Admin</option>
                            </select>
                            <button onclick="deleteUser('${escapeHtml(u.id)}')" class="px-2.5 py-1 bg-red-50 text-red-700 border border-red-200 rounded-lg font-bold">Delete</button>
                        ` : '<span class="text-stone-400 font-semibold">(You)</span>'}
                    </div>
                `;
                container.appendChild(div);
            });
        }

        async function updateUserRole(userId, role) {
            try {
                await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'UPDATE_USER_ROLE', userId, role })
                });
                loadShopData();
                renderAdminUsers();
            } catch (err) {
                alert(err);
            }
        }

        async function deleteUser(userId) {
            if (!confirm('ဤ User အား ဖျက်ရန် သေချာပါသလား?')) return;
            try {
                await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'DELETE_USER', userId })
                });
                loadShopData();
                renderAdminUsers();
            } catch (err) {
                alert(err);
            }
        }

        async function setShopTheme(theme) {
            try {
                await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'UPDATE_THEME', theme })
                });
                shopData.theme = theme;
                applyTheme(theme);
                alert('Shop theme ပြောင်းလဲပြီးပါပြီ။');
            } catch (err) {
                alert(err);
            }
        }

        // ==================== LIVE CHAT & DRAGGABLE WIDGET ====================
        let chatbotOpen = false;

        function toggleChatbot() {
            chatbotOpen = !chatbotOpen;
            const win = document.getElementById('chatbotWindow');
            const btn = document.getElementById('chatbotToggleBtn');
            if (!win || !btn) return;

            if (chatbotOpen) {
                win.classList.remove('hidden');
                win.classList.add('flex');
                btn.classList.add('hidden');

                // If button was dragged and window hasn't been dragged yet, align window near button
                if (btn.style.left && !win.style.left) {
                    const btnRect = btn.getBoundingClientRect();
                    const winWidth = win.offsetWidth || 384;
                    const winHeight = win.offsetHeight || 520;
                    let targetLeft = btnRect.right - winWidth;
                    let targetTop = btnRect.bottom - winHeight;
                    targetLeft = Math.max(10, Math.min(window.innerWidth - winWidth - 10, targetLeft));
                    targetTop = Math.max(10, Math.min(window.innerHeight - winHeight - 10, targetTop));
                    win.style.left = `${targetLeft}px`;
                    win.style.top = `${targetTop}px`;
                    win.style.right = 'auto';
                    win.style.bottom = 'auto';
                }

                scrollChatToBottom();
            } else {
                win.classList.add('hidden');
                win.classList.remove('flex');
                btn.classList.remove('hidden');
            }
        }

        // Draggable Helper: supports mouse drag and touch swipe/drag without interfering with clicks
        function makeDraggable(element, handle = null, onClickCallback = null) {
            const dragTarget = handle || element;
            let isDragging = false;
            let startX = 0, startY = 0;
            let initialLeft = 0, initialTop = 0;
            let hasMoved = false;

            function onPointerDown(e) {
                if (e.type === 'mousedown' && e.button !== 0) return;
                // If user clicked a functional button inside the handle (like close/clear), don't drag
                if (e.target.closest('button') && e.target.closest('button') !== element) return;

                isDragging = true;
                hasMoved = false;

                const clientX = e.touches ? e.touches[0].clientX : e.clientX;
                const clientY = e.touches ? e.touches[0].clientY : e.clientY;

                startX = clientX;
                startY = clientY;

                const rect = element.getBoundingClientRect();
                initialLeft = rect.left;
                initialTop = rect.top;

                dragTarget.style.cursor = 'grabbing';
                document.body.style.userSelect = 'none';

                window.addEventListener('mousemove', onPointerMove, { passive: false });
                window.addEventListener('mouseup', onPointerUp);
                window.addEventListener('touchmove', onPointerMove, { passive: false });
                window.addEventListener('touchend', onPointerUp);
            }

            function onPointerMove(e) {
                if (!isDragging) return;

                const clientX = e.touches ? e.touches[0].clientX : e.clientX;
                const clientY = e.touches ? e.touches[0].clientY : e.clientY;

                const deltaX = clientX - startX;
                const deltaY = clientY - startY;

                if (Math.abs(deltaX) > 4 || Math.abs(deltaY) > 4) {
                    hasMoved = true;
                    if (e.cancelable) e.preventDefault();
                }

                if (hasMoved) {
                    const width = element.offsetWidth;
                    const height = element.offsetHeight;
                    const maxLeft = window.innerWidth - width - 8;
                    const maxTop = window.innerHeight - height - 8;

                    let newLeft = Math.max(8, Math.min(maxLeft, initialLeft + deltaX));
                    let newTop = Math.max(8, Math.min(maxTop, initialTop + deltaY));

                    element.style.left = `${newLeft}px`;
                    element.style.top = `${newTop}px`;
                    element.style.right = 'auto';
                    element.style.bottom = 'auto';
                    element.style.position = 'fixed';
                }
            }

            function onPointerUp(e) {
                if (!isDragging) return;
                isDragging = false;
                dragTarget.style.cursor = '';
                document.body.style.userSelect = '';

                window.removeEventListener('mousemove', onPointerMove);
                window.removeEventListener('mouseup', onPointerUp);
                window.removeEventListener('touchmove', onPointerMove);
                window.removeEventListener('touchend', onPointerUp);

                if (!hasMoved && onClickCallback) {
                    onClickCallback(e);
                }
            }

            dragTarget.addEventListener('mousedown', onPointerDown);
            dragTarget.addEventListener('touchstart', onPointerDown, { passive: true });
        }

        const CHAT_HISTORY_KEY = 'pontpont_chat_history';
        const CHAT_SESSION_KEY = 'pontpont_chat_session_id';
        const CHAT_MAX_ENTRIES = 200;
        const CHAT_RETENTION_MS = 10 * 24 * 60 * 60 * 1000; // 10 days

        function getOrCreateChatSessionId() {
            const now = Date.now();
            try {
                const raw = localStorage.getItem(CHAT_SESSION_KEY);
                if (raw) {
                    if (raw.startsWith('{')) {
                        const parsed = JSON.parse(raw);
                        if (parsed && parsed.id && parsed.ts && (now - Number(parsed.ts)) <= CHAT_RETENTION_MS) {
                            return parsed.id;
                        }
                    } else {
                        localStorage.setItem(CHAT_SESSION_KEY, JSON.stringify({ id: raw, ts: now }));
                        return raw;
                    }
                }
                const legacy = sessionStorage.getItem(CHAT_SESSION_KEY);
                if (legacy) {
                    localStorage.setItem(CHAT_SESSION_KEY, JSON.stringify({ id: legacy, ts: now }));
                    sessionStorage.removeItem(CHAT_SESSION_KEY);
                    return legacy;
                }
                const sid = 'web-' + now + '-' + Math.random().toString(36).slice(2, 8);
                localStorage.setItem(CHAT_SESSION_KEY, JSON.stringify({ id: sid, ts: now }));
                return sid;
            } catch (e) {
                return 'web-' + now;
            }
        }

        function pruneStoredHistoryList(list) {
            const now = Date.now();
            const valid = (Array.isArray(list) ? list : []).filter(item => {
                if (!item || !item.text) return false;
                if (item.ts && (now - Number(item.ts)) > CHAT_RETENTION_MS) return false;
                return true;
            });
            return valid.slice(-CHAT_MAX_ENTRIES);
        }

        function getStoredChatHistory() {
            try {
                let raw = localStorage.getItem(CHAT_HISTORY_KEY);
                if (!raw) {
                    const legacyRaw = sessionStorage.getItem(CHAT_HISTORY_KEY);
                    if (legacyRaw) {
                        raw = legacyRaw;
                        sessionStorage.removeItem(CHAT_HISTORY_KEY);
                    }
                }
                const parsed = raw ? JSON.parse(raw) : [];
                const cleaned = pruneStoredHistoryList(parsed);
                if (Array.isArray(parsed) && cleaned.length !== parsed.length) {
                    localStorage.setItem(CHAT_HISTORY_KEY, JSON.stringify(cleaned));
                }
                return cleaned;
            } catch (e) {
                return [];
            }
        }

        function saveChatHistoryEntry(role, text, products = null) {
            try {
                const now = Date.now();
                const history = getStoredChatHistory();
                const timeLabel = new Date(now).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                history.push({ role, text: String(text || ''), products: products || null, ts: now, time: timeLabel });
                const capped = pruneStoredHistoryList(history);
                localStorage.setItem(CHAT_HISTORY_KEY, JSON.stringify(capped));
            } catch (e) {}
        }

        function clearChatHistory() {
            try {
                localStorage.removeItem(CHAT_HISTORY_KEY);
                localStorage.removeItem(CHAT_SESSION_KEY);
                sessionStorage.removeItem(CHAT_HISTORY_KEY);
                sessionStorage.removeItem(CHAT_SESSION_KEY);
            } catch (e) {}
            const body = document.getElementById('chatMessages');
            if (body) {
                const cfg = shopData.chatbotConfig || {};
                const lang = window.pontPontI18n ? window.pontPontI18n.getLang() : 'my';
                const welcomeText = lang === 'en'
                    ? ((cfg.welcomeMessageEn && cfg.welcomeMessageEn.trim() && !cfg.welcomeMessageEn.startsWith('Hello! Welcome to Pont Pont Handbag Shop Mandalay.')) ? cfg.welcomeMessageEn : t('chat.welcomeDefault'))
                    : ((cfg.welcomeMessageMm && cfg.welcomeMessageMm.trim()) ? cfg.welcomeMessageMm : t('chat.welcomeDefault'));
                body.innerHTML = `
                    <div class="flex gap-2 justify-start">
                        <div class="w-7 h-7 rounded-xl bg-gradient-to-tr from-amber-600 to-amber-500 text-white flex items-center justify-center shrink-0 mt-0.5 text-[10px] font-extrabold shadow-xs">PP</div>
                        <div class="max-w-[80%] bg-white border border-stone-200 text-stone-800 rounded-2xl rounded-bl-none px-3.5 py-2.5 shadow-sm text-xs">
                            <p id="chatbotWelcomeMsg">${escapeHtml(welcomeText)}</p>
                        </div>
                    </div>
                `;
            }
        }

        function restoreChatHistoryUI() {
            const history = getStoredChatHistory();
            history.forEach(item => {
                if (item && item.text) {
                    appendChatMessage(item.role === 'user' ? 'user' : 'bot', item.text, null, false, item.products || null, item.time || null);
                }
            });
        }

        function syncServerChatHistoryIfNeeded(serverTurns) {
            const existing = getStoredChatHistory();
            if (existing.length > 0 || !Array.isArray(serverTurns) || serverTurns.length === 0) return;

            const converted = [];
            let lastSid = null;
            serverTurns.forEach(turn => {
                if (turn.sessionId) lastSid = turn.sessionId;
                const ts = turn.createdAt ? Date.parse(turn.createdAt) : Date.now();
                const safeTs = isNaN(ts) ? Date.now() : ts;
                const timeLabel = new Date(safeTs).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                if (turn.userMessage) {
                    converted.push({ role: 'user', text: String(turn.userMessage), products: null, ts: safeTs, time: timeLabel });
                }
                if (turn.botReply) {
                    converted.push({ role: 'bot', text: String(turn.botReply), products: null, ts: safeTs, time: timeLabel });
                }
            });

            const capped = pruneStoredHistoryList(converted);
            if (capped.length === 0) return;
            try {
                localStorage.setItem(CHAT_HISTORY_KEY, JSON.stringify(capped));
                if (lastSid) {
                    localStorage.setItem(CHAT_SESSION_KEY, JSON.stringify({ id: lastSid, ts: Date.now() }));
                }
            } catch (e) {}

            capped.forEach(item => {
                appendChatMessage(item.role === 'user' ? 'user' : 'bot', item.text, null, false, null, item.time || null);
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            restoreChatHistoryUI();

            // Initialize draggable Live Chat widget and modal
            const btn = document.getElementById('chatbotToggleBtn');
            const win = document.getElementById('chatbotWindow');
            const handle = document.getElementById('chatHeaderDragHandle');

            if (btn) {
                makeDraggable(btn, null, () => toggleChatbot());
            }
            if (win && handle) {
                makeDraggable(win, handle);
            }
        });

        function scrollChatToBottom() {
            const body = document.getElementById('chatMessages');
            if (body) body.scrollTop = body.scrollHeight;
        }

        function sendChatPrompt(promptText) {
            const inp = document.getElementById('chatInput');
            inp.value = promptText;
            handleChatSubmit(new Event('submit'));
        }

        // Helper: Format Chatbot Text (Markdown Bold, Images & Inline Videos)
        function isChatbotVideoUrl(url) {
            return /\.(mp4|webm|mov)(\?.*)?$/i.test(url) || /assets\/uploads\/videos\//i.test(url);
        }

        function renderChatVideoCardHtml(safeHref, label) {
            return `
                <div class="my-2 rounded-2xl overflow-hidden border border-sky-200 bg-stone-900 shadow-xs max-w-full">
                    <video src="${safeHref}" class="w-full max-h-52 object-contain bg-black" controls muted playsinline loop preload="metadata"></video>
                    ${label ? `<div class="px-2.5 py-1.5 bg-white text-[10px] text-stone-700 font-bold truncate flex items-center gap-1"><i data-lucide="video" class="w-3 h-3 text-sky-600"></i> ${label}</div>` : ''}
                </div>
            `;
        }

        function formatChatMessage(text) {
            if (!text) return '';
            let safe = escapeHtml(text);

            // Parse Markdown Media: ![alt](url) -> Video player if mp4/webm/mov, else Image card
            safe = safe.replace(/!\[([^\]]*)\]\((https?:\/\/[^\s)]+|assets\/[^\s)]+)\)/g, function(match, alt, url) {
                const cleanUrl = sanitizeSafeUrl(url);
                const safeHref = escapeHtml(cleanUrl);
                if (isChatbotVideoUrl(cleanUrl)) {
                    return renderChatVideoCardHtml(safeHref, alt);
                }
                return `
                    <div class="my-2 rounded-2xl overflow-hidden border border-stone-200 bg-stone-100 shadow-xs max-w-full">
                        <a href="${safeHref}" target="_blank" rel="noopener noreferrer" class="block">
                            <img src="${safeHref}" alt="${alt}" class="w-full h-44 object-cover hover:scale-[1.02] transition duration-300">
                        </a>
                        ${alt ? `<div class="px-2.5 py-1 bg-white text-[10px] text-stone-600 font-semibold truncate flex items-center gap-1"><i data-lucide="tag" class="w-3 h-3 text-amber-600"></i> ${alt}</div>` : ''}
                    </div>
                `;
            });

            // Parse Markdown Links: [label](url) -> Video player if video link, else clickable anchor
            safe = safe.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+|assets\/[^\s)]+)\)/g, function(match, label, url) {
                const cleanUrl = sanitizeSafeUrl(url);
                const safeHref = escapeHtml(cleanUrl);
                if (isChatbotVideoUrl(cleanUrl)) {
                    return renderChatVideoCardHtml(safeHref, label);
                }
                return `<a href="${safeHref}" target="_blank" rel="noopener noreferrer" class="text-sky-700 underline font-semibold hover:text-sky-900">${label}</a>`;
            });

            // Parse Bold **text**
            safe = safe.replace(/\*\*([^*]+)\*\*/g, '<strong class="font-bold text-stone-900">$1</strong>');

            return safe;
        }

        async function handleChatSubmit(e) {
            if (e) e.preventDefault();
            const inp = document.getElementById('chatInput');
            const query = inp.value.trim();
            if (!query) return;

            const historyForAI = getStoredChatHistory().slice(-8);

            // Append user message
            appendChatMessage('user', query);
            inp.value = '';

            // Show typing indicator
            const typingId = 'typing-' + Date.now();
            const body = document.getElementById('chatMessages');
            const typingDiv = document.createElement('div');
            typingId && (typingDiv.id = typingId);
            typingDiv.className = 'flex items-center gap-2 text-stone-500 text-xs bg-white px-3 py-2 rounded-2xl border border-stone-200 w-fit shadow-xs';
            typingDiv.innerHTML = `<span class="inline-block w-2 h-2 rounded-full bg-amber-500 animate-ping"></span><span>${escapeHtml(t('chat.typing'))}</span>`;
            body.appendChild(typingDiv);
            scrollChatToBottom();

            try {
                const botCfg = shopData.chatbotConfig;
                let gotAiReply = false;

                if (botCfg && botCfg.enabled !== false) {
                    const res = await fetch('api/shop.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            action: 'CHAT_MESSAGE',
                            sessionId: getOrCreateChatSessionId(),
                            message: query,
                            history: historyForAI
                        })
                    });
                    if (res.ok) {
                        const data = await res.json();
                        if (data && (data.reply || data.products)) {
                            const el = document.getElementById(typingId);
                            if (el) el.remove();
                            appendChatMessage('bot', data.reply, null, true, data.products || null);
                            gotAiReply = true;
                        }
                    }
                }

                if (!gotAiReply) {
                    const el = document.getElementById(typingId);
                    if (el) el.remove();
                    const reply = generateChatbotReply(query);
                    appendChatMessage('bot', reply.text, reply.action, true, reply.products || null);
                }
            } catch (err) {
                const el = document.getElementById(typingId);
                if (el) el.remove();
                const reply = generateChatbotReply(query);
                appendChatMessage('bot', reply.text, reply.action, true, reply.products || null);
            }
        }

        function appendChatMessage(sender, text, action, persist = true, products = null, displayTime = null) {
            if (persist) {
                saveChatHistoryEntry(sender === 'user' ? 'user' : 'bot', text, products);
            }
            const body = document.getElementById('chatMessages');
            const time = displayTime || new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            const msgDiv = document.createElement('div');
            msgDiv.className = `flex gap-2 ${sender === 'user' ? 'justify-end' : 'justify-start'}`;

            let actionHtml = '';
            if (action) {
                actionHtml = `
                    <div class="mt-2">
                        <button onclick="${action.onClick}" class="px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 text-[11px] font-bold rounded-xl border border-amber-300 transition">
                            ${action.label}
                        </button>
                    </div>
                `;
            }

            let productsHtml = '';
            if (products && Array.isArray(products) && products.length > 0) {
                productsHtml = `
                    <div class="mt-3 space-y-2 pt-2.5 border-t border-stone-100">
                        <div class="text-[10px] font-bold text-amber-800 flex items-center gap-1">
                            <i data-lucide="sparkles" class="w-3.5 h-3.5 text-amber-600"></i> ${escapeHtml(t('chat.productsHeading'))}
                        </div>
                        <div class="grid grid-cols-1 gap-2">
                            ${products.map(p => `
                                <div class="p-2 rounded-2xl bg-stone-50 border border-stone-200/90 flex items-center gap-3 hover:bg-amber-50/50 transition">
                                    <div class="w-16 h-16 rounded-xl overflow-hidden bg-white border border-stone-200 shrink-0 shadow-xs cursor-pointer" onclick="openProductModal('${escapeHtml(p.id)}')">
                                        <img src="${escapeHtml(p.image)}" alt="${escapeHtml(p.nameMm || p.nameEn)}" class="w-full h-full object-cover hover:scale-105 transition duration-300">
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h5 class="font-bold text-stone-900 text-xs truncate cursor-pointer hover:text-amber-700 transition" onclick="openProductModal('${escapeHtml(p.id)}')">
                                            ${escapeHtml((window.pontPontI18n && window.pontPontI18n.getLang() === 'en') ? (p.nameEn || p.nameMm) : (p.nameMm || p.nameEn))}
                                        </h5>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="text-amber-700 font-extrabold text-xs">${Number(p.price).toLocaleString()} Ks</span>
                                            ${p.originalPrice ? `<span class="text-stone-400 line-through text-[10px]">${Number(p.originalPrice).toLocaleString()} Ks</span>` : ''}
                                        </div>
                                        ${p.wholesalePrice ? `<span class="inline-block mt-0.5 text-[9px] bg-purple-100 text-purple-800 font-bold px-1.5 py-0.5 rounded-md">${escapeHtml(t('chat.wholesaleTag', { price: Number(p.wholesalePrice).toLocaleString() }))}</span>` : ''}
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0">
                                        ${p.hoverVideo ? `
                                            <button onclick="openProductModal('${escapeHtml(p.id)}', null, true)" class="px-2 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-[10px] font-bold shadow-xs transition active:scale-95 flex items-center gap-1" title="ဗီဒီယို ကြည့်မည်">
                                                <i data-lucide="play-circle" class="w-3 h-3"></i> Video
                                            </button>
                                        ` : ''}
                                        <button onclick="openProductModal('${escapeHtml(p.id)}')" class="px-2.5 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-[10px] font-bold shadow-xs transition active:scale-95 flex items-center gap-1" title="${escapeHtml(t('chat.viewBtn'))}">
                                            <i data-lucide="eye" class="w-3 h-3"></i> ${escapeHtml(t('chat.viewBtn'))}
                                        </button>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                `;
            }

            if (sender === 'user') {
                msgDiv.innerHTML = `
                    <div class="max-w-[85%] bg-amber-600 text-white rounded-2xl rounded-br-none px-3.5 py-2.5 shadow-sm text-xs">
                        <p class="whitespace-pre-line">${escapeHtml(text)}</p>
                        <span class="block text-[10px] text-amber-200 text-right mt-1">${time}</span>
                    </div>
                `;
            } else {
                msgDiv.innerHTML = `
                    <div class="w-7 h-7 rounded-xl bg-gradient-to-tr from-amber-600 to-amber-500 text-white flex items-center justify-center shrink-0 mt-0.5 text-[10px] font-extrabold shadow-xs">PP</div>
                    <div class="max-w-[88%] bg-white border border-stone-200 text-stone-800 rounded-2xl rounded-bl-none px-3.5 py-2.5 shadow-sm text-xs">
                        <div class="whitespace-pre-line leading-relaxed">${formatChatMessage(text)}</div>
                        ${productsHtml}
                        ${actionHtml}
                        <span class="block text-[10px] text-stone-400 mt-1.5">${time}</span>
                    </div>
                `;
            }
            body.appendChild(msgDiv);
            scrollChatToBottom();
            lucide.createIcons();
        }

        function generateChatbotReply(query) {
            const q = query.toLowerCase();
            const isEn = window.pontPontI18n && window.pontPontI18n.getLang() === 'en';

            // Videos / Mouse Hover Video
            if (q.includes('video') || q.includes('ဗီဒီယို') || q.includes('hover') || q.includes('မောက်') || q.includes('clip')) {
                const videoProds = (shopData.products || []).filter(p => Boolean(p.hoverVideo)).slice(0, 4);
                if (videoProds.length > 0) {
                    const videoBlocks = videoProds.map(vp => `• **${vp.nameMm || vp.nameEn}** (${Number(vp.price).toLocaleString()} Ks)\n![Video: ${vp.nameMm || vp.nameEn}](${vp.hoverVideo})`).join('\n');
                    return {
                        text: isEn
                            ? `🎬 Here are handbags with hover videos:\n\n${videoBlocks}`
                            : `🎬 ပုံ့ပုံ့ အိတ်ဆိုင်ရှိ Mouse-Hover ဗီဒီယို ပါဝင်သော အိတ်များ ဖြစ်ပါသည်ရှင်:\n\n${videoBlocks}`,
                        products: videoProds,
                        action: { label: isEn ? "🛍️ Browse All Bags" : "🛍️ ဆိုင်ရှိ အိတ်အားလုံး ကြည့်မည်", onClick: "scrollToSectionSmooth('catalogSection'); toggleChatbot();" }
                    };
                }
            }

            // Products & Bag photos
            if (q.includes('အိတ်') || q.includes('ပုံ') || q.includes('photo') || q.includes('pic') || q.includes('ဒီဇိုင်း') || q.includes('design') || q.includes('tote') || q.includes('sling') || q.includes('လွယ်အိတ်') || q.includes('ကျောပိုး') || q.includes('wallet') || q.includes('bag') || q.includes('ပစ္စည်း')) {
                let matched = (shopData.products || []);
                if (q.includes('tote') || q.includes('တုတ်') || q.includes('လက်ဆွဲ')) {
                    matched = matched.filter(p => (p.categoryEn || p.category || '').toLowerCase().includes('tote') || (p.categoryMm || '').includes('လက်ဆွဲ'));
                } else if (q.includes('sling') || q.includes('crossbody') || q.includes('ဘေးလွယ်')) {
                    matched = matched.filter(p => (p.categoryEn || p.category || '').toLowerCase().includes('crossbody') || (p.categoryMm || '').includes('ဘေးလွယ်'));
                } else if (q.includes('shoulder') || q.includes('ပုခုံး')) {
                    matched = matched.filter(p => (p.categoryEn || p.category || '').toLowerCase().includes('shoulder') || (p.categoryMm || '').includes('ပုခုံး'));
                } else if (q.includes('backpack') || q.includes('ကျောပိုး')) {
                    matched = matched.filter(p => (p.categoryEn || p.category || '').toLowerCase().includes('backpack') || (p.categoryMm || '').includes('ကျောပိုး'));
                } else if (q.includes('wallet') || q.includes('ပိုက်ဆံအိတ်') || q.includes('clutch')) {
                    matched = matched.filter(p => (p.categoryEn || p.category || '').toLowerCase().includes('clutch') || (p.categoryMm || '').includes('ပိုက်ဆံအိတ်'));
                }
                const displayProducts = (matched.length > 0 ? matched : (shopData.products || [])).slice(0, 4);

                return {
                    text: isEn
                        ? "👜 Here are popular handbag designs from Pont Pont Handbag Shop (Mandalay).\nClick 'View' on any bag to see colors, sizes, and wholesale pricing."
                        : "👜 ပုံ့ပုံ့ အိတ်ဆိုင် (မန္တလေး) ၏ လူကြိုက်အများဆုံး အိတ်ဒီဇိုင်းများနှင့် ဓာတ်ပုံများ ဖြစ်ပါသည်ရှင်။\nအိတ်တစ်လုံးချင်းစီ၏ အသေးစိတ်နှင့် အရောင်များကို ကြည့်ရှုလိုပါက 'ကြည့်မည်' ကို နှိပ်နိုင်ပါသည်ရှင်။",
                    products: displayProducts,
                    action: { label: isEn ? "🛍️ Browse All Bags" : "🛍️ ဆိုင်ရှိ အိတ်အားလုံး ကြည့်မည်", onClick: "scrollToSectionSmooth('catalogSection'); toggleChatbot();" }
                };
            }

            // Branches / Address
            if (q.includes('လိပ်စာ') || q.includes('ဆိုင်') || q.includes('ပင်မ') || q.includes('address') || q.includes('branch') || q.includes('store')) {
                return {
                    text: isEn
                        ? "🏪 Our 3 Branches in Mandalay:\n\n• Main Branch: 65th Street, Between 107th & 108th Streets, Mandalay\n• Branch (2): 73rd Street, Between 36th & 37th Streets, Mandalay\n• Branch (3): 78th Street (Yangon-Mandalay Hwy), Near Takhun Taing Market\n\n⏰ Open Daily: 8:00 AM – 7:00 PM"
                        : "🏪 မန္တလေးမြို့ ဆိုင်ခွဲ (၃) ဆိုင် လိပ်စာများ:\n\n• ပင်မဆိုင်: ၆၅ လမ်း၊ ၁၀၇×၁၀၈ လမ်းကြား၊ မန္တလေးမြို့\n• ဆိုင်ခွဲ (၂): ၇၃ လမ်း၊ ၃၆×၃၇ လမ်းကြား၊ မန္တလေးမြို့\n• ဆိုင်ခွဲ (၃): ၇၈ လမ်း (ရန်ကုန်-မန္တလေးလမ်း)၊ တံခွန်တိုင်ဈေးအနီး\n\n⏰ ဆိုင်ဖွင့်ချိန်: နေ့စဉ် မနက် 8:00 AM မှ ည 7:00 PM အထိ",
                    action: { label: isEn ? "📍 View Branch Addresses" : "📍 ဆိုင်ခွဲလိပ်စာများ ကြည့်မည်", onClick: "scrollToSectionSmooth('shopFooter'); toggleChatbot();" }
                };
            }

            // Phone / Contact
            if (q.includes('ဖုန်း') || q.includes('ဆက်သွယ်') || q.includes('phone') || q.includes('call') || q.includes('viber') || q.includes('contact')) {
                return {
                    text: isEn
                        ? "📞 Contact Numbers:\n• 09-963000502 (Main / Viber)\n• 09-750072752\n• 09-404448881\n\nAvailable daily from 8:00 AM to 7:00 PM."
                        : "📞 ဆက်သွယ်ရန် ဖုန်းနံပါတ်များ:\n• 09-963000502 (ပင်မဖုန်း / Viber)\n• 09-750072752\n• 09-404448881\n\nနေ့စဉ် မနက် 8:00 မှ ည 7:00 ထိ စုံစမ်းမေးမြန်းနိုင်ပါတယ်ရှင်။",
                    action: { label: isEn ? "📞 Call 09-963000502" : "📞 09-963000502 သို့ ဖုန်းခေါ်မည်", onClick: "window.open('tel:09963000502');" }
                };
            }

            // Delivery
            if (q.includes('ပို့') || q.includes('delivery') || q.includes('ကားဂိတ်') || q.includes('deli') || q.includes('shipping')) {
                return {
                    text: isEn
                        ? "🚚 Delivery Rates:\n• Mandalay Downtown: 2,500 Ks (COD available)\n• Yangon: 3,500 Ks\n• Naypyidaw: 3,500 Ks\n• Other Cities: 4,000 Ks (Same-day Bus Gate Shipping)\n\n⚡ Fast delivery within 1–3 days."
                        : "🚚 ပို့ဆောင်ခနှုန်းထားများ:\n• မန္တလေးမြို့တွင်း: ၂,၅၀၀ ကျပ် (အိမ်အရောက်ငွေချေစနစ် ရပါသည်)\n• ရန်ကုန်မြို့တွင်း: ၃,၅၀၀ ကျပ်\n• နေပြည်တော်: ၃,၅၀၀ ကျပ်\n• နယ်ဝေးမြို့များ: ၄,၀၀၀ ကျပ် (ကားဂိတ်တင် စနစ်)\n\n⚡ အမြန်ဆုံး ၁-၃ ရက်အတွင်း ပို့ဆောင်ပေးပါသည်ရှင်။"
                };
            }

            // Payment
            if (q.includes('ငွေ') || q.includes('kpay') || q.includes('wave') || q.includes('pay') || q.includes('ဘဏ်')) {
                return {
                    text: isEn
                        ? "💰 Payment Methods:\n• KBZPay (09-963000502 - Ma Pont Pont)\n• WavePay (09-963000502 - Ma Pont Pont)\n• Cash on Delivery (Mandalay Downtown)\n• Mobile Banking (KBZ, CB, AYA)\n\nNo extra transfer percentage fee."
                        : "💰 ငွေပေးချေမှု နည်းလမ်းများ:\n• KBZPay (09-963000502 - Ma Pont Pont)\n• WavePay (09-963000502 - Ma Pont Pont)\n• မန္တလေးမြို့တွင်း အိမ်အရောက်ငွေချေ (COD)\n• Mobile Banking (KBZ, CB, AYA)\n\n% ထပ်ဆောင်းပေးရန် မလိုပါရှင်။"
                };
            }

            // Wholesale
            if (q.includes('ကား') || q.includes('လက်ကား') || q.includes('wholesale')) {
                return {
                    text: isEn
                        ? "📦 Wholesale Orders:\nSpecial wholesale pricing is available for resellers (minimum 5–10+ pieces). Please call 09-963000502 for our wholesale catalog and pricing."
                        : "📦 လက်ကား မှာယူမှုများ:\nဆိုင်ရှင်များနှင့် ပြန်လည်ရောင်းချသူများအတွက် အထူးလက်ကားဈေးနှုန်း သီးသန့်ရှိပါသည် (အနည်းဆုံး ၅ လုံးမှ ၁၀ လုံးအထက်)။ လက်ကားကတ်တလောက်နှင့် ဈေးနှုန်းညှိနှိုင်းရန် ဖုန်း 09-963000502 သို့ ဆက်သွယ်ပေးပါရှင်။",
                    action: { label: isEn ? "📞 Call Wholesale Desk" : "📞 လက်ကားဌာန သို့ ခေါ်ဆိုရန်", onClick: "window.open('tel:09963000502');" }
                };
            }

            // Default
            return {
                text: isEn
                    ? "Hello! 🙏 Welcome to Pont Pont Handbag Shop (Main Branch: 65th St, Between 107th & 108th St, Mandalay). Ask us anything about bag designs, pricing, delivery, or wholesale orders."
                    : "မင်္ဂလာပါရှင် 🙏 ပုံ့ပုံ့ အိတ်ဆိုင် (မန္တလေး) ပင်မဆိုင် (၆၅ လမ်း၊ ၁၀၇×၁၀၈ ကြား) မှ ကြိုဆိုပါတယ်။ အိတ်ဒီဇိုင်းများ၊ ဈေးနှုန်း၊ ပို့ဆောင်ခနှင့် ပတ်သက်၍ အသေးစိတ် မေးမြန်းနိုင်ပါသည်ရှင်။",
                action: { label: isEn ? "👜 Browse All Bags" : "👜 အိတ်အားလုံး ကြည့်ရှုမည်", onClick: "scrollToSectionSmooth('catalogSection'); toggleChatbot();" }
            };
        }
    </script>

    <!-- Floating Social Media Contact Box Trigger -->
    <button id="socialContactToggleBtn" type="button" onclick="toggleSocialContactPopup()" aria-expanded="false" class="hidden fixed bottom-4 left-4 sm:bottom-6 sm:left-5 z-40 group flex items-center gap-2 bg-gradient-to-r from-purple-700 via-fuchsia-600 to-amber-600 text-white px-3.5 py-2.5 sm:px-4 sm:py-3 rounded-full shadow-2xl hover:scale-105 active:scale-95 transition-all duration-150 border border-purple-300/40 select-none" title="Viber နှင့် Social Media များမှ ဆက်သွယ်ရန်">
        <span class="relative flex h-2.5 w-2.5">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-300 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-amber-300"></span>
        </span>
        <i data-lucide="share-2" class="w-4 h-4 text-white"></i>
        <span class="text-xs font-bold tracking-wide">ဆက်သွယ်ရန်</span>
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
    <button id="chatbotToggleBtn" data-i18n-title="chat.toggleTitle" class="fixed bottom-4 right-4 sm:bottom-6 sm:right-5 z-50 group flex items-center gap-2 sm:gap-2.5 bg-gradient-to-r from-amber-600 via-rose-600 to-amber-700 text-white px-3.5 py-2.5 sm:px-4 sm:py-3 rounded-full shadow-2xl hover:scale-105 active:scale-95 transition-all duration-150 border border-amber-300/40 cursor-grab active:cursor-grabbing select-none" title="Live Chat ဖွင့်ရန် နှိပ်ပါ (မောက်စ်ဖြင့် ဖိဆွဲ၍ နေရာရွှေ့နိုင်ပါသည်)">
        <span class="relative flex h-3 w-3">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-400"></span>
        </span>
        <i data-lucide="message-circle" class="w-4 h-4 text-white"></i>
        <span class="text-xs font-bold tracking-wide">Live Chat</span>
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
</body>
</html>
