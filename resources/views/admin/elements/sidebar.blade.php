@php
  use Illuminate\Support\Facades\Route;
@endphp

@auth('admin')
@php
  $routeName = Route::currentRouteName();
  $adminUser = auth('admin')->user();

  /**
   * collapsible: true when the admin holds BOTH view AND create for a module.
   * Drives the flat-link vs accordion decision for each menu section.
   *
   * Permission namespaces (must match AdminPermissions::MAP exactly):
   *   admins.*     → admin-panel user management
   *   room_types.* → room type management
   *   rooms.*      → room management
   *   services.*   → service management
   *   contacts.*   → contact enquiries (view-only, always flat)
   */
  $collapsible = fn(string $module) =>
      $adminUser->can("{$module}.view") && $adminUser->can("{$module}.create");

  /**
   * isOpen: matches the current route name against a module prefix.
   *
   * Uses str_starts_with with a trailing dot to prevent cross-module
   * false-positives.  For example:
   *   $isOpen('admin.rooms.')      matches 'admin.rooms.index'    ✅
   *   $isOpen('admin.rooms.')      matches 'admin.rooms.create'   ✅
   *   $isOpen('admin.rooms.')  NOT matches 'admin.room_types.index' ✅
   *
   * The trailing dot is load-bearing — do not remove it.
   */
  $isOpen = fn(string $prefix) => str_starts_with($routeName ?? '', $prefix);
@endphp

