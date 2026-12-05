@extends('layouts.admin')

@section('title', 'Ticket #' . $ticket->ticket_number)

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
        <a href="{{ route('tickets.index') }}" class="btn btn-light btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
    </div>
    
    <div class="card-body">
        <div class="row">
            {{-- Ticket Details --}}
            <div class="col-md-12 mb-4">
                <div class="border rounded p-3 bg-light">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless mb-0">
                                <tr>
                                    <th style="width: 120px;">Issue Type:</th>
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
                                <tr>
                                    <th>Created By:</th>
                                    <td>
                                        {{ $ticket->user->name }}
                                        @if($ticket->user_role === 'landlord')
                                            <span class="badge badge-info ml-1">Landlord</span>
                                        @else
                                            <span class="badge badge-primary ml-1">Tenant</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless mb-0">
                                <tr>
                                    <th style="width: 120px;">Created Date:</th>
                                    <td>{{ $ticket->created_at->format('d M Y, h:i A') }}</td>
                                </tr>
                                <tr>
                                    <th>Ticket #:</th>
                                    <td>{{ $ticket->ticket_number }}</td>
                                </tr>
                                @if($ticket->replied_at)
                                    <tr>
                                        <th>Closed Date:</th>
                                        <td>{{ $ticket->replied_at->format('d M Y, h:i A') }}</td>
                                    </tr>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            {{-- Description --}}
            <div class="col-md-12 mb-4">
                <h5><i class="fas fa-comment mr-2"></i> Description</h5>
                <div class="border rounded p-3">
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
            
            {{-- Admin Reply --}}
            @if($ticket->admin_reply)
                <div class="col-md-12 mb-4">
                    <h5><i class="fas fa-reply mr-2 text-success"></i> Admin Reply</h5>
                    <div class="border rounded p-3 bg-success bg-opacity-10" style="background-color: #d4edda; padding: 10px!important;">
                        <div class="mb-2">
                            <span class="badge badge-success">Closed by Admin</span>
                            <small class="text-muted ml-2">
                                {{ $ticket->replied_at ? $ticket->replied_at->format('d M Y, h:i A') : '' }}
                            </small>
                        </div>
                        <p class="mb-0">{{ $ticket->admin_reply }}</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection