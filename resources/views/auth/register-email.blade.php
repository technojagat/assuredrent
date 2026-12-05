@extends('layouts.custom-guest')
@section('title', 'Register - Step 1')

@section('form')
  <div class="logo-header-box">
    <div class="brand-logo-frame">
      <img src="{{ \App\Support\Settings::logoUrl() }}" alt="AssuredRent Logo">
    </div>
    <br>
    <div class="header-badge">
      <i class="fas fa-user-plus"></i> Step 1 &bull; Account Setup
    </div>
    <h1 class="card-main-title">Create Your Account</h1>
    <p class="card-sub-title">Enter your email, mobile number, and select your role.</p>
  </div>

  @if(session('error'))   <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-1"></i> {{ session('error') }}</div> @endif
  @if(session('success')) <div class="alert alert-success"><i class="fas fa-check-circle me-1"></i> {{ session('success') }}</div> @endif

  <form method="POST" action="{{ route('register.email.sendOtp') }}" class="disable-on-submit">
    @csrf

    <div class="form-group">
      <i class="fas fa-envelope"></i>
      <input type="email" name="email" placeholder="name@example.com" value="{{ old('email', session('pending_email')) }}" required autofocus>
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
        <option value="">Choose Role (Landlord or Tenant)</option>
        <option value="landlord" {{ old('role', session('pending_role')) == 'landlord' ? 'selected' : '' }}>Landlord / Property Owner</option>
        <option value="tenant"   {{ old('role', session('pending_role')) == 'tenant' ? 'selected' : '' }}>Tenant / Renter</option>
      </select>
      @error('role') <div class="text-danger">{{ $message }}</div> @enderror
    </div>

    {{-- add/update by tanmay das 29-08-26: same acknowledgement gate as the login page.
         The checkbox stays disabled until the Terms modal (in layouts.custom-guest) is
         accepted; that layout's JS unlocks it and blocks submit until it is. --}}
    <div class="form-check">
      <input type="checkbox" name="terms" id="terms" value="1" disabled required>
      <label for="terms">
        I agree and accept the
        <a href="#" id="showTerms" class="termslink">Terms and Conditions</a>
      </label>
    </div>
    @error('terms') <div class="text-danger" style="margin-top:-10px; margin-bottom:12px;">{{ $message }}</div> @enderror

    <button type="submit" class="btn">
      <span>Send Verification OTP</span>
      <i class="fas fa-arrow-right"></i>
    </button>

    <div class="form-links">
      Already have an account? <a href="{{ route('login') }}">Sign In</a>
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
