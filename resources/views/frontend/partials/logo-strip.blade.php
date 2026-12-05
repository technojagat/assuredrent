{{-- add/update by tanmay das 05-11-26: brand logos scrolling below the hero. Every card is the same size and the logo
     fits itself inside it, so uploads of any shape line up; gray until hovered or focused; a click opens the website.
     The logos repeat until a group is wider than any screen, which keeps the gap between cards the same at every width.
     Two identical groups move left by their own width, which makes the loop seamless. Only the first copy of each
     logo is reachable by keyboard and screen readers. Without motion (prefers-reduced-motion) only that copy shows. --}}
@if($logoAds->isNotEmpty())
@php
    $logoRepeat = (int) ceil(24 / $logoAds->count());
    $logoSeconds = $logoAds->count() * $logoRepeat * 4; // same speed however many logos there are
@endphp
<section class="logo-strip" aria-label="{{ $c('logo_strip.aria_label') }}">
  <div class="logo-strip-viewport">
    <div class="logo-strip-track" style="--logo-strip-seconds: {{ $logoSeconds }}s;">
      @foreach([0, 1] as $group)
      <ul class="logo-strip-group list-unstyled mb-0">
        @for($copy = 0; $copy < $logoRepeat; $copy++)
        @foreach($logoAds as $ad)
        @php
            $logoName = $ad->title ?: (optional($ad->sponsor)->business_name ?: $c('logo_strip.fallback_name'));
            $isRepeat = $group > 0 || $copy > 0;
        @endphp
        <li class="logo-strip-item" @if($isRepeat) aria-hidden="true" @endif>
          @if($ad->link_url)
          {{-- add/update by tanmay das 06-11-26: company name in a tooltip on hover/focus --}}
          <a href="{{ $ad->link_url }}" target="_blank" rel="noopener noreferrer sponsored" class="logo-strip-box"
             data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="{{ $logoName }}"
             aria-label="{{ $logoName }} - {{ $c('logo_strip.link_aria_suffix') }}" @if($isRepeat) tabindex="-1" @endif>
            <img src="{{ asset('public/' . $ad->image_path) }}" alt="{{ $logoName }}" loading="lazy">
          </a>
          @else
          <span class="logo-strip-box" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="{{ $logoName }}"><img src="{{ asset('public/' . $ad->image_path) }}" alt="{{ $logoName }}" loading="lazy"></span>
          @endif
        </li>
        @endforeach
        @endfor
      </ul>
      @endforeach
    </div>
  </div>
</section>

@once
<style>
  .logo-strip { margin-top: 20px; background: #dce8f4; padding: 20px 0; overflow: hidden; } /* a light tint of the theme's deep blue, white cards on top */
  /* room above and below for the hover lift; the logos fade out at both edges */
  .logo-strip-viewport { overflow: hidden; padding: 4px 0;
                         -webkit-mask-image: linear-gradient(to right, transparent, #000 6%, #000 94%, transparent);
                         mask-image: linear-gradient(to right, transparent, #000 6%, #000 94%, transparent); }
  .logo-strip-track { display: flex; width: max-content; }
  .logo-strip-group { display: flex; flex: 0 0 auto; align-items: center;
                      animation: logo-strip-scroll var(--logo-strip-seconds, 96s) linear infinite; }
  .logo-strip:hover .logo-strip-group, .logo-strip:focus-within .logo-strip-group { animation-play-state: paused; }
  .logo-strip-item { flex: 0 0 auto; padding: 0 7.5px; }
  .logo-strip-box { display: flex; align-items: center; justify-content: center; box-sizing: border-box; width: 196px; height: 84px; padding: 14px 20px;
                    background: #fff; border: 1px solid #fff; border-radius: 10px;
                    transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease; }
  /* Any upload fits the card: small logos grow, wide ones shrink, nothing is cropped or stretched */
  .logo-strip-box img { display: block; width: 100%; height: 100%; object-fit: contain; } /* add/update by tanmay das 06-11-26: logos in their own colours (were gray until hovered) */
  a.logo-strip-box:hover, a.logo-strip-box:focus-visible { transform: translateY(-2px); border-color: var(--accent-color, #10b981); box-shadow: 0 6px 16px rgba(13, 59, 102, .18); }
  .logo-strip-box:focus-visible { outline: 3px solid #0d3b66; outline-offset: 2px; }
  @keyframes logo-strip-scroll { to { transform: translateX(-100%); } }
  @media (max-width: 767.98px) {
    .logo-strip { padding: 14px 0; }
    .logo-strip-item { padding: 0 4.5px; }
    .logo-strip-box { width: 148px; height: 68px; padding: 10px 14px; }
  }
  @media (prefers-reduced-motion: reduce) {
    .logo-strip-viewport { -webkit-mask-image: none; mask-image: none; }
    .logo-strip-track { width: 100%; }
    .logo-strip-group { animation: none; flex-wrap: wrap; justify-content: center; row-gap: 12px; width: 100%; }
    .logo-strip-group:not(:first-child), .logo-strip-item[aria-hidden="true"] { display: none; }
    .logo-strip-box, .logo-strip-box img { transition: none; }
    a.logo-strip-box:hover, a.logo-strip-box:focus-visible { transform: none; }
  }
</style>
{{-- add/update by tanmay das 06-11-26: tooltips go on <body>, because the strip clips anything outside its cards --}}
<script>
  document.addEventListener('DOMContentLoaded', function () {
    if (!window.bootstrap || !bootstrap.Tooltip) return;
    document.querySelectorAll('.logo-strip [data-bs-toggle="tooltip"]').forEach(function (el) {
      new bootstrap.Tooltip(el, { container: 'body', trigger: 'hover focus' });
    });
  });
</script>
@endonce
@endif
