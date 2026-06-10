<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$page_title = 'Dashboard';

$today = date('Y-m-d');

$stmt = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM transaksi WHERE DATE(tanggal)=? AND status='sukses'");
$stmt->execute([$today]);
$omzet_today = $stmt->fetchColumn();

$omzet_total = $pdo->query("SELECT COALESCE(SUM(total),0) FROM transaksi WHERE status='sukses'")->fetchColumn();

$stmt2 = $pdo->prepare("SELECT COUNT(*) FROM transaksi WHERE DATE(tanggal)=? AND status='sukses'");
$stmt2->execute([$today]);
$trx_today = $stmt2->fetchColumn();

$stmt_trx_all = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE status='sukses'");
$trx_total = $stmt_trx_all->fetchColumn();

$stok_menipis = $pdo->query("SELECT COUNT(*) FROM barang WHERE stok <= minimal_stok")->fetchColumn();
$stok_list    = $pdo->query("SELECT nama, ukuran, stok, minimal_stok FROM barang WHERE stok <= minimal_stok ORDER BY stok ASC LIMIT 10")->fetchAll();

$weekly = [];
$stmt3  = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM transaksi WHERE DATE(tanggal)=? AND status='sukses'");
for ($i = 0; $i <= 6; $i++) {
    $d = date('Y-m-d', strtotime("+$i day"));
    $stmt3->execute([$d]);
    $weekly[] = ['label' => date('d/m', strtotime($d)), 'val' => (float)$stmt3->fetchColumn()];
}

$monthly_raw = $pdo->query(
    "SELECT DATE_FORMAT(tanggal,'%Y-%m') bln, SUM(total) tot
     FROM transaksi WHERE status='sukses'
     AND tanggal >= DATE_FORMAT(NOW() - INTERVAL 5 MONTH, '%Y-%m-01')
     GROUP BY bln ORDER BY bln"
)->fetchAll(PDO::FETCH_KEY_PAIR);

$monthly = [];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("-$i month"));
    $monthly[] = ['label' => $key, 'val' => (float)($monthly_raw[$key] ?? 0)];
}

$best = $pdo->query(
    "SELECT b.nama, COALESCE(b.ukuran,'') uk, SUM(d.qty) qty
     FROM transaksi_detail d
     JOIN barang b ON b.id = d.barang_id
     JOIN transaksi t ON t.id = d.transaksi_id
     WHERE t.status='sukses'
     GROUP BY d.barang_id ORDER BY qty DESC LIMIT 5"
)->fetchAll();

$avg = ($trx_total > 0) ? round($omzet_total / $trx_total) : 0;

include __DIR__ . '/../../includes/header.php';
?>

<style>
.db-grid { display: grid; gap: 12px; }
.db-stats { grid-template-columns: repeat(4, 1fr); }
.db-charts { grid-template-columns: 2fr 1fr; }
.db-bottom { grid-template-columns: 1fr 1fr; }

