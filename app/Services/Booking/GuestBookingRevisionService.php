<?php

namespace App\Services\Booking;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\BookingSession;
use App\Models\BookingStatusHistory;
use App\Models\Facility;
use App\Models\GuestApplicant;
use App\Support\FacilityAvailability;
use App\Support\GuestBookingWindows;
use App\Support\StagingDemoMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class GuestBookingRevisionService
{
    /** @return array{verificationToken: ?string, trackingToken: ?string} */
    public function revise(GuestApplicant $guest, array $data): array
    {
        $windows = GuestBookingWindows::fromInput($data);
        $pdfPath = null;
        $supportingPath = null;
        $verificationToken = null;
        $trackingToken = null;
        try {
            DB::transaction(function () use ($guest, $data, $windows, &$pdfPath, &$supportingPath, &$verificationToken, &$trackingToken): void {
                $booking = Booking::whereKey($guest->booking_id)->lockForUpdate()->firstOrFail();
                if (! \App\Support\ProductionDemo::matches($booking)) {
                    throw ValidationException::withMessages(['revision' => 'Lingkungan pengajuan berbeda dari mode aplikasi aktif.']);
                }
                if ($booking->status !== 'revision_required') {
                    throw ValidationException::withMessages(['revision' => 'Pengajuan ini tidak sedang menunggu revisi.']);
                }
                $facility = Facility::whereKey($booking->facility_id)->lockForUpdate()->firstOrFail();
                if (! $facility->isGraha() || ! $facility->allow_external
                    || $facility->status !== Facility::STATUS_ACTIVE) {
                    throw ValidationException::withMessages(['facility_id' => 'Graha tidak tersedia untuk pengajuan eksternal.']);
                }
                if ($data['facility_id'] !== $facility->id || $data['participant_count'] > $facility->capacity) {
                    throw ValidationException::withMessages(['facility_id' => 'Fasilitas atau jumlah peserta tidak valid.']);
                }
                foreach ($windows as $window) {
                    $reason = FacilityAvailability::reason($facility, $window['start'], $window['end']);
                    if ($reason !== null && $reason !== FacilityAvailability::REASON_PENDING) {
                        throw ValidationException::withMessages(['booking_date' => 'Jadwal revisi tidak tersedia.']);
                    }
                }
                $guest = GuestApplicant::whereKey($guest->id)->lockForUpdate()->firstOrFail();
                $emailChanged = strcasecmp($guest->email, $data['email']) !== 0;
                if ($emailChanged) {
                    $verificationToken = Str::random(48);
                    $trackingToken = Str::random(48);
                }
                $guest->update([
                    'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'],
                    'identity_type' => $data['identity_type'], 'identity_number' => $data['identity_number'],
                    'institution_name' => $data['institution_name'], 'address' => $data['address'] ?? null,
                    'email_verified_at' => $emailChanged ? null : $guest->email_verified_at,
                    'email_verification_token_hash' => $emailChanged ? hash('sha256', $verificationToken) : $guest->email_verification_token_hash,
                    'email_verification_expires_at' => $emailChanged ? now()->addDays(2) : $guest->email_verification_expires_at,
                    'tracking_token_hash' => $emailChanged ? hash('sha256', $trackingToken) : $guest->tracking_token_hash,
                    'tracking_expires_at' => $emailChanged ? now()->addDays(90) : $guest->tracking_expires_at,
                ]);
                $booking->sessions()->where('status', '!=', 'cancelled')->update(['status' => 'cancelled']);
                $nextSession = (int) $booking->sessions()->max('session_number') + 1;
                foreach ($windows as $index => $window) {
                    BookingSession::create([
                        'booking_id' => $booking->id, 'session_number' => $nextSession + $index,
                        'start_at' => $window['start'], 'end_at' => $window['end'],
                    ]);
                }
                $existingPricing = $booking->pricing_snapshot ?? [];
                $isDemo = app(StagingDemoMode::class)->isDemoBooking($booking);
                $dailyRate = $isDemo
                    ? (int) ($existingPricing['estimated_daily_rate'] ?? 0)
                    : (int) $facility->rental_price;
                if ($isDemo && $dailyRate <= 0) {
                    throw ValidationException::withMessages(['facility_id' => 'Snapshot tarif simulasi staging tidak valid.']);
                }
                $booking->update([
                    'event_name' => $data['event_name'], 'event_description' => $data['event_description'] ?? null,
                    'purpose' => $data['purpose'], 'participant_count' => $data['participant_count'],
                    'start_at' => $windows[0]['start'], 'end_at' => $windows[array_key_last($windows)]['end'],
                    'status' => 'submitted', 'submitted_at' => now(),
                    'price_amount' => $dailyRate * count($windows),
                    'pricing_snapshot' => array_merge($existingPricing, [
                        'estimated_daily_rate' => $dailyRate,
                        'estimated_total' => $dailyRate * count($windows),
                        'estimated_days' => count($windows),
                    ]),
                ]);
                if (($data['supporting_document'] ?? null) instanceof UploadedFile) {
                    $document = app(BookingDocumentService::class)->storeDocument(
                        $booking, $data['supporting_document'], 'supporting_document', null
                    );
                    $supportingPath = $document->file_path;
                }
                $pdfPath = 'private/booking_documents/'.$booking->id.'/permohonan-revisi-'.Str::uuid().'.pdf';
                app(BookingDocumentService::class)->storeApplicationForm($booking->fresh(), null, $pdfPath);

                $order = (int) $booking->approvals()->max('step_order');
                $approval = BookingApproval::create([
                    'booking_id' => $booking->id, 'step_order' => $order + 1,
                    'role_name' => 'bau', 'step_name' => 'Verifikasi Revisi Eksternal (BAU)',
                    'deadline_hours' => 48, 'status' => 'pending',
                    'assigned_at' => now(), 'deadline_at' => now()->addHours(48),
                ]);
                BookingApproval::create([
                    'booking_id' => $booking->id, 'step_order' => $order + 2,
                    'role_name' => 'leadership', 'step_name' => 'Persetujuan Wadir II Setelah Revisi',
                    'deadline_hours' => 48, 'status' => 'waiting',
                ]);
                app(ApprovalNotificationService::class)->afterCommit($approval);
                BookingStatusHistory::create([
                    'booking_id' => $booking->id, 'old_status' => 'revision_required',
                    'new_status' => 'submitted', 'changed_by' => null,
                    'note' => 'Pemohon mengirim revisi; verifikasi BAU dimulai kembali.',
                    'created_at' => now(),
                ]);
                ActivityLog::create([
                    'user_id' => null, 'action' => 'guest_booking.revised',
                    'subject_type' => Booking::class, 'subject_id' => $booking->id,
                    'description' => 'Revisi pengajuan eksternal '.$booking->booking_code.' dikirim.',
                    'ip_address' => request()->ip(), 'created_at' => now(),
                ]);
            });
        } catch (\Throwable $exception) {
            if ($pdfPath) {
                Storage::disk('local')->delete($pdfPath);
            }
            if ($supportingPath) {
                Storage::disk('local')->delete($supportingPath);
            }
            throw $exception;
        }

        return compact('verificationToken', 'trackingToken');
    }
}
