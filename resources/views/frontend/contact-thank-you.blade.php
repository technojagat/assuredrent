<!DOCTYPE html>
<html lang="en" class="h-100">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Message Sent | Assured Rent</title>

  <!-- Favicon -->
  <link rel="icon" href="{{ \App\Support\Settings::faviconUrl() }}" type="image/png" />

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
      <a class="navbar-brand d-flex align-items-center" href="{{ route('home') }}" aria-label="Go to home">
        {{-- add/update by tanmay das 29-08-26: was height="80", which overflowed the viewport at 375px; matches the homepage header --}}
        <img src="{{ \App\Support\Settings::logoUrl() }}" alt="Assured Rent" height="50" class="me-2">
      </a>
    </nav>
    <div class="header-divider"></div>
  </header>

  <main class="flex-grow-1 d-flex align-items-center">
    <section class="section-pad w-100">
      <div class="container px-3">
        <div class="row justify-content-center">
          <div class="col-lg-7 text-center" data-aos="fade-up">
            <div class="card border-0 shadow-sm rounded-4 p-5 bg-white form-elevate">
              <i class="bi bi-check-circle-fill text-success" style="font-size:4rem;"></i>
              <h2 class="section-title mt-3">Message Sent!</h2>
              <p class="section-subtitle">
                Thanks for reaching out — we've received your message and will get back to you within 24 hours.
                A confirmation email is on its way to your inbox.
              </p>
              <div class="mt-4">
                <a href="{{ route('home') }}" class="btn btn-gradient btn-elevate px-5">
                  <i class="bi bi-house-door me-1"></i> Back to Home
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <!-- FOOTER -->
  <footer class="mt-auto footer-dark text-white">
    <div class="container px-3 py-4 d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">
      <div class="small text-white-50">
        © <span id="year"></span> AssuredRent.com all rights reserved.
      </div>
    </div>
  </footer>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
  <script>
    AOS.init();
    document.getElementById('year').textContent = new Date().getFullYear();
  </script>
</body>
</html>
