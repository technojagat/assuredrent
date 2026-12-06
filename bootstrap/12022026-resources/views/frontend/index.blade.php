<!DOCTYPE html>
<html lang="en" class="h-100">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Assured Rent | Home</title>

  <!-- Favicon -->
  <link rel="icon" href="https://assuredrent.com/public/images/favicon.ico" type="image/ico" />

  <!-- Bootstrap & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <!-- AOS -->
  <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">

  <!-- Custom -->
  <link href="{{asset('public/frontend/style.css')}}" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

  <!-- HEADER -->
  <header class="sticky-top bg-white header-blur">
    <nav class="navbar navbar-expand-lg navbar-light container-fluid px-3 py-2">
      <a class="navbar-brand d-flex align-items-center" href="#home" aria-label="Go to home">
        <img src="https://assuredrent.com/public/images/logo.png" alt="Assured Rent" height="46" class="me-2">
      </a>

      <!-- Mobile Toggler -->
      <button class="navbar-toggler shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navmenu"
              aria-controls="navmenu" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="navmenu">
        <!-- NAV LIST (desktop gets moving indicator; hidden on mobile) -->
        <div class="nav-wrap ms-auto">
          <ul class="navbar-nav align-items-lg-center gap-lg-2" id="mainNav">
            <li class="nav-item"><a class="nav-link link-underline py-2 px-2" href="#home">Home</a></li>
            <li class="nav-item"><a class="nav-link link-underline py-2 px-2" href="#about">About Us</a></li>
            <li class="nav-item"><a class="nav-link link-underline py-2 px-2" href="#how">How It Works</a></li>
            <li class="nav-item"><a class="nav-link link-underline py-2 px-2" href="#faq">FAQ</a></li>
            <li class="nav-item"><a class="nav-link link-underline py-2 px-2" href="#contact">Contact Us</a></li>
          </ul>
          <span class="nav-indicator d-none d-lg-block" id="navIndicator" aria-hidden="true"></span>
        </div>

        <div class="ms-lg-3 mt-3 mt-lg-0">
          <a href="{{route('login')}}" class="btn btn-primary btn-gradient btn-elevate px-4">
            <i class="bi bi-box-arrow-in-right me-1"></i> Login / Register
          </a>
        </div>
      </div>
    </nav>
    <div class="header-divider"></div>
  </header>

  <main class="flex-grow-1">
<!-- AD SLIDER (Ads first, then Banners) -->
<section id="home" class="ad-slider">
    <div id="adCarousel" class="carousel slide" data-bs-ride="carousel">
        <div class="carousel-inner">

            @if($allSlides->count() > 0)
                @foreach($allSlides as $slide)
                    <div class="carousel-item @if($loop->first) active @endif">
                        <img
                            src="{{ asset('public/'.$slide['image_path']) }}"
                            class="d-block w-100 ad-img"
                            alt="{{ $slide['title'] ? e($slide['title']) : ($slide['type'] == 'ad' ? 'Sponsored Ad' : 'Banner '.$slide['id']) }}"
                            loading="lazy">
                        @if($slide['type'] == 'ad')
                            <div class="ad-badge">Sponsored</div>
                        @endif
                        @if($slide['title'] || $slide['description'])
                            <div class="ad-caption container">
                                @if($slide['title'])
                                    <h2 class="ad-title">{{ $slide['title'] }}</h2>
                                @endif
                                @if($slide['description'])
                                    <p class="ad-text">{{ $slide['description'] }}</p>
                                @endif
                                @if($slide['type'] == 'ad')
                                    <span class="ad-tag">Advertisement</span>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            @else
                {{-- Fallback (no banners or ads created yet) --}}
                <div class="carousel-item active">
                    <img src="{{asset('public/frontend/1.jpg')}}" class="d-block w-100 ad-img" alt="Premium Family Apartments">
                    <div class="ad-caption container">
                        <h2 class="ad-title">Premium Family Apartments</h2>
                        <p class="ad-text">Spacious 2/3 BHK homes with modern amenities and 24×7 security.</p>
                    </div>
                </div>
                <div class="carousel-item">
                    <img src="{{asset('public/frontend/2.jpg')}}" class="d-block w-100 ad-img" alt="Assured Rent for Owners">
                    <div class="ad-caption container">
                        <h2 class="ad-title">Assured Rent for Owners</h2>
                        <p class="ad-text">Guaranteed on-time payments with tenant verification built-in.</p>
                    </div>
                </div>
                <div class="carousel-item">
                    <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1800&q=80"
                         class="d-block w-100 ad-img" alt="City-Center Rentals">
                    <div class="ad-caption container">
                        <h2 class="ad-title">City-Center Rentals</h2>
                        <p class="ad-text">Live close to work, transit, and entertainment—limited inventory.</p>
                    </div>
                </div>
            @endif

        </div>

        <!-- Controls -->
        <button class="carousel-control-prev" type="button" data-bs-target="#adCarousel" data-bs-slide="prev" aria-label="Previous ad">
            <span class="carousel-control-prev-icon"></span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#adCarousel" data-bs-slide="next" aria-label="Next ad">
            <span class="carousel-control-next-icon"></span>
        </button>

        <!-- Indicators -->
        @if($allSlides->count() > 0)
            <div class="carousel-indicators">
                @foreach($allSlides as $i => $slide)
                    <button type="button"
                            data-bs-target="#adCarousel"
                            data-bs-slide-to="{{ $i }}"
                            class="@if($i===0) active @endif"
                            aria-label="Slide {{ $i+1 }}">
                    </button>
                @endforeach
            </div>
        @else
            <div class="carousel-indicators">
                <button type="button" data-bs-target="#adCarousel" data-bs-slide-to="0" class="active" aria-label="Slide 1"></button>
                <button type="button" data-bs-target="#adCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
                <button type="button" data-bs-target="#adCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
            </div>
        @endif
    </div>
