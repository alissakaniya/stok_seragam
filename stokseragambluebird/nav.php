<?php
wajibAdmin();

$halaman = basename($_SERVER['PHP_SELF']);
?>

<header class="topbar">
    <div class="brand">
        <div class="brand-icon">B</div>
        <div>
            <strong>BLUEBIRD</strong>
            <small>STOCK MANAGEMENT</small>
        </div>
    </div>

    <div class="admin-info">
        <span>Admin: <?= aman($_SESSION['admin_username']) ?></span>
        <a href="logout.php" class="logout-link"
           onclick="return confirm('Yakin ingin keluar?')">
            Keluar
        </a>
    </div>
</header>

<div class="main-layout">
    <aside class="sidebar">
        <div class="sidebar-title">MENU UTAMA</div>

        <a href="dashboard.php"
           class="<?= $halaman == 'dashboard.php' ? 'active' : '' ?>">
            <span>▦</span> Dashboard
        </a>

        <a href="transaksi.php"
           class="<?= $halaman == 'transaksi.php' ? 'active' : '' ?>">
            <span>⇄</span> Transaksi Stok
        </a>

        <a href="kelola-stok.php"
           class="<?= $halaman == 'kelola-stok.php' ? 'active' : '' ?>">
            <span>▤</span> Pengaturan Stok
        </a>

        <a href="laporan.php"
           class="<?= $halaman == 'laporan.php' ? 'active' : '' ?>">
            <span>▧</span> Laporan
        </a>

        <a href="riwayat.php"
           class="<?= $halaman == 'riwayat.php' ? 'active' : '' ?>">
            <span>◷</span> Riwayat Transaksi
        </a>

        <div class="sidebar-title sidebar-settings">PENGATURAN</div>

        <a href="password.php"
           class="<?= $halaman == 'password.php' ? 'active' : '' ?>">
            <span>⚙</span> Ganti Password
        </a>
    </aside>

    <main class="content">