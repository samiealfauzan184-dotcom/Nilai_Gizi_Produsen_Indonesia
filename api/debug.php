<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "PHP jalan ✅<br>";
echo "Versi PHP: " . phpversion() . "<br><br>";

// Cek extension PDO
echo "PDO loaded: " . (extension_loaded('pdo') ? '✅' : '❌') . "<br>";
echo "PDO PostgreSQL loaded: " . (extension_loaded('pdo_pgsql') ? '✅' : '❌') . "<br><br>";

// Cek koneksi
try {
    $pdo = new PDO(
        'pgsql:host=localhost;port=5432;dbname=Fantastic',
        'postgres',
        'root',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "Koneksi DB: ✅ Berhasil!";
} catch (PDOException $e) {
    echo "Koneksi DB: ❌ " . $e->getMessage();
}