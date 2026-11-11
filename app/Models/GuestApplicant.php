<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuestApplicant extends Model
{
    use HasUuids;

    protected $fillable = [
        'booking_id', 'name', 'email', 'phone', 'identity_type',
        'identity_number', 'institution_name', 'address',
        'tracking_token_hash', 'submission_key',
    ];

    protected function casts(): array
    {
        return ['identity_number' => 'encrypted'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
