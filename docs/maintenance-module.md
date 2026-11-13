# Modul Operasional & Maintenance SIFORA

Dokumentasi arsitektur, alur bisnis, skema database, keamanan portal petugas tanpa login, dan asumsi konfigurasi untuk modul **Operasional & Maintenance** yang terintegrasi dengan peminjaman fasilitas SIFORA.

---

## 1. Ringkasan Integrasi

Modul ini diintegrasikan secara inkremental di atas alur SIFORA yang sudah ada:
- **Booking & Approval (`ApprovalController`, `BookingWorkflowService`, `BookingCreate`, `BookingTracker`, `sarana:maintenance`)**:
  - Ketika peminjaman dikonfirmasi (`approved`, atau `awaiting_payment` bila `MAINTENANCE_SCHEDULE_ON_HOLD=true`), sistem memanggil `MaintenanceSchedulingService::scheduleForBooking()` secara **idempoten** dalam transaksi DB dengan row locking (`lockForUpdate`).
  - Peminjaman berulang/multi-tanggal menggunakan tabel `booking_sessions` sehingga setiap sesi acara memiliki jadwal handover + maintenance tersendiri, sedangkan tanggal sela antar-sesi tidak ikut terblokir.
  - Jika peminjaman dibatalkan/ditolak/kedaluwarsa (`rejected`, `cancelled`, `expired`, `payment_expired`), tugas maintenance berstatus `scheduled` yang belum dilaporkan otomatis dibatalkan dan blokirnya dilepas, tanpa menghapus riwayat tugas yang sudah berjalan atau terverifikasi.
- **Ketersediaan & Kalender (`FacilityAvailability`, `BookingValidationService`)**:
  - Memeriksa blokir aktif pada `facility_blocks` (`is_active = true` dan `released_at IS NULL`) bertipe `handover`, `maintenance`, `cleaning`, `repair`, maupun `manual`.
  - Memeriksa tugas `maintenance_tasks` terbuka (`scheduled`, `in_progress`, `pending_verification`, `revision_required`, `repair_required`) yang sudah melewati `scheduled_end_at` atau berada pada `safety_hold = true` — **fasilitas tidak pernah otomatis terbuka** sebelum Admin BAU melakukan verifikasi selesai.

---

## 2. Skema Database & Model

| Tabel | Model | Fungsi |
| :--- | :--- | :--- |
| `facilities` (kolom tambahan) | `Facility` | `handover_minutes`, `maintenance_duration_minutes`, `checklist_template` (`jsonb`), `requires_technical_clearance` |
| `facility_blocks` (kolom tambahan) | `FacilityBlock` | `block_type`, `maintenance_task_id`, `is_active`, `released_at`, `released_by` |
| `booking_sessions` | `BookingSession` | Sesi tanggal/jam individual untuk peminjaman reguler maupun berulang |
| `maintenance_staff` | `MaintenanceStaff` | Daftar petugas tanpa wajib akun Laravel atau keterikatan permanen ke 1 fasilitas |
| `maintenance_shifts` | `MaintenanceShift` | Jadwal piket rotasi petugas per fasilitas & tanggal |
| `maintenance_shift_histories` | `MaintenanceShiftHistory` | Jejak audit tambah/ubah/batal jadwal piket beserta alasan & admin pengubah |
| `maintenance_tasks` | `MaintenanceTask` | Tugas maintenance otomatis pasca-booking atau preventif/perbaikan manual |
| `maintenance_task_assignments` | `MaintenanceTaskAssignment` | Penugasan petugas ke tugas/sub-shift, riwayat penggantian, serta hash token akses privat |
| `maintenance_reports` | `MaintenanceReport` | Laporan checklist, ringkasan, dan status review BAU |
| `maintenance_findings` | `MaintenanceFinding` | Temuan kerusakan, tingkat keparahan, dan penanda risiko keselamatan (`is_safety_risk`) |
| `maintenance_report_photos` | `MaintenanceReportPhoto` | Metadata file dokumentasi privat di disk `local` (`storage/app/private`) |
| `maintenance_status_histories` | `MaintenanceStatusHistory` | Riwayat kronologis seluruh transisi status tugas |

---

## 3. Aturan Penjadwalan, Rotasi Petugas & Penggantian

- **Konfigurasi fleksibel (`config/maintenance.php`)**:
  - `MAINTENANCE_HANDOVER_MINUTES` (default `60`) dan `MAINTENANCE_DURATION_MINUTES` (default `120`) menjadi fallback apabila kolom `facilities.handover_minutes` / `facilities.maintenance_duration_minutes` belum diisi per fasilitas.
  - Admin BAU dapat menyesuaikan durasi per tugas dari detail penugasan dengan **alasan wajib** yang tercatat pada `duration_adjustment_reason` serta otomatis memperbarui blokir aktif.
