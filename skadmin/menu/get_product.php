<?php
session_start();
require_once '../config/db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Invalid product ID');
}

$product = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$product->execute([$_GET['id']]);
$product = $product->fetch();

if (!$product) {
    die('Product not found');
}
?>

<input type="hidden" name="id" value="<?= $product['id'] ?>">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
<input type="hidden" name="edit_produk" value="1">

<div class="form-group">
    <label for="edit_nama">Nama Produk</label>
    <input type="text" class="form-control" id="edit_nama" name="nama" value="<?= htmlspecialchars($product['nama']) ?>" required>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="edit_kategori">Kategori</label>
            <select class="form-control" id="edit_kategori" name="kategori" required>
                <?php 
                $categories = $pdo->query("SELECT DISTINCT kategori FROM products ORDER BY kategori")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>" <?= $cat === $product['kategori'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="edit_stok">Stok</label>
            <input type="number" class="form-control" id="edit_stok" name="stok" value="<?= $product['stok'] ?>" min="0" required>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="edit_harga">Harga Normal (Rp)</label>
            <input type="number" class="form-control" id="edit_harga" name="harga" value="<?= $product['harga'] ?>" min="0" required>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="edit_harga_reseller">Harga Reseller (Rp)</label>
            <input type="number" class="form-control" id="edit_harga_reseller" name="harga_reseller" value="<?= $product['harga_reseller'] ?>" min="0">
        </div>
    </div>
</div>

<div class="form-group">
    <label for="edit_deskripsi">Deskripsi Produk</label>
    <textarea class="form-control" id="edit_deskripsi" name="deskripsi" rows="3"><?= htmlspecialchars($product['deskripsi']) ?></textarea>
</div>

<div class="form-group">
    <label>Gambar Saat Ini</label><br>
    <img src="<?= $product['gambar'] ? htmlspecialchars($product['gambar']) : 'https://via.placeholder.com/200x200?text=No+Image' ?>" 
         style="max-width: 200px; max-height: 200px; margin-bottom: 10px;">
    <div class="custom-file">
        <input type="file" class="custom-file-input" id="edit_gambar" name="gambar" accept="image/*">
        <label class="custom-file-label" for="edit_gambar">Ubah gambar...</label>
    </div>
    <small class="form-text text-muted">Biarkan kosong jika tidak ingin mengubah gambar</small>
</div>