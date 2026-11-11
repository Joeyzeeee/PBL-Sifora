<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Laporan hasil pemeriksaan maintenance dari petugas untuk diverifikasi BAU. */
class MaintenanceReport extends Model
{
    use HasUuids;

    protected $fillable = [
        'maintenance_task_id',
        'assignment_id',
        'maintenance_staff_id',
        'checklist',
        'inspection_result',
        'summary_note',
        'actions_taken',
        'submitted_at',
        'submitted_ip',
        'review_status',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected function casts(): array
    {
        return [
            'checklist' => 'array',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(MaintenanceTask::class, 'maintenance_task_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(MaintenanceTaskAssignment::class, 'assignment_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(MaintenanceStaff::class, 'maintenance_staff_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function findings(): HasMany
    {
        return $this->hasMany(MaintenanceFinding::class, 'maintenance_report_id')
            ->orderByDesc('created_at');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(MaintenanceReportPhoto::class, 'maintenance_report_id')
            ->orderBy('uploaded_at');
    }
}

