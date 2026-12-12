@extends('layouts.staff')
@section('content')
    @include('staff.partials.page-heading')

    @if (session('success'))
        <div class="staff-alert staff-alert-success"><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</div>
    @endif

    <div class="staff-stat-grid" style="margin-bottom:22px">
        @foreach ([['Pending', $counts['pending']], ['Under review', $counts['under_review']], ['Awaiting volunteer', $counts['awaiting_volunteer']], ['Approved', $counts['approved']], ['Partially approved', $counts['partially_approved']], ['Denied', $counts['denied']]] as [$label, $value])
            <div class="staff-stat-card"><span>{{ $label }}</span><strong>{{ number_format($value) }}</strong></div>
        @endforeach
    </div>

    <form method="GET" class="staff-filter-row">
        <div class="staff-search-field">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search volunteer, ticket, or violation" aria-label="Search appeals">
        </div>
        <select name="status" aria-label="Appeal status">
            @foreach (['pending' => 'Pending', 'under_review' => 'Under review', 'awaiting_volunteer' => 'Awaiting volunteer', 'approved' => 'Approved', 'partially_approved' => 'Partially approved', 'denied' => 'Denied', 'all' => 'All appeals'] as $key => $label)
                <option value="{{ $key }}" @selected(($filters['status'] ?? 'pending') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="staff-button staff-button-primary">Apply filters</button>
        @if (!empty($filters['search']) || (($filters['status'] ?? 'pending') !== 'pending'))
            <a href="{{ route('account-manager.appeals') }}" class="staff-button staff-button-light">Clear</a>
        @endif
    </form>

    <div class="staff-panel">
        <div class="staff-panel-heading">
            <div><h2>Volunteer Point Disputes & Appeals</h2><p>Review formal disputes linked to Volunteer Violations and Support Tickets.</p></div>
        </div>
        <div class="staff-table-wrap">
            <table class="staff-table">
                <thead><tr><th>Appeal</th><th>Volunteer</th><th>Original violation</th><th>Deduction</th><th>Submitted</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse ($appeals as $ticket)
                    @php($violation = $ticket->volunteerViolation)
                    @php($statusLabel = $violation?->status === 'appealed' ? match ($ticket->status) { 'in_progress' => 'Under review', 'waiting_for_user' => 'Awaiting volunteer', default => 'Pending' } : str($violation?->status)->replace('_', ' ')->title())
                    <tr>
                        <td>#{{ $ticket->id }}<small>Violation #{{ $violation?->id }}</small></td>
                        <td>{{ $ticket->user?->name ?? 'Account unavailable' }}<small>{{ $ticket->user?->email }}</small></td>
                        <td>{{ \Illuminate\Support\Str::limit($violation?->description ?? 'Violation unavailable', 72) }}</td>
                        <td>{{ number_format((int) ($violation?->points_deducted ?? 0)) }} pts</td>
                        <td>{{ $ticket->created_at?->format('M d, Y') }}</td>
                        <td><span class="staff-status {{ $violation?->status === 'appealed' ? 'warning' : 'success' }}">{{ $statusLabel }}</span></td>
                        <td><a class="staff-row-action" href="{{ route('account-manager.appeals.show', $ticket) }}">Review <i class="fa-solid fa-arrow-right"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;padding:32px">No appeals found for this filter.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div style="padding:18px">{{ $appeals->links() }}</div>
    </div>
@endsection
