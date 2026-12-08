<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
if (!is_admin()) {
    http_response_code(403);
    die('Forbidden: admins only.');
}

$tab = $_GET['tab'] ?? 'logs';
$cat = $_GET['cat'] ?? 'all';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'revoke') {
    csrf_check();
    $sid = (int)$_POST['session_id'];
    $pdo->prepare("UPDATE sessions SET is_active = 0 WHERE id = ?")->execute([$sid]);
    flash('Session revoked.');
    header('Location: activity.php?tab=sessions'); exit;
}

$logs = $pdo->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 200")->fetchAll();
if ($cat !== 'all') {
    $logs = array_values(array_filter($logs, function ($l) use ($cat) {
        if ($cat === 'auth')   return stripos($l['action'], 'sign') !== false || stripos($l['action'], 'session') !== false;
        if ($cat === 'orders') return stripos($l['action'], 'order') !== false || stripos($l['action'], 'reservation') !== false || stripos($l['action'], 'pickup') !== false;
        if ($cat === 'stock')  return stripos($l['action'], 'stock') !== false || stripos($l['action'], 'item') !== false;
        return true;
    }));
}

$sessions = $pdo->query("SELECT * FROM sessions WHERE is_active = 1 ORDER BY last_active DESC LIMIT 50")->fetchAll();

$title = 'Activity & Sessions';
require __DIR__ . '/../includes/header.php';
?>
<section class="bg-[#F5F3F3] border border-[#E4BEB9] rounded-lg px-6 py-8">
  <h1 class="font-bold text-3xl md:text-4xl" style="font-family:Chivo,sans-serif">Activity Logs &amp; Sessions</h1>
  <p class="text-[#5B403D] mt-1">Read-only audit. Pickup verification is done by stall owners only.</p>
</section>

<div class="flex flex-wrap gap-2">
  <a href="?tab=logs&cat=all" class="px-4 py-2 rounded-full text-sm font-semibold <?= $tab==='logs' ? 'bg-[#93000B] text-white' : 'bg-white border border-[#E4BEB9] text-[#5B403D]' ?>">Activity Logs</a>
  <a href="?tab=sessions" class="px-4 py-2 rounded-full text-sm font-semibold <?= $tab==='sessions' ? 'bg-[#93000B] text-white' : 'bg-white border border-[#E4BEB9] text-[#5B403D]' ?>">Active Sessions (<?= count($sessions) ?>)</a>
</div>

<?php if ($tab === 'logs'): ?>
  <div class="flex flex-wrap gap-1">
    <a href="?tab=logs&cat=all" class="px-3 py-1.5 rounded-full text-xs font-semibold <?= $cat==='all' ? 'bg-[#B91C1C] text-white' : 'bg-white border border-[#E4BEB9]' ?>">All</a>
    <a href="?tab=logs&cat=orders" class="px-3 py-1.5 rounded-full text-xs font-semibold <?= $cat==='orders' ? 'bg-[#B91C1C] text-white' : 'bg-white border border-[#E4BEB9]' ?>">Orders</a>
    <a href="?tab=logs&cat=stock" class="px-3 py-1.5 rounded-full text-xs font-semibold <?= $cat==='stock' ? 'bg-[#B91C1C] text-white' : 'bg-white border border-[#E4BEB9]' ?>">Stock</a>
    <a href="?tab=logs&cat=auth" class="px-3 py-1.5 rounded-full text-xs font-semibold <?= $cat==='auth' ? 'bg-[#B91C1C] text-white' : 'bg-white border border-[#E4BEB9]' ?>">Auth</a>
  </div>

  <div class="bg-white border border-[#E4BEB9] rounded-lg overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-[#F5F3F3] text-left text-xs font-semibold text-[#5B403D]">
        <tr><th class="px-4 py-3">Timestamp</th><th class="px-4 py-3">Actor</th><th class="px-4 py-3">Action</th><th class="px-4 py-3">Details</th><th class="px-4 py-3">Status</th></tr>
      </thead>
      <tbody>
      <?php foreach ($logs as $l): ?>
        <tr class="border-t border-[#E4BEB9]">
          <td class="px-4 py-3 font-mono text-xs"><?= e($l['created_at']) ?></td>
          <td class="px-4 py-3"><div class="font-semibold"><?= e($l['actor_name']) ?></div><div class="text-xs text-[#5B403D]"><?= e($l['actor_role']) ?></div></td>
          <td class="px-4 py-3"><?= e($l['action']) ?></td>
          <td class="px-4 py-3 text-[#5B403D]"><?= e($l['details']) ?></td>
          <td class="px-4 py-3">
            <?php $sc = 'bg-[#DCFCE7] text-[#14532D]'; if ($l['status'] === 'failed') $sc = 'bg-[#FFDAD6] text-[#93000A]'; if ($l['status'] === 'warning') $sc = 'bg-[#FEF3C7] text-[#92400E]'; ?>
            <span class="px-2 py-0.5 rounded-full text-xs font-semibold <?= $sc ?>"><?= e(ucfirst($l['status'])) ?></span>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php else: ?>
  <div class="bg-white border border-[#E4BEB9] rounded-lg overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-[#F5F3F3] text-left text-xs font-semibold text-[#5B403D]">
        <tr><th class="px-4 py-3">User</th><th class="px-4 py-3">Browser</th><th class="px-4 py-3">IP</th><th class="px-4 py-3">Last Active</th><th class="px-4 py-3 text-right">Action</th></tr>
      </thead>
      <tbody>
      <?php foreach ($sessions as $s): ?>
        <tr class="border-t border-[#E4BEB9]">
          <td class="px-4 py-3"><div class="font-semibold"><?= e($s['user_name']) ?></div><div class="text-xs text-[#5B403D]"><?= e($s['user_role']) ?></div></td>
          <td class="px-4 py-3 text-xs"><?= e($s['browser']) ?></td>
          <td class="px-4 py-3 font-mono text-xs"><?= e($s['ip_address']) ?></td>
          <td class="px-4 py-3 text-xs"><?= e($s['last_active']) ?></td>
          <td class="px-4 py-3 text-right">
            <form method="post" class="inline">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
              <input type="hidden" name="action" value="revoke">
              <input type="hidden" name="session_id" value="<?= (int)$s['id'] ?>">
              <button class="text-xs px-3 py-1.5 rounded-md bg-white border border-[#E4BEB9] text-[#93000A] font-semibold">Revoke</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>