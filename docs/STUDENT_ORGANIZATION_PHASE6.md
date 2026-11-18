# Fase 6 — Audit integrasi organisasi mahasiswa dan dokumen

Tanggal: 16 November 2026. Cakupan: audit Fase 2–5, tanpa migration, seed, atau perubahan data operasional. Semua pengujian otomatis memakai SQLite testing terisolasi. Pemeriksaan `127.0.0.1:5432/sifora_dev` hanya membaca konfigurasi dan jumlah baris; tidak ada koneksi cloud/production.

> **Koreksi ketentuan 17 November 2026:** semua peminjaman mahasiswa internal gratis, termasuk organisasi dan kegiatan komersial/bersama pihak luar. Cabang `awaiting_payment` mahasiswa yang ditemukan di bawah telah dihapus. Pembayaran hanya untuk penyewaan eksternal Graha. Tujuan Surat Permohonan organisasi ditetapkan Wadir II. Hasil implementasi terbaru: `docs/INTERNAL_FREE_EXTERNAL_PAID_2026-11-17.md`.

## Hasil dan batas kesimpulan

- Suite penuh final: **176 tes, 144 lulus, 32 dilewati, 1394 assertion, 0 gagal** (`php artisan test --compact`).
- Tes workflow terarah setelah perbaikan: **14 lulus, 129 assertion** (`Phase5DocumentGeneratorTest` dan `OrganizationApprovalWorkflowTest`). Nomor surat: **1 lulus, 2 assertion**.
- Browser Chrome headless melalui server Laravel dan SQLite file khusus berhasil login, membuka form, melewati lima langkah organisasi, upload proposal, serta menampilkan pratinjau pada viewport desktop 1366×900 dan mobile 390×844. Tidak mengirim booking operasional. **Visual mobile gagal** karena dashboard bergantung pada `https://cdn.tailwindcss.com`; browser uji tidak dapat mengambil CDN dan `theme-config.js` memunculkan `tailwind is not defined`. Akibatnya halaman melebar secara horizontal. Screenshot di `output/phase6/`. Ini belum membuktikan layout saat CDN tersedia dan menjadi hambatan uji pengguna nyata di jaringan terbatas.
- `sifora_dev` aktif di host lokal yang benar. Saat audit: 1 organisasi, 4 anggota, 5 booking, 7 approval existing. Tidak dibuat dummy di sana. SQLite file browser testing dihapus seusai pengujian. Migration Fase 2 sudah diterapkan sebelumnya; Fase 6 tidak menambah migration. PostgreSQL belum dipakai untuk mutasi pengujian Fase 6; kompatibilitas runtime PostgreSQL untuk Fase 4–5 masih perlu uji pada database PostgreSQL testing terpisah.

## Workflow dan otorisasi

Tes terisolasi mencakup mandat aktif/periode/kegiatan, tanggal kedaluwarsa dan pencabutan, draf milik sendiri, draf tidak menahan slot, submit tunggal, konflik jadwal, tahapan Ketua → Pembina → BEM → Wadir III → BAU, Wadir II opsional menurut kode fasilitas, penugasan aktif, wakil saat pemohon memegang jabatan utama, penolakan, revisi versi baru, dan pencegahan keputusan ganda. Tes mahasiswa pribadi, eksternal, invoice/webhook, dan maintenance termasuk dalam suite penuh.

Temuan pada 16 November: booking organisasi dapat masuk `awaiting_payment` karena tarif fasilitas. Ketentuan final 17 November menyatakan seluruh peminjaman mahasiswa gratis; cabang tersebut telah dihapus. Surat Izin internal tetap menunggu seluruh approval, sedangkan izin eksternal menunggu invoice dan pembayaran backend yang sah. Tidak ada status pembayaran operasional yang diubah.

Unduhan PDF menggunakan policy booking; tes menolak akses antar-mahasiswa. Keputusan reviewer menuntut role, organisasi, jabatan, masa berlaku, urutan, dan versi yang tepat. Endpoint verifikasi publik mencari hash SHA-256 dari token acak 32 karakter, dibatasi 30 request/menit, tidak mengungkap NIM/nama pemohon pada respons tidak sah, dan menolak dokumen organisasi yang approval aktifnya belum lengkap. URL QR menolak localhost dan domain tunnel sementara. Pengujian penetrasi dan peninjauan deployment publik belum dilakukan.

## Audit versi dan PDF

