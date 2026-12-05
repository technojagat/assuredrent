@extends('layouts.admin')
@section('title','Rate Landlord — '.($landlord->name ?? 'Landlord'))

@section('content')
<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0"><i class="fas fa-star mr-2"></i> Rate Landlord</h4>
    <a href="{{ url()->previous() }}" class="btn btn-light btn-sm ml-auto">
      <i class="fas fa-arrow-left mr-1"></i> Back
    </a>
  </div>

  <div class="card-body">
    {{-- Tabs --}}
    <ul class="nav nav-tabs mb-3" role="tablist">
      <li class="nav-item">
        <a class="nav-link active" data-toggle="tab" href="#landlord-tab" role="tab">
          <i class="fas fa-user mr-1"></i> Landlord & Application
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" data-toggle="tab" href="#property-tab" role="tab">
          <i class="fas fa-home mr-1"></i> Property Information
        </a>
      </li>
    </ul>

    <div class="tab-content">
      {{-- Landlord & Application --}}
      <div class="tab-pane fade show active" id="landlord-tab" role="tabpanel">
        <div class="row">
          <div class="col-md-6">
            <table class="table table-kv mb-0">
              <tbody>
                <tr><th>Landlord</th><td>{{ $landlord->name ?? '—' }}</td></tr>
                <tr><th>Email</th><td>{{ $landlord->email ?? '—' }}</td></tr>
                <tr><th>Mobile</th><td>{{ $landlord->mobile ?? '—' }}</td></tr>
              </tbody>
            </table>
          </div>
          <div class="col-md-6">
            <table class="table table-kv mb-0">
              <tbody>
                <tr><th>Property</th><td><span class="property-name">{{ $property->property_title ?? '—' }}</span></td></tr>
                <tr><th>Application #</th><td><span class="application-no">{{ $app->application_id ?? '—' }}</span></td></tr>
                <tr><th>Final Move-in</th><td>{{ optional($app->final_move_on_date)->format('d M Y') ?? '—' }}</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <hr>

        <form action="{{ route('tenant.rate-landlord.store', $app) }}" method="post">
          @csrf
          @php
            $old = (int) old('rating', 5);
            $labels = [1=>'Poor',2=>'Fair',3=>'Good',4=>'Very Good',5=>'Excellent'];
          @endphp

          {{-- Stars --}}
          <div class="form-group">
            <label class="font-weight-bold d-block mb-2">Rating</label>
            <div class="rating-stars" role="radiogroup" aria-label="Rate this landlord">
              @for($i=5; $i>=1; $i--)
                <input type="radio" id="star{{$i}}" name="rating" value="{{$i}}" {{ $old === $i ? 'checked' : '' }}>
                <label for="star{{$i}}"><i style="font-style: normal;" class="fa-star"></i></label>
              @endfor
            </div>
            <small id="rating-help" class="text-muted d-block mt-1">
              {{ $labels[$old] }} — {{ $old }} star{{ $old>1 ? 's' : '' }} selected
            </small>
            @error('rating') <small class="text-danger d-block">{{ $message }}</small> @enderror
          </div>

          {{-- Comment --}}
          <div class="form-group">
            <label class="font-weight-bold">Comment (optional)</label>
            <textarea class="form-control" name="comment" rows="4" maxlength="2000" placeholder="Write your feedback...">{{ old('comment') }}</textarea>
          </div>

          <button class="btn btn-primary">
            <i class="fas fa-save mr-1"></i> Submit Rating
          </button>
        </form>
      </div>

      {{-- Property Information --}}
      <div class="tab-pane fade" id="property-tab" role="tabpanel">
        <div class="card shadow-sm mb-3">
          <div class="card-header">
            <i class="fas fa-home mr-1"></i> Property Information
          </div>
          <div class="card-body">
            <div class="row">
              {{-- LEFT --}}
              <div class="col-md-6">
                <table class="table mb-0">
                  <tbody>
                    <tr><th style="width:40%">Name of Property</th><td><span class="property-name">{{ $property->property_title ?? 'N/A' }}</span></td></tr>
                    @if($property->property_identifier)
                      <tr><th>Property ID</th><td>{{ $property->property_identifier }}</td></tr>
                    @endif
                    <tr><th>Property Type</th><td>{{ $property->property_type ?? 'N/A' }}</td></tr>
                    <tr><th>Monthly Rent</th><td>${{ number_format((float)($property->property_price ?? 0), 2) }}</td></tr>
                    <tr><th>Country</th><td>{{ $property->countryRelation->name ?? $property->property_country ?? 'N/A' }}</td></tr>
                    <tr><th>Province</th><td>{{ $property->provinceRelation->name ?? $property->property_state ?? 'N/A' }}</td></tr>
                    <tr><th>City</th><td>{{ $property->cityRelation->name ?? $property->property_city ?? 'N/A' }}</td></tr>
                  </tbody>
                </table>
              </div>
              {{-- RIGHT --}}
              <div class="col-md-6">
                <table class="table mb-0">
                  <tbody>
                    <tr><th style="width:40%">House No. and Street Name</th><td>{{ $property->property_address ?? 'N/A' }}</td></tr>
                    <tr><th>Postal Code</th><td>{{ $property->property_pin ?? 'N/A' }}</td></tr>
                    <tr><th>Bedrooms</th><td>{{ $property->no_of_bedrooms ?? 'N/A' }}</td></tr>
                    <tr><th>Washrooms</th><td>{{ $property->no_of_washrooms ?? 'N/A' }}</td></tr>
                    <tr><th>Washing Machine</th><td>{{ filled($property->washing_machine) ? ucfirst($property->washing_machine) : 'N/A' }}</td></tr>
                    <tr>
                      <th>Separate Entrance</th>
                      <td>
                        @php
                          $sep = $property->separate_entrance;
                          $sepText = (is_numeric($sep) || is_bool($sep)) ? ((int)$sep === 1 ? 'Yes' : 'No') : (filled($sep) ? $sep : 'N/A');
                        @endphp
                        {{ $sepText }}
                      </td>
                    </tr>
                    <tr><th>House Type</th><td>{{ $property->house_type ?? 'N/A' }}</td></tr>
                    <tr><th>Property Description</th><td>{!! nl2br(e($property->property_description ?? '')) ?: 'N/A' !!}</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
   <!--      <div class="alert alert-light border mb-0 small">
          For full property details and images, visit the property page.
        </div> -->
      </div>
    </div>
  </div>
