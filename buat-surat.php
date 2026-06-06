<?php
// buat-surat.php
$page_title = 'Buat Surat Keluar';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

check_login();
check_role('admin');

ensure_surat_keluar_columns($pdo);

$edit_id = (int)($_GET['edit_id'] ?? 0);
$action = sanitize($_GET['action'] ?? 'compose');

$data = [
    'no_agenda' => generate_agenda('keluar', $pdo),
    'no_surat' => generate_no_surat('Dinas', $pdo),
    'tgl_surat' => date('Y-m-d'),
    'tgl_catat' => date('Y-m-d'),
    'tempat' => 'Sukoharjo',
    'tujuan_surat' => '',
    'perihal' => '',
    'isi_surat' => get_surat_template('Dinas'),
    'kategori' => 'Dinas',
    'lampiran' => '-',
];

if ($edit_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM surat_keluar WHERE id_surat_keluar = :id");
    $stmt->execute(['id' => $edit_id]);
    $fetched = $stmt->fetch();
    if ($fetched) {
        $data = array_merge($data, $fetched);
        if (empty($data['isi_surat'])) {
            $data['isi_surat'] = get_surat_template($data['kategori']);
        }
        $data['tempat'] = 'Sukoharjo';
        $data['lampiran'] = '-';
    } else {
        set_flash_message('error', 'Data surat tidak ditemukan.');
        header('Location: surat-keluar.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $no_agenda = sanitize($_POST['no_agenda'] ?? '');
    $no_surat = sanitize($_POST['no_surat'] ?? '');
    $tgl_surat = sanitize($_POST['tgl_surat'] ?? '');
    $tgl_catat = sanitize($_POST['tgl_catat'] ?? date('Y-m-d'));
    $tempat = sanitize($_POST['tempat'] ?? 'Sukoharjo');
    $tujuan_surat = sanitize($_POST['tujuan_surat'] ?? '');
    $perihal = sanitize($_POST['perihal'] ?? '');
    $isi_surat = trim($_POST['isi_surat'] ?? '');
    $kategori = sanitize($_POST['kategori'] ?? '');
    $lampiran = sanitize($_POST['lampiran'] ?? '-');
    $save_action = sanitize($_POST['save_action'] ?? 'save');
    $post_edit_id = (int)($_POST['edit_id'] ?? 0);

    if (empty($no_surat) || empty($tgl_surat) || empty($tujuan_surat) || empty($perihal) || empty($isi_surat) || empty($kategori)) {
        set_flash_message('error', 'Semua form bertanda bintang (*) wajib diisi.');
        $data = array_merge($data, $_POST);
    } else {
        try {
            if ($post_edit_id > 0) {
                $sql = "UPDATE surat_keluar SET no_surat = :no_surat, tgl_surat = :tgl_surat, tgl_catat = :tgl_catat,
                        tujuan_surat = :tujuan_surat, perihal = :perihal, isi_surat = :isi_surat, kategori = :kategori
                        WHERE id_surat_keluar = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'no_surat' => $no_surat,
                    'tgl_surat' => $tgl_surat,
                    'tgl_catat' => $tgl_catat,
                    'tujuan_surat' => $tujuan_surat,
                    'perihal' => $perihal,
                    'isi_surat' => $isi_surat,
                    'kategori' => $kategori,
                    'id' => $post_edit_id,
                ]);
                $saved_id = $post_edit_id;
                set_flash_message('success', 'Surat berhasil diperbarui.');
            } else {
                $check = $pdo->prepare("SELECT COUNT(*) FROM surat_keluar WHERE no_agenda = :no_agenda");
                $check->execute(['no_agenda' => $no_agenda]);
                if ($check->fetchColumn() > 0) {
                    set_flash_message('error', 'Nomor Agenda ' . $no_agenda . ' sudah terdaftar.');
                    header('Location: buat-surat.php');
                    exit;
                }

                $sql = "INSERT INTO surat_keluar (no_agenda, no_surat, tgl_surat, tgl_catat, tujuan_surat, perihal, isi_surat, kategori)
                        VALUES (:no_agenda, :no_surat, :tgl_surat, :tgl_catat, :tujuan_surat, :perihal, :isi_surat, :kategori)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'no_agenda' => $no_agenda,
                    'no_surat' => $no_surat,
                    'tgl_surat' => $tgl_surat,
                    'tgl_catat' => $tgl_catat,
                    'tujuan_surat' => $tujuan_surat,
                    'perihal' => $perihal,
                    'isi_surat' => $isi_surat,
                    'kategori' => $kategori,
                ]);
                $saved_id = (int)$pdo->lastInsertId();
                set_flash_message('success', 'Surat berhasil disimpan ke arsip.');
            }

            if ($save_action === 'print') {
                header('Location: cetak-surat.php?id=' . $saved_id);
            } else {
                header('Location: surat-keluar.php');
            }
            exit;
        } catch (PDOException $e) {
            set_flash_message('error', 'Terjadi error database: ' . $e->getMessage());
            $data = array_merge($data, $_POST);
        }
    }
}

