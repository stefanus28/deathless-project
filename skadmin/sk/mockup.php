<?php
session_start();

// Redirect ke login jika belum login
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Data produk
$produk = [
    ['id' => 1, 'nama' => 'Kaos Hitam Polos', 'kategori' => 'Baju', 'harga' => 85000, 'gambar' => 'https://via.placeholder.com/500x500?text=Baju+1', 'deskripsi' => 'Kaos polos berkualitas tinggi dengan bahan katun 100% yang nyaman dipakai. Tersedia dalam berbagai ukuran dari S sampai XL.'],
    ['id' => 2, 'nama' => 'Hoodie Navy', 'kategori' => 'Hoodie', 'harga' => 150000, 'gambar' => 'https://via.placeholder.com/500x500?text=Hoodie+1', 'deskripsi' => 'Hoodie dengan bahan fleece tebal dan nyaman untuk cuaca dingin. Dilengkapi dengan kantong depan dan tali pengikat di bagian hood.'],
    ['id' => 3, 'nama' => 'Topi Trucker', 'kategori' => 'Topi', 'harga' => 55000, 'gambar' => 'https://via.placeholder.com/500x500?text=Topi+1', 'deskripsi' => 'Topi trucker dengan bagian depan kaku dan belakang mesh untuk sirkulasi udara. Gesper dapat disesuaikan.'],
    ['id' => 4, 'nama' => 'Sabuk Kanvas', 'kategori' => 'Sabuk', 'harga' => 45000, 'gambar' => 'https://via.placeholder.com/500x500?text=Sabuk+1', 'deskripsi' => 'Sabuk kanvas dengan gesper logam yang kuat dan tahan lama. Panjang dapat disesuaikan.'],
    ['id' => 5, 'nama' => 'Tumbler Custom', 'kategori' => 'Tumbler', 'harga' => 65000, 'gambar' => 'https://via.placeholder.com/500x500?text=Tumbler+1', 'deskripsi' => 'Tumbler stainless steel dengan lapisan ganda untuk menjaga suhu minuman. Kapasitas 500ml.'],
    ['id' => 6, 'nama' => 'Korek Api Gas', 'kategori' => 'Korek Api', 'harga' => 25000, 'gambar' => 'https://via.placeholder.com/500x500?text=Korek+1', 'deskripsi' => 'Korek api gas isi ulang dengan desain ergonomis. Tahan angin dan memiliki pengaturan api.'],
];

// Template designs
$templates = [
    ['id' => 'template1', 'nama' => 'Template Urban', 'gambar' => 'https://via.placeholder.com/200x200?text=Urban+Style', 'preview' => 'https://via.placeholder.com/400x400?text=Urban+Preview'],
    ['id' => 'template2', 'nama' => 'Template Minimalis', 'gambar' => 'https://via.placeholder.com/200x200?text=Minimal+Style', 'preview' => 'https://via.placeholder.com/400x400?text=Minimal+Preview'],
    ['id' => 'template3', 'nama' => 'Template Vintage', 'gambar' => 'https://via.placeholder.com/200x200?text=Vintage+Style', 'preview' => 'https://via.placeholder.com/400x400?text=Vintage+Preview'],
    ['id' => 'template4', 'nama' => 'Template Modern', 'gambar' => 'https://via.placeholder.com/200x200?text=Modern+Style', 'preview' => 'https://via.placeholder.com/400x400?text=Modern+Preview'],
];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_to_cart_with_mockup':
                $produk_id = (int)$_POST['produk_id'];
                $jumlah = (int)$_POST['jumlah'] ?? 1;
                $custom_design = $_POST['custom_design'] ?? null;
                $selected_template = $_POST['selected_template'] ?? null;
                $design_position = $_POST['design_position'] ?? 'center';
                $design_size = $_POST['design_size'] ?? 'medium';
                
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
                            'custom_design' => $custom_design,
                            'selected_template' => $selected_template,
                            'design_position' => $design_position,
                            'design_size' => $design_size,
                            'mockup_created' => true
                        ];
                    }
                    echo json_encode(['success' => true, 'message' => 'Produk berhasil ditambahkan dengan custom design!']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan']);
                }
                exit();
                
            case 'save_mockup_design':
                $_SESSION['mockup_design'] = [
                    'product_id' => $_POST['product_id'],
                    'design_file' => $_POST['design_file'] ?? null,
                    'template_id' => $_POST['template_id'] ?? null,
                    'position' => $_POST['position'] ?? 'center',
                    'size' => $_POST['size'] ?? 'medium',
                    'rotation' => $_POST['rotation'] ?? 0,
                    'created_at' => time()
                ];
                echo json_encode(['success' => true, 'message' => 'Design mockup berhasil disimpan']);
                exit();
        }
    }
}

