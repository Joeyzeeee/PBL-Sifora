<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingApproval extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'booking_approvals';

    protected $fillable = [
        'booking_id',
        'workflow_step_id',
        'approver_id',
        'step_order',
        'role_name',
        'step_name',
        'deadline_hours',
        'status',
        'note',
        'assigned_at',
        'deadline_at',
        'decided_at',
        'reminder_count',
        'last_reminded_at',
        'escalated_at',
        'position_snapshot',
        'organization_snapshot',
        'document_version',
    ];

    protected function casts(): array
    {
        return [
            'step_order' => 'integer',
            'deadline_hours' => 'integer',
            'reminder_count' => 'integer',
            'assigned_at' => 'datetime',
            'deadline_at' => 'datetime',
            'decided_at' => 'datetime',
            'last_reminded_at' => 'datetime',
            'escalated_at' => 'datetime',
            'document_version' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** Tahap fasilitas aktif. Pemanggil memeriksa penugasan Wadir II terlebih dahulu. */
    public function scopePendingFacilityReview(Builder $query): Builder
    {
        return $query->where('role_name', 'leadership')->where('status', 'pending')->whereNotNull('assigned_at')
            ->whereHas('booking', fn (Builder $booking) => $booking
                ->whereIn('status', ['submitted', 'under_review'])
                ->where(fn (Builder $applicant) => $applicant->where('applicant_type', 'student')
                    ->orWhere(fn (Builder $external) => $external->where('applicant_type', 'external')
                        ->whereHas('approvals', fn (Builder $bau) => $bau->where('role_name', 'bau')->where('status', 'approved')))));
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function workflowStep(): BelongsTo
    {
        return $this->belongsTo(ApprovalWorkflowStep::class, 'workflow_step_id');
    }
}

