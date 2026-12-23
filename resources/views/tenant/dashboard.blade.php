@extends('layouts.admin')
@section('title', 'Tenant Dashboard')

@section('content')
<div class="container-fluid">
  {{-- add/update by tanmay das 05-11-26: My Rating moved to the profile dropdown; the left column takes the full width
       when no card is left for the right one --}}
  @php $hasLandlordCard = true; // add/update by tanmay das 06-11-26: Current Landlord card is always shown
       $hasSideCards = $hasLandlordCard || $agreementProgress->isNotEmpty() || $agreementsToSign->isNotEmpty() || $incomeVerificationRequests->isNotEmpty() || $rentReportingConsents->isNotEmpty(); @endphp
  <div class="row">
    <div class="{{ $hasSideCards ? 'col-lg-8' : 'col-12' }}">
      {{-- Applied Properties --}}
      <div class="card card-outline card-info">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title mb-0">
            <i class="fas fa-file-alt mr-2"></i>Applied Properties
          </h3>
          <span class="badge badge-info">Total: {{ $applicationsTotal ?? 0 }}</span>
        </div>

        <div class="card-body p-0">
          {{-- add/update by tanmay das 15-08-26: $applied is now a paginator -- isEmpty() must be
               called on it directly (collect() on a paginator wraps its toArray() metadata, which
               is never empty, so the "no applications yet" message would never show) --}}
          @if($applied->isEmpty())
            <div class="p-3 text-muted">You haven’t applied to any property yet.</div>
          @else
            <ul class="list-group list-group-flush">
              @foreach($applied as $row)
                @php
                  $st = strtolower($row->status);
                  $badge = $st === 'approved' ? 'success' :
                           ($st === 'rejected' ? 'danger' : 'warning');
                @endphp
                {{-- add/update by tanmay das 01-09-26: property ID under the title, same
                     badge convention as the tenant property list. align-items-center →
                     align-items-start so the status/date column stays level with the title
                     instead of drifting down beside the two-line left column. --}}
                <li class="list-group-item d-flex justify-content-between align-items-start">
                  <span>
                    <a href="{{ route('tenant.properties.show', $row->property_id) }}" data-toggle="tooltip" data-placement="top" title="View Property"><span class="property-name">{{ $row->property_title }}</span></a>
                    {{-- add/update by tanmay das 05-11-26: the landlord finalized this tenant for the property --}}
                    @if($row->finalized_at && $st !== 'rejected')
                      <span class="badge badge-success ml-1"><i class="fas fa-check-circle mr-1"></i>Finalized</span>
                    @endif
                    @if($row->property_identifier)
                      <br/>
                      <span class="badge badge-dark" style="font-size: 0.7rem;">
                        <i class="fas fa-hashtag"></i>
                        {{ $row->property_identifier }}
                      </span>
                    @endif
                  </span>
                  <span class="text-right">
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

        {{-- add/update by tanmay das 15-08-26: pagination (5/page), same as the landlord dashboard --}}
        @if($applied->hasPages())
          <div class="card-footer">
            {{ $applied->onEachSide(1)->links('pagination::bootstrap-4') }}
          </div>
        @endif

        {{-- View All button --}}
        @if(($applicationsTotal ?? 0) > 5)
          <div class="card-footer text-center">
            <a href="{{ route('tenant.property_applications.index') }}" class="btn btn-sm btn-outline-info">
              View All
            </a>
          </div>
        @endif
      </div>

    </div>

    @if($hasSideCards)
    <div class="col-lg-4" id="tenantSideCol">
      {{-- Current Landlord / Profile Fallback (add/update by tanmay das 06-11-26: moved to the right col-4, like the landlord dashboard) --}}
      @if(true) {{-- always shown; was $activeTenancy || $tprof --}}
        <div class="card card-outline card-secondary">
          <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-user-tie mr-2"></i>Current Landlord</h3>
          </div>
          {{-- add/update by tanmay das 06-11-26: laid out like the landlord dashboard's Current Tenant card -- photo left,
               details right, the whole card is a link. Only the landlord of a finalized application
               (Approved + agreement number); it opens the property's Landlord tab. --}}
          <div class="card-body">
            @if($activeTenancy)
              @php $llPhoto = $activeTenancy->landlord_avatar_url ?: \App\Support\DefaultAvatar::url(); @endphp
              <a href="{{ $activeTenancy->landlord_url }}" class="tenant-slide"
                 aria-label="View landlord {{ $activeTenancy->landlord_name }}">
                <img src="{{ $llPhoto }}" class="tenant-slide-photo" width="72" height="72"
                     alt="{{ $activeTenancy->landlord_avatar_url ? 'Profile picture of '.$activeTenancy->landlord_name : 'No profile picture for '.$activeTenancy->landlord_name }}"
                     onerror="this.onerror=null;this.src='{{ \App\Support\DefaultAvatar::url() }}';">
                <span class="tenant-slide-body">
                  <span class="tenant-slide-name">{{ $activeTenancy->landlord_name }}</span>
                  @if($activeTenancy->landlord_code)
                    <span class="badge badge-dark tenant-slide-id"><i class="fas fa-hashtag"></i> {{ $activeTenancy->landlord_code }}</span>
                  @endif
                  <span class="tenant-slide-meta"><i class="fas fa-home mr-1"></i><span class="property-name">{{ $activeTenancy->property_title }}</span></span>
                  @if($activeTenancy->final_move_on_date)
                    <span class="tenant-slide-meta"><i class="fas fa-truck-moving mr-1"></i>Move-in {{ \Carbon\Carbon::parse($activeTenancy->final_move_on_date)->format('d M Y') }}</span>
                  @endif
                  <span class="tenant-slide-link">View Landlord <i class="fas fa-arrow-right ml-1"></i></span>
                </span>
              </a>
            {{-- add/update by tanmay das 06-11-26: the previous landlord from the tenant profile is no longer shown here --
                 Current Landlord comes only from a finalized application.
            @elseif(filled($tprof->current_landlord_name ?? null))
              @php $llAddr = trim(collect([$tprof->current_landlord_house_no ?? null, $tprof->current_landlord_street ?? null, $tprof->current_landlord_postal_code ?? null])->filter()->implode(', ')); @endphp
              <a href="{{ route('tenant.app.show') }}#previous-landlord" class="tenant-slide"
                 aria-label="View landlord {{ $tprof->current_landlord_name }}">
                <img src="{{ \App\Support\DefaultAvatar::url() }}" class="tenant-slide-photo" width="72" height="72"
                     alt="No profile picture for {{ $tprof->current_landlord_name }}">
                <span class="tenant-slide-body">
                  <span class="tenant-slide-name">{{ $tprof->current_landlord_name }}</span>
                  <span class="tenant-slide-meta"><i class="fas fa-map-marker-alt mr-1"></i>{{ $llAddr ?: '—' }}</span>
                  <span class="tenant-slide-link">View Landlord <i class="fas fa-arrow-right ml-1"></i></span>
                </span>
              </a>
            --}}
            @else
              <div class="text-muted">No current landlord yet. Your landlord shows here once your application is finalized and the agreement number is issued.</div>
            @endif
          </div>
        </div>
      @endif
      {{-- My Rating: hidden, shown in the profile dropdown; change false to true to bring the card back --}}
      @if (false)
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
      @endif

      {{-- add/update by tanmay das 28-10-26: after the signed copy -- agreement number pending / issued, and the move-in
           inspection report to upload. id is the target of the accepted-application notification. --}}
      @if($agreementProgress->isNotEmpty())
        <div class="card card-outline card-success mt-3" id="agreement-progress">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">
              <i class="fas fa-file-contract mr-2" aria-hidden="true"></i>Agreement &amp; Move-in
            </h3>
            <span class="badge badge-success">{{ $agreementProgress->count() }}</span>
          </div>
          <div class="card-body">
            @foreach($agreementProgress as $ap)
              @php
                $apProperty = $ap->property;
                $apLandlord = optional($apProperty)->user;
              @endphp
              <div class="border rounded p-2 {{ $loop->last ? '' : 'mb-2' }}">
                <div class="font-weight-bold">
                  <span class="property-name">{{ optional($apProperty)->property_title ?? 'Property' }}</span>
                  @if(optional($apProperty)->property_identifier)
                    <span class="badge badge-dark ml-1"><i class="fas fa-hashtag" aria-hidden="true"></i> {{ $apProperty->property_identifier }}</span>
                  @endif
                </div>
                <div class="small mb-2">
                  Landlord {{ optional($apLandlord)->name ?? '—' }}
                  @if($ap->application_id)
                    &middot; Application <span class="application-no">{{ $ap->application_id }}</span>
                  @endif
                  @if($ap->final_move_on_date)
                    &middot; Move-in {{ $ap->final_move_on_date->format('d M Y') }}
                  @endif
                </div>

                @if($ap->agreement_id)
                  {{-- number issued: show it, then ask for the move-in inspection report --}}
                  <div class="small mb-1">
                    <i class="fas fa-check-circle text-success mr-1" aria-hidden="true"></i>
                    <strong>Agreement number issued:</strong> <span class="application-no">{{ $ap->agreement_id }}</span>
                  </div>
                  {{-- add/update by tanmay das 22-12-26: final rent terms set with the agreement number --}}
                  @php $apRentTerms = \App\Models\TenantApplication::rentTermsText($ap->final_rent_amount ?? null, $ap->rent_due_day ?? null); @endphp
                  @if($apRentTerms)
                    <div class="small mb-1"><strong>Rent terms:</strong> {{ $apRentTerms }}</div>
                  @endif
                  @if($ap->agreement_date_display)
                    <div class="small mb-2 text-muted">Issued {{ $ap->agreement_date_display }}</div>
                  @endif
                  <div class="alert alert-warning py-2 px-2 small mb-2">
                    <i class="fas fa-hand-point-right mr-1" aria-hidden="true"></i>
                    <strong>Next:</strong> fill in the move-in inspection form with your landlord on move-in day and upload it.
                  </div>
                  <a href="{{ route('tenant.applications.show', ['application' => $ap->id, 'tab' => 'movein']) }}"
                     class="btn btn-sm btn-primary">
                    <i class="fas fa-clipboard-check mr-1" aria-hidden="true"></i> Upload Move-in Inspection Report
                  </a>
                @else
                  {{-- signed copy in, waiting for the landlord --}}
                  <div class="small mb-1">
                    <i class="fas fa-check-circle text-success mr-1" aria-hidden="true"></i>
                    <strong>Signed agreement uploaded</strong>
                    @if($ap->signed_agreement_uploaded_display)
                      <span class="text-muted">&middot; {{ $ap->signed_agreement_uploaded_display }}</span>
                    @endif
                  </div>
                  <div class="small mb-2">
                    <i class="fas fa-hourglass-half text-secondary mr-1" aria-hidden="true"></i>
                    Your landlord will review it and issue the <strong>agreement number</strong>. You will get an email when it is issued.
                  </div>
                  <a href="{{ route('tenant.applications.show', ['application' => $ap->id, 'tab' => 'agreement']) }}"
                     class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-eye mr-1" aria-hidden="true"></i> View Agreement
                  </a>
                @endif
              </div>
            @endforeach
          </div>
        </div>
      @endif

      {{-- add/update by tanmay das 28-10-26: agreement sent by the landlord (Finalize) waiting for the tenant to sign
           and upload it. id is the target of the "Agreement ready to sign" notification. --}}
      @if($agreementsToSign->isNotEmpty())
        <div class="card card-outline card-warning mt-3" id="agreement-to-sign">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">
              <i class="fas fa-file-signature mr-2" aria-hidden="true"></i>Agreement to Sign
            </h3>
            <span class="badge badge-warning">{{ $agreementsToSign->count() }}</span>
          </div>
          <div class="card-body">
            <p class="small mb-3">
              Your landlord has chosen you and sent the rental agreement. Please sign it and upload the signed copy.
              The agreement is also in your email.
            </p>
            @foreach($agreementsToSign as $agr)
              @php
                $signBy = $agr->agreement_sign_by ? \Carbon\Carbon::parse($agr->agreement_sign_by) : null;
                $overdue = $signBy && $signBy->endOfDay()->isPast();
                $sentAt = $agr->agreement_sent_at ?: $agr->finalized_at;
              @endphp
              <div class="border rounded p-2 {{ $loop->last ? '' : 'mb-2' }}">
                <div class="font-weight-bold">
                  <span class="property-name">{{ $agr->property_title ?? 'Property' }}</span>
                  @if($agr->property_identifier)
                    <span class="badge badge-dark ml-1"><i class="fas fa-hashtag" aria-hidden="true"></i> {{ $agr->property_identifier }}</span>
                  @endif
                </div>
                <div class="small">
                  Sent by {{ $agr->landlord_name ?? 'your landlord' }}
                  @if($agr->application_code)
                    &middot; Application <span class="application-no">{{ $agr->application_code }}</span>
                  @endif
                </div>
                <div class="small mb-2">
                  @if($sentAt)
                    Sent {{ \Carbon\Carbon::parse($sentAt)->format('d M Y') }}
                  @endif
                  @if($signBy)
                    &middot;
                    @if($overdue)
                      <span class="text-danger font-weight-bold">Sign-by date passed ({{ $signBy->format('d M Y') }})</span>
                    @else
                      Sign &amp; upload by <strong>{{ $signBy->format('d M Y') }}</strong>
                    @endif
                  @endif
                  @if($agr->final_move_on_date)
                    &middot; Move-in {{ \Carbon\Carbon::parse($agr->final_move_on_date)->format('d M Y') }}
                  @endif
                </div>
                <a href="{{ route('tenant.applications.show', ['application' => $agr->id, 'tab' => 'agreement']) }}"
                   class="btn btn-sm btn-primary">
                  <i class="fas fa-file-signature mr-1" aria-hidden="true"></i> Sign &amp; Upload Agreement
                </a>
              </div>
            @endforeach
          </div>
        </div>
      @endif

      {{-- add/update by tanmay das 22-12-26: rent payment reporting consent requests waiting for the tenant's answer
           (also emailed). id is a link target. --}}
      @if($rentReportingConsents->isNotEmpty())
        <div class="card card-outline card-warning mt-3" id="rent-reporting-consent">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">
              <i class="fas fa-file-invoice-dollar mr-2" aria-hidden="true"></i>Rent Reporting Consent
            </h3>
            <span class="badge badge-warning">{{ $rentReportingConsents->count() }}</span>
          </div>
          <div class="card-body">
            <p class="small mb-3">
              Your landlord is asking for your permission to report your rent payments to FrontLobby.
              Please review the request and approve or decline it. The request is also in your email.
            </p>
            @foreach($rentReportingConsents as $rrc)
              @php $rrcTerms = \App\Models\TenantApplication::rentTermsText($rrc->application?->final_rent_amount, $rrc->application?->rent_due_day); @endphp
              <div class="border rounded p-2 {{ $loop->last ? '' : 'mb-2' }}">
                <div class="font-weight-bold">
                  <span class="property-name">{{ $rrc->property?->property_title ?? 'Property' }}</span>
                  @if($rrc->property?->property_identifier)
                    <span class="badge badge-dark ml-1"><i class="fas fa-hashtag" aria-hidden="true"></i> {{ $rrc->property->property_identifier }}</span>
                  @endif
                </div>
                <div class="small">
                  Requested by {{ $rrc->landlord?->name ?? 'your landlord' }}
                  @if($rrc->requested_at)
                    on {{ \Carbon\Carbon::parse($rrc->requested_at)->format('d M Y') }}
                  @endif
                  @if($rrc->agreement_id)
                    &middot; Agreement <strong>{{ $rrc->agreement_id }}</strong>
                  @endif
                </div>
                @if($rrcTerms)
                  <div class="small mb-2">{{ $rrcTerms }}</div>
                @endif
                <a href="{{ route('tenant.rent-reporting.consent.show', $rrc->token) }}" class="btn btn-sm btn-primary mt-1">
                  <i class="fas fa-user-check mr-1" aria-hidden="true"></i> Review &amp; Respond
                </a>
              </div>
            @endforeach
          </div>
        </div>
      @endif

      {{-- Income Verification Requests - add/update by tanmay das 22-08-26 --}}
      @if($incomeVerificationRequests->isNotEmpty())
        {{-- add/update by tanmay das 28-09-26: id is the target of the "Income verification requested" notification --}}
        <div class="card card-outline card-danger mt-3" id="income-verification">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0">
              <i class="fas fa-money-bill-wave mr-2"></i>Income Verification Requested
            </h3>
            <span class="badge badge-danger">{{ $incomeVerificationRequests->count() }}</span>
          </div>
          <div class="card-body">
            <p class="text-muted small mb-3">
              A landlord has asked you to verify your income through our banking partner.
              Your application can't move forward until this is done.
            </p>

            {{-- add/update by tanmay das 22-08-26: the list keeps the height of two requests
                 and scrolls beyond that, so a tenant with several open requests can't push the
                 rest of the dashboard column down. --}}
            <div class="iv-request-list">
              @foreach($incomeVerificationRequests as $request)
              @php
                $hasLapsed = $request->expires_at && \Carbon\Carbon::parse($request->expires_at)->isPast();
              @endphp
                <div class="border rounded p-2 iv-request-item {{ $loop->last ? '' : 'mb-2' }}" data-iv-key="ivreq:{{ $request->id }}">
                <div class="font-weight-bold">
                  <span class="property-name">{{ $request->property_title ?? 'Property' }}</span>
                  {{-- add/update by tanmay das 28-10-26: property ID next to the name --}}
                  @if($request->property_identifier)
                    <span class="badge badge-dark ml-1"><i class="fas fa-hashtag" aria-hidden="true"></i> {{ $request->property_identifier }}</span>
                  @endif
                </div>
                <div class="small text-muted">
                  Requested by {{ $request->landlord_name ?? 'your landlord' }}
                  @if($request->application_code)
                    &middot; Application #{{ $request->application_code }}
                  @endif
                </div>
                <div class="small text-muted mb-2">
                  @if($request->email_sent_at)
                    Sent {{ \Carbon\Carbon::parse($request->email_sent_at)->diffForHumans() }}
                  @endif
                  @if($request->expires_at)
                    &middot;
                    @if($hasLapsed)
                      <span class="text-danger">Link expired</span>
                    @else
                      Expires {{ \Carbon\Carbon::parse($request->expires_at)->diffForHumans() }}
                    @endif
                  @endif
                </div>

                @if($hasLapsed || ! $request->iframe_url)
                  <span class="text-danger small">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    Please ask your landlord to send a new verification link.
                  </span>
                @elseif($request->status === 'in_progress')
                  <a href="{{ $request->iframe_url }}" target="_blank" rel="noopener noreferrer"
                     class="btn btn-sm btn-warning">
                    <i class="fas fa-hourglass-half mr-1"></i> Resume Verification
                  </a>
                @else
                  <a href="{{ $request->iframe_url }}" target="_blank" rel="noopener noreferrer"
                     class="btn btn-sm btn-danger">
                    <i class="fas fa-money-bill-wave mr-1"></i> Verify My Income
                  </a>
                @endif

                @if($request->application_id)
                  <a href="{{ route('tenant.applications.show', $request->application_id) }}"
                     class="btn btn-sm btn-link">
                    View application
                  </a>
                @endif
                {{-- add/update by tanmay das 28-10-26: hide this request from the dashboard (asks first) --}}
                <button type="button" class="btn btn-sm btn-outline-secondary js-iv-close"
                  aria-label="Close the income verification request for {{ $request->property_title ?? 'this property' }}">
                  <i class="fas fa-times mr-1" aria-hidden="true"></i> Close
                </button>
              </div>
              @endforeach
            </div>

            {{-- <small class="text-muted d-block mt-2">
              <i class="fas fa-lock mr-1"></i>
              Opens our banking partner's secure site in a new tab. AssuredRent never sees your banking password.
            </small> --}}
          </div>
        </div>
      @endif
    </div>
    @endif
  </div>
</div>

{{-- add/update by tanmay das 28-10-26: "Close" on an income-verification request -- confirm, then store it as a
     dismissal of its "ivreq:{id}" key (same endpoint the notification panel uses), and remove it in place. The
     landlord's request is not touched. --}}
@push('scripts')
<script>
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.js-iv-close');
    if (!btn) return;
    var item = btn.closest('[data-iv-key]');
    if (!item) return;

    Swal.fire({
      icon: 'question',
      title: 'Close this request?',
      text: 'It will be removed from your dashboard. Your landlord\'s request stays open, so you can still verify later using the link in your email.',
      showCancelButton: true,
      confirmButtonText: 'Yes, close it',
      cancelButtonText: 'Keep it',
      reverseButtons: true,
      focusCancel: true
    }).then(function (res) {
      if (!res.isConfirmed) return;
      btn.disabled = true;
      fetch(@json(route('notifications.dismiss')), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({ key: item.getAttribute('data-iv-key') })
      }).then(function (r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        var card = document.getElementById('income-verification');
        item.remove();
        var left = card ? card.querySelectorAll('[data-iv-key]').length : 0;
        if (card && left === 0) { card.remove(); }
        else if (card) {
          var badge = card.querySelector('.card-header .badge');
          if (badge) badge.textContent = left;
          var list = card.querySelector('.iv-request-list');
          if (list && left <= 2) { list.style.maxHeight = ''; list.classList.remove('is-scrollable'); }
        }
      }).catch(function () {
        btn.disabled = false;
        Swal.fire({ icon: 'error', title: 'Could not close it', text: 'Please try again.' });
      });
    });
  });
</script>
@endpush

{{-- add/update by tanmay das 22-08-26: clip the income-verification list to exactly two
     requests. Measured from the second item rather than hardcoded, so a request that renders
     taller (wrapped property title, or the "link expired" notice instead of a button) still
     lands on a clean boundary. With two or fewer nothing is clipped. --}}
@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var list = document.querySelector('.iv-request-list');
    if (!list) return;

    var items = list.querySelectorAll('.iv-request-item');
    if (items.length <= 2) return;

    var height = Math.round(items[1].getBoundingClientRect().bottom - list.getBoundingClientRect().top);
    if (height > 0) {
      list.style.maxHeight = height + 'px';
      list.classList.add('is-scrollable');
    }
  });
</script>
@endpush
@endsection
