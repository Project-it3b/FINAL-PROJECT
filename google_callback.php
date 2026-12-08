<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/vendor/autoload.php';

if (!isset($_GET['code'])) {
    header('Location: index.php');
    exit;
}

$client = new Google_Client();
$client->setClientId(GOOGLE_CLIENT_ID);
$client->setClientSecret(GOOGLE_CLIENT_SECRET);
$client->setRedirectUri(GOOGLE_REDIRECT_URI);

try {
    $client->authenticate($_GET['code']);
    $token = $client->getAccessToken();
    if (empty($token) || !$token) {
        throw new Exception('Failed to obtain access token');
    }
    $client->setAccessToken($token);

    $oauth2 = new Google_Service_Oauth2($client);
    $info   = $oauth2->userinfo->get();

    $googleId     = $info->getId();
    $googleEmail  = $info->getEmail();
    $googleName   = $info->getName();
    $googleAvatar = $info->getPicture();

    // 1. Look up by user_google_id first
    $stmt = $pdo->prepare('SELECT * FROM users WHERE user_google_id = ?');
    $stmt->execute([$googleId]);
    $user = $stmt->fetch();

    if (!$user) {
        // 2. Try matching by email (link existing local account)
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$googleEmail]);
        $user = $stmt->fetch();

        if ($user) {
            $pdo->prepare(
                'UPDATE users
                 SET user_google_id = ?, user_auth_provider = ?, user_avatar_url = ?
                 WHERE id = ?'
            )->execute([$googleId, 'google', $googleAvatar, $user['id']]);
        }
    }

    // 3. New user — create account
    if (!$user) {
        $pdo->prepare(
            'INSERT INTO users
                (email, password_hash, full_name, role,
                 user_google_id, user_auth_provider, user_avatar_url)
             VALUES (?, NULL, ?, ?, ?, ?, ?)'
        )->execute([
            $googleEmail, $googleName, 'student',
            $googleId, 'google', $googleAvatar
        ]);

        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$pdo->lastInsertId()]);
        $user = $stmt->fetch();

        log_activity($pdo, 'Registered with Google', "New account: $googleEmail");
    } else {
        log_activity($pdo, 'Signed in with Google', "Login via Google: $googleEmail");
    }

    // 4. Block admins/owners
    if (in_array($user['role'], ['admin', 'stall_owner'])) {
        die('Please use the regular login form for your account type.');
    }

    // 5. Log them in
    $_SESSION['user'] = [
        'id'       => (int)$user['id'],
        'name'     => $user['full_name'],
        'role'     => $user['role'],
        'stall_id' => $user['stall_id'] !== null ? (int)$user['stall_id'] : null,
    ];

    $browser = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 80);
    $pdo->prepare(
        'INSERT INTO sessions (user_id, user_name, user_role, browser, ip_address)
         VALUES (?,?,?,?,?)'
    )->execute([
        $user['id'], $user['full_name'], $user['role'],
        $browser, $_SERVER['REMOTE_ADDR'] ?? null
    ]);

    header('Location: dashboard.php');
    exit;

} catch (Exception $e) {
    die('Google login failed: ' . htmlspecialchars($e->getMessage()));
}