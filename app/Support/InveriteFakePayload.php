<?php

namespace App\Support;

use App\Models\IncomeVerification;
use App\Models\TenantApplication;
use App\Models\User;

/**
 * add/update by tanmay das 21-08-26: synthetic Inverite payloads for local development.
 *
 * Inverite is the only source of the bank data the income-verification report renders, and
 * it cannot be reached without credentials. This class fabricates responses with the same
 * SHAPE as the real ones so the whole flow -- landlord sends, tenant completes, report
 * renders -- can be exercised offline.
 *
 * Only ever reached through InveriteService::isFake(), which additionally requires
 * app()->environment('local'). Nothing here runs on a deployed server.
 *
 * Every value is deliberately implausible as real data (round numbers, SANDBOX markers,
 * a zero-filled account) so a fake row can never be mistaken for a genuine verification.
 */
class InveriteFakePayload
{
    /** Marker written into every fake payload so fake rows are identifiable in the DB. */
    public const MARKER = 'FAKE_LOCAL_DEV';

    /**
     * Stand-in for the POST /create response.
     */
    public static function create(TenantApplication $application, User $tenant): array
    {
        return self::createFor(self::guidFor($application), (string) $application->application_id);
    }

    /** add/update by tanmay das 04-12-26: a tenant's own request (no application) gets a unique fake GUID */
    public static function createForReference(string $referenceId): array
    {
        return self::createFor('FAKE-'.strtoupper(substr(md5('inverite-fake-'.$referenceId.'-'.uniqid('', true)), 0, 24)), $referenceId);
    }

    private static function createFor(string $guid, string $referenceId): array
    {

        return [
            'request_guid' => $guid,
            // Points at the local simulator instead of the hosted Inverite bank-login iframe.
            'iframeurl'    => route('dev.inverite.simulator', ['guid' => $guid]),
            'username'     => 'sandbox_user',
            'password'     => 'sandbox_pass',
            'status'       => 'Pending',
            'referenceid'  => $referenceId,
            'fake'         => self::MARKER,
        ];
    }

    /**
     * Stand-in for a completed verification -- the payload Inverite would POST to the
     * webhook, and the same shape processVerified() stores as webhook_payload.
     */
    public static function verified(IncomeVerification $verification): array
    {
        $tenant = $verification->tenant ?? $verification->application?->tenant; // add/update by tanmay das 04-12-26: self requests have no application

        $name = trim(collect([
            $tenant?->first_name,
            $tenant?->last_name,
        ])->filter()->implode(' ')) ?: 'Sandbox Tenant';

        return [
            'name'              => $name,
            'complete_datetime' => now()->toDateTimeString(),
            'referenceid'       => $verification->reference_id,
            'request'           => $verification->request_guid,
            'status'            => 'Verified',
            'type'              => 'web',
            'fake'              => self::MARKER,

            'address'  => '123 Sandbox Street, Toronto, ON M1M 1M1',
            'bank'     => 'SANDBOX TEST BANK',
            'contacts' => [
                ['type' => 'email', 'contact' => $tenant?->email ?? 'sandbox@example.com'],
                ['type' => 'phone', 'contact' => '000-000-0000'],
            ],

            'all_bank_pdf_statements' => [],
            'accounts'                => [self::account()],
        ];
    }

    /**
     * One chequing account, populated with the fields the report view reads.
     */
    protected static function account(): array
    {
        return [
            'type'                   => 'Chequing',
            'membership_number'      => '000000000',
            'account_description'    => 'SANDBOX CHEQUING (fake data)',
            'bank_pdf_statements'    => [],
            'institution'            => '000',
            'account'                => '0000000',
            'routing_code'           => '000000000',
            'transit'                => '00000',
            'bank'                   => 'SANDBOX TEST BANK',
            'statistics'             => self::statistics(),
            'transactions'           => self::transactions(),
            'payschedules'           => [self::paySchedule()],
            'monthly_category_stats' => self::monthlyCategoryStats(),
        ];
    }

