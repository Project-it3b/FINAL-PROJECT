<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
if (current_user()['role'] !== 'student') { if (is_admin()) redirect('admin/index.php'); redirect('owner/index.php'); }

$user = current_user();
$stmt = $pdo->prepare("SELECT o.*, s.label AS slot_label FROM orders o JOIN time_slots s ON s.id = o.slot_id WHERE o.user_id = ? ORDER BY o.order_date DESC, o.created_at DESC");
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();

$itemsByOrder = [];
if ($orders) {
    $ids = array_column($orders, 'id');
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $q = $pdo->prepare("SELECT oi.*, m.name, st.stall_number FROM order_items oi JOIN menu_items m ON m.id = oi.item_id JOIN stalls st ON st.id = m.stall_id WHERE oi.order_id IN ($in)");
    $q->execute($ids);
    foreach ($q->fetchAll() as $r) $itemsByOrder[$r['order_id']][] = $r;
}

$title = 'My Orders';
require __DIR__ . '/includes/header.php';
?>
<section class="bg-[#F5F3F3] border border-[#E4BEB9] rounded-lg px-6 py-8">
  <h1 class="font-bold text-3xl md:text-4xl" style="font-family:Chivo,sans-serif">My Orders</h1>
  <p class="text-[#5B403D] mt-1">Show your pickup code to the stall owner when collecting.</p>
</section>

<?php if (!$orders): ?>
  <p class="text-[#5B403D]">No orders yet. <a class="text-[#93000B] font-semibold underline" href="<?= e(BASE_URL) ?>dashboard.php">Browse stalls →</a></p>
<?php else: ?>
  <?php foreach ($orders as $o): ?>
    <div class="bg-white border border-[#E4BEB9] rounded-lg p-6 flex flex-col gap-3">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
          <span class="text-xs font-semibold text-[#5B403D]">Pickup code:</span>
          <span class="font-mono font-bold tracking-widest bg-[#303031] text-white px-2 py-1 rounded-md"><?= e($o['pickup_code']) ?></span>
        </div>
        <div class="text-sm"><strong><?= e($o['order_date']) ?></strong> · <?= e($o['slot_label']) ?></div>
        <div class="flex items-center gap-2">
          <?php
            $sc = 'bg-[#E9E8E8] text-[#4B5563]';
            if ($o['status'] === 'pending')   $sc = 'bg-[#FEF3C7] text-[#92400E]';
            if ($o['status'] === 'ready')     $sc = 'bg-[#DBEAFE] text-[#1E40AF]';
            if ($o['status'] === 'picked_up') $sc = 'bg-[#DCFCE7] text-[#14532D]';
          ?>
          <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $sc ?>"><?= e(str_replace('_',' ', $o['status'])) ?></span>
          <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $o['is_paid'] ? 'bg-[#DCFCE7] text-[#14532D]' : 'bg-[#FFDAD6] text-[#93000A]' ?>">
            <?= $o['is_paid'] ? 'PAID' : 'UNPAID' ?> · <?= e($o['payment_method']) ?>
          </span>
        </div>
      </div>
      <ul class="text-sm text-[#5B403D] list-disc pl-5">
        <?php foreach ($itemsByOrder[$o['id']] ?? [] as $it): ?>
          <li>Stall <?= (int)$it['stall_number'] ?> — <?= e($it['name']) ?> x <?= (int)$it['quantity'] ?> (₱<?= number_format((float)$it['unit_price'], 2) ?>)</li>
        <?php endforeach; ?>
      </ul>
      <div class="flex justify-between items-center border-t border-[#E4BEB9] pt-3">
        <span>Total: <strong class="font-mono text-[#15803D]">₱<?= number_format((float)$o['total'], 2) ?></strong></span>
        <?php if ($o['status'] === 'pending' && $o['order_date'] >= date('Y-m-d')): ?>
          <form method="post" action="<?= e(BASE_URL) ?>cancel.php">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
            <button class="text-xs px-3 py-1.5 rounded-md bg-[#FFDAD6] text-[#93000A] font-semibold">Cancel Order</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>