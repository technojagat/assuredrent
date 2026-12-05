Subject: {{ $subject }}

{{ strip_tags($heading ?? 'Hello,') }}

There is a new message about your application.

Application Details:
- Property: {{ $propertyLine }}
- Tenant: {{ $tenantName }}
- Landlord: {{ $landlordName }}
- Application ID: {{ $applicationId }}
- Agreement ID: {{ $agreementId }}
- Final Move-in Date: {{ $finalMoveDate }}
- Agreement Date: {{ $agreementDate }}
- Submitted On: {{ $submittedOn }}
- Current Status: {{ $status }}
- Message Sent On: {{ $sentOn }}

@if(!empty($messageText))
Message:
{{ $messageText }}
@endif

Open the application to reply/view:
{{ $portalUrl }}

Need help? {{ $supportEmail }}
