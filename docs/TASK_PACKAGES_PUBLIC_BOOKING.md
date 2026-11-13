# Paket Implementasi Publik dan Peminjaman SIFORA

> **Pembaruan 12 November 2026 (invoice):** kontrak terbaru adalah pengajuan tamu Graha, BAU → Wadir II, tarif harian resmi berversi, invoice dan email setelah persetujuan akhir, lalu pembayaran Midtrans terverifikasi. Form mendukung beberapa hari dan revisi BAU. Baca entri terbaru `docs/TEAM_HANDOFF.md`; bagian paket historis di bawah bukan acuan tarif atau invoice.

> **Pembaruan 12 November 2026:** untuk implementasi baru, pengajuan tamu eksternal mengikuti **BAU → Wadir II → tagihan/pembayaran → Surat Izin**. Tahap Wadir II harus aktif hanya setelah BAU menyetujui; PDF permohonan tetap dibuat saat submit. Deskripsi BAU-saja dari 7 November di bawah adalah catatan historis. Lihat `docs/GUEST_EXTERNAL_DESIGN.md` dan entri terbaru `docs/TEAM_HANDOFF.md`.

Dokumen ini membagi prototipe `wip/prototype` kepada empat rekan. Setiap branch anggota dimulai dari base commit `5228b5c` atau `main` terbaru yang telah disepakati bersama. Prototipe adalah referensi perilaku dan tampilan; perubahan lokal lain pada branch WIP bukan bagian dari paket ini.

> **Keputusan terbaru, 7 November 2026:** alur eksternal publik sekarang **guest tanpa akun**, memakai form empat tahap (Identitas, Kegiatan, Jadwal, Konfirmasi), tanpa unggah PDF/berkas. PDF permohonan dibuat langsung saat submit, lalu **BAU saja → pembayaran → Surat Izin**. Alur akun eksternal lama dengan BAU/dosen/Wadir dipertahankan untuk kompatibilitas, tetapi bukan acuan UI publik. Gunakan `docs/GUEST_EXTERNAL_DESIGN.md` dan entri terbaru `docs/TEAM_HANDOFF.md` sebagai kontrak utama. Paket di bawah adalah rencana historis; rebase ke branch prototipe yang sudah memuat implementasi guest sebelum membagi pekerjaan.

## Kontrak bersama

- Navigasi publik: satu komponen header di Beranda, Panduan, dan Fasilitas. Empat item utama Beranda (`/`), Fasilitas, Panduan (`/panduan`), dan Lacak (`/lacak`) terlihat di semua halaman publik. Lacak memiliki form kode `EXT-...` untuk status umum; PDF dan pembayaran tetap memakai tautan pribadi dari email. Klik atau aktifkan Fasilitas dengan keyboard untuk memilih Katalog (`/fasilitas`) atau Pinjam (`/peminjaman/eksternal`) pada desktop dan mobile.
- Detail fasilitas: identitas fasilitas dan slot per jam. Hijau = tersedia; kuning = pengajuan guest masih pending; oranye = hold pembayaran aktif; merah = disetujui; hitam = diblokir; abu = waktu lewat. Jangan bocorkan identitas peminjam atau alasan blokir.
- Pihak eksternal publik: guest tanpa akun, form empat tahap tanpa upload, submit menghasilkan PDF **Permohonan** privat dan satu approval BAU. Setelah BAU menyetujui, booking berbayar masuk `awaiting_payment`; webhook terverifikasi menyelesaikan pembayaran dan menerbitkan Surat Izin. Alur akun eksternal lama tetap terpisah.
- Hanya tahap approval aktif yang boleh diputuskan. Surat Izin bukan PDF permohonan dan baru dapat diterbitkan setelah approval serta pembayaran jika berlaku. Email otomatis dikirim saat tahap reviewer aktif dan mengarah ke berkas terotorisasi.
- Setiap paket wajib memperbarui `docs/TEAM_HANDOFF.md`, melampirkan hasil test, dan melaporkan konflik file/dependensi sebelum merge.

## Paket 1 - Beranda dan Panduan

- Branch yang disarankan: `feature/public-home-guide`.
- Area: `routes/public.php`, `SiforaController::panduan`, `resources/views/sifora/index.blade.php`, `resources/views/public/guide.blade.php`, header/footer publik, `landing.css`, `public.css`, dan generator PDF panduan.
- Hasil: Beranda berfokus pada portofolio; Panduan menjadi URL sendiri dengan grid persyaratan per tipe pemohon, flow, dan unduhan PDF panduan aplikasi.
- Acceptance criteria: tautan desktop/mobile menuju route yang benar; tidak ada anchor Panduan ke Beranda; PDF berlabel panduan aplikasi dan dapat diunduh; halaman tanpa login dapat dibuka.
- Test: route Panduan, tautan navigasi, respons PDF, dan regresi landing.
- Batasan: SOP resmi kampus belum tersedia. Jangan menyebut PDF buatan aplikasi sebagai SOP resmi.

