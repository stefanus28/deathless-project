<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Product data
$produk = [
    ['id' => 1, 'nama' => 'Kaos Hitam Polos', 'kategori' => 'Baju', 'harga' => 85000, 'gambar' => 'https://via.placeholder.com/200x200?text=Baju+1', 'deskripsi' => 'Kaos polos berkualitas tinggi dengan bahan katun 100% yang nyaman dipakai.'],
    ['id' => 2, 'nama' => 'Hoodie Navy', 'kategori' => 'Hoodie', 'harga' => 150000, 'gambar' => 'https://via.placeholder.com/200x200?text=Hoodie+1', 'deskripsi' => 'Hoodie dengan bahan fleece tebal dan nyaman untuk cuaca dingin.'],
    ['id' => 3, 'nama' => 'Topi Trucker', 'kategori' => 'Topi', 'harga' => 55000, 'gambar' => 'https://via.placeholder.com/200x200?text=Topi+1', 'deskripsi' => 'Topi trucker dengan bagian depan kaku dan belakang mesh untuk sirkulasi udara.'],
    ['id' => 4, 'nama' => 'Sabuk Kanvas', 'kategori' => 'Sabuk', 'harga' => 45000, 'gambar' => 'https://via.placeholder.com/200x200?text=Sabuk+1', 'deskripsi' => 'Sabuk kanvas dengan gesper logam yang kuat dan tahan lama.'],
    ['id' => 5, 'nama' => 'Tumbler Custom', 'kategori' => 'Tumbler', 'harga' => 65000, 'gambar' => 'https://via.placeholder.com/200x200?text=Tumbler+1', 'deskripsi' => 'Tumbler stainless steel dengan lapisan ganda untuk menjaga suhu minuman.'],
    ['id' => 6, 'nama' => 'Korek Api Gas', 'kategori' => 'Korek Api', 'harga' => 25000, 'gambar' => 'https://via.placeholder.com/200x200?text=Korek+1', 'deskripsi' => 'Korek api gas isi ulang dengan desain ergonomis.'],
];

// User data (simulation)
$user = [
    'nama' => $_SESSION['username'],
    'saldo' => 1250000,
    'avatar' => 'https://via.placeholder.com/40x40?text=' . substr($_SESSION['username'], 0, 1),
    'tipe' => 'reseller' // Added user type for reseller features
];

// Initialize cart and wishlist
if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

