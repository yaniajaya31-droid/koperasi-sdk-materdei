<?php
require_once __DIR__ . '/../../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_role(['admin','pegawai']);
$page_title = 'Riwayat Transaksi';

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi'] ?? '')==='batal') {
    csrf_verify($_POST['csrf_token'] ?? '');
    $id = (int)$_POST['id'];
    try {
        $pdo->beginTransaction();
        $t = $pdo->prepare("SELECT status FROM transaksi WHERE id=?");
        $t->execute([$id]); $row = $t->fetch();
        if (!$row) throw new Exception('Tidak ditemukan');
        if ($row['status']==='batal') throw new Exception('Sudah dibatalkan');
        $det = $pdo->prepare("SELECT barang_id, qty FROM transaksi_detail WHERE transaksi_id=?");
        $det->execute([$id]);
        foreach($det->fetchAll() as $d) {
            $pdo->prepare("UPDATE barang SET stok = stok + ? WHERE id=?")->execute([$d['qty'],$d['barang_id']]);
        }
        $pdo->prepare("UPDATE transaksi SET status='batal' WHERE id=?")->execute([$id]);
        $pdo->commit();
        set_flash('success','Transaksi dibatalkan & stok dikembalikan.');
    } catch(Exception $e){ $pdo->rollBack(); set_flash('danger','Gagal: '.$e->getMessage()); }
    redirect(BASE_URL.'/pages/pos/riwayat.php');
}

$d1 = sanitize($_GET['d1'] ?? date('Y-m-01'));
$d2 = sanitize($_GET['d2'] ?? date('Y-m-d'));
$page = max(1,(int)($_GET['page'] ?? 1));
$par = [$d1, $d2.' 23:59:59'];
$total = $pdo->prepare("SELECT COUNT(*) FROM transaksi WHERE tanggal BETWEEN ? AND ?");
$total->execute($par); $total = $total->fetchColumn();
$pg = paginate($total,$page,15);
$st = $pdo->prepare("SELECT t.*, u.nama unama FROM transaksi t JOIN users u ON u.id=t.user_id WHERE tanggal BETWEEN ? AND ? ORDER BY t.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$st->execute($par);
$rows = $st->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <h3 class="card-title">Filter Riwayat</h3>
  <form class="form-row" method="get">
    <div class="form-group"><label>Dari</label><input type="date" name="d1" class="form-control" value="<?= e($d1) ?>"></div>
    <div class="form-group"><label>Sampai</label><input type="date" name="d2" class="form-control" value="<?= e($d2) ?>"></div>
    <div class="form-group"><label>&nbsp;</label><button class="btn">Cari</button></div>
  </form>
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>#</th><th>Kode</th><th>Tanggal</th><th>Kasir</th><th class="text-right">Total</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach($rows as $i=>$r): ?>
      <tr>
        <td><?= $pg['offset']+$i+1 ?></td>
        <td><?= e($r['kode_transaksi']) ?></td>
        <td><?= tgl_id($r['tanggal']) ?></td>
        <td><?= e($r['unama']) ?></td>
        <td class="text-right"><?= rupiah($r['total']) ?></td>
        <td><span class="badge badge-<?= $r['status']=='sukses'?'success':'danger' ?>"><?= e($r['status']) ?></span></td>
        <td>
          <a class="btn btn-sm btn-info" href="detail.php?id=<?= $r['id'] ?>">Detail</a>
          <a class="btn btn-sm" href="struk.php?id=<?= $r['id'] ?>" target="_blank">Struk</a>
          <?php if($r['status']==='sukses'): ?>
          <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="batal"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-danger" data-confirm="Batalkan transaksi ini? Stok akan dikembalikan.">Batal</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?= render_pagination($pg, "riwayat.php?d1=$d1&d2=$d2") ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
