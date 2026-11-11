<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Jadwal piket petugas pada fasilitas dan tanggal tertentu (rotasi dinamis). */
class MaintenanceShift extends Model
{
    use HasUuids;

    protected $attributes = [
        'status' => 'scheduled',
    ];

    protected $fillable = [
        'maintenance_staff_id',
        'facility_id',
        'shift_date',
        'start_time',
        'end_time',
        'shift_name',
        'status',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'shift_date' => 'date',
        ];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(MaintenanceStaff::class, 'maintenance_staff_id');
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'facility_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MaintenanceShiftHistory::class, 'maintenance_shift_id')
            ->orderByDesc('created_at');
    }

    public function windowStart(): CarbonImmutable
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $date = $this->shift_date->toDateString();

        return CarbonImmutable::parse($date.' '.$this->start_time, $tz);
    }

    public function windowEnd(): CarbonImmutable
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $date = $this->shift_date->toDateString();
        $end = CarbonImmutable::parse($date.' '.$this->end_time, $tz);

        if ($end->lessThanOrEqualTo($this->windowStart())) {
            $end = $end->addDay();
        }

        return $end;
    }

    public function overlapsWindow(CarbonInterface $start, CarbonInterface $end): bool
    {
        return $this->windowStart()->lt($end) && $this->windowEnd()->gt($start);
    }

    public function coversWindow(CarbonInterface $start, CarbonInterface $end): bool
    {
        return $this->windowStart()->lte($start) && $this->windowEnd()->gte($end);
    }
}
