<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

/** Programmatic A4 templates for official SIFORA documents. */
final class OfficialPdf
{
    /** @param array<string, mixed> $data */
    public static function invoice(array $data): string
    {
        $pdf = new PdfCanvas($data['logo_path'] ?? null);
        $pdf->newPage();
        self::header($pdf, $data);

        $demo = ! empty($data['is_production_demo']);
        $pdf->text(297.5, 724, 'INVOICE / TAGIHAN PENYEWAAN GRAHA', 15, true, [24, 52, 93], 'center');
        $pdf->text(297.5, 707, $demo ? ProductionDemo::INVOICE_LABEL : 'Dokumen penagihan - bukan surat izin penggunaan fasilitas', 9, $demo, $demo ? [155, 35, 35] : [80, 95, 116], 'center');

        $y = 678;
        $y = self::metaRow($pdf, $y, 'Nomor invoice', (string) $data['invoice_number']);
        $y = self::metaRow($pdf, $y, 'Kode pengajuan', (string) $data['booking_code']);
        $y = self::metaRow($pdf, $y, 'Tanggal terbit', (string) $data['issued_at']);
        $y = self::metaRow($pdf, $y, 'Batas pembayaran', (string) $data['due_at']);

        $pdf->fillRect(48, $y - 65, 499, 58, [242, 246, 252]);
        $pdf->text(62, $y - 22, 'DITAGIHKAN KEPADA', 8, true, [68, 84, 110]);
        $pdf->text(62, $y - 40, (string) $data['applicant_name'], 11, true, [20, 37, 63]);
        $pdf->wrappedText(300, $y - 39, 230, (string) ($data['applicant_institution'] ?: '-'), 9, 12, false, [68, 84, 110], 'right');
        $y -= 82;

        $pdf->text(48, $y, 'RINCIAN KEGIATAN', 9, true, [24, 52, 93]);
        $y -= 20;
        $y = self::detailRow($pdf, $y, 'Kegiatan', (string) $data['event_name']);
        $y = self::detailRow($pdf, $y, 'Fasilitas', (string) $data['facility_name']);
        $y = self::detailRow($pdf, $y, 'Jadwal', (string) $data['schedule']);
        $y -= 8;

        $tableTop = $y;
        $widths = [236, 72, 96, 95];
        $headers = ['Uraian', 'Jumlah Hari', 'Tarif Harian', 'Subtotal'];
        $x = 48;
        foreach ($headers as $index => $header) {
            $pdf->fillRect($x, $tableTop - 28, $widths[$index], 28, [24, 52, 93]);
            $pdf->text($x + ($index === 0 ? 10 : $widths[$index] / 2), $tableTop - 18, $header, 8, true, [255, 255, 255], $index === 0 ? 'left' : 'center');
            $x += $widths[$index];
        }
        $rowBottom = $tableTop - 76;
        $pdf->rect(48, $rowBottom, 499, 48, [203, 213, 225]);
        $x = 48;
        foreach ($widths as $index => $width) {
            if ($index > 0) {
                $pdf->line($x, $rowBottom, $x, $tableTop, [203, 213, 225]);
            }
            $x += $width;
        }
        $pdf->wrappedText(58, $tableTop - 45, 216, 'Sewa '.(string) $data['facility_name'], 9, 11, false, [20, 37, 63]);
        $pdf->text(48 + 236 + 36, $tableTop - 55, (string) $data['billable_days'].' hari', 9, false, [20, 37, 63], 'center');
        $pdf->text(48 + 236 + 72 + 86, $tableTop - 55, self::rupiah($data['daily_rate']), 9, false, [20, 37, 63], 'right');
        $pdf->text(547 - 10, $tableTop - 55, self::rupiah($data['subtotal']), 9, false, [20, 37, 63], 'right');

        $totalTop = $rowBottom - 12;
        $pdf->fillRect(324, $totalTop - 49, 223, 49, [232, 240, 250]);
        $pdf->text(338, $totalTop - 18, 'TOTAL TAGIHAN', 9, true, [24, 52, 93]);
        $pdf->text(533, $totalTop - 39, self::rupiah($data['total']), 16, true, [24, 52, 93], 'right');
        $y = $totalTop - 70;

        $statusColor = ($data['payment_status'] ?? '') === 'paid' ? [18, 120, 81] : [180, 83, 9];
        $pdf->text(48, $y, 'Status tagihan', 9, false, [80, 95, 116]);
        $pdf->text(155, $y, (string) $data['invoice_status_label'], 9, true, $statusColor);
        $pdf->text(310, $y, 'Status pembayaran', 9, false, [80, 95, 116]);
        $pdf->text(438, $y, (string) $data['payment_status_label'], 9, true, $statusColor);
        $y -= 32;

        $pdf->text(48, $y, 'PETUNJUK PEMBAYARAN', 9, true, [24, 52, 93]);
        $y -= 18;
        $y = $pdf->wrappedText(48, $y, 499, (string) $data['payment_instruction'], 9, 13, false, [48, 63, 84]);
        $y -= 10;
        $pdf->wrappedText(48, $y, 499, 'Nominal pada invoice merupakan snapshot tarif resmi saat penerbitan. Perubahan tarif berikutnya tidak mengubah total tagihan ini. Status pembayaran final mengikuti transaksi yang telah diverifikasi oleh SIFORA.', 8, 12, false, [80, 95, 116]);

        self::verification($pdf, $data, $demo ? ProductionDemo::TRANSACTION_LABEL : 'Invoice diterbitkan dari data pengajuan dan snapshot tarif SIFORA.');
        self::footer($pdf, 'Invoice Eksternal');

        return $pdf->render();
    }

