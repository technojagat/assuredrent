{{-- add/update by tanmay das 22-12-26: finalised rent terms, entered once together with the agreement number
     (read-only afterwards). $rtPrefix keeps the input ids unique when the partial is used more than once per page;
     $rtAmount / $rtDay prefill the fields (e.g. the property's listed rent). --}}
@php
  $rtPrefix = $rtPrefix ?? 'rt';
  $rtAmount = $rtAmount ?? null;
  $rtDay = $rtDay ?? null;
@endphp
<div class="form-row rent-terms-fields">
  <div class="form-group col-sm-6 mb-2">
    <label for="{{ $rtPrefix }}FinalRent" class="font-weight-bold">Final Monthly Rent (CAD) <span class="text-danger">*</span></label>
    <div class="input-group">
      <div class="input-group-prepend"><span class="input-group-text">$</span></div>
      <input type="number" step="0.01" min="1" max="1000000" class="form-control" id="{{ $rtPrefix }}FinalRent"
             name="final_rent_amount" value="{{ old('final_rent_amount', $rtAmount) }}" required placeholder="e.g. 2000.00">
    </div>
  </div>
  <div class="form-group col-sm-6 mb-2">
    <label for="{{ $rtPrefix }}DueDay" class="font-weight-bold">Rent Due Day (of each month) <span class="text-danger">*</span></label>
    <select class="form-control" id="{{ $rtPrefix }}DueDay" name="rent_due_day" required>
      <option value="">Select day</option>
      @for($d = 1; $d <= 31; $d++)
        <option value="{{ $d }}" {{ (string) old('rent_due_day', $rtDay) === (string) $d ? 'selected' : '' }}>{{ $d }}</option>
      @endfor
    </select>
  </div>
  <div class="col-12">
    <small class="form-text text-muted mt-0 mb-2">These rent terms are saved with the agreement number and cannot be changed afterwards.</small>
  </div>
</div>
