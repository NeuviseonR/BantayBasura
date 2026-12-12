@extends('layouts.staff')

@section('content')
    @php
        $pageTitle = 'Account Profile';
        $pageDescription = 'Review account information and linked Bantay Basura records. Manual review actions are recorded in the verification case history.';
        $reasonLabels = $reasonLabels ?? [];
    @endphp
    <div class="staff-page-heading">
        <div><span class="staff-eyebrow">ACCOUNT DIRECTORY</span><h1>Account profile</h1><p>Account #{{ str_pad((string)$account->id, 6, '0', STR_PAD_LEFT) }} · Registered {{ $account->created_at?->format('M d, Y · g:i A') ?? 'date unavailable' }}</p></div>
        <a href="{{ route('account-manager.accounts') }}" class="staff-button staff-button-light"><i class="fa-solid fa-arrow-left"></i> Back to directory</a>
    </div>
    @if(session('success'))<div class="staff-alert staff-alert-success"><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</div>@endif
    @if($errors->any())<div class="staff-alert staff-alert-error"><i class="fa-solid fa-triangle-exclamation"></i><span>{{ $errors->first() }}</span></div>@endif

    <section class="staff-panel staff-account-hero">
        <div class="staff-account-avatar">{{ $account->initials }}</div>
        <div class="staff-account-hero-main"><h2>{{ $account->name }}</h2><p>{{ $account->email }}</p><div class="staff-account-badges"><span class="staff-directory-role">{{ ucfirst($account->role) }}</span><span class="staff-status {{ $account->email_verified_at ? 'success' : 'warning' }}">{{ $account->email_verified_at ? 'Email verified' : 'Email not verified' }}</span>@if($activeCase)<span class="staff-status warning">Manual review in progress</span>@else<span class="staff-status neutral">No active review</span>@endif</div></div>
        <div class="staff-account-hero-actions"><a class="staff-button staff-button-light" href="{{ route('account-manager.verification', ['search' => $account->name]) }}"><i class="fa-solid fa-shield-halved"></i> Verification queue</a></div>
    </section>

    <div class="staff-account-profile-grid">
        <div class="staff-account-main-column">
            <section class="staff-panel">
                <div class="staff-panel-heading"><div><h2>Account information</h2><p>Details provided by the account holder.</p></div></div>
                <dl class="staff-detail-list staff-account-detail-list">
                    <div><dt>Full name</dt><dd>{{ $account->name }}</dd></div>
                    <div><dt>Account ID</dt><dd>#{{ str_pad((string)$account->id, 6, '0', STR_PAD_LEFT) }}</dd></div>
                    <div><dt>Email address</dt><dd>{{ $account->email }}</dd></div>
                    <div><dt>Mobile number</dt><dd>{{ $account->mobile ?: 'Not provided' }}</dd></div>
                    <div><dt>Account type</dt><dd>{{ ucfirst($account->role) }}</dd></div>
                    <div><dt>Email verified at</dt><dd>{{ $account->email_verified_at?->format('M d, Y · g:i A') ?? 'Not verified' }}</dd></div>
                    <div><dt>Barangay</dt><dd>{{ $account->barangay?->name ?? 'Not assigned' }}</dd></div>
                    <div><dt>Zone / Purok</dt><dd>{{ $account->zone ?: 'Not provided' }}</dd></div>
                    <div><dt>Address</dt><dd>{{ $account->address ?: 'Not provided' }}</dd></div>
                    <div><dt>Last account update</dt><dd>{{ $account->updated_at?->format('M d, Y · g:i A') ?? '—' }}</dd></div>
                </dl>
                <p class="staff-muted staff-account-data-note"><i class="fa-solid fa-lock"></i> Passwords, identity-document numbers, and other authentication secrets are not displayed.</p>
            </section>

            <section class="staff-panel staff-account-related-panel">
                <div class="staff-panel-heading"><div><h2>Linked activity and records</h2><p>Recent records associated with this account.</p></div></div>
                <div class="staff-account-record-grid">
                    <div><span>Waste reports</span><strong>{{ number_format($account->waste_reports_count) }}</strong><small>Recent records shown below</small></div>
                    <div><span>Volunteer applications</span><strong>{{ number_format($account->volunteer_applications_count) }}</strong><small>Application history</small></div>
                    <div><span>Support tickets</span><strong>{{ number_format($account->support_tickets_count) }}</strong><small>Resident support history</small></div>
                    <div><span>Cleanup registrations</span><strong>{{ number_format($account->cleanup_registrations_count) }}</strong><small>Volunteer participation</small></div>
                    <div><span>Point transactions</span><strong>{{ number_format($account->point_transactions_count) }}</strong><small>Volunteer points ledger</small></div>
                </div>
                <div class="staff-account-record-sections">
                    <div><h3><i class="fa-solid fa-recycle"></i> Recent waste reports</h3>@forelse($account->wasteReports as $report)<div class="staff-account-record-row"><span><strong>{{ $report->title }}</strong><small>{{ $report->created_at?->format('M d, Y') }} · {{ Str::headline($report->status) }}</small></span><small>{{ $report->reference }}</small></div>@empty<p class="staff-muted">No waste reports recorded.</p>@endforelse</div>
                    <div><h3><i class="fa-solid fa-id-card"></i> Volunteer applications</h3>@forelse($account->volunteerApplications as $application)<div class="staff-account-record-row"><span><strong>Volunteer application</strong><small>{{ $application->created_at?->format('M d, Y') }}</small></span><span class="staff-status {{ $application->status === 'approved' ? 'success' : ($application->status === 'rejected' ? 'danger' : 'warning') }}">{{ Str::headline($application->status) }}</span></div>@empty<p class="staff-muted">No volunteer applications recorded.</p>@endforelse</div>
                    <div><h3><i class="fa-solid fa-ticket"></i> Recent support tickets</h3>@forelse($account->supportTickets as $ticket)<div class="staff-account-record-row"><span><strong>{{ $ticket->title }}</strong><small>{{ $ticket->reference }} · {{ $ticket->created_at?->format('M d, Y') }}</small></span><span class="staff-status {{ in_array($ticket->status, ['resolved','closed']) ? 'success' : 'info' }}">{{ $ticket->status_label }}</span></div>@empty<p class="staff-muted">No support tickets recorded.</p>@endforelse</div>
                    @if($account->role === 'volunteer')
                        <div><h3><i class="fa-solid fa-calendar-check"></i> Cleanup participation</h3>@forelse($account->cleanupRegistrations as $registration)<div class="staff-account-record-row"><span><strong>{{ $registration->drive?->title ?? 'Cleanup drive' }}</strong><small>{{ $registration->registered_at?->format('M d, Y') ?? 'Registration date unavailable' }}</small></span><small>{{ Str::headline($registration->attendance_status ?? 'registered') }}</small></div>@empty<p class="staff-muted">No cleanup registrations recorded.</p>@endforelse</div>
                        <div><h3><i class="fa-solid fa-star"></i> Recent point transactions</h3>@forelse($account->pointTransactions as $transaction)<div class="staff-account-record-row"><span><strong>{{ $transaction->description ?: Str::headline($transaction->type) }}</strong><small>{{ $transaction->created_at?->format('M d, Y') }}</small></span><strong class="{{ $transaction->points < 0 ? 'staff-points-negative' : 'staff-points-positive' }}">{{ $transaction->points > 0 ? '+' : '' }}{{ $transaction->points }}</strong></div>@empty<p class="staff-muted">No point transactions recorded.</p>@endforelse</div>
                    @endif
                </div>
            </section>

            <section class="staff-panel">
                <div class="staff-panel-heading"><div><h2>Verification history</h2><p>Every manual review case and recorded decision associated with this account.</p></div><span class="staff-record-count">{{ $account->accountVerificationCases->count() }} cases</span></div>
                @forelse($account->accountVerificationCases as $case)
                    <div class="staff-account-case-card"><div class="staff-account-case-heading"><div><strong>VER-{{ str_pad((string)$case->id, 5, '0', STR_PAD_LEFT) }}</strong><small>{{ $reasonLabels[$case->reason] ?? Str::headline($case->reason) }} · {{ $case->created_at?->format('M d, Y') }}</small></div><span class="staff-status {{ $case->status === 'verified' ? 'success' : ($case->status === 'rejected' ? 'danger' : ($case->status === 'needs_information' ? 'info' : 'warning')) }}">{{ $statusLabels[$case->status] ?? Str::headline($case->status) }}</span></div><p>{{ $case->details }}</p><small>Flagged by {{ $case->flagger?->name ?? 'System / unavailable' }} · Priority: {{ ucfirst($case->priority) }}</small>@if($case->review_notes)<blockquote>{{ $case->review_notes }}</blockquote>@endif<a class="staff-row-action" href="{{ route('account-manager.verification.show', $case) }}">Open case details <i class="fa-solid fa-arrow-right"></i></a>
                        @if($case->events->isNotEmpty())<div class="staff-account-mini-timeline">@foreach($case->events as $event)<div><span></span><p><strong>{{ Str::headline($event->event_type) }}</strong><small>{{ $event->created_at?->format('M d, Y · g:i A') }} · {{ $event->actor?->name ?? 'System' }}</small>@if($event->message)<em>{{ $event->message }}</em>@endif</p></div>@endforeach</div>@endif
                    </div>
                @empty<p class="staff-muted">No manual verification cases have been recorded for this account.</p>@endforelse
            </section>
        </div>

        <aside class="staff-account-side-column">
            <section class="staff-panel staff-account-flag-panel">
                <div class="staff-panel-heading"><div><h2>Flag for additional review</h2><p>Create a verification case for this account.</p></div></div>
                @if(!$account->email_verified_at)
                    <div class="staff-account-active-case"><i class="fa-solid fa-envelope"></i><strong>Email verification is pending</strong><p>Email verification is separate from manual review. The account can be referred for additional review after its email address has been verified.</p></div>
                @elseif($activeCase)
                    <div class="staff-account-active-case"><i class="fa-solid fa-shield-halved"></i><strong>An active case already exists</strong><p>To avoid duplicate cases, continue working on the open verification record.</p><a class="staff-button staff-button-primary" href="{{ route('account-manager.verification.show', $activeCase) }}">Open active case</a></div>
                @else
                    <form method="POST" action="{{ route('account-manager.accounts.flag', $account) }}" class="staff-review-form staff-account-flag-form">
                        @csrf
                        <label for="reason">Reason for review</label><select name="reason" id="reason" required><option value="">Choose a reason</option>@foreach($reasonLabels as $value => $label)<option value="{{ $value }}" @selected(old('reason') === $value)>{{ $label }}</option>@endforeach</select>
                        <label for="priority">Priority</label><select name="priority" id="priority" required><option value="normal" @selected(old('priority', 'normal') === 'normal')>Normal</option><option value="high" @selected(old('priority') === 'high')>High</option><option value="urgent" @selected(old('priority') === 'urgent')>Urgent</option></select>
                        <label for="details">Review details</label><textarea name="details" id="details" rows="5" minlength="10" maxlength="2000" required placeholder="Describe the specific concern and what needs to be checked.">{{ old('details') }}</textarea>
                        <button type="submit" class="staff-button staff-button-primary staff-verification-submit"><i class="fa-solid fa-flag"></i> Add to verification queue</button>
                    </form>
                @endif
                <div class="staff-verification-policy-note"><i class="fa-solid fa-circle-info"></i><span>Flagging creates a review record only. It does not suspend the account, change the user's role, or revoke ordinary access.</span></div>
            </section>
            <section class="staff-panel"><div class="staff-panel-heading"><div><h2>Account overview</h2><p>Current account indicators.</p></div></div><dl class="staff-detail-list"><div><dt>Account status</dt><dd>Registered</dd></div><div><dt>Email status</dt><dd>{{ $account->email_verified_at ? 'Verified' : 'Not verified' }}</dd></div><div><dt>Manual review</dt><dd>{{ $activeCase ? 'Active case' : ($account->accountVerificationCases->isNotEmpty() ? 'Previous case(s)' : 'No case') }}</dd></div><div><dt>Volunteer points</dt><dd>{{ number_format((int)$account->volunteer_points) }}</dd></div></dl></section>
        </aside>
    </div>
@endsection
