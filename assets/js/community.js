// Pont Pont Community Social Network Frontend
let socialState = {
    currentUser: null,
    friends: [],
    incomingRequests: [],
    outgoingRequests: [],
    discoverUsers: [],
    groups: [],
    unreadTotal: 0
};

let activeChat = { type: null, id: null, title: '' }; // type: 'group' | 'private'
let lastMessageId = 0;
let messagePollTimer = null;
let bootstrapPollTimer = null;

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatMsgTime(iso) {
    if (!iso) return '';
    try {
        const d = new Date(iso);
        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    } catch (e) {
        return '';
    }
}

function renderAvatarHtml(user, sizeClass = 'w-9 h-9') {
    if (user && user.avatar) {
        return `<img src="${escapeHtml(user.avatar)}" alt="${escapeHtml(user.name)}" class="${sizeClass} rounded-xl object-cover border border-stone-200 shrink-0">`;
    }
    const ch = (user && user.name ? user.name.trim().charAt(0) : 'U').toUpperCase();
    return `<div class="${sizeClass} rounded-xl bg-gradient-to-tr from-amber-600 to-rose-500 text-white font-extrabold text-xs flex items-center justify-center shrink-0">${escapeHtml(ch)}</div>`;
}

async function socialApi(action, payload = {}) {
    const res = await fetch('api/social.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action, ...payload })
    });
    const data = await res.json();
    return { status: res.status, data };
}

function showAuthGate() {
    const gate = document.getElementById('communityAuthGate');
    gate.classList.remove('hidden');
    document.getElementById('communityWorkspace').classList.add('hidden');
    document.getElementById('headerProfileLink').classList.add('hidden');
    document.getElementById('headerLogoutBtn').classList.add('hidden');
    if (typeof FB !== 'undefined' && FB.XFBML && typeof FB.XFBML.parse === 'function') {
        try { FB.XFBML.parse(gate); } catch (e) {}
    }
}

function showWorkspace() {
    document.getElementById('communityAuthGate').classList.add('hidden');
    document.getElementById('communityWorkspace').classList.remove('hidden');
    document.getElementById('headerProfileLink').classList.remove('hidden');
    document.getElementById('headerLogoutBtn').classList.remove('hidden');
    if (socialState.currentUser) {
        document.getElementById('headerUserName').innerText = socialState.currentUser.name;
    }
}

function switchCommAuthTab(tab) {
    const isLogin = tab === 'login';
    document.getElementById('commLoginForm').classList.toggle('hidden', !isLogin);
    document.getElementById('commRegisterForm').classList.toggle('hidden', isLogin);
    document.getElementById('commTabLogin').className = isLogin
        ? 'flex-1 py-2 rounded-lg bg-white text-stone-900 shadow-xs transition'
        : 'flex-1 py-2 rounded-lg text-stone-500 hover:text-stone-900 transition';
    document.getElementById('commTabRegister').className = !isLogin
        ? 'flex-1 py-2 rounded-lg bg-white text-stone-900 shadow-xs transition'
        : 'flex-1 py-2 rounded-lg text-stone-500 hover:text-stone-900 transition';
}

let commInitialAuthChecked = false;
let commFbSyncInFlight = false;
let commFbAutoAttempted = false;

async function syncCommFacebookAuth(authResponse, isManualClick = false) {
    if (!authResponse || !authResponse.accessToken || commFbSyncInFlight) return;
    commFbSyncInFlight = true;
    const btn = document.getElementById('commFbLoginBtn');
    const txt = document.getElementById('commFbLoginBtnText');
    if (isManualClick && btn && txt) {
        btn.disabled = true;
        txt.innerText = 'Facebook ဖြင့် ချိတ်ဆက်နေပါသည်...';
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
        if (res.ok && data.ok) {
            try { localStorage.removeItem('pontpont_fb_manual_logout'); } catch (e) {}
            await initCommunity();
        } else if (isManualClick) {
            alert(data.error || 'Facebook Login မအောင်မြင်ပါ');
        }
    } catch (err) {
        if (isManualClick) alert('Facebook Login error: ' + err);
    } finally {
        commFbSyncInFlight = false;
        if (btn && txt) {
            btn.disabled = false;
            txt.innerText = 'Facebook ဖြင့် အကောင့်ဝင်မည်';
        }
    }
}

window.onFbConnected = function (response, isManual = false) {
    if (!response || response.status !== 'connected' || !response.authResponse) return;
    if (isManual) {
        syncCommFacebookAuth(response.authResponse, true);
        return;
    }
    if (!commInitialAuthChecked || socialState.currentUser || commFbAutoAttempted) return;
    let loggedOut = false;
    try { loggedOut = localStorage.getItem('pontpont_fb_manual_logout') === '1'; } catch (e) {}
    if (loggedOut) return;
    commFbAutoAttempted = true;
    syncCommFacebookAuth(response.authResponse, false);
};

