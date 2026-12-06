@extends('layouts.barangay')

@section('title', 'Barangay Overview')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush

@section('content')
<div class="pd-page bo-page">
    <div class="pd-heading">
        <div>
            <span class="pd-eyebrow"><i class="fa-solid fa-chart-line"></i> Community insights</span>
            <h1>Barangay Overview</h1>
            <p>A broader view of community size, waste-report patterns, and environmental progress.</p>
        </div>
        <div class="pd-heading-actions">
            <span class="pd-location"><i class="fa-solid fa-map-pin"></i> {{ $leader['barangay'] }}</span>
            <a class="pd-primary-btn" href="{{ route('barangay-reports') }}"><i class="fa-solid fa-chart-simple"></i> Explore reports</a>
        </div>
    </div>

    <section class="pd-stats bo-stats" aria-label="Barangay performance indicators">
        @foreach ($stats as $stat)
            <article class="pd-stat-card">
                <div class="pd-stat-top">
                    <span class="pd-stat-icon {{ $stat['tone'] }}"><i class="{{ $stat['icon'] }}"></i></span>
                    @if (!empty($stat['href']))
                        <a class="pd-stat-link" href="{{ $stat['href'] }}" aria-label="View {{ $stat['label'] }}"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                    @endif
                </div>
                <div class="pd-stat-value">{{ is_numeric($stat['value']) ? number_format((float) $stat['value']) : $stat['value'] }}</div>
                <div class="pd-stat-label">{{ $stat['label'] }}</div>
                <div class="pd-stat-note">{{ $stat['note'] }}</div>
            </article>
        @endforeach
    </section>

    <section class="pd-panel bo-map-panel">
        <div class="pd-panel-heading">
            <div>
                <span class="pd-section-kicker">Geographic insight</span>
                <h2>Waste report hotspots</h2>
                <p>Explore where residents have reported waste concerns across {{ $leader['barangay'] }}.</p>
            </div>
            <span class="bo-count">{{ number_format($hotspots->count()) }} mapped reports</span>
        </div>
        @if ($hotspots->isNotEmpty())
            <div id="barangay-overview-map" class="pd-map bo-map" role="application" aria-label="Map of waste reports in this barangay"></div>
            <div class="pd-map-foot">
                <span><i class="pd-map-dot pending"></i> Pending</span>
                <span><i class="pd-map-dot verified"></i> In progress</span>
                <span><i class="pd-map-dot resolved"></i> Resolved</span>
                <a href="{{ route('barangay-reports') }}">Review reports <i class="fa-solid fa-arrow-right"></i></a>
            </div>
        @else
            <div class="pd-map bo-map bo-map-empty">
                <div class="pd-map-empty"><i class="fa-solid fa-map-location-dot"></i><strong>No mapped reports yet</strong><span>Reports with GPS coordinates will appear here.</span></div>
            </div>
        @endif
    </section>

    <section class="pd-insights-grid bo-insights">
        <article class="pd-panel">
            <div class="pd-panel-heading"><div><span class="pd-section-kicker">Report patterns</span><h2>Reports by category</h2><p>Most frequently reported concerns this month.</p></div></div>
            @if ($categoryBreakdown->isNotEmpty())
                @php $maxCategory = max(1, (int) $categoryBreakdown->max('total')); @endphp
                <div class="pd-category-list">
                    @foreach ($categoryBreakdown as $category)
                        <div class="pd-category-item"><div><span>{{ $category['label'] }}</span><strong>{{ $category['total'] }}</strong></div><div class="pd-category-track"><span style="width: {{ (int) round($category['total'] / $maxCategory * 100) }}%"></span></div></div>
                    @endforeach
                </div>
            @else
                <div class="pd-empty bo-empty-compact"><strong>No report categories this month</strong><p>Category insights will appear after residents submit reports.</p></div>
            @endif
        </article>

        <article class="pd-panel">
            <div class="pd-panel-heading"><div><span class="pd-section-kicker">Six-month activity</span><h2>Waste report trend</h2><p>How reporting volume has changed over the last six months.</p></div></div>
            @php $maxTrend = max(1, (int) $reportTrend->max('reports')); @endphp
            <div class="pd-trend-chart bo-trend-chart" role="img" aria-label="Waste report submissions over the last six months">
                @foreach ($reportTrend as $month)
                    <div class="pd-trend-column"><span class="pd-trend-value">{{ $month['reports'] }}</span><div class="pd-trend-track"><span style="height: {{ (int) round($month['reports'] / $maxTrend * 100) }}%"></span></div><small>{{ $month['label'] }}</small></div>
                @endforeach
            </div>
        </article>
    </section>
</div>
@endsection

@push('scripts')
@if ($hotspots->isNotEmpty())
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(() => {
    const element = document.getElementById('barangay-overview-map');
    if (!element || !window.L) return;
    const points = @json($hotspots);
    const map = L.map(element, { scrollWheelZoom: false });
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    const colors = { pending: '#c64b42', verified: '#d87727', resolved: '#39824a' };
    const bounds = [];
    points.forEach((point) => {
        const lat = Number(point.latitude), lng = Number(point.longitude);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
        bounds.push([lat, lng]);
        const marker = L.circleMarker([lat, lng], {
            radius: 8, color: '#ffffff', weight: 2, fillColor: colors[point.status] || '#64748b', fillOpacity: .95
        }).addTo(map);
        marker.bindPopup(`<div class="pd-map-popup"><strong>${escapeHtml(point.title)}</strong><span>${escapeHtml(point.reference)} · ${escapeHtml(point.category)}</span><small>${escapeHtml(point.location)}</small><small>Status: ${escapeHtml(point.status)}</small></div>`);
    });
    if (bounds.length === 1) map.setView(bounds[0], 15);
    else if (bounds.length > 1) map.fitBounds(bounds, { padding: [24, 24], maxZoom: 15 });
    else map.setView([10.3157, 123.8854], 13);
    setTimeout(() => map.invalidateSize(), 100);
})();
</script>
@endif
@endpush
