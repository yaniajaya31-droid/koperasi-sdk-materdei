<?php
require_once __DIR__ . '/../../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_role('admin');
$page_title = 'Pengaturan Aplikasi';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? '');
    $fields = ['nama_sekolah', 'alamat', 'telp', 'email', 'footer_struk'];
    foreach ($fields as $f) {
        $val = sanitize($_POST[$f] ?? '');
        $pdo->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai=?")->execute([$f, $val, $val]);
    }
    set_flash('success', 'Pengaturan disimpan.');
    redirect(BASE_URL . '/pages/pengaturan/index.php');
}

$cfg = [];
foreach ($pdo->query("SELECT kunci, nilai FROM pengaturan")->fetchAll() as $r) {
    $cfg[$r['kunci']] = $r['nilai'];
}

include __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <h3 class="card-title">Pengaturan Aplikasi</h3>
  <form method="post" data-validate>
    <?= csrf_field() ?>
    <div class="grid grid-2">
      <div class="form-group">
        <label>Nama Sekolah</label>
        <input type="text" name="nama_sekolah" class="form-control" required value="<?= e($cfg['nama_sekolah'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>No. Telepon</label>
        <input type="text" name="telp" class="form-control" value="<?= e($cfg['telp'] ?? '') ?>">
      </div>
    </div>
    <div class="form-group">
      <label>Alamat</label>
      <textarea name="alamat" class="form-control" rows="2"><?= e($cfg['alamat'] ?? '') ?></textarea>
    </div>
    <div class="form-group">
      <label>Email</label>
      <input type="email" name="email" class="form-control" value="<?= e($cfg['email'] ?? '') ?>">
    </div>
    <div class="form-group">
      <label>Footer Struk</label>
      <input type="text" name="footer_struk" class="form-control" value="<?= e($cfg['footer_struk'] ?? '') ?>" placeholder="cth: Terima Kasih! Selamat Belajar!">
      <small style="color:var(--muted)">Teks ini muncul di bagian bawah struk transaksi</small>
    </div>
    <button class="btn">Simpan Pengaturan</button>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?> 
