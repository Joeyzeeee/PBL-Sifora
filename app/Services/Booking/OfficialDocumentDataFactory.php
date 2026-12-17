<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\RentalInvoice;
use App\Support\DocumentNumber;
use App\Support\StagingDemoMode;
use Carbon\CarbonInterface;

/** Maps immutable booking/invoice records into printable document snapshots. */
final class OfficialDocumentDataFactory
{
    /** @return array<string, mixed> */
    public function invoice(RentalInvoice $invoice): array
    {
        $invoice->loadMissing(['booking.guestApplicant', 'booking.facility', 'booking.sessions', 'payment']);
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $paymentStatus = (string) ($invoice->payment?->status ?? 'pending');

        return array_merge($this->identity(), [
            'is_production_demo' => \App\Support\ProductionDemo::marked($invoice->booking),
            'environment_label' => $this->environmentLabel($invoice->booking),
            'invoice_number' => $invoice->invoice_number,
            'booking_code' => $invoice->booking->booking_code,
            'issued_at' => $this->indonesianDate($invoice->issued_at, 'd F Y, H.i').' WIB',
            'due_at' => $this->indonesianDate($invoice->due_at, 'd F Y, H.i').' WIB',
            'applicant_name' => $invoice->booking->guestApplicant->name,
            'applicant_institution' => $invoice->booking->guestApplicant->institution_name,
            'event_name' => $invoice->booking->event_name,
            'facility_name' => $invoice->booking->facility->name,
            'schedule' => $this->schedule($invoice->booking),
            'billable_days' => $invoice->billable_days,
            'daily_rate' => $invoice->daily_rate,
            'subtotal' => $invoice->subtotal,
            'total' => $invoice->total,
            'invoice_status_label' => match ($invoice->status) {
                'paid' => 'LUNAS',
                'void' => 'DIBATALKAN',
                default => 'DITERBITKAN',
            },
            'payment_status' => $paymentStatus,
            'payment_status_label' => match ($paymentStatus) {
                'paid' => 'LUNAS TERVERIFIKASI',
                'paid_late' => 'PEMBAYARAN PERLU REKONSILIASI',
                'cancelled', 'expired' => 'DIBATALKAN',
                default => 'MENUNGGU PEMBAYARAN',
            },
            'payment_instruction' => $paymentStatus === 'paid'
                ? 'Pembayaran telah diverifikasi oleh SIFORA berdasarkan notifikasi transaksi Midtrans.'
                : 'Buka invoice melalui halaman Lacak Pengajuan yang terverifikasi, lalu pilih Bayar Sekarang untuk menyelesaikan pembayaran melalui Midtrans. Jangan mentransfer dana ke rekening pribadi.',
            'verification_url' => null,
        ]);
    }

