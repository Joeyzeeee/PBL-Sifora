<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Temuan kerusakan atau kendala teknis dalam laporan maintenance. */
class MaintenanceFinding extends Model
{
    use HasUuids;

    protected $fillable = [
        'maintenance_report_id',
        'maintenance_task_id',
        'damage_type',
        'description',
        'location',
        'severity',
        'action_taken',
        'follow_up_recommendation',
        'is_safety_risk',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'is_safety_risk' => 'boolean',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(MaintenanceReport::class, 'maintenance_report_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(MaintenanceTask::class, 'maintenance_task_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(MaintenanceReportPhoto::class, 'maintenance_finding_id');
    }
}

