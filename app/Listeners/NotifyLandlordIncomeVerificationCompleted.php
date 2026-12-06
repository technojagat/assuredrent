<?php

namespace App\Listeners;

use App\Events\IncomeVerificationCompleted;
use App\Mail\LandlordIncomeVerificationCompletedMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotifyLandlordIncomeVerificationCompleted
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(IncomeVerificationCompleted $event): void
    {
        $verification = $event->verification;

        $landlord = $verification->property?->user;

        Log::info('📧 Landlord listener triggered');

        if ($landlord?->email) {
            Log::info('📨 Sending landlord email', [
                'email' => $landlord->email ?? null,
            ]);
            // add/update by tanmay das 24-10-26: sendNow, not queue -- the live server has no queue worker, so queued mail never left;
            // never let a mail failure break the Inverite webhook that fired this event
            try {
                Mail::to($landlord->email)
                    ->sendNow(new LandlordIncomeVerificationCompletedMail($verification));
            } catch (\Throwable $e) {
                Log::error('Landlord income-verification completed email failed', [
                    'verification_id' => $verification->id, 'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
