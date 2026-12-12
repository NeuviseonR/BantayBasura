<?php
namespace App\Http\Controllers;
use App\Models\{CleanupDrive, CleanupDriveRegistration, CleanupDriveEvidence, VolunteerApplication, VolunteerPointTransaction, VolunteerViolation, User};
use App\Services\VolunteerCertificateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Hash, Storage};
use Illuminate\Validation\ValidationException;
class VolunteerController extends Controller
{
    /** Return the authenticated application user with a concrete model type for PHP and IDE analysis. */
    private function authenticatedUser(): User
    {
        abort_unless(Auth::check(), 401);
        /** @var User $user */
        $user = Auth::user();
        return $user;
    }

    private function volunteer()
    {
        abort_unless($this->authenticatedUser()->role === 'volunteer', 403, 'Volunteer access required.');
    }

    public function drives()
    {
        $user = $this->authenticatedUser();
        $driveQuery = CleanupDrive::with('organizer')
            ->withCount(['registrations' => fn ($q) => $q->whereNotIn('attendance_status', ['cancelled'])])
            ->where('start_at', '>', now())
            ->where('status', '!=', 'cancelled')
            ->orderBy('start_at');
        if ($user->barangay_id) {
            $driveQuery->where('barangay_id', $user->barangay_id);
        } else {
            $driveQuery->whereRaw('1 = 0');
        }
        $drives = $driveQuery->get();
        $joined = $user
            ->cleanupRegistrations()
            ->whereNotIn('attendance_status', ['cancelled', 'no_show'])
            ->pluck('cleanup_drive_id')
            ->all();
        $application = $user->volunteerApplications()->latest()->first();
        return view('user-cleanup-drives', compact('drives', 'joined', 'application', 'user'));
    }

    public function applyForm()
    {
        $user = $this->authenticatedUser();
        abort_unless($user->role === 'resident', 403);

        if ($user->volunteerApplications()->where('status', 'approved')->exists()) {
            return redirect()->route('user-cleanup-drives')->with('notice', 'Your volunteer application has already been approved.');
        }

        if ($user->volunteerApplications()->where('status', 'pending')->exists()) {
            return redirect()->route('user-cleanup-drives')->with('notice', 'Your application is awaiting review by the Account & Support Manager.');
        }

        return view('volunteer.apply');
    }