.stat { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 14px 16px; display: flex; flex-direction: column; gap: 2px; }
.stat .top { display: flex; justify-content: space-between; align-items: center; }
.stat .lbl { font-size: 11px; color: #6b7280; text-transform: uppercase; letter-spacing: .04em; }
.stat .val { font-size: 20px; font-weight: 600; color: #111827; line-height: 1.2; margin-top: 4px; }
.stat .sub { font-size: 11px; color: #9ca3af; margin-top: 2px; }
.stat .dot { width: 6px; height: 6px; border-radius: 50%; }
.dot-green { background: #1e7a3c; }
.dot-blue  { background: #0284c7; }
.dot-gray  { background: #6b7280; }
.dot-amber { background: #d97706; }

.panel { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; }
.panel-title { font-size: 12px; text-transform: uppercase; letter-spacing: .05em; color: #6b7280; margin-bottom: 14px; font-weight: 600; }

.stok-tbl { width: 100%; border-collapse: collapse; font-size: 13px; }
.stok-tbl th { font-size: 10px; text-transform: uppercase; letter-spacing: .04em; color: #9ca3af; padding: 0 0 8px; text-align: left; font-weight: 600; border-bottom: 1px solid #f3f4f6; }
.stok-tbl td { padding: 7px 0; border-bottom: 1px solid #f9fafb; color: #374151; vertical-align: middle; }
.stok-tbl tr:last-child td { border-bottom: none; }
.stok-badge { display: inline-block; font-size: 11px; padding: 1px 7px; border-radius: 4px; font-weight: 600; }
.stok-low { background: #fee2e2; color: #b91c1c; }
.stok-ok  { background: #dcfce7; color: #15803d; }

@media (max-width: 900px) {
  .db-stats { grid-template-columns: 1fr 1fr; }
  .db-charts, .db-bottom { grid-template-columns: 1fr; }
}
@media (max-width: 500px) {
  .db-stats { grid-template-columns: 1fr; }
}
</style>

<div class="db-grid db-stats" style="margin-bottom:12px">
  <div class="stat">
    <div class="top"><span class="lbl">Omzet hari ini</span><span class="dot dot-green"></span></div>
    <div class="val"><?= rupiah($omzet_today) ?></div>
    <div class="sub"><?= date('d M Y') ?></div>
  </div>
  <div class="stat">
    <div class="top"><span class="lbl">Total omzet</span><span class="dot dot-blue"></span></div>
    <div class="val"><?= rupiah($omzet_total) ?></div>
    <div class="sub">Rata-rata <?= rupiah($avg) ?>/trx</div>
  </div>
  <div class="stat">
    <div class="top"><span class="lbl">Transaksi hari ini</span><span class="dot dot-gray"></span></div>
    <div class="val"><?= (int)$trx_today ?></div>
    <div class="sub">Total <?= (int)$trx_total ?> transaksi</div>
  </div>
  <div class="stat">
    <div class="top"><span class="lbl">Stok menipis</span><span class="dot dot-amber"></span></div>
    <div class="val"><?= (int)$stok_menipis ?> item</div>
    <div class="sub"><?= $stok_menipis > 0 ? 'Perlu restock segera' : 'Semua aman' ?></div>
  </div>
</div>

<div class="db-grid db-charts" style="margin-bottom:12px">
  <div class="panel">
    <div class="panel-title">Penjualan 7 hari ke depan</div>
    <canvas id="chartWeekly" height="90"></canvas>
  </div>
  <div class="panel">
    <div class="panel-title">Penjualan 6 bulan terakhir</div>
    <canvas id="chartMonthly" height="90"></canvas>
  </div>
</div>

<div class="db-grid db-bottom">
  <div class="panel">
    <div class="panel-title">Produk terlaris</div>
    <?php if (empty($best)): ?>
      <p style="color:#9ca3af;font-size:13px">Belum ada data.</p>
    <?php else: ?>
      <canvas id="chartBest" height="140"></canvas>
    <?php endif; ?>
  </div>
  <div class="panel">
    <div class="panel-title">Stok menipis</div>
    <?php if (empty($stok_list)): ?>
      <p style="color:#15803d;font-size:13px">✓ Semua stok aman.</p>
    <?php else: ?>
      <table class="stok-tbl">
        <thead><tr><th>Nama</th><th>Ukuran</th><th>Stok</th><th>Min</th></tr></thead>
        <tbody>
        <?php foreach ($stok_list as $r): ?>
          <tr>
            <td><?= e($r['nama']) ?></td>
            <td style="color:#9ca3af"><?= e($r['ukuran']) ?: '—' ?></td>
            <td><span class="stok-badge stok-low"><?= $r['stok'] ?></span></td>
            <td style="color:#9ca3af"><?= $r['minimal_stok'] ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<script>
const fmt = n => 'Rp ' + Number(n).toLocaleString('id-ID');

Chart.defaults.font.size = 11;
Chart.defaults.color = '#9ca3af';

const baseOpts = (yFmt) => ({
  responsive: true,
  plugins: {
    legend: { display: false },
    tooltip: { callbacks: { label: c => yFmt ? fmt(c.parsed.y ?? c.parsed) : c.parsed.x + ' pcs' } }
  },
  scales: {
    x: { grid: { display: false }, border: { display: false } },
    y: { grid: { color: '#f3f4f6' }, border: { display: false }, ticks: { callback: v => v >= 1000 ? (v/1000)+'rb' : v } }
  }
});

new Chart(document.getElementById('chartWeekly'), {
  type: 'line',
  data: {
    labels: <?= json_encode(array_column($weekly,'label')) ?>,
    datasets: [{ data: <?= json_encode(array_column($weekly,'val')) ?>,
      borderColor: '#1e7a3c', backgroundColor: 'rgba(30,122,60,.06)',
      fill: true, tension: 0.4, pointRadius: 3, pointBackgroundColor: '#1e7a3c', borderWidth: 1.5 }]
  },
  options: baseOpts(true)
});

new Chart(document.getElementById('chartMonthly'), {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_column($monthly,'label')) ?>,
    datasets: [{ data: <?= json_encode(array_column($monthly,'val')) ?>,
      backgroundColor: '#f3f4f6', borderColor: '#d1d5db', borderWidth: 1, borderRadius: 3,
      hoverBackgroundColor: '#1e7a3c' }]
  },
  options: { ...baseOpts(true) }
});

<?php if (!empty($best)): ?>
new Chart(document.getElementById('chartBest'), {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_map(fn($r) => trim($r['nama'].' '.$r['uk']), $best)) ?>,
    datasets: [{ data: <?= json_encode(array_map(fn($r) => (int)$r['qty'], $best)) ?>,
      backgroundColor: '#f3f4f6', borderColor: '#d1d5db', borderWidth: 1, borderRadius: 3,
      hoverBackgroundColor: '#1e7a3c' }]
  },
  options: {
    indexAxis: 'y',
    responsive: true,
    plugins: {
      legend: { display: false },
      tooltip: { callbacks: { label: c => c.parsed.x + ' pcs' } }
    },
    scales: {
      x: { grid: { color: '#f3f4f6' }, border: { display: false } },
      y: { grid: { display: false }, border: { display: false } }
    }
  }
});
<?php endif; ?>
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>