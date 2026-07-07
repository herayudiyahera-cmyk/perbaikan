<?php
// includes/header.php
// Catatan: file yang meng-include ini harus sudah require config.php + functions.php
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($judul_halaman) ? h($judul_halaman) . ' - AgendaKampus' : 'AgendaKampus' ?></title>
<link rel="stylesheet" href="<?= isset($di_admin) ? '../assets/css/style.css' : 'assets/css/style.css' ?>">
</head>
<body>
<header class="site-header">
    <div class="wrap">
        <a href="<?= isset($di_admin) ? '../index.php' : 'index.php' ?>" class="logo">Agenda<span>Kampus</span></a>
        <nav class="nav-menu">
            <?php if (is_logged_in()): ?>
                <?php if (current_role() === 'panitia'): ?>
                    <a href="<?= isset($di_admin) ? 'index.php' : 'admin/index.php' ?>">Kelola Event</a>
                <?php elseif (current_role() === 'superadmin'): ?>
                    <a href="<?= isset($di_admin) ? 'persetujuan.php' : 'admin/persetujuan.php' ?>">Persetujuan Organisasi</a>
                <?php else: ?>
                    <a href="<?= isset($di_admin) ? '../index.php' : 'index.php' ?>">Beranda</a>
                    <a href="<?= isset($di_admin) ? '../dashboard.php' : 'dashboard.php' ?>">Event Saya</a>
                <?php endif; ?>
                <span class="badge-role"><?= h($_SESSION['nama']) ?></span>
                <a href="<?= isset($di_admin) ? '../logout.php' : 'logout.php' ?>">Keluar</a>
            <?php else: ?>
                <a href="<?= isset($di_admin) ? '../index.php' : 'index.php' ?>">Beranda</a>
                <a href="<?= isset($di_admin) ? '../login.php' : 'login.php' ?>">Masuk</a>
                <a href="<?= isset($di_admin) ? '../register.php' : 'register.php' ?>">Daftar Akun</a>
                <a href="<?= isset($di_admin) ? '../ajukan_organisasi.php' : 'ajukan_organisasi.php' ?>">Ajukan Organisasi</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container">
