<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Petugas maintenance operasional (dapat melapor tanpa akun Laravel). */
class MaintenanceStaff extends Model
{
    use HasUuids;

    protected $table = 'maintenance_staff';

    protected $attributes = [
        'is_active' => true,
    ];

    protected $fillable = [
        'staff_code',
        'name',
        'phone',
        'email',
        'specialty',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(MaintenanceShift::class, 'maintenance_staff_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(MaintenanceTaskAssignment::class, 'maintenance_staff_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function maskedPhone(): ?string
    {
        if (! $this->phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $this->phone) ?: $this->phone;
        if (strlen($digits) <= 4) {
            return str_repeat('*', strlen($digits));
        }

        return str_repeat('*', strlen($digits) - 4).substr($digits, -4);
    }
}
