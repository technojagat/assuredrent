<?php

namespace App\Services;

use App\Models\CanadaTaxRate;

/**
 * add/update by tanmay das 28-07-26, updated 29-07-26
 * Computes the invoice tax breakdown for a given Canadian province, using the
 * canada_tax_rates table. Replaces the old flat config('billing.hst_rate')
 * calculation used on the background-check invoice.
 *
 * Formula (per province, as specified by the business):
 *   AMT1  = Subtotal + (Subtotal * (HST if the province has one, else GST))
 *   Total = AMT1 + (AMT1 * QST/PST/RST)   -- only if the province levies one
 * GST and HST are mutually exclusive per province in this table, so only one
 * of the two is ever applied; the secondary tax (QST/PST/RST -- also mutually
 * exclusive per province) is layered on top of AMT1, not on top of the
 * original subtotal.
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

        // add/update by tanmay das 29-07-26: schema now has discrete hst/gst/qst/pst/rst decimal
        // columns (was a single free-text "5%" / "PST 7%" pst_qst_rst column) -- values arrive as
        // plain floats already, via CanadaTaxRate's decimal casts.
        $hstPct = $row->hst ?? 0.0;
        $gstPct = $row->gst ?? 0.0;

        // add/update by tanmay das 28-07-26: GST and HST never co-exist for a single
        // province in this table -- HST wins when present, GST otherwise.
        $usesHst = $hstPct > 0;
        $primaryLabel = $usesHst ? 'HST' : 'GST';
        $primaryRate  = ($usesHst ? $hstPct : $gstPct) / 100;

        $subtotal = round($subtotal, 2);

        // add/update by tanmay das 28-07-26: Step 1 -- AMOUNT + GST/HST = AMT1
        $amt1 = round($subtotal + ($subtotal * $primaryRate), 2);
        $primaryAmount = round($amt1 - $subtotal, 2);

        // add/update by tanmay das 29-07-26: secondary tax -- QST, PST, and RST are mutually
        // exclusive per province in this table (only one column is ever non-zero), so whichever
        // one is set determines both the label and the rate directly, no guessing needed.
        $secondaryLabel = null;
        $secondaryPct   = 0.0;
        if (($row->qst ?? 0.0) > 0) {
            $secondaryLabel = 'QST';
            $secondaryPct   = $row->qst;
        } elseif (($row->pst ?? 0.0) > 0) {
            $secondaryLabel = 'PST';
            $secondaryPct   = $row->pst;
        } elseif (($row->rst ?? 0.0) > 0) {
            $secondaryLabel = 'RST';
            $secondaryPct   = $row->rst;
        }
        $pstRate = $secondaryPct / 100;

        // add/update by tanmay das 28-07-26: Step 2 -- AMT1 + (AMT1 * QST/PST/RST) = Total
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
            'pst_label'      => $secondaryLabel,
            'pst_rate'       => $pstRate,
            'pst_amount'     => $pstAmount,
            'total'          => $total,
        ];
    }

    /**
     * add/update by tanmay das 01-09-26
     * Human-readable rate labels for a calculate() result, e.g. ['HST(13%)'] in Ontario or
     * ['GST(5%)', 'QST(9.975%)'] in Quebec. Empty when the province levies nothing on record.
     *
     * Lives here rather than in the Blade so the pay button, the Stripe line item and any
     * future caller all render the same wording from the same numbers.
     *
     * @param  array  $tax  A calculate() return value.
     * @return string[]
     */
    public static function labelParts(array $tax): array
    {
        // Rates are fractions (0.13, 0.09975). Shown as 13% / 9.975% -- trailing zeros trimmed
        // so a whole-number rate never reads "13.000%".
        $pct = fn ($rate) => rtrim(rtrim(number_format($rate * 100, 3, '.', ''), '0'), '.');

        $parts = [];
        if (($tax['primary_rate'] ?? 0) > 0) {
            $parts[] = $tax['primary_label'].'('.$pct($tax['primary_rate']).'%)';
        }
        if (($tax['pst_rate'] ?? 0) > 0 && !empty($tax['pst_label'])) {
            $parts[] = $tax['pst_label'].'('.$pct($tax['pst_rate']).'%)';
        }

        return $parts;
    }
}
