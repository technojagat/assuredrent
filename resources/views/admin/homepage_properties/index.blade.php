@extends('layouts.admin')

@section('title', 'Homepage Properties')

{{-- add/update by tanmay das 01-11-26: pick the properties shown in the homepage "Latest Properties" section --}}
@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="mb-0"><i class="fas fa-star mr-2"></i> Homepage Properties</h4>
        <a href="{{ route('home') }}#properties" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
            <i class="fas fa-external-link-alt mr-1"></i> View Homepage
        </a>
    </div>
    <div class="card-body">
        <p class="text-muted mb-3">
            Tick the properties to show in the <strong>Latest Properties</strong> section of the homepage (up to {{ $max }}),
            and give each an order number: <strong>1</strong> is shown first. Properties without a number come after the numbered ones, newest first.
            Only approved properties that are not rented out are listed; a property drops off the homepage by itself once it is rented.
        </p>

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($properties->isEmpty())
            <div class="text-center text-muted py-4">No approved, available properties right now.</div>
        @else
        <form method="POST" action="{{ route('admin.homepage-properties.update') }}" id="homepagePropsForm">
            @csrf
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span id="homeSelCount" class="badge badge-info" aria-live="polite">{{ $shownCount }} of {{ $max }} selected</span>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save</button>
            </div>

            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead class="thead-dark">
                        <tr>
                            <th>Sl. No.</th>
                            <th class="text-center">Show on Homepage</th>
                            <th style="width:130px">Order No.</th>
                            <th>Cover Image</th>
                            <th>Property</th>
                            <th>Landlord</th>
                            <th>City</th>
                            <th>Rent</th>
                            <th>Listed On</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($properties as $property)
                        @php
                            $checked = old() ? in_array($property->id, array_map('intval', (array) old('show', [])), true) : $property->show_on_home;
                            $orderVal = old('order.' . $property->id, $property->home_display_order);
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="text-center">
                                <div class="custom-control custom-checkbox d-inline-block">
                                    <input type="checkbox" class="custom-control-input js-home-show" id="homeShow{{ $property->id }}"
                                           name="show[]" value="{{ $property->id }}" {{ $checked ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="homeShow{{ $property->id }}">
                                        <span class="sr-only">Show {{ $property->property_title }} on the homepage</span>
                                    </label>
                                </div>
                            </td>
                            <td>
                                <input type="number" min="1" max="999" step="1" class="form-control form-control-sm @error('order.' . $property->id) is-invalid @enderror"
                                       name="order[{{ $property->id }}]" value="{{ $orderVal }}"
                                       aria-label="Order number for {{ $property->property_title }}" placeholder="—">
                            </td>
                            <td>@include('partials.property-cover-thumb')</td>
                            <td>
                                <a href="{{ route('admin.properties.show', $property->id) }}"><span class="property-name">{{ $property->property_title }}</span></a>
                                @if($property->property_identifier)
                                    <br><span class="badge badge-dark"><i class="fas fa-hashtag"></i> {{ $property->property_identifier }}</span>
                                @endif
                            </td>
                            <td>
                                {{ $property->user->name ?? '-' }}
                                @if(!empty($property->user->landlord_id))
                                    <br><small class="text-muted">{{ $property->user->landlord_id }}</small>
                                @endif
                            </td>
                            <td>{{ $property->property_city ?: '-' }}</td>
                            <td>${{ number_format((float) $property->property_price) }}</td>
                            <td>{{ optional($property->created_at)->format('d M Y') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="text-right mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save</button>
            </div>
        </form>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var MAX = {{ (int) $max }};
    var boxes = document.querySelectorAll('.js-home-show');
    var badge = document.getElementById('homeSelCount');
    if (!boxes.length) return;

    // Once MAX are ticked, the rest are disabled so a 7th can't be picked.
    function sync() {
        var n = 0;
        boxes.forEach(function (b) { if (b.checked) n++; });
        boxes.forEach(function (b) { b.disabled = !b.checked && n >= MAX; });
        badge.textContent = n + ' of ' + MAX + ' selected';
        badge.className = 'badge ' + (n >= MAX ? 'badge-warning' : 'badge-info');
    }
    boxes.forEach(function (b) { b.addEventListener('change', sync); });
    sync();
})();
</script>
@endpush
