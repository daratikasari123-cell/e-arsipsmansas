<?php
// surat-masuk.php
$page_title = 'Data Surat Masuk';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Proteksi login
check_login();

$user_role = $_SESSION['user_role'] ?? '';
$action = sanitize($_GET['action'] ?? 'list');
$id = (int)($_GET['id'] ?? 0);

// Set folder upload
$upload_dir = __DIR__ . '/uploads/surat_masuk/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// ----------------- CONTROLLER ACTIONS -----------------

// A. PROSES SIMPAN / EDIT DATA
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Pastikan hanya admin yang bisa memodifikasi data
    if ($user_role !== 'admin') {
        set_flash_message('error', 'Hanya Administrator yang diperbolehkan mengolah data.');
        header("Location: surat-masuk.php");
        exit;
    }
    
    $no_agenda = sanitize($_POST['no_agenda'] ?? '');
    $no_surat = sanitize($_POST['no_surat'] ?? '');
    $tgl_surat = sanitize($_POST['tgl_surat'] ?? '');
    $tgl_diterima = sanitize($_POST['tgl_diterima'] ?? '');
    $asal_surat = sanitize($_POST['asal_surat'] ?? '');
    $perihal = sanitize($_POST['perihal'] ?? '');
    $kategori = sanitize($_POST['kategori'] ?? '');
    
    // Validasi Form
    if (empty($no_agenda) || empty($no_surat) || empty($tgl_surat) || empty($tgl_diterima) || empty($asal_surat) || empty($perihal) || empty($kategori)) {
        set_flash_message('error', 'Semua form bertanda bintang (*) wajib diisi.');
    } else {
        // Upload File
        $file_name = null;
        $upload_ok = true;
        
        if (isset($_FILES['file_surat']) && $_FILES['file_surat']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['file_surat'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            // Validasi file: Harus PDF & max 5MB
            if ($ext !== 'pdf') {
                set_flash_message('error', 'Format berkas tidak valid. Hanya berkas PDF yang diperbolehkan.');
                $upload_ok = false;
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                set_flash_message('error', 'Ukuran berkas terlalu besar. Maksimal 5 MB.');
                $upload_ok = false;
            } else {
                // Beri nama unik
                $clean_agenda = str_replace('/', '-', $no_agenda);
                $file_name = 'SM_' . $clean_agenda . '_' . time() . '.pdf';
                if (!move_uploaded_file($file['tmp_name'], $upload_dir . $file_name)) {
                    set_flash_message('error', 'Gagal mengunggah berkas surat.');
                    $upload_ok = false;
                }
            }
        }
        
        if ($upload_ok) {
            try {
                if ($action === 'add') {
                    // Cek duplikasi no_agenda
                    $check = $pdo->prepare("SELECT COUNT(*) FROM surat_masuk WHERE no_agenda = :no_agenda");
                    $check->execute(['no_agenda' => $no_agenda]);
                    if ($check->fetchColumn() > 0) {
                        set_flash_message('error', 'Nomor Agenda ' . $no_agenda . ' sudah terdaftar.');
                    } else {
                        // Insert
                        $sql = "INSERT INTO surat_masuk (no_agenda, no_surat, tgl_surat, tgl_diterima, asal_surat, perihal, kategori, file_surat) 
                                VALUES (:no_agenda, :no_surat, :tgl_surat, :tgl_diterima, :asal_surat, :perihal, :kategori, :file_surat)";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([
                            'no_agenda' => $no_agenda,
                            'no_surat' => $no_surat,
                            'tgl_surat' => $tgl_surat,
                            'tgl_diterima' => $tgl_diterima,
                            'asal_surat' => $asal_surat,
                            'perihal' => $perihal,
                            'kategori' => $kategori,
                            'file_surat' => $file_name
                        ]);
                        set_flash_message('success', 'Data surat masuk berhasil ditambahkan.');
                        header("Location: surat-masuk.php");
                        exit;
                    }
                } elseif ($action === 'edit' && $id > 0) {
                    // Jika upload file baru, hapus file lama
                    if ($file_name !== null) {
                        $old_stmt = $pdo->prepare("SELECT file_surat FROM surat_masuk WHERE id_surat_masuk = :id");
                        $old_stmt->execute(['id' => $id]);
                        $old_file = $old_stmt->fetchColumn();
                        if ($old_file && file_exists($upload_dir . $old_file)) {
                            unlink($upload_dir . $old_file);
                        }
                        
                        $sql = "UPDATE surat_masuk SET no_agenda = :no_agenda, no_surat = :no_surat, tgl_surat = :tgl_surat, 
                                tgl_diterima = :tgl_diterima, asal_surat = :asal_surat, perihal = :perihal, kategori = :kategori, 
                                file_surat = :file_surat WHERE id_surat_masuk = :id";
                        $params = [
                            'no_agenda' => $no_agenda,
                            'no_surat' => $no_surat,
                            'tgl_surat' => $tgl_surat,
                            'tgl_diterima' => $tgl_diterima,
                            'asal_surat' => $asal_surat,
                            'perihal' => $perihal,
                            'kategori' => $kategori,
                            'file_surat' => $file_name,
                            'id' => $id
                        ];
                    } else {
                        // Tidak ganti file
                        $sql = "UPDATE surat_masuk SET no_agenda = :no_agenda, no_surat = :no_surat, tgl_surat = :tgl_surat, 
                                tgl_diterima = :tgl_diterima, asal_surat = :asal_surat, perihal = :perihal, kategori = :kategori 
                                WHERE id_surat_masuk = :id";
                        $params = [
                            'no_agenda' => $no_agenda,
                            'no_surat' => $no_surat,
                            'tgl_surat' => $tgl_surat,
                            'tgl_diterima' => $tgl_diterima,
                            'asal_surat' => $asal_surat,
                            'perihal' => $perihal,
                            'kategori' => $kategori,
                            'id' => $id
                        ];
                    }
                    
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    set_flash_message('success', 'Data surat masuk berhasil diperbarui.');
                    header("Location: surat-masuk.php");
                    exit;
                }
            } catch (PDOException $e) {
                set_flash_message('error', 'Terjadi error database: ' . $e->getMessage());
            }
        }
    }
}

