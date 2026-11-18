# Aktivasi aman Fase 2 pada PostgreSQL lokal

Tanggal: 16 November 2026. Cakupan hanya Fase 2 organisasi, kepengurusan, keanggotaan, dan mandat. Tidak ada implementasi Fase 3.

## Target dan pemeriksaan sebelum perubahan

- Guard `php scripts/phase2_local_check.php` memastikan `APP_ENV=local`, driver/default `pgsql`, konfigurasi host `127.0.0.1`, nama database `sifora_dev`, `DB_URL` kosong, serta hasil query PostgreSQL `current_database()=sifora_dev` dan `host(inet_server_addr())=127.0.0.1` pada port 5432. Guard dijalankan sebelum backup, tepat sebelum migration, dan sesudah migration; semuanya lulus.
- `php artisan migrate:status` sebelum penerapan menunjukkan hanya `2026_11_16_000001_create_organization_authorities` pending. `php artisan migrate --path=database/migrations/2026_11_16_000001_create_organization_authorities.php --pretend --no-interaction` menampilkan DDL PostgreSQL untuk migration itu saja. Tidak ada SQL `DELETE`, `TRUNCATE`, atau perubahan status booking/approval.
- Referensi dua arah yang semula dirancang disederhanakan sebelum penerapan: hanya `organization_mandates.booking_id` yang menunjuk `bookings.id`, dengan FK `RESTRICT` dan indeks unik. `bookings.organization_mandate_id` tidak dibuat. Model `Booking` menggunakan relasi `hasOne` ke mandat. Aplikasi memvalidasi kesesuaian pemilik, organisasi, dan status draf saat mandat kegiatan dicatat.
- `down()` hanya melepas tabel/kolom baru Fase 2, bukan data organisasi/anggota/booking/approval yang sudah ada. Namun rollback kelak akan menghapus data baru pada tabel Fase 2; rollback **tidak dijalankan**.

## Backup dan penerapan

- Backup dibuat sebelum DDL melalui `php scripts/phase2_local_backup.php` memakai `pg_dump` PostgreSQL 18 format custom di `storage/app/private/backups/sifora_dev_before_phase2_20261116_090036.dump` (143382 byte; SHA-256 `05844d4527d595e7e8365f768bb711b9d74042674c0ad787916bee8c9c1ecff3`). `pg_restore --list` berhasil membaca arsip dan mencantumkan data tabel. Arsip berada di direktori privat yang diabaikan Git. Belum dilakukan restore penuh ke database terpisah.
- Perintah penerapan: `php artisan migrate --path=database/migrations/2026_11_16_000001_create_organization_authorities.php --no-interaction`. Hasil: sukses, batch 7, tanpa migration lain. Tidak ada seeder atau data dummy yang dijalankan.
- `migrate:status` setelah penerapan: seluruh migration `Ran`, migration Fase 2 pada batch 7. Jumlah baris sebelum/sesudah tetap: `organizations=1`, `organization_members=4`, `bookings=5`, `booking_approvals=7`.

## Skema yang diverifikasi di PostgreSQL

| Area | Hasil |
| --- | --- |
| `organization_terms` | Tabel baru, FK organisasi, indeks gabungan organisasi/tanggal. |
| `organization_positions` | Tabel baru, FK organisasi/periode/pengguna/pencatat/pencabut, indeks jabatan/tanggal. |
| `organization_mandates` | Tabel baru, FK organisasi/periode/penerima/booking/verifikator/pencabut; `booking_id` unik dan nullable; indeks organisasi/penerima/status. |
| `organization_members` | `joined_at`, `ended_at` nullable. Baris lama tidak diisi tanggal buatan. |
| `bookings` | `document_version` default 1 dan `organization_snapshot` nullable; tidak ada kolom FK balik ke mandat. |
| `booking_approvals` | `position_snapshot`, `organization_snapshot`, `document_version` nullable. |

Pemeriksaan memakai `php artisan db:table` pada ketiga tabel baru dan tabel existing terkait. DDL cocok dengan PostgreSQL lokal. Migration pada database testing SQLite `:memory:` juga lulus; keduanya tidak digunakan sebagai pengganti pemeriksaan koneksi PostgreSQL sebelum DDL.

## UI, akses, dan regresi

- Route BAU `GET /admin/organisasi/kewenangan` dan semua aksi periode/jabatan/mandat dilindungi `auth`, `account.ready`, `role:bau`. Route mahasiswa `GET/POST /mahasiswa/draf-organisasi` dilindungi `auth`, `account.ready`, `role:student`.
- Tes HTTP pada database testing terisolasi membuktikan halaman BAU dan Draf Mandat Organisasi merespons 200 untuk role yang tepat. Tes juga menolak mahasiswa yang menulis periode BAU, memvalidasi mandat kegiatan harus cocok dengan draf, serta memeriksa catatan `activity_logs` untuk perubahan periode. Ini bukan pengujian login manual melalui browser pada `sifora_dev`.
- Tes draf memeriksa status `draft`, `submitted_at=NULL`, tanpa approval, dan `FacilityAvailability::reason(...) = NULL` pada slot yang sama: draf tidak memblokir jadwal. Pengajuan mahasiswa existing tetap lulus pada tes regresi terarah.
- Tes terarah: `php artisan test tests/Feature/Booking/OrganizationAuthorityTest.php tests/Feature/AdminMasterDataTest.php tests/Feature/Booking/BookingApplicationTest.php` → **22 lulus, 123 assertion**. Suite penuh `php artisan test` → **147 total, 115 lulus, 32 dilewati, 1144 assertion**. Tes suite mencakup alur eksternal, invoice/Midtrans/webhook, dan maintenance yang sudah ada; tidak ada perubahan kode pada komponen tersebut untuk aktivasi ini.
- `php -l` untuk dua skrip guard/backup dan `git diff --check` lulus.

## Batas dan kesiapan

Fase 2 siap menjadi fondasi pengembangan Fase 3 di lokal: skema aktif, route terdaftar, tes lulus, dan backup tersedia. BAU masih perlu mencatat periode, jabatan, serta mandat resmi sebelum alur organisasi baru dipakai; tidak ada data itu yang diarang. Pemilik proyek dapat melakukan uji klik manual dengan akun BAU/mahasiswa existing untuk memeriksa tampilan browser. Backup diverifikasi sebagai arsip yang dapat dibaca, tetapi pemulihan penuh belum diuji. Jangan menerapkan migration ini otomatis ke cloud/production atau melakukan rollback setelah data Fase 2 mulai diisi.
