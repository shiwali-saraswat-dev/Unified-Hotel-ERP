<!DOCTYPE html>
<html lang="en">
  <head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <!-- 
      CSRF Token for AJAX Requests:
      Laravel requires a CSRF token to validate POST/PUT/DELETE requests.
      We expose the token in a meta tag so JavaScript (external files) can access it.
    -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Purple Admin</title>
    <!-- plugins:css -->
    <link rel="stylesheet" href="{{ asset('public/admin/assets/vendors/mdi/css/materialdesignicons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('public/admin/assets/vendors/ti-icons/css/themify-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('public/admin/assets/vendors/css/vendor.bundle.base.css') }}">
    <link rel="stylesheet" href="{{ asset('public/admin/assets/vendors/font-awesome/css/font-awesome.min.css') }}">
    <!-- endinject -->
    <!-- Plugin css for this page -->
    <link rel="stylesheet" href="{{ asset('public/admin/assets/vendors/font-awesome/css/font-awesome.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('public/admin/assets/vendors/bootstrap-datepicker/bootstrap-datepicker.min.css') }}">
    <!-- End plugin css for this page -->
    <!-- inject:css -->
    <!-- endinject -->
    <!-- Layout styles -->
    <link rel="stylesheet" href="{{ asset('public/admin/assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('public/admin/css/developer.css') }}">
    <!-- End layout styles -->

    <!-- 
      Load jQuery ONLY ONCE:
      Multiple jQuery versions can override previous configurations like ajaxSetup,
      causing CSRF token to not be sent → resulting in "CSRF token mismatch" error.
    -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
      /*
        Global AJAX Setup:
        - Automatically attaches CSRF token in every AJAX request header.
        - Prevents the need to manually pass _token in each request.
        - withCredentials ensures session cookies are sent (important for CSRF validation).
      */
      $.ajaxSetup({
          headers: {
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
          },
          xhrFields: {
              withCredentials: true  // ensures Laravel session cookie is sent with request
          }
      });
    </script>

    <!-- Toastr for this page(Order is important) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <!-- IMPORTANT: Do NOT load jQuery again. It will override ajaxSetup and break CSRF handling. -->
    <!-- <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script> -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <!-- End Toastr for this page -->

    <!-- SweetAlert for this page(Order is important) -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- End SweetAlert for this page -->

    <!-- Fancybox for this page(Order is important) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui/dist/fancybox.css"/>
    <script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui/dist/fancybox.umd.js"></script>
    <!-- End Fancybox for this page -->

    <link rel="shortcut icon" href="{{ asset('public/admin/assets/images/favicon.png') }}" />
  </head>
  <body>
    @include('admin.elements.toastr_flash')

    <div class="container-scroller">
      <!-- partial:../../partials/_navbar.html -->
      @include('admin.elements.top_navbar')
      <!-- partial -->

      <div class="container-fluid page-body-wrapper">
        <!-- partial:../../partials/_sidebar.html -->
        @auth('admin')
          @include('admin.elements.sidebar')
        @endauth
        <!-- partial -->
        <div class="main-panel">

          <div class="content-wrapper">
            <div class="page-header">
              @include('admin.elements.breadcrumb')
            </div>
            <div class="row">
              @yield('content')
            </div>
          </div>
          <!-- content-wrapper ends -->

          <!-- partial:../../partials/_footer.html -->
          @include('admin.elements.footer')
          <!-- partial -->
        </div>
        <!-- main-panel ends -->
      </div>
      <!-- page-body-wrapper ends -->
    </div>
    <!-- container-scroller -->

    <!-- plugins:js -->
    <script src="{{ asset('public/admin/assets/vendors/js/vendor.bundle.base.js') }}"></script>
    <!-- endinject -->
    <!-- Plugin js for this page -->
    <script src="{{ asset('public/admin/assets/vendors/select2/select2.min.js') }}"></script>
    <script src="{{ asset('public/admin/assets/vendors/typeahead.js/typeahead.bundle.min.js') }}"></script>

    <script src="{{ asset('public/admin/assets/vendors/chart.js/chart.umd.js') }}"></script>
    <script src="{{ asset('public/admin/assets/vendors/bootstrap-datepicker/bootstrap-datepicker.min.js') }}"></script>
    <!-- End plugin js for this page -->
    <!-- inject:js -->
    <script src="{{ asset('public/admin/assets/js/off-canvas.js') }}"></script>
    <script src="{{ asset('public/admin/assets/js/misc.js') }}"></script>
    <script src="{{ asset('public/admin/assets/js/settings.js') }}"></script>
    <script src="{{ asset('public/admin/assets/js/todolist.js') }}"></script>
    <script src="{{ asset('public/admin/assets/js/jquery.cookie.js') }}"></script>
    <!-- endinject -->
    <!-- Custom js for this page -->
    <script src="{{ asset('public/admin/assets/js/dashboard.js') }}"></script>
    <script src="{{ asset('public/admin/assets/js/file-upload.js') }}"></script>
    <script src="{{ asset('public/admin/assets/js/typeahead.js') }}"></script>
    <script src="{{ asset('public/admin/assets/js/select2.js') }}"></script>

    <script src="{{ asset('public/admin/js/developer.js') }}"></script>
    <!-- End custom js for this page -->

    @stack('scripts') {{-- Scripts will be injected here --}}

  </body>
</html>