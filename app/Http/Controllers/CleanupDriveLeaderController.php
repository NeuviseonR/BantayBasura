<?php

namespace App\Http\Controllers;

use App\Models\CleanupDrive;
use App\Models\CleanupDriveRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CleanupDriveLeaderController extends Controller
{
    private function check(): void
    {
        abort_unless(in_array(Auth::user()->role, ['leader', 'admin', 'barangay_leader', 'official'], true), 403);
    }

    /** Leaders may manage drives belonging to their assigned barangay; admins may manage all drives. */
    private function canManage(CleanupDrive $drive): bool
    {
        $user = Auth::user();
        return $user->role === 'admin'
            || ($user->barangay_id !== null && (int) $drive->barangay_id === (int) $user->barangay_id);
    }

    private function calculatedStatus(CleanupDrive $drive): string
    {
        if ($drive->status === 'cancelled') return 'cancelled';
        if (now()->lt($drive->start_at)) return 'scheduled';
        if (now()->lt($drive->end_at)) return 'ongoing';
        return 'completed';
    }

    private function tierFor(int $points): string
    {
        return $points >= 100 ? 'Community Champion' : ($points >= 60 ? 'Dedicated Volunteer' : ($points >= 30 ? 'Active Volunteer' : 'New Volunteer'));
    }

    public function index()
    {
        $this->check();
        $user = Auth::user();
        abort_unless($user->role === 'admin' || $user->barangay_id, 403, 'Assign this account to a barangay before managing cleanup drives.');
        $query = CleanupDrive::with(['registrations.volunteer', 'registrations.evidence'])->withCount(['registrations' => fn ($q) => $q->whereNotIn('attendance_status', ['cancelled'])]);
        if ($user->role !== 'admin') $query->where('barangay_id', $user->barangay_id);
        $drives = $query->orderByDesc('start_at')->get();
        foreach ($drives as $drive) {
            $drive->display_status = $this->calculatedStatus($drive);
            $drive->participant_list = $drive->registrations->map(function ($registration) {
                $volunteer = $registration->volunteer;
                $points = (int) ($volunteer->volunteer_points ?? 0);
                return [
                    'id' => $registration->id,
                    'name' => $volunteer->name ?? 'Deleted account',
                    'email' => $volunteer->email ?? '',
                    'tier' => $this->tierFor($points),
                    'points' => $points,
                    'registered_at' => optional($registration->registered_at)->format('Y-m-d\\TH:i') ?? '',
                    'attendance_status' => $registration->attendance_status,
                    'verified_at' => optional($registration->verified_at)->format('M d, Y g:i A'),
                    'evidence_count' => $registration->evidence->count(),
                ];
            })->values();
        }
        return view('barangay.activities-db', compact('drives'));
    }

    public function store(Request $request)
    {
        $this->check();
        $data = $request->validate([
            'title' => 'required|string|max:180', 'description' => 'required|string|max:5000',
            'location' => 'required|string|max:255', 'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180', 'start_at' => 'required|date|after:now',
            'end_at' => 'required|date|after:start_at', 'slots' => 'required|integer|min:1|max:1000',
        ]);
        abort_unless(Auth::user()->barangay_id || Auth::user()->role === 'admin', 422, 'Assign a barangay to this leader account before creating a drive.');
        $code = Str::upper(Str::random(8));
        $data['organizer_id'] = Auth::id();
        $data['barangay_id'] = Auth::user()->barangay_id;
        $data['attendance_code_hash'] = Hash::make($code);
        $data['attendance_code_encrypted'] = Crypt::encryptString($code);
        $data['status'] = 'scheduled';
        $drive = CleanupDrive::create($data);
        DB::table('cleanup_drive_attendance_code_events')->insert([
            'cleanup_drive_id' => $drive->id, 'changed_by' => Auth::id(), 'changed_at' => now(),
        ]);
        return redirect()->route('barangay-activities-db')->with('generated_code', $code)->with('notice', 'Cleanup drive created. Keep the attendance code safe; it is shown only once.');
    }

    public function update(Request $request, CleanupDrive $drive)
    {
        $this->check();
        abort_unless($this->canManage($drive), 403);
        abort_unless($this->calculatedStatus($drive) === 'scheduled', 422, 'A drive can only be edited before it starts.');
        $data = $request->validate([
            'title' => 'required|string|max:180', 'description' => 'required|string|max:5000',
            'location' => 'required|string|max:255', 'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180', 'start_at' => 'required|date|after:now',
            'end_at' => 'required|date|after:start_at', 'slots' => 'required|integer|min:1|max:1000',
        ]);
        $drive->update($data);
        return back()->with('notice', 'Cleanup drive updated. Its status is determined automatically from its schedule.');
    }

    public function cancel(CleanupDrive $drive)
    {
        $this->check();
        abort_unless($this->canManage($drive), 403);
        abort_if($this->calculatedStatus($drive) === 'completed', 422, 'Completed drives cannot be cancelled.');
        $drive->update(['status' => 'cancelled']);
        return back()->with('notice', 'Cleanup drive cancelled.');
    }

    public function regenerate(CleanupDrive $drive)
    {
        $this->check();
        abort_unless($this->canManage($drive), 403);
        abort_unless($this->calculatedStatus($drive) === 'scheduled', 422, 'Attendance codes can only be changed before the drive starts.');
        $code = Str::upper(Str::random(8));
        DB::table('cleanup_drive_attendance_code_events')->insert([
            'cleanup_drive_id' => $drive->id, 'changed_by' => auth()->id(), 'changed_at' => now(),
        ]);
        $drive->update([
            'attendance_code_hash' => Hash::make($code),
            'attendance_code_encrypted' => Crypt::encryptString($code),
        ]);
        return back()->with('generated_code', $code)->with('code_drive_id', $drive->id)->with('notice', 'Attendance code changed. The previous code is no longer valid.');
    }

    public function updateParticipant(Request $request, CleanupDriveRegistration $registration)
    {
        $this->check();
        $registration->load('drive');
        abort_unless($this->canManage($registration->drive), 403);
        abort_unless($this->calculatedStatus($registration->drive) === 'scheduled', 422, 'Participants cannot be edited once the drive starts.');
        $data = $request->validate(['attendance_status' => 'required|in:registered,cancelled', 'registered_at' => 'required|date|before_or_equal:now']);
        DB::transaction(function () use ($registration, $data) {
            $drive = CleanupDrive::query()->lockForUpdate()->findOrFail($registration->cleanup_drive_id);
            $locked = CleanupDriveRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            if ($data['attendance_status'] === 'registered' && $locked->attendance_status === 'cancelled') {
                $activeCount = $drive->registrations()->where('attendance_status', '!=', 'cancelled')->count();
                abort_if($activeCount >= $drive->slots, 422, 'This cleanup drive has reached its participant capacity.');
            }
            $locked->update($data);
        });
        return back()->with('notice', 'Participant registration updated.');
    }

    public function verifyPhoto(CleanupDriveRegistration $registration)
    {
        $this->check();
        $registration->load('drive');
        abort_unless($this->canManage($registration->drive), 403);
        abort_unless(!$registration->verified_at && !in_array($registration->attendance_status, ['cancelled', 'no_show'], true), 422, 'This registration is not eligible for attendance review.');
        abort_if(!$registration->evidence()->exists(), 422, 'No photo evidence submitted.');
        abort_unless(now()->greaterThanOrEqualTo($registration->drive->end_at), 422, 'Photo evidence can only be approved after the drive ends.');
        VolunteerController::verifyRegistration($registration, 'photo');
        $registration->evidence()->where('review_status', 'pending')->update([
            'review_status' => 'approved', 'reviewed_by' => auth()->id(), 'reviewed_at' => now(),
            'review_notes' => 'Approved by the Barangay Leader after attendance review.',
        ]);
        return back()->with('notice', 'Photo evidence verified; participation points awarded.');
    }

    public function show(CleanupDrive $drive)
    {
        $this->check();
        abort_unless($this->canManage($drive), 403);
        $drive->load(['registrations.volunteer', 'registrations.evidence']);
        $attendanceCode = null;
        if ($drive->attendance_code_encrypted) {
            try { $attendanceCode = Crypt::decryptString($drive->attendance_code_encrypted); } catch (\Throwable $e) { $attendanceCode = null; }
        }
        return view('barangay.drive-details', compact('drive', 'attendanceCode'));
    }

    /** Serve submitted attendance photos only to an authorized leader of the drive's barangay. */
    public function evidencePhoto(\App\Models\CleanupDriveEvidence $evidence)
    {
        $this->check();
        $evidence->loadMissing('registration.drive');
        $drive = $evidence->registration?->drive;
        abort_unless($drive && $this->canManage($drive), 404);

        $path = $evidence->photo_path;
        $disk = Storage::disk('local')->exists($path) ? 'local'
            : (Storage::disk('public')->exists($path) ? 'public' : null);
        abort_unless($disk, 404);
        $storage = Storage::disk($disk);
        return response()->file($storage->path($path), [
            'Content-Type' => $storage->mimeType($path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }
}
