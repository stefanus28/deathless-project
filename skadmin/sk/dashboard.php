<?php
session_start();

// Redirect ke login jika belum login
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Data user (simulasi)
$user = [
    'nama' => $_SESSION['username'],
    'saldo' => 1250000,
    'avatar' => 'https://via.placeholder.com/150x150?text=' . substr($_SESSION['username'], 0, 1),
    'join_date' => '2023-01-15',
    'level' => 'Reseller Pro',
    'total_order' => 24,
    'total_spent' => 3850000
];

// Data aktivitas terbaru
$recent_activities = [
    [
        'icon' => 'fas fa-shopping-cart',
        'color' => '#00b894',
        'title' => 'Pesanan Baru',
        'description' => 'Anda membuat pesanan #ORD-20230615-001',
        'time' => '2 jam yang lalu'
    ],
    [
        'icon' => 'fas fa-palette',
        'color' => '#0984e3',
        'title' => 'Desain Diupload',
        'description' => 'Anda mengupload desain baru "Logo Perusahaan"',
        'time' => '1 hari yang lalu'
    ],
    [
        'icon' => 'fas fa-wallet',
        'color' => '#00cec9',
        'title' => 'Top Up Saldo',
        'description' => 'Anda menambahkan saldo sebesar Rp500.000',
        'time' => '3 hari yang lalu'
    ],
    [
        'icon' => 'fas fa-truck',
        'color' => '#6c5ce7',
        'title' => 'Pesanan Dikirim',
        'description' => 'Pesanan #ORD-20230610-005 telah dikirim',
        'time' => '5 hari yang lalu'
    ]
];

// Data pesanan terbaru
$recent_orders = [
    [
        'order_id' => 'ORD-20230615-001',
        'date' => '2023-06-15',
        'items' => 3,
        'total' => 375000,
        'status' => 'Diproses',
        'status_color' => '#fdcb6e'
    ],
    [
        'order_id' => 'ORD-20230612-002',
        'date' => '2023-06-12',
        'items' => 5,
        'total' => 625000,
        'status' => 'Dikirim',
        'status_color' => '#00b894'
    ],
    [
        'order_id' => 'ORD-20230608-003',
        'date' => '2023-06-08',
        'items' => 2,
        'total' => 170000,
        'status' => 'Selesai',
        'status_color' => '#0984e3'
    ]
];

// Hitung statistik
$stats = [
    'total_designs' => 8,
    'products_available' => 32,
    'pending_orders' => 2,
    'balance' => $user['saldo']
];
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['action']) {
        case 'get_cart_count':
            echo json_encode(['total' => array_sum(array_column($_SESSION['keranjang'], 'jumlah'))]);
            exit();
            
        case 'get_wishlist_count':
            echo json_encode(['total' => count($_SESSION['wishlist'])]);
            exit();
            
        case 'add_to_cart':
            if (isset($_POST['produk_id'])) {
                $produk_id = (int)$_POST['produk_id'];
                $jumlah = (int)($_POST['jumlah'] ?? 1);
                $custom_design = $_POST['custom_design'] ?? null;
                
                $produk_dipilih = array_filter($produk, fn($p) => $p['id'] == $produk_id);
                $produk_dipilih = reset($produk_dipilih);
                
                if ($produk_dipilih) {
                    if (isset($_SESSION['keranjang'][$produk_id])) {
                        $_SESSION['keranjang'][$produk_id]['jumlah'] += $jumlah;
                    } else {
                        $_SESSION['keranjang'][$produk_id] = [
                            'id' => $produk_dipilih['id'],
                            'nama' => $produk_dipilih['nama'],
                            'harga' => $produk_dipilih['harga'],
                            'jumlah' => $jumlah,
                            'gambar' => $produk_dipilih['gambar'],
                            'custom_design' => $custom_design
                        ];
                    }
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan']);
                }
                exit();
            }
            break;
            
        case 'toggle_wishlist':
            if (isset($_POST['produk_id'])) {
                $produk_id = (int)$_POST['produk_id'];
                $produk_dipilih = array_filter($produk, fn($p) => $p['id'] == $produk_id);
                
                if (empty($produk_dipilih)) {
                    echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan']);
                    exit();
                }
                
                $index = array_search($produk_id, $_SESSION['wishlist']);
                
                if ($index !== false) {
                    unset($_SESSION['wishlist'][$index]);
                    $_SESSION['wishlist'] = array_values($_SESSION['wishlist']);
                    echo json_encode(['success' => true, 'in_wishlist' => false]);
                } else {
                    $_SESSION['wishlist'][] = $produk_id;
                    echo json_encode(['success' => true, 'in_wishlist' => true]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Produk ID tidak valid']);
            }
            exit();
            
        case 'update_cart':
            if (isset($_POST['item_id'])) {
                $item_id = (int)$_POST['item_id'];
                $new_qty = (int)$_POST['new_qty'];
                
                if (isset($_SESSION['keranjang'][$item_id])) {
                    if ($new_qty > 0) {
                        $_SESSION['keranjang'][$item_id]['jumlah'] = $new_qty;
                    } else {
                        unset($_SESSION['keranjang'][$item_id]);
                    }
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false]);
                }
                exit();
            }
            break;
            
        case 'remove_item':
            if (isset($_POST['item_id'])) {
                $item_id = (int)$_POST['item_id'];
                if (isset($_SESSION['keranjang'][$item_id])) {
                    unset($_SESSION['keranjang'][$item_id]);
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false]);
                }
                exit();
            }
            break;
            
        case 'clear_cart':
            $_SESSION['keranjang'] = [];
            echo json_encode(['success' => true]);
            exit();
            
        case 'get_cart_content':
            $items = [];
            foreach ($_SESSION['keranjang'] as $item) {
                $items[] = $item;
            }
            echo json_encode(['items' => $items]);
            exit();
            
        case 'get_wishlist_content':
            $items = [];
            foreach ($_SESSION['wishlist'] as $produk_id) {
                $produk_dipilih = array_filter($produk, fn($p) => $p['id'] == $produk_id);
                if (!empty($produk_dipilih)) {
                    $items[] = reset($produk_dipilih);
                }
            }
            echo json_encode(['items' => $items]);
            exit();
    }
}

