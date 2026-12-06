@extends('layouts.admin')
@section('title', 'Review KYC')

@section('content')
<div class="card">
    <div class="card-header">
        <h4>KYC Verification Details
            @if($kyc->status == 'pending_review')
               - <span class="badge badge-warning ml-2">Pending for approval</span>
            @elseif($kyc->status == 'approved')
                - <span class="badge badge-success ml-2">Approved</span>
            @elseif($kyc->status == 'rejected')
                - <span class="badge badge-danger ml-2">Rejected</span>
            @endif
        </h4>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h5>User Information</h5>
                <div class="alert alert-success">
                    KYC has been verified by DIDIT. <strong><a href="https://business.didit.me/" target="_blank" class="text-success">Check Details</a></strong>
                </div>
                <table class="table table-bordered">
                    <tr><th>Role</th><td>
                        <span class="badge {{ ($user->role ?? '') === 'landlord' ? 'badge-primary' : 'badge-info' }}">
                            {{ ucfirst($user->role ?? 'tenant') }}
                        </span>
                    </td></tr>
                    <tr><th>Name</th><td>{{ $user->display_name }}</td></tr>
                    <tr><th>Email</th><td>{{ $user->email }}</td></tr>
                    <tr><th>{{ ($user->role ?? '') === 'landlord' ? 'Landlord ID' : 'Tenant ID' }}</th><td>{{ ($user->role ?? '') === 'landlord' ? ($user->landlord_id ?? 'N/A') : ($user->tenant_id ?? 'N/A') }}</td></tr>
                    <tr><th>Date of Birth (from ID)</th><td>
                        @if($kyc->id_date_of_birth)
                            <strong>{{ $kyc->id_date_of_birth->format('d M Y') }}</strong>
                            @if($kyc->id_document_type)
                                <span class="small text-muted ml-1">({{ $kyc->id_document_type }})</span>
                            @endif
                        @else
                            <span class="text-muted">Not available</span>
                        @endif
                    </td></tr>
                    {{-- add/update by tanmay das 30-11-26: what the user entered at registration, to compare with the ID --}}
                    <tr><th>Date of Birth (entered at registration)</th><td>
                        @if($user->date_of_birth)
                            {{ $user->date_of_birth->format('d M Y') }}
                            @if($kyc->id_date_of_birth && $kyc->id_date_of_birth->toDateString() !== $user->date_of_birth->toDateString())
                                <span class="badge badge-danger ml-1">Differs from the ID</span>
                            @elseif($kyc->id_date_of_birth)
                                <span class="badge badge-success ml-1">Matches the ID</span>
                            @endif
                        @else
                            <span class="text-muted">Not provided</span>
                        @endif
                    </td></tr>
                    <tr><th>Status</th><td>
                        {{-- add/update by tanmay das 14-10-26: pending_review is shown as "Pending" --}}
                        <strong style="text-transform: capitalize;">
                            {{ str_replace('_', ' ', $kyc->status) }}
                        </strong>
                    </td></tr>
                    @if($kyc->status == 'rejected')
                    <tr>
                        <th>Reason for Rejection</th>
                        <td>
                            <span class="text-danger">{{ $kyc->rejection_reason }}</span>
                        </td>
                    </tr>
                    @endif
                </table>
            </div>
             <div class="col-md-6">
                <h5>Didit Verification Data</h5>
                <pre style="max-height: 400px; overflow: auto;">{{ json_encode($verificationData, JSON_PRETTY_PRINT) }}</pre>
            </div>
        </div>

        {{-- add/update by tanmay das 10-10-26: registered name vs the name Didit read off the ID --}}
        @php
            $nameMatchBadges = [
                'match' => ['badge-success', 'fa-check-circle', 'Name matches'],
                'partial' => ['badge-warning', 'fa-exclamation-circle', 'Partial match'],
                'mismatch' => ['badge-danger', 'fa-times-circle', 'Name does not match'],
                'unavailable' => ['badge-secondary', 'fa-question-circle', 'No name on ID'],
            ];
            [$nmClass, $nmIcon, $nmText] = $nameMatchBadges[$kyc->name_match_status] ?? ['badge-secondary', 'fa-clock', 'Not checked yet'];
            $nameFlagged = in_array($kyc->name_match_status, ['partial', 'mismatch'], true);
        @endphp
        <div class="card card-outline {{ $kyc->name_match_status === 'mismatch' ? 'card-danger' : ($kyc->name_match_status === 'partial' ? 'card-warning' : 'card-secondary') }} mt-4 mb-0" id="name-check">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h5 class="card-title mb-0">Name Check</h5>
                <span class="badge {{ $nmClass }} px-2 py-1"><i class="fas {{ $nmIcon }} mr-1" aria-hidden="true"></i>{{ $nmText }}</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered mb-2">
                        <tr><th style="width: 35%">Registered name</th><td>{{ $user->display_name ?: '—' }}</td></tr>
                        <tr>
                            <th>Name on ID (from Didit)</th>
                            <td>
                                {{ $kyc->id_full_name ?: '—' }}
                                @if($kyc->id_first_name || $kyc->id_last_name)
                                    <div class="small text-muted">First: {{ $kyc->id_first_name ?: '—' }} · Last: {{ $kyc->id_last_name ?: '—' }}</div>
                                @endif
                            </td>
                        </tr>
                        @if($kyc->name_match_reason)
                            <tr>
                                <th>Reason</th>
                                <td class="{{ $kyc->name_match_status === 'mismatch' ? 'text-danger' : '' }}">{{ $kyc->name_match_reason }}</td>
                            </tr>
                        @endif
                        <tr><th>Checked on</th><td>{{ $kyc->name_checked_at ? $kyc->name_checked_at->format('d M Y, h:i A') : 'Not checked yet' }}</td></tr>
                    </table>
                </div>
                <form action="{{ route('admin.kyc_reviews.recheck_name', $kyc) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fas fa-sync-alt mr-1" aria-hidden="true"></i>Check name again</button>
                </form>
                <small class="text-muted ml-2">This only flags a difference. You decide whether to approve.</small>
            </div>
        </div>

        @if($errors->any())
            <div class="alert alert-danger mt-3 mb-0">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        @if($kyc->status == 'pending' || $kyc->status == 'pending_review')
        <div class="mt-4">
            <button type="button" class="btn btn-success" data-toggle="modal" data-target="#approveModal">
                Approve
            </button>
            <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#rejectModal">
                Reject
            </button>
        </div>
        @endif
    </div>
