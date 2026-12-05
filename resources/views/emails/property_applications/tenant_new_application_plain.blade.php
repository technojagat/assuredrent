Subject: {{ $subject }}

{{ strip_tags($heading ?? 'Hello Landlord,') }}

Good news! A tenant has just submitted an application for one of your listed properties on AssuredRent.

Application Details:
- Tenant Name: {{ $tenantName }}
- Property Name: {{ $propertyLine }}
- Application ID: {{ $applicationId }}
- Submitted On: {{ $submittedOn }}

👉 Next Steps:
- Log in to your account to review the tenant’s profile and application details.
- You may contact the tenant directly if additional information is needed.
- Once you’ve made a decision, you can update the application status from your dashboard.

You can review the application here:
{{ $portalUrl }}

If you need assistance, please reach out to our support team at {{ $supportEmail }}.

Thank you for choosing AssuredRent to connect with potential tenants.

Best regards,
The AssuredRent Team
