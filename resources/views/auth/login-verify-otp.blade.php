@extends('layouts.custom-guest')
@section('title', 'Login OTP Verification')

@section('form')
  <div class="logo-header-box">
    <div class="brand-logo-frame">
      <img src="{{ \App\Support\Settings::logoUrl() }}" alt="AssuredRent Logo">
    </div>
    <br>
    <div class="header-badge">
      <i class="fas fa-key"></i> Two-Factor Security
    </div>
    <h1 class="card-main-title">Verify Login Code</h1>
    <p class="card-sub-title">Enter the 6-digit OTP sent to: <strong style="color:var(--brand-navy);">{{ session('login_email') }}</strong></p>
  </div>

  @if(session('error')) <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-1"></i> {{ session('error') }}</div> @endif
  @if(session('success')) <div class="alert alert-success"><i class="fas fa-check-circle me-1"></i> {{ session('success') }}</div> @endif

  <form method="POST" action="{{ route('login.otp.verify') }}" class="disable-on-submit">
    @csrf

    <div class="form-group">
      <i class="fas fa-shield-alt"></i>
      <input type="text" name="otp" placeholder="Enter 6-digit OTP" maxlength="6" style="text-align:center; font-size:19px; font-weight:800; letter-spacing:6px;" required autofocus>
    </div>
    @error('otp') <div class="text-danger" style="margin-top:-10px; margin-bottom:12px;">{{ $message }}</div> @enderror

    <button type="submit" class="btn">
      <span>Verify &amp; Sign In</span>
      <i class="fas fa-check-circle"></i>
    </button>
  </form>

  <!-- Countdown Timer -->
  <div style="margin-top: 20px; text-align: center;">
    <p id="timer" style="font-size: 13.5px; color: var(--slate-500); margin-bottom: 8px;">
      Didn’t receive the OTP? <span id="resend-wrapper">Resend available in <strong id="countdown" style="color: #DC2626; font-weight: 700;">01:00</strong></span>
    </p>
  </div>

  <!-- Resend OTP Form -->
  <form method="POST" action="{{ route('login.otp.resend') }}" id="resendForm" style="text-align: center; margin-top: 4px;">
    @csrf
    <button type="submit" id="resendBtn" class="btn" style="background:transparent; border:none; box-shadow:none; color:var(--brand-teal-dark); font-weight:800; font-size:13.5px; width:auto; padding:0; text-decoration:underline; display:inline-block;" disabled>Resend OTP Code</button>
  </form>

  <div class="form-links" style="margin-top:16px;">
    Entered wrong email? <a href="{{ route('login') }}">Change Email</a>
  </div>
@endsection

@push('custom-script')
<script>
  document.addEventListener("DOMContentLoaded", function () {
    let timerDisplay = document.getElementById("countdown");
    let resendBtn = document.getElementById("resendBtn");
    const resendWrapper = document.getElementById('resend-wrapper');

    let duration = 60;
    let interval = setInterval(function () {
      let minutes = Math.floor(duration / 60);
      let seconds = duration % 60;

      timerDisplay.textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;

      if (--duration < 0) {
        clearInterval(interval);
        resendBtn.removeAttribute("disabled");
        resendWrapper.style.display = 'none';
      }
    }, 1000);
  });
</script>
@endpush