</section>


    <!-- ABOUT -->
    <section id="about" class="section-pad bg-soft">
      <div class="container px-3">
        <div class="section-head" data-aos="fade-up">
          <h2 class="section-title">About Us</h2>
          <p class="section-subtitle">Built for owners & tenants who value trust and time.</p>
        </div>
        <div class="row align-items-center g-4">
          <div class="col-md-6" data-aos="fade-right">
            <h3 class="fw-semibold">Your trusted rental partner</h3>
            <p class="text-muted mt-3">We simplify renting with technology, verified profiles, and guaranteed payments.</p>
            <ul class="list-unstyled mt-3">
              <li class="mb-2"><i class="bi bi-shield-check text-primary me-2"></i>Verified listings & tenants</li>
              <li class="mb-2"><i class="bi bi-cash-coin text-accent me-2"></i>Assured monthly rent</li>
              <li class="mb-2"><i class="bi bi-headset text-teal me-2"></i>Dedicated support</li>
            </ul>
          </div>
          <div class="col-md-6" data-aos="fade-left">
            <div class="img-zoom rounded-4 overflow-hidden shadow-lg">
              <img src="https://images.unsplash.com/photo-1570129477492-45c003edd2be?auto=format&fit=crop&w=1200&q=80" alt="About" class="w-100">
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- HOW IT WORKS -->
    <section id="how" class="section-pad parallax text-white">
      <div class="container px-3">
        <div class="section-head" data-aos="fade-up">
          <h2 class="section-title text-white">How It Works</h2>
          <p class="section-subtitle text-white-50">Three simple steps to start earning or renting smarter.</p>
        </div>
        <div class="row g-4">
          <div class="col-md-4" data-aos="zoom-in">
            <div class="card-glass p-4 text-center h-100 hover-lift">
              <i class="bi bi-house-door display-5 mb-3"></i>
              <h5>List Your Property</h5>
              <p class="mb-0 text-white-75">Create a listing with photos, rent, and amenities in minutes.</p>
            </div>
          </div>
          <div class="col-md-4" data-aos="zoom-in" data-aos-delay="150">
            <div class="card-glass p-4 text-center h-100 hover-lift">
              <i class="bi bi-people display-5 mb-3"></i>
              <h5>Get Verified Tenants</h5>
              <p class="mb-0 text-white-75">We screen applications for identity, background, and employment.</p>
            </div>
          </div>
          <div class="col-md-4" data-aos="zoom-in" data-aos-delay="300">
            <div class="card-glass p-4 text-center h-100 hover-lift">
              <i class="bi bi-cash-stack display-5 mb-3"></i>
              <h5>Receive Assured Rent</h5>
              <p class="mb-0 text-white-75">Timely payments every month, with transparent statements.</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- FAQ -->
    <section id="faq" class="section-pad bg-alt">
      <div class="container px-3">
        <div class="section-head" data-aos="fade-up">
          <h2 class="section-title">Frequently Asked Questions</h2>
          <p class="section-subtitle">Quick answers to common queries.</p>
        </div>

        <div class="accordion accordion-flush fancy-accordion mx-auto" id="faqAccordion" style="max-width: 920px;">
          <div class="accordion-item">
            <h2 class="accordion-header">
              <button class="accordion-button" data-bs-toggle="collapse" data-bs-target="#q1">
                How do I list my property?
              </button>
            </h2>
            <div id="q1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
              <div class="accordion-body">Register, add your property details and photos, and go live within minutes.</div>
            </div>
          </div>

          <div class="accordion-item">
            <h2 class="accordion-header">
              <button class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#q2">
                Is there any listing fee?
              </button>
            </h2>
            <div id="q2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
              <div class="accordion-body">Listing is free. A nominal success fee applies after confirmed rentals.</div>
            </div>
          </div>

          <div class="accordion-item">
            <h2 class="accordion-header">
              <button class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#q3">
                Are tenants verified?
              </button>
            </h2>
            <div id="q3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
              <div class="accordion-body">Yes—identity, background, and employment checks before approval.</div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- CONTACT -->
    <section id="contact" class="section-pad">
      <div class="container px-3">
        <div class="section-head" data-aos="fade-up">
          <h2 class="section-title">Contact Us</h2>
          <p class="section-subtitle">We’ll get back within 24 hours.</p>
        </div>

        <div class="row justify-content-center">
          <div class="col-lg-8" data-aos="fade-up" data-aos-delay="100">
            <form class="card border-0 shadow-sm rounded-4 p-4 bg-white form-elevate">
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label">Your Name</label>
                  <input type="text" class="form-control" placeholder="John Doe" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Your Email</label>
                  <input type="email" class="form-control" placeholder="you@example.com" required>
                </div>
                <div class="col-12">
                  <label class="form-label">Message</label>
                  <textarea class="form-control" rows="5" placeholder="How can we help?" required></textarea>
                </div>
                <div class="col-12 text-center">
                  <button class="btn btn-gradient btn-elevate px-5 mt-2" type="submit">
                    <i class="bi bi-send me-1"></i> Send Message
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
  <footer class="mt-auto footer-dark text-white">
    <div class="container px-3 py-4 d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">
      <div class="small text-white-50">
        © <span id="year"></span> Assured Rent. All rights reserved.
      </div>
      <div class="d-flex gap-3 small">
        <a href="#" class="link-light link-opacity-75-hover" data-bs-toggle="modal" data-bs-target="#termsModal">Terms & Conditions</a>
        <span class="text-white-25">|</span>
        <a href="#" class="link-light link-opacity-75-hover" data-bs-toggle="modal" data-bs-target="#privacyModal">Privacy Policy</a>
      </div>
    </div>
  </footer>

  <!-- MODALS -->
  <div class="modal fade" id="termsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4">
        <div class="modal-header border-0">
          <h5 class="modal-title">Terms & Conditions</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body pt-0">
          <p>Dummy terms for demonstration purposes only. Replace with your legal copy.</p>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="privacyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4">
        <div class="modal-header border-0">
          <h5 class="modal-title">Privacy Policy</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body pt-0">
          <p>Dummy privacy policy for demonstration purposes only.</p>
        </div>
      </div>
    </div>
  </div>

  <!-- MOVE TO TOP BUTTON -->
  <button id="topBtn" class="btn btn-primary btn-gradient rounded-circle btn-to-top" aria-label="Back to top">
    <i class="bi bi-arrow-up"></i>
  </button>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
  <script src="{{asset('public/frontend/script.js')}}"></script>
</body>
</html>