function handleCommFacebookLogin() {
    try { localStorage.removeItem('pontpont_fb_manual_logout'); } catch (e) {}
    if (typeof FB === 'undefined' || typeof FB.login !== 'function') {
        alert('Facebook SDK ချိတ်ဆက်၍ မရသေးပါ။ Ad-Blocker ပိတ်၍ ထပ်မံကြိုးစားပေးပါ။');
        return;
    }
    FB.getLoginStatus(function (statusRes) {
        if (typeof statusChangeCallback === 'function') statusChangeCallback(statusRes);
        if (statusRes && statusRes.status === 'connected' && statusRes.authResponse) {
            syncCommFacebookAuth(statusRes.authResponse, true);
        } else {
            const loginOpts = window.PONTPONT_FB_CONFIG_ID
                ? { config_id: window.PONTPONT_FB_CONFIG_ID }
                : { scope: 'public_profile,email' };
            FB.login(function (loginRes) {
                if (typeof statusChangeCallback === 'function') statusChangeCallback(loginRes);
                if (loginRes && loginRes.status === 'connected' && loginRes.authResponse) {
                    syncCommFacebookAuth(loginRes.authResponse, true);
                }
            }, loginOpts);
        }
    });
}

async function handleCommLogin(e) {
    e.preventDefault();
    const email = document.getElementById('commLoginEmail').value.trim();
    const password = document.getElementById('commLoginPassword').value;
    try {
        const res = await fetch('api/shop.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'LOGIN', email, password })
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            alert(data.error || 'Login မအောင်မြင်ပါ');
            return;
        }
        try { localStorage.removeItem('pontpont_fb_manual_logout'); } catch (err) {}
        await initCommunity();
    } catch (err) {
        alert('Login error: ' + err);
    }
}

async function handleCommRegister(e) {
    e.preventDefault();
    const name = document.getElementById('commRegName').value.trim();
    const email = document.getElementById('commRegEmail').value.trim();
    const phone = document.getElementById('commRegPhone').value.trim();
    const password = document.getElementById('commRegPassword').value;
    try {
        const res = await fetch('api/shop.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'REGISTER', name, email, phone, password })
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            alert(data.error || 'အကောင့်ဖွင့်မှု မအောင်မြင်ပါ');
            return;
        }
        try { localStorage.removeItem('pontpont_fb_manual_logout'); } catch (err) {}
        await initCommunity();
    } catch (err) {
        alert('Register error: ' + err);
    }
}

async function handleCommunityLogout() {
    try { localStorage.setItem('pontpont_fb_manual_logout', '1'); } catch (e) {}
    await fetch('api/shop.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'LOGOUT' })
    });
    if (messagePollTimer) clearInterval(messagePollTimer);
    if (bootstrapPollTimer) clearInterval(bootstrapPollTimer);
    socialState.currentUser = null;
    showAuthGate();
}

function applyBootstrap(b) {
    if (!b || !b.ok) return;
    socialState = {
        currentUser: b.currentUser || null,
        friends: b.friends || [],
        incomingRequests: b.incomingRequests || [],
        outgoingRequests: b.outgoingRequests || [],
        discoverUsers: b.discoverUsers || [],
        groups: b.groups || [],
        unreadTotal: b.unreadTotal || 0
    };
    renderSidebarBadges();
    renderGroupsList();
    renderFriendsList();
    renderRequestsLists();
    renderDiscoverList();
}

function renderSidebarBadges() {
    const fBadge = document.getElementById('friendsUnreadBadge');
    if (fBadge) {
        if (socialState.unreadTotal > 0) {
            fBadge.innerText = socialState.unreadTotal;
            fBadge.classList.remove('hidden');
        } else {
            fBadge.classList.add('hidden');
        }
    }
    const rBadge = document.getElementById('requestsCountBadge');
    if (rBadge) {
        const cnt = socialState.incomingRequests.length;
        if (cnt > 0) {
            rBadge.innerText = cnt;
            rBadge.classList.remove('hidden');
        } else {
            rBadge.classList.add('hidden');
        }
    }
}

function switchSidebarTab(tab) {
    const tabs = ['groups', 'friends', 'requests', 'discover'];
    tabs.forEach(t => {
        const btn = document.getElementById('sideTab' + t.charAt(0).toUpperCase() + t.slice(1));
        const panel = document.getElementById('sidePanel' + t.charAt(0).toUpperCase() + t.slice(1));
        const active = (t === tab);
        if (btn) {
            btn.className = active
                ? 'relative py-2 px-1 rounded-xl bg-stone-900 text-amber-300 transition flex flex-col items-center gap-0.5'
                : 'relative py-2 px-1 rounded-xl text-stone-600 hover:bg-stone-200/70 transition flex flex-col items-center gap-0.5';
        }
        if (panel) panel.classList.toggle('hidden', !active);
    });
}

