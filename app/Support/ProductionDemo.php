<?php

namespace App\Support;

use App\Models\Booking;

final class ProductionDemo
{
    public const LABEL = 'DEMONSTRASI — BUKAN SURAT IZIN RESMI';
    public const INVOICE_LABEL = 'DEMONSTRASI — BUKAN TAGIHAN RESMI';
    public const TRANSACTION_LABEL = 'DEMONSTRASI — MIDTRANS SANDBOX — TANPA PEMBAYARAN UANG SUNGGUHAN';

    public static function enabled(): bool
    {
        return app()->environment('production') && config('sifora.demo_mode') === true;
    }

    public static function marked(Booking $booking): bool
    {
        return ($booking->pricing_snapshot['production_demo'] ?? false) === true;
    }

    public static function matches(Booking $booking): bool
    {
        return self::marked($booking) === self::enabled();
    }
}
