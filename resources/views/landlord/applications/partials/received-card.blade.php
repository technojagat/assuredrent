{{-- add/update by tanmay das 06-11-26: the Applications Received card, shared by the Applications page and the dashboard.
     Expects the data from LandlordDashboardController::receivedData() and $formUrl, where search and Clear point. --}}
  <div class="row">
    <div class="col-12">
      <div class="card card-outline card-info">
        <div class="card-header d-flex align-items-center flex-wrap">
          <h3 class="card-title mb-0"><i class="fas fa-inbox mr-2"></i>Applications Received</h3>
          {{-- add/update by tanmay das 06-11-26: Total count removed from the header.
          <div class="card-tools ml-2">
            <span class="badge badge-info">Total: {{ $applicationsTotal }}</span>
          </div>
          --}}
          {{-- add/update by tanmay das 23-07-26 - search by application number --}}
          <form action="{{ $formUrl }}" method="GET" class="ml-auto my-1">
            <input type="hidden" name="app_tab" value="{{ $appTab }}" class="js-app-tab-input">
            <div class="input-group input-group-sm" style="width: 240px;">
              <input type="text"
                name="app_search"
                value="{{ $appSearch }}"
                class="form-control"
                placeholder="Search Application No."
                aria-label="Search by application number">
              <div class="input-group-append">
                <button class="btn btn-outline-secondary" type="submit" title="Search">
                  <i class="fas fa-search"></i>
                </button>
                @if($appSearch !== '')
                <a href="{{ $formUrl }}?app_tab={{ $appTab }}" class="btn btn-outline-secondary" title="Clear search">
                  <i class="fas fa-times"></i>
                </a>
                @endif
              </div>
            </div>
          </form>
        </div>
        <div class="card-body p-0">
          {{-- add/update by tanmay das 26-09-26: tabs by property rental status (was Pending / Approved) --}}
          @php
            $appTabs = [
                'available' => ['label' => 'Active', 'badge' => 'success', 'apps' => $availableApplications],
                'rented'    => ['label' => 'Finalized', 'badge' => 'dark',    'apps' => $rentedApplications],
            ];
          @endphp
          <ul class="nav nav-tabs px-2 pt-2" role="tablist">
            @foreach($appTabs as $tabKey => $tabDef)
            <li class="nav-item">
              <a class="nav-link {{ $appTab === $tabKey ? 'active' : '' }} js-app-tab" id="apps-{{ $tabKey }}-tab"
                data-toggle="tab" href="#apps-{{ $tabKey }}" role="tab" data-tab="{{ $tabKey }}"
                aria-controls="apps-{{ $tabKey }}" aria-selected="{{ $appTab === $tabKey ? 'true' : 'false' }}">
                {{ $tabDef['label'] }}
                <span class="badge badge-{{ $tabDef['badge'] }} ml-1">{{ $tabDef['apps']->total() }}</span>
              </a>
            </li>
            @endforeach
          </ul>

          <div class="tab-content">
            @foreach($appTabs as $tabKey => $tabDef)
            @php $tabApps = $tabDef['apps']; @endphp
            <div class="tab-pane fade {{ $appTab === $tabKey ? 'show active' : '' }}" id="apps-{{ $tabKey }}" role="tabpanel" aria-labelledby="apps-{{ $tabKey }}-tab">
              @if($tabApps->isEmpty())
              <div class="p-3 text-muted">
                @if($appSearch !== '')
                  No {{ strtolower($tabDef['label']) }} property has an application matching "{{ $appSearch }}".
                @else
                  No {{ strtolower($tabDef['label']) }} properties with applications.
                @endif
              </div>
              @else
              <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                  <thead>
                    <tr>
                      <th class="text-center" style="width:70px">Sl. No.</th> {{-- add/update by tanmay das 06-11-26 --}}
                      <th>Property</th>
                      <th>Cover Image</th> {{-- add/update by tanmay das 07-10-26 --}}
                      {{-- add/update by tanmay das 26-09-26: rows are grouped by property; the application
                           numbers are listed on the applicants page instead --}}
                      <th>Property Rental Status</th>
                      {{-- add/update by tanmay das 05-11-26: who the rented property was finalized with --}}
                      @if($tabKey === 'rented')
                      <th>Finalized Tenant</th>
                      @endif
                      <th class="text-center">Applicants</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach($tabApps as $row)
                    @include('landlord.applications.partials.property-row', ['showFinalized' => $tabKey === 'rented', 'finalized' => $finalizedTenants->get($row->property_id), 'slNo' => $tabApps->firstItem() + $loop->index])
                    @endforeach
                  </tbody>
                </table>
              </div>
              @if($tabApps->hasPages())
              <div class="card-footer">
                {{ $tabApps->onEachSide(1)->links('pagination::bootstrap-4') }}
              </div>
              @endif
              @endif
            </div>
            @endforeach
          </div>
        </div>
      </div>
    </div>
  </div>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    // add/update by tanmay das 26-09-26: keep the search box on the Applications tab being viewed
    $('.js-app-tab').on('shown.bs.tab', function () {
      $('.js-app-tab-input').val($(this).data('tab'));
    });
  });
</script>
