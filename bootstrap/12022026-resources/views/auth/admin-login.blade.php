@extends('layouts.custom-guest')
@section('title', 'Admin Login')

@section('form')
  <div class="logo">
   <!--  Landlord<span style="color:#000;">Tenant</span> -->
   <img src="{{ asset('public/images/logo.png') }}" alt="Illustration">
  </div>
<!--   <div>Admin <span style="color:#000;">Panel</span></div> -->
  <h2>Admin Login</h2>
  <p>Log in with your admin credentials</p>

  @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
  @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif

  <form method="POST" action="{{ route('admin.login') }}"  class="disable-on-submit">
    @csrf

    <div class="form-group">
      <i class="fas fa-envelope"></i>
      <input type="email" name="email" placeholder="Email" required autofocus>
    </div>
    @error('email') <div class="text-danger">{{ $message }}</div> @enderror

    <div class="form-group">
      <i class="fas fa-lock"></i>
      <input type="password" name="password" placeholder="Password" required>
    </div>
    @error('password') <div class="text-danger">{{ $message }}</div> @enderror

    <button type="submit" class="btn">Sign In</button>
  </form>

<!--   <div class="form-links mt-3">
    <a href="{{ route('login') }}">Back to User Login</a>
  </div> -->
@endsection
