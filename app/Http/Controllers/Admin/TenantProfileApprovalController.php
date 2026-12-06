<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TenantProfile;
use Illuminate\Support\Facades\Mail;
use App\Mail\TenantProfileStatusUpdatedMail;

class TenantProfileApprovalController extends Controller
{
    public function index()
    {
        // add/update by tanmay das 19-10-26: Pending / Approved tabs replace the status dropdown
        $tabs = ['pending' => 'Pending', 'approved' => 'Approved', 'incomplete' => 'Incomplete']; // add/update by tanmay das 19-10-26: Incomplete tab
        $tab = array_key_exists(request('tab'), $tabs) ? request('tab') : 'pending';

        $base = fn () => TenantProfile::whereHas('user') // add/update by tanmay das 26-09-26: skip profiles whose user was deleted
            ->whereNotNull('status');

        $counts = [];
        foreach ($tabs as $key => $status) {
            $counts[$key] = $base()->where('status', $status)->count();
        }

        $applications = $base()->with('user.kycVerification') // add/update by tanmay das 04-12-26: KYC Status column
            ->where('status', $tabs[$tab])
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.tenant_applications.index', compact('applications', 'tab', 'counts'));
    }

    public function show(TenantProfile $profile)
    {
        // Load user with references and documents
        $user = $profile->user()->with(['tenantReferences', 'tenantDocuments'])->first();
        $vehicles = $user->tenantVehicles; // add/update by tanmay das 16-09-26: Screening tab

        // add/update by tanmay das 22-10-26: Tenant Track Record card (admin sees every complaint)
        $trackRecord = $user ? \App\Support\TenantTrackRecord::for($user, true) : null;

        $kyc = $user?->kycVerification; // add/update by tanmay das 04-12-26: KYC Details tab, same as the landlord profile page

        return view('admin.tenant_applications.show', compact('profile', 'user', 'vehicles', 'trackRecord', 'kyc'));
    }

    public function approve(TenantProfile $profile)
    {
        $old = $profile->status ?: 'Applied';

        $profile->update([
            'status' => 'Approved',
            'admin_note' => null,
        ]);

        Mail::to($profile->user->email)->send(
            new TenantProfileStatusUpdatedMail(
                profile: $profile,
                oldStatus: $old,
                newStatus: 'Approved',
                applicationId: $profile->application_id ?? null,
                portalUrl: route('tenant.app.show'),
                supportEmail: config('mail.from.address')
            )
        );

        return back()->with('success', 'Application approved successfully and email sent.');
    }

    public function reject(TenantProfile $profile)
    {
        request()->validate(['reason' => ['required', 'string', 'min:3']]);

        $old = $profile->status ?: 'Applied';

        $profile->update([
            'status' => 'Rejected',
            'admin_note' => request('reason'),
        ]);

        Mail::to($profile->user->email)->send(
            new TenantProfileStatusUpdatedMail(
                profile: $profile,
                oldStatus: $old,
                newStatus: 'Rejected',
                applicationId: $profile->application_id ?? null,
                portalUrl: route('tenant.app.show'),
                supportEmail: config('mail.from.address')
            )
        );

        return back()->with('success', 'Application rejected and email sent.');
    }
}