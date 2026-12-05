<?php

namespace App\Services;

use App\Events\IncomeVerificationCompleted;
use App\Models\IncomeVerification;
use App\Models\TenantApplication;
use App\Models\User;
use App\Support\InveriteFakePayload;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class InveriteService
{
    /*
    |--------------------------------------------------------------------------
    | Create Verification
    |--------------------------------------------------------------------------
    */


    public function isFake(): bool
    {
        return (bool) config('services.inverite.fake') && app()->environment('local');
    }

    /**
     * add/update by tanmay das 15-08-26: fail loudly when the Inverite credentials
     * aren't configured, instead of posting to a null URL (TypeError) or sending a
     * null Auth header (opaque 401 from Inverite).
     */
    protected function requireConfig(string $key): string
    {
        $value = config("services.inverite.$key");

        if (blank($value)) {
            throw new RuntimeException(
                "Inverite is not configured: services.inverite.$key is empty. Set the matching INVERITE_* value in .env and run php artisan config:clear."
            );
        }

        return $value;
    }

    public function createVerification(TenantApplication $application, User $tenant): array
    {
        return $this->createVerificationFor($tenant, (string) $application->application_id, $application);
    }

    /**
     * add/update by tanmay das 04-12-26: the Inverite request itself, keyed by a reference id. A landlord request uses
     * the application number; a tenant's own request (no application) passes its own reference.
     */
    public function createVerificationFor(User $tenant, string $referenceId, ?TenantApplication $application = null): array
    {
        if ($this->isFake()) {
            $data = $application
                ? InveriteFakePayload::create($application, $tenant)
                : InveriteFakePayload::createForReference($referenceId);

            Log::info('Inverite FAKE create (local dev, no API call)', [
                'application_id' => $application?->id,
                'reference_id'   => $referenceId,
                'request_guid'   => $data['request_guid'],
            ]);

            return [
                'request_payload' => ['fake' => InveriteFakePayload::MARKER, 'application_id' => $application?->id, 'reference_id' => $referenceId],
                'response'        => $data,
                'request_guid'    => $data['request_guid'],
                'iframeurl'       => $data['iframeurl'],
                'username'        => $data['username'],
                'password'        => $data['password'],
            ];
        }

        $createUrl = $this->requireConfig('create_url');
        $token     = $this->requireConfig('token');

         $payload = [
            'siteID'      => $this->requireConfig('site_id'),
            'email'       => $tenant->email,
            'firstname'   => $tenant->first_name ?? "firstname",
            'middlename'  => $tenant->middle_name ?? "Middlename",
            'lastname'    => $tenant->last_name ?? "lastname",
            'referenceid' => $referenceId,
            'ip'          => request()->ip(),
            'type'        => 'web',
            'days'        => 60,
        ];

        $response = Http::timeout(30)
            ->acceptJson()
            ->withHeaders([
                'Auth' => $token,
            ])
            ->post($createUrl, $payload);

        if (!$response->successful()) {
            // add/update by tanmay das 21-08-26: surface the HTTP status. A bare
            // "API failed" hides the difference between a rejected key (401/JSON from the
            // API) and the edge refusing the connection outright (403/HTML), which is what
            // an IP-allowlist or geo block looks like. No token is logged or shown.
            Log::error('Inverite Create API failed', [
                'status'   => $response->status(),
                'url'      => $createUrl,
                'body_head' => substr(strip_tags($response->body()), 0, 200),
            ]);

            throw new RuntimeException(
                'Inverite Create API failed (HTTP '.$response->status().'). '
                .($response->status() === 403
                    ? 'Inverite refused the connection from this server - the credentials were never checked. This is an IP allowlist or geo block; ask Inverite to allowlist this server IP.'
                    : 'Check the Inverite credentials and INVERITE_BASE_URL.')
            );
        }

        $data = $response->json();

        if (!is_array($data)) {
            throw new RuntimeException('Inverite Create API returned a response that is not JSON. Please try again later.');
        }

        // add/update by tanmay das 04-12-26: the response holds the tenant's Inverite username/password -- log keys only
        Log::info('Inverite Create Response', ['keys' => array_keys($data), 'request_guid' => $data['request_guid'] ?? null]);

        if (!empty($data['errors'])) {
            throw new RuntimeException(implode(', ', (array) $data['errors']));
        }

        // add/update by tanmay das 12-10-26: Inverite can answer 2xx without an iframe URL
        // (e.g. an {"error": ...} / {"message": ...} body). Reading $data['iframeurl'] blindly
        // threw "Undefined array key" straight into the landlord's toast. Accept any key casing,
        // and otherwise fail with Inverite's own message (keys only are logged, no PII).
        $iframeUrl = collect($data)->first(fn ($v, $k) => strtolower((string) $k) === 'iframeurl' && filled($v));

        if (!$iframeUrl) {
            Log::error('Inverite Create API returned no iframeurl', ['keys' => array_keys($data)]);

            $apiMessage = $data['error'] ?? $data['message'] ?? $data['status'] ?? null;

            throw new RuntimeException(
                'Inverite did not return a verification link'
                .(is_string($apiMessage) && $apiMessage !== '' ? ': '.$apiMessage : '.')
                .' Please try again, or contact support if it keeps happening.'
            );
        }

        return [
            'request_payload' => $payload,
            'response'        => $data,
            'request_guid'    => $data['request_guid'] ?? null,
            'iframeurl'      => $iframeUrl,
            'username'       => $data['username'] ?? null,
            'password'       => $data['password'] ?? null,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Fetch Verification (Polling)
    |--------------------------------------------------------------------------
    */

    public function fetchVerification(string $requestGuid): array
    {
        if ($this->isFake()) {
            // Mirrors whatever the local row already says rather than always reporting
            // 'Verified'. Otherwise the every-minute income-verification:sync command would
            // auto-complete every request the moment it was created, and the tenant-facing
            // half of the flow could never be tested.
            $verification = IncomeVerification::where('request_guid', $requestGuid)->first();

            if ($verification && $verification->status === IncomeVerification::STATUS_VERIFIED) {
                return InveriteFakePayload::verified($verification);
            }

            return ['status' => 'Pending', 'request' => $requestGuid, 'fake' => InveriteFakePayload::MARKER];
        }

        $response = Http::timeout(30)
            ->acceptJson()
            ->withHeaders([
                'Auth' => $this->requireConfig('token'),
            ])
            ->get($this->requireConfig('fetch_url') . '/' . $requestGuid);

        return $response->json();
    }

    /*
    |--------------------------------------------------------------------------
    | Polling Sync
    |--------------------------------------------------------------------------
    */

    public function syncVerificationStatus(IncomeVerification $verification): bool
    {

        // STOP if already processed
        if ($verification->status === IncomeVerification::STATUS_VERIFIED) {
            Log::info('⛔ Already verified, skipping polling', [
                'request_guid' => $verification->request_guid
            ]);

            return false;
        }

        Log::info('📡 Polling verification', [
            'request_guid' => $verification->request_guid
        ]);

        $data = $this->fetchVerification($verification->request_guid);

        // add/update by tanmay das 04-12-26: the fetch response is the tenant's bank data -- log the status only
        $status = is_array($data) ? ($data['status'] ?? null) : null;
        Log::info('📥 Fetch response', ['request_guid' => $verification->request_guid, 'status' => $status]);

        $verification->forceFill([
            'last_synced_at' => now(),
            'sync_attempts'  => (int) $verification->sync_attempts + 1,
        ])->save();

        if ($status === 'Verified') {

            return $this->processVerified($verification, $data);
        }

        // add/update by tanmay das 04-12-26: a failed result found by polling is handled like a failed webhook
        if (self::isFailedStatus($status)) {
            return $this->processFailed($verification, $data, $data['message'] ?? $data['error'] ?? null);
        }

        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | SINGLE SOURCE OF TRUTH
    |--------------------------------------------------------------------------
    */

    public function processVerified(
        IncomeVerification $verification,
        array $data
    ): bool {


        if ($verification->status === IncomeVerification::STATUS_VERIFIED) {
            Log::info('⛔ processVerified skipped (already verified)', [
                'request_guid' => $verification->request_guid
            ]);

            return false;
        }

        $verification->update([
            'status' => IncomeVerification::STATUS_VERIFIED,
            'verified_at' => $data['complete_datetime'] ?? now(),
            'api_response' => $data,
            'webhook_payload' => $data,
            'webhook_received_at' => now(),
        ]);

        // add/update by tanmay das 04-12-26: removed the tenant_applications.income_verification_status write -- that
        // column does not exist and it is not fillable, so the line never saved anything. The status shown everywhere
        // is read from income_verifications.

        $verification->load([
            'application.tenant',
            'property.user',
        ]);

        event(new IncomeVerificationCompleted($verification));

        Log::info('🚀 IncomeVerificationCompleted fired');

        return true;
    }

    /** add/update by tanmay das 04-12-26: Inverite statuses that mean the tenant's verification did not succeed */
    public static function isFailedStatus(?string $status): bool
    {
        return in_array(strtolower((string) $status), ['failed', 'error', 'declined'], true);
    }

    /**
     * add/update by tanmay das 04-12-26: one place for a failed verification (webhook, polling, local simulator):
     * marks it failed and emails the tenant and the landlord, who were not told anything before. A verification that
     * is already verified or already failed is left alone, so a repeated webhook sends nothing twice.
     */
    public function processFailed(IncomeVerification $verification, array $data = [], ?string $reason = null): bool
    {
        if (in_array($verification->status, [IncomeVerification::STATUS_VERIFIED, IncomeVerification::STATUS_FAILED], true)) {
            return false;
        }

        $verification->update([
            'status'              => IncomeVerification::STATUS_FAILED,
            'failure_reason'      => $reason ?: 'Verification failed',
            'api_response'        => $data ?: $verification->api_response,
            'webhook_payload'     => $data ?: $verification->webhook_payload,
            'webhook_received_at' => now(),
        ]);

        $verification->load(['tenant', 'property.user']);

        $recipients = [
            'tenant'   => $verification->tenant?->email,
            'landlord' => $verification->property?->user?->email,
        ];

        foreach ($recipients as $role => $email) {
            if (! $email) {
                continue;
            }
            try {
                \Illuminate\Support\Facades\Mail::to($email)->sendNow(new \App\Mail\IncomeVerificationFailedMail($verification, $role));
            } catch (\Throwable $e) {
                Log::error('Income verification failed-email could not be sent', [
                    'verification_id' => $verification->id,
                    'role'            => $role,
                    'error'           => $e->getMessage(),
                ]);
            }
        }

        Log::info('❌ Verification marked as failed', ['verification_id' => $verification->id]);

        return true;
    }
}
