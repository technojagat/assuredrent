<?php

namespace App\Http\Controllers\Landlord;
use App\Services\CanadaPostService;
// add/update by tanmay das 18-07-26
use App\Services\TimezoneService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\RequiredDocument;
use Illuminate\Support\Facades\Mail;
use App\Mail\LandlordPropertyCreatedMail;
use App\Mail\AdminNewPropertyMail;
use Illuminate\Support\Str;

class PropertyController extends Controller
{

    protected $canadaPostService;

    public function __construct(CanadaPostService $canadaPostService)
    {
        $this->canadaPostService = $canadaPostService;
    }

    /**
     * Resolve the landlord's picked "available from" date into the real instant it
     * represents in the PROPERTY's own local timezone (derived from its province) —
     * not the landlord's browser timezone, since "available from July 20" for a
     * Toronto property means July 20 in Toronto, regardless of where the landlord
     * happens to be sitting when they fill out the form.
     * add/update by tanmay das 18-07-26
     */
    private function resolveAvailableFrom(Request $request, string $propertyTimezone): \Carbon\Carbon
    {
        return TimezoneService::parseDateInTimezone($request->input('available_from'), $propertyTimezone);
    }

    /**
     * Validate Canadian postal code
     */
    private function validateCanadianPostalCode($postalCode)
    {
        if (empty($postalCode)) {
            return ['valid' => false, 'message' => 'Postal code is required'];
        }
        
        // Remove spaces and convert to uppercase
        $cleanCode = strtoupper(preg_replace('/\s+/', '', $postalCode));
        
        // Canadian postal code pattern: A1A 1A1
        if (!preg_match('/^[A-Z]\d[A-Z]\d[A-Z]\d$/', $cleanCode)) {
            return [
                'valid' => false, 
                'message' => 'Invalid Canadian postal code format. Format should be A1A 1A1'
            ];
        }
        
        // Format with space: A1A 1A1
        $formatted = substr($cleanCode, 0, 3) . ' ' . substr($cleanCode, 3);
        
        return [
            'valid' => true,
            'clean' => $cleanCode,
            'formatted' => $formatted,
        ];
    }

    private function clientIp(Request $request): ?string
    {
        $ip = $request->ip();

        if ($ip === '::1') {
            $ip = '127.0.0.1';
        }

        return $ip !== null ? mb_substr($ip, 0, 45) : null;
    }


    public function index(Request $request)
    {
        // add/update by tanmay das 07-10-26: two tabs -- "active" (everything not rented) and "rented".
        // Rented = property_status 'rented-out' OR an application that is Approved with an agreement
        // number (same rule as the landlord dashboard and the tenant property list).
        $tab = $request->query('tab') === 'rented' ? 'rented' : 'active';

        $isRentedApp = function ($q) {
            $q->where('status', 'Approved')->whereNotNull('agreement_id');
        };
        $rentedScope = function ($q) use ($isRentedApp) {
            $q->where('property_status', 'rented-out')
              ->orWhereHas('tenantApplications', $isRentedApp);
        };
        $activeScope = function ($q) use ($isRentedApp) {
            $q->where('property_status', '!=', 'rented-out')
              ->whereDoesntHave('tenantApplications', $isRentedApp);
        };

        $base = fn () => Property::where('user_id', auth()->id());

        $query = $base()->with('images')
            ->where($tab === 'rented' ? $rentedScope : $activeScope)
            ->latest()->latest('id')
            ->withCount('tenantApplications as applications_count')
            ->withSum('engagements as clicks', 'num_of_clicks');   // total clicks

        if ($tab === 'rented') {
            // The application that rented it, with its tenant, for the "Rented To" column
            $query->with(['tenantApplications' => function ($q) use ($isRentedApp) {
                $isRentedApp($q);
                $q->with('tenant')->latest('id');
            }]);
        }

        $properties = $query->paginate(10)->withQueryString();

        $activeCount = $base()->where($activeScope)->count();
        $rentedCount = $base()->where($rentedScope)->count();

        return view('landlord.properties.index', compact('properties', 'tab', 'activeCount', 'rentedCount'));
    }

