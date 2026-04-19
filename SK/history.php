<?php
// Data riwayat transaksi (biasanya dari database)
$transactions = [
    [
        'id' => 'INV-2023-00123',
        'tanggal' => '10 Mei 2023',
        'produk' => [
            ['nama' => 'Kaos Hitam Polos', 'harga' => 85000, 'qty' => 1, 'gambar' => 'https://via.placeholder.com/80x80?text=Baju+1'],
            ['nama' => 'Hoodie Navy', 'harga' => 150000, 'qty' => 1, 'gambar' => 'https://via.placeholder.com/80x80?text=Hoodie+1']
        ],
        'subtotal' => 235000,
        'ongkir' => 25000,
        'total' => 260000,
        'status' => 'Selesai',
        'pembayaran' => 'Transfer Bank',
        'alamat' => 'Jl. Contoh No. 123, Jakarta'
    ],
    [
        'id' => 'INV-2023-00119',
        'tanggal' => '25 April 2023',
        'produk' => [
            ['nama' => 'Topi Trucker', 'harga' => 55000, 'qty' => 1, 'gambar' => 'https://via.placeholder.com/80x80?text=Topi+1'],
            ['nama' => 'Sabuk Kanvas', 'harga' => 45000, 'qty' => 1, 'gambar' => 'https://via.placeholder.com/80x80?text=Sabuk+1']
        ],
        'subtotal' => 100000,
        'ongkir' => 20000,
        'total' => 120000,
        'status' => 'Selesai',
        'pembayaran' => 'E-Wallet',
        'alamat' => 'Jl. Contoh No. 123, Jakarta'
    ],
    [
        'id' => 'INV-2023-00105',
        'tanggal' => '12 Maret 2023',
        'produk' => [
            ['nama' => 'Tumbler Custom', 'harga' => 65000, 'qty' => 1, 'gambar' => 'https://via.placeholder.com/80x80?text=Tumbler+1']
        ],
        'subtotal' => 65000,
        'ongkir' => 15000,
        'total' => 80000,
        'status' => 'Dibatalkan',
        'pembayaran' => 'Transfer Bank',
        'alamat' => 'Jl. Contoh No. 123, Jakarta'
    ]
];

// Filter
$status_filter = $_GET['status'] ?? 'Semua';
$search = $_GET['search'] ?? '';

