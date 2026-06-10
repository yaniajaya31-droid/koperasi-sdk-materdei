<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!empty($_SESSION['user'])) redirect(BASE_URL . '/pages/dashboard/index.php');

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? '');
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$password) {
        $err = 'Username dan password wajib diisi.';
    } elseif (is_login_locked($pdo, $username)) {
        $err = 'Akun terkunci sementara karena terlalu banyak percobaan. Coba lagi dalam ' . LOGIN_LOCKOUT_MINUTES . ' menit.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $u = $stmt->fetch();
        if ($u && password_verify($password, $u['password'])) {
            clear_login_attempts($pdo, $username);
             session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $u['id'], 'username' => $u['username'],
                'nama' => $u['nama'], 'role' => $u['role'], 'bio' => $u['bio'],
                'foto' => $u['foto'] ?? ''            
                ];
            log_login_history($pdo, $u['id'], 'sukses');
            redirect(BASE_URL . '/pages/dashboard/index.php');
        } else {
            record_login_attempt($pdo, $username);
            if ($u) log_login_history($pdo, $u['id'], 'gagal');
            $err = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Login - <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
html, body { width: 100%; height: 100%; overflow: hidden; }

.login-wrap {
  position: fixed;
  top: 0; left: 0; right: 0; bottom: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background-image: url('<?= BASE_URL ?>/assets/img/bg.png');
  background-size: cover;
  background-position: center top;
  background-repeat: no-repeat;
}
.login-box {
  background: rgba(255,255,255,0.2);
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
  padding: 36px 40px;
  border-radius: 20px;
  width: 420px;
  max-width: 90vw;
  box-shadow: 0 8px 40px rgba(0,0,0,.10);
  position: relative;
  z-index: 1;
  border: 1px solid rgba(255,255,255,0.4);
  margin-top: 200px;
}

</style>
</head>
<body>
<div class="login-wrap">
  <div class="login-box">
    <h2>Koperasi SDK Mater Dei</h2>
    <p class="sub">Silakan login untuk melanjutkan</p>
    <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
    <form method="post" data-validate>
      <?= csrf_field() ?>
      <div class="form-group">
        <label>Username</label>
        <input type="text" name="username" class="form-control" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <button class="btn" style="width:100%" type="submit">Masuk</button>
    </form>
  </div>
</div>
</body>
</html>