    /**
     * Data Snapshot Dokumen A: Surat Permohonan Peminjaman Fasilitas
     *
     * @return array<string, mixed>
     */
    public function applicationForm(Booking $booking): array
    {
        $booking->loadMissing(['user', 'facility', 'organization.advisor', 'sessions', 'approvals.approver']);
        $version = $booking->document_version ?: 1;
        $submittedAt = $booking->submitted_at ?? now();

        $chair = $this->resolveSignatory($booking, 'organization_chair', 'chair', $booking->organization_id);
        $advisor = $this->resolveSignatory($booking, 'organization_advisor', 'advisor', $booking->organization_id);
        $bem = $this->resolveSignatory($booking, 'bem_president', 'bem_president', null, true);
        $wadirIii = $this->resolveSignatory($booking, 'wadir_iii', 'wadir_iii', null, true);
        $bauApproval = $booking->approvals->where('document_version', $version)->firstWhere('role_name', 'bau');

        $letterNo = DocumentNumber::forBooking(
            $booking->organization_snapshot['document_policy']['application_number_format']
                ?? config('sifora.documents.application_number_format'), $booking, true);
        $attachment = $booking->sessions->count() > 1 ? '1 (satu) Berkas Lampiran Jadwal' : '1 (satu) Berkas';

        return array_merge($this->identity(), [
            'environment_label' => $this->environmentLabel($booking),
            'booking_code' => $booking->booking_code,
            'document_version' => $version,
            'letter_number' => $letterNo,
            'recipient' => array_key_exists('organization_application_recipient', $booking->organization_snapshot['document_policy'] ?? [])
                ? $booking->organization_snapshot['document_policy']['organization_application_recipient']
                : config('sifora.documents.organization_application_recipient'),
            'attachment_text' => $attachment,
            'applicant_type' => $booking->applicant_type,
            'applicant_name' => $booking->organization_snapshot['student_name'] ?? $booking->user?->name ?? 'Mahasiswa Pemohon',
            'applicant_nim' => $booking->organization_snapshot['nim'] ?? $booking->user?->login_id ?? '-',
            'organization_name' => $booking->organization_snapshot['name'] ?? $booking->organization?->name,
            'committee_role' => $booking->organization_snapshot['committee_role'] ?? 'Penanggung Jawab Kegiatan',
            'event_name' => $booking->event_name,
            'purpose' => $booking->purpose,
            'facility_name' => $booking->organization_snapshot['facility_name'] ?? $booking->facility?->name ?? 'Fasilitas Kampus',
            'schedule' => $this->schedule($booking),
            'participant_count' => $booking->participant_count ?: 0,
            'submitted_date' => $this->indonesianDate($submittedAt, 'd F Y'),

            // Signatory Data Ormawa
            'chair_name' => $chair['name'],
            'chair_nim' => $chair['id_number'],
            'chair_status' => $chair['status'],
            'chair_decided_at' => $chair['decided_at'],
            'chair_title' => $chair['status'] === 'pending' && app(OrganizationApprovalService::class)->chairReviewerRequirement($booking) === 'unresolved'
                ? 'Memerlukan verifikasi kewenangan'
                : ($chair['position_snapshot'] === 'vice_chair'
                || ($chair['status'] === 'pending' && app(OrganizationApprovalService::class)->applicantNeedsViceChair($booking))
                    ? 'Wakil Ketua Organisasi' : 'Ketua Umum Organisasi'),

            'advisor_name' => $advisor['name'],
            'advisor_nip' => $advisor['id_number'],
            'advisor_status' => $advisor['status'],
            'advisor_decided_at' => $advisor['decided_at'],

            'bem_name' => $bem['name'],
            'bem_nim' => $bem['id_number'],
            'bem_status' => $bem['status'],
            'bem_decided_at' => $bem['decided_at'],
            'bem_title' => $bem['status'] === 'pending' && app(OrganizationApprovalService::class)->bemReviewerRequirement($booking) === 'unresolved'
                ? 'Memerlukan verifikasi kewenangan'
                : ($bem['position_snapshot'] === 'bem_vice_president'
                || ($bem['status'] === 'pending' && app(OrganizationApprovalService::class)->applicantNeedsBemVicePresident($booking))
                    ? 'Wakil Presiden BEM' : 'Presiden BEM Polinema'),

            'wadir_iii_name' => $wadirIii['name'],
            'wadir_iii_nip' => $wadirIii['id_number'],
            'wadir_iii_status' => $wadirIii['status'],
            'wadir_iii_decided_at' => $wadirIii['decided_at'],

            'bau_status' => $bauApproval?->status ?? 'waiting',
        ]);
    }

    /**
     * Data Snapshot Dokumen B: Surat Pernyataan Tanggung Jawab
     *
     * @return array<string, mixed>
     */
    public function responsibilityStatement(Booking $booking): array
    {
        $booking->loadMissing(['user', 'facility', 'organization.advisor', 'approvals.approver']);
        $version = $booking->document_version ?: 1;
        $submittedAt = $booking->submitted_at ?? now();

        $chair = $this->resolveSignatory($booking, 'organization_chair', 'chair', $booking->organization_id);
        $advisor = $this->resolveSignatory($booking, 'organization_advisor', 'advisor', $booking->organization_id);

        return array_merge($this->identity(), [
            'booking_code' => $booking->booking_code,
            'document_version' => $version,
            'letter_number' => DocumentNumber::forBooking(
                $booking->organization_snapshot['document_policy']['statement_number_format']
                    ?? config('sifora.documents.statement_number_format'), $booking, true),
            'applicant_name' => $booking->organization_snapshot['student_name'] ?? $booking->user?->name ?? 'Mahasiswa Pemohon',
            'applicant_nim' => $booking->organization_snapshot['nim'] ?? $booking->user?->login_id ?? '-',
            'applicant_phone' => $booking->organization_snapshot['student_phone'] ?? $booking->user?->phone,
            'applicant_email' => $booking->organization_snapshot['student_email'] ?? $booking->user?->email,
            'organization_name' => $booking->organization_snapshot['name'] ?? $booking->organization?->name,
            'committee_role' => $booking->organization_snapshot['committee_role'] ?? 'Penanggung Jawab Kegiatan',
            'event_name' => $booking->event_name,
            'facility_name' => $booking->organization_snapshot['facility_name'] ?? $booking->facility?->name ?? 'Fasilitas Kampus',
            'schedule' => $this->schedule($booking),
            'submitted_date' => $this->indonesianDate($submittedAt, 'd F Y'),
            'submitted_at' => $this->indonesianDate($submittedAt, 'd F Y, H.i'),

            'chair_name' => $chair['name'],
            'chair_nim' => $chair['id_number'],
            'chair_status' => $chair['status'],
            'chair_title' => $chair['status'] === 'pending' && app(OrganizationApprovalService::class)->chairReviewerRequirement($booking) === 'unresolved'
                ? 'Memerlukan verifikasi kewenangan'
                : ($chair['position_snapshot'] === 'vice_chair'
                || ($chair['status'] === 'pending' && app(OrganizationApprovalService::class)->applicantNeedsViceChair($booking))
                    ? 'Wakil Ketua Organisasi' : 'Ketua Umum Organisasi'),
            'advisor_name' => $advisor['name'],
            'advisor_nip' => $advisor['id_number'],
            'advisor_status' => $advisor['status'],
        ]);
    }

