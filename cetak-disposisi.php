<?php
// cetak-disposisi.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Proteksi login
check_login();

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die("ID Disposisi tidak valid.");
}

try {
    // Ambil data disposisi dan surat masuknya
    $stmt = $pdo->prepare("SELECT d.*, s.no_agenda, s.no_surat, s.tgl_surat, s.tgl_diterima, s.asal_surat, s.perihal, s.kategori 
                           FROM disposisi d 
                           JOIN surat_masuk s ON d.id_surat_masuk = s.id_surat_masuk 
                           WHERE d.id_disposisi = :id");
    $stmt->execute(['id' => $id]);
    $disp = $stmt->fetch();
    
    if (!$disp) {
        die("Data disposisi tidak ditemukan.");
    }
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lembar Disposisi - <?= sanitize($disp['no_agenda']) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background-color: #ffffff !important;
            color: #000000 !important;
            padding: 30px !important;
            width: 100% !important;
        }
        .print-letterhead {
            display: flex !important;
            align-items: center;
            justify-content: center;
            border-bottom: 3px double #000000;
            padding-bottom: 12px;
            margin-bottom: 20px;
            text-align: center;
            gap: 20px;
        }
        .print-letterhead img {
            width: 70px;
            height: 70px;
            object-fit: contain;
        }
        .print-letterhead-content h2 {
            font-size: 15px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 2px 0;
        }
        .print-letterhead-content h3 {
            font-size: 19px;
            font-weight: 800;
            text-transform: uppercase;
            margin: 0 0 3px 0;
        }
        .print-letterhead-content p {
            font-size: 11px;
            color: #444444;
            font-style: italic;
            margin: 0;
        }
        .document-title {
            text-align: center;
            font-size: 17px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 20px;
            letter-spacing: 0.5px;
        }
        /* Grid Layout Kotak Disposisi */
        .disposisi-box {
            width: 100%;
            border: 2px solid #000000;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .disposisi-box td {
            border: 1px solid #000000;
            padding: 12px 15px;
            font-size: 13px;
            vertical-align: top;
        }
        .section-header {
            background-color: #f0f0f0;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            font-size: 13.5px;
        }
        .label-cell {
            font-weight: bold;
            width: 130px;
        }
        .value-cell {
            color: #111111;
        }
        .instruction-area {
            min-height: 120px;
            font-size: 14px;
            line-height: 1.5;
            padding: 15px;
            background-color: #fafafa;
            border: 1px solid #000000;
            margin-bottom: 30px;
        }
        .print-signature-container {
            display: flex !important;
            justify-content: flex-end;
            margin-top: 20px;
            page-break-inside: avoid;
        }
        .print-signature {
            text-align: center;
            width: 250px;
            font-size: 13px;
        }
        .print-signature .signature-space {
            height: 70px;
        }
        .print-signature .signature-name {
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <!-- KOP SURAT FORMAL -->
    <div class="print-letterhead">
        <img src="assets/images/logo_school.png" alt="Logo SMAN 1 Sukoharjo">
        <div class="print-letterhead-content">
            <h2>Pemerintah Provinsi Jawa Tengah</h2>
            <h2>Dinas Pendidikan Dan Kebudayaan</h2>
            <h3>SMA Negeri 1 Sukoharjo</h3>
            <p>Jl. Jenderal Sudirman No. 191, Sukoharjo, Jawa Tengah Kode Pos 57512</p>
            <p>Telp: (0271) 902123 | Website: sman1sukoharjo.sch.id</p>
        </div>
    </div>

    <!-- JUDUL -->
    <div class="document-title">
        LEMBAR DISPOSISI SURAT MASUK
    </div>

    <!-- DOUBLE COLUMN METADATA BOX -->
    <table class="disposisi-box">
        <tr>
            <td colspan="2" class="section-header" style="width: 50%;">INFORMASI SURAT MASUK</td>
            <td colspan="2" class="section-header" style="width: 50%;">ARAHAN DISPOSISI</td>
        </tr>
        <tr>
            <!-- Kiri: Informasi Surat -->
            <td class="label-cell">No. Agenda</td>
            <td class="value-cell" style="font-weight: bold; font-size:14px; color:var(--primary-dark);"><?= sanitize($disp['no_agenda']) ?></td>
            <!-- Kanan: Arahan -->
            <td class="label-cell">Diteruskan Ke</td>
            <td class="value-cell" style="font-weight: 600; color: #b30000;"><?= sanitize($disp['ditujukan_kepada']) ?></td>
        </tr>
        <tr>
            <td class="label-cell">No. Surat</td>
            <td class="value-cell"><?= sanitize($disp['no_surat']) ?></td>
            <td class="label-cell">Batas Waktu</td>
            <td class="value-cell" style="font-weight: 600;"><?= format_date($disp['batas_waktu']) ?></td>
        </tr>
        <tr>
            <td class="label-cell">Tanggal Surat</td>
            <td class="value-cell"><?= format_date($disp['tgl_surat']) ?></td>
            <td class="label-cell">Sifat Urgensi</td>
            <td class="value-cell" style="font-weight: bold;"><?= sanitize($disp['sifat']) ?></td>
        </tr>
        <tr>
            <td class="label-cell">Tanggal Terima</td>
            <td class="value-cell"><?= format_date($disp['tgl_diterima']) ?></td>
            <td class="label-cell">Status Proses</td>
            <td class="value-cell"><?= sanitize($disp['status']) ?></td>
        </tr>
        <tr>
            <td class="label-cell">Asal Pengirim</td>
            <td class="value-cell" colspan="3" style="font-weight: 500;"><?= sanitize($disp['asal_surat']) ?></td>
        </tr>
        <tr>
            <td class="label-cell">Perihal Surat</td>
            <td class="value-cell" colspan="3" style="font-style: italic;"><?= sanitize($disp['perihal']) ?></td>
        </tr>
    </table>

    <!-- INSTRUKSI UTAMA KEPALA SEKOLAH -->
    <div style="font-weight: bold; font-size: 13.5px; margin-bottom: 8px; text-transform: uppercase;">
        <i class="fas fa-edit"></i> Isi Instruksi / Arahan Kepala Sekolah:
    </div>
    <div class="instruction-area">
        <?= nl2br(sanitize($disp['isi_disposisi'])) ?>
    </div>

    <!-- CATATAN TAMBAHAN -->
    <?php if (!empty($disp['catatan'])): ?>
        <div style="font-weight: bold; font-size: 13.5px; margin-bottom: 8px; text-transform: uppercase;">
            <i class="far fa-sticky-note"></i> Catatan Tambahan:
        </div>
        <div class="instruction-area" style="min-height: 60px; margin-bottom: 25px; background-color: #fffdec;">
            <?= nl2br(sanitize($disp['catatan'])) ?>
        </div>
    <?php endif; ?>

    <!-- TANDA TANGAN KEPALA SEKOLAH -->
    <div class="print-signature-container">
        <div class="print-signature">
            <div>Sukoharjo, <?= format_date(date('Y-m-d')) ?></div>
            <div>Kepala SMA Negeri 1 Sukoharjo,</div>
            <div class="signature-space"></div>
            <div class="signature-name">Drs. H. Sriyono, M.Pd.</div>
            <div>NIP. 19680312 199303 1 004</div>
        </div>
    </div>

    <!-- Pemicu otomatis dialog cetak -->
    <script>
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 300);
        }
    </script>
</body>
</html>
