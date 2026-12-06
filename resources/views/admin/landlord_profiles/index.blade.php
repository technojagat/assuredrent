@extends('layouts.admin')
@section('title', 'Landlord Profiles')

@section('content')
<div class="card">
    <div class="card-header">
        <h4 class="mb-0"><i class="fas fa-user-tie mr-2"></i> Landlord Profiles</h4>
    </div>

    <div class="card-body pb-0">
        <ul class="nav nav-tabs landlord-profile-tabs">
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'pending' ? 'active' : '' }}" href="{{ route('admin.landlord.profiles.index') }}"
                   @if($tab === 'pending') aria-current="page" @endif>
                    <i class="fas fa-hourglass-half mr-1"></i> Pending
                    <span class="badge badge-pill badge-warning ml-1">{{ $counts['pending'] }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'approved' ? 'active' : '' }}" href="{{ route('admin.landlord.profiles.index', ['tab' => 'approved']) }}"
                   @if($tab === 'approved') aria-current="page" @endif>
                    <i class="fas fa-check-circle mr-1"></i> Approved
                    <span class="badge badge-pill badge-success ml-1">{{ $counts['approved'] }}</span>
                    @if($kycPendingCount > 0)
                        <span class="tab-corner-count" title="KYC pending: {{ $kycPendingCount }}" aria-hidden="true">{{ $kycPendingCount }}</span>
                        <span class="sr-only"> ({{ $kycPendingCount }} with KYC pending)</span>
                    @endif
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'rejected' ? 'active' : '' }}" href="{{ route('admin.landlord.profiles.index', ['tab' => 'rejected']) }}"
                   @if($tab === 'rejected') aria-current="page" @endif>
                    <i class="fas fa-times-circle mr-1"></i> Rejected
                    <span class="badge badge-pill badge-danger ml-1">{{ $counts['rejected'] }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'incomplete' ? 'active' : '' }} {{ $counts['incomplete'] > 0 ? 'tab-alert' : '' }}" href="{{ route('admin.landlord.profiles.index', ['tab' => 'incomplete']) }}"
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
                        <th>Photo</th>
                        <th>Name (ID)</th>
                        <th>Status</th>
                        <th>KYC Status</th>
                        <th>Email</th>
                        <th>Phone No.</th>
                        <th>Date</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($profiles as $idx => $p)
                        <tr>
                            <td>{{ $profiles->firstItem() + $idx }}</td>
                            <td>
                                <img src="{{ $p->user->avatar_url ?: \App\Support\DefaultAvatar::url() }}"
                                     alt="{{ $p->user->avatar_url ? 'Profile picture of ' . $p->user->name : 'No profile picture for ' . $p->user->name }}"
                                     class="rounded-circle tenant-list-avatar" width="48" height="48" loading="lazy"
                                     onerror="this.onerror=null;this.src='{{ \App\Support\DefaultAvatar::url() }}';">
                            </td>
                            <td>
                                {{ $p->user->name }}<br/>
                                @if($p->user->landlord_id)
                                    <span class="badge badge-dark mr-2" style="font-size: 0.7rem;">
                                        {{ $p->user->landlord_id }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="badge
                                    @if($p->status === 'Approved') badge-success
                                    @elseif($p->status === 'Rejected') badge-danger
                                    @elseif($p->status === 'Incomplete') badge-secondary
                                    @else badge-warning @endif">
                                    {{ $p->status }}
                                </span>
                            </td>
                            {{-- add/update by tanmay das 02-12-26 - latest KYC status and when it last changed --}}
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
                                <a href="{{ route('admin.landlord.profiles.show', $p) }}" class="btn btn-sm btn-primary" aria-label="View landlord profile">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4">No {{ $tab }} landlord profiles found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($profiles->hasPages())
        <div class="card-footer d-flex justify-content-center">{{ $profiles->withQueryString()->links() }}</div>
    @endif
</div>
@endsection

@push('styles')
<style>
    /* add/update by tanmay das 02-12-26 - KYC-pending count on the Approved tab's top right corner.
       The strip clips overflow, so it gets top padding for the badge to stick out into. */
    .landlord-profile-tabs { padding-top: 11px; }
    .landlord-profile-tabs .nav-link { position: relative; }
    .landlord-profile-tabs .tab-corner-count {
        position: absolute; top: -10px; right: -8px; min-width: 22px; height: 22px; padding: 0 6px;
        border-radius: 11px; background: #c62828; color: #fff; font-size: 12px; font-weight: 700;
        line-height: 22px; text-align: center;
    }
    .nav-tabs .nav-link.tab-alert,
    .nav-tabs .nav-link.tab-alert i { color: #c62828 !important; }
    body.role-admin .content-wrapper .nav-tabs .nav-link.tab-alert.active { border-color: #c62828 !important; }
</style>
@endpush