    /**
     * Data Snapshot Dokumen C: Lampiran Rincian Jadwal Penggunaan Fasilitas
     *
     * @return array<string, mixed>
     */
    public function scheduleAttachment(Booking $booking): array
    {
        $booking->loadMissing(['user', 'facility', 'organization', 'sessions']);
        $version = $booking->document_version ?: 1;
        $submittedAt = $booking->submitted_at ?? now();

        $totalMinutes = 0;
        $sessions = $booking->sessions->sortBy('session_number')->map(function ($s) use ($booking, &$totalMinutes) {
            $diff = $s->start_at && $s->end_at ? $s->end_at->diffInMinutes($s->start_at) : 0;
            $totalMinutes += $diff;

            return [
                'session_number' => $s->session_number,
                'day_date' => $this->indonesianDate($s->start_at, 'l, d F Y'),
                'start_time' => $s->start_at?->format('H.i').' WIB',
                'end_time' => $s->end_at?->format('H.i').' WIB',
                'facility_name' => $booking->organization_snapshot['facility_name'] ?? $booking->facility?->name ?? 'Fasilitas Kampus',
                'notes' => 'Sesi '.$s->session_number,
            ];
        })->values()->all();

        $totalHours = round($totalMinutes / 60, 1);

        return array_merge($this->identity(), [
            'booking_code' => $booking->booking_code,
            'document_version' => $version,
            'event_name' => $booking->event_name,
            'applicant_name' => $booking->organization_snapshot['student_name'] ?? $booking->user?->name ?? 'Mahasiswa Pemohon',
            'applicant_nim' => $booking->organization_snapshot['nim'] ?? $booking->user?->login_id ?? '-',
            'organization_name' => $booking->organization_snapshot['name'] ?? $booking->organization?->name,
            'facility_name' => $booking->organization_snapshot['facility_name'] ?? $booking->facility?->name ?? 'Fasilitas Kampus',
            'participant_count' => $booking->participant_count ?: 0,
            'submitted_date' => $this->indonesianDate($submittedAt, 'd F Y'),
            'sessions' => $sessions,
            'total_hours' => $totalHours,
        ]);
    }

