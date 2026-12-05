@extends('layouts.admin')
@section('title', 'Rate Tenant — ' . ($tenant->name ?? 'Tenant'))

@section('content')
<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0"><i class="fas fa-star mr-2"></i> Rate Tenant</h4>
    {{-- Back to the application page --}}
    <a href="{{ url()->previous() }}" class="btn btn-light btn-sm ml-auto">
      <i class="fas fa-arrow-left mr-1"></i> Back
    </a>
  </div>

  <div class="card-body">

    {{-- Tabs --}}
    <ul class="nav nav-tabs mb-3" role="tablist">
      <li class="nav-item">
        <a class="nav-link active" data-toggle="tab" href="#tenant-details" role="tab">
          <i class="fas fa-user mr-1"></i> Tenant Details
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" data-toggle="tab" href="#tenant-docs" role="tab">
          <i class="fas fa-folder-open mr-1"></i> Documents
        </a>
      </li>
    </ul>

    <div class="tab-content">
      {{-- Tenant Details --}}
      <div class="tab-pane fade show active" id="tenant-details" role="tabpanel">
        <div class="row">
          <div class="col-md-6 mb-3">
            <div class="table-responsive">
              <table class="table table-kv mb-0">
                <tbody>
                  <tr><th>Name</th><td>{{ $tenant->name ?? '—' }}</td></tr>
                  <tr><th>Email</th><td>{{ $tenant->email ?? '—' }}</td></tr>
                  <tr><th>Phone</th><td>{{ $tenant->mobile ?? '—' }}</td></tr>
                  <tr>
                    <th>Address</th>
                    <td>{{ trim(($tenant->house_no ?? '').' '.($tenant->street_name ?? '')) ?: '—' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <div class="col-md-6 mb-3">
            <div class="table-responsive">
              <table class="table table-kv mb-0">
                <tbody>
                  <tr><th>Application #</th><td><span class="application-no">{{ $app->application_id ?? '—' }}</span></td></tr>
                  <tr><th>Property</th><td><span class="property-name">{{ $property->property_title ?? '—' }}</span></td></tr>
                  <tr>
                    <th>Final Move-in</th>
                    <td>{{ optional($app->final_move_on_date)->format('d M Y') ?? '—' }}</td>
                  </tr>
                  <tr>
                    <th>Status</th>
                    <td>
                      @php $st = strtolower((string)($app->status ?? '')); @endphp
                      <span class="badge badge-{{ $st === 'approved' ? 'success' : ($st==='rejected'?'danger':'warning') }}">
                        {{ ucfirst($app->status ?? '—') }}
                      </span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <hr>

        {{-- Rating form --}}
        <form action="{{ route('landlord.tenants.rate.store', $app) }}" method="post">
          @csrf

          {{-- Modern star rating (accessible, default 5, no flicker) --}}
          <div class="form-group">
            <label class="font-weight-bold d-block mb-2">Rating</label>

            @php
              $old = (int) old('rating', 5); // default 5
              $labels = [1=>'Poor',2=>'Fair',3=>'Good',4=>'Very Good',5=>'Excellent'];
              $old = ($old >=1 && $old <=5) ? $old : 5;
            @endphp

            <div class="rating-stars" role="radiogroup" aria-label="Rate this tenant">
              {{-- inputs first, order 5→1 enables clean CSS sibling selection with row-reverse --}}
              @for($i=5; $i>=1; $i--)
                <input
                  type="radio"
                  id="star{{$i}}"
                  name="rating"
                  value="{{$i}}"
                  {{ $old === $i ? 'checked' : '' }}
                >
                <label for="star{{$i}}" aria-label="{{$i}} star{{ $i>1 ? 's' : '' }}">
                  <i style="font-style: normal;" class="fa-star" aria-hidden="true"></i>
                </label>
              @endfor
            </div>

            <small id="rating-help" class="text-muted d-block mt-1">
              {{ $labels[$old] }} — {{ $old }} star{{ $old>1 ? 's' : '' }} selected
            </small>

            @error('rating') <small class="text-danger d-block">{{ $message }}</small> @enderror
          </div>

          <div class="form-group">
            <label class="font-weight-bold">Comment (optional)</label>
            <textarea class="form-control" name="comment" rows="4" maxlength="2000" placeholder="Write your feedback...">{{ old('comment') }}</textarea>
            <small class="text-muted">Up to 2000 characters.</small>
            @error('comment') <small class="text-danger d-block">{{ $message }}</small> @enderror
          </div>

          <button class="btn btn-primary">
            <i class="fas fa-save mr-1"></i> Submit Rating
          </button>
        </form>
      </div>

      {{-- Documents --}}
      <div class="tab-pane fade" id="tenant-docs" role="tabpanel">
        @php
          // add/update by tanmay das 17-08-26: the province form labels captured when this
          // application was submitted, instead of the Ontario-only 'OREA 410'/'OREA 400'.
          // The map is keyed by label, so keep the two distinct or a document is lost.
          $__labels = optional($app)->formLabels() ?? \App\Models\Province::formLabelsFor(null);
          $__form1 = $__labels['form_1'];
          $__form2 = $__labels['form_2'];
          if ($__form1 === $__form2) { $__form1 .= ' (1)'; $__form2 .= ' (2)'; }

          // Use $files from the controller if provided; otherwise build same map as application page
          $__files = isset($files) && is_array($files) ? $files : [
            'ID Proof 1'        => $app->id_proof_1 ?? null,
            'ID Proof 2'        => $app->id_proof_2 ?? null,
            $__form1            => $app->orea_410_form ?? null,
            $__form2            => $app->orea_400_form ?? null,
            'Pay Slip 1'        => $app->pay_slip_1 ?? null,
            'Pay Slip 2'        => $app->pay_slip_2 ?? null,
            'Pay Slip 3'        => $app->pay_slip_3 ?? null,
            'Credit Report'     => $app->credit_report ?? null,
            'Bank Statement 1'  => $app->bank_statement_1 ?? null,
            'Bank Statement 2'  => $app->bank_statement_2 ?? null,
            'Bank Statement 3'  => $app->bank_statement_3 ?? null,
          ];
          // add/update by tanmay das 17-08-26: provinces without a lease_form_2_label never ask
          // for a second form, so don't list it as a missing document
          if (! $__labels['form_2_enabled']) { unset($__files[$__form2]); }
          $__provided = collect($__files)->filter()->count();
        @endphp

        <div class="card form-card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-folder-open mr-2"></i> Submitted Documents</h5>
            <small class="text-muted">{{ $__provided }}/{{ count($__files) }} provided</small>
          </div>
          <div class="card-body">
            @if (View::exists('landlord.applications.partials.documents-grid'))
              {{-- Reuse common partial if you created it --}}
              @include('landlord.applications.partials.documents-grid', ['files' => $__files])
            @else
              {{-- Inline fallback renderer --}}
              <div class="row">
                @forelse($__files as $label => $path)
                  <div class="col-md-4 mb-3">
                    <div class="upload-tile h-100 d-flex flex-column">
                      <div class="upload-tile-head">
                        <span class="title">{{ $label }}</span>
                        @if($path)
                          <span class="badge badge-success ml-2">Provided</span>
                        @else
                          <span class="badge badge-light ml-2">Not provided</span>
                        @endif
                      </div>
                      <div class="flex-grow-1">
                        @if($path && \App\Support\StoredFile::exists($path))
                          <div class="small text-muted mb-2">File is on record.</div>
                          <a href="{{ asset('public/'.$path) }}" target="_blank" class="btn btn-sm btn-light">
                            <i class="fas fa-external-link-alt mr-1"></i> View file
                          </a>
                        @else
                          <div class="text-muted">—</div>
                        @endif
                      </div>
                    </div>
                  </div>
                @empty
                  <div class="col-12 text-muted">No documents found.</div>
                @endforelse
              </div>
            @endif
          </div>
        </div>
      </div>
    </div>

  </div>
</div>
@endsection

@push('styles')
<style>

.rating-stars {
  display:inline-flex;
  flex-direction: row-reverse;  
  gap:.4rem;
}
.rating-stars input {
  position: absolute !important;
  opacity: 0 !important;
  width: 1px; height: 1px; overflow: hidden;
}
.rating-stars label {
  cursor: pointer;
  font-size: 1.9rem;
  line-height: 1;
  color: #ced4da;              
  transition: transform .08s ease, color .08s ease;
}
.rating-stars label:hover,
.rating-stars label:focus { transform: scale(1.08); }

.rating-stars label:hover,
.rating-stars label:hover ~ label { color: #f5b301; }

.rating-stars input:checked ~ label { color: #f5b301; }

.rating-stars label i::before {
  content: "\f005";
  font-family: "Font Awesome 5 Free";
  font-weight: 900;
}


.upload-tile { border:1px solid #e9ecef; border-radius:.5rem; padding:1rem; }
.upload-tile-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:.5rem; }
.upload-tile-head .title { font-weight:600; }
</style>
@endpush

@push('scripts')
<script>
(function(){
  const group = document.querySelector('.rating-stars');
  if(!group) return;
  const labelsTxt = {1:'Poor',2:'Fair',3:'Good',4:'Very Good',5:'Excellent'};
  const help = document.getElementById('rating-help');


  const initChecked = group.querySelector('input[name="rating"]:checked');
  if(initChecked && help){
    const v = parseInt(initChecked.value||'0',10);
    help.textContent = (labelsTxt[v]||'') + ' — ' + v + ' star' + (v>1?'s':'') + ' selected';
  }


  group.addEventListener('change', function(e){
    if(e.target && e.target.name === 'rating'){
      const v = parseInt(e.target.value||'0',10);
      if(help) help.textContent = (labelsTxt[v]||'') + ' — ' + v + ' star' + (v>1?'s':'') + ' selected';
    }
  });
})();
</script>
@endpush
