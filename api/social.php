<?php
/**
 * Pont Pont Social Network API
 * Friends, Group Chat, Private Chat (registered accounts only)
 */

error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
ini_set('display_errors', 0);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_helper.php';

applyApiCorsAndHeaders();

$pdo = getDb();
$sessionUser = getAuthenticatedUser($pdo);

$rawBody = file_get_contents('php://input');
$body = json_decode($rawBody, true);
if (!is_array($body)) {
    $body = [];
}
$action = strtoupper(trim((string)($_GET['action'] ?? ($body['action'] ?? 'GET_BOOTSTRAP'))));

if (!$sessionUser) {
    http_response_code(401);
    echo json_encode([
        'ok' => false,
        'authRequired' => true,
        'error' => 'Social Network ကို အသုံးပြုရန် အကောင့်ဝင်ပေးပါ။'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$meId = (string)$sessionUser['id'];
$isAdmin = in_array((string)($sessionUser['role'] ?? ''), ['admin', 'sale_admin'], true);
$nowIso = gmdate('c');

// Load community settings
$commSettings = [
    'community_enabled' => '1',
    'community_allow_create_group' => '1',
    'community_blocked_words' => '',
];
try {
    $csStmt = $pdo->query("SELECT `key`, `value` FROM settings WHERE `key` IN ('community_enabled', 'community_allow_create_group', 'community_blocked_words')");
    while ($csRow = $csStmt->fetch()) {
        $commSettings[$csRow['key']] = (string)$csRow['value'];
    }
} catch (\Throwable $e) {}

if ($commSettings['community_enabled'] === '0' && !$isAdmin && strpos($action, 'ADMIN_') !== 0) {
    http_response_code(403);
    echo json_encode([
        'ok' => false,
        'communityDisabled' => true,
        'error' => 'Community Social Network ကို Admin မှ ယာယီ ပိတ်ထားပါသည်။'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!empty($sessionUser['isBanned']) && !$isAdmin) {
    http_response_code(403);
    echo json_encode([
        'ok' => false,
        'banned' => true,
        'banReason' => (string)($sessionUser['banReason'] ?? 'စည်းကမ်းချိုးဖောက်မှုကြောင့် ထုတ်ပယ်ထားပါသည်။'),
        'error' => 'သင့်အကောင့်ကို Community မှ ထုတ်ပယ် (Ban) ထားပါသည်။'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function checkCanUserSendMessage($pdo, $sessionUser, $commSettings, $msg) {
    $mutedUntil = (string)($sessionUser['mutedUntil'] ?? '');
    if ($mutedUntil !== '' && strtotime($mutedUntil) > time()) {
        $minsLeft = max(1, (int)ceil((strtotime($mutedUntil) - time()) / 60));
        return 'သင့်အကောင့်ကို Admin မှ ယာယီ စကားပြောခွင့် ပိတ်ထားပါသည် (' . $minsLeft . ' မိနစ် ကျန်သေးသည်)။';
    }
    $rawWords = trim((string)($commSettings['community_blocked_words'] ?? ''));
    if ($rawWords !== '') {
        $words = preg_split('/[\r\n,]+/', $rawWords);
        $lowerMsg = mb_strtolower($msg, 'UTF-8');
        foreach ($words as $w) {
            $w = trim($w);
            if ($w !== '' && mb_stripos($lowerMsg, mb_strtolower($w, 'UTF-8'), 0, 'UTF-8') !== false) {
                return 'ရိုင်းစိုင်းသော သို့မဟုတ် တားမြစ်ထားသော စကားလုံး ပါဝင်နေပါသည်။';
            }
        }
    }
    return null;
}

// Update caller's online presence timestamp
try {
    $pdo->prepare("UPDATE users SET lastActiveAt = ? WHERE id = ?")->execute([$nowIso, $meId]);
} catch (\Throwable $e) {}

function isUserOnline($lastActiveAt) {
    if (empty($lastActiveAt)) return false;
    $ts = strtotime((string)$lastActiveAt);
    return $ts !== false && (time() - $ts) <= 180; // 3 minutes
}

function formatPublicMember($u) {
    return [
        'id' => (string)$u['id'],
        'name' => (string)($u['name'] ?: 'Member'),
        'avatar' => !empty($u['avatar']) ? (string)$u['avatar'] : null,
        'role' => (string)($u['role'] ?? 'customer'),
        'online' => isUserOnline($u['lastActiveAt'] ?? null),
    ];
}

function areUsersFriends($pdo, $userA, $userB) {
    $st = $pdo->prepare("SELECT status FROM social_friendships WHERE ((requesterId = ? AND addresseeId = ?) OR (requesterId = ? AND addresseeId = ?)) AND status = 'accepted' LIMIT 1");
    $st->execute([$userA, $userB, $userB, $userA]);
    return (bool)$st->fetch();
}

function ensureUserInGroup($pdo, $groupId, $userId) {
    $st = $pdo->prepare("SELECT g.*, m.role AS memberRole FROM social_groups g LEFT JOIN social_group_members m ON m.groupId = g.id AND m.userId = ? WHERE g.id = ? LIMIT 1");
    $st->execute([$userId, $groupId]);
    $grp = $st->fetch();
    if (!$grp) return null;

    if (empty($grp['memberRole'])) {
        if ((int)$grp['isDefault'] === 1) {
            $pdo->prepare("INSERT IGNORE INTO social_group_members (groupId, userId, role, joinedAt) VALUES (?, ?, 'member', ?)")
                ->execute([$groupId, $userId, gmdate('c')]);
            $grp['memberRole'] = 'member';
        } else {
            return false;
        }
    }
    return $grp;
}

function buildSocialBootstrap($pdo, $sessionUser) {
    $meId = (string)$sessionUser['id'];

    // Ensure user is in default public groups
    $defGroups = $pdo->query("SELECT id FROM social_groups WHERE isDefault = 1")->fetchAll(PDO::FETCH_COLUMN);
    $insMem = $pdo->prepare("INSERT IGNORE INTO social_group_members (groupId, userId, role, joinedAt) VALUES (?, ?, 'member', ?)");
    foreach ($defGroups as $gid) {
        $insMem->execute([$gid, $meId, gmdate('c')]);
    }

    // Load all non-banned users (public fields only)
    $allUsers = $pdo->query("SELECT id, name, avatar, role, lastActiveAt, isBanned FROM users WHERE isBanned = 0 ORDER BY name ASC")->fetchAll();
    $usersById = [];
    foreach ($allUsers as $u) {
        $usersById[(string)$u['id']] = $u;
    }

    // Load friendships involving current user
    $fStmt = $pdo->prepare("SELECT * FROM social_friendships WHERE requesterId = ? OR addresseeId = ?");
    $fStmt->execute([$meId, $meId]);
    $friendships = $fStmt->fetchAll();

    $relationMap = [];
    $friends = [];
    $incomingRequests = [];
    $outgoingRequests = [];

    // Unread private message counts per sender
    $unreadMap = [];
    $uStmt = $pdo->prepare("SELECT senderId, COUNT(*) AS cnt FROM social_private_messages WHERE receiverId = ? AND isRead = 0 GROUP BY senderId");
    $uStmt->execute([$meId]);
    foreach ($uStmt->fetchAll() as $ur) {
        $unreadMap[(string)$ur['senderId']] = (int)$ur['cnt'];
    }

    foreach ($friendships as $fs) {
        $reqId = (string)$fs['requesterId'];
        $addId = (string)$fs['addresseeId'];
        $otherId = ($reqId === $meId) ? $addId : $reqId;
        if (!isset($usersById[$otherId])) continue;

        $otherMember = formatPublicMember($usersById[$otherId]);
        if ($fs['status'] === 'accepted') {
            $relationMap[$otherId] = 'friend';
            $otherMember['unreadCount'] = $unreadMap[$otherId] ?? 0;
            $friends[] = $otherMember;
        } elseif ($fs['status'] === 'pending') {
            if ($addId === $meId) {
                $relationMap[$otherId] = 'pending_in';
                $otherMember['requestedAt'] = $fs['createdAt'];
                $incomingRequests[] = $otherMember;
            } else {
                $relationMap[$otherId] = 'pending_out';
                $otherMember['requestedAt'] = $fs['createdAt'];
                $outgoingRequests[] = $otherMember;
            }
        }
    }

    $discoverUsers = [];
    foreach ($allUsers as $u) {
        $uid = (string)$u['id'];
        if ($uid === $meId) continue;
        $m = formatPublicMember($u);
        $m['relationStatus'] = $relationMap[$uid] ?? 'none';
        $discoverUsers[] = $m;
    }

    // Groups (default public groups + groups user belongs to)
    $gStmt = $pdo->prepare("
        SELECT g.*,
               (SELECT COUNT(*) FROM social_group_members gm2 WHERE gm2.groupId = g.id) AS memberCount,
               (SELECT m2.message FROM social_group_messages m2 WHERE m2.groupId = g.id ORDER BY m2.id DESC LIMIT 1) AS lastMessage
        FROM social_groups g
        WHERE g.isDefault = 1 OR EXISTS (
            SELECT 1 FROM social_group_members gm WHERE gm.groupId = g.id AND gm.userId = ?
        )
        ORDER BY g.isDefault DESC, g.createdAt DESC
    ");
    $gStmt->execute([$meId]);
    $groups = [];
    foreach ($gStmt->fetchAll() as $g) {
        $groups[] = [
            'id' => (string)$g['id'],
            'name' => (string)$g['name'],
            'description' => (string)($g['description'] ?? ''),
            'isDefault' => !empty($g['isDefault']),
            'memberCount' => (int)$g['memberCount'],
            'lastMessage' => (string)($g['lastMessage'] ?? ''),
            'createdBy' => (string)$g['createdBy'],
        ];
    }

    $unreadTotal = array_sum($unreadMap);

    return [
        'ok' => true,
        'currentUser' => formatPublicMember($sessionUser),
        'friends' => $friends,
        'incomingRequests' => $incomingRequests,
        'outgoingRequests' => $outgoingRequests,
        'discoverUsers' => $discoverUsers,
        'groups' => $groups,
        'unreadTotal' => $unreadTotal,
    ];
}

// 1. GET_BOOTSTRAP
if ($action === 'GET_BOOTSTRAP') {
    echo json_encode(buildSocialBootstrap($pdo, $sessionUser), JSON_UNESCAPED_UNICODE);
    exit;
}

// 2. SEND_FRIEND_REQUEST
if ($action === 'SEND_FRIEND_REQUEST') {
    $targetId = trim((string)($body['targetUserId'] ?? ''));
    if ($targetId === '' || $targetId === $meId) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid target user.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $chkUser = $pdo->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
    $chkUser->execute([$targetId]);
    if (!$chkUser->fetch()) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'User not found.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $existing = $pdo->prepare("SELECT * FROM social_friendships WHERE (requesterId = ? AND addresseeId = ?) OR (requesterId = ? AND addresseeId = ?) LIMIT 1");
    $existing->execute([$meId, $targetId, $targetId, $meId]);
    $row = $existing->fetch();

    if ($row) {
        if ($row['status'] === 'accepted') {
            echo json_encode(['ok' => true, 'status' => 'accepted', 'bootstrap' => buildSocialBootstrap($pdo, $sessionUser)], JSON_UNESCAPED_UNICODE);
            exit;
        }
        // If target already sent us a pending request, accept it automatically
        if ($row['status'] === 'pending' && (string)$row['requesterId'] === $targetId) {
            $pdo->prepare("UPDATE social_friendships SET status = 'accepted', updatedAt = ? WHERE id = ?")
                ->execute([$nowIso, $row['id']]);
        }
    } else {
        $pdo->prepare("INSERT INTO social_friendships (requesterId, addresseeId, status, createdAt, updatedAt) VALUES (?, ?, 'pending', ?, ?)")
            ->execute([$meId, $targetId, $nowIso, $nowIso]);
    }

    echo json_encode(['ok' => true, 'bootstrap' => buildSocialBootstrap($pdo, $sessionUser)], JSON_UNESCAPED_UNICODE);
    exit;
}

// 3. RESPOND_FRIEND_REQUEST
if ($action === 'RESPOND_FRIEND_REQUEST') {
    $targetId = trim((string)($body['targetUserId'] ?? ''));
    $decision = trim((string)($body['decision'] ?? ''));
    if ($targetId === '' || !in_array($decision, ['accept', 'reject'], true)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid request parameters.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($decision === 'accept') {
        $pdo->prepare("UPDATE social_friendships SET status = 'accepted', updatedAt = ? WHERE requesterId = ? AND addresseeId = ? AND status = 'pending'")
            ->execute([$nowIso, $targetId, $meId]);
    } else {
        $pdo->prepare("DELETE FROM social_friendships WHERE requesterId = ? AND addresseeId = ? AND status = 'pending'")
            ->execute([$targetId, $meId]);
    }

    echo json_encode(['ok' => true, 'bootstrap' => buildSocialBootstrap($pdo, $sessionUser)], JSON_UNESCAPED_UNICODE);
    exit;
}

// 4. REMOVE_FRIEND (unfriend or cancel pending outgoing request)
if ($action === 'REMOVE_FRIEND') {
    $targetId = trim((string)($body['targetUserId'] ?? ''));
    if ($targetId === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid user.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $pdo->prepare("DELETE FROM social_friendships WHERE (requesterId = ? AND addresseeId = ?) OR (requesterId = ? AND addresseeId = ?)")
        ->execute([$meId, $targetId, $targetId, $meId]);

    echo json_encode(['ok' => true, 'bootstrap' => buildSocialBootstrap($pdo, $sessionUser)], JSON_UNESCAPED_UNICODE);
    exit;
}

// 5. CREATE_GROUP
if ($action === 'CREATE_GROUP') {
    if ($commSettings['community_allow_create_group'] === '0' && !$isAdmin) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Admin မှ Group အသစ် ဖန်တီးခွင့်ကို ပိတ်ထားပါသည်။'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $name = mb_substr(trim((string)($body['name'] ?? '')), 0, 100);
    $desc = mb_substr(trim((string)($body['description'] ?? '')), 0, 300);
    $memberIds = is_array($body['memberIds'] ?? null) ? $body['memberIds'] : [];

    if ($name === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Group အမည် ထည့်သွင်းပေးပါ။'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $groupId = 'grp_' . bin2hex(random_bytes(6));
    $pdo->prepare("INSERT INTO social_groups (id, name, description, createdBy, isDefault, createdAt) VALUES (?, ?, ?, ?, 0, ?)")
        ->execute([$groupId, $name, $desc, $meId, $nowIso]);

    $insMem = $pdo->prepare("INSERT IGNORE INTO social_group_members (groupId, userId, role, joinedAt) VALUES (?, ?, ?, ?)");
    $insMem->execute([$groupId, $meId, 'owner', $nowIso]);

    foreach ($memberIds as $fid) {
        $fid = trim((string)$fid);
        if ($fid !== '' && $fid !== $meId && areUsersFriends($pdo, $meId, $fid)) {
            $insMem->execute([$groupId, $fid, 'member', $nowIso]);
        }
    }

    echo json_encode(['ok' => true, 'groupId' => $groupId, 'bootstrap' => buildSocialBootstrap($pdo, $sessionUser)], JSON_UNESCAPED_UNICODE);
    exit;
}

// 6. INVITE_TO_GROUP
if ($action === 'INVITE_TO_GROUP') {
    $groupId = trim((string)($body['groupId'] ?? ''));
    $targetId = trim((string)($body['targetUserId'] ?? ''));
    $grp = ensureUserInGroup($pdo, $groupId, $meId);
    if (!$grp) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Group access denied.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!areUsersFriends($pdo, $meId, $targetId)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'သူငယ်ချင်း ဖြစ်ပြီးသူများကိုသာ Group ထဲ ဖိတ်ခေါ်နိုင်ပါသည်။'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $pdo->prepare("INSERT IGNORE INTO social_group_members (groupId, userId, role, joinedAt) VALUES (?, ?, 'member', ?)")
        ->execute([$groupId, $targetId, $nowIso]);

    echo json_encode(['ok' => true, 'bootstrap' => buildSocialBootstrap($pdo, $sessionUser)], JSON_UNESCAPED_UNICODE);
    exit;
}

// 7. GET_GROUP_MESSAGES
if ($action === 'GET_GROUP_MESSAGES') {
    $groupId = trim((string)($_GET['groupId'] ?? ($body['groupId'] ?? '')));
    $afterId = max(0, (int)($_GET['afterId'] ?? ($body['afterId'] ?? 0)));
    $grp = ensureUserInGroup($pdo, $groupId, $meId);
    if ($grp === null) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Group not found.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($grp === false) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'ဤ Group ထဲသို့ ဝင်ခွင့်မရှိပါ။'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($afterId > 0) {
        $st = $pdo->prepare("
            SELECT m.*, u.name AS senderName, u.avatar AS senderAvatar, u.role AS senderRole
            FROM social_group_messages m
            LEFT JOIN users u ON u.id = m.senderId
            WHERE m.groupId = ? AND m.id > ?
            ORDER BY m.id ASC
            LIMIT 100
        ");
        $st->execute([$groupId, $afterId]);
        $rows = $st->fetchAll();
    } else {
        $st = $pdo->prepare("
            SELECT * FROM (
                SELECT m.*, u.name AS senderName, u.avatar AS senderAvatar, u.role AS senderRole
                FROM social_group_messages m
                LEFT JOIN users u ON u.id = m.senderId
                WHERE m.groupId = ?
                ORDER BY m.id DESC
                LIMIT 80
            ) sub ORDER BY sub.id ASC
        ");
        $st->execute([$groupId]);
        $rows = $st->fetchAll();
    }

    $messages = array_map(function($r) use ($meId) {
        return [
            'id' => (int)$r['id'],
            'senderId' => (string)$r['senderId'],
            'senderName' => (string)($r['senderName'] ?: 'Member'),
            'senderAvatar' => !empty($r['senderAvatar']) ? (string)$r['senderAvatar'] : null,
            'senderRole' => (string)($r['senderRole'] ?? 'customer'),
            'isMine' => ((string)$r['senderId'] === $meId),
            'message' => (string)$r['message'],
            'createdAt' => (string)$r['createdAt'],
        ];
    }, $rows);

    echo json_encode(['ok' => true, 'messages' => $messages], JSON_UNESCAPED_UNICODE);
    exit;
}

// 8. SEND_GROUP_MESSAGE
if ($action === 'SEND_GROUP_MESSAGE') {
    $groupId = trim((string)($body['groupId'] ?? ''));
    $msg = mb_substr(trim((string)($body['message'] ?? '')), 0, 1000);
    if ($msg === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'မက်ဆေ့ချ် စာသား ထည့်ပါ။'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $blockErr = checkCanUserSendMessage($pdo, $sessionUser, $commSettings, $msg);
    if ($blockErr !== null) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => $blockErr], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $grp = ensureUserInGroup($pdo, $groupId, $meId);
    if (!$grp) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'ဤ Group ထဲသို့ စာပို့ခွင့်မရှိပါ။'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Admin Slash Commands in Group Chat (/ban, /unban, /mute, /unmute, /kick, /clear, /help)
    if (strpos($msg, '/') === 0) {
        $cmdHead = strtolower(strtok($msg, " \t\r\n"));
        $adminCmdNames = ['/ban', '/unban', '/mute', '/unmute', '/kick', '/clear', '/help', '/cmds'];
        if (in_array($cmdHead, $adminCmdNames, true)) {
            if (!$isAdmin) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'error' => 'Admin များသာ ဤ Group Command ကို အသုံးပြုနိုင်ပါသည်။'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $cmdRes = handleGroupAdminCommand($pdo, $groupId, $sessionUser, $msg, $nowIso);
            if (empty($cmdRes['ok'])) {
                http_response_code(400);
            }
            echo json_encode($cmdRes, JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $pdo->prepare("INSERT INTO social_group_messages (groupId, senderId, message, createdAt) VALUES (?, ?, ?, ?)")
        ->execute([$groupId, $meId, $msg, $nowIso]);

    echo json_encode(['ok' => true, 'id' => (int)$pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Resolve a target user for Group Admin Slash Commands by ID, email, or name (preferring group members).
 */
function resolveGroupCommandTarget($pdo, $groupId, $query) {
    $q = trim(ltrim((string)$query, '@'));
    if ($q === '') return null;

    // 1. Exact id or email
    $st = $pdo->prepare("SELECT id, name, email, role, isBanned, mutedUntil FROM users WHERE id = ? OR LOWER(email) = LOWER(?) LIMIT 1");
    $st->execute([$q, $q]);
    $u = $st->fetch(PDO::FETCH_ASSOC);
    if ($u) return $u;

    // 2. Exact or partial name among current group members first
    $st = $pdo->prepare("
        SELECT u.id, u.name, u.email, u.role, u.isBanned, u.mutedUntil
        FROM users u
        INNER JOIN social_group_members gm ON gm.userId = u.id
        WHERE gm.groupId = ? AND LOWER(u.name) = LOWER(?)
        LIMIT 1
    ");
    $st->execute([$groupId, $q]);
    $u = $st->fetch(PDO::FETCH_ASSOC);
    if ($u) return $u;

    $st = $pdo->prepare("
        SELECT u.id, u.name, u.email, u.role, u.isBanned, u.mutedUntil
        FROM users u
        INNER JOIN social_group_members gm ON gm.userId = u.id
        WHERE gm.groupId = ? AND LOWER(u.name) LIKE LOWER(?)
        ORDER BY u.name ASC LIMIT 1
    ");
    $st->execute([$groupId, '%' . $q . '%']);
    $u = $st->fetch(PDO::FETCH_ASSOC);
    if ($u) return $u;

    // 3. Fallback to any user by name (useful for /unban)
    $st = $pdo->prepare("SELECT id, name, email, role, isBanned, mutedUntil FROM users WHERE LOWER(name) = LOWER(?) LIMIT 1");
    $st->execute([$q]);
    $u = $st->fetch(PDO::FETCH_ASSOC);
    if ($u) return $u;

    $st = $pdo->prepare("SELECT id, name, email, role, isBanned, mutedUntil FROM users WHERE LOWER(name) LIKE LOWER(?) ORDER BY name ASC LIMIT 1");
    $st->execute(['%' . $q . '%']);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

/**
 * Execute Group Admin Slash Commands (/ban, /unban, /mute, /unmute, /kick, /clear, /help).
 */
function handleGroupAdminCommand($pdo, $groupId, $sessionUser, $rawMsg, $nowIso) {
    $meId = $sessionUser['id'];
    $rawMsg = trim((string)$rawMsg);
    $parts = preg_split('/\s+/', $rawMsg, 2);
    $cmd = strtolower($parts[0] ?? '');
    $rest = trim((string)($parts[1] ?? ''));

    if ($cmd === '/help' || $cmd === '/cmds') {
        $helpText = "🛡️ Group Admin Commands:\n"
            . "• /ban <အမည်/email> [အကြောင်းပြချက်] — Community မှ Ban မည်\n"
            . "• /unban <အမည်/email> — Ban ပြန်ဖြုတ်မည်\n"
            . "• /mute <အမည်/email> [နာရီ] — စကားပြောခွင့် ပိတ်မည် (Default: 24h)\n"
            . "• /unmute <အမည်/email> — Mute ပြန်ဖွင့်မည်\n"
            . "• /kick <အမည်/email> — ဤ Group မှ ထုတ်မည်\n"
            . "• /clear [အရေအတွက်] — နောက်ဆုံး Group မက်ဆေ့ချ်များ ဖျက်မည် (Default: 10)\n"
            . "(အမည်တွင် Space ပါပါက \"Su Su\" ဟု Quote ထည့်သုံးနိုင်ပါသည်)";
        return ['ok' => true, 'commandResult' => true, 'ephemeralNotice' => $helpText];
    }

    if ($cmd === '/clear') {
        $count = ($rest !== '' && is_numeric($rest)) ? (int)$rest : 10;
        $count = max(1, min(50, $count));
        $st = $pdo->prepare("SELECT id FROM social_group_messages WHERE groupId = ? ORDER BY id DESC LIMIT {$count}");
        $st->execute([$groupId]);
        $ids = $st->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $pdo->prepare("DELETE FROM social_group_messages WHERE id IN ({$placeholders})")->execute($ids);
        }
        return [
            'ok'              => true,
            'commandResult'   => true,
            'reloadFull'      => true,
            'ephemeralNotice' => "🧹 နောက်ဆုံး Group မက်ဆေ့ချ် " . count($ids) . " ခုကို ဖျက်ပြီးပါပြီ။"
        ];
    }

    // Parse target (supports "Quoted Name" or single token) + remaining args
    $targetQuery = '';
    $extraArg = '';
    if (preg_match('/^"([^"]+)"(?:\s+(.*))?$/u', $rest, $m)) {
        $targetQuery = trim($m[1]);
        $extraArg = trim((string)($m[2] ?? ''));
    } else {
        $argParts = preg_split('/\s+/', $rest, 2);
        $targetQuery = trim((string)($argParts[0] ?? ''));
        $extraArg = trim((string)($argParts[1] ?? ''));
    }

    if ($targetQuery === '') {
        return ['ok' => false, 'error' => "အသုံးပြုရန် ပုံစံ: {$cmd} <အမည် သို့မဟုတ် Email>"];
    }

    $target = resolveGroupCommandTarget($pdo, $groupId, $targetQuery);
    if (!$target) {
        return ['ok' => false, 'error' => "အသုံးပြုသူ \"{$targetQuery}\" ကို ရှာမတွေ့ပါ။"];
    }
    if ($target['id'] === $meId) {
        return ['ok' => false, 'error' => 'မိမိကိုယ်ကို Admin Command သုံး၍ မရပါ။'];
    }
    if (($target['role'] ?? '') === 'admin') {
        return ['ok' => false, 'error' => 'Main Admin အကောင့်ကို Ban/Mute/Kick လုပ်၍ မရပါ။'];
    }

    $tId = $target['id'];
    $tName = $target['name'];

    if ($cmd === '/ban') {
        $reason = $extraArg !== '' ? mb_substr($extraArg, 0, 200) : 'စည်းကမ်းချိုးဖောက်မှုကြောင့် ထုတ်ပယ်သည်';
        $pdo->prepare("UPDATE users SET isBanned = 1, banReason = ?, bannedAt = ? WHERE id = ?")->execute([$reason, $nowIso, $tId]);
        $pdo->prepare("DELETE FROM social_group_members WHERE userId = ?")->execute([$tId]);
        $pdo->prepare("DELETE FROM social_friendships WHERE requesterId = ? OR addresseeId = ?")->execute([$tId, $tId]);
        $pdo->prepare("UPDATE social_reports SET status = 'resolved' WHERE targetUserId = ? AND status = 'open'")->execute([$tId]);

        $notice = "🚫 [Admin Command] {$tName} ကို Community မှ Ban လိုက်ပါပြီ ({$reason})";
        $pdo->prepare("INSERT INTO social_group_messages (groupId, senderId, message, createdAt) VALUES (?, ?, ?, ?)")
            ->execute([$groupId, $meId, $notice, $nowIso]);

        return ['ok' => true, 'commandResult' => true, 'refreshBootstrap' => true];
    }

    if ($cmd === '/unban') {
        $pdo->prepare("UPDATE users SET isBanned = 0, banReason = NULL, bannedAt = NULL, mutedUntil = NULL WHERE id = ?")->execute([$tId]);
        return [
            'ok'               => true,
            'commandResult'    => true,
            'refreshBootstrap' => true,
            'ephemeralNotice'  => "✅ {$tName} ({$target['email']}) ကို Ban ပြန်ဖြုတ်ပေးပြီးပါပြီ။"
        ];
    }

    if ($cmd === '/mute') {
        $hours = ($extraArg !== '' && is_numeric($extraArg)) ? (int)$extraArg : 24;
        $hours = max(1, min(720, $hours));
        $mutedUntil = gmdate('c', time() + ($hours * 3600));
        $pdo->prepare("UPDATE users SET mutedUntil = ? WHERE id = ?")->execute([$mutedUntil, $tId]);

        $notice = "🔇 [Admin Command] {$tName} ကို {$hours} နာရီ စကားပြောခွင့် ပိတ် (Mute) လိုက်ပါပြီ။";
        $pdo->prepare("INSERT INTO social_group_messages (groupId, senderId, message, createdAt) VALUES (?, ?, ?, ?)")
            ->execute([$groupId, $meId, $notice, $nowIso]);

        return ['ok' => true, 'commandResult' => true];
    }

    if ($cmd === '/unmute') {
        $pdo->prepare("UPDATE users SET mutedUntil = NULL WHERE id = ?")->execute([$tId]);
        $notice = "🔊 [Admin Command] {$tName} ကို Mute ပြန်ဖွင့်ပေးလိုက်ပါပြီ။";
        $pdo->prepare("INSERT INTO social_group_messages (groupId, senderId, message, createdAt) VALUES (?, ?, ?, ?)")
            ->execute([$groupId, $meId, $notice, $nowIso]);

        return ['ok' => true, 'commandResult' => true];
    }

    if ($cmd === '/kick') {
        $pdo->prepare("DELETE FROM social_group_members WHERE groupId = ? AND userId = ?")->execute([$groupId, $tId]);
        $notice = "👢 [Admin Command] {$tName} ကို ဤ Group မှ ထုတ်ပယ် (Kick) လိုက်ပါပြီ။";
        $pdo->prepare("INSERT INTO social_group_messages (groupId, senderId, message, createdAt) VALUES (?, ?, ?, ?)")
            ->execute([$groupId, $meId, $notice, $nowIso]);

        return ['ok' => true, 'commandResult' => true, 'refreshBootstrap' => true];
    }

    return ['ok' => false, 'error' => 'Unknown command'];
}

// 9. GET_PRIVATE_MESSAGES
if ($action === 'GET_PRIVATE_MESSAGES') {
    $friendId = trim((string)($body['friendId'] ?? ($_GET['friendId'] ?? '')));
    $afterId = max(0, (int)($body['afterId'] ?? ($_GET['afterId'] ?? 0)));

    if (!areUsersFriends($pdo, $meId, $friendId)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'သူငယ်ချင်း (Friend) ဖြစ်ပြီးမှသာ Private Chat ပြောနိုင်ပါသည်။'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Mark incoming messages as read
    $pdo->prepare("UPDATE social_private_messages SET isRead = 1 WHERE senderId = ? AND receiverId = ? AND isRead = 0")
        ->execute([$friendId, $meId]);

    if ($afterId > 0) {
        $st = $pdo->prepare("
            SELECT m.*, u.name AS senderName, u.avatar AS senderAvatar
            FROM social_private_messages m
            LEFT JOIN users u ON u.id = m.senderId
            WHERE ((m.senderId = ? AND m.receiverId = ?) OR (m.senderId = ? AND m.receiverId = ?)) AND m.id > ?
            ORDER BY m.id ASC
            LIMIT 100
        ");
        $st->execute([$meId, $friendId, $friendId, $meId, $afterId]);
        $rows = $st->fetchAll();
    } else {
        $st = $pdo->prepare("
            SELECT * FROM (
                SELECT m.*, u.name AS senderName, u.avatar AS senderAvatar
                FROM social_private_messages m
                LEFT JOIN users u ON u.id = m.senderId
                WHERE (m.senderId = ? AND m.receiverId = ?) OR (m.senderId = ? AND m.receiverId = ?)
                ORDER BY m.id DESC
                LIMIT 80
            ) sub ORDER BY sub.id ASC
        ");
        $st->execute([$meId, $friendId, $friendId, $meId]);
        $rows = $st->fetchAll();
    }

    $messages = array_map(function($r) use ($meId) {
        return [
            'id' => (int)$r['id'],
            'senderId' => (string)$r['senderId'],
            'senderName' => (string)($r['senderName'] ?: 'Member'),
            'senderAvatar' => !empty($r['senderAvatar']) ? (string)$r['senderAvatar'] : null,
            'isMine' => ((string)$r['senderId'] === $meId),
            'message' => (string)$r['message'],
            'createdAt' => (string)$r['createdAt'],
        ];
    }, $rows);

    echo json_encode(['ok' => true, 'messages' => $messages], JSON_UNESCAPED_UNICODE);
    exit;
}

// 10. SEND_PRIVATE_MESSAGE
if ($action === 'SEND_PRIVATE_MESSAGE') {
    $friendId = trim((string)($body['friendId'] ?? ''));
    $msg = mb_substr(trim((string)($body['message'] ?? '')), 0, 1000);
    if ($msg === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'မက်ဆေ့ချ် စာသား ထည့်ပါ။'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $blockErr = checkCanUserSendMessage($pdo, $sessionUser, $commSettings, $msg);
    if ($blockErr !== null) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => $blockErr], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!areUsersFriends($pdo, $meId, $friendId)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'သူငယ်ချင်း (Friend) ဖြစ်ပြီးမှသာ Private Chat ပို့နိုင်ပါသည်။'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $pdo->prepare("INSERT INTO social_private_messages (senderId, receiverId, message, isRead, createdAt) VALUES (?, ?, ?, 0, ?)")
        ->execute([$meId, $friendId, $msg, $nowIso]);

    echo json_encode(['ok' => true, 'id' => (int)$pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
    exit;
}

// 11. REPORT_USER (Customer/Member can report rude messages or users)
if ($action === 'REPORT_USER') {
    $targetUserId = trim((string)($body['targetUserId'] ?? ''));
    $messageType = in_array($body['messageType'] ?? '', ['group', 'private', 'user'], true) ? $body['messageType'] : 'group';
    $messageId = !empty($body['messageId']) ? (int)$body['messageId'] : null;
    $messagePreview = mb_substr(trim((string)($body['messagePreview'] ?? '')), 0, 300);
    $reason = mb_substr(trim((string)($body['reason'] ?? 'ရိုင်းစိုင်းသော အပြုအမူ / စကားလုံး')), 0, 250);

    if ($targetUserId === '' || $targetUserId === $meId) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid report target.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $pdo->prepare("INSERT INTO social_reports (reporterId, targetUserId, messageType, messageId, messagePreview, reason, status, createdAt) VALUES (?, ?, ?, ?, ?, ?, 'open', ?)")
        ->execute([$meId, $targetUserId, $messageType, $messageId, $messagePreview, $reason, $nowIso]);

    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
    exit;
}

// ===================================================================
// ADMIN MODERATION ENDPOINTS
// ===================================================================
if (strpos($action, 'ADMIN_') === 0) {
    if (!$isAdmin) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Admin access required.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'ADMIN_GET_MODERATION_DATA') {
        $members = $pdo->query("
            SELECT u.id, u.name, u.email, u.role, u.avatar, u.lastActiveAt, u.isBanned, u.banReason, u.bannedAt, u.mutedUntil,
                   (SELECT COUNT(*) FROM social_group_messages gm WHERE gm.senderId = u.id) AS groupMsgCount
            FROM users u
            ORDER BY u.isBanned DESC, u.lastActiveAt DESC, u.name ASC
        ")->fetchAll();

        $reports = $pdo->query("
            SELECT r.*, rep.name AS reporterName, tgt.name AS targetName, tgt.isBanned AS targetIsBanned, tgt.mutedUntil AS targetMutedUntil
            FROM social_reports r
            LEFT JOIN users rep ON rep.id = r.reporterId
            LEFT JOIN users tgt ON tgt.id = r.targetUserId
            ORDER BY (r.status = 'open') DESC, r.id DESC
            LIMIT 80
        ")->fetchAll();

        $recentMsgs = $pdo->query("
            SELECT m.id, m.groupId, m.senderId, m.message, m.createdAt, u.name AS senderName, u.isBanned AS senderIsBanned, g.name AS groupName
            FROM social_group_messages m
            LEFT JOIN users u ON u.id = m.senderId
            LEFT JOIN social_groups g ON g.id = m.groupId
            ORDER BY m.id DESC
            LIMIT 50
        ")->fetchAll();

        echo json_encode([
            'ok' => true,
            'members' => array_map(function($m) {
                $m['online'] = isUserOnline($m['lastActiveAt'] ?? null);
                $m['isBanned'] = !empty($m['isBanned']);
                $m['isMuted'] = !empty($m['mutedUntil']) && strtotime((string)$m['mutedUntil']) > time();
                $m['groupMsgCount'] = (int)$m['groupMsgCount'];
                return $m;
            }, $members),
            'reports' => $reports,
            'recentMessages' => $recentMsgs,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'ADMIN_BAN_USER') {
        $targetId = trim((string)($body['targetUserId'] ?? ''));
        $ban = !empty($body['ban']);
        $reason = mb_substr(trim((string)($body['reason'] ?? 'စည်းကမ်းချိုးဖောက်မှု / ရိုင်းစိုင်းမှုကြောင့် ထုတ်ပယ်သည်')), 0, 250);
        $deleteMessages = !empty($body['deleteMessages']);

        if ($targetId === '' || $targetId === $meId) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Cannot ban yourself or empty user.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $chk = $pdo->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
        $chk->execute([$targetId]);
        $tUser = $chk->fetch();
        if (!$tUser || $tUser['role'] === 'admin') {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Cannot ban a main admin account.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($ban) {
            $pdo->prepare("UPDATE users SET isBanned = 1, banReason = ?, bannedAt = ? WHERE id = ?")
                ->execute([$reason, $nowIso, $targetId]);
            $pdo->prepare("DELETE FROM social_group_members WHERE userId = ?")->execute([$targetId]);
            $pdo->prepare("DELETE FROM social_friendships WHERE requesterId = ? OR addresseeId = ?")->execute([$targetId, $targetId]);
            if ($deleteMessages) {
                $pdo->prepare("DELETE FROM social_group_messages WHERE senderId = ?")->execute([$targetId]);
            }
            $pdo->prepare("UPDATE social_reports SET status = 'resolved' WHERE targetUserId = ? AND status = 'open'")->execute([$targetId]);
        } else {
            $pdo->prepare("UPDATE users SET isBanned = 0, banReason = NULL, bannedAt = NULL, mutedUntil = NULL WHERE id = ?")
                ->execute([$targetId]);
        }

        echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'ADMIN_MUTE_USER') {
        $targetId = trim((string)($body['targetUserId'] ?? ''));
        $hours = (int)($body['durationHours'] ?? 24);
        if ($targetId === '' || $targetId === $meId) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Invalid target user.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $mutedUntil = ($hours > 0) ? gmdate('c', time() + ($hours * 3600)) : null;
        $pdo->prepare("UPDATE users SET mutedUntil = ? WHERE id = ?")->execute([$mutedUntil, $targetId]);
        echo json_encode(['ok' => true, 'mutedUntil' => $mutedUntil], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'ADMIN_DELETE_GROUP_MESSAGE') {
        $msgId = (int)($body['messageId'] ?? 0);
        if ($msgId > 0) {
            $pdo->prepare("DELETE FROM social_group_messages WHERE id = ?")->execute([$msgId]);
            $pdo->prepare("UPDATE social_reports SET status = 'resolved' WHERE messageId = ? AND status = 'open'")->execute([$msgId]);
        }
        echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'ADMIN_KICK_FROM_GROUP') {
        $groupId = trim((string)($body['groupId'] ?? ''));
        $targetId = trim((string)($body['targetUserId'] ?? ''));
        if ($groupId !== '' && $targetId !== '') {
            $pdo->prepare("DELETE FROM social_group_members WHERE groupId = ? AND userId = ?")->execute([$groupId, $targetId]);
        }
        echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'ADMIN_RESOLVE_REPORT') {
        $reportId = (int)($body['reportId'] ?? 0);
        $status = in_array($body['status'] ?? '', ['resolved', 'dismissed'], true) ? $body['status'] : 'resolved';
        if ($reportId > 0) {
            $pdo->prepare("UPDATE social_reports SET status = ? WHERE id = ?")->execute([$status, $reportId]);
        }
        echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Unknown action'], JSON_UNESCAPED_UNICODE);
