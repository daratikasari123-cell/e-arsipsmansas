<?php
// disposisi.php
$page_title = 'Disposisi Surat Masuk';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Proteksi login
check_login();

$user_role = $_SESSION['user_role'] ?? '';
$action = sanitize($_GET['action'] ?? 'list');
$id = (int)($_GET['id'] ?? 0);
$surat_id = (int)($_GET['surat_id'] ?? 0);

// Jika surat_id terdefinisi, muat informasi surat untuk header/context
$surat = null;
if ($surat_id > 0) {
    $st = $pdo->prepare("SELECT * FROM surat_masuk WHERE id_surat_masuk = :id");
    $st->execute(['id' => $surat_id]);
    $surat = $st->fetch();
    if (!$surat) {
        set_flash_message('error', 'Referensi surat masuk tidak ditemukan.');
        header("Location: surat-masuk.php");
        exit;
    }
}

// ----------------- CONTROLLER ACTIONS -----------------

// A. PROSES SIMPAN / EDIT DISPOSISI
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $target_surat_id = $surat_id > 0 ? $surat_id : (int)($_POST['id_surat_masuk'] ?? 0);
    $ditujukan_kepada = sanitize($_POST['ditujukan_kepada'] ?? '');
    $isi_disposisi = sanitize($_POST['isi_disposisi'] ?? '');
    $sifat = sanitize($_POST['sifat'] ?? 'Biasa');
    $batas_waktu = sanitize($_POST['batas_waktu'] ?? '');
    $catatan = sanitize($_POST['catatan'] ?? '');
    $status = sanitize($_POST['status'] ?? 'Belum Dibaca');
    
    // Validasi Form
    if ($target_surat_id <= 0 || empty($ditujukan_kepada) || empty($isi_disposisi) || empty($batas_waktu)) {
        set_flash_message('error', 'Semua form bertanda bintang (*) wajib diisi.');
    } else {
        try {
            if ($action === 'add') {
                $sql = "INSERT INTO disposisi (id_surat_masuk, ditujukan_kepada, isi_disposisi, sifat, batas_waktu, catatan, status) 
                        VALUES (:id_surat_masuk, :ditujukan, :isi, :sifat, :batas, :catatan, :status)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'id_surat_masuk' => $target_surat_id,
                    'ditujukan' => $ditujukan_kepada,
                    'isi' => $isi_disposisi,
                    'sifat' => $sifat,
                    'batas' => $batas_waktu,
                    'catatan' => $catatan,
                    'status' => $status
                ]);
                set_flash_message('success', 'Disposisi baru berhasil ditambahkan.');
            } elseif ($action === 'edit' && $id > 0) {
                $sql = "UPDATE disposisi SET ditujukan_kepada = :ditujukan, isi_disposisi = :isi, sifat = :sifat, 
                        batas_waktu = :batas, catatan = :catatan, status = :status WHERE id_disposisi = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'ditujukan' => $ditujukan_kepada,
                    'isi' => $isi_disposisi,
                    'sifat' => $sifat,
                    'batas' => $batas_waktu,
                    'catatan' => $catatan,
                    'status' => $status,
                    'id' => $id
                ]);
                set_flash_message('success', 'Data disposisi berhasil diperbarui.');
            }
            
            // Redirect kembali ke halaman disposisi surat bersangkutan
            header("Location: disposisi.php?surat_id=" . $target_surat_id);
            exit;
        } catch (PDOException $e) {
            set_flash_message('error', 'Gagal memproses query database: ' . $e->getMessage());
        }
    }
}

// B. PROSES HAPUS DISPOSISI
if ($action === 'delete' && $id > 0) {
    try {
        // Ambil surat_id sebelum dihapus agar bisa diredirect dengan benar
        $st = $pdo->prepare("SELECT id_surat_masuk FROM disposisi WHERE id_disposisi = :id");
        $st->execute(['id' => $id]);
        $target_surat_id = $st->fetchColumn();
        
        $del = $pdo->prepare("DELETE FROM disposisi WHERE id_disposisi = :id");
        $del->execute(['id' => $id]);
        set_flash_message('success', 'Data disposisi berhasil dihapus.');
        
        if ($target_surat_id) {
            header("Location: disposisi.php?surat_id=" . $target_surat_id);
        } else {
            header("Location: disposisi.php");
        }
        exit;
    } catch (PDOException $e) {
        set_flash_message('error', 'Gagal menghapus disposisi: ' . $e->getMessage());
        header("Location: disposisi.php");
        exit;
    }
}

// ----------------- VIEW RENDERING -----------------

