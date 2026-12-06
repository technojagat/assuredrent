<table width="100%" role="presentation" style="width:100%;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
  <thead>
    <tr style="background:#f9fafb;">
      <th align="left" style="padding:10px;border-bottom:1px solid #e5e7eb;">Description</th>
      <th align="center" style="padding:10px;border-bottom:1px solid #e5e7eb;">Quantity</th>
      <th align="right" style="padding:10px;border-bottom:1px solid #e5e7eb;">Price</th>
      <th align="right" style="padding:10px;border-bottom:1px solid #e5e7eb;">Total</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="padding:10px;">
        Background Check For Tenant – ({{ $tenantName }})
      </td>
      <td align="center" style="padding:10px;">{{ $qty }}</td>
      <td align="right" style="padding:10px;">{{ $price }}</td>
      <td align="right" style="padding:10px;">{{ $subtotal }}</td>
    </tr>
    <tr>
      {{-- add/update by tanmay das 28-07-26: label/rate now come from the rental property's
           province via CanadaTaxService (GST or HST, whichever the province levies),
           instead of the previous hardcoded "HST (13%)" text. --}}
      <td colspan="3" align="right" style="padding:10px;border-top:1px solid #e5e7eb;">{{ $taxLabel ?? 'HST' }} ({{ $taxRatePct ?? 13 }}%)</td>
      <td align="right" style="padding:10px;border-top:1px solid #e5e7eb;">{{ $hst }}</td>
    </tr>
    {{-- add/update by tanmay das 28-07-26: PST/QST/RST row, only rendered for provinces
         that levy one on top of GST (e.g. BC, Quebec, Manitoba, Saskatchewan). --}}
    @if(!empty($pstLabel) && !empty($pstAmount) && $pstAmount != '0.00')
    <tr>
      <td colspan="3" align="right" style="padding:10px;border-top:1px solid #e5e7eb;">{{ $pstLabel }} ({{ $pstRatePct }}%)</td>
      <td align="right" style="padding:10px;border-top:1px solid #e5e7eb;">{{ $pstAmount }}</td>
    </tr>
    @endif
    <tr>
      <td colspan="3" align="right" style="padding:10px;border-top:1px solid #e5e7eb;"><strong>Total</strong></td>
      <td align="right" style="padding:10px;border-top:1px solid #e5e7eb;"><strong>{{ $total }}</strong></td>
    </tr>
  </tbody>
</table>
