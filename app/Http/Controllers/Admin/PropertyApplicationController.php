<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\RequiredDocument;
use App\Models\RequiredDocumentAcknowledgment;
use App\Models\TenantAgreementSend;
use App\Models\TenantApplication;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PropertyApplicationController extends Controller
{
    // List applications for a given property (Admin view, read-only)
    public function index(Property $property)
    {
        // Admin can see everything; basic eager loads for table
        $apps = TenantApplication::with(['tenant'])
            ->where('property_id', $property->id)
            ->latest('submitted_at')
            ->paginate(15);

        // Useful in header and breadcrumb
        $property->load(['user']);

        return view('admin.applications.index', compact('property', 'apps'));
    }

    /**
     * add/update by tanmay das 19-10-26: sidebar "All Applications" -- one row per property that has applications,
     * like the landlord dashboard's "Applications Received": property name + ID, cover image, landlord, rental status,
     * last applied and an Applicants count that opens applicants() (cards). The search box (application no.,
     * property name / ID, tenant or landlord name / ID) and the application-date range decide WHICH applications
     * count; a property is listed when it has at least one. Tabs: All / Available / Rented Out (counts = properties).
     */
    public function all(Request $request)
    {
        $data = $request->validate([
            'q'    => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date'],
        ]);
        $q    = trim((string) ($data['q'] ?? ''));
        $from = $data['from'] ?? null;
        $to   = $data['to'] ?? null;
        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from]; // swapped dates still mean the same range
        }

        $tabs = ['all', 'available', 'rented'];
        $tab  = in_array($request->input('tab'), $tabs, true) ? $request->input('tab') : 'all';

        // matching applications, one row per property: how many and the latest application date
        $matched = $this->filteredApplications($q, $from, $to)
            ->selectRaw('property_id, COUNT(*) as apps_count, MAX(COALESCE(submitted_at, created_at)) as last_applied_at')
            ->groupBy('property_id');

        // Rented Out = the property is marked rented-out, or one of its applications is Approved with an agreement
        // number (the landlord dashboard's rule)
        $rentedSql = "(properties.property_status = 'rented-out' OR EXISTS (SELECT 1 FROM tenant_applications ra
            WHERE ra.property_id = properties.id AND ra.status = 'Approved' AND ra.agreement_id IS NOT NULL))";

        $base = fn () => Property::query()->joinSub($matched, 'm', 'm.property_id', '=', 'properties.id');

        $counts = [
            'all'       => $base()->count(),
            'available' => $base()->whereRaw("NOT $rentedSql")->count(),
            'rented'    => $base()->whereRaw($rentedSql)->count(),
        ];

        $properties = $base()
            ->select('properties.*', 'm.apps_count', 'm.last_applied_at')
            ->selectRaw("$rentedSql as is_rented")
            ->when($tab === 'available', fn ($w) => $w->whereRaw("NOT $rentedSql"))
            ->when($tab === 'rented', fn ($w) => $w->whereRaw($rentedSql))
            ->with(['user', 'images'])
            ->orderByDesc('m.last_applied_at')
            ->orderByDesc('properties.id')
            ->paginate(20)
            ->withQueryString();

        $filtered = $q !== '' || $from || $to;

        return view('admin.applications.all', compact('properties', 'tab', 'counts', 'q', 'from', 'to', 'filtered'));
    }

    /** add/update by tanmay das 19-10-26: applications matching the All Applications search box + date range */
    private function filteredApplications(string $q, ?string $from, ?string $to)
    {
        $dateExpr = 'DATE(COALESCE(tenant_applications.submitted_at, tenant_applications.created_at))';

        return TenantApplication::query()
            ->whereHas('property')
            ->when($q !== '', function ($w) use ($q) {
                $like = '%' . $q . '%';
                $w->where(function ($x) use ($like) {
                    $x->where('application_id', 'like', $like)
                      ->orWhereHas('property', fn ($p) => $p->where('property_title', 'like', $like)
                          ->orWhere('property_identifier', 'like', $like))
                      ->orWhereHas('tenant', fn ($t) => $t->where('name', 'like', $like)->orWhere('tenant_id', 'like', $like))
                      ->orWhereHas('property.user', fn ($l) => $l->where('name', 'like', $like)->orWhere('landlord_id', 'like', $like));
                });
            })
            ->when($from, fn ($w) => $w->whereRaw("$dateExpr >= ?", [$from]))
            ->when($to, fn ($w) => $w->whereRaw("$dateExpr <= ?", [$to]));
    }

    /**
     * add/update by tanmay das 19-10-26: every applicant for one property as cards -- the landlord's applicants page
     * (landlord/properties/{id}/applicants), read-only for admin: no finalize, screening, payment or contact actions.
     */
    public function applicants(Property $property)
    {
        $property->load('user');

        $applicants = DB::table('tenant_applications as ta')
            ->join('users as u', 'u.id', '=', 'ta.tenant_id')
            ->leftJoin('tenant_profiles as tp', 'tp.user_id', '=', 'ta.tenant_id')
            ->leftJoinSub(
                DB::table('tenant_kyc_verifications')->select('user_id', DB::raw('MAX(id) as latest_kyc_id'))->groupBy('user_id'),
                'kyc_latest', 'kyc_latest.user_id', '=', 'ta.tenant_id'
            )
            ->leftJoin('tenant_kyc_verifications as kyc', 'kyc.id', '=', 'kyc_latest.latest_kyc_id')
            // latest income verification for the application, requested by the property's landlord (same as the
            // landlord's page shows)
            ->leftJoinSub(
                DB::table('income_verifications')->select('application_id', DB::raw('MAX(id) as latest_iv_id'))
                    ->where('landlord_id', $property->user_id)->groupBy('application_id'),
                'iv_latest', 'iv_latest.application_id', '=', 'ta.id'
            )
            ->leftJoin('income_verifications as iv', 'iv.id', '=', 'iv_latest.latest_iv_id')
            ->where('ta.property_id', $property->id)
            ->orderByDesc('ta.created_at')
            ->paginate(15, [
                'ta.id as app_id', 'ta.application_id', 'ta.status', 'ta.landlord_background_check_status',
                'u.name as tenant_name', 'u.tenant_id as tenant_code', 'u.avatar as tenant_avatar',
                'u.email as tenant_email', 'u.mobile as tenant_mobile', // admin sees contact details directly
                'kyc.status as kyc_status', 'iv.status as income_verification_status',
                'tp.id as profile_id', 'tp.credit_score', 'tp.credit_score_max',
                'ta.submitted_at', 'ta.submission_timezone', 'ta.contact_info_requested_at',
                'ta.agreement_id', 'ta.agreement_generated_at', 'ta.signed_agreement_file', 'ta.inspection_report_file',
                'ta.final_move_on_date', 'ta.agreement_sign_by',
            ])
            ->withQueryString();

        $applicants->getCollection()->each(function ($row) {
            $row->applied_on_short = $row->submitted_at
                ? \Carbon\Carbon::parse($row->submitted_at)->setTimezone($row->submission_timezone ?: config('app.timezone'))->format('d M Y, g:i A')
                : null;
            $row->tenant_avatar_url = (new User)->forceFill(['avatar' => $row->tenant_avatar])->avatar_url;
        });

        $rows = collect($applicants->items());
        $consentCounts = $rows->isEmpty() ? collect() : RequiredDocumentAcknowledgment::where('acknowledgable_type', TenantApplication::class)
            ->whereIn('acknowledgable_id', $rows->pluck('app_id'))
            ->where('context', RequiredDocument::CONTEXT_LANDLORD_CONTACT_REQUEST)
            ->selectRaw('acknowledgable_id, COUNT(*) as c')->groupBy('acknowledgable_id')->pluck('c', 'acknowledgable_id');
        $lastSends = $rows->isEmpty() ? collect() : TenantAgreementSend::whereIn('tenant_application_id', $rows->pluck('app_id'))
            ->orderByDesc('id')->get()->unique('tenant_application_id')->keyBy('tenant_application_id');

        // add/update by tanmay das 11-12-26: latest criminal record check per application (read-only badge)
        $crcChecks = \App\Models\CriminalRecordCheck::latestForApplications($rows->pluck('app_id'));

        return view('admin.applications.applicants', compact('property', 'applicants', 'consentCounts', 'lastSends', 'crcChecks'));
    }

    /**
     * add/update by tanmay das 19-10-26: read-only access to an application's agreement files from the admin cards --
     * ?type=signed (the tenant's signed copy) | inspection (move-in inspection report) | agreement (the copy sent).
     * Always inline; files live on the public disk.
     */
    public function document(Request $request, TenantApplication $application)
    {
        [$path, $name] = match ($request->query('type')) {
            'signed'     => [$application->signed_agreement_file, 'signed_agreement_' . ($application->agreement_id ?: $application->application_id) . '.' . (pathinfo((string) $application->signed_agreement_file, PATHINFO_EXTENSION) ?: 'pdf')],
            'inspection' => [$application->inspection_report_file, $application->inspection_report_original_name ?: basename((string) $application->inspection_report_file)],
            'agreement'  => [$application->agreement_file, $application->agreement_original_name ?: basename((string) $application->agreement_file)],
            default      => abort(404),
        };
        abort_if(!$path || !Storage::disk('public')->exists($path), 404, 'File not found.');

        // ?download=1 saves the file; otherwise it opens in the browser
        return Storage::disk('public')->response($path, $name, [], $request->boolean('download') ? 'attachment' : 'inline');
    }

    // Show a single application (Admin view, read-only)
    public function show(TenantApplication $application)
    {
        // Pull relations needed by the view
        $application->load([
            'tenant',
            'property',
            'communications' => fn($q) => $q->latest('created_at'),
            // add/update by tanmay das 01-08-26
            'requiredDocumentAcknowledgments',
        ]);

        // flags used by view
        $isRejected   = strtolower((string) $application->status) === 'rejected';
        $bothApproved = $application->agreement_id
            && $application->final_move_on_date
            && $application->tenant_accepted_at;

        // counts used by the Communication tab header
        $landlordSent = $application->communications()
            ->where('sender_role','landlord')
            ->whereNotNull('email_sent_at')
            ->count();

        $tenantSent = $application->communications()
            ->where('sender_role','tenant')
            ->whereNotNull('email_sent_at')
            ->count();

        // add/update by tanmay das 19-10-26: Tenant Profile tab -- the same Background Check / Income Verification
        // summaries the landlord sees, scoped to the property's landlord (whose payments unlock the results)
        $backgroundCheck    = \App\Support\ScreeningSummary::backgroundCheck($application, $application->property?->user_id);
        $incomeVerification = \App\Support\ScreeningSummary::incomeVerification($application, $application->property?->user_id);

        // add/update by tanmay das 22-10-26: Tenant Track Record card (admin sees every complaint)
        $trackRecord = $application->tenant ? \App\Support\TenantTrackRecord::for($application->tenant, true) : null;

        // add/update by tanmay das 24-10-26: Tenant Profile > "Complaints" sub-tab -- every complaint against the tenant
        $tenantComplaints = \App\Models\TenantComplaint::with([
                'landlord:id,name',
                'application:id,application_id',
                'property:id,property_title,property_identifier',
            ])
            ->where('tenant_id', $application->tenant_id)
            ->latest()
            ->get();
        // the tab lists them, so the Track Record card on Personal Info no longer repeats the complaints
        if ($trackRecord && $tenantComplaints->isNotEmpty()) {
            $trackRecord['hide_complaints'] = true;
            $trackRecord['has_any'] = $trackRecord['rating_count'] > 0;
        }

        return view('admin.applications.show', compact(
            'application',
            'isRejected',
            'bothApproved',
            'landlordSent',
            'tenantSent',
            'backgroundCheck',
            'incomeVerification',
            'trackRecord',
            'tenantComplaints'
        ));
    }
}
