<?php
require_once __DIR__ . '/../../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_role(['admin','kepsek']);

$type = sanitize($_GET['type'] ?? 'excel');
$d1 = sanitize($_GET['d1'] ?? date('Y-m-01'));
$d2 = sanitize($_GET['d2'] ?? date('Y-m-d'));
$par = [$d1, $d2.' 23:59:59'];

// Ambil pengaturan
$cfg = [];
foreach ($pdo->query("SELECT kunci, nilai FROM pengaturan")->fetchAll() as $r) {
    $cfg[$r['kunci']] = $r['nilai'];
}

// Data keuangan
$s = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM transaksi WHERE status='sukses' AND tanggal BETWEEN ? AND ?");
$s->execute($par); $pendapatan = (float)$s->fetchColumn();

$s2 = $pdo->prepare("SELECT COALESCE(SUM(b.harga_beli * d.qty),0) FROM transaksi_detail d JOIN transaksi t ON t.id=d.transaksi_id JOIN barang b ON b.id=d.barang_id WHERE t.status='sukses' AND t.tanggal BETWEEN ? AND ?");
$s2->execute($par); $hpp = (float)$s2->fetchColumn();

$laba = $pendapatan - $hpp;

// Riwayat transaksi
$stmt = $pdo->prepare("SELECT t.kode_transaksi, t.tanggal, u.nama kasir, t.total, t.bayar, t.kembalian, t.status FROM transaksi t JOIN users u ON u.id=t.user_id WHERE t.tanggal BETWEEN ? AND ? ORDER BY t.tanggal DESC");
$stmt->execute($par); $rows = $stmt->fetchAll();

// Top produk
$top = $pdo->prepare("SELECT d.nama_snapshot nama, SUM(d.qty) qty, SUM(d.subtotal) total FROM transaksi_detail d JOIN transaksi t ON t.id=d.transaksi_id WHERE t.status='sukses' AND t.tanggal BETWEEN ? AND ? GROUP BY d.barang_id, d.nama_snapshot ORDER BY qty DESC LIMIT 10");
$top->execute($par); $top = $top->fetchAll();

// Per pegawai
$peg = $pdo->prepare("SELECT u.nama, COUNT(t.id) jml, COALESCE(SUM(t.total),0) tot FROM users u LEFT JOIN transaksi t ON t.user_id=u.id AND t.status='sukses' AND t.tanggal BETWEEN ? AND ? GROUP BY u.id ORDER BY tot DESC");
$peg->execute($par); $peg = $peg->fetchAll();

//  EXPORT EXCEL 
if ($type === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan_'.$d1.'_sd_'.$d2.'.xls"');
    echo "\xEF\xBB\xBF";
    echo "<html><head><meta charset='utf-8'></head><body>\n";
    echo "<h2>LAPORAN KEUANGAN " . htmlspecialchars($cfg['nama_sekolah'] ?? 'KOPERASI') . "</h2>\n";
    echo "<p>Periode: $d1 s/d $d2</p>\n";
    echo "<table border='1'>\n";
    echo "<tr><td><b>Pendapatan</b></td><td>Rp " . number_format($pendapatan,0,',','.') . "</td></tr>\n";
    echo "<tr><td><b>HPP / Modal</b></td><td>Rp " . number_format($hpp,0,',','.') . "</td></tr>\n";
    echo "<tr><td><b>Laba Bersih</b></td><td>Rp " . number_format($laba,0,',','.') . "</td></tr>\n";
    echo "</table><br>\n";
    echo "<h3>Riwayat Transaksi</h3>\n";
    echo "<table border='1'><tr><th>ID Transaksi</th><th>Tanggal</th><th>Kasir</th><th>Total</th><th>Bayar</th><th>Kembalian</th><th>Status</th></tr>\n";
    foreach ($rows as $r) {
        echo "<tr><td>{$r['kode_transaksi']}</td><td>{$r['tanggal']}</td><td>".htmlspecialchars($r['kasir'])."</td><td>Rp ".number_format($r['total'],0,',','.')."</td><td>Rp ".number_format($r['bayar'],0,',','.')."</td><td>Rp ".number_format($r['kembalian'],0,',','.')."</td><td>{$r['status']}</td></tr>\n";
    }
    echo "</table></body></html>";
    exit;
}

