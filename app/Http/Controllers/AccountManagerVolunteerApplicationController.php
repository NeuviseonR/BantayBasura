<?php

namespace App\Http\Controllers;

use App\Models\VolunteerApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AccountManagerVolunteerApplicationController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $applications = VolunteerApplication::query()
            ->with(['user.barangay', 'reviewer'])
            ->when($filters['status'] ?? 'pending', fn ($query, $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->whereHas('user', function ($users) use ($search) {
                    $users->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $counts = [
            'pending' => VolunteerApplication::where('status', 'pending')->count(),
            'approved' => VolunteerApplication::where('status', 'approved')->count(),
            'rejected' => VolunteerApplication::where('status', 'rejected')->count(),
        ];

        return view('staff.manager.applications', [
            'actor' => 'manager',
            'section' => 'applications',
            'pageTitle' => 'Volunteer Applications',
            'applications' => $applications,
            'counts' => $counts,
            'filters' => $filters,
        ]);
    }

    public function show(VolunteerApplication $application)
    {
        $application->load(['user.barangay', 'reviewer']);

        return view('staff.manager.application-show', [
            'actor' => 'manager',
            'section' => 'applications',
            'pageTitle' => 'Review Volunteer Application',
            'application' => $application,
        ]);
    }

    public function idDocument(VolunteerApplication $application, string $side)
    {
        abort_unless(in_array($side, ['front', 'back'], true), 404);

        $path = $side === 'front' ? $application->id_front_path : $application->id_back_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $fullPath = Storage::disk('local')->path($path);
        $mime = Storage::disk('local')->mimeType($path) ?: 'application/octet-stream';

        return response()->file($fullPath, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function review(Request $request, VolunteerApplication $application)
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'review_notes' => [
                Rule::requiredIf(fn () => $request->input('decision') === 'reject'),
                'nullable', 'string', 'min:10', 'max:1000',
            ],
        ], [
            'review_notes.required' => 'Please provide a clear reason when rejecting an application.',
            'review_notes.min' => 'Please provide at least 10 characters explaining the rejection.',
        ]);

        DB::transaction(function () use ($application, $data) {
            $lockedApplication = VolunteerApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->id);

            abort_unless($lockedApplication->status === 'pending', 422, 'This application has already been reviewed.');

            $applicant = $lockedApplication->user()->lockForUpdate()->firstOrFail();
            abort_unless($applicant->role === 'resident', 422, 'This application no longer belongs to a resident account.');

            if ($data['decision'] === 'approve') {
                $applicant->forceFill(['role' => 'volunteer'])->save();
            }

            $lockedApplication->update([
                'status' => $data['decision'] === 'approve' ? 'approved' : 'rejected',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_notes' => trim((string) ($data['review_notes'] ?? '')) ?: null,
            ]);
        });

        return redirect()
            ->route('account-manager.applications.show', $application)
            ->with('success', 'The volunteer application has been ' . ($data['decision'] === 'approve' ? 'approved' : 'rejected') . '.');
    }
}
