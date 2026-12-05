{{-- add/update by tanmay das 22-09-26: Helpful → Sample Forms --}}
@extends('layouts.admin')
@section('title', 'Sample Forms')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><i class="fas fa-file-alt mr-2"></i> Sample Forms</h4>
        <a href="{{ route($routePrefix . '.dashboard') }}" class="btn btn-sm btn-light">
            <i class="fas fa-arrow-left mr-1"></i> Back to Dashboard
        </a>
    </div>

    <div class="card form-card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 90px;">Sl. No.</th>
                            <th>Form</th>
                            <th class="text-right pr-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($forms as $i => $form)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $form['name'] }}</td>
                                <td class="text-right pr-3 text-nowrap">
                                    @if($form['available'])
                                        {{-- new tab, so the user keeps this list --}}
                                        <a href="{{ route($routePrefix . '.sample-forms.view', $form['key']) }}"
                                           class="btn btn-sm btn-info" target="_blank" rel="noopener"
                                           data-toggle="tooltip" title="View {{ $form['name'] }}"
                                           aria-label="View {{ $form['name'] }}">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route($routePrefix . '.sample-forms.download', $form['key']) }}"
                                           class="btn btn-sm btn-primary"
                                           data-toggle="tooltip" title="Download {{ $form['name'] }}"
                                           aria-label="Download {{ $form['name'] }}">
                                            <i class="fas fa-download"></i>
                                        </a>
                                    @else
                                        <span class="badge badge-light">Not available yet</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
