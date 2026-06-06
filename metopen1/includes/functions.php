<?php
// includes/functions.php

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Cek apakah user sudah login. Jika tidak, redirect ke login.php
 */
function check_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: index.php");
        exit;
    }
}

/**
 * Cek apakah user memiliki role tertentu. Jika tidak, redirect ke dashboard
 * $roles can be a string or an array of strings
 */
function check_role($roles) {
    check_login();
    $user_role = $_SESSION['user_role'] ?? '';
    
    if (is_array($roles)) {
        if (!in_array($user_role, $roles)) {
            $_SESSION['flash_error'] = "Anda tidak memiliki akses ke halaman tersebut.";
            header("Location: dashboard.php");
            exit;
        }
    } else {
        if ($user_role !== $roles) {
            $_SESSION['flash_error'] = "Anda tidak memiliki akses ke halaman tersebut.";
            header("Location: dashboard.php");
            exit;
        }
    }
}

/**
 * Sanitasi input data untuk mencegah XSS
 */
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Format tanggal dari YYYY-MM-DD ke format Indonesia (misal: 18 Mei 2026)
 */
function format_date($date) {
    if (empty($date) || $date == '0000-00-00') return '-';
    
    $months = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $timestamp = strtotime($date);
    $d = date('j', $timestamp);
    $m = (int)date('n', $timestamp);
    $y = date('Y', $timestamp);
    
    return $d . ' ' . $months[$m] . ' ' . $y;
}

/**
 * Set flash message untuk notifikasi
 */
function set_flash_message($type, $message) {
    if ($type === 'success') {
        $_SESSION['flash_success'] = $message;
    } elseif ($type === 'error') {
        $_SESSION['flash_error'] = $message;
    }
}

/**
 * Menampilkan flash message jika ada
 */
function display_flash_message() {
    $html = '';
    if (isset($_SESSION['flash_success'])) {
        $html .= '<div class="alert alert-success animate-fade-in" id="alert-toast">
                    <div class="alert-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="alert-content">' . $_SESSION['flash_success'] . '</div>
                    <button class="alert-close" onclick="closeAlert()">&times;</button>
                  </div>';
        unset($_SESSION['flash_success']);
    }
    if (isset($_SESSION['flash_error'])) {
        $html .= '<div class="alert alert-danger animate-fade-in" id="alert-toast">
                    <div class="alert-icon"><i class="fas fa-exclamation-circle"></i></div>
                    <div class="alert-content">' . $_SESSION['flash_error'] . '</div>
                    <button class="alert-close" onclick="closeAlert()">&times;</button>
                  </div>';
        unset($_SESSION['flash_error']);
    }
    return $html;
}

/**
 * Otomatis generate nomor agenda baru
 * Format: SM-YYYY-XXXX untuk Surat Masuk, SK-YYYY-XXXX untuk Surat Keluar
 */
function generate_agenda($type, $pdo) {
    $year = date('Y');
    if ($type === 'masuk') {
        $prefix = "SM-" . $year . "-";
        $sql = "SELECT no_agenda FROM surat_masuk WHERE no_agenda LIKE :prefix ORDER BY id_surat_masuk DESC LIMIT 1";
    } else {
        $prefix = "SK-" . $year . "-";
        $sql = "SELECT no_agenda FROM surat_keluar WHERE no_agenda LIKE :prefix ORDER BY id_surat_keluar DESC LIMIT 1";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['prefix' => $prefix . '%']);
    $last = $stmt->fetch();
    
    if ($last) {
        $last_num = substr($last['no_agenda'], -4);
        $next_num = str_pad((int)$last_num + 1, 4, '0', STR_PAD_LEFT);
    } else {
        $next_num = "0001";
    }
    
    return $prefix . $next_num;
}

/**
 * Otomatis generate nomor surat keluar
 * Format: 421.X/NNN/SMAN1/YYYY
 */
function generate_no_surat($kategori, $pdo) {
    $year = date('Y');
    $prefix_map = [
        'Undangan' => '421.1',
        'Pemberitahuan' => '421.2',
        'Dinas' => '421.3',
        'Penting' => '421.4',
        'Lainnya' => '421.9',
    ];
    $prefix = $prefix_map[$kategori] ?? '421.9';
    $pattern = $prefix . '/%/' . 'SMAN1/' . $year;

    $stmt = $pdo->prepare("SELECT no_surat FROM surat_keluar WHERE no_surat LIKE :pattern ORDER BY id_surat_keluar DESC LIMIT 1");
    $stmt->execute(['pattern' => $pattern]);
    $last = $stmt->fetch();

    if ($last && preg_match('/\/(\d+)\/SMAN1\//', $last['no_surat'], $matches)) {
        $next_num = str_pad((int)$matches[1] + 1, 3, '0', STR_PAD_LEFT);
    } else {
        $next_num = '001';
    }

    return $prefix . '/' . $next_num . '/SMAN1/' . $year;
}

/**
 * Pastikan kolom isi_surat tersedia di tabel surat_keluar
 */
function ensure_surat_keluar_columns($pdo) {
    try {
        $pdo->query("SELECT isi_surat FROM surat_keluar LIMIT 1");
    } catch (PDOException $e) {
        $pdo->exec("ALTER TABLE surat_keluar ADD COLUMN isi_surat TEXT NULL AFTER perihal");
    }
}

/**
 * Template isi surat berdasarkan kategori
 */
function get_surat_template($kategori) {
    $templates = [
        'Undangan' => "Dengan hormat,\n\nKami mengundang Bapak/Ibu/Saudara/i untuk hadir pada kegiatan [nama kegiatan] yang akan dilaksanakan pada:\n\nHari/Tanggal : [hari, tanggal]\nWaktu        : [jam]\nTempat       : [lokasi]\n\nDemikian undangan ini kami sampaikan, atas perhatian dan kehadirannya kami ucapkan terima kasih.",
        'Pemberitahuan' => "Dengan hormat,\n\nBersama ini kami sampaikan pemberitahuan bahwa [isi pemberitahuan].\n\nAdapun rincian kegiatan sebagai berikut:\n1. [rincian 1]\n2. [rincian 2]\n\nDemikian pemberitahuan ini kami sampaikan untuk dapat diketahui dan dilaksanakan sebagaimana mestinya.",
        'Dinas' => "Dengan hormat,\n\nSehubungan dengan [perihal kegiatan], dengan ini kami mohon bantuan dan kerja sama Bapak/Ibu/Saudara/i untuk [instruksi/permohonan].\n\nAdapun hal-hal yang perlu diperhatikan:\n1. [poin 1]\n2. [poin 2]\n\nAtas perhatian dan kerja samanya, kami ucapkan terima kasih.",
        'Penting' => "Dengan hormat,\n\nMenindaklanjuti [perihal], bersama ini kami sampaikan hal-hal penting berikut:\n\n[isi surat penting]\n\nMohon segera ditindaklanjuti sesuai ketentuan yang berlaku.",
        'Lainnya' => "Dengan hormat,\n\n[Tuliskan isi surat di sini]\n\nDemikian surat ini kami sampaikan, atas perhatian dan kerja samanya kami ucapkan terima kasih.",
    ];

    return $templates[$kategori] ?? $templates['Lainnya'];
}
?>
