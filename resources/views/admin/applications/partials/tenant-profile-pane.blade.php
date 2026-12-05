{{-- add/update by tanmay das 19-10-26: the landlord's "Tenant Profile" tab (landlord/applications/{id}) for admin,
     read-only -- the same eight sub-tabs built from the same shared partials: Personal Info, Previous Landlord, Screening,
     Reference Check, Documents, Credit Score, Background Check, Income Verification. Admin also sees the tenant's own
     email / mobile (the landlord only does after "Request for Contact info"). Background Check / Income Verification come
     from App\Support\ScreeningSummary scoped to the property's landlord; no Request / Pay / Open buttons here.
     Expects $application, $backgroundCheck, $incomeVerification, $tpSub. --}}
@if ($application->tenant)
    @php
        $tpTenant = $application->tenant;
        $tpProfile = $tpTenant->tenantProfile;
        $tpHasLandlord = $tpProfile?->rentedPropertyAnswer() === '1';
        // add/update by tanmay das 24-10-26: Complaints sub-tab only when the tenant has a complaint
        $tpHasComplaints = isset($tenantComplaints) && $tenantComplaints->isNotEmpty();
        if (($tpSub === 'previous-landlord' && !$tpHasLandlord) || ($tpSub === 'complaints' && !$tpHasComplaints)) {
            $tpSub = 'personal';
        }
        $tpTabs = ['personal' => ['Personal Info', 'fa-user']];
        if ($tpHasLandlord) {
            $tpTabs['previous-landlord'] = ['Previous Landlord', 'fa-user-tie'];
        }
        $tpTabs += [
            'screening'  => ['Screening', 'fa-clipboard-check'],
            'references' => ['Reference Check', 'fa-users'],
            'documents'  => ['Documents', 'fa-file-alt'],
            'credit'     => ['Credit Score', 'fa-tachometer-alt'],
        ];
        if ($tpHasComplaints) {
            $tpTabs['complaints'] = ['Complaints', 'fa-exclamation-triangle'];
        }
        $tpTabs += [
            'background' => ['Background Check', 'fa-user-shield'],
            'income'     => ['Income Verification', 'fa-money-bill-wave'],
        ];
    @endphp
    <ul class="nav nav-tabs mb-3" id="tenantProfileTabs" role="tablist">
        @foreach ($tpTabs as $key => [$label, $icon])
            <li class="nav-item">
                <a class="nav-link {{ $tpSub === $key ? 'active' : '' }}" id="tp-{{ $key }}-tab" data-toggle="tab"
                   href="#tp-{{ $key }}" role="tab" aria-controls="tp-{{ $key }}" aria-selected="{{ $tpSub === $key ? 'true' : 'false' }}">
                    <i class="fas {{ $icon }} mr-1" aria-hidden="true"></i> {{ $label }}
                    @if ($key === 'complaints')<span class="badge badge-danger ml-1">{{ $tenantComplaints->count() }}</span>@endif
                </a>
            </li>
        @endforeach
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade {{ $tpSub === 'personal' ? 'show active' : '' }}" id="tp-personal" role="tabpanel" aria-labelledby="tp-personal-tab">
            <div class="card form-card">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-user mr-2"></i>Personal Information</h5></div>
                <div class="card-body">
                    @include('partials.tenant-profile.personal-info', ['user' => $tpTenant, 'profile' => $tpProfile, 'showContact' => true, 'trackRecord' => $trackRecord ?? null]) {{-- add/update by tanmay das 22-10-26: trackRecord --}}
                </div>
            </div>
        </div>

        @if ($tpHasLandlord)
            <div class="tab-pane fade {{ $tpSub === 'previous-landlord' ? 'show active' : '' }}" id="tp-previous-landlord" role="tabpanel" aria-labelledby="tp-previous-landlord-tab">
                <div class="card form-card">
                    <div class="card-header"><h5 class="mb-0"><i class="fas fa-user-tie mr-2"></i>Previous Landlord</h5></div>
                    <div class="card-body">
                        @include('partials.tenant-profile.previous-landlord', ['profile' => $tpProfile, 'showReferenceAnswers' => true, 'showReferenceRequest' => true])
                    </div>
                </div>
            </div>
        @endif

        <div class="tab-pane fade {{ $tpSub === 'screening' ? 'show active' : '' }}" id="tp-screening" role="tabpanel" aria-labelledby="tp-screening-tab">
            <div class="card form-card">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-clipboard-check mr-2"></i>Screening</h5></div>
                <div class="card-body">
                    @include('partials.tenant-profile.screening', ['profile' => $tpProfile, 'vehicles' => $tpTenant->tenantVehicles])
                </div>
            </div>
        </div>

        <div class="tab-pane fade {{ $tpSub === 'references' ? 'show active' : '' }}" id="tp-references" role="tabpanel" aria-labelledby="tp-references-tab">
            <div class="card form-card">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-user-friends mr-2"></i>References</h5></div>
                <div class="card-body">
                    @include('partials.tenant-profile.references', ['references' => $tpTenant->tenantReferences])
                </div>
            </div>
        </div>

        <div class="tab-pane fade {{ $tpSub === 'documents' ? 'show active' : '' }}" id="tp-documents" role="tabpanel" aria-labelledby="tp-documents-tab">
            <div class="card form-card">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-folder-open mr-2"></i>Basic Documents</h5></div>
                <div class="card-body">
                    @include('partials.tenant-profile.documents', ['documents' => $tpTenant->tenantDocuments()->get()])
                </div>
            </div>
        </div>

        <div class="tab-pane fade {{ $tpSub === 'credit' ? 'show active' : '' }}" id="tp-credit" role="tabpanel" aria-labelledby="tp-credit-tab">
            <div class="card form-card">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-tachometer-alt mr-2"></i>Credit Score</h5></div>
                <div class="card-body">
                    @include('partials.tenant-profile.credit-score', ['user' => $tpTenant, 'profile' => $tpProfile])
                </div>
            </div>
        </div>

        {{-- Background Check --}}
        @php
            $bg = $backgroundCheck;
            [$bgBadge, $bgText] = ['checked' => ['success', 'Completed'], 'pending' => ['warning', 'In progress']][$bg['status']] ?? ['light', 'Not requested'];
            $bgPay = $bg['paidPayment'] ?? $bg['latestPayment'];
            $bgDone = $bg['status'] === 'checked' && $bg['paidPayment'];
        @endphp
        {{-- add/update by tanmay das 24-10-26: complaints against this tenant (shared with the landlord page); popups are
             included by admin/applications/show outside the tab panes --}}
        @if ($tpHasComplaints)
            <div class="tab-pane fade {{ $tpSub === 'complaints' ? 'show active' : '' }}" id="tp-complaints" role="tabpanel" aria-labelledby="tp-complaints-tab">
                @include('partials.tenant-profile.complaints', ['tenantComplaints' => $tenantComplaints])
            </div>
        @endif

        <div class="tab-pane fade {{ $tpSub === 'background' ? 'show active' : '' }}" id="tp-background" role="tabpanel" aria-labelledby="tp-background-tab">
            <div class="card form-card">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-user-shield mr-2"></i>Background Check</h5></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-kv mb-3">
                            <tbody>
                                <tr><th>Status</th><td><span class="badge badge-{{ $bgBadge }}">{{ $bgText }}</span></td></tr>
                                <tr><th>Payment</th><td>
                                    @if ($bgPay)
                                        <span class="badge badge-{{ $bgPay->status === 'succeeded' ? 'success' : 'light' }}">{{ ucfirst($bgPay->status) }}</span>
                                        @if ($bgPay->status === 'succeeded')<span class="text-muted small ml-1">{{ optional($bgPay->paid_at)->format('d M Y') }}</span>@endif
                                    @else
                                        <span class="text-muted">Not paid</span>
                                    @endif
                                </td></tr>
                                @if ($bgDone)
                                    <tr><th>Result Note</th><td style="white-space: pre-line;">{{ $bg['note'] ?: '—' }}</td></tr>
                                    <tr><th>Report Link</th><td>
                                        @if ($bg['url'])<a href="{{ $bg['url'] }}" target="_blank" rel="noopener noreferrer">Open report <i class="fas fa-external-link-alt small"></i></a>
                                        @else<span class="text-muted">—</span>@endif
                                    </td></tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    @if ($bgDone)
                        <h6 class="mb-2">Report Documents</h6>
                        @if ($bg['documents']->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table table-striped table-hover align-middle mb-0">
                                    <thead><tr><th style="width: 80px;">Sl. No.</th><th>Document</th><th class="text-center" style="width: 140px;">File</th></tr></thead>
                                    <tbody>
                                        @foreach ($bg['documents'] as $doc)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td><i class="fas {{ $doc->file_type === 'pdf' ? 'fa-file-pdf text-danger' : 'fa-file-image text-info' }} mr-1"></i> {{ $doc->original_name }}</td>
                                                <td class="text-center">@if ($doc->file_exists)<a href="{{ $doc->url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-info"
                                                       aria-label="View {{ $doc->original_name }} (opens in a new tab)"><i class="fas fa-eye mr-1"></i> View</a>@else<span class="text-muted small">File not available</span>@endif</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted mb-0">No report documents were attached.</p>
                        @endif
                    @elseif ($bg['status'] === 'pending')
                        <p class="text-muted mb-0">Payment received — the background check is being carried out. Results will appear here once it is completed.</p>
                    @elseif (!$bg['status'])
                        <p class="text-muted mb-0">The landlord has not requested a background check for this tenant.</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Income Verification --}}
        @php
            $iv = $incomeVerification;
            [$ivBadge, $ivText] = [
                'verified' => ['success', 'Verified'], 'email_sent' => ['warning', 'Request sent to tenant'], 'in_progress' => ['warning', 'In progress'],
                'pending' => ['light', 'Pending'], 'failed' => ['danger', 'Failed'], 'expired' => ['secondary', 'Expired'], 'cancelled' => ['secondary', 'Cancelled'],
            ][$iv['status']] ?? ['light', 'Not requested'];
            $ivReport = $iv['report'];
        @endphp
        <div class="tab-pane fade {{ $tpSub === 'income' ? 'show active' : '' }}" id="tp-income" role="tabpanel" aria-labelledby="tp-income-tab">
            <div class="card form-card">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-money-bill-wave mr-2"></i>Income Verification</h5></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-kv mb-3">
                            <tbody>
                                {{-- add/update by tanmay das 04-12-26: the tenant verified their income themselves --}}
                                @if (!empty($iv['selfVerifiedAt']))
                                <tr><th>Verified by Tenant</th><td>
                                    <span class="badge badge-success"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i>Income verified by the tenant</span>
                                    <span class="text-muted small ml-1">{{ $iv['selfVerifiedAt']->format('d M Y') }}</span>
                                </td></tr>
                                @endif
                                <tr><th>Status</th><td>
                                    <span class="badge badge-{{ $ivBadge }}">{{ $ivText }}</span>
                                    @if ($iv['latest']?->verified_at)<span class="text-muted small ml-1">{{ $iv['latest']->verified_at->format('d M Y') }}</span>
                                    @elseif ($iv['latest']?->email_sent_at)<span class="text-muted small ml-1">sent {{ $iv['latest']->email_sent_at->format('d M Y') }}</span>@endif
                                </td></tr>
                                <tr><th>Payment</th><td>
                                    @if ($iv['paidPayment'])
                                        <span class="badge badge-success">Succeeded</span>
                                        <span class="text-muted small ml-1">{{ optional($iv['paidPayment']->paid_at)->format('d M Y') }}</span>
                                    @else
                                        <span class="text-muted">Not paid</span>
                                    @endif
                                </td></tr>
                                @if ($ivReport)
                                    <tr><th>Account Holder</th><td>{{ $ivReport['account_holder'] ?: '—' }}</td></tr>
                                    <tr><th>Account Type</th><td>{{ $ivReport['account_type'] ?: '—' }}</td></tr>
                                    <tr><th>Verified Monthly Income</th><td><strong>${{ number_format($ivReport['monthly_income'], 2) }}</strong>
                                        @if ($ivReport['gross_income'] > 0)<span class="text-muted small ml-1">(est. gross ${{ number_format($ivReport['gross_income'], 2) }})</span>@endif</td></tr>
                                    <tr><th>Declared Bi-Weekly Income</th><td>{{ $application->bi_weekly !== null ? '$' . number_format($application->bi_weekly, 2) : '—' }}
                                        <span class="text-muted small ml-1">(from the application)</span></td></tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    @if ($ivReport)
                        <h6 class="mb-2">Income Sources</h6>
                        @if (!empty($ivReport['schedules']))
                            <div class="table-responsive">
                                <table class="table table-striped table-hover align-middle mb-0">
                                    <thead><tr><th style="width: 80px;">Sl. No.</th><th>Source</th><th>Type</th><th>Frequency</th><th class="text-right">Monthly</th><th class="text-center">Score</th></tr></thead>
                                    <tbody>
                                        @foreach ($ivReport['schedules'] as $sch)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $sch['source'] ?: '—' }}</td>
                                                <td>{{ $sch['type'] ?: '—' }}</td>
                                                <td>{{ $sch['frequency'] ?: '—' }}</td>
                                                <td class="text-right">{{ $sch['monthly'] !== null ? '$' . number_format($sch['monthly'], 2) : '—' }}</td>
                                                <td class="text-center">{{ $sch['score'] ?? '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted mb-0">No recurring income was detected in the verified account.</p>
                        @endif
                    @elseif ($iv['status'] === 'verified')
                        <p class="text-muted mb-0">The tenant has completed verification; the landlord has not paid for the report yet, so the income details aren't available.</p>
                    @elseif ($iv['status'])
                        <p class="text-muted mb-0">Income details will appear here once the tenant completes verification and the landlord pays for the report.</p>
                    @else
                        <p class="text-muted mb-0">The landlord has not requested income verification for this tenant.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@else
    <div class="card form-card"><div class="card-body text-muted">This tenant's account is no longer available.</div></div>
@endif
