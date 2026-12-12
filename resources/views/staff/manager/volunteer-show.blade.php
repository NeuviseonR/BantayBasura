@extends('layouts.staff')

@section('content')
    @php
        $points = (int) $volunteer->volunteer_points;
        $tier = \App\Services\VolunteerCertificateService::tierFor($points);
        $confirmedCases = $volunteer->accountVerificationCases->where('finding', 'violation_confirmed');
    @endphp
    <div class="staff-page-heading">
        <div><span class="staff-eyebrow">VOLUNTEER RECORDS & POINTS</span><h1>{{ $volunteer->name }}</h1><p>Account USR-{{ str_pad((string) $volunteer->id, 5, '0', STR_PAD_LEFT) }} · Registered {{ $volunteer->created_at?->format('M d, Y') }}</p></div>
        <a href="{{ route('account-manager.volunteers') }}" class="staff-button staff-button-light"><i class="fa-solid fa-arrow-left"></i> Back to Volunteer Records</a>
    </div>
    @if (session('success'))<div class="staff-alert staff-alert-success"><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="staff-alert staff-alert-error"><i class="fa-solid fa-triangle-exclamation"></i>Please review the highlighted form errors below.</div>@endif

    <div class="staff-volunteer-summary-grid">
        <section class="staff-panel"><span class="staff-panel-kicker">Current points</span><strong class="staff-volunteer-big-number">{{ number_format($points) }}</strong><span class="staff-volunteer-tier">{{ $tier }}</span></section>
        <section class="staff-panel"><span class="staff-panel-kicker">Verified cleanup drives</span><strong class="staff-volunteer-big-number">{{ $volunteer->cleanupRegistrations->where('attendance_status', 'verified')->count() }}</strong><span class="staff-muted">Confirmed participation records</span></section>
        <section class="staff-panel"><span class="staff-panel-kicker">Point transactions</span><strong class="staff-volunteer-big-number">{{ $volunteer->pointTransactions->count() }}</strong><span class="staff-muted">Earned, deducted, and corrected points</span></section>
    </div>

    <div class="staff-volunteer-detail-grid">
        <div class="staff-volunteer-main-column">
            <section class="staff-panel">
                <div class="staff-panel-heading"><div><h2>Volunteer information</h2><p>Registered account and contact details</p></div></div>
                <dl class="staff-detail-list staff-volunteer-details"><div><dt>Full name</dt><dd>{{ $volunteer->name }}</dd></div><div><dt>Email address</dt><dd>{{ $volunteer->email }}</dd></div><div><dt>Mobile number</dt><dd>{{ $volunteer->mobile ?: 'Not provided' }}</dd></div><div><dt>Barangay</dt><dd>{{ $volunteer->barangay?->name ?? 'Not assigned' }}</dd></div><div><dt>Address</dt><dd>{{ $volunteer->address ?: 'Not provided' }}</dd></div><div><dt>Account role</dt><dd>Volunteer</dd></div><div><dt>Email verification</dt><dd>{{ $volunteer->hasVerifiedEmail() ? 'Verified' : 'Not verified' }}</dd></div><div><dt>Registered</dt><dd>{{ $volunteer->created_at?->format('M d, Y · g:i A') }}</dd></div></dl>
            </section>

            <section class="staff-panel">
                <div class="staff-panel-heading"><div><h2>Cleanup drive participation</h2><p>Attendance verification and submitted evidence for each registration</p></div></div>
                @forelse ($volunteer->cleanupRegistrations->sortByDesc('created_at') as $registration)
                    <article class="staff-volunteer-drive-record">
                        <div class="staff-volunteer-drive-head"><div><strong>{{ $registration->drive?->title ?? 'Cleanup drive unavailable' }}</strong><small>{{ $registration->drive?->start_at?->format('M d, Y · g:i A') ?? 'Date unavailable' }} · {{ $registration->drive?->location ?? 'Location unavailable' }}</small></div><span class="staff-status {{ $registration->attendance_status === 'verified' ? 'success' : (in_array($registration->attendance_status, ['no_show','cancelled']) ? 'danger' : 'warning') }}">{{ \Illuminate\Support\Str::headline($registration->attendance_status) }}</span></div>
                        <div class="staff-volunteer-drive-meta"><span>Method: <strong>{{ $registration->verification_method ? ucfirst($registration->verification_method) : 'Not verified' }}</strong></span><span>Verified: <strong>{{ $registration->verified_at?->format('M d, Y · g:i A') ?? '—' }}</strong></span><span>Points earned: <strong>+{{ $registration->points_awarded }}</strong></span><span>Points deducted: <strong>{{ $registration->points_deducted }}</strong></span></div>
                        @if ($registration->evidence->isNotEmpty())
                            <div class="staff-volunteer-evidence"><strong>Submitted attendance photos</strong><div class="staff-volunteer-photo-grid">@foreach ($registration->evidence as $evidence)<a href="{{ route('account-manager.volunteers.evidence.photo', $evidence) }}" target="_blank" rel="noopener"><img src="{{ route('account-manager.volunteers.evidence.photo', $evidence) }}" alt="Attendance evidence submitted {{ $evidence->uploaded_at?->format('M d, Y') }}"><span>{{ $evidence->review_status === 'approved' ? 'Approved' : \Illuminate\Support\Str::headline($evidence->review_status ?? 'Pending') }} · Uploaded {{ $evidence->uploaded_at?->format('M d, Y · g:i A') }}@if($evidence->reviewed_at) · Reviewed {{ $evidence->reviewed_at->format('M d, Y') }} by {{ $evidence->reviewer?->name ?? 'Barangay Leader' }}@endif</span>@if($evidence->review_notes)<small class="staff-table-subtext">{{ $evidence->review_notes }}</small>@endif</a>@endforeach</div></div>
                        @endif
                    </article>
                @empty <p class="staff-muted">No cleanup drive participation records are available.</p>@endforelse
            </section>

            <section class="staff-panel">
                <div class="staff-panel-heading"><div><h2>Attendance code verification</h2><p>Submitted codes are never displayed or stored in this history; only the match result is retained.</p></div></div>
                <div class="staff-table-wrap"><table class="staff-table"><thead><tr><th>Cleanup drive</th><th>Submitted</th><th>Result</th></tr></thead><tbody>
                    @forelse ($attempts as $attempt)<tr><td>{{ $attempt->drive_title }}</td><td>{{ \Illuminate\Support\Carbon::parse($attempt->attempted_at)->format('M d, Y · g:i A') }}</td><td><span class="staff-status {{ $attempt->matched ? 'success' : 'danger' }}">{{ $attempt->matched ? 'Matched' : 'Did not match' }}</span></td></tr>@empty<tr><td colspan="3" class="staff-table-empty">No attendance code submissions have been recorded.</td></tr>@endforelse
                </tbody></table></div>
                @if ($codeEvents->isNotEmpty())<div class="staff-volunteer-code-events"><strong>Attendance code changes recorded by Barangay Leaders</strong>@foreach ($codeEvents as $event)<p>{{ $event->drive_title }} · {{ \Illuminate\Support\Carbon::parse($event->changed_at)->format('M d, Y · g:i A') }}</p>@endforeach</div>@endif
            </section>

            <section class="staff-panel">
                <div class="staff-panel-heading"><div><h2>Volunteer violations</h2><p>Recorded attendance violations and confirmed Manager findings</p></div></div>
                @forelse ($violations as $violation)<article class="staff-volunteer-violation"><div><strong>{{ \Illuminate\Support\Str::headline($violation->type) }}</strong><small>{{ $violation->recorded_at?->format('M d, Y · g:i A') }} · {{ $violation->creator?->name ?? 'System recorded' }}</small></div><span class="staff-status warning">-{{ $violation->points_deducted }} points</span><p>{{ $violation->description }}</p>@if ($violation->verificationCase)<small>Account Verification case VER-{{ str_pad((string) $violation->verificationCase->id, 5, '0', STR_PAD_LEFT) }}</small>@endif</article>@empty<p class="staff-muted">No volunteer violations have been recorded.</p>@endforelse
            </section>

            <section class="staff-panel">
                <div class="staff-panel-heading"><div><h2>Point transaction history</h2><p>Original transactions are preserved. Manager adjustments are added as new records.</p></div></div>
                <div class="staff-table-wrap"><table class="staff-table"><thead><tr><th>Date</th><th>Transaction</th><th>Reason / cleanup drive</th><th>Change</th><th>Balance after</th><th>Recorded by</th></tr></thead><tbody>
                    @forelse ($volunteer->pointTransactions->sortByDesc('created_at') as $transaction)<tr><td>{{ $transaction->created_at?->format('M d, Y') }}</td><td>{{ \Illuminate\Support\Str::headline($transaction->type) }}</td><td>{{ $transaction->adjustment_reason ?: ($transaction->registration?->drive?->title ?? $transaction->description) }}</td><td class="{{ $transaction->points < 0 ? 'staff-points-negative' : 'staff-points-positive' }}">{{ $transaction->points > 0 ? '+' : '' }}{{ $transaction->points }}</td><td>{{ $transaction->balance_after }}</td><td>{{ $transaction->creator?->name ?? ($transaction->type === 'earned' ? 'Attendance verification' : 'System') }}</td></tr>@empty<tr><td colspan="6" class="staff-table-empty">No point transactions are recorded.</td></tr>@endforelse
                </tbody></table></div>
            </section>

            <section class="staff-panel">
                <div class="staff-panel-heading"><div><h2>Volunteer tier certificates</h2><p>Certificates are issued once when the volunteer first records points in a tier.</p></div></div>
                @error('certificate')<div class="staff-alert staff-alert-error">{{ $message }}</div>@enderror
                @forelse ($volunteer->certificates as $certificate)<div class="staff-volunteer-certificate-row"><div><strong>{{ $certificate->tier }}</strong><small>Awarded {{ $certificate->awarded_at?->format('M d, Y') }} · {{ $certificate->points_at_award }} points</small><small>Email: {{ $certificate->email_sent_at?->format('M d, Y · g:i A') ?? 'Not sent / needs retry' }}</small></div><div class="staff-volunteer-certificate-actions"><a class="staff-button staff-button-light" href="{{ route('account-manager.volunteers.certificates.download', [$volunteer, $certificate]) }}"><i class="fa-solid fa-download"></i> Download</a><form method="POST" action="{{ route('account-manager.volunteers.certificates.resend', [$volunteer, $certificate]) }}">@csrf<button class="staff-button staff-button-light" type="submit"><i class="fa-solid fa-envelope"></i> Email again</button></form></div></div>@empty<p class="staff-muted">No tier certificates have been issued yet. The New Volunteer certificate is created after the first points are earned; higher-tier certificates are created at 30, 60, and 100 points.</p>@endforelse
            </section>
        </div>

        <aside class="staff-volunteer-side-column">
            <section class="staff-panel">
                <div class="staff-panel-heading"><div><h2>Account Verification</h2><p>Flag concerns for review. Suspicion alone does not change points or account access.</p></div></div>
                @forelse ($volunteer->accountVerificationCases->sortByDesc('created_at') as $case)<div class="staff-volunteer-case"><a href="{{ route('account-manager.verification.show', $case) }}">VER-{{ str_pad((string) $case->id, 5, '0', STR_PAD_LEFT) }}</a><span class="staff-status {{ in_array($case->status, ['pending','needs_information']) ? 'warning' : 'success' }}">{{ \Illuminate\Support\Str::headline($case->status) }}</span><small>{{ \Illuminate\Support\Str::headline(str_replace('_',' ',$case->reason)) }} · {{ $case->created_at?->format('M d, Y') }}</small><small>Finding: {{ $case->finding === 'violation_confirmed' ? 'Violation confirmed' : ($case->finding === 'no_issue' ? 'No violation confirmed' : 'Not recorded') }}</small></div>@empty<p class="staff-muted">No Account Verification cases.</p>@endforelse
                <hr class="staff-volunteer-divider">
                <h3>Flag account for review</h3>
                <form method="POST" action="{{ route('account-manager.volunteers.flag', $volunteer) }}" class="staff-volunteer-form">@csrf
                    <label>Reason<select name="reason" required><option value="suspicious_activity">Suspicious activity</option><option value="inconsistent_information">Inconsistent information</option><option value="possible_duplicate">Possible duplicate</option><option value="other">Other concern</option></select></label>
                    <label>Priority<select name="priority" required><option value="normal">Normal</option><option value="high">High</option><option value="urgent">Urgent</option></select></label>
                    <label>Details<textarea name="details" rows="4" minlength="10" maxlength="2000" required placeholder="Describe the concern and any supporting information."></textarea>@error('details')<small class="staff-field-error">{{ $message }}</small>@enderror</label>
                    <button class="staff-button staff-button-primary" type="submit"><i class="fa-solid fa-flag"></i> Send to Account Verification</button>
                </form>
            </section>
            <section class="staff-panel">
                <div class="staff-panel-heading"><div><h2>Point adjustment</h2><p>Record a documented correction or confirmed deduction.</p></div></div>
                <form method="POST" action="{{ route('account-manager.volunteers.points', $volunteer) }}" class="staff-volunteer-form">@csrf
                    <label>Point change<input type="number" name="points" min="-100" max="100" step="1" required placeholder="Example: 10 or -10">@error('points')<small class="staff-field-error">{{ $message }}</small>@enderror</label>
                    <label>Reason<textarea name="adjustment_reason" rows="4" minlength="10" maxlength="1500" required placeholder="Explain the correction or confirmed violation."></textarea>@error('adjustment_reason')<small class="staff-field-error">{{ $message }}</small>@enderror</label>
                    <label>Confirmed Account Verification finding<select name="account_verification_case_id"><option value="">Not applicable (positive correction only)</option>@foreach ($confirmedCases as $case)<option value="{{ $case->id }}">VER-{{ str_pad((string) $case->id, 5, '0', STR_PAD_LEFT) }} · {{ $case->created_at?->format('M d, Y') }}</option>@endforeach</select>@error('account_verification_case_id')<small class="staff-field-error">{{ $message }}</small>@enderror</label>
                    <p class="staff-field-hint">A negative point change is accepted only when linked to an Account Verification case with a confirmed violation finding. The balance cannot go below zero.</p>
                    <button class="staff-button staff-button-primary" type="submit" onclick="return confirm('Save this point adjustment? A permanent transaction record will be created.')"><i class="fa-solid fa-scale-balanced"></i> Save point adjustment</button>
                </form>
            </section>
        </aside>
    </div>
@endsection
