<?php
require_once __DIR__ . '/../auth.php';
$flash = get_flash();
$prefix = str_contains($_SERVER['SCRIPT_NAME'], '/pages/master/') || str_contains($_SERVER['SCRIPT_NAME'], '/pages/transaksi/') || str_contains($_SERVER['SCRIPT_NAME'], '/pages/laporan/') ? '../../' : '../';
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $prefix ?>assets/css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
  <div class="app-shell">
    <aside class="sidebar" id="sidebar">
      <div class="brand side">
    <div class="brand-mark">📕</div>

    <div>
        <strong>SI Perpus</strong>
        <span>SISTEM PERPUSTAKAAN</span>
    </div>
</div>
      <nav class="nav-menu">
        <a class="nav-link <?= ($active ?? '') === 'dashboard' ? 'active' : '' ?>"
          href="<?= $prefix ?>pages/dashboard.php"><span>⌂</span>Beranda</a>
        <div class="nav-section">DATA MASTER</div>
        <a class="nav-link <?= ($active ?? '') === 'books' ? 'active' : '' ?>"
          href="<?= $prefix ?>pages/master/buku.php"><span>▤</span>Data Buku</a>
        <a class="nav-link <?= ($active ?? '') === 'members' ? 'active' : '' ?>"
          href="<?= $prefix ?>pages/master/anggota.php"><span>♧</span>Data Anggota</a>
        <a class="nav-link <?= ($active ?? '') === 'categories' ? 'active' : '' ?>"
          href="<?= $prefix ?>pages/master/kategori.php"><span>◈</span>Kategori</a>
        <div class="nav-section">TRANSAKSI</div>
        <a class="nav-link <?= ($active ?? '') === 'borrow' ? 'active' : '' ?>"
          href="<?= $prefix ?>pages/transaksi/peminjaman.php"><span>⇄</span>Peminjaman</a>
        <a class="nav-link <?= ($active ?? '') === 'return' ? 'active' : '' ?>"
          href="<?= $prefix ?>pages/transaksi/pengembalian.php"><span>↩</span>Pengembalian</a>
        <div class="nav-section">LAPORAN</div>
        <a class="nav-link <?= ($active ?? '') === 'reports' ? 'active' : '' ?>"
          href="<?= $prefix ?>pages/laporan/laporan.php"><span>▥</span>Laporan</a>
        <a class="nav-link <?= ($active ?? '') === 'settings' ? 'active' : '' ?>"
          href="<?= $prefix ?>pages/pengaturan.php"><span>⚙</span>Pengaturan</a>
      </nav>
      <div class="userbox">
        <div class="avatar">A</div>
        <div><strong><?= e($_SESSION['admin_nama'] ?? 'Administrator') ?></strong><span>Administrator</span></div><a
          title="Logout" href="<?= $prefix ?>logout.php">↪</a>
      </div>
    </aside>
    <main class="main-content">
      <header class="topbar">
        <button class="mobile-toggle" id="sidebarToggle">☰</button>
        <div>
          <h1><?= e($heading ?? 'Beranda Utama') ?></h1>
          <p><?= e($subtitle ?? 'Kelola data perpustakaan secara terintegrasi.') ?></p>
        </div>
        <div class="top-actions">
          <div class="search-mini">⌕ <input id="globalSearch" placeholder="Cari buku, anggota..."
              aria-label="Pencarian"></div><span class="notification">♧</span>
        </div>
      </header>
      <?php if ($flash): ?>
        <div class="alert <?= e($flash[0]) ?>" data-auto-dismiss><?= e($flash[1]) ?></div><?php endif; ?>