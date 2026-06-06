<?php
// index.php
$page_title = 'Login';
$is_login_page = true;

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        set_flash_message('error', 'Username dan Password wajib diisi.');
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM user WHERE username = :username");
            $stmt->execute(['username' => $username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Set Session
                $_SESSION['user_id'] = $user['id_user'];
                $_SESSION['user_name'] = $user['nama_lengkap'];
                $_SESSION['user_username'] = $user['username'];
                $_SESSION['user_role'] = $user['role'];
                
                set_flash_message('success', 'Selamat datang, ' . $user['nama_lengkap'] . '!');
                header("Location: dashboard.php");
                exit;
            } else {
                set_flash_message('error', 'Username atau Password salah.');
            }
        } catch (PDOException $e) {
            set_flash_message('error', 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }
    }
}

include_once __DIR__ . '/includes/header.php';
?>

<div class="login-container">
    <img src="assets/images/logo_school.png" alt="Logo SMAN 1 Sukoharjo" class="login-logo">
    
    <div class="login-header">
        <h2>E-Arsip Smansas</h2>
        <p>Sistem Pengarsipan Surat SMAN 1 Sukoharjo</p>
    </div>
    
    <form class="login-form" action="" method="POST" autocomplete="off">
        <div class="form-group">
            <label for="username">Username</label>
            <div class="input-group">
                <input type="text" id="username" name="username" placeholder="Masukkan username" required autofocus value="<?= isset($_POST['username']) ? sanitize($_POST['username']) : '' ?>">
                <i class="fas fa-user"></i>
            </div>
        </div>
        
        <div class="form-group">
            <label for="password">Password</label>
            <div class="input-group">
                <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                <i class="fas fa-lock"></i>
            </div>
        </div>
        
        <button type="submit" class="btn-login">
            <i class="fas fa-sign-in-alt"></i> Masuk ke Sistem
        </button>
    </form>
    
    <div style="margin-top: 25px; font-size: 12px; color: var(--text-muted);">
        <p>Hak Akses Khusus Tata Usaha & Kepala Sekolah</p>
        <p style="margin-top: 5px; font-weight: 500;">SMAN 1 Sukoharjo &copy; 2026</p>
    </div>
</div>

<?php
include_once __DIR__ . '/includes/footer.php';
?>
