{{--
    add/update by tanmay das 16-09-26: a tenant's Personal Info, shared by every page that shows a tenant profile
    (tenant/application/show, admin/tenant_applications/show, landlord/applications/show) so all three show the same
    details. The page supplies the card / tab around it.

    Expects:
      $user                  the tenant (User)
      $profile               their TenantProfile, or null before step 1 is saved
      $showReferenceRequest  (optional, default false) show whether the step 3 reference email went to the landlord
      $personalEditUrl       (optional) an "Edit" link beside the personal details heading
      $showContact           (optional, default true) show the tenant's own Email / Mobile No. rows --
                             add/update by tanmay das 29-09-26: false on the landlord view, where contact
                             info is asked for through "Request for Contact info" instead
--}}
@php
    $showReferenceRequest = $showReferenceRequest ?? false;
    $personalEditUrl      = $personalEditUrl ?? null;
    $showContact          = $showContact ?? true; // add/update by tanmay das 29-09-26: false on the landlord view
    // add/update by tanmay das 22-10-26: false on landlord/applications/show, whose header already shows the photo,
    // name and Tenant ID
    $showIdentity         = $showIdentity ?? true;
    // add/update by tanmay das 22-10-26: App\Support\TenantTrackRecord::for() result; landlord/admin views only
    // null when the tenant has no ratings and no complaints the viewer may see, so the section isn't rendered at all
    $trackRecord          = !empty($trackRecord['has_any']) ? $trackRecord : null;
    $avatarUrl            = $user->avatar_url;
    $yesNo                = fn ($value) => $value === null ? '—' : ($value ? 'Yes' : 'No');
    $rentedAnswer         = $profile?->rentedPropertyAnswer();
    $currentSame          = $profile?->current_address_same;
@endphp