Empat contoh PDF A4 dirender ulang di `output/pdf/` dan dilihat di Chrome. Kop, margin, tabel, label status, dan area pengesahan terlihat tanpa tumpang tindih. Lampiran jadwal sekarang membungkus nama fasilitas/keterangan secara penuh dan membuat halaman tambahan saat perlu; informasi penting tidak dipotong dengan elipsis. Contoh bertanda merah **CONTOH - BUKAN DOKUMEN RESMI**. Tidak ada QR/domain publik palsu atau nama/NIP pejabat final yang dicetak sebagai pejabat resmi pada contoh. Kemiripan persis dengan foto surat organisasi belum bisa disahkan: foto acuan organisasi dan SOP kampus tidak tersedia dalam workspace audit. Format kop, kementerian, logo, jarak, nomor, dan pejabat harus diverifikasi kampus.

Nomor Surat Permohonan/Pernyataan/Izin memakai format konfigurasi dengan kode booking, versi untuk dokumen berulang, dan batas panjang. `generated_documents.document_number` memiliki unique constraint. Kebijakan nomor dan tujuan surat dibekukan saat versi dokumen pertama dibuat. PDF awal `vN` tidak lagi ditimpa ketika keputusan berubah; keputusan membuat snapshot `vN-tahapN`. `bookings.document_version`, hash konten substantif, snapshot konten, snapshot identitas reviewer, row approval lama, dan PDF lama dipertahankan. Mutasi isi tanpa revisi resmi ditolak HTTP 409. Kontak pemohon dibekukan untuk dokumen baru. Backfill integritas PDF historis yang sudah pernah ditimpa sebelum audit tidak dapat direkonstruksi otomatis.

Tujuan Surat Permohonan organisasi ditetapkan **Wadir II** oleh pemilik proyek pada 17 November 2026; PDF baru menggunakan konfigurasi itu. Snapshot dan PDF lama tidak diubah diam-diam. Nomor format default adalah template teknis, belum nomor resmi kampus. Akun staf `login_id` dicetak sebagai “ID Akun”, bukan NIP yang belum terverifikasi. Pada environment production, penerbitan Surat Izin organisasi ditahan kecuali `SIFORA_DOCUMENTS_OFFICIALLY_APPROVED=true` dan penerima, identitas penanda tangan, serta domain HTTPS telah diisi. Flag itu hanya boleh dinyalakan setelah pengesahan kampus.

## Konfigurasi yang belum disahkan

Audit lokal tersensor setelah koreksi: domain dokumen publik **belum ada**; tujuan surat organisasi **Wadir II**; nama/NIP penanda tangan izin **belum ada**; flag persetujuan dokumen resmi **false**; proposal organisasi wajib **true**; daftar fasilitas yang memerlukan Wadir II sebagai tahap tambahan **kosong**. Kampus perlu menetapkan:

1. SOP jalur persetujuan, kondisi Wadir II sebagai tahap tambahan, dan penandatangan izin.
2. Identitas resmi pejabat, NIP yang terverifikasi, periode jabatan, pengganti, serta kewenangan tanda tangan elektronik.
3. Format nomor surat dan register penomoran resmi, kop, logo, nama kementerian/unit dan teks surat.
4. Domain HTTPS verifikasi yang dimiliki kampus dan kebijakan retensi token/dokumen.
5. Persyaratan proposal, serta tarif resmi penyewaan eksternal Graha. Mahasiswa internal gratis.

## File Fase 6

- Kode: `app/Support/{OfficialPdf,DocumentNumber,PublicDocumentUrl}.php`, `app/Services/Booking/{BookingDocumentService,OfficialDocumentDataFactory,OrganizationApprovalService,PermitService}.php`, `config/sifora.php`, `.env.example`, `routes/public.php`, pratinjau wizard.
- Tes: `tests/Feature/Booking/{OrganizationApprovalWorkflowTest,Phase5DocumentGeneratorTest}.php`, `tests/Unit/DocumentNumberTest.php`.
- Audit dan pratinjau: `scripts/{phase6_config_audit,phase6_browser_test_setup}.php`, `scripts/{phase6_browser_check,phase6_render_pdf}.js`, `scripts/render_phase5_previews.php`, `output/pdf/`, `output/phase6/`.
- Dokumentasi: dokumen ini, `docs/STUDENT_ORGANIZATION_PHASE5.md`, `docs/TEAM_HANDOFF.md`.

## Keputusan kesiapan

**Belum siap untuk uji pengguna nyata menyeluruh atau production.** Jalur mahasiswa gratis dan eksternal berbayar telah dipisahkan, tetapi UI masih bergantung pada CDN; identitas/domain/penomoran resmi belum ditetapkan. Pengujian browser dengan aktor nyata dan PostgreSQL testing terpisah masih perlu dilakukan.
