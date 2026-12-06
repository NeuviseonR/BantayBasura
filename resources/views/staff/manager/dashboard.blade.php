@extends('layouts.staff')

@section('content')
    <div class="staff-manager-dashboard">
    @include('staff.partials.page-heading')

    <div class="staff-welcome-strip">
        <span class="staff-welcome-icon"><i class="fa-solid fa-shield-heart"></i></span>
        <div>
            <strong>Welcome to your workspace</strong>
            <p>These figures are retrieved from the current database. Start with additional account reviews and volunteer applications, then monitor incoming support concerns.</p>
        </div>
        <span class="staff-date-label"><i class="fa-regular fa-calendar"></i> {{ now()->format('M d, Y') }}</span>
    </div>

    @include('staff.partials.stat-grid')

    <div class="staff-dashboard-grid">
        <section class="staff-panel">
            <div class="staff-panel-heading">
                <div>
                    <h2>Needs your attention</h2>
                    <p>Live counts from the existing application and ticket records</p>
                </div>
                <span class="staff-count-pill">Live queues</span>
            </div>

            <div class="staff-task-list">
                <a href="{{ route('account-manager.verification', ['status' => 'pending']) }}">
                    <span class="staff-task-icon red"><i class="fa-solid fa-user-shield"></i></span>
                    <span><strong>Account verification cases</strong><small>Review accounts referred for additional checks</small></span>
                    <b>{{ number_format($pendingAccountReviews) }} <i class="fa-solid fa-chevron-right"></i></b>
                </a>
                <a href="{{ route('account-manager.applications', ['status' => 'pending']) }}">
                    <span class="staff-task-icon green"><i class="fa-solid fa-id-card"></i></span>
                    <span><strong>Volunteer applications</strong><small>Review submitted applications and identification documents</small></span>
                    <b>{{ number_format($pendingApplications) }} <i class="fa-solid fa-chevron-right"></i></b>
                </a>
                <a href="{{ route('account-manager.preview', ['section' => 'tickets']) }}">
                    <span class="staff-task-icon blue"><i class="fa-solid fa-ticket"></i></span>
                    <span><strong>Unassigned support tickets</strong><small>New tickets without a staff assignment · ticket tools are still being connected</small></span>
                    <b>{{ number_format($unassignedTickets) }} <i class="fa-solid fa-chevron-right"></i></b>
                </a>
                <a href="{{ route('account-manager.preview', ['section' => 'points']) }}">
                    <span class="staff-task-icon red"><i class="fa-solid fa-scale-balanced"></i></span>
                    <span><strong>Volunteer point appeals</strong><small>Appeals recorded against volunteer violations · review tools are still being connected</small></span>
                    <b>{{ number_format($pendingAppeals) }} <i class="fa-solid fa-chevron-right"></i></b>
                </a>
            </div>
        </section>

        <section class="staff-panel">
            <div class="staff-panel-heading">
                <div><h2>Ticket workload</h2><p>Current support-ticket status counts</p></div>
                <a class="staff-text-link" href="{{ route('account-manager.preview', ['section' => 'tickets']) }}">Ticket Center</a>
            </div>
            <div class="staff-ticket-summary">
                <div><span class="staff-ticket-dot new"></span><span>Open / screening</span><strong>{{ number_format($ticketWorkload['open']) }}</strong></div>
                <div><span class="staff-ticket-dot progress"></span><span>In progress</span><strong>{{ number_format($ticketWorkload['in_progress']) }}</strong></div>
                <div><span class="staff-ticket-dot waiting"></span><span>Waiting for resident</span><strong>{{ number_format($ticketWorkload['waiting_for_user']) }}</strong></div>
                <div><span class="staff-ticket-dot forwarded"></span><span>Assigned to staff</span><strong>{{ number_format($ticketWorkload['assigned']) }}</strong></div>
            </div>
            <div class="staff-note"><i class="fa-solid fa-circle-info"></i><span>Ticket totals are live, but staff ticket replies, assignment, forwarding, and resolution actions are not yet implemented. Assigned tickets are counted from the existing <code>assigned_to</code> field.</span></div>
        </section>
    </div>

    <section class="staff-panel staff-table-panel">
        <div class="staff-panel-heading">
            <div><h2>Recent volunteer applications</h2><p>Latest application submissions and their current review status</p></div>
            <a class="staff-text-link" href="{{ route('account-manager.applications') }}">Open application queue</a>
        </div>
        <div class="staff-table-wrap">
            <table class="staff-table">
                <thead><tr><th>Application</th><th>Applicant</th><th>Submitted</th><th>Status</th><th>Review information</th><th></th></tr></thead>
                <tbody>
                    @forelse ($recentApplications as $application)
                        <tr>
                            <td><strong>APP-{{ str_pad((string) $application->id, 5, '0', STR_PAD_LEFT) }}</strong></td>
                            <td>{{ $application->user?->name ?? 'Deleted account' }}<br><small>{{ $application->user?->email }}</small></td>
                            <td>{{ $application->created_at?->format('M d, Y · g:i A') ?? '—' }}</td>
                            <td><span class="staff-status {{ $application->status === 'approved' ? 'success' : ($application->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($application->status) }}</span></td>
                            <td>
                                @if ($application->reviewed_at)
                                    {{ $application->reviewer?->name ?? 'Reviewer unavailable' }}<br><small>{{ $application->reviewed_at->format('M d, Y · g:i A') }}</small>
                                @else
                                    <span class="staff-muted">Awaiting review</span>
                                @endif
                            </td>
                            <td><a class="staff-row-action" href="{{ route('account-manager.applications.show', $application) }}">View <i class="fa-solid fa-arrow-right"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="staff-empty-cell">No volunteer applications have been submitted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="staff-panel staff-table-panel">
        <div class="staff-panel-heading">
            <div><h2>Recent support tickets</h2><p>Latest concerns submitted by residents and volunteers</p></div>
            <a class="staff-text-link" href="{{ route('account-manager.preview', ['section' => 'tickets']) }}">Open Ticket Center</a>
        </div>
        <div class="staff-table-wrap">
            <table class="staff-table">
                <thead><tr><th>Ticket</th><th>Submitted by</th><th>Subject</th><th>Submitted</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($recentTickets as $ticket)
                        <tr>
                            <td><strong>{{ $ticket->reference }}</strong></td>
                            <td>{{ $ticket->user?->name ?? 'Deleted account' }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($ticket->title, 48) }}</td>
                            <td>{{ $ticket->created_at?->format('M d, Y · g:i A') ?? '—' }}</td>
                            <td><span class="staff-status {{ in_array($ticket->status, ['resolved', 'closed'], true) ? 'success' : ($ticket->status === 'open' ? 'warning' : 'info') }}">{{ str($ticket->status)->replace('_', ' ')->title() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="staff-empty-cell">No support tickets have been submitted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    </div>
@endsection
