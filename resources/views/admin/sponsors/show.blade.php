@extends('layouts.admin')
@section('title', 'Sponsor Details')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center">
        <h4 class="mb-0"><i class="fas fa-handshake mr-2"></i> Sponsor Details</h4>
        <div class="ml-auto">
            <a href="{{ route('admin.sponsors.edit', $sponsor) }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-edit mr-1"></i> Edit
            </a>
            <a href="{{ route('admin.sponsors.index') }}" class="btn btn-light btn-sm">
                <i class="fas fa-arrow-left mr-1"></i> Back
            </a>
        </div>
    </div>

    <div class="card-body">
        <!-- Basic Info -->
        <div class="row mb-4">
            <div class="col-md-12">
                <h5 class="border-bottom pb-2 mb-3">Basic Information</h5>
                <div class="row">
                    <div class="col-md-6">
                        <dl class="row mb-0">
                            <dt class="col-sm-4">Name:</dt>
                            <dd class="col-sm-8">{{ $sponsor->name }}</dd>
                            
                            <dt class="col-sm-4">Business:</dt>
                            <dd class="col-sm-8">{{ $sponsor->business_name ?? 'N/A' }}</dd>
                            
                            <dt class="col-sm-4">Status:</dt>
                            <dd class="col-sm-8">
                                <span class="badge badge-{{ $sponsor->status === 'active' ? 'success' : 'secondary' }}">
                                    {{ ucfirst($sponsor->status) }}
                                </span>
                            </dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <dl class="row mb-0">
                            <dt class="col-sm-4">Created:</dt>
                            <dd class="col-sm-8">{{ $sponsor->created_at->format('M d, Y H:i') }}</dd>
                            
                            <dt class="col-sm-4">Updated:</dt>
                            <dd class="col-sm-8">{{ $sponsor->updated_at->format('M d, Y H:i') }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <!-- Address Info -->
        <div class="row mb-4">
            <div class="col-md-12">
                <h5 class="border-bottom pb-2 mb-3">Address Information</h5>
                <dl class="row mb-0">
                    <dt class="col-sm-3">Search Address:</dt>
                    <dd class="col-sm-9">{{ $sponsor->sponsor_address ?? 'N/A' }}</dd>
                    
                    <dt class="col-sm-3">House/Apt No.:</dt>
                    <dd class="col-sm-9">{{ $sponsor->house_no ?? 'N/A' }}</dd>
                    
                    <dt class="col-sm-3">Street Name:</dt>
                    <dd class="col-sm-9">{{ $sponsor->street_name ?? 'N/A' }}</dd>
                    
                    <dt class="col-sm-3">City:</dt>
                    <dd class="col-sm-9">{{ $sponsor->city ?? 'N/A' }}</dd>
                    
                    <dt class="col-sm-3">Province:</dt>
                    <dd class="col-sm-9">{{ $sponsor->province ?? 'N/A' }}</dd>
                    
                    <dt class="col-sm-3">Country:</dt>
                    <dd class="col-sm-9">{{ $sponsor->country ?? 'N/A' }}</dd>
                    
                    <dt class="col-sm-3">Postal Code:</dt>
                    <dd class="col-sm-9">{{ $sponsor->postal_code ?? 'N/A' }}</dd>
                </dl>
            </div>
        </div>

        <!-- Contact Info -->
        <div class="row mb-4">
            <div class="col-md-12">
                <h5 class="border-bottom pb-2 mb-3">Contact Information</h5>
                <div class="row">
                    <div class="col-md-6">
                        <dl class="row mb-0">
                            <dt class="col-sm-4">Business Email:</dt>
                            <dd class="col-sm-8">{{ $sponsor->business_email ?? 'N/A' }}</dd>
                            
                            <dt class="col-sm-4">Comm. Email:</dt>
                            <dd class="col-sm-8">{{ $sponsor->communication_email ?? 'N/A' }}</dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <dl class="row mb-0">
                            <dt class="col-sm-4">Business Mobile:</dt>
                            <dd class="col-sm-8">{{ $sponsor->business_mobile ?? 'N/A' }}</dd>
                            
                            <dt class="col-sm-4">Comm. Mobile:</dt>
                            <dd class="col-sm-8">{{ $sponsor->communication_mobile ?? 'N/A' }}</dd>
                            
                            <dt class="col-sm-4">Personal Mobile:</dt>
                            <dd class="col-sm-8">{{ $sponsor->personal_mobile ?? 'N/A' }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <!-- Remarks -->
        @if($sponsor->remarks)
        <div class="row mb-4">
            <div class="col-md-12">
                <h5 class="border-bottom pb-2 mb-3">Remarks</h5>
                <div class="bg-light p-3 rounded">
                    {{ $sponsor->remarks }}
                </div>
            </div>
        </div>
        @endif

        <!-- Ads Section -->
        <div class="row">
            <div class="col-md-12">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Active Ads ({{ $sponsor->active_ads->count() }})</h5>
                    <a href="{{ route('admin.ads.create') }}?sponsor_id={{ $sponsor->id }}" 
                       class="btn btn-primary btn-sm">
                        <i class="fas fa-plus-circle mr-1"></i> Add New Ad
                    </a>
                </div>
                
                @if($sponsor->ads->count() > 0)
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Title</th>
                                <th>Dates</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sponsor->ads as $ad)
                            <tr>
                                <td>
                                    <img src="{{ asset('public/'.$ad->image_path) }}" 
                                         alt="{{ $ad->title }}" 
                                         style="width:80px;height:auto;border-radius:4px;">
                                </td>
                                <td>{{ $ad->title ?? 'No Title' }}</td>
                                <td>
                                    <div class="small">{{ $ad->from_date->format('M d, Y') }}</div>
                                    <div class="small">{{ $ad->to_date->format('M d, Y') }}</div>
                                </td>
                                <td>${{ number_format($ad->amount, 2) }}</td>
                                <td>
                                    <span class="badge badge-{{ $ad->is_active ? 'success' : ($ad->is_expired ? 'danger' : 'secondary') }}">
                                        {{ $ad->is_active ? 'Active' : ($ad->is_expired ? 'Expired' : ucfirst($ad->status)) }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('admin.ads.edit', $ad) }}" 
                                       class="btn btn-sm btn-outline-secondary">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="alert alert-info">
                    No ads created for this sponsor yet.
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection