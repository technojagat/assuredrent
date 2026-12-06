<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Mail\AdminLandlordProfileSubmittedMail;
use App\Mail\LandlordProfileSubmittedMail;
use App\Models\LandlordDocument;
use App\Models\LandlordProfile;
use App\Models\User;
use App\Services\TimezoneService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

// add/update by tanmay das 30-11-26: Landlord onboarding (Government ID upload) & My Profile status page
class LandlordOnboardingController extends Controller
{
    private function ensurePublicDir(string $relative): string
    {
        $dir = public_path(trim($relative, '/'));
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    private function buildPublicUploadName(UploadedFile $file, string $prefix = 'landlord_id'): array
    {
        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext      = strtolower($file->getClientOriginalExtension());
        $base     = Str::limit(Str::slug($original, '-'), 80, '');
        $stamp    = now()->format('YmdHis');
        $rand     = Str::random(6);
        $filename = "{$prefix}_{$stamp}_{$base}_{$rand}.{$ext}";
        return [$filename, $ext];
    }

    public function documents()
    {
        $user = auth()->user();
        $profile = LandlordProfile::firstOrCreate(
            ['user_id' => $user->id],
            ['status'  => LandlordProfile::STATUS_INCOMPLETE]
        );

        if ($profile->status === LandlordProfile::STATUS_APPROVED) {
            return redirect()->route('landlord.profile.show')
                ->with('info', 'Your landlord profile is already approved.');
        }

        $docs = $user->landlordDocuments()->get()->keyBy(fn ($d) => "{$d->category}_{$d->slot}");

        return view('landlord.onboarding.documents', compact('profile', 'docs'));
    }

    public function storeDocuments(Request $request)
    {
        $user = auth()->user();
        $profile = LandlordProfile::firstOrCreate(
            ['user_id' => $user->id],
            ['status'  => LandlordProfile::STATUS_INCOMPLETE]
        );

        if ($profile->status === LandlordProfile::STATUS_APPROVED) {
            return redirect()->route('landlord.profile.show')
                ->with('info', 'Your landlord profile is already approved.');
        }

        $existingDocs = $user->landlordDocuments()
            ->where('category', LandlordDocument::CAT_ID_PROOF)
            ->get()
            ->keyBy('slot');

        $rules = [];
        $messages = [];

        foreach ([1, 2] as $slot) {
            $hasExisting = isset($existingDocs[$slot]) && $existingDocs[$slot]->file_exists;

            $rules["id_proof_{$slot}_type"] = [
                'required',
                Rule::in(LandlordDocument::VALID_ID_TYPES),
            ];

            $rules["id_proof_{$slot}"] = [
                $hasExisting ? 'nullable' : 'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:2048',
                function ($attribute, $value, $fail) use ($slot) {
                    if ($value instanceof UploadedFile) {
                        $ext = strtolower($value->getClientOriginalExtension());
                        if (in_array($ext, ['jpg', 'jpeg', 'png'], true) && $value->getSize() > 1048576) {
                            $fail("ID Proof {$slot} image size must not exceed 1MB (or upload a PDF up to 2MB).");
                        }
                    }
                },
            ];

            $messages["id_proof_{$slot}_type.required"] = "Please select an ID type for ID Proof {$slot}.";
            $messages["id_proof_{$slot}.required"]      = "Please upload a document for ID Proof {$slot}.";
            $messages["id_proof_{$slot}.mimes"]         = "ID Proof {$slot} must be a PDF, JPG, or PNG file.";
            $messages["id_proof_{$slot}.max"]           = "ID Proof {$slot} must not exceed 2MB.";
        }

        $validated = $request->validate($rules, $messages);

        foreach ([1, 2] as $slot) {
            $field   = "id_proof_{$slot}";
            $idType  = $validated["id_proof_{$slot}_type"];

            if ($request->hasFile($field)) {
                $file = $request->file($field);
                if (!$file->isValid()) {
                    return back()->withInput()->with('error', "ID Proof {$slot} upload failed: " . $file->getErrorMessage());
                }

                $relativeDir = "upload/landlords/{$user->id}/ID_PROOF/slot-{$slot}";
                $this->ensurePublicDir($relativeDir);

                [$filename] = $this->buildPublicUploadName($file, 'id_proof');
                $file->move(public_path($relativeDir), $filename);

                LandlordDocument::updateOrCreate(
                    [
                        'user_id'  => $user->id,
                        'category' => LandlordDocument::CAT_ID_PROOF,
                        'slot'     => $slot,
                    ],
                    [
                        'doc_name'    => $idType,
                        'file_path'   => $relativeDir . '/' . $filename,
                        'uploaded_at' => now(),
                    ]
                );
            } else {
                LandlordDocument::where([
                    'user_id'  => $user->id,
                    'category' => LandlordDocument::CAT_ID_PROOF,
                    'slot'     => $slot,
                ])->update(['doc_name' => $idType]);
            }
        }

        $profile->status              = LandlordProfile::STATUS_PENDING;
        $profile->admin_note          = null;
        $profile->submitted_at        = now();
        $profile->submission_timezone = TimezoneService::postedTimezone($request);
        $profile->save();

        $documentsCount = $user->landlordDocuments()->count();

        if ($user->email) {
            try {
                Mail::to($user->email)->send(new LandlordProfileSubmittedMail($user, $profile, $documentsCount));
            } catch (\Throwable $e) {
                Log::error('Landlord profile submitted mail failed', [
                    'user_id' => $user->id,
                    'error'   => $e->getMessage(),
                ]);
            }
        }

        $rawAdminEmails = \App\Support\Settings::get('ADMIN_EMAILS') ?: config('mail.admin_emails', env('ADMIN_EMAILS'));
        $adminEmails = collect(preg_split('/[,\s;]+/', (string) $rawAdminEmails, -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($e) => trim($e))
            ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->all();

        if (empty($adminEmails) && config('mail.from.address')) {
            $adminEmails = [config('mail.from.address')];
        }

        if (!empty($adminEmails)) {
            try {
                Mail::to($adminEmails)->send(new AdminLandlordProfileSubmittedMail($user, $profile, $documentsCount));
            } catch (\Throwable $e) {
                Log::error('Admin landlord profile submitted mail failed', [
                    'user_id' => $user->id,
                    'error'   => $e->getMessage(),
                ]);
            }
        }

        return redirect()
            ->route('landlord.profile.show')
            ->with('profile_submitted', 'Your landlord profile has been submitted and is awaiting document verification and admin approval. You will be notified by email upon approval or rejection.');
    }

    public function show()
    {
        $user = auth()->user();
        $profile = LandlordProfile::firstOrCreate(
            ['user_id' => $user->id],
            ['status'  => LandlordProfile::STATUS_INCOMPLETE]
        );
        $documents = $user->landlordDocuments()->orderBy('slot')->get();
        $kyc = $user->kycVerification;

        return view('landlord.profile.show', compact('user', 'profile', 'documents', 'kyc'));
    }
}
