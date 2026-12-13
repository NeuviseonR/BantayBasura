<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionScheduleException extends Model
{
    protected $fillable = ['collection_schedule_id', 'created_by', 'exception_date', 'type', 'replacement_date', 'reason', 'public_note'];
    protected $casts = ['exception_date' => 'date', 'replacement_date' => 'date'];
    public function schedule(): BelongsTo { return $this->belongsTo(CollectionSchedule::class, 'collection_schedule_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
