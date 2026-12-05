
<!DOCTYPE html>
<html lang="en" class="h-100">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>{{ $c('site.page_title') }}</title>

  <!-- Favicon -->
  <link rel="icon" href="{{ \App\Support\Settings::faviconUrl() }}" type="image/png" />

  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@400;600;700&display=swap" rel="stylesheet">

  <!-- Bootstrap & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <!-- AOS for Scroll Animations -->
  <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">

  <!-- Swiper JS (for slider card) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css" />

  <style>
    :root {
      --primary-color: #0d3b66; /* Deep blue */
      --secondary-color: #059669; /* Dark green */
      --accent-color: #10b981; /* Vibrant green */
      --text-main: #333333;
      --text-muted: #6c757d;
      --bg-soft: #f0f4f8; /* Soft blue-grey */
      --bg-alt: #f4fbf7; /* Soft green-grey */
      --font-heading: 'Outfit', sans-serif;
      --font-body: 'Inter', sans-serif;
    }
    body {
      font-family: var(--font-body);
      color: var(--text-main);
      overflow-x: hidden;
      background-color: #fff;
    }
    h1, h2, h3, h4, h5, h6 {
      font-family: var(--font-heading);
      font-weight: 700;
    }
    /* Navbar */
    .header-blur {
      background: rgba(255, 255, 255, 0.9) !important;
      backdrop-filter: blur(10px);
      border-bottom: 1px solid rgba(0,0,0,0.05);
    }
    .navbar-brand img {
      transition: transform 0.3s ease;
    }
    .navbar-brand:hover img {
      transform: scale(1.05);
    }
    .nav-link {
      font-weight: 500;
      color: var(--primary-color) !important;
      position: relative;
      transition: color 0.3s;
    }
    .nav-link::after {
      content: '';
      position: absolute;
      width: 0;
      height: 2px;
      bottom: 0;
      left: 50%;
      background-color: var(--accent-color);
      transition: all 0.3s ease;
      transform: translateX(-50%);
    }
    .nav-link:hover::after, .nav-link.active::after {
      width: 100%;
    }
    .btn-gradient {
      background: linear-gradient(135deg, var(--primary-color), #145a9e);
      color: #fff;
      border: none;
      font-weight: 600;
      transition: transform 0.3s, box-shadow 0.3s;
    }
    .btn-gradient:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(13, 59, 102, 0.3);
      color: #fff;
    }

    /* Hero Section */
    .hero-section {
      padding: 8px 0 80px;
      background: linear-gradient(120deg, var(--bg-soft) 0%, #ffffff 100%);
      position: relative;
    }
    .hero-title {
      font-size: 3.5rem;
      font-weight: 800;
      color: var(--primary-color);
      line-height: 1.2;
      margin-bottom: 20px;
    }
    /* add/update by tanmay das 05-11-26: About text sizes step down evenly: 32 / 18 / 16px */
    .about-title { font-size: 2rem; line-height: 1.25; margin-bottom: 16px; text-wrap: balance; }
    .about-intro { font-size: 1.125rem; font-weight: 500; line-height: 1.55; color: var(--text-muted); margin-bottom: 12px; }
    .about-text { font-size: 1rem; line-height: 1.5; color: var(--text-muted); margin-bottom: 24px; }
    /* add/update by tanmay das 05-11-26: second bold line under the hero title */
    .hero-tagline {
      font-family: var(--font-heading);
      font-size: 1.6rem;
      font-weight: 700;
      line-height: 1.35;
      color: var(--primary-color);
      margin-bottom: 0;
    }
    .hero-title span {
      display: block; /* add/update by tanmay das 05-11-26: the highlighted words start a new line */
      color: var(--accent-color);
    }
    .hero-subtitle {
      font-size: 1.2rem;
      color: var(--text-muted);
      margin-bottom: 30px;
    }
    /* Swiper Hero Slider */
    .hero-slider-container {
      position: relative;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }
    .swiper-slide {
      position: relative;
      border-radius: 20px;
      overflow: hidden;
    }
    .swiper-slide img {
      width: 100%;
      height: 500px;
      object-fit: cover;
      border-radius: 20px;
    }
    .slider-card-content {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
      padding: 30px 20px 20px;
      color: white;
      border-bottom-left-radius: 20px;
      border-bottom-right-radius: 20px;
    }

    /* Mouse Scroll Animation */
    .mouse-scroll {
      position: absolute;
      bottom: 20px;
      left: 50%;
      transform: translateX(-50%);
      width: 30px;
      height: 50px;
      border: 2px solid var(--primary-color);
      border-radius: 15px;
      display: flex;
      justify-content: center;
      padding-top: 10px;
      opacity: 0.7;
    }
    .mouse-scroll::before {
      content: '';
      width: 4px;
      height: 8px;
      background: var(--primary-color);
      border-radius: 2px;
      animation: scroll 1.5s infinite;
    }
    @keyframes scroll {
      0% { transform: translateY(0); opacity: 1; }
      100% { transform: translateY(15px); opacity: 0; }
    }

    /* Sections */
    .bg-soft {
      background-color: var(--bg-soft);
    }
    .bg-alt {
      background-color: var(--bg-alt);
    }
    .section-pad {
      padding: 80px 0;
    }
    .section-title {
      font-size: 2.5rem;
      color: var(--primary-color);
      margin-bottom: 15px;
      text-align: center;
    }
    .section-subtitle {
      text-align: center;
      color: var(--text-muted);
      margin-bottom: 50px;
      font-size: 1.1rem;
    }

    /* Features/How it works Cards */
    .feature-card {
      background: #fff;
      border-radius: 15px;
      padding: 40px 30px;
      text-align: center;
      box-shadow: 0 10px 30px rgba(0,0,0,0.05);
      transition: transform 0.3s, box-shadow 0.3s;
      height: 100%;
      border-bottom: 4px solid transparent;
    }
    .feature-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 15px 35px rgba(0,0,0,0.1);
      border-bottom: 4px solid var(--accent-color);
    }
    .feature-icon {
      font-size: 3rem;
      color: var(--primary-color);
      margin-bottom: 20px;
    }

    /* About Detail */
    .about-img-wrap {
      position: relative;
    }
    .about-img-wrap img {
      border-radius: 20px;
      box-shadow: 0 15px 30px rgba(0,0,0,0.1);
    }
    .experience-badge {
      position: absolute;
      bottom: -20px;
      right: -20px;
      background: var(--accent-color);
      color: #fff;
      padding: 20px;
      border-radius: 15px;
      text-align: center;
      box-shadow: 0 10px 20px rgba(16, 185, 129, 0.3);
    }

    /* FAQ Accordion */
    .accordion-button:not(.collapsed) {
      color: var(--primary-color);
      background-color: rgba(13, 59, 102, 0.05);
      font-weight: 600;
    }

    /* Floating Icons */
    .floating-icons {
      position: fixed;
      bottom: 95px; /* Positioned above the chatbot toggle */
      right: 25px;
      display: flex;
      flex-direction: column;
      gap: 15px;
      z-index: 9998;
    }
    .float-icon {
      width: 60px;
      height: 60px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 28px;
      color: white;
      box-shadow: 0 4px 15px rgba(0,0,0,0.2);
      transition: transform 0.3s, box-shadow 0.3s;
      cursor: pointer;
      text-decoration: none;
    }
    .float-icon:hover {
      transform: scale(1.1);
      color: white;
    }
    .whatsapp-icon {
      background-color: #25D366;
    }
    .chatbot-icon {
      background-color: var(--primary-color);
    }

    /* Footer */
    footer {
      background-color: var(--primary-color);
      color: #fff;
      padding: 40px 0 20px;
    }
    .footer-links a {
      color: rgba(255,255,255,0.7);
      text-decoration: none;
      transition: color 0.3s;
    }
    .footer-links a:hover {
      color: var(--accent-color);
    }

    /* Responsive Fixes */
    @media (max-width: 768px) {
      .hero-title {
        font-size: 2.2rem;
      }
      .hero-tagline {
        font-size: 1.25rem;
      }
      .about-title {
        font-size: 1.625rem;
      }
      .section-pad {
        padding: 50px 0;
      }
      .hero-section {
        padding: 60px 0 40px;
      }
      .swiper-slide img {
        height: 350px;
      }
      .section-title {
        font-size: 2rem;
      }
      .about-img-wrap {
        margin-bottom: 20px;
      }
      .floating-icons {
        right: 15px;
        bottom: 75px;
      }
      .float-icon {
        width: 50px;
        height: 50px;
        font-size: 24px;
      }
      /* add/update by tanmay das 01-11-26: a g-5 row's 3rem gutter pulls it 1.5rem past each side of the
         container's .75rem padding, which made the page ~490px wide on a 375px phone */
      .row.g-5 {
        --bs-gutter-x: 1.5rem;
      }
      /* AOS fade-left/right start 100px off to the side; clip it per section so it can't widen the page.
         clip (not hidden) keeps the sections from becoming scroll containers. */
      main > section, body > section {
        overflow-x: clip;
      }
    }
    /* add/update by tanmay das 01-11-26: clickable advertiser banners */
    .slide-link { display: block; height: 100%; color: inherit; text-decoration: none; }
    .slide-link:focus-visible { outline: 3px solid #fff; outline-offset: -6px; }
    /* linked banner: corner badge + solid button so visitors can see it opens a website */
    .slide-ad-badge { position: absolute; top: 16px; right: 16px; z-index: 3; display: inline-flex; align-items: center; gap: .35rem;
                      background: #fff; color: #0d3b66; font-size: .8rem; font-weight: 700; padding: .4rem .75rem; border-radius: 999px;
                      box-shadow: 0 4px 14px rgba(0,0,0,.25); }
    /* add/update by tanmay das 15-11-26: description + website badge button sit under each slide's image */
    .heroSwiper .swiper-slide { display: flex; flex-direction: column; background: #fff; height: auto; }
    .heroSwiper .slide-media { position: relative; overflow: hidden; border-radius: 20px 20px 0 0; }
    .heroSwiper .swiper-slide img { border-radius: 20px 20px 0 0; display: block; }
    .heroSwiper .slider-card-content { border-radius: 0; }
    .slide-caption { flex: 1; display: flex; flex-direction: column; align-items: flex-start; gap: .6rem;
                     padding: 1rem 1.25rem 2.25rem; /* bottom room for the pagination dots */ }
    .slide-desc { margin: 0; color: #4a5563; font-size: .95rem; line-height: 1.5; overflow-wrap: anywhere; }
    .heroSwiper .swiper-pagination-bullet { background: #0d3b66; }
    .slide-visit { display: inline-flex; align-items: center; gap: .4rem; font-size: .85rem; font-weight: 700; text-decoration: none;
                   color: #fff; background: #0d3b66; border-radius: 999px; padding: .4rem 1rem; box-shadow: 0 4px 12px rgba(13,59,102,.25);
                   transition: transform .2s ease, background .2s ease; max-width: 100%; }
    .slide-visit:hover, .slide-visit:focus-visible { color: #fff; background: #13806b; transform: translateX(3px); }
    .slide-visit:focus-visible { outline: 3px solid #13806b; outline-offset: 2px; }
    .slide-link img { transition: transform .4s ease; }
    .slide-link:hover img { transform: scale(1.04); }
    @media (prefers-reduced-motion: reduce) { .slide-link img, .slide-visit { transition: none; } }
    /* add/update by tanmay das 01-11-26: keep menu labels on one line (the Properties item made them wrap at ~1024px) */
    #mainNav .nav-link, header .btn-gradient { white-space: nowrap; }
    @media (min-width: 992px) and (max-width: 1199.98px) {
      #mainNav { gap: .15rem !important; }
      #mainNav .nav-link { font-size: .92rem; }
      header .ms-lg-4 { margin-left: .75rem !important; }
      header .btn-gradient { padding-left: 1rem !important; padding-right: 1rem !important; }
    }
    /* add/update by tanmay das 01-11-26: Latest Properties cards (same look as tenant/properties) */
    .property-card { background: #fff; border: 1px solid #e3e7ed; border-radius: .75rem; overflow: hidden;
                     box-shadow: 0 1px 3px rgba(0,0,0,.06); display: flex; flex-direction: column; height: 100%; }
    .property-card-media { position: relative; display: block; aspect-ratio: 16 / 10; background: #e9ecef; overflow: hidden; margin: .75rem .75rem 0; border-radius: .5rem; }
    .property-card-media img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; z-index: 1; transition: transform .35s ease; }
    .property-card-placeholder { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 2.75rem; color: #adb5bd; }
    .property-card-badges { position: absolute; top: .6rem; left: .6rem; right: .6rem; z-index: 2; display: flex; flex-wrap: wrap; gap: .35rem; }
    .property-chip { display: inline-flex; align-items: center; gap: .3rem; font-size: .75rem; font-weight: 600; padding: .3rem .6rem; border-radius: .4rem; line-height: 1; background: rgba(255,255,255,.92); color: #1C2E4A; }
    .property-card-cta { position: absolute; left: .75rem; right: .75rem; bottom: .75rem; z-index: 2; text-align: center;
                         background: #13806b; color: #fff; font-weight: 700; padding: .6rem; border-radius: .4rem;
                         opacity: 0; transform: translateY(8px); transition: opacity .2s ease, transform .2s ease; }
    .property-card-media:hover .property-card-cta,
    .property-card-media:focus-visible .property-card-cta { opacity: 1; transform: none; }
    .property-card-media:hover img { transform: scale(1.04); }
    .property-card-media:focus-visible { outline: 3px solid #13806b; outline-offset: 2px; }
    .property-card-body { padding: .9rem 1rem 1rem; display: flex; flex-direction: column; gap: .5rem; flex: 1; }
    .property-card-top, .property-card-meta { display: flex; justify-content: space-between; align-items: flex-start; gap: .75rem; }
    .property-card-title { font-family: var(--font-body); font-size: 1rem; font-weight: 700; margin: 0; line-height: 1.35; min-width: 0;
                           display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .property-card-title a { color: #1C2E4A; text-decoration: none; }
    .property-card-title a:hover { color: var(--secondary-color); }
    .property-card-price { font-weight: 700; font-size: 1.05rem; color: #1C2E4A; white-space: nowrap; }
    .property-card-meta-left { min-width: 0; }
    .property-card-address { color: #6c757d; font-size: .88rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .property-card-id { color: #6c757d; font-size: .75rem; }
    .property-card-type { color: #4a5563; font-size: .88rem; white-space: nowrap; }
    .property-card-features { list-style: none; padding: 0; margin: auto 0 0; display: flex; flex-wrap: wrap; gap: .4rem 1.1rem; color: #4a5563; font-size: .88rem; }
    .property-card-features i { color: #1C2E4A; margin-right: .25rem; }
    @media (hover: none) { .property-card-cta { opacity: 1; transform: none; } }
    @media (prefers-reduced-motion: reduce) { .property-card-media img, .property-card-cta { transition: none; } }
    /* add/update by tanmay das 06-11-26: legal popups (Privacy / Terms / Cookie) */
    .legal-modal .legal-modal-header { border-bottom: 1px solid #eef0f3; padding: 1.1rem 1.5rem; }
    .legal-modal .modal-title { color: #0d3b66; }
    .legal-modal .legal-modal-updated { color: #6c757d; }
    .legal-modal .legal-modal-body { padding: 1.25rem 1.5rem; color: #333; line-height: 1.65; }
    .legal-modal .legal-modal-body p { margin-bottom: .9rem; }
    .legal-modal .legal-modal-body ul { padding-left: 1.25rem; margin-bottom: .9rem; }
    .legal-modal .legal-modal-body .legal-subheading { font-weight: 700; color: #0d3b66; margin: 1.25rem 0 .5rem; }
    .legal-modal .legal-modal-body > :last-child { margin-bottom: 0; }
  </style>
</head>
<body>

  <!-- HEADER -->
  <header class="sticky-top header-blur">
    <nav class="navbar navbar-expand-lg container px-3 py-3">
      <a class="navbar-brand d-flex align-items-center" href="#home" aria-label="{{ $c('header.home_aria_label') }}">
        <img src="{{ \App\Support\Settings::logoUrl() }}" alt="{{ $c('site.name') }}" height="50" onerror="this.src='https://dummyimage.com/200x50/0d3b66/fff&text=Assured+Rent'">
      </a>

      <!-- Mobile Toggler -->
      <button class="navbar-toggler shadow-none border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navmenu"
              aria-controls="navmenu" aria-expanded="false" aria-label="{{ $c('header.toggle_aria_label') }}">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="navmenu">
        <div class="ms-auto">
          <ul class="navbar-nav align-items-lg-center gap-lg-3" id="mainNav">
            @foreach(['home', 'about', 'how', 'properties', 'faq', 'contact'] as $section)
            {{-- Properties: only while the Latest Properties section is shown --}}
            @if($section !== 'properties' || $featuredProperties->isNotEmpty())
            <li class="nav-item"><a class="nav-link py-2 px-2 {{ $loop->first ? 'active' : '' }}" href="#{{ $section }}">{{ $c('header.nav.' . $section) }}</a></li>
            @endif
            @endforeach
          </ul>
        </div>
        <div class="ms-lg-4 mt-3 mt-lg-0">
          <a href="{{ route('login') }}" class="btn btn-gradient px-4 py-2 rounded-pill shadow-sm">
            <i class="bi bi-box-arrow-in-right me-2"></i>{{ $c('header.login_label') }}
          </a>
        </div>
      </div>
    </nav>
  </header>

  <main>
    <!-- HERO SECTION -->
    <section id="home" class="hero-section">
      <div class="container">
        <div class="row align-items-center min-vh-75">
          <!-- Left Text Content -->
          <div class="col-lg-6" data-aos="fade-right" data-aos-duration="1000">
            <div class="pe-lg-5">
              <h1 class="hero-title">{{ $c('hero.title_before') }}<span>{{ $c('hero.title_highlight') }}</span>{{ $c('hero.title_after') }}</h1>
              <p class="hero-tagline">{{ $c('hero.tagline') }}</p>
              <p class="hero-subtitle mt-4">{{ $c('hero.subtitle') }}</p>

              <div class="d-flex gap-3 mt-4">
                <a href="#how" class="btn btn-gradient px-4 py-3 rounded-pill">{{ $c('hero.primary_button') }}</a>
                <a href="#contact" class="btn btn-outline-secondary px-4 py-3 rounded-pill fw-semibold">{{ $c('hero.secondary_button') }}</a>
              </div>

              <div class="mt-5 d-flex align-items-center gap-4">
                @foreach($c->list('hero.stats') as $stat)
                <div @if(!$loop->first) class="border-start ps-4" @endif>
                  <h4 class="mb-0 fw-bold text-dark">{{ $stat['value'] ?? '' }}</h4>
                  <small class="text-muted">{{ $stat['label'] ?? '' }}</small>
                </div>
                @endforeach
              </div>
            </div>
          </div>

          <!-- Right Slider Card -->
          <div class="col-lg-6 mt-5 mt-lg-0" data-aos="fade-left" data-aos-duration="1000">
            <div class="swiper heroSwiper hero-slider-container">
              <div class="swiper-wrapper">
                @php
                    $fallbackSlides = $c->list('hero.slider.fallback_slides');
                    $fallbackImages = [
                        'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=800&q=80',
                        'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=800&q=80',
                        'https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?auto=format&fit=crop&w=800&q=80',
                    ];
                    $fallbackIcons = ['bi-geo-alt', 'bi-shield-check', 'bi-house'];
                @endphp
                @if($allSlides->count() > 0)
                    @foreach($allSlides as $index => $slide)
                        @php
                            $fallback = $fallbackSlides ? $fallbackSlides[$index % count($fallbackSlides)] : [];
                            $imgSrc = !empty($slide['image_path']) ? asset('public/'.$slide['image_path']) : $fallbackImages[$index % 3];
                            $titleText = !empty($slide['title']) ? $slide['title'] : ($fallback['title'] ?? '');
                            $descText = !empty($slide['description']) ? $slide['description'] : ($fallback['description'] ?? '');
                            $linkUrl  = $slide['link_url'] ?? null;
                            $linkHost = $linkUrl ? preg_replace('/^www\./i', '', (string) parse_url($linkUrl, PHP_URL_HOST)) : null;
                        @endphp
                        <div class="swiper-slide">
                            <div class="slide-media">
                            {{-- add/update by tanmay das 01-11-26: an advertiser banner with a website opens it in a new tab --}}
                            @if($linkUrl)
                            <a href="{{ $linkUrl }}" target="_blank" rel="noopener noreferrer sponsored" class="slide-link"
                               aria-label="{{ $titleText }} - {{ $c('hero.slider.link_aria_suffix') }}">
                            @endif
                            @if($linkUrl)
                            <span class="slide-ad-badge"><i class="bi bi-link-45deg"></i> {{ $c('hero.slider.visit_badge') }} <i class="bi bi-box-arrow-up-right"></i></span>
                            @endif
                            <img src="{{ $imgSrc }}" alt="{{ e($titleText) }}">
                            <div class="slider-card-content">
                                <h4 class="mb-0">{{ $titleText }}</h4>
                            </div>
                            @if($linkUrl)
                            </a>
                            @endif
                            </div>
                            {{-- add/update by tanmay das 15-11-26: each slide's own description (max 200 chars) and website button under the image --}}
                            <div class="slide-caption">
                                @if($descText !== '')
                                <p class="slide-desc">{{ \Illuminate\Support\Str::limit($descText, 200) }}</p>
                                @endif
                                @if($linkUrl)
                                <a href="{{ $linkUrl }}" target="_blank" rel="noopener noreferrer sponsored" class="slide-visit">
                                    <i class="bi bi-link-45deg"></i> {{ $c('hero.slider.visit_prefix') }} {{ $linkHost ?: $c('hero.slider.visit_fallback') }} <i class="bi bi-box-arrow-up-right"></i>
                                </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @else
                    {{-- Fallbacks --}}
                    @foreach($fallbackSlides as $slide)
                    <div class="swiper-slide">
                    <div class="slide-media">
                    <img src="{{ $fallbackImages[$loop->index % 3] }}" alt="{{ $slide['image_alt'] ?? '' }}">
                    <div class="slider-card-content">
                        <h4 class="mb-0">{{ $slide['title'] ?? '' }}</h4>
                    </div>
                    </div>
                    <div class="slide-caption">
                        <p class="slide-desc"><i class="bi {{ $fallbackIcons[$loop->index % 3] }} me-1"></i> {{ $slide['description'] ?? '' }}</p>
                    </div>
                    </div>
                    @endforeach
                @endif
              </div>
              <div class="swiper-pagination"></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Scroll Indicator -->
      {{-- add/update by tanmay das 05-11-26: hidden on request --}}
      {{-- <a href="#about" class="mouse-scroll d-none d-md-flex"></a> --}}
    </section>

    {{-- add/update by tanmay das 05-11-26: brand logos from admin/ads (type Logo) --}}
    @include('frontend.partials.logo-strip', ['logoAds' => $logoAds])

    <!-- ABOUT SECTION -->
    <section id="about" class="section-pad bg-alt">
      <div class="container">
        <div class="row align-items-center g-5">
          <div class="col-lg-6" data-aos="fade-up-right">
            <div class="about-img-wrap">
              <img src="https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=800&q=80" alt="{{ $c('about.image_alt') }}" class="img-fluid">
              <div class="experience-badge">
                <h3 class="mb-0 fw-bold">
                    {{ $c('about.badge_value') }}
                </h3>
                <small>{{ $c('about.badge_label') }}</small>
              </div>
            </div>
          </div>
          <div class="col-lg-6" data-aos="fade-up-left">
            <h6 class="text-primary fw-bold text-uppercase tracking-wide mb-2">{{ $c('about.eyebrow') }}</h6>
            <h2 class="fw-bold about-title">
                {{ $c('about.title') }}
            </h2>
            <p class="about-text">{{ $c('about.intro') }}</p>
            <p class="about-text">{{ $c('about.text') }}</p>

            <div class="row g-4 mt-2">
              @php $featureIcons = ['bi-shield-check', 'bi-cash-coin', 'bi-headset', 'bi-tools']; @endphp
              @foreach($c->list('about.features') as $feature)
              <div class="col-sm-6">
                <div class="d-flex gap-3">
                  <div class="text-primary fs-3"><i class="bi {{ $featureIcons[$loop->index] ?? 'bi-check-circle' }}"></i></div>
                  <div>
                    <h5 class="fw-bold mb-1">{{ $feature['title'] ?? '' }}</h5>
                    <p class="text-muted small mb-0">{{ $feature['text'] ?? '' }}</p>
                  </div>
                </div>
              </div>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- HOW IT WORKS SECTION -->
    <section id="how" class="section-pad bg-soft">
      <div class="container">
        <div class="section-head" data-aos="fade-up">
          <h2 class="section-title">{{ $c('how.title') }}</h2>
          <p class="section-subtitle">{{ $c('how.subtitle') }}</p>
        </div>
        <div class="row g-4 justify-content-center">
          @php $stepIcons = ['bi-house-add', 'bi-person-check', 'bi-piggy-bank']; @endphp
          @foreach($c->list('how.steps') as $step)
          <div class="col-lg-4 col-md-6" data-aos="zoom-in" data-aos-delay="{{ $loop->index * 100 }}">
            <div class="feature-card d-flex flex-column">
              <div class="feature-icon"><i class="bi {{ $stepIcons[$loop->index] ?? 'bi-check-circle' }}"></i></div>
              <h4 class="fw-bold mb-3">{{ $step['title'] ?? '' }}</h4>
              <p class="text-muted mb-4">{{ $step['text'] ?? '' }}</p>
              <ul class="list-unstyled text-start small text-muted mx-auto mt-auto" style="max-width: 220px;">
                @foreach(($step['points'] ?? []) as $point)
                <li class="{{ $loop->last ? '' : 'mb-2' }}"><i class="bi bi-check-circle-fill text-primary me-2"></i> {{ $point }}</li>
                @endforeach
              </ul>
            </div>
          </div>
          @endforeach
        </div>
      </div>
    </section>

    <!-- LATEST PROPERTIES (add/update by tanmay das 01-11-26) -->
    @if($featuredProperties->isNotEmpty())
    <section id="properties" class="section-pad">
      <div class="container">
        <div class="section-head" data-aos="fade-up">
          <h2 class="section-title">{{ $c('properties.title') }}</h2>
          <p class="section-subtitle">{{ $c('properties.subtitle') }}</p>
        </div>
        <div class="row g-4">
          @foreach($featuredProperties as $property)
          @php
            $cover = $property->images->first();
            $location = collect([$property->property_address, $property->property_city, $property->property_state])->filter()->implode(', ');
            $showUrl = route('frontend.properties.show', $property->id);
          @endphp
          <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="{{ ($loop->index % 3) * 100 }}">
            <div class="property-card">
              <a href="{{ $showUrl }}" class="property-card-media" aria-label="{{ $c('properties.labels.view_aria_prefix') }} {{ $property->property_title }}">
                @if($cover && \App\Support\StoredFile::exists($cover->image_path))
                <img src="{{ asset('public/' . $cover->image_path) }}" alt="{{ $property->property_title }}" loading="lazy" onerror="this.remove();">
                @endif
                <span class="property-card-placeholder" aria-hidden="true"><i class="bi bi-house-door-fill"></i></span>
                <span class="property-card-badges">
                  @if($property->available_from)
                  <span class="property-chip"><i class="bi bi-calendar3"></i> {{ $c('properties.labels.available') }} {{ $property->available_from->format('d M Y') }}</span>
                  @endif
                </span>
                <span class="property-card-cta"><i class="bi bi-eye me-1"></i> {{ $c('properties.labels.view_property') }}</span>
              </a>
              <div class="property-card-body">
                <div class="property-card-top">
                  <h3 class="property-card-title"><a href="{{ $showUrl }}" title="{{ $property->property_title }}">{{ $property->property_title }}</a></h3>
                  <div class="property-card-price">{{ $c('properties.labels.currency') }} {{ number_format((float) $property->property_price) }}</div>
                </div>
                <div class="property-card-meta">
                  <div class="property-card-meta-left">
                    <div class="property-card-address" title="{{ $location }}">{{ $location ?: '—' }}</div>
                    @if($property->property_identifier)
                    <div class="property-card-id">{{ $c('properties.labels.id') }} {{ $property->property_identifier }}</div>
                    @endif
                  </div>
                  @if($property->house_type)
                  <div class="property-card-type"><i class="bi bi-house"></i> {{ $property->house_type }}</div>
                  @endif
                </div>
                <ul class="property-card-features">
                  <li><i class="bi bi-door-closed" aria-hidden="true"></i> {{ $property->no_of_bedrooms ?? '—' }} {{ $c('properties.labels.bedrooms') }}</li>
                  <li><i class="bi bi-droplet" aria-hidden="true"></i> {{ $property->no_of_washrooms ?? '—' }} {{ $c('properties.labels.washrooms') }}</li>
                  @if($property->pet_friendly)
                  <li><i class="bi bi-heart" aria-hidden="true"></i> {{ $c('properties.labels.pets') }}</li>
                  @endif
                  @if($property->parking_type && $property->parking_type !== 'none')
                  <li><i class="bi bi-car-front" aria-hidden="true"></i> {{ $c('properties.labels.parking') }}</li>
                  @endif
                </ul>
              </div>
            </div>
          </div>
          @endforeach
        </div>
      </div>
    </section>
    @endif

    <!-- DETAILED CONTENT (NEW SECTION) -->
    <section class="section-pad bg-alt">
      <div class="container">
        <div class="row align-items-center g-5 flex-lg-row-reverse">
          <div class="col-lg-6" data-aos="fade-left">
            <div class="position-relative">
              <img src="https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80" alt="{{ $c('why.image_alt') }}" class="img-fluid rounded-4 shadow">
            </div>
          </div>
          <div class="col-lg-6" data-aos="fade-right">
            <h6 class="text-primary fw-bold text-uppercase tracking-wide mb-2">{{ $c('why.eyebrow') }}</h6>
            <h2 class="fw-bold mb-4">{{ $c('why.title') }}</h2>
            <p class="text-muted mb-4">{{ $c('why.text') }}</p>
            <ul class="list-unstyled text-muted">
              @foreach($c->list('why.points') as $point)
              <li class="mb-3 d-flex align-items-center"><i class="bi bi-check-circle-fill text-success me-3 fs-5"></i> {{ $point }}</li>
              @endforeach
            </ul>
            <a href="#contact" class="btn btn-outline-primary px-4 py-2 mt-3 rounded-pill fw-semibold">{{ $c('why.button') }}</a>
          </div>
        </div>
      </div>
    </section>

    <!-- FAQ SECTION -->
    <section id="faq" class="section-pad bg-soft">
      <div class="container">
        <div class="section-head" data-aos="fade-up">
          <h2 class="section-title">{{ $c('faq.title') }}</h2>
          <p class="section-subtitle">{{ $c('faq.subtitle') }}</p>
        </div>
        <div class="row justify-content-center">
          <div class="col-lg-8" data-aos="fade-up">
            <div class="accordion accordion-flush bg-white rounded-4 shadow-sm p-2" id="faqAccordion">

              @foreach($c->list('faq.items') as $item)
              <div class="accordion-item border-0 {{ $loop->last ? '' : 'border-bottom' }}">
                <h2 class="accordion-header">
                  <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }} bg-white shadow-none fs-5" type="button" data-bs-toggle="collapse" data-bs-target="#q{{ $loop->iteration }}">
                    {{ $item['question'] ?? '' }}
                  </button>
                </h2>
                <div id="q{{ $loop->iteration }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}" data-bs-parent="#faqAccordion">
                  <div class="accordion-body text-muted">
                    {{ $item['answer'] ?? '' }}
                  </div>
                </div>
              </div>
              @endforeach

            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- CONTACT SECTION -->
    <section id="contact" class="section-pad bg-alt">
      <style>
        .contact-info-card {
          transition: transform 0.3s ease, box-shadow 0.3s ease;
          min-height: 120px;
        }
        .contact-info-card:hover {
          transform: translateY(-5px);
          box-shadow: 0 15px 35px rgba(0,0,0,0.1) !important;
        }
        .contact-icon-wrapper {
          width: 60px;
          height: 60px;
          font-size: 26px;
          display: flex;
          align-items: center;
          justify-content: center;
          flex-shrink: 0;
        }
      </style>
      <div class="container">
        <div class="section-head" data-aos="fade-up">
          <h2 class="section-title">{{ $c('contact.title') }}</h2>
          <p class="section-subtitle">{{ $c('contact.subtitle') }}</p>
        </div>

        <div class="row g-5 justify-content-center">

          <!-- Contact Information Cards (Left) -->
          <div class="col-lg-5" data-aos="fade-up" data-aos-delay="0">
            <div class="d-flex flex-column gap-3 h-100">
              <div class="bg-white rounded-4 shadow-sm border d-flex align-items-stretch contact-info-card overflow-hidden p-0" style="flex: 1 1 0;">
                <div style="flex: 0 0 30%;">
                  <img src="https://images.unsplash.com/photo-1586281380349-632531db7ed4?auto=format&fit=crop&w=300&q=80" alt="{{ $c('contact.email_card.image_alt') }}" class="w-100 h-100 object-fit-cover">
                </div>
                <div style="flex: 0 0 70%;" class="p-3 d-flex flex-column justify-content-center">
                  <h5 class="fw-bold mb-1">{{ $c('contact.email_card.title') }}</h5>
                  <a href="mailto:{{ $c('contact.email_card.email') }}" class="text-muted text-decoration-none">{{ $c('contact.email_card.email') }}</a>
                </div>
              </div>

              <div class="bg-white rounded-4 shadow-sm border d-flex align-items-stretch contact-info-card overflow-hidden p-0" style="flex: 1 1 0;">
                <div style="flex: 0 0 30%;">
                  <img src="https://images.unsplash.com/photo-1523206489230-c012c64b2b48?auto=format&fit=crop&w=300&q=80" alt="{{ $c('contact.whatsapp_card.image_alt') }}" class="w-100 h-100 object-fit-cover">
                </div>
                <div style="flex: 0 0 70%;" class="p-3 d-flex flex-column justify-content-center">
                  <h5 class="fw-bold mb-1">{{ $c('contact.whatsapp_card.title') }}</h5>
                  {{-- add/update by tanmay das 29-08-26: the number comes from admin/settings -> Social Links, linking to wa.me --}}
                  @if(\App\Support\Settings::whatsappUrl() !== '#')
                    <a href="{{ \App\Support\Settings::whatsappUrl() }}" target="_blank" rel="noopener"
                       class="text-muted text-decoration-none">{{ \App\Support\Settings::whatsappDisplay() }}</a>
                  @else
                    <span class="text-muted">{{ $c('contact.whatsapp_card.no_number_text') }}</span>
                  @endif
                </div>
              </div>

              <div class="bg-white rounded-4 shadow-sm border d-flex align-items-stretch contact-info-card overflow-hidden p-0" style="flex: 1 1 0;">
                <div style="flex: 0 0 30%;">
                  <img src="https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=300&q=80" alt="{{ $c('contact.message_card.image_alt') }}" class="w-100 h-100 object-fit-cover">
                </div>
                <div style="flex: 0 0 70%;" class="p-3 d-flex flex-column justify-content-center">
                  <h5 class="fw-bold mb-1">{{ $c('contact.message_card.title') }}</h5>
                  <p class="text-muted mb-0">{{ $c('contact.message_card.text') }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Contact Form (Right) -->
          <div class="col-lg-7" data-aos="fade-up" data-aos-delay="200">
            @if(session('contact_error'))
              <div class="alert alert-danger rounded-4 mb-4" role="alert">{{ session('contact_error') }}</div>
            @endif
            @if(session('success'))
              <div class="alert alert-success rounded-4 mb-4" role="alert">{{ session('success') }}</div>
            @endif

            <form class="bg-white p-4 p-lg-5 rounded-4 shadow-sm border h-100" method="POST" action="{{ route('contact.submit') }}">
              @csrf
              <h4 class="fw-bold mb-4">{{ $c('contact.form.title') }}</h4>
              <div class="row g-4">
                <div class="col-md-12">
                  <label class="form-label fw-semibold">{{ $c('contact.form.name_label') }}</label>
                  <input type="text" name="name" class="form-control form-control-lg bg-light border-0 @error('name') is-invalid @enderror" placeholder="{{ $c('contact.form.name_placeholder') }}" value="{{ old('name') }}" required>
                  @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold">{{ $c('contact.form.email_label') }}</label>
                  <input type="email" name="email" class="form-control form-control-lg bg-light border-0 @error('email') is-invalid @enderror" placeholder="{{ $c('contact.form.email_placeholder') }}" value="{{ old('email') }}" required>
                  @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
				{{-- add/update by tanmay das 29-08-26: was a duplicated email input; now a real mobile field matching the 999-999-9999 convention used on registration/profile --}}
                <div class="col-md-6">
                  <label class="form-label fw-semibold" for="contactMobile">{{ $c('contact.form.mobile_label') }}</label>
                  <input type="tel" id="contactMobile" name="mobile" class="form-control form-control-lg bg-light border-0 @error('mobile') is-invalid @enderror" placeholder="{{ $c('contact.form.mobile_placeholder') }}" value="{{ old('mobile') }}" inputmode="numeric" maxlength="12" pattern="\d{3}-\d{3}-\d{4}" title="{{ $c('contact.form.mobile_title') }}" required>
                  @error('mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                  <label class="form-label fw-semibold">{{ $c('contact.form.message_label') }}</label>
                  <textarea name="message" class="form-control bg-light border-0 @error('message') is-invalid @enderror" rows="6" placeholder="{{ $c('contact.form.message_placeholder') }}" required>{{ old('message') }}</textarea>
                  @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 mt-4">
                  <button class="btn btn-gradient px-5 py-3 rounded-pill fs-5 w-100" type="submit">
                    <i class="bi bi-send-fill me-2"></i> {{ $c('contact.form.submit_label') }}
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </section>
  </main>

  <!-- FOOTER -->
  <footer style="background-color: #08213b; border-top: 5px solid var(--accent-color);">
    <div class="container pt-5 pb-4">
      <div class="row g-5">
        <div class="col-lg-4 col-md-6">
          <img src="{{ \App\Support\Settings::logoUrl() }}" alt="{{ $c('site.name') }}" height="45" class="mb-4 bg-white p-2 rounded" onerror="this.src='https://dummyimage.com/150x45/fff/0d3b66&text=Assured+Rent'">
          <p class="text-white-50 lh-lg pe-lg-4">{{ $c('footer.about_text') }}</p>

        </div>
        <div class="col-lg-2 col-md-6 footer-links">
          <h5 class="fw-bold mb-4 text-white">{{ $c('footer.quick_links_title') }}</h5>
          <ul class="list-unstyled">
            @foreach(['home', 'about', 'how', 'properties', 'faq'] as $section)
            @if($section !== 'properties' || $featuredProperties->isNotEmpty())
            <li class="mb-3"><a href="#{{ $section }}" class="text-white-50 text-decoration-none"><i class="bi bi-chevron-right small me-2 text-primary"></i>{{ $c('footer.quick_links.' . $section) }}</a></li>
            @endif
            @endforeach
          </ul>
        </div>
        <div class="col-lg-3 col-md-6 footer-links" id="footer-legal">
          <h5 class="fw-bold mb-4 text-white">{{ $c('footer.legal_title') }}</h5>
          <ul class="list-unstyled">
            {{-- add/update by tanmay das 06-11-26: headings + content come from admin -> Legal Pages (App\Support\LegalPages) --}}
            @foreach($legalPages as $legalKey => $legal)
            <li class="mb-3"><a href="#" data-bs-toggle="modal" data-bs-target="#legalModal-{{ $legalKey }}" class="text-white-50 text-decoration-none"><i class="bi bi-chevron-right small me-2 text-primary"></i>{{ $legal['title'] }}</a></li>
            @endforeach
          </ul>
        </div>
        <div class="col-lg-3 col-md-6">
          <h5 class="fw-bold mb-4 text-white">{{ $c('footer.social_title') }}</h5>
          <p class="text-white-50 mb-3">{{ $c('footer.social_text') }}</p>
          <div class="d-flex gap-3">
            {{-- add/update by tanmay das 29-08-26: the URLs come from admin/settings -> Social Links. socialUrl() prefixes
                 https:// when the admin typed a bare domain -- a scheme-less href is relative. --}}
            @foreach(['facebook' => 'SOCIAL_FACEBOOK_URL', 'twitter-x' => 'SOCIAL_TWITTER_URL', 'linkedin' => 'SOCIAL_LINKEDIN_URL', 'instagram' => 'SOCIAL_INSTAGRAM_URL', 'youtube' => 'SOCIAL_YOUTUBE_URL'] as $icon => $setting)
            <a href="{{ \App\Support\Settings::socialUrl($setting) }}" target="_blank" rel="noopener" aria-label="{{ $c('footer.social_labels.' . $icon) }}" class="text-white bg-primary bg-opacity-25 rounded-circle p-2 d-flex align-items-center justify-content-center transition-all" style="width: 40px; height: 40px;"><i class="bi bi-{{ $icon }} fs-5"></i></a>
            @endforeach
          </div>
        </div>
      </div>
      <hr class="border-white-25 my-4" style="border-color: rgba(255,255,255,0.1);">
      <div class="text-center">
        <small class="text-white-50">{{ str_replace('{year}', date('Y'), $c('footer.copyright')) }}</small>
      </div>
    </div>
  </footer>

  <!-- MODALS -->
  {{-- add/update by tanmay das 06-11-26: legal popups, managed on admin -> Legal Pages. Content is escaped (LegalPages::render). --}}
  @foreach($legalPages as $legalKey => $legal)
  <div class="modal fade legal-modal" id="legalModal-{{ $legalKey }}" tabindex="-1" aria-labelledby="legalModalTitle-{{ $legalKey }}" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content rounded-4">
        <div class="modal-header legal-modal-header">
          <div>
            <h5 class="modal-title fw-bold" id="legalModalTitle-{{ $legalKey }}">{{ $legal['title'] }}</h5>
            @if($legal['updated_at'])
              <small class="legal-modal-updated">Last updated {{ \Carbon\Carbon::parse($legal['updated_at'])->format('F j, Y') }}</small>
            @endif
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ $c('footer.modal_close_aria_label') }}"></button>
        </div>
        <div class="modal-body legal-modal-body">
          {!! \App\Support\LegalPages::render($legal['content']) !!}
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-primary rounded-pill px-4" data-bs-dismiss="modal">{{ $c('footer.modal_close_aria_label') }}</button>
        </div>
      </div>
    </div>
  </div>
  @endforeach

  <!-- Floating Action Buttons -->
  <div class="floating-icons">
    {{-- add/update by tanmay das 29-08-26: reads the setting directly, so the number has one source --}}
    @php $waUrl = \App\Support\Settings::whatsappUrl(); @endphp
    @if($waUrl !== '#')
      <a href="{{ $waUrl }}" class="float-icon whatsapp-icon" aria-label="{{ $c('floating.whatsapp_aria_label') }}" target="_blank" rel="noopener noreferrer">
        <i class="bi bi-whatsapp"></i>
      </a>
    @endif
    <!-- <a href="#" class="float-icon chatbot-icon" aria-label="Open Chatbot">
      <i class="bi bi-chat-dots-fill"></i>
    </a> -->
  </div>

  <!-- Scripts -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  <!-- Swiper JS -->
  <script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>

  <!-- AOS Animation -->
  <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>

  <script>
    // Initialize AOS with mobile optimizations to prevent scroll delay
    AOS.init({
      once: true,
      offset: window.innerWidth < 768 ? 10 : 50,
      duration: window.innerWidth < 768 ? 400 : 800
    });

    // Initialize Swiper for Hero
    var swiper = new Swiper(".heroSwiper", {
      effect: "fade",
      grabCursor: true,
      centeredSlides: true,
      slidesPerView: "auto",
      autoplay: {
        delay: 3500,
        disableOnInteraction: false,
      },
      pagination: {
        el: ".swiper-pagination",
        clickable: true,
      },
    });

    // Smooth Scroll for Nav Links
    document.querySelectorAll('a.nav-link[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const targetId = this.getAttribute('href');
        if(targetId === '#') return;
        const targetElement = document.querySelector(targetId);
        if(targetElement) {
          window.scrollTo({
            top: targetElement.offsetTop - 70, // Adjust for sticky header
            behavior: 'smooth'
          });
          // Update active class manually
          document.querySelectorAll('a.nav-link').forEach(el => el.classList.remove('active'));
          this.classList.add('active');
        }
      });
    });

    // add/update by tanmay das 29-08-26: contact form mobile auto-format (999-999-9999),
    // same behaviour as the registration screens so the server regex always matches.
    (function () {
      const phone = document.getElementById('contactMobile');
      if (!phone) return;
      phone.addEventListener('input', function (e) {
        const v = e.target.value.replace(/[^\d]/g, '').slice(0, 10);
        if (v.length > 6) {
          e.target.value = `${v.slice(0,3)}-${v.slice(3,6)}-${v.slice(6)}`;
        } else if (v.length > 3) {
          e.target.value = `${v.slice(0,3)}-${v.slice(3)}`;
        } else {
          e.target.value = v;
        }
        e.target.setCustomValidity('');
      });
      phone.addEventListener('invalid', function () {
        phone.setCustomValidity(@json($c('contact.form.mobile_invalid')));
      });
    })();
  </script>
  <x-chatbot />
</body>
</html>
