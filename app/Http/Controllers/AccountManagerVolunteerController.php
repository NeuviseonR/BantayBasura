<?php

namespace App\Http\Controllers;

use App\Models\AccountVerificationCase;
use App\Models\AccountVerificationEvent;
use App\Models\CleanupDriveEvidence;
use App\Models\User;
use App\Models\VolunteerCertificate;
use App\Models\VolunteerPointTransaction;
use App\Models\VolunteerViolation;
use App\Services\VolunteerCertificateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AccountManagerVolunteerController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'tier' => ['nullable', Rule::in(['all', 'New Volunteer', 'Active Volunteer', 'Dedicated Volunteer', 'Community Champion'])],
            'status' => ['nullable', Rule::in(['all', 'flagged', 'clear'])],
        ]);

        $query = User::query()->where('role', 'volunteer')->with('barangay')
            ->withCount(['cleanupRegistrations as participation_count' => fn ($q) => $q->where('attendance_status', 'verified')]);
        if (!empty($filters['search'])) {
            $term = trim($filters['search']);
            $accountId = preg_replace('/^USR-/i', '', $term);
            $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('id', ctype_digit((string) $accountId) ? (int) $accountId : -1)
                ->orWhere('mobile', 'like', "%{$term}%"));
        }
        if (($filters['tier'] ?? 'all') !== 'all') {
            $tier = $filters['tier'];
            $query->where(function ($q) use ($tier) {
                match ($tier) {
                    'New Volunteer' => $q->where('volunteer_points', '<', 30),
                    'Active Volunteer' => $q->whereBetween('volunteer_points', [30, 59]),
                    'Dedicated Volunteer' => $q->whereBetween('volunteer_points', [60, 99]),
                    'Community Champion' => $q->where('volunteer_points', '>=', 100),
                };
            });
        }
        if (($filters['status'] ?? 'all') === 'flagged') {
            $query->whereHas('accountVerificationCases', fn ($q) => $q->whereIn('status', ['pending', 'needs_information']));
        } elseif (($filters['status'] ?? 'all') === 'clear') {
            $query->whereDoesntHave('accountVerificationCases', fn ($q) => $q->whereIn('status', ['pending', 'needs_information']));
        }

        $volunteers = $query->orderBy('name')->paginate(15)->withQueryString();
        return view('staff.manager.volunteers', [
            'actor' => 'manager', 'section' => 'volunteers', 'pageTitle' => 'Volunteer Records & Points',
            'pageDescription' => 'Review volunteer profiles, cleanup drive participation, attendance evidence, and point history.',
            'volunteers' => $volunteers, 'filters' => $filters,
            'counts' => [
                'volunteers' => User::where('role', 'volunteer')->count(),
                'flagged' => AccountVerificationCase::whereIn('status', ['pending', 'needs_information'])->whereHas('user', fn ($q) => $q->where('role', 'volunteer'))->distinct('user_id')->count('user_id'),
            ],
        ]);
    }

    public function show(User $volunteer): View
    {
        abort_unless($volunteer->role === 'volunteer', 404);
        $volunteer->load(['barangay', 'cleanupRegistrations.drive.organizer', 'cleanupRegistrations.evidence.reviewer', 'pointTransactions.registration.drive', 'pointTransactions.violation', 'pointTransactions.creator', 'accountVerificationCases.flagger', 'accountVerificationCases.reviewer', 'accountVerificationCases.events.actor', 'certificates']);
        $violations = VolunteerViolation::query()->where('volunteer_id', $volunteer->id)
            ->with(['registration.drive', 'supportTicket', 'creator', 'verificationCase'])->latest()->get();
        $attempts = DB::table('attendance_verification_attempts')
            ->join('cleanup_drive_registrations', 'cleanup_drive_registrations.id', '=', 'attendance_verification_attempts.registration_id')
            ->join('cleanup_drives', 'cleanup_drives.id', '=', 'cleanup_drive_registrations.cleanup_drive_id')
            ->where('cleanup_drive_registrations.volunteer_id', $volunteer->id)
            ->orderByDesc('attendance_verification_attempts.attempted_at')
            ->select('attendance_verification_attempts.*', 'cleanup_drives.title as drive_title')->get();
        $codeEvents = DB::table('cleanup_drive_attendance_code_events')
            ->join('cleanup_drives', 'cleanup_drives.id', '=', 'cleanup_drive_attendance_code_events.cleanup_drive_id')
            ->whereIn('cleanup_drives.id', $volunteer->cleanupRegistrations->pluck('cleanup_drive_id'))
            ->orderByDesc('cleanup_drive_attendance_code_events.changed_at')
            ->select('cleanup_drive_attendance_code_events.*', 'cleanup_drives.title as drive_title')->get();

        return view('staff.manager.volunteer-show', [
            'actor' => 'manager', 'section' => 'volunteers', 'pageTitle' => 'Volunteer Record',
            'volunteer' => $volunteer, 'violations' => $violations, 'attempts' => $attempts, 'codeEvents' => $codeEvents,
        ]);
    }

    public function flagAccount(Request $request, User $volunteer)
    {
        abort_unless($volunteer->role === 'volunteer', 404);
        $data = $request->validate([
            'reason' => ['required', Rule::in(['suspicious_activity', 'inconsistent_information', 'possible_duplicate', 'other'])],
            'priority' => ['required', Rule::in(['normal', 'high', 'urgent'])],
            'details' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        DB::transaction(function () use ($volunteer, $data) {
            $active = AccountVerificationCase::where('user_id', $volunteer->id)->whereIn('status', ['pending', 'needs_information'])->exists();
            if ($active) {
                throw ValidationException::withMessages(['details' => 'This volunteer already has an active Account Verification case.']);
            }
            $case = AccountVerificationCase::create([
                'user_id' => $volunteer->id, 'reason' => $data['reason'], 'priority' => $data['priority'],
                'details' => trim($data['details']), 'source' => 'manager_flag', 'flagged_by' => auth()->id(), 'status' => 'pending',
            ]);
            AccountVerificationEvent::create([
                'account_verification_case_id' => $case->id, 'actor_id' => auth()->id(), 'event_type' => 'case_created',
                'to_status' => 'pending', 'message' => 'Volunteer account flagged for review: ' . str_replace('_', ' ', $data['reason']),
            ]);
        });

        return redirect()->route('account-manager.verification')->with('success', 'The volunteer has been added to Account Verification. No points or account access were changed.');
    }

    public function adjustPoints(Request $request, User $volunteer, VolunteerCertificateService $certificates)
    {
        abort_unless($volunteer->role === 'volunteer', 404);
        $data = $request->validate([
            'points' => ['required', 'integer', 'between:-100,100', 'not_in:0'],
            'adjustment_reason' => ['required', 'string', 'min:10', 'max:1500'],
            'account_verification_case_id' => ['nullable', 'integer', Rule::exists('account_verification_cases', 'id')->where(fn ($q) => $q->where('user_id', $volunteer->id)->where('finding', 'violation_confirmed'))],
        ]);
        if ((int) $data['points'] < 0 && empty($data['account_verification_case_id'])) {
            throw ValidationException::withMessages(['account_verification_case_id' => 'A confirmed Account Verification finding is required before deducting points.']);
        }

        DB::transaction(function () use ($volunteer, $data, &$updatedUser) {
            $user = User::query()->lockForUpdate()->findOrFail($volunteer->id);
            $newBalance = (int) $user->volunteer_points + (int) $data['points'];
            if ($newBalance < 0) {
                throw ValidationException::withMessages(['points' => 'The adjustment cannot reduce a volunteer below zero points.']);
            }
            $violation = null;
            if ((int) $data['points'] < 0) {
                $case = AccountVerificationCase::query()->lockForUpdate()->findOrFail($data['account_verification_case_id']);
                abort_unless($case->user_id === $user->id && $case->finding === 'violation_confirmed', 422, 'The linked review does not contain a confirmed violation.');
                if (VolunteerViolation::where('account_verification_case_id', $case->id)->exists()) {
                    throw ValidationException::withMessages(['account_verification_case_id' => 'A point deduction has already been recorded for this Account Verification case.']);
                }
                $violation = VolunteerViolation::create([
                    'volunteer_id' => $user->id, 'registration_id' => null, 'created_by' => auth()->id(),
                    'account_verification_case_id' => $case->id, 'type' => 'manager_confirmed_violation',
                    'description' => trim($data['adjustment_reason']), 'recorded_at' => now(),
                    'points_deducted' => abs((int) $data['points']), 'status' => 'recorded',
                ]);
            }
            $user->volunteer_points = $newBalance;
            $user->save();
            VolunteerPointTransaction::create([
                'volunteer_id' => $user->id, 'created_by' => auth()->id(), 'registration_id' => null,
                'violation_id' => $violation?->id, 'points' => (int) $data['points'], 'type' => 'manager_adjustment',
                'description' => trim($data['adjustment_reason']), 'adjustment_reason' => trim($data['adjustment_reason']),
                'balance_after' => $newBalance,
            ]);
            $updatedUser = $user;
        });

        if ((int) $data['points'] > 0) {
            $certificates->awardIfNew($updatedUser);
        }
        return back()->with('success', 'The point adjustment has been recorded. The original point history remains unchanged.');
    }

    public function evidencePhoto(CleanupDriveEvidence $evidence): BinaryFileResponse
    {
        $evidence->loadMissing('registration.volunteer');
        abort_unless($evidence->registration?->volunteer?->role === 'volunteer', 404);
        $path = $evidence->photo_path;
        $disk = Storage::disk('local')->exists($path) ? 'local' : (Storage::disk('public')->exists($path) ? 'public' : null);
        abort_unless($disk, 404);
        return response()->file(Storage::disk($disk)->path($path), [
            'Content-Type' => Storage::disk($disk)->mimeType($path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function certificate(User $volunteer, VolunteerCertificate $certificate, VolunteerCertificateService $service): BinaryFileResponse
    {
        abort_unless($volunteer->role === 'volunteer' && $certificate->user_id === $volunteer->id, 404);
        $path = $service->filePath($volunteer, $certificate);
        return response()->download($path, 'Bantay-Basura-' . str_replace(' ', '-', $certificate->tier) . '-Certificate.pdf');
    }

    public function resendCertificate(User $volunteer, VolunteerCertificate $certificate, VolunteerCertificateService $service)
    {
        abort_unless($volunteer->role === 'volunteer' && $certificate->user_id === $volunteer->id, 404);
        $path = $service->filePath($volunteer, $certificate);
        try {
            \Illuminate\Support\Facades\Mail::raw("Hello {$volunteer->name},\n\nYour Bantay Basura {$certificate->tier} certificate is attached.\n\nBantay Basura", function ($message) use ($volunteer, $certificate, $path) {
                $message->to($volunteer->email)->subject('Your Bantay Basura Certificate')->attach($path, ['as' => 'Bantay-Basura-Certificate.pdf', 'mime' => 'application/pdf']);
            });
            $certificate->forceFill(['email_sent_at' => now()])->save();
            return back()->with('success', 'The certificate email has been sent.');
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors(['certificate' => 'The email could not be sent. Check the application mail settings and try again.']);
        }
    }
}