function renderGroupsList() {
    const box = document.getElementById('commGroupsList');
    if (!box) return;
    if (socialState.groups.length === 0) {
        box.innerHTML = `<p class="text-xs text-stone-400 text-center py-6">Group မရှိသေးပါ။</p>`;
        return;
    }
    box.innerHTML = socialState.groups.map(g => {
        const isActive = activeChat.type === 'group' && activeChat.id === g.id;
        return `
            <button type="button" onclick="openGroupChat('${escapeHtml(g.id)}')" class="w-full text-left p-2.5 rounded-2xl border transition flex items-center gap-2.5 ${isActive ? 'bg-amber-50 border-amber-300 shadow-xs' : 'bg-white hover:bg-stone-50 border-stone-200'}">
                <div class="w-10 h-10 rounded-xl bg-stone-900 text-amber-300 font-extrabold text-sm flex items-center justify-center shrink-0">#</div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-1">
                        <p class="text-xs font-extrabold text-stone-900 truncate">${escapeHtml(g.name)}</p>
                        <span class="text-[10px] font-bold text-stone-400 shrink-0">${g.memberCount} 👥</span>
                    </div>
                    <p class="text-[11px] text-stone-500 truncate mt-0.5">${escapeHtml(g.lastMessage || g.description || 'Tap to open group chat')}</p>
                </div>
            </button>
        `;
    }).join('');
}

function renderFriendsList() {
    const box = document.getElementById('commFriendsList');
    if (!box) return;
    if (socialState.friends.length === 0) {
        box.innerHTML = `<p class="text-xs text-stone-400 text-center py-6">သူငယ်ချင်း မရှိသေးပါ။ "Find" tab မှ သူငယ်ချင်း ထည့်သွင်းပါ။</p>`;
        return;
    }
    box.innerHTML = socialState.friends.map(f => {
        const isActive = activeChat.type === 'private' && activeChat.id === f.id;
        return `
            <div class="p-2.5 rounded-2xl border transition flex items-center justify-between gap-2 ${isActive ? 'bg-amber-50 border-amber-300 shadow-xs' : 'bg-white hover:bg-stone-50 border-stone-200'}">
                <button type="button" onclick="openPrivateChat('${escapeHtml(f.id)}')" class="flex items-center gap-2.5 min-w-0 flex-1 text-left">
                    <div class="relative shrink-0">
                        ${renderAvatarHtml(f, 'w-10 h-10')}
                        <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full border-2 border-white ${f.online ? 'bg-emerald-500' : 'bg-stone-300'}"></span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5">
                            <p class="text-xs font-extrabold text-stone-900 truncate">${escapeHtml(f.name)}</p>
                            ${f.unreadCount > 0 ? `<span class="px-1.5 py-0.2 rounded-full bg-rose-600 text-white text-[9px] font-bold">${f.unreadCount}</span>` : ''}
                        </div>
                        <p class="text-[10px] font-medium ${f.online ? 'text-emerald-600' : 'text-stone-400'}">${f.online ? '● Online' : 'Offline'}</p>
                    </div>
                </button>
                <button type="button" onclick="removeFriend('${escapeHtml(f.id)}', '${escapeHtml(f.name)}')" title="Unfriend" class="p-1.5 rounded-lg text-stone-400 hover:text-red-600 hover:bg-red-50 transition text-xs">✕</button>
            </div>
        `;
    }).join('');
}

