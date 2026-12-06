<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\LandlordProfileStatusUpdatedMail;
use App\Models\LandlordProfile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

// add/update by tanmay das 30-11-26: Admin moderation queue for Landlord registration profiles & Government ID proofs
class LandlordProfileApprovalController extends Controller
{
    public function index()
    {
        $tabs = [
            'pending'    => 'Pending',
            'approved'   => 'Approved',
            'rejected'   => 'Rejected',
            'incomplete' => 'Incomplete',
        ];
        $tab = array_key_exists(request('tab'), $tabs) ? request('tab') : 'pending';

        $base = fn () => LandlordProfile::whereHas('user')
            ->whereNotNull('status');

        $counts = [];
        foreach ($tabs as $key => $status) {
            $counts[$key] = $base()->where('status', $status)->count();
        }

        $profiles = $base()->with('user.kycVerification')
            ->where('status', $tabs[$tab])
            // add/update by tanmay das 02-12-26 - newest first by the same date the Date column shows
            ->orderByRaw("COALESCE(submitted_at, created_at) DESC")
            ->orderByDesc("id")
            ->paginate(15)
            ->withQueryString();

        // add/update by tanmay das 02-12-26 - approved landlords still without an approved KYC
        $kycPendingCount = LandlordProfile::approvedWithoutKyc()->count();

        return view('admin.landlord_profiles.index', compact('profiles', 'tab', 'counts', 'kycPendingCount'));
    }

    public function show(LandlordProfile $profile)
    {
        $user = $profile->user()->with(['landlordDocuments', 'kycVerification'])->firstOrFail();
        $documents = $user->landlordDocuments;
        $kyc = $user->kycVerification;

        return view('admin.landlord_profiles.show', compact('profile', 'user', 'documents', 'kyc'));
    }

    public function approve(LandlordProfile $profile)
    {
        $old = $profile->status ?: 'Pending';

        $profile->update([
            'status'      => 'Approved',
            'admin_note'  => null,
            'approved_at' => now(),
            'approved_by' => auth()->id(),
        ]);

        if ($profile->user?->email) {
            try {
                Mail::to($profile->user->email)->send(
                    new LandlordProfileStatusUpdatedMail(
                        profile: $profile,
                        oldStatus: $old,
                        newStatus: 'Approved',
                        portalUrl: route('landlord.profile.show'),
                        supportEmail: config('mail.from.address')
                    )
                );
            } catch (\Throwable $e) {
                Log::error('Failed to send landlord approval mail', [
                    'profile_id' => $profile->id,
                    'error'      => $e->getMessage(),
                ]);
            }
        }

        return back()->with('success', 'Landlord profile approved successfully and email sent.');
    }

    public function reject(LandlordProfile $profile)
    {
        request()->validate(['reason' => ['required', 'string', 'min:3']]);

        $old = $profile->status ?: 'Pending';

        $profile->update([
            'status'     => 'Rejected',
            'admin_note' => request('reason'),
        ]);

        if ($profile->user?->email) {
            try {
                Mail::to($profile->user->email)->send(
                    new LandlordProfileStatusUpdatedMail(
                        profile: $profile,
                        oldStatus: $old,
                        newStatus: 'Rejected',
                        portalUrl: route('landlord.profile.show'),
                        supportEmail: config('mail.from.address')
                    )
                );
            } catch (\Throwable $e) {
                Log::error('Failed to send landlord rejection mail', [
                    'profile_id' => $profile->id,
                    'error'      => $e->getMessage(),
                ]);
            }
        }

        return back()->with('success', 'Landlord profile rejected and email sent.');
    }
}
