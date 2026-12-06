{{ $heading }}
{{ $subheading }}

Landlord: {{ $user->display_name }} ({{ $user->landlord_id ?? '—' }})
Email: {{ $user->email }}
Status: {{ $profile->status ?? 'Pending' }}
Documents Uploaded: {{ $documentsCount }}

Review Landlord Profile: {{ $actionUrl }}
