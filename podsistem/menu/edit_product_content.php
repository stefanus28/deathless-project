<?php
require_once '../config/db.php';

$db = new Database();
$conn = $db->connect();

$productId = $_GET['id'] ?? null;
if (!$productId) {
    die('Product ID is required');
}

// Get product data
$product = $conn->query("SELECT * FROM products WHERE product_id = $productId")->fetch();
if (!$product) {
    die('Product not found');
}

// Get categories
$categories = $conn->query("SELECT * FROM product_categories")->fetchAll();

// Get colors
$colors = $conn->query("SELECT * FROM product_colors WHERE product_id = $productId")->fetchAll();

// Get sizes
$sizes = $conn->query("SELECT * FROM product_sizes WHERE product_id = $productId")->fetchAll();
?>

<div class="greeting">
    <h2>Edit Produk</h2>
    <p class="text-muted">Edit detail produk dan varian</p>
</div>

<div class="card mb-4">
    <div class="card-header">
        Form Edit Produk
    </div>
    <div class="card-body">
        <form id="editProductForm" onsubmit="submitEditProductForm(event)">
            <input type="hidden" name="action" value="edit_product">
            <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">Nama Produk</label>
                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($product['name']) ?>" required>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label">Kategori</label>
                    <select name="category_id" class="form-control">
                        <option value="">Pilih Kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= $category['category_id'] ?>" <?= $category['category_id'] == $product['category_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($category['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label">Tipe Produk</label>
                    <select name="product_type" class="form-control" required>
                        <option value="tshirt" <?= $product['product_type'] == 'tshirt' ? 'selected' : '' ?>>T-Shirt</option>
                        <option value="hoodie" <?= $product['product_type'] == 'hoodie' ? 'selected' : '' ?>>Hoodie</option>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label">Kualitas</label>
                    <select name="quality" class="form-control" required>
                        <option value="regular" <?= $product['quality'] == 'regular' ? 'selected' : '' ?>>Regular</option>
                        <option value="premium" <?= $product['quality'] == 'premium' ? 'selected' : '' ?>>Premium</option>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select name="is_active" class="form-control" required>
                        <option value="1" <?= $product['is_active'] ? 'selected' : '' ?>>Aktif</option>
                        <option value="0" <?= !$product['is_active'] ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label">Harga Dasar (Rp)</label>
                    <input type="number" name="base_price" class="form-control" value="<?= $product['base_price'] ?>" required>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label">Gambar Produk</label>
                    <input type="file" name="product_image" class="form-control">
                    <?php if ($product['image_url']): ?>
                        <div class="mt-2">
                            <img src="../uploads/products/<?= $product['image_url'] ?>" class="product-image img-thumbnail" style="max-width: 200px;">
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="col-12">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($product['description']) ?></textarea>
                </div>
            </div>

            <div class="d-flex justify-content-between">
                <button type="button" class="btn btn-secondary" onclick="loadContent('manage_products')">Kembali</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Varian Warna -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Varian Warna</span>
        <button class="btn btn-sm btn-primary" onclick="showAddColorModal(<?= $product['product_id'] ?>)">
            <i class="fas fa-plus"></i> Tambah Warna
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Warna</th>
                        <th>Kode Warna</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($colors as $color): ?>
                    <tr data-color-id="<?= $color['color_id'] ?>">
                        <td><?= htmlspecialchars($color['color_name']) ?></td>
                        <td>
                            <span class="badge" style="background-color: <?= $color['color_code'] ?>; color: white;">
                                <?= $color['color_code'] ?>
                            </span>
                        </td>
                        <td><?= $color['stock'] ?></td>
                        <td>
                            <button class="btn btn-sm btn-danger" onclick="deleteColor(<?= $color['color_id'] ?>, <?= $product['product_id'] ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Varian Ukuran -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Varian Ukuran</span>
        <button class="btn btn-sm btn-primary" onclick="showAddSizeModal(<?= $product['product_id'] ?>)">
            <i class="fas fa-plus"></i> Tambah Ukuran
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Ukuran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sizes as $size): ?>
                    <tr data-size-id="<?= $size['size_id'] ?>">
                        <td><?= htmlspecialchars($size['size_name']) ?></td>
                        <td>
                            <button class="btn btn-sm btn-danger" onclick="deleteSize(<?= $size['size_id'] ?>, <?= $product['product_id'] ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Color Modal -->
