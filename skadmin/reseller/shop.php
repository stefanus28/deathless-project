<?php
session_start();

// Redirect jika bukan reseller
if (!isset($_SESSION['user_type'])) {
    header("Location: login.php");
    exit();
}

// Koneksi database
require_once __DIR__ . '/../config/db.php';

// ========== BAGIAN YANG DITAMBAHKAN ==========
// Ambil data user termasuk saldo dari topup dan transaksi
$user = [];
try {
   // Ganti query pengambilan saldo dengan ini:
$query = "SELECT 
            u.*,
            COALESCE((SELECT SUM(amount) FROM topups WHERE user_id = u.id AND status = 'completed'), 0) AS total_topup,
            COALESCE((SELECT SUM(total) FROM orders WHERE user_id = u.id AND status = 'completed'), 0) AS total_spent
          FROM users u 
          WHERE u.id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Hitung saldo terkini
    $user['saldo'] = ($user['total_topup'] ?? 0) - ($user['total_spent'] ?? 0);
    
    // Update saldo di session
    $_SESSION['user_saldo'] = $user['saldo'];
    
    // Set default avatar jika tidak ada
    $user['avatar'] = $user['avatar'] ?? 'https://via.placeholder.com/40x40?text=' . substr($user['username'], 0, 1);
    
} catch (PDOException $e) {
    // Jika error, gunakan nilai default
    $user = [
        'username' => $_SESSION['username'] ?? 'Guest',
        'saldo' => $_SESSION['user_saldo'] ?? 0,
        'avatar' => 'https://via.placeholder.com/40x40?text=G',
        'tipe' => 'customer'
    ];
    error_log("Database error: " . $e->getMessage());
}
// ========== END OF BAGIAN YANG DITAMBAHKAN ==========

// Fungsi untuk menampilkan notifikasi
function showNotification($message, $isSuccess = true) {
    echo '<script>
        document.addEventListener("DOMContentLoaded", function() {
            const notification = document.createElement("div");
            notification.style.position = "fixed";
            notification.style.bottom = "20px";
            notification.style.right = "20px";
            notification.style.padding = "1rem";
            notification.style.borderRadius = "8px";
            notification.style.backgroundColor = "' . ($isSuccess ? '#00b894' : '#ff7675') . '";
            notification.style.color = "#fff";
            notification.style.boxShadow = "0 3px 10px rgba(0, 0, 0, 0.3)";
            notification.style.zIndex = "3000";
            notification.textContent = "' . addslashes($message) . '";
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        });
    </script>';
}

// Ambil data produk dari database
$produk = [];
$query = "SELECT * FROM products";
$stmt = $pdo->query($query);

if ($stmt && $stmt->rowCount() > 0) {
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $produk[] = [
            'id' => $row['id'],
            'nama' => $row['nama'],
            'kategori' => $row['kategori'],
            'harga' => $row['harga'],
            'harga_reseller' => $row['harga_reseller'],
            'deskripsi' => $row['deskripsi'],
            'gambar' => $row['gambar'],
            'stok' => $row['stok']
        ];
    }
}

