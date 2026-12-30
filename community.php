<?php
require_once __DIR__ . '/config/db.php';
$shopName = 'Pont Pont Community';
$shopLogo = 'assets/images/pontpont_logo.jpg';
$fbAppIdComm = '1008552955061918';
$fbConfigIdComm = '';
try {
    $pdo = getDb();
    $st = $pdo->query("SELECT `key`, `value` FROM settings WHERE `key` IN ('shop_name', 'shop_logo', 'facebook_app_id', 'facebook_login_config_id')");
    while ($r = $st->fetch()) {
        if ($r['key'] === 'shop_name' && trim($r['value']) !== '') $shopName = trim($r['value']) . ' • Community';
        if ($r['key'] === 'shop_logo' && trim($r['value']) !== '') $shopLogo = trim($r['value']);
        if ($r['key'] === 'facebook_app_id' && preg_match('/^\d+$/', trim($r['value']))) $fbAppIdComm = trim($r['value']);
        if ($r['key'] === 'facebook_login_config_id' && preg_match('/^\d+$/', trim($r['value']))) $fbConfigIdComm = trim($r['value']);
    }
} catch (\Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($shopName); ?> | Group &amp; Private Chat</title>
    <link rel="icon" href="<?php echo htmlspecialchars($shopLogo); ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="bg-stone-100 text-stone-900 min-h-screen flex flex-col">

    <!-- Facebook JavaScript SDK -->
    <div id="fb-root"></div>
    <script>
      window.PONTPONT_FB_CONFIG_ID = '<?php echo htmlspecialchars($fbConfigIdComm, ENT_QUOTES, 'UTF-8'); ?>';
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
          appId      : '<?php echo htmlspecialchars($fbAppIdComm, ENT_QUOTES, 'UTF-8'); ?>',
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

    <!-- Top Navigation -->
    <header class="bg-stone-950 text-white border-b border-amber-500/30 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 h-14 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <a href="index.php" class="flex items-center gap-2.5 min-w-0 group">
                    <img src="<?php echo htmlspecialchars($shopLogo); ?>" alt="Logo" class="w-8 h-8 rounded-xl object-cover border border-amber-400/50 shrink-0">
                    <div class="min-w-0">
                        <h1 class="text-sm font-extrabold text-amber-300 truncate group-hover:text-amber-200 transition">Pont Pont Community</h1>
                        <p class="text-[10px] text-stone-400 truncate">Group Chat • Friends • Private Chat</p>
                    </div>
                </a>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="index.php" class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold text-white transition inline-flex items-center gap-1.5">
                    <i data-lucide="shopping-bag" class="w-3.5 h-3.5 text-amber-300"></i>
                    <span>ဆိုင်သို့ပြန်ရန်</span>
                </a>
                <a id="headerProfileLink" href="profile.php" class="hidden px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-xs font-bold text-white transition inline-flex items-center gap-1.5">
                    <i data-lucide="user" class="w-3.5 h-3.5"></i>
                    <span id="headerUserName">Profile</span>
                </a>
                <button id="headerLogoutBtn" type="button" onclick="handleCommunityLogout()" class="hidden px-2.5 py-1.5 rounded-xl bg-red-600/20 hover:bg-red-600 text-red-200 hover:text-white text-xs font-bold transition">
                    ထွက်မည်
                </button>
            </div>
        </div>
    </header>

    <!-- Auth Gate (Shown when not logged in) -->
    <main id="communityAuthGate" class="hidden flex-1 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-xl border border-stone-200 p-6 sm:p-8 space-y-5">
            <div class="text-center space-y-2">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-gradient-to-tr from-amber-600 to-rose-600 text-white flex items-center justify-center shadow-lg">
                    <i data-lucide="users" class="w-7 h-7"></i>
                </div>
                <h2 class="text-xl font-extrabold text-stone-900">Pont Pont Social Community</h2>
                <p class="text-xs text-stone-500 leading-relaxed">
                    အကောင့်ဖွင့်ပြီး အခြား Customer များနှင့် Friend ဖြစ်ခွင့်၊ Group Chat နှင့် Private Chat များ ပြောဆိုနိုင်ပါသည်။
                </p>
            </div>

            <div class="flex bg-stone-100 p-1 rounded-xl text-xs font-bold">
                <button type="button" id="commTabLogin" onclick="switchCommAuthTab('login')" class="flex-1 py-2 rounded-lg bg-white text-stone-900 shadow-xs transition">အကောင့်ဝင်ရန်</button>
                <button type="button" id="commTabRegister" onclick="switchCommAuthTab('register')" class="flex-1 py-2 rounded-lg text-stone-500 hover:text-stone-900 transition">အကောင့်သစ်ဖွင့်ရန်</button>
            </div>

            <div class="space-y-3">
                <button type="button" id="commFbLoginBtn" onclick="handleCommFacebookLogin()" class="w-full bg-[#1877F2] hover:bg-[#166FE5] text-white font-bold py-3 px-4 rounded-xl text-sm transition shadow-md flex items-center justify-center gap-2.5 cursor-pointer">
                    <svg class="w-5 h-5 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                    <span id="commFbLoginBtnText">Facebook ဖြင့် အကောင့်ဝင်မည်</span>
                </button>
                <div class="flex justify-center">
                    <?php if ($fbConfigIdComm !== ''): ?>
                    <fb:login-button
                      config_id="<?php echo htmlspecialchars($fbConfigIdComm, ENT_QUOTES, 'UTF-8'); ?>"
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
                <div class="relative flex items-center justify-center">
                    <div class="border-t border-stone-200 w-full"></div>
                    <span class="bg-white px-3 text-[11px] font-semibold text-stone-400 whitespace-nowrap">သို့မဟုတ် အီးမေးလ် / ဖုန်းဖြင့်</span>
                    <div class="border-t border-stone-200 w-full"></div>
                </div>
            </div>

            <form id="commLoginForm" onsubmit="handleCommLogin(event)" class="space-y-3.5">
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">အီးမေးလ် သို့မဟုတ် ဖုန်းနံပါတ် (Email / Phone)</label>
                    <input type="text" id="commLoginEmail" required autocomplete="username" placeholder="name@gmail.com / 09xxxxxxxxx" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">စကားဝှက် (Password)</label>
                    <input type="password" id="commLoginPassword" required placeholder="••••••••" class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <button type="submit" class="w-full bg-amber-600 hover:bg-amber-700 text-white font-bold py-3 rounded-xl text-sm transition shadow-md">
                    Community သို့ ဝင်မည်
                </button>
            </form>

            <form id="commRegisterForm" onsubmit="handleCommRegister(event)" class="space-y-3 hidden">
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">အမည် (Full Name) *</label>
                    <input type="text" id="commRegName" required placeholder="မပုံ့ပုံ့" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">အီးမေးလ် (Email - မထည့်လည်းရပါသည်)</label>
                    <input type="email" id="commRegEmail" placeholder="name@gmail.com (Optional)" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">ဖုန်းနံပါတ် *</label>
                    <input type="text" id="commRegPhone" required placeholder="09-xxxxxxxxx" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1">စကားဝှက် (Password) *</label>
                    <input type="password" id="commRegPassword" required minlength="6" placeholder="အနည်းဆုံး ၆ လုံး" class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <button type="submit" class="w-full bg-stone-900 hover:bg-black text-white font-bold py-3 rounded-xl text-sm transition shadow-md">
                    အကောင့်သစ်ဖွင့်ပြီး ဝင်မည်
                </button>
            </form>
        </div>
    </main>

    <!-- Main Social Workspace (Shown when logged in) -->
    <main id="communityWorkspace" class="hidden flex-1 max-w-7xl w-full mx-auto p-2 sm:p-4 flex flex-col md:flex-row gap-3 sm:gap-4 h-[calc(100vh-3.5rem)]">

        <!-- Left Sidebar: Groups, Friends, Requests, Discover -->
        <aside id="commSidebar" class="w-full md:w-80 lg:w-96 bg-white rounded-3xl border border-stone-200 shadow-sm flex flex-col overflow-hidden h-full">
            <!-- Sidebar Tabs -->
            <div class="p-2 bg-stone-50 border-b border-stone-200 grid grid-cols-4 gap-1 text-[11px] font-extrabold">
                <button type="button" onclick="switchSidebarTab('groups')" id="sideTabGroups" class="py-2 px-1 rounded-xl bg-stone-900 text-amber-300 transition flex flex-col items-center gap-0.5">
                    <i data-lucide="messages-square" class="w-4 h-4"></i>
                    <span>Groups</span>
                </button>
                <button type="button" onclick="switchSidebarTab('friends')" id="sideTabFriends" class="relative py-2 px-1 rounded-xl text-stone-600 hover:bg-stone-200/70 transition flex flex-col items-center gap-0.5">
                    <i data-lucide="user-check" class="w-4 h-4"></i>
                    <span>Friends</span>
                    <span id="friendsUnreadBadge" class="hidden absolute top-1 right-2 px-1.5 py-0.2 bg-rose-600 text-white text-[9px] rounded-full">0</span>
                </button>
                <button type="button" onclick="switchSidebarTab('requests')" id="sideTabRequests" class="relative py-2 px-1 rounded-xl text-stone-600 hover:bg-stone-200/70 transition flex flex-col items-center gap-0.5">
                    <i data-lucide="bell" class="w-4 h-4"></i>
                    <span>Requests</span>
                    <span id="requestsCountBadge" class="hidden absolute top-1 right-2 px-1.5 py-0.2 bg-amber-600 text-white text-[9px] rounded-full">0</span>
                </button>
                <button type="button" onclick="switchSidebarTab('discover')" id="sideTabDiscover" class="py-2 px-1 rounded-xl text-stone-600 hover:bg-stone-200/70 transition flex flex-col items-center gap-0.5">
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                    <span>Find</span>
                </button>
            </div>

            <!-- Panel: Groups -->
            <div id="sidePanelGroups" class="flex-1 flex flex-col overflow-hidden">
                <div class="p-3 border-b border-stone-100 flex items-center justify-between">
                    <span class="text-xs font-extrabold text-stone-700">Group Chats</span>
                    <button type="button" onclick="openCreateGroupModal()" class="px-2.5 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-bold flex items-center gap-1 transition shadow-xs">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i> Group အသစ်
                    </button>
                </div>
                <div id="commGroupsList" class="flex-1 overflow-y-auto p-2.5 space-y-2"></div>
            </div>

            <!-- Panel: Friends -->
            <div id="sidePanelFriends" class="hidden flex-1 flex flex-col overflow-hidden">
                <div class="p-3 border-b border-stone-100 flex items-center justify-between">
                    <span class="text-xs font-extrabold text-stone-700">သူငယ်ချင်းများ (Private Chat)</span>
                    <button type="button" onclick="switchSidebarTab('discover')" class="text-[11px] font-bold text-amber-700 hover:underline">+ သူငယ်ချင်းရှာမည်</button>
                </div>
                <div id="commFriendsList" class="flex-1 overflow-y-auto p-2.5 space-y-2"></div>
            </div>

            <!-- Panel: Requests -->
            <div id="sidePanelRequests" class="hidden flex-1 overflow-y-auto p-3 space-y-4">
                <div>
                    <h4 class="text-[11px] font-extrabold text-stone-500 uppercase tracking-wider mb-2">ဝင်လာသော Friend Requests</h4>
                    <div id="commIncomingList" class="space-y-2"></div>
                </div>
                <div class="pt-3 border-t border-stone-100">
                    <h4 class="text-[11px] font-extrabold text-stone-500 uppercase tracking-wider mb-2">ပို့ထားသော Requests (Pending)</h4>
                    <div id="commOutgoingList" class="space-y-2"></div>
                </div>
            </div>

            <!-- Panel: Discover Members -->
            <div id="sidePanelDiscover" class="hidden flex-1 flex flex-col overflow-hidden">
                <div class="p-3 border-b border-stone-100">
                    <input type="text" id="commDiscoverSearch" oninput="renderDiscoverList()" placeholder="အမည်ဖြင့် ရှာဖွေရန်..." class="w-full px-3 py-2 rounded-xl border border-stone-300 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div id="commDiscoverList" class="flex-1 overflow-y-auto p-2.5 space-y-2"></div>
            </div>
        </aside>

        <!-- Right Chat Area -->
        <section id="commChatArea" class="hidden md:flex flex-1 bg-white rounded-3xl border border-stone-200 shadow-sm flex-col overflow-hidden h-full">
            <!-- Chat Header -->
            <div class="px-4 py-3 bg-gradient-to-r from-stone-900 via-stone-800 to-amber-950 text-white flex items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <button type="button" onclick="showMobileSidebar()" class="md:hidden p-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    </button>
                    <div id="chatHeaderAvatar" class="w-9 h-9 rounded-xl bg-amber-500/20 border border-amber-400/40 flex items-center justify-center text-amber-300 font-extrabold text-sm shrink-0">
                        #
                    </div>
                    <div class="min-w-0">
                        <h3 id="chatHeaderTitle" class="text-sm font-extrabold truncate">Group Chat</h3>
                        <p id="chatHeaderSubtitle" class="text-[11px] text-amber-200/80 truncate">Select a group or friend to start chatting</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button id="chatInviteFriendBtn" type="button" onclick="openInviteModal()" class="hidden px-2.5 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-bold flex items-center gap-1 transition">
                        <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                        <span class="hidden sm:inline">Invite Friend</span>
                    </button>
                </div>
            </div>

            <!-- Messages Feed -->
            <div id="commMessagesFeed" class="flex-1 overflow-y-auto p-3 sm:p-4 space-y-3 bg-stone-50/70">
                <div class="text-center text-xs text-stone-400 py-12">Group သို့မဟုတ် Friend တစ်ဦးကို ရွေးချယ်ပြီး စကားပြောနိုင်ပါသည်။</div>
            </div>

            <!-- Quick Emoji + Input -->
            <div class="border-t border-stone-200 bg-white p-2.5 sm:p-3 space-y-2 shrink-0">
                <div id="commAdminCmdBar" class="hidden flex items-center gap-1.5 overflow-x-auto hide-scrollbar text-[11px] pb-1 border-b border-stone-100">
                    <span class="font-extrabold text-amber-700 shrink-0">🛡️ Admin Cmds:</span>
                    <button type="button" onclick="insertAdminCmd('/help', true)" class="px-2 py-0.5 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-mono font-bold shrink-0">/help</button>
                    <button type="button" onclick="insertAdminCmd('/ban ')" class="px-2 py-0.5 rounded-md bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-mono font-bold shrink-0">/ban</button>
                    <button type="button" onclick="insertAdminCmd('/unban ')" class="px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-mono font-bold shrink-0">/unban</button>
                    <button type="button" onclick="insertAdminCmd('/mute ')" class="px-2 py-0.5 rounded-md bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 font-mono font-bold shrink-0">/mute</button>
                    <button type="button" onclick="insertAdminCmd('/unmute ')" class="px-2 py-0.5 rounded-md bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 font-mono font-bold shrink-0">/unmute</button>
                    <button type="button" onclick="insertAdminCmd('/kick ')" class="px-2 py-0.5 rounded-md bg-stone-100 hover:bg-stone-200 text-stone-700 border border-stone-200 font-mono font-bold shrink-0">/kick</button>
                    <button type="button" onclick="insertAdminCmd('/clear 10')" class="px-2 py-0.5 rounded-md bg-stone-100 hover:bg-stone-200 text-stone-700 border border-stone-200 font-mono font-bold shrink-0">/clear</button>
                </div>
                <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar text-sm">
                    <button type="button" onclick="appendEmoji('👋')" class="px-2 py-0.5 rounded-lg bg-stone-100 hover:bg-amber-100 transition">👋</button>
                    <button type="button" onclick="appendEmoji('👜')" class="px-2 py-0.5 rounded-lg bg-stone-100 hover:bg-amber-100 transition">👜</button>
                    <button type="button" onclick="appendEmoji('❤️')" class="px-2 py-0.5 rounded-lg bg-stone-100 hover:bg-amber-100 transition">❤️</button>
                    <button type="button" onclick="appendEmoji('👍')" class="px-2 py-0.5 rounded-lg bg-stone-100 hover:bg-amber-100 transition">👍</button>
                    <button type="button" onclick="appendEmoji('✨')" class="px-2 py-0.5 rounded-lg bg-stone-100 hover:bg-amber-100 transition">✨</button>
                    <button type="button" onclick="appendEmoji('😊')" class="px-2 py-0.5 rounded-lg bg-stone-100 hover:bg-amber-100 transition">😊</button>
                </div>
                <form onsubmit="handleSendMessage(event)" class="flex items-center gap-2">
                    <input type="text" id="commMessageInput" maxlength="1000" placeholder="မက်ဆေ့ချ် ရေးသားပါ..." class="flex-1 px-3.5 py-2.5 rounded-xl border border-stone-300 bg-stone-50 focus:bg-white text-xs sm:text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs sm:text-sm font-bold shadow-sm transition flex items-center gap-1.5">
                        <i data-lucide="send" class="w-4 h-4"></i>
                        <span>ပို့မည်</span>
                    </button>
                </form>
            </div>
        </section>
    </main>

    <!-- Create Group Modal -->
    <div id="createGroupModal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl border border-stone-200 p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between border-b pb-3">
                <h3 class="text-sm font-extrabold text-stone-900">Group Chat အသစ် ဖန်တီးမည်</h3>
                <button type="button" onclick="closeCreateGroupModal()" class="p-1 rounded-full hover:bg-stone-100 text-stone-500">✕</button>
            </div>
            <form onsubmit="handleCreateGroup(event)" class="space-y-3 text-xs">
                <div>
                    <label class="block font-bold mb-1">Group အမည် *</label>
                    <input type="text" id="newGroupName" required maxlength="100" placeholder="ဥပမာ - Yangon Bag Lovers" class="w-full px-3 py-2 rounded-xl border border-stone-300">
                </div>
                <div>
                    <label class="block font-bold mb-1">အကြောင်းအရာ (Optional)</label>
                    <input type="text" id="newGroupDesc" maxlength="250" placeholder="Group အကြောင်း အတိုချုပ်..." class="w-full px-3 py-2 rounded-xl border border-stone-300">
                </div>
                <div>
                    <label class="block font-bold mb-1">သူငယ်ချင်းများ ထည့်သွင်းရန်</label>
                    <div id="newGroupFriendsChecklist" class="max-h-40 overflow-y-auto space-y-1.5 p-2 bg-stone-50 rounded-xl border border-stone-200"></div>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold shadow-md transition">
                    Group ဖန်တီးမည်
                </button>
            </form>
        </div>
    </div>

    <!-- Invite Friend to Group Modal -->
    <div id="inviteGroupModal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-sm rounded-3xl shadow-2xl border border-stone-200 p-5 space-y-4">
            <div class="flex items-center justify-between border-b pb-3">
                <h3 class="text-sm font-extrabold text-stone-900">Group ထဲ သူငယ်ချင်း ဖိတ်ခေါ်မည်</h3>
                <button type="button" onclick="closeInviteModal()" class="p-1 rounded-full hover:bg-stone-100 text-stone-500">✕</button>
            </div>
            <div id="inviteFriendsList" class="max-h-60 overflow-y-auto space-y-2 text-xs"></div>
        </div>
    </div>

    <script src="assets/js/community.js?v=<?php echo filemtime(__DIR__ . '/assets/js/community.js'); ?>"></script>
</body>
</html>