// B. PROSES HAPUS DATA
if ($action === 'delete' && $id > 0) {
    if ($user_role !== 'admin') {
        set_flash_message('error', 'Hanya Administrator yang diperbolehkan menghapus data.');
    } else {
        try {
            // Hapus file fisik
            $stmt = $pdo->prepare("SELECT file_surat FROM surat_masuk WHERE id_surat_masuk = :id");
            $stmt->execute(['id' => $id]);
            $file = $stmt->fetchColumn();
            
            if ($file && file_exists($upload_dir . $file)) {
                unlink($upload_dir . $file);
            }
            
            // Delete data (cascade delete disposisi otomatis karena foreign key constraint)
            $del = $pdo->prepare("DELETE FROM surat_masuk WHERE id_surat_masuk = :id");
            $del->execute(['id' => $id]);
            set_flash_message('success', 'Data surat masuk dan disposisinya berhasil dihapus.');
        } catch (PDOException $e) {
            set_flash_message('error', 'Gagal menghapus data: ' . $e->getMessage());
        }
    }
    header("Location: surat-masuk.php");
    exit;
}

// ----------------- VIEW RENDERING -----------------

include_once __DIR__ . '/includes/header.php';

if ($action === 'add' || ($action === 'edit' && $id > 0)):
    // Form Add / Edit
    $data = [
        'no_agenda' => generate_agenda('masuk', $pdo),
        'no_surat' => '',
        'tgl_surat' => '',
        'tgl_diterima' => date('Y-m-d'),
        'asal_surat' => '',
        'perihal' => '',
        'kategori' => 'Dinas',
        'file_surat' => ''
    ];
    
    if ($action === 'edit') {
        $stmt = $pdo->prepare("SELECT * FROM surat_masuk WHERE id_surat_masuk = :id");
        $stmt->execute(['id' => $id]);
        $fetched = $stmt->fetch();
        if ($fetched) {
            $data = $fetched;
        } else {
            set_flash_message('error', 'Data tidak ditemukan.');
            header("Location: surat-masuk.php");
            exit;
        }
    }
