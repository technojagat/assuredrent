@extends('layouts.admin')

@section('title', 'View Property')

@section('content')

@php
  $status = $property->property_status ?? 'pending';
  $statusBadgeClass = match ($status) {
    'approved' => 'badge-success',
    'rejected' => 'badge-danger',
    default    => 'badge-warning',
  };
@endphp

{{-- Header --}}
<div class="card form-card shadow-sm mb-3">
  <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
    <div>
      <h4 class="mb-1"><i class="fas fa-home mr-1"></i> {{ $property->property_title }}
        @if($property->property_identifier)
          <span class="badge badge-dark mr-2" >
            <i class="fas fa-hashtag"></i>{{ $property->property_identifier }}</span>
        @endif
      </h4>
<!--       @if(!empty($property->property_address))
        <div class="text-muted small">{{ $property->property_address }}</div>
      @endif -->
    </div>
    <div class="d-flex justify-content-between">
      <span class="badge {{ $statusBadgeClass }}" style="font-size:.95rem;">
        Status: {{ ucfirst($status) }}
      </span>
    </div>
  </div>

  @if($status === 'rejected' && filled($property->reject_reason))
    <div class="alert alert-danger mb-0 mx-3">
      {{ $property->reject_reason }}
    </div>
  @endif
</div>

{{-- Tabs --}}
<ul class="nav nav-tabs mb-3" role="tablist">
  <li class="nav-item">
    <a class="nav-link active" id="details-tab" data-toggle="tab" href="#details" role="tab">
      <i class="fas fa-info-circle mr-1"></i> Details
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" id="images-tab" data-toggle="tab" href="#images" role="tab">
      <i class="fas fa-images mr-1"></i> Images
    </a>
  </li>
</ul>

