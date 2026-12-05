@extends('layouts.admin')

@section('title', 'Edit Profile')

@section('content')
<div class="container-fluid">
  <div class="row justify-content-center">
    <div class="col-md-10">
      @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger">
          <ul class="mb-0">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
          <h4 class="mb-0">
            <i class="fas fa-user-edit mr-2"></i> Edit <span style="text-transform: capitalize;">{{auth()->user()->role}}</span> Profile 

            @if(auth()->user()->role == 'landlord')
            <span class="badge badge-dark mr-2" style="font-size: 0.9rem;">
            <i class="fas fa-hashtag"></i>{{ auth()->user()->landlord_id }}</span>
            @endif
            @if(auth()->user()->role == 'tenant')
            <span class="badge badge-dark mr-2" style="font-size: 0.9rem;">
            <i class="fas fa-hashtag"></i>{{ auth()->user()->tenant_id }}</span>
            @endif
          </h4>

     <!--      @if($user->avatar_url)
            <img src="{{ $user->avatar_url }}" alt="Avatar" style="height:40px;width:40px;border-radius:50%;object-fit:cover;">
          @endif -->
        </div>

        <div class="card-body">
          @if(auth()->user()->role === 'admin')
          <!-- Tab Nav -->
          <ul class="nav nav-tabs mb-3" id="profileTabs" role="tablist">
            <li class="nav-item">
              <a class="nav-link active" id="info-tab" data-toggle="tab" href="#info" role="tab">
                <i class="fas fa-user mr-1"></i> Profile Info
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" id="password-tab" data-toggle="tab" href="#password" role="tab">
                <i class="fas fa-key mr-1"></i> Change Password
              </a>
            </li>
          </ul>
          @endif

          <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')

            <div class="tab-content" id="profileTabsContent">

              <!-- Profile Info Tab -->
              <div class="tab-pane fade show active" id="info" role="tabpanel">

                {{-- Name parts --}}
                <div class="form-row">
                  <div class="form-group col-md-4">
                    <label>First Name <span class="text-danger">*</span></label>
                    <input type="text" name="first_name" value="{{ old('first_name', $user->first_name) }}" class="form-control" required>
                  </div>
                  <div class="form-group col-md-4">
                    <label>Middle Name</label>
                    <input type="text" name="middle_name" value="{{ old('middle_name', $user->middle_name) }}" class="form-control">
                  </div>
                  <div class="form-group col-md-4">
                    <label>Last Name <span class="text-danger">*</span></label>
                    <input type="text" name="last_name" value="{{ old('last_name', $user->last_name) }}" class="form-control" required>
                  </div>
                </div>

                <div class="form-row">
                  <div class="form-group col-md-6">
                    <label>Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                  </div>

                  <div class="form-group col-md-6">
                    <label>Mobile <small class="text-muted">(format: 000-000-0000)</small> <span class="text-danger">*</span></label>
                    <input
                      type="text"
                      name="mobile"
                      value="{{ old('mobile', $user->mobile) }}"
                      class="form-control"
                      maxlength="12"
                      pattern="\d{3}-\d{3}-\d{4}"
                      title="Use format 416-320-0243"
                      required
                    >
                  </div>
                </div>

                <div class="form-row">
                  <div class="form-group col-md-6">
                    <label>House No</label>
                    <input type="text" name="house_no" value="{{ old('house_no', $user->house_no) }}" class="form-control">
                  </div>

                  <div class="form-group col-md-6">
                    <label>Street Name</label>
                    <input type="text" name="street_name" value="{{ old('street_name', $user->street_name) }}" class="form-control">
                  </div>
                </div>

                {{-- Location --}}
                <div class="form-row">
                  <div class="form-group col-md-4">
                    <label for="country">Country <span class="text-danger">*</span></label>
                    <select name="country" id="country" class="form-control" required>
                      <option value="">Select Country</option>
                      @foreach ($countries as $country)
                        <option value="{{ $country->id }}" {{ old('country', $user->country) == $country->id ? 'selected' : '' }}>
                          {{ $country->name }}
                        </option>
                      @endforeach
                    </select>
                  </div>

                  <div class="form-group col-md-4">
                    <label for="province">Province <span class="text-danger">*</span></label>
                    <select name="province" id="province" class="form-control" required>
                      <option value="">Select Province</option>
                      @foreach ($provinces as $province)
                        <option value="{{ $province->id }}" {{ old('province', $user->province) == $province->id ? 'selected' : '' }}>
                          {{ $province->name }}
                        </option>
                      @endforeach
                    </select>
                  </div>

                  <div class="form-group col-md-4">
                    <label for="city">City <span class="text-danger">*</span></label>
                    <select name="city" id="city" class="form-control" required>
                      <option value="">Select City</option>
                      @foreach ($cities as $city)
                        <option value="{{ $city->id }}" {{ old('city', $user->city) == $city->id ? 'selected' : '' }}>
                          {{ $city->name }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                </div>

                {{-- Profile Picture --}}
                <div class="form-row">

                  <div class="form-group col-md-3 d-flex align-items-end">
                    <div>
                      <img id="avatarPreview" 
                           src="{{ $user->avatar_url ?? '' }}" 
                           alt="Preview" 
                           style="max-width:120px;border-radius:8px;{{ $user->avatar_url ? '' : 'display:none;' }}">
                    </div>
                  </div>

                  <div class="form-group col-md-6">
                    <label for="profile_picture">Profile Picture</label>
                    <input type="file" name="profile_picture" id="profile_picture" class="form-control-file" accept="image/png,image/jpeg,image/webp">
                    <small class="form-text text-muted">Max 2 MB. JPG, PNG, or WEBP.</small>
                    @error('profile_picture') <small class="text-danger">{{ $message }}</small> @enderror
                  </div>

                  
                </div>

              </div>

              @if(auth()->user()->role === 'admin')
              <!-- Password Tab -->
              <div class="tab-pane fade" id="password" role="tabpanel">
                <div class="form-group col-md-6 pl-0">
                  <label for="current_password">Current Password</label>
                  <input type="password" name="current_password" class="form-control">
                  @error('current_password') <small class="text-danger">{{ $message }}</small> @enderror
                </div>

                <div class="form-row">
                  <div class="form-group col-md-6">
                    <label for="new_password">New Password</label>
                    <input type="password" name="new_password" class="form-control">
                    @error('new_password') <small class="text-danger">{{ $message }}</small> @enderror
                  </div>

                  <div class="form-group col-md-6">
                    <label for="new_password_confirmation">Confirm New Password</label>
                    <input type="password" name="new_password_confirmation" class="form-control">
                  </div>
                </div>

                <small class="form-text text-muted mb-3 ml-1">
                  Leave password fields blank if you don’t want to change your password.
                </small>
              </div>
              @endif
            </div>

            <div class="mt-3">
              <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i> Update Profile
              </button>
            </div>

          </form>
        </div>
      </div>

    </div>
  </div>
</div>
@endsection

@push('custom-script')
<script>
document.addEventListener('DOMContentLoaded', function () {
  // Phone mask: 000-000-0000
  const phone = document.querySelector('input[name="mobile"]');
  if (phone) {
    phone.addEventListener('input', function (e) {
      let v = e.target.value.replace(/[^\d]/g, '').slice(0, 10);
      if (v.length > 6) {
        e.target.value = v.slice(0,3) + '-' + v.slice(3,6) + '-' + v.slice(6);
      } else if (v.length > 3) {
        e.target.value = v.slice(0,3) + '-' + v.slice(3);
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
        preview.src = '';
        preview.style.display = 'none';
      }
    });
  }
});
</script>
@endpush
