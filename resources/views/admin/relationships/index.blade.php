@extends('layouts.admin')
@section('title', 'Reference Relations')

{{-- add/update by tanmay das 09-10-26: options for the "Relation" select on the tenant reference form --}}
@section('content')
<div class="row">
    <div class="col-lg-4 mb-3">
        <div class="card shadow-sm">
            <div class="card-header">
                <h4 class="mb-0"><i class="fas fa-plus-circle mr-2"></i> Add Relation</h4>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.relationships.store') }}">
                    @csrf
                    <div class="form-group">
                        <label for="rel_name">Name <span class="text-danger">*</span></label>
                        <input type="text" id="rel_name" name="name" maxlength="100" required
                               value="{{ old('name') }}"
                               class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Employer">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label for="rel_sort">Sort Order</label>
                        <input type="number" id="rel_sort" name="sort_order" min="0" max="9999"
                               value="{{ old('sort_order') }}"
                               class="form-control @error('sort_order') is-invalid @enderror" placeholder="Added at the end if blank">
                        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="custom-control custom-switch mb-3">
                        <input type="checkbox" class="custom-control-input" id="rel_active" name="is_active" value="1"
                               {{ old('_token') ? (old('is_active') ? 'checked' : '') : 'checked' }}>
                        <label class="custom-control-label" for="rel_active">Active (shown to tenants)</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-save mr-1"></i> Save
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header">
                <h4 class="mb-0"><i class="fas fa-user-friends mr-2"></i> Reference Relations</h4>
            </div>
            <div class="card-body">
                <p class="small mb-3">
                    These are the choices in the <strong>Relation</strong> dropdown when a tenant adds a reference.
                    Renaming a relation updates every reference that uses it. A relation already used by a reference
                    cannot be deleted &mdash; deactivate it to hide it from new references.
                </p>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Sl. No.</th>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Sort Order</th>
                                <th>Used By</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($relationships as $rel)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $rel->id }}</td>
                                    <td class="font-weight-bold">{{ $rel->name }}</td>
                                    <td>{{ $rel->sort_order }}</td>
                                    <td>{{ $rel->references_count }} {{ \Illuminate\Support\Str::plural('reference', $rel->references_count) }}</td>
                                    <td>
                                        <span class="badge badge-{{ $rel->is_active ? 'success' : 'secondary' }}">
                                            {{ $rel->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="text-nowrap">
                                        <a href="{{ route('admin.relationships.edit', $rel) }}"
                                           class="btn btn-sm btn-outline-secondary" title="Edit" aria-label="Edit {{ $rel->name }}">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        @if($rel->references_count === 0)
                                            <form method="POST" action="{{ route('admin.relationships.destroy', $rel) }}"
                                                  class="d-inline js-rel-delete" data-name="{{ $rel->name }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                                        title="Delete" aria-label="Delete {{ $rel->name }}">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span class="d-inline-block" tabindex="0" data-toggle="tooltip"
                                                  title="Used by references - deactivate it instead">
                                                <button type="button" class="btn btn-sm btn-outline-danger" disabled
                                                        style="pointer-events: none;" aria-label="Delete not allowed">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center">No relations yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.js-rel-delete').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            Swal.fire({
                title: 'Delete this relation?',
                text: '"' + form.dataset.name + '" will be removed from the reference form.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#d33'
            }).then(function (r) { if (r.isConfirmed) form.submit(); });
        });
    });
</script>
@endpush
