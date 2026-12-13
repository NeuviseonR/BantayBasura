<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\VolunteerCertificateService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BarangayVolunteerDirectoryController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $leader = $request->user();
        abort_unless($leader->barangay_id, 403, 'Your account does not have a barangay assignment.');

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'tier' => ['nullable', Rule::in(['all', 'New Volunteer', 'Active Volunteer', 'Dedicated Volunteer', 'Community Champion'])],
            'email_status' => ['nullable', Rule::in(['all', 'verified', 'unverified'])],
        ]);

        $query = User::query()->where('role', 'volunteer')->where('barangay_id', $leader->barangay_id)
            ->with('barangay')
            ->withCount([
                'cleanupRegistrations as verified_drives_count' => fn ($q) => $q->where('attendance_status', 'verified'),
                'cleanupRegistrations as total_registrations_count',
            ]);

        if (!empty($filters['search'])) {
            $term = trim($filters['search']);
            $id = preg_replace('/^USR-/i', '', $term);
            $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('mobile', 'like', "%{$term}%")
                ->orWhere('id', ctype_digit((string) $id) ? (int) $id : -1));
        }
        if (($filters['tier'] ?? 'all') !== 'all') {
            $query->where(function ($q) use ($filters) {
                match ($filters['tier']) {
                    'New Volunteer' => $q->where('volunteer_points', '<', 30),
                    'Active Volunteer' => $q->whereBetween('volunteer_points', [30, 59]),
                    'Dedicated Volunteer' => $q->whereBetween('volunteer_points', [60, 99]),
                    'Community Champion' => $q->where('volunteer_points', '>=', 100),
                };
            });
        }
        if (($filters['email_status'] ?? 'all') === 'verified') $query->whereNotNull('email_verified_at');
        if (($filters['email_status'] ?? 'all') === 'unverified') $query->whereNull('email_verified_at');

        if ($request->boolean('export')) {
            $rows = $query->orderBy('name')->get();
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Volunteer ID', 'Name', 'Email', 'Mobile', 'Barangay', 'Points', 'Tier', 'Verified drives', 'Email verified', 'Registered at']);
                foreach ($rows as $volunteer) {
                    $values = ['USR-' . str_pad((string) $volunteer->id, 5, '0', STR_PAD_LEFT), $volunteer->name, $volunteer->email, $volunteer->mobile, $volunteer->barangay?->name, $volunteer->volunteer_points, VolunteerCertificateService::tierFor((int) $volunteer->volunteer_points), $volunteer->verified_drives_count, $volunteer->email_verified_at ? 'Yes' : 'No', $volunteer->created_at?->toDateTimeString()];
                    fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[\s]*[=+@\-]/u', $v) ? "'" . $v : $v, $values));
                }
                fclose($out);
            }, 'barangay-volunteers-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $volunteers = $query->orderBy('name')->paginate(15)->withQueryString();
        $base = User::where('role', 'volunteer')->where('barangay_id', $leader->barangay_id);
        $counts = [
            'total' => (clone $base)->count(),
            'verified' => (clone $base)->whereNotNull('email_verified_at')->count(),
            'unverified' => (clone $base)->whereNull('email_verified_at')->count(),
            'participations' => (clone $base)->whereHas('cleanupRegistrations', fn ($q) => $q->where('attendance_status', 'verified'))->count(),
        ];

        return view('barangay-volunteers', [
            'leaderBarangayName' => $leader->barangay?->name ?? 'your barangay', 'volunteers' => $volunteers,
            'counts' => $counts, 'filters' => $filters,
            'pageTitle' => 'Volunteer Directory',
        ]);
    }
}
