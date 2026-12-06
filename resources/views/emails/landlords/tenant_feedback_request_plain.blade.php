Subject: {{ $subject }}

{{ $heading }}

{{ $tenantName }} is completing a rental profile on AssuredRent and has listed you as their current landlord. As part of our tenant verification, we would be grateful for a short reference about their tenancy.

Tenant details:
- Name: {{ $tenantName }}
@if(!empty($tenantId))
- Tenant ID: {{ $tenantId }}
@endif
@if(!empty($tenantMobile))
- Contact number: {{ $tenantMobile }}
@endif
@if(!empty($tenantEmail))
- Email: {{ $tenantEmail }}
@endif
@if(!empty($rentalAddress))
- Rental address: {{ $rentalAddress }}
@endif
@if(!empty($livingSince))
- Living there since: {{ $livingSince }}
@endif

Please reply to this email with your answers to the following:
@foreach($questions as $question)
{{ $question }}
|0|1|2|3|4|5|6|7|8|9|10|

@endforeach
{{ $commentsQuestion }}
({{ $commentsMax }} Char Text Box)

Reply here: {{ $replyUrl }}

Simply hit Reply - your response comes straight to the AssuredRent team and is used only to verify this tenant's rental history. You'll be asked for a one-time code sent to this email address before your answers are submitted.

If you do not know this person or did not rent to them, please let us know at {{ $supportEmail }}.

Thank you for your time,
The AssuredRent Team
