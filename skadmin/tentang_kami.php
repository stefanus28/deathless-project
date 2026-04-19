<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Tentang Kami | POD Reseller</title>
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

    /* Hero Section */
    .hero-about {
      background: linear-gradient(135deg, var(--bg-darker), var(--bg-dark));
      padding: 6rem 2rem 4rem;
      text-align: center;
      position: relative;
      overflow: hidden;
    }

    .hero-about::before {
      content: '';
      position: absolute;
      top: -50%;
      left: -50%;
      width: 200%;
      height: 200%;
      background: radial-gradient(circle, rgba(0, 184, 148, 0.1) 0%, transparent 70%);
      animation: pulse 6s ease-in-out infinite;
    }

    @keyframes pulse {
      0%, 100% { transform: scale(1) rotate(0deg); opacity: 0.3; }
      50% { transform: scale(1.1) rotate(180deg); opacity: 0.6; }
    }

    .hero-content {
      position: relative;
      z-index: 1;
      max-width: 800px;
      margin: 0 auto;
    }

    .hero-about h1 {
      font-size: 3.5rem;
      margin-bottom: 1.5rem;
      background: linear-gradient(135deg, var(--primary), var(--secondary));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      font-weight: 700;
    }

    .hero-about p {
      font-size: 1.3rem;
      color: var(--text-muted);
      margin-bottom: 2rem;
      line-height: 1.8;
    }

    /* Story Section */
    .story-section {
      padding: 6rem 2rem;
      background: var(--bg-card);
    }

    .story-container {
      max-width: 1200px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 4rem;
      align-items: center;
    }

    .story-content h2 {
      font-size: 2.5rem;
      margin-bottom: 2rem;
      color: var(--text-light);
      font-weight: 700;
    }

    .story-content p {
      color: var(--text-muted);
      margin-bottom: 1.5rem;
      font-size: 1.1rem;
      line-height: 1.8;
    }

    .story-image {
      position: relative;
      border-radius: var(--border-radius);
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    }

    .story-image img {
      width: 100%;
      height: 400px;
      object-fit: cover;
      transition: transform 0.3s;
    }

    .story-image:hover img {
      transform: scale(1.05);
    }

    /* Vision Mission Section */
    .vision-mission {
      padding: 6rem 2rem;
      background: linear-gradient(135deg, var(--bg-darker), var(--bg-dark));
    }

    .vm-container {
      max-width: 1200px;
      margin: 0 auto;
      text-align: center;
    }

    .vm-container h2 {
      font-size: 2.5rem;
      margin-bottom: 3rem;
      color: var(--text-light);
      font-weight: 700;
    }

    .vm-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 3rem;
      margin-top: 3rem;
    }

    .vm-card {
      background: var(--bg-card);
      padding: 3rem 2rem;
      border-radius: var(--border-radius);
      text-align: center;
      position: relative;
      transition: all 0.3s;
      border: 1px solid #333;
      overflow: hidden;
    }

    .vm-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 3px;
      background: linear-gradient(90deg, var(--primary), var(--secondary));
      transition: left 0.3s;
    }

    .vm-card:hover::before {
      left: 0;
    }

    .vm-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 15px 40px rgba(0, 184, 148, 0.2);
      border-color: var(--primary);
    }

    .vm-icon {
      font-size: 4rem;
      color: var(--primary);
      margin-bottom: 2rem;
    }

    .vm-card h3 {
      font-size: 2rem;
      margin-bottom: 1.5rem;
      color: var(--text-light);
      font-weight: 600;
    }

    .vm-card p {
      color: var(--text-muted);
      font-size: 1.1rem;
      line-height: 1.8;
    }

    /* Values Section */
    .values-section {
      padding: 6rem 2rem;
      background: var(--bg-card);
    }

    .values-container {
      max-width: 1200px;
      margin: 0 auto;
      text-align: center;
    }

    .values-container h2 {
      font-size: 2.5rem;
      margin-bottom: 1rem;
      color: var(--text-light);
      font-weight: 700;
    }

    .values-subtitle {
      font-size: 1.2rem;
      color: var(--text-muted);
      margin-bottom: 4rem;
      max-width: 600px;
      margin-left: auto;
      margin-right: auto;
    }

    .values-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 2rem;
      margin-top: 3rem;
    }

    .value-card {
      background: var(--bg-darker);
      padding: 2.5rem 2rem;
      border-radius: var(--border-radius);
      text-align: center;
      transition: all 0.3s;
      border: 1px solid #333;
      position: relative;
      overflow: hidden;
    }

    .value-card::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 0;
      width: 100%;
      height: 3px;
      background: linear-gradient(90deg, var(--primary), var(--secondary));
      transform: scaleX(0);
      transition: transform 0.3s;
    }

    .value-card:hover::after {
      transform: scaleX(1);
    }

    .value-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
      border-color: var(--primary);
    }

    .value-icon {
      font-size: 3rem;
      color: var(--primary);
      margin-bottom: 1.5rem;
    }

    .value-card h3 {
      font-size: 1.5rem;
      margin-bottom: 1rem;
      color: var(--text-light);
      font-weight: 600;
    }

    .value-card p {
      color: var(--text-muted);
      line-height: 1.6;
    }

    /* Team Section */
    .team-section {
      padding: 6rem 2rem;
      background: linear-gradient(135deg, var(--bg-darker), var(--bg-dark));
    }

    .team-container {
      max-width: 1200px;
      margin: 0 auto;
      text-align: center;
    }

    .team-container h2 {
      font-size: 2.5rem;
      margin-bottom: 1rem;
      color: var(--text-light);
      font-weight: 700;
    }

    .team-subtitle {
      font-size: 1.2rem;
      color: var(--text-muted);
      margin-bottom: 4rem;
      max-width: 600px;
      margin-left: auto;
      margin-right: auto;
    }

    .team-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 2rem;
      margin-top: 3rem;
    }

    .team-card {
      background: var(--bg-card);
      border-radius: var(--border-radius);
      overflow: hidden;
      transition: all 0.3s;
      border: 1px solid #333;
      position: relative;
    }

    .team-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 15px 40px rgba(0, 184, 148, 0.2);
      border-color: var(--primary);
    }

    .team-avatar {
      width: 100%;
      height: 250px;
      background: linear-gradient(135deg, var(--primary), var(--secondary));
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 4rem;
      color: white;
      position: relative;
      overflow: hidden;
    }

    .team-info {
      padding: 2rem;
      text-align: center;
    }

    .team-info h3 {
      font-size: 1.5rem;
      margin-bottom: 0.5rem;
      color: var(--text-light);
      font-weight: 600;
    }

    .team-role {
      color: var(--primary);
      font-weight: 500;
      margin-bottom: 1rem;
    }

    .team-info p {
      color: var(--text-muted);
      line-height: 1.6;
      font-size: 0.95rem;
    }

    /* Stats Section */
    .stats-section {
      padding: 4rem 2rem;
      background: var(--bg-card);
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

    /* CTA Section */
    .cta-section {
      padding: 6rem 2rem;
      background: linear-gradient(135deg, var(--bg-darker), var(--bg-dark));
      text-align: center;
      position: relative;
      overflow: hidden;
    }

    .cta-section::before {
      content: '';
      position: absolute;
      top: -50%;
      left: -50%;
      width: 200%;
      height: 200%;
      background: radial-gradient(circle, rgba(108, 92, 231, 0.1) 0%, transparent 70%);
      animation: pulse 4s ease-in-out infinite;
    }

    .cta-content {
      position: relative;
      z-index: 1;
      max-width: 600px;
      margin: 0 auto;
    }

    .cta-section h2 {
      font-size: 2.5rem;
      margin-bottom: 1rem;
      color: var(--text-light);
      font-weight: 700;
    }

    .cta-section p {
      font-size: 1.2rem;
      color: var(--text-muted);
      margin-bottom: 2rem;
    }

    .cta-button {
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: var(--text-light);
      padding: 1.2rem 2.5rem;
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

      .hero-about h1 {
        font-size: 2.5rem;
      }

      .hero-about p {
        font-size: 1.1rem;
      }

      .story-container {
        grid-template-columns: 1fr;
        gap: 3rem;
      }

      .vm-grid {
        grid-template-columns: 1fr;
        gap: 2rem;
      }

      .values-grid {
        grid-template-columns: 1fr;
        gap: 1.5rem;
      }

      .team-grid {
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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
      .hero-about h1 {
        font-size: 2rem;
      }

      .story-content h2,
      .vm-container h2,
      .values-container h2,
      .team-container h2,
      .cta-section h2 {
        font-size: 2rem;
      }

      .vm-card h3 {
        font-size: 1.5rem;
      }

      .stats-grid {
        grid-template-columns: 1fr;
      }

      .team-grid {
        grid-template-columns: 1fr;
      }
    }

    /* Animation Classes */
    .fade-in {
      opacity: 0;
      transform: translateY(30px);
      transition: all 0.6s ease;
    }

    .fade-in.visible {
      opacity: 1;
      transform: translateY(0);
    }

    .slide-in-left {
      opacity: 0;
      transform: translateX(-50px);
      transition: all 0.6s ease;
    }

    .slide-in-left.visible {
      opacity: 1;
      transform: translateX(0);
    }

    .slide-in-right {
      opacity: 0;
      transform: translateX(50px);
      transition: all 0.6s ease;
    }

    .slide-in-right.visible {
      opacity: 1;
      transform: translateX(0);
    }
  </style>
</head>
<body>

  <!-- Navbar -->
  <header class="navbar">
    <a href="index.php" class="nav-logo">ResellerPOD</a>
    <nav class="nav-menu">
      <a href="index.php" class="nav-link"><i class="fas fa-home"></i> Beranda</a>
      <a href="shop.php" class="nav-link"><i class="fas fa-store"></i> Produk</a>
      <a href="tentang_kami.php" class="nav-link active"><i class="fas fa-info-circle"></i> Tentang Kami</a>
    </nav>
    <div class="auth">
      <a href="login.php">Login</a>
      <a href="register.php" class="btn-primary">Daftar</a>
    </div>
  </header>

  <!-- Hero Section -->
  <section class="hero-about">
    <div class="hero-content fade-in">
      <h1>Tentang ResellerPOD</h1>
      <p>Kami adalah platform print-on-demand terdepan di Indonesia yang membantu ribuan reseller membangun bisnis mereka dengan mudah dan menguntungkan. Bergabunglah dengan komunitas entrepreneur sukses bersama kami.</p>
    </div>
  </section>

  <!-- Story Section -->
  <section class="story-section">
    <div class="story-container">
      <div class="story-content slide-in-left">
        <h2>Cerita Kami Dimulai</h2>
        <p>ResellerPOD lahir dari visi sederhana: memberikan kesempatan kepada setiap orang untuk memulai bisnis mereka sendiri tanpa modal besar dan risiko stok barang.</p>
        <p>Didirikan pada tahun 2020 oleh tim yang berpengalaman di industri e-commerce dan print-on-demand, kami memahami tantangan yang dihadapi oleh para entrepreneur pemula.</p>
        <p>Dari studio kecil dengan 3 orang tim, kini kami telah berkembang menjadi platform yang melayani lebih dari 10.000 reseller aktif di seluruh Indonesia dengan jaringan produksi dan fulfillment center di berbagai kota besar.</p>
      </div>
      <div class="story-image slide-in-right">
        <img src="https://via.placeholder.com/600x400/2c3e50/ecf0f1?text=Our+Journey" alt="Our Journey">
      </div>
    </div>
  </section>

  <!-- Vision Mission Section -->
  <section class="vision-mission">
    <div class="vm-container">
      <h2 class="fade-in">Visi & Misi Kami</h2>
      <div class="vm-grid">
        <div class="vm-card fade-in">
          <div class="vm-icon">
            <i class="fas fa-eye"></i>
          </div>
          <h3>Visi</h3>
          <p>Menjadi platform print-on-demand terbesar dan terpercaya di Asia Tenggara yang memberdayakan jutaan entrepreneur untuk mencapai kesuksesan finansial melalui bisnis yang berkelanjutan.</p>
        </div>
        <div class="vm-card fade-in">
          <div class="vm-icon">
            <i class="fas fa-bullseye"></i>
          </div>
          <h3>Misi</h3>
          <p>Menyediakan solusi bisnis print-on-demand yang komprehensif, inovatif, dan mudah diakses untuk membantu setiap reseller membangun brand mereka sendiri dengan dukungan teknologi terdepan dan layanan berkualitas tinggi.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- Values Section -->
  <section class="values-section">
    <div class="values-container">
      <h2 class="fade-in">Nilai-Nilai Kami</h2>
      <p class="values-subtitle fade-in">Prinsip-prinsip yang memandu setiap langkah kami dalam melayani komunitas reseller</p>
      
      <div class="values-grid">
        <div class="value-card fade-in">
          <div class="value-icon">
            <i class="fas fa-handshake"></i>
          </div>
          <h3>Kepercayaan</h3>
          <p>Membangun hubungan jangka panjang berdasarkan transparansi, integritas, dan komitmen untuk selalu memberikan yang terbaik.</p>
        </div>
        
        <div class="value-card fade-in">
          <div class="value-icon">
            <i class="fas fa-lightbulb"></i>
          </div>
          <h3>Inovasi</h3>
          <p>Terus berinovasi dalam teknologi dan layanan untuk memberikan solusi terdepan bagi kebutuhan bisnis reseller.</p>
        </div>
        
        <div class="value-card fade-in">
          <div class="value-icon">
            <i class="fas fa-award"></i>
          </div>
          <h3>Kualitas</h3>
          <p>Berkomitmen memberikan produk dan layanan berkualitas tinggi yang melampaui ekspektasi pelanggan.</p>
        </div>
        
        <div class="value-card fade-in">
          <div class="value-icon">
            <i class="fas fa-users"></i>
          </div>
          <h3>Komunitas</h3>
          <p>Membangun ekosistem yang saling mendukung antara reseller, vendor, dan tim kami untuk mencapai kesuksesan bersama.</p>
        </div>
        
        <div class="value-card fade-in">
          <div class="value-icon">
            <i class="fas fa-rocket"></i>
          </div>
          <h3>Pertumbuhan</h3>
          <p>Mendorong pertumbuhan berkelanjutan bagi semua stakeholder melalui pembelajaran dan adaptasi yang konstan.</p>
        </div>
        
        <div class="value-card fade-in">
          <div class="value-icon">
            <i class="fas fa-heart"></i>
          </div>
          <h3>Empati</h3>
          <p>Memahami dan merespons kebutuhan reseller dengan solusi yang personal dan relevan.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- Team Section -->
  <section class="team-section">
    <div class="team-container">
      <h2 class="fade-in">Tim Kami</h2>
      <p class="team-subtitle fade-in">Dibalik kesuksesan ResellerPOD adalah tim profesional yang berdedikasi tinggi</p>
      
      <div class="team-grid">
        <div class="team-card fade-in">
          <div class="team-avatar">
            <i class="fas fa-user"></i>
          </div>
          <div class="team-info">
            <h3>Ahmad Rizki</h3>
            <div class="team-role">CEO & Founder</div>
            <p>Memiliki pengalaman 10+ tahun di industri e-commerce dan teknologi. Visionaris di balik konsep ResellerPOD.</p>
          </div>
        </div>
        
        <div class="team-card fade-in">
          <div class="team-avatar">
            <i class="fas fa-user"></i>
          </div>
          <div class="team-info">
            <h3>Sari Indah</h3>
            <div class="team-role">CTO</div>
            <p>Expert dalam pengembangan platform teknologi dengan fokus pada user experience dan sistem yang scalable.</p>
          </div>
        </div>
        
        <div class="team-card fade-in">
          <div class="team-avatar">
            <i class="fas fa-user"></i>
          </div>
          <div class="team-info">
            <h3>Budi Santoso</h3>
            <div class="team-role">Head of Operations</div>
            <p>Mengawasi seluruh operasional produksi dan fulfillment untuk memastikan kualitas dan ketepatan waktu.</p>
          </div>
        </div>
        
        <div class="team-card fade-in">
          <div class="team-avatar">
            <i class="fas fa-user"></i>
          </div>
          <div class="team-info">
            <h3>Maya Putri</h3>
            <div class="team-role">Head of Marketing</div>
            <p>Strategi pemasaran dan community building untuk mengembangkan ekosistem reseller yang kuat.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Stats Section -->
  <section class="stats-section">
    <div class="stats-grid">
      <div class="stat-card fade-in">
        <span class="stat-number">10K+</span>
        <span class="stat-label">Reseller Aktif</span>
      </div>
      <div class="stat-card fade-in">
        <span class="stat-number">50K+</span>
        <span class="stat-label">Produk Terjual</span>
      </div>
      <div class="stat-card fade-in">
        <span class="stat-number">100+</span>
        <span class="stat-label">Kategori Produk</span>
      </div>
      <div class="stat-card fade-in">
        <span class="stat-number">99%</span>
        <span class="stat-label">Kepuasan Pelanggan</span>
      </div>
    </div>
  </section>

  <!-- CTA Section -->
  <section class="cta-section">
    <div class="cta-content fade-in">
      <h2>Siap Bergabung dengan Kami?</h2>
      <p>Mulai perjalanan bisnis Anda bersama ResellerPOD dan rasakan perbedaannya. Ribuan reseller telah mempercayai kami sebagai partner bisnis mereka.</p>
      <a href="register.php" class="cta-button">
        <i class="fas fa-rocket"></i> Mulai Bisnis Sekarang
      </a>
    </div>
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
      <!-- JavaScript -->
  <script>
    // Intersection Observer for animations
    const observerOptions = {
      threshold: 0.1,
      rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
        }
      });
    }, observerOptions);

    // Observe all elements with animation classes
    document.addEventListener('DOMContentLoaded', () => {
      const animatedElements = document.querySelectorAll('.fade-in, .slide-in-left, .slide-in-right');
      animatedElements.forEach(el => observer.observe(el));
    });

    // Parallax effect for hero section
    window.addEventListener('scroll', () => {
      const scrolled = window.pageYOffset;
      const parallax = document.querySelector('.hero-about');
      const speed = scrolled * 0.5;
      
      if (parallax) {
        parallax.style.transform = `translateY(${speed}px)`;
      }
    });

    // Smooth scrolling for internal links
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

    // Stats counter animation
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
                if (suffix === '%') {
                  target.textContent = Math.floor(current) + suffix;
                } else {
                  target.textContent = Math.floor(current).toLocaleString() + suffix;
                }
              }
            }, 40);
            
            observer.unobserve(target);
          }
        });
      });
      
      statNumbers.forEach(stat => observer.observe(stat));
    }

    // Initialize stats animation when DOM is loaded
    document.addEventListener('DOMContentLoaded', animateStats);

    // Add hover effects for team cards
    document.querySelectorAll('.team-card').forEach(card => {
      card.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-15px) scale(1.02)';
      });
      
      card.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(-10px) scale(1)';
      });
    });

    // Add dynamic gradient animation to hero background
    function animateHeroGradient() {
      const hero = document.querySelector('.hero-about::before');
      let angle = 0;
      
      setInterval(() => {
        angle = (angle + 1) % 360;
        if (hero) {
          hero.style.background = `radial-gradient(circle at ${50 + 30 * Math.sin(angle * Math.PI / 180)}% ${50 + 20 * Math.cos(angle * Math.PI / 180)}%, rgba(0, 184, 148, 0.1) 0%, transparent 70%)`;
        }
      }, 100);
    }

    // Initialize hero animation
    document.addEventListener('DOMContentLoaded', animateHeroGradient);

    // Add interactive cursor effect for cards
    document.querySelectorAll('.feature-card, .value-card, .vm-card, .team-card').forEach(card => {
      card.addEventListener('mousemove', function(e) {
        const rect = this.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        
        const centerX = rect.width / 2;
        const centerY = rect.height / 2;
        
        const rotateX = (y - centerY) / 10;
        const rotateY = (centerX - x) / 10;
        
        this.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateY(-10px)`;
      });
      
      card.addEventListener('mouseleave', function() {
        this.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) translateY(0px)';
      });
    });

    // Add loading animation
    window.addEventListener('load', () => {
      document.body.classList.add('loaded');
    });

    // Navbar scroll effect
    window.addEventListener('scroll', () => {
      const navbar = document.querySelector('.navbar');
      if (window.scrollY > 100) {
        navbar.style.backgroundColor = 'rgba(26, 26, 26, 0.95)';
        navbar.style.backdropFilter = 'blur(10px)';
      } else {
        navbar.style.backgroundColor = 'var(--bg-darker)';
        navbar.style.backdropFilter = 'none';
      }
    });

    // Add staggered animation for grid items
    function staggerAnimation() {
      const grids = document.querySelectorAll('.values-grid, .team-grid');
      
      grids.forEach(grid => {
        const items = grid.querySelectorAll('.value-card, .team-card');
        items.forEach((item, index) => {
          item.style.animationDelay = `${index * 0.1}s`;
        });
      });
    }

    document.addEventListener('DOMContentLoaded', staggerAnimation);

    // Add scroll progress indicator
    function addScrollProgress() {
      const progressBar = document.createElement('div');
      progressBar.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 0%;
        height: 3px;
        background: linear-gradient(90deg, var(--primary), var(--secondary));
        z-index: 9999;
        transition: width 0.1s ease;
      `;
      document.body.appendChild(progressBar);

      window.addEventListener('scroll', () => {
        const scrolled = (window.scrollY / (document.documentElement.scrollHeight - window.innerHeight)) * 100;
        progressBar.style.width = scrolled + '%';
      });
    }

    document.addEventListener('DOMContentLoaded', addScrollProgress);

    // Add dynamic text typing effect for hero
    function typeWriter(element, text, speed = 50) {
      let i = 0;
      element.innerHTML = '';
      
      function type() {
        if (i < text.length) {
          element.innerHTML += text.charAt(i);
          i++;
          setTimeout(type, speed);
        }
      }
      
      type();
    }

    // Initialize typing effect for hero subtitle
    document.addEventListener('DOMContentLoaded', () => {
      const heroSubtitle = document.querySelector('.hero-about p');
      if (heroSubtitle) {
        const originalText = heroSubtitle.textContent;
        setTimeout(() => {
          typeWriter(heroSubtitle, originalText, 30);
        }, 1000);
      }
    });
  </script>

</html>