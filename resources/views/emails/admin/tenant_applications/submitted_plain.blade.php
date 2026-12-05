@extends('emails.layouts.plain')

@section('content')
New Tenant Application Submitted

Tenant: {{ $user->name }} (ID: {{ $profile->application_id }})
Status: {{ $profile->status ?? '—' }}
References: {{ $referencesCount }}
Documents: {{ $documentsCount }}

Continue here: {{ $actionUrl }}
@endsection
