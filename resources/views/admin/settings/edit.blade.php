@extends('layouts.admin')
@section('title','Settings')

@section('content')
<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0"><i class="fas fa-cog mr-2"></i> Application Settings</h4>

    <form class="ml-auto" method="post" action="{{ route('admin.settings.test-mail') }}">
      @csrf
 <!--      <button class="btn btn-outline-secondary btn-sm" title="We’ll send a quick test to your From address">
        <i class="fas fa-paper-plane mr-1"></i> Send Test Email
      </button> -->
    </form>
  </div>

  <form method="post" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
    @csrf

    <div class="card-body">
      @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
      @if(session('error'))  <div class="alert alert-danger">{{ session('error') }}</div>@endif
      {{-- add/update by tanmay das 25-09-26: validation errors were never shown on this page, so a rejected save
           looked like nothing happened (the failing field is often on another tab) --}}
      @if($errors->any())
        <div class="alert alert-danger">
          <ul class="mb-0 pl-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
      @endif

      {{-- Tabs --}}
      <style>
        .tabs-scroll-container {
            position: relative;
            display: flex;
            align-items: center;
            /* add/update by tanmay das 19-10-26: no bottom line -- admin tabs are separate boxes now */
            margin-bottom: 1rem;
        }
        .tabs-scroll-container .nav-tabs {
            flex-wrap: nowrap;
            overflow-x: auto;
            overflow-y: hidden;
            scroll-behavior: smooth;
            -ms-overflow-style: none; /* IE and Edge */
            scrollbar-width: none; /* Firefox */
            border-bottom: none;
            margin-bottom: -1px;
        }
        .tabs-scroll-container .nav-tabs::-webkit-scrollbar {
            display: none;
        }
        .tabs-scroll-btn {
            background: #fff;
            border: 1px solid #dee2e6;
            border-bottom: none;
            color: #6c757d;
            cursor: pointer;
            padding: 0.5rem 0.75rem;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 42px;
        }
        .tabs-scroll-btn:hover {
            background: #f8f9fa;
            color: #495057;
        }
        .tabs-scroll-left {
            border-right: 1px solid #dee2e6;
            margin-right: 5px;
        }
        .tabs-scroll-right {
            border-left: 1px solid #dee2e6;
            margin-left: 5px;
        }
      </style>
      <div class="tabs-scroll-container">
        {{-- add/update by tanmay das 19-10-26: this page's own scroll arrows removed -- the site-wide tab-scroller.js
             already wraps the strip with its own pair, so the page showed four arrows. The JS below no-ops without them.
        <button type="button" class="tabs-scroll-btn tabs-scroll-left" id="scrollTabsLeft" title="Scroll Left">
          <i class="fas fa-chevron-left"></i>
        </button>
        --}}
        
        <ul class="nav nav-tabs" id="settingsTabs" role="tablist">
          <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tab-general" role="tab">Admins & Notifications</a></li>
          <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-canlii" role="tab">CANLII</a></li>
          <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-mail" role="tab">Email (SMTP)</a></li>
          <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-stripe" role="tab">Payments (Stripe)</a></li>
          {{-- add/update by tanmay das 12-12-26: own permission (admin.settings.credibled.update), see AdminAccess::MENUS --}}
          @if($canCredibled)
          <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-credibled" role="tab">Credibled API</a></li>
          @endif
          <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-tax" role="tab">Invoice Text</a></li>
          <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-tax-rates" role="tab">Tax Rates</a></li>
          <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-db" role="tab">Backup/Restore Database</a></li>
          <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-social" role="tab">Social Links</a></li>
          <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-maintenance" role="tab">Maintenance Mode</a></li>
          {{-- add/update by tanmay das 25-09-26 --}}
          <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-credit-score" role="tab">Credit Score</a></li>
          {{-- add/update by tanmay das 19-10-26 --}}
          <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-feedback" role="tab">Complaints &amp; Ratings</a></li>
          <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-branding" role="tab">Logo &amp; Favicon</a></li>{{-- add/update by tanmay das 01-11-26 --}}
          <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-faqs" role="tab">Manage FAQs</a></li>
        </ul>
        
        {{-- add/update by tanmay das 19-10-26: removed, see the left arrow above
        <button type="button" class="tabs-scroll-btn tabs-scroll-right" id="scrollTabsRight" title="Scroll Right">
          <i class="fas fa-chevron-right"></i>
        </button>
        --}}
      </div>

      <div class="tab-content pt-3">

        {{-- Admins & Notifications --}}
        {{-- add/update by tanmay das 01-08-26: laid out as 3 columns (col-md-4 each) --}}
        <div class="tab-pane fade show active" id="tab-general" role="tabpanel">
          <div class="form-row">
            <div class="form-group col-md-4">
              <label for="ADMIN_EMAILS">
                Admin Email Addresses
                <span class="text-muted small d-block">We’ll notify these emails about important events (e.g., complaints submitted).</span>
              </label>
              <input id="ADMIN_EMAILS" name="ADMIN_EMAILS" class="form-control"
                     placeholder="e.g. admin@company.com, manager@company.com"
                     value="{{ old('ADMIN_EMAILS',$ADMIN_EMAILS) }}">
              <div class="small text-muted mt-1">Separate multiple emails with commas.</div>
            </div>

            <div class="form-group col-md-4">
              <label for="CONTACT_FORM_EMAIL">
                Contact Form Email
                <span class="text-muted small d-block">Where the homepage "Contact Us" form messages are sent.</span>
              </label>
              <input id="CONTACT_FORM_EMAIL" name="CONTACT_FORM_EMAIL" type="email" class="form-control"
                     placeholder="e.g. contactus@assuredrent.com"
                     value="{{ old('CONTACT_FORM_EMAIL',$CONTACT_FORM_EMAIL) }}">
            </div>

            <div class="form-group col-md-4">
              <label for="SUPPORT_EMAIL">
                Support Mail
                <span class="text-muted small d-block">Used for customer support inquiries.</span>
              </label>
              <input id="SUPPORT_EMAIL" name="SUPPORT_EMAIL" type="email" class="form-control"
                     placeholder="e.g. support@assuredrent.com"
                     value="{{ old('SUPPORT_EMAIL',$SUPPORT_EMAIL) }}">
            </div>
          </div>
        </div>

        {{-- Legal (CANLII) --}}
        <div class="tab-pane fade" id="tab-canlii" role="tabpanel">

          <div class="form-row">
            <div class="form-group col-md-6">
              <label for="CANLII_KEY">
                CANLII API Key
                <span class="text-muted small d-block">Paste the API key issued to you by CANLII.</span>
              </label>
              <input id="CANLII_KEY" name="CANLII_KEY" class="form-control"
                     placeholder="e.g. 2ihH9G3n...E6"
                     value="{{ old('CANLII_KEY',$CANLII_KEY) }}">
              @error('CANLII_KEY')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
          </div>
        </div>

        {{-- Email (SMTP) --}}
        <div class="tab-pane fade" id="tab-mail" role="tabpanel">
       <!--    <div class="alert alert-light border mb-3">
            <strong>Tip:</strong> If you use Gmail, enable 2-Step Verification and create an
            <em>App Password</em>. Normal passwords won’t work with SMTP.
          </div> -->

          <div class="form-row">
            <div class="form-group col-md-3">
              <label for="MAIL_MAILER">Email Driver</label>
              <select id="MAIL_MAILER" name="MAIL_MAILER" class="form-control">
                @foreach(['smtp','log','array','sendmail','mailgun','postmark','ses'] as $drv)
                  <option value="{{ $drv }}" {{ $MAIL_MAILER===$drv?'selected':'' }}>{{ strtoupper($drv) }}</option>
                @endforeach
              </select>
            </div>
            <div class="form-group col-md-3">
              <label for="MAIL_HOST">SMTP Host</label>
              <input id="MAIL_HOST" name="MAIL_HOST" class="form-control"
                     placeholder="e.g. smtp.gmail.com"
                     value="{{ old('MAIL_HOST',$MAIL_HOST) }}">
            </div>
            <div class="form-group col-md-2">
              <label for="MAIL_PORT">SMTP Port</label>
              <input id="MAIL_PORT" name="MAIL_PORT" type="number" class="form-control"
                     placeholder="e.g. 587"
                     value="{{ old('MAIL_PORT',$MAIL_PORT) }}">
            </div>
            <div class="form-group col-md-2">
              <label for="MAIL_ENCRYPTION">Encryption</label>
              <select id="MAIL_ENCRYPTION" name="MAIL_ENCRYPTION" class="form-control">
                @foreach(['tls','ssl','null'] as $enc)
                  <option value="{{ $enc }}" {{ $MAIL_ENCRYPTION===$enc?'selected':'' }}>{{ strtoupper($enc) }}</option>
                @endforeach
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group col-md-4">
              <label for="MAIL_USERNAME">SMTP Username</label>
              <input id="MAIL_USERNAME" name="MAIL_USERNAME" class="form-control"
                     placeholder="Your email address or SMTP username"
                     value="{{ old('MAIL_USERNAME',$MAIL_USERNAME) }}">
            </div>
            <div class="form-group col-md-4">
              <label for="MAIL_PASSWORD">SMTP Password / App Password</label>
              <input id="MAIL_PASSWORD" name="MAIL_PASSWORD" type="password" class="form-control"
                     placeholder="Enter your SMTP or app password"
                     value="{{ old('MAIL_PASSWORD',$MAIL_PASSWORD) }}">
            </div>
            <div class="form-group col-md-4">
              <label for="MAIL_FROM_ADDRESS">
                From Email (Sender)
                <span class="text-muted small d-block">All emails will show this address as the sender.</span>
              </label>
              <input id="MAIL_FROM_ADDRESS" name="MAIL_FROM_ADDRESS" class="form-control"
                     placeholder="e.g. no-reply@yourdomain.com"
                     value="{{ old('MAIL_FROM_ADDRESS',$MAIL_FROM_ADDRESS) }}">
            </div>
          </div>

          <div class="form-group">
            <label for="MAIL_FROM_NAME">From Name</label>
            <input id="MAIL_FROM_NAME" name="MAIL_FROM_NAME" class="form-control"
                   placeholder="e.g. AssuredRent"
                   value="{{ old('MAIL_FROM_NAME',$MAIL_FROM_NAME) }}">
          </div>
        </div>

        {{-- Payments (Stripe) --}}
        <div class="tab-pane fade" id="tab-stripe" role="tabpanel">


          <div class="form-row">
            <div class="form-group col-md-6">
              <label for="STRIPE_PUBLIC_KEY">Stripe Publishable Key (Public)</label>
              <input id="STRIPE_PUBLIC_KEY" name="STRIPE_PUBLIC_KEY" class="form-control"
                     placeholder="pk_test_... or pk_live_..."
                     value="{{ old('STRIPE_PUBLIC_KEY',$STRIPE_PUBLIC_KEY) }}">
            </div>
            <div class="form-group col-md-6">
              <label for="STRIPE_SECRET_KEY">Stripe Secret Key (Private)</label>
              <input id="STRIPE_SECRET_KEY" name="STRIPE_SECRET_KEY" class="form-control"
                     placeholder="sk_test_... or sk_live_..."
                     value="{{ old('STRIPE_SECRET_KEY',$STRIPE_SECRET_KEY) }}">
            </div>
          </div>

          <div class="form-row">
            <div class="form-group col-md-6">
              <label for="STRIPE_WEBHOOK_SECRET">Stripe Webhook Secret</label>
              <input id="STRIPE_WEBHOOK_SECRET" name="STRIPE_WEBHOOK_SECRET" class="form-control"
                     placeholder="whsec_..."
                     value="{{ old('STRIPE_WEBHOOK_SECRET',$STRIPE_WEBHOOK_SECRET) }}">
            </div>
            <div class="form-group col-md-3">
              <label for="STRIPE_CURRENCY">
                Default Currency
                <span class="text-muted small d-block">Use a 3-letter code like CAD, USD, EUR.</span>
              </label>
              <input id="STRIPE_CURRENCY" name="STRIPE_CURRENCY" class="form-control"
                     placeholder="e.g. CAD"
                     value="{{ old('STRIPE_CURRENCY',$STRIPE_CURRENCY) }}">
            </div>
            <div class="form-group col-md-3">
              <label for="BACKGROUND_CHECK_AMOUNT_CENTS">
                Background Check Fee
                <span class="text-muted small d-block">For example, $9.99</span>
              </label>
              <input id="BACKGROUND_CHECK_AMOUNT_CENTS" name="BACKGROUND_CHECK_AMOUNT_CENTS" type="number" step="0.01" min="0" class="form-control"
                     placeholder="e.g. 9.99"
                     value="{{ old('BACKGROUND_CHECK_AMOUNT_CENTS',$BACKGROUND_CHECK_AMOUNT_CENTS) }}">
            </div>
            <div class="form-group col-md-3">
              <label for="KYC_CHECK_AMOUNT_CENTS">
                KYC Check Fee
                <span class="text-muted small d-block">For example, $9.99</span>
              </label>
              <input id="KYC_CHECK_AMOUNT_CENTS" name="KYC_CHECK_AMOUNT_CENTS" type="number" step="0.01" min="0" class="form-control"
                     placeholder="e.g. 9.99"
                     value="{{ old('KYC_CHECK_AMOUNT_CENTS',$KYC_CHECK_AMOUNT_CENTS) }}">
            </div>
            {{-- add/update by tanmay das 21-08-26: dedicated income-verification fee. Drives the
                 amount shown and charged on landlord/applications/{id}/financial-check. Kept in
                 this row (not its own) so it sits beside the KYC fee on the wrapped line. --}}
            <div class="form-group col-md-3">
              <label for="INCOME_VERIFICATION_AMOUNT_CENTS">
                Income Verification Fee
                <span class="text-muted small d-block">For example, $9.99</span>
              </label>
              <input id="INCOME_VERIFICATION_AMOUNT_CENTS" name="INCOME_VERIFICATION_AMOUNT_CENTS" type="number" step="0.01" min="0" class="form-control"
                     placeholder="e.g. 9.99"
                     value="{{ old('INCOME_VERIFICATION_AMOUNT_CENTS',$INCOME_VERIFICATION_AMOUNT_CENTS) }}"
                     aria-describedby="ivFeeHelp">
              <small id="ivFeeHelp" class="form-text text-muted">
                Leave <strong>0.00</strong> to use the Background check + KYC fee total.
              </small>
            </div>
          </div>

          {{-- add/update by tanmay das 11-12-26: Canadian Criminal Record Check (Credibled). The AssuredRent price is what
               the landlord sees and pays (plus tax); the Credibled cost is internal, stored on each check for records. --}}
          <h6 class="mt-3 mb-1 font-weight-bold">Canadian Criminal Record Check</h6>
          <p class="text-muted small mb-2">
            Landlords only ever see the AssuredRent price. Set a price above 0.00 to enable that level; the Credibled cost is
            for your records (margin) and is never shown to landlords. Amounts are before tax.
          </p>
          @php
            $crcFields = [
              'CRC_BASIC_AMOUNT_CENTS'            => ['Basic Check — AssuredRent Price', 'Charged to the landlord'],
              'CRC_ENHANCED_AMOUNT_CENTS'         => ['Enhanced Check — AssuredRent Price', 'Charged to the landlord'],
              'CRC_BASIC_CREDIBLED_COST_CENTS'    => ['Basic Check — Credibled Cost', 'Internal cost, records only'],
              'CRC_ENHANCED_CREDIBLED_COST_CENTS' => ['Enhanced Check — Credibled Cost', 'Internal cost, records only'],
            ];
          @endphp
          <div class="form-row">
            @foreach($crcFields as $crcKey => [$crcLabel, $crcHelp])
            <div class="form-group col-md-3">
              <label for="{{ $crcKey }}">
                {{ $crcLabel }}
                <span class="text-muted small d-block">{{ $crcHelp }}</span>
              </label>
              <input id="{{ $crcKey }}" name="{{ $crcKey }}" type="number" step="0.01" min="0" class="form-control"
                     placeholder="e.g. 49.99"
                     value="{{ old($crcKey, $crcFees[$crcKey] ?? '0.00') }}">
              @error($crcKey)<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            @endforeach
          </div>

          {{-- add/update by tanmay das 22-12-26: Rent Payment Reporting (FrontLobby) fee charged to the landlord per report --}}
          <h6 class="mt-3 mb-1 font-weight-bold">Rent Payment Reporting</h6>
          <p class="text-muted small mb-2">
            Fee the landlord pays (plus tax) for each rent payment report filed to FrontLobby. Set a fee above 0.00 to enable payment.
          </p>
          <div class="form-row">
            <div class="form-group col-md-3">
              <label for="RENT_REPORTING_AMOUNT_CENTS">
                Rent Payment Reporting Fee
                <span class="text-muted small d-block">Charged to the landlord, before tax</span>
              </label>
              <input id="RENT_REPORTING_AMOUNT_CENTS" name="RENT_REPORTING_AMOUNT_CENTS" type="number" step="0.01" min="0" class="form-control"
                     placeholder="e.g. 19.99"
                     value="{{ old('RENT_REPORTING_AMOUNT_CENTS', $RENT_REPORTING_AMOUNT_CENTS ?? '0.00') }}">
              @error('RENT_REPORTING_AMOUNT_CENTS')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            {{-- add/update by tanmay das 22-12-26: grace period after the rent due date --}}
            <div class="form-group col-md-3">
              <label for="RENT_REPORTING_GRACE_DAYS">
                Rent Payment Grace Period (days)
                <span class="text-muted small d-block">After each rent due date</span>
              </label>
              <input id="RENT_REPORTING_GRACE_DAYS" name="RENT_REPORTING_GRACE_DAYS" type="number" step="1" min="0" max="60" class="form-control"
                     placeholder="7" value="{{ old('RENT_REPORTING_GRACE_DAYS', $RENT_REPORTING_GRACE_DAYS ?? 7) }}" aria-describedby="rprGraceHelp">
              <small id="rprGraceHelp" class="form-text text-muted">The landlord can report a missed month only until the grace period ends; after that the month is recorded as paid automatically.</small>
              @error('RENT_REPORTING_GRACE_DAYS')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
          </div>
        </div>

        {{-- add/update by tanmay das 12-12-26: Credibled API credentials, only for roles with admin.settings.credibled.update.
             Saved in the settings table (secrets encrypted); anything left blank falls back to the CREDIBLED_* values in .env.
             This tab sits inside the page's outer settings <form>, so its fields belong to #credibledSettingsForm (rendered
             after the outer form) via the form="" attribute and are never posted with the main "Save Settings". --}}
        @if($canCredibled)
        <div class="tab-pane fade" id="tab-credibled" role="tabpanel">
          <h6 class="mb-1 font-weight-bold">Credibled (Criminal Record Check)</h6>
          <p class="text-muted small mb-2">
            API credentials for Credibled. Leave a field blank to use the value from the server's .env file.
            Currently in use: <strong>{{ $credibledActiveEnv ?: 'sandbox' }}</strong>
            @if($credibledActiveBaseUrl) &middot; <code>{{ $credibledActiveBaseUrl }}</code>@endif
          </p>
          <div class="form-row">
            <div class="form-group col-md-3">
              <label for="CREDIBLED_ENV">
                Environment
                <span class="text-muted small d-block">Sandbox keys start with sb_</span>
              </label>
              <select id="CREDIBLED_ENV" name="CREDIBLED_ENV" class="form-control" form="credibledSettingsForm">
                <option value="" @selected(old('CREDIBLED_ENV', $CREDIBLED_ENV) === '')>Use .env value</option>
                <option value="sandbox" @selected(old('CREDIBLED_ENV', $CREDIBLED_ENV) === 'sandbox')>Sandbox</option>
                <option value="production" @selected(old('CREDIBLED_ENV', $CREDIBLED_ENV) === 'production')>Production</option>
              </select>
              @error('CREDIBLED_ENV')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="form-group col-md-9">
              <label for="CREDIBLED_BASE_URL">
                API Base URL
                <span class="text-muted small d-block">Leave blank to use the .env value.</span>
              </label>
              <input id="CREDIBLED_BASE_URL" name="CREDIBLED_BASE_URL" type="url" class="form-control" form="credibledSettingsForm"
                     placeholder="https://api.credibled.com/api/external/v1/"
                     value="{{ old('CREDIBLED_BASE_URL', $CREDIBLED_BASE_URL) }}">
              @error('CREDIBLED_BASE_URL')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
          </div>
          @php
            $credibledSecretFields = [
              'CREDIBLED_API_KEY'        => ['API Key', 'sb_... (sandbox) or live key'],
              'CREDIBLED_WEBHOOK_SECRET' => ['Webhook Secret', 'Webhook signing secret'],
            ];
          @endphp
          <div class="form-row">
            @foreach($credibledSecretFields as $credKey => [$credLabel, $credPlaceholder])
            <div class="form-group col-md-6">
              <label for="{{ $credKey }}">
                {{ $credLabel }}
                <span class="text-muted small d-block">
                  @if(!empty($credibledSecretSaved[$credKey]))
                    A value is saved. Leave blank to keep it.
                  @else
                    Not saved here, the .env value is used.
                  @endif
                </span>
              </label>
              <input id="{{ $credKey }}" name="{{ $credKey }}" type="password" class="form-control" form="credibledSettingsForm"
                     autocomplete="new-password" placeholder="{{ !empty($credibledSecretSaved[$credKey]) ? '••••••••' : $credPlaceholder }}"
                     value="">
              @error($credKey)<div class="text-danger small">{{ $message }}</div>@enderror
              @if(!empty($credibledSecretSaved[$credKey]))
                <div class="form-check mt-2">
                  <input class="form-check-input" type="checkbox" name="clear_{{ $credKey }}" value="1" id="clear_{{ $credKey }}" form="credibledSettingsForm">
                  <label for="clear_{{ $credKey }}" class="form-check-label">Remove the saved value and use .env</label>
                </div>
              @endif
            </div>
            @endforeach
          </div>
          <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-primary" form="credibledSettingsForm">
              <i class="fas fa-save mr-1"></i> Save Credibled Settings
            </button>
          </div>
        </div>
        @endif

        {{-- Invoice Text --}}
        <div class="tab-pane fade" id="tab-tax" role="tabpanel">

          <div class="form-row">
            <div class="form-group col-md-3">
              <label for="HST_RATE">
                HST Rate (Decimal)
                <span class="text-muted small d-block">Use a decimal value. Example: 0.13 for 13%.</span>
              </label>
              <input id="HST_RATE" name="HST_RATE" type="number" step="0.0001" class="form-control"
                     placeholder="e.g. 0.13"
                     value="{{ old('HST_RATE',$HST_RATE) }}">
            </div>
            <div class="form-group col-md-3">
              <label for="HST_TAX_INCLUSIVE">
                Prices Include HST?
                <span class="text-muted small d-block">Choose “Yes” if your prices already include tax.</span>
              </label>
              <select id="HST_TAX_INCLUSIVE" name="HST_TAX_INCLUSIVE" class="form-control">
                <option value="0" {{ !$HST_TAX_INCLUSIVE?'selected':'' }}>No</option>
                <option value="1" {{ $HST_TAX_INCLUSIVE?'selected':'' }}>Yes</option>
              </select>
            </div>
            <div class="form-group col-md-6">
              <label for="INVOICE_ISSUER_LINE">
                Invoice Footer Line
                <span class="text-muted small d-block">Shown at the bottom of invoices. Company + address works well.</span>
              </label>
              <input id="INVOICE_ISSUER_LINE" name="INVOICE_ISSUER_LINE" class="form-control"
                     placeholder='e.g. "Invoice issued by AssuredRent ..."'
                     value="{{ old('INVOICE_ISSUER_LINE',$INVOICE_ISSUER_LINE) }}">
            </div>
          </div>
        </div>
        
        {{-- add/update by tanmay das 29-07-26: Tax Rates -- read-only view of canada_tax_rates,
             the table CanadaTaxService uses to calculate the background-check invoice tax
             breakdown per rental property province. Edited via DB/migration, not this form. --}}
        <div class="tab-pane fade" id="tab-tax-rates" role="tabpanel">
          <div class="alert alert-light border small mb-3">
            <i class="fas fa-info-circle mr-1"></i>
            Reference data used to calculate GST/HST/QST/PST/RST on background-check invoices, based on the rental property's province.
            This list is view-only here — edit it directly in the database if a rate changes.
          </div>
          <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
              <thead class="thead-dark">
                <tr>
                  <th>Province / Territory</th>
                  <th>Code</th>
                  <th class="text-right">HST</th>
                  <th class="text-right">GST</th>
                  <th class="text-right">QST</th>
                  <th class="text-right">PST</th>
                  <th class="text-right">RST</th>
                </tr>
              </thead>
              <tbody>
                @forelse($taxRates as $rate)
                  <tr>
                    <td>{{ $rate->province_territory }}</td>
                    <td>{{ $rate->code }}</td>
                    <td class="text-right">{{ $rate->hst > 0 ? rtrim(rtrim(number_format($rate->hst, 2), '0'), '.').'%' : '—' }}</td>
                    <td class="text-right">{{ $rate->gst > 0 ? rtrim(rtrim(number_format($rate->gst, 2), '0'), '.').'%' : '—' }}</td>
                    <td class="text-right">{{ $rate->qst > 0 ? rtrim(rtrim(number_format($rate->qst, 3), '0'), '.').'%' : '—' }}</td>
                    <td class="text-right">{{ $rate->pst > 0 ? rtrim(rtrim(number_format($rate->pst, 2), '0'), '.').'%' : '—' }}</td>
                    <td class="text-right">{{ $rate->rst > 0 ? rtrim(rtrim(number_format($rate->rst, 2), '0'), '.').'%' : '—' }}</td>
                  </tr>
                @empty
                  <tr><td colspan="7" class="text-center text-muted">No tax rate rows found.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

        {{-- Backup/Restore Database --}}
        {{-- add/update by tanmay das 01-08-26: was an iframe-triggered download with a
             plain spinner (no real progress) -- now fetches the file via JS, tracking
             bytes received against the Content-Length header for an actual percentage,
             then saves the assembled Blob and shows a success message. --}}
        <div class="tab-pane fade" id="tab-db" role="tabpanel">

            <div class="border rounded p-3 mb-3" style="max-width:560px;background:#f8f9fc;">
                <h5 class="mb-1"><i class="fas fa-database mr-1 text-primary"></i> Backup Database</h5>
                <p class="text-muted small mb-3">
                    Download a full SQL export of the current database (structure + data) — useful to keep
                    on hand before making major changes, or to restore from later.
                </p>

                <button type="button" class="btn btn-outline-primary" id="backupDownloadBtn"
                        onclick="downloadBackup(); return false;">
                    <i class="fas fa-download mr-1"></i> Backup Database
                </button>

                <div id="backup-progress-wrap" class="mt-3" style="display:none;">
                    <div class="progress" style="height:20px;">
                        <div id="backup-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                             role="progressbar" style="width:0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
                    </div>
                    <div id="backup-progress-label" class="small text-muted mt-1"></div>
                </div>

                <div id="backup-success" class="alert alert-success mt-3 mb-0" style="display:none;">
                    <i class="fas fa-check-circle mr-1"></i> Backup downloaded successfully!
                </div>
                <div id="backup-error" class="alert alert-danger mt-3 mb-0" style="display:none;"></div>
            </div>

            <script>
            // add/update by tanmay das 01-08-26: uses the File System Access API
            // (showSaveFilePicker) so the browser asks where to save the backup, instead
            // of silently dropping it in the default Downloads folder. Chrome/Edge only --
            // Firefox/Safari don't support it, so those fall back to the old silent-save
            // behavior via a normal <a download> click.
            async function downloadBackup() {
                var btn = document.getElementById('backupDownloadBtn');
                var wrap = document.getElementById('backup-progress-wrap');
                var bar = document.getElementById('backup-progress-bar');
                var label = document.getElementById('backup-progress-label');
                var successBox = document.getElementById('backup-success');
                var errorBox = document.getElementById('backup-error');
                var suggestedName = 'database_backup_{{ now()->format("Ymd_His") }}.sql';

                successBox.style.display = 'none';
                errorBox.style.display = 'none';

                // Ask where to save FIRST (must happen directly off the click, before any
                // other await, or Chrome rejects it as not being a user gesture anymore).
                var fileHandle = null;
                if (window.showSaveFilePicker) {
                    try {
                        fileHandle = await window.showSaveFilePicker({
                            suggestedName: suggestedName,
                            types: [{ description: 'SQL Backup File', accept: { 'application/sql': ['.sql'] } }]
                        });
                    } catch (err) {
                        if (err.name === 'AbortError') return; // user closed the dialog
                        errorBox.textContent = 'Could not open the save dialog: ' + err.message;
                        errorBox.style.display = 'block';
                        return;
                    }
                }

                bar.style.width = '0%';
                bar.setAttribute('aria-valuenow', 0);
                bar.textContent = '0%';
                label.textContent = 'Starting backup…';
                wrap.style.display = 'block';
                btn.classList.add('disabled');

                try {
                    var response = await fetch("{{ route('admin.backup.download') }}", { credentials: 'same-origin' });
                    if (!response.ok) {
                        throw new Error('Server returned ' + response.status);
                    }

                    var contentLength = response.headers.get('Content-Length');
                    var total = contentLength ? parseInt(contentLength, 10) : 0;
                    var loaded = 0;
                    var reader = response.body.getReader();

                    // Stream straight to the chosen file when possible; otherwise buffer
                    // into memory and hand it to <a download> at the end.
                    var writable = fileHandle ? await fileHandle.createWritable() : null;
                    var chunks = writable ? null : [];

                    while (true) {
                        var result = await reader.read();
                        if (result.done) break;

                        loaded += result.value.length;

                        if (writable) {
                            await writable.write(result.value);
                        } else {
                            chunks.push(result.value);
                        }

                        if (total > 0) {
                            var pct = Math.min(100, Math.round((loaded / total) * 100));
                            bar.style.width = pct + '%';
                            bar.setAttribute('aria-valuenow', pct);
                            bar.textContent = pct + '%';
                            label.textContent = formatBytes(loaded) + ' of ' + formatBytes(total);
                        } else {
                            // no Content-Length available -- show bytes downloaded so far instead of a %
                            label.textContent = formatBytes(loaded) + ' downloaded…';
                        }
                    }

                    bar.style.width = '100%';
                    bar.setAttribute('aria-valuenow', 100);
                    bar.textContent = '100%';
                    label.textContent = 'Finalizing…';

                    if (writable) {
                        await writable.close();
                    } else {
                        var blob = new Blob(chunks, { type: response.headers.get('Content-Type') || 'application/sql' });
                        var url = window.URL.createObjectURL(blob);
                        var a = document.createElement('a');
                        a.href = url;
                        a.download = suggestedName;
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        window.URL.revokeObjectURL(url);
                    }

                    wrap.style.display = 'none';
                    successBox.style.display = 'block';
                    btn.classList.remove('disabled');
                } catch (err) {
                    wrap.style.display = 'none';
                    errorBox.textContent = 'Backup failed: ' + err.message;
                    errorBox.style.display = 'block';
                    btn.classList.remove('disabled');
                }
            }

            function formatBytes(bytes) {
                if (bytes < 1024) return bytes + ' B';
                if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            }
            </script>

            {{-- Restore Database --}}
            {{-- add/update by tanmay das 01-08-26: uploads a .sql file and replaces the
                 entire live database with it (every table is dropped and recreated from
                 the file server-side -- see DatabaseBackupController::restore()). This is
                 destructive and irreversible, so it's gated behind a type-to-confirm
                 SweetAlert2 dialog rather than a plain confirm. Submitted via fetch(), not
                 a nested <form>, since this whole tab already sits inside the page's outer
                 settings <form> and HTML doesn't allow nested forms. --}}
            <div class="border border-danger rounded p-3" style="max-width:560px;background:#fdf4f5;">
                <h5 class="mb-1 text-danger"><i class="fas fa-exclamation-triangle mr-1"></i> Restore Database</h5>
                <p class="text-muted small mb-3">
                    Restoring will permanently <strong>replace the entire current database</strong> with the contents
                    of the uploaded <code>.sql</code> file. This cannot be undone. Only restore a file you trust
                    (ideally one generated by the Backup Database option above). Max file size 40&nbsp;MB.
                </p>

                <div class="d-flex flex-wrap align-items-start">
                    <div class="custom-file mr-2 mb-2" style="max-width:320px;">
                        <input type="file" class="custom-file-input" id="restoreFileInput" accept=".sql">
                        <label class="custom-file-label" for="restoreFileInput" id="restoreFileLabel">Choose .sql File…</label>
                    </div>
                    <button type="button" class="btn btn-outline-danger mb-2" id="restoreBtn" onclick="restoreBackup(); return false;" disabled>
                        <i class="fas fa-upload mr-1"></i> Restore Database
                    </button>
                </div>

                <div id="restore-progress-wrap" class="mt-2" style="display:none;">
                    <div class="progress" style="height:20px;">
                        <div id="restore-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-danger"
                             role="progressbar" style="width:100%;">Restoring…</div>
                    </div>
                </div>

                <div id="restore-success" class="alert alert-success mt-3 mb-0" style="display:none;">
                    <i class="fas fa-check-circle mr-1"></i> Database restored successfully.
                </div>
                <div id="restore-error" class="alert alert-danger mt-3 mb-0" style="display:none;"></div>
            </div>

            <script>
            (function () {
                var input = document.getElementById('restoreFileInput');
                var label = document.getElementById('restoreFileLabel');
                var btn = document.getElementById('restoreBtn');

                input.addEventListener('change', function () {
                    var file = input.files[0];
                    label.textContent = file ? file.name : 'Choose .sql file…';
                    btn.disabled = !file;
                });
            })();

            async function restoreBackup() {
                var input = document.getElementById('restoreFileInput');
                var btn = document.getElementById('restoreBtn');
                var wrap = document.getElementById('restore-progress-wrap');
                var successBox = document.getElementById('restore-success');
                var errorBox = document.getElementById('restore-error');
                var file = input.files[0];

                successBox.style.display = 'none';
                errorBox.style.display = 'none';

                if (!file) return;
                if (!file.name.toLowerCase().endsWith('.sql')) {
                    errorBox.textContent = 'Please choose a .sql file.';
                    errorBox.style.display = 'block';
                    return;
                }

                var confirmResult = await Swal.fire({
                    title: 'Restore database?',
                    html: 'This will <strong>permanently delete and replace all current data</strong> with the contents of<br><code>' + file.name + '</code><br><br>Type <strong>RESTORE</strong> to confirm.',
                    icon: 'warning',
                    input: 'text',
                    inputPlaceholder: 'RESTORE',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, restore now',
                    confirmButtonColor: '#dc3545',
                    cancelButtonText: 'Cancel',
                    preConfirm: function (value) {
                        if (value !== 'RESTORE') {
                            Swal.showValidationMessage('You must type RESTORE exactly to confirm.');
                        }
                        return value;
                    }
                });

                if (!confirmResult.isConfirmed) return;

                btn.disabled = true;
                wrap.style.display = 'block';

                var formData = new FormData();
                formData.append('backup_file', file);
                formData.append('_token', '{{ csrf_token() }}');

                try {
                    var response = await fetch("{{ route('admin.backup.restore') }}", {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: formData
                    });

                    var contentType = response.headers.get('Content-Type') || '';
                    var payload = contentType.includes('application/json') ? await response.json() : null;

                    wrap.style.display = 'none';

                    if (response.ok) {
                        successBox.style.display = 'block';
                        input.value = '';
                        document.getElementById('restoreFileLabel').textContent = 'Choose .sql file…';
                    } else {
                        var message = (payload && (payload.message || (payload.errors && Object.values(payload.errors)[0][0])))
                            || ('Server returned ' + response.status);
                        errorBox.textContent = 'Restore failed: ' + message;
                        errorBox.style.display = 'block';
                    }
                } catch (err) {
                    wrap.style.display = 'none';
                    errorBox.textContent = 'Restore failed: ' + err.message;
                    errorBox.style.display = 'block';
                } finally {
                    btn.disabled = !input.files[0];
                }
            }
            </script>

        </div>

        {{-- Social Links --}}
        {{-- add/update by tanmay das 01-08-26: shown as icon links in the shared admin
             footer partial (layouts/partials/footer.blade.php) --}}
        <div class="tab-pane fade" id="tab-social" role="tabpanel">
          <div class="form-row">
            <div class="form-group col-md-4">
              <label for="SOCIAL_FACEBOOK_URL"><i class="fab fa-facebook mr-1 text-primary"></i> Facebook URL</label>
              <input id="SOCIAL_FACEBOOK_URL" name="SOCIAL_FACEBOOK_URL" class="form-control"
                     placeholder="https://facebook.com/yourpage"
                     value="{{ old('SOCIAL_FACEBOOK_URL',$SOCIAL_FACEBOOK_URL) }}">
            </div>
            <div class="form-group col-md-4">
              <label for="SOCIAL_LINKEDIN_URL"><i class="fab fa-linkedin mr-1 text-primary"></i> LinkedIn URL</label>
              <input id="SOCIAL_LINKEDIN_URL" name="SOCIAL_LINKEDIN_URL" class="form-control"
                     placeholder="https://linkedin.com/company/yourcompany"
                     value="{{ old('SOCIAL_LINKEDIN_URL',$SOCIAL_LINKEDIN_URL) }}">
            </div>
            <div class="form-group col-md-4">
              <label for="SOCIAL_TWITTER_URL"><i class="fab fa-twitter mr-1 text-primary"></i> Twitter URL</label>
              <input id="SOCIAL_TWITTER_URL" name="SOCIAL_TWITTER_URL" class="form-control"
                     placeholder="https://twitter.com/yourhandle"
                     value="{{ old('SOCIAL_TWITTER_URL',$SOCIAL_TWITTER_URL) }}">
            </div>
            <div class="form-group col-md-4">
              <label for="SOCIAL_INSTAGRAM_URL"><i class="fab fa-instagram mr-1 text-primary"></i> Instagram URL</label>
              <input id="SOCIAL_INSTAGRAM_URL" name="SOCIAL_INSTAGRAM_URL" class="form-control"
                     placeholder="https://instagram.com/yourhandle"
                     value="{{ old('SOCIAL_INSTAGRAM_URL',$SOCIAL_INSTAGRAM_URL) }}">
            </div>
            <div class="form-group col-md-4">
              <label for="SOCIAL_YOUTUBE_URL"><i class="fab fa-youtube mr-1 text-primary"></i> YouTube URL</label>
              <input id="SOCIAL_YOUTUBE_URL" name="SOCIAL_YOUTUBE_URL" class="form-control"
                     placeholder="https://youtube.com/@yourchannel"
                     value="{{ old('SOCIAL_YOUTUBE_URL',$SOCIAL_YOUTUBE_URL) }}">
            </div>
            <div class="form-group col-md-4">
              <label for="SOCIAL_WHATSAPP_NUMBER"><i class="fab fa-whatsapp mr-1 text-success"></i> WhatsApp Number</label>
              <input id="SOCIAL_WHATSAPP_NUMBER" name="SOCIAL_WHATSAPP_NUMBER" class="form-control"
                     placeholder="e.g. 15551234567"
                     value="{{ old('SOCIAL_WHATSAPP_NUMBER',$SOCIAL_WHATSAPP_NUMBER ?? '') }}">
            </div>
          </div>
          <div class="small text-muted">Leave blank (or "#") to hide a link's real destination — the icon still shows, linking to "#".</div>
        </div>

        {{-- Maintenance Mode --}}
        {{-- add/update by tanmay das 01-08-26: when enabled, every route shows the
             maintenance page except the admin panel (/admin/*) and the admin login page,
             so an admin can still log in and turn it back off --}}
        <div class="tab-pane fade" id="tab-maintenance" role="tabpanel">
          <div class="form-row">
            <div class="form-group col-md-4">
              <label for="MAINTENANCE_MODE">
                Maintenance Mode
                <span class="text-muted small d-block">When enabled, all visitors see the maintenance page — only the admin panel stays accessible.</span>
              </label>
              <select id="MAINTENANCE_MODE" name="MAINTENANCE_MODE" class="form-control">
                <option value="0" {{ !$MAINTENANCE_MODE?'selected':'' }}>Off</option>
                <option value="1" {{ $MAINTENANCE_MODE?'selected':'' }}>On</option>
              </select>
            </div>
            <div class="form-group col-md-8">
              <label for="MAINTENANCE_MESSAGE">
                Maintenance Message
                <span class="text-muted small d-block">Shown to visitors on the maintenance page.</span>
              </label>
              <textarea id="MAINTENANCE_MESSAGE" name="MAINTENANCE_MESSAGE" class="form-control" rows="2">{{ old('MAINTENANCE_MESSAGE',$MAINTENANCE_MESSAGE) }}</textarea>
            </div>
          </div>
          @if($MAINTENANCE_MODE)
            <div class="alert alert-warning mb-0">
              <i class="fas fa-exclamation-triangle mr-1"></i> Maintenance mode is currently <strong>ON</strong>. The site is showing the maintenance page to everyone except admins.
            </div>
          @endif
        </div>

        {{-- add/update by tanmay das 25-09-26: tenant step 3 "Credit Score" -- the scale the score is out of
             and the credit bureaus a tenant can say it was checked with --}}
        <div class="tab-pane fade" id="tab-credit-score" role="tabpanel">
          <div class="form-row">
            <div class="form-group col-md-4">
              <label for="CREDIT_SCORE_MAX">
                Maximum Credit Score
                <span class="text-muted small d-block">Shown to tenants as "[score] / {{ $CREDIT_SCORE_MAX }}". A tenant's score can't exceed it.</span>
              </label>
              <input type="number" id="CREDIT_SCORE_MAX" name="CREDIT_SCORE_MAX" class="form-control @error('CREDIT_SCORE_MAX') is-invalid @enderror"
                     min="1" max="65535" step="1" value="{{ old('CREDIT_SCORE_MAX', $CREDIT_SCORE_MAX) }}">
              @error('CREDIT_SCORE_MAX')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="form-group col-md-8">
              <label for="CREDIT_SCORE_PROVIDERS">
                Credit Score Companies
                <span class="text-muted small d-block">One per line. Tenants pick one of these as the company that checked their credit score.</span>
              </label>
              <textarea id="CREDIT_SCORE_PROVIDERS" name="CREDIT_SCORE_PROVIDERS" rows="6"
                        class="form-control @error('CREDIT_SCORE_PROVIDERS') is-invalid @enderror">{{ old('CREDIT_SCORE_PROVIDERS', $CREDIT_SCORE_PROVIDERS) }}</textarea>
              @error('CREDIT_SCORE_PROVIDERS')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
          </div>
          <p class="text-muted small mb-0">
            <i class="fas fa-info-circle mr-1"></i> Changing these doesn't alter scores tenants have already saved: each profile keeps the maximum and company it was saved with.
          </p>
        </div>

        {{-- add/update by tanmay das 19-10-26: when tenant and landlord may rate each other / file a complaint --}}
        <div class="tab-pane fade" id="tab-feedback" role="tabpanel">
          <div class="form-row">
            <div class="form-group col-md-4">
              <label for="FEEDBACK_WAIT_MONTHS">
                Waiting period (months)
                <span class="text-muted small d-block">How long after the final move-in date the tenant and the landlord can rate each other or file a complaint. 0 = straight after move-in.</span>
              </label>
              <div class="input-group">
                <input type="number" id="FEEDBACK_WAIT_MONTHS" name="FEEDBACK_WAIT_MONTHS"
                       class="form-control @error('FEEDBACK_WAIT_MONTHS') is-invalid @enderror"
                       min="0" max="60" step="1" required value="{{ old('FEEDBACK_WAIT_MONTHS', $FEEDBACK_WAIT_MONTHS) }}">
                <div class="input-group-append"><span class="input-group-text">months</span></div>
                @error('FEEDBACK_WAIT_MONTHS')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
            </div>
          </div>
          <p class="text-muted small mb-0">
            <i class="fas fa-info-circle mr-1"></i> Applies to both sides (tenant &rarr; landlord and landlord &rarr; tenant) and to every tenancy, including ones already running. Ratings and complaints already submitted are not affected.
          </p>
        </div>

        {{-- add/update by tanmay das 01-11-26: Logo & Favicon (was an unfinished, commented-out tab) --}}
        @php
          $__logoCustom = \App\Support\Settings::brandingPath('SITE_LOGO_URL');
          $__favCustom  = \App\Support\Settings::brandingPath('SITE_FAVICON_URL');
        @endphp
        <div class="tab-pane fade" id="tab-branding" role="tabpanel">
          <p class="text-muted">Used across the whole site: public homepage, login/register pages, the dashboard sidebar and invoices. Leave empty to keep the current file.</p>

          <div class="mb-4">
            <label class="d-block mb-2 font-weight-bold" for="siteLogoFile">Site Logo</label>
            <div class="branding-row">
              <div class="branding-preview branding-preview-logo">
                <img src="{{ \App\Support\Settings::logoUrl() }}" alt="Current site logo" id="siteLogoPreview">
              </div>
              <div>
                <input type="file" class="form-control-file @error('SITE_LOGO_FILE') is-invalid @enderror" name="SITE_LOGO_FILE" id="siteLogoFile" accept=".png,.jpg,.jpeg,.webp" data-preview="siteLogoPreview">
                @error('SITE_LOGO_FILE')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <div class="small text-muted mt-1">PNG, JPG or WEBP, up to 2 MB. A wide logo on a transparent background works best (about 300 × 100 px or larger).</div>
                @if($__logoCustom)
                  <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="removeLogo">
                    <label for="removeLogo" class="form-check-label">Remove the uploaded logo and use the default</label>
                  </div>
                @else
                  <div class="small text-muted mt-1"><i class="fas fa-info-circle"></i> Showing the default logo.</div>
                @endif
              </div>
            </div>
          </div>

          <div>
            <label class="d-block mb-2 font-weight-bold" for="siteFaviconFile">Favicon</label>
            <div class="branding-row">
              <div class="branding-preview branding-preview-fav">
                <img src="{{ \App\Support\Settings::faviconUrl() }}" alt="Current favicon" id="siteFaviconPreview">
              </div>
              <div>
                <input type="file" class="form-control-file @error('SITE_FAVICON_FILE') is-invalid @enderror" name="SITE_FAVICON_FILE" id="siteFaviconFile" accept=".png,.ico" data-preview="siteFaviconPreview">
                @error('SITE_FAVICON_FILE')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <div class="small text-muted mt-1">The small icon in the browser tab. PNG or ICO, up to 512 KB, square (32 × 32 or 64 × 64 px).</div>
                @if($__favCustom)
                  <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="remove_favicon" value="1" id="removeFavicon">
                    <label for="removeFavicon" class="form-check-label">Remove the uploaded favicon and use the default</label>
                  </div>
                @else
                  <div class="small text-muted mt-1"><i class="fas fa-info-circle"></i> Showing the default favicon.</div>
                @endif
              </div>
            </div>
          </div>

          <style>
            .branding-row { display: flex; flex-direction: row; flex-wrap: wrap; align-items: flex-start; gap: 1rem; }
            .branding-preview { border: 1px dashed #cbd2d9; border-radius: 8px; background: #fafafa; display: flex; align-items: center; justify-content: center; }
            .branding-preview-logo { width: 220px; height: 90px; }
            .branding-preview-logo img { max-width: 200px; max-height: 76px; }
            .branding-preview-fav { width: 72px; height: 72px; }
            .branding-preview-fav img { max-width: 48px; max-height: 48px; }
          </style>
          <script>
            document.querySelectorAll('#tab-branding input[type=file][data-preview]').forEach(function (input) {
              input.addEventListener('change', function () {
                var img = document.getElementById(input.dataset.preview);
                if (input.files && input.files[0] && /^image\//.test(input.files[0].type)) {
                  if (img.dataset.blob) URL.revokeObjectURL(img.dataset.blob);
                  img.dataset.blob = URL.createObjectURL(input.files[0]);
                  img.src = img.dataset.blob;
                }
              });
            });
          </script>
        </div>

        {{-- Chatbot FAQs --}}
        <div class="tab-pane fade" id="tab-faqs" role="tabpanel">
          <div class="mb-4">
            <h5>Import FAQs (CSV)</h5>
            <p class="text-muted small">Upload a CSV file with columns: <strong>Category, Question, Answer, Keywords (comma separated)</strong>. Note: Row 1 is treated as the header and skipped.</p>
            <input type="file" name="faq_import_file" accept=".csv,.txt" class="form-control-file">
          </div>

          <hr>

          <div class="d-flex justify-content-between align-items-center mb-3 mt-3">
            <h5 class="mb-0">Current FAQs</h5>
            <button type="button" class="btn btn-sm btn-primary" id="btn-add-faq">
              <i class="fas fa-plus mr-1"></i> Add New FAQ
            </button>
          </div>
          <div class="table-responsive">
            <table class="table table-bordered table-striped" style="font-size: 14px;">
              <thead class="thead-light">
                <tr>
                  <th>ID</th>
                  <th>Category</th>
                  <th>Question</th>
                  <th>Keywords</th>
                  <th class="text-center">Action</th>
                </tr>
              </thead>
              <tbody>
                @forelse($chatbotFaqs ?? [] as $faq)
                <tr>
                  <td>{{ $faq->id }}</td>
                  <td>{{ $faq->category }}</td>
                  <td>{{ $faq->question }}</td>
                  <td>{{ implode(', ', $faq->keywords ?? []) }}</td>
                  <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-info edit-faq-btn" 
                      data-id="{{ $faq->id }}"
                      data-category="{{ $faq->category }}"
                      data-question="{{ $faq->question }}"
                      data-answer="{{ $faq->answer }}"
                      data-keywords="{{ implode(', ', $faq->keywords ?? []) }}"
                      title="Edit FAQ">
                      <i class="fas fa-edit"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger delete-faq-btn" data-id="{{ $faq->id }}" title="Delete FAQ">
                      <i class="fas fa-trash"></i>
                    </button>
                  </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted">No FAQs found.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          <div class="mt-3 d-flex justify-content-center">
            {{ $chatbotFaqs->appends(['tab' => 'faqs'])->links() }}
          </div>
        </div>

      </div> {{-- /tab-content --}}
    </div> {{-- /card-body --}}

    {{-- add/update by tanmay das 29-07-26: id so the script below can hide this on the read-only Tax Rates tab --}}
    <div class="card-footer d-flex justify-content-end" id="settingsSaveFooter">
      <button class="btn btn-primary">
        <i class="fas fa-save mr-1"></i> Save Settings
      </button>
    </div>
  </form>

  {{-- add/update by tanmay das 12-12-26: the Credibled tab's own form (fields attach with form="credibledSettingsForm") --}}
  @if($canCredibled)
  <form id="credibledSettingsForm" method="post" action="{{ route('admin.settings.credibled.update') }}">
    @csrf
  </form>
  @endif
</div>

<!-- FAQ Modal -->
<div class="modal fade" id="faqModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <form id="faqForm" method="post" action="{{ route('admin.settings.save-faq') }}">
      @csrf
      <input type="hidden" name="faq_id" id="faq_id">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="faqModalLabel">Add/Edit FAQ</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Category *</label>
            <input type="text" name="category" id="faq_category" class="form-control" required placeholder="e.g. Tenant, General" list="categoryList">
            <datalist id="categoryList">
              @if(isset($chatbotFaqs))
                @foreach($chatbotFaqs->pluck('category')->unique() as $cat)
                  <option value="{{ $cat }}">
                @endforeach
              @endif
            </datalist>
          </div>
          <div class="form-group">
            <label>Question *</label>
            <input type="text" name="question" id="faq_question" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Answer *</label>
            <textarea name="answer" id="faq_answer" class="form-control" rows="4" required></textarea>
          </div>
          <div class="form-group">
            <label>Keywords</label>
            <input type="text" name="keywords" id="faq_keywords" class="form-control" placeholder="e.g. credit, score, check">
            <small class="text-muted">Comma separated</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary">Save FAQ</button>
        </div>
      </div>
    </form>
  </div>
</div>

@endsection
@push('scripts')
@php
  // add/update by tanmay das 12-12-26: computed here because @json() splits its argument on commas
  $errorTab = $errors->hasAny(['SITE_LOGO_FILE', 'SITE_FAVICON_FILE'])
      ? 'branding'
      : ($errors->hasAny(['CREDIBLED_ENV', 'CREDIBLED_BASE_URL', 'CREDIBLED_API_KEY', 'CREDIBLED_WEBHOOK_SECRET']) ? 'credibled' : null);
@endphp
<script>
  (function () {
    var params = new URLSearchParams(window.location.search);
    var tab = params.get('tab') || @json($errorTab); // add/update by tanmay das 01-11-26: reopen Logo & Favicon after a failed upload. expects "general", "canlii", "mail", "stripe", "tax", "tax-rates", "db"
    if (tab) {
      var target = '#tab-' + tab;
      var $link = $('#settingsTabs a[href="' + target + '"]');
      if ($link.length) {
        $link.tab('show');
        // Scroll tabs into view (optional)
        document.getElementById('settingsTabs').scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    }
  })();

  // add/update by tanmay das 29-07-26: Tax Rates is a read-only view (no inputs to save),
  // so hide the Save Settings button while that tab is active.
  // add/update by tanmay das 01-08-26: same for Backup/Restore Database -- those are
  // standalone actions, not a settings form to save.
  (function () {
    var $saveFooter = $('#settingsSaveFooter');
    if (!$saveFooter.length) return;
    var noSaveTabs = ['#tab-tax-rates', '#tab-db', '#tab-faqs', '#tab-credibled']; // add/update by tanmay das 12-12-26: Credibled has its own save button

    function toggleSaveFooter(activeHref) {
      // add/update by tanmay das 29-07-26: swap d-flex/d-none instead of jQuery show()/hide() --
      // .card-footer has Bootstrap's "d-flex" utility class, which is "display:flex !important",
      // so a plain inline display:none from .hide()/.toggle() never wins against it.
      if (noSaveTabs.indexOf(activeHref) !== -1) {
        $saveFooter.removeClass('d-flex').addClass('d-none');
      } else {
        $saveFooter.removeClass('d-none').addClass('d-flex');
      }
    }

    toggleSaveFooter($('#settingsTabs a.nav-link.active').attr('href'));

    $('#settingsTabs a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
      toggleSaveFooter(e.target.getAttribute('href'));
    });
  })();

  // Handle FAQ Deletion
  document.querySelectorAll('.delete-faq-btn').forEach(function(btn) {
    btn.addEventListener('click', async function() {
      if(!confirm('Are you sure you want to delete this FAQ?')) return;
      
      const faqId = this.getAttribute('data-id');
      try {
        const response = await fetch(`{{ url('admin/settings/faq') }}/${faqId}`, {
          method: 'POST',
          headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
          }
        });
        if(response.ok) {
          this.closest('tr').remove();
          // Optionally show a toast
        } else {
          alert('Failed to delete FAQ.');
        }
      } catch (err) {
        alert('An error occurred while deleting the FAQ.');
      }
    });
  });

  // Handle Add FAQ Modal
  const btnAddFaq = document.getElementById('btn-add-faq');
  if(btnAddFaq) {
      btnAddFaq.addEventListener('click', function() {
          document.getElementById('faqForm').reset();
          document.getElementById('faq_id').value = '';
          document.getElementById('faqModalLabel').innerText = 'Add New FAQ';
          $('#faqModal').modal('show');
      });
  }

  // Handle Edit FAQ Modal
  document.querySelectorAll('.edit-faq-btn').forEach(function(btn) {
      btn.addEventListener('click', function() {
          document.getElementById('faqForm').reset();
          document.getElementById('faq_id').value = this.getAttribute('data-id');
          document.getElementById('faq_category').value = this.getAttribute('data-category');
          document.getElementById('faq_question').value = this.getAttribute('data-question');
          document.getElementById('faq_answer').value = this.getAttribute('data-answer');
          document.getElementById('faq_keywords').value = this.getAttribute('data-keywords');
          
          document.getElementById('faqModalLabel').innerText = 'Edit FAQ';
          $('#faqModal').modal('show');
      });
  });

  // Handle Tab Scrolling
  const tabsContainer = document.getElementById('settingsTabs');
  const scrollLeftBtn = document.getElementById('scrollTabsLeft');
  const scrollRightBtn = document.getElementById('scrollTabsRight');

  if(scrollLeftBtn && scrollRightBtn && tabsContainer) {
      function checkTabScroll() {
          if(tabsContainer.scrollWidth > tabsContainer.clientWidth) {
              scrollLeftBtn.style.display = 'flex';
              scrollRightBtn.style.display = 'flex';
          } else {
              scrollLeftBtn.style.display = 'none';
              scrollRightBtn.style.display = 'none';
          }
      }
      
      checkTabScroll();
      window.addEventListener('resize', checkTabScroll);

      scrollLeftBtn.addEventListener('click', function() {
          tabsContainer.scrollBy({ left: -200, behavior: 'smooth' });
      });
      scrollRightBtn.addEventListener('click', function() {
          tabsContainer.scrollBy({ left: 200, behavior: 'smooth' });
      });
  }
</script>
@endpush