include_once __DIR__ . '/includes/header.php';

if ($action === 'add' || ($action === 'edit' && $id > 0)):
    // Form Add / Edit Disposisi
    $data = [
        'id_surat_masuk' => $surat_id,
        'ditujukan_kepada' => '',
        'isi_disposisi' => '',
        'sifat' => 'Biasa',
        'batas_waktu' => date('Y-m-d', strtotime('+3 days')),
        'catatan' => '',
        'status' => 'Belum Dibaca'
    ];
    
    if ($action === 'edit') {
        $stmt = $pdo->prepare("SELECT * FROM disposisi WHERE id_disposisi = :id");
        $stmt->execute(['id' => $id]);
        $fetched = $stmt->fetch();
        if ($fetched) {
            $data = $fetched;
            $surat_id = $data['id_surat_masuk'];
            
            // Muat data surat masuk kembali untuk referensi edit
            $st = $pdo->prepare("SELECT * FROM surat_masuk WHERE id_surat_masuk = :id");
            $st->execute(['id' => $surat_id]);
            $surat = $st->fetch();
        } else {
            set_flash_message('error', 'Disposisi tidak ditemukan.');
            header("Location: disposisi.php");
            exit;
        }
    }
?>

    <!-- Detail Rujukan Surat Masuk -->
    <?php if ($surat): ?>
        <div class="content-card animate-fade-in" style="margin-bottom: 20px;">
            <div class="card-header" style="background-color: #f1f5f9;">
                <div class="card-title" style="font-size: 14.5px;">
                    <i class="fas fa-info-circle text-primary"></i> Rujukan Surat Masuk
                </div>
            </div>
            <div style="padding: 16px 24px; font-size: 14px;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="width: 150px; font-weight: 600; padding: 6px 0;">No. Agenda</td>
                        <td style="width: 10px;">:</td>
                        <td><span class="badge badge-primary"><?= sanitize($surat['no_agenda']) ?></span></td>
                    </tr>
                    <tr>
                        <td style="font-weight: 600; padding: 6px 0;">No. Surat</td>
                        <td>:</td>
                        <td style="font-weight: 500;"><?= sanitize($surat['no_surat']) ?></td>
                    </tr>
                    <tr>
                        <td style="font-weight: 600; padding: 6px 0;">Asal Surat</td>
                        <td>:</td>
                        <td><?= sanitize($surat['asal_surat']) ?></td>
                    </tr>
                    <tr>
                        <td style="font-weight: 600; padding: 6px 0;">Perihal</td>
                        <td>:</td>
                        <td style="font-weight: 500; font-style: italic;"><?= sanitize($surat['perihal']) ?></td>
                    </tr>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Form Panel -->
    <div class="content-card animate-fade-in">
        <div class="card-header">
            <div class="card-title">
                <i class="fas <?= $action === 'add' ? 'fa-plus-circle' : 'fa-edit' ?>" style="color: var(--primary-color);"></i> 
                <?= $action === 'add' ? 'Buat Lembar Instruksi Disposisi' : 'Edit Lembar Disposisi' ?>
            </div>
            <a href="disposisi.php?surat_id=<?= $surat_id ?>" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Kembali</a>
        </div>
        
        <form class="form-card-body" action="" method="POST">
            <input type="hidden" name="id_surat_masuk" value="<?= $surat_id ?>">
            
            <div class="form-grid">
                <div class="custom-form-group">
                    <label for="ditujukan_kepada">Diteruskan Kepada (Tujuan) *</label>
                    <input type="text" id="ditujukan_kepada" name="ditujukan_kepada" value="<?= sanitize($data['ditujukan_kepada']) ?>" placeholder="Contoh: Wakil Kepala Sekolah Bidang Kurikulum" required autofocus>
                </div>
                
                <div class="custom-form-group">
                    <label for="sifat">Sifat Urgensi *</label>
                    <select id="sifat" name="sifat" required>
                        <option value="Biasa" <?= $data['sifat'] === 'Biasa' ? 'selected' : '' ?>>Biasa</option>
                        <option value="Penting" <?= $data['sifat'] === 'Penting' ? 'selected' : '' ?>>Penting</option>
                        <option value="Sangat Penting" <?= $data['sifat'] === 'Sangat Penting' ? 'selected' : '' ?>>Sangat Penting</option>
                        <option value="Rahasia" <?= $data['sifat'] === 'Rahasia' ? 'selected' : '' ?>>Rahasia</option>
                    </select>
                </div>
                
                <div class="custom-form-group">
                    <label for="batas_waktu">Batas Waktu Tindak Lanjut *</label>
                    <input type="date" id="batas_waktu" name="batas_waktu" value="<?= $data['batas_waktu'] ?>" required>
                </div>
                
                <div class="custom-form-group">
                    <label for="status">Status Disposisi *</label>
                    <select id="status" name="status" required>
                        <option value="Belum Dibaca" <?= $data['status'] === 'Belum Dibaca' ? 'selected' : '' ?>>Belum Dibaca</option>
                        <option value="Diproses" <?= $data['status'] === 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                        <option value="Selesai" <?= $data['status'] === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                    </select>
                </div>
                
                <div class="custom-form-group form-group-full">
                    <label for="isi_disposisi">Isi Instruksi Disposisi *</label>
                    <textarea id="isi_disposisi" name="isi_disposisi" rows="3" placeholder="Masukkan instruksi kepala sekolah..." required><?= sanitize($data['isi_disposisi']) ?></textarea>
                </div>
                
                <div class="custom-form-group form-group-full">
                    <label for="catatan">Catatan Tambahan (Opsional)</label>
                    <textarea id="catatan" name="catatan" rows="2" placeholder="Masukkan catatan penjelas tambahan jika ada..."><?= sanitize($data['catatan']) ?></textarea>
                </div>
            </div>
            
            <div style="display: flex; gap: 12px; margin-top: 10px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Disposisi</button>
                <a href="disposisi.php?surat_id=<?= $surat_id ?>" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>

