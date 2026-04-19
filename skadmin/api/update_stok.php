<?php
session_start();
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . ($_SERVER['HTTP_ORIGIN'] ?? '*'));
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Validasi request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die(json_encode([
        'success' => false,
        'message' => 'Method not allowed',
        'timestamp' => time()
    ]));
}

// Validasi AJAX request
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    http_response_code(403);
    die(json_encode([
        'success' => false,
        'message' => 'Forbidden - Only AJAX requests are allowed',
        'timestamp' => time()
    ]));
}

// Validasi CSRF Token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    http_response_code(403);
    die(json_encode([
        'success' => false,
        'message' => 'CSRF token invalid or expired',
        'timestamp' => time()
    ]));
}

// Validasi action
if (!isset($_POST['action']) || $_POST['action'] !== 'tambah_stok') {
    http_response_code(400);
    die(json_encode([
        'success' => false,
        'message' => 'Invalid action',
        'timestamp' => time()
    ]));
}

try {
    // Validasi input
    $required_fields = ['produk_id', 'jumlah', 'jenis'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field])) {
            throw new Exception("Field $field is required");
        }
    }

    $produk_id = (int)$_POST['produk_id'];
    $jumlah = (int)$_POST['jumlah'];
    $jenis = $_POST['jenis'];
    $keterangan = $_POST['keterangan'] ?? '';
    $admin_id = $_SESSION['user_id'] ?? 0;

    // Validasi nilai
    if ($jumlah <= 0) {
        throw new Exception("Jumlah harus lebih dari 0");
    }

    if (!in_array($jenis, ['masuk', 'keluar'])) {
        throw new Exception("Jenis stok tidak valid");
    }

    // Mulai transaction
    $pdo->beginTransaction();

    // Dapatkan stok saat ini
    $stmt = $pdo->prepare("SELECT stok FROM products WHERE id = ?");
    $stmt->execute([$produk_id]);
    $current_stock = $stmt->fetchColumn();

    if ($current_stock === false) {
        throw new Exception("Produk tidak ditemukan");
    }

    // Validasi stok keluar tidak melebihi stok tersedia
    if ($jenis === 'keluar' && $jumlah > $current_stock) {
        throw new Exception("Jumlah stok keluar melebihi stok tersedia (Stok tersedia: $current_stock)");
    }

    // Insert ke log stok
    $stmt = $pdo->prepare("INSERT INTO stok_log 
                          (produk_id, jumlah, jenis, keterangan, admin_id, stok_sebelum) 
                          VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $produk_id,
        $jumlah,
        $jenis,
        $keterangan,
        $admin_id,
        $current_stock
    ]);

    // Update stok produk
    $operator = $jenis === 'masuk' ? '+' : '-';
    $stmt = $pdo->prepare("UPDATE products SET stok = stok $operator ? WHERE id = ?");
    $stmt->execute([$jumlah, $produk_id]);

    // Dapatkan stok setelah update
    $stmt = $pdo->prepare("SELECT stok FROM products WHERE id = ?");
    $stmt->execute([$produk_id]);
    $new_stock = $stmt->fetchColumn();

    // Update log dengan stok setelah perubahan
    $stmt = $pdo->prepare("UPDATE stok_log SET stok_sesudah = ? WHERE id = LAST_INSERT_ID()");
    $stmt->execute([$new_stock]);

    $pdo->commit();

    // Response sukses
    echo json_encode([
        'success' => true,
        'message' => 'Stok berhasil diperbarui',
        'data' => [
            'produk_id' => $produk_id,
            'stok_sebelum' => $current_stock,
            'stok_sesudah' => $new_stock,
            'perubahan' => ($jenis === 'masuk' ? '+' : '-') . $jumlah
        ],
        'timestamp' => time()
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("PDO Error [update_stok.php]: " . $e->getMessage() . "\n" . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage(),
        'error_code' => $e->getCode(),
        'timestamp' => time()
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'timestamp' => time()
    ]);
}