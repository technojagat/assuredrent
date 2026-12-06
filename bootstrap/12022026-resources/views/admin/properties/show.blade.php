@extends('layouts.admin')

@section('title', 'Property Details')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-info-circle text-primary mr-1"></i> Property Details

      @if($property->property_identifier)
          <span class="badge badge-dark mr-2" style="font-size: 0.9rem;">
            <i class="fas fa-hashtag"></i>{{ $property->property_identifier }}</span>
        @endif

    </h4>

    <div class="btn-group">
        <a href="{{ route('admin.properties.index') }}" class="btn btn-sm btn-light">
            <i class="fas fa-arrow-left"></i> Back
        </a>

        @if ($property->property_status !== 'approved')
            <button class="btn btn-success btn-sm change-status" data-id="{{ $property->id }}" data-status="approved">
                <i class="fas fa-check-circle"></i> Approve
            </button>
        @endif

        @if ($property->property_status !== 'rejected')
            <button class="btn btn-danger btn-sm" data-toggle="modal" data-target="#rejectModal">
                <i class="fas fa-times-circle"></i> Reject
            </button>
        @endif
    </div>
</div>

{{-- Header badges / quick facts --}}
<div class="mb-3">

    <span class="badge badge-{{ $property->property_status == 'approved' ? 'success' : ($property->property_status == 'rejected' ? 'danger' : 'warning') }}">
        {{ ucfirst($property->property_status) }}
    </span>
</div>

{{-- Tabs --}}
<ul class="nav nav-tabs" id="propertyTabs" role="tablist">
  <li class="nav-item">
    <a class="nav-link active" id="overview-tab" data-toggle="tab" href="#overview" role="tab"><i class="fas fa-info-circle mr-1"></i> Overview</a>
  </li>
  
  <li class="nav-item">
    <a class="nav-link" id="images-tab" data-toggle="tab" href="#images" role="tab"><i class="fas fa-images mr-1"></i> Images</a>
  </li>
  <li class="nav-item">
    <a class="nav-link" id="landlord-tab" data-toggle="tab" href="#landlord" role="tab"> <i class="fas fa-user mr-1"></i> Landlord</a>
  </li>
</ul>

<div class="tab-content pt-3" id="propertyTabsContent">
  {{-- Overview --}}
  <div class="tab-pane fade show active" id="overview" role="tabpanel" aria-labelledby="overview-tab">
    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <i class="fas fa-home mr-1"></i> Property Information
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
                  <th>House Type</th>
                  <td>{{ $property->house_type ?? 'N/A' }}</td>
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
                  <th>House No. and Street Name</th>
                  <td>{{ $property->property_address ?? 'N/A' }}</td>
                </tr>
                <tr>
                  <th>Postal Code</th>
                  <td>{{ $property->property_pin ?? 'N/A' }}</td>
                </tr>
                <tr>
                  <th style="width:40%">Bedrooms</th>
                  <td>{{ $property->no_of_bedrooms ?? 'N/A' }}</td>
                </tr>
                
            </table>
          </div>

          {{-- RIGHT COLUMN --}}
          <div class="col-md-6">
            <table class="table mb-0">
              <tbody>
                <tr>
                  <th>Washrooms</th>
                  <td>{{ $property->no_of_washrooms ?? 'N/A' }}</td>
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
                  <th>Washing Machine</th>
                  <td>{{ filled($property->washing_machine) ? ucfirst($property->washing_machine) : 'N/A' }}</td>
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
                  <td>{{ $property->created_at->format('M j, Y \a\t g:i A') }}</td>
                </tr>
                <tr>
                  <th>Location IP</th>
                  <td>{{ $property->created_ip }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>
  </div>

  {{-- Landlord --}}
  <div class="tab-pane fade" id="landlord" role="tabpanel" aria-labelledby="landlord-tab">
    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <i class="fas fa-user mr-1"></i> Landlord Info
        </div>
        <div class="card-body">
            <p><strong>Name:</strong> {{ $property->user->name }} </p>
            <p><strong>ID:</strong> 
              <span class="badge badge-dark mr-2" style="font-size: 0.9rem;">
                <i class="fas fa-hashtag"></i>{{ $property->user->landlord_id }}
              </span> 
            </p>
            <p><strong>Email:</strong> {{ $property->user->email }}</p>
            <p><strong>Mobile:</strong> {{ $property->user->mobile ?? 'N/A' }}</p>
            <p><strong>Registered on:</strong> {{ $property->user->created_at->format('d M Y') }}</p>
        </div>
    </div>
  </div>

  {{-- Images --}}
  <div class="tab-pane fade" id="images" role="tabpanel" aria-labelledby="images-tab">
    <div class="card shadow-sm mb-4">
      <div class="card-header">
          <i class="fas fa-images mr-1"></i> Property Images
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
  </div>
</div>

@include('admin.properties.partials.reject_modal')

@endsection

@push('scripts')
@include('admin.properties.partials._ajax-script')
@endpush
