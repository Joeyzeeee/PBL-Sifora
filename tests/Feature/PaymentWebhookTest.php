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

        // API Snap dan signature webhook memakai secret terpisah.
        config([
            'services.midtrans.server_key' => 'test_server_key',
            'services.midtrans.signature_secret_key' => 'test_signature_secret_key',
        ]);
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
            'rental_price' => 100000.00,
            'maintenance_duration_minutes' => 60,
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

        // 2. Ambil secret khusus signature webhook.
        $serverKey = config('services.midtrans.signature_secret_key');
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

        // Semua probe berikut berjalan di SQLite :memory:; tidak mengubah
        // pembayaran lokal dan memastikan notifikasi tak sah tidak melunasi.
        $apiKeySignature = hash('sha512', $orderId.$statusCode.$grossAmount.config('services.midtrans.server_key'));
        $this->postJson('/midtrans/webhook', array_replace($payload, ['signature_key' => $apiKeySignature]))
            ->assertStatus(403);
        $this->postJson('/midtrans/webhook', array_replace($payload, ['signature_key' => str_repeat('0', 128)]))
            ->assertStatus(403);
        $unknownOrder = array_replace($payload, ['order_id' => 'ORDER-NOT-FOUND']);
        $unknownOrder['signature_key'] = hash('sha512', $unknownOrder['order_id'].$statusCode.$grossAmount.$serverKey);
        $this->postJson('/midtrans/webhook', $unknownOrder)->assertStatus(404);
        $wrongAmount = array_replace($payload, ['gross_amount' => '1.00']);
        $wrongAmount['signature_key'] = hash('sha512', $orderId.$statusCode.'1.00'.$serverKey);
        $this->postJson('/midtrans/webhook', $wrongAmount)->assertStatus(422);
        $this->postJson('/midtrans/webhook', array_replace($payload, ['transaction_status' => 'unknown']))
            ->assertStatus(422);
        $this->assertDatabaseCount('payment_webhook_events', 0);

        $notSuccessful = array_replace($payload, ['status_code' => '201']);
        $notSuccessful['signature_key'] = hash('sha512', $orderId.'201'.$grossAmount.$serverKey);
        $this->postJson('/midtrans/webhook', $notSuccessful)->assertOk();
        $this->assertSame('pending', Payment::findOrFail($paymentId)->status);

        $fraudReview = array_replace($payload, ['transaction_status' => 'capture', 'fraud_status' => 'challenge']);
        $this->postJson('/midtrans/webhook', $fraudReview)->assertOk();
        $this->assertSame('pending', Payment::findOrFail($paymentId)->status);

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
