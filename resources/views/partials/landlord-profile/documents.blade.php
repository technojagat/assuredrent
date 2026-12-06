{{-- add/update by tanmay das 30-11-26: Shared landlord-profile Documents table (used on landlord/profile/show and admin/landlord_profiles/show) --}}
@php
    $docsList = isset($documents) ? $documents->sortBy('slot') : collect();
@endphp

@if($docsList->isNotEmpty())
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">Sl. No.</th>
                    <th scope="col">Document</th>
                    <th scope="col">Status</th>
                    <th scope="col">Last Updated</th>
                    <th scope="col">File</th>
                </tr>
            </thead>
            <tbody>
                @foreach($docsList as $idx => $d)
                    @php
                        $docName   = $d->doc_name ?? null;
                        $fileUrl   = $d->url;
                        $updated   = optional($d->uploaded_at)->format('d M Y') ?: '—';
                        $slotLabel = \App\Models\LandlordDocument::labelFor($d->category, $d->slot);
                    @endphp
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td class="font-weight-bold">
                            {{ $slotLabel ?: ($docName ?: 'Document') }}
                            @if(!empty($docName) && $docName !== $slotLabel)
                                <div class="small text-muted font-weight-normal">{{ $docName }}</div>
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
                                <a href="{{ $fileUrl }}" target="_blank" rel="noopener"
                                   data-doc-preview="{{ $fileUrl }}" data-doc-download="{{ $fileUrl }}"
                                   data-doc-title="{{ $slotLabel ?: ($docName ?: 'Document') }}"
                                   class="btn btn-sm btn-outline-info"
                                   aria-label="View {{ $slotLabel ?: ($docName ?: 'document') }}">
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
            </tbody>
        </table>
    </div>
@else
    <p class="text-muted mb-0">No documents uploaded yet.</p>
@endif
