<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExternalProfile extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'external_profiles';

    protected $fillable = [
        'user_id',
        'identity_type',
        'identity_number',
        'institution_name',
        'address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
