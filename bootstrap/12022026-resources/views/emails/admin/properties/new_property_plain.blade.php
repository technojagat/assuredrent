@extends('emails.layouts.plain')

@section('content')
New Property Submitted
Title: {{ $property->property_title }}
Submitted by: {{ optional($property->user)->name ?? '—' }}
Address: {{ $property->property_address }}
City / State: {{ $property->property_city }}, {{ $property->property_state }}
Price: {{ $property->property_price }}
Status: {{ ucfirst($property->property_status) }}

Continue here: {{ route('landlord.properties.edit', $property->id) }}
@endsection
