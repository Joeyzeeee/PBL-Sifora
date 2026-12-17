# Email SIFORA dan unduh langsung Surat Izin — 18 November 2026

## Cakupan

- Email eksternal untuk penerimaan/verifikasi, pengiriman ulang tautan pribadi, status, invoice, dan konfirmasi pembayaran memakai layout SIFORA berbahasa Indonesia dengan HTML tabel, CSS inline, fallback teks, logo aset proyek, serta penanda lingkungan pengujian.
- Email pembayaran mempunyai dua aksi: unduh PDF Surat Izin langsung dan buka lacak pribadi. Kedua URL ditandatangani selama 7 hari. PDF yang diunduh adalah berkas private storage yang telah diterbitkan; GET unduh tidak membuat PDF atau mengubah status.
- Pemeriksaan unduh mensyaratkan booking tamu eksternal Graha yang approved, urutan dan status approval BAU/Wadir, invoice dan payment paid dengan nominal konsisten, GeneratedDocument aktif, BookingDocument milik booking yang sama, dan berkas ada.
- Permintaan lacak publik berdasarkan kode hanya menampilkan status dan tidak menerbitkan URL dokumen. Jika tautan kedaluwarsa, halaman mengarahkan pengguna meminta tautan baru melalui kode dan email PIC. Signature yang diubah ditolak.
- Pengiriman email sukses dilakukan setelah permit tersedia. Duplikasi webhook/Get Status tetap ditangani oleh idempotensi MidtransPaymentProcessor yang sudah ada.

## File penting

- `resources/views/emails/layouts/sifora.blade.php`, `notification.blade.php`, `notification-text.blade.php`, `guest-invoice.blade.php`.
- `app/Support/SiforaMail.php`; empat notifikasi tamu dan `app/Mail/GuestInvoiceMail.php`.
- `app/Services/Booking/GuestPermitAccess.php`, `GuestPaymentNoticeService.php`, `app/Http/Middleware/GuestSignedLink.php`.
- `app/Http/Controllers/GuestBookingController.php`, `GuestInvoiceController.php`, `app/Services/Booking/MidtransPaymentProcessor.php`, `app/Console/Commands/SimulatePayment.php`, `routes/public.php`, `resources/views/public/guest-track.blade.php`.
- Tes: `tests/Feature/GuestBookingFlowTest.php`, `GrahaInvoiceFlowTest.php`.

## Bukti dan pengujian

- Preview tanpa data operasional: `output/email/tracking-desktop.png`, `tracking-mobile.png`, `payment-desktop.png`, `payment-mobile.png`. Data pratinjau berupa label contoh, tanpa token pribadi atau Surat Izin fiktif. Gambar logo di HTML pratinjau ditanam hanya agar browser lokal bisa menampilkan aset; email asli memakai URL aset dari `APP_URL`.
- Regenerasi screenshot: `php output/email/render-preview.php`, lalu `node output/email/screenshot.mjs`. Berkas HTML sementara dapat dihapus setelah screenshot dibuat.
- Tes terarah: 26 lulus, 410 assertion. Meliputi HTML/teks, tautan PDF langsung, lacak terpisah, dokumen belum terbit, perubahan signature, expiry, webhook duplikat, invoice, dan Get Status.
- Suite penuh: 215 tes; 180 lulus, 32 skipped, 3 gagal pada assertion teks UI maintenance yang telah tercatat sebelum pekerjaan email ini. Tidak ada kegagalan pada tes email, invoice, Midtrans, atau guest booking.
- Tidak ada migration, seeder, transaksi, atau perubahan data di `sifora_dev` maupun production. Tes memakai SQLite `:memory:`.

## Uji manual

1. Pastikan `APP_URL` di `.env` sesuai URL yang dapat dibuka dari perangkat penerima. Untuk lokal, jalankan aplikasi dan Mailpit; buka antarmuka Mailpit dari konfigurasi lokal.
2. Ajukan penyewaan eksternal melalui website, verifikasi email PIC, selesaikan approval, lalu bayar melalui Midtrans Sandbox yang sudah dikonfigurasi. Jangan gunakan simulasi status manual.
3. Di Mailpit, periksa email invoice dan email “SIFORA — Pembayaran Berhasil dan Surat Izin Tersedia”. Tombol PDF harus mengunduh `Surat-Izin-<kode>.pdf`; tombol Lacak membuka halaman pribadi.
4. Setelah 7 hari, kedua tautan email mengarahkan ke formulir permintaan tautan baru. Form kode + email terdaftar mengirim tautan lacak baru. Tautan PDF email yang sudah kedaluwarsa tidak diperpanjang otomatis; halaman lacak baru menyediakan unduhan Surat Izin.