    /**
     * Dokumen A: Surat Permohonan Peminjaman Fasilitas Mahasiswa/Organisasi
     *
     * @param  array<string, mixed>  $data
     */
    public static function applicationForm(array $data): string
    {
        $pdf = new PdfCanvas($data['logo_path'] ?? null);
        $pdf->newPage();
        self::header($pdf, $data);

        $isOrg = ($data['applicant_type'] ?? '') === 'organization';

        $pdf->text(297.5, 736, 'SURAT PERMOHONAN PEMINJAMAN FASILITAS', 12, true, [20, 37, 63], 'center');
        $pdf->text(297.5, 723, 'Dokumen Digital Pengajuan SIFORA (Versi '.($data['document_version'] ?? 1).')', 7.5, false, [80, 95, 116], 'center');

        $y = 702;
        $pdf->text(48, $y, 'Nomor', 8.5, false, [80, 95, 116]);
        $pdf->text(105, $y, ': '.(string) ($data['letter_number'] ?? '-'), 8.5, true, [20, 37, 63]);
        $pdf->text(547, $y, 'Malang, '.(string) ($data['submitted_date'] ?? date('d F Y')), 8.5, false, [20, 37, 63], 'right');
        $y -= 13;

        $pdf->text(48, $y, 'Lampiran', 8.5, false, [80, 95, 116]);
        $pdf->text(105, $y, ': '.(string) ($data['attachment_text'] ?? '1 (satu) Berkas'), 8.5, false, [20, 37, 63]);
        $y -= 13;

        $pdf->text(48, $y, 'Perihal', 8.5, false, [80, 95, 116]);
        $pdf->text(105, $y, ': Permohonan Izin Peminjaman Fasilitas Kampus', 8.5, true, [20, 37, 63]);
        $y -= 20;

        $pdf->text(48, $y, 'Kepada Yth.', 8.5, false, [20, 37, 63]);
        $y -= 11;
        $recipient = $isOrg
            ? (trim((string) ($data['recipient'] ?? '')) ?: 'TUJUAN SURAT MENUNGGU PENETAPAN SOP KAMPUS')
            : 'Pengelola Sarana Prasarana / Bagian Administrasi Umum (BAU)';
        $y = $pdf->wrappedText(48, $y, 499, $recipient, 8.5, 11, true, [20, 37, 63]);
        $pdf->text(48, $y, 'Politeknik Negeri Malang', 8.5, false, [20, 37, 63]);
        $y -= 11;
        $pdf->text(48, $y, 'di Tempat', 8.5, false, [20, 37, 63]);
        $y -= 18;

        $pdf->text(48, $y, 'Dengan hormat,', 8.5, false, [20, 37, 63]);
        $y -= 12;

        $leadText = $isOrg
            ? 'Sehubungan dengan rencana pelaksanaan kegiatan kemahasiswaan oleh '.(string) ($data['organization_name'] ?? 'Organisasi Mahasiswa').' Politeknik Negeri Malang, kami selaku panitia pelaksana mengajukan permohonan peminjaman fasilitas kampus dengan rincian sebagai berikut:'
            : 'Sehubungan dengan pelaksanaan kegiatan akademik/kemahasiswaan di lingkungan Politeknik Negeri Malang, saya selaku mahasiswa pemohon mengajukan permohonan peminjaman fasilitas dengan rincian sebagai berikut:';
        $y = $pdf->wrappedText(48, $y, 499, $leadText, 8.5, 12, false, [20, 37, 63]);
        $y -= 6;

        $pdf->fillRect(48, $y - 4, 499, 4, [242, 246, 252]);
        $y -= 16;
        $y = self::detailRow($pdf, $y, 'Nama Kegiatan', (string) $data['event_name']);
        $y = self::detailRow($pdf, $y, 'Tujuan / Keperluan', (string) ($data['purpose'] ?: '-'));
        $y = self::detailRow($pdf, $y, 'Fasilitas Kampus', (string) $data['facility_name']);
        $y = self::detailRow($pdf, $y, 'Waktu / Jadwal', (string) $data['schedule']);
        $y = self::detailRow($pdf, $y, 'Jumlah Peserta', (string) $data['participant_count'].' Orang');
        $picInfo = (string) $data['applicant_name'].' (NIM: '.(string) $data['applicant_nim'].')'.(! empty($data['committee_role']) ? ' - '.(string) $data['committee_role'] : '');
        $y = self::detailRow($pdf, $y, 'Penanggung Jawab', $picInfo);
        $y -= 8;

        $closingText = 'Demikian surat permohonan ini kami sampaikan. Kami berkomitmen untuk mematuhi seluruh tata tertib penggunaan fasilitas kampus, menjaga kebersihan, ketertiban, dan keutuhan sarana prasarana yang dipinjam. Atas perhatian dan perkenan Bapak/Ibu, kami sampaikan terima kasih.';
        $y = $pdf->wrappedText(48, $y, 499, $closingText, 8.5, 12, false, [20, 37, 63]);
        $y -= 10;

        if ($isOrg) {
            self::organizationEndorsements($pdf, $data, $y);
        } else {
            self::personalStudentEndorsements($pdf, $data, $y);
        }

        self::footer($pdf, 'Surat Permohonan Peminjaman');

        return $pdf->render();
    }

