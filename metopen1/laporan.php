<?php
// laporan.php
$page_title = 'Laporan Pengarsipan Surat';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Proteksi login
check_login();

$user_role = $_SESSION['user_role'] ?? '';
$user_name = $_SESSION['user_name'] ?? 'Pengguna';

// Default values
$tipe_laporan = sanitize($_GET['tipe_laporan'] ?? 'Surat Masuk');
$tgl_mulai = sanitize($_GET['tgl_mulai'] ?? date('Y-m-01')); // Awal bulan ini
$tgl_selesai = sanitize($_GET['tgl_selesai'] ?? date('Y-m-d')); // Hari ini
$kategori = sanitize($_GET['kategori'] ?? '');

$results = [];

// Proses pengambilan data pencatatan laporan
if (isset($_GET['filter'])) {
    try {
        if ($tipe_laporan === 'Surat Masuk') {
            $sql = "SELECT * FROM surat_masuk WHERE tgl_diterima BETWEEN :mulai AND :selesai";
            $params = ['mulai' => $tgl_mulai, 'selesai' => $tgl_selesai];
            if (!empty($kategori)) {
                $sql .= " AND kategori = :kategori";
                $params['kategori'] = $kategori;
            }
            $sql .= " ORDER BY tgl_diterima ASC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll();
            
        } elseif ($tipe_laporan === 'Surat Keluar') {
            $sql = "SELECT * FROM surat_keluar WHERE tgl_catat BETWEEN :mulai AND :selesai";
            $params = ['mulai' => $tgl_mulai, 'selesai' => $tgl_selesai];
            if (!empty($kategori)) {
                $sql .= " AND kategori = :kategori";
                $params['kategori'] = $kategori;
            }
            $sql .= " ORDER BY tgl_catat ASC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll();
            
        } elseif ($tipe_laporan === 'Disposisi') {
            $sql = "SELECT d.*, s.no_agenda, s.no_surat, s.asal_surat, s.perihal 
                    FROM disposisi d 
                    JOIN surat_masuk s ON d.id_surat_masuk = s.id_surat_masuk 
                    WHERE d.created_at BETWEEN :mulai AND :selesai";
            $params = ['mulai' => $tgl_mulai . ' 00:00:00', 'selesai' => $tgl_selesai . ' 23:59:59'];
            
            $sql .= " ORDER BY d.id_disposisi ASC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll();
        }
        
        // Log pencetakan ke tabel laporan jika pencarian dilakukan
        // Ini memenuhi ketersediaan data di tabel laporan
        $log_stmt = $pdo->prepare("INSERT INTO laporan (tipe_laporan, tgl_mulai, tgl_selesai, dibuat_oleh) 
                                   VALUES (:tipe, :mulai, :selesai, :oleh)");
        $log_stmt->execute([
            'tipe' => $tipe_laporan,
            'mulai' => $tgl_mulai,
            'selesai' => $tgl_selesai,
            'oleh' => $user_name
        ]);
        
    } catch (PDOException $e) {
        set_flash_message('error', 'Gagal memuat data laporan: ' . $e->getMessage());
    }
}

// Muat riwayat pembuatan laporan untuk ditampilkan di bagian bawah
$history = [];
try {
    $hist_stmt = $pdo->query("SELECT * FROM laporan ORDER BY id_laporan DESC LIMIT 5");
    $history = $hist_stmt->fetchAll();
} catch (PDOException $e) {
    // Abaikan jika log gagal dimuat
}

include_once __DIR__ . '/includes/header.php';
?>

<!-- Filter Card -->
<div class="content-card animate-fade-in">
    <div class="card-header">
        <div class="card-title">
            <i class="fas fa-filter" style="color: var(--primary-color);"></i> Filter Parameter Laporan
        </div>
    </div>
    
    <form class="form-card-body" action="" method="GET" style="padding: 24px;">
        <input type="hidden" name="filter" value="1">
        
        <div class="form-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
            <div class="custom-form-group">
                <label for="tipe_laporan">Tipe Arsip Laporan *</label>
                <select id="tipe_laporan" name="tipe_laporan" onchange="toggleKategoriFilter(this.value)" required>
                    <option value="Surat Masuk" <?= $tipe_laporan === 'Surat Masuk' ? 'selected' : '' ?>>Surat Masuk</option>
                    <option value="Surat Keluar" <?= $tipe_laporan === 'Surat Keluar' ? 'selected' : '' ?>>Surat Keluar</option>
                    <option value="Disposisi" <?= $tipe_laporan === 'Disposisi' ? 'selected' : '' ?>>Instruksi Disposisi</option>
                </select>
            </div>
            
            <div class="custom-form-group" id="kategori_container" style="<?= $tipe_laporan === 'Disposisi' ? 'display:none;' : '' ?>">
                <label for="kategori">Kategori</label>
                <select id="kategori" name="kategori">
                    <option value="">Semua Kategori</option>
                    <option value="Dinas" <?= $kategori === 'Dinas' ? 'selected' : '' ?>>Dinas</option>
                    <option value="Undangan" <?= $kategori === 'Undangan' ? 'selected' : '' ?>>Undangan</option>
                    <option value="Pemberitahuan" <?= $kategori === 'Pemberitahuan' ? 'selected' : '' ?>>Pemberitahuan</option>
                    <option value="Penting" <?= $kategori === 'Penting' ? 'selected' : '' ?>>Penting</option>
                    <option value="Lainnya" <?= $kategori === 'Lainnya' ? 'selected' : '' ?>>Lainnya</option>
                </select>
            </div>
            
            <div class="custom-form-group">
                <label for="tgl_mulai">Tanggal Mulai *</label>
                <input type="date" id="tgl_mulai" name="tgl_mulai" value="<?= $tgl_mulai ?>" required>
            </div>
            
            <div class="custom-form-group">
                <label for="tgl_selesai">Tanggal Selesai *</label>
                <input type="date" id="tgl_selesai" name="tgl_selesai" value="<?= $tgl_selesai ?>" required>
            </div>
        </div>
        
        <div style="display: flex; gap: 12px; margin-top: 20px;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-eye"></i> Tampilkan Preview</button>
            <?php if (isset($_GET['filter']) && !empty($results)): ?>
                <!-- Tombol Cetak PDF formal -->
                <a href="cetak-laporan.php?tipe_laporan=<?= urlencode($tipe_laporan) ?>&tgl_mulai=<?= $tgl_mulai ?>&tgl_selesai=<?= $tgl_selesai ?>&kategori=<?= urlencode($kategori) ?>" target="_blank" class="btn btn-outline" style="border-color: var(--success); color: var(--success);">
                    <i class="fas fa-print"></i> Cetak Laporan (PDF)
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Preview Results Card -->
<?php if (isset($_GET['filter'])): ?>
    <div class="content-card animate-fade-in" style="margin-top: 10px;">
        <div class="card-header">
            <div class="card-title">
                <i class="fas fa-file-alt" style="color: var(--primary-color);"></i> Preview Laporan: <?= sanitize($tipe_laporan) ?> 
                <span style="font-size: 13px; font-weight: 500; color: var(--text-muted); margin-left: 10px;">
                    (Periode: <?= format_date($tgl_mulai) ?> s/d <?= format_date($tgl_selesai) ?>)
                </span>
            </div>
        </div>
        
        <div class="table-responsive">
            <?php if (empty($results)): ?>
                <div style="padding: 40px; text-align: center; color: var(--text-muted);">
                    <i class="fas fa-folder-open" style="font-size: 40px; margin-bottom: 10px; color: var(--border-color);"></i>
                    <p>Tidak ditemukan data arsip yang cocok dengan filter di atas.</p>
                </div>
            <?php else: ?>
                <table class="custom-table">
                    <?php if ($tipe_laporan === 'Surat Masuk'): ?>
                        <thead>
                            <tr>
                                <th>No. Agenda</th>
                                <th>No. Surat</th>
                                <th>Tanggal Terima</th>
                                <th>Asal Surat (Pengirim)</th>
                                <th>Perihal</th>
                                <th>Kategori</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $row): ?>
                                <tr>
                                    <td><span class="badge badge-primary"><?= sanitize($row['no_agenda']) ?></span></td>
                                    <td style="font-weight: 600; color: var(--primary-dark);"><?= sanitize($row['no_surat']) ?></td>
                                    <td><?= format_date($row['tgl_diterima']) ?></td>
                                    <td style="font-weight: 500;"><?= sanitize($row['asal_surat']) ?></td>
                                    <td><?= sanitize($row['perihal']) ?></td>
                                    <td><span class="badge badge-info"><?= sanitize($row['kategori']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        
                    <?php elseif ($tipe_laporan === 'Surat Keluar'): ?>
                        <thead>
                            <tr>
                                <th>No. Agenda</th>
                                <th>No. Surat</th>
                                <th>Tanggal Catat</th>
                                <th>Tujuan Surat (Penerima)</th>
                                <th>Perihal</th>
                                <th>Kategori</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $row): ?>
                                <tr>
                                    <td><span class="badge badge-success"><?= sanitize($row['no_agenda']) ?></span></td>
                                    <td style="font-weight: 600; color: var(--primary-dark);"><?= sanitize($row['no_surat']) ?></td>
                                    <td><?= format_date($row['tgl_catat']) ?></td>
                                    <td style="font-weight: 500;"><?= sanitize($row['tujuan_surat']) ?></td>
                                    <td><?= sanitize($row['perihal']) ?></td>
                                    <td><span class="badge badge-info"><?= sanitize($row['kategori']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        
                    <?php elseif ($tipe_laporan === 'Disposisi'): ?>
                        <thead>
                            <tr>
                                <th>Rujukan Surat</th>
                                <th>Ditujukan Kepada</th>
                                <th>Isi Instruksi</th>
                                <th>Sifat</th>
                                <th>Batas Waktu</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $row): 
                                $sifat_class = 'badge-primary';
                                if ($row['sifat'] === 'Penting') $sifat_class = 'badge-info';
                                elseif ($row['sifat'] === 'Sangat Penting') $sifat_class = 'badge-warning';
                                elseif ($row['sifat'] === 'Rahasia') $sifat_class = 'badge-danger';
                                
                                $status_class = 'badge-danger';
                                if ($row['status'] === 'Diproses') $status_class = 'badge-warning';
                                elseif ($row['status'] === 'Selesai') $status_class = 'badge-success';
                            ?>
                                <tr>
                                    <td>
                                        <span class="badge badge-primary"><?= sanitize($row['no_agenda']) ?></span>
                                        <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;"><?= sanitize($row['no_surat']) ?></div>
                                    </td>
                                    <td style="font-weight: 600; color: var(--primary-dark);"><?= sanitize($row['ditujukan_kepada']) ?></td>
                                    <td style="font-weight: 500;"><?= sanitize($row['isi_disposisi']) ?></td>
                                    <td><span class="badge <?= $sifat_class ?>"><?= sanitize($row['sifat']) ?></span></td>
                                    <td><?= format_date($row['batas_waktu']) ?></td>
                                    <td><span class="badge <?= $status_class ?>"><?= sanitize($row['status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    <?php endif; ?>
                </table>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Audit Logs / History Table -->
<div class="content-card animate-fade-in" style="margin-top: 10px;">
    <div class="card-header" style="background-color: #fafbfc;">
        <div class="card-title" style="font-size: 14px; font-weight: 500;">
            <i class="fas fa-history text-muted"></i> Log Riwayat Pembuatan Laporan (Audit Trail)
        </div>
    </div>
    <div class="table-responsive">
        <table class="custom-table" style="min-width: 100%;">
            <thead>
                <tr>
                    <th style="font-size:11px; padding:10px 20px;">Waktu Export</th>
                    <th style="font-size:11px; padding:10px 20px;">Tipe Laporan</th>
                    <th style="font-size:11px; padding:10px 20px;">Rentang Filter</th>
                    <th style="font-size:11px; padding:10px 20px;">Dibuat Oleh</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($history)): ?>
                    <tr>
                        <td colspan="4" style="text-align:center; padding:15px; font-size:13px; color:var(--text-muted);">Belum ada riwayat aktivitas pembuatan laporan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td style="font-size:13px; padding:10px 20px;"><?= date('d-m-Y H:i', strtotime($h['created_at'])) ?></td>
                            <td style="font-size:13px; padding:10px 20px;">
                                <span class="badge <?= $h['tipe_laporan'] === 'Surat Masuk' ? 'badge-primary' : ($h['tipe_laporan'] === 'Surat Keluar' ? 'badge-success' : 'badge-warning') ?>" style="padding: 2px 8px; font-size:11px;">
                                    <?= sanitize($h['tipe_laporan']) ?>
                                </span>
                            </td>
                            <td style="font-size:13px; padding:10px 20px;"><?= format_date($h['tgl_mulai']) ?> s/d <?= format_date($h['tgl_selesai']) ?></td>
                            <td style="font-size:13px; padding:10px 20px; font-weight:500;"><?= sanitize($h['dibuat_oleh']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function toggleKategoriFilter(tipe) {
    const container = document.getElementById('kategori_container');
    if (tipe === 'Disposisi') {
        container.style.display = 'none';
    } else {
        container.style.display = 'flex';
    }
}
</script>

<?php
include_once __DIR__ . '/includes/footer.php';
?>