{{-- BUG 1 FIXED: removed the duplicate <nav> tag --}}
<nav class="sidebar sidebar-offcanvas" id="sidebar">
  <ul class="nav">

    {{-- ═══════════════════════════════════════
         PROFILE SECTION
    ═══════════════════════════════════════ --}}
    <li class="nav-item nav-profile">
      <a href="{{ route('admin.dashboard') }}" class="nav-link">
        <div class="nav-profile-image">
          <img src="{{ $adminUser->profile_pic_url }}" alt="profile" />
          <span class="login-status online"></span>
        </div>
        <div class="nav-profile-text d-flex flex-column">
          <span class="font-weight-bold mb-2">{{ $adminUser->name }}</span>
          <span class="text-secondary text-small">{{ $adminUser->role->label() }}</span>
        </div>
        <i class="mdi mdi-bookmark-check text-success nav-profile-badge"></i>
      </a>
    </li>

    {{-- ═══════════════════════════════════════
         DASHBOARD  (all roles)
    ═══════════════════════════════════════ --}}
    <li class="nav-item {{ $routeName === 'admin.dashboard' ? 'active' : '' }}">
      <a class="nav-link" href="{{ route('admin.dashboard') }}">
        <span class="menu-title">Dashboard</span>
        <i class="mdi mdi-home menu-icon"></i>
      </a>
    </li>

    {{-- ═══════════════════════════════════════
         ADMIN MANAGEMENT MENU
         Permission namespace: admins.*

         super_admin → collapsible (admins.view + admins.create)
         sub_admin   → flat link   (admins.view only)
         staff       → hidden      (no admins.view)
    ═══════════════════════════════════════ --}}
    @if($adminUser->can('admins.view'))

      {{-- BUG 2 FIXED: was 'admin.create' — does not exist in AdminPermissions.
           Correct key is 'admins.create' (plural, matches the MAP exactly).
           The typo caused super_admin to always fall into the flat-link branch. --}}
      @if($collapsible('admins'))

        {{-- super_admin: collapsible with List + Create --}}
        <li class="nav-item {{ $isOpen('admin.admins.') ? 'active' : '' }}">
          <a class="nav-link"
             data-sidebar-toggle="collapse"
             href="#ui-admins"
             aria-expanded="{{ $isOpen('admin.admins.') ? 'true' : 'false' }}">
            <span class="menu-title">Admin</span>
            <i class="menu-arrow"></i>
            <i class="fa fa-id-card menu-icon"></i>
          </a>

          {{-- BUG 4 FIXED: class changed from 'collapse' → 'sidebar-collapse'.
               Bootstrap's Collapse plugin auto-initialises every element with
               class="collapse", causing double-handling with our custom JS.
               Using 'sidebar-collapse' keeps Bootstrap out of the loop entirely. --}}
          <div class="sidebar-collapse {{ $isOpen('admin.admins.') ? 'show' : '' }}" id="ui-admins">
            <ul class="nav flex-column sub-menu">

              <li class="nav-item">
                <a class="nav-link {{ $routeName === 'admin.admins.index' ? 'active' : '' }}"
                   href="{{ route('admin.admins.index') }}">
                  Admin
                </a>
              </li>

              <li class="nav-item">
                <a class="nav-link {{ $routeName === 'admin.admins.create' ? 'active' : '' }}"
                   href="{{ route('admin.admins.create') }}">
                  Create
                </a>
              </li>

            </ul>
          </div>
        </li>

      @else

        {{-- sub_admin: has admins.view but NOT admins.create → flat link --}}
        <li class="nav-item {{ $isOpen('admin.admins.') ? 'active' : '' }}">
          <a class="nav-link" href="{{ route('admin.admins.index') }}">
            <span class="menu-title">Admin</span>
            <i class="fa fa-id-card menu-icon"></i>
          </a>
        </li>

      @endif

    @endif

    {{-- ═══════════════════════════════════════
         ROOM TYPE MENU
         Permission namespace: room_types.*

         super_admin → collapsible (room_types.view + room_types.create)
         sub_admin   → collapsible (room_types.view + room_types.create)
         staff       → flat link   (room_types.view only)
    ═══════════════════════════════════════ --}}
    @if($adminUser->can('room_types.view'))

      @if($collapsible('room_types'))

        <li class="nav-item {{ $isOpen('admin.room_types.') ? 'active' : '' }}">
          <a class="nav-link"
             data-sidebar-toggle="collapse"
             href="#ui-room_types"
             aria-expanded="{{ $isOpen('admin.room_types.') ? 'true' : 'false' }}">
            <span class="menu-title">Room Type</span>
            <i class="menu-arrow"></i>
            <i class="fa fa-cube menu-icon"></i>
          </a>

          <div class="sidebar-collapse {{ $isOpen('admin.room_types.') ? 'show' : '' }}" id="ui-room_types">
            <ul class="nav flex-column sub-menu">

              <li class="nav-item">
                <a class="nav-link {{ $routeName === 'admin.room_types.index' ? 'active' : '' }}"
                   href="{{ route('admin.room_types.index') }}">
                  Room Type
                </a>
              </li>

              <li class="nav-item">
                <a class="nav-link {{ $routeName === 'admin.room_types.create' ? 'active' : '' }}"
                   href="{{ route('admin.room_types.create') }}">
                  Create
                </a>
              </li>

            </ul>
          </div>
        </li>

      @else

        {{-- staff: flat link --}}
        <li class="nav-item {{ $isOpen('admin.room_types.') ? 'active' : '' }}">
          <a class="nav-link" href="{{ route('admin.room_types.index') }}">
            <span class="menu-title">Room Type</span>
            <i class="fa fa-cube menu-icon"></i>
          </a>
        </li>

      @endif

    @endif

    {{-- ═══════════════════════════════════════
         ROOM MENU
         Permission namespace: rooms.*

         super_admin → collapsible (rooms.view + rooms.create)
         sub_admin   → collapsible (rooms.view + rooms.create)
         staff       → flat link   (rooms.view only)
    ═══════════════════════════════════════ --}}
    @if($adminUser->can('rooms.view'))

      @if($collapsible('rooms'))

        <li class="nav-item {{ $isOpen('admin.rooms.') ? 'active' : '' }}">
          <a class="nav-link"
             data-sidebar-toggle="collapse"
             href="#ui-rooms"
             aria-expanded="{{ $isOpen('admin.rooms.') ? 'true' : 'false' }}">
            <span class="menu-title">Room</span>
            <i class="menu-arrow"></i>
            <i class="fa fa-bed menu-icon"></i>
          </a>

          <div class="sidebar-collapse {{ $isOpen('admin.rooms.') ? 'show' : '' }}" id="ui-rooms">
            <ul class="nav flex-column sub-menu">

              <li class="nav-item">
                <a class="nav-link {{ $routeName === 'admin.rooms.index' ? 'active' : '' }}"
                   href="{{ route('admin.rooms.index') }}">
                  Room
                </a>
              </li>

              <li class="nav-item">
                <a class="nav-link {{ $routeName === 'admin.rooms.create' ? 'active' : '' }}"
                   href="{{ route('admin.rooms.create') }}">
                  Create
                </a>
              </li>

            </ul>
          </div>
        </li>

      @else

        {{-- staff: flat link --}}
        <li class="nav-item {{ $isOpen('admin.rooms.') ? 'active' : '' }}">
          <a class="nav-link" href="{{ route('admin.rooms.index') }}">
            <span class="menu-title">Room</span>
            <i class="fa fa-bed menu-icon"></i>
          </a>
        </li>

      @endif

    @endif

    {{-- ═══════════════════════════════════════
         SERVICE MENU
         Permission namespace: services.*

         super_admin → collapsible (services.view + services.create)
         sub_admin   → collapsible (services.view + services.create)
         staff       → flat link   (services.view only)
    ═══════════════════════════════════════ --}}
    @if($adminUser->can('services.view'))

      @if($collapsible('services'))

        <li class="nav-item {{ $isOpen('admin.services.') ? 'active' : '' }}">
          <a class="nav-link"
             data-sidebar-toggle="collapse"
             href="#ui-services"
             aria-expanded="{{ $isOpen('admin.services.') ? 'true' : 'false' }}">
            <span class="menu-title">Service</span>
            <i class="menu-arrow"></i>
            <i class="fa fa-cogs menu-icon"></i>
          </a>

          <div class="sidebar-collapse {{ $isOpen('admin.services.') ? 'show' : '' }}" id="ui-services">
            <ul class="nav flex-column sub-menu">

              <li class="nav-item">
                <a class="nav-link {{ $routeName === 'admin.services.index' ? 'active' : '' }}"
                   href="{{ route('admin.services.index') }}">
                  Service
                </a>
              </li>

              <li class="nav-item">
                <a class="nav-link {{ $routeName === 'admin.services.create' ? 'active' : '' }}"
                   href="{{ route('admin.services.create') }}">
                  Create
                </a>
              </li>

            </ul>
          </div>
        </li>

      @else

        {{-- staff: flat link --}}
        <li class="nav-item {{ $isOpen('admin.services.') ? 'active' : '' }}">
          <a class="nav-link" href="{{ route('admin.services.index') }}">
            <span class="menu-title">Service</span>
            <i class="fa fa-cogs menu-icon"></i>
          </a>
        </li>

      @endif

    @endif

    {{-- ═══════════════════════════════════════
         CONTACT  (view-only for all roles, always flat)
         Permission namespace: contacts.*
    ═══════════════════════════════════════ --}}
    @if($adminUser->can('contacts.view'))
      <li class="nav-item {{ $routeName === 'admin.contacts.index' ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('admin.contacts.index') }}">
          <span class="menu-title">Contact</span>
          <i class="fa fa-file-text menu-icon"></i>
        </a>
      </li>
    @endif

  </ul>
