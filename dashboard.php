<?php
// dashboard.php
$page_title = 'Dashboard Statistik';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Proteksi login
check_login();

// 1. Ambil Ringkasan Statistik
try {
    // Total Surat Masuk
    $stmt = $pdo->query("SELECT COUNT(*) FROM surat_masuk");
    $total_masuk = $stmt->fetchColumn();
    
    // Total Surat Keluar
    $stmt = $pdo->query("SELECT COUNT(*) FROM surat_keluar");
    $total_keluar = $stmt->fetchColumn();
    
    // Total Disposisi
    $stmt = $pdo->query("SELECT COUNT(*) FROM disposisi");
    $total_disposisi = $stmt->fetchColumn();
    
    // Total User
    $stmt = $pdo->query("SELECT COUNT(*) FROM user");
    $total_user = $stmt->fetchColumn();
    
    // 2. Ambil 5 Surat Masuk Terbaru
    $stmt = $pdo->query("SELECT * FROM surat_masuk ORDER BY id_surat_masuk DESC LIMIT 5");
    $recent_masuk = $stmt->fetchAll();
    
    // 3. Ambil 5 Surat Keluar Terbaru
    $stmt = $pdo->query("SELECT * FROM surat_keluar ORDER BY id_surat_keluar DESC LIMIT 5");
    $recent_keluar = $stmt->fetchAll();
    
    // 4. Data Statistik Chart (Bulanan Tahun Ini)
    $tahun_ini = date('Y');
    
    // Inisialisasi data bulanan (Jan - Des) dengan nilai 0
    $chart_masuk = array_fill(1, 12, 0);
    $chart_keluar = array_fill(1, 12, 0);
    
    // Query Surat Masuk bulanan
    $stmt = $pdo->prepare("SELECT MONTH(tgl_surat) as bulan, COUNT(*) as jumlah FROM surat_masuk WHERE YEAR(tgl_surat) = :tahun GROUP BY MONTH(tgl_surat)");
    $stmt->execute(['tahun' => $tahun_ini]);
    while ($row = $stmt->fetch()) {
        $chart_masuk[(int)$row['bulan']] = (int)$row['jumlah'];
    }
    
    // Query Surat Keluar bulanan
    $stmt = $pdo->prepare("SELECT MONTH(tgl_surat) as bulan, COUNT(*) as jumlah FROM surat_keluar WHERE YEAR(tgl_surat) = :tahun GROUP BY MONTH(tgl_surat)");
    $stmt->execute(['tahun' => $tahun_ini]);
    while ($row = $stmt->fetch()) {
        $chart_keluar[(int)$row['bulan']] = (int)$row['jumlah'];
    }
    
} catch (PDOException $e) {
    die("Error Database: " . $e->getMessage());
}

include_once __DIR__ . '/includes/header.php';
?>

<!-- Grid Statistik Utama -->
<div class="stats-grid animate-fade-in">
    <!-- Stat 1: Surat Masuk -->
    <div class="stat-card primary">
        <div class="stat-details">
            <h3>Surat Masuk</h3>
            <div class="stat-number"><?= $total_masuk ?></div>
        </div>
        <div class="stat-icon">
            <i class="fas fa-envelope-open-text"></i>
        </div>
    </div>
    
    <!-- Stat 2: Surat Keluar -->
    <div class="stat-card success">
        <div class="stat-details">
            <h3>Surat Keluar</h3>
            <div class="stat-number"><?= $total_keluar ?></div>
        </div>
        <div class="stat-icon">
            <i class="fas fa-paper-plane"></i>
        </div>
    </div>
    
    <!-- Stat 3: Disposisi -->
    <div class="stat-card warning">
        <div class="stat-details">
            <h3>Total Disposisi</h3>
            <div class="stat-number"><?= $total_disposisi ?></div>
        </div>
        <div class="stat-icon">
            <i class="fas fa-exchange-alt"></i>
        </div>
    </div>
    
    <!-- Stat 4: Pengguna -->
    <div class="stat-card info">
        <div class="stat-details">
            <h3>Pengguna Aktif</h3>
            <div class="stat-number"><?= $total_user ?></div>
        </div>
        <div class="stat-icon">
            <i class="fas fa-users"></i>
        </div>
    </div>
