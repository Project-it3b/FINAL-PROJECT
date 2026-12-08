<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
if (!is_owner()) { if (is_admin()) redirect(BASE_URL . 'admin/index.php'); redirect(BASE_URL . 'dashboard.php'); }

$stallId = my_stall_id();
if (!$stallId) die('No stall assigned.');

$stmt = $pdo->prepare('SELECT * FROM stalls WHERE id = ?');
$stmt->execute([$stallId]);
$stall = $stmt->fetch();
if (!$stall) die('Stall not found.');

$date = $_GET['date'] ?? date('Y-m-d');
$filter = $_GET['filter'] ?? 'all';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    $oid = (int)($_POST['order_id'] ?? 0);

    if ($act === 'mark_ready') {
        $pdo->prepare("UPDATE orders SET status='ready' WHERE id=? AND status='pending'")->execute([$oid]);
        log_activity($pdo, 'Updated Order Status', "Order #$oid marked ready");
        flash("Order #$oid is READY. Enter the pickup code below to complete it.");
    } elseif ($act === 'verify_pickup') {
        $code = strtoupper(trim($_POST['pickup_code'] ?? ''));
        $chk = $pdo->prepare(
            "SELECT o.id, o.status FROM orders o
             WHERE o.id = ? AND o.pickup_code = ?
               AND EXISTS (SELECT 1 FROM order_items oi JOIN menu_items m ON m.id = oi.item_id
                           WHERE oi.order_id = o.id AND m.stall_id = ?)"
        );
        $chk->execute([$oid, $code, $stallId]);
        $order = $chk->fetch();
        if (!$order) flash('Invalid pickup code. Try again.');
        elseif ($order['status'] === 'picked_up') flash('Already picked up.');
        elseif ($order['status'] !== 'ready') flash('Order is not ready yet.');
        else {
            $pdo->prepare("UPDATE orders SET status='picked_up' WHERE id=?")->execute([$oid]);
            log_activity($pdo, 'Verified Pickup', "Order #$oid picked up");
            flash("Pickup VERIFIED. Order #$oid complete.");
        }
    } elseif ($act === 'mark_paid') {
        $pdo->prepare("UPDATE orders SET is_paid=1 WHERE id=?")->execute([$oid]);
        log_activity($pdo, 'Marked Order Paid', "Order #$oid paid");
        flash('Order marked paid.');
    } elseif ($act === 'toggle_stall') {
        $pdo->prepare('UPDATE stalls SET is_open = 1 - is_open WHERE id = ?')->execute([$stallId]);
        flash('Stall updated.');
    }
    redirect(BASE_URL . "owner/index.php?date=$date&filter=$filter");
}

$stmt = $pdo->prepare(
    "SELECT DISTINCT o.*, u.full_name, ts.label AS slot_label
     FROM orders o JOIN users u ON u.id = o.user_id
     JOIN time_slots ts ON ts.id = o.slot_id
     JOIN order_items oi ON oi.order_id = o.id
     JOIN menu_items m ON m.id = oi.item_id
     WHERE o.order_date = ? AND m.stall_id = ?
     ORDER BY ts.start_time, o.created_at"
);
$stmt->execute([$date, $stallId]);
$allOrders = $stmt->fetchAll();
$orders = $filter === 'all' ? $allOrders : array_values(array_filter($allOrders, fn($o) => $o['status'] === $filter));
$pendingCount = count(array_filter($allOrders, fn($o) => $o['status'] === 'pending'));
$readyCount   = count(array_filter($allOrders, fn($o) => $o['status'] === 'ready'));

$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(oi.quantity * oi.unit_price),0) AS revenue, COALESCE(SUM(oi.quantity),0) AS portions
     FROM order_items oi JOIN orders o ON o.id = oi.order_id JOIN menu_items m ON m.id = oi.item_id
     WHERE m.stall_id = ? AND o.order_date = ? AND o.status IN ('pending','ready','picked_up')"
);
$stmt->execute([$stallId, $date]);
$sales = $stmt->fetch();

