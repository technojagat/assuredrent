<?php

namespace App\Console\Commands;

use App\Models\IncomeVerification;
use App\Services\InveriteService;
use Illuminate\Console\Command;

class IncomeVerificationSync extends Command
{
    protected $signature = 'income-verification:sync';

    protected $description = 'Sync income verification status from Inverite API';

    public function handle(InveriteService $service)
    {
        $this->info('🔄 Starting income verification sync...');

        $verifications = IncomeVerification::whereIn('status', [
            'email_sent',
            'in_progress',
            'pending'
        ])->get();

        if ($verifications->isEmpty()) {
            $this->info('No pending verifications found.');
            return;
        }

        foreach ($verifications as $verification) {

            if (!$verification->request_guid) {
                $this->warn("Skipping ID {$verification->id} - missing request_guid");
                continue;
            }

            $this->info("Checking ID {$verification->id}");

            $service->syncVerificationStatus($verification);
        }

        $this->info('✅ Sync completed.');
    }
}