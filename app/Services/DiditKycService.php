<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DiditKycService
{
    protected string $apiKey;
    protected string $appId;
    protected string $webhookSecret;
    protected string $baseUrl = 'https://verification.didit.me/v3';

    public function __construct()
    {
        $this->apiKey = config('services.didit.api_key');
        $this->appId = config('services.didit.app_id');
        $this->webhookSecret = (string) config('services.didit.webhook_secret');
        // add/update by tanmay das 10-10-26: removed the per-request "Didit Config" log -- it wrote the
        // first 10 characters of the API key to laravel.log every time this service was built.
    }

    /**
     * Create a verification session
     */
    public function createSession(string $workflowId, array $userData = []): array
    {
        try {
            // Validate config
            if (empty($this->apiKey)) {
                throw new \Exception('Didit API Key is not configured');
            }
            
            if (empty($workflowId)) {
                throw new \Exception('Didit Workflow ID is not configured');
            }

            $payload = [
            'workflow_id' => $workflowId,
            'callback' => route('tenant.kyc.callback'),
            'callback_method' => 'both',
            'vendor_data' => json_encode([
                'user_id' => $userData['user_id'] ?? null,
                'email' => $userData['email'] ?? null,
            ]),
        ];

            Log::info('Didit Create Session Request', [
                'url' => "{$this->baseUrl}/session/",
                'workflow_id' => $workflowId,
                'callback' => $payload['callback'],
            ]);

            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->timeout(30)->post("{$this->baseUrl}/session/", $payload);

            Log::info('Didit Create Session Response', [
                'status' => $response->status(),
                'body' => $response->body(),
                'headers' => $response->headers(),
            ]);

            if (!$response->successful()) {
                $errorBody = $response->json();
                $errorMessage = $errorBody['message'] ?? $errorBody['error'] ?? $response->body();
                throw new \Exception('Didit API Error: ' . $errorMessage);
            }

            return $response->json();
            
        } catch (\Exception $e) {
            Log::error('Didit Service Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Get session details
     */
    public function getSession(string $sessionId): array
    {
        $response = Http::withHeaders([
            'x-api-key' => $this->apiKey,
            'Accept' => 'application/json',
        ])->timeout(15)->get("{$this->baseUrl}/session/{$sessionId}/decision/"); // add/update by tanmay das 10-10-26: timeout
    
        if (!$response->successful()) {
            throw new \Exception('Failed to get session: ' . $response->body());
        }
    
        return $response->json();
    }

    // add/update by tanmay das 10-10-26: webhook signature check, per https://docs.didit.me/integration/webhooks
    // -- X-Timestamp must be within 5 minutes; then X-Signature (HMAC-SHA256 hex of the raw body) or,
    // failing that, X-Signature-V2 (HMAC of the key-sorted, compact, unescaped-Unicode JSON).
    // X-Signature-Simple is deliberately NOT accepted: it signs only the envelope, not the decision.
    public const WEBHOOK_TOLERANCE_SECONDS = 300;

    /**
     * @return array{ok: bool, reason: string} reason = the header that matched, or why it failed
     */
    public function verifyWebhook(string $rawBody, ?string $timestamp, ?string $signature, ?string $signatureV2): array
    {
        if (empty($this->webhookSecret)) {
            return ['ok' => false, 'reason' => 'DIDIT_WEBHOOK_SECRET is not configured'];
        }

        if ($timestamp === null || !ctype_digit($timestamp)) {
            return ['ok' => false, 'reason' => 'missing or invalid X-Timestamp'];
        }

        if (abs(time() - (int) $timestamp) > self::WEBHOOK_TOLERANCE_SECONDS) {
            return ['ok' => false, 'reason' => 'X-Timestamp is older than 5 minutes (possible replay)'];
        }

        if ($signature) {
            if (hash_equals(hash_hmac('sha256', $rawBody, $this->webhookSecret), $signature)) {
                return ['ok' => true, 'reason' => 'X-Signature'];
            }
        }

        if ($signatureV2) {
            $canonical = $this->canonicalJson($rawBody);
            if ($canonical !== null && hash_equals(hash_hmac('sha256', $canonical, $this->webhookSecret), $signatureV2)) {
                return ['ok' => true, 'reason' => 'X-Signature-V2'];
            }
        }

        if (!$signature && !$signatureV2) {
            return ['ok' => false, 'reason' => 'no X-Signature / X-Signature-V2 header'];
        }

        return ['ok' => false, 'reason' => 'signature does not match'];
    }

    /** Didit's V2 canonical form: keys sorted recursively, compact, unescaped slashes/Unicode, 100.0 -> 100. */
    private function canonicalJson(string $rawBody): ?string
    {
        $decoded = json_decode($rawBody, false); // objects stay objects, so {} isn't turned into []
        if (json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }

        $sort = function ($value) use (&$sort) {
            if (is_object($value)) {
                $props = get_object_vars($value);
                ksort($props, SORT_STRING);
                $out = new \stdClass();
                foreach ($props as $k => $v) {
                    $out->{$k} = $sort($v);
                }
                return $out;
            }
            if (is_array($value)) {
                return array_map($sort, $value);
            }
            if (is_float($value) && floor($value) === $value && abs($value) < PHP_INT_MAX) {
                return (int) $value;
            }
            return $value;
        };

        $encoded = json_encode($sort($decoded), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $encoded === false ? null : $encoded;
    }
}