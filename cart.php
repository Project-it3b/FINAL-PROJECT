<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
if (current_user()['role'] !== 'student') { if (is_admin()) redirect('admin/index.php'); redirect('owner/index.php'); }

$user = current_user();
$date = $_GET['date'] ?? date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'remove') {
    csrf_check(); cart_remove((int)$_POST['item_id']);
    redirect(BASE_URL . "cart.php?date=" . urlencode($date));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    csrf_check(); cart_set((int)$_POST['item_id'], max(0, (int)$_POST['qty']));
    redirect(BASE_URL . "cart.php?date=" . urlencode($date));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'place') {
    csrf_check();
    $slotId = (int)$_POST['slot_id'];
    $payment = ($_POST['payment_method'] ?? 'cash') === 'online' ? 'online' : 'cash';
    [$items, $total] = cart_total($pdo);
    if (!$items) { flash('Cart is empty.'); redirect(BASE_URL . "cart.php?date=" . urlencode($date)); }
    try {
        $pdo->beginTransaction();
        foreach ($items as $row) {
            $lock = $pdo->prepare(
                "SELECT m.daily_capacity - COALESCE(SUM(oi.quantity),0) AS remaining
                 FROM menu_items m
                 LEFT JOIN order_items oi ON oi.item_id = m.id
                 LEFT JOIN orders o ON o.id = oi.order_id
                        AND o.order_date = ? AND o.status IN ('pending','ready','picked_up')
                 WHERE m.id = ? GROUP BY m.id FOR UPDATE"
            );
            $lock->execute([$date, $row['item']['id']]);
            $r = $lock->fetch();
            if (($r ? (int)$r['remaining'] : 0) < $row['qty'])
                throw new Exception("Not enough {$row['item']['name']} for $date.");
        }
        $code = strtoupper(bin2hex(random_bytes(4)));
        $pdo->prepare('INSERT INTO orders (user_id, slot_id, order_date, pickup_code, total, payment_method) VALUES (?,?,?,?,?,?)')
            ->execute([$user['id'], $slotId, $date, $code, $total, $payment]);
        $orderId = (int)$pdo->lastInsertId();
        foreach ($items as $row) {
            $pdo->prepare('INSERT INTO order_items (order_id, item_id, quantity, unit_price) VALUES (?,?,?,?)')
                ->execute([$orderId, $row['item']['id'], $row['qty'], $row['item']['price']]);
        }
        $pdo->commit();
        log_activity($pdo, 'Placed Reservation', "Order #$orderId · Code $code · ₱$total · $payment");
        cart_clear();
        flash("Order placed! Pickup code: $code");
        redirect('my_orders.php');
    } catch (Throwable $ex) {
        $pdo->rollBack();
        flash('Could not place order: ' . $ex->getMessage());
        redirect(BASE_URL . "cart.php?date=" . urlencode($date));
    }
}

[$items, $total] = cart_total($pdo);
$slots = $pdo->query('SELECT * FROM time_slots WHERE is_active = 1 ORDER BY start_time')->fetchAll();

$title = 'Cart';
require __DIR__ . '/includes/header.php';
?>
<section class="bg-[#F5F3F3] border border-[#E4BEB9] rounded-lg px-6 py-8">
  <h1 class="font-bold text-3xl md:text-4xl" style="font-family:Chivo,sans-serif">Your Cart</h1>
  <p class="text-[#5B403D] mt-1">Pickup date: <strong class="font-mono"><?= e($date) ?></strong></p>
</section>

<?php if (!$items): ?>
  <p class="text-[#5B403D]">Your cart is empty. <a class="text-[#93000B] font-semibold underline" href="<?= e(BASE_URL) ?>dashboard.php?date=<?= urlencode($date) ?>">Browse menu →</a></p>
<?php else: ?>

<div class="bg-white border border-[#E4BEB9] rounded-lg overflow-hidden">
  <table class="w-full">
    <thead class="bg-[#F5F3F3]"><tr class="text-left text-xs font-semibold text-[#5B403D]">
      <th class="px-4 py-3">Item</th><th class="px-4 py-3">Qty</th><th class="px-4 py-3">Price</th><th class="px-4 py-3">Subtotal</th><th></th>
    </tr></thead>
    <tbody class="text-sm">
    <?php foreach ($items as $row): ?>
      <tr class="border-t border-[#E4BEB9]">
        <td class="px-4 py-3 font-semibold"><?= e($row['item']['name']) ?></td>
        <td class="px-4 py-3">
          <form method="post" class="flex items-center gap-2">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="item_id" value="<?= (int)$row['item']['id'] ?>">
            <input type="number" name="qty" value="<?= (int)$row['qty'] ?>" min="1" class="w-16 border-[#E4BEB9] rounded-md font-mono text-sm">
            <button class="text-xs px-2 py-1 rounded-md bg-[#F5F3F3] border border-[#E4BEB9]">Update</button>
          </form>
        </td>
        <td class="px-4 py-3 font-mono">₱<?= number_format((float)$row['item']['price'], 2) ?></td>
        <td class="px-4 py-3 font-mono text-[#15803D]">₱<?= number_format((float)$row['subtotal'], 2) ?></td>
        <td class="px-4 py-3 text-right">
          <form method="post">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="remove">
            <input type="hidden" name="item_id" value="<?= (int)$row['item']['id'] ?>">
            <button class="text-xs px-3 py-1.5 rounded-md bg-[#FFDAD6] text-[#93000A] font-semibold">Remove</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot class="bg-[#F5F3F3]"><tr><td colspan="3" class="px-4 py-3 font-semibold">Total</td><td colspan="2" class="px-4 py-3 font-mono font-bold text-[#15803D]">₱<?= number_format((float)$total, 2) ?></td></tr></tfoot>
  </table>
</div>

<form method="post" class="bg-white border border-[#E4BEB9] rounded-lg p-6 flex flex-col gap-4">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <input type="hidden" name="action" value="place">
  <div>
    <h2 class="font-bold text-xl mb-3" style="font-family:Chivo,sans-serif">Pickup time</h2>
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
      <?php foreach ($slots as $s): ?>
        <label class="flex items-center gap-2 px-3 py-2 bg-[#F5F3F3] rounded-md border border-[#E4BEB9] cursor-pointer text-sm font-semibold">
          <input type="radio" name="slot_id" value="<?= (int)$s['id'] ?>" required>
          <span class="font-mono"><?= e($s['label']) ?></span>
        </label>
      <?php endforeach; ?>
    </div>
  </div>
  <div>
    <h2 class="font-bold text-xl mb-3" style="font-family:Chivo,sans-serif">Payment</h2>
    <div class="grid grid-cols-2 gap-2">
      <label class="flex items-center gap-2 px-3 py-2 bg-[#F5F3F3] rounded-md border border-[#E4BEB9] cursor-pointer text-sm font-semibold">
        <input type="radio" name="payment_method" value="cash" checked> Cash on Hand
      </label>
      <label class="flex items-center gap-2 px-3 py-2 bg-[#F5F3F3] rounded-md border border-[#E4BEB9] cursor-pointer text-sm font-semibold">
        <input type="radio" name="payment_method" value="online"> Online Bank
      </label>
    </div>
  </div>
  <button class="self-start inline-flex items-center gap-1.5 px-5 py-2.5 rounded-md bg-[#93000B] text-white font-semibold">
    <span class="material-symbols-outlined text-base">check_circle</span> Confirm Order (₱<?= number_format((float)$total, 2) ?>)
  </button>
</form>

<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>