function renderRequestsLists() {
    const inBox = document.getElementById('commIncomingList');
    const outBox = document.getElementById('commOutgoingList');
    if (inBox) {
        if (socialState.incomingRequests.length === 0) {
            inBox.innerHTML = `<p class="text-[11px] text-stone-400 italic">Request အသစ် မရှိပါ။</p>`;
        } else {
            inBox.innerHTML = socialState.incomingRequests.map(u => `
                <div class="p-2.5 rounded-2xl bg-amber-50/70 border border-amber-200 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        ${renderAvatarHtml(u, 'w-9 h-9')}
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-stone-900 truncate">${escapeHtml(u.name)}</p>
                            <p class="text-[10px] text-amber-800">Friend ဖြစ်ရန် တောင်းဆိုထားသည်</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                        <button type="button" onclick="respondFriend('${escapeHtml(u.id)}', 'accept')" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold">လက်ခံ</button>
                        <button type="button" onclick="respondFriend('${escapeHtml(u.id)}', 'reject')" class="px-2 py-1 rounded-lg bg-stone-200 hover:bg-red-100 text-stone-700 hover:text-red-700 text-[11px] font-bold">✕</button>
                    </div>
                </div>
            `).join('');
        }
    }
    if (outBox) {
        if (socialState.outgoingRequests.length === 0) {
            outBox.innerHTML = `<p class="text-[11px] text-stone-400 italic">ပို့ထားသော Request မရှိပါ။</p>`;
        } else {
            outBox.innerHTML = socialState.outgoingRequests.map(u => `
                <div class="p-2.5 rounded-2xl bg-stone-50 border border-stone-200 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        ${renderAvatarHtml(u, 'w-8 h-8')}
                        <p class="text-xs font-bold text-stone-800 truncate">${escapeHtml(u.name)}</p>
                    </div>
                    <button type="button" onclick="removeFriend('${escapeHtml(u.id)}')" class="px-2.5 py-1 rounded-lg bg-white border border-stone-300 text-stone-600 hover:text-red-600 text-[11px] font-bold">Cancel</button>
                </div>
            `).join('');
        }
    }
}

function renderDiscoverList() {
    const box = document.getElementById('commDiscoverList');
    if (!box) return;
    const q = (document.getElementById('commDiscoverSearch')?.value || '').trim().toLowerCase();
    const list = socialState.discoverUsers.filter(u => !q || u.name.toLowerCase().includes(q));
    if (list.length === 0) {
        box.innerHTML = `<p class="text-xs text-stone-400 text-center py-6">အသုံးပြုသူ မတွေ့ရှိပါ။</p>`;
        return;
    }
    box.innerHTML = list.map(u => {
        let actionHtml = '';
        if (u.relationStatus === 'friend') {
            actionHtml = `<button type="button" onclick="openPrivateChat('${escapeHtml(u.id)}')" class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">💬 Chat</button>`;
        } else if (u.relationStatus === 'pending_out') {
            actionHtml = `<span class="px-2.5 py-1 rounded-lg bg-stone-100 text-stone-500 text-[11px] font-bold">Pending</span>`;
        } else if (u.relationStatus === 'pending_in') {
            actionHtml = `<button type="button" onclick="respondFriend('${escapeHtml(u.id)}', 'accept')" class="px-2.5 py-1 rounded-lg bg-amber-600 text-white text-[11px] font-bold">Accept</button>`;
        } else {
            actionHtml = `<button type="button" onclick="sendFriendRequest('${escapeHtml(u.id)}')" class="px-2.5 py-1 rounded-lg bg-stone-900 hover:bg-black text-white text-[11px] font-bold">+ Add Friend</button>`;
        }
        return `
            <div class="p-2.5 rounded-2xl bg-white border border-stone-200 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="relative shrink-0">
                        ${renderAvatarHtml(u, 'w-9 h-9')}
                        <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full border-2 border-white ${u.online ? 'bg-emerald-500' : 'bg-stone-300'}"></span>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-extrabold text-stone-900 truncate">${escapeHtml(u.name)}</p>
                        <p class="text-[10px] text-stone-400">${u.role === 'admin' ? '👑 Shop Admin' : (u.online ? '● Online' : 'Member')}</p>
                    </div>
                </div>
                <div class="shrink-0">${actionHtml}</div>
            </div>
        `;
    }).join('');
}

function showMobileChatView() {
    if (window.innerWidth < 768) {
        document.getElementById('commSidebar').classList.add('hidden');
        document.getElementById('commChatArea').classList.remove('hidden');
        document.getElementById('commChatArea').classList.add('flex');
    }
}

function showMobileSidebar() {
    document.getElementById('commSidebar').classList.remove('hidden');
    if (window.innerWidth < 768) {
        document.getElementById('commChatArea').classList.add('hidden');
        document.getElementById('commChatArea').classList.remove('flex');
    }
}

async function openGroupChat(groupId) {
    const grp = socialState.groups.find(g => g.id === groupId);
    if (!grp) return;
    activeChat = { type: 'group', id: groupId, title: grp.name };
    lastMessageId = 0;

    document.getElementById('chatHeaderAvatar').innerHTML = '#';
    document.getElementById('chatHeaderTitle').innerText = grp.name;
    document.getElementById('chatHeaderSubtitle').innerText = `${grp.memberCount} Members • ${grp.description || 'Group Chat'}`;
    document.getElementById('chatInviteFriendBtn').classList.remove('hidden');

    renderGroupsList();
    renderFriendsList();
    showMobileChatView();
    updateAdminCmdBarVisibility();
    await loadActiveMessages(true);
}

