<?php
session_start();

// Enhanced Design Upload Configuration
class DesignUploadConfig {
    // Design requirements
    const ALLOWED_FORMATS = ['png'];
    const REQUIRED_DPI = 150;
    const MIN_WIDTH = 1500;
    const MIN_HEIGHT = 1995;
    const OPTIMAL_WIDTH = 5000;
    const OPTIMAL_HEIGHT = 5500;
    const MAX_FILE_SIZE = 50 * 1024 * 1024; // 50MB for high-res files
    
    // Product compatibility matrix
    const PRODUCT_REQUIREMENTS = [
        'basic' => ['min_width' => 1500, 'min_height' => 1995, 'label' => 'Produk Dasar'],
        'premium' => ['min_width' => 3000, 'min_height' => 3500, 'label' => 'Produk Premium'],
        'all_products' => ['min_width' => 5000, 'min_height' => 5500, 'label' => 'SEMUA Produk']
    ];
}

// Enhanced Design Validation Class
class DesignValidator {
    private $errors = [];
    private $warnings = [];
    private $imageInfo = [];
    
    public function validateDesignFile($filePath, $originalName) {
        $this->errors = [];
        $this->warnings = [];
        
        // Basic file validation
        if (!$this->validateFileExists($filePath)) return false;
        if (!$this->validateFileFormat($originalName)) return false;
        if (!$this->validateFileSize($filePath)) return false;
        
        // Advanced image validation
        if (!$this->validateImageProperties($filePath)) return false;
        if (!$this->validateTransparency($filePath)) return false;
        if (!$this->validateDimensions($filePath)) return false;
        
        return empty($this->errors);
    }
    
    private function validateFileExists($filePath) {
        if (!file_exists($filePath)) {
            $this->errors[] = 'File tidak ditemukan';
            return false;
        }
        return true;
    }
    
    private function validateFileFormat($fileName) {
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if (!in_array($extension, DesignUploadConfig::ALLOWED_FORMATS)) {
            $this->errors[] = 'Format file harus PNG dengan transparansi. File JPG/JPEG tidak diperbolehkan.';
            return false;
        }
        return true;
    }
    
    private function validateFileSize($filePath) {
        $fileSize = filesize($filePath);
        if ($fileSize > DesignUploadConfig::MAX_FILE_SIZE) {
            $this->errors[] = 'Ukuran file terlalu besar. Maksimal ' . (DesignUploadConfig::MAX_FILE_SIZE / 1024 / 1024) . 'MB';
            return false;
        }
        return true;
    }
    
    private function validateImageProperties($filePath) {
        $imageInfo = getimagesize($filePath);
        if (!$imageInfo) {
            $this->errors[] = 'File bukan gambar yang valid';
            return false;
        }
        
        // Check MIME type
        if ($imageInfo['mime'] !== 'image/png') {
            $this->errors[] = 'File harus berformat PNG dengan transparansi';
            return false;
        }
        
        $this->imageInfo = [
            'width' => $imageInfo[0],
            'height' => $imageInfo[1],
            'mime' => $imageInfo['mime'],
            'channels' => $imageInfo['channels'] ?? null,
            'file_size' => filesize($filePath)
        ];
        
        return true;
    }
    
    private function validateTransparency($filePath) {
        // Check if PNG has alpha channel
        $image = imagecreatefrompng($filePath);
        if (!$image) {
            $this->errors[] = 'Gagal memproses gambar PNG';
            return false;
        }
        
        // Enable alpha blending and save alpha
        imagealphablending($image, false);
        imagesavealpha($image, true);
        
        // Check for transparency
        $hasTransparency = false;
        $width = imagesx($image);
        $height = imagesy($image);
        
        // More comprehensive transparency check
        $samplePoints = min(100, $width * $height / 1000); // Sample points based on image size
        for ($i = 0; $i < $samplePoints; $i++) {
            $x = rand(0, $width - 1);
            $y = rand(0, $height - 1);
            $color = imagecolorat($image, $x, $y);
            $alpha = ($color >> 24) & 0xFF;
            
            if ($alpha > 0) {
                $hasTransparency = true;
                break;
            }
        }
        
        // Also check corners specifically
        if (!$hasTransparency) {
            $checkPoints = [
                [0, 0], [$width-1, 0], [0, $height-1], [$width-1, $height-1],
                [intval($width/2), intval($height/2)]
            ];
            
            foreach ($checkPoints as $point) {
                $color = imagecolorat($image, $point[0], $point[1]);
                $alpha = ($color >> 24) & 0xFF;
                if ($alpha > 0) {
                    $hasTransparency = true;
                    break;
                }
            }
        }
        
        imagedestroy($image);
        
        if (!$hasTransparency) {
            $this->warnings[] = 'Gambar tidak memiliki area transparan yang terdeteksi. Pastikan background transparan untuk hasil printing terbaik.';
        }
        
        return true;
    }
    
    private function validateDimensions($filePath) {
        $width = $this->imageInfo['width'];
        $height = $this->imageInfo['height'];
        
        // Check minimum dimensions
        if ($width < DesignUploadConfig::MIN_WIDTH || $height < DesignUploadConfig::MIN_HEIGHT) {
            $this->errors[] = sprintf(
                'Dimensi minimum: %d×%d pixels untuk produk dasar. File Anda: %d×%d pixels',
                DesignUploadConfig::MIN_WIDTH,
                DesignUploadConfig::MIN_HEIGHT,
                $width,
                $height
            );
            return false;
        }
        
        // Check for optimal dimensions
        if ($width < DesignUploadConfig::OPTIMAL_WIDTH || $height < DesignUploadConfig::OPTIMAL_HEIGHT) {
            $this->warnings[] = sprintf(
                'Untuk kompatibilitas dengan SEMUA produk, gunakan dimensi %d×%d pixels atau lebih besar. File Anda: %d×%d pixels',
                DesignUploadConfig::OPTIMAL_WIDTH,
                DesignUploadConfig::OPTIMAL_HEIGHT,
                $width,
                $height
            );
        }
        
        return true;
    }
    
    public function getCompatibleProducts($width, $height) {
        $compatible = [];
        
        foreach (DesignUploadConfig::PRODUCT_REQUIREMENTS as $tier => $requirements) {
            if ($width >= $requirements['min_width'] && $height >= $requirements['min_height']) {
                $compatible[] = [
                    'tier' => $tier,
                    'label' => $requirements['label']
                ];
            }
        }
        
        return $compatible;
    }
    
    public function getErrors() {
        return $this->errors;
    }
    
    public function getWarnings() {
        return $this->warnings;
    }
    
    public function getImageInfo() {
        return $this->imageInfo;
    }
}

