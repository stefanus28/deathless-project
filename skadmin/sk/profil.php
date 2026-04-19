<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Sample user data (in a real app, this would come from your database)
$user = [
    'nama' => $_SESSION['username'],
    'email' => $_SESSION['email'] ?? $_SESSION['username'].'@example.com',
    'join_date' => $_SESSION['join_date'] ?? date('d F Y', strtotime('-'.rand(1,12).' months')),
    'alamat' => $_SESSION['alamat'] ?? 'Jl. Contoh No. 123, Jakarta',
    'telepon' => $_SESSION['telepon'] ?? '0812'.rand(1000000,9999999),
    'avatar' => $_SESSION['avatar'] ?? 'https://via.placeholder.com/150x150?text='.substr($_SESSION['username'], 0, 2),
    'total_order' => $_SESSION['total_order'] ?? rand(5,50),
    'poin_reward' => $_SESSION['poin_reward'] ?? rand(100,1000),
    'status' => $_SESSION['status'] ?? 'Premium Reseller',
    'level_reseller' => $_SESSION['level_reseller'] ?? (rand(0,1) ? 'Gold' : 'Silver'),
    'komisi' => $_SESSION['komisi'] ?? rand(500000,3000000),
    'downline' => $_SESSION['downline'] ?? rand(1,20)
];

