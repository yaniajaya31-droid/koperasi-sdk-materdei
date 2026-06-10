<?php
require_once __DIR__ . '/../../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_login();
$page_title = 'Kartu Stok';

$bid = (int)($_GET['barang_id'] ?? 0);
$barangs = $pdo->query("SELECT b.id, CONCAT(b.nama, IF(b.ukuran IS NOT NULL AND b.ukuran != '', CONCAT(' - ', b.ukuran), '')) AS label, b.stok FROM barang b ORDER BY b.nama, b.ukuran")->fetchAll();

$barang = null;
$mutasi = [];
if ($bid) {
    $stmt = $pdo->prepare("SELECT b.*, k.nama kat FROM barang b JOIN kategori k ON k.id=b.kategori_id WHERE b.id=?");
    $stmt->execute([$bid]);
    $barang = $stmt->fetch();

    if ($barang) {
        $stmt = $pdo->prepare("
            SELECT 'masuk' AS jenis, p.tanggal, p.jumlah qty, 0 AS keluar, u.nama oleh, p.keterangan ket
            FROM persediaan p JOIN users u ON u.id=p.user_id WHERE p.barang_id=?
            UNION ALL
            SELECT 'keluar' AS jenis, t.tanggal, 0, d.qty keluar, u.nama oleh, CONCAT('Trx: ', t.kode_transaksi) ket
            FROM transaksi_detail d
            JOIN transaksi t ON t.id=d.transaksi_id
            JOIN users u ON u.id=t.user_id
            WHERE d.barang_id=? AND t.status='sukses'
            ORDER BY tanggal ASC
        ");
        $stmt->execute([$bid, $bid]);
        $rows = $stmt->fetchAll();

        $saldo = 0;
        foreach ($rows as $r) {
            $saldo += ($r['jenis'] === 'masuk') ? $r['qty'] : -$r['keluar'];
            $r['saldo'] = $saldo;
            $mutasi[] = $r;
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <h3 class="card-title">Pilih Barang</h3>
  <form method="get" style="display:flex;gap:10px;flex-wrap:wrap">
    <select name="barang_id" class="form-control" style="min-width:300px" required>
      <option value="">-- Pilih Barang --</option>
      <?php foreach ($barangs as $b): ?>
        <option value="<?= $b['id'] ?>" <?= $bid==$b['id']?'selected':'' ?>>
          <?= e($b['label']) ?> (Stok: <?= $b['stok'] ?>)
        </option>
      <?php endforeach; ?>
    </select>
    <button class="btn">Lihat Kartu Stok</button>
  </form>
</div>

<?php if ($barang): ?>
<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:10px">
    <div>
      <h3 class="card-title" style="margin-bottom:2px">
        <?= e($barang['nama']) ?><?= $barang['ukuran'] ? ' - '.e($barang['ukuran']) : '' ?>
      </h3>
      <small style="color:var(--muted)">
        Kategori: <?= e($barang['kat']) ?> &nbsp;|&nbsp;
        Stok saat ini: <strong><?= $barang['stok'] ?></strong> &nbsp;|&nbsp;
        H. Beli: <?= rupiah($barang['harga_beli']) ?> &nbsp;|&nbsp;
        H. Jual: <?= rupiah($barang['harga_jual']) ?>
      </small>
    </div>
    <button class="btn btn-secondary" onclick="window.print()">Cetak</button>
  </div>
  <div class="table-wrap">
  <table class="table">
    <thead>
      <tr>
        <th>Tanggal</th>
        <th>Keterangan</th>
        <th>Oleh</th>
        <th class="text-right">Masuk</th>
        <th class="text-right">Keluar</th>
        <th class="text-right">Saldo</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($mutasi)): ?>
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:20px">Belum ada mutasi stok.</td></tr>
      <?php else: foreach ($mutasi as $m): ?>
        <tr>
          <td><?= tgl_id($m['tanggal']) ?></td>
          <td><?= e($m['ket']) ?></td>
          <td><?= e($m['oleh']) ?></td>
          <td class="text-right <?= $m['jenis']==='masuk'?'mutasi-masuk':'' ?>">
            <?= $m['jenis']==='masuk' ? '+'.$m['qty'] : '' ?>
          </td>
          <td class="text-right <?= $m['jenis']==='keluar'?'mutasi-keluar':'' ?>">
            <?= $m['jenis']==='keluar' ? $m['keluar'] : '' ?>
          </td>
          <td class="text-right"><strong><?= $m['saldo'] ?></strong></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?> 
