<?php
session_start();

// Redirect jika bukan admin
if (!isset($_SESSION['user_type'])) {
    header("Location: login.php");
    exit();
} elseif ($_SESSION['user_type'] !== 'admin') {
    header("Location: unauthorized.php");
    exit();
}

// Koneksi database
require_once __DIR__ . '/../config/db.php';

// Query data reseller dengan informasi lebih lengkap
try {
    // Data reseller dengan detail pesanan
    $resellers = $pdo->query("
        SELECT 
            u.id, 
            u.username, 
            u.email,
            COUNT(o.id) as total_orders,
            SUM(CASE WHEN o.is_dropship = 1 THEN 1 ELSE 0 END) as dropship_orders,
            SUM(CASE WHEN o.is_dropship = 0 THEN 1 ELSE 0 END) as regular_orders,
            SUM(o.total_amount) as total_spent,
            MAX(o.order_date) as last_order_date
        FROM users u
        LEFT JOIN orders o ON u.id = o.user_id
        WHERE u.user_type = 'reseller'
        GROUP BY u.id
        ORDER BY last_order_date DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Data pesanan reseller dengan detail produk
    $orders = $pdo->query("
        SELECT 
            o.id, 
            o.order_date, 
            o.total_amount, 
            o.status, 
            o.is_dropship,
            u.username,
            u.email,
            COUNT(oi.id) as item_count,
            GROUP_CONCAT(p.nama SEPARATOR ', ') as products
        FROM orders o
        JOIN users u ON o.user_id = u.id
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE u.user_type = 'reseller'
        GROUP BY o.id
        ORDER BY o.order_date DESC
        LIMIT 50
    ")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error mengambil data: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Reseller - ResellerPOD</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #00b894;
            --primary-dark: #00997b;
            --secondary: #6c5ce7;
            --secondary-dark: #5649c0;
            --bg-dark: #0f0f0f;
            --bg-darker: #1a1a1a;
            --bg-card: #1c1c1c;
            --text-light: #ffffff;
            --text-muted: #cccccc;
            --border-radius: 8px;
            --error: #ff7675;
            --success: #00b894;
            --warning: #fdcb6e;
            --info: #0984e3;
        }
        
        body {
            background: var(--bg-dark);
            color: var(--text-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }
        
        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 240px;
            height: 100vh;
            background: linear-gradient(180deg, var(--bg-darker), #1f1f1f);
            padding: 1.5rem 1rem;
            border-right: 1px solid #333;
            display: flex;
            flex-direction: column;
            z-index: 1000;
        }
        
        .sidebar-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .sidebar-header .logo {
            font-size: 1.4rem;
            font-weight: bold;
            color: var(--primary);
            text-decoration: none;
        }
        
        .sidebar-header .logo i {
            margin-right: 0.5rem;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
            flex-grow: 1;
        }
        
        .sidebar-menu li {
            margin-bottom: 1rem;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            color: var(--text-light);
            text-decoration: none;
            font-size: 1rem;
            padding: 0.6rem 1rem;
            border-radius: var(--border-radius);
            transition: background 0.2s ease;
        }
        
        .sidebar-menu a i {
            margin-right: 0.75rem;
            width: 20px;
            text-align: center;
        }
        
        .sidebar-menu a:hover {
            background: rgba(0, 184, 148, 0.15);
            color: var(--primary);
        }
        
        .sidebar-menu a.active {
            background: var(--primary);
            color: var(--bg-dark);
            font-weight: bold;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 250px;
            padding: 1.5rem;
            transition: all 0.3s;
        }
        
        /* Card Styles */
        .card {
            background: var(--bg-card);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #333;
        }
        
        .card-title {
            color: var(--primary);
            font-size: 1.2rem;
            font-weight: bold;
        }
        
        /* Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        
        th, td {
            padding: 0.8rem;
            text-align: left;
            border-bottom: 1px solid #333;
        }
        
        th {
            color: var(--text-muted);
            font-weight: normal;
        }
        
        /* Badge Styles */
        .badge {
            padding: 0.3rem 0.6rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            display: inline-block;
        }
        
        .badge-primary {
            background: rgba(0, 184, 148, 0.2);
            color: var(--primary);
        }
        
        .badge-secondary {
            background: rgba(108, 92, 231, 0.2);
            color: var(--secondary);
        }
        
        .badge-warning {
            background: rgba(253, 203, 110, 0.2);
            color: var(--warning);
        }
        
        .badge-success {
            background: rgba(0, 184, 148, 0.2);
            color: var(--success);
        }
        
        /* Button Styles */
        .action-btn {
            padding: 0.3rem 0.6rem;
            border-radius: var(--border-radius);
            border: none;
            cursor: pointer;
            margin-right: 0.3rem;
            font-size: 0.8rem;
        }
        
        .btn-primary {
            background: var(--primary);
            color: var(--bg-dark);
            transition: all 0.2s;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        
        .btn-secondary {
            background: var(--secondary);
            color: var(--bg-dark);
            transition: all 0.2s;
        }
        
        .btn-secondary:hover {
            background: var(--secondary-dark);
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .sidebar {
                left: -250px;
            }
            
            .sidebar.active {
                left: 0;
            }
            
            .main-content {
                margin-left: 0;
            }
        }
        
        /* Additional Styles */
        small {
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        
        select.action-btn {
            background: var(--bg-card);
            color: var(--text-light);
            border: 1px solid #333;
            padding: 0.3rem 0.6rem;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <a href="dashboard.php" class="logo">
                <i class="fas fa-store"></i> <span>Admin Reseller</span>
            </a>
        </div>
        
        <ul class="sidebar-menu">
            <li><a href="http://localhost/sk/skadmin/dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="kelola_reseller.php" class="active"><i class="fas fa-users"></i> Kelola Reseller</a></li>
            <li><a href="produk.php"><i class="fas fa-box"></i> Produk</a></li>
            <li><a href="pesanan.php"><i class="fas fa-shopping-cart"></i> Pesanan</a></li>
            <li><a href="laporan.php"><i class="fas fa-chart-bar"></i> Laporan</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title"><i class="fas fa-users"></i> Daftar Reseller</h2>
                <button class="btn-primary" onclick="window.location.href='tambah_reseller.php'">
                    <i class="fas fa-plus"></i> Tambah Reseller
                </button>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Nama Reseller</th>
                        <th>Email</th>
                        <th>Total Pesanan</th>
                        <th>Dropship</th>
                        <th>Regular</th>
                        <th>Total Belanja</th>
                        <th>Terakhir Order</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resellers as $reseller): ?>
                    <tr>
                        <td><?= htmlspecialchars($reseller['username']) ?></td>
                        <td><?= htmlspecialchars($reseller['email']) ?></td>
                        <td><?= $reseller['total_orders'] ?></td>
                        <td><?= $reseller['dropship_orders'] ?></td>
                        <td><?= $reseller['regular_orders'] ?></td>
                        <td>Rp<?= number_format($reseller['total_spent'], 0, ',', '.') ?></td>
                        <td><?= $reseller['last_order_date'] ? date('d M Y', strtotime($reseller['last_order_date'])) : '-' ?></td>
                        <td>
                            <button class="btn-primary" onclick="window.location.href='detail_reseller.php?id=<?= $reseller['id'] ?>'">
                                <i class="fas fa-eye"></i> Detail
                            </button>
                            <button class="btn-secondary" onclick="window.location.href='edit_reseller.php?id=<?= $reseller['id'] ?>'">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h2 class="card-title"><i class="fas fa-shopping-cart"></i> Pesanan Reseller</h2>
                <div>
                    <select id="filterStatus" class="action-btn">
                        <option value="">Semua Status</option>
                        <option value="pending">Pending</option>
                        <option value="processing">Processing</option>
                        <option value="shipped">Shipped</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>ID Pesanan</th>
                        <th>Reseller</th>
                        <th>Tanggal</th>
                        <th>Produk</th>
                        <th>Jumlah Item</th>
                        <th>Total</th>
                        <th>Tipe</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>#<?= $order['id'] ?></td>
                        <td>
                            <?= htmlspecialchars($order['username']) ?><br>
                            <small><?= htmlspecialchars($order['email']) ?></small>
                        </td>
                        <td><?= date('d M Y', strtotime($order['order_date'])) ?></td>
                        <td><?= htmlspecialchars($order['products']) ?></td>
                        <td><?= $order['item_count'] ?></td>
                        <td>Rp<?= number_format($order['total_amount'], 0, ',', '.') ?></td>
                        <td>
                            <?= $order['is_dropship'] ? 
                                '<span class="badge badge-secondary">Dropship</span>' : 
                                '<span class="badge badge-primary">Reseller</span>' ?>
                        </td>
                        <td>
                            <?php 
                            $status_class = [
                                'pending' => 'badge-warning',
                                'processing' => 'badge-primary',
                                'shipped' => 'badge-secondary',
                                'completed' => 'badge-success'
                            ];
                            ?>
                            <span class="badge <?= $status_class[$order['status']] ?? 'badge-warning' ?>">
                                <?= ucfirst($order['status']) ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn-primary" onclick="window.location.href='detail_pesanan.php?id=<?= $order['id'] ?>'">
                                <i class="fas fa-eye"></i> Detail
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Filter status pesanan
        document.getElementById('filterStatus').addEventListener('change', function() {
            const status = this.value;
            const rows = document.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const rowStatus = row.querySelector('td:nth-child(8) span').textContent.toLowerCase();
                if (!status || rowStatus === status.toLowerCase()) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
        
        // Toggle sidebar untuk mobile
        document.addEventListener('DOMContentLoaded', function() {
            const toggleBtn = document.createElement('button');
            toggleBtn.id = 'toggleSidebar';
            toggleBtn.className = 'mobile-toggle';
            toggleBtn.innerHTML = '<i class="fas fa-bars"></i>';
            document.body.prepend(toggleBtn);
            
            toggleBtn.addEventListener('click', function() {
                document.querySelector('.sidebar').classList.toggle('active');
            });
        });
    </script>
</body>
</html>