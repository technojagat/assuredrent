@extends('emails.layouts.plain')

@section('content')
Update on your tenant profile, {{ $user->name }}

We’re sorry — your tenant profile was rejected.

Reason provided by admin:
{{ $reason ?: 'No reason specified.' }}

You can review and update your profile, then resubmit.

Continue here: {{ url('/tenant/profile/edit') }}

Thanks,
{{ config('app.name', 'AssuredRent') }}
@endsection
