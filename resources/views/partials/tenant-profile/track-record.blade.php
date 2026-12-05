{{--
    add/update by tanmay das 22-10-26: "Tenant Track Record" -- ratings from landlords and complaints against the tenant,
    shown under Rental Status on the Personal Info tab for landlord and admin (never on the tenant's own profile).

    Expects $trackRecord from App\Support\TenantTrackRecord::for($tenant, $forAdmin). Landlords only ever receive
    approved complaints; admin receives all of them plus the pending / approved / rejected counts.

    Each half only renders when it has something to show, and the whole section is skipped when the tenant has no
    ratings and no (visible) complaints -- personal-info checks $trackRecord['has_any'] before including this.
--}}
@php
    $tr = $trackRecord;
    $trFilled = (int) floor($tr['rating_avg']);
    $trHalf = ($tr['rating_avg'] - $trFilled) >= 0.5;
    $trBadge = ['approved' => 'success', 'rejected' => 'danger', 'pending' => 'warning'];
@endphp

@if ($tr['has_any'])
<h6 class="text-muted mb-2 mt-3">Tenant Track Record</h6>
<div class="track-record">
    @if ($tr['rating_count'])
    {{-- Ratings --}}
    <section class="track-record-block" aria-labelledby="trRatingsTitle">
        <div class="track-record-head">
            <span id="trRatingsTitle" class="track-record-label"><i class="fas fa-star mr-1" aria-hidden="true"></i> Ratings from landlords</span>
            <a href="{{ $tr['ratings_url'] }}" class="track-record-link">View all <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i></a>
        </div>

        <div class="track-record-rating">
            <div class="track-record-score">
                <span class="track-record-avg">{{ number_format($tr['rating_avg'], 1) }}</span>
                <span class="track-record-stars" role="img" aria-label="Average {{ number_format($tr['rating_avg'], 1) }} out of 5 stars">
                    @for ($i = 1; $i <= 5; $i++)
                        <i class="{{ $i <= $trFilled ? 'fas fa-star' : ($i === $trFilled + 1 && $trHalf ? 'fas fa-star-half-alt' : 'far fa-star') }}" aria-hidden="true"></i>
                    @endfor
                </span>
                <span class="track-record-muted">{{ $tr['rating_count'] }} {{ \Illuminate\Support\Str::plural('rating', $tr['rating_count']) }}</span>
            </div>
            <ul class="track-record-bars" aria-label="Rating breakdown">
                @foreach ($tr['distribution'] as $star => $n)
                    @php $pct = round($n / $tr['rating_count'] * 100); @endphp
                    <li>
                        <span class="track-record-bar-label">{{ $star }} <i class="fas fa-star" aria-hidden="true"></i></span>
                        <span class="track-record-bar" aria-hidden="true"><span style="width: {{ $pct }}%"></span></span>
                        <span class="track-record-bar-count">{{ $n }}<span class="sr-only"> {{ \Illuminate\Support\Str::plural('rating', $n) }} with {{ $star }} stars</span></span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
    @endif

    {{-- add/update by tanmay das 24-10-26: hidden where the page has its own Complaints sub-tab ('hide_complaints') --}}
    @if ($tr['complaints'] && empty($tr['hide_complaints']))
    {{-- Complaints --}}
    <section class="track-record-block" aria-labelledby="trComplaintsTitle">
        <div class="track-record-head">
            <span id="trComplaintsTitle" class="track-record-label">
                <i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i>
                {{ $tr['for_admin'] ? 'Complaints against this tenant' : 'Approved complaints' }}
                <span class="badge badge-danger ml-1">{{ $tr['complaints'] }}</span>
            </span>
            @if ($tr['complaints'] > count($tr['recent']) || !$tr['for_admin'])
                <a href="{{ $tr['complaints_url'] }}" class="track-record-link">View all <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i></a>
            @endif
        </div>

        @if ($tr['for_admin'])
            <div class="track-record-chips">
                <span class="badge badge-warning">Pending {{ $tr['status_counts']['pending'] }}</span>
                <span class="badge badge-success">Approved {{ $tr['status_counts']['approved'] }}</span>
                <span class="badge badge-danger">Rejected {{ $tr['status_counts']['rejected'] }}</span>
            </div>
        @endif

        <ul class="track-record-list">
            @foreach ($tr['recent'] as $c)
                <li>
                    <div class="min-w-0">
                        <div class="track-record-cid">{{ $c['complaint_id'] }}</div>
                        <div class="track-record-muted">Filed {{ $c['date'] }} by {{ $c['filed_by'] }}</div>
                    </div>
                    <div class="track-record-actions">
                        @if ($tr['for_admin'])
                            <span class="badge badge-{{ $trBadge[$c['status']] ?? 'secondary' }}">{{ ucfirst($c['status']) }}</span>
                        @endif
                        @if ($c['url'])
                            <a href="{{ $c['url'] }}" class="btn btn-sm btn-outline-info" aria-label="View complaint {{ $c['complaint_id'] }}">
                                <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                            </a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
        @unless ($tr['for_admin'])
            <p class="track-record-muted mb-0 mt-2">Only complaints approved by AssuredRent are shown.</p>
        @endunless
    </section>
    @endif
</div>
@endif

@once
    @push('styles')
        <style>
            .track-record { border: 1px solid #e2e8f0; border-radius: .6rem; overflow: hidden; }
            .track-record-block { padding: .85rem 1rem; }
            .track-record-block + .track-record-block { border-top: 1px solid #e2e8f0; }
            .track-record-head { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: .6rem; flex-wrap: wrap; }
            .track-record-label { font-weight: 700; color: #1C2E4A; }
            .track-record-link { font-size: 13px; font-weight: 600; color: #00695a; white-space: nowrap; }
            .track-record-rating { display: flex; align-items: center; gap: 1.25rem; flex-wrap: wrap; }
            .track-record-score { display: flex; flex-direction: column; align-items: flex-start; min-width: 110px; }
            .track-record-avg { font-size: 2rem; font-weight: 700; line-height: 1; color: #1C2E4A; }
            .track-record-stars { color: #f5a623; margin: .3rem 0 .15rem; }
            .track-record-muted { font-size: 13px; color: #475569; }
            .track-record-bars { list-style: none; padding: 0; margin: 0; flex: 1 1 180px; min-width: 0; }
            .track-record-bars li { display: flex; align-items: center; gap: .5rem; font-size: 13px; line-height: 1.6; }
            .track-record-bar-label { width: 2.4rem; color: #475569; white-space: nowrap; }
            .track-record-bar-label .fa-star { color: #f5a623; font-size: 11px; }
            .track-record-bar { flex: 1; height: 8px; background: #edf1f6; border-radius: 4px; overflow: hidden; }
            .track-record-bar > span { display: block; height: 100%; background: #f5a623; border-radius: 4px; }
            .track-record-bar-count { width: 1.6rem; text-align: right; color: #1C2E4A; font-weight: 600; }
            .track-record-chips { display: flex; gap: .4rem; flex-wrap: wrap; margin-bottom: .6rem; }
            .track-record-list { list-style: none; padding: 0; margin: 0; }
            .track-record-list li { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .5rem 0; border-top: 1px dashed #e2e8f0; }
            .track-record-list li:first-child { border-top: 0; padding-top: 0; }
            .track-record-list .min-w-0 { min-width: 0; }
            .track-record-cid { font-weight: 600; color: #0f172a; overflow-wrap: anywhere; }
            .track-record-actions { display: flex; align-items: center; gap: .5rem; flex-shrink: 0; }
            .track-record-empty { font-size: 14px; color: #475569; }
            .track-record-clean { color: #146c3b; font-weight: 600; }
        </style>
    @endpush
@endonce
