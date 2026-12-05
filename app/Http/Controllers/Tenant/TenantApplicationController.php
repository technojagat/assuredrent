<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\TenantDocumentsRequest;
use App\Http\Requests\TenantCreditScoreRequest;
use App\Http\Requests\TenantProfileRequest;
use App\Http\Requests\TenantReferenceRequest;
use App\Models\TenantDocument;
use App\Models\TenantProfile;
use App\Models\TenantReference;
use App\Models\Country;
use App\Models\Province;
use App\Models\City;
use Illuminate\Support\Facades\Mail;
use App\Mail\TenantProfileSubmittedMail; 
use App\Mail\AdminTenantApplicationSubmittedMail;
use App\Mail\LandlordTenantFeedbackRequestMail;
use App\Models\LandlordReference; // add/update by tanmay das 07-10-26
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class TenantApplicationController extends Controller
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
    private function buildPublicUploadName(\Illuminate\Http\UploadedFile $file, string $prefix = 'tenant_file'): array
    {
        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext      = strtolower($file->getClientOriginalExtension());
        $base     = Str::limit(Str::slug($original, '-'), 80, '');
        $stamp    = now()->format('YmdHis');
        $rand     = Str::random(6);
        $filename = "{$prefix}_{$stamp}_{$base}_{$rand}.{$ext}";
        return [$filename, $ext];
    }

    /** add/update by tanmay das 15-09-26: "l1n0j5" / "L1N 0J5" -> "L1N 0J5" (the rule step 1 already applied inline) */
    private function formatPostalCode(?string $postalCode): string
    {
        $postalCode = strtoupper(preg_replace('/\s+/', '', (string) $postalCode));
        return strlen($postalCode) === 6 ? substr($postalCode, 0, 3) . ' ' . substr($postalCode, 3, 3) : $postalCode;
    }

    /** add/update by tanmay das 16-09-26: true when a saved current address doesn't match the permanent one (case/space-insensitive) */
    private function currentAddressDiffers(TenantProfile $profile): bool
    {
        $pairs = [
            'living_house_no'    => 'permanent_house_no',
            'living_street'      => 'permanent_street',
            'living_city_id'     => 'permanent_city',
            'living_province_id' => 'permanent_province',
            'living_postal_code' => 'permanent_postal_code',
        ];
        $normalize = fn ($value) => strtolower(preg_replace('/\s+/', '', (string) $value));

        foreach ($pairs as $living => $permanent) {
            if (filled($profile->{$living}) && $normalize($profile->{$living}) !== $normalize($profile->{$permanent})) {
                return true;
            }
        }

        return false;
    }

    /** Step 1: Present Information */
    public function step1()
    {
        $user = auth()->user();
        $profile = $user->tenantProfile ?? new TenantProfile(['user_id'=>$user->id]);

        $countries = Country::orderBy('name')->get(['id','name']);
        $provinces = $profile->living_country_id ? Province::where('country_id',$profile->living_country_id)->orderBy('name')->get(['id','name']) : collect();
        $cities    = $profile->living_province_id ? City::where('province_id',$profile->living_province_id)->orderBy('name')->get(['id','name']) : collect();

        $llProvinces = $profile->current_landlord_country_id ? Province::where('country_id',$profile->current_landlord_country_id)->orderBy('name')->get(['id','name']) : collect();
        $llCities    = $profile->current_landlord_province_id ? City::where('province_id',$profile->current_landlord_province_id)->orderBy('name')->get(['id','name']) : collect();

        // add/update by tanmay das 16-09-26: prefill "Your Permanent Address" from the address entered at
        // register/details (that field is labelled "Enter Permanent Address"). Only blank fields are filled, so an
        // address the tenant already saved on this step is never overwritten. Not persisted here - storeStep1()
        // saves whatever is submitted.
        $registeredAddress = [
            'permanent_address'     => $user->user_address,
            'permanent_house_no'    => $user->house_no,
            'permanent_street'      => $user->street_name,
            'permanent_country'     => $user->country,
            'permanent_province'    => $user->province,
            'permanent_city'        => $user->city,
            'permanent_postal_code' => $user->postal_code,
        ];
        foreach ($registeredAddress as $field => $value) {
            if (blank($profile->{$field}) && filled($value)) {
                $profile->{$field} = $value;
            }
        }

        // add/update by tanmay das 16-09-26: the "current address is the same as permanent" tick is shown exactly as
        // saved. Profiles that never answered it (NULL) hold a real current address from before the permanent address
        // came first - open those unticked when that address differs, otherwise saving would overwrite it with the
        // permanent one. A new profile opens ticked. Display only - not persisted here.
        if ($profile->current_address_same === null) {
            $profile->current_address_same = !$this->currentAddressDiffers($profile);
        }

        // add/update by tanmay das 15-09-26: saved vehicles for the Screening tab (SRL No. is the row position, not stored)
        $vehicleRows = $user->tenantVehicles->map->only(['make', 'model', 'year', 'license_plate'])->all();

        return view('tenant.application.step1', compact('profile','countries','provinces','cities','llProvinces','llCities','vehicleRows'));
    }

    public function storeStep1(TenantProfileRequest $request)
    {
        $user = auth()->user();
        
        $data = $request->validated();

        // add/update by tanmay das 16-09-26: the permanent address is always collected. The current address is
        // only entered when the tenant unticks "My current address is the same as my permanent address"; otherwise
        // the permanent address is copied into the current-address columns, so living_* is always populated for
        // everything that reads it (onboarding completeness, profile views).
        $data['permanent_postal_code'] = $this->formatPostalCode($request->permanent_postal_code);
        $data['permanent_address_different'] = $request->boolean('permanent_address_different');
        $data['current_address_same'] = !$data['permanent_address_different']; // the tick as the tenant left it
        if ($data['permanent_address_different']) {
            $data['living_postal_code'] = $this->formatPostalCode($request->living_postal_code);
        } else {
            $data['tenant_address']     = $data['permanent_address'] ?? null;
            $data['living_house_no']    = $data['permanent_house_no'];
            $data['living_street']      = $data['permanent_street'];
            $data['living_country_id']  = $data['permanent_country'];
            $data['living_province_id'] = $data['permanent_province'];
            $data['living_city_id']     = $data['permanent_city'];
            $data['living_postal_code'] = $data['permanent_postal_code'];
        }

        // add/update by tanmay das 15-09-26: "Do you currently live in a rented property?"
        // Yes -> landlord details kept (postal formatted), Canada-residency answer cleared.
        // No  -> landlord details cleared, Canada-residency answer kept.
        // Clearing the other branch means switching answers can never leave stale data behind.
        $landlordFields = ['landlord_address', 'current_landlord_name', 'current_landlord_mobile', 'current_landlord_email', 'current_landlord_house_no', 'current_landlord_street',
                           'current_landlord_postal_code', 'current_landlord_country_id', 'current_landlord_province_id', 'current_landlord_city_id'];
        $data['lives_in_rented_property'] = $request->boolean('lives_in_rented_property');
        if ($data['lives_in_rented_property']) {
            $data['current_landlord_postal_code'] = $this->formatPostalCode($request->current_landlord_postal_code);
            $data['canada_residency_duration'] = null;
            $data['canada_residency_remark'] = null;
        } else {
            foreach ($landlordFields as $field) {
                $data[$field] = null;
            }
        }

        // add/update by tanmay das 15-09-26: Screening tab. Vehicles live in tenant_vehicles, not on the profile.
        // They're replaced as a set on every save (SRL No. is only the row position) and cleared when the tenant
        // answers No to "Do you have a vehicle?". Profile and vehicles are saved together or not at all.
        $data['has_vehicle'] = $request->boolean('has_vehicle');
        $vehicles = $data['has_vehicle'] ? array_values($data['vehicles'] ?? []) : [];
        unset($data['vehicles']);

        DB::transaction(function () use ($user, $data, $vehicles) {
            TenantProfile::updateOrCreate(['user_id' => $user->id], $data);

            $user->tenantVehicles()->delete();
            foreach ($vehicles as $vehicle) {
                $user->tenantVehicles()->create([
                    'make'          => trim($vehicle['make']),
                    'model'         => trim($vehicle['model']),
                    'year'          => (int) $vehicle['year'],
                    'license_plate' => strtoupper(preg_replace('/\s+/', ' ', trim($vehicle['license_plate']))),
                ]);
            }
        });
        
        return redirect()->route('tenant.app.step2')->with('success', 'Step 1 saved!');
    }

    /** Step 2: References */
    public function step2()
    {
        $user = auth()->user();
        $references = $user->tenantReferences;
        $remaining = max(0, 2 - $references->count());
        $canAdd = $remaining > 0;

        $countries = Country::orderBy('name')->get();
        $provinces = collect();
        $cities    = collect();

        // add/update by tanmay das 09-10-26: Relation options come from the admin-managed table
        $relationships = \App\Models\Relationship::active()->ordered()->get(['id', 'name']);

        return view('tenant.application.step2', compact(
            'references','remaining','canAdd','countries','provinces','cities','relationships'
        ));
    }

