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
        @include('partials.property-identity', ['showIdentifier' => true]) {{-- add/update by tanmay das 19-10-26: cover thumbnail + name + property ID, like the admin/landlord property pages --}}
        <div class="row">
          {{-- LEFT COLUMN --}}
          <div class="col-md-6">
            <table class="table mb-0">

                {{-- add/update by tanmay das 19-10-26: Name of Property / Property ID rows commented out -- both now sit
                     beside the cover photo above, so they were shown twice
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
                --}}
                <tr>
                  <th style="width:40%">Property Type</th>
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
                  <td><span class="badge badge-success">{{ $property->available_from_display ?? 'N/A' }}</span></td>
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

              
                
                
               <!--  <tr>
                  <th>Created At</th>
                  <td>{{ $property->created_at->format('d M Y') }}</td>
                </tr> -->
              </tbody>
            </table>
          </div>

          <div class="col-md-12">
            <table class="table mb-0">
              <tbody>
                <tr>
                  <th width="200">Property Description</th>
                  <td>{!! nl2br(e($property->property_description ?? '')) ?: 'N/A' !!}</td>
                </tr>
                @if($property->agreement_file_path)
              <tr>
                  <th style="width:40%">Lease Agreement</th>
                  <td>
                      @if($property->agreement_file_exists)
                      <a href="{{ $property->agreement_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary doc-view-btn"><i class="fas fa-file-pdf mr-1"></i> View Agreement</a>
                      @else
                          <span class="text-muted">File not available</span>
                      @endif
                      <small class="text-muted d-block mt-2">Please review the lease agreement carefully before applying.</small>
                  </td>
              </tr>
              @endif
              {{-- add/update by tanmay das 06-11-26: the property tax document the landlord uploaded; always shown --}}
              <tr>
                  <th style="width:40%">Property Tax Bill</th>
                  <td>
                      @if($property->property_tax_file_exists)
                      <a href="{{ $property->property_tax_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary doc-view-btn"><i class="fas fa-file-pdf mr-1"></i> View Property Tax Bill</a>
                      @elseif($property->property_tax_file_path)
                      <span class="text-muted">File not available</span>
                      @else
                      <span class="text-muted">Not uploaded by the landlord yet</span>
                      @endif
                  </td>
              </tr>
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
          {{-- add/update by tanmay das 19-10-26: landlord photo + name, laid out like the tenant profile's header.
               The photo is shown only once the application is approved, like the unmasked name. --}}
          <div class="d-flex align-items-center mb-3 landlord-identity">
            @if($landlordSafe['avatar'])
              <img src="{{ $landlordSafe['avatar'] }}" alt="Profile picture of {{ $landlordSafe['name'] }}"
                   class="rounded-circle mr-3 flex-shrink-0" style="width:72px;height:72px;object-fit:cover;">
            @else
              <span class="rounded-circle bg-light text-muted d-inline-flex align-items-center justify-content-center mr-3 flex-shrink-0"
                    style="width:72px;height:72px;font-size:1.75rem;" aria-hidden="true"><i class="fas fa-user"></i></span>
            @endif
            <div style="min-width:0">
              <div class="font-weight-bold">{{ $landlordSafe['name'] }}</div>
              <small class="text-muted">
                @if(!$canViewLandlord)
                  Photo shown once your application is approved
                @elseif($landlordSafe['avatar'])
                  Landlord
                @else
                  No profile picture uploaded
                @endif
              </small>
            </div>
          </div>

          {{-- add/update by tanmay das 19-10-26: name already shown beside the photo above
          <p><strong>Name:</strong> {{ $landlordSafe['name'] }}</p>
          --}}
          <p><strong>Email:</strong> {{ $landlordSafe['email'] }}</p>
          <p><strong>Mobile:</strong> {{ $landlordSafe['mobile'] }}</p>

          {{-- Registration date is OK to show as-is --}}
          <p><strong>Registered on:</strong> {{ $property->user->created_at->format('d M Y') }}</p>

          @unless($canViewLandlord)
            <div class="alert alert-info mt-3 mb-0 small">
              Apply and get your application approved to view full landlord details.
            </div>
          @endunless

          {{-- add/update by tanmay das 19-10-26: rate / complain about the landlord (popups below) --}}
          @if($feedbackApp)
            @include('tenant.properties.partials.landlord-feedback', ['section' => 'buttons'])
          @endif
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
            {{-- add/update by tanmay das 24-10-26: only images whose file is on the server --}}
            @php $galleryImages = $property->images->filter(fn ($i) => \App\Support\StoredFile::exists($i->image_path)); @endphp
            @if($galleryImages->count())
              <div class="d-flex flex-wrap">
                @foreach($galleryImages as $image)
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

{{-- add/update by tanmay das 19-10-26: Rate Landlord / File Complaint popups, outside every tab pane --}}
@if($feedbackApp)
  @include('tenant.properties.partials.landlord-feedback', ['section' => 'modals'])
@endif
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

@push('styles')
<style>
    /* add/update by tanmay das 19-10-26: custom-style.css turns every ".d-flex.align-items-center" into a column
       below 768px; keep the landlord photo and name side by side */
    .landlord-identity.d-flex.align-items-center {
        flex-direction: row;
        align-items: center !important;
        gap: 0;
    }
</style>
@endpush
