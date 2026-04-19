<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Produk - Hoodie</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      background: #0f0f0f;
      color: white;
      margin: 0;
      padding: 0;
    }
    .navbar {
      background-color: #1a1a1a;
      padding: 1rem 2rem;
      display: flex;
      justify-content: space-between;
    }
    .navbar a {
      color: #ccc;
      text-decoration: none;
      margin: 0 1rem;
    }
    .container {
      padding: 2rem;
    }
    h1 {
      font-size: 1.8rem;
      margin-bottom: 1rem;
      text-align: center;
    }
    .produk-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 2rem;
      margin-top: 2rem;
    }
    .produk-card {
      background-color: #1a1a1a;
      border-radius: 10px;
      padding: 1rem;
      text-align: center;
      transition: 0.3s;
    }
    .produk-card:hover {
      background-color: #2c2c2c;
    }
    .produk-card img {
      width: 100%;
      border-radius: 8px;
    }
    .produk-card h3 {
      margin-top: 0.8rem;
      font-size: 1.1rem;
    }
    .produk-card p {
      color: #ccc;
      font-size: 0.9rem;
    }
    .btn-back {
      display: inline-block;
      margin-top: 2rem;
      padding: 0.7rem 1.4rem;
      background: #fff;
      color: #000;
      text-decoration: none;
      border-radius: 5px;
      text-align: center;
    }
  </style>
</head>
<body>

  <!-- Navbar -->
  <div class="navbar">
    <div><a href="index.php">⬅ Kembali</a></div>
    <div><a href="#">Dashboard</a></div>
  </div>

  <!-- Konten -->
  <div class="container">
    <h1>Produk: Hoodie</h1>

    <div class="produk-grid">
      <div class="produk-card">
        <img src="https://via.placeholder.com/200x200?text=Hoodie+Navy" alt="Hoodie Navy">
        <h3>Hoodie Navy</h3>
        <p>Rp150.000</p>
      </div>
      <div class="produk-card">
        <img src="https://via.placeholder.com/200x200?text=Hoodie+Hitam" alt="Hoodie Hitam">
        <h3>Hoodie Hitam Polos</h3>
        <p>Rp145.000</p>
      </div>
    </div>

    <div style="text-align:center;">
      <a href="index.php" class="btn-back">Kembali ke Beranda</a>
    </div>
  </div>

</body>
</html>
