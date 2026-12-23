@extends('layouts.admin')
@section('title', 'Admin Dashboard')

@push('styles')
    <style>
        .bgfee-card {
            border-radius: 14px;
            overflow: hidden;
        }

        .bgfee-head {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 60%, #9333ea 100%);
            color: #fff;
            padding: .85rem 1rem;
        }

        .bgfee-icon {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.18);
            color: #fff;
            font-size: 14px;
        }

        .bgfee-edit {
            border-color: rgba(255, 255, 255, 0.6) !important;
            color: #fff !important;
        }

        .bgfee-edit:hover {
            background: rgba(255, 255, 255, 0.12) !important;
        }

        .bgfee-body {
            background: #fff;
        }

        .bgfee-amount {
            font-weight: 800;
            line-height: 1;
            letter-spacing: -0.02em;
            font-size: 2rem;
            color: #111827;
        }

        .bgfee-amount .currency {
            font-size: 1rem;
            font-weight: 700;
            margin-right: .25rem;
            color: #6b7280;
        }

        .bgfee-cents {
            background: #eef2ff;
            color: #4338ca;
            font-weight: 600;
            padding: .5rem .75rem;
        }

        /* Dark mode safety (AdminLTE dark) */
        body.dark-mode .bgfee-body {
            background: #111827;
        }

        body.dark-mode .bgfee-amount {
            color: #f9fafb;
        }

        body.dark-mode .bgfee-amount .currency {
            color: #9ca3af;
        }

        body.dark-mode .bgfee-cents {
            background: rgba(99, 102, 241, 0.15);
            color: #c7d2fe;
        }

        /* Tight containers on small screens */
        @media (max-width: 420px) {
            .bgfee-amount {
                font-size: 1.6rem;
            }
        }

        /* Complaint card styles */
        .complaint-card {
            border-radius: 12px;
            padding: 1.1rem;
            position: relative;
            overflow: hidden;
            min-height: 140px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
            transition: transform .12s ease, box-shadow .12s ease;
        }

        .complaint-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.09);
        }

        /* Decorative icon in top-right */
        .complaint-card .card-deco {
            position: absolute;
            top: 12px;
            right: 16px;
            font-size: 54px;
            opacity: 0.12;
            pointer-events: none;
        }

        /* Count */
        .complaint-card .count {
            font-size: 2.25rem;
            font-weight: 800;
            line-height: 1;
            color: #1f2937;
            /* neutral dark */
        }

        /* Label */
        .complaint-card .label {
            color: #6b7280;
            margin-top: 6px;
            font-weight: 600;
        }

        /* Action button (pill) */
        .complaint-card .complaint-btn {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            padding: .5rem .9rem;
            border-radius: 999px;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 6px 14px rgba(16, 24, 40, 0.06);
            transition: transform .12s ease, box-shadow .12s ease, background-color .12s ease;
        }

        /* variant colors */
        .complaint-card.tenant {
            background: linear-gradient(180deg, #FEF3C7 0%, #FDE68A 100%);
            color: #1f2937;
        }

        .complaint-card.landlord {
            background: linear-gradient(180deg, #FEE2E2 0%, #FECACA 100%);
            color: #3b0b0b;
        }

        /* button colors */
        .complaint-card .complaint-btn.primary {
            background: #0ea5e9;
            color: #fff;
            border: 0;
        }

        .complaint-card .complaint-btn.ghost {
            background: rgba(255, 255, 255, 0.9);
            color: #111827;
            border: 1px solid rgba(0, 0, 0, 0.06);
        }

        .complaint-card .complaint-btn:hover {
            transform: translateY(-2px);
        }

        /* smaller screens: stack */
        @media (max-width: 575px) {
            .complaint-card {
                min-height: 130px;
                padding: .9rem;
            }

            .complaint-card .card-deco {
                font-size: 46px;
                top: 8px;
                right: 10px;
            }

            .complaint-card .count {
                font-size: 1.75rem;
            }
        }

        @include('partials.stat-pill-styles') {{-- add/update by tanmay das 05-11-26: shared with the landlord dashboard --}}
    </style>
@endpush

@section('content')
    <div class="container-fluid">

        <div class="row mt-3">
            <div class="col-md-3">
                <a href="{{ route('admin.payments.index') }}">
                    <div class="small-box" style="background:#93C5FD;color:#1E3A8A">
                        <div class="inner">
                            <h3>{{ number_format($paymentsTotal, 2) }}</h3>
                            <!--       <p class="mb-0">Payments: {{ $currency }}</p> -->
                            <p>Financial Year: {{ $year }}</p>
                        </div>
                        <div class="icon"><i class="fas fa-dollar-sign"></i></div>
                    </div>
                </a>
            </div>

            <div class="col-md-3">
                <div class="small-box" style="background:#6EE7B7;color:#065F46">
                    <div class="inner">
                        <h3>{{ number_format($totalClicks) }}</h3>
                        <p>Total Clicks</p>
                    </div>
                    <div class="icon"><i class="fas fa-mouse-pointer"></i></div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="small-box" style="background:#C4B5FD;color:#4338CA">
                    <div class="inner">
                        <h3>{{ number_format($tenantCount) }}</h3>
                        <p>Tenants</p>
                    </div>
                    <div class="icon"><i class="fas fa-user-friends"></i></div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="small-box" style="background:#FCD34D;color:#92400E">
                    <div class="inner">
                        <h3>{{ number_format($landlordCount) }}</h3>
                        <p>Landlords</p>
                    </div>
                    <div class="icon"><i class="fas fa-user-tie"></i></div>
                </div>
            </div>
        </div>

        {{-- Landlord Dashboard--}}
        <h5 class="font-weight-bold text-uppercase mt-2 mb-3">Admin &ndash; Landlord Dashboard</h5>
        <div class="row">
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                {{-- add/update by tanmay das 30-11-26: landlord profiles submitted and waiting for admin approval
                     (same count as the Pending tab of admin/landlord-profiles it links to) --}}
                <a href="{{ route('admin.landlord.profiles.index', ['tab' => 'pending']) }}" class="stat-pill stat-pill-purple">
                    <div class="stat-pill-count"><span class="{{ $pendingLandlordProfiles > 0 ? 'stat-pill-alert' : '' }}">{{ number_format($pendingLandlordProfiles) }}</span></div>
                    <div class="stat-pill-label">Landlord Profile Approval Pending</div>
                </a>
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                {{-- add/update by tanmay das 02-12-26: approved landlords whose KYC is not approved yet --}}
                <a href="{{ route('admin.landlord.profiles.index', ['tab' => 'approved']) }}" class="stat-pill stat-pill-purple">
                    <div class="stat-pill-count"><span class="{{ $landlordKycPending > 0 ? 'stat-pill-alert' : '' }}">{{ number_format($landlordKycPending) }}</span></div>
                    <div class="stat-pill-label">Landlord KYC Pending</div>
                </a>
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                {{-- add/update by tanmay das 27-10-26: new landlord properties waiting for admin approval --}}
                <a href="{{ route('admin.properties.index', ['status' => 'pending']) }}" class="stat-pill stat-pill-purple">
                    <div class="stat-pill-count"><span class="{{ $pendingProperties > 0 ? 'stat-pill-alert' : '' }}">{{ number_format($pendingProperties) }}</span></div>
                    <div class="stat-pill-label">Property Approval &ndash; Pending</div>
                </a>
            </div>

            {{-- add/update by tanmay das 27-10-26: Background / Income Verification pending cards removed from the
                 landlord section (the same counts stay in the tenant section). Change false -> true to restore. --}}
            @if (false)
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.background.pending.index') }}" class="stat-pill stat-pill-purple">
                    {{-- add/update by tanmay das 14-10-26: number goes red while anything is still pending --}}
                    <div class="stat-pill-count"><span class="{{ $tenantStats['backgroundCheckApprovalPending'] > 0 ? 'stat-pill-alert' : '' }}">{{ number_format($tenantStats['backgroundCheckApprovalPending']) }}</span></div>
                    <div class="stat-pill-label">Background &ndash; Pending</div>
                </a>
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                {{-- add/update by tanmay das 14-10-26: requests not yet verified/failed/expired/cancelled --}}
                <a href="{{ route('admin.income_verifications.index') }}" class="stat-pill stat-pill-purple">
                    {{-- add/update by tanmay das 14-10-26: number goes red while anything is still pending --}}
                    <div class="stat-pill-count"><span class="{{ $tenantStats['incomeVerificationPending'] > 0 ? 'stat-pill-alert' : '' }}">{{ number_format($tenantStats['incomeVerificationPending']) }}</span></div>
                    <div class="stat-pill-label">Income Verification &ndash; Pending</div>
                </a>
            </div>
            @endif

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.users.index', ['role' => 'landlord']) }}" class="stat-pill stat-pill-purple">
                    <div class="stat-pill-count">{{ number_format($platformStats['activeLandlords']) }}</div>
                    <div class="stat-pill-label">Active Landlords {{ $year }}</div>
                </a>
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.properties.index') }}" class="stat-pill stat-pill-purple">
                    <div class="stat-pill-count">{{ number_format($platformStats['propertiesListed']) }}</div>
                    <div class="stat-pill-label">Properties Listed {{ $year }}</div>
                </a>
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.properties.index') }}" class="stat-pill stat-pill-purple">
                    <div class="stat-pill-count">{{ number_format($platformStats['landlordsWithMultipleProperties']) }}
                    </div>
                    <div class="stat-pill-label">Landlord with more than 1 properties {{ $year }}</div>
                </a>
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.users.index', ['role' => 'landlord']) }}" class="stat-pill stat-pill-purple">
                    <div class="stat-pill-count">{{ number_format($platformStats['landlordRatingPending']) }}</div>
                    <div class="stat-pill-label">Landlord Rating Pending {{ $year }}</div>
                </a>
            </div>
        </div>

        {{-- add/update by tanmay das 03-08-26: tenant overview pills --}}
        <h5 class="font-weight-bold text-uppercase mt-2 mb-3">Admin &ndash; Tenant Dashboard</h5>
        <div class="row">

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                {{-- add/update by tanmay das 27-10-26: tenant profiles submitted and waiting for admin approval
                     (tenant_profiles.status = Pending, the same count as the Pending tab it links to) --}}
                <a href="{{ route('admin.tenant.applications.index', ['tab' => 'pending']) }}" class="stat-pill stat-pill-yellow">
                    <div class="stat-pill-count"><span class="{{ $pendingTenantProfiles > 0 ? 'stat-pill-alert' : '' }}">{{ number_format($pendingTenantProfiles) }}</span></div>
                    <div class="stat-pill-label">Tenant Profile Approval Pending</div>
                </a>
            </div>

             <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.background.pending.index') }}" class="stat-pill stat-pill-yellow">
                    {{-- add/update by tanmay das 14-10-26: number goes red while anything is still pending --}}
                    <div class="stat-pill-count"><span class="{{ $tenantStats['backgroundCheckApprovalPending'] > 0 ? 'stat-pill-alert' : '' }}">{{ number_format($tenantStats['backgroundCheckApprovalPending']) }}</span></div>
                    <div class="stat-pill-label">Background Check Approval Pending</div>
                </a>
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.income_verifications.index') }}" class="stat-pill stat-pill-yellow">
                    {{-- add/update by tanmay das 14-10-26: number goes red while anything is still pending --}}
                    <div class="stat-pill-count"><span class="{{ $tenantStats['incomeVerificationPending'] > 0 ? 'stat-pill-alert' : '' }}">{{ number_format($tenantStats['incomeVerificationPending']) }}</span></div>
                    <div class="stat-pill-label">Income Verification Pending</div>
                </a>
            </div>

            {{-- add/update by tanmay das 11-12-26: paid Canadian Criminal Record Checks not finished yet, per level --}}
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.criminal_record_checks.index', ['filter' => 'pending', 'level' => 'basic']) }}" class="stat-pill stat-pill-yellow">
                    <div class="stat-pill-count"><span class="{{ $tenantStats['crcBasicPending'] > 0 ? 'stat-pill-alert' : '' }}">{{ number_format($tenantStats['crcBasicPending']) }}</span></div>
                    <div class="stat-pill-label">Basic Criminal Check Pending</div>
                </a>
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.criminal_record_checks.index', ['filter' => 'pending', 'level' => 'enhanced']) }}" class="stat-pill stat-pill-yellow">
                    <div class="stat-pill-count"><span class="{{ $tenantStats['crcEnhancedPending'] > 0 ? 'stat-pill-alert' : '' }}">{{ number_format($tenantStats['crcEnhancedPending']) }}</span></div>
                    <div class="stat-pill-label">Enhanced Criminal Check Pending</div>
                </a>
            </div>

            {{-- add/update by tanmay das 22-12-26: rent payment reports -- unpaid, and paid but waiting for the admin update --}}
            @if(\App\Support\AdminAccess::can('admin.rent_payment_reports.index'))
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.rent_payment_reports.index', ['filter' => 'payment_pending']) }}" class="stat-pill stat-pill-yellow">
                    <div class="stat-pill-count"><span class="{{ ($tenantStats['rprPaymentPending'] ?? 0) > 0 ? 'stat-pill-alert' : '' }}">{{ number_format($tenantStats['rprPaymentPending'] ?? 0) }}</span></div>
                    <div class="stat-pill-label">Rent Reports &ndash; Payment Pending</div>
                </a>
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.rent_payment_reports.index', ['filter' => ($tenantStats['rprOverdue'] ?? 0) > 0 ? 'overdue' : 'awaiting_admin']) }}" class="stat-pill stat-pill-yellow"
                   title="{{ number_format($tenantStats['rprOverdue'] ?? 0) }} overdue (past 72 hours)">
                    <div class="stat-pill-count"><span class="{{ ($tenantStats['rprAwaitingAdmin'] ?? 0) > 0 ? 'stat-pill-alert' : '' }}">{{ number_format($tenantStats['rprAwaitingAdmin'] ?? 0) }}</span></div>
                    <div class="stat-pill-label">Rent Reports &ndash; Awaiting Admin Update@if(($tenantStats['rprOverdue'] ?? 0) > 0) ({{ $tenantStats['rprOverdue'] }} overdue)@endif</div>
                </a>
            </div>
            @endif

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.kyc_reviews.index') }}" class="stat-pill stat-pill-yellow">
                    {{-- add/update by tanmay das 14-10-26: number goes red while anything is still pending --}}
                    <div class="stat-pill-count"><span class="{{ $tenantStats['tenantKycPending'] > 0 ? 'stat-pill-alert' : '' }}">{{ number_format($tenantStats['tenantKycPending']) }}</span></div>
                    <div class="stat-pill-label">Tenant KYC Pending</div>
                </a>
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.users.index', ['role' => 'tenant']) }}" class="stat-pill stat-pill-yellow">
                    <div class="stat-pill-count">{{ number_format($tenantStats['registeredTenants']) }}</div>
                    <div class="stat-pill-label">Registered Tenants {{ $year }}</div>
                </a>
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.users.index', ['role' => 'tenant']) }}" class="stat-pill stat-pill-yellow">
                    <div class="stat-pill-count">{{ number_format($tenantStats['tenantsMovedIn']) }}</div>
                    <div class="stat-pill-label">Tenants Moved In {{ $year }}</div>
                </a>
            </div>





            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.users.index', ['role' => 'tenant']) }}" class="stat-pill stat-pill-yellow">
                    <div class="stat-pill-count">{{ number_format($tenantStats['tenantRatingPending']) }}</div>
                    <div class="stat-pill-label">Tenant Rating Pending {{ $year }}</div>
                </a>
            </div>
        </div>

        {{-- add/update by tanmay das 03-08-26: top-level admin overview tiles -- olive pill style --}}
        <h5 class="font-weight-bold text-uppercase mt-2 mb-3">Admin &ndash; Dashboard</h5>
        {{-- add/update by tanmay das 19-10-26: "needs action" cards first; admin-overview-row gives every card here one height --}}
        <div class="row admin-overview-row">
            {{-- add/update by tanmay das 19-10-26: same logic as "Background Check Approval Pending" (olive like the rest of this row): the big
                 number is what still waits for the admin (pending complaints), red while above 0; the year's total
                 moved to the small line. Opens the list filtered to pending. --}}
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.complaints.landlord.index', ['status' => 'pending']) }}" class="stat-pill stat-pill-olive">
                    <div class="stat-pill-count"><span class="{{ $adminOverviewStats['pendingComplaintsLandlords'] > 0 ? 'stat-pill-alert' : '' }}">{{ number_format($adminOverviewStats['pendingComplaintsLandlords']) }}</span></div>
                    <div class="stat-pill-label">Complaints against Landlords Pending</div>
                    <div class="stat-pill-sub">of {{ number_format($adminOverviewStats['totalComplaintsLandlords']) }} filed in {{ $year }}</div>
                </a>
            </div>

            {{-- add/update by tanmay das 19-10-26: same as the landlord-complaints card above --}}
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.complaints.tenant.index', ['status' => 'pending']) }}" class="stat-pill stat-pill-olive">
                    <div class="stat-pill-count"><span class="{{ $adminOverviewStats['pendingComplaintsTenants'] > 0 ? 'stat-pill-alert' : '' }}">{{ number_format($adminOverviewStats['pendingComplaintsTenants']) }}</span></div>
                    <div class="stat-pill-label">Complaints against Tenants Pending</div>
                    <div class="stat-pill-sub">of {{ number_format($adminOverviewStats['totalComplaintsTenants']) }} filed in {{ $year }}</div>
                </a>
            </div>

            {{-- add/update by tanmay das 19-10-26: open support tickets, same card + logic (red while above 0). Same
                 count as the navbar's "Open Tickets"; opens the ticket list filtered to open. --}}
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.tickets.index', ['status' => 'open']) }}" class="stat-pill stat-pill-olive">
                    <div class="stat-pill-count"><span class="{{ $adminOverviewStats['openTickets'] > 0 ? 'stat-pill-alert' : '' }}">{{ number_format($adminOverviewStats['openTickets']) }}</span></div>
                    <div class="stat-pill-label">Support Tickets Open</div>
                    <div class="stat-pill-sub">of {{ number_format($adminOverviewStats['totalTicketsThisYear']) }} raised in {{ $year }}</div>
                </a>
            </div>

            {{-- add/update by tanmay das 19-10-26: the "total" cards use the same layout as the pending cards above --
                 big number, label, small line -- instead of a sentence with the number inline --}}
            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.payments.index') }}" class="stat-pill stat-pill-olive">
                    <div class="stat-pill-count">${{ number_format($adminOverviewStats['totalBackgroundCheck'], 2) }}</div>
                    <div class="stat-pill-label">Total Background Check</div>
                    <div class="stat-pill-sub">paid in {{ $year }}</div>
                </a>
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.income_verifications.index') }}" class="stat-pill stat-pill-olive">
                    <div class="stat-pill-count">${{ number_format($adminOverviewStats['totalIncomeVerify'], 2) }}</div>
                    <div class="stat-pill-label">Total Income Verify</div>
                    <div class="stat-pill-sub">paid in {{ $year }}</div>
                </a>
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.properties.index') }}" class="stat-pill stat-pill-olive">
                    <div class="stat-pill-count">{{ number_format($totalClicks) }}</div>
                    <div class="stat-pill-label">Total Clicks</div>
                    <div class="stat-pill-sub">property views, all time</div>
                </a>
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.users.index') }}" class="stat-pill stat-pill-olive">
                    <div class="stat-pill-count">{{ number_format($adminOverviewStats['totalUsers']) }}</div>
                    <div class="stat-pill-label">Total Users</div>
                    <div class="stat-pill-sub">active accounts</div>
                </a>
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.users.index') }}" class="stat-pill stat-pill-olive">
                    <div class="stat-pill-count">{{ number_format($adminOverviewStats['totalUsersThisYear']) }}</div>
                    <div class="stat-pill-label">Total Users This Year</div>
                    <div class="stat-pill-sub">joined in {{ $year }}</div>
                </a>
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                <a href="{{ route('admin.sponsors.index') }}" class="stat-pill stat-pill-olive">
                    <div class="stat-pill-count">{{ number_format($adminOverviewStats['totalSponsors']) }}</div>
                    <div class="stat-pill-label">Total Sponsors</div>
                    <div class="stat-pill-sub">active, added in {{ $year }}</div>
                </a>
            </div>

        </div>



        <div class="row">
            <div class="col-lg-8">
                <div class="card card-outline card-info">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-bar mr-2"></i>Payments by Month
                            ({{ $year }})</h3>
                    </div>
                    <div class="card-body">
                        <div style="height:340px"><canvas id="paymentsBarChart"></canvas></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-outline card-indigo">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-pie mr-2"></i>User Mix</h3>
                    </div>
                    <div class="card-body text-center">
                        <div style="height:260px"><canvas id="userMixDonut"></canvas></div>
                        <div class="mt-3">
                            <p class="mb-1"><strong>Tenants:</strong> {{ $mix['tenants'] }}%</p>
                            <p class="mb-0"><strong>Landlords:</strong> {{ $mix['landlords'] }}%</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <div class="card card-outline card-primary h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0">
                            <i class="fas fa-bullhorn mr-2"></i>Ad Banner (Preview)
                        </h3>

                        {{-- Add New button aligned to extreme right --}}
                        <div class="ml-auto">
                            <a href="{{ route('admin.banners.create') }}" class="btn btn-sm btn-primary">
                                <i class="fas fa-plus mr-1"></i> Add New
                            </a>
                        </div>
                    </div>

                    <div class="card-body d-flex align-items-center justify-content-center" style="min-height:220px;">
                        @if ($banners->count() > 0)
                            <div id="bannerCarousel" class="carousel slide w-100" data-ride="carousel"
                                data-interval="4000">
                                {{-- Indicators --}}
                                <ol class="carousel-indicators">
                                    @foreach ($banners as $idx => $b)
                                        <li data-target="#bannerCarousel" data-slide-to="{{ $idx }}"
                                            class="{{ $idx === 0 ? 'active' : '' }}"></li>
                                    @endforeach
                                </ol>

                                {{-- Slides --}}
                                <div class="carousel-inner rounded shadow-sm">
                                    @foreach ($banners as $idx => $b)
                                        @php
                                            $src = asset('public/' . $b->image_path);
                                            $alt = $b->title ?? 'Banner #' . ($idx + 1);
                                        @endphp
                                        <div class="carousel-item {{ $idx === 0 ? 'active' : '' }}">
                                            <img src="{{ $src }}" alt="{{ $alt }}"
                                                class="d-block w-100" style="max-height:360px; object-fit:cover;">
                                            <!--  @if (!empty($b->title) || !empty($b->subtitle))
    <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded p-2">
                            @if (!empty($b->title))
    <h5 class="mb-1">{{ $b->title }}</h5>
    @endif
                            @if (!empty($b->subtitle))
    <p class="mb-0">{{ $b->subtitle }}</p>
    @endif
                          </div>
    @endif -->
                                        </div>
                                    @endforeach
                                </div>

                                {{-- Controls --}}
                                <a class="carousel-control-prev" href="#bannerCarousel" role="button"
                                    data-slide="prev">
                                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                    <span class="sr-only">Previous</span>
                                </a>
                                <a class="carousel-control-next" href="#bannerCarousel" role="button"
                                    data-slide="next">
                                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                    <span class="sr-only">Next</span>
                                </a>
                            </div>
                        @else
                            <div class="text-center">
                                <p class="text-muted mb-3">No banners uploaded yet.</p>
                                <a href="{{ route('admin.banners.create') }}" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-plus mr-1"></i> Add New
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-outline card-dark mt-3">
                    <div class="card-header d-flex align-items-center">
                        <h3 class="card-title mb-0">
                            <!-- <i class="fas fa-user-check mr-2"></i>  -->Tenant Background <br /> Check Fee
                        </h3>
                        <a href="{{ route('admin.settings.edit', ['tab' => 'stripe']) }}"
                            class="btn btn-sm btn-outline-primary ml-auto">
                            <i class="fas fa-edit mr-1"></i> Edit Fee
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-muted small">Current fee (in cents)</div>
                                <div class="h4 mb-0">{{ number_format($bgCheckCents) }}&nbsp;cents</div>
                            </div>
                            <div class="text-right">
                                <div class="text-muted small">Approx.</div>
                                <div class="h5 mb-0">{{ $stripeCurrency }} {{ number_format($bgCheckAmount, 2) }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card card-outline card-secondary">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-clipboard-check mr-2"></i>Pending Approvals</h3>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <span>Tenant Profiles</span>
                            <span class="badge badge-warning">{{ $pendingTenantProfiles }}</span>
                        </div>
                        <div class="progress progress-xs mt-2 mb-3">
                            <div class="progress-bar bg-warning"
                                style="width: {{ min(100, $pendingTenantProfiles * 5) }}%"></div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>Properties</span>
                            <span class="badge badge-info">{{ $pendingProperties }}</span>
                        </div>
                        <div class="progress progress-xs mt-2">
                            <div class="progress-bar bg-info" style="width: {{ min(100, $pendingProperties * 5) }}%">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Pending Complaints Row (updated visuals) --}}
        <div class="row mt-2">

            <div class="col-md-6 mb-3">
                <div class="complaint-card landlord">
                    <div>
                        <div class="count">{{ number_format($pendingLandlordComplaints) }}</div>
                        <div class="label">Pending Landlord Complaints</div>
                    </div>

                    <div class="d-flex align-items-end justify-content-between mt-3">
                        <a href="{{ route('admin.complaints.landlord.index') }}" class="complaint-btn ghost">
                            <span>Manage Landlord Complaints</span>
                            <i class="fas fa-arrow-right"></i>
                        </a>

                        <div class="card-deco">
                            <i class="fas fa-gavel"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 mb-3">
                <div class="complaint-card tenant">
                    <div>
                        <div class="count">{{ number_format($pendingTenantComplaints) }}</div>
                        <div class="label">Pending Tenant Complaints</div>
                    </div>

                    <div class="d-flex align-items-end justify-content-between mt-3">
                        <a href="{{ route('admin.complaints.tenant.index') }}" class="complaint-btn ghost">
                            <span>Manage Tenant Complaints</span>
                            <i class="fas fa-arrow-right"></i>
                        </a>

                        <div class="card-deco">
                            <i class="fas fa-comments"></i>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            const pastel12 = ['#93C5FD', '#6EE7B7', '#C4B5FD', '#FCD34D', '#F9A8D4', '#E5E7EB', '#A5F3FC',
                '#FCA5A5', '#DDD6FE', '#FDBA74', '#86EFAC', '#BFDBFE'
            ];

            // Payments Bar (server data)
            new Chart(document.getElementById('paymentsBarChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov',
                        'Dec'
                    ],
                    datasets: [{
                        label: '{{ $currency }} (in units)',
                        data: @json($monthlyTotals),
                        backgroundColor: pastel12,
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });

            // User Mix Donut
            new Chart(document.getElementById('userMixDonut').getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['Tenants', 'Landlords'],
                    datasets: [{
                        data: [{{ $mix['tenants'] }}, {{ $mix['landlords'] }}],
                        backgroundColor: ['#93C5FD', '#C4B5FD'],
                        hoverBackgroundColor: ['#60A5FA', '#A78BFA']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '60%',
                    plugins: {
                        legend: {
                            display: true,
                            position: 'bottom'
                        }
                    }
                }
            });
        });
    </script>
@endpush
