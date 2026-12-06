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

        @if ($property->property_status == 'rejected'  || $property->property_status == 'pending')
            <button class="btn btn-success btn-sm change-status" data-id="{{ $property->id }}" data-status="approved">
                <i class="fas fa-check-circle"></i> Approve
            </button>
        @endif

        @if ($property->property_status == 'approved'  || $property->property_status == 'pending')
            <button class="btn btn-danger btn-sm" 
                    data-toggle="modal" 
                    data-target="#rejectModal" 
                    onclick="setRejectPropertyId({{ $property->id }})">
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
        @include('partials.property-identity', ['coverCaption' => 'Cover photo chosen by the landlord']) {{-- add/update by tanmay das 07-10-26 --}}
        <div class="row">
          {{-- LEFT COLUMN --}}
          <div class="col-md-6">
            <table class="table mb-0">
                <tr>
                  <th style="width:40%">Name of Property</th>
                  <td><span class="property-name">{{ $property->property_title }}</span></td>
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
                {{-- add/update by tanmay das 18-07-26 --}}
                <tr>
                  <th>Property Available From</th>
                  <td>{{ $property->available_from_display ?? 'N/A' }}</td>
                </tr>
                <tr>
                  <th>Created At</th>
                  <td>{{ $property->created_at_display ?? 'N/A' }}</td>
                </tr>
                <tr>
                  <th>Country</th>
                  <td>{{ $property->property_country ?? 'N/A' }}</td>
                </tr>
                <tr>
                  <th>Province</th>
                  <td>{{ $property->property_state ?? 'N/A' }}</td>
                </tr>
                <tr>
                  <th>City</th>
                  <td>{{ $property->property_city ?? 'N/A' }}</td>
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

              </tbody>
            </table>
          </div>
          <div class="col-md-12">
            <table class="table mb-0">
              <tbody>
            @if($property->agreement_file_path)
              <tr>
                  <th style="width:40%">Agreement Document</th>
                  <td>
                      @if($property->agreement_file_exists)
                      <a href="{{ $property->agreement_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary doc-view-btn"><i class="fas fa-file-pdf mr-1"></i> View Agreement</a>
                      @else
                          <span class="text-muted">File not available</span>
                      @endif
            
                  </td>
              </tr>
              @endif
                {{-- add/update by tanmay das 06-11-26: always shown --}}
                <tr>
                    <th style="width:40%">Property Tax Bill</th>
                    <td>
                        @if($property->property_tax_file_exists)
                        <a href="{{ $property->property_tax_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary doc-view-btn"><i class="fas fa-file-pdf mr-1"></i> View Property Tax Bill</a>
                        @elseif($property->property_tax_file_path)
                            <span class="text-muted">File not available</span>
                        @else
                            <span class="text-muted">Not uploaded yet</span>
                        @endif
                    </td>
                </tr>
              {{-- add/update by tanmay das 01-08-26: audit snapshot of the Required
                   Documents checklist the landlord checked off when this property was
                   created -- copied labels, not a live lookup, so this stays accurate
                   even if admin later edits the checklist itself --}}
              @if($property->requiredDocumentAcknowledgments->isNotEmpty())
              <tr>
                <th>Required Documents Acknowledged</th>
                <td>
                  <ul class="list-unstyled mb-1">
                    @foreach($property->requiredDocumentAcknowledgments as $ack)
                      <li><i class="fas fa-check-circle text-success mr-1"></i> {{ $ack->label }}</li>
                    @endforeach
                  </ul>
                  <div class="text-muted small">
                    Acknowledged {{ optional($property->requiredDocumentAcknowledgments->first())->acknowledged_at?->format('d M Y, h:i A') }}
                  </div>
                </td>
              </tr>
              @endif
              <tr>
                <th>Property Description</th>
                <td>{!! nl2br(e($property->property_description ?? '')) ?: 'N/A' !!}</td>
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
        {{-- add/update by tanmay das 24-10-26: only images whose file is on the server --}}
        @php $galleryImages = $property->images->filter(fn ($i) => \App\Support\StoredFile::exists($i->image_path)); @endphp
        @if($galleryImages->count())
          <div class="d-flex flex-wrap">
            @foreach($galleryImages as $image)
              @php
                $desc = trim($image->description ?? '') !== '' ? $image->description : 'Property Image';
              @endphp
              <figure class="mr-3 mb-3 text-center position-relative" style="width: 140px;">
                @if($image->is_cover){{-- add/update by tanmay das 07-10-26 --}}
                <span class="cover-flag"><i class="fas fa-star"></i> Cover</span>
                @endif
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
<script>
function setRejectPropertyId(id) {
    $('#reject_property_id').val(id);
}
</script>
@include('admin.properties.partials._ajax-script')
@endpush