    /**
     * Dokumen B: Surat Pernyataan Tanggung Jawab Penggunaan Fasilitas
     *
     * @param  array<string, mixed>  $data
     */
    public static function responsibilityStatement(array $data): string
    {
        $pdf = new PdfCanvas($data['logo_path'] ?? null);
        $pdf->newPage();
        self::header($pdf, $data);

        $pdf->text(297.5, 735, 'SURAT PERNYATAAN TANGGUNG JAWAB PENGGUNAAN FASILITAS', 11.5, true, [20, 37, 63], 'center');
        $pdf->text(297.5, 722, 'Nomor: '.(string) ($data['letter_number'] ?? 'SP-TJ/SIFORA/'.now()->year.'/'.$data['booking_code']), 8, false, [80, 95, 116], 'center');

        $y = 698;
        $pdf->text(48, $y, 'Yang bertanda tangan di bawah ini:', 8.5, false, [20, 37, 63]);
        $y -= 14;

        $y = self::detailRow($pdf, $y, 'Nama Lengkap', (string) $data['applicant_name']);
        $y = self::detailRow($pdf, $y, 'NIM / No. Identitas', (string) $data['applicant_nim']);
        $y = self::detailRow($pdf, $y, 'Organisasi / Pemohon', (string) ($data['organization_name'] ?: 'Mahasiswa Pribadi'));
        $y = self::detailRow($pdf, $y, 'Jabatan dalam Panitia', (string) ($data['committee_role'] ?: 'Penanggung Jawab Kegiatan'));
        $y = self::detailRow($pdf, $y, 'Nomor Kontak / Email', (string) ($data['applicant_phone'] ?: ($data['applicant_email'] ?: '-')));
        $y -= 8;

        $pdf->text(48, $y, 'Selaku penanggung jawab permohonan penggunaan fasilitas kampus Politeknik Negeri Malang untuk:', 8.5, false, [20, 37, 63]);
        $y -= 14;
        $y = self::detailRow($pdf, $y, 'Nama Kegiatan', (string) $data['event_name']);
        $y = self::detailRow($pdf, $y, 'Fasilitas yang Digunakan', (string) $data['facility_name']);
        $y = self::detailRow($pdf, $y, 'Waktu / Jadwal', (string) $data['schedule']);
        $y -= 8;

        $pdf->text(48, $y, 'Dengan ini menyatakan dengan sungguh-sungguh bahwa:', 8.5, true, [20, 37, 63]);
        $y -= 13;

        $statements = [
            '1. Bersedia mematuhi seluruh tata tertib dan SOP penggunaan fasilitas sarana prasarana yang berlaku di Politeknik Negeri Malang.',
            '2. Bertanggung jawab penuh atas pemeliharaan ketertiban, keamanan, kebersihan, dan keutuhan fasilitas serta lingkungan sekitarnya selama kegiatan berlangsung.',
            '3. Bersedia menanggung dan mengganti segala bentuk kerusakan atau kehilangan inventaris, sarana, dan prasarana kampus yang timbul akibat pelaksanaan kegiatan ini sesuai ketentuan Politeknik Negeri Malang.',
            '4. Menggunakan fasilitas kampus semata-mata untuk kegiatan yang telah disetujui dalam permohonan dan tidak mengalihkan, menyewakan, atau memindahtangankan izin penggunaan fasilitas kepada pihak lain.',
            '5. Menyerahkan kembali fasilitas kepada petugas pengelola sarpras (BAU) tepat waktu sesuai jadwal izin dalam keadaan bersih, rapi, dan berfungsi dengan baik.',
        ];

        foreach ($statements as $st) {
            $y = $pdf->wrappedText(48, $y, 499, $st, 8, 11.5, false, [20, 37, 63]);
            $y -= 2;
        }

        $y -= 4;
        $closing = 'Demikian surat pernyataan ini saya buat dengan sebenarnya, penuh kesadaran dan rasa tanggung jawab tanpa paksaan dari pihak manapun, untuk dipergunakan sebagaimana mestinya.';
        $y = $pdf->wrappedText(48, $y, 499, $closing, 8, 11.5, false, [20, 37, 63]);
        $y -= 10;

        // Bukti Persetujuan Elektronik Box
        $pdf->fillRect(48, $y - 20, 499, 20, [242, 246, 252]);
        $pdf->rect(48, $y - 20, 499, 20, [203, 213, 225], 0.5);
        $consentProof = 'Bukti Elektronik: Pengaju telah menyetujui pernyataan dan ketentuan penggunaan fasilitas SIFORA pada '.($data['submitted_at'] ?? date('d F Y H:i')).' WIB.';
        $pdf->text(58, $y - 13, $consentProof, 7.5, false, [24, 52, 93]);
        $y -= 30;

        // Signatures area
        $pdf->text(48, $y, 'Mengetahui:', 8, true, [20, 37, 63]);
        $pdf->text(360, $y, 'Malang, '.(string) ($data['submitted_date'] ?? date('d F Y')), 8, false, [20, 37, 63]);
        $pdf->text(360, $y - 11, 'Yang Membuat Pernyataan,', 8, true, [20, 37, 63]);
        $y -= 14;

        if (! empty($data['organization_name'])) {
            $pdf->text(48, $y, (string) ($data['chair_title'] ?? 'Ketua Umum Organisasi'), 7.5, false, [80, 95, 116]);
            $pdf->text(48, $y - 32, (string) ($data['chair_name'] ?? 'Peninjau belum ditetapkan'), 8, true, [20, 37, 63]);
            $pdf->text(48, $y - 42, 'NIM. '.(string) ($data['chair_nim'] ?? '-'), 7.5, false, [80, 95, 116]);
            $pdf->text(48, $y - 51, ($data['chair_status'] ?? '') === 'approved' ? 'DISETUJUI DIGITAL' : 'MENUNGGU PERSETUJUAN', 6.5, true, [100, 116, 139]);

            $pdf->text(190, $y, 'Dosen Pembina', 7.5, false, [80, 95, 116]);
            $pdf->text(190, $y - 32, (string) ($data['advisor_name'] ?? 'Peninjau belum ditetapkan'), 8, true, [20, 37, 63]);
            $pdf->text(190, $y - 42, 'ID Akun. '.(string) ($data['advisor_nip'] ?? '-'), 7.5, false, [80, 95, 116]);
            $pdf->text(190, $y - 51, ($data['advisor_status'] ?? '') === 'approved' ? 'DISETUJUI DIGITAL' : 'MENUNGGU PERSETUJUAN', 6.5, true, [100, 116, 139]);
        } else {
            $pdf->text(48, $y, 'Pengelola Sarpras / BAU', 7.5, false, [80, 95, 116]);
            $pdf->text(48, $y - 32, 'Verifikasi Admin SIFORA', 8, true, [20, 37, 63]);
            $pdf->text(48, $y - 42, 'Bagian Administrasi Umum', 7.5, false, [80, 95, 116]);
        }

        $pdf->text(360, $y - 32, (string) $data['applicant_name'], 8, true, [20, 37, 63]);
        $pdf->text(360, $y - 42, 'NIM. '.(string) $data['applicant_nim'], 7.5, false, [80, 95, 116]);

        self::footer($pdf, 'Surat Pernyataan Tanggung Jawab');

        return $pdf->render();
    }