?>

    <div class="content-card animate-fade-in">
        <div class="card-header">
            <div class="card-title">
                <i class="fas <?= $action === 'add' ? 'fa-plus-circle' : 'fa-edit' ?>" style="color: var(--primary-color);"></i> 
                <?= $action === 'add' ? 'Tambah Surat Masuk Baru' : 'Edit Surat Masuk' ?>
            </div>
            <a href="surat-masuk.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Kembali</a>
        </div>
        
        <form class="form-card-body" action="" method="POST" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="custom-form-group">
                    <label for="no_agenda">No. Agenda *</label>
                    <input type="text" id="no_agenda" name="no_agenda" value="<?= sanitize($data['no_agenda']) ?>" required <?= $action === 'edit' ? 'readonly style="background-color:#e2e8f0;"' : '' ?>>
                </div>
                
                <div class="custom-form-group">
                    <label for="no_surat">No. Surat *</label>
                    <input type="text" id="no_surat" name="no_surat" value="<?= sanitize($data['no_surat']) ?>" placeholder="Contoh: 005/123/2026" required>
                </div>
                
                <div class="custom-form-group">
                    <label for="tgl_surat">Tanggal Surat *</label>
                    <input type="date" id="tgl_surat" name="tgl_surat" value="<?= $data['tgl_surat'] ?>" required>
                </div>
                
                <div class="custom-form-group">
                    <label for="tgl_diterima">Tanggal Diterima *</label>
                    <input type="date" id="tgl_diterima" name="tgl_diterima" value="<?= $data['tgl_diterima'] ?>" required>
                </div>
                
                <div class="custom-form-group">
                    <label for="asal_surat">Asal Surat (Pengirim) *</label>
                    <input type="text" id="asal_surat" name="asal_surat" value="<?= sanitize($data['asal_surat']) ?>" placeholder="Contoh: Dinas Pendidikan Jawa Tengah" required>
                </div>
                
                <div class="custom-form-group">
                    <label for="kategori">Kategori Surat *</label>
                    <select id="kategori" name="kategori" required>
                        <option value="Dinas" <?= $data['kategori'] === 'Dinas' ? 'selected' : '' ?>>Dinas</option>
                        <option value="Undangan" <?= $data['kategori'] === 'Undangan' ? 'selected' : '' ?>>Undangan</option>
                        <option value="Pemberitahuan" <?= $data['kategori'] === 'Pemberitahuan' ? 'selected' : '' ?>>Pemberitahuan</option>
                        <option value="Penting" <?= $data['kategori'] === 'Penting' ? 'selected' : '' ?>>Penting</option>
                        <option value="Lainnya" <?= $data['kategori'] === 'Lainnya' ? 'selected' : '' ?>>Lainnya</option>
                    </select>
                </div>
                
                <div class="custom-form-group form-group-full">
                    <label for="perihal">Perihal / Isi Ringkas *</label>
                    <textarea id="perihal" name="perihal" rows="3" placeholder="Masukkan ringkasan perihal surat..." required><?= sanitize($data['perihal']) ?></textarea>
                </div>
                
                <div class="custom-form-group form-group-full">
                    <label>Unggah File Surat (PDF)</label>
                    <div class="file-upload-wrapper">
                        <input type="file" id="file_surat" name="file_surat" accept="application/pdf">
                        <div class="file-upload-info">
                            <i class="fas fa-file-pdf"></i>
                            <p>Tarik & Lepaskan berkas PDF disini atau klik untuk memilih</p>
                            <span>Ukuran Berkas Maksimal: 5 MB</span>
                        </div>
                    </div>
                    <?php if (!empty($data['file_surat'])): ?>
                        <div class="existing-file-info">
                            <span><i class="fas fa-check-circle text-success"></i> Berkas terunggah: <strong><?= sanitize($data['file_surat']) ?></strong></span>
                            <a href="uploads/surat_masuk/<?= $data['file_surat'] ?>" target="_blank"><i class="fas fa-external-link-alt"></i> Buka File</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div style="display: flex; gap: 12px; margin-top: 10px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Data</button>
                <a href="surat-masuk.php" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>

