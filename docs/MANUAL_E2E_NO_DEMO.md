# Uji manual SIFORA tanpa data demo

Lakukan semua input melalui website pada PostgreSQL lokal `sifora_dev` di `127.0.0.1`. Jangan jalankan seeder, Tinker, atau SQL INSERT. Gunakan alamat email milik penguji dan Midtrans **Sandbox**. Simpan kode pengajuan yang diterbitkan aplikasi. Catat hasil aktual dan waktu uji pada salinan checklist ini.

## Prasyarat

- [ ] Periksa `APP_ENV=local`, `DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1`, `DB_DATABASE=sifora_dev` tanpa menampilkan rahasia `.env`.
- [ ] Mailpit aktif dan SMTP lokal terhubung; queue worker berjalan bila `QUEUE_CONNECTION=database`. Lihat `docs/MAILPIT_LOCAL.md`.
- [ ] Jalankan `php artisan schedule:work` di terminal terpisah agar pembatalan setelah tenggat berjalan otomatis setiap menit.
- [ ] Server/Client Key **Sandbox** dipasang secara privat; `MIDTRANS_PRODUCTION=false`, CA bundle TLS valid, webhook dapat diakses lewat HTTPS. Lihat `docs/MIDTRANS_SANDBOX_LOCAL.md`.
- [ ] Akun BAU sah tersedia. Pada database development baru yang belum punya BAU, jalankan `php artisan sifora:bootstrap-bau` satu kali secara interaktif. Jangan kirim kata sandi melalui chat/repository.
- [ ] Periksa daftar data lama yang terindikasi demo di `docs/OPERATIONAL_AUDIT_2026-11-14.md`; jangan hapus sebelum keputusan pemilik.

## A. Pengaturan awal oleh BAU

- [ ] Masuk BAU, buka **Pengguna & Role**, buat akun mahasiswa, dosen, dan leadership dengan ID resmi; pastikan harus ganti kata sandi pada login pertama.
- [ ] Buka **Organisasi & Pembina**, buat organisasi, pilih pembina, tambahkan anggota mahasiswa. Refresh dan pastikan relasi tetap ada.
- [ ] Buka **Daftar Fasilitas**, tambah fasilitas, kategori, gambar, jam, kapasitas, status, ketentuan, durasi maintenance. Refresh dan periksa **Kalender Fasilitas**.
- [ ] Usulkan tarif harian Graha dengan tanggal berlaku/alasan; login leadership untuk menyetujui. Pastikan riwayat tarif tampil. Jika tarif belum sah, invoice harus tertahan.

## B. Pengajuan eksternal

- [ ] Pada cek jadwal, coba tanggal H-6: sistem menolak dengan pesan minimal H-7. Coba tanggal H-7 menurut kalender `Asia/Jakarta`: sistem menerima bila fasilitas tersedia. Revisi pengajuan juga tidak boleh memindahkan tanggal ke kurang dari H-7.
- [ ] Buka formulir publik, isi identitas dan email milik penguji, agenda serta tanggal/jam Graha; submit satu kali.
- [ ] Catat kode pengajuan; periksa PDF Form Permohonan dan email verifikasi di Mailpit. Verifikasi email dan buka tautan lacak pribadi.
- [ ] Halaman lacak berbasis kode hanya menampilkan status umum; tautan pribadi membuka data sendiri. Permintaan tautan baru harus mencabut tautan lama.

## C. Verifikasi BAU

- [ ] Login BAU, buka pengajuan tadi, cek dokumen dan jadwal; coba revisi jika perlu lalu setujui.
- [ ] Pastikan identitas pemutus/catatan/waktu tersimpan dan pengajuan pindah ke antrean leadership. Invoice belum terbit.

## D. Keputusan Wadir II

- [ ] Login akun leadership aktif, buka pengajuan yang sama, baca catatan BAU dan dokumen; setujui.
- [ ] Pastikan keputusan tersimpan; satu invoice dibuat otomatis dari tarif berlaku. Ulangi permintaan keputusan tidak boleh menggandakan invoice.

## E. Invoice, email, dan tracking

- [ ] Bandingkan tanggal unik, jumlah hari, tarif harian, total pada detail BAU, email, halaman lacak pribadi, dan PDF invoice.
- [ ] Periksa email invoice di Mailpit. Jika email gagal, status kegagalan tampil di BAU; kirim ulang tanpa membuat invoice baru.
- [ ] Periksa nomor invoice, jatuh tempo, status, unduhan PDF, dan tombol bayar. Jangan tampilkan detail ini dari kode pengajuan saja.

