# Mailpit untuk email lokal SIFORA

Mailpit menangkap email SMTP di komputer pengembang. Pesan pengajuan, kode lacak, dan keputusan BAU dapat diperiksa di `http://127.0.0.1:8025` tanpa mengirimnya ke inbox sungguhan.

## Persiapan Windows

1. Unduh arsip Windows x64 dari [rilis resmi Mailpit](https://github.com/axllent/mailpit/releases). Ekstrak `mailpit.exe` ke `storage/app/mailpit/mailpit.exe`. Direktori `storage/app` diabaikan Git; setiap rekan mengunduh binari sendiri.
2. Jalankan dari root proyek dengan PowerShell:

   ```powershell
   Start-Process -FilePath .\storage\app\mailpit\mailpit.exe -ArgumentList @('--listen','127.0.0.1:8025','--smtp','127.0.0.1:1025','--database',"$((Get-Location).Path)\storage\app\mailpit\mailpit.db",'--disable-version-check') -WindowStyle Hidden
   ```

3. Atur `.env` lokal (jangan commit file ini):

   ```dotenv
   MAIL_MAILER=smtp
   MAIL_SCHEME=null
   MAIL_HOST=127.0.0.1
   MAIL_PORT=1025
   MAIL_USERNAME=null
   MAIL_PASSWORD=null
   ```

4. Jalankan `php artisan config:clear`, kemudian buka `http://127.0.0.1:8025`. Jalankan ulang Mailpit setelah komputer restart. Jika port 1025 atau 8025 sudah dipakai, sesuaikan argumen Mailpit dan `.env` secara bersamaan.

## Uji alur

Submit pengajuan tamu dengan alamat email uji. Halaman berhasil langsung menampilkan kode `EXT-...`; email berisi kode dan tautan pribadi akan masuk ke Mailpit. Masukkan kode di `/lacak` untuk melihat status umum. Setelah BAU mengambil keputusan, periksa email pembaruan di Mailpit. PDF permohonan dan pembayaran hanya dapat dibuka lewat tautan pribadi dari email pertama.

Mailpit hanya untuk pengembangan lokal. Deployment memerlukan SMTP atau layanan email yang benar; alamat pengirim dan kredensial disimpan di environment deployment. Lihat [panduan instalasi Mailpit](https://mailpit.axllent.org/docs/install/) dan [konfigurasi SMTP](https://mailpit.axllent.org/docs/configuration/smtp/).

## Invoice Graha dan verifikasi email

Email invoice hanya dijadwalkan sesudah Wadir II menyetujui dan dikirim setelah email PIC diverifikasi. Jika email awal tidak diterima karena Mailpit belum berjalan, buka `/lacak`, isi formulir **Minta tautan lacak pribadi** dengan kode pengajuan dan email PIC. Sistem mengirim tautan pribadi baru sekaligus tautan verifikasi baru bila email belum terverifikasi; tautan pribadi lama dicabut. Buka tautan verifikasi di Mailpit. Bila `QUEUE_CONNECTION=database`, jalankan `php artisan queue:work` agar job invoice diproses. Status email dapat dilihat BAU pada tab Pembayaran & Invoice; tombol kirim ulang digunakan untuk status `failed` tanpa menerbitkan invoice baru.

Pesan Mailpit tidak masuk ke inbox sungguhan. Gunakan alamat sintetis seperti `contoh@example.test` untuk uji otomatis dan jangan mengirim email percobaan ke pemohon asli.

Pada audit 14 November 2026, konfigurasi Laravel lokal sudah `MAIL_MAILER=smtp`, host `127.0.0.1`, port `1025`, dan `QUEUE_CONNECTION=database`. Mailpit sempat tidak berjalan; setelah dijalankan, email uji Laravel berhasil tertangkap di `http://127.0.0.1:8025`. Jika email invoice belum masuk, pastikan proses Mailpit masih hidup, jalankan `php artisan queue:work`, dan periksa status email invoice di detail booking BAU. Email invoice baru dikirim setelah persetujuan Wadir II dan verifikasi alamat PIC.

Pada pengajuan `EXT-20261114-GX54DK`, invoice sudah terbit dan email PIC sudah terverifikasi, tetapi satu job `SendGuestInvoiceEmail` tertahan karena worker tidak berjalan. `php artisan queue:work --once --tries=3 --timeout=30` membuat PDF dan mengirim email invoice ke Mailpit. Untuk pengajuan selanjutnya, biarkan `php artisan queue:work` berjalan di terminal terpisah; ulangi setelah restart komputer. Status `email_status=pending` bersama job di tabel `jobs` berarti email masih mengantre, bukan perlu menerbitkan invoice kedua.
