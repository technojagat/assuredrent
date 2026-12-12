<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\CredibledWebhookEvent;
use App\Services\CriminalRecordCheckService; // add/update by tanmay das 11-12-26
use App\Support\Credibled\WebhookSignature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * add/update by tanmay das 11-12-26: receives Credibled webhooks (Canadian criminal record checks and reference checks).
 * Every delivery is stored in credibled_webhook_events and nothing else happens here, so the response stays well
 * inside Credibled's 10 second limit.
 * add/update by tanmay das 11-12-26: a verified (or unverified while no secret is set) event is now applied to its
 * criminal_record_checks row by check uuid and marked processed (CriminalRecordCheckService::processWebhookEvent).
 */
class CredibledWebhookController extends Controller
{
    // add/update by tanmay das 11-12-26
    public function __construct(private CriminalRecordCheckService $checks)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $rawBody = (string) $request->getContent();
        $signature = $request->header('X-HMAC-Signature');
        $secret = (string) config('services.credibled.webhook_secret');

        $data = json_decode($rawBody, true);
        $data = is_array($data) ? $data : null;

        if ($secret === '') {
            Log::warning('Credibled webhook received but CREDIBLED_WEBHOOK_SECRET is empty; stored as unverified.');
            $signatureValid = null;
            $mode = null;
        } else {
            $mode = WebhookSignature::verify($rawBody, $signature, $secret);
            $signatureValid = $mode !== null;
        }

        try {
            $event = CredibledWebhookEvent::create([
                'check_uuid'         => $this->field($data, 'uuid', 64),
                'data_type'          => $this->field($data, 'data_type', 50),
                'application_status' => $this->field($data, 'application_status', 50),
                'signature_valid'    => $signatureValid,
                'signature_mode'     => $mode,
                'payload'            => $rawBody,
                'headers'            => [
                    'x-hmac-signature' => $signature !== null ? Str::limit($signature, 255, '') : null,
                    'content-type'     => $request->header('Content-Type'),
                    'user-agent'       => Str::limit((string) $request->userAgent(), 255, ''),
                ],
                'source_ip'          => $request->ip(),
            ]);
        } catch (Throwable $e) {
            // 5xx so Credibled retries the delivery.
            Log::error('Credibled webhook could not be stored', ['error' => $e->getMessage()]);

            return response()->json(['message' => 'Server error'], 500);
        }

        if ($signatureValid === false) {
            Log::warning('Credibled webhook rejected: missing or invalid X-HMAC-Signature', ['event_id' => $event->id]);

            return response()->json(['message' => 'Invalid signature'], 401);
        }

        if ($data === null) {
            Log::warning('Credibled webhook body is not a JSON object', ['event_id' => $event->id]);

            return response()->json(['message' => 'Invalid payload'], 400);
        }

        Log::info('Credibled webhook stored', [
            'event_id'           => $event->id,
            'check_uuid'         => $event->check_uuid,
            'data_type'          => $event->data_type,
            'application_status' => $event->application_status,
            'verified'           => $signatureValid,
        ]);

        // add/update by tanmay das 11-12-26: apply it to the matching criminal record check (by check uuid) and mark
        // the event processed. A failure here is logged and the event stays unprocessed for the scheduled sync --
        // the delivery itself was stored, so Credibled still gets a 200.
        try {
            $this->checks->processWebhookEvent($event);
        } catch (Throwable $e) {
            Log::error('Credibled webhook could not be applied', ['event_id' => $event->id, 'error' => $e->getMessage()]);
        }

        return response()->json(['received' => true]);
    }

    /**
     * Scalar top-level payload field as a trimmed string, or null.
     */
    private function field(?array $data, string $key, int $max): ?string
    {
        $value = $data[$key] ?? null;
        if (!is_scalar($value) || (string) $value === '') {
            return null;
        }

        return Str::limit((string) $value, $max, '');
    }
}