<div class="row">
    {{-- Personal details (entered at register/details) --}}
    <div class="col-lg-6 mb-3">
        <h6 class="text-muted mb-2">
            Personal Details
            @if($personalEditUrl)
                <a href="{{ $personalEditUrl }}" class="small ml-1"><i class="fas fa-pen"></i> Edit</a>
            @endif
        </h6>
        @if($showIdentity)
        <div class="d-flex align-items-center mb-3 tenant-profile-identity">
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
        @endif
        <div class="table-responsive">
            <table class="table table-kv mb-0">
                <tbody>
                    @if($showIdentity)
                    <tr><th>Tenant ID</th><td>{{ $user->tenant_id ?: '—' }}</td></tr>
                    @endif
                    <tr><th>First Name</th><td>{{ $user->first_name ?: '—' }}</td></tr>
                    <tr><th>Middle Name</th><td>{{ $user->middle_name ?: '—' }}</td></tr>
                    <tr><th>Last Name</th><td>{{ $user->last_name ?: '—' }}</td></tr>
                    <tr><th>Date of Birth</th><td>@include('partials.dob-cell', ['user' => $user])</td></tr> {{-- add/update by tanmay das 30-11-26 --}}
                    @if($showContact) {{-- add/update by tanmay das 29-09-26: hidden from landlords --}}
                    <tr><th>Email</th><td>
                        @if($user->email)<a href="mailto:{{ $user->email }}">{{ $user->email }}</a>@else — @endif
                    </td></tr>
                    <tr><th>Mobile No.</th><td>
                        @if($user->mobile)<a href="tel:{{ preg_replace('/[^\d+]/', '', $user->mobile) }}">{{ $user->mobile }}</a>@else — @endif
                    </td></tr>
                    @endif
                    <tr><th>Registered On</th><td>{{ $user->created_at_display ?: '—' }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    @if($profile)

        {{-- Rental status, and the landlord when renting --}}
        <div class="col-lg-6 mb-3">
            <h6 class="text-muted mb-2">Rental Status</h6>
            <div class="table-responsive">
                <table class="table table-kv mb-0">
                    <tbody>
                        <tr><th>Currently Living in a Rented Property</th>
                            <td>{{ $rentedAnswer === null ? '—' : ($rentedAnswer === '1' ? 'Yes' : 'No') }}</td></tr>
                        @if($rentedAnswer === '0')
                            <tr><th>Living in Canada For</th>
                                <td>{{ \App\Models\TenantProfile::CANADA_RESIDENCY_DURATIONS[$profile->canada_residency_duration] ?? '—' }}</td></tr>
                            <tr><th>Remark</th><td>{{ $profile->canada_residency_remark ?: '—' }}</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>

            {{-- add/update by tanmay das 07-10-26: the Current Landlord block moved to its own "Previous Landlord" tab
                 (partials/tenant-profile/previous-landlord), shown only when the tenant rents.
            @if($rentedAnswer === '1')
                <h6 class="text-muted mb-2 mt-3">Current Landlord</h6>
                <div class="table-responsive">
                    <table class="table table-kv mb-0">
                        <tbody>
                            <tr><th>Name</th><td>{{ $profile->current_landlord_name ?: '—' }}</td></tr>
                            <tr><th>Mobile No.</th><td>
                                @if($profile->current_landlord_mobile)
                                    <a href="tel:{{ $profile->current_landlord_mobile }}">{{ $profile->current_landlord_mobile }}</a>
                                @else — @endif
                            </td></tr>
                            <tr><th>Email</th><td>
                                @if($profile->current_landlord_email)
                                    <a href="mailto:{{ $profile->current_landlord_email }}">{{ $profile->current_landlord_email }}</a>
                                @else — @endif
                            </td></tr>
                            <tr><th>Address</th><td>{{ $profile->landlord_address ?: '—' }}</td></tr>
                            <tr><th>House/Apt</th><td>{{ $profile->current_landlord_house_no ?: '—' }}</td></tr>
                            <tr><th>Street</th><td>{{ $profile->current_landlord_street ?: '—' }}</td></tr>
                            <tr><th>Postal Code</th><td>{{ $profile->current_landlord_postal_code ?: '—' }}</td></tr>
                            <tr><th>Country</th><td>{{ $profile->current_landlord_country_id ?: '—' }}</td></tr>
                            <tr><th>Province</th><td>{{ $profile->current_landlord_province_id ?: '—' }}</td></tr>
                            <tr><th>City</th><td>{{ $profile->current_landlord_city_id ?: '—' }}</td></tr>
                            @if($showReferenceRequest)
                                <tr><th>Reference Request</th>
                                    <td>
                                        @if($profile->landlord_feedback_requested_at)
                                            <span class="badge badge-success">Sent</span>
                                            {{ $profile->landlord_feedback_requested_at->format('d M Y') }}
                                            <div class="small text-muted">to {{ $profile->landlord_feedback_requested_to }}</div>
                                        @else
                                            <span class="text-muted">Not sent yet</span>
                                        @endif
                                    </td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            @endif
            --}}
            {{-- add/update by tanmay das 22-10-26: ratings + complaints for landlord/admin views --}}
            @if($trackRecord)
                @include('partials.tenant-profile.track-record', ['trackRecord' => $trackRecord])
            @endif
        </div>

    @elseif($trackRecord)
        <div class="col-lg-6 mb-3">
            @include('partials.tenant-profile.track-record', ['trackRecord' => $trackRecord])
        </div>
    @endif
</div>

@if($profile)
    <div class="row">
        {{-- Current address --}}
        <div class="col-lg-6 mb-3">
            <h6 class="text-muted mb-2">
                Current Address
                @if($currentSame === true)
                    <span class="badge badge-info ml-1">Same as permanent address</span>
                @endif
            </h6>
            <div class="table-responsive">
                <table class="table table-kv mb-0">
                    <tbody>
                        <tr><th>Same as Permanent Address</th><td>{{ $yesNo($currentSame) }}</td></tr>
                        <tr><th>Address</th><td>{{ $profile->tenant_address ?: '—' }}</td></tr>
                        <tr><th>House/Apt</th><td>{{ $profile->living_house_no ?: '—' }}</td></tr>
                        <tr><th>Street</th><td>{{ $profile->living_street ?: '—' }}</td></tr>
                        <tr><th>Postal Code</th><td>{{ $profile->living_postal_code ?: '—' }}</td></tr>
                        <tr><th>Country</th><td>{{ $profile->living_country_id ?: '—' }}</td></tr>
                        <tr><th>Province</th><td>{{ $profile->living_province_id ?: '—' }}</td></tr>
                        <tr><th>City</th><td>{{ $profile->living_city_id ?: '—' }}</td></tr>
                        <tr><th>Living From</th><td>{{ optional($profile->living_from)->format('d M Y') ?: '—' }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Permanent address --}}
        <div class="col-lg-6 mb-3">
            <h6 class="text-muted mb-2">Permanent Address</h6>
            <div class="table-responsive">
                <table class="table table-kv mb-0">
                    <tbody>
                        <tr><th>Address</th><td>{{ $profile->permanent_address ?: '—' }}</td></tr>
                        <tr><th>House/Apt</th><td>{{ $profile->permanent_house_no ?: '—' }}</td></tr>
                        <tr><th>Street</th><td>{{ $profile->permanent_street ?: '—' }}</td></tr>
                        <tr><th>Postal Code</th><td>{{ $profile->permanent_postal_code ?: '—' }}</td></tr>
                        <tr><th>Country</th><td>{{ $profile->permanent_country ?: '—' }}</td></tr>
                        <tr><th>Province</th><td>{{ $profile->permanent_province ?: '—' }}</td></tr>
                        <tr><th>City</th><td>{{ $profile->permanent_city ?: '—' }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@else
    <p class="text-muted mb-0">No address or rental information provided yet.</p>
@endif

@once
    @push('styles')
    <style>
        /* custom-style.css turns every ".d-flex.align-items-center" into a column below 768px; keep the photo and
           name side by side here */
        .tenant-profile-identity.d-flex.align-items-center {
            flex-direction: row;
            align-items: center !important;
            gap: 0;
        }
    </style>
    @endpush
@endonce