<?php else: 
    // List Page (Per Surat Masuk OR Semua Disposisi)
    $disposisis = [];
    try {
        if ($surat_id > 0) {
            // Khusus per surat
            $stmt = $pdo->prepare("SELECT d.*, s.no_agenda, s.no_surat, s.asal_surat, s.perihal 
                                   FROM disposisi d 
                                   JOIN surat_masuk s ON d.id_surat_masuk = s.id_surat_masuk 
                                   WHERE d.id_surat_masuk = :surat_id 
                                   ORDER BY d.id_disposisi DESC");
            $stmt->execute(['surat_id' => $surat_id]);
            $disposisis = $stmt->fetchAll();
        } else {
            // Tampilan Global Semua Disposisi
            $stmt = $pdo->query("SELECT d.*, s.no_agenda, s.no_surat, s.asal_surat, s.perihal 
                                 FROM disposisi d 
                                 JOIN surat_masuk s ON d.id_surat_masuk = s.id_surat_masuk 
                                 ORDER BY d.id_disposisi DESC");
            $disposisis = $stmt->fetchAll();
        }
    } catch (PDOException $e) {
        die("Error loading disposisi: " . $e->getMessage());
    }
?>

    <!-- Header Rujukan Surat Masuk di List jika Fokus -->
    <?php if ($surat_id > 0 && $surat): ?>
        <div class="content-card animate-fade-in" style="margin-bottom: 20px;">
            <div class="card-header" style="background-color: #f1f5f9;">
                <div class="card-title">
                    <i class="fas fa-envelope-open-text text-primary"></i> Berkas Surat Masuk Terpilih
                </div>
                <a href="surat-masuk.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Kembali ke Surat Masuk</a>
            </div>
            <div style="padding: 20px 24px; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; font-size: 14.5px;">
                <div>
                    <span style="font-size:12px; font-weight:600; text-transform:uppercase; color:var(--text-muted);">No. Agenda</span>
                    <div style="font-weight:700; margin-top:4px;"><span class="badge badge-primary"><?= sanitize($surat['no_agenda']) ?></span></div>
                </div>
                <div>
                    <span style="font-size:12px; font-weight:600; text-transform:uppercase; color:var(--text-muted);">Nomor Surat</span>
                    <div style="font-weight:600; color:var(--primary-dark); margin-top:4px;"><?= sanitize($surat['no_surat']) ?></div>
                </div>
                <div>
                    <span style="font-size:12px; font-weight:600; text-transform:uppercase; color:var(--text-muted);">Asal Pengirim</span>
                    <div style="font-weight:500; margin-top:4px;"><?= sanitize($surat['asal_surat']) ?></div>
                </div>
                <div style="grid-column: 1 / -1; border-top: 1px solid var(--border-color); padding-top: 10px; margin-top: 5px;">
                    <span style="font-size:12px; font-weight:600; text-transform:uppercase; color:var(--text-muted);">Isi Ringkas / Perihal</span>
                    <div style="font-weight:500; font-style:italic; margin-top:4px; color:var(--primary-dark);"><?= sanitize($surat['perihal']) ?></div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main List Card -->
    <div class="content-card animate-fade-in">
        <div class="card-header">
            <div class="card-title">
                <i class="fas fa-exchange-alt" style="color: var(--primary-color);"></i> 
                <?= $surat_id > 0 ? 'Daftar Lembar Instruksi Disposisi Surat' : 'Seluruh Disposisi Aktif Sekolah' ?>
            </div>
            
            <div class="card-actions">
                <?php if ($surat_id > 0): ?>
                    <a href="disposisi.php?action=add&surat_id=<?= $surat_id ?>" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Tambah Disposisi</a>
                <?php else: ?>
                    <!-- Jika global, mudahkan navigasi ke surat masuk untuk pilih surat -->
                    <span style="font-size: 13px; color: var(--text-muted); font-weight: 500;"><i class="fas fa-info-circle"></i> Untuk menambah disposisi, pilih tombol <strong>+ Disp</strong> pada halaman Surat Masuk.</span>
                    <a href="surat-masuk.php" class="btn btn-primary btn-sm"><i class="fas fa-arrow-right"></i> Pilih Surat Masuk</a>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <?php if ($surat_id <= 0): ?>
                            <th>No. Agenda / Rujukan</th>
                        <?php endif; ?>
                        <th>Tujuan Disposisi</th>
                        <th>Instruksi & Catatan</th>
                        <th>Sifat</th>
                        <th>Batas Waktu</th>
                        <th>Status</th>
                        <th style="width: 160px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($disposisis)): ?>
                        <tr>
                            <td colspan="<?= $surat_id <= 0 ? '7' : '6' ?>" class="no-data">Belum ada instruksi disposisi tercatat untuk kategori ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($disposisis as $row): 
                            // Sifat Badge
                            $sifat_class = 'badge-primary';
                            if ($row['sifat'] === 'Penting') $sifat_class = 'badge-info';
                            elseif ($row['sifat'] === 'Sangat Penting') $sifat_class = 'badge-warning';
                            elseif ($row['sifat'] === 'Rahasia') $sifat_class = 'badge-danger';
                            
                            // Status Badge
                            $status_class = 'badge-danger';
                            if ($row['status'] === 'Diproses') $status_class = 'badge-warning';
                            elseif ($row['status'] === 'Selesai') $status_class = 'badge-success';
                        ?>
                            <tr>
                                <?php if ($surat_id <= 0): ?>
                                    <td>
                                        <a href="disposisi.php?surat_id=<?= $row['id_surat_masuk'] ?>" style="text-decoration:none;" title="Lihat detail surat & seluruh disposisinya">
                                            <span class="badge badge-primary" style="cursor:pointer;"><?= sanitize($row['no_agenda']) ?></span>
                                        </a>
                                        <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px; max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= sanitize($row['perihal']) ?>">
                                            <?= sanitize($row['perihal']) ?>
                                        </div>
                                    </td>
                                <?php endif; ?>
                                <td style="font-weight: 600; color: var(--primary-dark);">
                                    <?= sanitize($row['ditujukan_kepada']) ?>
                                </td>
                                <td>
                                    <div style="font-weight: 500;"><?= sanitize($row['isi_disposisi']) ?></div>
                                    <?php if (!empty($row['catatan'])): ?>
                                        <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;"><i class="far fa-sticky-note"></i> Catatan: <?= sanitize($row['catatan']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $sifat_class ?>"><?= sanitize($row['sifat']) ?></span>
                                </td>
                                <td style="font-weight: 500;">
                                    <?= format_date($row['batas_waktu']) ?>
                                </td>
                                <td>
                                    <span class="badge <?= $status_class ?>"><?= sanitize($row['status']) ?></span>
                                </td>
                                <td style="text-align: center;">
                                    <div class="actions-group" style="justify-content: center;">
                                        <!-- Cetak lembar disposisi PDF -->
                                        <a href="cetak-disposisi.php?id=<?= $row['id_disposisi'] ?>" target="_blank" class="btn btn-outline btn-sm btn-icon-only" style="border-color:var(--primary-color); color:var(--primary-color);" title="Cetak Lembar Disposisi (PDF)">
                                            <i class="fas fa-print"></i>
                                        </a>
                                        
                                        <!-- Edit/Hapus -->
                                        <a href="disposisi.php?action=edit&id=<?= $row['id_disposisi'] ?>" class="btn btn-outline btn-sm btn-icon-only" title="Edit Disposisi">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="confirmDelete('disposisi.php?action=delete&id=<?= $row['id_disposisi'] ?>')" class="btn btn-danger btn-sm btn-icon-only" title="Hapus Disposisi">
                                            <i class="fas fa-trash"></i>
                                        </button>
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
