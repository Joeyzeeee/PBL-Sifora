<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalInvoice extends Model
{
    use HasUuids;

    protected $fillable = [
        'invoice_number', 'booking_id', 'approval_id', 'facility_daily_rate_id', 'payment_id',
        'revision', 'daily_rate', 'billable_days', 'subtotal', 'total', 'currency', 'status',
        'issued_at', 'due_at', 'paid_at', 'issued_by', 'email_status', 'email_sent_at',
        'email_error', 'pdf_path', 'void_reason', 'voided_by', 'voided_at',
    ];

    protected function casts(): array
    {
        return [
            'daily_rate' => 'decimal:2', 'subtotal' => 'decimal:2', 'total' => 'decimal:2',
            'billable_days' => 'integer', 'revision' => 'integer', 'issued_at' => 'datetime',
            'due_at' => 'datetime', 'paid_at' => 'datetime', 'email_sent_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function rate(): BelongsTo { return $this->belongsTo(FacilityDailyRate::class, 'facility_daily_rate_id'); }
    public function payment(): BelongsTo { return $this->belongsTo(Payment::class); }
}