    public function apply(Request $r)
    {
        $user = $this->authenticatedUser();
        abort_unless($user->role === 'resident', 403);

        $data = $r->validate([
            'id_type' => 'required|string|max:80',
            'id_number' => 'required|string|max:100',
            'id_front' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'id_back' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'guardian_name' => 'nullable|string|max:150',
            'guardian_phone' => 'nullable|string|max:30',
            'organization_name' => 'nullable|string|max:150',
            'organization_type' => 'nullable|string|max:100',
            'organization_role' => 'nullable|string|max:100',
            'skills' => 'nullable|array',
            'skills.*' => 'string|max:80',
            'availability' => 'nullable|array',
            'availability.*' => 'string|max:80',
            'emergency_contact_name' => 'required|string|max:150',
            'emergency_contact_phone' => 'required|string|max:30',
            'emergency_contact_relationship' => 'required|string|max:80',
            'terms' => 'accepted',
            'privacy' => 'accepted',
        ]);

        if ($user->birthdate && $user->birthdate->age < 18) {
            $r->validate(['guardian_name' => 'required|string|max:150', 'guardian_phone' => 'required|string|max:30']);
        }

        $storedPaths = [];
        try {
            DB::transaction(function () use ($r, $user, $data, &$storedPaths) {
                User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

                if ($user->volunteerApplications()->whereIn('status', ['pending', 'approved'])->exists()) {
                    throw ValidationException::withMessages([
                        'application' => 'You already have an active or approved volunteer application.',
                    ]);
                }

                $front = $r->file('id_front')->store('volunteer-ids', 'local');
                $storedPaths[] = $front;
                $back = $r->file('id_back')?->store('volunteer-ids', 'local');
                if ($back) {
                    $storedPaths[] = $back;
                }

                VolunteerApplication::create([
                    'user_id' => $user->id,
                    'status' => 'pending',
                    'id_type' => $data['id_type'],
                    'id_number' => $data['id_number'],
                    'id_front_path' => $front,
                    'id_back_path' => $back,
                    'guardian_name' => $data['guardian_name'] ?? null,
                    'guardian_phone' => $data['guardian_phone'] ?? null,
                    'organization_name' => $data['organization_name'] ?? null,
                    'organization_type' => $data['organization_type'] ?? null,
                    'organization_role' => $data['organization_role'] ?? null,
                    'skills' => $data['skills'] ?? [],
                    'availability' => $data['availability'] ?? [],
                    'emergency_contact_name' => $data['emergency_contact_name'],
                    'emergency_contact_phone' => $data['emergency_contact_phone'],
                    'emergency_contact_relationship' => $data['emergency_contact_relationship'],
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        return redirect()->route('user-cleanup-drives')->with('notice', 'Application submitted. The Account & Support Manager will review your application and identification documents.');
    }

    public function myActivities()
    {
        $this->volunteer();
        $regs = $this->authenticatedUser()->cleanupRegistrations()->with('drive', 'evidence')->orderBy('registered_at', 'desc')->get();
        foreach ($regs as $reg) {
            $displayStatus = $reg->drive->status === 'cancelled' ? 'cancelled' : $reg->attendance_status;
            if ($reg->drive->status !== 'cancelled' && !$reg->verified_at && !$reg->penalty_processed_at && $displayStatus === 'registered' && now()->between($reg->drive->start_at, $reg->drive->end_at)) {
                $displayStatus = 'ongoing';
            } elseif ($reg->drive->status !== 'cancelled' && !$reg->verified_at && !$reg->penalty_processed_at && $displayStatus === 'registered' && now()->greaterThan($reg->drive->end_at)) {
                $displayStatus = 'awaiting_verification';
            }
            $reg->setAttribute('display_status', $displayStatus);
        }
        return view('volunteer.activities', compact('regs'));
    }
    public function join(CleanupDrive $drive)
    {
        $this->volunteer();
        $user = $this->authenticatedUser();
        abort_unless($user->barangay_id && $drive->barangay_id === $user->barangay_id, 404);

        DB::transaction(function () use ($drive, $user) {
            $lockedDrive = CleanupDrive::query()->lockForUpdate()->findOrFail($drive->id);
            abort_unless($lockedDrive->status === 'scheduled' && $lockedDrive->start_at->isFuture(), 422, 'Registration is closed.');

            $registration = CleanupDriveRegistration::query()
                ->where('cleanup_drive_id', $lockedDrive->id)
                ->where('volunteer_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($registration && $registration->attendance_status !== 'cancelled') {
                abort(422, 'You already have a registration for this cleanup drive.');
            }

            $activeCount = $lockedDrive->registrations()
                ->whereNotIn('attendance_status', ['cancelled'])
                ->count();
            abort_if($activeCount >= $lockedDrive->slots, 422, 'This drive is full.');

            if ($registration) {
                $oldEvidencePaths = $registration->evidence()->pluck('photo_path')->all();
                Storage::disk('local')->delete($oldEvidencePaths);
                Storage::disk('public')->delete($oldEvidencePaths); // Clean up evidence uploaded by older versions.
                $registration->evidence()->delete();
                $registration->update([
                    'registered_at' => now(),
                    'attendance_status' => 'registered',
                    'verification_method' => null,
                    'verified_at' => null,
                    'evidence_submitted_at' => null,
                    'penalty_processed_at' => null,
                    'points_awarded' => 0,
                    'points_deducted' => 0,
                ]);
            } else {
                CleanupDriveRegistration::create([
                    'cleanup_drive_id' => $lockedDrive->id,
                    'volunteer_id' => $user->id,
                    'registered_at' => now(),
                    'attendance_status' => 'registered',
                ]);
            }
        });

        return back()->with('notice', 'You are registered for this cleanup drive.');
    }
    public function cancel(CleanupDriveRegistration $registration)
    {
        $this->volunteer();
        abort_unless($registration->volunteer_id === Auth::id(), 404);
        abort_unless($registration->drive->start_at->isFuture() && $registration->attendance_status === 'registered', 422, 'This registration can no longer be cancelled.');
        $registration->update(['attendance_status' => 'cancelled']);
        return back()->with('notice', 'Registration cancelled.');
    }
    public function evidence(Request $r, CleanupDriveRegistration $registration)
    {
        $this->volunteer();
        abort_unless($registration->volunteer_id === Auth::id(), 404);
        $data = $r->validate([
            'photos' => 'required|array|min:1|max:5',
            'photos.*' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $storedPaths = [];
        try {
            DB::transaction(function () use ($registration, $data, &$storedPaths) {
                $locked = CleanupDriveRegistration::query()->lockForUpdate()->findOrFail($registration->id);
                abort_unless($locked->drive->status !== 'cancelled' && !in_array($locked->attendance_status, ['cancelled', 'no_show'], true), 422, 'This registration is no longer eligible for evidence submission.');
                abort_unless(now()->gte($locked->drive->start_at) && now()->lte($locked->drive->end_at->copy()->addDays(3)), 422, 'Evidence submission is only available during the event and within 3 days after it ends.');
                abort_if($locked->verified_at, 422, 'Attendance is already verified.');
                abort_if($locked->evidence_submitted_at || $locked->evidence()->exists() || $locked->verification_method, 422, 'You have already submitted your attendance proof. Only one verification method is allowed.');

                foreach ($data['photos'] as $photo) {
                    $path = $photo->store('cleanup-evidence', 'local');
                    if (!$path) {
                        throw new \RuntimeException('The attendance photo could not be saved. Please try again.');
                    }
                    $storedPaths[] = $path;
                    $locked->evidence()->create(['photo_path' => $path, 'uploaded_at' => now()]);
                }

                $locked->update(['evidence_submitted_at' => now(), 'attendance_status' => 'awaiting_verification']);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        return back()->with('notice', 'Photo evidence uploaded. It will be reviewed by the organizer.');
    }
    public function verifyCode(Request $r, CleanupDriveRegistration $registration)
    {
        $this->volunteer();
        abort_unless($registration->volunteer_id === Auth::id(), 404);
        $data = $r->validate(['code' => 'required|string|max:24']);

        $verified = DB::transaction(function () use ($registration, $data) {
            $locked = CleanupDriveRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            abort_unless($locked->drive->status !== 'cancelled' && !in_array($locked->attendance_status, ['cancelled', 'no_show'], true), 422, 'This registration is no longer eligible for verification.');
            abort_unless(now()->gte($locked->drive->start_at) && now()->lte($locked->drive->end_at->copy()->addDays(3)), 422, 'Code verification is unavailable for this event.');
            abort_if($locked->verified_at, 422, 'Attendance is already verified.');
            abort_if($locked->evidence_submitted_at || $locked->evidence()->exists(), 422, 'Photo evidence has already been submitted. Only one verification method is allowed.');

            $matched = Hash::check(strtoupper(trim($data['code'])), $locked->drive->attendance_code_hash);
            DB::table('attendance_verification_attempts')->insert([
                'registration_id' => $locked->id, 'submitted_by' => Auth::id(), 'method' => 'code',
                'matched' => $matched, 'attempted_at' => now(),
            ]);
            if (!$matched) {
                return false;
            }

            return true;
        });

        if (!$verified) {
            return back()->withErrors(['code' => 'That attendance code is incorrect.'])->withInput();
        }

        self::verifyRegistration($registration, 'code');
        return back()->with('notice', 'Attendance verified successfully.');
    }
    public function history()
    {
        $this->volunteer();
        $regs = $this->authenticatedUser()
            ->cleanupRegistrations()
            ->with(['drive', 'evidence'])
            ->whereNotIn('attendance_status', ['cancelled'])
            ->whereHas('drive', fn ($q) => $q->where('start_at', '<=', now())->where('status', '!=', 'cancelled'))
            ->orderByDesc('updated_at')
            ->get();
        return view('volunteer.history', compact('regs'));
    }
    public function gallery(CleanupDrive $drive)
    {
        $this->volunteer();
        $user = $this->authenticatedUser();
        abort_unless($drive->barangay_id === $user->barangay_id && $drive->status !== 'cancelled', 404);
        abort_unless($drive->registrations()->where('volunteer_id', $user->id)->where('attendance_status', '!=', 'cancelled')->exists(), 404);
        $evidence = CleanupDriveEvidence::with('registration.volunteer')
            ->whereHas('registration', fn ($q) => $q
                ->where('cleanup_drive_id', $drive->id)
                ->where('volunteer_id', $user->id))
            ->latest()
            ->get();

        return view('volunteer.gallery', compact('drive', 'evidence'));
    }
    public function log()
    {
        $this->volunteer();
        $transactions = $this->authenticatedUser()->pointTransactions()->with('registration.drive')->latest()->get();
        $violations = VolunteerViolation::where('volunteer_id', Auth::id())->with(['registration.drive', 'supportTicket'])->latest()->get();
        $points = $this->authenticatedUser()->volunteer_points;
        $tier = $points >= 100 ? 'Community Champion' : ($points >= 60 ? 'Dedicated Volunteer' : ($points >= 30 ? 'Active Volunteer' : 'New Volunteer'));
        return view('volunteer.log', compact('transactions', 'violations', 'points', 'tier'));
    }
    /**
     * Serve a volunteer's own attendance evidence through an authenticated route.
     * New uploads are private; the public-disk fallback supports evidence uploaded
     * before this privacy change until those files are migrated.
     */
    public function evidencePhoto(CleanupDriveEvidence $evidence)
    {
        $this->volunteer();
        $evidence->loadMissing('registration');
        abort_unless($evidence->registration?->volunteer_id === Auth::id(), 404);

        $disk = Storage::disk('local')->exists($evidence->photo_path)
            ? 'local'
            : (Storage::disk('public')->exists($evidence->photo_path) ? 'public' : null);

        abort_unless($disk, 404);
        $storage = Storage::disk($disk);
        $mime = $storage->mimeType($evidence->photo_path) ?: 'application/octet-stream';

        return response()->file($storage->path($evidence->photo_path), [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public static function verifyRegistration(CleanupDriveRegistration $reg, string $method)
    {
        $awardedUserId = null;
        DB::transaction(function () use ($reg, $method, &$awardedUserId) {
            $locked = CleanupDriveRegistration::query()
                ->with('drive')
                ->lockForUpdate()
                ->findOrFail($reg->id);

            if ($locked->verified_at) {
                return;
            }

            abort_unless(!in_array($locked->attendance_status, ['cancelled', 'no_show'], true), 422, 'This registration is no longer eligible for verification.');

            $user = User::query()->lockForUpdate()->findOrFail($locked->volunteer_id);
            $newBalance = (int) $user->volunteer_points + 10;

            $locked->update([
                'attendance_status' => 'verified',
                'verification_method' => $method,
                'verified_at' => now(),
                'points_awarded' => 10,
            ]);

            $user->volunteer_points = $newBalance;
            // Verification is a volunteer benefit; points never determine account role.
            if ($user->role === 'resident' && $user->volunteerApplications()->where('status', 'approved')->exists()) {
                $user->role = 'volunteer';
            }
            $user->save();

            VolunteerPointTransaction::create([
                'volunteer_id' => $user->id,
                'registration_id' => $locked->id,
                'points' => 10,
                'type' => 'earned',
                'description' => 'Completed cleanup drive: ' . $locked->drive->title,
                'balance_after' => $newBalance,
            ]);
            $awardedUserId = $user->id;
        });
        if ($awardedUserId) {
            $awardedUser = User::find($awardedUserId);
            if ($awardedUser && $awardedUser->volunteer_points >= 30) {
                app(VolunteerCertificateService::class)->awardIfNew($awardedUser);
            }
        }
    }

    public static function processNoShows()
    {
        CleanupDriveRegistration::whereNull('penalty_processed_at')
            ->whereNull('verified_at')
            ->whereNull('evidence_submitted_at')
            ->where('attendance_status', 'registered')
            ->whereDoesntHave('evidence')
            ->whereHas('drive', fn($q) => $q->where('end_at', '<=', now()->subDays(3))->where('status', '!=', 'cancelled'))
            ->with('drive')
            ->chunkById(100, function ($regs) {
                foreach ($regs as $reg) {
                    DB::transaction(function () use ($reg) {
                        $reg = CleanupDriveRegistration::lockForUpdate()->find($reg->id);
                        if ($reg->penalty_processed_at || $reg->verified_at || $reg->evidence_submitted_at || $reg->evidence()->exists() || $reg->attendance_status !== 'registered') {
                            return;
                        }
                        $user = User::lockForUpdate()->find($reg->volunteer_id);
                        $deduct = min(10, (int) $user->volunteer_points);
                        $user->volunteer_points -= $deduct;
                        if ($user->volunteer_points < 0) {
                            $user->volunteer_points = 0;
                        }
                        $user->save();
                        $reg->update(['attendance_status' => 'no_show', 'points_deducted' => $deduct, 'penalty_processed_at' => now()]);
                        $violation = VolunteerViolation::create(['volunteer_id' => $user->id, 'registration_id' => $reg->id, 'type' => 'missed_verification_deadline', 'description' => 'Did not submit photo or attendance code within 3 days after ' . $reg->drive->title, 'recorded_at' => now(), 'points_deducted' => $deduct]);
                        VolunteerPointTransaction::create(['volunteer_id' => $user->id, 'registration_id' => $reg->id, 'violation_id' => $violation->id, 'points' => -$deduct, 'type' => 'penalty', 'description' => 'Missed attendance verification: ' . $reg->drive->title, 'balance_after' => $user->volunteer_points]);
                    });
                }
            });
    }
}
