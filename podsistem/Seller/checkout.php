<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Initialize cart if not exists
if (!isset($_SESSION['keranjang']) || empty($_SESSION['keranjang'])) {
    header("Location: shop.php");
    exit();
}

// Data user (simulasi)
$user = [
    'nama' => $_SESSION['username'],
    'saldo' => 1250000,
    'avatar' => 'https://via.placeholder.com/40x40?text=' . substr($_SESSION['username'], 0, 1)
];

// Calculate cart total
$subtotal = 0;
$shipping = 15000; // Flat shipping rate
foreach ($_SESSION['keranjang'] as $item) {
    $subtotal += $item['harga'] * $item['jumlah'];
}
$total = $subtotal + $shipping;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Checkout - ResellerPOD</title>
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
            --danger: #ff6b6b;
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
        
        .cart-icon {
            position: relative;
            color: var(--text-light);
            cursor: pointer;
        }
        
        .cart-count {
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
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .page-title {
            color: var(--primary);
            margin: 0;
        }
        
        /* Checkout Layout */
        .checkout-container {
            display: grid;
            grid-template-columns: 1fr;
            gap: 2rem;
        }
        
        @media (min-width: 992px) {
            .checkout-container {
                grid-template-columns: 2fr 1fr;
            }
        }
        
        /* Shipping Address */
        .shipping-section {
            background: var(--bg-darker);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
        }
        
        .section-title {
            color: var(--primary);
            margin-top: 0;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .address-form {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
        }
        
        @media (min-width: 768px) {
            .address-form {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-muted);
        }
        
        input, textarea, select {
            width: 100%;
            padding: 0.8rem;
            background: var(--bg-dark);
            border: 1px solid #333;
            border-radius: var(--border-radius);
            color: var(--text-light);
        }
        
        /* Payment Method */
        .payment-section {
            background: var(--bg-darker);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
        }
        
        .payment-methods {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .payment-method {
            display: flex;
            align-items: center;
            padding: 1rem;
            background: var(--bg-card);
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .payment-method:hover {
            border-color: var(--primary);
        }
        
        .payment-method.active {
            border: 1px solid var(--primary);
            background-color: rgba(0, 184, 148, 0.1);
        }
        
        .payment-method input {
            width: auto;
            margin-right: 1rem;
        }
        
        .payment-method-details {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .payment-icon {
            font-size: 1.5rem;
            color: var(--primary);
        }
        
        /* Order Summary */
        .order-summary {
            background: var(--bg-darker);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            position: sticky;
            top: 1rem;
        }
        
        .summary-title {
            color: var(--primary);
            margin-top: 0;
            margin-bottom: 1.5rem;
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
        
        .cart-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .cart-item-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: var(--border-radius);
        }
        
        .cart-item-details {
            flex: 1;
        }
        
        .cart-item-title {
            margin: 0 0 0.3rem;
            font-size: 0.95rem;
        }
        
        .cart-item-price {
            color: var(--primary);
            font-weight: bold;
        }
        
        .cart-item-meta {
            color: var(--text-muted);
            font-size: 0.85rem;
        }
        
        .summary-totals {
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #333;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .summary-label {
            color: var(--text-muted);
        }
        
        .summary-value {
            font-weight: bold;
        }
        
        .summary-total {
            font-size: 1.1rem;
            color: var(--primary);
            margin-top: 1rem;
        }
        
        /* Checkout Actions */
        .checkout-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .checkout-btn {
            flex: 1;
            padding: 1rem;
            border-radius: var(--border-radius);
            border: none;
            font-weight: bold;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            text-decoration: none;
        }
        
        .cancel-btn {
            background: var(--bg-card);
            color: var(--text-light);
        }
        
        .cancel-btn:hover {
            background: #2b2b2b;
        }
        
        .place-order-btn {
            background: var(--primary);
            color: var(--bg-dark);
        }
        
        .place-order-btn:hover {
            background: var(--primary-dark);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-muted);
        }
        
        .empty-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--primary);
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
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .checkout-actions {
                flex-direction: column;
            }
            
            .checkout-btn {
                width: 100%;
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
            <a href="topup.php" class="nav-link"><i class="fas fa-wallet"></i> Top Up</a>
        </div>
        
        <div class="nav-right">
            <div class="user-profile">
                <img src="<?= $user['avatar'] ?>" alt="Profile" class="user-avatar">
                <div class="profile-dropdown">
                    <div class="profile-info">
                        <span class="profile-name"><?= htmlspecialchars($user['nama']) ?></span>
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
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title"><i class="fas fa-shopping-bag"></i> Checkout</h1>
        </div>

        <div class="checkout-container">
            <!-- Left Column - Shipping and Payment -->
            <div class="checkout-main">
                <!-- Shipping Address -->
                <section class="shipping-section">
                    <h2 class="section-title"><i class="fas fa-truck"></i> Alamat Pengiriman</h2>
                    <form class="address-form">
                        <div class="form-group">
                            <label for="nama">Nama Penerima</label>
                            <input type="text" id="nama" value="<?= htmlspecialchars($user['nama']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="telepon">Nomor Telepon</label>
                            <input type="tel" id="telepon" placeholder="0812-3456-7890" required>
                        </div>
                        <div class="form-group full-width">
                            <label for="alamat">Alamat Lengkap</label>
                            <textarea id="alamat" rows="3" placeholder="Jl. Contoh No. 123, RT/RW 001/002" required></textarea>
                        </div>
                        <div class="form-group">
                            <label for="provinsi">Provinsi</label>
                            <select id="provinsi" required>
                                <option value="">Pilih Provinsi</option>
                                <option value="jawa-barat">Jawa Barat</option>
                                <option value="jawa-tengah">Jawa Tengah</option>
                                <option value="jawa-timur">Jawa Timur</option>
                                <option value="dki-jakarta">DKI Jakarta</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="kota">Kota/Kabupaten</label>
                            <select id="kota" required>
                                <option value="">Pilih Kota/Kabupaten</option>
                                <option value="bandung">Bandung</option>
                                <option value="jakarta">Jakarta</option>
                                <option value="surabaya">Surabaya</option>
                                <option value="semarang">Semarang</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="kecamatan">Kecamatan</label>
                            <input type="text" id="kecamatan" required>
                        </div>
                        <div class="form-group">
                            <label for="kode-pos">Kode Pos</label>
                            <input type="text" id="kode-pos" placeholder="12345" required>
                        </div>
                    </form>
                </section>

                <!-- Payment Method -->
                <section class="payment-section">
                    <h2 class="section-title"><i class="fas fa-credit-card"></i> Metode Pembayaran</h2>
                    <div class="payment-methods">
                        <label class="payment-method active">
                            <input type="radio" name="payment-method" value="saldo" checked>
                            <div class="payment-method-details">
                                <div class="payment-icon"><i class="fas fa-wallet"></i></div>
                                <div>
                                    <div>Saldo Reseller</div>
                                    <small class="text-muted">Saldo tersedia: Rp<?= number_format($user['saldo'], 0, ',', '.') ?></small>
                                </div>
                            </div>
                        </label>
                        <label class="payment-method">
                            <input type="radio" name="payment-method" value="transfer">
                            <div class="payment-method-details">
                                <div class="payment-icon"><i class="fas fa-university"></i></div>
                                <div>
                                    <div>Transfer Bank</div>
                                    <small class="text-muted">BCA, Mandiri, BRI, BNI</small>
                                </div>
                            </div>
                        </label>
                        <label class="payment-method">
                            <input type="radio" name="payment-method" value="cod">
                            <div class="payment-method-details">
                                <div class="payment-icon"><i class="fas fa-money-bill-wave"></i></div>
                                <div>
                                    <div>Cash on Delivery (COD)</div>
                                    <small class="text-muted">Bayar saat barang diterima</small>
                                </div>
                            </div>
                        </label>
                    </div>
                </section>
            </div>

            <!-- Right Column - Order Summary -->
            <aside class="order-summary">
                <h2 class="summary-title"><i class="fas fa-receipt"></i> Ringkasan Pesanan</h2>
                
                <div class="cart-items">
                    <?php foreach ($_SESSION['keranjang'] as $item): ?>
                        <div class="cart-item">
                            <img src="<?= $item['gambar'] ?>" alt="<?= $item['nama'] ?>" class="cart-item-img">
                            <div class="cart-item-details">
                                <div class="cart-item-title"><?= $item['nama'] ?></div>
                                <div class="cart-item-price">Rp<?= number_format($item['harga'], 0, ',', '.') ?></div>
                                <div class="cart-item-meta"><?= $item['jumlah'] ?> x Rp<?= number_format($item['harga'], 0, ',', '.') ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="summary-totals">
                    <div class="summary-row">
                        <span class="summary-label">Subtotal</span>
                        <span class="summary-value">Rp<?= number_format($subtotal, 0, ',', '.') ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Ongkos Kirim</span>
                        <span class="summary-value">Rp<?= number_format($shipping, 0, ',', '.') ?></span>
                    </div>
                    <div class="summary-row summary-total">
                        <span class="summary-label">Total</span>
                        <span class="summary-value">Rp<?= number_format($total, 0, ',', '.') ?></span>
                    </div>
                </div>
                
                <div class="checkout-actions">
                    <a href="shop.php" class="checkout-btn cancel-btn">
                        <i class="fas fa-times"></i> Batalkan
                    </a>
                    <button class="checkout-btn place-order-btn" id="placeOrder">
                        <i class="fas fa-check"></i> Pesan Sekarang
                    </button>
                </div>
            </aside>
        </div>
    </div>

    <script>
        // Payment method selection
        document.querySelectorAll('.payment-method').forEach(method => {
            method.addEventListener('click', function() {
                document.querySelectorAll('.payment-method').forEach(m => {
                    m.classList.remove('active');
                });
                this.classList.add('active');
            });
        });
        
        // Place order button
        document.getElementById('placeOrder').addEventListener('click', function() {
            // In a real application, this would submit the form to the server
            alert('Pesanan berhasil dibuat!');
            // Clear cart and redirect to order confirmation
            window.location.href = 'order_confirmation.php';
        });
        
        // Cancel button already links back to shop.php
    </script>
</body>
</html>