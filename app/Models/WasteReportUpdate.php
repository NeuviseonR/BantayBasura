<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WasteReportUpdate extends Model
{
    protected $fillable = [
        'waste_report_id', 'user_id', 'event_type', 'from_status', 'to_status', 'message', 'visibility',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(WasteReport::class, 'waste_report_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
