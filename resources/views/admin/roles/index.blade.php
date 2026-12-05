{{-- add/update by tanmay das 19-10-26: Roles & Permissions (Super Admin only) --}}
@extends('layouts.admin')

@section('title', 'Roles & Permissions')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
        <h4 class="mb-0"><i class="fas fa-user-lock mr-2"></i> Roles &amp; Permissions</h4>
        <div class="d-flex flex-wrap" style="gap:.5rem;">
            <form method="POST" action="{{ route('admin.roles.sync') }}" class="m-0">
                @csrf
                <button class="btn btn-light btn-sm" title="Add any new admin pages to the permission list">
                    <i class="fas fa-sync-alt mr-1" aria-hidden="true"></i> Sync admin pages
                </button>
            </form>
            <a href="{{ route('admin.roles.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus mr-1" aria-hidden="true"></i> Add Role</a>
        </div>
    </div>
    <div class="card-body">
        <p class="text-muted mb-3">
            A role decides which admin menus and pages its users can open. Users with a role sign in on the admin login page
            and only see the menus that are allowed. Add and manage those users on
            <a href="{{ route('admin.users.index', ['tab' => 'system']) }}">Users &rsaquo; System Users</a>.
            {{ $totalPermissions }} admin pages are available to allow.
        </p>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Role</th>
                        <th>Key</th>
                        <th class="text-center">Pages allowed</th>
                        <th class="text-center">Users</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($roles as $i => $role)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>
                                <strong>{{ $role->display_name }}</strong>
                                @if ($role->is_locked)<span class="badge badge-dark ml-1"><i class="fas fa-lock mr-1" aria-hidden="true"></i>Locked</span>@endif
                                @if ($role->description)<small class="text-muted d-block">{{ $role->description }}</small>@endif
                            </td>
                            <td><code>{{ $role->name }}</code></td>
                            <td class="text-center">
                                @if ($role->is_locked)
                                    <span class="badge badge-success">All</span>
                                @else
                                    <span class="badge badge-{{ $role->permissions_count ? 'info' : 'light' }}">{{ $role->permissions_count }} / {{ $totalPermissions }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <a href="{{ route('admin.users.index', ['tab' => 'system', 'role' => $role->name]) }}">{{ $role->users_count }}</a>
                            </td>
                            <td class="text-right text-nowrap">
                                @if ($role->is_locked)
                                    <span class="text-muted small">Full access</span>
                                @else
                                    <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-edit mr-1" aria-hidden="true"></i> Edit
                                    </a>
                                    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" class="d-inline js-role-delete"
                                          data-role="{{ $role->display_name }}" data-users="{{ $role->users_count }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" {{ $role->users_count ? 'disabled' : '' }}
                                                title="{{ $role->users_count ? 'Move its users to another role first' : 'Delete role' }}">
                                            <i class="fas fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.js-role-delete').forEach(function (f) {
    f.addEventListener('submit', function (e) {
        if (!confirm('Delete the role "' + f.dataset.role + '"? This cannot be undone.')) e.preventDefault();
    });
});
</script>
@endpush