// Sample order history
$orders = [
    [
        'id' => '#ORD-'.rand(10000,99999),
        'tanggal' => date('d F Y', strtotime('-'.rand(1,30).' days')),
        'produk' => 'Kaos Hitam Polos ('.rand(5,20).' pcs), Hoodie Navy ('.rand(1,10).' pcs)',
        'total' => rand(500000,5000000),
        'status' => 'Selesai',
        'komisi' => rand(50000,500000)
    ],
    [
        'id' => '#ORD-'.rand(10000,99999),
        'tanggal' => date('d F Y', strtotime('-'.rand(31,60).' days')),
        'produk' => 'Topi Trucker ('.rand(10,30).' pcs), Sabuk Kanvas ('.rand(5,15).' pcs)',
        'total' => rand(500000,5000000),
        'status' => 'Selesai',
        'komisi' => rand(50000,500000)
    ],
    [
        'id' => '#ORD-'.rand(10000,99999),
        'tanggal' => date('d F Y', strtotime('-'.rand(61,90).' days')),
        'produk' => 'Tumbler Custom ('.rand(20,50).' pcs)',
        'total' => rand(500000,5000000),
        'status' => 'Pending',
        'komisi' => rand(50000,500000)
    ]
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Profil Reseller - <?= htmlspecialchars($user['nama']) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
      position: relative;
    }
    .back-btn {
      position: absolute;
      top: 1rem;
      left: 1rem;
      background: #333;
      color: white;
      border: none;
      padding: 0.5rem 1rem;
      border-radius: 5px;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      font-size: 0.9rem;
    }
    .back-btn:hover {
      background: #444;
    }
    h1 {
      text-align: center;
      margin-bottom: 1rem;
      color: #4CAF50;
    }
    .profile-header {
      display: flex;
      flex-wrap: wrap;
      gap: 2rem;
      margin-bottom: 3rem;
      align-items: center;
      background-color: #1c1c1c;
      padding: 2rem;
      border-radius: 10px;
      position: relative;
    }
    .reseller-badge {
      position: absolute;
      top: 1rem;
      right: 1rem;
      background: linear-gradient(135deg, #FFD700, #FFA500);
      color: #000;
      padding: 0.3rem 0.8rem;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: bold;
    }
    .avatar {
      width: 150px;
      height: 150px;
      border-radius: 50%;
      object-fit: cover;
      border: 3px solid #4CAF50;
    }
    .user-info {
      flex: 1;
      min-width: 250px;
    }
    .user-info h2 {
      margin-top: 0;
      color: #fff;
    }
    .user-meta {
      display: flex;
      flex-wrap: wrap;
      gap: 1.5rem;
      margin-top: 1.5rem;
    }
    .meta-box {
      background-color: #252525;
      padding: 1rem;
      border-radius: 8px;
      min-width: 120px;
      text-align: center;
      transition: transform 0.3s;
    }
    .meta-box:hover {
      transform: translateY(-5px);
      box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    }
    .meta-box h3 {
      margin: 0 0 0.5rem;
      color: #ccc;
      font-size: 0.9rem;
    }
    .meta-box p {
      margin: 0;
      font-size: 1.2rem;
      font-weight: bold;
      color: #fff;
    }
    .meta-box.komisi {
      background: linear-gradient(135deg, #4CAF50, #2E7D32);
    }
    .meta-box.downline {
      background: linear-gradient(135deg, #2196F3, #0D47A1);
    }
    .section-title {
      border-bottom: 1px solid #444;
      padding-bottom: 0.5rem;
      margin-bottom: 1.5rem;
      color: #4CAF50;
    }
    .order-history {
      background-color: #1c1c1c;
      border-radius: 10px;
      padding: 1.5rem;
      margin-bottom: 2rem;
    }
    .order-table {
      width: 100%;
      border-collapse: collapse;
    }
    .order-table th, .order-table td {
      padding: 1rem;
      text-align: left;
      border-bottom: 1px solid #444;
    }
    .order-table th {
      color: #ccc;
      font-weight: normal;
    }
    .status-completed {
      color: #4CAF50;
    }
    .status-pending {
      color: #FFC107;
    }
    .status-cancelled {
      color: #F44336;
    }
    .edit-btn {
      background-color: #4CAF50;
      color: white;
      border: none;
      padding: 0.6rem 1.2rem;
      border-radius: 5px;
      cursor: pointer;
      font-weight: bold;
      margin-top: 1rem;
      transition: all 0.3s;
    }
    .edit-btn:hover {
      background-color: #45a049;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }
    .tab-container {
      margin-bottom: 2rem;
    }
    .tab-buttons {
      display: flex;
      border-bottom: 1px solid #444;
    }
    .tab-btn {
      padding: 0.8rem 1.5rem;
      background: none;
      border: none;
      color: #ccc;
      cursor: pointer;
      font-size: 1rem;
      position: relative;
      transition: all 0.3s;
    }
    .tab-btn:hover {
      color: #fff;
    }
    .tab-btn.active {
      color: #fff;
      font-weight: bold;
    }
    .tab-btn.active:after {
      content: '';
      position: absolute;
      bottom: -1px;
      left: 0;
      width: 100%;
      height: 2px;
      background-color: #4CAF50;
    }
    .tab-content {
      display: none;
      padding: 1.5rem 0;
      animation: fadeIn 0.5s;
    }
    .tab-content.active {
      display: block;
    }
    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }
    .komisi-value {
      color: #4CAF50;
      font-weight: bold;
    }
    .dashboard-link {
      display: inline-block;
      margin-top: 1rem;
      color: #4CAF50;
      text-decoration: none;
      font-weight: bold;
      transition: all 0.3s;
    }
    .dashboard-link:hover {
      color: #45a049;
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <div class="container">
    <button class="back-btn" onclick="window.history.back()">
      <i class="fas fa-arrow-left"></i> Kembali
    </button>
    
    <h1>Dashboard Reseller</h1>

    <div class="profile-header">
      <span class="reseller-badge"><?= htmlspecialchars($user['level_reseller']) ?> Reseller</span>
      <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar" class="avatar">
      <div class="user-info">
        <h2><?= htmlspecialchars($user['nama']) ?></h2>
        <p><?= htmlspecialchars($user['status']) ?></p>
        
        <div class="user-meta">
          <div class="meta-box">
            <h3>Bergabung</h3>
            <p><?= htmlspecialchars($user['join_date']) ?></p>
          </div>
          <div class="meta-box komisi">
            <h3>Total Komisi</h3>
            <p>Rp<?= number_format($user['komisi'], 0, ',', '.') ?></p>
          </div>
          <div class="meta-box downline">
            <h3>Jaringan Downline</h3>
            <p><?= htmlspecialchars($user['downline']) ?> Reseller</p>
          </div>
        </div>
        
        <button class="edit-btn"><i class="fas fa-user-edit"></i> Edit Profil</button>
        <a href="dashboard.php" class="dashboard-link"><i class="fas fa-tachometer-alt"></i> Ke Dashboard Reseller</a>
      </div>
    </div>

    <div class="tab-container">
      <div class="tab-buttons">
        <button class="tab-btn active" onclick="openTab('orders')">Pesanan Reseller</button>
        <button class="tab-btn" onclick="openTab('address')">Alamat</button>
        <button class="tab-btn" onclick="openTab('settings')">Pengaturan</button>
        <button class="tab-btn" onclick="openTab('network')">Jaringan Saya</button>
      </div>

      <div id="orders" class="tab-content active">
        <h3 class="section-title">Pesanan Reseller Terakhir</h3>
        <div class="order-history">
          <table class="order-table">
            <thead>
              <tr>
                <th>ID Pesanan</th>
                <th>Tanggal</th>
                <th>Produk (Quantity)</th>
                <th>Total</th>
                <th>Komisi</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orders as $order): ?>
                <tr>
                  <td><?= htmlspecialchars($order['id']) ?></td>
                  <td><?= htmlspecialchars($order['tanggal']) ?></td>
                  <td><?= htmlspecialchars($order['produk']) ?></td>
                  <td>Rp<?= number_format($order['total'], 0, ',', '.') ?></td>
                  <td class="komisi-value">Rp<?= number_format($order['komisi'], 0, ',', '.') ?></td>
                  <td class="status-<?= strtolower($order['status']) ?>">
                    <?= htmlspecialchars($order['status']) ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div id="address" class="tab-content">
        <h3 class="section-title">Alamat Pengiriman</h3>
        <div class="order-history">
          <p><strong>Alamat:</strong> <?= htmlspecialchars($user['alamat']) ?></p>
          <p><strong>Telepon:</strong> <?= htmlspecialchars($user['telepon']) ?></p>
          <button class="edit-btn"><i class="fas fa-map-marker-alt"></i> Ubah Alamat</button>
        </div>
      </div>

      <div id="settings" class="tab-content">
        <h3 class="section-title">Pengaturan Akun</h3>
        <div class="order-history">
          <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
          <p><strong>Kata Sandi:</strong> ********</p>
          <button class="edit-btn"><i class="fas fa-envelope"></i> Ubah Email</button>
          <button class="edit-btn"><i class="fas fa-lock"></i> Ubah Kata Sandi</button>
        </div>
      </div>

      <div id="network" class="tab-content">
        <h3 class="section-title">Jaringan Reseller Saya</h3>
        <div class="order-history">
          <p>Anda memiliki <strong><?= htmlspecialchars($user['downline']) ?> reseller</strong> dalam jaringan Anda.</p>
          <p>Total komisi dari jaringan: <span class="komisi-value">Rp<?= number_format($user['komisi'] * 0.1, 0, ',', '.') ?></span> (10% dari komisi downline)</p>
          <button class="edit-btn"><i class="fas fa-users"></i> Kelola Jaringan</button>
          <button class="edit-btn"><i class="fas fa-user-plus"></i> Undang Reseller Baru</button>
        </div>
      </div>
    </div>
  </div>

  <script>
    function openTab(tabName) {
      // Hide all tab contents
      const tabContents = document.getElementsByClassName('tab-content');
      for (let i = 0; i < tabContents.length; i++) {
        tabContents[i].classList.remove('active');
      }
      
      // Remove active class from all tab buttons
      const tabButtons = document.getElementsByClassName('tab-btn');
      for (let i = 0; i < tabButtons.length; i++) {
        tabButtons[i].classList.remove('active');
      }
      
      // Show the current tab and mark button as active
      document.getElementById(tabName).classList.add('active');
      event.currentTarget.classList.add('active');
    }
  </script>
</body>
</html>