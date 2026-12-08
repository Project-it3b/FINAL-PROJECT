<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
csrf_check();
$id = (int)($_POST['id'] ?? 0);
$stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = 'pending'");
$stmt->execute([$id, current_user()['id']]);
if ($stmt->rowCount()) { log_activity($pdo, 'Cancelled Order', "Order #$id"); flash('Order cancelled.'); }
else flash('Could not cancel.');
redirect('my_orders.php');