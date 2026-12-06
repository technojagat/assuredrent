@extends('layouts.admin')
@section('title', 'Tenant Details')

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header">
            <h4>Tenant Details</h4>
        </div>
        <div class="card-body">
            <p><strong>Name:</strong> {{ $tenant->name }}</p>
            <p><strong>Email:</strong> {{ $tenant->email }}</p>
            <p><strong>Phone:</strong> {{ $tenant->phone }}</p>
            <!-- Add more fields if needed -->
        </div>
    </div>
</div>
@endsection
