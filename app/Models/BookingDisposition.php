<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingDisposition extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'booking_dispositions';

    protected $fillable = [
        'booking_id',
        'dispositioned_by',
        'assigned_unit',
        'notes',
        'status',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function dispositionedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispositioned_by');
    }
}