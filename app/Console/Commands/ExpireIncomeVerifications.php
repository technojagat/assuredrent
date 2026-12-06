<?php

namespace App\Console\Commands;

use App\Mail\IncomeVerificationExpiredMail;
use App\Mail\LandlordIncomeVerificationExpiredMail;
use App\Models\IncomeVerification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class ExpireIncomeVerifications extends Command
{
    protected $signature = 'income-verification:expire';

    protected $description = 'Expire income verifications after 7 days';

    public function handle(): int
    {
        $verifications = IncomeVerification::query()
            ->whereIn('status', [
                IncomeVerification::STATUS_EMAIL_SENT,
                IncomeVerification::STATUS_IN_PROGRESS,
            ])
            ->where('created_at', '<=', now()->subDays(7))
            ->where('status', '!=', IncomeVerification::STATUS_VERIFIED)
            ->where('status', '!=', IncomeVerification::STATUS_EXPIRED)
            ->get();

        if ($verifications->isEmpty()) {
            $this->info('No verifications to expire.');
            return self::SUCCESS;
        }

        foreach ($verifications as $verification) {

            try {
                // update status
                $verification->update([
                    'status' => IncomeVerification::STATUS_EXPIRED,
                    'expires_at' => now(),
                ]);

                // tenant email
                // add/update by tanmay das 24-10-26: sendNow, not queue -- the live server has no queue worker, so queued mail never left
                Mail::to($verification->tenant->email)
                    ->sendNow(new IncomeVerificationExpiredMail($verification));

                // landlord email (if exists)
                $landlord = $verification->property?->user;

                if ($landlord?->email) {
                    Mail::to($landlord->email)
                        ->sendNow(new LandlordIncomeVerificationExpiredMail($verification));
                }

                $this->info("Expired ID: {$verification->id}");

            } catch (\Throwable $e) {
                report($e);
                $this->error("Failed ID: {$verification->id}");
            }
        }

        return self::SUCCESS;
    }
}