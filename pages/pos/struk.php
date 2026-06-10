<?php
// Ambil pengaturan
$cfg = [];
foreach ($pdo->query("SELECT kunci, nilai FROM pengaturan")->fetchAll() as $r) {
    $cfg[$r['kunci']] = $r['nilai'];
}

require_once __DIR__ . '/../../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_role(['admin','pegawai']);
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT t.*, u.nama unama FROM transaksi t JOIN users u ON u.id=t.user_id WHERE t.id=?");
$stmt->execute([$id]);
$trx = $stmt->fetch();
if (!$trx) die('Transaksi tidak ditemukan');
$dt = $pdo->prepare("SELECT * FROM transaksi_detail WHERE transaksi_id=?");
$dt->execute([$id]);
$details = $dt->fetchAll();
?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Struk <?= e($trx['kode_transaksi']) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css"></head>
<body>
<div class="receipt">
  <h3><?= e($cfg['nama_sekolah'] ?? 'KOPERASI SDK MATER DEI') ?></h3>
<?php if (!empty($cfg['alamat'])): ?>
<p style="text-align:center"><?= e($cfg['alamat']) ?></p>
<?php endif; ?>
<?php if (!empty($cfg['telp'])): ?>
<p style="text-align:center">Telp: <?= e($cfg['telp']) ?></p>
<?php endif; ?>
  <hr>
  <p>No: <?= e($trx['kode_transaksi']) ?></p>
  <p>Tgl: <?= tgl_id($trx['tanggal']) ?></p>
  <p>Kasir: <?= e($trx['unama']) ?></p>
  <hr>
  <table>
    <?php foreach($details as $d): ?>
    <tr><td colspan="3"><?= e($d['nama_snapshot']) ?></td></tr>
    <tr><td><?= $d['qty'] ?> x <?= number_format($d['harga'],0,',','.') ?></td><td></td><td style="text-align:right"><?= number_format($d['subtotal'],0,',','.') ?></td></tr>
    <?php endforeach; ?>
  </table>
  <hr>
  <table>
    <tr><td>TOTAL</td><td style="text-align:right"><strong><?= rupiah($trx['total']) ?></strong></td></tr>
    <tr><td>BAYAR</td><td style="text-align:right"><?= rupiah($trx['bayar']) ?></td></tr>
    <tr><td>KEMBALI</td><td style="text-align:right"><?= rupiah($trx['kembalian']) ?></td></tr>
  </table>
  <hr>
  <p style="text-align:center"><?= e($cfg['footer_struk'] ?? 'Terima Kasih! Selamat Belajar!') ?> 🙏</p>
</div>
<div class="no-print" style="text-align:center;margin-top:20px">
  <button class="btn" onclick="window.print()">🖨️ Cetak</button>
  <button class="btn btn-secondary" onclick="window.close()">Tutup</button>
</div>
<script>setTimeout(()=>window.print(), 300);</script>
</body></html>
