<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CleanupDriveEvidence extends Model
{
    protected $fillable = ['registration_id', 'photo_path', 'uploaded_at', 'review_status', 'reviewed_by', 'reviewed_at', 'review_notes'];
    protected $casts = ['uploaded_at' => 'datetime', 'reviewed_at' => 'datetime'];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(CleanupDriveRegistration::class, 'registration_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
