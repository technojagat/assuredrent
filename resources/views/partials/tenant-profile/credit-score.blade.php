{{--
    add/update by tanmay das 25-09-26: a tenant's Credit Score (wizard step 4), shared by tenant/application/show,
    admin/tenant_applications/show and landlord/applications/show. The page supplies the card / tab around it.

    Expects:
      $user     the tenant (User)
      $profile  their TenantProfile, or null before any step is saved
--}}
@php
    $creditReport = $user->tenantDocuments
        ->where('category', 'CREDIT_REPORT')
        ->sortByDesc('uploaded_at')
        ->first();
@endphp

<div class="row align-items-center">
<div class="col-md-5 col-lg-4 mb-3 mb-md-0">
    @include('partials.credit-score-gauge', [
        'score' => $profile?->credit_score,
        // the maximum it was saved against; the current setting when nothing is saved yet
        'max' => $profile?->credit_score_max ?: \App\Support\Settings::creditScoreMax(),
    ])
</div>
<div class="col-md-7 col-lg-8">
<div class="table-responsive">
    <table class="table table-kv mb-0">
        <tbody>
            <tr><th>Credit Score</th><td>
                @if($profile && $profile->credit_score !== null)
                    <strong>{{ $profile->credit_score }}</strong>
                    {{-- the maximum it was saved against, so a later change of the admin setting doesn't re-scale it --}}
                    @if($profile->credit_score_max)<span class="text-muted">/ {{ $profile->credit_score_max }}</span>@endif
                @else — @endif
            </td></tr>
            <tr><th>Checked With</th><td>{{ $profile?->credit_score_provider ?: '—' }}</td></tr>
            <tr><th>Credit Report</th><td>
                @if($creditReport)
                    @if(\App\Support\StoredFile::exists($creditReport->file_path))
                    <a href="{{ $creditReport->url ?? asset($creditReport->file_path) }}" target="_blank" rel="noopener">View Report</a>
                    @else
                    <span class="text-muted">File not available</span>
                    @endif
                    <span class="text-muted small ml-1">uploaded {{ optional($creditReport->uploaded_at)->format('d M Y') }}</span>
                @else — @endif
            </td></tr>
        </tbody>
    </table>
</div>
</div>
</div>
