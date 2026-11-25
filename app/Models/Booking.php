<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use HasFactory, HasUuids;

    protected static function booted(): void
    {
        static::creating(function (self $booking): void {
            if (\App\Support\ProductionDemo::enabled()) {
                if (! str_starts_with((string) $booking->booking_code, 'DEMO-')) {
                    $booking->booking_code = 'DEMO-'.$booking->booking_code;
                }
                $booking->pricing_snapshot = array_merge($booking->pricing_snapshot ?? [], ['production_demo' => true]);
            }
        });
        static::updating(function (self $booking): void {
            $wasDemo = ($booking->getOriginal('pricing_snapshot')['production_demo'] ?? false) === true;
            $isDemo = ($booking->pricing_snapshot['production_demo'] ?? false) === true;
            $codeChanged = $booking->isDirty('booking_code')
                && str_starts_with((string) $booking->getOriginal('booking_code'), 'DEMO-')
                !== str_starts_with((string) $booking->booking_code, 'DEMO-');
            if ($wasDemo !== $isDemo || $codeChanged) {
                throw new \LogicException('Identitas demonstrasi pengajuan tidak dapat diubah.');
            }
            if ($booking->getOriginal('status') !== 'draft'
                && ($booking->isDirty('applicant_type') || $booking->isDirty('user_id'))) {
                throw new \LogicException('Identitas jenis pemohon pada pengajuan terkirim tidak dapat diubah.');
            }
        });
    }

    protected $table = 'bookings';

    protected $fillable = [
        'booking_code',
        'user_id',
        'organization_id',
        'document_version',
        'organization_snapshot',
        'partner_organization_id',
        'facility_id',
        'applicant_type',
        'event_name',
        'event_description',
        'purpose',
        'participant_count',
        'start_at',
        'end_at',
        'status',
        'submitted_at',
        'payment_due_at',
        'approved_at',
        'cancelled_at',
        'activity_context',
        'has_external_partner',
        'is_commercial',
        'pricing_snapshot',
        'price_amount',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'submitted_at' => 'datetime',
            'payment_due_at' => 'datetime',
            'approved_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'has_external_partner' => 'boolean',
            'is_commercial' => 'boolean',
            'pricing_snapshot' => 'array',
            'price_amount' => 'decimal:2',
            'participant_count' => 'integer',
            'document_version' => 'integer',
            'organization_snapshot' => 'array',
        ];
    }

    public function isInternalStudent(): bool
    {
        return $this->user_id !== null
            && in_array($this->applicant_type, ['student', 'organization'], true)
            && ($this->applicant_type !== 'organization' || $this->organization_id !== null);
    }

    public function isGuestExternalRental(): bool
    {
        return $this->applicant_type === 'external' && $this->user_id === null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function guestApplicant(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(GuestApplicant::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(RentalInvoice::class)->orderByDesc('revision');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function organizationMandate(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(OrganizationMandate::class, 'booking_id');
    }

    public function partnerOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'partner_organization_id');
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(BookingApproval::class)->orderBy('step_order');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(BookingDocument::class);
    }

    public function dispositions(): HasMany
    {
        return $this->hasMany(BookingDisposition::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderBy('created_at', 'desc');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(BookingSession::class)->orderBy('session_number');
    }

    public function maintenanceTasks(): HasMany
    {
        return $this->hasMany(MaintenanceTask::class)->orderBy('scheduled_start_at');
    }

    public function isModifiable(): bool
    {
        return in_array($this->status, ['draft', 'revision_required'], true);
    }

    public function isCancellable(): bool
    {
        return ! in_array($this->status, ['cancelled', 'completed', 'rejected', 'expired', 'payment_expired'], true);
    }
}

