<?php
try {
    $pdo = new PDO(
        'pgsql:host=localhost;port=5432;dbname=Fantastic',
        'postgres',
        'root',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "✅ Koneksi database berhasil!";
} catch (PDOException $e) {
    echo "❌ Gagal: " . $e->getMessage();
}