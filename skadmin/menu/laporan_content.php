<?php
// Validasi session dan role admin
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Koneksi database
require_once '../config/db.php';

// Set default tanggal (awal bulan - hari ini)
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$type = $_GET['type'] ?? 'penjualan'; // penjualan/produk/reseller

// Fungsi untuk export Excel
if (isset($_GET['export'])) {
    require_once '../libs/PHPExcel/PHPExcel.php';
    
    // Create new PHPExcel object
    $objPHPExcel = new PHPExcel();
    
    // Set document properties
    $objPHPExcel->getProperties()
        ->setCreator("Admin ResellerPOD")
        ->setTitle("Laporan $type")
        ->setDescription("Dokumen laporan $type");
    
    // Add data based on report type
    switch ($type) {
        case 'penjualan':
            $data = getSalesReport($pdo, $start_date, $end_date);
            generateSalesExcel($objPHPExcel, $data, $start_date, $end_date);
            break;
            
        case 'produk':
            $data = getProductReport($pdo, $start_date, $end_date);
            generateProductExcel($objPHPExcel, $data, $start_date, $end_date);
            break;
            
        case 'reseller':
            $data = getResellerReport($pdo, $start_date, $end_date);
            generateResellerExcel($objPHPExcel, $data, $start_date, $end_date);
            break;
    }
    
    // Redirect output to a client's web browser (Excel5)
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="laporan_'.$type.'_'.date('Ymd').'.xls"');
    header('Cache-Control: max-age=0');
    
    $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
    $objWriter->save('php://output');
    exit();
}

// Fungsi untuk mendapatkan laporan penjualan
function getSalesReport($pdo, $start_date, $end_date) {
    $stmt = $pdo->prepare("
        SELECT 
            t.id,
            t.invoice_code,
            u.username as reseller,
            t.total_amount,
            t.status,
            t.created_at,
            COUNT(td.id) as item_count
        FROM transactions t
        JOIN users u ON t.user_id = u.id
        LEFT JOIN transaction_details td ON t.id = td.transaction_id
        WHERE t.created_at BETWEEN ? AND ?
        GROUP BY t.id
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$start_date, $end_date]);
    return $stmt->fetchAll();
}

