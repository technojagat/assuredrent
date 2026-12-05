<?php
/**
 * AssuredRent - Register Design (Concept 2 Luxury Glassmorphic Architecture)
 * Features: Role Selection (Landlord vs Tenant), Canada Post Address Autocomplete,
 * Multi-step Interactive Flow, Centered Glassmorphic Card, and Official Branding.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AssuredRent - Create Account (Concept 2)</title>
  <link rel="icon" href="public/images/favicon.png">

  <!-- Google Fonts: Plus Jakarta Sans & Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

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
      --slate-800: #1E293B;
      --slate-900: #0F172A;

      --radius-sm: 8px;
      --radius-md: 14px;
      --radius-lg: 24px;
      --radius-full: 9999px;
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }
    
    html, body {
      height: 100%;
      font-family: 'Plus Jakarta Sans', sans-serif;
      background: #0B1526;
      color: var(--slate-900);
      -webkit-font-smoothing: antialiased;
    }

    body {
      display: flex;
      flex-direction: column;
      min-height: 100vh;
      overflow-x: hidden;
      position: relative;
    }

    /* Top Switcher Bar */
    .top-concept-bar {
      background: rgba(15, 27, 46, 0.94);
      backdrop-filter: blur(16px);
      border-bottom: 1px solid rgba(255, 255, 255, 0.12);
      padding: 10px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
      position: sticky;
      top: 0;
      z-index: 1000;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
    }

    .concept-title-pill {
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

    .concept-nav-links {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }

    .concept-nav-btn {
      color: #CBD5E1;
      background: rgba(255, 255, 255, 0.06);
      border: 1px solid rgba(255, 255, 255, 0.1);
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

    .concept-nav-btn:hover {
      color: #FFFFFF;
      background: rgba(255, 255, 255, 0.12);
    }

    .concept-nav-btn.active {
      color: var(--brand-navy-dark);
      background: var(--brand-teal);
      border-color: var(--brand-teal);
      font-weight: 700;
    }

    /* Fixed Architectural Photo Backdrop */
    .hero-photo-backdrop {
      position: fixed;
      inset: 0;
      background-image: 
        radial-gradient(circle at top center, rgba(0, 206, 168, 0.15) 0%, transparent 60%),
        linear-gradient(145deg, rgba(11, 21, 38, 0.85) 0%, rgba(20, 35, 58, 0.78) 50%, rgba(11, 21, 38, 0.92) 100%),
        url('https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=2000&q=85');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      z-index: 1;
    }

    /* Lighting Flare */
    .lighting-flare-top {
      position: fixed;
      top: -160px;
      left: 50%;
      transform: translateX(-50%);
      width: 650px;
      height: 650px;
      background: radial-gradient(circle, rgba(0, 206, 168, 0.22) 0%, rgba(0, 206, 168, 0) 70%);
      filter: blur(70px);
      z-index: 2;
      pointer-events: none;
    }

    /* Center Stage */
    .viewport-center-stage {
      position: relative;
      z-index: 10;
      flex: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 40px 20px;
      min-height: calc(100vh - 54px);
    }

    .centered-card-wrapper {
      width: 100%;
      max-width: 540px;
      display: flex;
      flex-direction: column;
      align-items: center;
      animation: fadeInUp 0.5s ease-out;
    }

    @keyframes fadeInUp {
      from { opacity: 0; transform: translateY(18px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* Glassmorphic Container */
    .glass-auth-card {
      width: 100%;
      background: rgba(255, 255, 255, 0.96);
      backdrop-filter: blur(24px) saturate(180%);
      border: 1px solid rgba(255, 255, 255, 0.85);
      border-radius: var(--radius-lg);
      box-shadow: 
        0 24px 60px -12px rgba(11, 21, 38, 0.55),
        0 0 0 1px rgba(0, 206, 168, 0.12);
      padding: 40px 38px 36px;
      position: relative;
      overflow: hidden;
    }

    .card-top-accent-line {
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
      background: linear-gradient(90deg, #00CEA8 0%, #1C2E4A 50%, #00CEA8 100%);
    }

    /* Logo Header */
    .logo-header-box {
      text-align: center;
      margin-bottom: 24px;
    }

    .brand-logo-frame {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      background: #FFFFFF;
      padding: 10px 22px;
      border-radius: var(--radius-md);
      box-shadow: 0 4px 14px rgba(28, 46, 74, 0.08);
      border: 1px solid var(--slate-200);
      margin-bottom: 16px;
    }

    .brand-logo-frame img {
      height: 44px;
      width: auto;
      display: block;
    }

    .header-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 11.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.8px;
      color: var(--brand-navy);
      background: var(--brand-teal-light);
      border: 1px solid rgba(0, 206, 168, 0.35);
      padding: 4px 12px;
      border-radius: var(--radius-full);
      margin-bottom: 8px;
    }

    .card-main-title {
      font-size: 24px;
      font-weight: 800;
      color: var(--brand-navy);
      letter-spacing: -0.5px;
      margin-bottom: 6px;
    }

    .card-sub-title {
      font-size: 14px;
      color: var(--slate-500);
      line-height: 1.5;
    }

    /* Role Selector Tabs */
    .role-toggle-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
      margin-bottom: 24px;
    }

    .role-option-card {
      border: 1.5px solid var(--slate-200);
      background: var(--slate-50);
      border-radius: var(--radius-md);
      padding: 14px;
      text-align: center;
      cursor: pointer;
      transition: all 0.2s ease;
    }

    .role-option-card:hover {
      border-color: var(--brand-teal);
      background: var(--brand-teal-light);
    }

    .role-option-card.active {
      border-color: var(--brand-teal);
      background: var(--brand-teal-light);
      box-shadow: 0 4px 14px rgba(0, 206, 168, 0.2);
    }

    .role-option-card i {
      font-size: 20px;
      color: var(--brand-navy);
      margin-bottom: 4px;
      display: block;
    }

    .role-option-card.active i {
      color: var(--brand-teal-dark);
    }

    .role-option-card span {
      font-size: 13.5px;
      font-weight: 700;
      color: var(--brand-navy);
    }

    /* Form Fields */
    .form-group-custom {
      margin-bottom: 18px;
      position: relative;
    }

    .form-label-custom {
      display: block;
      font-size: 13px;
      font-weight: 700;
      color: var(--brand-navy);
      margin-bottom: 6px;
    }

    .input-icon-wrap {
      position: relative;
      display: flex;
      align-items: center;
    }

    .input-leading-icon {
      position: absolute;
      left: 16px;
      color: var(--slate-400);
      font-size: 15px;
      pointer-events: none;
      transition: color 0.2s;
    }

    .form-control-custom {
      width: 100%;
      height: 48px;
      padding: 0 16px 0 44px;
      font-family: inherit;
      font-size: 14.5px;
      font-weight: 500;
      color: var(--brand-navy);
      background: var(--slate-50);
      border: 1.5px solid var(--slate-200);
      border-radius: var(--radius-md);
      outline: none;
      transition: all 0.2s ease;
    }

    .form-control-custom:focus {
      background: #FFFFFF;
      border-color: var(--brand-teal);
      box-shadow: 0 0 0 4px var(--brand-teal-glow);
    }

    .form-control-custom:focus + .input-leading-icon,
    .form-control-custom:focus ~ .input-leading-icon {
      color: var(--brand-teal-dark);
    }

    .two-col-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
    }

    /* Terms Checkbox */
    .terms-row {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      margin: 18px 0 22px;
      font-size: 13px;
      color: var(--slate-600);
      line-height: 1.45;
    }

    .terms-row input[type="checkbox"] {
      width: 17px;
      height: 17px;
      accent-color: var(--brand-teal);
      border-radius: 4px;
      cursor: pointer;
      margin-top: 2px;
    }

    .terms-link {
      color: var(--brand-navy);
      font-weight: 700;
      text-decoration: underline;
      text-underline-offset: 2px;
      cursor: pointer;
    }

    .terms-link:hover {
      color: var(--brand-teal-dark);
    }

    /* Action Buttons */
    .btn-submit-action {
      width: 100%;
      height: 50px;
      background: var(--brand-teal);
      color: var(--brand-navy);
      border: none;
      border-radius: var(--radius-md);
      font-family: inherit;
      font-size: 15px;
      font-weight: 800;
      cursor: pointer;
      box-shadow: 0 8px 20px -4px rgba(0, 206, 168, 0.45);
      transition: all 0.25s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }

    .btn-submit-action:hover {
      background: var(--brand-teal-dark);
      color: #FFFFFF;
      transform: translateY(-1px);
      box-shadow: 0 12px 24px -4px rgba(0, 206, 168, 0.55);
    }

    .btn-submit-action:active {
      transform: translateY(0);
    }

    .footer-auth-switch {
      text-align: center;
      margin-top: 22px;
      font-size: 13.5px;
      color: var(--slate-500);
    }

    .footer-auth-switch a {
      color: var(--brand-navy);
      font-weight: 800;
      text-decoration: none;
      margin-left: 4px;
    }

    .footer-auth-switch a:hover {
      color: var(--brand-teal-dark);
      text-decoration: underline;
    }

    /* Trust Capsules */
    .trust-capsules-row {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 18px;
      margin-top: 24px;
      flex-wrap: wrap;
    }

    .trust-capsule {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 12px;
      font-weight: 600;
      color: #CBD5E1;
      background: rgba(15, 27, 46, 0.7);
      backdrop-filter: blur(8px);
      border: 1px solid rgba(255, 255, 255, 0.1);
      padding: 6px 14px;
      border-radius: var(--radius-full);
    }

    .trust-capsule i {
      color: var(--brand-teal);
      font-size: 13px;
    }

    /* Step indicator dots */
    .step-dots-row {
      display: flex;
      justify-content: center;
      gap: 6px;
      margin-bottom: 20px;
    }

    .step-dot {
      width: 28px;
      height: 4px;
      border-radius: 2px;
      background: var(--slate-200);
      transition: background 0.2s;
    }

    .step-dot.active {
      background: var(--brand-teal);
    }

    @media (max-width: 520px) {
      .glass-auth-card { padding: 30px 20px; }
      .two-col-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

  <!-- Background Photography Layer -->
  <div class="hero-photo-backdrop"></div>
  <div class="lighting-flare-top"></div>

  <!-- Top Switcher Bar -->
  <aside class="top-concept-bar">
    <div class="concept-title-pill">
      <i class="fas fa-user-plus"></i> Concept 2: User Registration
    </div>
    <nav class="concept-nav-links">
      <a href="demo-login-v2.php" class="concept-nav-btn"><i class="fas fa-sign-in-alt"></i> Login</a>
      <a href="demo-register-v2.php" class="concept-nav-btn active"><i class="fas fa-user-plus"></i> Register</a>
      <a href="demo-otp-v2.php" class="concept-nav-btn"><i class="fas fa-key"></i> Verify OTP</a>
      <a href="demo-admin-login-v2.php" class="concept-nav-btn"><i class="fas fa-shield-alt"></i> Admin Login</a>
      <a href="demo-home-v1.php" class="concept-nav-btn" style="background:var(--brand-teal); color:var(--brand-navy); font-weight:700;"><i class="fas fa-home"></i> Home</a>
    </nav>
  </aside>

  <!-- Viewport Center Stage -->
  <main class="viewport-center-stage">
    <div class="centered-card-wrapper">
      
      <!-- Glassmorphic Registration Card -->
      <div class="glass-auth-card">
        <div class="card-top-accent-line"></div>

        <div class="logo-header-box">
          <div class="brand-logo-frame">
            <img src="public/images/logo.png" alt="AssuredRent">
          </div>
          <br>
          <div class="header-badge">
            <i class="fas fa-shield-check"></i> Canadian Tenancy Registration
          </div>
          <h1 class="card-main-title">Create Your Account</h1>
          <p class="card-sub-title">Join thousands of verified landlords and tenants.</p>
        </div>

        <!-- Step Indicator -->
        <div class="step-dots-row">
          <div class="step-dot active" id="dot1"></div>
          <div class="step-dot" id="dot2"></div>
        </div>

        <!-- Registration Form -->
        <form id="regForm" onsubmit="handleRegistration(event)">
          
          <!-- STEP 1: Role & Contact -->
          <div id="step1View">
            <div class="role-toggle-grid">
              <div class="role-option-card active" id="roleLandlord" onclick="selectRole('landlord')">
                <i class="fas fa-building"></i>
                <span>I'm a Landlord</span>
              </div>
              <div class="role-option-card" id="roleTenant" onclick="selectRole('tenant')">
                <i class="fas fa-user-check"></i>
                <span>I'm a Tenant</span>
              </div>
            </div>

            <div class="form-group-custom">
              <label class="form-label-custom">Email Address</label>
              <div class="input-icon-wrap">
                <input type="email" id="regEmail" class="form-control-custom" placeholder="name@example.ca" required>
                <i class="fas fa-envelope input-leading-icon"></i>
              </div>
            </div>

            <div class="two-col-grid">
              <div class="form-group-custom">
                <label class="form-label-custom">First Name</label>
                <div class="input-icon-wrap">
                  <input type="text" class="form-control-custom" placeholder="John" required>
                  <i class="fas fa-user input-leading-icon"></i>
                </div>
              </div>
              <div class="form-group-custom">
                <label class="form-label-custom">Last Name</label>
                <div class="input-icon-wrap">
                  <input type="text" class="form-control-custom" placeholder="Doe" required>
                  <i class="fas fa-user input-leading-icon"></i>
                </div>
              </div>
            </div>

            <div class="terms-row">
              <input type="checkbox" id="agreeTerms" required>
              <label for="agreeTerms">
                I agree to the <span class="terms-link" onclick="alert('AssuredRent Terms & Privacy Policy compliant with Canadian PIPEDA regulations.');">Terms of Service</span> &amp; <span class="terms-link" onclick="alert('Data Protection policy.');">Privacy Policy</span>.
              </label>
            </div>

            <button type="button" class="btn-submit-action" onclick="goToStep2()">
              <span>Next: Address Details</span>
              <i class="fas fa-arrow-right"></i>
            </button>
          </div>

          <!-- STEP 2: Address & Canada Post Autocomplete -->
          <div id="step2View" style="display:none;">
            <div class="form-group-custom">
              <label class="form-label-custom">Phone Number</label>
              <div class="input-icon-wrap">
                <input type="tel" class="form-control-custom" placeholder="(416) 555-0198" required>
                <i class="fas fa-phone input-leading-icon"></i>
              </div>
            </div>

            <div class="form-group-custom">
              <label class="form-label-custom">
                <i class="fas fa-map-marker-alt" style="color:var(--brand-teal);"></i> Canadian Address (Canada Post Verified)
              </label>
              <div class="input-icon-wrap">
                <input type="text" id="addressInput" class="form-control-custom" placeholder="Start typing street address..." value="100 King Street West, Toronto, ON" required>
                <i class="fas fa-search-location input-leading-icon"></i>
              </div>
            </div>

            <div class="two-col-grid">
              <div class="form-group-custom">
                <label class="form-label-custom">Unit / Suite</label>
                <input type="text" class="form-control-custom" style="padding-left:16px;" placeholder="Suite 4200">
              </div>
              <div class="form-group-custom">
                <label class="form-label-custom">Postal Code</label>
                <input type="text" class="form-control-custom" style="padding-left:16px;" placeholder="M5X 1A9" value="M5X 1A9" required>
              </div>
            </div>

            <div style="display:flex; gap:10px; margin-top:8px;">
              <button type="button" class="btn-submit-action" style="background:var(--slate-200); color:var(--brand-navy); width:40%;" onclick="goToStep1()">
                <i class="fas fa-arrow-left"></i>
                <span>Back</span>
              </button>
              <button type="submit" class="btn-submit-action" style="width:60%;">
                <span>Verify with OTP</span>
                <i class="fas fa-key"></i>
              </button>
            </div>
          </div>

        </form>

        <div class="footer-auth-switch">
          Already have an account? <a href="demo-login-v2.php">Sign In</a>
        </div>
      </div>

      <!-- Trust Capsules -->
      <div class="trust-capsules-row">
        <div class="trust-capsule">
          <i class="fas fa-shield-alt"></i> 256-Bit SSL Encrypted
        </div>
        <div class="trust-capsule">
          <i class="fas fa-map-marker-alt"></i> Canada Post Verified
        </div>
        <div class="trust-capsule">
          <i class="fas fa-balance-scale"></i> PIPEDA Compliant
        </div>
      </div>

    </div>
  </main>

  <script>
    let selectedRole = 'landlord';

    function selectRole(role) {
      selectedRole = role;
      document.getElementById('roleLandlord').classList.toggle('active', role === 'landlord');
      document.getElementById('roleTenant').classList.toggle('active', role === 'tenant');
    }

    function goToStep2() {
      const email = document.getElementById('regEmail').value;
      const terms = document.getElementById('agreeTerms').checked;
      if (!email) {
        alert('Please enter a valid email address.');
        return;
      }
      if (!terms) {
        alert('Please agree to the Terms of Service.');
        return;
      }
      document.getElementById('step1View').style.display = 'none';
      document.getElementById('step2View').style.display = 'block';
      document.getElementById('dot2').classList.add('active');
    }

    function goToStep1() {
      document.getElementById('step2View').style.display = 'none';
      document.getElementById('step1View').style.display = 'block';
      document.getElementById('dot2').classList.remove('active');
    }

    function handleRegistration(e) {
      e.preventDefault();
      const email = document.getElementById('regEmail').value || 'user@example.ca';
      // Redirect to OTP verification demo with email param
      window.location.href = 'demo-otp-v2.php?email=' + encodeURIComponent(email);
    }
  </script>
</body>
</html>