    /**
     * Dokumen C: Lampiran Rincian Jadwal Penggunaan Fasilitas (untuk multi-sesi/multi-tanggal)
     *
     * @param  array<string, mixed>  $data
     */
    public static function scheduleAttachment(array $data): string
    {
        $pdf = new PdfCanvas($data['logo_path'] ?? null);
        $pdf->newPage();
        self::header($pdf, $data);

        $pdf->text(297.5, 735, 'LAMPIRAN RINCIAN JADWAL PENGGUNAAN FASILITAS', 12, true, [20, 37, 63], 'center');
        $pdf->text(297.5, 722, 'Kode Pengajuan: '.(string) $data['booking_code'].' · Dokumen Versi: '.(string) ($data['document_version'] ?? 1), 8, false, [80, 95, 116], 'center');

        $y = 698;
        $y = self::detailRow($pdf, $y, 'Nama Kegiatan', (string) $data['event_name']);
        $y = self::detailRow($pdf, $y, 'Penyelenggara / Pemohon', (string) ($data['organization_name'] ?: $data['applicant_name']));
        $y = self::detailRow($pdf, $y, 'Fasilitas Kampus', (string) $data['facility_name']);
        $y = self::detailRow($pdf, $y, 'Jumlah Total Sesi', count($data['sessions'] ?? []).' Sesi Pertemuan');
        $y -= 10;

        // Table Header
        $tableTop = $y;
        $widths = [24, 125, 50, 50, 110, 140];
        $headers = ['No', 'Hari, Tanggal', 'Mulai', 'Selesai', 'Fasilitas / Ruang', 'Keterangan'];
        $x = 48;
        foreach ($headers as $index => $header) {
            $pdf->fillRect($x, $tableTop - 22, $widths[$index], 22, [24, 52, 93]);
            $isLeft = in_array($index, [1, 4, 5], true);
            $pdf->text($x + ($isLeft ? 6 : $widths[$index] / 2), $tableTop - 15, $header, 7.5, true, [255, 255, 255], $isLeft ? 'left' : 'center');
            $x += $widths[$index];
        }
        $y = $tableTop - 22;

        $sessions = (array) ($data['sessions'] ?? []);
        foreach ($sessions as $i => $session) {
            $dateLines = $pdf->wrap((string) ($session['day_date'] ?? '-'), 113, 7.5, false);
            $facilityLines = $pdf->wrap((string) ($session['facility_name'] ?? $data['facility_name']), 98, 7.5, false);
            $noteLines = $pdf->wrap((string) ($session['notes'] ?? 'Sesi '.($i + 1)), 128, 7.5, false);
            $rowH = max(18, max(count($dateLines), count($facilityLines), count($noteLines)) * 10 + 6);
            if ($y - $rowH < 120) {
                // Next page if table overflows
                self::footer($pdf, 'Lampiran Jadwal (Bersambung)');
                $pdf->newPage();
                self::header($pdf, $data);
                $pdf->text(297.5, 735, 'LAMPIRAN RINCIAN JADWAL (LANJUTAN)', 11, true, [20, 37, 63], 'center');
                $y = 705;
                $x = 48;
                foreach ($headers as $idx => $hdr) {
                    $pdf->fillRect($x, $y - 20, $widths[$idx], 20, [24, 52, 93]);
                    $isL = in_array($idx, [1, 4, 5], true);
                    $pdf->text($x + ($isL ? 6 : $widths[$idx] / 2), $y - 14, $hdr, 7.5, true, [255, 255, 255], $isL ? 'left' : 'center');
                    $x += $widths[$idx];
                }
                $y -= 20;
            }

            $bg = ($i % 2 === 0) ? [255, 255, 255] : [247, 249, 252];
            $pdf->fillRect(48, $y - $rowH, 499, $rowH, $bg);
            $pdf->rect(48, $y - $rowH, 499, $rowH, [226, 232, 240], 0.5);

            $x = 48;
            foreach ($widths as $wIdx => $w) {
                if ($wIdx > 0) {
                    $pdf->line($x, $y - $rowH, $x, $y, [226, 232, 240], 0.5);
                }
                $x += $w;
            }

            $pdf->text(48 + 12, $y - 12, (string) ($i + 1), 7.5, false, [20, 37, 63], 'center');
            foreach ($dateLines as $lineIndex => $line) {
                $pdf->text(48 + 24 + 6, $y - 11 - $lineIndex * 10, $line, 7.5, false, [20, 37, 63]);
            }
            $pdf->text(48 + 24 + 125 + 25, $y - 12, (string) ($session['start_time'] ?? '-'), 7.5, false, [20, 37, 63], 'center');
            $pdf->text(48 + 24 + 125 + 50 + 25, $y - 12, (string) ($session['end_time'] ?? '-'), 7.5, false, [20, 37, 63], 'center');

            foreach ($facilityLines as $lineIndex => $line) {
                $pdf->text(48 + 24 + 125 + 50 + 50 + 6, $y - 11 - $lineIndex * 10, $line, 7.5, false, [20, 37, 63]);
            }
            foreach ($noteLines as $lineIndex => $line) {
                $pdf->text(48 + 24 + 125 + 50 + 50 + 110 + 6, $y - 11 - $lineIndex * 10, $line, 7.5, false, [68, 84, 110]);
            }

            $y -= $rowH;
        }

        if ($y < 145) {
            self::footer($pdf, 'Lampiran Jadwal (Bersambung)');
            $pdf->newPage();
            self::header($pdf, $data);
            $pdf->text(297.5, 735, 'RINGKASAN LAMPIRAN JADWAL', 11, true, [20, 37, 63], 'center');
            $y = 695;
        }
        $y -= 16;
        $summary = 'Rincian: Total '.count($sessions).' sesi terjadwal | Estimasi Durasi: '.($data['total_hours'] ?? '-').' Jam | Peserta: '.((string) $data['participant_count']).' Orang';
        $pdf->text(48, $y, $summary, 7.5, true, [24, 52, 93]);
        $y -= 25;

        // Signatures area
        $pdf->text(48, $y, 'Mengetahui,', 8, false, [20, 37, 63]);
        $pdf->text(48, $y - 10, 'Pengelola Sarana Prasarana (BAU)', 8, true, [20, 37, 63]);
        $pdf->text(48, $y - 45, 'Bagian Administrasi Umum', 8, true, [20, 37, 63]);
        $pdf->text(48, $y - 55, 'Politeknik Negeri Malang', 7.5, false, [80, 95, 116]);

        $pdf->text(360, $y, 'Malang, '.(string) ($data['submitted_date'] ?? date('d F Y')), 8, false, [20, 37, 63]);
        $pdf->text(360, $y - 10, 'Penanggung Jawab Kegiatan,', 8, true, [20, 37, 63]);
        $pdf->text(360, $y - 45, (string) $data['applicant_name'], 8, true, [20, 37, 63]);
        $pdf->text(360, $y - 55, 'NIM. '.(string) $data['applicant_nim'], 7.5, false, [80, 95, 116]);

        self::footer($pdf, 'Lampiran Jadwal Penggunaan Fasilitas');

        return $pdf->render();
    }

