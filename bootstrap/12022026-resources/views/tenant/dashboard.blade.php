@extends('layouts.admin')
@section('title', 'Tenant Dashboard')

@section('content')
<div class="container-fluid">
  <div class="row">
    <div class="col-lg-8">
      {{-- Applied Properties --}}
      <div class="card card-outline card-info">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title mb-0">
            <i class="fas fa-file-alt mr-2"></i>Applied Properties
          </h3>
          <span class="badge badge-info">Total: {{ $applicationsTotal ?? 0 }}</span>
        </div>

        <div class="card-body p-0">
          @if(collect($applied)->isEmpty())
            <div class="p-3 text-muted">You haven’t applied to any property yet.</div>
          @else
            <ul class="list-group list-group-flush">
              @foreach($applied as $row)
                @php
                  $st = strtolower($row->status);
                  $badge = $st === 'approved' ? 'success' :
                           ($st === 'rejected' ? 'danger' : 'warning');
                @endphp
                <li class="list-group-item d-flex justify-content-between align-items-center">
                  <span>{{ $row->property_title }}</span>
                  <span>
                    <span class="badge badge-{{ $badge }}">{{ $row->status }}</span>
                    <small class="text-muted ml-2">
                      Applied: {{ \Carbon\Carbon::parse($row->created_at)->format('d M Y') }}
                    </small>
                  </span>
                </li>
              @endforeach
            </ul>
          @endif
        </div>

        {{-- View All button --}}
        @if(($applicationsTotal ?? 0) > 10)
          <div class="card-footer text-center">
            <a href="{{ route('tenant.property_applications.index') }}" class="btn btn-sm btn-outline-info">
              View All
            </a>
          </div>
        @endif
      </div>

      {{-- Current Landlord / Profile Fallback --}}
      @if($activeTenancy || $tprof)
        <div class="card card-outline card-secondary mt-3">
          <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-user-tie mr-2"></i>Current Landlord</h3>
          </div>
          <div class="card-body">
            @if($activeTenancy)
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <strong>Landlord:</strong> {{ $activeTenancy->landlord_name }}
                  <div class="text-muted small">Property: {{ $activeTenancy->property_title }}</div>
                </div>
                <div class="text-right">
                  <div class="badge badge-success">Approved Tenancy</div>
                  @if($activeTenancy->final_move_on_date)
                    <div class="small mt-1 text-muted">
                      Move-in: {{ \Carbon\Carbon::parse($activeTenancy->final_move_on_date)->format('d M Y') }}
                    </div>
                  @endif
                </div>
              </div>
            @else
              <div class="text-muted">
                <div><strong>Landlord:</strong> {{ $tprof->current_landlord_name ?? '—' }}</div>
                <div class="small">
                  Address:
                  {{ trim(collect([$tprof->current_landlord_house_no ?? null, $tprof->current_landlord_street ?? null, $tprof->current_landlord_postal_code ?? null])->filter()->implode(', ')) ?: '—' }}
                </div>
              </div>
            @endif
          </div>
        </div>
      @endif
    </div>

    {{-- Right column: My Rating --}}
    <div class="col-lg-4">
      <div class="card card-outline card-warning">
        <div class="card-header">
          <h3 class="card-title mb-0"><i class="fas fa-star mr-2"></i>My Rating</h3>
        </div>
        <div class="card-body">
          @if(!$myRating)
            <span class="text-muted">No ratings yet.</span>
          @else
            <div class="mb-2">
              <a href="{{ route('tenant.ratings.index') }}" class="text-decoration-none text-dark">
              @for($i=1;$i<=5;$i++)
                @if($i <= floor($myRating))
                  <i class="fas fa-star" style="color:#FCD34D"></i>
                @elseif($i - $myRating < 1)
                  <i class="fas fa-star-half-alt" style="color:#FCD34D"></i>
                @else
                  <i class="far fa-star" style="color:#FCD34D"></i>
                @endif
              @endfor
              <span class="ml-2">
                {{ $myRating }}
                <small class="text-muted">({{ $ratingsCount }} rating{{ $ratingsCount==1 ? '' : 's' }})</small>
              </span>
               <small class="text-info d-block mt-1"><i class="fas fa-eye mr-1"></i> Click to view all ratings</small></a>
            </div>
            <small class="text-muted d-block">Based on landlord feedback</small>
          @endif
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
