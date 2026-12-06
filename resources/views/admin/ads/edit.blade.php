@extends('layouts.admin')
@section('title', 'Edit Ad')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center">
        <h4 class="mb-0"><i class="fas fa-edit mr-2"></i> Edit Ad</h4>
        <a href="{{ route('admin.ads.index') }}" class="btn btn-light btn-sm ml-auto">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
    </div>

    {{-- add/update by tanmay das 05-11-26: steps; the fields live in the shared partial --}}
    <form method="POST" action="{{ route('admin.ads.update', $ad) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.ads.partials.form', ['ad' => $ad])
    </form>
</div>
@endsection
