        function escapeHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        let shopData = {
            products: [],
            categories: [],
            announcements: [],
            orders: [],
            users: [],
            usersCount: 0,
            coupons: [],
            settings: {},
            currentUser: null,
            theme: 'luxury-gold'
        };

        let currentTab = 'overview';
        let initialTabResolved = false;
        let currentOrderFilter = 'ALL';
        let orderSearchQuery = '';

        const VALID_ADMIN_TABS = [
            'overview', 'orders', 'reports', 'products', 'product-records',
            'categories', 'announcements', 'chat-history', 'users', 'coupons',
            'payments', 'theme', 'settings', 'chatbot', 'marketing', 'community'
        ];

        const TAB_GUIDE_SECTIONS = {
            'overview': 'sec-2',
            'orders': 'sec-3',
            'reports': 'sec-4',
            'products': 'sec-5',
            'product-records': 'sec-6',
            'categories': 'sec-8',
            'announcements': 'sec-8',
            'coupons': 'sec-9',
            'payments': 'sec-9',
            'users': 'sec-10',
            'theme': 'sec-11',
            'settings': 'sec-11',
            'chatbot': 'sec-12',
            'chat-history': 'sec-13',
            'marketing': 'sec-14',
            'community': 'sec-15'
        };

        function getRequestedTabFromUrl() {
            try {
                const params = new URLSearchParams(window.location.search);
                const qTab = (params.get('tab') || '').trim();
                if (VALID_ADMIN_TABS.includes(qTab)) return qTab;
                const hTab = (window.location.hash || '').replace(/^#/, '').trim();
                if (VALID_ADMIN_TABS.includes(hTab)) return hTab;
            } catch (e) {}
            return null;
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', () => {
            loadData();
        });

        async function loadData(showSpin = false) {
            if (showSpin) {
                document.getElementById('refreshIcon').classList.add('animate-spin');
            }
            try {
                const res = await fetch('api/shop.php');
                const data = await res.json();
                shopData = data;

                // Check Admin authorization (Main Admin or Sale Admin)
                if (!shopData.currentUser || !isAnyAdminRole(shopData.currentUser.role)) {
                    document.getElementById('loginScreen').classList.remove('hidden');
                } else {
                    document.getElementById('loginScreen').classList.add('hidden');
                    document.getElementById('adminUserName').innerText = shopData.currentUser.name || 'Admin';
                    document.getElementById('adminUserEmail').innerText = shopData.currentUser.email || '';
                    renderAll();
                    if (!initialTabResolved) {
                        initialTabResolved = true;
                        const requestedTab = getRequestedTabFromUrl();
                        if (requestedTab) {
                            switchTab(requestedTab);
                        }
                    }
                }
            } catch (err) {
                console.error("Failed to load admin data:", err);
            } finally {
                if (showSpin) {
                    setTimeout(() => {
                        document.getElementById('refreshIcon').classList.remove('animate-spin');
                    }, 500);
                }
            }
        }

        const MAIN_ADMIN_ONLY_TABS = ['users', 'theme', 'settings', 'chatbot'];

        function isAnyAdminRole(role) {
            return role === 'admin' || role === 'sale_admin';
        }

        function isMainAdmin() {
            return Boolean(shopData.currentUser && shopData.currentUser.role === 'admin');
        }

        function applyRolePermissions() {
            const mainAdmin = isMainAdmin();
            const roleBadge = document.getElementById('adminUserRoleBadge');
            if (roleBadge) {
                roleBadge.innerText = mainAdmin ? 'Main Admin' : 'Sale Admin';
                roleBadge.className = mainAdmin
                    ? 'px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-300 text-[9px] font-extrabold whitespace-nowrap'
                    : 'px-1.5 py-0.5 rounded bg-sky-500/20 text-sky-300 text-[9px] font-extrabold whitespace-nowrap';
            }

            MAIN_ADMIN_ONLY_TABS.forEach(tabName => {
                const navBtn = document.getElementById('nav-' + tabName);
                const pane = document.getElementById('pane-' + tabName);
                if (navBtn) {
                    if (mainAdmin) navBtn.classList.remove('hidden');
                    else navBtn.classList.add('hidden');
                }
                if (pane && !mainAdmin) {
                    pane.classList.add('hidden');
                }
            });

            if (!mainAdmin && MAIN_ADMIN_ONLY_TABS.includes(currentTab)) {
                switchTab('overview');
            }
        }

        async function handleAdminLogin(e) {
            e.preventDefault();
            const email = document.getElementById('loginEmail').value.trim();
            const password = document.getElementById('loginPassword').value;
            const errBox = document.getElementById('loginError');
            const submitBtn = document.getElementById('loginSubmitBtn');

            errBox.classList.add('hidden');
            submitBtn.disabled = true;
            submitBtn.innerHTML = `<span>စစ်ဆေးနေပါသည်...</span>`;

            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'LOGIN', email, password })
                });
                const data = await res.json();
                if (res.ok && data.ok) {
                    if (!isAnyAdminRole(data.user.role)) {
                        errBox.innerText = 'ဤအကောင့်သည် Admin အကောင့် မဟုတ်ပါ။ Admin အကောင့်ဖြင့်သာ ဝင်ရောက်နိုင်ပါသည်။';
                        errBox.classList.remove('hidden');
                    } else {
                        document.getElementById('loginScreen').classList.add('hidden');
                        loadData();
                    }
                } else {
                    errBox.innerText = data.error || 'အီးမေးလ် သို့မဟုတ် စကားဝှက် မှားယွင်းနေပါသည်။';
                    errBox.classList.remove('hidden');
                }
            } catch (err) {
                errBox.innerText = 'ချိတ်ဆက်မှု မအောင်မြင်ပါ။ ပြန်လည်ကြိုးစားပါ။';
                errBox.classList.remove('hidden');
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = `<i data-lucide="log-in" class="w-4 h-4"></i><span>အကောင့်ဝင်မည်</span>`;
                lucide.createIcons();
            }
        }

        async function handleLogout() {
            if (!confirm('Admin Dashboard မှ ထွက်ရန် သေချာပါသလား?')) return;
            try {
                await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'LOGOUT' })
                });
                window.location.href = 'index.php';
            } catch (err) {
                window.location.href = 'index.php';
            }
        }

        function toggleAdminSidebar(open) {
            const sidebar = document.getElementById('adminSidebar');
            const backdrop = document.getElementById('adminSidebarBackdrop');
            if (!sidebar) return;
            if (open) {
                sidebar.classList.remove('-translate-x-full');
                if (backdrop) backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                if (backdrop) backdrop.classList.add('hidden');
            }
        }

        function switchTab(tab) {
            if (!VALID_ADMIN_TABS.includes(tab)) {
                tab = 'overview';
            }
            if (!isMainAdmin() && MAIN_ADMIN_ONLY_TABS.includes(tab)) {
                tab = 'overview';
            }
            currentTab = tab;
            toggleAdminSidebar(false);
            document.querySelectorAll('.pane').forEach(el => el.classList.add('hidden'));
            const targetPane = document.getElementById('pane-' + tab);
            if (targetPane) targetPane.classList.remove('hidden');

            // Update context-sensitive Admin Guide link & clean URL query param
            const guideLink = document.getElementById('topAdminGuideLink');
            if (guideLink) {
                const guideSec = TAB_GUIDE_SECTIONS[tab] || 'sec-1';
                guideLink.setAttribute('href', 'admin-guide.php#' + guideSec);
            }
            try {
                const url = new URL(window.location.href);
                if (tab === 'overview') {
                    url.searchParams.delete('tab');
                } else {
                    url.searchParams.set('tab', tab);
                }
                url.hash = '';
                window.history.replaceState({}, '', url.pathname + url.search);
            } catch (e) {}

            // Nav active states
            document.querySelectorAll('.nav-btn').forEach(btn => {
                btn.className = 'nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition text-stone-400 hover:bg-stone-800 hover:text-white';
            });
            const activeBtn = document.getElementById('nav-' + tab);
            if (activeBtn) {
                activeBtn.className = 'nav-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl transition bg-amber-600 text-white';
            }

            // Update top bar titles
            const titles = {
                'overview': ['ခြုံငုံသုံးသပ်ချက် (Overview)', 'အရောင်းအချက်အလက်များနှင့် လုပ်ငန်းအကျဉ်းချုပ်'],
                'orders': ['အော်ဒါများ စီမံခန့်ခွဲမှု (Orders)', 'မှာယူထားသော အော်ဒါများကို အတည်ပြုခြင်းနှင့် ပို့ဆောင်ခြင်း'],
                'products': ['ကုန်ပစ္စည်းများ စီမံခြင်း (Products)', 'ပစ္စည်းအသစ်ထည့်သွင်းခြင်း၊ ဈေးနှုန်းနှင့် ပစ္စည်းအခြေအနေ (Out of Stock) စီမံခြင်း'],
                'product-records': ['ယနေ့တင်သော Product များ (Record)', 'နေ့စဉ် ပုံတင်ပြီး / Edit ပြုလုပ်ထားသော ကုန်ပစ္စည်း မှတ်တမ်းများ (Date အလိုက် Record ကြည့်ရှုခြင်း)'],
                'categories': ['အမျိုးအစားများ စီမံခန့်ခွဲမှု (Categories)', 'အိတ်အမျိုးအစား အသစ်ထည့်သွင်းခြင်းနှင့် စီမံခြင်း'],
                'announcements': ['သတင်းနှင့် ပရိုးမိုးရှင်းများ (News)', 'စတိုးဆိုင် ကြေညာချက်များနှင့် Discount ကူပွန်များ'],
                'chat-history': ['User AI Chat မှတ်တမ်း (AI Chat History)', 'ဝယ်ယူသူများနှင့် AI Chatbot စကားပြောဆိုထားသည့် မှတ်တမ်းများကို ကြည့်ရှုစစ်ဆေးခြင်း'],
                'users': ['အသုံးပြုသူ စာရင်း (Users)', 'အကောင့်ဖွင့်ထားသူများနှင့် Role သတ်မှတ်ခြင်း'],
                'coupons': ['လျှော့ဈေး ကူပွန်များ (Coupons)', 'ဝယ်ယူသူများ အသုံးပြုနိုင်သော Discount Coupon ကုဒ်များ'],
                'payments': ['ငွေပေးချေမှု နည်းလမ်းများ (Payment Methods)', 'ဝယ်ယူသူများ အသုံးပြုနိုင်သော ဘဏ်အကောင့်၊ KPay နှင့် ငွေချေနည်းလမ်းများ စီမံခြင်း'],
                'theme': ['ဆိုင် Theme ဒီဇိုင်း (Store Theme)', 'စတိုးဆိုင်၏ အရောင်နှင့် Layout ဒီဇိုင်း ပြောင်းလဲခြင်း'],
                'settings': ['ဆိုင် ဆက်တင်များနှင့် အသိပေးစနစ် (Settings)', 'ဆိုင်အချက်အလက်များနှင့် Telegram အော်ဒါအသိပေးစနစ် ပြင်ဆင်ခြင်း'],
                'reports': ['အရောင်း စာရင်းချုပ် (Sales Reports)', 'အပတ်စဉ်နှင့် လစဉ် အရောင်းစာရင်း၊ ဘဏ္ဍာရေး အစီရင်ခံစာနှင့် စာရင်းချုပ် ထုတ်ယူခြင်း'],
                'chatbot': ['AI Chatbot ဆက်တင်များ (AI Assistant)', 'ဖောက်သည်များနှင့် ၂၄ နာရီ စကားပြောဆိုမည့် AI Provider (Gemini / OpenAI / Groq) နှင့် Prompt များကို စီမံခြင်း'],
                'marketing': ['AI Digital Marketing Plan Studio', 'Chat အတွက် ထည့်သွင်းထားသော Gemini API ဖြင့် Marketing Plan, Content Calendar, Ad Copy နှင့် Promo Strategy များ ရေးဆွဲခြင်း'],
                'community': ['Community ထိန်းသိမ်းရေး (Moderation)', 'အပျက်သဘောဆောင်သူ၊ ရိုင်းစိုင်းသူများကို Mute/Ban ပြုလုပ်ခြင်းနှင့် တားမြစ်စကားလုံးများ စီမံခြင်း']
            };
            if (titles[tab]) {
                document.getElementById('pageTitle').innerText = titles[tab][0];
                document.getElementById('pageSubtitle').innerText = titles[tab][1];
            }

            if (tab === 'community') {
                loadCommunityModerationData();
            }
            if (tab === 'chat-history') {
                loadChatLogs();
            }
            if (tab === 'marketing') {
                populateMarketingProductOptions();
                loadMarketingPlans();
            }
            if (tab === 'product-records') {
                renderProductRecords();
            }

            lucide.createIcons();
        }

        function renderAll() {
            applyRolePermissions();
            updateStats();
            renderOrders();
            renderReports();
            renderProducts();
            renderProductRecords();
            renderCategories();
            renderAnnouncements();
            renderCoupons();
            renderPaymentMethods();
            if (isMainAdmin()) {
                renderUsers();
                renderTheme();
                renderSettings();
                renderChatbot();
            }
            if (currentTab === 'chat-history') {
                loadChatLogs();
            }
            populateProductCategoryDropdown();
            lucide.createIcons();
        }

        function updateStats() {
            const orders = shopData.orders || [];
            const rev = orders.reduce((sum, o) => sum + (o.status !== 'Cancelled' ? o.total : 0), 0);
            document.getElementById('statRevenue').innerText = rev.toLocaleString() + ' Ks';
            document.getElementById('statOrders').innerText = orders.length;
            document.getElementById('statProducts').innerText = (shopData.products || []).length;
            document.getElementById('statUsers').innerText = shopData.usersCount || 0;

            // Web Traffic Stats
            const t = shopData.traffic || {};
            const setTxtIf = (id, val) => { const el = document.getElementById(id); if (el) el.innerText = val; };
            setTxtIf('statTrafficTodayVisitors', Number(t.todayVisitors || 0).toLocaleString() + ' ဦး');
            setTxtIf('statTrafficTodayViews', `(${Number(t.todayViews || 0).toLocaleString()} ကြိမ်)`);
            setTxtIf('statTrafficWeekVisitors', Number(t.weekVisitors || 0).toLocaleString() + ' ဦး');
            setTxtIf('statTrafficWeekViews', `(${Number(t.weekViews || 0).toLocaleString()} ကြိမ်)`);
            setTxtIf('statTrafficMonthVisitors', Number(t.monthVisitors || 0).toLocaleString() + ' ဦး');
            setTxtIf('statTrafficMonthViews', `(${Number(t.monthViews || 0).toLocaleString()} ကြိမ်)`);
            setTxtIf('statTrafficTotalVisitors', Number(t.totalVisitors || 0).toLocaleString() + ' ဦး');
            setTxtIf('statTrafficTotalViews', `(${Number(t.totalViews || 0).toLocaleString()} ကြိမ်)`);
            setTxtIf('statTrafficSplit', `Home: ${Number(t.homeViews || 0).toLocaleString()} • Promotions: ${Number(t.promoViews || 0).toLocaleString()}`);
            setTxtIf('badgeChatSessionsCount', Number(shopData.chatSessionsCount || 0).toLocaleString());

            const chartEl = document.getElementById('overviewTrafficChart');
            if (chartEl) {
                const daily = Array.isArray(t.daily) ? t.daily : [];
                const maxViews = Math.max(1, ...daily.map(d => Number(d.pageViews || 0)));
                chartEl.innerHTML = daily.map(d => {
                    const pv = Number(d.pageViews || 0);
                    const uv = Number(d.uniqueVisitors || 0);
                    const pct = pv > 0 ? Math.max(12, Math.round((pv / maxViews) * 100)) : 4;
                    return `
                        <div class="flex flex-col items-center justify-end h-full gap-1" title="${escapeHtml(d.date)}: ${uv} visitors / ${pv} views">
                            <span class="text-[10px] font-bold text-stone-600 leading-none">${uv}/${pv}</span>
                            <div class="w-full max-w-[34px] bg-sky-200/60 rounded-t-lg overflow-hidden flex items-end h-14">
                                <div class="w-full bg-gradient-to-t from-sky-600 to-sky-400 rounded-t-lg transition-all duration-300" style="height:${pct}%"></div>
                            </div>
                            <span class="text-[10px] font-semibold text-stone-500 leading-none">${escapeHtml(d.label)}</span>
                        </div>
                    `;
                }).join('');
            }

            document.getElementById('badgeOrdersCount').innerText = orders.length;
            document.getElementById('badgeProductsCount').innerText = (shopData.products || []).length;
            const todayBadgeEl = document.getElementById('badgeTodayProductsCount');
            if (todayBadgeEl) {
                const todayYmd = getMyanmarTodayDateStr();
                const todayRecCount = (shopData.productRecords || []).filter(r => r.recordDate === todayYmd).length;
                todayBadgeEl.innerText = todayRecCount;
            }
            if (document.getElementById('badgeCategoriesCount')) {
                document.getElementById('badgeCategoriesCount').innerText = (shopData.categories || []).length;
            }
            if (document.getElementById('badgeCouponsCount')) {
                document.getElementById('badgeCouponsCount').innerText = (shopData.coupons || []).length;
            }

            // Weekly & Monthly calculations for Overview Cards
            const now = new Date();

            // This week: Monday to Sunday
            const currMonday = new Date(now);
            const currDay = currMonday.getDay();
            const dayDiff = currMonday.getDate() - currDay + (currDay === 0 ? -6 : 1);
            currMonday.setDate(dayDiff);
            currMonday.setHours(0, 0, 0, 0);

            const currSunday = new Date(currMonday);
            currSunday.setDate(currMonday.getDate() + 6);
            currSunday.setHours(23, 59, 59, 999);

            const weekOrders = orders.filter(o => {
                const od = new Date(o.createdAt);
                return od >= currMonday && od <= currSunday;
            });
            const weekRev = weekOrders.reduce((sum, o) => sum + (o.status !== 'Cancelled' ? Number(o.total || 0) : 0), 0);
            const weekDelivered = weekOrders.filter(o => o.status === 'Delivered' || o.status === 'Completed').length;

            const wkRangeEl = document.getElementById('overviewWeekRange');
            if (wkRangeEl) {
                wkRangeEl.innerText = `${currMonday.getDate()}/${currMonday.getMonth()+1} မှ ${currSunday.getDate()}/${currSunday.getMonth()+1} အထိ`;
            }
            if (document.getElementById('overviewWeekRev')) {
                document.getElementById('overviewWeekRev').innerText = weekRev.toLocaleString() + ' Ks';
                document.getElementById('overviewWeekOrders').innerText = weekOrders.length;
                document.getElementById('overviewWeekDelivered').innerText = weekDelivered;
            }

            // This month: 1st of month to end of month
            const monthStart = new Date(now.getFullYear(), now.getMonth(), 1, 0, 0, 0);
            const monthEnd = new Date(now.getFullYear(), now.getMonth() + 1, 0, 23, 59, 59);

            const monthOrders = orders.filter(o => {
                const od = new Date(o.createdAt);
                return od >= monthStart && od <= monthEnd;
            });
            const monthRev = monthOrders.reduce((sum, o) => sum + (o.status !== 'Cancelled' ? Number(o.total || 0) : 0), 0);
            const monthDelivered = monthOrders.filter(o => o.status === 'Delivered' || o.status === 'Completed').length;

            const monthsMm = ['ဇန်နဝါရီ', 'ဖေဖော်ဝါရီ', 'မတ်', 'ဧပြီ', 'မေ', 'ဇွန်', 'ဇူလိုင်', 'ဩဂုတ်', 'စက်တင်ဘာ', 'အောက်တိုဘာ', 'နိုဝင်ဘာ', 'ဒီဇင်ဘာ'];
            const moRangeEl = document.getElementById('overviewMonthRange');
            if (moRangeEl) {
                moRangeEl.innerText = `${now.getFullYear()} ${monthsMm[now.getMonth()]} (၁ ရက် မှ ${monthEnd.getDate()} ရက် အထိ)`;
            }
            if (document.getElementById('overviewMonthRev')) {
                document.getElementById('overviewMonthRev').innerText = monthRev.toLocaleString() + ' Ks';
                document.getElementById('overviewMonthOrders').innerText = monthOrders.length;
                document.getElementById('overviewMonthDelivered').innerText = monthDelivered;
            }

            // Overview recent 5 orders
            const recentContainer = document.getElementById('overviewRecentOrders');
            recentContainer.innerHTML = '';
            const recent = orders.slice(0, 5);
            if (recent.length === 0) {
                recentContainer.innerHTML = `<p class="text-stone-400 text-xs py-4 text-center">အော်ဒါ မရှိသေးပါ။</p>`;
            } else {
                recent.forEach(o => {
                    const div = document.createElement('div');
                    div.className = 'flex items-center justify-between flex-wrap gap-2 p-3.5 rounded-2xl bg-stone-50 border border-stone-100 text-xs';
                    const slipSt = getOrderSlipStatus(o);
                    let overviewSlipPill = '';
                    if (o.paymentSlip) {
                        if (slipSt === 'verified') {
                            overviewSlipPill = `<button type="button" onclick="viewPaymentSlip('${escapeHtml(o.id)}')" class="px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-bold hover:bg-emerald-200 transition cursor-pointer">✅ ပြေစာစစ်ပြီး</button>`;
                        } else if (slipSt === 'rejected') {
                            overviewSlipPill = `<button type="button" onclick="viewPaymentSlip('${escapeHtml(o.id)}')" class="px-2 py-0.5 rounded-lg bg-red-100 text-red-700 border border-red-200 text-[11px] font-bold hover:bg-red-200 transition cursor-pointer">✕ ပြေစာပယ်ချ</button>`;
                        } else {
                            overviewSlipPill = `<button type="button" onclick="viewPaymentSlip('${escapeHtml(o.id)}')" class="px-2 py-0.5 rounded-lg bg-blue-600 text-white text-[11px] font-bold hover:bg-blue-700 transition cursor-pointer shadow-xs">🧾 ပြေစာ စစ်ရန်</button>`;
                        }
                    }
                    div.innerHTML = `
                        <div>
                            <span class="font-mono font-bold text-stone-900">${escapeHtml(o.id)}</span>
                            <span class="text-stone-500 ml-2">ဝယ်သူ: <strong>${escapeHtml(o.customerName)}</strong> (${escapeHtml(o.phone)})</span>
                        </div>
                        <div class="flex items-center gap-2">
                            ${overviewSlipPill}
                            <span class="font-bold text-stone-900">${Number(o.total).toLocaleString()} Ks</span>
                            <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold ${getStatusBadgeClass(o.status)}">${escapeHtml(o.status)}</span>
                        </div>
                    `;
                    recentContainer.appendChild(div);
                });
            }
        }

        function isCodPaymentOrder(o) {
            const code = String((o && o.paymentMethod) || '').trim();
            if (!code || code.toUpperCase() === 'COD') return true;
            const pm = (shopData.paymentMethods || []).find(m => String(m.code || '').toLowerCase() === code.toLowerCase());
            return Boolean(pm && pm.type === 'cod');
        }

        function getOrderSlipStatus(o) {
            if (!o) return 'none';
            const st = String(o.slipStatus || '').toLowerCase();
            if (st === 'verified' || st === 'rejected' || st === 'pending') return st;
            return o.paymentSlip ? 'pending' : 'none';
        }

        function getStatusBadgeClass(status) {
            switch(status) {
                case 'Pending': return 'bg-amber-100 text-amber-800';
                case 'Confirmed': return 'bg-blue-100 text-blue-800';
                case 'Shipped': return 'bg-purple-100 text-purple-800';
                case 'Delivered': return 'bg-teal-100 text-teal-800';
                case 'Completed': return 'bg-emerald-100 text-emerald-800';
                case 'Cancelled': return 'bg-red-100 text-red-800';
                default: return 'bg-stone-100 text-stone-700';
            }
        }

        function filterOrders(filter) {
            currentOrderFilter = filter;
            document.querySelectorAll('.order-filter-btn').forEach(btn => {
                btn.className = 'order-filter-btn px-3 py-1.5 rounded-xl text-stone-600 hover:text-stone-900 flex items-center gap-1.5 whitespace-nowrap';
            });
            const activeFilterBtn = document.getElementById('filter-' + filter);
            if (activeFilterBtn) {
                activeFilterBtn.className = 'order-filter-btn px-3 py-1.5 rounded-xl bg-white text-stone-900 shadow-xs font-bold flex items-center gap-1.5 whitespace-nowrap';
            }
            renderOrders();
        }

        function handleOrderSearch(query) {
            orderSearchQuery = query.toLowerCase().trim();
            renderOrders();
        }

        function renderOrders() {
            const container = document.getElementById('adminOrdersContainer');
            container.innerHTML = '';

            const allOrders = shopData.orders || [];
            const slipPendingOrders = allOrders.filter(o => o.status !== 'Cancelled' && Boolean(o.paymentSlip) && getOrderSlipStatus(o) === 'pending');
            const hasSlipOrders = allOrders.filter(o => Boolean(o.paymentSlip));

            // Update Status Filter Badges
            const bAll = document.getElementById('badgeOrderAll');
            if (bAll) bAll.innerText = allOrders.length;
            const bPending = document.getElementById('badgeOrderPending');
            if (bPending) bPending.innerText = allOrders.filter(o => o.status === 'Pending').length;
            const bSlipPending = document.getElementById('badgeOrderSlipPending');
            if (bSlipPending) bSlipPending.innerText = slipPendingOrders.length;
            const bHasSlip = document.getElementById('badgeOrderHasSlip');
            if (bHasSlip) bHasSlip.innerText = hasSlipOrders.length;
            const bConfirmed = document.getElementById('badgeOrderConfirmed');
            if (bConfirmed) bConfirmed.innerText = allOrders.filter(o => o.status === 'Confirmed').length;
            const bShipped = document.getElementById('badgeOrderShipped');
            if (bShipped) bShipped.innerText = allOrders.filter(o => o.status === 'Shipped').length;
            const bDelivered = document.getElementById('badgeOrderDelivered');
            if (bDelivered) bDelivered.innerText = allOrders.filter(o => o.status === 'Delivered').length;
            const bCompleted = document.getElementById('badgeOrderCompleted');
            if (bCompleted) bCompleted.innerText = allOrders.filter(o => o.status === 'Completed' || o.status === 'Delivered').length;
            const bCancelled = document.getElementById('badgeOrderCancelled');
            if (bCancelled) bCancelled.innerText = allOrders.filter(o => o.status === 'Cancelled').length;

            // Toggle Top Slip Pending Alert Banner
            const alertBar = document.getElementById('slipPendingAlertBar');
            const alertCnt = document.getElementById('slipPendingAlertCount');
            if (alertBar && alertCnt) {
                alertCnt.innerText = slipPendingOrders.length;
                if (slipPendingOrders.length > 0 && currentOrderFilter !== 'SlipPending') {
                    alertBar.classList.remove('hidden');
                } else {
                    alertBar.classList.add('hidden');
                }
            }

            let filtered = allOrders;
            if (currentOrderFilter === 'Completed') {
                filtered = filtered.filter(o => o.status === 'Completed' || o.status === 'Delivered');
            } else if (currentOrderFilter === 'SlipPending') {
                filtered = slipPendingOrders;
            } else if (currentOrderFilter === 'HasSlip') {
                filtered = hasSlipOrders;
            } else if (currentOrderFilter !== 'ALL') {
                filtered = filtered.filter(o => o.status === currentOrderFilter);
            }
            if (orderSearchQuery) {
                filtered = filtered.filter(o =>
                    (o.id && o.id.toLowerCase().includes(orderSearchQuery)) ||
                    (o.phone && o.phone.toLowerCase().includes(orderSearchQuery)) ||
                    (o.customerName && o.customerName.toLowerCase().includes(orderSearchQuery)) ||
                    (o.transactionRef && o.transactionRef.toLowerCase().includes(orderSearchQuery))
                );
            }

            if (filtered.length === 0) {
                container.innerHTML = `
                    <div class="bg-white rounded-3xl p-8 text-center border border-stone-200">
                        <i data-lucide="inbox" class="w-10 h-10 text-stone-300 mx-auto mb-2"></i>
                        <p class="text-stone-500 text-xs">ကိုက်ညီသော အော်ဒါ မတွေ့ရှိပါ။</p>
                    </div>
                `;
                lucide.createIcons();
                return;
            }

            filtered.forEach(o => {
                const card = document.createElement('div');
                const isCompleted = (o.status === 'Completed' || o.status === 'Delivered');
                const isCod = isCodPaymentOrder(o);
                const slipStatus = getOrderSlipStatus(o);
                const needsSlipAttention = (o.status !== 'Cancelled' && Boolean(o.paymentSlip) && slipStatus === 'pending');

                card.className = `bg-white p-5 rounded-3xl border ${isCompleted ? 'border-emerald-200 bg-emerald-50/10' : (needsSlipAttention ? 'border-blue-300 ring-1 ring-blue-100' : 'border-stone-200')} shadow-sm text-xs space-y-3`;
                const itemsHtml = (o.items || []).map(i => {
                    const matchedProd = (shopData.products || []).find(p => p.id === i.productId);
                    const matchedClr = (matchedProd && Array.isArray(matchedProd.colors)) ? matchedProd.colors.find(c => c.name === i.selectedColor) : null;
                    const pCode = i.productCode || (matchedClr && matchedClr.code) || (matchedProd ? matchedProd.productCode : '');
                    const itemImg = (matchedClr && matchedClr.image) || i.image || (matchedProd && matchedProd.image) || 'assets/images/pontpont_logo.jpg';
                    const itemName = i.nameMm || i.nameEn || (matchedProd ? (matchedProd.nameMm || matchedProd.nameEn) : 'Product');
                    const qty = Number(i.quantity) || 1;
                    const unitPrice = i.price !== undefined && i.price !== null ? Number(i.price) : (matchedProd ? Number(matchedProd.price || 0) : 0);
                    return `
                        <div class="flex items-center gap-2.5 bg-white p-2 rounded-xl border border-stone-200/80 shadow-2xs">
                            <img src="${escapeHtml(itemImg)}" alt="${escapeHtml(itemName)}" onerror="this.onerror=null;this.src='assets/images/pontpont_logo.jpg';" class="w-12 h-12 rounded-lg object-contain bg-stone-50 border border-stone-200 p-0.5 shrink-0">
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    ${pCode ? `<span class="text-[10px] font-mono font-bold text-stone-700 bg-stone-100 px-1.5 py-0.5 rounded">${escapeHtml(pCode)}</span>` : ''}
                                    <span class="font-bold text-stone-900 truncate">${escapeHtml(itemName)}</span>
                                </div>
                                <div class="text-[11px] text-stone-500 flex items-center gap-2 flex-wrap">
                                    <span>အရောင်: <strong class="text-stone-700">${escapeHtml(i.selectedColor || 'Default')}</strong></span>
                                    <span>•</span>
                                    <span>အရေအတွက်: <strong class="text-amber-800">× ${qty}</strong></span>
                                    ${unitPrice > 0 ? `<span>•</span><span class="font-bold text-stone-700">${unitPrice.toLocaleString()} Ks</span>` : ''}
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
                const refText = o.transactionRef ? `<span class="bg-amber-100 text-amber-900 px-2 py-0.5 rounded font-mono font-bold">Ref: ${escapeHtml(o.transactionRef)}</span>` : '';
                const couponBadge = o.couponCode ? `<span class="bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded font-bold">🏷️ Coupon: ${escapeHtml(o.couponCode)} (-${Number(o.discount||0).toLocaleString()} Ks)</span>` : '';

                // Dedicated Payment Slip Verification Box on Order Card
                let slipInspectionSection = '';
                if (o.paymentSlip) {
                    let statusBadgeHtml = `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-900 border border-amber-300"><i data-lucide="clock" class="w-3 h-3"></i> ပြေစာ စစ်ဆေးရန် လိုအပ်သည်</span>`;
                    let boxTone = 'bg-blue-50/70 border-blue-200';
                    if (slipStatus === 'verified') {
                        statusBadgeHtml = `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300"><i data-lucide="shield-check" class="w-3 h-3"></i> ငွေလွှဲပြေစာ စစ်ဆေးအတည်ပြုပြီး</span>`;
                        boxTone = 'bg-emerald-50/60 border-emerald-200';
                    } else if (slipStatus === 'rejected') {
                        statusBadgeHtml = `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-red-100 text-red-800 border border-red-300"><i data-lucide="alert-triangle" class="w-3 h-3"></i> ပြေစာ ပယ်ချထားသည် / ပြန်စစ်ရန်</span>`;
                        boxTone = 'bg-red-50/60 border-red-200';
                    }

                    const verifiedMeta = (o.slipVerifiedBy || o.slipVerifiedAt)
                        ? `<p class="text-[11px] text-stone-500">စစ်ဆေးသူ: <strong>${escapeHtml(o.slipVerifiedBy || 'Admin')}</strong>${o.slipVerifiedAt ? ' • ' + new Date(o.slipVerifiedAt).toLocaleString() : ''}</p>`
                        : '';
                    const noteMeta = o.slipNote
                        ? `<p class="text-[11px] text-stone-700 bg-white/80 px-2.5 py-1 rounded-lg border border-stone-200/80 inline-block">📝 မှတ်ချက်: ${escapeHtml(o.slipNote)}</p>`
                        : '';
                    const quickApproveBtn = (slipStatus !== 'verified')
                        ? `<button type="button" onclick="quickVerifyOrderSlip('${escapeHtml(o.id)}', ${o.status === 'Pending' ? 'true' : 'false'})" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold flex items-center gap-1 transition shadow-xs cursor-pointer"><i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i><span>${o.status === 'Pending' ? 'ပြေစာမှန် + Order Confirm' : '✓ ပြေစာ အတည်ပြုမည်'}</span></button>`
                        : '';

                    slipInspectionSection = `
                        <div class="p-3.5 rounded-2xl border ${boxTone} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-start sm:items-center gap-3 min-w-0">
                                <button type="button" onclick="viewPaymentSlip('${escapeHtml(o.id)}')" title="ငွေလွှဲပြေစာ အကြီးချဲ့စစ်ဆေးရန် နှိပ်ပါ" class="relative group w-16 h-20 rounded-xl overflow-hidden border-2 border-white shadow-sm bg-stone-200 shrink-0 cursor-pointer">
                                    <img src="${escapeHtml(o.paymentSlip)}" alt="Payment Slip" class="w-full h-full object-cover group-hover:scale-105 transition duration-200">
                                    <span class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white">
                                        <i data-lucide="zoom-in" class="w-4 h-4"></i>
                                    </span>
                                </button>
                                <div class="space-y-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-extrabold text-stone-900">🧾 Customer ငွေလွှဲပြေစာ (${escapeHtml(o.paymentMethod)})</span>
                                        ${statusBadgeHtml}
                                    </div>
                                    <p class="text-[11px] text-stone-600">
                                        ကျသင့်ငွေ: <strong class="text-stone-900">${Number(o.total || 0).toLocaleString()} Ks</strong>
                                        ${o.transactionRef ? ` • Transaction Ref: <code class="font-mono font-bold bg-white px-1.5 py-0.5 rounded border border-stone-200 text-amber-900">${escapeHtml(o.transactionRef)}</code>` : ' • <span class="text-stone-400">Ref နံပါတ် မထည့်ထားပါ</span>'}
                                    </p>
                                    ${verifiedMeta}
                                    ${noteMeta}
                                </div>
                            </div>
                            <div class="flex items-center gap-2 flex-wrap sm:justify-end shrink-0">
                                <button type="button" onclick="viewPaymentSlip('${escapeHtml(o.id)}')" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold flex items-center gap-1.5 transition shadow-xs cursor-pointer">
                                    <i data-lucide="scan-eye" class="w-3.5 h-3.5"></i>
                                    <span>ပြေစာ စစ်ဆေးမည်</span>
                                </button>
                                ${quickApproveBtn}
                            </div>
                        </div>
                    `;
                } else if (!isCod) {
                    const refStatusBadge = slipStatus === 'verified'
                        ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">✓ ငွေဝင် စစ်ဆေးပြီး</span>`
                        : (slipStatus === 'rejected'
                            ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-800 border border-red-300">✕ ငွေလွှဲ ပယ်ချထားသည်</span>`
                            : `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">⚠️ ပြေစာပုံ မတင်ထားပါ</span>`);
                    slipInspectionSection = `
                        <div class="p-3 rounded-2xl border border-amber-200/80 bg-amber-50/50 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2 flex-wrap text-[11px] text-stone-700">
                                <i data-lucide="receipt" class="w-4 h-4 text-amber-600 shrink-0"></i>
                                <span><strong>${escapeHtml(o.paymentMethod)}</strong> ငွေလွှဲအော်ဒါ</span>
                                ${refStatusBadge}
                                ${o.transactionRef ? `<span class="font-mono font-bold bg-white px-2 py-0.5 rounded border border-amber-200 text-amber-900">Ref: ${escapeHtml(o.transactionRef)}</span>` : ''}
                                ${o.slipVerifiedBy ? `<span class="text-stone-500">(စစ်ဆေးသူ: ${escapeHtml(o.slipVerifiedBy)})</span>` : ''}
                            </div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <button type="button" onclick="triggerAdminAttachSlip('${escapeHtml(o.id)}')" class="px-2.5 py-1 bg-white hover:bg-blue-50 text-blue-700 border border-blue-200 rounded-xl font-bold flex items-center gap-1 transition cursor-pointer">
                                    <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                                    <span>ပြေစာပုံ ထည့်မည်</span>
                                </button>
                                <button type="button" onclick="viewPaymentSlip('${escapeHtml(o.id)}')" class="px-2.5 py-1 bg-white hover:bg-stone-100 text-stone-700 border border-stone-300 rounded-xl font-bold flex items-center gap-1 transition cursor-pointer">
                                    <i data-lucide="scan-eye" class="w-3.5 h-3.5"></i>
                                    <span>စစ်ဆေးရန်</span>
                                </button>
                            </div>
                        </div>
                    `;
                }

                const slipBtn = o.paymentSlip
                    ? `<button onclick="viewPaymentSlip('${escapeHtml(o.id)}')" class="px-2.5 py-1 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-xl font-bold flex items-center gap-1 transition cursor-pointer"><i data-lucide="scan-eye" class="w-3.5 h-3.5"></i> 🔍 ပြေစာ စစ်ဆေးမည်</button>`
                    : '';
                const invoiceBtn = `<button onclick="openInvoiceModal('${escapeHtml(o.id)}')" class="px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-xl font-bold flex items-center gap-1 transition cursor-pointer"><i data-lucide="printer" class="w-3.5 h-3.5"></i> 🖨️ ပြေစာ ထုတ်မည်</button>`;
                const deleteBtn = `<button onclick="handleDeleteOrder('${escapeHtml(o.id)}')" class="px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-xl font-bold flex items-center gap-1 transition cursor-pointer"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i> ဖျက်မည်</button>`;
                const completeBtn = (!isCompleted && o.status !== 'Cancelled')
                    ? `<button onclick="handleUpdateOrderStatus('${escapeHtml(o.id)}', 'Completed')" class="px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-300 rounded-xl font-bold flex items-center gap-1 transition shadow-xs cursor-pointer"><i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600"></i> ✓ Complete Order</button>`
                    : (isCompleted ? `<span class="px-2.5 py-1 rounded-xl bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold flex items-center gap-1"><i data-lucide="badge-check" class="w-3.5 h-3.5 text-emerald-600"></i> ပြီးစီးပြီး (Completed)</span>` : '');

                card.innerHTML = `
                    <div class="flex items-center justify-between flex-wrap gap-2 border-b border-stone-100 pb-3">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-mono font-extrabold text-stone-900 text-sm">${escapeHtml(o.id)}</span>
                            <span class="text-stone-400">|</span>
                            <span class="text-stone-500 font-semibold">${new Date(o.createdAt).toLocaleString()}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${getStatusBadgeClass(o.status)}">${escapeHtml(o.status)}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <label class="text-[11px] font-bold text-stone-500">Status ပြောင်းရန်:</label>
                            <select onchange="handleUpdateOrderStatus('${escapeHtml(o.id)}', this.value)" class="bg-stone-50 border border-stone-300 rounded-xl px-3 py-1.5 font-bold text-xs focus:ring-2 focus:ring-amber-500">
                                <option value="Pending" ${o.status === 'Pending' ? 'selected' : ''}>Pending (စစ်ဆေးဆဲ)</option>
                                <option value="Confirmed" ${o.status === 'Confirmed' ? 'selected' : ''}>Confirmed (အတည်ပြုပြီး)</option>
                                <option value="Shipped" ${o.status === 'Shipped' ? 'selected' : ''}>Shipped (ဂိတ်တင်ပြီး)</option>
                                <option value="Delivered" ${o.status === 'Delivered' ? 'selected' : ''}>Delivered (ရောက်ရှိပြီး)</option>
                                <option value="Completed" ${o.status === 'Completed' ? 'selected' : ''}>Completed (ပြီးစီးပြီး)</option>
                                <option value="Cancelled" ${o.status === 'Cancelled' ? 'selected' : ''}>Cancelled (ပယ်ဖျက်)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-stone-700">
                        <div>
                            <p><strong>ဝယ်ယူသူ:</strong> ${escapeHtml(o.customerName)} (<a href="tel:${escapeHtml(o.phone)}" class="text-amber-700 font-bold underline">${escapeHtml(o.phone)}</a>)</p>
                            <p class="mt-1"><strong>လိပ်စာ:</strong> ${escapeHtml(o.address)}, ${escapeHtml(o.city)}</p>
                            ${o.note ? `<p class="mt-1 text-stone-500 italic">မှတ်ချက်: ${escapeHtml(o.note)}</p>` : ''}
                        </div>
                        <div class="md:text-right">
                            <p><strong>ငွေပေးချေမှု:</strong> <span class="font-bold text-stone-900">${escapeHtml(o.paymentMethod)}</span> ${refText}</p>
                            <p class="mt-1"><strong>စုစုပေါင်း ကျသင့်ငွေ:</strong> <span class="text-base font-black text-amber-700">${Number(o.total || 0).toLocaleString()} Ks</span></p>
                        </div>
                    </div>

                    ${slipInspectionSection}

                    <div class="bg-stone-50 p-3 rounded-2xl border border-stone-100 space-y-2">
                        <p class="font-bold text-stone-800">မှာယူထားသော ပစ္စည်းများ:</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">${itemsHtml}</div>
                    </div>

                    <div class="flex items-center justify-between flex-wrap gap-2 pt-1 border-t border-stone-100">
                        <div class="flex items-center gap-2">
                            ${couponBadge}
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            ${completeBtn}
                            ${slipBtn}
                            ${invoiceBtn}
                            ${deleteBtn}
                        </div>
                    </div>
                `;
                container.appendChild(card);
            });
            lucide.createIcons();
        }

        async function handleUpdateOrderStatus(orderId, status) {
            try {
                await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'UPDATE_ORDER_STATUS', orderId, status })
                });
                loadData();
            } catch (err) {
                alert('အော်ဒါ အခြေအနေ ပြင်ဆင်မှု မအောင်မြင်ပါ: ' + err);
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
                loadData();
            } catch (err) {
                alert('အော်ဒါ ဖျက်ပစ်မှု မအောင်မြင်ပါ: ' + err);
            }
        }

        // ===================================================================
        // PRODUCTS MANAGEMENT
        // ===================================================================
        function populateProductCategoryDropdown(selectedVal = '') {
            const select = document.getElementById('pFormCategory');
            if (!select) return;
            const cats = (shopData.categories || []).filter(c => c.id !== 'All');
            select.innerHTML = cats.map(c => `
                <option value="${escapeHtml(c.id)}" ${c.id === selectedVal ? 'selected' : ''}>
                    ${escapeHtml(c.labelEn)} (${escapeHtml(c.labelMm || c.id)})
                </option>
            `).join('');
        }

        function updateProductImagePreview(url) {
            const previewBox = document.getElementById('pFormImagePreviewBox');
            const previewImg = document.getElementById('pFormImagePreview');
            if (url && url.trim()) {
                previewImg.src = url.trim();
                previewBox.classList.remove('hidden');
            } else {
                previewBox.classList.add('hidden');
            }
        }

        const PRODUCT_COLOR_PRESETS = [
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
        let productColorVariants = [];

        function uploadProductImageFile(file, onSuccess) {
            if (!file) return;
            if (file.size > 5 * 1024 * 1024) {
                alert('ပုံအရွယ်အစားသည် 5MB ထက် မကျော်ရပါ');
                return;
            }
            const reader = new FileReader();
            reader.onload = async function(e) {
                const base64Data = e.target.result;
                try {
                    const res = await fetch('api/shop.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'UPLOAD_IMAGE', image_data: base64Data })
                    });
                    const data = await safeParseJsonResponse(res);
                    if (data.ok && data.url) {
                        onSuccess(data.url);
                    } else {
                        alert('Upload Error: ' + (data.error || 'Server error'));
                    }
                } catch (err) {
                    alert('Upload မအောင်မြင်ပါ: ' + (err?.message || err));
                }
            };
            reader.readAsDataURL(file);
        }

        function handleProductImageUpload(event) {
            const file = event.target.files[0];
            uploadProductImageFile(file, (url) => {
                document.getElementById('pFormImage').value = url;
                updateProductImagePreview(url);
            });
        }

        function updateProductHoverVideoPreview(url) {
            const box = document.getElementById('pFormHoverVideoPreviewBox');
            const vid = document.getElementById('pFormHoverVideoPreview');
            const clearBtn = document.getElementById('pFormClearVideoBtn');
            const cleanUrl = (url || '').trim();
            if (!box || !vid) return;
            if (cleanUrl) {
                if (vid.getAttribute('src') !== cleanUrl) {
                    vid.src = cleanUrl;
                }
                box.classList.remove('hidden');
                if (clearBtn) clearBtn.classList.remove('hidden');
            } else {
                vid.pause();
                vid.removeAttribute('src');
                vid.load();
                box.classList.add('hidden');
                if (clearBtn) clearBtn.classList.add('hidden');
            }
        }

        function clearProductHoverVideo() {
            const inp = document.getElementById('pFormHoverVideo');
            const fileInp = document.getElementById('pFormUploadVideoFile');
            const statusEl = document.getElementById('pFormVideoUploadStatus');
            if (inp) inp.value = '';
            if (fileInp) fileInp.value = '';
            if (statusEl) statusEl.classList.add('hidden');
            updateProductHoverVideoPreview('');
        }

        async function handleProductVideoUpload(event) {
            const file = event.target.files && event.target.files[0];
            if (!file) return;
            if (file.size > 25 * 1024 * 1024) {
                alert('ဗီဒီယိုဖိုင် အရွယ်အစားသည် 25MB ထက် မကျော်ရပါ');
                event.target.value = '';
                return;
            }
            const statusEl = document.getElementById('pFormVideoUploadStatus');
            const labelEl = document.getElementById('pFormUploadVideoLabel');
            if (statusEl) {
                statusEl.innerText = '⏳ Video တင်နေသည်...';
                statusEl.className = 'text-[11px] font-bold px-2.5 py-1 rounded-full bg-amber-100 text-amber-800';
                statusEl.classList.remove('hidden');
            }
            if (labelEl) labelEl.classList.add('opacity-60', 'pointer-events-none');

            try {
                const fd = new FormData();
                fd.append('action', 'UPLOAD_VIDEO');
                fd.append('video', file);
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    body: fd
                });
                const data = await safeParseJsonResponse(res);
                if (data.ok && data.url) {
                    const inp = document.getElementById('pFormHoverVideo');
                    if (inp) inp.value = data.url;
                    updateProductHoverVideoPreview(data.url);
                    if (statusEl) {
                        statusEl.innerText = '✓ Video တင်ပြီးပါပြီ';
                        statusEl.className = 'text-[11px] font-bold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800';
                    }
                } else {
                    if (statusEl) statusEl.classList.add('hidden');
                    alert('Video Upload Error: ' + (data.error || 'Server error'));
                }
            } catch (err) {
                if (statusEl) statusEl.classList.add('hidden');
                alert('Video Upload မအောင်မြင်ပါ: ' + (err?.message || err));
            } finally {
                if (labelEl) labelEl.classList.remove('opacity-60', 'pointer-events-none');
                event.target.value = '';
            }
        }

        function handleColorVariantImageUpload(event, idx) {
            const file = event.target.files[0];
            uploadProductImageFile(file, (url) => {
                if (productColorVariants[idx]) {
                    productColorVariants[idx].image = url;
                    renderColorVariantsManager();
                }
            });
        }

        function togglePresetColorVariant(name, hex) {
            const existingIdx = productColorVariants.findIndex(c => c.name.toLowerCase() === name.toLowerCase());
            if (existingIdx !== -1) {
                productColorVariants.splice(existingIdx, 1);
            } else {
                const mainImgVal = document.getElementById('pFormImage') ? document.getElementById('pFormImage').value.trim() : '';
                const mainCodeVal = document.getElementById('pFormProductCode') ? document.getElementById('pFormProductCode').value.trim() : '';
                const seedImg = (productColorVariants.length === 0 && mainImgVal) ? mainImgVal : '';
                const seedCode = (productColorVariants.length === 0 && mainCodeVal) ? mainCodeVal : '';
                productColorVariants.push({ name, hex, code: seedCode, image: seedImg, outOfStock: false });
            }
            renderColorVariantsManager();
        }

        function addCustomColorVariant() {
            const nameInput = document.getElementById('pFormCustomColorName');
            const hexInput = document.getElementById('pFormCustomColorHex');
            const name = nameInput ? nameInput.value.trim() : '';
            const hex = hexInput ? hexInput.value : '#9C5B34';
            if (!name) {
                alert('အရောင်အမည် အရင် ရိုက်ထည့်ပေးပါရှင်။');
                if (nameInput) nameInput.focus();
                return;
            }
            if (productColorVariants.some(c => c.name.toLowerCase() === name.toLowerCase())) {
                alert('ဤအရောင်ကို ရွေးချယ်ပြီးသား ဖြစ်ပါသည်။');
                return;
            }
            const mainImgVal = document.getElementById('pFormImage') ? document.getElementById('pFormImage').value.trim() : '';
            const mainCodeVal = document.getElementById('pFormProductCode') ? document.getElementById('pFormProductCode').value.trim() : '';
            const seedImg = (productColorVariants.length === 0 && mainImgVal) ? mainImgVal : '';
            const seedCode = (productColorVariants.length === 0 && mainCodeVal) ? mainCodeVal : '';
            productColorVariants.push({ name, hex, code: seedCode, image: seedImg, outOfStock: false });
            if (nameInput) nameInput.value = '';
            renderColorVariantsManager();
        }

        function removeColorVariant(idx) {
            productColorVariants.splice(idx, 1);
            renderColorVariantsManager();
        }

        function updateColorVariantField(idx, field, val) {
            if (!productColorVariants[idx]) return;
            productColorVariants[idx][field] = val;
            if (field === 'outOfStock') {
                renderColorVariantsManager();
                return;
            }
            if (field === 'image' || field === 'code') {
                updateColorVariantStatusOnly();
                if (field === 'image') {
                    const previewImg = document.getElementById(`colorVariantPreview_${idx}`);
                    const placeholderEl = document.getElementById(`colorVariantPlaceholder_${idx}`);
                    if (previewImg && placeholderEl) {
                        if (val.trim()) {
                            previewImg.src = val.trim();
                            previewImg.classList.remove('hidden');
                            placeholderEl.classList.add('hidden');
                        } else {
                            previewImg.classList.add('hidden');
                            placeholderEl.classList.remove('hidden');
                        }
                    }
                }
            }
        }

        function updateColorVariantStatusOnly() {
            const statusEl = document.getElementById('pFormColorImageStatus');
            const mainBlock = document.getElementById('pFormMainImageBlock');
            const mainInput = document.getElementById('pFormImage');
            const codeBlock = document.getElementById('pFormProductCodeBlock');
            const newCodeBlock = document.getElementById('pFormNewProductCodeBlock');
            const total = productColorVariants.length;
            const filledImgs = productColorVariants.filter(c => (c.image || '').trim() !== '').length;
            const filledCodes = productColorVariants.filter(c => (c.code || '').trim() !== '').length;
            const outCount = productColorVariants.filter(c => Boolean(c.outOfStock)).length;

            if (mainBlock && mainInput) {
                if (total > 0) {
                    mainBlock.classList.add('hidden');
                    mainInput.required = false;
                } else {
                    mainBlock.classList.remove('hidden');
                    mainInput.required = true;
                }
            }
            if (codeBlock) {
                if (total > 0) codeBlock.classList.add('hidden');
                else codeBlock.classList.remove('hidden');
            }
            if (newCodeBlock) {
                if (total > 0) newCodeBlock.classList.add('hidden');
                else newCodeBlock.classList.remove('hidden');
            }

            if (!statusEl) return;
            if (total === 0) {
                statusEl.innerText = 'အရောင် မရွေးရသေးပါ (ID Code ၁ ခု + ပုံ ၁ ပုံသာ ထည့်မည်)';
                statusEl.className = 'text-[11px] font-bold px-2.5 py-1 rounded-full bg-stone-200 text-stone-700';
            } else if (filledImgs === total && filledCodes === total) {
                const oosSuffix = outCount > 0 ? ` • Out of Stock: ${outCount} ရောင်` : '';
                statusEl.innerText = `✓ အရောင် ${total} ရောင် → ID ${filledCodes}/${total} | ပုံ ${filledImgs}/${total} ပြည့်စုံပါပြီ${oosSuffix}`;
                statusEl.className = 'text-[11px] font-bold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300';
            } else {
                statusEl.innerText = `⚠️ အရောင် ${total} ရောင် → ID ${filledCodes}/${total} | ပုံ ${filledImgs}/${total}`;
                statusEl.className = 'text-[11px] font-bold px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 border border-amber-300';
            }
        }

        function renderColorVariantsManager() {
            const presetsEl = document.getElementById('pFormColorPresets');
            const listEl = document.getElementById('pFormColorVariantsList');

            if (presetsEl) {
                presetsEl.innerHTML = PRODUCT_COLOR_PRESETS.map(p => {
                    const isSelected = productColorVariants.some(c => c.name.toLowerCase() === p.name.toLowerCase());
                    return `
                        <button type="button" onclick="togglePresetColorVariant('${escapeHtml(p.name).replace(/'/g, "\\'")}', '${escapeHtml(p.hex)}')" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-[11px] font-bold transition ${isSelected ? 'bg-amber-100 border-amber-500 text-amber-950 ring-2 ring-amber-400/40' : 'bg-white border-stone-300 text-stone-700 hover:bg-stone-100'}">
                            <span class="w-3 h-3 rounded-full border border-black/20 shrink-0" style="background-color:${escapeHtml(p.hex)}"></span>
                            <span>${escapeHtml(p.name)}</span>
                            ${isSelected ? '<span class="text-amber-700">✓</span>' : '<span class="text-stone-400">+</span>'}
                        </button>
                    `;
                }).join('');
            }

            if (listEl) {
                if (productColorVariants.length === 0) {
                    listEl.innerHTML = '';
                } else {
                    listEl.innerHTML = productColorVariants.map((c, idx) => {
                        const hasImg = Boolean((c.image || '').trim());
                        const hasCode = Boolean((c.code || '').trim());
                        const isColorOut = Boolean(c.outOfStock);
                        const rowOk = hasImg && hasCode;
                        const rowBorder = isColorOut
                            ? 'border-red-300 bg-red-50/40'
                            : (rowOk ? 'border-emerald-200 bg-white' : 'border-amber-300 bg-amber-50/30');
                        return `
                            <div class="p-2.5 rounded-2xl border ${rowBorder} flex flex-col lg:flex-row lg:items-center gap-2.5">
                                <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap shrink-0">
                                    <span class="w-5 h-5 rounded-full bg-stone-900 text-white text-[10px] font-black flex items-center justify-center shrink-0">${idx + 1}</span>
                                    <input type="color" value="${escapeHtml(c.hex || '#9C5B34')}" oninput="updateColorVariantField(${idx}, 'hex', this.value)" class="w-8 h-8 p-0.5 rounded-lg border border-stone-300 cursor-pointer shrink-0">
                                    <input type="text" value="${escapeHtml(c.name)}" oninput="updateColorVariantField(${idx}, 'name', this.value)" placeholder="အရောင်အမည်" class="w-32 px-2.5 py-1.5 rounded-xl border border-stone-300 text-xs font-bold ${isColorOut ? 'line-through text-stone-400' : ''}">
                                    <input type="text" id="colorVariantCodeInput_${idx}" value="${escapeHtml(c.code || '')}" oninput="updateColorVariantField(${idx}, 'code', this.value)" placeholder="ID Code ${idx + 1} *" class="w-28 px-2.5 py-1.5 rounded-xl border ${hasCode ? 'border-stone-300' : 'border-amber-400 bg-amber-50'} text-xs font-mono font-bold">
                                    <input type="text" id="colorVariantNewCodeInput_${idx}" value="${escapeHtml(c.newCode || '')}" oninput="updateColorVariantField(${idx}, 'newCode', this.value)" placeholder="New Code (Optional)" title="New Product Code" class="w-36 px-2.5 py-1.5 rounded-xl border border-teal-300 bg-teal-50/40 text-teal-900 text-xs font-mono font-semibold">
                                </div>
                                <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap flex-1 min-w-0">
                                    <img id="colorVariantPreview_${idx}" src="${escapeHtml(c.image || '')}" class="w-11 h-11 rounded-xl object-cover border border-stone-200 shrink-0 ${hasImg ? '' : 'hidden'} ${isColorOut ? 'opacity-50 grayscale' : ''}" alt="${escapeHtml(c.name)}">
                                    <div id="colorVariantPlaceholder_${idx}" class="w-11 h-11 rounded-xl border-2 border-dashed border-amber-300 bg-amber-50 text-amber-700 text-[9px] font-bold flex items-center justify-center text-center leading-tight shrink-0 ${hasImg ? 'hidden' : ''}">ပုံလို</div>
                                    <input type="text" id="colorVariantImgInput_${idx}" value="${escapeHtml(c.image || '')}" oninput="updateColorVariantField(${idx}, 'image', this.value)" placeholder="ပုံ ${idx + 1} URL (သို့) Upload နှိပ်ပါ *" class="flex-1 min-w-[120px] px-2.5 py-1.5 rounded-xl border border-stone-300 text-xs">
                                    <label class="bg-stone-800 hover:bg-stone-900 text-white font-bold px-2.5 py-1.5 rounded-xl text-[11px] flex items-center gap-1 cursor-pointer whitespace-nowrap shrink-0">
                                        <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                                        <span>Upload ပုံ</span>
                                        <input type="file" accept="image/*" class="hidden" onchange="handleColorVariantImageUpload(event, ${idx})">
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border text-[11px] font-bold cursor-pointer whitespace-nowrap shrink-0 select-none transition ${isColorOut ? 'bg-red-100 border-red-300 text-red-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800 hover:bg-emerald-100'}" title="ဤအရောင် ပစ္စည်းပြတ်/ရှိ သတ်မှတ်ရန်">
                                        <input type="checkbox" ${isColorOut ? 'checked' : ''} onchange="updateColorVariantField(${idx}, 'outOfStock', this.checked)" class="w-3.5 h-3.5 accent-red-600 rounded">
                                        <span>${isColorOut ? 'Out of Stock' : 'In Stock'}</span>
                                    </label>
                                    <button type="button" onclick="removeColorVariant(${idx})" class="px-2 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 font-bold text-xs shrink-0" title="ဖယ်ရှားမည်">&times;</button>
                                </div>
                            </div>
                        `;
                    }).join('');
                }
            }

            updateColorVariantStatusOnly();
            if (window.lucide) lucide.createIcons();
        }

        const DEFAULT_BADGES = ['Best Seller', 'Wholesale Hot', 'New Arrival', 'Sale', 'Promotion'];

        function getConfiguredBadges() {
            const raw = shopData.settings && shopData.settings.product_badges;
            let list = [...DEFAULT_BADGES];
            if (raw) {
                try {
                    const parsed = JSON.parse(raw);
                    if (Array.isArray(parsed) && parsed.length > 0) {
                        list = parsed.map(b => String(b).trim()).filter(Boolean);
                    }
                } catch (e) {}
            }
            (shopData.products || []).forEach(p => {
                if (p.badge && !list.includes(p.badge)) list.push(p.badge);
            });
            return list;
        }

        function populateProductBadgeDropdown(selectedVal = '') {
            const select = document.getElementById('pFormBadge');
            if (!select) return;
            const badges = getConfiguredBadges();
            if (selectedVal && !badges.includes(selectedVal)) badges.push(selectedVal);
            select.innerHTML = `<option value="">None</option>` + badges.map(b => `
                <option value="${escapeHtml(b)}" ${b === selectedVal ? 'selected' : ''}>${escapeHtml(b)}</option>
            `).join('');
            renderCustomBadgesChips();
        }

        function renderCustomBadgesChips() {
            const box = document.getElementById('customBadgesChips');
            if (!box) return;
            const badges = getConfiguredBadges();
            box.innerHTML = badges.map(b => `
                <span class="inline-flex items-center gap-1 bg-white border border-amber-200 text-stone-700 px-2 py-0.5 rounded-full text-[10px] font-bold">
                    ${escapeHtml(b)}
                    <button type="button" onclick="removeCustomBadge('${escapeHtml(b).replace(/'/g, "\\'")}')" class="text-red-500 hover:text-red-700 ml-0.5" title="ဖျက်မည်">&times;</button>
                </span>
            `).join('');
        }

        function toggleAddBadgeBox() {
            const box = document.getElementById('addBadgeInlineBox');
            if (!box) return;
            box.classList.toggle('hidden');
            renderCustomBadgesChips();
        }

        async function saveProductBadgesList(badges) {
            const jsonStr = JSON.stringify(badges);
            if (!shopData.settings) shopData.settings = {};
            shopData.settings.product_badges = jsonStr;
            await fetch('api/shop.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'UPDATE_SETTINGS', settings: { product_badges: jsonStr } })
            });
        }

        async function handleAddCustomBadge() {
            const input = document.getElementById('newBadgeNameInput');
            const name = input ? input.value.trim() : '';
            if (!name) return;
            const badges = getConfiguredBadges();
            if (!badges.includes(name)) {
                badges.push(name);
                try {
                    await saveProductBadgesList(badges);
                } catch (err) {
                    alert('Brand သိမ်းဆည်းမှု မအောင်မြင်ပါ: ' + err);
                    return;
                }
            }
            if (input) input.value = '';
            populateProductBadgeDropdown(name);
        }

        async function removeCustomBadge(name) {
            const badges = getConfiguredBadges().filter(b => b !== name);
            try {
                await saveProductBadgesList(badges);
                const cur = document.getElementById('pFormBadge')?.value || '';
                populateProductBadgeDropdown(cur === name ? '' : cur);
            } catch (err) {
                alert('Brand ဖျက်မှု မအောင်မြင်ပါ: ' + err);
            }
        }

        function togglePromotionDatePicker() {
            const cb = document.getElementById('pFormIsPromotion');
            const box = document.getElementById('pFormPromotionDateBox');
            const priceBox = document.getElementById('pFormPromotionPriceBox');
            const dateInput = document.getElementById('pFormPromotionEndDate');
            const promoPriceInput = document.getElementById('pFormPromoPrice');
            if (!cb) return;
            if (cb.checked) {
                if (box) box.classList.remove('hidden');
                if (priceBox) priceBox.classList.remove('hidden');
                if (dateInput && !dateInput.min) {
                    const now = new Date();
                    const y = now.getFullYear();
                    const m = String(now.getMonth() + 1).padStart(2, '0');
                    const d = String(now.getDate()).padStart(2, '0');
                    dateInput.min = `${y}-${m}-${d}`;
                }
            } else {
                if (box) box.classList.add('hidden');
                if (priceBox) priceBox.classList.add('hidden');
                if (dateInput) dateInput.value = '';
                if (promoPriceInput) promoPriceInput.value = '';
            }
        }

        function openProductForm() {
            populateProductCategoryDropdown();
            populateProductBadgeDropdown('');
            document.getElementById('pFormId').value = '';
            document.getElementById('pFormProductCode').value = '';
            if (document.getElementById('pFormNewProductCode')) document.getElementById('pFormNewProductCode').value = '';
            document.getElementById('pFormNameEn').value = '';
            document.getElementById('pFormNameMm').value = '';
            document.getElementById('pFormPrice').value = '';
            document.getElementById('pFormOutOfStock').checked = false;
            document.getElementById('pFormIsPromotion').checked = false;
            if (document.getElementById('pFormHidePrice')) document.getElementById('pFormHidePrice').checked = false;
            if (document.getElementById('pFormPromoPrice')) document.getElementById('pFormPromoPrice').value = '';
            document.getElementById('pFormPromotionEndDate').value = '';
            togglePromotionDatePicker();
            if (document.getElementById('pFormBadge')) document.getElementById('pFormBadge').value = '';
            document.getElementById('pFormImage').value = '';
            updateProductImagePreview('');
            clearProductHoverVideo();
            productColorVariants = [];
            if (document.getElementById('pFormCustomColorName')) document.getElementById('pFormCustomColorName').value = '';
            renderColorVariantsManager();
            document.getElementById('pFormDescMm').value = '';
            document.getElementById('productFormTitle').innerText = 'ပစ္စည်းအသစ် ထည့်သွင်းခြင်း';
            document.getElementById('productFormCard').classList.remove('hidden');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function closeProductForm() {
            document.getElementById('productFormCard').classList.add('hidden');
        }

        function editProduct(productId) {
            const p = (shopData.products || []).find(item => item.id === productId);
            if (!p) return;
            const hasPromoDiscount = p.originalPrice && Number(p.originalPrice) > Number(p.price);
            populateProductCategoryDropdown(p.category);
            populateProductBadgeDropdown(p.badge || '');
            document.getElementById('pFormId').value = p.id;
            document.getElementById('pFormProductCode').value = p.productCode || '';
            if (document.getElementById('pFormNewProductCode')) document.getElementById('pFormNewProductCode').value = p.newProductCode || '';
            document.getElementById('pFormNameEn').value = p.nameEn;
            document.getElementById('pFormNameMm').value = p.nameMm;
            document.getElementById('pFormCategory').value = p.category;
            document.getElementById('pFormPrice').value = hasPromoDiscount ? p.originalPrice : p.price;
            document.getElementById('pFormOutOfStock').checked = Boolean(p.outOfStock);
            document.getElementById('pFormIsPromotion').checked = Boolean(p.isPromotion || hasPromoDiscount);
            if (document.getElementById('pFormHidePrice')) document.getElementById('pFormHidePrice').checked = Boolean(p.hidePrice);
            if (document.getElementById('pFormPromoPrice')) {
                document.getElementById('pFormPromoPrice').value = hasPromoDiscount ? p.price : '';
            }
            document.getElementById('pFormPromotionEndDate').value = p.promotionEndDate || '';
            togglePromotionDatePicker();
            if (document.getElementById('pFormBadge')) document.getElementById('pFormBadge').value = p.badge || '';
            document.getElementById('pFormImage').value = p.image;
            updateProductImagePreview(p.image);
            const hoverVidEl = document.getElementById('pFormHoverVideo');
            if (hoverVidEl) hoverVidEl.value = p.hoverVideo || '';
            const vidStatusEl = document.getElementById('pFormVideoUploadStatus');
            if (vidStatusEl) vidStatusEl.classList.add('hidden');
            updateProductHoverVideoPreview(p.hoverVideo || '');
            const rawColors = Array.isArray(p.colors) ? p.colors : [];
            const hasNamedColors = rawColors.length > 1 || (rawColors.length === 1 && String(rawColors[0].name || '').toLowerCase() !== 'default');
            productColorVariants = hasNamedColors
                ? rawColors.map((c, idx) => ({
                    name: c.name || `Color ${idx + 1}`,
                    hex: c.hex || '#9C5B34',
                    code: c.code || (idx === 0 ? (p.productCode ? String(p.productCode).split(',')[0].trim() : '') : ''),
                    newCode: c.newCode || '',
                    image: c.image || (idx === 0 ? (p.image || '') : ''),
                    outOfStock: Boolean(c.outOfStock)
                }))
                : [];
            if (document.getElementById('pFormCustomColorName')) document.getElementById('pFormCustomColorName').value = '';
            renderColorVariantsManager();
            document.getElementById('pFormDescMm').value = p.descriptionMm;
            document.getElementById('productFormTitle').innerText = 'ပစ္စည်း အချက်အလက် ပြင်ဆင်ခြင်း';
            document.getElementById('productFormCard').classList.remove('hidden');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        async function handleSaveProduct(e) {
            e.preventDefault();
            const id = document.getElementById('pFormId').value;
            const selectedCat = document.getElementById('pFormCategory').value;
            const catObj = (shopData.categories || []).find(c => c.id === selectedCat);
            const categoryMm = catObj ? (catObj.labelMm || catObj.labelEn) : 'အိတ်';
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
            let finalProductCode = document.getElementById('pFormProductCode').value.trim() || null;
            let finalNewProductCode = (document.getElementById('pFormNewProductCode')?.value.trim() || '') || null;

            if (productColorVariants.length > 0) {
                const count = productColorVariants.length;
                const emptyNameIdx = productColorVariants.findIndex(c => !(c.name || '').trim());
                if (emptyNameIdx !== -1) {
                    alert(`အမှတ်စဉ် (${emptyNameIdx + 1}) အတွက် အရောင်အမည် ဖြည့်သွင်းပေးပါရှင်။`);
                    return;
                }
                const missingCodes = productColorVariants.filter(c => !(c.code || '').trim());
                if (missingCodes.length > 0) {
                    const firstMissingCodeIdx = productColorVariants.findIndex(c => !(c.code || '').trim());
                    alert(`ရွေးချယ်ထားသော အရောင် (${count} ရောင်) အတွက် ID Code ${count} ခု အပြည့်အစုံ ထည့်သွင်းပေးပါရှင်။\n\nID Code မထည့်ရသေးသော အရောင်: ${missingCodes.map(c => c.name).join(', ')}`);
                    const codeInp = document.getElementById(`colorVariantCodeInput_${firstMissingCodeIdx}`);
                    if (codeInp) codeInp.focus();
                    return;
                }
                const missingImages = productColorVariants.filter(c => !(c.image || '').trim());
                if (missingImages.length > 0) {
                    const firstMissingIdx = productColorVariants.findIndex(c => !(c.image || '').trim());
                    alert(`ရွေးချယ်ထားသော အရောင် (${count} ရောင်) အတွက် ဓာတ်ပုံ ${count} ပုံ အပြည့်အစုံ ထည့်သွင်းပေးပါရှင်။\n\nပုံမထည့်ရသေးသော အရောင်: ${missingImages.map(c => c.name).join(', ')}`);
                    const targetInput = document.getElementById(`colorVariantImgInput_${firstMissingIdx}`);
                    if (targetInput) targetInput.focus();
                    return;
                }
                finalColors = productColorVariants.map(c => {
                    const item = {
                        name: c.name.trim(),
                        hex: c.hex || '#9C5B34',
                        code: c.code.trim(),
                        image: c.image.trim(),
                        outOfStock: Boolean(c.outOfStock)
                    };
                    if ((c.newCode || '').trim() !== '') {
                        item.newCode = c.newCode.trim();
                    }
                    return item;
                });
                finalMainImage = finalColors[0].image;
                finalProductCode = finalColors.map(c => c.code).join(', ').slice(0, 500);
                const newCodesList = [...new Set(finalColors.map(c => c.newCode).filter(Boolean))];
                finalNewProductCode = newCodesList.length > 0 ? newCodesList.join(', ') : finalNewProductCode;
            } else {
                if (!finalMainImage) {
                    alert('ကုန်ပစ္စည်း ဓာတ်ပုံ ထည့်သွင်းပေးပါရှင်။');
                    document.getElementById('pFormImage').focus();
                    return;
                }
                const defColor = { name: 'Default', hex: '#9C5B34', code: finalProductCode || '', image: finalMainImage };
                if (finalNewProductCode) defColor.newCode = finalNewProductCode;
                finalColors = [defColor];
            }

            const hasValidPromoPrice = isPromoChecked && promoPriceVal !== null && promoPriceVal > 0 && (regularPrice <= 0 || promoPriceVal < regularPrice);
            const finalPrice = hasValidPromoPrice ? promoPriceVal : regularPrice;
            const finalOriginalPrice = (hasValidPromoPrice && regularPrice > 0) ? regularPrice : null;

            const product = {
                id: id || ('pp-bag-' + Date.now()),
                productCode: finalProductCode,
                newProductCode: finalNewProductCode,
                nameEn: document.getElementById('pFormNameEn').value.trim(),
                nameMm: document.getElementById('pFormNameMm').value.trim(),
                category: selectedCat,
                categoryMm: categoryMm,
                price: finalPrice,
                wholesalePrice: null,
                originalPrice: finalOriginalPrice,
                outOfStock: document.getElementById('pFormOutOfStock').checked || (finalColors.length > 0 && finalColors.every(c => Boolean(c.outOfStock))),
                isPromotion: isPromoChecked,
                promotionEndDate: (isPromoChecked && promoEndVal) ? promoEndVal : null,
                hidePrice: Boolean(document.getElementById('pFormHidePrice')?.checked),
                badge: document.getElementById('pFormBadge')?.value || null,
                image: finalMainImage,
                hoverVideo: (document.getElementById('pFormHoverVideo')?.value.trim() || null),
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
                const data = await safeParseJsonResponse(res);
                if (!res.ok || data.ok === false) {
                    alert(data.error || 'သိမ်းဆည်းမှု မအောင်မြင်ပါ');
                    return;
                }
                closeProductForm();
                loadData();
            } catch (err) {
                alert('သိမ်းဆည်းမှု မအောင်မြင်ပါ: ' + (err?.message || err));
            }
        }

        async function toggleProductOutOfStock(productId, outOfStock) {
            try {
                await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'TOGGLE_PRODUCT_OUT_OF_STOCK', productId, outOfStock })
                });
                loadData();
            } catch (err) {
                alert('အခြေအနေ ပြောင်းလဲမှု မအောင်မြင်ပါ: ' + err);
            }
        }

        async function toggleColorOutOfStock(productId, colorIndex, outOfStock) {
            try {
                await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'TOGGLE_COLOR_OUT_OF_STOCK', productId, colorIndex, outOfStock })
                });
                loadData();
            } catch (err) {
                alert('အရောင် Stock အခြေအနေ ပြောင်းလဲမှု မအောင်မြင်ပါ: ' + err);
            }
        }

        async function deleteProduct(productId) {
            if (!confirm('ဤကုန်ပစ္စည်းအား စာရင်းမှ ဖျက်ပစ်ရန် သေချာပါသလား?')) return;
            try {
                await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'DELETE_PRODUCT', productId })
                });
                loadData();
            } catch (err) {
                alert('ဖျက်ပစ်ရန် မအောင်မြင်ပါ: ' + err);
            }
        }

        let adminProductSearchQuery = '';
        let adminSelectedCategory = 'ALL';
        let adminProductStatusFilter = 'ALL'; // 'ALL' | 'UPLOADED_OR_EDITED' | 'NO_IMAGE'

        function isProductUploadedImage(p) {
            if (!p) return false;
            if (typeof p.hasUploadedImage === 'boolean') return p.hasUploadedImage;
            const img = String(p.image || '').trim();
            if (img && !img.toLowerCase().includes('pontpont_logo.jpg')) return true;
            if (Array.isArray(p.colors)) {
                return p.colors.some(c => {
                    const cImg = String(c && c.image ? c.image : '').trim();
                    return cImg && !cImg.toLowerCase().includes('pontpont_logo.jpg');
                });
            }
            return false;
        }

        function isProductEditedOrAdded(p) {
            return Boolean(p && (p.updatedAt || p.createdAt || p.lastAction));
        }

        function getProductActivityTimestampMs(p) {
            if (!p) return 0;
            const raw = p.updatedAt || p.createdAt || '';
            if (!raw) return 0;
            const ms = Date.parse(raw);
            return Number.isFinite(ms) ? ms : 0;
        }

        function sortAdminProductsForView(products) {
            return [...(products || [])].map((p, idx) => ({ p, idx })).sort((a, b) => {
                const pa = a.p;
                const pb = b.p;
                const aImg = isProductUploadedImage(pa);
                const bImg = isProductUploadedImage(pb);
                const aEdited = isProductEditedOrAdded(pa);
                const bEdited = isProductEditedOrAdded(pb);

                // Priority tiers:
                // 0 = Uploaded photo + Edited/Added (topmost)
                // 1 = Uploaded photo (existing real product photos)
                // 2 = Edited/Added (no custom photo yet)
                // 3 = Placeholder logo & untouched Excel imports (bottom)
                const tierA = (aImg && aEdited) ? 0 : (aImg ? 1 : (aEdited ? 2 : 3));
                const tierB = (bImg && bEdited) ? 0 : (bImg ? 1 : (bEdited ? 2 : 3));
                if (tierA !== tierB) return tierA - tierB;

                if (tierA <= 2) {
                    const tsA = getProductActivityTimestampMs(pa);
                    const tsB = getProductActivityTimestampMs(pb);
                    if (tsA !== tsB) return tsB - tsA; // Most recently edited/uploaded first
                }

                const soA = Number(pa.sortOrder ?? 0);
                const soB = Number(pb.sortOrder ?? 0);
                if (soA !== soB) return soA - soB;
                return a.idx - b.idx;
            }).map(item => item.p);
        }

        function getMyanmarTodayDateStr() {
            if (shopData && typeof shopData.todayDateMm === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(shopData.todayDateMm)) {
                return shopData.todayDateMm;
            }
            const mm = new Date(Date.now() + 23400 * 1000);
            const y = mm.getUTCFullYear();
            const m = String(mm.getUTCMonth() + 1).padStart(2, '0');
            const d = String(mm.getUTCDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }

        function shiftYmdDate(ymd, deltaDays) {
            const parts = String(ymd || '').split('-').map(Number);
            if (parts.length !== 3 || parts.some(isNaN)) return ymd;
            const dt = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2] + deltaDays));
            const y = dt.getUTCFullYear();
            const m = String(dt.getUTCMonth() + 1).padStart(2, '0');
            const d = String(dt.getUTCDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }

        function formatMyanmarDateTime(isoStr, timeOnly = false) {
            if (!isoStr) return '';
            const ms = Date.parse(isoStr);
            if (!Number.isFinite(ms)) return String(isoStr);
            const mm = new Date(ms + 23400 * 1000);
            const dd = String(mm.getUTCDate()).padStart(2, '0');
            const mo = String(mm.getUTCMonth() + 1).padStart(2, '0');
            const yr = mm.getUTCFullYear();
            let hr = mm.getUTCHours();
            const min = String(mm.getUTCMinutes()).padStart(2, '0');
            const ampm = hr >= 12 ? 'PM' : 'AM';
            hr = hr % 12;
            if (hr === 0) hr = 12;
            const timePart = `${hr}:${min} ${ampm}`;
            return timeOnly ? timePart : `${dd}/${mo}/${yr} ${timePart}`;
        }

        function formatRecordDateHeading(ymd, todayYmd) {
            const yesterdayYmd = shiftYmdDate(todayYmd, -1);
            const parts = String(ymd || '').split('-').map(Number);
            let pretty = ymd;
            if (parts.length === 3 && !parts.some(isNaN)) {
                const monthsEn = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                const dd = String(parts[2]).padStart(2, '0');
                const mon = monthsEn[(parts[1] - 1)] || parts[1];
                pretty = `${dd} ${mon} ${parts[0]}`;
            }
            if (ymd === todayYmd) {
                return { label: `${pretty} — ယနေ့ (Today Record)`, isToday: true, isYesterday: false };
            }
            if (ymd === yesterdayYmd) {
                return { label: `${pretty} — မနေ့က (Yesterday Record)`, isToday: false, isYesterday: true };
            }
            return { label: `${pretty} (Record)`, isToday: false, isYesterday: false };
        }

        function selectAdminProductStatus(status) {
            adminProductStatusFilter = status || 'ALL';
            renderProductStatusPills();
            renderProductsList();
        }

        function renderProductStatusPills() {
            const box = document.getElementById('adminProductStatusButtons');
            if (!box) return;
            const all = shopData.products || [];
            const uploadedOrEditedCount = all.filter(p => isProductUploadedImage(p) || isProductEditedOrAdded(p)).length;
            const noImageCount = all.filter(p => !isProductUploadedImage(p)).length;

            const btnCls = (active, activeClasses) => active
                ? `px-3 py-1 rounded-full text-[11px] font-bold transition whitespace-nowrap shadow-xs ${activeClasses}`
                : 'px-3 py-1 rounded-full text-[11px] font-bold transition whitespace-nowrap bg-stone-100 hover:bg-stone-200 text-stone-600';

            box.innerHTML = `
                <button type="button" onclick="selectAdminProductStatus('ALL')" class="${btnCls(adminProductStatusFilter === 'ALL', 'bg-stone-900 text-white')}">
                    အားလုံး (${all.length})
                </button>
                <button type="button" onclick="selectAdminProductStatus('UPLOADED_OR_EDITED')" class="${btnCls(adminProductStatusFilter === 'UPLOADED_OR_EDITED', 'bg-emerald-600 text-white')}">
                    📷 ပုံတင်ပြီး / Edit ပြီး (${uploadedOrEditedCount})
                </button>
                <button type="button" onclick="selectAdminProductStatus('NO_IMAGE')" class="${btnCls(adminProductStatusFilter === 'NO_IMAGE', 'bg-amber-600 text-white')}">
                    🖼️ ပုံမတင်ရသေး (${noImageCount})
                </button>
            `;
        }

        function handleAdminProductFilter() {
            const searchInput = document.getElementById('adminProductSearch');
            adminProductSearchQuery = (searchInput ? searchInput.value : '').trim().toLowerCase();
            const catSelect = document.getElementById('adminProductCategoryFilter');
            adminSelectedCategory = catSelect ? catSelect.value : 'ALL';

            const clearBtn = document.getElementById('clearAdminProductSearch');
            if (clearBtn) {
                if (adminProductSearchQuery) clearBtn.classList.remove('hidden');
                else clearBtn.classList.add('hidden');
            }

            renderProductStatusPills();
            renderCategoryPills();
            renderProductsList();
            updateLastProductsBackupLabel();
        }

        function clearAdminProductSearchInput() {
            const searchInput = document.getElementById('adminProductSearch');
            if (searchInput) {
                searchInput.value = '';
                handleAdminProductFilter();
            }
        }

        function selectAdminCategory(catId) {
            const catSelect = document.getElementById('adminProductCategoryFilter');
            if (catSelect) {
                catSelect.value = catId;
                handleAdminProductFilter();
            }
        }

        function clearAllProductFilters() {
            const searchInput = document.getElementById('adminProductSearch');
            if (searchInput) searchInput.value = '';
            const catSelect = document.getElementById('adminProductCategoryFilter');
            if (catSelect) catSelect.value = 'ALL';
            adminProductStatusFilter = 'ALL';
            handleAdminProductFilter();
        }

        function renderCategoryPills() {
            const pillsContainer = document.getElementById('adminCategoryPills');
            if (!pillsContainer) return;
            const cats = shopData.categories || [];
            let html = `
                <button type="button" onclick="selectAdminCategory('ALL')" class="px-3 py-1 rounded-full text-xs font-bold transition whitespace-nowrap ${adminSelectedCategory === 'ALL' ? 'bg-amber-600 text-white shadow-xs' : 'bg-stone-100 hover:bg-stone-200 text-stone-600'}">
                    အားလုံး (${(shopData.products || []).length})
                </button>
            `;
            cats.forEach(c => {
                const count = (shopData.products || []).filter(p => p.category === c.id || p.category === c.labelEn || p.categoryMm === c.labelMm).length;
                const isSelected = (adminSelectedCategory === c.id || adminSelectedCategory === c.labelEn);
                html += `
                    <button type="button" onclick="selectAdminCategory('${escapeHtml(c.id)}')" class="px-3 py-1 rounded-full text-xs font-bold transition whitespace-nowrap ${isSelected ? 'bg-amber-600 text-white shadow-xs' : 'bg-stone-100 hover:bg-stone-200 text-stone-600'}">
                        ${escapeHtml(c.labelMm || c.labelEn)} (${count})
                    </button>
                `;
            });
            pillsContainer.innerHTML = html;
        }

        function renderProducts() {
            // Update Category Filter Dropdown options
            const catSelect = document.getElementById('adminProductCategoryFilter');
            if (catSelect) {
                const currentVal = catSelect.value || 'ALL';
                const cats = shopData.categories || [];
                let optionsHtml = `<option value="ALL">အမျိုးအစား အားလုံး (All Categories)</option>`;
                cats.forEach(c => {
                    optionsHtml += `<option value="${escapeHtml(c.id)}">${escapeHtml(c.labelMm ? (c.labelMm + ' - ' + c.labelEn) : c.labelEn)}</option>`;
                });
                catSelect.innerHTML = optionsHtml;
                catSelect.value = currentVal;
            }

            renderProductStatusPills();
            renderCategoryPills();
            renderProductsList();
            updateLastProductsBackupLabel();
        }

        function renderProductsList() {
            const container = document.getElementById('adminProductsContainer');
            if (!container) return;
            container.innerHTML = '';

            const allProducts = sortAdminProductsForView(shopData.products || []);
            const filtered = allProducts.filter(p => {
                // Photo / Edit status filter
                if (adminProductStatusFilter === 'UPLOADED_OR_EDITED') {
                    if (!isProductUploadedImage(p) && !isProductEditedOrAdded(p)) return false;
                } else if (adminProductStatusFilter === 'NO_IMAGE') {
                    if (isProductUploadedImage(p)) return false;
                }
                // Category match
                if (adminSelectedCategory !== 'ALL') {
                    const matchCat = (p.category === adminSelectedCategory) ||
                                     (p.category && p.category.toLowerCase() === adminSelectedCategory.toLowerCase()) ||
                                     (p.categoryMm && p.categoryMm === adminSelectedCategory);
                    if (!matchCat) return false;
                }
                // Search match
                if (adminProductSearchQuery) {
                    const q = adminProductSearchQuery;
                    const matchSearch = (p.nameEn && p.nameEn.toLowerCase().includes(q)) ||
                                        (p.nameMm && p.nameMm.toLowerCase().includes(q)) ||
                                        (p.category && p.category.toLowerCase().includes(q)) ||
                                        (p.categoryMm && p.categoryMm.toLowerCase().includes(q)) ||
                                        (p.id && p.id.toLowerCase().includes(q)) ||
                                        (p.productCode && p.productCode.toLowerCase().includes(q)) ||
                                        (p.newProductCode && p.newProductCode.toLowerCase().includes(q)) ||
                                        (Array.isArray(p.colors) && p.colors.some(c => (c.code && c.code.toLowerCase().includes(q)) || (c.newCode && c.newCode.toLowerCase().includes(q)))) ||
                                        (p.material && p.material.toLowerCase().includes(q)) ||
                                        (p.badge && p.badge.toLowerCase().includes(q)) ||
                                        (p.price && p.price.toString().includes(q));
                    if (!matchSearch) return false;
                }
                return true;
            });

            // Update Count display
            const countDisplay = document.getElementById('adminProductsCountDisplay');
            if (countDisplay) {
                countDisplay.innerHTML = `ပြသထားသော ကုန်ပစ္စည်း: <strong class="text-stone-900 font-extrabold">${filtered.length}</strong> / စုစုပေါင်း: <strong>${allProducts.length}</strong> မျိုး`;
            }
            const filterState = document.getElementById('adminProductsFilterState');
            if (filterState) {
                if (adminSelectedCategory !== 'ALL' || adminProductSearchQuery || adminProductStatusFilter !== 'ALL') {
                    filterState.innerHTML = `<button type="button" onclick="clearAllProductFilters()" class="text-amber-700 hover:text-amber-800 underline font-bold flex items-center gap-1">Filter ဖျက်မည် (Reset)</button>`;
                } else {
                    filterState.innerHTML = '';
                }
            }

            if (filtered.length === 0) {
                container.innerHTML = `
                    <div class="bg-white p-12 rounded-3xl border border-stone-200 text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto">
                            <i data-lucide="search-x" class="w-6 h-6"></i>
                        </div>
                        <h5 class="font-extrabold text-stone-800 text-sm">ရှာဖွေမှုနှင့် ကိုက်ညီသော ကုန်ပစ္စည်း မရှိပါ</h5>
                        <p class="text-xs text-stone-500">ရှာဖွေသည့် စာလုံး သို့မဟုတ် Category ကို ပြောင်းလဲ စစ်ဆေးကြည့်ပါ</p>
                        <button type="button" onclick="clearAllProductFilters()" class="px-4 py-2 bg-stone-900 text-white rounded-xl text-xs font-bold hover:bg-stone-800 transition">
                            Filter အားလုံး ဖျက်မည်
                        </button>
                    </div>
                `;
                lucide.createIcons();
                return;
            }

            filtered.forEach(p => {
                const hasImg = isProductUploadedImage(p);
                const actTime = p.updatedAt || p.createdAt || '';
                const div = document.createElement('div');
                div.className = `bg-white p-4 rounded-3xl border ${hasImg ? 'border-emerald-200/80' : 'border-stone-200'} shadow-sm flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4 text-xs hover:border-amber-200 transition`;
                div.innerHTML = `
                    <div class="flex items-start sm:items-center gap-3 flex-1 min-w-0">
                    <img src="${escapeHtml(p.image)}" class="w-14 h-14 rounded-2xl object-cover border border-stone-200 flex-shrink-0" onerror="this.src='https://images.unsplash.com/photo-1584917865442-de89df76afd3?w=200'">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            ${p.productCode ? `<span class="bg-stone-900 text-amber-300 font-mono font-bold px-2 py-0.5 rounded text-[10px]" title="Product Code">${escapeHtml(p.productCode)}</span>` : ''}
                            ${p.newProductCode ? `<span class="bg-teal-900 text-teal-200 font-mono font-bold px-2 py-0.5 rounded text-[10px]" title="New Product Code">NEW: ${escapeHtml(p.newProductCode)}</span>` : ''}
                            <h5 class="font-extrabold text-stone-900 text-sm truncate">${escapeHtml(p.nameEn)}</h5>
                            ${hasImg
                                ? `<span class="bg-emerald-100 text-emerald-800 font-bold px-2 py-0.5 rounded text-[10px]">📷 ပုံတင်ပြီး</span>`
                                : `<span class="bg-stone-100 text-stone-500 font-bold px-2 py-0.5 rounded text-[10px]">🖼️ ပုံမတင်ရသေး</span>`
                            }
                            ${actTime ? `<span class="bg-amber-50 text-amber-800 border border-amber-200 font-semibold px-2 py-0.5 rounded text-[10px]">${p.lastAction === 'added' ? '✨ အသစ်ထည့်' : '✏️ Edit ပြီး'}: ${escapeHtml(formatMyanmarDateTime(actTime))}</span>` : ''}
                            ${p.badge ? `<span class="bg-amber-100 text-amber-900 font-bold px-2 py-0.5 rounded text-[10px]">${escapeHtml(p.badge)}</span>` : ''}
                            ${p.isOnPromotion ? `<span class="bg-rose-100 text-rose-700 font-bold px-2 py-0.5 rounded text-[10px]">🔥 Promo${p.promotionEndDate ? ` (${escapeHtml(p.promotionEndDate)} ထိ)` : ''}</span>` : ''}
                            ${p.hoverVideo ? `<span class="bg-sky-100 text-sky-800 font-bold px-2 py-0.5 rounded text-[10px]">🎬 Hover Video</span>` : ''}
                        </div>
                        <p class="text-stone-500 mt-0.5 truncate">${escapeHtml(p.nameMm)}</p>
                        <div class="flex flex-wrap items-center gap-2 sm:gap-3 mt-1.5 text-stone-600 font-semibold">
                            <span class="inline-flex items-center gap-1">
                                <span class="text-stone-400">Category:</span>
                                <span class="bg-stone-100 text-stone-800 px-2 py-0.5 rounded text-[10px] font-bold">${escapeHtml(p.category)}</span>
                            </span>
                            <span>ဈေးနှုန်း: <strong class="text-amber-700">${p.price.toLocaleString()} Ks</strong>${(p.originalPrice && p.originalPrice > p.price) ? ` <span class="text-stone-400 line-through text-[11px]">${p.originalPrice.toLocaleString()} Ks</span>` : ''}${p.hidePrice ? ` <span class="bg-purple-100 text-purple-800 px-2 py-0.5 rounded-full text-[10px] font-bold ml-1">🙈 Hide Price</span>` : ''}</span>
                            ${(p.colors && p.colors.length > 0 && !(p.colors.length === 1 && String(p.colors[0].name || '').toLowerCase() === 'default')) ? `<span class="inline-flex items-center gap-1.5 flex-wrap bg-stone-50 border border-stone-200 px-2 py-1 rounded-xl text-[10px]">${p.colors.map((c, cIdx) => {
                                const cOut = Boolean(c.outOfStock);
                                const newCodeTip = c.newCode ? ` | New: ${c.newCode}` : '';
                                return `<button type="button" onclick="toggleColorOutOfStock('${escapeHtml(p.id)}', ${cIdx}, ${!cOut})" title="${escapeHtml(c.name)}${escapeHtml(newCodeTip)} — နှိပ်၍ ${cOut ? 'In Stock' : 'Out of Stock'} ပြောင်းမည်" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full border transition ${cOut ? 'bg-red-50 border-red-300 text-red-700' : 'bg-white border-stone-200 text-stone-700 hover:border-amber-400'}"><span class="w-2.5 h-2.5 rounded-full border border-black/20 ${cOut ? 'opacity-45' : ''}" style="background-color:${escapeHtml(c.hex || '#9C5B34')}"></span>${c.code ? `<span class="font-mono font-bold ${cOut ? 'line-through' : ''}">${escapeHtml(c.code)}</span>` : `<span class="${cOut ? 'line-through' : ''}">${escapeHtml(c.name)}</span>`}${c.newCode ? `<span class="font-mono text-teal-700 font-bold ${cOut ? 'line-through' : ''}">(${escapeHtml(c.newCode)})</span>` : ''}${cOut ? `<span class="text-[9px] font-black text-red-600">Out</span>` : ''}</button>`;
                            }).join('')}<span>(${p.colors.length} ရောင်)</span></span>` : ''}
                            ${p.salesCount > 0 ? `<span>ရောင်းရ: <strong class="text-stone-900">${p.salesCount} လုံး</strong></span>` : ''}
                            ${p.outOfStock
                                ? `<span class="bg-red-100 text-red-700 px-2 py-0.5 rounded-full text-[10px] font-black">Out of Stock (ပစ္စည်းပြတ်)</span>`
                                : `<span class="bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full text-[10px] font-bold">In Stock</span>`
                            }
                        </div>
                    </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 sm:flex-shrink-0 w-full sm:w-auto pt-2 sm:pt-0 border-t sm:border-t-0 border-stone-100">
                        <button onclick="toggleProductOutOfStock('${escapeHtml(p.id)}', ${!p.outOfStock})" class="px-3 py-1.5 ${p.outOfStock ? 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200' : 'bg-amber-50 hover:bg-amber-100 text-amber-800 border-amber-200'} border rounded-xl font-bold transition">
                            ${p.outOfStock ? 'In Stock ထားမည်' : 'Out of Stock'}
                        </button>
                        <button onclick="editProduct('${escapeHtml(p.id)}')" class="px-3 py-1.5 bg-stone-100 hover:bg-stone-200 border border-stone-300 rounded-xl font-bold transition">
                            Edit
                        </button>
                        <button onclick="deleteProduct('${escapeHtml(p.id)}')" class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-xl font-bold transition">
                            Delete
                        </button>
                    </div>
                `;
                container.appendChild(div);
            });
            lucide.createIcons();
        }

        // ===================================================================
        // TODAY'S UPLOADED PRODUCTS RECORD (DATE-GROUPED RECORD PAGE)
        // ===================================================================
        let productRecordRange = 'all'; // 'all' | 'today' | 'yesterday' | '7days' | 'custom'
        let productRecordPickedDate = '';

        function setProductRecordRange(range) {
            productRecordRange = range || 'all';
            if (range !== 'custom') {
                productRecordPickedDate = '';
                const picker = document.getElementById('recordDatePicker');
                if (picker) picker.value = '';
                const clearBtn = document.getElementById('btnClearRecordDate');
                if (clearBtn) clearBtn.classList.add('hidden');
            }
            document.querySelectorAll('.rec-range-btn').forEach(btn => {
                const isAct = btn.getAttribute('data-range') === productRecordRange;
                btn.className = isAct
                    ? 'rec-range-btn px-3 py-1.5 rounded-xl font-bold transition bg-emerald-600 text-white shadow-xs'
                    : 'rec-range-btn px-3 py-1.5 rounded-xl font-bold transition bg-stone-100 hover:bg-stone-200 text-stone-700';
            });
            renderProductRecords();
        }

        function handleProductRecordDatePick() {
            const picker = document.getElementById('recordDatePicker');
            const val = picker ? picker.value.trim() : '';
            const clearBtn = document.getElementById('btnClearRecordDate');
            if (val) {
                productRecordPickedDate = val;
                productRecordRange = 'custom';
                if (clearBtn) clearBtn.classList.remove('hidden');
                document.querySelectorAll('.rec-range-btn').forEach(btn => {
                    btn.className = 'rec-range-btn px-3 py-1.5 rounded-xl font-bold transition bg-stone-100 hover:bg-stone-200 text-stone-700';
                });
                renderProductRecords();
            } else {
                clearProductRecordDatePick();
            }
        }

        function clearProductRecordDatePick() {
            productRecordPickedDate = '';
            const picker = document.getElementById('recordDatePicker');
            if (picker) picker.value = '';
            const clearBtn = document.getElementById('btnClearRecordDate');
            if (clearBtn) clearBtn.classList.add('hidden');
            setProductRecordRange('all');
        }

        function openProductEditFromRecord(productId) {
            const exists = (shopData.products || []).some(p => p.id === productId);
            if (!exists) {
                alert('ဤ Product ကို Products စာရင်းမှ ဖျက်ပြီးဖြစ်နေပါသည်။');
                return;
            }
            switchTab('products');
            editProduct(productId);
        }

        function renderProductRecords() {
            const container = document.getElementById('productRecordsContainer');
            const allRecords = Array.isArray(shopData.productRecords) ? shopData.productRecords : [];
            const todayYmd = getMyanmarTodayDateStr();
            const yesterdayYmd = shiftYmdDate(todayYmd, -1);
            const sevenDaysStart = shiftYmdDate(todayYmd, -6);

            // Compute summary stats
            const todayRecs = allRecords.filter(r => r.recordDate === todayYmd);
            const todayAdded = todayRecs.filter(r => r.actionType === 'added').length;
            const todayEdited = todayRecs.length - todayAdded;
            const todayPhotos = todayRecs.filter(r => Boolean(r.hasUploadedImage)).length;
            const uniqueDates = new Set(allRecords.map(r => r.recordDate).filter(Boolean));
            const totalUploadedProds = (shopData.products || []).filter(p => isProductUploadedImage(p)).length;

            const setTxt = (id, text) => { const el = document.getElementById(id); if (el) el.innerText = text; };
            setTxt('recStatToday', `${todayRecs.length.toLocaleString()} မျိုး`);
            setTxt('recStatTodayDate', `Date: ${todayYmd}`);
            setTxt('recStatTodayBreakdown', `အသစ် ${todayAdded} • Edit ${todayEdited}`);
            setTxt('recStatTodayPhotos', `📷 ပုံတင်ပြီး: ${todayPhotos} မျိုး`);
            setTxt('recStatTotalDays', `${uniqueDates.size.toLocaleString()} ရက်`);
            setTxt('recStatTotalCount', `${allRecords.length.toLocaleString()} ခု`);
            setTxt('recStatTotalUploaded', `ပုံတင်ပြီး Product: ${totalUploadedProds.toLocaleString()} မျိုး`);
            setTxt('badgeTodayProductsCount', todayRecs.length);

            if (!container) return;

            const searchVal = (document.getElementById('recordSearchInput')?.value || '').trim().toLowerCase();
            const actionFilter = document.getElementById('recordActionFilter')?.value || 'ALL';

            const filtered = allRecords.filter(r => {
                if (productRecordRange === 'today' && r.recordDate !== todayYmd) return false;
                if (productRecordRange === 'yesterday' && r.recordDate !== yesterdayYmd) return false;
                if (productRecordRange === '7days' && (r.recordDate < sevenDaysStart || r.recordDate > todayYmd)) return false;
                if (productRecordRange === 'custom' && productRecordPickedDate && r.recordDate !== productRecordPickedDate) return false;

                if (actionFilter === 'added' && r.actionType !== 'added') return false;
                if (actionFilter === 'edited' && r.actionType !== 'edited') return false;
                if (actionFilter === 'has_photo' && !r.hasUploadedImage) return false;

                if (searchVal) {
                    const hit = (r.nameEn && r.nameEn.toLowerCase().includes(searchVal)) ||
                                (r.nameMm && r.nameMm.toLowerCase().includes(searchVal)) ||
                                (r.productCode && r.productCode.toLowerCase().includes(searchVal)) ||
                                (r.productId && r.productId.toLowerCase().includes(searchVal)) ||
                                (r.category && r.category.toLowerCase().includes(searchVal)) ||
                                (r.actorName && r.actorName.toLowerCase().includes(searchVal)) ||
                                (r.recordDate && r.recordDate.includes(searchVal));
                    if (!hit) return false;
                }
                return true;
            });

            // Group by recordDate (DESC)
            const grouped = new Map();
            filtered.forEach(r => {
                const dt = r.recordDate || 'Unknown';
                if (!grouped.has(dt)) grouped.set(dt, []);
                grouped.get(dt).push(r);
            });
            const sortedDates = Array.from(grouped.keys()).sort((a, b) => b.localeCompare(a));

            const summaryEl = document.getElementById('recordFilterSummary');
            if (summaryEl) {
                summaryEl.innerHTML = `ပြသထားသော Record: <strong class="text-stone-900 font-extrabold">${filtered.length}</strong> ခု (${sortedDates.length} ရက်)`;
            }
            const activeLabelEl = document.getElementById('recordActiveDateLabel');
            if (activeLabelEl) {
                const modeLabels = {
                    'all': 'Date အလိုက် Record အားလုံး (အသစ်ဆုံးရက် ထိပ်ဆုံး)',
                    'today': `ယနေ့ Record (${todayYmd})`,
                    'yesterday': `မနေ့က Record (${yesterdayYmd})`,
                    '7days': `၇ ရက်အတွင်း Record (${sevenDaysStart} မှ ${todayYmd})`,
                    'custom': `ရွေးချယ်ထားသော ရက်စွဲ Record: ${productRecordPickedDate}`
                };
                activeLabelEl.innerText = modeLabels[productRecordRange] || '';
            }

            const existingProductIds = new Set((shopData.products || []).map(p => p.id));
            let html = '';

            // Always show Today's Record section at the top when viewing 'all' or 'today' and Today has 0 records yet (no search/action filter hiding it)
            const showEmptyTodayBanner = (productRecordRange === 'all' || productRecordRange === 'today') &&
                                         !grouped.has(todayYmd) &&
                                         !searchVal &&
                                         actionFilter === 'ALL';
            if (showEmptyTodayBanner) {
                const todayHead = formatRecordDateHeading(todayYmd, todayYmd);
                html += `
                    <div class="bg-white rounded-3xl border-2 border-emerald-200 shadow-sm overflow-hidden">
                        <div class="px-5 py-3.5 bg-gradient-to-r from-emerald-50 to-white border-b border-emerald-100 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                                    <i data-lucide="calendar-check" class="w-4 h-4"></i>
                                </span>
                                <div>
                                    <h5 class="font-black text-emerald-950 text-sm">${escapeHtml(todayHead.label)}</h5>
                                    <p class="text-[11px] text-emerald-700 font-semibold">Date: ${escapeHtml(todayYmd)}</p>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-extrabold">Record: 0 မျိုး</span>
                        </div>
                        <div class="p-6 text-center space-y-2.5">
                            <p class="text-xs font-bold text-stone-600">ယနေ့ (${escapeHtml(todayYmd)}) အတွက် Product အသစ် (သို့) Edit / ပုံတင်ထားသော Record မရှိသေးပါ။</p>
                            <p class="text-[11px] text-stone-400">Product အသစ်ထည့်ခြင်း သို့မဟုတ် Edit ပြီး ပုံတင်လိုက်ပါက ဤနေရာတွင် ယနေ့ Record အဖြစ် အလိုအလျောက် မှတ်တမ်းတင်ပေးပါမည်။</p>
                            <div class="pt-1 flex items-center justify-center gap-2">
                                <button type="button" onclick="switchTab('products'); openProductForm();" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition">+ ပစ္စည်းအသစ် ထည့်မည်</button>
                                <button type="button" onclick="switchTab('products')" class="px-4 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold transition">Products Edit လုပ်မည်</button>
                            </div>
                        </div>
                    </div>
                `;
            }

            if (sortedDates.length === 0 && !showEmptyTodayBanner) {
                html += `
                    <div class="bg-white p-12 rounded-3xl border border-stone-200 text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto">
                            <i data-lucide="calendar-x" class="w-6 h-6"></i>
                        </div>
                        <h5 class="font-extrabold text-stone-800 text-sm">ရွေးချယ်ထားသော ရက်စွဲ / ရှာဖွေမှုအတွက် Record မတွေ့ရှိပါ</h5>
                        <p class="text-xs text-stone-500">အခြားရက်စွဲ သို့မဟုတ် "Date အလိုက် အားလုံး" ကို ရွေးချယ်ကြည့်ပါ</p>
                        <button type="button" onclick="clearProductRecordDatePick()" class="px-4 py-2 bg-stone-900 text-white rounded-xl text-xs font-bold hover:bg-stone-800 transition">
                            Record အားလုံး ပြန်ကြည့်မည်
                        </button>
                    </div>
                `;
                container.innerHTML = html;
                lucide.createIcons();
                return;
            }

            sortedDates.forEach(dateKey => {
                const items = grouped.get(dateKey) || [];
                const head = formatRecordDateHeading(dateKey, todayYmd);
                const addedCnt = items.filter(r => r.actionType === 'added').length;
                const editedCnt = items.length - addedCnt;
                const photoCnt = items.filter(r => Boolean(r.hasUploadedImage)).length;

                const borderCls = head.isToday ? 'border-2 border-emerald-300' : 'border border-stone-200';
                const headerBg = head.isToday
                    ? 'bg-gradient-to-r from-emerald-50 via-emerald-50/60 to-white border-emerald-200'
                    : 'bg-stone-50/90 border-stone-200';
                const iconBg = head.isToday ? 'bg-emerald-600 text-white' : 'bg-stone-800 text-amber-300';

                html += `
                    <div class="bg-white rounded-3xl ${borderCls} shadow-sm overflow-hidden">
                        <div class="px-4 sm:px-5 py-3.5 ${headerBg} border-b flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-xl ${iconBg} flex items-center justify-center shrink-0">
                                    <i data-lucide="${head.isToday ? 'calendar-check' : 'calendar'}" class="w-4 h-4"></i>
                                </span>
                                <div>
                                    <h5 class="font-black ${head.isToday ? 'text-emerald-950' : 'text-stone-900'} text-sm">${escapeHtml(head.label)}</h5>
                                    <p class="text-[11px] ${head.isToday ? 'text-emerald-700' : 'text-stone-500'} font-semibold">Date: ${escapeHtml(dateKey)} • ➕ အသစ် ${addedCnt} • ✏️ Edit ${editedCnt} • 📷 ပုံတင်ပြီး ${photoCnt}</p>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-full ${head.isToday ? 'bg-emerald-600 text-white' : 'bg-stone-900 text-amber-300'} text-xs font-extrabold whitespace-nowrap">
                                Record: ${items.length} မျိုး
                            </span>
                        </div>

                        <div class="divide-y divide-stone-100">
                            ${items.map((r, idx) => {
                                const stillExists = existingProductIds.has(r.productId);
                                const isAdded = r.actionType === 'added';
                                const hasImg = Boolean(r.hasUploadedImage);
                                const timeLabel = formatMyanmarDateTime(r.createdAt, true);
                                return `
                                    <div class="p-3.5 sm:px-5 hover:bg-stone-50/70 transition flex flex-col sm:flex-row sm:items-center gap-3 text-xs">
                                        <div class="flex items-start sm:items-center gap-3 flex-1 min-w-0">
                                            <span class="w-6 h-6 rounded-full bg-stone-100 text-stone-600 font-black text-[10px] flex items-center justify-center shrink-0">${idx + 1}</span>
                                            <img src="${escapeHtml(r.image || 'assets/images/pontpont_logo.jpg')}" class="w-12 h-12 rounded-2xl object-cover border border-stone-200 shrink-0" onerror="this.src='assets/images/pontpont_logo.jpg'">
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    ${r.productCode ? `<span class="bg-stone-900 text-amber-300 font-mono font-bold px-2 py-0.5 rounded text-[10px]">${escapeHtml(r.productCode)}</span>` : ''}
                                                    <h6 class="font-extrabold text-stone-900 text-xs sm:text-sm truncate">${escapeHtml(r.nameEn || r.nameMm)}</h6>
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold ${isAdded ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900'}">
                                                        ${isAdded ? '➕ အသစ်ထည့် Record' : '✏️ Edit Record'}
                                                    </span>
                                                    ${hasImg
                                                        ? `<span class="bg-sky-100 text-sky-800 font-bold px-2 py-0.5 rounded text-[10px]">📷 ပုံတင်ပြီး</span>`
                                                        : `<span class="bg-stone-100 text-stone-500 font-bold px-2 py-0.5 rounded text-[10px]">🖼️ ပုံမတင်ရသေး</span>`
                                                    }
                                                </div>
                                                ${r.nameMm && r.nameMm !== r.nameEn ? `<p class="text-stone-500 text-[11px] truncate mt-0.5">${escapeHtml(r.nameMm)}</p>` : ''}
                                                <div class="flex flex-wrap items-center gap-2 sm:gap-3 mt-1 text-[11px] text-stone-500 font-semibold">
                                                    <span class="bg-stone-100 text-stone-700 px-2 py-0.5 rounded text-[10px] font-bold">${escapeHtml(r.categoryMm || r.category)}</span>
                                                    <span>ဈေးနှုန်း: <strong class="text-amber-700">${Number(r.price || 0).toLocaleString()} Ks</strong></span>
                                                    ${timeLabel ? `<span>🕒 ${escapeHtml(timeLabel)}</span>` : ''}
                                                    ${r.actorName ? `<span>👤 ${escapeHtml(r.actorName)}</span>` : ''}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0 pl-9 sm:pl-0">
                                            ${stillExists
                                                ? `<button type="button" onclick="openProductEditFromRecord('${escapeHtml(r.productId)}')" class="px-3 py-1.5 bg-stone-100 hover:bg-stone-200 border border-stone-300 text-stone-800 rounded-xl font-bold text-xs transition flex items-center gap-1">
                                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Edit
                                                </button>`
                                                : `<span class="px-2.5 py-1 rounded-xl bg-red-50 text-red-600 border border-red-200 text-[10px] font-bold">ဖျက်ပြီး</span>`
                                            }
                                        </div>
                                    </div>
                                `;
                            }).join('')}
                        </div>
                    </div>
                `;
            });

            container.innerHTML = html;
            lucide.createIcons();
        }

        // ===================================================================
        // CATEGORIES MANAGEMENT
        // ===================================================================
        function openCategoryForm() {
            document.getElementById('catFormLabelEn').value = '';
            document.getElementById('catFormLabelMm').value = '';
            document.getElementById('categoryFormCard').classList.remove('hidden');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function closeCategoryForm() {
            document.getElementById('categoryFormCard').classList.add('hidden');
        }

        async function handleSaveCategory(e) {
            e.preventDefault();
            const labelEn = document.getElementById('catFormLabelEn').value.trim();
            const labelMm = document.getElementById('catFormLabelMm').value.trim() || labelEn;

            if (!labelEn) {
                alert('အင်္ဂလိပ်အမည် ဖြည့်စွက်ပေးပါ။');
                return;
            }

            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'ADD_CATEGORY',
                        category: { labelEn, labelMm }
                    })
                });
                const data = await res.json();
                if (data.ok) {
                    closeCategoryForm();
                    loadData();
                } else {
                    alert(data.error || 'အမျိုးအစား ထည့်သွင်းခြင်း မအောင်မြင်ပါ။');
                }
            } catch (err) {
                alert('ချိတ်ဆက်မှု မအောင်မြင်ပါ: ' + err);
            }
        }

        async function deleteCategory(categoryId) {
            if (categoryId === 'All') {
                alert('All Bags အမျိုးအစားအား ဖျက်၍ မရပါ။');
                return;
            }
            const productCount = (shopData.products || []).filter(p => p.category === categoryId).length;
            let msg = `"${categoryId}" အမျိုးအစားအား ဖျက်ရန် သေချာပါသလား?`;
            if (productCount > 0) {
                msg += `\n(သတိပြုရန်: ဤအမျိုးအစားအောက်တွင် ပစ္စည်း ${productCount} ခု ရှိနေပါသည်)`;
            }
            if (!confirm(msg)) return;

            try {
                await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'DELETE_CATEGORY', categoryId })
                });
                loadData();
            } catch (err) {
                alert('ဖျက်ပစ်မှု မအောင်မြင်ပါ: ' + err);
            }
        }

        function renderCategories() {
            const container = document.getElementById('adminCategoriesContainer');
            if (!container) return;
            container.innerHTML = '';

            (shopData.categories || []).forEach(c => {
                const productCount = (shopData.products || []).filter(p => p.category === c.id).length;
                const card = document.createElement('div');
                card.className = 'bg-white p-5 rounded-3xl border border-stone-200 shadow-sm flex flex-col justify-between text-xs space-y-4';

                card.innerHTML = `
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-bold text-amber-800 bg-amber-50 border border-amber-200 px-2.5 py-0.5 rounded-lg text-xs">${escapeHtml(c.id)}</span>
                            <span class="text-[11px] font-bold text-stone-500 bg-stone-100 px-2 py-0.5 rounded-full">${productCount} items</span>
                        </div>
                        <div>
                            <h5 class="font-black text-stone-900 text-sm">${escapeHtml(c.labelEn)}</h5>
                            <p class="text-stone-500 font-medium text-xs mt-0.5">${escapeHtml(c.labelMm || c.labelEn)}</p>
                        </div>
                    </div>
                    <div class="pt-2 border-t border-stone-100 flex items-center justify-between">
                        <span class="text-[11px] text-stone-400">Sort Order: #${c.sortOrder || 0}</span>
                        ${c.id !== 'All' ? `
                            <button onclick="deleteCategory('${escapeHtml(c.id)}')" class="px-3 py-1 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-xl font-bold transition flex items-center gap-1">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Delete
                            </button>
                        ` : '<span class="text-stone-400 font-bold text-[11px]">Default Category</span>'}
                    </div>
                `;
                container.appendChild(card);
            });
            lucide.createIcons();
        }

        // ===================================================================
        // ANNOUNCEMENTS MANAGEMENT
        // ===================================================================
        let selectedAnnouncementImageBase64 = null;

        function handleAnnouncementImageSelect(event) {
            const file = event.target.files[0];
            if (!file) return;
            if (file.size > 5 * 1024 * 1024) {
                alert('ပုံအရွယ်အစားသည် 5MB ထက် မကျော်ရပါ');
                return;
            }
            const reader = new FileReader();
            reader.onload = function(e) {
                selectedAnnouncementImageBase64 = e.target.result;
                const previewImg = document.getElementById('annImagePreview');
                const wrapper = document.getElementById('annImagePreviewWrapper');
                if (previewImg && wrapper) {
                    previewImg.src = selectedAnnouncementImageBase64;
                    wrapper.classList.remove('hidden');
                }
            };
            reader.readAsDataURL(file);
        }

        function updateAnnouncementImagePreview(url) {
            const previewImg = document.getElementById('annImagePreview');
            const wrapper = document.getElementById('annImagePreviewWrapper');
            if (url && url.trim()) {
                selectedAnnouncementImageBase64 = null;
                if (previewImg && wrapper) {
                    previewImg.src = url.trim();
                    wrapper.classList.remove('hidden');
                }
            } else if (!selectedAnnouncementImageBase64 && wrapper) {
                wrapper.classList.add('hidden');
            }
        }

        function clearAnnouncementImagePreview() {
            selectedAnnouncementImageBase64 = null;
            const fileInput = document.getElementById('annImageFile');
            if (fileInput) fileInput.value = '';
            const urlInput = document.getElementById('annImage');
            if (urlInput) urlInput.value = '';
            const wrapper = document.getElementById('annImagePreviewWrapper');
            if (wrapper) wrapper.classList.add('hidden');
        }

        async function handleAddAnnouncement(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSubmitAnn');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `<span>တင်နေပါသည်...</span>`;
            }

            try {
                let imageUrl = document.getElementById('annImage').value.trim() || null;

                // If user selected a local file, upload it first
                if (selectedAnnouncementImageBase64) {
                    const upRes = await fetch('api/shop.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'UPLOAD_IMAGE', image_data: selectedAnnouncementImageBase64, folder: 'announcements' })
                    });
                    const upData = await upRes.json();
                    if (upData.ok && upData.url) {
                        imageUrl = upData.url;
                    } else {
                        alert('ပုံတင်သွင်းမှု မအောင်မြင်ပါ: ' + (upData.error || 'Server error'));
                        if (btn) {
                            btn.disabled = false;
                            btn.innerHTML = `<i data-lucide="send" class="w-4 h-4"></i><span>ကြေညာချက် တင်မည်</span>`;
                            lucide.createIcons();
                        }
                        return;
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
                clearAnnouncementImagePreview();
                alert('ကြေညာချက် အသစ် အောင်မြင်စွာ တင်ပြီးပါပြီ! ✅');
                loadData();
            } catch (err) {
                alert('ကြေညာချက် တင်သွင်းမှု မအောင်မြင်ပါ: ' + err);
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = `<i data-lucide="send" class="w-4 h-4"></i><span>ကြေညာချက် တင်မည်</span>`;
                    lucide.createIcons();
                }
            }
        }

        async function uploadAnnouncementImageFile(annId, event) {
            const file = event.target.files[0];
            if (!file) return;
            if (file.size > 5 * 1024 * 1024) {
                alert('ပုံအရွယ်အစားသည် 5MB ထက် မကျော်ရပါ');
                return;
            }
            const reader = new FileReader();
            reader.onload = async function(e) {
                const base64Data = e.target.result;
                try {
                    const upRes = await fetch('api/shop.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'UPLOAD_IMAGE', image_data: base64Data, folder: 'announcements' })
                    });
                    const upData = await upRes.json();
                    if (upData.ok && upData.url) {
                        await fetch('api/shop.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ action: 'UPDATE_ANNOUNCEMENT_IMAGE', announcementId: annId, image: upData.url })
                        });
                        alert('ကြေညာချက် ဓာတ်ပုံ အောင်မြင်စွာ တင်ပြီးပါပြီ! Slide Show တွင် ပြသပါမည်။ ✅');
                        loadData();
                    } else {
                        alert('Upload မအောင်မြင်ပါ: ' + (upData.error || 'Server error'));
                    }
                } catch (err) {
                    alert('Upload Error: ' + err);
                }
            };
            reader.readAsDataURL(file);
        }

        async function deleteAnnouncement(announcementId) {
            if (!confirm('ဤကြေညာချက်အား ဖျက်ရန် သေချာပါသလား?')) return;
            try {
                await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'DELETE_ANNOUNCEMENT', announcementId })
                });
                loadData();
            } catch (err) {
                alert('ဖျက်ပစ်မှု မအောင်မြင်ပါ: ' + err);
            }
        }

        function renderAnnouncements() {
            const container = document.getElementById('adminAnnouncementsContainer');
            container.innerHTML = '';
            (shopData.announcements || []).forEach(a => {
                const div = document.createElement('div');
                div.className = 'bg-white p-4 rounded-3xl border border-stone-200 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-xs';
                div.innerHTML = `
                    <div class="flex items-center gap-3 w-full sm:w-auto">
                        <!-- Image Thumbnail -->
                        <div class="relative group w-16 h-16 rounded-2xl overflow-hidden border border-stone-200 bg-stone-100 shrink-0 flex items-center justify-center">
                            ${a.image ? `
                                <img src="${escapeHtml(a.image)}" alt="${escapeHtml(a.title)}" class="w-full h-full object-cover">
                            ` : `
                                <div class="flex flex-col items-center justify-center text-stone-400 text-[10px]">
                                    <i data-lucide="image" class="w-5 h-5 mb-0.5"></i>
                                    <span>ပုံမရှိပါ</span>
                                </div>
                            `}
                            <label class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 flex flex-col items-center justify-center text-white cursor-pointer transition text-[9px] font-bold p-1 text-center">
                                <i data-lucide="camera" class="w-4 h-4 mb-0.5"></i>
                                <span>ပုံပြောင်း</span>
                                <input type="file" accept="image/*" class="hidden" onchange="uploadAnnouncementImageFile('${escapeHtml(a.id)}', event)">
                            </label>
                        </div>
                        <div class="space-y-1 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-extrabold text-stone-900 text-sm">${escapeHtml(a.title)}</span>
                                <span class="bg-amber-100 text-amber-800 font-bold px-2 py-0.5 rounded text-[10px]">${escapeHtml(a.tag)}</span>
                            </div>
                            <p class="text-stone-600 line-clamp-1">${escapeHtml(a.content)}</p>
                            <p class="text-[11px] text-stone-400">တင်သည့်ရက်: ${new Date(a.createdAt).toLocaleDateString()} • တင်သူ: ${escapeHtml(a.authorName)}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                        <label class="px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 rounded-xl font-bold transition cursor-pointer flex items-center gap-1.5 text-xs">
                            <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                            <span>${a.image ? 'ပုံပြောင်းမည်' : 'ပုံတင်မည်'}</span>
                            <input type="file" accept="image/*" class="hidden" onchange="uploadAnnouncementImageFile('${escapeHtml(a.id)}', event)">
                        </label>
                        <button onclick="deleteAnnouncement('${escapeHtml(a.id)}')" class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-xl font-bold transition">
                            Delete
                        </button>
                    </div>
                `;
                container.appendChild(div);
            });
            lucide.createIcons();
        }

        // ===================================================================
        // USERS MANAGEMENT
        // ===================================================================
        function getUserRoleDisplay(role) {
            if (role === 'admin') return { label: 'Main Admin', cls: 'bg-amber-100 text-amber-900' };
            if (role === 'sale_admin') return { label: 'Sale Admin', cls: 'bg-sky-100 text-sky-900' };
            return { label: 'Customer', cls: 'bg-stone-100 text-stone-600' };
        }

        function renderUsers() {
            const container = document.getElementById('adminUsersContainer');
            if (!container) return;
            container.innerHTML = '';
            (shopData.users || []).forEach(u => {
                const roleInfo = getUserRoleDisplay(u.role);
                const div = document.createElement('div');
                div.className = 'bg-white p-4 rounded-3xl border border-stone-200 shadow-sm flex flex-wrap items-center justify-between gap-3 text-xs';
                div.innerHTML = `
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-stone-900 text-sm">${escapeHtml(u.name)}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold ${roleInfo.cls}">[${roleInfo.label}]</span>
                        </div>
                        <p class="text-stone-500 mt-0.5">${escapeHtml(u.email)} • ${escapeHtml(u.phone)} • ${escapeHtml(u.city)}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        ${u.id !== shopData.currentUser.id ? `
                            <select onchange="updateUserRole('${escapeHtml(u.id)}', this.value)" class="px-3 py-1.5 bg-stone-50 hover:bg-stone-100 border border-stone-300 rounded-xl font-bold text-xs focus:ring-2 focus:ring-amber-500">
                                <option value="customer" ${u.role === 'customer' ? 'selected' : ''}>Customer</option>
                                <option value="sale_admin" ${u.role === 'sale_admin' ? 'selected' : ''}>Sale Admin</option>
                                <option value="admin" ${u.role === 'admin' ? 'selected' : ''}>Main Admin</option>
                            </select>
                            <button onclick="deleteUser('${escapeHtml(u.id)}')" class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-xl font-bold transition">
                                Delete
                            </button>
                        ` : '<span class="text-stone-400 font-bold px-3 py-1">(Your Account)</span>'}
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
                loadData();
            } catch (err) {
                alert('Role ပြင်ဆင်မှု မအောင်မြင်ပါ: ' + err);
            }
        }

        async function deleteUser(userId) {
            if (!confirm('ဤ User အကောင့်အား ဖျက်ရန် သေချာပါသလား?')) return;
            try {
                await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'DELETE_USER', userId })
                });
                loadData();
            } catch (err) {
                alert('User ဖျက်ပစ်မှု မအောင်မြင်ပါ: ' + err);
            }
        }

        // ===================================================================
        // THEME MANAGEMENT
        // ===================================================================
        function renderTheme() {
            const current = shopData.theme || 'luxury-gold';
            document.querySelectorAll('.theme-card').forEach(card => {
                card.classList.remove('border-amber-500', 'border-pink-500', 'border-emerald-500', 'border-sky-500', 'border-neutral-900', 'shadow-md');
                card.classList.add('border-stone-200');
            });
            const active = document.getElementById('theme-' + current);
            if (active) {
                active.classList.remove('border-stone-200');
                const activeBorder = current === 'christmas-snow'
                    ? 'border-sky-500'
                    : (current === 'charles-keith' ? 'border-neutral-900' : 'border-amber-500');
                active.classList.add(activeBorder, 'shadow-md');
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
                renderTheme();
                alert('Shop theme ပြောင်းလဲပြီးပါပြီ။');
            } catch (err) {
                alert('Theme ပြောင်းလဲမှု မအောင်မြင်ပါ: ' + err);
            }
        }

        // ===================================================================
        // PAYMENT SLIP INSPECTION, VERIFICATION & INVOICE MODALS
        // ===================================================================
        let activeSlipOrderId = null;
        let activeSlipZoom = 1;
        let activeSlipRotation = 0;
        let adminAttachSlipTargetOrderId = null;

        function applySlipTransform() {
            const img = document.getElementById('slipModalImg');
            const zoomTxt = document.getElementById('slipZoomLevelText');
            if (img) {
                img.style.transform = `scale(${activeSlipZoom}) rotate(${activeSlipRotation}deg)`;
                img.style.cursor = activeSlipZoom > 1 ? 'zoom-out' : 'zoom-in';
            }
            if (zoomTxt) {
                zoomTxt.innerText = `${Math.round(activeSlipZoom * 100)}%`;
            }
        }

        function adjustSlipZoom(delta) {
            activeSlipZoom = Math.min(3, Math.max(0.5, Number((activeSlipZoom + delta).toFixed(2))));
            applySlipTransform();
        }

        function toggleSlipQuickZoom() {
            activeSlipZoom = activeSlipZoom > 1 ? 1 : 1.75;
            applySlipTransform();
        }

        function rotateSlipImage() {
            activeSlipRotation = (activeSlipRotation + 90) % 360;
            applySlipTransform();
        }

        function resetSlipTransform() {
            activeSlipZoom = 1;
            activeSlipRotation = 0;
            applySlipTransform();
        }

        function handleSlipModalImgError() {
            const img = document.getElementById('slipModalImg');
            const noBox = document.getElementById('slipModalNoImgBox');
            const noTxt = document.getElementById('slipModalNoImgText');
            if (img) img.classList.add('hidden');
            if (noTxt) {
                const o = (shopData.orders || []).find(item => item.id === activeSlipOrderId);
                noTxt.innerText = (o && o.paymentSlip)
                    ? 'ပြေစာပုံဖိုင်ကို Server တွင် ဖတ်၍မရပါ။ ပုံအသစ် ပြန်လည်တွဲတင်နိုင်ပါသည်။'
                    : 'ဤအော်ဒါတွင် Customer မှ ငွေလွှဲပြေစာ Screenshot ပုံ တင်ထားခြင်း မရှိသေးပါ။';
            }
            if (noBox) noBox.classList.remove('hidden');
        }

        function handleSlipModalImgLoad() {
            const img = document.getElementById('slipModalImg');
            const noBox = document.getElementById('slipModalNoImgBox');
            if (img) img.classList.remove('hidden');
            if (noBox) noBox.classList.add('hidden');
        }

        function copySlipModalTxRef() {
            const o = (shopData.orders || []).find(item => item.id === activeSlipOrderId);
            if (!o || !o.transactionRef) return;
            navigator.clipboard.writeText(o.transactionRef).then(() => {
                const btn = document.getElementById('slipModalCopyRefBtn');
                if (btn) {
                    const prev = btn.innerHTML;
                    btn.innerHTML = '<span>✓ Copied</span>';
                    setTimeout(() => { btn.innerHTML = prev; lucide.createIcons(); }, 1500);
                }
            }).catch(() => {});
        }

        function viewPaymentSlip(orderId) {
            const o = (shopData.orders || []).find(item => item.id === orderId);
            if (!o) {
                alert('အော်ဒါ အချက်အလက် မတွေ့ရှိပါ');
                return;
            }
            activeSlipOrderId = o.id;
            resetSlipTransform();

            document.getElementById('slipModalOrderInfo').innerText = `Order #${o.id} • ${o.customerName} (${o.phone})`;
            const ordBadge = document.getElementById('slipModalOrderStatusBadge');
            if (ordBadge) {
                ordBadge.innerText = o.status;
                ordBadge.className = `px-2.5 py-0.5 rounded-full text-[10px] font-bold ${getStatusBadgeClass(o.status)}`;
            }

            const img = document.getElementById('slipModalImg');
            const noBox = document.getElementById('slipModalNoImgBox');
            const openLink = document.getElementById('slipModalOpenFullLink');
            const dlLink = document.getElementById('slipModalDownloadLink');

            if (o.paymentSlip) {
                img.classList.remove('hidden');
                noBox.classList.add('hidden');
                img.src = o.paymentSlip;
                if (openLink) {
                    openLink.href = o.paymentSlip;
                    openLink.classList.remove('hidden');
                }
                if (dlLink) {
                    dlLink.href = o.paymentSlip;
                    dlLink.setAttribute('download', `slip_${o.id}.${(o.paymentSlip.split('.').pop() || 'jpg').split('?')[0]}`);
                    dlLink.classList.remove('hidden');
                }
            } else {
                img.removeAttribute('src');
                handleSlipModalImgError();
                if (openLink) openLink.classList.add('hidden');
                if (dlLink) dlLink.classList.add('hidden');
            }

            const pmBadge = document.getElementById('slipModalPaymentMethodBadge');
            if (pmBadge) pmBadge.innerText = o.paymentMethod || 'Transfer';
            const expTotal = document.getElementById('slipModalExpectedTotal');
            if (expTotal) expTotal.innerText = `${Number(o.total || 0).toLocaleString()} Ks`;

            const breakdownEl = document.getElementById('slipModalAmountBreakdown');
            if (breakdownEl) {
                if (Number(o.discount || 0) > 0) {
                    breakdownEl.innerText = `မူရင်းသင့်ငွေ: ${Number(o.subtotal || 0).toLocaleString()} Ks • လျှော့ဈေး${o.couponCode ? ' (' + o.couponCode + ')' : ''}: -${Number(o.discount).toLocaleString()} Ks`;
                    breakdownEl.classList.remove('hidden');
                } else {
                    breakdownEl.classList.add('hidden');
                }
            }

            const txRefEl = document.getElementById('slipModalTxRef');
            const copyRefBtn = document.getElementById('slipModalCopyRefBtn');
            if (txRefEl) txRefEl.innerText = o.transactionRef || 'မထည့်သွင်းထားပါ (N/A)';
            if (copyRefBtn) copyRefBtn.classList.toggle('hidden', !o.transactionRef);

            const custNameEl = document.getElementById('slipModalCustomerName');
            if (custNameEl) custNameEl.innerText = o.customerName || '-';
            const custPhoneEl = document.getElementById('slipModalCustomerPhone');
            if (custPhoneEl) {
                custPhoneEl.innerText = o.phone || '-';
                custPhoneEl.href = o.phone ? `tel:${o.phone}` : '#';
            }
            const custAddrEl = document.getElementById('slipModalCustomerAddress');
            if (custAddrEl) custAddrEl.innerText = `${o.address || ''}${o.city ? ', ' + o.city : ''}`;
            const createdEl = document.getElementById('slipModalCreatedAt');
            if (createdEl) createdEl.innerText = o.createdAt ? new Date(o.createdAt).toLocaleString() : '-';

            const itemsSummaryEl = document.getElementById('slipModalItemsSummary');
            if (itemsSummaryEl) {
                itemsSummaryEl.innerText = (o.items || []).map(i => `${i.nameMm || i.nameEn || 'Handbag'} (${i.selectedColor || 'Default'}) x ${Number(i.quantity) || 1}`).join(' • ') || '-';
            }

            // Slip Verification Status Box
            const slipSt = getOrderSlipStatus(o);
            const statusBox = document.getElementById('slipModalVerifyStatusBox');
            if (statusBox) {
                if (slipSt === 'verified') {
                    statusBox.className = 'p-3 rounded-2xl border border-emerald-300 bg-emerald-50 text-emerald-900 space-y-1';
                    statusBox.innerHTML = `
                        <p class="font-extrabold flex items-center gap-1.5"><i data-lucide="shield-check" class="w-4 h-4 text-emerald-600"></i> ✅ ငွေလွှဲပြေစာ စစ်ဆေးအတည်ပြုပြီး (Verified)</p>
                        ${o.slipVerifiedBy ? `<p class="text-[11px] text-emerald-800">စစ်ဆေးသူ: <strong>${escapeHtml(o.slipVerifiedBy)}</strong>${o.slipVerifiedAt ? ' • ' + new Date(o.slipVerifiedAt).toLocaleString() : ''}</p>` : ''}
                    `;
                } else if (slipSt === 'rejected') {
                    statusBox.className = 'p-3 rounded-2xl border border-red-300 bg-red-50 text-red-900 space-y-1';
                    statusBox.innerHTML = `
                        <p class="font-extrabold flex items-center gap-1.5"><i data-lucide="alert-triangle" class="w-4 h-4 text-red-600"></i> ❌ ငွေလွှဲပြေစာ ပယ်ချထားသည် (Rejected)</p>
                        ${o.slipVerifiedBy ? `<p class="text-[11px] text-red-800">စစ်ဆေးသူ: <strong>${escapeHtml(o.slipVerifiedBy)}</strong>${o.slipVerifiedAt ? ' • ' + new Date(o.slipVerifiedAt).toLocaleString() : ''}</p>` : ''}
                    `;
                } else {
                    statusBox.className = 'p-3 rounded-2xl border border-amber-300 bg-amber-50 text-amber-950 space-y-1';
                    statusBox.innerHTML = `
                        <p class="font-extrabold flex items-center gap-1.5"><i data-lucide="clock" class="w-4 h-4 text-amber-600"></i> ⏳ ငွေလွှဲပြေစာ စစ်ဆေးရန် ကျန်ရှိနေပါသည် (Unverified)</p>
                        <p class="text-[11px] text-amber-800">ပြေစာပုံပါ ငွေပမာဏ၊ အကောင့်အမည်နှင့် Transaction Ref တို့ကို စစ်ဆေးပြီး အတည်ပြုပေးပါ။</p>
                    `;
                }
            }

            const noteInp = document.getElementById('slipModalNoteInput');
            if (noteInp) noteInp.value = o.slipNote || '';

            const btnApproveConfirm = document.getElementById('btnSlipApproveAndConfirm');
            const btnApproveOnly = document.getElementById('btnSlipApproveOnly');
            const btnResetPending = document.getElementById('btnSlipResetPending');
            if (btnApproveConfirm && btnApproveOnly) {
                if (o.status === 'Pending') {
                    btnApproveConfirm.classList.remove('hidden');
                    btnApproveOnly.querySelector('span').innerText = 'ပြေစာသာ အတည်ပြုမည်';
                } else {
                    btnApproveConfirm.classList.add('hidden');
                    btnApproveOnly.querySelector('span').innerText = '✓ ပြေစာ မှန်ကန်ကြောင်း အတည်ပြုမည်';
                }
            }
            if (btnResetPending) {
                btnResetPending.classList.toggle('hidden', slipSt !== 'verified' && slipSt !== 'rejected');
            }

            document.getElementById('slipViewModal').classList.remove('hidden');
            lucide.createIcons();
        }

        function closeSlipModal() {
            document.getElementById('slipViewModal').classList.add('hidden');
            activeSlipOrderId = null;
        }

        async function submitSlipVerification(orderId, slipStatus, slipNote, confirmOrder = false) {
            const payload = {
                action: 'VERIFY_ORDER_SLIP',
                orderId: orderId,
                slipStatus: slipStatus,
                slipNote: slipNote || ''
            };
            if (confirmOrder) {
                payload.orderStatus = 'Confirmed';
            }
            const res = await fetch('api/shop.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await safeParseJsonResponse(res);
            if (!res.ok || !data.ok) {
                throw new Error(data.error || 'ပြေစာ စစ်ဆေးမှု သိမ်းဆည်းခြင်း မအောင်မြင်ပါ');
            }
            if (data.db) {
                shopData = data.db;
                renderAll();
            } else {
                await loadData();
            }
        }

        async function handleVerifySlipFromModal(slipStatus, confirmOrder = false) {
            if (!activeSlipOrderId) return;
            const noteInp = document.getElementById('slipModalNoteInput');
            const note = noteInp ? noteInp.value.trim() : '';
            if (slipStatus === 'rejected' && !note) {
                const reason = prompt('ပြေစာ ပယ်ချရသည့် အကြောင်းရင်း (မှတ်ချက်) ရေးထည့်နိုင်ပါသည်:', 'ပြေစာ မထင်ရှားပါ / ငွေပမာဏ မကိုက်ညီပါ');
                if (reason === null) return;
                if (noteInp) noteInp.value = reason.trim();
            }
            const finalNote = noteInp ? noteInp.value.trim() : note;
            try {
                await submitSlipVerification(activeSlipOrderId, slipStatus, finalNote, confirmOrder);
                if (slipStatus === 'pending') {
                    viewPaymentSlip(activeSlipOrderId);
                } else {
                    closeSlipModal();
                }
            } catch (err) {
                alert(err.message || err);
            }
        }

        async function quickVerifyOrderSlip(orderId, confirmOrder = false) {
            const o = (shopData.orders || []).find(item => item.id === orderId);
            if (!o) return;
            try {
                await submitSlipVerification(orderId, 'verified', o.slipNote || '', confirmOrder);
            } catch (err) {
                alert(err.message || err);
            }
        }

        function triggerAdminAttachSlip(orderId) {
            if (!orderId) return;
            adminAttachSlipTargetOrderId = orderId;
            const inp = document.getElementById('adminOrderSlipUploadInput');
            if (inp) {
                inp.value = '';
                inp.click();
            }
        }

        async function handleAdminAttachSlipFile(event) {
            const file = event.target.files && event.target.files[0];
            const targetOrderId = adminAttachSlipTargetOrderId;
            if (!file || !targetOrderId) return;
            if (file.size > 5 * 1024 * 1024) {
                alert('ပြေစာပုံ အရွယ်အစားသည် 5MB ထက် မကျော်ရပါ');
                event.target.value = '';
                return;
            }
            try {
                const fd = new FormData();
                fd.append('action', 'ATTACH_ORDER_SLIP');
                fd.append('orderId', targetOrderId);
                fd.append('slip', file);
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    body: fd
                });
                const data = await safeParseJsonResponse(res);
                if (!res.ok || !data.ok) {
                    alert(data.error || 'ပြေစာပုံ တင်ခြင်း မအောင်မြင်ပါ');
                    return;
                }
                if (data.db) {
                    shopData = data.db;
                    renderAll();
                } else {
                    await loadData();
                }
                viewPaymentSlip(targetOrderId);
            } catch (err) {
                alert('ပြေစာပုံ တင်ခြင်း မအောင်မြင်ပါ: ' + (err.message || err));
            } finally {
                event.target.value = '';
            }
        }

        function openInvoiceModal(orderId) {
            const o = (shopData.orders || []).find(item => item.id === orderId);
            if (!o) return;

            const settings = shopData.settings || {};
            const invLogoEl = document.getElementById('invShopLogo');
            if (invLogoEl) {
                invLogoEl.src = (settings.shop_logo && settings.shop_logo.trim()) ? settings.shop_logo.trim() : 'assets/images/pontpont_logo.jpg';
            }
            const parsedPhones = safeParseJsonArray(settings.contact_phones, []).map(p => p.number).filter(Boolean);
            const phones = (parsedPhones.length > 0 ? parsedPhones : [settings.phone_1 || '09-963000502', settings.phone_2 || '09-750072752'].filter(Boolean)).join(', ');
            document.getElementById('invShopPhones').innerText = phones;

            document.getElementById('invOrderId').innerText = `#${o.id}`;
            document.getElementById('invDate').innerText = `Date: ${new Date(o.createdAt).toLocaleString()}`;
            document.getElementById('invStatusBadge').innerText = o.status;
            document.getElementById('invStatusBadge').className = `px-2 py-0.5 rounded text-[11px] font-bold ${
                o.status === 'Confirmed' || o.status === 'Delivered' || o.status === 'Completed' ? 'bg-emerald-100 text-emerald-800' :
                (o.status === 'Cancelled' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800')
            }`;

            document.getElementById('invCustomerName').innerText = o.customerName || 'Customer';
            document.getElementById('invCustomerPhone').innerText = `ဖုန်း: ${o.phone || '-'}`;
            document.getElementById('invCustomerAddress').innerText = `လိပ်စာ: ${o.address || ''}, ${o.city || ''}`;

            document.getElementById('invPaymentMethod').innerText = `နည်းလမ်း: ${o.paymentMethod || 'COD'}`;
            document.getElementById('invTxRef').innerText = o.transactionRef ? `Ref No: ${o.transactionRef}` : '';
            document.getElementById('invNote').innerText = o.note ? `မှတ်ချက်: ${o.note}` : '';

            const table = document.getElementById('invItemsTable');
            table.innerHTML = '';
            (o.items || []).forEach((item, index) => {
                const tr = document.createElement('tr');
                const qty = Number(item.quantity) || 1;
                const price = Number(item.price) || 0;
                const total = qty * price;
                const matchedProd = (shopData.products || []).find(p => p.id === item.productId);
                const matchedClr = (matchedProd && Array.isArray(matchedProd.colors)) ? matchedProd.colors.find(c => c.name === item.selectedColor) : null;
                const pCode = item.productCode || (matchedClr && matchedClr.code) || (matchedProd ? matchedProd.productCode : '') || '-';
                tr.innerHTML = `
                    <td class="py-2 text-stone-400">${index + 1}</td>
                    <td class="py-2 font-mono font-bold text-stone-700 whitespace-nowrap">${escapeHtml(pCode)}</td>
                    <td class="py-2 font-bold text-stone-800">${escapeHtml(item.nameMm || item.nameEn || 'Handbag')}</td>
                    <td class="py-2 text-stone-500">${escapeHtml(item.selectedColor || '-')}</td>
                    <td class="py-2 text-center font-bold">${qty}</td>
                    <td class="py-2 text-right">${price.toLocaleString()}</td>
                    <td class="py-2 text-right font-bold text-stone-900">${total.toLocaleString()}</td>
                `;
                table.appendChild(tr);
            });

            const subtotal = Number(o.subtotal || 0);
            const discount = Number(o.discount || 0);
            const fee = Number(o.deliveryFee || 0);
            const netTotal = Number(o.total || 0);

            document.getElementById('invSubtotal').innerText = subtotal.toLocaleString() + ' Ks';
            document.getElementById('invDiscount').innerText = '-' + discount.toLocaleString() + ' Ks';
            document.getElementById('invDiscountRow').style.display = discount > 0 ? 'flex' : 'none';
            document.getElementById('invDeliveryFee').innerText = fee === 0 ? 'Free (အခမဲ့)' : fee.toLocaleString() + ' Ks';
            const invDelRow = document.getElementById('invDeliveryFeeRow');
            if (invDelRow) invDelRow.style.display = fee > 0 ? 'flex' : 'none';
            document.getElementById('invTotal').innerText = netTotal.toLocaleString() + ' Ks';

            document.getElementById('invoiceModal').classList.remove('hidden');
            lucide.createIcons();
        }

        function closeInvoiceModal() {
            document.getElementById('invoiceModal').classList.add('hidden');
        }

        // ===================================================================
        // COUPONS MANAGEMENT
        // ===================================================================
        function renderCoupons() {
            const tbody = document.getElementById('couponsTableBody');
            if (!tbody) return;
            tbody.innerHTML = '';
            const coupons = shopData.coupons || [];

            if (coupons.length === 0) {
                tbody.innerHTML = `<tr><td colspan="7" class="p-6 text-center text-stone-400">ကူပွန်များ မရှိသေးပါ။</td></tr>`;
                return;
            }

            coupons.forEach(c => {
                const tr = document.createElement('tr');
                const valDisplay = c.discountType === 'percent' ? `${c.discountValue}%` : `${Number(c.discountValue).toLocaleString()} Ks`;
                const limitDisplay = c.usageLimit > 0 ? `${c.usedCount} / ${c.usageLimit}` : `${c.usedCount} / Unlimited`;
                const statusBadge = (c.isActive == 1) ? `<span class="bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded font-bold">Active</span>` : `<span class="bg-stone-100 text-stone-600 px-2 py-0.5 rounded">Disabled</span>`;

                tr.innerHTML = `
                    <td class="p-3.5 font-mono font-bold text-amber-700">${escapeHtml(c.code)}</td>
                    <td class="p-3.5 capitalize">${escapeHtml(c.discountType)}</td>
                    <td class="p-3.5 font-bold text-stone-900">${valDisplay}</td>
                    <td class="p-3.5">${Number(c.minOrderAmount || 0).toLocaleString()} Ks</td>
                    <td class="p-3.5">${limitDisplay}</td>
                    <td class="p-3.5">${statusBadge}</td>
                    <td class="p-3.5 text-right">
                        <button onclick="deleteCoupon('${escapeHtml(c.id)}')" class="px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-lg font-bold transition">ဖျက်မည်</button>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        }

        function openCouponModal() {
            document.getElementById('cpnCode').value = '';
            document.getElementById('cpnType').value = 'percent';
            document.getElementById('cpnValue').value = '';
            document.getElementById('cpnMinOrder').value = '0';
            document.getElementById('cpnLimit').value = '0';
            document.getElementById('couponModal').classList.remove('hidden');
        }

        function closeCouponModal() {
            document.getElementById('couponModal').classList.add('hidden');
        }

        async function handleSaveCoupon(e) {
            e.preventDefault();
            const coupon = {
                code: document.getElementById('cpnCode').value.trim().toUpperCase(),
                discountType: document.getElementById('cpnType').value,
                discountValue: parseInt(document.getElementById('cpnValue').value),
                minOrderAmount: parseInt(document.getElementById('cpnMinOrder').value) || 0,
                usageLimit: parseInt(document.getElementById('cpnLimit').value) || 0,
                isActive: 1
            };
            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'ADD_COUPON', coupon })
                });
                const data = await res.json();
                if (data.ok) {
                    closeCouponModal();
                    loadData();
                } else {
                    alert('Error: ' + (data.error || 'Failed to save coupon'));
                }
            } catch (err) {
                alert('ကူပွန်သိမ်းဆည်းမှု မအောင်မြင်ပါ: ' + err);
            }
        }

        async function deleteCoupon(couponId) {
            if (!confirm('ဤကူပွန်အား ဖျက်ပစ်ရန် သေချာပါသလား?')) return;
            try {
                await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'DELETE_COUPON', couponId })
                });
                loadData();
            } catch (err) {
                alert('ကူပွန်ဖျက်ပစ်မှု မအောင်မြင်ပါ: ' + err);
            }
        }

        // ===================================================================
        // PAYMENT METHODS MANAGEMENT (ငွေပေးချေမှု နည်းလမ်းများ စီမံခြင်း)
        // ===================================================================
        let selectedQrBase64 = null;

        function renderPaymentMethods() {
            const grid = document.getElementById('paymentMethodsGrid');
            if (!grid) return;
            grid.innerHTML = '';
            const methods = shopData.paymentMethods || [];

            // Update stats & badge
            const total = methods.length;
            const active = methods.filter(m => m.isActive).length;
            const transfer = methods.filter(m => m.type === 'transfer' || m.type === 'banking').length;
            const cod = methods.filter(m => m.type === 'cod').length;

            const badge = document.getElementById('badgePaymentsCount');
            if (badge) badge.innerText = total;

            const stTotal = document.getElementById('statPmTotal');
            if (stTotal) stTotal.innerText = total;
            const stActive = document.getElementById('statPmActive');
            if (stActive) stActive.innerText = active;
            const stTrans = document.getElementById('statPmTransfer');
            if (stTrans) stTrans.innerText = transfer;
            const stCod = document.getElementById('statPmCod');
            if (stCod) stCod.innerText = cod;

            if (methods.length === 0) {
                grid.innerHTML = `
                    <div class="col-span-full bg-white p-8 rounded-3xl border border-stone-200 text-center space-y-3">
                        <i data-lucide="credit-card" class="w-10 h-10 text-stone-300 mx-auto"></i>
                        <p class="text-sm font-bold text-stone-600">ငွေပေးချေမှု နည်းလမ်းများ မရှိသေးပါ။</p>
                        <button onclick="openPaymentModal()" class="px-4 py-2 bg-amber-600 text-white rounded-xl font-bold text-xs hover:bg-amber-700 transition">
                            + ပထမဆုံး နည်းလမ်း အသစ်ထည့်မည်
                        </button>
                    </div>
                `;
                lucide.createIcons();
                return;
            }

            methods.forEach(pm => {
                const card = document.createElement('div');
                const isActive = !!pm.isActive;
                const requiresSlip = !!pm.requiresSlip;

                // Type label & icon
                let typeBadge = '<span class="bg-blue-50 text-blue-700 border border-blue-200 px-2 py-0.5 rounded-full text-[10px] font-bold">ငွေလွှဲ / Wallet</span>';
                let typeIcon = 'smartphone';
                if (pm.type === 'banking') {
                    typeBadge = '<span class="bg-indigo-50 text-indigo-700 border border-indigo-200 px-2 py-0.5 rounded-full text-[10px] font-bold">ဘဏ်ငွေလွှဲ</span>';
                    typeIcon = 'building-2';
                } else if (pm.type === 'cod') {
                    typeBadge = '<span class="bg-amber-50 text-amber-700 border border-amber-200 px-2 py-0.5 rounded-full text-[10px] font-bold">COD အိမ်ရောက်ချေ</span>';
                    typeIcon = 'truck';
                } else if (pm.type === 'other') {
                    typeBadge = '<span class="bg-stone-100 text-stone-700 border border-stone-200 px-2 py-0.5 rounded-full text-[10px] font-bold">အခြား</span>';
                    typeIcon = 'credit-card';
                }

                const slipBadge = requiresSlip
                    ? '<span class="bg-rose-50 text-rose-700 border border-rose-200 px-2 py-0.5 rounded-full text-[10px] font-bold">Slip လိုအပ်</span>'
                    : '<span class="bg-stone-100 text-stone-600 px-2 py-0.5 rounded-full text-[10px]">Slip မလိုပါ</span>';

                const statusBadge = isActive
                    ? `<span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 rounded-full text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> အသုံးပြုနေသည် (Active)
                       </span>`
                    : `<span class="inline-flex items-center gap-1 bg-stone-100 text-stone-500 border border-stone-200 px-2.5 py-1 rounded-full text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-stone-400"></span> ပိတ်ထားသည် (Inactive)
                       </span>`;

                card.className = `bg-white rounded-3xl border ${isActive ? 'border-stone-200' : 'border-stone-200/60 opacity-80'} p-5 shadow-sm space-y-3.5 relative overflow-hidden transition hover:shadow-md`;

                card.innerHTML = `
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-2xl ${isActive ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-stone-100 text-stone-400 border border-stone-200'} flex items-center justify-center font-bold shrink-0">
                                <i data-lucide="${typeIcon}" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h5 class="font-extrabold text-stone-900 text-sm">${escapeHtml(pm.nameMm || pm.name)}</h5>
                                    <span class="font-mono text-[10px] bg-stone-100 text-stone-600 px-1.5 py-0.5 rounded">${escapeHtml(pm.code)}</span>
                                </div>
                                <p class="text-[11px] text-stone-500">${escapeHtml(pm.name)}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <span class="text-[10px] text-stone-400 font-mono">#${pm.sortOrder || 0}</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        ${typeBadge}
                        ${slipBadge}
                    </div>

                    <!-- Details Box -->
                    <div class="bg-stone-50 rounded-2xl p-3 border border-stone-100 space-y-1.5 text-xs">
                        ${pm.accountNumber ? `
                            <div class="flex items-center justify-between">
                                <span class="text-stone-500 text-[11px]">အကောင့် / ဖုန်း:</span>
                                <span class="font-mono font-bold text-amber-800 bg-amber-50/80 px-2 py-0.5 rounded border border-amber-200/50">${escapeHtml(pm.accountNumber)}</span>
                            </div>
                        ` : ''}
                        ${pm.accountName ? `
                            <div class="flex items-center justify-between">
                                <span class="text-stone-500 text-[11px]">အကောင့်ပိုင်ရှင်:</span>
                                <span class="font-bold text-stone-800">${escapeHtml(pm.accountName)}</span>
                            </div>
                        ` : ''}
                        ${pm.instructions ? `
                            <div class="pt-1 text-[11px] text-stone-600 border-t border-stone-200/60 leading-relaxed">
                                <i data-lucide="info" class="w-3.5 h-3.5 inline text-amber-600 mr-1"></i>${escapeHtml(pm.instructions)}
                            </div>
                        ` : ''}
                        ${pm.qrCodeUrl ? `
                            <div class="pt-2 flex items-center gap-2 border-t border-stone-200/60">
                                <a href="${escapeHtml(pm.qrCodeUrl)}" target="_blank" class="flex items-center gap-1.5 text-[11px] text-blue-600 hover:text-blue-800 font-bold">
                                    <i data-lucide="qr-code" class="w-3.5 h-3.5"></i> QR Code ပုံကြည့်ရန်
                                </a>
                            </div>
                        ` : ''}
                    </div>

                    <!-- Status & Actions -->
                    <div class="pt-1 flex items-center justify-between border-t border-stone-100">
                        <div>
                            ${statusBadge}
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button onclick="togglePaymentMethod('${escapeHtml(pm.id)}')" title="${isActive ? 'ပိတ်မည်' : 'ဖွင့်မည်'}" class="p-1.5 rounded-lg border text-stone-500 hover:bg-stone-100 hover:text-stone-800 transition">
                                <i data-lucide="${isActive ? 'power-off' : 'power'}" class="w-4 h-4 ${isActive ? 'text-stone-400 hover:text-rose-600' : 'text-emerald-600'}"></i>
                            </button>
                            <button onclick="openPaymentModal('${escapeHtml(pm.id)}')" title="ပြင်ဆင်မည်" class="p-1.5 rounded-lg border border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100 transition">
                                <i data-lucide="edit-2" class="w-4 h-4"></i>
                            </button>
                            <button onclick="deletePaymentMethod('${escapeHtml(pm.id)}')" title="ဖျက်မည်" class="p-1.5 rounded-lg border border-red-200 bg-red-50 text-red-700 hover:bg-red-100 transition">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                `;
                grid.appendChild(card);
            });

            lucide.createIcons();
        }

        function handlePaymentTypeChange() {
            const type = document.getElementById('pmType').value;
            const reqSlip = document.getElementById('pmRequiresSlip');
            const accFields = document.getElementById('pmAccountFields');
            const qrSec = document.getElementById('pmQrSection');
            if (type === 'cod') {
                reqSlip.checked = false;
                if (accFields) accFields.classList.add('opacity-50');
                if (qrSec) qrSec.classList.add('hidden');
            } else {
                if (accFields) accFields.classList.remove('opacity-50');
                if (qrSec) qrSec.classList.remove('hidden');
            }
        }

        function handleQrFileSelect(e) {
            const file = e.target.files && e.target.files[0];
            if (!file) return;
            if (file.size > 5 * 1024 * 1024) {
                alert('QR Code ပုံအရွယ်အစား 5MB ထက် မကျော်ရပါ');
                e.target.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = function(evt) {
                selectedQrBase64 = evt.target.result;
                document.getElementById('pmQrPreviewImg').src = selectedQrBase64;
                document.getElementById('pmQrPreviewImg').classList.remove('hidden');
                document.getElementById('pmQrPreviewPlaceholder').classList.add('hidden');
                document.getElementById('btnRemoveQr').classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        }

        function removePmQr() {
            selectedQrBase64 = null;
            document.getElementById('pmQrCodeUrl').value = '';
            document.getElementById('pmQrFileInput').value = '';
            document.getElementById('pmQrPreviewImg').src = '';
            document.getElementById('pmQrPreviewImg').classList.add('hidden');
            document.getElementById('pmQrPreviewPlaceholder').classList.remove('hidden');
            document.getElementById('btnRemoveQr').classList.add('hidden');
        }

        function openPaymentModal(pmId = null) {
            selectedQrBase64 = null;
            document.getElementById('pmQrFileInput').value = '';

            if (pmId) {
                const pm = (shopData.paymentMethods || []).find(m => m.id === pmId);
                if (!pm) return;
                document.getElementById('paymentModalTitle').innerText = 'ငွေချေနည်းလမ်း ပြင်ဆင်ခြင်း';
                document.getElementById('pmId').value = pm.id;
                document.getElementById('pmCode').value = pm.code || '';
                document.getElementById('pmType').value = pm.type || 'transfer';
                document.getElementById('pmName').value = pm.name || '';
                document.getElementById('pmNameMm').value = pm.nameMm || '';
                document.getElementById('pmAccountName').value = pm.accountName || '';
                document.getElementById('pmAccountNumber').value = pm.accountNumber || '';
                document.getElementById('pmInstructions').value = pm.instructions || '';
                document.getElementById('pmQrCodeUrl').value = pm.qrCodeUrl || '';
                document.getElementById('pmRequiresSlip').checked = !!pm.requiresSlip;
                document.getElementById('pmIsActive').checked = !!pm.isActive;
                document.getElementById('pmSortOrder').value = pm.sortOrder || 1;

                if (pm.qrCodeUrl) {
                    document.getElementById('pmQrPreviewImg').src = pm.qrCodeUrl;
                    document.getElementById('pmQrPreviewImg').classList.remove('hidden');
                    document.getElementById('pmQrPreviewPlaceholder').classList.add('hidden');
                    document.getElementById('btnRemoveQr').classList.remove('hidden');
                } else {
                    document.getElementById('pmQrPreviewImg').src = '';
                    document.getElementById('pmQrPreviewImg').classList.add('hidden');
                    document.getElementById('pmQrPreviewPlaceholder').classList.remove('hidden');
                    document.getElementById('btnRemoveQr').classList.add('hidden');
                }
            } else {
                document.getElementById('paymentModalTitle').innerText = 'ငွေချေနည်းလမ်း အသစ်ထည့်သွင်းခြင်း';
                document.getElementById('pmId').value = '';
                document.getElementById('pmCode').value = '';
                document.getElementById('pmType').value = 'transfer';
                document.getElementById('pmName').value = '';
                document.getElementById('pmNameMm').value = '';
                document.getElementById('pmAccountName').value = '';
                document.getElementById('pmAccountNumber').value = '';
                document.getElementById('pmInstructions').value = 'ငွေလွှဲပြီးပါက ပြေစာ Screenshot တင်ပေးပါရန်';
                document.getElementById('pmQrCodeUrl').value = '';
                document.getElementById('pmRequiresSlip').checked = true;
                document.getElementById('pmIsActive').checked = true;
                const nextSort = ((shopData.paymentMethods || []).length) + 1;
                document.getElementById('pmSortOrder').value = nextSort;

                document.getElementById('pmQrPreviewImg').src = '';
                document.getElementById('pmQrPreviewImg').classList.add('hidden');
                document.getElementById('pmQrPreviewPlaceholder').classList.remove('hidden');
                document.getElementById('btnRemoveQr').classList.add('hidden');
            }

            handlePaymentTypeChange();
            document.getElementById('paymentModal').classList.remove('hidden');
            lucide.createIcons();
        }

        function closePaymentModal() {
            document.getElementById('paymentModal').classList.add('hidden');
        }

        async function handleSavePaymentMethod(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSavePm');
            btn.disabled = true;
            btn.innerHTML = `<span>သိမ်းဆည်းနေပါသည်...</span>`;

            try {
                let qrUrl = document.getElementById('pmQrCodeUrl').value || null;

                // If user selected a new QR image file, upload it first
                if (selectedQrBase64) {
                    const upRes = await fetch('api/shop.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'UPLOAD_IMAGE', image_data: selectedQrBase64 })
                    });
                    const upData = await upRes.json();
                    if (upData.ok && upData.url) {
                        qrUrl = upData.url;
                    }
                }

                const paymentMethod = {
                    id: document.getElementById('pmId').value.trim() || null,
                    code: document.getElementById('pmCode').value.trim(),
                    type: document.getElementById('pmType').value,
                    name: document.getElementById('pmName').value.trim(),
                    nameMm: document.getElementById('pmNameMm').value.trim(),
                    accountName: document.getElementById('pmAccountName').value.trim(),
                    accountNumber: document.getElementById('pmAccountNumber').value.trim(),
                    instructions: document.getElementById('pmInstructions').value.trim(),
                    qrCodeUrl: qrUrl,
                    requiresSlip: document.getElementById('pmRequiresSlip').checked ? 1 : 0,
                    isActive: document.getElementById('pmIsActive').checked ? 1 : 0,
                    sortOrder: parseInt(document.getElementById('pmSortOrder').value) || 0
                };

                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'SAVE_PAYMENT_METHOD', paymentMethod })
                });
                const data = await res.json();
                if (data.ok) {
                    closePaymentModal();
                    loadData();
                } else {
                    alert('Error: ' + (data.error || 'Failed to save payment method'));
                }
            } catch (err) {
                alert('ငွေချေနည်းလမ်း သိမ်းဆည်းမှု မအောင်မြင်ပါ: ' + err);
            } finally {
                btn.disabled = false;
                btn.innerHTML = `<i data-lucide="save" class="w-4 h-4"></i> သိမ်းဆည်းမည်`;
                lucide.createIcons();
            }
        }

        async function togglePaymentMethod(pmId) {
            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'TOGGLE_PAYMENT_METHOD', paymentMethodId: pmId })
                });
                const data = await res.json();
                if (data.ok) {
                    loadData();
                }
            } catch (err) {
                alert('အခြေအနေ ပြောင်းလဲမှု မအောင်မြင်ပါ: ' + err);
            }
        }

        async function deletePaymentMethod(pmId) {
            if (!confirm('ဤငွေပေးချေမှု နည်းလမ်းအား ဖျက်ပစ်ရန် သေချာပါသလား?')) return;
            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'DELETE_PAYMENT_METHOD', paymentMethodId: pmId })
                });
                const data = await res.json();
                if (data.ok) {
                    loadData();
                } else {
                    alert('Error: ' + (data.error || 'Failed to delete payment method'));
                }
            } catch (err) {
                alert('ငွေချေနည်းလမ်း ဖျက်ပစ်မှု မအောင်မြင်ပါ: ' + err);
            }
        }

        // ===================================================================
        // REPORTS MANAGEMENT (စာရင်းချုပ် - အပတ်စဉ် နှင့် လစဉ်)
        // ===================================================================
        let currentReportMode = 'weekly'; // 'weekly', 'monthly', 'custom'
        let repCustomStartDate = null;
        let repCustomEndDate = null;
        let cachedReportRows = [];
        let cachedReportSummary = {};

        function setReportMode(mode) {
            currentReportMode = mode;
            document.querySelectorAll('.report-mode-btn').forEach(btn => {
                btn.className = 'report-mode-btn px-3 py-1.5 rounded-xl text-stone-600 hover:text-stone-900';
            });
            const activeMap = {
                'weekly': 'btnReportWeekly',
                'monthly': 'btnReportMonthly',
                'custom': 'btnReportCustom'
            };
            const btn = document.getElementById(activeMap[mode]);
            if (btn) btn.className = 'report-mode-btn px-3 py-1.5 rounded-xl bg-white text-stone-900 shadow-xs font-bold';

            const filterBar = document.getElementById('customDateFilterBar');
            if (filterBar) {
                if (mode === 'custom') {
                    filterBar.classList.remove('hidden');
                    const sInp = document.getElementById('repStartDate');
                    const eInp = document.getElementById('repEndDate');
                    const now = new Date();
                    if (!sInp.value) {
                        const mStart = new Date(now.getFullYear(), now.getMonth(), 1);
                        sInp.value = mStart.toISOString().split('T')[0];
                    }
                    if (!eInp.value) {
                        eInp.value = now.toISOString().split('T')[0];
                    }
                } else {
                    filterBar.classList.add('hidden');
                }
            }
            renderReports();
        }

        function applyCustomDateFilter() {
            repCustomStartDate = document.getElementById('repStartDate').value;
            repCustomEndDate = document.getElementById('repEndDate').value;
            renderReports();
        }

        function getWeekInfo(date) {
            const d = new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()));
            const dayNum = d.getUTCDay() || 7;
            d.setUTCDate(d.getUTCDate() + 4 - dayNum);
            const yearStart = new Date(Date.UTC(d.getUTCFullYear(),0,1));
            const weekNo = Math.ceil((((d - yearStart) / 86400000) + 1)/7);

            const monday = new Date(date);
            const day = monday.getDay();
            const diff = monday.getDate() - day + (day === 0 ? -6 : 1);
            monday.setDate(diff);
            const sunday = new Date(monday);
            sunday.setDate(monday.getDate() + 6);

            const formatDate = (dt) => `${dt.getDate()}/${dt.getMonth()+1}`;
            const rangeLabel = `${formatDate(monday)} - ${formatDate(sunday)}`;
            const year = monday.getFullYear();
            const monthName = monday.toLocaleString('en-US', { month: 'short' });

            return {
                key: `${year}-W${String(weekNo).padStart(2,'0')}`,
                label: `${year} ${monthName} - အပတ်စဉ် (${weekNo})`,
                range: rangeLabel,
                year: year,
                week: weekNo,
                startDate: monday,
                endDate: sunday
            };
        }

        function getMonthInfo(date) {
            const year = date.getFullYear();
            const month = date.getMonth();
            const monthsMm = ['ဇန်နဝါရီ', 'ဖေဖော်ဝါရီ', 'မတ်', 'ဧပြီ', 'မေ', 'ဇွန်', 'ဇူလိုင်', 'ဩဂုတ်', 'စက်တင်ဘာ', 'အောက်တိုဘာ', 'နိုဝင်ဘာ', 'ဒီဇင်ဘာ'];
            const monthsEn = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            return {
                key: `${year}-${String(month+1).padStart(2,'0')}`,
                label: `${year} ${monthsMm[month]} (${monthsEn[month]})`,
                range: `၁ ရက် မှ လကုန် အထိ`,
                year: year,
                month: month + 1
            };
        }

        function renderReports() {
            const allOrders = shopData.orders || [];
            let orders = allOrders;

            if (currentReportMode === 'custom' && repCustomStartDate && repCustomEndDate) {
                const sDate = new Date(repCustomStartDate + 'T00:00:00');
                const eDate = new Date(repCustomEndDate + 'T23:59:59');
                orders = allOrders.filter(o => {
                    const od = new Date(o.createdAt);
                    return od >= sDate && od <= eDate;
                });
            }

            // Grouping logic
            const groups = {};

            orders.forEach(o => {
                const od = new Date(o.createdAt);
                if (isNaN(od.getTime())) return;

                let info;
                if (currentReportMode === 'monthly') {
                    info = getMonthInfo(od);
                } else {
                    info = getWeekInfo(od);
                }

                if (!groups[info.key]) {
                    groups[info.key] = {
                        key: info.key,
                        label: info.label,
                        range: info.range,
                        ordersCount: 0,
                        deliveredCount: 0,
                        cancelledCount: 0,
                        deliveryFeeTotal: 0,
                        discountTotal: 0,
                        revenueTotal: 0,
                        realizedRevenue: 0,
                        orders: []
                    };
                }

                const g = groups[info.key];
                g.ordersCount += 1;
                const tot = Number(o.total || 0);
                const fee = Number(o.deliveryFee || 0);
                const disc = Number(o.discount || 0);

                if (o.status === 'Cancelled') {
                    g.cancelledCount += 1;
                } else {
                    g.revenueTotal += tot;
                    g.deliveryFeeTotal += fee;
                    g.discountTotal += disc;
                    if (o.status === 'Delivered' || o.status === 'Completed') {
                        g.deliveredCount += 1;
                        g.realizedRevenue += tot;
                    }
                }
                g.orders.push(o);
            });

            // Convert to sorted array (latest first)
            const rows = Object.values(groups).sort((a, b) => b.key.localeCompare(a.key));
            cachedReportRows = rows;

            // Overall Summary for Selected Period
            let sumTotalRev = 0;
            let sumRealizedRev = 0;
            let sumOrders = 0;
            let sumDelivered = 0;
            let sumCancelled = 0;
            let sumFee = 0;
            let sumDiscount = 0;

            rows.forEach(r => {
                sumTotalRev += r.revenueTotal;
                sumRealizedRev += r.realizedRevenue;
                sumOrders += r.ordersCount;
                sumDelivered += r.deliveredCount;
                sumCancelled += r.cancelledCount;
                sumFee += r.deliveryFeeTotal;
                sumDiscount += r.discountTotal;
            });

            cachedReportSummary = {
                sumTotalRev, sumRealizedRev, sumOrders, sumDelivered, sumCancelled, sumFee, sumDiscount
            };

            // Update KPI cards
            const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.innerText = val; };
            setTxt('repStatTotalRev', sumTotalRev.toLocaleString() + ' Ks');
            setTxt('repStatRealizedRev', sumRealizedRev.toLocaleString() + ' Ks');
            setTxt('repStatOrdersCount', sumOrders);
            setTxt('repStatOrdersSub', `အောင်မြင်: ${sumDelivered} • ပယ်ဖျက်: ${sumCancelled}`);
            setTxt('repStatDeliveryAndDiscount', (sumFee + sumDiscount).toLocaleString() + ' Ks');
            setTxt('repStatDelDiscSub', `ပို့ခ: ${sumFee.toLocaleString()} Ks • လျှော့ငွေ: ${sumDiscount.toLocaleString()} Ks`);

            // Titles
            const titleMap = {
                'weekly': ['အပတ်စဉ် အသေးစိတ် စာရင်းချုပ် ဇယား', 'ရက်သတ္တပတ်အလိုက် အော်ဒါအရေအတွက်၊ ပို့ဆောင်ခနှင့် အရောင်းရငွေများ', 'အပတ်စဉ် (Week)'],
                'monthly': ['လစဉ် အသေးစိတ် စာရင်းချုပ် ဇယား', 'လအလိုက် အော်ဒါအရေအတွက်၊ ပို့ဆောင်ခနှင့် အရောင်းရငွေများ', 'လ (Month)'],
                'custom': ['ရက်စွဲအလိုက် စာရင်းချုပ် ဇယား', 'ရွေးချယ်ထားသော ရက်စွဲကာလအတွင်း စာရင်းချုပ်', 'ရက်သတ္တပတ် / လ']
            };
            const tInfo = titleMap[currentReportMode];
            setTxt('repTableTitle', tInfo[0]);
            setTxt('repTableSubtitle', tInfo[1]);
            setTxt('repColHeaderPeriod', tInfo[2]);
            setTxt('repTableCountBadge', `${rows.length} ${currentReportMode === 'monthly' ? 'Months' : 'Weeks'}`);

            // Populate Table
            const tbody = document.getElementById('repTableBody');
            const tfoot = document.getElementById('repTableFoot');
            tbody.innerHTML = '';
            tfoot.innerHTML = '';

            if (rows.length === 0) {
                tbody.innerHTML = `<tr><td colspan="8" class="p-8 text-center text-stone-400">ကာလအတွင်း စာရင်းမှတ်တမ်းများ မရှိသေးပါ။</td></tr>`;
            } else {
                rows.forEach(r => {
                    const tr = document.createElement('tr');
                    tr.className = 'hover:bg-amber-50/40 transition';
                    tr.innerHTML = `
                        <td class="p-3.5 font-bold text-stone-900">${escapeHtml(r.label)}</td>
                        <td class="p-3.5 text-stone-500 font-mono">${escapeHtml(r.range)}</td>
                        <td class="p-3.5 text-center font-bold text-stone-900">${r.ordersCount}</td>
                        <td class="p-3.5 text-center font-bold text-emerald-600">${r.deliveredCount}</td>
                        <td class="p-3.5 text-center font-bold text-red-500">${r.cancelledCount}</td>
                        <td class="p-3.5 text-right font-mono text-blue-700">${Number(r.deliveryFeeTotal).toLocaleString()} Ks</td>
                        <td class="p-3.5 text-right font-mono text-amber-600">${r.discountTotal > 0 ? '-' + Number(r.discountTotal).toLocaleString() + ' Ks' : '0 Ks'}</td>
                        <td class="p-3.5 text-right font-mono font-black text-amber-700 text-sm">${Number(r.revenueTotal).toLocaleString()} Ks</td>
                    `;
                    tbody.appendChild(tr);
                });

                tfoot.innerHTML = `
                    <tr class="bg-stone-100/90 font-black text-stone-900">
                        <td class="p-3.5">စုစုပေါင်း စာရင်းချုပ် (Total)</td>
                        <td class="p-3.5 text-stone-500">${rows.length} ${currentReportMode === 'monthly' ? 'Months' : 'Weeks'}</td>
                        <td class="p-3.5 text-center">${sumOrders}</td>
                        <td class="p-3.5 text-center text-emerald-700">${sumDelivered}</td>
                        <td class="p-3.5 text-center text-red-600">${sumCancelled}</td>
                        <td class="p-3.5 text-right font-mono text-blue-800">${sumFee.toLocaleString()} Ks</td>
                        <td class="p-3.5 text-right font-mono text-amber-800">${sumDiscount > 0 ? '-' + sumDiscount.toLocaleString() + ' Ks' : '0 Ks'}</td>
                        <td class="p-3.5 text-right font-mono text-amber-800 text-sm sm:text-base">${sumTotalRev.toLocaleString()} Ks</td>
                    </tr>
                `;
            }

            // Payment Methods breakdown
            const payMethods = { 'KPay': { rev: 0, count: 0 }, 'WavePay': { rev: 0, count: 0 }, 'COD': { rev: 0, count: 0 } };
            orders.forEach(o => {
                if (o.status === 'Cancelled') return;
                const pm = (o.paymentMethod || '').toLowerCase();
                let key = 'KPay';
                if (pm.includes('wave')) key = 'WavePay';
                else if (pm.includes('cod') || pm.includes('cash') || pm.includes('ငွေချေ')) key = 'COD';
                else if (pm.includes('kpay') || pm.includes('kbz')) key = 'KPay';

                if (!payMethods[key]) payMethods[key] = { rev: 0, count: 0 };
                payMethods[key].rev += Number(o.total || 0);
                payMethods[key].count += 1;
            });

            const payList = document.getElementById('repPaymentMethodsList');
            payList.innerHTML = '';
            Object.keys(payMethods).forEach(k => {
                const item = payMethods[k];
                const pct = sumTotalRev > 0 ? Math.round((item.rev / sumTotalRev) * 100) : 0;
                const div = document.createElement('div');
                div.className = 'space-y-1';
                div.innerHTML = `
                    <div class="flex justify-between items-center">
                        <span class="font-bold text-stone-800">${k} (${item.count} Orders)</span>
                        <span class="font-mono font-bold text-stone-900">${item.rev.toLocaleString()} Ks (${pct}%)</span>
                    </div>
                    <div class="w-full bg-stone-100 rounded-full h-2 overflow-hidden">
                        <div class="bg-amber-600 h-2 rounded-full" style="width: ${pct}%"></div>
                    </div>
                `;
                payList.appendChild(div);
            });

            // Top Selling Handbags
            const prodSales = {};
            orders.forEach(o => {
                if (o.status === 'Cancelled') return;
                let items = [];
                try {
                    items = typeof o.itemsJson === 'string' ? JSON.parse(o.itemsJson) : (o.itemsJson || o.items || []);
                } catch(e) {}

                items.forEach(it => {
                    const name = it.nameMm || it.name || 'အိတ်ဒီဇိုင်း';
                    const qty = Number(it.quantity || 1);
                    const pr = Number(it.price || 0) * qty;
                    if (!prodSales[name]) prodSales[name] = { qty: 0, rev: 0 };
                    prodSales[name].qty += qty;
                    prodSales[name].rev += pr;
                });
            });

            const topProducts = Object.entries(prodSales).sort((a, b) => b[1].qty - a[1].qty).slice(0, 5);
            const topList = document.getElementById('repTopProductsList');
            topList.innerHTML = '';
            if (topProducts.length === 0) {
                topList.innerHTML = `<p class="text-stone-400 py-3 text-center">အရောင်းမှတ်တမ်း မရှိသေးပါ။</p>`;
            } else {
                topProducts.forEach(([name, data], idx) => {
                    const row = document.createElement('div');
                    row.className = 'flex items-center justify-between p-2.5 rounded-xl bg-stone-50 border border-stone-100';
                    row.innerHTML = `
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-800 font-bold text-xs flex items-center justify-center">${idx + 1}</span>
                            <span class="font-bold text-stone-800">${escapeHtml(name)}</span>
                        </div>
                        <div class="text-right">
                            <span class="font-bold text-stone-900 font-mono">${data.qty} လုံး</span>
                            <span class="text-stone-500 text-[11px] block font-mono">${data.rev.toLocaleString()} Ks</span>
                        </div>
                    `;
                    topList.appendChild(row);
                });
            }

            lucide.createIcons();
        }

        // CSV Export Function
        function exportReportCSV() {
            if (!cachedReportRows || cachedReportRows.length === 0) {
                alert('ထုတ်ယူရန် စာရင်းမှတ်တမ်း မရှိသေးပါ။');
                return;
            }

            const modeLabel = currentReportMode === 'monthly' ? 'monthly' : 'weekly';
            const filename = `pontpont_sales_report_${modeLabel}_${new Date().toISOString().split('T')[0]}.csv`;

            let csv = '\uFEFF'; // UTF-8 BOM for Microsoft Excel
            csv += 'ကာလ (Period),ရက်စွဲ (Date Range),အော်ဒါအရေအတွက်,ပို့ဆောင်ပြီး,ပယ်ဖျက်,ပို့ခ စုစုပေါင်း (Ks),လျှော့ငွေ (Ks),ရောင်းရငွေ စုစုပေါင်း (Ks)\n';

            cachedReportRows.forEach(r => {
                csv += `"${r.label}","${r.range}",${r.ordersCount},${r.deliveredCount},${r.cancelledCount},${r.deliveryFeeTotal},${r.discountTotal},${r.revenueTotal}\n`;
            });

            // Summary row
            const s = cachedReportSummary;
            csv += `"စုစုပေါင်း စာရင်းချုပ် (Total)","-",${s.sumOrders},${s.sumDelivered},${s.sumCancelled},${s.sumFee},${s.sumDiscount},${s.sumTotalRev}\n`;

            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', filename);
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        // Print Report Modal Functions
        function openReportPrintModal() {
            const s = cachedReportSummary;
            const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.innerText = val; };

            setTxt('printReportTitleBadge', currentReportMode === 'monthly' ? 'လစဉ် စာရင်းချုပ် (Monthly Report)' : 'အပတ်စဉ် စာရင်းချုပ် (Weekly Report)');
            setTxt('printReportDateGenerated', 'ထုတ်ယူသည့်ရက်: ' + new Date().toLocaleString());
            setTxt('printRepRev', (s.sumTotalRev || 0).toLocaleString() + ' Ks');
            setTxt('printRepOrders', s.sumOrders || 0);
            setTxt('printRepDelivered', s.sumDelivered || 0);
            setTxt('printRepDeliveryFee', (s.sumFee || 0).toLocaleString() + ' Ks');
            setTxt('printThPeriod', currentReportMode === 'monthly' ? 'လ (Month)' : 'ရက်သတ္တပတ် (Week)');

            const tbody = document.getElementById('printRepTableBody');
            const tfoot = document.getElementById('printRepTableFoot');
            tbody.innerHTML = '';
            tfoot.innerHTML = '';

            cachedReportRows.forEach(r => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td class="p-2 font-bold">${escapeHtml(r.label)}</td>
                    <td class="p-2 text-stone-500 font-mono">${escapeHtml(r.range)}</td>
                    <td class="p-2 text-center font-bold">${r.ordersCount}</td>
                    <td class="p-2 text-center font-bold text-emerald-800">${r.deliveredCount}</td>
                    <td class="p-2 text-right font-mono">${Number(r.deliveryFeeTotal).toLocaleString()} Ks</td>
                    <td class="p-2 text-right font-mono text-amber-700">${r.discountTotal > 0 ? '-' + Number(r.discountTotal).toLocaleString() + ' Ks' : '0 Ks'}</td>
                    <td class="p-2 text-right font-mono font-bold">${Number(r.revenueTotal).toLocaleString()} Ks</td>
                `;
                tbody.appendChild(tr);
            });

            tfoot.innerHTML = `
                <tr class="bg-stone-100 font-black">
                    <td class="p-2">စုစုပေါင်း (Total)</td>
                    <td class="p-2">-</td>
                    <td class="p-2 text-center">${s.sumOrders}</td>
                    <td class="p-2 text-center">${s.sumDelivered}</td>
                    <td class="p-2 text-right font-mono">${(s.sumFee || 0).toLocaleString()} Ks</td>
                    <td class="p-2 text-right font-mono text-amber-800">${(s.sumDiscount || 0) > 0 ? '-' + (s.sumDiscount || 0).toLocaleString() + ' Ks' : '0 Ks'}</td>
                    <td class="p-2 text-right font-mono text-amber-900">${(s.sumTotalRev || 0).toLocaleString()} Ks</td>
                </tr>
            `;

            document.getElementById('reportPrintModal').classList.remove('hidden');
            lucide.createIcons();
        }

        function closeReportPrintModal() {
            document.getElementById('reportPrintModal').classList.add('hidden');
        }

        // ===================================================================
        // SETTINGS, BRANDING, CONTACT PHONES, SOCIAL, TIKTOK & TELEGRAM
        // ===================================================================
        let adminContactPhones = [];
        let adminSocialLinks = [];
        let adminSocialBoxVibers = [];
        let adminSocialBoxLinks = [];
        let adminTiktokVideos = [];

        function safeParseJsonArray(raw, fallback = []) {
            if (!raw) return fallback;
            try {
                const parsed = JSON.parse(raw);
                return Array.isArray(parsed) ? parsed : fallback;
            } catch (e) {
                return fallback;
            }
        }

        function renderContactPhonesEditor() {
            const box = document.getElementById('contactPhonesList');
            if (!box) return;
            if (adminContactPhones.length === 0) {
                box.innerHTML = `<p class="text-[11px] text-stone-400 italic py-1">ဖုန်းနံပါတ် မရှိသေးပါ။ "+ ဖုန်းနံပါတ် ထည့်မည်" ကို နှိပ်ပါ။</p>`;
                return;
            }
            box.innerHTML = adminContactPhones.map((item, idx) => `
                <div class="flex flex-col sm:flex-row gap-2 items-stretch sm:items-center bg-stone-50 p-2 rounded-xl border border-stone-200">
                    <input type="text" value="${escapeHtml(item.label || '')}" oninput="adminContactPhones[${idx}].label = this.value" placeholder="အမည် (ဥပမာ- ဆိုင်ခွဲ ၁)" class="sm:w-44 px-3 py-2 rounded-lg border border-stone-300 bg-white text-xs">
                    <input type="text" value="${escapeHtml(item.number || '')}" oninput="adminContactPhones[${idx}].number = this.value" placeholder="09-xxxxxxxxx" class="flex-1 px-3 py-2 rounded-lg border border-stone-300 bg-white text-xs font-mono">
                    <button type="button" onclick="removeContactPhoneRow(${idx})" class="px-3 py-2 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-lg font-bold text-xs">ဖျက်မည်</button>
                </div>
            `).join('');
        }

        function addContactPhoneRow() {
            adminContactPhones.push({ label: '', number: '' });
            renderContactPhonesEditor();
        }

        function removeContactPhoneRow(idx) {
            adminContactPhones.splice(idx, 1);
            renderContactPhonesEditor();
        }

        function renderSocialLinksEditor() {
            const box = document.getElementById('socialLinksList');
            if (!box) return;
            if (adminSocialLinks.length === 0) {
                box.innerHTML = `<p class="text-[11px] text-stone-400 italic py-1">Social Media Account မထည့်ရသေးပါ။ "+ Social Account ထည့်မည်" ကို နှိပ်ပါ။</p>`;
                return;
            }
            const platforms = ['Facebook', 'TikTok', 'Viber', 'Telegram', 'Messenger', 'Instagram', 'YouTube'];
            box.innerHTML = adminSocialLinks.map((item, idx) => `
                <div class="flex flex-col sm:flex-row gap-2 items-stretch sm:items-center bg-stone-50 p-2 rounded-xl border border-stone-200">
                    <select onchange="adminSocialLinks[${idx}].platform = this.value" class="sm:w-36 px-3 py-2 rounded-lg border border-stone-300 bg-white text-xs font-bold">
                        ${platforms.map(pl => `<option value="${pl}" ${(item.platform === pl) ? 'selected' : ''}>${pl}</option>`).join('')}
                    </select>
                    <input type="text" value="${escapeHtml(item.label || '')}" oninput="adminSocialLinks[${idx}].label = this.value" placeholder="ပြသမည့်အမည် (ဥပမာ- Pont Pont Page)" class="sm:w-48 px-3 py-2 rounded-lg border border-stone-300 bg-white text-xs">
                    <input type="text" value="${escapeHtml(item.url || '')}" oninput="adminSocialLinks[${idx}].url = this.value" placeholder="https://... သို့မဟုတ် @username / 09..." class="flex-1 px-3 py-2 rounded-lg border border-stone-300 bg-white text-xs font-mono">
                    <button type="button" onclick="removeSocialLinkRow(${idx})" class="px-3 py-2 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-lg font-bold text-xs">ဖျက်မည်</button>
                </div>
            `).join('');
        }

        function addSocialLinkRow() {
            adminSocialLinks.push({ platform: 'Facebook', label: '', url: '' });
            renderSocialLinksEditor();
        }

        function removeSocialLinkRow(idx) {
            adminSocialLinks.splice(idx, 1);
            renderSocialLinksEditor();
        }

        function renderSocialBoxVibersEditor() {
            const box = document.getElementById('socialBoxVibersList');
            if (!box) return;
            if (adminSocialBoxVibers.length === 0) {
                box.innerHTML = `<p class="text-[11px] text-stone-400 italic py-1">Viber နံပါတ် မထည့်ရသေးပါ။ "+ Viber နံပါတ် ထည့်မည်" ကို နှိပ်ပါ။</p>`;
                return;
            }
            box.innerHTML = adminSocialBoxVibers.map((item, idx) => `
                <div class="flex flex-col sm:flex-row gap-2 items-stretch sm:items-center bg-purple-50/50 p-2 rounded-xl border border-purple-200/80">
                    <input type="text" value="${escapeHtml(item.label || '')}" oninput="adminSocialBoxVibers[${idx}].label = this.value" placeholder="အမည် (ဥပမာ- Viber Order / လက်ကား)" class="sm:w-52 px-3 py-2 rounded-lg border border-stone-300 bg-white text-xs">
                    <input type="text" value="${escapeHtml(item.number || '')}" oninput="adminSocialBoxVibers[${idx}].number = this.value" placeholder="09-xxxxxxxxx သို့မဟုတ် +959..." class="flex-1 px-3 py-2 rounded-lg border border-stone-300 bg-white text-xs font-mono">
                    <button type="button" onclick="removeSocialBoxViberRow(${idx})" class="px-3 py-2 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-lg font-bold text-xs">ဖျက်မည်</button>
                </div>
            `).join('');
        }

        function addSocialBoxViberRow() {
            adminSocialBoxVibers.push({ label: '', number: '' });
            renderSocialBoxVibersEditor();
        }

        function removeSocialBoxViberRow(idx) {
            adminSocialBoxVibers.splice(idx, 1);
            renderSocialBoxVibersEditor();
        }

        function renderSocialBoxLinksEditor() {
            const box = document.getElementById('socialBoxLinksList');
            if (!box) return;
            if (adminSocialBoxLinks.length === 0) {
                box.innerHTML = `<p class="text-[11px] text-stone-400 italic py-1">Social Media Link မထည့်ရသေးပါ။ "+ Link ထည့်မည်" ကို နှိပ်ပါ။</p>`;
                return;
            }
            const platforms = ['Facebook', 'Messenger', 'Telegram', 'TikTok', 'Viber', 'Instagram', 'YouTube', 'Line', 'Website'];
            box.innerHTML = adminSocialBoxLinks.map((item, idx) => `
                <div class="flex flex-col sm:flex-row gap-2 items-stretch sm:items-center bg-stone-50 p-2 rounded-xl border border-stone-200">
                    <select onchange="adminSocialBoxLinks[${idx}].platform = this.value" class="sm:w-36 px-3 py-2 rounded-lg border border-stone-300 bg-white text-xs font-bold">
                        ${platforms.map(pl => `<option value="${pl}" ${(item.platform === pl) ? 'selected' : ''}>${pl}</option>`).join('')}
                    </select>
                    <input type="text" value="${escapeHtml(item.label || '')}" oninput="adminSocialBoxLinks[${idx}].label = this.value" placeholder="ပြသမည့်အမည် (ဥပမာ- Pont Pont Page)" class="sm:w-48 px-3 py-2 rounded-lg border border-stone-300 bg-white text-xs">
                    <input type="text" value="${escapeHtml(item.url || '')}" oninput="adminSocialBoxLinks[${idx}].url = this.value" placeholder="https://... သို့မဟုတ် @username" class="flex-1 px-3 py-2 rounded-lg border border-stone-300 bg-white text-xs font-mono">
                    <button type="button" onclick="removeSocialBoxLinkRow(${idx})" class="px-3 py-2 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-lg font-bold text-xs">ဖျက်မည်</button>
                </div>
            `).join('');
        }

        function addSocialBoxLinkRow() {
            adminSocialBoxLinks.push({ platform: 'Facebook', label: '', url: '' });
            renderSocialBoxLinksEditor();
        }

        function removeSocialBoxLinkRow(idx) {
            adminSocialBoxLinks.splice(idx, 1);
            renderSocialBoxLinksEditor();
        }

        function importFooterSocialsToBox() {
            if (!adminSocialLinks || adminSocialLinks.length === 0) {
                alert('Footer Social Media Accounts ထဲတွင် Link မရှိသေးပါ။');
                return;
            }
            let added = 0;
            adminSocialLinks.forEach(item => {
                if (!item.url) return;
                if (item.platform === 'Viber') {
                    const existsV = adminSocialBoxVibers.some(v => v.number === item.url);
                    if (!existsV) {
                        adminSocialBoxVibers.push({ label: item.label || 'Viber', number: item.url });
                        added++;
                    }
                } else {
                    const existsL = adminSocialBoxLinks.some(l => l.platform === item.platform && l.url === item.url);
                    if (!existsL) {
                        adminSocialBoxLinks.push({ platform: item.platform, label: item.label || '', url: item.url });
                        added++;
                    }
                }
            });
            renderSocialBoxVibersEditor();
            renderSocialBoxLinksEditor();
            if (added === 0) {
                alert('Link အားလုံး Social Media BOX ထဲတွင် ရှိပြီးသား ဖြစ်ပါသည်။');
            }
        }

        function renderTiktokVideosEditor() {
            const box = document.getElementById('tiktokVideosList');
            if (!box) return;
            if (adminTiktokVideos.length === 0) {
                box.innerHTML = `<p class="text-[11px] text-stone-400 italic py-1">TikTok ဗီဒီယို မထည့်ရသေးပါ။ "+ TikTok Video ထည့်မည်" ကို နှိပ်ပါ။</p>`;
                return;
            }
            box.innerHTML = adminTiktokVideos.map((item, idx) => `
                <div class="flex flex-col sm:flex-row gap-2 items-stretch sm:items-center bg-pink-50/50 p-2.5 rounded-xl border border-pink-200/70">
                    <input type="text" value="${escapeHtml(item.title || '')}" oninput="adminTiktokVideos[${idx}].title = this.value" placeholder="ဗီဒီယို ခေါင်းစဉ် (ဥပမာ- New Tote Review)" class="sm:w-52 px-3 py-2 rounded-lg border border-stone-300 bg-white text-xs">
                    <input type="url" value="${escapeHtml(item.url || '')}" oninput="adminTiktokVideos[${idx}].url = this.value" placeholder="https://www.tiktok.com/@.../video/..." class="flex-1 px-3 py-2 rounded-lg border border-stone-300 bg-white text-xs font-mono">
                    <button type="button" onclick="removeTiktokVideoRow(${idx})" class="px-3 py-2 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-lg font-bold text-xs">ဖျက်မည်</button>
                </div>
            `).join('');
        }

        function addTiktokVideoRow() {
            adminTiktokVideos.push({ title: '', url: '' });
            renderTiktokVideosEditor();
        }

        function removeTiktokVideoRow(idx) {
            adminTiktokVideos.splice(idx, 1);
            renderTiktokVideosEditor();
        }

        function renderSettings() {
            const s = shopData.settings || {};
            const setIf = (id, val) => { const el = document.getElementById(id); if (el) el.value = val || ''; };

            // Branding & Display
            setIf('setTitleBar', s.title_bar || 'Pont Pont Handbag Shop | ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး (မန္တလေး)');
            setIf('setShopSubtitle', s.shop_subtitle || 'ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး');
            setIf('setAnnouncement', s.announcement || '✨ PONTPONT10 ကူပွန်ဖြင့် 10% OFF • နေ့ချင်း ကားဂိတ်ပို့');
            setIf('setShopLogo', s.shop_logo);
            updateLogoPreview(s.shop_logo);

            // General Info
            setIf('setShopName', s.shop_name);
            setIf('setShopNameMm', s.shop_name_mm);
            setIf('setKpayAccount', s.kpay_account);

            // Dynamic Phones (fallback to phone_1 / phone_2)
            adminContactPhones = safeParseJsonArray(s.contact_phones, []);
            if (adminContactPhones.length === 0) {
                if (s.phone_1) adminContactPhones.push({ label: 'ပင်မဖုန်း (၁)', number: s.phone_1 });
                if (s.phone_2) adminContactPhones.push({ label: 'ဆိုင်ဖုန်း (၂)', number: s.phone_2 });
            }
            renderContactPhonesEditor();

            // Dynamic Social Links
            adminSocialLinks = safeParseJsonArray(s.social_links, []);
            renderSocialLinksEditor();

            // Social Media BOX (Pop-up Contact Box)
            const socialBoxCheck = document.getElementById('setSocialBoxEnabled');
            if (socialBoxCheck) socialBoxCheck.checked = (s.social_box_enabled !== '0');
            setIf('setSocialBoxTitle', s.social_box_title || 'ဆက်သွယ်ရန် • Contact Box');
            setIf('setSocialBoxSubtitle', s.social_box_subtitle || 'Viber နှင့် Social Media များမှ တိုက်ရိုက် ဆက်သွယ်နိုင်ပါသည်');
            adminSocialBoxVibers = safeParseJsonArray(s.social_box_vibers, []);
            renderSocialBoxVibersEditor();
            adminSocialBoxLinks = safeParseJsonArray(s.social_box_links, []);
            renderSocialBoxLinksEditor();

            // TikTok Videos
            const ttCheck = document.getElementById('setTiktokEnabled');
            if (ttCheck) ttCheck.checked = (s.tiktok_enabled !== '0');
            adminTiktokVideos = safeParseJsonArray(s.tiktok_videos, []);
            renderTiktokVideosEditor();

            // Telegram
            setIf('setTelegramBotToken', s.telegram_bot_token);
            renderTelegramChatIdList(s.telegram_chat_id);
            const tgGroupCmdsCb = document.getElementById('setTelegramGroupCmdsEnabled');
            if (tgGroupCmdsCb) tgGroupCmdsCb.checked = (s.telegram_group_cmds_enabled !== '0');
            const tgCheck = document.getElementById('setTelegramEnabled');
            if (tgCheck) tgCheck.checked = (s.telegram_enabled === '1');

            // SEO Settings
            setIf('setSeoTitle', s.seo_title || '');
            setIf('setSeoDescription', s.seo_description || 'မန္တလေးမြို့၏ နာမည်ကျော် အမျိုးသမီးနှင့် အမျိုးသား လက်ကိုင်အိတ်၊ ဘေးလွယ်အိတ်၊ ကျောပိုးအိတ်၊ ပွဲတက်အိတ် လက်လီ/လက်ကား ရောင်းဝယ်ရေး။ မြန်မာနိုင်ငံအနှံ့ ကားဂိတ်မှ နေ့ချင်းပို့ဆောင်ပေးပါသည်။');
            setIf('setSeoKeywords', s.seo_keywords || 'Pont Pont Handbag Shop, ပုံ့ပုံ့ အိတ်ဆိုင်, မန္တလေး အိတ်ဆိုင်, လက်ကိုင်အိတ်, ဘေးလွယ်အိတ်, ကျောပိုးအိတ်, ပွဲတက်အိတ်, လက်ကားအိတ်, handbag Mandalay, wholesale bags Myanmar');
            setIf('setSeoOgImage', s.seo_og_image || '');
            updateSeoOgImagePreview(s.seo_og_image || '');
            setIf('setGoogleSiteVerification', s.google_site_verification || '');
            setIf('setFacebookDomainVerification', s.facebook_domain_verification || '');
            updateSeoPreview();

            updateBrandDisplay();
        }

        function updateSeoPreview() {
            const titleInput = document.getElementById('setSeoTitle');
            const titleBarInput = document.getElementById('setTitleBar');
            const descInput = document.getElementById('setSeoDescription');
            const prevTitle = document.getElementById('seoPreviewTitle');
            const prevDesc = document.getElementById('seoPreviewDesc');
            if (prevTitle) {
                const t = (titleInput && titleInput.value.trim())
                    || (titleBarInput && titleBarInput.value.trim())
                    || 'Pont Pont Handbag Shop | ပုံ့ပုံ့ အိတ်အမျိုးမျိုး ရောင်းဝယ်ရေး (မန္တလေး)';
                prevTitle.innerText = t;
            }
            if (prevDesc) {
                const d = (descInput && descInput.value.trim())
                    || 'မန္တလေးမြို့၏ နာမည်ကျော် အမျိုးသမီးနှင့် အမျိုးသား လက်ကိုင်အိတ်၊ ဘေးလွယ်အိတ်၊ ကျောပိုးအိတ်၊ ပွဲတက်အိတ် လက်လီ/လက်ကား ရောင်းဝယ်ရေး။';
                prevDesc.innerText = d;
            }
        }

        function updateBrandDisplay() {
            const s = shopData.settings || {};
            if (s.title_bar) {
                document.title = 'Admin - ' + s.title_bar;
            }
            if (s.shop_name) {
                const titleEl = document.getElementById('adminBrandTitle');
                if (titleEl) titleEl.innerText = s.shop_name;
            }
            if (s.shop_subtitle || s.shop_name_mm) {
                const subEl = document.getElementById('adminBrandSubtitle');
                if (subEl) subEl.innerText = s.shop_subtitle || s.shop_name_mm;
            }
            const bannerImg = document.getElementById('adminBrandBannerImg');
            if (bannerImg) {
                const logoUrl = (s.shop_logo && s.shop_logo.trim()) ? s.shop_logo.trim() : 'assets/images/pontpont_logo.jpg';
                bannerImg.src = logoUrl;
            }
        }

        function updateLogoPreview(url) {
            const img = document.getElementById('setShopLogoPreview');
            const placeholder = document.getElementById('setShopLogoPlaceholder');
            if (url && url.trim()) {
                if (img) {
                    img.src = url.trim();
                    img.classList.remove('hidden');
                }
                if (placeholder) placeholder.classList.add('hidden');
            } else {
                if (img) {
                    img.src = '';
                    img.classList.add('hidden');
                }
                if (placeholder) placeholder.classList.remove('hidden');
            }
        }

        function clearLogo() {
            const input = document.getElementById('setShopLogo');
            if (input) input.value = '';
            updateLogoPreview('');
        }

        function updateSeoOgImagePreview(url) {
            const img = document.getElementById('setSeoOgImagePreview');
            const placeholder = document.getElementById('setSeoOgImagePlaceholder');
            if (url && url.trim()) {
                if (img) {
                    img.src = url.trim();
                    img.classList.remove('hidden');
                }
                if (placeholder) placeholder.classList.add('hidden');
            } else {
                if (img) {
                    img.src = '';
                    img.classList.add('hidden');
                }
                if (placeholder) placeholder.classList.remove('hidden');
            }
        }

        function clearSeoOgImage() {
            const input = document.getElementById('setSeoOgImage');
            if (input) input.value = '';
            updateSeoOgImagePreview('');
        }

        async function handleSeoOgImageUpload(event) {
            const file = event.target.files[0];
            if (!file) return;
            if (file.size > 5 * 1024 * 1024) {
                alert('ပုံ အရွယ်အစားသည် 5MB ထက် မကျော်ရပါ');
                return;
            }
            const reader = new FileReader();
            reader.onload = async function(e) {
                const base64Data = e.target.result;
                try {
                    const res = await fetch('api/shop.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'UPLOAD_IMAGE', image_data: base64Data, folder: 'banners' })
                    });
                    const data = await res.json();
                    if (data.ok && data.url) {
                        const input = document.getElementById('setSeoOgImage');
                        if (input) input.value = data.url;
                        updateSeoOgImagePreview(data.url);
                        alert('Social Share Image အောင်မြင်စွာ တင်ပြီးပါပြီ! အတည်ပြု သိမ်းဆည်းရန် "ဆက်တင်များ အားလုံး သိမ်းဆည်းမည်" ကို နှိပ်ပေးပါ။ ✅');
                    } else {
                        alert('Upload မအောင်မြင်ပါ: ' + (data.error || 'Unknown error'));
                    }
                } catch (err) {
                    alert('Upload Error: ' + err);
                }
            };
            reader.readAsDataURL(file);
        }

        async function handleLogoUpload(event) {
            const file = event.target.files[0];
            if (!file) return;
            if (file.size > 5 * 1024 * 1024) {
                alert('Logo ပုံ အရွယ်အစားသည် 5MB ထက် မကျော်ရပါ');
                return;
            }
            const reader = new FileReader();
            reader.onload = async function(e) {
                const base64Data = e.target.result;
                try {
                    const res = await fetch('api/shop.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'UPLOAD_IMAGE', image_data: base64Data, folder: 'logos' })
                    });
                    const data = await res.json();
                    if (data.ok && data.url) {
                        const logoInput = document.getElementById('setShopLogo');
                        if (logoInput) logoInput.value = data.url;
                        updateLogoPreview(data.url);
                        alert('Logo ပုံ အောင်မြင်စွာ တင်ပြီးပါပြီ! အတည်ပြု သိမ်းဆည်းရန် စာမျက်နှာအောက်ခြေရှိ "ဆက်တင်များ အားလုံး သိမ်းဆည်းမည်" ကို နှိပ်ပေးပါ။ ✅');
                    } else {
                        alert('Upload မအောင်မြင်ပါ: ' + (data.error || 'Unknown error'));
                    }
                } catch (err) {
                    alert('Upload Error: ' + err);
                }
            };
            reader.readAsDataURL(file);
        }

        async function handleSaveSettings(e) {
            e.preventDefault();
            const cleanPhones = adminContactPhones
                .map(p => ({ label: String(p.label || '').trim(), number: String(p.number || '').trim() }))
                .filter(p => p.number !== '');
            const cleanSocials = adminSocialLinks
                .map(s => ({ platform: String(s.platform || 'Facebook').trim(), label: String(s.label || '').trim(), url: String(s.url || '').trim() }))
                .filter(s => s.url !== '');
            const cleanSocialBoxVibers = adminSocialBoxVibers
                .map(v => ({ label: String(v.label || '').trim(), number: String(v.number || '').trim() }))
                .filter(v => v.number !== '');
            const cleanSocialBoxLinks = adminSocialBoxLinks
                .map(l => ({ platform: String(l.platform || 'Facebook').trim(), label: String(l.label || '').trim(), url: String(l.url || '').trim() }))
                .filter(l => l.url !== '');
            const cleanTiktoks = adminTiktokVideos
                .map(v => ({ title: String(v.title || '').trim(), url: String(v.url || '').trim() }))
                .filter(v => v.url !== '');

            const settings = {
                title_bar: document.getElementById('setTitleBar') ? document.getElementById('setTitleBar').value.trim() : '',
                shop_subtitle: document.getElementById('setShopSubtitle') ? document.getElementById('setShopSubtitle').value.trim() : '',
                announcement: document.getElementById('setAnnouncement') ? document.getElementById('setAnnouncement').value.trim() : '',
                shop_logo: document.getElementById('setShopLogo') ? document.getElementById('setShopLogo').value.trim() : '',
                shop_name: document.getElementById('setShopName').value.trim(),
                shop_name_mm: document.getElementById('setShopNameMm').value.trim(),
                phone_1: cleanPhones[0] ? cleanPhones[0].number : '',
                phone_2: cleanPhones[1] ? cleanPhones[1].number : '',
                contact_phones: JSON.stringify(cleanPhones),
                social_links: JSON.stringify(cleanSocials),
                social_box_enabled: document.getElementById('setSocialBoxEnabled') && document.getElementById('setSocialBoxEnabled').checked ? '1' : '0',
                social_box_title: document.getElementById('setSocialBoxTitle') ? document.getElementById('setSocialBoxTitle').value.trim() : '',
                social_box_subtitle: document.getElementById('setSocialBoxSubtitle') ? document.getElementById('setSocialBoxSubtitle').value.trim() : '',
                social_box_vibers: JSON.stringify(cleanSocialBoxVibers),
                social_box_links: JSON.stringify(cleanSocialBoxLinks),
                tiktok_enabled: document.getElementById('setTiktokEnabled') && document.getElementById('setTiktokEnabled').checked ? '1' : '0',
                tiktok_videos: JSON.stringify(cleanTiktoks),
                kpay_account: document.getElementById('setKpayAccount').value.trim(),
                telegram_bot_token: document.getElementById('setTelegramBotToken').value.trim(),
                telegram_chat_id: getTelegramChatIdsString(),
                telegram_enabled: document.getElementById('setTelegramEnabled').checked ? '1' : '0',
                telegram_group_cmds_enabled: document.getElementById('setTelegramGroupCmdsEnabled')?.checked ? '1' : '0',
                seo_title: document.getElementById('setSeoTitle') ? document.getElementById('setSeoTitle').value.trim() : '',
                seo_description: document.getElementById('setSeoDescription') ? document.getElementById('setSeoDescription').value.trim() : '',
                seo_keywords: document.getElementById('setSeoKeywords') ? document.getElementById('setSeoKeywords').value.trim() : '',
                seo_og_image: document.getElementById('setSeoOgImage') ? document.getElementById('setSeoOgImage').value.trim() : '',
                google_site_verification: document.getElementById('setGoogleSiteVerification') ? document.getElementById('setGoogleSiteVerification').value.trim() : '',
                facebook_domain_verification: document.getElementById('setFacebookDomainVerification') ? document.getElementById('setFacebookDomainVerification').value.trim() : ''
            };
            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'UPDATE_SETTINGS', settings })
                });
                const data = await res.json();
                if (data.ok) {
                    alert('ဆိုင် Logo, Title Bar နှင့် ဆက်တင်များ အားလုံး အောင်မြင်စွာ သိမ်းဆည်းပြီးပါပြီ! ✅');
                    loadData();
                } else {
                    alert('Error: ' + (data.error || 'Failed to save settings'));
                }
            } catch (err) {
                alert('ဆက်တင်များ သိမ်းဆည်းမှု မအောင်မြင်ပါ: ' + err);
            }
        }

        function renderTelegramChatIdList(rawIds) {
            const container = document.getElementById('telegramChatIdList');
            if (!container) return;
            const ids = String(rawIds || '')
                .split(/[\s,;]+/)
                .map(s => s.trim())
                .filter(Boolean);
            container.innerHTML = '';
            if (ids.length === 0) {
                addTelegramChatIdRow('');
            } else {
                ids.forEach(id => addTelegramChatIdRow(id));
            }
            syncTelegramModGroupOptions();
        }

        function addTelegramChatIdRow(value = '') {
            const container = document.getElementById('telegramChatIdList');
            if (!container) return;
            const row = document.createElement('div');
            row.className = 'telegram-chat-id-row flex items-center gap-2';
            row.innerHTML = `
                <input type="text" oninput="syncTelegramModGroupOptions()" value="${escapeHtml(String(value || ''))}" class="telegram-chat-id-input w-full px-3.5 py-2.5 rounded-xl border border-stone-300 font-mono" placeholder="12345678 သို့မဟုတ် -10012345678">
                <button type="button" onclick="removeTelegramChatIdRow(this)" title="ဖျက်မည်" class="px-2.5 py-2.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 font-bold transition shrink-0">✕</button>
            `;
            container.appendChild(row);
            syncTelegramModGroupOptions();
        }

        function removeTelegramChatIdRow(btn) {
            const container = document.getElementById('telegramChatIdList');
            if (!container) return;
            const rows = container.querySelectorAll('.telegram-chat-id-row');
            if (rows.length <= 1) {
                const input = rows[0]?.querySelector('.telegram-chat-id-input');
                if (input) input.value = '';
                syncTelegramModGroupOptions();
                return;
            }
            const row = btn.closest('.telegram-chat-id-row');
            if (row) row.remove();
            syncTelegramModGroupOptions();
        }

        function syncTelegramModGroupOptions() {
            const sel = document.getElementById('tgModGroupId');
            if (!sel) return;
            const prev = sel.value;
            const ids = getTelegramChatIdsString().split(/[\s,;]+/).map(s => s.trim()).filter(Boolean);
            let opts = '<option value="">Group ID ရွေးပါ...</option>';
            ids.forEach(id => {
                opts += `<option value="${escapeHtml(id)}">${escapeHtml(id)}</option>`;
            });
            sel.innerHTML = opts;
            if (prev && ids.includes(prev)) {
                sel.value = prev;
            } else if (ids.length > 0) {
                sel.value = ids[0];
            }
        }

        async function runTelegramGroupAdminCmd(cmd) {
            const botToken = document.getElementById('setTelegramBotToken')?.value.trim() || '';
            const chatId = document.getElementById('tgModGroupId')?.value.trim() || '';
            const targetUserId = document.getElementById('tgModTargetUserId')?.value.trim() || '';
            const hours = Number(document.getElementById('tgModMuteHours')?.value || 24);

            if (!botToken) {
                alert('Telegram Bot Token ကို ဦးစွာ ဖြည့်သွင်းပါ။');
                return;
            }
            if (!chatId) {
                alert('Telegram Group ID / Chat ID ကို ရွေးချယ်ပါ။');
                return;
            }
            if (!targetUserId) {
                alert('Target Telegram User ID ကို ဖြည့်သွင်းပါ။');
                return;
            }
            if (!confirm(`Group (${chatId}) တွင် User (${targetUserId}) ကို /${cmd} ပြုလုပ်မည်လား?`)) return;

            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'TELEGRAM_GROUP_ADMIN_CMD',
                        botToken,
                        chatId,
                        cmd,
                        targetUserId,
                        hours
                    })
                });
                const data = await res.json();
                if (data.ok) {
                    alert(data.message || 'Success!');
                } else {
                    alert('Error: ' + (data.error || 'Command failed'));
                }
            } catch (err) {
                alert('Telegram API ချိတ်ဆက်မှု မအောင်မြင်ပါ: ' + err);
            }
        }

        function getTelegramChatIdsString() {
            const inputs = document.querySelectorAll('#telegramChatIdList .telegram-chat-id-input');
            const seen = new Set();
            const list = [];
            inputs.forEach(inp => {
                const parts = String(inp.value || '').split(/[\s,;]+/).map(s => s.trim()).filter(Boolean);
                parts.forEach(p => {
                    if (!seen.has(p)) {
                        seen.add(p);
                        list.push(p);
                    }
                });
            });
            return list.join(', ');
        }

        async function testTelegramAlert() {
            const botToken = document.getElementById('setTelegramBotToken').value.trim();
            const chatId = getTelegramChatIdsString();
            if (!botToken || !chatId) {
                alert('ကျေးဇူးပြု၍ Telegram Bot Token နှင့် Chat ID အရင်ဖြည့်သွင်းပြီး သိမ်းဆည်းပေးပါ။');
                return;
            }
            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'TEST_TELEGRAM' })
                });
                const data = await res.json();
                alert(data.message || 'Telegram စမ်းသပ်မက်ဆေ့ခ်ျ ပေးပို့ပြီးပါပြီ။ သင်၏ Telegram ကို စစ်ဆေးကြည့်ပါ။');
            } catch (err) {
                alert('Telegram ချိတ်ဆက်မှု မအောင်မြင်ပါ: ' + err);
            }
        }

        // ===================================================================
        // AI CHATBOT MANAGEMENT
        // ===================================================================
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
- Wholesale: Minimum 5-10 bags for wholesale discount. Resellers can contact 09-963000502 directly.

Strict Accuracy Rules:
- Always answer product ID Codes, color codes, and prices 100% accurately from the Live Shop Database only. Never guess or invent codes or prices.
- If a product does not have an uploaded photo yet (NO_PHOTO_YET / ပုံမရှိသေးပါ), clearly tell the customer that there is no photo uploaded yet ("လက်ရှိ ဤပစ္စည်းအတွက် ဓာတ်ပုံ မရှိသေးပါရှင်") while providing its exact database ID Code and price.`;

        function handleBotProviderChange() {
            const prov = document.getElementById('adminBotProvider').value;
            const keyBox = document.getElementById('adminApiKeyContainer');
            const regionBox = document.getElementById('adminBedrockRegionContainer');
            const urlBox = document.getElementById('adminApiUrlContainer');
            const hint = document.getElementById('providerHintText');
            const linkText = document.getElementById('apiKeyLinkText');

            if (regionBox) regionBox.classList.add('hidden');

            if (prov === 'mock') {
                keyBox.classList.add('hidden');
                urlBox.classList.add('hidden');
                hint.innerText = '💡 Built-in Engine သည် API Key မလိုဘဲ ဆိုင်အချက်အလက်များကို အလိုအလျောက် ဖြေကြားပေးပါသည်။';
                linkText.innerHTML = '';
            } else if (prov === 'bedrock') {
                keyBox.classList.remove('hidden');
                urlBox.classList.add('hidden');
                if (regionBox) regionBox.classList.remove('hidden');
                hint.innerText = '💡 Amazon Bedrock သည် AWS API Key (Bearer Token - ABSK...) ဖြင့် Converse API ကို အသုံးပြုပါသည်။';
                linkText.innerHTML = '<span class="text-amber-700 font-bold">AWS Bedrock API Key (ABSK...) ထည့်သွင်းပါ</span>';
            } else if (prov === 'custom') {
                keyBox.classList.remove('hidden');
                urlBox.classList.remove('hidden');
                hint.innerText = '💡 Local LLM (Ollama, OpenWebUI, LM Studio) သို့မဟုတ် Custom Endpoint ဖြင့် ချိတ်ဆက်နိုင်ပါသည်။';
                linkText.innerHTML = '';
            } else {
                keyBox.classList.remove('hidden');
                urlBox.classList.add('hidden');
                if (prov === 'gemini') {
                    hint.innerText = '💡 Google Gemini သည် မြန်မာစာအထူးကျွမ်းကျင်ပြီး အခမဲ့ Rate Limits ကောင်းမွန်ပါသည်။';
                    linkText.innerHTML = '<a href="https://aistudio.google.com/app/apikey" target="_blank" class="text-emerald-600 hover:underline font-bold">👉 Google AI Studio တွင် အခမဲ့ Gemini Key ရယူရန်</a>';
                } else if (prov === 'openai') {
                    hint.innerText = '💡 OpenAI GPT-4o-mini သည် အလွန်တိကျပြီး စကားပြော သဘာဝကျပါသည်။';
                    linkText.innerHTML = '<a href="https://platform.openai.com/api-keys" target="_blank" class="text-emerald-600 hover:underline font-bold">👉 OpenAI Platform မှ API Key ရယူရန်</a>';
                } else if (prov === 'groq') {
                    hint.innerText = '💡 Groq သည် LPU chip ဖြင့် အမြန်ဆုံး အမြန်နှုန်းဖြင့် ချက်ချင်း ပြန်ဖြေပေးနိုင်ပါသည်။';
                    linkText.innerHTML = '<a href="https://console.groq.com/keys" target="_blank" class="text-emerald-600 hover:underline font-bold">👉 Groq Console မှ API Key ရယူရန်</a>';
                }
            }
            checkApiKeyMismatch();
        }

        function checkApiKeyMismatch() {
            const key = document.getElementById('adminBotApiKey') ? document.getElementById('adminBotApiKey').value.trim() : '';
            const prov = document.getElementById('adminBotProvider') ? document.getElementById('adminBotProvider').value : '';
            const warningEl = document.getElementById('apiKeyMismatchWarning');
            if (!warningEl) return;

            if (key.startsWith('ABSK') && prov !== 'bedrock') {
                warningEl.innerHTML = `⚠️ <strong>သတိပြုရန်:</strong> ဤ Key သည် <strong>Amazon Bedrock Key</strong> ဖြစ်နေပါသည်။ Provider တွင် <strong>"Amazon Bedrock (AWS Bearer Token)"</strong> ကို ရွေးချယ်ပေးပါရှင်။`;
                warningEl.classList.remove('hidden');
            } else if ((key.startsWith('AIzaSy') || key.startsWith('AQ.')) && prov !== 'gemini') {
                warningEl.innerHTML = `⚠️ <strong>သတိပြုရန်:</strong> ဤ Key သည် <strong>Google Gemini Key</strong> ဖြစ်နေပါသည်။ Provider တွင် <strong>"Google Gemini API"</strong> ကို ရွေးချယ်ပေးပါရှင်။`;
                warningEl.classList.remove('hidden');
            } else if (key.startsWith('gsk_') && prov !== 'groq') {
                warningEl.innerHTML = `⚠️ <strong>သတိပြုရန်:</strong> ဤ Key သည် <strong>Groq Key</strong> ဖြစ်နေပါသည်။ Provider တွင် <strong>"Groq"</strong> ကို ရွေးချယ်ပေးပါရှင်။`;
                warningEl.classList.remove('hidden');
            } else if (key.startsWith('sk-') && !key.startsWith('sk-ant-') && prov !== 'openai' && prov !== 'custom') {
                warningEl.innerHTML = `⚠️ <strong>သတိပြုရန်:</strong> ဤ Key သည် <strong>OpenAI Key</strong> ဖြစ်နေပါသည်။ Provider တွင် <strong>"OpenAI"</strong> ကို ရွေးချယ်ပေးပါရှင်။`;
                warningEl.classList.remove('hidden');
            } else {
                warningEl.classList.add('hidden');
                warningEl.innerHTML = '';
            }
        }

        function toggleApiKeyVisibility() {
            const inp = document.getElementById('adminBotApiKey');
            const icon = document.getElementById('apiKeyEyeIcon');
            if (inp.type === 'password') {
                inp.type = 'text';
                icon.setAttribute('data-lucide', 'eye-off');
            } else {
                inp.type = 'password';
                icon.setAttribute('data-lucide', 'eye');
            }
            lucide.createIcons();
        }

        async function safeParseJsonResponse(res) {
            const text = await res.text();
            const trimmed = text.trim();
            try {
                return JSON.parse(trimmed);
            } catch (parseErr) {
                const isHtml = /^<!DOCTYPE/i.test(trimmed) || /<html[\s>]/i.test(trimmed);
                const isCloudflare = /just a moment|cf-mitigated|cf-challenge|cloudflare/i.test(trimmed) || res.status === 403;
                if (isHtml && isCloudflare) {
                    throw new Error(`Security/Cloudflare စစ်ဆေးမှုကြောင့် Session သက်တမ်းကုန်သွားပါသည် (HTTP ${res.status})။ စာမျက်နှာကို Reload (F5) လုပ်ပြီး ထပ်စမ်းကြည့်ပါ (သို့မဟုတ် fgk.ije.mybluehost.me/admin.php မှ ဝင်သုံးပါ)။`);
                }
                if (isHtml) {
                    throw new Error(`Server မှ JSON အစား HTML စာမျက်နှာ ပြန်ပေးနေပါသည် (HTTP ${res.status})။ စာမျက်နှာကို Reload လုပ်ပြီး ထပ်စမ်းကြည့်ပါ။`);
                }
                throw new Error(`HTTP ${res.status}: ${trimmed.slice(0, 140) || 'Empty response'}`);
            }
        }

        async function fetchAvailableModels() {
            const prov = document.getElementById('adminBotProvider').value;
            const apiKey = document.getElementById('adminBotApiKey').value.trim();
            const apiUrl = prov === 'custom' ? document.getElementById('adminBotApiUrl').value.trim() : '';
            const btnText = document.getElementById('btnFetchModelsText');
            const badge = document.getElementById('modelStatusBadge');
            const select = document.getElementById('adminBotModelSelect');
            const inp = document.getElementById('adminBotModel');

            if (!apiKey && prov !== 'custom' && prov !== 'mock') {
                const cfg = shopData.chatbotConfig || {};
                if (!cfg.hasApiKey) {
                    alert('Models များ ဆွဲယူရန် API Key အရင် ဖြည့်သွင်းပေးပါရှင်။');
                    return;
                }
            }

            btnText.innerText = 'Fetching...';
            badge.innerText = '⚡ Provider API မှ Models တိုက်ရိုက် ဆွဲယူနေပါသည်...';
            badge.className = 'text-[11px] text-amber-700 font-bold';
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
                const data = await safeParseJsonResponse(res);
                if (data.ok && data.models && data.models.length > 0) {
                    const preferredModels = ['gemini-flash-lite-latest', 'gemini-3.1-flash-lite', 'gemini-3-flash-preview', 'gemini-3.1-flash-lite-preview'];
                    let selectedModel = (inp.value && data.models.includes(inp.value))
                        ? inp.value
                        : (preferredModels.find(pm => data.models.includes(pm)) || data.models[0]);
                    inp.value = selectedModel;

                    select.innerHTML = '<option value="">-- ရရှိနိုင်သော Models များထဲမှ ရွေးပါ --</option>';
                    data.models.forEach(m => {
                        const opt = document.createElement('option');
                        opt.value = m;
                        opt.innerText = m;
                        if (m === selectedModel) opt.selected = true;
                        select.appendChild(opt);
                    });
                    select.classList.remove('hidden');
                    inp.classList.add('hidden');
                    badge.innerText = `✓ API မှ Models (${data.models.length}) ခု တိုက်ရိုက် ရရှိပါသည်`;
                    badge.className = 'text-[11px] text-emerald-700 font-bold';
                } else {
                    select.classList.add('hidden');
                    inp.classList.remove('hidden');
                    badge.innerText = '⚠️ ' + (data.error || 'API မှ Models များ မရရှိပါ (API Key နှင့် Provider ကို စစ်ဆေးပါ)');
                    badge.className = 'text-[11px] text-red-600 font-bold';
                }
            } catch (err) {
                select.classList.add('hidden');
                inp.classList.remove('hidden');
                badge.innerText = '⚠️ API ချိတ်ဆက်မှု မအောင်မြင်ပါ: ' + (err?.message || err);
                badge.className = 'text-[11px] text-red-600 font-bold';
            } finally {
                btnText.innerText = 'Fetch Models';
            }
        }

        function resetDefaultPrompt() {
            document.getElementById('adminBotSystemPrompt').value = DEFAULT_PROMPT_TEMPLATE;
        }

        function renderChatbot() {
            const cfg = shopData.chatbotConfig || {};
            const provEl = document.getElementById('adminBotProvider');
            if (provEl) provEl.value = cfg.provider || 'gemini';

            const modelEl = document.getElementById('adminBotModel');
            if (modelEl) modelEl.value = cfg.model || 'gemini-flash-lite-latest';

            const urlEl = document.getElementById('adminBotApiUrl');
            if (urlEl) urlEl.value = cfg.apiUrl || '';

            const regionEl = document.getElementById('adminBotRegion');
            if (regionEl) regionEl.value = cfg.region || 'us-east-1';

            const keyEl = document.getElementById('adminBotApiKey');
            const keyBadge = document.getElementById('apiKeyStatusBadge');
            if (keyEl) {
                keyEl.value = cfg.apiKey || '';
                if (cfg.hasApiKey && !cfg.apiKey) {
                    keyEl.placeholder = '●●●●●●●● (Database တွင် သိမ်းဆည်းပြီးသား)';
                    if (keyBadge) keyBadge.innerHTML = '<span class="text-emerald-700 font-bold">✓ Key သိမ်းဆည်းထားပြီး</span>';
                } else if (cfg.apiKey) {
                    if (keyBadge) keyBadge.innerHTML = '<span class="text-emerald-700 font-bold">✓ Key ထည့်သွင်းထားသည်</span>';
                } else {
                    keyEl.placeholder = 'AI Provider မှ API Key ထည့်ပါ';
                    if (keyBadge) keyBadge.innerHTML = '<span class="text-amber-700">Key မထည့်ရသေးပါ</span>';
                }
            }

            const nameEl = document.getElementById('adminBotName');
            if (nameEl) nameEl.value = cfg.botName || 'ပုံ့ပုံ့ AI အကူအညီ';

            const welcomeEl = document.getElementById('adminBotWelcome');
            if (welcomeEl) welcomeEl.value = cfg.welcomeMessageMm || 'မင်္ဂလာပါရှင် 👋 ပုံ့ပုံ့ အိတ်ဆိုင် (မန္တလေး) မှ ကြိုဆိုပါတယ်။ ဘာများ ကူညီပေးရမလဲရှင်။';

            const promptEl = document.getElementById('adminBotSystemPrompt');
            if (promptEl) promptEl.value = cfg.systemPrompt || DEFAULT_PROMPT_TEMPLATE;

            const enabledEl = document.getElementById('adminBotEnabled');
            const isEnabled = (cfg.enabled !== false && cfg.enabled != 0);
            if (enabledEl) enabledEl.checked = isEnabled;

            // Update badge on sidebar nav
            const badgeEl = document.getElementById('badgeChatbotStatus');
            if (badgeEl) {
                if (isEnabled) {
                    badgeEl.innerText = 'Active';
                    badgeEl.className = 'bg-emerald-950 text-emerald-400 border border-emerald-800 text-[10px] px-2 py-0.5 rounded-full font-bold';
                } else {
                    badgeEl.innerText = 'Disabled';
                    badgeEl.className = 'bg-stone-800 text-stone-400 border border-stone-700 text-[10px] px-2 py-0.5 rounded-full font-bold';
                }
            }

            handleBotProviderChange();

            // Populate Facebook Messenger settings
            const sets = shopData.settings || {};
            const fbEnabledEl = document.getElementById('adminFbEnabled');
            if (fbEnabledEl) {
                fbEnabledEl.checked = (sets.facebook_messenger_enabled === '1');
            }

            const fbTokenEl = document.getElementById('adminFbToken');
            const fbBadge = document.getElementById('fbTokenStatusBadge');
            if (fbTokenEl) {
                fbTokenEl.value = sets.facebook_page_access_token || '';
                if (sets.facebook_page_access_token) {
                    if (fbBadge) fbBadge.innerHTML = '<span class="text-blue-700 font-bold">✓ Token ထည့်သွင်းထားပြီး</span>';
                } else {
                    if (fbBadge) fbBadge.innerHTML = '<span class="text-amber-700">Token မထည့်ရသေးပါ</span>';
                }
            }

            const fbVerifyEl = document.getElementById('adminFbVerifyToken');
            if (fbVerifyEl) {
                fbVerifyEl.value = sets.facebook_verify_token || 'pontpont_fb_verify_2026';
            }

            const fbAppIdEl = document.getElementById('adminFbAppId');
            if (fbAppIdEl) {
                fbAppIdEl.value = sets.facebook_app_id || '';
            }

            const fbLoginConfigEl = document.getElementById('adminFbLoginConfigId');
            if (fbLoginConfigEl) {
                fbLoginConfigEl.value = sets.facebook_login_config_id || '';
            }

            const fbSecretEl = document.getElementById('adminFbAppSecret');
            if (fbSecretEl) {
                fbSecretEl.value = sets.facebook_app_secret || '';
            }

            const webhookEl = document.getElementById('adminFbWebhookUrl');
            if (webhookEl) {
                webhookEl.value = 'https://fgk.ije.mybluehost.me/api/webhook_facebook.php';
            }

            // Populate Telegram AI Chatbot settings
            const tgAiEnabledEl = document.getElementById('adminTgAiEnabled');
            if (tgAiEnabledEl) {
                tgAiEnabledEl.checked = (sets.telegram_ai_enabled === '1');
            }

            const tgTokenEl = document.getElementById('adminTgBotToken');
            const tgBadge = document.getElementById('tgTokenStatusBadge');
            if (tgTokenEl) {
                tgTokenEl.value = sets.telegram_bot_token || '';
                if (sets.telegram_bot_token) {
                    if (tgBadge) tgBadge.innerHTML = '<span class="text-sky-700 font-bold">✓ Bot Token ထည့်သွင်းထားပြီး</span>';
                } else {
                    if (tgBadge) tgBadge.innerHTML = '<span class="text-amber-700">Bot Token မထည့်ရသေးပါ</span>';
                }
            }

            const tgSecretEl = document.getElementById('adminTgWebhookSecret');
            if (tgSecretEl) {
                tgSecretEl.value = sets.telegram_webhook_secret || '';
            }

            const tgWebhookEl = document.getElementById('adminTgWebhookUrl');
            if (tgWebhookEl) {
                const origin = (window.location && window.location.protocol === 'https:')
                    ? window.location.origin
                    : 'https://pontpontbagshop.com';
                tgWebhookEl.value = origin.replace(/\/+$/, '') + '/api/webhook_telegram.php';
            }

            const makeEnabledEl = document.getElementById('adminMakeAiEnabled');
            if (makeEnabledEl) {
                makeEnabledEl.checked = (sets.make_ai_enabled !== '0');
            }
            const makeSecretEl = document.getElementById('adminMakeWebhookSecret');
            if (makeSecretEl) {
                makeSecretEl.value = sets.make_webhook_secret || '';
            }
            const makeWebhookEl = document.getElementById('adminMakeWebhookUrl');
            if (makeWebhookEl) {
                const origin = (window.location && window.location.protocol === 'https:')
                    ? window.location.origin
                    : 'https://pontpontbagshop.com';
                makeWebhookEl.value = origin.replace(/\/+$/, '') + '/api/webhook_make.php';
            }

            const mcEnabledEl = document.getElementById('adminManychatAiEnabled');
            if (mcEnabledEl) {
                mcEnabledEl.checked = (sets.manychat_ai_enabled !== '0');
            }
            const mcSecretEl = document.getElementById('adminManychatWebhookSecret');
            if (mcSecretEl) {
                mcSecretEl.value = sets.manychat_webhook_secret || '';
            }
            const mcWebhookEl = document.getElementById('adminManychatWebhookUrl');
            if (mcWebhookEl) {
                const origin = (window.location && window.location.protocol === 'https:')
                    ? window.location.origin
                    : 'https://pontpontbagshop.com';
                mcWebhookEl.value = origin.replace(/\/+$/, '') + '/api/webhook_manychat.php';
            }
        }

        async function handleSaveChatbot(e) {
            e.preventDefault();
            const provider = document.getElementById('adminBotProvider').value;
            const model = document.getElementById('adminBotModel').value.trim();
            const apiUrl = provider === 'custom' ? document.getElementById('adminBotApiUrl').value.trim() : '';
            const region = document.getElementById('adminBotRegion') ? document.getElementById('adminBotRegion').value : 'us-east-1';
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
                    region,
                    apiKey,
                    botName,
                    welcomeMessageMm,
                    welcomeMessageEn: 'Hello! Welcome to Pont Pont Handbag Shop Mandalay.',
                    systemPrompt,
                    enabled
                }
            };

            try {
                // Save AI Chatbot Configuration
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await safeParseJsonResponse(res);

                // Save Facebook Messenger & Telegram AI settings
                const fbEnabled = document.getElementById('adminFbEnabled')?.checked ? '1' : '0';
                const fbToken = document.getElementById('adminFbToken')?.value.trim() || '';
                const fbVerifyToken = document.getElementById('adminFbVerifyToken')?.value.trim() || 'pontpont_fb_verify_2026';
                const fbAppId = document.getElementById('adminFbAppId')?.value.trim() || '';
                const fbLoginConfigId = document.getElementById('adminFbLoginConfigId')?.value.trim() || '';
                const fbAppSecret = document.getElementById('adminFbAppSecret')?.value.trim() || '';

                const tgAiEnabled = document.getElementById('adminTgAiEnabled')?.checked ? '1' : '0';
                const tgBotToken = document.getElementById('adminTgBotToken')?.value.trim() || '';
                const tgWebhookSecret = document.getElementById('adminTgWebhookSecret')?.value.trim() || '';

                const makeAiEnabled = document.getElementById('adminMakeAiEnabled')?.checked ? '1' : '0';
                const makeWebhookSecret = document.getElementById('adminMakeWebhookSecret')?.value.trim() || '';

                const manychatAiEnabled = document.getElementById('adminManychatAiEnabled')?.checked ? '1' : '0';
                const manychatWebhookSecret = document.getElementById('adminManychatWebhookSecret')?.value.trim() || '';

                const channelSettings = {
                    facebook_messenger_enabled: fbEnabled,
                    facebook_page_access_token: fbToken,
                    facebook_verify_token: fbVerifyToken,
                    facebook_app_id: fbAppId,
                    facebook_login_config_id: fbLoginConfigId,
                    facebook_app_secret: fbAppSecret,
                    telegram_ai_enabled: tgAiEnabled,
                    telegram_webhook_secret: tgWebhookSecret,
                    make_ai_enabled: makeAiEnabled,
                    make_webhook_secret: makeWebhookSecret,
                    manychat_ai_enabled: manychatAiEnabled,
                    manychat_webhook_secret: manychatWebhookSecret
                };
                if (tgBotToken !== '') {
                    channelSettings.telegram_bot_token = tgBotToken;
                }

                const fbRes = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'UPDATE_SETTINGS',
                        settings: channelSettings
                    })
                });
                const fbData = await safeParseJsonResponse(fbRes);

                if (data.ok && fbData.ok !== false) {
                    alert('AI Chatbot၊ Facebook Messenger နှင့် Telegram AI ဆက်တင်များ အားလုံး အောင်မြင်စွာ သိမ်းဆည်းပြီးပါပြီ! ✅');
                    loadData();
                } else {
                    alert('Error: ' + (data.error || fbData.error || 'Failed to update chatbot config'));
                }
            } catch (err) {
                alert('Chatbot ဆက်တင် သိမ်းဆည်းမှု မအောင်မြင်ပါ: ' + (err?.message || err));
            }
        }

        function toggleInputPasswordVisibility(inputId, iconId) {
            const targetInput = document.getElementById(inputId);
            const eyeIcon = document.getElementById(iconId);
            if (!targetInput) return;
            if (targetInput.type === 'password') {
                targetInput.type = 'text';
                if (eyeIcon) eyeIcon.setAttribute('data-lucide', 'eye-off');
            } else {
                targetInput.type = 'password';
                if (eyeIcon) eyeIcon.setAttribute('data-lucide', 'eye');
            }
            if (window.lucide) lucide.createIcons();
        }

        function toggleFbTokenVisibility() {
            toggleInputPasswordVisibility('adminFbToken', 'fbTokenEyeIcon');
        }

        function copyAdminInputValue(inputId, label) {
            const targetInput = document.getElementById(inputId);
            if (!targetInput) return;
            navigator.clipboard.writeText(targetInput.value).then(() => {
                alert(label + ' ကို Clipboard သို့ ကူးယူပြီးပါပြီ! 📋\n\n' + targetInput.value);
            }).catch(() => {
                targetInput.select();
                document.execCommand('copy');
                alert(label + ' ကို ကူးယူပြီးပါပြီ!');
            });
        }

        function copyFbWebhookUrl() {
            copyAdminInputValue('adminFbWebhookUrl', 'Facebook Webhook Callback URL');
        }

        function toggleTgTokenVisibility() {
            toggleInputPasswordVisibility('adminTgBotToken', 'tgTokenEyeIcon');
        }

        function copyTgWebhookUrl() {
            copyAdminInputValue('adminTgWebhookUrl', 'Telegram Webhook URL');
        }

        function copyMakeWebhookUrl() {
            copyAdminInputValue('adminMakeWebhookUrl', 'Make.com AI Webhook URL');
        }

        function generateMakeWebhookSecret() {
            const el = document.getElementById('adminMakeWebhookSecret');
            if (!el) return;
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
            let token = 'pp_make_';
            for (let i = 0; i < 24; i++) {
                token += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            el.value = token;
        }

        async function testMakeWebhook() {
            const resultBox = document.getElementById('makeWebhookTestResult');
            const btn = document.getElementById('btnTestMakeWebhook');
            const btnText = document.getElementById('btnTestMakeWebhookText');
            const secret = document.getElementById('adminMakeWebhookSecret')?.value.trim() || '';

            if (btn) btn.disabled = true;
            if (btnText) btnText.innerText = 'စမ်းသပ်နေသည်...';
            if (resultBox) {
                resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-stone-100 text-stone-700 block';
                resultBox.innerHTML = 'Make.com AI Webhook သို့ စမ်းသပ်မေးမြန်းနေပါသည်...';
            }

            try {
                const headers = { 'Content-Type': 'application/json' };
                if (secret) headers['X-Webhook-Secret'] = secret;
                const res = await fetch('api/webhook_make.php', {
                    method: 'POST',
                    headers,
                    body: JSON.stringify({
                        message: 'မင်္ဂလာပါ ဘေးလွယ်အိတ်လေးတွေ ဈေးနှုန်းဘယ်လောက်လဲ',
                        sessionId: 'make-admin-test',
                        userName: 'Admin Test',
                        channel: 'make'
                    })
                });
                const data = await safeParseJsonResponse(res);
                if (data.ok) {
                    resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-emerald-50 border border-emerald-300 text-emerald-900 block';
                    resultBox.innerHTML = `✓ Make.com Webhook အလုပ်လုပ်ပါသည်! 🎉<br><b>Provider/Model:</b> ${escapeHtml(data.provider || '-')} / ${escapeHtml(data.model || '-')}<br><b>Products Found:</b> ${data.productCount || 0}<br><b>AI Reply:</b> <div class="mt-1 p-2 bg-white rounded-xl border border-emerald-200 font-normal whitespace-pre-wrap">${escapeHtml(data.reply || '')}</div>`;
                } else {
                    resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-rose-50 border border-rose-300 text-rose-900 block';
                    resultBox.innerHTML = `✗ စမ်းသပ်မှု မအောင်မြင်ပါ: ${escapeHtml(data.error || data.reply || 'Webhook test failed')}`;
                }
            } catch (err) {
                resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-rose-50 border border-rose-300 text-rose-900 block';
                resultBox.innerHTML = `✗ Error: ${escapeHtml(err.message || err)}`;
            } finally {
                if (btn) btn.disabled = false;
                if (btnText) btnText.innerText = 'Make.com Webhook စမ်းသပ်မည်';
            }
        }

        function copyManychatWebhookUrl() {
            copyAdminInputValue('adminManychatWebhookUrl', 'ManyChat AI Webhook URL');
        }

        function generateManychatWebhookSecret() {
            const el = document.getElementById('adminManychatWebhookSecret');
            if (!el) return;
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
            let token = 'pp_mc_';
            for (let i = 0; i < 24; i++) {
                token += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            el.value = token;
        }

        async function testManychatWebhook() {
            const resultBox = document.getElementById('manychatWebhookTestResult');
            const btn = document.getElementById('btnTestManychatWebhook');
            const btnText = document.getElementById('btnTestManychatWebhookText');
            const secret = document.getElementById('adminManychatWebhookSecret')?.value.trim() || '';

            if (btn) btn.disabled = true;
            if (btnText) btnText.innerText = 'စမ်းသပ်နေသည်...';
            if (resultBox) {
                resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-stone-100 text-stone-700 block';
                resultBox.innerHTML = 'ManyChat AI Webhook သို့ စမ်းသပ်မေးမြန်းနေပါသည်...';
            }

            try {
                const headers = { 'Content-Type': 'application/json' };
                if (secret) headers['X-Webhook-Secret'] = secret;
                const res = await fetch('api/webhook_manychat.php', {
                    method: 'POST',
                    headers,
                    body: JSON.stringify({
                        message: 'မင်္ဂလာပါ ဘေးလွယ်အိတ်လေးတွေ ဈေးနှုန်းဘယ်လောက်လဲ',
                        user_id: 'mc-admin-test',
                        name: 'Admin Test',
                        channel: 'manychat'
                    })
                });
                const data = await safeParseJsonResponse(res);
                if (data.ok) {
                    resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-emerald-50 border border-emerald-300 text-emerald-900 block';
                    resultBox.innerHTML = `✓ ManyChat Webhook အလုပ်လုပ်ပါသည်! 🎉<br><b>Provider/Model:</b> ${escapeHtml(data.provider || '-')} / ${escapeHtml(data.model || '-')}<br><b>Products Found:</b> ${data.productCount || 0} (Dynamic v2 Cards Ready)<br><b>AI Reply:</b> <div class="mt-1 p-2 bg-white rounded-xl border border-emerald-200 font-normal whitespace-pre-wrap">${escapeHtml(data.replyPlain || data.reply || '')}</div>`;
                } else {
                    resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-rose-50 border border-rose-300 text-rose-900 block';
                    resultBox.innerHTML = `✗ စမ်းသပ်မှု မအောင်မြင်ပါ: ${escapeHtml(data.error || data.reply || 'Webhook test failed')}`;
                }
            } catch (err) {
                resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-rose-50 border border-rose-300 text-rose-900 block';
                resultBox.innerHTML = `✗ Error: ${escapeHtml(err.message || err)}`;
            } finally {
                if (btn) btn.disabled = false;
                if (btnText) btnText.innerText = 'ManyChat Webhook စမ်းသပ်မည်';
            }
        }

        async function setupTelegramWebhook() {
            const token = document.getElementById('adminTgBotToken')?.value.trim() || '';
            const webhookUrl = document.getElementById('adminTgWebhookUrl')?.value.trim() || '';
            const secret = document.getElementById('adminTgWebhookSecret')?.value.trim() || '';
            const resultBox = document.getElementById('tgWebhookTestResult');
            const btn = document.getElementById('btnSetupTgWebhook');
            const btnText = document.getElementById('btnSetupTgWebhookText');

            if (!token) {
                alert('ကျေးဇူးပြု၍ Telegram Bot Token အရင် ထည့်သွင်းပေးပါရှင်။');
                return;
            }

            if (btn) btn.disabled = true;
            if (btnText) btnText.innerText = 'ချိတ်ဆက်နေသည်...';
            if (resultBox) {
                resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-stone-100 text-stone-700 block';
                resultBox.innerHTML = 'Telegram Bot API နှင့် Webhook ချိတ်ဆက်နေပါသည်...';
            }

            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'SETUP_TELEGRAM_WEBHOOK',
                        botToken: token,
                        webhookUrl,
                        secret,
                        enableAi: true
                    })
                });
                const data = await safeParseJsonResponse(res);

                if (data.ok) {
                    if (data.secret && document.getElementById('adminTgWebhookSecret')) {
                        document.getElementById('adminTgWebhookSecret').value = data.secret;
                    }
                    if (document.getElementById('adminTgAiEnabled')) {
                        document.getElementById('adminTgAiEnabled').checked = true;
                    }
                    const botName = data.bot?.first_name || 'Telegram Bot';
                    const botUser = data.bot?.username ? '@' + data.bot.username : '';
                    resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-emerald-50 border border-emerald-300 text-emerald-900 block';
                    resultBox.innerHTML = `✓ Telegram AI Webhook ချိတ်ဆက်မှု အောင်မြင်ပါသည်! 🎉<br><b>Bot:</b> ${escapeHtml(botName)} ${botUser ? `(<span class="font-mono">${escapeHtml(botUser)}</span>)` : ''}<br><b>Webhook URL:</b> <span class="font-mono">${escapeHtml(data.webhookUrl || webhookUrl)}</span><br>ယခု Telegram မှ Bot ထံသို့ စာပို့၍ AI ဖြင့် တိုက်ရိုက် စမ်းသပ်မေးမြန်းနိုင်ပါပြီ။`;
                    loadData();
                } else {
                    resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-rose-50 border border-rose-300 text-rose-900 block';
                    resultBox.innerHTML = `✗ ချိတ်ဆက်မှု မအောင်မြင်ပါ: ${escapeHtml(data.error || 'Telegram Webhook setup failed')}`;
                }
            } catch (err) {
                resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-rose-50 border border-rose-300 text-rose-900 block';
                resultBox.innerHTML = `✗ Error: ${escapeHtml(err.message || err)}`;
            } finally {
                if (btn) btn.disabled = false;
                if (btnText) btnText.innerText = 'Webhook ချိတ်ဆက်မည်';
            }
        }

        async function checkTelegramWebhookStatus() {
            const token = document.getElementById('adminTgBotToken')?.value.trim() || '';
            const resultBox = document.getElementById('tgWebhookTestResult');
            const btn = document.getElementById('btnCheckTgWebhook');
            const btnText = document.getElementById('btnCheckTgWebhookText');

            if (!token) {
                alert('ကျေးဇူးပြု၍ Telegram Bot Token အရင် ထည့်သွင်းပေးပါရှင်။');
                return;
            }

            if (btn) btn.disabled = true;
            if (btnText) btnText.innerText = 'စစ်ဆေးနေသည်...';
            if (resultBox) {
                resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-stone-100 text-stone-700 block';
                resultBox.innerHTML = 'Telegram Bot & Webhook အခြေအနေ စစ်ဆေးနေပါသည်...';
            }

            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'CHECK_TELEGRAM_WEBHOOK',
                        botToken: token
                    })
                });
                const data = await safeParseJsonResponse(res);

                if (data.ok && data.bot) {
                    const info = data.webhookInfo || {};
                    const currentUrl = info.url || '(Webhook မချိတ်ဆက်ရသေးပါ)';
                    const pendingCount = info.pending_update_count || 0;
                    const lastErr = info.last_error_message ? `<br><span class="text-rose-700">Last Error: ${escapeHtml(info.last_error_message)}</span>` : '';
                    resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-sky-50 border border-sky-300 text-sky-900 block';
                    resultBox.innerHTML = `✓ Bot Token မှန်ကန်ပါသည်! 🤖 <b>${escapeHtml(data.bot.first_name || '')}</b> (@${escapeHtml(data.bot.username || '')})<br><b>Webhook URL:</b> <span class="font-mono">${escapeHtml(currentUrl)}</span><br><b>Pending Updates:</b> ${pendingCount}${lastErr}`;
                } else {
                    resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-rose-50 border border-rose-300 text-rose-900 block';
                    resultBox.innerHTML = `✗ စစ်ဆေးမှု မအောင်မြင်ပါ: ${escapeHtml(data.error || 'Bot Token မမှန်ကန်ပါ')}`;
                }
            } catch (err) {
                resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-rose-50 border border-rose-300 text-rose-900 block';
                resultBox.innerHTML = `✗ Error: ${escapeHtml(err.message || err)}`;
            } finally {
                if (btn) btn.disabled = false;
                if (btnText) btnText.innerText = 'အခြေအနေ စစ်ဆေးမည်';
            }
        }

        async function testFacebookTokenConnection() {
            const tokenInput = document.getElementById('adminFbToken');
            const token = tokenInput ? tokenInput.value.trim() : '';
            const resultBox = document.getElementById('fbTokenTestResult');
            const btn = document.getElementById('btnTestFbToken');
            const btnText = document.getElementById('btnTestFbTokenText');

            if (!token) {
                alert('ကျေးဇူးပြု၍ Facebook Page Access Token အရင် ထည့်သွင်းပေးပါရှင်။');
                return;
            }

            if (btn) btn.disabled = true;
            if (btnText) btnText.innerText = 'စစ်ဆေးနေသည်...';
            if (resultBox) {
                resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-stone-100 text-stone-700 block';
                resultBox.innerHTML = 'Meta Graph API သို့ ချိတ်ဆက်စစ်ဆေးနေပါသည်...';
            }

            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'TEST_FACEBOOK_CONNECTION', token })
                });
                const data = await safeParseJsonResponse(res);

                if (data.ok && data.page) {
                    resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-emerald-50 border border-emerald-300 text-emerald-900 block';
                    resultBox.innerHTML = `✓ ချိတ်ဆက်မှု အောင်မြင်ပါသည်! 🎉<br><b>Page အမည်:</b> ${escapeHtml(data.page.name)}<br><b>Page ID:</b> ${escapeHtml(data.page.id)}<br><b>Category:</b> ${escapeHtml(data.page.category || 'Shop')}`;
                } else {
                    resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-rose-50 border border-rose-300 text-rose-900 block';
                    resultBox.innerHTML = `✗ ချိတ်ဆက်မှု မအောင်မြင်ပါ: ${escapeHtml(data.error || 'Token မမှန်ကန်ပါ သို့မဟုတ် သက်တမ်းကုန်ဆုံးသွားပါပြီ')}`;
                }
            } catch (err) {
                resultBox.className = 'mt-2 p-3 rounded-2xl text-xs font-semibold bg-rose-50 border border-rose-300 text-rose-900 block';
                resultBox.innerHTML = `✗ Error: ${escapeHtml(err.message || err)}`;
            } finally {
                if (btn) btn.disabled = false;
                if (btnText) btnText.innerText = 'ချိတ်ဆက်မှု စစ်ဆေးမည်';
            }
        }

        async function testAiConnection() {
            const prov = document.getElementById('adminBotProvider').value;
            const model = document.getElementById('adminBotModel').value.trim();
            const apiUrl = prov === 'custom' ? document.getElementById('adminBotApiUrl').value.trim() : '';
            const region = document.getElementById('adminBotRegion') ? document.getElementById('adminBotRegion').value : 'us-east-1';
            const apiKey = document.getElementById('adminBotApiKey').value.trim();
            const btn = document.getElementById('btnTestAiKey');
            const btnTxt = document.getElementById('btnTestAiKeyText');
            const resultBox = document.getElementById('aiConnectionTestResult');

            if (prov === 'mock') {
                if (resultBox) {
                    resultBox.className = 'p-2.5 rounded-xl text-xs font-semibold bg-amber-50 border border-amber-200 text-amber-900 block';
                    resultBox.innerText = 'Built-in Rule Engine သည် API Key မလိုဘဲ အလုပ်လုပ်ပါသည်။';
                }
                return;
            }

            if (btn) btn.disabled = true;
            if (btnTxt) btnTxt.innerText = 'Testing...';
            if (resultBox) {
                resultBox.className = 'p-2.5 rounded-xl text-xs font-semibold bg-stone-100 text-stone-700 block';
                resultBox.innerText = '⚡ AI API ချိတ်ဆက်မှု စစ်ဆေးနေပါသည်...';
            }

            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'TEST_CHATBOT_CONNECTION',
                        chatbotConfig: { provider: prov, model, apiUrl, region, apiKey }
                    })
                });
                const data = await safeParseJsonResponse(res);
                if (data.ok) {
                    if (data.model && document.getElementById('adminBotModel')) {
                        document.getElementById('adminBotModel').value = data.model;
                    }
                    resultBox.className = 'p-2.5 rounded-xl text-xs font-semibold bg-emerald-50 border border-emerald-300 text-emerald-900 block';
                    resultBox.innerHTML = `✓ ချိတ်ဆက်မှု အောင်မြင်ပါသည်! 🎉 (Provider: <b>${escapeHtml(data.provider)}</b> | Model: <b>${escapeHtml(data.model)}</b>) — သိမ်းဆည်းရန် အောက်ခြေရှိ Save ခလုတ်ကို နှိပ်ပါ။`;
                } else {
                    resultBox.className = 'p-2.5 rounded-xl text-xs font-semibold bg-rose-50 border border-rose-300 text-rose-900 block';
                    resultBox.innerText = '✗ ' + (data.error || 'AI API ချိတ်ဆက်မှု မအောင်မြင်ပါ');
                }
            } catch (err) {
                resultBox.className = 'p-2.5 rounded-xl text-xs font-semibold bg-rose-50 border border-rose-300 text-rose-900 block';
                resultBox.innerText = '✗ Error: ' + (err?.message || err);
            } finally {
                if (btn) btn.disabled = false;
                if (btnTxt) btnTxt.innerText = 'Test Key';
            }
        }

        async function testAdminChatbot() {
            const queryInp = document.getElementById('adminTestQuery');
            const q = queryInp.value.trim();
            if (!q) return;

            const output = document.getElementById('adminTestChatOutput');
            const btn = document.getElementById('btnTestChat');
            const btnText = document.getElementById('btnTestChatText');

            // Append User Question
            const userMsg = document.createElement('div');
            userMsg.className = 'flex items-start gap-2 justify-end';
            userMsg.innerHTML = `<span class="bg-amber-600/30 text-amber-200 px-3 py-1.5 rounded-xl border border-amber-600/40">${escapeHtml(q)}</span><span class="text-amber-400 font-bold shrink-0">👤 Admin:</span>`;
            output.appendChild(userMsg);
            queryInp.value = '';
            output.scrollTop = output.scrollHeight;

            btn.disabled = true;
            btnText.innerText = 'ဖြေကြားနေသည်...';

            try {
                const prov = document.getElementById('adminBotProvider') ? document.getElementById('adminBotProvider').value : '';
                const overrideConfig = {
                    provider: prov,
                    model: document.getElementById('adminBotModel') ? document.getElementById('adminBotModel').value.trim() : '',
                    apiUrl: (prov === 'custom' && document.getElementById('adminBotApiUrl')) ? document.getElementById('adminBotApiUrl').value.trim() : '',
                    region: document.getElementById('adminBotRegion') ? document.getElementById('adminBotRegion').value : '',
                    apiKey: document.getElementById('adminBotApiKey') ? document.getElementById('adminBotApiKey').value.trim() : '',
                    systemPrompt: document.getElementById('adminBotSystemPrompt') ? document.getElementById('adminBotSystemPrompt').value.trim() : ''
                };
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'CHAT_MESSAGE', message: q, includeDebug: true, overrideConfig })
                });
                const data = await safeParseJsonResponse(res);
                let reply = data.reply;
                let badge = '';
                if (data.model) {
                    const provLabel = data.provider ? `[${data.provider.toUpperCase()}] ` : '';
                    badge = `<div class="mt-1 text-[10px] text-emerald-400 font-mono flex items-center gap-1"><span>✨ AI:</span><span class="bg-emerald-950 px-1.5 py-0.5 rounded border border-emerald-800">${escapeHtml(provLabel + data.model)}</span></div>`;
                } else if (data.fallback) {
                    badge = `<div class="mt-1 text-[10px] text-amber-400 font-mono flex items-center gap-1"><span>🏪 မူလဆိုင်အကူအညီ စနစ် (Built-in Knowledge)</span></div>`;
                }

                let errorNotice = '';
                if (data.aiError) {
                    errorNotice = `<div class="mt-2 p-2 rounded-xl bg-red-950/80 border border-red-500/50 text-red-300 text-[11px] font-mono leading-relaxed">⚠️ <strong>AI Connection Error:</strong><br>${escapeHtml(data.aiError)}</div>`;
                }

                if (!reply) {
                    reply = 'မင်္ဂလာပါရှင့် မေးခွန်းအတွက် အချက်အလက်များ ရှာမတွေ့ပါသဖြင့် ဖုန်း 09-963000502 သို့ တိုက်ရိုက် ဆက်သွယ်ပေးပါရှင်။';
                }

                const botMsg = document.createElement('div');
                botMsg.className = 'flex items-start gap-2';
                botMsg.innerHTML = `<span class="text-emerald-400 font-bold shrink-0 mt-0.5">🤖 Bot:</span><div class="bg-stone-800/90 text-stone-200 px-3.5 py-2.5 rounded-2xl border border-stone-700/80 leading-relaxed text-xs"><div class="whitespace-pre-line">${escapeHtml(reply)}</div>${badge}${errorNotice}</div>`;
                output.appendChild(botMsg);
                output.scrollTop = output.scrollHeight;
            } catch (err) {
                const errMsg = document.createElement('div');
                errMsg.className = 'text-red-400 text-xs';
                errMsg.innerText = '⚠️ ချိတ်ဆက်မှု အမှားဖြစ်ပေါ်ပါသည်: ' + (err?.message || err);
                output.appendChild(errMsg);
            } finally {
                btn.disabled = false;
                btnText.innerText = 'စမ်းသပ်မေးမည်';
            }
        }

        // ===================================================================
        // USER AI CHAT HISTORY VIEWER (Main Admin & Sale Admin)
        // ===================================================================
        let chatLogsCache = [];
        let chatSessionsGrouped = [];
        let activeChatSessionId = null;

        async function loadChatLogs(forceRefresh = false) {
            const listEl = document.getElementById('chatSessionsList');
            if (listEl && (forceRefresh || chatLogsCache.length === 0)) {
                listEl.innerHTML = `<div class="p-8 text-center text-xs text-stone-400">Chat မှတ်တမ်းများ ဖတ်ယူနေပါသည်...</div>`;
            }
            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'GET_CHAT_LOGS' })
                });
                const data = await res.json();
                if (data.ok && Array.isArray(data.logs)) {
                    chatLogsCache = data.logs;
                    buildChatSessionsFromLogs();
                    renderChatSessions();
                } else if (listEl) {
                    listEl.innerHTML = `<div class="p-8 text-center text-xs text-red-500">မှတ်တမ်း ဖတ်ယူ၍ မရပါ။</div>`;
                }
            } catch (err) {
                if (listEl) {
                    listEl.innerHTML = `<div class="p-8 text-center text-xs text-red-500">ချိတ်ဆက်မှု မအောင်မြင်ပါ။</div>`;
                }
            }
        }

        function buildChatSessionsFromLogs() {
            const bySession = {};
            // chatLogsCache is ordered newest-first (id DESC)
            chatLogsCache.forEach(row => {
                const sid = row.sessionId || 'unknown';
                if (!bySession[sid]) {
                    bySession[sid] = {
                        sessionId: sid,
                        channel: row.channel || 'web',
                        userId: row.userId || null,
                        userName: row.userName || (row.channel === 'facebook' ? 'Facebook User' : (row.channel === 'telegram' ? 'Telegram User' : 'Guest Visitor')),
                        userEmail: row.userEmail || null,
                        lastAt: row.createdAt || '',
                        lastMessage: row.userMessage || '',
                        turns: []
                    };
                }
                // Prefer named user info if logged in later during the same session
                if (row.userEmail && !bySession[sid].userEmail) {
                    bySession[sid].userEmail = row.userEmail;
                }
                if (row.userName && row.userName !== 'Guest Visitor') {
                    bySession[sid].userName = row.userName;
                }
                bySession[sid].turns.push(row);
            });

            chatSessionsGrouped = Object.values(bySession).map(s => {
                s.turns.sort((a, b) => Number(a.id) - Number(b.id));
                return s;
            });

            const badge = document.getElementById('badgeChatSessionsCount');
            if (badge) badge.innerText = chatSessionsGrouped.length.toLocaleString();
        }

        function renderChatSessions() {
            const listEl = document.getElementById('chatSessionsList');
            const countEl = document.getElementById('chatSessionsShownCount');
            if (!listEl) return;

            const q = (document.getElementById('chatHistorySearch')?.value || '').trim().toLowerCase();
            const chFilter = document.getElementById('chatHistoryChannelFilter')?.value || 'ALL';

            const filtered = chatSessionsGrouped.filter(s => {
                if (chFilter !== 'ALL' && s.channel !== chFilter) return false;
                if (q) {
                    const matchMeta = (s.userName || '').toLowerCase().includes(q) ||
                                      (s.userEmail || '').toLowerCase().includes(q) ||
                                      (s.sessionId || '').toLowerCase().includes(q);
                    const matchTurn = s.turns.some(t =>
                        (t.userMessage || '').toLowerCase().includes(q) ||
                        (t.botReply || '').toLowerCase().includes(q)
                    );
                    if (!matchMeta && !matchTurn) return false;
                }
                return true;
            });

            if (countEl) countEl.innerText = filtered.length.toLocaleString();

            if (filtered.length === 0) {
                listEl.innerHTML = `
                    <div class="p-10 text-center text-xs text-stone-400 space-y-1.5">
                        <i data-lucide="message-square-off" class="w-8 h-8 mx-auto text-stone-300"></i>
                        <p class="font-bold text-stone-600">AI Chat မှတ်တမ်း မရှိသေးပါ</p>
                        <p class="text-[11px]">Customer များ AI Chatbot နှင့် စကားပြောဆိုသည့်အခါ ဤနေရာတွင် ပေါ်လာပါမည်</p>
                    </div>
                `;
                lucide.createIcons();
                return;
            }

            listEl.innerHTML = '';
            filtered.forEach(s => {
                const isActive = s.sessionId === activeChatSessionId;
                const isFb = s.channel === 'facebook';
                const isTg = s.channel === 'telegram';
                const chBadge = isFb
                    ? `<span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 text-[10px] font-bold">💬 Messenger</span>`
                    : (isTg
                        ? `<span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[10px] font-bold">✈️ Telegram</span>`
                        : `<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[10px] font-bold">🌐 Website</span>`);
                const timeStr = s.lastAt ? new Date(s.lastAt).toLocaleString() : '';

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.onclick = () => selectChatSession(s.sessionId);
                btn.className = `w-full text-left p-4 transition hover:bg-amber-50/50 space-y-1.5 ${isActive ? 'bg-amber-50 border-l-4 border-amber-600' : ''}`;
                btn.innerHTML = `
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="font-extrabold text-stone-900 text-xs truncate">${escapeHtml(s.userName)}</span>
                            ${chBadge}
                        </div>
                        <span class="text-[10px] font-bold text-stone-500 bg-stone-100 px-2 py-0.5 rounded-full shrink-0">${s.turns.length} msg</span>
                    </div>
                    ${s.userEmail ? `<p class="text-[10px] text-stone-500 truncate">${escapeHtml(s.userEmail)}</p>` : ''}
                    <p class="text-[11px] text-stone-600 line-clamp-2">${escapeHtml(s.lastMessage)}</p>
                    <p class="text-[10px] text-stone-400">${escapeHtml(timeStr)}</p>
                `;
                listEl.appendChild(btn);
            });

            if (activeChatSessionId && filtered.some(s => s.sessionId === activeChatSessionId)) {
                selectChatSession(activeChatSessionId, false);
            } else if (!activeChatSessionId && filtered.length > 0) {
                selectChatSession(filtered[0].sessionId, false);
            }
            lucide.createIcons();
        }

        function selectChatSession(sessionId, reRenderList = true) {
            activeChatSessionId = sessionId;
            if (reRenderList) {
                renderChatSessions();
                return;
            }
            const session = chatSessionsGrouped.find(s => s.sessionId === sessionId);
            const headerEl = document.getElementById('chatThreadHeader');
            const bodyEl = document.getElementById('chatThreadMessages');
            if (!session || !headerEl || !bodyEl) return;

            const isFb = session.channel === 'facebook';
            const isTg = session.channel === 'telegram';
            const channelBadgeClass = isFb
                ? 'bg-blue-100 text-blue-800'
                : (isTg ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-900');
            const channelLabel = isFb
                ? 'Facebook Messenger'
                : (isTg ? 'Telegram AI Bot' : 'Website Live Chat');
            const delBtn = isMainAdmin()
                ? `<button type="button" onclick="deleteChatSession('${escapeHtml(session.sessionId)}')" class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-xl font-bold text-[11px] flex items-center gap-1 transition shrink-0"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i> ဖျက်မည်</button>`
                : '';

            headerEl.innerHTML = `
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h5 class="font-extrabold text-stone-900 text-sm truncate">${escapeHtml(session.userName)}</h5>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold ${channelBadgeClass}">${channelLabel}</span>
                    </div>
                    <p class="text-[11px] text-stone-500 mt-0.5 truncate">${session.userEmail ? escapeHtml(session.userEmail) + ' • ' : ''}Session: <span class="font-mono">${escapeHtml(session.sessionId)}</span></p>
                </div>
                ${delBtn}
            `;

            bodyEl.innerHTML = '';
            session.turns.forEach(t => {
                const tTime = t.createdAt ? new Date(t.createdAt).toLocaleString() : '';
                const modelTag = t.model ? `${t.provider ? t.provider.toUpperCase() + ' / ' : ''}${t.model}` : (t.provider || 'AI');

                const turnDiv = document.createElement('div');
                turnDiv.className = 'space-y-2.5';
                turnDiv.innerHTML = `
                    <!-- User Message -->
                    <div class="flex justify-end">
                        <div class="max-w-[85%] bg-stone-900 text-white rounded-2xl rounded-br-none px-4 py-2.5 shadow-xs space-y-1">
                            <p class="whitespace-pre-line leading-relaxed">${escapeHtml(t.userMessage)}</p>
                            <p class="text-[10px] text-stone-400 text-right">${escapeHtml(tTime)}</p>
                        </div>
                    </div>
                    <!-- AI Bot Reply -->
                    <div class="flex justify-start">
                        <div class="max-w-[85%] bg-white border border-stone-200 text-stone-800 rounded-2xl rounded-bl-none px-4 py-2.5 shadow-xs space-y-1.5">
                            <div class="flex items-center gap-1.5 text-[10px] font-bold text-emerald-700">
                                <span>🤖 AI Bot</span>
                                <span class="bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 rounded font-mono">${escapeHtml(modelTag)}</span>
                            </div>
                            <p class="whitespace-pre-line leading-relaxed text-stone-700">${escapeHtml(t.botReply)}</p>
                        </div>
                    </div>
                `;
                bodyEl.appendChild(turnDiv);
            });
            bodyEl.scrollTop = bodyEl.scrollHeight;
            lucide.createIcons();
        }

        async function deleteChatSession(sessionId) {
            if (!isMainAdmin()) return;
            if (!confirm('ဤ AI Chat မှတ်တမ်း Session ကို ဖျက်ပစ်ရန် သေချာပါသလား?')) return;
            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'DELETE_CHAT_SESSION', sessionId })
                });
                const data = await res.json();
                if (data.ok) {
                    if (activeChatSessionId === sessionId) {
                        activeChatSessionId = null;
                        document.getElementById('chatThreadMessages').innerHTML = `<div class="p-10 text-center text-xs text-stone-400">ဖျက်ပြီးပါပြီ</div>`;
                    }
                    loadChatLogs(true);
                } else {
                    alert(data.error || 'ဖျက်ပစ်မှု မအောင်မြင်ပါ။');
                }
            } catch (err) {
                alert('ချိတ်ဆက်မှု မအောင်မြင်ပါ: ' + err);
            }
        }

        // ===================================================================
        // PRODUCTS BACKUP (JSON / CSV) & RESTORE SYSTEM
        // ===================================================================
        const LAST_PRODUCTS_BACKUP_KEY = 'pontpont_last_products_backup';
        let parsedRestoreBackupPayload = null;
        let parsedRestoreZipFile = null;

        function updateLastProductsBackupLabel() {
            const labelEl = document.getElementById('lastProductsBackupLabel');
            if (!labelEl) return;
            try {
                const raw = localStorage.getItem(LAST_PRODUCTS_BACKUP_KEY);
                if (!raw) {
                    labelEl.innerText = 'နောက်ဆုံး Backup: မဆွဲရသေးပါ';
                    return;
                }
                const info = JSON.parse(raw);
                labelEl.innerText = `နောက်ဆုံး Backup: ${info.time || '-'} (${info.count ?? 0} မျိုး)`;
            } catch (e) {
                labelEl.innerText = 'နောက်ဆုံး Backup: မဆွဲရသေးပါ';
            }
        }

        function saveLastProductsBackupMeta(count) {
            try {
                const now = new Date();
                const timeStr = now.toLocaleString('en-GB', { hour12: false });
                localStorage.setItem(LAST_PRODUCTS_BACKUP_KEY, JSON.stringify({ time: timeStr, count }));
                updateLastProductsBackupLabel();
            } catch (e) {}
        }

        function triggerBlobDownload(blob, filename) {
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = filename;
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            setTimeout(() => URL.revokeObjectURL(url), 1500);
        }

        async function fetchFreshProductsBackup() {
            const res = await fetch('api/shop.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'BACKUP_PRODUCTS' })
            });
            const data = await res.json();
            if (!res.ok || !data.ok || !data.backup) {
                throw new Error(data.error || 'Backup ဒေတာ ရယူ၍ မရပါ။');
            }
            return data.backup;
        }

        async function downloadProductsBackupJSON() {
            const btn = document.getElementById('btnBackupProductsJson');
            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Backup ဆွဲနေသည်...`;
                lucide.createIcons();
            }
            try {
                const backup = await fetchFreshProductsBackup();
                const stamp = new Date().toISOString().replace(/[:T]/g, '-').slice(0, 19);
                const filename = `pontpont_products_backup_${stamp}.json`;
                const blob = new Blob([JSON.stringify(backup, null, 2)], { type: 'application/json;charset=utf-8;' });
                triggerBlobDownload(blob, filename);
                saveLastProductsBackupMeta(backup.productCount || (backup.products || []).length);
                alert(`✅ Products Backup (JSON) အောင်မြင်စွာ Download ဆွဲပြီးပါပြီ!\n\nစုစုပေါင်း: ${backup.productCount || 0} မျိုး\nCategories: ${backup.categoryCount || 0} ခု\nဖိုင်အမည်: ${filename}`);
            } catch (err) {
                alert('Backup ဆွဲရာတွင် အမှားဖြစ်ပွားပါသည်: ' + (err.message || err));
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                    lucide.createIcons();
                }
            }
        }

        function escapeCsvCell(val) {
            if (val === null || val === undefined) return '""';
            let str = String(val);
            if (/^[=+\-@\t\r]/.test(str)) {
                str = "'" + str;
            }
            return `"${str.replace(/"/g, '""')}"`;
        }

        async function downloadFullProductsBackupZip() {
            const btn = document.getElementById('btnBackupProductsFullZip');
            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Full Backup (.zip) ထုတ်နေသည်...`;
                lucide.createIcons();
            }
            try {
                const res = await fetch('api/export_products_excel.php?mode=zip', {
                    method: 'POST',
                    credentials: 'include'
                });

                const contentType = res.headers.get('content-type') || '';
                if (!res.ok || contentType.includes('application/json')) {
                    const errData = await res.json().catch(() => ({}));
                    throw new Error(errData.error || `HTTP ${res.status} Full Backup မအောင်မြင်ပါ။`);
                }

                const blob = await res.blob();
                const prodCount = Number(res.headers.get('X-Backup-Products-Count') || (shopData.products || []).length);
                const colorCount = Number(res.headers.get('X-Backup-Colors-Count') || 0);
                const imgCount = Number(res.headers.get('X-Backup-Images-Count') || 0);
                const vidCount = Number(res.headers.get('X-Backup-Videos-Count') || 0);

                const disp = res.headers.get('content-disposition') || '';
                const match = disp.match(/filename="?([^";]+)"?/i);
                const stamp = new Date().toISOString().split('T')[0];
                const filename = match ? match[1] : `pontpont_products_full_backup_${stamp}.zip`;

                triggerBlobDownload(blob, filename);
                saveLastProductsBackupMeta(prodCount);
                alert(`✅ Full Backup Package (.zip) အောင်မြင်စွာ Download ဆွဲပြီးပါပြီ!\n\n📦 ကုန်ပစ္စည်း: ${prodCount} မျိုး (Excel + JSON ပါဝင်)\n🎨 အရောင်ခွဲ: ${colorCount} ခု\n🖼️ မူရင်းအိတ်ပုံ (images/): ${imgCount} ပုံ\n🎬 Video ဖိုင်အပြည့်အစုံ (videos/): ${vidCount} ဖိုင်\n📄 ဖိုင်အမည်: ${filename}\n\n💡 ZIP ကို ဖြည်ပြီး Excel ဖွင့်ပါက Video များကို Offline ဖြင့် တိုက်ရိုက် နှိပ်ဖွင့်ကြည့်နိုင်ပါသည်။`);
            } catch (err) {
                alert('Full Backup (.zip) ထုတ်ရာတွင် အမှားဖြစ်ပွားပါသည်: ' + (err.message || err));
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                    lucide.createIcons();
                }
            }
        }

        async function exportProductsExcel() {
            const btn = document.getElementById('btnExportProductsExcel');
            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Excel + ပုံများ ထုတ်နေသည်...`;
                lucide.createIcons();
            }
            try {
                const res = await fetch('api/export_products_excel.php', {
                    method: 'POST',
                    credentials: 'include'
                });

                const contentType = res.headers.get('content-type') || '';
                if (!res.ok || contentType.includes('application/json')) {
                    const errData = await res.json().catch(() => ({}));
                    throw new Error(errData.error || `HTTP ${res.status} Excel Export မအောင်မြင်ပါ။`);
                }

                const blob = await res.blob();
                const prodCount = Number(res.headers.get('X-Backup-Products-Count') || (shopData.products || []).length);
                const colorCount = Number(res.headers.get('X-Backup-Colors-Count') || 0);
                const imgCount = Number(res.headers.get('X-Backup-Images-Count') || 0);
                const vidCount = Number(res.headers.get('X-Backup-Videos-Count') || 0);

                const disp = res.headers.get('content-disposition') || '';
                const match = disp.match(/filename="?([^";]+)"?/i);
                const stamp = new Date().toISOString().split('T')[0];
                const filename = match ? match[1] : `pontpont_products_backup_${stamp}.xlsx`;

                triggerBlobDownload(blob, filename);
                saveLastProductsBackupMeta(prodCount);
                alert(`✅ Excel Backup (.xlsx + ပုံ/Video များ) အောင်မြင်စွာ Download ဆွဲပြီးပါပြီ!\n\n📦 ကုန်ပစ္စည်း: ${prodCount} မျိုး\n🎨 အရောင်ခွဲ: ${colorCount} ခု\n🖼️ ထည့်သွင်းထားသော အိတ်ပုံ: ${imgCount} ပုံ\n🎬 ထည့်သွင်းထားသော Video: ${vidCount} ခု\n📄 ဖိုင်အမည်: ${filename}`);
            } catch (err) {
                alert('Excel Backup ထုတ်ရာတွင် အမှားဖြစ်ပွားပါသည်: ' + (err.message || err));
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                    lucide.createIcons();
                }
            }
        }

        async function exportProductsCSV() {
            const btn = document.getElementById('btnExportProductsCsv');
            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Export...`;
                lucide.createIcons();
            }
            try {
                let products = [];
                try {
                    const backup = await fetchFreshProductsBackup();
                    products = backup.products || [];
                } catch (e) {
                    products = shopData.products || [];
                }
                if (!products.length) {
                    alert('Export ထုတ်ရန် ကုန်ပစ္စည်း မရှိသေးပါ။');
                    return;
                }

                const headers = [
                    'Product ID',
                    'Product Code',
                    'Name (En)',
                    'Name (Mm)',
                    'Category',
                    'Category (Mm)',
                    'Price (Ks)',
                    'Out Of Stock',
                    'Is Promotion',
                    'Promo End Date',
                    'Material',
                    'Dimensions',
                    'Colors & Codes',
                    'Image URL',
                    'Description (En)',
                    'Description (Mm)',
                    'Rating',
                    'Reviews Count'
                ];

                let csv = '\uFEFF' + headers.map(escapeCsvCell).join(',') + '\n';
                products.forEach(p => {
                    const colorsSummary = Array.isArray(p.colors)
                        ? p.colors.map(c => `${c.name || ''}${c.code ? ' [' + c.code + ']' : ''}${c.hex ? ' (' + c.hex + ')' : ''}`).join(' | ')
                        : '';
                    const row = [
                        p.id || '',
                        p.productCode || '',
                        p.nameEn || '',
                        p.nameMm || '',
                        p.category || '',
                        p.categoryMm || '',
                        Number(p.price || 0),
                        p.outOfStock ? 'YES' : 'NO',
                        p.isPromotion ? 'YES' : 'NO',
                        p.promotionEndDate || '',
                        p.material || '',
                        p.dimensions || '',
                        colorsSummary,
                        p.image || '',
                        p.descriptionEn || '',
                        p.descriptionMm || '',
                        Number(p.rating || 5),
                        Number(p.reviewsCount || 0)
                    ];
                    csv += row.map((v, idx) => (idx === 6 || idx === 16 || idx === 17) ? v : escapeCsvCell(v)).join(',') + '\n';
                });

                const stamp = new Date().toISOString().split('T')[0];
                const filename = `pontpont_products_export_${stamp}.csv`;
                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                triggerBlobDownload(blob, filename);
            } catch (err) {
                alert('CSV Export ထုတ်ရာတွင် အမှားဖြစ်ပွားပါသည်: ' + (err.message || err));
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                    lucide.createIcons();
                }
            }
        }

        function openProductsRestoreModal() {
            parsedRestoreBackupPayload = null;
            parsedRestoreZipFile = null;
            const fileInput = document.getElementById('restoreProductsFileInput');
            if (fileInput) fileInput.value = '';
            const preview = document.getElementById('restorePreviewBox');
            if (preview) preview.classList.add('hidden');
            const statusBox = document.getElementById('restoreStatusBox');
            if (statusBox) {
                statusBox.classList.add('hidden');
                statusBox.innerText = '';
            }
            const mergeRadio = document.querySelector('input[name="restoreMode"][value="merge"]');
            if (mergeRadio) mergeRadio.checked = true;
            const replaceRadio = document.getElementById('restoreModeReplaceRadio');
            const replaceLabel = document.getElementById('restoreReplaceOptionLabel');
            if (replaceRadio && replaceLabel) {
                const allowReplace = isMainAdmin();
                replaceRadio.disabled = !allowReplace;
                replaceLabel.classList.toggle('opacity-50', !allowReplace);
                replaceLabel.classList.toggle('cursor-not-allowed', !allowReplace);
            }
            const confirmBox = document.getElementById('confirmReplaceAllProducts');
            if (confirmBox) confirmBox.checked = false;
            toggleReplaceConfirmBox();

            const btn = document.getElementById('btnExecuteProductRestore');
            if (btn) btn.disabled = true;

            document.getElementById('productsRestoreModal').classList.remove('hidden');
            lucide.createIcons();
        }

        function closeProductsRestoreModal() {
            document.getElementById('productsRestoreModal').classList.add('hidden');
        }

        function toggleReplaceConfirmBox() {
            const selected = document.querySelector('input[name="restoreMode"]:checked');
            const warnBox = document.getElementById('replaceConfirmWarningBox');
            if (warnBox) {
                warnBox.classList.toggle('hidden', !selected || selected.value !== 'replace');
            }
        }

        function showRestoreStatus(message, isError = false) {
            const box = document.getElementById('restoreStatusBox');
            if (!box) return;
            box.className = `p-3 rounded-xl text-xs font-bold ${isError ? 'bg-red-50 border border-red-200 text-red-700' : 'bg-emerald-50 border border-emerald-200 text-emerald-800'}`;
            box.innerText = message;
            box.classList.remove('hidden');
        }

        async function handleRestoreFileSelect(e) {
            const file = e.target.files && e.target.files[0];
            parsedRestoreBackupPayload = null;
            parsedRestoreZipFile = null;
            const preview = document.getElementById('restorePreviewBox');
            const btn = document.getElementById('btnExecuteProductRestore');
            const statusBox = document.getElementById('restoreStatusBox');
            if (statusBox) statusBox.classList.add('hidden');
            if (btn) btn.disabled = true;

            if (!file) {
                if (preview) preview.classList.add('hidden');
                return;
            }

            if (file.name.toLowerCase().endsWith('.zip') || file.type === 'application/zip' || file.type === 'application/x-zip-compressed') {
                parsedRestoreZipFile = file;
                const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
                document.getElementById('restorePreviewCount').innerText = 'Full Backup (.zip)';
                document.getElementById('restorePreviewMeta').innerText =
                    `ဖိုင်: ${file.name} (${sizeMb} MB) • Excel + JSON + ပုံများ + Video များ ပါဝင်သော Full Backup`;
                document.getElementById('restorePreviewSample').innerText =
                    `Restore နှိပ်ပါက products_backup.json နှင့်တကွ images/ နှင့် videos/ ဖိုင်များကို Server ပေါ်သို့ ပြန်လည်ထည့်သွင်းပေးပါမည်။`;
                if (preview) preview.classList.remove('hidden');
                if (btn) btn.disabled = false;
                return;
            }

            try {
                const text = await file.text();
                const json = JSON.parse(text);
                // Support either wrapped backup object or raw array of products
                const normalized = Array.isArray(json)
                    ? { backupType: 'pontpont_products_backup', products: json, categories: [] }
                    : json;

                if (!normalized || !Array.isArray(normalized.products) || normalized.products.length === 0) {
                    throw new Error('Backup ဖိုင်ထဲတွင် products စာရင်း မတွေ့ရှိပါ။');
                }
                if (normalized.backupType && normalized.backupType !== 'pontpont_products_backup') {
                    throw new Error('Pont Pont Products Backup (.json) ဖိုင် မဟုတ်ပါ။');
                }

                parsedRestoreBackupPayload = normalized;
                const prodCount = normalized.products.length;
                const catCount = Array.isArray(normalized.categories) ? normalized.categories.length : 0;
                const sampleNames = normalized.products.slice(0, 4).map(p => p.nameEn || p.nameMm || p.id).join(', ');

                document.getElementById('restorePreviewCount').innerText = `${prodCount} Products`;
                document.getElementById('restorePreviewMeta').innerText =
                    `ဖိုင်: ${file.name} • Exported: ${normalized.exportedAtLocal || normalized.exportedAt || '-'} • Categories: ${catCount} ခု`;
                document.getElementById('restorePreviewSample').innerText =
                    `နမူနာ: ${sampleNames}${prodCount > 4 ? ` ... (+${prodCount - 4} မျိုး)` : ''}`;

                if (preview) preview.classList.remove('hidden');
                if (btn) btn.disabled = false;
            } catch (err) {
                if (preview) preview.classList.add('hidden');
                showRestoreStatus('ဖိုင်ဖတ်ရာတွင် အမှားရှိနေပါသည်: ' + (err.message || err), true);
            }
        }

        async function executeProductsRestore() {
            if (!parsedRestoreBackupPayload && !parsedRestoreZipFile) {
                showRestoreStatus('Backup (.zip သို့မဟုတ် .json) ဖိုင်ကို ဦးစွာ ရွေးချယ်ပါ။', true);
                return;
            }
            const modeEl = document.querySelector('input[name="restoreMode"]:checked');
            const mode = modeEl ? modeEl.value : 'merge';
            if (mode === 'replace') {
                if (!isMainAdmin()) {
                    showRestoreStatus('Replace All စနစ်ကို Main Admin သာ အသုံးပြုနိုင်ပါသည်။', true);
                    return;
                }
                const confirmed = document.getElementById('confirmReplaceAllProducts')?.checked;
                if (!confirmed) {
                    showRestoreStatus('Replace All လုပ်ဆောင်ရန် အတည်ပြု Checkbox ကို အမှန်ခြစ်ပေးပါ။', true);
                    return;
                }
            }

            const restoreCategories = Boolean(document.getElementById('restoreCategoriesCheck')?.checked);
            const btn = document.getElementById('btnExecuteProductRestore');
            const origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = `<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Restore လုပ်နေသည်...`;
            lucide.createIcons();

            try {
                let res;
                if (parsedRestoreZipFile) {
                    const fd = new FormData();
                    fd.append('action', 'RESTORE_PRODUCTS_BACKUP');
                    fd.append('mode', mode);
                    fd.append('restoreCategories', restoreCategories ? '1' : '0');
                    fd.append('backupZip', parsedRestoreZipFile);
                    res = await fetch('api/shop.php', {
                        method: 'POST',
                        body: fd
                    });
                } else {
                    res = await fetch('api/shop.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            action: 'RESTORE_PRODUCTS_BACKUP',
                            mode,
                            restoreCategories,
                            backup: parsedRestoreBackupPayload
                        })
                    });
                }
                const data = await safeParseJsonResponse(res);
                if (!res.ok || !data.ok) {
                    throw new Error(data.error || 'Restore မအောင်မြင်ပါ။');
                }
                if (data.db) {
                    shopData = data.db;
                    renderAll();
                } else {
                    await loadData();
                }

                const s = data.summary || {};
                const mediaNote = (s.imagesRestored || s.videosRestored)
                    ? ` • ပုံ Restore: ${s.imagesRestored || 0} ပုံ • Video Restore: ${s.videosRestored || 0} ဖိုင်`
                    : '';
                showRestoreStatus(`✅ Restore အောင်မြင်ပါသည်! အသစ်ထည့်: ${s.inserted || 0} မျိုး • Update: ${s.updated || 0} မျိုး • Categories အသစ်: ${s.categoriesAdded || 0} ခု${mediaNote}`, false);
            } catch (err) {
                showRestoreStatus('Restore မအောင်မြင်ပါ: ' + (err.message || err), true);
            } finally {
                btn.disabled = false;
                btn.innerHTML = origHtml;
                lucide.createIcons();
            }
        }

        // ===================================================================
        // COMMUNITY MODERATION (BAN / MUTE / DELETE / BLOCKED WORDS)
        // ===================================================================
        let commModData = { members: [], reports: [], recentMessages: [] };

        async function loadCommunityModerationData() {
            const s = (shopData && shopData.settings) ? shopData.settings : {};
            const enEl = document.getElementById('setCommEnabled');
            const crEl = document.getElementById('setCommAllowCreateGroup');
            const bwEl = document.getElementById('setCommBlockedWords');
            if (enEl) enEl.checked = (s.community_enabled !== '0');
            if (crEl) crEl.checked = (s.community_allow_create_group !== '0');
            if (bwEl) bwEl.value = s.community_blocked_words || '';

            try {
                const res = await fetch('api/social.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'ADMIN_GET_MODERATION_DATA' })
                });
                const data = await res.json();
                if (!res.ok || !data.ok) return;
                commModData = {
                    members: data.members || [],
                    reports: data.reports || [],
                    recentMessages: data.recentMessages || []
                };
                const openCount = commModData.reports.filter(r => r.status === 'open').length;
                const badge = document.getElementById('badgeCommReports');
                if (badge) {
                    if (openCount > 0) {
                        badge.innerText = openCount;
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                    }
                }
                renderCommunityModerationReports();
                renderCommunityModerationMembers();
                renderCommunityModerationMessages();
            } catch (err) {
                console.error('loadCommunityModerationData failed:', err);
            }
        }

        async function saveCommunityModerationSettings(e) {
            e.preventDefault();
            const settings = {
                community_enabled: document.getElementById('setCommEnabled')?.checked ? '1' : '0',
                community_allow_create_group: document.getElementById('setCommAllowCreateGroup')?.checked ? '1' : '0',
                community_blocked_words: document.getElementById('setCommBlockedWords')?.value.trim() || ''
            };
            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'UPDATE_SETTINGS', settings })
                });
                const data = await res.json();
                if (data.ok) {
                    alert('Community ထိန်းသိမ်းရေး ဆက်တင်များ သိမ်းဆည်းပြီးပါပြီ! ✅');
                    loadData();
                } else {
                    alert(data.error || 'Failed to save');
                }
            } catch (err) {
                alert('Error: ' + err);
            }
        }

        function renderCommunityModerationReports() {
            const box = document.getElementById('commAdminReportsList');
            if (!box) return;
            if (commModData.reports.length === 0) {
                box.innerHTML = `<p class="text-stone-400 italic py-2">တိုင်ကြားချက် (Reports) မရှိသေးပါ။</p>`;
                return;
            }
            box.innerHTML = commModData.reports.map(r => {
                const isOpen = r.status === 'open';
                return `
                    <div class="p-3 rounded-2xl border ${isOpen ? 'bg-rose-50/70 border-rose-200' : 'bg-stone-50 border-stone-200 opacity-75'} flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${isOpen ? 'bg-rose-600 text-white' : 'bg-stone-300 text-stone-700'}">${escapeHtml(r.status)}</span>
                                <span class="font-extrabold text-stone-900">${escapeHtml(r.targetName || r.targetUserId)}</span>
                                <span class="text-stone-500">← Reported by ${escapeHtml(r.reporterName || r.reporterId)}</span>
                            </div>
                            <p class="text-stone-700 font-semibold">အကြောင်းပြချက်: ${escapeHtml(r.reason)}</p>
                            ${r.messagePreview ? `<p class="text-[11px] bg-white px-2.5 py-1 rounded-lg border border-stone-200 text-stone-600 truncate">"${escapeHtml(r.messagePreview)}"</p>` : ''}
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                            ${r.messageId && r.messageType === 'group' ? `<button type="button" onclick="adminDeleteCommunityMessage(${Number(r.messageId)})" class="px-2.5 py-1 rounded-lg bg-white border border-stone-300 hover:bg-red-50 text-red-700 font-bold">🗑️ Msg ဖျက်</button>` : ''}
                            <button type="button" onclick="adminMuteCommunityUser('${escapeHtml(r.targetUserId)}', 24, '${escapeHtml(r.targetName || '')}')" class="px-2.5 py-1 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold">🔇 Mute 24h</button>
                            <button type="button" onclick="adminBanCommunityUser('${escapeHtml(r.targetUserId)}', true, '${escapeHtml(r.targetName || '')}')" class="px-2.5 py-1 rounded-lg bg-red-600 hover:bg-red-700 text-white font-bold">🚫 Ban</button>
                            ${isOpen ? `<button type="button" onclick="adminResolveCommunityReport(${Number(r.id)}, 'dismissed')" class="px-2.5 py-1 rounded-lg bg-stone-200 hover:bg-stone-300 text-stone-700 font-bold">Dismiss</button>` : ''}
                        </div>
                    </div>
                `;
            }).join('');
        }

        function renderCommunityModerationMembers() {
            const box = document.getElementById('commAdminMembersList');
            if (!box) return;
            const q = (document.getElementById('commModMemberSearch')?.value || '').trim().toLowerCase();
            const list = commModData.members.filter(m => !q || (m.name || '').toLowerCase().includes(q) || (m.email || '').toLowerCase().includes(q));
            if (list.length === 0) {
                box.innerHTML = `<p class="text-stone-400 italic py-2">အသုံးပြုသူ မတွေ့ရှိပါ။</p>`;
                return;
            }
            box.innerHTML = list.map(m => {
                const isMain = m.role === 'admin';
                return `
                    <div class="p-3 rounded-2xl border ${m.isBanned ? 'bg-red-50/60 border-red-200' : 'bg-stone-50 border-stone-200'} flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-extrabold text-stone-900">${escapeHtml(m.name)}</span>
                                <span class="text-[11px] text-stone-500 font-mono">(${escapeHtml(m.email)})</span>
                                ${isMain ? `<span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">Admin</span>` : ''}
                                ${m.isBanned ? `<span class="px-2 py-0.5 rounded-full bg-red-600 text-white text-[10px] font-bold">🚫 Banned</span>` : ''}
                                ${m.isMuted ? `<span class="px-2 py-0.5 rounded-full bg-amber-500 text-white text-[10px] font-bold">🔇 Muted</span>` : ''}
                                ${m.online && !m.isBanned ? `<span class="text-[10px] text-emerald-600 font-bold">● Online</span>` : ''}
                            </div>
                            ${m.isBanned && m.banReason ? `<p class="text-[11px] text-red-700 mt-0.5">Ban Reason: ${escapeHtml(m.banReason)}</p>` : ''}
                        </div>
                        ${isMain ? `<span class="text-[11px] text-stone-400 italic">Protected</span>` : `
                            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                ${m.isMuted
                                    ? `<button type="button" onclick="adminMuteCommunityUser('${escapeHtml(m.id)}', 0, '${escapeHtml(m.name)}')" class="px-2.5 py-1 rounded-lg bg-emerald-100 hover:bg-emerald-200 text-emerald-800 font-bold">🔊 Unmute</button>`
                                    : `<button type="button" onclick="adminMuteCommunityUser('${escapeHtml(m.id)}', 24, '${escapeHtml(m.name)}')" class="px-2.5 py-1 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold">🔇 Mute 24h</button>`
                                }
                                ${m.isBanned
                                    ? `<button type="button" onclick="adminBanCommunityUser('${escapeHtml(m.id)}', false, '${escapeHtml(m.name)}')" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold">✓ Unban</button>`
                                    : `<button type="button" onclick="adminBanCommunityUser('${escapeHtml(m.id)}', true, '${escapeHtml(m.name)}')" class="px-2.5 py-1 rounded-lg bg-red-600 hover:bg-red-700 text-white font-bold">🚫 Ban (ထုတ်ပယ်)</button>`
                                }
                            </div>
                        `}
                    </div>
                `;
            }).join('');
        }

        function renderCommunityModerationMessages() {
            const box = document.getElementById('commAdminMessagesList');
            if (!box) return;
            if (commModData.recentMessages.length === 0) {
                box.innerHTML = `<p class="text-stone-400 italic py-2">Group Chat မက်ဆေ့ချ် မရှိသေးပါ။</p>`;
                return;
            }
            box.innerHTML = commModData.recentMessages.map(m => `
                <div class="p-2.5 rounded-2xl bg-stone-50 border border-stone-200 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-stone-700">
                            ${escapeHtml(m.senderName || m.senderId)}
                            <span class="text-stone-400 font-normal">in ${escapeHtml(m.groupName || m.groupId)}</span>
                        </p>
                        <p class="text-xs text-stone-900 truncate mt-0.5">${escapeHtml(m.message)}</p>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" onclick="adminDeleteCommunityMessage(${Number(m.id)})" class="px-2.5 py-1 rounded-lg bg-white hover:bg-red-50 text-red-700 border border-stone-300 font-bold">🗑️ ဖျက်</button>
                        <button type="button" onclick="adminBanCommunityUser('${escapeHtml(m.senderId)}', true, '${escapeHtml(m.senderName || '')}')" class="px-2.5 py-1 rounded-lg bg-red-600 hover:bg-red-700 text-white font-bold">🚫 Ban</button>
                    </div>
                </div>
            `).join('');
        }

        async function adminBanCommunityUser(targetUserId, ban, name) {
            let reason = '';
            let deleteMessages = false;
            if (ban) {
                const input = prompt(`"${name || targetUserId}" ကို Community မှ ထုတ်ပယ် (Ban) မည့် အကြောင်းပြချက် ထည့်ပါ:`, 'ရိုင်းစိုင်းသော အပြုအမူ / စည်းကမ်းချိုးဖောက်မှု');
                if (input === null) return;
                reason = input.trim() || 'စည်းကမ်းချိုးဖောက်မှုကြောင့် ထုတ်ပယ်သည်';
                deleteMessages = confirm('ထိုသူ ပို့ထားသော Group Chat မက်ဆေ့ချ်များကိုပါ အကုန်ဖျက်ပစ်မည်လား?');
            } else {
                if (!confirm(`"${name || targetUserId}" ကို Ban ဖြုတ်ပြီး ပြန်လည်ခွင့်ပြုမည်လား?`)) return;
            }
            const res = await fetch('api/social.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'ADMIN_BAN_USER', targetUserId, ban, reason, deleteMessages })
            });
            const data = await res.json();
            if (data.ok) {
                loadCommunityModerationData();
            } else {
                alert(data.error || 'Action failed');
            }
        }

        async function adminMuteCommunityUser(targetUserId, durationHours, name) {
            const label = durationHours > 0 ? `${durationHours} နာရီ စကားပြောခွင့် ပိတ် (Mute)` : 'Mute ပြန်ဖွင့်';
            if (!confirm(`"${name || targetUserId}" ကို ${label} မည်လား?`)) return;
            const res = await fetch('api/social.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'ADMIN_MUTE_USER', targetUserId, durationHours })
            });
            const data = await res.json();
            if (data.ok) {
                loadCommunityModerationData();
            } else {
                alert(data.error || 'Action failed');
            }
        }

        async function adminDeleteCommunityMessage(messageId) {
            if (!confirm('ဤမက်ဆေ့ချ်ကို ဖျက်ပစ်မည်လား?')) return;
            const res = await fetch('api/social.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'ADMIN_DELETE_GROUP_MESSAGE', messageId })
            });
            const data = await res.json();
            if (data.ok) loadCommunityModerationData();
        }

        async function adminResolveCommunityReport(reportId, status) {
            const res = await fetch('api/social.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'ADMIN_RESOLVE_REPORT', reportId, status })
            });
            const data = await res.json();
            if (data.ok) loadCommunityModerationData();
        }

        // =====================================================================
        // AI DIGITAL MARKETING PLAN TOOLS (Uses Chat's Gemini API Key)
        // =====================================================================
        let currentMarketingTool = 'full_plan';
        let currentMarketingOutputText = '';
        let currentMarketingOutputTitle = 'marketing-plan';
        let savedMarketingPlans = [];
        let savedMarketingMedia = [];
        let mktVideoPollTimer = null;

        const MARKETING_TOOL_META = {
            full_plan: {
                title: 'Full Marketing Plan ဆွဲရန်',
                btnText: 'Gemini AI ဖြင့် Marketing Plan ရေးဆွဲမည်'
            },
            content_calendar: {
                title: 'Social Media Content Calendar ဆွဲရန်',
                btnText: 'Gemini AI ဖြင့် Content Calendar ထုတ်မည်'
            },
            ad_copy: {
                title: 'Ad Copy & TikTok Script ရေးရန်',
                btnText: 'Gemini AI ဖြင့် Ad Copy ၃ မျိုး ရေးမည်'
            },
            promo_strategy: {
                title: 'Promo & Sales Boost Strategy ဆွဲရန်',
                btnText: 'Gemini AI ဖြင့် Promo Strategy ရေးဆွဲမည်'
            },
            image_gen: {
                title: 'AI Image Studio (ကြော်ငြာပုံ ဖန်တီးရန်)',
                btnText: 'Gemini AI ဖြင့် ပုံဖန်တီးမည်'
            },
            video_gen: {
                title: 'AI Video Studio (Veo ကြော်ငြာဗီဒီယို)',
                btnText: 'Veo AI ဖြင့် ဗီဒီယို ဖန်တီးမည်'
            }
        };

        function selectMarketingTool(toolType) {
            currentMarketingTool = MARKETING_TOOL_META[toolType] ? toolType : 'full_plan';
            document.querySelectorAll('.mkt-tool-btn').forEach(btn => {
                btn.className = 'mkt-tool-btn p-3.5 rounded-2xl border border-stone-200 bg-white hover:border-stone-300 text-left transition';
                const heading = btn.querySelector('div');
                const desc = btn.querySelector('p');
                if (heading) heading.className = 'flex items-center gap-2 font-extrabold text-xs text-stone-800';
                if (desc) desc.className = 'text-[11px] text-stone-500 mt-1';
            });
            const active = document.getElementById('mktToolBtn-' + currentMarketingTool);
            if (active) {
                active.className = 'mkt-tool-btn p-3.5 rounded-2xl border-2 border-fuchsia-600 bg-fuchsia-50 text-left transition shadow-xs';
                const heading = active.querySelector('div');
                const desc = active.querySelector('p');
                if (heading) heading.className = 'flex items-center gap-2 font-extrabold text-xs text-fuchsia-900';
                if (desc) desc.className = 'text-[11px] text-fuchsia-700/80 mt-1';
            }

            const isMediaTool = currentMarketingTool === 'image_gen' || currentMarketingTool === 'video_gen';
            const textGrid = document.getElementById('mktTextPlanGrid');
            const mediaGrid = document.getElementById('mktMediaStudioGrid');
            if (textGrid) textGrid.classList.toggle('hidden', isMediaTool);
            if (mediaGrid) mediaGrid.classList.toggle('hidden', !isMediaTool);

            const meta = MARKETING_TOOL_META[currentMarketingTool];
            if (isMediaTool) {
                const isVideo = currentMarketingTool === 'video_gen';
                const mTitle = document.getElementById('mktMediaFormTitle');
                const mBadge = document.getElementById('mktMediaEngineBadge');
                const mBtn = document.getElementById('mktMediaGenerateBtn');
                const refWrap = document.getElementById('mktMediaUseRefWrap');
                const durWrap = document.getElementById('mktVideoDurationWrap');
                const ratioSel = document.getElementById('mktMediaAspectRatio');

                if (mTitle) mTitle.innerHTML = `<i data-lucide="${isVideo ? 'film' : 'image'}" class="w-4 h-4 text-fuchsia-600"></i> ${escapeHtml(meta.title)}`;
                if (mBadge) mBadge.innerText = isVideo ? 'Veo Video' : 'Gemini Image';
                if (mBtn) mBtn.innerHTML = `<i data-lucide="${isVideo ? 'video' : 'image-plus'}" class="w-4 h-4"></i> <span>${escapeHtml(meta.btnText)}</span>`;
                if (refWrap) refWrap.classList.toggle('hidden', isVideo);
                if (durWrap) durWrap.classList.toggle('hidden', !isVideo);
                if (ratioSel) {
                    if (isVideo) {
                        ratioSel.innerHTML = `
                            <option value="9:16">9:16 (TikTok / Reels / Story)</option>
                            <option value="16:9">16:9 (Facebook / YouTube)</option>
                        `;
                    } else {
                        ratioSel.innerHTML = `
                            <option value="1:1">1:1 (Facebook / IG Square Post)</option>
                            <option value="4:5">4:5 (Facebook / IG Portrait)</option>
                            <option value="9:16">9:16 (TikTok / Reels / Story)</option>
                            <option value="16:9">16:9 (Facebook Cover / YouTube)</option>
                        `;
                    }
                }
            } else {
                const formTitle = document.getElementById('mktFormTitle');
                const genBtn = document.getElementById('mktGenerateBtn');
                if (formTitle) {
                    formTitle.innerHTML = `<i data-lucide="wand-2" class="w-4 h-4 text-fuchsia-600"></i> ${escapeHtml(meta.title)}`;
                }
                if (genBtn) {
                    genBtn.innerHTML = `<i data-lucide="sparkles" class="w-4 h-4"></i> <span>${escapeHtml(meta.btnText)}</span>`;
                }
            }
            lucide.createIcons();
        }

        function populateMarketingProductOptions() {
            const products = Array.isArray(shopData?.products) ? shopData.products : [];
            ['mktProductId', 'mktMediaProductId'].forEach(selId => {
                const sel = document.getElementById(selId);
                if (!sel) return;
                const prevVal = sel.value || 'all';
                let opts = selId === 'mktMediaProductId'
                    ? '<option value="all">အထွေထွေ ဖက်ရှင်/အိတ် ကြော်ငြာ (General Brand Visual)</option>'
                    : '<option value="all">ဆိုင်ရှိ ပစ္စည်းအားလုံး / Best Sellers (All Products)</option>';
                products.forEach(p => {
                    const name = p.nameMm || p.nameEn || p.id;
                    const price = Number(p.price || 0).toLocaleString();
                    opts += `<option value="${escapeHtml(String(p.id))}">${escapeHtml(name)} (${price} Ks)</option>`;
                });
                sel.innerHTML = opts;
                if ([...sel.options].some(o => o.value === prevVal)) {
                    sel.value = prevVal;
                }
            });
        }

        async function loadMarketingPlans() {
            const listEl = document.getElementById('mktSavedPlansList');
            const statusBanner = document.getElementById('mktGeminiStatusBanner');
            const statusText = document.getElementById('mktGeminiStatusText');
            const goChatbotBtn = document.getElementById('mktGoChatbotBtn');
            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'GET_MARKETING_PLANS' })
                });
                const data = await res.json();
                if (!data.ok) return;

                if (statusBanner && statusText) {
                    if (data.hasGeminiKey) {
                        statusBanner.className = 'p-4 rounded-2xl border bg-emerald-50/70 border-emerald-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs';
                        statusText.innerHTML = `✅ Chat ၏ <b>Gemini API Key</b> ချိတ်ဆက်ပြီးပါပြီ (Model: <code class="px-1.5 py-0.5 rounded bg-white border border-emerald-200 font-mono text-[11px]">${escapeHtml(data.configuredModel || 'gemini-flash-lite-latest')}</code>) — ဆိုင် Live Product များဖြင့် Plan ရေးဆွဲရန် အသင့်ဖြစ်ပါပြီ။`;
                        if (goChatbotBtn) goChatbotBtn.classList.add('hidden');
                    } else {
                        statusBanner.className = 'p-4 rounded-2xl border bg-amber-50 border-amber-300 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs';
                        statusText.innerHTML = `⚠️ <b>Gemini API Key မထည့်ရသေးပါ:</b> AI Chatbot ဆက်တင်များ Tab တွင် Gemini API Key ကို ဦးစွာ ဖြည့်သွင်းပေးပါ။`;
                        if (goChatbotBtn && isMainAdmin()) goChatbotBtn.classList.remove('hidden');
                    }
                }

                savedMarketingPlans = Array.isArray(data.plans) ? data.plans : [];
                savedMarketingMedia = Array.isArray(data.media) ? data.media : [];
                renderSavedMarketingPlans();
                renderSavedMarketingMedia();
            } catch (err) {
                if (listEl) listEl.innerHTML = '<p class="text-red-500 text-xs">မှတ်တမ်းများ ဆွဲယူ၍ မရရှိပါ။</p>';
            }
        }

        function renderSavedMarketingPlans() {
            const listEl = document.getElementById('mktSavedPlansList');
            const countBadge = document.getElementById('mktSavedCountBadge');
            if (countBadge) countBadge.innerText = `${savedMarketingPlans.length} plans`;
            if (!listEl) return;

            if (savedMarketingPlans.length === 0) {
                listEl.innerHTML = '<p class="text-stone-400 italic col-span-full py-4 text-center">သိမ်းဆည်းထားသော Marketing Plan မရှိသေးပါ။</p>';
                return;
            }

            const toolIcons = {
                full_plan: '🎯 Full Plan',
                content_calendar: '📅 Calendar',
                ad_copy: '✍️ Ad Copy',
                promo_strategy: '🎁 Promo'
            };

            listEl.innerHTML = savedMarketingPlans.map(p => {
                const badge = toolIcons[p.toolType] || '✨ Plan';
                const dateStr = p.createdAt ? new Date(p.createdAt).toLocaleString() : '';
                return `
                <div class="p-4 rounded-2xl border border-stone-200 bg-stone-50/70 hover:bg-white transition flex flex-col justify-between gap-3">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <span class="px-2 py-0.5 rounded-full bg-fuchsia-100 text-fuchsia-800 text-[10px] font-extrabold">${escapeHtml(badge)}</span>
                            <span class="text-[10px] text-stone-400 font-mono">${escapeHtml(p.model || 'gemini')}</span>
                        </div>
                        <h6 class="font-bold text-stone-900 text-xs line-clamp-2">${escapeHtml(p.title || 'Marketing Plan')}</h6>
                        ${p.promptSummary ? `<p class="text-[11px] text-stone-500 mt-1 line-clamp-2">${escapeHtml(p.promptSummary)}</p>` : ''}
                        <p class="text-[10px] text-stone-400 mt-1.5">${escapeHtml(dateStr)}${p.createdBy ? ' • ' + escapeHtml(p.createdBy) : ''}</p>
                    </div>
                    <div class="flex items-center gap-2 pt-2 border-t border-stone-200/70">
                        <button type="button" onclick="viewSavedMarketingPlan(${Number(p.id)})" class="flex-1 py-1.5 rounded-xl bg-stone-900 hover:bg-stone-800 text-white text-[11px] font-bold transition">👁️ ကြည့်မည်</button>
                        <button type="button" onclick="copySavedMarketingPlan(${Number(p.id)})" class="px-3 py-1.5 rounded-xl bg-white border border-stone-300 hover:bg-stone-100 text-stone-700 text-[11px] font-bold transition">📋</button>
                        <button type="button" onclick="deleteSavedMarketingPlan(${Number(p.id)})" class="px-3 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 text-[11px] font-bold transition">🗑️</button>
                    </div>
                </div>`;
            }).join('');
        }

        function renderMarketingMarkdown(mdText) {
            const lines = String(mdText || '').replace(/\r\n/g, '\n').split('\n');
            let html = '';
            let inUl = false;
            let inOl = false;
            let inTable = false;
            let tableRows = [];

            const formatInline = (text) => {
                let s = escapeHtml(text);
                s = s.replace(/`([^`]+)`/g, '<code class="px-1.5 py-0.5 rounded bg-stone-100 text-fuchsia-700 font-mono text-[11px]">$1</code>');
                s = s.replace(/\*\*([^*]+)\*\*/g, '<strong class="font-extrabold text-stone-900">$1</strong>');
                s = s.replace(/\*([^*]+)\*/g, '<em>$1</em>');
                return s;
            };

            const closeLists = () => {
                if (inUl) { html += '</ul>'; inUl = false; }
                if (inOl) { html += '</ol>'; inOl = false; }
            };

            const flushTable = () => {
                if (!inTable || tableRows.length === 0) {
                    inTable = false;
                    tableRows = [];
                    return;
                }
                html += '<div class="overflow-x-auto my-3 rounded-xl border border-stone-200"><table class="w-full text-left border-collapse text-[11px]">';
                tableRows.forEach((row, idx) => {
                    const cells = row.replace(/^\|/, '').replace(/\|$/, '').split('|').map(c => c.trim());
                    if (idx === 1 && cells.every(c => /^:?-{2,}:?$/.test(c))) return;
                    const tag = idx === 0 ? 'th' : 'td';
                    const rowCls = idx === 0 ? 'bg-stone-100 text-stone-900 font-bold' : 'border-t border-stone-200 hover:bg-stone-50';
                    html += `<tr class="${rowCls}">` + cells.map(c => `<${tag} class="px-3 py-2 align-top">${formatInline(c)}</${tag}>`).join('') + '</tr>';
                });
                html += '</table></div>';
                inTable = false;
                tableRows = [];
            };

            for (const rawLine of lines) {
                const line = rawLine.trim();
                if (/^\|.*\|$/.test(line)) {
                    closeLists();
                    inTable = true;
                    tableRows.push(line);
                    continue;
                } else if (inTable) {
                    flushTable();
                }

                if (line === '') {
                    closeLists();
                    continue;
                }
                if (/^---+$/.test(line)) {
                    closeLists();
                    html += '<hr class="my-4 border-stone-200">';
                    continue;
                }
                const hMatch = line.match(/^(#{1,4})\s+(.+)$/);
                if (hMatch) {
                    closeLists();
                    const level = hMatch[1].length;
                    const cls = level === 1
                        ? 'text-base font-black text-stone-900 mt-4 mb-2 pb-1 border-b border-stone-200'
                        : (level === 2
                            ? 'text-sm font-extrabold text-fuchsia-900 mt-4 mb-1.5'
                            : 'text-xs font-extrabold text-stone-800 mt-3 mb-1');
                    html += `<h${level + 1} class="${cls}">${formatInline(hMatch[2])}</h${level + 1}>`;
                    continue;
                }
                const ulMatch = line.match(/^[-*•]\s+(.+)$/);
                if (ulMatch) {
                    if (inOl) { html += '</ol>'; inOl = false; }
                    if (!inUl) { html += '<ul class="list-disc pl-5 space-y-1 my-2">'; inUl = true; }
                    html += `<li>${formatInline(ulMatch[1])}</li>`;
                    continue;
                }
                const olMatch = line.match(/^\d+\.\s+(.+)$/);
                if (olMatch) {
                    if (inUl) { html += '</ul>'; inUl = false; }
                    if (!inOl) { html += '<ol class="list-decimal pl-5 space-y-1 my-2">'; inOl = true; }
                    html += `<li>${formatInline(olMatch[1])}</li>`;
                    continue;
                }

                closeLists();
                html += `<p class="my-1.5">${formatInline(line)}</p>`;
            }
            closeLists();
            flushTable();
            return html;
        }

        function displayMarketingOutput(title, metaText, content) {
            currentMarketingOutputText = content || '';
            currentMarketingOutputTitle = (title || 'marketing-plan').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'marketing-plan';
            document.getElementById('mktOutputTitle').innerText = title || 'AI Marketing Plan ရလဒ်';
            document.getElementById('mktOutputMeta').innerText = metaText || '';
            document.getElementById('mktOutputBody').innerHTML = renderMarketingMarkdown(content);
            document.getElementById('mktCopyBtn').classList.remove('hidden');
            document.getElementById('mktDownloadBtn').classList.remove('hidden');
        }

        async function generateMarketingPlan(e) {
            e.preventDefault();
            const btn = document.getElementById('mktGenerateBtn');
            const loading = document.getElementById('mktOutputLoading');
            const errBox = document.getElementById('mktOutputError');
            const bodyBox = document.getElementById('mktOutputBody');

            errBox.classList.add('hidden');
            loading.classList.remove('hidden');
            bodyBox.classList.add('hidden');
            document.getElementById('mktCopyBtn').classList.add('hidden');
            document.getElementById('mktDownloadBtn').classList.add('hidden');
            btn.disabled = true;

            const params = {
                productId: document.getElementById('mktProductId').value,
                goal: document.getElementById('mktGoal').value,
                audience: document.getElementById('mktAudience').value.trim(),
                platforms: document.getElementById('mktPlatforms').value,
                duration: document.getElementById('mktDuration').value,
                budget: document.getElementById('mktBudget').value,
                language: document.getElementById('mktLanguage').value,
                tone: document.getElementById('mktTone').value,
                extraNotes: document.getElementById('mktExtraNotes').value.trim()
            };

            try {
                const res = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'GENERATE_MARKETING_PLAN',
                        toolType: currentMarketingTool,
                        params
                    })
                });
                const data = await res.json();
                loading.classList.add('hidden');
                bodyBox.classList.remove('hidden');

                if (data.ok && data.content) {
                    const planTitle = data.plan?.title || (MARKETING_TOOL_META[currentMarketingTool]?.title || 'Marketing Plan');
                    const meta = `Generated with ${data.model || 'Gemini'} • Just now`;
                    displayMarketingOutput(planTitle, meta, data.content);
                    if (data.plan) {
                        savedMarketingPlans.unshift(data.plan);
                        renderSavedMarketingPlans();
                    }
                } else {
                    errBox.innerText = data.error || 'Marketing Plan ထုတ်ယူ၍ မရရှိပါ။';
                    errBox.classList.remove('hidden');
                }
            } catch (err) {
                loading.classList.add('hidden');
                bodyBox.classList.remove('hidden');
                errBox.innerText = 'ချိတ်ဆက်မှု အမှားအယွင်း ဖြစ်ပေါ်နေပါသည်: ' + (err.message || 'Network error');
                errBox.classList.remove('hidden');
            } finally {
                btn.disabled = false;
            }
        }

        function viewSavedMarketingPlan(id) {
            const p = savedMarketingPlans.find(x => Number(x.id) === Number(id));
            if (!p) return;
            const dateStr = p.createdAt ? new Date(p.createdAt).toLocaleString() : '';
            displayMarketingOutput(p.title, `Model: ${p.model || 'gemini'} • ${dateStr}`, p.content);
            document.getElementById('mktOutputError').classList.add('hidden');
            document.getElementById('mktOutputBody').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        async function copySavedMarketingPlan(id) {
            const p = savedMarketingPlans.find(x => Number(x.id) === Number(id));
            if (!p) return;
            try {
                await navigator.clipboard.writeText(p.content || '');
                alert('Marketing Plan စာသားကို Copy ကူးပြီးပါပြီ!');
            } catch (e) {
                alert('Copy ကူး၍ မရပါ။');
            }
        }

        async function deleteSavedMarketingPlan(id) {
            if (!confirm('ဤ Marketing Plan မှတ်တမ်းကို ဖျက်ပစ်မည်လား?')) return;
            const res = await fetch('api/shop.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'DELETE_MARKETING_PLAN', planId: id })
            });
            const data = await res.json();
            if (data.ok) {
                savedMarketingPlans = savedMarketingPlans.filter(x => Number(x.id) !== Number(id));
                renderSavedMarketingPlans();
            }
        }

        async function copyMarketingOutput() {
            if (!currentMarketingOutputText) return;
            try {
                await navigator.clipboard.writeText(currentMarketingOutputText);
                const btn = document.getElementById('mktCopyBtn');
                const orig = btn.innerText;
                btn.innerText = '✅ Copied!';
                setTimeout(() => { btn.innerText = orig; }, 1800);
            } catch (e) {
                alert('Copy ကူး၍ မရပါ။');
            }
        }

        function downloadMarketingOutput() {
            if (!currentMarketingOutputText) return;
            const blob = new Blob([currentMarketingOutputText], { type: 'text/markdown;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `${currentMarketingOutputTitle}.md`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }

        function fillSampleMediaPrompt() {
            const promptEl = document.getElementById('mktMediaPrompt');
            if (!promptEl) return;
            if (currentMarketingTool === 'video_gen') {
                promptEl.value = 'Slow-motion cinematic shot of an elegant woman carrying a luxury leather handbag in a sunlit boutique, warm golden hour glow, smooth camera orbit, 4k commercial style';
            } else {
                promptEl.value = 'Luxury women handbag displayed on a travertine marble podium with soft beige silk fabric, warm golden sunlight shadows, minimalist editorial fashion photography';
            }
        }

        function displayMarketingMedia(media) {
            if (!media || !media.filePath) return;
            const previewBody = document.getElementById('mktMediaPreviewBody');
            const titleEl = document.getElementById('mktMediaOutputTitle');
            const metaEl = document.getElementById('mktMediaOutputMeta');
            const dlBtn = document.getElementById('mktMediaDownloadBtn');

            if (titleEl) titleEl.innerText = media.title || 'AI Generated Media';
            if (metaEl) metaEl.innerText = `Model: ${media.model || 'gemini'} • Aspect: ${media.aspectRatio || '-'}`;
            if (dlBtn) {
                dlBtn.href = media.filePath;
                dlBtn.classList.remove('hidden');
            }
            if (previewBody) {
                if (media.mediaType === 'video') {
                    previewBody.innerHTML = `<video src="${escapeHtml(media.filePath)}" controls autoplay loop muted playsinline class="max-h-[480px] w-full rounded-xl shadow-md bg-black"></video>`;
                } else {
                    previewBody.innerHTML = `<img src="${escapeHtml(media.filePath)}" alt="${escapeHtml(media.title || 'AI Image')}" class="max-h-[480px] w-auto max-w-full rounded-xl shadow-md object-contain">`;
                }
            }
        }

        async function generateMarketingMedia(e) {
            e.preventDefault();
            const isVideo = currentMarketingTool === 'video_gen';
            const btn = document.getElementById('mktMediaGenerateBtn');
            const loading = document.getElementById('mktMediaLoading');
            const loadingTitle = document.getElementById('mktMediaLoadingTitle');
            const loadingSub = document.getElementById('mktMediaLoadingSub');
            const errBox = document.getElementById('mktMediaError');
            const previewBody = document.getElementById('mktMediaPreviewBody');
            const dlBtn = document.getElementById('mktMediaDownloadBtn');

            if (mktVideoPollTimer) {
                clearTimeout(mktVideoPollTimer);
                mktVideoPollTimer = null;
            }

            errBox.classList.add('hidden');
            loading.classList.remove('hidden');
            previewBody.classList.add('hidden');
            dlBtn.classList.add('hidden');
            btn.disabled = true;

            const params = {
                productId: document.getElementById('mktMediaProductId').value,
                useProductImage: document.getElementById('mktMediaUseRef')?.checked || false,
                style: document.getElementById('mktMediaStyle').value,
                aspectRatio: document.getElementById('mktMediaAspectRatio').value,
                durationSeconds: Number(document.getElementById('mktVideoDuration')?.value || 8),
                prompt: document.getElementById('mktMediaPrompt').value.trim()
            };

            if (!isVideo) {
                loadingTitle.innerText = 'Gemini AI ဖြင့် ကြော်ငြာပုံ ဖန်တီးနေပါသည်...';
                loadingSub.innerText = 'ခေတ္တ (၁၀ - ၂၀ စက္ကန့်ခန့်) စောင့်ဆိုင်းပေးပါ';
                try {
                    const res = await fetch('api/shop.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'GENERATE_MARKETING_IMAGE', params })
                    });
                    const data = await res.json();
                    loading.classList.add('hidden');
                    previewBody.classList.remove('hidden');
                    if (data.ok && data.media) {
                        displayMarketingMedia(data.media);
                        savedMarketingMedia.unshift(data.media);
                        renderSavedMarketingMedia();
                    } else {
                        errBox.innerText = data.error || 'ပုံဖန်တီး၍ မရရှိပါ။';
                        errBox.classList.remove('hidden');
                    }
                } catch (err) {
                    loading.classList.add('hidden');
                    previewBody.classList.remove('hidden');
                    errBox.innerText = 'Network error: ' + (err.message || 'Connection failed');
                    errBox.classList.remove('hidden');
                } finally {
                    btn.disabled = false;
                }
                return;
            }

            // Video Generation (Veo Long-Running Operation + Polling)
            loadingTitle.innerText = 'Veo AI ဖြင့် ဗီဒီယို စတင်ဖန်တီးနေပါသည်...';
            loadingSub.innerText = 'ဗီဒီယို Render ပြုလုပ်ချိန် ၃၀ - ၉၀ စက္ကန့်ခန့် ကြာနိုင်ပါသည်';
            try {
                const startRes = await fetch('api/shop.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'START_MARKETING_VIDEO', params })
                });
                const startData = await startRes.json();
                if (!startData.ok || !startData.operationName) {
                    loading.classList.add('hidden');
                    previewBody.classList.remove('hidden');
                    errBox.innerText = startData.error || 'Veo Video စတင်၍ မရရှိပါ။';
                    errBox.classList.remove('hidden');
                    btn.disabled = false;
                    return;
                }

                let attempts = 0;
                const maxAttempts = 36; // ~3 minutes at 5s interval
                const pollVideo = async () => {
                    attempts++;
                    loadingTitle.innerText = `Veo AI ဗီဒီယို Render ပြုလုပ်နေပါသည်... (${attempts * 5}s)`;
                    try {
                        const pRes = await fetch('api/shop.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                action: 'POLL_MARKETING_VIDEO',
                                operationName: startData.operationName,
                                title: 'AI Marketing Video — ' + (params.aspectRatio || '9:16'),
                                prompt: startData.prompt || params.prompt,
                                aspectRatio: startData.aspectRatio || params.aspectRatio,
                                model: startData.model || 'veo'
                            })
                        });
                        const pData = await pRes.json();
                        if (pData.done) {
                            loading.classList.add('hidden');
                            previewBody.classList.remove('hidden');
                            btn.disabled = false;
                            if (pData.ok && pData.media) {
                                displayMarketingMedia(pData.media);
                                savedMarketingMedia.unshift(pData.media);
                                renderSavedMarketingMedia();
                            } else {
                                errBox.innerText = pData.error || 'ဗီဒီယို ဖန်တီးမှု မအောင်မြင်ပါ။';
                                errBox.classList.remove('hidden');
                            }
                            return;
                        }
                    } catch (err) {
                        // continue polling on transient hiccup unless maxAttempts reached
                    }
                    if (attempts >= maxAttempts) {
                        loading.classList.add('hidden');
                        previewBody.classList.remove('hidden');
                        btn.disabled = false;
                        errBox.innerText = 'ဗီဒီယို Render အချိန် ကြာမြင့်နေပါသည်။ ခေတ္တနေပြီး ထပ်မံစမ်းသပ်ပေးပါ။';
                        errBox.classList.remove('hidden');
                        return;
                    }
                    mktVideoPollTimer = setTimeout(pollVideo, 5000);
                };
                mktVideoPollTimer = setTimeout(pollVideo, 5000);
            } catch (err) {
                loading.classList.add('hidden');
                previewBody.classList.remove('hidden');
                errBox.innerText = 'Network error: ' + (err.message || 'Connection failed');
                errBox.classList.remove('hidden');
                btn.disabled = false;
            }
        }

        function renderSavedMarketingMedia() {
            const listEl = document.getElementById('mktMediaGalleryList');
            const badgeEl = document.getElementById('mktMediaCountBadge');
            if (badgeEl) badgeEl.innerText = `${savedMarketingMedia.length} items`;
            if (!listEl) return;

            if (savedMarketingMedia.length === 0) {
                listEl.innerHTML = '<p class="text-stone-400 italic col-span-full py-4 text-center">AI ဖြင့် ဖန်တီးထားသော ပုံနှင့် ဗီဒီယို မရှိသေးပါ။</p>';
                return;
            }

            listEl.innerHTML = savedMarketingMedia.map(m => {
                const isVid = m.mediaType === 'video';
                const thumb = isVid
                    ? `<video src="${escapeHtml(m.filePath)}" muted loop playsinline class="w-full h-44 object-cover rounded-xl bg-black"></video>`
                    : `<img src="${escapeHtml(m.filePath)}" alt="${escapeHtml(m.title)}" class="w-full h-44 object-cover rounded-xl bg-stone-100">`;
                return `
                <div class="p-3 rounded-2xl border border-stone-200 bg-stone-50/70 flex flex-col justify-between gap-2.5">
                    <div class="space-y-2">
                        <div class="relative cursor-pointer" onclick="viewSavedMarketingMedia(${Number(m.id)})">
                            ${thumb}
                            <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full text-[10px] font-extrabold ${isVid ? 'bg-indigo-600 text-white' : 'bg-fuchsia-600 text-white'}">${isVid ? '🎬 Video' : '🖼️ Image'}</span>
                        </div>
                        <h6 class="font-bold text-stone-900 text-xs line-clamp-1">${escapeHtml(m.title || 'AI Media')}</h6>
                        <p class="text-[10px] text-stone-400 font-mono truncate">${escapeHtml(m.model || 'gemini')} • ${escapeHtml(m.aspectRatio || '')}</p>
                    </div>
                    <div class="flex items-center gap-1.5 pt-2 border-t border-stone-200/70">
                        <button type="button" onclick="viewSavedMarketingMedia(${Number(m.id)})" class="flex-1 py-1.5 rounded-xl bg-stone-900 hover:bg-stone-800 text-white text-[11px] font-bold transition">👁️ ကြည့်မည်</button>
                        <a href="${escapeHtml(m.filePath)}" download class="px-2.5 py-1.5 rounded-xl bg-white border border-stone-300 hover:bg-stone-100 text-stone-700 text-[11px] font-bold transition">⬇️</a>
                        <button type="button" onclick="deleteSavedMarketingMedia(${Number(m.id)})" class="px-2.5 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 text-[11px] font-bold transition">🗑️</button>
                    </div>
                </div>`;
            }).join('');
        }

        function viewSavedMarketingMedia(id) {
            const m = savedMarketingMedia.find(x => Number(x.id) === Number(id));
            if (!m) return;
            selectMarketingTool(m.mediaType === 'video' ? 'video_gen' : 'image_gen');
            displayMarketingMedia(m);
            document.getElementById('mktMediaError').classList.add('hidden');
            document.getElementById('mktMediaPreviewBody').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        async function deleteSavedMarketingMedia(id) {
            if (!confirm('ဤ AI Media ဖိုင်ကို ဖျက်ပစ်မည်လား?')) return;
            const res = await fetch('api/shop.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'DELETE_MARKETING_MEDIA', mediaId: id })
            });
            const data = await res.json();
            if (data.ok) {
                savedMarketingMedia = savedMarketingMedia.filter(x => Number(x.id) !== Number(id));
                renderSavedMarketingMedia();
            }
        }
