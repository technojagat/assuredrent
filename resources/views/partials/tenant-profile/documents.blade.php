{{-- Shared tenant-profile Documents table (add/update by tanmay das 28-09-26).
     Used by tenant/application/show and landlord/applications/show. Expects $documents
     (TenantDocument collection, may be null). --}}
@php
    $grouped = isset($documents) ? $documents->groupBy('category') : collect();
@endphp
@if(($grouped->count() ?? 0) > 0)
  <div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
      <thead>
        <tr>
          <th scope="col">Sl. No.</th>
          {{-- add/update by tanmay das 01-09-26: Category column commented out --}}
          {{-- <th scope="col">Category</th> --}}
          <th scope="col">Document</th>
          <th scope="col">Status</th>
          <th scope="col">Last Updated</th>
          <th scope="col">File</th>
        </tr>
      </thead>
      <tbody>
        @php $rowNo = 0; @endphp
        @foreach($grouped as $cat => $rows)
          @foreach($rows->sortBy('slot') as $d)
            @php
              $rowNo++;
              $docName  = $d->doc_name ?? null;
              $filePath = $d->file_path ?? null;
              $fileUrl  = $filePath ? asset('public/'.$filePath) : null;
              $updated  = optional($d->uploaded_at)->format('d M Y') ?: '—';
              $slotLabel = \App\Models\TenantDocument::labelFor($cat, $d->slot);
            @endphp
            <tr>
              <td>{{ $rowNo }}</td>
              {{-- add/update by tanmay das 01-09-26: Category column commented out --}}
              {{-- <td>{{ $catLabel($cat) }}</td> --}}
              <td class="font-weight-bold">
                @if(!empty($slotLabel))
                  {{ $slotLabel }}
                  {{-- the ID proofs store the tenant's chosen ID type in doc_name; it is
                       only shown here, so keep it beside the label rather than losing it --}}
                  @if(!empty($docName) && $docName !== $slotLabel)
                    <div class="small text-muted font-weight-normal">{{ $docName }}</div>
                  @endif
                @elseif(!empty($docName))
                  {{ $docName }}
                @else
                  <span class="text-muted font-weight-normal">Document {{ $d->slot }}</span>
                @endif
              </td>
              <td>
                @if($fileUrl)
                  <span class="badge badge-success">Uploaded</span>
                @else
                  <span class="badge badge-light">Not uploaded</span>
                @endif
              </td>
              <td>{{ $updated }}</td>
              <td>
                @if($fileUrl && $d->file_exists)
                  {{-- add/update by tanmay das 24-10-26: eye button + in-page viewer, like the other document View buttons --}}
                  <a href="{{ $fileUrl }}" target="_blank" rel="noopener"
                     data-doc-preview="{{ $fileUrl }}" data-doc-download="{{ $fileUrl }}"
                     data-doc-title="{{ $slotLabel ?: ($docName ?: 'Document') }}"
                     class="btn btn-sm btn-outline-info" aria-label="View {{ $slotLabel ?: ($docName ?: 'document') }}">
                    <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                  </a>
                @elseif($fileUrl)
                  <span class="text-muted small">File not available</span>
                @else
                  <span class="text-muted">—</span>
                @endif
              </td>
            </tr>
          @endforeach
        @endforeach
      </tbody>
    </table>
  </div>
@else
  <p class="text-muted mb-0">No documents uploaded yet.</p>
@endif
