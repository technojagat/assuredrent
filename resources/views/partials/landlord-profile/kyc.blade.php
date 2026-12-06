{{-- add/update by tanmay das 02-12-26 - read-only KYC details of a landlord (admin landlord profile page).
     Expects: $user, $profile, $kyc (latest TenantKycVerification or null) --}}
@php
    [$kycLabel, $kycBadge] = \App\Models\TenantKycVerification::statusBadge($kyc->status ?? null);
    [$nameLabel, $nameBadge] = match ($kyc->name_match_status ?? null) {
        'match'       => ['Name matches', 'badge-success'],
        'partial'     => ['Partial match', 'badge-warning'],
        'mismatch'    => ['Name does not match', 'badge-danger'],
        'unavailable' => ['No name on ID', 'badge-secondary'],
        default       => ['Not checked yet', 'badge-secondary'],
    };
    $kycTz = $profile->submission_timezone ?: ($user->display_timezone ?: config('app.timezone'));
    $kycTime = fn ($at) => $at ? $at->copy()->setTimezone($kycTz)->format('d M Y, g:i A T') : '—';
@endphp

@if(!$kyc)
    <p class="mb-0"><span class="badge badge-secondary mr-2">Not Started</span> This landlord has not started KYC yet.</p>
@else
    <div class="row">
        <div class="col-lg-6 mb-3">
            <h6 class="font-weight-bold">Verification</h6>
            <table class="table table-bordered table-kv mb-0">
                <tbody>
                    <tr><th>KYC Status</th><td><span class="badge {{ $kycBadge }}">{{ $kycLabel }}</span></td></tr>
                    @if($kyc->status === 'rejected')
                        <tr><th>Reason for Rejection</th><td class="text-danger">{{ $kyc->rejection_reason ?: '—' }}</td></tr>
                    @endif
                    <tr><th>Started On</th><td>{{ $kycTime($kyc->started_at ?: $kyc->created_at) }}</td></tr>
                    <tr><th>Completed On</th><td>{{ $kycTime($kyc->completed_at) }}</td></tr>
                    <tr><th>Last Updated</th><td>{{ $kycTime($kyc->updated_at) }}</td></tr>
                </tbody>
            </table>
        </div>
        <div class="col-lg-6 mb-3">
            <h6 class="font-weight-bold">ID Details</h6>
            <table class="table table-bordered table-kv mb-0">
                <tbody>
                    <tr><th>Document Type</th><td>{{ $kyc->id_document_type ?: '—' }}</td></tr>
                    <tr><th>Name on ID</th><td>{{ $kyc->id_full_name ?: (trim($kyc->id_first_name . ' ' . $kyc->id_last_name) ?: '—') }}</td></tr>
                    <tr><th>Registered Name</th><td>{{ $user->display_name ?: '—' }}</td></tr>
                    <tr>
                        <th>Name Check</th>
                        <td>
                            <span class="badge {{ $nameBadge }}">{{ $nameLabel }}</span>
                            @if($kyc->name_match_reason)<div class="small mt-1">{{ $kyc->name_match_reason }}</div>@endif
                        </td>
                    </tr>
                    <tr><th>Date of Birth (from ID)</th><td>{{ $kyc->id_date_of_birth ? $kyc->id_date_of_birth->format('d M Y') : '—' }}</td></tr>
                    <tr>
                        <th>Date of Birth (registration)</th>
                        <td>
                            {{ $user->date_of_birth ? $user->date_of_birth->format('d M Y') : '—' }}
                            @if($user->date_of_birth && $kyc->id_date_of_birth)
                                @if($kyc->id_date_of_birth->isSameDay($user->date_of_birth))
                                    <span class="badge badge-success ml-1">Matches the ID</span>
                                @else
                                    <span class="badge badge-danger ml-1">Differs from the ID</span>
                                @endif
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    @if(\App\Support\AdminAccess::can('admin.kyc_reviews.show'))
        <a href="{{ route('admin.kyc_reviews.show', $kyc) }}" class="btn btn-sm btn-primary">
            <i class="fas fa-id-card mr-1" aria-hidden="true"></i>{{ $kyc->status === 'pending_review' ? 'Review KYC' : 'Open KYC Review' }}
        </a>
    @endif
@endif
