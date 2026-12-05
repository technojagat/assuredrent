@extends('layouts.admin')
@section('title','My Transactions')

@section('content')
<div class="container">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-file-invoice-dollar mr-2"></i> My Transactions</h4>
    <a href="{{ route('landlord.dashboard') }}" class="btn btn-sm btn-light">
      <i class="fas fa-arrow-left mr-1"></i> Back to Dashboard
    </a>
  </div>

  <div class="card form-card">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Date</th>
              <th>Invoice No</th>
              <th>Transaction No</th>
              <th>Amount</th>
              <th>Status</th>
              <th class="text-right pr-3">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($payments as $p)
            <tr>
              <td>{{ optional($p->paid_at ?? $p->created_at)->toDayDateTimeString() }}</td>
              <td>{{ $p->invoice_no }}</td>
              <td>{{ $p->txn_no }}</td>
              <td>${{ number_format($p->amount_cents/100,2) }} {{ strtoupper($p->currency) }}</td>
              <td>
                @if($p->status === 'succeeded')
                <span class="badge badge-success">Paid</span>
                @elseif($p->status === 'failed')
                <span class="badge badge-danger">Failed</span>
                @else
                <span class="badge badge-secondary">{{ ucfirst($p->status) }}</span>
                @endif
              </td>
              <td class="text-right pr-3">
                @if($p->status === 'succeeded')
                {{-- add/update by tanmay das 31-07-26: was route('landlord.payments.invoice.show'),
                     which collided with the background-check invoice route name --}}
                <a href="{{ route('landlord.financial.payments.invoice.show', $p) }}" class="btn btn-sm btn-outline-secondary">
                  <i class="far fa-file-alt mr-1"></i> View Invoice
                </a>
                @else
                <span class="text-muted">—</span>
                @endif
              </td>
            </tr>
            @empty
            <tr>
              <td colspan="6" class="text-center text-muted p-4">No transactions found.</td>
            </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="px-3 py-2 d-flex justify-content-center">
        {{ $payments->links() }}
      </div>
    </div>
  </div>
</div>
@endsection