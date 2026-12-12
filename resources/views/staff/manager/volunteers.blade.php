@extends('layouts.staff')

@section('content')
    <div class="staff-page-heading">
        <div><span class="staff-eyebrow">ACCOUNT & COMMUNITY SUPPORT</span><h1>Volunteer Records & Points</h1><p>Review volunteer profiles, cleanup drive participation, attendance evidence, and point history.</p></div>
        <a href="{{ route('account-manager.verification') }}" class="staff-button staff-button-light"><i class="fa-solid fa-user-shield"></i> Account Verification</a>
    </div>
    @if (session('success'))<div class="staff-alert staff-alert-success"><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</div>@endif
    <div class="staff-volunteer-stats"><div><span>Registered volunteers</span><strong>{{ number_format($counts['volunteers']) }}</strong></div><div><span>Active Account Verification cases</span><strong>{{ number_format($counts['flagged']) }}</strong></div></div>
    <section class="staff-panel staff-volunteer-filter-panel">
        <form method="GET" action="{{ route('account-manager.volunteers') }}" class="staff-volunteer-filters">
            <label class="staff-filter-search"><span>Search Volunteer Records</span><input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name, email, account ID, or mobile"></label>
            <label><span>Volunteer tier</span><select name="tier"><option value="all">All tiers</option>@foreach (['New Volunteer','Active Volunteer','Dedicated Volunteer','Community Champion'] as $tier)<option value="{{ $tier }}" @selected(($filters['tier'] ?? 'all') === $tier)>{{ $tier }}</option>@endforeach</select></label>
            <label><span>Account review</span><select name="status"><option value="all">All accounts</option><option value="flagged" @selected(($filters['status'] ?? 'all') === 'flagged')>Under review</option><option value="clear" @selected(($filters['status'] ?? 'all') === 'clear')>No active review</option></select></label>
            <button class="staff-button staff-button-primary" type="submit"><i class="fa-solid fa-filter"></i> Apply filters</button>
            <a class="staff-button staff-button-light" href="{{ route('account-manager.volunteers') }}">Reset</a>
        </form>
    </section>
    <section class="staff-panel staff-volunteer-table-panel">
        <div class="staff-panel-heading"><div><h2>Registered Volunteer Records</h2><p>{{ $volunteers->total() }} volunteer accounts found</p></div></div>
        <div class="staff-table-wrap"><table class="staff-table"><thead><tr><th>Account ID</th><th>Volunteer</th><th>Barangay</th><th>Tier</th><th>Points</th><th>Verified drives</th><th>Account review</th><th></th></tr></thead><tbody>
        @forelse ($volunteers as $volunteer)
            @php($tier = \App\Services\VolunteerCertificateService::tierFor((int) $volunteer->volunteer_points))
            @php($flagged = $volunteer->accountVerificationCases()->whereIn('status', ['pending','needs_information'])->exists())
            <tr><td>USR-{{ str_pad((string) $volunteer->id, 5, '0', STR_PAD_LEFT) }}</td><td><strong>{{ $volunteer->name }}</strong><small class="staff-table-subtext">{{ $volunteer->email }}</small></td><td>{{ $volunteer->barangay?->name ?? '—' }}</td><td>{{ $tier }}</td><td><strong>{{ number_format($volunteer->volunteer_points) }}</strong></td><td>{{ $volunteer->participation_count }}</td><td><span class="staff-status {{ $flagged ? 'warning' : 'success' }}">{{ $flagged ? 'Under review' : 'No active review' }}</span></td><td><a class="staff-row-action" href="{{ route('account-manager.volunteers.show', $volunteer) }}">View record <i class="fa-solid fa-arrow-up-right-from-square"></i></a></td></tr>
        @empty <tr><td colspan="8" class="staff-table-empty">No volunteer records match the selected filters.</td></tr>@endforelse
        </tbody></table></div>
        <div class="staff-volunteer-pagination">{{ $volunteers->links() }}</div>
    </section>
@endsection
