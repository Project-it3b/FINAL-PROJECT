<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
if (current_user()['role'] !== 'student') {
    if (is_admin()) redirect('admin/index.php');
    redirect('owner/index.php');
}

$date = $_GET['date'] ?? date('Y-m-d');
$activeStall = (int)($_GET['stall'] ?? 0);
$search = trim($_GET['q'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    csrf_check();
    $itemId = (int)$_POST['item_id'];
    $qty    = max(1, (int)$_POST['qty']);
    $stmt = $pdo->prepare('SELECT * FROM menu_items WHERE id = ? AND is_available = 1');
    $stmt->execute([$itemId]);
    $item = $stmt->fetch();
    if (!$item) { flash('Item not found.'); }
    else {
        $remaining = item_remaining($pdo, $itemId, $date);
        $already   = cart()[$itemId] ?? 0;
        if ($already + $qty > $remaining) flash("Only $remaining left for {$item['name']} on $date.");
        else { cart_add($itemId, $qty); flash("Added {$item['name']} x $qty to cart."); }
    }
    redirect(BASE_URL . "dashboard.php?stall=$activeStall&date=" . urlencode($date) . "&q=" . urlencode($search));
}

$stalls = $pdo->query('SELECT * FROM stalls WHERE is_open = 1 ORDER BY stall_number')->fetchAll();
if ($activeStall === 0 && $stalls) $activeStall = (int)$stalls[0]['id'];
$current = null;
foreach ($stalls as $s) if ((int)$s['id'] === $activeStall) $current = $s;

$items = [];
if ($current) {
    $sql = 'SELECT * FROM menu_items WHERE stall_id = ? AND is_available = 1';
    $args = [$activeStall];
    if ($search !== '') { $sql .= ' AND (name LIKE ? OR description LIKE ?)'; $args[] = "%$search%"; $args[] = "%$search%"; }
    $sql .= ' ORDER BY name';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($args);
    $items = $stmt->fetchAll();
}

$title = 'Menu';
require __DIR__ . '/includes/header.php';
?>
<section class="bg-[#F5F3F3] border border-[#E4BEB9] rounded-lg px-6 py-8">
  <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
    <div>
      <h1 class="font-bold text-3xl md:text-4xl" style="font-family:Chivo,sans-serif">Order Food</h1>
      <p class="text-[#5B403D] mt-1">Reserve meals ahead and skip the queue.</p>
    </div>
    <form method="get" class="flex flex-col sm:flex-row gap-3 items-end">
      <input type="hidden" name="stall" value="<?= (int)$activeStall ?>">
      <label class="block text-xs font-semibold text-[#5B403D]">Pickup date:
        <input type="date" name="date" value="<?= e($date) ?>" min="<?= date('Y-m-d') ?>" class="mt-1 border-[#E4BEB9] rounded-md font-mono text-sm">
      </label>
      <label class="block text-xs font-semibold text-[#5B403D]">Search:
        <input type="search" name="q" value="<?= e($search) ?>" class="mt-1 border-[#E4BEB9] rounded-md text-sm">
      </label>
      <button class="px-4 py-2 rounded-md bg-[#93000B] text-white font-semibold">Apply</button>
    </form>
  </div>
</section>

<div class="flex flex-wrap gap-2">
  <?php foreach ($stalls as $s): $on = (int)$s['id'] === $activeStall; ?>
    <a class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full font-semibold text-sm <?= $on ? 'bg-[#93000B] text-white shadow-sm' : 'bg-white text-[#5B403D] border border-[#E4BEB9] hover:border-[#93000B]' ?>"
       href="<?= e(BASE_URL) ?>dashboard.php?stall=<?= (int)$s['id'] ?>&date=<?= urlencode($date) ?>&q=<?= urlencode($search) ?>">
      <span class="material-symbols-outlined text-base">restaurant_menu</span><?= e($s['name']) ?>
    </a>
  <?php endforeach; ?>
</div>

<?php if ($current): ?>
<div class="flex flex-col sm:flex-row justify-between items-end gap-3 border-b border-[#E4BEB9] pb-4">
  <div>
    <h2 class="font-bold text-2xl" style="font-family:Chivo,sans-serif"><?= e($current['name']) ?></h2>
    <p class="text-[#5B403D] text-sm"><?= e($current['description']) ?></p>
  </div>
  <span class="text-sm text-[#5B403D]"><?= count($items) ?> item(s)</span>
</div>

<?php if (!$items): ?>
  <p class="text-[#5B403D]">No items available.</p>
<?php else: ?>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
  <?php foreach ($items as $it):
      $remaining = item_remaining($pdo, (int)$it['id'], $date);
      $soldOut   = $remaining <= 0;
      $maxQty    = max(1, $remaining);
  ?>
  <article class="bg-white border border-[#E4BEB9] rounded-lg p-6 shadow-sm flex flex-col gap-4 <?= $soldOut ? 'opacity-60' : '' ?>">
    <header class="flex justify-between items-start gap-2">
      <h3 class="font-bold text-lg" style="font-family:Chivo,sans-serif"><?= e($it['name']) ?></h3>
      <span class="font-mono font-semibold text-[#15803D]">₱<?= number_format((float)$it['price'], 2) ?></span>
    </header>
    <p class="text-sm text-[#5B403D]"><?= e($it['description']) ?></p>
    <div>
      <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold <?= $soldOut ? 'bg-[#FFDAD6] text-[#93000A]' : 'bg-[#DCFCE7] text-[#14532D]' ?>">
        <span class="material-symbols-outlined text-sm">inventory_2</span>
        <?= $soldOut ? 'Sold out' : $remaining . ' left for ' . e($date) ?>
      </span>
    </div>
    <footer class="flex justify-between items-center gap-3 border-t border-[#E4BEB9] pt-4">
      <?php if (!$soldOut): ?>
      <form method="post" class="flex items-center gap-3 w-full">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
        <label class="text-xs font-semibold text-[#5B403D]">Qty:
          <input type="number" name="qty" value="1" min="1" max="<?= $maxQty ?>" class="mt-1 w-16 border-[#E4BEB9] rounded-md font-mono text-sm">
        </label>
        <button class="inline-flex items-center gap-1.5 px-4 py-2 rounded-md bg-[#93000B] text-white font-semibold">
          <span class="material-symbols-outlined text-base">add_shopping_cart</span> Add
        </button>
      </form>
      <?php else: ?><span class="text-[#5B403D] text-sm">Unavailable</span><?php endif; ?>
    </footer>
  </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>