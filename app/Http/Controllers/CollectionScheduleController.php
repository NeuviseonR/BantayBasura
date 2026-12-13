<?php

namespace App\Http\Controllers;

use App\Models\CollectionSchedule;
use App\Models\CollectionScheduleException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CollectionScheduleController extends Controller
{
    private const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    private const COLORS = ['general', 'recycle', 'bio', 'special'];

    public function residentIndex(Request $request)
    {
        $barangayId = $request->user()->barangay_id;
        $schedules = $barangayId
            ? CollectionSchedule::with(['exceptions' => fn ($q) => $q->whereDate('exception_date', '>=', now()->toDateString())])
                ->where('barangay_id', $barangayId)->where('status', 'published')->orderBy('start_time')->get()
            : collect();

        $types = $schedules->mapWithKeys(function (CollectionSchedule $schedule) {
            $key = 'schedule-' . $schedule->id;
            $exceptions = $schedule->exceptions->map(fn ($exception) => [
                'date' => $exception->exception_date->toDateString(),
                'type' => $exception->type,
                'replacement_date' => $exception->replacement_date?->toDateString(),
                'reason' => $exception->reason,
                'note' => $exception->public_note,
            ])->values();
            return [$key => [
                'id' => $schedule->id, 'key' => $key, 'label' => $schedule->title,
                'icon' => $this->iconFor($schedule->waste_types), 'days' => $schedule->days_of_week,
                'start' => substr($schedule->start_time, 0, 5), 'end' => substr($schedule->end_time, 0, 5),
                'accepts' => $schedule->accepted_items ?? [], 'rejects' => $schedule->rejected_items ?? [],
                'tip' => $schedule->setout_instructions ?: 'Please place your properly segregated waste at the designated collection point before the scheduled time.',
                'route_name' => $schedule->route_name, 'route_description' => $schedule->route_description,
                'route_points' => $schedule->route_points ?? [], 'waste_types' => $schedule->waste_types,
                'color_key' => $schedule->color_key, 'contact_name' => $schedule->contact_name, 'contact_phone' => $schedule->contact_phone,
                'effective_from' => $schedule->effective_from?->toDateString(),
                'effective_until' => $schedule->effective_until?->toDateString(),
                'exceptions' => $exceptions,
            ]];
        });

        $scheduleChanges = $schedules->flatMap(fn (CollectionSchedule $schedule) => $schedule->exceptions->map(fn ($exception) => [
            'title' => $schedule->title, 'date' => $exception->exception_date->toDateString(),
            'type' => $exception->type, 'replacement_date' => $exception->replacement_date?->toDateString(),
            'reason' => $exception->reason, 'note' => $exception->public_note,
        ]))->sortBy('date')->values();

        return view('user-collection-schedule', [
            'types' => $types, 'barangayName' => $request->user()->barangay?->name ?? 'Barangay not assigned',
            'scheduleChanges' => $scheduleChanges,
            'contact' => ['office' => 'Barangay Collection Information', 'hotline' => null, 'hours' => 'Contact your Barangay Hall for schedule concerns.'],
        ]);
    }

    public function leaderIndex(Request $request)
    {
        $leader = $request->user();
        abort_unless($leader->barangay_id, 403, 'Your account must be assigned to a barangay.');
        $schedules = CollectionSchedule::with(['exceptions' => fn ($q) => $q->orderBy('exception_date')])
            ->where('barangay_id', $leader->barangay_id)->orderByDesc('updated_at')->get();
        $editing = $request->filled('edit')
            ? $schedules->firstWhere('id', (int) $request->query('edit'))
            : null;
        abort_if($request->filled('edit') && !$editing, 404);
        $exceptions = CollectionScheduleException::whereHas('schedule', fn ($q) => $q->where('barangay_id', $leader->barangay_id))
            ->with('schedule')->whereDate('exception_date', '>=', now()->subDays(30))->orderBy('exception_date')->get();
        return view('barangay.collection-schedules.index', compact('schedules', 'editing', 'exceptions'));
    }

    public function store(Request $request)
    {
        $leader = $request->user();
        abort_unless($leader->barangay_id, 403);
        $data = $this->validatedSchedule($request);
        $points = $this->validatedRoutePoints($data['route_points'] ?? '[]');
        $data['route_points'] = $points;
        $data['barangay_id'] = $leader->barangay_id;
        $data['created_by'] = $leader->id;
        $data['status'] = 'published';
        CollectionSchedule::create($data);
        return redirect()->route('barangay-collection-schedules.index')->with('success', 'Collection schedule published for your barangay.');
    }

    public function update(Request $request, CollectionSchedule $schedule)
    {
        $this->authorizeSchedule($request, $schedule);
        $data = $this->validatedSchedule($request, $schedule->id);
        $data['route_points'] = $this->validatedRoutePoints($data['route_points'] ?? '[]');
        $data['updated_by'] = $request->user()->id;
        unset($data['barangay_id'], $data['created_by'], $data['status']);
        $schedule->update($data);
        return redirect()->route('barangay-collection-schedules.index')->with('success', 'Collection schedule updated.');
    }

    public function setStatus(Request $request, CollectionSchedule $schedule)
    {
        $this->authorizeSchedule($request, $schedule);
        $data = $request->validate(['status' => ['required', Rule::in(['published', 'paused', 'archived'])]]);
        $schedule->update(['status' => $data['status'], 'updated_by' => $request->user()->id]);
        return back()->with('success', 'Collection schedule status updated.');
    }

    public function storeException(Request $request)
    {
        $leader = $request->user();
        $data = $request->validate([
            'collection_schedule_id' => ['required', 'integer'], 'exception_date' => ['required', 'date', 'after_or_equal:today'],
            'type' => ['required', Rule::in(['cancelled', 'rescheduled'])],
            'replacement_date' => ['nullable', 'required_if:type,rescheduled', 'date', 'after:exception_date'],
            'reason' => ['required', 'string', 'max:180'], 'public_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $schedule = CollectionSchedule::where('barangay_id', $leader->barangay_id)->findOrFail($data['collection_schedule_id']);
        $exceptionDate = Carbon::parse($data['exception_date']);
        if ($exceptionDate->lt($schedule->effective_from) || ($schedule->effective_until && $exceptionDate->gt($schedule->effective_until))) {
            throw \Illuminate\Validation\ValidationException::withMessages(['exception_date' => 'The selected date is outside this schedule’s effective date range.']);
        }
        if (!in_array($exceptionDate->dayOfWeek, $schedule->days_of_week, true)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['exception_date' => 'Choose one of this schedule’s regular collection days.']);
        }
        if ($data['type'] === 'rescheduled' && $schedule->effective_until && Carbon::parse($data['replacement_date'])->gt($schedule->effective_until)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['replacement_date' => 'The replacement date must be within this schedule’s effective date range.']);
        }
        if ($data['type'] === 'cancelled') $data['replacement_date'] = null;
        $data['created_by'] = $leader->id;
        CollectionScheduleException::updateOrCreate(
            ['collection_schedule_id' => $schedule->id, 'exception_date' => $data['exception_date']],
            $data
        );
        return back()->with('success', 'Schedule exception published.');
    }

    public function destroyException(Request $request, CollectionScheduleException $exception)
    {
        abort_unless($exception->schedule()->where('barangay_id', $request->user()->barangay_id)->exists(), 404);
        $exception->delete();
        return back()->with('success', 'Schedule exception removed.');
    }

    private function validatedSchedule(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'waste_types' => ['required', 'array', 'min:1'], 'waste_types.*' => ['required', 'string', 'max:60'],
            'days_of_week' => ['required', 'array', 'min:1'], 'days_of_week.*' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'], 'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'effective_from' => ['required', 'date'], 'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'route_name' => ['nullable', 'string', 'max:120'], 'route_description' => ['nullable', 'string', 'max:2000'],
            'route_points' => ['nullable', 'string', 'max:30000'],
            'accepted_items_text' => ['nullable', 'string', 'max:3000'], 'rejected_items_text' => ['nullable', 'string', 'max:3000'],
            'setout_instructions' => ['nullable', 'string', 'max:2000'], 'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:40'], 'color_key' => ['required', Rule::in(self::COLORS)],
        ]);
        $data['days_of_week'] = array_values(array_unique(array_map('intval', $data['days_of_week'])));
        sort($data['days_of_week']);
        $data['accepted_items'] = $this->linesToArray($data['accepted_items_text'] ?? '');
        $data['rejected_items'] = $this->linesToArray($data['rejected_items_text'] ?? '');
        unset($data['accepted_items_text'], $data['rejected_items_text'], $data['route_points']);
        $data['waste_types'] = array_values(array_unique($data['waste_types']));
        return $data + ['route_points' => $request->input('route_points', '[]')];
    }

    private function validatedRoutePoints(string $json): array
    {
        $points = json_decode($json, true);
        if (!is_array($points) || count($points) < 2) {
            throw \Illuminate\Validation\ValidationException::withMessages(['route_points' => 'Add at least two route points on the map (a starting point and an endpoint).']);
        }
        Validator::make(['points' => $points], [
            'points' => ['required', 'array', 'min:2', 'max:80'],
            'points.*.lat' => ['required', 'numeric', 'between:-90,90'],
            'points.*.lng' => ['required', 'numeric', 'between:-180,180'],
            'points.*.name' => ['nullable', 'string', 'max:100'],
        ])->validate();
        return array_values(array_map(fn ($point, $index) => [
            'lat' => (float) $point['lat'], 'lng' => (float) $point['lng'],
            'name' => trim((string) ($point['name'] ?? '')) ?: 'Stop ' . ($index + 1),
        ], $points, array_keys($points)));
    }

    private function linesToArray(string $text): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $text) ?: [])->map(fn ($line) => trim($line))->filter()->unique()->values()->all();
    }

    private function authorizeSchedule(Request $request, CollectionSchedule $schedule): void
    {
        abort_unless($request->user()->barangay_id && (int) $request->user()->barangay_id === (int) $schedule->barangay_id, 404);
    }

    private function iconFor(array $wasteTypes): string
    {
        $first = strtolower($wasteTypes[0] ?? '');
        if (str_contains($first, 'recycl')) return 'fa-solid fa-recycle';
        if (str_contains($first, 'biodegrad') || str_contains($first, 'organic')) return 'fa-solid fa-leaf';
        if (str_contains($first, 'hazard')) return 'fa-solid fa-triangle-exclamation';
        return 'fa-solid fa-trash-can';
    }
}
