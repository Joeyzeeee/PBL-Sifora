<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Dokumentasi foto privat yang diunggah petugas pada laporan maintenance. */
class MaintenanceReportPhoto extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'maintenance_report_id',
        'maintenance_finding_id',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(MaintenanceReport::class, 'maintenance_report_id');
    }

    public function finding(): BelongsTo
    {
        return $this->belongsTo(MaintenanceFinding::class, 'maintenance_finding_id');
    }
}

