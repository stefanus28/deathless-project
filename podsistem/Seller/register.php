<?php
session_start();

$host = "localhost";
$user = "root";
$pass = "";
$db   = "sk_db";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = md5($_POST['password']); // menggunakan MD5 untuk hashing
    $confirm_password = md5($_POST['confirm_password']);
    
    // Validasi
    if (empty($username) || empty($email) || empty($_POST['password']) || empty($_POST['confirm_password'])) {
        $error = "Semua field harus diisi!";
    } elseif ($_POST['password'] !== $_POST['confirm_password']) {
        $error = "Password dan konfirmasi password tidak cocok!";
    } else {
        // Cek apakah username atau email sudah ada
        $check_query = "SELECT * FROM users WHERE username='$username' OR email='$email'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = "Username atau email sudah terdaftar!";
        } else {
            // Insert ke database
            $insert_query = "INSERT INTO users (username, email, password) VALUES ('$username', '$email', '$password')";
            
            if (mysqli_query($conn, $insert_query)) {
                $success = "Registrasi berhasil! Silakan login.";
                // Kosongkan form setelah registrasi berhasil
                $_POST = array();
            } else {
                $error = "Terjadi kesalahan: " . mysqli_error($conn);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Register</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    body {
      background: #0f0f0f;
      font-family: Arial, sans-serif;
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 100vh;
      margin: 0;
    }
    .register-container {
      background: #1a1a1a;
      padding: 2rem;
      border-radius: 10px;
      width: 300px;
      box-shadow: 0 0 10px #222;
    }
    h2 {
      text-align: center;
      margin-bottom: 1.5rem;
      color: #00b894;
    }
    input[type="text"], 
    input[type="email"], 
    input[type="password"] {
      width: 100%;
      padding: 10px;
      margin: 0.5rem 0;
      border: none;
      border-radius: 5px;
      background: #2b2b2b;
      color: white;
      box-sizing: border-box;
    }
    input[type="submit"] {
      width: 100%;
      padding: 10px;
      background: #00b894;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      color: black;
      font-weight: bold;
      margin-top: 1rem;
      transition: background 0.3s;
    }
    input[type="submit"]:hover {
      background: #00d3a9;
    }
    .error {
      color: #ff7675;
      text-align: center;
      margin-top: 1rem;
      font-size: 0.9rem;
    }
    .success {
      color: #00b894;
      text-align: center;
      margin-top: 1rem;
      font-size: 0.9rem;
    }
    .login-link {
      text-align: center;
      margin-top: 1rem;
      font-size: 0.9rem;
    }
    .login-link a {
      color: #00b894;
      text-decoration: none;
    }
    .login-link a:hover {
      text-decoration: underline;
    }
    .password-strength {
      margin-top: 0.5rem;
      font-size: 0.8rem;
      color: #636e72;
    }
    .strength-weak {
      color: #ff7675;
    }
    .strength-medium {
      color: #fdcb6e;
    }
    .strength-strong {
      color: #00b894;
    }
  </style>
</head>
<body>
  <div class="register-container">
    <h2>Register</h2>
    <form method="POST" action="" id="registerForm">
      <input type="text" name="username" placeholder="Username" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
      <input type="email" name="email" placeholder="Email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
      <input type="password" name="password" id="password" placeholder="Password" required>
      <div class="password-strength" id="passwordStrength"></div>
      <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm Password" required>
      <input type="submit" value="Register">
      
      <?php if ($error): ?>
        <div class="error"><?= $error ?></div>
      <?php endif; ?>
      
      <?php if ($success): ?>
        <div class="success"><?= $success ?></div>
      <?php endif; ?>
      
      <div class="login-link">
        Sudah punya akun? <a href="login.php">Login disini</a>
      </div>
    </form>
  </div>

  <script>
    document.getElementById('password').addEventListener('input', function() {
      const password = this.value;
      const strengthText = document.getElementById('passwordStrength');
      
      if (password.length === 0) {
        strengthText.textContent = '';
        strengthText.className = 'password-strength';
        return;
      }
      
      // Hitung kekuatan password
      let strength = 0;
      
      // Panjang minimal 8 karakter
      if (password.length >= 8) strength++;
      
      // Mengandung huruf kecil dan besar
      if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
      
      // Mengandung angka
      if (/[0-9]/.test(password)) strength++;
      
      // Mengandung karakter khusus
      if (/[^a-zA-Z0-9]/.test(password)) strength++;
      
      // Tampilkan hasil
      let strengthLabel = '';
      let strengthClass = '';
      
      if (strength <= 1) {
        strengthLabel = 'Lemah';
        strengthClass = 'strength-weak';
      } else if (strength <= 3) {
        strengthLabel = 'Sedang';
        strengthClass = 'strength-medium';
      } else {
        strengthLabel = 'Kuat';
        strengthClass = 'strength-strong';
      }
      
      strengthText.textContent = `Kekuatan password: ${strengthLabel}`;
      strengthText.className = `password-strength ${strengthClass}`;
    });
    
    document.getElementById('registerForm').addEventListener('submit', function(e) {
      const password = document.getElementById('password').value;
      const confirmPassword = document.getElementById('confirm_password').value;
      
      if (password !== confirmPassword) {
        e.preventDefault();
        alert('Password dan konfirmasi password tidak cocok!');
        return false;
      }
      
      return true;
    });
  </script>
</body>
</html>