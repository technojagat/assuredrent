Subject: {{ $subject }}

Hello {{ str_replace(',', '', $heading ?? 'there') }}

Your new property listing has been successfully created on AssurentRent.

Property Details:
- Property Name: {{ $propertyTitle }}
- Location: {{ $location }}
- Created On: {{ $createdOn }}
<!-- - Listing ID: {{ $listingId }} -->

Your property is now visible to potential tenants browsing our portal. To make your listing stand out, we recommend:
- Adding high-quality photos
- Providing detailed property descriptions
- Updating rent, amenities, and availability status regularly
- Dont forget to Rate your Tenant

You can manage or edit your property anytime by logging in here:
{{ $loginUrl }}

If you did not intend to create this property listing or notice any issues, please contact our support team immediately at {{ $supportEmail }} and reply will be given within 48 hours.

Thank you for choosing AssurentRent to showcase your property!

Best regards,
The AssurentRent Team
