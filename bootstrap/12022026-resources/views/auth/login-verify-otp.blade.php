@extends('layouts.custom-guest')
@section('title', 'Login OTP Verification')

@section('form')
  <div class="logo">
   <!--  Landlord<span style="color:#000;">Tenant</span> -->
   <img src="{{ asset('public/images/logo.png') }}" alt="Illustration">
  </div>
  <h2>OTP Verification</h2>
  <p>Enter the OTP sent to your email:  <strong>{{ session('login_email') }}</strong></p>

  @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
  @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif

  <form method="POST" action="{{ route('login.otp.verify') }}">
    @csrf

    <div class="form-group">
      <i class="fas fa-key"></i>
      <input type="text" name="otp" placeholder="Enter OTP" maxlength="6" required autofocus>
    </div>
    @error('otp') <div class="text-danger">{{ $message }}</div> @enderror

    <button type="submit" class="btn">Verify OTP</button>
  </form>

  <!-- Countdown Timer -->
  <div class="text-center" style="margin-top: 15px;">
    <p id="timer" class="fw-bold text-danger" style="font-size: 14px; margin-bottom: 10px;">
      Didn’t receive the OTP? <span id="resend-wrapper">Request a new OTP in <span id="countdown">01:00</span></span>
    </p>
  </div>

  <!-- Resend OTP Form -->
  <form method="POST" action="{{ route('login.otp.resend') }}" id="resendForm" class="text-center mt-1">
    @csrf
    <button type="submit" id="resendBtn" class="btn btn-link p-0" style="font-size: 14px; width: 50%;" disabled>Resend OTP</button>
  </form>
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
        // timerDisplay.textContent = "Expired";
      resendWrapper.style.display = 'none';
      }
    }, 1000);
  });
</script>
@endpush
