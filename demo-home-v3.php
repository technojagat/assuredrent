<?php
/**
 * AssuredRent - Homepage Option 3: "Dual-Audience Interactive Portal Hub" (Enhanced with Scroll Animations & Content)
 * Features: AOS Scroll Animations, Dynamic Mode Switcher (Landlord vs Tenant Mode),
 * Live Canada Post Autocomplete Tester, Traditional vs AssuredRent Comparison Matrix, Dual Workflow Timelines.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AssuredRent - Dual Portal Hub (Option 3)</title>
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
      --brand-navy-dark: #0D1829;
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
      --slate-900: #0F172A;

      --radius-sm: 8px;
      --radius-md: 14px;
      --radius-lg: 22px;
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

    /* Top Switcher Bar */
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

    /* Navbar */
    .hub-navbar {
      background: #FFFFFF;
      border-bottom: 1px solid var(--slate-200);
      position: sticky;
      top: 48px;
      z-index: 1000;
    }

    .hub-nav-wrap {
      max-width: 1240px;
      margin: 0 auto;
      padding: 14px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .hub-nav-wrap img {
      height: 42px;
      width: auto;
      display: block;
    }

    .hub-nav-links {
      display: flex;
      align-items: center;
      gap: 28px;
      list-style: none;
    }

    .hub-nav-links a {
      color: var(--brand-navy);
      font-weight: 600;
      font-size: 14px;
      text-decoration: none;
      transition: color 0.2s;
    }

    .hub-nav-links a:hover {
      color: var(--brand-teal);
    }

    /* Dynamic Dual Audience Hero */
    .hub-hero-section {
      padding: 70px 24px 85px;
      background: linear-gradient(180deg, #F8FAFC 0%, #EEF4F8 100%);
      text-align: center;
      position: relative;
    }

    .hub-hero-container {
      max-width: 920px;
      margin: 0 auto;
    }

    /* Interactive Dual Mode Toggle Pill */
    .audience-toggle-bar {
      display: inline-flex;
      background: #FFFFFF;
      border: 2px solid var(--slate-200);
      border-radius: var(--radius-full);
      padding: 5px;
      box-shadow: 0 4px 18px rgba(28, 46, 74, 0.08);
      margin-bottom: 30px;
    }

    .audience-toggle-btn {
      padding: 10px 26px;
      border-radius: var(--radius-full);
      border: none;
      font-family: inherit;
      font-size: 14px;
      font-weight: 700;
      color: var(--slate-600);
      background: transparent;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.25s ease;
    }

    .audience-toggle-btn.active {
      background: var(--brand-navy);
      color: #FFFFFF;
      box-shadow: 0 4px 12px rgba(28, 46, 74, 0.25);
    }

    .audience-toggle-btn.active.tenant-mode {
      background: var(--brand-teal);
      color: var(--brand-navy-dark);
    }

    .hub-hero-title {
      font-size: 52px;
      font-weight: 800;
      line-height: 1.15;
      color: var(--brand-navy);
      letter-spacing: -1.2px;
      margin-bottom: 20px;
    }

    .hub-hero-title span.highlight-text {
      color: var(--brand-teal);
    }

    .hub-hero-desc {
      font-size: 17px;
      color: var(--slate-600);
      line-height: 1.65;
      max-width: 680px;
      margin: 0 auto 34px;
    }

    /* Interactive Live Address Lookup Tool Box */
    .live-lookup-tool-card {
      max-width: 780px;
      margin: 0 auto;
      background: #FFFFFF;
      border: 1px solid var(--slate-200);
      border-radius: var(--radius-lg);
      box-shadow: 0 20px 45px -10px rgba(28, 46, 74, 0.12);
      padding: 24px;
      text-align: left;
    }

    .lookup-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 14px;
    }

    .lookup-card-header h5 {
      font-size: 14px;
      font-weight: 800;
      color: var(--brand-navy);
    }

    .lookup-input-group {
      position: relative;
      display: flex;
      gap: 10px;
    }

    .lookup-input-group input {
      flex: 1;
      height: 50px;
      padding: 0 16px 0 44px;
      font-family: inherit;
      font-size: 14.5px;
      background: var(--slate-50);
      border: 1.5px solid var(--slate-200);
      border-radius: var(--radius-md);
      outline: none;
    }

    .lookup-input-group input:focus {
      border-color: var(--brand-teal);
      background: #FFFFFF;
      box-shadow: 0 0 0 4px var(--brand-teal-glow);
    }

    .lookup-input-group i.lookup-icon {
      position: absolute;
      left: 16px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--slate-400);
      font-size: 16px;
    }

    .btn-lookup-test {
      height: 50px;
      padding: 0 24px;
      background: var(--brand-teal);
      color: var(--brand-navy);
      border: none;
      border-radius: var(--radius-md);
      font-family: inherit;
      font-size: 14.5px;
      font-weight: 800;
      cursor: pointer;
      white-space: nowrap;
    }

    /* Comparison Matrix */
    .comparison-section {
      padding: 95px 24px;
      background: #FFFFFF;
    }

    .comparison-table-wrap {
      max-width: 980px;
      margin: 40px auto 0;
      border: 1px solid var(--slate-200);
      border-radius: var(--radius-lg);
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(0,0,0,0.04);
    }

    .comp-table {
      width: 100%;
      border-collapse: collapse;
      text-align: left;
    }

    .comp-table th {
      padding: 18px 24px;
      background: var(--slate-50);
      font-size: 15px;
      font-weight: 800;
      color: var(--brand-navy);
      border-bottom: 1px solid var(--slate-200);
    }

    .comp-table th.highlight-col {
      background: var(--brand-teal-light);
      color: var(--brand-navy);
      border-left: 2px solid var(--brand-teal);
      border-right: 2px solid var(--brand-teal);
    }

    .comp-table td {
      padding: 16px 24px;
      border-bottom: 1px solid var(--slate-100);
      font-size: 14px;
      color: var(--slate-700);
    }

    .comp-table td.highlight-col {
      background: rgba(0, 206, 168, 0.04);
      border-left: 2px solid var(--brand-teal);
      border-right: 2px solid var(--brand-teal);
      font-weight: 700;
      color: var(--brand-navy);
    }

    .comp-table tr:last-child td {
      border-bottom: none;
    }

    /* Dual Workflows Timeline */
    .dual-timeline-section {
      padding: 95px 24px;
      background: var(--slate-50);
    }

    .timeline-grid {
      max-width: 1200px;
      margin: 40px auto 0;
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 36px;
    }

    .timeline-column-card {
      background: #FFFFFF;
      border: 1.5px solid var(--slate-200);
      border-radius: var(--radius-lg);
      padding: 36px 30px;
    }

    .timeline-step-row {
      display: flex;
      align-items: flex-start;
      gap: 16px;
      margin-bottom: 24px;
    }

    .timeline-step-icon {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: var(--brand-teal-light);
      color: var(--brand-navy);
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 800;
      font-size: 15px;
      flex-shrink: 0;
    }

    /* Scroll Top Button */
    .btn-hub-scroll-top {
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

    .btn-hub-scroll-top.show {
      opacity: 1;
      visibility: visible;
    }

    /* Footer */
    .hub-footer {
      background: var(--brand-navy);
      color: #FFFFFF;
      padding: 60px 24px 30px;
    }

    .hub-footer-container {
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

    @media (max-width: 768px) {
      .hub-hero-title { font-size: 36px; }
      .lookup-input-group { flex-direction: column; }
      .btn-lookup-test { width: 100%; }
      .timeline-grid { grid-template-columns: 1fr; }
      .hub-nav-links { display: none; }
    }
  </style>
</head>
<body>

  <!-- Top Demo Switcher -->
  <aside class="top-demo-switcher">
    <div class="demo-pill">
      <i class="fas fa-users-cog"></i> Option 3: Dual-Audience Interactive Portal (AOS Animations)
    </div>
    <nav class="demo-switcher-nav">
      <a href="demo-home-v1.php" class="demo-switch-btn"><i class="fas fa-bolt"></i> Option 1 (PropTech)</a>
      <a href="demo-home-v2.php" class="demo-switch-btn"><i class="fas fa-building"></i> Option 2 (Luxury Real Estate)</a>
      <a href="demo-home-v3.php" class="demo-switch-btn active"><i class="fas fa-users-cog"></i> Option 3 (Dual Portal Hub)</a>
      <a href="login" class="demo-switch-btn" style="background:var(--brand-teal); color:var(--brand-navy); font-weight:700;"><i class="fas fa-sign-in-alt"></i> Login Page</a>
    </nav>
  </aside>

  <!-- Navbar -->
  <header class="hub-navbar">
    <div class="hub-nav-wrap">
      <a href="#home">
        <img src="public/images/logo.png" alt="AssuredRent">
      </a>

      <ul class="hub-nav-links">
        <li><a href="#home">Home</a></li>
        <li><a href="#compare">Comparison</a></li>
        <li><a href="#workflows">Workflows</a></li>
        <li><a href="#contact">Contact</a></li>
        <li><a href="login">Portal Login</a></li>
      </ul>

      <div style="display:flex; gap:12px;">
        <a href="login" style="padding:9px 18px; border:1px solid var(--slate-300); border-radius:10px; text-decoration:none; color:var(--brand-navy); font-weight:700; font-size:14px;">Sign In</a>
        <a href="demo-auth.php" style="padding:9px 20px; background:var(--brand-teal); color:var(--brand-navy); border-radius:10px; text-decoration:none; font-weight:800; font-size:14px; box-shadow:0 6px 16px rgba(0,206,168,0.35);">Get Started</a>
      </div>
    </div>
  </header>

  <!-- Dynamic Dual Hero Section -->
  <section id="home" class="hub-hero-section">
    <div class="hub-hero-container" data-aos="fade-up" data-aos-duration="900">
      
      <!-- Interactive Dual Mode Switcher -->
      <div class="audience-toggle-bar">
        <button class="audience-toggle-btn active" id="btnLandlordMode" onclick="setMode('landlord')">
          <i class="fas fa-building"></i> I am a Landlord
        </button>
        <button class="audience-toggle-btn" id="btnTenantMode" onclick="setMode('tenant')">
          <i class="fas fa-user-check"></i> I am a Tenant
        </button>
      </div>

      <!-- Dynamic Content for Landlords -->
      <div id="landlordHeroContent">
        <h1 class="hub-hero-title">
          Guaranteed Tenancy Checks.<br/>
          <span class="highlight-text">Zero Unpaid Rent Surprises.</span>
        </h1>
        <p class="hub-hero-desc">
          Automated Landlord and Tenant Board (LTB) public records screening, Canada Post address verification, and real-time bank income verification tailored for Canadian property owners.
        </p>
      </div>

      <!-- Dynamic Content for Tenants -->
      <div id="tenantHeroContent" style="display:none;">
        <h1 class="hub-hero-title">
          Apply to Any Home with a<br/>
          <span class="highlight-text" style="color:var(--brand-teal);">Verified Renter Passport.</span>
        </h1>
        <p class="hub-hero-desc">
          Skip endless paperwork. Share your pre-verified Canadian identity, income, and tenancy credentials with top landlords to secure your next rental in record time.
        </p>
      </div>

      <!-- Live Canada Post Address Lookup Tester -->
      <div class="live-lookup-tool-card" data-aos="fade-up" data-aos-delay="200">
        <div class="lookup-card-header">
          <h5><i class="fas fa-search-location text-teal" style="color:var(--brand-teal);"></i> Live Canada Post Address Autocomplete Demo</h5>
          <span style="font-size:11px; font-weight:700; color:var(--brand-teal); background:var(--brand-teal-light); padding:3px 8px; border-radius:4px;">API Active</span>
        </div>
        <div class="lookup-input-group">
          <i class="fas fa-map-marker-alt lookup-icon"></i>
          <input type="text" id="demoAddrInput" placeholder="Start typing Canadian address (e.g. 100 King St, Toronto)..." value="100 King Street West, Toronto, ON">
          <button type="button" class="btn-lookup-test" onclick="alert('Canada Post Verification: 100 King St W, Toronto, ON, M5X 1A9 (Validated & Verified).');">
            <i class="fas fa-check-circle me-1"></i> Verify Address
          </button>
        </div>
      </div>

    </div>
  </section>

  <!-- Comparison Matrix -->
  <section id="compare" class="comparison-section">
    <div style="text-align:center; max-width:650px; margin:0 auto 30px;" data-aos="fade-up">
      <h2 style="font-size:36px; font-weight:800; color:var(--brand-navy); margin-bottom:10px;">Traditional Renting vs. AssuredRent</h2>
      <p style="color:var(--slate-500);">See why thousands of Canadian landlords and tenants rely on our verified platform.</p>
    </div>

    <div class="comparison-table-wrap" data-aos="fade-up" data-aos-delay="150">
      <table class="comp-table">
        <thead>
          <tr>
            <th>Tenancy Verification Feature</th>
            <th>Traditional Process</th>
            <th class="highlight-col"><i class="fas fa-shield-alt text-teal" style="color:var(--brand-teal);"></i> AssuredRent Platform</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><strong>LTB Public Record Checks</strong></td>
            <td>Manual &amp; slow courthouse requests</td>
            <td class="highlight-col"><i class="fas fa-check-circle text-teal" style="color:var(--brand-teal);"></i> Automated real-time matching</td>
          </tr>
          <tr>
            <td><strong>Address Accuracy</strong></td>
            <td>Unverified self-reported forms</td>
            <td class="highlight-col"><i class="fas fa-check-circle text-teal" style="color:var(--brand-teal);"></i> Canada Post API Autocomplete</td>
          </tr>
          <tr>
            <td><strong>Income &amp; Employment Check</strong></td>
            <td>Easily fabricated PDF paystubs</td>
            <td class="highlight-col"><i class="fas fa-check-circle text-teal" style="color:var(--brand-teal);"></i> Direct Bank-level Verification</td>
          </tr>
          <tr>
            <td><strong>Authentication &amp; Security</strong></td>
            <td>Static vulnerable passwords</td>
            <td class="highlight-col"><i class="fas fa-check-circle text-teal" style="color:var(--brand-teal);"></i> Instant 6-digit OTP security</td>
          </tr>
          <tr>
            <td><strong>Privacy Standards</strong></td>
            <td>Unencrypted email attachments</td>
            <td class="highlight-col"><i class="fas fa-check-circle text-teal" style="color:var(--brand-teal);"></i> 100% PIPEDA Lawful Compliance</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>

  <!-- Dual Workflows Timeline -->
  <section id="workflows" class="dual-timeline-section">
    <div style="text-align:center; max-width:650px; margin:0 auto;" data-aos="fade-up">
      <h2 style="font-size:36px; font-weight:800; color:var(--brand-navy); margin-bottom:10px;">Tailored End-to-End Journeys</h2>
      <p style="color:var(--slate-500);">Optimized specifically for both sides of the Canadian rental market.</p>
    </div>

    <div class="timeline-grid">
      <!-- Landlord Column -->
      <div class="timeline-column-card" data-aos="fade-right" data-aos-delay="100">
        <h4 style="font-size:22px; font-weight:800; color:var(--brand-navy); margin-bottom:20px; display:flex; align-items:center; gap:10px;">
          <i class="fas fa-building text-teal" style="color:var(--brand-teal);"></i> For Property Owners &amp; Landlords
        </h4>

        <div class="timeline-step-row">
          <div class="timeline-step-icon">1</div>
          <div>
            <h6 style="font-weight:700; color:var(--brand-navy); font-size:15px;">List &amp; Receive Applications</h6>
            <p style="font-size:13.5px; color:var(--slate-600);">Publish verified listings with automated Canada Post address matching.</p>
          </div>
        </div>

        <div class="timeline-step-row">
          <div class="timeline-step-icon">2</div>
          <div>
            <h6 style="font-weight:700; color:var(--brand-navy); font-size:15px;">One-Click LTB &amp; Income Screening</h6>
            <p style="font-size:13.5px; color:var(--slate-600);">Instant background and financial checks with biometric ID authentication.</p>
          </div>
        </div>

        <div class="timeline-step-row">
          <div class="timeline-step-icon">3</div>
          <div>
            <h6 style="font-weight:700; color:var(--brand-navy); font-size:15px;">Guaranteed Monthly Rent</h6>
            <p style="font-size:13.5px; color:var(--slate-600);">Automate on-time disbursals and maintain reliable leasing cashflow.</p>
          </div>
        </div>
      </div>

      <!-- Tenant Column -->
      <div class="timeline-column-card" data-aos="fade-left" data-aos-delay="200">
        <h4 style="font-size:22px; font-weight:800; color:var(--brand-navy); margin-bottom:20px; display:flex; align-items:center; gap:10px;">
          <i class="fas fa-user-check text-teal" style="color:var(--brand-teal);"></i> For Home Seekers &amp; Tenants
        </h4>

        <div class="timeline-step-row">
          <div class="timeline-step-icon" style="background:#0F1B2E; color:var(--brand-teal);">1</div>
          <div>
            <h6 style="font-weight:700; color:var(--brand-navy); font-size:15px;">Create Verified Profile</h6>
            <p style="font-size:13.5px; color:var(--slate-600);">Complete a single verified digital application with passwordless OTP.</p>
          </div>
        </div>

        <div class="timeline-step-row">
          <div class="timeline-step-icon" style="background:#0F1B2E; color:var(--brand-teal);">2</div>
          <div>
            <h6 style="font-weight:700; color:var(--brand-navy); font-size:15px;">Fast-Track Approvals</h6>
            <p style="font-size:13.5px; color:var(--slate-600);">Apply to verified landlord listings with instant trust credentials.</p>
          </div>
        </div>

        <div class="timeline-step-row">
          <div class="timeline-step-icon" style="background:#0F1B2E; color:var(--brand-teal);">3</div>
          <div>
            <h6 style="font-weight:700; color:var(--brand-navy); font-size:15px;">Move In with Confidence</h6>
            <p style="font-size:13.5px; color:var(--slate-600);">Sign lawful agreements and manage rent records seamlessly in one place.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Contact Us Section -->
  <section id="contact" style="padding: 95px 24px; background: #FFFFFF;">
    <div style="text-align:center; max-width:680px; margin:0 auto 40px;" data-aos="fade-up">
      <span style="font-size:12px; font-weight:800; text-transform:uppercase; letter-spacing:1px; color:var(--brand-teal); background:var(--brand-teal-light); padding:5px 14px; border-radius:var(--radius-full); display:inline-block; margin-bottom:10px;">Contact &amp; Support</span>
      <h2 style="font-size:36px; font-weight:800; color:var(--brand-navy); margin-bottom:10px;">Send Us a Message</h2>
      <p style="color:var(--slate-500);">Whether you have questions about screening verification or need account assistance, our team is here for you.</p>
    </div>

    <div style="max-width: 860px; margin: 0 auto; background: var(--slate-50); border: 1.5px solid var(--slate-200); border-radius: var(--radius-lg); padding: 44px;" data-aos="fade-up" data-aos-duration="800">
      <form onsubmit="event.preventDefault(); alert('Thank you! Your message has been sent to AssuredRent support.');">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
          <div>
            <label style="font-size:13px; font-weight:700; color:var(--brand-navy); margin-bottom:6px; display:block;">Your Name</label>
            <input type="text" placeholder="John Doe" required style="width:100%; height:48px; padding:0 16px; border:1.5px solid var(--slate-200); border-radius:var(--radius-md); font-family:inherit; outline:none; background:#FFFFFF;">
          </div>
          <div>
            <label style="font-size:13px; font-weight:700; color:var(--brand-navy); margin-bottom:6px; display:block;">Email Address</label>
            <input type="email" placeholder="john@example.ca" required style="width:100%; height:48px; padding:0 16px; border:1.5px solid var(--slate-200); border-radius:var(--radius-md); font-family:inherit; outline:none; background:#FFFFFF;">
          </div>
        </div>

        <div style="margin-bottom:20px;">
          <label style="font-size:13px; font-weight:700; color:var(--brand-navy); margin-bottom:6px; display:block;">Role Selection</label>
          <select style="width:100%; height:48px; padding:0 16px; border:1.5px solid var(--slate-200); border-radius:var(--radius-md); font-family:inherit; outline:none; background:#FFFFFF; cursor:pointer;">
            <option>Landlord / Property Owner</option>
            <option>Tenant / Home Seeker</option>
            <option>Property Management Firm</option>
            <option>General Inquiry</option>
          </select>
        </div>

        <div style="margin-bottom:24px;">
          <label style="font-size:13px; font-weight:700; color:var(--brand-navy); margin-bottom:6px; display:block;">Message</label>
          <textarea rows="4" placeholder="How can we assist your tenancy or rental screening needs?" required style="width:100%; padding:14px 16px; border:1.5px solid var(--slate-200); border-radius:var(--radius-md); font-family:inherit; outline:none; background:#FFFFFF; resize:vertical;"></textarea>
        </div>

        <div style="text-align:center;">
          <button type="submit" style="padding:14px 36px; background:var(--brand-teal); color:var(--brand-navy); font-weight:800; font-size:15px; border-radius:var(--radius-md); border:none; cursor:pointer; box-shadow:0 6px 18px rgba(0,206,168,0.35);">
            <span>Send Message</span>
            <i class="fas fa-paper-plane ms-1"></i>
          </button>
        </div>
      </form>
    </div>
  </section>

  <!-- Floating Scroll Top -->
  <button id="hubScrollBtn" class="btn-hub-scroll-top" onclick="window.scrollTo({top:0, behavior:'smooth'})" aria-label="Back to Top">
    <i class="fas fa-arrow-up"></i>
  </button>

  <!-- Footer -->
  <footer class="hub-footer">
    <div class="hub-footer-container">
      <img src="public/images/logo.png" alt="AssuredRent" style="background:#fff; padding:6px 14px; border-radius:10px; max-width:200px;">
      <div style="font-size:14px; color:#CBD5E1;">
        Rent Smarter. Rent Safer. &bull; Official Dual Portal Hub
      </div>
      <div>
        <a href="demo-auth.php" style="padding:9px 20px; background:var(--brand-teal); color:var(--brand-navy); border-radius:10px; text-decoration:none; font-weight:800; font-size:14px;">Get Started Free</a>
      </div>
    </div>
    <div style="max-width:1240px; margin:0 auto; display:flex; justify-content:space-between; font-size:13px; color:var(--slate-400);">
      <div>&copy; <?php echo date('Y'); ?> AssuredRent Inc. All rights reserved.</div>
      <div>Canada Post &amp; LTB Compliant Screening System</div>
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

    function setMode(mode) {
      const landlordBtn = document.getElementById('btnLandlordMode');
      const tenantBtn = document.getElementById('btnTenantMode');
      const landlordContent = document.getElementById('landlordHeroContent');
      const tenantContent = document.getElementById('tenantHeroContent');

      if (mode === 'landlord') {
        landlordBtn.classList.add('active');
        landlordBtn.classList.remove('tenant-mode');
        tenantBtn.classList.remove('active');
        landlordContent.style.display = 'block';
        tenantContent.style.display = 'none';
      } else {
        tenantBtn.classList.add('active', 'tenant-mode');
        landlordBtn.classList.remove('active');
        landlordContent.style.display = 'none';
        tenantContent.style.display = 'block';
      }
    }

    window.addEventListener('scroll', () => {
      const btn = document.getElementById('hubScrollBtn');
      if (window.scrollY > 400) btn.classList.add('show');
      else btn.classList.remove('show');
    });
  </script>
</body>
</html>
