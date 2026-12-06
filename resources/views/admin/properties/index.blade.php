@extends('layouts.admin')

@section('title', 'Manage Properties')

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="mb-0"><i class="fas fa-home mr-2"></i> All Properties</h4>

        <form method="GET" class="form-inline ml-auto">
            <input type="text" name="landlord" class="form-control mr-2" placeholder="Search landlord" value="{{ request('landlord') }}">

            <select name="province" id="provinceFilter" class="form-control mr-2">
                <option value="">All Provinces</option>
                @foreach ($provinces as $province)
                    <option value="{{ $province }}" {{ request('province') == $province ? 'selected' : '' }}>{{ $province }}</option>
                @endforeach
            </select>

            <select name="city" id="cityFilter" class="form-control mr-2">
                <option value="">All Cities</option>
                @foreach ($cities as $city)
                    <option value="{{ $city }}" {{ request('city') == $city ? 'selected' : '' }}>{{ $city }}</option>
                @endforeach
            </select>

            {{-- add/update by tanmay das 29-08-26: the status dropdown was replaced by the
                 status tabs below; the tab keeps working alongside the other filters because
                 it is carried through this form as a hidden field. --}}
            <input type="hidden" name="status" value="{{ $activeStatus }}">

            <button class="btn btn-primary btn-sm mr-2">Filter</button>

            <a href="{{ route('admin.properties.index') }}" class="btn btn-sm btn-outline-secondary">
                Clear
            </a>
        </form>
    </div>

    {{-- add/update by tanmay das 29-08-26: status tabs. Server-side links (not Bootstrap
         tab panes) because the list is paginated -- each tab reloads with its own filter,
         carrying the landlord/province/city filters and dropping ?page so a deep page on
         one status can't land past the end of another. --}}
    @php
        // One tab per status; Pending is the default. There is deliberately no "All" tab --
        // ?status=all still works for a bookmarked URL, it just isn't offered here.
        $statusTabs = [
            'pending'    => ['label' => 'Pending',    'badge' => 'warning'],
            'approved'   => ['label' => 'Approved',   'badge' => 'success'],
            'rejected'   => ['label' => 'Rejected',   'badge' => 'danger'],
            'rented-out' => ['label' => 'Rented-out', 'badge' => 'info'],
        ];
        $tabQuery = request()->except(['status', 'page']);
    @endphp

    <ul class="nav nav-tabs px-3 pt-3" id="propertyStatusTabs" role="tablist">
        @foreach ($statusTabs as $value => $tab)
            @php
                $isActive = $activeStatus === $value;
                $count    = $statusCounts[$value] ?? 0;
            @endphp
            <li class="nav-item">
                <a class="nav-link {{ $isActive ? 'active' : '' }}"
                   href="{{ route('admin.properties.index', $tabQuery + ['status' => $value]) }}">
                    {{ $tab['label'] }}
                    <span class="badge badge-{{ $tab['badge'] }} ml-1">{{ $count }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    {{-- add/update by tanmay das 01-11-26 --}}
    <div class="px-3 pt-3 small">
        <i class="fas fa-star text-warning mr-1"></i>
        Shown on homepage: <span id="homepageShownCount" class="badge badge-{{ $homepageShownCount >= $homepageMax ? 'warning' : 'info' }}">{{ $homepageShownCount }} of {{ $homepageMax }}</span>
        <span class="text-muted ml-1">Turn on the Homepage switch for an approved property; its order number (1 first) decides its position.</span>
    </div>
    <style>
        .homepage-ctrl { display: flex; flex-direction: row; align-items: center; }
        .homepage-ctrl .js-home-order { width: 74px; }
    </style>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0">
                <thead class="thead-dark">
                    <tr>
                        <th>#</th>
                        <th>Name (ID)</th>
                        <th>Cover Image</th> {{-- add/update by tanmay das 07-10-26 --}}
                        <th>Status</th>
                        <th>Homepage</th> {{-- add/update by tanmay das 01-11-26 --}}
                        <th>Applications</th>
                        <th>Landlord</th>
                        <th>Email Id</th>
                        <th>Phone No.</th>
                        <th>City</th>
                        <th>Rent</th>
                        <th>Agreement</th>
                        <th>Registered/Created On</th>
                        <th width="250">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($properties as $index => $property)
                        <tr>
                            <td>{{ $properties->firstItem() + $index }}</td>
                            <td>
                                <span class="property-name">{{ $property->property_title }}</span>
                                @if($property->property_identifier)
                                    <br/>
                                    <span class="badge badge-dark mr-2" style="font-size: 0.7rem;">
                                        {{ $property->property_identifier }}
                                    </span>
                                @endif
                            </td>
                            <td>@include('partials.property-cover-thumb')</td> {{-- add/update by tanmay das 07-10-26 --}}
                            <td>
                                @php
                                    // add/update by tanmay das 29-08-26: 'rented-out' used to fall through to
                                    // the 'warning' branch, so it looked identical to 'pending'.
                                    $statusBadge = [
                                        'approved'   => 'success',
                                        'rejected'   => 'danger',
                                        'rented-out' => 'info',
                                    ][$property->property_status] ?? 'warning';
                                @endphp
                                <span class="badge badge-{{ $statusBadge }}">
                                    {{ ucfirst($property->property_status) }}
                                </span>
                            </td>
                            {{-- add/update by tanmay das 01-11-26: show on the public homepage + order number (approved, not rented only) --}}
                            <td class="homepage-cell">
                                @if(in_array($property->id, $homepageEligibleIds, true))
                                    <div class="homepage-ctrl" data-url="{{ route('admin.properties.homepage', $property->id) }}">
                                        <div class="custom-control custom-switch mr-2">
                                            <input type="checkbox" class="custom-control-input js-home-toggle" id="homeToggle{{ $property->id }}" {{ $property->show_on_home ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="homeToggle{{ $property->id }}">
                                                <span class="sr-only">Show {{ $property->property_title }} on the homepage</span>
                                            </label>
                                        </div>
                                        <input type="number" min="1" max="999" step="1" class="form-control form-control-sm js-home-order"
                                               value="{{ $property->home_display_order }}" placeholder="Order"
                                               title="Order number on the homepage (1 shows first)"
                                               aria-label="Homepage order number for {{ $property->property_title }}">
                                    </div>
                                @else
                                    <span class="text-muted" title="Only approved properties that are not rented out can be shown on the homepage">&mdash;</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.properties.applications.index', $property->id) }}"
                                   class="btn btn-sm btn-warning py-1 px-2"
                                   data-toggle="tooltip" data-placement="top" title="View Applications">
                                    <i class="fas fa-users"></i>
                                    @if(isset($property->applications_count))
                                        <span class="badge badge-light">{{ $property->applications_count }}</span>
                                    @endif
                                </a>
                            </td>
                            <td>{{ $property->user->name ?? '-' }}</td>
                            <td>{{ $property->user->email ?? '-' }}</td>
                            <td>{{ $property->user->mobile ?? '-' }}</td>
                            <td>{{ $property->property_city ?: '-' }}</td>
                            <td>${{ number_format($property->property_price) }}</td>
                            <td>
                                @if($property->agreement_file_exists)
                                    <a href="{{ $property->agreement_url }}" target="_blank" class="btn btn-sm btn-info">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                @else
                                    <span class="badge badge-danger">Missing</span>
                                @endif
                            </td>
                            <td>{{ $property->created_at->format('d M Y') }} {{ $property->created_at->format('h:i A') }}</td>
                            <td class="table-actions">
                                <a href="{{ route('admin.properties.show', $property->id) }}"
                                   class="btn btn-sm btn-info"
                                   data-toggle="tooltip" data-placement="top" title="View Property">
                                    <i class="fas fa-eye"></i>
                                </a>


                                @if($property->property_status == 'rejected' || $property->property_status == 'pending')
                                    <button class="btn btn-sm btn-success change-status" 
                                            data-id="{{ $property->id }}" 
                                            data-status="approved"
                                            data-toggle="tooltip" data-placement="top" title="Approve Property">
                                        <i class="fas fa-check"></i>
                                    </button>
                                @endif

                                @if($property->property_status == 'approved'  || $property->property_status == 'pending')
                                    {{-- add/update by tanmay das 29-08-26: this button already needs
                                         data-toggle="modal", and Bootstrap 4 matches that attribute
                                         exactly -- it can't also be data-toggle="tooltip". The tooltip
                                         is initialised by class below instead, so it looks the same as
                                         the View/Approve/Delete ones next to it. --}}
                                    <button class="btn btn-sm btn-danger reject-property"
                                            data-toggle="modal"
                                            data-target="#rejectModal"
                                            data-placement="top"
                                            title="Reject Property"
                                            onclick="setRejectPropertyId({{ $property->id }})">
                                        <i class="fas fa-times-circle"></i>
                                    </button>
                                @endif

                                @if($property->applications_count < 1)
                                    <button class="btn btn-sm btn-outline-danger delete-property"
                                            data-id="{{ $property->id }}"
                                            data-toggle="tooltip" data-placement="top" title="Delete Property">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="14" class="text-center">No properties found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card-footer">
        <div class="d-flex justify-content-center">
            {{ $properties->appends(request()->query())->links('pagination::bootstrap-4') }}
        </div>
    </div>
</div>

@include('admin.properties.partials.reject_modal')

@endsection

@push('scripts')
<script>
function setRejectPropertyId(id) {
    $('#reject_property_id').val(id);
    // add/update by tanmay das 29-08-26: without this the tooltip stays pinned over the
    // modal backdrop, because the button never gets a mouseleave once the modal covers it.
    $('.reject-property').tooltip('hide');
}
</script>
@include('admin.properties.partials._ajax-script')

{{-- add/update by tanmay das 01-11-26: homepage switch + order number, saved straight away --}}
<script>
$(function () {
    var token = $('meta[name="csrf-token"]').attr('content');
    function save($ctrl, changedToggle) {
        var $toggle = $ctrl.find('.js-home-toggle'), $order = $ctrl.find('.js-home-order');
        var wasChecked = changedToggle ? !$toggle.prop('checked') : $toggle.prop('checked');
        var prevOrder = $order.data('saved');
        $ctrl.find('input').prop('disabled', true);
        $.ajax({
            url: $ctrl.data('url'), type: 'POST', dataType: 'json',
            data: { _token: token, _method: 'PATCH', show_on_home: $toggle.prop('checked') ? 1 : 0, order: $order.val() }
        }).done(function (r) {
            $order.data('saved', $order.val());
            $('#homepageShownCount').text(r.shownCount + ' of ' + r.max)
                .toggleClass('badge-warning', r.shownCount >= r.max).toggleClass('badge-info', r.shownCount < r.max);
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: r.message, showConfirmButton: false, timer: 1800 });
        }).fail(function (x) {
            var j = x.responseJSON || {}, msg = j.message || 'Could not save. Please try again.';
            if (j.errors) { msg = Object.values(j.errors)[0][0]; }
            $toggle.prop('checked', wasChecked);
            $order.val(prevOrder);
            Swal.fire({ icon: 'error', title: 'Not saved', text: msg });
        }).always(function () {
            $ctrl.find('input').prop('disabled', false);
        });
    }
    $('.homepage-ctrl .js-home-order').each(function () { $(this).data('saved', $(this).val()); });
    $(document).on('change', '.js-home-toggle', function () { save($(this).closest('.homepage-ctrl'), true); });
    $(document).on('change', '.js-home-order', function () {
        if (String($(this).val()) === String($(this).data('saved'))) return;
        save($(this).closest('.homepage-ctrl'), false);
    });
});
</script>

<script>
  $(function () {
    $('[data-toggle="tooltip"]').tooltip();
    // add/update by tanmay das 29-08-26: reject button carries data-toggle="modal", so it
    // is initialised by class -- its title/data-placement attributes work the same way.
    $('.reject-property').tooltip();
    
    // Dynamic city filter based on province selection
    $('#provinceFilter').change(function() {
        var province = $(this).val();
        var citySelect = $('#cityFilter');
        
        if (province) {
            $.ajax({
                url: '{{ route("admin.properties.index") }}',
                type: 'GET',
                data: { province: province, get_cities: true },
                success: function(response) {
                    // This will reload the page with the province filter
                    // The cities will be populated from the controller
                }
            });
        }
    });
});
</script>
@endpush