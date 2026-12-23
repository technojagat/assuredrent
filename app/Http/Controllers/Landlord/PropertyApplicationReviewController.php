<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\TenantApplication;
use App\Models\PropertyApplicationEngagement;
use App\Models\RequiredDocument; // add/update by tanmay das 26-09-26
use App\Models\RequiredDocumentAcknowledgment; // add/update by tanmay das 26-09-26
use Illuminate\Http\Request;
use App\Models\Property;
use App\Models\User; // add/update by tanmay das 29-09-26
use Illuminate\Support\Facades\Mail;
use App\Mail\ApplicationViewedMail;
use App\Mail\ApplicationCommunicationMail;
use App\Models\PropertyCommunication;
use Illuminate\Support\Str;
use App\Mail\ApplicationRejectedMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator; // add/update by tanmay das 06-10-26
use Illuminate\Support\Facades\Storage; // add/update by tanmay das 29-08-26
use Illuminate\Support\Carbon; // add/update by tanmay das 29-08-26
// add/update by tanmay das 29-08-26: uploadSignedAgreement() calls Auth::id() but the facade
// was never imported -- PHP resolved it as App\Http\Controllers\Landlord\Auth and every tenant
// signed-agreement upload died with "Class ... Auth not found".
use Illuminate\Support\Facades\Auth;

