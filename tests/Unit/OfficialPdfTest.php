<?php

namespace Tests\Unit;

use App\Support\PublicDocumentUrl;
use App\Support\SimplePdf;
use Tests\TestCase;

class OfficialPdfTest extends TestCase
{
    public function test_simulation_permit_has_distinct_single_page_identity_without_official_claims(): void
    {
        $pdf = SimplePdf::renderPermit([
            'is_simulation' => true,
            'logo_path' => resource_path('pdf/logo-polinema.png'),
            'document_number' => 'UJI-SIFORA/EXT-TEST-001',
            'issued_at' => '23 November 2026, 10.00 WIB',
            'applicant_name' => 'Pemohon Sintetis',
            'event_name' => 'Kegiatan Sintetis',
            'facility_name' => 'Graha Uji',
            'schedule' => '01 Desember 2026',
            'booking_code' => 'EXT-TEST-001',
            'signatory_name' => 'Nama Pejabat Nyata',
            'signatory_nip' => 'NIP-PRIVATE-XYZ',
            'verification_url' => 'https://stage.example.test/dokumen/verifikasi/TESTTOKEN123456789012345678901234',
        ]);

        $this->assertStringContainsString('DOKUMEN UJI SIFORA - SIMULASI', $pdf);
        $this->assertStringContainsString('SIMULASI - TIDAK BERLAKU SEBAGAI SURAT IZIN RESMI', $pdf);
        $this->assertStringContainsString('VERIFIKASI CATATAN UJI - BUKAN IZIN RESMI', $pdf);
        $this->assertStringContainsString('QR hanya memeriksa keberadaan dan integritas catatan simulasi', $pdf);
        $this->assertStringContainsString('/Count 1', $pdf);
        $this->assertStringNotContainsString('/Im1', $pdf);
        foreach (['SURAT IZIN PENGGUNAAN FASILITAS KAMPUS', 'Dokumen resmi SIFORA',
            'VERIFIKASI DOKUMEN DIGITAL RESMI', 'Nama Pejabat Nyata', 'NIP-PRIVATE-XYZ',
            'diberikan izin penggunaan', 'KEMENTERIAN PENDIDIKAN'] as $claim) {
            $this->assertStringNotContainsString($claim, $pdf);
        }
    }

    public function test_invoice_is_a4_uses_logo_snapshot_amounts_and_verified_status(): void
    {
        $pdf = SimplePdf::renderInvoice([
            'logo_path' => resource_path('pdf/logo-polinema.png'),
            'institution_name' => 'POLITEKNIK NEGERI MALANG',
            'unit_name' => 'BAGIAN ADMINISTRASI UMUM',
            'system_name' => 'SIFORA - SISTEM INFORMASI PEMINJAMAN FASILITAS',
            'invoice_number' => 'INV-2026-EXT-20261114-GX54DK',
            'booking_code' => 'EXT-20261114-GX54DK',
            'issued_at' => '14 November 2026, 13.50 WIB',
            'due_at' => '15 November 2026, 13.50 WIB',
            'applicant_name' => 'Nama Pemohon Eksternal Sangat Panjang untuk Pengujian Tata Letak',
            'applicant_institution' => 'Organisasi Eksternal dengan Nama Resmi yang Panjang',
            'event_name' => 'Seminar Internasional dan Pameran Teknologi Berskala Besar',
            'facility_name' => 'Graha Polinema',
            'schedule' => '01 Desember 2026 08.00 - 03 Desember 2026 17.00 WIB',
            'billable_days' => 3,
            'daily_rate' => '1250000000.00',
            'subtotal' => '3750000000.00',
            'total' => '3750000000.00',
            'invoice_status_label' => 'LUNAS',
            'payment_status' => 'paid',
            'payment_status_label' => 'LUNAS TERVERIFIKASI',
            'payment_instruction' => 'Pembayaran telah diverifikasi oleh SIFORA berdasarkan notifikasi transaksi Midtrans.',
            'verification_url' => null,
        ]);

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('/MediaBox [0 0 595 842]', $pdf);
        $this->assertStringContainsString('/Im1', $pdf);
        $this->assertStringContainsString('Rp 3.750.000.000', $pdf);
        $this->assertStringContainsString('LUNAS TERVERIFIKASI', $pdf);
        $this->assertStringNotContainsString('127.0.0.1', $pdf);
        $this->assertStringNotContainsString('localhost', $pdf);
    }