public function storeStep2(TenantReferenceRequest $request)
{
    $user = auth()->user();

    // Hard cap: max 2 references
    $currentCount = $user->tenantReferences()->count();
    if ($currentCount >= 2) {
        return back()
            ->withInput()
            ->with('error', 'You can add at most 2 references.');
    }

    $data = $request->validated();

    // Format postal code (same as in step1)
    $postalCode = strtoupper(preg_replace('/\s+/', '', $data['postal_code']));
    if (strlen($postalCode) === 6) {
        $postalCode = substr($postalCode, 0, 3) . ' ' . substr($postalCode, 3, 3);
    }
    $data['postal_code'] = $postalCode;

    // Compose neat address into existing 'address' column for backward compatibility
    $line1  = trim(($data['house_no'] ?? '').' '.($data['street'] ?? ''));
    $parts  = array_filter([$line1, $data['city'] ?? '', $data['province'] ?? '', $data['country'] ?? '']);
    $address = implode(', ', $parts);
    if (!empty($data['postal_code'])) {
        $address .= ' '.$data['postal_code'];
    }
    $data['address'] = trim($address);

    // Optional file (direct to public/)
    if ($request->hasFile('reference_file')) {
        $file = $request->file('reference_file');
        if (!$file->isValid()) {
            return back()->withInput()->with('error', 'Reference file upload failed: '.$file->getErrorMessage());
        }

        $relativeDir = "upload/tenants/{$user->id}/references";
        $this->ensurePublicDir($relativeDir);
        [$filename] = $this->buildPublicUploadName($file, 'reference');

        $file->move(public_path($relativeDir), $filename);
        $data['reference_file'] = $relativeDir.'/'.$filename;
    }

    $user->tenantReferences()->create($data);

    return back()->with('success', 'Reference added!');
}

    /** Step 3: Basic Documents */
    public function step3()
    {
        $docs = auth()->user()->tenantDocuments()->get()->keyBy(fn($d)=>"{$d->category}_{$d->slot}");
        return view('tenant.application.step3', compact('docs'));
    }

    /** add/update by tanmay das 25-09-26: Step 4: Credit Score -- scale and company list from admin/settings */
    public function step4()
    {
        $user            = auth()->user();
        $profile         = $user->tenantProfile;
        $creditReport    = $user->tenantDocuments()->where('category', 'CREDIT_REPORT')->latest('uploaded_at')->first();
        $creditScoreMax  = \App\Support\Settings::creditScoreMax();
        $creditProviders = TenantProfile::creditScoreProviderOptions($profile);

        return view('tenant.application.step4', compact('profile', 'creditReport', 'creditScoreMax', 'creditProviders'));
    }

    /**
     * Store one wizard upload under public/upload/tenants/{user}/{category}/{slot}, and record it on tenant_documents.
     * With no file posted, $extraPayload (e.g. doc_name) still updates the existing row.
     * add/update by tanmay das 25-09-26: was a closure inside storeStep3(); step 4 uploads the credit report the same way.
     */
    private function saveTenantDocument($request, User $user, string $cat, ?int $slot, string $field, ?string $dateField = null, array $extraPayload = []): void
    {
        if ($request->hasFile($field)) {
            $file = $request->file($field);
            if (!$file->isValid()) {
                session()->flash('error', strtoupper($cat).' upload failed: '.$file->getErrorMessage());
                return;
            }

            $slotSuffix  = $slot ? "slot-{$slot}" : 'slot-single';
            $relativeDir = "upload/tenants/{$user->id}/{$cat}/{$slotSuffix}";
            $this->ensurePublicDir($relativeDir);

            [$filename] = $this->buildPublicUploadName($file, strtolower($cat));
            $file->move(public_path($relativeDir), $filename);

            $relativePath = $relativeDir.'/'.$filename;

            $payload = array_merge([
                'file_path'   => $relativePath,
                'uploaded_at' => now(),
            ], $extraPayload);

            if ($dateField && $request->filled($dateField)) {
                $payload['doc_date'] = $request->input($dateField);
            }

            TenantDocument::updateOrCreate(
                ['user_id' => $user->id, 'category' => $cat, 'slot' => $slot],
                $payload
            );
        } elseif (!empty($extraPayload)) {
            // Allow metadata update without re-uploading
            TenantDocument::where([
                'user_id'   => $user->id,
                'category'  => $cat,
                'slot'      => $slot,
            ])->update($extraPayload);
        }
    }

    // private function generateApplicationId(): string
    // {
    //     $date = now()->format('dmy'); 
    //     $prefix = "ASR-TA-{$date}-";

    //     $maxForToday = TenantProfile::where('application_id', 'like', "{$prefix}%")
    //         ->select(DB::raw("MAX(CAST(SUBSTRING(application_id, LENGTH('{$prefix}')+1) AS UNSIGNED)) as max_seq"))
    //         ->value('max_seq');

    //     $next = (int)$maxForToday + 1;
    //     return $prefix . str_pad((string)$next, 6, '0', STR_PAD_LEFT);
    // }


    public function storeStep3(TenantDocumentsRequest $request)
    {
        $user = auth()->user();

        // ---- Valid ID types for ID Proof dropdown
        $validIdTypes = ['PASSPORT','NATIONAL ID','DRIVING LICENCE','OTHERS ID'];

        $up = function (string $cat, ?int $slot, string $field, ?string $dateField = null, array $extraPayload = []) use ($request, $user) {
            $this->saveTenantDocument($request, $user, $cat, $slot, $field, $dateField, $extraPayload);
        };

        // ID_PROOF (1..2) — capture selected ID type to doc_name
        foreach ([1, 2] as $n) {
            $typeKey = "id_proof_{$n}_type";
            $idType  = $request->input($typeKey);
            if ($idType && !in_array($idType, $validIdTypes, true)) {
                return back()->withInput()->with('error', "Invalid ID type for ID Proof {$n}.");
            }
            $extra = $idType ? ['doc_name' => $idType] : [];
            $up('ID_PROOF', $n, "id_proof_{$n}", "id_proof_{$n}_date", $extra);
        }

        // PAY_SLIP (1..3)
        foreach ([1, 2, 3] as $n) $up('PAY_SLIP', $n, "pay_slip_{$n}", "pay_slip_{$n}_date");

        // CREDIT_REPORT: moved to step 4 (storeStep4) -- add/update by tanmay das 25-09-26

        // BANK_STATEMENT (1..3)
        foreach ([1, 2, 3] as $n) $up('BANK_STATEMENT', $n, "bank_statement_{$n}", "bank_statement_{$n}_date");

        // ---- Ensure TenantProfile exists
        TenantProfile::firstOrCreate(
            ['user_id' => $user->id],
            ['status'  => TenantProfile::STATUS_INCOMPLETE]
        );

        // add/update by tanmay das 25-09-26: the profile is now submitted from step 4 (Credit Score)
        return redirect()
            ->route('tenant.app.step4')
            ->with('success', 'Documents saved. Now add your credit score.');
    }

    /**
     * add/update by tanmay das 25-09-26: Step 4 -- Credit Score. Saves the score, the company that checked it and the
     * credit report, then submits the profile for admin approval (what step 3 used to do).
     */
    public function storeStep4(TenantCreditScoreRequest $request)
    {
        $user = auth()->user();

        $this->saveTenantDocument($request, $user, 'CREDIT_REPORT', null, 'credit_report');

        $profile = TenantProfile::firstOrCreate(
            ['user_id' => $user->id],
            ['status'  => TenantProfile::STATUS_INCOMPLETE]
        );

        // if (empty($profile->application_id)) {
        //     DB::transaction(function () use ($profile) {
        //         $profile->application_id = $this->generateApplicationId();
        //         $profile->save();
        //     });
        // }

        // The maximum is stored from the setting, not the posted hidden input, so a tampered form can't change the
        // scale the score is read against.
        $profile->credit_score          = (int) $request->validated('credit_score');
        $profile->credit_score_max      = \App\Support\Settings::creditScoreMax();
        $profile->credit_score_provider = $request->validated('credit_score_provider');

        // Mark profile as Pending
        $profile->status = TenantProfile::STATUS_PENDING;
        // add/update by tanmay das 27-10-26: when it was submitted for approval and from which time zone (the
        // browser's IANA zone posted as submission_tz, same as the property-apply form; null if missing/invalid, so
        // the admin list falls back to the tenant's province zone)
        $profile->submitted_at        = now();
        $profile->submission_timezone = \App\Services\TimezoneService::postedTimezone($request);
        $profile->save();

        // Gather counts for the mail
        $referencesCount  = $user->tenantReferences()->count();
        $documentsCount   = $user->tenantDocuments()->count();

        if ($user->email) {
            Mail::to($user->email)->send(
                new TenantProfileSubmittedMail($user, $profile, $referencesCount, $documentsCount)
            );
        }

        // Email recipients
        $csv = config('mail.admin_emails', env('ADMIN_EMAILS'));
        $emails = collect(explode(',', (string) $csv))
            ->map(fn($e) => trim($e))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($emails) && config('mail.from.address')) {
            $emails = [config('mail.from.address')];
        }

        if (!empty($emails) && $profile) {
            Mail::to($emails)->send(
                new AdminTenantApplicationSubmittedMail($user, $profile, $referencesCount, $documentsCount)
            );
        }

        // add/update by tanmay das 16-09-26: ask the current landlord from step 1 for a tenant reference
        $this->sendLandlordFeedbackRequest($user, $profile);

        return redirect()
            ->route('tenant.app.show')
            // add/update by tanmay das 09-10-26: shown as an OK popup on the profile page instead of a toast
            ->with('profile_submitted', 'Your profile has been created and is awaiting document verification and screening. You will be notified by email upon approval or rejection.');
    }

    /**
     * add/update by tanmay das 16-09-26: email the tenant's current landlord (step 1 → Landlord Email) for a reference
     * on the tenancy, BCC'ing AssuredRent's sender address. Sent once per landlord address: re-submitting step 3 doesn't
     * email the same landlord again, a changed landlord email gets a new request. It goes to an outside address, so a
     * mail failure is logged and never blocks the tenant's submission.
     */
    private function sendLandlordFeedbackRequest(User $user, TenantProfile $profile): void
    {
        $landlordEmail = strtolower(trim((string) $profile->current_landlord_email));

        if (!$profile->lives_in_rented_property || $landlordEmail === '') {
            return;
        }
        if ($landlordEmail === strtolower((string) $profile->landlord_feedback_requested_to)) {
            return;
        }
        if ($landlordEmail === strtolower(trim((string) $user->email))) {
            Log::warning("Landlord feedback request skipped: landlord email is the tenant's own address", ['tenant_profile_id' => $profile->id]);
            return;
        }

        // add/update by tanmay das 07-10-26: one LandlordReference per request -- the email's Reply button opens its
        // no-login answer page. Removed again if the mail fails, so a retry on the next submit starts clean.
        $reference = LandlordReference::create([
            'tenant_id'         => $user->id,
            'tenant_profile_id' => $profile->id,
            'landlord_name'     => $profile->current_landlord_name ?: null,
            'landlord_email'    => $landlordEmail,
        ]);

        try {
            // array form: Mail::to($address, $name) silently drops the name
            $mail = Mail::to([['email' => $landlordEmail, 'name' => $profile->current_landlord_name ?: null]]);
            if ($bcc = config('mail.from.address')) {
                $mail->bcc($bcc);
            }
            $mail->send(new LandlordTenantFeedbackRequestMail($user, $profile, $reference));
            $reference->forceFill(['sent_at' => now()])->save();

            $profile->forceFill([
                'landlord_feedback_requested_at' => now(),
                'landlord_feedback_requested_to' => $landlordEmail,
            ])->save();
        } catch (\Throwable $e) {
            $reference->delete();
            Log::error('Landlord feedback request mail failed', [
                'tenant_profile_id' => $profile->id,
                'error'             => $e->getMessage(),
            ]);
        }
    }

    public function show()
    {
        $user = auth()->user();
        
        // Remove the with() clauses that load relationships
        $profile = TenantProfile::where('user_id', auth()->id())->first();
        
        $references = $user->tenantReferences;
        $documents  = $user->tenantDocuments()->get();

        // add/update by tanmay das 16-09-26: personal details (register/details) and the Screening vehicles are shown too
        $vehicles = $user->tenantVehicles;

        // add/update by tanmay das 07-10-26: KYC status in the page header (latest verification, or null)
        $kyc = $user->kycVerification;

        // add/update by tanmay das 04-12-26: Income Verification tab -- every request for this tenant (their own and
        // landlords'), the open own request, and the consent shown before starting one
        $ivRequests = \App\Models\IncomeVerification::where('tenant_id', $user->id)
            ->with(['property:id,property_title,property_identifier', 'landlord:id,name', 'application:id,application_id'])
            ->latest('id')
            ->get();
        $ivOpenSelf = TenantIncomeVerificationController::openRequest($user->id);
        $ivLatestSelf = $ivRequests->firstWhere('requested_by', \App\Models\IncomeVerification::REQUESTED_BY_TENANT);
        $ivAckItems = \App\Models\RequiredDocument::forContext(\App\Models\RequiredDocument::CONTEXT_TENANT_INCOME_VERIFICATION)
            ->active()->ordered()->get();

        return view('tenant.application.show', compact('profile','references','documents','user','vehicles','kyc',
            'ivRequests', 'ivOpenSelf', 'ivLatestSelf', 'ivAckItems'));
    }
}
