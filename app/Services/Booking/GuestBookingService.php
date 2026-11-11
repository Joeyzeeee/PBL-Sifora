<?php

namespace App\Services\Booking;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\BookingStatusHistory;
use App\Models\Facility;
use App\Models\GuestApplicant;
use App\Support\FacilityAvailability;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;

class GuestBookingService
{
    /** @return array{booking: Booking, token: string} */
    public function submit(array $data, string $submissionKey): array
    {
        $start = Carbon::createFromFormat('Y-m-d H:i', $data['booking_date'].' '.$data['start_time'], config('app.timezone'));
        $end = Carbon::createFromFormat('Y-m-d H:i', $data['booking_date'].' '.$data['end_time'], config('app.timezone'));
        $token = Str::random(48);
        $savedPaths = [];

        try {
            $booking = DB::transaction(function () use ($data, $submissionKey, $start, $end, $token, &$savedPaths): Booking {
                // Lock baris fasilitas juga dipakai saat BAU membuat hold, sehingga submit
                // dan keputusan reviewer melihat kondisi jadwal yang konsisten.
                $facility = Facility::whereKey($data['facility_id'])->lockForUpdate()->firstOrFail();
                if ($facility->status !== Facility::STATUS_ACTIVE || ! $facility->allow_external) {
                    throw ValidationException::withMessages(['facility_id' => 'Fasilitas tidak tersedia untuk pihak eksternal.']);
                }
                if ($data['participant_count'] > $facility->capacity) {
                    throw ValidationException::withMessages(['participant_count' => 'Jumlah peserta melebihi kapasitas fasilitas.']);
                }
                if ($facility->requires_payment && (float) $facility->rental_price <= 0) {
                    throw ValidationException::withMessages(['facility_id' => 'Tarif fasilitas belum tersedia. Hubungi admin BAU.']);
                }
                if ($start->isPast() || $end->lessThanOrEqualTo($start)) {
                    throw ValidationException::withMessages(['booking_date' => 'Tanggal atau jam penggunaan tidak valid.']);
                }
                $reason = FacilityAvailability::reason($facility, $start, $end);
                if ($reason !== null && $reason !== FacilityAvailability::REASON_PENDING) {
                    throw ValidationException::withMessages(['booking_date' => 'Jadwal tidak tersedia. Pilih waktu lain.']);
                }

                $code = 'EXT-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
                $booking = Booking::create([
                    'booking_code' => $code,
                    'user_id' => null,
                    'facility_id' => $facility->id,
                    'applicant_type' => 'external',
                    'event_name' => $data['event_name'],
                    'event_description' => $data['event_description'] ?? null,
                    'purpose' => $data['purpose'],
                    'participant_count' => $data['participant_count'],
                    'start_at' => $start,
                    'end_at' => $end,
                    'status' => 'submitted',
                    'submitted_at' => now(),
                    'activity_context' => 'external',
                    'price_amount' => $facility->requires_payment ? (int) round((float) $facility->rental_price) : 0,
                ]);

                GuestApplicant::create([
                    'booking_id' => $booking->id,
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'identity_type' => $data['identity_type'],
                    'identity_number' => $data['identity_number'],
                    'institution_name' => $data['institution_name'],
                    'address' => $data['address'] ?? null,
                    'tracking_token_hash' => hash('sha256', $token),
                    'submission_key' => $submissionKey,
                ]);

                $pdfPath = "private/booking_documents/{$booking->id}/permohonan-{$code}.pdf";
                $savedPaths[] = $pdfPath;
                app(BookingDocumentService::class)->storeApplicationForm($booking, null, $pdfPath);

                $approval = BookingApproval::create([
                    'booking_id' => $booking->id,
                    'step_order' => 1,
                    'role_name' => 'bau',
                    'step_name' => 'Review Pengajuan Eksternal (BAU)',
                    'deadline_hours' => 48,
                    'status' => 'pending',
                    'assigned_at' => now(),
                    'deadline_at' => now()->addHours(48),
                ]);
                app(ApprovalNotificationService::class)->afterCommit($approval);

                BookingStatusHistory::create([
                    'booking_id' => $booking->id,
                    'old_status' => null,
                    'new_status' => 'submitted',
                    'changed_by' => null,
                    'note' => 'Pengajuan eksternal diterima dan menunggu review BAU.',
                    'created_at' => now(),
                ]);
                ActivityLog::create([
                    'user_id' => null,
                    'action' => 'guest_booking.submitted',
                    'subject_type' => Booking::class,
                    'subject_id' => $booking->id,
                    'description' => 'Pengajuan eksternal '.$code.' dikirim.',
                    'ip_address' => request()->ip(),
                    'created_at' => now(),
                ]);

                return $booking;
            });

            return compact('booking', 'token');
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($savedPaths);
            if ($exception instanceof QueryException && in_array((string) $exception->getCode(), ['23000', '23505'], true)
                && str_contains(strtolower($exception->getMessage()), 'submission_key')) {
                throw ValidationException::withMessages(['submission_key' => 'Form ini sudah dikirim. Periksa tautan pelacakan yang telah diberikan.']);
            }
            throw $exception;
        }
    }
}
