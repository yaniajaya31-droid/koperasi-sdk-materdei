<?php
require_once __DIR__ . '/../../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_role('admin');
$page_title = 'Manajemen User';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_verify($_POST['csrf_token'] ?? '');
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $username = sanitize($_POST['username'] ?? '');
    $nama = sanitize($_POST['nama'] ?? '');
    $role = sanitize($_POST['role'] ?? 'pegawai');
    $pwd = $_POST['password'] ?? '';
    try {
        if ($aksi==='tambah') {
            if (!$username || !$nama || !$pwd) throw new Exception('Semua field wajib diisi');
            if (strlen($pwd) < 8) throw new Exception('Password minimal 8 karakter');
            if (!preg_match('/[A-Z]/', $pwd)) throw new Exception('Password harus ada huruf besar');
            if (!preg_match('/[0-9]/', $pwd)) throw new Exception('Password harus ada angka');
            if (!preg_match('/[@#$%^&*!]/', $pwd)) throw new Exception('Password harus ada simbol (@#$%^&*!)');
            $hash = password_hash($pwd, PASSWORD_BCRYPT);
            $pdo->prepare("INSERT INTO users (username,password,nama,role) VALUES (?,?,?,?)")->execute([$username,$hash,$nama,$role]);
            set_flash('success','User ditambah.');
        } elseif ($aksi==='edit' && $id) {
            if ($pwd) {
                if (strlen($pwd) < 8) throw new Exception('Password minimal 8 karakter');
                if (!preg_match('/[A-Z]/', $pwd)) throw new Exception('Password harus ada huruf besar');
                if (!preg_match('/[0-9]/', $pwd)) throw new Exception('Password harus ada angka');
                if (!preg_match('/[@#$%^&*!]/', $pwd)) throw new Exception('Password harus ada simbol (@#$%^&*!)');
                $hash = password_hash($pwd, PASSWORD_BCRYPT);
                $pdo->prepare("UPDATE users SET username=?,nama=?,role=?,password=? WHERE id=?")->execute([$username,$nama,$role,$hash,$id]);
            } else {
                $pdo->prepare("UPDATE users SET username=?,nama=?,role=? WHERE id=?")->execute([$username,$nama,$role,$id]);
            }
            set_flash('success','User diubah.');
        } elseif ($aksi==='hapus' && $id) {
            if ($id == $_SESSION['user']['id']) throw new Exception('Tidak bisa hapus akun sendiri');
            $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
            set_flash('success','User dihapus.');
        }
    } catch (Exception $e) { set_flash('danger','Gagal: '.$e->getMessage()); }
    redirect(BASE_URL.'/pages/user/index.php');
}

$edit = null;
if (!empty($_GET['edit'])) {
    $s = $pdo->prepare("SELECT * FROM users WHERE id=?"); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch();
}

$q = sanitize($_GET['q'] ?? '');
$par = []; $w = "WHERE 1=1";
if ($q) { $w .= " AND (username LIKE ? OR nama LIKE ?)"; $par = ["%$q%","%$q%"]; }
$page = max(1,(int)($_GET['page'] ?? 1));
$tot = $pdo->prepare("SELECT COUNT(*) FROM users $w"); $tot->execute($par); $total = $tot->fetchColumn();
$pg = paginate($total,$page);
$s = $pdo->prepare("SELECT * FROM users $w ORDER BY id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$s->execute($par); $rows = $s->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>
<div class="grid grid-2">
<div class="card">
  <h3 class="card-title"><?= $edit?'Edit':'Tambah' ?> User</h3>
  <form method="post" data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="<?= $edit?'edit':'tambah' ?>">
    <?php if($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
    <div class="form-group"><label>Username</label><input name="username" class="form-control" required value="<?= e($edit['username']??'') ?>"></div>
    <div class="form-group"><label>Nama Lengkap</label><input name="nama" class="form-control" required value="<?= e($edit['nama']??'') ?>"></div>
    <div class="form-group"><label>Role</label>
      <select name="role" class="form-control">
        <?php foreach(['admin','kepsek','pegawai'] as $r): ?><option value="<?= $r ?>" <?= ($edit['role']??'')==$r?'selected':'' ?>><?= ucfirst($r) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label>Password <?php if($edit):?><small>(kosongkan jika tidak diubah)</small><?php endif;?></label>
      <small style="color:var(--muted);display:block;margin-bottom:4px">Min. 8 karakter, huruf besar, angka, dan simbol (@#$%^&*!)</small>
      <input type="password" name="password" class="form-control" <?= $edit?'':'required' ?>>
    </div>
    <button class="btn"><?= $edit?'Update':'Simpan' ?></button>
    <?php if($edit): ?><a href="index.php" class="btn btn-secondary">Batal</a><?php endif; ?>
  </form>
</div>
<div class="card">
  <h3 class="card-title">Daftar User</h3>
  <form class="search-bar" method="get"><input name="q" placeholder="Cari user..." value="<?= e($q) ?>"><button class="btn">Cari</button></form>
  <table class="table">
    <thead><tr><th>#</th><th>Username</th><th>Nama</th><th>Role</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach($rows as $i=>$r): ?>
      <tr>
        <td><?= $pg['offset']+$i+1 ?></td>
        <td><?= e($r['username']) ?></td>
        <td><?= e($r['nama']) ?></td>
        <td><span class="badge badge-<?= e($r['role']) ?>"><?= strtoupper($r['role']) ?></span></td>
        <td>
          <a class="btn btn-sm btn-warning" href="?edit=<?= $r['id'] ?>">Edit</a>
          <a class="btn btn-sm btn-info" href="histori.php?id=<?= $r['id'] ?>">Histori</a>
          <?php if($r['id'] != $_SESSION['user']['id']): ?>
          <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-danger" data-confirm="Hapus user?">Hapus</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?= render_pagination($pg, 'index.php?q='.urlencode($q)) ?>
</div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>