<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountVerificationCase extends Model
{
    protected $fillable = [
        'user_id', 'status', 'priority', 'reason', 'details', 'source',
        'flagged_by', 'reviewer_id', 'review_notes', 'requested_information', 'reviewed_at', 'finding',
    ];

    protected $casts = ['reviewed_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function flagger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'flagged_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(AccountVerificationEvent::class)->latest();
    }
}
