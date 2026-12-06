{{ $heading }}
{{ $subheading }}

KYC Status: Rejected
Rejected on: {{ $kyc->completed_at ? $kyc->completed_at->format('d M Y H:i') : now()->format('d M Y H:i') }}

Your KYC verification was rejected. Review the reason and start a new verification.

Thanks,
{{ config('app.name', 'AssuredRent') }}