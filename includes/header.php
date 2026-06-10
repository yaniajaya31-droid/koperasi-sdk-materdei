<?php
require_once __DIR__ . '/auth.php';
require_login();
$flash = get_flash();
$role = $_SESSION['user']['role'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($page_title ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<style>
.menu-item { display: flex; align-items: center; gap: 9px; }
.menu-item svg { width: 16px; height: 16px; flex-shrink: 0; opacity: .8; }
</style>
</head>
<body>
<div class="app">
  <aside class="sidebar">
    <div class="brand">
      <h2>Koperasi</h2>
      <small>SDK Mater Dei</small>
    </div>
    <nav class="menu">
      <a href="<?= BASE_URL ?>/pages/dashboard/index.php" class="menu-item"><i data-lucide="layout-dashboard"></i> Dashboard</a>
      <?php if (has_role('admin')): ?>
        <a href="<?= BASE_URL ?>/pages/kategori/index.php" class="menu-item"><i data-lucide="tag"></i> Kategori</a>
      <?php endif; ?>
      <a href="<?= BASE_URL ?>/pages/barang/index.php" class="menu-item"><i data-lucide="package"></i> Data Barang</a>
      <a href="<?= BASE_URL ?>/pages/persediaan/index.php" class="menu-item"><i data-lucide="archive"></i> Persediaan</a>
      <?php if (has_role('admin')): ?>
  <a href="<?= BASE_URL ?>/pages/import/index.php" class="menu-item"><i data-lucide="upload"></i> Import Barang</a>
<?php endif; ?>
<a href="<?= BASE_URL ?>/pages/kartu_stok/index.php" class="menu-item"><i data-lucide="clipboard-list"></i> Kartu Stok</a>
<?php if (has_role('admin')): ?>
  <a href="<?= BASE_URL ?>/pages/stock_opname/index.php" class="menu-item"><i data-lucide="clipboard-check"></i> Stock Opname</a>
<?php endif; ?>     
<?php if (has_role(['admin','pegawai'])): ?>
        <a href="<?= BASE_URL ?>/pages/pos/index.php" class="menu-item"><i data-lucide="shopping-cart"></i> Transaksi POS</a>
        <a href="<?= BASE_URL ?>/pages/pos/riwayat.php" class="menu-item"><i data-lucide="clock"></i> Riwayat Transaksi</a>
      <?php endif; ?>
      <?php if (has_role(['admin','kepsek'])): ?>
        <a href="<?= BASE_URL ?>/pages/laporan/index.php" class="menu-item"><i data-lucide="bar-chart-2"></i> Laporan</a>
      <?php endif; ?>
      <?php if (has_role('admin')): ?>
        <a href="<?= BASE_URL ?>/pages/user/index.php" class="menu-item"><i data-lucide="users"></i> Manajemen User</a>
        <a href="<?= BASE_URL ?>/pages/sistem/backup.php" class="menu-item"><i data-lucide="database"></i> Backup DB</a>
        <a href="<?= BASE_URL ?>/pages/pengaturan/index.php" class="menu-item"><i data-lucide="settings"></i> Pengaturan</a>
        <?php endif; ?>
      <a href="<?= BASE_URL ?>/pages/profil/index.php" class="menu-item"><i data-lucide="user"></i> Profil</a>
      <a href="<?= BASE_URL ?>/pages/auth/logout.php" class="menu-item logout"><i data-lucide="log-out"></i> Logout</a>
    </nav>
  </aside>
  <main class="main">
    <header class="topbar">
      <div>
        <h1><?= e($page_title ?? 'Dashboard') ?></h1>
      </div>
      <div class="userbox">
    <span class="badge badge-<?= e($role) ?>"><?= strtoupper(e($role)) ?></span>
    <strong><?= e($_SESSION['user']['nama']) ?></strong>
    <?php
    $foto_session = $_SESSION['user']['foto'] ?? '';
    if ($foto_session && file_exists(UPLOAD_PATH . 'profil/' . $foto_session)):
    ?>
        <img src="<?= BASE_URL ?>/assets/img/profil/<?= e($foto_session) ?>" class="avatar" alt="foto">
    <?php else: ?>
        <div class="avatar-placeholder"><?= strtoupper(mb_substr($_SESSION['user']['nama'], 0, 1)) ?></div>
    <?php endif; ?>
</div>
    </header>
    <section class="content">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
      <?php endif; ?>
      <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
<?php endif; ?>