include_once __DIR__ . '/includes/header.php';
?>

<div class="letter-composer-layout animate-fade-in">
    <div class="content-card">
        <div class="card-header">
            <div class="card-title">
                <i class="fas fa-file-signature" style="color: var(--primary-color);"></i>
                <?= $edit_id > 0 ? 'Edit Surat Keluar' : 'Buat Surat Keluar Baru' ?>
            </div>
            <a href="surat-keluar.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Kembali</a>
        </div>

        <form id="letterForm" class="form-card-body" method="POST" action="">
            <?php if ($edit_id > 0): ?>
                <input type="hidden" name="edit_id" value="<?= $edit_id ?>">
            <?php endif; ?>
            <input type="hidden" name="save_action" id="save_action" value="save">

            <div class="template-selector">
                <span class="template-label">Template Cepat:</span>
                <button type="button" class="btn btn-outline btn-sm template-btn" data-kategori="Undangan">Undangan</button>
                <button type="button" class="btn btn-outline btn-sm template-btn" data-kategori="Pemberitahuan">Pemberitahuan</button>
                <button type="button" class="btn btn-outline btn-sm template-btn" data-kategori="Dinas">Dinas</button>
                <button type="button" class="btn btn-outline btn-sm template-btn" data-kategori="Penting">Penting</button>
                <button type="button" class="btn btn-outline btn-sm template-btn" data-kategori="Lainnya">Lainnya</button>
            </div>

            <div class="form-grid">
                <div class="custom-form-group">
                    <label for="no_agenda">No. Agenda</label>
                    <input type="text" id="no_agenda" name="no_agenda" value="<?= sanitize($data['no_agenda']) ?>" readonly style="background-color:#e2e8f0;">
                </div>

                <div class="custom-form-group">
                    <label for="no_surat">No. Surat *</label>
                    <div class="input-with-btn">
                        <input type="text" id="no_surat" name="no_surat" value="<?= sanitize($data['no_surat']) ?>" required>
                        <button type="button" class="btn btn-outline btn-sm" id="btnGenerateNo" title="Generate otomatis"><i class="fas fa-magic"></i></button>
                    </div>
                </div>

                <div class="custom-form-group">
                    <label for="kategori">Kategori Surat *</label>
                    <select id="kategori" name="kategori" required>
                        <?php foreach (['Dinas', 'Undangan', 'Pemberitahuan', 'Penting', 'Lainnya'] as $kat): ?>
                            <option value="<?= $kat ?>" <?= $data['kategori'] === $kat ? 'selected' : '' ?>><?= $kat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="custom-form-group">
                    <label for="tgl_surat">Tanggal Surat *</label>
                    <input type="date" id="tgl_surat" name="tgl_surat" value="<?= $data['tgl_surat'] ?>" required>
                </div>

                <div class="custom-form-group">
                    <label for="tempat">Tempat *</label>
                    <input type="text" id="tempat" name="tempat" value="<?= sanitize($data['tempat'] ?? 'Sukoharjo') ?>" required>
                </div>

                <div class="custom-form-group">
                    <label for="lampiran">Lampiran</label>
                    <input type="text" id="lampiran" name="lampiran" value="<?= sanitize($data['lampiran'] ?? '-') ?>" placeholder="Contoh: 1 (satu) berkas proposal">
                </div>

                <div class="custom-form-group form-group-full">
                    <label for="tujuan_surat">Kepada Yth. (Tujuan Surat) *</label>
                    <input type="text" id="tujuan_surat" name="tujuan_surat" value="<?= sanitize($data['tujuan_surat']) ?>" placeholder="Contoh: Kepala Dinas Pendidikan Provinsi Jawa Tengah" required>
                </div>

                <div class="custom-form-group form-group-full">
                    <label for="perihal">Perihal *</label>
                    <input type="text" id="perihal" name="perihal" value="<?= sanitize($data['perihal']) ?>" placeholder="Contoh: Undangan Rapat Koordinasi" required>
                </div>

                <div class="custom-form-group form-group-full">
                    <label for="isi_surat">Isi Surat *</label>
                    <textarea id="isi_surat" name="isi_surat" rows="12" placeholder="Tuliskan isi surat di sini..." required><?= sanitize($data['isi_surat']) ?></textarea>
                    <small class="form-hint">Gunakan baris baru untuk memisahkan paragraf. Preview di samping akan otomatis diperbarui.</small>
                </div>
            </div>

            <div class="composer-actions">
                <button type="submit" class="btn btn-primary" onclick="document.getElementById('save_action').value='save'">
                    <i class="fas fa-save"></i> Simpan ke Arsip
                </button>
                <button type="submit" class="btn btn-success" onclick="document.getElementById('save_action').value='print'">
                    <i class="fas fa-print"></i> Simpan & Cetak
                </button>
                <button type="button" class="btn btn-outline" id="btnPreview">
                    <i class="fas fa-eye"></i> Preview Cetak
                </button>
            </div>
        </form>
    </div>

    <div class="content-card letter-preview-card">
        <div class="card-header">
            <div class="card-title">
                <i class="fas fa-eye" style="color: var(--info);"></i> Preview Surat
            </div>
        </div>
        <div class="letter-preview-body" id="letterPreview">
            <!-- Diisi oleh JavaScript -->
        </div>
    </div>
