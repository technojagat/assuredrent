@extends('layouts.admin')
@section('title', 'Edit Sponsor')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center">
        <h4 class="mb-0"><i class="fas fa-edit mr-2"></i> Edit Sponsor</h4>
        <a href="{{ route('admin.sponsors.index') }}" class="btn btn-light btn-sm ml-auto">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
    </div>

    <form method="POST" action="{{ route('admin.sponsors.update', $sponsor) }}"
      class="cascading-dropdown"
      data-base-url="{{ url('/') }}"
      data-initial-country="{{ $sponsor->country_id }}"
      data-initial-province="{{ $sponsor->province_id }}"
      data-initial-city="{{ $sponsor->city_id }}">
        @csrf
        @method('PUT')
        <div class="card-body">
            <div class="row">
                <!-- Basic Information -->
                <div class="col-md-12 mb-4">
                    <h5 class="border-bottom pb-2 mb-3">Basic Information</h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted req">Full Name</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $sponsor->name) }}" required>
                            @error('name')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted">Business Name</label>
                            <input type="text" name="business_name" class="form-control" value="{{ old('business_name', $sponsor->business_name) }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted req">Status</label>
                            <select name="status" class="form-control" required>
                                <option value="active" {{ old('status', $sponsor->status) == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status', $sponsor->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                            @error('status')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <!-- Address Information -->
                <div class="col-md-12 mb-4">
                    <h5 class="border-bottom pb-2 mb-3">Address Information</h5>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="small text-muted">Country</label>
                            <select name="country_id" class="form-control select2" id="country_id">
                                <option value="">-- Select Country --</option>
                                @foreach($countries as $country)
                                <option value="{{ $country->id }}" {{ old('country_id', $sponsor->country_id) == $country->id ? 'selected' : '' }}>
                                    {{ $country->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="small text-muted">Province</label>
                            <select name="province_id" class="form-control select2" id="province_id">
                                <option value="">-- Select Province --</option>
                                <!-- Provinces will be loaded via AJAX based on selected country -->
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="small text-muted">City</label>
                            <select name="city_id" class="form-control select2" id="city_id">
                                <option value="">-- Select City --</option>
                                <!-- Cities will be loaded via AJAX based on selected province -->
                            </select>
                        </div>
                        <div class="col-md-8 mb-3">
                            <label class="small text-muted">House No. and Street Name</label>
                            <input type="text" name="address" class="form-control" value="{{ old('address', $sponsor->address) }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="small text-muted">Postal Code</label>
                            <input type="text" name="postal_code" class="form-control postal-format" 
                                   value="{{ old('postal_code', $sponsor->postal_code) }}"
                                   pattern="^[A-Za-z]\d[A-Za-z]\s\d[A-Za-z]\d$"
                                   title="Enter a valid Canadian postal code (e.g., L1N 0J5)">
                        </div>
                    </div>
                </div>

                <!-- Contact Information -->
                <div class="col-md-12 mb-4">
                    <h5 class="border-bottom pb-2 mb-3">Contact Information</h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted">Communication Mobile</label>
                            <input type="text" name="communication_mobile" class="form-control" value="{{ old('communication_mobile', $sponsor->communication_mobile) }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted">Business Mobile</label>
                            <input type="text" name="business_mobile" class="form-control" value="{{ old('business_mobile', $sponsor->business_mobile) }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted">Personal Mobile</label>
                            <input type="text" name="personal_mobile" class="form-control" value="{{ old('personal_mobile', $sponsor->personal_mobile) }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted">Business Email</label>
                            <input type="email" name="business_email" class="form-control" value="{{ old('business_email', $sponsor->business_email) }}">
                            @error('business_email')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted">Communication Email</label>
                            <input type="email" name="communication_email" class="form-control" value="{{ old('communication_email', $sponsor->communication_email) }}">
                            @error('communication_email')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <!-- Additional Information -->
                <div class="col-md-12 mb-3">
                    <h5 class="border-bottom pb-2 mb-3">Additional Information</h5>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="small text-muted">Remarks</label>
                            <textarea name="remarks" class="form-control" rows="3">{{ old('remarks', $sponsor->remarks) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i> Update Sponsor
            </button>
        </div>
    </form>
</div>
@endsection


@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/inputmask/5.0.6/jquery.inputmask.min.js"></script>
<script src="{{ asset('public/js/cascading-dropdown.js') }}"></script>
<script>
$(document).ready(function() {
    // Postal code mask
    $('.postal-format').inputmask({
        mask: "A9A 9A9",
        definitions: {
            'A': { validator: "[A-Za-z]", casing: "upper" }
        },
        placeholder: "_"
    });
});
</script>
@endpush