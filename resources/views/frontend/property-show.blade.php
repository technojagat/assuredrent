<!DOCTYPE html>
<html lang="en" class="h-100">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>{{ $property->property_title }} | Assured Rent</title>
  <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags((string) $property->property_description), 150) }}">

  {{-- add/update by tanmay das 01-11-26: public property details (basic info only -- no documents, no landlord details) --}}
  <link rel="icon" href="{{ \App\Support\Settings::faviconUrl() }}" type="image/png" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root { --navy: #1C2E4A; --green: #13806b; --muted: #5f6b7a; --line: #e3e7ed; --soft: #f0f4f8; }
    body { font-family: 'Inter', sans-serif; color: #333; background: var(--soft); }
    h1, h2 { font-family: 'Outfit', sans-serif; color: var(--navy); }
    .site-header { background: #fff; border-bottom: 1px solid var(--line); }
    .btn-navy { background: var(--navy); color: #fff; border: 0; }
    .btn-navy:hover, .btn-navy:focus { background: #2c4468; color: #fff; }
    .btn-soft { background: #d6d6d4; color: var(--navy); border: 0; }
    .btn-soft:hover { background: #c6c6c3; color: var(--navy); }
    .panel { background: #fff; border: 1px solid var(--line); border-radius: .9rem; box-shadow: 0 1px 3px rgba(0,0,0,.05); }

    .gallery-main { position: relative; aspect-ratio: 16 / 10; background: #e9ecef; border-radius: .75rem; overflow: hidden; }
    .gallery-main img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .gallery-placeholder { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 4rem; color: #adb5bd; }
    .gallery-thumbs { display: flex; gap: .5rem; overflow-x: auto; padding-top: .6rem; }
    .gallery-thumb { flex: 0 0 auto; width: 84px; height: 60px; border-radius: .45rem; overflow: hidden; border: 2px solid transparent; padding: 0; background: #e9ecef; }
    .gallery-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .gallery-thumb.active { border-color: var(--green); }
    .gallery-thumb:focus-visible { outline: 3px solid var(--green); outline-offset: 2px; }

    .prop-title { font-size: 1.9rem; margin: 0; overflow-wrap: anywhere; }
    .prop-price { font-size: 1.6rem; font-weight: 700; color: var(--navy); white-space: nowrap; }
    .prop-price small { font-size: .9rem; font-weight: 500; color: var(--muted); }
    .prop-id { background: var(--navy); color: #fff; font-size: .75rem; font-weight: 600; padding: .3rem .55rem; border-radius: .4rem; }
    .prop-chip { display: inline-flex; align-items: center; gap: .35rem; background: #e7f4f0; color: #0d5c4c; font-size: .82rem; font-weight: 600; padding: .35rem .65rem; border-radius: .45rem; }
    .prop-location { color: var(--muted); }

    .facts { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: .75rem; }
    .fact { display: flex; gap: .65rem; align-items: flex-start; padding: .75rem .85rem; border: 1px solid var(--line); border-radius: .6rem; background: #fbfcfd; }
    .fact i { font-size: 1.25rem; color: var(--green); line-height: 1; margin-top: .1rem; }
    .fact-label { font-size: .75rem; color: var(--muted); text-transform: uppercase; letter-spacing: .03em; }
    .fact-value { font-weight: 600; color: var(--navy); }
    .description { white-space: pre-line; line-height: 1.7; color: #3b4452; overflow-wrap: anywhere; }

    @media (min-width: 992px) { .cta-panel { position: sticky; top: 1rem; } }
    .privacy-note { font-size: .85rem; color: var(--muted); background: var(--soft); border-radius: .6rem; padding: .75rem .85rem; }
  </style>
</head>
<body class="d-flex flex-column min-vh-100">

  <header class="site-header">
    <nav class="container d-flex justify-content-between align-items-center py-2 px-3" aria-label="Main">
      <a href="{{ route('home') }}" aria-label="Assured Rent home">
        <img src="{{ \App\Support\Settings::logoUrl() }}" alt="Assured Rent" height="50">
      </a>
      <div class="d-flex gap-2">
        <a href="{{ route('home') }}#properties" class="btn btn-soft btn-sm px-3" aria-label="Back to homepage"><i class="bi bi-arrow-left"></i><span class="d-none d-sm-inline ms-1">Back</span></a>
        @guest
        <a href="{{ route('login') }}" class="btn btn-navy btn-sm px-3"><i class="bi bi-box-arrow-in-right me-1"></i>Login<span class="d-none d-sm-inline"> / Register</span></a>
        @endguest
      </div>
    </nav>
  </header>

  <main class="flex-grow-1 py-4">
    <div class="container px-3">
      <div class="row g-4">
        {{-- Left: photos, facts, description --}}
        <div class="col-lg-8">
          <section class="panel p-3 mb-4" aria-label="Photos">
            <div class="gallery-main">
              @if($photos->isNotEmpty())
              <img id="galleryMain" src="{{ $photos->first() }}" alt="{{ $property->property_title }} - photo 1">
              @else
              <span class="gallery-placeholder" aria-hidden="true"><i class="bi bi-house-door-fill"></i></span>
              <span class="visually-hidden">No photos uploaded</span>
              @endif
            </div>
            @if($photos->count() > 1)
            <div class="gallery-thumbs" role="list">
              @foreach($photos as $i => $url)
              <button type="button" class="gallery-thumb {{ $i === 0 ? 'active' : '' }}" data-src="{{ $url }}" data-index="{{ $i + 1 }}"
                      aria-label="Show photo {{ $i + 1 }} of {{ $photos->count() }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}" role="listitem">
                <img src="{{ $url }}" alt="" loading="lazy">
              </button>
              @endforeach
            </div>
            @endif
          </section>

          @php
            $parkingMap   = ['none' => 'No parking', 'one' => '1 parking spot', 'two' => '2 parking spots', 'street' => 'Street parking'];
            $utilitiesMap = ['included' => 'Included', 'one_third' => 'One-third of actual invoices', 'as_agreed' => 'As agreed in the lease'];
            $yesNo = fn ($v) => is_null($v) || $v === '' ? null : ((is_numeric($v) || is_bool($v)) ? ((int) $v === 1 ? 'Yes' : 'No') : ucfirst((string) $v));
            $facts = array_filter([
              ['bi-door-closed', 'Bedrooms', $property->no_of_bedrooms],
              ['bi-droplet', 'Washrooms', $property->no_of_washrooms],
              ['bi-house', 'House Type', $property->house_type],
              ['bi-building', 'Property Type', $property->property_type],
              ['bi-car-front', 'Parking', $parkingMap[$property->parking_type] ?? null],
              ['bi-heart', 'Pet Friendly', $yesNo($property->pet_friendly)],
              ['bi-wind', 'Smoking / Vaping', ['allowed' => 'Allowed', 'not_allowed' => 'Not allowed'][$property->smoking_vaping] ?? null],
              ['bi-wifi', 'Wi-Fi Included', $yesNo($property->wifi_included)],
              ['bi-lightning-charge', 'Utilities', $utilitiesMap[$property->utilities_type] ?? null],
              ['bi-basket', 'Washing Machine', filled($property->washing_machine) ? ucfirst($property->washing_machine) : null],
              ['bi-door-open', 'Separate Entrance', $yesNo($property->separate_entrance)],
              ['bi-layers', 'Basement', filled($property->basement_type) ? ucfirst(str_replace('_', ' ', $property->basement_type)) : null],
            ], fn ($f) => filled($f[2]));
          @endphp

          <section class="panel p-4 mb-4" aria-labelledby="factsHeading">
            <h2 id="factsHeading" class="h5 mb-3">Property Features</h2>
            <div class="facts">
              @foreach($facts as [$icon, $label, $value])
              <div class="fact">
                <i class="bi {{ $icon }}" aria-hidden="true"></i>
                <div>
                  <div class="fact-label">{{ $label }}</div>
                  <div class="fact-value">{{ $value }}</div>
                </div>
              </div>
              @endforeach
            </div>
          </section>

          @if(filled($property->property_description))
          <section class="panel p-4" aria-labelledby="descHeading">
            <h2 id="descHeading" class="h5 mb-3">About this property</h2>
            <div class="description">{{ $property->property_description }}</div>
          </section>
          @endif
        </div>

        {{-- Right: summary + how to apply --}}
        <div class="col-lg-4 order-first order-lg-last">
          <aside class="panel p-4 cta-panel">
            @if($property->property_identifier)
            <span class="prop-id"><i class="bi bi-hash"></i>{{ $property->property_identifier }}</span>
            @endif
            <h1 class="prop-title mt-2">{{ $property->property_title }}</h1>
            @php $location = collect([$property->property_address, $property->property_city, $property->property_state])->filter()->implode(', '); @endphp
            @if($location)
            <p class="prop-location mt-2 mb-3"><i class="bi bi-geo-alt me-1"></i>{{ $location }}</p>
            @endif
            <div class="prop-price mb-3">${{ number_format((float) $property->property_price) }} <small>/ month</small></div>
            @if($property->available_from)
            <span class="prop-chip mb-3"><i class="bi bi-calendar3"></i> Available {{ $property->available_from->format('d M Y') }}</span>
            @endif

            <hr>
            <h2 class="h6 mb-2">Interested in this property?</h2>
            @if($isTenant)
              <p class="small text-muted mb-3">Open it in your tenant account to see the full details and apply.</p>
              <a href="{{ route('tenant.properties.show', $property->id) }}" class="btn btn-navy w-100 py-2"><i class="bi bi-box-arrow-up-right me-1"></i> View &amp; Apply</a>
            @elseif($user)
              <p class="small text-muted mb-0">Applications are made from a tenant account.</p>
            @else
              <p class="small text-muted mb-3">Log in or create a free tenant account to apply.</p>
              <a href="{{ route('tenant.properties.show', $property->id) }}" class="btn btn-navy w-100 py-2 mb-2"><i class="bi bi-box-arrow-in-right me-1"></i> Login to Apply</a>
              <a href="{{ route('register.email.form') }}" class="btn btn-soft w-100 py-2">Create an Account</a>
            @endif

            <p class="privacy-note mt-3 mb-0">
              <i class="bi bi-shield-lock me-1"></i>
              Landlord contact details and lease documents are shared only with verified tenants through their AssuredRent account.
            </p>
          </aside>
        </div>
      </div>
    </div>
  </main>

  <footer class="text-center small text-muted py-3">&copy; {{ date('Y') }} Assured Rent</footer>

  <script>
  (function () {
    var main = document.getElementById('galleryMain');
    var thumbs = document.querySelectorAll('.gallery-thumb');
    thumbs.forEach(function (t) {
      t.addEventListener('click', function () {
        main.src = t.dataset.src;
        main.alt = @json($property->property_title) + ' - photo ' + t.dataset.index;
        thumbs.forEach(function (o) { o.classList.toggle('active', o === t); o.setAttribute('aria-pressed', o === t ? 'true' : 'false'); });
      });
    });
  })();
  </script>
</body>
</html>
