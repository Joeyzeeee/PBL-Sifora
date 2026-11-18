# Redesain PDF Graha Eksternal

## Ringkasan

Invoice dan Surat Izin Graha eksternal sekarang memakai dokumen A4 formal dengan kop Politeknik Negeri Malang, logo resmi yang diberikan pemilik proyek, struktur informasi yang konsisten, dan footer verifikasi. Implementasi tetap memakai generator PDF internal `SimplePdf`; tidak ada library PDF utama atau workflow bisnis yang diganti.

Dokumen operasional lama tidak ditimpa. Format baru digunakan ketika invoice atau Surat Izin baru diterbitkan. File yang sudah tersimpan tetap menjadi snapshot historis.

## Sumber data dan aturan penerbitan

- Invoice mengambil nomor, pemohon, fasilitas, jadwal, tarif harian, jumlah hari, subtotal, total, tenggat, dan status dari record invoice/booking/payment PostgreSQL. Tarif memakai snapshot `daily_rate`, `billable_days`, `subtotal`, dan `total` milik invoice.
- Surat Izin tetap hanya diterbitkan oleh `PermitService` setelah approval lengkap dan pembayaran Graha eksternal telah terverifikasi.
- Download invoice tetap melalui URL bertanda tangan. Download Surat Izin tetap melalui tautan lacak privat berbasis token.
- Pencarian kode pengajuan pada halaman publik tidak membuka dokumen privat.
- URL/QR verifikasi hanya dicetak jika `SIFORA_PUBLIC_DOCUMENT_BASE_URL` adalah origin HTTPS publik. `localhost`, `127.0.0.1`, dan URL non-HTTPS ditolak.
- Nama/NIP pejabat tidak diambil dari akun demo. Jika konfigurasi resmi belum ada, dokumen menampilkan keterangan bahwa identitas pejabat belum dikonfigurasi dan tidak mengklaim tanda tangan elektronik.

## Konfigurasi yang masih diperlukan

Isi hanya setelah mendapat data dan persetujuan resmi kampus:

```env
SIFORA_PUBLIC_DOCUMENT_BASE_URL=https://domain-resmi-kampus.example
SIFORA_PERMIT_SIGNATORY_TITLE="Wakil Direktur II"
SIFORA_PERMIT_SIGNATORY_NAME="Nama resmi pejabat"
SIFORA_PERMIT_SIGNATORY_NIP="NIP resmi pejabat"
```

Jangan memakai alamat tunnel sementara sebagai domain dokumen resmi. Setelah mengubah konfigurasi, jalankan `php artisan config:clear`. Mekanisme tanda tangan/pengesahan resmi tetap harus ditetapkan institusi; QR verifikasi tidak otomatis menjadi tanda tangan elektronik.

## Cara mengunduh

1. Invoice: buka tautan lacak privat dari email PIC, buka bagian tagihan, lalu pilih **Unduh Invoice PDF**. Endpoint tetap memerlukan URL bertanda tangan yang valid.
2. Surat Izin: setelah approval dan pembayaran terverifikasi, buka tautan lacak privat dari email PIC lalu pilih **Unduh Surat Izin PDF**. Jika tautan hilang, minta tautan baru memakai kode pengajuan dan email PIC pada halaman Lacak.

## Contoh render lokal

Contoh di `output/pdf/` dibuat dari pengajuan lokal existing yang sah `EXT-20261114-GX54DK`, tanpa mengubah file dokumen operasional atau status database:

- `output/pdf/SIFORA-Invoice-Graha-Redesain.pdf`
- `output/pdf/SIFORA-Surat-Izin-Graha-Redesain.pdf`

Untuk membuat ulang preview lokal dari booking existing:

```powershell
php scripts/render_official_pdf_preview.php EXT-20261114-GX54DK
```

Script menolak environment selain `local`/`testing`, koneksi selain PostgreSQL lokal `127.0.0.1`, dan database selain `sifora_dev`.

## Perbandingan tata letak

| Sebelum | Sesudah |
| --- | --- |
| Teks berurutan tanpa identitas visual resmi | Kop, logo, garis pemisah, judul, dan footer konsisten |
| Detail invoice berupa blok teks | Metadata, kartu penagihan, tabel biaya, total menonjol, dan status pembayaran |
| Surat izin minim struktur administratif | Nomor/perihal, tujuan, paragraf dinas, detail penggunaan, ketentuan, dan blok pengesahan |
| URL verifikasi dapat mengikuti `APP_URL` lokal | Hanya URL HTTPS publik terkonfigurasi yang boleh dicetak |
| Identitas pejabat berpotensi ambigu | Nama/NIP hanya dari konfigurasi resmi; kondisi kosong dinyatakan dengan transparan |

## Pengujian

Perintah:

```powershell
php artisan test tests/Unit/OfficialPdfTest.php tests/Feature/GrahaInvoiceFlowTest.php tests/Feature/GuestBookingFlowTest.php tests/Feature/GeneratedDocumentTest.php
```

Hasil 14 November 2026: **29 tes lulus, 358 assertion**. Cakupan meliputi snapshot nominal, nominal besar, nama panjang, beberapa hari, status belum bayar/lunas, gate pembayaran sebelum Surat Izin, idempotensi dokumen, URL bertanda tangan/token privat, dan pembatasan akses. Kedua contoh PDF dirender menjadi PNG dan diperiksa visual: A4 portrait, satu halaman untuk data existing, logo proporsional, tabel tidak terpotong, teks tidak bertabrakan, dan tidak ada halaman kosong.

