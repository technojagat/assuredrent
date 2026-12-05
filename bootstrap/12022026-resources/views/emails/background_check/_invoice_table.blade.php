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
      <td colspan="3" align="right" style="padding:10px;border-top:1px solid #e5e7eb;">HST (13%)<!-- {{ $hstRatePct }}% --></td>
      <td align="right" style="padding:10px;border-top:1px solid #e5e7eb;">{{ $hst }}</td>
    </tr>
    <tr>
      <td colspan="3" align="right" style="padding:10px;border-top:1px solid #e5e7eb;"><strong>Total</strong></td>
      <td align="right" style="padding:10px;border-top:1px solid #e5e7eb;"><strong>{{ $total }}</strong></td>
    </tr>
  </tbody>
</table>
