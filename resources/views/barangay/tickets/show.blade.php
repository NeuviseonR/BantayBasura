@extends('layouts.barangay')
@section('title', $ticket->reference)
@section('content')
    <div class="ticket-back-row">
        <a href="{{ route('barangay-tickets.index') }}"><i class="fa-solid fa-arrow-left"></i> Back to Tickets</a>
    </div>
    @if (session('success'))
        <div class="ticket-alert ticket-alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="ticket-alert ticket-alert-error">{{ $errors->first() }}</div>
    @endif
    <div class="ticket-detail-heading">
        <div><span class="ticket-eyebrow">{{ $ticket->reference }} · {{ $ticket->barangay?->name }}</span>
            <h1>{{ $ticket->title }}</h1>
            <div class="ticket-detail-heading-meta"><span
                    class="ticket-category-pill">{{ $ticket->category_label }}</span><span
                    class="ticket-status status-{{ $ticket->status }}">{{ $ticket->staff_status_label }}</span><span
                    class="leader-ticket-priority priority-{{ $ticket->priority }}">{{ ucfirst($ticket->priority) }}
                    priority</span></div>
        </div>
    </div>
    <div class="ticket-detail-layout">
        <section class="ticket-conversation-panel">
            <div class="ticket-conversation-heading">
                <div>
                    <h2>Original ticket</h2>
                    <p>Submitted by {{ $ticket->user?->name }} · {{ $ticket->created_at->format('M d, Y · h:i A') }}</p>
                </div>
            </div>
            <p class="ticket-message-body">{{ $ticket->description }}</p>
            @if ($ticket->attachment_path)
                <a class="ticket-attachment-link"
                    href="{{ route('barangay-tickets.attachment', $ticket) }}">{{ $ticket->attachment_original_name ?: 'View attachment' }}</a>
            @endif
            <div class="ticket-conversation-heading">
                <div>
                    <h2>Official conversation</h2>
                    <p>Messages here are visible to the resident or volunteer.</p>
                </div>
            </div>
            @forelse($ticket->messages as $message)
                <article class="ticket-message">
                    <div class="ticket-message-content">
                        <div class="ticket-message-top">
                            <strong>{{ $message->sender?->name ?? ucfirst($message->sender_role) }}</strong><time>{{ $message->created_at->format('M d, Y · h:i A') }}</time>
                        </div>
                        <p class="ticket-message-body">{{ $message->body }}</p>
                    </div>
            </article>@empty<p class="ticket-muted">No official replies yet.</p>
            @endforelse
            @if ($ticket->isActive())
                <form method="POST" action="{{ route('barangay-tickets.reply', $ticket) }}" class="ticket-reply-form">
                    @csrf<label for="leaderReply">Official response to resident / volunteer</label>
                    <textarea id="leaderReply" name="body" rows="4" maxlength="3000" required>{{ old('body') }}</textarea>
                    <div class="ticket-reply-actions"><small>
                            @if ($assignment->assignment_type === 'all')
                                @if ($assignment->is_coordinator)
                                    You are the designated response coordinator.@elseOnly the designated response
                                    coordinator should submit the agreed group response.
                                @endif @elseThis ticket is assigned directly to you.
                            @endif
                        </small><button type="submit" class="ticket-button ticket-button-primary"
                            @if (
                                $ticket->assignments->where('assignment_type', 'all')->whereNull('returned_at')->isNotEmpty() &&
                                    !$assignment->is_coordinator) disabled title="Only the response coordinator can send the official response" @endif>Send
                            official reply</button></div>
            </form>@else<div class="ticket-closed-notice"><i class="fa-solid fa-lock"></i>
                    <div><strong>This ticket is {{ $ticket->staff_status_label }}.</strong>
                        <p>The official conversation is read-only.</p>
                    </div>
                </div>
            @endif
            @if ($assignment->assignment_type === 'all')
                <section class="leader-internal-discussion">
                    <div class="ticket-conversation-heading">
                        <div>
                            <h2><i class="fa-solid fa-users"></i> Private leader discussion</h2>
                            <p>Only assigned leaders from {{ $ticket->barangay?->name }} and the Account & Support Manager
                                can see this conversation.</p>
                        </div><span class="ticket-lock-label"><i class="fa-solid fa-lock"></i> Internal</span>
                    </div>
                    @forelse($ticket->internalMessages as $message)
                        <div class="leader-internal-message">
                            <strong>{{ $message->sender?->name ?? 'Former user' }}</strong><time>{{ $message->created_at->format('M d, Y · h:i A') }}</time>
                            <p>{{ $message->body }}</p>
                    </div>@empty<p class="ticket-muted">No discussion yet. Use this space to coordinate before
                            responding to the resident.</p>
                        @endforelse
                        @if ($ticket->isActive())
                            <form method="POST" action="{{ route('barangay-tickets.discussion', $ticket) }}"
                                class="ticket-reply-form">@csrf
                                <textarea name="body" rows="3" maxlength="3000" required
                                    placeholder="Discuss findings or agree on a response..."></textarea>
                                <div class="ticket-reply-actions"><small>Private staff discussion; not visible to the ticket
                                        owner.</small><button class="ticket-button ticket-button-primary">Send to
                                        discussion</button></div>
                        </form>@else<p class="ticket-muted">The discussion is read-only because this ticket is resolved
                                or closed.</p>
                        @endif
                </section>
            @endif
            @if ($ticket->isActive())
                <section class="leader-internal-discussion">
                    <h2>Request additional information</h2>
                    <p class="ticket-muted">Ask the ticket owner for clarification through the original ticket conversation.
                    </p>
                    <form method="POST" action="{{ route('barangay-tickets.request-information', $ticket) }}"
                        class="ticket-reply-form">@csrf
                        <textarea name="body" rows="3" required minlength="5" maxlength="3000"
                            placeholder="What additional information is needed?..."></textarea><button class="ticket-button ticket-button-secondary">Send information
                            request</button>
                    </form>
                </section>
            @endif
            <section class="leader-internal-discussion">
                <h2>Internal notes</h2>
                <p class="ticket-muted">Private notes for authorized staff.</p>
                @foreach ($ticket->internalNotes as $note)
                    <div class="leader-internal-message"><strong>{{ $note->author?->name ?? 'Former user' }}</strong>
                        <p>{{ $note->body }}</p>
                    </div>
                @endforeach
                <form method="POST" action="{{ route('barangay-tickets.notes', $ticket) }}" class="ticket-reply-form">
                    @csrf
                    <textarea name="body" rows="2" maxlength="3000" required placeholder="Add a private note..."></textarea><button class="ticket-button ticket-button-secondary">Save note</button>
                </form>
            </section>
        </section>
        <aside class="ticket-details-sidebar">
            <div class="ticket-details-card">
                <h3>Forwarding instructions</h3>
                <p>{{ $assignment->forwarding_reason }}</p>
                @if ($assignment->instructions)
                    <p>{{ $assignment->instructions }}</p>
                @endif
                <dl>
                    <div>
                        <dt>Assigned by</dt>
                        <dd>{{ $assignment->assigner?->name ?? 'Account Manager' }}</dd>
                    </div>
                    <div>
                        <dt>Assignment type</dt>
                        <dd>{{ ucfirst($assignment->assignment_type) }}</dd>
                    </div>
                    <div>
                        <dt>Coordinator</dt>
                        <dd>{{ $assignment->assignment_type === 'all' ? ($assignment->is_coordinator ? 'You' : $ticket->assignments->firstWhere('is_coordinator', true)?->recipient?->name ?? 'Not set') : 'Individual assignment' }}
                        </dd>
                    </div>
                    <div>
                        <dt>Submitted</dt>
                        <dd>{{ $ticket->created_at->format('M d, Y') }}</dd>
                    </div>
                </dl>
            </div>
            @if ($ticket->isActive())
                <div class="ticket-details-card">
                    <h3>Resolve ticket</h3>
                    <form method="POST" action="{{ route('barangay-tickets.resolve', $ticket) }}">@csrf<label
                            for="resolution_summary">Resolution summary</label>
                        <textarea id="resolution_summary" name="resolution_summary" rows="4" required minlength="5" maxlength="2000">{{ old('resolution_summary', $ticket->resolution_summary) }}</textarea><button class="ticket-button ticket-button-primary">Mark as
                            resolved</button>
                    </form>
                </div>
            @endif
            @if ($ticket->isActive())
                <div class="ticket-details-card">
                    <h3>Return to Account Manager</h3>
                    <p>If this concern is outside your responsibilities, return it with an explanation.</p>
                    <form method="POST" action="{{ route('barangay-tickets.return', $ticket) }}">@csrf
                        <textarea name="reason" rows="3" minlength="5" maxlength="1500" required
                            placeholder="Explain why it should be returned..."></textarea><button class="ticket-button ticket-button-secondary">Return
                            ticket</button>
                    </form>
                </div>
            @endif
        </aside>
    </div>
@endsection