    /** @return array<string, mixed> */
    public function permit(Booking $booking, string $number, CarbonInterface $issuedAt, ?string $verificationUrl, string $kind = PermitDocumentIdentity::OPERATIONAL): array
    {
        if ($kind !== app(PermitDocumentIdentity::class)->classify($booking)) {
            throw new \RuntimeException('Identitas dokumen tidak sesuai dengan data pengajuan dan tarif.');
        }
        $booking->loadMissing(['user.externalProfile', 'guestApplicant', 'facility', 'organization', 'sessions']);
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $issuedAt = $issuedAt->copy()->timezone($timezone);

        $attachment = $booking->sessions->count() > 1 ? '1 (satu) Berkas Lampiran Jadwal' : '-';

        return array_merge($this->identity(), [
            'is_simulation' => $kind === PermitDocumentIdentity::SIMULATION && ! \App\Support\ProductionDemo::marked($booking),
            'is_production_demo' => \App\Support\ProductionDemo::marked($booking),
            'environment_label' => $this->environmentLabel($booking),
            'document_number' => $number,
            'issued_at' => $this->indonesianDate($issuedAt, 'd F Y, H.i').' WIB',
            'issued_date' => $this->indonesianDate($issuedAt, 'd F Y'),
            'applicant_name' => $booking->guestApplicant?->name ?? $booking->organization_snapshot['student_name'] ?? $booking->user?->name ?? '-',
            'applicant_nim' => $booking->organization_snapshot['nim'] ?? $booking->user?->login_id,
            'applicant_institution' => $booking->guestApplicant?->institution_name ?? $booking->user?->externalProfile?->institution_name,
            'organization_name' => $booking->organization_snapshot['name'] ?? $booking->organization?->name,
            'event_name' => $booking->event_name,
            'purpose' => $booking->purpose,
            'facility_name' => $booking->organization_snapshot['facility_name'] ?? $booking->facility?->name ?? 'Fasilitas Kampus',
            'schedule' => $this->schedule($booking),
            'booking_code' => $booking->booking_code,
            'attachment_text' => $attachment,
            'signatory_title' => \App\Support\ProductionDemo::marked($booking) ? 'Wakil Direktur II' : config('sifora.documents.signatory_title'),
            'signatory_name' => \App\Support\ProductionDemo::marked($booking) ? null : config('sifora.documents.signatory_name'),
            'signatory_nip' => \App\Support\ProductionDemo::marked($booking) ? null : config('sifora.documents.signatory_nip'),
            'verification_url' => $verificationUrl,
        ]);
    }

    /**
     * Resolusi pejabat penanda tangan dan status persetujuan digital aktif
     *
     * @return array{name:?string, id_number:?string, is_approved:bool, status:string, status_label:string, position_snapshot:string, decided_at:?string}
     */
    private function resolveSignatory(Booking $booking, string $roleName, string $positionName, ?string $orgId, bool $isCampus = false): array
    {
        $version = $booking->document_version ?: 1;
        $approval = $booking->approvals
            ->where('document_version', $version)
            ->firstWhere('role_name', $roleName);

        $isApproved = $approval && $approval->status === 'approved'
            && $approval->approver && $approval->approver_id !== $booking->user_id
            && $approval->position_snapshot && $approval->decided_at;
        $identity = $isApproved
            ? ($booking->organization_snapshot['approval_identities'][(string) $version][$approval->id] ?? null)
            : null;
        $name = $isApproved ? ($identity['name'] ?? $approval->approver->name) : null;
        $idNumber = $isApproved ? ($identity['account_id'] ?? $approval->approver->login_id) : null;
        $decidedAt = $approval?->decided_at ? $this->indonesianDate($approval->decided_at, 'd/m/Y H.i').' WIB' : null;

        return [
            'name' => $name,
            'id_number' => $idNumber,
            'is_approved' => $isApproved,
            'status' => $isApproved ? 'approved' : ($approval?->status === 'approved' ? 'waiting' : ($approval?->status ?? 'waiting')),
            'status_label' => $isApproved ? 'DISETUJUI DIGITAL' : 'MENUNGGU PERSETUJUAN',
            'position_snapshot' => $approval?->position_snapshot ?? $positionName,
            'decided_at' => $decidedAt,
        ];
    }

    /** @return array<string, mixed> */
    private function identity(): array
    {
        return [
            'logo_path' => resource_path('pdf/logo-polinema.png'),
            'institution_name' => config('sifora.documents.institution_name'),
            'unit_name' => config('sifora.documents.unit_name'),
            'system_name' => config('sifora.documents.system_name'),
        ];
    }

    private function environmentLabel(Booking $booking): ?string
    {
        if (\App\Support\ProductionDemo::marked($booking)) {
            return \App\Support\ProductionDemo::TRANSACTION_LABEL;
        }
        return app(StagingDemoMode::class)->isDemoBooking($booking) ? StagingDemoMode::LABEL : null;
    }

    private function schedule(Booking $booking): string
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $start = $booking->start_at->copy()->timezone($timezone);
        $end = $booking->end_at->copy()->timezone($timezone);

        return $start->isSameDay($end)
            ? $this->indonesianDate($start, 'd F Y').' | '.$start->format('H.i').' - '.$end->format('H.i').' WIB'
            : $this->indonesianDate($start, 'd F Y H.i').' - '.$this->indonesianDate($end, 'd F Y H.i').' WIB';
    }

    private function indonesianDate(CarbonInterface $date, string $format): string
    {
        return $date->copy()
            ->timezone(config('app.timezone', 'Asia/Jakarta'))
            ->locale('id')
            ->translatedFormat($format);
    }
}
