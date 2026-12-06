{{-- add/update by tanmay das 19-10-26: add / edit a role and tick which admin menus + pages it may open --}}
@extends('layouts.admin')

@section('title', $role->exists ? 'Edit Role' : 'Add Role')

@section('content')
@php
    $checkedIds = collect(old('permissions', $checked))->map(fn ($v) => (int) $v)->all();
@endphp
<form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}" id="roleForm">
    @csrf
    @if ($role->exists) @method('PUT') @endif

    <div class="card shadow-sm">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h4 class="mb-0"><i class="fas fa-user-lock mr-2"></i> {{ $role->exists ? 'Edit Role' : 'Add Role' }}</h4>
            <a href="{{ route('admin.roles.index') }}" class="btn btn-light btn-sm"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Back</a>
        </div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger py-2">Please fix the highlighted fields.</div>
            @endif
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="display_name" class="font-weight-bold">Role name <span class="text-danger">*</span></label>
                    <input type="text" id="display_name" name="display_name" maxlength="100" required
                           value="{{ old('display_name', $role->display_name) }}" placeholder="e.g. Support Agent"
                           class="form-control @error('display_name') is-invalid @enderror">
                    @error('display_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-3">
                    <label for="name" class="font-weight-bold">Key <small class="text-muted font-weight-normal">(optional)</small></label>
                    <input type="text" id="name" name="name" maxlength="50" value="{{ old('name', $role->name) }}" placeholder="support_agent"
                           class="form-control @error('name') is-invalid @enderror" aria-describedby="nameHelp">
                    <small id="nameHelp" class="form-text text-muted">Saved on each user. Left blank, it's made from the role name.</small>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-5">
                    {{-- id is not "description": layouts.admin turns any #description into a CKEditor --}}
                    <label for="role-description" class="font-weight-bold">Description <small class="text-muted font-weight-normal">(optional)</small></label>
                    <input type="text" id="role-description" name="description" maxlength="255" value="{{ old('description', $role->description) }}"
                           placeholder="What this role is for" class="form-control">
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
            <h5 class="mb-0"><i class="fas fa-key mr-2"></i> Menu access</h5>
            <div class="d-flex align-items-center flex-wrap" style="gap:.5rem;">
                <span class="small text-muted"><span id="permCount">0</span> of {{ $groups->flatten()->count() }} pages allowed</span>
                <button type="button" class="btn btn-light btn-sm" id="permAll">Allow all</button>
                <button type="button" class="btn btn-light btn-sm" id="permNone">Clear all</button>
            </div>
        </div>
        <div class="card-body">
            <p class="text-muted small mb-3">Tick a menu to allow all of its pages, or open it to choose single pages. The menu shows in the sidebar when its list page is allowed.</p>
            <div class="row">
                @foreach ($groups as $menu => $perms)
                    @php $slug = \Illuminate\Support\Str::slug($menu); @endphp
                    <div class="col-lg-6 mb-3">
                        <div class="perm-group border rounded">
                            <div class="d-flex align-items-center justify-content-between px-3 py-2 perm-group-head">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input js-perm-group" id="grp-{{ $slug }}" data-group="{{ $slug }}">
                                    <label class="custom-control-label font-weight-bold" for="grp-{{ $slug }}">{{ $menu }}</label>
                                </div>
                                <button type="button" class="btn btn-link btn-sm p-0 js-perm-toggle" data-target="#perms-{{ $slug }}" aria-expanded="false"
                                        aria-controls="perms-{{ $slug }}">
                                    <span class="js-perm-group-count" data-group="{{ $slug }}">0</span>/{{ $perms->count() }} pages
                                    <i class="fas fa-chevron-down ml-1" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div id="perms-{{ $slug }}" class="px-3 pb-2 perm-list" hidden>
                                @foreach ($perms as $perm)
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input js-perm" id="perm-{{ $perm->id }}" name="permissions[]"
                                               value="{{ $perm->id }}" data-group="{{ $slug }}" {{ in_array($perm->id, $checkedIds, true) ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="perm-{{ $perm->id }}">
                                            {{ $perm->label }} <small class="text-muted">{{ $perm->route_name }}</small>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end" style="gap:.5rem;">
            <a href="{{ route('admin.roles.index') }}" class="btn btn-light">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1" aria-hidden="true"></i> Save Role</button>
        </div>
    </div>
</form>
@endsection

@push('styles')
<style>
    .perm-group-head { background: #f7f9fc; border-bottom: 1px solid #eef1f4; }
    .perm-list { padding-top: .5rem; }
    .perm-list .custom-control { margin-bottom: .2rem; }
    .perm-list small { font-size: 12px; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var perms = [].slice.call(document.querySelectorAll('.js-perm'));
    function refresh() {
        var total = 0;
        document.querySelectorAll('.js-perm-group').forEach(function (g) {
            var items = perms.filter(function (p) { return p.dataset.group === g.dataset.group; });
            var on = items.filter(function (p) { return p.checked; }).length;
            total += on;
            g.checked = on === items.length && on > 0;
            g.indeterminate = on > 0 && on < items.length;
            document.querySelector('.js-perm-group-count[data-group="' + g.dataset.group + '"]').textContent = on;
        });
        document.getElementById('permCount').textContent = total;
    }
    document.querySelectorAll('.js-perm-group').forEach(function (g) {
        g.addEventListener('change', function () {
            perms.forEach(function (p) { if (p.dataset.group === g.dataset.group) p.checked = g.checked; });
            refresh();
        });
    });
    perms.forEach(function (p) { p.addEventListener('change', refresh); });
    document.querySelectorAll('.js-perm-toggle').forEach(function (b) {
        b.addEventListener('click', function () {
            var list = document.querySelector(b.dataset.target);
            list.hidden = !list.hidden;
            b.setAttribute('aria-expanded', String(!list.hidden));
        });
    });
    document.getElementById('permAll').addEventListener('click', function () { perms.forEach(function (p) { p.checked = true; }); refresh(); });
    document.getElementById('permNone').addEventListener('click', function () { perms.forEach(function (p) { p.checked = false; }); refresh(); });
    refresh();
})();
</script>
@endpush
