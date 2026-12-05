<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>@yield('title', 'Admin Panel')</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
<!--   <link rel="icon" href="{{asset('public/images/favicon.png')}}"> -->
  <link rel="icon" href="{{ config('assured.brand.favicon_url') ?? asset('public/images/favicon.png') }}">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <!-- Stylesheets -->
  <link rel="stylesheet" href="{{asset('public/admin/plugins/fontawesome-free/css/all.min.css')}}">
  <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
  <link rel="stylesheet" href="{{asset('public/admin/plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css')}}">
  <link rel="stylesheet" href="http://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
  <link rel="stylesheet" href="{{asset('public/admin/plugins/select2/css/select2.min.css')}}">
  <link rel="stylesheet" href="{{asset('public/admin/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css')}}">
  <link rel="stylesheet" href="{{asset('public/admin/plugins/icheck-bootstrap/icheck-bootstrap.min.css')}}">
  <link rel="stylesheet" href="{{asset('public/admin/plugins/jqvmap/jqvmap.min.css')}}">
  <link rel="stylesheet" href="{{asset('public/admin/dist/css/adminlte.min.css')}}">
  <link rel="stylesheet" href="{{asset('public/admin/plugins/overlayScrollbars/css/OverlayScrollbars.min.css')}}">
  <link rel="stylesheet" href="{{asset('public/admin/plugins/daterangepicker/daterangepicker.css')}}">
  <link rel="stylesheet" href="{{asset('public/admin/plugins/summernote/summernote-bs4.css')}}">
  <link rel="stylesheet" href="{{asset('public/admin/dist/css/lightbox.min.css')}}">
  <link rel="stylesheet" href="{{asset('public/admin/dist/css/style.css')}}">
  <link rel="stylesheet" href="{{asset('public/admin/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css')}}">
  <link rel="stylesheet" href="{{asset('public/admin/plugins/datatables-responsive/css/responsive.bootstrap4.min.css')}}">
  <link href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700" rel="stylesheet">
  <link href="{{ asset('public/css/address-autocomplete.css') }}" rel="stylesheet">
  <link rel="stylesheet" href="{{asset('public/admin/css/custom-style.css')}}">
  @stack('styles')
  @yield('style')




</head>

<body class="hold-transition sidebar-mini layout-fixed">

   <!-- Global Dashboard Loader -->
  <div id="app-loader" class="app-loader" aria-live="polite" aria-busy="true" aria-label="Loading">
    <div class="app-loader__glass">
      <!-- Optional logo -->
      <img src="{{ asset('public/images/Preloader.gif') }}" alt="" class="app-loader__logo" >
<!-- 
      <div class="app-loader__spinner" role="status"></div>
      <div class="app-loader__text">Loading…</div> -->
    </div>
  </div>

  <div class="wrapper">


  {{-- Navbar --}}
  @include('layouts.partials.navbar')

  {{-- Sidebar --}}
  @include('layouts.partials.sidebar')

  {{-- Main Content --}}
  <div class="content-wrapper p-3">
    @yield('content')

    {{-- Footer --}}
  @include('layouts.partials.footer')
  </div>

  

</div>

{{-- JS Scripts --}}
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{asset('public/admin/plugins/jquery-ui/jquery-ui.min.js')}}"></script>
<script src="{{asset('public/admin/plugins/bootstrap/js/bootstrap.bundle.min.js')}}"></script>
<script src="{{asset('public/admin/plugins/chart.js/Chart.min.js')}}"></script>
<script src="{{asset('public/admin/plugins/sparklines/sparkline.js')}}"></script>
<script src="{{asset('public/admin/plugins/jqvmap/jquery.vmap.min.js')}}"></script>
<script src="{{asset('public/admin/plugins/jqvmap/maps/jquery.vmap.usa.js')}}"></script>
<script src="{{asset('public/admin/plugins/jquery-knob/jquery.knob.min.js')}}"></script>
<script src="{{asset('public/admin/plugins/moment/moment.min.js')}}"></script>
<script src="{{asset('public/admin/plugins/daterangepicker/daterangepicker.js')}}"></script>
<script src="{{asset('public/admin/plugins/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js')}}"></script>
<script src="{{ asset('public/js/tenant-wizard.js') }}"></script>
<script src="{{asset('public/admin/plugins/summernote/summernote-bs4.min.js')}}"></script>
<script src="{{asset('public/admin/plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js')}}"></script>
<script src="{{asset('public/admin/plugins/select2/js/select2.full.min.js')}}"></script>
<script src="{{asset('public/admin/plugins/datatables/jquery.dataTables.min.js')}}"></script>
<script src="{{asset('public/admin/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js')}}"></script>
<script src="{{asset('public/admin/plugins/datatables-responsive/js/dataTables.responsive.min.js')}}"></script>
<script src="{{asset('public/admin/plugins/datatables-responsive/js/responsive.bootstrap4.min.js')}}"></script>
<script src="{{asset('public/admin/plugins/jquery-validation/jquery.validate.min.js')}}"></script>
<script src="{{asset('public/admin/plugins/jquery-validation/additional-methods.min.js')}}"></script>
<script src="{{asset('public/admin/dist/js/adminlte.js')}}"></script>
<script src="{{asset('public/admin/dist/js/pages/dashboard.js')}}"></script>
<script src="{{asset('public/admin/dist/js/demo.js')}}"></script>
<script src="{{asset('public/admin/dist/js/lightbox.min.js')}}"></script>
<script src="{{asset('public/admin/dist/js/script.js')}}"></script>
<script type="text/javascript" src="{{asset('public/admin/js/notify.js')}}"></script>
<!-- <script type="text/javascript" src="{{ asset('public/js/address-autocomplete.js') }}"></script> -->
<script src="https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/ckeditor.js"></script>
<script src="https://cdn.jsdelivr.net/npm/inputmask@5.0.8/dist/inputmask.min.js"></script>

