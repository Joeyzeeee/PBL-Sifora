# Audit BAU, petugas, dan blokir fasilitas — 14 November 2026

Audit dilakukan sebelum perubahan kode. Koneksi aktif diverifikasi sebagai `APP_ENV=local`, PostgreSQL `127.0.0.1/sifora_dev`, timezone `Asia/Jakarta`. Hanya query baca yang dijalankan; tidak ada seeder, migration, UPDATE, atau pelepasan blokir.

## Akar masalah

1. Sidebar menautkan `/admin/maintenance` dan `/admin/operasional-maintenance/kalender` ke controller kalender yang sama. Kedua menu memakai label panjang dan berbeda sehingga tampak sebagai dua fitur.
2. Form petugas sudah ada di bagian bawah halaman Jadwal Piket, tetapi belum dipisah sebagai master data yang mudah ditemukan. Database saat audit: **0 petugas dan 0 jadwal piket**. `showTask()` memang mengambil hanya petugas aktif; `<select>` tanpa placeholder/empty state membuatnya tampak rusak ketika koleksi kosong. Form tidak menjelaskan alasan override luar piket. `storeStaff()` memvalidasi kode sebelum mengubahnya ke huruf besar, sehingga pemeriksaan keunikan tidak konsisten. `updateStaff()` belum menyediakan kode dan catatan.
3. `FacilityAvailability::blockingMaintenanceTask()` menganggap tugas `scheduled` yang melewati waktu selesai sebagai blokir tanpa batas untuk rentang baru. Ini benar untuk maintenance terkonfirmasi yang belum diverifikasi, tetapi tugas historis dari booking **belum pernah dikonfirmasi** ikut tertahan. Alur lama pernah membuat tugas pada `awaiting_payment`; konfigurasi baru sudah membatasi pembuatan tugas pada `approved`, namun tugas lama belum ditinjau.
4. Blokir `facility_blocks` yang lewat tanggal tidak beririsan dengan slot baru; yang menahan tanggal baru adalah status tugas terbuka pada query global. Status fasilitas nonaktif dan jam operasional juga memengaruhi penawaran. Tidak ada satu boolean `blocked` global pada master fasilitas.

## Potret database lokal (tanpa identitas pemohon)

| Fasilitas | Status master | Blokir/tugas terkait | Slot 17 Nov 2026 09.00–11.00 |
| --- | --- | --- | --- |
| `CLM-01` | available | Tidak ada | Tersedia |
| `DEMO-AULA-01` | inactive | 1 tugas `scheduled` lewat waktu, 2 blokir aktif lewat waktu | Tidak ditawarkan; query alasan `blocked` |
| `GRH-01` | available | 1 tugas `scheduled` lewat waktu, 2 blokir aktif lewat waktu; 1 tugas lain cancelled dan blokirnya sudah dilepas | Terblokir oleh tugas lama |
| `GRH-02` | available | Tidak ada | Tersedia |

Tugas `MNT-20261112-JHQAU` pada `GRH-01` terkait booking `EXT-20261112-ESXH5K` yang masih berstatus `awaiting_payment` dengan tenggat 13 Nov 2026 pukul 11.10 WIB. Tugas `MNT-20261111-SDFTG` pada `DEMO-AULA-01` terkait booking lain yang juga `awaiting_payment` dan lewat tenggat. Keduanya `scheduled`, `unassigned`, tanpa petugas. **Belum boleh dilepas otomatis dari audit ini**; BAU perlu melihat pratinjau dan memutuskan lewat UI, dengan pemeriksaan ulang status booking serta laporan.

## Klasifikasi blokir

- Empat blokir aktif `handover`/`maintenance` berakhir 12–13 Nov dan terikat pada dua tugas terbuka di atas. Tidak ada blokir aktif manual atau perbaikan pada snapshot ini.
- Dua blokir untuk tugas yang sudah `cancelled` dan jadwal 27 Nov berstatus tidak aktif, dengan `released_at` terisi. Keduanya tidak menahan ketersediaan.
- Empat booking tersimpan; tiga `awaiting_payment` telah melewati tenggat, satu `payment_expired`. Jangan mengubah statusnya tanpa jalur workflow resmi.

## Dasar perbaikan

- Pisahkan master petugas dan piket di UI, tetap memakai tabel `maintenance_staff`, `maintenance_shifts`, assignment, dan laporan yang ada; tidak perlu migration.
- Tampilkan opsi petugas dengan keterangan piket/konflik dan empty state. Wajibkan alasan untuk override luar piket.
- Buat review BAU untuk tugas/blokir historis yang tidak memenuhi syarat; tindakan per item harus mengunci baris, mencatat alasan dan audit, serta mempertahankan tugas maintenance dari booking sah atau laporan yang belum diverifikasi.
- Satukan menu kalender menjadi satu jalur aktif dengan alias route lama yang aman. Jadwal dan blokir ditampilkan berdasar rentang waktu dan jenis aktivitas.
