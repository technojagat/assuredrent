@extends('layouts.custom-guest')

@section('title', 'Access Denied')

@section('form')
<div class="text-center">
  <h1 class="display-1 text-danger">403</h1>
  <h2 class="mb-3">Access Denied</h2>
  <p>You do not have permission to access this page.</p>
  <a href="{{ route('login') }}" class="btn btn-primary">Back to Login</a>
</div>
@endsection
