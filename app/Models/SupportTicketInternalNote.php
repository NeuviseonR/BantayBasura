<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class SupportTicketInternalNote extends Model
{
    protected $fillable = ['ticket_id','author_id','body'];
    public function author(): BelongsTo { return $this->belongsTo(User::class, 'author_id'); }
}
