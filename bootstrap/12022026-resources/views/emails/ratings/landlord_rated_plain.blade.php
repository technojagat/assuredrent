{{ $heading }}

Date: {{ $dateStr ?? '—' }}
Rating: {{ $rating->rating }}/5
@isset($rating->comment)
Comment: {{ $rating->comment }}
@endisset
From (Tenant): {{ optional($rating->tenant)->name ?? '—' }}
Property: {{ optional($rating->property)->property_title ?? '—' }}
@isset($rating->application->application_id)
Application ID: {{ $rating->application->application_id }}
@endisset