    /**
     * Dokumen D: Surat Izin Penggunaan Fasilitas Kampus (Final Permit)
     *
     * @param  array<string, mixed>  $data
     */
    public static function permit(array $data): string
    {
        if (($data['is_simulation'] ?? false) === true) {
            return self::simulationPermit($data);
        }

        $pdf = new PdfCanvas($data['logo_path'] ?? null);
        $pdf->newPage();
        // Surat Izin diterbitkan oleh institusi/BAU, kop surat menggunakan kop dinas resmi kampus
        self::header($pdf, array_merge($data, ['organization_name' => null]));

        $demo = $data['is_production_demo'] ?? false;
        $pdf->text(297.5, 725, 'SURAT IZIN PENGGUNAAN FASILITAS KAMPUS', 13.5, true, [20, 37, 63], 'center');
        $pdf->text(297.5, 708, strtoupper((string) $data['facility_name']), 10.5, true, [24, 52, 93], 'center');
        if ($demo) {
            $pdf->text(297.5, 691, ProductionDemo::LABEL, 12, true, [155, 35, 35], 'center');
        }

        $y = 678;
        $y = self::metaRow($pdf, $y, 'Nomor', (string) $data['document_number']);
        $y = self::metaRow($pdf, $y, 'Tanggal terbit', (string) $data['issued_at']);
        $y = self::metaRow($pdf, $y, 'Lampiran', (string) ($data['attachment_text'] ?? '-'));
        $y = self::metaRow($pdf, $y, 'Perihal', 'Izin Penggunaan Fasilitas Kampus');
        $y -= 8;

        $recipientTitle = ! empty($data['organization_name'])
            ? (string) $data['applicant_name'].' / '.(string) $data['organization_name']
            : (string) ($data['applicant_name'] ?? 'Penanggung Jawab Kegiatan');
        $pdf->text(48, $y, 'Yth. '.$recipientTitle, 9, false, [20, 37, 63]);
        $pdf->text(48, $y - 13, 'di Tempat', 9, false, [20, 37, 63]);
        $y -= 38;

        $pdf->text(48, $y, 'Dengan hormat,', 9, false, [20, 37, 63]);
        $y -= 16;
        $lead = 'Berdasarkan permohonan penggunaan fasilitas yang telah diverifikasi dan disetujui secara berjenjang melalui sistem SIFORA, serta telah memenuhi seluruh ketentuan yang dipersyaratkan, dengan ini diberikan izin penggunaan fasilitas kampus dengan rincian berikut:';
        $y = $pdf->wrappedText(48, $y, 499, $demo ? 'Persetujuan ini tercatat dalam demonstrasi alur SIFORA. Dokumen ini tidak memberikan izin operasional penggunaan fasilitas kampus.' : $lead, 9, 13, false, [20, 37, 63]);
        $y -= 8;

        $pdf->fillRect(48, $y - 6, 499, 6, [242, 246, 252]);
        $y -= 18;
        $y = self::detailRow($pdf, $y, 'Pemohon', (string) $data['applicant_name']);
        if (! empty($data['organization_name'])) {
            $y = self::detailRow($pdf, $y, 'Organisasi', (string) $data['organization_name']);
        } elseif (! empty($data['applicant_institution'])) {
            $y = self::detailRow($pdf, $y, 'Instansi', (string) $data['applicant_institution']);
        }
        $y = self::detailRow($pdf, $y, 'Nama kegiatan', (string) $data['event_name']);
        $y = self::detailRow($pdf, $y, 'Keperluan', (string) ($data['purpose'] ?: '-'));
        $y = self::detailRow($pdf, $y, 'Fasilitas', (string) $data['facility_name']);
        $y = self::detailRow($pdf, $y, 'Jadwal', (string) $data['schedule']);
        $y = self::detailRow($pdf, $y, 'Kode pengajuan', (string) $data['booking_code']);
        $y -= 8;

        $terms = [
            '1. Izin ini hanya berlaku sah untuk kegiatan, jadwal, dan fasilitas yang tercantum. Penyelenggara wajib mematuhi ketentuan tata tertib kampus serta petunjuk pengelola sarana prasarana.',
            '2. Penyelenggara wajib memelihara ketertiban, keamanan, kebersihan, dan keselamatan fasilitas serta bertanggung jawab penuh atas segala kerusakan yang timbul selama masa penggunaan.',
            '3. Dilarang memindahtangankan, menyewakan, atau mengalihkan izin penggunaan fasilitas ini kepada pihak ketiga tanpa persetujuan tertulis dari pihak berwenang Politeknik Negeri Malang.',
            '4. Perubahan jadwal, perpanjangan waktu, atau kebutuhan fasilitas tambahan wajib dikoordinasikan dan disetujui pengelola fasilitas (BAU) sebelum pelaksanaan.',
            '5. Penyerahan kembali fasilitas setelah selesai kegiatan wajib dilakukan tepat waktu dalam kondisi bersih, rapi, dan berfungsi dengan baik kepada petugas BAU.',
        ];
        foreach ($demo ? [] : $terms as $term) {
            $y = $pdf->wrappedText(48, $y, 499, $term, 8, 11, false, [20, 37, 63]);
            $y -= 2;
        }
        $y -= 4;
        $pdf->wrappedText(48, $y, 499, $demo ? ProductionDemo::LABEL : 'Demikian surat izin ini diterbitkan untuk dipergunakan sebagaimana mestinya. Atas perhatian dan kerja sama Saudara, kami sampaikan terima kasih.', 8.5, 12, false, [20, 37, 63]);

        self::signature($pdf, $data);
        self::verification($pdf, $data, $demo ? ProductionDemo::LABEL : 'Dokumen resmi SIFORA. Keabsahan mengikuti status verifikasi digital kampus.');
        self::footer($pdf, 'Surat Izin Penggunaan Fasilitas');

        return $pdf->render();
    }

    /** A deliberately separate, single-page record of a staging test. */
    private static function simulationPermit(array $data): string
    {
        $pdf = new PdfCanvas(null);
        $pdf->newPage();
        $pdf->fillRect(0, 760, 595, 82, [126, 24, 24]);
        $pdf->text(297.5, 807, 'DOKUMEN UJI SIFORA - SIMULASI', 17, true, [255, 255, 255], 'center');
        $pdf->text(297.5, 782, 'SIMULASI - TIDAK BERLAKU SEBAGAI SURAT IZIN RESMI', 11, true, [255, 255, 255], 'center');
        $pdf->text(297.5, 739, 'CATATAN PENGUJIAN SISTEM', 11, true, [126, 24, 24], 'center');
        $pdf->wrappedText(48, 717, 499,
            'Dokumen ini hanya merekam alur pengujian SIFORA. Dokumen ini tidak memberikan izin penggunaan fasilitas kampus dan tidak memuat pengesahan pejabat.',
            9, 13, false, [80, 35, 35]);

        $y = 657;
        $y = self::metaRow($pdf, $y, 'Nomor uji', (string) $data['document_number']);
        $y = self::metaRow($pdf, $y, 'Waktu catatan', (string) $data['issued_at']);
        $y -= 12;
        $y = self::detailRow($pdf, $y, 'Pemohon uji', (string) $data['applicant_name']);
        $y = self::detailRow($pdf, $y, 'Kegiatan uji', (string) $data['event_name']);
        $y = self::detailRow($pdf, $y, 'Fasilitas uji', (string) $data['facility_name']);
        $y = self::detailRow($pdf, $y, 'Jadwal uji', (string) $data['schedule']);
        $y = self::detailRow($pdf, $y, 'Kode pengajuan', (string) $data['booking_code']);

        $pdf->fillRect(48, 192, 499, 66, [254, 235, 235]);
        $pdf->text(297.5, 231, 'BUKAN SURAT IZIN OPERASIONAL', 11, true, [126, 24, 24], 'center');
        $pdf->wrappedText(64, 213, 467,
            'Persetujuan dan pembayaran Sandbox dalam pengujian tidak menggantikan pengesahan resmi kampus.',
            8, 11, false, [80, 35, 35], 'center');

        $url = $data['verification_url'] ?? null;
        $pdf->fillRect(48, 76, 499, 91, [247, 249, 252]);
        if (is_string($url) && $url !== '') {
            $pdf->qr(58, 93, 56, $url);
            $pdf->text(126, 145, 'VERIFIKASI CATATAN UJI - BUKAN IZIN RESMI', 8, true, [126, 24, 24]);
            $pdf->wrappedText(126, 132, 410, $url, 6.5, 9, false, [68, 84, 110]);
            $pdf->wrappedText(126, 102, 410,
                'QR hanya memeriksa keberadaan dan integritas catatan simulasi di SIFORA.',
                7, 10, false, [80, 35, 35]);
        } else {
            $pdf->text(64, 142, 'VERIFIKASI CATATAN UJI - BUKAN IZIN RESMI', 8, true, [126, 24, 24]);
            $pdf->wrappedText(64, 124, 465,
                'QR publik tidak tersedia. Dokumen ini tetap hanya catatan simulasi dan bukan Surat Izin resmi.',
                8, 11, false, [80, 35, 35]);
        }
        $pdf->text(297.5, 39, 'SIMULASI - TIDAK BERLAKU SEBAGAI SURAT IZIN RESMI', 9, true, [126, 24, 24], 'center');

        return $pdf->render();
    }