    /**
     * Monthly income breakdown.
     *
     * Shape verified against a real stored payload: the five *_monthly_* fields are ARRAYS
     * keyed '0_months_ago' ... '12_months_ago' with string values, NOT scalars. Scalars here
     * produce 'Illegal string offset "0_months_ago"' when the report view indexes into them.
     * These live under statistics only -- the real payload does not repeat them at account
     * level, so neither does this.
     */
    protected static function incomeSummary(): array
    {
        $employer = $government = $total = $employerFreq = $governmentFreq = [];

        for ($i = 0; $i <= 12; $i++) {
            $key = $i.'_months_ago';

            $employer[$key]       = '4000.00';
            $government[$key]     = '0.00';
            $total[$key]          = '4000.00';
            $employerFreq[$key]   = '2';   // deposits that month, not a frequency label
            $governmentFreq[$key] = '0';
        }

        return [
            'employer_monthly_income'             => $employer,
            'government_monthly_income'           => $government,
            'total_monthly_credit'                => $total,
            'employer_monthly_income_freq'        => $employerFreq,
            'government_monthly_income_freq'      => $governmentFreq,

            // These genuinely are scalar strings in the real payload.
            'average_monthly_employer_income'     => '4000.00',
            'average_monthly_govt_income'         => '0.00',
            'average_monthly_non_employer_income' => '0.00',
            'average_monthly_free_cash_flow'      => '1500.00',
            'employer_income_30_to_average'       => '1.00',
            'total_deposit_trend'                 => '1.00',
            'likely_new_account'                  => 0,
        ];
    }

    /**
     * Per-month category rollups: a numerically indexed list of {start, end, result{...}}.
     */
    protected static function monthlyCategoryStats(): array
    {
        $months = [];

        for ($i = 0; $i < 3; $i++) {
            $start = now()->subMonths($i)->startOfMonth();

            $months[] = [
                'start'  => $start->toDateString(),
                'end'    => $start->copy()->endOfMonth()->toDateString(),
                'result' => [
                    'income_debit_count'               => '0',
                    'income_debit_total'               => '0.00',
                    'income_credit_count'              => '2',
                    'income_credit_total'              => '4000.00',
                    'income_net'                       => '4000.00',
                    'bills_and_utilities_debit_count'  => '2',
                    'bills_and_utilities_debit_total'  => '2900.00',
                    'bills_and_utilities_credit_count' => '0',
                    'bills_and_utilities_credit_total' => '0.00',
                    'bills_and_utilities_net'          => '-2900.00',
                    'food_and_dining_debit_count'      => '2',
                    'food_and_dining_debit_total'      => '370.80',
                    'food_and_dining_credit_count'     => '0',
                    'food_and_dining_credit_total'     => '0.00',
                    'food_and_dining_net'              => '-370.80',
                ],
            ];
        }

        return $months;
    }

    /**
     * The 30/60/90/180/365-day windows the report tabulates, generated rather than
     * hand-listed -- the real payload carries ~150 keys following this same pattern.
     */
    protected static function statistics(): array
    {
        $stats = [];

        foreach ([30 => 1, 60 => 2, 90 => 3, 180 => 6, 365 => 12] as $days => $months) {
            $stats["debits_{$days}_count"]  = 24 * $months;
            $stats["credits_{$days}_count"] = 2 * $months;
            $stats["debits_{$days}_total"]  = 2500.00 * $months;
            $stats["credits_{$days}_total"] = 4000.00 * $months;

            foreach (['returns', 'loans', 'payday', 'overdraft'] as $group) {
                $stats["{$group}_{$days}_count"]   = 0;
                $stats["{$group}_{$days}_debits"]  = 0.00;
                $stats["{$group}_{$days}_credits"] = 0.00;
                $stats["{$group}_{$days}_net"]     = 0.00;
            }

            $stats["mean_closing_balance_{$days}"] = 3200.00;
            $stats["has_{$days}_days"]             = true;
        }

        $stats['mean_closing_balance']       = 3200.00;
        $stats['mean_balance_after_payroll'] = 4100.00;
        $stats['current_overdraft']          = 0.00;
        $stats['days_of_history']            = 365;

        foreach (['quarter_all_time', 'quarter_3_months', 'quarter_6_months', 'quarter_9_months', 'quarter_12_months'] as $window) {
            $stats[$window] = self::quarter();
        }

        return array_merge($stats, self::incomeSummary(), ['monthly_category_stats' => self::monthlyCategoryStats()]);
    }

