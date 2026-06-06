<?php
// config/database.php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_arsip_sukoharjo');

try {
    // 1. Hubungkan ke MySQL server tanpa memilih database dulu
    $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // 2. Cek apakah database ada, jika tidak, buat database dan jalankan file SQL
    $stmt = $pdo->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '" . DB_NAME . "'");
    $dbExists = $stmt->fetch();

    if (!$dbExists) {
        // Buat database
        $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        
        // Pilih database yang baru dibuat
        $pdo->exec("USE " . DB_NAME);
        
        // Baca file SQL
        $sqlPath = __DIR__ . '/../db/database.sql';
        if (file_exists($sqlPath)) {
            $sqlContent = file_get_contents($sqlPath);
            
            // Jalankan file SQL (kita pisahkan per query)
            // Karena exec() bisa mengeksekusi multi query di PDO MySQL,
            // kita jalankan seluruh isi file SQL secara langsung
            $pdo->exec($sqlContent);
        }
    } else {
        // Jika database sudah ada, langsung pilih
        $pdo->exec("USE " . DB_NAME);
    }
} catch (PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage());
}
?>