<div id="addColorModal" class="modal-container" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">Tambah Warna Baru</h5>
            <button type="button" class="close-btn" onclick="hideModal('addColorModal')">&times;</button>
        </div>
        <form id="addColorForm" onsubmit="submitColorForm(event)">
            <input type="hidden" name="product_id" id="colorProductId">
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama Warna</label>
                    <input type="text" name="color_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Kode Warna (Hex)</label>
                    <input type="color" name="color_code" class="form-control form-control-color" value="#ffffff" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Stok Awal</label>
                    <input type="number" name="stock" class="form-control" value="0" min="0" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="hideModal('addColorModal')">Tutup</button>
                <button type="submit" class="btn btn-primary">Simpan Warna</button>
            </div>
        </form>
    </div>
</div>

<!-- Add Size Modal -->
<div id="addSizeModal" class="modal-container" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">Tambah Ukuran Baru</h5>
            <button type="button" class="close-btn" onclick="hideModal('addSizeModal')">&times;</button>
        </div>
        <form id="addSizeForm" onsubmit="submitSizeForm(event)">
            <input type="hidden" name="product_id" id="sizeProductId">
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama Ukuran</label>
                    <input type="text" name="size_name" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="hideModal('addSizeModal')">Tutup</button>
                <button type="submit" class="btn btn-primary">Simpan Ukuran</button>
            </div>
        </form>
    </div>
</div>

<script>
// Show add color modal
function showAddColorModal(productId) {
    document.getElementById('colorProductId').value = productId;
    document.getElementById('addColorModal').style.display = 'flex';
}

// Show add size modal
function showAddSizeModal(productId) {
    document.getElementById('sizeProductId').value = productId;
    document.getElementById('addSizeModal').style.display = 'flex';
}

// Hide modal
function hideModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Submit edit product form
function submitEditProductForm(event) {
    event.preventDefault();
    
    const form = event.target;
    const formData = new FormData(form);
    
    fetch('process_product.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-CSRF-Token': '<?= $_SESSION['csrf_token'] ?>'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            
            // Reload edit page after 1 second
            setTimeout(() => {
                loadContent('edit_product', {id: <?= $product['product_id'] ?>});
            }, 1000);
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        showNotification('Terjadi kesalahan sistem', 'error');
        console.error('Error:', error);
    });
}

// Submit color form
function submitColorForm(event) {
    event.preventDefault();
    
    const form = event.target;
    const formData = new FormData(form);
    
    fetch('process_color.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-CSRF-Token': '<?= $_SESSION['csrf_token'] ?>'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            hideModal('addColorModal');
            showNotification(data.message, 'success');
            
            // Reload edit page after 1 second
            setTimeout(() => {
                loadContent('edit_product', {id: <?= $product['product_id'] ?>});
            }, 1000);
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        showNotification('Terjadi kesalahan sistem', 'error');
        console.error('Error:', error);
    });
}

// Submit size form
function submitSizeForm(event) {
    event.preventDefault();
    
    const form = event.target;
    const formData = new FormData(form);
    
    fetch('process_size.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-CSRF-Token': '<?= $_SESSION['csrf_token'] ?>'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            hideModal('addSizeModal');
            showNotification(data.message, 'success');
            
            // Reload edit page after 1 second
            setTimeout(() => {
                loadContent('edit_product', {id: <?= $product['product_id'] ?>});
            }, 1000);
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        showNotification('Terjadi kesalahan sistem', 'error');
        console.error('Error:', error);
    });
}

// Delete color
function deleteColor(colorId, productId) {
    if (confirm('Apakah Anda yakin ingin menghapus warna ini?')) {
        fetch('process_color.php?delete=' + colorId + '&product_id=' + productId, {
            headers: {
                'X-CSRF-Token': '<?= $_SESSION['csrf_token'] ?>'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.message, 'success');
                
                // Reload edit page after 1 second
                setTimeout(() => {
                    loadContent('edit_product', {id: productId});
                }, 1000);
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            showNotification('Terjadi kesalahan sistem', 'error');
            console.error('Error:', error);
        });
    }
}

// Delete size
function deleteSize(sizeId, productId) {
    if (confirm('Apakah Anda yakin ingin menghapus ukuran ini?')) {
        fetch('process_size.php?delete=' + sizeId + '&product_id=' + productId, {
            headers: {
                'X-CSRF-Token': '<?= $_SESSION['csrf_token'] ?>'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.message, 'success');
                
                // Reload edit page after 1 second
                setTimeout(() => {
                    loadContent('edit_product', {id: productId});
                }, 1000);
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            showNotification('Terjadi kesalahan sistem', 'error');
            console.error('Error:', error);
        });
    }
}

// Show notification
function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}
</script>