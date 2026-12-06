<!DOCTYPE html>
<html lang="en" class="h-100">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Under Maintenance | Assured Rent</title>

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
  <header class="bg-white header-blur">
    <nav class="navbar navbar-expand-lg navbar-light container-fluid px-3 py-2">
      <a class="navbar-brand d-flex align-items-center" href="{{ route('home') }}" aria-label="Go to home">
        <img src="{{ \App\Support\Settings::logoUrl() }}" alt="Assured Rent" height="80" class="me-2">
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
              <i class="bi bi-tools text-primary" style="font-size:4rem;"></i>
              <h2 class="section-title mt-3">We'll Be Right Back</h2>
              <p class="section-subtitle">
                {{ $message }}
              </p>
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