## Paket 2 - Katalog dan Kalender Fasilitas

- Branch yang disarankan: `feature/facility-schedule`.
- Area: `FacilityAvailability`, `SiforaController::fasilitasShow`, `resources/views/public/facility-show.blade.php`, stylesheet publik, dan test katalog.
- Hasil: katalog tetap membuka detail fasilitas; detail menampilkan slot jadwal per jam dengan warna dan label teks tersedia/terisi/berlalu.
- Acceptance criteria: booking dan blokir yang tumpang tindih menjadi merah, slot kosong mendatang hijau, waktu lalu abu; pemeriksaan server tetap menjadi sumber kebenaran; data privat tidak bocor.
- Test: jadwal bebas/terisi/blokir, rentang tanggal, dan privasi. Jalankan suite katalog pada PostgreSQL lokal jika tersedia.
- Dependensi: menu Katalog/Pinjam dari Paket 1 dapat diintegrasikan setelah salah satu PR masuk.

## Paket 3 - Form Eksternal dan PDF Permohonan

- Branch yang disarankan: `feature/external-booking-form`.
- Area: `BookingCreate`, view Livewire form, `BookingDocumentService`, `SimplePdf`, model Booking, migration partner organization, test booking.
- Hasil: form tiga tahap; organisasi kampus pendamping opsional yang memiliki dosen pembimbing; PDF permohonan dibuat saat submit dan disimpan privat sebagai dokumen booking.
- Acceptance criteria: validasi server pada setiap tahap dan submit; user eksternal tidak dapat meminjam fasilitas internal; jadwal bentrok ditolak; PDF dapat diunduh oleh pemohon/peninjau berhak; anggota organisasi pendamping tidak mendapat hak pemilik booking.
- Test: submit dengan/tanpa pendamping, PDF tersimpan, larangan spoof role, otorisasi unduh, dan konflik jadwal.
- Dependensi: migration harus direview dan dijalankan sebelum fitur dipakai pada database deployment.

## Paket 4 - Alur Peninjau dan Keputusan

- Branch yang disarankan: `feature/external-approval-flow`.
- Area: `BookingWorkflowService`, `ApprovalController`, `BookingPolicy`, `DashboardController`, `BookingTracker`, `ApprovalNotificationService`, `ApprovalActionRequired`, `PermitService`, `PaymentWebhookController`, dashboard BAU/dosen/pimpinan, route dan view peninjauan, test approval.
- Hasil: BAU menerima tahap pertama; dosen hanya untuk pendamping; Wadir/pimpinan menerima tahap terakhir; peninjau berhak membuka PDF dan memproses keputusan. Reviewer aktif mendapat email berisi tautan aman. Surat Izin digital dibuat setelah seluruh persetujuan dan pembayaran jika berlaku.
- Acceptance criteria: tahap belum aktif atau booking dibatalkan tidak dapat diputuskan; setiap keputusan menyimpan field schema yang benar dan jejak audit; tahap berikutnya aktif dengan deadline dan email; reviewer tanpa role/scope ditolak; penolakan/revisi tidak menerbitkan Surat Izin; revisi mengaktifkan ulang reviewer pemintanya; izin diterbitkan satu kali dan memuat URL verifikasi publik berbasis token.
- Test: urutan approval, email BAU/dosen/pimpinan aktif, otorisasi, status akhir, revisi/penolakan, pembayaran, izin PDF, dan akses PDF.
- Dependensi: paket ini membutuhkan migration dan model dari Paket 3. Kerjakan di branch yang berangkat dari Paket 3 setelah integrasi atau lakukan rebase terencana; hindari dua PR yang mengubah service booking bersamaan.

## Pekerjaan lanjutan di luar empat paket

- Dokumen SOP kampus resmi beserta versi dan penanggung jawab kontennya.
- Keputusan pemilik: email tahap Wadir dikirim ke semua akun `leadership` aktif yang memiliki email.
- Konfigurasi SMTP nyata dan uji pengiriman. `.env.example` memakai `MAIL_MAILER=log`.
- SOP resmi, format/kop/tanda tangan Surat Izin resmi, verifikasi QR, dan QA visual PDF. Izin sekarang berupa template digital teks.
- Periksa dan rapikan integrasi pembayaran yang lebih luas di luar perubahan status webhook pada paket ini.
- QA visual mobile/desktop dan verifikasi hasil PDF yang dirender.
