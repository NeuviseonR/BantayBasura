@extends('layouts.staff')

@section('content')
    @php $pageTitle = 'Account Directory'; $pageDescription = 'Browse registered resident and volunteer accounts, review account details, and refer specific concerns for additional verification.'; @endphp
    @include('staff.partials.page-heading')

    @if (session('success')) <div class="staff-alert staff-alert-success"><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</div> @endif
    @if ($errors->any()) <div class="staff-alert staff-alert-error"><i class="fa-solid fa-triangle-exclamation"></i><span>Please review the filters and try again.</span></div> @endif

    <div class="staff-stat-grid staff-directory-stats">
        <div class="staff-stat-card"><span>Registered accounts</span><strong>{{ number_format($counts['total']) }}</strong><small>Residents and volunteers</small></div>
        <div class="staff-stat-card"><span>Email verified</span><strong>{{ number_format($counts['verified']) }}</strong><small>Eligible for ordinary access</small></div>
        <div class="staff-stat-card"><span>Email not verified</span><strong>{{ number_format($counts['unverified']) }}</strong><small>Separate from manual review</small></div>
        <div class="staff-stat-card"><span>Currently under review</span><strong>{{ number_format($counts['under_review']) }}</strong><small>Open verification cases</small></div>
    </div>

    <section class="staff-verification-guidance"><div class="staff-verification-guidance-icon"><i class="fa-solid fa-circle-info"></i></div><div><strong>Account directory and verification are separate workflows</strong><p>Email verification confirms the email address. Manual review is an additional case-based process and does not automatically suspend, restrict, or change an account's access. Open an account profile to review its information or flag a specific concern.</p></div></section>

    <section class="staff-panel staff-table-panel">
        <div class="staff-panel-heading"><div><h2>Registered accounts</h2><p>Search by account ID, name, or email. Use filters to narrow the directory.</p></div><span class="staff-record-count">{{ number_format($accounts->total()) }} {{ Str::plural('account', $accounts->total()) }}</span></div>
        <form method="GET" action="{{ route('account-manager.accounts') }}" class="staff-filter-row staff-directory-filters">
            <label class="staff-search-field"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search account ID, name, or email" aria-label="Search account ID, name, or email"></label>
            <select name="role" aria-label="Filter by account type"><option value="all">All account types</option><option value="resident" @selected(($filters['role'] ?? 'all') === 'resident')>Resident</option><option value="volunteer" @selected(($filters['role'] ?? 'all') === 'volunteer')>Volunteer</option></select>
            <select name="email_status" aria-label="Filter by email verification"><option value="all">All email statuses</option><option value="verified" @selected(($filters['email_status'] ?? 'all') === 'verified')>Email verified</option><option value="unverified" @selected(($filters['email_status'] ?? 'all') === 'unverified')>Not verified</option></select>
            <select name="review_status" aria-label="Filter by manual review status"><option value="all">All review statuses</option><option value="none" @selected(($filters['review_status'] ?? 'all') === 'none')>No review case</option><option value="active" @selected(($filters['review_status'] ?? 'all') === 'active')>Currently under review</option><option value="closed" @selected(($filters['review_status'] ?? 'all') === 'closed')>Previous review only</option></select>
            <select name="barangay" aria-label="Filter by barangay"><option value="">All barangays</option>@foreach($barangays as $barangay)<option value="{{ $barangay->id }}" @selected((string)($filters['barangay'] ?? '') === (string)$barangay->id)>{{ $barangay->name }}</option>@endforeach</select>
            <input type="date" name="registered_from" value="{{ $filters['registered_from'] ?? '' }}" aria-label="Registered from" title="Registered from">
            <input type="date" name="registered_to" value="{{ $filters['registered_to'] ?? '' }}" aria-label="Registered to" title="Registered to">
            <button type="submit" class="staff-button staff-button-primary">Apply</button><a href="{{ route('account-manager.accounts') }}" class="staff-button staff-button-light">Clear</a>
        </form>
        <div class="staff-directory-export"><span class="staff-muted">Export includes the currently filtered account list.</span><a class="staff-button staff-button-light" href="{{ route('account-manager.accounts', array_merge(request()->query(), ['export' => 1])) }}"><i class="fa-solid fa-download"></i> Export CSV</a></div>
        <div class="staff-table-wrap"><table class="staff-table staff-directory-table"><thead><tr><th>Account</th><th>Account type</th><th>Barangay</th><th>Email verification</th><th>Registered</th><th>Activity summary</th><th></th></tr></thead><tbody>
            @forelse($accounts as $account)
                @php $hasActiveReview = $account->active_review_count > 0; @endphp
                <tr>
                    <td><strong>{{ $account->name }}</strong><small>Account #{{ str_pad((string)$account->id, 6, '0', STR_PAD_LEFT) }}</small><small>{{ $account->email }}</small></td>
                    <td><span class="staff-directory-role">{{ ucfirst($account->role) }}</span></td>
                    <td>{{ $account->barangay?->name ?? 'Not assigned' }}</td>
                    <td><span class="staff-status {{ $account->email_verified_at ? 'success' : 'warning' }}">{{ $account->email_verified_at ? 'Verified' : 'Not verified' }}</span>@if($hasActiveReview)<small class="staff-directory-substatus">Manual review open</small>@endif</td>
                    <td>{{ $account->created_at?->format('M d, Y') ?? '—' }}</td>
                    <td><small>{{ $account->waste_reports_count }} reports</small><small>{{ $account->volunteer_applications_count }} volunteer applications</small><small>{{ $account->support_tickets_count }} support tickets</small></td>
                    <td><a class="staff-row-action" href="{{ route('account-manager.accounts.show', $account) }}">View profile <i class="fa-solid fa-arrow-right"></i></a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="staff-empty-cell"><div class="staff-verification-empty"><i class="fa-regular fa-folder-open"></i><strong>No accounts found</strong><span>Try changing the search terms or filters.</span></div></td></tr>
            @endforelse
        </tbody></table></div>
        <div class="staff-pagination">{{ $accounts->links() }}</div>
    </section>
@endsection
