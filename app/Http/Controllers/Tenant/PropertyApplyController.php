<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\TenantApplication;
use App\Models\TenantDocument;
use App\Models\Property;
use App\Models\Province;
use App\Models\RequiredDocument;
use Carbon\Carbon;
use App\Models\PropertyCommunication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\TenantNewApplicationMail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage; // add/update by tanmay das 29-08-26

class PropertyApplyController extends Controller
{
    /** Ensure a folder under public/ exists. Returns absolute path. */
    private function ensurePublicDir(string $relative): string
    {
        $dir = public_path(trim($relative, '/'));
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    /** Build a safe, unique filename; returns [$filename, $ext] */
    private function buildPublicUploadName(\Illuminate\Http\UploadedFile $file, string $prefix = 'application_file'): array
    {
        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext      = strtolower($file->getClientOriginalExtension());
        $base     = Str::limit(Str::slug($original, '-'), 80, '');
        $stamp    = now()->format('YmdHis');
        $rand     = Str::random(6);
        $filename = "{$prefix}_{$stamp}_{$base}_{$rand}.{$ext}";
        return [$filename, $ext];
    }

    private function generateApplicationId(): string
    {
        $date   = now()->format('dmy');
        $prefix = "ASR-PA-{$date}-";

        return DB::transaction(function () use ($prefix) {
            $max = DB::table('tenant_applications')
                ->whereNotNull('application_id')
                ->lockForUpdate()
                ->selectRaw("MAX(CAST(RIGHT(application_id, 6) AS UNSIGNED)) as max_seq")
                ->value('max_seq');

            $next = ((int) $max) + 1;
            return $prefix . str_pad((string)$next, 6, '0', STR_PAD_LEFT);
        });
    }

    // GET /tenant/properties/{property}/apply
    public function create(Property $property)
    {
        // Only approved properties are visible already in your tenant flow
        $tenantId = auth()->id();

        $docState = $this->prepareDocState($tenantId);

        // Calculate min and max move-in dates based on property availability
        $availableFrom = $property->available_from ? Carbon::parse($property->available_from) : now();
        $minDate = $availableFrom->copy()->format('Y-m-d');
        // $maxDate = $availableFrom->copy()->addMonths(3)->format('Y-m-d');

        // add/update by tanmay das 01-08-26
        $requiredDocuments = RequiredDocument::forContext(RequiredDocument::CONTEXT_TENANT_APPLICATION)
            ->active()->ordered()->get();
        $consentItems = RequiredDocument::forContext(RequiredDocument::CONTEXT_TENANT_CONSENT)
            ->active()->ordered()->get();

        // add/update by tanmay das 15-08-26: the tenancy-forms card is labelled per province
        // (OREA in Ontario, AREA in Alberta, ...) off the property's own province.
        $leaseForms = Province::formLabelsFor($property->property_state);

        // add/update by tanmay das 17-08-26: the blank form the admin uploaded for this province
        // (Leasing Forms tab), offered as a download beside each upload label. Resolved here
        // rather than in the Blade, and only when the file really is on disk -- a row pointing at
        // a deleted file must not render a broken link.
        foreach ([1, 2] as $slot) {
            $stored = $leaseForms['form_'.$slot.'_file'] ?? null;
            $leaseForms['form_'.$slot.'_url'] = Province::leaseFormExists($stored)
                ? Province::leaseFormUrl($stored)
                : null;
            $leaseForms['form_'.$slot.'_filename'] = $stored ? basename($stored) : null;
        }

        return view('tenant.property_applications.create', [
            'property'      => $property,
            'docState'      => $docState,
            'freshnessDays' => 30,
            'minDate'       => $minDate,
            // 'maxDate'       => $maxDate,
            'availableFrom' => $availableFrom,
            'requiredDocuments' => $requiredDocuments,
            'consentItems' => $consentItems,
            'leaseForms'   => $leaseForms,
        ]);
    }

public function store(Request $request, Property $property)
{
    $tenantId   = auth()->id();
    $docState   = $this->prepareDocState($tenantId);
    $mustUpload = $docState['must_upload'];

    $availableFrom = $property->available_from ? Carbon::parse($property->available_from) : now();
    $minDate = $availableFrom->copy()->format('Y-m-d');

    if ($request->has_pets == 1 && !$property->pet_friendly) {
        return back()
            ->withInput()
            ->withErrors(['has_pets' => 'This property is NOT pet friendly. You cannot apply with pets.']);
    }

    // add/update by tanmay das 17-08-26: the second tenancy form is only collected in provinces
    // that have a lease_form_2_label configured. Everywhere else the view doesn't render that
    // upload at all, so requiring it would make the form impossible to submit.
    $provinceLabels = Province::formLabelsFor($property->property_state);
    $collectsForm2  = $provinceLabels['form_2_enabled'];

    $rules = [

        'total_occupants' => ['required', 'integer', 'min:1', 'max:20'],
        'adults' => ['required', 'integer', 'min:1'],
        'minors' => ['nullable', 'integer', 'min:0'],
        'has_pets' => ['required', 'boolean'],
        'pet_types' => ['required_if:has_pets,1', 'nullable', 'string', 'max:100'],


        'requested_move_in' => ['required', 'date', 'after_or_equal:' . $minDate],
        'remarks'           => ['nullable', 'string', 'max:100'],
        // add/update by tanmay das 11-07-26
        'bi_weekly'         => ['required', 'numeric', 'min:0'],
        'orea_410_form'     => ['required', 'file', 'mimes:pdf', 'max:2048'],
        // add/update by tanmay das 17-08-26: required only where the province collects it
        'orea_400_form'     => [$collectsForm2 ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:2048'],
        // add/update by tanmay das 15-08-26: province form labels posted by the hidden inputs
        // on the forms card. max:191 matches the column length (Schema::defaultStringLength).
        'lease_form_card_label' => ['nullable', 'string', 'max:191'],
        'lease_form_1_label'    => ['nullable', 'string', 'max:191'],
        'lease_form_2_label'    => ['nullable', 'string', 'max:191'],
        // add/update by tanmay das 01-08-26: this checkbox only renders when the property
        // has an uploaded lease agreement (see the @if($property->agreement_file_path) in
        // the view) -- was unconditionally 'required' before, which would have blocked
        // every application on a property with no agreement file, since the field would
        // never be present to submit
        'agreement_consent' => $property->agreement_file_path ? ['required', 'accepted'] : ['nullable'],
    ];


    if (!$property->pet_friendly) {
        $rules['has_pets'] = ['required', 'in:0'];
        $rules['pet_types'] = ['nullable'];
    }

    // add/update by tanmay das 29-08-26: the two ID proofs also accept a photo of the document
    // (JPG/PNG) capped at 1MB, since tenants photograph a licence/passport rather than scan it.
    // Every other document on this form stays PDF-only at 2MB. The 1MB image cap is enforced by
    // the closure below rather than a plain max:1024, so a PDF ID proof keeps the same 2MB
    // allowance as the rest of the form.
    $imageIdProofFields = ['id_proof_1', 'id_proof_2'];
    $imageMaxKb = 1024;

    $imageSizeRule = function (string $attribute, $value, $fail) use ($imageMaxKb) {
        if (!$value instanceof \Illuminate\Http\UploadedFile || !$value->isValid()) {
            return;
        }

        // getMimeType() reads the file's real content, not the client-supplied type.
        if (!str_starts_with((string) $value->getMimeType(), 'image/')) {
            return;
        }

        if ($value->getSize() > $imageMaxKb * 1024) {
            $fail('The image must not be larger than 1MB. Upload a smaller image, or a PDF of up to 2MB.');
        }
    };

    foreach ($mustUpload as $field => $required) {
        if (in_array($field, $imageIdProofFields, true)) {
            $rules[$field] = [
                $required ? 'required' : 'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:2048',
                $imageSizeRule,
            ];
            continue;
        }

        $rules[$field] = [$required ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:2048'];
    }

    $validated = $request->validate($rules, [
        // add/update by tanmay das 29-08-26: the default wording lists the extensions but not
        // the differing size caps, which is the part tenants get wrong.
        'id_proof_1.mimes' => 'ID Proof 1 must be a PDF (max 2MB) or a JPG/PNG image (max 1MB).',
        'id_proof_2.mimes' => 'ID Proof 2 must be a PDF (max 2MB) or a JPG/PNG image (max 1MB).',
        // an image over 2MB trips max:2048 before the closure, and "2048 kilobytes" would
        // misstate the 1MB cap that actually applies to it
        'id_proof_1.max'   => 'ID Proof 1 is too large. An image must be 1MB or less; a PDF may be up to 2MB.',
        'id_proof_2.max'   => 'ID Proof 2 is too large. An image must be 1MB or less; a PDF may be up to 2MB.',
    ]);

    // add/update by tanmay das 01-08-26
    $acknowledgedDocs = RequiredDocument::ensureAcknowledged($request, RequiredDocument::CONTEXT_TENANT_APPLICATION);
    $acknowledgedConsents = RequiredDocument::ensureAcknowledged($request, RequiredDocument::CONTEXT_TENANT_CONSENT, 'consent_item_ids');

    $validated['minors'] = $request->minors ?? ($validated['total_occupants'] - $validated['adults']);

    // add/update by tanmay das 15-08-26: hidden inputs are client-editable, so fall back to the
    // province's own labels whenever a posted one is missing -- an application always ends up
    // with the same wording the page renders for that property's province.
    // 17-08-26: the second label stays null when the province doesn't collect that form, so the
    // detail pages can tell "never asked for" apart from "asked for and not provided".
    $formLabels = [
        'lease_form_card_label' => trim((string) ($validated['lease_form_card_label'] ?? '')) ?: $provinceLabels['card'],
        'lease_form_1_label'    => trim((string) ($validated['lease_form_1_label'] ?? '')) ?: $provinceLabels['form_1'],
        'lease_form_2_label'    => $collectsForm2
            ? (trim((string) ($validated['lease_form_2_label'] ?? '')) ?: $provinceLabels['form_2'])
            : null,
    ];

    if (!$property->pet_friendly) {
        $validated['pet_types'] = null;
    }

    $baseRelative = "upload/applications/{$tenantId}/{$property->id}";
    $this->ensurePublicDir($baseRelative);

    $saveToPublic = function (string $input, string $subfolder, string $namePrefix) use ($request, $baseRelative) {
        if (!$request->hasFile($input)) return null;

        $file = $request->file($input);
        if (!$file->isValid()) {
            abort(422, strtoupper($input) . ' upload failed: ' . $file->getErrorMessage());
        }

        $relativeDir = "{$baseRelative}/{$subfolder}";
        $this->ensurePublicDir($relativeDir);

        [$filename] = $this->buildPublicUploadName($file, $namePrefix);
        $file->move(public_path($relativeDir), $filename);

        return "{$relativeDir}/{$filename}";
    };

    $app = DB::transaction(function () use ($request, $property, $tenantId, $docState, $saveToPublic, $validated, $formLabels) {
        $app = new TenantApplication();
        $app->tenant_id         = $tenantId;
        $app->property_id       = $property->id;
        $app->requested_move_in = $validated['requested_move_in'];
        $app->remarks           = $validated['remarks'] ?? null;
        // add/update by tanmay das 11-07-26
        $app->bi_weekly         = $validated['bi_weekly'];
        $app->status            = 'Pending';
        $app->submitted_at      = now();
        // add/update by tanmay das 18-07-26
        $app->submission_timezone = \App\Services\TimezoneService::resolveRequestTimezone($request, 'submission_tz');

        // add/update by tanmay das 01-08-26
        $app->lease_agreement_consent = (bool) $property->agreement_file_path;
        $app->lease_agreement_consented_at = $property->agreement_file_path ? now() : null;

        $app->total_occupants   = $validated['total_occupants'];
        $app->adults            = $validated['adults'];
        $app->minors            = $validated['minors'];
        $app->has_pets          = $validated['has_pets'];
        $app->pet_types         = $validated['pet_types'] ?? null;

        $app->application_id    = $this->generateApplicationId();

        $app->orea_410_form     = $saveToPublic('orea_410_form', 'orea_410', 'orea_410');
        $app->orea_400_form     = $saveToPublic('orea_400_form', 'orea_400', 'orea_400');

        // add/update by tanmay das 15-08-26
        // add/update by tanmay das 17-08-26: renamed orea_form_* -> lease_form_*
        $app->lease_form_card_label = $formLabels['lease_form_card_label'];
        $app->lease_form_1_label    = $formLabels['lease_form_1_label'];
        $app->lease_form_2_label    = $formLabels['lease_form_2_label'];

        // Pre-fill-or-replace the optional docs with freshness logic
        foreach ($docState['prefill_paths'] as $field => $prefillPath) {
            $uploaded    = $saveToPublic($field, $field, $field);
            $app->$field = $uploaded ?: $prefillPath;
        }

        $app->save();

        return $app;
    });

    // add/update by tanmay das 01-08-26: snapshot which checklist items and consents
    // were acknowledged at submit time, for admin's future reference
    RequiredDocument::persistAcknowledgments($app, $acknowledgedDocs);
    RequiredDocument::persistAcknowledgments($app, $acknowledgedConsents);

    PropertyCommunication::create([
        'property_id' => $app->property_id,
        'tenant_application_id' => $app->id,
        'sender_role' => 'Tenant',
        'remarks' => $app->remarks,
        'created_at' => now(),
        'email_sent_at' => now(),
        'proposed_move_in' => $app->requested_move_in,
    ]);

    if ($property->user?->email) {
        Mail::to($property->user->email)->send(new TenantNewApplicationMail($app));
    }

    return redirect()
        ->route('tenant.applications.show', $app)
        ->with('success', 'Application submitted!');
}

    // GET /tenant/applications/{application}
    public function show(TenantApplication $application)
    {
        $this->authorizeTenantView($application);

        // Load property with its landlord for display
        // add/update by tanmay das 01-08-26
        $application->load(['property', 'property.user', 'requiredDocumentAcknowledgments']);

        // add/update by tanmay das 06-10-26: consent shown in the "Upload Inspection Report" popup (admin-managed)
        $inspectionAckItems = RequiredDocument::forContext(RequiredDocument::CONTEXT_TENANT_INSPECTION_REPORT)->active()->ordered()->get();
        $inspectionConsent  = $application->latestInspectionConsent();

        // add/update by tanmay das 28-10-26: the blank move-in inspection form admin uploaded (admin/acknowledgement-details
        // -> Move-in Inspection Form), shown on the Move-in tab -- only when the file is on disk
        $inspectionFormPath = \App\Support\Settings::get('MOVE_IN_INSPECTION_FILE');
        $inspectionFormUrl  = \App\Support\Settings::moveInInspectionPath() ? \App\Models\Province::leaseFormUrl($inspectionFormPath) : null;
        $inspectionFormName = $inspectionFormUrl ? basename((string) $inspectionFormPath) : null;

        // add/update by tanmay das 22-12-26: rent payment reporting -- months whose grace period ended are recorded first,
        // then the month-by-month history for this application
        $rentConsent = \App\Models\RentReportingConsent::where('application_id', $application->id)->first();
        if ($rentConsent?->isApproved()) {
            \App\Services\RentPaymentScheduleService::autoMarkPaid($rentConsent, $application);
        }
        $rentRecords = \App\Models\RentPaymentRecord::where('application_id', $application->id)->orderBy('period')->get();

        return view('tenant.property_applications.show', compact('application', 'inspectionAckItems', 'inspectionConsent', 'inspectionFormUrl', 'inspectionFormName', 'rentConsent', 'rentRecords'));
    }

    /**
     * GET /tenant/applications/{application}/download-agreement[?type=signed]
     *
     * add/update by tanmay das 29-08-26: the route tenant.applications.download-agreement pointed
     * here and the Agreement tab already linked to it, but this method did not exist -- following
     * either link would have thrown. Mirrors Landlord\PropertyApplicationReviewController::
     * downloadAgreement(), with the tenant ownership check instead of the landlord one.
     */
    public function downloadAgreement(Request $request, TenantApplication $application)
    {
        $this->authorizeTenantView($application);

        if ($request->query('type') === 'signed') {
            $path = $application->signed_agreement_file;
            $name = 'signed_agreement_' . ($application->agreement_id ?: $application->id) . '.pdf';
        } elseif ($request->query('type') === 'inspection') { // add/update by tanmay das 06-10-26
            $path = $application->inspection_report_file;
            $name = $application->inspection_report_original_name ?: basename((string) $path);
        } else {
            $path = $application->agreement_file;
            $name = $application->agreement_original_name
                ?: 'agreement_' . ($application->agreement_id ?: $application->id) . '.pdf';
        }

        // the column is set but the file is gone is a 404 too, not a stack trace
        if (!$path || !Storage::disk('public')->exists($path)) {
            abort(404, 'Agreement file not found.');
        }

        return Storage::disk('public')->response($path, $name, [], $request->boolean('inline') ? 'inline' : 'attachment');
    }

    /**
     * add/update by tanmay das 06-10-26: the tenant changes the final move-in date from the Agreement tab.
     * Allowed while the agreement is out for signing -- not once the landlord has issued the agreement
     * number, and not after the tenant accepted. Logged in the application's communication thread.
     */
    public function changeMoveInDate(Request $request, TenantApplication $application)
    {
        $this->authorizeTenantView($application);

        if (!$application->agreement_file || $application->agreement_id || $application->tenant_accepted_at) {
            return back()->with('error', 'The move-in date can no longer be changed for this application.');
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'final_move_on_date' => ['required', 'date', 'after_or_equal:today'],
        ], [], ['final_move_on_date' => 'move-in date']);
        if ($validator->fails()) {
            return redirect()->to(route('tenant.applications.show', ['application' => $application, 'tab' => 'movein']))
                ->with('error', $validator->errors()->first());
        }

        $old = optional($application->final_move_on_date)->format('d M Y') ?? '—';
        $application->final_move_on_date = $validator->validated()['final_move_on_date'];
        $application->movein_submitted_at = null; // add/update by tanmay das 14-10-26: the Move-in tab needs "Save" again
        $application->save();

        if ($old !== $application->final_move_on_date->format('d M Y')) {
            PropertyCommunication::create([
                'property_id'           => $application->property_id,
                'tenant_application_id' => $application->id,
                'sender_role'           => 'Tenant',
                'remarks'               => 'Tenant changed the move-in date from ' . $old . ' to ' . $application->final_move_on_date->format('d M Y') . '.',
                'created_at'            => now(),
                'final_move_on_date'    => $application->final_move_on_date,
            ]);
        }

        return redirect()->to(route('tenant.applications.show', ['application' => $application, 'tab' => 'movein']))
            ->with('success', 'Move-in date updated to ' . $application->final_move_on_date->format('d M Y') . '.');
    }

    /**
     * add/update by tanmay das 06-10-26: the tenant deletes their own upload from the Agreement tab --
     * {type} = signed (signed agreement) | inspection (move-in inspection report). Allowed until the landlord
     * issues the agreement number (or the tenant accepted). The file is removed from disk (only inside this
     * tenant's AGREEMENT folder) and the agreement goes back to "not saved". The landlord's own agreement
     * file is not deletable here.
     */
    public function deleteUpload(TenantApplication $application, string $type)
    {
        $this->authorizeTenantView($application);
        // add/update by tanmay das 14-10-26: the inspection report lives on the Move-in tab now
        $back = redirect()->to(route('tenant.applications.show', ['application' => $application, 'tab' => $type === 'inspection' ? 'movein' : 'agreement']));

        if ($application->agreement_id || $application->tenant_accepted_at) {
            return $back->with('error', 'Files can no longer be deleted once the agreement number has been issued.');
        }
        // add/update by tanmay das 28-10-26: the inspection report is final 3 days after its first upload
        if ($type === 'inspection' && !$application->canUploadInspectionReport()) {
            return $back->with('error', 'The inspection report can no longer be changed.');
        }

        [$column, $label, $extra] = $type === 'inspection'
            ? ['inspection_report_file', 'move-in inspection report', ['inspection_report_original_name' => null, 'inspection_report_uploaded_at' => null, 'inspection_report_timezone' => null]]
            : ['signed_agreement_file', 'signed agreement', []];

        $path = $application->{$column};
        if (!$path) {
            return $back->with('error', 'There is no ' . $label . ' to delete.');
        }

        // add/update by tanmay das 14-10-26: only the tab the file belongs to goes back to "not saved"
        $savedColumn = $type === 'inspection' ? 'movein_submitted_at' : 'agreement_submitted_at';
        $application->forceFill([$column => null, $savedColumn => null] + $extra)->save();

        // only ever delete inside this tenant's AGREEMENT folder -- the column is never trusted as a free path
        $folder = 'tenants/' . $application->tenant_id . '/AGREEMENT/';
        if (str_starts_with($path, $folder) && !str_contains($path, '..')) {
            Storage::disk('public')->delete($path);
        }

        PropertyCommunication::create([
            'property_id'           => $application->property_id,
            'tenant_application_id' => $application->id,
            'sender_role'           => 'Tenant',
            'remarks'               => 'Tenant deleted the uploaded ' . $label . '.',
            'created_at'            => now(),
        ]);

        return $back->with('success', ucfirst($label) . ' deleted. Upload a new one and press Save.');
    }

    /**
     * add/update by tanmay das 06-10-26: "Save" on the Agreement tab. Each upload already saves on its own;
     * this confirms the set is complete (the signed agreement is required, the inspection report is optional
     * because it is filled in on move-in day), records agreement_submitted_at and tells the tenant via a
     * popup what was saved. Logged in the communication thread for the landlord.
     */
    public function submitAgreement(Request $request, TenantApplication $application)
    {
        $this->authorizeTenantView($application);
        // add/update by tanmay das 14-10-26: the Move-in tab has its own Save (section=movein) -- it needs the
        // inspection report as well, and returns to that tab
        $isMoveIn = $request->input('section') === 'movein';
        $back = redirect()->to(route('tenant.applications.show', ['application' => $application, 'tab' => $isMoveIn ? 'movein' : 'agreement']));

        if (!$application->agreement_file) {
            return $back->with('error', 'Your landlord has not sent the agreement yet.');
        }
        if (!$application->signed_agreement_file || !Storage::disk('public')->exists($application->signed_agreement_file)) {
            return $back->with('error', $isMoveIn
                ? 'Please upload your signed agreement on the Agreement tab first.'
                : 'Please upload your signed agreement before saving.');
        }
        // add/update by tanmay das 14-10-26: the Agreement tab saves once; a re-upload of the signed copy clears
        // agreement_submitted_at and opens it again
        if (!$isMoveIn && $application->agreement_submitted_at) {
            return $back->with('error', 'Your agreement is already saved. Re-upload the signed copy if you need to save it again.');
        }
        if ($isMoveIn && (!$application->inspection_report_file || !Storage::disk('public')->exists($application->inspection_report_file))) {
            return $back->with('error', 'Please upload the move-in inspection report before saving.');
        }

        // add/update by tanmay das 14-10-26: the Move-in tab has its own saved state (movein_submitted_at) and,
        // like the Agreement tab, saves once until the inspection report is re-uploaded
        if ($isMoveIn && $application->movein_submitted_at) {
            return $back->with('error', 'Your move-in details are already saved. Re-upload the inspection report if you need to save again.');
        }

        $moveInDate = optional($application->final_move_on_date)->format('d M Y') ?? '-';
        if ($isMoveIn) {
            $application->movein_submitted_at = now();
            $remarks    = 'Tenant saved the move-in details: inspection report uploaded, move-in date ' . $moveInDate . '.';
            $savedItems = ['Move-in inspection report uploaded', 'Move-in date: ' . $moveInDate];
        } else {
            $application->agreement_submitted_at = now();
            $remarks    = 'Tenant saved the agreement: signed copy uploaded.';
            $savedItems = ['Signed agreement uploaded'];
        }
        $application->save();

        PropertyCommunication::create([
            'property_id'           => $application->property_id,
            'tenant_application_id' => $application->id,
            'sender_role'           => 'Tenant',
            'remarks'               => $remarks,
            'created_at'            => now(),
            'final_move_on_date'    => $application->final_move_on_date,
        ]);

        // add/update by tanmay das 14-10-26: email the landlord on Save (was on upload). The save is already
        // stored, so a mail failure is logged and never undoes it.
        $application->loadMissing('property.user');
        $landlord = $application->property?->user;
        if ($landlord?->email) {
            try {
                $tenant       = auth()->user();
                $landlordName = trim((string) ($landlord->display_name ?: $landlord->name));
                $tenantName   = trim((string) ($tenant->display_name ?: $tenant->name));
                if ($isMoveIn) {
                    Mail::to($landlord->email)->send(new \App\Mail\LandlordInspectionReportReceivedMail(
                        $application,
                        $landlordName,
                        $tenantName,
                        Storage::disk('public')->path($application->inspection_report_file),
                        $application->inspection_report_original_name,
                        $application->latestInspectionConsent()->pluck('label')->all()
                    ));
                } else {
                    Mail::to($landlord->email)->send(new \App\Mail\LandlordSignedAgreementReceivedMail(
                        $application,
                        $landlordName,
                        $tenantName,
                        Storage::disk('public')->path($application->signed_agreement_file)
                    ));
                }
                $savedItems[] = 'Your landlord has been notified by email';
            } catch (\Throwable $e) {
                \Log::error(($isMoveIn ? 'Inspection report' : 'Signed agreement') . ' landlord mail failed', ['application_id' => $application->id, 'error' => $e->getMessage()]);
            }
        }

        return $back->with('agreement_saved', $savedItems);
    }

    /**
     * add/update by tanmay das 06-10-26: the tenant uploads the filled-in move-in inspection report
     * (Agreement tab). The landlord views it from the applicants card. Re-uploading replaces it on the
     * application; earlier files stay on disk.
     */
    public function uploadInspectionReport(Request $request, TenantApplication $application)
    {
        $this->authorizeTenantView($application);

        if (!$application->agreement_file) {
            return back()->with('error', 'You can upload the inspection report once your landlord has sent the agreement.');
        }

        // add/update by tanmay das 28-10-26: re-upload only within 3 days of the first upload (checked before
        // validation/storage, so nothing is written)
        if (!$application->canUploadInspectionReport()) {
            return redirect()->to(route('tenant.applications.show', ['application' => $application, 'tab' => 'movein']))
                ->with('error', 'The inspection report can only be re-uploaded within ' . TenantApplication::INSPECTION_REUPLOAD_DAYS
                    . ' days of the first upload, so it can no longer be changed. Please contact support if it needs correcting.');
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'inspection_report' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'], // add/update by tanmay das 05-11-26: no Word
        ], [
            'inspection_report.required' => 'Please choose the inspection report to upload.',
            'inspection_report.mimes'    => 'The inspection report must be a PDF or a photo (JPG/PNG).',
            'inspection_report.max'      => 'The inspection report may not be larger than 10 MB.',
        ]);
        if ($validator->fails()) {
            return redirect()->to(route('tenant.applications.show', ['application' => $application, 'tab' => 'movein']))
                ->with('error', $validator->errors()->first());
        }

        // add/update by tanmay das 06-10-26: every active consent point must be ticked (admin-managed)
        try {
            $consentDocs = RequiredDocument::ensureAcknowledged($request, RequiredDocument::CONTEXT_TENANT_INSPECTION_REPORT);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->to(route('tenant.applications.show', ['application' => $application, 'tab' => 'movein']))
                ->with('error', 'Please tick the confirmation before uploading the inspection report.');
        }

        $file     = $request->file('inspection_report');
        $filename = 'inspection_report_' . now()->format('Ymd_His') . '_' . Str::random(4) . '.' . strtolower($file->getClientOriginalExtension());
        $dir      = 'tenants/' . $application->tenant_id . '/AGREEMENT';
        $file->storeAs($dir, $filename, 'public');

        // the exact wording accepted is snapshotted against the application, once per upload
        if ($consentDocs->isNotEmpty()) {
            RequiredDocument::persistAcknowledgments($application, $consentDocs);
        }

        $application->forceFill([
            'inspection_report_file'          => $dir . '/' . $filename,
            'inspection_report_original_name' => $file->getClientOriginalName(),
            'inspection_report_uploaded_at'   => now(),
            // add/update by tanmay das 28-10-26: set once -- starts the 3-day re-upload window, never moved
            'inspection_report_first_uploaded_at' => $application->inspection_report_first_uploaded_at ?: now(),
            // add/update by tanmay das 28-10-26: the zone the tenant uploaded from (browser-posted; NULL when missing/invalid)
            'inspection_report_timezone'      => \App\Services\TimezoneService::postedTimezone($request, 'upload_tz'),
            'movein_submitted_at'             => now(), // add/update by tanmay das 28-10-26: the upload is the submission (Save removed)
        ])->save();

        PropertyCommunication::create([
            'property_id'           => $application->property_id,
            'tenant_application_id' => $application->id,
            'sender_role'           => 'Tenant',
            'remarks'               => 'Tenant uploaded the move-in inspection report.',
            'created_at'            => now(),
        ]);

        // add/update by tanmay das 28-10-26: the landlord is emailed on the upload again (the Save button was
        // removed), quoting the consent wording ticked with this upload. A mail failure never undoes the upload.
        $application->loadMissing('property.user');
        $landlord = $application->property?->user;
        $mailed = false;
        if ($landlord?->email) {
            try {
                $tenant = auth()->user();
                Mail::to($landlord->email)->send(new \App\Mail\LandlordInspectionReportReceivedMail(
                    $application,
                    trim((string) ($landlord->display_name ?: $landlord->name)),
                    trim((string) ($tenant->display_name ?: $tenant->name)),
                    Storage::disk('public')->path($application->inspection_report_file),
                    $application->inspection_report_original_name,
                    $consentDocs->pluck('label')->all()
                ));
                $mailed = true;
            } catch (\Throwable $e) {
                \Log::error('Inspection report landlord mail failed', ['application_id' => $application->id, 'error' => $e->getMessage()]);
            }
        }

        return redirect()->to(route('tenant.applications.show', ['application' => $application, 'tab' => 'movein']))
            ->with('success', $mailed
                ? 'Inspection report uploaded and sent to your landlord.'
                : 'Inspection report uploaded. Your landlord can see it on the application.');
    }

    // ---------- helpers ----------
    private function prepareDocState(int $tenantId): array
    {
        $freshDays = 30;
        $now = now();

        $idProofs   = $this->getDocs($tenantId, 'ID_PROOF', [1, 2], 2);
        $paySlips   = $this->getLatestNDOCs($tenantId, 'PAY_SLIP', 3);
        $bankStmts  = $this->getLatestNDOCs($tenantId, 'BANK_STATEMENT', 3);
        $credit     = $this->getLatestNDOCs($tenantId, 'CREDIT_REPORT', 1);

        $fields = [
            'id_proof_1'        => $idProofs[0] ?? null,
            'id_proof_2'        => $idProofs[1] ?? null,
            'pay_slip_1'        => $paySlips[0] ?? null,
            'pay_slip_2'        => $paySlips[1] ?? null,
            'pay_slip_3'        => $paySlips[2] ?? null,
            'credit_report'     => $credit[0] ?? null,
            'bank_statement_1'  => $bankStmts[0] ?? null,
            'bank_statement_2'  => $bankStmts[1] ?? null,
            'bank_statement_3'  => $bankStmts[2] ?? null,
        ];

        $mustUpload   = [];
        $prefillPaths = [];

        foreach ($fields as $key => $doc) {
            // add/update by tanmay das 24-10-26: a saved document whose file is gone can't be reused -- ask for a new upload
            if (!$doc || !\App\Support\StoredFile::exists($doc->file_path)) {
                $mustUpload[$key]   = true;
                $prefillPaths[$key] = null;
                continue;
            }
            $date   = $doc->doc_date ? Carbon::parse($doc->doc_date) : Carbon::parse($doc->uploaded_at);
            $fresh  = $date->greaterThanOrEqualTo($now->copy()->subDays($freshDays));
            $mustUpload[$key]   = !$fresh;
            $prefillPaths[$key] = $fresh ? $doc->file_path : null;
        }

        return ['must_upload' => $mustUpload, 'prefill_paths' => $prefillPaths];
    }

    private function getDocs(int $uid, string $category, array $slots, int $count): array
    {
        return \DB::table('tenant_documents')
            ->where('user_id', $uid)
            ->where('category', $category)
            ->whereIn('slot', $slots)
            ->orderBy('slot')
            ->limit($count)
            ->get()->all();
    }

    private function getLatestNDOCs(int $uid, string $category, int $n): array
    {
        return \DB::table('tenant_documents')
            ->where('user_id', $uid)
            ->where('category', $category)
            ->orderByDesc('doc_date')
            ->orderByDesc('uploaded_at')
            ->limit($n)
            ->get()->all();
    }

    private function authorizeTenantView(TenantApplication $app): void
    {
        if (auth()->user()->role === 'tenant' && auth()->id() === $app->tenant_id) return;
        abort(403);
    }

    // POST /tenant/applications/{application}/accept
    public function acceptAgreement(TenantApplication $application)
    {
        if (auth()->id() !== $application->tenant_id) abort(403);

        $application->tenant_accepted_at = now();
        $application->save();

        // If landlord already proposed final date + agreement id, set property rented-out
        if ($application->agreement_id && $application->final_move_on_date) {
            $application->property->update(['property_status' => 'rented-out']); // add/update by tanmay das 29-08-26: was 'sold-out'
        }

        // Log communication
        PropertyCommunication::create([
            'property_id' => $application->property_id,
            'tenant_application_id' => $application->id,
            'sender_role' => 'Tenant',
            'remarks' => 'Agreement accepted by Tenant.',
            'created_at' => now(),
            'email_sent_at' => now(),
        ]);

        return back()->with('success', 'You accepted the agreement. Move-in date is locked.');
    }

    // POST /tenant/applications/{application}/request-edit
    public function requestEdit(TenantApplication $application)
    {
        if (auth()->id() !== $application->tenant_id) abort(403);

        // only possible if not accepted yet
        if ($application->tenant_accepted_at) {
            return back()->withErrors('Already accepted; cannot request edit.');
        }

        $application->tenant_requested_edit_at = now();
        $application->save();

        return back()->with('success', 'Requested date edit from landlord.');
    }

    public function indexApplications(Request $request)
    {
        $tenantId = auth()->id();

        // add/update by tanmay das 19-10-26: Pending / Approved / Rejected tabs (was a dropdown with "All"). The param
        // stays "status"; it is matched case-insensitively and anything else falls back to Pending.
        $tabs = ['Pending', 'Approved', 'Rejected'];
        $tab = collect($tabs)->first(fn ($t) => strcasecmp($t, (string) $request->input('status')) === 0) ?? 'Pending';

        $counts = TenantApplication::where('tenant_id', $tenantId)
            ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
        $counts = collect($tabs)->mapWithKeys(fn ($t) => [$t => (int) ($counts[$t] ?? 0)])->all();

        $apps = TenantApplication::with(['property', 'property.user'])
            ->where('tenant_id', $tenantId)
            ->where('status', $tab)
            ->latest('submitted_at')
            ->paginate(12)
            ->withQueryString();

        return view('tenant.property_applications.index', compact('apps', 'tab', 'counts'));
    }
}
