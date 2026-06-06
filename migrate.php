<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
ensure_surat_keluar_columns($pdo);
echo "Migration OK\n";
