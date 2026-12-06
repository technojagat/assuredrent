@extends('layouts.admin')
@section('title','Background Check – Results (Paid)')
@section('content')
<div class="container">
  <h4>Background Check – Results</h4>
  <p class="text-muted">Query: <em>{{ $query }}</em></p>
  <p><strong>Total results:</strong> {{ number_format($total) }}</p>

  @if(empty($items))
    <div class="alert alert-info">No results to display.</div>
  @else
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr>
            <th>#</th>
            <th width="10%">Type</th>
            <th width="40%">Title</th>
            <th width="20%">Citation / Publisher</th>
            <th>Date</th>
            <th>Open</th>
          </tr>
        </thead>
        <tbody>
        @foreach($items as $idx => $row)
          <tr>
            <td>{{ ($page - 1) * $perPage + $idx + 1 }}</td>
            <td><span class="badge badge-secondary text-uppercase">{{ $row['type'] }}</span></td>
            <td>{{ $row['title'] }}</td>
            <td>
              @if($row['type'] === 'case')
                {{ $row['citation'] }}
              @elseif($row['type'] === 'legislation')
                {{ $row['citation'] }}
              @else
                {{ $row['court'] }}
              @endif
            </td>
            <td>{{ $row['date'] ?: '—' }}</td>
            <td>
              @if($row['open_url'])
                <a href="{{ $row['open_url'] }}" target="_blank" rel="noopener">Open</a>
              @else
                —
              @endif
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>

    {{-- Simple pager --}}
    @if($pages > 1)
      <nav>
        <ul class="pagination">
          <li class="page-item {{ $page <= 1 ? 'disabled' : '' }}">
            <a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => max(1, $page-1)]) }}">Prev</a>
          </li>

          @for($p = 1; $p <= $pages; $p++)
            <li class="page-item {{ $p == $page ? 'active' : '' }}">
              <a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => $p]) }}">{{ $p }}</a>
            </li>
          @endfor

          <li class="page-item {{ $page >= $pages ? 'disabled' : '' }}">
            <a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => min($pages, $page+1)]) }}">Next</a>
          </li>
        </ul>
      </nav>
    @endif
  @endif

  <a href="{{ route('landlord.applications.show', $application) }}" class="btn btn-sm btn-outline-secondary mt-3">
    <i class="fas fa-arrow-left"></i> Back to Application
  </a>
</div>
@endsection
