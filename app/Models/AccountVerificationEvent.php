<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountVerificationEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['account_verification_case_id', 'actor_id', 'event_type', 'from_status', 'to_status', 'message', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