class PropertyApplicationReviewController extends Controller
{
    private function ensurePublicDir(string $relative): string
    {
        $dir = public_path(trim($relative, '/'));
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    private function buildPublicUploadName(\Illuminate\Http\UploadedFile $file, string $prefix = 'prereq'): array
    {
        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext      = strtolower($file->getClientOriginalExtension());
        $base     = Str::limit(Str::slug($original, '-'), 80, '');
        $stamp    = now()->format('YmdHis');
        $rand     = Str::random(6);
        $filename = "{$prefix}_{$stamp}_{$base}_{$rand}.{$ext}";
        return [$filename, $ext];
    }

    public function index(Request $request, Property $property)
    {
        if ($property->user_id !== auth()->id()) {
            abort(403);
        }

        // add/update by tanmay das 19-10-26: Pending / Approved / Rejected tabs with counts for this property.
        // ?status= is matched case-insensitively; anything else falls back to Pending.
        $tabs = ['Pending', 'Approved', 'Rejected'];
        $tab = collect($tabs)->first(fn ($t) => strcasecmp($t, (string) $request->input('status')) === 0) ?? 'Pending';

        $counts = TenantApplication::where('property_id', $property->id)
            ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
        $counts = collect($tabs)->mapWithKeys(fn ($t) => [$t => (int) ($counts[$t] ?? 0)])->all();

        $apps = TenantApplication::where('property_id', $property->id)
            ->where('status', $tab)
            ->latest('submitted_at')
            ->paginate(15)
            ->withQueryString();

        return view('landlord.applications.index', compact('property', 'apps', 'tab', 'counts'));
    }

    // add/update by tanmay das 26-09-26: every tenant who applied for one property, with their
    // KYC / screening / income / credit status -- opened from the dashboard's Applications
    // Received count arrow. The screening and income-verification actions (and their
    // acknowledgement modals) moved here from the dashboard rows.
    public function applicants(Property $property)
    {
        if ($property->user_id !== auth()->id()) {
            abort(403);
        }

        $landlordId = auth()->id();

        $applicants = DB::table('tenant_applications as ta')
            ->join('users as u', 'u.id', '=', 'ta.tenant_id')
            ->leftJoin('tenant_profiles as tp', 'tp.user_id', '=', 'ta.tenant_id')
            // latest KYC attempt per tenant -- same "latest" rule as User::kycVerification()
            ->leftJoinSub(
                DB::table('tenant_kyc_verifications')
                    ->select('user_id', DB::raw('MAX(id) as latest_kyc_id'))
                    ->groupBy('user_id'),
                'kyc_latest',
                'kyc_latest.user_id',
                '=',
                'ta.tenant_id'
            )
            ->leftJoin('tenant_kyc_verifications as kyc', 'kyc.id', '=', 'kyc_latest.latest_kyc_id')
            // latest income verification for the application, any status
            ->leftJoinSub(
                DB::table('income_verifications')
                    ->select('application_id', DB::raw('MAX(id) as latest_iv_id'))
                    ->where('landlord_id', $landlordId)
                    ->groupBy('application_id'),
                'iv_latest',
                'iv_latest.application_id',
                '=',
                'ta.id'
            )
            ->leftJoin('income_verifications as iv', 'iv.id', '=', 'iv_latest.latest_iv_id')
            ->where('ta.property_id', $property->id)
            ->orderByDesc('ta.created_at')
            ->paginate(15, [
                'ta.id as app_id',
                'ta.application_id',
                'ta.status',
                'ta.landlord_background_check_status',
                'u.name as tenant_name',
                'u.tenant_id as tenant_code',
                'u.avatar as tenant_avatar', // add/update by tanmay das 29-09-26
                'kyc.status as kyc_status',
                'iv.status as income_verification_status',
                'tp.credit_score',
                'tp.credit_score_max',
                'ta.submitted_at',        // add/update by tanmay das 28-09-26
                'ta.submission_timezone', // add/update by tanmay das 28-09-26
                'ta.contact_info_requested_at', // add/update by tanmay das 29-09-26
                'u.email as tenant_email',      // add/update by tanmay das 29-09-26: shown only after the request
                'u.mobile as tenant_mobile',    // add/update by tanmay das 29-09-26
                'ta.finalized_at',              // add/update by tanmay das 06-10-26
                'ta.agreement_id',
                'ta.final_rent_amount', 'ta.rent_due_day', // add/update by tanmay das 22-12-26: rent terms
                'ta.agreement_generated_at',
                'ta.agreement_file',
                'ta.agreement_original_name',
                'ta.signed_agreement_file',           // add/update by tanmay das 06-10-26
                'ta.inspection_report_file',
                'ta.inspection_report_uploaded_at',
                'ta.final_move_on_date',
                'ta.requested_move_in',         // add/update by tanmay das 07-10-26: shown in the Finalize modal
                'ta.agreement_sign_by',
                'ta.agreement_sent_at',
            ])
            ->withQueryString();

        // add/update by tanmay das 28-09-26: "Applied On" in the project's standard local
        // date/time format -- reuses TenantApplication::submitted_at_display rather than a copy.
        // add/update by tanmay das 28-09-26: this page only -- short "26 Sep 2026, 4:47 PM", in the
        // timezone the tenant applied from (same zone TenantApplication::submitted_at_display uses)
        $applicants->getCollection()->each(function ($row) {
            $row->applied_on_short = $row->submitted_at
                ? \Carbon\Carbon::parse($row->submitted_at)
                    ->setTimezone($row->submission_timezone ?: config('app.timezone'))
                    ->format('d M Y, g:i A')
                : null;
            // add/update by tanmay das 14-10-26: earliest date the Finalize modal's meeting-date calendar allows
            $row->applied_on_ymd = \App\Models\TenantApplication::appliedOnDateFor($row->submitted_at, $row->submission_timezone);
            // add/update by tanmay das 29-09-26: reuses User::avatar_url (null when the file is missing)
            $row->tenant_avatar_url = (new User)->forceFill(['avatar' => $row->tenant_avatar])->avatar_url;
        });

        $rows = collect($applicants->items());

        // Background-check acknowledgement: only applications with no screening status yet,
        // and only if they haven't accepted the admin-managed checklist.
        $bgAckItems = RequiredDocument::forContext(RequiredDocument::CONTEXT_LANDLORD_BACKGROUND_CHECK)->active()->ordered()->get();
        $bgAckNeededAppIds = [];
        if ($bgAckItems->isNotEmpty()) {
            $eligible = $rows->filter(fn ($row) => empty($row->landlord_background_check_status))->pluck('app_id');
            $bgAckNeededAppIds = $eligible->diff($this->acknowledgedAppIds($eligible, RequiredDocument::CONTEXT_LANDLORD_BACKGROUND_CHECK))->values()->all();
        }

        // Income-verification acknowledgement: only where no request has gone out yet
        // (no row, or the 'pending' default).
        $ivAckItems = RequiredDocument::forContext(RequiredDocument::CONTEXT_LANDLORD_INCOME_VERIFICATION)->active()->ordered()->get();
        $ivAckNeededAppIds = [];
        if ($ivAckItems->isNotEmpty()) {
            $eligible = $rows->filter(fn ($row) => empty($row->income_verification_status) || $row->income_verification_status === 'pending')->pluck('app_id');
            $ivAckNeededAppIds = $eligible->diff($this->acknowledgedAppIds($eligible, RequiredDocument::CONTEXT_LANDLORD_INCOME_VERIFICATION))->values()->all();
        }

        // add/update by tanmay das 11-12-26: Canadian Criminal Record Check -- latest check per application, the
        // admin-managed consent (only for applications with no paid check that hasn't accepted it yet), and the
        // per-level price quote for this property's province (same tax logic as checkout, so shown == charged).
        $crcChecks = \App\Models\CriminalRecordCheck::latestForApplications($rows->pluck('app_id'), $landlordId);
        $crcAckItems = RequiredDocument::forContext(RequiredDocument::CONTEXT_LANDLORD_CRIMINAL_RECORD_CHECK)->active()->ordered()->get();
        $crcAckNeededAppIds = [];
        if ($crcAckItems->isNotEmpty()) {
            $eligible = $rows->filter(fn ($row) => !optional($crcChecks->get($row->app_id))->isPaid())->pluck('app_id');
            $crcAckNeededAppIds = $eligible->diff($this->acknowledgedAppIds($eligible, RequiredDocument::CONTEXT_LANDLORD_CRIMINAL_RECORD_CHECK))->values()->all();
        }
        $crcQuotes = collect(\App\Models\CriminalRecordCheck::LEVELS)->mapWithKeys(fn ($level) => [
            $level => \App\Services\CriminalRecordCheckService::quote($level, $property->property_state),
        ])->all();

        // add/update by tanmay das 22-12-26: Rent Payment Reporting -- consent + reports per application
        $rprConsents = \App\Models\RentReportingConsent::forApplications($rows->pluck('app_id'), $landlordId);
        $rprReports = \App\Models\RentPaymentReport::forApplications($rows->pluck('app_id'), $landlordId);

        // add/update by tanmay das 29-09-26: admin-managed consent for "Request for Contact info"
        $contactAckItems = RequiredDocument::forContext(RequiredDocument::CONTEXT_LANDLORD_CONTACT_REQUEST)->active()->ordered()->get();

        // add/update by tanmay das 01-10-26: the consent points saved against each application when
        // "Request for Contact info" was accepted (snapshot rows, keyed by application id) -- shown
        // on each card so the landlord can check what was agreed to.
        $contactConsents = $rows->isEmpty() ? collect() : RequiredDocumentAcknowledgment::where('acknowledgable_type', TenantApplication::class)
            ->whereIn('acknowledgable_id', $rows->pluck('app_id'))
            ->where('context', RequiredDocument::CONTEXT_LANDLORD_CONTACT_REQUEST)
            ->orderBy('id')
            ->get(['acknowledgable_id', 'label', 'description', 'acknowledged_at'])
            ->groupBy('acknowledgable_id');

        // add/update by tanmay das 06-10-26: what was sent to each tenant ("Sent to Tenant" row), newest first
        $agreementSends = $rows->isEmpty() ? collect() : \App\Models\TenantAgreementSend::whereIn('tenant_application_id', $rows->pluck('app_id'))
            ->with('sender:id,name')->orderByDesc('id')->get()->groupBy('tenant_application_id');

        // add/update by tanmay das 06-10-26: "Finalize Tenant" -- the property's finalized application
        // (may be on another page) and whether the choice is still open to change
        $finalizedApp = TenantApplication::where('property_id', $property->id)->whereNotNull('finalized_at')
            ->with('tenant:id,name')->first(['id', 'tenant_id', 'application_id']);
        $finalizeLocked = $this->finalizeLocked($property);
        $finalizeLockReason = $this->finalizeLockReason($property); // add/update by tanmay das 07-10-26
        $inspectionReady = \App\Support\Settings::moveInInspectionPath() !== null;
        // add/update by tanmay das 06-10-26: the property's own agreement, offered first in the Finalize modal
        $propertyAgreementUrl  = $this->propertyAgreementPath($property) ? $property->agreement_url : null;
        $propertyAgreementName = $property->agreement_original_name ?: basename((string) $property->agreement_file_path);
        // add/update by tanmay das 14-10-26: the property has an agreement on record but its file is gone
        // from disk -- still shown in the Finalize modal (as unavailable) so the landlord knows why it can't be used
        $propertyAgreementMissing = !$propertyAgreementUrl && trim((string) $property->agreement_file_path) !== '';
        // add/update by tanmay das 06-10-26: lets the landlord open the form the tenant will receive
        $inspectionUrl = $inspectionReady ? \App\Models\Province::leaseFormUrl(\App\Support\Settings::get('MOVE_IN_INSPECTION_FILE')) : null;

        return view('landlord.applications.applicants', compact(
            'property', 'applicants', 'bgAckItems', 'bgAckNeededAppIds', 'ivAckItems', 'ivAckNeededAppIds', 'contactAckItems',
            'contactConsents', 'finalizedApp', 'finalizeLocked', 'finalizeLockReason', 'inspectionReady', 'inspectionUrl', 'agreementSends', 'propertyAgreementUrl', 'propertyAgreementName', 'propertyAgreementMissing',
            'crcChecks', 'crcAckItems', 'crcAckNeededAppIds', 'crcQuotes', // add/update by tanmay das 11-12-26
            'rprConsents', 'rprReports' // add/update by tanmay das 22-12-26
        ));
    }

    /**
     * add/update by tanmay das 29-09-26: "Request for Contact info" from the applicants page.
     * Re-validates the admin-managed consent server-side, records it once per application,
     * then emails the landlord (confirmation + the points agreed to) and the tenant
     * (application no., property name, landlord name -- no landlord contact details).
     */
    public function requestContactInfo(Request $request, TenantApplication $application)
    {
        $application->loadMissing('property');
        if ($application->property?->user_id !== auth()->id()) {
            abort(403);
        }

        if ($application->contact_info_requested_at) {
            return back()->with('error', 'Contact info has already been requested for application ' . $application->application_id . '.');
        }

        $activeDocs = RequiredDocument::ensureAcknowledged($request, RequiredDocument::CONTEXT_LANDLORD_CONTACT_REQUEST);

        DB::transaction(function () use ($application, $activeDocs) {
            RequiredDocument::persistAcknowledgments($application, $activeDocs);
            $application->forceFill(['contact_info_requested_at' => now()])->save();
        });

        $landlord = auth()->user();
        $tenant = User::find($application->tenant_id);
        $landlordName = trim((string) ($landlord->display_name ?: $landlord->name));
        $tenantName = trim((string) ($tenant?->display_name ?: $tenant?->name));
        $points = $activeDocs->map(fn ($doc) => ['label' => $doc->label, 'description' => $doc->description])->values()->all();

        // The request is already recorded; a mail failure must not turn it into an error page.
        try {
            Mail::to($landlord->email)->send(new \App\Mail\LandlordContactRequestConfirmationMail($application, $landlordName, $tenantName, $points));
            if ($tenant?->email) {
                Mail::to($tenant->email)->send(new \App\Mail\TenantContactInfoRequestedMail($application, $landlordName, $tenantName));
            }
        } catch (\Throwable $e) {
            \Log::error('Contact info request mail failed', ['application_id' => $application->id, 'error' => $e->getMessage()]);
        }

        return back()->with('success', 'Contact info requested for application ' . $application->application_id . '. Tenant contact details are now shown on their card.');
    }

    /**
     * add/update by tanmay das 06-10-26: "Finalize Tenant" on the applicants page.
     * Radio behaviour -- one finalized application per property: finalizing this one clears any
     * other. Generates the agreement number only if the application doesn't have one yet, and
     * records when and by which landlord. Locked once a tenant has been approved for the property
     * (agreement issued / rented out), so the choice can't be switched after the agreement flow.
     */
    public function finalizeTenant(Request $request, TenantApplication $application)
    {
        $application->loadMissing('property');
        $property = $application->property;
        if ($property?->user_id !== auth()->id()) {
            abort(403);
        }

        if ($application->status === 'Rejected') {
            return back()->with('error', 'A rejected application cannot be finalized.');
        }
        if ($application->finalized_at) {
            return back()->with('success', 'This tenant is already finalized for this property.');
        }
        // add/update by tanmay das 07-10-26: Finalize is offered only after "Request for Contact info" for this tenant
        if (!$application->contact_info_requested_at) {
            return back()->with('error', 'Please use Request for Contact info for this tenant before finalizing them.');
        }

        // add/update by tanmay das 06-10-26: the "Finalize Tenant" modal. The agreement comes from one of:
        //   property -- the agreement uploaded on the property (default)
        //   current  -- the agreement already on this application (from an earlier send)
        //   upload   -- a different file uploaded in the modal
        // The chosen file is copied/stored into the tenant's AGREEMENT folder; earlier files are never
        // deleted, so the "Sent to Tenant" records keep pointing at what each email actually carried.
        $propertyAgreement = $this->propertyAgreementPath($property);
        // add/update by tanmay das 14-10-26: the meeting can't be dated before the tenant applied
        $appliedOn = $application->appliedOnDate();
        $validator = Validator::make($request->all(), [
            'in_person_meeting_date' => array_values(array_filter(['required', 'date', $appliedOn ? 'after_or_equal:' . $appliedOn : null])),
            'final_move_on_date'     => ['required', 'date', 'after_or_equal:today'],
            'agreement_sign_by'      => ['required', 'date', 'after_or_equal:today', 'before_or_equal:final_move_on_date'],
            'agreement_source'       => ['required', 'in:property,current,upload'],
            'agreement_file'         => ['required_if:agreement_source,upload', 'nullable', 'file', 'mimes:pdf', 'max:5120'], // add/update by tanmay das 05-11-26: PDF only
        ], [
            'agreement_sign_by.before_or_equal' => 'The signing deadline must be on or before the move-in date.',
            'in_person_meeting_date.after_or_equal' => 'The in-person meeting date cannot be before the application date ('
                . ($appliedOn ? \Carbon\Carbon::parse($appliedOn)->format('d M Y') : '') . ').',
            'agreement_source.required'         => 'Please choose which agreement to send to the tenant.',
            'agreement_file.required_if'        => 'Please upload the agreement / lease copy to send to the tenant.',
            'agreement_file.mimes'              => 'The agreement must be a PDF.',
            'agreement_file.max'                => 'The agreement may not be larger than 5 MB.',
        ], [
            'in_person_meeting_date' => 'in-person meeting date',
            'final_move_on_date'     => 'final move-in date',
            'agreement_sign_by'      => 'signing deadline',
            'agreement_file'         => 'agreement copy',
        ]);
        $validator->after(function ($v) use ($request, $application, $propertyAgreement) {
            $source = $request->input('agreement_source');
            if ($source === 'property' && !$propertyAgreement) {
                $v->errors()->add('agreement_source', 'This property has no agreement uploaded. Please upload one here instead.');
            }
            if ($source === 'current' && !($application->agreement_file && Storage::disk('public')->exists($application->agreement_file))) {
                $v->errors()->add('agreement_source', 'There is no agreement on this application yet. Please choose another option.');
            }
        });

        if ($validator->fails()) {
            // finalize_app_id (posted by the modal) tells the page which application's modal to reopen
            return back()->withErrors($validator, 'finalize')->withInput($request->except('agreement_file'));
        }
        $data = $validator->validated();

        $result = DB::transaction(function () use ($application, $property, $request, $data, $propertyAgreement) {
            // serialize finalizes on the same property so two clicks can't both win
            Property::whereKey($property->id)->lockForUpdate()->first();

            if ($this->finalizeLocked($property->fresh())) {
                return null;
            }
            // (add/update by tanmay das 07-10-26: also locked once the finalized tenant uploaded the signed agreement)

            $application->refresh();
            $this->markFinalized($application);
            // add/update by tanmay das 06-10-26: NO agreement number at finalize any more -- the landlord
            // generates it after the tenant uploads the signed copy (generateAgreementId())

            $application->in_person_meeting_date = $data['in_person_meeting_date'];
            $application->final_move_on_date     = $data['final_move_on_date'];
            $application->agreement_sign_by      = $data['agreement_sign_by'];

            // same storage convention as generateAgreement(): public disk, tenants/{tenant_id}/AGREEMENT/
            $storagePath = 'tenants/' . $application->tenant_id . '/AGREEMENT';
            $stamp = now()->format('Ymd_His') . '_' . Str::random(4);
            if ($data['agreement_source'] === 'upload') {
                $file     = $request->file('agreement_file');
                $filename = 'agreement_' . $stamp . '.' . strtolower($file->getClientOriginalExtension());
                $file->storeAs($storagePath, $filename, 'public');

                $application->agreement_file          = $storagePath . '/' . $filename;
                $application->agreement_original_name = $file->getClientOriginalName();
            } elseif ($data['agreement_source'] === 'property') {
                $ext      = strtolower(pathinfo($propertyAgreement, PATHINFO_EXTENSION) ?: 'pdf');
                $filename = 'agreement_' . $stamp . '.' . $ext;
                Storage::disk('public')->put($storagePath . '/' . $filename, file_get_contents($propertyAgreement));

                $application->agreement_file          = $storagePath . '/' . $filename;
                $application->agreement_original_name = $property->agreement_original_name ?: basename($propertyAgreement);
            }
            // 'current' keeps the application's existing agreement as-is

            $application->save();

            return true;
        });

        if ($result === null) {
            // add/update by tanmay das 07-10-26: say which lock applies
            $reason = $this->finalizeLockReason($property->fresh()) ?? 'A tenant has already been approved for this property.';
            return back()->with('error', rtrim($reason, '.') . (str_contains($reason, 'can no longer be changed') ? '.' : ', so the finalized tenant can no longer be changed.'));
        }

        // Email the tenant the agreement + the admin's move-in inspection form, both attached.
        // The finalize is already saved, so a mail failure is reported but doesn't undo it.
        $tenant = User::find($application->tenant_id);
        $landlord = auth()->user();
        $message = 'Tenant finalized for application ' . $application->application_id . '.';

        if (!$tenant?->email) {
            return back()->with('error', $message . ' The tenant has no email address on file, so nothing was emailed.');
        }

        // add/update by tanmay das 06-10-26: record exactly what is sent (tenant_agreement_sends). The
        // admin's inspection form is COPIED into the tenant's AGREEMENT folder first, so the record and the
        // email attachment are the same file and survive the admin replacing the form later.
        $send = $this->recordAgreementSend($application, $tenant, $landlord);
        $disk = Storage::disk('public');
        $agreementPath  = $send->agreement_file && $disk->exists($send->agreement_file) ? $disk->path($send->agreement_file) : null;
        $inspectionPath = $send->inspection_file && $disk->exists($send->inspection_file) ? $disk->path($send->inspection_file) : null;

        try {
            Mail::to($tenant->email)->send(new \App\Mail\TenantAgreementSentMail(
                $application,
                trim((string) ($tenant->display_name ?: $tenant->name)),
                trim((string) ($landlord->display_name ?: $landlord->name)),
                $agreementPath,
                $inspectionPath
            ));
            $send->update(['status' => 'sent', 'sent_at' => now()]);
            $application->forceFill(['agreement_sent_at' => $send->sent_at])->save();
        } catch (\Throwable $e) {
            $send->update(['status' => 'failed']);
            \Log::error('Finalize tenant mail failed', ['application_id' => $application->id, 'error' => $e->getMessage()]);

            return back()->with('error', $message . ' But the email to the tenant could not be sent. Please try again later.');
        }

        return back()->with('success', $message . ($inspectionPath
            ? ' The agreement and move-in inspection form were emailed to the tenant.'
            : ' The agreement was emailed to the tenant (no move-in inspection form has been uploaded by admin yet).'));
    }

    /**
     * add/update by tanmay das 06-10-26: absolute path of the agreement uploaded on the property
     * (public/upload/properties/agreements/...), or null when there is none or the file is gone.
     */
    private function propertyAgreementPath(?Property $property): ?string
    {
        $path = trim((string) $property?->agreement_file_path, '/');
        if ($path === '') {
            return null;
        }
        $dir  = realpath(public_path('upload/properties/agreements'));
        $full = realpath(public_path($path));

        return ($dir && $full && str_starts_with($full, $dir . DIRECTORY_SEPARATOR) && is_file($full)) ? $full : null;
    }

    /**
     * add/update by tanmay das 06-10-26: snapshot of what is about to be emailed to the tenant.
     * The agreement already lives in the tenant's folder; the admin's inspection form is copied there.
     */
    private function recordAgreementSend(TenantApplication $application, User $tenant, User $landlord): \App\Models\TenantAgreementSend
    {
        $inspectionFile = null;
        $inspectionName = null;
        if ($source = \App\Support\Settings::moveInInspectionPath()) {
            $ext = strtolower(pathinfo($source, PATHINFO_EXTENSION) ?: 'pdf');
            $inspectionFile = 'tenants/' . $application->tenant_id . '/AGREEMENT/move_in_inspection_' . now()->format('Ymd_His') . '_' . Str::random(4) . '.' . $ext;
            Storage::disk('public')->put($inspectionFile, file_get_contents($source));
            $inspectionName = basename($source);
        }

        return \App\Models\TenantAgreementSend::create([
            'tenant_application_id'    => $application->id,
            'sent_by'                  => $landlord->id,
            'sent_to'                  => $tenant->email,
            'agreement_id'             => $application->agreement_id,
            'in_person_meeting_date'   => $application->in_person_meeting_date,
            'final_move_on_date'       => $application->final_move_on_date,
            'agreement_sign_by'        => $application->agreement_sign_by,
            'agreement_file'           => $application->agreement_file,
            'agreement_original_name'  => $application->agreement_original_name,
            'inspection_file'          => $inspectionFile,
            'inspection_original_name' => $inspectionName,
            'status'                   => 'pending',
        ]);
    }

    /**
     * add/update by tanmay das 06-10-26: open (inline) a file from a sent-agreement record on the
     * applicants card. Owner-only; {file} is constrained to agreement|inspection by the route.
     */
    public function viewSentFile(\App\Models\TenantAgreementSend $send, string $file)
    {
        $send->loadMissing('application.property');
        if ($send->application?->property?->user_id !== auth()->id()) {
            abort(403);
        }

        $path = $file === 'inspection' ? $send->inspection_file : $send->agreement_file;
        $name = $file === 'inspection'
            ? ($send->inspection_original_name ?: 'Move_In_Inspection_Form.pdf')
            : ($send->agreement_original_name ?: 'Agreement.pdf');

        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, $name, [], 'inline');
    }