// Filter transaksi
$filtered_transactions = array_filter($transactions, function ($t) use ($status_filter, $search) {
    return ($status_filter == 'Semua' || $t['status'] == $status_filter) &&
           (stripos($t['id'], $search) !== false);
});
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Riwayat Transaksi</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    body {
      background: #0f0f0f;
      color: white;
      font-family: 'Segoe UI', sans-serif;
      margin: 0;
      padding: 0;
    }
    .container {
      padding: 2rem;
      max-width: 1200px;
      margin: auto;
    }
    .header-container {
      display: flex;
      align-items: center;
      margin-bottom: 1rem;
    }
    h1 {
      flex: 1;
      text-align: center;
      margin: 0;
    }
    .back-btn {
      padding: 0.5rem 1rem;
      background-color: #333;
      color: white;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .back-btn:hover {
      background-color: #444;
    }
    .filter-bar {
      display: flex;
      flex-wrap: wrap;
      gap: 1rem;
      margin-bottom: 2rem;
      background-color: #1c1c1c;
      padding: 1rem;
      border-radius: 10px;
    }
    .filter-bar input, .filter-bar select {
      padding: 0.6rem;
      border-radius: 5px;
      border: none;
      background-color: #1a1a1a;
      color: white;
    }
    .filter-bar button {
      padding: 0.6rem 1.2rem;
      background-color: #4CAF50;
      color: white;
      border: none;
      border-radius: 5px;
      cursor: pointer;
    }
    .transaction-card {
      background-color: #1c1c1c;
      border-radius: 10px;
      padding: 1.5rem;
      margin-bottom: 1.5rem;
    }
    .transaction-header {
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      margin-bottom: 1rem;
      padding-bottom: 1rem;
      border-bottom: 1px solid #444;
    }
    .transaction-id {
      font-weight: bold;
      color: #4CAF50;
    }
    .transaction-date {
      color: #ccc;
    }
    .transaction-status {
      padding: 0.3rem 0.8rem;
      border-radius: 20px;
      font-size: 0.9rem;
      font-weight: bold;
    }
    .status-completed {
      background-color: rgba(76, 175, 80, 0.2);
      color: #4CAF50;
    }
    .status-cancelled {
      background-color: rgba(244, 67, 54, 0.2);
      color: #F44336;
    }
    .product-list {
      margin: 1rem 0;
    }
    .product-item {
      display: flex;
      align-items: center;
      gap: 1rem;
      padding: 1rem 0;
      border-bottom: 1px solid #333;
    }
    .product-item:last-child {
      border-bottom: none;
    }
    .product-img {
      width: 80px;
      height: 80px;
      border-radius: 5px;
      object-fit: cover;
    }
    .product-info {
      flex: 1;
    }
    .product-name {
      margin: 0 0 0.3rem;
    }
    .product-price {
      color: #ccc;
    }
    .product-qty {
      color: #ccc;
      font-size: 0.9rem;
    }
    .transaction-summary {
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      margin-top: 1rem;
      padding-top: 1rem;
      border-top: 1px solid #444;
    }
    .summary-details {
      flex: 1;
      min-width: 200px;
    }
    .summary-details p {
      margin: 0.3rem 0;
      color: #ccc;
    }
    .summary-total {
      text-align: right;
    }
    .summary-total p {
      margin: 0.3rem 0;
    }
    .total-label {
      color: #ccc;
    }
    .total-amount {
      font-size: 1.2rem;
      font-weight: bold;
    }
    .action-buttons {
      display: flex;
      gap: 0.5rem;
      margin-top: 1rem;
      justify-content: flex-end;
    }
    .action-btn {
      padding: 0.5rem 1rem;
      border-radius: 5px;
      border: none;
      cursor: pointer;
      font-size: 0.9rem;
    }
    .primary-btn {
      background-color: #4CAF50;
      color: white;
    }
    .secondary-btn {
      background-color: #333;
      color: white;
    }
    .empty-message {
      text-align: center;
      padding: 2rem;
      color: #ccc;
      background-color: #1c1c1c;
      border-radius: 10px;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header-container">
      <button class="back-btn" onclick="window.history.back()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M19 12H5M12 19l-7-7 7-7"/>
        </svg>
        Kembali
      </button>
      <h1>Riwayat Transaksi</h1>
      <div style="width: 88px;"></div> <!-- Spacer untuk balance layout -->
    </div>

    <form class="filter-bar" method="GET">
      <input type="text" name="search" placeholder="Cari ID Transaksi..." value="<?= htmlspecialchars($search) ?>">
      <select name="status">
        <option <?= $status_filter == 'Semua' ? 'selected' : '' ?>>Semua</option>
        <option <?= $status_filter == 'Selesai' ? 'selected' : '' ?>>Selesai</option>
        <option <?= $status_filter == 'Dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
      </select>
      <button type="submit">Filter</button>
    </form>

    <?php if (!empty($filtered_transactions)): ?>
      <?php foreach ($filtered_transactions as $t): ?>
        <div class="transaction-card">
          <div class="transaction-header">
            <div>
              <span class="transaction-id"><?= $t['id'] ?></span>
              <span class="transaction-date"> - <?= $t['tanggal'] ?></span>
            </div>
            <div class="transaction-status <?= strtolower($t['status']) == 'selesai' ? 'status-completed' : 'status-cancelled' ?>">
              <?= $t['status'] ?>
            </div>
          </div>

          <div class="product-list">
            <?php foreach ($t['produk'] as $p): ?>
              <div class="product-item">
                <img src="<?= $p['gambar'] ?>" alt="<?= $p['nama'] ?>" class="product-img">
                <div class="product-info">
                  <h3 class="product-name"><?= $p['nama'] ?></h3>
                  <p class="product-price">Rp<?= number_format($p['harga'], 0, ',', '.') ?></p>
                </div>
                <div class="product-qty">x<?= $p['qty'] ?></div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="transaction-summary">
            <div class="summary-details">
              <p><strong>Metode Pembayaran:</strong> <?= $t['pembayaran'] ?></p>
              <p><strong>Alamat Pengiriman:</strong> <?= $t['alamat'] ?></p>
            </div>
            <div class="summary-total">
              <p class="total-label">Subtotal: Rp<?= number_format($t['subtotal'], 0, ',', '.') ?></p>
              <p class="total-label">Ongkir: Rp<?= number_format($t['ongkir'], 0, ',', '.') ?></p>
              <p class="total-amount">Total: Rp<?= number_format($t['total'], 0, ',', '.') ?></p>
            </div>
          </div>

          <div class="action-buttons">
            <button class="action-btn secondary-btn">Detail</button>
            <?php if ($t['status'] == 'Selesai'): ?>
              <button class="action-btn primary-btn">Beli Lagi</button>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="empty-message">
        <p>Tidak ada transaksi yang ditemukan.</p>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>