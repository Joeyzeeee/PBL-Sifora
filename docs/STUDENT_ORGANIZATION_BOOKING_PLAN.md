# Audit dan rencana pengajuan mahasiswa berbasis organisasi

Tanggal: 16 November 2026. Status: fase 1 dan implementasi kode fase 2 selesai; lihat `docs/STUDENT_ORGANIZATION_PHASE2.md`. Migration Fase 2 telah diterapkan hanya pada PostgreSQL lokal `127.0.0.1/sifora_dev` setelah backup; lihat `docs/STUDENT_ORGANIZATION_PHASE2_LOCAL_ACTIVATION.md`. Cloud/production tidak diakses.

Pembaruan: Fase 3 form mahasiswa lima langkah, draf, dan validasi mandat sudah diimplementasikan tanpa migration baru. Lihat `docs/STUDENT_ORGANIZATION_PHASE3.md`. Rencana Fase 4–5 di bawah belum dijalankan.

## Komponen yang dapat digunakan kembali

| Kebutuhan | Komponen existing | Kesenjangan |
| --- | --- | --- |
| Akun mahasiswa/dosen/BAU/pimpinan | `users`, Spatie roles `student`, `advisor`, `bau`, `leadership` | NIM saat ini hanya `login_id`; belum ada penanda identitas mahasiswa resmi terpisah. |
| Organisasi dan anggota | `organizations`, `organization_members`, `OrganizationController` | Posisi anggota dapat ditimpa, belum ada periode/riwayat jabatan atau mandat. |
| Pengajuan | `BookingCreate`, `BookingValidationService`, `bookings`, `booking_sessions` | Form internal masih satu halaman; organisasi hanya untuk ketua/PJ; tidak ada draf mandat kegiatan. |
| Approval | `approval_workflows`, `booking_approvals`, `ApprovalController` | Organisasi saat ini Dosen Pembina → BAU → pimpinan. Belum ada Ketua Umum, Presiden BEM, Wadir III; `leadership` tidak membedakan jabatan. |
| PDF dan akses | `SimplePdf`, `BookingDocumentService`, `PermitService`, route dokumen privat | Permohonan internal belum otomatis dibuat, belum ada surat pernyataan/jadwal PDF, belum ada versi dokumen yang diikat ke keputusan. |
| Jadwal dan pembayaran | `BookingValidationService`, `FacilityAvailability`, `PermitService` | Dapat dipakai kembali tanpa perubahan pada alur eksternal/Midtrans. |

## Rancangan data minimum

1. `organization_terms`: periode organisasi dengan tanggal mulai/akhir dan status. Satu organisasi dapat memiliki riwayat periode.
2. `organization_positions`: penugasan ketua umum, dosen pembina, Presiden BEM, Wadir III, Wadir II dengan `user_id`, organisasi opsional untuk jabatan kampus, masa berlaku, tanggal pencabutan, dan pencatat. Akun student/leadership existing digunakan.
3. `organization_mandates`: periode atau kegiatan, penerima mahasiswa, organisasi, periode, pemberi/verifikator, tanggal berlaku/akhir, pencabutan. Mandat kegiatan mengikat tepat satu `bookings.id` draf; tidak dapat dipakai untuk booking lain.
4. Referensi tunggal mandat kegiatan berada pada `organization_mandates.booking_id` yang unik. Tambahan pada `bookings`: versi konten dan snapshot identitas/organisasi saat submit. Tambahan pada `booking_approvals`: jabatan/organisasi/versi dokumen pada keputusan. Perubahan substantif membuat versi baru dan memulai kembali approval terdampak; tidak menulis ulang PDF versi lama.
5. Setiap mutasi penugasan/mandat dicatat di audit log dengan aktor, waktu, dan nilai penting sebelum/sesudah. Tidak ada akun login baru untuk UKM/BEM.

## Aturan alur

- Pribadi tetap memakai alur existing. Eksternal Graha, invoice, Midtrans, dan tracking tidak diubah.
- Organisasi: draf → verifikasi mandat (jika khusus kegiatan) → submit → Ketua Umum → Dosen Pembina → Presiden BEM → Wadir III → BAU → Wadir II bila diwajibkan konfigurasi workflow → Surat Izin.
- Jabatan harus aktif pada saat keputusan, sesuai cakupan organisasi. Pengaju yang sekaligus pejabat pada tahap itu tidak memperoleh persetujuan otomatis. Sistem menahan tahap hingga pengganti yang berwenang ditetapkan resmi.
- Setiap tahap memerlukan keputusan eksplisit, tersimpan bersama jabatan, identitas, waktu, alasan, dan versi dokumen. Keputusan hanya pada tahap `pending`, di dalam transaksi dengan row lock.
- Draf dan dokumen yang belum disetujui hanya terlihat oleh pemilik serta reviewer yang berwenang. Dokumen final baru dapat diunduh setelah semua syarat workflow terpenuhi.

## Ketentuan yang perlu diputuskan kampus sebelum operasional

- Pemilik proyek telah mengonfirmasi `users.login_id` sebagai NIM resmi terverifikasi untuk akun mahasiswa; boleh dipakai pada dokumen mahasiswa.
- Pemilik proyek memilih wakil berpenugasan aktif sebagai pengganti saat pengaju juga Ketua Umum atau Presiden BEM. Identitas pejabat Wadir III/Wadir II serta cakupan Presiden BEM tetap harus dicatat melalui penugasan resmi.
- Apakah Wadir II wajib untuk seluruh fasilitas organisasi atau hanya kategori/fasilitas tertentu; gunakan konfigurasi workflow existing.
- Format nomor surat/kop organisasi, nama/NIP pejabat, serta mekanisme pengesahan yang disetujui. Tombol approval dan QR verifikasi tidak diklaim sebagai tanda tangan elektronik tersertifikasi.
- Ambang kebijakan proposal wajib, kegiatan komersial, dan keterlibatan pihak luar.

## Rencana fase dan verifikasi

1. Audit (dokumen ini): selesai; tanpa database write.
2. Periode, jabatan, keanggotaan historis, mandat, admin UI, audit trail. Uji cakupan tanggal, pencabutan, dan pembatasan role.
3. Draf, form lima bagian, validasi mandat backend, beberapa sesi, pratinjau. Uji manipulasi payload, bentrok, dan pengajuan pribadi.
4. Approval berurutan dan menu kondisional. Uji otorisasi setiap jabatan, duplikasi, race, revisi, dan self approval.
5. PDF A4 privat yang dibekukan per versi, surat pernyataan, lampiran jadwal, Surat Izin final. Render visual.
6. Pengujian integrasi pada SQLite `:memory:`/database testing terisolasi dan regresi eksternal, invoice, webhook, maintenance.

Migration Fase 2 saja telah dijalankan pada `sifora_dev`, tanpa seeder. Tidak ada migration/seeder dijalankan pada production. Seluruh perubahan skema berikutnya ditulis sebagai migration baru, tanpa mengubah migration historis.
