<?php
require_once __DIR__ . '/../../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_role('admin');

$fn = 'backup_koperasi_' . date('Ymd_His') . '.sql';
header('Content-Type: application/sql');
header("Content-Disposition: attachment; filename=\"$fn\"");

echo "-- Backup Database Koperasi SDK Mater Dei\n";
echo "-- Tanggal: " . date('Y-m-d H:i:s') . "\n";
echo "SET FOREIGN_KEY_CHECKS=0;\n\n";

$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $tbl) {
    $create = $pdo->query("SHOW CREATE TABLE `$tbl`")->fetch(PDO::FETCH_NUM);
    echo "DROP TABLE IF EXISTS `$tbl`;\n";
    echo $create[1] . ";\n\n";
    $rows = $pdo->query("SELECT * FROM `$tbl`")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        $cols = array_map(fn($c)=>"`$c`", array_keys($r));
        $vals = array_map(fn($v)=> $v===null ? 'NULL' : $pdo->quote($v), array_values($r));
        echo "INSERT INTO `$tbl` (" . implode(',',$cols) . ") VALUES (" . implode(',',$vals) . ");\n";
    }
    echo "\n";
}
echo "SET FOREIGN_KEY_CHECKS=1;\n";
