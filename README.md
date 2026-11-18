# Sarana Kampus — Politeknik Negeri Malang

Aplikasi peminjaman fasilitas kampus berbasis Laravel 13, Livewire 4, PostgreSQL/Supabase, dan Spatie Laravel Permission. UI mengikuti arah visual prototype SIFORA yang sudah ada.

## Audit repository dan skema (8 Oktober 2026)

- Migration domain 0001–0020 sudah dijalankan di Supabase. Model semula hanya User; route aktif hanya halaman Laravel welcome. Template SIFORA awal adalah prototype statis dan tetap disimpan sebagai referensi.
- users.id dan FK domain memakai UUID. sessions.user_id live adalah bigint; ada empat session lama dan seluruh user_id-nya NULL. Migration 0022 mengubah tipe ke UUID hanya jika tidak ada session dengan ID integer. Jika keadaan berubah, migration berhenti dengan pesan jelas.
- Migration sessions dan password_reset_tokens tidak ada dalam repository awal, meskipun sessions telah ada secara live. Migration baru membuat tabel standar hanya bila belum ada.
- users.role wajib isi pada migration awal. Spatie awalnya belum terpasang. Migration 0022 membuat kolom warisan nullable; aplikasi hanya membaca role Spatie. UUID users.id dipakai pada kolom morph Spatie, bukan bigint bawaan. Nilai role lama tidak dihapus dan dapat diimpor sekali melalui command.
- FK penting: bookings.user_id dan bookings.facility_id membatasi penghapusan; organization_id set null; dokumen, histori, approval, dan blokir cascade sesuai migration; payments.booking_id dan generated_documents.booking_id membatasi penghapusan. Kode fasilitas, kode booking, order pembayaran, nomor dokumen, dan hash verifikasi unik. Status/tipe pemohon berupa string tanpa enum/check constraint pada migration awal, sehingga divalidasi di server.
- bookings semula tidak memiliki konteks komersial/mitra dan snapshot harga. Migration 0022 menambah kolom dan indeks jadwal/tenggat, dengan nullable/default aman untuk data existing. Rollback membatalkan kolom dan indeks tambahan; role dan tabel autentikasi standar dipertahankan bila ada data agar tidak menghapus akun/token. Konversi session ke bigint pada rollback hanya dilakukan bila semua user_id NULL.
- Migration 0021 dan 0022 diterapkan ke Supabase pada 8 Oktober 2026 (batch 14) setelah audit dan persetujuan. Verifikasi pasca-migration menunjukkan sessions.user_id sudah UUID dan kolom konteks/snapshot bookings tersedia.

## Fitur

- Landing page, katalog, detail, filter kapasitas/kategori/jadwal, dan kalender ketersediaan dari database. Kalender publik tidak mengungkap identitas pemohon.
- Login session: internal memakai login_id; eksternal memakai email serta external_profiles. Registrasi eksternal perlu verifikasi email. Reset email khusus eksternal; pengelola mengaktifkan/reset akun internal melalui password sementara acak yang wajib diganti.
- Dashboard untuk student, advisor, bau, leadership, dan external. Hak organisasi berasal dari keanggotaan/posisi aktif. Policy, middleware, dan query membatasi data di server.
- Pengajuan memvalidasi status, kapasitas, jam, blokir, bentrok, organisasi, dan akses eksternal di dalam transaksi dengan lock baris fasilitas. Semua penulis blokir/booking harus memakai lock yang sama. Workflow aktif menentukan urutan approver.
- Keputusan approval, revisi, reminder/escalation, histori status, serta activity log. Scheduler tidak pernah menyetujui otomatis.
- Tarif dasar dibebankan ketika fasilitas requires_payment dan pemohon eksternal, kegiatan komersial, atau ada mitra eksternal. Konteks dan harga dibekukan pada bookings. Aturan tarif yang lebih rinci per fasilitas/jenis peserta memerlukan tabel aturan tarif baru sebelum dipakai pada transaksi nyata.
- Pengajuan eksternal wajib masuk minimal H-7 berdasarkan tanggal kalender `Asia/Jakarta`. Midtrans Snap dipanggil dari backend. Webhook memeriksa SHA-512, nilai, dan event_hash. Booking `awaiting_payment` yang melewati tenggat dibatalkan otomatis (`payment_expired`) oleh scheduler setiap menit; payment/invoice menjadi `expired` dan slot dilepas dengan histori. Pembayaran terlambat dicatat untuk rekonsiliasi BAU tanpa mengambil slot lagi.
- Surat izin HTML privat terbit setelah seluruh approval dan pembayaran wajib selesai. QR SVG dibuat lokal; token acak hanya disimpan sebagai hash SHA-256. Halaman verifikasi publik hanya memuat nomor, jenis, waktu, dan validitas. Paraf internal aktif pada digital_signatures dapat ditampilkan; ini bukan tanda tangan elektronik tersertifikasi.
- Dokumen pengajuan dan surat berada pada disk local dan diunduh lewat route terotorisasi. Gambar fasilitas berada pada disk public.

