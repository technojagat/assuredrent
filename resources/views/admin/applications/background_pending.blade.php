{{-- add/update by tanmay das 01-07-26 --}}
{{-- add/update by tanmay das 07-07-26 --}}
@extends('layouts.admin')

@section('title', 'Background Check — Pending List')


@section('content')
<div class="card shadow-sm">
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
    <h4 class="mb-0">
      <i class="fas fa-user-shield mr-2"></i>
      Background Check
    </h4>

    {{-- add/update by tanmay das 07-07-26: hidden "tab" field keeps the currently open tab active after filtering --}}
    <form method="GET" action="{{ route('admin.background.pending.index') }}" class="form-inline ml-auto">
      <input type="hidden" name="tab" id="bc_filter_tab" value="{{ $activeTab }}">
      <input type="text" name="q" class="form-control mr-2" placeholder="Search property, tenant, landlord or application #" value="{{ request('q') }}">
      <button class="btn btn-primary btn-sm mr-2">Filter</button>
      <a href="{{ route('admin.background.pending.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
    </form>
  </div>

  <div class="card-body p-0">
    <ul class="nav nav-tabs px-3 pt-3" id="bcStatusTab" role="tablist">
      <li class="nav-item">
        <a class="nav-link {{ $activeTab === 'pending' ? 'active' : '' }}" id="bc-pending-tab" data-toggle="tab"
           href="#bcPendingPane" role="tab" aria-controls="bcPendingPane" aria-selected="{{ $activeTab === 'pending' ? 'true' : 'false' }}">
          Pending <span class="badge badge-warning ml-1">{{ $applications->total() }}</span>
        </a>
      </li>
      {{-- add/update by tanmay das 18-07-26 --}}
      <li class="nav-item">
        <a class="nav-link {{ $activeTab === 'checked' ? 'active' : '' }}" id="bc-checked-tab" data-toggle="tab"
           href="#bcCheckedPane" role="tab" aria-controls="bcCheckedPane" aria-selected="{{ $activeTab === 'checked' ? 'true' : 'false' }}">
          Background Check completed <span class="badge badge-success ml-1">{{ $checkedApplications->total() }}</span>
        </a>
      </li>
    </ul>

    <div class="tab-content" id="bcStatusTabContent">

      {{-- Pending tab --}}
      <div class="tab-pane fade {{ $activeTab === 'pending' ? 'show active' : '' }}" id="bcPendingPane" role="tabpanel" aria-labelledby="bc-pending-tab">
        <div class="table-responsive">
          <table class="table table-striped table-hover mb-0">
            <thead class="thead-dark">
              <tr>
                <th>#</th>
                <th>Application #</th>
                {{-- add/update by tanmay das 29-08-26 --}}
                <th>Property</th>
                <th>Tenant</th>
                <th>Landlord</th>
                <th>Payment Status</th>
                <th>Background Check Status</th>
                <th>Submitted</th>
                <th style="width: 120px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse($applications as $i => $app)
                @php
                  $payment = $paymentsByApplication->get($app->id);
                @endphp
                <tr data-app-id="{{ $app->id }}">
                  <td>{{ $applications->firstItem() + $i }}</td>
                  <td><span class="application-no">{{ $app->application_id }}</span></td>
                  {{-- add/update by tanmay das 29-08-26: linked to the property details page.
                       Guarded on $app->property so a row whose property row is gone still
                       renders the dash rather than a route() call on a null id. --}}
                  <td>
                    @if($app->property)
                      <a href="{{ route('admin.properties.show', $app->property->id) }}"
                         title="View property details"><span class="property-name">{{ $app->property->property_title }}</span></a>
                    @else
                      —
                    @endif
                  </td>
                  <td>{{ optional($app->tenant)->name ?? '—' }}</td>
                  <td>{{ optional($app->property?->user)->name ?? '—' }}</td>
                  <td>
                    @if(($payment->status ?? '') === 'succeeded')
                      <span class="badge badge-success">Paid</span>
                    @elseif(($payment->status ?? '') === 'failed')
                      <span class="badge badge-danger">Failed</span>
                    @elseif($payment)
                      <span class="badge badge-secondary">{{ ucfirst($payment->status) }}</span>
                    @else
                      <span class="badge badge-light">—</span>
                    @endif
                  </td>
                  <td>
                    <span class="badge badge-warning">{{ ucfirst($app->landlord_background_check_status ?: 'pending') }}</span>
                  </td>
                  <td>{{ optional($app->submitted_at)->format('d M Y') }}</td>
                  <td class="table-actions">
                    <a href="{{ route('admin.background.index', $app) }}" class="btn btn-sm btn-info btn-compact"
                       data-toggle="tooltip" data-placement="top" title="View Background Check Status">
                      <i class="fas fa-eye"></i>
                    </a>
                    {{-- add/update by tanmay das 29-07-26: dedicated invoice action button, replaces the earlier "Paid" badge link --}}
                    @if(($payment->status ?? '') === 'succeeded')
                      <a href="{{ route('admin.payments.invoice.show', $payment) }}" class="btn btn-sm btn-secondary btn-compact"
                         data-toggle="tooltip" data-placement="top" title="View Payment Invoice">
                        <i class="fas fa-file-invoice"></i>
                      </a>
                    @endif
                    <button type="button" class="btn btn-sm btn-success btn-compact"
                            data-toggle="modal" data-target="#markCheckedModal"
                            onclick="setMarkCheckedApplicationId({{ $app->id }})"
                            title="Mark as Checked">
                      <i class="fas fa-check"></i>
                    </button>
                  </td>
                </tr>
              @empty
                <tr><td colspan="9" class="text-center">No pending background checks.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="card-footer d-flex justify-content-center">
          {{ $applications->links('pagination::bootstrap-4') }}
        </div>
      </div>

      {{-- Checked tab --}}
      <div class="tab-pane fade {{ $activeTab === 'checked' ? 'show active' : '' }}" id="bcCheckedPane" role="tabpanel" aria-labelledby="bc-checked-tab">
        <div class="table-responsive">
          <table class="table table-striped table-hover mb-0">
            <thead class="thead-dark">
              <tr>
                <th>#</th>
                <th>Application #</th>
                {{-- add/update by tanmay das 29-08-26 --}}
                <th>Property</th>
                <th>Tenant</th>
                <th>Landlord</th>
                <th>Payment Status</th>
                <th>Background Check Status</th>
                <th>Checked On</th>
                {{-- add/update by tanmay das 29-07-26: widened for the new invoice action button --}}
                <th style="width: 90px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse($checkedApplications as $i => $app)
                @php
                  $payment = $paymentsByApplication->get($app->id);
                @endphp
                <tr data-app-id="{{ $app->id }}">
                  <td>{{ $checkedApplications->firstItem() + $i }}</td>
                  <td><span class="application-no">{{ $app->application_id }}</span></td>
                  {{-- add/update by tanmay das 29-08-26: linked to the property details page.
                       Guarded on $app->property so a row whose property row is gone still
                       renders the dash rather than a route() call on a null id. --}}
                  <td>
                    @if($app->property)
                      <a href="{{ route('admin.properties.show', $app->property->id) }}"
                         title="View property details"><span class="property-name">{{ $app->property->property_title }}</span></a>
                    @else
                      —
                    @endif
                  </td>
                  <td>{{ optional($app->tenant)->name ?? '—' }}</td>
                  <td>{{ optional($app->property?->user)->name ?? '—' }}</td>
                  <td>
                    @if(($payment->status ?? '') === 'succeeded')
                      <span class="badge badge-success">Paid</span>
                    @elseif(($payment->status ?? '') === 'failed')
                      <span class="badge badge-danger">Failed</span>
                    @elseif($payment)
                      <span class="badge badge-secondary">{{ ucfirst($payment->status) }}</span>
                    @else
                      <span class="badge badge-light">—</span>
                    @endif
                  </td>
                  <td>
                    <span class="badge badge-success">{{ ucfirst($app->landlord_background_check_status) }}</span>
                  </td>
                  <td>{{ optional($app->updated_at)->format('d M Y') }}</td>
                  <td class="table-actions">
                    {{-- add/update by tanmay das 07-07-26: opens the admin-only "Completed" summary page --}}
                    <a href="{{ route('admin.background.checked', $app) }}" class="btn btn-sm btn-info btn-compact"
                       data-toggle="tooltip" data-placement="top" title="View Background Check Status">
                      <i class="fas fa-eye"></i>
                    </a>
                    {{-- add/update by tanmay das 29-07-26: dedicated invoice action button, replaces the earlier "Paid" badge link --}}
                    @if(($payment->status ?? '') === 'succeeded')
                      <a href="{{ route('admin.payments.invoice.show', $payment) }}" class="btn btn-sm btn-secondary btn-compact"
                         data-toggle="tooltip" data-placement="top" title="View Payment Invoice">
                        <i class="fas fa-file-invoice"></i>
                      </a>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="9" class="text-center">No checked background checks yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="card-footer d-flex justify-content-center">
          {{ $checkedApplications->links('pagination::bootstrap-4') }}
        </div>
      </div>

    </div>
  </div>
</div>

{{-- add/update by tanmay das 29-08-26: modal + its JS moved to a shared partial so the
     background-check page can open the same dialog. --}}
@include('admin.applications.partials._mark_checked_modal')
@endsection

@push('scripts')
<script>
$(function () {
    $('[data-toggle="tooltip"]').tooltip();

    // add/update by tanmay das 07-07-26: keep the hidden "tab" field in sync so the
    // search filter re-opens whichever tab (Pending/Checked) the admin was on.
    $('#bcStatusTab a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        const tab = $(e.target).attr('id') === 'bc-checked-tab' ? 'checked' : 'pending';
        $('#bc_filter_tab').val(tab);
    });

});
</script>
@endpush
