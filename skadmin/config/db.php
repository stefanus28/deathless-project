<?php
// Konfigurasi Database
$host = 'localhost';
$dbname = 'skadmin_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Kunci enkripsi AES (harus sama dengan di login.php)
define('AES_KEY', 'skadmin1234567890');
define('AES_METHOD', 'aes-256-cbc');