<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentWebhookEvent extends Model
{
    use HasFactory;

    protected $guarded = [];

    // Jika timestamps di tabel hanya created_at atau menggunakan nama lain
    public $timestamps = false; 

    protected $casts = [
        'payload' => 'array',
    ];
}