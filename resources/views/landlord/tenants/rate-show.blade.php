@extends('layouts.admin')
@section('title','Tenant Rating — '.$tenant->name)

@section('content')
<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0">
      <i class="fas fa-star mr-2"></i> Tenant Rating
    </h4>
    <a href="{{ url()->previous() }}" class="btn btn-light btn-sm ml-auto">
      <i class="fas fa-arrow-left mr-1"></i> Back 
    </a>
  </div>

  <div class="card-body">
    <div class="row">

      {{-- Tenant Details (left) --}}
      <div class="col-md-6 mb-4">
        <h5 class="mb-2"><i class="fas fa-user mr-1"></i> Tenant Details</h5>
        <div class="table-responsive">
          <table class="table table-kv mb-0">
          <tbody>
            <tr><th style="width:35%;">Name</th><td>{{ $tenant->name ?? '—' }}</td></tr>
            <tr><th>Email</th><td>{{ $tenant->email ?? '—' }}</td></tr>
            <tr><th>Phone</th><td>{{ $tenant->mobile ?? '—' }}</td></tr>
            <tr><th>Property</th><td><span class="property-name">{{ $property->property_title ?? '—' }}</span></td></tr>
            <tr><th>Application #</th><td><span class="application-no">{{ $app->application_id ?? '—' }}</span></td></tr>
            <tr><th>Final Move-in</th><td>{{ optional($app->final_move_on_date)->format('d M Y') ?? '—' }}</td></tr>
          </tbody>
        </table>
        </div>
        
      </div>

      {{-- Rating Details (right) --}}
      <div class="col-md-6 mb-4">
        <h5 class="mb-2"><i class="fas fa-star-half-alt mr-1"></i> Rating Details</h5>
        <div class="table-responsive">
          <table class="table table-kv mb-3">
          <tbody>
            <tr>
              <th style="width:35%;">Rated Date</th>
              <td>{{ optional($rating->created_at)->format('d M Y') ?? '—' }}</td>
            </tr>
            <tr>
              <th>Rated By</th>
              <td>
                @php
                  $rater = optional($rating->landlord)->name ?? '—';
                  $isYou = auth()->check() && (int)auth()->id() === (int)($rating->landlord_id ?? 0);
                @endphp
                {{ $rater }} @if($isYou) <span class="text-success">(you)</span> @endif
              </td>
            </tr>
            <tr>
              <th>Rating</th>
              <td>
                @for ($i = 1; $i <= 5; $i++)
                  <i class="{{ $i <= (int)$rating->rating ? 'fas' : 'far' }} fa-star text-warning mr-1"></i>
                @endfor
                <span class="ml-2 font-weight-bold">{{ (int)$rating->rating }}/5</span>
              </td>
            </tr>
          </tbody>
        </table>
        </div>
        

        @if($rating->comment)
          <div class="border rounded p-3 bg-light">
            <h6 class="mb-2"><i class="fas fa-comment mr-1"></i> Comment</h6>
            {{ $rating->comment }}
          </div>
        @endif
      </div>

    </div>
  </div>
</div>
@endsection
