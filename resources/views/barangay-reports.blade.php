@extends('layouts.barangay')

@section('title', 'Waste Reports')

@section('content')
@php
    $statusColors = ['pending' => 'pending', 'verified' => 'verified', 'in_progress' => 'progress', 'needs_information' => 'needs-info', 'resolved' => 'resolved', 'rejected' => 'rejected', 'withdrawn' => 'withdrawn'];
    $nextStatuses = [
        'pending' => ['verified', 'in_progress', 'needs_information', 'resolved', 'rejected'],
        'verified' => ['in_progress', 'needs_information', 'resolved', 'rejected'],
        'in_progress' => ['needs_information', 'resolved', 'rejected'],
        'needs_information' => ['verified', 'in_progress', 'rejected'],
        'resolved' => ['in_progress'],
        'rejected' => ['pending'],
        'withdrawn' => ['pending'],
    ];
@endphp
<div class="report-workflow-page">
    <div class="report-page-heading">
        <div>
            <p class="report-eyebrow">COMMUNITY ISSUE MANAGEMENT</p>
            <h1>Waste Reports</h1>
            <p>Review resident submissions for <strong>{{ $barangayName }}</strong>, keep residents informed, and record what your team does.</p>
        </div>
        <a class="report-export-btn" href="{{ route('barangay-reports.export', request()->query()) }}"><i class="fa-solid fa-download"></i> Export CSV</a>
    </div>

    @if (session('success'))
        <div class="report-flash success" role="status"><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="report-flash error" role="alert"><i class="fa-solid fa-triangle-exclamation"></i><div><strong>We couldn't save that update.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
    @endif

    <section class="report-kpis" aria-label="Report status summary">
        <a href="{{ route('barangay-reports') }}" class="report-kpi {{ !request('status') ? 'is-selected' : '' }}"><span>All reports</span><strong>{{ (int) $counts->total }}</strong><small>All submissions</small></a>
        <a href="{{ route('barangay-reports', ['status' => 'pending']) }}" class="report-kpi {{ request('status') === 'pending' ? 'is-selected' : '' }}"><span>Pending review</span><strong>{{ (int) $counts->pending }}</strong><small>Awaiting first review</small></a>
        <a href="{{ route('barangay-reports', ['status' => 'in_progress']) }}" class="report-kpi {{ request('status') === 'in_progress' ? 'is-selected' : '' }}"><span>In progress</span><strong>{{ (int) $counts->active }}</strong><small>Verified or being handled</small></a>
        <a href="{{ route('barangay-reports', ['status' => 'needs_information']) }}" class="report-kpi {{ request('status') === 'needs_information' ? 'is-selected' : '' }}"><span>Needs information</span><strong>{{ (int) $counts->needs_information }}</strong><small>Waiting for resident</small></a>
        <a href="{{ route('barangay-reports', ['status' => 'resolved']) }}" class="report-kpi {{ request('status') === 'resolved' ? 'is-selected' : '' }}"><span>Resolved</span><strong>{{ (int) $counts->resolved }}</strong><small>Marked complete</small></a>
    </section>

    <form method="GET" action="{{ route('barangay-reports') }}" class="report-filter-panel">
        <label class="report-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search title, description, reporter, or BB reference"></label>
        <label><span>Status</span><select name="status"><option value="">All statuses</option>@foreach ($statuses as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label><span>Category</span><select name="category"><option value="">All categories</option>@foreach ($categories as $value => $label)<option value="{{ $value }}" @selected(($filters['category'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label><span>From</span><input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></label>
        <label><span>To</span><input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></label>
        <div class="report-filter-actions"><button type="submit" class="report-filter-submit">Apply filters</button><a href="{{ route('barangay-reports') }}">Clear</a></div>
    </form>

    <div class="report-list-heading"><div><h2>Report queue</h2><p>Open a report to review its evidence, location, timeline, and available actions.</p></div><span>{{ $reports->total() }} {{ \Illuminate\Support\Str::plural('report', $reports->total()) }}</span></div>

    <div class="report-review-list">
        @forelse ($reports as $report)
            @php
                $status = $report->status;
                $next = array_merge([$status], $nextStatuses[$status] ?? []);
                $reporter = $report->user?->name ?? trim(($report->user?->first_name ?? '') . ' ' . ($report->user?->last_name ?? ''));
            @endphp
            <details class="report-review-card" id="report-{{ $report->id }}">
                <summary>
                    <span class="report-summary-icon"><i class="fa-regular fa-file-lines"></i></span>
                    <span class="report-summary-main"><strong>{{ $report->title }}</strong><small>{{ $report->reference }} · {{ $categories[$report->category] ?? ucfirst(str_replace('_', ' ', $report->category)) }} · {{ $reporter ?: 'Resident' }}</small></span>
                    <span class="report-summary-date">{{ $report->created_at?->format('M d, Y') }}</span>
                    <span class="report-status-badge {{ $statusColors[$status] ?? 'pending' }}">{{ $statuses[$status] ?? ucfirst(str_replace('_', ' ', $status)) }}</span>
                    <i class="fa-solid fa-chevron-down report-summary-chevron"></i>
                </summary>
                <div class="report-review-body">
                    <div class="report-evidence-column">
                        @if ($report->photo_path)
                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($report->photo_path) }}" target="_blank" rel="noopener"><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($report->photo_path) }}" alt="Evidence for {{ $report->title }}" loading="lazy"></a>
                        @else
                            <div class="report-no-photo"><i class="fa-regular fa-image"></i>No photo attached</div>
                        @endif
                        <a class="report-map-link" href="https://www.google.com/maps?q={{ $report->latitude }},{{ $report->longitude }}" target="_blank" rel="noopener"><i class="fa-solid fa-location-dot"></i> Open report location</a>
                    </div>
                    <div class="report-review-details">
                        <div class="report-detail-grid">
                            <div><span>Reporter</span><strong>{{ $reporter ?: 'Resident' }}</strong><small>{{ $report->user?->mobile ?: $report->user?->email }}</small></div>
                            <div><span>Submitted</span><strong>{{ $report->created_at?->format('F d, Y') }}</strong><small>{{ $report->created_at?->format('g:i A') }}</small></div>
                            <div><span>Location</span><strong>{{ $report->location_name ?: 'GPS coordinates provided' }}</strong><small>{{ number_format((float) $report->latitude, 6) }}, {{ number_format((float) $report->longitude, 6) }}</small></div>
                            <div><span>Reference</span><strong>{{ $report->reference }}</strong><small>{{ $categories[$report->category] ?? $report->category }}</small></div>
                        </div>
                        <div class="report-description-block"><h3>Resident description</h3><p>{{ $report->description }}</p></div>
                    </div>
                </div>

                <div class="report-management-grid">
                    <section class="report-timeline-panel">
                        <h3><i class="fa-solid fa-clock-rotate-left"></i> Report activity</h3>
                        @if ($report->updates->isNotEmpty())
                            <ol class="report-timeline">
                                @foreach ($report->updates as $update)
                                    <li class="{{ $update->visibility === 'internal' ? 'is-internal' : '' }}">
                                        <span class="timeline-dot"></span>
                                        <div><strong>{{ $update->event_type === 'comment' ? 'Additional note' : ($update->to_status ? ($statuses[$update->to_status] ?? ucfirst(str_replace('_', ' ', $update->to_status))) : 'Report submitted') }}</strong>
                                            <small>{{ $update->user?->name ?? 'System' }} · {{ $update->created_at?->format('M d, Y · g:i A') }} @if($update->visibility === 'internal') · Internal only @endif</small>
                                            @if ($update->message)<p>{{ $update->message }}</p>@endif
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        @else
                            <p class="report-empty-note">No recorded updates yet. The current status is {{ $statuses[$status] ?? $status }}.</p>
                        @endif
                    </section>
                    <form method="POST" action="{{ route('barangay-reports.status', $report) }}" class="report-status-form">
                        @csrf @method('PUT')
                        <h3><i class="fa-solid fa-sliders"></i> Update report</h3>
                        <label><span>New status</span><select name="status" required>@foreach ($next as $value)<option value="{{ $value }}" @selected($value === $status)>{{ $statuses[$value] ?? $value }}</option>@endforeach</select></label>
                        <label><span>Update note</span><textarea name="message" rows="3" maxlength="1500" placeholder="Explain the action taken, information needed, or reason for rejection..."></textarea></label>
                        <label><span>Who can see this note?</span><select name="visibility"><option value="resident">Resident can see this note</option><option value="internal">Barangay team only</option></select></label>
                        <p class="report-form-hint">A note is required when asking for more information, rejecting, or resolving a report. Status changes are saved to the activity timeline.</p>
                        <button type="submit"><i class="fa-solid fa-floppy-disk"></i> Save report update</button>
                    </form>
                </div>
            </details>
        @empty
            <div class="report-empty-state"><i class="fa-regular fa-clipboard"></i><h3>No reports found</h3><p>Try changing your filters, or check again when residents submit new reports.</p></div>
        @endforelse
    </div>
    <div class="report-pagination">{{ $reports->links() }}</div>
</div>
@endsection
