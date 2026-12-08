<?php
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect($u) { header("Location: $u"); exit; }

function flash($msg = null) {
    if ($msg !== null) { $_SESSION['flash'] = $msg; return; }
    if (!empty($_SESSION['flash'])) { $m = $_SESSION['flash']; unset($_SESSION['flash']); return $m; }
    return null;
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_check() {
    if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? '')) {
        http_response_code(403); die('Invalid CSRF token');
    }
}

function item_remaining(PDO $pdo, int $itemId, string $date): int {
    $stmt = $pdo->prepare(
        "SELECT m.daily_capacity - COALESCE(SUM(oi.quantity),0) AS remaining
         FROM menu_items m
         LEFT JOIN order_items oi ON oi.item_id = m.id
         LEFT JOIN orders o ON o.id = oi.order_id
                AND o.order_date = ? AND o.status IN ('pending','ready','picked_up')
         WHERE m.id = ? GROUP BY m.id"
    );
    $stmt->execute([$date, $itemId]);
    $row = $stmt->fetch();
    return $row ? max(0, (int)$row['remaining']) : 0;
}

function cart(): array { return $_SESSION['cart'] ?? []; }
function cart_add(int $itemId, int $qty): void { $_SESSION['cart'][$itemId] = ($_SESSION['cart'][$itemId] ?? 0) + $qty; }
function cart_set(int $itemId, int $qty): void { if ($qty <= 0) unset($_SESSION['cart'][$itemId]); else $_SESSION['cart'][$itemId] = $qty; }
function cart_remove(int $itemId): void { unset($_SESSION['cart'][$itemId]); }
function cart_clear(): void { unset($_SESSION['cart']); }

function cart_total(PDO $pdo): array {
    $items = []; $total = 0;
    foreach (cart() as $itemId => $qty) {
        $stmt = $pdo->prepare('SELECT * FROM menu_items WHERE id = ?');
        $stmt->execute([$itemId]);
        $m = $stmt->fetch();
        if (!$m) continue;
        $sub = $m['price'] * $qty;
        $total += $sub;
        $items[] = ['item' => $m, 'qty' => $qty, 'subtotal' => $sub];
    }
    return [$items, $total];
}

function log_activity(PDO $pdo, string $action, string $details = '', string $status = 'success') {
    $u = current_user();
    $stmt = $pdo->prepare(
        "INSERT INTO activity_logs (actor_id, actor_name, actor_role, action, details, status, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $u['id'] ?? null, $u['name'] ?? 'Guest', $u['role'] ?? 'guest',
        $action, $details, $status, $_SERVER['REMOTE_ADDR'] ?? null
    ]);
}