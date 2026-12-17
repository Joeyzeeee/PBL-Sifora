# SIFORA — Tahap 1 keamanan pembayaran tamu eksternal

Tanggal audit kode: 21 November 2026. Catatan ini menjelaskan perubahan repository saja; tidak ada perubahan data, konfigurasi server, atau pembayaran nyata.

## Masalah yang diperbaiki

- `GuestBookingController::preparePayment` sebelumnya mengubah payment dan invoice menjadi `paid`, menyetujui booking, dan mencoba menerbitkan Surat Izin jika `MIDTRANS_SERVER_KEY` kosong. Cabang ini dapat diakses lewat HTTP, termasuk di staging dan production.
- `GuestInvoiceController::pay` mempunyai cabang simulasi serupa pada environment `local`. Cabang ini dihapus agar hasil lokal tidak memberi kesan pembayaran resmi.
- Command `booking:simulate-payment` sebelumnya melunasi tanpa verifikasi gateway dan tidak membatasi environment. Signature command dipertahankan untuk kompatibilitas, tetapi kini hanya mencoba rekonsiliasi dari Midtrans dan gagal tanpa settlement terverifikasi.
- Kedua endpoint checkout sebelumnya dapat menampilkan pesan exception gateway mentah. Webhook juga mengembalikan pesan exception mentah ketika terjadi error tak terduga. Respons publik kini umum; detail dicatat melalui `report()`.
- Kunci server placeholder atau berformat salah kini ditolak pada staging/production; webhook tetap mewajibkan Server Key meski secret tanda tangan diatur terpisah.
- Pemroses webhook kini memeriksa bahwa payment memakai gateway Midtrans dan invoice terikat pada payment serta booking yang sama sebelum settlement.

## Jalur pembayaran yang berlaku

- Checkout membuat atau memakai Snap redirect URL, tanpa mengubah status lunas.
- Webhook memvalidasi signature, order ID, nominal, status, kaitan invoice/payment/booking, fasilitas Graha, dan keputusan terbaru BAU serta pimpinan sebelum settlement. Duplikasi event dijawab secara idempoten.
- Rekonsiliasi memanggil Get Transaction Status API dengan Server Key dan meneruskan payload ke pemroses validasi yang sama.
- Surat Izin tamu tetap memerlukan booking `approved`, invoice dan payment `paid`, nominal cocok, serta persetujuan BAU dan pimpinan.
- Peminjaman mahasiswa/organisasi tidak memakai jalur pembayaran ini.

## Pengujian

SQLite `:memory:` dengan HTTP/Mail/Notification fake. Regresi menutup kedua endpoint dan command ketika key kosong, akses invoice tanpa signed URL, token lacak lain, serta kebocoran exception webhook. Tes existing mencakup signature salah, nominal salah, pending, settlement, webhook berulang, timeout API, dan izin PDF.

Suite penuh: 278 total; 246 passed; 32 skipped; 0 failed; 2.502 assertions.

## Batas tahap ini

Belum mengaudit atau mengubah tarif simulasi yang tersimpan, kesiapan dokumen resmi, kredensial VPS, atau status pembayaran historis. Pemeriksaan deployment harus memastikan kredensial resmi dan webhook aktif sebelum pengguna umum dapat mencoba membayar. Pemeriksaan format kunci tidak dapat membuktikan kunci diterbitkan Midtrans; autentikasi API dan penerimaan webhook nyata tetap perlu diuji di staging. Kegagalan pembuatan PDF setelah settlement dicatat dan dapat dicoba ulang melalui mekanisme pemberitahuan tertunda, sehingga status lunas dan ketersediaan dokumen dapat berbeda sementara.
