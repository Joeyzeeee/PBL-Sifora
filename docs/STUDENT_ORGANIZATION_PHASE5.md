# Fase 5 — Generator PDF Otomatis Pengajuan Mahasiswa

Tanggal: 16 November 2026.
> **Catatan 17 November 2026:** istilah “resmi” dalam laporan implementasi ini adalah tujuan desain, bukan pengesahan kampus. Tujuan Surat Permohonan organisasi kini ditetapkan **Wadir II** oleh pemilik proyek. Seluruh peminjaman mahasiswa gratis; pembayaran hanya untuk penyewaan eksternal Graha. Identitas pejabat, nomor surat, kop, logo, dan domain verifikasi masih memerlukan pengesahan kampus. PDF pratinjau diberi tanda contoh. Lihat `docs/STUDENT_ORGANIZATION_PHASE6.md` dan `docs/INTERNAL_FREE_EXTERNAL_PAID_2026-11-17.md` untuk status terbaru.
Cakupan: Pembuatan otomatis dokumen resmi pengajuan fasilitas kampus oleh mahasiswa (Surat Permohonan, Surat Pernyataan Tanggung Jawab, Lampiran Jadwal, dan Surat Izin Final) berbasis canvas PDF internal SIFORA, terintegrasi penuh dengan workflow persetujuan digital Fase 4.

## 1. Implementasi Utama

1. **Eliminasi Pembuatan & Unggah Surat Manual:**
   - Mahasiswa tidak perlu lagi membuat dokumen Word/PDF permohonan dan surat pernyataan sendiri di luar sistem.
   - SIFORA secara otomatis menyusun dan menghasilkan dokumen PDF resmi saat formulir disubmit (`StudentBookingWizard::submit` untuk organisasi dan `BookingWorkflowService::initializeBookingWorkflow` untuk mahasiswa pribadi).

2. **Empat Jenis Dokumen Resmi:**
   - **Dokumen A (Surat Permohonan Peminjaman Fasilitas):**
     Format formal dinas sesuai foto referensi UKM Politeknik Negeri Malang: Kop institusi & ormawa, nomor surat sistematis, tanggal surat, perihal, tujuan pejabat, rincian permohonan, dan area pengesahan berjenjang 5 pejabat (Ketua Pelaksana, Ketua Umum Ormawa, Dosen Pembina, Presiden BEM, dan Mengetahui Wadir III). Dilengkapi status dinamis (*PENGAJU FORMULIR*, *DISETUJUI DIGITAL*, *MENUNGGU PERSETUJUAN*) tanpa grafik tanda tangan palsu.
   - **Dokumen B (Surat Pernyataan Tanggung Jawab):**
     Memuat identitas lengkap penanggung jawab (Nama, NIM, Organisasi/Pribadi, Jabatan, Kontak), fasilitas, 5 butir klausul komitmen resmi kampus (tata tertib, keamanan/kebersihan, ganti rugi kerusakan sarpras, larangan pengalihan izin, pengembalian tepat waktu), box bukti elektronik dengan stempel waktu submit, dan area penanda tanganan.
   - **Dokumen C (Lampiran Rincian Jadwal Fasilitas):**
     Dihasilkan otomatis jika peminjaman memiliki multi-sesi/multi-tanggal. Menampilkan tabel sesi berpenomoran, hari/tanggal, jam mulai, jam selesai, fasilitas/ruang, keterangan kegiatan, total jam estimasi, dan area tanda tangan.
   - **Dokumen D (Surat Izin Penggunaan Fasilitas Final):**
     Diterbitkan HANYA setelah seluruh persetujuan wajib Fase 4 lengkap 100% dan verifikasi pembayaran selesai (apabila fasilitas berbayar). Menggunakan kop dinas kampus (BAU), nomor surat resmi izin, identitas pemohon, ketentuan izin, pengesahan pejabat berwenang (Wadir II / BAU), dan QR Code verifikasi publik.

3. **Versioning Dokumen & Jejak Persetujuan:**
   - Setiap kali terjadi revisi (`restartAfterRevision`), nomor versi dokumen naik (`bookings.document_version`), dan dokumen baru dibuat ulang dengan penomoran versi baru (`-v2.pdf`, dst). Dokumen lama tetap tersimpan aman di disk privat untuk audit trail.
   - Setelah audit Fase 6, setiap keputusan membuat snapshot PDF Surat Permohonan baru. File dan versi yang pernah ditinjau tidak ditimpa.