    /** add/update by tanmay das 06-10-26: true once a tenant is approved / the property is rented out */
    private function finalizeLocked(Property $property): bool
    {
        return $this->finalizeLockReason($property) !== null;
    }

    /**
     * add/update by tanmay das 07-10-26: why the "Finalize Tenant" choice can no longer change, or null when it can.
     * Locked once a tenant is approved / the property is rented out, and -- new -- once the finalized tenant has
     * uploaded the signed agreement (they've committed; the landlord can't switch to someone else). It lifts again
     * if that tenant deletes the signed copy, which they can until the agreement number is issued.
     */
    private function finalizeLockReason(Property $property): ?string
    {
        if ($property->property_status === 'rented-out'
            || TenantApplication::where('property_id', $property->id)->where('status', 'Approved')->exists()) {
            return 'A tenant has already been approved for this property.';
        }

        $signed = TenantApplication::where('property_id', $property->id)
            ->whereNotNull('finalized_at')
            ->whereNotNull('signed_agreement_file')
            ->exists();

        return $signed ? 'The finalized tenant has uploaded the signed agreement, so the finalized tenant can no longer be changed.' : null;
    }

    /** add/update by tanmay das 06-10-26: clear every other finalized application on the property, mark this one (caller saves) */
    private function markFinalized(TenantApplication $application): void
    {
        TenantApplication::where('property_id', $application->property_id)
            ->where('id', '!=', $application->id)
            ->whereNotNull('finalized_at')
            ->update(['finalized_at' => null]);

        if (!$application->finalized_at) {
            $application->finalized_at = now();
        }
    }

