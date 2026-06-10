<?php
require_once __DIR__ . '/../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_role(['admin','pegawai']);

header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['ok'=>false,'msg'=>'method']); exit; }
csrf_verify($_POST['csrf_token'] ?? '');

$items = json_decode($_POST['items'] ?? '[]', true);
$bayar = (float)($_POST['bayar'] ?? 0);
if (!is_array($items) || empty($items)) { echo json_encode(['ok'=>false,'msg'=>'Keranjang kosong']); exit; }

try {
    $pdo->beginTransaction();
    $total = 0;
    foreach ($items as $it) {
        $stmt = $pdo->prepare("SELECT stok, harga_jual, nama, ukuran FROM barang WHERE id=? FOR UPDATE");
        $stmt->execute([(int)$it['barang_id']]);
        $b = $stmt->fetch();
        if (!$b) throw new Exception('Barang tidak ditemukan');
        if ($b['stok'] < (int)$it['qty']) throw new Exception('Stok tidak cukup untuk '.$b['nama']);
        $total += $b['harga_jual'] * (int)$it['qty'];
    }
    if ($bayar < $total) throw new Exception('Pembayaran kurang');

    $kode = 'TRX' . date('YmdHis') . rand(10,99);
    $stmt = $pdo->prepare("INSERT INTO transaksi (kode_transaksi,user_id,total,bayar,kembalian,status) VALUES (?,?,?,?,?, 'sukses')");
    $stmt->execute([$kode, $_SESSION['user']['id'], $total, $bayar, $bayar-$total]);
    $tid = $pdo->lastInsertId();

    foreach ($items as $it) {
        $s = $pdo->prepare("SELECT nama,ukuran,harga_jual FROM barang WHERE id=?");
        $s->execute([(int)$it['barang_id']]);
        $b = $s->fetch();
        $namaSnap = trim($b['nama'] . ' ' . ($b['ukuran'] ?? ''));
        $sub = $b['harga_jual'] * (int)$it['qty'];
        $pdo->prepare("INSERT INTO transaksi_detail (transaksi_id,barang_id,nama_snapshot,harga,qty,subtotal) VALUES (?,?,?,?,?,?)")
            ->execute([$tid,(int)$it['barang_id'],$namaSnap,$b['harga_jual'],(int)$it['qty'],$sub]);
        $pdo->prepare("UPDATE barang SET stok = stok - ? WHERE id=?")->execute([(int)$it['qty'],(int)$it['barang_id']]);
    }
    $pdo->commit();
    echo json_encode(['ok'=>true,'id'=>$tid,'kode'=>$kode]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['ok'=>false,'msg'=>$e->getMessage()]);
}