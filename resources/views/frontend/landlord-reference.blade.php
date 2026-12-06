{{-- add/update by tanmay das 07-10-26: public, no-login page a tenant's current landlord reaches from the "Reply"
     button in the reference-request email. States: form (rate 0-10) -> otp (enter the emailed code) -> already
     (answered; shown on any later visit too). Standalone Bootstrap 5 page, like the other public pages. --}}
<!DOCTYPE html>
<html lang="en" class="h-100">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Tenant Reference | Assured Rent</title>
  <link rel="icon" href="{{ \App\Support\Settings::faviconUrl() }}" type="image/png" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="{{ asset('public/frontend/style.css') }}" rel="stylesheet">
  <style>
    .ref-card { border: 0; border-radius: 1rem; box-shadow: 0 2px 14px rgba(15, 23, 42, .08); }
    .ref-tenant { background: #f1f8f6; border: 1px solid #cfe9e3; border-radius: .75rem; padding: .9rem 1rem; }
    .ref-q { padding: 1rem 0; border-bottom: 1px solid #e9edf2; }
    .ref-q:last-of-type { border-bottom: 0; }
    .ref-q legend { font-size: 1rem; font-weight: 600; color: #1C2E4A; margin-bottom: .6rem; float: none; }
    /* 0-10 scale: 11 radio "chips", wrapping on narrow screens */
    .ref-scale { display: flex; flex-wrap: wrap; gap: .35rem; }
    .ref-scale input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .ref-scale label { min-width: 2.5rem; height: 2.5rem; display: inline-flex; align-items: center; justify-content: center;
                       border: 1px solid #c9d2dc; border-radius: .5rem; font-weight: 600; color: #1C2E4A; cursor: pointer;
                       background: #fff; user-select: none; }
    .ref-scale label:hover { border-color: #13806b; background: #eef8f5; }
    .ref-scale input:checked + label { background: #13806b; border-color: #13806b; color: #fff; }
    .ref-scale input:focus-visible + label { outline: 3px solid #13806b; outline-offset: 2px; }
    .ref-q.is-invalid .ref-scale label { border-color: #dc3545; }
    .otp-input { font-size: 1.6rem; letter-spacing: .5rem; text-align: center; max-width: 14rem; }
  </style>
</head>
<body class="d-flex flex-column min-vh-100 bg-light">

  <header class="bg-white header-blur">
    <nav class="navbar navbar-light container-fluid px-3 py-2">
      <a class="navbar-brand d-flex align-items-center" href="{{ route('home') }}" aria-label="Go to home">
        <img src="{{ \App\Support\Settings::logoUrl() }}" alt="Assured Rent" height="50" class="me-2">
      </a>
    </nav>
    <div class="header-divider"></div>
  </header>

  <main class="flex-grow-1 py-4">
    <div class="container px-3">
      <div class="row justify-content-center">
        <div class="col-lg-8">
          <div class="card ref-card p-3 p-md-4 bg-white">

            <h1 class="h4 mb-1">Tenant Reference</h1>
            <p class="text-muted mb-3">Requested by AssuredRent as part of tenant verification.</p>

            <div class="ref-tenant mb-3">
              <div class="small text-muted">Tenant</div>
              <div class="fw-bold fs-5">{{ $tenantName }}</div>
              @if($tenantId)<div class="small">Tenant ID: <strong>{{ $tenantId }}</strong></div>@endif
            </div>

            @foreach(['success' => 'success', 'info' => 'info', 'error' => 'danger'] as $flash => $variant)
              @if(session($flash))
                <div class="alert alert-{{ $variant }}" role="{{ $variant === 'danger' ? 'alert' : 'status' }}">{{ session($flash) }}</div>
              @endif
            @endforeach

            @if($state === 'already')
              {{-- answered: shown on every visit after the reference was submitted --}}
              <div class="text-center py-4">
                <i class="bi bi-check-circle-fill text-success" style="font-size:3.5rem;" aria-hidden="true"></i>
                <h2 class="h4 mt-3">You have already replied</h2>
                <p class="mb-1">Your reference for <strong>{{ $tenantName }}</strong> was submitted on
                  <strong>{{ $ref->submitted_at->format('M j, Y \a\t g:i A') }}</strong>.</p>
                <p class="text-muted mb-0">A reference can be submitted only once. If something needs to change, please contact
                  <a href="mailto:{{ config('mail.from.address') }}">{{ config('mail.from.address') }}</a>.</p>
              </div>

            @elseif($state === 'otp')
              {{-- step 2: confirm with the code emailed to the landlord --}}
              <h2 class="h5">Verify your email</h2>
              <p>Enter the 6-digit code we sent to <strong>{{ $maskedEmail }}</strong>. Your answers are submitted once the code is confirmed.</p>
              <form method="POST" action="{{ route('landlord-reference.verify', $token) }}" class="mb-3" novalidate>
                @csrf
                <label for="otp" class="form-label fw-semibold">Verification code</label>
                <input type="text" id="otp" name="otp" class="form-control otp-input @error('otp') is-invalid @enderror"
                       inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" required autofocus
                       aria-describedby="otpHelp">
                @error('otp')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <div id="otpHelp" class="form-text">The code expires in {{ \App\Models\LandlordReference::OTP_TTL_MINUTES }} minutes. Check your spam folder if you don't see it.</div>
                <button type="submit" class="btn btn-success mt-3 px-4"><i class="bi bi-shield-check me-1"></i> Verify & Submit</button>
              </form>
              <div class="d-flex flex-wrap gap-2">
                <form method="POST" action="{{ route('landlord-reference.resend', $token) }}">
                  @csrf
                  <button type="submit" class="btn btn-outline-secondary btn-sm" id="resendBtn" @if($resendIn > 0) disabled data-wait="{{ $resendIn }}" @endif>
                    Resend code<span id="resendWait">{{ $resendIn > 0 ? " ({$resendIn}s)" : '' }}</span>
                  </button>
                </form>
                <form method="POST" action="{{ route('landlord-reference.edit', $token) }}">
                  @csrf
                  <button type="submit" class="btn btn-link btn-sm">Change my answers</button>
                </form>
              </div>

            @else
              {{-- step 1: the ratings --}}
              <p class="mb-2">Please answer the following on a scale of <strong>0</strong> to <strong>10</strong>. After you submit,
                we'll email a code to <strong>{{ $maskedEmail }}</strong> to confirm it's you.</p>

              @if($errors->any())
                <div class="alert alert-danger" role="alert">Please answer every question with a rating from 0 to 10.</div>
              @endif

              <form method="POST" action="{{ route('landlord-reference.submit', $token) }}" novalidate id="refForm">
                @csrf
                @foreach($questions as $key => $label)
                  @php $current = old("answers.$key", $answers[$key] ?? null); @endphp
                  <fieldset class="ref-q @error("answers.$key") is-invalid @enderror">
                    <legend>{{ $loop->iteration }}. {{ $label }} <span class="text-danger" aria-hidden="true">*</span></legend>
                    <div class="ref-scale" role="radiogroup" aria-label="{{ $label }}">
                      @for($i = 0; $i <= 10; $i++)
                        <input type="radio" id="q_{{ $key }}_{{ $i }}" name="answers[{{ $key }}]" value="{{ $i }}" required
                               @checked($current !== null && (string) $current === (string) $i)>
                        <label for="q_{{ $key }}_{{ $i }}">{{ $i }}</label>
                      @endfor
                    </div>
                    @error("answers.$key")<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                  </fieldset>
                @endforeach

                <div class="ref-q">
                  <label for="comments" class="fw-semibold mb-2" style="color:#1C2E4A;">{{ count($questions) + 1 }}. {{ \App\Models\LandlordReference::COMMENTS_QUESTION }}</label>
                  <textarea id="comments" name="comments" class="form-control @error('comments') is-invalid @enderror" rows="2"
                            maxlength="{{ \App\Models\LandlordReference::COMMENTS_MAX }}" aria-describedby="commentsHelp">{{ old('comments', $comments) }}</textarea>
                  @error('comments')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  <div id="commentsHelp" class="form-text">Optional, up to {{ \App\Models\LandlordReference::COMMENTS_MAX }} characters
                    (<span id="commentsCount">0</span>/{{ \App\Models\LandlordReference::COMMENTS_MAX }})</div>
                </div>

                <button type="submit" class="btn btn-success px-4 mt-2"><i class="bi bi-send me-1"></i> Submit</button>
                <p class="small text-muted mt-3 mb-0">Your answers are used only to verify this tenant's rental history.
                  If you don't know this person or did not rent to them, please let us know at
                  <a href="mailto:{{ config('mail.from.address') }}">{{ config('mail.from.address') }}</a>.</p>
              </form>
            @endif

          </div>
        </div>
      </div>
    </div>
  </main>

  <footer class="mt-auto footer-dark text-white">
    <div class="container px-3 py-3 small text-center">&copy; {{ date('Y') }} AssuredRent.com. All rights reserved.</div>
  </footer>

  <script>
    (function () {
      // comment character count
      var c = document.getElementById('comments'), n = document.getElementById('commentsCount');
      if (c && n) { var u = function () { n.textContent = c.value.length; }; c.addEventListener('input', u); u(); }

      // block submit until every question has a rating, and jump to the first unanswered one
      var f = document.getElementById('refForm');
      if (f) f.addEventListener('submit', function (e) {
        var missing = [].filter.call(f.querySelectorAll('fieldset.ref-q'), function (fs) { return !fs.querySelector('input:checked'); });
        f.querySelectorAll('fieldset.ref-q').forEach(function (fs) { fs.classList.toggle('is-invalid', missing.indexOf(fs) > -1); });
        if (missing.length) {
          e.preventDefault();
          missing[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
          var first = missing[0].querySelector('input'); if (first) first.focus({ preventScroll: true });
        }
      });

      // OTP: digits only; resend countdown
      var o = document.getElementById('otp');
      if (o) o.addEventListener('input', function () { o.value = o.value.replace(/\D/g, '').slice(0, 6); });
      var r = document.getElementById('resendBtn'), w = document.getElementById('resendWait');
      if (r && r.dataset.wait) {
        var left = parseInt(r.dataset.wait, 10);
        var t = setInterval(function () {
          left--; w.textContent = left > 0 ? ' (' + left + 's)' : '';
          if (left <= 0) { r.disabled = false; clearInterval(t); }
        }, 1000);
      }
    })();
  </script>
</body>
</html>
