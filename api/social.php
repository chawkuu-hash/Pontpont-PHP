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
$nowIso = gmdate('c');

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

    // Load all users (public fields only)
    $allUsers = $pdo->query("SELECT id, name, avatar, role, lastActiveAt FROM users ORDER BY name ASC")->fetchAll();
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
    $grp = ensureUserInGroup($pdo, $groupId, $meId);
    if (!$grp) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'ဤ Group ထဲသို့ စာပို့ခွင့်မရှိပါ။'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $pdo->prepare("INSERT INTO social_group_messages (groupId, senderId, message, createdAt) VALUES (?, ?, ?, ?)")
        ->execute([$groupId, $meId, $msg, $nowIso]);

    echo json_encode(['ok' => true, 'id' => (int)$pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
    exit;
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

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Unknown action'], JSON_UNESCAPED_UNICODE);
