<?php

namespace App\Listeners;

use App\Events\IncomeVerificationCompleted;
use App\Mail\IncomeVerificationSuccessMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;

class SendIncomeVerificationSuccessToTenant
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

        // add/update by tanmay das 24-10-26: sendNow, not queue -- the live server has no queue worker, so queued mail never left;
        // never let a mail failure break the Inverite webhook that fired this event
        try {
            Mail::to($verification->tenant->email)
                ->sendNow(new IncomeVerificationSuccessMail($verification));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Tenant income-verification success email failed', [
                'verification_id' => $verification->id, 'error' => $e->getMessage(),
            ]);
        }
    }
}