</nav>

{{-- ═══════════════════════════════════════════════════════════════════
     SIDEBAR ACCORDION SCRIPT

     Uses a custom data-sidebar-toggle attribute instead of Bootstrap's
     data-bs-toggle="collapse" to prevent Bootstrap's Collapse plugin from
     double-handling click events.

     Panel elements use class="sidebar-collapse" (not Bootstrap's "collapse")
     for the same reason — Bootstrap auto-initialises every element with
     class="collapse" in the bundle, causing race conditions with this script.

     Your theme CSS must map .sidebar-collapse / .sidebar-collapse.show
     to the same display rules it uses for .collapse / .collapse.show.
     Add this to your admin.css (or wherever your sidebar styles live):

       .sidebar-collapse          { display: none; }
       .sidebar-collapse.show     { display: block; }
═══════════════════════════════════════════════════════════════════ --}}
@push('scripts')
<script>
(function () {

    document.addEventListener('DOMContentLoaded', function () {

        var sidebar = document.getElementById('sidebar');

        if (!sidebar) { return; }

        // BUG 4 FIXED: query data-sidebar-toggle, not data-bs-toggle.
        // Bootstrap never sees these triggers so there is no double-handling.
        var triggers = sidebar.querySelectorAll('[data-sidebar-toggle="collapse"]');

        triggers.forEach(function (trigger) {

            trigger.addEventListener('click', function (e) {

                e.preventDefault();

                var targetId = this.getAttribute('href');   // e.g. "#ui-rooms"

                if (!targetId) { return; }

                // BUG 4 FIXED: query sidebar-collapse, not collapse.
                var allPanels = sidebar.querySelectorAll('.sidebar-collapse');
                var target    = sidebar.querySelector(targetId);

                if (!target) { return; }

                var isCurrentlyOpen = target.classList.contains('show');

                // Close every panel that is not the target
                allPanels.forEach(function (panel) {

                    if (panel === target) { return; }

                    if (!panel.classList.contains('show')) { return; }

                    panel.classList.remove('show');

                    // Sync aria-expanded on the matching trigger
                    var otherTrigger = sidebar.querySelector(
                        '[data-sidebar-toggle="collapse"][href="#' + panel.id + '"]'
                    );

                    if (otherTrigger) {
                        otherTrigger.setAttribute('aria-expanded', 'false');
                    }
                });

                // Toggle the clicked panel
                if (isCurrentlyOpen) {
                    target.classList.remove('show');
                    this.setAttribute('aria-expanded', 'false');
                } else {
                    target.classList.add('show');
                    this.setAttribute('aria-expanded', 'true');
                }
            });
        });
    });

}());
</script>
@endpush

@endauth