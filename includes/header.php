<?php
$user = current_user();
$cartCount = array_sum(cart());
$role = $user['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'Campus Canteen') ?></title>
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Chivo:wght@700&family=Sora:wght@400;600&family=Source+Code+Pro:wght@600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <style>
    .material-symbols-outlined { display:inline-block;width:1em;height:1em;line-height:1 !important;box-sizing:content-box;overflow:hidden;white-space:nowrap;direction:ltr;vertical-align:middle; }
    input[type=number]::-webkit-inner-spin-button, input[type=number]::-webkit-outer-spin-button { -webkit-appearance:none;margin:0; }
    input[type=number] { -moz-appearance:textfield; }
  </style>
</head>
<body class="bg-[#FBF9F9] text-[#1B1C1C] antialiased" style="font-family:Sora,system-ui,sans-serif">

<header class="sticky top-0 z-30 bg-[#93000B] text-white shadow-sm">
  <div class="max-w-7xl mx-auto px-6 h-16 flex items-center justify-between gap-4">
    <a href="<?= e(BASE_URL) ?><?= $role==='stall_owner' ? 'owner/index.php' : ($role==='admin' ? 'admin/index.php' : 'dashboard.php') ?>" class="inline-flex items-center gap-2">
      <span class="inline-flex items-center justify-center w-9 h-9 rounded-md bg-[#B91C1C]">
        <span class="material-symbols-outlined text-xl" style="font-variation-settings:'FILL' 1">restaurant</span>
      </span>
      <span class="font-bold text-xl" style="font-family:Chivo,sans-serif">
        <?= $role==='stall_owner' ? 'Canteen · Stall Portal' : ($role==='admin' ? 'Canteen · Admin Console' : 'Canteen') ?>
      </span>
    </a>

    <?php if ($user): ?>
    <nav class="flex items-center gap-1 sm:gap-2 flex-wrap">

      <?php if ($role === 'student'): ?>
        <a href="<?= e(BASE_URL) ?>dashboard.php" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md hover:bg-[#B91C1C] font-semibold text-sm"><span class="material-symbols-outlined text-base">menu_book</span> Menu</a>
        <a href="<?= e(BASE_URL) ?>cart.php" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md hover:bg-[#B91C1C] font-semibold text-sm"><span class="material-symbols-outlined text-base">shopping_cart</span> Cart (<?= (int)$cartCount ?>)</a>
        <a href="<?= e(BASE_URL) ?>my_orders.php" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md hover:bg-[#B91C1C] font-semibold text-sm"><span class="material-symbols-outlined text-base">receipt_long</span> My Orders</a>
      <?php endif; ?>

      <?php /* ===== STALL OWNER ===== */ ?>
      <?php if ($role === 'stall_owner'): ?>
        <a href="<?= e(BASE_URL) ?>owner/index.php" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md hover:bg-[#B91C1C] font-semibold text-sm"><span class="material-symbols-outlined text-base">receipt_long</span> Orders</a>
        <a href="<?= e(BASE_URL) ?>owner/menu.php" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md hover:bg-[#B91C1C] font-semibold text-sm"><span class="material-symbols-outlined text-base">inventory_2</span> Menu &amp; Stock</a>
        <a href="<?= e(BASE_URL) ?>owner/sales.php" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md hover:bg-[#B91C1C] font-semibold text-sm"><span class="material-symbols-outlined text-base">payments</span> Sales</a>
        <a href="<?= e(BASE_URL) ?>owner/verify.php" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md hover:bg-[#B91C1C] font-semibold text-sm"><span class="material-symbols-outlined text-base">qr_code_scanner</span> Verify Pickup</a>
      <?php endif; ?>

      <?php /* ===== ADMIN — STATS ONLY ===== */ ?>
      <?php if ($role === 'admin'): ?>
        <a href="<?= e(BASE_URL) ?>admin/index.php" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md hover:bg-[#B91C1C] font-semibold text-sm"><span class="material-symbols-outlined text-base">dashboard</span> Overview</a>
        <a href="<?= e(BASE_URL) ?>admin/activity.php" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md hover:bg-[#B91C1C] font-semibold text-sm"><span class="material-symbols-outlined text-base">history</span> Activity &amp; Sessions</a>
      <?php endif; ?>

      <div class="h-5 w-px bg-white/25 hidden sm:block"></div>
      <a href="<?= e(BASE_URL) ?>logout.php" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md hover:bg-[#B91C1C] font-semibold text-sm"><span class="material-symbols-outlined text-base">logout</span> Logout (<?= e($user['name']) ?>)</a>
    </nav>
    <?php endif; ?>
  </div>
</header>

<main class="flex-1 max-w-7xl w-full mx-auto px-6 py-8 flex flex-col gap-8">
<?php if ($m = flash()): ?>
  <div class="flex items-center gap-2 px-4 py-3 rounded-md bg-[#DCFCE7] text-[#14532D] border border-[#15803D]/20">
    <span class="material-symbols-outlined">check_circle</span><span><?= e($m) ?></span>
  </div>
<?php endif; ?>