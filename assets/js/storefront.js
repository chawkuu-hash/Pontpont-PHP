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

        let hasTrackedVisit = false;
        let activeCategory = 'All';
        let searchQuery = '';
        const PRODUCTS_PER_PAGE = 25;
        let currentProductPage = 1;
        let cart = []; // Array of { productId, quantity, selectedColor }
        let selectedProductForModal = null;
        let selectedColorForModal = '';
        let appliedPromo = false;
        let appliedCoupon = null;
        let selectedSlipBase64 = null;
        let selectedSlipFile = null;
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
                renderCategorySlideshows();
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
                    renderCategorySlideshows();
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

                if (!shopInitialAuthChecked) {
                    shopInitialAuthChecked = true;
                    if (!shopData.currentUser && window.fbAuthStatusResponse && window.fbAuthStatusResponse.status === 'connected' && window.fbAuthStatusResponse.authResponse) {
                        window.onFbConnected(window.fbAuthStatusResponse, false);
                    }
                }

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

            document.querySelectorAll('#categorySlideshowsSection .category-slideshow-block').forEach((catBlock) => {
                markAppleRevealItem(catBlock, 0);
                catBlock.querySelectorAll('.category-slideshow-track > div').forEach((slide, idx) => {
                    const mediaDelay = Math.min(idx, 3) * 150 + 130;
                    slide.querySelectorAll('img').forEach(img => markAppleRevealMedia(img, mediaDelay));
                });
            });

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
                    currentProductPage = 1;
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
                currentProductPage = 1;
                renderCategories();
                renderMenuCategories();
                renderSideMenuCategories();
                renderCkMenus();
                renderProducts();
                scrollToSectionSmooth('catalogSection');
                return;
            }
            activeCategory = catId;
            currentProductPage = 1;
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
                currentProductPage = 1;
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
            currentProductPage = 1;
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

        function getSocialSvgIcon(platform, sizeClass = 'w-6 h-6') {
            const svgs = {
                Facebook: `<svg class="${sizeClass} fill-current" viewBox="0 0 24 24"><path d="M22 12c0-5.52-4.48-10-10-10S2 6.48 2 12c0 4.99 3.66 9.13 8.44 9.88v-6.99H7.9V12h2.54V9.8c0-2.51 1.49-3.89 3.78-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.77l-.44 2.89h-2.33v6.99C18.34 21.13 22 16.99 22 12z"/></svg>`,
                Messenger: `<svg class="${sizeClass} fill-current" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.14 2 11.25c0 2.91 1.45 5.51 3.73 7.21V22l3.42-1.88c.91.25 1.87.39 2.85.39 5.52 0 10-4.14 10-9.25S17.52 2 12 2zm1 12.46l-2.55-2.72-4.97 2.72 5.47-5.81 2.61 2.72 4.91-2.72-5.47 5.81z"/></svg>`,
                Viber: `<svg class="${sizeClass} fill-current" viewBox="0 0 24 24"><path d="M19.8 4.2C17.9 2.5 15.2 1.8 12 1.8c-3.3 0-6.1.8-8.1 2.4C2 5.7 1.2 7.9 1.2 10.6c0 2.5.9 4.7 2.7 6.3l-.3 3.7c0 .4.4.7.8.5l3.5-1.9c1.3.4 2.7.6 4.1.6 3.3 0 6.1-.8 8.1-2.4 1.9-1.5 2.7-3.7 2.7-6.4 0-2.8-1-5.1-3-6.8zm-3.1 10.6c-.4.9-1.4 1.5-2.3 1.5-.6 0-1.7-.3-3.5-1.3-2.3-1.2-4-3.1-4.8-5.1-.4-.9-.3-1.8.4-2.4.4-.4.9-.6 1.4-.5.4 0 .7.3.9.7l.7 1.5c.2.4.1.8-.2 1.1l-.5.5c.5.9 1.3 1.7 2.3 2.2l.5-.5c.3-.3.7-.4 1.1-.2l1.5.7c.4.2.7.5.7.9.1.4 0 .7-.2.9z"/></svg>`,
                Telegram: `<svg class="${sizeClass} fill-current" viewBox="0 0 24 24"><path d="M9.78 18.65l.28-4.23 7.68-6.92c.34-.31-.07-.46-.52-.19L7.74 13.3 3.64 12c-.88-.25-.89-.86.2-1.3l15.97-6.16c.73-.33 1.43.18 1.15 1.3l-2.72 12.81c-.19.91-.74 1.13-1.5.71L12.6 16.3l-1.99 1.93c-.23.23-.42.42-.83.42z"/></svg>`,
                TikTok: `<svg class="${sizeClass} fill-current" viewBox="0 0 24 24"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1V9.01a6.33 6.33 0 0 0-.79-.05 6.34 6.34 0 0 0-6.34 6.34 6.34 6.34 0 0 0 6.34 6.34 6.34 6.34 0 0 0 6.33-6.34V8.69a8.18 8.18 0 0 0 4.78 1.52V6.75a4.85 4.85 0 0 1-1.01-.06z"/></svg>`,
                Instagram: `<svg class="${sizeClass} fill-current" viewBox="0 0 24 24"><path d="M7.8 2h8.4C19.4 2 22 4.6 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8C4.6 22 2 19.4 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2zm-.2 2A3.6 3.6 0 0 0 4 7.6v8.8C4 18.39 5.61 20 7.6 20h8.8a3.6 3.6 0 0 0 3.6-3.6V7.6C20 5.61 18.39 4 16.4 4H7.6zm9.65 1.5a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5zM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/></svg>`,
                YouTube: `<svg class="${sizeClass} fill-current" viewBox="0 0 24 24"><path d="M23.5 6.19a3.02 3.02 0 0 0-2.12-2.14C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.38.55A3.02 3.02 0 0 0 .5 6.19C0 8.07 0 12 0 12s0 3.93.5 5.81a3.02 3.02 0 0 0 2.12 2.14c1.88.55 9.38.55 9.38.55s7.5 0 9.38-.55a3.02 3.02 0 0 0 2.12-2.14C24 15.93 24 12 24 12s0-3.93-.5-5.81zM9.54 15.57V8.43L15.82 12l-6.28 3.57z"/></svg>`,
                Line: `<svg class="${sizeClass} fill-current" viewBox="0 0 24 24"><path d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386a.63.63 0 0 1-.63-.629V8.108a.63.63 0 0 1 .63-.63h2.386c.349 0 .63.285.63.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016a.63.63 0 0 1-.63.631.63.63 0 0 1-.51-.262l-2.417-3.32v2.952a.63.63 0 0 1-1.26 0V8.108a.63.63 0 0 1 .63-.63c.2 0 .388.096.507.258l2.42 3.322V8.108a.63.63 0 0 1 1.26 0v4.771zm-5.741 0a.63.63 0 0 1-1.26 0V8.108a.63.63 0 0 1 1.26 0v4.771zm-2.466.631H4.917a.63.63 0 0 1-.63-.631V8.108a.63.63 0 0 1 1.26 0v4.141h1.756c.348 0 .63.283.63.631zM12 1C5.373 1 0 5.182 0 10.334c0 4.614 4.243 8.48 9.97 9.211.388.084.916.256 1.049.588.12.301.078.773.039 1.077l-.17 1.022c-.051.302-.24 1.183 1.036.645 1.277-.538 6.891-4.058 9.403-6.946C23.09 14.01 24 12.268 24 10.334 24 5.182 18.627 1 12 1z"/></svg>`,
                Website: `<svg class="${sizeClass} fill-none stroke-current stroke-2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>`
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
                    <a href="${escapeHtml(href)}" title="${escapeHtml(titleTxt + ': ' + v.number)}" class="group rounded-2xl bg-white hover:bg-purple-50/90 border border-purple-200/90 p-3.5 sm:p-4 flex items-center gap-3.5 shadow-xs hover:shadow-md hover:-translate-y-0.5 transition-all min-w-0">
                        <span class="w-12 h-12 rounded-2xl bg-purple-600 text-white flex items-center justify-center shrink-0 shadow-sm group-hover:scale-105 transition">${getSocialSvgIcon('Viber', 'w-6 h-6')}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm sm:text-[15px] font-extrabold text-purple-950 truncate">${escapeHtml(titleTxt)}</p>
                            <p class="text-xs sm:text-[13px] font-mono font-semibold text-purple-700 truncate">${escapeHtml(v.number)}</p>
                        </div>
                        <span class="text-sm font-bold text-purple-400 group-hover:text-purple-700 shrink-0">↗</span>
                    </a>
                `);
            });
            boxLinks.forEach(item => {
                const meta = getSocialPlatformMeta(item.platform);
                const href = sanitizeSafeUrl(normalizeSocialUrl(item.platform, item.url));
                const titleTxt = item.label || item.platform;
                itemsHtml.push(`
                    <a href="${escapeHtml(href)}" target="_blank" rel="noopener noreferrer" title="${escapeHtml(titleTxt)}" class="group rounded-2xl border p-3.5 sm:p-4 flex items-center gap-3.5 shadow-xs hover:shadow-md hover:-translate-y-0.5 transition-all min-w-0 ${meta.bg}">
                        <span class="w-12 h-12 rounded-2xl ${meta.badge} flex items-center justify-center shrink-0 shadow-sm group-hover:scale-105 transition">${getSocialSvgIcon(item.platform, 'w-6 h-6')}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm sm:text-[15px] font-extrabold truncate">${escapeHtml(titleTxt)}</p>
                            <p class="text-xs sm:text-[13px] opacity-75 truncate">${escapeHtml(item.platform)}</p>
                        </div>
                        <span class="text-sm font-bold opacity-50 group-hover:opacity-100 shrink-0">↗</span>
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
            card.className = 'group bg-white rounded-2xl border border-stone-200/80 overflow-hidden shadow-xs hover:shadow-lg transition-all duration-300 flex flex-col justify-between';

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
                return `<button type="button" onclick="previewProductCardColor(event, this, '${escapeHtml(p.id)}', ${idx})" class="relative w-3.5 h-3.5 sm:w-4 sm:h-4 rounded-full border ${borderCls} inline-block transition hover:scale-110" style="background-color: ${escapeHtml(c.hex)};" title="${escapeHtml(c.name)}${cOut ? ' (Out of Stock)' : ''}">${cOut ? '<span class="absolute inset-0 flex items-center justify-center"><span class="w-full h-[1.5px] bg-red-600 rotate-45 block"></span></span>' : ''}</button>`;
            }).join('');

            const isOutOfStock = isProductColorOutOfStock(p, defaultColorObj ? defaultColorObj.name : null);
            const initialImg = (defaultColorObj && defaultColorObj.image) ? defaultColorObj.image : p.image;
            const initialCode = (defaultColorObj && defaultColorObj.code) ? defaultColorObj.code : p.productCode;
            const hasDiscount = p.originalPrice && p.originalPrice > p.price;
            const discountPct = hasDiscount ? Math.round(((p.originalPrice - p.price) / p.originalPrice) * 100) : 0;
            const rankTag = options.rankLabel
                ? `<span class="absolute top-2 left-2 bg-gradient-to-r from-amber-500 to-orange-500 text-stone-950 font-black text-[9px] px-2 py-0.5 rounded-full shadow-md uppercase tracking-wider">${escapeHtml(options.rankLabel)}</span>`
                : (discountPct > 0 && IS_PROMO_PAGE
                    ? `<span class="absolute top-2 left-2 bg-rose-600 text-white font-black text-[9px] px-2 py-0.5 rounded-full shadow-md uppercase tracking-wider">-${discountPct}% OFF</span>`
                    : (p.badge ? `<span class="absolute top-2 left-2 bg-amber-500 text-stone-950 font-black text-[9px] px-2 py-0.5 rounded-full shadow-md uppercase tracking-wider">${escapeHtml(p.badge)}</span>` : ''));

            const subTitle = lang === 'en'
                ? (p.descriptionEn && p.descriptionEn.trim() ? p.descriptionEn.trim() : getLocalizedCategoryLabel(p.category))
                : p.nameMm;
            const hoverVideoUrl = p.hoverVideo ? String(p.hoverVideo).trim() : '';

            card.innerHTML = `
                <div>
                    <!-- Image Container -->
                    <div class="card-media-box relative h-44 sm:h-48 lg:h-52 xl:h-56 w-full bg-stone-50 overflow-hidden cursor-pointer flex items-center justify-center" onclick="openProductModal('${escapeHtml(p.id)}', this.closest('.group')?.dataset?.activeColor || null)">
                        <img src="${escapeHtml(initialImg)}" alt="${escapeHtml(p.nameEn)}${p.nameMm ? ' - ' + escapeHtml(p.nameMm) : ''}" loading="lazy" class="card-main-img w-full h-full object-contain p-1.5 group-hover:scale-105 transition duration-500 ${isOutOfStock ? 'opacity-65 grayscale-[25%]' : ''}">
                        ${hoverVideoUrl ? `<video class="card-hover-video absolute inset-0 w-full h-full object-contain p-1.5 bg-stone-50 opacity-0 pointer-events-none transition-opacity duration-300" muted loop playsinline preload="none" data-hover-video-src="${escapeHtml(hoverVideoUrl)}"></video>` : ''}
                        ${rankTag}
                        <span class="card-oos-badge ${isOutOfStock ? '' : 'hidden'} absolute top-2 right-2 bg-red-600 text-white font-black text-[9px] px-2 py-0.5 rounded-full shadow-md uppercase tracking-wider">${escapeHtml(t('product.outOfStock'))}</span>
                        ${hoverVideoUrl ? `
                            <button type="button" onclick="toggleCardHoverVideo(event, this)" class="card-video-badge absolute bottom-2 left-2 z-10 bg-stone-900/80 hover:bg-stone-900 text-white backdrop-blur-xs px-2 py-0.5 rounded-full text-[10px] font-bold flex items-center gap-1 shadow-md transition">
                                <i data-lucide="play-circle" class="w-3 h-3 text-amber-400"></i>
                                <span class="card-video-badge-text">Video</span>
                            </button>
                        ` : ''}
                        <div class="absolute bottom-2 right-2 bg-white/90 backdrop-blur-xs px-2 py-0.5 rounded-md text-[10px] font-bold text-stone-800 flex items-center gap-1 shadow-xs">
                            <i data-lucide="star" class="w-3 h-3 text-amber-500 fill-amber-500"></i> ${p.rating} (${p.reviewsCount})
                        </div>
                    </div>

                    <!-- Content -->
                    <div class="p-2.5 sm:p-3 space-y-1.5">
                        <div class="flex items-center justify-between gap-1.5">
                            <div class="flex items-center gap-1 flex-wrap">${colorsDots}</div>
                            ${options.showSalesCount && p.salesCount > 0 ? `<span class="text-[9px] sm:text-[10px] font-bold text-amber-800 bg-amber-50 px-1.5 py-0.5 rounded-full">🔥 ${escapeHtml(t('best.soldCount', { count: p.salesCount }))}</span>` : ''}
                        </div>
                        <div>
                            <div class="flex items-center gap-1">
                                ${initialCode ? `<span class="card-product-code text-[9px] sm:text-[10px] font-mono font-bold text-stone-700 bg-stone-100 px-1 py-0.5 rounded flex-shrink-0">${escapeHtml(initialCode)}</span>` : ''}
                                <h3 class="font-extrabold text-stone-900 text-xs sm:text-sm line-clamp-1 group-hover:text-amber-700 transition cursor-pointer" onclick="openProductModal('${escapeHtml(p.id)}', this.closest('.group')?.dataset?.activeColor || null)">${escapeHtml(p.nameEn)}</h3>
                            </div>
                            <p class="text-[11px] sm:text-xs text-stone-500 line-clamp-1 font-medium mt-0.5">${escapeHtml(subTitle)}</p>
                        </div>

                        <div class="pt-0.5">
                            ${p.hidePrice ? (() => {
                                const cPhone = getPrimaryShopPhone();
                                const cTel = String(cPhone || '').replace(/[^0-9+]/g, '');
                                return `
                                    <div class="text-[11px] sm:text-xs font-extrabold text-amber-800">စျေးနှုန်းမေးရန်</div>
                                    <a href="tel:${escapeHtml(cTel)}" onclick="event.stopPropagation()" class="inline-flex items-center gap-1 text-[11px] sm:text-xs font-mono font-black text-stone-900 hover:text-amber-700 hover:underline mt-0.5">📞 ${escapeHtml(cPhone)}</a>
                                `;
                            })() : `
                                <div class="flex items-baseline gap-1.5 flex-wrap">
                                    <span class="text-sm sm:text-base font-black text-amber-900">${p.price.toLocaleString()} Ks</span>
                                    ${p.originalPrice ? `<span class="text-[11px] sm:text-xs text-stone-400 line-through">${p.originalPrice.toLocaleString()} Ks</span>` : ''}
                                </div>
                                ${p.wholesalePrice ? `
                                    <div class="text-[10px] font-extrabold text-purple-700 bg-purple-50 px-2 py-0.5 rounded-md inline-block mt-1">
                                        ${escapeHtml(t('product.wholesaleBadge', { price: p.wholesalePrice.toLocaleString() }))}
                                    </div>
                                ` : ''}
                            `}
                        </div>
                    </div>
                </div>

                <!-- Footer Action -->
                <div class="card-footer-action p-2.5 sm:p-3 pt-0">
                    ${isOutOfStock ? `
                        <button disabled class="w-full py-2 px-3 rounded-xl bg-stone-200 text-stone-500 text-[11px] sm:text-xs font-bold flex items-center justify-center gap-1.5 cursor-not-allowed">
                            <i data-lucide="ban" class="w-3.5 h-3.5"></i>
                            <span class="truncate">${escapeHtml(t('product.outOfStock'))}</span>
                        </button>
                    ` : `
                    <button onclick="quickAddToCart('${escapeHtml(p.id)}', this)" class="w-full py-2 px-3 rounded-xl bg-stone-900 hover:bg-black text-white text-[11px] sm:text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-xs">
                            <i data-lucide="shopping-bag" class="w-3.5 h-3.5 text-amber-400 shrink-0"></i>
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
            const defaultClrObj = getFirstAvailableColor(p);
            const displayImg = (defaultClrObj && defaultClrObj.image && !/pontpont[_-]logo/i.test(defaultClrObj.image) && /pontpont[_-]logo/i.test(p.image || ''))
                ? defaultClrObj.image
                : p.image;
            const hoverVideoUrl = p.hoverVideo ? String(p.hoverVideo).trim() : '';
            card.innerHTML = `
                <div class="card-media-box relative w-24 h-24 sm:w-28 sm:h-28 rounded-xl bg-stone-50 overflow-hidden flex-shrink-0 cursor-pointer flex items-center justify-center" onclick="openProductModal('${escapeHtml(p.id)}')">
                    <img src="${escapeHtml(displayImg)}" alt="${escapeHtml(p.nameEn)}" loading="lazy" class="w-full h-full object-contain p-1 group-hover:scale-105 transition duration-300 ${isOutOfStock ? 'opacity-65 grayscale-[25%]' : ''}">
                    ${hoverVideoUrl ? `<video class="card-hover-video absolute inset-0 w-full h-full object-contain p-1 bg-stone-50 opacity-0 pointer-events-none transition-opacity duration-300" muted loop playsinline preload="none" data-hover-video-src="${escapeHtml(hoverVideoUrl)}"></video>` : ''}
                    ${tagHtml}
                    ${hoverVideoUrl ? `<span class="absolute bottom-1 right-1 bg-stone-900/80 text-white text-[9px] font-bold px-1.5 py-0.5 rounded-full leading-none">▶</span>` : ''}
                </div>
                <div class="flex-1 min-w-0 cursor-pointer" onclick="openProductModal('${escapeHtml(p.id)}')">
                    <h3 class="font-extrabold text-stone-900 text-xs sm:text-sm truncate group-hover:text-amber-700 transition">${escapeHtml(p.nameEn)}</h3>
                    <p class="text-[11px] sm:text-xs text-stone-500 truncate mt-0.5">${escapeHtml(subTitle)}</p>
                    ${p.hidePrice ? (() => {
                        const cPhone = getPrimaryShopPhone();
                        const cTel = String(cPhone || '').replace(/[^0-9+]/g, '');
                        return `
                            <div class="mt-1">
                                <div class="text-[11px] sm:text-xs font-extrabold text-amber-800">စျေးနှုန်းမေးရန်</div>
                                <a href="tel:${escapeHtml(cTel)}" onclick="event.stopPropagation()" class="inline-flex items-center gap-1 text-xs font-mono font-black text-stone-900 hover:text-amber-700 hover:underline">📞 ${escapeHtml(cPhone)}</a>
                                ${options.extraPill ? `<div class="mt-1">${options.extraPill}</div>` : ''}
                            </div>
                        `;
                    })() : `
                        <div class="flex items-center gap-1.5 mt-1.5 flex-wrap">
                            <span class="text-sm sm:text-base font-black text-amber-900">${p.price.toLocaleString()} Ks</span>
                            ${options.showOriginal && p.originalPrice ? `<span class="text-[11px] text-stone-400 line-through">${p.originalPrice.toLocaleString()} Ks</span>` : ''}
                            ${options.extraPill || ''}
                        </div>
                    `}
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
            Object.keys(categorySlideshowState).forEach(key => {
                updateCategorySlidePosition(key);
            });
        });

        // ==================== CATEGORY-WISE SLIDESHOWS (BELOW BEST SELLERS) ====================
        let categorySlideshowState = {};

        function clearAllCategorySlideshowTimers() {
            Object.keys(categorySlideshowState).forEach(key => {
                const st = categorySlideshowState[key];
                if (st && st.timer) {
                    clearInterval(st.timer);
                    st.timer = null;
                }
            });
        }

        function getCategorySlideshowIcon(catId) {
            const id = String(catId || '').toLowerCase();
            if (id.includes('tote') || id.includes('handbag')) return 'shopping-bag';
            if (id.includes('crossbody') || id.includes('sling')) return 'sparkles';
            if (id.includes('shoulder')) return 'gem';
            if (id.includes('clutch') || id.includes('wallet')) return 'wallet';
            if (id.includes('backpack')) return 'backpack';
            return 'layers';
        }

        function updateCategorySlidePosition(key) {
            const st = categorySlideshowState[key];
            if (!st) return;
            const track = document.getElementById(`catSlideTrack_${key}`);
            const dotsEl = document.getElementById(`catSlideDots_${key}`);
            const navControls = document.getElementById(`catSlideNav_${key}`);
            if (!track) return;

            const visible = getBestSellerVisibleCount();
            const maxIdx = Math.max(0, st.total - visible);
            if (st.index > maxIdx) st.index = 0;
            if (st.index < 0) st.index = maxIdx;

            const stepPct = 100 / visible;
            track.style.transform = `translateX(-${st.index * stepPct}%)`;

            if (navControls) {
                navControls.classList.toggle('hidden', maxIdx === 0);
            }

            if (dotsEl) {
                if (maxIdx <= 0) {
                    dotsEl.innerHTML = '';
                } else {
                    const totalPositions = maxIdx + 1;
                    dotsEl.innerHTML = Array.from({ length: totalPositions }, (_, idx) => {
                        const active = idx === st.index;
                        return `<button type="button" onclick="goToCategorySlide('${key}', ${idx})" aria-label="Slide ${idx + 1}" class="h-1.5 rounded-full transition-all cursor-pointer ${active ? 'w-5 bg-amber-600' : 'w-1.5 bg-stone-300 hover:bg-amber-400'}"></button>`;
                    }).join('');
                }
            }
        }

        function nextCategorySlide(key) {
            const st = categorySlideshowState[key];
            if (!st) return;
            const visible = getBestSellerVisibleCount();
            const maxIdx = Math.max(0, st.total - visible);
            if (maxIdx === 0) return;
            st.index = (st.index >= maxIdx) ? 0 : st.index + 1;
            updateCategorySlidePosition(key);
        }

        function prevCategorySlide(key) {
            const st = categorySlideshowState[key];
            if (!st) return;
            const visible = getBestSellerVisibleCount();
            const maxIdx = Math.max(0, st.total - visible);
            if (maxIdx === 0) return;
            st.index = (st.index <= 0) ? maxIdx : st.index - 1;
            updateCategorySlidePosition(key);
        }

        function goToCategorySlide(key, idx) {
            const st = categorySlideshowState[key];
            if (!st) return;
            st.index = idx;
            updateCategorySlidePosition(key);
            startCategoryAutoSlide(key);
        }

        function pauseCategoryAutoSlide(key) {
            const st = categorySlideshowState[key];
            if (st && st.timer) {
                clearInterval(st.timer);
                st.timer = null;
            }
        }

        function startCategoryAutoSlide(key) {
            const st = categorySlideshowState[key];
            if (!st) return;
            pauseCategoryAutoSlide(key);
            const visible = getBestSellerVisibleCount();
            if (st.total > visible) {
                st.timer = setInterval(() => nextCategorySlide(key), st.intervalMs || 4500);
            }
        }

        function selectCategoryFromSlideshow(catId) {
            activeCategory = catId;
            currentProductPage = 1;
            renderCategories();
            renderMenuCategories();
            renderSideMenuCategories();
            renderCkMenus();
            updateHeroMenuActiveState();
            renderProducts();
            scrollToSectionSmooth('catalogSection');
        }

        function renderCategorySlideshows() {
            const container = document.getElementById('categorySlideshowsSection');
            if (!container) return;

            clearAllCategorySlideshowTimers();
            categorySlideshowState = {};
            container.innerHTML = '';

            if (IS_PROMO_PAGE) {
                container.classList.add('hidden');
                return;
            }

            const allProducts = shopData.products || [];
            const rawCategories = (shopData.categories || []).filter(c => c && String(c.id).toLowerCase() !== 'all');
            if (allProducts.length === 0 || rawCategories.length === 0) {
                container.classList.add('hidden');
                return;
            }

            const lang = window.pontPontI18n ? window.pontPontI18n.getLang() : 'my';
            let renderedCount = 0;

            rawCategories.forEach((cat, catIdx) => {
                const catProducts = allProducts.filter(p => String(p.category || '').toLowerCase() === String(cat.id).toLowerCase());
                if (catProducts.length === 0) return;

                // Prioritize in-stock & real-photo items first while preserving featured order
                const sortedForShowcase = [...catProducts].sort((a, b) => {
                    const aStock = isWholeProductOutOfStock(a) ? 0 : 1;
                    const bStock = isWholeProductOutOfStock(b) ? 0 : 1;
                    if (bStock !== aStock) return bStock - aStock;
                    const aPhoto = (a.hasUploadedImage || Boolean(getProductRealPhotoForChat(a))) ? 1 : 0;
                    const bPhoto = (b.hasUploadedImage || Boolean(getProductRealPhotoForChat(b))) ? 1 : 0;
                    if (bPhoto !== aPhoto) return bPhoto - aPhoto;
                    return (b.salesCount || 0) - (a.salesCount || 0);
                });

                const showcaseItems = sortedForShowcase.slice(0, 10);
                const key = `cat_${catIdx}`;
                categorySlideshowState[key] = {
                    catId: cat.id,
                    index: 0,
                    total: showcaseItems.length,
                    timer: null,
                    intervalMs: 4300 + (catIdx * 400)
                };

                const titleText = lang === 'en'
                    ? (cat.labelEn || cat.labelMm || cat.id)
                    : (cat.labelMm && cat.labelEn && cat.labelMm !== cat.labelEn
                        ? `${cat.labelMm} (${cat.labelEn})`
                        : (cat.labelMm || cat.labelEn || cat.id));
                const subtitleText = t('catSlide.subtitle', { total: catProducts.length.toLocaleString() });
                const viewAllText = t('catSlide.viewAll', { total: catProducts.length.toLocaleString() });
                const iconName = getCategorySlideshowIcon(cat.id);

                const block = document.createElement('div');
                block.className = 'category-slideshow-block space-y-2.5';
                block.innerHTML = `
                    <div class="category-slideshow-header flex items-center justify-between flex-wrap gap-2 bg-gradient-to-r from-amber-50/90 via-white to-stone-50 px-4 py-2.5 rounded-2xl border border-amber-200/70">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-xl bg-amber-600 text-white flex items-center justify-center shadow-xs shrink-0">
                                <i data-lucide="${escapeHtml(iconName)}" class="w-4 h-4"></i>
                            </div>
                            <div class="min-w-0">
                                <h2 class="text-sm sm:text-base font-extrabold text-stone-900 truncate">${escapeHtml(titleText)}</h2>
                                <p class="text-[11px] text-stone-500 font-medium truncate">${escapeHtml(subtitleText)}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 ml-auto">
                            <button type="button" data-view-cat="${escapeHtml(cat.id)}" class="category-slideshow-viewall inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-white hover:bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-extrabold transition shadow-xs cursor-pointer">
                                <span>${escapeHtml(viewAllText)}</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </button>
                            <div id="catSlideNav_${key}" class="category-slideshow-nav flex items-center gap-1.5">
                                <button type="button" onclick="prevCategorySlide('${key}')" title="${escapeHtml(t('ann.prevTitle'))}" class="w-8 h-8 rounded-full bg-white border border-amber-200 text-stone-700 hover:bg-amber-50 flex items-center justify-center shadow-xs transition active:scale-95 cursor-pointer">
                                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                                </button>
                                <button type="button" onclick="nextCategorySlide('${key}')" title="${escapeHtml(t('ann.nextTitle'))}" class="w-8 h-8 rounded-full bg-white border border-amber-200 text-stone-700 hover:bg-amber-50 flex items-center justify-center shadow-xs transition active:scale-95 cursor-pointer">
                                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div id="catSlideWrapper_${key}" class="relative overflow-hidden py-0.5">
                        <div id="catSlideTrack_${key}" class="category-slideshow-track flex -mx-1.5 transition-transform duration-500 ease-out"></div>
                    </div>
                    <div id="catSlideDots_${key}" class="flex items-center justify-center gap-1.5 pt-0.5"></div>
                `;

                container.appendChild(block);

                const viewAllBtn = block.querySelector('.category-slideshow-viewall');
                if (viewAllBtn) {
                    viewAllBtn.addEventListener('click', () => selectCategoryFromSlideshow(cat.id));
                }

                const wrapperEl = block.querySelector(`#catSlideWrapper_${key}`);
                if (wrapperEl) {
                    wrapperEl.addEventListener('mouseenter', () => pauseCategoryAutoSlide(key));
                    wrapperEl.addEventListener('mouseleave', () => startCategoryAutoSlide(key));
                    let touchStartX = 0;
                    wrapperEl.addEventListener('touchstart', (e) => {
                        touchStartX = e.touches[0].clientX;
                        pauseCategoryAutoSlide(key);
                    }, { passive: true });
                    wrapperEl.addEventListener('touchend', (e) => {
                        const diffX = e.changedTouches[0].clientX - touchStartX;
                        if (Math.abs(diffX) > 40) {
                            if (diffX < 0) nextCategorySlide(key);
                            else prevCategorySlide(key);
                        }
                        startCategoryAutoSlide(key);
                    }, { passive: true });
                }

                const trackEl = block.querySelector(`#catSlideTrack_${key}`);
                showcaseItems.forEach((p) => {
                    const slide = document.createElement('div');
                    slide.className = 'w-full sm:w-1/2 lg:w-1/3 xl:w-1/4 flex-shrink-0 px-2';
                    const pCode = getProductCodesDisplayForChat(p);
                    const tagLabel = p.badge || (pCode ? pCode.split(',')[0].trim() : '');
                    slide.appendChild(buildCompactShowcaseCard(p, {
                        tagText: tagLabel,
                        tagClass: p.badge ? 'bg-amber-500 text-stone-950' : 'bg-stone-900/85 text-amber-300 font-mono',
                        showOriginal: true,
                        extraPill: p.salesCount > 0 ? `<span class="text-[10px] font-bold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded">${escapeHtml(t('best.soldCount', { count: p.salesCount }))}</span>` : ''
                    }));
                    trackEl.appendChild(slide);
                });

                updateCategorySlidePosition(key);
                startCategoryAutoSlide(key);
                renderedCount++;
            });

            if (renderedCount > 0) {
                container.classList.remove('hidden');
            } else {
                container.classList.add('hidden');
            }

            lucide.createIcons();
            syncAppleRevealAnimations(isAppleRevealTheme(shopData.theme));
        }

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
                renderProductsPagination(0, 0);
                return;
            } else {
                empty.classList.add('hidden');
            }

            const totalItems = filtered.length;
            const totalPages = Math.max(1, Math.ceil(totalItems / PRODUCTS_PER_PAGE));
            if (currentProductPage > totalPages) currentProductPage = totalPages;
            if (currentProductPage < 1) currentProductPage = 1;

            const startIdx = (currentProductPage - 1) * PRODUCTS_PER_PAGE;
            const pageItems = filtered.slice(startIdx, startIdx + PRODUCTS_PER_PAGE);

            pageItems.forEach(p => {
                container.appendChild(buildProductCard(p));
            });

            renderProductsPagination(totalItems, totalPages);
            lucide.createIcons();
            syncAppleRevealAnimations(isAppleRevealTheme(shopData.theme));
        }

        function goToProductPage(page) {
            const next = Number(page);
            if (!Number.isFinite(next) || next < 1 || next === currentProductPage) return;
            currentProductPage = next;
            renderProducts();
            scrollToSectionSmooth('catalogSection');
        }

        function renderProductsPagination(totalItems, totalPages) {
            const pagEl = document.getElementById('productsPagination');
            if (!pagEl) return;
            if (totalItems === 0 || totalPages <= 1) {
                pagEl.innerHTML = '';
                pagEl.classList.add('hidden');
                return;
            }

            pagEl.classList.remove('hidden');
            const lang = window.pontPontI18n ? window.pontPontI18n.getLang() : 'my';
            const pages = [];
            if (totalPages <= 7) {
                for (let i = 1; i <= totalPages; i++) pages.push(i);
            } else {
                pages.push(1);
                if (currentProductPage > 3) pages.push('...');
                const startP = Math.max(2, currentProductPage - 1);
                const endP = Math.min(totalPages - 1, currentProductPage + 1);
                for (let i = startP; i <= endP; i++) pages.push(i);
                if (currentProductPage < totalPages - 2) pages.push('...');
                pages.push(totalPages);
            }

            const prevDisabled = currentProductPage <= 1;
            const nextDisabled = currentProductPage >= totalPages;

            const pageButtons = pages.map(pg => {
                if (pg === '...') {
                    return `<span class="px-2 py-1.5 text-xs font-bold text-stone-400 select-none">...</span>`;
                }
                const active = pg === currentProductPage;
                return `<button type="button" onclick="goToProductPage(${pg})" class="min-w-[36px] h-9 px-2.5 rounded-xl text-xs font-extrabold transition ${active ? 'bg-amber-600 text-white shadow-md shadow-amber-600/25' : 'bg-white border border-stone-200 text-stone-700 hover:border-amber-400 hover:text-amber-700'}">${pg}</button>`;
            }).join('');

            const infoText = lang === 'en'
                ? `Page ${currentProductPage} of ${totalPages} (${totalItems} items)`
                : `စာမျက်နှာ ${currentProductPage} / ${totalPages} (စုစုပေါင်း ${totalItems} ခု)`;

            pagEl.innerHTML = `
                <div class="flex items-center justify-center flex-wrap gap-1.5">
                    <button type="button" ${prevDisabled ? 'disabled' : `onclick="goToProductPage(${currentProductPage - 1})"`} class="h-9 px-3 rounded-xl text-xs font-bold flex items-center gap-1 border transition ${prevDisabled ? 'bg-stone-100 border-stone-200 text-stone-400 cursor-not-allowed' : 'bg-white border-stone-200 text-stone-700 hover:border-amber-400 hover:text-amber-700'}">
                        <i data-lucide="chevron-left" class="w-4 h-4"></i>
                        <span class="hidden sm:inline">${lang === 'en' ? 'Prev' : 'ရှေ့'}</span>
                    </button>
                    ${pageButtons}
                    <button type="button" ${nextDisabled ? 'disabled' : `onclick="goToProductPage(${currentProductPage + 1})"`} class="h-9 px-3 rounded-xl text-xs font-bold flex items-center gap-1 border transition ${nextDisabled ? 'bg-stone-100 border-stone-200 text-stone-400 cursor-not-allowed' : 'bg-white border-stone-200 text-stone-700 hover:border-amber-400 hover:text-amber-700'}">
                        <span class="hidden sm:inline">${lang === 'en' ? 'Next' : 'နောက်'}</span>
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </button>
                </div>
                <div class="text-xs font-semibold text-stone-500">${infoText}</div>
            `;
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
                    ? `<button disabled class="w-full py-2 px-3 rounded-xl bg-stone-200 text-stone-500 text-[11px] sm:text-xs font-bold flex items-center justify-center gap-1.5 cursor-not-allowed">
                            <i data-lucide="ban" class="w-3.5 h-3.5"></i>
                            <span class="truncate">${escapeHtml(t('product.outOfStock'))}</span>
                       </button>`
                    : `<button onclick="quickAddToCart('${escapeHtml(p.id)}', this)" class="w-full py-2 px-3 rounded-xl bg-stone-900 hover:bg-black text-white text-[11px] sm:text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-xs">
                            <i data-lucide="shopping-bag" class="w-3.5 h-3.5 text-amber-400 shrink-0"></i>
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
                b.className = `relative w-3.5 h-3.5 sm:w-4 sm:h-4 rounded-full border ${ringCls} inline-block transition hover:scale-110`;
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
            const modalPriceEl = document.getElementById('modalProductPrice');
            const modalOrigEl = document.getElementById('modalProductOriginalPrice');
            if (p.hidePrice) {
                const cPhone = getPrimaryShopPhone();
                const cTel = String(cPhone || '').replace(/[^0-9+]/g, '');
                if (modalPriceEl) {
                    modalPriceEl.innerHTML = `<span class="text-base sm:text-lg font-extrabold text-amber-800">စျေးနှုန်းမေးရန်</span> <a href="tel:${escapeHtml(cTel)}" class="inline-flex items-center gap-1 text-base sm:text-lg font-mono font-black text-stone-900 hover:text-amber-700 underline ml-1">📞 ${escapeHtml(cPhone)}</a>`;
                }
                if (modalOrigEl) modalOrigEl.innerText = '';
            } else {
                if (modalPriceEl) modalPriceEl.innerText = p.price.toLocaleString() + ' Ks';
                if (modalOrigEl) modalOrigEl.innerText = p.originalPrice ? (p.originalPrice.toLocaleString() + ' Ks') : '';
            }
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
            selectedSlipFile = file;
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
            selectedSlipFile = null;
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
            if ((selectedSlipFile || selectedSlipBase64) && currentPm.type !== 'cod') {
                try {
                    let slipRes;
                    if (selectedSlipFile) {
                        const fd = new FormData();
                        fd.append('action', 'UPLOAD_SLIP');
                        fd.append('slip', selectedSlipFile);
                        slipRes = await fetch('api/shop.php', {
                            method: 'POST',
                            body: fd
                        });
                    } else {
                        slipRes = await fetch('api/shop.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ action: 'UPLOAD_SLIP', slip_data: selectedSlipBase64 })
                        });
                    }
                    const slipData = await slipRes.json();
                    if (slipData && slipData.ok && slipData.url) {
                        uploadedSlipUrl = slipData.url;
                    } else {
                        alert((slipData && slipData.error) || 'ငွေလွှဲပြေစာ ပုံတင်ခြင်း မအောင်မြင်ပါ။ ပုံဖိုင်ကို ပြန်လည်စစ်ဆေးပြီး ထပ်မံကြိုးစားပေးပါ။');
                        return;
                    }
                } catch (e) {
                    console.error('Slip upload error:', e);
                    alert('ငွေလွှဲပြေစာ ပုံတင်ခြင်း မအောင်မြင်ပါ။ အင်တာနက်ချိတ်ဆက်မှုကို စစ်ဆေးပြီး ထပ်မံကြိုးစားပေးပါ။');
                    return;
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
            const modal = document.getElementById('authModal');
            modal.classList.remove('hidden');
            switchAuthTab('login');
            if (typeof FB !== 'undefined' && FB.XFBML && typeof FB.XFBML.parse === 'function') {
                try { FB.XFBML.parse(modal); } catch (e) {}
            }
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

        let shopInitialAuthChecked = false;
        let fbAuthSyncInFlight = false;
        let fbAutoSyncAttempted = false;

        async function syncFacebookAuthToShop(authResponse, isManualClick = false) {
            if (!authResponse || !authResponse.accessToken || fbAuthSyncInFlight) return;
            fbAuthSyncInFlight = true;
            const fbBtn = document.getElementById('fbLoginBtn');
            const fbBtnText = document.getElementById('fbLoginBtnText');
            if (isManualClick && fbBtn && fbBtnText) {
                fbBtn.disabled = true;
                fbBtn.classList.add('opacity-75');
                fbBtnText.innerText = t('auth.fbConnecting');
            }
            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'FACEBOOK_LOGIN',
                        accessToken: authResponse.accessToken,
                        userID: authResponse.userID || '',
                        signedRequest: authResponse.signedRequest || '',
                        expiresIn: authResponse.expiresIn || ''
                    })
                });
                const data = await res.json();
                if (res.ok && data.ok && data.user) {
                    try { localStorage.removeItem('pontpont_fb_manual_logout'); } catch (e) {}
                    shopData.currentUser = data.user;
                    if (data.db && data.db.orders) {
                        shopData.orders = data.db.orders;
                    }
                    closeAuthModal();
                    updateUserUI();
                    loadShopData();
                    if (isManualClick) {
                        alert(t('auth.loginSuccess', { name: data.user.name }));
                    }
                } else if (isManualClick) {
                    alert(data.error || t('auth.loginError'));
                }
            } catch (err) {
                if (isManualClick) {
                    alert('Error: ' + err);
                }
            } finally {
                fbAuthSyncInFlight = false;
                if (fbBtn && fbBtnText) {
                    fbBtn.disabled = false;
                    fbBtn.classList.remove('opacity-75');
                    fbBtnText.innerText = t('auth.fbLoginBtn');
                }
            }
        }

        window.onFbConnected = function (response, isManual = false) {
            if (!response || response.status !== 'connected' || !response.authResponse) return;
            if (isManual) {
                syncFacebookAuthToShop(response.authResponse, true);
                return;
            }
            if (!shopInitialAuthChecked || shopData.currentUser || fbAutoSyncAttempted) return;
            let loggedOutManually = false;
            try {
                loggedOutManually = localStorage.getItem('pontpont_fb_manual_logout') === '1';
            } catch (e) {}
            if (loggedOutManually) return;
            fbAutoSyncAttempted = true;
            syncFacebookAuthToShop(response.authResponse, false);
        };

        function loginWithFacebook() {
            try { localStorage.removeItem('pontpont_fb_manual_logout'); } catch (e) {}
            if (typeof FB === 'undefined' || typeof FB.login !== 'function') {
                alert(t('auth.fbSdkBlocked'));
                return;
            }
            FB.getLoginStatus(function (statusRes) {
                if (typeof statusChangeCallback === 'function') {
                    statusChangeCallback(statusRes);
                }
                if (statusRes && statusRes.status === 'connected' && statusRes.authResponse) {
                    syncFacebookAuthToShop(statusRes.authResponse, true);
                } else {
                    const loginOpts = window.PONTPONT_FB_CONFIG_ID
                        ? { config_id: window.PONTPONT_FB_CONFIG_ID }
                        : { scope: 'public_profile,email' };
                    FB.login(function (loginRes) {
                        if (typeof statusChangeCallback === 'function') {
                            statusChangeCallback(loginRes);
                        }
                        if (loginRes && loginRes.status === 'connected' && loginRes.authResponse) {
                            syncFacebookAuthToShop(loginRes.authResponse, true);
                        }
                    }, loginOpts);
                }
            });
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
                    try { localStorage.removeItem('pontpont_fb_manual_logout'); } catch (err) {}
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
                    try { localStorage.removeItem('pontpont_fb_manual_logout'); } catch (err) {}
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
            try { localStorage.setItem('pontpont_fb_manual_logout', '1'); } catch (e) {}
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
                    'Completed': 'bg-emerald-100 text-emerald-800',
                    'Cancelled': 'bg-red-100 text-red-800'
                };
                const card = document.createElement('div');
                card.className = 'p-3 rounded-2xl bg-white border border-stone-200 text-xs space-y-2';
                const itemsText = o.items.map(i => `${escapeHtml(i.nameEn)} (${escapeHtml(i.selectedColor)}) x ${Number(i.quantity) || 1}`).join(', ');
                const slipBtnHtml = o.paymentSlip
                    ? `<button type="button" onclick="openStorefrontSlipModal('${escapeHtml(o.id)}', false)" class="mt-1 inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 font-bold text-[11px] transition cursor-pointer">🧾 ပြေစာပုံ ကြည့်ရန်</button>`
                    : '';
                card.innerHTML = `
                    <div class="flex items-center justify-between">
                        <span class="font-mono font-bold text-stone-900">${escapeHtml(o.id)}</span>
                        <span class="px-2.5 py-0.5 rounded-full font-bold ${statusColors[o.status] || 'bg-stone-100'}">${escapeHtml(o.status)}</span>
                    </div>
                    <div class="text-stone-600">
                        <p>${itemsText}</p>
                        <p class="mt-1 font-bold text-stone-900">ကျသင့်ငွေ: ${Number(o.total || 0).toLocaleString()} Ks (${escapeHtml(o.paymentMethod)})</p>
                        ${slipBtnHtml}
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
- Delivery: Delivery fees vary by location; if asked about delivery fee, reply politely that delivery fees vary by region/location and ask them to call 09-963000502 ("ပို့ဆောင်ခ လေးတွေက နေရာဒေသအလိုက် ကွာခြားလို့ ဖုန်းလေးဆက်ပြီး မေးပေးပါနော်").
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

        let activeStorefrontSlipOrderId = null;

        function openStorefrontSlipModal(orderId, allowAdminVerify = false) {
            const o = (shopData.orders || []).find(x => x.id === orderId);
            if (!o) return;
            activeStorefrontSlipOrderId = o.id;
            const modal = document.getElementById('storefrontSlipModal');
            if (!modal) return;
            document.getElementById('sfSlipOrderInfo').innerText = `Order #${o.id} • ${o.customerName} (${o.phone}) • ${Number(o.total || 0).toLocaleString()} Ks (${o.paymentMethod})`;
            const img = document.getElementById('sfSlipImg');
            if (o.paymentSlip) {
                img.src = o.paymentSlip;
                img.classList.remove('hidden');
            } else {
                img.classList.add('hidden');
            }
            document.getElementById('sfSlipTxRef').innerText = `Ref: ${o.transactionRef || 'N/A'}`;
            const st = String(o.slipStatus || (o.paymentSlip ? 'pending' : 'none')).toLowerCase();
            const stBadge = document.getElementById('sfSlipStatusBadge');
            if (stBadge) {
                if (st === 'verified') {
                    stBadge.className = 'px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-bold text-[11px]';
                    stBadge.innerText = '✅ ပြေစာ အတည်ပြုပြီး';
                } else if (st === 'rejected') {
                    stBadge.className = 'px-2.5 py-1 rounded-lg bg-red-100 text-red-700 font-bold text-[11px]';
                    stBadge.innerText = '✕ ပြေစာ ပယ်ချထားသည်';
                } else {
                    stBadge.className = 'px-2.5 py-1 rounded-lg bg-amber-100 text-amber-900 font-bold text-[11px]';
                    stBadge.innerText = '⏳ ပြေစာ စစ်ဆေးဆဲ';
                }
            }
            const adminActions = document.getElementById('sfSlipAdminActions');
            const isAdminUser = Boolean(shopData.currentUser && (shopData.currentUser.role === 'admin' || shopData.currentUser.role === 'sale_admin'));
            if (adminActions) {
                adminActions.classList.toggle('hidden', !(allowAdminVerify && isAdminUser));
            }
            modal.classList.remove('hidden');
            lucide.createIcons();
        }

        function closeStorefrontSlipModal() {
            const modal = document.getElementById('storefrontSlipModal');
            if (modal) modal.classList.add('hidden');
            activeStorefrontSlipOrderId = null;
        }

        async function handleStorefrontVerifySlip(slipStatus, confirmOrder = false) {
            if (!activeStorefrontSlipOrderId) return;
            try {
                const payload = {
                    action: 'VERIFY_ORDER_SLIP',
                    orderId: activeStorefrontSlipOrderId,
                    slipStatus: slipStatus
                };
                if (confirmOrder) payload.orderStatus = 'Confirmed';
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    alert((data && data.error) || 'ပြေစာ စစ်ဆေးမှု မအောင်မြင်ပါ');
                    return;
                }
                closeStorefrontSlipModal();
                await loadShopData();
                renderAdminOrders();
            } catch (err) {
                alert(err);
            }
        }

        function renderAdminOrders() {
            const container = document.getElementById('adminOrdersTable');
            container.innerHTML = '';
            (shopData.orders || []).forEach(o => {
                const div = document.createElement('div');
                div.className = 'p-3.5 rounded-2xl bg-stone-50 border border-stone-200 text-xs space-y-2';
                const itemsText = (o.items || []).map(i => `${escapeHtml(i.nameEn)} (${escapeHtml(i.selectedColor)}) x ${Number(i.quantity) || 1}`).join(', ');
                const refText = o.transactionRef ? `(Ref: ${escapeHtml(o.transactionRef)})` : '';
                const st = String(o.slipStatus || (o.paymentSlip ? 'pending' : 'none')).toLowerCase();
                let slipRowHtml = '';
                if (o.paymentSlip) {
                    const stPill = st === 'verified'
                        ? `<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">✅ ပြေစာစစ်ပြီး</span>`
                        : (st === 'rejected'
                            ? `<span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-bold text-[10px]">✕ ပြေစာပယ်ချ</span>`
                            : `<span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 font-bold text-[10px]">⏳ ပြေစာစစ်ရန်</span>`);
                    slipRowHtml = `
                        <div class="pt-2 border-t border-stone-200/70 flex items-center justify-between flex-wrap gap-2">
                            <div class="flex items-center gap-2">
                                <img src="${escapeHtml(o.paymentSlip)}" alt="Slip" onclick="openStorefrontSlipModal('${escapeHtml(o.id)}', true)" class="w-10 h-12 object-cover rounded-lg border border-stone-300 cursor-pointer">
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-stone-800">ငွေလွှဲပြေစာ</span>
                                        ${stPill}
                                    </div>
                                    ${o.slipVerifiedBy ? `<p class="text-[10px] text-stone-500">စစ်ဆေးသူ: ${escapeHtml(o.slipVerifiedBy)}</p>` : ''}
                                </div>
                            </div>
                            <button type="button" onclick="openStorefrontSlipModal('${escapeHtml(o.id)}', true)" class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs cursor-pointer transition">🔍 ပြေစာ စစ်ဆေးမည်</button>
                        </div>
                    `;
                }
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
                                <option value="Completed" ${o.status === 'Completed' ? 'selected' : ''}>Completed (ပြီးစီးပြီး)</option>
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
                    ${slipRowHtml}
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
            if (!container) return;
            container.innerHTML = '';
            const hasUploadedImg = (p) => {
                if (typeof p.hasUploadedImage === 'boolean') return p.hasUploadedImage;
                const img = String(p.image || '').trim();
                if (img && !img.toLowerCase().includes('pontpont_logo.jpg')) return true;
                return Array.isArray(p.colors) && p.colors.some(c => {
                    const ci = String(c && c.image ? c.image : '').trim();
                    return ci && !ci.toLowerCase().includes('pontpont_logo.jpg');
                });
            };
            const sorted = [...(shopData.products || [])].map((p, idx) => ({ p, idx })).sort((a, b) => {
                const aImg = hasUploadedImg(a.p), bImg = hasUploadedImg(b.p);
                const aEd = Boolean(a.p.updatedAt || a.p.createdAt || a.p.lastAction);
                const bEd = Boolean(b.p.updatedAt || b.p.createdAt || b.p.lastAction);
                const tA = (aImg && aEd) ? 0 : (aImg ? 1 : (aEd ? 2 : 3));
                const tB = (bImg && bEd) ? 0 : (bImg ? 1 : (bEd ? 2 : 3));
                if (tA !== tB) return tA - tB;
                if (tA <= 2) {
                    const msA = Date.parse(a.p.updatedAt || a.p.createdAt || '') || 0;
                    const msB = Date.parse(b.p.updatedAt || b.p.createdAt || '') || 0;
                    if (msA !== msB) return msB - msA;
                }
                return a.idx - b.idx;
            }).map(x => x.p);

            sorted.forEach(p => {
                const hasImg = hasUploadedImg(p);
                const div = document.createElement('div');
                div.className = `flex items-center gap-3 p-3 rounded-2xl bg-stone-50 border ${hasImg ? 'border-emerald-200' : 'border-stone-200'} text-xs`;
                div.innerHTML = `
                    <img src="${escapeHtml(p.image)}" class="w-12 h-12 rounded-xl object-cover border border-stone-200">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            ${p.productCode ? `<span class="bg-stone-900 text-amber-300 font-mono font-bold px-1.5 py-0.5 rounded text-[10px]">${escapeHtml(p.productCode)}</span>` : ''}
                            <h5 class="font-bold text-stone-900 truncate">${escapeHtml(p.nameEn)}</h5>
                            ${hasImg ? `<span class="bg-emerald-100 text-emerald-800 font-bold px-1.5 py-0.5 rounded text-[10px]">📷 ပုံတင်ပြီး</span>` : ''}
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
            if (document.getElementById('pFormBadge')) document.getElementById('pFormBadge').value = p.badge || '';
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
                badge: document.getElementById('pFormBadge')?.value || null,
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

        function isRealProductPhotoUrl(url) {
            const u = String(url || '').trim();
            if (!u) return false;
            if (/pontpont[_-]logo/i.test(u)) return false;
            return true;
        }

        function getProductRealPhotoForChat(p) {
            if (!p) return '';
            if (p.hasUploadedImage === false) return '';
            if (isRealProductPhotoUrl(p.image)) return String(p.image).trim();
            if (Array.isArray(p.colors)) {
                const clrWithImg = p.colors.find(c => c && isRealProductPhotoUrl(c.image));
                if (clrWithImg) return String(clrWithImg.image).trim();
            }
            return '';
        }

        function getProductCodesDisplayForChat(p) {
            if (!p) return '';
            if (p.productCode && String(p.productCode).trim()) return String(p.productCode).trim();
            if (Array.isArray(p.colors)) {
                const codes = p.colors.map(c => c && c.code ? String(c.code).trim() : '').filter(Boolean);
                if (codes.length > 0) return Array.from(new Set(codes)).join(', ');
            }
            return '';
        }

        function formatChatMessage(text) {
            if (!text) return '';
            let safe = escapeHtml(text);

            // Parse Markdown Media: ![alt](url) -> Video player if mp4/webm/mov, else Image card (never show placeholder logo as bag photo)
            safe = safe.replace(/!\[([^\]]*)\]\((https?:\/\/[^\s)]+|assets\/[^\s)]+)\)/g, function(match, alt, url) {
                const cleanUrl = sanitizeSafeUrl(url);
                const safeHref = escapeHtml(cleanUrl);
                if (isChatbotVideoUrl(cleanUrl)) {
                    return renderChatVideoCardHtml(safeHref, alt);
                }
                if (!isRealProductPhotoUrl(cleanUrl)) {
                    return `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-stone-100 text-stone-600 border border-stone-200 text-[11px] font-bold">📷 လက်ရှိ ဓာတ်ပုံ မရှိသေးပါ</span>`;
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

            // Parse inline `code`
            safe = safe.replace(/`([^`]+)`/g, '<code class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 font-mono font-bold text-amber-950 text-[11px]">$1</code>');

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
                            ${products.map(p => {
                                const realPhoto = getProductRealPhotoForChat(p);
                                const codeLabel = getProductCodesDisplayForChat(p);
                                const isOos = Boolean(p.outOfStock) || (typeof p.stock === 'number' && p.stock <= 0);
                                const thumbHtml = realPhoto
                                    ? `<div class="w-16 h-16 rounded-xl overflow-hidden bg-white border border-stone-200 shrink-0 shadow-xs cursor-pointer" onclick="openProductModal('${escapeHtml(p.id)}')">
                                           <img src="${escapeHtml(realPhoto)}" alt="${escapeHtml(p.nameMm || p.nameEn)}" class="w-full h-full object-cover hover:scale-105 transition duration-300">
                                       </div>`
                                    : `<div class="w-16 h-16 rounded-xl bg-stone-100 border border-dashed border-stone-300 shrink-0 flex flex-col items-center justify-center text-stone-500 text-[9px] font-bold text-center leading-tight px-1 cursor-pointer" onclick="openProductModal('${escapeHtml(p.id)}')" title="ဓာတ်ပုံ မရှိသေးပါ">
                                           <i data-lucide="image-off" class="w-4 h-4 mb-0.5 text-stone-400"></i>
                                           <span>ပုံမရှိသေးပါ</span>
                                       </div>`;
                                return `
                                <div class="p-2 rounded-2xl bg-stone-50 border border-stone-200/90 flex items-center gap-3 hover:bg-amber-50/50 transition">
                                    ${thumbHtml}
                                    <div class="flex-1 min-w-0">
                                        <h5 class="font-bold text-stone-900 text-xs truncate cursor-pointer hover:text-amber-700 transition" onclick="openProductModal('${escapeHtml(p.id)}')">
                                            ${escapeHtml((window.pontPontI18n && window.pontPontI18n.getLang() === 'en') ? (p.nameEn || p.nameMm) : (p.nameMm || p.nameEn))}
                                        </h5>
                                        ${codeLabel ? `<p class="text-[10px] font-mono font-bold text-stone-600 truncate mt-0.5">Code: ${escapeHtml(codeLabel)}</p>` : ''}
                                        ${(p.hidePrice || Number(p.price || 0) <= 0) ? (() => {
                                            const cPhone = getPrimaryShopPhone();
                                            const cTel = String(cPhone || '').replace(/[^0-9+]/g, '');
                                            return `<div class="mt-0.5 text-[11px] font-extrabold text-amber-800">စျေးနှုန်းမေးရန် • <a href="tel:${escapeHtml(cTel)}" class="font-mono font-black text-stone-900 underline">📞 ${escapeHtml(cPhone)}</a></div>`;
                                        })() : `
                                            <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                                <span class="text-amber-700 font-extrabold text-xs">${Number(p.price).toLocaleString()} Ks</span>
                                                ${p.originalPrice ? `<span class="text-stone-400 line-through text-[10px]">${Number(p.originalPrice).toLocaleString()} Ks</span>` : ''}
                                                ${isOos ? `<span class="text-[9px] bg-red-100 text-red-700 font-bold px-1.5 py-0.5 rounded">ပစ္စည်းပြတ်</span>` : ''}
                                            </div>
                                            ${p.wholesalePrice ? `<span class="inline-block mt-0.5 text-[9px] bg-purple-100 text-purple-800 font-bold px-1.5 py-0.5 rounded-md">${escapeHtml(t('chat.wholesaleTag', { price: Number(p.wholesalePrice).toLocaleString() }))}</span>` : ''}
                                        `}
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
                            `;}).join('')}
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
            const normDigits = String(query || '').replace(/[၀-၉]/g, d => String(d.charCodeAt(0) - 0x1040));
            const q = normDigits.toLowerCase().trim();
            const isEn = window.pontPontI18n && window.pontPontI18n.getLang() === 'en';
            const allProds = shopData.products || [];

            // 1. Exact ID Code / Product Name lookup in shopData.products
            const codeMatches = q.match(/\b(?:pp-(?:item|bag)-[a-z0-9\-]+|[a-z]{1,6}[-_]\d{2,8}(?:-\d{1,4})?|\d{4,10}(?:-\d{1,4})?)\b/gi) || [];
            const validCodeCands = codeMatches.filter(c => !/^09\d{7,9}$/.test(c));
            if (validCodeCands.length > 0) {
                const codeFound = allProds.filter(p => {
                    const pCodes = [p.id, p.productCode, ...((p.colors || []).map(c => c && c.code))].filter(Boolean).join(',').toLowerCase();
                    return validCodeCands.some(cand => pCodes.includes(cand.toLowerCase()));
                });
                if (codeFound.length === 0) {
                    return {
                        text: isEn
                            ? `Code (${validCodeCands.join(', ')}) was not found in our current database. Please double-check the ID code or call 09-963000502.`
                            : `လူကြီးမင်း မေးမြန်းထားသော Code (**${validCodeCands.join(', ')}**) ကို လက်ရှိ ဆိုင်၏ Database စာရင်းထဲတွင် ရှာမတွေ့ပါရှင် 🙏\nCode နံပါတ် သို့မဟုတ် အိတ်အမည်ကို ပြန်လည်စစ်ဆေး၍ မေးမြန်းနိုင်ပါသည်။`
                    };
                }
                const topFound = codeFound.slice(0, 4);
                const lines = topFound.map(p => {
                    const codeTxt = getProductCodesDisplayForChat(p) || '-';
                    const priceTxt = (p.hidePrice || Number(p.price || 0) <= 0) ? 'ဈေးနှုန်း ဖုန်းဖြင့် မေးမြန်းရန် (09-963000502)' : `${Number(p.price).toLocaleString()} Ks`;
                    const realImg = getProductRealPhotoForChat(p);
                    const photoTxt = realImg ? `![${p.nameMm || p.nameEn}](${realImg})` : '📷 ဓာတ်ပုံ: လက်ရှိ ဤပစ္စည်းအတွက် ပုံမရှိသေးပါ';
                    return `• **${p.nameMm || p.nameEn}**\n  - 🆔 Code: \`${codeTxt}\`\n  - 💰 ဈေးနှုန်း: **${priceTxt}**\n  - ${photoTxt}`;
                }).join('\n\n');
                return {
                    text: (isEn ? "👜 Exact product details from our database:\n\n" : "👜 Database စာရင်းအရ ကိုက်ညီသော ပစ္စည်းအချက်အလက် အတိအကျမှာ -\n\n") + lines,
                    products: topFound
                };
            }

            // Videos / Mouse Hover Video
            if (q.includes('video') || q.includes('ဗီဒီယို') || q.includes('hover') || q.includes('မောက်') || q.includes('clip')) {
                const videoProds = allProds.filter(p => Boolean(p.hoverVideo)).slice(0, 4);
                if (videoProds.length > 0) {
                    const videoBlocks = videoProds.map(vp => {
                        const codeTxt = getProductCodesDisplayForChat(vp);
                        const priceTxt = (vp.hidePrice || Number(vp.price || 0) <= 0) ? 'ဈေးနှုန်းမေးရန်' : `${Number(vp.price).toLocaleString()} Ks`;
                        return `• **${vp.nameMm || vp.nameEn}**${codeTxt ? ` [Code: \`${codeTxt}\`]` : ''} (${priceTxt})\n![Video: ${vp.nameMm || vp.nameEn}](${vp.hoverVideo})`;
                    }).join('\n');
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
            if (q.includes('အိတ်') || q.includes('ပုံ') || q.includes('photo') || q.includes('pic') || q.includes('ဒီဇိုင်း') || q.includes('design') || q.includes('tote') || q.includes('sling') || q.includes('လွယ်အိတ်') || q.includes('ကျောပိုး') || q.includes('wallet') || q.includes('bag') || q.includes('ပစ္စည်း') || q.includes('ဈေး') || q.includes('စျေး') || q.includes('code') || q.includes('ကုဒ်')) {
                let matched = allProds;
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
                const withRealPhotos = matched.filter(p => Boolean(getProductRealPhotoForChat(p)));
                const displayProducts = (withRealPhotos.length > 0 ? withRealPhotos : (matched.length > 0 ? matched : allProds)).slice(0, 4);

                return {
                    text: isEn
                        ? "👜 Here are handbag designs from our database with exact codes and prices.\nYou can also ask by specific Bag Name or ID Code."
                        : "👜 ပုံ့ပုံ့ အိတ်ဆိုင် Database စာရင်းရှိ အိတ်ဒီဇိုင်းများ၊ ID Code နှင့် ဈေးနှုန်းအတိအကျ ဖြစ်ပါသည်ရှင်။\nသိလိုသော အိတ်အမည် သို့မဟုတ် ID Code နံပါတ်ဖြင့်လည်း တိုက်ရိုက် မေးမြန်းနိုင်ပါသည်ရှင်။",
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
                        ? "Delivery fees vary by location, so please give us a call at 09-963000502 to inquire!"
                        : "ပို့ဆောင်ခ လေးတွေက နေရာဒေသအလိုက် ကွာခြားလို့ ဖုန်းလေးဆက်ပြီး မေးပေးပါနော် 📞 09-963000502",
                    action: { label: isEn ? "📞 Call 09-963000502" : "📞 09-963000502 သို့ ဖုန်းခေါ်မည်", onClick: "window.open('tel:09963000502');" }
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
                    : "မင်္ဂလာပါရှင် 🙏 ပုံ့ပုံ့ အိတ်ဆိုင် (မန္တလေး) ပင်မဆိုင် (၆၅ လမ်း၊ ၁၀၇×၁၀၈ ကြား) မှ ကြိုဆိုပါတယ်။ အိတ်ဒီဇိုင်းများနှင့် ဈေးနှုန်းများနှင့် ပတ်သက်၍ အသေးစိတ် မေးမြန်းနိုင်ပါသည်ရှင်။",
                action: { label: isEn ? "👜 Browse All Bags" : "👜 အိတ်အားလုံး ကြည့်ရှုမည်", onClick: "scrollToSectionSmooth('catalogSection'); toggleChatbot();" }
            };
        }
