<?php
session_start();

// Redirect jika bukan reseller
if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] ?? '') !== 'reseller') {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . '/../config/db.php';

// Ambil data user
$user = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching user data: " . $e->getMessage());
}

// Proses form top up
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (int) ($_POST['amount'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? '';
    $proof_image = '';

    // Validasi input
    if ($amount < 10000) {
        $error = "Minimum top up Rp10.000";
    } elseif (!in_array($payment_method, ['Bank Transfer', 'E-Wallet', 'Virtual Account'])) {
        $error = "Pilih metode pembayaran yang valid";
    } else {
        // Handle upload bukti transfer
        if (isset($_FILES['proof_image']) && $_FILES['proof_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../uploads/proofs/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $file_ext = pathinfo($_FILES['proof_image']['name'], PATHINFO_EXTENSION);
            $proof_image = 'proof_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $file_ext;
            move_uploaded_file($_FILES['proof_image']['tmp_name'], $upload_dir . $proof_image);
        }

        // Simpan ke database
        try {
            $stmt = $pdo->prepare("
                INSERT INTO topups 
                (user_id, amount, payment_method, status, proof_image, created_at, updated_at) 
                VALUES (?, ?, ?, 'pending', ?, NOW(), NOW())
            ");
            $stmt->execute([
                $user['id'],
                $amount,
                $payment_method,
                $proof_image
            ]);

            $_SESSION['success'] = "Permintaan top up berhasil dikirim. Menunggu verifikasi admin.";
            header("Location: topup.php");
            exit();
        } catch (PDOException $e) {
            $error = "Gagal menyimpan data top up: " . $e->getMessage();
        }
    }
}

// Ambil riwayat top up user
$topup_history = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM topups 
        WHERE user_id = ? 
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$user['id']]);
    $topup_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Gagal mengambil riwayat top up: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Top Up Saldo - ResellerPOD</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #00b894;
            --primary-dark: #00997b;
            --secondary: #6c5ce7;
            --bg-dark: #0f0f0f;
            --bg-darker: #1a1a1a;
            --bg-card: #1c1c1c;
            --text-light: #ffffff;
            --text-muted: #cccccc;
            --border-radius: 8px;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-dark);
            color: var(--text-light);
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .topup-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-top: 2rem;
        }

        .topup-form, .topup-history {
            background-color: var(--bg-card);
            padding: 1.5rem;
            border-radius: var(--border-radius);
        }

        h1 {
            color: var(--primary);
            margin-bottom: 1.5rem;
        }

        h2 {
            color: var(--primary);
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-muted);
        }

        input, select {
            width: 100%;
            padding: 0.7rem;
            border-radius: var(--border-radius);
            border: 1px solid var(--bg-darker);
            background-color: var(--bg-darker);
            color: var(--text-light);
        }

        button {
            background-color: var(--primary);
            color: black;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: var(--border-radius);
            font-weight: bold;
            cursor: pointer;
            margin-top: 1rem;
            transition: background-color 0.3s;
        }

        button:hover {
            background-color: var(--primary-dark);
        }

        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
        }

        .alert-success {
            background-color: rgba(0, 184, 148, 0.2);
            border-left: 4px solid var(--primary);
        }

        .alert-error {
            background-color: rgba(231, 76, 60, 0.2);
            border-left: 4px solid #e74c3c;
        }

        .topup-item {
            padding: 1rem 0;
            border-bottom: 1px solid var(--bg-darker);
        }

        .topup-item:last-child {
            border-bottom: none;
        }

        .topup-amount {
            font-weight: bold;
            color: var(--primary);
        }

        .topup-status {
            display: inline-block;
            padding: 0.3rem 0.6rem;
            border-radius: 4px;
            font-size: 0.8rem;
            margin-top: 0.5rem;
        }

        .status-pending {
            background-color: rgba(241, 196, 15, 0.2);
            color: #f1c40f;
        }

        .status-completed {
            background-color: rgba(46, 204, 113, 0.2);
            color: #2ecc71;
        }

        .status-rejected {
            background-color: rgba(231, 76, 60, 0.2);
            color: #e74c3c;
        }

        .topup-meta {
            display: flex;
            justify-content: space-between;
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }

        @media (max-width: 768px) {
            .topup-section {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <h1>Top Up Saldo Reseller</h1>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?= $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <div class="topup-section">
            <div class="topup-form">
                <h2>Form Top Up</h2>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="amount">Jumlah Top Up (Rp)</label>
                        <input type="number" id="amount" name="amount" min="10000" required>
                    </div>

                    <div class="form-group">
                        <label for="payment_method">Metode Pembayaran</label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="">Pilih Metode</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="E-Wallet">E-Wallet</option>
                            <option value="Virtual Account">Virtual Account</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="proof_image">Bukti Transfer</label>
                        <input type="file" id="proof_image" name="proof_image" accept="image/*" required>
                        <small>Upload bukti transfer/pembayaran (format: JPG, PNG)</small>
                    </div>

                    <button type="submit">
                        <i class="fas fa-paper-plane"></i> Kirim Permintaan
                    </button>
                </form>
            </div>

            <div class="topup-history">
                <h2>Riwayat Top Up</h2>
                
                <?php if (empty($topup_history)): ?>
                    <p>Belum ada riwayat top up</p>
                <?php else: ?>
                    <?php foreach ($topup_history as $topup): ?>
                        <div class="topup-item">
                            <div class="topup-amount">
                                Rp<?= number_format($topup['amount'], 0, ',', '.') ?>
                            </div>
                            <div>
                                Metode: <?= htmlspecialchars($topup['payment_method']) ?>
                            </div>
                            <div class="topup-status status-<?= $topup['status'] ?>">
                                <?= ucfirst($topup['status']) ?>
                            </div>
                            <div class="topup-meta">
                                <span><?= date('d M Y H:i', strtotime($topup['created_at'])) ?></span>
                                <?php if (!empty($topup['admin_note'])): ?>
                                    <span>Catatan: <?= htmlspecialchars($topup['admin_note']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>