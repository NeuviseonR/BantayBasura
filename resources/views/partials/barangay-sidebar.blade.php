<aside class="sidebar">
    <div>
        <div class="brand">
            <div class="brand-logo">
                <i class="fa-solid fa-leaf"></i>
            </div>
            <div class="brand-name">Bantay<br>Basura</div>
            <button class="mobile-menu-toggle" id="menuToggle" type="button" aria-label="Toggle navigation" aria-controls="navList" aria-expanded="false">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>

        <nav>
            <ul class="nav-list" id="navList">
                <li class="nav-item {{ request()->routeIs('barangay-dash') ? 'active' : '' }}">
                    <a href="{{ route('barangay-dash') }}"><i class="fa-solid fa-house"></i> Dashboard</a>
                </li>
                <li class="nav-item {{ request()->routeIs('barangay-overview') ? 'active' : '' }}">
                    <a href="{{ route('barangay-overview') }}"><i class="fa-solid fa-location-dot"></i> Barangay Overview</a>
                </li>
                <li class="nav-item {{ request()->routeIs('barangay-reports') ? 'active' : '' }}">
                    <a href="{{ route('barangay-reports') }}"><i class="fa-regular fa-clipboard"></i> Waste Reports</a>
                </li>
                <li class="nav-item {{ request()->routeIs('barangay-activities-db*') ? 'active' : '' }}">
                    <a href="{{ route('barangay-activities-db') }}"><i class="fa-solid fa-people-group"></i> Cleanup
                        Activities</a>
                </li>
                <li class="nav-item {{ request()->routeIs('barangay-volunteers') ? 'active' : '' }}">
                    <a href="{{ route('barangay-volunteers') }}"><i class="fa-solid fa-people-group"></i> Volunteer Directory</a>
                </li>
                <li class="nav-item {{ request()->routeIs('barangay-collection-schedules.*') ? 'active' : '' }}">
                    <a href="{{ route('barangay-collection-schedules.index') }}"><i class="fa-solid fa-calendar-days"></i> Collection Schedule</a>
                </li>
                <li class="nav-item {{ request()->routeIs('barangay-tickets.*') ? 'active' : '' }}">
                    <a href="{{ route('barangay-tickets.index') }}"><i class="fa-solid fa-ticket"></i> Support Tickets</a>
                </li>
                <li class="nav-item {{ request()->routeIs('barangay-messages') ? 'active' : '' }}">
                    <a href="{{ route('barangay-messages') }}"><i class="fa-regular fa-comment"></i> Messages</a>
                </li>
                <li class="nav-item {{ request()->routeIs('barangay-profile') ? 'active' : '' }}">
                    <a href="{{ route('barangay-profile') }}"><i class="fa-regular fa-user"></i> Profile</a>
                </li>
            </ul>
        </nav>
    </div>

    <div class="sidebar-footer">
        {{-- Logging out must be a POST request, so this is a form, not a link --}}
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="logout-btn">
                <i class="fa-solid fa-arrow-right-from-bracket"></i> Log Out
            </button>
        </form>
    </div>
</aside>
