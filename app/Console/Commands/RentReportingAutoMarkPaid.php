<?php

namespace App\Console\Commands;

use App\Models\RentReportingConsent;
use App\Services\RentPaymentScheduleService;
use Illuminate\Console\Command;
use Throwable;

/**
 * add/update by tanmay das 22-12-26: Rent Payment Reporting -- for every approved consent, record each tracked month
 * whose grace period ended without a landlord report as "paid" (source auto_grace_expired). Idempotent: the unique
 * (application_id, period) index makes a second run a no-op. The landlord report page and the admin details page run
 * the same check when opened, so this is a safety net, not the only trigger.
 */
class RentReportingAutoMarkPaid extends Command
{
    protected $signature = 'rent-reporting:auto-mark-paid';

    protected $description = 'Record rent months as paid when the grace period ended without a missed-payment report';

    public function handle(): int
    {
        $total = 0;

        RentReportingConsent::where('status', RentReportingConsent::STATUS_APPROVED)
            ->whereNotNull('responded_at')
            ->with('application.property')
            ->chunkById(100, function ($consents) use (&$total) {
                foreach ($consents as $consent) {
                    try {
                        $marked = RentPaymentScheduleService::autoMarkPaid($consent, $consent->application);
                    } catch (Throwable $e) {
                        $this->warn("Consent {$consent->id}: {$e->getMessage()}");
                        continue;
                    }
                    if ($marked) {
                        $total += count($marked);
                        $this->info("Consent {$consent->id} (application {$consent->application_id}): marked paid " . implode(', ', $marked));
                    }
                }
            });

        $this->info("Done. {$total} month(s) recorded as paid.");

        return self::SUCCESS;
    }
}