    /** @param array<string, mixed> $data */
    public static function header(PdfCanvas $pdf, array $data): void
    {
        if (! empty($data['environment_label'])) {
            $pdf->text(297.5, 831, (string) $data['environment_label'], 7.5, true, [175, 34, 34], 'center');
        }
        if (! empty($data['is_preview'])) {
            $pdf->text(120, 833, 'CONTOH - BUKAN DOKUMEN RESMI', 8, true, [175, 34, 34]);
        }
        $pdf->image(48, 766, 62, 62);
        $institution = (string) ($data['institution_name'] ?? 'POLITEKNIK NEGERI MALANG');
        $orgName = ! empty($data['organization_name']) ? strtoupper((string) $data['organization_name']) : null;
        $unitName = ! empty($data['unit_name']) ? strtoupper((string) $data['unit_name']) : 'BAGIAN ADMINISTRASI UMUM';

        $pdf->text(327, 814, 'KEMENTERIAN PENDIDIKAN, KEBUDAYAAN, RISET, DAN TEKNOLOGI', 8.5, true, [18, 31, 55], 'center');
        $pdf->text(327, 800, $institution, 13, true, [18, 31, 55], 'center');
        if ($orgName) {
            $pdf->text(327, 786, $orgName, 10.5, true, [24, 52, 93], 'center');
            $pdf->text(327, 773, 'Jl. Soekarno-Hatta No. 9 Malang 65141 Telp (0341) 404424 - 404425 Fax (0341) 404420', 7.5, false, [68, 84, 110], 'center');
            $pdf->text(327, 762, 'Laman: www.polinema.ac.id | Sistem Informasi SIFORA', 7.5, false, [68, 84, 110], 'center');
        } else {
            $pdf->text(327, 786, $unitName, 10.5, true, [24, 52, 93], 'center');
            $pdf->text(327, 773, (string) ($data['system_name'] ?? 'SIFORA - SISTEM INFORMASI PEMINJAMAN FASILITAS'), 8.5, false, [68, 84, 110], 'center');
            $pdf->text(327, 762, 'Jl. Soekarno-Hatta No. 9 Malang 65141 | www.polinema.ac.id', 7.5, false, [68, 84, 110], 'center');
        }
        $pdf->line(48, 755, 547, 755, [24, 52, 93], 1.5);
        $pdf->line(48, 752, 547, 752, [24, 52, 93], 0.5);
    }

    /**
     * Area Pengesahan 5 Pejabat Organisasi Mahasiswa Polinema
     *
     * @param  array<string, mixed>  $data
     */
    private static function organizationEndorsements(PdfCanvas $pdf, array $data, float $y): void
    {
        $boxW = 236;
        $leftX = 48;
        $rightX = 311;
        $centerX = 180;

        // Tier 1: Pelaksana & Ketua Umum Ormawa
        self::signatoryBox($pdf, $leftX, $y, $boxW, 'Ketua Pelaksana / Pemohon,', [
            'name' => $data['applicant_name'] ?? 'Pemohon',
            'id_label' => 'NIM. '.($data['applicant_nim'] ?? '-'),
            'status' => 'submitted',
            'status_label' => 'PENGAJU FORMULIR',
            'note' => 'Diajukan: '.($data['submitted_date'] ?? date('d/m/Y')),
        ]);

        self::signatoryBox($pdf, $rightX, $y, $boxW, ($data['chair_title'] ?? 'Ketua Umum Organisasi').',', [
            'name' => $data['chair_name'] ?? 'Peninjau belum ditetapkan',
            'id_label' => 'NIM. '.($data['chair_nim'] ?? '-'),
            'status' => $data['chair_status'] ?? 'waiting',
            'status_label' => ($data['chair_status'] ?? '') === 'approved' ? 'DISETUJUI DIGITAL' : 'MENUNGGU PERSETUJUAN',
            'note' => ($data['chair_status'] ?? '') === 'approved' ? 'Tgl: '.($data['chair_decided_at'] ?? '-') : 'Otorisasi Tahap 1 SIFORA',
        ]);

        $y -= 54;

        // Tier 2: Dosen Pembina & Presiden BEM
        self::signatoryBox($pdf, $leftX, $y, $boxW, 'Dosen Pembina Organisasi,', [
            'name' => $data['advisor_name'] ?? 'Peninjau belum ditetapkan',
            'id_label' => 'ID Akun. '.($data['advisor_nip'] ?? '-'),
            'status' => $data['advisor_status'] ?? 'waiting',
            'status_label' => ($data['advisor_status'] ?? '') === 'approved' ? 'DISETUJUI DIGITAL' : 'MENUNGGU PERSETUJUAN',
            'note' => ($data['advisor_status'] ?? '') === 'approved' ? 'Tgl: '.($data['advisor_decided_at'] ?? '-') : 'Otorisasi Tahap 2 SIFORA',
        ]);

        self::signatoryBox($pdf, $rightX, $y, $boxW, ($data['bem_title'] ?? 'Presiden BEM Polinema').',', [
            'name' => $data['bem_name'] ?? 'Peninjau belum ditetapkan',
            'id_label' => 'NIM. '.($data['bem_nim'] ?? '-'),
            'status' => $data['bem_status'] ?? 'waiting',
            'status_label' => ($data['bem_status'] ?? '') === 'approved' ? 'DISETUJUI DIGITAL' : 'MENUNGGU PERSETUJUAN',
            'note' => ($data['bem_status'] ?? '') === 'approved' ? 'Tgl: '.($data['bem_decided_at'] ?? '-') : 'Otorisasi Tahap 3 SIFORA',
        ]);

        $y -= 54;

        // Tier 3: Wakil Direktur III (Mengetahui Pimpinan)
        self::signatoryBox($pdf, $centerX, $y, $boxW, 'Mengetahui: Wakil Direktur III,', [
            'name' => $data['wadir_iii_name'] ?? 'Peninjau belum ditetapkan',
            'id_label' => 'ID Akun. '.($data['wadir_iii_nip'] ?? '-'),
            'status' => $data['wadir_iii_status'] ?? 'waiting',
            'status_label' => ($data['wadir_iii_status'] ?? '') === 'approved' ? 'DISETUJUI DIGITAL' : 'MENUNGGU PERSETUJUAN',
            'note' => ($data['wadir_iii_status'] ?? '') === 'approved' ? 'Tgl: '.($data['wadir_iii_decided_at'] ?? '-') : 'Otorisasi Tahap 4 SIFORA',
        ]);
    }

    /**
     * Area Pengesahan Mahasiswa Pribadi
     *
     * @param  array<string, mixed>  $data
     */
    private static function personalStudentEndorsements(PdfCanvas $pdf, array $data, float $y): void
    {
        $boxW = 236;
        self::signatoryBox($pdf, 48, $y, $boxW, 'Mahasiswa Pemohon,', [
            'name' => $data['applicant_name'] ?? 'Pemohon',
            'id_label' => 'NIM. '.($data['applicant_nim'] ?? '-'),
            'status' => 'submitted',
            'status_label' => 'PENGAJU FORMULIR',
            'note' => 'Diajukan: '.($data['submitted_date'] ?? date('d/m/Y')),
        ]);

        self::signatoryBox($pdf, 311, $y, $boxW, 'Pengelola Sarpras / BAU,', [
            'name' => 'Bagian Administrasi Umum',
            'id_label' => 'Politeknik Negeri Malang',
            'status' => ($data['bau_status'] ?? '') === 'approved' ? 'approved' : 'waiting',
            'status_label' => ($data['bau_status'] ?? '') === 'approved' ? 'DISETUJUI DIGITAL' : 'MENUNGGU VERIFIKASI',
            'note' => 'Verifikasi Sarpras SIFORA',
        ]);
    }

