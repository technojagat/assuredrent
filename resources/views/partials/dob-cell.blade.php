{{--
    add/update by tanmay das 30-11-26: Date of Birth value cell, shared by every tenant / landlord profile view.
    Expects $user (User); optional $kyc (TenantKycVerification) and $landlordProfile (LandlordProfile).
    Shows the KYC-verified date when there is one, otherwise the date entered at registration, and flags
    a difference between the two.
--}}
@php $dobInfo = $user->dateOfBirthInfo($kyc ?? null, $landlordProfile ?? null); @endphp
@if($dobInfo['date'])
    {{ $dobInfo['date']->format('d M Y') }}
    <small class="text-muted">({{ $dobInfo['date']->age }} yrs)</small>
    @if($dobInfo['verified'])
        <span class="badge badge-success ml-1"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i>From Verified ID</span>
    @else
        <span class="badge badge-light ml-1">As entered at registration</span>
    @endif
    @if($dobInfo['mismatch'])
        <div class="small text-danger mt-1">
            <i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i>Entered at registration: {{ $dobInfo['entered']->format('d M Y') }} (differs from the ID)
        </div>
    @endif
@else
    <span class="text-muted">Not provided</span>
@endif