## Batasan deployment

- Di staging/VPS, `APP_URL` harus memakai domain HTTPS stabil yang dapat diakses publik; logo dan semua URL email berasal dari konfigurasi tersebut. Localhost hanya cocok untuk Mailpit pada komputer yang sama.
- Saat audit ini, `.env` lokal memakai `APP_URL=http://localhost:8000`, SMTP Mailpit `127.0.0.1:1025`. Port 8000, 1025, dan UI Mailpit 8025 tidak sedang mendengarkan; pengiriman SMTP nyata dan klik Mailpit belum diuji pada sesi ini. Preview browser dihasilkan tanpa mengirim email.
- Beberapa klien email memblokir gambar jarak jauh sampai pengguna mengizinkan; header teks SIFORA dan alt logo tetap tersedia.
- Redaksi query URL pada access log web server/proxy perlu dikonfigurasi saat deployment. Aplikasi tidak mencatat tautan pribadi dalam lognya.
- Pengiriman email sukses memakai penanda existing `payments.last_notified_at` dan retry terjadwal sebagaimana dijelaskan pada verifikasi lanjutan di bawah. Penanda ini berlaku untuk pembayaran baru yang memiliki audit pending; riwayat lama tetap memerlukan peninjauan kasus per kasus.

## Verifikasi lanjutan 18 November 2026

- Mailpit lokal menerima empat pesan sintetis melalui SMTP `127.0.0.1:1025`: penerimaan/verifikasi, tautan lacak baru, invoice, dan pembayaran berhasil. API Mailpit mengonfirmasi keempatnya ditujukan ke `verify-sifora@example.test`, masing-masing memiliki HTML dan plain text, serta tidak memakai teks bawaan Laravel. Tidak ada pengajuan, invoice, transaksi, atau email ke pemohon operasional yang dibuat untuk uji ini.
- Unduhan PDF dan lacak pribadi diuji pada SQLite `:memory:`: HTTP 200, `application/pdf`, `Content-Disposition: attachment`; URL lacak berbeda dan mengarah ke pengajuan yang sesuai; signature berubah ditolak, URL kedaluwarsa diarahkan ke permintaan tautan baru, dokumen yang belum terbit ditolak.
- Celah retry ditutup dengan memakai kolom existing `payments.last_notified_at` sebagai penanda kirim dan `activity_logs` sebagai penanda pending saat pembayaran sah diverifikasi. Command `sifora:retry-payment-emails` berjalan tiap 10 menit; hanya pembayaran bertanda pending baru yang diproses, sehingga pembayaran historis tanpa penanda tidak di-email ulang. Retry dapat menerbitkan PDF yang sebelumnya gagal, lalu mengirim sekali. Kegagalan SMTP membiarkan penanda tetap pending. Tidak ada migration.
- Dua kegagalan maintenance memang menunjukkan kontrol tinjau blokir historis hilang dari kalender, sementara endpoint backend masih bekerja. Kontrol, alasan, dan peringatan pencabutan penugasan lama dipulihkan. Kegagalan ketiga adalah assertion dashboard lama terhadap ringkasan yang telah diganti oleh KPI `Perlu Tindakan`; assertion diselaraskan dengan UI serta data sekarang. Tidak ada aturan maintenance yang diubah.
- Tes terarah final: **42 lulus, 640 assertion**. Suite penuh: **216 total, 184 lulus, 32 skipped, 1711 assertion, 0 gagal**. Semua tes menggunakan SQLite `:memory:`; tidak ada migration, seeder, atau perubahan `sifora_dev`/cloud/production.
- Batasan: pengiriman SMTP dan pencatatan `last_notified_at` tidak dapat dibuat atomik terhadap server email. Jika proses berhenti tepat setelah SMTP menerima pesan tetapi sebelum transaksi penanda berhasil commit, retry dapat mengirim pesan kedua. Pembayaran historis tanpa penanda pending sengaja tidak diulang otomatis dan perlu audit kasus per kasus. Scheduler/worker harus aktif di deployment agar retry otomatis berjalan.
