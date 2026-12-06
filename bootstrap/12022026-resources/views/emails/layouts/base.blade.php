@php
  $appName  = config('app.name', 'AssuredRent');
  $appUrl   = config('app.url');
  $logoUrl  = asset('public/images/logo.png'); // absolute URL recommended in production
  $subject  = $subject ?? ($title ?? ($heading ?? ''));
  $today    = now()->format('M j, Y');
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
                    <h1>{{$appName}}</h1>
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
            <td class="card" style="background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;">
              <table width="100%" role="presentation">
                <tr>
                  <td class="content" style="padding:32px;font-family:Arial,Helvetica,sans-serif;">
                    {{-- Heading (optional) --}}
                    @hasSection('heading')
                      <h1 class="h1" style="margin:0 0 8px 0;font-size:24px;line-height:1.3;color:#111827;">
                        @yield('heading')
                      </h1>
                    @elseif(!empty($heading))
                      <h1 class="h1" style="margin:0 0 8px 0;font-size:24px;line-height:1.3;color:#111827;">{{ $heading }}</h1>
                    @endif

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