async function openPrivateChat(friendId) {
    const fr = socialState.friends.find(f => f.id === friendId);
    if (!fr) return;
    activeChat = { type: 'private', id: friendId, title: fr.name };
    lastMessageId = 0;
    fr.unreadCount = 0;
    updateAdminCmdBarVisibility();

    document.getElementById('chatHeaderAvatar').innerHTML = renderAvatarHtml(fr, 'w-9 h-9');
    document.getElementById('chatHeaderTitle').innerText = fr.name;
    document.getElementById('chatHeaderSubtitle').innerText = fr.online ? '● Online • Private Chat' : 'Offline • Private Chat';
    document.getElementById('chatInviteFriendBtn').classList.add('hidden');

    renderGroupsList();
    renderFriendsList();
    showMobileChatView();
    updateAdminCmdBarVisibility();
    await loadActiveMessages(true);
}

async function loadActiveMessages(fullReset = false) {
    if (!activeChat.type || !activeChat.id) return;
    const feed = document.getElementById('commMessagesFeed');
    const action = activeChat.type === 'group' ? 'GET_GROUP_MESSAGES' : 'GET_PRIVATE_MESSAGES';
    const payload = activeChat.type === 'group'
        ? { groupId: activeChat.id, afterId: fullReset ? 0 : lastMessageId }
        : { friendId: activeChat.id, afterId: fullReset ? 0 : lastMessageId };

    const { data } = await socialApi(action, payload);
    if (!data || !data.ok) return;

    const msgs = data.messages || [];
    if (fullReset) {
        if (msgs.length === 0) {
            feed.innerHTML = `<div class="text-center text-xs text-stone-400 py-12">မက်ဆေ့ချ် မရှိသေးပါ။ နှုတ်ဆက်စကား စတင်ပေးပို့လိုက်ပါ 👋</div>`;
            return;
        }
        feed.innerHTML = '';
    }

    if (msgs.length > 0) {
        const wasAtBottom = (feed.scrollHeight - feed.scrollTop - feed.clientHeight) < 80;
        if (fullReset) feed.innerHTML = '';
        msgs.forEach(m => {
            if (m.id > lastMessageId) lastMessageId = m.id;
            const div = document.createElement('div');
            div.className = `flex gap-2 ${m.isMine ? 'justify-end' : 'justify-start'}`;
            const roleTag = (m.senderRole === 'admin') ? `<span class="ml-1 px-1.5 py-0.2 rounded bg-amber-100 text-amber-800 text-[9px] font-bold">Admin</span>` : '';
            const amAdmin = socialState.currentUser && (socialState.currentUser.role === 'admin' || socialState.currentUser.role === 'sale_admin');
            const adminBtns = (amAdmin && activeChat.type === 'group') ? `
                <button type="button" onclick="adminInlineDeleteMsg(${m.id})" title="Delete message" class="text-[10px] text-stone-400 hover:text-red-600 ml-1">🗑️</button>
                ${!m.isMine ? `
                    <button type="button" onclick="adminInlineMuteUser('${escapeHtml(m.senderId)}', '${escapeHtml(m.senderName)}')" title="Mute user" class="text-[10px] text-stone-400 hover:text-orange-600 ml-0.5">🔇</button>
                    <button type="button" onclick="adminInlineKickUser('${escapeHtml(m.senderId)}', '${escapeHtml(m.senderName)}')" title="Kick from group" class="text-[10px] text-stone-400 hover:text-amber-700 ml-0.5">👢</button>
                    <button type="button" onclick="adminInlineBanUser('${escapeHtml(m.senderId)}', '${escapeHtml(m.senderName)}')" title="Ban user" class="text-[10px] text-stone-400 hover:text-red-600 ml-0.5">🚫</button>
                ` : ''}
            ` : '';
            const reportBtn = !m.isMine ? `<button type="button" onclick="reportMessagePrompt('${escapeHtml(m.senderId)}', ${m.id}, '${escapeHtml(m.message.slice(0, 120))}')" title="Report rude message" class="text-[10px] text-stone-400 hover:text-rose-600 ml-1.5">🚩</button>` : '';

            div.innerHTML = m.isMine ? `
                <div class="max-w-[78%] bg-stone-900 text-white rounded-2xl rounded-br-none px-3.5 py-2.5 shadow-xs text-xs sm:text-sm">
                    <p class="whitespace-pre-wrap break-words">${escapeHtml(m.message)}</p>
                    <div class="flex items-center justify-end gap-1 mt-1">
                        <span class="text-[9px] text-stone-400">${escapeHtml(formatMsgTime(m.createdAt))}</span>
                        ${adminBtns}
                    </div>
                </div>
            ` : `
                ${renderAvatarHtml({ name: m.senderName, avatar: m.senderAvatar }, 'w-8 h-8 mt-0.5')}
                <div class="max-w-[78%] bg-white border border-stone-200 text-stone-800 rounded-2xl rounded-bl-none px-3.5 py-2.5 shadow-xs text-xs sm:text-sm">
                    <p class="text-[11px] font-extrabold text-amber-800 mb-0.5">${escapeHtml(m.senderName)}${roleTag}</p>
                    <p class="whitespace-pre-wrap break-words">${escapeHtml(m.message)}</p>
                    <div class="flex items-center gap-1 mt-1">
                        <span class="text-[9px] text-stone-400">${escapeHtml(formatMsgTime(m.createdAt))}</span>
                        ${reportBtn}${adminBtns}
                    </div>
                </div>
            `;
            feed.appendChild(div);
        });
        if (fullReset || wasAtBottom) {
            feed.scrollTop = feed.scrollHeight;
        }
    }
}

