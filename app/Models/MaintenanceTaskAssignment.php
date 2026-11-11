<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Penugasan petugas ke tugas maintenance beserta token akses tanpa login. */
class MaintenanceTaskAssignment extends Model
{
    use HasUuids;

    protected $fillable = [
        'maintenance_task_id',
        'maintenance_staff_id',
        'maintenance_shift_id',
        'role_label',
        'slot_start_at',
        'slot_end_at',
        'status',
        'assigned_by',
        'replaced_by_staff_id',
        'change_reason',
        'changed_by',
        'changed_at',
        'access_token_hash',
        'token_expires_at',
        'token_revoked_at',
        'failed_attempts',
        'locked_until',
    ];

    protected $hidden = [
        'access_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'slot_start_at' => 'datetime',
            'slot_end_at' => 'datetime',
            'changed_at' => 'datetime',
            'token_expires_at' => 'datetime',
            'token_revoked_at' => 'datetime',
            'locked_until' => 'datetime',
            'failed_attempts' => 'integer',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(MaintenanceTask::class, 'maintenance_task_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(MaintenanceStaff::class, 'maintenance_staff_id');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(MaintenanceShift::class, 'maintenance_shift_id');
    }

    public function assignedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function replacedByStaff(): BelongsTo
    {
        return $this->belongsTo(MaintenanceStaff::class, 'replaced_by_staff_id');
    }

    public function changedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(MaintenanceReport::class, 'assignment_id');
    }

    public function hasUsableToken(): bool
    {
        if ($this->status !== 'active' || ! $this->access_token_hash || $this->token_revoked_at !== null) {
            return false;
        }

        return $this->token_expires_at === null || $this->token_expires_at->isFuture();
    }

    public function isLockedOut(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }
}

