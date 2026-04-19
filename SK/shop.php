<?php
session_start();

// Redirect ke login jika belum login
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Data produk
$produk = [
    ['id' => 1, 'nama' => 'Kaos Hitam Polos', 'kategori' => 'Baju', 'harga' => 85000, 'gambar' => 'https://via.placeholder.com/200x200?text=Baju+1'],
    ['id' => 2, 'nama' => 'Hoodie Navy', 'kategori' => 'Hoodie', 'harga' => 150000, 'gambar' => 'https://via.placeholder.com/200x200?text=Hoodie+1'],
    ['id' => 3, 'nama' => 'Topi Trucker', 'kategori' => 'Topi', 'harga' => 55000, 'gambar' => 'https://via.placeholder.com/200x200?text=Topi+1'],
    ['id' => 4, 'nama' => 'Sabuk Kanvas', 'kategori' => 'Sabuk', 'harga' => 45000, 'gambar' => 'https://via.placeholder.com/200x200?text=Sabuk+1'],
    ['id' => 5, 'nama' => 'Tumbler Custom', 'kategori' => 'Tumbler', 'harga' => 65000, 'gambar' => 'https://via.placeholder.com/200x200?text=Tumbler+1'],
    ['id' => 6, 'nama' => 'Korek Api Gas', 'kategori' => 'Korek Api', 'harga' => 25000, 'gambar' => 'https://via.placeholder.com/200x200?text=Korek+1'],
];

// Data user (simulasi)
$user = [
    'nama' => $_SESSION['username'],
    'saldo' => 1250000,
    'avatar' => 'https://via.placeholder.com/40x40?text=' . substr($_SESSION['username'], 0, 1)
];

// Inisialisasi keranjang dan wishlist jika belum ada
if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

if (!isset($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

// Handle AJAX request
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'get_cart_count':
            $total = array_sum(array_column($_SESSION['keranjang'], 'jumlah'));
            header('Content-Type: application/json');
            echo json_encode(['total' => $total]);
            exit();
            
        case 'get_wishlist_count':
            $total = count($_SESSION['wishlist']);
            header('Content-Type: application/json');
            echo json_encode(['total' => $total]);
            exit();
            
        case 'add_to_cart':
            if (isset($_POST['produk_id'])) {
                $produk_id = $_POST['produk_id'];
                $jumlah = $_POST['jumlah'] ?? 1;
                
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
                            'gambar' => $produk_dipilih['gambar']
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
                $produk_id = $_POST['produk_id'];
                
                $produk_dipilih = array_filter($produk, fn($p) => $p['id'] == $produk_id);
                $produk_dipilih = reset($produk_dipilih);
                
                if ($produk_dipilih) {
                    if (in_array($produk_id, $_SESSION['wishlist'])) {
                        // Hapus dari wishlist
                        $_SESSION['wishlist'] = array_diff($_SESSION['wishlist'], [$produk_id]);
                        echo json_encode(['success' => true, 'in_wishlist' => false]);
                    } else {
                        // Tambah ke wishlist
                        $_SESSION['wishlist'][] = $produk_id;
                        echo json_encode(['success' => true, 'in_wishlist' => true]);
                    }
                } else {
                    echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan']);
                }
                exit();
            }
            break;
            
        case 'update_cart':
            if (isset($_POST['item_id'])) {
                $item_id = $_POST['item_id'];
                $new_qty = $_POST['new_qty'];
                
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
                $item_id = $_POST['item_id'];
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
    }
}

// Handle form submission (non-AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['tambah_keranjang'])) {
        $produk_id = $_POST['produk_id'];
        $jumlah = $_POST['jumlah'] ?? 1;
        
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
                    'gambar' => $produk_dipilih['gambar']
                ];
            }
            $pesan_sukses = "Produk berhasil ditambahkan ke keranjang!";
        }
    }
}

// Hitung total item di keranjang dan wishlist
$total_keranjang = array_sum(array_column($_SESSION['keranjang'], 'jumlah'));
$total_wishlist = count($_SESSION['wishlist']);