// Enhanced File Upload Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_design') {
    header('Content-Type: application/json');
    
    if (!isset($_FILES['design_file']) || $_FILES['design_file']['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => 'File terlalu besar (melebihi batas server)',
            UPLOAD_ERR_FORM_SIZE => 'File terlalu besar',
            UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diupload',
            UPLOAD_ERR_NO_TMP_DIR => 'Direktori temporary tidak ditemukan',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file',
            UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh ekstensi PHP'
        ];
        
        $error = $_FILES['design_file']['error'] ?? UPLOAD_ERR_NO_FILE;
        $message = $errorMessages[$error] ?? 'Terjadi error saat upload';
        
        echo json_encode(['success' => false, 'message' => $message]);
        exit();
    }
    
    $uploadDir = 'uploads/designs/';
    
    // Create upload directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            echo json_encode(['success' => false, 'message' => 'Gagal membuat direktori upload']);
            exit();
        }
    }
    
    $file = $_FILES['design_file'];
    $validator = new DesignValidator();
    
    // Validate uploaded file
    if (!$validator->validateDesignFile($file['tmp_name'], $file['name'])) {
        echo json_encode([
            'success' => false, 
            'message' => 'File tidak memenuhi persyaratan',
            'errors' => $validator->getErrors(),
            'warnings' => $validator->getWarnings()
        ]);
        exit();
    }
    
    // Generate unique filename and SKU
    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $uniqueId = uniqid();
    $fileName = 'design_' . $uniqueId . '_' . time() . '.' . $fileExt;
    $filePath = $uploadDir . $fileName;
    
    // Generate SKU based on product, color, size, and design
    $sku = 'POD-' . $_POST['product_id'] . '-' . 
           substr($_POST['color'], 0, 3) . '-' . 
           substr($_POST['size'], 0, 3) . '-' . 
           substr($uniqueId, -6);
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        $imageInfo = $validator->getImageInfo();
        $compatibleProducts = $validator->getCompatibleProducts($imageInfo['width'], $imageInfo['height']);
        
        // Save design information to session
        $_SESSION['uploaded_design'] = [
            'file_name' => $fileName,
            'file_path' => $filePath,
            'original_name' => $file['name'],
            'product_id' => $_POST['product_id'],
            'color' => $_POST['color'],
            'size' => $_POST['size'],
            'sku' => $sku,
            'upload_time' => time(),
            'image_info' => $imageInfo,
            'compatible_products' => $compatibleProducts,
            'warnings' => $validator->getWarnings(),
            'validation_passed' => true
        ];
        
        echo json_encode([
            'success' => true,
            'file_name' => $file['name'],
            'file_path' => $filePath,
            'image_info' => $imageInfo,
            'compatible_products' => $compatibleProducts,
            'warnings' => $validator->getWarnings(),
            'sku' => $sku,
            'redirect_url' => 'mockup.php?product_id=' . $_POST['product_id'] . '&design_type=upload'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan file ke server']);
    }
    exit();
}

// Handle template selection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['select_template'])) {
    $templateId = $_POST['template_id'];
    $productId = $_POST['product_id'];
    $color = $_POST['color'];
    $size = $_POST['size'];
    
    // Generate SKU
    $sku = 'POD-' . $productId . '-' . 
           substr($color, 0, 3) . '-' . 
           substr($size, 0, 3) . '-' . 
           substr(uniqid(), -6);
    
    // Simpan template yang dipilih ke session
    $_SESSION['selected_template'] = [
        'template_id' => $templateId,
        'product_id' => $productId,
        'color' => $color,
        'size' => $size,
        'sku' => $sku,
        'selection_time' => time()
    ];
    
    echo json_encode([
        'success' => true,
        'redirect_url' => 'mockup.php?product_id=' . $productId . '&design_type=template&template_id=' . $templateId
    ]);
    exit();
}

// Redirect ke login jika belum login
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Data produk dengan variasi warna dan ukuran
$produk = [
    [
        'id' => 1, 
        'nama' => 'Kaos Polos', 
        'kategori' => 'Baju', 
        'harga' => 85000, 
        'deskripsi' => 'Kaos polos berkualitas tinggi dengan bahan katun 100% yang nyaman dipakai.', 
        'print_area' => ['width' => 280, 'height' => 350],
        'warna' => [
            ['kode' => 'hitam', 'nama' => 'Hitam', 'gambar' => 'https://via.placeholder.com/500x500/000000/FFFFFF?text=Kaos+Hitam'],
            ['kode' => 'putih', 'nama' => 'Putih', 'gambar' => 'https://via.placeholder.com/500x500/FFFFFF/000000?text=Kaos+Putih'],
            ['kode' => 'merah', 'nama' => 'Merah', 'gambar' => 'https://via.placeholder.com/500x500/FF0000/FFFFFF?text=Kaos+Merah'],
            ['kode' => 'biru', 'nama' => 'Biru', 'gambar' => 'https://via.placeholder.com/500x500/0000FF/FFFFFF?text=Kaos+Biru']
        ],
        'ukuran' => ['S', 'M', 'L', 'XL']
    ],
    [
        'id' => 2, 
        'nama' => 'Hoodie', 
        'kategori' => 'Hoodie', 
        'harga' => 150000, 
        'deskripsi' => 'Hoodie dengan bahan fleece tebal dan nyaman untuk cuaca dingin.', 
        'print_area' => ['width' => 300, 'height' => 380],
        'warna' => [
            ['kode' => 'navy', 'nama' => 'Navy', 'gambar' => 'https://via.placeholder.com/500x500/000080/FFFFFF?text=Hoodie+Navy'],
            ['kode' => 'abu', 'nama' => 'Abu-abu', 'gambar' => 'https://via.placeholder.com/500x500/808080/FFFFFF?text=Hoodie+Abu'],
            ['kode' => 'hitam', 'nama' => 'Hitam', 'gambar' => 'https://via.placeholder.com/500x500/000000/FFFFFF?text=Hoodie+Hitam']
        ],
        'ukuran' => ['M', 'L', 'XL', 'XXL']
    ],
    [
        'id' => 3, 
        'nama' => 'Topi Trucker', 
        'kategori' => 'Topi', 
        'harga' => 55000, 
        'deskripsi' => 'Topi trucker dengan bagian depan kaku dan belakang mesh untuk sirkulasi udara.', 
        'print_area' => ['width' => 120, 'height' => 80],
        'warna' => [
            ['kode' => 'hitam', 'nama' => 'Hitam', 'gambar' => 'https://via.placeholder.com/500x500/000000/FFFFFF?text=Topi+Hitam'],
            ['kode' => 'putih', 'nama' => 'Putih', 'gambar' => 'https://via.placeholder.com/500x500/FFFFFF/000000?text=Topi+Putih'],
            ['kode' => 'merah', 'nama' => 'Merah', 'gambar' => 'https://via.placeholder.com/500x500/FF0000/FFFFFF?text=Topi+Merah']
        ],
        'ukuran' => ['S/M', 'L/XL']
    ]
];

// Template designs dengan requirements
$templates = [
    ['id' => 'template1', 'nama' => 'Template Urban', 'gambar' => 'https://via.placeholder.com/200x200?text=Urban+Style', 'preview' => 'https://via.placeholder.com/400x400?text=Urban+Preview', 'dimensions' => ['width' => 2000, 'height' => 2500]],
    ['id' => 'template2', 'nama' => 'Template Minimalis', 'gambar' => 'https://via.placeholder.com/200x200?text=Minimal+Style', 'preview' => 'https://via.placeholder.com/400x400?text=Minimal+Preview', 'dimensions' => ['width' => 1800, 'height' => 2200]],
    ['id' => 'template3', 'nama' => 'Template Vintage', 'gambar' => 'https://via.placeholder.com/200x200?text=Vintage+Style', 'preview' => 'https://via.placeholder.com/400x400?text=Vintage+Preview', 'dimensions' => ['width' => 3000, 'height' => 3500]],
    ['id' => 'template4', 'nama' => 'Template Modern', 'gambar' => 'https://via.placeholder.com/200x200?text=Modern+Style', 'preview' => 'https://via.placeholder.com/400x400?text=Modern+Preview', 'dimensions' => ['width' => 5000, 'height' => 5500]],
];

