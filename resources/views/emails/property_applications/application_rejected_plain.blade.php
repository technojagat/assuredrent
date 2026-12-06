Subject: {{ $subject }}

{{ strip_tags($heading ?? 'Hello,') }}

Your Application ({{ $applicationId }}) Has Been Rejected by the Landlord.

Application Details:
- Property Name: {{ $propertyLine }}
- Landlord Name: {{ $landlordName }}
- Application ID: {{ $applicationId }}


Thank you for using AssuredRent to find your next home.

Best regards,
The AssuredRent Team
