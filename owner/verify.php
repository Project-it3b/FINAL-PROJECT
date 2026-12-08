<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

if (!is_owner()) {
    http_response_code(403);
    die('Forbidden: pickup verification is restricted to stall owners.');
}

$stallId = my_stall_id();
if (!$stallId) die('No stall assigned.');

$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $code = strtoupper(trim($_POST['pickup_code'] ?? ''));
    $stmt = $pdo->prepare(
        "SELECT o.id, o.pickup_code, o.status FROM orders o
         WHERE o.pickup_code = ?
           AND EXISTS (SELECT 1 FROM order_items oi JOIN menu_items m ON m.id = oi.item_id
                       WHERE oi.order_id = o.id AND m.stall_id = ?)"
    );
    $stmt->execute([$code, $stallId]);
    $order = $stmt->fetch();

    if (!$order) $result = ['ok' => false, 'msg' => 'Code not found for your stall.'];
    elseif ($order['status'] === 'picked_up') $result = ['ok' => false, 'msg' => 'Already picked up.'];
    elseif ($order['status'] !== 'ready') $result = ['ok' => false, 'msg' => 'Order is not ready yet (status: ' . $order['status'] . ').'];
    else {
        $pdo->prepare("UPDATE orders SET status='picked_up' WHERE id = ?")->execute([$order['id']]);
        log_activity($pdo, 'Verified Pickup', "Order #{$order['id']} picked up via code $code");
        $result = ['ok' => true, 'order' => $order];
    }
}

$title = 'Verify Pickup';
require __DIR__ . '/../includes/header.php';
?>
<section class="bg-[#F5F3F3] border border-[#E4BEB9] rounded-lg px-6 py-8">
  <h1 class="font-bold text-3xl md:text-4xl" style="font-family:Chivo,sans-serif">Verify Pickup</h1>
  <p class="text-[#5B403D] mt-1">Enter the student's 8-character pickup code.</p>
</section>

<form method="post" class="bg-white border border-[#E4BEB9] rounded-lg p-6 flex flex-col sm:flex-row gap-3 items-end">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <label class="flex-1 text-xs font-bold text-[#5B403D] uppercase tracking-wide">Pickup Code
    <input type="text" name="pickup_code" required autofocus style="text-transform:uppercase;letter-spacing:2px" placeholder="AB12CD34" class="mt-1 w-full border-[#E4BEB9] rounded-md font-mono text-lg px-3 py-2">
  </label>
  <button class="px-5 py-2.5 rounded-md bg-[#15803D] text-white font-bold">Verify &amp; Mark Picked Up</button>
</form>

<?php if ($result): ?>
  <?php if ($result['ok']): ?>
    <div class="bg-[#DCFCE7] border border-[#15803D]/30 rounded-lg p-6">
      <h2 class="font-bold text-xl text-[#14532D] flex items-center gap-2"><span class="material-symbols-outlined">check_circle</span> Verified</h2>
      <p class="text-[#14532D]">Order #<?= (int)$result['order']['id'] ?> marked as picked up.</p>
    </div>
  <?php else: ?>
    <div class="bg-[#FFDAD6] text-[#93000A] border border-[#BA1A1A]/20 rounded-lg p-4"><?= e($result['msg']) ?></div>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>