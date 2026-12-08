<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    $r = current_user()['role'];
    if ($r === 'stall_owner') { header('Location: owner/index.php'); exit; }
    if ($r === 'admin')       { header('Location: admin/index.php'); exit; }
    header('Location: dashboard.php'); exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $pw    = $_POST['password'] ?? '';
        $stmt  = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $u = $stmt->fetch();

        if ($u && !empty($u['password_hash']) && password_verify($pw, $u['password_hash'])) {
            $_SESSION['user'] = [
                'id'       => (int)$u['id'],
                'name'     => $u['full_name'],
                'role'     => $u['role'],
                'stall_id' => $u['stall_id'] !== null ? (int)$u['stall_id'] : null,
            ];
            log_activity($pdo, 'Signed in', 'Login successful');
            $browser = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 80);
            $pdo->prepare("INSERT INTO sessions (user_id, user_name, user_role, browser, ip_address) VALUES (?,?,?,?,?)")
                ->execute([$u['id'], $u['full_name'], $u['role'], $browser, $_SERVER['REMOTE_ADDR'] ?? null]);

            if ($u['role'] === 'stall_owner') { header('Location: owner/index.php'); exit; }
            if ($u['role'] === 'admin')       { header('Location: admin/index.php'); exit; }
            header('Location: dashboard.php'); exit;
        }

        if ($u && empty($u['password_hash']) && ($u['user_auth_provider'] ?? '') === 'google') {
            $error = 'This account uses Google Sign-In. Please use the button below.';
        } else {
            $error = 'Invalid email or password.';
        }
        log_activity($pdo, 'Failed sign-in', 'Invalid login for ' . $email, 'failed');
    }

    if ($action === 'register') {
        $email = trim($_POST['email'] ?? '');
        $pw    = $_POST['password'] ?? '';
        $name  = trim($_POST['full_name'] ?? '');
        $sid   = trim($_POST['student_id'] ?? '');
        if ($email === '' || $pw === '' || $name === '') {
            $error = 'All required fields must be filled.';
        } else {
            try {
                $pdo->prepare('INSERT INTO users (email, password_hash, full_name, student_id, user_auth_provider) VALUES (?,?,?,?,?)')
                    ->execute([$email, password_hash($pw, PASSWORD_DEFAULT), $name, $sid ?: null, 'local']);
                flash('Account created. Please log in.');
                header('Location: index.php'); exit;
            } catch (PDOException $ex) {
                $error = 'Email already registered.';
            }
        }
    }
}

$title = 'Login';
require __DIR__ . '/includes/header.php';
?>
<section class="bg-[#F5F3F3] border border-[#E4BEB9] rounded-lg px-6 py-8">
  <h1 class="font-bold text-3xl md:text-4xl" style="font-family:Chivo,sans-serif">Campus Canteen</h1>
  <p class="text-[#5B403D] mt-1">Order food ahead, skip the queue.</p>
</section>

<?php if ($error): ?>
  <div class="flex items-center gap-2 px-4 py-3 rounded-md bg-[#FFDAD6] text-[#93000A] border border-[#BA1A1A]/20">
    <span class="material-symbols-outlined">error</span><?= e($error) ?>
  </div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <div class="bg-white border border-[#E4BEB9] rounded-lg p-6">
    <h2 class="font-bold text-2xl mb-4" style="font-family:Chivo,sans-serif">Login</h2>
    <form method="post" class="flex flex-col gap-4">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <input type="hidden" name="action" value="login">
      <label class="block text-sm font-semibold text-[#5B403D]">Email
        <input type="email" name="email" required class="mt-1 w-full border-[#E4BEB9] rounded-md">
      </label>
      <label class="block text-sm font-semibold text-[#5B403D]">Password
        <input type="password" name="password" required class="mt-1 w-full border-[#E4BEB9] rounded-md">
      </label>
      <button class="self-start px-5 py-2.5 rounded-md bg-[#93000B] text-white font-semibold">Login</button>
    </form>

    <div class="flex items-center gap-3 text-xs text-[#5B403D] my-4">
      <span class="flex-1 h-px bg-[#E4BEB9]"></span>
      <span>or</span>
      <span class="flex-1 h-px bg-[#E4BEB9]"></span>
    </div>

    <a href="google_login.php"
       class="inline-flex items-center justify-center gap-2 w-full px-5 py-2.5 rounded-md bg-white border border-[#E4BEB9] text-[#5B403D] font-semibold hover:border-[#93000B]">
      <img src="https://developers.google.com/identity/images/g-logo.png"
           alt="Google" width="18" height="18">
      Sign in with Google
    </a>
  </div>

  <div class="bg-white border border-[#E4BEB9] rounded-lg p-6">
    <h2 class="font-bold text-2xl mb-4" style="font-family:Chivo,sans-serif">Register (Student)</h2>
    <form method="post" class="flex flex-col gap-4">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <input type="hidden" name="action" value="register">
      <label class="block text-sm font-semibold text-[#5B403D]">Full Name
        <input type="text" name="full_name" required class="mt-1 w-full border-[#E4BEB9] rounded-md">
      </label>
      <label class="block text-sm font-semibold text-[#5B403D]">Student ID
        <input type="text" name="student_id" class="mt-1 w-full border-[#E4BEB9] rounded-md">
      </label>
      <label class="block text-sm font-semibold text-[#5B403D]">Email
        <input type="email" name="email" required class="mt-1 w-full border-[#E4BEB9] rounded-md">
      </label>
      <label class="block text-sm font-semibold text-[#5B403D]">Password
        <input type="password" name="password" required minlength="6" class="mt-1 w-full border-[#E4BEB9] rounded-md">
      </label>
      <button class="self-start px-5 py-2.5 rounded-md bg-[#93000B] text-white font-semibold">Create Account</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>