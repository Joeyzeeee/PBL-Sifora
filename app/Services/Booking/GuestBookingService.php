<?php

namespace App\Services\Booking;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\BookingSession;
use App\Models\BookingStatusHistory;
use App\Models\Facility;
use App\Models\FacilityDailyRate;
use App\Models\GuestApplicant;
use App\Support\FacilityAvailability;
use App\Support\GuestBookingWindows;
use App\Support\StagingDemoMode;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class GuestBookingService
{
    /** @return array{booking: Booking, token: string, verificationToken: string} */
    public function submit(array $data, string $submissionKey): array
    {
        $windows = GuestBookingWindows::fromInput($data);
        $start = $windows[0]['start'];
        $end = $windows[array_key_last($windows)]['end'];
        $token = Str::random(48);
        $verificationToken = Str::random(48);
        $savedPaths = [];

        try {
            $booking = DB::transaction(function () use ($data, $submissionKey, $start, $end, $windows, $token, $verificationToken, &$savedPaths): Booking {
                // Lock baris fasilitas juga dipakai saat BAU membuat hold, sehingga submit
                // dan keputusan reviewer melihat kondisi jadwal yang konsisten.
                $facility = Facility::whereKey($data['facility_id'])->lockForUpdate()->firstOrFail();
                if ($facility->status !== Facility::STATUS_ACTIVE || ! $facility->allow_external
                    || ! $facility->isGraha()) {
                    throw ValidationException::withMessages(['facility_id' => 'Fasilitas tidak tersedia untuk pihak eksternal.']);
                }
                if ($data['participant_count'] > $facility->capacity) {
                    throw ValidationException::withMessages(['participant_count' => 'Jumlah peserta melebihi kapasitas fasilitas.']);
                }
                foreach ($windows as $window) {
                    $reason = FacilityAvailability::reason($facility, $window['start'], $window['end']);
                    if ($reason !== null && $reason !== FacilityAvailability::REASON_PENDING) {
                        throw ValidationException::withMessages(['booking_date' => 'Jadwal tidak tersedia. Pilih waktu lain.']);
                    }
                }

                $dailyRate = (int) round((float) $facility->rental_price);
                $simulationRate = null;
                if (($data['_staging_demo'] ?? false) === true) {
                    $demo = app(StagingDemoMode::class);
                    $demo->assertSafe();
                    $simulationRate = FacilityDailyRate::query()
                        ->where('facility_id', $facility->id)
                        ->where('status', 'approved')
                        ->whereDate('effective_date', '<=', now()->toDateString())
                        ->where('note', 'like', '%'.StagingDemoMode::LABEL.'%')
                        ->orderByDesc('effective_date')
                        ->orderByDesc('approved_at')
                        ->first();
                    if (! $simulationRate || (float) $simulationRate->daily_amount <= 0) {
                        throw ValidationException::withMessages([
                            'facility_id' => 'Tarif simulasi staging yang aktif dan disetujui Wadir II belum tersedia.',
                        ]);
                    }
                    $dailyRate = (int) $simulationRate->daily_amount;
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
                    'price_amount' => $dailyRate * count($windows),
                    'pricing_snapshot' => [
                        'estimated_daily_rate' => $dailyRate,
                        'estimated_total' => $dailyRate * count($windows),
                        'estimated_days' => count($windows),
                        'staging_demo' => ($data['_staging_demo'] ?? false) === true,
                        'environment_label' => ($data['_staging_demo'] ?? false) === true ? StagingDemoMode::LABEL : null,
                        'facility_daily_rate_id' => $simulationRate?->id,
                    ],
                ]);

                foreach ($windows as $index => $window) {
                    BookingSession::create([
                        'booking_id' => $booking->id,
                        'session_number' => $index + 1,
                        'start_at' => $window['start'],
                        'end_at' => $window['end'],
                    ]);
                }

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
                    'tracking_expires_at' => now()->addDays(90),
                    'email_verification_token_hash' => hash('sha256', $verificationToken),
                    'email_verification_expires_at' => now()->addDays(2),
                    'submission_key' => $submissionKey,
                ]);

                if (($data['supporting_document'] ?? null) instanceof UploadedFile) {
                    $document = app(BookingDocumentService::class)->storeDocument(
                        $booking, $data['supporting_document'], 'supporting_document', null
                    );
                    $savedPaths[] = $document->file_path;
                }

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

                BookingApproval::create([
                    'booking_id' => $booking->id,
                    'step_order' => 2,
                    'role_name' => 'leadership',
                    'step_name' => 'Persetujuan Wadir II',
                    'deadline_hours' => 48,
                    'status' => 'waiting',
                ]);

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

            return compact('booking', 'token', 'verificationToken');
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
