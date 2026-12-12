<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\SupportTicketAssignment;
use App\Models\SupportTicketActivityLog;
use App\Models\SupportTicketInternalMessage;
use App\Models\SupportTicketInternalNote;
use App\Models\SupportTicketMessage;
use App\Models\User;
use App\Support\TicketTextFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffTicketController extends Controller
{
    public function managerIndex(Request $request)
    {
        $filters = $request->validate(['search'=>'nullable|string|max:100','status'=>['nullable',Rule::in(['open','under_review','forwarded','in_progress','waiting_for_user','resolved','closed'])],'category'=>['nullable',Rule::in(array_keys(config('ticketing.categories', [])))],'priority'=>['nullable',Rule::in(['low','normal','high'])],'sort'=>['nullable',Rule::in(['newest','oldest'])]]);
        $query = SupportTicket::with(['user.barangay','barangay','assignments.recipient'])
            ->when($filters['search'] ?? null, function($q,$v){ $q->where(function($w) use($v){ $w->where('title','like',"%$v%")->orWhere('description','like',"%$v%"); if(preg_match('/(?:BB[- ]?TKT[- ]?)?#?0*(\d+)$/i',trim($v),$m)) $w->orWhere('id',(int)$m[1]); }); })
            ->when($filters['status'] ?? null, fn($q,$v)=>$q->where('status',$v))
            ->when($filters['category'] ?? null, fn($q,$v)=>$q->where('category',$v))
            ->when($filters['priority'] ?? null, fn($q,$v)=>$q->where('priority',$v))
            ->orderBy('created_at',($filters['sort'] ?? 'newest') === 'oldest' ? 'asc':'desc');
        $tickets = $query->paginate(12)->withQueryString();
        $counts = ['open'=>SupportTicket::where('status','open')->count(),'in_progress'=>SupportTicket::whereIn('status',['under_review','in_progress'])->count(),'forwarded'=>SupportTicketAssignment::whereNull('returned_at')->whereHas('ticket',fn($q)=>$q->whereIn('status',config('ticketing.active_statuses')))->distinct('ticket_id')->count('ticket_id'),'waiting'=>SupportTicket::where('status','waiting_for_user')->count()];
        return view('staff.manager.tickets', ['tickets'=>$tickets,'filters'=>$filters,'counts'=>$counts,'actor'=>'manager','section'=>'tickets','pageTitle'=>'Ticket Center']);
    }

    public function managerExport()
    {
        $tickets=SupportTicket::with(['user','barangay'])->latest()->get();
        return response()->streamDownload(function() use($tickets){
            $output=fopen('php://output','w');
            fputcsv($output,['Ticket Reference','Submitted By','Role','Category','Barangay','Priority','Status','Submitted At','First Response At','Resolved At']);
            $safeCell=fn($value)=>is_string($value) && preg_match('/^[=+@\-]/',$value) ? "'".$value : $value;
            foreach($tickets as $ticket) fputcsv($output,array_map($safeCell,[$ticket->reference,$ticket->user?->name ?? 'Deleted account',$ticket->user?->role ?? '',$ticket->category_label,$ticket->barangay?->name ?? 'Not assigned',$ticket->priority ?? 'normal',$ticket->staff_status_label,$ticket->created_at?->toDateTimeString(),$ticket->first_response_at?->toDateTimeString(),$ticket->resolved_at?->toDateTimeString()]));
            fclose($output);
        },'bantay-basura-support-tickets.csv',['Content-Type'=>'text/csv; charset=UTF-8']);
    }

    public function managerShow(SupportTicket $ticket)
    {
        $ticket->load(['user.barangay','barangay','messages.sender','assignments.recipient','assignments.assigner','internalMessages.sender','internalNotes.author','activityLogs.actor','wasteReport','volunteerViolation']);
        $leaders = User::whereIn('role',['leader','barangay_leader'])->where('barangay_id',$ticket->barangay_id)->orderBy('name')->get();
        $similarTickets = SupportTicket::where('user_id',$ticket->user_id)->where('id','!=',$ticket->id)->where('category',$ticket->category)->where('created_at','>=',now()->subDays(30))->latest()->limit(5)->get();
        return view('staff.manager.ticket-show', ['ticket'=>$ticket,'leaders'=>$leaders,'similarTickets'=>$similarTickets,'actor'=>'manager','section'=>'tickets','pageTitle'=>$ticket->reference]);
    }

    public function leaderIndex(Request $request)
    {
        $leader = $request->user();
        abort_unless($leader->barangay_id,403,'Your account must be assigned to a barangay.');
        $filters=$request->validate(['search'=>'nullable|string|max:100','status'=>['nullable',Rule::in(['open','under_review','forwarded','in_progress','waiting_for_user','resolved','closed'])],'priority'=>['nullable',Rule::in(['low','normal','high'])]]);
        $activeIds = SupportTicketAssignment::where('recipient_id',$leader->id)->whereNull('returned_at')->select('ticket_id');
        $tickets = SupportTicket::with(['user','assignments.recipient'])
            ->where('barangay_id',$leader->barangay_id)->whereIn('id',$activeIds)
            ->when($filters['status'] ?? null,fn($q,$v)=>$q->where('status',$v),fn($q)=>$q->whereIn('status',config('ticketing.active_statuses'))) 
            ->when($filters['priority'] ?? null,fn($q,$v)=>$q->where('priority',$v))
            ->when($filters['search'] ?? null,function($q,$v){$q->where(function($w)use($v){$w->where('title','like',"%$v%")->orWhere('description','like',"%$v%");if(preg_match('/(?:BB[- ]?TKT[- ]?)?#?0*(\d+)$/i',trim($v),$m))$w->orWhere('id',(int)$m[1]);});})
            ->latest()->paginate(12)->withQueryString();
        return view('barangay.tickets.index',compact('tickets','filters'));
    }

    private function assertLeaderAccess(User $leader, SupportTicket $ticket): SupportTicketAssignment
    {
        abort_unless($leader->barangay_id && (int)$leader->barangay_id === (int)$ticket->barangay_id,404);
        $assignment = $ticket->assignments()->where('recipient_id',$leader->id)->whereNull('returned_at')->latest('assigned_at')->first();
        abort_unless($assignment,404);
        return $assignment;
    }

    public function leaderShow(Request $request, SupportTicket $ticket)
    {
        $assignment = $this->assertLeaderAccess($request->user(),$ticket);
        $ticket->load(['user','barangay','messages.sender','assignments.recipient','internalMessages.sender','internalNotes.author','activityLogs.actor','wasteReport']);
        return view('barangay.tickets.show',compact('ticket','assignment'));
    }

    public function updatePriority(Request $request, SupportTicket $ticket)
    {
        $data=$request->validate(['priority'=>['required',Rule::in(['low','normal','high'])]]);
        $previous=$ticket->priority ?? 'normal';
        $ticket->update(['priority'=>$data['priority']]);
        $this->log($ticket,$request->user(),'priority_changed','Ticket priority changed from '.$previous.' to '.$data['priority'].'.',['previous'=>$previous,'current'=>$data['priority']]);
        return back()->with('success','Ticket priority updated.');
    }

    public function startReview(Request $request, SupportTicket $ticket)
    {
        abort_unless(!$ticket->volunteer_violation_id,403,'Use the dedicated Volunteer Point Disputes & Appeals workflow for penalty appeals.');
        if ($ticket->status === 'open') {
            $ticket->update(['status'=>'under_review']);
            $this->log($ticket,$request->user(),'review_started','Account & Support Manager started reviewing the ticket.');
        }
        return back()->with('success','Ticket marked as under review.');
    }

    public function forward(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate(['assignment_type'=>['required',Rule::in(['individual','all'])],'leader_id'=>['nullable','required_if:assignment_type,individual','integer','exists:users,id'],'coordinator_id'=>['nullable','integer','exists:users,id'],'reason'=>'required|string|min:5|max:1500','instructions'=>'nullable|string|max:1500','priority'=>['required',Rule::in(['low','normal','high'])]]);
        abort_unless(!$ticket->volunteer_violation_id,403,'Volunteer penalty appeals must remain within the Account & Support Manager appeal workflow.');
        abort_unless(!in_array($ticket->status,['resolved','closed'],true),422,'Resolved or closed tickets cannot be forwarded.');
        abort_unless($ticket->barangay_id,422,'The ticket owner does not have a barangay assigned.');
        $leaders = User::whereIn('role',['leader','barangay_leader'])->where('barangay_id',$ticket->barangay_id);
        if ($data['assignment_type']==='individual') $leaders->whereKey($data['leader_id']);
        $recipients = $leaders->get();
        if ($recipients->isEmpty()) throw ValidationException::withMessages(['leader_id'=>'No eligible Barangay Leader is assigned to this barangay.']);
        $coordinatorId = $data['assignment_type']==='individual' ? $recipients->first()->id : ($data['coordinator_id'] ?? $recipients->first()->id);
        abort_unless($recipients->contains('id',(int)$coordinatorId),422,'The response coordinator must be one of the assigned leaders.');
        DB::transaction(function() use($ticket,$request,$data,$recipients,$coordinatorId){
            $ticket=SupportTicket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            $ticket->update(['status'=>'forwarded','priority'=>$data['priority']]);
            $ticket->assignments()->whereNull('returned_at')->update(['returned_at'=>now(),'return_reason'=>'Superseded by a new assignment.']);
            foreach($recipients as $recipient) SupportTicketAssignment::create(['ticket_id'=>$ticket->id,'assigned_by'=>$request->user()->id,'recipient_id'=>$recipient->id,'barangay_id'=>$ticket->barangay_id,'assignment_type'=>$data['assignment_type'],'forwarding_reason'=>$data['reason'],'instructions'=>$data['instructions'] ?? null,'is_coordinator'=>$recipient->id==$coordinatorId,'assigned_at'=>now()]);
            $this->log($ticket,$request->user(),'forwarded','Forwarded to '.($data['assignment_type']==='all'?'all eligible Barangay Leaders':'one Barangay Leader').'.',['recipient_ids'=>$recipients->pluck('id')->all(),'assignment_type'=>$data['assignment_type']]);
        });
        return back()->with('success','Ticket forwarded successfully to the selected Barangay Leader recipient(s).');
    }

    public function publicReply(Request $request, SupportTicket $ticket, TicketTextFilter $filter, bool $leader = false)
    {
        if(!$leader) abort_unless(!$ticket->volunteer_violation_id,403,'Use the dedicated Volunteer Point Disputes & Appeals workflow for penalty appeals.');
        if($leader) {
            $assignment=$this->assertLeaderAccess($request->user(),$ticket);
            if($assignment->assignment_type==='all') abort_unless($assignment->is_coordinator,403,'Only the designated response coordinator can send the official group response.');
        }
        abort_unless(!in_array($ticket->status,['resolved','closed'],true),422,'This ticket is resolved or closed and no longer accepts replies.');
        $data=$request->validate(['body'=>'required|string|min:2|max:3000']);
        if($filter->containsBannedWords($data['body'])) throw ValidationException::withMessages(['body'=>'Please revise the message before sending.']);
        DB::transaction(function()use($ticket,$request,$data,$leader){
            $locked=SupportTicket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            SupportTicketMessage::create(['ticket_id'=>$locked->id,'sender_id'=>$request->user()->id,'sender_role'=>$request->user()->role,'body'=>trim($data['body'])]);
            $locked->first_response_at ??= now();
            if(in_array($locked->status,['open','under_review','waiting_for_user'],true) || $leader) $locked->status='in_progress';
            $locked->save();
            $this->log($locked,$request->user(),'public_reply','An official ticket response was sent.');
        });
        return back()->with('success','Your response has been sent to the ticket conversation.');
    }

    public function managerReply(Request $request, SupportTicket $ticket, TicketTextFilter $filter) { return $this->publicReply($request,$ticket,$filter,false); }
    public function leaderReply(Request $request, SupportTicket $ticket, TicketTextFilter $filter) { return $this->publicReply($request,$ticket,$filter,true); }

    public function internalMessage(Request $request, SupportTicket $ticket)
    {
        abort_unless(!in_array($ticket->status,['resolved','closed'],true),422,'The ticket is resolved or closed; its internal discussion is read-only.');
        $user=$request->user();
        $isManager=in_array($user->role,['account_manager','admin'],true);
        if(!$isManager) $this->assertLeaderAccess($user,$ticket);
        $hasGroupAssignment=$ticket->assignments()->where('assignment_type','all')->whereNull('returned_at')->exists();
        abort_unless($hasGroupAssignment && ($isManager || $ticket->assignments()->where('assignment_type','all')->where('recipient_id',$user->id)->whereNull('returned_at')->exists()),403,'Private group discussion is only available to the manager and currently assigned leaders on group-assigned tickets.');
        $data=$request->validate(['body'=>'required|string|min:2|max:3000']);
        SupportTicketInternalMessage::create(['ticket_id'=>$ticket->id,'sender_id'=>$user->id,'body'=>trim($data['body'])]);
        $this->log($ticket,$user,'internal_message','A private staff discussion message was added.');
        return back()->with('success','Internal discussion message sent.');
    }

    public function addNote(Request $request, SupportTicket $ticket)
    {
        $user=$request->user(); if(!in_array($user->role,['account_manager','admin'],true)) $this->assertLeaderAccess($user,$ticket);
        $data=$request->validate(['body'=>'required|string|min:2|max:3000']);
        SupportTicketInternalNote::create(['ticket_id'=>$ticket->id,'author_id'=>$user->id,'body'=>trim($data['body'])]);
        $this->log($ticket,$user,'internal_note','An internal staff note was added.');
        return back()->with('success','Internal note saved.');
    }

    public function requestInformation(Request $request, SupportTicket $ticket)
    {
        abort_unless(!$ticket->volunteer_violation_id,403,'Use the dedicated Volunteer Point Disputes & Appeals workflow for penalty appeals.');
        if(in_array($request->user()->role,['leader','barangay_leader'],true)) {
            $assignment=$this->assertLeaderAccess($request->user(),$ticket);
            if($assignment->assignment_type==='all') abort_unless($assignment->is_coordinator,403,'Only the response coordinator can send an official information request.');
        }
        abort_unless(!in_array($ticket->status,['resolved','closed'],true),422,'This ticket is already resolved or closed.');
        $data=$request->validate(['body'=>'required|string|min:5|max:3000']);
        SupportTicketMessage::create(['ticket_id'=>$ticket->id,'sender_id'=>$request->user()->id,'sender_role'=>$request->user()->role,'body'=>trim($data['body'])]);
        $ticket->first_response_at ??= now();
        $ticket->update(['status'=>'waiting_for_user','first_response_at'=>$ticket->first_response_at]);
        $this->log($ticket,$request->user(),'information_requested','Additional information was requested from the ticket owner.');
        return back()->with('success','The resident or volunteer has been asked for more information.');
    }

    public function resolve(Request $request, SupportTicket $ticket)
    {
        abort_unless(!in_array($ticket->status,['resolved','closed'],true),422,'This ticket is already resolved or closed.');
        abort_unless(!$ticket->volunteer_violation_id,403,'Use the dedicated Volunteer Point Disputes & Appeals workflow for penalty appeals.');
        $data=$request->validate(['resolution_summary'=>'required|string|min:5|max:2000']);
        if(in_array($request->user()->role,['leader','barangay_leader'],true)) {
            $assignment=$this->assertLeaderAccess($request->user(),$ticket);
            if($assignment->assignment_type==='all') abort_unless($assignment->is_coordinator,403,'Only the designated response coordinator can finalize the group response.');
        }
        $firstResponseAt=$ticket->first_response_at ?? now();
        $ticket->update(['status'=>'resolved','resolution_summary'=>trim($data['resolution_summary']),'resolved_at'=>now(),'first_response_at'=>$firstResponseAt]);
        SupportTicketMessage::create(['ticket_id'=>$ticket->id,'sender_id'=>$request->user()->id,'sender_role'=>$request->user()->role,'body'=>'Resolution summary: '.trim($data['resolution_summary'])]);
        $this->log($ticket,$request->user(),'resolved','Ticket marked as resolved.');
        return back()->with('success','Ticket marked as resolved.');
    }

    public function reopen(Request $request, SupportTicket $ticket)
    {
        abort_unless(!$ticket->volunteer_violation_id,403,'Volunteer penalty appeal decisions are handled through the dedicated appeal process.');
        abort_unless($ticket->user_id===$request->user()->id,404);
        abort_unless($ticket->status==='resolved',422);
        abort_if($ticket->resolved_at && $ticket->resolved_at->lt(now()->subDays(3)),422,'The reopening period has expired. Please submit a new ticket if the concern remains unresolved.');
        $ticket->update(['status'=>'in_progress','resolved_at'=>null,'closed_at'=>null]);
        $this->log($ticket,$request->user(),'reopened','Ticket owner requested that the resolved ticket be reopened.');
        return back()->with('success','Your ticket has been reopened.');
    }

    public function confirmClose(Request $request, SupportTicket $ticket)
    {
        abort_unless(!$ticket->volunteer_violation_id,403,'Volunteer penalty appeal decisions are handled through the dedicated appeal process.');
        abort_unless((int)$ticket->user_id === (int)$request->user()->id,404);
        abort_unless($ticket->status==='resolved',422,'Only resolved tickets can be closed.');
        $ticket->update(['status'=>'closed','closed_at'=>now()]);
        $this->log($ticket,$request->user(),'closed_by_owner','Ticket owner confirmed the resolution and closed the ticket.');
        return back()->with('success','Thank you for confirming. Your ticket has been closed.');
    }

    public function returnToManager(Request $request, SupportTicket $ticket)
    {
        $assignment=$this->assertLeaderAccess($request->user(),$ticket);
        abort_unless(!in_array($ticket->status,['resolved','closed'],true),422,'Resolved or closed tickets cannot be returned.');
        $data=$request->validate(['reason'=>'required|string|min:5|max:1500']);
        DB::transaction(function()use($assignment,$ticket,$request,$data){
            $wasCoordinator=$assignment->is_coordinator;
            $assignment->update(['returned_at'=>now(),'return_reason'=>$data['reason'],'is_coordinator'=>false]);
            $remaining=$ticket->assignments()->whereNull('returned_at')->orderBy('assigned_at')->get();
            if($remaining->isEmpty()) $ticket->update(['status'=>'open']);
            elseif($wasCoordinator && $assignment->assignment_type==='all') $remaining->first()->update(['is_coordinator'=>true]);
            $this->log($ticket,$request->user(),'returned_to_manager',$data['reason']);
        });
        return redirect()->route('barangay-tickets.index')->with('success','Ticket returned to the Account & Support Manager.');
    }

    public function attachment(Request $request, SupportTicket $ticket)
    {
        $user=$request->user();
        if(in_array($user->role,['leader','barangay_leader'],true)) $this->assertLeaderAccess($user,$ticket);
        else abort_unless(in_array($user->role,['account_manager','admin'],true),403);
        abort_unless($ticket->attachment_path && Storage::disk('local')->exists($ticket->attachment_path),404);
        return Storage::disk('local')->download($ticket->attachment_path,$ticket->attachment_original_name ?: 'ticket-attachment');
    }

    private function log(SupportTicket $ticket, User $actor, string $action, ?string $details=null, array $metadata=[]): void
    {
        SupportTicketActivityLog::create(['ticket_id'=>$ticket->id,'actor_id'=>$actor->id,'action'=>$action,'details'=>$details,'metadata'=>$metadata,'created_at'=>now()]);
    }
}