    /**
     * add/update by tanmay das 06-10-26: generate the agreement number once -- an existing one is
     * kept as-is. Records generation time + landlord id. Caller saves. Returns the number.
     */
    private function issueAgreementNumber(TenantApplication $application): string
    {
        if (!$application->agreement_id) {
            do {
                $candidate = 'AGR-' . Str::upper(Str::random(4)) . '-' . now()->format('ymd') . '-' . $application->id;
            } while (DB::table('tenant_applications')->where('agreement_id', $candidate)->exists());

            $application->agreement_id           = $candidate;
            $application->agreement_generated_at = now();
            $application->agreement_generated_by = auth()->id();
            // add/update by tanmay das 28-10-26: the zone the landlord generated it from (browser-posted by the
            // Generate forms; NULL when missing/invalid -- then the landlord's province zone is used for display)
            $application->agreement_generated_timezone = \App\Services\TimezoneService::postedTimezone(request(), 'agreement_tz');
            // add/update by tanmay das 14-10-26: the Agreement Date is the day the number was generated
            if (!$application->agreement_date) {
                $application->agreement_date = now()->toDateString();
            }
        }

        return $application->agreement_id;
    }

    /**
     * add/update by tanmay das 22-12-26: store the final rent terms (set once, never overwritten). The caller saves.
     */
    private function applyRentTerms(TenantApplication $application, array $terms): void
    {
        if ($application->hasRentTerms()) {
            return;
        }
        $application->final_rent_amount = round((float) $terms['final_rent_amount'], 2);
        $application->rent_due_day      = (int) $terms['rent_due_day'];
        $application->rent_terms_set_at = now();
    }

    private function acknowledgedAppIds($appIds, string $context)
    {
        if ($appIds->isEmpty()) {
            return collect();
        }

        return RequiredDocumentAcknowledgment::where('acknowledgable_type', TenantApplication::class)
            ->whereIn('acknowledgable_id', $appIds)
            ->where('context', $context)
            ->pluck('acknowledgable_id');
    }

