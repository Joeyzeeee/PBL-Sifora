<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationMandate extends Model
{
    use HasUuids;

    protected $fillable = ['organization_id', 'organization_term_id', 'recipient_id', 'booking_id', 'kind', 'status', 'starts_on', 'ends_on', 'basis', 'verified_by', 'verified_at', 'revoked_at', 'revoked_by', 'revocation_reason'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'verified_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(OrganizationTerm::class, 'organization_term_id');
    }
}
