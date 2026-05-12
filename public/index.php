<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/functions.php';
$config = require __DIR__ . '/../src/config.php';
start_secure_session($config['app']['session_name']);

if (is_logged_in()) {
    redirect($config['app']['base_url'] . '/dashboard.php');
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Budget App — Gestion de budget gratuite</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<!-- ========== LANDING PAGE ========== -->
<div id="landing-page">

<nav class="navbar" id="navbar">
  <div class="nav-logo">
    <div class="logo-icon">💰</div>
    <span>Budget App</span>
  </div>
  <div class="nav-center">
    <span class="nav-badge">📊 Analytics avancées</span>
    <a href="#features" class="nav-link">Fonctionnalités</a>
    <a href="about.php" class="nav-link">À propos</a>
  </div>
  <div class="nav-actions">
    <button class="btn-login" onclick="window.location.href='login.php'">Connexion</button>
    <button class="btn-start" onclick="window.location.href='register.php'">Commencer →</button>
  </div>
  <button class="hamburger" onclick="toggleMenu()"><i class="fas fa-bars"></i></button>
</nav>

<section class="hero">
  <div class="hero-animated-bg"></div>
  <div class="video-bg-wrap">
    <video autoplay muted loop playsinline id="hero-video" preload="auto">
      <source src="https://assets.mixkit.co/videos/4010/4010-720.mp4" type="video/mp4"/>
      <source src="https://assets.mixkit.co/videos/3362/3362-720.mp4" type="video/mp4"/>
    </video>
  </div>
  <div class="video-overlay"></div>
  <div id="particles" class="hero-particles"></div>
  <div class="hero-content">
    <div class="hero-tag">✦ Gestion Financière Simplifiée</div>
    <h1 class="hero-title">
      <span class="gold">Maîtrisez vos finances,</span><br/>
      <span class="white">atteignez vos objectifs</span>
    </h1>
    <p class="hero-sub">L'application de gestion de budget moderne et intuitive.<br/>Suivez vos revenus, contrôlez vos dépenses, planifiez votre avenir financier.</p>
    <div class="hero-btns">
      <button class="btn-hero-primary" onclick="window.location.href='register.php'">Créer un compte gratuit →</button>
      <button class="btn-hero-outline" onclick="window.location.href='login.php'">Se connecter</button>
    </div>
    <div class="hero-badges">
      <span><i class="fas fa-check-circle"></i> Gratuit pour commencer</span>
      <span><i class="fas fa-check-circle"></i> Interface moderne</span>
      <span><i class="fas fa-check-circle"></i> Analytics détaillés</span>
    </div>
  </div>
  <div class="scroll-hint"><div class="scroll-dot"></div></div>
</section>

<section class="stats-section">
  <div class="stats-grid">
    <div class="stat-card"><div class="stat-num" data-target="1000" data-suffix="+">0</div><div class="stat-lbl">Utilisateurs actifs</div></div>
    <div class="stat-card"><div class="stat-num" data-target="50000" data-suffix="€+">0</div><div class="stat-lbl">Gérés mensuellement</div></div>
    <div class="stat-card"><div class="stat-num" data-target="95" data-suffix="%">0</div><div class="stat-lbl">Satisfaction client</div></div>
    <div class="stat-card"><div class="stat-num">24/7</div><div class="stat-lbl">Support disponible</div></div>
  </div>
</section>

<section class="features-section" id="features">
  <div class="section-label">Fonctionnalités</div>
  <h2 class="section-title">Tout ce dont vous avez besoin</h2>
  <div class="features-grid">
    <div class="feat-card">
      <div class="feat-img"><img src="assets/images/img1.jpg" loading="lazy" alt=""/><div class="feat-img-ov"></div></div>
      <div class="feat-badge" style="background:linear-gradient(135deg,#10B981,#059669)"><i class="fas fa-chart-bar"></i></div>
      <h3>Analytics Avancées</h3>
      <p>Graphiques interactifs, rapports détaillés, tendances financières en temps réel.</p>
    </div>
    <div class="feat-card">
      <div class="feat-img"><img src="assets/images/img2.jpg" loading="lazy" alt=""/><div class="feat-img-ov"></div></div>
      <div class="feat-badge" style="background:linear-gradient(135deg,#3B82F6,#1d4ed8)"><i class="fas fa-tags"></i></div>
      <h3>Catégories & Budgets</h3>
      <p>Organisez vos dépenses par catégories et définissez des budgets personnalisés.</p>
    </div>
    <div class="feat-card">
      <div class="feat-img"><img src="assets/images/img3.jpg" loading="lazy" alt=""/><div class="feat-img-ov"></div></div>
      <div class="feat-badge" style="background:linear-gradient(135deg,#F59E0B,#d97706)"><i class="fas fa-mobile-alt"></i></div>
      <h3>Interface Moderne</h3>
      <p>Design élégant et responsive, accessible sur tous vos appareils.</p>
    </div>
    <div class="feat-card">
      <div class="feat-img"><img src="assets/images/img4.jpg" loading="lazy" alt=""/><div class="feat-img-ov"></div></div>
      <div class="feat-badge" style="background:linear-gradient(135deg,#8B5CF6,#7c3aed)"><i class="fas fa-shield-alt"></i></div>
      <h3>Sécurité & Confidentialité</h3>
      <p>Vos données financières sont sécurisées et restent confidentielles.</p>
    </div>
  </div>
</section>

<section class="cta-section">
  <div class="cta-bg-img"><img src="assets/images/img5.jpg" loading="lazy" alt=""/><div class="cta-ov"></div></div>
  <div class="cta-body">
    <h2>Prêt à prendre le contrôle de vos finances ?</h2>
    <p>Rejoignez des centaines d'utilisateurs qui gèrent leur budget efficacement.</p>
    <button class="btn-cta" onclick="window.location.href='register.php'">Créer mon compte gratuit →</button>
  </div>
</section>

<footer class="footer">
  <div class="footer-top">
    <div class="footer-brand">
      <div class="footer-logo">
        <div class="logo-icon">💰</div>
        <span>Budget App</span>
      </div>
      <p>L'application moderne de gestion de budget. Propulsé par PHP + MySQL.</p>
      <div class="footer-social">
        <a href="#"><i class="fab fa-twitter"></i></a>
        <a href="#"><i class="fab fa-github"></i></a>
        <a href="#"><i class="fab fa-linkedin"></i></a>
      </div>
    </div>
    <div class="footer-col">
      <h4>Produit</h4>
      <a href="#features">Fonctionnalités</a>
      <a href="login.php">Connexion</a>
    </div>
    <div class="footer-col">
      <h4>Société</h4>
      <a href="about.php">À propos</a>
      <a href="#">Blog</a>
      <a href="#">Contact</a>
    </div>
    <div class="footer-col">
      <h4>Légal</h4>
      <a href="#">Confidentialité</a>
      <a href="#">Conditions</a>
    </div>
  </div>
  <div class="footer-bottom">
    <span>© 2025 Budget App. Tous droits réservés.</span>
  </div>
</footer>

</div><!-- end landing -->

<script src="assets/js/app.js"></script>
</body>
</html>
