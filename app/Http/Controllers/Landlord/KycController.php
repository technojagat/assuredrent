<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\LandlordProfile;
use App\Models\RequiredDocument;
use App\Models\TenantKycVerification;
use App\Services\DiditKycService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// add/update by tanmay das 30-11-26: Landlord Didit KYC verification flow (reuses DiditKycService & tenant_kyc_verifications)
class KycController extends Controller
{
    protected DiditKycService $kycService;

    public function __construct(DiditKycService $kycService)
    {
        $this->kycService = $kycService;
    }

    public function start()
    {
        $user = Auth::user();

        if ($user->hasApprovedKyc()) {
            return redirect()->intended(route('landlord.properties.create'))
                ->with('success', 'Your identity verification (KYC) is already approved.');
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

        $profile = LandlordProfile::where('user_id', $user->id)->first();
        $kycAckItems = collect();
        $needsKycAcknowledgment = false;

        if ($profile && !$pendingVerification && !$pendingReviewVerification) {
            $kycAckItems = RequiredDocument::forContext(RequiredDocument::CONTEXT_LANDLORD_KYC_VERIFICATION)
                ->active()
                ->ordered()
                ->get();
            $needsKycAcknowledgment = $this->needsKycAcknowledgment($profile);
        }

        return view('landlord.kyc.start', [
            'pendingVerification'       => $pendingVerification,
            'pendingReviewVerification' => $pendingReviewVerification,
            'rejectedVerification'      => $rejectedVerification,
            'kycAckItems'               => $kycAckItems,
            'needsKycAcknowledgment'    => $needsKycAcknowledgment,
        ]);
    }

    private function needsKycAcknowledgment(LandlordProfile $profile): bool
    {
        if (!is_null($profile->kyc_acknowledgment_id)) {
            return false;
        }

        return RequiredDocument::forContext(RequiredDocument::CONTEXT_LANDLORD_KYC_VERIFICATION)
            ->active()
            ->exists();
    }

    public function initialize(Request $request)
    {
        $user = Auth::user();

        if ($user->hasApprovedKyc()) {
            return redirect()->intended(route('landlord.properties.create'))
                ->with('success', 'Your identity verification (KYC) is already approved.');
        }

        $profile = LandlordProfile::where('user_id', $user->id)->first();

        if ($profile && $this->needsKycAcknowledgment($profile)) {
            $activeDocs = RequiredDocument::ensureAcknowledged($request, RequiredDocument::CONTEXT_LANDLORD_KYC_VERIFICATION);
            RequiredDocument::persistAcknowledgments($profile, $activeDocs);
        }

        try {
            $workflowId = config('services.didit.workflow_id');

            if (empty($workflowId)) {
                Log::error('Didit workflow ID not configured');
                return back()->with('error', 'KYC service not properly configured. Please contact support.');
            }

            Log::info('Initializing KYC for landlord', [
                'user_id'     => $user->id,
                'email'       => $user->email,
                'workflow_id' => $workflowId,
            ]);

            $sessionData = $this->kycService->createSession($workflowId, [
                'user_id' => $user->id,
                'email'   => $user->email,
            ]);

            TenantKycVerification::create([
                'user_id'           => $user->id,
                'session_id'        => $sessionData['session_id'] ?? $sessionData['id'] ?? null,
                'workflow_id'       => $workflowId,
                'status'            => TenantKycVerification::STATUS_PENDING,
                'verification_data' => $sessionData,
                'started_at'        => now(),
                'expires_at'        => now()->addHours(24),
            ]);

            $verificationUrl = $sessionData['url'] ?? $sessionData['verification_url'] ?? $sessionData['link'] ?? null;

            if (!$verificationUrl) {
                Log::error('No verification URL in Didit response', ['session_data' => $sessionData]);
                throw new \Exception('No verification URL in response');
            }

            return redirect()->away($verificationUrl);
        } catch (\Exception $e) {
            Log::error('Landlord KYC initialization failed', [
                'error'   => $e->getMessage(),
                'user_id' => $user->id,
            ]);

            return back()->with('error', 'Failed to initialize KYC verification: ' . $e->getMessage());
        }
    }

    public function resetAndRetry()
    {
        $user = Auth::user();

        try {
            DB::beginTransaction();

            if ($user->hasApprovedKyc()) {
                DB::commit();
                return redirect()->route('landlord.properties.create')
                    ->with('success', 'Your identity verification (KYC) is already approved.');
            }

            $verification = TenantKycVerification::where('user_id', $user->id)
                ->whereIn('status', [
                    TenantKycVerification::STATUS_PENDING,
                    TenantKycVerification::STATUS_REJECTED,
                ])
                ->first();

            if (!$verification) {
                DB::commit();
                return redirect()->route('landlord.kyc.start');
            }

            if ($verification->isPendingReview() || $verification->isApproved()) {
                DB::commit();
                return back()->with('error', 'You cannot reset this verification at this time.');
            }

            $verification->delete();
            DB::commit();

            session()->flash('info', 'Previous verification has been reset. You can now start a new verification.');
            return redirect()->back();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to reset landlord KYC', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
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
                'status'  => 'not_started',
                'message' => 'KYC verification not started',
            ]);
        }

        return response()->json([
            'status'            => $verification->status,
            'is_approved'       => $verification->isApproved(),
            'is_rejected'       => $verification->isRejected(),
            'is_pending'        => $verification->isPending(),
            'is_pending_review' => $verification->isPendingReview(),
            'completed_at'      => $verification->completed_at,
            'session_id'        => $verification->session_id,
            'webhook_received'  => !empty($verification->webhook_data),
            'webhook_count'     => is_array($verification->webhook_data) ? count($verification->webhook_data) : 0,
        ]);
    }

    public function pending()
    {
        return redirect()->route('landlord.kyc.start');
    }

    public function pendingReview()
    {
        return redirect()->route('landlord.kyc.start');
    }

    public function rejected()
    {
        return redirect()->route('landlord.kyc.start');
    }
}
