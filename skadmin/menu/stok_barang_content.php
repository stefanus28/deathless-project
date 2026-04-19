<?php
// 1. Validasi Session dan CSRF
session_start();

if (!isset($_SESSION['user_type'])) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        http_response_code(401);
        die(json_encode(['redirect' => '../login.php']));
    } else {
        header("Location: ../login.php");
    }
    exit();
} elseif ($_SESSION['user_type'] !== 'admin') {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        http_response_code(403);
        die(json_encode(['redirect' => '../dashboard.php']));
    } else {
        header("Location: ../dashboard.php");
    }
    exit();
}

// 2. Koneksi Database dengan Error Handling
require_once '../config/db.php';

// 3. Fungsi Audit Log
function logActivity($userId, $action) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, ip_address, user_agent) 
                              VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $userId,
            $action,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    } catch (PDOException $e) {
        error_log("Audit log error: " . $e->getMessage());
    }
}

// 4. Handle POST Request (Form Submission)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF Token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        header('Content-Type: application/json');
        http_response_code(403);
        die(json_encode(['success' => false, 'message' => 'Invalid CSRF token']));
    }

    // Validasi Input
    $requiredFields = ['produk_id', 'jenis', 'jumlah'];
    foreach ($requiredFields as $field) {
        if (empty($_POST[$field])) {
            header('Content-Type: application/json');
            http_response_code(400);
            die(json_encode(['success' => false, 'message' => "Field $field harus diisi"]));
        }
    }

    $produk_id = (int)$_POST['produk_id'];
    $jenis = $_POST['jenis'];
    $jumlah = (int)$_POST['jumlah'];
    $keterangan = $_POST['keterangan'] ?? '';
    $admin_id = $_SESSION['user_id'];

    try {
        $pdo->beginTransaction();

        // Dapatkan stok saat ini
        $stmt = $pdo->prepare("SELECT stok FROM products WHERE id = ?");
        $stmt->execute([$produk_id]);
        $currentStock = $stmt->fetchColumn();

        // Validasi stok keluar
        if ($jenis === 'keluar' && $jumlah > $currentStock) {
            throw new Exception("Jumlah stok keluar melebihi stok tersedia");
        }

        // Update stok produk
        $newStock = $jenis === 'masuk' ? $currentStock + $jumlah : $currentStock - $jumlah;
        $updateStmt = $pdo->prepare("UPDATE products SET stok = ? WHERE id = ?");
        $updateStmt->execute([$newStock, $produk_id]);

        // Catat dalam log stok
        $logStmt = $pdo->prepare("INSERT INTO stok_log 
                                 (produk_id, jenis, jumlah, stok_sebelumnya, stok_sesudah, admin_id, keterangan) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?)");
        $logStmt->execute([
            $produk_id,
            $jenis,
            $jumlah,
            $currentStock,
            $newStock,
            $admin_id,
            $keterangan
        ]);

        $pdo->commit();

        // Catat aktivitas
        logActivity($admin_id, "Update stok produk ID $produk_id ($jenis $jumlah unit)");

        header('Content-Type: application/json');

// Pastikan response konsisten
$response = [
    'success' => true,
    'message' => 'Stok berhasil diperbarui',
    'new_stock' => $newStock
];

http_response_code(200); // Explicit set success code
echo json_encode($response);
exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Gagal memperbarui stok: ' . $e->getMessage()
        ]);
        exit();
    }
}

// 5. Query Data untuk Tampilan
try {
    // Query untuk mendapatkan data stok
    $query = "SELECT p.id, p.nama, p.stok, p.harga, 
              (SELECT COALESCE(SUM(jumlah), 0) FROM stok_log WHERE produk_id = p.id AND jenis = 'masuk') as total_masuk,
              (SELECT COALESCE(SUM(jumlah), 0) FROM stok_log WHERE produk_id = p.id AND jenis = 'keluar') as total_keluar
              FROM products p
              ORDER BY p.nama";
    $stmt = $pdo->query($query);
    $products = $stmt->fetchAll();

    // Query untuk log stok terbaru
    $logQuery = "SELECT sl.*, p.nama as produk_nama, u.username as admin_name 
                FROM stok_log sl
                JOIN products p ON sl.produk_id = p.id
                LEFT JOIN users u ON sl.admin_id = u.id
                ORDER BY sl.created_at DESC
                LIMIT 10";
    $logStmt = $pdo->query($logQuery);
    $stockLogs = $logStmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    die("Database error");
}
?>

