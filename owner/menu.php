<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
if (!is_owner()) {
    http_response_code(403);
    die('Forbidden: stall owners only.');
}

$stallId = my_stall_id();
if (!$stallId) die('No stall assigned.');

$stmt = $pdo->prepare('SELECT * FROM stalls WHERE id = ?');
$stmt->execute([$stallId]);
$stall = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';

    if ($act === 'add') {
        $pdo->prepare('INSERT INTO menu_items (stall_id, name, description, price, daily_capacity) VALUES (?,?,?,?,?)')
            ->execute([$stallId, $_POST['name'], $_POST['description'], (float)$_POST['price'], (int)$_POST['daily_capacity']]);
        log_activity($pdo, 'Added Menu Item', $_POST['name']);
        flash('Item added.');
    } elseif ($act === 'update') {
        $pdo->prepare('UPDATE menu_items SET name=?, description=?, price=?, daily_capacity=?, is_available=? WHERE id=? AND stall_id=?')
            ->execute([$_POST['name'], $_POST['description'], (float)$_POST['price'], (int)$_POST['daily_capacity'], isset($_POST['is_available'])?1:0, (int)$_POST['id'], $stallId]);
        flash('Item updated.');
    } elseif ($act === 'delete') {
        $pdo->prepare('DELETE FROM menu_items WHERE id = ? AND stall_id = ?')->execute([(int)$_POST['id'], $stallId]);
        flash('Item deleted.');
    }
    header('Location: menu.php'); exit;
}

$stmt = $pdo->prepare('SELECT * FROM menu_items WHERE stall_id = ? ORDER BY name');
$stmt->execute([$stallId]);
$items = $stmt->fetchAll();
$date = date('Y-m-d');

$title = 'Menu & Stock';
require __DIR__ . '/../includes/header.php';
?>
<section class="bg-[#F5F3F3] border border-[#E4BEB9] rounded-lg px-6 py-8">
  <h1 class="font-bold text-3xl md:text-4xl" style="font-family:Chivo,sans-serif"><?= e($stall['name']) ?> — Menu &amp; Stock</h1>
</section>

<div class="bg-white border border-[#E4BEB9] rounded-lg p-6">
  <h2 class="font-bold text-xl mb-4" style="font-family:Chivo,sans-serif">Add New Item</h2>
  <form method="post" class="grid grid-cols-1 md:grid-cols-4 gap-3">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="add">
    <label class="text-xs font-semibold text-[#5B403D]">Name <input type="text" name="name" required class="mt-1 w-full border-[#E4BEB9] rounded-md text-sm"></label>
    <label class="text-xs font-semibold text-[#5B403D]">Description <input type="text" name="description" class="mt-1 w-full border-[#E4BEB9] rounded-md text-sm"></label>
    <label class="text-xs font-semibold text-[#5B403D]">Price <input type="number" step="0.01" min="0" name="price" required class="mt-1 w-full border-[#E4BEB9] rounded-md text-sm"></label>
    <label class="text-xs font-semibold text-[#5B403D]">Daily Cap <input type="number" min="1" name="daily_capacity" value="50" required class="mt-1 w-full border-[#E4BEB9] rounded-md text-sm"></label>
    <div class="md:col-span-4"><button class="px-5 py-2.5 rounded-md bg-[#93000B] text-white font-semibold">Add</button></div>
  </form>
</div>

<h2 class="font-bold text-2xl" style="font-family:Chivo,sans-serif">Current Items</h2>
<?php if (!$items): ?>
  <p class="text-[#5B403D]">No items yet.</p>
<?php else: ?>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <?php foreach ($items as $it): $rem = item_remaining($pdo, (int)$it['id'], $date); ?>
    <article class="bg-white border border-[#E4BEB9] rounded-lg p-6 flex flex-col gap-3">
      <form method="post" class="flex flex-col gap-3">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
        <div class="flex justify-between items-start gap-2">
          <input type="text" name="name" value="<?= e($it['name']) ?>" required class="font-bold text-lg border-0 p-0 focus:ring-0 w-full" style="font-family:Chivo,sans-serif">
          <span class="font-mono text-[#15803D] text-sm">₱<?= number_format((float)$it['price'], 2) ?></span>
        </div>
        <input type="text" name="description" value="<?= e($it['description']) ?>" class="text-sm text-[#5B403D] border-0 p-0 focus:ring-0">
        <div class="grid grid-cols-2 gap-3">
          <label class="text-xs font-semibold text-[#5B403D]">Price <input type="number" step="0.01" min="0" name="price" value="<?= e($it['price']) ?>" required class="mt-1 w-full border-[#E4BEB9] rounded-md text-sm"></label>
          <label class="text-xs font-semibold text-[#5B403D]">Daily Cap <input type="number" min="1" name="daily_capacity" value="<?= (int)$it['daily_capacity'] ?>" required class="mt-1 w-full border-[#E4BEB9] rounded-md text-sm"></label>
        </div>
        <label class="flex items-center gap-2 text-sm font-semibold text-[#5B403D]"><input type="checkbox" name="is_available" <?= $it['is_available'] ? 'checked' : '' ?>> Available</label>
        <div class="flex justify-between items-center border-t border-[#E4BEB9] pt-3">
          <span class="text-xs text-[#5B403D]">Remaining: <strong><?= $rem ?></strong></span>
          <button class="px-3 py-1.5 rounded-md bg-[#93000B] text-white text-sm font-semibold">Save</button>
        </div>
      </form>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
        <button class="text-xs px-3 py-1.5 rounded-md bg-[#FFDAD6] text-[#93000A] font-semibold">Remove</button>
      </form>
    </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>