    /**
     * add/update by tanmay das 07-10-26: apply the form's cover choice -- "new:<upload index>" (one of the
     * images just created, $createdIds keyed by that index) or "existing:<image id>" -- then make sure the
     * property still has exactly one cover.
     */
    private function applyCoverChoice(Property $property, ?string $choice, array $createdIds): void
    {
        if ($choice && preg_match('/^(new|existing):(\d+)$/', $choice, $m)) {
            $id = $m[1] === 'new' ? ($createdIds[(int) $m[2]] ?? null) : (int) $m[2];
            $property->setCoverImage($id);
        }
        $property->ensureCoverImage();
    }

    public function create()
    {
        $data = $this->getSharedFormData();
        $property = new \App\Models\Property();
        $property->setRelation('images', collect());
        $data['property'] = $property;

        // add/update by tanmay das 01-08-26
        $data['requiredDocuments'] = RequiredDocument::forContext(RequiredDocument::CONTEXT_LANDLORD_PROPERTY)
            ->active()->ordered()->get();

        return view('landlord.properties.create', $data);
    }

    /**
     * Ensure a folder under public/ exists. Returns absolute path.
     */
    private function ensurePublicDir(string $relative): string
    {
        $dir = public_path(trim($relative, '/'));
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    /**
     * Build a safe, unique filename for public uploads.
     */
    private function buildPublicUploadName(\Illuminate\Http\UploadedFile $file): array
    {
        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext      = strtolower($file->getClientOriginalExtension());
        $base     = Str::limit(Str::slug($original, '-'), 80, '');
        $stamp    = now()->format('YmdHis');
        $rand     = Str::random(6);
        $filename = "property_image_{$stamp}_{$base}_{$rand}.{$ext}";
        return [$filename, $ext];
    }
    


    public function store(Request $request)
    {
        $rules = [
            'property_title'                => 'required|string|max:255',
            // add/update by tanmay das 20-08-26
            'property_description'          => 'required|string|min:50|max:5000',
            'property_address'              => 'required|string',
            'property_price'                => 'required|numeric',
            // add/update by tanmay das 18-07-26
            'available_from' => 'required|date_format:Y-m-d',
            'available_from_tz' => 'nullable|string|max:64',
            'house_type' => 'required',
            'property_pin' => ['required', 'regex:/^[A-Za-z]\d[A-Za-z]\s?\d[A-Za-z]\d$/'],
            'property_images'               => 'sometimes|array|min:5|max:10',
            'property_images.*'             => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            'property_image_descriptions.*' => 'nullable|string|max:1000',
            'cover_image'                   => 'nullable|string|max:30', // add/update by tanmay das 07-10-26
            'parking_type'   => 'nullable|in:none,one,two,street',
            'pet_friendly'   => 'nullable|boolean',
            'smoking_vaping' => 'nullable|in:allowed,not_allowed',
            'wifi_included'  => 'nullable|boolean',
            'utilities_type' => 'nullable|in:included,one_third,as_agreed',
            'property_country' => 'required|string|max:255', 
            'property_state' => 'required|string|max:255',  
            'property_city' => 'required|string|max:255',    
            'agreement_file' => 'required|file|mimes:pdf|max:5120', // add/update by tanmay das 05-11-26: PDF only
            'property_tax_file' => 'required|file|mimes:pdf|max:5120', // add/update by tanmay das 06-11-26
        ];

        $validated = $request->validate($rules, self::TAX_FILE_MESSAGES);

        // add/update by tanmay das 01-08-26
        $acknowledgedDocs = RequiredDocument::ensureAcknowledged($request, RequiredDocument::CONTEXT_LANDLORD_PROPERTY);

         // Format postal code
        $postalCode = strtoupper(preg_replace('/\s+/', '', $request->property_pin));
        if (strlen($postalCode) === 6) {
            $postalCode = substr($postalCode, 0, 3) . ' ' . substr($postalCode, 3, 3);
        }

        // add/update by tanmay das 18-07-26
        $availableTimezone = TimezoneService::timezoneForProvince($request->property_state);

        $property = Property::create([
            'user_id'              => auth()->id(),
            'property_title'       => $request->property_title,
            'property_description' => $request->property_description,
            'no_of_bedrooms'       => $request->no_of_bedrooms,
            'no_of_washrooms'      => $request->no_of_washrooms,
            'washing_machine'      => $request->washing_machine,
            'separate_entrance'    => $request->separate_entrance ?? 0,
            'house_type'           => $request->house_type,
            'parking_type'   => $request->parking_type,
            // add/update by tanmay das 18-07-26
            'available_from' => $this->resolveAvailableFrom($request, $availableTimezone),
            'available_timezone' => $availableTimezone,
            'submission_timezone' => TimezoneService::resolveRequestTimezone($request),
            'pet_friendly'   => $request->pet_friendly,
            'smoking_vaping' => $request->smoking_vaping,
            'wifi_included'  => $request->wifi_included,
            'utilities_type' => $request->utilities_type,
            'property_type'        => $request->property_type,
            'property_country'     => $request->property_country, // Direct text value
            'property_state'       => $request->property_state,   // Direct text value
            'property_city'        => $request->property_city,    // Direct text value
            'property_pin'         => $postalCode,
            'property_address'     => $request->property_address,
            'property_price'       => $request->property_price,
            'property_status'      => 'pending',
            'created_ip'           => $this->clientIp($request),
            'agreement_file_path' => $this->uploadAgreementFile($request),
            'agreement_original_name' => $request->file('agreement_file')?->getClientOriginalName(),
            // add/update by tanmay das 06-11-26
            'property_tax_file_path' => $this->storePdf($request->file('property_tax_file'), 'upload/properties/property_tax', 'property_tax'),
            'property_tax_original_name' => $request->file('property_tax_file')?->getClientOriginalName(),
        ]);

        // add/update by tanmay das 01-08-26: snapshot which checklist items were
        // acknowledged at submit time, for admin's future reference
        RequiredDocument::persistAcknowledgments($property, $acknowledgedDocs);

        // Save uploaded images (directly to public/)
        $files = $request->file('property_images', []);
        $descs = $request->input('property_image_descriptions', []);
        if (!is_array($descs)) $descs = [];

        $uploadRelative = 'upload/properties';
        $this->ensurePublicDir($uploadRelative);
        $targetDir = public_path($uploadRelative);

        foreach ($files as $i => $image) {
            if (!$image->isValid()) {
                return back()
                    ->withErrors(['property_images' => 'Upload failed: '.$image->getErrorMessage()])
                    ->withInput();
            }

            [$filename] = $this->buildPublicUploadName($image);
            $image->move($targetDir, $filename);

            $relativePath = $uploadRelative . '/' . $filename;

            $created[$i] = $property->images()->create([
                'image_path'  => $relativePath,
                'description' => $descs[$i] ?? null,
            ])->id;
        }

        // add/update by tanmay das 07-10-26: landlord's chosen cover ("new:<index>"), else the first image
        $this->applyCoverChoice($property, $request->input('cover_image'), $created ?? []);

        $property->loadMissing('images', 'user');

        if ($property->user?->email) {
            Mail::to($property->user->email)->send(new LandlordPropertyCreatedMail($property));
        }

        // Notify admins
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

        if (!empty($emails)) {
            Mail::to($emails)->send(new AdminNewPropertyMail($property));
        }

        return redirect()
            ->route('landlord.properties.index')
            ->with('success', 'Property submitted successfully!');
    }

    public function edit(Property $property)
    {
        if ($property->user_id !== auth()->id() || $property->property_status == 'approved') {
            abort(403, 'Unauthorized');
        }

        $data = $this->getSharedFormData();
        $data['property'] = $property;

        return view('landlord.properties.edit', $data);
    }

    public function update(Request $request, Property $property)
    {
        if ($property->user_id !== auth()->id()) {
            abort(403, 'Unauthorized');
        }

        // Normalize incoming files/descriptions
        $allFiles = $request->allFiles();
        $incomingFiles = [];
        if (isset($allFiles['property_images'])) {
            $fi = $allFiles['property_images'];
            if ($fi instanceof \Illuminate\Http\UploadedFile) {
                $incomingFiles = [$fi];
            } elseif (is_array($fi)) {
                $incomingFiles = array_values(array_filter($fi));
            }
        }

        $incomingDescs = $request->input('property_image_descriptions', []);
        if (!is_array($incomingDescs)) $incomingDescs = [];
        $incomingDescs = array_values($incomingDescs);

        // Validation
        $rules = [
            'property_title'                 => 'required|string|max:255',
            'property_type'                  => 'required|string',
            'property_country'               => 'required',
            'property_state'                 => 'required',
            // add/update by tanmay das 18-07-26
            'available_from' => 'required|date_format:Y-m-d',
            'available_from_tz' => 'nullable|string|max:64',
            'house_type' => 'required',
            'property_city'                  => 'required',
            'property_address'               => 'required|string',
            'property_pin'                   => ['required', 'regex:/^[A-Z]\d[A-Z]\s\d[A-Z]\d$/'],
            'property_price'                 => 'required|numeric',

            'parking_type'   => 'nullable|in:none,one,two,street',
            'pet_friendly'   => 'nullable|boolean',
            'smoking_vaping' => 'nullable|in:allowed,not_allowed',
            'wifi_included'  => 'nullable|boolean',
            'utilities_type' => 'nullable|in:included,one_third,as_agreed',

            // add/update by tanmay das 20-08-26
            'property_description'           => 'required|string|min:50|max:5000',
            'no_of_bedrooms'                 => 'required',
            'no_of_washrooms'                => 'required',
            'washing_machine'                => 'nullable|string',
            'separate_entrance'              => 'nullable|in:0,1',
            'house_type'                     => 'nullable|string',

            'property_images'                => 'sometimes|array',
            'property_images.*'              => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            'property_image_descriptions.*'  => 'nullable|string|max:1000',
            'cover_image'                    => 'nullable|string|max:30', // add/update by tanmay das 07-10-26

            'existing_images.*.description'  => 'nullable|string|max:1000',
            'delete_image_ids.*'             => 'integer|exists:property_images,id',
            'agreement_file' => 'sometimes|file|mimes:pdf|max:5120', // add/update by tanmay das 05-11-26: PDF only
            'remove_agreement' => 'sometimes|boolean',
            'property_tax_file' => 'sometimes|file|mimes:pdf|max:5120', // add/update by tanmay das 06-11-26
            'remove_property_tax' => 'sometimes|boolean',
        ];

        $validator = Validator::make($request->all(), $rules, self::TAX_FILE_MESSAGES);

         // Format postal code
            $postalCode = strtoupper(preg_replace('/\s+/', '', $request->property_pin));
            if (strlen($postalCode) === 6) {
                $postalCode = substr($postalCode, 0, 3) . ' ' . substr($postalCode, 3, 3);
            }
        // Enforce 10 total images (existing - deletes + new) and MIN 5
        $validator->after(function ($v) use ($request, $property, $incomingFiles) {
            // Count current images
            $existingCount = $property->images()->count();

            // How many are being deleted?
            $deleteIds = collect($request->input('delete_image_ids', []))
                ->unique()->filter();

            if ($deleteIds->isNotEmpty()) {
                $existingCount -= $property->images()
                    ->whereIn('id', $deleteIds)->count();
            }

            $newCount = count($incomingFiles);
            $totalAfter = $existingCount + $newCount;

            // MAX 10 (you already had this)
            if ($totalAfter > 10) {
                $remaining = max(0, 10 - max(0, $existingCount));
                $v->errors()->add(
                    'property_images',
                    "You can upload a maximum of 10 images in total. You can add {$remaining} more."
                );
            }


            if ($totalAfter < 5) {
                $needed = 5 - max(0, $existingCount);
                $v->errors()->add(
                    'property_images',
                    $needed > 0
                        ? "Please add at least {$needed} more image".($needed===1?'':'s')." (minimum 5 in total)."
                        : "Please ensure the property has at least 5 images."
                );
            }
        });

        $validator->validate();


        // add/update by tanmay das 18-07-26
        $availableTimezone = TimezoneService::timezoneForProvince($request->property_state);

        $agreementPath = $property->agreement_file_path;
    $agreementOriginalName = $property->agreement_original_name;
    
    if ($request->boolean('remove_agreement')) {
        // Delete existing agreement file
        if ($agreementPath) {
            $fullPath = public_path(ltrim($agreementPath, '/'));
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
        $agreementPath = null;
        $agreementOriginalName = null;
    }
    
    if ($request->hasFile('agreement_file')) {
        // Delete old file if exists
        if ($agreementPath) {
            $fullPath = public_path(ltrim($agreementPath, '/'));
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
        $agreementPath = $this->uploadAgreementFile($request, $property);
        $agreementOriginalName = $request->file('agreement_file')->getClientOriginalName();
    }
    // add/update by tanmay das 06-11-26: property tax document, replaced or removed like the agreement
    $taxPath = $property->property_tax_file_path;
    $taxOriginalName = $property->property_tax_original_name;
    if ($request->boolean('remove_property_tax') || $request->hasFile('property_tax_file')) {
        if ($taxPath && is_file(public_path(ltrim($taxPath, '/')))) {
            @unlink(public_path(ltrim($taxPath, '/')));
        }
        $taxPath = $this->storePdf($request->file('property_tax_file'), 'upload/properties/property_tax', 'property_tax');
        $taxOriginalName = $request->file('property_tax_file')?->getClientOriginalName();
    }
    // Update property fields
    $property->update([
        'property_title'       => $request->property_title,
        'property_type'        => $request->property_type,
        'property_country'     => $request->property_country, // Direct text value
        'property_state'       => $request->property_state,   // Direct text value
        'property_city'        => $request->property_city,    // Direct text value
        'property_pin'         => $postalCode,
        'property_address'     => $request->property_address,
        'property_price'       => $request->property_price,
        // add/update by tanmay das 18-07-26
        'available_from'       => $this->resolveAvailableFrom($request, $availableTimezone),
        'available_timezone'   => $availableTimezone,
        'submission_timezone'  => TimezoneService::resolveRequestTimezone($request),
        'parking_type'         => $request->parking_type,
        'pet_friendly'         => $request->pet_friendly,
        'smoking_vaping'       => $request->smoking_vaping,
        'wifi_included'        => $request->wifi_included,
        'utilities_type'       => $request->utilities_type,
        'property_description' => $request->property_description,
        'no_of_bedrooms'       => $request->no_of_bedrooms,
        'no_of_washrooms'      => $request->no_of_washrooms,
        'washing_machine'      => $request->washing_machine,
        'separate_entrance'    => $request->separate_entrance ?? 0,
        'house_type'           => $request->house_type,
        'agreement_file_path' => $agreementPath,
        'agreement_original_name' => $agreementOriginalName,
        'property_tax_file_path' => $taxPath,
        'property_tax_original_name' => $taxOriginalName,
    ]);

        // Update existing image descriptions
        $existing = $request->input('existing_images', []);
        if (!empty($existing)) {
            foreach ($existing as $imgId => $imgPayload) {
                PropertyImage::where('id', $imgId)
                    ->where('property_id', $property->id)
                    ->update(['description' => $imgPayload['description'] ?? null]);
            }
        }

        // Delete selected images (and files)
        $deleteIds = $request->input('delete_image_ids', []);
        if (!empty($deleteIds)) {
            $images = PropertyImage::whereIn('id', $deleteIds)
                ->where('property_id', $property->id)
                ->get();

            foreach ($images as $img) {
                $full = public_path(ltrim($img->image_path, '/'));
                if (is_file($full)) {
                    @unlink($full);
                }
                $img->delete();
            }
        }

        // Save new uploads
        if (!empty($incomingFiles)) {
            $uploadRelative = 'upload/properties';
            $this->ensurePublicDir($uploadRelative);
            $targetDir = public_path($uploadRelative);

            foreach ($incomingFiles as $i => $file) {
                if (!$file->isValid()) {
                    return back()
                        ->withErrors(['property_images' => 'Upload failed: '.$file->getErrorMessage()])
                        ->withInput();
                }

                [$filename] = $this->buildPublicUploadName($file);
                $file->move($targetDir, $filename);

                $relativePath = $uploadRelative . '/' . $filename;

                $createdNew[$i] = $property->images()->create([
                    'image_path'  => $relativePath,
                    'description' => $incomingDescs[$i] ?? null,
                ])->id;
            }
        }

        // add/update by tanmay das 07-10-26: "existing:<id>" or "new:<index>"; a deleted/missing choice keeps one cover anyway
        $this->applyCoverChoice($property, $request->input('cover_image'), $createdNew ?? []);

        return redirect()
            ->route('landlord.properties.edit', $property->id)
            ->with('success', 'Property updated successfully.');
    }

    public function show(Property $property)
    {
        if ($property->user_id !== auth()->id()) {
            abort(403, 'Unauthorized');
        }

        return view('landlord.properties.show', compact('property'));
    }

    public function destroy(Property $property)
    {
        // if ($property->user_id !== auth()->id()) {
        //     return response()->json(['error' => 'Unauthorized'], 403);
        // }

        // $property->loadMissing('images');
        // foreach ($property->images as $img) {
        //     $full = public_path(ltrim($img->image_path, '/'));
        //     if (is_file($full)) {
        //         @unlink($full);
        //     }
        // }

        // $property->images()->delete();

        // $property->update(['property_status' => 'pending']);
        // $property->delete();

        // return response()->json(['message' => 'Property deleted']);
    }

private function getSharedFormData()
{
    return [
        'numberarray'         => $this->getNumericOptions(),
        'housetypearray'      => $this->getHouseTypeOptions(),
        'washingMachinearray' => $this->getWashingMachineOptions(),
        'separateEntarray'    => $this->getSeparateEntranceOptions(),
        'housetypeoptions'    => $this->getHouseTypeOptions(),
        'Basementarray'       => $this->getBasementOptions(),
        'propertyTypearray'   => $this->getPropertyTypeOptions(),
        'countries'           => collect([]),
        'Provinces'           => collect([]),
        'Cities'              => collect([]),
    ];
}


    private function getNumericOptions()
    {
        return ['1', '2', '3', '4', '5+'];
    }

    private function getHouseTypeOptions()
    {
        return ['Apartment', 'Condo', 'House', 'Townhouse', 'Basement', 'Duplex', 'Triplex', 'Other'];
    }

    private function getWashingMachineOptions()
    {
        return ['ensuite', 'shared', 'none'];
    }

    private function getSeparateEntranceOptions()
    {
        return ['0' => 'No', '1' => 'Yes'];
    }

    private function getBasementOptions()
    {
        return ['Finished', 'Unfinished', 'Partially Finished', 'None'];
    }

    private function getPropertyTypeOptions()
    {
        return ['Residential', 'Commercial', 'Industrial', 'Mixed Use'];
    }

    private function getCountriesList()
    {
        return \App\Models\Country::all();
    }

    private function getProvincesList()
    {
        return \App\Models\Province::where('country_id', 1)->get();
    }

    private function getCitiesList()
    {
        return \App\Models\City::whereIn('province_id', function($query) {
            $query->select('id')->from('provinces')->where('country_id', 1);
        })->limit(100)->get();
    }

    /** add/update by tanmay das 06-11-26: readable messages for the property tax upload */
    private const TAX_FILE_MESSAGES = [
        'property_tax_file.required' => 'Please upload the property tax bill (PDF).',
        'property_tax_file.mimes'    => 'The property tax bill must be a PDF.',
        'property_tax_file.max'      => 'The property tax bill must not be larger than 5 MB.',
    ];

    /** add/update by tanmay das 06-11-26: stores an uploaded PDF under public/$dir, named like the agreement; null when there is none */
    private function storePdf(?\Illuminate\Http\UploadedFile $file, string $dir, string $prefix): ?string
    {
        if (!$file) {
            return null;
        }
        if (!$file->isValid()) {
            throw new \Exception('Upload failed: ' . $file->getErrorMessage());
        }
        $this->ensurePublicDir($dir);
        $base = Str::limit(Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), '-'), 80, '');
        $filename = $prefix . '_' . now()->format('YmdHis') . '_' . $base . '_' . Str::random(6) . '.pdf';
        $file->move(public_path($dir), $filename);

        return $dir . '/' . $filename;
    }

    private function uploadAgreementFile(Request $request, Property $property = null)
    {
        if (!$request->hasFile('agreement_file')) {
            return $property ? $property->agreement_file_path : null;
        }

        $file = $request->file('agreement_file');
        
        if (!$file->isValid()) {
            throw new \Exception('Agreement upload failed: ' . $file->getErrorMessage());
        }

        // Use the same pattern as property images
        $uploadRelative = 'upload/properties/agreements';
        $this->ensurePublicDir($uploadRelative);
        $targetDir = public_path($uploadRelative);

        // Build filename similar to images
        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext = strtolower($file->getClientOriginalExtension());
        $base = Str::limit(Str::slug($original, '-'), 80, '');
        $stamp = now()->format('YmdHis');
        $rand = Str::random(6);
        $filename = "agreement_{$stamp}_{$base}_{$rand}.{$ext}";
        
        $file->move($targetDir, $filename);
        
        return $uploadRelative . '/' . $filename;
    }

}
