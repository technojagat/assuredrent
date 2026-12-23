<?php

namespace App\Services;

use App\Models\RentPaymentRecord;
use App\Models\RentReportingConsent;
use App\Models\RentReportingEvent;
use App\Models\TenantApplication;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

/**
 * add/update by tanmay das 22-12-26: rent month schedule for Rent Payment Reporting.
 *
 *  - Due date of a month = rent_due_day of that month (the month's last day when it is shorter), in the property's
 *    province time zone. Grace end = due date + RENT_REPORTING_GRACE_DAYS, end of that day.
 *  - Months are tracked only for an APPROVED consent, from the first due date on/after the approval time up to today.
 *  - A month can be reported unpaid by the landlord from its due date until its grace end. A month whose grace period
 *    ended with no report is recorded as paid by the system (autoMarkPaid), idempotently (unique application+period).
 */
class RentPaymentScheduleService
{
    public const GRACE_KEY = 'RENT_REPORTING_GRACE_DAYS';
    public const DEFAULT_GRACE_DAYS = 7;

    public const STATE_RECORDED = 'recorded';
    public const STATE_REPORTABLE = 'reportable';
    public const STATE_EXPIRED = 'expired';     // grace ended, not recorded yet (autoMarkPaid will record it)

    public static function graceDays(): int
    {
        $v = Settings::get(self::GRACE_KEY);
        $days = ($v === null || $v === '') ? self::DEFAULT_GRACE_DAYS : (int) $v;

        return max(0, min(60, $days));
    }

    public static function timezoneFor(?TenantApplication $application): string
    {
        return TimezoneService::timezoneForProvince($application?->property?->property_state);
    }

    /** Due date (start of day, in $tz) of the month that $period falls in. */
    public static function dueDate(Carbon $period, int $dueDay, string $tz): Carbon
    {
        $month = $period->copy()->setTimezone($tz)->startOfMonth();
        $day = max(1, min($dueDay, $month->daysInMonth));

        return Carbon::create($month->year, $month->month, $day, 0, 0, 0, $tz);
    }

    public static function graceEnd(Carbon $due): Carbon
    {
        return $due->copy()->addDays(self::graceDays())->endOfDay();
    }

    /** " (7-day grace period, until day 12)" -- day form only when the grace end stays inside every month. */
    public static function graceText(?int $dueDay): string
    {
        $g = self::graceDays();
        if ($g === 0) {
            return ' (no grace period)';
        }
        if ($dueDay !== null && $dueDay + $g <= 28) {
            return " ({$g}-day grace period, until day " . ($dueDay + $g) . ')';
        }

        return " ({$g}-day grace period after the due date)";
    }

    /**
     * Tracked months for an approved consent.
     *
     * @return array{tz: string, rows: array<int, array>, next: ?array}
     *   rows: key (Y-m), label, period, due, grace_end (Carbon in tz), record (?RentPaymentRecord), state
     *   next: the next month not yet due: key, label, due, grace_end
     */
    public static function months(RentReportingConsent $consent, TenantApplication $application, ?Carbon $now = null): array
    {
        $tz = self::timezoneFor($application);
        $out = ['tz' => $tz, 'rows' => [], 'next' => null];

        if (!$consent->isApproved() || !$consent->responded_at || !$application->hasRentTerms()) {
            return $out;
        }

        $now = ($now ?: now())->copy()->setTimezone($tz);
        $approvedAt = $consent->responded_at->copy()->setTimezone($tz);
        $dueDay = (int) $application->rent_due_day;
        $records = RentPaymentRecord::where('application_id', $application->id)->get()
            ->keyBy(fn ($r) => $r->period->format('Y-m'));

        $cursor = $approvedAt->copy()->startOfMonth();
        for ($i = 0; $i < 240; $i++, $cursor = $cursor->copy()->addMonthNoOverflow()->startOfMonth()) {
            $due = self::dueDate($cursor, $dueDay, $tz);
            if ($due->lt($approvedAt)) {
                continue; // first tracked due date is on/after the approval time
            }
            $graceEnd = self::graceEnd($due);
            $key = $cursor->format('Y-m');
            $row = ['key' => $key, 'label' => $cursor->format('F Y'), 'period' => $cursor->copy(), 'due' => $due, 'grace_end' => $graceEnd];

            if ($due->gt($now)) {
                $out['next'] = $row;
                break;
            }

            $record = $records->get($key);
            $row['record'] = $record;
            $row['state'] = $record ? self::STATE_RECORDED : ($now->lte($graceEnd) ? self::STATE_REPORTABLE : self::STATE_EXPIRED);
            $out['rows'][] = $row;
        }

        return $out;
    }

    /** @return string[] Y-m keys the landlord can report right now */
    public static function reportableKeys(RentReportingConsent $consent, TenantApplication $application): array
    {
        return collect(self::months($consent, $application)['rows'])
            ->where('state', self::STATE_REPORTABLE)->pluck('key')->values()->all();
    }

    /**
     * Record every month whose grace period ended without a report as paid (system). Safe to run any number of times.
     *
     * @return string[] the Y-m keys recorded by this run
     */
    public static function autoMarkPaid(RentReportingConsent $consent, ?TenantApplication $application = null): array
    {
        $application ??= $consent->application()->with('property')->first();
        if (!$application || empty($application->agreement_id) || !$consent->isApproved()) {
            return [];
        }

        $data = self::months($consent, $application);
        $marked = [];
        foreach ($data['rows'] as $row) {
            if ($row['state'] !== self::STATE_EXPIRED) {
                continue;
            }
            try {
                $record = RentPaymentRecord::create([
                    'application_id'    => $application->id,
                    'consent_id'        => $consent->id,
                    'tenant_id'         => $application->tenant_id,
                    'landlord_id'       => $consent->landlord_id,
                    'property_id'       => $application->property_id,
                    'agreement_id'      => $application->agreement_id,
                    'period'            => $row['period']->format('Y-m-d'),
                    'due_date'          => $row['due']->format('Y-m-d'),
                    'grace_ends_at'     => $row['grace_end']->copy()->setTimezone(config('app.timezone')),
                    'status'            => RentPaymentRecord::STATUS_PAID,
                    'source'            => RentPaymentRecord::SOURCE_AUTO,
                    'amount'            => $application->final_rent_amount,
                    'recorded_at'       => now(),
                    'recorded_timezone' => $data['tz'],
                    'recorded_by_type'  => RentReportingEvent::ACTOR_SYSTEM,
                    'notes'             => 'No missed payment was reported by the end of the grace period.',
                ]);
            } catch (QueryException $e) {
                // unique (application_id, period): another run or a landlord report got there first
                continue;
            }

            RentReportingEvent::log('month_auto_paid', [
                'application_id' => $application->id, 'consent_id' => $consent->id, 'record_id' => $record->id,
            ], RentReportingEvent::ACTOR_SYSTEM, null, null, null, ['period' => $row['key']], $data['tz']);
            $marked[] = $row['key'];
        }

        if ($marked) {
            Log::info('RPR: months auto-marked paid', ['consent_id' => $consent->id, 'months' => $marked]);
        }

        return $marked;
    }
}
