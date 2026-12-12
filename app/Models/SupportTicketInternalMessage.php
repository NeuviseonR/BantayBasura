<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class SupportTicketInternalMessage extends Model
{
    protected $fillable = ['ticket_id','sender_id','body'];
    public function sender(): BelongsTo { return $this->belongsTo(User::class, 'sender_id'); }
    public function ticket(): BelongsTo { return $this->belongsTo(SupportTicket::class, 'ticket_id'); }
}
