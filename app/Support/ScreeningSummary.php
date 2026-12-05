<?php

namespace App\Support;

use App\Models\BackgroundCheckPayment;
use App\Models\IncomeVerification;
use App\Models\IncomeVerificationPayment;
use App\Models\TenantApplication;

/**
 * add/update by tanmay das 19-10-26: the Background Check / Income Verification summaries shown on the Tenant Profile
 * tab, moved out of Landlord\PropertyApplicationReviewController so the admin application page can show the same
 * thing. Both are scoped to ONE landlord's payments/requests: the landlord page passes auth()->id(), the admin page
 * passes the property owner's id.
 *
 * They keep the paywall of the full report pages (BackgroundCheckController::hasSucceededPayment /
 * IncomeVerificationController::searchForm): results only come back once that landlord has a 'succeeded' payment.
 */
class ScreeningSummary
{
    public static function backgroundCheck(TenantApplication $application, ?int $landlordId): array
    {
        $payments = BackgroundCheckPayment::where('application_id', $application->id)
            ->where('landlord_id', $landlordId);

        $latestPayment = (clone $payments)->latest('id')->first();
        $paid          = (clone $payments)->where('status', 'succeeded')->latest('id')->first();
        $status        = $application->landlord_background_check_status ?: null;
        $checked       = $status === 'checked' && $paid;

        return [
            'status'        => $status,
            'latestPayment' => $latestPayment,
            'paidPayment'   => $paid,
            'note'          => $checked ? $application->background_check_note : null,
            'url'           => $checked ? $application->background_check_url : null,
            'documents'     => $checked ? $application->backgroundCheckDocuments()->latest()->get() : collect(),
        ];
    }

    public static function incomeVerification(TenantApplication $application, ?int $landlordId): array
    {
        $latest = IncomeVerification::where('application_id', $application->id)
            ->where('landlord_id', $landlordId)
            ->latest('id')
            ->first();

        $paid = IncomeVerificationPayment::where('application_id', $application->id)
            ->where('landlord_id', $landlordId)
            ->where('status', IncomeVerificationPayment::STATUS_SUCCEEDED)
            ->whereHas('incomeVerification', fn ($q) => $q->where('status', IncomeVerification::STATUS_VERIFIED))
            ->with('incomeVerification')
            ->latest('id')
            ->first();

        $report = null;
        if ($paid) {
            $payload = $paid->incomeVerification->webhook_payload ?? [];
            $account = $payload['accounts'][0] ?? [];
            $schedules = collect($account['payschedules'] ?? []);

            $report = [
                'verification'   => $paid->incomeVerification,
                'account_holder' => $payload['name'] ?? null,
                'completed_at'   => $payload['complete_datetime'] ?? null,
                'account_type'   => $account['type'] ?? null,
                'monthly_income' => $schedules->sum(fn ($s) => (float) ($s['monthly_income'] ?? 0)),
                'gross_income'   => $schedules->sum(fn ($s) => (float) ($s['estimated_gross_income'] ?? 0)),
                'schedules'      => $schedules->map(fn ($s) => [
                    'source'    => $s['details'] ?? null,
                    'type'      => $s['income_type'] ?? null,
                    'frequency' => $s['frequency'] ?? null,
                    'monthly'   => isset($s['monthly_income']) ? (float) $s['monthly_income'] : null,
                    'score'     => $s['score'] ?? null,
                ])->all(),
            ];
        }

        return [
            'status'      => $latest?->status,
            'latest'      => $latest,
            'paidPayment' => $paid,
            'report'      => $report,
            // add/update by tanmay das 04-12-26: the tenant verified their income themselves (date only, no figures)
            'selfVerifiedAt' => IncomeVerification::selfVerifiedAt([(int) $application->tenant_id])->get((int) $application->tenant_id),
        ];
    }
}
