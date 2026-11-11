# Desain Pengajuan Eksternal Tanpa Akun

## Analisis codebase (7 November 2026)

| Existing | Masalah untuk guest | Perubahan |
| --- | --- | --- |
| `routes/dashboard.php` menaruh `/peminjaman/buat` dan `/peminjaman/lacak` di balik `auth` | Pihak eksternal harus membuat akun | Tambah route publik form eksternal dan lacak bertoken; route internal tetap. |
| `bookings.user_id` wajib; data eksternal tersimpan pada `external_profiles` milik `users` | Guest tidak memiliki `User` | Jadikan `user_id` nullable dan tambah `guest_applicants` satu-ke-satu dengan booking. Data internal tetap memakai `user_id`. |
| `BookingCreate`, `BookingValidationService`, `BookingWorkflowService` mengasumsikan pengguna login | Tidak dapat langsung dipakai guest | Tambah layanan/controller guest; pertahankan jalur internal. Approval guest hanya BAU sesuai keputusan pemilik. |
| `FacilityAvailability` dan validasi jadwal menganggap `submitted` mengunci | Guest kedua pada slot yang sama ditolak | Bedakan pending guest dengan hold aktif dan booking final. Admin harus memeriksa ulang dalam transaksi saat memberi hold. |
| `BookingDocumentService` PDF memakai `user.externalProfile` | PDF guest tidak punya data pemohon | Baca data dari `guest_applicants`; buat PDF permohonan langsung dari isian tanpa mewajibkan unggahan. |
| `BookingQueueController`, view admin, `ApprovalController` | Nama pemohon guest tidak tampil; tidak ada peringatan konflik atau soft lock | Tambah ringkasan guest, konflik, dan keputusan BAU menuju pembayaran. |
| `payments` dan webhook Midtrans sudah ada; tidak ada pembuatan transaksi | Guest tidak memiliki cara membayar | Buat payment berdasarkan harga server, Snap redirect, validasi webhook dan expiry. |

## Kontrak perilaku

- Guest eksternal tidak membuat akun dan tidak memakai dashboard. Identitas ada di `guest_applicants`; `bookings.user_id` kosong.
- `submitted`/`under_review` guest adalah **pending** yang boleh overlap. `awaiting_payment` dengan deadline aktif adalah **hold** eksklusif. `approved` adalah terisi final. Block fasilitas tetap melarang.
- BAU adalah satu-satunya tahap approval guest eksternal sebelum pembayaran, sesuai keputusan pemilik pada sesi ini. Pengajuan internal dan akun eksternal lama tidak diubah alurnya.
- Form tamu terdiri dari empat tahap: Identitas, Kegiatan, Jadwal, Konfirmasi. Tidak ada tahap unggah dokumen atau kewajiban mengunggah PDF permohonan. PDF Form Permohonan dibuat dari data formulir secara sinkron saat submit dan tombol unduh tampil pada halaman berhasil. Surat Izin final dibuat setelah pembayaran valid dan tahap BAU selesai.
- Halaman publik `/lacak` memiliki form kode pengajuan `EXT-YYYYMMDD-XXXXXX` seperti pelacakan resi. Kode dibuat saat submit, tampil pada halaman berhasil, dan dikirim ke email PIC. Kode hanya membuka status umum, fasilitas, dan jadwal; tidak membuka identitas, PDF, atau pembayaran. Tautan pribadi tetap memakai token acak yang hash-nya disimpan di database untuk akses tersebut.
- Setelah BAU menyetujui atau menolak, email pembaruan mengirim ulang kode lacak dan tautan ke hasil status umum. Email submit tetap memuat tautan pribadi untuk dokumen dan pembayaran.
- Harga berasal dari fasilitas di server. Webhook bertanda tangan adalah sumber kebenaran pembayaran.

## Area terdampak

- Database/model: migration guest, `Booking`, `GuestApplicant`, `Payment`.
- Publik: `routes/public.php`, header, detail fasilitas, form/lacak guest, stylesheet, `FacilityAvailability`.
- Booking: layanan guest, PDF otomatis, approval BAU, soft lock, transaksi Midtrans, webhook, expiry.
- Admin: daftar/detail pengajuan dan indikator konflik.
- Test: guest submit ganda, kalender, hold, pembayaran, keamanan token, regresi internal.

## Catatan implementasi

Implementasi lokal berada pada branch `wip/prototype`; setiap hasil dan batasan akhir dicatat di `TEAM_HANDOFF.md`. Perubahan database belum diterapkan pada PostgreSQL deployment. Pembayaran menggunakan Snap API server side, sedangkan status final hanya diubah oleh webhook bertanda tangan. PDF izin saat ini masih template digital dan perlu format resmi kampus sebelum digunakan sebagai surat resmi.
