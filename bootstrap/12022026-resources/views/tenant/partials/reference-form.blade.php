<div class="row">
  <div class="col-md-6">
    <div class="form-group">
      <label>Name <span class="text-danger">*</span></label>
      <input name="name" value="{{ old('name') }}" class="form-control" required maxlength="150">
    </div>
  </div>

  <div class="col-md-3">
    <div class="form-group">
      <label>Email</label>
      <input name="email" value="{{ old('email') }}" class="form-control" type="email" maxlength="150">
    </div>
  </div>

  <div class="col-md-3">
    <div class="form-group">
      <label>Phone</label>
      <input name="phone" value="{{ old('phone') }}" class="form-control" maxlength="40" placeholder="999-999-9999">
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-4">
    <div class="form-group">
      <label>Relation <span class="text-danger">*</span></label>
      <select name="relation" class="form-control" required>
        @foreach(['Child', 'Colleague', 'Friend', 'Other', 'Other Family', 'Parent', 'Roommate', 'Sibling', 'Significant Other', 'Spouse'] as $rel)
          <option value="{{ $rel }}" @selected(old('relation')===$rel)>{{ $rel }}</option>
        @endforeach
      </select>
    </div>
  </div>

  <div class="col-md-4">
    <div class="form-group">
      <label>Year Known <span class="text-danger">*</span></label>
      <input name="years_known" value="{{ old('years_known') }}" class="form-control" placeholder="e.g., 3 or 3.5" required>
      <small class="text-muted">Use whole or one decimal (e.g., 2 or 2.5)</small>
    </div>
  </div>

  <div class="col-md-4">
    <div class="form-group">
      <label>Reference File</label>
      <input type="file" name="reference_file" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png,.webp">
      <small class="text-muted">Max 2MB, PDF/JPG/PNG/WEBP</small>
    </div>
  </div>
</div>

<hr class="my-3">
<h5 class="mt-2 mb-3">Reference Address</h5>

<div class="form-row">
  <div class="form-group col-md-3">
    <label>House/Apt No. <span class="text-danger">*</span></label>
    <input name="ref_house_no" value="{{ old('ref_house_no') }}" class="form-control" required maxlength="50">
  </div>
  <div class="form-group col-md-6">
    <label>Street <span class="text-danger">*</span></label>
    <input name="ref_street" value="{{ old('ref_street') }}" class="form-control" required maxlength="150">
  </div>
  <div class="form-group col-md-3">
    <label>Postal Code <span class="text-danger">*</span></label>
    <input name="ref_postal_code" value="{{ old('ref_postal_code') }}" class="form-control postal-format" placeholder="e.g., L1N 0J5" required>
  </div>
</div>

<div class="form-row">
  <div class="form-group col-md-4">
    <label>Country <span class="text-danger">*</span></label>
    <select name="ref_country_id" id="ref_country_id" class="form-control select2" required>
      <option value="">Select country</option>
      @foreach(($countries ?? collect()) as $c)
        <option value="{{ $c->id }}" @selected((int)old('ref_country_id') === (int)$c->id)>{{ $c->name }}</option>
      @endforeach
    </select>
  </div>
  <div class="form-group col-md-4">
    <label>Province <span class="text-danger">*</span></label>
    <select name="ref_province_id" id="ref_province_id" class="form-control select2" required>
      @if(($provinces ?? collect())->count())
        @foreach($provinces as $p)
          <option value="{{ $p->id }}" @selected((int)old('ref_province_id') === (int)$p->id)>{{ $p->name }}</option>
        @endforeach
      @else
        <option value="">Select province</option>
      @endif
    </select>
  </div>
  <div class="form-group col-md-4">
    <label>City <span class="text-danger">*</span></label>
    <select name="ref_city_id" id="ref_city_id" class="form-control select2" required>
      @if(($cities ?? collect())->count())
        @foreach($cities as $ci)
          <option value="{{ $ci->id }}" @selected((int)old('ref_city_id') === (int)$ci->id)>{{ $ci->name }}</option>
        @endforeach
      @else
        <option value="">Select city</option>
      @endif
    </select>
  </div>
</div>
