<?php

namespace App\Http\Controllers;

use App\Models\Payment;                  
use App\Models\PaymentWebhookEvent;      
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $payload = $request->all();

        $orderId = $payload['order_id'] ?? null;
        $statusCode = $payload['status_code'] ?? null;
        $grossAmount = $payload['gross_amount'] ?? null;
        $signatureKey = $payload['signature_key'] ?? null;
        $transactionStatus = $payload['transaction_status'] ?? null;

        if (!$orderId || !$signatureKey) {
            return response()->json(['message' => 'Invalid payload format'], 400);
        }

        // 1. Validasi Signature (Server Key diambil eksklusif dari backend config)
        $serverKey = config('services.midtrans.server_key') ?? config('midtrans.server_key');
        $calculatedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        if ($calculatedSignature !== $signatureKey) {
            Log::warning('Midtrans Webhook: Invalid signature detected', ['order_id' => $orderId]);
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        // 2. Buat event_hash unik untuk memastikan Idempotency
        $eventHash = hash('sha256', $orderId . $transactionStatus . ($payload['transaction_id'] ?? ''));

        try {
            return DB::transaction(function () use ($payload, $orderId, $transactionStatus, $eventHash) {
                // Cek apakah webhook dengan event_hash yang sama sudah pernah diproses
                $existingEvent = PaymentWebhookEvent::where('event_hash', $eventHash)->lockForUpdate()->first();

                if ($existingEvent) {
                    return response()->json(['message' => 'Webhook already processed (Idempotent)'], 200);
                }

                $payment = Payment::where('order_id', $orderId)->first();

                if (!$payment) {
                    return response()->json(['message' => 'Payment record not found'], 404);
                }

                // Catat event webhook ke tabel payment_webhook_events
                PaymentWebhookEvent::create([
                    'id' => (string) Str::uuid(),
                    'payment_id' => $payment->id,
                    'order_id' => $orderId,
                    'transaction_status' => $transactionStatus,
                    'event_hash' => $eventHash,
                    'payload' => json_encode($payload),
                    'received_at' => now(),
                    'processed_at' => now(),
                ]);

                // Update status payment berdasarkan status transaksi dari Midtrans
                if (in_array($transactionStatus, ['capture', 'settlement'])) {
                    $payment->update([
                        'status' => 'paid',
                        'transaction_id' => $payload['transaction_id'] ?? null,
                        'payment_type' => $payload['payment_type'] ?? null,
                        'fraud_status' => $payload['fraud_status'] ?? null,
                        'paid_at' => now(),
                    ]);

                    // Jika pembayaran lunas, update status booking menjadi approved
                    $booking = $payment->booking;
                    if ($booking && $booking->status === 'waiting_payment') {
                        $booking->update([
                            'status' => 'approved',
                            'approved_at' => now(),
                        ]);

                        // Catat perubahan ke activity_logs
                        DB::table('activity_logs')->insert([
                            'id' => (string) Str::uuid(),
                            'user_id' => $booking->user_id,
                            'action' => 'payment_settled',
                            'subject_type' => \App\Models\Booking::class, // <-- Tambahkan ini
                            'subject_id' => $booking->id,
                            'description' => "Pembayaran untuk booking {$booking->booking_code} telah lunas melalui Midtrans.",
                            'ip_address' => request()->ip(),
                            'created_at' => now(),
                            //'updated_at' => now(),
                        ]);
                    }
                } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
                    $payment->update([
                        'status' => 'failed',
                        'transaction_id' => $payload['transaction_id'] ?? null,
                    ]);
                }

                return response()->json(['message' => 'Webhook processed successfully'], 200);
            });
        } catch (\Exception $e) {
            throw $e;
        }
    }
}