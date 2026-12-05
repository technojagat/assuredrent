<?php
/**
 * AssuredRent - Homepage Option 1: "Modern PropTech Powerhouse" (Enhanced with Scroll Animations & Extended Content)
 * Features: AOS Scroll Animations, Interactive Rental Protection Calculator, Detailed Screening Breakdown,
 * Canadian City Coverage, Live Autocomplete Widget, Rich FAQ, and High-Converting Contact Lead Section.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AssuredRent - Canada's Smartest Rental Screening & Protection (Option 1)</title>
  <link rel="icon" href="public/images/favicon.png">

  <!-- Google Fonts: Plus Jakarta Sans & Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- FontAwesome & Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  <!-- AOS (Animate On Scroll) Library -->
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

  <style>
    :root {
      --brand-navy: #1C2E4A;
      --brand-navy-dark: #0F1B2E;
      --brand-navy-light: #2A4368;
      
      --brand-teal: #00CEA8;
      --brand-teal-dark: #00B894;
      --brand-teal-light: #E6FAF6;
      --brand-teal-glow: rgba(0, 206, 168, 0.28);

      --slate-50: #F8FAFC;
      --slate-100: #F1F5F9;
      --slate-200: #E2E8F0;
      --slate-300: #CBD5E1;
      --slate-400: #94A3B8;
      --slate-500: #64748B;
      --slate-600: #475569;
      --slate-700: #334155;
      --slate-800: #1E293B;
      --slate-900: #0F172A;

      --radius-sm: 8px;
      --radius-md: 14px;
      --radius-lg: 20px;
      --radius-xl: 28px;
      --radius-full: 9999px;

      --shadow-sm: 0 2px 8px rgba(28, 46, 74, 0.04);
      --shadow-md: 0 10px 30px -4px rgba(28, 46, 74, 0.08);
      --shadow-lg: 0 20px 45px -8px rgba(28, 46, 74, 0.14);
      --shadow-teal: 0 10px 25px -4px rgba(0, 206, 168, 0.4);
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    
    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background: #FFFFFF;
      color: var(--slate-800);
      line-height: 1.6;
      -webkit-font-smoothing: antialiased;
      overflow-x: hidden;
    }

    /* Top Comparison Switcher Bar */
    .top-demo-switcher {
      background: var(--brand-navy-dark);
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

    /* Main Navigation Header */
    .main-navbar {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(16px);
      border-bottom: 1px solid var(--slate-200);
      position: sticky;
      top: 48px;
      z-index: 1000;
      transition: all 0.2s ease;
    }

    .nav-container {
      max-width: 1240px;
      margin: 0 auto;
      padding: 14px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .brand-logo-link img {
      height: 44px;
      width: auto;
      display: block;
    }

    .nav-menu-links {
      display: flex;
      align-items: center;
      gap: 28px;
      list-style: none;
    }

    .nav-menu-links a {
      color: var(--brand-navy);
      font-weight: 600;
      font-size: 14.5px;
      text-decoration: none;
      transition: color 0.2s;
    }

    .nav-menu-links a:hover {
      color: var(--brand-teal-dark);
    }

    .nav-actions {
      display: flex;
      align-items: center;
      gap: 14px;
    }

    .btn-nav-outline {
      color: var(--brand-navy);
      border: 1.5px solid var(--slate-300);
      background: transparent;
      padding: 9px 20px;
      border-radius: var(--radius-md);
      font-size: 14px;
      font-weight: 700;
      text-decoration: none;
      transition: all 0.2s;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .btn-nav-outline:hover {
      border-color: var(--brand-navy);
      background: var(--slate-100);
    }

    .btn-brand-primary {
      background: var(--brand-teal);
      color: var(--brand-navy);
      padding: 10px 22px;
      border-radius: var(--radius-md);
      font-size: 14px;
      font-weight: 800;
      text-decoration: none;
      box-shadow: var(--shadow-teal);
      transition: all 0.25s ease;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      border: none;
      cursor: pointer;
    }

    .btn-brand-primary:hover {
      background: var(--brand-teal-dark);
      color: #FFFFFF;
      transform: translateY(-2px);
      box-shadow: 0 14px 28px -4px rgba(0, 206, 168, 0.5);
    }

    /* Hero Section */
    .hero-section-v1 {
      padding: 70px 24px 80px;
      background: linear-gradient(180deg, #F8FAFC 0%, #FFFFFF 100%);
      position: relative;
      overflow: hidden;
    }

    .hero-container {
      max-width: 1240px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: 1.15fr 1fr;
      gap: 60px;
      align-items: center;
    }

    .hero-badge-tag {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: 12.5px;
      font-weight: 700;
      color: var(--brand-navy);
      background: var(--brand-teal-light);
      border: 1px solid rgba(0, 206, 168, 0.4);
      padding: 6px 14px;
      border-radius: var(--radius-full);
      margin-bottom: 20px;
    }

    .hero-title {
      font-size: 52px;
      font-weight: 800;
      line-height: 1.15;
      color: var(--brand-navy);
      letter-spacing: -1.2px;
      margin-bottom: 20px;
    }

    .hero-title span.text-teal {
      color: var(--brand-teal);
    }

    .hero-subtitle {
      font-size: 17px;
      line-height: 1.65;
      color: var(--slate-600);
      margin-bottom: 34px;
      max-width: 540px;
    }

    .hero-cta-group {
      display: flex;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
      margin-bottom: 38px;
    }

    .hero-trust-metrics {
      display: flex;
      align-items: center;
      gap: 24px;
      padding-top: 24px;
      border-top: 1px solid var(--slate-200);
      flex-wrap: wrap;
    }

    .metric-chip {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 13px;
      font-weight: 600;
      color: var(--slate-600);
    }

    .metric-chip i {
      color: var(--brand-teal);
      font-size: 16px;
    }

    /* Hero Visual Showcase */
    .hero-visual-wrapper {
      position: relative;
    }

    .hero-main-img-card {
      border-radius: var(--radius-xl);
      overflow: hidden;
      box-shadow: var(--shadow-lg);
      border: 1px solid var(--slate-200);
      position: relative;
    }

    .hero-main-img {
      width: 100%;
      height: 480px;
      object-fit: cover;
      display: block;
      transition: transform 0.6s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .hero-main-img-card:hover .hero-main-img {
      transform: scale(1.03);
    }

    /* Floating UI Badges */
    .floating-card {
      position: absolute;
      background: rgba(255, 255, 255, 0.96);
      backdrop-filter: blur(12px);
      border: 1px solid rgba(255, 255, 255, 0.6);
      border-radius: var(--radius-md);
      padding: 14px 18px;
      box-shadow: 0 16px 36px rgba(15, 27, 46, 0.16);
      display: flex;
      align-items: center;
      gap: 12px;
      z-index: 10;
      animation: floatSlow 4s ease-in-out infinite alternate;
    }

    @keyframes floatSlow {
      0% { transform: translateY(0); }
      100% { transform: translateY(-8px); }
    }

    .float-card-1 {
      top: 28px;
      left: -24px;
    }

    .float-card-2 {
      bottom: 32px;
      right: -24px;
      animation-delay: 2s;
    }

    .float-icon-box {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      background: var(--brand-teal-light);
      color: var(--brand-navy);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 16px;
    }

    .float-text h6 {
      font-size: 13.5px;
      font-weight: 800;
      color: var(--brand-navy);
      margin-bottom: 2px;
    }

    .float-text p {
      font-size: 11.5px;
      color: var(--slate-500);
      margin: 0;
    }

    /* Section Styling */
    .section-spacing {
      padding: 95px 24px;
    }

    .section-header {
      text-align: center;
      max-width: 680px;
      margin: 0 auto 56px;
    }

    .section-subtitle-tag {
      font-size: 12.5px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 1px;
      color: var(--brand-teal);
      background: var(--brand-teal-light);
      padding: 5px 14px;
      border-radius: var(--radius-full);
      display: inline-block;
      margin-bottom: 12px;
    }

    .section-heading {
      font-size: 36px;
      font-weight: 800;
      color: var(--brand-navy);
      letter-spacing: -0.6px;
      margin-bottom: 12px;
    }

    .section-desc {
      font-size: 16px;
      color: var(--slate-500);
      line-height: 1.6;
    }

    /* Core Features Grid */
    .features-grid {
      max-width: 1240px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 28px;
    }

    .feature-box-card {
      background: #FFFFFF;
      border: 1px solid var(--slate-200);
      border-radius: var(--radius-lg);
      padding: 36px 30px;
      box-shadow: var(--shadow-sm);
      transition: all 0.3s ease;
      position: relative;
    }

    .feature-box-card:hover {
      border-color: var(--brand-teal);
      transform: translateY(-6px);
      box-shadow: var(--shadow-md);
    }

    .feature-card-icon-wrap {
      width: 52px;
      height: 52px;
      border-radius: var(--radius-md);
      background: var(--brand-teal-light);
      color: var(--brand-navy);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 22px;
      margin-bottom: 22px;
    }

    .feature-box-card h4 {
      font-size: 19px;
      font-weight: 800;
      color: var(--brand-navy);
      margin-bottom: 10px;
    }

    .feature-box-card p {
      font-size: 14px;
      color: var(--slate-500);
      line-height: 1.6;
    }

    /* Interactive Screening Architecture Section */
    .screening-breakdown-section {
      background: var(--slate-50);
      border-top: 1px solid var(--slate-200);
      border-bottom: 1px solid var(--slate-200);
    }

    .screening-grid-4 {
      max-width: 1240px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 24px;
    }

    .screening-pill-card {
      background: #FFFFFF;
      border: 1.5px solid var(--slate-200);
      border-radius: var(--radius-lg);
      padding: 28px 24px;
      transition: all 0.25s ease;
    }

    .screening-pill-card:hover {
      border-color: var(--brand-teal);
      transform: translateY(-4px);
      box-shadow: var(--shadow-md);
    }

    .screening-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 11px;
      font-weight: 700;
      color: var(--brand-teal-dark);
      background: var(--brand-teal-light);
      padding: 3px 10px;
      border-radius: 4px;
      margin-bottom: 16px;
    }

    .screening-pill-card h5 {
      font-size: 17px;
      font-weight: 800;
      color: var(--brand-navy);
      margin-bottom: 8px;
    }

    .screening-pill-card p {
      font-size: 13.5px;
      color: var(--slate-600);
      line-height: 1.5;
    }

    /* Interactive Rental Protection Calculator */
    .calc-container {
      max-width: 960px;
      margin: 0 auto;
      background: #FFFFFF;
      border: 1.5px solid var(--slate-200);
      border-radius: var(--radius-xl);
      box-shadow: var(--shadow-lg);
      padding: 44px;
      display: grid;
      grid-template-columns: 1.2fr 1fr;
      gap: 40px;
      align-items: center;
    }

    .calc-range-wrap {
      margin: 24px 0;
    }

    .calc-slider {
      width: 100%;
      height: 8px;
      border-radius: 4px;
      background: var(--slate-200);
      outline: none;
      accent-color: var(--brand-teal);
      cursor: pointer;
    }

    .calc-result-box {
      background: linear-gradient(145deg, var(--brand-navy-dark) 0%, var(--brand-navy) 100%);
      color: #FFFFFF;
      padding: 32px 28px;
      border-radius: var(--radius-lg);
      text-align: center;
    }

    .calc-big-num {
      font-size: 38px;
      font-weight: 800;
      color: var(--brand-teal);
      margin: 8px 0;
    }

    /* Canadian Cities Coverage */
    .city-badges-wrap {
      max-width: 1100px;
      margin: 0 auto;
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 12px;
    }

    .city-badge-item {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: #FFFFFF;
      border: 1.5px solid var(--slate-200);
      padding: 10px 20px;
      border-radius: var(--radius-full);
      font-size: 14px;
      font-weight: 700;
      color: var(--brand-navy);
      transition: all 0.2s;
    }

    .city-badge-item:hover {
      border-color: var(--brand-teal);
      background: var(--brand-teal-light);
      transform: translateY(-2px);
    }

    /* How It Works Stepper */
    .how-it-works-section {
      background: var(--brand-navy-dark);
      color: #FFFFFF;
      position: relative;
    }

    .how-it-works-section .section-heading { color: #FFFFFF; }
    .how-it-works-section .section-desc { color: var(--slate-400); }

    .stepper-grid {
      max-width: 1240px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 32px;
      position: relative;
    }

    .step-card {
      background: rgba(255, 255, 255, 0.04);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: var(--radius-lg);
      padding: 36px 28px;
      backdrop-filter: blur(10px);
      transition: all 0.25s ease;
    }

    .step-card:hover {
      background: rgba(255, 255, 255, 0.08);
      border-color: var(--brand-teal);
      transform: translateY(-4px);
    }

    .step-number-badge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 42px;
      height: 42px;
      border-radius: 12px;
      background: var(--brand-teal);
      color: var(--brand-navy-dark);
      font-size: 18px;
      font-weight: 800;
      margin-bottom: 20px;
    }

    .step-card h4 {
      font-size: 19px;
      font-weight: 700;
      color: #FFFFFF;
      margin-bottom: 10px;
    }

    .step-card p {
      font-size: 14px;
      color: #CBD5E1;
      line-height: 1.6;
    }

    /* FAQ Section */
    .faq-accordion-box {
      max-width: 840px;
      margin: 0 auto;
      display: flex;
      flex-direction: column;
      gap: 14px;
    }

    .faq-item-card {
      background: #FFFFFF;
      border: 1px solid var(--slate-200);
      border-radius: var(--radius-md);
      overflow: hidden;
      transition: all 0.2s;
    }

    .faq-question-btn {
      width: 100%;
      padding: 20px 24px;
      background: transparent;
      border: none;
      text-align: left;
      font-family: inherit;
      font-size: 16px;
      font-weight: 700;
      color: var(--brand-navy);
      display: flex;
      align-items: center;
      justify-content: space-between;
      cursor: pointer;
    }

    .faq-question-btn i {
      color: var(--brand-teal);
      transition: transform 0.2s;
    }

    .faq-answer-body {
      padding: 0 24px 20px;
      font-size: 14.5px;
      color: var(--slate-600);
      line-height: 1.6;
      display: none;
    }

    .faq-item-card.open .faq-answer-body {
      display: block;
    }

    .faq-item-card.open .faq-question-btn i {
      transform: rotate(180deg);
    }

    /* Contact Section */
    .contact-wrapper {
      max-width: 900px;
      margin: 0 auto;
      background: #FFFFFF;
      border: 1px solid var(--slate-200);
      border-radius: var(--radius-xl);
      box-shadow: var(--shadow-md);
      padding: 48px;
    }

    .contact-form-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
    }

    .contact-field-full {
      grid-column: span 2;
    }

    .contact-input {
      width: 100%;
      height: 48px;
      padding: 0 16px;
      font-family: inherit;
      font-size: 14.5px;
      background: var(--slate-50);
      border: 1.5px solid var(--slate-200);
      border-radius: var(--radius-md);
      outline: none;
      transition: all 0.2s;
    }

    .contact-input:focus {
      background: #FFFFFF;
      border-color: var(--brand-teal);
      box-shadow: 0 0 0 4px var(--brand-teal-glow);
    }

    textarea.contact-input {
      height: 130px;
      padding: 14px 16px;
      resize: vertical;
    }

    /* Floating Scroll-to-Top Action */
    .btn-scroll-top {
      position: fixed;
      bottom: 28px;
      right: 28px;
      width: 48px;
      height: 48px;
      border-radius: 50%;
      background: var(--brand-navy);
      color: var(--brand-teal);
      border: 2px solid var(--brand-teal);
      font-size: 18px;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      z-index: 1000;
      box-shadow: 0 8px 24px rgba(0,0,0,0.3);
      opacity: 0;
      visibility: hidden;
      transition: all 0.3s ease;
    }

    .btn-scroll-top.show {
      opacity: 1;
      visibility: visible;
    }

    .btn-scroll-top:hover {
      background: var(--brand-teal);
      color: var(--brand-navy);
      transform: translateY(-4px);
    }

    /* Footer */
    .main-footer {
      background: var(--brand-navy);
      color: #FFFFFF;
      padding: 60px 24px 30px;
    }

    .footer-container {
      max-width: 1240px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: 1.5fr 1fr 1fr 1fr;
      gap: 40px;
      margin-bottom: 50px;
    }

    .footer-col h5 {
      font-size: 15px;
      font-weight: 700;
      color: #FFFFFF;
      margin-bottom: 18px;
    }

    .footer-links-list {
      list-style: none;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }

    .footer-links-list a {
      color: #CBD5E1;
      font-size: 13.5px;
      text-decoration: none;
      transition: color 0.2s;
    }

    .footer-links-list a:hover {
      color: var(--brand-teal);
    }

    .footer-bottom-bar {
      max-width: 1240px;
      margin: 0 auto;
      padding-top: 24px;
      border-top: 1px solid rgba(255, 255, 255, 0.12);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 16px;
      font-size: 13px;
      color: var(--slate-400);
    }

    /* Responsive */
    @media (max-width: 960px) {
      .hero-container { grid-template-columns: 1fr; gap: 40px; }
      .features-grid, .stepper-grid, .screening-grid-4, .calc-container { grid-template-columns: 1fr; }
      .footer-container { grid-template-columns: 1fr 1fr; }
      .float-card-1, .float-card-2 { position: static; margin-bottom: 12px; }
      .hero-title { font-size: 38px; }
      .nav-menu-links { display: none; }
    }

    @media (max-width: 600px) {
      .contact-form-grid { grid-template-columns: 1fr; }
      .contact-field-full { grid-column: span 1; }
      .contact-wrapper { padding: 28px 20px; }
      .footer-container { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

  <!-- Top Demo Switcher Header -->
  <aside class="top-demo-switcher">
    <div class="demo-pill">
      <i class="fas fa-layer-group"></i> Option 1: Modern PropTech Powerhouse (AOS Animations)
    </div>
    <nav class="demo-switcher-nav">
      <a href="demo-home-v1.php" class="demo-switch-btn active"><i class="fas fa-bolt"></i> Option 1 (PropTech)</a>
      <a href="demo-home-v2.php" class="demo-switch-btn"><i class="fas fa-building"></i> Option 2 (Luxury Real Estate)</a>
      <a href="demo-home-v3.php" class="demo-switch-btn"><i class="fas fa-users-cog"></i> Option 3 (Dual Portal Hub)</a>
      <a href="login" class="demo-switch-btn" style="background:var(--brand-teal); color:var(--brand-navy); font-weight:700;"><i class="fas fa-sign-in-alt"></i> Login Page</a>
    </nav>
  </aside>

  <!-- Navbar -->
  <header class="main-navbar">
    <div class="nav-container">
      <a href="#home" class="brand-logo-link">
        <img src="public/images/logo.png" alt="AssuredRent">
      </a>

      <ul class="nav-menu-links">
        <li><a href="#about">About</a></li>
        <li><a href="#features">Features</a></li>
        <li><a href="#screening">Screening</a></li>
        <li><a href="#calculator">Calculator</a></li>
        <li><a href="#how">How It Works</a></li>
        <li><a href="#faq">FAQ</a></li>
        <li><a href="#contact">Contact</a></li>
      </ul>

      <div class="nav-actions">
        <a href="login" class="btn-nav-outline">Log In</a>
        <a href="demo-auth.php" class="btn-brand-primary">Get Started <i class="fas fa-arrow-right"></i></a>
      </div>
    </div>
  </header>

  <!-- Hero Section -->
  <section id="home" class="hero-section-v1">
    <div class="hero-container">
      <div data-aos="fade-up" data-aos-duration="900">
        <div class="hero-badge-tag">
          <i class="fas fa-shield-check" style="color:var(--brand-teal);"></i> Canada’s Trusted Rental Screening Platform
        </div>
        
        <h1 class="hero-title">
          Rent <span class="text-teal">Smarter.</span><br/>
          Rent <span class="text-teal">Safer.</span>
        </h1>

        <p class="hero-subtitle">
          Eliminate rental fraud and payment uncertainty. AssuredRent delivers instant Canadian tenancy verification, automated LTB records checks, and bank-grade income verification.
        </p>

        <div class="hero-cta-group">
          <a href="demo-auth.php" class="btn-brand-primary" style="padding:14px 28px; font-size:15px;">
            <span>Start Free Verification</span>
            <i class="fas fa-arrow-right"></i>
          </a>
          <a href="#how" class="btn-nav-outline" style="padding:14px 24px; font-size:15px;">
            <i class="fas fa-play-circle me-1"></i> How It Works
          </a>
        </div>

        <div class="hero-trust-metrics">
          <div class="metric-chip"><i class="fas fa-check-circle"></i> 50k+ Tenancies Screened</div>
          <div class="metric-chip"><i class="fas fa-lock"></i> 100% PIPEDA Compliant</div>
          <div class="metric-chip"><i class="fas fa-map-marker-alt"></i> Canada Post Verified</div>
        </div>
      </div>

      <!-- Hero Visual -->
      <div class="hero-visual-wrapper" data-aos="fade-left" data-aos-duration="1000" data-aos-delay="200">
        <div class="hero-main-img-card">
          <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1200&q=80" alt="Modern Canadian Home" class="hero-main-img">
        </div>

        <div class="floating-card float-card-1">
          <div class="float-icon-box"><i class="fas fa-user-check"></i></div>
          <div class="float-text">
            <h6>Tenant Verified</h6>
            <p>LTB &amp; Credit Check Passed</p>
          </div>
        </div>

        <div class="floating-card float-card-2">
          <div class="float-icon-box" style="background:#E0F2FE; color:#0369A1;"><i class="fas fa-file-invoice-dollar"></i></div>
          <div class="float-text">
            <h6>Assured Rent Payment</h6>
            <p>Guaranteed Monthly Disbursal</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Core Features Grid -->
  <section id="features" class="section-spacing">
    <div class="section-header" data-aos="fade-up">
      <span class="section-subtitle-tag">Everything You Need</span>
      <h2 class="section-heading">Built for Canadian Landlords &amp; Tenants</h2>
      <p class="section-desc">Streamlining the rental experience with certified data, transparent verification, and lawful compliance.</p>
    </div>

    <div class="features-grid">
      <div class="feature-box-card" data-aos="fade-up" data-aos-delay="100">
        <div class="feature-card-icon-wrap"><i class="fas fa-bolt"></i></div>
        <h4>Instant Passwordless OTP</h4>
        <p>Log in securely with automated one-time access codes sent directly to verified email addresses.</p>
      </div>

      <div class="feature-box-card" data-aos="fade-up" data-aos-delay="200">
        <div class="feature-card-icon-wrap"><i class="fas fa-map-marked-alt"></i></div>
        <h4>Canada Post Address Validation</h4>
        <p>Integrated real-time address autocomplete ensures 100% postal accuracy and dispute prevention.</p>
      </div>

      <div class="feature-box-card" data-aos="fade-up" data-aos-delay="300">
        <div class="feature-card-icon-wrap"><i class="fas fa-balance-scale"></i></div>
        <h4>LTB &amp; PIPEDA Compliance</h4>
        <p>Lawful access to public tenancy records adhering to all federal and provincial privacy legislation.</p>
      </div>
    </div>
  </section>

  <!-- Deep Screening Breakdown Section -->
  <section id="screening" class="section-spacing screening-breakdown-section">
    <div class="section-header" data-aos="fade-up">
      <span class="section-subtitle-tag">4-Layer Protection</span>
      <h2 class="section-heading">Comprehensive Tenancy Intelligence</h2>
      <p class="section-desc">We leave no blind spots in rental screening, ensuring maximum protection for your properties.</p>
    </div>

    <div class="screening-grid-4">
      <div class="screening-pill-card" data-aos="zoom-in" data-aos-delay="100">
        <span class="screening-badge"><i class="fas fa-gavel"></i> Legal Records</span>
        <h5>LTB Dispute Check</h5>
        <p>Cross-references Canadian Landlord and Tenant Board records to detect unresolved eviction orders or rent arrears.</p>
      </div>

      <div class="screening-pill-card" data-aos="zoom-in" data-aos-delay="200">
        <span class="screening-badge"><i class="fas fa-university"></i> Open Banking</span>
        <h5>Direct Income Verify</h5>
        <p>Connects directly with major Canadian financial institutions to authenticate steady employment cashflows.</p>
      </div>

      <div class="screening-pill-card" data-aos="zoom-in" data-aos-delay="300">
        <span class="screening-badge"><i class="fas fa-id-card"></i> KYC Security</span>
        <h5>Government ID Auth</h5>
        <p>Instant biometric facial verification matching official Canadian Driver’s Licenses or Passports.</p>
      </div>

      <div class="screening-pill-card" data-aos="zoom-in" data-aos-delay="400">
        <span class="screening-badge"><i class="fas fa-chart-line"></i> Credit Health</span>
        <h5>Credit &amp; Debt History</h5>
        <p>Comprehensive Canadian credit score, debt-to-income ratio, and delinquency trajectory analysis.</p>
      </div>
    </div>
  </section>

  <!-- Interactive Rental Protection Calculator -->
  <section id="calculator" class="section-spacing">
    <div class="section-header" data-aos="fade-up">
      <span class="section-subtitle-tag">ROI &amp; Protection</span>
      <h2 class="section-heading">Calculate Your Rental Safety</h2>
      <p class="section-desc">See how much risk and potential rent default costs you eliminate with AssuredRent.</p>
    </div>

    <div class="calc-container" data-aos="fade-up" data-aos-duration="800">
      <div>
        <h4 style="font-size:20px; font-weight:800; color:var(--brand-navy); margin-bottom:8px;">Monthly Rental Rate</h4>
        <p style="font-size:13.5px; color:var(--slate-500);">Adjust the slider below to match your property's monthly rent:</p>
        
        <div class="calc-range-wrap">
          <div style="display:flex; justify-content:space-between; font-weight:800; color:var(--brand-navy); font-size:18px; margin-bottom:8px;">
            <span>$1,000</span>
            <span id="displayRentVal" style="color:var(--brand-teal); font-size:24px;">$2,800 / mo</span>
            <span>$8,000</span>
          </div>
          <input type="range" class="calc-slider" id="rentSlider" min="1000" max="8000" step="100" value="2800" oninput="updateCalculator(this.value)">
        </div>

        <div style="font-size:13px; color:var(--slate-600); line-height:1.5;">
          <i class="fas fa-check-circle text-teal" style="color:var(--brand-teal);"></i> Protects against typical 4–8 month LTB hearing delay losses ($11,200 – $22,400).
        </div>
      </div>

      <div class="calc-result-box">
        <div style="font-size:13px; text-transform:uppercase; letter-spacing:1px; color:#CBD5E1; font-weight:700;">Protected Annual Rent</div>
        <div class="calc-big-num" id="annualProtectedRent">$33,600</div>
        <div style="font-size:12.5px; color:#94A3B8; margin-bottom:16px;">100% Guaranteed On-Time Disbursal Guarantee</div>
        <a href="demo-auth.php" class="btn-brand-primary" style="width:100%;">Protect This Property</a>
      </div>
    </div>
  </section>

  <!-- Canadian Cities Coverage -->
  <section class="section-spacing" style="background:#F8FAFC; padding-top:60px; padding-bottom:60px;">
    <div class="section-header" data-aos="fade-up" style="margin-bottom:30px;">
      <span class="section-subtitle-tag">Nationwide Coverage</span>
      <h2 class="section-heading" style="font-size:28px;">Serving Major Canadian Metros</h2>
    </div>

    <div class="city-badges-wrap" data-aos="fade-up" data-aos-delay="100">
      <div class="city-badge-item"><i class="fas fa-map-pin text-teal" style="color:var(--brand-teal);"></i> Greater Toronto Area (GTA)</div>
      <div class="city-badge-item"><i class="fas fa-map-pin text-teal" style="color:var(--brand-teal);"></i> Ottawa-Gatineau</div>
      <div class="city-badge-item"><i class="fas fa-map-pin text-teal" style="color:var(--brand-teal);"></i> Mississauga &amp; Brampton</div>
      <div class="city-badge-item"><i class="fas fa-map-pin text-teal" style="color:var(--brand-teal);"></i> Hamilton &amp; Niagara</div>
      <div class="city-badge-item"><i class="fas fa-map-pin text-teal" style="color:var(--brand-teal);"></i> Metro Vancouver</div>
      <div class="city-badge-item"><i class="fas fa-map-pin text-teal" style="color:var(--brand-teal);"></i> Calgary &amp; Edmonton</div>
    </div>
  </section>

  <!-- How It Works Stepper -->
  <section id="how" class="section-spacing how-it-works-section">
    <div class="section-header" data-aos="fade-up">
      <span class="section-subtitle-tag" style="background:rgba(0,206,168,0.15);">Step-by-Step</span>
      <h2 class="section-heading">How AssuredRent Works</h2>
      <p class="section-desc">Three simple steps to secure, seamless residential leasing.</p>
    </div>

    <div class="stepper-grid">
      <div class="step-card" data-aos="fade-up" data-aos-delay="100">
        <div class="step-number-badge">1</div>
        <h4>Create Your Profile</h4>
        <p>Register as a Landlord or Tenant with verified Canadian mobile and email contact records.</p>
      </div>

      <div class="step-card" data-aos="fade-up" data-aos-delay="200">
        <div class="step-number-badge">2</div>
        <h4>Instant Screening &amp; KYC</h4>
        <p>Verify tenant employment, income, and Landlord and Tenant Board histories within minutes.</p>
      </div>

      <div class="step-card" data-aos="fade-up" data-aos-delay="300">
        <div class="step-number-badge">3</div>
        <h4>Enjoy Assured Tenancy</h4>
        <p>Manage lease agreements, monitor verified payments, and maintain complete tenancy peace of mind.</p>
      </div>
    </div>
  </section>

  <!-- FAQ Section -->
  <section id="faq" class="section-spacing" style="background:#F8FAFC;">
    <div class="section-header" data-aos="fade-up">
      <span class="section-subtitle-tag">Got Questions?</span>
      <h2 class="section-heading">Frequently Asked Questions</h2>
      <p class="section-desc">Everything you need to know about our Canadian rental screening platform.</p>
    </div>

    <div class="faq-accordion-box" data-aos="fade-up" data-aos-delay="100">
      <div class="faq-item-card open">
        <button class="faq-question-btn" onclick="toggleFaq(this)">
          <span>How does AssuredRent verify tenant records?</span>
          <i class="fas fa-chevron-down"></i>
        </button>
        <div class="faq-answer-body">
          We perform comprehensive background checks including Canadian credit data, verified income assessments, and lawful Landlord and Tenant Board (LTB) public dispute records.
        </div>
      </div>

      <div class="faq-item-card">
        <button class="faq-question-btn" onclick="toggleFaq(this)">
          <span>Is there any upfront listing fee for landlords?</span>
          <i class="fas fa-chevron-down"></i>
        </button>
        <div class="faq-answer-body">
          Property listing is completely free. Verification fees or background check assessments are paid only when screening prospective applicants.
        </div>
      </div>

      <div class="faq-item-card">
        <button class="faq-question-btn" onclick="toggleFaq(this)">
          <span>How does the Canada Post address lookup work?</span>
          <i class="fas fa-chevron-down"></i>
        </button>
        <div class="faq-answer-body">
          Our system is connected directly to Canada Post autocomplete APIs to auto-fill verified street numbers, unit details, postal codes, and provincial jurisdictions in real time.
        </div>
      </div>

      <div class="faq-item-card">
        <button class="faq-question-btn" onclick="toggleFaq(this)">
          <span>Is the screening process compliant with Canadian privacy laws (PIPEDA)?</span>
          <i class="fas fa-chevron-down"></i>
        </button>
        <div class="faq-answer-body">
          Yes, 100%. AssuredRent complies strictly with PIPEDA (Personal Information Protection and Electronic Documents Act) and Canadian provincial privacy regulations. Data is encrypted with 256-bit SSL protocols.
        </div>
      </div>
    </div>
  </section>

  <!-- Contact Us Section -->
  <section id="contact" class="section-spacing">
    <div class="section-header" data-aos="fade-up">
      <span class="section-subtitle-tag">Get in Touch</span>
      <h2 class="section-heading">Contact Our Canadian Team</h2>
      <p class="section-desc">Have questions about screening or enterprise landlord accounts? We’re here to help.</p>
    </div>

    <div class="contact-wrapper" data-aos="fade-up" data-aos-duration="800">
      <form onsubmit="event.preventDefault(); alert('Thank you! Your message has been sent to our team.');">
        <div class="contact-form-grid">
          <div>
            <label style="font-size:13px; font-weight:700; color:var(--brand-navy); margin-bottom:6px; display:block;">Your Name</label>
            <input type="text" class="contact-input" placeholder="Sarah Jenkins" required>
          </div>
          <div>
            <label style="font-size:13px; font-weight:700; color:var(--brand-navy); margin-bottom:6px; display:block;">Your Email</label>
            <input type="email" class="contact-input" placeholder="sarah@example.ca" required>
          </div>
          <div class="contact-field-full">
            <label style="font-size:13px; font-weight:700; color:var(--brand-navy); margin-bottom:6px; display:block;">Message</label>
            <textarea class="contact-input" placeholder="Tell us how we can assist you with your rental management..." required></textarea>
          </div>
          <div class="contact-field-full" style="text-align:center; margin-top:8px;">
            <button type="submit" class="btn-brand-primary" style="padding:14px 36px;">
              <span>Send Message</span>
              <i class="fas fa-paper-plane"></i>
            </button>
          </div>
        </div>
      </form>
    </div>
  </section>

  <!-- Floating Back to Top Button -->
  <button id="scrollTopBtn" class="btn-scroll-top" onclick="window.scrollTo({top:0, behavior:'smooth'})" aria-label="Back to Top">
    <i class="fas fa-arrow-up"></i>
  </button>

  <!-- Footer -->
  <footer class="main-footer">
    <div class="footer-container">
      <div>
        <img src="public/images/logo.png" alt="AssuredRent" style="max-width:200px; margin-bottom:16px; background:#fff; padding:6px 12px; border-radius:10px;">
        <p style="font-size:13.5px; color:#CBD5E1; line-height:1.6;">
          Canada’s high-trust residential screening platform. Rent Smarter. Rent Safer.
        </p>
      </div>

      <div class="footer-col">
        <h5>Platform</h5>
        <ul class="footer-links-list">
          <li><a href="#about">About Us</a></li>
          <li><a href="#features">Features</a></li>
          <li><a href="#screening">Screening Architecture</a></li>
          <li><a href="#calculator">Risk Calculator</a></li>
          <li><a href="login">Portal Login</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h5>Legal &amp; Privacy</h5>
        <ul class="footer-links-list">
          <li><a href="demo-auth.php">PIPEDA Compliance</a></li>
          <li><a href="demo-auth.php">Terms of Service</a></li>
          <li><a href="demo-auth.php">Privacy Guidelines</a></li>
          <li><a href="demo-auth.php">LTB Data Policy</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h5>Connect</h5>
        <ul class="footer-links-list">
          <li><a href="#contact"><i class="fas fa-envelope me-1"></i> support@assuredrent.ca</a></li>
          <li><a href="#contact"><i class="fas fa-phone me-1"></i> 1-800-ASSURED</a></li>
          <li><a href="#contact"><i class="fas fa-map-pin me-1"></i> Toronto, ON, Canada</a></li>
        </ul>
      </div>
    </div>

    <div class="footer-bottom-bar">
      <div>&copy; <?php echo date('Y'); ?> AssuredRent Inc. All rights reserved.</div>
      <div style="display:flex; gap:16px;">
        <a href="demo-auth.php" style="color:inherit; text-decoration:none;">Terms &amp; Conditions</a>
        <span>&bull;</span>
        <a href="demo-auth.php" style="color:inherit; text-decoration:none;">Privacy Policy</a>
      </div>
    </div>
  </footer>

  <!-- AOS Scripts & Interactive Handlers -->
  <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
  <script>
    AOS.init({
      duration: 800,
      easing: 'ease-out-cubic',
      once: true,
      offset: 60
    });

    function toggleFaq(btn) {
      const card = btn.parentElement;
      card.classList.toggle('open');
    }

    function updateCalculator(val) {
      document.getElementById('displayRentVal').textContent = `$${parseInt(val).toLocaleString()} / mo`;
      const annual = parseInt(val) * 12;
      document.getElementById('annualProtectedRent').textContent = `$${annual.toLocaleString()}`;
    }

    window.addEventListener('scroll', () => {
      const btn = document.getElementById('scrollTopBtn');
      if (window.scrollY > 400) btn.classList.add('show');
      else btn.classList.remove('show');
    });
  </script>
</body>
</html>
