<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Bantay Basura - My Reports</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/user-dash.css', 'resources/css/user-my-reports.css', 'resources/css/report-workflow.css', 'resources/css/custom.css'])
    @vite(['resources/css/design-system.css'])
</head>
<body>
@include('partials.sidebar')
<div class="main-wrapper">
    <header class="top-header">
        <div class="user-greeting"><div class="avatar-initials">{{ auth()->user()->initials }}</div><div class="greeting-text"><h2>Hello, {{ auth()->user()->name }}!</h2></div></div>
        <div class="top-actions"><div class="profile-pill"><div class="avatar-initials">{{ auth()->user()->initials }}</div><div class="profile-info"><div class="name">{{ auth()->user()->name }}</div><div class="role">{{ ucfirst(auth()->user()->role) }}</div></div><i class="fa-solid fa-chevron-down dropdown-icon"></i></div></div>
    </header>
    <main class="dashboard-content report-workflow-page resident-reports-page">
        <div class="report-page-heading"><div><p class="report-eyebrow">YOUR COMMUNITY CONTRIBUTION</p><h1>My Reports</h1><p>Track each concern, read updates from your barangay team, and add information when needed.</p></div><a href="{{ route('user-report') }}" class="report-export-btn"><i class="fa-solid fa-plus"></i> New report</a></div>
        @if (session('success'))<div class="report-flash success" role="status"><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="report-flash error" role="alert"><i class="fa-solid fa-triangle-exclamation"></i><div><strong>Please check the following:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif

        <section class="report-kpis resident-report-kpis" aria-label="Your report summary">
            <div class="report-kpi"><span>Total submitted</span><strong>{{ $totalReports }}</strong><small>All your reports</small></div>
            <div class="report-kpi"><span>Active reports</span><strong>{{ $activeReports }}</strong><small>Being reviewed or handled</small></div>
            <div class="report-kpi"><span>Resolved</span><strong>{{ $resolvedReports }}</strong><small>Marked complete</small></div>
            <div class="report-kpi"><span>Not accepted</span><strong>{{ $rejectedReports }}</strong><small>Read the team's explanation</small></div>
        </section>

        <form method="GET" action="{{ route('user-my-reports') }}" class="report-filter-panel resident-report-filter">
            <label class="report-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search your reports or reference number"></label>
            <label><span>Status</span><select name="status"><option value="">All statuses</option>@foreach ($statuses as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
            <div class="report-filter-actions"><button type="submit" class="report-filter-submit">Apply</button><a href="{{ route('user-my-reports') }}">Clear</a></div>
        </form>

        <div class="report-list-heading"><div><h2>Your submitted reports</h2><p>Open a report to see its evidence and the full update history.</p></div><span>{{ $reports->total() }} {{ \Illuminate\Support\Str::plural('report', $reports->total()) }}</span></div>
        <div class="report-review-list resident-report-list">
            @forelse ($reports as $report)
                @php
                    $status = $report->status;
                    $colors = ['pending'=>'pending','verified'=>'verified','in_progress'=>'progress','needs_information'=>'needs-info','resolved'=>'resolved','rejected'=>'rejected','withdrawn'=>'withdrawn'];
                    $statusNotes = [
                        'pending' => 'Your report is submitted and waiting for the barangay team to review it.',
                        'verified' => 'The barangay team has verified your report.',
                        'in_progress' => 'The barangay team is currently working on this concern.',
                        'needs_information' => 'The barangay team needs more details from you. You can reply below.',
                        'resolved' => 'The barangay team has marked this concern as resolved.',
                        'rejected' => 'The barangay team did not accept this report. Review the explanation in the activity history.',
                        'withdrawn' => 'You withdrew this report. The team will no longer process it.',
                    ];
                @endphp
                <details class="report-review-card resident-report-card">
                    <summary>
                        <span class="report-summary-icon"><i class="fa-solid fa-recycle"></i></span>
                        <span class="report-summary-main"><strong>{{ $report->title }}</strong><small>{{ $report->reference }} · {{ $categories[$report->category] ?? ucfirst(str_replace('_',' ',$report->category)) }}</small></span>
                        <span class="report-summary-date">{{ $report->created_at?->format('M d, Y') }}</span>
                        <span class="report-status-badge {{ $colors[$status] ?? 'pending' }}">{{ $statuses[$status] ?? ucfirst(str_replace('_',' ',$status)) }}</span>
                        <i class="fa-solid fa-chevron-down report-summary-chevron"></i>
                    </summary>
                    <div class="resident-report-body">
                        <div class="resident-report-evidence">
                            @if ($report->photo_path)<a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($report->photo_path) }}" target="_blank" rel="noopener"><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($report->photo_path) }}" alt="Photo evidence for {{ $report->title }}" loading="lazy"></a>@endif
                            <div><span class="report-detail-label">Location</span><strong>{{ $report->location_name ?: 'GPS location saved' }}</strong><small>{{ number_format((float)$report->latitude, 6) }}, {{ number_format((float)$report->longitude, 6) }}</small><a class="report-map-link" href="https://www.google.com/maps?q={{ $report->latitude }},{{ $report->longitude }}" target="_blank" rel="noopener"><i class="fa-solid fa-location-dot"></i> Open map</a></div>
                        </div>
                        <div class="resident-report-info"><div class="report-current-note {{ $colors[$status] ?? 'pending' }}"><i class="fa-solid fa-circle-info"></i><span>{{ $statusNotes[$status] ?? 'Your report status is shown above.' }}</span></div>
                            <div class="report-description-block"><h3>Your description</h3><p>{{ $report->description }}</p></div>
                            <div class="report-submitted-meta"><span><strong>Submitted:</strong> {{ $report->created_at?->format('F d, Y · g:i A') }}</span><span><strong>Reference:</strong> {{ $report->reference }}</span></div>
                        </div>
                    </div>
                    <div class="report-management-grid resident-report-management">
                        <section class="report-timeline-panel"><h3><i class="fa-solid fa-clock-rotate-left"></i> Updates from your barangay</h3>
                            @if ($report->updates->isNotEmpty())
                                <ol class="report-timeline">@foreach ($report->updates as $update)<li><span class="timeline-dot"></span><div><strong>{{ $update->event_type === 'comment' ? 'Additional information' : ($update->to_status ? ($statuses[$update->to_status] ?? ucfirst(str_replace('_',' ',$update->to_status))) : 'Report update') }}</strong><small>{{ $update->user?->name ?? 'System' }} · {{ $update->created_at?->format('M d, Y · g:i A') }}</small>@if($update->message)<p>{{ $update->message }}</p>@endif</div></li>@endforeach</ol>
                            @else<p class="report-empty-note">Your report is recorded. Updates will appear here as the barangay team reviews it.</p>@endif
                        </section>
                        <div class="resident-report-actions">
                            @if ($status !== 'withdrawn')
                                <form method="POST" action="{{ route('user-my-reports.update', $report) }}" class="resident-followup-form">@csrf<h3><i class="fa-regular fa-comment-dots"></i> Add information</h3><p>Share a clarification or additional detail with your barangay team.</p><textarea name="message" rows="3" maxlength="1500" required placeholder="Write an update about this report..."></textarea><button type="submit">Send information</button></form>
                            @endif
                            @if (in_array($status, ['pending','needs_information'], true))
                                <form method="POST" action="{{ route('user-my-reports.withdraw', $report) }}" class="resident-withdraw-form" onsubmit="return confirm('Withdraw this report? The barangay team will stop processing it.');">@csrf<button type="submit"><i class="fa-solid fa-ban"></i> Withdraw report</button><small>Available only before the team starts handling the report.</small></form>
                            @endif
                        </div>
                    </div>
                </details>
            @empty
                <div class="report-empty-state"><i class="fa-regular fa-clipboard"></i><h3>No reports found</h3><p>{{ request()->filled('q') || request()->filled('status') ? 'Try changing your filters.' : 'Reports you submit will appear here so you can follow their progress.' }}</p><a href="{{ route('user-report') }}" class="report-filter-submit">Submit a report</a></div>
            @endforelse
        </div>
        <div class="report-pagination">{{ $reports->links() }}</div>
    </main>
</div>
<script>
    const menuToggle = document.getElementById('menuToggle');
    const navList = document.getElementById('navList');
    if (menuToggle && navList) menuToggle.addEventListener('click', () => { navList.classList.toggle('active'); menuToggle.setAttribute('aria-expanded', navList.classList.contains('active') ? 'true' : 'false'); });
</script>
</body>
</html>
