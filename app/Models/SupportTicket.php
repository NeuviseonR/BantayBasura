<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    protected $fillable = [
        'user_id',
        'barangay_id',
        'priority',
        'resolution_summary',
        'first_response_at',
        'waste_report_id',
        'volunteer_violation_id',
        'category',
        'title',
        'description',
        'attachment_path',
        'attachment_original_name',
        'attachment_mime_type',
        'status',
        'assigned_to',
        'resolved_at',
        'closed_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
        'first_response_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wasteReport(): BelongsTo
    {
        return $this->belongsTo(WasteReport::class);
    }

    public function volunteerViolation(): BelongsTo
    {
        return $this->belongsTo(VolunteerViolation::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function assignments(): HasMany { return $this->hasMany(SupportTicketAssignment::class, 'ticket_id'); }
    public function internalMessages(): HasMany { return $this->hasMany(SupportTicketInternalMessage::class, 'ticket_id')->orderBy('created_at'); }
    public function internalNotes(): HasMany { return $this->hasMany(SupportTicketInternalNote::class, 'ticket_id')->latest(); }
    public function activityLogs(): HasMany { return $this->hasMany(SupportTicketActivityLog::class, 'ticket_id')->latest(); }
    public function barangay(): BelongsTo { return $this->belongsTo(Barangay::class); }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportTicketMessage::class, 'ticket_id')->orderBy('created_at');
    }

    public function isActive(): bool
    {
        return in_array($this->status, config('ticketing.active_statuses', []), true);
    }

    public function getReferenceAttribute(): string
    {
        return 'BB-TKT-' . str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function getCategoryLabelAttribute(): string
    {
        return config('ticketing.categories.' . $this->category, 'Other Concern');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'under_review' => 'Under Review',
            'forwarded' => 'Forwarded to Barangay',
            'in_progress' => 'In Progress',
            'waiting_for_user' => 'Waiting for You',
            'waiting_for_resident' => 'Waiting for You',
            'resolved' => 'Resolved',
            'closed' => 'Closed',
            default => 'Open',
        };
    }

    public function getResponseDeadlineAttribute(): ?\Illuminate\Support\Carbon
    {
        return $this->created_at?->copy()->addWeekdays((int) config('ticketing.response_wait_days', 2));
    }

    public function getResponseOverdueAttribute(): bool
    {
        return !$this->first_response_at && $this->response_deadline && now()->greaterThan($this->response_deadline);
    }

    public function getStaffStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'under_review' => 'Under Review',
            'forwarded' => 'Forwarded to Barangay',
            'in_progress' => 'In Progress',
            'waiting_for_user', 'waiting_for_resident' => 'Waiting for Resident',
            'resolved' => 'Resolved',
            'closed' => 'Closed',
            default => 'Open',
        };
    }
}