async function handleSendMessage(e) {
    e.preventDefault();
    const input = document.getElementById('commMessageInput');
    const text = input.value.trim();
    if (!text || !activeChat.type || !activeChat.id) return;
    input.value = '';

    const action = activeChat.type === 'group' ? 'SEND_GROUP_MESSAGE' : 'SEND_PRIVATE_MESSAGE';
    const payload = activeChat.type === 'group'
        ? { groupId: activeChat.id, message: text }
        : { friendId: activeChat.id, message: text };

    const { data } = await socialApi(action, payload);
    if (!data || !data.ok) {
        alert((data && data.error) || 'မက်ဆေ့ချ် ပို့မှု မအောင်မြင်ပါ');
        input.value = text;
        return;
    }

    const feed = document.getElementById('commMessagesFeed');
    if (data.commandResult) {
        if (data.reloadFull) {
            await loadActiveMessages(true);
        } else {
            await loadActiveMessages(false);
        }
        if (data.ephemeralNotice && feed) {
            const noticeEl = document.createElement('div');
            noticeEl.className = 'mx-auto max-w-lg bg-amber-50 border border-amber-200 text-amber-950 rounded-2xl px-4 py-2.5 text-xs whitespace-pre-wrap shadow-2xs';
            noticeEl.textContent = data.ephemeralNotice;
            feed.appendChild(noticeEl);
        }
        if (data.refreshBootstrap) {
            const bRes = await socialApi('GET_BOOTSTRAP');
            if (bRes.data && bRes.data.ok) applyBootstrap(bRes.data);
        }
    } else {
        await loadActiveMessages(false);
    }
    if (feed) feed.scrollTop = feed.scrollHeight;
}

function updateAdminCmdBarVisibility() {
    const bar = document.getElementById('commAdminCmdBar');
    if (!bar) return;
    const amAdmin = socialState.currentUser && (socialState.currentUser.role === 'admin' || socialState.currentUser.role === 'sale_admin');
    bar.classList.toggle('hidden', !(amAdmin && activeChat.type === 'group'));
}

function insertAdminCmd(cmdText, autoSend = false) {
    const input = document.getElementById('commMessageInput');
    if (!input) return;
    input.value = cmdText;
    input.focus();
    if (autoSend) {
        const form = input.closest('form');
        if (form) form.requestSubmit();
    }
}

function appendEmoji(em) {
    const input = document.getElementById('commMessageInput');
    if (!input) return;
    input.value += em;
    input.focus();
}

async function sendFriendRequest(targetUserId) {
    const { data } = await socialApi('SEND_FRIEND_REQUEST', { targetUserId });
    if (data && data.ok && data.bootstrap) applyBootstrap(data.bootstrap);
}

async function respondFriend(targetUserId, decision) {
    const { data } = await socialApi('RESPOND_FRIEND_REQUEST', { targetUserId, decision });
    if (data && data.ok && data.bootstrap) applyBootstrap(data.bootstrap);
}

async function removeFriend(targetUserId, name = '') {
    const msg = name ? `"${name}" ကို Friend စာရင်းမှ ဖယ်ရှားမည်လား?` : 'Request ကို ပယ်ဖျက်မည်လား?';
    if (!confirm(msg)) return;
    const { data } = await socialApi('REMOVE_FRIEND', { targetUserId });
    if (data && data.ok && data.bootstrap) {
        if (activeChat.type === 'private' && activeChat.id === targetUserId) {
            activeChat = { type: null, id: null, title: '' };
        }
        applyBootstrap(data.bootstrap);
    }
}

