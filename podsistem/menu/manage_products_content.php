<?php
require_once '../config/db.php';

$db = new Database();
$conn = $db->connect();

// Handle actions via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'delete_product') {
            $productId = $_POST['product_id'] ?? null;
            
            if (!$productId) {
                throw new Exception("Product ID is required");
            }
            
            $conn->beginTransaction();
            
            // Delete related data first
            $conn->exec("DELETE FROM inventory WHERE product_id = $productId");
            $conn->exec("DELETE FROM product_colors WHERE product_id = $productId");
            $conn->exec("DELETE FROM product_sizes WHERE product_id = $productId");
            
            // Delete product
            $stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
            $stmt->execute([$productId]);
            
            $conn->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Produk berhasil dihapus'
            ]);
            exit();
        }
        
    } catch (Exception $e) {
        if (isset($conn) && $conn->inTransaction()) {
            $conn->rollBack();
        }
        
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
        exit();
    }
}

// Get all products with variants count and total stock
$products = $conn->query("
    SELECT p.*, 
           (SELECT COUNT(*) FROM product_colors WHERE product_id = p.product_id) as color_count,
           (SELECT COUNT(*) FROM product_sizes WHERE product_id = p.product_id) as size_count,
           (SELECT SUM(quantity) FROM inventory WHERE product_id = p.product_id) as total_stock
    FROM products p
    ORDER BY p.created_at DESC
")->fetchAll();

// Get all categories
$categories = $conn->query("SELECT * FROM product_categories")->fetchAll();
?>

<div class="greeting">
    <h2>Kelola Produk</h2>
    <p class="text-muted">Manajemen produk dan varian</p>
</div>

<!-- Add Product Button -->
<div class="mb-4">
    <button class="btn btn-primary" onclick="showAddProductModal()">
        <i class="fas fa-plus"></i> Tambah Produk Baru
    </button>
</div>

<!-- Products Grid -->
<div class="row" id="productsContainer">
    <?php if (count($products) > 0): ?>
        <?php foreach ($products as $product): ?>
        <div class="col-md-4 mb-4 product-card-wrapper" data-id="<?= $product['product_id'] ?>">
            <div class="product-card h-100">
                <?php if ($product['image_url'] ?? false): ?>
                    <img src="../uploads/products/<?= $product['image_url'] ?>" class="product-image w-100">
                <?php else: ?>
                    <div class="product-image w-100 bg-secondary d-flex align-items-center justify-content-center">
                        <i class="fas fa-image fa-3x text-light"></i>
                    </div>
                <?php endif; ?>
                
                <div class="p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <h5 class="mb-1"><?= htmlspecialchars($product['name']) ?></h5>
                        <span class="badge <?= $product['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                            <?= $product['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                        </span>
                    </div>
                    
                    <p class="text-muted small mb-2">
                        <?= ucfirst($product['product_type']) ?> • <?= ucfirst($product['quality']) ?>
                    </p>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span class="font-weight-bold">Rp<?= number_format($product['base_price'], 0, ',', '.') ?></span>
                        <div>
                            <span class="badge bg-primary">
                                <i class="fas fa-boxes"></i> <?= $product['total_stock'] ?? 0 ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <div>
                            <span class="variant-badge badge bg-info">
                                <i class="fas fa-palette"></i> <?= $product['color_count'] ?>
                            </span>
                            <span class="variant-badge badge bg-info">
                                <i class="fas fa-ruler"></i> <?= $product['size_count'] ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="action-buttons mt-3 d-flex gap-2">
                        <button onclick="editProduct(<?= $product['product_id'] ?>)" class="btn btn-sm btn-warning flex-grow-1">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button onclick="deleteProduct(<?= $product['product_id'] ?>)" class="btn btn-sm btn-danger flex-grow-1">
                            <i class="fas fa-trash"></i> Hapus
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <h4>Belum ada produk</h4>
                <p>Mulai dengan menambahkan produk baru</p>
                <button class="btn btn-primary" onclick="showAddProductModal()">
                    <i class="fas fa-plus"></i> Tambah Produk
                </button>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Add Product Modal (Hidden by default) -->
<div id="addProductModal" class="modal-container" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">Tambah Produk Baru</h5>
            <button type="button" class="close-btn" onclick="hideModal('addProductModal')">&times;</button>
        </div>
        <form id="addProductForm" onsubmit="submitProductForm(event)" enctype="multipart/form-data">
            <div class="modal-body">
                <input type="hidden" name="action" value="add_product">
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Nama Produk</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Kategori</label>
                            <select name="category_id" class="form-control">
                                <option value="">Pilih Kategori</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= $category['category_id'] ?>"><?= htmlspecialchars($category['category_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Tipe Produk</label>
                            <select name="product_type" class="form-control" required>
                                <option value="tshirt">T-Shirt</option>
                                <option value="hoodie">Hoodie</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Kualitas</label>
                            <select name="quality" class="form-control" required>
                                <option value="regular">Regular</option>
                                <option value="premium">Premium</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Harga Dasar (Rp)</label>
                            <input type="number" name="base_price" class="form-control" required min="0">
                        </div>
                        
                        <div class="form-group">
                            <label>Status</label>
                            <select name="is_active" class="form-control" required>
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-12">
                        <div class="form-group">
                            <label>Deskripsi</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Gambar Produk</label>
                            <input type="file" name="product_image" class="form-control-file" accept="image/*" required>
                            <small class="text-muted">Format: JPG, PNG. Maksimal 2MB</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="hideModal('addProductModal')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Produk</button>
            </div>
        </form>
    </div>
</div>

<script>
// Show modal function
function showAddProductModal() {
    document.getElementById('addProductModal').style.display = 'flex';
}

// Hide modal function
function hideModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Edit product - load edit page via loadContent
function editProduct(productId) {
    loadContent('edit_product', {id: productId});
}

// Delete product with confirmation
function deleteProduct(productId) {
    if (confirm('Apakah Anda yakin ingin menghapus produk ini? Semua varian dan stok juga akan dihapus.')) {
        fetch('manage_products_content.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': '<?= $_SESSION['csrf_token'] ?? '' ?>'
            },
            body: JSON.stringify({
                action: 'delete_product',
                product_id: productId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Remove product card from UI
                document.querySelector(`.product-card-wrapper[data-id="${productId}"]`).remove();
                
                // Show success message
                showNotification(data.message, 'success');
                
                // If no products left, show empty state
                if (document.querySelectorAll('.product-card-wrapper').length === 0) {
                    document.getElementById('productsContainer').innerHTML = `
                        <div class="col-12">
                            <div class="empty-state">
                                <i class="fas fa-box-open"></i>
                                <h4>Belum ada produk</h4>
                                <p>Mulai dengan menambahkan produk baru</p>
                                <button class="btn btn-primary" onclick="showAddProductModal()">
                                    <i class="fas fa-plus"></i> Tambah Produk
                                </button>
                            </div>
                        </div>
                    `;
                }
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

// Submit product form
function submitProductForm(event) {
    event.preventDefault();
    
    const form = event.target;
    const formData = new FormData(form);
    
    fetch('process_product.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-CSRF-Token': '<?= $_SESSION['csrf_token'] ?? '' ?>'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            hideModal('addProductModal');
            showNotification(data.message, 'success');
            
            // Reload products after 1 second
            setTimeout(() => {
                loadContent('manage_products');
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

// Show notification function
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

<style>
/* Modal styles */
.modal-container {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: rgba(0,0,0,0.5);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 1000;
}

.modal-content {
    background-color: var(--bg-card);
    border-radius: 8px;
    width: 90%;
    max-width: 800px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    padding: 15px 20px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-title {
    margin: 0;
}

.close-btn {
    background: none;
    border: none;
    font-size: 1.5rem;
    color: var(--text-muted);
    cursor: pointer;
}

.modal-body {
    padding: 20px;
}

.modal-footer {
    padding: 15px 20px;
    border-top: 1px solid rgba(255,255,255,0.1);
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

/* Product card styles */
.product-card {
    background: var(--bg-card);
    border-radius: 8px;
    transition: all 0.3s ease;
    border: 1px solid rgba(255,255,255,0.1);
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.2);
}

.product-image {
    height: 180px;
    object-fit: cover;
    border-top-left-radius: 8px;
    border-top-right-radius: 8px;
}

.variant-badge {
    font-size: 0.75rem;
    font-weight: normal;
    margin-right: 5px;
}

.action-buttons .btn {
    margin-bottom: 0;
}

.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: var(--text-muted);
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 1rem;
    color: var(--primary);
}

/* Notification styles */
.notification {
    position: fixed;
    bottom: 20px;
    right: 20px;
    padding: 15px 20px;
    border-radius: 5px;
    color: white;
    z-index: 1000;
    animation: slideIn 0.3s ease-out;
}

.notification.success {
    background-color: var(--success);
}

.notification.error {
    background-color: var(--error);
}

@keyframes slideIn {
    from { transform: translateY(100px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .product-card-wrapper {
        flex: 0 0 100%;
        max-width: 100%;
    }
}
</style>