// Inisialisasi keranjang dan wishlist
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
                
                // Ambil data produk dari database
                $query = "SELECT * FROM products WHERE id = ?";
                $stmt = $pdo->prepare($query);
                $stmt->execute([$produk_id]);
                $produk_dipilih = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($produk_dipilih) {
                    // Cek stok tersedia
                    if ($produk_dipilih['stok'] < $jumlah) {
                        echo json_encode(['success' => false, 'message' => 'Stok tidak mencukupi']);
                        exit();
                    }
                    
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
                
                // Cek apakah produk ada di database
                $query = "SELECT id FROM products WHERE id = ?";
                $stmt = $pdo->prepare($query);
                $stmt->execute([$produk_id]);
                
                if ($stmt->rowCount() === 0) {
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
                exit();
            }
            break;
            
        case 'update_cart':
            if (isset($_POST['item_id'])) {
                $item_id = (int)$_POST['item_id'];
                $new_qty = (int)$_POST['new_qty'];
                
                if (isset($_SESSION['keranjang'][$item_id])) {
                    // Cek stok tersedia
                    $query = "SELECT stok FROM products WHERE id = ?";
                    $stmt = $pdo->prepare($query);
                    $stmt->execute([$item_id]);
                    $produk = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($produk && $produk['stok'] >= $new_qty) {
                        if ($new_qty > 0) {
                            $_SESSION['keranjang'][$item_id]['jumlah'] = $new_qty;
                        } else {
                            unset($_SESSION['keranjang'][$item_id]);
                        }
                        echo json_encode(['success' => true]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Stok tidak mencukupi']);
                    }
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
            
        case 'checkout':
            // Mulai transaksi
            $pdo->beginTransaction();
            
            try {
                // 1. Hitung total belanja dengan diskon reseller 20%
                $total = 0;
                foreach ($_SESSION['keranjang'] as $item) {
                    $total += ($item['harga'] * 0.8) * $item['jumlah'];
                }
                
                // 2. Cek saldo user cukup
                if ($user['saldo'] < $total) {
                    echo json_encode(['success' => false, 'message' => 'Saldo tidak mencukupi']);
                    exit();
                }
                
                // 3. Buat order baru
                $user_id = $user['id'];
                $status = 'pending';
                $query = "INSERT INTO orders (user_id, total, status, created_at, updated_at) 
                          VALUES (?, ?, ?, NOW(), NOW())";
                $stmt = $pdo->prepare($query);
                $stmt->execute([$user_id, $total, $status]);
                $order_id = $pdo->lastInsertId();
                
                // 4. Simpan item-order dan kurangi stok
                foreach ($_SESSION['keranjang'] as $item) {
                    $product_id = $item['id'];
                    $quantity = $item['jumlah'];
                    $price = $item['harga'] * 0.8; // Diskon reseller
                    
                    // Insert order item
                    $query = "INSERT INTO order_items (order_id, product_id, quantity, price, created_at, updated_at)
                              VALUES (?, ?, ?, ?, NOW(), NOW())";
                    $stmt = $pdo->prepare($query);
                    $stmt->execute([$order_id, $product_id, $quantity, $price]);
                    
                    // Kurangi stok produk
                    $query = "UPDATE products SET stok = stok - ? WHERE id = ?";
                    $stmt = $pdo->prepare($query);
                    $stmt->execute([$quantity, $product_id]);
                }
                
                // 5. Kurangi saldo user
                $query = "UPDATE users SET saldo = saldo - ? WHERE id = ?";
                $stmt = $pdo->prepare($query);
                $stmt->execute([$total, $user_id]);
                
                // 6. Kosongkan keranjang
                $_SESSION['keranjang'] = [];
                
                // Commit transaksi
                $pdo->commit();
                
                echo json_encode(['success' => true, 'order_id' => $order_id]);
            } catch (Exception $e) {
                // Rollback jika ada error
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Checkout gagal: ' . $e->getMessage()]);
            }
            exit();
            
        default:
            echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenali']);
            exit();
    }
}

// Hitung total item di keranjang dan wishlist
$total_keranjang = array_sum(array_column($_SESSION['keranjang'], 'jumlah'));
$total_wishlist = count($_SESSION['wishlist']);

// Filter produk
$search = $_GET['search'] ?? '';
$kategori_filter = $_GET['kategori'] ?? 'Semua';
$sort = $_GET['sort'] ?? '';

// Filter dan search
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
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-dark);
            color: var(--text-light);
            line-height: 1.6;
        }
        
        /* Navbar */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 2rem;
            background-color: var(--bg-darker);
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
            color: var(--text-muted);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: color 0.3s;
        }
        
        .nav-link:hover, .nav-link.active {
            color: var(--primary);
        }
        
        .nav-right {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        
        .cart-icon, .wishlist-icon {
            position: relative;
            cursor: pointer;
            color: var(--text-muted);
            transition: color 0.3s;
        }
        
        .cart-icon:hover, .wishlist-icon:hover {
            color: var(--primary);
        }
        
        .cart-count, .wishlist-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: var(--primary);
            color: black;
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
            position: relative;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            cursor: pointer;
        }
        
        .profile-dropdown {
            position: absolute;
            right: 0;
            top: 100%;
            background-color: var(--bg-darker);
            border-radius: var(--border-radius);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            width: 200px;
            padding: 1rem;
            margin-top: 0.5rem;
            display: none;
        }
        
        .user-profile:hover .profile-dropdown {
            display: block;
        }
        
        .profile-info {
            padding-bottom: 0.8rem;
            border-bottom: 1px solid var(--bg-card);
            margin-bottom: 0.8rem;
        }
        
        .profile-name {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: bold;
        }
        
        .reseller-badge {
            background-color: var(--reseller-badge);
            color: black;
            font-size: 0.7rem;
            padding: 0.2rem 0.4rem;
            border-radius: 4px;
        }
        
        .profile-saldo {
            font-size: 0.9rem;
            color: var(--text-muted);
        }
        
        .profile-menu {
            list-style: none;
        }
        
        .profile-menu li {
            margin-bottom: 0.5rem;
        }
        
        .profile-menu a {
            color: var(--text-muted);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: color 0.3s;
            padding: 0.3rem 0;
        }
        
        .profile-menu a:hover {
            color: var(--primary);
        }
        
        /* Main Content */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .saldo-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: var(--bg-card);
            padding: 1rem 1.5rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
        }
        
        .saldo-label {
            font-size: 0.9rem;
            color: var(--text-muted);
        }
        
        .saldo-amount {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary);
        }
        
        .top-up-btn {
            background-color: var(--primary);
            color: black;
            border: none;
            padding: 0.6rem 1.2rem;
            border-radius: var(--border-radius);
            font-weight: bold;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: background-color 0.3s;
        }
        
        .top-up-btn:hover {
            background-color: var(--primary-dark);
        }
        
        h1 {
            text-align: center;
            margin-bottom: 2rem;
            color: var(--primary);
        }
        
        /* Filter Bar */
        .filter-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }
        
        .filter-bar input, 
        .filter-bar select, 
        .filter-bar button {
            padding: 0.6rem 1rem;
            border-radius: var(--border-radius);
            border: none;
            background-color: var(--bg-card);
            color: var(--text-light);
        }
        
        .filter-bar input {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-bar select {
            min-width: 150px;
        }
        
        .filter-bar button {
            background-color: var(--primary);
            color: black;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .filter-bar button:hover {
            background-color: var(--primary-dark);
        }
        
        /* Product Grid */
        .produk-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
        }
        
        .produk-card {
            background-color: var(--bg-card);
            border-radius: var(--border-radius);
            padding: 1.2rem;
            position: relative;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .produk-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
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
            z-index: 1;
        }
        
        .wishlist-btn.active, .wishlist-btn:hover {
            color: var(--wishlist);
        }
        
        .produk-link {
            text-decoration: none;
            color: inherit;
            display: block;
            margin-bottom: 0.8rem;
        }
        
        .produk-card img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
        }
        
        .produk-card h3 {
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
            color: var(--text-light);
        }
        
        .kategori {
            font-size: 0.8rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }
        
        .harga {
            font-size: 0.9rem;
            color: var(--text-muted);
            text-decoration: line-through;
            margin-bottom: 0.3rem;
        }
        
        .reseller-price {
            font-size: 1rem;
            font-weight: bold;
            color: var(--secondary);
            margin-bottom: 0.8rem;
        }
        
        .reseller-label {
            display: inline-block;
            background-color: var(--reseller-badge);
            color: black;
            font-size: 0.8rem;
            padding: 0.3rem 0.6rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        
        .quick-add-btn, 
        .upload-design-btn {
            width: 100%;
            padding: 0.6rem;
            border: none;
            border-radius: var(--border-radius);
            font-weight: bold;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            transition: opacity 0.3s;
        }
        
        .quick-add-btn {
            background-color: var(--primary);
            color: black;
        }
        
        .upload-design-btn {
            background-color: var(--secondary);
            color: white;
        }
        
        .quick-add-btn:hover, 
        .upload-design-btn:hover {
            opacity: 0.9;
        }
        
        .no-products {
            grid-column: 1 / -1;
            text-align: center;
            padding: 2rem;
            color: var(--text-muted);
        }
        
        /* Modals */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }
        
        .modal-content {
            background-color: var(--bg-darker);
            border-radius: var(--border-radius);
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            display: flex;
            flex-direction: column;
        }
        
        .modal-header {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--bg-card);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-title {
            font-size: 1.3rem;
        }
        
        .close-modal {
            background: none;
            border: none;
            color: var(--text-muted);
            font-size: 1.5rem;
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .close-modal:hover {
            color: var(--primary);
        }
        
        .cart-items, .wishlist-items {
            padding: 1rem 1.5rem;
            overflow-y: auto;
            flex: 1;
        }
        
        .cart-item, .wishlist-item {
            display: flex;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid var(--bg-card);
        }
        
        .cart-item:last-child, .wishlist-item:last-child {
            border-bottom: none;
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
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }
        
        .cart-item-price, .wishlist-item-price {
            font-size: 0.9rem;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
        }
        
        .custom-design-info {
            font-size: 0.8rem;
            color: var(--secondary);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        
        .cart-item-actions, .wishlist-item-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .cart-item-qty {
            width: 50px;
            padding: 0.3rem;
            background-color: var(--bg-card);
            border: 1px solid var(--bg-dark);
            border-radius: 4px;
            color: var(--text-light);
        }
        
        .remove-item {
            background-color: var(--bg-card);
            color: var(--text-muted);
            border: none;
            padding: 0.3rem 0.6rem;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            font-size: 0.8rem;
            transition: color 0.3s;
        }
        
        .remove-item:hover {
            color: var(--wishlist);
        }
        
        .cart-total {
            padding: 1rem 1.5rem;
            border-top: 1px solid var(--bg-card);
            font-size: 1.2rem;
            font-weight: bold;
            text-align: right;
        }
        
        .cart-actions, .wishlist-actions {
            padding: 1rem 1.5rem;
            display: flex;
            justify-content: space-between;
            gap: 1rem;
        }
        
        .cart-btn, .wishlist-btn-add-all {
            padding: 0.6rem 1rem;
            border: none;
            border-radius: var(--border-radius);
            font-weight: bold;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: opacity 0.3s;
        }
        
        .cart-btn-clear {
            background-color: var(--bg-card);
            color: var(--text-muted);
        }
        
        .cart-btn-checkout, .wishlist-btn-add-all {
            background-color: var(--primary);
            color: black;
        }
        
        .cart-btn:hover, .wishlist-btn-add-all:hover {
            opacity: 0.9;
        }
        
        .beli-btn {
            background-color: var(--primary);
            color: black;
            border: none;
            padding: 0.4rem 0.8rem;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            font-size: 0.8rem;
            transition: opacity 0.3s;
        }
        
        .beli-btn:hover {
            opacity: 0.9;
        }
        
        /* Notification */
        #notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            padding: 1rem;
            border-radius: var(--border-radius);
            color: white;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.3);
            z-index: 3000;
            display: none;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
            }
            
            .nav-menu {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .container {
                padding: 1rem;
            }
            
            .produk-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }
        }
    </style>
