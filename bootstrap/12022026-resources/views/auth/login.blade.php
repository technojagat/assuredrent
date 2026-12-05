@extends('layouts.custom-guest')
@section('title', 'Login')

@section('form')
  <div class="logo">
   <!--  Landlord<span style="color:#000;">Tenant</span> -->
   <img src="{{ asset('public/images/logo.png') }}" alt="logo">
  </div>
  <h2>Log In</h2>
  <p>Enter your email to receive OTP</p>

  @if(session('error')) 
    <div class="alert alert-danger">{{ session('error') }}</div> 
  @endif
  @if(session('success')) 
    <div class="alert alert-success">{{ session('success') }}</div> 
  @endif

  <form method="POST" action="{{ route('login.otp.request') }}" id="otpForm" class="disable-on-submit">
    @csrf
    <div class="form-group">
      <i class="fas fa-envelope"></i>
      <input type="email" name="email" placeholder="Enter your email" required autofocus>
    </div>
    <div class="form-check">
     <input type="checkbox" name="terms" id="terms" value="1" disabled required>
      <label for="terms">
        I agree and accept the
        <a href="#" id="showTerms" class="termslink">terms and conditions</a>
      </label>
      @error('terms') <div class="text-danger">{{ $message }}</div> @enderror
    </div>


    <br/>
    @error('email') <div class="text-danger">{{ $message }}</div> @enderror

    <div>
      <button type="submit" class="btn" id="otpBtn">Send OTP</button>
    </div>
  </form>

  <div class="form-links">
    Don’t have an account? <a href="{{ route('register.form') }}">Register here</a>
  </div>



@endsection