<!-- <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> -->

<script>
  $.widget.bridge('uibutton', $.ui.button)
</script>

{{-- Notifications --}}
@if(session()->has('success'))
<script>
  $(function(){
    $.notify("{{session('success')}}", {
      globalPosition:'top center', className:'success'
    });
  });
</script>
@endif

@if(session()->has('error'))
<script>
  $(function(){
    $.notify("{{session('error')}}", {
      globalPosition:'top center', className:'error'
    });
  });
</script>
@endif

{{-- Image Preview --}}
<script>
  $(document).ready(function () {
    const previewImage = (inputId, imgId) => {
      $(`#${inputId}`).change(function (e) {
        let reader = new FileReader();
        reader.onload = function (e) {
          $(`#${imgId}`).attr('src', e.target.result);
        }
        reader.readAsDataURL(e.target.files[0]);
      });
    };

    previewImage('image', 'showImage');
    previewImage('image_one', 'showImageOne');
    previewImage('image_two', 'showImageTwo');
    previewImage('image_three', 'showImageThree');
    previewImage('image_four', 'showImageFour');
  });
</script>

{{-- Select2 --}}
<script>
  $(function () {
    $('.select2').select2();
    $('.select2bs4').select2({ theme: 'bootstrap4' });
  });
</script>

{{-- CKEditor --}}
<script>
  if(document.querySelector('#description')){
    ClassicEditor.create(document.querySelector('#description')).catch(error => console.error(error));
  }
</script>

{{-- DataTables --}}
<script>
  $(function () {
    $('#jdata_table').DataTable({
      responsive: true,
      autoWidth: false
    });
  });
</script>
<script>
  document.addEventListener('input', function (e) {
    if (!e.target.classList.contains('postal-format')) return;
    let v = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g,'');
    if (v.length > 3) v = v.slice(0,3) + ' ' + v.slice(3,6);
    e.target.value = v.slice(0, 7);
  }, { passive: true });
</script>

{{-- Custom Scripts --}}
@stack('scripts')
@yield('script')


@include('layouts.partials.custom-script')

<script>
(function () {
  function lockFooter() {
    var cw = document.querySelector('.content-wrapper');
    if (!cw) return;
    // Remove AdminLTE inline styles so our CSS can take over
    cw.style.minHeight = '';
    cw.style.height = '';
  }

  // Run immediately, after load, and on resize
  lockFooter();
  window.addEventListener('load', lockFooter);
  window.addEventListener('resize', lockFooter);

  // DataTables / Select2 / tabs can trigger AdminLTE relayouts—cover those
  if (window.jQuery) {
    jQuery(document).on('draw.dt', lockFooter);
    jQuery(document).on('shown.bs.tab shown.bs.collapse', lockFooter);
    jQuery(document).on('select2:open select2:close', lockFooter);
  }

  // If AdminLTE re-injects inline styles later, strip them again
  var cw = document.querySelector('.content-wrapper');
  if (cw && 'MutationObserver' in window) {
    var obs = new MutationObserver(function (muts) {
      for (var m of muts) {
        if (m.type === 'attributes' && m.attributeName === 'style') {
          cw.style.minHeight = '';
          cw.style.height = '';
        }
      }
    });
    obs.observe(cw, { attributes: true, attributeFilter: ['style'] });
  }
})();
</script>

</body>
</html>
