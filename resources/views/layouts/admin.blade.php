<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>@yield('title', 'Admin Panel')</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
<!--   <link rel="icon" href="{{asset('public/images/favicon.png')}}"> -->
  <link rel="icon" href="{{ \App\Support\Settings::faviconUrl() }}">{{-- add/update by tanmay das 01-11-26: admin/settings -> Logo & Favicon --}}
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <script>
    // add/update by tanmay das 18-07-26
    // Site-wide: stamp the visitor's real IANA timezone into a cookie on every page load,
    // so any form (property create/edit, etc.) can rely on it server-side even if a
    // page-specific script fails to run in time for that form's own submit.
    (function () {
      try {
        var tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
        if (tz) {
          document.cookie = 'client_timezone=' + encodeURIComponent(tz) + '; path=/; max-age=' + (60 * 60 * 24 * 30) + '; SameSite=Lax';
        }
      } catch (e) {}
    })();
  </script>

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
  <link href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,600,700,900" rel="stylesheet">
  <link href="{{ asset('public/css/address-autocomplete.css') }}" rel="stylesheet">
  {{-- add/update by tanmay das 23-07-26 - cache-bust so edits to this file are picked up without a hard refresh --}}
  <link rel="stylesheet" href="{{ asset('public/admin/css/custom-style.css') }}?v={{ @filemtime(public_path('admin/css/custom-style.css')) }}">
  <link rel="stylesheet" href="{{ asset('public/admin/css/modern-datepicker.css') }}?v={{ @filemtime(public_path('admin/css/modern-datepicker.css')) }}">
  @stack('styles')
  @yield('style')

</head>

<body class="hold-transition sidebar-mini layout-fixed {{ auth()->check() ? 'role-' . auth()->user()->role : '' }}"> {{-- add/update by tanmay das 19-10-26: role class, used by admin-only tab styling --}}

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

{{-- add/update by tanmay das 29-08-26: notification chat box, all roles. Sits here rather
     than in the navbar partial so nothing above it can capture its position:fixed. --}}
{{-- add/update by tanmay das 01-09-26: not on the notifications page itself -- the box would
     duplicate the list that page already shows, and it sits over the Action column. --}}
@auth
    @unless(request()->routeIs('admin.notifications.index'))
    @include('layouts.partials.notification_chatbox', [
        'items'      => \App\Services\NotificationFeed::for(auth()->user()),
        'pollUrl'    => route('notifications.index'),
        'dismissUrl' => route('notifications.dismiss'),
        // add/update by tanmay das 01-09-26: admins land on the full notifications page and open
        // the item from there; landlord/tenant rows still link straight to their own item.
        'rowUrl'     => null, // add/update by tanmay das 05-11-26: rows open their own item for every role, and opening one marks it read // was: add/update by tanmay das 19-10-26: system-role users too
    ])
    @endunless
@endauth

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
{{-- add/update by tanmay das 25-09-26: versioned, so a cached copy can't keep guarding step 3's old credit report upload --}}
<script src="{{ asset('public/js/tenant-wizard.js') }}?v={{ filemtime(public_path('js/tenant-wizard.js')) }}"></script>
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
<script src="{{ asset('public/admin/dist/js/script.js') }}?v={{ @filemtime(public_path('admin/dist/js/script.js')) }}"></script>
<script type="text/javascript" src="{{asset('public/admin/js/notify.js')}}"></script>
<!-- <script type="text/javascript" src="{{ asset('public/js/address-autocomplete.js') }}"></script> -->
<script src="https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/ckeditor.js"></script>
<script src="https://cdn.jsdelivr.net/npm/inputmask@5.0.8/dist/inputmask.min.js"></script>

<!-- <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> -->

<script>
  $.widget.bridge('uibutton', $.ui.button)
</script>

{{-- Notifications --}}
{{-- add/update by tanmay das 14-10-26: flash messages show as a centred popup with an OK button
     instead of the top toast ($.notify). @json() escapes the text for JS, so apostrophes and quotes
     render as typed (the old "{{ }}" inside a JS string showed them as &#039;). --}}
@if(session()->has('success') || session()->has('error'))
<script>
  $(function(){
    var flashes = [];
    @if(session()->has('success'))
      flashes.push({ icon: 'success', title: 'Success', text: @json((string) session('success')) });
    @endif
    @if(session()->has('error'))
      flashes.push({ icon: 'error', title: 'Error', text: @json((string) session('error')) });
    @endif

    (function next() {
      var f = flashes.shift();
      if (!f) return;
      Swal.fire({
        icon: f.icon,
        title: f.title,
        text: f.text,
        confirmButtonText: 'OK',
        confirmButtonColor: '#1C2E4A'
      }).then(next);
    })();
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

{{-- add/update by tanmay das 07-10-26: tab strips stay on one row, with left/right arrows when they overflow --}}
<script src="{{ asset('public/admin/js/tab-scroller.js') }}?v={{ @filemtime(public_path('admin/js/tab-scroller.js')) }}"></script>
{{-- add/update by tanmay das 27-10-26: shared fixes for the Canada Post address search boxes (AddressSearch.enhance) --}}
<script src="{{ asset('public/js/address-search-helpers.js') }}?v={{ @filemtime(public_path('js/address-search-helpers.js')) }}"></script>
{{-- add/update by tanmay das 27-10-26: month/year dropdown date picker for every <input type="date"> --}}
<script src="{{ asset('public/admin/js/modern-datepicker.js') }}?v={{ @filemtime(public_path('admin/js/modern-datepicker.js')) }}"></script>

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