<!-- HTML Content -->
<div class="greeting">
    <h2>Manajemen Stok Barang</h2>
    <p class="text-muted">Kelola stok masuk dan keluar produk</p>
</div>

<!-- Alert untuk pesan sistem -->
<div id="systemAlert" style="display: none;"></div>

<div class="row">
    <!-- Card Ringkasan Stok -->
    <div class="card col-md-4">
        <div class="card-header">
            <span class="card-title">Ringkasan Stok</span>
            <div class="card-icon primary">
                <i class="fas fa-boxes"></i>
            </div>
        </div>
        <div class="card-body">
            <div class="d-flex justify-content-between mb-3">
                <span>Total Produk:</span>
                <strong><?= count($products) ?></strong>
            </div>
            <div class="d-flex justify-content-between mb-3">
                <span>Stok Masuk:</span>
                <strong><?= array_sum(array_column($products, 'total_masuk')) ?></strong>
            </div>
            <div class="d-flex justify-content-between mb-3">
                <span>Stok Keluar:</span>
                <strong><?= array_sum(array_column($products, 'total_keluar')) ?></strong>
            </div>
            <div class="d-flex justify-content-between">
                <span>Stok Tersedia:</span>
                <strong><?= array_sum(array_column($products, 'stok')) ?></strong>
            </div>
        </div>
    </div>

    <!-- Form Tambah Stok -->
    <div class="card col-md-8">
        <div class="card-header">
            <span class="card-title">Tambah/Kurangi Stok</span>
            <div class="card-icon secondary">
                <i class="fas fa-edit"></i>
            </div>
        </div>
        <div class="card-body">
            <form id="stockForm" method="POST" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group">
                    <label for="produk_id">Produk</label>
                    <select class="form-control select2" id="produk_id" name="produk_id" required>
                        <option value="">Pilih Produk</option>
                        <?php foreach ($products as $product): ?>
                        <option value="<?= $product['id'] ?>" data-stok="<?= $product['stok'] ?>">
                            <?= htmlspecialchars($product['nama']) ?> (Stok: <?= $product['stok'] ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="jenis">Jenis Transaksi</label>
                    <select class="form-control" id="jenis" name="jenis" required>
                        <option value="masuk">Stok Masuk</option>
                        <option value="keluar">Stok Keluar</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="jumlah">Jumlah</label>
                    <input type="number" class="form-control" id="jumlah" name="jumlah" min="1" required>
                    <small id="stokInfo" class="text-muted">Stok saat ini: -</small>
                </div>

                <div class="form-group">
                    <label for="keterangan">Keterangan (Opsional)</label>
                    <textarea class="form-control" id="keterangan" name="keterangan" rows="2"></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Tabel Daftar Produk -->
<div class="card mt-4">
    <div class="card-header">
        <span class="card-title">Daftar Produk</span>
        <div class="card-icon warning">
            <i class="fas fa-list"></i>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Harga</th>
                        <th>Stok Tersedia</th>
                        <th>Stok Masuk</th>
                        <th>Stok Keluar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="6" class="text-center">Tidak ada produk</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?= htmlspecialchars($product['nama']) ?></td>
                            <td>Rp<?= number_format($product['harga'], 0, ',', '.') ?></td>
                            <td><?= $product['stok'] ?></td>
                            <td><?= $product['total_masuk'] ?? 0 ?></td>
                            <td><?= $product['total_keluar'] ?? 0 ?></td>
                            <td>
                                <button class="btn btn-sm btn-info view-history" data-id="<?= $product['id'] ?>">
                                    <i class="fas fa-history"></i> Riwayat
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

<!-- Tabel Log Stok -->
<div class="card mt-4">
    <div class="card-header">
        <span class="card-title">Riwayat Perubahan Stok Terakhir</span>
        <div class="card-icon danger">
            <i class="fas fa-history"></i>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Produk</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                        <th>Admin</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($stockLogs)): ?>
                        <tr>
                            <td colspan="6" class="text-center">Tidak ada riwayat stok</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($stockLogs as $log): ?>
                        <tr>
                            <td><?= date('d M Y H:i', strtotime($log['created_at'])) ?></td>
                            <td><?= htmlspecialchars($log['produk_nama']) ?></td>
                            <td>
                                <span class="badge <?= $log['jenis'] === 'masuk' ? 'success' : 'danger' ?>">
                                    <?= ucfirst($log['jenis']) ?>
                                </span>
                            </td>
                            <td><?= $log['jumlah'] ?></td>
                            <td><?= $log['admin_name'] ?? 'System' ?></td>
                            <td><?= htmlspecialchars($log['keterangan']) ?: '-' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal untuk riwayat stok produk -->
