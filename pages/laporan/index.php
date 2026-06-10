<?php
require_once __DIR__ . '/../../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_role(['admin','kepsek']);
$page_title = 'Laporan Keuangan';

$d1 = sanitize($_GET['d1'] ?? date('Y-m-01'));
$d2 = sanitize($_GET['d2'] ?? date('Y-m-d'));
$par = [$d1, $d2.' 23:59:59'];

$pendapatan = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM transaksi WHERE status='sukses' AND tanggal BETWEEN ? AND ?");
$pendapatan->execute($par); $pendapatan = (float)$pendapatan->fetchColumn();

// HPP (modal) = sum(harga_beli * qty)
$hpp = $pdo->prepare("SELECT COALESCE(SUM(b.harga_beli * d.qty),0) FROM transaksi_detail d JOIN transaksi t ON t.id=d.transaksi_id JOIN barang b ON b.id=d.barang_id WHERE t.status='sukses' AND t.tanggal BETWEEN ? AND ?");
$hpp->execute($par); $hpp = (float)$hpp->fetchColumn();

$laba = $pendapatan - $hpp;

// Bar chart per bulan tahun ini
$monthly = $pdo->query("SELECT DATE_FORMAT(tanggal,'%Y-%m') bln, SUM(total) tot FROM transaksi WHERE status='sukses' AND YEAR(tanggal)=YEAR(NOW()) GROUP BY bln ORDER BY bln")->fetchAll();

// Top barang
$top = $pdo->prepare("SELECT d.nama_snapshot nama, SUM(d.qty) qty, SUM(d.subtotal) total FROM transaksi_detail d JOIN transaksi t ON t.id=d.transaksi_id WHERE t.status='sukses' AND t.tanggal BETWEEN ? AND ? GROUP BY d.barang_id, d.nama_snapshot ORDER BY qty DESC LIMIT 10");
$top->execute($par); $top = $top->fetchAll();

// Per pegawai
$peg = $pdo->prepare("SELECT u.nama, COUNT(t.id) jml, COALESCE(SUM(t.total),0) tot FROM users u LEFT JOIN transaksi t ON t.user_id=u.id AND t.status='sukses' AND t.tanggal BETWEEN ? AND ? GROUP BY u.id ORDER BY tot DESC");
$peg->execute($par); $peg = $peg->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<div class="card no-print">
  <h3 class="card-title">Filter Periode</h3>
  <form class="form-row" method="get">
    <div class="form-group"><label>Dari</label><input type="date" name="d1" class="form-control" value="<?= e($d1) ?>"></div>
    <div class="form-group"><label>Sampai</label><input type="date" name="d2" class="form-control" value="<?= e($d2) ?>"></div>
    <div class="form-group"><label>&nbsp;</label>
      <button class="btn">Tampilkan</button>
      <a class="btn btn-success" href="export.php?type=excel&d1=<?= $d1 ?>&d2=<?= $d2 ?>">📊 Excel</a>
      <a class="btn btn-danger" href="export.php?type=pdf&d1=<?= $d1 ?>&d2=<?= $d2 ?>" target="_blank">📄 PDF</a>
      <button type="button" class="btn btn-info" onclick="window.print()">🖨️ Cetak</button>
    </div>
  </form>
</div>

<div class="grid grid-3">
  <div class="stat-card success"><h3>Pendapatan</h3><div class="val"><?= rupiah($pendapatan) ?></div></div>
  <div class="stat-card warn"><h3>Pengeluaran (HPP)</h3><div class="val"><?= rupiah($hpp) ?></div></div>
  <div class="stat-card info"><h3>Laba Bersih</h3><div class="val"><?= rupiah($laba) ?></div></div>
</div>

<div class="card">
  <h3 class="card-title">Grafik Penjualan Bulanan (Tahun <?= date('Y') ?>)</h3>
  <canvas id="chartM" height="80"></canvas>
</div>

<div class="grid grid-2">
  <div class="card">
    <h3 class="card-title">Barang Terlaris</h3>
    <table class="table"><thead><tr><th>#</th><th>Nama</th><th class="text-right">Qty</th><th class="text-right">Total</th></tr></thead><tbody>
    <?php foreach($top as $i=>$t): ?>
      <tr><td><?= $i+1 ?></td><td><?= e($t['nama']) ?></td><td class="text-right"><?= $t['qty'] ?></td><td class="text-right"><?= rupiah($t['total']) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
  </div>
  <div class="card">
    <h3 class="card-title">Penjualan per Pegawai</h3>
    <table class="table"><thead><tr><th>Nama</th><th class="text-right">Jml Trx</th><th class="text-right">Omzet</th></tr></thead><tbody>
    <?php foreach($peg as $p): ?>
      <tr><td><?= e($p['nama']) ?></td><td class="text-right"><?= $p['jml'] ?></td><td class="text-right"><?= rupiah($p['tot']) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
  </div>
</div>

<script>
new Chart(document.getElementById('chartM'), {
  type:'bar',
  data:{labels: <?= json_encode(array_map(fn($r)=>$r['bln'],$monthly)) ?>, datasets:[{label:'Omzet', data: <?= json_encode(array_map(fn($r)=>(float)$r['tot'],$monthly)) ?>, backgroundColor:'#1e7a3c'}]}
});
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
