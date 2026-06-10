<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/config.php';

// Ambil kategori dari database
$kategori_list = $pdo->query("SELECT nama FROM kategori ORDER BY nama")->fetchAll(PDO::FETCH_COLUMN);

$spreadsheet = new Spreadsheet();

// ===== SHEET 2: Daftar Kategori =====
$sheetKat = $spreadsheet->createSheet(1);
$sheetKat->setTitle('Kategori');
$sheetKat->setCellValue('A1', 'Kategori');
$sheetKat->getStyle('A1')->applyFromArray([
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1e7a3c']],
]);
foreach ($kategori_list as $i => $kat) {
    $sheetKat->setCellValue('A'.($i+2), $kat);
}
$sheetKat->getColumnDimension('A')->setAutoSize(true);

//  SHEET 1: Template Import 
$sheet = $spreadsheet->getSheet(0);
$sheet->setTitle('Import Barang');

// Header
$headers = ['kategori', 'nama', 'ukuran', 'harga_beli', 'harga_jual', 'stok', 'minimal_stok'];
foreach ($headers as $i => $h) {
    $col = chr(65 + $i);
    $sheet->setCellValue($col.'1', $h);
    $sheet->getStyle($col.'1')->applyFromArray([
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1e7a3c']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    ]);
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Dropdown kategori untuk baris 2-100
$jml_kat = count($kategori_list);
for ($row = 2; $row <= 100; $row++) {
    $validation = $sheet->getCell('A'.$row)->getDataValidation();
    $validation->setType(DataValidation::TYPE_LIST);
    $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
    $validation->setAllowBlank(true);
    $validation->setShowDropDown(true);
    $validation->setFormula1('Kategori!$A$2:$A$'.($jml_kat+1));
}

// Contoh data
$contoh = [
    ['Baju Seragam', 'Baju Batik Hijau', 'S', 50000, 75000, 20, 5],
    ['ATK', 'Buku Tugas', '', 3000, 5000, 50, 10],
];
foreach ($contoh as $i => $row) {
    foreach ($row as $j => $val) {
        $sheet->setCellValue(chr(65+$j).($i+2), $val);
    }
}

// Set sheet aktif ke sheet 1
$spreadsheet->setActiveSheetIndex(0);

$writer = new Xlsx($spreadsheet);
$writer->save(__DIR__ . '/template.xlsx');
echo "Template berhasil dibuat!";