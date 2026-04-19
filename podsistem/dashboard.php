<?php
// 1. Error Handling dan Session Management
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    error_log("[Error] $errstr in $errfile on line $errline");
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        http_response_code(500);
        die(json_encode(['error' => 'System error occurred']));
    }
    die('A system error occurred. Please try again.');
});

session_start();

// 2. Validasi Session dengan CSRF Protection
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        http_response_code(401);
        die(json_encode(['redirect' => 'login.php']));
    } else {
        header("Location: login.php");
    }
    exit();
}

// 3. Update last active time dan CSRF Token
$_SESSION['last_active'] = time();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 4. Koneksi Database dengan Error Handling
require_once 'config/db.php';
$database = new Database();
$db = $database->connect();

// 5. Audit Log
function logActivity($userId, $action) {
    global $db;
    try {
        $stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, ip_address, user_agent) 
                             VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $userId,
            $action,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    } catch (PDOException $e) {
        error_log("Audit log error: " . $e->getMessage());
    }
}

logActivity($_SESSION['user_id'], 'Accessed admin dashboard');

// 6. Query Data dengan Optimasi dan Pagination
try {
    // Statistik Utama
    $statsQuery = "SELECT 
        (SELECT COUNT(*) FROM users WHERE role = 'seller' AND is_approved = 1) as total_seller,
        (SELECT COUNT(*) FROM orders) as total_orders,
        (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'completed') as total_income,
        (SELECT COALESCE(SUM(amount), 0) FROM topups WHERE status = 'approved') as total_topup,
        (SELECT COALESCE(SUM(quantity), 0) FROM inventory) as total_stock,
        (SELECT COUNT(*) FROM orders WHERE status = 'processing') as pending_orders";
    
    $stats = $db->query($statsQuery)->fetch();

    // Seller baru yang perlu diapprove
    $newSellersQuery = "SELECT user_id, username, email, created_at 
                       FROM users 
                       WHERE role = 'seller' AND is_approved = 0 
                       ORDER BY created_at DESC LIMIT 5";
    $new_sellers = $db->query($newSellersQuery)->fetchAll();

    // Order terbaru dengan pagination
    $page = $_GET['page'] ?? 1;
    $perPage = 5;
    $offset = ($page - 1) * $perPage;

    $ordersQuery = "SELECT o.order_id, o.total_amount, o.status, o.created_at, u.username 
                   FROM orders o
                   JOIN users u ON o.seller_id = u.user_id
                   ORDER BY o.created_at DESC 
                   LIMIT :offset, :perPage";
    
    $stmt = $db->prepare($ordersQuery);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $recent_orders = $stmt->fetchAll();

    // Hitung total halaman
    $totalOrders = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $totalPages = ceil($totalOrders / $perPage);

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');
        die(json_encode(['success' => false, 'message' => 'Database error']));
    }
    die("Database error");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - POD System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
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
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: var(--bg-dark);
            color: var(--text-light);
            line-height: 1.6;
            overflow-x: hidden;
        }
        
        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            height: 100vh;
            background: var(--bg-darker);
            padding: 1.5rem;
            transition: all 0.3s ease;
            z-index: 1000;
            overflow-y: auto;
        }
        
        .sidebar-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .logo {
            color: var(--primary);
            font-size: 1.5rem;
            font-weight: bold;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .logo i {
            font-size: 1.8rem;
        }
        
        .close-sidebar {
            background: none;
            border: none;
            color: var(--text-muted);
            font-size: 1.5rem;
            cursor: pointer;
            display: none;
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin-bottom: 0.5rem;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 1rem;
            color: var(--text-light);
            text-decoration: none;
            padding: 0.8rem 1rem;
            border-radius: var(--border-radius);
            transition: all 0.3s ease;
        }
        
        .sidebar-menu a:hover, 
        .sidebar-menu a.active {
            background: var(--primary);
            color: var(--bg-dark);
        }
        
        .sidebar-menu a i {
            width: 20px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 250px;
            padding: 2rem;
            transition: margin-left 0.3s ease;
            min-height: 100vh;
            position: relative;
            z-index: 100;
            background: var(--bg-dark);
        }
        
        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .toggle-sidebar {
            background: none;
            border: none;
            color: var(--text-light);
            font-size: 1.5rem;
            cursor: pointer;
            display: none;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary);
            background-color: var(--primary-dark);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
        
        .user-info {
            display: flex;
            flex-direction: column;
        }
        
        .user-name {
            font-weight: bold;
        }
        
        .user-role {
            font-size: 0.8rem;
            color: var(--primary);
            text-transform: capitalize;
        }
        
        /* Cards */
        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .card {
            background: var(--bg-card);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            position: relative;
            z-index: 10;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0,0,0,0.2);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .card-title {
            font-size: 1rem;
            color: var(--text-muted);
        }
        
        .card-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }
        
        .card-icon.primary {
            background: rgba(0, 184, 148, 0.2);
            color: var(--primary);
        }
        
        .card-icon.secondary {
            background: rgba(108, 92, 231, 0.2);
            color: var(--secondary);
        }
        
        .card-icon.warning {
            background: rgba(253, 203, 110, 0.2);
            color: var(--warning);
        }
        
        .card-icon.danger {
            background: rgba(255, 118, 117, 0.2);
            color: var(--error);
        }
        
        .card-body h3 {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }
        
        .card-body p {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .card-footer {
            margin-top: 1rem;
            font-size: 0.8rem;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        /* Tables */
        .tables {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .table-container {
            background: var(--bg-card);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            position: relative;
            z-index: 10;
            overflow-x: auto;
        }
        
        .table-title {
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-light);
        }
        
        .table-title i {
            color: var(--primary);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 0.8rem;
            text-align: left;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        th {
            color: var(--text-muted);
            font-weight: normal;
            font-size: 0.9rem;
        }
        
        tbody tr:last-child td {
            border-bottom: none;
        }
        
        .badge {
            padding: 0.3rem 0.6rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            display: inline-block;
        }
        
        .badge.success {
            background: rgba(0, 184, 148, 0.2);
            color: var(--success);
        }
        
        .badge.warning {
            background: rgba(253, 203, 110, 0.2);
            color: var(--warning);
        }
        
        .badge.danger {
            background: rgba(255, 118, 117, 0.2);
            color: var(--error);
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 1rem;
            gap: 0.5rem;
        }
        
        .pagination a, .pagination span {
            padding: 0.5rem 1rem;
            background: var(--bg-card);
            border-radius: var(--border-radius);
            color: var(--text-light);
            text-decoration: none;
        }
        
        .pagination a:hover {
            background: var(--primary);
            color: var(--bg-dark);
        }
        
        .pagination .current {
            background: var(--primary);
            color: var(--bg-dark);
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                left: -250px;
            }
            
            .sidebar.active {
                left: 0;
                box-shadow: 2px 0 10px rgba(0,0,0,0.3);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .toggle-sidebar, .close-sidebar {
                display: block;
            }
            
            .sidebar.active ~ .main-content {
                margin-left: 250px;
                position: relative;
            }
        }
        
        @media (max-width: 768px) {
            .cards {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        @media (max-width: 576px) {
            .cards {
                grid-template-columns: 1fr;
            }
            
            .tables {
                grid-template-columns: 1fr;
            }
            
            .main-content {
                padding: 1.5rem 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="dashboard.php" class="logo">
                <i class="fas fa-store"></i> <span>POD System</span>
            </a>
            <button class="close-sidebar" id="closeSidebar">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <ul class="sidebar-menu">
            <li><a href="#" class="active" onclick="loadContent('dashboard'); return false;"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="#" onclick="loadContent('manage_products'); return false;"><i class="fas fa-boxes"></i> Kelola Produk</a></li>
            <li><a href="#" onclick="loadContent('manage_orders'); return false;"><i class="fas fa-shopping-cart"></i> Kelola Order</a></li>
            <li><a href="#" onclick="loadContent('manage_sellers'); return false;"><i class="fas fa-users"></i> Kelola Seller</a></li>
            <li><a href="#" onclick="loadContent('manage_topups'); return false;"><i class="fas fa-wallet"></i> Kelola Topup</a></li>
            <li><a href="#" onclick="loadContent('inventory'); return false;"><i class="fas fa-warehouse"></i> Inventory</a></li>
            <li><a href="#" onclick="loadContent('reports'); return false;"><i class="fas fa-chart-bar"></i> Laporan</a></li>
            <li><a href="login.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Header -->
        <div class="header">
            <button class="toggle-sidebar" id="toggleSidebar">
                <i class="fas fa-bars"></i>
            </button>
            
            <div class="user-profile">
                <div class="user-avatar">
                    <?= strtoupper(substr(htmlspecialchars($_SESSION['username']), 0, 1)) ?>
                </div>
                <div class="user-info">
                    <span class="user-name">Hi, <?= htmlspecialchars($_SESSION['username']) ?>!</span>
                    <span class="user-role">Admin</span>
                </div>
            </div>
        </div>
        
        <!-- Dashboard Content -->
        <div id="contentContainer">
            <!-- Greeting -->
            <div class="greeting">
                <h2>Selamat datang di Dashboard Admin POD System</h2>
            </div>
            
            <!-- Cards -->
            <div class="cards">
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">Total Seller</span>
                        <div class="card-icon primary">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="card-body">
                        <h3><?= number_format($stats['total_seller'], 0, ',', '.') ?></h3>
                        <p><?= count($new_sellers) ?> seller baru menunggu approval</p>
                    </div>
                    <div class="card-footer">
                        <i class="fas fa-calendar"></i> Update terakhir: Hari ini
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">Total Order</span>
                        <div class="card-icon secondary">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                    </div>
                    <div class="card-body">
                        <h3><?= number_format($stats['total_orders'], 0, ',', '.') ?></h3>
                        <p><?= $stats['pending_orders'] ?> order dalam proses</p>
                    </div>
                    <div class="card-footer">
                        <i class="fas fa-calendar"></i> Update terakhir: Hari ini
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">Total Pendapatan</span>
                        <div class="card-icon warning">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                    </div>
                    <div class="card-body">
                        <h3>Rp<?= number_format($stats['total_income'], 0, ',', '.') ?></h3>
                        <p>Total topup: Rp<?= number_format($stats['total_topup'], 0, ',', '.') ?></p>
                    </div>
                    <div class="card-footer">
                        <i class="fas fa-calendar"></i> Update terakhir: Hari ini
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">Total Stok</span>
                        <div class="card-icon danger">
                            <i class="fas fa-boxes"></i>
                        </div>
                    </div>
                    <div class="card-body">
                        <h3><?= number_format($stats['total_stock'], 0, ',', '.') ?> pcs</h3>
                        <p>Stok tersedia</p>
                    </div>
                    <div class="card-footer">
                        <i class="fas fa-calendar"></i> Update terakhir: Hari ini
                    </div>
                </div>
            </div>
            
            <!-- Tables -->
            <div class="tables">
                <div class="table-container">
                    <h3 class="table-title"><i class="fas fa-user-plus"></i> Seller Baru</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Tanggal Daftar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($new_sellers)): ?>
                                <?php foreach ($new_sellers as $seller): ?>
                                <tr>
                                    <td><?= htmlspecialchars($seller['username']) ?></td>
                                    <td><?= htmlspecialchars($seller['email']) ?></td>
                                    <td><?= date('d M Y', strtotime($seller['created_at'])) ?></td>
                                    <td>
                                        <button class="btn-approve" data-id="<?= $seller['user_id'] ?>">Approve</button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4">Tidak ada seller baru yang perlu diapprove</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="table-container">
                    <h3 class="table-title"><i class="fas fa-history"></i> Order Terbaru</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>ID Order</th>
                                <th>Seller</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recent_orders)): ?>
                                <?php foreach ($recent_orders as $order): ?>
                                <tr>
                                    <td>#<?= htmlspecialchars($order['order_id']) ?></td>
                                    <td><?= htmlspecialchars($order['username']) ?></td>
                                    <td>Rp<?= number_format($order['total_amount'], 0, ',', '.') ?></td>
                                    <td>
                                        <span class="badge <?= 
                                            $order['status'] == 'completed' ? 'success' : 
                                            ($order['status'] == 'processing' ? 'warning' : 'danger') 
                                        ?>">
                                            <?= ucfirst($order['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d M Y', strtotime($order['created_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5">Belum ada order</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page-1 ?>">Previous</a>
                        <?php endif; ?>
                        
                        <span class="current">Page <?= $page ?> of <?= $totalPages ?></span>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?= $page+1 ?>">Next</a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    
    <script>
        // Load Content Function
        function loadContent(contentName) {
            const contentContainer = document.getElementById('contentContainer');
            
            // Show loading state
            contentContainer.innerHTML = `
                <div style="text-align: center; padding: 2rem;">
                    <div class="loading-spinner" style="
                        border: 4px solid rgba(255, 255, 255, 0.1);
                        border-radius: 50%;
                        border-top: 4px solid var(--primary);
                        width: 40px;
                        height: 40px;
                        animation: spin 1s linear infinite;
                        margin: 0 auto 1rem;
                    "></div>
                    <p>Memuat ${contentName.replace('_', ' ')}...</p>
                </div>
            `;
            
           fetch(`menu/${contentName}_content.php?t=${Date.now()}`, {
                credentials: 'include',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': '<?= $_SESSION['csrf_token'] ?>',
                    'Cache-Control': 'no-cache'
                },
                cache: 'no-store'
            })
            .then(response => {
                if (response.status === 401 || response.status === 403) {
                    window.location.href = 'login.php';
                    return;
                }
                return response.text();
            })
            .then(html => {
                contentContainer.innerHTML = html;
                updateActiveMenu(contentName);
            })
            .catch(error => {
                console.error('Error:', error);
                contentContainer.innerHTML = `
                    <div class="alert" style="
                        background: rgba(255, 118, 117, 0.2);
                        color: var(--error);
                        padding: 1rem;
                        border-radius: var(--border-radius);
                        border-left: 4px solid var(--error);
                    ">
                        <h3>Gagal memuat konten</h3>
                        <p>${error.message}</p>
                        <button onclick="loadContent('${contentName}')" style="
                            background: var(--primary);
                            color: var(--bg-dark);
                            border: none;
                            padding: 0.5rem 1rem;
                            border-radius: var(--border-radius);
                            margin-top: 1rem;
                            cursor: pointer;
                        ">Coba Lagi</button>
                    </div>
                `;
            });
        }
        
        // Update active menu
        function updateActiveMenu(contentName) {
            document.querySelectorAll('.sidebar-menu a').forEach(link => {
                link.classList.remove('active');
                if (link.getAttribute('onclick')?.includes(contentName)) {
                    link.classList.add('active');
                }
            });
        }
        
        // Approve seller
        // Ganti fungsi approve seller dengan ini
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('btn-approve')) {
        const userId = e.target.getAttribute('data-id');
        const btn = e.target;
        
        if (confirm('Approve seller ini?')) {
            btn.disabled = true;
            btn.textContent = 'Processing...';
            
            fetch('approve_seller.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': '<?= $_SESSION['csrf_token'] ?>'
                },
                body: JSON.stringify({ 
                    user_id: userId,
                    csrf_token: '<?= $_SESSION['csrf_token'] ?>'
                })
            })
            .then(async response => {
                // Cek status response terlebih dahulu
                if (!response.ok) {
                    const text = await response.text();
                    throw new Error(text || 'Request failed');
                }
                
                // Cek content type
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    throw new TypeError("Server returned non-JSON response");
                }
                
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Hapus baris dari tabel
                    const row = btn.closest('tr');
                    row.style.opacity = '0';
                    setTimeout(() => {
                        row.remove();
                        
                        // Update counter
                        const counter = document.querySelector('.card-body h3');
                        counter.textContent = (parseInt(counter.textContent.replace(/\D/g,'')) + 1).toLocaleString();
                        
                        // Update pending count
                        const pendingText = document.querySelector('.card-body p');
                        const currentPending = parseInt(pendingText.textContent);
                        pendingText.textContent = (currentPending - 1) + ' seller baru menunggu approval';
                    }, 300);
                    
                    showToast('Seller berhasil diapprove', 'success');
                } else {
                    throw new Error(data.message || 'Gagal approve seller');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast(error.message || 'Terjadi kesalahan', 'error');
            })
            .finally(() => {
                btn.disabled = false;
                btn.textContent = 'Approve';
            });
        }
    }
});

// Fungsi untuk menampilkan toast notification
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.style.position = 'fixed';
    toast.style.bottom = '20px';
    toast.style.right = '20px';
    toast.style.padding = '15px 20px';
    toast.style.borderRadius = 'var(--border-radius)';
    toast.style.color = 'white';
    toast.style.zIndex = '1000';
    toast.style.transition = 'all 0.3s ease';
    
    // Set warna berdasarkan type
    if (type === 'success') {
        toast.style.backgroundColor = 'var(--success)';
    } else if (type === 'error') {
        toast.style.backgroundColor = 'var(--error)';
    } else {
        toast.style.backgroundColor = 'var(--info)';
    }
    
    toast.textContent = message;
    document.body.appendChild(toast);
    
    // Hilangkan toast setelah 3 detik
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => {
            document.body.removeChild(toast);
        }, 300);
    }, 3000);
}
        
        // Toggle sidebar
        document.getElementById('toggleSidebar').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });
        
        // Close sidebar
        document.getElementById('closeSidebar').addEventListener('click', function() {
            document.getElementById('sidebar').classList.remove('active');
        });
        
        // Close sidebar when clicking outside (mobile)
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.getElementById('toggleSidebar');
            
            if (window.innerWidth <= 992 && 
                !sidebar.contains(e.target) && 
                e.target !== toggleBtn) {
                sidebar.classList.remove('active');
            }
        });
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 992) {
                document.getElementById('sidebar').classList.remove('active');
            }
        });
    </script>
</body>
</html>