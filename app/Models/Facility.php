<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facility extends Model
{
    use HasFactory, HasUuids;

    /** Nilai facilities.status untuk fasilitas yang boleh ditawarkan ke publik. */
    public const STATUS_ACTIVE = 'available';

    /** Batas kapasitas minimum yang ditawarkan di filter (katalog & landing). */
    public const CAPACITY_OPTIONS = [50, 100, 250, 500, 1000, 2000];

    protected $fillable = [
        'facility_category_id', 'code', 'name', 'description', 'location', 'capacity',
        'rental_price', 'allow_external', 'requires_payment', 'status',
        'opening_time', 'closing_time', 'terms',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'rental_price' => 'decimal:2',
            'allow_external' => 'boolean',
            'requires_payment' => 'boolean',
        ];
    }

    /** URL publik memakai kode fasilitas, bukan UUID. */
    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FacilityCategory::class, 'facility_category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(FacilityImage::class)
            ->orderByDesc('is_primary')
            ->orderBy('created_at');
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(FacilityBlock::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where($query->getModel()->getTable().'.status', self::STATUS_ACTIVE);
    }

    /** URL gambar utama (gambar pertama setelah diurutkan primary-first), atau null. */
    public function primaryImageUrl(): ?string
    {
        return $this->images->first()?->url();
    }

    public function hoursLabel(): string
    {
        if (! $this->opening_time || ! $this->closing_time) {
            return 'Jam operasional belum ditentukan';
        }

        return str_replace(':', '.', substr($this->opening_time, 0, 5))
            .' – '
            .str_replace(':', '.', substr($this->closing_time, 0, 5))
            .' WIB';
    }

    public function priceLabel(): string
    {
        if (! $this->requires_payment || (float) $this->rental_price <= 0) {
            return 'Gratis';
        }

        return 'Rp '.number_format((float) $this->rental_price, 0, ',', '.');
    }
}