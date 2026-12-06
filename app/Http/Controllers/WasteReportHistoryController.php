<?php

namespace App\Http\Controllers;

use App\Models\WasteReport;
use App\Models\WasteReportUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WasteReportHistoryController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(array_keys(BarangayReportController::STATUSES))],
        ]);
        $user = $request->user();
        $base = $user->wasteReports();
        $counts = (clone $base)->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status IN ('pending', 'verified', 'in_progress', 'needs_information') THEN 1 ELSE 0 END) as active")
            ->selectRaw("SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved")
            ->selectRaw("SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected")
            ->first();

        $reports = (clone $base)->with(['updates' => fn ($query) => $query->where('visibility', 'resident')->with('user')])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = trim($request->string('q')->toString());
                $query->where(function ($q) use ($term) {
                    $q->where('title', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%");
                    if (preg_match('/^BB-(\d+)$/i', $term, $match)) $q->orWhere('id', (int) $match[1]);
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->latest()->paginate(8)->withQueryString();

        return view('user-my-reports', [
            'reports' => $reports,
            'totalReports' => (int) ($counts->total ?? 0),
            'activeReports' => (int) ($counts->active ?? 0),
            'resolvedReports' => (int) ($counts->resolved ?? 0),
            'rejectedReports' => (int) ($counts->rejected ?? 0),
            'statuses' => BarangayReportController::STATUSES,
            'filters' => $request->only(['q', 'status']),
            'categories' => WasteReportController::CATEGORIES,
        ]);
    }

    public function addUpdate(Request $request, WasteReport $report)
    {
        abort_unless((int) $report->user_id === (int) $request->user()->id, 404);
        $data = $request->validate(['message' => ['required', 'string', 'min:3', 'max:1500']]);

        DB::transaction(function () use ($report, $request, $data) {
            $locked = WasteReport::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status !== 'withdrawn', 422, 'A withdrawn report cannot receive new information.');
            $previous = $locked->status;
            if ($previous === 'needs_information') {
                $locked->status = 'pending';
                $locked->save();
            }
            WasteReportUpdate::create([
                'waste_report_id' => $locked->id,
                'user_id' => $request->user()->id,
                'event_type' => $previous === 'needs_information' ? 'status' : 'comment',
                'from_status' => $previous === 'needs_information' ? $previous : null,
                'to_status' => $previous === 'needs_information' ? 'pending' : null,
                'message' => $data['message'],
                'visibility' => 'resident',
            ]);
        });

        return back()->with('success', 'Your additional information was sent to the barangay team.');
    }

    public function withdraw(Request $request, WasteReport $report)
    {
        abort_unless((int) $report->user_id === (int) $request->user()->id, 404);

        DB::transaction(function () use ($report, $request) {
            $locked = WasteReport::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($locked->status, ['pending', 'needs_information'], true), 422, 'This report can no longer be withdrawn because the team has already acted on it.');
            $previous = $locked->status;
            $locked->update(['status' => 'withdrawn']);
            WasteReportUpdate::create([
                'waste_report_id' => $locked->id,
                'user_id' => $request->user()->id,
                'event_type' => 'withdrawal',
                'from_status' => $previous,
                'to_status' => 'withdrawn',
                'message' => 'The resident withdrew this report.',
                'visibility' => 'resident',
            ]);
        });

        return back()->with('success', $report->reference . ' was withdrawn.');
    }
}
