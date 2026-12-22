<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    header('Location: index.php');
    exit;
}

$error = '';
$tgIdInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    $tgIdInput = trim((string)($_POST['telegram_user_id'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!verify_csrf($csrf)) {
        $error = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } elseif (!preg_match('/^\d{5,15}$/', $tgIdInput) || $password === '') {
        $error = 'Masukkan Telegram User ID (numerik) dan kata sandi yang valid.';
    } else {
        try {
            $pdo = db();
            $stmt = $pdo->prepare(
                'SELECT u.telegram_user_id, u.display_name, u.role, u.is_active AS user_active,
                        d.password_hash, d.is_active AS account_active
                 FROM users u
                 INNER JOIN dashboard_accounts d ON d.telegram_user_id = u.telegram_user_id
                 WHERE u.telegram_user_id = ?
                 LIMIT 1'
            );
            $stmt->execute([(int)$tgIdInput]);
            $row = $stmt->fetch();

            if (!$row || !password_verify($password, $row['password_hash'])) {
                $error = 'Telegram User ID atau kata sandi salah.';
            } elseif (!$row['user_active'] || !$row['account_active']) {
                $error = 'Akun Anda sedang dinonaktifkan. Hubungi Kepala Divisi PR.';
            } elseif (!in_array($row['role'], ['Admin', 'Manager'], true)) {
                $error = 'Akses ditolak. Dashboard F10 hanya untuk Admin dan Manager.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'telegram_user_id' => (int)$row['telegram_user_id'],
                    'display_name' => $row['display_name'],
                    'role' => $row['role'],
                ];

                $upd = $pdo->prepare('UPDATE dashboard_accounts SET last_login_at = NOW() WHERE telegram_user_id = ?');
                $upd->execute([(int)$row['telegram_user_id']]);

                header('Location: index.php');
                exit;
            }
        } catch (Throwable $e) {
            $error = 'Gagal terhubung ke database: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Login Admin Console F10 — CoPlan MMTCTV';
require __DIR__ . '/includes/header.php';
?>

<main class="min-h-screen flex items-center justify-center p-gutter-lg bg-light-surface">
  <div class="w-full max-w-md rounded-md bg-light-surface-container-lowest border border-light-outline-variant p-gutter-xl flex flex-col gap-gutter-lg">
    <div class="flex items-center justify-between">
      <div>
        <div class="font-label text-label-sm text-light-primary uppercase">ADMIN CONSOLE · F10</div>
        <h1 class="font-headline text-headline-lg text-light-on-surface mt-1">CoPlan MMTCTV</h1>
      </div>
      <span class="px-gutter-sm py-gutter-xs rounded-full bg-light-secondary-container text-light-on-secondary-container font-label text-label-sm">UKM MMTC TV</span>
    </div>

    <p class="font-body text-body-md text-light-on-surface-variant">
      Masuk menggunakan Telegram User ID terdaftar (khusus <strong>Admin</strong> &amp; <strong>Manager</strong>).
    </p>

    <?php if ($error !== ''): ?>
      <div class="rounded bg-light-error-container border border-light-error px-gutter-md py-gutter-sm font-body text-body-md text-light-on-error-container flex items-center gap-gutter-sm" role="alert">
        <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">error</span>
        <span><?= e($error) ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" action="login.php" class="flex flex-col gap-gutter-md">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

      <div class="flex flex-col gap-gutter-xs">
        <label for="telegram_user_id" class="font-label text-label-sm text-light-on-surface-variant uppercase">Telegram User ID</label>
        <input id="telegram_user_id" name="telegram_user_id" type="text" required value="<?= e($tgIdInput) ?>" placeholder="Contoh: 510928374" class="px-gutter-md py-gutter-sm rounded border border-light-outline-variant bg-light-surface-container-low font-label text-body-md text-light-on-surface">
      </div>

      <div class="flex flex-col gap-gutter-xs">
        <label for="password" class="font-label text-label-sm text-light-on-surface-variant uppercase">Kata Sandi</label>
        <input id="password" name="password" type="password" required placeholder="••••••••" class="px-gutter-md py-gutter-sm rounded border border-light-outline-variant bg-light-surface-container-low font-body text-body-md text-light-on-surface">
      </div>

      <button type="submit" class="mt-gutter-xs w-full px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary font-body text-label-lg hover:bg-light-primary-container transition duration-100">
        Masuk ke Dashboard
      </button>
    </form>

    <div class="pt-gutter-md border-t border-light-outline-variant">
      <div class="font-label text-label-sm text-light-on-surface-variant uppercase mb-gutter-xs">Akun Demo Lokal (XAMPP)</div>
      <div class="flex flex-wrap gap-gutter-xs">
        <button type="button" onclick="fillDemo('510928374', 'password')" class="px-gutter-sm py-gutter-xs rounded bg-light-surface-container-low border border-light-outline-variant font-label text-label-sm text-light-on-surface hover:bg-light-surface-container">
          Admin: 510928374
        </button>
        <button type="button" onclick="fillDemo('638192045', 'password')" class="px-gutter-sm py-gutter-xs rounded bg-light-surface-container-low border border-light-outline-variant font-label text-label-sm text-light-on-surface hover:bg-light-surface-container">
          Manager: 638192045
        </button>
      </div>
    </div>
  </div>
</main>

<script>
  function fillDemo(id, pass) {
    document.getElementById('telegram_user_id').value = id;
    document.getElementById('password').value = pass;
  }
</script>
</body>
</html>
