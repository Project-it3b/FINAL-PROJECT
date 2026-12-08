<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
if (!is_admin()) { if (is_owner()) redirect(BASE_URL . 'owner/index.php'); redirect(BASE_URL . 'dashboard.php'); }

$stats = $pdo->query(
    "SELECT
       (SELECT COUNT(*) FROM orders WHERE order_date = CURDATE() AND status IN ('pending','ready')) AS open_today,
       (SELECT COUNT(*) FROM orders WHERE status = 'picked_up') AS picked_total,
       (SELECT COUNT(*) FROM orders WHERE status = 'picked_up' AND order_date = CURDATE()) AS picked_today,
       (SELECT COUNT(*) FROM users WHERE role = 'student') AS students,
       (SELECT COUNT(*) FROM users WHERE role = 'stall_owner') AS owners"
)->fetch();

$today = date('Y-m-d');
$revStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(oi.quantity * oi.unit_price),0) AS revenue, COALESCE(SUM(oi.quantity),0) AS portions
     FROM order_items oi JOIN orders o ON o.id = oi.order_id
     WHERE o.order_date = ? AND o.status IN ('pending','ready','picked_up')"
);
$revStmt->execute([$today]);
$revenue = $revStmt->fetch();

$perStall = $pdo->prepare(
    "SELECT s.stall_number, s.name,
            COALESCE(SUM(oi.quantity * oi.unit_price),0) AS revenue,
            COALESCE(SUM(oi.quantity),0) AS portions,
            COUNT(DISTINCT o.id) AS orders
     FROM stalls s
     LEFT JOIN menu_items m ON m.stall_id = s.id
     LEFT JOIN order_items oi ON oi.item_id = m.id
     LEFT JOIN orders o ON o.id = oi.order_id AND o.order_date = ? AND o.status IN ('pending','ready','picked_up')
     GROUP BY s.id ORDER BY s.stall_number"
);
$perStall->execute([$today]);
$stallRows = $perStall->fetchAll();

$last7 = $pdo->prepare(
    "SELECT o.order_date, COALESCE(SUM(oi.quantity * oi.unit_price),0) AS revenue
     FROM orders o LEFT JOIN order_items oi ON oi.order_id = o.id
     WHERE o.order_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND o.status IN ('pending','ready','picked_up')
     GROUP BY o.order_date"
);
$last7->execute();
$dailyMap = [];
foreach ($last7->fetchAll() as $r) $dailyMap[$r['order_date']] = (float)$r['revenue'];
$chart = [];
for ($i = 6; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i days")); $chart[] = ['date' => $d, 'revenue' => $dailyMap[$d] ?? 0]; }
$maxRev = 0.01;
foreach ($chart as $c) if ($c['revenue'] > $maxRev) $maxRev = $c['revenue'];

$title = 'Overview';
require __DIR__ . '/../includes/header.php';
?>
<section class="bg-[#F5F3F3] border border-[#E4BEB9] rounded-lg px-6 py-8">
  <h1 class="font-bold text-3xl md:text-4xl" style="font-family:Chivo,sans-serif">Admin Overview</h1>
  <p class="text-[#5B403D] mt-1">Read-only platform statistics.</p>
</section>

<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
  <div class="bg-white border border-[#E4BEB9] rounded-lg p-6 text-center"><div class="font-bold text-3xl font-mono text-[#93000B]"><?= (int)$stats['open_today'] ?></div><div class="text-xs text-[#5B403D]">Open orders today</div></div>
  <div class="bg-white border border-[#E4BEB9] rounded-lg p-6 text-center"><div class="font-bold text-3xl font-mono text-[#93000B]"><?= (int)$stats['picked_today'] ?></div><div class="text-xs text-[#5B403D]">Picked up today</div></div>
  <div class="bg-white border border-[#E4BEB9] rounded-lg p-6 text-center"><div class="font-bold text-3xl font-mono text-[#93000B]"><?= (int)$stats['picked_total'] ?></div><div class="text-xs text-[#5B403D]">Total picked up (all time)</div></div>
  <div class="bg-white border border-[#E4BEB9] rounded-lg p-6 text-center"><div class="font-bold text-3xl font-mono text-[#93000B]"><?= (int)$stats['students'] ?></div><div class="text-xs text-[#5B403D]">Registered students</div></div>
</section>

<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
  <div class="bg-white border border-[#E4BEB9] rounded-lg p-6 text-center"><div class="font-bold text-3xl font-mono text-[#15803D]">₱<?= number_format((float)$revenue['revenue'], 2) ?></div><div class="text-xs text-[#5B403D]">Revenue today</div></div>
  <div class="bg-white border border-[#E4BEB9] rounded-lg p-6 text-center"><div class="font-bold text-3xl font-mono text-[#15803D]"><?= (int)$revenue['portions'] ?></div><div class="text-xs text-[#5B403D]">Portions today</div></div>
  <div class="bg-white border border-[#E4BEB9] rounded-lg p-6 text-center"><div class="font-bold text-3xl font-mono text-[#93000B]"><?= (int)$stats['owners'] ?></div><div class="text-xs text-[#5B403D]">Stall owners</div></div>
  <div class="bg-white border border-[#E4BEB9] rounded-lg p-6 text-center"><div class="font-bold text-3xl font-mono text-[#93000B]">6</div><div class="text-xs text-[#5B403D]">Stalls total</div></div>
</section>

<section class="bg-white border border-[#E4BEB9] rounded-lg p-6">
  <h2 class="font-bold text-2xl mb-4" style="font-family:Chivo,sans-serif">Revenue — Last 7 Days</h2>
  <div class="flex items-end justify-between gap-3 h-56 border-b-2 border-[#E4BEB9] pb-2">
    <?php foreach ($chart as $c):
        $height = $maxRev > 0 ? max(2, ($c['revenue'] / $maxRev) * 100) : 2;
    ?>
      <div class="flex-1 flex flex-col items-center justify-end h-full gap-1">
        <span class="font-mono text-xs text-[#5B403D]">₱<?= number_format($c['revenue'], 0) ?></span>
        <div class="w-full bg-[#93000B] rounded-t-sm" style="height: <?= $height ?>%"></div>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="flex justify-between gap-3 mt-2">
    <?php foreach ($chart as $c): ?>
      <div class="flex-1 text-center font-mono text-xs text-[#5B403D]"><?= date('M j', strtotime($c['date'])) ?></div>
    <?php endforeach; ?>
  </div>
</section>

<section>
  <h2 class="font-bold text-2xl mb-4" style="font-family:Chivo,sans-serif">Today's Sales per Stall (<?= e($today) ?>)</h2>
  <div class="bg-white border border-[#E4BEB9] rounded-lg overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-[#F5F3F3] text-left text-xs font-semibold text-[#5B403D]">
        <tr><th class="px-4 py-3">Stall</th><th class="px-4 py-3">Orders</th><th class="px-4 py-3">Portions</th><th class="px-4 py-3">Revenue</th></tr>
      </thead>
      <tbody>
      <?php foreach ($stallRows as $s): ?>
        <tr class="border-t border-[#E4BEB9]">
          <td class="px-4 py-3 font-semibold"><?= e($s['name']) ?></td>
          <td class="px-4 py-3"><?= (int)$s['orders'] ?></td>
          <td class="px-4 py-3"><?= (int)$s['portions'] ?></td>
          <td class="px-4 py-3 font-mono text-[#15803D]">₱<?= number_format((float)$s['revenue'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>