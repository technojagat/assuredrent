@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Welcome {{ auth()->user()->name }}</h3>
  </div>
  <div class="card-body">
    <p>You are logged in as a <strong>{{ ucfirst(auth()->user()->role) }}</strong>.</p>
  </div>
</div>
@endsection
