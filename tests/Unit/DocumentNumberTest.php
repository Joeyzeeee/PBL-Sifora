<?php

namespace Tests\Unit;

use App\Models\Booking;
use App\Support\DocumentNumber;
use InvalidArgumentException;
use Tests\TestCase;

class DocumentNumberTest extends TestCase
{
    public function test_number_uses_booking_and_version_and_rejects_ambiguous_format(): void
    {
        $booking = new Booking(['booking_code' => 'ORG-2026-001', 'document_version' => 2]);
        $booking->submitted_at = now();
        $this->assertSame('ORG-2026-001/PERM/v2/'.now()->year,
            DocumentNumber::forBooking('{booking_code}/PERM/v{version}/{year}', $booking, true));
        $this->expectException(InvalidArgumentException::class);
        DocumentNumber::forBooking('PERM/{year}', $booking, true);
    }
}
