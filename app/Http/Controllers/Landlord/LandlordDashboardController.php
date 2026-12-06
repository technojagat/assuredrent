<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LandlordDashboardController extends Controller
{
    // add/update by tanmay das 01-07-26
    public function index(Request $request)
    {
        $landlordId = Auth::id();

        // All property IDs (for Applications/Current Tenancy filters)
        $allPropertyIds = DB::table('properties')
            ->where('user_id', $landlordId)
            ->pluck('id');

        // add/update by tanmay das 03-08-26: paginated 5-per-page (was a flat limit(10) list)
        $myProperties = DB::table('properties')
            ->where('user_id', $landlordId)
            ->orderByDesc('created_at')
            ->paginate(5, ['id', 'property_identifier', 'property_title', 'property_status',
                // add/update by tanmay das 07-10-26: cover thumbnail (chosen cover first, else first image)
                DB::raw('(SELECT pi.image_path FROM property_images pi WHERE pi.property_id = properties.id ORDER BY pi.is_cover DESC, pi.id ASC LIMIT 1) AS cover_image_path'),
            ], 'properties_page')
            ->withQueryString();

        // Total count (for badge + "View All" logic)
        $propertiesTotal = DB::table('properties')
            ->where('user_id', $landlordId)
            ->count();

        // $applications = DB::table('tenant_applications as ta')
        //     ->join('users as u', 'u.id', '=', 'ta.tenant_id')
        //     ->join('properties as p', 'p.id', '=', 'ta.property_id')
        //     ->when($allPropertyIds->isNotEmpty(), function ($q) use ($allPropertyIds) {
        //         $q->whereIn('ta.property_id', $allPropertyIds);
        //     }, function ($q) {
        //         $q->whereRaw('1=0');
        //     })
        //     ->orderByDesc('ta.created_at')
        //     ->get([
        //         'ta.application_id as application_id',
        //         'ta.id as app_id',
        //         'p.property_title',
        //         'p.id as property_id',
        //         'u.name as applicant',
        //         'u.mobile',
        //         'ta.status',
        //         'ta.landlord_background_check_status',
        //         'ta.created_at',
        //     ]);
        
        // add/update by tanmay das 05-11-26: overview cards. A property counts as rented, and its tenant as a tenant,
        // by the same rule as the Rented Out tabs: an Approved application with an agreement number.
        $rentedByAgreement = DB::table('tenant_applications')
            ->whereIn('property_id', $allPropertyIds)
            ->where('status', 'Approved')
            ->whereNotNull('agreement_id')
            ->where('agreement_id', '!=', '');
        $rentedIds = DB::table('properties')
            ->where('user_id', $landlordId)
            ->where('property_status', 'rented-out')
            ->pluck('id')
            ->merge((clone $rentedByAgreement)->pluck('property_id'))
            ->unique();
        $stats = [
            'applications' => DB::table('tenant_applications')->whereIn('property_id', $allPropertyIds)->count(),
            'new'          => Auth::user()->landlordNewApplicationsCount(),
            'tenants'      => (clone $rentedByAgreement)->distinct()->count('tenant_id'),
            'properties'   => $allPropertyIds->count(),
            'available'    => DB::table('properties')->where('user_id', $landlordId)->where('property_status', 'approved')->whereNotIn('id', $rentedIds)->count(),
            'rented'       => $rentedIds->count(),
        ];

        // add/update by tanmay das 06-11-26: every current tenant, for the slider (the query is shared with the Current Tenants page)
        $currentTenancy = $this->currentTenantsQuery($landlordId)->get()->each(fn ($t) => $this->addAvatarUrl($t));

        $lr = DB::table('landlord_ratings')
            ->where('landlord_id', $landlordId)
            ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as cnt')
            ->first();

        $avgRating = ($lr && $lr->avg_rating) ? round($lr->avg_rating, 1) : null;
        $ratingsCount = $lr ? (int) $lr->cnt : 0;

        // add/update by tanmay das 06-11-26: plus the Applications Received table data
        return view('landlord.dashboard', $this->receivedData($request, 5) + [ // add/update by tanmay das 06-11-26: 5 per page on the dashboard
            'stats'            => $stats,
            'myProperties'     => $myProperties,
            'propertiesTotal'  => $propertiesTotal,
            'currentTenancy'   => $currentTenancy,
            'avgRating'        => $avgRating,
            'ratingsCount'     => $ratingsCount,
        ]);
    }

    // add/update by tanmay das 05-11-26: the Applications Received list, moved here from the dashboard
    public function applications(Request $request)
    {
        return view('landlord.applications.received', $this->receivedData($request));
    }

    // add/update by tanmay das 06-11-26: Current Tenants page (dashboard Total Tenants box and the sidebar)
    public function currentTenants(Request $request)
    {
        $tenants = $this->currentTenantsQuery(Auth::id())->paginate(15)->withQueryString();
        $tenants->getCollection()->each(fn ($t) => $this->addAvatarUrl($t));

        return view('landlord.current_tenants.index', compact('tenants'));
    }

    /**
     * add/update by tanmay das 06-11-26: the landlord's current tenants -- an Approved application with an agreement number,
     * tenant account not deleted -- newest agreement first. One row per tenant and property (the latest application):
     * two older properties hold two such applications for the same tenant.
     */
    private function currentTenantsQuery(int $landlordId)
    {
        $agreed = fn ($q) => $q->where('status', 'Approved')->whereNotNull('agreement_id')->where('agreement_id', '!=', '');

        return DB::table('tenant_applications as ta')
            ->join('users as u', 'u.id', '=', 'ta.tenant_id')
            ->join('properties as p', 'p.id', '=', 'ta.property_id')
            ->where('p.user_id', $landlordId)
            ->whereNull('u.deleted_at')
            ->whereIn('ta.id', function ($q) use ($landlordId, $agreed) {
                $q->from('tenant_applications')->selectRaw('MAX(tenant_applications.id)')
                    ->whereIn('property_id', DB::table('properties')->where('user_id', $landlordId)->select('id'))
                    ->where($agreed)
                    ->groupBy('tenant_id', 'property_id');
            })
            ->orderByDesc('ta.agreement_generated_at')
            ->orderByDesc('ta.id')
            ->select([
                'ta.id as application_id', 'ta.tenant_id', 'ta.property_id', 'ta.agreement_id', 'ta.final_move_on_date',
                'ta.agreement_date', 'ta.contact_info_requested_at',
                'u.name as tenant_name', 'u.tenant_id as tenant_code', 'u.avatar', 'u.email', 'u.mobile',
                'p.property_title', 'p.property_identifier',
            ]);
    }

    /** same rule as User::avatar_url: null when there is no photo or the file is gone */
    private function addAvatarUrl($t): void
    {
        $t->avatar_url = (new \App\Models\User)->forceFill(['avatar' => $t->avatar])->avatar_url;
    }

    // add/update by tanmay das 06-11-26: the Applications Received data, shown on the Applications page and the dashboard
    private function receivedData(Request $request, int $perPage = 10): array
    {
        $landlordId = Auth::id();

        // add/update by tanmay das 23-07-26 - search Applications Received table by application number
        $appSearch = trim((string) $request->query('app_search', ''));

        $allPropertyIds = DB::table('properties')
            ->where('user_id', $landlordId)
            ->pluck('id');

        // Updated by Shahid as on 05-07-2026
        // add/update by tanmay das 26-09-26: Applications Received split into Available / Rented Out
        // tabs, each row carrying how many tenants applied for that property (links to the
        // per-property applicants page, where the screening / income actions now live).
        $applicantCounts = $this->applicantCounts();

        // add/update by tanmay das 26-09-26: one row per property (all its applications, any
        // status), split into Available / Rented Out tabs by rental status.
        $applicationsBase = DB::table('tenant_applications as ta')
            ->join('properties as p', 'p.id', '=', 'ta.property_id')
            ->when($allPropertyIds->isNotEmpty(), function ($q) use ($allPropertyIds) {
                $q->whereIn('ta.property_id', $allPropertyIds);
            }, function ($q) {
                $q->whereRaw('1=0');
            })
            // add/update by tanmay das 23-07-26 - search by application number
            ->when($appSearch !== '', function ($q) use ($appSearch) {
                $q->where('ta.application_id', 'like', '%' . $appSearch . '%');
            });

        // A property is rented out once ANY of its applications is Approved AND has an agreement
        // number generated (generateAgreement() does both, and also flips
        // properties.property_status to 'rented-out').
        $rentedProperties = $this->rentedProperties();

        // add/update by tanmay das 05-11-26: applications not opened yet, per property
        $newCounts = DB::table('tenant_applications as tn')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('property_application_engagements as e')->whereColumn('e.tenant_application_id', 'tn.id');
            })
            ->select('tn.property_id', DB::raw('COUNT(*) as new_count'))
            ->groupBy('tn.property_id');

        $grouped = (clone $applicationsBase)
            ->joinSub($applicantCounts, 'ac', 'ac.property_id', '=', 'ta.property_id')
            ->leftJoinSub($rentedProperties, 'rp', 'rp.property_id', '=', 'ta.property_id')
            ->leftJoinSub($newCounts, 'nc', 'nc.property_id', '=', 'ta.property_id')
            ->groupBy('p.id', 'p.property_title', 'p.property_identifier', 'ac.applicants_count', 'rp.is_rented', 'nc.new_count')
            ->select([
                'p.id as property_id',
                'p.property_title',
                'p.property_identifier',
                'ac.applicants_count',
                DB::raw('COALESCE(rp.is_rented, 0) as is_rented'),
                DB::raw('COALESCE(nc.new_count, 0) as new_count'),
                DB::raw('COUNT(ta.id) as matched_count'),
                DB::raw('MAX(ta.created_at) as latest_at'),
                // add/update by tanmay das 07-10-26: cover thumbnail
                DB::raw('(SELECT pi.image_path FROM property_images pi WHERE pi.property_id = p.id ORDER BY pi.is_cover DESC, pi.id ASC LIMIT 1) AS cover_image_path'),
            ]);

        // grouped query wrapped in a subquery: Laravel's paginator builds a broken count query for
        // a GROUP BY on an aliased table ("select `tenant_applications` as `ta.*`").
        $applicationsFor = function (string $tab) use ($grouped, $perPage) {
            return DB::query()->fromSub($grouped, 'g')
                ->where('is_rented', $tab === 'rented' ? 1 : 0)
                ->orderByDesc('latest_at')
                ->paginate($perPage, ['*'], $tab . '_page')
                ->withQueryString()
                ->appends('app_tab', $tab);
        };

        $availableApplications = $applicationsFor('available');
        $rentedApplications    = $applicationsFor('rented');

        // add/update by tanmay das 05-11-26: the tenant each rented property was finalized with.
        // Same rule as "rented" above. Two older properties hold two such applications, so the most
        // recently finalized one is used. Left join: a tenant account may no longer exist.
        $finalizedTenants = DB::table('tenant_applications as ta')
            ->leftJoin('users as u', function ($join) {
                $join->on('u.id', '=', 'ta.tenant_id')->whereNull('u.deleted_at');
            })
            ->whereIn('ta.property_id', $rentedApplications->getCollection()->pluck('property_id'))
            ->where('ta.status', 'Approved')
            ->whereNotNull('ta.agreement_id')
            ->where('ta.agreement_id', '!=', '')
            ->orderByDesc('ta.finalized_at')
            ->orderByDesc('ta.id')
            ->get(['ta.id as application_id', 'ta.property_id', 'u.name as tenant_name', 'u.tenant_id as tenant_code'])
            ->unique('property_id')
            ->keyBy('property_id');

        // header total counts applications (the paginators count properties)
        $applicationsTotal = (clone $applicationsBase)->count();

        $appTab = $request->query('app_tab') === 'rented' ? 'rented' : 'available';

        return compact('availableApplications','rentedApplications', 'finalizedTenants', 'applicationsTotal', 'appTab', 'appSearch');
    }

    // add/update by tanmay das 05-11-26: shared by the dashboard table and the Applications page
    private function applicantCounts()
    {
        return DB::table('tenant_applications')
            ->select('property_id', DB::raw('COUNT(*) as applicants_count'))
            ->groupBy('property_id');
    }

    private function rentedProperties()
    {
        return DB::table('tenant_applications')
            ->select('property_id', DB::raw('1 as is_rented'))
            ->where('status', 'Approved')
            ->whereNotNull('agreement_id')
            ->where('agreement_id', '!=', '')
            ->groupBy('property_id');
    }
}
