{{--
    add/update by tanmay das 30-11-26: Shared Landlord Personal Info partial (used on landlord/profile/show and admin/landlord_profiles/show)
    Expects:
      $user             the landlord (User)
      $profile          their LandlordProfile
      $kyc              optional latest TenantKycVerification
      $personalEditUrl  optional Edit link next to Personal Details
      $showAdminMeta    optional boolean (default false) to show IP / submission metadata for Admin
--}}
@php
    $personalEditUrl = $personalEditUrl ?? null;
    $showAdminMeta   = $showAdminMeta ?? false;
    $avatarUrl       = $user->avatar_url;
    $dob             = $profile?->date_of_birth ?: $kyc?->id_date_of_birth;
@endphp

<div class="row">
    <div class="col-lg-6 mb-3">
        <h6 class="text-muted mb-2">
            Personal Details
            @if($personalEditUrl)
                <a href="{{ $personalEditUrl }}" class="small ml-1"><i class="fas fa-pen"></i> Edit</a>
            @endif
        </h6>

        <div class="d-flex align-items-center mb-3 landlord-profile-identity">
            @if($avatarUrl)
                <img src="{{ $avatarUrl }}" alt="Profile picture of {{ $user->display_name }}"
                     class="rounded-circle mr-3 flex-shrink-0" style="width:72px;height:72px;object-fit:cover;">
            @else
                <span class="rounded-circle bg-light text-muted d-inline-flex align-items-center justify-content-center mr-3 flex-shrink-0"
                      style="width:72px;height:72px;font-size:1.75rem;" aria-hidden="true"><i class="fas fa-user"></i></span>
            @endif
            <div>
                <div class="font-weight-bold">{{ $user->display_name ?: '—' }}</div>
                <small class="text-muted">{{ $avatarUrl ? 'Profile picture on file' : 'No profile picture uploaded' }}</small>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-kv mb-0">
                <tbody>
                    <tr><th>Landlord ID</th><td>{{ $user->landlord_id ?: '—' }}</td></tr>
                    <tr><th>First Name</th><td>{{ $user->first_name ?: '—' }}</td></tr>
                    <tr><th>Middle Name</th><td>{{ $user->middle_name ?: '—' }}</td></tr>
                    <tr><th>Last Name</th><td>{{ $user->last_name ?: '—' }}</td></tr>
                    <tr>
                        <th>Date of Birth</th>
                        {{-- add/update by tanmay das 30-11-26: verified (KYC / profile) date, else the one entered at registration --}}
                        <td>@include('partials.dob-cell', ['user' => $user, 'kyc' => $kyc ?? null, 'landlordProfile' => $profile])</td>
                    </tr>
                    <tr><th>Email</th><td>
                        @if($user->email)<a href="mailto:{{ $user->email }}">{{ $user->email }}</a>@else — @endif
                    </td></tr>
                    <tr><th>Mobile No.</th><td>
                        @if($user->mobile)<a href="tel:{{ preg_replace('/[^\d+]/', '', $user->mobile) }}">{{ $user->mobile }}</a>@else — @endif
                    </td></tr>
                    <tr><th>Registered On</th><td>{{ $user->created_at_display ?: '—' }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-6 mb-3">
        <h6 class="text-muted mb-2">Permanent Address</h6>
        <div class="table-responsive">
            <table class="table table-kv mb-0">
                <tbody>
                    <tr><th>Address</th><td>{{ $user->user_address ?: '—' }}</td></tr>
                    <tr><th>House/Apt</th><td>{{ $user->house_no ?: '—' }}</td></tr>
                    <tr><th>Street</th><td>{{ $user->street_name ?: '—' }}</td></tr>
                    <tr><th>Postal Code</th><td>{{ $user->postal_code ?: '—' }}</td></tr>
                    <tr><th>Country</th><td>{{ $user->country ?: '—' }}</td></tr>
                    <tr><th>Province</th><td>{{ $user->province ?: '—' }}</td></tr>
                    <tr><th>City</th><td>{{ $user->city ?: '—' }}</td></tr>
                </tbody>
            </table>
        </div>

        @if($showAdminMeta)
            <h6 class="text-muted mb-2 mt-3">Verification &amp; Activity</h6>
            <div class="table-responsive">
                <table class="table table-kv mb-0">
                    <tbody>
                        <tr>
                            <th>KYC Status</th>
                            <td>
                                @if($kyc && $kyc->isApproved())
                                    <span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i>Verified</span>
                                @elseif($kyc && $kyc->isPendingReview())
                                    <span class="badge badge-info">Pending Review</span>
                                @elseif($kyc && $kyc->isPending())
                                    <span class="badge badge-warning">In Progress</span>
                                @elseif($kyc && $kyc->isRejected())
                                    <span class="badge badge-danger">Rejected</span>
                                @else
                                    <span class="badge badge-secondary">Not Started</span>
                                @endif
                            </td>
                        </tr>
                        <tr><th>Registration IP</th><td>{{ $user->registration_ip ?: '—' }}</td></tr>
                        <tr><th>Last Login</th><td>{{ $user->last_login_at_display ?: '—' }}</td></tr>
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@once
    @push('styles')
    <style>
        .landlord-profile-identity.d-flex.align-items-center {
            flex-direction: row;
            align-items: center !important;
            gap: 0;
        }
    </style>
    @endpush
@endonce
