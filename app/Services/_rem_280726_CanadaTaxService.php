<?php

namespace App\Services;

use App\Models\CanadaTaxRate;

/**
 * add/update by tanmay das 28-07-26
 * Computes the invoice tax breakdown for a given Canadian province, using the
 * canada_tax_rates table (GST, HST, PST/QST/RST). Replaces the old flat
 * config('billing.hst_rate') calculation used on the background-check invoice.
 *
 * Formula (per province, as specified by the business):
 *   AMT1  = Subtotal + (Subtotal * (HST if the province has one, else GST))
 *   Total = AMT1 + (AMT1 * PST/QST/RST)   -- only if the province levies one
 * GST and HST are mutually exclusive per province in this table, so only one
 * of the two is ever applied; PST/QST/RST (when present) is layered on top of
 * AMT1, not on top of the original subtotal.
 */
class CanadaTaxService
{
    // add/update by tanmay das 28-07-26: used when a property's province can't be
    // matched to a canada_tax_rates row (e.g. blank/unrecognized province) so the
    // invoice still renders instead of dividing by/using a null rate.
    private const FALLBACK_PROVINCE_CODE = 'ON';

    /**
     * @param  string|null  $provinceName  Full province name as stored on properties.property_state
     *                                     (e.g. "Ontario"), converted to its 2-letter code internally.
     * @param  float        $subtotal      Pre-tax base amount (the amount actually charged via Stripe).
     * @return array{
     *     province_code: string, province_name: ?string, subtotal: float,
     *     primary_label: string, primary_rate: float, primary_amount: float,
     *     pst_label: ?string, pst_rate: float, pst_amount: float, total: float
     * }
     */
    public static function calculate(?string $provinceName, float $subtotal): array
    {
        // add/update by tanmay das 28-07-26: property_state stores the full province
        // name (e.g. "Ontario"), canada_tax_rates keys off the 2-letter code.
        $code = TimezoneService::provinceAbbreviation($provinceName) ?? self::FALLBACK_PROVINCE_CODE;

        $row = CanadaTaxRate::where('code', $code)->first()
            ?? CanadaTaxRate::where('code', self::FALLBACK_PROVINCE_CODE)->first();

        // add/update by tanmay das 28-07-26: GST and HST never co-exist for a single
        // province in this table -- HST wins when present, GST otherwise.
        $hstRate = self::pctToFloat($row->hst ?? null);
        $gstRate = self::pctToFloat($row->gst ?? null);
        $usesHst = $hstRate > 0;

        $primaryLabel = $usesHst ? 'HST' : 'GST';
        $primaryRate  = $usesHst ? $hstRate : $gstRate;

        $subtotal = round($subtotal, 2);

        // add/update by tanmay das 28-07-26: Step 1 -- AMOUNT + GST/HST = AMT1
        $amt1 = round($subtotal + ($subtotal * $primaryRate), 2);
        $primaryAmount = round($amt1 - $subtotal, 2);

        // add/update by tanmay das 28-07-26: Step 2 -- AMT1 + (AMT1 * PST/QST/RST) = Total
        $pstLabel  = self::pstLabel($row->pst_qst_rst ?? null);
        $pstRate   = self::pctToFloat($row->pst_qst_rst ?? null);
        $pstAmount = 0.0;
        $total     = $amt1;

        if ($pstRate > 0) {
            $pstAmount = round($amt1 * $pstRate, 2);
            $total     = round($amt1 + $pstAmount, 2);
        }

        return [
            'province_code'  => $row->code ?? $code,
            'province_name'  => $row->province_territory ?? null,
            'subtotal'       => $subtotal,
            'primary_label'  => $primaryLabel,
            'primary_rate'   => $primaryRate,
            'primary_amount' => $primaryAmount,
            'pst_label'      => $pstLabel,
            'pst_rate'       => $pstRate,
            'pst_amount'     => $pstAmount,
            'total'          => $total,
        ];
    }

    // add/update by tanmay das 28-07-26: parses "13%" / "9.9750%" / "PST 7%" -> 0.13 / 0.09975 / 0.07
    private static function pctToFloat(?string $value): float
    {
        if (!$value) {
            return 0.0;
        }

        if (!preg_match('/([\d.]+)\s*%/', $value, $m)) {
            return 0.0;
        }

        return round(((float) $m[1]) / 100, 6);
    }

    // add/update by tanmay das 28-07-26: parses "PST 7%" / "QST 9.975%" / "RST 7%" -> "PST" / "QST" / "RST"
    private static function pstLabel(?string $value): ?string
    {
        if (!$value) {
            return null;
        }

        return preg_match('/^([A-Za-z]+)/', trim($value), $m) ? strtoupper($m[1]) : null;
    }
}
