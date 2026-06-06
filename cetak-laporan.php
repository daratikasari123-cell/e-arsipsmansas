<?php
// cetak-laporan.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Proteksi login
check_login();

$tipe_laporan = sanitize($_GET['tipe_laporan'] ?? 'Surat Masuk');
$tgl_mulai = sanitize($_GET['tgl_mulai'] ?? date('Y-m-01'));
$tgl_selesai = sanitize($_GET['tgl_selesai'] ?? date('Y-m-d'));
$kategori = sanitize($_GET['kategori'] ?? '');

$results = [];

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
} catch (PDOException $e) {
    die("Gagal memuat data cetak: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan <?= $tipe_laporan ?> SMAN 1 Sukoharjo</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Terapkan setingan kertas A4/F4 potret untuk cetak */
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
            padding-bottom: 15px;
            margin-bottom: 25px;
            text-align: center;
            gap: 20px;
        }
        .print-letterhead img {
            width: 75px;
            height: 75px;
            object-fit: contain;
        }
        .print-letterhead-content h2 {
            font-size: 16px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 2px 0;
            letter-spacing: 0.5px;
        }
        .print-letterhead-content h3 {
            font-size: 20px;
            font-weight: 800;
            text-transform: uppercase;
            margin: 0 0 4px 0;
            letter-spacing: 0.5px;
        }
        .print-letterhead-content p {
            font-size: 11.5px;
            color: #444444;
            font-style: italic;
            margin: 0;
        }
        .report-title {
            text-align: center;
            font-size: 16px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 20px;
            text-decoration: underline;
        }
        .report-subtitle {
            text-align: center;
            font-size: 13px;
            margin-top: -15px;
            margin-bottom: 25px;
            color: #333333;
        }
        .print-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 40px;
        }
        .print-table th, .print-table td {
            border: 1px solid #000000 !important;
            padding: 10px 8px !important;
            font-size: 12px !important;
            color: #000000 !important;
        }
        .print-table th {
            background-color: #f2f2f2 !important;
            font-weight: bold !important;
            text-transform: uppercase;
            text-align: center;
        }
        .badge {
            border: none !important;
            background: none !important;
            color: #000000 !important;
            padding: 0 !important;
            font-weight: normal !important;
        }
        .print-signature-container {
            display: flex !important;
            justify-content: flex-end;
            margin-top: 30px;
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

    <!-- KOP SURAT FORMAL SEKOLAH -->
    <div class="print-letterhead">
        <img src="assets/images/logo_school.png" alt="Logo SMAN 1 Sukoharjo">
        <div class="print-letterhead-content">
            <h2>Pemerintah Provinsi Jawa Tengah</h2>
            <h2>Dinas Pendidikan Dan Kebudayaan</h2>
            <h3>SMA Negeri 1 Sukoharjo</h3>
            <p>Jl. Jenderal Sudirman No. 191, Sukoharjo, Jawa Tengah Kode Pos 57512</p>
            <p>Telp: (0271) 902123 | Website: sman1sukoharjo.sch.id | Email: info@sman1sukoharjo.sch.id</p>
        </div>
    </div>

    <!-- JUDUL LAPORAN -->
    <div class="report-title">
        Laporan Pengarsipan <?= $tipe_laporan ?>
    </div>
    <div class="report-subtitle">
        Periode: <strong><?= format_date($tgl_mulai) ?></strong> s/d <strong><?= format_date($tgl_selesai) ?></strong> 
        <?= !empty($kategori) ? ' | Kategori: <strong>' . $kategori . '</strong>' : '' ?>
    </div>

    <!-- TABEL DATA LAPORAN -->
    <table class="print-table">
        <?php if ($tipe_laporan === 'Surat Masuk'): ?>
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 15%;">No. Agenda</th>
                    <th style="width: 20%;">No. Surat</th>
                    <th style="width: 12%;">Tgl. Terima</th>
                    <th style="width: 23%;">Asal Pengirim</th>
                    <th>Perihal</th>
                    <th style="width: 10%;">Kategori</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($results)): ?>
                    <tr><td colspan="7" style="text-align:center;">Data kosong.</td></tr>
                <?php else: $no=1; foreach ($results as $row): ?>
                    <tr>
                        <td style="text-align:center;"><?= $no++ ?></td>
                        <td style="text-align:center; font-weight:bold;"><?= sanitize($row['no_agenda']) ?></td>
                        <td><?= sanitize($row['no_surat']) ?></td>
                        <td style="text-align:center;"><?= format_date($row['tgl_diterima']) ?></td>
                        <td><?= sanitize($row['asal_surat']) ?></td>
                        <td><?= sanitize($row['perihal']) ?></td>
                        <td style="text-align:center;"><?= sanitize($row['kategori']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
            
        <?php elseif ($tipe_laporan === 'Surat Keluar'): ?>
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 15%;">No. Agenda</th>
                    <th style="width: 20%;">No. Surat</th>
                    <th style="width: 12%;">Tgl. Catat</th>
                    <th style="width: 23%;">Tujuan Penerima</th>
                    <th>Perihal</th>
                    <th style="width: 10%;">Kategori</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($results)): ?>
                    <tr><td colspan="7" style="text-align:center;">Data kosong.</td></tr>
                <?php else: $no=1; foreach ($results as $row): ?>
                    <tr>
                        <td style="text-align:center;"><?= $no++ ?></td>
                        <td style="text-align:center; font-weight:bold;"><?= sanitize($row['no_agenda']) ?></td>
                        <td><?= sanitize($row['no_surat']) ?></td>
                        <td style="text-align:center;"><?= format_date($row['tgl_catat']) ?></td>
                        <td><?= sanitize($row['tujuan_surat']) ?></td>
                        <td><?= sanitize($row['perihal']) ?></td>
                        <td style="text-align:center;"><?= sanitize($row['kategori']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
            
        <?php elseif ($tipe_laporan === 'Disposisi'): ?>
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 15%;">Rujukan Agenda</th>
                    <th style="width: 20%;">Diteruskan Kepada</th>
                    <th>Instruksi Disposisi</th>
                    <th style="width: 12%;">Sifat</th>
                    <th style="width: 12%;">Batas Waktu</th>
                    <th style="width: 10%;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($results)): ?>
                    <tr><td colspan="7" style="text-align:center;">Data kosong.</td></tr>
                <?php else: $no=1; foreach ($results as $row): ?>
                    <tr>
                        <td style="text-align:center;"><?= $no++ ?></td>
                        <td style="text-align:center; font-weight:bold;"><?= sanitize($row['no_agenda']) ?></td>
                        <td style="font-weight:500;"><?= sanitize($row['ditujukan_kepada']) ?></td>
                        <td>
                            <div><?= sanitize($row['isi_disposisi']) ?></div>
                            <?php if(!empty($row['catatan'])): ?>
                                <div style="font-size:10px; color:#555; margin-top:2px;">Catatan: <?= sanitize($row['catatan']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:center;"><?= sanitize($row['sifat']) ?></td>
                        <td style="text-align:center;"><?= format_date($row['batas_waktu']) ?></td>
                        <td style="text-align:center;"><?= sanitize($row['status']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        <?php endif; ?>
    </table>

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

    <!-- Pemicu otomatis dialog cetak browser -->
    <script>
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 300);
        }
    </script>
</body>
</html>
