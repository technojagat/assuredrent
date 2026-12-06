<?php

namespace App\Console\Commands;

use App\Models\TenantKycVerification;
use App\Services\KycNameMatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * add/update by tanmay das 30-11-26: fill tenant_kyc_verifications.id_date_of_birth (and id_document_type) from
 * Didit for finished verifications that don't have it yet - rows from before the date of birth was stored.
 * A row Didit returns no date of birth for is not asked again for 30 days. Also run hourly by BackgroundRunner
 * (live has no SSH).
 */
class BackfillKycDateOfBirth extends Command
{
    protected $signature = 'kyc:backfill-dob {--limit=25 : rows to look at in one run}';

    protected $description = 'Save the date of birth from the Didit ID scan on KYC rows that are missing it';

    public function handle(KycNameMatcher $matcher): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $rows = TenantKycVerification::query()
            ->whereNull('id_date_of_birth')
            ->whereNotNull('session_id')
            ->where('status', '!=', TenantKycVerification::STATUS_PENDING)
            // add/update by tanmay das 03-12-26: landlords only once their KYC is approved
            ->where(fn ($q) => $q->where('status', TenantKycVerification::STATUS_APPROVED)
                ->orWhereDoesntHave('user', fn ($u) => $u->where('role', 'landlord')))
            ->orderByDesc('id')
            ->get()
            ->reject(fn ($k) => Cache::has('kyc-dob-tried:' . $k->id))
            ->take($limit);

        $saved = 0;
        foreach ($rows as $kyc) {
            if ($matcher->storeIdMeta($kyc)) {
                $saved++;
            } else {
                Cache::put('kyc-dob-tried:' . $kyc->id, 1, now()->addDays(30));
            }
        }

        $this->info("Checked {$rows->count()} KYC row(s), saved a date of birth on {$saved}.");

        return self::SUCCESS;
    }
}
