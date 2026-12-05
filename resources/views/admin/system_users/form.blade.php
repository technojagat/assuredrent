{{-- add/update by tanmay das 19-10-26: add / edit an admin-panel (system) user --}}
@extends('layouts.admin')

@section('title', $user->exists ? 'Edit System User' : 'Add System User')

@section('content')
@php $isSelf = $user->exists && $user->id === auth()->id(); @endphp
<div class="card shadow-sm" style="max-width: 860px;">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h4 class="mb-0"><i class="fas fa-user-shield mr-2"></i> {{ $user->exists ? 'Edit System User' : 'Add System User' }}</h4>
        <a href="{{ route('admin.users.index', ['tab' => 'system']) }}" class="btn btn-light btn-sm"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Back</a>
    </div>
    <form method="POST" action="{{ $user->exists ? route('admin.system-users.update', $user) : route('admin.system-users.store') }}" autocomplete="off">
        @csrf
        @if ($user->exists) @method('PUT') @endif
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger py-2">Please fix the highlighted fields.</div>
            @endif
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="su-name" class="font-weight-bold">Full name <span class="text-danger">*</span></label>
                    <input type="text" id="su-name" name="name" maxlength="191" required value="{{ old('name', $user->name) }}"
                           class="form-control @error('name') is-invalid @enderror">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-6">
                    <label for="su-email" class="font-weight-bold">Email <span class="text-danger">*</span></label>
                    <input type="email" id="su-email" name="email" maxlength="191" required value="{{ old('email', $user->email) }}"
                           class="form-control @error('email') is-invalid @enderror" aria-describedby="su-email-help">
                    <small id="su-email-help" class="form-text text-muted">Used to sign in on the admin login page.</small>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-6">
                    <label for="su-mobile" class="font-weight-bold">Mobile <small class="text-muted font-weight-normal">(optional)</small></label>
                    <input type="tel" id="su-mobile" name="mobile" maxlength="20" value="{{ old('mobile', $user->mobile) }}"
                           class="form-control @error('mobile') is-invalid @enderror">
                    @error('mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-3">
                    <label for="su-role" class="font-weight-bold">Role <span class="text-danger">*</span></label>
                    <select id="su-role" name="role" class="form-control @error('role') is-invalid @enderror" {{ $isSelf ? 'disabled' : '' }} required>
                        <option value="">Choose a role</option>
                        @foreach ($roles as $r)
                            <option value="{{ $r->name }}" {{ old('role', $user->role) === $r->name ? 'selected' : '' }}>{{ $r->display_name }}</option>
                        @endforeach
                    </select>
                    @if ($isSelf)<input type="hidden" name="role" value="{{ $user->role }}"><small class="form-text text-muted">You can't change your own role.</small>@endif
                    @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-3">
                    <label for="su-status" class="font-weight-bold">Status <span class="text-danger">*</span></label>
                    <select id="su-status" name="status" class="form-control" {{ $isSelf ? 'disabled' : '' }}>
                        <option value="active" {{ old('status', $user->status) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="suspended" {{ old('status', $user->status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                    </select>
                    @if ($isSelf)<input type="hidden" name="status" value="{{ $user->status }}">@endif
                </div>
                <div class="form-group col-md-6">
                    <label for="su-password" class="font-weight-bold">Password @if (!$user->exists)<span class="text-danger">*</span>@endif</label>
                    <input type="password" id="su-password" name="password" minlength="8" autocomplete="new-password" {{ $user->exists ? '' : 'required' }}
                           class="form-control @error('password') is-invalid @enderror" aria-describedby="su-password-help">
                    <small id="su-password-help" class="form-text text-muted">{{ $user->exists ? 'Leave blank to keep the current password.' : 'At least 8 characters.' }}</small>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-6">
                    <label for="su-password2" class="font-weight-bold">Confirm password</label>
                    <input type="password" id="su-password2" name="password_confirmation" minlength="8" autocomplete="new-password" class="form-control">
                </div>
            </div>
            <p class="small text-muted mb-0"><i class="fas fa-info-circle mr-1" aria-hidden="true"></i>
                What this user can open is set by their role on <a href="{{ route('admin.roles.index') }}">Roles &amp; Permissions</a>.</p>
        </div>
        <div class="card-footer d-flex justify-content-end" style="gap:.5rem;">
            <a href="{{ route('admin.users.index', ['tab' => 'system']) }}" class="btn btn-light">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1" aria-hidden="true"></i> {{ $user->exists ? 'Save' : 'Add System User' }}</button>
        </div>
    </form>
</div>
@endsection
