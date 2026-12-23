<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // add/update by tanmay das 03-08-26: dashboard counts only reflect active records --
        // users.status is 'active'/'suspended'/'deleted' (separate from the deleted_at soft-delete).
        $tenantCount   = DB::table('users')->where('role', 'tenant')->where('status', 'active')->count();
        $landlordCount = DB::table('users')->where('role', 'landlord')->where('status', 'active')->count();

        $totalClicks = (int) DB::table('property_engagements')->sum('num_of_clicks');

        $year = (int) now()->year;

        $paidCents = (int) DB::table('background_check_payments')
            ->whereYear('created_at', $year)
            ->whereNotNull('paid_at')
            ->whereNull('deleted_at')
            ->sum('amount_cents');

        $createdCents = (int) DB::table('background_check_payments')
            ->whereYear('created_at', $year)
            ->whereNull('deleted_at')
            ->sum('amount_cents');

        $paymentsAmount = $paidCents > 0 ? $paidCents : $createdCents;
        $paymentsTotal  = round($paymentsAmount / 100, 2);

        $monthly = DB::table('background_check_payments')
            ->selectRaw('MONTH(created_at) as m, SUM(amount_cents)/100 as total')
            ->whereYear('created_at', $year)
            ->whereNull('deleted_at')
            ->groupBy('m')
            ->pluck('total', 'm');

        $months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        $monthlyTotals = [];
        for ($i = 1; $i <= 12; $i++) {
            $monthlyTotals[] = (float) ($monthly[$i] ?? 0);
        }

        $totalUsers = max(1, $tenantCount + $landlordCount); // avoid /0
        $mix = [
            'tenants'   => round(($tenantCount / $totalUsers) * 100),
            'landlords' => round(($landlordCount / $totalUsers) * 100),
        ];

        $pendingTenantProfiles = DB::table('tenant_profiles')->where('status', 'Pending')->count();
        // add/update by tanmay das 30-11-26: landlord profiles waiting for admin approval - same rule as the
        // Pending tab of admin/landlord-profiles (status Pending, user not deleted)
        $pendingLandlordProfiles = \App\Models\LandlordProfile::whereHas('user')->where('status', 'Pending')->count();

        // add/update by tanmay das 02-12-26: same count as the corner badge on that page's Approved tab
        $landlordKycPending = \App\Models\LandlordProfile::approvedWithoutKyc()->count();

        $pendingProperties = DB::table('properties')->where('property_status', 'pending')->count();

        // NEW: pending complaints counts
        $pendingTenantComplaints   = DB::table('tenant_complaints')->where('status', 'Pending')->count();
        $pendingLandlordComplaints = DB::table('landlord_complaints')->where('status', 'Pending')->count();

        $banners = DB::table('banners')
            ->orderBy('display_order', 'asc')
            ->get();

        $currency = strtoupper((string) (config('app.currency', 'CAD')));

        $bgCheckCents = (int) \DB::table('settings')
            ->where('key', 'BACKGROUND_CHECK_AMOUNT_CENTS')
            ->value('value') ?? 0;

        $stripeCurrency = (string) (\DB::table('settings')
            ->where('key', 'STRIPE_CURRENCY')
            ->value('value') ?? 'CAD');

        $bgCheckAmount = round($bgCheckCents / 100, 2);

        // add/update by tanmay das 03-08-26: platform-wide overview tiles (moved here from the
        // landlord dashboard, per request -- same "small-box" style as the tiles above).
        // "Listed"/"Requested" counts are for the current financial year; "Active Landlords",
        // "with >1 properties", and "Rating Pending" are current-state totals (not year-bounded).
        $platformStats = [
            'activeLandlords' => $landlordCount,
            'propertiesListed' => DB::table('properties')->whereYear('created_at', $year)->count(),
            'backgroundChecksRequested' => DB::table('background_check_payments')
                ->whereYear('created_at', $year)
                ->whereNull('deleted_at')
                ->count(),
            'incomeVerificationsRequested' => DB::table('income_verifications')
                ->whereYear('created_at', $year)
                ->whereNull('deleted_at')
                ->count(),
            // add/update by tanmay das 03-08-26: only count properties owned by an active landlord
            'landlordsWithMultipleProperties' => DB::table('properties as p')
                ->join('users as u', 'u.id', '=', 'p.user_id')
                ->where('u.status', 'active')
                ->select('p.user_id')
                ->groupBy('p.user_id')
                ->havingRaw('COUNT(*) > 1')
                ->get()
                ->count(),
            // approved tenancies the landlord hasn't rated the tenant for yet
            'landlordRatingPending' => DB::table('tenant_applications as ta')
                ->where('ta.status', 'Approved')
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('tenant_ratings as tr')
                        ->whereColumn('tr.tenant_application_id', 'ta.id');
                })
                ->count(),
        ];

        // add/update by tanmay das 03-08-26: tenant-side overview tiles, same pattern as
        // $platformStats above. "Registered"/"Moved In" are counted for the current financial
        // year; the four "...Pending" tiles are current-state moderation-queue totals (not
        // year-bounded), mirroring the exact "pending" definitions the rest of the admin panel
        // already uses (background-check pending list, KYC pending_review queue).
        $tenantStats = [
            'registeredTenants' => DB::table('users')->where('role', 'tenant')->where('status', 'active')->whereYear('created_at', $year)->count(),
            // add/update by tanmay das 03-08-26: only tenancies for a still-active tenant account
            'tenantsMovedIn' => DB::table('tenant_applications as ta')
                ->join('users as u', 'u.id', '=', 'ta.tenant_id')
                ->where('ta.status', 'Approved')
                ->where('u.status', 'active')
                ->whereYear('ta.final_move_on_date', $year)
                ->distinct('ta.tenant_id')
                ->count('ta.tenant_id'),
            // matches Admin\BackgroundCheckController::pendingList()'s definition
            'backgroundCheckApprovalPending' => DB::table('tenant_applications')
                ->where('landlord_background_check_status', 'pending')
                ->count(),
            // still in progress -- not yet verified/failed/expired/cancelled
            // add/update by tanmay das 11-12-26: paid criminal record checks not finished yet, per level
            'crcBasicPending' => \App\Models\CriminalRecordCheck::pendingForAdmin()
                ->where('level', \App\Models\CriminalRecordCheck::LEVEL_BASIC)->count(),
            'crcEnhancedPending' => \App\Models\CriminalRecordCheck::pendingForAdmin()
                ->where('level', \App\Models\CriminalRecordCheck::LEVEL_ENHANCED)->count(),
            // add/update by tanmay das 22-12-26: rent payment reports waiting for the landlord's payment / for the admin update
            'rprPaymentPending' => \App\Models\RentPaymentReport::paymentPending()->count(),
            'rprAwaitingAdmin'  => \App\Models\RentPaymentReport::awaitingAdmin()->count(),
            'rprOverdue'        => \App\Models\RentPaymentReport::overdue()->count(),
            'incomeVerificationPending' => DB::table('income_verifications')
                ->whereIn('status', ['pending', 'email_sent', 'in_progress'])
                ->whereNull('deleted_at')
                ->count(),
            // matches AdminKycReviewController's pending_review queue (Didit passed, awaiting admin)
            'tenantKycPending' => DB::table('tenant_kyc_verifications')
                ->where('status', 'pending_review')
                ->count(),
            // approved tenancies the tenant hasn't rated the landlord for yet
            'tenantRatingPending' => DB::table('tenant_applications as ta')
                ->where('ta.status', 'Approved')
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('landlord_ratings as lr')
                        ->whereColumn('lr.tenant_application_id', 'ta.id');
                })
                ->count(),
        ];

        // add/update by tanmay das 03-08-26: top-level "Admin – Dashboard" overview tiles.
        // Total Background Check reuses $paymentsTotal's paid-first-else-created logic; Total
        // Income Verify mirrors it against income_verification_payments.
        $ivPaidCents = (int) DB::table('income_verification_payments')
            ->whereYear('created_at', $year)
            ->whereNotNull('paid_at')
            ->whereNull('deleted_at')
            ->sum('amount_cents');

        $ivCreatedCents = (int) DB::table('income_verification_payments')
            ->whereYear('created_at', $year)
            ->whereNull('deleted_at')
            ->sum('amount_cents');

        $incomeVerifyTotal = round(($ivPaidCents > 0 ? $ivPaidCents : $ivCreatedCents) / 100, 2);

        $adminOverviewStats = [
            'totalBackgroundCheck' => $paymentsTotal,
            'totalIncomeVerify' => $incomeVerifyTotal,
            'totalUsers' => DB::table('users')->where('status', 'active')->count(),
            'totalUsersThisYear' => DB::table('users')->where('status', 'active')->whereYear('created_at', $year)->count(),
            'totalComplaintsLandlords' => DB::table('landlord_complaints')->whereYear('created_at', $year)->count(),
            'totalComplaintsTenants' => DB::table('tenant_complaints')->whereYear('created_at', $year)->count(),
            // add/update by tanmay das 19-10-26: what still needs the admin -- complaints awaiting review (stored
            // lowercase 'pending'; approve/reject write 'Approved'/'Rejected') and open support tickets (same
            // count as the navbar's "Open Tickets"). Not year-bounded: an old item still pending still needs action.
            'pendingComplaintsLandlords' => DB::table('landlord_complaints')->where('status', 'pending')->count(),
            'pendingComplaintsTenants'   => DB::table('tenant_complaints')->where('status', 'pending')->count(),
            'openTickets'                => DB::table('tickets')->where('status', 'open')->count(),
            'totalTicketsThisYear'       => DB::table('tickets')->whereYear('created_at', $year)->count(),
            'totalSponsors' => DB::table('sponsors')
                ->where('status', 'active')
                ->whereNull('deleted_at')
                ->whereYear('created_at', $year)
                ->count(),
        ];

        return view('admin.dashboard', [
            'tenantCount'               => $tenantCount,
            'landlordCount'             => $landlordCount,
            'totalClicks'               => $totalClicks,
            'paymentsTotal'             => $paymentsTotal,
            'monthlyTotals'             => $monthlyTotals,
            'mix'                       => $mix,
            'pendingTenantProfiles'     => $pendingTenantProfiles,
            'pendingLandlordProfiles'   => $pendingLandlordProfiles,
            'landlordKycPending'        => $landlordKycPending,
            'pendingProperties'         => $pendingProperties,
            'year'                      => $year,
            'currency'                  => $currency,
            'banners'                   => $banners,
            'bgCheckCents'              => $bgCheckCents,
            'bgCheckAmount'             => $bgCheckAmount,
            'stripeCurrency'            => strtoupper($stripeCurrency),
            // NEW:
            'pendingTenantComplaints'   => $pendingTenantComplaints,
            'pendingLandlordComplaints' => $pendingLandlordComplaints,
            // add/update by tanmay das 03-08-26
            'platformStats'             => $platformStats,
            'tenantStats'               => $tenantStats,
            'adminOverviewStats'        => $adminOverviewStats,
        ]);
    }
}
