<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
if (!is_owner()) {
    http_response_code(403);
    die('Forbidden: stall owners only.');
}

$stallId = my_stall_id();
$date = $_GET['date'] ?? date('Y-m-d');

$stmt = $pdo->prepare(
    "SELECT o.id, o.pickup_code, o.payment_method, o.is_paid, o.status,
            COALESCE(SUM(oi.quantity * oi.unit_price),0) AS stall_total,
            COALESCE(SUM(oi.quantity),0) AS portions
     FROM orders o JOIN order_items oi ON oi.order_id = o.id JOIN menu_items m ON m.id = oi.item_id
     WHERE m.stall_id = ? AND o.order_date = ? AND o.status IN ('pending','ready','picked_up')
     GROUP BY o.id ORDER BY o.created_at DESC"
);
$stmt->execute([$stallId, $date]);
$rows = $stmt->fetchAll();
$total = 0; $paid = 0; $unpaid = 0;
foreach ($rows as $r) { $total += $r['stall_total']; if ($r['is_paid']) $paid += $r['stall_total']; else $unpaid += $r['stall_total']; }

$title = 'Sales';
require __DIR__ . '/../includes/header.php';
?>
<section class="bg-[#F5F3F3] border border-[#E4BEB9] rounded-lg px-6 py-8">
  <div class="flex flex-col sm:flex-row justify-between items-end gap-3">
    <div><h1 class="font-bold text-3xl md:text-4xl" style="font-family:Chivo,sans-serif">Sales Summary</h1></div>
    <form method="get" class="flex items-end gap-2">
      <label class="block text-xs font-semibold text-[#5B403D]">Date: <input type="date" name="date" value="<?= e($date) ?>" class="mt-1 border-[#E4BEB9] rounded-md font-mono text-sm"></label>
      <button class="px-3 py-2 rounded-md bg-[#93000B] text-white font-semibold text-sm">Load</button>
    </form>
  </div>
</section>

<section class="grid grid-cols-1 sm:grid-cols-3 gap-6">
  <div class="bg-white border border-[#E4BEB9] rounded-lg p-6"><div class="text-xs font-semibold text-[#5B403D]">Total</div><div class="font-bold text-3xl font-mono text-[#15803D] mt-1">₱<?= number_format($total, 2) ?></div></div>
  <div class="bg-white border border-[#E4BEB9] rounded-lg p-6"><div class="text-xs font-semibold text-[#5B403D]">Paid</div><div class="font-bold text-3xl font-mono text-[#15803D] mt-1">₱<?= number_format($paid, 2) ?></div></div>
  <div class="bg-white border border-[#E4BEB9] rounded-lg p-6"><div class="text-xs font-semibold text-[#5B403D]">Unpaid</div><div class="font-bold text-3xl font-mono text-[#93000A] mt-1">₱<?= number_format($unpaid, 2) ?></div></div>
</section>

<div class="bg-white border border-[#E4BEB9] rounded-lg overflow-hidden">
  <table class="w-full text-sm">
    <thead class="bg-[#F5F3F3] text-left text-xs font-semibold text-[#5B403D]">
      <tr><th class="px-4 py-3">Code</th><th class="px-4 py-3">Portions</th><th class="px-4 py-3">Total</th><th class="px-4 py-3">Payment</th><th class="px-4 py-3">Status</th></tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr class="border-t border-[#E4BEB9]">
        <td class="px-4 py-3 font-mono"><?= e($r['pickup_code']) ?></td>
        <td class="px-4 py-3"><?= (int)$r['portions'] ?></td>
        <td class="px-4 py-3 font-mono text-[#15803D]">₱<?= number_format((float)$r['stall_total'], 2) ?></td>
        <td class="px-4 py-3"><span class="px-2 py-1 rounded-full text-xs font-semibold <?= $r['is_paid'] ? 'bg-[#DCFCE7] text-[#14532D]' : 'bg-[#FFDAD6] text-[#93000A]' ?>"><?= $r['is_paid'] ? 'PAID' : 'UNPAID' ?> · <?= e($r['payment_method']) ?></span></td>
        <td class="px-4 py-3 text-xs font-semibold"><?= e(str_replace('_',' ', $r['status'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>