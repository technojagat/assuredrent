@extends('layouts.admin')
@section('title', 'My Ratings')

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h3 class="card-title mb-0">
                    <i class="fas fa-star mr-2"></i>All Ratings Received
                </h3>
                
            </div>
            <div class="card-tools">
                <a href="{{ route('landlord.dashboard') }}" class="btn btn-sm btn-light">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Dashboard
                </a>
            </div>
        </div>

        <div class="card-body">
            {{-- Summary Stats --}}
            @php
                use Carbon\Carbon;
                $stats = \App\Models\LandlordRating::where('landlord_id', auth()->id())
                    ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as total')
                    ->first();
                $avgRating = $stats->avg_rating ? round((float)$stats->avg_rating, 2) : 0;
                $ratingsCount = (int) ($stats->total ?? 0);
                $filled = (int) floor($avgRating);
            @endphp
            
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card bg-light">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="mr-3">
                                    @for($i=1;$i<=5;$i++)
                                        @if($i <= $filled)
                                            <i class="fas fa-star" style="color:#FCD34D; font-size: 1.5rem;"></i>
                                        @elseif($i - $avgRating < 1)
                                            <i class="fas fa-star-half-alt" style="color:#FCD34D; font-size: 1.5rem;"></i>
                                        @else
                                            <i class="far fa-star" style="color:#FCD34D; font-size: 1.5rem;"></i>
                                        @endif
                                    @endfor
                                </div>
                                <div>
                                    <h4 class="mb-0">{{ $avgRating }} <small class="text-muted">/ 5</small></h4>
                                    <p class="text-muted mb-0">{{ $ratingsCount }} rating{{ $ratingsCount == 1 ? '' : 's' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card bg-light">
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-4">
                                    <h3 class="mb-0">{{ \App\Models\LandlordRating::where('landlord_id', auth()->id())->where('rating', 5)->count() }}</h3>
                                    <p class="text-muted mb-0">5 Star</p>
                                </div>
                                <div class="col-4">
                                    <h3 class="mb-0">{{ \App\Models\LandlordRating::where('landlord_id', auth()->id())->where('rating', 4)->count() }}</h3>
                                    <p class="text-muted mb-0">4 Star</p>
                                </div>
                                <div class="col-4">
                                    <h3 class="mb-0">{{ \App\Models\LandlordRating::where('landlord_id', auth()->id())->whereBetween('rating', [1, 3])->count() }}</h3>
                                    <p class="text-muted mb-0">1-3 Star</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Ratings Table --}}
            @php
                $ratings = \App\Models\LandlordRating::with(['tenant', 'property', 'application'])
                    ->where('landlord_id', auth()->id())
                    ->orderByDesc('rated_at')
                    ->paginate(10);
            @endphp

            @if($ratings->isEmpty())
                <div class="alert alert-info">
                    <i class="fas fa-info-circle mr-2"></i> No ratings received yet.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-light">
                            <tr>
                                <th>Tenant</th>
                                <th>Property</th>
                                <th>Rating</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($ratings as $rating)
                                @php
                                    // Handle date formatting safely
                                    $ratedDate = $rating->rated_at ? Carbon::parse($rating->rated_at) : null;
                                    $createdDate = $rating->created_at ? Carbon::parse($rating->created_at) : null;
                                    $displayDate = $ratedDate ?: $createdDate;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                           
                                            <div>
                                                <strong>{{ $rating->tenant->name ?? 'N/A' }}</strong>
                                                @if($rating->tenant)
                                                    <br>
                                                    <small class="text-muted">{{ $rating->tenant->tenant_id ?? '' }}</small>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <strong><span class="property-name">{{ $rating->property->property_title ?? 'N/A' }}</span></strong>
                                        @if($rating->property)
                                            <br>
                                            <small class="text-muted">{{ $rating->property->property_identifier ?? '' }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            @for($i=1;$i<=5;$i++)
                                                @if($i <= $rating->rating)
                                                    <i class="fas fa-star text-warning"></i>
                                                @else
                                                    <i class="far fa-star text-warning"></i>
                                                @endif
                                            @endfor
                                            <span class="ml-2 font-weight-bold">{{ $rating->rating }}/5</span>
                                        </div>
                                    </td>
                                    <td>
                                        @if($displayDate)
                                            {{ $displayDate->format('M d, Y') }}
                                           <!--  <br>
                                            <small class="text-muted">{{ $displayDate->format('h:i A') }}</small> -->
                                        @else
                                            <span class="text-muted">N/A</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                <div class="mt-3">
                    {{ $ratings->links('pagination::bootstrap-4') }}
                </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });
</script>
@endpush
@endsection