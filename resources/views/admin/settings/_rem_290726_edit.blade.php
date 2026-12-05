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

      {{-- Tabs --}}
      <ul class="nav nav-tabs" id="settingsTabs" role="tablist">
        <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tab-general" role="tab">Admins & Notifications</a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-canlii" role="tab">CANLII</a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-mail" role="tab">Email (SMTP)</a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-stripe" role="tab">Payments (Stripe)</a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-tax" role="tab">Tax & Invoice</a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-db" role="tab">Download Database</a></li>
        <!-- <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-branding" role="tab">Branding (Logo & Favicon)</a></li> -->
      </ul>

      <div class="tab-content pt-3">

        {{-- Admins & Notifications --}}
        <div class="tab-pane fade show active" id="tab-general" role="tabpanel">
          <div class="form-group">
            <label for="ADMIN_EMAILS">
              Admin email addresses
              <span class="text-muted small d-block">We’ll notify these emails about important events (e.g., complaints submitted).</span>
            </label>
            <input id="ADMIN_EMAILS" name="ADMIN_EMAILS" class="form-control"
                   placeholder="e.g. admin@company.com, manager@company.com"
                   value="{{ old('ADMIN_EMAILS',$ADMIN_EMAILS) }}">
            <div class="small text-muted mt-1">Separate multiple emails with commas.</div>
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
              <label for="MAIL_MAILER">Email driver</label>
              <select id="MAIL_MAILER" name="MAIL_MAILER" class="form-control">
                @foreach(['smtp','log','array','sendmail','mailgun','postmark','ses'] as $drv)
                  <option value="{{ $drv }}" {{ $MAIL_MAILER===$drv?'selected':'' }}>{{ strtoupper($drv) }}</option>
                @endforeach
              </select>
            </div>
            <div class="form-group col-md-3">
              <label for="MAIL_HOST">SMTP host</label>
              <input id="MAIL_HOST" name="MAIL_HOST" class="form-control"
                     placeholder="e.g. smtp.gmail.com"
                     value="{{ old('MAIL_HOST',$MAIL_HOST) }}">
            </div>
            <div class="form-group col-md-2">
              <label for="MAIL_PORT">SMTP port</label>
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
              <label for="MAIL_USERNAME">SMTP username</label>
              <input id="MAIL_USERNAME" name="MAIL_USERNAME" class="form-control"
                     placeholder="Your email address or SMTP username"
                     value="{{ old('MAIL_USERNAME',$MAIL_USERNAME) }}">
            </div>
            <div class="form-group col-md-4">
              <label for="MAIL_PASSWORD">SMTP password / App password</label>
              <input id="MAIL_PASSWORD" name="MAIL_PASSWORD" type="password" class="form-control"
                     placeholder="Enter your SMTP or app password"
                     value="{{ old('MAIL_PASSWORD',$MAIL_PASSWORD) }}">
            </div>
            <div class="form-group col-md-4">
              <label for="MAIL_FROM_ADDRESS">
                From email (sender)
                <span class="text-muted small d-block">All emails will show this address as the sender.</span>
              </label>
              <input id="MAIL_FROM_ADDRESS" name="MAIL_FROM_ADDRESS" class="form-control"
                     placeholder="e.g. no-reply@yourdomain.com"
                     value="{{ old('MAIL_FROM_ADDRESS',$MAIL_FROM_ADDRESS) }}">
            </div>
          </div>

          <div class="form-group">
            <label for="MAIL_FROM_NAME">From name</label>
            <input id="MAIL_FROM_NAME" name="MAIL_FROM_NAME" class="form-control"
                   placeholder="e.g. AssuredRent"
                   value="{{ old('MAIL_FROM_NAME',$MAIL_FROM_NAME) }}">
          </div>
        </div>

        {{-- Payments (Stripe) --}}
        <div class="tab-pane fade" id="tab-stripe" role="tabpanel">


          <div class="form-row">
            <div class="form-group col-md-6">
              <label for="STRIPE_PUBLIC_KEY">Stripe publishable key (public)</label>
              <input id="STRIPE_PUBLIC_KEY" name="STRIPE_PUBLIC_KEY" class="form-control"
                     placeholder="pk_test_... or pk_live_..."
                     value="{{ old('STRIPE_PUBLIC_KEY',$STRIPE_PUBLIC_KEY) }}">
            </div>
            <div class="form-group col-md-6">
              <label for="STRIPE_SECRET_KEY">Stripe secret key (private)</label>
              <input id="STRIPE_SECRET_KEY" name="STRIPE_SECRET_KEY" class="form-control"
                     placeholder="sk_test_... or sk_live_..."
                     value="{{ old('STRIPE_SECRET_KEY',$STRIPE_SECRET_KEY) }}">
            </div>
          </div>

          <div class="form-row">
            <div class="form-group col-md-6">
              <label for="STRIPE_WEBHOOK_SECRET">Stripe webhook secret</label>
              <input id="STRIPE_WEBHOOK_SECRET" name="STRIPE_WEBHOOK_SECRET" class="form-control"
                     placeholder="whsec_..."
                     value="{{ old('STRIPE_WEBHOOK_SECRET',$STRIPE_WEBHOOK_SECRET) }}">
            </div>
            <div class="form-group col-md-3">
              <label for="STRIPE_CURRENCY">
                Default currency
                <span class="text-muted small d-block">Use a 3-letter code like CAD, USD, EUR.</span>
              </label>
              <input id="STRIPE_CURRENCY" name="STRIPE_CURRENCY" class="form-control"
                     placeholder="e.g. CAD"
                     value="{{ old('STRIPE_CURRENCY',$STRIPE_CURRENCY) }}">
            </div>
            <div class="form-group col-md-3">
              <label for="BACKGROUND_CHECK_AMOUNT_CENTS">
                Background check fee (in cents)
                <span class="text-muted small d-block">For example, 112 means $1.12.</span>
              </label>
              <input id="BACKGROUND_CHECK_AMOUNT_CENTS" name="BACKGROUND_CHECK_AMOUNT_CENTS" type="number" class="form-control"
                     placeholder="e.g. 112"
                     value="{{ old('BACKGROUND_CHECK_AMOUNT_CENTS',$BACKGROUND_CHECK_AMOUNT_CENTS) }}">
            </div>
            <div class="form-group col-md-3">
              <label for="KYC_CHECK_AMOUNT_CENTS">
                KYC check fee (in cents)
                <span class="text-muted small d-block">For example, 112 means $1.12.</span>
              </label>
              <input id="KYC_CHECK_AMOUNT_CENTS" name="KYC_CHECK_AMOUNT_CENTS" type="number" class="form-control"
                     placeholder="e.g. 112"
                     value="{{ old('KYC_CHECK_AMOUNT_CENTS',$KYC_CHECK_AMOUNT_CENTS) }}">
            </div>
          </div>
        </div>

        {{-- Tax & Invoice --}}
        <div class="tab-pane fade" id="tab-tax" role="tabpanel">

          <div class="form-row">
            <div class="form-group col-md-3">
              <label for="HST_RATE">
                HST rate (decimal)
                <span class="text-muted small d-block">Use a decimal value. Example: 0.13 for 13%.</span>
              </label>
              <input id="HST_RATE" name="HST_RATE" type="number" step="0.0001" class="form-control"
                     placeholder="e.g. 0.13"
                     value="{{ old('HST_RATE',$HST_RATE) }}">
            </div>
            <div class="form-group col-md-3">
              <label for="HST_TAX_INCLUSIVE">
                Prices include HST?
                <span class="text-muted small d-block">Choose “Yes” if your prices already include tax.</span>
              </label>
              <select id="HST_TAX_INCLUSIVE" name="HST_TAX_INCLUSIVE" class="form-control">
                <option value="0" {{ !$HST_TAX_INCLUSIVE?'selected':'' }}>No</option>
                <option value="1" {{ $HST_TAX_INCLUSIVE?'selected':'' }}>Yes</option>
              </select>
            </div>
            <div class="form-group col-md-6">
              <label for="INVOICE_ISSUER_LINE">
                Invoice footer line
                <span class="text-muted small d-block">Shown at the bottom of invoices. Company + address works well.</span>
              </label>
              <input id="INVOICE_ISSUER_LINE" name="INVOICE_ISSUER_LINE" class="form-control"
                     placeholder='e.g. "Invoice issued by AssuredRent ..."'
                     value="{{ old('INVOICE_ISSUER_LINE',$INVOICE_ISSUER_LINE) }}">
            </div>
          </div>
        </div>
        
        {{-- Download Database --}}
        <div class="tab-pane fade" id="tab-db" role="tabpanel">
            
            <a class="nav-link" href="#" 
               onclick="downloadBackup(this); return false;">
                <i class="fas fa-database mr-2"></i> Backup Database
            </a>
            <span id="backup-loader" class="ml-1" style="display: none;">
                <i class="fas fa-spinner fa-spin"></i>
            </span>

            <script>
            function downloadBackup(linkElement) {

                var loaderSpan = document.getElementById('backup-loader');
                if (!loaderSpan) return;
                

                loaderSpan.style.display = 'inline-block';
                

                var globalLoader = document.getElementById('app-loader');
                if (globalLoader) globalLoader.style.display = 'none';
                

                var iframe = document.createElement('iframe');
                iframe.style.display = 'none';
                iframe.src = "{{ route('admin.backup.download') }}";
                document.body.appendChild(iframe);
                
                
                setTimeout(function() {
                    loaderSpan.style.display = 'none';
     
                    document.body.removeChild(iframe);
                }, 3000);
            }
            </script>

          
        </div>


        <!-- <div class="tab-pane fade" id="tab-branding" role="tabpanel">
 

          {{-- Logo --}}
          <div class="mb-4">
            <label class="d-block mb-2">
              App logo (optional)
              <span class="text-muted small d-block">Shown in the header and emails. Any landscape image works.</span>
            </label>
            <div class="d-flex align-items-center">
              <div class="mr-3" style="width:220px;min-height:60px;border:1px dashed #d1d5db;border-radius:8px;display:flex;align-items:center;justify-content:center;background:#fafafa;">
                @if($SITE_LOGO_URL)
                  <img src="{{ $SITE_LOGO_URL }}" alt="Logo" style="max-width:200px;max-height:56px;">
                @else
                  <span class="text-muted small">No logo uploaded</span>
                @endif
              </div>
              <div>
                <input type="file" name="SITE_LOGO_FILE" accept=".png,.jpg,.jpeg,.webp,.svg">
                <div class="small text-muted">Max 4MB. Formats: PNG, JPG, JPEG, WEBP, or SVG.</div>
                @if($SITE_LOGO_URL)
                  <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="removeLogo">
                    <label for="removeLogo" class="form-check-label">Remove current logo</label>
                  </div>
                @endif
              </div>
            </div>
          </div>

          {{-- Favicon --}}
          <div>
            <label class="d-block mb-2">
              Favicon (optional)
              <span class="text-muted small d-block">Small icon in the browser tab. 32×32 or 48×48 works well.</span>
            </label>
            <div class="d-flex align-items-center">
              <div class="mr-3" style="width:64px;height:64px;border:1px dashed #d1d5db;border-radius:8px;display:flex;align-items:center;justify-content:center;background:#fafafa;">
                @if($SITE_FAVICON_URL)
                  <img src="{{ $SITE_FAVICON_URL }}" alt="Favicon" style="max-width:48px;max-height:48px;">
                @else
                  <span class="text-muted small">No favicon</span>
                @endif
              </div>
              <div>
                <input type="file" name="SITE_FAVICON_FILE" accept=".png,.ico">
                <div class="small text-muted">Max 1MB. Formats: PNG or ICO.</div>
                @if($SITE_FAVICON_URL)
                  <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="remove_favicon" value="1" id="removeFavicon">
                    <label for="removeFavicon" class="form-check-label">Remove current favicon</label>
                  </div>
                @endif
              </div>
            </div>
          </div>
        </div> -->

      </div> {{-- /tab-content --}}
    </div> {{-- /card-body --}}

    <div class="card-footer d-flex justify-content-end">
      <button class="btn btn-primary">
        <i class="fas fa-save mr-1"></i> Save Settings
      </button>
    </div>
  </form>
</div>
@endsection
@push('scripts')
<script>
  (function () {
    var params = new URLSearchParams(window.location.search);
    var tab = params.get('tab'); // expects "general", "canlii", "mail", "stripe", "tax"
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
</script>
@endpush
