Subject: {{ $subject }}

{{ strip_tags($heading ?? 'Hello there,') }}

Thank you for submitting your landlord profile on AssuredRent.

We have received your Government ID documents and queued your profile for admin verification.

Submission Summary:
- Submission Date: {{ $submissionDate }}
- Landlord ID: {{ $landlordCode }}
- Documents Uploaded: {{ $documentsCount }}

What happens next?
- Our admin team will review your submitted Government ID documents.
- Once approved, you will receive an email notification and can complete Didit KYC verification.
- After KYC verification, you will have full access to list and manage properties.

View your profile status here:
{{ $portalUrl }}

Questions? Contact us at {{ $supportEmail }}.

Best regards,
The AssuredRent Team
