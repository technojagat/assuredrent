<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\RequiredDocument;
use App\Models\TenantKycVerification;
use App\Models\TenantProfile;
use App\Services\DiditKycService;
use App\Services\KycNameMatcher; // add/update by tanmay das 10-10-26
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class KycController extends Controller
{
    protected DiditKycService $kycService;

    public function __construct(DiditKycService $kycService)
    {
        $this->kycService = $kycService;
    }

    public function callback(Request $request)
    {
        $sessionId = $request->query('verificationSessionId');
        $status = $request->query('status');
        // add/update by tanmay das 30-11-26: route back to the matching role's KYC page (landlord vs tenant)
        $targetRoute = (Auth::check() && Auth::user()->role === 'landlord')
            ? 'landlord.kyc.start'
            : 'tenant.kyc.start';

        if (!$sessionId) {
            return redirect()->route($targetRoute)
                ->with('error', 'Verification session not found.');
        }

        $session = $this->kycService->getSession($sessionId);

        if (($session['status'] ?? null) === 'Approved') {
            return redirect()->route($targetRoute);
        }

        if (($session['status'] ?? null) === 'Declined') {
            return redirect()->route($targetRoute);
        }

        return redirect()->route($targetRoute);
    }

    public function start()
    {
        $user = Auth::user();

        if ($user->hasApprovedKyc()) {
            return redirect()->intended(route('tenant.properties.index'))
                ->with('success', 'Your KYC is already verified.');
        }


        $pendingVerification = TenantKycVerification::where('user_id', $user->id)
            ->where('status', TenantKycVerification::STATUS_PENDING)
            ->first();

        $pendingReviewVerification = TenantKycVerification::where('user_id', $user->id)
            ->where('status', TenantKycVerification::STATUS_PENDING_REVIEW)
            ->first();

        $rejectedVerification = TenantKycVerification::where('user_id', $user->id)
            ->where('status', TenantKycVerification::STATUS_REJECTED)
            ->latest()
            ->first();

        // add/update by tanmay das 03-08-26: gate the "Start Verification" / rejected "Try Again"
        // buttons (both post to initialize()) behind the admin-managed acknowledgement popup --
        // only relevant while nothing is pending/pending_review/approved yet.
        $profile = TenantProfile::where('user_id', $user->id)->first();
        $kycAckItems = collect();
        $needsKycAcknowledgment = false;

        if ($profile && !$pendingVerification && !$pendingReviewVerification) {
            $kycAckItems = RequiredDocument::forContext(RequiredDocument::CONTEXT_TENANT_KYC_VERIFICATION)->active()->ordered()->get();
            $needsKycAcknowledgment = $this->needsKycAcknowledgment($profile);
        }

        return view('tenant.kyc.start', [
            'pendingVerification' => $pendingVerification,
            'pendingReviewVerification' => $pendingReviewVerification,
            'rejectedVerification' => $rejectedVerification,
            'kycAckItems' => $kycAckItems,
            'needsKycAcknowledgment' => $needsKycAcknowledgment,
        ]);
    }

    // add/update by tanmay das 03-08-26: gate keys directly off tenant_profiles.kyc_acknowledgment_id
    // rather than the generic polymorphic-table lookup -- the popup keeps showing on every visit
    // until that column is set, and never again once it has a value.
    private function needsKycAcknowledgment(TenantProfile $profile): bool
    {
        if (! is_null($profile->kyc_acknowledgment_id)) {
            return false;
        }

        return RequiredDocument::forContext(RequiredDocument::CONTEXT_TENANT_KYC_VERIFICATION)->active()->exists();
    }

    public function initialize(Request $request)
    {
        $user = Auth::user();

        if ($user->hasApprovedKyc()) {
            return redirect()->intended(route('tenant.properties.index'))
                ->with('success', 'Your KYC is already verified.');
        }

        // add/update by tanmay das 03-08-26: admin-managed "accept terms & conditions" gate --
        // re-validates every active item was checked (throws otherwise), so this can't be
        // bypassed by posting straight to this route without the checkboxes checked client-side.
        // Records the acceptance snapshot now, but does NOT stamp tenant_profiles.kyc_acknowledgment_id
        // yet -- that only happens once the KYC check itself is done/complete (TenantKycVerification
        // model hook, fired from the same completed_at-setting code the webhook/admin review already
        // use), so the popup keeps reappearing on every retry until an attempt actually concludes.
        $profile = TenantProfile::where('user_id', $user->id)->first();

        if ($profile && $this->needsKycAcknowledgment($profile)) {
            $activeDocs = RequiredDocument::ensureAcknowledged($request, RequiredDocument::CONTEXT_TENANT_KYC_VERIFICATION);
            RequiredDocument::persistAcknowledgments($profile, $activeDocs);
        }

        try {
            $workflowId = config('services.didit.workflow_id');

            if (empty($workflowId)) {
                Log::error('Didit workflow ID not configured');
                return back()->with('error', 'KYC service not properly configured. Please contact support.');
            }

            Log::info('Initializing KYC for user', [
                'user_id' => $user->id,
                'email' => $user->email,
                'workflow_id' => $workflowId,
            ]);

            $sessionData = $this->kycService->createSession($workflowId, [
                'user_id' => $user->id,
                'email' => $user->email,
            ]);

            Log::info('Didit session created', ['session_data' => $sessionData]);

            $verification = TenantKycVerification::create([
                'user_id' => $user->id,
                'session_id' => $sessionData['session_id'] ?? $sessionData['id'] ?? null,
                'workflow_id' => $workflowId,
                'status' => TenantKycVerification::STATUS_PENDING,
                'verification_data' => $sessionData,
                'started_at' => now(),
                'expires_at' => now()->addHours(24),
            ]);

            $verificationUrl = $sessionData['url'] ?? $sessionData['verification_url'] ?? $sessionData['link'] ?? null;

            if (!$verificationUrl) {
                Log::error('No verification URL in Didit response', ['session_data' => $sessionData]);
                throw new \Exception('No verification URL in response');
            }

            Log::info('Redirecting to Didit verification', ['url' => $verificationUrl]);

            return redirect()->away($verificationUrl);
        } catch (\Exception $e) {
            Log::error('KYC initialization failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => $user->id,
            ]);

            return back()->with('error', 'Failed to initialize KYC verification: ' . $e->getMessage());
        }
    }

    public function webhook(Request $request)
    {
        // add/update by tanmay das 10-10-26: verify the Didit signature before trusting anything in the
        // request. The old per-request dump of every header and the raw body (tenant PII, ID data) is gone.
        $check = $this->kycService->verifyWebhook(
            $request->getContent(),
            $request->header('X-Timestamp'),
            $request->header('X-Signature'),
            $request->header('X-Signature-V2')
        );
        $enforce = (bool) config('services.didit.webhook_enforce');

        if ($check['ok']) {
            Log::info('Didit webhook signature OK', ['via' => $check['reason'], 'ip' => $request->ip()]);
        } elseif ($enforce) {
            Log::warning('Didit webhook REJECTED: ' . $check['reason'], ['ip' => $request->ip()]);
            return response()->json(['error' => 'Invalid signature'], 401);
        } else {
            Log::warning('Didit webhook signature FAILED (not enforced yet, still processed): ' . $check['reason'], ['ip' => $request->ip()]);
        }

        try {
            $data = $request->all();

            $sessionId = $request->query('verificationSessionId') ??
                         ($data['session_id'] ?? $data['id'] ?? ($data['session']['id'] ?? null));

            if (!$sessionId) {
                Log::error('No session ID received', ['keys' => array_keys($data)]); // add/update by tanmay das 10-10-26: no body dump
                return response()->json(['error' => 'No session_id'], 400);
            }

            Log::info('Processing webhook for session: ' . $sessionId);

            $verification = TenantKycVerification::where('session_id', $sessionId)->first();

            if (!$verification) {
                Log::error('Verification not found for session', ['session_id' => $sessionId]);
                $vendorData = $data['vendor_data'] ?? null;
                if ($vendorData) {
                    if (is_string($vendorData)) {
                        $vendorData = json_decode($vendorData, true);
                    }
                    $userId = $vendorData['user_id'] ?? null;
                    if ($userId) {
                        $verification = TenantKycVerification::where('user_id', $userId)
                            ->latest()
                            ->first();
                        Log::info('Found verification by user_id', ['user_id' => $userId]);
                    }
                }
                if (!$verification) {
                    return response()->json(['error' => 'Verification not found'], 404);
                }
            }

            Log::info('Found verification', [
                'id' => $verification->id,
                'user_id' => $verification->user_id,
                'current_status' => $verification->status,
            ]);

            $newStatus = $data['status'] ?? null;
            if (!$newStatus && isset($data['decision']['status'])) {
                $newStatus = $data['decision']['status'];
            }

            Log::info('Status from webhook: ' . ($newStatus ?? 'null'));

            if ($newStatus) {
                $oldStatus = $verification->status;

                switch (strtolower($newStatus)) {
                    case 'approved':
                    case 'success':
                    case 'completed':
                    case 'verified':
                        // Didit approved → admin review required
                        $verification->status = TenantKycVerification::STATUS_PENDING_REVIEW;
                        $verification->completed_at = now();
                        Log::info('Didit approved, set status to PENDING_REVIEW');
                        break;

                    case 'rejected':
                    case 'failed':
                    case 'denied':
                    case 'declined':
                        $verification->status = TenantKycVerification::STATUS_REJECTED;
                        $verification->completed_at = now();
                        Log::info('Didit rejected, set status to REJECTED');
                        break;

                    case 'pending':
                    case 'in_progress':
                    case 'processing':
                        $verification->status = TenantKycVerification::STATUS_PENDING;
                        Log::info('Didit pending, keep PENDING');
                        break;

                    default:
                        Log::warning('Unknown status received', ['status' => $newStatus]);
                        break;
                }

                $webhookData = $verification->webhook_data ?? [];
                $webhookData[] = [
                    'received_at' => now()->toDateTimeString(),
                    'status' => $newStatus,
                    'full_data' => $data,
                ];
                $verification->webhook_data = $webhookData;
                $verification->save();

                // add/update by tanmay das 10-10-26: once Didit passes the ID, compare the name on it
                // with the registered name. The matcher asks the Didit API itself rather than trusting
                // this (unsigned) webhook body. A failure must not fail the webhook.
                if ($verification->status === TenantKycVerification::STATUS_PENDING_REVIEW) {
                    try {
                        $matcher = app(KycNameMatcher::class);
                        $matcher->check($verification);
                        $matcher->autoDecide($verification); // add/update by tanmay das 28-10-26: exact first + last name -> approve, else reject (was autoRejectIfDifferentPerson)
                    } catch (\Throwable $e) {
                        Log::error('KYC name check failed', ['kyc_id' => $verification->id, 'error' => $e->getMessage()]);
                    }
                }

                // add/update by tanmay das 30-11-26: keep the date of birth from the Didit ID scan for every finished
                // verification (tenant or landlord), also when Didit declined it - the approved path above already
                // saved it through check(). Never fails the webhook.
                if (!$verification->id_date_of_birth && $verification->status !== TenantKycVerification::STATUS_PENDING) {
                    try {
                        app(KycNameMatcher::class)->storeIdMeta($verification);
                    } catch (\Throwable $e) {
                        Log::error('KYC DOB fetch failed', ['kyc_id' => $verification->id, 'error' => $e->getMessage()]);
                    }
                }

                Log::info('KYC verification updated successfully', [
                    'user_id' => $verification->user_id,
                    'old_status' => $oldStatus,
                    'new_status' => $verification->status,
                ]);
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            // add/update by tanmay das 10-10-26: no request dump in the log, no exception text in the response
            Log::error('Webhook processing error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json(['error' => 'Internal error'], 500);
        }
    }

    public function resetAndRetry()
    {
        $user = Auth::user();

        try {
            DB::beginTransaction();

            if ($user->hasApprovedKyc()) {
                return redirect()->route('tenant.properties.index')
                    ->with('success', 'Your KYC is already verified.');
            }

            $verification = TenantKycVerification::where('user_id', $user->id)
                ->whereIn('status', [
                    TenantKycVerification::STATUS_PENDING,
                    TenantKycVerification::STATUS_REJECTED,
                ])
                ->first();

            if (!$verification) {
                DB::commit();
                return redirect()->route('tenant.kyc.initialize');
            }


            if ($verification->isPendingReview() || $verification->isApproved()) {
                DB::commit();
                return back()->with('error', 'You cannot reset this verification at this time.');
            }

            Log::info('User resetting KYC verification', [
                'user_id' => $user->id,
                'old_session_id' => $verification->session_id,
                'old_verification_id' => $verification->id,
            ]);

            $verification->delete();
            DB::commit();

            session()->flash('info', 'Previous verification has been reset. You can now start a new verification.');
            return redirect()->back();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to reset KYC', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return back()->with('error', 'Failed to reset verification. Please try again or contact support.');
        }
    }


    public function status()
    {
        $user = Auth::user();

        $verification = TenantKycVerification::where('user_id', $user->id)
            ->latest()
            ->first();

        if (!$verification) {
            return response()->json([
                'status' => 'not_started',
                'message' => 'KYC verification not started',
            ]);
        }

        return response()->json([
            'status' => $verification->status,
            'is_approved' => $verification->isApproved(),
            'is_rejected' => $verification->isRejected(),
            'is_pending' => $verification->isPending(),
            'is_pending_review' => $verification->isPendingReview(),
            'completed_at' => $verification->completed_at,
            'session_id' => $verification->session_id,
            'webhook_received' => !empty($verification->webhook_data),
            'webhook_count' => is_array($verification->webhook_data) ? count($verification->webhook_data) : 0,
        ]);
    }


    public function pending()
    {
        $user = Auth::user();

        $verification = TenantKycVerification::where('user_id', $user->id)
            ->where('status', TenantKycVerification::STATUS_PENDING)
            ->latest()
            ->first();

        if (!$verification) {
            return redirect()->route('tenant.kyc.start');
        }

        return view('tenant.kyc.start', ['verification' => $verification]);
    }


    public function pendingReview()
    {
        $user = Auth::user();

        $verification = TenantKycVerification::where('user_id', $user->id)
            ->where('status', TenantKycVerification::STATUS_PENDING_REVIEW)
            ->latest()
            ->first();

        if (!$verification) {
            return redirect()->route('tenant.kyc.start');
        }

        return view('tenant.kyc.start', ['verification' => $verification]);
    }

    public function rejected()
    {
        $user = Auth::user();

        $verification = TenantKycVerification::where('user_id', $user->id)
            ->where('status', TenantKycVerification::STATUS_REJECTED)
            ->latest()
            ->first();

        return view('tenant.kyc.start', ['verification' => $verification]);
    }
}