## Menjalankan

1. Jalankan composer install. Aset halaman baru memakai public/assets/sifora/app.css langsung.
2. Salin .env.example menjadi .env; isi APP_KEY, Supabase PostgreSQL, SMTP verifikasi/reset, serta MIDTRANS_SERVER_KEY. Jangan menaruh Server Key pada variabel VITE_ atau frontend. Gunakan APP_TIMEZONE=Asia/Jakarta.
3. Tinjau dan backup database. Jalankan php artisan migrate:status. Pada lingkungan baru, setelah perubahan disetujui untuk target, jalankan php artisan migrate. Di Supabase yang diaudit migration 0021–0022 sudah selesai. Jangan gunakan migrate:fresh pada data existing. composer run setup tidak lagi menjalankan migration otomatis.
4. Jalankan php artisan sarana:import-legacy-roles --dry-run, tinjau pemetaan, lalu php artisan sarana:import-legacy-roles. Nilai role lama tak dikenal dilaporkan sebagai unmapped tanpa hak otomatis.
5. Pada PostgreSQL development baru tanpa BAU, jalankan `php artisan sifora:bootstrap-bau` sekali secara interaktif. Perintah ini hanya mengizinkan `local` / `127.0.0.1` / `sifora_dev`, meminta kata sandi tanpa menampilkannya, dan menolak bila BAU sudah ada. Sesudah itu kelola akun, organisasi, fasilitas, tarif, dan durasi maintenance melalui dashboard BAU.
6. `php artisan db:seed` tidak lagi membuat data operasional. Seeder contoh maintenance hanya boleh dipanggil oleh automated test pada SQLite `:memory:`; jangan jalankan seeder di database development operasional.
7. Jalankan php artisan storage:link, php artisan serve, dan php artisan schedule:work untuk pengembangan; gunakan cron schedule:run per menit di server. URL webhook Midtrans harus HTTPS ke /webhooks/midtrans.

## Pengujian dan operasi

php artisan test memakai SQLite in-memory dengan skema terisolasi, tanpa menyentuh Supabase. Tes mencakup halaman publik, semua dashboard role, akses privat booking, pembatasan BAU/eksternal, kalender, dan bentrok server. Lint PHP dan php artisan view:cache memeriksa sintaks. Uji end-to-end Midtrans, SMTP, storage public, dan migration tetap diperlukan di staging.

Nilai users.role lama hanya untuk audit. Jika konversi sessions.user_id tertahan oleh session integer lama, pakai SESSION_DRIVER=file sementara dan audit/akhiri session tersebut sebelum mencoba migration lagi. MAIL_MAILER=log di contoh hanya untuk pengembangan; production memerlukan transport email sungguhan.