<?php else: 
    // List Page
    $search = sanitize($_GET['search'] ?? '');
    $kategori_filter = sanitize($_GET['kategori'] ?? '');
    $tgl_mulai = sanitize($_GET['tgl_mulai'] ?? '');
    $tgl_selesai = sanitize($_GET['tgl_selesai'] ?? '');
    
    // Bangun SQL Query pencarian dinamis
    $query = "SELECT * FROM surat_masuk WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $query .= " AND (no_agenda LIKE :search OR no_surat LIKE :search OR asal_surat LIKE :search OR perihal LIKE :search)";
        $params['search'] = '%' . $search . '%';
    }
    
    if (!empty($kategori_filter)) {
        $query .= " AND kategori = :kategori";
        $params['kategori'] = $kategori_filter;
    }
    
    if (!empty($tgl_mulai)) {
        $query .= " AND tgl_diterima >= :tgl_mulai";
        $params['tgl_mulai'] = $tgl_mulai;
    }
    
    if (!empty($tgl_selesai)) {
        $query .= " AND tgl_diterima <= :tgl_selesai";
        $params['tgl_selesai'] = $tgl_selesai;
    }
    
    $query .= " ORDER BY id_surat_masuk DESC";
    
    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $mails = $stmt->fetchAll();
    } catch (PDOException $e) {
        die("Query failed: " . $e->getMessage());
    }
