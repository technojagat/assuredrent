@extends('layouts.admin')
@section('title', 'Create Ad')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center">
        <h4 class="mb-0"><i class="fas fa-plus-circle mr-2"></i> Create New Ad</h4>
        <a href="{{ route('admin.ads.index') }}" class="btn btn-light btn-sm ml-auto">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
    </div>

    {{-- add/update by tanmay das 05-11-26: steps; the fields live in the shared partial --}}
    <form method="POST" action="{{ route('admin.ads.store') }}" enctype="multipart/form-data">
        @csrf
        @include('admin.ads.partials.form', ['ad' => null])
    </form>
</div>
@endsection
