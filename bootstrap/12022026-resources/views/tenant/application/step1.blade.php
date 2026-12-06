@extends('layouts.admin')
@section('title','Step 1: Present Information')

@section('content')
@include('tenant.partials.wizard-progress', ['currentStep' => 1])

<div class="card">
  <div class="card-header spc-cheader"><h4>Step 1: Present Information</h4></div>
  <div class="card-body">
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

    <form method="POST" action="{{ route('tenant.app.step1.store') }}" class="js-lock-on-submit" >
      @csrf
      @include('tenant.partials.present-info-fields',['profile'=>$profile])

      <div class="d-flex justify-content-end">
        <button type="submit" class="btn btn-primary js-primary-submit" id="step1NextBtn">
          Next <i class="fas fa-arrow-right ml-1"></i>
        </button>
      </div>
    </form>
  </div>
</div>
@endsection




