<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarangayLeaderServiceRequest extends Model
{
    protected $fillable = [
        'leader_id', 'request_type', 'current_barangay_id', 'requested_barangay_id',
        'reason', 'status', 'reviewed_by', 'reviewed_at', 'reviewer_notes',
    ];

    protected $casts = ['reviewed_at' => 'datetime'];

    public function leader(): BelongsTo { return $this->belongsTo(User::class, 'leader_id'); }
    public function currentBarangay(): BelongsTo { return $this->belongsTo(Barangay::class, 'current_barangay_id'); }
    public function requestedBarangay(): BelongsTo { return $this->belongsTo(Barangay::class, 'requested_barangay_id'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
}
