@extends('layouts.barangay')

@section('title', 'Barangay Leader Dashboard')

@section('content')
<div class="pd-page">
    <div class="pd-heading">
        <div>
            <span class="pd-eyebrow"><i class="fa-solid fa-leaf"></i> Barangay operations</span>
            <h1>Barangay Dashboard</h1>
            <p>Your action center for reports, volunteer reviews, and upcoming cleanup work.</p>
        </div>
        <div class="pd-heading-actions">
            <span class="pd-location"><i class="fa-solid fa-location-dot"></i> {{ $barangayName }}</span>
            <a class="pd-primary-btn" href="{{ route('barangay-activities-db') }}">
                <i class="fa-solid fa-plus"></i> Plan cleanup drive
            </a>
        </div>
    </div>

    @if (session('notice'))
        <div class="pd-flash" role="status"><i class="fa-solid fa-circle-check"></i> {{ session('notice') }}</div>
    @endif

    <section class="pd-stats" aria-label="Items requiring attention">
        @foreach ($stats as $stat)
            <article class="pd-stat-card">
                <div class="pd-stat-top">
                    <span class="pd-stat-icon {{ $stat['tone'] }}"><i class="{{ $stat['icon'] }}"></i></span>
                    @if (!empty($stat['href']))
                        <a class="pd-stat-link" href="{{ $stat['href'] }}" aria-label="View {{ $stat['label'] }}"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                    @endif
                </div>
                <div class="pd-stat-value">{{ number_format($stat['value']) }}</div>
                <div class="pd-stat-label">{{ $stat['label'] }}</div>
                <div class="pd-stat-note">{{ $stat['note'] }}</div>
            </article>
        @endforeach
    </section>

    {{-- The cleanup schedule is deliberately promoted to a full-width section for quick access. --}}
    <section class="pd-panel pd-schedule-panel" id="cleanup-schedule">
        <div class="pd-panel-heading">
            <div>
                <span class="pd-section-kicker">Plan and coordinate</span>
                <h2>Upcoming cleanup schedule</h2>
                <p>Scheduled activities in {{ $barangayName }}.</p>
            </div>
            <a class="pd-text-link" href="{{ route('barangay-activities-db') }}">
                Manage activities <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        @if ($upcomingDrives->isNotEmpty())
            <div class="pd-schedule-list">
                @foreach ($upcomingDrives as $drive)
                    @php
                        $start = $drive->start_at;
                        $registered = (int) $drive->registrations_count;
                        $capacity = max(1, (int) $drive->slots);
                        $fill = min(100, (int) round(($registered / $capacity) * 100));
                    @endphp
                    <article class="pd-schedule-item">
                        <div class="pd-date-tile">
                            <span>{{ $start->format('M') }}</span>
                            <strong>{{ $start->format('d') }}</strong>
                            <small>{{ $start->format('D') }}</small>
                        </div>
                        <div class="pd-schedule-main">
                            <div class="pd-schedule-title-row">
                                <h3>{{ $drive->title }}</h3>
                                <span class="pd-status scheduled">Scheduled</span>
                            </div>
                            <p><i class="fa-regular fa-clock"></i> {{ $start->format('M d, Y · g:i A') }}</p>
                            <p><i class="fa-solid fa-location-dot"></i> {{ $drive->location }}</p>
                            <div class="pd-capacity">
                                <div class="pd-capacity-track"><span style="width: {{ $fill }}%"></span></div>
                                <small>{{ $registered }} / {{ $capacity }} volunteers registered</small>
                            </div>
                        </div>
                        <a class="pd-icon-link" href="{{ route('barangay-activities-db') }}" aria-label="Manage {{ $drive->title }}">
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </article>
                @endforeach
            </div>
        @else
            <div class="pd-empty pd-empty-inline">
                <span class="pd-empty-icon"><i class="fa-regular fa-calendar"></i></span>
                <div>
                    <strong>No upcoming cleanup drives</strong>
                    <p>Create a cleanup activity to start organizing volunteers in your barangay.</p>
                </div>
                <a class="pd-secondary-btn" href="{{ route('barangay-activities-db') }}">Create activity</a>
            </div>
        @endif
    </section>

    <section class="pd-main-grid pd-dashboard-work-grid">
        <article class="pd-panel pd-reports-panel">
            <div class="pd-panel-heading">
                <div>
                    <span class="pd-section-kicker">Latest submissions</span>
                    <h2>Recent waste reports</h2>
                    <p>The newest concerns that may need your attention.</p>
                </div>
                <a class="pd-text-link" href="{{ route('barangay-reports') }}">View all <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            @if ($recentReports->isNotEmpty())
                <div class="pd-report-list">
                    @foreach ($recentReports as $report)
                        <div class="pd-report-row">
                            @if ($report['photo'])
                                <img class="pd-report-thumb" src="{{ $report['photo'] }}" alt="" loading="lazy">
                            @else
                                <span class="pd-report-thumb pd-report-placeholder"><i class="fa-regular fa-image"></i></span>
                            @endif
                            <div class="pd-report-copy">
                                <strong>{{ $report['title'] }}</strong>
                                <span>{{ $report['reference'] }} · {{ $report['category'] }}</span>
                                <small><i class="fa-solid fa-location-dot"></i> {{ $report['location'] }}</small>
                            </div>
                            <div class="pd-report-meta">
                                <span class="pd-status {{ $report['status'] }}">{{ $report['status_label'] }}</span>
                                <time datetime="{{ $report['created_at']->toIso8601String() }}">{{ $report['created_at']->format('M d, Y') }}</time>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="pd-empty">
                    <span class="pd-empty-icon"><i class="fa-regular fa-clipboard"></i></span>
                    <strong>No waste reports yet</strong>
                    <p>New resident reports will appear here.</p>
                </div>
            @endif
        </article>

        <article class="pd-panel pd-volunteer-panel">
            <div class="pd-panel-heading">
                <div>
                    <span class="pd-section-kicker">Cleanup coordination</span>
                    <h2>Volunteer turnout</h2>
                    <p>Participation across your upcoming cleanup drives.</p>
                </div>
                <a class="pd-text-link" href="{{ route('barangay-activities-db') }}">Manage drives <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="pd-volunteer-metrics pd-dashboard-participation">
                <div><strong>{{ number_format($upcomingParticipants) }}</strong><span>Unique volunteers registered for upcoming drives</span></div>
            </div>
            <div class="pd-action-note {{ $pendingApplications > 0 ? 'attention' : '' }}">
                <span class="pd-action-icon"><i class="fa-regular fa-id-card"></i></span>
                <div>
                    <strong>{{ number_format($pendingApplications) }} volunteer {{ \Illuminate\Support\Str::plural('application', $pendingApplications) }} awaiting review</strong>
                    <p>Review new volunteer applications from residents.</p>
                </div>
                <a href="{{ route('barangay-volunteers') }}" aria-label="Review volunteer applications"><i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="pd-action-note {{ $evidenceAwaitingReview > 0 ? 'attention' : '' }}">
                <span class="pd-action-icon"><i class="fa-regular fa-images"></i></span>
                <div>
                    <strong>{{ number_format($evidenceAwaitingReview) }} attendance {{ \Illuminate\Support\Str::plural('submission', $evidenceAwaitingReview) }} to review</strong>
                    <p>Verify photo evidence from completed cleanup drives.</p>
                </div>
                <a href="{{ route('barangay-activities-db') }}" aria-label="Review cleanup attendance evidence"><i class="fa-solid fa-arrow-right"></i></a>
            </div>
        </article>
    </section>
</div>
@endsection