## F. Pembayaran Sandbox

- [ ] Klik **Bayar Sekarang** dari halaman privat, selesaikan pembayaran di Midtrans Sandbox, dan tunggu webhook bertanda tangan.
- [ ] Refresh tracking: payment/invoice lunas, booking disetujui, email konfirmasi masuk, Surat Izin tersedia bila penerbitan berhasil.
- [ ] Coba reload/duplikasi callback melalui test otomatis saja; tidak boleh menggandakan pembayaran, invoice, atau dokumen.
- [ ] Untuk satu pengajuan uji lain, biarkan batas invoice berlalu tanpa membayar. Setelah scheduler berjalan, booking harus tampil **Dibatalkan: pembayaran melewati tenggat** (`payment_expired`), payment/invoice `expired`, waktu dan alasan tercatat dalam riwayat, tombol bayar hilang, dan slot kembali tersedia. Jalankan perintah expiry ulang: tidak boleh ada pembatalan ganda. Jangan gunakan pembayaran sungguhan untuk skenario ini.

## G. Maintenance otomatis (MVP)

- [ ] Masuk sebagai BAU. Di **Daftar Fasilitas**, buka form Edit dan isi durasi maintenance nyata (menit) serta jeda serah terima bila perlu. Pastikan durasi terlihat pada detail fasilitas. Fasilitas yang belum diatur tampil sebagai peringatan di menu Maintenance; konfirmasi booking-nya harus ditolak.
- [ ] Konfirmasi booking dengan dua sesi pada hari berbeda. Pastikan menu **Maintenance** menunjukkan satu tugas dan blokir setelah masing-masing sesi, dengan snapshot durasi yang diatur. Ulangi sinkronisasi konfirmasi melalui automated test: tidak boleh membuat blokir ganda.
- [ ] Di katalog/kalender publik, slot kegiatan dan blokir maintenance harus tidak tersedia. Pilih tanggal lain yang kosong: tetap tersedia. Slot yang tertahan pembayaran, perbaikan, atau blokir manual sah tetap ditolak.
- [ ] BAU mencoba **Tandai Siap** sebelum jadwal maintenance selesai: ditolak. Setelah selesai, isi alasan pemeriksaan lalu tandai siap; pastikan riwayat menyimpan admin/waktu/alasan dan fasilitas baru tersedia setelah kedua syarat terpenuhi.
- [ ] Uji **Perpanjang Maintenance** dan **Tandai Perlu Perbaikan** dengan alasan dan akhir blokir; pastikan slot tambahan terblokir. Perbaikan/risiko keselamatan memerlukan konfirmasi kelayakan teknis ketika ditandai siap.
- [ ] Batalkan booking yang seluruh sesinya belum dimulai. Pastikan hanya tugas dan blokir booking tersebut dibatalkan, sementara booking/blokir lain tetap ada. Reschedule sesi yang sudah dimulai harus ditolak.
- [ ] Di **Kalender Fasilitas**, filter fasilitas, bulan/minggu, dan jenis aktivitas; lihat alasan/rentang pada **Tinjau Blokir Aktif**. Pulihkan satu tugas historis hanya setelah BAU memastikan booking asalnya memang tidak sah. Jangan lepas semua blokir sekaligus.
- [ ] Pastikan sidebar BAU hanya menampilkan satu **Kalender Fasilitas** dan satu **Maintenance**, tanpa menu Petugas, Piket, Penugasan, atau Laporan petugas.

## H. Pengajuan internal

- [ ] Mahasiswa mengajukan fasilitas dengan beberapa sesi; bila atas nama organisasi, pilih keanggotaan aktif yang didaftarkan BAU.
- [ ] Dosen pembina hanya melihat organisasi binaannya, memberi keputusan sesuai tahap aktif; BAU dan leadership melanjutkan tahap masing-masing.
- [ ] Pastikan sesi, dokumen, riwayat approval, kalender, dan tugas maintenance berasal dari booking tersebut.

## Ketentuan yang menunggu keputusan kampus

Format/pengesahan Surat Izin digital, batas pembayaran invoice, durasi serah terima/maintenance, alamat/kontak BAU resmi, pembukaan blokir setelah perbaikan, dan SLA tiap tahap approval. Jangan perlakukan nilai sementara dalam konfigurasi sebagai SOP final.
