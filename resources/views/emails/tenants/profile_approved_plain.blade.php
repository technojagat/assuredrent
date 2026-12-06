@extends('emails.layouts.plain')

@section('content')
Good news, {{ $user->name }}!

Your tenant profile has been approved.
Approved on: {{ now()->format('d M Y') }}

You can now apply to properties right away.

Continue here: {{ url('/tenant/properties') }}

Thanks,  
{{ config('app.name', 'AssuredRent') }}
@endsection
