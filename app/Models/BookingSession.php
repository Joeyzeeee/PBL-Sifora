<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Sesi individual pada booking reguler maupun berulang (recurring/multi-tanggal). */
class BookingSession extends Model
{
    use HasUuids;

    protected $attributes = [
        'status' => 'active',
        'session_number' => 1,
    ];

    protected $fillable = [
        'booking_id',
        'session_number',
        'start_at',
        'end_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'session_number' => 'integer',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function maintenanceTask(): HasOne
    {
        return $this->hasOne(MaintenanceTask::class, 'booking_session_id')
            ->where('status', '!=', 'cancelled');
    }
}
