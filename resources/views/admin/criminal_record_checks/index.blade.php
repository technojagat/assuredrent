{{-- add/update by tanmay das 11-12-26: paid Canadian Criminal Record Checks (Credibled) --}}
@extends('layouts.admin')
@section('title', 'Criminal Record Checks')

@section('content')
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <h4 class="mb-0"><i class="fas fa-fingerprint mr-2"></i> Criminal Record Checks</h4>
    <form method="GET" action="{{ route('admin.criminal_record_checks.index') }}" class="form-inline mt-2 mt-md-0">
      <select name="filter" class="form-control form-control-sm mr-2" aria-label="Filter">
        @foreach(['all' => 'All', 'pending' => 'Pending', 'open' => 'Open', 'complete' => 'Complete', 'failed' => 'Not sent to Credibled'] as $k => $label)
          <option value="{{ $k }}" {{ $filter === $k ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
      </select>
      {{-- add/update by tanmay das 11-12-26: level filter --}}
      <select name="level" class="form-control form-control-sm mr-2" aria-label="Level">
        <option value="">All levels</option>
        @foreach(\App\Models\CriminalRecordCheck::LEVELS as $lv)
          <option value="{{ $lv }}" {{ ($level ?? null) === $lv ? 'selected' : '' }}>{{ ucfirst($lv) }}</option>
        @endforeach
      </select>
      <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm mr-2" placeholder="Invoice, order or check uuid" aria-label="Search">
      <button class="btn btn-sm btn-primary mr-1" type="submit">Search</button>
      <a href="{{ route('admin.criminal_record_checks.index') }}" class="btn btn-sm btn-light">Reset</a>
    </form>
  </div>

  <div class="card">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Paid On</th>
              <th>Level</th>
              <th>Application</th>
              <th>Landlord</th>
              <th>Tenant</th>
              <th class="text-right">Price / Cost</th>
              <th>Status</th>
              <th class="text-right pr-3">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($checks as $c)
              @php [$bClass, $bText] = \App\Models\CriminalRecordCheck::badgeFor($c); @endphp
              <tr>
                <td class="text-nowrap">{{ optional($c->paid_at)->format('d M Y, g:i A') }}</td>
                <td>{{ ucfirst($c->level) }}</td>
                <td>
                  @if($c->application)
                    <a href="{{ route('admin.applications.show', $c->application_id) }}">{{ $c->application->application_id ?: '#' . $c->application_id }}</a>
                  @else
                    #{{ $c->application_id }}
                  @endif
                  @if($c->property)<br><small class="text-muted">{{ $c->property->property_title }}</small>@endif
                </td>
                <td>{{ $c->landlord?->name ?? '—' }}<br><small class="text-muted">{{ $c->landlord?->landlord_id }}</small></td>
                <td>{{ $c->tenant?->name ?? '—' }}<br><small class="text-muted">{{ $c->tenant?->tenant_id }}</small></td>
                <td class="text-right text-nowrap">${{ number_format($c->amount_cents / 100, 2) }}<br><small class="text-muted">cost ${{ number_format($c->credibled_amount_cents / 100, 2) }}</small></td>
                <td><span class="badge badge-{{ $bClass }}">{{ $bText }}</span></td>
                <td class="text-right pr-3">
                  <a href="{{ route('admin.criminal_record_checks.show', $c) }}" class="btn btn-sm btn-outline-secondary" title="View Details" aria-label="View details">
                    <i class="far fa-eye"></i>
                  </a>
                </td>
              </tr>
            @empty
              <tr><td colspan="8" class="text-center text-muted p-4">No criminal record checks yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="px-3 py-2 d-flex justify-content-center">
        {{ $checks->links('pagination::bootstrap-4') }}
      </div>
    </div>
  </div>
</div>
@endsection