// Cek ID produk
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$produk_dipilih = array_filter($produk, fn($p) => $p['id'] == $id);
$produk_dipilih = reset($produk_dipilih);

if (!$produk_dipilih) {
    header("Location: shop.php");
    exit();
}

// Data user (simulasi)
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
                $produk_id = (int)$_POST['produk_id'];
                $jumlah = (int)$_POST['jumlah'] ?? 1;
                $color = $_POST['color'] ?? 'hitam';
                $size = $_POST['size'] ?? 'M';
                $custom_design = $_POST['custom_design'] ?? null;
                $selected_template = $_POST['selected_template'] ?? null;
                $sku = $_POST['sku'] ?? null;
                
                // Validasi design
                if ($custom_design && !preg_match('/\.(png)$/i', $custom_design)) {
                    echo json_encode(['success' => false, 'message' => 'Format file desain harus PNG']);
                    exit();
                }
                
                $produk_dipilih = array_filter($produk, fn($p) => $p['id'] == $produk_id);
                $produk_dipilih = reset($produk_dipilih);
                
                if ($produk_dipilih) {
                    $cart_key = $produk_id . '_' . $color . '_' . $size . '_' . ($custom_design ?: $selected_template ?: 'default');
                    
                    if (isset($_SESSION['keranjang'][$cart_key])) {
                        $_SESSION['keranjang'][$cart_key]['jumlah'] += $jumlah;
                    } else {
                        $_SESSION['keranjang'][$cart_key] = [
                            'id' => $produk_dipilih['id'],
                            'nama' => $produk_dipilih['nama'],
                            'harga' => $produk_dipilih['harga'],
                            'jumlah' => $jumlah,
                            'color' => $color,
                            'size' => $size,
                            'sku' => $sku,
                            'gambar' => $produk_dipilih['gambar'],
                            'custom_design' => $custom_design,
                            'selected_template' => $selected_template,
                            'design_info' => $_SESSION['uploaded_design'] ?? null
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
            header('Content-Type: application/json');
            if (isset($_POST['produk_id'])) {
                $produk_id = (int)$_POST['produk_id'];
                
                // Cek apakah produk ada
                $produk_dipilih = array_filter($produk, fn($p) => $p['id'] == $produk_id);
                if (empty($produk_dipilih)) {
                    echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan']);
                    exit();
                }
                
                // Cari index produk di wishlist
                $index = array_search($produk_id, $_SESSION['wishlist']);
                
                if ($index !== false) {
                    // Hapus dari wishlist jika sudah ada
                    unset($_SESSION['wishlist'][$index]);
                    $_SESSION['wishlist'] = array_values($_SESSION['wishlist']); // Re-index array
                    echo json_encode(['success' => true, 'in_wishlist' => false]);
                } else {
                    // Tambahkan ke wishlist jika belum ada
                    $_SESSION['wishlist'][] = $produk_id;
                    echo json_encode(['success' => true, 'in_wishlist' => true]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Produk ID tidak valid']);
            }
            exit();
            
        case 'get_product_image':
            if (isset($_GET['product_id']) && isset($_GET['color'])) {
                $product_id = (int)$_GET['product_id'];
                $color = $_GET['color'];
                
                $produk_dipilih = array_filter($produk, fn($p) => $p['id'] == $product_id);
                $produk_dipilih = reset($produk_dipilih);
                
                if ($produk_dipilih) {
                    $warna_dipilih = array_filter($produk_dipilih['warna'], fn($w) => $w['kode'] == $color);
                    $warna_dipilih = reset($warna_dipilih);
                    
                    if ($warna_dipilih) {
                        echo json_encode(['success' => true, 'image_url' => $warna_dipilih['gambar']]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Warna tidak ditemukan']);
                    }
                } else {
                    echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Parameter tidak valid']);
            }
            exit();
    }
}

// Hitung total item di keranjang dan wishlist
$total_keranjang = array_sum(array_column($_SESSION['keranjang'], 'jumlah'));
$total_wishlist = count($_SESSION['wishlist']);

// Cek apakah produk ada di wishlist
$in_wishlist = in_array($produk_dipilih['id'], $_SESSION['wishlist']);

// Default color and size
$selected_color = $produk_dipilih['warna'][0]['kode'];
$selected_size = $produk_dipilih['ukuran'][0];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= $produk_dipilih['nama'] ?> - ResellerPOD</title>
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
            --warning: #fdcb6e;
            --error: #e74c3c;
            --success: #00b894;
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
        
        /* Variant Selector Styles */
.variant-selector {
    margin: 1.5rem 0;
}

.variant-options {
    display: flex;
    flex-wrap: wrap;
    gap: 0.8rem;
    margin-top: 0.5rem;
}

.color-option {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    cursor: pointer;
    border: 2px solid transparent;
    transition: all 0.3s;
    position: relative;
    overflow: hidden;
}

.color-option.selected {
    border-color: var(--primary);
    transform: scale(1.1);
    box-shadow: 0 0 10px rgba(0, 184, 148, 0.5);
}

.size-option {
    padding: 0.5rem 1rem;
    border: 1px solid #666;
    border-radius: var(--border-radius);
    cursor: pointer;
    transition: all 0.3s;
}

.size-option.selected {
    background: var(--primary);
    color: var(--bg-dark);
    border-color: var(--primary);
    font-weight: bold;
}

/* SKU Display Styles */
.sku-display {
    background: var(--bg-card);
    padding: 1rem;
    border-radius: var(--border-radius);
    margin: 1rem 0;
    font-family: monospace;
    display: none;
}

.sku-display.show {
    display: block;
}

.sku-label {
    color: var(--text-muted);
    font-size: 0.9rem;
    margin-bottom: 0.3rem;
}

.sku-value {
    font-size: 1.1rem;
    font-weight: bold;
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
        
        /* Requirements Info */
        .requirements-info {
            background: linear-gradient(135deg, var(--bg-card), var(--bg-darker));
            border: 2px solid var(--primary);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .requirements-info h3 {
            color: var(--primary);
            margin: 0 0 1rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .requirements-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .requirement-item {
            background: rgba(0, 184, 148, 0.1);
            padding: 0.8rem;
            border-radius: var(--border-radius);
            border-left: 3px solid var(--primary);
        }
        
        .requirement-item .req-label {
            font-weight: bold;
            color: var(--primary);
            display: block;
            margin-bottom: 0.3rem;
        }
        
        .requirement-item .req-value {
            color: var(--text-light);
        }
        
        .compatibility-matrix {
            background: var(--bg-darker);
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-top: 1rem;
        }
        
        .compatibility-matrix h4 {
            color: var(--warning);
            margin: 0 0 0.8rem 0;
        }
        
        .compatibility-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .compatibility-table th,
        .compatibility-table td {
            padding: 0.5rem;
            text-align: left;
            border-bottom: 1px solid #333;
        }
        
        .compatibility-table th {
            color: var(--primary);
            font-weight: bold;
        }
        
        /* Detail Produk */
        .product-detail {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-top: 2rem;
            background: var(--bg-darker);
            padding: 2rem;
            border-radius: var(--border-radius);
        }
        
        .product-image {
            width: 100%;
            border-radius: var(--border-radius);
            aspect-ratio: 1/1;
            object-fit: cover;
        }
        
        .product-info h1 {
            color: var(--text-light);
            margin-top: 0;
        }
        
        .product-price {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary);
            margin: 1rem 0;
        }
        
        .product-category {
            display: inline-block;
            background: #333;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        
        .product-description {
            margin-bottom: 2rem;
            color: var(--text-muted);
            line-height: 1.7;
        }
        
        .wishlist-btn {
            background: none;
            border: none;
            color: <?= $in_wishlist ? 'var(--wishlist)' : 'var(--text-muted)' ?>;
            font-size: 1.5rem;
            cursor: pointer;
            transition: all 0.3s;
            margin-right: 1rem;
        }
        
        .wishlist-btn:hover {
            color: var(--wishlist);
            transform: scale(1.1);
        }
        
        .add-to-cart-form {
            margin-top: 2rem;
        }
        
        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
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
        
        .add-to-cart-btn {
            background: var(--primary);
            color: var(--bg-dark);
            border: none;
            padding: 1rem 2rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: bold;
            font-size: 1rem;
            transition: background 0.3s;
            width: 100%;
        }
        
        .add-to-cart-btn:hover {
            background: var(--primary-dark);
        }
        
        .add-to-cart-btn:disabled {
            background: #666;
            cursor: not-allowed;
        }
        
        /* Upload Section */
        .upload-section {
            margin-top: 2rem;
            padding: 1.5rem;
            background: var(--bg-card);
            border-radius: var(--border-radius);
        }
        
        .upload-section h3 {
            margin-top: 0;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .upload-container {
            margin-top: 1rem;
            padding: 2rem;
            border: 2px dashed #666;
            border-radius: var(--border-radius);
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }
        
        .upload-container:hover {
            border-color: var(--primary);
            background: rgba(0, 184, 148, 0.05);
        }
        
        .upload-container.dragover {
            border-color: var(--primary);
            background: rgba(0, 184, 148, 0.1);
            transform: scale(1.02);
        }
        
        .upload-container.has-file {
            border-color: var(--success);
            background: rgba(0, 184, 148, 0.1);
        }
        
        .upload-icon {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
        }
        
        .upload-text {
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }
        
        .upload-subtext {
            color: var(--text-muted);
            margin-bottom: 1rem;
        }
        
        .file-requirements {
            background: rgba(253, 203, 110, 0.1);
            border: 1px solid var(--warning);
            border-radius: var(--border-radius);
            padding: 1rem;
            margin: 1rem 0;
            font-size: 0.9rem;
        }
        
        .file-requirements strong {
            color: var(--warning);
        }
        
        .file-input {
            display: none;
        }
        
        .file-info {
            margin-top: 1rem;
            padding: 1rem;
            background: var(--bg-darker);
            border-radius: var(--border-radius);
            display: none;
        }
        
        .file-info.show {
            display: block;
        }
        
        .file-name {
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }
        
        .file-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 0.5rem;
            font-size: 0.9rem;
        }
        
        .file-detail {
            color: var(--text-muted);
        }
        
        .file-detail strong {
            color: var(--text-light);
        }
        
        .design-preview {
            max-width: 100%;
            max-height: 300px;
            margin-top: 1rem;
            display: none;
            border-radius: var(--border-radius);
            border: 2px solid var(--primary);
        }
        
        .design-preview.show {
            display: block;
        }
        
        /* Template Section */
        .template-section {
            margin-top: 1.5rem;
        }
        
        .template-section h4 {
            margin-bottom: 0.8rem;
            color: var(--text-light);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .template-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .template-item {
            position: relative;
            cursor: pointer;
            border-radius: var(--border-radius);
            overflow: hidden;
            aspect-ratio: 1/1;
            border: 2px solid transparent;
            transition: all 0.3s;
            background: var(--bg-darker);
        }
        
        .template-item:hover {
            border-color: var(--primary);
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 184, 148, 0.3);
        }
        
        .template-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .template-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 184, 148, 0.9);
            color: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .template-item:hover .template-overlay {
            opacity: 1;
        }
        
        .template-item.selected {
            border: 3px solid var(--primary);
            box-shadow: 0 0 20px rgba(0, 184, 148, 0.5);
        }
        
        .template-item.selected .template-overlay {
            opacity: 1;
            background: rgba(0, 184, 148, 0.95);
        }
        
        .template-name {
            font-size: 0.9rem;
            margin-top: 0.5rem;
            text-align: center;
            color: var(--text-light);
            font-weight: bold;
        }
        
        .template-dimensions {
            font-size: 0.8rem;
            color: var(--text-muted);
            text-align: center;
            margin-top: 0.2rem;
        }
        
        /* Validation Messages */
        .validation-message {
            margin: 1rem 0;
            padding: 1rem;
            border-radius: var(--border-radius);
            display: none;
        }
        
        .validation-message.show {
            display: block;
        }
        
        .validation-message.error {
            background: rgba(231, 76, 60, 0.1);
            border: 1px solid var(--error);
            color: var(--error);
        }
        
        .validation-message.warning {
            background: rgba(253, 203, 110, 0.1);
            border: 1px solid var(--warning);
            color: var(--warning);
        }
        
        .validation-message.success {
            background: rgba(0, 184, 148, 0.1);
            border: 1px solid var(--success);
            color: var(--success);
        }
        
        .validation-message h4 {
            margin: 0 0 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .validation-message ul {
            margin: 0.5rem 0 0 0;
            padding-left: 1.5rem;
        }
        
        .validation-message li {
            margin-bottom: 0.3rem;
        }
        
        /* Loading State */
        .loading {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 5000;
        }
        
        .loading.show {
            display: flex;
        }
        
        .loading-content {
            background: var(--bg-darker);
            padding: 2rem;
            border-radius: var(--border-radius);
            text-align: center;
            border: 2px solid var(--primary);
        }
        
        .loading-content i {
            font-size: 3rem;
            color: var(--primary);
            animation: spin 1s linear infinite;
            margin-bottom: 1rem;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Detail Notification */
        .detail-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            max-width: 450px;
            background: var(--bg-darker);
            border: 2px solid var(--primary);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            z-index: 3000;
            transform: translateX(100%);
            transition: transform 0.3s ease;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .detail-notification.show {
            transform: translateX(0);
        }
        
        .detail-notification.error {
            border-color: var(--error);
        }
        
        .detail-notification.warning {
            border-color: var(--warning);
        }
        
        .detail-notification.success {
            border-color: var(--success);
        }
        
        .notification-close {
            position: absolute;
            top: 10px;
            right: 10px;
            background: none;
            border: none;
            color: var(--text-muted);
            font-size: 1.2rem;
            cursor: pointer;
            padding: 0.2rem;
        }
        
        .notification-close:hover {
            color: var(--text-light);
        }
        
        .validation-errors {
            margin-bottom: 1rem;
        }
        
        .validation-errors h4 {
            color: var(--error);
            margin: 0 0 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .validation-warnings {
            margin-bottom: 1rem;
        }
        
        .validation-warnings h4 {
            color: var(--warning);
            margin: 0 0 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .compatibility-info h4,
        .upload-success h4 {
            color: var(--success);
            margin: 0 0 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .validation-results ul,
        .compatibility-info ul {
            margin: 0.5rem 0;
            padding-left: 1.5rem;
        }
        
        .validation-results li,
        .compatibility-info li {
            margin-bottom: 0.3rem;
            line-height: 1.4;
        }
        
        /* Progress Bar */
        .upload-progress {
            width: 100%;
            height: 8px;
            background: #333;
            border-radius: 4px;
            margin: 1rem 0;
            overflow: hidden;
            display: none;
        }
        
        .upload-progress.show {
            display: block;
        }
        
        .upload-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            border-radius: 4px;
            transition: width 0.3s ease;
            width: 0%;
        }
        
        /* Responsive Design */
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
            
            .product-detail {
                grid-template-columns: 1fr;
            }
            
            .requirements-list {
                grid-template-columns: 1fr;
            }
            
            .template-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            }
            
            .detail-notification {
                top: 10px;
                right: 10px;
                left: 10px;
                max-width: none;
                transform: translateY(-100%);
            }
            
            .detail-notification.show {
                transform: translateY(0);
            }
        }
        
        /* Accessibility */
        @media (prefers-reduced-motion: reduce) {
            * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
        
        /* Print styles */
        @media print {
            .navbar, .loading, .detail-notification {
                display: none !important;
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

        <!-- Design Requirements Info -->
        <div class="requirements-info">
            <h3><i class="fas fa-info-circle"></i> Persyaratan Design Upload</h3>
            <div class="requirements-list">
                <div class="requirement-item">
                    <span class="req-label">Format File:</span>
                    <span class="req-value">PNG dengan transparansi</span>
                </div>
                <div class="requirement-item">
                    <span class="req-label">Resolusi:</span>
                    <span class="req-value">150 DPI (high-resolution)</span>
                </div>
                <div class="requirement-item">
                    <span class="req-label">Dimensi Minimum:</span>
                    <span class="req-value">1500×1995 pixels</span>
                </div>
                <div class="requirement-item">
                    <span class="req-label">Dimensi Optimal:</span>
                    <span class="req-value">5000×5500 pixels</span>
                </div>
            </div>
            
            <div class="compatibility-matrix">
                <h4><i class="fas fa-table"></i> Kompatibilitas Produk</h4>
                <table class="compatibility-table">
                    <thead>
                        <tr>
                            <th>Dimensi Minimum</th>
                            <th>Kompatibilitas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>1500×1995 px</td>
                            <td>Produk Dasar</td>
                        </tr>
                        <tr>
                            <td>3000×3500 px</td>
                            <td>Produk Premium</td>
                        </tr>
                        <tr>
                            <td>5000×5500 px</td>
                            <td><strong>SEMUA Produk</strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Detail Produk -->
        <div class="product-detail">
            <div>
                <img src="<?= $produk_dipilih['gambar'] ?>" alt="<?= $produk_dipilih['nama'] ?>" class="product-image">
            </div>
            <div class="product-info">
                <span class="product-category"><?= $produk_dipilih['kategori'] ?></span>
                <h1><?= $produk_dipilih['nama'] ?></h1>
                <div class="product-price">Rp<?= number_format($produk_dipilih['harga'], 0, ',', '.') ?></div>
                <p class="product-description"><?= $produk_dipilih['deskripsi'] ?></p>
                
                <div class="product-actions">
                    <button class="wishlist-btn" id="wishlistBtn" data-id="<?= $produk_dipilih['id'] ?>">
                        <i class="<?= $in_wishlist ? 'fas' : 'far' ?> fa-heart"></i>
                    </button>

                    <!-- SKU Display -->
                <div id="skuDisplay" class="sku-display">
                    <div class="sku-label">SKU Produk:</div>
                    <div class="sku-value"></div>
                </div>

                    <form class="add-to-cart-form" id="addToCartForm">
                        <input type="hidden" name="produk_id" value="<?= $produk_dipilih['id'] ?>">
                        
                        <div class="quantity-selector">
                            <label for="quantity">Jumlah:</label>
                            <input type="number" id="quantity" name="jumlah" value="1" min="1">
                        </div>
                        
                        <!-- Upload Design Section -->
                        <div class="upload-section">
                            <h3><i class="fas fa-palette"></i> Custom Design</h3>
                            <p>Upload desain Anda sendiri atau pilih dari template kami</p>
                            
                            <!-- Validation Messages -->
                            <div id="validationMessage" class="validation-message"></div>
                            
                            <div class="upload-container" id="uploadContainer">
                                <div class="upload-icon">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <div class="upload-text">Klik atau drop file PNG di sini</div>
                                <div class="upload-subtext">File harus PNG dengan transparansi</div>
                                <div class="file-requirements">
                                    <strong>Persyaratan:</strong><br>
                                    • Format: PNG dengan transparansi<br>
                                    • Dimensi minimum: 1500×1995 pixels<br>
                                    • Dimensi optimal: 5000×5500 pixels<br>
                                    • Ukuran maksimal: 50MB
                                </div>
                                <input type="file" id="designFile" class="file-input" accept=".png">
                            </div>
                            
                            <!-- Upload Progress -->
                            <div id="uploadProgress" class="upload-progress">
                                <div id="uploadProgressBar" class="upload-progress-bar"></div>
                            </div>
                            
                            <!-- File Info -->
                            <div id="fileInfo" class="file-info">
                                <div id="fileName" class="file-name"></div>
                                <div id="fileDetails" class="file-details"></div>
                            </div>
                            
                            <!-- Template Section -->
                            <div class="template-section">
                                <h4><i class="fas fa-images"></i> Atau pilih dari template kami:</h4>
                                <div class="template-grid">
                                    <?php foreach ($templates as $template): ?>
                                    <div class="template-item" data-template="<?= $template['id'] ?>" data-preview="<?= $template['preview'] ?>">
                                        <img src="<?= $template['gambar'] ?>" alt="<?= $template['nama'] ?>">
                                        <div class="template-overlay">
                                            <i class="fas fa-check-circle" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                                            <span>Pilih Template</span>
                                        </div>
                                        <div class="template-name"><?= $template['nama'] ?></div>
                                        <div class="template-dimensions"><?= $template['dimensions']['width'] ?>×<?= $template['dimensions']['height'] ?> px</div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <img id="designPreview" class="design-preview" alt="Preview Desain">
                            <input type="hidden" name="custom_design" id="customDesignData">
                            <input type="hidden" name="selected_template" id="selectedTemplate">
                        </div>
                        
                        <button type="submit" class="add-to-cart-btn" id="addToCartButton">
                            <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading State -->
    <div class="loading" id="loadingState">
        <div class="loading-content">
            <i class="fas fa-spinner"></i>
            <h3>Memproses Upload</h3>
            <p>Memvalidasi desain dan mempersiapkan mockup...</p>
        </div>
    </div>
    <script src="js/product_variants.js"></script>
    <script src="js/enhanced_upload.js"></script>
</body>
<script>
        // Enhanced Design Upload Configuration (Frontend)
        const DesignUpload = {
            config: {
                allowedFormats: ['png'],
                minWidth: <?= DesignUploadConfig::MIN_WIDTH ?>,
                minHeight: <?= DesignUploadConfig::MIN_HEIGHT ?>,
                optimalWidth: <?= DesignUploadConfig::OPTIMAL_WIDTH ?>,
                optimalHeight: <?= DesignUploadConfig::OPTIMAL_HEIGHT ?>,
                maxFileSize: <?= DesignUploadConfig::MAX_FILE_SIZE ?>,
                requiredDPI: <?= DesignUploadConfig::REQUIRED_DPI ?>,
                productRequirements: <?= json_encode(DesignUploadConfig::PRODUCT_REQUIREMENTS) ?>
            },
            
            // Global state
            currentFile: null,
            selectedDesignType: null,
            selectedTemplateId: null,
            uploadedFileName: null,
            
            // Initialize
            init() {
                this.bindEvents();
                this.setupDragAndDrop();
            },
            
            // Bind event listeners
            bindEvents() {
                const uploadContainer = document.getElementById('uploadContainer');
                const fileInput = document.getElementById('designFile');
                
                uploadContainer.addEventListener('click', () => fileInput.click());
                fileInput.addEventListener('change', (e) => this.handleFileSelect(e.target.files[0]));
                
                // Template selection
                document.querySelectorAll('.template-item').forEach(item => {
                    item.addEventListener('click', () => this.selectTemplate(item));
                });
                
                // Wishlist button
                document.getElementById('wishlistBtn').addEventListener('click', this.toggleWishlist);
                
                // Add to cart form
                document.getElementById('addToCartForm').addEventListener('submit', this.handleAddToCart);
            },
            
            // Setup drag and drop
            setupDragAndDrop() {
                const uploadContainer = document.getElementById('uploadContainer');
                
                uploadContainer.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    uploadContainer.classList.add('dragover');
                });
                
                uploadContainer.addEventListener('dragleave', () => {
                    uploadContainer.classList.remove('dragover');
                });
                
                uploadContainer.addEventListener('drop', (e) => {
                    e.preventDefault();
                    uploadContainer.classList.remove('dragover');
                    
                    if (e.dataTransfer.files.length) {
                        this.handleFileSelect(e.dataTransfer.files[0]);
                    }
                });
            },
            
            // Handle file selection
            async handleFileSelect(file) {
                if (!file) return;
                
                this.currentFile = file;
                this.clearTemplateSelection();
                
                // Show loading
                this.showLoading();
                
                try {
                    // Basic validation
                    const basicValidation = this.validateFile(file);
                    if (basicValidation.errors.length > 0) {
                        this.hideLoading();
                        this.showValidationMessage(basicValidation.errors, basicValidation.warnings, 'error');
                        return;
                    }
                    
                    // Advanced validation (dimensions, transparency)
                    const advancedValidation = await this.validateImageDimensions(file);
                    if (!advancedValidation.valid) {
                        this.hideLoading();
                        this.showValidationMessage(advancedValidation.errors, advancedValidation.warnings, 'error');
                        return;
                    }
                    
                    // Show validation results
                    if (advancedValidation.warnings.length > 0) {
                        this.showValidationMessage([], advancedValidation.warnings, 'warning');
                    }
                    
                    // Show product compatibility
                    const compatibility = this.getProductCompatibility(
                        advancedValidation.dimensions.width, 
                        advancedValidation.dimensions.height
                    );
                    
                    // Update UI
                    this.updateFileInfo(file, advancedValidation.dimensions, compatibility);
                    this.showPreview(file);
                    
                    // Proceed with upload
                    await this.uploadFile(file);
                    
                } catch (error) {
                    this.hideLoading();
                    this.showNotification('Terjadi kesalahan saat memvalidasi file', 'error');
                    console.error('Validation error:', error);
                }
            },
            
            // Validate file before upload
            validateFile(file) {
                const errors = [];
                const warnings = [];
                
                // Check file format
                const fileName = file.name.toLowerCase();
                if (!fileName.endsWith('.png')) {
                    errors.push('File harus berformat PNG dengan transparansi. JPG/JPEG tidak diperbolehkan.');
                }
                
                // Check file size
                if (file.size > this.config.maxFileSize) {
                    errors.push(`Ukuran file terlalu besar. Maksimal ${this.config.maxFileSize / 1024 / 1024}MB`);
                }
                
                // Check file size is reasonable for high-res
                if (file.size < 1024 * 1024) { // Less than 1MB
                    warnings.push('File berukuran kecil. Pastikan resolusi cukup tinggi untuk kualitas printing terbaik.');
                }
                
                return { errors, warnings };
            },
            
            // Validate image dimensions using Canvas API
            validateImageDimensions(file) {
                return new Promise((resolve) => {
                    const img = new Image();
                    const canvas = document.createElement('canvas');
                    const ctx = canvas.getContext('2d');
                    
                    img.onload = () => {
                        const { width, height } = img;
                        const errors = [];
                        const warnings = [];
                        
                        // Check minimum dimensions
                        if (width < this.config.minWidth || height < this.config.minHeight) {
                            errors.push(`Dimensi minimum: ${this.config.minWidth}×${this.config.minHeight}px untuk produk dasar. File Anda: ${width}×${height}px`);
                        }
                        
                        // Check optimal dimensions
                        if (width < this.config.optimalWidth || height < this.config.optimalHeight) {
                            warnings.push(`Untuk kompatibilitas dengan SEMUA produk, gunakan dimensi ${this.config.optimalWidth}×${this.config.optimalHeight}px atau lebih besar. File Anda: ${width}×${height}px`);
                        }
                        
                        // Check transparency (basic check)
                        canvas.width = width;
                        canvas.height = height;
                        ctx.drawImage(img, 0, 0);
                        
                        // Sample a few pixels for transparency
                        const hasTransparency = this.checkTransparency(ctx, width, height);
                        if (!hasTransparency) {
                            warnings.push('Gambar tidak memiliki area transparan yang terdeteksi. Pastikan background transparan untuk hasil printing terbaik.');
                        }
                        
                        resolve({
                            valid: errors.length === 0,
                            errors,
                            warnings,
                            dimensions: { width, height }
                        });
                    };
                    
                    img.onerror = () => {
                        resolve({
                            valid: false,
                            errors: ['Gagal memuat gambar. Pastikan file adalah PNG yang valid.'],
                            warnings: [],
                            dimensions: null
                        });
                    };
                    
                    img.src = URL.createObjectURL(file);
                });
            },
            
            // Check for transparency in image
            checkTransparency(ctx, width, height) {
                // Check corners and center for transparency
                const checkPoints = [
                    [0, 0], [width-1, 0], [0, height-1], [width-1, height-1],
                    [Math.floor(width/2), Math.floor(height/2)]
                ];
                
                // Also check some random points
                for (let i = 0; i < 10; i++) {
                    checkPoints.push([
                        Math.floor(Math.random() * width),
                        Math.floor(Math.random() * height)
                    ]);
                }
                
                for (const [x, y] of checkPoints) {
                    try {
                        const pixel = ctx.getImageData(x, y, 1, 1).data;
                        const alpha = pixel[3]; // Alpha channel
                        if (alpha < 255) {
                            return true; // Has transparency
                        }
                    } catch (e) {
                        // Ignore errors for edge cases
                        continue;
                    }
                }
                
                return false;
            },
            
            // Get product compatibility based on dimensions
            getProductCompatibility(width, height) {
                const compatibility = [];
                
                Object.entries(this.config.productRequirements).forEach(([tier, requirements]) => {
                    if (width >= requirements.min_width && height >= requirements.min_height) {
                        compatibility.push({
                            tier: tier,
                            label: requirements.label
                        });
                    }
                });
                
                return compatibility;
            },
            
            // Upload file to server
            async uploadFile(file) {
                const formData = new FormData();
                formData.append('design_file', file);
                formData.append('product_id', <?= $produk_dipilih['id'] ?>);
                formData.append('action', 'upload_design');
                
                // Show progress
                this.showUploadProgress(0);
                
                try {
                    const response = await fetch('detail_product.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const data = await response.json();
                    this.hideLoading();
                    this.hideUploadProgress();
                    
                    if (data.success) {
                        this.selectedDesignType = 'upload';
                        this.uploadedFileName = data.file_name;
                        
                        // Show success message
                        this.showDetailedNotification(this.createUploadSuccessMessage(data), 'success');
                        
                        // Update UI
                        document.getElementById('uploadContainer').classList.add('has-file');
                        document.getElementById('customDesignData').value = data.file_name;
                        
                        // Auto-redirect after showing results
                        setTimeout(() => {
                            window.location.href = data.redirect_url;
                        }, 3000);
                        
                    } else {
                        this.showDetailedNotification(
                            this.createValidationErrorMessage(data.errors || [data.message], data.warnings || []),
                            'error'
                        );
                    }
                    
                } catch (error) {
                    this.hideLoading();
                    this.hideUploadProgress();
                    this.showNotification('Terjadi kesalahan saat mengupload file', 'error');
                    console.error('Upload error:', error);
                }
            },
            
            // Select template
            selectTemplate(templateElement) {
                // Show loading
                this.showLoading();
                
                // Clear file upload
                this.clearFileSelection();
                
                // Update template selection
                document.querySelectorAll('.template-item').forEach(item => {
                    item.classList.remove('selected');
                });
                templateElement.classList.add('selected');
                
                const templateId = templateElement.dataset.template;
                const previewUrl = templateElement.dataset.preview;
                
                this.selectedTemplateId = templateId;
                this.selectedDesignType = 'template';
                
                // Set values
                document.getElementById('selectedTemplate').value = templateId;
                
                // Show preview
                const preview = document.getElementById('designPreview');
                preview.src = previewUrl;
                preview.classList.add('show');
                
                // Send template selection to server
                const formData = new FormData();
                formData.append('select_template', '1');
                formData.append('template_id', templateId);
                formData.append('product_id', <?= $produk_dipilih['id'] ?>);
                
                fetch('detail_product.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    this.hideLoading();
                    
                    if (data.success) {
                        this.showNotification('Template dipilih! Mengarahkan ke halaman mockup...', 'success');
                        
                        // Redirect to mockup page after 2 seconds
                        setTimeout(() => {
                            window.location.href = data.redirect_url;
                        }, 2000);
                    } else {
                        this.showNotification('Gagal memilih template', 'error');
                    }
                })
                .catch(error => {
                    this.hideLoading();
                    console.error('Template selection error:', error);
                    this.showNotification('Terjadi kesalahan saat memilih template', 'error');
                });
            },
            
            // Toggle wishlist
            toggleWishlist(e) {
                const button = e.target.closest('#wishlistBtn');
                const productId = button.dataset.id;
                
                fetch('detail_product.php?action=toggle_wishlist', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `produk_id=${productId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const icon = button.querySelector('i');
                        if (data.in_wishlist) {
                            icon.className = 'fas fa-heart';
                            button.style.color = 'var(--wishlist)';
                            DesignUpload.showNotification('Ditambahkan ke wishlist', 'success');
                        } else {
                            icon.className = 'far fa-heart';
                            button.style.color = 'var(--text-muted)';
                            DesignUpload.showNotification('Dihapus dari wishlist', 'success');
                        }
                        DesignUpload.updateWishlistCount();
                    } else {
                        DesignUpload.showNotification('Gagal memperbarui wishlist: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Wishlist error:', error);
                    DesignUpload.showNotification('Terjadi kesalahan', 'error');
                });
            },
            
            // Handle add to cart
            handleAddToCart(e) {
                e.preventDefault();
                
                // Check if design is selected
                if (!DesignUpload.selectedDesignType) {
                    DesignUpload.showNotification('Pilih desain terlebih dahulu', 'warning');
                    return;
                }
                
                const formData = new FormData(e.target);
                formData.append('action', 'add_to_cart');
                
                // Add design information
                if (DesignUpload.selectedDesignType === 'upload' && DesignUpload.uploadedFileName) {
                    formData.append('custom_design', DesignUpload.uploadedFileName);
                } else if (DesignUpload.selectedDesignType === 'template' && DesignUpload.selectedTemplateId) {
                    formData.append('selected_template', DesignUpload.selectedTemplateId);
                }
                
                fetch('detail_product.php?action=add_to_cart', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        DesignUpload.showNotification('Produk berhasil ditambahkan ke keranjang!', 'success');
                        DesignUpload.updateCartCount();
                    } else {
                        DesignUpload.showNotification('Gagal menambahkan produk: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Add to cart error:', error);
                    DesignUpload.showNotification('Terjadi kesalahan', 'error');
                });
            },
            
            // UI Helper Methods
            showLoading() {
                document.getElementById('loadingState').classList.add('show');
                document.body.style.overflow = 'hidden';
            },
            
            hideLoading() {
                document.getElementById('loadingState').classList.remove('show');
                document.body.style.overflow = 'auto';
            },
            
            showUploadProgress(percent) {
                const progress = document.getElementById('uploadProgress');
                const progressBar = document.getElementById('uploadProgressBar');
                progress.classList.add('show');
                progressBar.style.width = percent + '%';
            },
            
            hideUploadProgress() {
                document.getElementById('uploadProgress').classList.remove('show');
            },
            
            updateFileInfo(file, dimensions, compatibility) {
                const fileInfo = document.getElementById('fileInfo');
                const fileName = document.getElementById('fileName');
                const fileDetails = document.getElementById('fileDetails');
                
                fileName.textContent = file.name;
                
                fileDetails.innerHTML = `
                    <div class="file-detail">
                        <strong>Ukuran:</strong> ${(file.size / 1024 / 1024).toFixed(2)} MB
                    </div>
                    <div class="file-detail">
                        <strong>Dimensi:</strong> ${dimensions.width}×${dimensions.height} px
                    </div>
                    <div class="file-detail">
                        <strong>Kompatibel:</strong> ${compatibility.map(c => c.label).join(', ')}
                    </div>
                `;
                
                fileInfo.classList.add('show');
            },
            
            showPreview(file) {
                const preview = document.getElementById('designPreview');
                const reader = new FileReader();
                
                reader.onload = (e) => {
                    preview.src = e.target.result;
                    preview.classList.add('show');
                };
                
                reader.readAsDataURL(file);
            },
            
            clearFileSelection() {
                document.getElementById('designFile').value = '';
                document.getElementById('fileInfo').classList.remove('show');
                document.getElementById('designPreview').classList.remove('show');
                document.getElementById('customDesignData').value = '';
                document.getElementById('uploadContainer').classList.remove('has-file');
                this.currentFile = null;
                this.uploadedFileName = null;
            },
            
            clearTemplateSelection() {
                document.querySelectorAll('.template-item').forEach(item => {
                    item.classList.remove('selected');
                });
                document.getElementById('selectedTemplate').value = '';
                this.selectedTemplateId = null;
            },
            
            showValidationMessage(errors, warnings, type) {
                const messageDiv = document.getElementById('validationMessage');
                let content = '';
                
                if (errors.length > 0) {
                    content += `
                        <h4><i class="fas fa-exclamation-triangle"></i> Error</h4>
                        <ul>${errors.map(error => `<li>${error}</li>`).join('')}</ul>
                    `;
                }
                
                if (warnings.length > 0) {
                    content += `
                        <h4><i class="fas fa-exclamation-circle"></i> Peringatan</h4>
                        <ul>${warnings.map(warning => `<li>${warning}</li>`).join('')}</ul>
                    `;
                }
                
                messageDiv.innerHTML = content;
                messageDiv.className = `validation-message ${type} show`;
            },
            
            // Notification system
            showNotification(message, type = 'success') {
                // Simple notification (you can enhance this)
                const notification = document.createElement('div');
                notification.className = `simple-notification ${type}`;
                notification.textContent = message;
                notification.style.cssText = `
                    position: fixed;
                    bottom: 20px;
                    right: 20px;
                    background: ${type === 'success' ? 'var(--success)' : type === 'error' ? 'var(--error)' : 'var(--warning)'};
                    color: white;
                    padding: 1rem;
                    border-radius: var(--border-radius);
                    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.3);
                    z-index: 3000;
                    max-width: 300px;
                `;
                
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    notification.remove();
                }, 4000);
            },
            
            showDetailedNotification(htmlContent, type = 'success') {
                let detailNotification = document.getElementById('detailNotification');
                if (!detailNotification) {
                    detailNotification = document.createElement('div');
                    detailNotification.id = 'detailNotification';
                    detailNotification.className = 'detail-notification';
                    document.body.appendChild(detailNotification);
                }
                
                detailNotification.innerHTML = `
                    <button class="notification-close">&times;</button>
                    ${htmlContent}
                `;
                detailNotification.className = `detail-notification ${type} show`;
                
                // Close button functionality
                detailNotification.querySelector('.notification-close').addEventListener('click', () => {
                    detailNotification.classList.remove('show');
                });
                
                // Auto-hide after 10 seconds for success, keep error visible
                if (type === 'success') {
                    setTimeout(() => {
                        detailNotification.classList.remove('show');
                    }, 10000);
                }
            },
            
            createValidationErrorMessage(errors, warnings) {
                let message = '<div class="validation-results">';
                
                if (errors.length > 0) {
                    message += '<div class="validation-errors"><h4><i class="fas fa-times-circle"></i> Persyaratan tidak terpenuhi:</h4><ul>';
                    errors.forEach(error => {
                        message += `<li>${error}</li>`;
                    });
                    message += '</ul></div>';
                }
                
                if (warnings.length > 0) {
                    message += '<div class="validation-warnings"><h4><i class="fas fa-exclamation-triangle"></i> Peringatan:</h4><ul>';
                    warnings.forEach(warning => {
                        message += `<li>${warning}</li>`;
                    });
                    message += '</ul></div>';
                }
                
                message += '</div>';
                return message;
            },
            
            createUploadSuccessMessage(data) {
                const compatibilityList = data.compatible_products.map(cp => cp.label).join(', ');
                
                let message = `<div class="upload-success">
                    <h4><i class="fas fa-check-circle"></i> Upload Berhasil!</h4>
                    <p><strong>File:</strong> ${data.file_name}</p>
                    <p><strong>Dimensi:</strong> ${data.image_info.width}×${data.image_info.height} pixels</p>
                    <p><strong>Ukuran:</strong> ${(data.image_info.file_size / 1024 / 1024).toFixed(2)} MB</p>
                    <p><strong>Kompatibel dengan:</strong> ${compatibilityList}</p>
                    <p><i class="fas fa-spinner fa-spin"></i> Mengarahkan ke halaman mockup...</p>
                </div>`;
                
                if (data.warnings && data.warnings.length > 0) {
                    message += '<div class="validation-warnings"><h4><i class="fas fa-exclamation-triangle"></i> Catatan:</h4><ul>';
                    data.warnings.forEach(warning => {
                        message += `<li>${warning}</li>`;
                    });
                    message += '</ul></div>';
                }
                
                return message;
            },
            
            updateCartCount() {
                fetch('detail_product.php?action=get_cart_count')
                    .then(response => response.json())
                    .then(data => {
                        document.querySelector('.cart-count').textContent = data.total;
                    })
                    .catch(error => console.error('Error updating cart count:', error));
            },
            
            updateWishlistCount() {
                fetch('detail_product.php?action=get_wishlist_count')
                    .then(response => response.json())
                    .then(data => {
                        document.querySelector('.wishlist-count').textContent = data.total;
                    })
                    .catch(error => console.error('Error updating wishlist count:', error));
            }
        };

        // Handle perubahan warna dan ukuran produk
document.addEventListener('DOMContentLoaded', function() {
    // Color selection
    document.querySelectorAll('.color-option').forEach(option => {
        option.addEventListener('click', function() {
            const color = this.dataset.color;
            
            // Update selected color
            document.querySelectorAll('.color-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            this.classList.add('selected');
            
            // Update product image
            fetchProductImage(color);
            
            // Update SKU display
            updateSKU();
        });
    });
    
    // Size selection
    document.querySelectorAll('.size-option').forEach(option => {
        option.addEventListener('click', function() {
            if(this.classList.contains('disabled')) return;
            
            document.querySelectorAll('.size-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            this.classList.add('selected');
            
            // Update SKU display
            updateSKU();
        });
    });
    
    function fetchProductImage(color) {
        const productId = <?= $produk_dipilih['id'] ?>;
        fetch(`detail_product.php?action=get_product_image&product_id=${productId}&color=${color}`)
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    document.getElementById('productMainImage').src = data.image_url;
                }
            });
    }
    
    function updateSKU() {
        // This will be updated after design selection
        const skuDisplay = document.getElementById('skuDisplay');
        if(skuDisplay) {
            skuDisplay.textContent = 'SKU akan digenerate setelah memilih desain';
        }
    }
});

// Extend DesignUpload class untuk handle SKU generation
DesignUpload.generateSKU = function(productId, color, size, designId) {
    // Format: POD-{productId}-{colorCode}-{sizeCode}-{designId}
    const colorCode = color.substring(0, 3).toUpperCase();
    const sizeCode = size.substring(0, 3).toUpperCase();
    return `POD-${productId}-${colorCode}-${sizeCode}-${designId.substring(0, 6)}`;
};

// Modify upload success handler
DesignUpload.handleUploadSuccess = function(data) {
    // Get selected color and size
    const color = document.querySelector('.color-option.selected').dataset.color;
    const size = document.querySelector('.size-option.selected').dataset.size;
    
    // Generate SKU
    const sku = this.generateSKU(data.product_id, color, size, data.file_name);
    
    // Update SKU display
    const skuDisplay = document.getElementById('skuDisplay');
    skuDisplay.textContent = sku;
    skuDisplay.classList.add('show');
    
    // Continue with original success handling
    this.originalHandleUploadSuccess(data);
};

// Save original function
DesignUpload.originalHandleUploadSuccess = DesignUpload.handleUploadSuccess;
        
        // Initialize when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            DesignUpload.init();
            console.log('Enhanced Design Upload System initialized');
        });
    </script>
</html>