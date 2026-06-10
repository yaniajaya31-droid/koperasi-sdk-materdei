<?php
require_once __DIR__ . '/../../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_login();
$page_title = 'Data Barang';
$is_admin = has_role('admin');

if ($is_admin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? '');
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $data = [
        'kategori_id' => (int)($_POST['kategori_id'] ?? 0),
        'nama' => sanitize($_POST['nama'] ?? ''),
        'ukuran' => sanitize($_POST['ukuran'] ?? '') ?: null,
        'harga_beli' => (float)($_POST['harga_beli'] ?? 0),
        'harga_jual' => (float)($_POST['harga_jual'] ?? 0),
        'stok' => (int)($_POST['stok'] ?? 0),
        'minimal_stok' => (int)($_POST['minimal_stok'] ?? 5),
    ];
    try {
        if ($aksi === 'tambah') {
            $stmt = $pdo->prepare("INSERT INTO barang (kategori_id,nama,ukuran,harga_beli,harga_jual,stok,minimal_stok) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute(array_values($data));
            set_flash('success','Barang ditambah.');
        } elseif ($aksi === 'edit' && $id) {
            $stmt = $pdo->prepare("UPDATE barang SET kategori_id=?,nama=?,ukuran=?,harga_beli=?,harga_jual=?,stok=?,minimal_stok=? WHERE id=?");
            $stmt->execute([...array_values($data), $id]);
            set_flash('success','Barang diubah.');
        } elseif ($aksi === 'hapus' && $id) {
            $stmt = $pdo->prepare("DELETE FROM barang WHERE id=?");
            $stmt->execute([$id]);
            set_flash('success','Barang dihapus.');
        }
    } catch (Exception $e) { set_flash('danger', 'Gagal: ' . $e->getMessage()); }
    redirect(BASE_URL . '/pages/barang/index.php');
}

$edit = null;
if ($is_admin && !empty($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM barang WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

$q = sanitize($_GET['q'] ?? '');
$fk = (int)($_GET['kategori'] ?? 0);
$filter = sanitize($_GET['filter'] ?? '');
$where = "WHERE 1=1";
$par = [];
if ($q) { $where .= " AND b.nama LIKE ?"; $par[] = "%$q%"; }
if ($fk) { $where .= " AND b.kategori_id=?"; $par[] = $fk; }
if ($filter === 'kritis') { $where .= " AND b.stok <= b.minimal_stok AND b.stok > 0"; }
if ($filter === 'habis') { $where .= " AND b.stok = 0"; }

$page = max(1,(int)($_GET['page'] ?? 1));
$stmt = $pdo->prepare("SELECT COUNT(*) FROM barang b $where");
$stmt->execute($par);
$total = $stmt->fetchColumn();
$pg = paginate($total, $page, 15);

$stmt = $pdo->prepare("SELECT b.*, k.nama kat FROM barang b JOIN kategori k ON k.id=b.kategori_id $where ORDER BY b.nama ASC, FIELD(b.ukuran,'S','M','L','XL','3L','4L','5L','6L','7L','8L','9L') LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$stmt->execute($par);
$rows = $stmt->fetchAll();
$kats = $pdo->query("SELECT * FROM kategori ORDER BY nama")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<?php if ($is_admin): ?>
<div class="card">
  <h3 class="card-title"><?= $edit?'Edit':'Tambah' ?> Barang</h3>
  <form method="post" data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="<?= $edit?'edit':'tambah' ?>">
    <?php if($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
    <div class="form-row">
      <div class="form-group"><label>Kategori</label>
        <select name="kategori_id" class="form-control" required>
          <option value="">-- Pilih --</option>
          <?php foreach($kats as $k): ?><option value="<?= $k['id'] ?>" <?= ($edit['kategori_id']??'')==$k['id']?'selected':'' ?>><?= e($k['nama']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Nama Barang</label><input class="form-control" name="nama" required value="<?= e($edit['nama']??'') ?>"></div>
      <div class="form-group"><label>Ukuran</label><input class="form-control" name="ukuran" placeholder="kosongkan jika tidak ada" value="<?= e($edit['ukuran']??'') ?>"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label>Harga Beli</label><input type="number" min="0" class="form-control" name="harga_beli" required value="<?= e($edit['harga_beli']??0) ?>"></div>
      <div class="form-group"><label>Harga Jual</label><input type="number" min="0" class="form-control" name="harga_jual" required value="<?= e($edit['harga_jual']??0) ?>"></div>
      <div class="form-group"><label>Stok Awal</label><input type="number" min="0" class="form-control" name="stok" value="<?= e($edit['stok']??0) ?>"></div>
      <div class="form-group"><label>Minimal Stok</label><input type="number" min="0" class="form-control" name="minimal_stok" value="<?= e($edit['minimal_stok']??5) ?>"></div>
    </div>
    <button class="btn"><?= $edit?'Update':'Simpan' ?></button>
    <?php if($edit): ?><a href="index.php" class="btn btn-secondary">Batal</a><?php endif; ?>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <h3 class="card-title">Daftar Barang
    <?php if ($filter === 'kritis'): ?><span class="badge badge-warning">Filter: Stok Menipis</span>
    <?php elseif ($filter === 'habis'): ?><span class="badge badge-danger">Filter: Stok Habis</span>
    <?php endif; ?>
  </h3>
  <form class="search-bar" method="get">
    <input name="q" placeholder="Cari nama barang..." value="<?= e($q) ?>">
    <select name="kategori">
      <option value="0">Semua Kategori</option>
      <?php foreach($kats as $k): ?><option value="<?= $k['id'] ?>" <?= $fk==$k['id']?'selected':'' ?>><?= e($k['nama']) ?></option><?php endforeach; ?>
    </select>
    <select name="filter">
      <option value="">Semua Status</option>
      <option value="kritis" <?= $filter==='kritis'?'selected':'' ?>>Stok Menipis</option>
      <option value="habis" <?= $filter==='habis'?'selected':'' ?>>Stok Habis</option>
    </select>
    <button class="btn">Filter</button>
    <?php if ($filter): ?><a href="index.php" class="btn btn-secondary">Reset</a><?php endif; ?>
  </form>
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>#</th><th>Nama</th><th>Ukuran</th><th>Kategori</th><th class="text-right">H. Beli</th><th class="text-right">H. Jual</th><th class="text-right">Stok</th><th>Status</th><?php if($is_admin):?><th>Aksi</th><?php endif;?></tr></thead>
    <tbody>
      <?php foreach($rows as $i=>$r): $low = $r['stok']<=$r['minimal_stok']; ?>
        <tr class="<?= $low?'row-danger':'' ?>">
          <td><?= $pg['offset']+$i+1 ?></td>
          <td><?= e($r['nama']) ?></td>
          <td><?= e($r['ukuran']) ?></td>
          <td><?= e($r['kat']) ?></td>
          <td class="text-right"><?= rupiah($r['harga_beli']) ?></td>
          <td class="text-right"><?= rupiah($r['harga_jual']) ?></td>
          <td class="text-right"><?= $r['stok'] ?></td>
          <td><?= $low ? '<span class="badge badge-danger">Menipis</span>' : '<span class="badge badge-success">Aman</span>' ?></td>
          <?php if($is_admin): ?>
          <td>
            <a class="btn btn-sm btn-warning" href="?edit=<?= $r['id'] ?>">Edit</a>
            <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-danger" data-confirm="Hapus barang ini?">Hapus</button></form>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?= render_pagination($pg, 'index.php?q='.urlencode($q).'&kategori='.$fk.'&filter='.$filter) ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>