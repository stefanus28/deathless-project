<?php
$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = strtolower(trim($_POST['username']));
    $password = $_POST['password'];

    if (!$username || !$password) {
        $error = "Semua field wajib diisi.";
    } else {
        $file = 'users.json';
        $users = [];

        if (file_exists($file)) {
            $users = json_decode(file_get_contents($file), true);
        }

        if (isset($users[$username])) {
            $error = "Username sudah terdaftar.";
        } else {
            $users[$username] = password_hash($password, PASSWORD_DEFAULT);
            file_put_contents($file, json_encode($users));
            $success = "Pendaftaran berhasil! Silakan login.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Daftar Reseller - Styxseller</title>
  <link rel="stylesheet" href="login-style.css">
  <style> * {
  box-sizing: border-box;
}

body {
  margin: 0;
  font-family: 'Segoe UI', sans-serif;
  background-color: #000;
  height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
}

.login-page {
  background: #111;
  padding: 50px;
  border-radius: 20px;
  box-shadow: 0 0 20px rgba(255, 255, 255, 0.05);
  width: 100%;
  max-width: 380px;
  color: #fff;
}

.form-box h2 {
  text-align: center;
  font-size: 26px;
  margin-bottom: 10px;
  color:rgb(174, 0, 255);
}

.form-box input[type="text"],
.form-box input[type="password"] {
  width: 100%;
  padding: 12px;
  margin-bottom: 20px;
  border: none;
  border-radius: 10px;
  background-color: #222;
  color: #fff;
  font-size: 14px;
}

.form-box input[type="submit"] {
  width: 100%;
  padding: 12px;
  background: linear-gradient(135deg, #fff, #ccc);
  color: #000;
  border: none;
  font-weight: bold;
  border-radius: 10px;
  cursor: pointer;
  transition: 0.3s ease;
}

.form-box input[type="submit"]:hover {
  background: #aaa;
}

.error {
  text-align: center;
  color: #ff4d4f;
  font-size: 14px;
  margin-top: 10px;
}

a {
  text-decoration: none;
  color:rgb(174, 0, 255);
}

a:hover {
  text-decoration: underline;
}

p {
  font-size: 14px;
  text-align: center;
}
</style>
</head>
<body>
  <div class="login-page">
    <div class="form-box">
      <h2>Buat Akun Reseller</h2>
      <form method="POST">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <input type="submit" value="Daftar">
        <?php if ($error): ?><p class="error"><?= $error ?></p><?php endif; ?>
        <?php if ($success): ?><p style="color: lightgreen;"><?= $success ?></p><?php endif; ?>
        <p style="text-align:center;">Sudah punya akun? <a href="login.php" style="color:rgb(174, 0, 255);">Login</a></p>
      </form>
    </div>
  </div>
</body>
</html>