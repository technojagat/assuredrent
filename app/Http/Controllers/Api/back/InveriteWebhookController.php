<?php

namespace App\Http\Controllers\Api;

use App\Events\IncomeVerificationCompleted;
use App\Http\Controllers\Controller;
use App\Models\IncomeVerification;
use App\Services\InveriteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class InveriteWebhookController extends Controller
{
    public function __invoke(Request $request, InveriteService $service)
    {
        Log::info('🔥 Inverite webhook HIT', $request->all());

        // 1. Verify webhook secret
        $secret = $request->header('X-Inverite-Secret');

        if ($secret !== config('services.inverite.webhook_secret')) {
            Log::warning('❌ Invalid webhook secret');
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // 2. Get request GUID
        $requestGuid = $request->input('request_guid')
            ?? $request->input('requestGuid');

        if (!$requestGuid) {
            Log::warning('❌ Missing request_guid');
            return response()->json(['message' => 'Missing request_guid'], 400);
        }

        // 3. Find verification
        $verification = IncomeVerification::where('request_guid', $requestGuid)->first();

        if (!$verification) {
            Log::warning('❌ Verification not found', [
                'request_guid' => $requestGuid
            ]);

            return response()->json(['message' => 'Not found'], 404);
        }

        Log::info('📌 Verification found', [
            'id' => $verification->id
        ]);

        // 4. IMPORTANT: use service (single source of truth)
        $status = strtolower($request->input('status', ''));

        if (in_array($status, ['verified', 'completed', 'success'])) {

            Log::info('✅ Marking verification as VERIFIED');

            // update basic info
            $verification->update([
                'status' => IncomeVerification::STATUS_VERIFIED,
                'verified_at' => now(),
                'api_response' => $request->all(),
            ]);

            // load relations for event
            $verification->load([
                'application.tenant',
                'property',
            ]);

            // 🔥 FIRE EVENT (tenant + landlord + admin emails)
            event(new IncomeVerificationCompleted($verification));

            Log::info('🚀 Event fired: IncomeVerificationCompleted');
        } elseif (in_array($status, ['failed', 'error'])) {

            Log::info('❌ Verification failed');

            $verification->update([
                'status' => IncomeVerification::STATUS_FAILED,
                'failure_reason' => $request->input('message'),
            ]);
        }

        return response()->json([
            'message' => 'Webhook processed successfully'
        ]);
    }
}