- **Pencocokan petugas otomatis (`MaintenanceAssignmentService::autoAssign`)**:
  1. Mencari jadwal piket aktif (`status = scheduled`) pada `facility_id` yang beririsan penuh dan tidak bentrok dengan penugasan petugas di fasilitas lain.
  2. Jika durasi maintenance melintasi lebih dari satu shift, sistem membagi sub-slot penugasan (`requires_handover_split = true`) sesuai cakupan shift yang tersedia.
  3. Jika tidak ada petugas piket yang sesuai, tugas berstatus `unassigned` — sistem **tidak pernah** menugaskan petugas diam-diam di luar jam piketnya.
- **Penggantian petugas (`MaintenanceAssignmentService::reassign`)**:
  - Menyimpan `replaced_by_staff_id`, `change_reason`, `changed_by`, `changed_at`, mencabut `token_revoked_at` petugas lama seketika, menerbitkan token privat baru untuk pengganti, dan mempertahankan tugas maintenance terkait.

---

## 4. Keamanan Portal Pelaporan Tanpa Login

- Route publik berada di prefix `/laporan-maintenance` (`routes/public.php`):
  - Petugas membuka menu **"Laporan Maintenance"** pada header publik atau tautan tugas privat `/laporan-maintenance/tugas/{token}`.
  - Token dibuat acak 48 karakter, disimpan hanya dalam bentuk hash **SHA-256** (`access_token_hash`), terikat pada satu assignment & tugas, memiliki `token_expires_at`, dan dapat dicabut/diganti kapan saja.
  - **Gerbang verifikasi identitas**: sebelum detail fasilitas dan formulir ditampilkan, petugas wajib memverifikasi **Kode Petugas terdaftar** dan **4 digit terakhir / nomor HP terdaftar**. Percobaan gagal dibatasi `max_verification_attempts` (default `5` kali) dengan lockout sementara serta middleware `throttle`.
  - **Integritas & privasi**:
    - Endpoint publik **tidak dapat** mengubah status ke `completed`, mengubah booking, jadwal fasilitas, jadwal piket, maupun membuka blokir fasilitas.
    - Foto dokumentasi disimpan pada `Storage::disk('local')` (`storage/app/private`) dan hanya dapat diakses melalui `/laporan-maintenance/foto/{photo}` oleh Admin BAU yang login atau sesi petugas pemilik token terverifikasi yang valid.

---

## 5. Dashboard Admin BAU (`Operasional & Maintenance`)

Menu utama **Operasional & Maintenance** (`middleware(['auth', 'account.ready', 'role:bau'])`):
1. **Kalender Maintenance** (`/admin/operasional-maintenance/kalender`): timeline kegiatan, maintenance, blokir pembersihan/perbaikan/manual, indikator fasilitas tertahan, serta pengaturan durasi default per fasilitas.
2. **Jadwal Piket** (`/admin/operasional-maintenance/jadwal-piket`): kalender bulanan/mingguan, manajemen petugas non-login, input/edit/batal shift dengan deteksi konflik, dan riwayat perubahan.
3. **Penugasan Maintenance** (`/admin/operasional-maintenance/penugasan`): filter status (*Semua*, *Belum Ada Petugas*, *Berlangsung*, *Terlambat*, *Menunggu Laporan*, *Menunggu Verifikasi*), penugasan/penggantian petugas, penyesuaian durasi, serta penerbitan/pencabutan tautan privat.
4. **Laporan & Verifikasi** (`/admin/operasional-maintenance/laporan-verifikasi`): daftar laporan masuk → detail checklist, temuan kerusakan, & foto privat → aksi BAU **Verifikasi & Fasilitas Siap** (wajib centang kelayakan teknis jika ada safety hold), **Minta Revisi**, **Tandai Perlu Perbaikan**, atau **Perpanjang Blokir**.

---

## 6. Asumsi Kebijakan Kampus (Sementara & Dapat Dikonfigurasi)

1. `MAINTENANCE_SCHEDULE_ON_HOLD=true`: pengajuan berbayar yang sudah disetujui ke status `awaiting_payment` langsung memesan slot maintenance agar bentrokan terbaca sejak dini; bila pembayaran gagal/kedaluwarsa, maintenance otomatis dibatalkan. Dapat diubah via `.env`.
2. Default durasi jeda serah terima (`60` menit) dan maintenance (`120` menit) berlaku bila fasilitas belum memiliki konfigurasi khusus di database dan dapat diubah kapan saja oleh BAU per fasilitas tanpa migrasi ulang.
3. Karena gateway OTP SMS/WhatsApp belum terhubung, verifikasi petugas tanpa login menggunakan kombinasi **token acak privat** + **kode petugas** + **4 digit terakhir/nomor HP terdaftar** yang disalurkan BAU secara privat.

---

