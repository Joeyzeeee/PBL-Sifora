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
        'tracking_token_hash', 'tracking_expires_at', 'submission_key', 'email_verified_at',
        'email_verification_token_hash', 'email_verification_expires_at',
    ];

    protected function casts(): array
    {
        return ['identity_number' => 'encrypted', 'tracking_expires_at' => 'datetime', 'email_verified_at' => 'datetime', 'email_verification_expires_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