    public function test_permit_does_not_invent_signatory_and_only_prints_public_https_verification(): void
    {
        config(['sifora.documents.public_base_url' => 'http://127.0.0.1:8000']);
        $this->assertNull(PublicDocumentUrl::verification('TOKEN123456789012345678901234567'));
        config(['sifora.documents.public_base_url' => 'https://temporary.trycloudflare.com']);
        $this->assertNull(PublicDocumentUrl::verification('TOKEN123456789012345678901234567'));

        $data = [
            'logo_path' => resource_path('pdf/logo-polinema.png'),
            'institution_name' => 'POLITEKNIK NEGERI MALANG',
            'unit_name' => 'BAGIAN ADMINISTRASI UMUM',
            'system_name' => 'SIFORA - SISTEM INFORMASI PEMINJAMAN FASILITAS',
            'document_number' => 'SIP/SIFORA/2026/EXT-20261114-GX54DK',
            'issued_at' => '14 November 2026, 14.10 WIB',
            'issued_date' => '14 November 2026',
            'applicant_name' => 'Nama Pemohon Eksternal Sangat Panjang untuk Pengujian',
            'applicant_institution' => 'Organisasi Eksternal',
            'event_name' => 'Seminar Internasional dan Pameran Teknologi',
            'purpose' => 'Penyelenggaraan seminar, pameran, dan kerja sama kelembagaan.',
            'facility_name' => 'Graha Polinema',
            'schedule' => '01 Desember 2026 | 08.00 - 17.00 WIB',
            'booking_code' => 'EXT-20261114-GX54DK',
            'signatory_title' => 'Wakil Direktur II',
            'signatory_name' => null,
            'signatory_nip' => null,
            'verification_url' => null,
        ];
        $localPdf = SimplePdf::renderPermit($data);
        $this->assertStringContainsString('Nama dan NIP pejabat belum dikonfigurasi', $localPdf);
        $this->assertStringContainsString('tidak mengklaim tanda tangan', $localPdf);
        $this->assertStringContainsString('elektronik.', $localPdf);
        $this->assertStringNotContainsString('localhost', $localPdf);
        $this->assertStringNotContainsString('127.0.0.1', $localPdf);

        config(['sifora.documents.public_base_url' => 'https://sifora.polinema.example']);
        $url = PublicDocumentUrl::verification('TOKEN123456789012345678901234567');
        $this->assertSame('https://sifora.polinema.example/dokumen/verifikasi/TOKEN123456789012345678901234567?view=html', $url);
        $publicPdf = SimplePdf::renderPermit(array_replace($data, ['verification_url' => $url]));
        $this->assertStringContainsString($url, $publicPdf);
    }

    public function test_application_form_renders_a4_letterhead_meta_and_endorsements(): void
    {
        $data = [
            'logo_path' => resource_path('pdf/logo-polinema.png'),
            'institution_name' => 'POLITEKNIK NEGERI MALANG',
            'organization_name' => 'UKM Olahraga',
            'system_name' => 'SIFORA - SISTEM INFORMASI PEMINJAMAN FASILITAS',
            'letter_number' => 'BK-20261116-TEST01/PERM/v1/2026',
            'document_version' => 1,
            'attachment_text' => '1 (satu) Berkas Lampiran Jadwal',
            'applicant_type' => 'organization',
            'applicant_name' => 'Ahmad Pelaksana',
            'applicant_nim' => '2241720001',
            'committee_role' => 'Ketua Pelaksana',
            'event_name' => 'Turnamen Futsal Mahasiswa Se-Polinema',
            'purpose' => 'Pengembangan minat dan bakat mahasiswa dalam bidang olahraga futsal.',
            'facility_name' => 'Lapangan Olahraga Pertamina',
            'schedule' => '01 Desember 2026 | 08.00 - 16.00 WIB',
            'participant_count' => 64,
            'submitted_date' => '16 November 2026',
            'chair_name' => 'Budi Ketua',
            'chair_nim' => '2141720002',
            'chair_status' => 'waiting',
            'advisor_name' => 'Drs. Pembina M.T.',
            'advisor_nip' => '197501012000031001',
            'advisor_status' => 'waiting',
            'bem_name' => 'Presiden BEM',
            'bem_nim' => '2141720099',
            'bem_status' => 'waiting',
            'wadir_iii_name' => 'Dr. Wadir III M.Kom.',
            'wadir_iii_nip' => '196805051995011002',
            'wadir_iii_status' => 'waiting',
        ];

        $pdf = SimplePdf::renderApplicationForm($data);
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('/MediaBox [0 0 595 842]', $pdf);
        $this->assertStringContainsString('SURAT PERMOHONAN PEMINJAMAN FASILITAS', $pdf);
        $this->assertStringContainsString('UKM Olahraga', $pdf);
        $this->assertStringContainsString('MENUNGGU PERSETUJUAN', $pdf);
        $this->assertStringContainsString('Ahmad Pelaksana', $pdf);
        $this->assertStringContainsString('2241720001', $pdf);
        $this->assertStringNotContainsString('localhost', $pdf);
        $this->assertStringNotContainsString('127.0.0.1', $pdf);

        // Uji saat sudah ada persetujuan digital
        $approvedData = array_replace($data, [
            'chair_status' => 'approved',
            'chair_decided_at' => '16/11/2026 14.30 WIB',
        ]);
        $approvedPdf = SimplePdf::renderApplicationForm($approvedData);
        $this->assertStringContainsString('DISETUJUI DIGITAL', $approvedPdf);
        $this->assertStringContainsString('16/11/2026 14.30 WIB', $approvedPdf);
    }

