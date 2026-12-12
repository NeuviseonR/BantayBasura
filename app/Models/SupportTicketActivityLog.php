<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class SupportTicketActivityLog extends Model
{
    public $timestamps = false;
    protected $fillable = ['ticket_id','actor_id','action','details','metadata','created_at'];
    protected $casts = ['metadata'=>'array','created_at'=>'datetime'];
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_id'); }
}
