<?php
require_once __DIR__ . '/../../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_role('admin');
$page_title = 'Stock Opname';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? '');
    $items = $_POST['items'] ?? [];
    $alasan_list = $_POST['alasan'] ?? [];
    $keterangan = sanitize($_POST['keterangan'] ?? 'Stock Opname');
    $uid = $_SESSION['user']['id'];
    $berhasil = 0;

    try {
        $pdo->beginTransaction();
        foreach ($items as $barang_id => $stok_fisik) {
            $barang_id = (int)$barang_id;
            $stok_fisik = (int)$stok_fisik;
            if ($stok_fisik < 0) continue;

            $s = $pdo->prepare("SELECT stok FROM barang WHERE id=?");
            $s->execute([$barang_id]);
            $stok_sistem = (int)$s->fetchColumn();

            $selisih = $stok_fisik - $stok_sistem;
            if ($selisih === 0) continue;

            $alasan = sanitize($alasan_list[$barang_id] ?? 'Tidak disebutkan');

            $pdo->prepare("UPDATE barang SET stok=? WHERE id=?")->execute([$stok_fisik, $barang_id]);

            $ket = $keterangan . ' | Sistem: '.$stok_sistem.' → Fisik: '.$stok_fisik.' | Selisih: '.($selisih > 0 ? '+'.$selisih : $selisih).' | Alasan: '.$alasan;
            $pdo->prepare("INSERT INTO persediaan (barang_id, user_id, jumlah, keterangan, tanggal) VALUES (?, ?, ?, ?, NOW())")
                ->execute([$barang_id, $uid, $selisih, $ket]);

            $berhasil++;
        }
        $pdo->commit();
        set_flash('success', "Stock opname selesai. $berhasil barang disesuaikan.");
    } catch (Exception $e) {
        $pdo->rollBack();
        set_flash('danger', 'Gagal: ' . $e->getMessage());
    }
    redirect(BASE_URL . '/pages/stock_opname/index.php');
}

$q = sanitize($_GET['q'] ?? '');
$fk = (int)($_GET['kategori'] ?? 0);
$where = "WHERE 1=1";
$par = [];
if ($q) { $where .= " AND b.nama LIKE ?"; $par[] = "%$q%"; }
if ($fk) { $where .= " AND b.kategori_id=?"; $par[] = $fk; }

$barangs = $pdo->prepare("SELECT b.*, k.nama kat FROM barang b JOIN kategori k ON k.id=b.kategori_id $where ORDER BY k.nama, b.nama, FIELD(b.ukuran,'S','M','L','XL','3L','4L','5L','6L','7L','8L','9L')");
$barangs->execute($par);
$barangs = $barangs->fetchAll();
$kats = $pdo->query("SELECT * FROM kategori ORDER BY nama")->fetchAll();

$alasan_options = ['Rusak/cacat', 'Hilang', 'Sampel/hadiah', 'Salah hitung sebelumnya', 'Lainnya'];

include __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <h3 class="card-title">Stock Opname</h3>
  <p style="color:var(--muted);margin-bottom:12px">Isi kolom <strong>Stok Fisik</strong> sesuai hasil hitung di gudang. Kolom alasan wajib diisi jika ada selisih.</p>

  <form class="search-bar" method="get" style="margin-bottom:16px">
    <input name="q" placeholder="Cari barang..." value="<?= e($q) ?>">
    <select name="kategori">
      <option value="0">Semua Kategori</option>
      <?php foreach($kats as $k): ?>
        <option value="<?= $k['id'] ?>" <?= $fk==$k['id']?'selected':'' ?>><?= e($k['nama']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-secondary" type="submit">Filter</button>
  </form>

  <form method="post" id="form-opname">
    <?= csrf_field() ?>
    <div class="form-group">
      <label>Keterangan</label>
      <input type="text" name="keterangan" class="form-control" value="Stock Opname <?= date('d/m/Y') ?>" style="max-width:400px">
    </div>
    <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Nama Barang</th>
          <th>Ukuran</th>
          <th>Kategori</th>
          <th class="text-right">Stok Sistem</th>
          <th style="width:120px">Stok Fisik</th>
          <th class="text-right">Selisih</th>
          <th style="width:180px">Alasan Selisih</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($barangs as $i => $b): ?>
        <tr id="row-<?= $b['id'] ?>">
          <td><?= $i+1 ?></td>
          <td><?= e($b['nama']) ?></td>
          <td><?= e($b['ukuran']) ?></td>
          <td><?= e($b['kat']) ?></td>
          <td class="text-right"><strong><?= $b['stok'] ?></strong></td>
          <td>
            <input type="number" min="0"
              name="items[<?= $b['id'] ?>]"
              class="form-control stok-fisik"
              data-sistem="<?= $b['stok'] ?>"
              data-id="<?= $b['id'] ?>"
              placeholder="<?= $b['stok'] ?>"
              style="width:90px">
          </td>
          <td class="text-right selisih" id="selisih-<?= $b['id'] ?>">-</td>
          <td>
            <select name="alasan[<?= $b['id'] ?>]" class="form-control alasan-select" id="alasan-<?= $b['id'] ?>" disabled style="font-size:12px">
              <?php foreach ($alasan_options as $a): ?>
                <option value="<?= $a ?>"><?= $a ?></option>
              <?php endforeach; ?>
            </select>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <div style="margin-top:16px;display:flex;gap:10px;align-items:center">
      <button class="btn btn-success" type="submit">Simpan Stock Opname</button>
      <span id="info-perubahan" style="color:var(--muted);font-size:13px">Belum ada perubahan</span>
    </div>
  </form>
</div>

<script>
let perubahan = 0;

document.querySelectorAll('.stok-fisik').forEach(inp => {
  inp.addEventListener('input', () => {
    const id = inp.dataset.id;
    const sistem = +inp.dataset.sistem;
    const fisik = inp.value === '' ? sistem : +inp.value;
    const selisih = fisik - sistem;
    const elSelisih = document.getElementById('selisih-' + id);
    const elAlasan = document.getElementById('alasan-' + id);

    if (inp.value === '') {
      elSelisih.textContent = '-';
      elSelisih.style.color = '';
      elAlasan.disabled = true;
    } else if (selisih === 0) {
      elSelisih.textContent = '0';
      elSelisih.style.color = 'var(--muted)';
      elAlasan.disabled = true;
    } else {
      elSelisih.textContent = selisih > 0 ? '+' + selisih : selisih;
      elSelisih.style.color = selisih > 0 ? 'var(--success)' : 'var(--danger)';
      elAlasan.disabled = false; // aktifkan dropdown alasan
    }

    perubahan = 0;
    document.querySelectorAll('.stok-fisik').forEach(i => {
      if (i.value !== '' && +i.value !== +i.dataset.sistem) perubahan++;
    });
    document.getElementById('info-perubahan').textContent =
      perubahan > 0 ? perubahan + ' barang akan disesuaikan' : 'Belum ada perubahan';
  });
});

document.getElementById('form-opname').addEventListener('submit', e => {
  if (perubahan === 0) {
    e.preventDefault();
    toast('Tidak ada perubahan stok yang diinput', 'warning');
    return;
  }
  if (!confirm('Simpan stock opname? ' + perubahan + ' barang akan disesuaikan.')) {
    e.preventDefault();
  }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>