@extends('layouts.admin')
@section('title','All Transactions')

@section('content')
<div class="container">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-file-invoice-dollar mr-2"></i> All Transactions</h4>
  </div>

  {{-- Filters --}}
  <div class="card form-card mb-3">
    <div class="card-body">
      <form method="GET" action="{{ route('admin.payments.index') }}">
        <div class="form-row">
          <div class="form-group col-md-2">
            <label class="small font-weight-bold mb-1">From date</label>
            <input type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" class="form-control">
          </div>
          <div class="form-group col-md-2">
            <label class="small font-weight-bold mb-1">To date</label>
            <input type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" class="form-control">
          </div>

          <div class="form-group col-md-3">
            <label class="small font-weight-bold mb-1">Landlord</label>
            <select name="landlord_id" class="form-control">
              <option value="">All</option>
              @foreach($landlords as $l)
                <option value="{{ $l->id }}" {{ (string)($filters['landlord_id'] ?? '') === (string)$l->id ? 'selected' : '' }}>
                  {{ $l->name }} ({{ $l->email }}) @if($l->landlord_id) — ID: {{ $l->landlord_id }} @endif
                </option>
              @endforeach
            </select>
          </div>

          <div class="form-group col-md-2">
            <label class="small font-weight-bold mb-1">Year</label>
            <select name="year" class="form-control">
              <option value="">All</option>
              @foreach($years as $y)
                <option value="{{ $y }}" {{ (string)($filters['year'] ?? '') === (string)$y ? 'selected' : '' }}>
                  {{ $y }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="form-group col-md-3">
            <label class="small font-weight-bold mb-1">Status</label>
            <select name="status" class="form-control">
              <option value="">All</option>
              @foreach(['succeeded'=>'Paid','failed'=>'Failed','processing'=>'Processing','created'=>'Created','pending'=>'Pending'] as $key=>$label)
                <option value="{{ $key }}" {{ ($filters['status'] ?? '')===$key ? 'selected' : '' }}>{{ $label }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group col-md-4">
            <label class="small font-weight-bold mb-1">Search Invoice / Txn #</label>
            <input type="text" name="invoice_search" value="{{ $filters['invoice_search'] ?? '' }}" class="form-control" placeholder="e.g. BC-2025-000123 or BC202509...">
          </div>
          <div class="form-group col-md-2 d-flex align-items-end">
            <button class="btn btn-primary btn-block"><i class="fas fa-filter mr-1"></i> Filter</button>
          </div>
          <div class="form-group col-md-2 d-flex align-items-end">
            <a href="{{ route('admin.payments.index') }}" class="btn btn-light btn-block">Reset</a>
          </div>
        </div>
      </form>
    </div>
  </div>

  {{-- Table --}}
  <div class="card form-card">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Date</th>
              <th>Invoice</th>
              <th>Amount</th>
              <th>Landlord</th>
              <th>Status</th>
              <th>Client IP</th>
              <th class="text-right pr-3">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($payments as $p)
              @php
                $app = $p->application;
                $landlord = optional(optional($app)->property)->user;
              @endphp
              <tr>
                <td>{{ optional($p->paid_at ?? $p->created_at)->toDayDateTimeString() }}</td>
                <td>{{ $p->invoice_no }}</td>
                <td>${{ number_format($p->amount_cents/100,2) }} {{ strtoupper($p->currency) }}</td>
                <td>
                  {{ $landlord?->name ?? '—' }}<br>
                  <small class="text-muted">{{ $landlord?->landlord_id }}</small>
                </td>
                <td>
                  @if($p->status === 'succeeded')
                    <span class="badge badge-success">Paid</span>
                  @elseif($p->status === 'failed')
                    <span class="badge badge-danger">Failed</span>
                  @else
                    <span class="badge badge-secondary">{{ ucfirst($p->status) }}</span>
                  @endif
                </td>
                <td>{{ $p->client_ip }}</td>
                <td class="text-right pr-3">
                  <a href="{{ route('admin.payments.show', $p) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="far fa-eye mr-1"></i> View Details
                  </a>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="text-center text-muted p-4">No transactions found.</td>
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