$title = 'Orders';
require __DIR__ . '/../includes/header.php';
?>
<section class="bg-[#F5F3F3] border border-[#E4BEB9] rounded-lg px-6 py-8">
  <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
    <div>
      <div class="flex items-center gap-3">
        <h1 class="font-bold text-3xl md:text-4xl" style="font-family:Chivo,sans-serif"><?= e($stall['name']) ?></h1>
        <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $stall['is_open'] ? 'bg-[#DCFCE7] text-[#14532D]' : 'bg-[#FFDAD6] text-[#93000A]' ?>"><?= $stall['is_open'] ? 'Accepting Orders' : 'Paused' ?></span>
      </div>
      <p class="text-[#5B403D] mt-1">Click <strong>Mark Ready</strong>, then enter the student's pickup code to complete the order.</p>
    </div>
    <div class="flex flex-col sm:flex-row items-end gap-3">
      <form method="get" class="flex items-end gap-2">
        <label class="block text-xs font-semibold text-[#5B403D]">Date:
          <input type="date" name="date" value="<?= e($date) ?>" class="mt-1 border-[#E4BEB9] rounded-md font-mono text-sm">
        </label>
        <button class="px-3 py-2 rounded-md bg-[#93000B] text-white font-semibold text-sm">Load</button>
      </form>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="toggle_stall">
        <button class="px-4 py-2.5 rounded-md bg-white border border-[#E4BEB9] text-[#93000B] font-semibold">
          <?= $stall['is_open'] ? 'Pause Orders' : 'Resume Orders' ?>
        </button>
      </form>
    </div>
  </div>
</section>

<section class="grid grid-cols-1 sm:grid-cols-3 gap-6">
  <div class="bg-white border border-[#E4BEB9] rounded-lg p-6">
    <div class="text-xs font-semibold text-[#5B403D]">Pending Prep</div>
    <div class="font-bold text-3xl font-mono"><?= $pendingCount ?></div>
  </div>
  <div class="bg-white border border-[#E4BEB9] rounded-lg p-6">
    <div class="text-xs font-semibold text-[#5B403D]">Ready for Pickup</div>
    <div class="font-bold text-3xl font-mono"><?= $readyCount ?></div>
  </div>
  <div class="bg-white border border-[#E4BEB9] rounded-lg p-6">
    <div class="text-xs font-semibold text-[#5B403D]">Sales (<?= e($date) ?>)</div>
    <div class="font-bold text-3xl font-mono text-[#15803D]">₱<?= number_format((float)$sales['revenue'], 2) ?></div>
  </div>
</section>

<div class="flex items-center justify-between gap-3 border-b border-[#E4BEB9] pb-4">
  <h2 class="font-bold text-2xl" style="font-family:Chivo,sans-serif">Incoming Orders</h2>
  <div class="flex flex-wrap gap-1">
    <a href="?date=<?= e($date) ?>&filter=all" class="px-3 py-1.5 rounded-full text-xs font-semibold <?= $filter==='all'?'bg-[#93000B] text-white':'bg-white border border-[#E4BEB9]' ?>">All (<?= count($allOrders) ?>)</a>
    <a href="?date=<?= e($date) ?>&filter=pending" class="px-3 py-1.5 rounded-full text-xs font-semibold <?= $filter==='pending'?'bg-[#93000B] text-white':'bg-white border border-[#E4BEB9]' ?>">Pending</a>
    <a href="?date=<?= e($date) ?>&filter=ready" class="px-3 py-1.5 rounded-full text-xs font-semibold <?= $filter==='ready'?'bg-[#93000B] text-white':'bg-white border border-[#E4BEB9]' ?>">Ready</a>
  </div>
</div>

<?php if (!$orders): ?>
  <p class="text-[#5B403D]">No orders for this filter.</p>
