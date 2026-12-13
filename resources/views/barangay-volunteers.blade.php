@extends('layouts.barangay')

@section('title', 'Volunteer Directory')

@section('content')
    <div class="staff-page-heading">
        <div><span class="staff-eyebrow">BARANGAY COMMUNITY</span><h1>Volunteer Directory</h1><p>Browse registered volunteers assigned to {{ $leaderBarangayName }} and review their participation at a glance.</p></div>
    </div>

    <div class="staff-stat-grid staff-directory-stats barangay-volunteer-stats">
        <div class="staff-stat-card"><span>Registered volunteers</span><strong>{{ number_format($counts['total']) }}</strong><small>In your assigned barangay</small></div>
        <div class="staff-stat-card"><span>Email verified</span><strong>{{ number_format($counts['verified']) }}</strong><small>Verified contact addresses</small></div>
        <div class="staff-stat-card"><span>Email not verified</span><strong>{{ number_format($counts['unverified']) }}</strong><small>Awaiting email verification</small></div>
        <div class="staff-stat-card"><span>Volunteers with verified drives</span><strong>{{ number_format($counts['participations']) }}</strong><small>At least one verified activity</small></div>
    </div>

    <section class="staff-verification-guidance"><div class="staff-verification-guidance-icon"><i class="fa-solid fa-circle-info"></i></div><div><strong>Barangay-scoped volunteer directory</strong><p>Only accounts with the Volunteer role and the same barangay assignment as your leader account are shown here. Account verification decisions, point adjustments, and application approvals remain with the Account & Support Manager.</p></div></section>

    <section class="staff-panel staff-table-panel">
        <div class="staff-panel-heading"><div><h2>Registered volunteers</h2><p>Search by volunteer ID, name, email, or mobile number. Use filters to narrow the directory.</p></div><span class="staff-record-count">{{ number_format($volunteers->total()) }} {{ Str::plural('volunteer', $volunteers->total()) }}</span></div>
        <form method="GET" action="{{ route('barangay-volunteers') }}" class="staff-filter-row staff-directory-filters">
            <label class="staff-search-field"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search volunteer ID, name, email, or mobile" aria-label="Search volunteers"></label>
            <select name="tier" aria-label="Filter by volunteer tier"><option value="all">All volunteer tiers</option>@foreach (['New Volunteer','Active Volunteer','Dedicated Volunteer','Community Champion'] as $tier)<option value="{{ $tier }}" @selected(($filters['tier'] ?? 'all') === $tier)>{{ $tier }}</option>@endforeach</select>
            <select name="email_status" aria-label="Filter by email verification"><option value="all">All email statuses</option><option value="verified" @selected(($filters['email_status'] ?? 'all') === 'verified')>Email verified</option><option value="unverified" @selected(($filters['email_status'] ?? 'all') === 'unverified')>Not verified</option></select>
            <button type="submit" class="staff-button staff-button-primary"><i class="fa-solid fa-filter"></i> Apply</button>
            <a href="{{ route('barangay-volunteers') }}" class="staff-button staff-button-light">Clear</a>
        </form>
        <div class="staff-directory-export"><span class="staff-muted">Export includes only volunteers in your assigned barangay and the current filters.</span><a class="staff-button staff-button-light" href="{{ route('barangay-volunteers', array_merge(request()->query(), ['export' => 1])) }}"><i class="fa-solid fa-download"></i> Export CSV</a></div>
        <div class="staff-table-wrap"><table class="staff-table staff-directory-table"><thead><tr><th>Volunteer</th><th>Volunteer tier</th><th>Barangay</th><th>Email verification</th><th>Registered</th><th>Activity summary</th></tr></thead><tbody>
            @forelse ($volunteers as $volunteer)
                @php($tier = \App\Services\VolunteerCertificateService::tierFor((int) $volunteer->volunteer_points))
                <tr>
                    <td><strong>{{ $volunteer->name }}</strong><small>USR-{{ str_pad((string) $volunteer->id, 5, '0', STR_PAD_LEFT) }}</small><small>{{ $volunteer->email }}</small><small>{{ $volunteer->mobile ?: 'No mobile number' }}</small></td>
                    <td><span class="staff-directory-role">{{ $tier }}</span><small>{{ number_format($volunteer->volunteer_points) }} points</small></td>
                    <td>{{ $volunteer->barangay?->name ?? 'Not assigned' }}</td>
                    <td><span class="staff-status {{ $volunteer->email_verified_at ? 'success' : 'warning' }}">{{ $volunteer->email_verified_at ? 'Verified' : 'Not verified' }}</span></td>
                    <td>{{ $volunteer->created_at?->format('M d, Y') ?? '—' }}</td>
                    <td><small>{{ number_format($volunteer->verified_drives_count) }} verified drives</small><small>{{ number_format($volunteer->total_registrations_count) }} total registrations</small></td>
                </tr>
            @empty
                <tr><td colspan="6" class="staff-empty-cell"><div class="staff-verification-empty"><i class="fa-regular fa-folder-open"></i><strong>No volunteers found</strong><span>Try changing your search terms or filters. Only volunteers assigned to your barangay are included.</span></div></td></tr>
            @endforelse
        </tbody></table></div>
        <div class="staff-pagination">{{ $volunteers->links() }}</div>
    </section>
@endsection
