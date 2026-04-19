<?php
session_start();
require_once '../config/db.php';

// Validasi hanya untuk AJAX request
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
    http_response_code(403);
    die(json_encode(['success' => false, 'message' => 'Akses ditolak']));
}

// Validasi CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    http_response_code(401);
    die(json_encode(['success' => false, 'message' => 'Token CSRF tidak valid']));
}

// Validasi input
$requiredFields = ['produk_id', 'jumlah', 'jenis'];
foreach ($requiredFields as $field) {
    if (empty($_POST[$field])) {
        http_response_code(400);
        die(json_encode(['success' => false, 'message' => 'Semua field wajib diisi']));
    }
}

$produk_id = (int)$_POST['produk_id'];
$jumlah = (int)$_POST['jumlah'];
$jenis = $_POST['jenis'];
$keterangan = $_POST['keterangan'] ?? '';
$admin_id = $_SESSION['user_id'] ?? null;

try {
    // 1. Validasi stok cukup untuk pengurangan
    if ($jenis === 'keluar') {
        $checkStmt = $pdo->prepare("SELECT stok FROM products WHERE id = ?");
        $checkStmt->execute([$produk_id]);
        $currentStock = $checkStmt->fetchColumn();
        
        if ($currentStock < $jumlah) {
            http_response_code(400);
            die(json_encode([
                'success' => false,
                'message' => 'Stok tidak mencukupi. Stok tersedia: ' . $currentStock
            ]));
        }
    }

    // Mulai transaksi
    $pdo->beginTransaction();

    // 2. Update stok produk
    $updateQuery = "UPDATE products SET stok = stok " . 
                  ($jenis === 'masuk' ? '+' : '-') . " ? WHERE id = ?";
    $stmt = $pdo->prepare($updateQuery);
    $stmt->execute([$jumlah, $produk_id]);

    // 3. Catat di log stok
    $logQuery = "INSERT INTO stok_log (produk_id, jumlah, jenis, keterangan, admin_id) 
                VALUES (?, ?, ?, ?, ?)";
    $logStmt = $pdo->prepare($logQuery);
    $logStmt->execute([$produk_id, $jumlah, $jenis, $keterangan, $admin_id]);

    // Commit transaksi
    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Stok berhasil diperbarui'
    ]);
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Database error: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal memperbarui stok: ' . $e->getMessage()
    ]);
}