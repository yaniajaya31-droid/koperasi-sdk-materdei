<?php
require_once __DIR__ . '/../../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_login();
$page_title = 'Persediaan / Restock';
$readonly = has_role('kepsek');

if (!$readonly && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? '');
    $bid = (int)($_POST['barang_id'] ?? 0);
    $jml = (int)($_POST['jumlah'] ?? 0);
    $ket = sanitize($_POST['keterangan'] ?? '');
    if ($bid && $jml > 0) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO persediaan (barang_id,user_id,jumlah,keterangan) VALUES (?,?,?,?)");
            $stmt->execute([$bid, $_SESSION['user']['id'], $jml, $ket]);
            $pdo->prepare("UPDATE barang SET stok = stok + ? WHERE id=?")->execute([$jml, $bid]);
            $pdo->commit();
            set_flash('success','Stok berhasil ditambah.');
        } catch (Exception $e) { $pdo->rollBack(); set_flash('danger','Gagal: '.$e->getMessage()); }
    } else set_flash('danger','Jumlah harus lebih dari 0.');
    redirect(BASE_URL.'/pages/persediaan/index.php');
}

$barangs = $pdo->query("SELECT id,nama,ukuran,stok FROM barang ORDER BY nama")->fetchAll();
$page = max(1,(int)($_GET['page'] ?? 1));
$total = $pdo->query("SELECT COUNT(*) FROM persediaan")->fetchColumn();
$pg = paginate($total, $page, 15);
$riwayat = $pdo->query("SELECT p.*, b.nama, b.ukuran, u.nama unama FROM persediaan p JOIN barang b ON b.id=p.barang_id JOIN users u ON u.id=p.user_id ORDER BY p.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<?php if (!$readonly): ?>
<div class="card">
  <h3 class="card-title">Restock Barang</h3>
  <form method="post" data-validate>
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group"><label>Barang</label>
        <select class="form-control" name="barang_id" required>
          <option value="">-- Pilih Barang --</option>
          <?php foreach($barangs as $b): ?>
            <option value="<?= $b['id'] ?>"><?= e($b['nama']) ?> <?= e($b['ukuran']) ?> (stok: <?= $b['stok'] ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Jumlah Tambah</label><input type="number" min="1" name="jumlah" class="form-control" required></div>
      <div class="form-group"><label>Keterangan</label><input name="keterangan" class="form-control" placeholder="cth: Restock dari supplier"></div>
    </div>
    <button class="btn">Tambah Stok</button>
  </form>
</div>
<?php else: ?>
<div class="alert alert-info">Mode read-only (Kepsek). Anda hanya bisa melihat riwayat persediaan.</div>
<?php endif; ?>

<div class="card">
  <h3 class="card-title">Riwayat Persediaan</h3>
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>#</th><th>Tanggal</th><th>Barang</th><th>Ukuran</th><th class="text-right">Jumlah</th><th>Oleh</th><th>Keterangan</th></tr></thead>
    <tbody>
    <?php foreach($riwayat as $i=>$r): ?>
      <tr>
        <td><?= $pg['offset']+$i+1 ?></td>
        <td><?= tgl_id($r['tanggal']) ?></td>
        <td><?= e($r['nama']) ?></td>
        <td><?= e($r['ukuran']) ?></td>
        <td class="text-right">+<?= (int)$r['jumlah'] ?></td>
        <td><?= e($r['unama']) ?></td>
        <td><?= e($r['keterangan']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?= render_pagination($pg,'index.php') ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
