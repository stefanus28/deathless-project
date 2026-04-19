<?php
// Validasi session dan role admin
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Koneksi database
require_once '../config/db.php';

// Fungsi untuk upload gambar
function uploadImage($file) {
    $targetDir = "../uploads/products/";
    $fileName = uniqid() . '-' . basename($file["name"]);
    $targetFile = $targetDir . $fileName;
    $imageFileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

    // Validasi gambar
    $check = getimagesize($file["tmp_name"]);
    if ($check === false) {
        return ['success' => false, 'message' => 'File bukan gambar'];
    }

    // Batasi ukuran file (max 2MB)
    if ($file["size"] > 2000000) {
        return ['success' => false, 'message' => 'Ukuran gambar terlalu besar (max 2MB)'];
    }

    // Hanya format tertentu
    if (!in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
        return ['success' => false, 'message' => 'Hanya format JPG, JPEG, PNG & GIF yang diizinkan'];
    }

    // Upload file
    if (move_uploaded_file($file["tmp_name"], $targetFile)) {
        return ['success' => true, 'path' => "uploads/products/" . $fileName];
    } else {
        return ['success' => false, 'message' => 'Gagal mengupload gambar'];
    }
}

// Handle form tambah produk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_produk'])) {
    // Validasi CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die(json_encode(['success' => false, 'message' => 'Invalid CSRF token']));
    }

    // Validasi input
    $requiredFields = ['sku', 'nama', 'kategori', 'harga', 'stok'];
    foreach ($requiredFields as $field) {
        if (empty($_POST[$field])) {
            die(json_encode(['success' => false, 'message' => "Field $field harus diisi"]));
        }
    }

    // Handle kategori baru
    // Handle kategori baru
$kategori = $_POST['kategori'];
// Di bagian handle kategori baru
if ($kategori === '_new' && !empty($_POST['new_kategori'])) {
    $kategori = trim($_POST['new_kategori']);
    
    // Validasi panjang kategori
    if (strlen($kategori) > 50) {
        die(json_encode(['success' => false, 'message' => 'Nama kategori maksimal 50 karakter']));
    }
    
    // Validasi karakter khusus
    if (preg_match('/[^a-zA-Z0-9 \-]/', $kategori)) {
        die(json_encode(['success' => false, 'message' => 'Kategori mengandung karakter tidak valid']));
    }
}
    // Upload gambar
    $gambarPath = null;
    if (!empty($_FILES['gambar']['name'])) {
        $uploadResult = uploadImage($_FILES['gambar']);
        if (!$uploadResult['success']) {
            die(json_encode(['success' => false, 'message' => $uploadResult['message']]));
        }
        $gambarPath = $uploadResult['path'];
    }
   
    // Simpan ke database dengan kolom baru
    try {
          $pdo->beginTransaction();
        // Insert produk baru (ID akan otomatis terisi)
        $stmt = $pdo->prepare("INSERT INTO products (
            sku, nama, kategori, harga, harga_reseller, diskon,
            deskripsi, gambar, stok, stok_minimal, berat, is_active
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $_POST['sku'],
            $_POST['nama'],
            $kategori,
            $_POST['harga'],
            $_POST['harga_reseller'] ?? null,
            $_POST['diskon'] ?? 0,
            $_POST['deskripsi'] ?? null,
            $gambarPath,
            $_POST['stok'],
            $_POST['stok_minimal'] ?? 5,
            $_POST['berat'] ?? 0,
            isset($_POST['is_active']) ? 1 : 0
        ]);

        // Dapatkan ID yang baru saja di-generate
        // Ubah semua instance $productId menjadi $produkId untuk konsistensi
        $newProdukId = $pdo->lastInsertId();

        $logStmt = $pdo->prepare("INSERT INTO stok_log (
    produk_id, 
    jumlah, 
    jenis, 
    keterangan, 
    admin_id,
    stok_sebelumnya,  // Jika kolom ini ada
    stok_sesudah      // Jika kolom ini ada
) VALUES (?, ?, 'masuk', 'Stok awal', ?, ?, ?)");
$logStmt->execute([
    $newProdukId,
    $_POST['stok'],
    $_SESSION['user_id'],
    0,  // stok_sebelumnya
    $_POST['stok']  // stok_sesudah
]);

        // Gunakan nama variabel yang konsisten (disarankan $newProdukId)
        echo json_encode([
            'success' => true,
            'message' => 'Produk berhasil ditambahkan',
            'produk_id' => $newProdukId  // Sesuaikan dengan variabel yang didefinisikan
        ]);
        $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    die(json_encode(['success' => false, 'message' => 'Gagal menambahkan produk: ' . $e->getMessage()]));
}
}

