@extends('layouts.staff')
@section('content')
    <div class="staff-ticket-detail-head">
        <div><a class="staff-text-link" href="{{ route('account-manager.tickets') }}"><i class="fa-solid fa-arrow-left"></i>
                Back to Ticket Center</a>
            <h1>{{ $ticket->reference }} · {{ $ticket->title }}</h1>
            <p>{{ $ticket->category_label }} · Submitted by {{ $ticket->user?->name }} ·
                {{ $ticket->barangay?->name ?? 'No barangay assigned' }}</p>
        </div><span class="staff-status info">{{ $ticket->staff_status_label }}</span>
    </div>
    @if (session('success'))
        <div class="staff-alert success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="staff-alert danger">{{ $errors->first() }}</div>
    @endif
    <div class="staff-ticket-columns">
        <div class="staff-ticket-main">
            @if ($ticket->status === 'open' && !$ticket->volunteer_violation_id)
                <form method="POST" action="{{ route('account-manager.tickets.start-review', $ticket) }}"
                    class="staff-ticket-start-review">@csrf<button class="staff-primary-button">Start reviewing this
                        ticket</button></form>
            @endif
            <section class="staff-panel">
                <h2>Original submission</h2>
                <p class="staff-ticket-body">{{ $ticket->description }}</p>
                @if ($ticket->attachment_path)
                    <a class="staff-text-link" href="{{ route('account-manager.tickets.attachment', $ticket) }}"><i
                            class="fa-solid fa-paperclip"></i>
                        {{ $ticket->attachment_original_name ?: 'View attachment' }}</a>
                @endif
                @if ($ticket->wasteReport)
                    <p class="staff-muted">Linked waste report: {{ $ticket->wasteReport->reference }} —
                        {{ $ticket->wasteReport->title }}</p>
                @endif
                @if ($ticket->volunteerViolation)
                    <p class="staff-muted">Linked volunteer penalty appeal: {{ $ticket->volunteerViolation->description }}
                    </p>
                @endif
            </section>
            <section class="staff-panel">
                <h2>Official conversation</h2>
                @if ($ticket->volunteer_violation_id)
                    <p class="staff-alert danger">This ticket is a volunteer penalty appeal. Use the dedicated appeal review
                        page to communicate with the volunteer and record the formal decision. <a
                            href="{{ route('account-manager.appeals.show', $ticket) }}">Open appeal review</a></p>
                    @endif @forelse($ticket->messages as $message)
                        <div class="staff-ticket-message">
                            <strong>{{ $message->sender?->name ?? ucfirst($message->sender_role) }}</strong><small>{{ $message->created_at->format('M d, Y · h:i A') }}</small>
                            <p>{{ $message->body }}</p>
                    </div>@empty<p class="staff-muted">No replies have been sent yet.</p>
                    @endforelse
                    @if (!$ticket->volunteer_violation_id && $ticket->isActive())
                        <form method="POST" action="{{ route('account-manager.tickets.reply', $ticket) }}"
                            class="staff-ticket-form">@csrf<label>Reply to resident / volunteer</label>
                            <textarea name="body" rows="4" required minlength="2" maxlength="3000">{{ old('body') }}</textarea><button class="staff-primary-button">Send official reply</button>
                    </form>@else<p class="staff-muted">This ticket is read-only or belongs to the dedicated volunteer
                            appeal workflow.</p>
                    @endif
                    @if (!$ticket->volunteer_violation_id && $ticket->isActive())
                        <form method="POST" action="{{ route('account-manager.tickets.request-information', $ticket) }}"
                            class="staff-ticket-form">@csrf<label>Request additional information</label>
                            <textarea name="body" rows="2" required minlength="5" maxlength="3000"
                                placeholder="Explain what information is needed..."></textarea><button class="staff-secondary-button">Ask ticket owner for
                                information</button>
                        </form>
                    @endif
            </section>
            @if ($ticket->assignments->where('assignment_type', 'all')->isNotEmpty())
                <section class="staff-panel">
                    <h2><i class="fa-solid fa-users"></i> Private Barangay Leader discussion</h2>
                    <p class="staff-muted">
                        Visible only to this manager and leaders assigned to this ticket. Not visible to
                        the resident.
                    </p>
                    @forelse($ticket->internalMessages as $message)
                        <div class="staff-ticket-message internal">
                            <strong>{{ $message->sender?->name ?? 'Former user' }}</strong><small>{{ $message->created_at->format('M d, Y · h:i A') }}</small>
                            <p>{{ $message->body }}</p>
                        </div>
                        @empty<p class="staff-muted">No internal discussion yet.</p>
                    @endforelse
                    @if (
                            $ticket->isActive() &&
                                $ticket->assignments->where('assignment_type', 'all')->whereNull('returned_at')->isNotEmpty())
                            <form method="POST" action="{{ route('account-manager.tickets.discussion', $ticket) }}"
                                class="staff-ticket-form">@csrf
                                <textarea name="body" rows="3" required maxlength="3000"
                                    placeholder="Discuss the concern with the assigned leaders..."></textarea><button class="staff-secondary-button">Send internal
                                    message</button>
                        </form>@else<p class="staff-muted">The group assignment has ended. The discussion history is
                                retained for reference.</p>
                    @endif
                </section>
            @endif

            <section class="staff-panel">
                <h2>Internal staff notes</h2>
                <p class="staff-muted">Never shown to the ticket owner.</p>
                @foreach ($ticket->internalNotes as $note)
                    <div class="staff-ticket-message internal">
                        <strong>{{ $note->author?->name ?? 'Former user' }}</strong><small>{{ $note->created_at->format('M d, Y · h:i A') }}</small>
                        <p>{{ $note->body }}</p>
                    </div>
                @endforeach
                <form method="POST" action="{{ route('account-manager.tickets.notes', $ticket) }}"
                    class="staff-ticket-form">
                    @csrf
                    <textarea name="body" rows="2" required maxlength="3000" placeholder="Add a private note..."></textarea><button class="staff-secondary-button">Save internal note</button>
                </form>
            </section>
            <section class="staff-panel">
                <h2>Ticket activity history</h2>
                @forelse($ticket->activityLogs as $log)
                    <div class="staff-ticket-activity">
                        <strong>{{ str_replace('_', ' ', ucfirst($log->action)) }}</strong><span>{{ $log->actor?->name ?? 'System' }}
                            · {{ $log->created_at->format('M d, Y · h:i A') }}</span>
                        <p>{{ $log->details }}</p>
                </div>@empty<p class="staff-muted">No activity recorded yet.</p>
                @endforelse
            </section>
        </div>
        <aside class="staff-ticket-side">
            <section class="staff-panel">
                <h2>Forward to Barangay Leader</h2>
                <p class="staff-muted">Only leaders assigned to {{ $ticket->barangay?->name ?? 'the ticket barangay' }} are
                    eligible.</p>
                @if ($ticket->volunteer_violation_id)
                    <p class="staff-alert danger">This is a volunteer penalty appeal. Continue handling it through the
                        dedicated Volunteer Point Disputes & Appeals workflow.</p>
                @elseif(!$ticket->isActive())
                    <p class="staff-muted">Resolved and closed tickets cannot be forwarded.</p>
                @elseif($leaders->isEmpty())
                    <p class="staff-alert danger">No Barangay Leaders are assigned to this barangay. The ticket must remain
                    in the manager queue.</p>
                @else<form method="POST"
                        action="{{ route('account-manager.tickets.forward', $ticket) }}" class="staff-ticket-form">
                        @csrf<label>Forwarding method</label><select name="assignment_type" id="assignmentType">
                            <option value="individual">One Barangay Leader</option>
                            <option value="all">All Barangay Leaders in this barangay</option>
                        </select>
                        <div id="individualLeader"><label>Choose leader</label><select name="leader_id">
                                @foreach ($leaders as $leader)
                                    <option value="{{ $leader->id }}">{{ $leader->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div id="coordinatorLeader" hidden><label>Response coordinator</label><select name="coordinator_id">
                                @foreach ($leaders as $leader)
                                    <option value="{{ $leader->id }}">{{ $leader->name }}</option>
                                @endforeach
                            </select>
                            <small class="staff-muted">All assigned leaders can discuss; the coordinator submits the agreed
                                official response.</small>
                        </div><label>Priority</label><select name="priority">
                            <option value="low" @selected($ticket->priority === 'low')>Low</option>
                            <option value="normal" @selected(($ticket->priority ?? 'normal') === 'normal')>Normal</option>
                            <option value="high" @selected($ticket->priority === 'high')>High</option>
                        </select><label>Reason for forwarding</label>
                        <textarea name="reason" rows="3" required minlength="5" maxlength="1500"></textarea><label>Instructions for leaders (optional)</label>
                        <textarea name="instructions" rows="3" maxlength="1500"></textarea><button class="staff-primary-button" type="submit">Forward
                            ticket</button>
                    </form>
                @endif
            </section>
            <section class="staff-panel">
                <h2>Ticket priority</h2>
                <form method="POST" action="{{ route('account-manager.tickets.priority', $ticket) }}"
                    class="staff-ticket-form">@csrf<label>Set priority</label><select name="priority">
                        <option value="low" @selected($ticket->priority === 'low')>Low</option>
                        <option value="normal" @selected(($ticket->priority ?? 'normal') === 'normal')>Normal</option>
                        <option value="high" @selected($ticket->priority === 'high')>High</option>
                    </select><button class="staff-secondary-button">Update priority</button></form>
            </section>
            @if (!$ticket->volunteer_violation_id && $ticket->isActive())
                <section class="staff-panel">
                    <h2>Resolve ticket</h2>
                    <form method="POST" action="{{ route('account-manager.tickets.resolve', $ticket) }}"
                        class="staff-ticket-form">@csrf<label>Resolution summary</label>
                        <textarea name="resolution_summary" rows="3" required minlength="5" maxlength="2000">{{ $ticket->resolution_summary }}</textarea><button class="staff-primary-button">Mark as resolved</button>
                    </form>
                </section>
            @endif
            <section class="staff-panel">
                <h2>Assignment history</h2>
                @forelse($ticket->assignments as $assignment)
                    <div class="staff-ticket-activity"><strong>{{ $assignment->recipient?->name ?? 'Removed account' }}
                            @if ($assignment->is_coordinator)
                                · Response coordinator
                            @endif
                        </strong>
                        <span>{{ ucfirst($assignment->assignment_type) }} ·
                            {{ $assignment->assigned_at?->format('M d, Y · h:i A') }}</span>
                        <p>{{ $assignment->forwarding_reason }}</p>
                        @if ($assignment->returned_at)
                            <small>Returned {{ $assignment->returned_at->format('M d, Y · h:i A') }}:
                                {{ $assignment->return_reason }}</small>
                        @endif
                    </div>
                @empty<p class="staff-muted">This ticket has not been forwarded.</p>
                @endforelse
            </section>
            @if ($similarTickets->isNotEmpty())
                <section class="staff-panel">
                    <h2>Potential duplicate concerns</h2>
                    <p class="staff-muted">Other tickets from this user in the same category during the last 30 days.
                        Review manually; no tickets are automatically merged.</p>
                    @foreach ($similarTickets as $similar)
                        <div class="staff-ticket-activity"><strong><a
                                    href="{{ route('account-manager.tickets.show', $similar) }}">{{ $similar->reference }}
                                    · {{ $similar->title }}</a></strong><span>{{ $similar->created_at->format('M d, Y') }}
                                · {{ $similar->staff_status_label }}</span></div>
                    @endforeach
                </section>
            @endif
            <section class="staff-panel">
                <h2>Ticket information</h2>
                <dl class="staff-ticket-meta">
                    <dt>Submitted</dt>
                    <dd>{{ $ticket->created_at->format('M d, Y · h:i A') }}</dd>
                    <dt>Priority</dt>
                    <dd>{{ ucfirst($ticket->priority ?? 'normal') }}</dd>
                    <dt>Assigned leaders</dt>
                    <dd>{{ $ticket->assignments->whereNull('returned_at')->count() }}</dd>
                    <dt>First response</dt>
                    <dd>{{ $ticket->first_response_at?->format('M d, Y · h:i A') ?? 'Awaiting response' }}</dd>
                    <dt>Response SLA</dt>
                    <dd>{{ $ticket->first_response_at ? 'Responded' : ($ticket->response_overdue ? 'Overdue' : 'Due ' . $ticket->response_deadline?->format('M d')) }}
                    </dd>
                    <dt>Last activity</dt>
                    <dd>{{ $ticket->updated_at?->diffForHumans() }}</dd>
                    <dt>Response expectation</dt>
                    <dd>{{ config('ticketing.response_wait_days', 2) }} working days</dd>
                </dl>
            </section>
        </aside>
    </div>
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const type = document.getElementById('assignmentType');
                if (!type) return;
                const individual = document.getElementById('individualLeader'),
                    coordinator = document.getElementById('coordinatorLeader');
                const update = () => {
                    const all = type.value === 'all';
                    individual.hidden = all;
                    coordinator.hidden = !all;
                    individual.querySelector('select').disabled = all;
                    coordinator.querySelector('select').disabled = !all;
                };
                type.addEventListener('change', update);
                update();
            });
        </script>
    @endpush
@endsection
