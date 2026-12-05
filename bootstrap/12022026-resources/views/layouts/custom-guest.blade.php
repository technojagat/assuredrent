<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>@yield('title', 'Welcome') | AssuredRent</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="{{asset('public/images/favicon.png')}}">
  <!-- Google Fonts & FontAwesome -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="{{asset('public/admin/plugins/select2/css/select2.min.css')}}">
  <link rel="stylesheet" href="{{asset('public/admin/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css')}}">

  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body, html { height: 100%; font-family: 'Inter', sans-serif; overflow: hidden; }

    .termslink:active, .termslink:visited { outline: none!important; border:none!important; }
    .login-wrapper { display: flex; height: 100vh; }
    .left-panel {
      width: 40%;
      background: linear-gradient(135deg, #1c79c7, #006ac3);
      display: flex; align-items: center; justify-content: center;
      padding: 30px; color: #fff; text-align: center;
    }
    .left-panel img { max-width: 80%; height: auto; }
    .right-panel { width: 60%; background: #fff; display: flex; flex-direction: column; overflow-y: auto; }
    .form-container { padding: 40px; display: flex; justify-content: center; align-items: center; height: 100%; overflow-y: auto; }
    .form-box h2 { font-size: 24px; font-weight: 600; margin-bottom: 8px; }
    .form-group { position: relative; margin-bottom: 20px; }
    .form-group input, .form-group select {
      width: 100%; padding: 12px 15px 12px 45px; font-size: 15px; border-radius: 8px; border: 1px solid #ccc; outline: none;
    }
    .form-group i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #888; z-index: 9999; }
    .select2-dropdown { z-index: 9999 !important; }
    .select2-container { width: 100% !important; }
    .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow b{ top: 0!important; }
    .form-links { margin-top: 20px; text-align: center; font-size: 14px; }
    .alert { font-size: 14px; padding: 10px; margin-bottom: 10px; border-radius: 6px; }
    .alert-danger { background: #fdd; color: #c00; }
    .alert-success { background: #dfd; color: #090; }
    .text-danger { font-size: 13px; margin-top: 4px; color: #c00; }
    #resendBtn:disabled { opacity: 0.5; cursor: not-allowed; }
    .form-box { max-width: 500px; width: 100%; background: #1c79c7; padding: 30px 20px; border-radius: 10px; }
    .form-box, .form-box a{ color: #fff; }
    .form-box p, .form-links a { font-size: 14px; color: #d5d5d5; margin-bottom: 25px; text-decoration: none; }
    .form-box .logo {
      font-size: 24px; font-weight: bold; color: #6A5AE0; margin-bottom: 10px; text-align: center;
      border-bottom: 1px solid rgb(255 255 255 / 34%); padding-bottom: 15px;
    }
    .logo img{ max-width: 200px; height: auto; }
    .btn {
      width: 100%; padding: 12px; background-color: rgb(3 79 143); color: #fff; border: none; border-radius: 8px;
      font-size: 16px; font-weight: bold; cursor: pointer; transition: background 0.3s ease;
    }
    .btn:hover{ background-color: rgb(0 46 84); }
    .theme-tag-line{ font-size: 20px; text-align: center; color: #fff; line-height: 2; }
    .theme-tag-line span { color: #ffbf00; font-weight: bold; }
    a:hover { color: #fff; }

    /* Select2 alignment */
    .select2-container .select2-selection--single { height: 42px; border: 1px solid #ccc; border-radius: 8px; display: flex; align-items: center; }
    .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered { line-height: 42px; padding-left: 45px; font-size: 15px; }
    .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow { height: 42px; }
    .form-group { position: relative; }
    .form-group i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #888; pointer-events: none; }
    .form-group input, .form-group select, .select2-container--bootstrap4 .select2-selection__rendered, .select2-results__option { color: #000 !important; }
    .form-group input::placeholder { color: #666 !important; }
    .select2-search__field::placeholder { color: #666 !important; }
    .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered { line-height: 42px !important; }

    /* Modal */
    .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: none; align-items: center; justify-content: center; padding: 20px; z-index: 9999; }
    .modal-overlay.active { display: flex; }
    .modal-content {
      width: 100%; max-width: 640px; background: #fff; color: #111; border-radius: 12px; padding: 24px 20px; position: relative;
      box-shadow: 0 20px 40px rgba(0,0,0,0.3);
    }
    .modal-close { position: absolute; top: 10px; right: 12px; border: 0; background: transparent; font-size: 28px; line-height: 1; cursor: pointer; color: #555; }
    .modal-body { max-height: 55vh; overflow: auto; margin-top: 10px; }
    .modal-body p, .modal-body li { color: #333; }
    .modal-actions { display: flex; gap: 10px; margin-top: 18px; justify-content: flex-end; }
    .btn.btn-outline { background: transparent; color: #034f8f; border: 1px solid #034f8f; }
    .btn.btn-outline:hover { background: #e9f2f9; }

    /* List spacing inside modal */
    .modal-body ol,
    .modal-body ul {
      margin: 0 0 1rem 1.25rem;
      padding-left: 1.25rem;
      list-style-position: outside;
    }
    .modal-body ol { list-style-type: decimal; }
    .modal-body ul { list-style-type: disc; }
    .modal-body li { margin: 0.5rem 0; line-height: 1.5; }
    .modal-body li > ul,
    .modal-body li > ol { margin-top: 0.5rem; }
    .modal-body li::marker { font-weight: 600; }
    .modal-body .tandc { margin-left: 1.25rem; padding-left: 1.25rem; list-style: decimal; }
    .modal-body .tandc > li { margin: 0.5rem 0; }

    /* --- Mobile-first responsiveness --- */
    @media (max-width: 768px) {
      /* Make the page scrollable and the form full width */
      html, body { overflow: auto !important; height: auto !important; }
      .login-wrapper { flex-direction: column; height: auto !important; min-height: 100vh; }
      .left-panel { display: none !important; }
      .right-panel { width: 100% !important; height: auto !important; min-height: 100vh; overflow: visible !important; }
      .form-container { 
        height: auto !important; min-height: unset !important; padding: 16px !important; 
      }
      .form-box { 
        max-width: none !important;
      width: 100% !important;
      }

    }
  </style>

  @stack('styles')
</head>
<body>
  <div class="login-wrapper">
    <div class="left-panel">
      <div>
        <div class="theme-tag-line">
          "Smart Solutions for Home Seekers"<br/>
          Find It, Love It, <span>Rent It...!</span>
        </div>
        <img src="{{ asset('public/images/login.png') }}" alt="Illustration">
      </div>
    </div>
    <div class="right-panel">
      <div class="form-container">
        <div class="form-box">
          @yield('form')
        </div>
      </div>
    </div>
  </div>

  <!-- Terms Modal -->
  <div id="termsModal" class="modal-overlay" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="termsTitle">
    <div class="modal-content" role="document">
      <button class="modal-close" id="closeTerms" aria-label="Close">&times;</button>

      <h3 id="termsTitle">Acknowledgement and Terms &amp; Conditions</h3>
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
        <button type="button" class="btn" id="acceptTermsBtn">Accept</button>
        <button type="button" class="btn btn-outline" id="declineTermsBtn">Cancel</button>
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
            btn.dataset.originalText = btn.textContent;
            btn.textContent = 'Loading...';
          }
        });
      });
    });
  </script>

  <script>
    $(function () {
      $('.select2').select2();
      $('.select2bs4').select2({
        theme: 'bootstrap4',
        width: '100%',
        placeholder: function(){ return $(this).find('option:first').text(); },
        allowClear: false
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
            btn.textContent = btn.dataset.originalText || btn.textContent || 'Submit';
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
