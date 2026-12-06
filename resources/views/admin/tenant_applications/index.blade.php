@extends('layouts.admin')
@section('title','Tenant Applications')

@section('content')
<div class="card">
  <div class="card-header">
    <h4 class="mb-0"><i class="fas fa-file-alt mr-2"></i> Tenant Applications</h4>
  </div>

  {{-- add/update by tanmay das 19-10-26: Pending / Approved tabs (replaced the status dropdown) --}}
  <div class="card-body pb-0">
    <ul class="nav nav-tabs">
      <li class="nav-item">
        <a class="nav-link {{ $tab === 'pending' ? 'active' : '' }}" href="{{ route('admin.tenant.applications.index') }}"
           @if($tab === 'pending') aria-current="page" @endif>
          <i class="fas fa-hourglass-half mr-1"></i> Pending
          <span class="badge badge-pill badge-warning ml-1">{{ $counts['pending'] }}</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ $tab === 'approved' ? 'active' : '' }}" href="{{ route('admin.tenant.applications.index', ['tab' => 'approved']) }}"
           @if($tab === 'approved') aria-current="page" @endif>
          <i class="fas fa-check-circle mr-1"></i> Approved
          <span class="badge badge-pill badge-success ml-1">{{ $counts['approved'] }}</span>
        </a>
      </li>
      <li class="nav-item">
        {{-- add/update by tanmay das 19-10-26: tab text + icon red while any Incomplete profile exists --}}
        <a class="nav-link {{ $tab === 'incomplete' ? 'active' : '' }} {{ $counts['incomplete'] > 0 ? 'tab-alert' : '' }}" href="{{ route('admin.tenant.applications.index', ['tab' => 'incomplete']) }}"
           @if($tab === 'incomplete') aria-current="page" @endif>
          <i class="fas fa-exclamation-circle mr-1"></i> Incomplete
          <span class="badge badge-pill badge-secondary ml-1">{{ $counts['incomplete'] }}</span>
          @if($counts['incomplete'] > 0)<span class="sr-only"> (needs attention)</span>@endif
        </a>
      </li>
    </ul>
  </div>

  <div class="card-body p-0">
   <div class="table-responsive"> 
    <table class="table table-striped mb-0">
      <thead class="thead-dark">
        <tr>
          <th>#</th>
          <th>Photo</th> {{-- add/update by tanmay das 07-10-26 --}}
          <th>Name(ID)</th>
          <th>Status</th>
          <th>KYC Status</th> {{-- add/update by tanmay das 04-12-26 --}}
          <th>Email</th>
          <th>Phone No.</th>
          <th>Date</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
      @forelse($applications as $idx => $p)
        <tr>
          <td>{{ $applications->firstItem() + $idx }}</td>
          {{-- add/update by tanmay das 07-10-26: profile picture; avatar_url is null when there is none or the file
               is gone, and onerror covers a file that fails to load -- both fall back to the dummy avatar --}}
          <td>
            <img src="{{ $p->user->avatar_url ?: \App\Support\DefaultAvatar::url() }}"
                 alt="{{ $p->user->avatar_url ? 'Profile picture of ' . $p->user->name : 'No profile picture for ' . $p->user->name }}"
                 class="rounded-circle tenant-list-avatar" width="48" height="48" loading="lazy"
                 onerror="this.onerror=null;this.src='{{ \App\Support\DefaultAvatar::url() }}';">
          </td>
          <td>{{ $p->user->name }} <br/>
             <span class="badge badge-dark mr-2" style="font-size: 0.7rem;">
            {{ $p->user->tenant_id}}
            </span>
          </td>
          <td>
            <span class="badge 
              @if($p->status=='Approved') badge-success 
              @elseif($p->status=='Rejected') badge-danger 
              @else badge-warning @endif">
              {{ $p->status }}
            </span>
          </td>
          {{-- add/update by tanmay das 04-12-26: latest KYC status and when it last changed (same as admin/landlord-profiles) --}}
          @php
            $kyc = $p->user->kycVerification;
            [$kycLabel, $kycBadge] = \App\Models\TenantKycVerification::statusBadge($kyc->status ?? null);
            $kycTz = $p->submission_timezone ?: ($p->user->display_timezone ?: config('app.timezone'));
            $kycAt = $kyc && $kyc->updated_at ? $kyc->updated_at->copy()->setTimezone($kycTz) : null;
          @endphp
          <td class="text-nowrap">
            <span class="badge {{ $kycBadge }}">{{ $kycLabel }}</span>
            @if($kycAt)
              <br><small class="text-muted" title="KYC last updated: {{ $kycAt->format('l, F j, Y g:i A T') }}">{{ $kycAt->format('d M Y, g:i A T') }}</small>
            @endif
          </td>
          <td>{{ $p->user->email }}</td>
          <td>{{ $p->user->mobile }}</td>
          
          {{-- add/update by tanmay das 27-10-26: date + time in the tenant's time zone, short form ("27 Oct 2026" /
               "6:54 PM EDT"). Profiles submitted since this change carry submitted_at + the zone they submitted from;
               older ones fall back to created_at in their province's zone (User::display_timezone). --}}
          @php
            $pTz = $p->submission_timezone ?: (optional($p->user)->display_timezone ?: config('app.timezone'));
            $pAt = $p->submitted_at ?: $p->created_at;
            $pLocal = $pAt ? $pAt->copy()->setTimezone($pTz) : null;
          @endphp
          <td class="text-nowrap">
            @if($pLocal)
              <time datetime="{{ $pLocal->toIso8601String() }}" title="{{ $pLocal->format('l, F j, Y g:i A') }} ({{ $pTz }})">
                {{ $pLocal->format('d M Y') }}<br>
                <small class="text-muted">{{ $pLocal->format('g:i A T') }}</small>
              </time>
            @else
              &mdash;
            @endif
          </td>
          <td>
            <a href="{{ route('admin.tenant.applications.show',$p) }}" class="btn btn-sm btn-primary">
             <i class="fas fa-eye"></i>
            </a>
          </td>
        </tr>
      @empty
        <tr><td colspan="9" class="text-center py-4">No {{ $tab }} applications found.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  </div>
  @if($applications->hasPages())
    <div class="card-footer d-flex justify-content-center">{{ $applications->withQueryString()->links() }}</div>
  @endif
</div>
@endsection

@push('styles')
<style>
    /* add/update by tanmay das 19-10-26: Incomplete tab red while it has rows */
    .nav-tabs .nav-link.tab-alert,
    .nav-tabs .nav-link.tab-alert i { color: #c62828 !important; }
    body.role-admin .content-wrapper .nav-tabs .nav-link.tab-alert.active { border-color: #c62828 !important; }
</style>
@endpush
