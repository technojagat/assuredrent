<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = Auth::user(); // Remove the load() since we no longer have relationships
        $identityLocked = $this->identityLocked($user); // add/update by tanmay das 14-10-26
        $identityLockReason = $this->identityLockReason($user); // add/update by tanmay das 28-10-26
        $showDob     = $this->showsDateOfBirth($user);     // add/update by tanmay das 30-11-26
        $dobEditable = $this->dateOfBirthEditable($user);
        return view('profile.edit', compact('user', 'identityLocked', 'identityLockReason', 'showDob', 'dobEditable'));
    }

    // add/update by tanmay das 14-10-26: once a tenant's KYC is approved, the name and
    // email they were verified under can no longer be changed from the profile page.
    // add/update by tanmay das 28-10-26: also locked as soon as admin approves the tenant profile.
    private function identityLocked($user): bool
    {
        return $this->identityLockReason($user) !== null;
    }

    // add/update by tanmay das 28-10-26: 'profile' (admin approved the tenant profile), 'kyc', or null.
    // add/update by tanmay das 30-11-26: extended to landlord profiles & KYC too.
    private function identityLockReason($user): ?string
    {
        if ($user->role === 'tenant') {
            if (optional($user->tenantProfile)->status === 'Approved') {
                return 'profile';
            }
            return optional($user->kycVerification)->isApproved() ? 'kyc' : null;
        }

        if ($user->role === 'landlord') {
            if (optional($user->landlordProfile)->status === 'Approved') {
                return 'profile';
            }
            return optional($user->kycVerification)->isApproved() ? 'kyc' : null;
        }

        return null;
    }

    // add/update by tanmay das 30-11-26: date of birth is a tenant / landlord field. It locks together with the
    // name once the identity is locked (approved profile or KYC) - but only if one is on file, so an older
    // account that never entered it can still add it.
    private function showsDateOfBirth($user): bool
    {
        return in_array($user->role, ['tenant', 'landlord'], true);
    }

    private function dateOfBirthEditable($user): bool
    {
        return $this->showsDateOfBirth($user) && !($this->identityLocked($user) && $user->date_of_birth);
    }

    private function ensurePublicDir(string $relative): string
    {
        $dir = public_path(trim($relative, '/'));
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    private function buildPublicUploadName(UploadedFile $file): array
    {
        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext      = strtolower($file->getClientOriginalExtension());
        $base     = Str::limit(Str::slug($original, '-'), 80, '');
        $stamp    = now()->format('YmdHis');
        $rand     = Str::random(6);
        $filename = "profile_image_{$stamp}_{$base}_{$rand}.{$ext}";
        return [$filename, $ext];
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        // Only require password fields if user is attempting a change
        $passwordRules = [];
        if ($request->filled('current_password') || $request->filled('new_password')) {
            $passwordRules = [
                'current_password' => ['required'],
                'new_password'     => ['required', 'min:6', 'confirmed'],
            ];
        }

        // add/update by tanmay das 14-10-26: KYC-approved tenants can't change name/email,
        // so those fields are neither validated nor written (posted values are ignored).
        $identityLocked = $this->identityLocked($user);
        $identityRules = $identityLocked ? [] : [
            // Name parts
            'first_name'   => ['required', 'string', 'max:100'],
            'middle_name'  => ['nullable', 'string', 'max:100'],
            'last_name'    => ['required', 'string', 'max:100'],

            // Email
            'email'        => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ];

        // add/update by tanmay das 30-11-26: date of birth (tenant / landlord, 18+), only while editable
        $dobEditable = $this->dateOfBirthEditable($user);
        $dobRules = $dobEditable ? ['date_of_birth' => \App\Models\User::dateOfBirthRules(true)] : [];

        $validated = $request->validate(array_merge($identityRules, $dobRules, [
            // Mobile
            'mobile'       => ['required', 'regex:/^\d{3}-\d{3}-\d{4}$/'],

            // Address - now text fields
            'user_address' => ['nullable', 'string', 'max:500'],
            'house_no'     => ['nullable', 'string', 'max:100'],
            'street_name'  => ['nullable', 'string', 'max:255'],
            'country'      => ['required', 'string', 'max:255'], // Now text
            'province'     => ['required', 'string', 'max:255'], // Now text
            'city'         => ['required', 'string', 'max:255'], // Now text
            'postal_code'  => ['required', 'string', 'max:20'],

            // Profile picture
            'profile_picture' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], $passwordRules), \App\Models\User::dateOfBirthMessages());

        // Handle password change
        if ($request->filled('current_password')) {
            if (!Hash::check($request->current_password, $user->password)) {
                return back()->withErrors(['current_password' => 'Current password is incorrect.'])->withInput();
            }
            $user->password = Hash::make($request->new_password);
        }

        // Handle avatar upload
        if ($request->hasFile('profile_picture')) {
            $file = $request->file('profile_picture');

            if (!$file->isValid()) {
                return back()
                    ->withErrors(['profile_picture' => 'Upload failed: '.$file->getErrorMessage()])
                    ->withInput();
            }

            $uploadRelative = 'upload/profiles';
            $this->ensurePublicDir($uploadRelative);
            $targetDir = public_path($uploadRelative);

            [$filename] = $this->buildPublicUploadName($file);
            $file->move($targetDir, $filename);
            $relativePath = $uploadRelative . '/' . $filename;

            // Delete old file from disk if present
            if (!empty($user->avatar)) {
                $oldFull = public_path(ltrim($user->avatar, '/'));
                if (is_file($oldFull)) {
                    @unlink($oldFull);
                }
            }

            $user->avatar = $relativePath;
        }

        // Fill the simple fields
        if (!$identityLocked) {
            $user->first_name  = $validated['first_name'];
            $user->middle_name = $validated['middle_name'] ?? null;
            $user->last_name   = $validated['last_name'];
            $user->name        = trim($validated['first_name'].' '.$validated['last_name']);

            $user->email       = $validated['email'];
        }
        if ($dobEditable) {
            $user->date_of_birth = $validated['date_of_birth']; // add/update by tanmay das 30-11-26
        }
        $user->mobile      = $validated['mobile'];

        $user->user_address = $validated['user_address'] ?? null;
        $user->house_no    = $validated['house_no'] ?? null;
        $user->street_name = $validated['street_name'] ?? null;
        $user->country     = $validated['country'];
        $user->province    = $validated['province'];
        $user->city        = $validated['city'];
        $user->postal_code = $validated['postal_code'];

        $user->save();

        return redirect()->route('profile.edit')->with('success', 'Profile updated successfully.');
    }
}