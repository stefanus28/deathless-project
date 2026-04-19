<?php
// Pastikan tidak ada output sebelum header
header('Content-Type: application/json');

// Aktifkan error reporting untuk development (nonaktifkan di production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/approve_seller_errors.log');

// Mulai session dan include dependencies
require_once __DIR__ . '/../config/db.php';
session_start();

try {
    // Validasi HTTP method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        throw new Exception('Method Not Allowed');
    }

    // Validasi session dan role admin
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        throw new Exception('Unauthorized - Please login');
    }

    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        throw new Exception('Forbidden - Admin access required');
    }

    // Validasi CSRF token jika diperlukan
    if (empty($_SERVER['HTTP_X_CSRF_TOKEN']) || $_SERVER['HTTP_X_CSRF_TOKEN'] !== $_SESSION['csrf_token']) {
        http_response_code(403);
        throw new Exception('Invalid CSRF token');
    }

    // Ambil dan validasi input
    $jsonInput = file_get_contents('php://input');
    if (empty($jsonInput)) {
        http_response_code(400);
        throw new Exception('Empty request body');
    }

    $data = json_decode($jsonInput, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        throw new Exception('Invalid JSON format');
    }

    $userId = filter_var($data['user_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$userId || $userId <= 0) {
        http_response_code(400);
        throw new Exception('Invalid User ID');
    }

    // Koneksi database
    $db = new Database();
    $conn = $db->connect();

    // Mulai transaksi
    $conn->beginTransaction();

    try {
        // 1. Update status approval di tabel users
        $stmt = $conn->prepare("UPDATE users 
                               SET is_approved = 1 
                               WHERE user_id = :user_id 
                               AND role = 'seller'");
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() === 0) {
            throw new Exception('User not found or not a seller');
        }

        // 2. Update status di tabel seller_details
        $stmt = $conn->prepare("UPDATE seller_details 
                               SET status = 'active' 
                               WHERE seller_id = :seller_id");
        $stmt->bindParam(':seller_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() === 0) {
            throw new Exception('Seller details not found');
        }

        // 3. Kirim notifikasi ke seller
        $notificationTitle = 'Akun Disetujui';
        $notificationMessage = 'Akun seller Anda telah disetujui admin. Sekarang Anda bisa mulai berjualan.';
        
        $stmt = $conn->prepare("INSERT INTO notifications 
                               (user_id, title, message, is_read, created_at) 
                               VALUES 
                               (:user_id, :title, :message, 0, NOW())");
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':title', $notificationTitle, PDO::PARAM_STR);
        $stmt->bindParam(':message', $notificationMessage, PDO::PARAM_STR);
        $stmt->execute();

        // 4. Catat aktivitas di log
        $action = "Approved seller account (User ID: $userId)";
        $stmt = $conn->prepare("INSERT INTO activity_logs 
                               (user_id, activity_type, description, ip_address, user_agent, created_at) 
                               VALUES 
                               (:admin_id, 'seller_approval', :action, :ip, :agent, NOW())");
        $stmt->bindParam(':admin_id', $_SESSION['user_id'], PDO::PARAM_INT);
        $stmt->bindParam(':action', $action, PDO::PARAM_STR);
        $stmt->bindParam(':ip', $_SERVER['REMOTE_ADDR'], PDO::PARAM_STR);
        $stmt->bindParam(':agent', $_SERVER['HTTP_USER_AGENT'] ?? '', PDO::PARAM_STR);
        $stmt->execute();

        // Commit transaksi
        $conn->commit();

        // Response sukses
        echo json_encode([
            'success' => true,
            'message' => 'Seller berhasil diapprove',
            'user_id' => $userId,
            'timestamp' => date('Y-m-d H:i:s')
        ]);

    } catch (Exception $e) {
        $conn->rollBack();
        throw $e;
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error',
        'error' => $e->getMessage(),
        'code' => $e->getCode()
    ]);
    error_log("PDOException: " . $e->getMessage());

} catch (Exception $e) {
    $statusCode = http_response_code();
    if ($statusCode === 200) {
        http_response_code(500);
    }
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'code' => $e->getCode()
    ]);
    error_log("Exception: " . $e->getMessage());

} finally {
    // Pastikan tidak ada output setelah ini
    exit();
}
