<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Mail\ApplicationCommunicationMail;
use App\Models\PropertyCommunication;
use App\Models\TenantApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ApplicationCommunicationController extends Controller
{
    public function submitFinalRequest(Request $request, TenantApplication $application)
    {
        if (auth()->user()->role === 'landlord') {
            if ($application->property?->user_id !== auth()->id()) abort(403);
            $senderRole = 'landlord';
            $recipientEmail = $application->tenant->email;
        } elseif (auth()->user()->role === 'tenant') {
            if ($application->tenant_id !== auth()->id()) abort(403);
            $senderRole = 'tenant';
            $recipientEmail = $application->property->user->email;
        } else {
            abort(403);
        }

        $bothApproved = $application->agreement_id && $application->final_move_on_date && $application->tenant_accepted_at;

        if ($bothApproved) {
            return back()->withErrors('Communication is closed because the agreement is approved by both.');
        }

        if (auth()->user()->role === 'tenant' && $application->tenant_accepted_at) {
            return back()->withErrors('You have already accepted the move-in date.');
        }

        $validated = $request->validate([
            'remarks' => ['required','string','max:1000'],
            'proposed_move_in' => ['nullable','date','after_or_equal:today'],
        ]);

        if ($senderRole === 'landlord') {
            $limit = 3;
        } else {
            $limit = 2;
        }
        $sentCount = PropertyCommunication::where('property_id', $application->property_id)
            ->where('tenant_application_id', $application->id)
            ->where('sender_role', $senderRole)
            ->whereNotNull('email_sent_at')
            ->count();

        if ($sentCount >= $limit) {
            return back()->withErrors('You have reached your communication limit (2).');
        }

        $log = PropertyCommunication::create([
            'property_id' => $application->property_id,
            'tenant_application_id' => $application->id,
            'sender_role' => $senderRole,
            'remarks' => $validated['remarks'],
            'created_at' => now(),
            'email_sent_at' => now(), 
            'proposed_move_in' => $validated['proposed_move_in'] ?? null,
        ]);

        if ($senderRole === 'tenant' && !empty($validated['proposed_move_in'])) {
            $application->tenant_requested_edit_at = now();
            $log->save();
        }

        Mail::to($recipientEmail)->send(new ApplicationCommunicationMail($application, $log));

        return back()->with('success', 'Message sent.');
    }

    public function acceptProposedDate(Request $request, TenantApplication $application)
    {
        if (auth()->user()->role !== 'tenant' || $application->tenant_id !== auth()->id()) {
            abort(403);
        }

        if ($application->tenant_accepted_at) {
            return back()->withErrors('You have already accepted the move-in date.');
        }

        $latestLandlordProposal = PropertyCommunication::where('tenant_application_id', $application->id)
            ->where('sender_role', 'landlord')
            ->whereNotNull('proposed_move_in')
            ->latest('created_at')
            ->first();

        if (!$latestLandlordProposal) {
            return back()->withErrors('No proposed date found to accept.');
        }

        $application->update([
            'final_move_on_date' => $latestLandlordProposal->proposed_move_in,
            'tenant_accepted_at' => now(),
        ]);

        $log = PropertyCommunication::create([
            'property_id'            => $application->property_id,
            'tenant_application_id'  => $application->id,
            'sender_role'            => 'tenant',
            'remarks'                => 'I have accepted the proposed move-in date.',
            'created_at'             => now(),
            'email_sent_at'          => now(),
        ]);

        Mail::to($application->property->user->email)
            ->send(new ApplicationCommunicationMail($application, $log));

        return back()->with('success', 'Move-in date accepted successfully.');
    }
}