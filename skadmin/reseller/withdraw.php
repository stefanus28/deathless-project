<?php
session_start();
require_once __DIR__ . '/../config/db.php';

// Pastikan hanya reseller yang bisa akses
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'reseller') {
    header("Location: login.php");
    exit();
}

// Proses penarikan komisi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (float)$_POST['amount'];
    $bankAccount = htmlspecialchars($_POST['bank_account']);
    
    try {
        $pdo->beginTransaction();
        
        // 1. Cek saldo komisi
        $stmt = $pdo->prepare("
            SELECT total_commission 
            FROM users 
            WHERE id = ? AND user_type = 'reseller'
            FOR UPDATE
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $availableCommission = $stmt->fetchColumn();
        
        // 2. Validasi
        if ($amount <= 0) {
            throw new Exception("Jumlah penarikan tidak valid");
        }
        
        if ($amount > $availableCommission) {
            throw new Exception("Saldo komisi tidak mencukupi");
        }
        
        if (empty($bankAccount)) {
            throw new Exception("Nomor rekening harus diisi");
        }
        
        // 3. Catat penarikan
        $stmt = $pdo->prepare("
            INSERT INTO commission_withdrawals 
            (reseller_id, amount, bank_account, status)
            VALUES (?, ?, ?, 'pending')
        ");
        $stmt->execute([$_SESSION['user_id'], $amount, $bankAccount]);
        
        // 4. Kurangi saldo komisi
        $pdo->prepare("
            UPDATE users 
            SET total_commission = total_commission - ? 
            WHERE id = ?
        ")->execute([$amount, $_SESSION['user_id']]);
        
        // 5. Catat aktivitas
        $pdo->prepare("
            INSERT INTO reseller_activities 
            (reseller_id, activity_type, description, amount, status)
            VALUES (?, 'withdrawal', ?, ?, 'pending')
        ")->execute([
            $_SESSION['user_id'],
            "Penarikan komisi sebesar Rp" . number_format($amount, 0, ',', '.'),
            $amount
        ]);
        
        $pdo->commit();
        
        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Permintaan penarikan berhasil diajukan'
        ];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => $e->getMessage()
        ];
    }
    
    header("Location: withdraw.php");
    exit();
}

// Ambil data komisi
$stmt = $pdo->prepare("
    SELECT 
        total_commission,
        (SELECT SUM(amount) FROM commission_withdrawals 
         WHERE reseller_id = ? AND status = 'pending') as pending_withdrawals
    FROM users
    WHERE id = ?
");
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$commissionData = $stmt->fetch(PDO::FETCH_ASSOC);

// Ambil riwayat penarikan
$withdrawals = $pdo->prepare("
    SELECT * FROM commission_withdrawals
    WHERE reseller_id = ?
    ORDER BY created_at DESC
    LIMIT 10
")->execute([$_SESSION['user_id']])
  ->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Penarikan Komisi - ResellerPOD</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #00b894;
            --error: #ff7675;
            --bg-dark: #0f0f0f;
            --bg-card: #1c1c1c;
        }
        body {
            background: var(--bg-dark);
            color: white;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 1rem;
        }
        .card {
            background: var(--bg-card);
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .form-group {
            margin-bottom: 1rem;
        }
        label {
            display: block;
            margin-bottom: 0.5rem;
        }
        input, select {
            width: 100%;
            padding: 0.7rem;
            border-radius: 4px;
            border: none;
            background: #2b2b2b;
            color: white;
        }
        button {
            background: var(--primary);
            color: white;
            border: none;
            padding: 0.7rem 1.5rem;
            border-radius: 4px;
            cursor: pointer;
        }
        .flash-message {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
        }
        .success {
            background: rgba(0, 184, 148, 0.2);
            border-left: 4px solid var(--primary);
        }
        .error {
            background: rgba(255, 118, 117, 0.2);
            border-left: 4px solid var(--error);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-wallet"></i> Penarikan Komisi</h1>
        
        <?php if (isset($_SESSION['flash'])): ?>
            <div class="flash-message <?= $_SESSION['flash']['type'] ?>">
                <?= $_SESSION['flash']['message'] ?>
            </div>
            <?php unset($_SESSION['flash']); ?>
        <?php endif; ?>
        
        <div class="card">
            <h2>Saldo Komisi</h2>
            <p style="font-size: 1.5rem; color: var(--primary);">
                Rp<?= number_format($commissionData['total_commission'], 0, ',', '.') ?>
            </p>
            <?php if ($commissionData['pending_withdrawals'] > 0): ?>
                <p style="color: #fdcb6e;">
                    <i class="fas fa-clock"></i> 
                    Menunggu pencairan: Rp<?= number_format($commissionData['pending_withdrawals'], 0, ',', '.') ?>
                </p>
            <?php endif; ?>
        </div>
        
        <div class="card">
            <h2>Ajukan Penarikan</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="amount">Jumlah Penarikan</label>
                    <input 
                        type="number" 
                        id="amount" 
                        name="amount" 
                        min="50000" 
                        step="50000"
                        max="<?= $commissionData['total_commission'] ?>" 
                        required
                    >
                    <small>Minimal penarikan Rp50.000</small>
                </div>
                
                <div class="form-group">
                    <label for="bank_account">Nomor Rekening</label>
                    <input 
                        type="text" 
                        id="bank_account" 
                        name="bank_account" 
                        placeholder="Contoh: 1234567890 (Bank ABC)"
                        required
                    >
                </div>
                
                <button type="submit">
                    <i class="fas fa-paper-plane"></i> Ajukan Penarikan
                </button>
            </form>
        </div>
        
        <div class="card">
            <h2>Riwayat Penarikan</h2>
            <?php if (empty($withdrawals)): ?>
                <p>Belum ada riwayat penarikan</p>
            <?php else: ?>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th style="text-align: left;">Tanggal</th>
                            <th style="text-align: right;">Jumlah</th>
                            <th style="text-align: left;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($withdrawals as $withdrawal): ?>
                        <tr style="border-bottom: 1px solid #333;">
                            <td style="padding: 0.5rem 0;">
                                <?= date('d M Y', strtotime($withdrawal['created_at'])) ?>
                            </td>
                            <td style="text-align: right;">
                                Rp<?= number_format($withdrawal['amount'], 0, ',', '.') ?>
                            </td>
                            <td>
                                <?php 
                                $statusColor = [
                                    'pending' => '#fdcb6e',
                                    'paid' => '#00b894',
                                    'rejected' => '#ff7675'
                                ];
                                ?>
                                <span style="color: <?= $statusColor[$withdrawal['status']] ?? '#ccc' ?>">
                                    <?= ucfirst($withdrawal['status']) ?>
                                </span>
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