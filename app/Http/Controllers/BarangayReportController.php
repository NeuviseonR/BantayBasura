<?php

namespace App\Http\Controllers;

use App\Models\WasteReport;
use App\Models\WasteReportUpdate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BarangayReportController extends Controller
{
    public const STATUSES = [
        'pending' => 'Pending review',
        'verified' => 'Verified',
        'in_progress' => 'In progress',
        'needs_information' => 'Needs resident information',
        'resolved' => 'Resolved',
        'rejected' => 'Rejected',
        'withdrawn' => 'Withdrawn',
    ];

    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'category' => ['nullable', Rule::in(array_keys(WasteReportController::CATEGORIES))],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $leader = $request->user();
        abort_unless(in_array($leader->role, ['leader', 'barangay_leader'], true), 403);
        abort_unless($leader->barangay_id, 403, 'Your account is not assigned to a barangay.');

        $base = WasteReport::query()->where('barangay_id', $leader->barangay_id);
        $counts = (clone $base)->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending")
            ->selectRaw("SUM(CASE WHEN status IN ('verified', 'in_progress') THEN 1 ELSE 0 END) as active")
            ->selectRaw("SUM(CASE WHEN status = 'needs_information' THEN 1 ELSE 0 END) as needs_information")
            ->selectRaw("SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved")
            ->selectRaw("SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected")
            ->first();

        $query = (clone $base)->with('user:id,name,first_name,last_name,mobile,email')
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $term = trim($request->string('q')->toString());
                $q->where(function (Builder $nested) use ($term) {
                    $nested->where('title', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%")
                        ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', "%{$term}%")
                            ->orWhere('first_name', 'like', "%{$term}%")
                            ->orWhere('last_name', 'like', "%{$term}%"));
                    if (preg_match('/^BB-(\d+)$/i', $term, $m)) $nested->orWhere('id', (int) $m[1]);
                });
            })
            ->when($request->filled('status') && array_key_exists($request->status, self::STATUSES), fn (Builder $q) => $q->where('status', $request->status))
            ->when($request->filled('category') && array_key_exists($request->category, WasteReportController::CATEGORIES), fn (Builder $q) => $q->where('category', $request->category))
            ->when($request->filled('date_from'), fn (Builder $q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn (Builder $q) => $q->whereDate('created_at', '<=', $request->date_to));

        $reports = $query->latest()->paginate(12)->withQueryString();

        return view('barangay-reports', [
            'reports' => $reports,
            'counts' => $counts,
            'categories' => WasteReportController::CATEGORIES,
            'statuses' => self::STATUSES,
            'filters' => $request->only(['q', 'status', 'category', 'date_from', 'date_to']),
            'barangayName' => $leader->barangay?->name ?? 'your barangay',
        ]);
    }

    public function export(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'category' => ['nullable', Rule::in(array_keys(WasteReportController::CATEGORIES))],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $leader = $request->user();
        abort_unless(in_array($leader->role, ['leader', 'barangay_leader'], true), 403);
        abort_unless($leader->barangay_id, 403, 'Your account is not assigned to a barangay.');

        $reports = WasteReport::query()->where('barangay_id', $leader->barangay_id)
            ->with('user:id,name,first_name,last_name,mobile')
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $term = trim($request->string('q')->toString());
                $q->where(function (Builder $nested) use ($term) {
                    $nested->where('title', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%")
                        ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', "%{$term}%"));
                    if (preg_match('/^BB-(\d+)$/i', $term, $m)) $nested->orWhere('id', (int) $m[1]);
                });
            })
            ->when($request->filled('status') && array_key_exists($request->status, self::STATUSES), fn (Builder $q) => $q->where('status', $request->status))
            ->when($request->filled('category') && array_key_exists($request->category, WasteReportController::CATEGORIES), fn (Builder $q) => $q->where('category', $request->category))
            ->when($request->filled('date_from'), fn (Builder $q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn (Builder $q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->latest()->get();

        return response()->streamDownload(function () use ($reports) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Title', 'Category', 'Status', 'Reporter', 'Mobile', 'Location', 'Latitude', 'Longitude', 'Submitted at', 'Description']);
            foreach ($reports as $report) {
                $safe = static fn ($value) => preg_match('/^[=+@\-\t\r]/', (string) $value) ? "'" . $value : $value;
                fputcsv($out, [
                    $report->reference, $safe($report->title), WasteReportController::CATEGORIES[$report->category] ?? $report->category,
                    self::STATUSES[$report->status] ?? $report->status, $safe($report->user?->name ?? trim(($report->user?->first_name ?? '') . ' ' . ($report->user?->last_name ?? ''))),
                    $safe($report->user?->mobile), $safe($report->location_name), $report->latitude, $report->longitude,
                    $report->created_at?->toDateTimeString(), $safe($report->description),
                ]);
            }
            fclose($out);
        }, 'barangay-waste-reports-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Request $request, WasteReport $report)
    {
        $this->authorizeReport($request, $report);
        $report->load(['user', 'updates.user']);

        return response()->json([
            'id' => $report->id,
            'reference' => $report->reference,
            'title' => $report->title,
            'category' => $report->category,
            'category_label' => WasteReportController::CATEGORIES[$report->category] ?? ucfirst(str_replace('_', ' ', $report->category)),
            'description' => $report->description,
            'status' => $report->status,
            'status_label' => self::STATUSES[$report->status] ?? ucfirst(str_replace('_', ' ', $report->status)),
            'created_at' => $report->created_at?->format('M d, Y · g:i A'),
            'photo_url' => $report->photo_url,
            'location_name' => $report->location_name,
            'latitude' => $report->latitude,
            'longitude' => $report->longitude,
            'reporter' => [
                'name' => $report->user?->name ?? trim(($report->user?->first_name ?? '') . ' ' . ($report->user?->last_name ?? '')),
                'mobile' => $report->user?->mobile,
                'email' => $report->user?->email,
            ],
            'updates' => $report->updates->map(fn ($update) => [
                'type' => $update->event_type,
                'from_status' => $update->from_status,
                'to_status' => $update->to_status,
                'message' => $update->message,
                'actor' => $update->user?->name ?? 'System',
                'created_at' => $update->created_at?->format('M d, Y · g:i A'),
            ])->values(),
        ]);
    }

    public function updateStatus(Request $request, WasteReport $report)
    {
        $this->authorizeReport($request, $report);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(self::STATUSES))],
            'message' => ['nullable', 'string', 'max:1500'],
            'visibility' => ['required', Rule::in(['resident', 'internal'])],
        ]);

        $next = $data['status'];
        $current = $report->status;
        $allowed = [
            'pending' => ['verified', 'in_progress', 'needs_information', 'resolved', 'rejected'],
            'verified' => ['in_progress', 'needs_information', 'resolved', 'rejected'],
            'in_progress' => ['needs_information', 'resolved', 'rejected'],
            'needs_information' => ['verified', 'in_progress', 'rejected'],
            'resolved' => ['in_progress'],
            'rejected' => ['pending'],
            'withdrawn' => ['pending'],
        ];

        if ($next !== $current && ! in_array($next, $allowed[$current] ?? [], true)) {
            return back()->withErrors(['status' => 'That status change is not allowed. Reopen or move the report through the available workflow.'])->withInput();
        }
        if (in_array($next, ['needs_information', 'rejected'], true) && blank($data['message'])) {
            return back()->withErrors(['message' => 'Add a short explanation when requesting information or rejecting a report.'])->withInput();
        }
        if ($next === 'resolved' && blank($data['message'])) {
            return back()->withErrors(['message' => 'Add a brief resolution note so the resident knows what was done.'])->withInput();
        }
        if (in_array($next, ['needs_information', 'rejected', 'resolved'], true) && ($data['visibility'] ?? 'resident') !== 'resident') {
            return back()->withErrors(['visibility' => 'The explanation for this status must be visible to the resident.'])->withInput();
        }

        if ($next === $current && blank($data['message'])) {
            return back()->withErrors(['message' => 'Add a note or choose a different status before saving.'])->withInput();
        }

        DB::transaction(function () use ($report, $request, $data, $next, $allowed) {
            $locked = WasteReport::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();
            $previous = $locked->status;
            if ($next !== $previous && ! in_array($next, $allowed[$previous] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'This report was updated by another user. Refresh the page and try again.']);
            }
            $locked->status = $next;
            $locked->save();

            if ($previous !== $next) {
                WasteReportUpdate::create([
                    'waste_report_id' => $locked->id,
                    'user_id' => $request->user()->id,
                    'event_type' => 'status',
                    'from_status' => $previous,
                    'to_status' => $next,
                    'message' => $data['visibility'] === 'resident' ? ($data['message'] ?? null) : null,
                    'visibility' => 'resident',
                ]);
            }

            if (filled($data['message'] ?? null) && $data['visibility'] === 'internal') {
                WasteReportUpdate::create([
                    'waste_report_id' => $locked->id,
                    'user_id' => $request->user()->id,
                    'event_type' => 'comment',
                    'message' => $data['message'],
                    'visibility' => 'internal',
                ]);
            } elseif ($previous === $next && filled($data['message'] ?? null)) {
                WasteReportUpdate::create([
                    'waste_report_id' => $locked->id,
                    'user_id' => $request->user()->id,
                    'event_type' => 'comment',
                    'message' => $data['message'],
                    'visibility' => 'resident',
                ]);
            }
        });

        return redirect()->route('barangay-reports', $request->query())->with('success', $report->reference . ' was updated.');
    }

    private function authorizeReport(Request $request, WasteReport $report): void
    {
        $leader = $request->user();
        abort_unless(in_array($leader->role, ['leader', 'barangay_leader'], true), 403);
        abort_unless($leader->barangay_id && (int) $report->barangay_id === (int) $leader->barangay_id, 404);
    }
}
