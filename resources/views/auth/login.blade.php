@extends('layouts.custom-guest')
@section('title', 'Login')

@section('form')
  <div class="logo-header-box">
    <div class="brand-logo-frame">
      <img src="{{ \App\Support\Settings::logoUrl() }}" alt="AssuredRent Logo">
    </div>
    <br>
    <div class="header-badge">
      <i class="fas fa-shield-alt"></i> Official Authentication Portal
    </div>
    <h1 class="card-main-title">Welcome Back</h1>
    <p class="card-sub-title">Enter your email to receive a 6-digit one-time access code.</p>
  </div>

  @if(session('error'))
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-1"></i> {{ session('error') }}</div>
  @endif
  @if(session('success'))
    <div class="alert alert-success"><i class="fas fa-check-circle me-1"></i> {{ session('success') }}</div>
  @endif

  <form method="POST" action="{{ route('login.otp.request') }}" id="otpForm" class="disable-on-submit">
    @csrf
    
    <div class="form-group">
      <i class="fas fa-envelope"></i>
      <input type="email" name="email" value="{{ old('email') }}" placeholder="name@example.com" required autofocus>
    </div>
    @error('email') <div class="text-danger" style="margin-top:-10px; margin-bottom:12px;">{{ $message }}</div> @enderror

    <div class="form-check">
      <input type="checkbox" name="terms" id="terms" value="1" disabled required>
      <label for="terms">
        I agree and accept the
        <a href="#" id="showTerms" class="termslink">Terms and Conditions</a>
      </label>
    </div>
    @error('terms') <div class="text-danger" style="margin-top:-10px; margin-bottom:12px;">{{ $message }}</div> @enderror

    <div>
      <button type="submit" class="btn" id="otpBtn">
        <span>Send OTP Code</span>
        <i class="fas fa-arrow-right"></i>
      </button>
    </div>
  </form>

  <div class="form-links">
    Don’t have an account? <a href="{{ route('register.form') }}">Register here</a>
  </div>
@endsection
