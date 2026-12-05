{{-- add/update by tanmay das 01-08-26 --}}
<li class="list-group-item d-flex align-items-center" data-id="{{ $doc->id }}">
  <span class="mr-3 text-muted js-drag-handle" style="cursor:grab;"><i class="fas fa-grip-vertical"></i></span>

  <div class="flex-fill">
    {{ $doc->label }}
    @unless($doc->is_active)
      <span class="badge badge-secondary ml-2">Inactive</span>
    @endunless
    @if($doc->description)
      <div class="text-muted small">{{ \Illuminate\Support\Str::limit($doc->description, 140) }}</div>
    @endif
  </div>

  <div class="ml-3 d-flex align-items-center required-doc-actions">
    <a href="{{ route('admin.required-documents.edit', $doc) }}" class="btn btn-outline-secondary btn-sm">
      <i class="fas fa-edit"></i>
    </a>
    <button type="button" class="btn btn-outline-danger btn-sm delete-required-doc"
            data-url="{{ route('admin.required-documents.destroy', $doc) }}" title="Delete this item">
      <i class="fas fa-trash"></i>
    </button>
  </div>
</li>
