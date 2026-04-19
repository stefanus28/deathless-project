<?php
session_start();

// Koneksi ke database
$host = 'localhost';
$dbname = 'skadmin_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Kunci enkripsi AES (harus 16, 24, atau 32 karakter)
define('AES_KEY', 'skadmin1234567890'); // Ganti dengan kunci rahasia yang kuat
define('AES_METHOD', 'aes-256-cbc');

// Fungsi enkripsi AES
function encrypt($data) {
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length(AES_METHOD));
    $encrypted = openssl_encrypt($data, AES_METHOD, AES_KEY, 0, $iv);
    return base64_encode($encrypted . '::' . $iv);
}

// Fungsi dekripsi AES
function decrypt($data) {
    list($encrypted_data, $iv) = explode('::', base64_decode($data), 2);
    return openssl_decrypt($encrypted_data, AES_METHOD, AES_KEY, 0, $iv);
}

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input_username = $_POST['username'] ?? '';
    $input_password = $_POST['password'] ?? '';
    
    // Cari user di database
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
    $stmt->bindParam(':username', $input_username);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        // Dekripsi password dari database
        $decrypted_password = decrypt($user['password']);
        
        // Bandingkan password
        if ($input_password === $decrypted_password) {
            // Login berhasil
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = $user['user_type'];
            
            // Redirect ke halaman yang sesuai
            if ($user['user_type'] === 'admin') {
                header("Location: dashboard.php");
            } else {
                header("Location: reseller/shop.php");
            }
            exit();
        }
    }
    
    // Jika sampai di sini berarti login gagal
    $error = "Username atau password salah";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - ResellerPOD</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #00b894;
            --primary-dark: #00997b;
            --primary-light: #00d2a0;
            --secondary: #6c5ce7;
            --secondary-dark: #5649c0;
            --bg-dark: #0f0f0f;
            --bg-darker: #1a1a1a;
            --bg-card: #1c1c1c;
            --text-light: #ffffff;
            --text-muted: #cccccc;
            --text-darker: #999999;
            --border-radius: 12px;
            --error: #ff7675;
            --success: #00b894;
            --shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
            --shadow-hover: 0 12px 40px rgba(0, 184, 148, 0.3);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, var(--bg-dark) 0%, var(--bg-darker) 100%);
            color: var(--text-light);
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        
        /* Animated Background */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 80%, rgba(0, 184, 148, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(108, 92, 231, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(0, 184, 148, 0.05) 0%, transparent 50%);
            animation: backgroundFlow 20s ease-in-out infinite;
            z-index: -1;
        }
        
        @keyframes backgroundFlow {
            0%, 100% { opacity: 1; transform: scale(1) rotate(0deg); }
            50% { opacity: 0.8; transform: scale(1.1) rotate(1deg); }
        }
        
        /* Floating Elements */
        .floating-elements {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }
        
        .floating-element {
            position: absolute;
            opacity: 0.1;
            animation: float 6s ease-in-out infinite;
        }
        
        .floating-element:nth-child(1) {
            top: 10%;
            left: 10%;
            animation-delay: 0s;
            color: var(--primary);
        }
        
        .floating-element:nth-child(2) {
            top: 20%;
            right: 20%;
            animation-delay: 2s;
            color: var(--secondary);
        }
        
        .floating-element:nth-child(3) {
            bottom: 20%;
            left: 15%;
            animation-delay: 4s;
            color: var(--primary);
        }
        
        .floating-element:nth-child(4) {
            bottom: 10%;
            right: 10%;
            animation-delay: 1s;
            color: var(--secondary);
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-20px) rotate(5deg); }
            66% { transform: translateY(10px) rotate(-3deg); }
        }
        
        .login-container {
            background: var(--bg-darker);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 3rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            width: 100%;
            max-width: 450px;
            position: relative;
            transition: all 0.3s ease;
            animation: slideUp 0.8s ease-out;
        }
        
        .login-container:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-5px);
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .login-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }
        
        .login-logo {
            text-align: center;
            margin-bottom: 3rem;
            animation: logoGlow 2s ease-in-out infinite alternate;
        }
        
        .login-logo i {
            font-size: 3rem;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1rem;
            display: block;
        }
        
        .login-logo h1 {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }
        
        .login-logo p {
            color: var(--text-muted);
            font-size: 0.9rem;
            font-weight: 300;
        }
        
        @keyframes logoGlow {
            0% { filter: drop-shadow(0 0 5px rgba(0, 184, 148, 0.3)); }
            100% { filter: drop-shadow(0 0 20px rgba(0, 184, 148, 0.6)); }
        }
        
        .login-form .form-group {
            margin-bottom: 2rem;
            position: relative;
        }
        
        .login-form label {
            display: block;
            margin-bottom: 0.8rem;
            color: var(--text-muted);
            font-weight: 500;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .login-form label i {
            color: var(--primary);
        }
        
        .input-container {
            position: relative;
        }
        
        .login-form input {
            width: 100%;
            padding: 1rem 1.2rem;
            border-radius: var(--border-radius);
            border: 2px solid rgba(255, 255, 255, 0.1);
            background: var(--bg-card);
            color: var(--text-light);
            font-size: 1rem;
            transition: all 0.3s ease;
            outline: none;
        }
        
        .login-form input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(0, 184, 148, 0.1);
            transform: translateY(-2px);
        }
        
        .login-form input:hover {
            border-color: rgba(255, 255, 255, 0.2);
        }
        
        .password-container {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.3s ease;
            padding: 5px;
        }
        
        .toggle-password:hover {
            color: var(--primary);
            transform: translateY(-50%) scale(1.1);
        }
        
        .login-btn {
            width: 100%;
            padding: 1rem;
            border-radius: var(--border-radius);
            border: none;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            margin-bottom: 1.5rem;
        }
        
        .login-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }
        
        .login-btn:hover::before {
            left: 100%;
        }
        
        .login-btn:hover {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 184, 148, 0.4);
        }
        
        .login-btn:active {
            transform: translateY(0);
        }
        
        .login-btn i {
            margin-right: 0.5rem;
        }
        
        .error-message {
            background: rgba(255, 118, 117, 0.1);
            border: 1px solid var(--error);
            color: var(--error);
            text-align: center;
            margin-bottom: 2rem;
            padding: 1rem;
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            animation: shake 0.5s ease-in-out;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        .register-link {
            text-align: center;
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .register-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .register-link a::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            transition: width 0.3s ease;
        }
        
        .register-link a:hover::after {
            width: 100%;
        }
        
        .register-link a:hover {
            color: var(--primary-light);
        }
        
        .features {
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .features h3 {
            color: var(--primary);
            font-size: 1.1rem;
            margin-bottom: 1rem;
            text-align: center;
        }
        
        .feature-list {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            list-style: none;
        }
        
        .feature-list li {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
            color: var(--text-muted);
        }
        
        .feature-list i {
            color: var(--primary);
            font-size: 0.8rem;
        }
        
        /* Loading Animation */
        .loading {
            display: none;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }
        
        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid rgba(0, 184, 148, 0.1);
            border-left: 4px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .login-container {
                margin: 1rem;
                padding: 2rem;
                max-width: none;
            }
            
            .login-logo h1 {
                font-size: 1.8rem;
            }
            
            .login-logo i {
                font-size: 2.5rem;
            }
            
            .feature-list {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .login-container {
                padding: 1.5rem;
            }
            
            .login-logo h1 {
                font-size: 1.5rem;
            }
            
            .login-form input {
                padding: 0.8rem 1rem;
            }
            
            .login-btn {
                padding: 0.8rem;
                font-size: 1rem;
            }
        }
        
        /* Success Animation */
        .success-animation {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        
        .success-content {
            background: var(--bg-darker);
            padding: 2rem;
            border-radius: var(--border-radius);
            text-align: center;
            animation: successPop 0.5s ease-out;
        }
        
        @keyframes successPop {
            0% { transform: scale(0.5); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
        
        .success-icon {
            font-size: 4rem;
            color: var(--success);
            margin-bottom: 1rem;
            animation: successGlow 2s ease-in-out infinite alternate;
        }
        
        @keyframes successGlow {
            0% { filter: drop-shadow(0 0 10px rgba(0, 184, 148, 0.5)); }
            100% { filter: drop-shadow(0 0 20px rgba(0, 184, 148, 0.8)); }
        }
    </style>
</head>
<body>
    <!-- Floating Background Elements -->
    <div class="floating-elements">
        <i class="fas fa-store floating-element" style="font-size: 2rem;"></i>
        <i class="fas fa-shopping-cart floating-element" style="font-size: 1.5rem;"></i>
        <i class="fas fa-palette floating-element" style="font-size: 1.8rem;"></i>
        <i class="fas fa-heart floating-element" style="font-size: 1.3rem;"></i>
    </div>

    <div class="login-container">
        <div class="login-logo">
            <i class="fas fa-store"></i>
            <h1>ResellerPOD</h1>
            <p>Platform Print on Demand untuk Reseller</p>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i> 
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form class="login-form" method="POST" id="loginForm">
            <div class="form-group">
                <label for="username">
                    <i class="fas fa-user"></i> Username
                </label>
                <div class="input-container">
                    <input type="text" id="username" name="username" required autofocus 
                           placeholder="Masukkan username Anda">
                </div>
            </div>
            
            <div class="form-group">
                <label for="password">
                    <i class="fas fa-lock"></i> Password
                </label>
                <div class="password-container">
                    <input type="password" id="password" name="password" required 
                           placeholder="Masukkan password Anda">
                    <i class="fas fa-eye toggle-password" id="togglePassword"></i>
                </div>
            </div>
            
            <button type="submit" class="login-btn">
                <i class="fas fa-sign-in-alt"></i> Masuk ke Dashboard
            </button>
        </form>
        
        <div class="register-link">
            Belum punya akun? <a href="register.php">Daftar sekarang gratis</a>
        </div>
        
        <div class="features">
            <h3><i class="fas fa-star"></i> Fitur Unggulan</h3>
            <ul class="feature-list">
                <li><i class="fas fa-check"></i> Diskon Reseller 20%</li>
                <li><i class="fas fa-check"></i> Upload Design Custom</li>
                <li><i class="fas fa-check"></i> Katalog Produk Lengkap</li>
                <li><i class="fas fa-check"></i> Dashboard Terintegrasi</li>
                <li><i class="fas fa-check"></i> Sistem Topup Mudah</li>
                <li><i class="fas fa-check"></i> Riwayat Pemesanan</li>
            </ul>
        </div>
        
        <!-- Loading Animation -->
        <div class="loading" id="loading">
            <div class="spinner"></div>
        </div>
    </div>

    <!-- Success Animation -->
    <div class="success-animation" id="successAnimation">
        <div class="success-content">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2 style="color: var(--success); margin-bottom: 1rem;">Login Berhasil!</h2>
            <p style="color: var(--text-muted);">Mengalihkan ke dashboard...</p>
        </div>
    </div>

    <script>
        // Toggle show/hide password
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this;
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });

        // Enhanced form submission with loading and success animation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const loading = document.getElementById('loading');
            const loginBtn = document.querySelector('.login-btn');
            
            // Show loading
            loading.style.display = 'block';
            loginBtn.style.opacity = '0.7';
            loginBtn.disabled = true;
            
            // If this is a successful login (no PHP errors), show success animation
            <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($error)): ?>
                e.preventDefault();
                setTimeout(() => {
                    loading.style.display = 'none';
                    document.getElementById('successAnimation').style.display = 'flex';
                    
                    setTimeout(() => {
                        // Submit form after animation
                        this.submit();
                    }, 2000);
                }, 1000);
            <?php endif; ?>
        });

        // Add floating animation to input focus
        document.querySelectorAll('.login-form input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'translateY(-2px)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'translateY(0)';
            });
        });

        // Add ripple effect to login button
        document.querySelector('.login-btn').addEventListener('click', function(e) {
            const ripple = document.createElement('span');
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            ripple.style.position = 'absolute';
            ripple.style.borderRadius = '50%';
            ripple.style.background = 'rgba(255, 255, 255, 0.3)';
            ripple.style.transform = 'scale(0)';
            ripple.style.animation = 'ripple 0.6s linear';
            ripple.style.pointerEvents = 'none';
            
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });

        // Add CSS for ripple animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes ripple {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);

        // Auto-focus username field with animation
        window.addEventListener('load', function() {
            const usernameInput = document.getElementById('username');
            setTimeout(() => {
                usernameInput.focus();
                usernameInput.style.transform = 'scale(1.02)';
                setTimeout(() => {
                    usernameInput.style.transform = 'scale(1)';
                }, 200);
            }, 500);
        });

        // Add keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Alt + L to focus login button
            if (e.altKey && e.key === 'l') {
                e.preventDefault();
                document.querySelector('.login-btn').focus();
            }
            
            // Ctrl + Enter to submit form
            if (e.ctrlKey && e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('loginForm').submit();
            }
        });

        // Enhanced error message animation
        const errorMessage = document.querySelector('.error-message');
        if (errorMessage) {
            setTimeout(() => {
                errorMessage.style.animation = 'pulse 1s ease-in-out';
            }, 100);
        }

        // Add pulse animation for error
        const pulseStyle = document.createElement('style');
        pulseStyle.textContent = `
            @keyframes pulse {
                0% { transform: scale(1); }
                50% { transform: scale(1.02); }
                100% { transform: scale(1); }
            }
        `;
        document.head.appendChild(pulseStyle);
    </script>
</body>
</html>