<div class="modal fade" id="historyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Riwayat Stok Produk</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="historyModalBody">
                <!-- Konten akan diisi via AJAX -->
                <div class="text-center">
                    <div class="loading-spinner"></div>
                    <p>Memuat data...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('.select2').select2({
        placeholder: "Pilih Produk",
        width: '100%'
    });

    $('#produk_id').change(function() {
        const selectedOption = $(this).find('option:selected');
        const currentStock = selectedOption.data('stok') || 0;
        $('#stokInfo').text(`Stok saat ini: ${currentStock}`);
        if ($('#jenis').val() === 'keluar') {
            $('#jumlah').attr('max', currentStock);
        }
    });

    $('#jenis').change(function() {
        const selectedProduct = $('#produk_id option:selected');
        if (selectedProduct.length > 0 && $(this).val() === 'keluar') {
            const currentStock = selectedProduct.data('stok') || 0;
            $('#jumlah').attr('max', currentStock);
        } else {
            $('#jumlah').removeAttr('max');
        }
    });

    $('.stock-form').submit(function(e) {
        e.preventDefault();
        const form = $(this);
        const submitBtn = form.find('button[type="submit"]');
        const originalText = submitBtn.html();
        
        console.log('Form data:', Object.fromEntries(new FormData(form))); // Debugging
        
        submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Memproses...');
        submitBtn.prop('disabled', true);
        
        fetch(form.attr('action') || 'stok_barang_content.php', {
            method: 'POST',
            body: new FormData(form),
            credentials: 'include',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': form.find('input[name="csrf_token"]').val()
            }
        })
        .then(response => {
            console.log('Response status:', response.status);
            if (response.status === 401 || response.status === 403) {
                window.location.href = '../login.php';
                return Promise.reject('Unauthorized or forbidden');
            }
            if (!response.ok) {
                throw new Error(`HTTP error! Status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);
            if (data.success) {
                showAlert(data.message, 'success');
                form.trigger('reset');
                setTimeout(() => {
                    loadContent('stok_barang');
                }, 1000);
            } else {
                showAlert(data.message || 'Terjadi kesalahan', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Terjadi kesalahan sistem: ' + error.message, 'danger');
        })
        .finally(() => {
            submitBtn.html(originalText);
            submitBtn.prop('disabled', false);
        });
    });

    $('.view-history').click(function() {
        const productId = $(this).data('id');
        $('#historyModal').modal('show');
        
        fetch(`get_product_history.php?product_id=${productId}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': $('input[name="csrf_token"]').val()
            }
        })
        .then(response => response.text())
        .then(html => {
            $('#historyModalBody').html(html);
        })
        .catch(() => {
            $('#historyModalBody').html(
                '<div class="alert alert-danger">Gagal memuat riwayat stok</div>'
            );
        });
    });

    function showAlert(message, type) {
        const alert = $(`
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
        `);
        
        $('#systemAlert').html(alert).show();
        setTimeout(() => {
            alert.alert('close');
        }, 5000);
    }
});
</script>