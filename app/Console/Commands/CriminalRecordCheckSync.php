<?php

namespace App\Console\Commands;

use App\Models\CredibledWebhookEvent;
use App\Models\CriminalRecordCheck;
use App\Services\CriminalRecordCheckService;
use Illuminate\Console\Command;
use Throwable;

/**
 * add/update by tanmay das 11-12-26: safety net for the Canadian Criminal Record Check flow.
 *  1. Checkouts whose success redirect never ran (tab closed after paying): confirm the Stripe session and fulfil.
 *  2. Paid checks that were never fulfilled (e.g. crashed half-way): fulfil.
 *  3. Webhook deliveries not applied yet: apply.
 *  4. Open Credibled checks not refreshed in the last hour: GET status/.
 */
class CriminalRecordCheckSync extends Command
{
    protected $signature = 'criminal-record-check:sync {--limit=20 : max Credibled status calls per run}';

    protected $description = 'Confirm unfinished criminal record check payments and sync Credibled statuses';

    public function handle(CriminalRecordCheckService $service): int
    {
        // 1) unpaid checkouts from the last day that have a Stripe session
        CriminalRecordCheck::whereIn('status', [CriminalRecordCheck::STATUS_PENDING, CriminalRecordCheck::STATUS_CREATED])
            ->whereNotNull('stripe_checkout_session_id')
            ->where('created_at', '>=', now()->subDay())
            ->where('created_at', '<=', now()->subMinutes(5))
            ->limit(20)->get()
            ->each(function (CriminalRecordCheck $check) use ($service) {
                try {
                    if ($service->syncStripeSession($check)) {
                        $service->fulfil($check->fresh());
                        $this->info("Check {$check->id}: payment confirmed and fulfilled");
                    }
                } catch (Throwable $e) {
                    $this->warn("Check {$check->id}: Stripe lookup failed: {$e->getMessage()}");
                }
            });

        // 2) paid but never fulfilled
        CriminalRecordCheck::paid()->whereNull('fulfilled_at')->limit(20)->get()
            ->each(fn (CriminalRecordCheck $check) => $service->fulfil($check));

        // 3) webhook deliveries not applied yet (rejected signatures are never applied)
        CredibledWebhookEvent::unprocessed()
            ->where(fn ($q) => $q->where('signature_valid', true)->orWhereNull('signature_valid'))
            ->where('created_at', '>=', now()->subDays(7))
            ->orderBy('id')->limit(100)->get()
            ->each(function (CredibledWebhookEvent $event) use ($service) {
                try {
                    $service->processWebhookEvent($event);
                } catch (Throwable $e) {
                    $this->warn("Webhook event {$event->id}: {$e->getMessage()}");
                }
            });

        // 4) open checks
        $checks = CriminalRecordCheck::paid()
            ->whereNotNull('credibled_check_uuid')
            ->where(fn ($q) => $q->whereNull('credibled_status')->orWhereNotIn('credibled_status', [CriminalRecordCheck::CREDIBLED_COMPLETE, CriminalRecordCheck::CREDIBLED_CANCELLED]))
            ->where(fn ($q) => $q->whereNull('status_checked_at')->orWhere('status_checked_at', '<=', now()->subHour()))
            ->orderBy('status_checked_at')
            ->limit(max(1, (int) $this->option('limit')))
            ->get();

        foreach ($checks as $check) {
            $ok = $service->refreshStatus($check);
            $this->line("Check {$check->id}: " . ($ok ? $check->fresh()->credibled_status : 'status call failed'));
        }

        return self::SUCCESS;
    }
}