<?php else: ?>
<div class="flex flex-col gap-4">
  <?php foreach ($orders as $o):
      $its = $pdo->prepare("SELECT oi.*, m.name FROM order_items oi JOIN menu_items m ON m.id = oi.item_id WHERE oi.order_id = ? AND m.stall_id = ?");
      $its->execute([$o['id'], $stallId]);
      $myItems = $its->fetchAll();
      $sub = 0; foreach ($myItems as $mi) $sub += $mi['quantity'] * $mi['unit_price'];
  ?>
    <article class="bg-white border border-[#E4BEB9] rounded-lg p-6 flex flex-col gap-3">
      <header class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
          <span class="font-mono text-sm font-semibold">#ORD-<?= (int)$o['id'] ?></span>
          <span class="font-semibold"><?= e($o['full_name']) ?></span>
        </div>
        <div class="flex items-center gap-2">
          <?php
            $sc = 'bg-[#E9E8E8] text-[#4B5563]';
            if ($o['status'] === 'pending') $sc = 'bg-[#FFDAD6] text-[#93000A]';
            if ($o['status'] === 'ready')   $sc = 'bg-[#DCFCE7] text-[#14532D]';
          ?>
          <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $sc ?>"><?= e(str_replace('_',' ', $o['status'])) ?></span>
          <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $o['is_paid'] ? 'bg-[#DCFCE7] text-[#14532D]' : 'bg-[#FFDAD6] text-[#93000A]' ?>">
            <?= $o['is_paid'] ? 'PAID' : 'UNPAID' ?> · <?= e($o['payment_method']) ?>
          </span>
        </div>
      </header>
      <p class="text-sm"><?php $i=0; foreach ($myItems as $mi): $i++; ?><?= (int)$mi['quantity'] ?>x <?= e($mi['name']) ?><?= $i < count($myItems) ? ', ' : '' ?><?php endforeach; ?></p>
      <p class="text-xs text-[#5B403D] font-mono">Pickup: <?= e($o['slot_label']) ?></p>

      <footer class="flex flex-col gap-3 border-t border-[#E4BEB9] pt-3">
        <div class="flex items-center justify-between gap-3">
          <span class="font-mono font-semibold text-[#15803D]">₱<?= number_format($sub, 2) ?></span>
          <?php if (!$o['is_paid']): ?>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
              <input type="hidden" name="action" value="mark_paid">
              <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
              <button class="text-xs px-3 py-1.5 rounded-md bg-[#FEF3C7] text-[#92400E] font-semibold">Mark Paid</button>
            </form>
          <?php endif; ?>
        </div>

        <?php if ($o['status'] === 'pending'): ?>
          <form method="post">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="mark_ready">
            <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
            <button class="text-sm px-4 py-2 rounded-md bg-[#93000B] text-white font-semibold">Mark Ready</button>
          </form>

        <?php elseif ($o['status'] === 'ready'): ?>
          <form method="post" class="bg-[#F5F3F3] border-2 border-[#15803D] rounded-md p-4 flex flex-col sm:flex-row gap-2 items-stretch sm:items-end">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="verify_pickup">
            <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
            <label class="flex-1 text-xs font-bold text-[#14532D] uppercase tracking-wide">Verify Pickup Code
              <input type="text" name="pickup_code" required style="text-transform:uppercase;letter-spacing:2px" placeholder="ENTER STUDENT'S CODE" class="mt-1 w-full border-[#E4BEB9] rounded-md font-mono text-lg px-3 py-2">
            </label>
            <button class="text-sm px-5 py-3 rounded-md bg-[#15803D] text-white font-bold">Verify &amp; Complete</button>
          </form>
        <?php elseif ($o['status'] === 'picked_up'): ?>
          <p class="text-xs text-[#14532D] font-semibold flex items-center gap-1">
            <span class="material-symbols-outlined text-sm">check_circle</span> Pickup verified — order complete
          </p>
        <?php endif; ?>
      </footer>
    </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>