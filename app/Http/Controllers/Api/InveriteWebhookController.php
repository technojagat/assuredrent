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
        // add/update by tanmay das 04-12-26: the payload is the tenant's bank data and the headers carry the signature --
        // only the request id and status are logged now
        Log::info('🔥 Inverite Webhook Received', [
            'request' => $request->input('request'),
            'status'  => $request->input('status'),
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
            // add/update by tanmay das 04-12-26: never log the expected signature (it is a valid signature for this body)
            Log::warning('❌ Invalid Inverite webhook signature', ['request' => $request->input('request')]);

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

        if (InveriteService::isFailedStatus($status)) {
            // add/update by tanmay das 04-12-26: shared handler -- also emails the tenant and the landlord
            $service->processFailed(
                $verification,
                $request->all(),
                $request->input('message') ?? $request->input('error')
            );
        }

        return response()->json([
            'message' => 'Webhook received'
        ]);
    }
}