</div>

<script>
const templates = <?= json_encode([
    'Undangan' => get_surat_template('Undangan'),
    'Pemberitahuan' => get_surat_template('Pemberitahuan'),
    'Dinas' => get_surat_template('Dinas'),
    'Penting' => get_surat_template('Penting'),
    'Lainnya' => get_surat_template('Lainnya'),
], JSON_UNESCAPED_UNICODE) ?>;

const noSuratMap = <?= json_encode([
    'Undangan' => generate_no_surat('Undangan', $pdo),
    'Pemberitahuan' => generate_no_surat('Pemberitahuan', $pdo),
    'Dinas' => generate_no_surat('Dinas', $pdo),
    'Penting' => generate_no_surat('Penting', $pdo),
    'Lainnya' => generate_no_surat('Lainnya', $pdo),
], JSON_UNESCAPED_UNICODE) ?>;

function formatDateID(dateStr) {
    if (!dateStr) return '-';
    const months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const d = new Date(dateStr + 'T00:00:00');
    return d.getDate() + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function updatePreview() {
    const tempat = document.getElementById('tempat').value || 'Sukoharjo';
    const tgl = document.getElementById('tgl_surat').value;
    const noSurat = document.getElementById('no_surat').value;
    const lampiran = document.getElementById('lampiran').value || '-';
    const perihal = document.getElementById('perihal').value;
    const tujuan = document.getElementById('tujuan_surat').value;
    const isi = document.getElementById('isi_surat').value;
    const isiHtml = escapeHtml(isi).replace(/\n/g, '<br>');

    document.getElementById('letterPreview').innerHTML = `
        <div class="preview-letterhead">
            <img src="assets/images/logo_school.png" alt="Logo">
            <div>
                <div class="preview-line-sm">Pemerintah Provinsi Jawa Tengah</div>
                <div class="preview-line-sm">Dinas Pendidikan Dan Kebudayaan</div>
                <div class="preview-line-lg">SMA Negeri 1 Sukoharjo</div>
                <div class="preview-line-xs">Jl. Jenderal Sudirman No. 191, Sukoharjo, Jawa Tengah Kode Pos 57512</div>
            </div>
        </div>
        <div class="preview-meta">
            <div>${escapeHtml(tempat)}, ${formatDateID(tgl)}</div>
            <div>Nomor&nbsp;&nbsp;: ${escapeHtml(noSurat)}</div>
            <div>Lampiran : ${escapeHtml(lampiran)}</div>
            <div>Perihal&nbsp;&nbsp;: <strong>${escapeHtml(perihal) || '[Perihal surat]'}</strong></div>
        </div>
        <div class="preview-address">
            <div>Kepada Yth.</div>
            <div><strong>${escapeHtml(tujuan) || '[Tujuan surat]'}</strong></div>
            <div>di Tempat</div>
        </div>
        <div class="preview-body">${isiHtml || '<em>[Isi surat]</em>'}</div>
        <div class="preview-closing">
            <div>Hormat kami,</div>
            <div class="preview-sign-space"></div>
            <div class="preview-sign-name">Drs. H. Sriyono, M.Pd.</div>
            <div>Kepala SMA Negeri 1 Sukoharjo</div>
            <div>NIP. 19680312 199303 1 004</div>
        </div>
    `;
}

document.querySelectorAll('#letterForm input, #letterForm textarea, #letterForm select').forEach(el => {
    el.addEventListener('input', updatePreview);
    el.addEventListener('change', updatePreview);
});

document.querySelectorAll('.template-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const kat = this.dataset.kategori;
        document.getElementById('kategori').value = kat;
        if (confirm('Gunakan template ' + kat + '? Isi surat saat ini akan diganti.')) {
            document.getElementById('isi_surat').value = templates[kat];
            document.getElementById('no_surat').value = noSuratMap[kat];
            updatePreview();
        }
    });
});

document.getElementById('kategori').addEventListener('change', function() {
    document.getElementById('no_surat').value = noSuratMap[this.value] || document.getElementById('no_surat').value;
    updatePreview();
});

document.getElementById('btnGenerateNo').addEventListener('click', function() {
    const kat = document.getElementById('kategori').value;
    document.getElementById('no_surat').value = noSuratMap[kat];
    updatePreview();
});

document.getElementById('btnPreview').addEventListener('click', function() {
    const form = document.getElementById('letterForm');
    form.action = 'cetak-surat.php?preview=1';
    form.target = '_blank';
    form.submit();
    form.action = '';
    form.target = '';
});

updatePreview();
</script>

<?php include_once __DIR__ . '/includes/footer.php'; ?>