// Ambil data produk
$products = $pdo->query("SELECT * FROM products ORDER BY nama")->fetchAll();

$nextIdQuery = $pdo->query("SELECT AUTO_INCREMENT 
                           FROM information_schema.TABLES 
                           WHERE TABLE_SCHEMA = DATABASE() 
                           AND TABLE_NAME = 'products'");
$nextId = $nextIdQuery->fetchColumn();
$suggestedSku = 'PROD-' . str_pad($nextId, 4, '0', STR_PAD_LEFT);
// Kategori unik untuk filter
$categories = $pdo->query("SELECT DISTINCT kategori FROM products ORDER BY kategori")->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="greeting">
    <h2>Manajemen Produk</h2>
    <p class="text-muted">Kelola produk yang tersedia di sistem</p>
</div>

<!-- Modal Tambah Produk -->
<!-- Modal Tambah Produk -->
<div class="modal fade" id="tambahProdukModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Produk Baru</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="tambahProdukForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="tambah_produk" value="1">
                    
                    <!-- Bagian baru: SKU dan Data Tambahan -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="sku">SKU (Kode Produk)</label>
                               <input type="text" class="form-control" id="sku" name="sku" 
                                value="<?= $suggestedSku ?>" required
                                pattern="[A-Za-z0-9-]+" title="Format: PROD-001">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nama">Nama Produk</label>
                                <input type="text" class="form-control" id="nama" name="nama" required>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Kategori dan Status -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="kategori">Kategori</label>
                                <select class="form-control" id="kategori" name="kategori" required>
                                    <option value="">Pilih Kategori</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                                    <?php endforeach; ?>
                                    <option value="_new">+ Kategori Baru</option> <!-- Opsi tambah baru -->
                                </select>
                                <input type="text" class="form-control mt-2" id="newKategori" name="new_kategori" 
                                    style="display: none;" placeholder="Masukkan nama kategori baru">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group form-check">
                                <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" checked>
                                <label class="form-check-label" for="is_active">Produk Aktif</label>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Harga dan Diskon -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="harga">Harga Normal (Rp)</label>
                                <input type="number" class="form-control" id="harga" name="harga" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="harga_reseller">Harga Reseller (Rp)</label>
                                <input type="number" class="form-control" id="harga_reseller" name="harga_reseller" min="0">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="diskon">Diskon (%)</label>
                                <input type="number" class="form-control" id="diskon" name="diskon" min="0" max="100" value="0">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Stok dan Pengukuran -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="stok">Stok Awal</label>
                                <input type="number" class="form-control" id="stok" name="stok" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="stok_minimal">Stok Minimal</label>
                                <input type="number" class="form-control" id="stok_minimal" name="stok_minimal" min="0" value="5">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="berat">Berat (gram)</label>
                                <input type="number" class="form-control" id="berat" name="berat" min="0" step="0.01" value="0">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Deskripsi dan Gambar -->
                    <div class="form-group">
                        <label for="deskripsi">Deskripsi Produk</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="gambar">Gambar Produk</label>
                        <div class="custom-file">
                            <input type="file" class="custom-file-input" id="gambar" name="gambar" accept="image/*">
                            <label class="custom-file-label" for="gambar">Pilih file...</label>
                        </div>
                        <small class="form-text text-muted">Format: JPG, PNG, GIF (max 2MB)</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Produk</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Tabel Produk -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="produkTable">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Gambar</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="8" class="text-center">Belum ada produk</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?= htmlspecialchars($product['sku'] ?? '-') ?></td>
                            <td>
                                <img src="<?= $product['gambar'] ? htmlspecialchars($product['gambar']) : 'https://via.placeholder.com/50x50?text=No+Image' ?>" 
                                     alt="<?= htmlspecialchars($product['nama']) ?>" 
                                     style="width: 50px; height: 50px; object-fit: cover;">
                            </td>
                            <td><?= htmlspecialchars($product['nama']) ?></td>
                            <td><?= htmlspecialchars($product['kategori']) ?></td>
                            <td>
                                Rp<?= number_format($product['harga'], 0, ',', '.') ?>
                                <?php if ($product['diskon'] > 0): ?>
                                    <span class="badge badge-success">Diskon <?= $product['diskon'] ?>%</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= $product['stok'] ?>
                                <?php if ($product['stok'] <= $product['stok_minimal']): ?>
                                    <span class="badge badge-warning">Stok Rendah</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= $product['is_active'] ? 
                                    '<span class="badge badge-success">Aktif</span>' : 
                                    '<span class="badge badge-secondary">Nonaktif</span>' ?>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-info edit-produk" data-id="<?= $product['id'] ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-danger hapus-produk" data-id="<?= $product['id'] ?>">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Toggle input kategori baru
    $('#kategori').change(function() {
        if ($(this).val() === '_new') {
            $('#newKategori').show().focus();
        } else {
            $('#newKategori').hide();
        }
    });

    // Filter kategori
    $('#filterKategori').change(function() {
        const kategori = $(this).val();
        $('#produkTable tbody tr').each(function() {
            const rowKategori = $(this).find('td:nth-child(3)').text();
            if (kategori === '' || rowKategori === kategori) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });

    // Form tambah produk
    // Inisialisasi form tambah produk
$('#tambahProdukForm').submit(function(e) {
    e.preventDefault();
    const form = $(this);
    
    $.ajax({
        url: 'management_barang_content.php',
        type: 'POST',
        data: new FormData(this),
        processData: false,
        contentType: false,
        success: function(response) {
            if (response.success) {
                // Tampilkan ID produk baru di notifikasi
                showNotification(
                    `Produk berhasil ditambahkan! ID: ${response.product_id}`, 
                    'success'
                );
                
                // Refresh tabel
                loadContent('management_barang');
                $('#tambahProdukModal').modal('hide');
            }
        }
    });
});
// Fungsi untuk update tampilan log stok
function updateStockLog(productId) {
    $.get('get_stock_log.php', { product_id: productId }, function(data) {
        $('#stockLogContainer').html(data);
    });
}

// Toggle input kategori baru
$('#kategori').change(function() {
    if ($(this).val() === '_new') {
        $('#newKategori').show().focus();
    } else {
        $('#newKategori').hide();
    }
});

    // Handler edit produk
    $('.edit-produk').click(function() {
        const productId = $(this).data('id');
        $('#editProdukModal').modal('show');
        
        $.get(`get_product.php?id=${productId}`, function(data) {
            $('#editProdukBody').html(data);
        }).fail(function() {
            $('#editProdukBody').html('<div class="alert alert-danger">Gagal memuat data produk</div>');
        });
    });

    // Handler hapus produk
    $('.hapus-produk').click(function() {
        const productId = $(this).data('id');
        
        if (confirm('Apakah Anda yakin ingin menghapus produk ini?')) {
            $.post('delete_product.php', {
                id: productId,
                csrf_token: '<?= $_SESSION['csrf_token'] ?>'
            }, function(response) {
                if (response.success) {
                    showNotification(response.message, 'success');
                    setTimeout(() => {
                        loadContent('management_barang');
                    }, 1000);
                } else {
                    showNotification(response.message, 'error');
                }
            }).fail(function() {
                showNotification('Terjadi kesalahan sistem', 'error');
            });
        }
    });
});
</script>