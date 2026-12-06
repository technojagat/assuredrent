{{-- Shared tenant-profile References table (add/update by tanmay das 28-09-26).
     Used by tenant/application/show and landlord/applications/show. Expects $references. --}}
@if($references->count())
  <div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
      <thead>
        <tr>
          <th>Sl. No.</th>
          <th>Name</th>
          <th>Relation</th>
          <th>Years</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Address</th>
          <th>File</th>
        </tr>
      </thead>
      <tbody>
        @foreach($references as $index => $ref)
          <tr>
            <td>{{ $index + 1 }}</td>
            <td class="font-weight-bold">{{ $ref->name }}</td>
            <td><span class="badge badge-light">{{ $ref->relation_name ?? '—' }}</span></td>
            <td>{{ $ref->years_known }}</td>
            <td>{{ $ref->email ?: '—' }}</td>
            <td>{{ $ref->phone ?: '—' }}</td>
            <td style="min-width:260px">
                @if($ref->house_no || $ref->street || $ref->city)
                    {{ $ref->house_no }} {{ $ref->street }},
                    {{ $ref->city }}, {{ $ref->province }}
                    {{ $ref->postal_code }} {{ $ref->country }}
                @else
                    {{ $ref->address ?: '—' }}
                @endif
            </td>
            <td>
              @if (\App\Support\StoredFile::exists($ref->reference_file))
                {{-- add/update by tanmay das 24-10-26: eye button + in-page viewer, like the other document View buttons --}}
                <a href="{{ asset('public/'.$ref->reference_file) }}" target="_blank" rel="noopener"
                   data-doc-preview="{{ asset('public/'.$ref->reference_file) }}" data-doc-download="{{ asset('public/'.$ref->reference_file) }}"
                   data-doc-title="Reference — {{ $ref->name }}"
                   class="btn btn-sm btn-outline-info" aria-label="View the reference file for {{ $ref->name }}">
                  <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                </a>
              @else
                <span class="text-muted">—</span>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@else
  <p class="text-muted mb-0">No references added yet.</p>
@endif
