@extends('layouts.custom-guest')
@section('title', 'Register')

<style type="text/css">
  .form-container {
    align-items: flex-start!important;
    padding: 40px 0!important;
  }
  .form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
  }
  @media (max-width: 768px) {
    .form-grid {
      grid-template-columns: 1fr;
    }
  }
  .form-check {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 20px;
    padding-left: 4px;
  }

  .form-box {
    max-width: 90%!important;
  }

  .form-row-3 {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    width: 100%;
  }


  .form-group {
    margin-bottom: 10px!important;
  }
  @media (max-width: 768px) {
    .form-row-3 {
      grid-template-columns: 1fr;
    }
  }
  .login-wrapper{
    display: block!important;
  }

    .left-panel {
      display: none!important;
    }

    .right-panel {
      width: 100%!important;
      background: #fff;
      display: flex;
    }

    .form-box{
      max-width: 60%!important;
    }

    .form-container{
      padding: 20px 0!important;
    }
</style>

<style>
  /* --- FIX: allow the register page to grow and scroll --- */
  html, body {
    height: auto !important;
    min-height: 100%;
    overflow: auto !important;   /* re-enable page scroll */
  }

  .login-wrapper {
    height: auto !important;     /* don't lock to 100vh */
    min-height: 100vh;           /* still cover full viewport initially */
  }

  .right-panel {
    height: auto !important;
    min-height: 100vh;
    overflow: visible !important; /* let content expand */
    display: block !important;    /* avoid flex shrink surprises */
  }

  .form-container {
    height: auto !important;
    min-height: unset !important;
    overflow: visible !important;
    align-items: flex-start !important; /* you already set this; keep it */
  }

  /* Optional: keep the form nicely centered but allow it to breathe */
  .form-box{
    margin: 0 auto;            /* centers and adds top/bottom space */
    max-width: 860px;             /* or keep your 60% if you prefer */
  }

  /* On very small screens, give a bit more side padding */
  @media (max-width: 576px) {
    .form-container { padding: 24px 12px !important; }
  }
</style>


