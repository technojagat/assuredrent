@extends('layouts.admin')

@section('title', 'Property Details')

@section('content')
<div class="container">

    @php
    $app = $property->tenantApplications->where('tenant_id', auth()->id())->first();
  @endphp

  {{-- Header --}}
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">
      <i class="fas fa-info-circle text-primary mr-1"></i> Property Details
    </h4>
    <div>
      @if(!$app)
        <a class="btn btn-primary btn-sm" href="{{ route('tenant.properties.apply.create', $property) }}">
          <i class="fas fa-file-signature"></i> Apply
        </a>
      @else
        <a class="btn btn-secondary" href="{{ route('tenant.applications.show', $app->id) }}">
          <i class="fas fa-folder-open"></i> View Application
        </a>
      @endif
      <a href="{{ route('tenant.properties.index') }}" class="btn btn-sm btn-light">
        <i class="fas fa-arrow-left"></i> Back to Properties
      </a>
    </div>
  </div>

  @php
    $imagesCount = $property->images->count();
    $statusBadge = $property->property_status == 'approved' ? 'success' :
                   ($property->property_status == 'rejected' ? 'danger' : 'warning');
  @endphp

  {{-- Tabs --}}
  <ul class="nav nav-tabs mb-3" id="propTabs" role="tablist">
    <li class="nav-item">
      <a class="nav-link active" id="details-tab" data-toggle="tab" href="#details" role="tab">
        <i class="fas fa-home mr-1"></i> Details
      </a>
    </li>
    
    <li class="nav-item">
      <a class="nav-link" id="images-tab" data-toggle="tab" href="#images" role="tab">
        <i class="fas fa-images mr-1"></i> Images
        <!-- @if($imagesCount) <span class="badge badge-light ml-1">{{ $imagesCount }}</span> @endif -->
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link" id="landlord-tab" data-toggle="tab" href="#landlord" role="tab">
        <i class="fas fa-user mr-1"></i> Landlord
      </a>
    </li>
  <!--   @auth
      @if(auth()->user()->role === 'tenant')
        <li class="nav-item">
          <a class="nav-link" id="apply-tab" data-toggle="tab" href="#apply" role="tab">
            <i class="fas fa-file-signature mr-1"></i> Apply / Status
          </a>
        </li>
      @endif
    @endauth -->
  </ul>

  <div class="tab-content" id="propTabsContent">

    {{-- DETAILS --}}
    <div class="tab-pane fade show active" id="details" role="tabpanel" aria-labelledby="details-tab">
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
                  <td><span class="badge badge-success">{{ optional($property->available_from)->format('d M Y') ?? 'N/A' }}</span></td>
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
                
                <tr>
                  <th>Property Description</th>
                  <td>{!! nl2br(e($property->property_description ?? '')) ?: 'N/A' !!}</td>
                </tr>
               <!--  <tr>
                  <th>Created At</th>
                  <td>{{ $property->created_at->format('d M Y') }}</td>
                </tr> -->
              </tbody>
            </table>
          </div>
        </div>
      </div>
      </div>
    </div>

    {{-- LANDLORD --}}
    <div class="tab-pane fade" id="landlord" role="tabpanel" aria-labelledby="landlord-tab">
      <div class="card shadow-sm mb-4">
        <div class="card-header">
          <i class="fas fa-user mr-1"></i> Landlord Info
        </div>
        <div class="card-body">
          <p><strong>Name:</strong> {{ $landlordSafe['name'] }}</p>
          <p><strong>Email:</strong> {{ $landlordSafe['email'] }}</p>
          <p><strong>Mobile:</strong> {{ $landlordSafe['mobile'] }}</p>

          {{-- Registration date is OK to show as-is --}}
          <p><strong>Registered on:</strong> {{ $property->user->created_at->format('d M Y') }}</p>

          @unless($canViewLandlord)
            <div class="alert alert-info mt-3 mb-0 small">
              Apply and get your application approved to view full landlord details.
            </div>
          @endunless
        </div>
      </div>
    </div>


    {{-- IMAGES --}}
    <div class="tab-pane fade" id="images" role="tabpanel" aria-labelledby="images-tab">
      @if($imagesCount)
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
      @else
        <div class="alert alert-light border">
          <i class="far fa-folder-open mr-1"></i> No images uploaded for this property.
        </div>
      @endif
    </div>

    {{-- APPLY / STATUS (TENANTS) --}}
    @auth
      @if(auth()->user()->role === 'tenant')
        <div class="tab-pane fade" id="apply" role="tabpanel" aria-labelledby="apply-tab">


          <div class="card shadow-sm">
            <div class="card-header">
              <i class="fas fa-file-signature mr-1"></i> Apply / Application Status
            </div>
            <div class="card-body d-flex justify-content-between align-items-center">
              <div>
                @if(!$app)
                  <div class="text-muted">You haven’t applied for this property yet.</div>
                @else
                  <div><strong>Your Application:</strong> #{{ $app->id }}</div>
                  <div class="text-muted small">Status: {{ $app->status }}</div>
                @endif
              </div>
              <div>
                <a href="{{ route('tenant.properties.index') }}" class="btn btn-outline-secondary mr-2">
                  <i class="fas fa-arrow-left"></i> Back to Properties
                </a>

                @if(!$app)
                  <a class="btn btn-primary" href="{{ route('tenant.properties.apply.create', $property) }}">
                    <i class="fas fa-file-signature"></i> Apply
                  </a>
                @else
                  <a class="btn btn-secondary" href="{{ route('tenant.applications.show', $app->id) }}">
                    <i class="fas fa-folder-open"></i> View Application
                  </a>
                @endif
              </div>
            </div>
          </div>
        </div>
      @endif
    @endauth

  </div>{{-- /tab-content --}}

</div>
@endsection

@push('scripts')
<script>
  // Deep-linking with hash (e.g. #images / #landlord / #apply)
  (function(){
    const hash = window.location.hash;
    if (hash) {
      const trigger = document.querySelector(`a[data-toggle="tab"][href="${hash}"]`);
      if (trigger) $(trigger).tab('show');
    }
    $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
      const id = e.target.getAttribute('href');
      if (id) history.replaceState(null, '', id);
    });
  })();
</script>
@endpush
