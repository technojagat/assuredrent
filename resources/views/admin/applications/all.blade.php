{{-- add/update by tanmay das 19-10-26: sidebar "All Applications" -- one row per property that has applications, like the
     landlord dashboard's "Applications Received". The Applicants button opens that property's applicant cards
     (admin.properties.applicants). The search and dates decide which applications count. --}}
@extends('layouts.admin')

@section('title', 'Property Applications')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center">
        <h4 class="mb-0"><i class="fas fa-file-signature mr-2"></i> Property Applications</h4>
    </div>

    <div class="card-body">
        {{-- Search + application date --}}
        <form method="GET" action="{{ route('admin.applications.all') }}" class="mb-3" role="search">
            @if ($tab !== 'all')<input type="hidden" name="tab" value="{{ $tab }}">@endif
            <div class="form-row align-items-end">
                <div class="form-group col-lg-5 col-md-12">
                    <label for="appSearch" class="small font-weight-bold mb-1">Search</label>
                    <input type="search" id="appSearch" name="q" value="{{ $q }}" maxlength="100" class="form-control"
                           placeholder="Application no., property name / ID, tenant or landlord">
                </div>
                <div class="form-group col-lg-2 col-md-4 col-6">
                    <label for="appFrom" class="small font-weight-bold mb-1">Applied from</label>
                    <input type="date" id="appFrom" name="from" value="{{ $from }}" class="form-control">
                </div>
                <div class="form-group col-lg-2 col-md-4 col-6">
                    <label for="appTo" class="small font-weight-bold mb-1">Applied to</label>
                    <input type="date" id="appTo" name="to" value="{{ $to }}" class="form-control">
                </div>
                <div class="form-group col-lg-3 col-md-4 d-flex" style="gap:.5rem;">
                    <button class="btn btn-primary flex-fill"><i class="fas fa-search mr-1" aria-hidden="true"></i> Search</button>
                    @if ($filtered)
                        <a href="{{ route('admin.applications.all', $tab !== 'all' ? ['tab' => $tab] : []) }}" class="btn btn-light flex-fill">Clear</a>
                    @endif
                </div>
            </div>
            @if ($errors->has('from') || $errors->has('to'))
                <div class="text-danger small">{{ $errors->first('from') ?: $errors->first('to') }}</div>
            @endif
        </form>

        @php
            $keep = array_filter(['q' => $q, 'from' => $from, 'to' => $to], fn ($v) => $v !== null && $v !== '');
            $propTabs = [
                'all'       => ['All',        'fas fa-list',  'secondary'],
                'available' => ['Available',  'fas fa-home',  'success'],
                'rented'    => ['Rented Out', 'fas fa-key',   'dark'],
            ];
        @endphp
        <ul class="nav nav-tabs mb-3">
            @foreach ($propTabs as $key => [$label, $icon, $color])
                <li class="nav-item">
                    <a class="nav-link {{ $tab === $key ? 'active' : '' }}"
                       href="{{ route('admin.applications.all', $key === 'all' ? $keep : $keep + ['tab' => $key]) }}"
                       @if ($tab === $key) aria-current="page" @endif>
                        <i class="{{ $icon }} mr-1" aria-hidden="true"></i> {{ $label }}
                        <span class="badge badge-pill badge-{{ $color }} ml-1">{{ $counts[$key] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Property</th>
                        <th>Cover Image</th>
                        <th>Landlord</th>
                        <th>Property Rental Status</th>
                        <th>Last Applied</th>
                        <th class="text-center">Applicants</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($properties as $property)
                        <tr>
                            <td>
                                <a href="{{ route('admin.properties.show', $property) }}" class="property-name">{{ $property->property_title }}</a>
                                @if ($property->property_identifier)
                                    <br><span class="badge badge-dark"><i class="fas fa-hashtag" aria-hidden="true"></i> {{ $property->property_identifier }}</span>
                                @endif
                            </td>
                            <td>@include('partials.property-cover-thumb', ['property' => $property])</td>
                            <td>{{ optional($property->user)->name ?? '—' }}
                                @if (optional($property->user)->landlord_id)<small class="text-muted d-block">{{ $property->user->landlord_id }}</small>@endif</td>
                            <td>
                                @if ($property->is_rented)
                                    <span class="badge badge-dark">Rented Out</span>
                                @else
                                    <span class="badge badge-success">Available</span>
                                @endif
                            </td>
                            <td class="text-nowrap">{{ $property->last_applied_at ? \Illuminate\Support\Carbon::parse($property->last_applied_at)->format('d M Y') : '—' }}</td>
                            <td class="text-center">
                                <a href="{{ route('admin.properties.applicants', $property) }}" class="btn btn-outline-primary btn-sm px-4"
                                   title="View applicants" aria-label="View the {{ $property->apps_count }} applicant(s) for {{ $property->property_title }}">
                                    <strong>{{ $property->apps_count }}</strong> <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i>
                                </a>
                                @if ($filtered)<small class="text-muted d-block">matching</small>@endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                No {{ ['all' => '', 'available' => 'available ', 'rented' => 'rented-out '][$tab] }}properties with applications{{ $filtered ? ' match these filters' : '' }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($properties->hasPages())
        <div class="card-footer d-flex justify-content-center">
            {{ $properties->onEachSide(1)->links('pagination::bootstrap-4') }}
        </div>
    @endif
</div>
@endsection
