<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VolunteerCertificate extends Model
{
    protected $fillable = ['user_id', 'tier', 'points_at_award', 'awarded_at', 'email_sent_at'];
    protected $casts = ['awarded_at' => 'datetime', 'email_sent_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
