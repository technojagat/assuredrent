@extends('layouts.admin')
@section('title','Background Check — Submission Received')

@section('content')
<style>
  .bc-page{ max-width: 760px; margin: 0 auto; }

  .bc-card{
    border: none !important;
    border-radius: 20px !important;
    overflow: hidden;
    box-shadow: 0 12px 30px rgba(24, 21, 46, 0.08);
  }

  .bc-card-header{
    background: linear-gradient(135deg, var(--primary, #1c79c7) 0%, var(--primary-600, #1363a5) 100%);
    color: #fff;
    padding: 1.4rem 1.75rem;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }

  .bc-card-header h4{
    margin: 0 0 .25rem 0;
    font-size: 1.15rem;
    font-weight: 700;
    color: #fff;
  }

  .bc-card-header .badge{
    font-weight: 600;
    padding: .4em .85em;
    border-radius: 50px;
  }

  .bc-back-btn{
    background: rgba(255,255,255,.12);
    border: 1px solid rgba(255,255,255,.25);
    color: #fff;
    border-radius: 50px;
    font-size: .8rem;
    padding: .4rem 1rem;
    transition: background .15s ease;
  }
  .bc-back-btn:hover{ background: rgba(255,255,255,.22); color:#fff; }

  .bc-card-body{
    background: #fff;
    padding: 3rem 2rem 2.5rem;
    text-align: center;
  }

  .bc-icon-halo{
    width: 92px;
    height: 92px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.25rem;
    background: radial-gradient(circle, rgba(21,176,151,.16) 0%, rgba(21,176,151,.05) 70%);
  }
  .bc-icon-halo i{ font-size: 2.5rem; color: #15b097; }

  .bc-card-body h4{ font-weight: 700; color: #18152e; }
  .bc-lead{ color: #64748b; max-width: 520px; margin: 0 auto 2rem; font-size: .95rem; line-height: 1.6; }

  .bc-stat-grid{
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 14px;
    text-align: left;
  }

  .bc-stat-tile{
    background: #f8f9fc;
    border: 1px solid #eef0f5;
    border-radius: 14px;
    padding: 1rem 1.35rem;
    min-width: 190px;
    flex: 1 1 190px;
  }

  .bc-stat-tile .label{
    font-size: .72rem;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: #8b90a0;
    font-weight: 700;
    margin-bottom: .35rem;
  }
  .bc-stat-tile .value{ font-size: .95rem; font-weight: 700; color: #18152e; }
  .bc-stat-tile .badge{ font-size: .78rem; padding: .4em .8em; border-radius: 50px; }

  @media (max-width: 576px){
    .bc-card-header{ flex-direction: column; align-items: flex-start; }
    .bc-card-body{ padding: 2.25rem 1.25rem; }
  }
</style>

<div class="bc-page">
  <div class="card bc-card mb-0">
    <div class="bc-card-header">
      <div>
        <h4><i class="fas fa-balance-scale mr-2"></i>Background Check — Application #{{ $application->application_id }}</h4>
        @if($latestPayment ?? null)
          @if(($latestPayment->status ?? '') === 'succeeded')
            <span class="badge badge-success">Paid</span>
          @elseif(($latestPayment->status ?? '') === 'failed')
            <span class="badge badge-danger">Failed</span>
          @else
            <span class="badge badge-secondary">{{ ucfirst($latestPayment->status) }}</span>
          @endif
          {{-- add/update by tanmay das 31-07-26: matches the invoice link already on
               landlord.background.index — was missing on this post-payment page --}}
          @if(($latestPayment->status ?? '') === 'succeeded')
            <a href="{{ \App\Support\AdminAccess::isPanelUser(auth()->user()) ? route('admin.payments.invoice.show', $latestPayment) : route('landlord.payments.invoice.show', $latestPayment) }}" class="badge badge-danger">
              <i class="far fa-file-alt mr-1"></i> View Invoice
            </a>
          @endif
        @endif
      </div>

      <a href="{{ \App\Support\AdminAccess::isPanelUser(auth()->user()) ? route('admin.background.pending.index') : route('landlord.dashboard') }}" class="bc-back-btn">
        <i class="fas fa-arrow-left mr-1"></i> Back to {{ \App\Support\AdminAccess::isPanelUser(auth()->user()) ? 'Pending List' : 'Dashboard' }}
      </a>
    </div>

    <div class="bc-card-body">
      <div class="bc-icon-halo">
        <i class="fas fa-check-circle"></i>
      </div>

      <h4 class="mb-3">Payment Successful</h4>

      <p class="bc-lead">
        Your payment has been successfully processed. Thank you for your payment. Our administration team
        will review your submission and get back to you within 3 business days with the next steps.
      </p>

      <div class="bc-stat-grid">
        <div class="bc-stat-tile">
          <div class="label">Application No.</div>
          <div class="value"><span class="application-no">{{ $application->application_id }}</span></div>
        </div>

        <div class="bc-stat-tile">
          <div class="label">Payment Status</div>
          <div class="value">
            @if(($latestPayment->status ?? '') === 'succeeded')
              <span class="badge badge-success">Paid</span>
            @elseif(($latestPayment->status ?? '') === 'failed')
              <span class="badge badge-danger">Failed</span>
            @elseif($latestPayment ?? null)
              <span class="badge badge-secondary">{{ ucfirst($latestPayment->status) }}</span>
            @else
              <span class="badge badge-light">—</span>
            @endif
          </div>
        </div>

        <div class="bc-stat-tile">
          <div class="label">Background Check Status</div>
          <div class="value">
            <span class="badge badge-warning">{{ ucfirst($application->landlord_background_check_status ?? 'pending') }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
