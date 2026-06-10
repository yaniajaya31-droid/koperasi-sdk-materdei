<?php
require_once __DIR__ . '/../../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_role(['admin','pegawai']);
$page_title = 'Detail Transaksi';
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT t.*, u.nama unama FROM transaksi t JOIN users u ON u.id=t.user_id WHERE t.id=?");
$stmt->execute([$id]); $trx = $stmt->fetch();
if (!$trx) { set_flash('danger','Transaksi tidak ditemukan'); redirect(BASE_URL.'/pages/pos/riwayat.php'); }
$dt = $pdo->prepare("SELECT * FROM transaksi_detail WHERE transaksi_id=?");
$dt->execute([$id]); $details = $dt->fetchAll();
include __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <h3 class="card-title">Transaksi <?= e($trx['kode_transaksi']) ?> <span class="badge badge-<?= $trx['status']=='sukses'?'success':'danger' ?>"><?= strtoupper($trx['status']) ?></span></h3>
  <p><strong>Tanggal:</strong> <?= tgl_id($trx['tanggal']) ?> &nbsp;|&nbsp; <strong>Kasir:</strong> <?= e($trx['unama']) ?></p>
  <table class="table">
    <thead><tr><th>#</th><th>Barang</th><th class="text-right">Harga</th><th class="text-right">Qty</th><th class="text-right">Subtotal</th></tr></thead>
    <tbody>
    <?php foreach($details as $i=>$d): ?>
      <tr><td><?= $i+1 ?></td><td><?= e($d['nama_snapshot']) ?></td><td class="text-right"><?= rupiah($d['harga']) ?></td><td class="text-right"><?= $d['qty'] ?></td><td class="text-right"><?= rupiah($d['subtotal']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><th colspan="4" class="text-right">TOTAL</th><th class="text-right"><?= rupiah($trx['total']) ?></th></tr>
      <tr><th colspan="4" class="text-right">BAYAR</th><th class="text-right"><?= rupiah($trx['bayar']) ?></th></tr>
      <tr><th colspan="4" class="text-right">KEMBALIAN</th><th class="text-right"><?= rupiah($trx['kembalian']) ?></th></tr>
    </tfoot>
  </table>
  <a href="riwayat.php" class="btn btn-secondary">Kembali</a>
  <a href="struk.php?id=<?= $id ?>" target="_blank" class="btn">Cetak Struk</a>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
