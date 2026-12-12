@extends('layouts.staff')
@section('content')
@php($pageDescription = 'Review every resident and volunteer support request, respond directly, or forward barangay-specific concerns to authorized local leaders.')
@include('staff.partials.page-heading')
<div class="staff-ticket-status-row">
    <div><span class="staff-ticket-dot new"></span><small>Open / screening</small><strong>{{ $counts['open'] }}</strong></div>
    <div><span class="staff-ticket-dot progress"></span><small>In progress</small><strong>{{ $counts['in_progress'] }}</strong></div>
    <div><span class="staff-ticket-dot waiting"></span><small>Waiting for resident</small><strong>{{ $counts['waiting'] }}</strong></div>
    <div><span class="staff-ticket-dot forwarded"></span><small>Forwarded</small><strong>{{ $counts['forwarded'] }}</strong></div>
</div>
<section class="staff-panel staff-ticket-panel">
    <form method="GET" class="staff-ticket-filters">
        <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search ticket title or description">
        <select name="status"><option value="">All statuses</option>@foreach(['open'=>'Open','under_review'=>'Under Review','forwarded'=>'Forwarded','in_progress'=>'In Progress','waiting_for_user'=>'Waiting for Resident','resolved'=>'Resolved','closed'=>'Closed'] as $key=>$label)<option value="{{ $key }}" @selected(($filters['status'] ?? '')===$key)>{{ $label }}</option>@endforeach</select>
        <select name="category"><option value="">All categories</option>@foreach(config('ticketing.categories') as $key=>$label)<option value="{{ $key }}" @selected(($filters['category'] ?? '')===$key)>{{ $label }}</option>@endforeach</select>
        <select name="priority"><option value="">All priorities</option>@foreach(['high'=>'High','normal'=>'Normal','low'=>'Low'] as $key=>$label)<option value="{{ $key }}" @selected(($filters['priority'] ?? '')===$key)>{{ $label }} priority</option>@endforeach</select>
        <select name="sort"><option value="newest" @selected(($filters['sort'] ?? 'newest')==='newest')>Newest first</option><option value="oldest" @selected(($filters['sort'] ?? '')==='oldest')>Oldest first</option></select><button class="staff-primary-button" type="submit">Filter</button><a class="staff-secondary-button" href="{{ route('account-manager.tickets') }}">Reset</a><a class="staff-secondary-button" href="{{ route('account-manager.tickets.export') }}"><i class="fa-solid fa-download"></i> Export CSV</a>
    </form>
    <div class="staff-table-wrap"><table class="staff-table"><thead><tr><th>Ticket</th><th>Submitted by</th><th>Category</th><th>Barangay</th><th>Assignment</th><th>Priority</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($tickets as $ticket)
        @php($activeAssignments=$ticket->assignments->whereNull('returned_at'))
        <tr><td><strong>{{ $ticket->reference }}</strong><small>{{ $ticket->title }}</small><small>{{ $ticket->created_at->format('M d, Y · h:i A') }}</small></td><td>{{ $ticket->user?->name ?? 'Deleted account' }}<small>{{ ucfirst($ticket->user?->role ?? 'user') }}</small></td><td>{{ $ticket->category_label }}</td><td>{{ $ticket->barangay?->name ?? 'Not assigned' }}</td><td>@if($activeAssignments->isEmpty())<span class="staff-status">Manager queue</span>@else{{ $activeAssignments->count() }} leader(s)@endif</td><td><span class="staff-status {{ $ticket->priority==='high'?'danger':($ticket->priority==='low'?'':'info') }}">{{ ucfirst($ticket->priority ?? 'normal') }}</span>@if($ticket->response_overdue)<small class="staff-status danger">Initial response overdue</small>@elseif(!$ticket->first_response_at)<small>Due {{ $ticket->response_deadline?->format('M d') }}</small>@endif</td><td><span class="staff-status {{ in_array($ticket->status,['resolved','closed'])?'success':'info' }}">{{ $ticket->staff_status_label }}</span></td><td><a class="staff-row-action" href="{{ route('account-manager.tickets.show',$ticket) }}">Open ticket <i class="fa-solid fa-arrow-up-right-from-square"></i></a></td></tr>
    @empty<tr><td colspan="8" class="staff-empty-cell">No tickets match the selected filters.</td></tr>@endforelse
    </tbody></table></div>
    <div class="staff-pagination">{{ $tickets->links() }}</div>
</section>
@endsection
