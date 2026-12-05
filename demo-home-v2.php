<?php
/**
 * AssuredRent - Homepage Option 2: "Luxury Minimalist & Editorial Showcase" (Enhanced with Scroll Animations & Content)
 * Features: AOS Scroll Animations, Neighborhood Spotlight, Verified Luxury Listings Gallery,
 * Metric Ribbon Counter, High-Trust Landlord Video/Quote Case Studies, and Interactive Protection Estimator.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AssuredRent - Luxury Rental Verification & Protection (Option 2)</title>
  <link rel="icon" href="public/images/favicon.png">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  
  <!-- AOS Animation CSS -->
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

  <style>
    :root {
      --brand-navy: #1C2E4A;
      --brand-navy-dark: #0A1320;
      --brand-navy-card: #132136;
      --brand-teal: #00CEA8;
      --brand-teal-dark: #00B894;
      --brand-teal-light: #E6FAF6;
      --brand-teal-glow: rgba(0, 206, 168, 0.3);

      --slate-50: #F8FAFC;
      --slate-100: #F1F5F9;
      --slate-200: #E2E8F0;
      --slate-300: #CBD5E1;
      --slate-400: #94A3B8;
      --slate-500: #64748B;
      --slate-600: #475569;
      --slate-900: #0F172A;

      --radius-md: 14px;
      --radius-lg: 24px;
      --radius-full: 9999px;
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }
    html { scroll-behavior: smooth; }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background: #FFFFFF;
      color: var(--slate-900);
      -webkit-font-smoothing: antialiased;
      overflow-x: hidden;
    }

    /* Top Comparison Switcher */
    .top-demo-switcher {
      background: #060D17;
      color: #FFFFFF;
      padding: 10px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
      position: sticky;
      top: 0;
      z-index: 1100;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .demo-pill {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      color: var(--brand-teal);
      font-size: 13px;
      font-weight: 700;
      background: rgba(0, 206, 168, 0.12);
      padding: 5px 14px;
      border-radius: var(--radius-full);
      border: 1px solid rgba(0, 206, 168, 0.3);
    }

    .demo-switcher-nav {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .demo-switch-btn {
      color: #CBD5E1;
      background: rgba(255, 255, 255, 0.06);
      border: 1px solid rgba(255, 255, 255, 0.12);
      font-size: 13px;
      font-weight: 600;
      padding: 6px 14px;
      border-radius: 8px;
      text-decoration: none;
      transition: all 0.2s ease;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .demo-switch-btn:hover {
      color: #FFFFFF;
      background: rgba(255, 255, 255, 0.14);
    }

    .demo-switch-btn.active {
      color: var(--brand-navy-dark);
      background: var(--brand-teal);
      border-color: var(--brand-teal);
      font-weight: 700;
    }

    /* Luxury Header */
    .luxury-navbar {
      background: rgba(10, 19, 32, 0.94);
      backdrop-filter: blur(20px);
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      position: sticky;
      top: 48px;
      z-index: 1000;
    }

    .lux-nav-container {
      max-width: 1280px;
      margin: 0 auto;
      padding: 14px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .lux-logo-box {
      background: #FFFFFF;
      padding: 6px 14px;
      border-radius: 10px;
      display: inline-block;
    }

    .lux-logo-box img {
      height: 38px;
      width: auto;
      display: block;
    }

    .lux-nav-links {
      display: flex;
      align-items: center;
      gap: 32px;
      list-style: none;
    }

    .lux-nav-links a {
      color: #CBD5E1;
      font-weight: 600;
      font-size: 14px;
      text-decoration: none;
      transition: color 0.2s;
    }

    .lux-nav-links a:hover {
      color: var(--brand-teal);
    }

    .btn-lux-primary {
      background: var(--brand-teal);
      color: var(--brand-navy-dark);
      padding: 10px 24px;
      border-radius: var(--radius-md);
      font-size: 14px;
      font-weight: 800;
      text-decoration: none;
      box-shadow: 0 8px 20px -4px rgba(0, 206, 168, 0.4);
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.25s;
    }

    .btn-lux-primary:hover {
      background: var(--brand-teal-dark);
      color: #FFFFFF;
      transform: translateY(-2px);
    }

    /* Luxury Editorial Hero */
    .lux-hero-section {
      background: linear-gradient(180deg, var(--brand-navy-dark) 0%, #121F33 100%);
      color: #FFFFFF;
      padding: 100px 24px 130px;
      position: relative;
      overflow: hidden;
    }

    .lux-hero-glow {
      position: absolute;
      top: -100px;
      left: 50%;
      transform: translateX(-50%);
      width: 850px;
      height: 850px;
      background: radial-gradient(circle, rgba(0, 206, 168, 0.16) 0%, transparent 70%);
      filter: blur(80px);
      pointer-events: none;
    }

    .lux-hero-content {
      max-width: 920px;
      margin: 0 auto;
      text-align: center;
      position: relative;
      z-index: 2;
    }

    .lux-badge-pill {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: 12.5px;
      font-weight: 700;
      color: var(--brand-teal);
      background: rgba(0, 206, 168, 0.12);
      border: 1px solid rgba(0, 206, 168, 0.35);
      padding: 6px 18px;
      border-radius: var(--radius-full);
      margin-bottom: 24px;
    }

    .lux-hero-title {
      font-size: 60px;
      font-weight: 800;
      line-height: 1.12;
      letter-spacing: -1.5px;
      margin-bottom: 24px;
    }

    .lux-hero-title span.teal-word {
      color: var(--brand-teal);
    }

    .lux-hero-desc {
      font-size: 18px;
      color: #CBD5E1;
      line-height: 1.65;
      max-width: 680px;
      margin: 0 auto 38px;
    }

    .lux-hero-buttons {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 16px;
      flex-wrap: wrap;
    }

    /* Metric Counters Ribbon */
    .lux-metric-ribbon {
      max-width: 1180px;
      margin: -60px auto 0;
      background: #FFFFFF;
      border: 1px solid var(--slate-200);
      border-radius: var(--radius-lg);
      box-shadow: 0 20px 50px -10px rgba(10, 19, 32, 0.2);
      padding: 36px 44px;
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 30px;
      position: relative;
      z-index: 10;
    }

    .metric-col {
      text-align: center;
      border-right: 1px solid var(--slate-200);
    }

    .metric-col:last-child {
      border-right: none;
    }

    .metric-huge-num {
      font-size: 38px;
      font-weight: 800;
      color: var(--brand-navy);
      letter-spacing: -0.5px;
      margin-bottom: 4px;
    }

    .metric-huge-num span {
      color: var(--brand-teal);
    }

    .metric-label-text {
      font-size: 13.5px;
      font-weight: 600;
      color: var(--slate-500);
    }

    /* Property Showcase Gallery */
    .lux-gallery-section {
      padding: 110px 24px 90px;
      background: var(--slate-50);
    }

    .lux-section-header {
      text-align: center;
      max-width: 680px;
      margin: 0 auto 56px;
    }

    .lux-section-header h2 {
      font-size: 36px;
      font-weight: 800;
      color: var(--brand-navy);
      margin-bottom: 12px;
    }

    .lux-gallery-grid {
      max-width: 1280px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 28px;
    }

    .property-card-lux {
      background: #FFFFFF;
      border-radius: var(--radius-lg);
      overflow: hidden;
      border: 1px solid var(--slate-200);
      box-shadow: 0 10px 30px rgba(0,0,0,0.05);
      transition: all 0.3s ease;
    }

    .property-card-lux:hover {
      transform: translateY(-8px);
      box-shadow: 0 20px 45px rgba(0,0,0,0.1);
    }

    .property-img-box {
      height: 240px;
      position: relative;
      overflow: hidden;
    }

    .property-img-box img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform 0.5s ease;
    }

    .property-card-lux:hover .property-img-box img {
      transform: scale(1.06);
    }

    .property-verified-badge {
      position: absolute;
      top: 16px;
      right: 16px;
      background: rgba(10, 19, 32, 0.85);
      color: var(--brand-teal);
      font-size: 11.5px;
      font-weight: 700;
      padding: 5px 12px;
      border-radius: var(--radius-full);
      backdrop-filter: blur(8px);
    }

    .property-details-box {
      padding: 24px;
    }

    .property-price {
      font-size: 22px;
      font-weight: 800;
      color: var(--brand-navy);
      margin-bottom: 4px;
    }

    .property-address {
      font-size: 13.5px;
      color: var(--slate-500);
      margin-bottom: 16px;
    }

    .property-perks-row {
      display: flex;
      align-items: center;
      gap: 16px;
      border-top: 1px solid var(--slate-100);
      padding-top: 14px;
      font-size: 12.5px;
      color: var(--slate-600);
      font-weight: 600;
    }

    /* Luxury Protection Calculator */
    .lux-calc-section {
      background: var(--brand-navy-dark);
      color: #FFFFFF;
      padding: 95px 24px;
    }

    .lux-calc-card {
      max-width: 980px;
      margin: 0 auto;
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(255, 255, 255, 0.12);
      border-radius: var(--radius-lg);
      padding: 44px;
      display: grid;
      grid-template-columns: 1.2fr 1fr;
      gap: 40px;
      align-items: center;
    }

    /* Testimonials Section */
    .lux-testimonials-section {
      padding: 100px 24px;
      background: #FFFFFF;
    }

    .testimonial-cards-grid {
      max-width: 1240px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 28px;
    }

    .testi-card-item {
      background: var(--slate-50);
      border: 1px solid var(--slate-200);
      border-radius: var(--radius-lg);
      padding: 34px 28px;
      transition: all 0.25s ease;
    }

    .testi-card-item:hover {
      border-color: var(--brand-teal);
      transform: translateY(-4px);
      box-shadow: 0 10px 30px rgba(0,0,0,0.06);
    }

    .testi-quote-text {
      font-size: 14.5px;
      line-height: 1.65;
      color: var(--slate-700);
      margin-bottom: 20px;
      font-style: italic;
    }

    .testi-author-row {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .testi-avatar {
      width: 44px;
      height: 44px;
      border-radius: 50%;
      background: var(--brand-teal);
      color: var(--brand-navy);
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 800;
      font-size: 15px;
    }

    .testi-name {
      font-size: 14px;
      font-weight: 800;
      color: var(--brand-navy);
    }

    .testi-role {
      font-size: 12px;
      color: var(--slate-400);
    }

    /* Floating Scroll Top */
    .btn-lux-scroll-top {
      position: fixed;
      bottom: 28px;
      right: 28px;
      width: 48px;
      height: 48px;
      border-radius: 50%;
      background: var(--brand-navy-dark);
      color: var(--brand-teal);
      border: 2px solid var(--brand-teal);
      font-size: 18px;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      z-index: 1000;
      box-shadow: 0 8px 24px rgba(0,0,0,0.4);
      opacity: 0;
      visibility: hidden;
      transition: all 0.3s ease;
    }

    .btn-lux-scroll-top.show {
      opacity: 1;
      visibility: visible;
    }

    /* Footer */
    .lux-footer {
      background: #060D17;
      color: #FFFFFF;
      padding: 60px 24px 30px;
    }

    .lux-footer-container {
      max-width: 1240px;
      margin: 0 auto;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 20px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      padding-bottom: 30px;
      margin-bottom: 30px;
    }

    @media (max-width: 960px) {
      .lux-hero-title { font-size: 40px; }
      .lux-metric-ribbon { grid-template-columns: 1fr 1fr; margin-top: 20px; }
      .metric-col { border-right: none; }
      .lux-gallery-grid, .testimonial-cards-grid, .lux-calc-card { grid-template-columns: 1fr; }
      .lux-nav-links { display: none; }
    }
  </style>
</head>
<body>

  <!-- Top Demo Switcher -->
  <aside class="top-demo-switcher">
    <div class="demo-pill">
      <i class="fas fa-gem"></i> Option 2: Luxury Minimalist (AOS Scroll Animations)
    </div>
    <nav class="demo-switcher-nav">
      <a href="demo-home-v1.php" class="demo-switch-btn"><i class="fas fa-bolt"></i> Option 1 (PropTech)</a>
      <a href="demo-home-v2.php" class="demo-switch-btn active"><i class="fas fa-building"></i> Option 2 (Luxury Real Estate)</a>
      <a href="demo-home-v3.php" class="demo-switch-btn"><i class="fas fa-users-cog"></i> Option 3 (Dual Portal Hub)</a>
      <a href="login" class="demo-switch-btn" style="background:var(--brand-teal); color:var(--brand-navy); font-weight:700;"><i class="fas fa-sign-in-alt"></i> Login Page</a>
    </nav>
  </aside>

  <!-- Luxury Nav -->
  <header class="luxury-navbar">
    <div class="lux-nav-container">
      <div class="lux-logo-box">
        <img src="public/images/logo.png" alt="AssuredRent">
      </div>

      <ul class="lux-nav-links">
        <li><a href="#properties">Properties</a></li>
        <li><a href="#metrics">Protection</a></li>
        <li><a href="#calculator">Calculator</a></li>
        <li><a href="#reviews">Testimonials</a></li>
        <li><a href="#contact">Contact</a></li>
      </ul>

      <div style="display:flex; gap:12px;">
        <a href="login" class="btn-lux-primary" style="background:transparent; border:1px solid rgba(255,255,255,0.25); color:#fff;">Sign In</a>
        <a href="demo-auth.php" class="btn-lux-primary">Get Started</a>
      </div>
    </div>
  </header>

  <!-- Hero Section -->
  <section class="lux-hero-section">
    <div class="lux-hero-glow"></div>
    <div class="lux-hero-content" data-aos="fade-up" data-aos-duration="900">
      <div class="lux-badge-pill">
        <i class="fas fa-shield-alt"></i> Elevated Canadian Rental Screening
      </div>

      <h1 class="lux-hero-title">
        The Gold Standard in <br/>
        <span class="teal-word">Tenancy Protection.</span>
      </h1>

      <p class="lux-hero-desc">
        Empowering landlords with guaranteed rent insights and verified LTB histories, while offering top-tier tenants a fast track to premium Canadian homes.
      </p>

      <div class="lux-hero-buttons">
        <a href="demo-auth.php" class="btn-lux-primary" style="padding:15px 32px; font-size:15px;">
          <span>Explore Verified Platform</span>
          <i class="fas fa-arrow-right"></i>
        </a>
        <a href="login" class="btn-lux-primary" style="background:rgba(255,255,255,0.08); color:#fff; border:1px solid rgba(255,255,255,0.2); padding:15px 28px; font-size:15px;">
          <i class="fas fa-lock me-1"></i> Access Portal
        </a>
      </div>
    </div>
  </section>

  <!-- Metric Counters Ribbon -->
  <div id="metrics" class="lux-metric-ribbon" data-aos="fade-up" data-aos-duration="800">
    <div class="metric-col">
      <div class="metric-huge-num">50<span>K+</span></div>
      <div class="metric-label-text">Verified Canadian Tenancies</div>
    </div>
    <div class="metric-col">
      <div class="metric-huge-num">$120<span>M+</span></div>
      <div class="metric-label-text">Rent Payments Protected</div>
    </div>
    <div class="metric-col">
      <div class="metric-huge-num">99.8<span>%</span></div>
      <div class="metric-label-text">On-Time Disbursal Rate</div>
    </div>
    <div class="metric-col">
      <div class="metric-huge-num">100<span>%</span></div>
      <div class="metric-label-text">PIPEDA &amp; LTB Compliant</div>
    </div>
  </div>

  <!-- Featured Verified Properties Gallery -->
  <section id="properties" class="lux-gallery-section">
    <div class="lux-section-header" data-aos="fade-up">
      <h2>Verified Featured Properties</h2>
      <p style="color:var(--slate-500);">Pre-screened homes with verified landlord credentials across Ontario and Canada.</p>
    </div>

    <div class="lux-gallery-grid">
      <!-- Card 1 -->
      <div class="property-card-lux" data-aos="fade-up" data-aos-delay="100">
        <div class="property-img-box">
          <img src="https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?auto=format&fit=crop&w=800&q=80" alt="Luxury Suite Toronto">
          <div class="property-verified-badge"><i class="fas fa-check-circle"></i> Assured Verified</div>
        </div>
        <div class="property-details-box">
          <div class="property-price">$2,850 / mo</div>
          <div class="property-address"><i class="fas fa-map-marker-alt text-teal" style="color:var(--brand-teal);"></i> 180 University Ave, Toronto, ON</div>
          <div class="property-perks-row">
            <span><i class="fas fa-bed me-1"></i> 2 Beds</span>
            <span><i class="fas fa-bath me-1"></i> 2 Baths</span>
            <span><i class="fas fa-vector-square me-1"></i> 950 Sq Ft</span>
          </div>
        </div>
      </div>

      <!-- Card 2 -->
      <div class="property-card-lux" data-aos="fade-up" data-aos-delay="200">
        <div class="property-img-box">
          <img src="https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=800&q=80" alt="Waterfront Penthouse">
          <div class="property-verified-badge"><i class="fas fa-check-circle"></i> Assured Verified</div>
        </div>
        <div class="property-details-box">
          <div class="property-price">$3,400 / mo</div>
          <div class="property-address"><i class="fas fa-map-marker-alt text-teal" style="color:var(--brand-teal);"></i> 65 Queens Quay W, Toronto, ON</div>
          <div class="property-perks-row">
            <span><i class="fas fa-bed me-1"></i> 3 Beds</span>
            <span><i class="fas fa-bath me-1"></i> 2.5 Baths</span>
            <span><i class="fas fa-vector-square me-1"></i> 1,320 Sq Ft</span>
          </div>
        </div>
      </div>

      <!-- Card 3 -->
      <div class="property-card-lux" data-aos="fade-up" data-aos-delay="300">
        <div class="property-img-box">
          <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=800&q=80" alt="Executive Home">
          <div class="property-verified-badge"><i class="fas fa-check-circle"></i> Assured Verified</div>
        </div>
        <div class="property-details-box">
          <div class="property-price">$4,200 / mo</div>
          <div class="property-address"><i class="fas fa-map-marker-alt text-teal" style="color:var(--brand-teal);"></i> 142 Hazelton Ave, Yorkville, ON</div>
          <div class="property-perks-row">
            <span><i class="fas fa-bed me-1"></i> 4 Beds</span>
            <span><i class="fas fa-bath me-1"></i> 3 Baths</span>
            <span><i class="fas fa-vector-square me-1"></i> 2,100 Sq Ft</span>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Luxury Protection Calculator -->
  <section id="calculator" class="lux-calc-section">
    <div class="lux-section-header" data-aos="fade-up">
      <h2 style="color:#FFFFFF;">Portfolio Risk &amp; Rent Estimator</h2>
      <p style="color:#CBD5E1;">Calculate your guaranteed protection against non-payment and tenancy disputes.</p>
    </div>

    <div class="lux-calc-card" data-aos="zoom-in">
      <div>
        <h4 style="font-size:20px; font-weight:800; color:#FFFFFF; margin-bottom:8px;">Portfolio Monthly Volume</h4>
        <p style="font-size:13.5px; color:#94A3B8; margin-bottom:20px;">Move the slider to estimate rent coverage:</p>
        <div style="font-size:24px; font-weight:800; color:var(--brand-teal); margin-bottom:10px;" id="luxRentDisplay">$3,500 / mo</div>
        <input type="range" min="1500" max="15000" step="250" value="3500" style="width:100%; accent-color:var(--brand-teal);" oninput="updateLuxCalc(this.value)">
      </div>
      <div style="background:rgba(255,255,255,0.08); padding:28px; border-radius:18px; text-align:center;">
        <div style="font-size:13px; color:#CBD5E1;">Annual Protected Amount</div>
        <div style="font-size:36px; font-weight:800; color:var(--brand-teal); margin:8px 0;" id="luxAnnualDisplay">$42,000</div>
        <a href="demo-auth.php" class="btn-lux-primary" style="width:100%; justify-content:center;">Activate Protection</a>
      </div>
    </div>
  </section>

  <!-- Customer Reviews -->
  <section id="reviews" class="lux-testimonials-section">
    <div class="lux-section-header" data-aos="fade-up">
      <h2>Trusted by Industry Leaders</h2>
      <p style="color:var(--slate-500);">Hear what property managers and landlords across Canada have to say.</p>
    </div>

    <div class="testimonial-cards-grid">
      <div class="testi-card-item" data-aos="fade-up" data-aos-delay="100">
        <p class="testi-quote-text">
          “AssuredRent has completely eliminated bad debts from our portfolio. The Canada Post address validation and instant LTB verification are unmatched.”
        </p>
        <div class="testi-author-row">
          <div class="testi-avatar">DW</div>
          <div>
            <div class="testi-name">David Wright</div>
            <div class="testi-role">Asset Manager &bull; Toronto, ON</div>
          </div>
        </div>
      </div>

      <div class="testi-card-item" data-aos="fade-up" data-aos-delay="200">
        <p class="testi-quote-text">
          “As a tenant, having a pre-verified AssuredRent profile allowed me to secure my dream downtown apartment within 24 hours without repetitive paperwork.”
        </p>
        <div class="testi-author-row">
          <div class="testi-avatar" style="background:#0F1B2E; color:var(--brand-teal);">EL</div>
          <div>
            <div class="testi-name">Elena Lawson</div>
            <div class="testi-role">Verified Tenant &bull; Ottawa, ON</div>
          </div>
        </div>
      </div>

      <div class="testi-card-item" data-aos="fade-up" data-aos-delay="300">
        <p class="testi-quote-text">
          “The passwordless OTP login and real-time bank verification make the entire experience clean, secure, and stress-free.”
        </p>
        <div class="testi-author-row">
          <div class="testi-avatar">RS</div>
          <div>
            <div class="testi-name">Robert Sterling</div>
            <div class="testi-role">Private Landlord &bull; Mississauga, ON</div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Luxury Contact Us Section -->
  <section id="contact" style="padding: 100px 24px; background: var(--slate-50);">
    <div class="lux-section-header" data-aos="fade-up">
      <h2>Connect with Our Advisory Team</h2>
      <p style="color:var(--slate-500);">Have inquiries regarding portfolio protection or enterprise tenant screening? Contact us directly.</p>
    </div>

    <div style="max-width: 860px; margin: 0 auto; background: #FFFFFF; border: 1px solid var(--slate-200); border-radius: var(--radius-lg); padding: 48px; box-shadow: 0 15px 35px rgba(0,0,0,0.06);" data-aos="fade-up" data-aos-duration="800">
      <form onsubmit="event.preventDefault(); alert('Thank you! Your inquiry has been received by our Canadian advisory desk.');">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
          <div>
            <label style="font-size:13px; font-weight:700; color:var(--brand-navy); margin-bottom:6px; display:block;">Full Name</label>
            <input type="text" placeholder="David Wright" required style="width:100%; height:50px; padding:0 16px; border:1.5px solid var(--slate-200); border-radius:var(--radius-md); font-family:inherit; outline:none; background:var(--slate-50);">
          </div>
          <div>
            <label style="font-size:13px; font-weight:700; color:var(--brand-navy); margin-bottom:6px; display:block;">Email Address</label>
            <input type="email" placeholder="david@example.ca" required style="width:100%; height:50px; padding:0 16px; border:1.5px solid var(--slate-200); border-radius:var(--radius-md); font-family:inherit; outline:none; background:var(--slate-50);">
          </div>
        </div>

        <div style="margin-bottom:20px;">
          <label style="font-size:13px; font-weight:700; color:var(--brand-navy); margin-bottom:6px; display:block;">Inquiry Type</label>
          <select style="width:100%; height:50px; padding:0 16px; border:1.5px solid var(--slate-200); border-radius:var(--radius-md); font-family:inherit; outline:none; background:var(--slate-50); cursor:pointer;">
            <option>Landlord Portfolio Screening (10+ Units)</option>
            <option>Individual Landlord Protection</option>
            <option>Verified Tenant Application Assistance</option>
            <option>Partnership &amp; API Integration</option>
          </select>
        </div>

        <div style="margin-bottom:24px;">
          <label style="font-size:13px; font-weight:700; color:var(--brand-navy); margin-bottom:6px; display:block;">Message</label>
          <textarea rows="4" placeholder="Describe your rental property requirements or questions..." required style="width:100%; padding:14px 16px; border:1.5px solid var(--slate-200); border-radius:var(--radius-md); font-family:inherit; outline:none; background:var(--slate-50); resize:vertical;"></textarea>
        </div>

        <div style="text-align:center;">
          <button type="submit" class="btn-lux-primary" style="padding:14px 36px; font-size:15px; cursor:pointer; border:none;">
            <span>Send Confidential Inquiry</span>
            <i class="fas fa-paper-plane"></i>
          </button>
        </div>
      </form>
    </div>
  </section>

  <!-- Floating Scroll Top -->
  <button id="luxScrollBtn" class="btn-lux-scroll-top" onclick="window.scrollTo({top:0, behavior:'smooth'})" aria-label="Back to Top">
    <i class="fas fa-arrow-up"></i>
  </button>

  <!-- Luxury Footer -->
  <footer class="lux-footer">
    <div class="lux-footer-container">
      <div class="lux-logo-box">
        <img src="public/images/logo.png" alt="AssuredRent">
      </div>

      <div style="font-size:14px; color:#CBD5E1;">
        Rent Smarter. Rent Safer. &bull; Canada's Premier Screening Platform
      </div>

      <div style="display:flex; gap:16px;">
        <a href="login" class="btn-lux-primary" style="font-size:13px; padding:8px 18px;">Login to Portal</a>
      </div>
    </div>

    <div style="max-width:1240px; margin:0 auto; display:flex; justify-content:space-between; font-size:13px; color:var(--slate-400);">
      <div>&copy; <?php echo date('Y'); ?> AssuredRent Inc. All rights reserved.</div>
      <div>PIPEDA &amp; LTB Compliant Screening System</div>
    </div>
  </footer>

  <!-- AOS Scripts -->
  <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
  <script>
    AOS.init({
      duration: 800,
      easing: 'ease-out-cubic',
      once: true,
      offset: 50
    });

    function updateLuxCalc(v) {
      document.getElementById('luxRentDisplay').textContent = `$${parseInt(v).toLocaleString()} / mo`;
      document.getElementById('luxAnnualDisplay').textContent = `$${(parseInt(v) * 12).toLocaleString()}`;
    }

    window.addEventListener('scroll', () => {
      const btn = document.getElementById('luxScrollBtn');
      if (window.scrollY > 400) btn.classList.add('show');
      else btn.classList.remove('show');
    });
  </script>
</body>
</html>
