<?php

namespace App\Http\Controllers;

use App\Models\AccountVerificationCase;
use App\Models\AccountVerificationEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountManagerAccountController extends Controller
{
    private const ROLES = ['resident', 'volunteer'];

    public function index(Request $request): View|StreamedResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(['all', ...self::ROLES])],
            'email_status' => ['nullable', Rule::in(['all', 'verified', 'unverified'])],
            'review_status' => ['nullable', Rule::in(['all', 'none', 'active', 'closed'])],
            'barangay' => ['nullable', 'integer', 'exists:barangays,id'],
            'registered_from' => ['nullable', 'date'],
            'registered_to' => ['nullable', 'date'],
        ]);

        if (!empty($filters['registered_from']) && !empty($filters['registered_to']) && strtotime($filters['registered_to']) < strtotime($filters['registered_from'])) {
            throw ValidationException::withMessages(['registered_to' => 'The end date must be on or after the start date.']);
        }

        $query = User::query()->whereIn('role', self::ROLES)->with('barangay')
            ->withCount(['wasteReports', 'volunteerApplications', 'supportTickets'])
            ->withCount(['accountVerificationCases as active_review_count' => fn ($q) => $q->whereIn('status', ['pending', 'needs_information'])]);
        $this->applyFilters($query, $filters);

        if ($request->boolean('export')) {
            $users = $query->orderBy('name')->get();
            return response()->streamDownload(function () use ($users) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Account ID', 'Name', 'Email', 'Role', 'Barangay', 'Email verification', 'Registered at']);
                foreach ($users as $user) {
                    $row = [$user->id, $user->name, $user->email, $user->role, $user->barangay?->name ?? '', $user->email_verified_at ? 'Verified' : 'Unverified', $user->created_at?->toDateTimeString()];
                    $row = array_map(fn ($value) => is_string($value) && preg_match('/^[\s]*[=+@\-]/u', $value) ? "'" . $value : $value, $row);
                    fputcsv($out, $row);
                }
                fclose($out);
            }, 'bantay-basura-account-directory-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $accounts = $query->orderByDesc('created_at')->paginate(15)->withQueryString();
        $counts = [
            'total' => User::whereIn('role', self::ROLES)->count(),
            'verified' => User::whereIn('role', self::ROLES)->whereNotNull('email_verified_at')->count(),
            'unverified' => User::whereIn('role', self::ROLES)->whereNull('email_verified_at')->count(),
            'under_review' => AccountVerificationCase::whereIn('status', ['pending', 'needs_information'])->whereHas('user', fn ($q) => $q->whereIn('role', self::ROLES))->distinct('user_id')->count('user_id'),
        ];

        return view('staff.manager.account-directory', [
            'actor' => 'manager', 'section' => 'accounts', 'pageTitle' => 'Account Directory',
            'accounts' => $accounts, 'counts' => $counts, 'filters' => $filters,
            'barangays' => \App\Models\Barangay::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(User $user): View
    {
        abort_unless(in_array($user->role, self::ROLES, true), 404);
        $user->loadCount(['wasteReports', 'volunteerApplications', 'supportTickets', 'cleanupRegistrations', 'pointTransactions']);
        $user->load([
            'barangay',
            'wasteReports' => fn ($q) => $q->latest()->limit(8),
            'volunteerApplications' => fn ($q) => $q->latest()->limit(5),
            'supportTickets' => fn ($q) => $q->latest()->limit(8),
            'accountVerificationCases' => fn ($q) => $q->with(['flagger', 'reviewer', 'events.actor'])->latest(),
            'cleanupRegistrations' => fn ($q) => $q->with('drive')->latest()->limit(8),
            'pointTransactions' => fn ($q) => $q->latest()->limit(8),
        ]);
        $activeCase = $user->accountVerificationCases->first(fn ($case) => in_array($case->status, ['pending', 'needs_information'], true));
        return view('staff.manager.account-directory-show', [
            'actor' => 'manager', 'section' => 'accounts', 'pageTitle' => 'Account Profile',
            'account' => $user, 'activeCase' => $activeCase,
            'reasonLabels' => ['possible_duplicate' => 'Possible duplicate', 'inconsistent_information' => 'Inconsistent information', 'suspicious_activity' => 'Suspicious activity', 'verification_request' => 'Verification request', 'administrator_referral' => 'Administrator referral', 'other' => 'Other concern'],
            'statusLabels' => ['pending' => 'Pending review', 'needs_information' => 'Information requested', 'verified' => 'Review passed', 'rejected' => 'Review declined'],
        ]);
    }

    public function flag(Request $request, User $user)
    {
        abort_unless(in_array($user->role, self::ROLES, true), 404);
        $data = $request->validate([
            'reason' => ['required', Rule::in(['possible_duplicate', 'inconsistent_information', 'suspicious_activity', 'verification_request', 'administrator_referral', 'other'])],
            'priority' => ['required', Rule::in(['normal', 'high', 'urgent'])],
            'details' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        DB::transaction(function () use ($user, $data) {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            if (!$lockedUser->email_verified_at) {
                throw ValidationException::withMessages(['review' => 'Email verification must be completed before this account can be referred for manual review.']);
            }
            if (AccountVerificationCase::where('user_id', $lockedUser->id)->whereIn('status', ['pending', 'needs_information'])->exists()) {
                throw ValidationException::withMessages(['review' => 'This account already has an active verification case. Open the existing case to continue its review.']);
            }
            $case = AccountVerificationCase::create([
                'user_id' => $lockedUser->id, 'reason' => $data['reason'], 'priority' => $data['priority'],
                'details' => trim($data['details']), 'source' => 'manager_flag', 'flagged_by' => auth()->id(), 'status' => 'pending',
            ]);
            AccountVerificationEvent::create([
                'account_verification_case_id' => $case->id, 'actor_id' => auth()->id(), 'event_type' => 'case_created',
                'to_status' => 'pending', 'message' => 'Account flagged for additional review: ' . str_replace('_', ' ', $data['reason']),
            ]);
        });

        return redirect()->route('account-manager.accounts.show', $user)->with('success', 'The account was added to the verification queue. Account access was not changed.');
    }

    private function applyFilters($query, array $filters): void
    {
        if (($filters['role'] ?? 'all') !== 'all') $query->where('role', $filters['role']);
        if (($filters['email_status'] ?? 'all') === 'verified') $query->whereNotNull('email_verified_at');
        if (($filters['email_status'] ?? 'all') === 'unverified') $query->whereNull('email_verified_at');
        if (!empty($filters['barangay'])) $query->where('barangay_id', $filters['barangay']);
        if (!empty($filters['registered_from'])) $query->whereDate('created_at', '>=', $filters['registered_from']);
        if (!empty($filters['registered_to'])) $query->whereDate('created_at', '<=', $filters['registered_to']);
        if (($filters['review_status'] ?? 'all') === 'none') $query->whereDoesntHave('accountVerificationCases');
        if (($filters['review_status'] ?? 'all') === 'active') $query->whereHas('accountVerificationCases', fn ($q) => $q->whereIn('status', ['pending', 'needs_information']));
        if (($filters['review_status'] ?? 'all') === 'closed') $query->whereHas('accountVerificationCases')->whereDoesntHave('accountVerificationCases', fn ($q) => $q->whereIn('status', ['pending', 'needs_information']));
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")
                ->orWhere('id', ctype_digit($search) ? (int) $search : -1));
        }
    }
}
