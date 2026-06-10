<?php
require_once __DIR__ . '/../../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_role('admin');
$page_title = 'Kategori Produk';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? '');
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $nama = sanitize($_POST['nama'] ?? '');
    $ket = sanitize($_POST['keterangan'] ?? '');
    try {
        if ($aksi === 'tambah' && $nama) {
            $stmt = $pdo->prepare("INSERT INTO kategori (nama, keterangan) VALUES (?, ?)");
            $stmt->execute([$nama, $ket]);
            set_flash('success', 'Kategori berhasil ditambah.');
        } elseif ($aksi === 'edit' && $id && $nama) {
            $stmt = $pdo->prepare("UPDATE kategori SET nama=?, keterangan=? WHERE id=?");
            $stmt->execute([$nama, $ket, $id]);
            set_flash('success', 'Kategori berhasil diubah.');
        } elseif ($aksi === 'hapus' && $id) {
            $stmt = $pdo->prepare("DELETE FROM kategori WHERE id=?");
            $stmt->execute([$id]);
            set_flash('success', 'Kategori dihapus.');
        }
    } catch (Exception $e) {
        set_flash('danger', 'Gagal: ' . $e->getMessage());
    }
    redirect(BASE_URL . '/pages/kategori/index.php');
}

$edit = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM kategori WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

$page = max(1,(int)($_GET['page'] ?? 1));
$total = $pdo->query("SELECT COUNT(*) FROM kategori")->fetchColumn();
$pg = paginate($total, $page);
$rows = $pdo->query("SELECT k.*, (SELECT COUNT(*) FROM barang b WHERE b.kategori_id=k.id) jml FROM kategori k ORDER BY k.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<div class="grid grid-2">
  <div class="card">
    <h3 class="card-title"><?= $edit ? 'Edit' : 'Tambah' ?> Kategori</h3>
    <form method="post" data-validate>
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="<?= $edit?'edit':'tambah' ?>">
      <?php if($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
      <div class="form-group"><label>Nama Kategori</label><input type="text" name="nama" class="form-control" required value="<?= e($edit['nama'] ?? '') ?>"></div>
      <div class="form-group"><label>Keterangan</label><textarea name="keterangan" class="form-control" rows="3"><?= e($edit['keterangan'] ?? '') ?></textarea></div>
      <button class="btn"><?= $edit?'Update':'Simpan' ?></button>
      <?php if($edit): ?><a href="index.php" class="btn btn-secondary">Batal</a><?php endif; ?>
    </form>
  </div>
  <div class="card">
    <h3 class="card-title">Daftar Kategori</h3>
    <table class="table">
      <thead><tr><th>#</th><th>Nama</th><th>Keterangan</th><th>Jml Produk</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach($rows as $i=>$r): ?>
        <tr>
          <td><?= $pg['offset']+$i+1 ?></td>
          <td><?= e($r['nama']) ?></td>
          <td><?= e($r['keterangan']) ?></td>
          <td class="text-center"><?= $r['jml'] ?></td>
          <td>
            <a class="btn btn-sm btn-warning" href="?edit=<?= $r['id'] ?>">Edit</a>
            <form method="post" style="display:inline">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="id" value="<?= $r['id'] ?>">
              <button class="btn btn-sm btn-danger" data-confirm="Hapus kategori ini?">Hapus</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?= render_pagination($pg, 'index.php') ?>
  </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
