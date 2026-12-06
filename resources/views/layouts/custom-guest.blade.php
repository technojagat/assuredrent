<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>@yield('title', 'Welcome') | AssuredRent</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="{{ \App\Support\Settings::faviconUrl() }}">
  
  <!-- Modern Google Fonts & FontAwesome -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="{{asset('public/admin/plugins/select2/css/select2.min.css')}}">
  <link rel="stylesheet" href="{{asset('public/admin/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css')}}">

  <style>
    :root {
      /* Brand Palette derived from logo.png */
      --brand-navy: #1C2E4A;
      --brand-navy-dark: #0B1526;
      --brand-navy-card: #132136;
      --brand-navy-light: #2A4368;
      
      --brand-teal: #00CEA8;
      --brand-teal-dark: #00B894;
      --brand-teal-light: #E6FAF6;
      --brand-teal-glow: rgba(0, 206, 168, 0.28);

      --bg-white: #FFFFFF;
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
      min-height: 100%;
      font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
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

    /* Fixed High-Resolution Architectural Photography Backdrop */
    .hero-photo-backdrop {
      position: fixed;
      inset: 0;
      background-image: 
        radial-gradient(circle at top center, rgba(0, 206, 168, 0.15) 0%, transparent 60%),
        linear-gradient(145deg, rgba(11, 21, 38, 0.86) 0%, rgba(20, 35, 58, 0.80) 50%, rgba(11, 21, 38, 0.92) 100%),
        url('https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=2000&q=85');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      z-index: 1;
    }

    /* Ambient Lighting Flare */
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

    /* Viewport Center Stage */
    /* update by tanmay das 01-09-26 — flex:1 (basis 0) + min-height:100vh clamped this
       to the viewport, so a taller card (e.g. register/details) overflowed both ways and
       justify-content:center pushed its top above the scrollable area, out of reach.
       flex:1 0 auto lets it grow with its content; the wrapper's auto margins keep the
       card centred only while there is spare room. */
    .viewport-center-stage {
      position: relative;
      z-index: 10;
      flex: 1 0 auto;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: flex-start;
      padding: 40px 20px;
      min-height: 100vh;
    }

    .centered-card-wrapper {
      width: 100%;
      max-width: 520px;
      margin: auto 0;
      display: flex;
      flex-direction: column;
      align-items: center;
      animation: fadeInUp 0.5s ease-out;
    }

    /* Wider container for multi-field forms like register-details */
    .centered-card-wrapper.wrapper-wide {
      max-width: 860px;
    }

    @keyframes fadeInUp {
      from { opacity: 0; transform: translateY(18px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* Glassmorphic Auth Card */
    .glass-auth-card {
      width: 100%;
      background: rgba(255, 255, 255, 0.97);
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
      margin-bottom: 14px;
    }

    .brand-logo-frame img {
      height: 55px;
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

    /* Form Fields */
    .form-group {
      position: relative;
      margin-bottom: 18px;
    }

    .form-group input, 
    .form-group select {
      width: 100%;
      height: 50px;
      padding: 0 16px 0 44px;
      font-family: inherit;
      font-size: 14.5px;
      font-weight: 500;
      color: var(--brand-navy) !important;
      background: var(--slate-50);
      border: 1.5px solid var(--slate-200);
      border-radius: var(--radius-md);
      outline: none;
      transition: all 0.2s ease;
    }

    .form-group input:focus, 
    .form-group select:focus {
      background: #FFFFFF;
      border-color: var(--brand-teal);
      box-shadow: 0 0 0 4px var(--brand-teal-glow);
    }

    .form-group i {
      position: absolute;
      left: 16px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--slate-400);
      font-size: 15px;
      z-index: 5;
      pointer-events: none;
      transition: color 0.2s;
    }

    .form-group:focus-within i {
      color: var(--brand-teal-dark);
    }

    /* Buttons */
    .btn {
      width: 100%;
      height: 50px;
      background: var(--brand-navy); /* add/update by tanmay das 27-10-26: primary buttons navy (were teal) */
      color: #FFFFFF;
      border: none;
      border-radius: var(--radius-md);
      font-family: inherit;
      font-size: 15px;
      font-weight: 800;
      cursor: pointer;
      box-shadow: 0 8px 20px -4px rgba(28, 46, 74, 0.35);
      transition: all 0.25s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }

    .btn:hover {
      background: var(--brand-navy-light);
      color: #FFFFFF;
      transform: translateY(-1px);
      box-shadow: 0 12px 24px -4px rgba(28, 46, 74, 0.45);
    }

    .btn:active {
      transform: translateY(0);
    }

    .form-check {
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 18px 0;
      font-size: 13px;
      color: var(--slate-600);
      line-height: 1.45;
    }

    .form-check input[type="checkbox"] {
      width: 17px;
      height: 17px;
      accent-color: var(--brand-teal);
      cursor: pointer;
      margin-top: 2px;
    }

    .termslink {
      color: var(--brand-navy);
      font-weight: 700;
      text-decoration: underline;
      cursor: pointer;
    }

    .termslink:hover {
      color: var(--brand-teal-dark);
    }

    .form-links {
      text-align: center;
      margin-top: 22px;
      font-size: 13.5px;
      color: var(--slate-500);
    }

    .form-links a {
      color: var(--brand-navy);
      font-weight: 800;
      text-decoration: none;
      margin-left: 4px;
    }

    .form-links a:hover {
      color: var(--brand-teal-dark);
      text-decoration: underline;
    }

    .alert {
      font-size: 13.5px;
      padding: 12px 16px;
      margin-bottom: 18px;
      border-radius: var(--radius-md);
      font-weight: 600;
    }
    .alert-danger { background: #FEF2F2; color: #DC2626; border: 1px solid #FECACA; }
    .alert-success { background: #F0FDF4; color: #16A34A; border: 1px solid #BBF7D0; }
    .text-danger { font-size: 12.5px; margin-top: 4px; color: #DC2626; font-weight: 600; }

    /* Trust Capsules */
    .trust-capsules-row {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 16px;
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

    /* Terms Modal Window */
    .modal-overlay { 
      position: fixed; 
      inset: 0; 
      background: rgba(11, 21, 38, 0.75); 
      backdrop-filter: blur(8px);
      display: none; 
      align-items: flex-start; 
      justify-content: center; 
      overflow-y: auto;
      padding: 20px; 
      z-index: 9999; 
    }
    .modal-overlay.active { display: flex; }
    .modal-content {
      width: 100%; 
      max-width: 620px; 
      margin: auto; 
      background: #FFFFFF; 
      color: var(--slate-900); 
      border-radius: var(--radius-lg); 
      padding: 0; 
      position: relative;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35);
      overflow: hidden;
    }
    .modal-header-top {
      padding: 18px 24px;
      border-bottom: 1px solid var(--slate-200);
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: var(--slate-50);
    }
    .modal-header-top h3 {
      font-size: 17px;
      font-weight: 800;
      color: var(--brand-navy);
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .modal-header-top h3 i {
      color: var(--brand-teal);
    }
    .modal-close { 
      border: 0; 
      background: transparent; 
      font-size: 22px; 
      line-height: 1; 
      cursor: pointer; 
      color: var(--slate-400); 
      transition: color 0.15s;
    }
    .modal-close:hover { color: var(--brand-navy); }
    .modal-body { 
      max-height: 55vh; 
      overflow: auto; 
      padding: 22px 24px; 
      font-size: 13.5px;
      line-height: 1.6;
      color: var(--slate-700);
    }
    .modal-actions { 
      display: flex; 
      gap: 10px; 
      padding: 16px 24px; 
      justify-content: flex-end; 
      border-top: 1px solid var(--slate-200);
      background: var(--slate-50);
    }
    .btn.btn-outline { 
      background: #d6d6d4; /* add/update by tanmay das 27-10-26: secondary (Cancel / Close) */ 
      color: var(--brand-navy); 
      border: 1px solid #d6d6d4; 
      box-shadow: none;
      width: auto;
      padding: 9px 18px;
      font-size: 13.5px;
    }
    .btn.btn-outline:hover { background: #c6c6c3; color: var(--brand-navy); }
    .modal-actions .btn {
      width: auto;
      padding: 9px 22px;
      font-size: 13.5px;
    }

    .modal-body ol, .modal-body ul { margin: 0 0 1rem 1.25rem; padding-left: 1.25rem; }
    .modal-body ol { list-style-type: decimal; }
    .modal-body ul { list-style-type: disc; }
    .modal-body li { margin: 0.5rem 0; line-height: 1.5; }
    .modal-body strong { color: var(--brand-navy); }

    @media (max-width: 520px) {
      .glass-auth-card { padding: 30px 20px; }
      .viewport-center-stage { padding: 24px 12px; }
    }
  </style>

  @stack('styles')
</head>
<body>

  <!-- Fixed Backdrop Photography Layer -->
  <div class="hero-photo-backdrop"></div>
  <div class="lighting-flare-top"></div>

  <!-- Viewport Center Stage -->
  <main class="viewport-center-stage">
    <div class="centered-card-wrapper @yield('wrapper-class', '')">
      
      <!-- Glassmorphic Card -->
      <div class="glass-auth-card">
        <div class="card-top-accent-line"></div>
        @yield('form')
      </div>

      <!-- Trust Capsules -->
      <?php /* <div class="trust-capsules-row">
        <div class="trust-capsule">
          <i class="fas fa-shield-alt"></i> 256-Bit SSL Encrypted
        </div>
        <div class="trust-capsule">
          <i class="fas fa-map-marker-alt"></i> Canada Post Verified
        </div>
        <div class="trust-capsule">
          <i class="fas fa-balance-scale"></i> PIPEDA &amp; LTB Compliant
        </div>
      </div> */ ?>

    </div>
  </main>

  <!-- Terms & Conditions Modal -->
  <div id="termsModal" class="modal-overlay" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="termsTitle">
    <div class="modal-content" role="document">
      <div class="modal-header-top">
        <h3 id="termsTitle"><i class="fas fa-file-signature"></i> Acknowledgement and Terms &amp; Conditions</h3>
        <button class="modal-close" id="closeTerms" aria-label="Close">&times;</button>
      </div>

      <div class="modal-body">
        <ol class="tandc">
          <li>
            <strong>Purpose of the Software</strong>
            <p>
              This software is provided as a tool to assist landlords in accessing publicly available information from the Landlord and Tenant Board (LTB) of Canada for lawful purposes only.
              It is not affiliated with, endorsed by, or operated on behalf of the LTB or any government authority.
            </p>
          </li>

          <li>
            <strong>User Acknowledgement</strong>
            <p>By using this software, you (“the User” or “Landlord”) acknowledge and agree that:</p>
            <ul>
              <li>
                You are solely responsible for ensuring that any search, access, or use of tenant-related information complies with all applicable federal, provincial, and municipal laws, including but not limited to the Personal Information Protection and Electronic Documents Act (PIPEDA) and applicable provincial privacy legislation.
              </li>
              <li>
                You will only use tenant information for legitimate purposes directly related to tenancy matters, such as screening, tenancy management, or dispute resolution.
              </li>
              <li>
                You understand that misuse of tenant information may result in legal liability, including potential penalties under privacy and tenancy laws.
              </li>
            </ul>
          </li>

          <li>
            <strong>Permitted Use</strong>
            <ul>
              <li>The software may only be used to obtain information that is legally accessible through the LTB or related public sources.</li>
              <li>Information obtained shall not be sold, shared, distributed, or used for harassment, discrimination, or any unlawful activity.</li>
              <li>You agree not to use the software to conduct background checks, surveillance, or investigations beyond the scope permitted by law.</li>
            </ul>
          </li>

          <li>
            <strong>Accuracy and Limitation of Liability</strong>
            <ul>
              <li>The software retrieves information from third-party public databases. The accuracy, completeness, or timeliness of such data cannot be guaranteed.</li>
              <li>The developers, owners, and operators of this software are not responsible for errors, omissions, or any damages arising from reliance on the information retrieved.</li>
              <li>Decisions regarding tenancy, rental agreements, or legal actions should not be made solely based on this software. Users are encouraged to seek independent verification and legal advice.</li>
            </ul>
          </li>

          <li>
            <strong>Privacy and Data Protection</strong>
            <ul>
              <li>You agree to safeguard any tenant information obtained and use it only for the stated lawful purposes.</li>
              <li>You will comply with applicable privacy legislation and ensure that personal information is stored, handled, and disposed of securely.</li>
              <li>The software does not retain or store tenant search results beyond the duration of the active session, unless explicitly required and consented to by the user.</li>
            </ul>
          </li>

          <li>
            <strong>Compliance with Law</strong>
            <ul>
              <li>You agree to comply with all applicable Canadian laws, including tenancy laws, human rights legislation, and privacy laws, when using this software.</li>
              <li>Any misuse of the software for unlawful purposes may result in suspension of access, reporting to regulatory authorities, and potential legal action.</li>
            </ul>
          </li>

          <li>
            <strong>No Affiliation Disclaimer</strong>
            <p>
              This software is an independent tool and is not affiliated with, sponsored by, or officially connected to the Landlord and Tenant Board (LTB), the Government of Ontario, or any other governmental body in Canada.
            </p>
          </li>

          <li>
            <strong>Acceptance of Terms</strong>
            <p>By accessing or using this software, you confirm that you:</p>
            <ul>
              <li>Have read, understood, and agreed to these Terms and Conditions.</li>
              <li>Accept full responsibility for your use of the software and any consequences thereof.</li>
              <li>Release the developers, owners, and operators of the software from any liability arising out of misuse, reliance on retrieved data, or breach of applicable law.</li>
            </ul>
          </li>
        </ol>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn btn-outline" id="declineTermsBtn">Cancel</button>
        <button type="button" class="btn" id="acceptTermsBtn">Accept Terms</button>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="{{asset('public/admin/plugins/select2/js/select2.full.min.js')}}"></script>

  @stack('custom-script')

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      document.querySelectorAll('form.disable-on-submit').forEach(function (form) {
        form.addEventListener('submit', function () {
          const btn = form.querySelector('button[type="submit"]');
          if (btn) {
            btn.disabled = true;
            btn.dataset.originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
          }
        });
      });
    });
  </script>

  <script>
    (function () {
      const modal      = document.getElementById('termsModal');
      const closeBtn   = document.getElementById('closeTerms');
      const acceptBtn  = document.getElementById('acceptTermsBtn');
      const declineBtn = document.getElementById('declineTermsBtn');

      let ctx = { form: null, checkbox: null, link: null, submitBtn: null };

      function findContextFrom(el) {
        const form = el.closest('form');
        const checkbox = form ? form.querySelector('input[name="terms"][type="checkbox"]') : null;
        const link = form ? form.querySelector('#showTerms') : null;
        const submitBtn = form ? form.querySelector('button[type="submit"]') : null;
        ctx = { form, checkbox, link, submitBtn };
      }

      function openModal() {
        if (!ctx.form || !ctx.checkbox) return;
        modal.classList.add('active');
        modal.setAttribute('aria-hidden', 'false');
        acceptBtn.focus();
      }

      function closeModal() {
        modal.classList.remove('active');
        modal.setAttribute('aria-hidden', 'true');
        if (ctx.link) ctx.link.focus();
      }

      function acceptTerms() {
        if (ctx.checkbox) {
          ctx.checkbox.disabled = false;
          ctx.checkbox.checked = true;
        }
        closeModal();
      }

      document.addEventListener('click', function (e) {
        const link = e.target.closest('#showTerms');
        if (link) {
          e.preventDefault();
          findContextFrom(link);
          openModal();
        }
      });

      document.addEventListener('pointerdown', function (e) {
        const cb = e.target.closest('input[name="terms"][type="checkbox"]');
        if (cb && cb.disabled) {
          e.preventDefault();
          findContextFrom(cb);
          openModal();
        }
      }, true);

      document.addEventListener('submit', function (e) {
        const form = e.target;
        const cb = form.querySelector('input[name="terms"][type="checkbox"][required]');
        if (cb && cb.disabled) {
          e.preventDefault();
          e.stopPropagation();

          const btn = form.querySelector('button[type="submit"]');
          if (btn && btn.disabled) {
            btn.disabled = false;
            btn.innerHTML = btn.dataset.originalText || 'Send OTP';
          }

          findContextFrom(cb);
          openModal();
        }
      }, true);

      closeBtn.addEventListener('click', closeModal);
      declineBtn.addEventListener('click', closeModal);
      modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });
      acceptBtn.addEventListener('click', acceptTerms);
    })();
  </script>
</body>
</html>
