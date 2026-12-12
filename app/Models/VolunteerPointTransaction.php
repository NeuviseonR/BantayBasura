<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class VolunteerPointTransaction extends Model
{
    protected $fillable = ['volunteer_id', 'created_by', 'registration_id', 'violation_id', 'points', 'type', 'description', 'adjustment_reason', 'balance_after'];
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function violation(): BelongsTo
    {
        return $this->belongsTo(VolunteerViolation::class, 'violation_id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(CleanupDriveRegistration::class);
    }
}
