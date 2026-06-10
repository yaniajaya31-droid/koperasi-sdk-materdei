<?php
require_once __DIR__ . '/../../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_login();
$page_title = 'Profil Saya';
$uid = $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_verify($_POST['csrf_token'] ?? '');
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi==='profil') {
            $nama = sanitize($_POST['nama']);
            $bio = sanitize($_POST['bio']);

            // Upload foto
            $foto = $_SESSION['user']['foto'] ?? '';
            if (!empty($_FILES['foto']['tmp_name'])) {
                $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg','jpeg','png','gif'])) throw new Exception('Format foto harus jpg/png/gif');
                if ($_FILES['foto']['size'] > 2 * 1024 * 1024) throw new Exception('Ukuran foto maksimal 2MB');
                $namaFile = 'user_' . $uid . '.' . $ext;
                move_uploaded_file($_FILES['foto']['tmp_name'], UPLOAD_PATH . 'profil/' . $namaFile);
                $foto = $namaFile;
            }

            $pdo->prepare("UPDATE users SET nama=?, bio=?, foto=? WHERE id=?")->execute([$nama, $bio, $foto, $uid]);
            $_SESSION['user']['nama'] = $nama;
            $_SESSION['user']['bio'] = $bio;
            $_SESSION['user']['foto'] = $foto;
            $pdo->prepare("INSERT INTO activity_log (user_id, aksi, detail, ip_address) VALUES (?, 'update_profil', 'Memperbarui profil', ?)")->execute([$uid, $_SERVER['REMOTE_ADDR'] ?? '']);
            set_flash('success','Profil diperbarui.');

        } elseif ($aksi==='password') {
            $old = $_POST['old']; $new = $_POST['new']; $conf = $_POST['conf'];
            $u = $pdo->prepare("SELECT password FROM users WHERE id=?"); $u->execute([$uid]); $u = $u->fetch();
            if (!password_verify($old, $u['password'])) throw new Exception('Password lama salah');
            if (strlen($new) < 8) throw new Exception('Password minimal 8 karakter');
            if (!preg_match('/[A-Z]/', $new)) throw new Exception('Password harus ada huruf besar');
            if (!preg_match('/[0-9]/', $new)) throw new Exception('Password harus ada angka');
            if (!preg_match('/[@#$%^&*!]/', $new)) throw new Exception('Password harus ada simbol (@#$%^&*!)');
            if ($new !== $conf) throw new Exception('Konfirmasi tidak sama');
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new,PASSWORD_BCRYPT),$uid]);
            $pdo->prepare("INSERT INTO activity_log (user_id, aksi, detail, ip_address) VALUES (?, 'ganti_password', 'Mengganti password', ?)")->execute([$uid, $_SERVER['REMOTE_ADDR'] ?? '']);
            set_flash('success','Password diubah.');
        }
    } catch(Exception $e){ set_flash('danger','Gagal: '.$e->getMessage()); }
    redirect(BASE_URL.'/pages/profil/index.php');
}

$u = $pdo->prepare("SELECT * FROM users WHERE id=?"); $u->execute([$uid]); $u = $u->fetch();
include __DIR__ . '/../../includes/header.php';
?>
<div class="grid grid-2">
<div class="card">
  <h3 class="card-title">Edit Profil</h3>
  <form method="post" enctype="multipart/form-data" data-validate>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="profil">
    <div class="form-group"><label>Username</label><input class="form-control" value="<?= e($u['username']) ?>" disabled></div>
    <div class="form-group"><label>Nama</label><input class="form-control" name="nama" required value="<?= e($u['nama']) ?>"></div>
    <div class="form-group"><label>Bio</label><textarea name="bio" class="form-control" rows="3"><?= e($u['bio']) ?></textarea></div>
    <div class="form-group">
      <label>Foto Profil</label>
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px">
        <?php if (!empty($u['foto']) && file_exists(UPLOAD_PATH . 'profil/' . $u['foto'])): ?>
          <img src="<?= BASE_URL ?>/assets/img/profil/<?= e($u['foto']) ?>" class="avatar-lg">
        <?php else: ?>
          <div class="avatar-placeholder-lg"><?= strtoupper(mb_substr($u['nama'], 0, 1)) ?></div>
        <?php endif; ?>
      </div>
      <input type="file" name="foto" class="form-control" accept="image/*">
      <small style="color:var(--muted)">Format: jpg/png/gif, maksimal 2MB</small>
    </div>
    <button class="btn">Simpan Profil</button>
  </form>
</div>
<div class="card">
  <h3 class="card-title">Ubah Password</h3>
  <form method="post" data-validate>
    <?= csrf_field() ?><input type="hidden" name="aksi" value="password">
    <div class="form-group"><label>Password Lama</label><input type="password" name="old" class="form-control" required></div>
    <div class="form-group"><label>Password Baru</label><input type="password" name="new" class="form-control" required minlength="8"></div>
    <div class="form-group"><label>Konfirmasi Password Baru</label><input type="password" name="conf" class="form-control" required minlength="8"></div>
    <small style="color:var(--muted);display:block;margin-bottom:8px">Min. 8 karakter, huruf besar, angka, dan simbol (@#$%^&*!)</small>
    <button class="btn btn-warning">Ubah Password</button>
  </form>
</div>
</div>

<?php
$logs = $pdo->prepare("SELECT * FROM activity_log WHERE user_id=? ORDER BY created_at DESC LIMIT 20");
$logs->execute([$uid]);
$logs = $logs->fetchAll();
?>
<div class="card">
  <h3 class="card-title">Log Aktivitas Saya</h3>
  <div class="table-wrap">
  <table class="table">
    <thead>
      <tr><th>Waktu</th><th>Aktivitas</th><th>Detail</th><th>IP</th></tr>
    </thead>
    <tbody>
    <?php if (empty($logs)): ?>
      <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:20px">Belum ada aktivitas.</td></tr>
    <?php else: foreach ($logs as $l): ?>
      <tr>
        <td><?= tgl_id($l['created_at']) ?></td>
        <td><span class="badge badge-success"><?= e($l['aksi']) ?></span></td>
        <td><?= e($l['detail']) ?></td>
        <td style="color:var(--muted)"><?= e($l['ip_address']) ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>