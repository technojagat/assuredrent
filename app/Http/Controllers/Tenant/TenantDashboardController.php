<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TenantDashboardController extends Controller
{
    public function index()
    {
        $tenantId = Auth::id();

        // add/update by tanmay das 15-08-26: paginated 5-per-page (was a flat limit(10) list),
        // matching the landlord dashboard's "My Properties" card. Custom page name so the
        // paging param can't collide with any other paginated list on this dashboard.
        $applied = DB::table('tenant_applications as ta')
            ->join('properties as p', 'p.id', '=', 'ta.property_id')
            ->where('ta.tenant_id', $tenantId)
            ->orderByDesc('ta.created_at')
            ->paginate(5, [
                'p.property_title',
                // add/update by tanmay das 01-09-26 - show the property ID beside the title on the
                // dashboard's Applied Properties card, matching the tenant property list
                'p.property_identifier',
                'p.id as property_id',
                'ta.status',
                'ta.finalized_at', // add/update by tanmay das 05-11-26 - "Finalized" tag on the card
                'ta.created_at',
            ], 'applications_page')
            ->withQueryString();

        // Total applications (for badge + "View All" visibility)
        $applicationsTotal = DB::table('tenant_applications')
            ->where('tenant_id', $tenantId)
            ->count();

        // Active tenancy (most recent Approved), if any
        $activeTenancy = DB::table('tenant_applications as ta')
            ->join('properties as p', 'p.id', '=', 'ta.property_id')
            ->join('users as l', 'l.id', '=', 'p.user_id') // landlord (owner of property)
            ->where('ta.tenant_id', $tenantId)
            ->where('ta.status', 'Approved')
            // add/update by tanmay das 06-11-26: Current Landlord = the landlord of a finalized application only
            // (Approved + agreement number, the same rule as the landlord's Current Tenants), never the
            // previous landlord entered on the tenant's profile
            ->whereNotNull('ta.agreement_id')
            ->whereNull('l.deleted_at')
            ->orderByRaw('COALESCE(ta.agreement_generated_at, ta.updated_at) DESC')
            ->first([
                'l.name as landlord_name',
                'p.property_title',
                'ta.final_move_on_date',
                'ta.agreement_date',
                // add/update by tanmay das 06-11-26: for the Current Landlord card (photo, ID, link)
                'l.avatar as landlord_avatar',
                'l.landlord_id as landlord_code',
                'p.id as property_id',
                'p.property_identifier',
                'p.property_status',
                'ta.id as application_id',
            ]);
        if ($activeTenancy) {
            // avatar_url is null when there is no avatar or the file is gone from disk
            $activeTenancy->landlord_avatar_url = (new \App\Models\User)->forceFill(['avatar' => $activeTenancy->landlord_avatar])->avatar_url;
            // the property page only opens approved / rented-out properties; otherwise link to the application
            $activeTenancy->landlord_url = in_array($activeTenancy->property_status, ['approved', 'rented-out'], true)
                ? route('tenant.properties.show', $activeTenancy->property_id) . '#landlord'
                : route('tenant.applications.show', $activeTenancy->application_id);
        }

        // Fallback: profile landlord info (if no active tenancy)
        $tprof = DB::table('tenant_profiles')
            ->where('user_id', $tenantId)
            ->first([
                'current_landlord_name',
                'current_landlord_house_no',
                'current_landlord_street',
                'current_landlord_postal_code',
            ]);

        // Tenant rating (avg + count)
        $tr = DB::table('tenant_ratings')
            ->where('tenant_id', $tenantId)
            ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as cnt')
            ->first();

        $myRating     = ($tr && $tr->avg_rating) ? round($tr->avg_rating, 1) : null;
        $ratingsCount = $tr ? (int) $tr->cnt : 0;

        // Donut counts (unchanged)
        $approvedCount = DB::table('tenant_applications')
            ->where('tenant_id', $tenantId)
            ->where('status', 'Approved')
            ->count();

        $underReviewCount = DB::table('tenant_applications')
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['pending', 'under review', 'Under Review'])
            ->count();

        // add/update by tanmay das 22-08-26: open income-verification requests raised by a
        // landlord. Until now the tenant only ever learned about one from the emailed link,
        // so a missed email meant a silently stalled application. Only statuses that still
        // need the tenant to act are listed - verified/failed/cancelled/expired are not
        // actionable here, and a row whose expires_at has passed is shown without its link
        // (the daily income-verification:expire command flips the status separately).
        // add/update by tanmay das 28-10-26: requests the tenant closed from the dashboard (stored as a dismissal of
        // the same "ivreq:{id}" key the bell uses, so the bell item goes too). Hidden for the tenant only -- the
        // request itself stays open for the landlord and the emailed link still works.
        $closedIvIds = \App\Models\NotificationDismissal::where('user_id', $tenantId)
            ->where('notification_key', 'like', 'ivreq:%')
            ->pluck('notification_key')
            ->map(fn ($k) => (int) substr($k, 6))
            ->all();

        $incomeVerificationRequests = DB::table('income_verifications as iv')
            ->leftJoin('properties as p', 'p.id', '=', 'iv.property_id')
            ->leftJoin('users as l', 'l.id', '=', 'iv.landlord_id')
            ->leftJoin('tenant_applications as ta', 'ta.id', '=', 'iv.application_id')
            ->where('iv.tenant_id', $tenantId)
            ->whereNull('iv.deleted_at')
            ->whereIn('iv.status', ['pending', 'email_sent', 'in_progress'])
            ->when($closedIvIds, fn ($q) => $q->whereNotIn('iv.id', $closedIvIds)) // add/update by tanmay das 28-10-26
            ->orderByDesc('iv.id')
            ->get([
                'iv.id',
                'iv.application_id',
                'iv.status',
                'iv.iframe_url',
                'iv.email_sent_at',
                'iv.expires_at',
                'p.property_title',
                'p.property_identifier', // add/update by tanmay das 28-10-26
                'l.name as landlord_name',
                'ta.application_id as application_code',
            ]);

        // add/update by tanmay das 28-10-26: agreements the landlord sent (Finalize) that the tenant still has to
        // sign and upload. Only while this tenant is still the finalized one and not rejected -- a tenant whose
        // selection the landlord moved to someone else keeps the old file on record but must not be asked to sign.
        $agreementsToSign = DB::table('tenant_applications as ta')
            ->leftJoin('properties as p', 'p.id', '=', 'ta.property_id')
            ->leftJoin('users as l', 'l.id', '=', 'p.user_id')
            ->where('ta.tenant_id', $tenantId)
            ->whereNotNull('ta.agreement_file')
            ->whereNull('ta.signed_agreement_file')
            ->whereNotNull('ta.finalized_at')
            ->where('ta.status', '!=', 'Rejected')
            ->orderByDesc('ta.finalized_at')
            ->get([
                'ta.id',
                'ta.application_id as application_code',
                'ta.agreement_sent_at',
                'ta.finalized_at',
                'ta.agreement_sign_by',
                'ta.final_move_on_date',
                'p.property_title',
                'p.property_identifier',
                'l.name as landlord_name',
            ]);

        // add/update by tanmay das 28-10-26: after the signed copy -- (a) waiting for the landlord to issue the
        // agreement number, or (b) number issued and the move-in inspection report still to upload. Drops off once
        // the inspection report is in. Eloquent so the time-zone display accessors can be used.
        $agreementProgress = \App\Models\TenantApplication::with(['property.user', 'tenant'])
            ->where('tenant_id', $tenantId)
            ->whereNotNull('signed_agreement_file')
            ->whereNull('inspection_report_file')
            ->whereNotNull('finalized_at')
            ->where('status', '!=', 'Rejected')
            ->orderByDesc('updated_at')
            ->get();

        // add/update by tanmay das 22-12-26: rent payment reporting consent requests still waiting for this tenant's answer
        $rentReportingConsents = \App\Models\RentReportingConsent::with(['property', 'landlord', 'application'])
            ->where('tenant_id', $tenantId)
            ->where('status', \App\Models\RentReportingConsent::STATUS_PENDING)
            ->orderByDesc('requested_at')
            ->get();

        return view('tenant.dashboard', [
            'applied'            => $applied,            // paginated, 5 per page
            'applicationsTotal'  => $applicationsTotal,  // total
            'activeTenancy'      => $activeTenancy,
            'tprof'              => $tprof,
            'myRating'           => $myRating,
            'ratingsCount'       => $ratingsCount,
            'approvedCount'      => $approvedCount,
            'underReviewCount'   => $underReviewCount,
            // add/update by tanmay das 22-08-26
            'incomeVerificationRequests' => $incomeVerificationRequests,
            'agreementsToSign'   => $agreementsToSign, // add/update by tanmay das 28-10-26
            'agreementProgress'  => $agreementProgress, // add/update by tanmay das 28-10-26
            'rentReportingConsents' => $rentReportingConsents, // add/update by tanmay das 22-12-26
        ]);
    }
}
