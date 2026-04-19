<?php
session_start();
require_once 'config/db.php';

// Redirect jika sudah login
if(isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $db = new Database();
    $conn = $db->connect();

    $username = trim($_POST['username']);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = htmlspecialchars($_POST['phone']);
    $role = 'seller'; // Default role untuk pendaftar baru

    // Validasi email Google
    if(!preg_match('/@gmail\.com$/', $email)) {
        $error = "Hanya email Gmail yang diperbolehkan untuk pendaftaran.";
    } 
    // Validasi password
    elseif($password !== $confirm_password) {
        $error = "Password dan konfirmasi password tidak cocok.";
    } 
    // Validasi kekuatan password
    elseif(strlen($password) < 8) {
        $error = "Password minimal 8 karakter.";
    } else {
        try {
            // Cek apakah username atau email sudah terdaftar
            $stmt = $conn->prepare("SELECT * FROM users WHERE username = :username OR email = :email");
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':email', $email);
            $stmt->execute();

            if($stmt->rowCount() > 0) {
                $error = "Username atau email sudah terdaftar!";
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Insert user baru
                $stmt = $conn->prepare("INSERT INTO users (username, password, email, role, phone, is_approved) 
                                      VALUES (:username, :password, :email, :role, :phone, 0)");
                $stmt->bindParam(':username', $username);
                $stmt->bindParam(':password', $hashed_password);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':role', $role);
                $stmt->bindParam(':phone', $phone);
                $stmt->execute();

                $user_id = $conn->lastInsertId();

                // Tambahkan ke seller_details
                $stmt = $conn->prepare("INSERT INTO seller_details (seller_id, status) VALUES (:seller_id, 'pending')");
                $stmt->bindParam(':seller_id', $user_id);
                $stmt->execute();

                $success = "Pendaftaran berhasil! Akun Anda menunggu persetujuan admin.";
            }
        } catch(PDOException $e) {
            $error = "Terjadi kesalahan sistem: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Seller - POD System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #00b894;
            --primary-dark: #00997b;
            --bg-dark: #0f0f0f;
            --bg-darker: #1a1a1a;
            --bg-card: #1c1c1c;
            --text-light: #ffffff;
            --text-muted: #cccccc;
            --error: #ff7675;
            --success: #00b894;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: var(--bg-dark);
            color: var(--text-light);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .register-container {
            background: var(--bg-darker);
            border-radius: 8px;
            padding: 2rem;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }
        
        .logo {
            text-align: center;
            margin-bottom: 2rem;
            color: var(--primary);
            font-size: 1.8rem;
            font-weight: bold;
        }
        
        .logo i {
            margin-right: 0.5rem;
        }
        
        .alert {
            padding: 0.8rem;
            border-radius: 4px;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .alert-error {
            background: rgba(255, 118, 117, 0.2);
            color: var(--error);
            border-left: 4px solid var(--error);
        }
        
        .alert-success {
            background: rgba(0, 184, 148, 0.2);
            color: var(--success);
            border-left: 4px solid var(--success);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-muted);
        }
        
        .form-control {
            width: 100%;
            padding: 0.8rem;
            background: var(--bg-card);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 4px;
            color: var(--text-light);
        }
        
        .btn {
            width: 100%;
            padding: 0.8rem;
            background: var(--primary);
            color: var(--bg-dark);
            border: none;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .btn:hover {
            background: var(--primary-dark);
        }
        
        .footer-links {
            margin-top: 1.5rem;
            text-align: center;
            color: var(--text-muted);
        }
        
        .footer-links a {
            color: var(--primary);
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="logo">
            <i class="fas fa-store"></i> POD System
        </div>
        
        <?php if($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php else: ?>
            <form action="register.php" method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Gmail</label>
                    <input type="email" id="email" name="email" class="form-control" required placeholder="contoh@gmail.com">
                    <small style="color: var(--text-muted);">Hanya email Gmail yang diterima</small>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required minlength="8">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Konfirmasi Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="phone">Nomor WhatsApp</label>
                    <input type="tel" id="phone" name="phone" class="form-control" required placeholder="081234567890">
                </div>
                
                <button type="submit" class="btn">Daftar Sekarang</button>
            </form>
            
            <div class="footer-links">
                Sudah punya akun? <a href="login.php">Login disini</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>