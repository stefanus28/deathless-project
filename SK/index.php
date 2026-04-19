<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Beranda | POD Reseller</title>
  <style>
    body {
      margin: 0;
      font-family: 'Segoe UI', sans-serif;
      background-color: #0f0f0f;
      color: #ffffff;
    }

    /* Navbar */
    .navbar {
      display: flex;
      justify-content: space-between;
      padding: 1rem 2rem;
      background-color: #1a1a1a;
      align-items: center;
    }
    .navbar .logo {
      font-size: 1.5rem;
      font-weight: bold;
    }
    .navbar .menu a, .auth a {
      color: #ccc;
      margin: 0 10px;
      text-decoration: none;
    }
    .btn-primary {
      padding: 0.5rem 1rem;
      background-color: #ffffff;
      color: #000;
      border-radius: 6px;
      text-decoration: none;
    }

    /* Slideshow */
    .slideshow-container {
      position: relative;
      max-width: 100%;
      height: 400px;
      margin: 0 auto;
      overflow: hidden;
    }
    .slide {
      display: none;
      position: absolute;
      width: 100%;
      height: 100%;
      background-size: cover;
      background-position: center;
      transition: opacity 1s ease-in-out;
    }
    .slide.active {
      display: block;
      opacity: 1;
    }
    .slideshow-text {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      text-align: center;
      color: #ffffff;
      z-index: 2;
    }
    .slideshow-text h1 {
      font-size: 2.2rem;
      margin-bottom: 1rem;
    }
    .slideshow-text p {
      color: #ccc;
      margin-bottom: 1.5rem;
      font-size: 1rem;
    }
    .cta-button {
      background: #fff;
      color: #000;
      padding: 0.8rem 1.5rem;
      border-radius: 30px;
      text-decoration: none;
      font-weight: bold;
    }
    .slideshow-nav {
      position: absolute;
      width: 100%;
      bottom: 20px;
      text-align: center;
    }
    .dot {
      display: inline-block;
      height: 12px;
      width: 12px;
      margin: 0 5px;
      background-color: #888;
      border-radius: 50%;
      cursor: pointer;
    }
    .dot.active {
      background-color: #fff;
    }

    /* Kategori Produk */
    .kategori-produk {
      padding: 4rem 2rem;
      text-align: center;
    }
    .kategori-produk h2 {
      font-size: 1.8rem;
      margin-bottom: 2rem;
    }
    .grid-kategori {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
      gap: 1rem;
      margin-top: 2rem;
    }
    .grid-kategori a.item {
      display: block;
      background: #1a1a1a;
      padding: 1.5rem;
      border-radius: 10px;
      color: #fff;
      text-decoration: none;
      text-align: center;
      transition: 0.3s;
    }
    .grid-kategori a.item:hover {
      background: #2c2c2c;
    }
    .grid-kategori a.item p {
      margin-top: 0.5rem;
    }

    /* CTA */
    .cta-reseller {
      text-align: center;
      padding: 4rem 2rem;
      background-color: #1a1a1a;
    }

    /* Footer */
    .footer {
      text-align: center;
      padding: 1rem;
      background-color: #000;
      color: #666;
    }

    @media (max-width: 600px) {
      .navbar {
        flex-direction: column;
        align-items: flex-start;
      }
      .slideshow-container {
        height: 250px;
      }
      .slideshow-text h1 {
        font-size: 1.5rem;
      }
      .slideshow-text p {
        font-size: 0.9rem;
      }
    }
  </style>
</head>
<body>

  <!-- Navbar -->
  <header class="navbar">
    <div class="logo">PODBrand</div>
    <nav class="menu">
      <a href="#">Beranda</a>
      <a href="#">Produk</a>
      <a href="#">Kontak</a>
      <a href="#">Tentang Kami</a>
    </nav>
    <div class="auth">
      <a href="login.php">Login</a>
      <a href="resgister.php" class="btn-primary">Daftar</a>
    </div>
  </header>

  <!-- Slideshow dengan teks -->
  <div class="slideshow-container">
    <div class="slide active" style="background-image: url('https://via.placeholder.com/1200x400?text=Hoodie+Custom');"></div>
    <div class="slide" style="background-image: url('https://via.placeholder.com/1200x400?text=Topi+Eksklusif');"></div>
    <div class="slide" style="background-image: url('https://via.placeholder.com/1200x400?text=Tumbler+Premium');"></div>

    <div class="slideshow-text">
      <h1>Bangun Brand Anda dengan Desain Sendiri</h1>
      <p>Platform print-on-demand untuk reseller baju, hoodie, tumbler, topi, dan lainnya.</p>
      <a href="#" class="cta-button">Mulai Sekarang</a>
    </div>

    <div class="slideshow-nav" id="dots"></div>
  </div>

  <!-- Kategori Produk -->
  <section class="kategori-produk">
    <h2>Kategori Produk</h2>
    <div class="grid-kategori">
      <a href="baju.php" class="item">👕<p>Baju</p></a>
      <a href="hoodie.php" class="item">🧥<p>Hoodie</p></a>
      <a href="topi.php" class="item">🧢<p>Topi</p></a>
      <a href="tumbler.php" class="item">🥤<p>Tumbler</p></a>
      <a href="korek.php" class="item">🔥<p>Korek Api</p></a>
      <a href="korek.php" class="item">🧵<p>Sabuk</p></a>
    </div>
  </section>

  <!-- CTA -->
  <section class="cta-reseller">
    <h3>Ingin Jadi Reseller?</h3>
    <p>Gabung sekarang dan jual produk custom tanpa stok barang!</p>
    <a href="#" class="cta-button">Daftar sebagai Reseller</a>
  </section>

  <!-- Footer -->
  <footer class="footer">
    &copy; <?php echo date('Y'); ?> PODBrand. All rights reserved.
  </footer>

  <!-- JS Slideshow -->
  <script>
    let currentSlide = 0;
    const slides = document.querySelectorAll('.slide');
    const dotsContainer = document.getElementById('dots');

    function showSlide(index) {
      slides.forEach((slide, i) => {
        slide.classList.toggle('active', i === index);
        dotsContainer.children[i].classList.toggle('active', i === index);
      });
    }

    function nextSlide() {
      currentSlide = (currentSlide + 1) % slides.length;
      showSlide(currentSlide);
    }

    slides.forEach((_, i) => {
      const dot = document.createElement('span');
      dot.classList.add('dot');
      if (i === 0) dot.classList.add('active');
      dot.addEventListener('click', () => {
        currentSlide = i;
        showSlide(currentSlide);
      });
      dotsContainer.appendChild(dot);
    });

    setInterval(nextSlide, 4000);
  </script>
</body>
</html>
