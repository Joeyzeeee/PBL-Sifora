<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacilityDailyRate extends Model
{
    use HasUuids;

    protected $fillable = ['facility_id', 'daily_amount', 'effective_date', 'status', 'proposed_by', 'approved_by', 'approved_at', 'note'];

    protected function casts(): array
    {
        return ['daily_amount' => 'decimal:2', 'effective_date' => 'date', 'approved_at' => 'datetime'];
    }

    public function facility(): BelongsTo { return $this->belongsTo(Facility::class); }
    public function proposer(): BelongsTo { return $this->belongsTo(User::class, 'proposed_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
}
