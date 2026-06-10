<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../vendor/autoload.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_role('admin');
$page_title = 'Import Barang via Excel';

use PhpOffice\PhpSpreadsheet\IOFactory;

$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? '');

    if (!empty($_FILES['xlsx']['tmp_name'])) {
        $ext = strtolower(pathinfo($_FILES['xlsx']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls'])) {
            set_flash('danger', 'File harus berformat Excel (.xlsx atau .xls)');
            redirect(BASE_URL . '/pages/import/index.php');
        }

        try {
            $spreadsheet = IOFactory::load($_FILES['xlsx']['tmp_name']);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();
            array_shift($rows); // skip header

            $inserted = 0; $skipped = 0; $errors = [];
            $tmp = [];
            foreach ($pdo->query("SELECT nama, id FROM kategori")->fetchAll() as $k) {
                $tmp[strtolower($k['nama'])] = $k['id'];
            }
            $kats_flip = $tmp;

            $row_num = 1;
            foreach ($rows as $row) {
                $row_num++;
                // Skip baris kosong
                if (empty(array_filter($row))) continue;
                if (count($row) < 5) { $errors[] = "Baris $row_num: kolom kurang."; $skipped++; continue; }

                [$kat_nama, $nama, $ukuran, $harga_beli, $harga_jual] = array_map('trim', array_slice($row, 0, 5));
                $stok = isset($row[5]) ? (int)$row[5] : 0;
                $minimal_stok = isset($row[6]) ? (int)$row[6] : 5;

                $kat_key = strtolower($kat_nama);
                if (!isset($kats_flip[$kat_key])) {
                    $pdo->prepare("INSERT IGNORE INTO kategori (nama) VALUES (?)")->execute([$kat_nama]);
                    $kat_id = $pdo->lastInsertId();
                    if (!$kat_id) $kat_id = $pdo->query("SELECT id FROM kategori WHERE nama=".$pdo->quote($kat_nama))->fetchColumn();
                    $kats_flip[$kat_key] = $kat_id;
                } else {
                    $kat_id = $kats_flip[$kat_key];
                }

                if (!$nama) { $errors[] = "Baris $row_num: nama kosong."; $skipped++; continue; }

                try {
                    $pdo->prepare("INSERT INTO barang (kategori_id,nama,ukuran,harga_beli,harga_jual,stok,minimal_stok) VALUES (?,?,?,?,?,?,?)")
                        ->execute([$kat_id, $nama, $ukuran ?: null, (float)$harga_beli, (float)$harga_jual, $stok, $minimal_stok]);
                    $inserted++;
                } catch (Exception $e) {
                    $errors[] = "Baris $row_num: " . $e->getMessage();
                    $skipped++;
                }
            }
            $result = compact('inserted', 'skipped', 'errors');
        } catch (Exception $e) {
            set_flash('danger', 'Gagal baca file: ' . $e->getMessage());
            redirect(BASE_URL . '/pages/import/index.php');
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <h3 class="card-title">Import Barang via Excel</h3>
  <p style="color:var(--muted);margin-bottom:16px">
    Format kolom Excel: <code>kategori, nama, ukuran, harga_beli, harga_jual, stok, minimal_stok</code><br>
    Baris pertama adalah header (dilewati otomatis).
  </p>
  <a href="<?= BASE_URL ?>/pages/import/template.xlsx" class="btn btn-secondary" style="margin-bottom:16px">
    📥 Unduh Template Excel
  </a>
  <form method="post" enctype="multipart/form-data" data-validate>
    <?= csrf_field() ?>
    <div class="form-group">
      <label>Pilih File Excel</label>
      <input type="file" name="xlsx" class="form-control" accept=".xlsx,.xls" required>
      <small style="color:var(--muted)">Format: .xlsx atau .xls</small>
    </div>
    <button class="btn">Upload & Import</button>
  </form>
</div>

<?php if ($result): ?>
<div class="card">
  <h3 class="card-title">Hasil Import</h3>
  <div class="grid grid-2" style="margin-bottom:12px">
    <div class="stat-card success"><h3>Berhasil</h3><div class="val"><?= $result['inserted'] ?> barang</div></div>
    <div class="stat-card warn"><h3>Gagal / Dilewati</h3><div class="val"><?= $result['skipped'] ?> baris</div></div>
  </div>
  <?php if (!empty($result['errors'])): ?>
    <div class="alert alert-warning">
      <strong>Detail Error:</strong><br>
      <?php foreach ($result['errors'] as $err): ?><?= e($err) ?><br><?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?php if ($result['inserted'] > 0): ?>
    <a href="<?= BASE_URL ?>/pages/barang/index.php" class="btn btn-success">Lihat Data Barang</a>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>