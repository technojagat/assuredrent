{{--
    add/update by tanmay das 07-10-26: the tenant's landlord (the "Current Landlord" entered on step 1), shown in its own
    "Previous Landlord" tab on every tenant-profile page (tenant/application/show, admin/tenant_applications/show,
    landlord/applications/show). From the new landlord's point of view this is the tenant's previous landlord.
    Moved here from partials/tenant-profile/personal-info.

    The page shows the tab only when the tenant rents ($profile->rentedPropertyAnswer() === '1');
    a tenant who answered "No" to "Do you currently live in a rented property?" has no landlord to show.

    Expects:
      $profile               the TenantProfile
      $showReferenceRequest  (optional, default false) whether the step 3 reference email went to this landlord
      $showReferenceAnswers  (optional, default false) the previous landlord's 0-10 answers once submitted -- admin and
                             the landlord reviewing an application; add/update by tanmay das 07-10-26
--}}
@php
    $showReferenceRequest = $showReferenceRequest ?? false;
    $showReferenceAnswers = $showReferenceAnswers ?? false;
    // add/update by tanmay das 07-10-26: the latest reference request to this tenant's landlord (answered via the email link)
    $latestReference = ($showReferenceRequest || $showReferenceAnswers)
        ? \App\Models\LandlordReference::where('tenant_id', $profile->user_id)->latest('id')->first()
        : null;
@endphp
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
                        @if($latestReference?->isSubmitted()) {{-- add/update by tanmay das 07-10-26 --}}
                            <div class="mt-1"><span class="badge badge-success">Responded</span>
                                {{ $latestReference->submitted_at->format('d M Y') }}</div>
                        @elseif($latestReference)
                            <div class="mt-1 small text-muted">Awaiting the landlord's reply</div>
                        @endif
                    </td></tr>
            @endif
        </tbody>
    </table>
</div>

{{-- add/update by tanmay das 07-10-26: the landlord's answers (0-10 each + comment), confirmed by OTP to their email --}}
@if($showReferenceAnswers && $latestReference?->isSubmitted())
    <h6 class="text-muted mb-2 mt-4">Landlord Reference
        <small class="ml-1">— submitted {{ $latestReference->submitted_at->format('d M Y, g:i A') }} by {{ $latestReference->landlord_email }}
            · average <strong>{{ $latestReference->averageScore() }}/10</strong></small></h6>
    <div class="table-responsive">
        <table class="table table-kv mb-0">
            <tbody>
                @foreach(\App\Models\LandlordReference::QUESTIONS as $key => $question)
                    <tr><th>{{ $question }}</th><td><strong>{{ $latestReference->answers[$key] ?? '—' }}</strong> / 10</td></tr>
                @endforeach
                <tr><th>{{ \App\Models\LandlordReference::COMMENTS_QUESTION }}</th><td>{{ $latestReference->comments ?: '—' }}</td></tr>
            </tbody>
        </table>
    </div>
@endif
