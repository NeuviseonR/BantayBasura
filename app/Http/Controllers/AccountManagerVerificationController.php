<?php

namespace App\Http\Controllers;

use App\Models\AccountVerificationCase;
use App\Models\AccountVerificationEvent;
use App\Models\User;
use App\Notifications\AccountVerificationStatusNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountManagerVerificationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', 'pending', 'needs_information', 'verified', 'rejected'])],
            'priority' => ['nullable', Rule::in(['all', 'normal', 'high', 'urgent'])],
        ]);

        $query = AccountVerificationCase::query()->with(['user.barangay', 'flagger', 'reviewer']);
        $query->when(($filters['status'] ?? 'pending') !== 'all', fn ($q) => $q->where('status', $filters['status'] ?? 'pending'));
        $query->when(($filters['priority'] ?? 'all') !== 'all', fn ($q) => $q->where('priority', $filters['priority']))
            ->when($filters['search'] ?? null, function ($q, string $search) {
                $q->where(function ($cases) use ($search) {
                    $cases->where('reason', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($users) => $users->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            });

        $cases = $query->latest()->paginate(12)->withQueryString();
        $counts = [
            'pending' => AccountVerificationCase::where('status', 'pending')->count(),
            'needs_information' => AccountVerificationCase::where('status', 'needs_information')->count(),
            'verified' => AccountVerificationCase::where('status', 'verified')->count(),
            'rejected' => AccountVerificationCase::where('status', 'rejected')->count(),
        ];

        $eligibleUsers = User::query()
            ->whereIn('role', ['resident', 'volunteer'])
            ->whereNotNull('email_verified_at')
            ->orderBy('name')
            ->limit(300)
            ->get(['id', 'name', 'email', 'role', 'email_verified_at']);

        return view('staff.manager.accounts', [
            'actor' => 'manager', 'section' => 'verification', 'pageTitle' => 'Account Verification',
            'cases' => $cases, 'counts' => $counts, 'filters' => $filters, 'eligibleUsers' => $eligibleUsers,
        ]);
    }

    public function show(AccountVerificationCase $verificationCase): View
    {
        $verificationCase->load(['user.barangay', 'flagger', 'reviewer', 'events.actor']);

        return view('staff.manager.account-verification-show', [
            'actor' => 'manager', 'section' => 'verification', 'pageTitle' => 'Review Account',
            'verificationCase' => $verificationCase,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('role', ['resident', 'volunteer'])->whereNotNull('email_verified_at'))],
            'reason' => ['required', Rule::in(['possible_duplicate', 'inconsistent_information', 'suspicious_activity', 'verification_request', 'administrator_referral', 'other'])],
            'priority' => ['required', Rule::in(['normal', 'high', 'urgent'])],
            'details' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        DB::transaction(function () use ($data) {
            $user = User::query()->lockForUpdate()->findOrFail($data['user_id']);
            $activeExists = AccountVerificationCase::where('user_id', $user->id)
                ->whereIn('status', ['pending', 'needs_information'])->exists();

            if ($activeExists) {
                throw ValidationException::withMessages(['user_id' => 'This account already has an active verification case.']);
            }

            $case = AccountVerificationCase::create([
                'user_id' => $user->id,
                'reason' => $data['reason'],
                'priority' => $data['priority'],
                'details' => trim($data['details']),
                'source' => 'manager_flag',
                'flagged_by' => auth()->id(),
                'status' => 'pending',
            ]);

            AccountVerificationEvent::create([
                'account_verification_case_id' => $case->id,
                'actor_id' => auth()->id(),
                'event_type' => 'case_created',
                'to_status' => 'pending',
                'message' => 'Account flagged for additional review: ' . str_replace('_', ' ', $data['reason']),
            ]);
        });

        return redirect()->route('account-manager.verification')->with('success', 'The account has been added to the verification queue.');
    }

    public function update(Request $request, AccountVerificationCase $verificationCase)
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['verified', 'needs_information', 'rejected'])],
            'review_notes' => ['required', 'string', 'min:10', 'max:2000'],
            'requested_information' => [Rule::requiredIf(fn () => $request->input('decision') === 'needs_information'), 'nullable', 'string', 'min:10', 'max:1500'],
            'finding' => [Rule::requiredIf(fn () => in_array($request->input('decision'), ['verified', 'rejected'], true)), 'nullable', Rule::in(['no_issue', 'violation_confirmed'])],
        ], [
            'review_notes.required' => 'Please document the reason for this decision.',
            'requested_information.required' => 'Explain what information the user needs to provide.',
        ]);

        DB::transaction(function () use ($verificationCase, $data) {
            $case = AccountVerificationCase::query()->lockForUpdate()->findOrFail($verificationCase->id);
            abort_unless(in_array($case->status, ['pending', 'needs_information'], true), 422, 'This verification case is already closed.');

            $oldStatus = $case->status;
            $case->update([
                'status' => $data['decision'],
                'reviewer_id' => auth()->id(),
                'review_notes' => trim($data['review_notes']),
                'requested_information' => $data['decision'] === 'needs_information' ? trim($data['requested_information']) : null,
                'reviewed_at' => now(),
                'finding' => $data['decision'] === 'needs_information' ? null : ($data['finding'] ?? 'no_issue'),
            ]);

            AccountVerificationEvent::create([
                'account_verification_case_id' => $case->id,
                'actor_id' => auth()->id(),
                'event_type' => 'review_decision',
                'from_status' => $oldStatus,
                'to_status' => $data['decision'],
                'message' => trim($data['review_notes']) . ($data['decision'] === 'needs_information' ? '' : ' | Finding: ' . str_replace('_', ' ', $data['finding'] ?? 'no_issue')),
            ]);
        });

        $verificationCase->load('user');
        if ($verificationCase->user) {
            try {
                $verificationCase->user->notify(new AccountVerificationStatusNotification($verificationCase->fresh(), $data['decision']));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return redirect()->route('account-manager.verification.show', $verificationCase)
            ->with('success', 'The verification decision has been recorded. The resident account access was not changed.');
    }
}
