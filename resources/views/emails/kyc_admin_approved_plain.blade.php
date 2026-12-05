{{ $heading }}
{{ $subheading }}

KYC Status: Approved
Approved on: {{ $kyc->completed_at ? $kyc->completed_at->format('d M Y H:i') : now()->format('d M Y H:i') }}

Your identity has been successfully verified. You now have full access to all {{ ($user->role ?? 'tenant') === 'landlord' ? 'landlord' : 'tenant' }} features.

{{ $actionText ?? 'Continue' }}: {{ $actionUrl }}

Thanks,
{{ config('app.name', 'AssuredRent') }}