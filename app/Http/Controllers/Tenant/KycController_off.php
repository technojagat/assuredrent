<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\TenantKycVerification;
use App\Services\DiditKycService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

    if (!$sessionId) {
        return redirect()->route('tenant.kyc.start')
            ->with('error', 'Verification session not found.');
    }

    // Verify with Didit API (recommended)
    $session = $this->kycService->getSession($sessionId);

    if (($session['status'] ?? null) === 'Approved') {
        return redirect()->route('tenant.properties.index')
            ->with('success', 'KYC verification successful!');
    }

    if (($session['status'] ?? null) === 'Declined') {
        return redirect()->route('tenant.kyc.rejected');
    }

    return redirect()->route('tenant.kyc.pending');
}

    /**
     * Show KYC start page
     */
    public function start()
    {
        $user = Auth::user();
        
        // Check if user already has approved KYC
        if ($user->hasApprovedKyc()) {
            return redirect()->intended(route('tenant.properties.index'))
                ->with('success', 'Your KYC is already verified.');
        }

        // Check for pending verification
        $pendingVerification = TenantKycVerification::where('user_id', $user->id)
            ->where('status', TenantKycVerification::STATUS_PENDING)
            ->first();

        // Check for rejected verification
        $rejectedVerification = TenantKycVerification::where('user_id', $user->id)
            ->where('status', TenantKycVerification::STATUS_REJECTED)
            ->latest()
            ->first();

        return view('tenant.kyc.start', [
            'pendingVerification' => $pendingVerification,
            'rejectedVerification' => $rejectedVerification
        ]);
    }

    /**
     * Initialize KYC session
     */
    public function initialize()
    {
        $user = Auth::user();

        // Check again if already approved
        if ($user->hasApprovedKyc()) {
            return redirect()->intended(route('tenant.properties.index'))
                ->with('success', 'Your KYC is already verified.');
        }

        try {
            // Get workflow ID from config
            $workflowId = config('services.didit.workflow_id');
            
            if (empty($workflowId)) {
                Log::error('Didit workflow ID not configured');
                return back()->with('error', 'KYC service not properly configured. Please contact support.');
            }

            Log::info('Initializing KYC for user', [
                'user_id' => $user->id,
                'email' => $user->email,
                'workflow_id' => $workflowId
            ]);

            // Create session with Didit
            $sessionData = $this->kycService->createSession($workflowId, [
                'user_id' => $user->id,
                'email' => $user->email,
            ]);

            Log::info('Didit session created', ['session_data' => $sessionData]);

            // Store session in database
            $verification = TenantKycVerification::create([
                'user_id' => $user->id,
                'session_id' => $sessionData['session_id'] ?? $sessionData['id'] ?? null,
                'workflow_id' => $workflowId,
                'status' => TenantKycVerification::STATUS_PENDING,
                'verification_data' => $sessionData,
                'started_at' => now(),
                'expires_at' => now()->addHours(24),
            ]);

            // Get verification URL from session data
            $verificationUrl = $sessionData['url'] ?? $sessionData['verification_url'] ?? $sessionData['link'] ?? null;
            
            if (!$verificationUrl) {
                Log::error('No verification URL in Didit response', ['session_data' => $sessionData]);
                throw new \Exception('No verification URL in response');
            }

            Log::info('Redirecting to Didit verification', ['url' => $verificationUrl]);

            // Redirect to Didit hosted verification page
            return redirect()->away($verificationUrl);

        } catch (\Exception $e) {
            Log::error('KYC initialization failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => $user->id
            ]);
            
            return back()->with('error', 'Failed to initialize KYC verification: ' . $e->getMessage());
        }
    }