    /**
     * Kotak Tanda Tangan / Persetujuan Digital Formal
     *
     * @param  array{name:string, id_label:string, status:string, status_label:string, note:string}  $signatory
     */
    private static function signatoryBox(PdfCanvas $pdf, float $x, float $y, float $width, string $title, array $signatory): void
    {
        $pdf->text($x, $y, $title, 7.5, true, [20, 37, 63]);
        $boxY = $y - 25;
        $boxH = 20;

        $isApp = $signatory['status'] === 'approved' || $signatory['status'] === 'submitted';
        $bg = $isApp ? [240, 248, 244] : [254, 249, 235];
        $border = $isApp ? [187, 247, 208] : [253, 230, 138];
        $textColor = $isApp ? [22, 101, 52] : [180, 83, 9];

        $pdf->fillRect($x, $boxY, $width, $boxH, $bg);
        $pdf->rect($x, $boxY, $width, $boxH, $border, 0.5);

        $pdf->text($x + 8, $boxY + 12, (string) $signatory['status_label'], 6.5, true, $textColor);
        $pdf->text($x + 8, $boxY + 4, (string) $signatory['note'], 6, false, [100, 116, 139]);

        $pdf->text($x, $boxY - 10, (string) $signatory['name'], 8, true, [20, 37, 63]);
        $pdf->text($x, $boxY - 19, (string) $signatory['id_label'], 7, false, [80, 95, 116]);
    }

    private static function metaRow(PdfCanvas $pdf, float $y, string $label, string $value): float
    {
        $pdf->text(48, $y, $label, 8.5, false, [80, 95, 116]);
        $pdf->text(146, $y, ':', 8.5, false, [80, 95, 116]);
        $lines = $pdf->wrap($value, 380, 8.5, true);
        foreach ($lines as $index => $line) {
            $pdf->text(160, $y - ($index * 11), $line, 8.5, true, [20, 37, 63]);
        }

        return $y - max(16, count($lines) * 11 + 4);
    }

    private static function detailRow(PdfCanvas $pdf, float $y, string $label, string $value): float
    {
        $lines = $pdf->wrap($value, 365, 8.5, false);
        $height = max(17, count($lines) * 11 + 5);
        $pdf->line(48, $y - $height + 4, 547, $y - $height + 4, [226, 232, 240], 0.5);
        $pdf->text(58, $y - 8, $label, 8, true, [68, 84, 110]);
        $pdf->text(158, $y - 8, ':', 8, false, [68, 84, 110]);
        foreach ($lines as $index => $line) {
            $pdf->text(172, $y - 8 - ($index * 11), $line, 8, false, [20, 37, 63]);
        }

        return $y - $height;
    }

    /** @param array<string, mixed> $data */
    private static function signature(PdfCanvas $pdf, array $data): void
    {
        $pdf->text(353, 195, 'Malang, '.(string) $data['issued_date'], 8.5, false, [20, 37, 63]);
        $pdf->text(353, 181, (string) ($data['signatory_title'] ?? 'Wakil Direktur II'), 8.5, true, [20, 37, 63]);
        if (! empty($data['signatory_name']) && ! empty($data['signatory_nip'])) {
            $pdf->text(353, 134, (string) $data['signatory_name'], 8.5, true, [20, 37, 63]);
            $pdf->line(353, 131, 530, 131, [20, 37, 63], 0.5);
            $pdf->text(353, 119, 'NIP '.(string) $data['signatory_nip'], 8, false, [20, 37, 63]);
            $pdf->text(353, 106, 'Pengesahan tercatat pada SIFORA', 7, false, [80, 95, 116]);
        } else {
            $pdf->text(353, 150, 'Persetujuan tercatat pada SIFORA', 8, true, [20, 37, 63]);
            $pdf->wrappedText(353, 137, 177, 'Nama dan NIP pejabat belum dikonfigurasi. Dokumen ini tidak mengklaim tanda tangan elektronik.', 7, 9.5, false, [120, 53, 15]);
        }
    }

    /** @param array<string, mixed> $data */
    private static function verification(PdfCanvas $pdf, array $data, string $note): void
    {
        $demo = ! empty($data['is_production_demo']);
        $url = $data['verification_url'] ?? null;
        $pdf->fillRect(48, 48, 499, 44, [247, 249, 252]);
        if (is_string($url) && $url !== '') {
            $pdf->qr(56, 52, 36, $url);
            $pdf->text(103, 78, $demo ? 'VERIFIKASI DOKUMEN DEMONSTRASI - BUKAN IZIN RESMI' : 'VERIFIKASI DOKUMEN DIGITAL RESMI', 7.5, true, $demo ? [155, 35, 35] : [24, 52, 93]);
            $pdf->wrappedText(103, 67, 430, $url, 6.5, 8.5, false, [68, 84, 110]);
            $pdf->text(103, 56, $note, 6.5, false, [80, 95, 116]);
        } else {
            $pdf->text(60, 76, $demo ? 'CATATAN DEMONSTRASI - BUKAN DOKUMEN RESMI' : 'VERIFIKASI DOKUMEN DIGITAL', 7.5, true, $demo ? [155, 35, 35] : [24, 52, 93]);
            $pdf->wrappedText(60, 64, 475, $demo ? 'Dokumen penagihan ini hanya untuk demonstrasi Midtrans Sandbox dan tidak berlaku sebagai tagihan resmi.' : 'URL/QR publik tidak dicetak karena domain HTTPS resmi belum dikonfigurasi.', 7, 9, false, [120, 53, 15]);
            $pdf->text(60, 53, $note, 6.5, false, [80, 95, 116]);
        }
    }

    private static function footer(PdfCanvas $pdf, string $type): void
    {
        $pdf->line(48, 34, 547, 34, [203, 213, 225], 0.5);
        $pdf->text(48, 22, 'SIFORA - Politeknik Negeri Malang', 7, false, [100, 116, 139]);
        $pdf->text(547, 22, 'A4 | '.$type, 7, false, [100, 116, 139], 'right');
    }

    private static function rupiah(mixed $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }
}

/** Lightweight PDF drawing surface that keeps SIFORA independent of system PDF binaries. */
final class PdfCanvas
{
    /** @var list<string> */
    private array $pages = [];

    /** @var array{data:string,width:int,height:int}|null */
    private ?array $image = null;

