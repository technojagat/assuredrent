<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TenantKycVerification;
use App\Models\User;
use App\Mail\KycAdminApprovedMail;
use App\Mail\KycAdminRejectedMail;
use App\Services\KycNameMatcher; // add/update by tanmay das 10-10-26
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class AdminKycReviewController extends Controller
{
    public function index(Request $request)
    {
        // add/update by tanmay das 30-11-26: role filter (tenant / landlord) + landlord_id search support
        $role = in_array($request->input('role'), ['tenant', 'landlord'], true) ? $request->input('role') : null;

        $base = fn () => TenantKycVerification::whereHas('user', function ($q) use ($role) {
            if ($role) {
                $q->where('role', $role);
            }
        });

        $query = $base()->with('user');
        
        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            // Default: show pending review first, but show all
            $query->orderByRaw("FIELD(status, 'pending_review', 'pending', 'approved', 'rejected')");
        }
        
        // Filter by user name, email, tenant_id or landlord_id
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('tenant_id', 'like', "%{$search}%")
                  ->orWhere('landlord_id', 'like', "%{$search}%");
            });
        }
        
        $kycRecords = $query->latest('updated_at')->paginate(15)->withQueryString();
        
        // Get counts for each status (scoped to selected role when active)
        $statusCounts = [
            'pending_review' => $base()->where('status', TenantKycVerification::STATUS_PENDING_REVIEW)->count(),
            'pending' => $base()->where('status', TenantKycVerification::STATUS_PENDING)->count(),
            'approved' => $base()->where('status', TenantKycVerification::STATUS_APPROVED)->count(),
            'rejected' => $base()->where('status', TenantKycVerification::STATUS_REJECTED)->count(),
        ];
        
        return view('admin.kyc_reviews.index', compact('kycRecords', 'statusCounts', 'role'));
    }

    public function show(TenantKycVerification $kyc, KycNameMatcher $nameMatcher)
    {
        // add/update by tanmay das 10-10-26: rows Didit has already decided on but that predate the
        // name check (or whose webhook-time check failed) get checked the first time they're opened.
        // add/update by tanmay das 30-11-26: also re-check older rows that don't have id_date_of_birth extracted yet.
        if ((!$kyc->name_checked_at || (!$kyc->id_date_of_birth && $kyc->user?->role !== 'landlord')) && $kyc->status !== TenantKycVerification::STATUS_PENDING) {
            try {
                $nameMatcher->check($kyc, true);
            } catch (\Throwable $e) {
                Log::error('KYC name check failed', ['kyc_id' => $kyc->id, 'error' => $e->getMessage()]);
            }
        }

        $user = $kyc->user;
        $verificationData = $kyc->verification_data ?? [];
        return view('admin.kyc_reviews.show', compact('kyc', 'user', 'verificationData'));
    }

    // add/update by tanmay das 10-10-26: run the name comparison again (e.g. after the tenant fixed
    // their registered name, or when Didit couldn't be reached the first time).
    public function recheckName(TenantKycVerification $kyc, KycNameMatcher $nameMatcher)
    {
        try {
            $nameMatcher->check($kyc, true);
        } catch (\Throwable $e) {
            Log::error('KYC name re-check failed', ['kyc_id' => $kyc->id, 'error' => $e->getMessage()]);

            return redirect()->route('admin.kyc_reviews.show', $kyc)
                ->with('error', 'Could not check the name right now. Please try again.');
        }

        return redirect()->route('admin.kyc_reviews.show', $kyc)
            ->with('success', 'Name checked again.');
    }

    public function approve(Request $request, TenantKycVerification $kyc)
    {
        // add/update by tanmay das 10-10-26: a flagged name difference must be acknowledged before
        // approving -- the approve modal shows the reason next to this checkbox.
        if (in_array($kyc->name_match_status, [KycNameMatcher::MISMATCH, KycNameMatcher::PARTIAL], true)) {
            $request->validate(
                ['name_mismatch_ack' => 'accepted'],
                ['name_mismatch_ack.accepted' => 'Please confirm that you checked the name difference before approving.']
            );
        }

        try {
            $oldStatus = $kyc->status;
            
            $kyc->update([
                'status' => TenantKycVerification::STATUS_APPROVED,
                'completed_at' => now(),
                'rejection_reason' => null,
            ]);

            // Send email notification to tenant
            Mail::to($kyc->user->email)->send(new KycAdminApprovedMail($kyc->user, $kyc));

            Log::info('KYC approved by admin', [
                'kyc_id' => $kyc->id,
                'user_id' => $kyc->user_id,
                'old_status' => $oldStatus,
                'new_status' => $kyc->status
            ]);

            return redirect()->route('admin.kyc_reviews.index', ['status' => 'approved'])
                ->with('success', 'KYC approved successfully. ' . ($kyc->user->role === 'landlord' ? 'Landlord' : 'Tenant') . ' has been notified via email.');
                
        } catch (\Exception $e) {
            Log::error('Failed to approve KYC', [
                'kyc_id' => $kyc->id,
                'user_id' => $kyc->user_id,
                'error' => $e->getMessage()
            ]);
            
            return redirect()->route('admin.kyc_reviews.index')
                ->with('error', 'Failed to approve KYC: ' . $e->getMessage());
        }
    }

    public function reject(Request $request, TenantKycVerification $kyc)
    {
        $request->validate([
            'reason' => 'required|string|min:3',
        ]);

        try {
            $oldStatus = $kyc->status;
            
            $kyc->update([
                'status' => TenantKycVerification::STATUS_REJECTED,
                'completed_at' => now(),
                'rejection_reason' => $request->reason,
            ]);

            // Send email notification to tenant with rejection reason
            Mail::to($kyc->user->email)->send(new KycAdminRejectedMail($kyc->user, $kyc, $request->reason));

            Log::info('KYC rejected by admin', [
                'kyc_id' => $kyc->id,
                'user_id' => $kyc->user_id,
                'old_status' => $oldStatus,
                'new_status' => $kyc->status,
                'reason' => $request->reason
            ]);

            return redirect()->route('admin.kyc_reviews.index', ['status' => 'rejected'])
                ->with('success', 'KYC rejected successfully. ' . ($kyc->user->role === 'landlord' ? 'Landlord' : 'Tenant') . ' has been notified via email.');
                
        } catch (\Exception $e) {
            Log::error('Failed to reject KYC', [
                'kyc_id' => $kyc->id,
                'user_id' => $kyc->user_id,
                'error' => $e->getMessage()
            ]);
            
            return redirect()->route('admin.kyc_reviews.index')
                ->with('error', 'Failed to reject KYC: ' . $e->getMessage());
        }
    }
}