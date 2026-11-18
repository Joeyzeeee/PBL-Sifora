# Maintenance otomatis SIFORA (MVP)

Keputusan 14 November 2026: setelah booking berstatus `approved`, setiap sesi aktif membuat satu tugas `post_booking` dan blokir waktu. Durasi diambil dari `facilities.maintenance_duration_minutes`; jeda serah terima dari `handover_minutes` (kosong berarti 0). Nilai contoh bukan SOP. Jika durasi maintenance belum diisi, konfirmasi booking ditolak dalam transaksi dan BAU mendapat peringatan. Tugas yang sudah dibuat menyimpan snapshot durasi.

BAU mengisi durasi pada **Daftar Fasilitas → Edit** atau pada konfigurasi **Kalender Fasilitas**. Detail fasilitas publik menampilkan durasi yang telah diisi. Semua fasilitas lokal yang diaudit pada 14 November masih memiliki durasi `NULL`; isi nilai operasional nyata melalui UI sebelum mengonfirmasi booking berikutnya. Tidak ada nilai fasilitas yang diubah oleh pekerjaan ini.

Pada **Maintenance**, BAU dapat **Tandai Siap**, **Perpanjang Maintenance**, atau **Tandai Perlu Perbaikan** dengan alasan yang tercatat. Tandai Siap hanya berlaku setelah akhir maintenance dan, bila ada risiko/perbaikan/temuan teknis terbuka, memerlukan konfirmasi kelayakan teknis. Tidak perlu petugas, piket, token, atau laporan. Blokir waktu yang masih di masa depan tidak dilepas oleh keputusan siap. Jika waktu berakhir tetapi BAU belum menandai siap, availability tetap menahan fasilitas. Perpanjangan dan perbaikan menambah atau memperpanjang blokir.

Booking yang dibatalkan sebelum sesi mulai membatalkan tugas terjadwal dan hanya melepas blokir tugas tersebut. Sesi yang sudah dimulai, tugas dengan laporan, dan keputusan BAU historis tidak dibatalkan otomatis. Reschedule menolak sesi yang sudah dimulai atau diperiksa dan memproses pembatalan serta penjadwalan ulang dalam satu transaksi. Tugas lama dari booking tidak efektif tetap ditinjau secara individual melalui **Kalender Fasilitas → Tinjau Blokir Aktif**.

Tabel, migration, data, route, dan kode petugas/piket/laporan historis tetap disimpan. Navigasi MVP menyembunyikannya; `maintenance.auto_assign_staff` default `false`. Seeder demo lama dibatasi pada `APP_ENV=testing` dengan SQLite `:memory:` dan tidak dipakai untuk operasi. Tidak ada migrasi baru atau perubahan database lokal dalam pekerjaan ini.

Uji terisolasi:

```powershell
php artisan test --compact tests/Feature/Maintenance/MaintenanceModuleTest.php tests/Feature/Maintenance/MaintenanceDemoSeederTest.php
```

Pengujian manual: atur durasi fasilitas; konfirmasi booking pada dua sesi; lihat dua tugas dan blokir pada Maintenance/Kalender; coba slot beririsan (ditolak) dan tanggal lain (tersedia); coba Tandai Siap sebelum akhir (ditolak), lalu setelah akhir; coba perpanjangan dan perbaikan; batalkan booking yang belum dimulai dan pastikan blokir booking lain tetap ada. Jangan gunakan seeder demo pada PostgreSQL lokal.
