<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollectionSchedule extends Model
{
    protected $fillable = [
        'barangay_id', 'created_by', 'updated_by', 'title', 'waste_types', 'days_of_week',
        'start_time', 'end_time', 'effective_from', 'effective_until', 'route_name',
        'route_description', 'route_points', 'accepted_items', 'rejected_items',
        'setout_instructions', 'contact_name', 'contact_phone', 'color_key', 'status',
    ];

    protected $casts = [
        'waste_types' => 'array', 'days_of_week' => 'array', 'route_points' => 'array',
        'accepted_items' => 'array', 'rejected_items' => 'array',
        'effective_from' => 'date', 'effective_until' => 'date',
    ];

    public function barangay(): BelongsTo { return $this->belongsTo(Barangay::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function updater(): BelongsTo { return $this->belongsTo(User::class, 'updated_by'); }
    public function exceptions(): HasMany { return $this->hasMany(CollectionScheduleException::class); }
}