if (!isset($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

// Handle AJAX requests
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

// Filter products
$search = $_GET['search'] ?? '';
$kategori_filter = $_GET['kategori'] ?? 'Semua';
$sort = $_GET['sort'] ?? '';

// Filter and search
$filtered = array_filter($produk, function ($p) use ($search, $kategori_filter) {
    return (stripos($p['nama'], $search) !== false) &&
           ($kategori_filter == 'Semua' || $p['kategori'] == $kategori_filter);
});

// Sorting
if ($sort == 'nama') {
    usort($filtered, fn($a, $b) => strcmp($a['nama'], $b['nama']));
} elseif ($sort == 'harga') {
    usort($filtered, fn($a, $b) => $a['harga'] <=> $b['harga']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Shop - Katalog Produk</title>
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
        
        .reseller-badge {
            background: var(--reseller-badge);
            color: var(--bg-dark);
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: bold;
            margin-left: 0.5rem;
        }
        
        /* Main Content */
        .container {
            padding: 2rem;
            max-width: 1200px;
            margin: auto;
        }
        
        .saldo-info {
            background: var(--bg-darker);
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .saldo-label {
            font-size: 0.9rem;
            color: var(--text-muted);
        }
        
        .saldo-amount {
            font-size: 1.2rem;
            font-weight: bold;
            color: var(--primary);
        }
        
        .top-up-btn {
            background: var(--primary);
            color: var(--bg-dark);
            border: none;
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: bold;
            transition: background 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .top-up-btn:hover {
            background: var(--primary-dark);
        }
        
        /* Filter dan Produk */
        h1 {
            color: var(--primary);
            text-align: center;
            margin-bottom: 1.5rem;
        }
        
        .filter-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 2rem;
            justify-content: center;
            background: var(--bg-darker);
            padding: 1.5rem;
            border-radius: var(--border-radius);
        }
        
        .filter-bar input, 
        .filter-bar select, 
        .filter-bar button {
            padding: 0.7rem 1rem;
            border-radius: var(--border-radius);
            border: none;
            background-color: #2b2b2b;
            color: var(--text-light);
            font-size: 0.9rem;
        }
        
        .filter-bar button {
            background-color: var(--primary);
            color: var(--bg-dark);
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .filter-bar button:hover {
            background-color: var(--primary-dark);
        }
        
        .produk-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
        
        .produk-card {
            background-color: var(--bg-card);
            border-radius: var(--border-radius);
            padding: 1.2rem;
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
            border: 1px solid #333;
            position: relative;
        }
        
        .produk-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 184, 148, 0.2);
        }
        
        .produk-card img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .produk-card img:hover {
            transform: scale(1.05);
        }
        
        .produk-card h3 {
            margin: 0.5rem 0;
            font-size: 1.1rem;
            color: var(--text-light);
        }
        
        .produk-card .kategori {
            color: var(--primary);
            font-size: 0.8rem;
            margin-bottom: 0.5rem;
        }
        
        .produk-card .harga {
            font-weight: bold;
            font-size: 1.1rem;
            margin-top: 0.5rem;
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
        
        .produk-card .beli-btn {
            display: inline-block;
            background: var(--primary);
            color: var(--bg-dark);
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            text-decoration: none;
            font-weight: bold;
            margin-top: 1rem;
            transition: background 0.3s;
            width: 100%;
            border: none;
            cursor: pointer;
        }
        
        .produk-card .beli-btn:hover {
            background: var(--primary-dark);
        }
        
        .produk-card .jumlah-input {
            width: 60px;
            padding: 0.5rem;
            border-radius: var(--border-radius);
            border: none;
            background-color: #2b2b2b;
            color: var(--text-light);
            text-align: center;
            margin-top: 0.5rem;
        }
        
        .no-products {
            grid-column: 1/-1;
            text-align: center;
            padding: 2rem;
            color: var(--text-muted);
        }
        
        /* Modal */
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
        
        /* Notifikasi */
        .notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: var(--primary);
            color: var(--bg-dark);
            padding: 1rem;
            border-radius: var(--border-radius);
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.3);
            display: none;
            z-index: 3000;
        }
        
        .notification.error {
            background: var(--wishlist);
        }
        
        /* Reseller Features */
        .reseller-price {
            color: var(--secondary);
            font-weight: bold;
            margin-top: 0.3rem;
        }
        
        .reseller-label {
            background: var(--reseller-badge);
            color: var(--bg-dark);
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: bold;
            display: inline-block;
            margin-top: 0.5rem;
        }
        
        .upload-design-btn {
            background: var(--secondary);
            color: white;
            border: none;
            padding: 0.5rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            margin-top: 0.5rem;
            width: 100%;
            font-weight: bold;
            transition: background 0.3s;
        }
        
        .upload-design-btn:hover {
            background: var(--secondary-dark);
        }
        
        .quick-add-btn {
            background: var(--primary);
            color: var(--bg-dark);
            border: none;
            padding: 0.5rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            margin-top: 0.5rem;
            width: 100%;
            font-weight: bold;
            transition: background 0.3s;
        }
        
        .quick-add-btn:hover {
            background: var(--primary-dark);
        }
        
        .produk-link {
            text-decoration: none;
            color: inherit;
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
            <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
            <a href="shop.php" class="nav-link active"><i class="fas fa-store"></i> Shop</a>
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
        <!-- Saldo Info -->
        <div class="saldo-info">
            <div>
                <div class="saldo-label">Saldo Reseller Anda</div>
                <div class="saldo-amount">Rp<?= number_format($user['saldo'], 0, ',', '.') ?></div>
            </div>
            <button class="top-up-btn" onclick="window.location.href='topup.php'">
                <i class="fas fa-plus"></i> Top Up
            </button>
        </div>

        <h1>Katalog Produk</h1>

        <!-- Filter Bar -->
        <form class="filter-bar" method="GET">
            <input type="text" name="search" placeholder="Cari produk..." value="<?= htmlspecialchars($search) ?>">
            <select name="kategori">
                <option <?= $kategori_filter == 'Semua' ? 'selected' : '' ?>>Semua</option>
                <?php foreach (array_unique(array_column($produk, 'kategori')) as $kat): ?>
                    <option <?= $kategori_filter == $kat ? 'selected' : '' ?>><?= $kat ?></option>
                <?php endforeach; ?>
            </select>
            <select name="sort">
                <option value="">Urutkan</option>
                <option value="nama" <?= $sort == 'nama' ? 'selected' : '' ?>>Nama A-Z</option>
                <option value="harga" <?= $sort == 'harga' ? 'selected' : '' ?>>Harga Termurah</option>
            </select>
            <button type="submit">Terapkan Filter</button>
        </form>

        <!-- Product Grid -->
        <div class="produk-grid">
            <?php foreach ($filtered as $p): ?>
                <div class="produk-card">
                    <button class="wishlist-btn <?= in_array($p['id'], $_SESSION['wishlist']) ? 'active' : '' ?>" 
                            data-id="<?= $p['id'] ?>">
                        <i class="<?= in_array($p['id'], $_SESSION['wishlist']) ? 'fas' : 'far' ?> fa-heart"></i>
                    </button>
                    
                    <a href="product_detail.php?id=<?= $p['id'] ?>" class="produk-link">
                        <img src="<?= $p['gambar'] ?>" alt="<?= $p['nama'] ?>">
                        <h3><?= $p['nama'] ?></h3>
                    </a>
                    <p class="kategori"><?= $p['kategori'] ?></p>
                    <p class="harga">Harga: Rp<?= number_format($p['harga'], 0, ',', '.') ?></p>
                    <p class="reseller-price">Harga Reseller: Rp<?= number_format($p['harga'] * 0.8, 0, ',', '.') ?></p>
                    <span class="reseller-label">DISKON 20%</span>
                    
                    <button class="quick-add-btn" data-id="<?= $p['id'] ?>">
                        <i class="fas fa-cart-plus"></i> Tambah Cepat
                    </button>
                    
                    <button class="upload-design-btn" onclick="window.location.href='product_detail.php?id=<?= $p['id'] ?>'">
                        <i class="fas fa-upload"></i> Upload Design
                    </button>
                </div>
            <?php endforeach; ?>
            <?php if (empty($filtered)): ?>
                <div class="no-products">Produk tidak ditemukan. Coba kata kunci atau kategori lain.</div>
            <?php endif; ?>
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

    <!-- Notifikasi -->
    <div class="notification" id="notification"></div>
</body>
 <!-- Tambahkan script berikut di bagian bawah sebelum </body> -->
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
        fetch('shop.php?action=get_cart_count')
            .then(response => response.json())
            .then(data => {
                document.querySelector('.cart-count').textContent = data.total;
            });
    }
    
    // Fungsi untuk update counter wishlist
    function updateWishlistCount() {
        fetch('shop.php?action=get_wishlist_count')
            .then(response => response.json())
            .then(data => {
                document.querySelector('.wishlist-count').textContent = data.total;
            });
    }
    
    // Fungsi untuk toggle wishlist
    function toggleWishlist(productId, button) {
        const formData = new FormData();
        formData.append('produk_id', productId);
        
        fetch('shop.php?action=toggle_wishlist', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const heartIcon = button.querySelector('i');
                
                if (data.in_wishlist) {
                    button.classList.add('active');
                    heartIcon.classList.replace('far', 'fas');
                    showNotification('Ditambahkan ke wishlist');
                } else {
                    button.classList.remove('active');
                    heartIcon.classList.replace('fas', 'far');
                    showNotification('Dihapus dari wishlist');
                }
                
                updateWishlistCount();
            } else {
                showNotification(data.message || 'Gagal memperbarui wishlist', false);
            }
        });
    }
    
    // Fungsi untuk tambah ke keranjang
    function addToCart(productId, quantity = 1) {
        const formData = new FormData();
        formData.append('produk_id', productId);
        formData.append('jumlah', quantity);
        
        fetch('shop.php?action=add_to_cart', {
            method: 'POST',
            body: formData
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
    }
    
    // Fungsi untuk load konten keranjang
    function loadCartContent() {
        fetch('shop.php?action=get_cart_content')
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
        fetch('shop.php?action=get_wishlist_content')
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
                
                fetch('shop.php?action=update_cart', {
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
                
                fetch('shop.php?action=remove_item', {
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
                const wishlistBtn = document.querySelector(`.wishlist-btn[data-id="${productId}"]`);
                
                if (wishlistBtn) {
                    toggleWishlist(productId, wishlistBtn);
                    loadWishlistContent();
                }
            });
        });
        
        // Add to cart from wishlist
        document.querySelectorAll('.add-to-cart-from-wishlist').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.dataset.id;
                addToCart(productId);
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
    
    // Inisialisasi saat halaman dimuat
    document.addEventListener('DOMContentLoaded', function() {
        // Setup tombol wishlist
        document.querySelectorAll('.wishlist-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const productId = this.dataset.id;
                toggleWishlist(productId, this);
            });
        });
        
        // Setup tombol tambah cepat
        document.querySelectorAll('.quick-add-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const productId = this.dataset.id;
                addToCart(productId);
            });
        });
        
        // Setup modal
        setupCartModal();
        setupWishlistModal();
        
        // Setup tombol aksi keranjang
        document.getElementById('clearCart').addEventListener('click', function() {
            if (confirm('Apakah Anda yakin ingin mengosongkan keranjang belanja?')) {
                fetch('shop.php?action=clear_cart')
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
                    fetch('shop.php?action=add_to_cart', {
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
    });
</script>
</html>