<?php
/**
 * Shared CORS, JSON headers, and Session Token Authentication Helpers
 */

$SESSION_COOKIE_NAME = 'pontpont_session';

function applyApiCorsAndHeaders() {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $allowedHosts = ['pontpontbagshop.com', 'www.pontpontbagshop.com', 'fgk.ije.mybluehost.me', 'localhost', '127.0.0.1'];
    if (!empty($_SERVER['HTTP_HOST'])) {
        $currentHost = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST']));
        if ($currentHost !== '') {
            $allowedHosts[] = $currentHost;
        }
    }
    $originAllowed = false;
    if ($origin !== '') {
        $parsedOrigin = parse_url($origin);
        $originHost = strtolower($parsedOrigin['host'] ?? '');
        $originScheme = strtolower($parsedOrigin['scheme'] ?? '');
        if (in_array($originScheme, ['http', 'https'], true) && in_array($originHost, $allowedHosts, true)) {
            $originAllowed = true;
        }
    }

    if ($originAllowed) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Credentials: true');
        header('Vary: Origin');
    } elseif ($origin === '') {
        header('Access-Control-Allow-Origin: *');
    }
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, Cookie');
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        if ($origin !== '' && !$originAllowed) {
            http_response_code(403);
            exit;
        }
        http_response_code(204);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $origin !== '' && !$originAllowed) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Forbidden: Untrusted origin.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (!function_exists('verifySessionToken')) {
    function verifySessionToken($token) {
        if (!$token || !is_string($token)) return null;
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;
        list($userId, $timestamp, $sig) = $parts;

        $time = (int)$timestamp;
        $now = time();
        if ($now - $time > 604800 || $time > $now + 300) {
            return null;
        }

        $payload = $userId . '.' . $timestamp;
        $expectedSig = hash_hmac('sha256', $payload, APP_SECRET_KEY);
        if (hash_equals($expectedSig, $sig)) {
            return $userId;
        }
        return null;
    }
}

if (!function_exists('getAuthenticatedUser')) {
    function getAuthenticatedUser($pdo) {
        global $SESSION_COOKIE_NAME;

        $token = null;
        if (!empty($_COOKIE[$SESSION_COOKIE_NAME])) {
            $token = $_COOKIE[$SESSION_COOKIE_NAME];
        } elseif (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
            $auth = trim($_SERVER['HTTP_AUTHORIZATION']);
            if (preg_match('/Bearer\s+(\S+)/i', $auth, $matches)) {
                $token = $matches[1];
            }
        } elseif (!empty($_SERVER['HTTP_COOKIE'])) {
            if (preg_match('/' . preg_quote($SESSION_COOKIE_NAME, '/') . '=([^;]+)/', $_SERVER['HTTP_COOKIE'], $matches)) {
                $token = urldecode($matches[1]);
            }
        }

        $userId = verifySessionToken($token);
        if ($userId) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            if ($user) {
                return $user;
            }
        }
        return null;
    }
}

if (!function_exists('sanitizeUser')) {
    function sanitizeUser($user) {
        if (!$user) return null;
        $safe = $user;
        unset($safe['password']);
        return $safe;
    }
}