?>

    <!-- Form Pencarian & Filter Modern -->
    <div class="content-card search-filter-wrapper animate-fade-in">
        <form class="filter-form" action="" method="GET">
            <div class="form-group" style="grid-column: span 2;">
                <label for="search">Pencarian Arsip</label>
                <input type="text" id="search" name="search" value="<?= sanitize($search) ?>" placeholder="Cari No. Agenda, No. Surat, Pengirim, Perihal...">
            </div>
            
            <div class="form-group">
                <label for="kategori">Kategori</label>
                <select id="kategori" name="kategori">
                    <option value="">Semua</option>
                    <option value="Dinas" <?= $kategori_filter === 'Dinas' ? 'selected' : '' ?>>Dinas</option>
                    <option value="Undangan" <?= $kategori_filter === 'Undangan' ? 'selected' : '' ?>>Undangan</option>
                    <option value="Pemberitahuan" <?= $kategori_filter === 'Pemberitahuan' ? 'selected' : '' ?>>Pemberitahuan</option>
                    <option value="Penting" <?= $kategori_filter === 'Penting' ? 'selected' : '' ?>>Penting</option>
                    <option value="Lainnya" <?= $kategori_filter === 'Lainnya' ? 'selected' : '' ?>>Lainnya</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="tgl_mulai">Dari Tanggal</label>
                <input type="date" id="tgl_mulai" name="tgl_mulai" value="<?= $tgl_mulai ?>">
            </div>
            
            <div class="form-group">
                <label for="tgl_selesai">Sampai Tanggal</label>
                <input type="date" id="tgl_selesai" name="tgl_selesai" value="<?= $tgl_selesai ?>">
            </div>
            
            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-primary" style="height: 42px;"><i class="fas fa-search"></i></button>
                <a href="surat-masuk.php" class="btn btn-outline" style="height: 42px;" title="Reset Filter"><i class="fas fa-sync"></i></a>
            </div>
        </form>
    </div>

    <!-- Main List Card -->
    <div class="content-card animate-fade-in" style="margin-top: 10px;">
        <div class="card-header">
            <div class="card-title">
                <i class="fas fa-envelope-open-text" style="color: var(--primary-color);"></i> Daftar Surat Masuk SMAN 1 Sukoharjo
            </div>
            <?php if ($user_role === 'admin'): ?>
                <a href="surat-masuk.php?action=add" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Tambah Surat Masuk</a>
            <?php endif; ?>
        </div>
        
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th style="width: 80px;">No. Agenda</th>
                        <th>Informasi Surat</th>
                        <th>Kategori</th>
                        <th>Tanggal</th>
                        <th>Berkas</th>
                        <th style="width: 150px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($mails)): ?>
                        <tr>
                            <td colspan="6" class="no-data">Arsip surat masuk kosong atau tidak ditemukan.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($mails as $mail): 
                            // Cari status disposisi jika ada
                            $disp_stmt = $pdo->prepare("SELECT COUNT(*) FROM disposisi WHERE id_surat_masuk = :id");
                            $disp_stmt->execute(['id' => $mail['id_surat_masuk']]);
                            $has_disposisi = $disp_stmt->fetchColumn() > 0;
                        ?>
                            <tr>
                                <td>
                                    <span class="badge badge-primary"><?= sanitize($mail['no_agenda']) ?></span>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: var(--primary-dark);"><?= sanitize($mail['no_surat']) ?></div>
                                    <div style="font-size: 13px; color: var(--text-muted); margin: 4px 0;"><i class="fas fa-building"></i> Dari: <strong><?= sanitize($mail['asal_surat']) ?></strong></div>
                                    <div style="font-size: 13.5px; font-weight: 500;"><?= sanitize($mail['perihal']) ?></div>
                                </td>
                                <td>
                                    <span class="badge badge-info"><?= sanitize($mail['kategori']) ?></span>
                                </td>
                                <td>
                                    <div style="font-size: 13px; font-weight: 500;">Surat: <?= format_date($mail['tgl_surat']) ?></div>
                                    <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">Terima: <?= format_date($mail['tgl_diterima']) ?></div>
                                </td>
                                <td>
                                    <?php if (!empty($mail['file_surat'])): ?>
                                        <a href="uploads/surat_masuk/<?= $mail['file_surat'] ?>" target="_blank" class="btn btn-outline btn-sm" style="padding: 4px 8px; font-size: 12px;">
                                            <i class="fas fa-file-pdf text-danger" style="font-size: 15px;"></i> Buka PDF
                                        </a>
                                    <?php else: ?>
                                        <span style="font-size: 12px; color: var(--text-muted); font-style: italic;">Tidak ada berkas</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <div class="actions-group" style="justify-content: center;">
                                        <!-- Akses Disposisi untuk Kedua Role -->
                                        <a href="disposisi.php?surat_id=<?= $mail['id_surat_masuk'] ?>" class="btn <?= $has_disposisi ? 'btn-primary' : 'btn-outline' ?> btn-sm" title="Kelola Disposisi">
                                            <i class="fas fa-exchange-alt"></i> <?= $has_disposisi ? 'Disposisi' : '+ Disp' ?>
                                        </a>
                                        
                                        <!-- Akses Edit/Hapus khusus Admin -->
                                        <?php if ($user_role === 'admin'): ?>
                                            <a href="surat-masuk.php?action=edit&id=<?= $mail['id_surat_masuk'] ?>" class="btn btn-outline btn-sm btn-icon-only" title="Edit Surat">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button onclick="confirmDelete('surat-masuk.php?action=delete&id=<?= $mail['id_surat_masuk'] ?>')" class="btn btn-danger btn-sm btn-icon-only" title="Hapus Surat">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php endif; ?>

<?php
include_once __DIR__ . '/includes/footer.php';
?>
