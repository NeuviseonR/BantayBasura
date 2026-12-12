<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
class VolunteerViolation extends Model
{
    protected $fillable = ['volunteer_id', 'registration_id', 'created_by', 'account_verification_case_id', 'type', 'description', 'recorded_at', 'points_deducted', 'status'];
    protected $casts = ['recorded_at' => 'datetime'];

    public function volunteer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'volunteer_id');
    }
    public function registration(): BelongsTo
    {
        return $this->belongsTo(CleanupDriveRegistration::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verificationCase(): BelongsTo
    {
        return $this->belongsTo(AccountVerificationCase::class, 'account_verification_case_id');
    }

    public function supportTicket(): HasOne
    {
        return $this->hasOne(SupportTicket::class, 'volunteer_violation_id');
    }
}
