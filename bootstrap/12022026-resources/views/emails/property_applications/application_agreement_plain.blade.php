Subject: {{ $subject }}

{{ strip_tags($heading ?? 'Hello,') }}

There is an update on your rental application.

Application Details:
- Property: {{ $propertyLine }}
- Tenant: {{ $tenantName }}
- Landlord: {{ $landlordName }}
- Application ID: {{ $applicationId }}
- Agreement ID: {{ $agreementId }}
- Final Move-in Date: {{ $finalMoveDate }}
- Agreement Date: {{ $agreementDate }}
- Submitted On: {{ $submittedOn }}
- Status: {{ $status }}

@if(!empty($log?->remarks))
Message:
{{ $log->remarks }}
@endif

Open the portal to review/respond:
{{ $portalUrl }}

Need help? {{ $supportEmail }}
