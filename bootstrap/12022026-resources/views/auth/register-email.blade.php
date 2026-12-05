@extends('layouts.custom-guest')
@section('title', 'Register - Step 1')

@section('form')
  <div class="logo">
    <img src="{{ asset('public/images/logo.png') }}" alt="Illustration">
  </div>
  <h2>Register</h2>
  <p>Enter your email, mobile number, and select your role to begin.</p>

  @if(session('error'))   <div class="alert alert-danger">{{ session('error') }}</div> @endif
  @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif

  <form method="POST" action="{{ route('register.email.sendOtp') }}" class="disable-on-submit">
    @csrf

    <div class="form-group">
      <i class="fas fa-envelope"></i>
      <input type="email" name="email" placeholder="Email" value="{{ old('email', session('pending_email')) }}" required>
      @error('email') <div class="text-danger">{{ $message }}</div> @enderror
    </div>

    <div class="form-group">
      <i class="fas fa-phone"></i>
      <input type="text" name="usermobile"
             placeholder="999-999-9999"
             inputmode="numeric"
             maxlength="12"
             value="{{ old('usermobile', session('pending_mobile')) }}"
             required
             pattern="\d{3}-\d{3}-\d{4}"
             title="Use format 999-999-9999">
      @error('usermobile') <div class="text-danger">{{ $message }}</div> @enderror
    </div>

    <div class="form-group">
      <i class="fas fa-user-tag"></i>
      <select name="role" required>
        <option value="">Choose Role</option>
        <option value="landlord" {{ old('role', session('pending_role')) == 'landlord' ? 'selected' : '' }}>Landlord</option>
        <option value="tenant"   {{ old('role', session('pending_role')) == 'tenant' ? 'selected' : '' }}>Tenant</option>
      </select>
      @error('role') <div class="text-danger">{{ $message }}</div> @enderror
    </div>

    <button type="submit" class="btn">Send OTP</button>

    <div class="form-links mt-2">
      Already have an account? <a href="{{ route('login') }}">Login</a>
    </div>
  </form>
@endsection

@push('custom-script')
<script>
document.addEventListener("DOMContentLoaded", function () {
  const phone = document.querySelector('input[name="usermobile"]');
  if (phone) {
    phone.addEventListener('input', function (e) {
      let v = e.target.value.replace(/[^\d]/g, '').slice(0, 10);
      if (v.length > 6) {
        e.target.value = `${v.slice(0,3)}-${v.slice(3,6)}-${v.slice(6)}`;
      } else if (v.length > 3) {
        e.target.value = `${v.slice(0,3)}-${v.slice(3)}`;
      } else {
        e.target.value = v;
      }
    });
  }
});
</script>
@endpush