// Filter produk
$search = $_GET['search'] ?? '';
$kategori_filter = $_GET['kategori'] ?? 'Semua';
$sort = $_GET['sort'] ?? '';

// Filter dan cari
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
            --bg-dark: #0f0f0f;
            --bg-darker: #1a1a1a;
            --bg-card: #1c1c1c;
            --text-light: #ffffff;
            --text-muted: #cccccc;
            --border-radius: 8px;
            --wishlist: #ff7675;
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
            transition: color 0.3s;
            z-index: 2;
        }
        
        .wishlist-btn.active {
            color: var(--wishlist);
        }
        
        .wishlist-btn:hover {
            color: var(--wishlist);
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
        
        /* Modal Keranjang */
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
        
        .cart-items {
            margin-bottom: 1.5rem;
        }
        
        .cart-item {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #333;
        }
        
        .cart-item-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: var(--border-radius);
        }
        
        .cart-item-details {
            flex: 1;
        }
        
        .cart-item-title {
            margin: 0 0 0.5rem;
        }
        
        .cart-item-price {
            color: var(--primary);
            font-weight: bold;
        }
        
        .cart-item-actions {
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
        
        .cart-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .cart-btn {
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
        <a href="shop.php" class="nav-logo">MyShop</a>
        
        <div class="nav-menu">
            <a href="shop.php" class="nav-link active"><i class="fas fa-store"></i> Shop</a>
            <a href="history.php" class="nav-link"><i class="fas fa-history"></i> History</a>
            <a href="wishlist.php" class="nav-link"><i class="fas fa-heart"></i> Wishlist</a>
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
                        <span class="profile-name"><?= htmlspecialchars($user['nama']) ?></span>
                        <span class="profile-saldo">Saldo: Rp<?= number_format($user['saldo'], 0, ',', '.') ?></span>
                    </div>
                    <ul class="profile-menu">
                        <li><a href="profil.php"><i class="fas fa-user"></i> Profil</a></li>
                        <li><a href="topup.php"><i class="fas fa-wallet"></i> Top Up</a></li>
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
                <div class="saldo-label">Saldo Anda</div>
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
                        <i class="fas fa-heart"></i>
                    </button>
                    
                    <img src="<?= $p['gambar'] ?>" alt="<?= $p['nama'] ?>">
                    <h3><?= $p['nama'] ?></h3>
                    <p class="kategori"><?= $p['kategori'] ?></p>
                    <p class="harga">Rp<?= number_format($p['harga'], 0, ',', '.') ?></p>
                    
                    <form method="POST" class="add-to-cart-form">
                        <input type="hidden" name="produk_id" value="<?= $p['id'] ?>">
                        <input type="number" name="jumlah" value="1" min="1" class="jumlah-input">
                        <button type="submit" name="tambah_keranjang" class="beli-btn">
                            <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
            <?php if (empty($filtered)): ?>
                <div class="no-products">Produk tidak ditemukan. Coba kata kunci atau kategori lain.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Keranjang -->
    <div class="modal" id="cartModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title"><i class="fas fa-shopping-cart"></i> Keranjang Belanja</h2>
                <button class="close-modal">&times;</button>
            </div>
            
            <div class="cart-items">
                <?php if (empty($_SESSION['keranjang'])): ?>
                    <p>Keranjang belanja Anda kosong</p>
                <?php else: ?>
                    <?php foreach ($_SESSION['keranjang'] as $item): ?>
                        <div class="cart-item" data-id="<?= $item['id'] ?>">
                            <img src="<?= $item['gambar'] ?>" alt="<?= $item['nama'] ?>" class="cart-item-img">
                            <div class="cart-item-details">
                                <h3 class="cart-item-title"><?= $item['nama'] ?></h3>
                                <p class="cart-item-price">Rp<?= number_format($item['harga'], 0, ',', '.') ?> x <?= $item['jumlah'] ?></p>
                                <div class="cart-item-actions">
                                    <input type="number" value="<?= $item['jumlah'] ?>" min="1" class="cart-item-qty">
                                    <button class="remove-item"><i class="fas fa-trash"></i> Hapus</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="cart-total">
                Total: <span>Rp<?= number_format(array_sum(array_map(fn($item) => $item['harga'] * $item['jumlah'], $_SESSION['keranjang'])), 0, ',', '.') ?></span>
            </div>
            
            <div class="cart-actions">
                <button class="cart-btn cart-btn-clear" id="clearCart">Bersihkan Keranjang</button>
                <button class="cart-btn cart-btn-checkout" id="checkout">Checkout</button>
            </div>
        </div>
    </div>

    <!-- Modal Wishlist -->
    <div class="modal" id="wishlistModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title"><i class="fas fa-heart"></i> Wishlist Anda</h2>
                <button class="close-modal">&times;</button>
            </div>
            
            <div class="cart-items">
                <?php if (empty($_SESSION['wishlist'])): ?>
                    <p>Wishlist Anda kosong</p>
                <?php else: ?>
                    <?php 
                    $wishlist_items = array_filter($produk, fn($p) => in_array($p['id'], $_SESSION['wishlist']));
                    foreach ($wishlist_items as $item): ?>
                        <div class="cart-item" data-id="<?= $item['id'] ?>">
                            <img src="<?= $item['gambar'] ?>" alt="<?= $item['nama'] ?>" class="cart-item-img">
                            <div class="cart-item-details">
                                <h3 class="cart-item-title"><?= $item['nama'] ?></h3>
                                <p class="cart-item-price">Rp<?= number_format($item['harga'], 0, ',', '.') ?></p>
                                <div class="cart-item-actions">
                                    <form method="POST" class="add-to-cart-form">
                                        <input type="hidden" name="produk_id" value="<?= $item['id'] ?>">
                                        <input type="hidden" name="jumlah" value="1">
                                        <button type="submit" name="tambah_keranjang" class="beli-btn" style="width: auto; margin-top: 0;">
                                            <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
                                        </button>
                                    </form>
                                    <button class="remove-item remove-wishlist"><i class="fas fa-trash"></i> Hapus</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Notifikasi -->
    <div class="notification" id="notification"></div>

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
        
        // Tampilkan notifikasi jika ada pesan sukses dari PHP
        <?php if (isset($pesan_sukses)): ?>
            showNotification("<?= $pesan_sukses ?>");
        <?php endif; ?>
        
        // Fungsi untuk keranjang belanja dan wishlist
        document.addEventListener('DOMContentLoaded', function() {
            // Modal keranjang
            const cartButton = document.getElementById('cartButton');
            const cartModal = document.getElementById('cartModal');
            const closeModals = document.querySelectorAll('.close-modal');
            
            cartButton.addEventListener('click', function() {
                cartModal.style.display = 'flex';
            });
            
            // Modal wishlist
            const wishlistButton = document.getElementById('wishlistButton');
            const wishlistModal = document.getElementById('wishlistModal');
            
            wishlistButton.addEventListener('click', function() {
                wishlistModal.style.display = 'flex';
            });
            
            // Tutup modal
            closeModals.forEach(btn => {
                btn.addEventListener('click', function() {
                    this.closest('.modal').style.display = 'none';
                });
            });
            
            // Tutup modal ketika klik di luar
            window.addEventListener('click', function(event) {
                if (event.target.classList.contains('modal')) {
                    event.target.style.display = 'none';
                }
            });
            
            // Update jumlah item di keranjang dan wishlist
            function updateCartCounts() {
                // Update keranjang
                fetch('shop.php?action=get_cart_count')
                    .then(response => response.json())
                    .then(data => {
                        document.querySelector('.cart-count').textContent = data.total;
                    });
                
                // Update wishlist
                fetch('shop.php?action=get_wishlist_count')
                    .then(response => response.json())
                    .then(data => {
                        document.querySelector('.wishlist-count').textContent = data.total;
                    });
            }
            
            // Toggle wishlist
            document.querySelectorAll('.wishlist-btn').forEach(button => {
                button.addEventListener('click', function() {
                    const productId = this.dataset.id;
                    const formData = new FormData();
                    formData.append('produk_id', productId);
                    
                    fetch('shop.php?action=toggle_wishlist', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            this.classList.toggle('active');
                            showNotification(data.in_wishlist ? 'Ditambahkan ke wishlist' : 'Dihapus dari wishlist');
                            updateCartCounts();
                        } else {
                            showNotification(data.message || 'Gagal memperbarui wishlist', false);
                        }
                    });
                });
            });
            
            // Handle form tambah ke keranjang (AJAX)
            const addToCartForms = document.querySelectorAll('.add-to-cart-form');
            addToCartForms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const formData = new FormData(form);
                    
                    fetch('shop.php?action=add_to_cart', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showNotification('Produk berhasil ditambahkan ke keranjang!');
                            updateCartCounts();
                        } else {
                            showNotification('Gagal menambahkan produk: ' + data.message, false);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showNotification('Terjadi kesalahan saat menambahkan ke keranjang', false);
                    });
                });
            });
            
            // Update quantity item di keranjang
            document.querySelectorAll('.cart-item-qty').forEach(input => {
                input.addEventListener('change', function() {
                    const itemId = this.closest('.cart-item').dataset.id;
                    const newQty = this.value;
                    
                    const formData = new FormData();
                    formData.append('item_id', itemId);
                    formData.append('new_qty', newQty);
                    
                    fetch('shop.php?action=update_cart', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showNotification('Keranjang diperbarui');
                            setTimeout(() => {
                                location.reload();
                            }, 500);
                        } else {
                            showNotification('Gagal memperbarui keranjang', false);
                        }
                    });
                });
            });
            
            // Hapus item dari keranjang
            document.querySelectorAll('.remove-item:not(.remove-wishlist)').forEach(button => {
                button.addEventListener('click', function() {
                    const itemId = this.closest('.cart-item').dataset.id;
                    
                    const formData = new FormData();
                    formData.append('item_id', itemId);
                    
                    fetch('shop.php?action=remove_item', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showNotification('Item dihapus dari keranjang');
                            setTimeout(() => {
                                location.reload();
                            }, 500);
                        } else {
                            showNotification('Gagal menghapus item', false);
                        }
                    });
                });
            });
            
            // Hapus item dari wishlist
            document.querySelectorAll('.remove-wishlist').forEach(button => {
                button.addEventListener('click', function() {
                    const itemId = this.closest('.cart-item').dataset.id;
                    
                    const formData = new FormData();
                    formData.append('produk_id', itemId);
                    
                    fetch('shop.php?action=toggle_wishlist', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showNotification('Item dihapus dari wishlist');
                            setTimeout(() => {
                                location.reload();
                            }, 500);
                        } else {
                            showNotification('Gagal menghapus item', false);
                        }
                    });
                });
            });
            
            // Bersihkan keranjang
            document.getElementById('clearCart').addEventListener('click', function() {
                if (confirm('Apakah Anda yakin ingin mengosongkan keranjang belanja?')) {
                    fetch('shop.php?action=clear_cart')
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                showNotification('Keranjang berhasil dikosongkan');
                                setTimeout(() => {
                                    location.reload();
                                }, 500);
                            }
                        });
                }
            });
            
            // Checkout
            document.getElementById('checkout').addEventListener('click', function() {
                if (Object.keys(<?= json_encode($_SESSION['keranjang']) ?>).length === 0) {
                    showNotification('Keranjang belanja kosong', false);
                    return;
                }
                
                if (confirm('Apakah Anda yakin ingin checkout?')) {
                    // Simulasikan proses checkout
                    showNotification('Checkout berhasil!');
                    setTimeout(() => {
                        window.location.href = 'history.php';
                    }, 1500);
                }
            });
        });
    </script>
</body>
</html>