# Fase 3 — Form mahasiswa lima langkah dan integrasi mandat

Tanggal: 16 November 2026. Cakupan hanya pengajuan mahasiswa; workflow persetujuan Fase 4 dan PDF final Fase 5 tidak diimplementasikan.

## Implementasi

- `GET /peminjaman/buat` menampilkan `StudentBookingWizard` untuk role mahasiswa. Form existing `BookingCreate` tetap untuk role lain. Submit organisasi pada komponen lama ditolak agar tidak melewati validasi mandat.
- Lima langkah: identitas pribadi/organisasi dan peran panitia; informasi kegiatan; fasilitas, beberapa tanggal dan pengulangan mingguan; persyaratan dan unggahan kondisional; ringkasan serta draf surat permohonan. Pratinjau jelas bertanda belum disetujui dan bukan Surat Izin.
- Organisasi yang bisa dipilih berasal dari keanggotaan aktif pengguna. Tanpa organisasi, ada empty state dan jalur pribadi tetap tersedia. Status mandat ditampilkan; tanpa mandat terverifikasi, pengguna bisa menyimpan draf tetapi tidak bisa submit organisasi.
- Draf pribadi dan organisasi memakai `bookings.status=draft` dan `booking_sessions` existing. Draf dapat dibuka lewat tautan `?draft=<id>` dari form atau daftar draf organisasi. Berkas yang diunggah saat menyimpan draf berada di storage privat dan tetap terkait draf. Draf tidak membuat approval, tidak mengisi `submitted_at`, dan tidak menahan slot. Halaman Draf Mandat Organisasi sekarang mengarahkan pembuatan/lanjutan ke wizard, sehingga pengguna memakai satu form utama.
- Saat submit, backend memvalidasi ulang pemilik draf, tipe pemohon, keanggotaan aktif, organisasi aktif, dan mandat melalui `OrganizationAuthorityService`. Mandat dipilih di server, bukan dari `mandate_id` milik browser. Mandat periode dapat dipakai untuk beberapa booking; mandat kegiatan hanya untuk `booking_id` yang ditetapkan. Bila mandat kegiatan sudah terkait draf, kegiatan, fasilitas, dan semua sesi jadwal tidak dapat diubah sepihak.
- Submit berlangsung di transaksi dengan lock fasilitas dan draf, lalu memeriksa ulang seluruh sesi terhadap booking dan maintenance. Booking sama oleh pemilik pada fasilitas dan jadwal sama ditolak, dan draf yang sudah disubmit tidak bisa dikirim ulang. Setelah berhasil, snapshot nama/NIM mahasiswa, organisasi, posisi anggota, peran panitia, serta ID/jenis mandat disimpan pada `bookings.organization_snapshot`. Workflow existing dipanggil setelah booking resmi; urutannya belum diubah untuk Fase 4.
- Proposal wajib untuk organisasi, kegiatan komersial, atau melibatkan pihak luar; opsional untuk pribadi biasa. Dokumen tambahan maksimal tiga dan berkas disimpan privat. Upload surat permohonan manual tidak disyaratkan.
- `BookingValidationService` mengabaikan status `draft` saat mengecek konflik, selaras dengan `FacilityAvailability`. Tidak ada kolom/tabel/migration tambahan.

## File

- Baru: `app/Livewire/Bookings/StudentBookingWizard.php`, `resources/views/livewire/bookings/student-booking-wizard.blade.php`, `tests/Feature/Booking/StudentBookingWizardTest.php`, dokumen ini.
- Diubah: `app/Livewire/Bookings/BookingCreate.php`, `app/Services/Booking/BookingValidationService.php`, `resources/views/sifora/form-peminjaman.blade.php`, `resources/views/dashboard/student-organization-drafts.blade.php`, `tests/Feature/Booking/BookingApplicationTest.php`, `docs/TEAM_HANDOFF.md`.
- Tidak ada migration Fase 3; `sifora_dev` tidak dimigrasi atau diisi data testing untuk fase ini. Tes otomatis memakai database testing SQLite `:memory:` yang terisolasi.

## Pengujian dan batas

Tes wizard mencakup render kelima langkah, pengajuan pribadi, draf organisasi sebelum mandat, mandat kedaluwarsa/dicabut, mandat periode untuk beberapa booking, mandat kegiatan satu draf, perubahan kegiatan setelah mandat terkait, akses draf pemilik saja, beberapa tanggal, bentrok saat submit, dan penolakan submit ulang. Tes legacy memastikan jalur organisasi lama ditolak. Lihat hasil tes terbaru pada entri Fase 3 di `docs/TEAM_HANDOFF.md`.

Render Blade dan tes HTTP/Livewire terisolasi mengonfirmasi judul setiap langkah serta pratinjau. Layout memakai grid satu kolom pada layar kecil dan dua/tiga kolom mulai breakpoint `sm`; belum ada screenshot browser manual dengan akun nyata. Tidak ada PDF resmi atau perubahan pada alur eksternal, Midtrans, invoice, webhook, dan maintenance.

## Untuk Fase 4

Bangun alur persetujuan organisasi berurutan dengan penugasan jabatan aktif (Ketua/Wakil, Dosen Pembina, Presiden/Wakil Presiden BEM, Wadir III, BAU, Wadir II sesuai SOP). Keputusan harus mengikat versi dokumen dan melarang self approval. Fase 3 hanya menyimpan snapshot awal dan memakai workflow existing; pratinjau surat tidak dianggap pengesahan.
