@extends('layouts.purok')

@section('title', 'Purok Leader Dashboard')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush

@section('content')
<div class="pd-page">
    <div class="pd-heading">
        <div>
            <span class="pd-eyebrow"><i class="fa-solid fa-leaf"></i> Barangay operations</span>
            <h1>Dashboard overview</h1>
            <p>Your local environmental activity and community response at a glance.</p>
        </div>
        <div class="pd-heading-actions">
            <span class="pd-location"><i class="fa-solid fa-location-dot"></i> {{ $barangayName }}</span>
            <a class="pd-primary-btn" href="{{ route('purok-activities-db') }}">
                <i class="fa-solid fa-plus"></i> Plan cleanup drive
            </a>
        </div>
    </div>

    @if (session('notice'))
        <div class="pd-flash" role="status"><i class="fa-solid fa-circle-check"></i> {{ session('notice') }}</div>
    @endif

    <section class="pd-stats" aria-label="Barangay statistics">
        @foreach ($stats as $stat)
            <article class="pd-stat-card">
                <div class="pd-stat-top">
                    <span class="pd-stat-icon {{ $stat['tone'] }}"><i class="{{ $stat['icon'] }}"></i></span>
                    @if (!empty($stat['href']))
                        <a class="pd-stat-link" href="{{ $stat['href'] }}" aria-label="View {{ $stat['label'] }}">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        </a>
                    @endif
                </div>
                <div class="pd-stat-value">{{ number_format($stat['value']) }}</div>
                <div class="pd-stat-label">{{ $stat['label'] }}</div>
                <div class="pd-stat-note">{{ $stat['note'] }}</div>
            </article>
        @endforeach
    </section>

    {{-- The cleanup schedule is deliberately promoted to a full-width section for quick access. --}}
    <section class="pd-panel pd-schedule-panel" id="cleanup-schedule">
        <div class="pd-panel-heading">
            <div>
                <span class="pd-section-kicker">Plan and coordinate</span>
                <h2>Upcoming cleanup schedule</h2>
                <p>Scheduled activities in {{ $barangayName }}.</p>
            </div>
            <a class="pd-text-link" href="{{ route('purok-activities-db') }}">
                Manage activities <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        @if ($upcomingDrives->isNotEmpty())
            <div class="pd-schedule-list">
                @foreach ($upcomingDrives as $drive)
                    @php
                        $start = $drive->start_at;
                        $registered = (int) $drive->registrations_count;
                        $capacity = max(1, (int) $drive->slots);
                        $fill = min(100, (int) round(($registered / $capacity) * 100));
                    @endphp
                    <article class="pd-schedule-item">
                        <div class="pd-date-tile">
                            <span>{{ $start->format('M') }}</span>
                            <strong>{{ $start->format('d') }}</strong>
                            <small>{{ $start->format('D') }}</small>
                        </div>
                        <div class="pd-schedule-main">
                            <div class="pd-schedule-title-row">
                                <h3>{{ $drive->title }}</h3>
                                <span class="pd-status scheduled">Scheduled</span>
                            </div>
                            <p><i class="fa-regular fa-clock"></i> {{ $start->format('M d, Y · g:i A') }}</p>
                            <p><i class="fa-solid fa-location-dot"></i> {{ $drive->location }}</p>
                            <div class="pd-capacity">
                                <div class="pd-capacity-track"><span style="width: {{ $fill }}%"></span></div>
                                <small>{{ $registered }} / {{ $capacity }} volunteers registered</small>
                            </div>
                        </div>
                        <a class="pd-icon-link" href="{{ route('purok-activities-db') }}" aria-label="Manage {{ $drive->title }}">
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </article>
                @endforeach
            </div>
        @else
            <div class="pd-empty pd-empty-inline">
                <span class="pd-empty-icon"><i class="fa-regular fa-calendar"></i></span>
                <div>
                    <strong>No upcoming cleanup drives</strong>
                    <p>Create a cleanup activity to start organizing volunteers in your barangay.</p>
                </div>
                <a class="pd-secondary-btn" href="{{ route('purok-activities-db') }}">Create activity</a>
            </div>
        @endif
    </section>

    <section class="pd-main-grid">
        <article class="pd-panel pd-map-panel">
            <div class="pd-panel-heading">
                <div>
                    <span class="pd-section-kicker">Location intelligence</span>
                    <h2>Waste report map</h2>
                    <p>Actual report coordinates submitted in your barangay.</p>
                </div>
                <span class="pd-count-pill">{{ $mapPoints->count() }} mapped</span>
            </div>
            <div id="pd-report-map" class="pd-map" role="region" aria-label="Map of waste reports"></div>
            <div class="pd-map-foot">
                <span><i class="pd-map-dot pending"></i> Pending</span>
                <span><i class="pd-map-dot verified"></i> In progress</span>
                <span><i class="pd-map-dot resolved"></i> Resolved</span>
                <a href="{{ route('purok-reports') }}">Review reports <i class="fa-solid fa-arrow-right"></i></a>
            </div>
        </article>

        <article class="pd-panel pd-reports-panel">
            <div class="pd-panel-heading">
                <div>
                    <span class="pd-section-kicker">Latest submissions</span>
                    <h2>Recent waste reports</h2>
                    <p>Latest concerns reported by residents.</p>
                </div>
                <a class="pd-text-link" href="{{ route('purok-reports') }}">View all <i class="fa-solid fa-arrow-right"></i></a>
            </div>

            @if ($recentReports->isNotEmpty())
                <div class="pd-report-list">
                    @foreach ($recentReports as $report)
                        <div class="pd-report-row">
                            @if ($report['photo'])
                                <img class="pd-report-thumb" src="{{ $report['photo'] }}" alt="" loading="lazy">
                            @else
                                <span class="pd-report-thumb pd-report-placeholder"><i class="fa-regular fa-image"></i></span>
                            @endif
                            <div class="pd-report-copy">
                                <strong>{{ $report['title'] }}</strong>
                                <span>{{ $report['reference'] }} · {{ $report['category'] }}</span>
                                <small><i class="fa-solid fa-location-dot"></i> {{ $report['location'] }}</small>
                            </div>
                            <div class="pd-report-meta">
                                <span class="pd-status {{ $report['status'] }}">{{ $report['status_label'] }}</span>
                                <time datetime="{{ $report['created_at']->toIso8601String() }}">{{ $report['created_at']->format('M d, Y') }}</time>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="pd-empty">
                    <span class="pd-empty-icon"><i class="fa-regular fa-clipboard"></i></span>
                    <strong>No waste reports yet</strong>
                    <p>New resident reports will appear here.</p>
                </div>
            @endif
        </article>
    </section>

    <section class="pd-insights-grid">
        <article class="pd-panel">
            <div class="pd-panel-heading">
                <div>
                    <span class="pd-section-kicker">Community response</span>
                    <h2>Report activity</h2>
                    <p>Reports submitted over the last six months.</p>
                </div>
            </div>
            <div class="pd-trend-chart" aria-label="Six month report activity">
                @php $maxTrend = max(1, (int) $reportTrend->max('total')); @endphp
                @foreach ($reportTrend as $month)
                    <div class="pd-trend-column">
                        <span class="pd-trend-value">{{ $month['total'] }}</span>
                        <div class="pd-trend-track">
                            <span style="height: {{ max(5, (int) round(($month['total'] / $maxTrend) * 100)) }}%"></span>
                        </div>
                        <small>{{ $month['label'] }}</small>
                    </div>
                @endforeach
            </div>
            <div class="pd-resolution">
                <div>
                    <span>Report resolution rate</span>
                    <strong>{{ $resolutionRate }}%</strong>
                </div>
                <div class="pd-resolution-track"><span style="width: {{ $resolutionRate }}%"></span></div>
            </div>
        </article>

        <article class="pd-panel">
            <div class="pd-panel-heading">
                <div>
                    <span class="pd-section-kicker">Local priorities</span>
                    <h2>Top report categories</h2>
                    <p>Most frequently reported concerns.</p>
                </div>
            </div>
            @if ($categoryBreakdown->isNotEmpty())
                @php $maxCategory = max(1, (int) $categoryBreakdown->max('total')); @endphp
                <div class="pd-category-list">
                    @foreach ($categoryBreakdown as $category)
                        <div class="pd-category-item">
                            <div><span>{{ $category['label'] }}</span><strong>{{ $category['total'] }}</strong></div>
                            <div class="pd-category-track">
                                <span style="width: {{ (int) round(($category['total'] / $maxCategory) * 100) }}%"></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="pd-empty pd-empty-compact">
                    <strong>No category data yet</strong>
                    <p>Category trends will appear after residents submit reports.</p>
                </div>
            @endif
        </article>

        <article class="pd-panel pd-volunteer-panel">
            <div class="pd-panel-heading">
                <div>
                    <span class="pd-section-kicker">Community participation</span>
                    <h2>Volunteer snapshot</h2>
                    <p>People supporting local cleanup work.</p>
                </div>
                <a class="pd-text-link" href="{{ route('purok-volunteers') }}">Review applications <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="pd-volunteer-metrics">
                <div><strong>{{ number_format($activeVolunteers) }}</strong><span>Approved volunteers</span></div>
                <div><strong>{{ number_format($upcomingParticipants) }}</strong><span>Registered for upcoming drives</span></div>
            </div>
            <div class="pd-action-note {{ $pendingApplications > 0 ? 'attention' : '' }}">
                <span class="pd-action-icon"><i class="fa-regular fa-id-card"></i></span>
                <div>
                    <strong>{{ $pendingApplications }} volunteer {{ \Illuminate\Support\Str::plural('application', $pendingApplications) }} awaiting review</strong>
                    <p>Review applications from residents in your barangay.</p>
                </div>
                <a href="{{ route('purok-volunteers') }}" aria-label="Review volunteer applications"><i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="pd-action-note {{ $evidenceAwaitingReview > 0 ? 'attention' : '' }}">
                <span class="pd-action-icon"><i class="fa-regular fa-images"></i></span>
                <div>
                    <strong>{{ $evidenceAwaitingReview }} attendance {{ \Illuminate\Support\Str::plural('submission', $evidenceAwaitingReview) }} to review</strong>
                    <p>Check photo evidence from completed cleanup drives.</p>
                </div>
                <a href="{{ route('purok-activities-db') }}" aria-label="Review cleanup attendance evidence"><i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="pd-volunteer-foot">
                <span><i class="fa-solid fa-check-circle"></i> {{ $completedDrivesThisYear }} completed drives this year</span>
            </div>
        </article>
    </section>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(() => {
    const points = @json($mapPoints);
    const mapElement = document.getElementById('pd-report-map');
    if (!mapElement) return;

    const emptyMarkup = '<div class="pd-map-empty"><i class="fa-solid fa-map-location-dot"></i><strong>No mapped reports yet</strong><span>Reports with GPS coordinates will appear here.</span></div>';

    if (!points.length || !window.L) {
        mapElement.innerHTML = emptyMarkup;
        return;
    }

    const map = L.map(mapElement, { scrollWheelZoom: false, zoomControl: true });
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>'
    }).addTo(map);

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[char]));

    const colors = { pending: '#c64b42', verified: '#d87727', resolved: '#39824a' };
    const bounds = [];

    points.forEach((point) => {
        const lat = Number(point.latitude);
        const lng = Number(point.longitude);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

        const marker = L.circleMarker([lat, lng], {
            radius: 8,
            color: '#ffffff',
            weight: 2,
            fillColor: colors[point.status] || '#1e3a17',
            fillOpacity: 0.95
        }).addTo(map);

        const mapUrl = `https://www.google.com/maps?q=${encodeURIComponent(lat)},${encodeURIComponent(lng)}`;
        marker.bindPopup(
            `<div class="pd-map-popup"><strong>${escapeHtml(point.title)}</strong>` +
            `<span>${escapeHtml(point.reference)} · ${escapeHtml(point.category)}</span>` +
            `<small>${escapeHtml(point.location)}</small>` +
            `<a href="${mapUrl}" target="_blank" rel="noopener">Open location <i class="fa-solid fa-arrow-up-right-from-square"></i></a></div>`
        );
        bounds.push([lat, lng]);
    });

    if (bounds.length) {
        map.fitBounds(bounds, { padding: [28, 28], maxZoom: 15 });
        if (bounds.length === 1) map.setZoom(14);
    } else {
        map.setView([10.3157, 123.8854], 13);
    }

    window.setTimeout(() => map.invalidateSize(), 150);
})();
</script>
@endpush