//  EXPORT PDF (print-friendly HTML) 
header('Content-Type: text/html; charset=UTF-8');
$nama_sekolah = $cfg['nama_sekolah'] ?? 'Koperasi Sekolah';
$alamat = $cfg['alamat'] ?? '';
$telp = $cfg['telp'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan <?= $d1 ?> s/d <?= $d2 ?></title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: Arial, sans-serif; font-size: 13px; color: #111; padding: 30px; }
  .header { text-align: center; border-bottom: 2px solid #111; padding-bottom: 12px; margin-bottom: 20px; }
  .header h2 { font-size: 18px; text-transform: uppercase; }
  .header p { font-size: 12px; color: #444; margin-top: 2px; }
  h3 { font-size: 14px; margin: 20px 0 8px; border-bottom: 1px solid #ddd; padding-bottom: 4px; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 12px; }
  th, td { border: 1px solid #ccc; padding: 7px 10px; text-align: left; }
  th { background: #f5f5f5; font-weight: 700; }
  .text-right { text-align: right; }
  .summary-table td { font-size: 14px; padding: 10px; }
  .laba { background: #e8f5e9; font-weight: 700; color: #1b5e20; }
  .rugi { background: #ffebee; font-weight: 700; color: #b71c1c; }
  .footer-note { text-align: center; margin-top: 30px; font-size: 11px; color: #666; border-top: 1px solid #ddd; padding-top: 10px; }
  .badge-sukses { color: #1b5e20; font-weight: 600; }
  .badge-batal { color: #b71c1c; }
  @media print {
    body { padding: 10px; }
    .no-print { display: none; }
  }
</style>
</head>
<body>

<div class="header">
  <h2><?= htmlspecialchars($nama_sekolah) ?></h2>
  <?php if ($alamat): ?><p><?= htmlspecialchars($alamat) ?></p><?php endif; ?>
  <?php if ($telp): ?><p>Telp: <?= htmlspecialchars($telp) ?></p><?php endif; ?>
  <p style="margin-top:8px;font-weight:700">LAPORAN KEUANGAN</p>
  <p>Periode: <?= $d1 ?> s/d <?= $d2 ?></p>
</div>

<h3>Ringkasan Laba Rugi</h3>
<table class="summary-table">
  <tr><td>Pendapatan (Omzet)</td><td class="text-right">Rp <?= number_format($pendapatan,0,',','.') ?></td></tr>
  <tr><td>HPP / Modal (Harga Beli × Qty Terjual)</td><td class="text-right">Rp <?= number_format($hpp,0,',','.') ?></td></tr>
  <tr class="<?= $laba >= 0 ? 'laba' : 'rugi' ?>">
    <td><?= $laba >= 0 ? 'Laba Bersih' : 'Rugi Bersih' ?></td>
    <td class="text-right">Rp <?= number_format(abs($laba),0,',','.') ?></td>
  </tr>
</table>

<h3>Produk Terlaris</h3>
<table>
  <thead><tr><th>#</th><th>Nama Barang</th><th class="text-right">Qty Terjual</th><th class="text-right">Total Penjualan</th></tr></thead>
  <tbody>
  <?php foreach ($top as $i => $t): ?>
    <tr>
      <td><?= $i+1 ?></td>
      <td><?= htmlspecialchars($t['nama']) ?></td>
      <td class="text-right"><?= $t['qty'] ?></td>
      <td class="text-right">Rp <?= number_format($t['total'],0,',','.') ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<h3>Penjualan per Pegawai</h3>
<table>
  <thead><tr><th>Nama Pegawai</th><th class="text-right">Jml Transaksi</th><th class="text-right">Omzet</th></tr></thead>
  <tbody>
  <?php foreach ($peg as $p): ?>
    <tr>
      <td><?= htmlspecialchars($p['nama']) ?></td>
      <td class="text-right"><?= $p['jml'] ?></td>
      <td class="text-right">Rp <?= number_format($p['tot'],0,',','.') ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<h3>Riwayat Transaksi</h3>
<table>
  <thead><tr><th>ID Transaksi</th><th>Tanggal</th><th>Kasir</th><th class="text-right">Total</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= htmlspecialchars($r['kode_transaksi']) ?></td>
      <td><?= $r['tanggal'] ?></td>
      <td><?= htmlspecialchars($r['kasir']) ?></td>
      <td class="text-right">Rp <?= number_format($r['total'],0,',','.') ?></td>
      <td class="badge-<?= $r['status'] ?>"><?= $r['status'] ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<div class="footer-note">
  Dicetak pada: <?= date('d/m/Y H:i') ?> &nbsp;|&nbsp; <?= htmlspecialchars($nama_sekolah) ?>
</div>

<script>window.onload = () => window.print();</script>
</body>
</html>