// Calculate total items in cart and wishlist
$total_keranjang = array_sum(array_column($_SESSION['keranjang'], 'jumlah'));
$total_wishlist = count($_SESSION['wishlist']);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - ResellerPOD</title>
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
            --wishlist: #ff7675;
            --reseller-badge: #fdcb6e;
        }
        
        body {
            background: var(--bg-dark);
            color: var(--text-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }
        
        /* Navbar */
        .navbar {
            background: var(--bg-darker);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .nav-logo {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary);
            text-decoration: none;
        }
        
        .nav-menu {
            display: flex;
            gap: 1.5rem;
        }
        
        .nav-link {
            color: var(--text-light);
            text-decoration: none;
            transition: color 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .nav-link:hover {
            color: var(--primary);
        }
        
        .nav-link.active {
            color: var(--primary);
            font-weight: bold;
        }
        
        /* User Profile dan Keranjang */
        .nav-right {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        
        .cart-icon, .wishlist-icon {
            position: relative;
            color: var(--text-light);
            cursor: pointer;
        }
        
        .cart-count, .wishlist-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--primary);
            color: var(--bg-dark);
            border-radius: 50%;
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: bold;
        }
        
        .wishlist-count {
            background: var(--wishlist);
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 1rem;
            position: relative;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            cursor: pointer;
            border: 2px solid var(--primary);
        }
        
        .profile-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--bg-darker);
            border-radius: var(--border-radius);
            padding: 1rem;
            width: 200px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            display: none;
            z-index: 100;
        }
        
        .user-profile:hover .profile-dropdown {
            display: block;
        }
        
        .profile-info {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #333;
        }
        
        .profile-name {
            font-weight: bold;
        }
        
        .profile-saldo {
            color: var(--primary);
            font-weight: bold;
        }
        
        .profile-menu {
            list-style: none;
            padding: 0;
            margin: 0.5rem 0 0;
        }
        
        .profile-menu li {
            padding: 0.5rem 0;
        }
        
        .profile-menu a {
            color: var(--text-light);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .profile-menu a:hover {
            color: var(--primary);
        }
        
        /* Main Content */
        .container {
            padding: 2rem;
            max-width: 1400px;
            margin: auto;
        }
        
        /* Welcome Section */
        .welcome-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .user-avatar-large {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            margin-bottom: 1rem;
        }
        
        .welcome-message {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }
        
        .welcome-message span {
            color: var(--primary);
        }
        
        .user-level {
            display: inline-block;
            background: var(--primary);
            color: var(--bg-dark);
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
            margin-bottom: 1rem;
        }
        
        .user-meta {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--bg-card);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
            border: 1px solid #333;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 184, 148, 0.2);
        }
        
        .stat-icon {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--primary);
        }
        
        .stat-value {
            font-size: 1.8rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        /* Dashboard Layout */
        .dashboard-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
         /* Modal Styles */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.8);
    z-index: 2000;
    justify-content: center;
    align-items: center;
}

