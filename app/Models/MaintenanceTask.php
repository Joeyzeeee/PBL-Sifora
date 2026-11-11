<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Tugas operasional maintenance (pasca-peminjaman atau jadwal pemeliharaan BAU). */
class MaintenanceTask extends Model
{
    use HasUuids;

    public const OPEN_STATUSES = [
        'scheduled',
        'in_progress',
        'pending_verification',
        'revision_required',
        'repair_required',
    ];

    protected $attributes = [
        'status' => 'scheduled',
        'assignment_status' => 'unassigned',
        'task_type' => 'post_booking',
        'handover_minutes' => 0,
        'requires_handover_split' => false,
        'safety_hold' => false,
    ];

    protected $fillable = [
        'task_code',
        'facility_id',
        'booking_id',
        'booking_session_id',
        'title',
        'task_type',
        'handover_start_at',
        'handover_end_at',
        'scheduled_start_at',
        'scheduled_end_at',
        'handover_minutes',
        'duration_minutes',
        'duration_adjustment_reason',
        'status',
        'assignment_status',
        'requires_handover_split',
        'safety_hold',
        'notes',
        'verified_by',
        'verified_at',
        'verification_note',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'handover_start_at' => 'datetime',
            'handover_end_at' => 'datetime',
            'scheduled_start_at' => 'datetime',
            'scheduled_end_at' => 'datetime',
            'handover_minutes' => 'integer',
            'duration_minutes' => 'integer',
            'requires_handover_split' => 'boolean',
            'safety_hold' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(BookingSession::class, 'booking_session_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(MaintenanceTaskAssignment::class, 'maintenance_task_id')
            ->orderBy('slot_start_at')
            ->orderByDesc('created_at');
    }

    public function activeAssignments(): HasMany
    {
        return $this->hasMany(MaintenanceTaskAssignment::class, 'maintenance_task_id')
            ->where('status', 'active')
            ->orderBy('slot_start_at');
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(FacilityBlock::class, 'maintenance_task_id')
            ->orderBy('start_at');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(MaintenanceReport::class, 'maintenance_task_id')
            ->orderByDesc('submitted_at');
    }

    public function latestReport(): HasOne
    {
        return $this->hasOne(MaintenanceReport::class, 'maintenance_task_id')
            ->latestOfMany('submitted_at');
    }

    public function findings(): HasMany
    {
        return $this->hasMany(MaintenanceFinding::class, 'maintenance_task_id')
            ->orderByDesc('created_at');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(MaintenanceStatusHistory::class, 'maintenance_task_id')
            ->orderByDesc('created_at');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn($this->getTable().'.status', self::OPEN_STATUSES);
    }

    public function isOverdue(?CarbonInterface $now = null): bool
    {
        $now ??= now();

        return in_array($this->status, ['scheduled', 'in_progress', 'revision_required'], true)
            && $this->scheduled_end_at
            && $this->scheduled_end_at->lt($now);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function isBlockingAfterEnd(?CarbonInterface $now = null): bool
    {
        if (! $this->isOpen()) {
            return false;
        }

        if ($this->safety_hold || $this->status === 'repair_required') {
            return true;
        }

        $now ??= now();

        return $this->scheduled_end_at !== null && $this->scheduled_end_at->lte($now);
    }
}