@section('form')
  <div class="logo">
    <img src="{{ \App\Support\Settings::logoUrl() }}" alt="Illustration" style="max-width: 117px;">
  </div>
  <h2>Register</h2>
  <p>Enter your personal details to create an account</p>

  <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data">
  @csrf

  {{-- Row: First / Middle / Last name --}}
  <div class="form-row-3">
    <div class="form-group">
      <i class="fas fa-user"></i>
      <input type="text" name="first_name" placeholder="First Name" value="{{ old('first_name') }}" required>
      @error('first_name') <div class="text-danger">{{ $message }}</div> @enderror
    </div>

    <div class="form-group">
      <i class="fas fa-user"></i>
      <input type="text" name="middle_name" placeholder="Middle Name (optional)" value="{{ old('middle_name') }}">
      @error('middle_name') <div class="text-danger">{{ $message }}</div> @enderror
    </div>

    <div class="form-group">
      <i class="fas fa-user"></i>
      <input type="text" name="last_name" placeholder="Last Name" value="{{ old('last_name') }}" required>
      @error('last_name') <div class="text-danger">{{ $message }}</div> @enderror
    </div>
  </div>

  {{-- Row: Email + Mobile --}}
  <div class="form-row-3">
    <div class="form-group">
      <i class="fas fa-envelope"></i>
      <input type="email" name="email" placeholder="Email" value="{{ old('email') }}" required>
      @error('email') <div class="text-danger">{{ $message }}</div> @enderror
    </div>

    <div class="form-group">
      <i class="fas fa-phone"></i>
      <input type="text" name="usermobile"
             placeholder="416-320-0243"
             inputmode="numeric"
             maxlength="12"
             value="{{ old('usermobile') }}"
             required
             pattern="\d{3}-\d{3}-\d{4}"
             title="Use format 416-320-0243">
      @error('usermobile') <div class="text-danger">{{ $message }}</div> @enderror
    </div>
    <div class="form-group">
      <i class="fas fa-user-tag"></i>
      <select name="role" required>
        <option value="">Choose Role</option>
        <option value="landlord" {{ old('role') == 'landlord' ? 'selected' : '' }}>Landlord</option>
        <option value="tenant" {{ old('role') == 'tenant' ? 'selected' : '' }}>Tenant</option>
      </select>
      @error('role') <div class="text-danger">{{ $message }}</div> @enderror
    </div>
  </div>

  <div class="form-grid">
  
    <div class="form-group">
      <i class="fas fa-home"></i>
      <input type="text" name="UserDetailsHouseNo" placeholder="House No" value="{{ old('UserDetailsHouseNo') }}" required>
      @error('UserDetailsHouseNo') <div class="text-danger">{{ $message }}</div> @enderror
    </div>

    <div class="form-group">
      <i class="fas fa-road"></i>
      <input type="text" name="UserDetailsRoadName" placeholder="Street Name" value="{{ old('UserDetailsRoadName') }}" required>
      @error('UserDetailsRoadName') <div class="text-danger">{{ $message }}</div> @enderror
    </div>
  </div>

    <div class="form-row-3">
        <div class="form-group">
          <i class="fas fa-globe"></i>
          <select id="UserDetailsCountry" name="UserDetailsCountry" required>
            <option value="">Select Country</option>
            @foreach(App\Models\Country::all() as $country)
              <option value="{{ $country->id }}" {{ old('UserDetailsCountry') == $country->id ? 'selected' : '' }}>{{ $country->name }}</option>
            @endforeach
          </select>
          @error('UserDetailsCountry') <div class="text-danger">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
          <i class="fas fa-map-marker-alt"></i>
          <select id="UserDetailsState" name="UserDetailsState" required>
            <option value="">Select Province</option>
          </select>
          @error('UserDetailsState') <div class="text-danger">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
          <i class="fas fa-city"></i>
          <select id="UserDetailsCity" name="UserDetailsCity" required>
            <option value="">Select City</option>
          </select>
          @error('UserDetailsCity') <div class="text-danger">{{ $message }}</div> @enderror
        </div>
      </div>

      <div class="form-group">
        <i class="fas fa-image" style="color: #fff!important;"></i>
        <input type="file" name="profile_picture" id="profile_picture" accept="image/png,image/jpeg,image/webp"  title="Upload Profile Picture">
        @error('profile_picture') <div class="text-danger">{{ $message }}</div> @enderror

        <div style="margin-top:8px">
          <img id="avatarPreview" src="#" alt="Preview" style="max-width:120px; display:none; border-radius:8px;">
        </div>
      </div>

    <div class="form-check">
     <input type="checkbox" name="terms" id="terms" value="1" disabled required>
      <label for="terms">
        I agree and accept the
        <a href="#" id="showTerms">terms and conditions</a>
      </label>
      @error('terms') <div class="text-danger">{{ $message }}</div> @enderror
    </div>

    <button type="submit" class="btn">Create Account</button>

    <div class="form-links mt-2">
      Already have an account? <a href="{{ route('login') }}">Login</a>
    </div>
  </form>
@endsection

@push('custom-script')
<script>
  document.addEventListener("DOMContentLoaded", function () {
    const country = document.getElementById("UserDetailsCountry");
    const province = document.getElementById("UserDetailsState");
    const city = document.getElementById("UserDetailsCity");

    country.addEventListener("change", function () {
      fetch(`{{ url('get-provinces') }}/${this.value}`)
        .then(res => res.json())
        .then(data => {
          province.innerHTML = '<option value="">Select Province</option>';
          city.innerHTML = '<option value="">Select City</option>';
          data.forEach(item => {
            province.innerHTML += `<option value="${item.id}">${item.name}</option>`;
          });
        });
    });

    province.addEventListener("change", function () {
      fetch(`{{ url('get-cities') }}/${this.value}`)
        .then(res => res.json())
        .then(data => {
          city.innerHTML = '<option value="">Select City</option>';
          data.forEach(item => {
            city.innerHTML += `<option value="${item.id}">${item.name}</option>`;
          });
        });
    });
  });
</script>

<script>
document.addEventListener("DOMContentLoaded", function () {
  // Phone mask: 416-320-0243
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

  // Avatar preview
  const fileInput = document.getElementById('profile_picture');
  const preview   = document.getElementById('avatarPreview');
  if (fileInput && preview) {
    fileInput.addEventListener('change', function () {
      const [file] = fileInput.files;
      if (file) {
        preview.src = URL.createObjectURL(file);
        preview.style.display = 'block';
      } else {
        preview.src = '#';
        preview.style.display = 'none';
      }
    });
  }
});
</script>


@endpush
