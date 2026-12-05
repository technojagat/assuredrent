<?php
/**
 * AssuredRent - Login Design Option 3: "Editorial Split-Screen with Property Photography & Social Proof"
 * Features: High-res property visual hero, customer review card, live trust metrics,
 * official logo.png, Navy (#1C2E4A) & Teal (#00CEA8) color hierarchy.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AssuredRent - Login Design Option 3</title>
  <link rel="icon" href="public/images/favicon.png">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

  <style>
    :root {
      --brand-navy: #1C2E4A;
      --brand-navy-dark: #0E1A2B;
      --brand-teal: #00CEA8;
      --brand-teal-dark: #00B894;
      --brand-teal-light: #E6FAF6;
      --brand-teal-glow: rgba(0, 206, 168, 0.25);
      
      --slate-50: #F8FAFC;
      --slate-100: #F1F5F9;
      --slate-200: #E2E8F0;
      --slate-400: #94A3B8;
      --slate-600: #475569;
      --slate-900: #0F172A;
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      background: #FFFFFF;
      color: var(--slate-900);
      -webkit-font-smoothing: antialiased;
    }

    /* Top Comparison Navigation Header */
    .concept-nav-bar {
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
      z-index: 1000;
      box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    }

    .concept-tag {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      color: var(--brand-teal);
      font-size: 13px;
      font-weight: 700;
      background: rgba(0, 206, 168, 0.12);
      padding: 5px 12px;
      border-radius: 9999px;
      border: 1px solid rgba(0, 206, 168, 0.3);
    }

    .concept-links {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .concept-btn {
      color: #CBD5E1;
      background: rgba(255, 255, 255, 0.06);
      border: 1px solid rgba(255, 255, 255, 0.1);
      font-size: 13px;
      font-weight: 600;
      padding: 6px 14px;
      border-radius: 8px;
      text-decoration: none;
      transition: all 0.2s ease;
    }

    .concept-btn:hover, .concept-btn.active {
      color: var(--brand-navy);
      background: var(--brand-teal);
      border-color: var(--brand-teal);
      font-weight: 700;
    }

    /* Split Screen Container */
    .split-layout-wrapper {
      flex: 1;
      display: flex;
      min-height: calc(100vh - 54px);
    }

    /* Left Photography Showcase */
    .split-photo-panel {
      flex: 1.15;
      background-image: 
        linear-gradient(180deg, rgba(14, 26, 43, 0.4) 0%, rgba(14, 26, 43, 0.85) 60%, rgba(14, 26, 43, 0.96) 100%),
        url('https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=1920&q=80');
      background-size: cover;
      background-position: center;
      padding: 50px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      position: relative;
      color: #FFFFFF;
    }

    .photo-panel-header {
      position: relative;
      z-index: 2;
    }

    .photo-brand-logo-card {
      background: rgba(255, 255, 255, 0.96);
      backdrop-filter: blur(10px);
      display: inline-block;
      padding: 10px 20px;
      border-radius: 14px;
      box-shadow: 0 8px 24px rgba(0,0,0,0.25);
    }

    .photo-brand-logo-card img {
      max-width: 190px;
      height: auto;
      display: block;
    }

    .photo-panel-content {
      position: relative;
      z-index: 2;
      max-width: 580px;
      margin-top: auto;
    }

    .verified-platform-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 12px;
      font-weight: 700;
      color: var(--brand-teal);
      background: rgba(0, 206, 168, 0.15);
      border: 1px solid rgba(0, 206, 168, 0.35);
      padding: 6px 14px;
      border-radius: 9999px;
      margin-bottom: 20px;
      backdrop-filter: blur(8px);
    }

    .photo-headline {
      font-size: 36px;
      font-weight: 800;
      line-height: 1.2;
      letter-spacing: -0.6px;
      margin-bottom: 20px;
    }

    .photo-headline span.teal-highlight {
      color: var(--brand-teal);
    }

    /* Testimonial Quote Card */
    .testimonial-glass-box {
      background: rgba(255, 255, 255, 0.1);
      backdrop-filter: blur(16px);
      border: 1px solid rgba(255, 255, 255, 0.2);
      border-radius: 16px;
      padding: 20px 22px;
      margin-bottom: 28px;
    }

    .testimonial-quote {
      font-size: 14.5px;
      line-height: 1.55;
      color: #F1F5F9;
      margin-bottom: 12px;
      font-style: italic;
    }

    .testimonial-author {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .author-avatar {
      width: 38px;
      height: 38px;
      border-radius: 50%;
      background: var(--brand-teal);
      color: var(--brand-navy);
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 800;
      font-size: 14px;
    }

    .author-info h6 {
      font-size: 13.5px;
      font-weight: 700;
      color: #FFFFFF;
    }

    .author-info p {
      font-size: 11.5px;
      color: var(--slate-400);
    }

    /* Live Stat Metrics */
    .platform-stats-row {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 16px;
      border-top: 1px solid rgba(255, 255, 255, 0.15);
      padding-top: 20px;
    }

    .stat-number {
      font-size: 22px;
      font-weight: 800;
      color: var(--brand-teal);
    }

    .stat-label {
      font-size: 11.5px;
      color: #CBD5E1;
      font-weight: 500;
    }

    /* Right Form Panel */
    .split-form-panel {
      flex: 1;
      background: #FFFFFF;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      padding: 50px;
      overflow-y: auto;
    }

    .split-form-box {
      width: 100%;
      max-width: 440px;
      animation: fadeIn 0.35s ease-out;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .mobile-logo-wrap {
      display: none;
      margin-bottom: 24px;
    }

    .form-title-group {
      margin-bottom: 30px;
    }

    .form-title-group h2 {
      font-size: 28px;
      font-weight: 800;
      color: var(--brand-navy);
      letter-spacing: -0.5px;
      margin-bottom: 8px;
    }

    .form-title-group p {
      font-size: 14.5px;
      color: var(--slate-600);
      line-height: 1.5;
    }

    /* Field Styles */
    .form-group-v3 {
      margin-bottom: 20px;
    }

    .label-v3 {
      display: block;
      font-size: 13px;
      font-weight: 700;
      color: var(--brand-navy);
      margin-bottom: 8px;
    }

    .input-wrapper-v3 {
      position: relative;
      display: flex;
      align-items: center;
    }

    .input-wrapper-v3 i {
      position: absolute;
      left: 16px;
      color: var(--slate-400);
      font-size: 15px;
      pointer-events: none;
      transition: color 0.2s;
    }

    .input-v3 {
      width: 100%;
      height: 50px;
      padding: 0 16px 0 46px;
      font-family: inherit;
      font-size: 14.5px;
      font-weight: 500;
      color: var(--brand-navy);
      background: var(--slate-50);
      border: 1.5px solid var(--slate-200);
      border-radius: 12px;
      outline: none;
      transition: all 0.2s ease;
    }

    .input-v3:focus {
      background: #FFFFFF;
      border-color: var(--brand-teal);
      box-shadow: 0 0 0 4px var(--brand-teal-glow);
    }

    .input-wrapper-v3:focus-within i {
      color: var(--brand-teal);
    }

    /* Terms Checkbox */
    .terms-row-v3 {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      margin: 20px 0;
      font-size: 13px;
      color: var(--slate-600);
      line-height: 1.45;
    }

    .checkbox-box-v3 {
      width: 18px;
      height: 18px;
      border: 2px solid var(--slate-300);
      border-radius: 4px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: transparent;
      cursor: pointer;
      flex-shrink: 0;
      margin-top: 1px;
      transition: all 0.15s;
    }

    .checkbox-box-v3.checked {
      background: var(--brand-teal);
      border-color: var(--brand-teal);
      color: #FFFFFF;
    }

    .terms-link-v3 {
      color: var(--brand-navy);
      font-weight: 700;
      text-decoration: underline;
      cursor: pointer;
    }

    .terms-link-v3:hover {
      color: var(--brand-teal);
    }

    /* CTA Button */
    .btn-submit-v3 {
      width: 100%;
      height: 50px;
      background: var(--brand-teal);
      color: var(--brand-navy);
      border: none;
      border-radius: 12px;
      font-family: inherit;
      font-size: 15px;
      font-weight: 800;
      letter-spacing: 0.2px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      cursor: pointer;
      box-shadow: 0 8px 20px -4px rgba(0, 206, 168, 0.45);
      transition: all 0.25s ease;
    }

    .btn-submit-v3:hover {
      background: var(--brand-teal-dark);
      color: #FFFFFF;
      transform: translateY(-2px);
      box-shadow: 0 12px 26px -4px rgba(0, 206, 168, 0.55);
    }

    .form-footer-v3 {
      margin-top: 24px;
      text-align: center;
      font-size: 14px;
      color: var(--slate-600);
    }

    .form-footer-v3 a {
      color: var(--brand-navy);
      font-weight: 800;
      text-decoration: none;
      margin-left: 4px;
    }

    .form-footer-v3 a:hover {
      color: var(--brand-teal);
      text-decoration: underline;
    }

    /* OTP Boxes */
    .otp-grid-v3 {
      display: flex;
      justify-content: center;
      gap: 10px;
      margin: 24px 0 16px 0;
    }

    .otp-cell-v3 {
      width: 50px;
      height: 56px;
      font-size: 22px;
      font-weight: 800;
      text-align: center;
      border: 2px solid var(--slate-200);
      border-radius: 12px;
      background: var(--slate-50);
      color: var(--brand-navy);
      outline: none;
      transition: all 0.2s;
    }

    .otp-cell-v3:focus {
      border-color: var(--brand-teal);
      background: #FFFFFF;
      box-shadow: 0 0 0 4px var(--brand-teal-glow);
    }

    /* Responsive */
    @media (max-width: 960px) {
      .split-layout-wrapper {
        flex-direction: column;
      }
      .split-photo-panel {
        display: none;
      }
      .mobile-logo-wrap {
        display: block;
      }
      .split-form-panel {
        padding: 40px 20px;
      }
    }
  </style>
</head>
<body>

  <!-- Top Concept Bar -->
  <header class="concept-nav-bar">
    <div class="concept-tag">
      <i class="fas fa-camera"></i> Concept 3: Editorial Photography Split &amp; Social Proof
    </div>

    <div class="concept-links">
      <a href="login" class="concept-btn"><i class="fas fa-columns"></i> Concept 1 (Split Layout)</a>
      <a href="demo-login-v2.php" class="concept-btn"><i class="fas fa-compress-arrows-alt"></i> Concept 2 (Centered Glass)</a>
      <a href="demo-login-v3.php" class="concept-btn active"><i class="fas fa-image"></i> Concept 3 (Editorial Photo)</a>
    </div>
  </header>

  <!-- Main Split Layout -->
  <main class="split-layout-wrapper">
    
    <!-- Left Photo Hero with Social Proof -->
    <section class="split-photo-panel">
      <div class="photo-panel-header">
        <div class="photo-brand-logo-card">
          <img src="public/images/logo.png" alt="AssuredRent Logo">
        </div>
      </div>

      <div class="photo-panel-content">
        <div class="verified-platform-badge">
          <i class="fas fa-certificate"></i> Verified Tenancy Platform
        </div>

        <h1 class="photo-headline">
          Screen Smarter.<br/>
          Lease <span class="teal-highlight">Safely &amp; Fast.</span>
        </h1>

        <!-- Customer Review Card -->
        <div class="testimonial-glass-box">
          <p class="testimonial-quote">
            “AssuredRent transformed our leasing workflow. Having instant LTB records and Canada Post verified addresses eliminates 99% of rental application disputes.”
          </p>
          <div class="testimonial-author">
            <div class="author-avatar">MR</div>
            <div class="author-info">
              <h6>Michael Ross</h6>
              <p>Property Director &bull; Toronto, ON</p>
            </div>
          </div>
        </div>

        <!-- Metric Counters -->
        <div class="platform-stats-row">
          <div>
            <div class="stat-number">50K+</div>
            <div class="stat-label">Verified Tenancies</div>
          </div>
          <div>
            <div class="stat-number">99.8%</div>
            <div class="stat-label">On-Time Rent Rate</div>
          </div>
          <div>
            <div class="stat-number">100%</div>
            <div class="stat-label">PIPEDA Compliant</div>
          </div>
        </div>
      </div>
    </section>

    <!-- Right Form Section -->
    <section class="split-form-panel">
      <div class="split-form-box">
        
        <!-- Mobile Logo -->
        <div class="mobile-logo-wrap">
          <img src="public/images/logo.png" alt="AssuredRent Logo" style="max-width: 200px;">
        </div>

        <!-- ============================== -->
        <!-- SCREEN 1: EMAIL LOGIN          -->
        <!-- ============================== -->
        <div id="v3EmailView">
          <div class="form-title-group">
            <h2>Welcome Back</h2>
            <p>Access your AssuredRent dashboard with instant passwordless authentication.</p>
          </div>

          <form id="v3LoginForm" onsubmit="event.preventDefault(); showV3Screen('v3OtpView');">
            <div class="form-group-v3">
              <label class="label-v3" for="v3_login_email">Email Address</label>
              <div class="input-wrapper-v3">
                <input type="email" id="v3_login_email" class="input-v3" placeholder="name@example.com" value="landlord@assuredrent.ca" required autofocus>
                <i class="fas fa-envelope"></i>
              </div>
            </div>

            <div class="terms-row-v3">
              <div class="checkbox-box-v3 checked" id="cbTermsV3" onclick="toggleV3Cb('cbTermsV3')">
                <i class="fas fa-check"></i>
              </div>
              <div>
                I agree and accept the <a href="javascript:void(0)" class="terms-link-v3" onclick="alert('Terms & Conditions: Compliant with Canadian LTB and PIPEDA standards.');">Terms and Conditions</a>.
              </div>
            </div>

            <button type="submit" class="btn-submit-v3">
              <span>Send Secure OTP</span>
              <i class="fas fa-arrow-right"></i>
            </button>
          </form>

          <div class="form-footer-v3">
            Don’t have an account? <a href="demo-auth.php">Create Account</a>
          </div>
        </div>

        <!-- ============================== -->
        <!-- SCREEN 2: OTP VERIFICATION     -->
        <!-- ============================== -->
        <div id="v3OtpView" style="display:none;">
          <div class="form-title-group">
            <h2>Verify Login OTP</h2>
            <p>Enter the 6-digit code sent to <strong style="color:var(--brand-navy);">landlord@assuredrent.ca</strong></p>
          </div>

          <form onsubmit="event.preventDefault(); alert('Signed in successfully!');">
            <div class="otp-grid-v3">
              <input type="text" maxlength="1" class="otp-cell-v3" value="4" autofocus oninput="autoNextV3(this)">
              <input type="text" maxlength="1" class="otp-cell-v3" value="9" oninput="autoNextV3(this)">
              <input type="text" maxlength="1" class="otp-cell-v3" value="1" oninput="autoNextV3(this)">
              <input type="text" maxlength="1" class="otp-cell-v3" value="7" oninput="autoNextV3(this)">
              <input type="text" maxlength="1" class="otp-cell-v3" value="" oninput="autoNextV3(this)">
              <input type="text" maxlength="1" class="otp-cell-v3" value="" oninput="autoNextV3(this)">
            </div>

            <div style="text-align:center; font-size:13px; color:var(--slate-600); margin-bottom:22px;">
              Didn't receive code? Resend in <span style="font-weight:700; color:#E11D48;">00:45</span>
            </div>

            <button type="submit" class="btn-submit-v3">
              <span>Verify &amp; Sign In</span>
              <i class="fas fa-check-circle"></i>
            </button>
          </form>

          <div class="form-footer-v3">
            Wrong email address? <a href="javascript:void(0)" onclick="showV3Screen('v3EmailView')">Change Email</a>
          </div>
        </div>

      </div>
    </section>
  </main>

  <script>
    function showV3Screen(id) {
      document.getElementById('v3EmailView').style.display = 'none';
      document.getElementById('v3OtpView').style.display = 'none';
      document.getElementById(id).style.display = 'block';
    }

    function toggleV3Cb(id) {
      document.getElementById(id).classList.toggle('checked');
    }

    function autoNextV3(el) {
      if (el.value.length === 1 && el.nextElementSibling) {
        el.nextElementSibling.focus();
      }
    }
  </script>
</body>
</html>
