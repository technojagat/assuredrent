<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IncomeVerification;
use App\Services\InveriteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class InveriteWebhookController extends Controller
{
    public function __invoke(Request $request, InveriteService $service)
    {
        Log::info('🔥 Inverite Webhook Received', [
            'headers' => $request->headers->all(),
            'payload' => $request->all(),
        ]);

        /*
        |--------------------------------------------------------------------------
        | Verify Signature (X-Mac-Signature)
        |--------------------------------------------------------------------------
        */

        $signature = $request->header('X-Mac-Signature');

        if (!$signature) {
            Log::warning('❌ Missing X-Mac-Signature');

            return response()->json(['message' => 'Missing signature'], 401);
        }

        $payload = $request->getContent();

        $expectedSignature = rtrim(strtr(
            base64_encode(
                hash_hmac(
                    'sha256',
                    $payload,
                    config('services.inverite.legacytoken'),
                    true
                )
            ),
            '+/',
            '-_'
        ), '=');

        if (!hash_equals($expectedSignature, $signature)) {
            Log::warning('❌ Invalid signature', [
                'received' => $signature,
                'expected' => $expectedSignature,
            ]);

            return response()->json(['message' => 'Unauthorized'], 401);
        }

        Log::info('✅ Signature verified');

        /*
        |--------------------------------------------------------------------------
        | Find Verification
        |--------------------------------------------------------------------------
        */

        $requestGuid = $request->input('request');

        if (!$requestGuid) {
            return response()->json(['message' => 'Missing request'], 400);
        }

        $verification = IncomeVerification::where('request_guid', $requestGuid)->first();

        if (!$verification) {
            Log::warning('❌ Verification not found', [
                'request' => $requestGuid,
            ]);

            return response()->json(['message' => 'Not found'], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | Handle Status
        |--------------------------------------------------------------------------
        */

        $status = strtolower($request->input('status', ''));

        if (in_array($status, ['verified', 'completed', 'success'])) {

            $service->processVerified(
                $verification,
                $request->all()
            );

            return response()->json([
                'message' => 'Verification processed successfully'
            ]);
        }

        if (in_array($status, ['failed', 'error', 'declined'])) {

            $verification->update([
                'status' => IncomeVerification::STATUS_FAILED,
                'failure_reason' => $request->input('message')
                    ?? $request->input('error')
                    ?? 'Verification failed',
                'api_response' => $request->all(),
                'webhook_payload' => $request->all(),
                'webhook_received_at' => now(),
            ]);

            Log::info('❌ Verification marked as failed');
        }

        return response()->json([
            'message' => 'Webhook received'
        ]);
    }
}