</div>
@endsection

@push('styles')
<style>
.rating-stars{display:inline-flex;flex-direction:row-reverse;gap:.4rem}
.rating-stars input{position:absolute!important;opacity:0!important;width:1px;height:1px;overflow:hidden}
.rating-stars label{cursor:pointer;font-size:1.9rem;line-height:1;color:#ced4da;transition:transform .08s ease,color .08s ease}
.rating-stars label:hover,.rating-stars label:focus{transform:scale(1.08)}
.rating-stars label:hover,.rating-stars label:hover~label{color:#f5b301}
.rating-stars input:checked~label{color:#f5b301}
.rating-stars label i::before{content:"\f005";font-family:"Font Awesome 5 Free";font-weight:900}
.table-kv th{width:38%}
</style>
@endpush

@push('scripts')
<script>
(function(){
  const g=document.querySelector('.rating-stars'); if(!g) return;
  const labelsTxt={1:'Poor',2:'Fair',3:'Good',4:'Very Good',5:'Excellent'};
  const out=document.getElementById('rating-help');
  g.addEventListener('change',e=>{
    if(e.target && e.target.name==='rating'){
      const v=parseInt(e.target.value||'0',10);
      if(out) out.textContent=(labelsTxt[v]||'')+' — '+v+' star'+(v>1?'s':'')+' selected';
    }
  });
})();
</script>
@endpush
