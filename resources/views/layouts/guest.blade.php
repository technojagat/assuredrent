<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>@yield('title', 'Welcome') | Landlord/Tenant</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- AdminLTE CSS -->
  <link rel="stylesheet" href="{{ asset('assets/adminlte/plugins/fontawesome-free/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/adminlte/css/adminlte.min.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/adminlte/plugins/icheck-bootstrap/icheck-bootstrap.min.css') }}">

  @stack('styles')
</head>

<body class="hold-transition login-page">
  @yield('content')

  <!-- AdminLTE Scripts -->
  <script src="{{ asset('assets/adminlte/plugins/jquery/jquery.min.js') }}"></script>
  <script src="{{ asset('assets/adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
  <script src="{{ asset('assets/adminlte/js/adminlte.min.js') }}"></script>

  @stack('scripts')
</body>

</html>