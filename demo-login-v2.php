<?php
/**
 * AssuredRent - Login Design Option 2: "Modern Centered Glassmorphic & Architectural Showcase"
 * Perfectly aligned & centered layout, pixel-perfect spacing, responsive OTP boxes,
 * high-contrast architectural backdrop, and official logo.png branding.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AssuredRent - Centered Luxury Portal (Concept 2)</title>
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

    * { 
      margin: 0; 
      padding: 0; 
      box-sizing: border-box; 
    }
    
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

    /* Top Comparison Bar */
    .top-concept-bar {
      background: rgba(15, 27, 46, 0.92);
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

    /* Fixed High-Resolution Architectural Photography Layer */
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

    /* Subtle Ambient Lighting Flare */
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

    /* Perfect Center Flex Stage */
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
      max-width: 490px;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    /* Glassmorphic Login Card */
    .luxury-login-card {
      width: 100%;
      background: rgba(255, 255, 255, 0.98);
      backdrop-filter: blur(24px);
      border: 1px solid rgba(255, 255, 255, 0.8);
      border-radius: var(--radius-lg);
      padding: 44px 42px;
      box-shadow: 
        0 24px 60px -12px rgba(11, 21, 38, 0.5), 
        0 0 0 1px rgba(255, 255, 255, 0.3);
      animation: cardAppear 0.35s cubic-bezier(0.16, 1, 0.3, 1);
      position: relative;
    }

    @keyframes cardAppear {
      from { opacity: 0; transform: translateY(14px) scale(0.98); }
      to { opacity: 1; transform: translateY(0) scale(1); }
    }

    /* Card Top Header & Logo */
    .card-brand-header {
      text-align: center;
      margin-bottom: 30px;
    }

    .card-logo-container {
      display: flex;
      justify-content: center;
      align-items: center;
      margin-bottom: 20px;
    }

    .card-brand-img {
      max-width: 230px;
      width: 100%;
      height: auto;
      display: block;
      filter: drop-shadow(0 2px 8px rgba(0, 0, 0, 0.04));
    }

    .portal-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 11.5px;
      font-weight: 700;
      color: var(--brand-navy);
      background: var(--brand-teal-light);
      border: 1px solid rgba(0, 206, 168, 0.4);
      padding: 4px 12px;
      border-radius: var(--radius-full);
      margin-bottom: 12px;
      letter-spacing: 0.2px;
    }

    .portal-badge i {
      color: var(--brand-teal-dark);
    }

    .card-brand-header h2 {
      font-size: 26px;
      font-weight: 800;
      color: var(--brand-navy);
      letter-spacing: -0.5px;
      margin-bottom: 6px;
      line-height: 1.25;
    }

    .card-brand-header p {
      font-size: 14px;
      color: var(--slate-500);
      line-height: 1.5;
    }

    /* Form Fields & Controls */
    .form-row-modern {
      margin-bottom: 20px;
      text-align: left;
    }

    .label-modern {
      display: block;
      font-size: 13px;
      font-weight: 700;
      color: var(--brand-navy);
      margin-bottom: 8px;
    }

    .input-box-modern {
      position: relative;
      display: flex;
      align-items: center;
      width: 100%;
    }

    .input-box-modern i.icon-left {
      position: absolute;
      left: 16px;
      color: var(--slate-400);
      font-size: 15px;
      pointer-events: none;
      transition: color 0.2s;
      z-index: 2;
    }

    .input-field-modern {
      width: 100%;
      height: 50px;
      padding: 0 16px 0 46px;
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

    .input-field-modern::placeholder {
      color: var(--slate-400);
      font-weight: 400;
    }

    .input-field-modern:focus {
      background: #FFFFFF;
      border-color: var(--brand-teal);
      box-shadow: 0 0 0 4px var(--brand-teal-glow);
    }

    .input-box-modern:focus-within i.icon-left {
      color: var(--brand-teal);
    }

    /* Terms Checkbox Row */
    .terms-check-row {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      margin: 20px 0 24px 0;
      font-size: 13px;
      color: var(--slate-600);
      line-height: 1.45;
      text-align: left;
    }

    .terms-check-box {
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

    .terms-check-box.checked {
      background: var(--brand-teal);
      border-color: var(--brand-teal);
      color: #FFFFFF;
    }

    .terms-link-act {
      color: var(--brand-navy);
      font-weight: 700;
      text-decoration: underline;
      cursor: pointer;
      transition: color 0.15s;
    }

    .terms-link-act:hover {
      color: var(--brand-teal-dark);
    }

    /* Primary Action CTA */
    .btn-brand-cta {
      width: 100%;
      height: 50px;
      background: var(--brand-teal);
      color: var(--brand-navy);
      border: none;
      border-radius: var(--radius-md);
      font-family: inherit;
      font-size: 15px;
      font-weight: 800;
      letter-spacing: 0.2px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      cursor: pointer;
      box-shadow: 0 10px 24px -4px rgba(0, 206, 168, 0.45);
      transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .btn-brand-cta:hover {
      background: var(--brand-teal-dark);
      color: #FFFFFF;
      transform: translateY(-2px);
      box-shadow: 0 12px 28px -4px rgba(0, 206, 168, 0.55);
    }

    .btn-brand-cta:active {
      transform: translateY(0);
    }

    .card-bottom-redirect {
      margin-top: 24px;
      text-align: center;
      font-size: 14px;
      color: var(--slate-500);
    }

    .card-bottom-redirect a {
      color: var(--brand-navy);
      font-weight: 800;
      text-decoration: none;
      margin-left: 4px;
      transition: color 0.15s;
    }

    .card-bottom-redirect a:hover {
      color: var(--brand-teal);
      text-decoration: underline;
    }

    /* Responsive OTP Boxes */
    .otp-flex-grid {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 10px;
      margin: 24px 0 16px 0;
      width: 100%;
    }

    .otp-input-square {
      width: 52px;
      height: 56px;
      font-size: 22px;
      font-weight: 800;
      text-align: center;
      border: 2px solid var(--slate-200);
      border-radius: var(--radius-md);
      background: var(--slate-50);
      color: var(--brand-navy);
      outline: none;
      transition: all 0.2s;
    }

    .otp-input-square:focus {
      border-color: var(--brand-teal);
      background: #FFFFFF;
      box-shadow: 0 0 0 4px var(--brand-teal-glow);
    }

    .otp-timer-text {
      text-align: center;
      font-size: 13px;
      color: var(--slate-500);
      margin-bottom: 22px;
    }

    .otp-timer-text strong {
      color: #DC2626;
    }

    /* Floating Trust Badges Below Card */
    .trust-footer-strip {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 18px;
      margin-top: 24px;
      flex-wrap: wrap;
      width: 100%;
    }

    .trust-capsule {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 12px;
      font-weight: 600;
      color: #FFFFFF;
      background: rgba(15, 27, 46, 0.75);
      backdrop-filter: blur(10px);
      border: 1px solid rgba(255, 255, 255, 0.16);
      padding: 6px 14px;
      border-radius: var(--radius-full);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }

    .trust-capsule i {
      color: var(--brand-teal);
      font-size: 13px;
    }

    /* Terms Modal Overlay & Content */
    .terms-backdrop-layer {
      position: fixed;
      inset: 0;
      background: rgba(11, 21, 38, 0.75);
      backdrop-filter: blur(6px);
      z-index: 2000;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .terms-backdrop-layer.active {
      display: flex;
    }

    .terms-dialog-window {
      width: 100%;
      max-width: 600px;
      background: #FFFFFF;
      border-radius: var(--radius-lg);
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
      overflow: hidden;
      display: flex;
      flex-direction: column;
      max-height: 85vh;
      animation: modalPop 0.25s ease-out;
    }

    @keyframes modalPop {
      from { opacity: 0; transform: translateY(16px) scale(0.98); }
      to { opacity: 1; transform: translateY(0) scale(1); }
    }

    .terms-dialog-header {
      padding: 18px 24px;
      background: var(--slate-50);
      border-bottom: 1px solid var(--slate-200);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .terms-dialog-header h3 {
      font-size: 17px;
      font-weight: 800;
      color: var(--brand-navy);
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .terms-dialog-header h3 i {
      color: var(--brand-teal);
    }

    .terms-dialog-body {
      padding: 24px;
      overflow-y: auto;
      font-size: 13.5px;
      line-height: 1.6;
      color: var(--slate-700);
    }

    .terms-dialog-footer {
      padding: 16px 24px;
      border-top: 1px solid var(--slate-200);
      background: var(--slate-50);
      display: flex;
      justify-content: flex-end;
      gap: 12px;
    }

    .btn-modal-dismiss {
      padding: 9px 18px;
      border-radius: 10px;
      background: transparent;
      border: 1px solid var(--slate-300);
      color: var(--slate-600);
      font-weight: 600;
      cursor: pointer;
    }

    .btn-modal-confirm {
      padding: 9px 22px;
      border-radius: 10px;
      background: var(--brand-teal);
      border: none;
      color: var(--brand-navy);
      font-weight: 700;
      cursor: pointer;
    }

    /* Responsive Adjustments */
    @media (max-width: 540px) {
      .luxury-login-card {
        padding: 32px 24px;
        border-radius: 20px;
      }
      .card-brand-img {
        max-width: 190px;
      }
      .card-brand-header h2 {
        font-size: 22px;
      }
      .otp-flex-grid {
        gap: 6px;
      }
      .otp-input-square {
        width: calc(100% / 6 - 5px);
        height: 48px;
        font-size: 18px;
      }
      .top-concept-bar {
        padding: 8px 14px;
      }
      .concept-nav-links {
        width: 100%;
        overflow-x: auto;
      }
    }
  </style>
</head>
<body>

  <!-- Top Concept Navigation Header -->
  <header class="top-concept-bar">
    <div class="concept-title-pill">
      <i class="fas fa-gem"></i> Concept 2: Centered Glassmorphic Showcase
    </div>

    <nav class="concept-nav-links" aria-label="Layout Switcher">
      <a href="login" class="concept-nav-btn"><i class="fas fa-columns"></i> Concept 1 (Split)</a>
      <a href="demo-login-v2.php" class="concept-nav-btn active"><i class="fas fa-compress-arrows-alt"></i> Concept 2 (Centered Glass)</a>
      <a href="demo-login-v3.php" class="concept-nav-btn"><i class="fas fa-image"></i> Concept 3 (Editorial Photo)</a>
    </nav>
  </header>

  <!-- Architectural Background Layer -->
  <div class="hero-photo-backdrop"></div>
  <div class="lighting-flare-top"></div>

  <!-- Perfectly Centered Login Container -->
  <main class="viewport-center-stage">
    <div class="centered-card-wrapper">
      
      <!-- Luxury Glass Login Card -->
      <div class="luxury-login-card">
        
        <!-- ============================================== -->
        <!-- SCREEN 1: EMAIL ENTRY                          -->
        <!-- ============================================== -->
        <div id="screenEmailView">
          <div class="card-brand-header">
            <div class="card-logo-container">
              <img src="public/images/logo.png" alt="AssuredRent Logo" class="card-brand-img">
            </div>
            
            <div class="portal-badge">
              <i class="fas fa-shield-alt"></i> Official Authentication Portal
            </div>
            
            <h2>Welcome Back</h2>
            <p>Enter your email address to receive your 6-digit one-time access code.</p>
          </div>

          <form id="centeredLoginForm" onsubmit="event.preventDefault(); transitionToOtp();">
            <div class="form-row-modern">
              <label class="label-modern" for="centered_email">Email Address</label>
              <div class="input-box-modern">
                <input type="email" id="centered_email" class="input-field-modern" placeholder="name@example.com" value="landlord@assuredrent.ca" required autofocus>
                <i class="fas fa-envelope icon-left"></i>
              </div>
            </div>

            <div class="terms-check-row">
              <div class="terms-check-box checked" id="cbTermsCentered" onclick="toggleCheckbox('cbTermsCentered')">
                <i class="fas fa-check"></i>
              </div>
              <div>
                I agree and accept the <a href="javascript:void(0)" class="terms-link-act" onclick="openTermsModal()">Terms &amp; Conditions</a> &amp; PIPEDA Privacy Policy.
              </div>
            </div>

            <button type="submit" class="btn-brand-cta">
              <span>Send OTP Code</span>
              <i class="fas fa-arrow-right"></i>
            </button>
          </form>

          <div class="card-bottom-redirect">
            Don’t have an AssuredRent account? 
            <a href="demo-auth.php">Register here</a>
          </div>
        </div>

        <!-- ============================================== -->
        <!-- SCREEN 2: OTP VERIFICATION                     -->
        <!-- ============================================== -->
        <div id="screenOtpView" style="display:none;">
          <div class="card-brand-header">
            <div class="card-logo-container">
              <img src="public/images/logo.png" alt="AssuredRent Logo" class="card-brand-img">
            </div>

            <div class="portal-badge">
              <i class="fas fa-key"></i> Two-Factor Verification
            </div>

            <h2>Verify Access Code</h2>
            <p>Enter the 6-digit OTP code sent to <strong id="userEmailEcho" style="color:var(--brand-navy);">landlord@assuredrent.ca</strong></p>
          </div>

          <form onsubmit="event.preventDefault(); alert('Authentication successful! Redirecting to AssuredRent dashboard...');">
            <div class="otp-flex-grid">
              <input type="text" maxlength="1" class="otp-input-square" value="4" autofocus oninput="handleOtpStep(this)">
              <input type="text" maxlength="1" class="otp-input-square" value="8" oninput="handleOtpStep(this)">
              <input type="text" maxlength="1" class="otp-input-square" value="2" oninput="handleOtpStep(this)">
              <input type="text" maxlength="1" class="otp-input-square" value="9" oninput="handleOtpStep(this)">
              <input type="text" maxlength="1" class="otp-input-square" value="" oninput="handleOtpStep(this)">
              <input type="text" maxlength="1" class="otp-input-square" value="" oninput="handleOtpStep(this)">
            </div>

            <div class="otp-timer-text">
              Didn't receive code? Resend in <strong>00:45</strong>
            </div>

            <button type="submit" class="btn-brand-cta">
              <span>Verify &amp; Enter Dashboard</span>
              <i class="fas fa-check-circle"></i>
            </button>
          </form>

          <div class="card-bottom-redirect">
            Entered wrong email? 
            <a href="javascript:void(0)" onclick="transitionToEmail()">Change Email Address</a>
          </div>
        </div>

      </div>

      <!-- Trust Badges Floating Below Card -->
      <div class="trust-footer-strip">
        <div class="trust-capsule"><i class="fas fa-shield-check"></i> Canada Post Verified</div>
        <div class="trust-capsule"><i class="fas fa-lock"></i> 256-Bit SSL Encrypted</div>
        <div class="trust-capsule"><i class="fas fa-balance-scale"></i> PIPEDA &amp; LTB Compliant</div>
      </div>

    </div>
  </main>

  <!-- Terms & Conditions Dialog Modal -->
  <div id="termsModalCentered" class="terms-backdrop-layer" onclick="if(event.target===this) closeTermsModal()">
    <div class="terms-dialog-window">
      <div class="terms-dialog-header">
        <h3><i class="fas fa-file-signature"></i> AssuredRent Terms &amp; Compliance</h3>
        <button onclick="closeTermsModal()" style="background:none; border:none; font-size:22px; cursor:pointer; color:var(--slate-400);">&times;</button>
      </div>
      <div class="terms-dialog-body">
        <p style="margin-bottom:14px;"><strong>1. Purpose of Software:</strong> This platform assists Canadian landlords and tenants in accessing lawful tenancy verification and Landlord and Tenant Board (LTB) public records for legitimate residential leasing matters.</p>
        <p style="margin-bottom:14px;"><strong>2. Privacy &amp; PIPEDA Compliance:</strong> Users confirm that any information accessed adheres strictly to federal and provincial Canadian privacy legislation.</p>
        <p><strong>3. Data Security:</strong> All user authentication and document transactions are protected with end-to-end encryption protocols.</p>
      </div>
      <div class="terms-dialog-footer">
        <button type="button" class="btn-modal-dismiss" onclick="closeTermsModal()">Cancel</button>
        <button type="button" class="btn-modal-confirm" onclick="acceptTermsModal()">I Agree &amp; Accept</button>
      </div>
    </div>
  </div>

  <script>
    function transitionToOtp() {
      const emailInput = document.getElementById('centered_email').value;
      if (emailInput) {
        document.getElementById('userEmailEcho').textContent = emailInput;
      }
      document.getElementById('screenEmailView').style.display = 'none';
      document.getElementById('screenOtpView').style.display = 'block';
    }

    function transitionToEmail() {
      document.getElementById('screenOtpView').style.display = 'none';
      document.getElementById('screenEmailView').style.display = 'block';
    }

    function toggleCheckbox(id) {
      document.getElementById(id).classList.toggle('checked');
    }

    function openTermsModal() {
      document.getElementById('termsModalCentered').classList.add('active');
    }

    function closeTermsModal() {
      document.getElementById('termsModalCentered').classList.remove('active');
    }

    function acceptTermsModal() {
      document.getElementById('cbTermsCentered').classList.add('checked');
      closeTermsModal();
    }

    function handleOtpStep(el) {
      if (el.value.length === 1 && el.nextElementSibling) {
        el.nextElementSibling.focus();
      }
    }
  </script>
</body>
</html>
