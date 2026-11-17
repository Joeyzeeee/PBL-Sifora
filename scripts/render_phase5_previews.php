<?php

use App\Support\SimplePdf;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$output = base_path('output/pdf');
if (! is_dir($output) && ! mkdir($output, 0775, true) && ! is_dir($output)) {
    throw new RuntimeException('Folder output/pdf tidak dapat dibuat.');
}

$commonIdentity = [
    'institution_name' => 'POLITEKNIK NEGERI MALANG',
    'unit_name' => 'BAGIAN ADMINISTRASI UMUM',
    'system_name' => 'SIFORA - SISTEM INFORMASI PEMINJAMAN FASILITAS',
    'logo_path' => resource_path('pdf/logo-polinema.png'),
    'is_preview' => true,
];

// Document A: Surat Permohonan Ormawa
$docAData = array_merge($commonIdentity, [
    'booking_code' => 'BK-20261116-ORM001',
    'document_version' => 1,
    'letter_number' => '042/UKM-RP/POLINEMA/XI/2026',
    'recipient' => 'Wakil Direktur II Politeknik Negeri Malang',
    'attachment_text' => '1 (satu) Berkas Lampiran Jadwal',
    'applicant_type' => 'organization',
    'applicant_name' => 'Muhammad Fikri Pratama',
    'applicant_nim' => '2241720088',
    'organization_name' => 'UKM Riset, Sains, dan Penalaran Mahasiswa',
    'committee_role' => 'Ketua Pelaksana Seminar Nasional',
    'event_name' => 'Seminar Nasional & Pameran Inovasi Teknologi 2026',
    'purpose' => 'Diseminasi hasil riset terapan mahasiswa dan kompetisi inovasi politeknik se-Jawa Timur.',
    'facility_name' => 'Auditorium Gedung Kuliah Bersama (GKB) Lantai 4',
    'schedule' => 'Senin, 07 Desember 2026 s.d. Rabu, 09 Desember 2026 (08.00 - 16.00 WIB)',
    'participant_count' => 250,
    'submitted_date' => '16 November 2026',

    // Pengesahan 5 Pejabat SIFORA
    'chair_name' => 'Ahmad Rifqi Santoso',
    'chair_nim' => '2141720015',
    'chair_status' => 'approved',
    'chair_decided_at' => '16/11/2026 09.15 WIB',

    'advisor_name' => 'Dr. Eng. Rosa Andrie Asmara, S.T., M.T.',
    'advisor_nip' => '198010102005011001',
    'advisor_status' => 'approved',
    'advisor_decided_at' => '16/11/2026 10.30 WIB',

    'bem_name' => 'Naufal Ihsan Maulana',
    'bem_nim' => '2141720042',
    'bem_status' => 'approved',
    'bem_decided_at' => '16/11/2026 11.45 WIB',

    'wadir_iii_name' => 'Dr. Eng. Anggit Murdani, S.T., M.Eng.',
    'wadir_iii_nip' => '197808242003121001',
    'wadir_iii_status' => 'approved',
    'wadir_iii_decided_at' => '16/11/2026 13.20 WIB',

    'bau_status' => 'approved',
]);

// Document B: Surat Pernyataan Tanggung Jawab
$docBData = array_merge($commonIdentity, [
    'booking_code' => 'BK-20261116-ORM001',
    'document_version' => 1,
    'letter_number' => 'SP-TJ/SIFORA/2026/BK-20261116-ORM001',
    'applicant_name' => 'Muhammad Fikri Pratama',
    'applicant_nim' => '2241720088',
    'applicant_phone' => '081234567890',
    'applicant_email' => 'fikri.pratama@student.polinema.ac.id',
    'organization_name' => 'UKM Riset, Sains, dan Penalaran Mahasiswa',
    'committee_role' => 'Ketua Pelaksana Seminar Nasional',
    'event_name' => 'Seminar Nasional & Pameran Inovasi Teknologi 2026',
    'facility_name' => 'Auditorium Gedung Kuliah Bersama (GKB) Lantai 4',
    'schedule' => 'Senin, 07 Desember 2026 s.d. Rabu, 09 Desember 2026 (08.00 - 16.00 WIB)',
    'submitted_date' => '16 November 2026',
    'submitted_at' => '16 November 2026, 08.30',

    'chair_name' => 'Ahmad Rifqi Santoso',
    'chair_nim' => '2141720015',
    'advisor_name' => 'Dr. Eng. Rosa Andrie Asmara, S.T., M.T.',
    'advisor_nip' => '198010102005011001',
]);

