<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// User data
$user = [
    'nama' => $_SESSION['username'],
    'saldo' => $_SESSION['saldo'] ?? 1250000,
    'avatar' => 'https://via.placeholder.com/40x40?text=' . substr($_SESSION['username'], 0, 1)
];

// Initialize cart and wishlist
if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

if (!isset($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}


// Payment methods
$payment_methods = [
    [
        'id' => 'bca',
        'name' => 'Bank BCA',
        'logo' => 'https://via.placeholder.com/100x50?text=BCA',
        'account' => '1234567890',
        'account_name' => 'RESELLER POD STORE'
    ],
    [
        'id' => 'bri',
        'name' => 'Bank BRI',
        'logo' => 'https://via.placeholder.com/100x50?text=BRI',
        'account' => '9876543210',
        'account_name' => 'RESELLER POD STORE'
    ],
    [
        'id' => 'mandiri',
        'name' => 'Bank Mandiri',
        'logo' => 'https://via.placeholder.com/100x50?text=MANDIRI',
        'account' => '5678901234',
        'account_name' => 'RESELLER POD STORE'
    ],
    [
        'id' => 'dana',
        'name' => 'DANA',
        'logo' => 'https://via.placeholder.com/100x50?text=DANA',
        'account' => '081234567890',
        'account_name' => 'RESELLER POD STORE'
    ],
    [
        'id' => 'ovo',
        'name' => 'OVO',
        'logo' => 'https://via.placeholder.com/100x50?text=OVO',
        'account' => '081234567890',
        'account_name' => 'RESELLER POD STORE'
    ],
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (int) $_POST['amount'];
    $method = $_POST['payment_method'];
    
    // Validate amount
    if ($amount < 10000) {
        $error = "Minimum top-up adalah Rp10.000";
    } elseif ($amount > 5000000) {
        $error = "Maksimum top-up adalah Rp5.000.000";
    } else {
        // In a real application, you would process the payment here
        // For demo purposes, we'll just add to the balance
        $_SESSION['saldo'] = $user['saldo'] + $amount;
        $success = "Top-up sebesar Rp" . number_format($amount, 0, ',', '.') . " berhasil!";
        $user['saldo'] = $_SESSION['saldo']; // Update displayed balance
    }
}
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Top Up Saldo - ResellerPOD</title>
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
            max-width: 800px;
            margin: auto;
        }
        
        .saldo-info {
            background: var(--bg-darker);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .saldo-label {
            font-size: 1rem;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
        }
        
        .saldo-amount {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary);
            margin: 0.5rem 0;
        }
        
        /* Top Up Form */
        .topup-form {
            background: var(--bg-darker);
            padding: 2rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
        }
        
        .form-title {
            color: var(--primary);
            margin-top: 0;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }
        
        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border-radius: var(--border-radius);
            border: none;
            background-color: #2b2b2b;
            color: var(--text-light);
            font-size: 1rem;
        }
        
        .amount-options {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .amount-option {
            background: #2b2b2b;
            border: 1px solid #444;
            border-radius: var(--border-radius);
            padding: 0.8rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .amount-option:hover {
            border-color: var(--primary);
        }
        
        .amount-option.active {
            background: var(--primary);
            color: var(--bg-dark);
            border-color: var(--primary);
            font-weight: bold;
        }
        
        .payment-methods {
            margin-top: 1rem;
        }
        
        .payment-method {
            display: flex;
            align-items: center;
            padding: 1rem;
            background: #2b2b2b;
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            border: 1px solid transparent;
        }
        
        .payment-method:hover {
            border-color: #555;
        }
        
        .payment-method.active {
            border-color: var(--primary);
            background: rgba(0, 184, 148, 0.1);
        }
        
        .payment-logo {
            width: 80px;
            height: 40px;
            object-fit: contain;
            margin-right: 1rem;
        }
        
        .payment-details {
            flex: 1;
        }
        
        .payment-name {
            font-weight: bold;
            margin-bottom: 0.3rem;
        }
        
        .payment-account {
            font-size: 0.9rem;
            color: var(--text-muted);
        }
        
        .submit-btn {
            background: var(--primary);
            color: var(--bg-dark);
            border: none;
            padding: 1rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: bold;
            font-size: 1rem;
            width: 100%;
            transition: background 0.3s;
            margin-top: 1rem;
        }
        
        .submit-btn:hover {
            background: var(--primary-dark);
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

        .cart-btn, .wishlist-btn {
            padding: 0.7rem 1.5rem;
            border-radius: var(--border-radius);
            border: none;
            cursor: pointer;
            font-weight: bold;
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

        /* Notifications */
        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1.5rem;
            font-weight: bold;
        }
        
        .alert-error {
            background-color: rgba(255, 118, 117, 0.2);
            color: var(--error);
            border-left: 4px solid var(--error);
        }
        
        .alert-success {
            background-color: rgba(85, 239, 196, 0.2);
            color: var(--success);
            border-left: 4px solid var(--success);
        }
        
        /* Instructions */
        .instructions {
            background: var(--bg-darker);
            padding: 1.5rem;
            border-radius: var(--border-radius);
        }
        
        .instructions-title {
            color: var(--primary);
            margin-top: 0;
            margin-bottom: 1rem;
        }
        
        .steps {
            padding-left: 1.5rem;
        }
        
        .steps li {
            margin-bottom: 0.8rem;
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
            
            .amount-options {
                grid-template-columns: repeat(2, 1fr);
            }

                        
            .modal-content {
                width: 95%;
                padding: 1rem;
            }

            .nav-right {
                width: 100%;
                justify-content: space-between;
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
            <a href="shop.php" class="nav-link"><i class="fas fa-store"></i> Shop</a>
            <a href="designs.php" class="nav-link"><i class="fas fa-palette"></i> My Designs</a>
            <a href="history.php" class="nav-link"><i class="fas fa-history"></i> History</a>
            <a href="topup.php" class="nav-link active"><i class="fas fa-wallet"></i> Top Up</a>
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
            <div class="saldo-label">Saldo Anda Sekarang</div>
            <div class="saldo-amount">Rp<?= number_format($user['saldo'], 0, ',', '.') ?></div>
        </div>
        
        <!-- Error/Success Messages -->
        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= $success ?>
            </div>
        <?php endif; ?>
        
        <!-- Top Up Form -->
        <form class="topup-form" method="POST">
            <h2 class="form-title"><i class="fas fa-coins"></i> Top Up Saldo</h2>
            
            <div class="form-group">
                <label for="amount" class="form-label">Jumlah Top Up</label>
                <input type="number" id="amount" name="amount" class="form-control" 
                       placeholder="Masukkan jumlah (min Rp10.000)" min="10000" max="5000000" required>
                
                <div class="amount-options">
                    <div class="amount-option" data-amount="10000">Rp10.000</div>
                    <div class="amount-option" data-amount="50000">Rp50.000</div>
                    <div class="amount-option" data-amount="100000">Rp100.000</div>
                    <div class="amount-option" data-amount="200000">Rp200.000</div>
                    <div class="amount-option" data-amount="500000">Rp500.000</div>
                    <div class="amount-option" data-amount="1000000">Rp1.000.000</div>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Metode Pembayaran</label>
                <div class="payment-methods">
                    <?php foreach ($payment_methods as $method): ?>
                        <div class="payment-method" data-method="<?= $method['id'] ?>">
                            <img src="<?= $method['logo'] ?>" alt="<?= $method['name'] ?>" class="payment-logo">
                            <div class="payment-details">
                                <div class="payment-name"><?= $method['name'] ?></div>
                                <div class="payment-account"><?= $method['account'] ?> - <?= $method['account_name'] ?></div>
                            </div>
                            <input type="radio" name="payment_method" value="<?= $method['id'] ?>" required 
                                   style="display: none;">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <button type="submit" class="submit-btn">
                <i class="fas fa-paper-plane"></i> Konfirmasi Top Up
            </button>
        </form>
        
        <!-- Instructions -->
        <div class="instructions">
            <h3 class="instructions-title"><i class="fas fa-info-circle"></i> Cara Top Up Saldo</h3>
            <ol class="steps">
                <li>Masukkan jumlah saldo yang ingin di-top up</li>
                <li>Pilih metode pembayaran yang diinginkan</li>
                <li>Lakukan transfer sesuai dengan nominal ke rekening yang tertera</li>
                <li>Saldo akan otomatis ditambahkan setelah pembayaran dikonfirmasi</li>
                <li>Proses konfirmasi membutuhkan waktu maksimal 1x24 jam</li>
            </ol>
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
        fetch('topup.php?action=get_cart_count')
            .then(response => response.json())
            .then(data => {
                document.querySelector('.cart-count').textContent = data.total;
            });
    }
    
    // Fungsi untuk update counter wishlist
    function updateWishlistCount() {
        fetch('topup.php?action=get_wishlist_count')
            .then(response => response.json())
            .then(data => {
                document.querySelector('.wishlist-count').textContent = data.total;
            });
    }
    
    // Fungsi untuk load konten keranjang
    function loadCartContent() {
        fetch('topup.php?action=get_cart_content')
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
        fetch('topup.php?action=get_wishlist_content')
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
                
                fetch('topup.php?action=update_cart', {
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
                
                fetch('topup.php?action=remove_item', {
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
                
                fetch('topup.php?action=toggle_wishlist', {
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
                
                fetch('topup.php?action=add_to_cart', {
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
                fetch('topup.php?action=clear_cart')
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
                    fetch('topup.php?action=add_to_cart', {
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

            // Amount option selection
        document.querySelectorAll('.amount-option').forEach(option => {
            option.addEventListener('click', function() {
                // Remove active class from all options
                document.querySelectorAll('.amount-option').forEach(opt => {
                    opt.classList.remove('active');
                });
                
                // Add active class to clicked option
                this.classList.add('active');
                
                // Update amount input
                document.getElementById('amount').value = this.dataset.amount;
            });
        });
        
        // Payment method selection
        document.querySelectorAll('.payment-method').forEach(method => {
            method.addEventListener('click', function() {
                // Remove active class from all methods
                document.querySelectorAll('.payment-method').forEach(m => {
                    m.classList.remove('active');
                });
                
                // Add active class to clicked method
                this.classList.add('active');
                
                // Check the radio input
                this.querySelector('input[type="radio"]').checked = true;
            });
        });
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const amount = document.getElementById('amount').value;
            const method = document.querySelector('input[name="payment_method"]:checked');
            
            if (!amount || amount < 10000) {
                alert('Minimum top-up adalah Rp10.000');
                e.preventDefault();
                return false;
            }
            
            if (!method) {
                alert('Silakan pilih metode pembayaran');
                e.preventDefault();
                return false;
            }
            
            return true;
        });
</script>
</html>