// Ambil parameter dari URL
$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
$design_type = $_GET['design_type'] ?? '';
$template_id = $_GET['template_id'] ?? '';

// Cari produk yang dipilih
$produk_dipilih = array_filter($produk, fn($p) => $p['id'] == $product_id);
$produk_dipilih = reset($produk_dipilih);

if (!$produk_dipilih) {
    header("Location: shop.php");
    exit();
}

// Ambil informasi design
$design_info = null;
$design_source = '';

if ($design_type === 'upload' && isset($_SESSION['uploaded_design'])) {
    $design_info = $_SESSION['uploaded_design'];
    $design_source = $design_info['file_path'];
} elseif ($design_type === 'template' && $template_id) {
    $selected_template = array_filter($templates, fn($t) => $t['id'] == $template_id);
    $selected_template = reset($selected_template);
    if ($selected_template) {
        $design_info = $selected_template;
        $design_source = $selected_template['preview'];
    }
}

// Data user
$user = [
    'nama' => $_SESSION['username'],
    'saldo' => 1250000,
    'avatar' => 'https://via.placeholder.com/40x40?text=' . substr($_SESSION['username'], 0, 1)
];

// Inisialisasi keranjang dan wishlist
if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

if (!isset($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

// Hitung total item di keranjang dan wishlist
$total_keranjang = array_sum(array_column($_SESSION['keranjang'], 'jumlah'));
$total_wishlist = count($_SESSION['wishlist']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Mockup Preview - <?= $produk_dipilih['nama'] ?> - ResellerPOD</title>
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
        
        /* Container */
        .container {
            padding: 2rem;
            max-width: 1400px;
            margin: auto;
        }
        
        /* Breadcrumb */
        .breadcrumb {
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-muted);
        }
        
        .breadcrumb a {
            color: var(--primary);
            text-decoration: none;
        }
        
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        
        /* Header Section */
        .mockup-header {
            background: var(--bg-darker);
            padding: 2rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .mockup-header h1 {
            margin: 0 0 1rem;
            color: var(--primary);
            font-size: 2rem;
        }
        
        .mockup-header p {
            color: var(--text-muted);
            font-size: 1.1rem;
        }
        
        /* Main Content */
        .mockup-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }
        
        /* Mockup Preview */
        .mockup-preview {
            background: var(--bg-darker);
            padding: 2rem;
            border-radius: var(--border-radius);
            text-align: center;
        }
        
        .mockup-container {
            position: relative;
            max-width: 500px;
            margin: 0 auto 2rem;
            background: #f8f9fa;
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        }
        
        .product-mockup {
            position: relative;
            width: 100%;
            aspect-ratio: 1/1;
        }
        
        .product-base {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: var(--border-radius);
        }
        
        .design-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            max-width: 60%;
            max-height: 60%;
            z-index: 2;
            cursor: move;
            border: 2px dashed transparent;
            transition: all 0.3s;
        }
        
        .design-overlay:hover {
            border-color: var(--primary);
        }
        
        .design-overlay.active {
            border-color: var(--primary);
            box-shadow: 0 0 20px rgba(0, 184, 148, 0.3);
        }
        
        .design-image {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 4px;
        }
        
        /* Controls */
        .mockup-controls {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            justify-content: center;
            margin-bottom: 2rem;
        }
        
        .control-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            align-items: center;
        }
        
        .control-label {
            font-size: 0.9rem;
            color: var(--text-muted);
        }
        
        .control-btn {
            background: var(--bg-card);
            border: 1px solid #333;
            color: var(--text-light);
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .control-btn:hover,
        .control-btn.active {
            background: var(--primary);
            color: var(--bg-dark);
            border-color: var(--primary);
        }
        
        .size-slider,
        .rotation-slider {
            width: 100px;
            margin: 0 0.5rem;
        }
        
        /* Product Info Panel */
        .product-info-panel {
            background: var(--bg-darker);
            padding: 2rem;
            border-radius: var(--border-radius);
            height: fit-content;
            position: sticky;
            top: 100px;
        }
        
        .product-info h2 {
            margin: 0 0 1rem;
            color: var(--text-light);
        }
        
        .product-category {
            display: inline-block;
            background: #333;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        
        .product-price {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary);
            margin: 1rem 0;
        }
        
        .design-info {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            margin: 1.5rem 0;
        }
        
        .design-info h3 {
            margin: 0 0 1rem;
            color: var(--primary);
            font-size: 1.1rem;
        }
        
        .design-details {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            font-size: 0.9rem;
            color: var(--text-muted);
        }
        
        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin: 1.5rem 0;
        }
        
        .quantity-selector input {
            width: 60px;
            padding: 0.7rem;
            border-radius: var(--border-radius);
            border: none;
            background-color: #2b2b2b;
            color: var(--text-light);
            text-align: center;
        }
        
        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .btn {
            padding: 1rem 1.5rem;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: bold;
            font-size: 1rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            text-decoration: none;
        }
        
        .btn-primary {
            background: var(--primary);
            color: var(--bg-dark);
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        
        .btn-secondary {
            background: var(--bg-card);
            color: var(--text-light);
            border: 2px solid var(--primary);
        }
        
        .btn-secondary:hover {
            background: var(--primary);
            color: var(--bg-dark);
        }
        
        .btn-outline {
            background: transparent;
            color: var(--text-light);
            border: 2px solid #666;
        }
        
        .btn-outline:hover {
            border-color: var(--primary);
            color: var(--primary);
        }
        
        /* Notification */
        .notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: var(--primary);
            color: var(--bg-dark);
            padding: 1rem 2rem;
            border-radius: var(--border-radius);
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.3);
            display: none;
            z-index: 3000;
            font-weight: bold;
        }
        
        .notification.error {
            background: var(--wishlist);
        }
        
        .notification.success {
            background: var(--primary);
        }
        
        /* Loading */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 4000;
        }
        
        .loading-content {
            background: var(--bg-darker);
            padding: 2rem;
            border-radius: var(--border-radius);
            text-align: center;
            color: var(--text-light);
        }
        
        .loading-spinner {
            font-size: 2rem;
            color: var(--primary);
            animation: spin 1s linear infinite;
            margin-bottom: 1rem;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .mockup-content {
                grid-template-columns: 1fr;
            }
            
            .product-info-panel {
                position: static;
            }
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
                flex-wrap: wrap;
            }
            
            .nav-right {
                width: 100%;
                justify-content: space-between;
            }
            
            .container {
                padding: 1rem;
            }
            
            .mockup-preview {
                padding: 1rem;
            }
            
            .mockup-container {
                padding: 1rem;
            }
            
            .mockup-controls {
                flex-direction: column;
                align-items: center;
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
            <div class="wishlist-icon" onclick="window.location.href='wishlist.php'">
                <i class="fas fa-heart fa-lg"></i>
                <span class="wishlist-count"><?= $total_wishlist ?></span>
            </div>
            
            <div class="cart-icon" onclick="window.location.href='cart.php'">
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
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="shop.php"><i class="fas fa-store"></i> Shop</a>
            <i class="fas fa-chevron-right"></i>
            <a href="detail_product.php?id=<?= $produk_dipilih['id'] ?>"><?= $produk_dipilih['nama'] ?></a>
            <i class="fas fa-chevron-right"></i>
            <span>Mockup Preview</span>
        </div>

        <!-- Header -->
        <div class="mockup-header">
            <h1><i class="fas fa-eye"></i> Preview Mockup</h1>
            <p>Sesuaikan posisi dan ukuran desain Anda pada produk</p>
        </div>

        <!-- Main Content -->
        <div class="mockup-content">
            <!-- Mockup Preview -->
            <div class="mockup-preview">
                <div class="mockup-container">
                    <div class="product-mockup">
                        <img src="<?= $produk_dipilih['gambar'] ?>" alt="<?= $produk_dipilih['nama'] ?>" class="product-base">
                        <?php if ($design_source): ?>
                        <div class="design-overlay" id="designOverlay">
                            <img src="<?= $design_source ?>" alt="Design" class="design-image" id="designImage">
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Controls -->
                <div class="mockup-controls">
                    <div class="control-group">
                        <span class="control-label">Posisi</span>
                        <div>
                            <button class="control-btn position-btn active" data-position="center">Tengah</button>
                            <button class="control-btn position-btn" data-position="top">Atas</button>
                            <button class="control-btn position-btn" data-position="bottom">Bawah</button>
                        </div>
                    </div>

                    <div class="control-group">
                        <span class="control-label">Ukuran</span>
                        <div>
                            <button class="control-btn size-btn" data-size="small">Kecil</button>
                            <button class="control-btn size-btn active" data-size="medium">Sedang</button>
                            <button class="control-btn size-btn" data-size="large">Besar</button>
                        </div>
                    </div>

                    <div class="control-group">
                        <span class="control-label">Rotasi</span>
                        <input type="range" class="rotation-slider" id="rotationSlider" min="-180" max="180" value="0">
                        <span id="rotationValue">0°</span>
                    </div>

                    <div class="control-group">
                        <span class="control-label">Reset</span>
                        <button class="control-btn" id="resetBtn">
                            <i class="fas fa-undo"></i> Reset
                        </button>
                    </div>
                </div>
            </div>

            <!-- Product Info Panel -->
            <div class="product-info-panel">
                <h2><?= $produk_dipilih['nama'] ?></h2>
                <span class="product-category"><?= $produk_dipilih['kategori'] ?></span>
                <div class="product-price">Rp<?= number_format($produk_dipilih['harga'], 0, ',', '.') ?></div>

                <!-- Design Info -->
                <div class="design-info">
                    <h3><i class="fas fa-palette"></i> Informasi Design</h3>
                    <div class="design-details">
                        <?php if ($design_type === 'upload' && $design_info): ?>
                            <div><strong>Jenis:</strong> Upload Custom</div>
                            <div><strong>File:</strong> <?= htmlspecialchars($design_info['original_name']) ?></div>
                            <div><strong>Waktu Upload:</strong> <?= date('d/m/Y H:i', $design_info['upload_time']) ?></div>
                        <?php elseif ($design_type === 'template' && $design_info): ?>
                            <div><strong>Jenis:</strong> Template</div>
                            <div><strong>Template:</strong> <?= htmlspecialchars($design_info['nama']) ?></div>
                            <div><strong>Style:</strong> Professional Design</div>
                        <?php else: ?>
                            <div><strong>Jenis:</strong> Tidak ada design</div>
                        <?php endif; ?>
                        <div><strong>Posisi:</strong> <span id="currentPosition">Tengah</span></div>
                        <div><strong>Ukuran:</strong> <span id="currentSize">Sedang</span></div>
                        <div><strong>Rotasi:</strong> <span id="currentRotation">0°</span></div>
                    </div>
                </div>

                <!-- Quantity Selector -->
                <form id="mockupOrderForm">
                    <input type="hidden" name="produk_id" value="<?= $produk_dipilih['id'] ?>">
                    <input type="hidden" name="custom_design" value="<?= $design_type === 'upload' && $design_info ? $design_info['file_name'] : '' ?>">
                    <input type="hidden" name="selected_template" value="<?= $design_type === 'template' ? $template_id : '' ?>">
                    <input type="hidden" name="design_position" id="designPosition" value="center">
                    <input type="hidden" name="design_size" id="designSize" value="medium">
                    <input type="hidden" name="design_rotation" id="designRotation" value="0">

                    <div class="quantity-selector">
                        <label for="quantity">Jumlah:</label>
                        <input type="number" id="quantity" name="jumlah" value="1" min="1" max="99">
                    </div>

                    <!-- Action Buttons -->
                    <div class="action-buttons">
                        <button type="submit" class="btn btn-primary" id="addToCartBtn">
                            <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
                        </button>
                        
                        <button type="button" class="btn btn-secondary" id="saveDesignBtn">
                            <i class="fas fa-save"></i> Simpan Design
                        </button>
                        
                        <a href="detail_product.php?id=<?= $produk_dipilih['id'] ?>" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i> Kembali ke Detail
                        </a>
                        
                        <button type="button" class="btn btn-outline" id="shareBtn">
                            <i class="fas fa-share-alt"></i> Bagikan Mockup
                        </button>
                    </div>
                </form>

                <!-- Quick Actions -->
                <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #333;">
                    <h4 style="margin-bottom: 1rem; color: var(--text-muted);">Aksi Cepat</h4>
                    <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                        <button type="button" class="btn btn-outline" onclick="window.location.href='shop.php'" style="padding: 0.7rem;">
                            <i class="fas fa-store"></i> Lihat Produk Lain
                        </button>
                        <button type="button" class="btn btn-outline" onclick="window.location.href='designs.php'" style="padding: 0.7rem;">
                            <i class="fas fa-palette"></i> Kelola Design
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-content">
            <div class="loading-spinner">
                <i class="fas fa-spinner"></i>
            </div>
            <p>Memproses mockup...</p>
        </div>
    </div>

    <!-- Notification -->
    <div class="notification" id="notification"></div>

    <script>
        // Global variables
        let currentPosition = 'center';
        let currentSize = 'medium';
        let currentRotation = 0;
        let isDragging = false;
        let dragOffset = { x: 0, y: 0 };

        // DOM elements
        const designOverlay = document.getElementById('designOverlay');
        const designImage = document.getElementById('designImage');
        const rotationSlider = document.getElementById('rotationSlider');
        const rotationValue = document.getElementById('rotationValue');
        const positionBtns = document.querySelectorAll('.position-btn');
        const sizeBtns = document.querySelectorAll('.size-btn');
        const resetBtn = document.getElementById('resetBtn');
        const mockupOrderForm = document.getElementById('mockupOrderForm');
        const saveDesignBtn = document.getElementById('saveDesignBtn');
        const shareBtn = document.getElementById('shareBtn');

        // Initialize mockup controls
        document.addEventListener('DOMContentLoaded', function() {
            initializeMockupControls();
            initializeDragAndDrop();
            updateDesignInfo();
        });

        // Initialize mockup controls
        function initializeMockupControls() {
            // Position controls
            positionBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    positionBtns.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    currentPosition = this.dataset.position;
                    applyPosition(currentPosition);
                    updateDesignInfo();
                });
            });

            // Size controls
            sizeBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    sizeBtns.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    currentSize = this.dataset.size;
                    applySize(currentSize);
                    updateDesignInfo();
                });
            });

            // Rotation control
            rotationSlider.addEventListener('input', function() {
                currentRotation = parseInt(this.value);
                rotationValue.textContent = currentRotation + '°';
                applyRotation(currentRotation);
                updateDesignInfo();
            });

            // Reset button
            resetBtn.addEventListener('click', function() {
                resetMockup();
            });
        }

        // Initialize drag and drop functionality
        function initializeDragAndDrop() {
            if (!designOverlay) return;

            designOverlay.addEventListener('mousedown', startDrag);
            document.addEventListener('mousemove', drag);
            document.addEventListener('mouseup', stopDrag);

            // Touch events for mobile
            designOverlay.addEventListener('touchstart', startDragTouch);
            document.addEventListener('touchmove', dragTouch);
            document.addEventListener('touchend', stopDrag);
        }

        // Start dragging
        function startDrag(e) {
            e.preventDefault();
            isDragging = true;
            designOverlay.classList.add('active');
            
            const rect = designOverlay.getBoundingClientRect();
            dragOffset.x = e.clientX - rect.left - rect.width / 2;
            dragOffset.y = e.clientY - rect.top - rect.height / 2;
        }

        // Start dragging (touch)
        function startDragTouch(e) {
            e.preventDefault();
            isDragging = true;
            designOverlay.classList.add('active');
            
            const rect = designOverlay.getBoundingClientRect();
            const touch = e.touches[0];
            dragOffset.x = touch.clientX - rect.left - rect.width / 2;
            dragOffset.y = touch.clientY - rect.top - rect.height / 2;
        }

        // Drag
        function drag(e) {
            if (!isDragging) return;
            e.preventDefault();
            
            const container = document.querySelector('.product-mockup');
            const containerRect = container.getBoundingClientRect();
            
            let x = e.clientX - containerRect.left - dragOffset.x;
            let y = e.clientY - containerRect.top - dragOffset.y;
            
            updateDesignPosition(x, y);
        }

        // Drag (touch)
        function dragTouch(e) {
            if (!isDragging) return;
            e.preventDefault();
            
            const container = document.querySelector('.product-mockup');
            const containerRect = container.getBoundingClientRect();
            const touch = e.touches[0];
            
            let x = touch.clientX - containerRect.left - dragOffset.x;
            let y = touch.clientY - containerRect.top - dragOffset.y;
            
            updateDesignPosition(x, y);
        }

        // Stop dragging
        function stopDrag() {
            if (isDragging) {
                isDragging = false;
                designOverlay.classList.remove('active');
            }
        }

        // Update design position
        function updateDesignPosition(x, y) {
            const container = document.querySelector('.product-mockup');
            const maxX = container.offsetWidth - designOverlay.offsetWidth;
            const maxY = container.offsetHeight - designOverlay.offsetHeight;
            
            x = Math.max(0, Math.min(maxX, x));
            y = Math.max(0, Math.min(maxY, y));
            
            designOverlay.style.left = x + 'px';
            designOverlay.style.top = y + 'px';
            designOverlay.style.transform = `rotate(${currentRotation}deg)`;
        }

        // Apply position preset
        function applyPosition(position) {
            if (!designOverlay) return;

            designOverlay.style.left = '';
            designOverlay.style.top = '';
            
            switch(position) {
                case 'center':
                    designOverlay.style.transform = `translate(-50%, -50%) rotate(${currentRotation}deg)`;
                    designOverlay.style.left = '50%';
                    designOverlay.style.top = '50%';
                    break;
                case 'top':
                    designOverlay.style.transform = `translate(-50%, 0) rotate(${currentRotation}deg)`;
                    designOverlay.style.left = '50%';
                    designOverlay.style.top = '20%';
                    break;
                case 'bottom':
                    designOverlay.style.transform = `translate(-50%, 0) rotate(${currentRotation}deg)`;
                    designOverlay.style.left = '50%';
                    designOverlay.style.top = '70%';
                    break;
            }
        }

        // Apply size
        function applySize(size) {
            if (!designOverlay) return;

            switch(size) {
                case 'small':
                    designOverlay.style.maxWidth = '40%';
                    designOverlay.style.maxHeight = '40%';
                    break;
                case 'medium':
                    designOverlay.style.maxWidth = '60%';
                    designOverlay.style.maxHeight = '60%';
                    break;
                case 'large':
                    designOverlay.style.maxWidth = '80%';
                    designOverlay.style.maxHeight = '80%';
                    break;
            }
        }

        // Apply rotation
        function applyRotation(rotation) {
            if (!designOverlay) return;
            
            const currentTransform = designOverlay.style.transform;
            const transformWithoutRotate = currentTransform.replace(/rotate\([^)]*\)/g, '').trim();
            designOverlay.style.transform = `${transformWithoutRotate} rotate(${rotation}deg)`;
        }

        // Reset mockup
        function resetMockup() {
            currentPosition = 'center';
            currentSize = 'medium';
            currentRotation = 0;
            
            // Reset UI
            positionBtns.forEach(btn => {
                btn.classList.toggle('active', btn.dataset.position === 'center');
            });
            
            sizeBtns.forEach(btn => {
                btn.classList.toggle('active', btn.dataset.size === 'medium');
            });
            
            rotationSlider.value = 0;
            rotationValue.textContent = '0°';
            
            // Apply changes
            applyPosition('center');
            applySize('medium');
            applyRotation(0);
            updateDesignInfo();
            
            showNotification('Mockup telah direset ke pengaturan default');
        }

        // Update design info
        function updateDesignInfo() {
            document.getElementById('currentPosition').textContent = getPositionText(currentPosition);
            document.getElementById('currentSize').textContent = getSizeText(currentSize);
            document.getElementById('currentRotation').textContent = currentRotation + '°';
            
            // Update hidden form fields
            document.getElementById('designPosition').value = currentPosition;
            document.getElementById('designSize').value = currentSize;
            document.getElementById('designRotation').value = currentRotation;
        }

        // Get position text
        function getPositionText(position) {
            switch(position) {
                case 'center': return 'Tengah';
                case 'top': return 'Atas';
                case 'bottom': return 'Bawah';
                default: return 'Tengah';
            }
        }

        // Get size text
        function getSizeText(size) {
            switch(size) {
                case 'small': return 'Kecil';
                case 'medium': return 'Sedang';
                case 'large': return 'Besar';
                default: return 'Sedang';
            }
        }

        // Handle form submission
        mockupOrderForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            showLoading();
            
            const formData = new FormData(this);
            formData.append('action', 'add_to_cart_with_mockup');
            
            fetch('mockup.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                
                if (data.success) {
                    showNotification('Produk dengan custom design berhasil ditambahkan ke keranjang!', true);
                    updateCartCount();
                    
                    // Redirect to cart after 2 seconds
                    setTimeout(() => {
                        window.location.href = 'cart.php';
                    }, 2000);
                } else {
                    showNotification('Gagal menambahkan produk: ' + data.message, false);
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Error:', error);
                showNotification('Terjadi kesalahan saat menambahkan produk', false);
            });
        });

        // Save design
        saveDesignBtn.addEventListener('click', function() {
            showLoading();
            
            const designData = {
                action: 'save_mockup_design',
                product_id: <?= $produk_dipilih['id'] ?>,
                design_file: '<?= $design_type === 'upload' && $design_info ? $design_info['file_name'] : '' ?>',
                template_id: '<?= $design_type === 'template' ? $template_id : '' ?>',
                position: currentPosition,
                size: currentSize,
                rotation: currentRotation
            };
            
            fetch('mockup.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(designData)
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                
                if (data.success) {
                    showNotification('Design mockup berhasil disimpan!', true);
                } else {
                    showNotification('Gagal menyimpan design: ' + data.message, false);
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Error:', error);
                showNotification('Terjadi kesalahan saat menyimpan design', false);
            });
        });

        // Share mockup
        shareBtn.addEventListener('click', function() {
            if (navigator.share) {
                navigator.share({
                    title: 'Mockup Design - <?= $produk_dipilih['nama'] ?>',
                    text: 'Lihat mockup design custom saya untuk <?= $produk_dipilih['nama'] ?>',
                    url: window.location.href
                }).then(() => {
                    showNotification('Mockup berhasil dibagikan!', true);
                }).catch(err => {
                    console.log('Error sharing:', err);
                    copyToClipboard();
                });
            } else {
                copyToClipboard();
            }
        });

        // Copy URL to clipboard
        function copyToClipboard() {
            navigator.clipboard.writeText(window.location.href).then(() => {
                showNotification('Link mockup berhasil disalin ke clipboard!', true);
            }).catch(err => {
                console.log('Error copying:', err);
                showNotification('Gagal menyalin link', false);
            });
        }

        // Update cart count
        function updateCartCount() {
            fetch('detail_product.php?action=get_cart_count')
                .then(response => response.json())
                .then(data => {
                    document.querySelector('.cart-count').textContent = data.total;
                })
                .catch(error => console.error('Error updating cart count:', error));
        }

        // Show notification
        function showNotification(message, isSuccess = true) {
            const notification = document.getElementById('notification');
            notification.textContent = message;
            notification.className = 'notification ' + (isSuccess ? 'success' : 'error');
            notification.style.display = 'block';
            
            setTimeout(() => {
                notification.style.display = 'none';
            }, 4000);
        }

        // Show loading
        function showLoading() {
            document.getElementById('loadingOverlay').style.display = 'flex';
        }

        // Hide loading
        function hideLoading() {
            document.getElementById('loadingOverlay').style.display = 'none';
        }

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey || e.metaKey) {
                switch(e.key) {
                    case 's':
                        e.preventDefault();
                        saveDesignBtn.click();
                        break;
                    case 'r':
                        e.preventDefault();
                        resetBtn.click();
                        break;
                }
            }
            
            // Arrow keys for fine positioning
            if (designOverlay && designOverlay.classList.contains('active')) {
                const step = e.shiftKey ? 10 : 1;
                const rect = designOverlay.getBoundingClientRect();
                const container = document.querySelector('.product-mockup');
                const containerRect = container.getBoundingClientRect();
                
                let x = rect.left - containerRect.left;
                let y = rect.top - containerRect.top;
                
                switch(e.key) {
                    case 'ArrowLeft':
                        e.preventDefault();
                        updateDesignPosition(x - step, y);
                        break;
                    case 'ArrowRight':
                        e.preventDefault();
                        updateDesignPosition(x + step, y);
                        break;
                    case 'ArrowUp':
                        e.preventDefault();
                        updateDesignPosition(x, y - step);
                        break;
                    case 'ArrowDown':
                        e.preventDefault();
                        updateDesignPosition(x, y + step);
                        break;
                }
            }
        });

        // Auto-save functionality
        let autoSaveTimer;
        function scheduleAutoSave() {
            clearTimeout(autoSaveTimer);
            autoSaveTimer = setTimeout(() => {
                if (currentPosition !== 'center' || currentSize !== 'medium' || currentRotation !== 0) {
                    saveDesignBtn.click();
                }
            }, 5000); // Auto-save after 5 seconds of inactivity
        }

        // Schedule auto-save when settings change
        document.addEventListener('change', scheduleAutoSave);
        document.addEventListener('input', scheduleAutoSave);

        console.log('Mockup page loaded successfully');
    </script>
</body>
</html>