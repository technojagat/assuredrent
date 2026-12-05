<?php

namespace App\Console\Commands;

use App\Mail\IncomeVerificationReminderMail;
use App\Models\IncomeVerification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendIncomeVerificationReminder extends Command
{
    protected $signature = 'income-verification:send-reminders';

    protected $description = 'Send 3-day reminder emails for pending income verifications';

    public function handle(): int
    {
        $verifications = IncomeVerification::query()
            ->whereIn('status', [
                IncomeVerification::STATUS_EMAIL_SENT,
                IncomeVerification::STATUS_IN_PROGRESS,
            ])
            ->whereNull('reminder_sent_at')
            ->whereNotNull('email_sent_at')
            ->where('email_sent_at', '<=', now()->subDays(3))
            ->get();

        if ($verifications->isEmpty()) {
            $this->info('No reminders to send.');
            return self::SUCCESS;
        }

        foreach ($verifications as $verification) {

            try {
                // add/update by tanmay das 24-10-26: sendNow, not queue -- the live server has no queue worker, so queued mail never left
                Mail::to($verification->tenant->email)
                    ->sendNow(new IncomeVerificationReminderMail($verification));

                $verification->update([
                    'reminder_sent_at' => now(),
                ]);

                $this->info("Reminder sent for ID: {$verification->id}");

            } catch (\Throwable $e) {

                report($e);

                $this->error("Failed for ID: {$verification->id}");
            }
        }

        return self::SUCCESS;
    }
}