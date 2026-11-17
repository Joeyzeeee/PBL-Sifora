<?php

namespace App\Services\Booking;

use App\Models\Facility;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Support\FacilityAvailability;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingValidationService
{
    /**
     * Validasi kelayakan pemohon dan fasilitas.
     *
     * @return array<string, string> Daftar pesan error validasi (kosong jika valid)
     */
    public function validateEligibility(
        Facility $facility,
        User $user,
        ?int $participantCount = null,
        ?string $organizationId = null
    ): array {
        $errors = [];

        // 1. Status fasilitas harus aktif (available)
        if ($facility->status !== Facility::STATUS_ACTIVE) {
            $errors['facility_id'] = 'Fasilitas saat ini tidak aktif atau sedang dalam pemeliharaan.';
        }

        // 2. Pemohon eksternal hanya dapat memilih fasilitas yang mengizinkan pemohon luar
        if ($user->hasRole('external') && ! $facility->allow_external) {
            $errors['facility_id'] = 'Fasilitas ini hanya diperuntukkan bagi civitas akademika internal kampus.';
        }

        // 3. Kapasitas peserta
        if ($participantCount !== null) {
            if ($participantCount <= 0) {
                $errors['participant_count'] = 'Jumlah peserta harus lebih dari 0.';
            } elseif ($participantCount > $facility->capacity) {
                $errors['participant_count'] = "Jumlah peserta ({$participantCount}) melebihi batas kapasitas maksimal fasilitas ({$facility->capacity} orang).";
            }
        }

        // 4. Validasi kepemilikan dan kewenangan organisasi (jika diajukan atas nama ormawa)
        if ($organizationId) {
            $organization = Organization::find($organizationId);

            if (! $organization || ! $organization->is_active) {
                $errors['organization_id'] = 'Organisasi yang dipilih tidak ditemukan atau sudah tidak aktif.';
            } else {
                $membership = OrganizationMember::where('organization_id', $organizationId)
                    ->where('user_id', $user->id)
                    ->where('is_active', true)
                    ->first();

                if (! $membership) {
                    $errors['organization_id'] = 'Anda bukan anggota aktif dari organisasi yang dipilih.';
                } elseif (! $user->isOrganizationLead($organizationId)) {
                    $errors['organization_id'] = 'Hanya ketua atau penanggung jawab organisasi yang berwenang mengajukan peminjaman sarana atas nama organisasi.';
                }
            }
        }

        return $errors;
    }

    /**
     * Validasi jendela waktu (jam operasional, masa lalu, dan bentrok slot).
     *
     * @return array<string, string> Daftar pesan error jadwal (kosong jika valid)
     */
    public function validateSchedule(
        Facility $facility,
        CarbonInterface $start,
        CarbonInterface $end,
        ?string $ignoreBookingId = null
    ): array {
        $errors = [];

        // 1. Waktu selesai harus setelah waktu mulai
        if ($end->lessThanOrEqualTo($start)) {
            $errors['end_at'] = 'Waktu selesai harus setelah waktu mulai.';
        }

        // 2. Waktu mulai tidak boleh berada di masa lalu
        if ($start->isPast()) {
            $errors['start_at'] = 'Waktu mulai tidak boleh berada di masa lalu.';
        }

        // 3. Jam operasional fasilitas
        if (! FacilityAvailability::withinOperatingHours($facility, $start, $end)) {
            $errors['schedule'] = "Jadwal yang dipilih berada di luar jam operasional fasilitas ({$facility->hoursLabel()}).";
        }

        if (! empty($errors)) {
            return $errors;
        }

        // 4. Cek pemblokiran fasilitas (facility_blocks)
        $driver = DB::getDriverName();
        $startFormatted = $driver === 'pgsql' ? $start->toIso8601String() : $start->format('Y-m-d H:i:s');
        $endFormatted = $driver === 'pgsql' ? $end->toIso8601String() : $end->format('Y-m-d H:i:s');
        $nowFormatted = $driver === 'pgsql' ? Carbon::now()->toIso8601String() : Carbon::now()->format('Y-m-d H:i:s');

        $blockQuery = DB::table('facility_blocks')
            ->where('facility_id', $facility->id)
            ->where('start_at', '<', $endFormatted)
            ->where('end_at', '>', $startFormatted);
        FacilityAvailability::applyActiveBlockFilter($blockQuery);
        $blockConflict = $blockQuery->first(['reason']);

        if ($blockConflict) {
            $errors['schedule'] = 'Fasilitas sedang diblokir/dipesan untuk pemeliharaan pada rentang waktu ini (Alasan: '.$blockConflict->reason.').';
            return $errors;
        }

        if ($blockingMaint = FacilityAvailability::blockingMaintenanceTask($facility, $end)) {
            $errors['schedule'] = 'Fasilitas belum siap digunakan karena maintenance '.$blockingMaint->task_code.' belum diverifikasi selesai atau sedang dalam penahanan perbaikan BAU.';
            return $errors;
        }

        // 5. Cek bentrok dengan booking lain yang menahan slot
        $bookingQuery = DB::table('bookings')
            ->where('facility_id', $facility->id)
            ->where('status', '!=', 'draft')
            ->whereNotIn('status', FacilityAvailability::RELEASED_STATUSES)
            ->where(function ($w) use ($nowFormatted) {
                $w->where('status', '!=', FacilityAvailability::AWAITING_PAYMENT)
                    ->orWhereNull('payment_due_at')
                    ->orWhere('payment_due_at', '>', $nowFormatted);
            });
        FacilityAvailability::applyBookingWindowFilter($bookingQuery, $startFormatted, $endFormatted);


        if ($ignoreBookingId) {
            $bookingQuery->where('id', '!=', $ignoreBookingId);
        }

        if ($bookingQuery->exists()) {
            $errors['schedule'] = 'Fasilitas sudah dipesan atau sedang dalam proses persetujuan oleh pemohon lain pada jadwal tersebut.';
        }

        return $errors;
    }

    /**
     * Kunci baris fasilitas untuk transaksi dan verifikasi ketiadaan bentrok secara atomik.
     * Pendekatan row-level locking (Pessimistic Locking) aman untuk PostgreSQL / Supabase
     * guna mencegah race condition bentrok pemesanan concurrent.
     *
     * @throws ValidationException
     */
    public function lockAndVerifyAvailability(
        Facility $facility,
        CarbonInterface $start,
        CarbonInterface $end,
        ?string $ignoreBookingId = null
    ): void {
        // Ambil row lock pada fasilitas dalam transaksi DB aktif
        Facility::query()
            ->where('id', $facility->id)
            ->lockForUpdate()
            ->first();

        // Verifikasi jadwal secara real-time di bawah lock
        $scheduleErrors = $this->validateSchedule($facility, $start, $end, $ignoreBookingId);

        if (! empty($scheduleErrors)) {
            throw ValidationException::withMessages($scheduleErrors);
        }
    }
}