4. **Keamanan & Verifikasi Dokumen Publik:**
   - Dokumen fisik PDF disimpan di disk privat lokal (`Storage::disk('local')`).
   - Pratinjau dokumen (`?preview=1`) dan unduhan dokumen dilindungi oleh otorisasi gate `BookingPolicy::view`.
   - Verifikasi publik (`route('document.verify', ['token' => $token])`) menggunakan token SHA-256 yang aman dari perusakan (tamper-proof).
   - Verifikasi publik melindungi privasi pemohon (privacy-preserving): hanya menampilkan nama fasilitas, jadwal waktu, status keabsahan, dan nomor dokumen resmi. Data pribadi mahasiswa (NIM, nomor HP, email) tidak dipublikasikan ke publik.
   - Jika konfigurasi `SIFORA_PUBLIC_DOCUMENT_BASE_URL` belum diset ke HTTPS resmi (atau masih localhost/tunnel), QR Code tidak dicetak dan sistem memberikan catatan bahwa keabsahan diverifikasi di internal kampus, mencegah pemalsuan URL.

## 2. File yang Dibuat & Diperbarui

- **Baru:**
  - `app/Support/OfficialPdf.php`: Generator PDF canvas native (zero-dependency PDF 1.4) untuk seluruh dokumen A, B, C, D, Invoice, tabel jadwal, dan kotak otorisasi digital.
  - `app/Support/PublicDocumentUrl.php`: Resolver URL verifikasi publik yang memvalidasi protokol HTTPS resmi.
  - `app/Services/Booking/OfficialDocumentDataFactory.php`: Pemetaan model booking, posisi ormawa aktif, sesi, dan invoice ke snapshot dokumen cetak.
  - `resources/views/public/verification-result.blade.php`: Halaman publik responsif untuk pengecekan validitas dokumen.
  - `scripts/render_phase5_previews.php`: Skrip uji visual untuk merender contoh keempat jenis dokumen.
  - `tests/Unit/OfficialPdfTest.php`: Unit test untuk generator PDF.
  - `tests/Feature/Booking/Phase5DocumentGeneratorTest.php`: 6 integration test komprehensif untuk pengujian alur otomatis generator dokumen.
  - `docs/STUDENT_ORGANIZATION_PHASE5.md`: Dokumentasi implementasi Fase 5 ini.

- **Diperbarui:**
  - `app/Support/SimplePdf.php`: Ditambahkan wrapper untuk merender Dokumen A, B, dan C.
  - `app/Services/Booking/BookingDocumentService.php`: Ditambahkan metode sinkronisasi dokumen mahasiswa (`syncStudentApplicationDocuments`) dan penyegaran persetujuan (`refreshApplicationDocuments`).
  - `app/Services/Booking/OrganizationApprovalService.php`: Integrasi penyegaran dokumen saat persetujuan disetujui dan pembuatan dokumen versi baru saat revisi.
  - `app/Services/Booking/BookingWorkflowService.php`: Integrasi pembuatan dokumen otomatis pada pengajuan mahasiswa pribadi.
  - `app/Livewire/Bookings/StudentBookingWizard.php`: Pemanggilan generator dokumen saat submit berhasil.
  - `app/Http/Controllers/BookingDocumentController.php`: Dukungan pratinjau inline (`?preview=1`).
  - `app/Http/Controllers/DocumentVerificationController.php`: Penyajian hasil verifikasi dalam format JSON API dan tampilan HTML responsif (`?view=html`).
  - `resources/views/livewire/bookings/booking-tracker.blade.php`: Penambahan tombol Pratinjau di samping tombol Unduh.
  - `resources/views/dashboard/approval-review.blade.php`: Penambahan tombol Pratinjau dan Unduh dokumen terlampir bagi reviewer pejabat.
  - `tests/Feature/Booking/StudentBookingWizardTest.php`: Penyesuaian asersi dokumen submitted (dari 1 menjadi 3 dokumen otomatis).

## 3. Hasil Pengujian & Verifikasi Visual

- Seluruh 60 automated tests di PHPUnit berhasil (0 failed, 378 assertions).
- Verifikasi visual resolusi tinggi (1190 x 1684 px) menggunakan `pypdfium2` memastikan:
  - Margin 48pt konsisten pada format A4 portrait.
  - Tipografi Helvetica dan Helvetica-Bold proporsional.
  - Kop resmi Politeknik Negeri Malang dengan logo resmi dan garis ganda (1.5pt dan 0.5pt).
  - Kolom tabel jadwal dan keterangan terdistribusi rapi tanpa teks bertumpukan.
  - Grid otorisasi 5 pejabat terisi status resmi SIFORA tanpa tanda tangan gambar palsu.
  - Kotak QR verifikasi dan teks keabsahan dokumen tidak saling tumpang tindih.
