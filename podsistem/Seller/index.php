<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Beranda | POD Reseller</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    :root {
      --primary: #00b894;
      --primary-dark: #00997b;
      --secondary: #6c5ce7;
      --secondary-dark: #5649c0;
      --bg-dark: #0f0f0f;
      --bg-darker: #1a1a1a;
      --bg-card: #1c1c1c;
      --text-light: #ffffff;
      --text-muted: #cccccc;
      --border-radius: 8px;
      --wishlist: #ff7675;
      --reseller-badge: #fdcb6e;
    }

    body {
      margin: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: var(--bg-dark);
      color: var(--text-light);
      line-height: 1.6;
    }

    /* Navbar */
    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 1rem 2rem;
      background-color: var(--bg-darker);
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
      position: sticky;
      top: 0;
      z-index: 1000;
    }

    .nav-logo {
      font-size: 1.5rem;
      font-weight: bold;
      color: var(--primary);
      text-decoration: none;
    }

    .nav-menu {
      display: flex;
      gap: 1.5rem;
    }

    .nav-link {
      color: var(--text-light);
      text-decoration: none;
      transition: color 0.3s;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      font-weight: 500;
    }

    .nav-link:hover {
      color: var(--primary);
    }

    .nav-link.active {
      color: var(--primary);
      font-weight: bold;
    }

    .auth {
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .auth a {
      color: var(--text-muted);
      text-decoration: none;
      transition: color 0.3s;
    }

    .auth a:hover {
      color: var(--text-light);
    }

    .btn-primary {
      padding: 0.7rem 1.5rem;
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: var(--text-light);
      border-radius: var(--border-radius);
      text-decoration: none;
      font-weight: bold;
      transition: all 0.3s;
      box-shadow: 0 2px 10px rgba(0, 184, 148, 0.3);
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(0, 184, 148, 0.4);
    }

    /* Slideshow */
    .slideshow-container {
      position: relative;
      max-width: 100%;
      height: 500px;
      margin: 0 auto;
      overflow: hidden;
      background: linear-gradient(135deg, var(--bg-darker), var(--bg-dark));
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

    .slide::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: linear-gradient(135deg, rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.3));
      z-index: 1;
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
      color: var(--text-light);
      z-index: 2;
      max-width: 80%;
    }

    .slideshow-text h1 {
      font-size: 3rem;
      margin-bottom: 1.5rem;
      font-weight: 700;
      background: linear-gradient(135deg, var(--primary), var(--secondary));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      line-height: 1.2;
    }

    .slideshow-text p {
      color: var(--text-muted);
      margin-bottom: 2rem;
      font-size: 1.2rem;
      max-width: 600px;
      margin-left: auto;
      margin-right: auto;
    }

    .cta-button {
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: var(--text-light);
      padding: 1rem 2rem;
      border-radius: 50px;
      text-decoration: none;
      font-weight: bold;
      transition: all 0.3s;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      box-shadow: 0 5px 15px rgba(0, 184, 148, 0.3);
      font-size: 1.1rem;
    }

    .cta-button:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 25px rgba(0, 184, 148, 0.4);
    }

    .slideshow-nav {
      position: absolute;
      width: 100%;
      bottom: 30px;
      text-align: center;
      z-index: 2;
    }

    .dot {
      display: inline-block;
      height: 12px;
      width: 12px;
      margin: 0 8px;
      background-color: rgba(255, 255, 255, 0.5);
      border-radius: 50%;
      cursor: pointer;
      transition: all 0.3s;
    }

    .dot:hover {
      background-color: rgba(255, 255, 255, 0.8);
      transform: scale(1.2);
    }

    .dot.active {
      background-color: var(--primary);
      transform: scale(1.3);
    }

    /* Features Section */
    .features-section {
      padding: 6rem 2rem;
      background: linear-gradient(135deg, var(--bg-darker), var(--bg-dark));
      text-align: center;
    }

    .features-section h2 {
      font-size: 2.5rem;
      margin-bottom: 1rem;
      color: var(--text-light);
      font-weight: 700;
    }

    .features-section .subtitle {
      font-size: 1.2rem;
      color: var(--text-muted);
      margin-bottom: 4rem;
      max-width: 600px;
      margin-left: auto;
      margin-right: auto;
    }

    .features-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 2rem;
      margin-top: 3rem;
      max-width: 1200px;
      margin-left: auto;
      margin-right: auto;
    }

    .feature-card {
      background: var(--bg-card);
      padding: 2.5rem 2rem;
      border-radius: var(--border-radius);
      text-align: center;
      transition: all 0.3s;
      border: 1px solid #333;
      position: relative;
      overflow: hidden;
    }

    .feature-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 2px;
      background: linear-gradient(90deg, var(--primary), var(--secondary));
      transition: left 0.3s;
    }

    .feature-card:hover::before {
      left: 0;
    }

    .feature-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 10px 30px rgba(0, 184, 148, 0.2);
      border-color: var(--primary);
    }

    .feature-icon {
      font-size: 3rem;
      color: var(--primary);
      margin-bottom: 1.5rem;
      display: block;
    }

    .feature-card h3 {
      font-size: 1.5rem;
      margin-bottom: 1rem;
      color: var(--text-light);
    }

    .feature-card p {
      color: var(--text-muted);
      line-height: 1.6;
    }

    /* CTA Section */
    .cta-reseller {
      text-align: center;
      padding: 6rem 2rem;
      background: linear-gradient(135deg, var(--bg-card), var(--bg-darker));
      position: relative;
      overflow: hidden;
    }

    .cta-reseller::before {
      content: '';
      position: absolute;
      top: -50%;
      left: -50%;
      width: 200%;
      height: 200%;
      background: radial-gradient(circle, rgba(0, 184, 148, 0.1) 0%, transparent 70%);
      animation: pulse 4s ease-in-out infinite;
    }

    @keyframes pulse {
      0%, 100% { transform: scale(1); opacity: 0.5; }
      50% { transform: scale(1.1); opacity: 0.8; }
    }

    .cta-reseller h3 {
      font-size: 2.5rem;
      margin-bottom: 1rem;
      color: var(--text-light);
      font-weight: 700;
      position: relative;
      z-index: 1;
    }

    .cta-reseller p {
      font-size: 1.2rem;
      color: var(--text-muted);
      margin-bottom: 2rem;
      max-width: 600px;
      margin-left: auto;
      margin-right: auto;
      position: relative;
      z-index: 1;
    }

    .cta-reseller .cta-button {
      position: relative;
      z-index: 1;
      font-size: 1.2rem;
      padding: 1.2rem 2.5rem;
    }

    /* Stats Section */
    .stats-section {
      padding: 4rem 2rem;
      background: var(--bg-darker);
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 2rem;
      max-width: 1000px;
      margin: 0 auto;
    }

    .stat-card {
      text-align: center;
      padding: 2rem 1rem;
    }

    .stat-number {
      font-size: 3rem;
      font-weight: bold;
      color: var(--primary);
      margin-bottom: 0.5rem;
      display: block;
    }

    .stat-label {
      color: var(--text-muted);
      font-size: 1.1rem;
    }

    /* Footer */
    .footer {
      text-align: center;
      padding: 2rem;
      background-color: var(--bg-dark);
      color: var(--text-muted);
      border-top: 1px solid #333;
    }

    .footer-content {
      max-width: 1200px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 2rem;
      text-align: left;
      margin-bottom: 2rem;
    }

    .footer-section h4 {
      color: var(--primary);
      margin-bottom: 1rem;
    }

    .footer-section a {
      color: var(--text-muted);
      text-decoration: none;
      display: block;
      margin-bottom: 0.5rem;
      transition: color 0.3s;
    }

    .footer-section a:hover {
      color: var(--primary);
    }

    .footer-bottom {
      text-align: center;
      padding-top: 2rem;
      border-top: 1px solid #333;
    }

    /* Responsive */
    @media (max-width: 768px) {
      .navbar {
        flex-direction: column;
        gap: 1rem;
        padding: 1rem;
      }

      .nav-menu {
        width: 100%;
        justify-content: center;
        flex-wrap: wrap;
      }

      .auth {
        width: 100%;
        justify-content: center;
      }

      .slideshow-container {
        height: 400px;
      }

      .slideshow-text h1 {
        font-size: 2rem;
      }

      .slideshow-text p {
        font-size: 1rem;
      }

      .features-grid {
        grid-template-columns: 1fr;
        gap: 1.5rem;
      }

      .stats-grid {
        grid-template-columns: repeat(2, 1fr);
      }

      .footer-content {
        grid-template-columns: 1fr;
        text-align: center;
      }
    }

    @media (max-width: 480px) {
      .slideshow-text h1 {
        font-size: 1.5rem;
      }

      .cta-reseller h3 {
        font-size: 2rem;
      }

      .features-section h2 {
        font-size: 2rem;
      }

      .stats-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>

  <!-- Navbar -->
  <header class="navbar">
    <a href="index.php" class="nav-logo">ResellerPOD</a>
    <nav class="nav-menu">
      <a href="index.php" class="nav-link active"><i class="fas fa-home"></i> Beranda</a>
      <a href="shop.php" class="nav-link"><i class="fas fa-store"></i> Produk</a>
      <a href="tentang_kami.php" class="nav-link"><i class="fas fa-info-circle"></i> Tentang Kami</a>
    </nav>
    <div class="auth">
      <a href="login.php">Login</a>
      <a href="register.php" class="btn-primary">Daftar</a>
    </div>
  </header>

  <!-- Slideshow dengan teks -->
  <div class="slideshow-container">
    <div class="slide active" style="background-image: url('https://via.placeholder.com/1200x500/2c3e50/ecf0f1?text=Print+On+Demand+Platform');"></div>
    <div class="slide" style="background-image: url('https://via.placeholder.com/1200x500/34495e/ecf0f1?text=Custom+Design+Solutions');"></div>
    <div class="slide" style="background-image: url('https://via.placeholder.com/1200x500/2c3e50/ecf0f1?text=Reseller+Opportunity');"></div>

    <div class="slideshow-text">
      <h1>Bangun Brand Anda dengan Desain Sendiri</h1>
      <p>Platform print-on-demand terdepan untuk reseller. Jual produk custom berkualitas tinggi tanpa perlu stok barang. Mulai bisnis Anda hari ini!</p>
      <a href="register.php" class="cta-button">
        <i class="fas fa-rocket"></i> Mulai Sekarang
      </a>
    </div>

    <div class="slideshow-nav" id="dots"></div>
  </div>

  <!-- Stats Section -->
  <section class="stats-section">
    <div class="stats-grid">
      <div class="stat-card">
        <span class="stat-number">10K+</span>
        <span class="stat-label">Reseller Aktif</span>
      </div>
      <div class="stat-card">
        <span class="stat-number">50K+</span>
        <span class="stat-label">Produk Terjual</span>
      </div>
      <div class="stat-card">
        <span class="stat-number">100+</span>
        <span class="stat-label">Kategori Produk</span>
      </div>
      <div class="stat-card">
        <span class="stat-number">99%</span>
        <span class="stat-label">Kepuasan Pelanggan</span>
      </div>
    </div>
  </section>

  <!-- Features Section -->
  <section class="features-section">
    <h2>Mengapa Memilih ResellerPOD?</h2>
    <p class="subtitle">Solusi lengkap untuk memulai bisnis print-on-demand Anda dengan mudah dan menguntungkan</p>
    
    <div class="features-grid">
      <div class="feature-card">
        <i class="fas fa-box feature-icon"></i>
        <h3>Tanpa Stok Barang</h3>
        <p>Tidak perlu menyimpan stok. Kami handle produksi dan pengiriman langsung ke pelanggan Anda.</p>
      </div>
      
      <div class="feature-card">
        <i class="fas fa-palette feature-icon"></i>
        <h3>Design Studio</h3>
        <p>Tools desain canggih untuk membuat produk custom yang unik sesuai brand Anda.</p>
      </div>
      
      <div class="feature-card">
        <i class="fas fa-shipping-fast feature-icon"></i>
        <h3>Pengiriman Cepat</h3>
        <p>Jaringan fulfillment center di seluruh Indonesia untuk pengiriman yang cepat dan reliable.</p>
      </div>
      
      <div class="feature-card">
        <i class="fas fa-chart-line feature-icon"></i>
        <h3>Analytics Dashboard</h3>
        <p>Monitor penjualan, profit, dan performa produk Anda dengan dashboard analytics yang komprehensif.</p>
      </div>
      
      <div class="feature-card">
        <i class="fas fa-headset feature-icon"></i>
        <h3>Support 24/7</h3>
        <p>Tim customer service yang siap membantu Anda kapan saja melalui chat, email, atau telepon.</p>
      </div>
      
      <div class="feature-card">
        <i class="fas fa-money-bill-wave feature-icon"></i>
        <h3>Profit Maksimal</h3>
        <p>Margin keuntungan hingga 40% dengan harga produk yang kompetitif di pasar.</p>
      </div>
    </div>
  </section>

  <!-- CTA -->
  <section class="cta-reseller">
    <h3>Siap Memulai Bisnis POD Anda?</h3>
    <p>Bergabunglah dengan ribuan reseller sukses lainnya. Daftar sekarang dan dapatkan bonus kredit Rp 100.000 untuk order pertama Anda!</p>
    <a href="register.php" class="cta-button">
      <i class="fas fa-user-plus"></i> Daftar sebagai Reseller
    </a>
  </section>

  <!-- Footer -->
  <footer class="footer">
    <div class="footer-content">
      <div class="footer-section">
        <h4>ResellerPOD</h4>
        <p>Platform print-on-demand terpercaya untuk membangun bisnis Anda dengan mudah dan menguntungkan.</p>
      </div>
      
      <div class="footer-section">
        <h4>Layanan</h4>
        <a href="#">Print on Demand</a>
        <a href="#">Custom Design</a>
        <a href="#">Dropshipping</a>
        <a href="#">Bulk Orders</a>
      </div>
      
      <div class="footer-section">
        <h4>Dukungan</h4>
        <a href="#">FAQ</a>
        <a href="#">Tutorial</a>
        <a href="#">Customer Service</a>
        <a href="#">Panduan Reseller</a>
      </div>
      
      <div class="footer-section">
        <h4>Kontak</h4>
        <a href="#"><i class="fas fa-envelope"></i> support@resellerpod.com</a>
        <a href="#"><i class="fas fa-phone"></i> +62 21 1234 5678</a>
        <a href="#"><i class="fab fa-whatsapp"></i> WhatsApp Support</a>
      </div>
    </div>
    
    <div class="footer-bottom">
      &copy; <?php echo date('Y'); ?> ResellerPOD. All rights reserved.
    </div>
  </footer>
</body>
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

    // Create dots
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

    // Auto-advance slideshow
    setInterval(nextSlide, 5000);

    // Add smooth scrolling for internal links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
          target.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
          });
        }
      });
    });

    // Add loading animation for stats numbers
    function animateStats() {
      const statNumbers = document.querySelectorAll('.stat-number');
      const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            const target = entry.target;
            const finalNumber = target.textContent;
            const number = parseInt(finalNumber.replace(/\D/g, ''));
            const suffix = finalNumber.replace(/[\d,]/g, '');
            
            let current = 0;
            const increment = number / 50;
            const timer = setInterval(() => {
              current += increment;
              if (current >= number) {
                target.textContent = finalNumber;
                clearInterval(timer);
              } else {
                target.textContent = Math.floor(current).toLocaleString() + suffix;
              }
            }, 40);
            
            observer.unobserve(target);
          }
        });
      });
      
      statNumbers.forEach(stat => observer.observe(stat));
    }

    // Initialize animations when DOM is loaded
    document.addEventListener('DOMContentLoaded', animateStats);

    // Add parallax effect to hero section
    window.addEventListener('scroll', () => {
      const scrolled = window.pageYOffset;
      const parallax = document.querySelector('.slideshow-container');
      const speed = scrolled * 0.5;
      
      if (parallax) {
        parallax.style.transform = `translateY(${speed}px)`;
      }
    });
  </script>
</html>