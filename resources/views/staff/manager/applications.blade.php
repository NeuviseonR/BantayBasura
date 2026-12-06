@extends('layouts.staff')

@section('content')
    @php
        $pageTitle = 'Volunteer Applications';
        $pageDescription = 'Review resident applications, verify identification documents, and record approval decisions.';
        $statusLabels = ['pending' => 'Pending review', 'approved' => 'Approved', 'rejected' => 'Rejected'];
    @endphp

    @include('staff.partials.page-heading')

    <div class="staff-stat-grid staff-app-stat-grid">
        <div class="staff-stat-card"><span>Pending review</span><strong>{{ number_format($counts['pending']) }}</strong><small>Require a decision</small></div>
        <div class="staff-stat-card"><span>Approved</span><strong>{{ number_format($counts['approved']) }}</strong><small>Volunteer access granted</small></div>
        <div class="staff-stat-card"><span>Rejected</span><strong>{{ number_format($counts['rejected']) }}</strong><small>Decision recorded</small></div>
    </div>

    @if (session('success'))
        <div class="staff-alert staff-alert-success"><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</div>
    @endif

    <section class="staff-panel">
        <div class="staff-panel-heading">
            <div><h2>Application queue</h2><p>Only Account & Support Managers and Administrators can access applicant documents and decisions.</p></div>
        </div>

        <form method="GET" action="{{ route('account-manager.applications') }}" class="staff-filter-row">
            <label class="staff-search-field"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search applicant name or email"></label>
            <select name="status" aria-label="Filter by status">
                @foreach ($statusLabels as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? 'pending') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="staff-button staff-button-primary">Apply filters</button>
            <a href="{{ route('account-manager.applications') }}" class="staff-button staff-button-light">Clear</a>
        </form>

        <div class="staff-table-wrap">
            <table class="staff-table">
                <thead><tr><th>Application</th><th>Applicant</th><th>Barangay</th><th>Submitted</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($applications as $application)
                        <tr>
                            <td><strong>APP-{{ str_pad((string) $application->id, 5, '0', STR_PAD_LEFT) }}</strong></td>
                            <td><strong>{{ $application->user?->name ?? 'Deleted account' }}</strong><small>{{ $application->user?->email }}</small></td>
                            <td>{{ $application->user?->barangay?->name ?? 'Not assigned' }}</td>
                            <td>{{ $application->created_at?->format('M d, Y · g:i A') }}</td>
                            <td><span class="staff-status {{ $application->status === 'approved' ? 'success' : ($application->status === 'rejected' ? 'danger' : 'warning') }}">{{ $statusLabels[$application->status] ?? ucfirst($application->status) }}</span></td>
                            <td><a class="staff-row-action" href="{{ route('account-manager.applications.show', $application) }}">Review <i class="fa-solid fa-arrow-right"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="staff-empty-cell">No applications match this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="staff-pagination">{{ $applications->links() }}</div>
    </section>
@endsection
