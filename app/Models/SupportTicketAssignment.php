<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class SupportTicketAssignment extends Model
{
    protected $fillable = ['ticket_id','assigned_by','recipient_id','barangay_id','assignment_type','forwarding_reason','instructions','is_coordinator','assigned_at','returned_at','return_reason'];
    protected $casts = ['is_coordinator'=>'boolean','assigned_at'=>'datetime','returned_at'=>'datetime'];
    public function ticket(): BelongsTo { return $this->belongsTo(SupportTicket::class, 'ticket_id'); }
    public function recipient(): BelongsTo { return $this->belongsTo(User::class, 'recipient_id'); }
    public function assigner(): BelongsTo { return $this->belongsTo(User::class, 'assigned_by'); }
    public function barangay(): BelongsTo { return $this->belongsTo(Barangay::class); }
}
