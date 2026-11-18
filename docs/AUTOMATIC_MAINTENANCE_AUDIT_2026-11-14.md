# Audit penyederhanaan maintenance otomatis — 14 November 2026

Audit dilakukan sebelum implementasi, hanya dengan pembacaan repository dan PostgreSQL lokal `127.0.0.1/sifora_dev` pada `APP_ENV=local`. Tidak ada migration, seeder, perubahan status, atau pelepasan blokir.

## Temuan

- `MaintenanceSchedulingService::scheduleForBooking` sudah membuat satu tugas dan blokir per sesi booking `approved`, memasukkan jeda serah terima, serta menghindari duplikasi tugas aktif. Namun metode ini masih menjalankan `autoAssign`, yang tidak diperlukan dalam MVP.
- Tabel `maintenance_tasks`, `facility_blocks`, petugas, piket, assignment, laporan, dan audit sudah tersedia. Tidak perlu menghapus skema atau data. Route petugas dan laporan dapat dipertahankan untuk kompatibilitas historis sambil dikeluarkan dari navigasi MVP.
- `MaintenanceVerificationService::verifyAndMarkReady` masih mewajibkan laporan petugas. Karena itu BAU belum bisa menandai siap tanpa petugas. Metode lama juga melepaskan semua blokir sekaligus, termasuk blokir yang waktu akhirnya belum lewat.
- `facilities.maintenance_duration_minutes` nullable dan scheduler memakai fallback konfigurasi 120 menit. Seluruh empat fasilitas lokal pada saat audit memiliki nilai `NULL` untuk durasi maintenance maupun handover. Konfirmasi booking harus menampilkan kesalahan yang jelas sampai BAU mengatur durasi per fasilitas; tidak boleh memakai fallback diam-diam.
- Kalender BAU tunggal sudah ada, tetapi sidebar/dashboard masih menampilkan Petugas & Piket, Penugasan, dan Laporan Petugas. Form durasi berada di kalender dengan nilai fallback yang tampak seperti nilai yang tersimpan; form master fasilitas belum memuat durasi.
- `FacilityAvailability` sudah menghitung blokir fisik berdasarkan waktu serta mempertahankan hold tugas maintenance yang lewat waktu sampai selesai. Pengecualian untuk dua tugas historis dari booking belum dibayar sudah tersedia. Blokir sah tidak boleh dilepas massal.
- `handleBookingRescheduled` membatalkan tugas `scheduled` tanpa laporan lalu menjadwalkan ulang. Tugas yang sudah memiliki laporan tidak boleh diam-diam diduplikasi ketika jadwal diubah.

## Potret database lokal

| Kode | Status | Jeda serah terima | Durasi maintenance |
| --- | --- | --- | --- |
| `CLM-01` | available | belum diatur | belum diatur |
| `DEMO-AULA-01` | inactive | belum diatur | belum diatur |
| `GRH-01` | available | belum diatur | belum diatur |
| `GRH-02` | available | belum diatur | belum diatur |

Tercatat 3 tugas maintenance, 4 blokir aktif, dan 1 petugas. Seluruhnya dipertahankan. Jumlah petugas berbeda dari audit pekerjaan sebelumnya karena kondisi lokal telah berubah; tidak ada penyisipan data oleh pekerjaan ini.

## Arah perubahan

Gunakan tugas/blokir existing sebagai ledger maintenance otomatis. Hentikan penugasan otomatis baru; tampilkan satu halaman BAU untuk daftar maintenance dan tindakan **Tandai Siap**, **Perpanjang Maintenance**, dan **Tandai Perlu Perbaikan**. Tindakan harus terkunci per tugas, menjaga blokir waktu yang belum selesai, dan menyimpan riwayat. Wajibkan durasi di master fasilitas dan validasi saat konfirmasi booking. Sembunyikan alur petugas dari navigasi MVP tanpa menghapus data atau route historis.
