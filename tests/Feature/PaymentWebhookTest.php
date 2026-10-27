<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Booking;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Daftarkan role yang mungkin dipakai saat pembuatan user/booking di webhook
        Role::findOrCreate('student', 'web');
        Role::findOrCreate('bau', 'web');

        // Paksa set config server key untuk testing agar konsisten
        config(['services.midtrans.server_key' => 'test_server_key']);
    }

    public function test_payment_webhook_settlement_berhasil_memproses_pembayaran()
    {
        // 1. Setup Data Dummy (User, Kategori, Fasilitas, Organisasi, Booking, Payment)
        $userId = User::factory()->create()->id;

        $catId = (string) Str::uuid();
        DB::table('facility_categories')->insert([
            'id' => $catId, 
            'name' => 'Cat-Test'
        ]);

        $facilityId = (string) Str::uuid();
        DB::table('facilities')->insert([
            'id' => $facilityId, 
            'facility_category_id' => $catId, 
            'code' => 'FAC-' . strtoupper(Str::random(5)),
            'name' => 'Fac-Test',
            'capacity' => 10, 
            'rental_price' => 100000.00
        ]);

        $orgId = (string) Str::uuid();
        DB::table('organizations')->insert([
            'id' => $orgId, 
            'name' => 'Org-Test', 
            'advisor_user_id' => $userId
        ]);

        $bookingId = (string) Str::uuid();
        $orderId = 'ORDER-TEST-' . rand(1000, 9999);

        // Buat data booking dengan status waiting_payment
        DB::table('bookings')->insert([
            'id' => $bookingId,
            'user_id' => $userId,
            'facility_id' => $facilityId,
            'organization_id' => $orgId,
            'booking_code' => 'BK-TEST-PAY',
            'status' => 'waiting_payment',
            'applicant_type' => 'organization',
            'event_name' => 'Event Pembayaran',
            'start_at' => now()->addDay(),
            'end_at' => now()->addDay()->addHours(2),
        ]);

        // Buat data payment menggunakan model Eloquent agar terdeteksi dengan benar oleh controller
        $paymentId = (string) Str::uuid();
        \App\Models\Payment::create([
            'id' => $paymentId,
            'booking_id' => $bookingId,
            'order_id' => $orderId,
            'amount' => 100000.00,
            'status' => 'pending',
            'payment_phase' => 'full',
        ]);

        // 2. Ambil server key dari config yang sudah kita set seragam
        $serverKey = config('services.midtrans.server_key');
        $statusCode = '200';
        $grossAmount = '100000.00';
        
        // Hitung signature sesuai rumus di PaymentWebhookController
        $signatureKey = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        // 3. Susun payload webhook dari Midtrans
        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signatureKey,
            'transaction_status' => 'settlement',
            'transaction_id' => 'TRX-MIDTRANS-123',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
        ];

        // 4. Kirim POST request ke endpoint webhook
        $response = $this->postJson('/midtrans/webhook', $payload);

        // 5. Pastikan respons sukses (200)
        $response->assertStatus(200)
                 ->assertJson(['message' => 'Webhook processed successfully']);

        // 6. Pastikan status payment berubah menjadi 'paid' di database
        $this->assertDatabaseHas('payments', [
            'order_id' => $orderId,
            'status' => 'paid',
        ]);

        // 7. Pastikan status booking berubah menjadi 'approved'
        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'status' => 'approved',
        ]);
    }
}