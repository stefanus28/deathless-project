<?php
session_start();

// Redirect ke login jika belum login
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Koneksi database
require_once 'db_config.php';

// Ambil data user
$stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
$stmt->bind_param("s", $_SESSION['username']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Ambil riwayat transaksi
$stmt = $conn->prepare("
    SELECT th.*, o.status 
    FROM transaction_history th
    JOIN orders o ON th.order_id = o.id
    WHERE th.user_id = ?
    ORDER BY th.transaction_date DESC
");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Handle update profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $address = $_POST['address'];
    $phone = $_POST['phone'];
    
    $stmt = $conn->prepare("UPDATE users SET address = ?, phone = ? WHERE id = ?");
    $stmt->bind_param("ssi", $address, $phone, $user['id']);
    
    if ($stmt->execute()) {
        $success_message = "Profil berhasil diperbarui!";
        // Refresh data user
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->bind_param("s", $_SESSION['username']);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } else {
        $error_message = "Gagal memperbarui profil: " . $conn->error;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Profil Pengguna</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #00b894;
            --primary-dark: #00997b;
            --bg-dark: #0f0f0f;
            --bg-darker: #1a1a1a;
            --bg-card: #1c1c1c;
            --text-light: #ffffff;
            --text-muted: #cccccc;
            --border-radius: 8px;
        }
        
        body {
            background: var(--bg-dark);
            color: var(--text-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
        }
        
        .profile-info h1 {
            margin: 0;
            color: var(--primary);
        }
        
        .profile-stats {
            display: flex;
            gap: 1.5rem;
            margin-top: 1rem;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary);
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: var(--text-muted);
        }
        
        .profile-section {
            background: var(--bg-darker);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .section-title {
            color: var(--primary);
            margin-top: 0;
            border-bottom: 1px solid #333;
            padding-bottom: 0.5rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-muted);
        }
        
        input, textarea {
            width: 100%;
            padding: 0.7rem;
            border-radius: var(--border-radius);
            border: none;
            background: #2b2b2b;
            color: var(--text-light);
        }
        
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .btn {
            background: var(--primary);
            color: var(--bg-dark);
            border: none;
            padding: 0.7rem 1.5rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: bold;
            transition: background 0.3s;
        }
        
        .btn:hover {
            background: var(--primary-dark);
        }
        
        .transaction-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .transaction-table th, 
        .transaction-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #333;
        }
        
        .transaction-table th {
            background: var(--bg-card);
            color: var(--primary);
        }
        
        .status-pending {
            color: #fdcb6e;
        }
        
        .status-paid {
            color: #00b894;
        }
        
        .status-shipped {
            color: #0984e3;
        }
        
        .status-done {
            color: #636e72;
        }
        
        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
        }
        
        .alert-success {
            background: rgba(0, 184, 148, 0.2);
            border-left: 4px solid var(--primary);
        }
        
        .alert-error {
            background: rgba(255, 118, 117, 0.2);
            border-left: 4px solid #ff7675;
        }
        
        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .profile-stats {
                justify-content: center;
            }
            
            .transaction-table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <!-- Header Profil -->
        <div class="profile-header">
            <img src="https://via.placeholder.com/120x120?text=<?= strtoupper(substr($user['username'], 0, 1)) ?>" 
                 alt="Avatar" class="profile-avatar">
            <div class="profile-info">
                <h1><?= htmlspecialchars($user['username']) ?></h1>
                <p><?= htmlspecialchars($user['email']) ?></p>
                
                <div class="profile-stats">
                    <div class="stat-item">
                        <div class="stat-value"><?= count($transactions) ?></div>
                        <div class="stat-label">Transaksi</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">Rp<?= number_format(array_sum(array_column($transactions, 'total_amount')), 0, ',', '.') ?></div>
                        <div class="stat-label">Total Belanja</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?= date('d M Y', strtotime($user['created_at'])) ?></div>
                        <div class="stat-label">Bergabung</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Notifikasi -->
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?= $success_message ?></div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-error"><?= $error_message ?></div>
        <?php endif; ?>
        
        <!-- Form Profil -->
        <div class="profile-section">
            <h2 class="section-title"><i class="fas fa-user-cog"></i> Pengaturan Profil</h2>
            
            <form method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" value="<?= htmlspecialchars($user['username']) ?>" readonly>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" value="<?= htmlspecialchars($user['email']) ?>" readonly>
                </div>
                
                <div class="form-group">
                    <label for="phone">Nomor Telepon</label>
                    <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label for="address">Alamat</label>
                    <textarea id="address" name="address"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                </div>
                
                <button type="submit" name="update_profile" class="btn">
                    <i class="fas fa-save"></i> Simpan Perubahan
                </button>
            </form>
        </div>
        
        <!-- Riwayat Transaksi -->
        <div class="profile-section">
            <h2 class="section-title"><i class="fas fa-history"></i> Riwayat Transaksi</h2>
            
            <?php if (empty($transactions)): ?>
                <p>Belum ada riwayat transaksi.</p>
            <?php else: ?>
                <table class="transaction-table">
                    <thead>
                        <tr>
                            <th>ID Transaksi</th>
                            <th>Tanggal</th>
                            <th>Total</th>
                            <th>Metode Pembayaran</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $transaction): ?>
                            <tr>
                                <td>#<?= $transaction['id'] ?></td>
                                <td><?= date('d M Y H:i', strtotime($transaction['transaction_date'])) ?></td>
                                <td>Rp<?= number_format($transaction['total_amount'], 0, ',', '.') ?></td>
                                <td><?= $transaction['payment_method'] ?? 'Transfer Bank' ?></td>
                                <td class="status-<?= $transaction['status'] ?>">
                                    <?= ucfirst($transaction['status']) ?>
                                </td>
                                <td>
                                    <a href="order_detail.php?id=<?= $transaction['order_id'] ?>" class="btn" style="padding: 0.3rem 0.7rem;">
                                        <i class="fas fa-eye"></i> Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>