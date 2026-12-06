@extends('layouts.admin')
@section('title', ($user->role === 'tenant' ? 'Tenant Ratings — ' : 'Landlord Ratings — ') . ($user->name ?? ucfirst($user->role)))

@section('content')
@php
  use Illuminate\Support\Carbon;
@endphp

<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center flex-wrap">
    <h4 class="mb-0">
      <i class="fas fa-star mr-2"></i>
      Ratings for {{ $user->name}} ({{(ucfirst($user->role)) }})
    </h4>

    <div class="ml-auto d-flex align-items-center">
      <a href="{{ route('admin.users.index') }}" class="btn btn-light btn-sm">
        <i class="fas fa-arrow-left mr-1"></i> Back
      </a>
    </div>
  </div>

  <div class="card-body">

    {{-- Summary --}}
    <div class="d-flex align-items-center mb-3">
      @php $filled = (int) floor($avg); @endphp
      <div class="mr-3">
        @for($i=1;$i<=5;$i++)
          <i class="{{ $i <= $filled ? 'fas' : 'far' }} fa-star text-warning"></i>
        @endfor
      </div>
      <div>
        <strong>{{ number_format((float)$avg, 2) }}</strong>
        <span class="text-muted">/ 5</span>
        <span class="text-muted ml-2">({{ $count }} rating{{ $count===1?'':'s' }})</span>
      </div>
    </div>

    {{-- Ratings list --}}
    @forelse($ratings as $r)
      <div class="border rounded p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            @for($i=1;$i<=5;$i++)
              <i class="{{ $i <= (int)$r->rating ? 'fas' : 'far' }} fa-star text-warning"></i>
            @endfor
            <span class="ml-2 font-weight-bold">{{ number_format((float)$r->rating, 1) }}/5</span>
          </div>
          <div class="small text-muted">
            @php
              $when = $r->created_at instanceof \Carbon\Carbon
                      ? $r->created_at
                      : Carbon::parse($r->created_at);
            @endphp
            {{ $when->timezone(config('app.timezone'))->format('d M Y') }}
          </div>
        </div>

        <div class="mt-2 text-muted small">
          From:
          <strong>{{ $r->rater_name ?? 'Unknown' }}</strong>
         <!--  <span class="text-muted">{{ $r->rater_email ? ' · '.$r->rater_email : '' }}</span> -->
        </div>

        @if(!empty($r->remark ?? $r->comment ?? null))
          <div class="mt-2">{{ $r->remark ?? $r->comment }}</div>
        @endif
      </div>
    @empty
      <div class="alert alert-light border">
        No ratings found for this {{ $user->role }} yet.
      </div>
    @endforelse

    {{-- Pagination --}}
    <div class="mt-3">
      {{ $ratings->links('pagination::bootstrap-4') }}
    </div>
  </div>
</div>
@endsection
