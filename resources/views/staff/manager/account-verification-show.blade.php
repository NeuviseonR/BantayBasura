@extends('layouts.staff')

@section('content')
    @php
        $case = $verificationCase;
        $user = $case->user;
        $statusLabels = ['pending' => 'Pending review', 'needs_information' => 'Information requested', 'verified' => 'Review passed', 'rejected' => 'Review declined'];
        $reasonLabels = ['possible_duplicate' => 'Possible duplicate', 'inconsistent_information' => 'Inconsistent information', 'suspicious_activity' => 'Suspicious activity', 'verification_request' => 'Verification request', 'administrator_referral' => 'Administrator referral', 'other' => 'Other concern'];
        $isOpen = in_array($case->status, ['pending', 'needs_information'], true);
    @endphp
    <div class="staff-page-heading"><div><span class="staff-eyebrow">ACCOUNT & COMMUNITY SUPPORT</span><h1>Review account</h1><p>Case VER-{{ str_pad((string) $case->id, 5, '0', STR_PAD_LEFT) }} · Created {{ $case->created_at->format('M d, Y · g:i A') }}</p></div><a href="{{ route('account-manager.verification') }}" class="staff-button staff-button-light"><i class="fa-solid fa-arrow-left"></i> Back to queue</a></div>
    @if (session('success')) <div class="staff-alert staff-alert-success"><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</div> @endif
    @if ($errors->any()) <div class="staff-alert staff-alert-error"><i class="fa-solid fa-triangle-exclamation"></i>Please correct the review form below.</div> @endif

    <div class="staff-verification-review-grid">
        <div class="staff-verification-main-column">
            <section class="staff-panel">
                <div class="staff-panel-heading"><div><h2>Account information</h2><p>Review the account details already provided during registration.</p></div><span class="staff-status {{ $case->status === 'verified' ? 'success' : ($case->status === 'rejected' ? 'danger' : ($case->status === 'needs_information' ? 'info' : 'warning')) }}">{{ $statusLabels[$case->status] ?? Str::headline($case->status) }}</span></div>
                @if ($user)
                    <dl class="staff-detail-list staff-verification-detail-list">
                        <div><dt>Full name</dt><dd>{{ $user->name }}</dd></div>
                        <div><dt>Email address</dt><dd>{{ $user->email }}</dd></div>
                        <div><dt>Email verification</dt><dd><span class="staff-status {{ $user->hasVerifiedEmail() ? 'success' : 'warning' }}">{{ $user->hasVerifiedEmail() ? 'Verified' : 'Not verified' }}</span></dd></div>
                        <div><dt>Account role</dt><dd>{{ Str::headline($user->role) }}</dd></div>
                        <div><dt>Mobile number</dt><dd>{{ $user->mobile ?: 'Not provided' }}</dd></div>
                        <div><dt>Barangay</dt><dd>{{ $user->barangay?->name ?? 'Not assigned' }}</dd></div>
                        <div><dt>Address</dt><dd>{{ $user->address ?: 'Not provided' }}</dd></div>
                        <div><dt>Date of birth</dt><dd>{{ $user->birthdate?->format('M d, Y') ?? 'Not provided' }}</dd></div>
                        <div><dt>Account created</dt><dd>{{ $user->created_at?->format('M d, Y · g:i A') }}</dd></div>
                        <div><dt>Last updated</dt><dd>{{ $user->updated_at?->format('M d, Y · g:i A') }}</dd></div>
                    </dl>
                @else
                    <p class="staff-muted">The linked account is no longer available.</p>
                @endif
            </section>

            <section class="staff-panel">
                <div class="staff-panel-heading"><div><h2>Reason for review</h2><p>Context recorded when this case was created.</p></div><span class="staff-priority {{ $case->priority }}">{{ ucfirst($case->priority) }} priority</span></div>
                <dl class="staff-detail-list"><div><dt>Review reason</dt><dd>{{ $reasonLabels[$case->reason] ?? Str::headline($case->reason) }}</dd></div><div><dt>Flagged by</dt><dd>{{ $case->flagger?->name ?? 'System / unavailable' }}</dd></div><div><dt>Case source</dt><dd>{{ Str::headline(str_replace('_', ' ', $case->source)) }}</dd></div><div><dt>Current reviewer</dt><dd>{{ $case->reviewer?->name ?? 'Not yet reviewed' }}</dd></div></dl>
                <div class="staff-verification-context">{{ $case->details }}</div>
            </section>

            <section class="staff-panel">
                <div class="staff-panel-heading"><div><h2>Review history</h2><p>Every case action is retained for accountability.</p></div></div>
                <div class="staff-verification-timeline">
                    @forelse ($case->events as $event)
                        <div class="staff-verification-event"><span class="staff-verification-event-dot"></span><div><strong>{{ Str::headline(str_replace('_', ' ', $event->event_type)) }}</strong><small>{{ $event->actor?->name ?? 'System' }} · {{ $event->created_at?->format('M d, Y · g:i A') }}</small>@if ($event->from_status || $event->to_status)<small>{{ $event->from_status ? Str::headline($event->from_status).' → ' : '' }}{{ $event->to_status ? Str::headline($event->to_status) : '' }}</small>@endif @if ($event->message)<p>{{ $event->message }}</p>@endif</div></div>
                    @empty <p class="staff-muted">No history has been recorded.</p> @endforelse
                </div>
            </section>
        </div>

        <aside class="staff-panel staff-verification-decision-panel">
            <div class="staff-panel-heading"><div><h2>Review decision</h2><p>Document your findings and select an outcome.</p></div></div>
            @if ($isOpen && $user)
                <form method="POST" action="{{ route('account-manager.verification.update', $case) }}" class="staff-review-form">
                    @csrf
                    <label for="decision">Decision</label>
                    <select name="decision" id="decision" required><option value="verified" @selected(old('decision') === 'verified')>Mark as verified</option><option value="needs_information" @selected(old('decision') === 'needs_information')>Request more information</option><option value="rejected" @selected(old('decision') === 'rejected')>Decline verification</option></select>
                    @error('decision')<small class="staff-field-error">{{ $message }}</small>@enderror
                    <div id="finding-wrap"><label for="finding">Review finding</label><select name="finding" id="finding"><option value="no_issue" @selected(old('finding', $case->finding) === 'no_issue')>No violation confirmed</option><option value="violation_confirmed" @selected(old('finding', $case->finding) === 'violation_confirmed')>Violation confirmed</option></select><small class="staff-field-hint">Select “Violation confirmed” only when the review has supporting evidence. This finding is required before a Manager can deduct volunteer points.</small>@error('finding')<small class="staff-field-error">{{ $message }}</small>@enderror</div>
                    <label for="review_notes">Review notes / decision reason</label>
                    <textarea name="review_notes" id="review_notes" rows="5" minlength="10" maxlength="2000" required placeholder="Record what you checked and why you reached this decision.">{{ old('review_notes') }}</textarea>
                    @error('review_notes')<small class="staff-field-error">{{ $message }}</small>@enderror
                    <div id="requested-information-wrap"><label for="requested_information">Information requested from the user</label><textarea name="requested_information" id="requested_information" rows="4" maxlength="1500" placeholder="Clearly explain what the user needs to provide.">{{ old('requested_information', $case->requested_information) }}</textarea>@error('requested_information')<small class="staff-field-error">{{ $message }}</small>@enderror</div>
                    <button type="submit" class="staff-button staff-button-primary staff-verification-submit" onclick="return confirm('Record this verification decision?')"><i class="fa-solid fa-clipboard-check"></i> Save review decision</button>
                </form>
                <script>
                    (() => { const decision = document.getElementById('decision'); const wrap = document.getElementById('requested-information-wrap'); const field = document.getElementById('requested_information'); const findingWrap = document.getElementById('finding-wrap'); const finding = document.getElementById('finding'); const sync = () => { const show = decision.value === 'needs_information'; wrap.hidden = !show; field.required = show; findingWrap.hidden = show; finding.required = !show; }; decision.addEventListener('change', sync); sync(); })();
                </script>
            @else
                <div class="staff-verification-closed"><p><strong>Finding:</strong> {{ $case->finding === 'violation_confirmed' ? 'Violation confirmed' : ($case->finding === 'no_issue' ? 'No violation confirmed' : 'Not recorded') }}</p><i class="fa-solid fa-lock"></i><strong>This case has been closed.</strong><p>The final decision was recorded by {{ $case->reviewer?->name ?? 'an authorized reviewer' }} on {{ $case->reviewed_at?->format('M d, Y · g:i A') ?? 'an earlier date' }}.</p>@if ($case->review_notes)<blockquote>{{ $case->review_notes }}</blockquote>@endif</div>
            @endif
            <div class="staff-verification-policy-note"><i class="fa-solid fa-circle-info"></i><span>These decisions update the review case only. They do not activate, suspend, or change the user's account role or resident access.</span></div>
        </aside>
    </div>
@endsection
