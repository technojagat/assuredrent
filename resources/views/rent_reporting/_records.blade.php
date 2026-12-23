{{-- add/update by tanmay das 22-12-26: month-by-month rent payment records (landlord report page, admin details page,
     tenant application page). $records = RentPaymentRecord collection; $rrCompact hides the source column. --}}
@php $rrCompact = $rrCompact ?? false; @endphp
<div class="table-responsive">
  <table class="table table-sm table-hover mb-0">
    <thead>
      <tr>
        <th>Month</th>
        <th>Due Date</th>
        <th>Grace Period Ends</th>
        <th>Status</th>
        @unless($rrCompact)<th>Source</th>@endunless
        <th>Recorded</th>
      </tr>
    </thead>
    <tbody>
      @forelse($records as $rec)
        <tr>
          <td class="text-nowrap">{{ $rec->period_label }}</td>
          <td class="text-nowrap">{{ $rec->due_date->format('d M Y') }}</td>
          <td class="text-nowrap"><small>{{ $rec->graceEndsLocal() }}</small></td>
          <td><span class="badge badge-{{ $rec->status_badge }}">{{ $rec->status_label }}</span></td>
          @unless($rrCompact)<td><small>{{ $rec->source_label }}</small></td>@endunless
          <td class="text-nowrap"><small>{{ $rec->recordedAtLocal() }}</small></td>
        </tr>
      @empty
        <tr><td colspan="{{ $rrCompact ? 5 : 6 }}" class="text-center text-muted p-3">No months recorded yet.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
