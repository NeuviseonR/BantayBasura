<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use App\Models\VolunteerPointTransaction;
use App\Models\VolunteerViolation;
use App\Services\VolunteerCertificateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountManagerAppealController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'under_review', 'awaiting_volunteer', 'approved', 'partially_approved', 'denied', 'all'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $status = $filters['status'] ?? 'pending';

        $query = SupportTicket::query()
            ->whereNotNull('volunteer_violation_id')
            ->with(['user', 'volunteerViolation.registration.drive']);

        if ($status === 'pending') {
            $query->where('status', 'open')->whereHas('volunteerViolation', fn ($q) => $q->where('status', 'appealed'));
        } elseif ($status === 'under_review') {
            $query->where('status', 'in_progress')->whereHas('volunteerViolation', fn ($q) => $q->where('status', 'appealed'));
        } elseif ($status === 'awaiting_volunteer') {
            $query->where('status', 'waiting_for_user')->whereHas('volunteerViolation', fn ($q) => $q->where('status', 'appealed'));
        } elseif (in_array($status, ['approved', 'partially_approved', 'denied'], true)) {
            $violationStatus = match ($status) {
                'approved' => 'appeal_approved',
                'partially_approved' => 'appeal_partially_approved',
                default => 'appeal_denied',
            };
            $query->whereHas('volunteerViolation', fn ($q) => $q->where('status', $violationStatus));
        } elseif ($status !== 'all') {
            $query->whereHas('volunteerViolation', fn ($q) => $q->where('status', 'appealed'));
        }

        $query->when($filters['search'] ?? null, function ($q, $search) {
            $q->where(function ($sub) use ($search) {
                $sub->where('title', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                if (preg_match('/\d+/', $search, $m)) {
                    $sub->orWhere('id', (int) $m[0])->orWhere('volunteer_violation_id', (int) $m[0]);
                }
            });
        });

        $appeals = $query->latest()->paginate(12)->withQueryString();
        $counts = [
            'pending' => SupportTicket::where('status', 'open')->whereHas('volunteerViolation', fn ($q) => $q->where('status', 'appealed'))->count(),
            'under_review' => SupportTicket::where('status', 'in_progress')->whereHas('volunteerViolation', fn ($q) => $q->where('status', 'appealed'))->count(),
            'awaiting_volunteer' => SupportTicket::where('status', 'waiting_for_user')->whereHas('volunteerViolation', fn ($q) => $q->where('status', 'appealed'))->count(),
            'approved' => VolunteerViolation::where('status', 'appeal_approved')->count(),
            'partially_approved' => VolunteerViolation::where('status', 'appeal_partially_approved')->count(),
            'denied' => VolunteerViolation::where('status', 'appeal_denied')->count(),
        ];

        return view('staff.manager.points', [
            'actor' => 'manager',
            'section' => 'points',
            'pageTitle' => 'Volunteer Point Disputes & Appeals',
            'pageDescription' => 'Review disputed point deductions, supporting information, and related Support Ticket conversations.',
            'appeals' => $appeals,
            'counts' => $counts,
            'filters' => $filters,
        ]);
    }

    public function show(SupportTicket $ticket): View
    {
        abort_unless($ticket->volunteer_violation_id, 404);
        $ticket->load(['user.barangay', 'volunteerViolation.registration.drive', 'messages.sender']);
        $violation = $ticket->volunteerViolation;
        abort_unless($violation && (int) $ticket->user_id === (int) $violation->volunteer_id, 404);

        $originalTransaction = $this->originalPenaltyQuery($violation)->latest()->first();

        $reviews = DB::table('volunteer_point_appeal_reviews')
            ->leftJoin('users', 'users.id', '=', 'volunteer_point_appeal_reviews.reviewer_id')
            ->where('volunteer_point_appeal_reviews.volunteer_violation_id', $violation->id)
            ->select('volunteer_point_appeal_reviews.*', 'users.name as reviewer_name')
            ->orderBy('volunteer_point_appeal_reviews.created_at')
            ->get();

        return view('staff.manager.appeal-show', [
            'actor' => 'manager',
            'section' => 'points',
            'pageTitle' => 'Review Point Dispute',
            'pageDescription' => 'Review the original violation and volunteer explanation before recording a formal decision.',
            'ticket' => $ticket,
            'originalTransaction' => $originalTransaction,
            'reviews' => $reviews,
        ]);
    }

    public function attachment(SupportTicket $ticket)
    {
        abort_unless($ticket->volunteer_violation_id && $ticket->attachment_path, 404);
        $violation = $ticket->volunteerViolation;
        abort_unless($violation && (int) $ticket->user_id === (int) $violation->volunteer_id, 404);
        abort_unless(Storage::disk('local')->exists($ticket->attachment_path), 404);

        return Storage::disk('local')->download(
            $ticket->attachment_path,
            $ticket->attachment_original_name ?: 'appeal-supporting-file'
        );
    }

    public function startReview(SupportTicket $ticket)
    {
        abort_unless($ticket->volunteer_violation_id, 404);
        DB::transaction(function () use ($ticket) {
            $locked = SupportTicket::query()->lockForUpdate()->findOrFail($ticket->id);
            $violation = VolunteerViolation::query()->lockForUpdate()->findOrFail($locked->volunteer_violation_id);
            abort_unless($violation->status === 'appealed', 422, 'This appeal has already received a final decision.');
            abort_unless($locked->status === 'open' || $locked->status === 'in_progress', 422, 'This appeal is awaiting a volunteer response.');
            $locked->update(['status' => 'in_progress']);
            \App\Models\SupportTicketActivityLog::create(['ticket_id'=>$locked->id,'actor_id'=>auth()->id(),'action'=>'appeal_review_started','details'=>'Account & Support Manager started reviewing the volunteer penalty appeal.','created_at'=>now()]);
        });

        return back()->with('success', 'The appeal has been marked as under review.');
    }

    public function requestInformation(Request $request, SupportTicket $ticket)
    {
        abort_unless($ticket->volunteer_violation_id, 404);
        $data = $request->validate(['message' => ['required', 'string', 'min:10', 'max:3000']]);

        DB::transaction(function () use ($ticket, $data) {
            $locked = SupportTicket::query()->lockForUpdate()->findOrFail($ticket->id);
            $violation = VolunteerViolation::query()->lockForUpdate()->findOrFail($locked->volunteer_violation_id);
            abort_unless($violation->status === 'appealed', 422, 'This appeal has already received a final decision.');
            abort_unless((int) $locked->user_id === (int) $violation->volunteer_id, 404);

            SupportTicketMessage::create([
                'ticket_id' => $locked->id,
                'sender_id' => auth()->id(),
                'sender_role' => auth()->user()->role,
                'body' => trim($data['message']),
            ]);
            $locked->first_response_at ??= now();
            $locked->update(['status' => 'waiting_for_user', 'first_response_at' => $locked->first_response_at]);
            \App\Models\SupportTicketActivityLog::create(['ticket_id'=>$locked->id,'actor_id'=>auth()->id(),'action'=>'appeal_information_requested','details'=>'Additional information requested through the volunteer appeal workflow.','created_at'=>now()]);
        });

        return back()->with('success', 'Your request for additional information has been sent to the volunteer.');
    }

    private function originalPenaltyQuery(VolunteerViolation $violation)
    {
        $query = VolunteerPointTransaction::query()
            ->where('volunteer_id', $violation->volunteer_id)
            ->where('type', 'penalty')
            ->where('points', '<', 0);

        if (Schema::hasColumn('volunteer_point_transactions', 'violation_id')) {
            $linked = (clone $query)->where('violation_id', $violation->id);
            if ($linked->exists()) {
                return $linked;
            }
        }

        if ($violation->registration_id) {
            return $query->where('registration_id', $violation->registration_id);
        }

        return $query->whereRaw('1 = 0');
    }

    public function decide(Request $request, SupportTicket $ticket, VolunteerCertificateService $certificates)
    {
        abort_unless($ticket->volunteer_violation_id, 404);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'partial', 'deny'])],
            'reason' => ['required', 'string', 'min:10', 'max:1500'],
            'points_to_restore' => ['nullable', 'integer', 'min:1'],
        ]);

        $result = DB::transaction(function () use ($ticket, $data) {
            $lockedTicket = SupportTicket::query()->lockForUpdate()->findOrFail($ticket->id);
            $violation = VolunteerViolation::query()->lockForUpdate()->findOrFail($lockedTicket->volunteer_violation_id);
            abort_unless((int) $lockedTicket->user_id === (int) $violation->volunteer_id, 404);
            abort_unless($violation->status === 'appealed', 422, 'This appeal has already received a final decision.');

            $volunteer = User::query()->lockForUpdate()->findOrFail($violation->volunteer_id);
            $deducted = max(0, (int) $violation->points_deducted);
            $originalPenalty = $this->originalPenaltyQuery($violation)->lockForUpdate()->latest()->first();
            abort_unless(
                $deducted === 0 || ($originalPenalty && abs((int) $originalPenalty->points) === $deducted),
                422,
                'The original point deduction could not be verified. Check Volunteer Records & Points before deciding.'
            );
            $restore = match ($data['decision']) {
                'approve' => $deducted,
                'partial' => (int) ($data['points_to_restore'] ?? 0),
                default => 0,
            };
            if ($data['decision'] === 'partial') {
                abort_unless($restore > 0 && $restore < $deducted, 422, 'A partial approval must restore at least 1 point and fewer than the original deduction.');
            }

            if ($restore > 0) {
                $volunteer->volunteer_points = (int) $volunteer->volunteer_points + $restore;
                $volunteer->save();
                $transactionData = [
                    'volunteer_id' => $volunteer->id,
                    'registration_id' => $violation->registration_id,
                    'points' => $restore,
                    'type' => 'appeal_reversal',
                    'description' => 'Point restoration for approved appeal of violation #' . $violation->id . ': ' . trim($data['reason']),
                    'balance_after' => $volunteer->volunteer_points,
                ];
                if (Schema::hasColumn('volunteer_point_transactions', 'created_by')) {
                    $transactionData['created_by'] = auth()->id();
                }
                if (Schema::hasColumn('volunteer_point_transactions', 'violation_id')) {
                    $transactionData['violation_id'] = $violation->id;
                }
                if (Schema::hasColumn('volunteer_point_transactions', 'adjustment_reason')) {
                    $transactionData['adjustment_reason'] = trim($data['reason']);
                }
                VolunteerPointTransaction::create($transactionData);
            }

            $status = match ($data['decision']) {
                'approve' => 'appeal_approved',
                'partial' => 'appeal_partially_approved',
                default => 'appeal_denied',
            };
            $violation->update(['status' => $status]);
            DB::table('volunteer_point_appeal_reviews')->insert([
                'volunteer_violation_id' => $violation->id,
                'support_ticket_id' => $lockedTicket->id,
                'reviewer_id' => auth()->id(),
                'decision' => $data['decision'],
                'reason' => trim($data['reason']),
                'points_restored' => $restore,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $lockedTicket->first_response_at ??= now();
            $lockedTicket->update(['status' => 'resolved', 'resolved_at' => now(), 'first_response_at' => $lockedTicket->first_response_at]);
            \App\Models\SupportTicketActivityLog::create(['ticket_id'=>$lockedTicket->id,'actor_id'=>auth()->id(),'action'=>'appeal_decided','details'=>'Volunteer penalty appeal received a formal decision.','created_at'=>now()]);

            return ['email' => $volunteer->email, 'restore' => $restore, 'decision' => $data['decision'], 'volunteer_id' => $volunteer->id];
        });

        if ($result['restore'] > 0) {
            $restoredVolunteer = User::find($result['volunteer_id']);
            if ($restoredVolunteer) {
                $certificates->awardIfNew($restoredVolunteer);
            }
        }

        $decisionLabel = match ($result['decision']) {
            'approve' => 'approved',
            'partial' => 'partially approved',
            default => 'denied',
        };
        try {
            Mail::raw(
                "Your volunteer point dispute has been {$decisionLabel}.\nPoints restored: {$result['restore']}\nManager's reason: {$data['reason']}",
                function ($message) use ($result) {
                    $message->to($result['email'])->subject('Bantay Basura – Point Dispute Decision');
                }
            );
        } catch (\Throwable $exception) {
            report($exception);
        }

        return redirect()->route('account-manager.appeals.show', $ticket)
            ->with('success', 'The appeal decision has been recorded. Any approved restoration was added as a new point transaction.');
    }
}
