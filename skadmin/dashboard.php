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
if (!isset($_SESSION['user_type'])) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        http_response_code(401);
        die(json_encode(['redirect' => 'login.php']));
    } else {
        header("Location: login.php");
    }
    exit();
} elseif ($_SESSION['user_type'] !== 'admin') {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        http_response_code(403);
        die(json_encode(['redirect' => 'dashboard.php']));
    } else {
        header("Location: dashboard.php");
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

// 5. Audit Log
function logActivity($userId, $action) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, ip_address, user_agent) 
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
    // Gunakan single query untuk statistik
    $statsQuery = "SELECT 
        (SELECT COUNT(*) FROM users WHERE user_type = 'reseller') as total_reseller,
        (SELECT COUNT(*) FROM transactions) as total_transaksi,
        (SELECT COALESCE(SUM(total_amount), 0) FROM transactions WHERE status = 'completed') as total_pendapatan,
        (SELECT COALESCE(SUM(amount), 0) FROM topups WHERE status = 'completed') as total_pengeluaran,
        (SELECT COALESCE(SUM(stok), 0) FROM products) as total_stok,
        (SELECT COALESCE(SUM(quantity), 0) FROM transaction_details td 
         JOIN transactions t ON td.transaction_id = t.id WHERE t.status = 'shipped') as stok_keluar";
    
    $stats = $pdo->query($statsQuery)->fetch();

    // Produk dengan stok sedikit
    $productsQuery = "SELECT nama, stok FROM products WHERE stok < 10 ORDER BY stok ASC LIMIT 5";
    $produk_stok_sedikit = $pdo->query($productsQuery)->fetchAll();

    // Transaksi terbaru dengan pagination
    $page = $_GET['page'] ?? 1;
    $perPage = 5;
    $offset = ($page - 1) * $perPage;

    $transactionsQuery = "SELECT t.id, t.invoice_code, u.username, t.total_amount, t.created_at 
                         FROM transactions t 
                         JOIN users u ON t.user_id = u.id 
                         ORDER BY t.created_at DESC 
                         LIMIT :offset, :perPage";
    
    $stmt = $pdo->prepare($transactionsQuery);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $transaksi_terbaru = $stmt->fetchAll();

    // Hitung total halaman
    $totalTransactions = $pdo->query("SELECT COUNT(*) FROM transactions")->fetchColumn();
    $totalPages = ceil($totalTransactions / $perPage);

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
    <title>Admin Dashboard - ResellerPOD</title>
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
        
        /* FIX: Content Container */
        #contentContainer {
            position: relative;
            z-index: 50;
            background: var(--bg-dark);
            min-height: calc(100vh - 100px);
            padding: 20px;
            overflow: visible !important;
            display: block !important;
            opacity: 1 !important;
            visibility: visible !important;
        }
        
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
        
        /* Greeting */
        .greeting h2 {
            color: var(--text-light);
            margin-bottom: 1rem;
            font-weight: 600;
        }
        
        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 1rem;
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        /* Loading spinner */
        .loading-spinner {
            border: 4px solid rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            border-top: 4px solid var(--primary);
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 2rem auto;
        }
        
        /* Notification */
        .notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: var(--border-radius);
            color: white;
            z-index: 1000;
            animation: slideIn 0.3s ease-out;
            max-width: 300px;
        }
        
        .notification.success {
            background-color: var(--success);
        }
        
        .notification.error {
            background-color: var(--error);
        }
        
        .notification.fade-out {
            animation: fadeOut 0.5s ease-out;
            opacity: 0;
        }
        
        /* Animations */
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @keyframes slideIn {
            from { transform: translateY(100px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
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
        
        /* Select2 Customization */
        .select2-container .select2-selection--single {
            height: 38px !important;
            background-color: var(--bg-card) !important;
            border: 1px solid rgba(255,255,255,0.1) !important;
            color: var(--text-light) !important;
        }
        
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: var(--text-light) !important;
            line-height: 38px !important;
        }
        
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px !important;
        }
        
        .select2-dropdown {
            background-color: var(--bg-card) !important;
            border: 1px solid rgba(255,255,255,0.1) !important;
        }
        
        .select2-results__option {
            color: var(--text-light) !important;
        }
        
        .select2-container--default .select2-results__option[aria-selected=true] {
            background-color: var(--primary) !important;
        }
        
        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background-color: var(--primary-dark) !important;
        }
        
        /* Alert Styles */
        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
        }
        
        .alert-success {
            background-color: rgba(0, 184, 148, 0.2);
            color: var(--success);
            border-left: 4px solid var(--success);
        }
        
        .alert-danger {
            background-color: rgba(255, 118, 117, 0.2);
            color: var(--error);
            border-left: 4px solid var(--error);
        }
        
        /* Button Styles */
        .btn {
            padding: 0.6rem 1.2rem;
            border-radius: var(--border-radius);
            border: none;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: var(--bg-dark);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
        }
        
        /* Form Styles */
        .form-control {
            width: 100%;
            padding: 0.8rem;
            background-color: var(--bg-card);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: var(--border-radius);
            color: var(--text-light);
            margin-bottom: 1rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-muted);
        }
        
        /* Utility Classes */
        .text-muted {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .mt-3 {
            margin-top: 1rem;
        }
        
        .mt-4 {
            margin-top: 1.5rem;
        }
        
        /* Emergency Visibility Class */
        .force-visible {
            display: block !important;
            opacity: 1 !important;
            visibility: visible !important;
            position: relative !important;
            z-index: 100 !important;
        }
   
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
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="dashboard.php" class="logo">
                <i class="fas fa-store"></i> <span>ResellerPOD</span>
            </a>
            <button class="close-sidebar" id="closeSidebar" aria-label="Tutup sidebar">
                <i class="fas fa-times" aria-hidden="true"></i>
                <span class="sr-only">Tutup menu</span>
            </button>
        </div>
        
        <ul class="sidebar-menu">
            <li><a href="#" class="active" onclick="loadContent('dashboard'); return false;"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="#" onclick="loadContent('management_barang'); return false;"><i class="fas fa-boxes"></i> Management Barang</a></li>
            <li><a href="#" onclick="loadContent('stok_barang'); return false;"><i class="fas fa-warehouse"></i> Stok Barang</a></li>
            <li><a href="#" onclick="loadContent('transaksi_barang'); return false;"><i class="fas fa-exchange-alt"></i> Transaksi Barang</a></li>
            <li><a href="#" onclick="loadContent('inventaris'); return false;"><i class="fas fa-clipboard-list"></i> Inventaris</a></li>
            <li><a href="#" onclick="loadContent('kelola_reseller'); return false;"><i class="fas fa-users"></i> Kelola Reseller</a></li>
            <li><a href="#" onclick="loadContent('laporan'); return false;"><i class="fas fa-chart-bar"></i> Laporan</a></li>
            <li><a href="#" onclick="loadContent('pengaturan'); return false;"><i class="fas fa-cog"></i> Pengaturan</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Header -->
        <div class="header">
            <button class="toggle-sidebar" id="toggleSidebar" aria-label="Toggle sidebar">
                <i class="fas fa-bars" aria-hidden="true"></i>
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
        <div id="contentContainer" class="force-visible">
            <!-- Greeting -->
            <div class="greeting">
                <h2>Let's work, complete today's mission!</h2>
            </div>
            
            <!-- Filter Tanggal -->
            <form method="GET" action="" class="filter-form" style="margin-bottom: 1.5rem;">
                <div style="display: flex; gap: 1rem; align-items: center;">
                    <div>
                        <label for="start_date" style="display: block; margin-bottom: 0.5rem; color: var(--text-muted);">Start Date</label>
                        <input type="date" id="start_date" name="start_date" class="form-control" 
                               value="<?= htmlspecialchars($_GET['start_date'] ?? date('Y-m-01')) ?>">
                    </div>
                    <div>
                        <label for="end_date" style="display: block; margin-bottom: 0.5rem; color: var(--text-muted);">End Date</label>
                        <input type="date" id="end_date" name="end_date" class="form-control" 
                               value="<?= htmlspecialchars($_GET['end_date'] ?? date('Y-m-d')) ?>">
                    </div>
                    <button type="submit" class="btn btn-primary" style="margin-top: 1.5rem;">Filter</button>
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                </div>
            </form>
            
            <!-- Cards -->
            <div class="cards">
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">Total Pendapatan</span>
                        <div class="card-icon primary">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                    </div>
                    <div class="card-body">
                        <h3>Rp<?= number_format($stats['total_pendapatan'], 0, ',', '.') ?></h3>
                        <p>+10% dari bulan lalu</p>
                    </div>
                    <div class="card-footer">
                        <i class="fas fa-calendar"></i> Update terakhir: Hari ini
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">Total Reseller</span>
                        <div class="card-icon secondary">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="card-body">
                        <h3><?= number_format($stats['total_reseller'], 0, ',', '.') ?></h3>
                        <p>+5 reseller baru bulan ini</p>
                    </div>
                    <div class="card-footer">
                        <i class="fas fa-calendar"></i> Update terakhir: Hari ini
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">Total Transaksi</span>
                        <div class="card-icon warning">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                    </div>
                    <div class="card-body">
                        <h3><?= number_format($stats['total_transaksi'], 0, ',', '.') ?></h3>
                        <p>+15 transaksi bulan ini</p>
                    </div>
                    <div class="card-footer">
                        <i class="fas fa-calendar"></i> Update terakhir: Hari ini
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">Stok Keluar</span>
                        <div class="card-icon danger">
                            <i class="fas fa-box-open"></i>
                        </div>
                    </div>
                    <div class="card-body">
                        <h3><?= number_format($stats['stok_keluar'], 0, ',', '.') ?> pcs</h3>
                        <p><?= number_format($stats['total_stok'], 0, ',', '.') ?> stok tersedia</p>
                    </div>
                    <div class="card-footer">
                        <i class="fas fa-calendar"></i> Update terakhir: Hari ini
                    </div>
                </div>
            </div>
            
            <!-- Tables -->
            <div class="tables">
                <div class="table-container">
                    <h3 class="table-title"><i class="fas fa-exclamation-triangle"></i> Produk Stok Sedikit</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Stok</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($produk_stok_sedikit)): ?>
                                <?php foreach ($produk_stok_sedikit as $produk): ?>
                                <tr>
                                    <td><?= htmlspecialchars($produk['nama']) ?></td>
                                    <td><?= number_format($produk['stok'], 0, ',', '.') ?></td>
                                    <td>
                                        <span class="badge <?= $produk['stok'] < 5 ? 'danger' : 'warning' ?>">
                                            <?= $produk['stok'] < 5 ? 'Kritis' : 'Sedikit' ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="empty-state">Tidak ada produk dengan stok sedikit</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="table-container">
                    <h3 class="table-title"><i class="fas fa-history"></i> Transaksi Terbaru</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($transaksi_terbaru)): ?>
                                <?php foreach ($transaksi_terbaru as $transaksi): ?>
                                <tr>
                                    <td><?= htmlspecialchars($transaksi['invoice_code']) ?></td>
                                    <td><?= htmlspecialchars($transaksi['username']) ?></td>
                                    <td>Rp<?= number_format($transaksi['total_amount'], 0, ',', '.') ?></td>
                                    <td><?= date('d M Y', strtotime($transaksi['created_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="empty-state">Belum ada transaksi</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page-1 ?>&start_date=<?= $_GET['start_date'] ?? '' ?>&end_date=<?= $_GET['end_date'] ?? '' ?>">Previous</a>
                        <?php endif; ?>
                        
                        <span class="current">Page <?= $page ?> of <?= $totalPages ?></span>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?= $page+1 ?>&start_date=<?= $_GET['start_date'] ?? '' ?>&end_date=<?= $_GET['end_date'] ?? '' ?>">Next</a>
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
        // Enhanced loadContent function with CSRF protection
        function loadContent(contentName) {
            console.log(`Loading ${contentName}`);
            
            const contentContainer = document.getElementById('contentContainer');
            if (!contentContainer) {
                console.error('Content container not found');
                return;
            }

            // Show loading state
            contentContainer.innerHTML = `
                <div style="
                    position: fixed;
                    top: 50%;
                    left: calc(125px + 50%);
                    transform: translate(-50%, -50%);
                    z-index: 10000;
                    text-align: center;
                ">
                    <div class="loading-spinner"></div>
                    <p style="color: var(--primary); margin-top: 10px;">
                        Loading ${contentName.replace('_', ' ')}...
                    </p>
                </div>
            `;

            // Force container visibility
            contentContainer.classList.add('force-visible');
            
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
                console.log(`Response status: ${response.status}`);
                
                if (response.status === 401 || response.status === 403) {
                    window.location.href = 'login.php';
                    return Promise.reject('Session expired or unauthorized');
                }
                
                if (response.redirected) {
                    window.location.href = response.url;
                    return Promise.reject('Redirect detected');
                }
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                return response.text();
            })
            .then(html => {
                if (!html.trim()) {
                    throw new Error('Empty response received');
                }
                
                console.log('Content received, injecting...');
                contentContainer.innerHTML = html;
                
                initDynamicContentScripts();
                contentContainer.classList.add('force-visible');
                
                // Update CSRF token if returned in the response
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) {
                    console.log('Updating CSRF token from response');
                    window.csrfToken = csrfMeta.getAttribute('content');
                }
            })
            .catch(error => {
                console.error('Loading failed:', error);
                contentContainer.innerHTML = `
                    <div class="alert alert-danger" style="
                        position: fixed;
                        top: 50%;
                        left: 50%;
                        transform: translate(-50%, -50%);
                        z-index: 10000;
                        padding: 20px;
                        max-width: 80%;
                    ">
                        <h3>Gagal memuat konten</h3>
                        <p>${error.message}</p>
                        <div style="margin-top: 15px;">
                            <button onclick="loadContent('${contentName}')" class="btn btn-primary">
                                <i class="fas fa-sync-alt"></i> Coba Lagi
                            </button>
                            <button onclick="loadContent('dashboard')" class="btn btn-secondary">
                                <i class="fas fa-home"></i> Kembali ke Dashboard
                            </button>
                        </div>
                    </div>
                `;
                contentContainer.classList.add('force-visible');
            });
        }

        // Initialize dynamic content scripts
        function initDynamicContentScripts() {
            // Initialize Select2 if available
            if (typeof $ !== 'undefined' && $.fn.select2) {
                $('.select2').select2({
                    placeholder: "Pilih opsi",
                    allowClear: true,
                    width: '100%'
                });
            }
            
            // Handle form submissions with CSRF protection
            document.querySelectorAll('#contentContainer form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    handleFormSubmit(this);
                });
            });
            
            // Product stock info display
            const produkSelect = document.getElementById('produk_id');
            if (produkSelect) {
                produkSelect.addEventListener('change', function() {
                    const selectedOption = this.options[this.selectedIndex];
                    const stok = selectedOption.getAttribute('data-stok') || 0;
                    const stokInfo = document.getElementById('stokInfo');
                    if (stokInfo) {
                        stokInfo.textContent = `Stok saat ini: ${stok}`;
                    }
                    
                    // Update max value for stock reduction
                    const jumlahInput = document.getElementById('jumlah');
                    const jenisSelect = document.getElementById('jenis');
                    if (jumlahInput && jenisSelect) {
                        jumlahInput.max = jenisSelect.value === 'keluar' ? stok : '';
                    }
                });
            }
            
            // Handle jenis stok change
            const jenisSelect = document.getElementById('jenis');
            if (jenisSelect) {
                jenisSelect.addEventListener('change', function() {
                    const produkSelect = document.getElementById('produk_id');
                    const jumlahInput = document.getElementById('jumlah');
                    if (produkSelect && jumlahInput) {
                        const selectedOption = produkSelect.options[produkSelect.selectedIndex];
                        const stok = selectedOption ? selectedOption.getAttribute('data-stok') || 0 : 0;
                        jumlahInput.max = this.value === 'keluar' ? stok : '';
                    }
                });
            }
        }

        // Handle form submissions with CSRF protection
        function handleFormSubmit(form, contentName = 'stok_barang') {
            const formData = new FormData(form);
            const submitButton = form.querySelector('button[type="submit"]');
            const originalButtonText = submitButton.innerHTML;
            
            // Add CSRF token to form data if not already present
            if (!formData.has('csrf_token')) {
                formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');
            }
            
            // Show loading state
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
            submitButton.disabled = true;
            
           fetch('menu/stok_barang_content.php', {  // Path relatif ke dashboard
    method: 'POST',
    body: new URLSearchParams(new FormData(form)), // Ubah ke URL encoded
    headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-Token': form.querySelector('input[name="csrf_token"]').value
    }
})
            .then(response => {
                if (response.status === 401 || response.status === 403) {
                    window.location.href = 'login.php';
                    return;
                }
                
                if (response.redirected) {
                    window.location.href = response.url;
                    return;
                }
                return response.json();
            })
            .then(data => {
                if (!data) return;
                
                if (data.redirect) {
                    window.location.href = data.redirect;
                } else if (data.success) {
                    showNotification(data.message, 'success');
                    
                    // Refresh content after 1 second
                    setTimeout(() => {
                        loadContent(contentName);
                    }, 1000);
                } else {
                    showNotification(data.message || 'Terjadi kesalahan', 'error');
                }
            })
            .catch(error => {
                showNotification('Terjadi kesalahan sistem', 'error');
                console.error('Error:', error);
            })
            .finally(() => {
                submitButton.innerHTML = originalButtonText;
                submitButton.disabled = false;
            });
        }

        // Show notification with ARIA attributes
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.setAttribute('role', 'alert');
            notification.setAttribute('aria-live', 'assertive');
            notification.innerHTML = `
                <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
                ${message}
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.classList.add('fade-out');
                setTimeout(() => {
                    notification.remove();
                }, 500);
            }, 3000);
        }
        
        // Toggle sidebar
        document.getElementById('toggleSidebar').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('active');
            
            // Adjust main content margin
            document.getElementById('mainContent').style.marginLeft = 
                sidebar.classList.contains('active') ? '250px' : '0';
        });
        
        // Close sidebar when clicking outside (mobile)
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.getElementById('toggleSidebar');
            
            if (window.innerWidth <= 992 && 
                !sidebar.contains(e.target) && 
                e.target !== toggleBtn) {
                sidebar.classList.remove('active');
                document.getElementById('mainContent').style.marginLeft = '0';
            }
        });
        
        // Handle window resize
        function handleResize() {
            if (window.innerWidth > 992) {
                document.getElementById('sidebar').classList.remove('active');
                document.getElementById('mainContent').style.marginLeft = '250px';
            }
        }
        
        window.addEventListener('resize', handleResize);
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            handleResize();
            initDynamicContentScripts();
        });
        
        // Emergency visibility check
        setInterval(() => {
            const container = document.getElementById('contentContainer');
            if (container) {
                const style = window.getComputedStyle(container);
                if (style.display === 'none' || style.opacity === '0' || style.visibility === 'hidden') {
                    console.warn('[EMERGENCY] Content container hidden, forcing visible');
                    container.classList.add('force-visible');
                }
            }
        }, 1000);
    </script>
</body>
</html>