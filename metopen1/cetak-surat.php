<?php
// cetak-surat.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

check_login();
ensure_surat_keluar_columns($pdo);

$is_preview = isset($_GET['preview']) && $_SERVER['REQUEST_METHOD'] === 'POST';
$id = (int)($_GET['id'] ?? 0);

if ($is_preview) {
    $surat = [
        'no_surat' => sanitize($_POST['no_surat'] ?? ''),
        'tgl_surat' => sanitize($_POST['tgl_surat'] ?? date('Y-m-d')),
        'tempat' => sanitize($_POST['tempat'] ?? 'Sukoharjo'),
        'tujuan_surat' => sanitize($_POST['tujuan_surat'] ?? ''),
        'perihal' => sanitize($_POST['perihal'] ?? ''),
        'isi_surat' => trim($_POST['isi_surat'] ?? ''),
        'lampiran' => sanitize($_POST['lampiran'] ?? '-'),
    ];
} elseif ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM surat_keluar WHERE id_surat_keluar = :id");
    $stmt->execute(['id' => $id]);
    $fetched = $stmt->fetch();

    if (!$fetched) {
        die('Data surat tidak ditemukan.');
    }

    if (empty($fetched['isi_surat'])) {
        die('Surat ini tidak memiliki isi surat. Gunakan menu Buat Surat untuk membuat surat.');
    }

    $surat = $fetched;
    $surat['tempat'] = 'Sukoharjo';
    $surat['lampiran'] = '-';
} else {
    die('Parameter surat tidak valid.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Keluar - <?= sanitize($surat['no_surat']) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background-color: #ffffff !important;
            color: #000000 !important;
            padding: 40px 50px !important;
            width: 100% !important;
            font-size: 13px;
            line-height: 1.6;
        }
        .print-letterhead {
            display: flex !important;
            align-items: center;
            justify-content: center;
            border-bottom: 3px double #000000;
            padding-bottom: 12px;
            margin-bottom: 30px;
            text-align: center;
            gap: 20px;
        }
        .print-letterhead img {
            width: 75px;
            height: 75px;
            object-fit: contain;
        }
        .print-letterhead-content h2 {
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 2px 0;
        }
        .print-letterhead-content h3 {
            font-size: 18px;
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
        .letter-meta {
            margin: 0 0 25px 0;
            padding-left: 60%;
            font-size: 13px;
        }
        .letter-meta div {
            margin-bottom: 3px;
        }
        .letter-address {
            margin-bottom: 20px;
            font-size: 13px;
        }
        .letter-body {
            text-align: justify;
            margin-bottom: 30px;
            font-size: 13.5px;
            line-height: 1.8;
            min-height: 150px;
        }
        .print-signature-container {
            display: flex !important;
            justify-content: flex-end;
            margin-top: 30px;
            page-break-inside: avoid;
        }
        .print-signature {
            text-align: center;
            width: 260px;
            font-size: 13px;
        }
        .print-signature .signature-space {
            height: 70px;
        }
        .print-signature .signature-name {
            font-weight: bold;
            text-decoration: underline;
        }
        .print-toolbar {
            position: fixed;
            top: 15px;
            right: 15px;
            display: flex;
            gap: 8px;
            z-index: 100;
        }
        .print-toolbar button,
        .print-toolbar a {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            text-decoration: none;
            font-family: 'Outfit', sans-serif;
        }
        .btn-print { background: #0d47a1; color: #fff; }
        .btn-close { background: #e2e8f0; color: #333; }
        @media print {
            .print-toolbar { display: none !important; }
            body { padding: 20px 30px !important; }
        }
    </style>
</head>
<body>

    <div class="print-toolbar">
        <button class="btn-print" onclick="window.print()"><i class="fas fa-print"></i> Cetak / Simpan PDF</button>
        <a class="btn-close" href="javascript:window.close()">Tutup</a>
    </div>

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

    <div class="letter-meta">
        <div><?= sanitize($surat['tempat'] ?? 'Sukoharjo') ?>, <?= format_date($surat['tgl_surat']) ?></div>
        <div>Nomor&nbsp;&nbsp;&nbsp;: <?= sanitize($surat['no_surat']) ?></div>
        <div>Lampiran : <?= sanitize($surat['lampiran'] ?? '-') ?></div>
        <div>Perihal&nbsp;&nbsp;&nbsp;: <strong><?= sanitize($surat['perihal']) ?></strong></div>
    </div>

    <div class="letter-address">
        <div>Kepada Yth.</div>
        <div><strong><?= sanitize($surat['tujuan_surat']) ?></strong></div>
        <div>di Tempat</div>
    </div>

    <div class="letter-body">
        <?= nl2br(sanitize($surat['isi_surat'])) ?>
    </div>

    <div class="print-signature-container">
        <div class="print-signature">
            <div>Hormat kami,</div>
            <div class="signature-space"></div>
            <div class="signature-name">Drs. H. Sriyono, M.Pd.</div>
            <div>Kepala SMA Negeri 1 Sukoharjo</div>
            <div>NIP. 19680312 199303 1 004</div>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</body>
</html>