    public function show(TenantApplication $application)
    {
        if ($application->property?->user_id !== auth()->id()) abort(403);

        $wasFirstView = false;

        DB::transaction(function () use ($application, &$wasFirstView) {
            $exists = PropertyApplicationEngagement::where('tenant_application_id', $application->id)
                ->lockForUpdate()
                ->exists();

            if (!$exists) {
                PropertyApplicationEngagement::create([
                    'property_id'           => $application->property_id,
                    'tenant_application_id' => $application->id,
                    'viewed_at'             => now(),
                ]);
                $wasFirstView = true;
            }
        });

        if ($wasFirstView && $application->tenant?->email) {
            DB::afterCommit(function () use ($application) {
                try {
                    \Mail::to($application->tenant->email)->send(
                        new \App\Mail\ApplicationViewedMail(
                            $application->only(['id','application_id','property_id','tenant_id','submitted_at'])
                        )
                    );
                } catch (\Throwable $e) {
                    \Log::warning('ApplicationViewedMail send failed', [
                        'application_id' => $application->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            });
        }

        $backgroundCheck    = $this->backgroundCheckSummary($application);
        $incomeVerification = $this->incomeVerificationSummary($application);

        // add/update by tanmay das 07-10-26: "Request Background Check" on the Tenant Profile -> Background Check
        // sub-tab. When the landlord still has to accept the background-check terms, the same consent popup as the
        // applicants page opens here (BackgroundCheckController@acknowledge re-validates and then sends them to the
        // payment page); otherwise the button goes straight to the payment page.
        $bgAckItems = RequiredDocument::forContext(RequiredDocument::CONTEXT_LANDLORD_BACKGROUND_CHECK)->active()->ordered()->get();
        $bgNeedsAck = $bgAckItems->isNotEmpty()
            && RequiredDocument::needsAcknowledgment($application, RequiredDocument::CONTEXT_LANDLORD_BACKGROUND_CHECK);

        // add/update by tanmay das 24-10-26: "Request Income Verification" on the Tenant Profile -> Income Verification
        // sub-tab, posting to the same landlord.income-verification.send as the applicants page. The terms popup is
        // needed under the same rule send() enforces: no real request out yet (status null / 'pending') and the
        // income-verification checklist not yet accepted for this application.
        $ivAckItems = RequiredDocument::forContext(RequiredDocument::CONTEXT_LANDLORD_INCOME_VERIFICATION)->active()->ordered()->get();
        $ivNeedsAck = $ivAckItems->isNotEmpty()
            && in_array($incomeVerification['status'] ?? null, [null, 'pending'], true)
            && RequiredDocument::needsAcknowledgment($application, RequiredDocument::CONTEXT_LANDLORD_INCOME_VERIFICATION);

        // add/update by tanmay das 19-10-26: "Rate Tenant" popup on the Tenant Profile tab -- same eligibility as
        // Landlord\TenantRatingController (Approved + final move-in date + the admin waiting period)
        $tenantRating   = $application->tenantRating;
        $tenantComplaint = $application->tenantComplaint; // add/update by tanmay das 19-10-26: "File Complaint" popup, same rules
        $ratingOpensAt  = \App\Support\Settings::feedbackOpensAt($application->final_move_on_date);
        $ratingOpen     = $application->status === 'Approved' && \App\Support\Settings::feedbackOpen($application->final_move_on_date);

        // add/update by tanmay das 22-10-26: Tenant Track Record card (approved complaints only for landlords)
        $trackRecord = $application->tenant ? \App\Support\TenantTrackRecord::for($application->tenant, false) : null;

        // add/update by tanmay das 24-10-26: "Complaints" sub-tab under Tenant Profile -- every complaint against this
        // tenant, from any landlord and in any status (pending / approved / rejected, each shown with its status)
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

        return view('landlord.applications.show', compact('application', 'backgroundCheck', 'incomeVerification', 'bgAckItems', 'bgNeedsAck',
            'ivAckItems', 'ivNeedsAck',
            'tenantRating', 'ratingOpensAt', 'ratingOpen', 'tenantComplaint', 'trackRecord', 'tenantComplaints'));
    }

    // add/update by tanmay das 28-09-26: summaries for the Tenant Profile tab's Background Check and
    // Income Verification sub-tabs. They apply the SAME paywall as the full report pages
    // (BackgroundCheckController::hasSucceededPayment / IncomeVerificationController::searchForm):
    // results are only returned once this landlord has a 'succeeded' payment, so the tab can never
    // show more than the paid report page would.
    // add/update by tanmay das 19-10-26: the summaries moved to App\Support\ScreeningSummary (shared with the admin
    // application page); these wrappers keep them scoped to the logged-in landlord, exactly as before.
    private function backgroundCheckSummary(TenantApplication $application): array
    {
        return \App\Support\ScreeningSummary::backgroundCheck($application, auth()->id());
    }

    private function incomeVerificationSummary(TenantApplication $application): array
    {
        return \App\Support\ScreeningSummary::incomeVerification($application, auth()->id());
    }

    public function approve(Request $request, TenantApplication $application)
    {
        if ($application->property?->user_id !== auth()->id()) abort(403);

        $data = $request->validate([
            'final_move_on_date' => ['required','date','after_or_equal:today'],
            'agreement_id'       => ['required','string','max:100'],
            'agreement_date'     => ['required','date'],
        ]);

        $application->fill($data);
        $application->status = 'Approved';
        $application->save();

        return back()->with('success','Application approved.');
    }

    public function reject(Request $request, TenantApplication $application)
    {
        if ($application->property?->user_id !== auth()->id()) abort(403);

        $data = $request->validate([
            'reason' => ['nullable','string','max:1000'],
        ]);

        $application->status = 'Rejected';
        $application->save();

        $baseRemark = 'Application rejected by landlord.';
        $fullRemark = !empty($data['reason']) ? $baseRemark.' Reason: '.$data['reason'] : $baseRemark;

        $log = PropertyCommunication::create([
            'property_id'           => $application->property_id,
            'tenant_application_id' => $application->id,
            'sender_role'           => 'landlord',
            'remarks'               => $fullRemark,
            'created_at'            => now(),
            'email_sent_at'         => now(),
        ]);

        if ($application->tenant?->email) {
            Mail::to($application->tenant->email)->send(
                new ApplicationRejectedMail($application, $log)
            );
        }

        return back()->with('success','Application rejected and tenant notified.');
    }

    public function proposeDate(Request $request, TenantApplication $application)
    {
        if ($application->property?->user_id !== auth()->id()) abort(403);

        if ($application->tenant_accepted_at) {
            return back()->withErrors('Tenant already accepted. Date edit disabled.');
        }

        $data = $request->validate([
            'newDate' => ['required','date','after_or_equal:today'],
            'remarks' => ['string','max:1000'],
        ]);

        $log = PropertyCommunication::create([
            'property_id'           => $application->property_id,
            'tenant_application_id' => $application->id,
            'sender_role'           => 'landlord',
            'remarks'               => $data['remarks'],
            'created_at'            => now(),
            'email_sent_at'         => now(),
            'proposed_move_in'      => $data['newDate'],
        ]);

        if ($application->tenant?->email) {
            Mail::to($application->tenant->email)->send(
                new ApplicationCommunicationMail($application, $log)
            );
        }

        return back()->with('success', 'Date Changed, message logged, and email sent to tenant.');
    }

   public function generateAgreement(Request $request, TenantApplication $application)
    {
        if ($application->property?->user_id !== auth()->id()) abort(403);

        if ($application->tenant_accepted_at) {
            return back()->withErrors('Tenant already accepted. Date edit disabled.');
        }

        // add/update by tanmay das 29-08-26: 'after_or_equal:today' was applied to every path,
        // including the "Accept requested date" buttons -- which post the tenant's own requested
        // date verbatim. Once that date passed, accepting it became impossible: the landlord got
        // "The final move on date field must be a date after or equal to today" and nothing saved,
        // which reads as the button doing nothing at all.
        //
        // A date already on the table -- the tenant's request, or anything either side proposed in
        // the communication thread -- may now be accepted even if it has since passed. A brand-new
        // date still cannot be back-dated. Checked against the database rather than a hidden
        // "this is an accept" flag, so a tampered post can't smuggle in an arbitrary past date.
        $agreedDates = PropertyCommunication::where('tenant_application_id', $application->id)
            ->whereNotNull('proposed_move_in')
            ->pluck('proposed_move_in')
            ->push($application->requested_move_in)
            ->filter()
            ->map(fn ($date) => Carbon::parse($date)->format('Y-m-d'))
            ->unique()
            ->all();

        $postedMoveIn = null;
        try {
            $postedMoveIn = Carbon::parse($request->input('final_move_on_date'))->format('Y-m-d');
        } catch (\Throwable $e) {
            // leave null -- the 'date' rule below reports the malformed value
        }

        $moveInRules = ['required', 'date'];
        if (!$postedMoveIn || !in_array($postedMoveIn, $agreedDates, true)) {
            $moveInRules[] = 'after_or_equal:today';
        }

        $data = $request->validate([
            'final_move_on_date' => $moveInRules,
            'agreement_date'     => ['required','date'],
            'remarks'            => ['required','string','max:1000'],
            // add/update by tanmay das 29-08-26: the "Upload & Submit" modal posts the final
            // agreement PDF here and it was never read -- the file was silently discarded.
            // Nullable, NOT required: three other forms on the same page post to this same
            // route without a file (the propose/counter-date forms), so requiring it here
            // would break them. The modal itself marks the input required client-side.
            'agreement_file'     => ['nullable','file','mimes:pdf','max:5120'],
        ]);

        $limit = 3;
        $sentCount = PropertyCommunication::where('property_id', $application->property_id)
            ->where('tenant_application_id', $application->id)
            ->where('sender_role', 'landlord')
            ->whereNotNull('email_sent_at')
            ->count();

        if ($sentCount >= $limit) {
            return back()->withErrors("Email/communication limit reached for landlord ({$limit} per application).");
        }

        // add/update by tanmay das 22-12-26: final rent terms are required with the agreement number, but only the
        // first time it is issued -- once set they are read-only
        $rentTerms = null;
        if (!$application->agreement_id) {
            $rentTerms = $request->validate(TenantApplication::rentTermsRules());
        }

        // add/update by tanmay das 06-10-26: shared helper -- also records who generated it and when
        $this->issueAgreementNumber($application);
        if ($rentTerms) {
            $this->applyRentTerms($application, $rentTerms);
        }

        $application->final_move_on_date   = $data['final_move_on_date'];
        $application->agreement_date       = $data['agreement_date'];

        // add/update by tanmay das 29-08-26: store the uploaded agreement alongside the tenant's
        // signed copy, using the same convention as uploadSignedAgreement() -- public disk,
        // tenants/{tenant_id}/AGREEMENT/. Setting it here means it is written by the save()
        // below, and the Agreement tab (gated on agreement_file) finally has something to show.
        // add/update by tanmay das 29-08-26: an agreement is uploaded once. If one is already on
        // file this ignores any further upload rather than replacing it -- the landlord's Agreement
        // tab offers "Resend to Tenant" instead of a second upload, and this is the server-side
        // half of that rule so a stale page or a hand-made POST can't overwrite the signed-off PDF.
        if ($request->hasFile('agreement_file') && !$application->agreement_file) {
            $file        = $request->file('agreement_file');
            $filename    = 'agreement_' . now()->format('Ymd_His') . '.' . strtolower($file->getClientOriginalExtension());
            $storagePath = 'tenants/' . $application->tenant_id . '/AGREEMENT';

            $file->storeAs($storagePath, $filename, 'public');

            $application->agreement_file          = $storagePath . '/' . $filename;
            $application->agreement_original_name = $file->getClientOriginalName();
        }
        $application->landlord_verified_by = auth()->id();
        $application->landlord_verified_at = now();
        $application->status               = 'Approved';
        // add/update by tanmay das 06-10-26: approving a tenant is choosing them -- make this the
        // property's one finalized application (clears any other), same as "Finalize Tenant"
        DB::transaction(function () use ($application) {
            $this->markFinalized($application);
            $application->save();
        });

        $log = PropertyCommunication::create([
            'property_id'           => $application->property_id,
            'tenant_application_id' => $application->id,
            'sender_role'           => 'landlord',
            'remarks'               => $data['remarks'],
            'created_at'            => now(),
            'email_sent_at'         => now(),
            'final_move_on_date'    => $data['final_move_on_date'],
            'agreement_date'        => $data['agreement_date'],
        ]);

        if ($application->agreement_id && $application->final_move_on_date) {
            $application->property->update(['property_status' => 'rented-out']); // add/update by tanmay das 29-08-26: was 'sold-out'
        }

        if ($application->tenant?->email) {
            Mail::to($application->tenant->email)->send(
                new ApplicationCommunicationMail($application, $log, 'landlord')
            );
        }

        if ($application->agreement_id && $application->final_move_on_date) {
            $this->sendCongratulationEmail($application);
            $this->notifyOtherApplicants($application);
        }

        return back()->with('success', 'Agreement generated, message logged, and emails sent.');
    }
    
    private function sendCongratulationEmail(TenantApplication $application)
    {
        if (!$application->tenant?->email) return;

        $data = [
            'tenantName' => $application->tenant->name ?? 'Tenant',
            'propertyTitle' => $application->property->property_title ?? 'Property',
            'propertyAddress' => $application->property->property_address ?? '' . $application->property->property_city ?? '' . $application->property->property_state ?? '' . $application->property->property_pin ?? '',
            'agreementId' => $application->agreement_id ?? '',
            'finalMoveDate' => optional($application->final_move_on_date)->format('M j, Y') ?? '',
            'agreementDate' => optional($application->agreement_date)->format('M j, Y') ?? '',
            'landlordName' => $application->property->user->name ?? 'Landlord',
            'applicationId' => $application->application_id ?? '',
            // add/update by tanmay das 29-08-26: direct link to the tenant's application,
            // so the email can point at the agreement file it's telling them to check
            'applicationUrl' => route('tenant.applications.show', $application),
        ];

        // add/update by tanmay das 29-08-26: was 'agreemeent_file_send' (misspelt), and no view
        // of either spelling existed -- every generate-agreement threw a 500 here, after the
        // application had already been approved and the property marked rented-out
        // add/update by tanmay das 29-08-26: attach the agreement PDF the landlord just uploaded.
        // Resolved and existence-checked here rather than inside the closure so a row pointing at
        // a missing file still sends the email (with its portal link) instead of throwing.
        $attachmentPath = null;
        $attachmentName = null;

        if ($application->agreement_file
            && Storage::disk('public')->exists($application->agreement_file)) {
            $attachmentPath = Storage::disk('public')->path($application->agreement_file);
            $attachmentName = $application->agreement_original_name
                ?: 'agreement_' . ($application->agreement_id ?: $application->id) . '.pdf';
        }

        Mail::send('emails.property_applications.agreement_file_send', $data, function ($message) use ($application, $attachmentPath, $attachmentName) {
            $message->to($application->tenant->email)
                ->subject('Check Your Final Agreement File');

            if ($attachmentPath) {
                $message->attach($attachmentPath, ['as' => $attachmentName, 'mime' => 'application/pdf']);
            }
        });
    }

    private function _rem_300526_sendCongratulationEmail(TenantApplication $application)
    {
        if (!$application->tenant?->email) return;

        $data = [
            'tenantName' => $application->tenant->name ?? 'Tenant',
            'propertyTitle' => $application->property->property_title ?? 'Property',
            'propertyAddress' => $application->property->property_address ?? '' . $application->property->property_city ?? '' . $application->property->property_state ?? '' . $application->property->property_pin ?? '',
            'agreementId' => $application->agreement_id ?? '',
            'finalMoveDate' => optional($application->final_move_on_date)->format('M j, Y') ?? '',
            'agreementDate' => optional($application->agreement_date)->format('M j, Y') ?? '',
            'landlordName' => $application->property->user->name ?? 'Landlord',
            'applicationId' => $application->application_id ?? '',
        ];

        Mail::send('emails.property_applications.congratulation', $data, function($message) use ($application) {
            $message->to($application->tenant->email)
                    ->subject('Congratulations! Your Application Has Been Approved');
        });
    }

    /**
     * Emails every other non-rejected applicant for the property that it has been rented out and their application
     * wasn't accepted. add/update by tanmay das 07-10-26: returns how many were emailed; each send is on its own
     * (one bad address can't stop the rest); the address line was built with `?? '' .` chains, which -- operator
     * precedence -- produced just the street, so it's now joined properly.
     */
    private function notifyOtherApplicants(TenantApplication $approvedApplication): int
    {
        $property = $approvedApplication->property;
        $address  = collect([$property?->property_address, $property?->property_city, $property?->property_state, $property?->property_pin])
            ->filter(fn ($part) => filled($part))->implode(', ');

        $otherApplications = TenantApplication::where('property_id', $approvedApplication->property_id)
            ->where('id', '!=', $approvedApplication->id)
            ->where('status', '!=', 'Rejected')
            ->with('tenant')
            ->get();

        $sent = 0;
        foreach ($otherApplications as $application) {
            if (!$application->tenant?->email) continue;

            $data = [
                'tenantName'      => $application->tenant->display_name ?: ($application->tenant->name ?? 'Applicant'),
                'propertyTitle'   => $property?->property_title ?? 'Property',
                'propertyAddress' => $address,
                'applicationId'   => $application->application_id ?? '',
            ];

            try {
                Mail::send('emails.property_applications.property_rented_out', $data, function ($message) use ($application) {
                    $message->to($application->tenant->email)
                            ->subject('Property rented out - your application was not accepted');
                });
                $sent++;
            } catch (\Throwable $e) {
                \Log::error('Rented-out applicant mail failed', ['application_id' => $application->id, 'error' => $e->getMessage()]);
            }
        }

        return $sent;
    }

    /**
     * add/update by tanmay das 06-10-26: "Move-in Checklist" tab. The landlord uploads only the tenant
     * insurance document here (PDF or photo, 5 MB). The old "Legal Agreement" upload was retired -- the
     * agreement flow (agreement sent -> tenant's signed copy -> agreement number) covers it; files already
     * uploaded there stay on the application and remain viewable.
     */
    public function uploadPrereqs(Request $request, TenantApplication $application)
    {
        if ($application->property?->user_id !== auth()->id()) abort(403);

        $back = redirect()->to(route('landlord.applications.show', ['application' => $application, 'tab' => 'prerequisites']));

        $validator = Validator::make($request->all(), [
            'tenant_insurance_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'tenant_insurance_file.required' => 'Please choose the tenant insurance document to upload.',
            'tenant_insurance_file.mimes'    => 'The insurance document must be a PDF or a photo (JPG/PNG).',
            'tenant_insurance_file.max'      => 'The insurance document may not be larger than 5 MB.',
        ]);
        if ($validator->fails()) {
            return $back->with('error', $validator->errors()->first());
        }

        $file = $request->file('tenant_insurance_file');
        if (!$file->isValid()) {
            return $back->with('error', 'Insurance upload failed: ' . $file->getErrorMessage());
        }

        $relativeBase = "upload/applications/{$application->tenant_id}/{$application->property_id}/prereqs";
        $this->ensurePublicDir($relativeBase);
        [$filename] = $this->buildPublicUploadName($file, 'tenant-insurance');
        $file->move(public_path($relativeBase), $filename);

        // earlier files are left on disk; the application points at the newest one
        $application->tenant_insurance_file = $relativeBase . '/' . $filename;
        $application->save();

        PropertyCommunication::create([
            'property_id'           => $application->property_id,
            'tenant_application_id' => $application->id,
            'sender_role'           => 'landlord',
            'remarks'               => 'Landlord uploaded the tenant insurance document.',
            'created_at'            => now(),
        ]);

        return $back->with('success', 'Tenant insurance document uploaded.');
    }

    /** add/update by tanmay das 06-10-26: remove the tenant insurance document (Move-in Checklist tab) */
    public function removeInsurance(TenantApplication $application)
    {
        if ($application->property?->user_id !== auth()->id()) abort(403);

        $back = redirect()->to(route('landlord.applications.show', ['application' => $application, 'tab' => 'prerequisites']));
        $path = $application->tenant_insurance_file;
        if (!$path) {
            return $back->with('error', 'There is no insurance document to remove.');
        }

        $application->tenant_insurance_file = null;
        $application->save();

        // only ever delete inside this application's own prereqs folder
        $folder = "upload/applications/{$application->tenant_id}/{$application->property_id}/prereqs/";
        if (str_starts_with($path, $folder) && !str_contains($path, '..') && is_file(public_path($path))) {
            @unlink(public_path($path));
        }

        PropertyCommunication::create([
            'property_id'           => $application->property_id,
            'tenant_application_id' => $application->id,
            'sender_role'           => 'landlord',
            'remarks'               => 'Landlord removed the tenant insurance document.',
            'created_at'            => now(),
        ]);

        return $back->with('success', 'Tenant insurance document removed.');
    }

    public function downloadAgreement(Request $request, TenantApplication $application)
    {
        if ($application->property?->user_id !== auth()->id()) abort(403);

        $disposition = $request->boolean('inline') ? 'inline' : 'attachment'; // add/update by tanmay das 06-10-26

        if ($request->query('type') === 'signed') {
            if (!$application->signed_agreement_file || !Storage::disk('public')->exists($application->signed_agreement_file)) abort(404, 'Signed agreement file not found.');
            return Storage::disk('public')->response($application->signed_agreement_file,
                'signed_agreement_' . ($application->agreement_id ?: $application->application_id) . '.pdf', [], $disposition);
        }

        // add/update by tanmay das 06-10-26: the tenant's filled-in move-in inspection report
        if ($request->query('type') === 'inspection') {
            if (!$application->inspection_report_file || !Storage::disk('public')->exists($application->inspection_report_file)) abort(404, 'Inspection report not found.');
            return Storage::disk('public')->response($application->inspection_report_file,
                $application->inspection_report_original_name ?: basename($application->inspection_report_file), [], $disposition);
        }

        if (!$application->agreement_file || !Storage::disk('public')->exists($application->agreement_file)) abort(404, 'Agreement file not found.');

        // add/update by tanmay das 06-10-26: keep the file's real extension (an agreement can be Word),
        // and ?inline=1 opens it in the browser -- used by the View link in the Finalize modal
        $name = $application->agreement_original_name
            ?: 'agreement_' . $application->agreement_id . '.' . (pathinfo($application->agreement_file, PATHINFO_EXTENSION) ?: 'pdf');

        return Storage::disk('public')->response($application->agreement_file, $name, [], $disposition);
    }

    /**
     * POST /landlord/applications/{application}/resend-agreement
     *
     * add/update by tanmay das 29-08-26: re-sends the agreement email (with the PDF attached) to
     * the tenant. It does NOT re-upload, re-approve, or touch any date -- the application's state
     * is already final by the time this button exists.
     */
    public function resendAgreement(TenantApplication $application)
    {
        if ($application->property?->user_id !== auth()->id()) abort(403);

        if (!$application->agreement_file
            || !Storage::disk('public')->exists($application->agreement_file)) {
            return back()->withErrors('There is no agreement file on record to resend.');
        }

        if (!$application->tenant?->email) {
            return back()->withErrors('This tenant has no email address on record.');
        }

        $this->sendCongratulationEmail($application);

        return back()->with('success', 'Agreement email resent to '.$application->tenant->email.'.');
    }

    public function generateAgreementId(Request $request, TenantApplication $application)
    {
        if ($application->property?->user_id !== auth()->id()) abort(403);

        // add/update by tanmay das 22-12-26: final rent terms are entered together with the agreement number
        $rentTerms = $request->validate([
            'accepted_signed_copy' => ['accepted'],
        ] + TenantApplication::rentTermsRules());

        if ($application->agreement_id) {
            return back()->withErrors('Agreement ID already generated.')->with('error', 'Agreement ID already generated.');
        }

        // add/update by tanmay das 06-10-26: the number is issued only once the tenant has uploaded the
        // signed copy and the landlord has checked it. Generating it approves this tenant: the application
        // becomes Approved and the finalized one for the property (which also locks "Finalize Tenant").
        if (!$application->signed_agreement_file || !Storage::disk('public')->exists($application->signed_agreement_file)) {
            return back()->withErrors('The tenant has not uploaded the signed agreement yet.')->with('error', 'The tenant has not uploaded the signed agreement yet.');
        }

        $candidate = DB::transaction(function () use ($application, $rentTerms) {
            $candidate = $this->issueAgreementNumber($application);
            $this->applyRentTerms($application, $rentTerms); // add/update by tanmay das 22-12-26
            $this->markFinalized($application);
            $application->status               = 'Approved';
            $application->landlord_verified_by = auth()->id();
            $application->landlord_verified_at = now();
            $application->save();

            return $candidate;
        });

        $log = PropertyCommunication::create([
            'property_id'           => $application->property_id,
            'tenant_application_id' => $application->id,
            'sender_role'           => 'landlord',
            'remarks'               => 'Agreement ID ' . $candidate . ' has been generated for your application.',
            'created_at'            => now(),
            'email_sent_at'         => now(),
            'final_move_on_date'    => $application->final_move_on_date,
            'agreement_date'        => $application->agreement_date,
        ]);

        if ($application->agreement_id && $application->final_move_on_date) {
            $application->property->update(['property_status' => 'rented-out']); // add/update by tanmay das 29-08-26: was 'sold-out'
        }

        // add/update by tanmay das 07-10-26: three emails, each on its own so one failure can't stop the others (the
        // number is already saved, so a mail failure is logged and never 500s):
        //   1. the tenant -- their agreement is final, with the agreement ID (replaces the generic communication mail
        //      and the old "Check Your Final Agreement File" mail this used to send)
        //   2. every other applicant for the property -- it's rented out, their application wasn't accepted
        //   3. the landlord -- which tenant the final agreement is with (and how many others were told)
        $application->loadMissing('tenant', 'property.user');
        $tenantName   = trim((string) ($application->tenant?->display_name ?: $application->tenant?->name));
        $landlord     = $application->property?->user;
        $landlordName = trim((string) ($landlord?->display_name ?: $landlord?->name));

        if ($application->tenant?->email) {
            try {
                Mail::to($application->tenant->email)->send(new \App\Mail\TenantAgreementFinalizedMail($application, $tenantName, $landlordName));
            } catch (\Throwable $e) {
                \Log::error('Agreement finalized tenant mail failed', ['application_id' => $application->id, 'error' => $e->getMessage()]);
            }
        }

        $notified = $this->notifyOtherApplicants($application);

        if ($landlord?->email) {
            try {
                Mail::to($landlord->email)->send(new \App\Mail\LandlordAgreementFinalizedMail($application, $landlordName, $tenantName, $notified));
            } catch (\Throwable $e) {
                \Log::error('Agreement finalized landlord mail failed', ['application_id' => $application->id, 'error' => $e->getMessage()]);
            }
        }

        return back()->with('success', 'Agreement ID generated: ' . $candidate . '. The tenant, you and ' . $notified
            . ' other applicant' . ($notified === 1 ? '' : 's') . ' have been emailed.');
    }

    public function uploadSignedAgreement(Request $request, TenantApplication $application)
    {
        if ((int) Auth::id() !== (int) $application->tenant_id) abort(403);

        // add/update by tanmay das 28-10-26: once the landlord has issued the agreement number the signed copy they
        // reviewed is final -- no re-upload (the button is hidden too). Checked before validation/storage, so
        // nothing is written.
        if ($application->agreement_id) {
            return redirect()->route('tenant.applications.show', ['application' => $application, 'tab' => 'agreement'])
                ->with('error', 'Your agreement number has already been issued, so the signed copy can no longer be changed. Please contact support if it needs correcting.');
        }

        $request->validate([
            'signed_agreement_file' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $file     = $request->file('signed_agreement_file');
        $ext      = strtolower($file->getClientOriginalExtension());
        $filename = 'signed_agreement_' . now()->format('Ymd_His') . '.' . $ext;

        $storagePath = 'tenants/' . $application->tenant_id . '/AGREEMENT';
        $file->storeAs($storagePath, $filename, 'public');

        $application->signed_agreement_file = $storagePath . '/' . $filename;
        // add/update by tanmay das 28-10-26: no separate Save step any more -- the upload is the submission
        $application->agreement_submitted_at = now();
        // add/update by tanmay das 28-10-26: upload time + the zone the tenant uploaded from (browser-posted;
        // NULL when missing/invalid, then the tenant's province zone is used for display)
        $application->signed_agreement_uploaded_at = now();
        $application->signed_agreement_timezone = \App\Services\TimezoneService::postedTimezone($request, 'upload_tz');
        $application->save();

        PropertyCommunication::create([
            'property_id'           => $application->property_id,
            'tenant_application_id' => $application->id,
            'sender_role'           => 'Tenant',
            'remarks'               => 'Tenant uploaded signed agreement copy, check Agreement tab.',
            'created_at'            => now(),
            'email_sent_at'         => now(),
        ]);

        // add/update by tanmay das 28-10-26: the landlord is emailed on the upload again (the Save button was
        // removed). The upload is already stored, so a mail failure is logged and never undoes it.
        $application->loadMissing('property.user');
        $landlord = $application->property?->user;
        $mailed = false;
        if ($landlord?->email) {
            try {
                $tenant = Auth::user();
                Mail::to($landlord->email)->send(new \App\Mail\LandlordSignedAgreementReceivedMail(
                    $application,
                    trim((string) ($landlord->display_name ?: $landlord->name)),
                    trim((string) ($tenant->display_name ?: $tenant->name)),
                    Storage::disk('public')->path($application->signed_agreement_file)
                ));
                $mailed = true;
            } catch (\Throwable $e) {
                \Log::error('Signed agreement landlord mail failed', ['application_id' => $application->id, 'error' => $e->getMessage()]);
            }
        }

        return back()->with('success', $mailed
            ? 'Signed agreement uploaded and sent to your landlord.'
            : 'Signed agreement uploaded. Your landlord can see it on the application.'); // add/update by tanmay das 28-10-26
    }

    private function sendAgreementFileSendEmail(TenantApplication $application)
    {
        if (!$application->tenant?->email) return;

        $data = [
            'tenantName' => $application->tenant->name ?? 'Tenant',
            'propertyTitle' => $application->property->property_title ?? 'Property',
            'propertyAddress' => $application->property->property_address ?? '' . $application->property->property_city ?? '' . $application->property->property_state ?? '' . $application->property->property_pin ?? '',
            'agreementId' => $application->agreement_id ?? '',
            'finalMoveDate' => optional($application->final_move_on_date)->format('M j, Y') ?? '',
            'agreementDate' => optional($application->agreement_date)->format('M j, Y') ?? '',
            'landlordName' => $application->property->user->name ?? 'Landlord',
            'applicationId' => $application->application_id ?? '',
        ];

        Mail::send('emails.property_applications.congratulation', $data, function ($message) use ($application) {
            $message->to($application->tenant->email)
                ->subject('Congratulations! Your Application Has Been Approved');
        });
    }
    
    
}