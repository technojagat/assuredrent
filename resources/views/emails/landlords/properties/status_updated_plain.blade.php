Hello {{ $property->user?->display_name ?? ($property->user?->name ?? 'there') }},

Property status updated on {{ config('app.name', 'AssuredRent') }}.

Property Name: {{ $propertyTitle }}
Property ID: {{ $propertyId }}
Previous Status: {{ $oldStatus }}
New Status: {{ $newStatus }}
Updated On: {{ $updatedOn }}

Login: {{ $loginUrl ?? '-' }}
Support: {{ $supportEmail ?? '-' }}

— AssuredRent Team
