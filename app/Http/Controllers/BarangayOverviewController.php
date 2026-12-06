<?php

namespace App\Http\Controllers;

use App\Models\CleanupDrive;
use App\Models\User;
use App\Models\WasteReport;
use Illuminate\Support\Facades\Auth;

class BarangayOverviewController extends Controller
{
    public function index()
    {
        $leader = Auth::user();

        abort_unless(
            in_array($leader->role, ['leader', 'barangay_leader', 'official', 'admin'], true),
            403,
            'Barangay Leader access required.'
        );
        abort_unless($leader->barangay_id, 403, 'Assign this account to a barangay before opening the Barangay Overview.');

        $barangayId = $leader->barangay_id;
        $now = now();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();
        $reports = WasteReport::query()->where('barangay_id', $barangayId);

        $totalReports = (clone $reports)->count();
        $resolvedReports = (clone $reports)->where('status', 'resolved')->count();
        $resolutionBase = $totalReports - (clone $reports)->whereIn('status', ['rejected', 'withdrawn'])->count();
        $resolutionRate = $resolutionBase > 0 ? (int) round($resolvedReports / $resolutionBase * 100) : 0;
        $reportsThisMonth = (clone $reports)->whereBetween('created_at', [$monthStart, $monthEnd])->count();

        // The schema stores resident accounts, not household records. Label this accurately.
        $residentAccounts = User::query()->where('barangay_id', $barangayId)->where('role', 'resident')->count();
        $approvedVolunteers = User::query()->where('barangay_id', $barangayId)->where('role', 'volunteer')->count();
        $completedDrivesThisYear = CleanupDrive::query()
            ->where('barangay_id', $barangayId)
            ->where('status', '!=', 'cancelled')
            ->where('end_at', '<', $now)
            ->whereYear('end_at', $now->year)
            ->count();

        $categoryLabels = [
            'illegal_dumping' => 'Illegal dumping',
            'overflowing_bin' => 'Overflowing bin',
            'broken_bin' => 'Broken trash bin',
            'plastic_waste' => 'Plastic waste',
            'hazardous_waste' => 'Hazardous waste',
            'missed_collection' => 'Missed collection',
            'other' => 'Other',
        ];

        $categoryBreakdown = (clone $reports)
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->map(fn ($item) => [
                'label' => $categoryLabels[$item->category] ?? ucfirst(str_replace('_', ' ', $item->category)),
                'total' => (int) $item->total,
            ]);

        $trendStart = $now->copy()->startOfMonth()->subMonths(5);
        $reportTrend = collect(range(0, 5))->map(function ($offset) use ($reports, $trendStart) {
            $start = $trendStart->copy()->addMonths($offset)->startOfMonth();
            $end = $start->copy()->endOfMonth();

            return [
                'label' => $start->format('M'),
                'reports' => (clone $reports)->whereBetween('created_at', [$start, $end])->count(),
                'resolved' => (clone $reports)->where('status', 'resolved')->whereBetween('updated_at', [$start, $end])->count(),
            ];
        });

        $hotspots = (clone $reports)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereNotIn('status', ['rejected', 'withdrawn'])
            ->latest()
            ->limit(150)
            ->get(['id', 'title', 'category', 'status', 'latitude', 'longitude', 'location_name'])
            ->map(fn (WasteReport $report) => [
                'id' => $report->id,
                'reference' => $report->reference,
                'title' => $report->title,
                'category' => $categoryLabels[$report->category] ?? ucfirst(str_replace('_', ' ', $report->category)),
                'status' => $report->status,
                'latitude' => (float) $report->latitude,
                'longitude' => (float) $report->longitude,
                'location' => $report->location_name ?: 'Reported location',
            ]);

        return view('barangay-overview', [
            'leader' => [
                'name' => $leader->name,
                'initials' => $leader->initials,
                'barangay' => $leader->barangay?->name ?? 'Assigned barangay',
            ],
            'stats' => [
                ['label' => 'Registered residents', 'value' => $residentAccounts, 'note' => 'Resident accounts in this barangay', 'icon' => 'fa-solid fa-users', 'tone' => 'green'],
                ['label' => 'Total waste reports', 'value' => $totalReports, 'note' => 'All reports submitted in this barangay', 'icon' => 'fa-regular fa-file-lines', 'tone' => 'blue'],
                ['label' => 'Reports this month', 'value' => $reportsThisMonth, 'note' => $monthStart->format('F Y'), 'icon' => 'fa-regular fa-calendar', 'tone' => 'orange'],
                ['label' => 'Resolution rate', 'value' => $resolutionRate . '%', 'note' => $resolvedReports . ' resolved reports', 'icon' => 'fa-regular fa-circle-check', 'tone' => 'green'],
                ['label' => 'Approved volunteers', 'value' => $approvedVolunteers, 'note' => 'Volunteer accounts in this barangay', 'icon' => 'fa-solid fa-hand-holding-heart', 'tone' => 'blue'],
                ['label' => 'Completed cleanups', 'value' => $completedDrivesThisYear, 'note' => 'Completed this calendar year', 'icon' => 'fa-solid fa-calendar-check', 'tone' => 'green'],
            ],
            'categoryBreakdown' => $categoryBreakdown,
            'reportTrend' => $reportTrend,
            'hotspots' => $hotspots,
            'resolutionRate' => $resolutionRate,
        ]);
    }
}
