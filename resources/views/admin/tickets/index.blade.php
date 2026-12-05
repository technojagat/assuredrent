@extends('layouts.admin')

@section('title', 'Support Tickets - Admin')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center">
        <h4 class="mb-0">
            <i class="fas fa-ticket-alt mr-2"></i>
            Support Tickets Management
        </h4>
    </div>
    
    <div class="card-body">
        {{-- add/update by tanmay das 19-10-26: Open / Closed tabs (replaced the two stat cards and the status dropdown).
             Tab links keep the Landlords/Tenants filter; the filter form keeps the open tab. --}}
        @php
            $ticketTabs = ['open' => ['Open', 'fas fa-envelope-open-text', 'warning'], 'closed' => ['Closed', 'fas fa-check-circle', 'success']];
        @endphp
        <ul class="nav nav-tabs mb-3">
            @foreach($ticketTabs as $key => [$label, $icon, $color])
                <li class="nav-item">
                    <a class="nav-link {{ $tab === $key ? 'active' : '' }}"
                       href="{{ route('admin.tickets.index', array_filter(['status' => $key === 'open' ? null : $key, 'user_role' => $role])) }}"
                       @if($tab === $key) aria-current="page" @endif>
                        <i class="{{ $icon }} mr-1"></i> {{ $label }}
                        <span class="badge badge-pill badge-{{ $color }} ml-1">{{ $statusCounts[$key] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        <form method="get" class="form-inline mb-3">
            @if($tab !== 'open')<input type="hidden" name="status" value="{{ $tab }}">@endif
            <div class="form-group mr-2">
                <label for="ticketRoleFilter" class="sr-only">Raised by</label>
                <select name="user_role" id="ticketRoleFilter" class="form-control">
                    <option value="">All Users</option>
                    <option value="landlord" {{ $role === 'landlord' ? 'selected' : '' }}>Landlords</option>
                    <option value="tenant" {{ $role === 'tenant' ? 'selected' : '' }}>Tenants</option>
                </select>
            </div>
            <button class="btn btn-primary btn-sm">Filter</button>
            @if($role)
                <a href="{{ route('admin.tickets.index', $tab === 'open' ? [] : ['status' => $tab]) }}" class="btn btn-light btn-sm ml-2">Clear</a>
            @endif
        </form>
        
        {{-- Tickets Table --}}
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th>Ticket #</th>
                        <th>User</th>
                        <th>Role</th>
                        <th>Issue Type</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tickets as $ticket)
                        <tr>
                            <td>
                                <span class="font-weight-bold">{{ $ticket->ticket_number }}</span>
                            </td>
                            <td>{{ $ticket->user->name ?? 'N/A' }}</td>
                            <td>
                                @if($ticket->user_role === 'landlord')
                                    <span class="badge badge-info">Landlord</span>
                                @else
                                    <span class="badge badge-primary">Tenant</span>
                                @endif
                            </td>
                            <td>{{ $ticket->issue_type }}</td>
                            <td>{{ Str::limit($ticket->description, 40) }}</td>
                            <td>
                                @if($ticket->status === 'open')
                                    <span class="badge badge-warning">Open</span>
                                @else
                                    <span class="badge badge-success">Closed</span>
                                @endif
                            </td>
                            <td>{{ $ticket->created_at->format('d M Y') }}</td>
                            <td class="text-right">
                                <a href="{{ route('admin.tickets.show', $ticket) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No {{ $tab }} tickets{{ $role ? ' from ' . $role . 's' : '' }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="mt-3 d-flex justify-content-center">
            {{ $tickets->withQueryString()->links('pagination::bootstrap-4') }}
        </div>
    </div>
</div>
@endsection