.modal-content {
    background: var(--bg-darker);
    border-radius: var(--border-radius);
    width: 90%;
    max-width: 600px;
    max-height: 80vh;
    overflow-y: auto;
    padding: 2rem;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #333;
}

.modal-title {
    color: var(--primary);
    margin: 0;
}

.close-modal {
    background: none;
    border: none;
    color: var(--text-light);
    font-size: 1.5rem;
    cursor: pointer;
}
  .cart-items, .wishlist-items {
            margin-bottom: 1.5rem;
        }
        
        .cart-item, .wishlist-item {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #333;
        }
        
        .cart-item-img, .wishlist-item-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: var(--border-radius);
        }
        
        .cart-item-details, .wishlist-item-details {
            flex: 1;
        }
        
        .cart-item-title, .wishlist-item-title {
            margin: 0 0 0.5rem;
        }
        
        .cart-item-price, .wishlist-item-price {
            color: var(--primary);
            font-weight: bold;
        }
        
        .cart-item-actions, .wishlist-item-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 0.5rem;
        }
        
        .cart-item-qty {
            width: 50px;
            padding: 0.3rem;
            text-align: center;
            background: #2b2b2b;
            border: none;
            color: var(--text-light);
            border-radius: var(--border-radius);
        }
        
        .remove-item {
            color: #ff7675;
            cursor: pointer;
            background: none;
            border: none;
        }
        
        .cart-total {
            text-align: right;
            font-size: 1.2rem;
            margin-top: 1rem;
        }
        
        .cart-total span {
            color: var(--primary);
            font-weight: bold;
        }
        
        .cart-actions, .wishlist-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .cart-btn, .wishlist-btn {
            padding: 0.7rem 1.5rem;
            border-radius: var(--border-radius);
            border: none;
            cursor: pointer;
            font-weight: bold;
        }
        
        .cart-btn-checkout {
            background: var(--primary);
            color: var(--bg-dark);
        }
        
        .cart-btn-checkout:hover {
            background: var(--primary-dark);
        }
        
        .cart-btn-clear {
            background: #ff7675;
            color: var(--bg-dark);
        }
        
        .cart-btn-clear:hover {
            background: #e84393;
        }
        
        .wishlist-btn-add-all {
            background: var(--secondary);
            color: var(--bg-dark);
        }
        
        .wishlist-btn-add-all:hover {
            background: var(--secondary-dark);
        }
         .wishlist-btn {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: none;
            border: none;
            color: var(--text-muted);
            font-size: 1.2rem;
            cursor: pointer;
            transition: all 0.3s;
            z-index: 2;
        }
        
        .wishlist-btn.active, 
        .wishlist-btn:hover {
            color: var(--wishlist);
            transform: scale(1.1);
        } 
        
        @media (max-width: 1024px) {
            .dashboard-layout {
                grid-template-columns: 1fr;
            }
        }
        
        /* Activity Section */
        .activity-section, .orders-section {
            background: var(--bg-card);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid #333;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #333;
        }
        
        .section-title {
            margin: 0;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .view-all {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.3s;
        }
        
        .view-all:hover {
            color: var(--text-light);
        }
        
        /* Activity List */
        .activity-list {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .activity-item {
            display: flex;
            gap: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #333;
        }
        
        .activity-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-title {
            margin: 0 0 0.3rem;
            font-size: 1rem;
        }
        
        .activity-description {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
        }
        
        .activity-time {
            color: var(--primary);
            font-size: 0.8rem;
        }
        
        /* Orders Table */
        .orders-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .orders-table th {
            text-align: left;
            padding: 0.8rem;
            color: var(--text-muted);
            font-weight: normal;
            font-size: 0.9rem;
            border-bottom: 1px solid #333;
        }
        
        .orders-table td {
            padding: 1rem 0.8rem;
            border-bottom: 1px solid #333;
        }
        
        .orders-table tr:last-child td {
            border-bottom: none;
        }
        
        .order-id {
            color: var(--primary);
            font-weight: bold;
            text-decoration: none;
        }
        
        .order-id:hover {
            text-decoration: underline;
        }
        
        .order-status {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .action-btn {
            background: var(--bg-card);
            border: 1px solid #333;
            border-radius: var(--border-radius);
            padding: 1.5rem 1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            color: var(--text-light);
        }
        
        .action-btn:hover {
            border-color: var(--primary);
            transform: translateY(-3px);
        }
        
        .action-icon {
            font-size: 1.5rem;
            margin-bottom: 0.8rem;
            color: var(--primary);
        }
        
        .action-label {
            font-size: 0.9rem;
        }
        
         @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
            }
            
            .nav-menu {
                width: 100%;
                justify-content: space-around;
            }
            
            .nav-right {
                width: 100%;
                justify-content: space-between;
            }
            
            .produk-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            }
            
            .filter-bar {
                flex-direction: column;
            }
            
            .filter-bar input, 
            .filter-bar select, 
            .filter-bar button {
                width: 100%;
            }
            
            .modal-content {
                width: 95%;
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <a href="shop.php" class="nav-logo">ResellerPOD</a>
        
        <div class="nav-menu">
            <a href="dashboard.php" class="nav-link active"><i class="fas fa-home"></i> Dashboard</a>
            <a href="shop.php" class="nav-link"><i class="fas fa-store"></i> Shop</a>
            <a href="designs.php" class="nav-link"><i class="fas fa-palette"></i> My Designs</a>
            <a href="history.php" class="nav-link"><i class="fas fa-history"></i> History</a>
            <a href="topup.php" class="nav-link"><i class="fas fa-wallet"></i> Top Up</a>
        </div>
        
         <!-- User Profile dan Keranjang -->
        <div class="nav-right">
            <div class="wishlist-icon" id="wishlistButton">
                <i class="fas fa-heart fa-lg"></i>
                <span class="wishlist-count"><?= $total_wishlist ?></span>
            </div>
            
            <div class="cart-icon" id="cartButton">
                <i class="fas fa-shopping-cart fa-lg"></i>
                <span class="cart-count"><?= $total_keranjang ?></span>
            </div>
            
            <div class="user-profile">
                <img src="<?= $user['avatar'] ?>" alt="Profile" class="user-avatar">
                <div class="profile-dropdown">
                    <div class="profile-info">
                        <span class="profile-name">
                            <?= htmlspecialchars($user['nama']) ?>
                            <span class="reseller-badge">RESELLER</span>
                        </span>
                        <span class="profile-saldo">Saldo: Rp<?= number_format($user['saldo'], 0, ',', '.') ?></span>
                    </div>
                    <ul class="profile-menu">
                        <li><a href="profil.php"><i class="fas fa-user"></i> Profil</a></li>
                        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <img src="<?= $user['avatar'] ?>" alt="Profile" class="user-avatar-large">
            <h1 class="welcome-message">Selamat datang, <span><?= htmlspecialchars($user['nama']) ?></span></h1>
            <span class="user-level"><?= $user['level'] ?></span>
            <p class="user-meta">
                Bergabung sejak <?= date('d F Y', strtotime($user['join_date'])) ?> • 
                <?= $user['total_order'] ?> pesanan • Total belanja Rp<?= number_format($user['total_spent'], 0, ',', '.') ?>
            </p>
        </div>
        
        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-wallet"></i>
                </div>
                <div class="stat-value">Rp<?= number_format($stats['balance'], 0, ',', '.') ?></div>
                <div class="stat-label">Saldo Tersedia</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-palette"></i>
                </div>
                <div class="stat-value"><?= $stats['total_designs'] ?></div>
                <div class="stat-label">Desain Saya</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-box-open"></i>
                </div>
                <div class="stat-value"><?= $stats['products_available'] ?></div>
                <div class="stat-label">Produk Tersedia</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-value"><?= $stats['pending_orders'] ?></div>
                <div class="stat-label">Pesanan Diproses</div>
            </div>
        </div>
        
        <!-- Dashboard Layout -->
        <div class="dashboard-layout">
            <!-- Activity Section -->
            <div class="activity-section">
                <div class="section-header">
                    <h2 class="section-title"><i class="fas fa-bell"></i> Aktivitas Terbaru</h2>
                    <a href="#" class="view-all">Lihat Semua</a>
                </div>
                
                <div class="activity-list">
                    <?php foreach ($recent_activities as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-icon" style="background-color: <?= $activity['color'] ?>20; color: <?= $activity['color'] ?>">
                                <i class="<?= $activity['icon'] ?>"></i>
                            </div>
                            <div class="activity-content">
                                <h3 class="activity-title"><?= $activity['title'] ?></h3>
                                <p class="activity-description"><?= $activity['description'] ?></p>
                                <span class="activity-time"><?= $activity['time'] ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Orders Section -->
            <div class="orders-section">
                <div class="section-header">
                    <h2 class="section-title"><i class="fas fa-receipt"></i> Pesanan Terakhir</h2>
                    <a href="history.php" class="view-all">Lihat Semua</a>
                </div>
                
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Tanggal</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_orders as $order): ?>
                            <tr>
                                <td><a href="order_detail.php?id=<?= $order['order_id'] ?>" class="order-id"><?= $order['order_id'] ?></a></td>
                                <td><?= date('d M Y', strtotime($order['date'])) ?></td>
                                <td><?= $order['items'] ?></td>
                                <td>Rp<?= number_format($order['total'], 0, ',', '.') ?></td>
                                <td>
                                    <span class="order-status" style="background-color: <?= $order['status_color'] ?>20; color: <?= $order['status_color'] ?>">
                                        <?= $order['status'] ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="shop.php" class="action-btn">
                <div class="action-icon">
                    <i class="fas fa-store"></i>
                </div>
                <div class="action-label">Belanja Produk</div>
            </a>
            
            <a href="designs.php" class="action-btn">
                <div class="action-icon">
                    <i class="fas fa-palette"></i>
                </div>
                <div class="action-label">Kelola Desain</div>
            </a>
            
            <a href="topup.php" class="action-btn">
                <div class="action-icon">
                    <i class="fas fa-wallet"></i>
                </div>
                <div class="action-label">Top Up Saldo</div>
            </a>
            
            <a href="history.php" class="action-btn">
                <div class="action-icon">
                    <i class="fas fa-history"></i>
                </div>
                <div class="action-label">Riwayat Pesanan</div>
            </a>
        </div>
    </div>
        <!-- Cart Modal -->
<div class="modal" id="cartModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Keranjang Belanja</h2>
            <button class="close-modal">&times;</button>
        </div>
        
        <div class="cart-items"></div>
        
        <div class="cart-total">
            Total: <span id="cartTotal">Rp0</span>
        </div>
        
        <div class="cart-actions">
            <button class="cart-btn cart-btn-clear" id="clearCart">
                <i class="fas fa-trash"></i> Kosongkan
            </button>
            <button class="cart-btn cart-btn-checkout" id="checkout">
                <i class="fas fa-credit-card"></i> Checkout
            </button>
        </div>
    </div>
</div>
    <!-- Wishlist Modal -->
<div class="modal" id="wishlistModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Wishlist Anda</h2>
            <button class="close-modal">&times;</button>
        </div>
        
        <div class="wishlist-items"></div>
        
        <div class="wishlist-actions">
            <button class="wishlist-btn wishlist-btn-add-all" id="addAllToCart">
                <i class="fas fa-cart-plus"></i> Tambahkan Semua ke Keranjang
            </button>
        </div>
    </div>
</div>
    <!-- Notifikasi (same as shop.php) -->
    <div class="notification" id="notification"></div>

</body>
<script>
    // Fungsi untuk menampilkan notifikasi
    function showNotification(message, isSuccess = true) {
        const notification = document.getElementById('notification');
        notification.textContent = message;
        notification.style.backgroundColor = isSuccess ? 'var(--primary)' : 'var(--wishlist)';
        notification.style.display = 'block';
        
        setTimeout(() => {
            notification.style.display = 'none';
        }, 3000);
    }
    
    // Fungsi untuk update counter keranjang
    function updateCartCount() {
        fetch('dashboard.php?action=get_cart_count')
            .then(response => response.json())
            .then(data => {
                document.querySelector('.cart-count').textContent = data.total;
            });
    }
    
    // Fungsi untuk update counter wishlist
    function updateWishlistCount() {
        fetch('dashboard.php?action=get_wishlist_count')
            .then(response => response.json())
            .then(data => {
                document.querySelector('.wishlist-count').textContent = data.total;
            });
    }
    
    // Fungsi untuk load konten keranjang
    function loadCartContent() {
        fetch('dashboard.php?action=get_cart_content')
            .then(response => response.json())
            .then(data => {
                const cartItemsContainer = document.querySelector('.cart-items');
                const cartTotalElement = document.getElementById('cartTotal');
                
                if (data.items.length === 0) {
                    cartItemsContainer.innerHTML = '<p>Keranjang belanja Anda kosong</p>';
                    cartTotalElement.textContent = 'Rp0';
                    return;
                }
                
                let html = '';
                let total = 0;
                
                data.items.forEach(item => {
                    // Apply 20% discount for resellers
                    const discountedPrice = item.harga * 0.8;
                    const itemTotal = discountedPrice * item.jumlah;
                    total += itemTotal;
                    
                    html += `
                        <div class="cart-item" data-id="${item.id}">
                            <img src="${item.gambar}" alt="${item.nama}" class="cart-item-img">
                            <div class="cart-item-details">
                                <h3 class="cart-item-title">${item.nama}</h3>
                                <p class="cart-item-price">
                                    <span style="text-decoration: line-through; color: var(--text-muted); margin-right: 0.5rem;">
                                        Rp${item.harga.toLocaleString()}
                                    </span>
                                    Rp${discountedPrice.toLocaleString()} x ${item.jumlah}
                                </p>
                                ${item.custom_design ? '<p class="custom-design-info"><i class="fas fa-palette"></i> Custom Design</p>' : ''}
                                <div class="cart-item-actions">
                                    <input type="number" value="${item.jumlah}" min="1" class="cart-item-qty">
                                    <button class="remove-item"><i class="fas fa-trash"></i> Hapus</button>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                cartItemsContainer.innerHTML = html;
                cartTotalElement.textContent = `Rp${total.toLocaleString()}`;
                
                // Setup event listeners untuk item keranjang
                setupCartItemEvents();
            });
    }
    
    // Fungsi untuk load konten wishlist
    function loadWishlistContent() {
        fetch('dashboard.php?action=get_wishlist_content')
            .then(response => response.json())
            .then(data => {
                const wishlistContainer = document.querySelector('.wishlist-items');
                
                if (data.items.length === 0) {
                    wishlistContainer.innerHTML = '<p>Wishlist Anda kosong</p>';
                    return;
                }
                
                let html = '';
                
                data.items.forEach(item => {
                    // Apply 20% discount for resellers
                    const discountedPrice = item.harga * 0.8;
                    
                    html += `
                        <div class="wishlist-item" data-id="${item.id}">
                            <img src="${item.gambar}" alt="${item.nama}" class="wishlist-item-img">
                            <div class="wishlist-item-details">
                                <h3 class="wishlist-item-title">${item.nama}</h3>
                                <p class="wishlist-item-price">
                                    <span style="text-decoration: line-through; color: var(--text-muted); margin-right: 0.5rem;">
                                        Rp${item.harga.toLocaleString()}
                                    </span>
                                    Rp${discountedPrice.toLocaleString()}
                                </p>
                                <div class="wishlist-item-actions">
                                    <button class="beli-btn add-to-cart-from-wishlist" data-id="${item.id}">
                                        <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
                                    </button>
                                    <button class="remove-item remove-wishlist" data-id="${item.id}">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                wishlistContainer.innerHTML = html;
                
                // Setup event listeners untuk wishlist
                setupWishlistItemEvents();
            });
    }
    
    // Fungsi untuk setup event item keranjang
    function setupCartItemEvents() {
        // Update quantity
        document.querySelectorAll('.cart-item-qty').forEach(input => {
            input.addEventListener('change', function() {
                const itemId = this.closest('.cart-item').dataset.id;
                const newQty = this.value;
                
                fetch('dashboard.php?action=update_cart', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `item_id=${itemId}&new_qty=${newQty}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Keranjang diperbarui');
                        loadCartContent();
                        updateCartCount();
                    } else {
                        showNotification('Gagal memperbarui keranjang', false);
                    }
                });
            });
        });
        
        // Remove item
        document.querySelectorAll('.remove-item:not(.remove-wishlist)').forEach(button => {
            button.addEventListener('click', function() {
                const itemId = this.closest('.cart-item').dataset.id;
                
                fetch('dashboard.php?action=remove_item', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `item_id=${itemId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Item dihapus dari keranjang');
                        loadCartContent();
                        updateCartCount();
                    } else {
                        showNotification('Gagal menghapus item', false);
                    }
                });
            });
        });
    }
    
    // Fungsi untuk setup event item wishlist
    function setupWishlistItemEvents() {
        // Remove from wishlist
        document.querySelectorAll('.remove-wishlist').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.dataset.id;
                
                fetch('dashboard.php?action=toggle_wishlist', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `produk_id=${productId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification(data.in_wishlist ? 'Ditambahkan ke wishlist' : 'Dihapus dari wishlist');
                        loadWishlistContent();
                        updateWishlistCount();
                    } else {
                        showNotification('Gagal memperbarui wishlist', false);
                    }
                });
            });
        });
        
        // Add to cart from wishlist
        document.querySelectorAll('.add-to-cart-from-wishlist').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.dataset.id;
                
                fetch('dashboard.php?action=add_to_cart', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `produk_id=${productId}&jumlah=1`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Produk berhasil ditambahkan ke keranjang!');
                        updateCartCount();
                    } else {
                        showNotification('Gagal menambahkan produk: ' + data.message, false);
                    }
                });
            });
        });
    }
    
    // Fungsi untuk setup modal keranjang
    function setupCartModal() {
        const cartButton = document.getElementById('cartButton');
        const cartModal = document.getElementById('cartModal');
        
        cartButton.addEventListener('click', function() {
            cartModal.style.display = 'flex';
            loadCartContent();
        });
        
        document.querySelector('.close-modal').addEventListener('click', function() {
            cartModal.style.display = 'none';
        });
        
        window.addEventListener('click', function(event) {
            if (event.target === cartModal) {
                cartModal.style.display = 'none';
            }
        });
    }
    
    // Fungsi untuk setup modal wishlist
    function setupWishlistModal() {
        const wishlistButton = document.getElementById('wishlistButton');
        const wishlistModal = document.getElementById('wishlistModal');
        
        wishlistButton.addEventListener('click', function() {
            wishlistModal.style.display = 'flex';
            loadWishlistContent();
        });
        
        document.querySelectorAll('.close-modal')[1].addEventListener('click', function() {
            wishlistModal.style.display = 'none';
        });
        
        window.addEventListener('click', function(event) {
            if (event.target === wishlistModal) {
                wishlistModal.style.display = 'none';
            }
        });
    }
    
    // Fungsi untuk tombol aksi keranjang
    function setupCartActions() {
        // Setup tombol aksi keranjang
        document.getElementById('clearCart').addEventListener('click', function() {
            if (confirm('Apakah Anda yakin ingin mengosongkan keranjang belanja?')) {
                fetch('dashboard.php?action=clear_cart')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showNotification('Keranjang berhasil dikosongkan');
                            loadCartContent();
                            updateCartCount();
                        }
                    });
            }
        });
        
        // Setup tombol checkout
        document.getElementById('checkout').addEventListener('click', function() {
            if (document.querySelectorAll('.cart-item').length === 0) {
                showNotification('Keranjang belanja kosong', false);
                return;
            }
            
            if (confirm('Apakah Anda yakin ingin checkout?')) {
                showNotification('Checkout berhasil!');
                setTimeout(() => {
                    window.location.href = 'checkout.php';
                }, 1500);
            }
        });
        
        // Setup tombol tambahkan semua ke keranjang
        document.getElementById('addAllToCart').addEventListener('click', function() {
            const wishlistItems = document.querySelectorAll('.wishlist-item');
            
            if (wishlistItems.length === 0) {
                showNotification('Wishlist kosong', false);
                return;
            }
            
            let promises = [];
            
            wishlistItems.forEach(item => {
                const productId = item.dataset.id;
                promises.push(
                    fetch('dashboard.php?action=add_to_cart', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `produk_id=${productId}&jumlah=1`
                    })
                );
            });
            
            Promise.all(promises)
                .then(responses => Promise.all(responses.map(r => r.json())))
                .then(results => {
                    const allSuccess = results.every(r => r.success);
                    if (allSuccess) {
                        showNotification('Semua item berhasil ditambahkan ke keranjang');
                        updateCartCount();
                        loadWishlistContent();
                        updateWishlistCount();
                    } else {
                        showNotification('Beberapa item gagal ditambahkan', false);
                    }
                });
        });
    }
    
    // Inisialisasi saat halaman dimuat
    document.addEventListener('DOMContentLoaded', function() {
        // Setup modal
        setupCartModal();
        setupWishlistModal();
        
        // Setup tombol aksi
        setupCartActions();
    });
</script>
</html>