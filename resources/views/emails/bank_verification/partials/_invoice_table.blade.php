<table width="100%" role="presentation" cellpadding="0" cellspacing="0"
  style="width:100%;border-collapse:collapse;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;margin:25px 0;">

  <thead>
    <tr style="background:#f9fafb;">
      <th align="left" style="padding:12px;border-bottom:1px solid #e5e7eb;">Description</th>
      <th align="center" style="padding:12px;border-bottom:1px solid #e5e7eb;">Qty</th>
      <th align="right" style="padding:12px;border-bottom:1px solid #e5e7eb;">Price (CAD)</th>
      <th align="right" style="padding:12px;border-bottom:1px solid #e5e7eb;">Total (CAD)</th>
    </tr>
  </thead>

  <tbody>

    <tr>
      <td style="padding:12px;">
        {{-- add/update by tanmay das 11-12-26: $itemDescription lets other services (criminal record check) reuse this table --}}
        {{ $itemDescription ?? 'Tenant Income Verification Service Fee' }}
        <br>
        <span style="color:#6b7280;font-size:13px;">
          Tenant: {{ $tenantName }}
        </span>
      </td>

      <td align="center" style="padding:12px;">
        {{ $qty }}
      </td>

      <td align="right" style="padding:12px;">
        ${{ $price }}
      </td>

      <td align="right" style="padding:12px;">
        ${{ $subtotal }}
      </td>
    </tr>

    <tr>
      {{-- add/update by tanmay das 31-07-26: label/rate now come from the rental property's
           province via CanadaTaxService (GST or HST, whichever the province levies),
           instead of the previous hardcoded "HST" text — matches the background-check invoice. --}}
      <td colspan="3"
        align="right"
        style="padding:12px;border-top:1px solid #e5e7eb;">
        {{ $taxLabel ?? 'HST' }} ({{ $taxRatePct ?? $hstRatePct }}%)
      </td>

      <td align="right"
        style="padding:12px;border-top:1px solid #e5e7eb;">
        ${{ $hst }}
      </td>
    </tr>

    {{-- add/update by tanmay das 31-07-26: PST/QST/RST row, only rendered for provinces
         that levy one on top of GST/HST (e.g. BC, Quebec, Manitoba, Saskatchewan). --}}
    @if(!empty($pstLabel) && !empty($pstAmount) && $pstAmount != '0.00')
    <tr>
      <td colspan="3" align="right" style="padding:12px;border-top:1px solid #e5e7eb;">
        {{ $pstLabel }} ({{ $pstRatePct }}%)
      </td>
      <td align="right" style="padding:12px;border-top:1px solid #e5e7eb;">
        ${{ $pstAmount }}
      </td>
    </tr>
    @endif

    <tr style="background:#f9fafb;">
      <td colspan="3"
        align="right"
        style="padding:12px;border-top:1px solid #e5e7eb;">
        <strong>Total</strong>
      </td>

      <td align="right"
        style="padding:12px;border-top:1px solid #e5e7eb;">
        <strong>${{ $total }}</strong>
      </td>
    </tr>

  </tbody>

</table>
