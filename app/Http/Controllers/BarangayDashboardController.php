<?php

namespace App\Http\Controllers;

use App\Models\CleanupDrive;
use App\Models\CleanupDriveRegistration;
use App\Models\VolunteerApplication;
use App\Models\WasteReport;
use Illuminate\Support\Facades\Auth;

class BarangayDashboardController extends Controller
{
    public function index()
    {
        $leader = Auth::user();

        abort_unless(
            in_array($leader->role, ['leader', 'barangay_leader', 'official', 'admin'], true),
            403,
            'Barangay Leader access required.'
        );

        abort_unless(
            $leader->barangay_id,
            403,
            'Assign this account to a barangay before opening the Barangay Leader dashboard.'
        );

        $barangayId = $leader->barangay_id;
        $now = now();
        $next30Days = $now->copy()->addDays(30);

        // Every query on this page is restricted to the signed-in leader's barangay.
        $reportsQuery = WasteReport::query()->where('barangay_id', $barangayId);

        $pendingReports = (clone $reportsQuery)->where('status', 'pending')->count();
        $inProgressReports = (clone $reportsQuery)->whereIn('status', ['verified', 'in_progress'])->count();

        $upcomingDrivesQuery = CleanupDrive::query()
            ->where('barangay_id', $barangayId)
            ->where('status', '!=', 'cancelled')
            ->where('start_at', '>=', $now);

        $upcomingDrives = (clone $upcomingDrivesQuery)
            ->withCount([
                'registrations' => fn ($query) => $query->whereNotIn('attendance_status', ['cancelled']),
            ])
            ->orderBy('start_at')
            ->limit(5)
            ->get();

        $upcomingDrivesNext30Days = (clone $upcomingDrivesQuery)
            ->where('start_at', '<=', $next30Days)
            ->count();

        $pendingApplications = VolunteerApplication::query()
            ->where('status', 'pending')
            ->whereHas('user', fn ($query) => $query->where('barangay_id', $barangayId))
            ->count();

        $upcomingParticipants = CleanupDriveRegistration::query()
            ->whereNotIn('attendance_status', ['cancelled'])
            ->whereHas('drive', fn ($query) => $query
                ->where('barangay_id', $barangayId)
                ->where('status', '!=', 'cancelled')
                ->where('start_at', '>=', $now))
            ->distinct()
            ->count('volunteer_id');

        $evidenceAwaitingReview = CleanupDriveRegistration::query()
            ->whereNull('verified_at')
            ->whereNotIn('attendance_status', ['cancelled'])
            ->whereHas('evidence')
            ->whereHas('drive', fn ($query) => $query
                ->where('barangay_id', $barangayId)
                ->where('end_at', '<=', $now)
                ->where('status', '!=', 'cancelled'))
            ->count();

        $stats = [
            [
                'label' => 'Reports to Review',
                'value' => $pendingReports,
                'icon' => 'fa-regular fa-hourglass-half',
                'tone' => 'amber',
                'note' => 'Awaiting initial action',
                'href' => route('barangay-reports'),
            ],
            [
                'label' => 'In Progress',
                'value' => $inProgressReports,
                'icon' => 'fa-solid fa-arrows-rotate',
                'tone' => 'blue',
                'note' => 'Verified reports being addressed',
                'href' => route('barangay-reports'),
            ],
            [
                'label' => 'Volunteer Applications',
                'value' => $pendingApplications,
                'icon' => 'fa-regular fa-id-card',
                'tone' => 'amber',
                'note' => 'Waiting for your review',
                'href' => route('barangay-volunteers'),
            ],
            [
                'label' => 'Evidence to Review',
                'value' => $evidenceAwaitingReview,
                'icon' => 'fa-regular fa-images',
                'tone' => 'orange',
                'note' => 'Attendance submissions to verify',
                'href' => route('barangay-activities-db'),
            ],
            [
                'label' => 'Upcoming Cleanups',
                'value' => $upcomingDrivesNext30Days,
                'icon' => 'fa-solid fa-broom',
                'tone' => 'blue',
                'note' => 'Scheduled within the next 30 days',
                'href' => route('barangay-activities-db'),
            ],
        ];

        $categoryLabels = [
            'illegal_dumping' => 'Illegal dumping',
            'overflowing_bin' => 'Overflowing bin',
            'broken_bin' => 'Broken trash bin',
            'plastic_waste' => 'Plastic waste',
            'hazardous_waste' => 'Hazardous waste',
            'missed_collection' => 'Missed collection',
            'other' => 'Other',
        ];

        $recentReports = (clone $reportsQuery)
            ->with('user:id,name')
            ->latest()
            ->limit(7)
            ->get()
            ->map(fn (WasteReport $report) => [
                'id' => $report->id,
                'reference' => $report->reference,
                'title' => $report->title,
                'category' => $categoryLabels[$report->category] ?? ucfirst(str_replace('_', ' ', $report->category)),
                'status' => $report->status,
                'status_label' => match ($report->status) {
                    'verified' => 'Verified',
                    'in_progress' => 'In Progress',
                    'needs_information' => 'Needs Information',
                    'resolved' => 'Resolved',
                    'rejected' => 'Rejected',
                    'withdrawn' => 'Withdrawn',
                    default => 'Pending',
                },
                'reporter' => $report->user?->name ?? 'Resident account',
                'location' => $report->location_name ?: 'GPS location recorded',
                'photo' => $report->photo_path ? asset('storage/' . $report->photo_path) : null,
                'created_at' => $report->created_at,
            ]);

        $leaderData = [
            'name' => $leader->name,
            'initials' => $leader->initials,
            'barangay' => $leader->barangay?->name ?? 'Assigned barangay',
        ];

        return view('barangay-dash', [
            'leader' => $leaderData,
            'barangayName' => $leaderData['barangay'],
            'stats' => $stats,
            'recentReports' => $recentReports,
            'upcomingDrives' => $upcomingDrives,
            'upcomingParticipants' => $upcomingParticipants,
            'pendingApplications' => $pendingApplications,
            'evidenceAwaitingReview' => $evidenceAwaitingReview,
        ]);
    }
}
