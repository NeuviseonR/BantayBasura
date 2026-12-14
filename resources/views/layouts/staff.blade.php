@php
    $staffUser = auth()->user();
    $staffName = $staffUser?->name ?? ($actor === 'administrator' ? 'System Administrator' : 'Account Manager');
    $staffInitials =
        collect(explode(' ', trim($staffName)))
            ->filter()
            ->take(2)
            ->map(fn($part) => strtoupper(substr($part, 0, 1)))
            ->implode('') ?:
        'BB';
    $managerNav = [
        ['dashboard', 'Manager Dashboard', 'fa-gauge-high'],
        ['accounts', 'Account Directory', 'fa-users'],
        ['verification', 'Account Verification', 'fa-user-check'],
        ['applications', 'Volunteer Applications', 'fa-id-card'],
        ['volunteers', 'Volunteer Records & Points', 'fa-people-group'],
        ['points', 'Volunteer Point Disputes & Appeals', 'fa-scale-balanced'],
        ['tickets', 'Resident & Volunteer Support Tickets', 'fa-ticket'],
        ['activity', 'Suspicious Account Monitoring', 'fa-shield-halved'],
        ['audit', 'Manager Action History', 'fa-clipboard-list'],
    ];
    $adminNav = [
        ['dashboard', 'Administrator Dashboard', 'fa-gauge-high'],
        ['managers', 'Manager Account & Permission Management', 'fa-user-shield'],
        ['users', 'All Registered Accounts', 'fa-users'],
        ['enforcement', 'Account Suspensions & Bans', 'fa-ban', '2'],
        ['appeals', 'Account Ban Appeals', 'fa-scale-balanced', '1'],
        ['audit', 'System-Wide Activity Logs', 'fa-clipboard-list'],
        ['settings', 'System Configuration & Security', 'fa-sliders'],
    ];
    $navigation = $actor === 'administrator' ? $adminNav : $managerNav;
    $actorLabel = $actor === 'administrator' ? 'Administrator' : 'Account & Support Manager';
    $baseRoute = $actor === 'administrator' ? 'administrator.preview' : 'account-manager.preview';
    $managerRouteMap = [
        'dashboard' => 'account-manager.dashboard',
        'accounts' => 'account-manager.accounts',
        'verification' => 'account-manager.verification',
        'applications' => 'account-manager.applications',
        'volunteers' => 'account-manager.volunteers',
        'points' => 'account-manager.appeals',
        'tickets' => 'account-manager.tickets',
    ];
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Bantay Basura | {{ $actorLabel }} · {{ $pageTitle }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/user-dash.css', 'resources/css/staff-dashboards.css', 'resources/js/staff-dashboards.js'])
    @vite(['resources/css/design-system.css'])
</head>

<body class="staff-body">
    <aside class="staff-sidebar" id="staffSidebar">
        <a class="staff-brand"
            href="{{ $actor === 'manager' ? route('account-manager.dashboard') : route($baseRoute, ['section' => 'dashboard']) }}">
            <span class="staff-brand-mark"><i class="fa-solid fa-leaf"></i></span>
            <span class="staff-brand-name">Bantay<br>Basura</span>
        </a>
        <button type="button" class="staff-mobile-close" data-sidebar-close aria-label="Close navigation"><i
                class="fa-solid fa-xmark"></i></button>
        <div class="staff-workspace-label">{{ $actorLabel }} workspace</div>
        <nav class="staff-nav" aria-label="Main navigation">
            <span class="staff-nav-caption">WORKSPACE</span>
            @foreach ($navigation as $item)
                <a class="staff-nav-link {{ $section === $item[0] ? 'active' : '' }}"
                    href="{{ $actor === 'manager' && isset($managerRouteMap[$item[0]]) ? route($managerRouteMap[$item[0]]) : route($baseRoute, ['section' => $item[0]]) }}">
                    <i class="fa-solid {{ $item[2] }}"></i><span>{{ $item[1] }}</span>
                    @if (!empty($item[3]))
                        <small>{{ $item[3] }}</small>
                    @endif
                </a>
            @endforeach
        </nav>
        <div class="staff-sidebar-bottom">
            @if (
                $actor === 'manager' &&
                    in_array($section, ['applications', 'dashboard', 'accounts', 'verification', 'volunteers', 'points', 'tickets'], true))
                <div class="staff-prototype-note"><i class="fa-solid fa-shield-check"></i><span><strong>Live
                            data</strong><small>{{ $section === 'applications' ? 'Database-connected applications' : ($section === 'accounts' ? 'Database-connected account directory' : ($section === 'verification' ? 'Database-connected review queue' : ($section === 'volunteers' ? 'Database-connected volunteer records' : ($section === 'points' ? 'Database-connected appeal reviews' : ($section === 'tickets' ? 'Database-connected ticket center' : 'Database-connected dashboard'))))) }}</small></span>
                </div>
            @else
                <div class="staff-prototype-note"><i class="fa-solid fa-flask"></i><span><strong>Prototype
                            mode</strong><small>Sample data · Not connected</small></span></div>
            @endif
            @if ($actor === 'manager')
                <a href="{{ route('account-manager.dashboard') }}" class="staff-back-link"><i
                        class="fa-solid fa-arrow-left"></i> Manager dashboard</a>
            @else
                <a href="{{ route('administrator.preview', ['section' => 'dashboard']) }}" class="staff-back-link"><i
                        class="fa-solid fa-arrow-left"></i> Administrator dashboard</a>
            @endif
            <form method="POST" action="{{ route('logout') }}" class="staff-logout-form">
                @csrf
                <button type="submit" class="staff-back-link"><i class="fa-solid fa-arrow-right-from-bracket"></i> Log
                    out</button>
            </form>
        </div>
    </aside>
    <div class="staff-sidebar-scrim" data-sidebar-close></div>
    <div class="staff-main">
        <header class="staff-topbar">
            <button type="button" class="staff-menu-button" data-sidebar-open aria-label="Open navigation"><i
                    class="fa-solid fa-bars"></i></button>
            <div class="staff-breadcrumb"><span>Workspace</span><i
                    class="fa-solid fa-chevron-right"></i><strong>{{ $pageTitle }}</strong></div>
            <div class="staff-top-actions">
                @if (
                    $actor === 'manager' &&
                        in_array($section, ['applications', 'dashboard', 'accounts', 'verification', 'volunteers', 'points', 'tickets'], true))
                    <span class="staff-demo-pill live"><i class="fa-solid fa-circle-check"></i>
                    {{ $section === 'applications' ? 'Live review' : ($section === 'accounts' || $section === 'verification' ? 'Live review' : ($section === 'volunteers' ? 'Live records' : ($section === 'points' ? 'Live appeals' : ($section === 'tickets' ? 'Live tickets' : 'Live data')))) }}</span>@else<span
                        class="staff-demo-pill"><i class="fa-solid fa-circle-info"></i> Preview data</span>
                @endif
                <button type="button" class="staff-icon-button" aria-label="Notifications"
                    data-demo-toast="Notifications will be connected when the staff module is integrated."><i
                        class="fa-regular fa-bell"></i><b></b></button>
                <div class="staff-user-chip"><span
                        class="staff-avatar">{{ $staffInitials }}</span><span><strong>{{ $staffName }}</strong><small>{{ $actorLabel }}</small></span>
                </div>
            </div>
        </header>
        <main class="staff-content">
            <div class="staff-content-inner">
                @yield('content')
                @if ($actor === 'manager' && $section === 'applications')
                    <div class="staff-prototype-footer staff-live-footer"><i class="fa-solid fa-lock"></i> Applicant
                        documents and review decisions are protected by Account & Support Manager authorization.</div>
                @elseif ($actor === 'manager' && $section === 'accounts')
                    <div class="staff-prototype-footer staff-live-footer"><i class="fa-solid fa-shield-check"></i>
                        Verification cases, review decisions, and case history are stored in the database. Manual review
                        does not suspend resident access.</div>
                @elseif ($actor === 'manager' && $section === 'volunteers')
                    <div class="staff-prototype-footer staff-live-footer"><i class="fa-solid fa-database"></i> Volunteer
                        profiles, participation, evidence, point transactions, and certificate records are connected to
                        the database.</div>
                @elseif ($actor === 'manager' && $section === 'tickets')
                    <div class="staff-prototype-footer staff-live-footer"><i class="fa-solid fa-database"></i> Ticket conversations, forwarding assignments, private discussions, internal notes and activity history are database-connected.</div>
                @elseif ($actor === 'manager' && $section === 'dashboard')
                    <div class="staff-prototype-footer staff-live-footer"><i class="fa-solid fa-database"></i> Dashboard figures and recent records are retrieved from your database.</div>
                @else
                    <div class="staff-prototype-footer"><i class="fa-solid fa-circle-info"></i> Prototype preview only.
                        Sample records and actions are not connected to the database yet.</div>
                @endif
            </div>
        </main>
    </div>
    @if ($actor === 'administrator')
        <div class="admin-prototype-modal" id="adminPrototypeModal" aria-hidden="true">
            <div class="admin-prototype-backdrop" data-admin-close></div>
            <section class="admin-prototype-dialog" role="dialog" aria-modal="true" aria-labelledby="adminPrototypeTitle">
                <header class="admin-prototype-modal-header">
                    <div><span class="staff-eyebrow">ADMINISTRATOR WORKSPACE · PREVIEW</span><h2 id="adminPrototypeTitle">Details</h2></div>
                    <button type="button" class="admin-prototype-close" data-admin-close aria-label="Close details"><i class="fa-solid fa-xmark"></i></button>
                </header>
                <div class="admin-prototype-modal-content" id="adminPrototypeContent"></div>
                <footer class="admin-prototype-modal-footer"><span><i class="fa-solid fa-flask"></i> Preview only — changes are not saved.</span><button type="button" class="staff-button staff-button-outline staff-button-small" data-admin-close>Close</button></footer>
            </section>
        </div>
    @endif
    <div class="staff-toast" id="staffToast" role="status" aria-live="polite"></div>
    @stack('scripts')
</body>

</html>
