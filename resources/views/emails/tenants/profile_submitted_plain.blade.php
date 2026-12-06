Subject: {{ $subject }}

{{ strip_tags($heading ?? 'Hello there,') }}

Thank you for submitting your profile application through AssuredRent.

We’ve received your details and shared them for review.

Application Summary:
- Submission Date: {{ $submissionDate }}
- Application ID: {{ $applicationId }}
- References Uploaded: {{ $referencesCount }}
- Documents Uploaded: {{ $documentsCount }}

👉 What happens next?
- Your application will be reviewed.
- You may be contacted if more details are needed.
- Once a decision is made, you’ll receive an update via email.

You can view your application summary here:
{{ $portalUrl }}

If you did not intend to submit this application, or if you notice incorrect details, please contact us immediately at {{ $supportEmail }}.

We wish you the best of luck with your application!

Best regards,
The AssuredRent Team