</div>

<!-- Approve Modal -->
<div class="modal fade" id="approveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('admin.kyc_reviews.approve', $kyc) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5>Approve KYC</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to <strong class="text-success">approve</strong> this KYC verification?</p>

                {{-- add/update by tanmay das 10-10-26: name check result at the moment of approving --}}
                @if($nameFlagged)
                    <div class="alert {{ $kyc->name_match_status === 'mismatch' ? 'alert-danger' : 'alert-warning' }}">
                        <strong><i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i>{{ $nmText }}</strong>
                        <div class="mt-1">{{ $kyc->name_match_reason }}</div>
                    </div>
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="name_mismatch_ack" name="name_mismatch_ack" value="1" required>
                        <label class="custom-control-label" for="name_mismatch_ack">I have checked the ID and the name difference is acceptable.</label>
                    </div>
                @elseif($kyc->name_match_status === 'unavailable' || !$kyc->name_match_status)
                    <div class="alert alert-warning">
                        <i class="fas fa-question-circle mr-1" aria-hidden="true"></i> The name on the ID could not be compared automatically. Please check it on Didit before approving.
                    </div>
                @else
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle mr-1" aria-hidden="true"></i> The name on the ID matches the registered name.
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button class="btn btn-success" type="submit">Approve</button>
            </div>
        </form>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.kyc_reviews.reject', $kyc) }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header"><h5>Reject KYC</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                <div class="modal-body">
                    {{-- add/update by tanmay das 10-10-26: show the name check result when rejecting --}}
                    @if($nameFlagged)
                        <div class="alert {{ $kyc->name_match_status === 'mismatch' ? 'alert-danger' : 'alert-warning' }}">
                            <strong>{{ $nmText }}</strong>
                            <div class="mt-1">{{ $kyc->name_match_reason }}</div>
                            <button type="button" class="btn btn-sm btn-light mt-2" id="useNameReason"
                                data-reason="{{ 'The name on your ID (' . ($kyc->id_full_name ?: 'unknown') . ') does not match the name on your AssuredRent profile (' . $user->display_name . '). Please verify again with an ID in your registered name, or contact support to correct your profile name.' }}">
                                Use this as the reason
                            </button>
                        </div>
                    @endif
                    <label for="rejectReason">Reason <span class="text-danger">*</span></label>
                    <textarea name="reason" id="rejectReason" rows="3" class="form-control" required></textarea>
                    <div class="alert alert-warning mt-2">
                        <i class="fas fa-exclamation-triangle"></i> The {{ ($user->role ?? '') === 'landlord' ? 'landlord' : 'tenant' }} will receive this reason via email and will be able to retry.
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button class="btn btn-danger" type="submit">Reject</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

{{-- add/update by tanmay das 10-10-26 --}}
@push('scripts')
<script>
    $(function () {
        $('#useNameReason').on('click', function () {
            $('#rejectReason').val($(this).data('reason')).trigger('focus');
        });
        @if($errors->has('name_mismatch_ack'))
            $('#approveModal').modal('show');
        @endif
    });
</script>
@endpush
