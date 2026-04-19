<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Dashboard Reseller</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="navbar">
    <div class="logo">styxseller</div>
    <nav>
      <a href="#">Produk</a>
      <a href="#">Custom</a>
      <a href="#">Pesanan</a>
    </nav>
    <a href="logout.php" class="btn">Log Out</a>
  </header>

  <section style="padding: 40px; text-align:center;">
    <h2>Selamat Datang, <?php echo $_SESSION['user']; ?>!</h2>
    <p>Mulai jualan kaos custom kamu sekarang.</p>
    <a class="btn" href="custom.php">Buat Desain Mockup</a>
  </section>
</body>
</html>
