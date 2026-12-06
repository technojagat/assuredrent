Subject: {{ $subject }}

{{ strip_tags($heading ?? 'Hello,') }}

Good news! The landlord has viewed your application for the property listed on AssuredRent.

Application Details:
- Property Name: {{ $propertyLine }}
- Landlord Name: {{ $landlordName }}
- Application ID: {{ $applicationId }}
- Viewed On: {{ $viewedOn }}

👉 What’s next?
- The landlord will now review your details in detail.
- They may contact you directly for additional information.
- You’ll receive another update once a decision has been made on your application.

You can track the status of your application anytime here:
{{ $portalUrl }}

Thank you for using AssuredRent to find your next home.

Best regards,
The AssuredRent Team
