@php
  $account = auth()->user();
  $displayName = $account?->name ?? 'Barangay Leader';
  $initials = collect(preg_split('/\\s+/', trim($displayName)))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('');
  $barangayName = $account?->barangay?->name ?? 'Barangay not assigned';
  $leader = $leader ?? ['name' => $displayName, 'initials' => $initials ?: 'BL', 'barangay' => $barangayName];
  $hour = now()->hour;
  $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Bantay Basura - @yield('title')</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  @vite(['resources/css/user-dash.css', 'resources/css/barangay-dash.css', 'resources/css/barangay-pages.css', 'resources/css/custom.css', 'resources/css/barangay-activities-db.css', 'resources/css/barangay-drive-review.css', 'resources/css/report-workflow.css', 'resources/css/user-tickets.css', 'resources/css/user-profile.css', 'resources/css/staff-dashboards.css'])
  @stack('head')
  @vite(['resources/css/design-system.css'])
</head>
<body>

  @include('partials.barangay-sidebar')

  <div class="main-wrapper">

    <header class="top-header">
      <div class="user-greeting">
        <div class="avatar-initials">{{ $leader['initials'] }}</div>
        <div class="greeting-text">
          <h2>{{ $greeting }}, {{ $leader['name'] }}!</h2>
          <p>Barangay Leader &ndash; <span data-barangay>{{ $leader['barangay'] }}</span></p>
        </div>
      </div>

      <div class="top-actions">
        @unless (request()->routeIs('barangay-dash'))
          <button class="notification-btn" type="button" aria-label="Notifications are not available yet" title="Notifications are not available yet">
            <i class="fa-regular fa-bell"></i>
          </button>
        @endunless

        <a class="profile-pill" href="{{ route('barangay-profile') }}" aria-label="Open profile settings">
          <div class="avatar-initials">{{ $leader['initials'] }}</div>
          <div class="profile-info">
            <div class="name">{{ $leader['name'] }}</div>
            <div class="role">Barangay Leader</div>
          </div>
          <i class="fa-solid fa-arrow-up-right-from-square dropdown-icon"></i>
        </a>
      </div>
    </header>

    <main class="dashboard-content">
      @yield('content')
    </main>
  </div>

  {{-- Shared slide-in panel, dialog and toast used by the pages --}}
  <div class="drawer" id="drawer" hidden>
    <div class="drawer-backdrop" data-drawer-close></div>
    <aside class="drawer-panel" id="drawerPanel" role="dialog" aria-modal="true"></aside>
  </div>

  <div class="modal" id="modal" hidden>
    <div class="modal-backdrop" data-modal-close></div>
    <div class="modal-dialog" id="modalDialog" role="dialog" aria-modal="true"></div>
  </div>

  <div class="toast" id="toast" role="status" aria-live="polite" hidden></div>

  <script>
    // ---------- Shared helpers (available to every page script) ----------
    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const BL = {
      toast(msg) {
        const el = $('toast');
        el.textContent = msg;
        el.hidden = false;
        clearTimeout(BL._t);
        BL._t = setTimeout(() => { el.hidden = true; }, 2800);
      },
      openDrawer(html) {
        $('drawerPanel').innerHTML = html;
        $('drawer').hidden = false;
        document.body.classList.add('no-scroll');
        const c = $('drawerPanel').querySelector('[data-drawer-close]');
        if (c) c.focus();
      },
      closeDrawer() {
        $('drawer').hidden = true;
        document.body.classList.remove('no-scroll');
      },
      openModal(html, wide) {
        $('modalDialog').innerHTML = html;
        $('modalDialog').classList.toggle('wide', !!wide);
        $('modal').hidden = false;
        document.body.classList.add('no-scroll');
        const f = $('modalDialog').querySelector('input, textarea, select, button:not([data-modal-close])');
        if (f) f.focus();
      },
      closeModal() {
        $('modal').hidden = true;
        if ($('drawer').hidden) document.body.classList.remove('no-scroll');
      },
    };

    document.addEventListener('click', (e) => {
      if (e.target.closest('[data-drawer-close]')) BL.closeDrawer();
      if (e.target.closest('[data-modal-close]')) BL.closeModal();
    });

    document.addEventListener('keydown', (e) => {
      if (e.key !== 'Escape') return;
      if (!$('modal').hidden) BL.closeModal();
      else if (!$('drawer').hidden) BL.closeDrawer();
    });

    // Mobile menu
    $('menuToggle').addEventListener('click', () => { const nav = $('navList'); nav.classList.toggle('active'); $('menuToggle').setAttribute('aria-expanded', nav.classList.contains('active') ? 'true' : 'false'); });

    // Barangay label helper for pages that display the assigned barangay
    const barangaySel = $('barangaySelect');
    if (barangaySel) {
      barangaySel.addEventListener('change', (e) => {
        document.querySelectorAll('[data-barangay]').forEach((el) => { el.textContent = e.target.value; });
      });
    }
  </script>
  @stack('scripts')
</body>
</html>
