<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <title>Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    body {
      background-color: #0f0f0f;
      color: white;
      font-family: Arial, sans-serif;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      height: 100vh;
      margin: 0;
      padding: 20px;
      box-sizing: border-box;
    }
    .welcome-container {
      background: #1a1a1a;
      padding: 2rem;
      border-radius: 10px;
      width: 90%;
      max-width: 500px;
      box-shadow: 0 0 15px rgba(0, 184, 148, 0.3);
      text-align: center;
    }
    h1 {
      color: #00b894;
      margin-bottom: 1.5rem;
    }
    .notification {
      background: #00b894;
      color: #0f0f0f;
      padding: 15px;
      border-radius: 5px;
      margin-bottom: 1.5rem;
      font-weight: bold;
      animation: fadeIn 0.5s ease-in-out;
    }
    .redirect-message {
      margin: 1.5rem 0;
      color: #636e72;
    }
    .spinner {
      border: 4px solid rgba(0, 184, 148, 0.2);
      border-radius: 50%;
      border-top: 4px solid #00b894;
      width: 30px;
      height: 30px;
      animation: spin 1s linear infinite;
      margin: 20px auto;
    }
    a {
      color: #00b894;
      text-decoration: none;
      display: inline-block;
      margin-top: 1rem;
      padding: 8px 15px;
      border: 1px solid #00b894;
      border-radius: 5px;
      transition: all 0.3s;
    }
    a:hover {
      background: #00b894;
      color: #0f0f0f;
    }
    
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(-20px); }
      to { opacity: 1; transform: translateY(0); }
    }
    
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
  </style>
</head>
<body>
  <div class="welcome-container">
    <div class="notification">
      Login Berhasil!
    </div>
    <h1>Selamat datang, <?= htmlspecialchars($_SESSION['username']) ?>!</h1>
    <p>Anda akan diarahkan ke halaman shop dalam beberapa detik...</p>
    
    <div class="spinner"></div>
    
    <div class="redirect-message">
      Jika tidak otomatis redirect, <a href="shop.php">klik disini</a>
    </div>
    
    <a href="logout.php">Logout</a>
  </div>

  <script>
    // Redirect ke shop.php setelah 3 detik
    setTimeout(function() {
      window.location.href = "shop.php";
    }, 3000);
  </script>
</body>
</html>