public function webhook(Request $request)
{
    // Log everything for debugging
    Log::info('========== WEBHOOK HIT ==========');
    Log::info('Method: ' . $request->method());
    Log::info('Full URL: ' . $request->fullUrl());
    Log::info('IP: ' . $request->ip());
    Log::info('Headers: ', $request->headers->all());
    Log::info('Raw Content: ' . $request->getContent());
    
    try {
        $data = $request->all();

        $sessionId = $request->query('verificationSessionId') ?? $data['session_id'] ?? $data['id'] ?? ($data['session']['id'] ?? null);
        
        if (!$sessionId) {
            Log::error('No session ID received', ['query' => $request->query(), 'body' => $data]);
            return response()->json(['error' => 'No session_id'], 400);
        }

        Log::info('Processing webhook for session: ' . $sessionId);

        // Find the verification record
        $verification = TenantKycVerification::where('session_id', $sessionId)->first();
        
        if (!$verification) {
            Log::error('Verification not found for session', ['session_id' => $sessionId]);
            
            // Try to find by user_id from vendor_data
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
            'current_status' => $verification->status
        ]);

        // Get the user
        $user = User::find($verification->user_id);
        
        if (!$user) {
            Log::error('User not found for verification', ['user_id' => $verification->user_id]);
            return response()->json(['error' => 'User not found'], 404);
        }

        // Extract status from the payload
        $newStatus = $data['status'] ?? null;
        
        if (!$newStatus && isset($data['decision']['status'])) {
            $newStatus = $data['decision']['status'];
        }

        Log::info('Status from webhook: ' . ($newStatus ?? 'null'));

        // If Didit says approved, verify the name matches
        if ($newStatus && strtolower($newStatus) === 'approved') {
            
            // Extract name from KYC data
            $kycName = '';
            
            // Try to get name from different possible locations in the response
            if (isset($data['decision']['id_verifications'][0]['full_name'])) {
                $kycName = $data['decision']['id_verifications'][0]['full_name'];
            } elseif (isset($data['decision']['id_verifications'][0]['first_name'])) {
                $firstName = $data['decision']['id_verifications'][0]['first_name'] ?? '';
                $lastName = $data['decision']['id_verifications'][0]['last_name'] ?? '';
                $kycName = trim($firstName . ' ' . $lastName);
            }
            
            // Get tenant name from user profile
            $tenantName = $user->name ?? '';
            
            Log::info('Name comparison', [
                'kyc_name' => $kycName,
                'tenant_name' => $tenantName
            ]);
            
            // Simple name comparison (case insensitive)
            if (empty($kycName) || empty($tenantName)) {
                // Can't compare, reject
                $verification->status = TenantKycVerification::STATUS_REJECTED;
                $verification->completed_at = now();
                $verification->rejection_reason = 'Could not extract name from KYC or tenant profile';
                Log::info('Name comparison failed - missing name data');
                
            } elseif (strcasecmp(trim($kycName), trim($tenantName)) === 0) {
                // Names match exactly - APPROVE
                $verification->status = TenantKycVerification::STATUS_APPROVED;
                $verification->completed_at = now();
                $verification->kyc_name = $kycName;
                Log::info('Name match - KYC APPROVED');
                
            } else {
                // Names don't match - REJECT
                $verification->status = TenantKycVerification::STATUS_REJECTED;
                $verification->completed_at = now();
                $verification->rejection_reason = "KYC name '{$kycName}' does not match tenant name '{$tenantName}'";
                $verification->kyc_name = $kycName;
                Log::info('Name mismatch - KYC REJECTED');
            }
            
        } elseif ($newStatus) {
            // Handle other statuses (rejected, pending, etc.)
            switch (strtolower($newStatus)) {
                case 'rejected':
                case 'failed':
                case 'denied':
                case 'declined':
                    $verification->status = TenantKycVerification::STATUS_REJECTED;
                    $verification->completed_at = now();
                    $verification->rejection_reason = $data['decision']['rejection_reason'] ?? 'Verification failed at Didit';
                    Log::info('Setting status to REJECTED based on Didit status');
                    break;
                
                case 'pending':
                case 'in_progress':
                case 'processing':
                    $verification->status = TenantKycVerification::STATUS_PENDING;
                    Log::info('Setting status to PENDING');
                    break;
                
                default:
                    Log::warning('Unknown status received', ['status' => $newStatus]);
                    break;
            }
        }

        // Store the webhook data
        $webhookData = $verification->webhook_data ?? [];
        $webhookData[] = [
            'received_at' => now()->toDateTimeString(),
            'status' => $newStatus,
            'full_data' => $data
        ];
        $verification->webhook_data = $webhookData;
        
        $verification->save();

        Log::info('KYC verification updated successfully', [
            'user_id' => $verification->user_id,
            'old_status' => $verification->getOriginal('status'),
            'new_status' => $verification->status,
            'rejection_reason' => $verification->rejection_reason ?? null
        ]);

        return response()->json(['success' => true]);

    } catch (\Exception $e) {
        Log::error('Webhook processing error: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString(),
            'request' => $request->all()
        ]);
        
        return response()->json([
            'error' => 'Internal error: ' . $e->getMessage()
        ], 500);
    }
}

    /**
     * Check KYC status (for polling)
     */
public function status()
{
    $user = Auth::user();
    
    $verification = TenantKycVerification::where('user_id', $user->id)
        ->latest()
        ->first();

    if (!$verification) {
        return response()->json([
            'status' => 'not_started',
            'message' => 'KYC verification not started'
        ]);
    }

    // Add more details for debugging
    return response()->json([
        'status' => $verification->status,
        'is_approved' => $verification->isApproved(),
        'is_rejected' => $verification->isRejected(),
        'is_pending' => $verification->isPending(),
        'completed_at' => $verification->completed_at,
        'session_id' => $verification->session_id,
        'webhook_received' => !empty($verification->webhook_data),
        'webhook_count' => is_array($verification->webhook_data) ? count($verification->webhook_data) : 0
    ]);
}

    /**
     * Show KYC pending page
     */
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

        return view('tenant.kyc.pending', [
            'verification' => $verification
        ]);
    }

    /**
     * Show KYC rejected page
     */
    public function rejected()
    {
        $user = Auth::user();
        
        $verification = TenantKycVerification::where('user_id', $user->id)
            ->where('status', TenantKycVerification::STATUS_REJECTED)
            ->latest()
            ->first();

        return view('tenant.kyc.rejected', [
            'verification' => $verification
        ]);
    }
}