@extends('layouts.admin')
@section('title', 'Edit Relation')

{{-- add/update by tanmay das 09-10-26 --}}
@section('content')
<div class="row">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header d-flex align-items-center">
                <h4 class="mb-0"><i class="fas fa-edit mr-2"></i> Edit Relation</h4>
                <a href="{{ route('admin.relationships.index') }}" class="btn btn-secondary btn-sm ml-auto">
                    <i class="fas fa-arrow-left mr-1"></i> Back
                </a>
            </div>
            <div class="card-body">
                @if($relationship->references_count)
                    <div class="alert alert-info small">
                        Used by {{ $relationship->references_count }} {{ \Illuminate\Support\Str::plural('reference', $relationship->references_count) }}.
                        Renaming it changes the relation shown on all of them.
                    </div>
                @endif
                <form method="POST" action="{{ route('admin.relationships.update', $relationship) }}">
                    @csrf
                    @method('PUT')
                    <div class="form-group">
                        <label for="rel_name">Name <span class="text-danger">*</span></label>
                        <input type="text" id="rel_name" name="name" maxlength="100" required
                               value="{{ old('name', $relationship->name) }}"
                               class="form-control @error('name') is-invalid @enderror">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label for="rel_sort">Sort Order</label>
                        <input type="number" id="rel_sort" name="sort_order" min="0" max="9999"
                               value="{{ old('sort_order', $relationship->sort_order) }}"
                               class="form-control @error('sort_order') is-invalid @enderror">
                        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="custom-control custom-switch mb-3">
                        <input type="checkbox" class="custom-control-input" id="rel_active" name="is_active" value="1"
                               {{ old('_token') ? (old('is_active') ? 'checked' : '') : ($relationship->is_active ? 'checked' : '') }}>
                        <label class="custom-control-label" for="rel_active">Active (shown to tenants)</label>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i> Update
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