</head>
<body>
    <!-- Notification Element -->
    <div id="notification"></div>

    <!-- Navbar -->
    <nav class="navbar">
        <a href="shop.php" class="nav-logo">ResellerPOD</a>
        
        <div class="nav-menu">
            <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
            <a href="shop.php" class="nav-link active"><i class="fas fa-store"></i> Shop</a>
            <a href="designs.php" class="nav-link"><i class="fas fa-palette"></i> My Designs</a>
            <a href="history.php" class="nav-link"><i class="fas fa-history"></i> History</a>
            <a href="topups.php" class="nav-link"><i class="fas fa-wallet"></i> Top Up</a>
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
                            <?= htmlspecialchars($user['username']) ?>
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

    <!-- JavaScript -->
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
                            showNotification(data.message || 'Gagal memperbarui keranjang', false);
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
            
            document.querySelector('#cartModal .close-modal').addEventListener('click', function() {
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
            
            document.querySelector('#wishlistModal .close-modal').addEventListener('click', function() {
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
                    fetch('shop.php?action=checkout')
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                showNotification('Checkout berhasil!');
                                setTimeout(() => {
                                    window.location.href = 'history.php';
                                }, 1500);
                            } else {
                                showNotification('Checkout gagal: ' + data.message, false);
                            }
                        });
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
</body>
</html>