@extends('layouts.staff')

@section('content')
    @php
        $pageTitle = 'Account Verification';
        $pageDescription = 'Review accounts referred for additional checks. Email verification remains the requirement for ordinary resident access.';
        $statusLabels = ['pending' => 'Pending review', 'needs_information' => 'Information requested', 'verified' => 'Review passed', 'rejected' => 'Review declined'];
        $reasonLabels = ['possible_duplicate' => 'Possible duplicate', 'inconsistent_information' => 'Inconsistent information', 'suspicious_activity' => 'Suspicious activity', 'verification_request' => 'Verification request', 'administrator_referral' => 'Administrator referral', 'other' => 'Other concern'];
    @endphp

    @include('staff.partials.page-heading')

    @if (session('success')) <div class="staff-alert staff-alert-success"><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</div> @endif
    @if ($errors->any()) <div class="staff-alert staff-alert-error"><i class="fa-solid fa-triangle-exclamation"></i><span>Please review the highlighted form fields and try again.</span></div> @endif

    <div class="staff-stat-grid staff-verification-stats">
        <div class="staff-stat-card"><span>Awaiting review</span><strong>{{ number_format($counts['pending']) }}</strong><small>Cases requiring a decision</small></div>
        <div class="staff-stat-card"><span>Information requested</span><strong>{{ number_format($counts['needs_information']) }}</strong><small>Waiting for user response</small></div>
        <div class="staff-stat-card"><span>Review passed</span><strong>{{ number_format($counts['verified']) }}</strong><small>Review successfully completed</small></div>
        <div class="staff-stat-card"><span>Review declined</span><strong>{{ number_format($counts['rejected']) }}</strong><small>Unsuccessful review outcomes</small></div>
    </div>

    <section class="staff-verification-guidance">
        <div class="staff-verification-guidance-icon"><i class="fa-solid fa-shield-halved"></i></div>
        <div><strong>Manual review does not suspend resident access</strong><p>Residents can use standard features after verifying their email. A case in this queue is an additional review record; it does not automatically block, suspend, or change the account.</p></div>
    </section>

    <details class="staff-panel staff-create-case" @if ($errors->has('user_id') || $errors->has('reason') || $errors->has('details')) open @endif>
        <summary><span><i class="fa-solid fa-flag"></i> Flag an account for review</span><i class="fa-solid fa-chevron-down"></i></summary>
        <form method="POST" action="{{ route('account-manager.verification.store') }}" class="staff-verification-create-form">
            @csrf
            <div class="staff-verification-form-grid">
                <label>Email-verified resident or volunteer account
                    <select name="user_id" required>
                        <option value="">Select an account</option>
                        @foreach ($eligibleUsers as $eligibleUser)
                            <option value="{{ $eligibleUser->id }}" @selected(old('user_id') == $eligibleUser->id)>{{ $eligibleUser->name }} — {{ $eligibleUser->email }} ({{ ucfirst($eligibleUser->role) }})</option>
                        @endforeach
                    </select>
                    @error('user_id')<small class="staff-field-error">{{ $message }}</small>@enderror
                </label>
                <label>Reason for review
                    <select name="reason" required>
                        <option value="">Choose a reason</option>
                        @foreach ($reasonLabels as $value => $label)<option value="{{ $value }}" @selected(old('reason') === $value)>{{ $label }}</option>@endforeach
                    </select>
                    @error('reason')<small class="staff-field-error">{{ $message }}</small>@enderror
                </label>
                <label>Priority
                    <select name="priority" required>
                        <option value="normal" @selected(old('priority', 'normal') === 'normal')>Normal</option>
                        <option value="high" @selected(old('priority') === 'high')>High</option>
                        <option value="urgent" @selected(old('priority') === 'urgent')>Urgent</option>
                    </select>
                    @error('priority')<small class="staff-field-error">{{ $message }}</small>@enderror
                </label>
                <label class="staff-verification-full">Review details
                    <textarea name="details" rows="3" minlength="10" maxlength="2000" required placeholder="Describe what needs to be checked and why this account was referred.">{{ old('details') }}</textarea>
                    @error('details')<small class="staff-field-error">{{ $message }}</small>@enderror
                </label>
            </div>
            <div class="staff-verification-form-actions"><span class="staff-muted">Only create a case when there is a specific reason for additional review.</span><button class="staff-button staff-button-primary" type="submit"><i class="fa-solid fa-plus"></i> Add to review queue</button></div>
        </form>
    </details>

    <section class="staff-panel staff-table-panel">
        <div class="staff-panel-heading"><div><h2>Verification queue</h2><p>Cases are recorded with their reason, priority, reviewer, and decision history.</p></div><span class="staff-record-count">{{ $cases->total() }} {{ Str::plural('case', $cases->total()) }}</span></div>
        <form method="GET" action="{{ route('account-manager.verification') }}" class="staff-filter-row">
            <label class="staff-search-field"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search name, email, or reason"></label>
            <select name="status" aria-label="Filter by case status">
                <option value="pending" @selected(($filters['status'] ?? 'pending') === 'pending')>Pending review</option>
                <option value="needs_information" @selected(($filters['status'] ?? '') === 'needs_information')>Information requested</option>
                <option value="verified" @selected(($filters['status'] ?? '') === 'verified')>Review passed</option>
                <option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>Review declined</option>
                <option value="all" @selected(($filters['status'] ?? '') === 'all')>All statuses</option>
            </select>
            <select name="priority" aria-label="Filter by priority"><option value="all">All priorities</option><option value="normal" @selected(($filters['priority'] ?? '') === 'normal')>Normal</option><option value="high" @selected(($filters['priority'] ?? '') === 'high')>High</option><option value="urgent" @selected(($filters['priority'] ?? '') === 'urgent')>Urgent</option></select>
            <button type="submit" class="staff-button staff-button-primary">Apply filters</button>
            <a href="{{ route('account-manager.verification') }}" class="staff-button staff-button-light">Clear</a>
        </form>
        <div class="staff-table-wrap"><table class="staff-table"><thead><tr><th>Case</th><th>Account</th><th>Reason</th><th>Priority</th><th>Submitted</th><th>Status</th><th></th></tr></thead><tbody>
            @forelse ($cases as $case)
                <tr>
                    <td><strong>VER-{{ str_pad((string) $case->id, 5, '0', STR_PAD_LEFT) }}</strong></td>
                    <td><strong>{{ $case->user?->name ?? 'Deleted account' }}</strong><small>{{ $case->user?->email }}</small><small>{{ $case->user?->barangay?->name ?? 'Barangay not assigned' }}</small></td>
                    <td>{{ $reasonLabels[$case->reason] ?? Str::headline($case->reason) }}</td>
                    <td><span class="staff-priority {{ $case->priority }}">{{ ucfirst($case->priority) }}</span></td>
                    <td>{{ $case->created_at?->format('M d, Y') }}</td>
                    <td><span class="staff-status {{ $case->status === 'verified' ? 'success' : (in_array($case->status, ['rejected']) ? 'danger' : ($case->status === 'needs_information' ? 'info' : 'warning')) }}">{{ $statusLabels[$case->status] ?? Str::headline($case->status) }}</span></td>
                    <td><a class="staff-row-action" href="{{ route('account-manager.verification.show', $case) }}">Review <i class="fa-solid fa-arrow-right"></i></a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="staff-empty-cell"><div class="staff-verification-empty"><i class="fa-regular fa-folder-open"></i><strong>No verification cases found</strong><span>There are no cases matching these filters. New cases can be created when an account needs additional review.</span></div></td></tr>
            @endforelse
        </tbody></table></div>
        <div class="staff-pagination">{{ $cases->links() }}</div>
    </section>
@endsection
