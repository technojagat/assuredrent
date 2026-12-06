@extends('emails.layouts/plain')

@section('content')
Your OTP: {{ $otp }}
Expires in: {{ $expiresIn }}

If you didn’t request this {{ strtolower($purpose) }} code, you can ignore this email.
@endsection