// Fungsi untuk mendapatkan laporan produk
function getProductReport($pdo, $start_date, $end_date) {
    $stmt = $pdo->prepare("
        SELECT 
            p.id,
            p.nama,
            p.sku,
            p.harga,
            SUM(IFNULL(td.quantity, 0)) as terjual,
            SUM(IFNULL(td.price * td.quantity, 0)) as pendapatan,
            p.stok
        FROM products p
        LEFT JOIN transaction_details td ON p.id = td.product_id
        LEFT JOIN transactions t ON td.transaction_id = t.id AND t.status = 'completed'
            AND t.created_at BETWEEN ? AND ?
        GROUP BY p.id
        ORDER BY terjual DESC
    ");
    $stmt->execute([$start_date, $end_date]);
    return $stmt->fetchAll();
}

// Fungsi untuk mendapatkan laporan reseller
function getResellerReport($pdo, $start_date, $end_date) {
    $stmt = $pdo->prepare("
        SELECT 
            u.id,
            u.username,
            u.email,
            COUNT(t.id) as total_transaksi,
            SUM(t.total_amount) as total_penjualan,
            MAX(t.created_at) as last_transaction
        FROM users u
        LEFT JOIN transactions t ON u.id = t.user_id 
            AND t.status = 'completed'
            AND t.created_at BETWEEN ? AND ?
        WHERE u.user_type = 'reseller'
        GROUP BY u.id
        ORDER BY total_penjualan DESC
    ");
    $stmt->execute([$start_date, $end_date]);
    return $stmt->fetchAll();
}
?>

<div class="greeting">
    <h2>Laporan Sistem</h2>
    <p class="text-muted">Analisis data penjualan dan performa</p>
</div>

<!-- Filter Laporan -->
<div class="card mb-4">
    <div class="card-body">
        <form id="reportFilterForm" method="GET" action="">
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="start_date">Tanggal Mulai</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" 
                               value="<?= htmlspecialchars($start_date) ?>" required>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="end_date">Tanggal Akhir</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" 
                               value="<?= htmlspecialchars($end_date) ?>" required>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="type">Jenis Laporan</label>
                        <select class="form-control" id="type" name="type">
                            <option value="penjualan" <?= $type == 'penjualan' ? 'selected' : '' ?>>Penjualan</option>
                            <option value="produk" <?= $type == 'produk' ? 'selected' : '' ?>>Produk</option>
                            <option value="reseller" <?= $type == 'reseller' ? 'selected' : '' ?>>Reseller</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-group w-100">
                        <button type="submit" class="btn btn-primary mr-2">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="?export=1&type=<?= $type ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" 
                           class="btn btn-success">
                            <i class="fas fa-file-excel"></i> Export
                        </a>
                    </div>
                </div>
            </div>
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        </form>
    </div>
</div>

<!-- Tampilkan Laporan Berdasarkan Jenis -->
<div class="card">
    <div class="card-body">
        <?php if ($type == 'penjualan'): ?>
            <!-- Laporan Penjualan -->
            <div class="table-responsive">
                <table class="table table-hover" id="salesTable">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Reseller</th>
                            <th>Total</th>
                            <th>Item</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $sales = getSalesReport($pdo, $start_date, $end_date); ?>
                        <?php if (empty($sales)): ?>
                            <tr>
                                <td colspan="7" class="text-center">Tidak ada data penjualan</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($sales as $sale): ?>
                                <tr>
                                    <td><?= htmlspecialchars($sale['invoice_code']) ?></td>
                                    <td><?= htmlspecialchars($sale['reseller']) ?></td>
                                    <td>Rp<?= number_format($sale['total_amount'], 0, ',', '.') ?></td>
                                    <td><?= $sale['item_count'] ?></td>
                                    <td>
                                        <span class="badge badge-<?= 
                                            $sale['status'] == 'completed' ? 'success' : 
                                            ($sale['status'] == 'pending' ? 'warning' : 'danger') 
                                        ?>">
                                            <?= ucfirst($sale['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d M Y', strtotime($sale['created_at'])) ?></td>
                                    <td>
                                        <a href="transaksi_detail.php?id=<?= $sale['id'] ?>" 
                                           class="btn btn-sm btn-info" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
        <?php elseif ($type == 'produk'): ?>
            <!-- Laporan Produk -->
            <div class="table-responsive">
                <table class="table table-hover" id="productTable">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>SKU</th>
                            <th>Harga</th>
                            <th>Terjual</th>
                            <th>Pendapatan</th>
                            <th>Stok</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $products = getProductReport($pdo, $start_date, $end_date); ?>
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="6" class="text-center">Tidak ada data produk</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?= htmlspecialchars($product['nama']) ?></td>
                                    <td><?= htmlspecialchars($product['sku']) ?></td>
                                    <td>Rp<?= number_format($product['harga'], 0, ',', '.') ?></td>
                                    <td><?= $product['terjual'] ?></td>
                                    <td>Rp<?= number_format($product['pendapatan'], 0, ',', '.') ?></td>
                                    <td>
                                        <span class="badge badge-<?= $product['stok'] < 10 ? 'warning' : 'success' ?>">
                                            <?= $product['stok'] ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
        <?php elseif ($type == 'reseller'): ?>
            <!-- Laporan Reseller -->
            <div class="table-responsive">
                <table class="table table-hover" id="resellerTable">
                    <thead>
                        <tr>
                            <th>Reseller</th>
                            <th>Email</th>
                            <th>Transaksi</th>
                            <th>Total Penjualan</th>
                            <th>Transaksi Terakhir</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $resellers = getResellerReport($pdo, $start_date, $end_date); ?>
                        <?php if (empty($resellers)): ?>
                            <tr>
                                <td colspan="6" class="text-center">Tidak ada data reseller</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($resellers as $reseller): ?>
                                <tr>
                                    <td><?= htmlspecialchars($reseller['username']) ?></td>
                                    <td><?= htmlspecialchars($reseller['email']) ?></td>
                                    <td><?= $reseller['total_transaksi'] ?></td>
                                    <td>Rp<?= number_format($reseller['total_penjualan'], 0, ',', '.') ?></td>
                                    <td>
                                        <?= $reseller['last_transaction'] ? 
                                            date('d M Y', strtotime($reseller['last_transaction'])) : '-' ?>
                                    </td>
                                    <td>
                                        <a href="reseller_detail.php?id=<?= $reseller['id'] ?>" 
                                           class="btn btn-sm btn-info" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Chart Visualization -->
<div class="card mt-4">
    <div class="card-body">
        <h5 class="card-title">Visualisasi Data</h5>
        <div id="reportChart" style="height: 400px;"></div>
    </div>
</div>

<!-- JavaScript untuk Chart -->
<script src="https://cdn.jsdelivr.net/npm/echarts@5.4.3/dist/echarts.min.js"></script>
<script>
$(document).ready(function() {
    // Inisialisasi chart
    const chart = echarts.init(document.getElementById('reportChart'));
    
    // Data untuk chart berdasarkan jenis laporan
    const chartData = {
        penjualan: {
            title: 'Grafik Penjualan',
            xAxis: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
            series: [120, 200, 150, 80, 70, 110, 130]
        },
        produk: {
            title: 'Produk Terlaris',
            xAxis: ['Produk A', 'Produk B', 'Produk C', 'Produk D'],
            series: [45, 30, 25, 15]
        },
        reseller: {
            title: 'Top Reseller',
            xAxis: ['Reseller A', 'Reseller B', 'Reseller C'],
            series: [1200, 800, 600]
        }
    };
    
    // Konfigurasi chart
    const option = {
        title: {
            text: chartData['<?= $type ?>'].title,
            left: 'center'
        },
        tooltip: {
            trigger: 'item'
        },
        xAxis: {
            type: 'category',
            data: chartData['<?= $type ?>'].xAxis
        },
        yAxis: {
            type: 'value'
        },
        series: [{
            data: chartData['<?= $type ?>'].series,
            type: 'bar',
            showBackground: true,
            backgroundStyle: {
                color: 'rgba(180, 180, 180, 0.2)'
            },
            itemStyle: {
                color: '#00b894'
            }
        }]
    };
    
    // Render chart
    chart.setOption(option);
    
    // Responsive chart saat window resize
    window.addEventListener('resize', function() {
        chart.resize();
    });
    
    // Filter form submission
    $('#reportFilterForm').submit(function(e) {
        e.preventDefault();
        const form = $(this);
        const params = form.serialize();
        
        // Load content dengan parameter filter
        loadContent('laporan', params);
    });
});
</script>