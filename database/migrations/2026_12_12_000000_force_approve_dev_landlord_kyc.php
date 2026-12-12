<?php

use App\Models\LandlordProfile;
use App\Models\TenantKycVerification;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

// add/update by tanmay das 12-12-26: DEV ONLY -- the dev server has no live Didit KYC key, so this
// marks the KYC of the listed test users as approved. Runs only on the dev host / non-production env.
// Run with: php artisan migrate --force
return new class extends Migration
{
    /** Emails of the test users whose KYC should be force-approved. */
    private array $emails = [
        'tanmaydas.technojagat@gmail.com',
    ];

    public function up(): void
    {
        if (! $this->isDevServer()) {
            Log::warning('Skipped force_approve_dev_landlord_kyc: not a dev server.');
            return;
        }

        foreach ($this->emails as $email) {
            $user = User::where('email', $email)->first();
            if (! $user) {
                Log::warning('force_approve_dev_landlord_kyc: user not found', ['email' => $email]);
                continue;
            }

            $dob = $user->date_of_birth
                ?? optional(LandlordProfile::where('user_id', $user->id)->first())->date_of_birth;

            // Reuse the latest KYC row if one exists, otherwise create a new one.
            $kyc = $user->kycVerification ?? new TenantKycVerification(['user_id' => $user->id]);

            $kyc->forceFill([
                'user_id'           => $user->id,
                'session_id'        => $kyc->session_id ?: 'dev-manual-' . $user->id . '-' . now()->timestamp,
                'status'            => TenantKycVerification::STATUS_APPROVED,
                'kyc_name'          => $kyc->kyc_name ?: $user->name,
                'id_first_name'     => $kyc->id_first_name ?: $user->first_name,
                'id_last_name'      => $kyc->id_last_name ?: $user->last_name,
                'id_full_name'      => $kyc->id_full_name ?: $user->name,
                'id_date_of_birth'  => $kyc->id_date_of_birth ?: ($dob ? $dob->toDateString() : null),
                'id_document_type'  => $kyc->id_document_type ?: 'Dev manual approval',
                'name_match_status' => 'match',
                'name_match_reason' => 'Approved manually on dev server (no live KYC key).',
                'name_checked_at'   => now(),
                'rejection_reason'  => null,
                'started_at'        => $kyc->started_at ?: now(),
                'completed_at'      => now(),
            ])->save(); // Eloquent save so the model's saved() hook stamps the profile acknowledgment

            Log::info('force_approve_dev_landlord_kyc: KYC approved', ['user_id' => $user->id, 'kyc_id' => $kyc->id]);
        }
    }

    public function down(): void
    {
        // Intentionally left empty: data fix only.
    }

    private function isDevServer(): bool
    {
        $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);

        return str_starts_with($host, 'dev.')
            || in_array($host, ['localhost', '127.0.0.1'], true)
            || ! app()->environment('production');
    }
};
