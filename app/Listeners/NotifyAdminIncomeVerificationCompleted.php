<?php

namespace App\Listeners;

use App\Events\IncomeVerificationCompleted;
use App\Mail\AdminIncomeVerificationCompletedMail;
use Illuminate\Support\Facades\Mail;

class NotifyAdminIncomeVerificationCompleted
{
    public function handle(IncomeVerificationCompleted $event): void
    {
        $verification = $event->verification;

        // add/update by tanmay das 04-12-26: admin/settings first -- env() is empty once config is cached
        $adminEmail = array_values(array_filter(array_map('trim', explode(',', (string) (\App\Support\Settings::get('ADMIN_EMAILS') ?: env('ADMIN_EMAILS', 'admin@assuredrent.com'))))));

        if (!$adminEmail) {
            return;
        }

        // add/update by tanmay das 24-10-26: sendNow, not queue -- the live server has no queue worker, so queued mail never left;
        // never let a mail failure break the Inverite webhook that fired this event
        try {
            Mail::to($adminEmail)
                ->sendNow(new AdminIncomeVerificationCompletedMail($verification));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Admin income-verification completed email failed', [
                'verification_id' => $verification->id, 'error' => $e->getMessage(),
            ]);
        }
    }
}