## 7. Ringkasan Hasil Audit Repository & Risiko Kompatibilitas

| Aspek Audit | Keputusan Implementasi |
| :--- | :--- |
| **Komponen digunakan kembali** | Autentikasi, role Spatie (`bau`), `ActivityLog`, komponen admin Blade (`page-header`, `panel`, `filter-bar`, `stat-card`, `empty-state`, `status-badge`), layout `layouts.dashboard` & `layouts.sifora`, serta penyimpanan privat disk `local`. |
| **Komponen diperluas** | `facilities` (+ durasi handover/maintenance, template checklist, flag kelayakan teknis), `facility_blocks` (+ `block_type`, `maintenance_task_id`, `is_active`, `released_at/by`), `FacilityAvailability`, `BookingValidationService`, `BookingWorkflowService`, `ApprovalController`, `BookingCreate`, `BookingTracker`, `DashboardController`, dan `SiforaController::adminMaintenance`. |
| **Komponen baru** | `booking_sessions` untuk multi-sesi; 8 tabel maintenance (`maintenance_staff`, `maintenance_shifts`, `maintenance_shift_histories`, `maintenance_tasks`, `maintenance_task_assignments`, `maintenance_reports`, `maintenance_findings`, `maintenance_report_photos`, `maintenance_status_histories`); 5 service di `app/Services/Maintenance/`; `Admin\MaintenanceController`; `PublicMaintenanceController`; serta `MaintenanceSeeder`. |
| **Migration ditambahkan** | 4 migration additive (`2026_11_11_000001` s/d `2026_11_11_000004`) dengan UUID PK & foreign key yang kompatibel SQLite `:memory:` maupun PostgreSQL lokal `sifora_dev`. |
| **Integrasi workflow booking** | Konfirmasi (`approved` / `awaiting_payment` sesuai konfigurasi) memicu `MaintenanceSchedulingService::scheduleForBooking()` secara idempoten; penolakan/pembatalan/kedaluwarsa memanggil `cancelScheduledForBooking()`; antrean BAU (`/admin/maintenance` dan `/admin/dashboard`) membaca data database live. |
| **Risiko kompatibilitas & mitigasi** | Seluruh pengecekan di `FacilityAvailability`, `Booking`, dan `DashboardController` memakai `Schema::hasTable` / `Schema::hasColumn` serta default kolom yang aman agar test legacy dengan migrasi parsial (`AuthTestCase`), booking non-maintenance lama, dan navigasi BAU existing tetap lulus tanpa regresi. |

## 8. Data demo terpisah untuk PostgreSQL lokal

`MaintenanceDemoSeeder` menyediakan lima petugas fiktif tanpa akun login, email, nomor HP, token, atau OTP. Seeder menggunakan dua fasilitas aktif existing, satu akun BAU aktif existing, dan satu pemohon mahasiswa aktif existing. Jika prasyarat tidak ada, proses berhenti tanpa membuat fasilitas atau akun. Seeder membuat piket setiap hari selama bulan berjalan, dengan rotasi fasilitas harian, lalu empat booking/sesi/tugas contoh: normal selesai, kerusakan ringan selesai, perlu perbaikan, dan menunggu verifikasi BAU. Penugasan terhubung ke shift yang mencakup waktu tugas; laporan, temuan, dan reviewer terhubung melalui foreign key asli.

Sebelum menjalankan, periksa konfigurasi aktif tanpa mengubah database:

```powershell
php artisan config:show app.env
php artisan config:show database.default
php artisan config:show database.connections.pgsql.host
php artisan config:show database.connections.pgsql.database
```

Nilai yang diizinkan: `local`, `pgsql`, `127.0.0.1`, `sifora_dev`. Seeder memeriksa lagi koneksi yang benar-benar dipakai serta keberadaan tabel; jika migration maintenance belum diterapkan, seeder berhenti dengan pesan tabel yang kurang. Jalankan secara terpisah hanya setelah prasyarat skema tersedia:

```powershell
php artisan db:seed --class=MaintenanceDemoSeeder
```

Kode petugas dan kode booking/tugas demo stabil per bulan sehingga pemanggilan ulang pada bulan yang sama tidak menambah data ganda. Bulan berikutnya menghasilkan paket data demo baru. Seeder tidak dipanggil oleh `DatabaseSeeder` dan menolak environment production. Pada `testing`, hanya SQLite `:memory:` yang diizinkan untuk test terisolasi. Untuk menguji alur token/identitas, gunakan test fixture sementara di SQLite `:memory:`; token akses tidak dibuat oleh seeder dan tidak disimpan di repository.

Contoh tugas `repair_required` membuat satu blokir perbaikan aktif pada fasilitas pilihannya. Data demo ini dapat memengaruhi kalender dan ketersediaan fasilitas di `sifora_dev`; jalankan hanya saat ingin menguji alur tersebut.


