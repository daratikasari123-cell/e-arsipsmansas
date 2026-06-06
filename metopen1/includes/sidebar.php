<?php
// includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
$user_role = $_SESSION['user_role'] ?? '';
$user_name = $_SESSION['user_name'] ?? 'Pengguna';
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <img src="assets/images/logo_school.png" alt="Logo SMAN 1 Sukoharjo" class="sidebar-logo">
        <div class="sidebar-brand">
            <h1>E-Arsip Smansas</h1>
            <p>SMAN 1 Sukoharjo</p>
        </div>
    </div>
    
    <ul class="sidebar-menu">
        <li class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
            <a href="dashboard.php">
                <i class="fas fa-chart-pie"></i>
                <span>Dashboard</span>
            </a>
        </li>
        
        <li class="<?= $current_page == 'surat-masuk.php' ? 'active' : '' ?>">
            <a href="surat-masuk.php">
                <i class="fas fa-envelope-open-text"></i>
                <span>Surat Masuk</span>
            </a>
        </li>
        
        <li class="<?= $current_page == 'surat-keluar.php' ? 'active' : '' ?>">
            <a href="surat-keluar.php">
                <i class="fas fa-paper-plane"></i>
                <span>Surat Keluar</span>
            </a>
        </li>

        <?php if ($user_role === 'admin'): ?>
        <li class="<?= $current_page == 'buat-surat.php' ? 'active' : '' ?>">
            <a href="buat-surat.php">
                <i class="fas fa-file-signature"></i>
                <span>Buat Surat</span>
            </a>
        </li>
        <?php endif; ?>
        
        <li class="<?= $current_page == 'disposisi.php' ? 'active' : '' ?>">
            <a href="disposisi.php">
                <i class="fas fa-exchange-alt"></i>
                <span>Disposisi Surat</span>
            </a>
        </li>
        
        <li class="<?= $current_page == 'laporan.php' ? 'active' : '' ?>">
            <a href="laporan.php">
                <i class="fas fa-file-invoice"></i>
                <span>Laporan Arsip</span>
            </a>
        </li>
    </ul>
    
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="stat-icon" style="width: 40px; height: 40px; border-radius: 50%; font-size: 16px; background-color: rgba(255,255,255,0.15); color: #fff; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-user-tie"></i>
            </div>
            <div class="sidebar-user-info">
                <span class="sidebar-user-name" title="<?= sanitize($user_name) ?>">
                    <?= strlen($user_name) > 18 ? sanitize(substr($user_name, 0, 16)) . '...' : sanitize($user_name) ?>
                </span>
                <span class="sidebar-user-role">
                    <?= $user_role == 'admin' ? 'Administrator' : 'Kepala Sekolah' ?>
                </span>
            </div>
        </div>
    </div>
</aside>
