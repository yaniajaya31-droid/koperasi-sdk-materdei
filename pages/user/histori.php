<?php
require_once __DIR__ . '/../../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_role('admin');
$page_title = 'Histori Login User';
$id = (int)($_GET['id'] ?? 0);
$u = $pdo->prepare("SELECT * FROM users WHERE id=?"); $u->execute([$id]); $u = $u->fetch();
if (!$u) { set_flash('danger','User tidak ditemukan'); redirect(BASE_URL.'/pages/user/index.php'); }
$h = $pdo->prepare("SELECT * FROM histori_login WHERE user_id=? ORDER BY id DESC LIMIT 100");
$h->execute([$id]); $rows = $h->fetchAll();
include __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <h3 class="card-title">Histori Login: <?= e($u['nama']) ?> (<?= e($u['username']) ?>)</h3>
  <a href="index.php" class="btn btn-secondary" style="margin-bottom:10px">← Kembali</a>
  <table class="table">
    <thead><tr><th>#</th><th>Waktu</th><th>IP</th><th>User Agent</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach($rows as $i=>$r): ?>
      <tr><td><?= $i+1 ?></td><td><?= tgl_id($r['login_time']) ?></td><td><?= e($r['ip_address']) ?></td><td><small><?= e(substr($r['user_agent'],0,80)) ?></small></td><td><span class="badge badge-<?= $r['status']=='sukses'?'success':'danger' ?>"><?= e($r['status']) ?></span></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
