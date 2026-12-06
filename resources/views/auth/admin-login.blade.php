@extends('layouts.custom-guest')
@section('title', 'Admin Login')

@section('form')
  <div class="logo-header-box">
    <div class="brand-logo-frame">
      <img src="{{ \App\Support\Settings::logoUrl() }}" alt="AssuredRent Logo">
    </div>
    <br>
    <div class="header-badge" style="background:#FEF3C7; color:#92400E; border-color:#FCD34D;">
      <i class="fas fa-shield-alt"></i> Administrative Security Portal
    </div>
    <h1 class="card-main-title">Admin Sign In</h1>
    <p class="card-sub-title">Enter your authorized administrative credentials to access the console.</p>
  </div>

  @if(session('error')) <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-1"></i> {{ session('error') }}</div> @endif
  @if(session('success')) <div class="alert alert-success"><i class="fas fa-check-circle me-1"></i> {{ session('success') }}</div> @endif

  <form method="POST" action="{{ route('admin.login') }}" class="disable-on-submit">
    @csrf

    <div class="form-group">
      <i class="fas fa-user-shield"></i>
      <input type="email" name="email" value="{{ old('email') }}" placeholder="admin@assuredrent.ca" required autofocus>
    </div>
    @error('email') <div class="text-danger" style="margin-top:-10px; margin-bottom:12px;">{{ $message }}</div> @enderror

    <div class="form-group">
      <i class="fas fa-lock"></i>
      <input type="password" name="password" id="adminPassword" placeholder="Admin Password" required>
      <span onclick="togglePasswordVisibility()" style="position:absolute; right:16px; top:50%; transform:translateY(-50%); cursor:pointer; color:var(--slate-400); font-size:14px; z-index:10;">
        <i class="fas fa-eye" id="pwdToggleIcon" style="position:static; transform:none;"></i>
      </span>
    </div>
    @error('password') <div class="text-danger" style="margin-top:-10px; margin-bottom:12px;">{{ $message }}</div> @enderror

    <button type="submit" class="btn" style="background:var(--brand-navy); color:#FFFFFF; box-shadow:0 8px 20px -4px rgba(28,46,74,0.4);">
      <i class="fas fa-lock me-1"></i>
      <span>Secure Admin Login</span>
    </button>
  </form>

  <div class="form-links" style="margin-top:20px;">
    <a href="{{ route('login') }}" style="color:var(--slate-500); font-weight:600;"><i class="fas fa-arrow-left me-1"></i> Back to User Portal</a>
  </div>
@endsection

@push('custom-script')
<script>
function togglePasswordVisibility() {
  const pwdInput = document.getElementById('adminPassword');
  const icon = document.getElementById('pwdToggleIcon');
  if (pwdInput.type === 'password') {
    pwdInput.type = 'text';
    icon.classList.remove('fa-eye');
    icon.classList.add('fa-eye-slash');
  } else {
    pwdInput.type = 'password';
    icon.classList.remove('fa-eye-slash');
    icon.classList.add('fa-eye');
  }
}
</script>
@endpush