    protected static function quarter(): array
    {
        return [
            'number_of_deposit'            => 26,
            'amount_of_deposit'            => 48000.00,
            'average_number_of_deposit'    => 2,
            'average_amount_of_deposit'    => 1846.15,
            'highest_deposit'              => 2000.00,
            'lowest_deposit'               => 1800.00,
            'number_of_withdrawal'         => 288,
            'amount_of_withdrawal'         => 30000.00,
            'average_number_of_withdrawal' => 24,
            'average_amount_of_withdrawal' => 104.17,
            'highest_withdrawal'           => 1500.00,
            'lowest_withdrawal'            => 5.00,
            'number_of_nsf'                => 0,
            'average_number_nsf'           => 0,
            'highest_balance'              => 5200.00,
            'lowest_balance'               => 1200.00,
            'average_balance'              => 3200.00,
            'highest_overdraft'            => 0.00,
            'lowest_overdraft'             => 0.00,
            'number_of_overdraft'          => 0,
            'average_amount_overdraft'     => 0.00,
            'newest_transaction'           => now()->toDateString(),
            'oldest_transaction'           => now()->subYear()->toDateString(),
        ];
    }

    /**
     * A short, readable ledger: salary in, rent out, plus everyday spend.
     */
    protected static function transactions(): array
    {
        $rows    = [];
        $balance = 3200.00;

        for ($fortnight = 0; $fortnight < 6; $fortnight++) {
            $date = now()->subWeeks($fortnight * 2);

            $balance += 2000.00;
            $rows[] = [
                'date'     => $date->toDateString(),
                'details'  => 'PAYROLL DEPOSIT - SANDBOX EMPLOYER INC',
                'category' => 'Income',
                'credit'   => 2000.00,
                'debit'    => null,
                'flags'    => ['payroll'],
                'balance'  => round($balance, 2),
            ];

            $balance -= 1450.00;
            $rows[] = [
                'date'     => $date->copy()->addDay()->toDateString(),
                'details'  => 'PRE-AUTH DEBIT - RENT',
                'category' => 'Bills and Utilities',
                'credit'   => null,
                'debit'    => 1450.00,
                'flags'    => [],
                'balance'  => round($balance, 2),
            ];

            $balance -= 185.40;
            $rows[] = [
                'date'     => $date->copy()->addDays(3)->toDateString(),
                'details'  => 'POS PURCHASE - GROCERY',
                'category' => 'Food and Dining',
                'credit'   => null,
                'debit'    => 185.40,
                'flags'    => [],
                'balance'  => round($balance, 2),
            ];
        }

        return $rows;
    }

    /**
     * NOTE on shape, verified against a real stored payload: 'payments' and 'missed_payments'
     * are ARRAYS (the report view foreach-es 'payments' and count()s 'missed_payments'), and
     * 'future_payments' is a flat array of date strings, not objects. An integer here renders
     * as "foreach() argument must be of type array|object, int given".
     */
    protected static function paySchedule(): array
    {
        $payments = [];

        for ($fortnight = 0; $fortnight < 6; $fortnight++) {
            $date = now()->subWeeks($fortnight * 2);

            $payments[] = [
                'date'     => $date->toDateString(),
                'details'  => 'PAYROLL DEPOSIT - SANDBOX EMPLOYER INC',
                'category' => 'Income',
                'credit'   => '2000.00',
                'debit'    => '',
                'flags'    => ['is_payroll'],
                'balance'  => '3200.00',
            ];
        }

        return [
            'score'                          => 95,
            'account'                        => '0000000',
            'details'                        => 'PAYROLL DEPOSIT - SANDBOX EMPLOYER INC',
            'income_type'                    => 'Employer',
            'monthly_income'                 => '4000.00',
            'estimated_gross_income'         => '5200.00',
            'estimated_monthly_gross_income' => '5200.00',
            'frequency'                      => 'Bi-Weekly',
            'payments'                       => $payments,
            'future_payments'                => [
                now()->addWeeks(2)->toDateString(),
                now()->addWeeks(4)->toDateString(),
                now()->addWeeks(6)->toDateString(),
            ],
            'missed_payments'                => [],
        ];
    }

    /**
     * Deterministic per application, so re-sending does not pile up unrelated guids.
     */
    protected static function guidFor(TenantApplication $application): string
    {
        return 'FAKE-'.strtoupper(substr(md5('inverite-fake-'.$application->id), 0, 24));
    }
}
