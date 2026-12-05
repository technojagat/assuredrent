{{-- add/update by tanmay das 05-11-26: one property row of the Applications Received table, shared by the Applications
     page and the dashboard. Expects $row; $showFinalized + $finalized only on the Rented Out tab. --}}
@once
@push('styles')
<style>
  /* add/update by tanmay das 28-09-26: wider Applicants button, 20px count */
  .applicants-count-btn {
    min-width: 110px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: .25rem 1rem;
  }
  .applicants-count-btn strong {
    font-size: 20px;
    line-height: 1.2;
  }
</style>
@endpush
@endonce
<tr>
  {{-- add/update by tanmay das 06-11-26: serial number, continuing across pages --}}
  @isset($slNo)
  <td class="text-center align-middle">{{ $slNo }}</td>
  @endisset
  <td>
    <a href="{{ route('landlord.properties.show', $row->property_id) }}" data-toggle="tooltip" data-placement="top" title="View Property"><span class="property-name">{{ $row->property_title }}</span></a>
    {{-- add/update by tanmay das 01-09-26 - property ID under the title, matching landlord/properties/index --}}
    @if($row->property_identifier)
    <br/>
    <span class="badge badge-dark" style="font-size: 0.7rem;">
      <i class="fas fa-hashtag"></i>
      {{ $row->property_identifier }}
    </span>
    @endif
  </td>
  <td>@include('partials.property-cover-thumb', ['coverPath' => $row->cover_image_path, 'coverTitle' => $row->property_title])</td> {{-- add/update by tanmay das 07-10-26 --}}
  <td>
    {{-- add/update by tanmay das 26-09-26: rented out = an Approved application with an agreement number --}}
    @if($row->is_rented)
    <span class="badge badge-dark">Rented Out</span>
    @else
    <span class="badge badge-success">Available</span>
    @endif
  </td>
  {{-- add/update by tanmay das 05-11-26 --}}
  @if($showFinalized ?? false)
  <td>
    @if($finalized && $finalized->tenant_name)
    <a href="{{ route('landlord.applications.show', ['application' => $finalized->application_id, 'tab' => 'tenant-profile']) }}"
      data-toggle="tooltip" data-placement="top" title="View Tenant Details">
      <strong>{{ $finalized->tenant_name }}</strong>
    </a>
    {{-- add/update by tanmay das 06-11-26: eye button to the tenant's details instead of the Finalized badge --}}
    {{-- <span class="badge badge-success ml-1"><i class="fas fa-check-circle mr-1"></i>Finalized</span> --}}
    <a href="{{ route('landlord.applications.show', ['application' => $finalized->application_id, 'tab' => 'tenant-profile']) }}"
      class="btn btn-sm btn-outline-info btn-compact ml-1" data-toggle="tooltip" data-placement="top"
      title="View Tenant Details" aria-label="View tenant details of {{ $finalized->tenant_name }}">
      <i class="fas fa-eye" aria-hidden="true"></i>
    </a>
    @if($finalized->tenant_code)
    <br/>
    <span class="badge badge-secondary" style="font-size: 0.7rem;">{{ $finalized->tenant_code }}</span>
    @endif
    @else
    <span class="text-muted">Tenant account not available</span>
    @endif
  </td>
  @endif
  <td class="text-center text-nowrap">
    <a href="{{ route('landlord.properties.applicants', $row->property_id) }}"
      class="btn btn-sm btn-outline-info applicants-count-btn"
      data-toggle="tooltip" data-placement="top"
      title="View all {{ $row->applicants_count }} {{ \Illuminate\Support\Str::plural('applicant', $row->applicants_count) }}"
      aria-label="View all applicants for {{ $row->property_title }}">
      <strong>{{ $row->applicants_count }}</strong>
      <i class="fas fa-arrow-right ml-1"></i>
    </a>
    {{-- add/update by tanmay das 05-11-26: applications on this property not opened yet --}}
    {{-- add/update by tanmay das 06-11-26: "N new" badge removed on request (dashboard and Applications page)
    @if($row->new_count > 0)
    <span class="badge badge-danger ml-1">{{ $row->new_count }} new</span>
    @endif --}}
  </td>
</tr>