// Document C: Lampiran Jadwal
$docCData = array_merge($commonIdentity, [
    'booking_code' => 'BK-20261116-ORM001',
    'document_version' => 1,
    'event_name' => 'Seminar Nasional & Pameran Inovasi Teknologi 2026',
    'applicant_name' => 'Muhammad Fikri Pratama',
    'applicant_nim' => '2241720088',
    'organization_name' => 'UKM Riset, Sains, dan Penalaran Mahasiswa',
    'facility_name' => 'Auditorium Gedung Kuliah Bersama (GKB) Lantai 4',
    'participant_count' => 250,
    'submitted_date' => '16 November 2026',
    'sessions' => [
        [
            'session_number' => 1,
            'day_date' => 'Senin, 07 Desember 2026',
            'start_time' => '08.00 WIB',
            'end_time' => '16.00 WIB',
            'facility_name' => 'Auditorium GKB Lantai 4',
            'notes' => 'Hari ke-1: Pembukaan & Seminar Pleno',
        ],
        [
            'session_number' => 2,
            'day_date' => 'Selasa, 08 Desember 2026',
            'start_time' => '08.00 WIB',
            'end_time' => '16.00 WIB',
            'facility_name' => 'Auditorium GKB Lantai 4',
            'notes' => 'Hari ke-2: Pameran Inovasi & Presentasi Paralel',
        ],
        [
            'session_number' => 3,
            'day_date' => 'Rabu, 09 Desember 2026',
            'start_time' => '08.00 WIB',
            'end_time' => '16.00 WIB',
            'facility_name' => 'Auditorium GKB Lantai 4',
            'notes' => 'Hari ke-3: Grand Final & Closing Ceremony',
        ],
    ],
    'total_hours' => 24.0,
]);

// Document D: Surat Izin Penggunaan Fasilitas Final
$docDData = array_merge($commonIdentity, [
    'document_number' => '425/PL2.BAU/SIFORA-IZIN/XI/2026',
    'booking_code' => 'BK-20261116-ORM001',
    'issued_at' => '16 November 2026, 14.00 WIB',
    'issued_date' => '16 November 2026',
    'applicant_name' => 'Muhammad Fikri Pratama',
    'applicant_nim' => '2241720088',
    'organization_name' => 'UKM Riset, Sains, dan Penalaran Mahasiswa',
    'event_name' => 'Seminar Nasional & Pameran Inovasi Teknologi 2026',
    'purpose' => 'Diseminasi hasil riset terapan mahasiswa dan kompetisi inovasi politeknik se-Jawa Timur.',
    'facility_name' => 'Auditorium Gedung Kuliah Bersama (GKB) Lantai 4',
    'schedule' => 'Senin, 07 Desember 2026 s.d. Rabu, 09 Desember 2026 (08.00 - 16.00 WIB)',
    'attachment_text' => '1 (satu) Berkas Lampiran Jadwal',
    'signatory_title' => 'Pejabat penanda tangan menunggu penetapan SOP',
    'signatory_name' => null,
    'signatory_nip' => null,
    'verification_url' => null,
]);

$pathA = $output.'/SIFORA-Fase5-Surat-Permohonan-Ormawa.pdf';
$pathB = $output.'/SIFORA-Fase5-Surat-Pernyataan.pdf';
$pathC = $output.'/SIFORA-Fase5-Lampiran-Jadwal.pdf';
$pathD = $output.'/SIFORA-Fase5-Surat-Izin-Ormawa.pdf';

file_put_contents($pathA, SimplePdf::renderApplicationForm($docAData));
file_put_contents($pathB, SimplePdf::renderResponsibilityStatement($docBData));
file_put_contents($pathC, SimplePdf::renderScheduleAttachment($docCData));
file_put_contents($pathD, SimplePdf::renderPermit($docDData));

echo "PDFs generated successfully:\n";
echo "1. $pathA\n";
echo "2. $pathB\n";
echo "3. $pathC\n";
echo "4. $pathD\n";
