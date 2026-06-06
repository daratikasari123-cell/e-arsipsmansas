<?php
// includes/header.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Sistem Pengarsipan Surat' ?> | SMAN 1 Sukoharjo</title>
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= isset($is_login_page) && $is_login_page ? 'login-body' : '' ?>">

    <!-- Render Notifikasi Flash Message -->
    <?= display_flash_message(); ?>

    <?php if (!isset($is_login_page) || !$is_login_page): ?>
    <!-- Sidebar Include -->
    <?php include_once __DIR__ . '/sidebar.php'; ?>
    
    <!-- Main Content Wrapper -->
    <div class="main-content">
        <!-- Top Navbar -->
        <nav class="top-navbar">
            <div style="display: flex; align-items: center; gap: 15px;">
                <button class="toggle-sidebar-btn">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="navbar-title">
                    <?= $page_title ?? 'Dashboard' ?>
                </div>
            </div>
            
            <div class="navbar-right">
                <div class="navbar-date">
                    <i class="far fa-calendar-alt"></i>
                    <?php 
                        $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                        $h = date('w');
                        echo $hari[$h] . ', ' . format_date(date('Y-m-d'));
                    ?>
                </div>
                <a href="logout.php" class="btn-logout-nav">
                    <i class="fas fa-sign-out-alt"></i> Keluar
                </a>
            </div>
        </nav>
        
        <!-- Content Wrapper -->
        <div class="content-wrapper">
    <?php endif; ?>
