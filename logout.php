<?php
require_once __DIR__ . '/includes/auth.php';

$u = current_user();
if ($u) {
    log_activity($pdo, 'Signed out', 'Logout');
    $pdo->prepare("UPDATE sessions SET is_active = 0 WHERE user_id = ?")->execute([$u['id']]);
}

session_destroy();
header('Location: ' . BASE_URL . 'index.php');
exit;