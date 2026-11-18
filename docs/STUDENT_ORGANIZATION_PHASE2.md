# Fase 2 — Organisasi, Kepengurusan, Keanggotaan, Mandat

> Pembaruan 16 November 2026: pengajuan mahasiswa dan integrasi mandat pada Fase 3 telah diimplementasikan. Lihat `docs/STUDENT_ORGANIZATION_PHASE3.md`. Uraian "sebelum Fase 3" di bawah adalah catatan rencana saat Fase 2 ditutup.

Status 16 November 2026: implementasi kode dan tes selesai. Migration Fase 2 telah diterapkan hanya pada PostgreSQL lokal `127.0.0.1/sifora_dev` setelah backup. Cloud/production tidak diakses. Rincian pemeriksaan dan backup ada di `docs/STUDENT_ORGANIZATION_PHASE2_LOCAL_ACTIVATION.md`.

## Perubahan dan menu

- BAU: **Organisasi dan Dosen Pembina** (`/admin/organisasi`) tetap mengelola organisasi dan keanggotaan. Mengubah posisi anggota menutup riwayat baris lama dan membuat baris baru; menonaktifkan anggota mencatat waktu akhir dan audit log.
- BAU: **Kelola periode, jabatan & mandat** (`/admin/organisasi/kewenangan`) mencatat periode, penugasan Ketua/Wakil/Dosen dalam satu organisasi, serta Presiden/Wakil Presiden BEM dan Wadir III/II dalam cakupan kampus. Akun dan role existing digunakan. Validasi backend memeriksa organisasi, anggota, role akun, dan tanggal. Periode dapat ditutup; jabatan dan mandat dapat dicabut.
- BAU: mandat periode berlaku bagi anggota terverifikasi selama rentang tanggal; mandat kegiatan harus mengacu ke tepat satu draf milik mahasiswa dan organisasi yang sama. Admin BAU yang login tercatat sebagai verifikator. Dasar konfirmasi organisasi wajib diisi. Pencabutan mandat mewajibkan alasan.
- Mahasiswa: **Draf Mandat Organisasi** (`/mahasiswa/draf-organisasi`) tersedia dari dashboard. Hanya anggota aktif yang dapat membuat draf. Draf belum disubmit, tidak membuat approval/dokumen, dan status `draft` tidak menahan slot fasilitas. Draf hanya terlihat oleh pemilik dan BAU; ketua lain serta dosen tidak mendapat akses sebelum pengajuan resmi. ID draf muncul pada daftar mahasiswa serta pilihan di UI BAU untuk mandat kegiatan. Submit resmi dan pengeditan draf merupakan Fase 3.
- Semua aksi BAU tersebut dilindungi middleware `auth`, `account.ready`, dan `role:bau`. Tidak ada role Admin Kemahasiswaan existing yang setara, jadi akses belum diberikan ke role baru. Audit memakai `activity_logs` dengan aktor, waktu, dan subjek.

## Migration baru dan relasi

Hanya satu migration baru: `database/migrations/2026_11_16_000001_create_organization_authorities.php`.

| Tabel/kolom | Isi dan hubungan |
| --- | --- |
| `organization_terms` | FK organisasi, label, tanggal mulai/akhir, status aktif; riwayat periode tidak ditimpa. |
| `organization_positions` | FK organisasi dan periode opsional, FK pengguna, jenis jabatan, rentang tanggal, pencatat, waktu/pelaku pencabutan. Jabatan kampus memakai `organization_id = NULL`. |
| `organization_mandates` | FK organisasi, periode opsional, mahasiswa penerima, draf booking unik opsional, jenis `period`/`event`, verifikator dan waktu, tanggal berlaku, alasan/pelaku pencabutan. |
| `organization_members` | Kolom nullable `joined_at`, `ended_at`; data historis tetap ada. |
| `bookings` | `document_version`, `organization_snapshot`; belum digunakan oleh submission existing. Hubungan mandat diperoleh lewat `organization_mandates.booking_id`. |
| `booking_approvals` | Snapshot jabatan/organisasi/versi dokumen nullable untuk Fase 4; belum mengubah keputusan existing. |

Model `Organization`, `User`, dan `Booking` mendapat relasi ke data baru. `OrganizationAuthorityService` memeriksa mandat serta penugasan aktif dengan cakupan dan masa berlaku. `users.login_id` mahasiswa telah dikonfirmasi pemilik sebagai NIM resmi. Pengganti saat pengaju merangkap Ketua Umum/Presiden BEM harus berupa wakil berpenugasan aktif; keputusan eksplisit akan diterapkan pada Fase 4.

## Risiko sebelum migration lokal

1. Migration menambah tiga tabel, dua timestamp pada `organization_members`, dua kolom pada `bookings`, dan tiga kolom pada `booking_approvals`, dengan beberapa FK. Pada tabel besar, DDL PostgreSQL dapat mengambil lock; terapkan pada waktu pengembangan yang tidak ada submit aktif.
2. Kolom baru semuanya nullable kecuali `document_version` dengan default 1. Tidak ada backfill atau perubahan status pada data existing. Posisi dan mandat harus dicatat BAU sebelum alur organisasi baru dapat dipakai.
3. Hanya `organization_mandates.booking_id` yang mereferensikan draf booking, dengan FK dan indeks unik. Referensi kedua pada `bookings` dihapus sebelum migration diterapkan agar tidak terbentuk pasangan FK yang saling bertentangan.
4. Data `organization_members` lama mempunyai `joined_at = NULL`. Riwayat masa berlaku baru dimulai saat BAU membuat/mengubah penugasan setelah deployment; jangan mengarang tanggal keanggotaan lama.
5. UI sudah dapat memakai skema pada `sifora_dev`. Periode, jabatan, dan mandat nyata masih perlu dicatat BAU; tidak ada data dummy operasional yang dibuat.

Migration lokal diterapkan menggunakan `--path` agar tidak menjalankan migration lain. Jangan gunakan `migrate:fresh` atau `db:wipe`. Rollback tidak dijalankan: meski data existing tidak dihapus, rollback akan menghapus data baru yang kelak dicatat pada tabel Fase 2.

## Pengujian

`php artisan test tests/Feature/Booking/OrganizationAuthorityTest.php tests/Feature/AdminMasterDataTest.php tests/Feature/Booking/BookingApplicationTest.php` pada SQLite `:memory:`: **22 tes lulus, 119 assertion** setelah tambahan uji privasi draf. Suite penuh sebelum tambahan privasi: **147 tes total, 115 lulus, 32 dilewati, 1139 assertion**. Tes terarah ulang setelah perubahan privasi: **18 lulus, 88 assertion**. Cakupan: validitas dan pencabutan mandat, cakupan/tanggal jabatan, akses BAU, riwayat periode, draf tidak menahan jadwal, kecocokan draf–penerima mandat, privasi draf, dan regresi form pengajuan existing. Kompilasi Blade, lint PHP, dan `git diff --check` juga lulus.

## Sebelum Fase 3

Catat periode/jabatan/anggota resmi melalui BAU. Fase 3 kemudian menghubungkan mandat terverifikasi ke submit, mengizinkan lanjut dari draf, memeriksa ulang bentrok di bawah lock, serta membuat form lima bagian. Sampai saat itu draf tidak boleh dianggap permohonan resmi atau izin penggunaan.