    public function test_responsibility_statement_renders_a4_and_contains_statement_points(): void
    {
        $data = [
            'logo_path' => resource_path('pdf/logo-polinema.png'),
            'institution_name' => 'POLITEKNIK NEGERI MALANG',
            'letter_number' => 'SP-TJ/SIFORA/2026/BK-20261116-TEST01',
            'document_version' => 1,
            'applicant_name' => 'Ahmad Pelaksana',
            'applicant_nim' => '2241720001',
            'applicant_phone' => '081234567890',
            'applicant_email' => 'ahmad@example.com',
            'organization_name' => 'UKM Olahraga',
            'committee_role' => 'Ketua Pelaksana',
            'event_name' => 'Turnamen Futsal Mahasiswa',
            'facility_name' => 'Lapangan Olahraga',
            'schedule' => '01 Desember 2026 | 08.00 - 16.00 WIB',
            'submitted_date' => '16 November 2026',
            'submitted_at' => '16 November 2026, 10.00',
            'chair_name' => 'Budi Ketua',
            'chair_nim' => '2141720002',
            'advisor_name' => 'Drs. Pembina M.T.',
            'advisor_nip' => '197501012000031001',
        ];

        $pdf = SimplePdf::renderResponsibilityStatement($data);
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('/MediaBox [0 0 595 842]', $pdf);
        $this->assertStringContainsString('SURAT PERNYATAAN TANGGUNG JAWAB', $pdf);
        $this->assertStringContainsString('Ahmad Pelaksana', $pdf);
        $this->assertStringContainsString('2241720001', $pdf);
        $this->assertStringContainsString('Bukti Elektronik:', $pdf);
        $this->assertStringContainsString('menyetujui pernyataan', $pdf);
    }

    public function test_schedule_attachment_renders_a4_and_displays_sessions(): void
    {
        $data = [
            'logo_path' => resource_path('pdf/logo-polinema.png'),
            'institution_name' => 'POLITEKNIK NEGERI MALANG',
            'booking_code' => 'BK-20261116-TEST01',
            'document_version' => 1,
            'event_name' => 'Turnamen Futsal Mahasiswa',
            'applicant_name' => 'Ahmad Pelaksana',
            'applicant_nim' => '2241720001',
            'organization_name' => 'UKM Olahraga',
            'facility_name' => 'Lapangan Olahraga',
            'participant_count' => 64,
            'submitted_date' => '16 November 2026',
            'total_hours' => 16.0,
            'sessions' => [
                [
                    'session_number' => 1,
                    'day_date' => 'Sabtu, 01 Desember 2026',
                    'start_time' => '08.00 WIB',
                    'end_time' => '16.00 WIB',
                    'facility_name' => 'Lapangan Olahraga',
                    'notes' => 'Babak Penyisihan',
                ],
                [
                    'session_number' => 2,
                    'day_date' => 'Minggu, 02 Desember 2026',
                    'start_time' => '08.00 WIB',
                    'end_time' => '16.00 WIB',
                    'facility_name' => 'Lapangan Olahraga',
                    'notes' => 'Babak Final',
                ],
            ],
        ];

        $pdf = SimplePdf::renderScheduleAttachment($data);
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('/MediaBox [0 0 595 842]', $pdf);
        $this->assertStringContainsString('LAMPIRAN RINCIAN JADWAL', $pdf);
        $this->assertStringContainsString('Sabtu, 01 Desember 2026', $pdf);
        $this->assertStringContainsString('Minggu, 02 Desember 2026', $pdf);
        $this->assertStringContainsString('Babak Penyisihan', $pdf);
        $this->assertStringContainsString('Babak Final', $pdf);
    }
}