</div>

<!-- Layout Grafik Visual -->
<div class="content-card animate-fade-in" style="margin-top: 10px;">
    <div class="card-header">
        <div class="card-title">
            <i class="fas fa-chart-bar" style="color: var(--primary-color);"></i> Grafik Alur Pengarsipan Surat SMAN 1 Sukoharjo (Tahun <?= $tahun_ini ?>)
        </div>
    </div>
    <div style="padding: 24px; position: relative; height: 350px; width: 100%;">
        <canvas id="mailFlowChart"></canvas>
    </div>
</div>

<!-- Dual Grid Surat Terbaru -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(450px, 1fr)); gap: 24px;" class="animate-fade-in">
    <!-- Surat Masuk Terbaru -->
    <div class="content-card">
        <div class="card-header">
            <div class="card-title">
                <i class="fas fa-envelope" style="color: var(--primary-color);"></i> Surat Masuk Terbaru
            </div>
            <a href="surat-masuk.php" class="btn btn-outline btn-sm">Lihat Semua</a>
        </div>
        <div class="table-responsive">
            <table class="custom-table" style="min-width: 100%;">
                <thead>
                    <tr>
                        <th>No. Agenda</th>
                        <th>Asal Surat</th>
                        <th>Tgl. Terima</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_masuk)): ?>
                        <tr>
                            <td colspan="3" class="no-data">Belum ada data surat masuk.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_masuk as $row): ?>
                            <tr>
                                <td><span class="badge badge-primary"><?= sanitize($row['no_agenda']) ?></span></td>
                                <td style="font-weight: 500;"><?= sanitize($row['asal_surat']) ?></td>
                                <td><?= format_date($row['tgl_diterima']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Surat Keluar Terbaru -->
    <div class="content-card">
        <div class="card-header">
            <div class="card-title">
                <i class="fas fa-paper-plane" style="color: var(--success);"></i> Surat Keluar Terbaru
            </div>
            <a href="surat-keluar.php" class="btn btn-outline btn-sm">Lihat Semua</a>
        </div>
        <div class="table-responsive">
            <table class="custom-table" style="min-width: 100%;">
                <thead>
                    <tr>
                        <th>No. Agenda</th>
                        <th>Tujuan Surat</th>
                        <th>Tgl. Catat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_keluar)): ?>
                        <tr>
                            <td colspan="3" class="no-data">Belum ada data surat keluar.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_keluar as $row): ?>
                            <tr>
                                <td><span class="badge badge-success"><?= sanitize($row['no_agenda']) ?></span></td>
                                <td style="font-weight: 500;"><?= sanitize($row['tujuan_surat']) ?></td>
                                <td><?= format_date($row['tgl_catat']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Chart.js CDN dan Pengaturan Grafik -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('mailFlowChart').getContext('2d');
    
    // Data PHP ke JS
    const dataMasuk = <?= json_encode(array_values($chart_masuk)) ?>;
    const dataKeluar = <?= json_encode(array_values($chart_keluar)) ?>;
    
    const mailFlowChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
            datasets: [
                {
                    label: 'Surat Masuk',
                    data: dataMasuk,
                    backgroundColor: 'rgba(13, 71, 161, 0.85)',
                    borderColor: 'rgb(13, 71, 161)',
                    borderWidth: 1,
                    borderRadius: 4,
                },
                {
                    label: 'Surat Keluar',
                    data: dataKeluar,
                    backgroundColor: 'rgba(16, 185, 129, 0.85)',
                    borderColor: 'rgb(16, 185, 129)',
                    borderWidth: 1,
                    borderRadius: 4,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        font: {
                            family: 'Outfit',
                            size: 13,
                            weight: '500'
                        }
                    }
                },
                tooltip: {
                    titleFont: { family: 'Outfit', size: 14 },
                    bodyFont: { family: 'Outfit', size: 13 }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        font: { family: 'Outfit' }
                    },
                    grid: {
                        borderDash: [5, 5]
                    }
                },
                x: {
                    ticks: {
                        font: { family: 'Outfit' }
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
});
</script>

<?php
include_once __DIR__ . '/includes/footer.php';
?>
