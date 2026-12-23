@extends('layouts.admin')

@section('title', 'Applicants — ' . $property->property_title)

{{-- add/update by tanmay das 26-09-26: every tenant who applied for one property, opened from the
     count arrow on the dashboard's Applications Received tabs. The tenant-screening and
     income-verification actions (and their acknowledgement modals) moved here from the
     dashboard rows, since the dashboard no longer lists them. --}}
@push('styles')
{{-- add/update by tanmay das 19-10-26: card styles moved to a partial shared with the admin applicants page --}}
@include('partials.applicant-card-styles')
{{-- add/update by tanmay das 28-10-26: "Next step" button + step-by-step guide box on each applicant card --}}
<style>
  .guide-wrap { position: relative; margin-bottom: .75rem; }
  .guide-btn { width: 100%; display: flex; align-items: center; gap: .55rem; text-align: left; padding: .55rem .75rem;
    border-radius: .5rem; border: 1px solid; border-left-width: 4px; font-size: 14px; line-height: 1.35; cursor: pointer; }
  .guide-btn:focus-visible { outline: 3px solid rgba(0, 105, 90, .45); outline-offset: 2px; }
  .guide-btn-text { flex: 1; font-weight: 700; min-width: 0; }
  .guide-btn-more { white-space: nowrap; font-size: 13px; font-weight: 700; text-decoration: underline; }
  .guide-btn-more i { font-size: 11px; transition: transform .15s; }
  .guide-btn[aria-expanded="true"] .guide-btn-more i { transform: rotate(180deg); }
  .guide-btn-act  { background: #fff8e1; border-color: #f0c36d; border-left-color: #c77700; color: #5c3b00; }
  .guide-btn-act > i { color: #c77700; }
  .guide-btn-wait { background: #f1f5f9; border-color: #cbd5e1; border-left-color: #64748b; color: #1C2E4A; }
  .guide-btn-done { background: #ecfdf3; border-color: #a7e3bf; border-left-color: #1b8a4c; color: #145c34; }
  .guide-btn-info { background: #f8fafc; border-color: #e2e8f0; border-left-color: #94a3b8; color: #475569; }

  /* the box: like a tooltip, but larger; positioned by JS next to its button */
  .guide-pop { position: fixed; z-index: 1060; width: 420px; max-width: calc(100vw - 16px); max-height: calc(100vh - 16px);
    overflow-y: auto; background: #fff; color: #1C2E4A; border: 1px solid #d5dbe3; border-radius: .6rem;
    box-shadow: 0 12px 32px rgba(15, 23, 42, .22); padding: .75rem .9rem .5rem; font-size: 14px; }
  .guide-pop[hidden] { display: none; }
  .guide-pop-arrow { position: fixed; width: 14px; height: 14px; background: #fff; border: 1px solid #d5dbe3;
    transform: rotate(45deg); z-index: -1; }
  .guide-pop.is-above .guide-pop-arrow { border-top: 0; border-left: 0; }
  .guide-pop.is-below .guide-pop-arrow { border-bottom: 0; border-right: 0; }
  .guide-pop-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: .5rem; }
  .guide-pop-close { border: 0; background: transparent; font-size: 1.4rem; line-height: 1; color: #475569; padding: 0 .25rem; }
  .guide-pop-close:focus-visible { outline: 2px solid #00695a; }
  .guide-pop-note { margin: 0 0 .5rem; color: #475569; }
  /* add/update by tanmay das 12-12-26: compact vertical stepper -- one line per step, only the current / waiting step
     is expanded; a thin line joins the number circles. --pt / --pl are the step's own padding, so the line always runs
     through the circle centres (also in the highlighted step, which uses negative side margins). */
  .guide-steps { list-style: none; margin: 0; padding: 0; }
  .guide-step { --pt: .3rem; --pl: 0px; display: flex; align-items: flex-start; gap: .6rem; padding: var(--pt) var(--pl); position: relative; }
  .guide-step::before { content: ""; position: absolute; left: calc(var(--pl) + 11px); top: 0; bottom: 0; width: 2px; background: #e2e8f0; }
  .guide-step:first-child::before { top: calc(var(--pt) + 12px); }
  .guide-step:last-child::before { bottom: auto; height: calc(var(--pt) + 12px); }
  .guide-step:only-child::before { display: none; }
  .guide-step.is-done::before { background: #a7e3bf; } /* the done part of the line reads green */
  .guide-step-num { position: relative; z-index: 1; flex: 0 0 24px; height: 24px; border-radius: 50%; display: inline-flex; align-items: center;
    justify-content: center; font-size: 12px; font-weight: 700; background: #fff; color: #475569; border: 2px solid #cbd5e1; }
  .guide-step-body { flex: 1; min-width: 0; padding-top: 1px; }
  .guide-step-title { display: flex; flex-wrap: wrap; align-items: baseline; column-gap: .4rem; row-gap: .1rem; line-height: 1.35; }
  .guide-step-name { font-weight: 700; }
  .guide-step-who { font-weight: 600; font-size: 12px; color: #64748b; }
  .guide-step-text { color: #334155; margin-top: .25rem; font-size: 13.5px; line-height: 1.45; }
  .guide-step-tag { display: inline-block; font-size: 11.5px; font-weight: 700; border-radius: 1rem; padding: 0 .45rem; line-height: 1.5; white-space: nowrap; }
  .tag-done { background: #dcfce7; color: #14532d; }
  .tag-skip { background: #f1f5f9; color: #475569; }
  .tag-now  { background: #c77700; color: #fff; }
  .tag-wait { background: #e2e8f0; color: #1C2E4A; }
  .guide-step.is-done .guide-step-num { background: #1b8a4c; border-color: #1b8a4c; color: #fff; }
  .guide-step.is-done .guide-step-name, .guide-step.is-skipped .guide-step-name, .guide-step.is-na .guide-step-name { color: #475569; font-weight: 600; }
  .guide-step.is-skipped .guide-step-num, .guide-step.is-na .guide-step-num { border-style: dashed; color: #64748b; }
  .guide-step.is-todo .guide-step-name, .guide-step.is-idle .guide-step-name { color: #1C2E4A; font-weight: 600; }
  .guide-step.is-current, .guide-step.is-waiting { --pt: .55rem; --pl: .5rem; margin: .2rem -.5rem; border-radius: .45rem; }
  .guide-step.is-current { background: #fff8e1; box-shadow: inset 3px 0 0 #c77700; }
  .guide-step.is-current .guide-step-num { background: #c77700; border-color: #c77700; color: #fff; }
  .guide-step.is-waiting { background: #f1f5f9; box-shadow: inset 3px 0 0 #64748b; }
  .guide-step.is-waiting .guide-step-num { background: #64748b; border-color: #64748b; color: #fff; }
  /* the margin above/below the highlighted step would break the line -- bridge it */
  .guide-step.is-current::after, .guide-step.is-waiting::after { content: ""; position: absolute; left: calc(var(--pl) + 11px);
    top: -.2rem; bottom: -.2rem; width: 2px; background: #e2e8f0; z-index: 0; }
  .guide-step.is-current:first-child::after, .guide-step.is-waiting:first-child::after { top: calc(var(--pt) + 12px); }
  .guide-step.is-current:last-child::after, .guide-step.is-waiting:last-child::after { bottom: auto; top: 0; height: calc(var(--pt) + 12px); }
  .guide-step.is-current::before, .guide-step.is-waiting::before { display: none; }
  /* compact action button -- the theme's .btn padding / radius / shadow are too big here */
  .guide-pop .btn.guide-go { display: inline-flex; align-items: center; gap: .4rem; width: auto; margin-top: .5rem; padding: .3rem .75rem;
    font-size: 13px; line-height: 1.4; border-radius: .4rem; box-shadow: none;
    background: #00695a !important; border: 1px solid #00695a !important; color: #fff !important; }
  .guide-pop .btn.guide-go:hover { background: #004d42 !important; border-color: #004d42 !important; }
  .guide-pop .btn.guide-go:focus-visible { outline: 3px solid rgba(0, 105, 90, .45); outline-offset: 2px; }
  .guide-pop .btn.guide-go i { font-size: 11px; }
  .guide-step-skip { font-size: 12px; color: #64748b; margin-top: .3rem; }

  /* add/update by tanmay das 28-10-26: icon-only View on the Finalize modal's agreement options */
  .agreement-option .btn-icon-only { width: 38px; height: 34px; padding: 0; display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto; }
  /* add/update by tanmay das 28-10-26: agreement number + move-in date in the header's right side -- stacked blocks,
     small uppercase label above a bold value, each with its own accent; the card is a size container so that a narrow
     card (2 per row at ~1024px, phones) moves them under the identity as two equal columns */
  .applicant-card { container-type: inline-size; }
  .applicant-card .applicant-head { flex-wrap: wrap; align-items: flex-start; position: relative; }
  .applicant-card .applicant-head > .tenant-avatar { align-self: center; }
  .applicant-card .applicant-head > .min-w-0 { flex: 1 1 170px; padding-right: 2.6rem; } /* room for #1 */
  /* Sl. No. pinned to the header's top-right corner, out of the flow, so it never takes its own row */
  .applicant-card .applicant-head > .applicant-slno { position: absolute; top: .85rem; right: 1rem; }
  .applicant-card .applicant-keyfacts { display: flex; flex-direction: column; gap: .4rem; margin: 0 2.6rem 0 auto; flex: 0 0 190px; }
  .applicant-card .applicant-head:has(.applicant-keyfacts) > .min-w-0 { padding-right: 0; }
  .applicant-card .keyfact { padding: .35rem .7rem .4rem; border: 1px solid; border-left-width: 4px; border-radius: .45rem; background: #fff; }
  .applicant-card .keyfact dt { font-size: 12px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase;
    color: #475569; margin: 0 0 .1rem; white-space: nowrap; }
  .applicant-card .keyfact dt i { width: 1rem; margin-right: .1rem; }
  .applicant-card .keyfact dd { margin: 0; font-size: 15px; font-weight: 800; color: #1C2E4A; line-height: 1.3; white-space: nowrap; }
  .applicant-card .keyfact-agr { border-color: #cfe9da; border-left-color: #1b8a4c; background: #f3fbf6; }
  .applicant-card .keyfact-agr dt i { color: #1b8a4c; }
  .applicant-card .keyfact-movein { border-color: #d5e2fb; border-left-color: #2563eb; background: #f3f7ff; }
  .applicant-card .keyfact-movein dt i { color: #2563eb; }
  /* on its own line under the date, so the block keeps its width */
  .applicant-card .keyfact-flag { display: flex; width: max-content; align-items: center; gap: .25rem; margin-top: .25rem;
    font-size: 12px; font-weight: 700; color: #7a4f01; background: #fff3cd; border-radius: 1rem; padding: .05rem .5rem; }
  /* narrow card: the facts drop under the identity as two equal columns ... */
  @container (max-width: 500px) {
    .applicant-card .applicant-keyfacts { flex-direction: row; flex: 1 1 100%; margin: .25rem 0 0; }
    .applicant-card .keyfact { flex: 1 1 0; min-width: 0; }
    .applicant-card .applicant-head:has(.applicant-keyfacts) > .min-w-0 { padding-right: 2.6rem; } /* #1 sits there again */
  }
  /* ... and one under the other when even that is too tight for the agreement number */
  @container (max-width: 380px) {
    .applicant-card .applicant-keyfacts { flex-direction: column; }
  }
  /* the real button the current step points at */
  .applicant-card .is-next { box-shadow: 0 0 0 3px rgba(199, 119, 0, .35); animation: nextPulse 1.8s ease-in-out infinite; }
  .applicant-card .btn-outline-info.is-next { background: #00695a; border-color: #00695a; color: #fff; }
  @keyframes nextPulse { 0%, 100% { box-shadow: 0 0 0 3px rgba(199, 119, 0, .35); } 50% { box-shadow: 0 0 0 6px rgba(199, 119, 0, .15); } }
  @media (prefers-reduced-motion: reduce) { .applicant-card .is-next { animation: none; } .guide-btn-more i { transition: none; } }
</style>
@endpush

@section('content')
{{-- add/update by tanmay das 06-11-26: services shown on every card as Coming Soon --}}
@php
  // add/update by tanmay das 22-12-26: Rent Payment Reporting is live now (own tile below); its info popup keeps this text
  $rentReportingInfo = ['label' => 'Rent Payment Reporting', 'icon' => 'fa-file-invoice-dollar',
      'tip' => 'How rent payment reporting works', // add/update by tanmay das 22-12-26: short hover title, the rules are in the modal
      'text' => 'Report the tenant\'s on-time rent payments and missed rent payments, so a good payment record can help build their credit history.'];
  $rrGraceDays = \App\Services\RentPaymentScheduleService::graceDays(); // add/update by tanmay das 22-12-26
  $comingSoonServices = [
    'credit-pull' => ['label' => 'Pull Current Credit Score', 'icon' => 'fa-chart-line',
      'text' => 'Get the tenant\'s current credit score straight from the credit bureau, instead of relying only on the score they entered in their profile.'],
  ];
@endphp
<div class="container-fluid">
  <div class="card card-outline card-info">
    <div class="card-header d-flex align-items-center flex-wrap">
      <h3 class="card-title mb-0">
        <i class="fas fa-users mr-2"></i>Applicants for
        <a href="{{ route('landlord.properties.show', $property->id) }}" data-toggle="tooltip" data-placement="top" title="View Property"><span class="property-name">{{ $property->property_title }}</span></a>
      </h3>
      @if($property->property_identifier)
      <span class="badge badge-dark ml-2" style="font-size: 0.7rem;">
        <i class="fas fa-hashtag"></i> {{ $property->property_identifier }}
      </span>
      @endif
      <span class="badge badge-info ml-2">Total: {{ $applicants->total() }}</span>
      <a href="{{ route('landlord.applications.received') }}" class="btn btn-sm btn-light ml-auto my-1">
        <i class="fas fa-arrow-left mr-1"></i> Back to Applications
      </a>
    </div>

    <div class="card-body p-0">
      @if($applicants->isEmpty())
      <div class="p-3 text-muted">No tenant has applied for this property yet.</div>
      @else
      <div class="p-3">
        <div class="row" role="radiogroup" aria-label="Finalized tenant for this property"> {{-- add/update by tanmay das 06-10-26 --}}
          @php $defaultAvatar = \App\Support\DefaultAvatar::url(); @endphp {{-- add/update by tanmay das 29-09-26 --}}
            @foreach($applicants as $i => $row)
            @php
              $bgStatus = $row->landlord_background_check_status ?? '';
              if ($bgStatus === 'checked') {
                  [$bgBadge, $bgText] = ['success', 'Completed'];
                  [$bcBtnClass, $bcBtnIcon, $bcBtnLabel] = ['btn-success', 'fa-user-check', 'Tenant Screening Completed'];
              } elseif ($bgStatus === 'pending') {
                  [$bgBadge, $bgText] = ['warning', 'Initiated'];
                  [$bcBtnClass, $bcBtnIcon, $bcBtnLabel] = ['btn-warning', 'fa-user-clock', 'Tenant Screening Request Initiated'];
              } else {
                  [$bgBadge, $bgText] = ['light', 'Not requested'];
                  [$bcBtnClass, $bcBtnIcon, $bcBtnLabel] = ['btn-primary', 'fa-user-shield', 'Tenant Screening Request'];
              }

              $ivStatus = $row->income_verification_status ?? '';
              [$ivBadge, $ivText] = [
                  'verified'   => ['success', 'Verified'],
                  'email_sent' => ['warning', 'Initiated'],
                  'in_progress' => ['warning', 'In progress'], // add/update by tanmay das 28-09-26: was shown as "Not requested"
                  'failed'     => ['danger', 'Failed'],
                  'expired'    => ['secondary', 'Expired'],
                  'cancelled'  => ['secondary', 'Cancelled'], // add/update by tanmay das 28-09-26
              ][$ivStatus] ?? ['light', 'Not requested'];
              $ivBtnLabel = $ivStatus === 'verified' ? 'Tenant Income Verification Completed'
                  : (in_array($ivStatus, ['email_sent', 'in_progress'], true) ? 'Tenant Income Verification Initiated' : 'Request Tenant Income Verification');

              $creditBand = null;
              if (!is_null($row->credit_score) && $row->credit_score_max) {
                  $creditBand = collect(\App\Models\TenantProfile::creditScoreBands((int) $row->credit_score_max)['bands'])
                      ->last(fn ($band) => $row->credit_score >= $band['from']);
              }
            @endphp
          {{-- add/update by tanmay das 29-09-26: one card per applicant (was a table row) --}}
          {{-- add/update by tanmay das 06-10-26: card redesigned to be compact -- application no. in the header,
               screening as a 2x2 tile grid, the agreement steps as a progress tracker (only once sent), and the
               footer actions side by side. Every action, modal trigger and status from the old layout is kept. --}}
          @php
            $consent   = $contactConsents->get($row->app_id);
            $sends     = $agreementSends->get($row->app_id, collect());
            $lastSend  = $sends->first();
            $nowMoveIn = $row->final_move_on_date ? \Carbon\Carbon::parse($row->final_move_on_date) : null;
            $sentMoveIn = $lastSend ? optional($lastSend->final_move_on_date)->format('Y-m-d') : null;
            $moveInChanged = $nowMoveIn && $sentMoveIn && $nowMoveIn->format('Y-m-d') !== $sentMoveIn;
            $showAgreement = $lastSend || $row->agreement_id;

            // add/update by tanmay das 28-10-26: step-by-step guide for the landlord, opened from a "Next step" button
            // on the card (popover box). 7 steps; Background Check and Income Verification are recommended, not
            // required -- Finalize is not blocked by them (user decision). The current step is worked out from the
            // furthest stage back, so applications approved under the older flow still show where they really are.
            $ivStarted = in_array($ivStatus, ['email_sent', 'in_progress', 'verified'], true);
            $bgStarted = in_array($bgStatus, ['pending', 'checked'], true);
            // add/update by tanmay das 12-12-26: Criminal Record Check state is worked out here (was in the Screening
            // tile) so the guide can use it; it is the 3rd recommended check, so the guide now has 8 steps (9 = all done)
            $crcCheck = $crcChecks->get($row->app_id);
            [$crcBadge, $crcText] = \App\Models\CriminalRecordCheck::badgeFor($crcCheck);
            $crcActive = $crcCheck && $crcCheck->blocksNewRequest();
            $crcAvailable = collect($crcQuotes)->contains(fn ($q) => $q['base_cents'] > 0);
            if ($row->status === 'Rejected') {
                $current = null;                                   // no guide
            } elseif ($row->agreement_id && $row->inspection_report_file) {
                $current = 9;                                      // all done
            } elseif ($row->agreement_id) {
                $current = 8;
            } elseif ($row->signed_agreement_file && $row->finalized_at) {
                $current = 7;
            } elseif ($row->finalized_at) {
                $current = 6;
            } elseif ($finalizeLockReason) {
                $current = 0;                                      // another tenant chosen
            } elseif (!$row->contact_info_requested_at) {
                $current = 1;
            } elseif (!$bgStarted) {
                $current = 2;
            } elseif (!$ivStarted) {
                $current = 3;
            } elseif (!$crcActive && $crcAvailable) {
                $current = 4;                                      // not offered yet -> never the current step
            } else {
                $current = 5;
            }

            $guideSteps = [
                1 => ['title' => 'Request contact info', 'who' => 'You', 'target' => 'contact', 'action' => 'Request contact info',
                      'text' => 'Click "Request for Contact info" and accept the terms. The tenant\'s phone number and email then appear on this card.'],
                2 => ['title' => 'Run a Background Check', 'who' => 'You (recommended)', 'target' => 'bg', 'action' => 'Start Background Check',
                      'text' => 'Use the Background Check button in Screening. You pay once; AssuredRent checks Canadian court records and posts the result here. This is separate from the Criminal Record Check (step 4).',
                      'status' => $bgStatus === 'checked' ? 'Completed' : ($bgStatus === 'pending' ? 'In progress' : null)],
                3 => ['title' => 'Request Income Verification', 'who' => 'You (recommended)', 'target' => 'iv', 'action' => 'Request Income Verification',
                      'text' => 'Use the Income Verification button in Screening. The tenant gets a secure bank link; you are emailed when they finish.',
                      'status' => $ivStatus === 'verified' ? 'Verified' : (in_array($ivStatus, ['email_sent', 'in_progress'], true) ? 'Waiting for tenant' : null)],
                // add/update by tanmay das 12-12-26: new recommended step -- Canadian Criminal Record Check (separate from the court-records Background Check)
                4 => ['title' => 'Run a Criminal Record Check', 'who' => 'You (recommended)', 'target' => 'crc', 'action' => 'Start Criminal Record Check',
                      'text' => 'Use the Criminal Record Check button in Screening. Pick Basic or Enhanced and pay; the tenant gets a secure link to consent, and the result is posted here.',
                      'status' => $crcActive ? $crcText : null,
                      'unavailable' => !$crcActive && !$crcAvailable],
                5 => ['title' => 'Talk to the tenant, then Finalize', 'who' => 'You', 'target' => 'finalize', 'action' => 'Finalize this tenant',
                      'text' => 'Call or email the tenant. If you want to rent to them, click "Finalize": enter the meeting and move-in dates and upload the agreement. It is emailed to the tenant.'],
                6 => ['title' => 'Tenant signs the agreement', 'who' => 'Tenant', 'target' => null, 'action' => null,
                      'text' => 'The tenant signs and uploads the agreement'
                          . ($row->agreement_sign_by ? ' by ' . \Carbon\Carbon::parse($row->agreement_sign_by)->format('d M Y') : '')
                          . '. You get an email when it is in.'],
                7 => ['title' => 'Generate the agreement number', 'who' => 'You', 'target' => 'generate', 'action' => 'Review & Generate',
                      'text' => 'Check the signed copy (View in the Signed step), then click "Generate". This approves the tenant and tells the other applicants.'],
                8 => ['title' => 'Tenant uploads the move-in inspection', 'who' => 'Tenant', 'target' => null, 'action' => null,
                      'text' => 'The tenant uploads the filled move-in inspection report. You get an email when it is in. Then you are done.'],
            ];
            $guideTotal = count($guideSteps); // add/update by tanmay das 12-12-26: "n of 8"; all done = $guideTotal + 1
            $guideOptional = [2, 3, 4];       // add/update by tanmay das 12-12-26: recommended screening steps (can be skipped)
            foreach ($guideSteps as $n => &$gs) {
                if ($current === 0 || $current === null) {
                    $gs['state'] = 'idle';
                } elseif ($n < $current) {
                    // a step passed without being done reads "Skipped" (recommended screening, or contact info on older applications)
                    $gs['state'] = ((in_array($n, $guideOptional, true) && empty($gs['status'])) || ($n === 1 && !$row->contact_info_requested_at)) ? 'skipped' : 'done';
                } elseif ($n === $current) {
                    $gs['state'] = $gs['target'] ? 'current' : 'waiting';
                } else {
                    $gs['state'] = 'todo';
                }
                // add/update by tanmay das 12-12-26: a check that is not offered yet reads "Not available" instead of todo / skipped
                if (!empty($gs['unavailable']) && in_array($gs['state'], ['todo', 'skipped'], true)) {
                    $gs['state'] = 'na';
                }
            }
            unset($gs);

            $guideCurrent = ($current >= 1 && $current <= $guideTotal) ? $guideSteps[$current] : null;
            $guideKind = $current === $guideTotal + 1 ? 'done' : ($current === 0 ? 'info' : ($guideCurrent && $guideCurrent['target'] ? 'act' : 'wait'));
            $guideTarget = $guideCurrent['target'] ?? null;    // which real button gets the highlight
          @endphp
          {{-- add/update by tanmay das 14-10-26: two cards per row from lg up (was 3 at xl); one per row below --}}
          <div class="col-12 col-lg-6 mb-3">
            <div class="card applicant-card h-100 mb-0 {{ $row->finalized_at ? 'is-finalized' : '' }}">

              {{-- ===== header ===== --}}
              <div class="applicant-head">
                {{-- dummy avatar when none is uploaded; onerror swaps to it too, so a failed image never shows as broken --}}
                <img src="{{ $row->tenant_avatar_url ?: $defaultAvatar }}"
                     alt="{{ $row->tenant_avatar_url ? 'Profile picture of ' . $row->tenant_name : 'No profile picture for ' . $row->tenant_name }}"
                     class="rounded-circle tenant-avatar"
                     onerror="this.onerror=null;this.src='{{ $defaultAvatar }}';">
                <div class="min-w-0 flex-grow-1">
                  <div class="applicant-name">{{ $row->tenant_name }}</div>
                  <div class="applicant-badges">
                    @if($row->tenant_code)
                    <span class="badge badge-dark">{{ $row->tenant_code }}</span>
                    @endif
                    @if($row->kyc_status === 'approved')
                    {{-- add/update by tanmay das 01-10-26 - KYC Verified as a green tick with tooltip --}}
                    <span class="kyc-tick" tabindex="0" data-toggle="tooltip" data-placement="top" title="KYC Verified">
                      <i class="fas fa-check" aria-hidden="true"></i><span class="sr-only">KYC Verified</span>
                    </span>
                    @elseif($row->kyc_status === 'pending_review')
                    <span class="badge badge-info">KYC Under Review</span>
                    @else
                    <span class="badge badge-secondary">KYC Not Verified</span>
                    @endif
                  </div>
                  <div class="applicant-appno">
                    <a href="{{ route('landlord.applications.show', $row->app_id) }}" data-toggle="tooltip" data-placement="top" title="View Application"><span class="application-no">{{ $row->application_id ?? '—' }}</span></a>
                    {{-- add/update by tanmay das 14-10-26: clearer wording -- Pending reads "Pending For Landlord
                         Review"; Approved reads "Accepted and move-in inspection pending" until the tenant uploads the
                         move-in inspection report, then just "Accepted" --}}
                    <span class="badge badge-{{ ['Approved' => 'success', 'Rejected' => 'danger'][$row->status] ?? 'warning' }}">{{ \App\Models\TenantApplication::landlordStatusLabelFor($row->status, (bool) $row->inspection_report_file) }}</span>
                  </div>
                </div>
                {{-- add/update by tanmay das 28-10-26: agreement number + move-in date in the header's right side (label above
                     value); when the card is too narrow they drop under the identity as two equal columns --}}
                @php
                  // add/update by tanmay das 28-10-26: only once the agreement number is issued
                  $kfAgr = $row->agreement_id;
                  $kfMoveIn = ($kfAgr && $nowMoveIn) ? $nowMoveIn : null;
                @endphp
                @if($kfAgr || $kfMoveIn)
                <dl class="applicant-keyfacts {{ ($kfAgr && $kfMoveIn) ? 'is-two' : 'is-one' }}">
                  @if($kfAgr)
                  <div class="keyfact keyfact-agr">
                    <dt><i class="fas fa-file-contract" aria-hidden="true"></i> Agreement No.</dt>
                    <dd>{{ $kfAgr }}</dd>
                    {{-- add/update by tanmay das 22-12-26: final rent terms set with the agreement number --}}
                    @if(!is_null($row->final_rent_amount) && !is_null($row->rent_due_day))
                    <dd class="small text-muted mb-0" title="Final monthly rent and due day">${{ number_format((float) $row->final_rent_amount, 2) }}/mo &middot; due day {{ $row->rent_due_day }} &middot; {{ $rrGraceDays }}-day grace</dd>
                    @endif
                  </div>
                  @endif
                  @if($kfMoveIn)
                  <div class="keyfact keyfact-movein">
                    <dt><i class="fas fa-truck-moving" aria-hidden="true"></i> Move-in Date</dt>
                    <dd>
                      {{ $kfMoveIn->format('d M Y') }}
                      @if($moveInChanged)
                      <span class="keyfact-flag" title="The tenant changed it; it was {{ $lastSend->final_move_on_date->format('d M Y') }}">
                        <i class="fas fa-exclamation-circle" aria-hidden="true"></i> Changed by tenant
                      </span>
                      @endif
                    </dd>
                  </div>
                  @endif
                </dl>
                @endif
                <span class="badge badge-light applicant-slno" title="Sl. No.">#{{ $applicants->firstItem() + $i }}</span>
              </div>

              <div class="applicant-body">
                {{-- ===== screening: 2x2 tiles ===== --}}
                <div class="applicant-section-title">Screening</div>
                <div class="screen-grid screen-grid-3">
                  <div class="screen-tile">
                    <div class="screen-tile-label">Background Check</div>
                    <div class="screen-tile-value">
                      <span class="badge badge-{{ $bgBadge }}">{{ $bgText }}</span>
                      @if(in_array($row->app_id, $bgAckNeededAppIds))
                      <button type="button"
                        class="btn btn-sm {{ $bcBtnClass }} btn-compact js-bg-check-ack-trigger {{ $guideTarget === 'bg' ? 'is-next' : '' }}" data-guide-target="bg"
                        data-toggle="modal" data-target="#bgCheckAckModal"
                        data-app-id="{{ $row->app_id }}"
                        title="{{ $bcBtnLabel }}" aria-label="{{ $bcBtnLabel }}">
                        <i class="fas {{ $bcBtnIcon }}"></i>
                      </button>
                      @elseif($bgStatus === 'checked')
                      <a href="{{ route('landlord.applications.show', ['application' => $row->app_id, 'tab' => 'tenant-profile', 'sub' => 'background']) }}"
                        class="btn btn-sm {{ $bcBtnClass }} btn-compact"
                        data-toggle="tooltip" data-placement="top" title="{{ $bcBtnLabel }} — view result" aria-label="{{ $bcBtnLabel }}, view result in tenant profile">
                        <i class="fas {{ $bcBtnIcon }}"></i>
                      </a>
                      @else
                      <a href="{{ route('landlord.background.index', $row->app_id) }}"
                        class="btn btn-sm {{ $bcBtnClass }} btn-compact {{ $guideTarget === 'bg' ? 'is-next' : '' }}" data-guide-target="bg"
                        data-toggle="tooltip" data-placement="top" title="{{ $bcBtnLabel }}" aria-label="{{ $bcBtnLabel }}">
                        <i class="fas {{ $bcBtnIcon }}"></i>
                      </a>
                      @endif
                    </div>
                  </div>

                  <div class="screen-tile">
                    <div class="screen-tile-label">Income Verification</div>
                    <div class="screen-tile-value">
                      <span class="badge badge-{{ $ivBadge }}">{{ $ivText }}</span>
                      @if(in_array($ivStatus, ['email_sent', 'in_progress', 'verified'], true))
                      <a href="{{ route('landlord.financial.index', $row->app_id) }}" target="_blank" rel="noopener"
                        class="btn btn-sm {{ $ivStatus === 'verified' ? 'btn-success' : 'btn-warning' }} btn-compact"
                        data-toggle="tooltip" data-placement="top" title="{{ $ivBtnLabel }}" aria-label="{{ $ivBtnLabel }}">
                        <i class="fas {{ $ivStatus === 'verified' ? 'fa-file-invoice-dollar' : 'fa-hourglass-half' }}"></i>
                      </a>
                      @elseif(in_array($row->app_id, $ivAckNeededAppIds))
                      <button type="button"
                        class="btn btn-sm btn-primary btn-compact js-iv-ack-trigger {{ $guideTarget === 'iv' ? 'is-next' : '' }}" data-guide-target="iv"
                        data-toggle="modal" data-target="#ivCheckAckModal"
                        data-app-id="{{ $row->app_id }}"
                        title="{{ $ivBtnLabel }}" aria-label="{{ $ivBtnLabel }}">
                        <i class="fas fa-money-bill-wave"></i>
                      </button>
                      @else
                      <form action="{{ route('landlord.income-verification.send', $row->app_id) }}" method="POST" class="d-inline-block m-0">
                        @csrf
                        <button type="submit"
                          class="btn btn-sm btn-primary btn-compact {{ $guideTarget === 'iv' ? 'is-next' : '' }}" data-guide-target="iv"
                          data-toggle="tooltip" data-placement="top" title="{{ $ivBtnLabel }}" aria-label="{{ $ivBtnLabel }}">
                          <i class="fas fa-money-bill-wave"></i>
                        </button>
                      </form>
                      @endif
                    </div>
                  </div>

                  {{-- add/update by tanmay das 11-12-26: Canadian Criminal Record Check tile (Credibled). Not requested ->
                       consent (if needed) + level modal -> Stripe; once paid the button opens the status/result page. --}}
                  @php
                    // add/update by tanmay das 12-12-26: $crcCheck / $crcBadge / $crcText / $crcActive / $crcAvailable are set in the guide block above
                    if ($crcActive && $crcCheck->isComplete()) {
                        [$crcBtnClass, $crcBtnIcon, $crcBtnLabel] = [$crcCheck->credibled_result === 'Review' ? 'btn-danger' : 'btn-success', 'fa-file-alt', 'Criminal Record Check Completed — view result'];
                    } elseif ($crcActive && $crcCheck->isSubmissionFailed()) {
                        [$crcBtnClass, $crcBtnIcon, $crcBtnLabel] = ['btn-danger', 'fa-exclamation-triangle', 'Criminal Record Check — our team is following up'];
                    } elseif ($crcActive) {
                        [$crcBtnClass, $crcBtnIcon, $crcBtnLabel] = ['btn-warning', 'fa-hourglass-half', 'Criminal Record Check in progress — view status'];
                    } else {
                        [$crcBtnClass, $crcBtnIcon, $crcBtnLabel] = ['btn-primary', 'fa-fingerprint', 'Request Canadian Criminal Record Check'];
                    }
                  @endphp
                  <div class="screen-tile">
                    <div class="screen-tile-label" title="Canadian Criminal Record Check">Canadian Criminal Record Check</div>
                    <div class="screen-tile-value">
                      <span class="badge badge-{{ $crcBadge }}">{{ $crcText }}</span>
                      @if($crcActive)
                      <a href="{{ route('landlord.applications.criminal.show', $row->app_id) }}"
                        class="btn btn-sm {{ $crcBtnClass }} btn-compact" data-guide-target="crc" {{-- add/update by tanmay das 12-12-26 --}}
                        data-toggle="tooltip" data-placement="top" title="{{ $crcBtnLabel }}" aria-label="{{ $crcBtnLabel }}">
                        <i class="fas {{ $crcBtnIcon }}" aria-hidden="true"></i>
                      </a>
                      @elseif($crcAvailable)
                      {{-- add/update by tanmay das 12-12-26: guide target "crc" (step 4) + highlight when it is the next step --}}
                      <button type="button" class="btn btn-sm btn-primary btn-compact js-crc-trigger {{ $guideTarget === 'crc' ? 'is-next' : '' }}" data-guide-target="crc"
                        data-app-id="{{ $row->app_id }}"
                        data-app-ref="{{ $row->application_id ?? '#' . $row->app_id }}"
                        data-tenant-name="{{ $row->tenant_name }}"
                        data-ack-needed="{{ in_array($row->app_id, $crcAckNeededAppIds) ? '1' : '0' }}"
                        data-toggle="tooltip" data-placement="top"
                        title="{{ $crcBtnLabel }}" aria-label="{{ $crcBtnLabel }}" aria-haspopup="dialog">
                        <i class="fas fa-fingerprint" aria-hidden="true"></i>
                      </button>
                      @else
                      <span class="d-inline-block" tabindex="0" data-toggle="tooltip" data-placement="top" title="Criminal record checks are not available yet">
                        <button type="button" class="btn btn-sm btn-primary btn-compact" disabled aria-label="Criminal record checks are not available yet" style="pointer-events:none;">
                          <i class="fas fa-fingerprint" aria-hidden="true"></i>
                        </button>
                      </span>
                      @endif
                    </div>
                  </div>
                </div>

                {{-- remaining screening tiles keep the 2-column grid --}}
                <div class="screen-grid">
                  <div class="screen-tile">
                    <div class="screen-tile-label">Credit Score</div>
                    <div class="screen-tile-value">
                      @if(!is_null($row->credit_score))
                      <span class="text-nowrap"><strong>{{ $row->credit_score }}</strong><span class="text-muted"> / {{ $row->credit_score_max }}</span></span>
                      @if($creditBand)
                      @php
                        [$bandClass, $bandIcon] = [
                            'Poor'      => ['credit-band-poor',      'fa-exclamation-circle'],
                            'Fair'      => ['credit-band-fair',      'fa-minus-circle'],
                            'Good'      => ['credit-band-good',      'fa-check-circle'],
                            'Very Good' => ['credit-band-very-good', 'fa-thumbs-up'],
                            'Excellent' => ['credit-band-excellent', 'fa-star'],
                        ][$creditBand['label']] ?? ['badge-light', 'fa-circle'];
                      @endphp
                      <span class="badge credit-band-badge {{ $bandClass }}"><i class="fas {{ $bandIcon }} mr-1"></i>{{ $creditBand['label'] }}</span>
                      @endif
                      @else
                      <span class="text-muted">—</span>
                      @endif
                    </div>
                  </div>

                  <div class="screen-tile">
                    <div class="screen-tile-label">Contact Consent</div>
                    <div class="screen-tile-value">
                      @if($consent && $consent->isNotEmpty())
                      <span class="badge badge-success">Saved</span>
                      <button type="button" class="btn btn-sm btn-success btn-compact"
                        data-toggle="modal" data-target="#contactConsentModal{{ $row->app_id }}"
                        title="View saved consent"
                        aria-label="View the contact consent saved for application {{ $row->application_id }}">
                        <i class="fas fa-eye" aria-hidden="true"></i>
                      </button>
                      @elseif($row->contact_info_requested_at)
                      <span class="badge badge-warning" data-toggle="tooltip" data-placement="top"
                        title="Contact info was requested before any consent points were set up, so nothing was saved.">
                        <i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i>Not recorded
                      </span>
                      @else
                      <span class="badge badge-light">Not given yet</span>
                      @endif
                    </div>
                  </div>

                  {{-- add/update by tanmay das 22-12-26: Rent Payment Reporting (FrontLobby). Enabled only once the agreement
                       number exists (and the rent terms are on record): Request Consent -> tenant approves -> Report Rent
                       Payment (page with the form, payment and admin updates). The info button keeps the old description. --}}
                  @php
                    $rprConsent = $rprConsents->get($row->app_id);
                    $rprList = $rprReports->get($row->app_id, collect());
                    $rprLatest = $rprList->first();
                    $rprUnpaid = $rprList->first(fn ($r) => !$r->isPaid());
                    [$rprBadge, $rprText] = \App\Models\RentReportingConsent::badgeFor($rprConsent);
                    $rprHasTerms = !is_null($row->final_rent_amount) && !is_null($row->rent_due_day);
                    if ($rprLatest && $rprConsent?->isApproved()) {
                        [$rprBadge, $rprText] = $rprUnpaid ? ['secondary', 'Payment Pending'] : \App\Models\RentPaymentReport::badgeFor($rprLatest);
                        if ($rprLatest->report_status === 'awaiting_admin') { [$rprBadge, $rprText] = ['info', 'Awaiting Update']; }
                    }
                  @endphp
                  <div class="screen-tile">
                    <div class="screen-tile-label" title="{{ $rentReportingInfo['label'] }}">{{ $rentReportingInfo['label'] }}</div>
                    <div class="screen-tile-value">
                      @if(!$row->agreement_id)
                        <span class="d-inline-block" tabindex="0" data-toggle="tooltip" data-placement="top" title="Available after the agreement number is generated">
                          <button type="button" class="btn btn-sm btn-outline-secondary btn-compact" disabled style="pointer-events:none;" aria-label="Request consent (available after the agreement number is generated)">
                            <i class="fas fa-paper-plane" aria-hidden="true"></i>
                          </button>
                        </span>
                      @elseif(!$rprHasTerms)
                        {{-- add/update by tanmay das 22-12-26: rent terms are entered only when the agreement number is generated --}}
                        <span class="d-inline-block" tabindex="0" data-toggle="tooltip" data-placement="top" title="Rent terms were not entered when the agreement number was generated">
                          <button type="button" class="btn btn-sm btn-outline-secondary btn-compact" disabled style="pointer-events:none;" aria-label="Rent payment reporting unavailable: no rent terms on this agreement">
                            <i class="fas fa-paper-plane" aria-hidden="true"></i>
                          </button>
                        </span>
                      @else
                        <span class="badge badge-{{ $rprBadge }}">{{ $rprText }}</span>
                        @if($rprConsent?->isApproved())
                          <a href="{{ route('landlord.applications.rent-reporting.show', $row->app_id) }}" class="btn btn-sm btn-primary btn-compact"
                            data-toggle="tooltip" data-placement="top" title="{{ $rprUnpaid ? 'Report Rent Payment / Pay pending report' : 'Report Rent Payment' }}" aria-label="Report rent payment for {{ $row->tenant_name }}">
                            <i class="fas fa-file-invoice-dollar" aria-hidden="true"></i>
                          </a>
                        @else
                          <form method="POST" action="{{ route('landlord.applications.rent-reporting.consent', $row->app_id) }}" class="d-inline">
                            @csrf
                            @include('rent_reporting._tz_input')
                            @php $rprConsentLabel = $rprConsent ? ($rprConsent->isDeclined() ? 'Request consent again' : 'Resend consent request') : 'Request Consent'; @endphp
                            <button type="submit" class="btn btn-sm btn-primary btn-compact" data-toggle="tooltip" data-placement="top"
                              title="{{ $rprConsentLabel }}" aria-label="{{ $rprConsentLabel }} from {{ $row->tenant_name }}">
                              <i class="fas {{ $rprConsent ? 'fa-redo' : 'fa-paper-plane' }}" aria-hidden="true"></i>
                            </button>
                          </form>
                          @if($rprConsent)
                            <a href="{{ route('landlord.applications.rent-reporting.show', $row->app_id) }}" class="btn btn-sm btn-outline-secondary btn-compact"
                              data-toggle="tooltip" data-placement="top" title="View rent reporting details" aria-label="View rent reporting details">
                              <i class="fas fa-eye" aria-hidden="true"></i>
                            </a>
                          @endif
                        @endif
                      @endif
                      {{-- add/update by tanmay das 22-12-26: the modal shows the full rules; this card's due day (if set) is passed
                           so the modal can say "due on day 5, report by day 12" --}}
                      <span class="d-inline-block" data-toggle="tooltip" data-placement="top" title="{{ $rentReportingInfo['tip'] }}">
                      <button type="button" class="btn btn-sm btn-success btn-compact"
                        data-toggle="modal" data-target="#rentReportingInfoModal"
                        data-rr-due-day="{{ $row->rent_due_day ?? '' }}"
                        data-rr-rent="{{ !is_null($row->final_rent_amount) ? number_format((float) $row->final_rent_amount, 2) : '' }}"
                        data-rr-tenant="{{ $row->tenant_name }}"
                        aria-label="{{ $rentReportingInfo['tip'] }}" aria-haspopup="dialog">
                        <i class="fas fa-info" aria-hidden="true"></i>
                      </button>
                      </span>
                    </div>
                  </div>

                  {{-- add/update by tanmay das 06-11-26: two services not live yet (22-12-26: only Pull Current Credit Score now). Each shows a Coming Soon badge, and the
                       eye button opens a short description (one shared popup per service, below the cards). --}}
                  @foreach($comingSoonServices as $svcKey => $svc)
                  <div class="screen-tile">
                    <div class="screen-tile-label" title="{{ $svc['label'] }}">{{ $svc['label'] }}</div>
                    <div class="screen-tile-value">
                      <span class="badge badge-coming-soon">Coming Soon</span>
                      {{-- add/update by tanmay das 06-11-26: the wrapper carries the tooltip, the button keeps data-toggle="modal" --}}
                      <span class="d-inline-block" data-toggle="tooltip" data-placement="top" title="{{ $svc['tip'] ?? 'About ' . $svc['label'] }}">
                      <button type="button" class="btn btn-sm btn-success btn-compact"
                        data-toggle="modal" data-target="#comingSoon-{{ $svcKey }}"
                        aria-label="{{ $svc['tip'] ?? 'About ' . $svc['label'] }} (coming soon)">
                        <i class="fas {{ $svc['btnIcon'] ?? 'fa-eye' }}" aria-hidden="true"></i>
                      </button>
                      </span>
                    </div>
                  </div>
                  @endforeach
                </div>

                {{-- ===== agreement progress (only once the agreement has been sent / numbered) ===== --}}
                @if($showAgreement)
                @php
                  $sentState = $lastSend ? (['sent' => 'done', 'failed' => 'error'][$lastSend->status] ?? 'wait') : ($row->agreement_id ? 'done' : 'idle');
                  $signedState = $row->signed_agreement_file ? 'done' : ($lastSend ? 'wait' : 'idle');
                  // add/update by tanmay das 14-10-26: inspection comes after the agreement number -- waiting only once it is issued
                  $inspState = $row->inspection_report_file ? 'done' : ($row->agreement_id ? 'wait' : 'idle');
                  $agrState = $row->agreement_id ? 'done' : (($row->signed_agreement_file && $row->finalized_at) ? 'action' : 'idle');
                  $stepIcon = ['done' => 'fa-check', 'wait' => 'fa-clock', 'error' => 'fa-times', 'action' => 'fa-key', 'idle' => 'fa-minus'];
                  $stepText = ['done' => 'done', 'wait' => 'waiting', 'error' => 'failed', 'action' => 'ready', 'idle' => 'not started'];
                @endphp
                <div class="applicant-section-title">Agreement</div>
                <ol class="agr-steps" aria-label="Agreement progress for {{ $row->tenant_name }}">
                  <li class="agr-step is-{{ $sentState }}">
                    <span class="agr-step-dot"><i class="fas {{ $stepIcon[$sentState] }}" aria-hidden="true"></i></span>
                    <span class="agr-step-label">Sent<span class="sr-only">: {{ $stepText[$sentState] }}</span></span>
                    <span class="agr-step-sub">
                      @if($lastSend)
                      <button type="button" class="btn btn-link btn-sm p-0 agr-step-link"
                        data-toggle="modal" data-target="#agreementSendModal{{ $row->app_id }}"
                        title="View what was sent to the tenant"
                        aria-label="View what was sent to {{ $row->tenant_name }} for application {{ $row->application_id }}">
                        {{ $lastSend->sent_at ? $lastSend->sent_at->format('d M') : ucfirst($lastSend->status) }} <i class="fas fa-eye ml-1" aria-hidden="true"></i>
                      </button>
                      @else
                      —
                      @endif
                    </span>
                  </li>
                  <li class="agr-step is-{{ $signedState }}">
                    <span class="agr-step-dot"><i class="fas {{ $stepIcon[$signedState] }}" aria-hidden="true"></i></span>
                    <span class="agr-step-label">Signed<span class="sr-only">: {{ $stepText[$signedState] }}</span></span>
                    <span class="agr-step-sub">
                      @if($row->signed_agreement_file && \App\Support\StoredFile::exists($row->signed_agreement_file))
                      <a href="{{ route('landlord.applications.download-agreement', ['application' => $row->app_id, 'type' => 'signed', 'inline' => 1]) }}"
                        data-doc-preview="{{ route('landlord.applications.download-agreement', ['application' => $row->app_id, 'type' => 'signed', 'inline' => 1]) }}"
                        data-doc-download="{{ route('landlord.applications.download-agreement', ['application' => $row->app_id, 'type' => 'signed']) }}"
                        data-doc-title="Signed Agreement — {{ $row->tenant_name }}" data-doc-ext="{{ strtolower(pathinfo((string) $row->signed_agreement_file, PATHINFO_EXTENSION)) }}"
                        target="_blank" rel="noopener" class="agr-step-link"
                        title="View signed agreement" aria-label="View the signed agreement uploaded by {{ $row->tenant_name }}">
                        View <i class="fas fa-eye ml-1" aria-hidden="true"></i>
                      </a>
                      @elseif($row->signed_agreement_file)
                      <span class="text-muted" title="The uploaded file is not available on the server">file missing</span>
                      @elseif($row->agreement_sign_by && $lastSend)
                      due {{ \Carbon\Carbon::parse($row->agreement_sign_by)->format('d M') }}
                      @else
                      —
                      @endif
                    </span>
                  </li>
                  {{-- add/update by tanmay das 14-10-26: order is Sent -> Signed -> Agreement -> Inspection --}}
                  <li class="agr-step is-{{ $agrState }}">
                    <span class="agr-step-dot"><i class="fas {{ $stepIcon[$agrState] }}" aria-hidden="true"></i></span>
                    <span class="agr-step-label">Agreement<span class="sr-only">: {{ $stepText[$agrState] }}</span></span>
                    <span class="agr-step-sub">
                      @if($row->agreement_id)
                      <span class="text-success font-weight-bold" title="Generated {{ $row->agreement_generated_at ? \Carbon\Carbon::parse($row->agreement_generated_at)->format('d M Y, g:i A') : '' }}">Issued</span>
                      @elseif($agrState === 'action')
                      <button type="button" class="btn btn-primary btn-xs agr-generate js-generate-agr-trigger {{ $guideTarget === 'generate' ? 'is-next' : '' }}" data-guide-target="generate"
                        data-toggle="modal" data-target="#generateAgrModal"
                        data-app-id="{{ $row->app_id }}"
                        data-tenant="{{ $row->tenant_name }}"
                        data-signed-url="{{ \App\Support\StoredFile::exists($row->signed_agreement_file) ? route('landlord.applications.download-agreement', ['application' => $row->app_id, 'type' => 'signed', 'inline' => 1]) : '' }}"
                        aria-label="Generate the agreement number for {{ $row->tenant_name }}">
                        Generate
                      </button>
                      @else
                      —
                      @endif
                    </span>
                  </li>
                  <li class="agr-step is-{{ $inspState }}">
                    <span class="agr-step-dot"><i class="fas {{ $stepIcon[$inspState] }}" aria-hidden="true"></i></span>
                    <span class="agr-step-label">Inspection<span class="sr-only">: {{ $stepText[$inspState] }}</span></span>
                    <span class="agr-step-sub">
                      @if($row->inspection_report_file && \App\Support\StoredFile::exists($row->inspection_report_file))
                      <a href="{{ route('landlord.applications.download-agreement', ['application' => $row->app_id, 'type' => 'inspection', 'inline' => 1]) }}"
                        data-doc-preview="{{ route('landlord.applications.download-agreement', ['application' => $row->app_id, 'type' => 'inspection', 'inline' => 1]) }}"
                        data-doc-download="{{ route('landlord.applications.download-agreement', ['application' => $row->app_id, 'type' => 'inspection']) }}"
                        data-doc-title="Move-in Inspection Report — {{ $row->tenant_name }}" data-doc-ext="{{ strtolower(pathinfo((string) $row->inspection_report_file, PATHINFO_EXTENSION)) }}"
                        target="_blank" rel="noopener" class="agr-step-link"
                        title="View inspection report" aria-label="View the move-in inspection report uploaded by {{ $row->tenant_name }}">
                        View <i class="fas fa-eye ml-1" aria-hidden="true"></i>
                      </a>
                      @elseif($row->inspection_report_file)
                      <span class="text-muted" title="The uploaded file is not available on the server">file missing</span>
                      @else
                      {{ $row->agreement_id ? 'pending' : '—' }}
                      @endif
                    </span>
                  </li>
                </ol>
                {{-- add/update by tanmay das 28-10-26: once the agreement number is issued, it and the move-in date are
                     in the card header; before that the move-in date (and sign-by while unsigned) stay on this line --}}
                @php
                  $metaMoveIn = !$row->agreement_id ? $nowMoveIn : null;
                  $metaSignBy = $row->agreement_sign_by && !$row->signed_agreement_file;
                @endphp
                @if($metaMoveIn || $metaSignBy)
                <div class="agr-meta">
                  @if($metaMoveIn)
                  <span><i class="fas fa-truck-moving" aria-hidden="true"></i> Move-in <strong>{{ $metaMoveIn->format('d M Y') }}</strong>
                    @if($moveInChanged)
                    <span class="badge badge-warning ml-1" title="Changed by tenant, was {{ $lastSend->final_move_on_date->format('d M Y') }}">Changed by tenant</span>
                    @endif
                  </span>
                  @endif
                  @if($metaSignBy)
                  <span><i class="fas fa-pen-nib" aria-hidden="true"></i> Sign by {{ \Carbon\Carbon::parse($row->agreement_sign_by)->format('d M Y') }}</span>
                  @endif
                </div>
                @endif
                @endif

                {{-- add/update by tanmay das 01-10-26 - "Applied On" is ALWAYS the last row of the card.
                     Add any new row ABOVE this block, never below it. --}}
                <div class="applicant-applied">
                  <span class="applicant-applied-label">Applied On</span>
                  <span>{{ $row->applied_on_short ?: '—' }}</span>
                </div>
              </div>

              {{-- ===== footer: finalize + profile side by side, contact on one line ===== --}}
              <div class="card-footer">
                {{-- add/update by tanmay das 28-10-26: "Next step" button; opens the step-by-step guide box (popover) --}}
                @if($current !== null)
                <div class="guide-wrap">
                  <button type="button" class="guide-btn guide-btn-{{ $guideKind }} js-guide-toggle"
                    aria-expanded="false" aria-controls="guidePop{{ $row->app_id }}" aria-haspopup="dialog">
                    <i class="fas {{ ['act' => 'fa-hand-point-right', 'wait' => 'fa-hourglass-half', 'done' => 'fa-check-circle', 'info' => 'fa-info-circle'][$guideKind] }}" aria-hidden="true"></i>
                    <span class="guide-btn-text">
                      @if($current === $guideTotal + 1)
                        All steps complete
                      @elseif($current === 0)
                        Another tenant has been chosen
                      @else
                        {{-- add/update by tanmay das 12-12-26: total from $guideTotal (now 8) --}}
                        {{ $guideKind === 'act' ? 'Next step' : 'Waiting on tenant' }} ({{ $current }} of {{ $guideTotal }}): {{ $guideCurrent['title'] }}
                      @endif
                    </span>
                    <span class="guide-btn-more">Guide <i class="fas fa-chevron-up" aria-hidden="true"></i></span>
                  </button>

                  <div class="guide-pop" id="guidePop{{ $row->app_id }}" role="dialog" aria-modal="false"
                    aria-labelledby="guidePopTitle{{ $row->app_id }}" tabindex="-1" hidden>
                    <span class="guide-pop-arrow" aria-hidden="true"></span>
                    <div class="guide-pop-head">
                      <strong id="guidePopTitle{{ $row->app_id }}">Steps for {{ $row->tenant_name }}</strong>
                      <button type="button" class="guide-pop-close js-guide-close" aria-label="Close the guide">&times;</button>
                    </div>
                    @if($current === 0)
                    <p class="guide-pop-note">This property is going ahead with another applicant, so nothing more is needed for this tenant.</p>
                    @endif
                    {{-- add/update by tanmay das 12-12-26: compact vertical stepper -- only the current / waiting step shows its
                         full text (and action button); every other step is one line: number, title, who, tag --}}
                    <ol class="guide-steps">
                      @foreach($guideSteps as $n => $gs)
                      @php $gsOpen = in_array($gs['state'], ['current', 'waiting'], true); @endphp
                      <li class="guide-step is-{{ $gs['state'] }}" @if($gsOpen) aria-current="step" @endif>
                        <span class="guide-step-num" aria-hidden="true">
                          @if($gs['state'] === 'done')<i class="fas fa-check"></i>@else{{ $n }}@endif
                        </span>
                        <div class="guide-step-body">
                          <div class="guide-step-title">
                            <span class="guide-step-name">{{ $gs['title'] }}</span>
                            <span class="guide-step-who">{{ $gs['who'] }}</span>
                            @if($gs['state'] === 'done')<span class="guide-step-tag tag-done">{{ $gs['status'] ?? 'Done' }}</span>@endif
                            @if($gs['state'] === 'skipped')<span class="guide-step-tag tag-skip">Skipped</span>@endif
                            @if($gs['state'] === 'na')<span class="guide-step-tag tag-skip">Not available yet</span>@endif
                            @if($gs['state'] === 'current')<span class="guide-step-tag tag-now">Now</span>@endif
                            @if($gs['state'] === 'waiting')<span class="guide-step-tag tag-wait">Waiting</span>@endif
                          </div>
                          @if($gsOpen)
                          <div class="guide-step-text">{{ $gs['text'] }}</div>
                          @endif
                          @if($gs['state'] === 'current' && $gs['action'])
                          <button type="button" class="btn btn-primary guide-go js-guide-go" data-guide-go="{{ $gs['target'] }}">
                            {{ $gs['action'] }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
                          </button>
                          @if(in_array($n, $guideOptional, true))
                          <div class="guide-step-skip">Optional: you can go straight to Finalize.</div>
                          @endif
                          @endif
                        </div>
                      </li>
                      @endforeach
                    </ol>
                  </div>
                </div>
                @endif
                <div class="applicant-actions">
                  {{-- add/update by tanmay das 06-10-26: "Finalize Tenant" -- radio behaviour, one per property --}}
                  @if($row->finalized_at)
                  <div class="finalize-radio is-checked" role="radio" aria-checked="true">
                    <span class="finalize-dot" aria-hidden="true"></span> Finalized
                  </div>
                  {{-- add/update by tanmay das 07-10-26: no Finalize until "Request for Contact info" has been done for this
                       tenant (the server refuses it too); Profile then takes the full width --}}
                  @elseif($row->contact_info_requested_at)
                  @php
                    $finalizeBlockedReason = $row->status === 'Rejected'
                        ? 'A rejected application cannot be finalized.'
                        : $finalizeLockReason; // add/update by tanmay das 07-10-26: approved / rented out / signed agreement uploaded
                  @endphp
                  @if($finalizeBlockedReason)
                  <span class="d-block flex-fill" tabindex="0" data-toggle="tooltip" data-placement="top" title="{{ $finalizeBlockedReason }}">
                    <button type="button" class="finalize-radio" role="radio" aria-checked="false" disabled>
                      <span class="finalize-dot" aria-hidden="true"></span> Finalize
                    </button>
                  </span>
                  @else
                  <button type="button" class="finalize-radio js-finalize-trigger {{ $guideTarget === 'finalize' ? 'is-next' : '' }}" data-guide-target="finalize" role="radio" aria-checked="false"
                    data-toggle="modal" data-target="#finalizeTenantModal"
                    data-app-id="{{ $row->app_id }}"
                    data-tenant="{{ $row->tenant_name }}"
                    data-application-no="{{ $row->application_id }}"
                    data-applied-on="{{ $row->applied_on_ymd }}"
                    data-applied-on-label="{{ $row->applied_on_ymd ? \Carbon\Carbon::parse($row->applied_on_ymd)->format('d M Y') : '' }}"
                    data-requested-move-in="{{ $row->requested_move_in ? \Carbon\Carbon::parse($row->requested_move_in)->format('Y-m-d') : '' }}"
                    data-requested-move-in-label="{{ $row->requested_move_in ? \Carbon\Carbon::parse($row->requested_move_in)->format('D, d M Y') : '' }}"
                    data-has-agreement-file="{{ \App\Support\StoredFile::exists($row->agreement_file) ? 1 : 0 }}"
                    data-agreement-name="{{ $row->agreement_original_name ?: ($row->agreement_file ? basename($row->agreement_file) : '') }}"
                    data-agreement-url="{{ \App\Support\StoredFile::exists($row->agreement_file) ? route('landlord.applications.download-agreement', ['application' => $row->app_id, 'inline' => 1]) : '' }}"
                    aria-label="Finalize {{ $row->tenant_name }} as the tenant for this property">
                    <span class="finalize-dot" aria-hidden="true"></span> Finalize
                  </button>
                  @endif
                  @endif

                  <a href="{{ route('landlord.applications.show', ['application' => $row->app_id, 'tab' => 'tenant-profile']) }}"
                    class="btn btn-sm btn-info applicant-profile-btn"
                    aria-label="View tenant profile for {{ $row->tenant_name }}">
                    <i class="fas fa-user mr-1" aria-hidden="true"></i> Profile
                  </a>
                </div>

                {{-- add/update by tanmay das 29-09-26: "Request for Contact info" (once per application) --}}
                @if($row->contact_info_requested_at)
                <div class="applicant-contact" title="Contact requested {{ \Carbon\Carbon::parse($row->contact_info_requested_at)->format('d M Y, g:i A') }}">
                  <span class="applicant-contact-row">
                    <i class="fas fa-phone-alt" aria-hidden="true"></i>
                    @if($row->tenant_mobile)
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $row->tenant_mobile) }}" aria-label="Call {{ $row->tenant_name }}">{{ $row->tenant_mobile }}</a>
                    @else
                    <span class="text-muted">No mobile</span>
                    @endif
                  </span>
                  <span class="applicant-contact-row">
                    <i class="fas fa-envelope" aria-hidden="true"></i>
                    <a href="mailto:{{ $row->tenant_email }}" aria-label="Email {{ $row->tenant_name }}">{{ $row->tenant_email }}</a>
                  </span>
                </div>
                @elseif($contactAckItems->isNotEmpty())
                <button type="button" class="btn btn-sm btn-outline-info btn-block mt-2 js-contact-ack-trigger {{ $guideTarget === 'contact' ? 'is-next' : '' }}" data-guide-target="contact"
                  data-toggle="modal" data-target="#contactReqAckModal"
                  data-app-id="{{ $row->app_id }}"
                  aria-label="Request contact info for {{ $row->tenant_name }}">
                  <i class="fas fa-address-card mr-1"></i> Request for Contact info
                </button>
                @else
                <form action="{{ route('landlord.applications.contact-request', $row->app_id) }}" method="POST" class="mb-0">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-outline-info btn-block mt-2 {{ $guideTarget === 'contact' ? 'is-next' : '' }}" data-guide-target="contact"
                    aria-label="Request contact info for {{ $row->tenant_name }}">
                    <i class="fas fa-address-card mr-1"></i> Request for Contact info
                  </button>
                </form>
                @endif
              </div>
            </div>
          </div>
          @endforeach
        </div>
      </div>
      @if($applicants->hasPages())
      <div class="card-footer">
        {{ $applicants->onEachSide(1)->links('pagination::bootstrap-4') }}
      </div>
      @endif
      @endif
    </div>
  </div>
</div>

{{-- add/update by tanmay das 06-10-26: read-only record of every "Finalize Tenant" email sent for an
     application (newest first) -- the values and file copies saved at send time, not the current ones. --}}
@foreach($applicants as $row)
@php $sends = $agreementSends->get($row->app_id, collect()); @endphp
@if($sends->isNotEmpty())
<div class="modal fade" id="agreementSendModal{{ $row->app_id }}" tabindex="-1" role="dialog"
  aria-labelledby="agreementSendTitle{{ $row->app_id }}" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="agreementSendTitle{{ $row->app_id }}">
          <i class="fas fa-paper-plane mr-1" aria-hidden="true"></i> Sent to {{ $row->tenant_name }}
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <p class="mb-3 small">Application <span class="application-no">{{ $row->application_id }}</span></p>
        @foreach($sends as $send)
        <div class="sent-record {{ !$loop->last ? 'mb-3' : '' }}">
          <div class="sent-record-head">
            <span class="badge badge-{{ ['sent' => 'success', 'failed' => 'danger'][$send->status] ?? 'warning' }}">{{ ['sent' => 'Sent', 'failed' => 'Failed'][$send->status] ?? 'Pending' }}</span>
            <span class="small">{{ ($send->sent_at ?? $send->created_at)->format('d M Y, g:i A') }}</span>
            @if($loop->first && $sends->count() > 1)<span class="badge badge-info ml-auto">Latest</span>@endif
          </div>
          <table class="table table-sm mb-0 sent-record-table">
            <tbody>
              <tr><th scope="row">Agreement No.</th><td><span class="application-no">{{ $send->agreement_id ?? '—' }}</span></td></tr>
              <tr><th scope="row">In-person meeting</th><td>{{ optional($send->in_person_meeting_date)->format('d M Y') ?? '—' }}</td></tr>
              <tr><th scope="row">Final move-in date</th><td>{{ optional($send->final_move_on_date)->format('d M Y') ?? '—' }}</td></tr>
              <tr><th scope="row">Sign &amp; upload by</th><td>{{ optional($send->agreement_sign_by)->format('d M Y') ?? '—' }}</td></tr>
              <tr>
                <th scope="row">Agreement copy</th>
                <td>
                  @if($send->agreement_file && \App\Support\StoredFile::exists($send->agreement_file))
                  <a href="{{ route('landlord.agreement-sends.file', [$send->id, 'agreement']) }}" target="_blank" rel="noopener"
                     class="btn btn-sm btn-outline-primary" aria-label="View the agreement copy that was sent (opens in a new tab)">
                    <i class="fas fa-file-pdf mr-1" aria-hidden="true"></i> {{ $send->agreement_original_name ?: 'Agreement' }}
                  </a>
                  @elseif($send->agreement_file) <span class="text-muted">File not available</span>
                  @else <span class="text-muted">—</span> @endif
                </td>
              </tr>
              <tr>
                <th scope="row">Move-in inspection form</th>
                <td>
                  @if($send->inspection_file && \App\Support\StoredFile::exists($send->inspection_file))
                  <a href="{{ route('landlord.agreement-sends.file', [$send->id, 'inspection']) }}" target="_blank" rel="noopener"
                     class="btn btn-sm btn-outline-primary" aria-label="View the move-in inspection form that was sent (opens in a new tab)">
                    <i class="fas fa-clipboard-check mr-1" aria-hidden="true"></i> {{ $send->inspection_original_name ?: 'Move-in inspection form' }}
                  </a>
                  @elseif($send->inspection_file) <span class="text-muted">File not available</span>
                  @else <span class="text-muted">Not attached</span> @endif
                </td>
              </tr>
              <tr><th scope="row">Sent by</th><td>{{ optional($send->sender)->name ?? '—' }}</td></tr>
            </tbody>
          </table>
        </div>
        @endforeach
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
@endif
@endforeach

{{-- add/update by tanmay das 01-10-26: read-only view of the contact consent saved against each
     application -- the snapshot taken when the landlord accepted, not the current admin checklist.
     Rendered outside the card grid so the cards' styling can't affect the modal's positioning. --}}
@foreach($applicants as $row)
@php $consent = $contactConsents->get($row->app_id); @endphp
@if($consent && $consent->isNotEmpty())
<div class="modal fade" id="contactConsentModal{{ $row->app_id }}" tabindex="-1" role="dialog"
  aria-labelledby="contactConsentTitle{{ $row->app_id }}" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="contactConsentTitle{{ $row->app_id }}">
          <i class="fas fa-file-signature mr-1" aria-hidden="true"></i> Contact Consent
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <p class="mb-2">
          Application <span class="application-no">{{ $row->application_id }}</span> · {{ $row->tenant_name }}<br>
          <span class="text-muted small">Accepted {{ \Carbon\Carbon::parse($consent->first()->acknowledged_at)->format('d M Y, g:i A') }}</span>
        </p>
        <ol class="consent-list mb-0">
          @foreach($consent as $point)
          <li>
            <i class="fas fa-check-square text-success mr-1" aria-hidden="true"></i>
            <strong>{{ $point->label }}</strong>
            @if($point->description)
            <div class="consent-desc">{{ $point->description }}</div>
            @endif
          </li>
          @endforeach
        </ol>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
@endif
@endforeach

{{-- add/update by tanmay das 22-12-26: Rent Payment Reporting description (info button on every card) --}}
<div class="modal fade" id="rentReportingInfoModal" tabindex="-1" role="dialog" aria-labelledby="rentReportingInfoTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="rentReportingInfoTitle">
          <i class="fas {{ $rentReportingInfo['icon'] }} mr-1" aria-hidden="true"></i> {{ $rentReportingInfo['label'] }}
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      {{-- add/update by tanmay das 22-12-26: full rules incl. the grace period (setting RENT_REPORTING_GRACE_DAYS) and the
           automatic "paid" record; #rrInfoCardTerms is filled from the clicked card's due day --}}
      <div class="modal-body">
        <p class="mb-2">{{ $rentReportingInfo['text'] }} Reports are filed with <strong>FrontLobby</strong>, a rent reporting bureau.</p>
        <div class="alert alert-info py-2 small mb-2" id="rrInfoCardTerms" style="display:none;"></div>
        <ol class="small mb-2 pl-3">
          <li><strong>Agreement number first.</strong> Rent reporting is available once the agreement number has been generated
            with the final rent amount and the rent due day.</li>
          <li><strong>Tenant consent.</strong> Request the tenant's consent; they approve or decline by email or from their dashboard.
            Months are tracked from the first rent due date after they approve.</li>
          <li><strong>Reporting window.</strong> A missed rent payment can be reported after the month's due date and before its
            grace period ends: the due day + {{ $rrGraceDays }} day{{ $rrGraceDays === 1 ? '' : 's' }}, until the end of that day.</li>
          <li><strong>Automatic "paid" record.</strong> If you do not report a missed payment by the end of the grace period, that
            month is automatically recorded as <strong>paid by the tenant</strong>, and it can no longer be reported.</li>
          <li><strong>Payment and filing.</strong> Pay the reporting fee after submitting a report; our team files it with
            FrontLobby and updates you within 72 hours.</li>
        </ol>
        <p class="small text-muted mb-0">Dates follow the property's province time zone. Every step is recorded with the date, time zone and IP address.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script>
  // add/update by tanmay das 22-12-26: show the clicked card's own reporting window in the rent reporting info modal
  (function () {
    var graceDays = {{ (int) $rrGraceDays }};
    function ready(fn) { if (window.jQuery) { fn(window.jQuery); } else { document.addEventListener('DOMContentLoaded', function () { if (window.jQuery) fn(window.jQuery); }); } }
    ready(function ($) {
      $('#rentReportingInfoModal').on('show.bs.modal', function (e) {
        var btn = e.relatedTarget ? $(e.relatedTarget) : null;
        var box = $('#rrInfoCardTerms');
        var day = btn ? parseInt(btn.data('rr-due-day'), 10) : NaN;
        if (!day) { box.hide().text(''); return; }
        var end = day + graceDays;
        var reportBy = end <= 28 ? ('report by day ' + end) : ('report within ' + graceDays + ' days after the due date');
        var rent = btn.data('rr-rent') ? (' Monthly rent: $' + btn.data('rr-rent') + '.') : '';
        box.text((btn.data('rr-tenant') ? btn.data('rr-tenant') + ': ' : '') + 'rent due on day ' + day + ', ' + reportBy + '.' + rent).show();
      });
    });
  })();
</script>

{{-- add/update by tanmay das 06-11-26: what the two coming-soon services will do --}}
@foreach($comingSoonServices as $svcKey => $svc)
<div class="modal fade" id="comingSoon-{{ $svcKey }}" tabindex="-1" role="dialog" aria-labelledby="comingSoonTitle-{{ $svcKey }}" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="comingSoonTitle-{{ $svcKey }}">
          <i class="fas {{ $svc['icon'] }} mr-1" aria-hidden="true"></i> {{ $svc['label'] }}
          <span class="badge badge-coming-soon ml-1">Coming Soon</span>
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <p class="mb-2">{{ $svc['text'] }}</p>
        <p class="text-muted small mb-0">This service is not available yet. It will appear here, for each applicant, once it launches.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
@endforeach

{{-- add/update by tanmay das 06-10-26: "Finalize Tenant" modal. One instance; the clicked card's
     data-app-id picks the application. On submit the tenant is emailed the agreement and the admin's
     move-in inspection form, both attached. Errors use the 'finalize' bag so other forms aren't affected. --}}
@php
  $finalizeErrors = $errors->getBag('finalize');
  $currentFinalizedName = optional(optional($finalizedApp)->tenant)->name;
@endphp
<div class="modal fade" id="finalizeTenantModal" tabindex="-1" role="dialog" aria-labelledby="finalizeTenantTitle" aria-hidden="true">
  {{-- add/update by tanmay das 14-10-26: wider dialog, fields laid out in rows/columns (stack below md) --}}
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
    <form class="modal-content" id="finalizeTenantForm" method="POST" enctype="multipart/form-data"
          action="{{ route('landlord.applications.finalize', ['application' => '__APP_ID__']) }}">
      @csrf
      <input type="hidden" name="finalize_app_id" id="finalizeAppId" value="{{ old('finalize_app_id') }}">
      <div class="modal-header">
        <h5 class="modal-title" id="finalizeTenantTitle">
          <i class="fas fa-user-check mr-1" aria-hidden="true"></i> Finalize <span id="finalizeTenantName">tenant</span>
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <p class="small text-muted mb-3">
          Application <span class="application-no" id="finalizeApplicationNo"></span>.
          Only one tenant can be finalized for this property.
          @if($currentFinalizedName)
          <strong>{{ $currentFinalizedName }}</strong> is finalized now and will no longer be.
          @endif
        </p>

        @if($finalizeErrors->any())
        <div class="alert alert-danger py-2" role="alert">
          <ul class="mb-0 pl-3">
            @foreach($finalizeErrors->all() as $message)
            <li>{{ $message }}</li>
            @endforeach
          </ul>
        </div>
        @endif

        <div class="row">
        <div class="form-group col-md-6">
          <label for="finalizeMeetingDate">Date of your in-person meeting with the tenant <span class="text-danger">*</span></label>
          <input type="date" class="form-control @if($finalizeErrors->has('in_person_meeting_date')) is-invalid @endif"
                 id="finalizeMeetingDate" name="in_person_meeting_date" value="{{ old('in_person_meeting_date') }}" required
                 aria-describedby="finalizeMeetingHelp">
          {{-- add/update by tanmay das 14-10-26: dates before the application date are blocked (min set per card by JS) --}}
          <small class="form-text text-muted" id="finalizeMeetingHelp" style="display:none;">Can't be before the application date (<span id="finalizeAppliedOnLabel"></span>).</small>
        </div>

        <div class="form-group col-md-6">
          <label for="finalizeMoveInDate">Final move-in date agreed with the tenant <span class="text-danger">*</span></label>
          <input type="date" class="form-control @if($finalizeErrors->has('final_move_on_date')) is-invalid @endif"
                 id="finalizeMoveInDate" name="final_move_on_date" value="{{ old('final_move_on_date') }}"
                 min="{{ now()->format('Y-m-d') }}" required aria-describedby="finalizeRequestedMoveIn">
          {{-- add/update by tanmay das 07-10-26: the move-in date the tenant asked for when applying (filled per card by JS) --}}
          <div id="finalizeRequestedMoveIn" class="requested-move-in mt-2" style="display:none;">
            <i class="far fa-calendar-check mr-1" aria-hidden="true"></i>
            Tenant requested move-in: <strong id="finalizeRequestedMoveInLabel"></strong>
            <span id="finalizeRequestedMoveInPast" class="text-danger ml-1" style="display:none;">(already passed)</span>
            <button type="button" class="btn btn-link btn-sm p-0 ml-2 align-baseline" id="finalizeUseRequestedMoveIn">Use this date</button>
          </div>
        </div>
        </div>

        <div class="row">

        {{-- add/update by tanmay das 06-10-26: which agreement to send -- the property's own (default),
             the one already on this application (re-finalize), or a different upload --}}
        <fieldset class="form-group agreement-choice col-md-6">
          <legend class="col-form-label pt-0">Agreement / lease copy to send to the tenant <span class="text-danger">*</span></legend>

          @if($propertyAgreementUrl)
          <div class="agreement-option">
            <div class="custom-control custom-radio">
              <input type="radio" class="custom-control-input js-agreement-source" id="agreementSrcProperty" name="agreement_source" value="property">
              <label class="custom-control-label" for="agreementSrcProperty">
                Agreement uploaded on this property
                <span class="d-block agreement-option-file"><i class="fas fa-file-alt mr-1" aria-hidden="true"></i>{{ $propertyAgreementName }}</span>
              </label>
            </div>
            <a href="{{ $propertyAgreementUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-info btn-icon-only" title="View the property agreement"
               aria-label="View the property agreement (opens in a new tab)"><i class="fas fa-eye" aria-hidden="true"></i></a>{{-- add/update by tanmay das 28-10-26: eye icon only --}}
          </div>
          @endif

          {{-- add/update by tanmay das 14-10-26: on record but the file isn't on the server -- shown, not selectable --}}
          @if(!$propertyAgreementUrl && !empty($propertyAgreementMissing))
          <div class="agreement-option agreement-option-missing" role="note">
            <div>
              <span class="d-block font-weight-bold">Agreement uploaded on this property</span>
              <span class="d-block agreement-option-file"><i class="fas fa-file-alt mr-1" aria-hidden="true"></i>{{ $propertyAgreementName }}</span>
              <span class="d-block text-danger small mt-1"><i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i>This file can't be found on the server, so it can't be sent. Please upload the agreement instead.</span>
            </div>
          </div>
          @endif

          <div class="agreement-option js-agreement-current" style="display:none;">
            <div class="custom-control custom-radio">
              <input type="radio" class="custom-control-input js-agreement-source" id="agreementSrcCurrent" name="agreement_source" value="current">
              <label class="custom-control-label" for="agreementSrcCurrent">
                Agreement already sent to this tenant
                <span class="d-block agreement-option-file"><i class="fas fa-file-alt mr-1" aria-hidden="true"></i><span id="currentAgreementName"></span></span>
              </label>
            </div>
            <a href="#" id="currentAgreementView" target="_blank" rel="noopener" class="btn btn-sm btn-outline-info btn-icon-only" title="View the agreement already sent"
               aria-label="View the agreement already on this application (opens in a new tab)"><i class="fas fa-eye" aria-hidden="true"></i></a>{{-- add/update by tanmay das 28-10-26: eye icon only --}}
          </div>

          {{-- add/update by tanmay das 14-10-26: file box above the "Upload the agreement" radio, per request --}}
          <div class="mb-2" id="agreementUploadWrap" style="display:none;">
            <div class="custom-file">
              <input type="file" class="custom-file-input @if($finalizeErrors->has('agreement_file')) is-invalid @endif"
                     id="finalizeAgreementFile" name="agreement_file" accept=".pdf">
              <label class="custom-file-label" for="finalizeAgreementFile">Choose file…</label>
            </div>
            <small class="form-text text-muted">PDF only, up to 5 MB.</small>
          </div>

          <div class="agreement-option">
            <div class="custom-control custom-radio">
              <input type="radio" class="custom-control-input js-agreement-source" id="agreementSrcUpload" name="agreement_source" value="upload">
              <label class="custom-control-label" for="agreementSrcUpload">Upload Signed Final Agreement</label>{{-- add/update by tanmay das 28-10-26: one label, per request --}}
            </div>
          </div>
        </fieldset>

        <div class="form-group col-md-6">
          <label for="finalizeSignBy">Date by which the tenant must sign and upload the agreement <span class="text-danger">*</span></label>
          <input type="date" class="form-control @if($finalizeErrors->has('agreement_sign_by')) is-invalid @endif"
                 id="finalizeSignBy" name="agreement_sign_by" value="{{ old('agreement_sign_by') }}"
                 min="{{ now()->format('Y-m-d') }}" required aria-describedby="finalizeSignByHelp">
          <small class="form-text text-muted" id="finalizeSignByHelp">Must be on or before the move-in date.</small>
        </div>
        </div>

        <div class="alert alert-info small mb-0" role="note">
          <i class="fas fa-envelope mr-1" aria-hidden="true"></i>
          @if($inspectionReady)
          The tenant will be emailed this agreement and the move-in inspection form, both attached.
          @else
          The tenant will be emailed this agreement. No move-in inspection form has been uploaded by admin yet, so it won&rsquo;t be attached.
          @endif
          {{-- add/update by tanmay das 14-10-26: small badge links to view both files (was one large button for
               the form only). The agreement link follows the chosen agreement option (set by JS). --}}
          <div class="finalize-doc-links mt-2">
            <a href="#" id="finalizeAgreementLink" target="_blank" rel="noopener" class="finalize-doc-link" style="display:none;"
               aria-label="View the agreement that will be sent (opens in a new tab)">
              <i class="fas fa-eye mr-1" aria-hidden="true"></i>Agreement
            </a>
            @if($inspectionUrl)
            <a href="{{ $inspectionUrl }}" target="_blank" rel="noopener" class="finalize-doc-link"
               aria-label="View the move-in inspection form (opens in a new tab)">
              <i class="fas fa-eye mr-1" aria-hidden="true"></i>Move-in Inspection Form
            </a>
            @endif
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-success" id="finalizeSubmitBtn">
          <i class="fas fa-paper-plane mr-1" aria-hidden="true"></i> Finalize &amp; Send to Tenant
        </button>
      </div>
    </form>
  </div>
</div>

{{-- add/update by tanmay das 06-10-26: generate the agreement number after checking the tenant's signed copy.
     Posts to the existing generate-agreement-id route (also approves this tenant and locks Finalize). --}}
<div class="modal fade" id="generateAgrModal" tabindex="-1" role="dialog" aria-labelledby="generateAgrTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <form class="modal-content" id="generateAgrForm" method="POST"
          action="{{ route('landlord.applications.generate-agreement-id', ['application' => '__APP_ID__']) }}">
      @csrf
      {{-- add/update by tanmay das 28-10-26: the landlord's time zone, so the agreement date/time is saved in it --}}
      <input type="hidden" name="agreement_tz" value="">
      <script>try { document.currentScript.previousElementSibling.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}</script>
      <div class="modal-header">
        <h5 class="modal-title" id="generateAgrTitle"><i class="fas fa-key mr-1" aria-hidden="true"></i> Generate Agreement No.</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <p class="mb-2">Review the signed agreement uploaded by <strong id="generateAgrTenant">the tenant</strong> before generating the agreement number.</p>
        <a href="#" id="generateAgrSignedLink" target="_blank" rel="noopener" class="btn btn-sm btn-info text-white mb-3">
          <i class="fas fa-eye mr-1" aria-hidden="true"></i> View Signed Agreement
        </a>
        <div class="custom-control custom-checkbox">
          <input type="checkbox" class="custom-control-input" id="generateAgrAccepted" name="accepted_signed_copy" value="1" required>
          <label class="custom-control-label" for="generateAgrAccepted">I have checked and accept the signed agreement copy</label>
        </div>
        {{-- add/update by tanmay das 22-12-26: final rent terms are entered together with the agreement number --}}
        <div class="mt-3">
          @include('landlord.applications.partials._rent_terms_fields', ['rtPrefix' => 'generateAgr', 'rtAmount' => $property->property_price])
        </div>
        <div class="alert alert-warning small mt-3 mb-0" role="note">
          <i class="fas fa-info-circle mr-1" aria-hidden="true"></i>
          This approves this tenant: the property is marked as rented out, the other applicants are told it is no longer
          available, and the finalized tenant can no longer be changed.
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-key mr-1" aria-hidden="true"></i> Generate</button>
      </div>
    </form>
  </div>
</div>

{{-- Shared acknowledgement modals (moved from the dashboard): one instance each, the trigger
     button's data-app-id picks which application the Accept form submits for. The server
     re-validates on submit, so the disabled Accept button can't be bypassed client-side. --}}
@if(!empty($bgAckNeededAppIds))
<form id="bgCheckAckDashForm" method="POST" action="{{ route('landlord.applications.background.acknowledge', ['application' => '__APP_ID__']) }}">
  @csrf
</form>

@include('partials.required-documents-modal', [
    'requiredDocuments' => $bgAckItems,
    'formId' => 'bgCheckAckDashForm',
    'modalId' => 'bgCheckAckModal',
    'title' => 'Accept Terms & Conditions',
    'introText' => 'Please read and accept the following before you can proceed with the tenant background check for this application.',
    'dismissible' => true,
    'googleStyle' => true,
])
@endif

@if(!empty($ivAckNeededAppIds))
<form id="ivCheckAckDashForm" method="POST" action="{{ route('landlord.income-verification.send', ['id' => '__APP_ID__']) }}">
  @csrf
</form>

@include('partials.required-documents-modal', [
    'requiredDocuments' => $ivAckItems,
    'formId' => 'ivCheckAckDashForm',
    'modalId' => 'ivCheckAckModal',
    'title' => 'Accept Terms & Conditions',
    'introText' => 'Please read and accept the following before you can request tenant income verification for this application.',
    'dismissible' => true,
    'googleStyle' => true,
])
@endif

{{-- add/update by tanmay das 11-12-26: Canadian Criminal Record Check -- one shared level modal (+ consent modal when the
     clicked application still needs it). The trigger's data-app-id picks the application; the server re-checks the
     consent, the level and the price, and the tenant's email never appears on this page. --}}
@php
  $crcLevels = [
    'basic' => [
      'title' => 'Basic Canadian Criminal Record Check', 'tag' => 'Level 1', 'short' => 'Basic',
      'items' => [
        ['ok', 'Searches the standard federal database'],
        ['ok', 'Verifies disclosed convictions'],
        ['no', 'Does not include current charges or warrants'],
      ],
    ],
    'enhanced' => [
      'title' => 'Enhanced Canadian Criminal Record Check', 'tag' => 'Level 2', 'short' => 'Enhanced', 'recommended' => true,
      'items' => [
        ['ok', 'Includes everything in Basic'],
        ['ok', 'Current charges & outstanding warrants'],
        ['ok', 'Validates other court cases (e.g., conditional/unconditional releases within the disclosure period)'],
      ],
    ],
  ];
  $crcDefault = ($crcQuotes['enhanced']['base_cents'] ?? 0) > 0 ? 'enhanced' : 'basic';
@endphp
<style>
  #crcLevelModal .modal-content { border: none; border-radius: 16px; overflow: hidden; }
  #crcLevelModal .modal-header { background: #1C2E4A; color: #fff; border-bottom: none; padding: 1.1rem 1.4rem; }
  #crcLevelModal .modal-header .close { color: #fff; opacity: .85; text-shadow: none; }
  #crcLevelModal .modal-title { font-size: 19px; font-weight: 600; }
  #crcLevelModal .crc-sub { font-size: 14px; color: #d6dde8; margin-top: .15rem; }
  #crcLevelModal .modal-body { padding: 1.2rem 1.4rem .6rem; font-size: 15px; color: #1C2E4A; }
  #crcLevelModal fieldset { border: 0; padding: 0; margin: 0; min-width: 0; }
  #crcLevelModal .crc-options { display: grid; grid-template-columns: 1fr 1fr; gap: .85rem; }
  @media (max-width: 575.98px) { #crcLevelModal .crc-options { grid-template-columns: 1fr; } }
  #crcLevelModal .crc-option { position: relative; display: block; height: 100%; margin: 0; cursor: pointer; }
  #crcLevelModal .crc-option input { position: absolute; opacity: 0; width: 1px; height: 1px; }
  /* add/update by tanmay das 12-12-26: .crc-card is a <span>; without display:block its border broke into pieces around each line */
  #crcLevelModal .crc-card { display: block !important; height: 100%; border: 2px solid #dfe5ec; border-radius: 12px; padding: .95rem 1rem; background: #fff; transition: border-color .15s, box-shadow .15s; }
  #crcLevelModal .crc-option:hover .crc-card { border-color: #9fb3c8; }
  #crcLevelModal .crc-option input:checked + .crc-card { border-color: #00695a; box-shadow: 0 0 0 3px rgba(0, 105, 90, .15); background: #f5fbfa; }
  #crcLevelModal .crc-option input:focus-visible + .crc-card { outline: 3px solid rgba(0, 105, 90, .45); outline-offset: 2px; }
  #crcLevelModal .crc-option input:disabled + .crc-card { opacity: .55; cursor: not-allowed; }
  #crcLevelModal .crc-card-head { display: flex; align-items: flex-start; gap: .6rem; }
  #crcLevelModal .crc-radio { flex: 0 0 auto; width: 20px; height: 20px; margin-top: 2px; border: 2px solid #5f6b7a; border-radius: 50%; position: relative; }
  #crcLevelModal .crc-option input:checked + .crc-card .crc-radio { border-color: #00695a; }
  #crcLevelModal .crc-option input:checked + .crc-card .crc-radio::after { content: ""; position: absolute; inset: 3px; border-radius: 50%; background: #00695a; }
  #crcLevelModal .crc-name { font-weight: 700; font-size: 15px; line-height: 1.3; }
  #crcLevelModal .crc-tag { display: inline-block; font-size: 12px; font-weight: 700; letter-spacing: .03em; text-transform: uppercase; color: #475569; margin-right: .35rem; }
  #crcLevelModal .crc-rec { display: inline-block; font-size: 12px; font-weight: 700; color: #fff; background: #c77700; border-radius: 10px; padding: 0 .5rem; }
  #crcLevelModal .crc-price { margin: .55rem 0 .5rem 1.85rem; }
  #crcLevelModal .crc-price strong { font-size: 22px; }
  #crcLevelModal .crc-price small { display: block; color: #475569; font-size: 13px; }
  #crcLevelModal .crc-list { list-style: none; padding: 0; margin: 0 0 0 1.85rem; font-size: 14px; }
  #crcLevelModal .crc-list li { display: flex; gap: .45rem; margin-bottom: .3rem; line-height: 1.35; }
  #crcLevelModal .crc-list .fa-check { color: #00695a; margin-top: 3px; }
  #crcLevelModal .crc-list .fa-times { color: #b42318; margin-top: 3px; }
  #crcLevelModal .crc-list .is-no { color: #7a2e26; }
  #crcLevelModal .crc-note { font-size: 13px; color: #475569; margin: .9rem 0 0; }
  #crcLevelModal .modal-footer { border-top: 1px solid #eef1f4; padding: .85rem 1.4rem 1.1rem; }
  #crcLevelModal .btn-crc-cancel { background: #d6d6d4; color: #1C2E4A; border: none; border-radius: 24px; padding: .5rem 1.2rem; font-weight: 500; }
  #crcLevelModal .btn-crc-go { background: #1C2E4A; color: #fff; border: none; border-radius: 24px; padding: .5rem 1.4rem; font-weight: 600; }
  #crcLevelModal .btn-crc-go:hover, #crcLevelModal .btn-crc-go:focus { background: #2A4368; color: #fff; }
  #crcLevelModal .btn-crc-go:focus, #crcLevelModal .btn-crc-cancel:focus { box-shadow: 0 0 0 4px rgba(0, 206, 168, .35); }
  @media (prefers-reduced-motion: reduce) { #crcLevelModal .crc-card { transition: none; } }
</style>

<form id="crcPayForm" method="POST" action="{{ route('landlord.applications.criminal.pay', ['application' => '__APP_ID__']) }}">
  @csrf
</form>

<div class="modal fade" id="crcLevelModal" tabindex="-1" role="dialog" aria-labelledby="crcLevelModalTitle" aria-describedby="crcLevelModalSub" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h5 class="modal-title" id="crcLevelModalTitle"><i class="fas fa-fingerprint mr-2" aria-hidden="true"></i>Canadian Criminal Record Check</h5>
          <div class="crc-sub" id="crcLevelModalSub">Choose the check for <span class="js-crc-tenant">this tenant</span> (application <span class="js-crc-appref"></span>).</div>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <fieldset>
          <legend class="sr-only">Check level</legend>
          <div class="crc-options">
            @foreach($crcLevels as $lvl => $info)
              @php $q = $crcQuotes[$lvl]; $enabled = $q['base_cents'] > 0; @endphp
              <label class="crc-option">
                <input type="radio" name="level" value="{{ $lvl }}" form="crcPayForm" class="js-crc-level"
                  data-short="{{ $info['short'] }}" data-total="{{ number_format($q['total_cents'] / 100, 2) }}"
                  {{ $enabled ? '' : 'disabled' }} {{ $enabled && $lvl === $crcDefault ? 'checked' : '' }}
                  aria-describedby="crc-{{ $lvl }}-price">
                {{-- add/update by tanmay das 12-12-26: div, not span -- an inline span split its border into pieces --}}
                <div class="crc-card">
                  <span class="crc-card-head">
                    <span class="crc-radio" aria-hidden="true"></span>
                    <span>
                      <span class="crc-tag">{{ $info['tag'] }}</span>@if(!empty($info['recommended']))<span class="crc-rec">Recommended</span>@endif
                      <span class="crc-name d-block">{{ $info['title'] }}</span>
                    </span>
                  </span>
                  <span class="crc-price d-block" id="crc-{{ $lvl }}-price">
                    @if($enabled)
                      <strong>${{ number_format($q['base_cents'] / 100, 2) }}</strong>
                      <small>
                        @if($q['tax_cents'] > 0)
                          + {{ implode(' + ', $q['tax_parts']) }} = ${{ number_format($q['total_cents'] / 100, 2) }} total
                        @else
                          ${{ number_format($q['total_cents'] / 100, 2) }} total
                        @endif
                      </small>
                    @else
                      <small>Not available</small>
                    @endif
                  </span>
                  <ul class="crc-list">
                    @foreach($info['items'] as [$kind, $text])
                      <li class="{{ $kind === 'no' ? 'is-no' : '' }}">
                        <i class="fas {{ $kind === 'no' ? 'fa-times' : 'fa-check' }}" aria-hidden="true"></i>
                        <span><span class="sr-only">{{ $kind === 'no' ? 'Not included:' : 'Included:' }}</span> {{ $text }}</span>
                      </li>
                    @endforeach
                  </ul>
                </div>
              </label>
            @endforeach
          </div>
        </fieldset>
        <p class="crc-note">
          <i class="fas fa-lock mr-1" aria-hidden="true"></i>
          After payment the tenant gets a secure link by email to give consent and complete the check. You can follow its
          status on this card, and the AssuredRent team will respond within 72 hours.
        </p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-crc-cancel" data-dismiss="modal">Cancel</button>
        <button type="submit" form="crcPayForm" class="btn btn-crc-go js-crc-submit">Continue</button>
      </div>
    </div>
  </div>
</div>

@if($crcAckItems->isNotEmpty())
@include('partials.required-documents-modal', [
    'requiredDocuments' => $crcAckItems,
    'formId' => 'crcPayForm',
    'modalId' => 'crcAckModal',
    'title' => 'Accept Terms & Conditions',
    'introText' => 'Please read and accept the following before you can request a Canadian Criminal Record Check for this application.',
    'dismissible' => true,
    'googleStyle' => true,
])
@endif

{{-- add/update by tanmay das 29-09-26: "Request for Contact info" consent (admin/acknowledgement-details
     -> Landlord -> Contact Info Request Consent). Same pattern as the two modals above. --}}
@if($contactAckItems->isNotEmpty())
<form id="contactReqAckForm" method="POST" action="{{ route('landlord.applications.contact-request', ['application' => '__APP_ID__']) }}">
  @csrf
</form>

@include('partials.required-documents-modal', [
    'requiredDocuments' => $contactAckItems,
    'formId' => 'contactReqAckForm',
    'modalId' => 'contactReqAckModal',
    'title' => 'Request for Contact info',
    'introText' => 'Please read and accept the following before requesting this tenant’s contact info. You and the tenant will both be notified by email.',
    'dismissible' => true,
    'googleStyle' => true,
])
@endif

<script>
  document.addEventListener('DOMContentLoaded', function () {
    $('[data-toggle="tooltip"]').tooltip();

    function wireAckModal(formId, acceptBtnId, triggerSelector) {
      var form = document.getElementById(formId);
      if (!form) return;
      var actionTemplate = form.action;

      document.querySelectorAll(triggerSelector).forEach(function (btn) {
        btn.addEventListener('click', function () {
          form.action = actionTemplate.replace('__APP_ID__', btn.getAttribute('data-app-id'));
        });
      });

      var acceptBtn = document.getElementById(acceptBtnId);
      if (acceptBtn) {
        acceptBtn.addEventListener('click', function () {
          form.submit();
        });
      }
    }

    wireAckModal('bgCheckAckDashForm', 'bgCheckAckModalAcceptBtn', '.js-bg-check-ack-trigger');
    wireAckModal('ivCheckAckDashForm', 'ivCheckAckModalAcceptBtn', '.js-iv-ack-trigger');
    wireAckModal('contactReqAckForm', 'contactReqAckModalAcceptBtn', '.js-contact-ack-trigger'); // add/update by tanmay das 29-09-26

    // add/update by tanmay das 11-12-26: Canadian Criminal Record Check -- consent first (when needed), then the level
    // modal; the confirm button always names the chosen level and the exact amount Stripe will charge.
    (function () {
      var form = document.getElementById('crcPayForm');
      if (!form) return;
      var actionTemplate = form.getAttribute('action');
      var submitBtn = document.querySelector('.js-crc-submit');
      var radios = Array.prototype.slice.call(document.querySelectorAll('.js-crc-level'));
      var openAfterAck = false;

      function syncLabel() {
        var picked = radios.filter(function (r) { return r.checked; })[0];
        submitBtn.disabled = !picked;
        submitBtn.textContent = picked
          ? 'Continue with ' + picked.getAttribute('data-short') + ' Check — $' + picked.getAttribute('data-total')
          : 'Choose a check level';
      }
      radios.forEach(function (r) { r.addEventListener('change', syncLabel); });
      syncLabel();

      function openLevelModal() {
        $('#crcLevelModal').modal('show');
      }

      document.querySelectorAll('.js-crc-trigger').forEach(function (btn) {
        btn.addEventListener('click', function () {
          form.setAttribute('action', actionTemplate.replace('__APP_ID__', btn.getAttribute('data-app-id')));
          document.querySelectorAll('.js-crc-tenant').forEach(function (el) { el.textContent = btn.getAttribute('data-tenant-name') || 'this tenant'; });
          document.querySelectorAll('.js-crc-appref').forEach(function (el) { el.textContent = btn.getAttribute('data-app-ref') || ''; });
          $(btn).tooltip('hide');
          if (btn.getAttribute('data-ack-needed') === '1' && document.getElementById('crcAckModal')) {
            openAfterAck = false;
            $('#crcAckModal').modal('show');
          } else {
            openLevelModal();
          }
        });
      });

      var ackAccept = document.getElementById('crcAckModalAcceptBtn');
      if (ackAccept) {
        // the partial's Accept button only closes the dialog; the accepted ids travel with crcPayForm (hidden input)
        ackAccept.addEventListener('click', function () { openAfterAck = true; });
        $('#crcAckModal').on('hidden.bs.modal', function () {
          if (openAfterAck) { openAfterAck = false; openLevelModal(); }
        });
      }

      $('#crcLevelModal').on('shown.bs.modal', function () {
        var picked = radios.filter(function (r) { return r.checked; })[0] || radios.filter(function (r) { return !r.disabled; })[0];
        if (picked) picked.focus();
      });

      form.addEventListener('submit', function () {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Redirecting to secure payment…';
      });
    })();

    // add/update by tanmay das 06-10-26: Generate Agreement No. modal -- point it at the clicked card
    (function () {
      var form = document.getElementById('generateAgrForm');
      if (!form) return;
      var actionTemplate = form.getAttribute('action');
      document.querySelectorAll('.js-generate-agr-trigger').forEach(function (btn) {
        btn.addEventListener('click', function () {
          form.setAttribute('action', actionTemplate.replace('__APP_ID__', btn.getAttribute('data-app-id')));
          document.getElementById('generateAgrTenant').textContent = btn.getAttribute('data-tenant') || 'the tenant';
          var signedLink = document.getElementById('generateAgrSignedLink');
          signedLink.setAttribute('href', btn.getAttribute('data-signed-url') || '#');
          signedLink.style.display = btn.getAttribute('data-signed-url') ? '' : 'none'; // add/update by tanmay das 24-10-26: no link to a missing file
          document.getElementById('generateAgrAccepted').checked = false;
        });
      });
    })();

    // add/update by tanmay das 06-10-26: "Finalize Tenant" modal -- point the shared form at the clicked
    // card's application, and drop the upload requirement when an agreement is already on file (reused).
    (function () {
      var form = document.getElementById('finalizeTenantForm');
      if (!form) return;
      var actionTemplate = form.getAttribute('action');
      var appIdInput = document.getElementById('finalizeAppId');
      var fileInput = document.getElementById('finalizeAgreementFile');
      var uploadWrap = document.getElementById('agreementUploadWrap');
      var currentOpt = form.querySelector('.js-agreement-current');
      var sources = form.querySelectorAll('.js-agreement-source');
      var moveIn = document.getElementById('finalizeMoveInDate');
      var signBy = document.getElementById('finalizeSignBy');
      var today = moveIn.getAttribute('min');

      function useTrigger(btn) {
        form.setAttribute('action', actionTemplate.replace('__APP_ID__', btn.getAttribute('data-app-id')));
        appIdInput.value = btn.getAttribute('data-app-id');
        document.getElementById('finalizeTenantName').textContent = btn.getAttribute('data-tenant') || 'tenant';
        document.getElementById('finalizeApplicationNo').textContent = btn.getAttribute('data-application-no') || '';
        // add/update by tanmay das 14-10-26: block meeting dates before the tenant applied
        var meeting = document.getElementById('finalizeMeetingDate');
        var appliedOn = btn.getAttribute('data-applied-on') || '';
        if (appliedOn) { meeting.setAttribute('min', appliedOn); } else { meeting.removeAttribute('min'); }
        if (appliedOn && meeting.value && meeting.value < appliedOn) meeting.value = '';
        document.getElementById('finalizeAppliedOnLabel').textContent = btn.getAttribute('data-applied-on-label') || '';
        document.getElementById('finalizeMeetingHelp').style.display = appliedOn ? '' : 'none';
        // add/update by tanmay das 07-10-26: tenant's requested move-in date; "Use this date" only if it hasn't passed
        var req = btn.getAttribute('data-requested-move-in') || '';
        var reqBox = document.getElementById('finalizeRequestedMoveIn');
        var reqPast = req !== '' && moveIn.min && req < moveIn.min;
        reqBox.style.display = req ? '' : 'none';
        reqBox.setAttribute('data-date', req);
        document.getElementById('finalizeRequestedMoveInLabel').textContent = btn.getAttribute('data-requested-move-in-label') || '';
        document.getElementById('finalizeRequestedMoveInPast').style.display = reqPast ? '' : 'none';
        document.getElementById('finalizeUseRequestedMoveIn').style.display = req && !reqPast ? '' : 'none';
        var hasFile = btn.getAttribute('data-has-agreement-file') === '1';
        currentOpt.style.display = hasFile ? '' : 'none';
        document.getElementById('currentAgreementName').textContent = btn.getAttribute('data-agreement-name') || '';
        document.getElementById('currentAgreementView').setAttribute('href', btn.getAttribute('data-agreement-url') || '#');
        // default: the agreement already sent > the property's agreement > upload
        selectSource('upload'); // add/update by tanmay das 28-10-26: upload is the default choice (was current > property > upload)
      }

      function selectSource(value) {
        sources.forEach(function (r) { r.checked = r.value === value; });
        syncSource();
      }
      // add/update by tanmay das 14-10-26: the email note's "Agreement" view link follows the chosen option --
      // property agreement, the one already sent, or the file just picked (a local blob URL, nothing uploaded)
      var agreementLink = document.getElementById('finalizeAgreementLink');
      var propertyAgreementUrl = @json($propertyAgreementUrl);
      var pickedUrl = null;
      function syncAgreementLink() {
        var checked = form.querySelector('.js-agreement-source:checked');
        var url = null;
        if (checked && checked.value === 'property') url = propertyAgreementUrl;
        else if (checked && checked.value === 'current') url = document.getElementById('currentAgreementView').getAttribute('href');
        else if (checked && checked.value === 'upload') url = pickedUrl;
        if (url && url !== '#') { agreementLink.setAttribute('href', url); agreementLink.style.display = ''; }
        else { agreementLink.setAttribute('href', '#'); agreementLink.style.display = 'none'; }
      }
      fileInput.addEventListener('change', function () {
        if (pickedUrl) URL.revokeObjectURL(pickedUrl);
        pickedUrl = fileInput.files && fileInput.files[0] ? URL.createObjectURL(fileInput.files[0]) : null;
        syncAgreementLink();
      });

      function syncSource() {
        var checked = form.querySelector('.js-agreement-source:checked');
        var isUpload = checked && checked.value === 'upload';
        uploadWrap.style.display = isUpload ? '' : 'none';
        fileInput.required = !!isUpload;
        syncAgreementLink();
      }
      sources.forEach(function (r) { r.addEventListener('change', syncSource); });

      document.querySelectorAll('.js-finalize-trigger').forEach(function (btn) {
        btn.addEventListener('click', function () { useTrigger(btn); });
      });

      // add/update by tanmay das 07-10-26: copy the tenant's requested date into "Final move-in date"
      document.getElementById('finalizeUseRequestedMoveIn').addEventListener('click', function () {
        var d = document.getElementById('finalizeRequestedMoveIn').getAttribute('data-date');
        if (!d) return;
        moveIn.value = d;
        moveIn.dispatchEvent(new Event('change'));
        moveIn.focus();
      });

      // the signing deadline can't be after the move-in date
      moveIn.addEventListener('change', function () {
        signBy.max = moveIn.value || '';
        if (signBy.value && moveIn.value && signBy.value > moveIn.value) signBy.value = '';
      });

      fileInput.addEventListener('change', function () {
        var name = fileInput.files && fileInput.files.length ? fileInput.files[0].name : 'Choose file…';
        fileInput.nextElementSibling.textContent = name;
      });

      form.addEventListener('submit', function () {
        var btn = document.getElementById('finalizeSubmitBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Sending…';
      });

      // a failed submit comes back with the 'finalize' errors -- reopen the modal for that application
      var reopenId = appIdInput.value;
      @if($finalizeErrors->any())
      var reopenBtn = reopenId && document.querySelector('.js-finalize-trigger[data-app-id="' + reopenId + '"]');
      if (reopenBtn) {
        useTrigger(reopenBtn);
        @if(old('agreement_source'))
        selectSource(@json(old('agreement_source')));
        @endif
        if (moveIn.value) signBy.max = moveIn.value;
        $('#finalizeTenantModal').modal('show');
      }
      @endif
    })();
  });
</script>
{{-- add/update by tanmay das 28-10-26: step-by-step guide box -- opens next to its "Next step" button (above it when
     there is room, otherwise below), closes on the close button / outside click / Esc, and "Do this now" closes it
     and clicks the card's real button for that step (so every existing modal and form is reused as is). --}}
<script>
  (function () {
    var openPop = null, openBtn = null;

    function place(pop, btn) {
      var r = btn.getBoundingClientRect(), gap = 10, margin = 8;
      pop.style.left = '0px'; pop.style.top = '0px'; pop.style.maxHeight = '';
      var spaceAbove = r.top - gap - margin, spaceBelow = window.innerHeight - r.bottom - gap - margin;
      var natural = pop.scrollHeight + 2;
      // above when it fits there, otherwise whichever side has more room; it never covers its button --
      // when taller than that side it is capped and scrolls inside
      var above = natural <= spaceAbove || (natural > spaceBelow && spaceAbove > spaceBelow);
      pop.style.maxHeight = Math.max(160, above ? spaceAbove : spaceBelow) + 'px';
      var w = pop.offsetWidth, h = pop.offsetHeight;
      var top = above ? r.top - gap - h : r.bottom + gap;
      var left = Math.max(margin, Math.min(r.left + r.width / 2 - w / 2, window.innerWidth - w - margin));
      pop.style.left = left + 'px'; pop.style.top = top + 'px';
      pop.classList.toggle('is-above', above);
      pop.classList.toggle('is-below', !above);
      var arrow = pop.querySelector('.guide-pop-arrow');
      if (arrow) {
        var ax = Math.max(left + 14, Math.min(r.left + r.width / 2 - 7, left + w - 28));
        arrow.style.left = ax + 'px';
        arrow.style.top = (above ? top + h - 8 : top - 6) + 'px';
      }
    }

    function close(returnFocus) {
      if (!openPop) return;
      openPop.hidden = true;
      openBtn.setAttribute('aria-expanded', 'false');
      if (returnFocus) openBtn.focus();
      openPop = openBtn = null;
    }

    function open(btn) {
      var pop = document.getElementById(btn.getAttribute('aria-controls'));
      if (!pop) return;
      close(false);
      pop.hidden = false;
      btn.setAttribute('aria-expanded', 'true');
      openPop = pop; openBtn = btn;
      place(pop, btn);
      var focusTarget = pop.querySelector('.js-guide-go') || pop;
      focusTarget.focus();
    }

    document.addEventListener('click', function (e) {
      var toggle = e.target.closest('.js-guide-toggle');
      if (toggle) {
        if (openBtn === toggle) { close(true); } else { open(toggle); }
        return;
      }
      if (e.target.closest('.js-guide-close')) { close(true); return; }

      // add/update by tanmay das 12-12-26: targets are contact / bg / iv / crc / finalize / generate; "crc" is the
      // Criminal Record Check trigger (opens its consent + level modal) or, once started, its status link
      var go = e.target.closest('.js-guide-go');
      if (go) {
        var card = go.closest('.applicant-card');
        var real = card && card.querySelector('[data-guide-target="' + go.getAttribute('data-guide-go') + '"]');
        close(false);
        if (real) {
          real.scrollIntoView({ block: 'center', behavior: 'smooth' });
          real.click();
        }
        return;
      }
      if (openPop && !e.target.closest('.guide-pop')) close(false);
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && openPop) close(true);
    });
    window.addEventListener('resize', function () { if (openPop) place(openPop, openBtn); });
    window.addEventListener('scroll', function () { if (openPop) place(openPop, openBtn); }, true);
  })();
</script>
@include('partials.document-preview') {{-- add/update by tanmay das 06-10-26 --}}
@endsection
