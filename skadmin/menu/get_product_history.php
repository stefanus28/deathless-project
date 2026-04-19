<?php
session_start();
require_once 'config/db.php';

if (!isset($_GET['product_id'])) {
    die('Product ID tidak valid');
}

$product_id = (int)$_GET['product_id'];

try {
    // Dapatkan info produk
    $productStmt = $pdo->prepare("SELECT nama FROM products WHERE id = ?");
    $productStmt->execute([$product_id]);
    $product = $productStmt->fetch();

    if (!$product) {
        die('Produk tidak ditemukan');
    }

    // Dapatkan riwayat stok
    $historyStmt = $pdo->prepare("
        SELECT sl.*, u.username as admin_name 
        FROM stok_log sl
        LEFT JOIN users u ON sl.admin_id = u.id
        WHERE sl.produk_id = ?
        ORDER BY sl.created_at DESC
    ");
    $historyStmt->execute([$product_id]);
    $histories = $historyStmt->fetchAll();
    ?>

    <h4>Riwayat Stok: <?= htmlspecialchars($product['nama']) ?></h4>
    
    <?php if (empty($histories)): ?>
        <div class="alert alert-info">Belum ada riwayat stok untuk produk ini</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                        <th>Admin</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($histories as $history): ?>
                    <tr>
                        <td><?= date('d M Y H:i', strtotime($history['created_at'])) ?></td>
                        <td>
                            <span class="badge <?= $history['jenis'] === 'masuk' ? 'badge-success' : 'badge-danger' ?>">
                                <?= ucfirst($history['jenis']) ?>
                            </span>
                        </td>
                        <td><?= $history['jumlah'] ?></td>
                        <td><?= $history['admin_name'] ?? 'System' ?></td>
                        <td><?= htmlspecialchars($history['keterangan']) ?: '-' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif;
} catch (PDOException $e) {
    echo '<div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
}