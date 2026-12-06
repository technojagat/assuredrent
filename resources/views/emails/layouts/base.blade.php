@php
  $appName  = config('app.name', 'AssuredRent');
  $appUrl   = config('app.url');
  $logoUrl  = \App\Support\Settings::logoUrl(); // add/update by tanmay das 01-11-26: admin/settings -> Logo & Favicon // absolute URL recommended in production
  $subject  = $subject ?? ($title ?? ($heading ?? ''));
  $today    = now()->format('M j, Y');
  // add/update by tanmay das 05-11-26: the logo at the top of the email, instead of the app name
  $emailLogo = \App\Support\Settings::emailLogo();
  $emailLogoFile = public_path($emailLogo['path']);
  $emailLogoSrc = (isset($message) && $message instanceof \Illuminate\Mail\Message && is_file($emailLogoFile))
      ? $message->embed($emailLogoFile)
      : asset('public/' . $emailLogo['path']);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>{{ trim($subject ?: $appName) }}</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    /* Minimal resets */
    body { margin:0; padding:0; background:#f6f7fb; color:#222; }
    a { color:#2b6cb0; text-decoration:none; }
    img { border:0; line-height:100%; outline:none; text-decoration:none; }
    table { border-collapse:collapse; }
    /* Mobile */
    @media only screen and (max-width:600px) {
      .container { width:100% !important; }
      .content { padding:24px !important; }
      .btn { width:100% !important; display:block !important; }
      .h1 { font-size:22px !important; }
    }
    /* Dark mode hint */
    @media (prefers-color-scheme: dark) {
      body { background:#121212; color:#eaeaea; }
      .card { background:#1e1e1e !important; border-color:#333 !important; }
      .muted { color:#bbb !important; }
      .divider { border-color:#333 !important; }
    }
  </style>
  @stack('email_head') {{-- per-email <style> additions if needed --}}
</head>
<body style="margin:0;padding:0;background:#f6f7fb;">
  {{-- Optional preheader (hidden in most clients but improves inbox preview) --}}
  @isset($preheader)
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">
      {{ $preheader }}
    </div>
  @endisset

  <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background:#f6f7fb;">
    <tr>
      <td align="center" style="padding:24px;">
        <table class="container" width="600" cellpadding="0" cellspacing="0" role="presentation" style="width:600px;max-width:100%;">
          <!-- Header -->
          <tr>
            <td align="left" style="padding:12px 8px;">
              <table width="100%">
                <tr>
                  <td align="left" style="font-family:Arial,Helvetica,sans-serif;">
                    {{-- add/update by tanmay das 05-11-26: the logo instead of the app name; white chip for dark mode --}}
                    <table role="presentation" align="left" cellpadding="0" cellspacing="0">
                      <tr>
                        {{-- add/update by tanmay das 06-11-26: logo container hugs the logo with 2px padding (was a fixed 160x60 box with 10/16px padding). Settings::emailLogo()
                             sizes any logo to fit it, and it is centred both ways, so every logo sits in the same box. --}}
                        <td bgcolor="#ffffff" style="background:#ffffff;border-radius:8px;padding:2px;">
                          <table role="presentation" cellpadding="0" cellspacing="0" width="{{ $emailLogo['width'] }}" style="width:{{ $emailLogo['width'] }}px;">
                            <tr>
                              <td align="center" valign="middle" width="{{ $emailLogo['width'] }}" height="{{ $emailLogo['height'] }}" style="width:{{ $emailLogo['width'] }}px;height:{{ $emailLogo['height'] }}px;padding:0;text-align:center;vertical-align:middle;">
                                <a href="{{ $appUrl }}" style="display:inline-block;text-decoration:none;">
                                  <img src="{{ $emailLogoSrc }}" alt="{{ $appName }}" width="{{ $emailLogo['width'] }}" height="{{ $emailLogo['height'] }}" style="display:block;margin:0 auto;width:{{ $emailLogo['width'] }}px;height:{{ $emailLogo['height'] }}px;max-width:160px;max-height:60px;border:0;">
                                </a>
                              </td>
                            </tr>
                          </table>
                        </td>
                      </tr>
                    </table>
                  </td>
                  <td align="right" style="font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#6b7280;">
                    {{ $today }}
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Card -->
          <tr>
            <td class="card" style="background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;">
              <table width="100%" role="presentation" cellpadding="0" cellspacing="0">
                {{-- add/update by tanmay das 10-11-26: every email gets the blue banner. Its text is the view's 'banner' section,
                     otherwise its heading (section or $heading), otherwise the subject / app name. Section values are already escaped. --}}
                @php
                  $bannerHtml = trim($__env->yieldContent('banner'));
                  if ($bannerHtml === '') { $bannerHtml = trim($__env->yieldContent('heading')); }
                  if ($bannerHtml === '' && !empty($heading)) { $bannerHtml = e($heading); }
                  if ($bannerHtml === '') { $bannerHtml = e(trim($subject) !== '' ? $subject : $appName); }
                @endphp
                <tr>
                  <td align="center" bgcolor="#1f4b99" style="background:#1f4b99;padding:28px 24px;">
                    <h1 style="margin:0;color:#ffffff;font-size:22px;line-height:1.3;font-weight:600;font-family:Arial,Helvetica,sans-serif;">
                      {!! $bannerHtml !!}
                    </h1>
                  </td>
                </tr>
                <tr>
                  <td class="content" style="padding:32px;font-family:Arial,Helvetica,sans-serif;">

                    {{-- Subheading (optional) --}}
                    @hasSection('subheading')
                      <p class="muted" style="margin:0 0 20px 0;font-size:14px;color:#6b7280;">
                        @yield('subheading')
                      </p>
                    @elseif(!empty($subheading))
                      <p class="muted" style="margin:0 0 20px 0;font-size:14px;color:#6b7280;">{{ $subheading }}</p>
                    @endif

                    {{-- Main content slot --}}
                    @yield('content')

                    {{-- Optional primary action button (pass $actionUrl & $actionText) --}}
                    @isset($actionUrl)
                      <table role="presentation" cellspacing="0" cellpadding="0" style="margin-top:16px;">
                        <tr>
                          <td align="center" bgcolor="#18152e" style="border-radius:8px;">
                            <a href="{{ $actionUrl }}"
                               class="btn"
                               style="display:inline-block;padding:12px 18px;font-size:14px;font-weight:600;color:#ffffff;background:#18152e;border-radius:8px;">
                              {{ $actionText ?? 'Open' }}
                            </a>
                          </td>
                        </tr>
                      </table>
                      <p class="muted" style="margin:12px 0 0 0;font-size:12px;color:#6b7280;">
                        If the button doesn’t work, copy and paste this link into your browser:<br>
                        <span style="word-break:break-all;">{{ $actionUrl }}</span>
                      </p>
                    @endisset

                    {{-- Divider --}}
                    @yield('before-footer')
                    <hr class="divider" style="border:none;border-top:1px solid #e5e7eb;margin:24px 0;">
                    {{-- Footer note area (optional) --}}
                    @yield('footer-note')
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td align="center" style="padding:16px 8px;font-family:Arial,Helvetica,sans-serif;">
              <div class="muted" style="font-size:12px;color:#9ca3af;">
                © {{ date('Y') }} {{ $appName }}. All rights reserved.
              </div>
              @isset($appUrl)
                <div class="muted" style="font-size:12px;color:#9ca3af;">
                  <a href="{{ $appUrl }}" style="color:#9ca3af;text-decoration:underline;">{{ $appUrl }}</a>
                </div>
              @endisset
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
