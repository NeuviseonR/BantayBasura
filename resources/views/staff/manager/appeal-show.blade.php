@extends('layouts.staff')
@section('content')
    @include('staff.partials.page-heading')
    @if (session('success'))<div class="staff-alert staff-alert-success"><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="staff-alert staff-alert-warning"><i class="fa-solid fa-circle-exclamation"></i><span>Please review the highlighted fields and try again.</span></div>@endif
    <a href="{{ route('account-manager.appeals') }}" class="staff-back-link" style="display:inline-flex;margin-bottom:18px"><i class="fa-solid fa-arrow-left"></i> Back to appeals</a>
    @php($violation = $ticket->volunteerViolation)
    @php($isOpen = $violation?->status === 'appealed')

    <section class="staff-panel" style="margin-bottom:20px">
        <div class="staff-panel-heading"><div><h2>Volunteer and original violation</h2><p>Appeal #{{ $ticket->id }} · Submitted {{ $ticket->created_at?->format('M d, Y h:i A') }}</p></div><span class="staff-status {{ $isOpen ? 'warning' : 'success' }}">{{ $isOpen ? match ($ticket->status) { 'in_progress' => 'Under review', 'waiting_for_user' => 'Awaiting volunteer', default => 'Pending' } : str($violation?->status)->replace('_', ' ')->title() }}</span></div>
        <div class="staff-panel-body" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:18px">
            <div><small>Volunteer</small><strong style="display:block">{{ $ticket->user?->name ?? 'Account unavailable' }}</strong><span>{{ $ticket->user?->email }}</span></div>
            <div><small>Contact</small><strong style="display:block">{{ $ticket->user?->mobile ?: 'Not provided' }}</strong><span>{{ $ticket->user?->barangay?->name ?? 'Barangay not listed' }}</span></div>
            <div><small>Original point deduction</small><strong style="display:block">−{{ number_format((int) ($violation?->points_deducted ?? 0)) }} points</strong><span>Violation #{{ $violation?->id }}</span></div>
            <div><small>Cleanup drive</small><strong style="display:block">{{ $violation?->registration?->drive?->title ?? 'Not available' }}</strong><span>{{ $violation?->recorded_at?->format('M d, Y h:i A') }}</span></div>
        </div>
        <div class="staff-panel-body">
            <h3>Original violation</h3><p>{{ $violation?->description ?? 'The linked violation record is unavailable.' }}</p>
            @if ($originalTransaction)
                <h3>Original point transaction</h3><p>{{ $originalTransaction->points }} points · Balance after deduction: {{ $originalTransaction->balance_after }} · {{ $originalTransaction->created_at?->format('M d, Y h:i A') }}</p>
            @else
                <p class="staff-muted">The original penalty transaction could not be located. Verify the Volunteer Records & Points history before deciding.</p>
            @endif
            <h3>Volunteer explanation</h3><p style="white-space:pre-wrap">{{ $ticket->description }}</p>
            @if ($ticket->attachment_path)<a href="{{ route('account-manager.appeals.attachment', $ticket) }}">Download submitted supporting attachment</a>@endif
        </div>
    </section>

    <section class="staff-panel" style="margin-bottom:20px">
        <div class="staff-panel-heading"><div><h2>Support Ticket conversation</h2><p>Review the complete discussion and request more information when necessary.</p></div></div>
        <div class="staff-panel-body">
            @forelse ($ticket->messages as $message)
                <article style="padding:14px;margin-bottom:12px;border:1px solid #e4eadf;border-radius:10px;background:#fff">
                    <strong>{{ $message->sender?->name ?? 'Former user' }}</strong><small> · {{ $message->created_at?->format('M d, Y h:i A') }}</small>
                    <p style="margin:8px 0 0;white-space:pre-wrap">{{ $message->body }}</p>
                </article>
            @empty
                <p>No additional replies have been submitted.</p>
            @endforelse
        </div>
        @if ($isOpen)
            <form method="POST" action="{{ route('account-manager.appeals.request-information', $ticket) }}" class="staff-panel-body staff-review-form" style="border-top:1px solid #e6ebe3">
                @csrf
                <h3>Request additional information</h3>
                <p>Send a message through this Support Ticket. The appeal will be marked as awaiting the volunteer's response.</p>
                <label for="message">Message to volunteer</label>
                <textarea id="message" name="message" rows="3" minlength="10" maxlength="3000" required placeholder="Explain what additional information or clarification is needed.">{{ old('message') }}</textarea>
                @error('message')<p class="staff-form-error">{{ $message }}</p>@enderror
                <button type="submit" class="staff-button staff-button-light" style="margin-top:12px">Request information</button>
            </form>
        @endif
    </section>

    @if ($isOpen)
        <section class="staff-panel" style="margin-bottom:20px">
            <div class="staff-panel-heading"><div><h2>Review and decide</h2><p>Record a clear reason. Any approved restoration is added as a new transaction; the original deduction remains unchanged.</p></div></div>
            <div class="staff-panel-body">
                @if ($ticket->status === 'open')
                    <form method="POST" action="{{ route('account-manager.appeals.start-review', $ticket) }}" style="margin-bottom:18px">@csrf<button type="submit" class="staff-button staff-button-light">Mark as under review</button></form>
                @endif
                <form method="POST" action="{{ route('account-manager.appeals.decide', $ticket) }}" class="staff-review-form">
                    @csrf
                    <label for="decision">Decision</label>
                    <select id="decision" name="decision" required>
                        <option value="">Select a decision</option>
                        <option value="approve" @selected(old('decision') === 'approve')>Approve — restore full deduction</option>
                        <option value="partial" @selected(old('decision') === 'partial')>Partially approve — restore selected points</option>
                        <option value="deny" @selected(old('decision') === 'deny')>Deny — restore no points</option>
                    </select>
                    <label for="points_to_restore" style="display:block;margin-top:14px">Points to restore (partial approval only)</label>
                    <input id="points_to_restore" type="number" name="points_to_restore" min="1" max="{{ max(0, (int) $violation->points_deducted - 1) }}" value="{{ old('points_to_restore') }}" placeholder="Enter points">
                    @error('points_to_restore')<p class="staff-form-error">{{ $message }}</p>@enderror
                    <label for="reason" style="display:block;margin-top:14px">Decision reason</label>
                    <textarea id="reason" name="reason" rows="4" minlength="10" maxlength="1500" required placeholder="Explain the evidence reviewed and why this decision was reached.">{{ old('reason') }}</textarea>
                    @error('decision')<p class="staff-form-error">{{ $message }}</p>@enderror
                    @error('reason')<p class="staff-form-error">{{ $message }}</p>@enderror
                    <button type="submit" class="staff-button staff-button-primary" style="margin-top:16px">Save appeal decision</button>
                </form>
            </div>
        </section>
    @endif

    <section class="staff-panel">
        <div class="staff-panel-heading"><div><h2>Appeal review history</h2><p>Previous decisions are retained for audit purposes.</p></div></div>
        <div class="staff-panel-body">
            @forelse ($reviews as $review)
                <div style="padding:12px 0;border-bottom:1px solid #e7ece4"><strong>{{ str($review->decision)->replace('_', ' ')->title() }}</strong> · {{ $review->points_restored }} points restored<small> · Reviewed by {{ $review->reviewer_name ?? 'Former staff member' }} · {{ \Illuminate\Support\Carbon::parse($review->created_at)->format('M d, Y h:i A') }}</small><p>{{ $review->reason }}</p></div>
            @empty
                <p>No decision has been recorded yet.</p>
            @endforelse
        </div>
    </section>
@endsection
