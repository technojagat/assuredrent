@extends('layouts.admin')

@section('title', 'Ticket #' . $ticket->ticket_number . ' - Admin')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h4 class="mb-0">
            <i class="fas fa-ticket-alt mr-2"></i>
            Ticket #{{ $ticket->ticket_number }}
            @if($ticket->status === 'open')
                <span class="badge badge-warning ml-2">Open</span>
            @else
                <span class="badge badge-success ml-2">Closed</span>
            @endif
        </h4>
        <a href="{{ route('admin.tickets.index') }}" class="btn btn-light btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
    </div>
    
    <div class="card-body">
        <div class="row">
            {{-- User Details --}}
            <div class="col-md-6 mb-4">
                <h5><i class="fas fa-user mr-2"></i> User Details</h5>
                <div class="border rounded p-3">
                    <table class="table table-borderless mb-0">
                        <tr>
                            <th style="width: 120px;">Name:</th>
                            <td>{{ $ticket->user->name ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <th>Email:</th>
                            <td>{{ $ticket->user->email ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <th>Role:</th>
                            <td>
                                @if($ticket->user_role === 'landlord')
                                    <span class="badge badge-info">Landlord</span>
                                    @if($ticket->user->landlord_id)
                                        <span class="ml-2">(ID: {{ $ticket->user->landlord_id }})</span>
                                    @endif
                                @else
                                    <span class="badge badge-primary">Tenant</span>
                                    @if($ticket->user->tenant_id)
                                        <span class="ml-2">(ID: {{ $ticket->user->tenant_id }})</span>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
            
            {{-- Ticket Details --}}
            <div class="col-md-6 mb-4">
                <h5><i class="fas fa-info-circle mr-2"></i> Ticket Details</h5>
                <div class="border rounded p-3">
                    <table class="table table-borderless mb-0">
                        <tr>
                            <th style="width: 120px;">Created:</th>
                            <td>{{ $ticket->created_at->format('d M Y, h:i A') }}</td>
                        </tr>
                        <tr>
                            <th>Issue Type:</th>
                            <td>{{ $ticket->issue_type }}</td>
                        </tr>
                        <tr>
                            <th>Status:</th>
                            <td>
                                @if($ticket->status === 'open')
                                    <span class="badge badge-warning">Open</span>
                                @else
                                    <span class="badge badge-success">Closed</span>
                                @endif
                            </td>
                        </tr>
                        @if($ticket->replied_at)
                            <tr>
                                <th>Closed By:</th>
                                <td>{{ $ticket->repliedBy->name ?? 'Admin' }}</td>
                            </tr>
                            <tr>
                                <th>Closed Date:</th>
                                <td>{{ $ticket->replied_at->format('d M Y, h:i A') }}</td>
                            </tr>
                        @endif
                    </table>
                </div>
            </div>
            
            {{-- Description --}}
            <div class="col-md-12 mb-4">
                <h5><i class="fas fa-comment mr-2"></i> Description</h5>
                <div class="border rounded p-3 bg-light">
                    <p class="mb-0">{{ $ticket->description }}</p>
                </div>
            </div>
            
            {{-- Document --}}
            @if (\App\Support\StoredFile::exists($ticket->document_path))
                <div class="col-md-12 mb-4">
                    <h5><i class="fas fa-file mr-2"></i> Supporting Document</h5>
                    <div class="border rounded p-3">
                        <a href="{{ asset('public/' . $ticket->document_path) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-external-link-alt mr-1"></i> View Document
                        </a>
                    </div>
                </div>
            @endif
            
            {{-- Admin Reply Form (Only if ticket is open) --}}
            @if($ticket->status === 'open')
                <div class="col-md-12">
                    <h5><i class="fas fa-reply mr-2 text-success"></i> Reply & Close </h5>
                    <div class="border rounded p-3">
                        <form action="{{ route('admin.tickets.reply', $ticket) }}" method="POST">
                            @csrf
                            <div class="form-group">
                                <label class="font-weight-bold">Admin Reply <span class="text-danger">*</span></label>
                                <textarea name="admin_reply" 
                                    class="form-control @error('admin_reply') is-invalid @enderror" 
                                    rows="5" 
                                    placeholder="Write your reply here. The ticket will be closed after submitting."
                                    required>{{ old('admin_reply') }}</textarea>
                                @error('admin_reply')
                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                @enderror
                                <small class="text-muted">Minimum 10 characters, Maximum 2000 characters</small>
                            </div>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-check-circle mr-1"></i> Reply & Close Ticket
                            </button>
                        </form>
                    </div>
                </div>
            @else
                {{-- Admin Reply Display --}}
                @if($ticket->admin_reply)
                    <div class="col-md-12">
                        <h5><i class="fas fa-reply mr-2 text-success"></i> Admin Reply (Closed)</h5>
                        <div class="border rounded p-3 bg-success bg-opacity-10" style="background-color: #d4edda; padding: 10px!important;">
                            <div class="mb-2">
                                <span class="badge badge-success">Closed by {{ $ticket->repliedBy->name ?? 'Admin' }}</span>
                                <small class="text-muted ml-2">
                                    {{ $ticket->replied_at ? $ticket->replied_at->format('d M Y, h:i A') : '' }}
                                </small>
                            </div>
                            <p class="mb-0">{{ $ticket->admin_reply }}</p>
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection