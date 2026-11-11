<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacilityBlock extends Model
{
    use HasUuids;

    protected $fillable = [
        'facility_id',
        'start_at',
        'end_at',
        'reason',
        'block_type',
        'maintenance_task_id',
        'is_active',
        'released_at',
        'released_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'is_active' => 'boolean',
            'released_at' => 'datetime',
        ];
    }

    public function maintenanceTask(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MaintenanceTask::class, 'maintenance_task_id');
    }

    public function releaser(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    public function scopeActive(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where($this->getTable().'.is_active', true)
            ->whereNull($this->getTable().'.released_at');
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }
}