    public function __construct(?string $logoPath = null)
    {
        if ($logoPath && is_file($logoPath) && extension_loaded('gd')) {
            $source = @imagecreatefromstring((string) file_get_contents($logoPath));
            if ($source !== false) {
                $width = imagesx($source);
                $height = imagesy($source);
                $flat = imagecreatetruecolor($width, $height);
                $white = imagecolorallocate($flat, 255, 255, 255);
                imagefill($flat, 0, 0, $white);
                imagecopy($flat, $source, 0, 0, 0, 0, $width, $height);
                ob_start();
                imagejpeg($flat, null, 92);
                $data = (string) ob_get_clean();
                imagedestroy($source);
                imagedestroy($flat);
                $this->image = ['data' => $data, 'width' => $width, 'height' => $height];
            }
        }
    }

    public function newPage(): void
    {
        $this->pages[] = '';
    }

    /** @param array{int,int,int} $color */
    public function text(float $x, float $y, string $text, float $size = 10, bool $bold = false, array $color = [0, 0, 0], string $align = 'left'): void
    {
        if ($align !== 'left') {
            $width = $this->textWidth($text, $size, $bold);
            $x -= $align === 'center' ? $width / 2 : $width;
        }
        $font = $bold ? 'F2' : 'F1';
        $this->append($this->color($color, false)." BT /{$font} ".self::num($size).' Tf '.self::num($x).' '.self::num($y).' Td ('.self::escape($text).") Tj ET\n");
    }

    /** @param array{int,int,int} $color */
    public function wrappedText(float $x, float $y, float $width, string $text, float $size = 10, float $leading = 14, bool $bold = false, array $color = [0, 0, 0], string $align = 'left'): float
    {
        foreach ($this->wrap($text, $width, $size, $bold) as $line) {
            $this->text($align === 'right' ? $x + $width : $x, $y, $line, $size, $bold, $color, $align);
            $y -= $leading;
        }

        return $y;
    }

    /** @return list<string> */
    public function wrap(string $text, float $width, float $size, bool $bold = false): array
    {
        $paragraphs = preg_split('/\R/u', trim($text)) ?: [''];
        $lines = [];
        foreach ($paragraphs as $paragraph) {
            $words = preg_split('/\s+/u', trim($paragraph)) ?: [];
            $line = '';
            foreach ($words as $word) {
                $candidate = $line === '' ? $word : $line.' '.$word;
                if ($line !== '' && $this->textWidth($candidate, $size, $bold) > $width) {
                    $lines[] = $line;
                    $line = $word;
                } else {
                    $line = $candidate;
                }
            }
            $lines[] = $line;
        }

        return $lines ?: [''];
    }

    /** @param array{int,int,int} $color */
    public function line(float $x1, float $y1, float $x2, float $y2, array $color = [0, 0, 0], float $width = 1): void
    {
        $this->append($this->color($color, true).self::num($width).' w '.self::num($x1).' '.self::num($y1).' m '.self::num($x2).' '.self::num($y2)." l S\n");
    }

    /** @param array{int,int,int} $color */
    public function rect(float $x, float $y, float $width, float $height, array $color = [0, 0, 0], float $lineWidth = 1): void
    {
        $this->append($this->color($color, true).self::num($lineWidth).' w '.self::num($x).' '.self::num($y).' '.self::num($width).' '.self::num($height)." re S\n");
    }

    /** @param array{int,int,int} $color */
    public function fillRect(float $x, float $y, float $width, float $height, array $color): void
    {
        $this->append($this->color($color, false).self::num($x).' '.self::num($y).' '.self::num($width).' '.self::num($height)." re f\n");
    }

    public function image(float $x, float $y, float $width, float $height): void
    {
        if ($this->image) {
            $this->append('q '.self::num($width).' 0 0 '.self::num($height).' '.self::num($x).' '.self::num($y)." cm /Im1 Do Q\n");
        }
    }

    public function qr(float $x, float $y, float $size, string $value): void
    {
        $matrix = Encoder::encode($value, ErrorCorrectionLevel::M(), 'UTF-8')->getMatrix();
        $quiet = 4;
        $modules = $matrix->getWidth() + ($quiet * 2);
        $unit = $size / $modules;
        $this->fillRect($x, $y, $size, $size, [255, 255, 255]);
        for ($row = 0; $row < $matrix->getHeight(); $row++) {
            for ($column = 0; $column < $matrix->getWidth(); $column++) {
                if ($matrix->get($column, $row) === 1) {
                    $this->fillRect($x + (($column + $quiet) * $unit), $y + (($matrix->getHeight() - $row - 1 + $quiet) * $unit), $unit + 0.05, $unit + 0.05, [0, 0, 0]);
                }
            }
        }
    }

    public function render(): string
    {
        $objects = [null, null];
        $add = static function (string $object) use (&$objects): int {
            $objects[] = $object;

            return count($objects);
        };

        $regularFont = $add('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>');
        $boldFont = $add('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>');
        $imageId = null;
        if ($this->image) {
            $data = $this->image['data'];
            $imageId = $add('<< /Type /XObject /Subtype /Image /Width '.$this->image['width'].' /Height '.$this->image['height'].' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($data)." >>\nstream\n{$data}\nendstream");
        }

        $pageIds = [];
        foreach ($this->pages as $content) {
            $contentId = $add('<< /Length '.strlen($content)." >>\nstream\n{$content}endstream");
            $xObject = $imageId ? ' /XObject << /Im1 '.$imageId.' 0 R >>' : '';
            $pageIds[] = $add('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 '.$regularFont.' 0 R /F2 '.$boldFont.' 0 R >>'.$xObject.' >> /Contents '.$contentId.' 0 R >>');
        }
        $objects[0] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[1] = '<< /Type /Pages /Kids ['.implode(' ', array_map(fn (int $id) => $id.' 0 R', $pageIds)).'] /Count '.count($pageIds).' >>';

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf('%010d 00000 n ', $offset)."\n";
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }

    private function append(string $commands): void
    {
        if ($this->pages === []) {
            $this->newPage();
        }
        $this->pages[array_key_last($this->pages)] .= $commands;
    }

    /** @param array{int,int,int} $color */
    private function color(array $color, bool $stroke): string
    {
        return implode(' ', array_map(fn (int $value) => self::num($value / 255), $color)).($stroke ? " RG\n" : " rg\n");
    }

    public function textWidth(string $text, float $size, bool $bold = false): float
    {
        $latin = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text) ?: $text;
        $units = 0.0;
        foreach (str_split($latin) as $character) {
            $units += match (true) {
                str_contains('ilI.,:;!|\'`', $character) => 0.24,
                str_contains('mwMW@%&', $character) => 0.82,
                $character === ' ' => 0.28,
                ctype_upper($character) => 0.62,
                default => 0.52,
            };
        }

        return $units * $size * ($bold ? 1.03 : 1);
    }

    private static function escape(string $value): string
    {
        $latin = iconv('UTF-8', 'Windows-1252//TRANSLIT', $value) ?: $value;

        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $latin);
    }

    private static function num(float|int $number): string
    {
        return rtrim(rtrim(number_format((float) $number, 3, '.', ''), '0'), '.');
    }
}
