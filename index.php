<?php
$page_title = 'Dashboard';
require_once 'includes/header.php';
require_once 'config/database.php';

// Get dashboard statistics
try {
    // Total products
    $stmt = $conn->query("SELECT COUNT(*) as total FROM products");
    $total_products = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Low stock items
    $stmt = $conn->query("SELECT COUNT(*) as total FROM products WHERE quantity <= reorder_level");
    $low_stock = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Total orders today
    $stmt = $conn->query("SELECT COUNT(*) as total FROM sales_orders WHERE DATE(order_date) = CURDATE()");
    $today_orders = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Total sales today
    $stmt = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales_orders WHERE DATE(order_date) = CURDATE()");
    $today_sales = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Recent orders
    $stmt = $conn->query("
        SELECT so.*, COUNT(soi.id) as items_count 
        FROM sales_orders so 
        LEFT JOIN sales_order_items soi ON so.id = soi.sales_order_id 
        GROUP BY so.id 
        ORDER BY so.created_at DESC 
        LIMIT 5
    ");
    $recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Low stock items
    $stmt = $conn->query("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.quantity <= p.reorder_level 
        ORDER BY p.quantity ASC 
        LIMIT 5
    ");
    $low_stock_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $error_message = "Error loading dashboard data";
}
?>

<div class="dashboard-stats">
    <div class="stat-card">
        <h3>Total Products</h3>
        <p class="stat-number"><?php echo number_format($total_products); ?></p>
    </div>
    <div class="stat-card">
        <h3>Low Stock Items</h3>
        <p class="stat-number"><?php echo number_format($low_stock); ?></p>
    </div>
    <div class="stat-card">
        <h3>Today's Orders</h3>
        <p class="stat-number"><?php echo number_format($today_orders); ?></p>
    </div>
    <div class="stat-card">
        <h3>Today's Sales</h3>
        <p class="stat-number">$<?php echo number_format($today_sales, 2); ?></p>
    </div>
</div>

<div class="dashboard-grid">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Recent Orders</h2>
            <a href="orders.php" class="btn btn-link">View All</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_orders as $order): ?>
                    <tr>
                        <td>#<?php echo $order['id']; ?></td>
                        <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                        <td><?php echo $order['items_count']; ?></td>
                        <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                        <td><span class="status-badge status-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></td>
                        <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Low Stock Items</h2>
            <a href="inventory.php" class="btn btn-link">View All</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Current Stock</th>
                        <th>Reorder Level</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($low_stock_items as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                        <td><?php echo htmlspecialchars($item['category_name']); ?></td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td><?php echo $item['reorder_level']; ?></td>
                        <td>
                            <?php if ($item['quantity'] == 0): ?>
                                <span class="status-badge status-danger">Out of Stock</span>
                            <?php else: ?>
                                <span class="status-badge status-warning">Low Stock</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Add any JavaScript for dynamic updates here
document.addEventListener('DOMContentLoaded', function() {
    // Refresh dashboard data every 5 minutes
    setInterval(function() {
        fetch('ajax/dashboard_stats.php')
            .then(response => response.json())
            .then(data => {
                // Update statistics
                document.querySelector('.stat-card:nth-child(1) .stat-number').textContent = data.total_products;
                document.querySelector('.stat-card:nth-child(2) .stat-number').textContent = data.low_stock;
                document.querySelector('.stat-card:nth-child(3) .stat-number').textContent = data.today_orders;
                document.querySelector('.stat-card:nth-child(4) .stat-number').textContent = '$' + data.today_sales;
            })
            .catch(error => console.error('Error updating dashboard:', error));
    }, 300000); // 5 minutes
});
</script>

<?php require_once 'includes/footer.php'; ?> 