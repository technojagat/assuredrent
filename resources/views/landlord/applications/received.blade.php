{{-- add/update by tanmay das 05-11-26: moved here from the landlord dashboard, reached from the sidebar's Applications --}}
@extends('layouts.admin')
@section('title', 'Applications')

@section('content')
<div class="container-fluid">

    {{-- Applications --}}
  {{-- add/update by tanmay das 26-09-26: Pending / Approved tabs; each row shows how many tenants
       applied for its property, and the arrow opens the per-property applicants page (where the
       screening / income-verification actions moved to). --}}
  @include('landlord.applications.partials.received-card', ['formUrl' => route('landlord.applications.received')])

</div>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    $('[data-toggle="tooltip"]').tooltip();
  });
</script>
@endsection
