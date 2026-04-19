<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

// Ensure user is logged in
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

try {
    // Get dashboard statistics
    $stats = [];

    // Total products
    $stmt = $conn->query("SELECT COUNT(*) as total FROM products");
    $stats['total_products'] = number_format($stmt->fetch(PDO::FETCH_ASSOC)['total']);

    // Low stock items
    $stmt = $conn->query("SELECT COUNT(*) as total FROM products WHERE quantity <= reorder_level");
    $stats['low_stock'] = number_format($stmt->fetch(PDO::FETCH_ASSOC)['total']);

    // Total orders today
    $stmt = $conn->query("SELECT COUNT(*) as total FROM sales_orders WHERE DATE(order_date) = CURDATE()");
    $stats['today_orders'] = number_format($stmt->fetch(PDO::FETCH_ASSOC)['total']);

    // Total sales today
    $stmt = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales_orders WHERE DATE(order_date) = CURDATE()");
    $stats['today_sales'] = number_format($stmt->fetch(PDO::FETCH_ASSOC)['total'], 2);

    // Send response
    header('Content-Type: application/json');
    echo json_encode($stats);

} catch(PDOException $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
} 