function openCreateGroupModal() {
    const listEl = document.getElementById('newGroupFriendsChecklist');
    if (listEl) {
        if (socialState.friends.length === 0) {
            listEl.innerHTML = `<p class="text-[11px] text-stone-400 italic">သူငယ်ချင်း မရှိသေးပါ (Group ဖန်တီးပြီးမှလည်း ဖိတ်ခေါ်နိုင်ပါသည်)</p>`;
        } else {
            listEl.innerHTML = socialState.friends.map(f => `
                <label class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-white cursor-pointer">
                    <input type="checkbox" value="${escapeHtml(f.id)}" class="new-group-member-cb accent-amber-600 rounded">
                    <span class="font-bold text-stone-800">${escapeHtml(f.name)}</span>
                </label>
            `).join('');
        }
    }
    document.getElementById('newGroupName').value = '';
    document.getElementById('newGroupDesc').value = '';
    document.getElementById('createGroupModal').classList.remove('hidden');
}

function closeCreateGroupModal() {
    document.getElementById('createGroupModal').classList.add('hidden');
}

async function handleCreateGroup(e) {
    e.preventDefault();
    const name = document.getElementById('newGroupName').value.trim();
    const description = document.getElementById('newGroupDesc').value.trim();
    const memberIds = Array.from(document.querySelectorAll('.new-group-member-cb:checked')).map(el => el.value);
    const { data } = await socialApi('CREATE_GROUP', { name, description, memberIds });
    if (!data || !data.ok) {
        alert((data && data.error) || 'Group ဖန်တီးမှု မအောင်မြင်ပါ');
        return;
    }
    closeCreateGroupModal();
    if (data.bootstrap) applyBootstrap(data.bootstrap);
    if (data.groupId) openGroupChat(data.groupId);
}

function openInviteModal() {
    const listEl = document.getElementById('inviteFriendsList');
    if (listEl) {
        if (socialState.friends.length === 0) {
            listEl.innerHTML = `<p class="text-stone-400 italic text-center py-4">ဖိတ်ခေါ်ရန် သူငယ်ချင်း မရှိသေးပါ။</p>`;
        } else {
            listEl.innerHTML = socialState.friends.map(f => `
                <div class="flex items-center justify-between p-2 rounded-xl bg-stone-50 border border-stone-200">
                    <div class="flex items-center gap-2 min-w-0">
                        ${renderAvatarHtml(f, 'w-8 h-8')}
                        <span class="font-bold text-stone-900 truncate">${escapeHtml(f.name)}</span>
                    </div>
                    <button type="button" onclick="inviteFriendToActiveGroup('${escapeHtml(f.id)}', this)" class="px-2.5 py-1 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold">Invite</button>
                </div>
            `).join('');
        }
    }
    document.getElementById('inviteGroupModal').classList.remove('hidden');
}

function closeInviteModal() {
    document.getElementById('inviteGroupModal').classList.add('hidden');
}

async function inviteFriendToActiveGroup(targetUserId, btnEl) {
    if (activeChat.type !== 'group' || !activeChat.id) return;
    const { data } = await socialApi('INVITE_TO_GROUP', { groupId: activeChat.id, targetUserId });
    if (data && data.ok) {
        if (btnEl) {
            btnEl.innerText = 'Invited ✓';
            btnEl.disabled = true;
            btnEl.className = 'px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-700 font-bold';
        }
        if (data.bootstrap) applyBootstrap(data.bootstrap);
    } else {
        alert((data && data.error) || 'Failed to invite');
    }
}

async function reportMessagePrompt(targetUserId, messageId, preview) {
    const reason = prompt('တိုင်ကြားလိုသည့် အကြောင်းပြချက် ထည့်ပါ (ဥပမာ - ရိုင်းစိုင်းသော စကားလုံး / Spam):', 'ရိုင်းစိုင်းသော အပြုအမူ / စကားလုံး');
    if (reason === null) return;
    const { data } = await socialApi('REPORT_USER', {
        targetUserId,
        messageType: activeChat.type || 'group',
        messageId,
        messagePreview: preview,
        reason: reason.trim() || 'ရိုင်းစိုင်းသော စကားလုံး'
    });
    if (data && data.ok) {
        alert('Admin ထံသို့ တိုင်ကြားပြီးပါပြီ။ ကျေးဇူးတင်ပါသည် 🙏');
    } else {
        alert((data && data.error) || 'Report failed');
    }
}

async function adminInlineDeleteMsg(messageId) {
    if (!confirm('ဤမက်ဆေ့ချ်ကို ဖျက်မည်လား?')) return;
    const { data } = await socialApi('ADMIN_DELETE_GROUP_MESSAGE', { messageId });
    if (data && data.ok) await loadActiveMessages(true);
}

