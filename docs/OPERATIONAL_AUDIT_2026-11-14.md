# Audit operasional SIFORA — 14 November 2026

## Lingkup dan keamanan

Audit ini membaca migration, model, controller/service, route, middleware, policy, view aktif, seeder, konfigurasi email/queue/Midtrans, dan PostgreSQL lokal. Koneksi yang dibaca: `APP_ENV=local`, `pgsql`, `127.0.0.1`, `sifora_dev`. Tidak ada migration, seeder, query tulis, reset, email ke pemohon, atau transaksi pembayaran pada audit ini. Perubahan lokal yang sudah ada pada awal pekerjaan dipertahankan.

## Temuan berdasarkan jalur aktif

| Area | Kondisi | Tindak lanjut |
| --- | --- | --- |
| `DatabaseSeeder` | `php artisan db:seed` membuat akun, organisasi, fasilitas, workflow, dan petugas contoh di local/testing. | Hentikan pengisian demo otomatis. Pertahankan fixture hanya untuk test SQLite memori. |
| Fasilitas | CRUD BAU, kategori, foto, blokir, jam, tarif estimasi, dan kalender tersimpan di tabel nyata. | Uji manual dengan data pemilik; jangan buat fasilitas otomatis. |
| Tarif Graha | BAU mengusulkan tarif harian, leadership memutuskan, riwayat dan tanggal berlaku ada di `facility_daily_rates`. Invoice menolak bila tarif resmi belum berlaku. | Isi tarif melalui UI dan uji persetujuan manual. |
| Akun internal | Login, role Spatie, status akun, dan perubahan password ada. Belum ada UI BAU untuk membuat/mengubah/nonaktifkan akun internal. | Tambah CRUD berotorisasi, tanpa registrasi admin publik. |
| Organisasi | Model, relasi anggota/pembina, dan dashboard pembina membaca DB. Belum ada UI BAU untuk membuat organisasi, mengaitkan pembina, dan mengatur anggota. | Tambah UI master data. |
| Booking internal | Form Livewire, sesi penggunaan, pemeriksaan bentrokan, dokumen dan approval tersimpan. | Pertahankan SOP yang berjalan, uji skenario multi-sesi. |
| Booking eksternal | Form publik membuat pengajuan, PDF permohonan, token lacak, BAU → leadership; invoice setelah keputusan leadership. | Uji manual email verifikasi dan tracking. |
| Invoice | Snapshot tarif × tanggal unik, PDF privat, status email, resend dan pemulihan BAU tersedia. | Pemulihan hanya untuk pengajuan historis yang memenuhi syarat. |
| Midtrans | Checkout dan webhook bertanda tangan/idempoten tersedia. Key lokal yang terpasang berjenis Production sementara mode Sandbox; guard sengaja memblokir. | Pemilik memasang Server/Client Key Sandbox secara privat. Jangan uji uang nyata. |
| Email | Submit/verifikasi, perubahan status, notifikasi reviewer, invoice tersedia. Belum ada email khusus pembayaran sukses dan Surat Izin final. | Tambah notifikasi setelah webhook dan penerbitan dokumen. |
| Maintenance | Petugas/piket/tugas/laporan/BAU verifikasi memakai tabel nyata. Konfigurasi masih membolehkan tugas dibuat pada `awaiting_payment`. | Jadwalkan setelah booking `approved` saja; review blokir sampai verifikasi. |
| Halaman lama | Route BAU `admin.laporan` masih mengembalikan view mockup. Route Surat Izin/verifikasi lama dan beberapa template `sifora/admin-*` memuat konten statis; tidak semua menjadi jalur aktif. | Ganti jalur aktif dengan data nyata atau arahkan ke fitur operasional. Jangan memaparkan contoh sebagai data aktual. |

## Data existing yang perlu ditinjau pemilik

Pembacaan `sifora_dev` menemukan 11 akun; nama seluruh 11 cocok pola `Demo`, 4 fasilitas termasuk satu kode `DEMO-%`, 1 organisasi bernama `Organisasi Demo`, 4 anggota organisasi, 4 booking, 1 invoice, 1 tarif harian, 3 tugas maintenance, 0 petugas, 0 shift, 0 laporan. Kecocokan nama/kode adalah **indikasi**, bukan keputusan untuk menghapus. Tidak ada data yang dihapus. Tugas maintenance yang sudah ada perlu ditinjau karena belum ada petugas terdaftar.

## Prioritas implementasi

1. Matikan seeding demo otomatis dan buka UI master data akun/organisasi yang terlindungi.
2. Lengkapi email pembayaran/izin serta jalur laporan BAU yang saat ini statis.
3. Pastikan maintenance dibuat hanya setelah konfirmasi dan blokir tetap sampai BAU memverifikasi.
4. Jalankan tes terisolasi serta checklist manual tanpa menulis data contoh ke `sifora_dev`.

Kebijakan kampus yang belum dipastikan: otorisasi dan format tanda tangan Surat Izin, batas pembayaran invoice, durasi serah terima/maintenance, kontak BAU resmi, dan aturan pembukaan blokir. Nilai teknis saat ini perlu dikonfirmasi sebelum diperlakukan sebagai SOP resmi.