<div class="tab-content">

  {{-- DETAILS TAB --}}
  <div class="tab-pane fade show active" id="details" role="tabpanel" aria-labelledby="details-tab">
    <div class="card shadow-sm mb-3">
      <div class="card-header" style="background-color: #18152e;">
        <span><i class="fas fa-list-ul mr-1"></i> Property Information </span>
      </div>
      <div class="card-body">
        <div class="row">
          {{-- LEFT COLUMN --}}
          <div class="col-md-6">
            <table class="table mb-0">

                <tr>
                  <th style="width:40%">Name of Property</th>
                  <td>{{ $property->property_title }}</td>
                </tr>
                @if($property->property_identifier)
                <tr>
                  <th>Property ID</th>
                  <td>{{ $property->property_identifier }}</td>
                </tr>
                @endif
                <tr>
                  <th>Property Type</th>
                  <td>{{ $property->property_type ?? 'N/A' }}</td>
                </tr>
                <tr>
                  <th>Monthly Rent</th>
                  <td>${{ number_format((float)($property->property_price ?? 0), 2) }}</td>
                </tr>
                <tr>
                  <th>Property Available From</th>
                  <td>{{ optional($property->available_from)->format('d M Y') ?? 'N/A' }}</td>
                </tr>
                <tr>
                  <th>Country</th>
                  <td>{{ $property->countryRelation->name ?? $property->property_country ?? 'N/A' }}</td>
                </tr>
                <tr>
                  <th>Province</th>
                  <td>{{ $property->provinceRelation->name ?? $property->property_state ?? 'N/A' }}</td>
                </tr>
                <tr>
                  <th>City</th>
                  <td>{{ $property->cityRelation->name ?? $property->property_city ?? 'N/A' }}</td>
                </tr>
                <tr>
                  <th>House Type</th>
                  <td>{{ $property->house_type ?? 'N/A' }}</td>
                </tr>
                <tr>
                  <th>House No. and Street Name</th>
                  <td>{{ $property->property_address ?? 'N/A' }}</td>
                </tr>
                <tr>
                  <th>Postal Code</th>
                  <td>{{ $property->property_pin ?? 'N/A' }}</td>
                </tr>
                
            </table>
          </div>

          {{-- RIGHT COLUMN --}}
          <div class="col-md-6">
            <table class="table mb-0">
              <tbody>
                <tr>
                  <th style="width:40%">Bedrooms</th>
                  <td>{{ $property->no_of_bedrooms ?? 'N/A' }}</td>
                </tr>
                <tr>
                  <th>Washrooms</th>
                  <td>{{ $property->no_of_washrooms ?? 'N/A' }}</td>
                </tr>
                <tr>
                  <th>Washing Machine</th>
                  <td>{{ filled($property->washing_machine) ? ucfirst($property->washing_machine) : 'N/A' }}</td>
                </tr>
                <tr>
                  <th>Parking</th>
                  <td>
                    @php
                      $parkingMap = [
                        'none'   => 'No Parking',
                        'one'    => '1 Parking',
                        'two'    => '2 Parking',
                        'street' => 'Street Parking',
                      ];
                    @endphp
                    {{ $parkingMap[$property->parking_type] ?? 'N/A' }}
                  </td>
                </tr>

                <tr>
                  <th>Pet Friendly</th>
                  <td>
                    @if(is_null($property->pet_friendly))
                      N/A
                    @else
                      {{ $property->pet_friendly ? 'Yes' : 'No' }}
                    @endif
                  </td>
                </tr>

                <tr>
                  <th>Smoking / Vaping</th>
                  <td>
                    {{ $property->smoking_vaping === 'allowed'
                        ? 'Allowed'
                        : ($property->smoking_vaping === 'not_allowed'
                            ? 'Not Allowed'
                            : 'N/A') }}
                  </td>
                </tr>

                <tr>
                  <th>Wi-Fi Included</th>
                  <td>
                    @if(is_null($property->wifi_included))
                      N/A
                    @else
                      {{ $property->wifi_included ? 'Yes' : 'No' }}
                    @endif
                  </td>
                </tr>

                <tr>
                  <th>Utilities</th>
                  <td>
                    @php
                      $utilitiesMap = [
                        'included'  => 'Included',
                        'one_third' => 'One-third on actual invoices',
                        'as_agreed' => 'As agreed in agreement',
                      ];
                    @endphp
                    {{ $utilitiesMap[$property->utilities_type] ?? 'N/A' }}
                  </td>
                </tr>

                <tr>
                  <th>Separate Entrance</th>
                  <td>
                    @php
                      $sep = $property->separate_entrance;
                      $sepText = (is_numeric($sep) || is_bool($sep))
                                  ? ((int)$sep === 1 ? 'Yes' : 'No')
                                  : (filled($sep) ? $sep : 'N/A');
                    @endphp
                    {{ $sepText }}
                  </td>
                </tr>
                
                <tr>
                  <th>Property Description</th>
                  <td>{!! nl2br(e($property->property_description ?? '')) ?: 'N/A' !!}</td>
                </tr>
                <tr>
                  <th>Created At</th>
                  <td>{{ $property->created_at->format('d M Y') }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>



    </div>

    {{-- Actions --}}
    <div class="mb-3">
      <a href="{{ route('landlord.properties.index') }}" class="btn btn-sm btn-light">
        <i class="fas fa-arrow-left mr-1"></i> Back to List
      </a>
    @if($property->property_status == 'pending')
      <a href="{{ route('landlord.properties.edit', $property->id) }}" class="btn btn-primary ml-2">
        <i class="fas fa-edit mr-1"></i> Edit Property
      </a>
      @endif
    </div>
  </div>

  {{-- IMAGES TAB --}}
  <div class="tab-pane fade" id="images" role="tabpanel" aria-labelledby="images-tab">
    <div class="card shadow-sm">
      <div class="card-header" style="background-color: #18152e;">
        <span><i class="fas fa-images mr-1"></i> Property Images</span>
      </div>
      <div class="card-body">
        @if($property->images && $property->images->count())
          <div class="d-flex flex-wrap">
            @foreach($property->images as $image)
              @php
                $desc = trim($image->description ?? '') !== '' ? $image->description : 'Property Image';
              @endphp
              <figure class="mr-3 mb-3 text-center" style="width: 140px;">
                <a href="{{ asset('public/'.$image->image_path) }}"
                   data-lightbox="property-gallery"
                   data-title="{{ e($desc) }}">
                  <img
                    src="{{ asset('public/'.$image->image_path) }}"
                    alt="{{ e($desc) }}"
                    style="height: 100px; width: 140px; object-fit: cover; border-radius: 6px; box-shadow: 0 0 5px rgba(0,0,0,0.2);">
                </a>
                <figcaption class="small mt-1 text-muted" style="line-height:1.2;">{{ $desc }}</figcaption>
              </figure>
            @endforeach
          </div>
        @else
          <p class="mb-0">No images uploaded.</p>
        @endif
      </div>
    </div>

    {{-- Actions (duplicated here for convenience while on Images tab) --}}
    <div class="mt-3">
      <a href="{{ route('landlord.properties.index') }}" class="btn btn-sm btn-light">
        <i class="fas fa-arrow-left mr-1"></i> Back to List
      </a>
      @if($property->property_status == 'pending')
      <a href="{{ route('landlord.properties.edit', $property->id) }}" class="btn btn-primary ml-2">
        <i class="fas fa-edit mr-1"></i> Edit Property
      </a>
      @endif
    </div>
  </div>

</div>
@endsection

@push('styles')
<link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/css/lightbox.min.css" rel="stylesheet" />
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/js/lightbox.min.js"></script>
@endpush