async function adminInlineBanUser(targetUserId, name) {
    const reason = prompt(`"${name}" ကို Community မှ ထုတ်ပယ် (Ban) မည့် အကြောင်းပြချက်:`, 'ရိုင်းစိုင်းသော အပြုအမူ');
    if (reason === null) return;
    const deleteMessages = confirm('ထိုသူ ပို့ထားသော Group Chat မက်ဆေ့ချ်များကိုပါ ဖျက်မည်လား?');
    const { data } = await socialApi('ADMIN_BAN_USER', { targetUserId, ban: true, reason, deleteMessages });
    if (data && data.ok) {
        await initCommunity();
    } else {
        alert((data && data.error) || 'Ban failed');
    }
}

async function adminInlineMuteUser(targetUserId, name) {
    const hrsStr = prompt(`"${name}" ကို စကားပြောခွင့် ပိတ် (Mute) မည့် နာရီ (0 ထည့်ပါက Mute ပြန်ဖွင့်မည်):`, '24');
    if (hrsStr === null) return;
    const durationHours = Math.max(0, parseInt(hrsStr, 10) || 0);
    const { data } = await socialApi('ADMIN_MUTE_USER', { targetUserId, durationHours });
    if (data && data.ok) {
        alert(durationHours > 0 ? `"${name}" ကို ${durationHours} နာရီ Mute လိုက်ပါပြီ 🔇` : `"${name}" ကို Mute ပြန်ဖွင့်ပေးပြီးပါပြီ 🔊`);
    } else {
        alert((data && data.error) || 'Mute failed');
    }
}

async function adminInlineKickUser(targetUserId, name) {
    if (activeChat.type !== 'group' || !activeChat.id) return;
    if (!confirm(`"${name}" ကို ဤ Group မှ ထုတ်ပယ် (Kick) မည်လား?`)) return;
    const { data } = await socialApi('ADMIN_KICK_FROM_GROUP', { groupId: activeChat.id, targetUserId });
    if (data && data.ok) {
        alert(`"${name}" ကို Group မှ ထုတ်ပယ်ပြီးပါပြီ 👢`);
        const bRes = await socialApi('GET_BOOTSTRAP');
        if (bRes.data && bRes.data.ok) applyBootstrap(bRes.data);
    } else {
        alert((data && data.error) || 'Kick failed');
    }
}

async function initCommunity() {
    try {
        const { status, data } = await socialApi('GET_BOOTSTRAP');
        if (status === 401 || (data && data.authRequired)) {
            commInitialAuthChecked = true;
            showAuthGate();
            if (window.fbAuthStatusResponse && window.fbAuthStatusResponse.status === 'connected' && window.fbAuthStatusResponse.authResponse) {
                window.onFbConnected(window.fbAuthStatusResponse, false);
            }
            return;
        }
        commInitialAuthChecked = true;
        if (status === 403 && data && (data.banned || data.communityDisabled)) {
            document.getElementById('communityAuthGate').classList.add('hidden');
            document.getElementById('communityWorkspace').classList.add('hidden');
            document.getElementById('headerLogoutBtn').classList.remove('hidden');
            const notice = document.createElement('div');
            notice.className = 'max-w-md mx-auto my-12 bg-white rounded-3xl border border-red-200 shadow-xl p-6 text-center space-y-3';
            notice.innerHTML = `
                <div class="text-3xl">${data.banned ? '🚫' : '🔒'}</div>
                <h2 class="text-base font-extrabold text-red-700">${escapeHtml(data.error || 'Access Restricted')}</h2>
                ${data.banReason ? `<p class="text-xs text-stone-600 bg-red-50 p-3 rounded-xl border border-red-100">${escapeHtml(data.banReason)}</p>` : ''}
                <a href="index.php" class="inline-block px-5 py-2.5 rounded-xl bg-stone-900 text-white text-xs font-bold">ဆိုင်သို့ ပြန်သွားမည်</a>
            `;
            document.body.appendChild(notice);
            return;
        }
        if (data && data.ok) {
            showWorkspace();
            applyBootstrap(data);
            if (!activeChat.id && socialState.groups.length > 0) {
                await openGroupChat(socialState.groups[0].id);
            }
            if (messagePollTimer) clearInterval(messagePollTimer);
            if (bootstrapPollTimer) clearInterval(bootstrapPollTimer);
            messagePollTimer = setInterval(() => loadActiveMessages(false), 4000);
            bootstrapPollTimer = setInterval(async () => {
                const res = await socialApi('GET_BOOTSTRAP');
                if (res.data && res.data.ok) applyBootstrap(res.data);
            }, 15000);
        }
    } catch (err) {
        console.error('Community init failed:', err);
    } finally {
        if (window.lucide) lucide.createIcons();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) lucide.createIcons();
    initCommunity();
});
