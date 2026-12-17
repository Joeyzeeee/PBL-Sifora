# Catatan Handoff Tim SIFORA

Dokumen ini menjadi sumber utama untuk membagikan konteks pekerjaan kepada anggota tim. Setiap perubahan yang dikerjakan setelah 7 November 2026 harus ditambahkan ke bagian **Log Perubahan**.

## Aturan pencatatan

Untuk setiap pekerjaan, catat:

1. tanggal dan tujuan perubahan;
2. alasan atau keputusan desain/teknis;
3. branch dan commit terkait;
4. file atau area yang terdampak;
5. pengujian yang dijalankan dan hasilnya;
6. risiko, batasan, atau pekerjaan lanjutan;
7. perubahan database, autentikasi, otorisasi, atau workflow secara eksplisit.

Jangan menyimpan password, token, isi `.env`, data pribadi, atau kredensial lain di dokumen ini.

## Instruksi untuk rekan tim atau AI pendamping

Jika dokumen ini diberikan sebagai konteks prompt, ikuti ketentuan berikut:

1. Baca dokumen ini sampai selesai sebelum mengubah kode.
2. Perlakukan kode pada branch terbaru dan migration yang sudah ada sebagai sumber kebenaran. Screenshot atau mockup hanya menjadi referensi tampilan.
3. Jangan membuat ulang autentikasi, database, role, policy, atau workflow tanpa persetujuan pemilik proyek.
4. Jangan mengubah landing page, login, atau dashboard role lain jika tugas hanya menyebut Admin BAU.
5. Pertahankan pola halaman Admin BAU: **List -> Detail -> Action**.
6. Gunakan layout dan komponen Blade yang sudah tersedia sebelum membuat markup atau komponen baru.
7. Hindari data contoh yang ditulis langsung di Blade. Data operasional harus berasal dari controller/model dan memiliki empty state.
8. Setiap tindakan yang mengubah data wajib memiliki validasi, otorisasi, transaksi bila diperlukan, feedback berhasil/gagal, dan pengujian.
9. Jangan memasukkan perubahan lokal milik anggota lain ke commit tanpa memahami dan mendapat persetujuan.
10. Perbarui dokumen ini dalam commit yang sama dengan implementasi.

Jika terdapat konflik antara permintaan baru dan dokumen ini, hentikan bagian yang berisiko dan konfirmasikan keputusan kepada pemilik proyek. Jangan menebak perubahan database atau aturan bisnis.

## Standar hasil yang harus konsisten

### UI/UX

- Gunakan gaya visual Reksa/SIFORA yang sudah diterapkan: bersih, ringan, hierarki jelas, dan progressive disclosure.
- Sidebar, topbar, spacing, warna status, radius, dan tipografi harus memakai layout/komponen yang tersedia.
- Halaman list berisi maksimal tiga statistik utama, filter yang relevan, tabel/list, pagination, loading/empty/error state.
- Halaman detail mengutamakan ringkasan dan menggunakan tab untuk Berkas serta Riwayat Approval.
- Form tindakan tampil melalui modal/drawer atau area tindakan yang terfokus; jangan memenuhi halaman detail dengan semua form sekaligus.
- Pastikan tampilan desktop dan mobile tetap dapat digunakan.

### Backend dan keamanan

- Gunakan route bernama dan middleware yang sudah ada.
- Hormati policy, role, dan scope pengguna; menyembunyikan tombol bukan pengganti otorisasi server.
- Jangan membuat migration baru jika masalah dapat diselesaikan dengan menyelaraskan kode terhadap schema yang sudah disepakati.
- Jangan mengubah status workflow tanpa memeriksa service, controller, model, migration, dan test terkait.
- Hindari query N+1 dengan eager loading untuk data tabel/detail.

### Git dan kolaborasi

- Satu branch untuk satu tahap atau tujuan yang dapat direview.
- Nama branch yang disarankan: `feature/<area>-<tujuan>` atau `fix/<area>-<masalah>`.
- Jangan commit `.env`, file sementara, repository referensi, atau perubahan di luar scope.
- PR harus menjelaskan tujuan, perubahan, cara menguji, risiko, dan screenshot jika mengubah UI.
- Merge tahap bertingkat sesuai urutan dependensinya.

## Model kerja: prototipe pemilik -> implementasi tim

Pemilik proyek dapat menyelesaikan rancangan atau prototipe secara mandiri terlebih dahulu. Setelah hasilnya stabil, pekerjaan dibagi menjadi paket implementasi untuk dikerjakan rekan pada branch masing-masing.

### Penyimpanan pekerjaan pemilik

- Gunakan branch WIP lokal, misalnya `wip/<area>-prototype`, sebagai tempat utama pekerjaan yang belum siap dibagikan.
- Buat commit checkpoint lokal agar pekerjaan dapat ditelusuri dan dipulihkan.
- Gunakan `git stash` hanya untuk memindahkan konteks sementara atau membersihkan working tree. Stash bersifat lokal, mudah tertumpuk, dan tidak dapat dibagikan melalui GitHub secara langsung.
- Jangan mencampur perubahan yang tidak berhubungan dalam satu stash atau satu commit.

### Ketika prototipe sudah siap dibagi

1. Catat base commit atau commit `main` yang menjadi titik awal bersama.
2. Pecah prototipe menjadi paket tugas yang tidak saling tumpang tindih.
3. Untuk setiap paket, tulis tujuan, perilaku yang diharapkan, file referensi, acceptance criteria, test, dan dependensi.
4. Tentukan file mana yang harus diimplementasikan rekan dan file mana yang hanya menjadi referensi.
5. Setiap rekan membuat branch sendiri dari base commit yang sama.
6. Rekan mengimplementasikan paketnya, memperbarui test, dan menambahkan catatan pada dokumen ini.
7. Pemilik proyek melakukan review integrasi sebelum merge.

### Cara membagikan hasil

Pilih salah satu sesuai tujuan:

- **Hasil harus identik:** bagikan commit/branch dan gunakan cherry-pick, atau kirim patch dari `git format-patch`/`git diff --binary`.
- **Rekan harus mengimplementasikan sendiri:** bagikan spesifikasi tugas Markdown, screenshot, acceptance criteria, dan daftar test. Jangan hanya mengirim file akhir tanpa konteks keputusan.
- **Hanya untuk referensi:** beri label jelas `REFERENCE ONLY` agar file tidak disalin tanpa menyesuaikan arsitektur proyek.

Implementasi independen tidak menjamin kode identik. Kesamaan hasil dijaga melalui acceptance criteria, test otomatis, screenshot pembanding, dan review pemilik proyek.

### Template paket tugas anggota

```md
# Paket Tugas: <judul>

- Pemilik tugas:
- Base commit:
- Branch tujuan:
- Tujuan:
- Di luar scope:
- Dependensi:
- File referensi:
- File yang diperkirakan berubah:
- Perilaku/flow yang diharapkan:
- Acceptance criteria:
- Test wajib:
- Risiko yang harus diperhatikan:
- Status review pemilik:
```

## Checklist sebelum mulai bekerja

- [ ] Sudah membaca `docs/TEAM_HANDOFF.md` sampai selesai.
- [ ] Sudah menjalankan `git status` dan memisahkan perubahan lokal milik anggota lain.
- [ ] Sudah melakukan fetch/pull branch target terbaru.
- [ ] Sudah mengidentifikasi route, controller, model, migration, policy, dan test yang terkait.
- [ ] Sudah memastikan scope halaman/role yang boleh diubah.
- [ ] Sudah membuat branch khusus pekerjaan.

## Definition of Done

Pekerjaan dianggap selesai hanya jika:

- [ ] Implementasi sesuai scope dan tidak merusak role/halaman lain.
- [ ] Tidak ada data operasional hardcoded baru.
- [ ] Validasi dan otorisasi server tersedia untuk operasi tulis.
- [ ] Test yang relevan ditambahkan atau diperbarui dan semuanya lulus.
- [ ] Route dan halaman utama diuji secara manual bila mengubah UI.
- [ ] `git diff` tidak memuat file di luar scope.
- [ ] Entri Log Perubahan pada dokumen ini sudah lengkap.
- [ ] Branch, commit, dan PR dicantumkan setelah tersedia.

## Kondisi proyek saat ini

- Branch utama: `main`.
- Branch prototipe aktif pemilik: `wip/prototype`.
- Base branch prototipe: commit `5228b5c` (merge PR #18/Admin BAU Phase 4).
- Redesign landing page Reksa sudah digabung melalui `feature/reksa-landing`.
- Redesign login Reksa sudah digabung melalui `feature/reksa-login`.
- Redesign Admin BAU read-only Phase 1-4 sudah digabung ke `main`.
- Halaman proses Admin BAU sekarang menggunakan pola **List -> Detail -> Action**. Bagian Action belum diaktifkan karena kontrak backend masih perlu diselaraskan.
- Folder repository referensi lokal `references/reksa` telah dihapus dan tidak termasuk riwayat Git repository utama.

## Ringkasan redesign Admin BAU

### Fondasi layout awal - PR #14

- Merge commit: `d977751`.
- Menyatukan layout, sidebar, dan shell halaman Admin BAU.
- Halaman Admin BAU tidak lagi memiliki sidebar/topbar duplikat.

### Phase 1: komponen UI - PR #15

- Commit fitur: `adc5edd`.
- Merge commit: `35233f2`.
- Menambahkan komponen Blade reusable untuk page header, statistik, badge status, panel, filter, dan empty state.
- Pengujian komponen ditambahkan pada `tests/Feature/AdminUiComponentTest.php`.

### Phase 2: navigasi - PR #16

- Commit fitur: `c527c7e`.
- Merge commit: `6a9a984`.
- Menata navigasi menjadi Pengajuan Peminjaman, Pengelolaan Fasilitas, serta Laporan & Rekap.
- Menambahkan active state dan submenu yang konsisten.

### Phase 3: halaman list - PR #17

- Commit fitur: `dc22d96`.
- Merge commit: `c6ee090`.
- Menambahkan antrean berbasis data untuk Semua Pengajuan, Perlu Verifikasi, Proses Disposisi, dan Monitoring Persetujuan.
- Mendukung pencarian, filter, pagination, statistik ringkas, dan empty state.
- Controller utama: `app/Http/Controllers/Admin/BookingQueueController.php`.
- View utama: `resources/views/admin/bookings/index.blade.php`.

### Phase 4: halaman detail - PR #18

- Commit fitur: `6bb3caf`.
- Merge commit: `5228b5c`.
- Menambahkan detail pengajuan dengan tab Ringkasan, Berkas, dan Riwayat Approval.
- Preview dokumen tidak dimuat otomatis; dokumen diunduh ketika dipilih.
- View utama: `resources/views/admin/bookings/show.blade.php`.

## Risiko backend yang belum diselesaikan

Status setelah prototipe halaman publik dan pengajuan eksternal:

- Keputusan approval pada `ApprovalController` sudah diselaraskan dengan field `note`, `approver_id`, `decided_at`, dan status `revision_required` di branch WIP. Review dan test integrasi pada PostgreSQL masih diperlukan sebelum merge.
- Tahap approval berikutnya sekarang `waiting` sampai tahap sebelumnya disetujui. Perubahan ini memengaruhi query dashboard dan harus diuji dengan data migrasi lama.
- Controller antrean lama menggunakan `deadline`, sedangkan schema menggunakan `deadline_at`.
- Proses verifikasi mencoba mengisi `is_verified`, tetapi kolom tersebut belum tersedia pada schema Booking.
- Model/controller disposisi menggunakan nama atribut berbeda dari schema (`assigned_unit`/`unit_name`, `dispositioned_by`/`assigned_by`, dan `notes`/`note`).
- Revisi yang dikirim ulang melalui `BookingTracker` belum mengaktifkan kembali tahap approval terkait.
- Penerbitan Surat Izin pada `DocumentVerificationController` masih berupa metadata/path placeholder dan belum menulis file PDF asli. PDF permohonan eksternal yang dibuat saat submit adalah dokumen terpisah dan tidak boleh disebut Surat Izin.
- Tarif dan pembayaran eksternal perlu diselaraskan dengan status `awaiting_payment` sebelum Surat Izin dapat diterbitkan.
- Belum ada berkas SOP kampus resmi dalam repository. PDF pada halaman Panduan adalah **panduan aplikasi SIFORA**, bukan SOP yang disahkan kampus.

## Perubahan lokal yang belum menjadi bagian handoff

Saat dokumen ini dibuat, working tree memiliki perubahan lokal pada file berikut:

- `app/Http/Controllers/Auth/LoginController.php`
- `app/Providers/AppServiceProvider.php`
- `database/seeders/DatabaseSeeder.php`
- `phpunit.xml`
- `tests/Feature/Auth/AuthTest.php`

Perubahan tersebut tidak boleh dianggap selesai atau siap dibagikan sampai diperiksa, diuji, dicatat, dan dibuatkan commit tersendiri.

## Log Perubahan

### 7 November 2026 - Membuat dokumentasi handoff tim

- Tujuan: menyediakan satu sumber konteks untuk empat anggota tim yang akan bergabung.
- File: `docs/TEAM_HANDOFF.md`.
- Dampak runtime: tidak ada.
- Database/auth/workflow: tidak berubah.
- Pengujian: tidak diperlukan karena hanya menambahkan dokumentasi.
- Tindak lanjut: semua pekerjaan berikutnya wajib menambahkan entri baru pada bagian ini.

### 7 November 2026 - Menambahkan brief operasional kolaborasi

- Tujuan: memastikan rekan tim dan AI pendamping menghasilkan implementasi yang konsisten.
- Keputusan/alasan: dokumen handoff dipakai sebagai sumber konteks, batasan, standar UI/backend, dan Definition of Done.
- File: `docs/TEAM_HANDOFF.md`.
- Dampak runtime: tidak ada.
- Database/auth/otorisasi/workflow: tidak berubah.
- Pengujian: tidak diperlukan karena hanya mengubah dokumentasi.
- Tindak lanjut: setiap rekan harus menyertakan dokumen ini dalam konteks awal dan memperbaruinya bersama perubahan kode.

### 7 November 2026 - Menetapkan model prototipe pemilik dan implementasi tim

- Tujuan: memungkinkan pemilik menyelesaikan pemikiran/prototipe terlebih dahulu lalu membagi implementasi kepada empat rekan.
- Keputusan/alasan: branch WIP dan commit checkpoint digunakan sebagai penyimpanan utama; stash hanya untuk konteks sementara lokal.
- Alur pembagian: prototipe dipecah menjadi paket tugas dengan base commit, scope, acceptance criteria, test, dan dependensi yang jelas.
- File: `docs/TEAM_HANDOFF.md`.
- Dampak runtime: tidak ada.
- Database/auth/otorisasi/workflow: tidak berubah.
- Pengujian: tidak diperlukan karena hanya mengubah dokumentasi.
- Tindak lanjut: buat dokumen paket tugas terpisah ketika prototipe berikutnya sudah stabil.

### 7 November 2026 - Menetapkan baseline branch prototipe

- Tujuan: memulai penyelesaian project secara mandiri pada branch lokal yang terisolasi.
- Branch: `wip/prototype`.
- Base commit: `5228b5c`.
- Kondisi awal: terdapat perubahan lokal pada LoginController, AppServiceProvider, DatabaseSeeder, konfigurasi PHPUnit, dan AuthTest yang belum diaudit sebagai satu paket pekerjaan.
- Keputusan/alasan: perubahan awal tersebut dipertahankan dan tidak boleh dicampur, dihapus, atau dianggap selesai sebelum diaudit dan diuji.
- File dokumentasi: `docs/TEAM_HANDOFF.md`.
- Dampak runtime dari pencatatan ini: tidak ada.
- Tindak lanjut: audit perubahan lokal sebagai pekerjaan pertama, lalu tentukan apakah menjadi satu paket atau beberapa paket implementasi tim.

### 7 November 2026 - Memisahkan halaman publik dan prototipe pengajuan eksternal

- Tujuan: Beranda menjadi portofolio fasilitas; Panduan memiliki halaman sendiri dengan grid persyaratan, flow, dan PDF; Fasilitas memiliki akses Katalog dan Pinjam; detail fasilitas menampilkan slot hijau/merah; pengajuan eksternal memakai form tiga tahap dan menghasilkan PDF permohonan untuk peninjau.
- Keputusan pemilik: PDF saat submit adalah **formulir permohonan**. Surat Izin dibuat setelah seluruh approval; eksternal default BAU lalu Wadir, dosen pembimbing hanya jika organisasi kampus pendamping dipilih.
- Branch: `wip/prototype`; base commit `5228b5c`; belum dibuat commit/PR.
- Area publik: `routes/public.php`, `SiforaController`, `sifora/index.blade.php`, `public/guide.blade.php`, header/footer publik, detail fasilitas, `landing.css`, `public.css`, dan `FacilityAvailability`.
- Area pengajuan: `BookingCreate`, `BookingDocumentService`, `BookingWorkflowService`, `SimplePdf`, model Booking, migration `2026_11_07_000001_add_partner_organization_to_bookings.php`, `ApprovalController`, `BookingPolicy`, dashboard peninjau, dan view `dashboard/approval-review.blade.php`.
- PDF panduan: dihasilkan dari teks aplikasi oleh `SimplePdf`; tidak mengklaim status SOP resmi. PDF permohonan disimpan pada disk privat sebagai `booking_documents.document_type=application_form` dan tersedia lewat route unduh terotorisasi.
- Keamanan: `partner_organization_id` dipisahkan dari `organization_id` agar anggota organisasi pendamping tidak otomatis mendapat hak pemilik pengajuan eksternal. Tahap approval berikutnya berstatus `waiting` sampai aktif.
- Pengujian awal: 26 test / 185 assertions lulus untuk dashboard, Admin BAU, approval, booking, dan Panduan pada konfigurasi PHPUnit lokal SQLite. Suite katalog lama berbasis PostgreSQL lokal ditandai skipped oleh guard test; visual PDF dan integrasi PostgreSQL masih perlu QA.
- Database: migration baru **belum dijalankan pada database pengguna/produksi**. Jalankan migration pada environment yang tepat setelah review skema dan backup sesuai prosedur tim.
- Batasan: SOP resmi kampus dan format/tanda tangan Surat Izin resmi belum tersedia. Rute verifikasi/disposisi lama juga belum dibenahi.
- Tindak lanjut: lihat `docs/TASK_PACKAGES_PUBLIC_BOOKING.md` untuk pembagian kerja empat rekan. Tambahkan SOP kampus resmi dan format izin yang disahkan, konfigurasi SMTP produksi, dan uji migrasi di PostgreSQL lokal.

### 7 November 2026 - Mengaktifkan email tahap persetujuan dan PDF izin digital

- Tujuan: reviewer aktif menerima email otomatis; pemohon memperoleh Surat Izin PDF terpisah setelah seluruh approval dan pembayaran bila berbayar.
- Keputusan pemilik: semua akun aktif ber-role `leadership` yang memiliki email menerima email tahap Wadir. Email dikirim setelah transaksi commit agar tidak mengarahkan reviewer ke tahap yang gagal tersimpan. Email hanya berisi tautan masuk ke halaman berkas terotorisasi, tanpa lampiran privat. BAU menerima tahap BAU; dosen pendamping yang terhubung dengan organisasi menerima tahap dosen. Gagal kirim dicatat di log dan tidak membatalkan booking.
- File/area: `ApprovalNotificationService`, `ApprovalActionRequired`, `BookingWorkflowService`, `ApprovalController`, `BookingTracker`, `PermitService`, `PaymentWebhookController`, `DocumentVerificationController`, `routes/public.php`, `routes/web.php`, dan test approval/dokumen.
- Alur: tahap setelah tahap aktif berstatus `waiting`; setelah disetujui menjadi `pending`, diberi deadline dan email. Setelah revisi dikirim ulang, PDF permohonan versi baru dibuat dan tahap peminta revisi kembali aktif. Booking dibatalkan tidak dapat diputuskan. Izin digital dibuat sekali saat status `approved`; untuk booking berbayar harus ada payment `paid`.
- PDF: `booking_documents.document_type=application_form` adalah permohonan; `document_type=surat_izin` dan `generated_documents` adalah izin digital. Keduanya tersimpan di disk privat. PDF izin memuat tautan verifikasi publik `/dokumen/verifikasi/{token}`; database hanya menyimpan hash SHA-256 token dan respons publik membatasi data. Konten izin digital masih template teks aplikasi dan perlu disahkan dengan nomor surat, kop, serta tanda tangan kampus sebelum dipakai sebagai surat resmi.
- Konfigurasi: `.env.example` masih `MAIL_MAILER=log`; atur mailer SMTP/layanan email, sender, dan kredensial di environment deployment. Mode `log` hanya menulis email ke log.
- Integrasi pembayaran: webhook dapat menandai booking `awaiting_payment` sebagai `approved` ketika payment terkonfirmasi, tetapi repo belum memiliki alur membuat transaksi/tagihan Midtrans untuk booking baru. Pengajuan berbayar memerlukan modul pembayaran sebelum end-to-end dapat selesai.
- Pengujian: 37 test / 214 assertions lulus untuk dashboard, BAU, approval, booking, Panduan, webhook, dan verifikasi dokumen pada PHPUnit SQLite lokal. Termasuk target email untuk semua akun pimpinan aktif, tahap aktif, larangan approval booking batal, izin tunggal, serta izin berbayar menunggu pelunasan. Pengujian kirim SMTP nyata, rendering PDF visual, dan PostgreSQL lokal masih perlu QA.
- Database: migration partner organization belum dijalankan pada database pengguna. Tidak ada migration tambahan untuk izin/email.

### 7 November 2026 - Menyatukan navigasi halaman publik

- Tujuan: Beranda, Panduan, dan Fasilitas memakai navbar yang sama; empat tautan utama Beranda, Fasilitas, Panduan, dan Lacak selalu terlihat pada desktop dan mobile.
- Keputusan/alasan: komponen `public.partials.header` menjadi satu sumber navbar. Klik Panduan langsung membuka `/panduan`, Fasilitas langsung membuka katalog `/fasilitas`, dan Lacak menuju halaman pelacakan yang memerlukan login. Submenu Katalog/Pinjam tetap tersedia pada Fasilitas desktop; dari mobile, peminjaman dapat dimulai melalui detail fasilitas.
- Tampilan: gaya bar empat tab berbentuk pil dihapus; tautan aktif ditandai garis bawah. Beranda tidak lagi menyimpan markup navbar tersendiri.
- File/area: `resources/views/public/partials/header.blade.php`, `resources/views/sifora/index.blade.php`, `public/assets/sifora/landing.css`, `tests/Feature/PublicGuideTest.php`.
- Pengujian: dua test PublicGuide lulus dengan 23 assertions; respons Beranda, Fasilitas, dan Panduan memuat navbar bersama dan tautan Lacak.
- Database/auth/workflow: tidak berubah. Pengguna yang belum masuk diarahkan ke login oleh route pelacakan yang sudah dilindungi.
- Tindak lanjut: QA visual desktop/mobile pada browser saat pratinjau lokal tersedia; host browser pada sesi ini tidak dapat dibuka.

### 7 November 2026 - Memperbaiki submenu Fasilitas

- Masalah: judul Fasilitas berupa link langsung dan submenu desktop hanya bergantung pada hover; celah antara judul dan menu membuat opsi sulit diklik. Mobile tidak menampilkan submenu.
- Perubahan: Fasilitas sekarang memakai elemen `details/summary` yang terbuka melalui klik atau keyboard pada desktop dan mobile. Saat menu terbuka, pengguna memilih `Katalog Fasilitas` atau `Pinjam Fasilitas`; keduanya menuju route masing-masing. Menu tidak lagi bergantung pada hover dan celah posisi submenu dihilangkan.
- File: `resources/views/public/partials/header.blade.php`, `public/assets/sifora/landing.css`, `tests/Feature/PublicGuideTest.php`.
- Auth: opsi Pinjam menuju route pengajuan yang sudah dilindungi login; pengunjung anonim diarahkan masuk terlebih dahulu.
- Pengujian: test halaman publik memeriksa dua instance menu responsif dan URL kedua opsi di Beranda, Fasilitas, serta Panduan.

### 7 November 2026 - Alur peminjaman tamu eksternal tanpa akun

- Tujuan: pihak eksternal mengajukan dari halaman publik tanpa login/registrasi dan melacak status melalui tautan pribadi; alur internal dan akun eksternal lama tetap berjalan.
- Keputusan pemilik terbaru: **BAU saja, lalu pembayaran** untuk guest. Ketentuan BAU → dosen bila ada pendamping → Wadir pada entri lama hanya berlaku untuk alur akun eksternal lama. PDF saat submit adalah Form Permohonan; Surat Izin final baru terbit setelah BAU dan pembayaran valid pada fasilitas berbayar.
- Branch: `wip/prototype`; belum commit/PR/push. Analisis gap dan kontrak ada di `docs/GUEST_EXTERNAL_DESIGN.md`; `docs/TASK_PACKAGES_PUBLIC_BOOKING.md` diberi catatan prioritas keputusan terbaru.
- Database/model: migration `2026_11_07_000002_create_guest_applicants.php` membuat `bookings.user_id` nullable dan tabel `guest_applicants` dengan token lacak berbentuk hash, kunci submit unik, serta nomor identitas terenkripsi. Rollback ditolak jika masih ada booking guest agar data tidak menjadi yatim.
- Publik: form lima tahap `/peminjaman/eksternal`, cek jadwal server, lampiran privat, PDF permohonan saat submit, halaman `/lacak/{token}`, unduh dokumen bertoken, retry tautan pembayaran, navbar/CTA publik, serta warna kalender hijau/kuning/oranye/merah/hitam. Identitas pengaju lain tidak keluar di kalender. Route publik memakai CSRF, throttle, validasi file, dan token acak 48 karakter; halaman lacak memakai no-store/no-referrer.
- Admin/workflow: pengajuan guest masuk antrean BAU dengan email reviewer aktif. Pengajuan guest pending boleh overlap; saat BAU menyetujui, baris fasilitas dikunci, jadwal diperiksa ulang, satu hold `awaiting_payment` dibuat dengan tenggat 24 jam, dan nominal payment dari tarif server yang dibulatkan ke rupiah penuh untuk Midtrans. Pengajuan pending lain tetap ada. Revisi guest dinonaktifkan karena belum ada alur unggah ulang; BAU dapat menolak dengan alasan.
- Pembayaran: Snap Midtrans dibuat server side. Webhook memeriksa signature, nominal, status, fraud capture, dan event duplikat; hanya webhook sukses dalam hold aktif yang mengubah guest menjadi `approved` dan membuat Surat Izin. Pengecualian CSRF di `bootstrap/app.php` diselaraskan dengan route `/midtrans/webhook` agar callback server Midtrans dapat masuk. Pembayaran yang masuk setelah hold berakhir dicatat `paid_late` untuk rekonsiliasi manual tanpa mengambil kembali slot. Scheduler `sarana:maintenance` mengubah guest yang melewati tenggat menjadi `payment_expired`, menandai pembayaran expired, dan melepas slot. Link pembayaran bisa dibuat ulang dari halaman lacak jika pembuatan pertama gagal.
- File utama: `GuestBookingController`, `GuestBookingService`, `GuestApplicant`, `MidtransSnapService`, `GuestTrackingLink`, `FacilityAvailability`, `ApprovalController`, `PaymentWebhookController`, `BookingDocumentService`, `PermitService`, view/CSS guest, view admin, `routes/public.php`, `routes/console.php`.
- Pengujian: `GuestBookingFlowTest` (5 test, 66 assertion) lulus: submit tanpa akun, dua pending overlap, PDF privat, BAU hold eksklusif, Midtrans harga server, nominal/signature webhook salah, pembayaran final dan idempoten, expiry melepas slot, pembayaran terlambat, serta blok fasilitas. `BookingApplicationTest` (13 test, 62 assertion) lulus setelah menjaga kompatibilitas akun eksternal lama. Suite lengkap `php artisan test`: 93 test, 61 lulus, 32 skipped, 393 assertion; test yang membutuhkan PostgreSQL lokal memang dilewati oleh guard yang sudah ada. Belum ada uji transaksi nyata Midtrans/SMTP atau migrasi PostgreSQL pengguna.
- Operasional: konfigurasi `MIDTRANS_SERVER_KEY`, `MIDTRANS_PRODUCTION`, mailer SMTP, dan scheduler diperlukan pada deployment. `.env.example` menyediakan nama variabel tanpa secret. Migration baru belum dijalankan pada database pengguna/produksi. Format resmi Surat Izin, tanda tangan, dan SOP resmi kampus masih memerlukan keputusan institusi.

### 7 November 2026 - Form tamu tanpa unggah PDF

- Koreksi pemilik: pihak eksternal mengisi identitas, kegiatan/agenda, dan jadwal; saat submit sistem langsung membuat PDF Form Permohonan. Tidak ada kewajiban mengunggah identitas, surat permohonan, proposal, atau PDF lain pada alur tamu. Tahap 4 yang sebelumnya bernama Dokumen adalah interpretasi yang keliru; tahap 4 sekarang Konfirmasi.
- Perubahan UI: form `/peminjaman/eksternal` berisi empat tahap (Identitas, Kegiatan, Jadwal, Konfirmasi); input file dan instruksi unggah dihapus. Halaman berhasil menampilkan tombol **Unduh PDF Form Permohonan**. Panduan web dan PDF menjelaskan alur BAU lalu pembayaran bagi guest.
- Perubahan backend: validasi file serta pemrosesan lampiran di `GuestBookingController`/`GuestBookingService` dihapus. PDF permohonan tetap dibuat secara sinkron di transaksi submit dari data `guest_applicants` dan `bookings`, disimpan privat, dan dapat diunduh melalui token lacak. Bagian Lampiran pada PDF hanya ditampilkan untuk alur akun lama yang memang memiliki lampiran.
- File: `resources/views/public/guest-booking.blade.php`, `guest-track.blade.php`, `guide.blade.php`, `public/assets/sifora/guest.css`, `GuestBookingController`, `GuestBookingService`, `BookingDocumentService`, `SiforaController`, `GuestBookingFlowTest`, `docs/GUEST_EXTERNAL_DESIGN.md`, dan `docs/TASK_PACKAGES_PUBLIC_BOOKING.md`.
- Pengujian: test submit tamu tanpa file, empat tahap tanpa input file, PDF berisi data pemohon/kegiatan, tombol unduh langsung, dan alur jadwal/pembayaran: 7 test / 125 assertion lulus untuk `GuestBookingFlowTest` dan `PublicGuideTest`. Suite lengkap: 93 test, 61 lulus, 32 skipped, 419 assertion. Alur internal dan akun eksternal lama tetap memakai aturan dokumen masing-masing.
- Branch: `wip/prototype`; belum commit/push. Tidak ada migration baru atau perubahan `.env` pada koreksi ini.

### 7 November 2026 - Menerapkan migration guest pada PostgreSQL lokal

- Masalah: submit tahap Konfirmasi gagal dengan `SQLSTATE[23502]` karena `bookings.user_id` di database lokal `sifora_dev` masih `NOT NULL`, sementara alur guest memang menyimpan `user_id = null`.
- Pemeriksaan: `php artisan migrate:status` menunjukkan migration `2026_11_07_000001` dan `2026_11_07_000002` masih Pending. `php artisan migrate --pretend` menunjukkan perubahan skema tambahan tanpa penghapusan tabel/data.
- Tindakan: menjalankan `php artisan migrate --force` pada environment `local` dengan PostgreSQL `sifora_dev`. Keduanya selesai pada batch 3. `bookings.user_id` kini nullable, `bookings.partner_organization_id` tersedia, dan tabel `guest_applicants` dibuat. Tidak ada perubahan `.env`, kode aplikasi, atau migration baru pada perbaikan ini.
- Verifikasi: `migrate:status` menandai keduanya Ran; `db:table bookings` menunjukkan `user_id` nullable; `db:table guest_applicants` menunjukkan tabel dan indeks. Smoke test pada PostgreSQL lokal membuat booking tamu dan PDF permohonan di dalam transaksi lalu me-rollback transaksi dan menghapus PDF uji, sehingga tidak menyisakan pengajuan uji.
- Catatan tim: setiap rekan yang menjalankan branch ini pada database sendiri wajib menjalankan migration yang sama sebelum menguji form guest. Migration ini belum diterapkan pada database lain atau production.

### 8 November 2026 - Form pelacakan dengan kode pengajuan

- Tujuan: pengunjung dapat mengetik kode pengajuan di `/lacak` seperti pelacakan resi, tanpa harus mencari tautan pribadi untuk melihat status umum.
- Keputusan: kode `EXT-YYYYMMDD-XXXXXX` yang sudah dibuat saat submit adalah kode lacak. Kode tampil jelas pada halaman berhasil dan dikirim ke email PIC saat submit. Setelah BAU menyetujui atau menolak, email pembaruan mengirim ulang kode dan tautan ke halaman Lacak. Kode saja hanya menampilkan status umum, fasilitas, dan jadwal; identitas pemohon, PDF, serta tombol pembayaran tetap dilindungi tautan pribadi bertoken.
- Implementasi: `GuestBookingController::trackIndex` menerima `?kode=`, menormalkan huruf kecil, memvalidasi format, dan mencari hanya booking guest; route `/lacak` diberi throttle. `guest-track-index.blade.php` menjadi form pencarian dan hasil status; halaman berhasil menandai kode lacak dan menautkan ke form. `GuestTrackingLink` menjelaskan fungsi kode dan tautan pribadi; `GuestBookingStatusUpdated` mengirim email setelah transaksi keputusan BAU commit.
- File: `GuestBookingController`, `ApprovalController`, `GuestTrackingLink`, `GuestBookingStatusUpdated`, `routes/public.php`, view/CSS lacak, `GuestBookingFlowTest`, `docs/GUEST_EXTERNAL_DESIGN.md`, dan `docs/TASK_PACKAGES_PUBLIC_BOOKING.md`.
- Email lokal: saat implementasi, `mail.default` bernilai `log`; notifikasi tercatat pada log, belum terkirim ke inbox. Untuk pengiriman nyata, konfigurasi mailer SMTP/penyedia email di environment perlu diisi tanpa menyimpan kredensial di repository.
- Branch: `wip/prototype`; belum commit/push. Tidak ada migration atau perubahan `.env` untuk fitur form lacak.

### 8 November 2026 - Menguji email lacak dengan Mailpit lokal

- Keputusan pemilik: gunakan Mailpit untuk uji email lokal. Ini melengkapi catatan mailer `log` pada entri fitur lacak di atas; `.env` lokal sekarang memakai `smtp` ke `127.0.0.1:1025`, tanpa username/password. `.env.example` tetap memakai `log` agar instalasi baru tetap aman sebelum Mailpit dijalankan.
- Instalasi lokal: binari resmi Mailpit v1.32.0 disimpan di `storage/app/mailpit/mailpit.exe` (diabaikan Git), dijalankan tersembunyi dengan SMTP `127.0.0.1:1025` dan UI `http://127.0.0.1:8025`. Basis data Mailpit juga di `storage/app/mailpit` dan tidak masuk Git. Rekan tim harus mengunduh binari serta mengatur `.env` masing-masing sesuai `docs/MAILPIT_LOCAL.md`.
- Verifikasi: Laravel membaca `mail.default=smtp`, host `127.0.0.1`, port `1025`; API kesehatan Mailpit merespons HTTP 200. Notifikasi `GuestTrackingLink` dikirim ke alamat sintetis `mailpit-check@example.test` melalui mailer Laravel dan satu pesan dengan kode uji ditemukan di Mailpit. Skrip uji sementara sudah dihapus.
- Pengujian fitur: `GuestBookingFlowTest` dan `PublicGuideTest` lulus 7 test / 141 assertion. Suite lengkap `php artisan test` lulus 93 test: 61 passed, 32 skipped, 435 assertion. Cakupannya termasuk lookup kode, pembatasan data publik, email submit, dan email keputusan BAU.
- Batasan: Mailpit menangkap email secara lokal, bukan mengirim ke inbox eksternal. Pada deployment, ganti konfigurasi mailer dengan layanan email nyata. Tidak ada perubahan database, commit, atau push pada langkah Mailpit ini.

### 11 November 2026 - Modul Operasional & Maintenance SIFORA

- Tujuan: mengintegrasikan penjadwalan maintenance pasca-peminjaman otomatis, manajemen petugas tanpa akun Laravel & jadwal piket rotasi bulanan/mingguan, pelaporan petugas tanpa login berbasis token ter-hash, serta menu **Operasional & Maintenance** di Dashboard Admin BAU.
- Keputusan/alasan:
  - Memperluas `facilities`, `facility_blocks`, `FacilityAvailability`, dan `BookingValidationService` secara additive & backward-compatible alih-alih menduplikasi tabel blokir fasilitas.
  - Menggunakan `booking_sessions` opsional untuk peminjaman multi-tanggal/berulang agar setiap sesi memiliki maintenance tersendiri tanpa memblokir hari kosong di antaranya.
  - Menyimpan konfigurasi durasi default (`MAINTENANCE_HANDOVER_MINUTES=60`, `MAINTENANCE_DURATION_MINUTES=120`, `MAINTENANCE_SCHEDULE_ON_HOLD=true`) di `config/maintenance.php` dengan override per fasilitas di `facilities` sementara kebijakan final kampus belum dikunci.
  - Memproteksi pelaporan tanpa login menggunakan token acak ter-hash SHA-256 + verifikasi kode petugas & digit HP terdaftar + lockout percobaan gagal + penyimpanan foto privat pada disk `local`.
- Branch: `feat-operational_and_maintenance`; belum commit/push. Tidak ada perubahan `.env`.
- Pengujian dan hasil:
  - `MaintenanceModuleTest` (8 test), `FacilityAdminTest` (3 test), dan `DashboardTest` (5 test): `OK (16 tests, 214 assertions)` (termasuk edit petugas & checklist custom per fasilitas).
  - Verifikasi `php artisan test` di terminal Windows lokal (sebelum tambahan 5 assertion UI checklist/edit petugas): `101 tests, 69 passed, 32 skipped, 543 assertions, 0 failed` (32 *skipped* merupakan `CatalogTestCase` karena `phpunit.xml` memakai SQLite `:memory:` sedangkan test katalog mensyaratkan koneksi `pgsql` lokal).
- File/area terdampak: `config/maintenance.php`, 4 migration `2026_11_11_*`, 10 model maintenance + pembaruan `Facility`, `FacilityBlock`, `Booking`, 5 service `app/Services/Maintenance/*`, `FacilityAvailability`, `BookingValidationService`, `BookingWorkflowService`, `ApprovalController`, `BookingCreate`, `BookingTracker`, `SiforaController`, `DashboardController`, `PublicMaintenanceController`, `Admin\MaintenanceController`, `MaintenanceSeeder`, `DatabaseSeeder`, `routes/public.php`, `routes/dashboard.php`, `dashboard/admin.blade.php`, `bau-navigation.blade.php`, `public/partials/header.blade.php`, `status-badge.blade.php`, view publik & admin maintenance, `MaintenanceModuleTest.php`, dan `docs/maintenance-module.md`.
- Database/auth/otorisasi/workflow:
  - Terdapat 4 migration baru di `database/migrations/2026_11_11_*.php` yang **wajib dijalankan** via `php artisan migrate` pada database lokal `sifora_dev` sebelum menguji fitur maintenance.
  - Opsional untuk lokal/testing: jalankan `php artisan db:seed --class=MaintenanceSeeder` untuk mengisi contoh data petugas & rotasi jadwal piket.
  - Role `bau` mengontrol penuh jadwal, penugasan, dan verifikasi; petugas tanpa login tidak dapat menyelesaikan tugas (`completed`) atau membuka blokir fasilitas.

### 11 November 2026 - Seeder demo Operasional & Maintenance

- Tujuan: menyediakan dataset pengujian terpisah untuk rotasi piket bulanan, tugas pasca-booking, laporan normal/ringan/perbaikan/menunggu BAU, dan verifikasi BAU.
- Audit: migration `2026_11_11_000002` sampai `000004` mendefinisikan sesi booking dan tabel maintenance; model serta relasi yang dipakai telah diperiksa. `MaintenanceSeeder` existing hanya membuat tiga petugas dan tujuh shift. `MaintenanceDemoSeeder` tidak ditambahkan ke `DatabaseSeeder` agar tetap opt-in.
- Branch: `staff_maintenance`; belum commit/push.
- File: `database/seeders/MaintenanceDemoSeeder.php`, `tests/Feature/Maintenance/MaintenanceDemoSeederTest.php`, `docs/maintenance-module.md`, `docs/TEAM_HANDOFF.md`.
- Keamanan: menolak environment selain local/testing; pada local koneksi wajib PostgreSQL `sifora_dev` di `127.0.0.1`, sedangkan testing hanya SQLite `:memory:`. Memeriksa semua tabel sebelum menulis. Tidak membuat/mengubah akun login petugas, fasilitas, token/OTP, atau data production. Membutuhkan dua fasilitas existing, akun BAU aktif, dan pemohon mahasiswa aktif. Tidak ada migration/seeder yang dijalankan pada PostgreSQL dalam pekerjaan ini.
- Data: lima identitas fiktif, shift setiap hari pada bulan berjalan dengan rotasi dua fasilitas, empat booking/sesi/tugas/assignment/laporan, dua temuan, dan satu blokir perbaikan aktif. Kode demo dan pencarian shift stabil untuk idempotensi dalam bulan yang sama; bulan baru menghasilkan paket baru. Tidak ada token akses aktif pada assignment demo.
- Verifikasi: konfigurasi aplikasi dibaca saja dan menunjukkan `local`, `pgsql`, host `127.0.0.1`, database `sifora_dev`. `MaintenanceDemoSeederTest` lulus 3 test / 57 assertion pada SQLite `:memory:`; test menjalankan seeder dua kali, memeriksa rotasi, relasi FK, status laporan dan blokir perbaikan, tanpa duplikasi, transisi verifikasi BAU, dan penolakan environment production. Bersama `MaintenanceModuleTest` (termasuk pelaporan melalui token sementara dalam test), hasilnya 12 test / 191 assertion lulus. Kedua file PHP baru lulus `php -l`.
- Perintah bagi pemilik setelah skema tersedia: `php artisan db:seed --class=MaintenanceDemoSeeder`. Langkah pemeriksaan dan batasan ada di `docs/maintenance-module.md` bagian 8. Seeder belum dieksekusi terhadap `sifora_dev` sesuai instruksi pemilik.

### 12 November 2026 - Mengaktifkan katalog fasilitas Admin BAU

- Tujuan: mengganti halaman `admin.fasilitas` yang masih berisi empat baris contoh, metrik statis, dan tombol tanpa aksi dengan katalog fasilitas dari database.
- Branch: `staff_maintenance`; belum commit/push. Perubahan seeder maintenance dari pekerjaan sebelumnya tetap dipertahankan.
- Implementasi: route `admin.fasilitas` kini memakai `Admin\FacilityCatalogController`. Halaman menampilkan hitungan status, pencarian nama/kode/lokasi, filter kategori/status/eksternal/kapasitas, tampilan tabel atau kartu, pagination, dan CSV inventaris. Tombol tambah kategori, tambah fasilitas, edit spesifikasi/kapasitas/status/tarif, unggah gambar utama, blokir slot manual, lepas blokir manual, detail publik, dan kalender tersambung ke route nyata. Label “Atur Kuota Peminjaman” statis dihapus karena tidak ada kolom kuota; kapasitas dikelola lewat form fasilitas.
- Otorisasi dan data: semua route mutasi berada di grup `auth`, `account.ready`, `role:bau`; validasi memakai kolom `facilities`, `facility_images`, dan `facility_blocks` yang ada. Kode fasilitas dinormalisasi huruf besar dan harus unik. Blokir manual dibuat melalui `MaintenanceSchedulingService` agar audit tercatat; pelepasan hanya diizinkan untuk blokir manual tanpa tugas maintenance. Ekspor CSV membatasi nilai teks yang dapat ditafsirkan sebagai formula spreadsheet.
- File: `routes/dashboard.php`, `app/Http/Controllers/Admin/FacilityCatalogController.php`, `resources/views/sifora/admin-fasilitas.blade.php`, `resources/views/sifora/partials/facility-form.blade.php`, `resources/views/sifora/partials/facility-actions.blade.php`, `tests/Feature/FacilityCatalogAdminTest.php`, `docs/TEAM_HANDOFF.md`.
- Pengujian: `FacilityCatalogAdminTest` dan `FacilityAdminTest` lulus 6 test / 123 assertion sebelum pemeriksaan suite lengkap. `php artisan test` lulus 108 test: 76 passed, 32 skipped, 678 assertion; `git diff --check` bersih. Test baru memeriksa create/edit/filter/CSV, upload gambar utama, blokir/lepas, validasi tarif, dan larangan akses non-BAU. Test berjalan pada SQLite `:memory:`; tidak ada migration/seeder atau perubahan data PostgreSQL lokal dalam pekerjaan ini.
- Batasan: gambar yang tersimpan pada disk `public` memerlukan tautan storage publik pada instalasi yang menampilkan foto. Data fasilitas/status existing yang tidak memakai nilai `available`, `maintenance`, atau `inactive` tetap terlihat dengan label asli dan dapat dinormalisasi saat diedit.

### 12 November 2026 - Mempermudah input tarif sewa fasilitas

- Masalah: field tarif sewa pada form fasilitas dimulai dari `0.00` dan bertipe angka desimal; mengetik `1000000` membingungkan. Nilai juga tersimpan kembali sebagai nol bila opsi “Fasilitas berbayar” belum dicentang.
- Perubahan: input tarif sekarang kosong untuk fasilitas gratis, memakai papan ketik numerik, dan menampilkan pemisah ribuan Indonesia saat diketik (`1000000` menjadi `1.000.000`). Server menerima angka polos maupun format bertitik dan menyimpannya sebagai rupiah bulat. Status `requires_payment` ditentukan dari tarif positif; kotak centang berbayar dihapus agar tidak ada dua nilai yang bertentangan. Kosong atau nol berarti gratis. Validasi menolak format rusak dan tarif melebihi batas kolom database.
- File: `resources/views/sifora/partials/facility-form.blade.php`, `app/Http/Controllers/Admin/FacilityCatalogController.php`, `tests/Feature/FacilityCatalogAdminTest.php`, `docs/TEAM_HANDOFF.md`.
- Pengujian: `FacilityCatalogAdminTest` dan `FacilityAdminTest` lulus 7 test / 139 assertion pada SQLite `:memory:`. Test baru memastikan input awal tidak menampilkan `0.00`, nilai `1000000` tersimpan menjadi `1000000.00` dan otomatis berbayar, tampilan edit menjadi `1.000.000`, format `2.500.000` tersimpan benar, serta format salah ditolak. Tidak ada perubahan skema atau data PostgreSQL lokal; belum commit/push.

### 12 November 2026 - Sinkronisasi dashboard per role dan approval Wadir II untuk tamu

- Tujuan: menyamakan UI dashboard Dosen Pembina dan Pimpinan dengan komponen dashboard Admin BAU serta mengubah alur tamu eksternal menjadi BAU → Wadir II → tagihan/pembayaran → Surat Izin.
- Branch: `flow_approval`; belum commit/push. Perubahan dokumen maintenance yang sudah ada sebelum pekerjaan ini dipertahankan.
- Audit: `layouts.dashboard` sudah menjadi shell bersama untuk sidebar/topbar/logo/font/tema; view dosen dan pimpinan masih menggandakan header, statistik, tabel, badge, dan empty state. Antrean pimpinan semula memakai fallback semua booking `under_review`; statistik keputusan menghitung seluruh booking, bukan keputusan akun. Antrean dosen memasukkan booking sebelum tahap advisor aktif. Guest baru semula hanya memiliki tahap BAU sehingga approval BAU langsung membuat payment.
- UI: view dosen/pimpinan memakai `x-admin.page-header`, `stat-card`, `panel`, `status-badge`, dan `empty-state`. Antrean dosen memerlukan tahap advisor pending aktif dan organisasi miliknya; antrean pimpinan memerlukan tahap leadership pending aktif. Riwayat keputusan pimpinan dan dosen berasal dari `approver_id` akun sendiri. Statistik BAU menghitung tahap BAU aktif. Detail approval menampilkan catatan BAU, identitas pengambil keputusan, riwayat status, tarif, konflik jadwal, dan konfirmasi sebelum submit.
- Workflow: `GuestBookingService` membuat BAU pending dan leadership waiting. Approval BAU mengaktifkan Wadir II, memberi status `under_review`, dan mengirim email pembaruan; belum ada invoice/payment. Wadir II dapat memutuskan hanya jika BAU approved. Persetujuan Wadir II membuat payment/hold pada booking berbayar; penolakan tidak membuat payment. `preparePayment` dan webhook memeriksa persetujuan BAU serta Wadir II sebelum pembayaran guest diproses. PDF Surat Izin tetap memakai pemeriksaan semua approval selesai dan pembayaran valid. Guest lama yang masih BAU-only mendapat tahap Wadir II ketika BAU memutuskan; data historis tidak diubah.
- Keamanan/scope: `BookingPolicy` membatasi akses pimpinan ke approval aktif atau yang diputuskan sendiri. Dosen tidak dapat melihat atau memproses guest tanpa akun. Alur akun eksternal lama yang punya pendamping organisasi tetap melibatkan advisor sesuai workflow existing; ini pengecualian yang disengaja agar fiturnya tidak putus. Kode lacak umum tetap hanya mengungkap status/fasilitas/jadwal; dokumen dan pembayaran memakai token pribadi. **Keputusan pemilik 12 November 2026:** semua akun `leadership` aktif boleh memutuskan tahap Wadir II; akun yang memiliki email menerima notifikasi saat tahap aktif. Middleware `account.ready` membatasi akses halaman dan aksi approval bagi akun tidak aktif. Belum ada role Wadir II khusus.
- File utama: `app/Http/Controllers/{DashboardController,ApprovalController,GuestBookingController,PaymentWebhookController}.php`, `app/Services/Booking/GuestBookingService.php`, `app/Policies/BookingPolicy.php`, `app/Notifications/GuestBookingStatusUpdated.php`, `resources/views/dashboard/{advisor,leadership,approval-review}.blade.php`, `resources/views/public/{guest-track,guest-track-index}.blade.php`, `tests/Feature/{GuestBookingFlowTest,Auth/DashboardTest}.php`, `docs/{GUEST_EXTERNAL_DESIGN,TASK_PACKAGES_PUBLIC_BOOKING,TEAM_HANDOFF}.md`.
- Tes: `php artisan test` pada SQLite `:memory:` lulus 79 tes, 32 skipped, 734 assertion. Tes tambahan meliputi Wadir tidak dapat melihat/memutuskan sebelum BAU, tidak ada invoice sebelum Wadir atau setelah ditolak, dan guest pending lama dengan BAU-only. `git diff --check` serta syntax check controller/policy bersih. Tidak ada migration/seeder atau operasi database PostgreSQL dijalankan.
- Tindak lanjut: pengajuan historis yang sudah `awaiting_payment` sebelum perubahan ini tidak dibatalkan otomatis; tinjau secara manual sebelum penerapan aturan baru pada data existing. Format Surat Izin digital masih perlu disahkan sebagai dokumen resmi kampus.

### 12 November 2026 - Invoice Graha eksternal, tarif harian, email, dan tracking privat

- Tujuan: melengkapi alur tamu Graha sampai invoice otomatis, email invoice, PDF privat, dan pembayaran Midtrans setelah BAU serta Wadir II menyetujui.
- Branch: `flow_approval`; belum commit/push. Seluruh perubahan dari pekerjaan sebelumnya dan dokumen maintenance yang sudah ada dipertahankan.
- Audit: sebelumnya `payments` dan Midtrans sudah ada, tetapi belum ada invoice atau riwayat tarif resmi; `facilities.rental_price` adalah satu nominal tanpa versi. Form tamu memilih semua fasilitas eksternal, hanya satu tanggal, email hanya divalidasi format, dan BAU belum dapat meminta revisi tamu. Tracking publik berbasis kode sengaja hanya menampilkan status umum; tracking bertoken memberi akses privat.
- Skema baru: `facility_daily_rates` menyimpan proposal BAU, persetujuan Pimpinan, tarif, serta tanggal berlaku; `rental_invoices` menyimpan nomor unik, approval Wadir, booking, versi tarif, hari unik, snapshot tarif/total, payment, status, waktu terbit/jatuh tempo/bayar, pengirim, status email, PDF privat, dan pembatalan. `guest_applicants` mendapat hash token verifikasi email sekali pakai, batas dua hari, waktu verifikasi, dan batas berlaku tautan lacak privat. FK dan unique index menjaga relasi/idempotensi. Tidak ada data existing yang dihapus atau diubah oleh migration.
- Tarif dan jadwal: kode Graha ditentukan oleh `SIFORA_GRAHA_FACILITY_CODE` (default `GRH-01`; cocokkan dengan data fasilitas lokal). BAU mengusulkan tarif di katalog; semua akun `leadership` aktif boleh mengesahkan/menolak di dashboard. Invoice memakai tarif approved terbaru dengan `effective_date` tidak melewati tanggal penerbitan; jika belum ada atau nol, keputusan Wadir ditolak validasi dan invoice/payment tidak dibuat. Form tamu mendukung 1–30 tanggal berturut-turut, jam sama setiap hari, menyimpan sesi valid; tanggal lokal unik dihitung satu kali walau ada beberapa sesi di tanggal tersebut. `facilities.rental_price` hanya estimasi katalog, snapshot invoice tidak berubah bila tarif berikutnya diperbarui.
- Workflow: submit membuat PDF Form Permohonan, kode/token lacak, dan tahap BAU pending. BAU dapat setujui, tolak, atau minta revisi. Revisi lewat token pribadi menyimpan PDF/approval lama, menambah siklus BAU→Wadir baru, dan memverifikasi ulang email bila berubah. Persetujuan Wadir menghasilkan invoice dan payment secara atomik; penolakan tidak membuat tagihan. Approval diulang tidak membuat invoice ganda. BAU dapat void invoice belum dibayar dengan alasan, menyimpan riwayat dan melepas hold; invoice lunas tidak dapat diubah. Surat Izin tetap terbit hanya setelah approval siklus terakhir dan webhook pembayaran valid.
- Email: submit mengirim tautan verifikasi email sekali pakai dan tautan lacak pribadi. Job invoice dijadwalkan sesudah commit, membuat PDF pada storage `local` privat, kemudian mengirim Mailable HTML + plain text ke alamat yang telah diverifikasi. Status `pending`, `waiting_verification`, `failed`, atau `sent` terlihat di detail BAU; tombol kirim ulang untuk kegagalan tidak membuat invoice baru. Job mencoba ulang hingga tiga kali. Pada queue database, worker harus berjalan; pada testing queue `sync` dengan `Mail::fake`.
- Akses dan pembayaran: halaman `/lacak?kode=...` tetap tanpa nominal, invoice, PDF, atau tombol bayar. Token lacak pribadi baru berlaku 90 hari; `/lacak` menyediakan penggantian tautan melalui kode dan email terdaftar, dengan jawaban generik dan throttle. Penggantian menimpa hash token lama sehingga tautan lama dicabut. Revisi yang mengganti email juga merotasi token dan mengirim tautan baru ke email tersebut. Token historis yang dibuat sebelum migration memiliki expiry `null` agar akses lama tidak putus; BAU perlu menentukan kebijakan masa berlaku untuk data historis. Email invoice memakai URL signed yang kedaluwarsa. Unduhan PDF dan aksi bayar memerlukan token/signed URL serta validasi server. Tombol bayar hanya untuk invoice `issued`, belum jatuh tempo, payment pending, dan booking `awaiting_payment`. Midtrans Snap memakai nominal invoice/payment; webhook bertanda tangan mengubah status invoice menjadi paid/expired, dan pembayaran terlambat perlu rekonsiliasi. Tidak ada key Midtrans pada frontend.
- File utama: migration `2026_11_12_000001_create_graha_rates_and_invoices.php` dan `2026_11_12_000002_add_guest_tracking_expiry.php`; model `FacilityDailyRate`, `RentalInvoice`; service `GrahaInvoiceService`, `GuestBookingRevisionService`, `GuestBookingWindows`; controller `GrahaRateController`, `GuestInvoiceController`; notifikasi `GuestTrackingLinkRenewed`; job `SendGuestInvoiceEmail`; Mailable dan view `emails/guest-invoice*`; route publik/dashboard; view form, tracking, invoice, fasilitas, dashboard; test `GrahaInvoiceFlowTest` dan `GuestBookingFlowTest`.
- Uji lokal: sebelum migration, `.env` diverifikasi `APP_ENV=local`, `DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1`, dan `DB_DATABASE=sifora_dev`; `git status` diperiksa; Graha existing berkode `GRH-01`. Hanya dua migration tambahan `php artisan migrate --path=database/migrations/2026_11_12_000001_create_graha_rates_and_invoices.php` dan `php artisan migrate --path=database/migrations/2026_11_12_000002_add_guest_tracking_expiry.php` dijalankan pada PostgreSQL lokal; `php artisan migrate:status` menunjukkan keduanya `Ran` pada batch 5 dan 6. Tidak ada seeder, reset database, perubahan `.env`, email nyata, atau operasi Supabase/production. `.env.example` tetap default `MAIL_MAILER=log`; untuk Mailpit lokal set SMTP pada `.env` pribadi dengan host `127.0.0.1` dan port Mailpit yang dipakai (contoh `1025`), lalu jalankan worker bila `QUEUE_CONNECTION=database`. Jangan gunakan alamat pemohon asli untuk percobaan.
- Pengujian dan batasan: tes otomatis memakai SQLite `:memory:` dan fakes; `GrahaInvoiceFlowTest` lulus 9 tes, 105 assertion; `php artisan test --stop-on-failure` lulus 120 tes (88 passed, 32 skipped, 840 assertion); `git diff --check` bersih. Migration sudah diaplikasikan ke `sifora_dev`, tetapi belum ada transaksi sandbox Midtrans atau email Mailpit end-to-end. Invoice historis untuk booking yang sudah `awaiting_payment` sebelum fitur ini tidak dibuat otomatis dan perlu keputusan BAU/manual. Format PDF invoice dan Surat Izin masih perlu pengesahan administrasi kampus. Tarif resmi harian belum diisi otomatis; BAU harus mengusulkan dan leadership aktif mengesahkan sebelum Wadir dapat menerbitkan invoice. Kode Graha `GRH-01` perlu dicocokkan kembali di lingkungan deployment.

### 13 November 2026 - Debug invoice, email, tracking, dan Midtrans Sandbox

- Branch `main`; awal pekerjaan `git status` bersih. Perubahan berikutnya masih lokal dan belum commit/push. Tidak ada migration, seeder, reset, perubahan status pembayaran langsung, atau akses Supabase production.
- Audit PostgreSQL lokal terverifikasi `APP_ENV=local`, host `127.0.0.1`, database `sifora_dev`. `EXT-20261113-HSPBPI` adalah guest Graha `GRH-01` pada 27 November 2026 pukul 08.00–11.00 WIB. BAU dan leadership sudah `approved`. Invoice `INV-2026-EXT-20261113-HSPBPI` **sudah ada**: `issued`, satu hari × Rp1.000.000, total Rp1.000.000, jatuh tempo 14 November 2026 pukul 08.25 WIB; PDF privat ada. Payment `pending`, `redirect_url` belum ada; tidak ada jobs/failed_jobs tertunda. Status email `waiting_verification` karena `email_verified_at` kosong.
- Akar tampilan: halaman `/lacak?kode=...` memang hanya menampilkan status umum, sehingga tidak menampilkan invoice atau tombol bayar. Tautan pribadi `/lacak/{token}` menampilkan invoice. Kartu invoice kini menampilkan waktu terbit, status pembayaran, dan tombol PDF hanya bila berkas ada. Halaman kode menjelaskan bahwa invoice sudah terbit dan mengarahkan pengguna meminta tautan pribadi.
- Akar email: log lokal pada 13 November pukul 08.19 dan 08.25 menunjukkan koneksi SMTP `127.0.0.1:1025` ditolak karena Mailpit tidak berjalan. Tautan verifikasi awal tidak sampai; email invoice sengaja ditahan sampai alamat PIC terverifikasi. Form permintaan tautan sekarang menampilkan input email PIC jelas, memutar token lacak, dan menerbitkan ulang tautan verifikasi bila perlu. Respons publik bersifat generik dan tidak menyatakan email sudah terkirim ketika SMTP gagal. Mailpit lokal dihidupkan; pesan uji hanya ke `mailpit-debug@example.test` diterima di UI Mailpit. Tidak ada email percobaan ke alamat pemohon pengajuan tersebut. Worker queue lokal dimulai untuk memproses job berikutnya.
- Akar checkout: log pukul 08.25 menunjukkan cURL error 60 ke Snap Sandbox; PHP lokal belum punya CA bundle. Bundle resmi curl disimpan di `storage/app/certs/cacert.pem` (diabaikan Git), SHA-256 cocok dengan sumber resmi; `.env` lokal diberi `MIDTRANS_CA_BUNDLE` serta `MIDTRANS_PRODUCTION=false`, lalu config cache dibersihkan. Uji TLS PHP ke host Midtrans Sandbox menghasilkan `curl_errno=0` dengan verifikasi sertifikat aktif. `.env` masih berisi **Production Server Key**; nilai kunci tidak dicetak atau diubah. `MidtransEnvironment` sekarang menolak kombinasi Production Key + Sandbox, juga Sandbox Key + Production. Karena itu tidak ada checkout atau webhook Sandbox nyata; pemilik harus mengganti key lokal dengan **Server Key Sandbox** dari dashboard Midtrans, tanpa mengirimnya ke chat. Lihat `docs/MIDTRANS_SANDBOX_LOCAL.md`.
- Pemulihan BAU: tombol **Pulihkan Invoice yang Hilang** hanya tersedia bagi guest Graha lama berstatus `awaiting_payment` dengan masa berlaku aktif, approval BAU/Wadir valid, dan tanpa invoice/payment. Aksi terkunci dalam transaksi, menerbitkan satu invoice melalui service existing, menyimpan audit log, dan menolak percobaan kedua. Pengajuan `EXT-20261113-HSPBPI` tidak memenuhi kondisi pemulihan karena invoicenya sudah ada.
- Keamanan: log performa lokal sebelumnya mencatat path mentah termasuk token Lacak. `AppServiceProvider` kini hanya mencatat nama route agar token baru tidak masuk log. Log lama tidak dihapus; pemohon perlu mengganti tautan melalui form sebelum menggunakan lagi.
- File: `GuestBookingController`, `GuestInvoiceController`, `PaymentWebhookController`, `GuestTrackingLinkRenewed`, `GrahaInvoiceService`, `MidtransSnapService`, `MidtransEnvironment`, `AppServiceProvider`, `config/services.php`, `.env.example`, route BAU, view Lacak/invoice/BAU, `guest.css`, `docs/MAILPIT_LOCAL.md`, `docs/MIDTRANS_SANDBOX_LOCAL.md`, dan `GrahaInvoiceFlowTest`. `.env` lokal diubah hanya untuk dua variabel Midtrans nonrahasia; tidak masuk Git.
- Pengujian: `GrahaInvoiceFlowTest` 13 lulus / 135 assertion. Suite `php artisan test --stop-on-failure` 124 total, 92 lulus, 32 skipped, 870 assertion. `git diff --check` bersih. Checkout Snap diuji dengan HTTP fake, URL Sandbox, invoice valid/kedaluwarsa, guard kunci, dan webhook sintetis dalam tes existing. Pengujian nyata menunggu Server Key Sandbox dan tunnel HTTPS untuk webhook.

### 14 November 2026 - Audit operasional dan input manual tanpa data demo

- Tujuan: menyiapkan pengujian end-to-end menggunakan data yang dimasukkan pengguna melalui website, bukan seeder atau mockup. Branch `main`; perubahan lokal invoice/Midtrans dari awal pekerjaan tetap dipertahankan; belum commit/push.
- Audit ditulis **sebelum implementasi** di `docs/OPERATIONAL_AUDIT_2026-11-14.md`. Pembacaan PostgreSQL lokal `sifora_dev`/`127.0.0.1` menunjukkan 11 akun bernama Demo, 4 fasilitas (1 kode `DEMO-%`), 1 organisasi Demo, 4 booking, 1 invoice, 1 tarif harian, 3 tugas maintenance, 0 petugas/shift/laporan. Semua data tetap utuh; pemilik meninjau data terindikasi demo sebelum keputusan penghapusan.
- `DatabaseSeeder` sekarang tidak membuat data. `MaintenanceSeeder` dan `MaintenanceDemoSeeder` hanya boleh di automated test `APP_ENV=testing` + SQLite `:memory:`. Fixture test tetap ada. README dan dokumen maintenance diperbarui.
- BAU kini dapat membuat/mengubah/menonaktifkan akun internal, mengatur role Spatie, reset kata sandi awal, membuat/mengubah organisasi, menetapkan dosen pembina, menambah dan menonaktifkan anggota. Semua endpoint berada di `auth` + `account.ready` + `role:bau`. Tidak ada registrasi admin publik. Akun sendiri tidak dapat mencabut akses BAU; BAU aktif terakhir juga dilindungi. Password tidak dikirim otomatis melalui email dan wajib diganti pada login pertama.
- Perintah `sifora:bootstrap-bau` hanya untuk inisialisasi satu BAU pertama pada PostgreSQL development lokal, memakai prompt kata sandi tersembunyi. Perintah bootstrap lama yang mencetak password ke terminal dihapus. Perintah ini **tidak dijalankan** dalam pekerjaan ini.
- Menu Laporan BAU kini memakai query booking/fasilitas/invoice/payment/maintenance nyata, dengan filter tanggal pengajuan dan empty state. Route verifikasi dokumen lama yang mockup diganti form kode yang mengarah ke verifikasi database. Route Surat Izin lama diarahkan ke tracking yang sebenarnya. Template mockup lama masih tersimpan sebagai referensi, bukan jalur aktif yang diubah ini.
- Maintenance baru dijadwalkan hanya ketika booking `approved`, bukan `awaiting_payment`; booking yang menunggu bayar tetap menahan slot melalui aturan ketersediaan. Test disesuaikan untuk membuktikan tugas muncul setelah konfirmasi.
- Email perubahan status BAU/Wadir dan webhook pembayaran kini hanya dikirim ke email PIC **yang sudah terverifikasi** setelah commit. Email pembayaran menyebut ketersediaan Surat Izin bila PDF berhasil terbit. Tidak ada email dikirim pada audit/implementasi. Gangguan pengiriman tercatat melalui exception reporting; **belum ada status pengiriman/retry khusus untuk email pembayaran**.
- Berkas utama: `app/Http/Controllers/Admin/{AccountController,OrganizationController,ReportController}.php`, `app/Console/Commands/BootstrapBauAccount.php`, `app/Notifications/GuestPaymentConfirmed.php`, route publik/dashboard/console/web, view admin akun/organisasi/laporan dan verifikasi publik, seeder, konfigurasi/service maintenance, webhook, README, dokumen audit/checklist/handoff, serta test master data/guest/maintenance.
- Uji: `php artisan test --stop-on-failure` memakai SQLite `:memory:` lulus **128 total, 96 passed, 32 skipped, 900 assertions**. Tidak ada migration, seeder, query tulis PostgreSQL lokal, transaksi Midtrans nyata, pengiriman email ke alamat pemohon, atau perubahan Supabase production. Skenario manual ada di `docs/MANUAL_E2E_NO_DEMO.md`.
- Tindak lanjut: jalankan checklist manual dengan data pemilik; pasang Server/Client Key Sandbox secara privat (key lokal saat audit masih Production sehingga guard memblokir Sandbox); konfirmasi kebijakan kampus untuk Surat Izin, SLA, jatuh tempo invoice, durasi maintenance, dan kontak resmi. Periksa pula halaman lama yang masih menyimpan mockup tetapi tidak dipakai dalam jalur yang diubah. UI belum diuji visual langsung di browser pada pekerjaan ini.

### 14 November 2026 - Halaman edit katalog dan penghapusan fasilitas BAU

- Tujuan: memisahkan tampilan edit dari ringkasan/daftar katalog dan menyediakan tindakan Hapus fasilitas.
- Halaman `/admin/fasilitas?edit=KODE` kini memuat data fasilitas serta kategori untuk form edit saja. Empat kartu statistik, ekspor, tombol tambah, filter, dan daftar fasilitas tidak di-query maupun ditampilkan. Tautan kembali menuju katalog. Form edit tetap memuat tarif resmi Graha, gambar, dan blokir manual yang merupakan pengaturan fasilitas terkait.
- Aksi `DELETE /admin/fasilitas/{facility}` (`admin.fasilitas.destroy`) berada di grup `auth`, `account.ready`, `role:bau`; tombol Hapus ada di tabel/kartu katalog dan halaman edit, dengan konfirmasi pengguna. Controller mengunci baris fasilitas dan menolak penghapusan bila ada booking, tarif harian resmi, tugas/piket maintenance, blokir, atau workflow yang mengacu ke fasilitas. Pesan mengarahkan BAU memilih status Nonaktif agar riwayat tetap terjaga. Fasilitas tanpa riwayat boleh dihapus; gambar publiknya dibersihkan dan tindakan dicatat di `activity_logs`.
- File: `app/Http/Controllers/Admin/FacilityCatalogController.php`, `routes/dashboard.php`, `resources/views/sifora/admin-fasilitas.blade.php`, `resources/views/sifora/partials/facility-actions.blade.php`, `tests/Feature/FacilityCatalogAdminTest.php`, `docs/TEAM_HANDOFF.md`.
- Verifikasi: `FacilityCatalogAdminTest` lulus 7 tes / 89 assertion; seluruh suite lulus 131 total, 99 passed, 32 skipped, 924 assertion pada SQLite `:memory:`. Blade berhasil dikompilasi, route DELETE terdaftar, dan `git diff --check` bersih. Tes mencakup tampilan edit tanpa katalog, hapus fasilitas/gambar yang belum dipakai, penolakan fasilitas dengan booking, dan larangan role non-BAU. Tidak ada penghapusan data PostgreSQL lokal, migration, commit, atau push pada pekerjaan ini.
- Batasan: fasilitas yang pernah memiliki blokir atau tarif tetap perlu dinonaktifkan walau catatan tersebut sudah tidak aktif. Bila pembersihan file gambar gagal setelah database terhapus, kegagalannya dilaporkan melalui exception reporting untuk pembersihan manual.

### 14 November 2026 - Sidebar BAU, petugas, piket, dan pemulihan blokir historis

- Tujuan: membuat Admin BAU dapat mendaftarkan petugas sendiri, mengatur piket, menugaskan maintenance, serta menawarkan kembali slot yang hanya tertahan bug tugas dari booking belum dibayar. Spesifikasi lengkap dan temuan sebelum implementasi ada di `docs/BAU_MAINTENANCE_AUDIT_2026-11-14.md`.
- Branch: `main` lokal dengan banyak perubahan pekerjaan sebelumnya yang belum commit/push. Perubahan tersebut dipertahankan. Tidak ada migration, seeder operasional, commit, atau push pada pekerjaan ini.
- Audit PostgreSQL lokal `APP_ENV=local`, `127.0.0.1/sifora_dev` dilakukan dengan query baca saja: 0 petugas, 0 piket, 4 blokir aktif dari dua tugas pasca booking lama. Tugas `MNT-20261112-JHQAU` (`GRH-01`) dan `MNT-20261111-SDFTG` (`DEMO-AULA-01`) berstatus `scheduled`/`unassigned`, terikat booking `awaiting_payment` yang melewati tenggat. Blokir fisiknya berakhir 12–13 November; query tugas terbuka sebelumnya menahan seluruh tanggal baru. Booking aktif/laporan belum diverifikasi tetap memblokir.
- Master petugas: halaman `/admin/operasional-maintenance/petugas` berisi tambah, daftar, detail, edit, aktivasi/nonaktivasi, dan riwayat penugasan. Kode petugas dinormalisasi dan unik; identitas tetap ada ketika dinonaktifkan. Tidak ada akun Laravel yang dibuat. Form petugas dipisahkan dari halaman piket; piket tetap memvalidasi petugas aktif dan konflik per shift. Riwayat rotasi tersedia pada halaman piket. Petugas dapat berpindah fasilitas tiap hari/shift.
- Penugasan: detail tugas menampilkan petugas aktif dengan prioritas piket yang menutup seluruh durasi, penjelasan untuk petugas di luar piket, serta alasan konflik yang membuat opsi tidak dapat dipilih. Tanpa petugas, ada empty state dan tautan Tambah Petugas. Penugasan manual di luar piket mensyaratkan alasan BAU dan tetap menolak jadwal petugas yang bentrok dengan piket atau tugas lain. Petugas nonaktif tidak dapat menerima tugas baru.
- Availability: `FacilityAvailability` konsisten mengecualikan hanya tugas lama `post_booking` yang belum pernah ditugaskan/dilaporkan, tanpa safety hold, dengan booking batal/ditolak/kedaluwarsa atau `awaiting_payment` lewat tenggat. Aturan berlaku pada query fasilitas, alasan, slot harian, dan status ringkas. Tugas dari booking sah, maintenance belum diverifikasi, blokir aktif yang beririsan, serta booking terkonfirmasi tetap menahan slot. Fasilitas master nonaktif dinyatakan nonaktif dan tidak ditawarkan.
- Review BAU: Kalender Fasilitas menampilkan daftar blokir aktif terpaginasikan dengan alasan, waktu, status kedaluwarsa, tugas, dan booking. Kandidat pemulihan diberi tanda. Aksi per tugas memeriksa ulang status dalam transaksi, meminta alasan, membatalkan hanya tugas tidak valid itu, melepas blokir terkait, serta mencatat `maintenance_status_histories` dan `activity_logs`; booking tidak diubah. Blokir standalone/selesai juga memerlukan alasan untuk dilepas. **Tidak ada blokir lokal yang dilepas oleh Codex.** BAU perlu meninjau kandidat di UI.
- Sidebar: menu BAU dikelompokkan Utama/Fasilitas/Penyewaan Graha/Pengelolaan, label dipersingkat, kalender duplikat menjadi satu menu. Route `/admin/maintenance` lama tetap mengarah ke controller kalender yang sama agar tautan lama aman. Kalender kini memuat booking/pengajuan/hold yang berlaku, tugas, dan blokir pada periode terpilih, dengan filter fasilitas, jenis aktivitas, tampilan bulanan/mingguan, legenda, serta status kesiapan. Menu Invoice & Pembayaran memfilter booking yang punya invoice atau status pembayaran terkait; Tarif Sewa membuka Graha terkonfigurasi atau kembali aman ke katalog bila belum ada.
- File utama: `app/Http/Controllers/Admin/{MaintenanceController,BookingQueueController}.php`, `app/Services/Maintenance/{MaintenanceAssignmentService,MaintenanceShiftService}.php`, `app/Support/FacilityAvailability.php`, `app/Http/Controllers/GuestBookingController.php`, `routes/dashboard.php`, `resources/views/admin/maintenance/{staff,shifts,task-show,calendar}.blade.php`, `resources/views/admin/bookings/index.blade.php`, `resources/views/dashboard/partials/bau-navigation.blade.php`, `tests/Feature/{Maintenance/MaintenanceModuleTest,FacilityAdminTest}.php`, `docs/{BAU_MAINTENANCE_AUDIT_2026-11-14,MANUAL_E2E_NO_DEMO,TEAM_HANDOFF}.md`. Tidak ada perubahan skema.
- Uji: `php artisan test --compact` pada database testing terisolasi: **133 total, 101 passed, 32 skipped, 955 assertions**. `git diff --check` bersih. Pembacaan ulang PostgreSQL lokal untuk 17 November 2026 pukul 09.00–11.00 WIB: `CLM-01`, `GRH-01`, `GRH-02` tersedia; `DEMO-AULA-01` nonaktif. Hasil ini untuk slot tersebut saja, bukan jaminan semua jam/tanggal. Belum diuji visual langsung di browser.
- Manual BAU: buka Petugas & Piket → Tambah Petugas dengan data asli → buka detail untuk edit/status → Jadwal Piket untuk susun rotasi → Maintenance/Penugasan untuk memilih petugas (centang izin dan isi alasan hanya bila di luar piket) → Kalender Fasilitas untuk memilih tanggal/fasilitas/jenis dan meninjau blokir. Bila kandidat historis benar-benar tidak valid, isi alasan dan klik Pulihkan tugas ini. Uji pengajuan baru pada slot kosong; pastikan slot booking aktif dan maintenance belum diverifikasi tetap ditolak. Jangan gunakan seeder demo.
- Tindak lanjut: BAU perlu memutuskan dua kandidat lokal secara manual; pengajuan `awaiting_payment` yang tenggatnya lewat masih tercatat dan harus ditutup lewat workflow booking resmi secara terpisah. Konfigurasi kode Graha pada lingkungan deployment perlu sesuai fasilitas yang ada. Belum ada hasil QA visual browser/mobile pada pekerjaan ini.

### 2026-11-14 - Maintenance otomatis pasca booking untuk MVP

- Keputusan terbaru menggantikan alur petugas/piket/penugasan/laporan pada navigasi MVP. Kode, route, tabel, dan data historisnya tetap disimpan untuk kompatibilitas. Penugasan otomatis baru dimatikan dengan `maintenance.auto_assign_staff=false`; tidak ada akun petugas atau seeder operasional baru.
- Audit sebelum perubahan: `docs/AUTOMATIC_MAINTENANCE_AUDIT_2026-11-14.md`. PostgreSQL lokal `127.0.0.1/sifora_dev` dibaca saja: 4 fasilitas dengan durasi maintenance `NULL` (3 aktif, 1 nonaktif), 3 tugas, 4 blokir aktif, 1 petugas. Tidak ada migrasi, seeder, penghapusan, pelepasan blokir, commit, atau push pada pekerjaan ini. Branch tetap `main` lokal dengan perubahan pekerjaan sebelumnya yang belum commit.
- Setiap sesi booking `approved` menghasilkan satu tugas `post_booking` serta blokir handover bila ada dan blokir maintenance. Durasi fasilitas wajib 15–1440 menit sebelum konfirmasi; `handover_minutes` kosong berarti 0. Tidak ada fallback 120 menit yang diam-diam berlaku. Task menyimpan snapshot durasi. Pembuatan idempotent; perubahan status booking dan penjadwalan berada dalam transaksi. Pembatalan sebelum sesi mulai melepas blokir tugas itu saja; reschedule menolak sesi yang mulai/ada laporan dan rollback bila jadwal baru gagal.
- BAU mengisi durasi di **Daftar Fasilitas → Edit** atau kalender. Detail fasilitas publik menampilkan durasi tersimpan. Halaman **Maintenance** yang baru menampilkan tugas, durasi belum diatur, dan aksi **Tandai Siap**, **Perpanjang Maintenance**, **Tandai Perlu Perbaikan**. Keputusan siap butuh akhir jadwal terlewati serta pemeriksaan BAU; risiko/temuan teknis butuh konfirmasi kelayakan. Aksi menyimpan aktor, waktu, alasan, dan riwayat. Blokir masa depan tetap berlaku. Availability menahan maintenance yang melewati akhir waktu sampai BAU menandai siap; slot tanggal lain tetap bisa dipilih selama tidak terkena booking/blokir lain.
- Sidebar/dashboard BAU diarahkan ke satu halaman Maintenance dan satu Kalender Fasilitas. Tautan Petugas/Piket/Penugasan/Laporan petugas dihapus dari navigasi MVP; tautan laporan petugas di header publik disembunyikan. Route historis tetap dapat diakses secara langsung oleh pihak yang berwenang; BAU masih dapat meninjau blokir lama satu per satu di kalender.
- File utama: `app/Services/Maintenance/{MaintenanceSchedulingService,MaintenanceVerificationService}.php`, `app/Services/Booking/BookingWorkflowService.php`, `app/Models/Facility.php`, `app/Http/Controllers/{Admin/MaintenanceController,Admin/FacilityCatalogController,DashboardController}.php`, `config/maintenance.php`, `routes/dashboard.php`, `resources/views/{admin/maintenance/automatic.blade.php,admin/maintenance/calendar.blade.php,dashboard/admin.blade.php,dashboard/partials/bau-navigation.blade.php,sifora/partials/facility-form.blade.php,public/facility-show.blade.php,public/partials/header.blade.php}`, `tests/Feature/Maintenance/MaintenanceModuleTest.php`, fixture tes approval/guest/payment, `README.md`, `docs/{maintenance-module,MANUAL_E2E_NO_DEMO,AUTOMATIC_MAINTENANCE_AUDIT_2026-11-14}.md`.
- Konfigurasi lokal yang perlu tindakan BAU: isi durasi nyata pada ketiga fasilitas aktif sebelum booking berikutnya dikonfirmasi. Nilai contoh tidak boleh dianggap SOP. Lakukan langkah E2E pada `docs/MANUAL_E2E_NO_DEMO.md` bagian G. Belum ada uji visual browser pada pekerjaan ini.
- Pengujian `php artisan test --compact` pada SQLite `:memory:`: **136 total, 104 passed, 32 skipped, 1023 assertions**. Tes baru memverifikasi tugas dan blokir per sesi, idempotensi, BAU tanpa laporan, penolakan sebelum waktu selesai, perpanjangan/perbaikan, transaksi konfirmasi, dan rollback reschedule; fixture tes lama diberi durasi eksplisit.

### 2026-11-14 - Audit blokir Graha dan email invoice lokal

- Permintaan: jelaskan fasilitas terblokir, pulihkan kemampuan uji email invoice dan checkout, serta evaluasi usulan menandai semua pembayaran lunas. Tidak ada pembayaran yang ditandai lunas secara manual; keputusan pembayaran massal menunggu klarifikasi karena akan melewati verifikasi Midtrans dan menghilangkan transaksi yang bisa diuji.
- Audit baca saja `APP_ENV=local`, PostgreSQL `127.0.0.1/sifora_dev` pada 14 November pukul 12.58 WIB: 3 booking `awaiting_payment` melewati tenggat, 3 payment `pending`, 1 payment `cancelled`, 1 invoice `void`, dan **0 invoice aktif**. Fasilitas `GRH-01` terblokir pada slot 17 November 09.00–11.00 WIB oleh tugas `MNT-20261112-JHQAU` dari booking `EXT-20261112-ESXH5K` yang belum dibayar. Tugas itu pernah ditugaskan, tanpa laporan, sehingga aturan pemulihan lama yang hanya menerima tugas tanpa penugasan tidak berlaku. `CLM-01` dan `GRH-02` tersedia pada slot contoh; `DEMO-AULA-01` nonaktif. Durasi maintenance keempat fasilitas kini 60 menit menurut data lokal yang dibaca; nilai ini tidak diubah oleh pekerjaan ini.
- Perbaikan: availability mengecualikan **hold global** tugas historis dari booking batal atau lewat tenggat jika tidak ada pembayaran lunas/terlambat, laporan, atau temuan keselamatan. Tugas yang pernah ditugaskan hanya dikecualikan setelah jadwalnya berakhir. Blokir fisik yang masih beririsan tetap berlaku; semua baris tugas/blokir lama dipertahankan. BAU dapat meninjau tugas tersebut **satu per satu** di Kalender Fasilitas. Aksi pemulihan meminta alasan, memeriksa ulang dalam transaksi, membatalkan tugas serta penugasan, mencabut token akses lama, dan melepas hanya blokir terkait dengan riwayat/audit. Pada cek baca saja setelah perubahan, slot 17 November 09.00–11.00 WIB `GRH-01` kembali tersedia; tidak ada data PostgreSQL yang diubah. Halaman `/lacak` sekarang membedakan invoice aktif, invoice belum terbit, dan tenggat yang sudah lewat.
- Email: konfigurasi Laravel sudah SMTP `127.0.0.1:1025` dan queue `database`; Mailpit semula tidak berjalan. Mailpit lokal dijalankan tersembunyi, UI `http://127.0.0.1:8025` merespons, dan email uji Laravel ke alamat sintetis berhasil tertangkap. Ini tidak mengirim ke inbox Gmail. Invoice baru hanya dikirim setelah persetujuan Wadir II, verifikasi email PIC, dan worker queue berjalan; invoice historis yang `void` tidak dapat dikirim ulang sebagai invoice aktif.
- Midtrans: `MIDTRANS_PRODUCTION=false`, tetapi kunci lokal bertipe Production. Pengguna perlu mengganti `MIDTRANS_SERVER_KEY` dengan Server Key Sandbox di `.env` sendiri, lalu `php artisan config:clear`; jangan membagikan kunci. Checkout baru memerlukan invoice `issued`, payment `pending`, tenggat masa depan, dan webhook Sandbox ke `/midtrans/webhook` melalui tunnel HTTPS. Rincian ada di `docs/{MAILPIT_LOCAL,MIDTRANS_SANDBOX_LOCAL}.md`.
- File: `app/Http/Controllers/Admin/MaintenanceController.php`, `app/Http/Controllers/GuestBookingController.php`, `app/Support/FacilityAvailability.php`, `resources/views/admin/maintenance/calendar.blade.php`, `resources/views/public/guest-track-index.blade.php`, `tests/Feature/Maintenance/MaintenanceModuleTest.php`, `docs/{MAILPIT_LOCAL,MIDTRANS_SANDBOX_LOCAL,TEAM_HANDOFF}.md`. Tidak ada migrasi, seeder, perubahan data PostgreSQL, commit, atau push. Branch lokal `main` dan perubahan sebelumnya tetap dipertahankan.
- Pengujian: `php artisan test --compact` pada SQLite `:memory:`: **137 total, 105 passed, 32 skipped, 1035 assertions**. Tes memastikan tugas historis dengan penugasan tidak menahan tanggal baru setelah booking lewat tenggat, namun tetap bisa dipulihkan BAU dengan pencabutan token dan pelepasan blokir terkait. SMTP diuji langsung ke Mailpit lokal dengan pesan sintetis. Belum ada uji checkout/webhook Sandbox sungguhan karena kunci Sandbox belum dikonfigurasi.

### 2026-11-14 - Aturan H-7 eksternal dan pembatalan otomatis pembayaran lewat tenggat

- Kebijakan: tanggal mulai pengajuan eksternal paling cepat **hari kalender lokal ke-7** dari hari submit (`Asia/Jakarta` sesuai konfigurasi aplikasi). H-6 ditolak, H-7 diterima. Aturan berlaku pada cek jadwal, submit, dan revisi melalui `GuestBookingWindows`; form tamu menampilkan tanggal minimum yang sama. Rentang penggunaan tetap maksimal 30 hari.
- Pembayaran: invoice Graha tetap memberi tenggat 24 jam setelah diterbitkan. `BookingPaymentExpiryService` mengunci payment lalu booking, memeriksa ulang tenggat dan status, serta melewati transaksi yang sudah `paid`/`paid_late`. Booking guest belum dibayar menjadi `payment_expired` (ditampilkan sebagai dibatalkan karena pembayaran kedaluwarsa), `cancelled_at` terisi, payment `pending` menjadi `expired`, invoice `issued` menjadi `expired`, dan slot dilepas melalui workflow dengan riwayat/audit. Webhook sukses yang datang terlambat tetap masuk `paid_late` untuk rekonsiliasi tanpa mengambil slot kembali.
- Scheduler: perintah baru `php artisan sarana:expire-payments` dijalankan setiap menit oleh Laravel scheduler. `sarana:maintenance` lama tetap memeriksa tenggat untuk kompatibilitas dan berjalan tiap jam bersama pengingat approval. Di lokal jalankan `php artisan schedule:work`; pada server jalankan `php artisan schedule:run` setiap menit. Scheduler harus hidup agar pembatalan otomatis berlangsung.
- Data lokal: sebelum eksekusi diverifikasi `APP_ENV=local`, driver `pgsql`, host `127.0.0.1`, database `sifora_dev`; tepat 3 booking `awaiting_payment` punya tenggat lewat dan payment `pending`. Perintah `sarana:expire-payments` dijalankan sekali: 3 booking menjadi `payment_expired`, 3 payment menjadi `expired`, dan `cancelled_at` serta 3 histori status tercatat. Menjalankan ulang menghasilkan 0 perubahan. Tidak ada booking, pembayaran, atau invoice yang ditandai lunas buatan. Slot `GRH-01` pada 21 November 09.00–11.00 WIB terbaca tersedia. Tidak ada migrasi, seeder, commit, push, atau perubahan Supabase production.
- File: `app/Support/GuestBookingWindows.php`, `app/Services/Booking/BookingPaymentExpiryService.php`, `app/Models/Booking.php`, `routes/console.php`, `resources/views/public/{guest-booking,guest-track,guest-track-index,facility-show}.blade.php`, `resources/views/admin/bookings/index.blade.php`, `resources/views/components/admin/status-badge.blade.php`, `tests/Feature/{GuestBookingFlowTest,GrahaInvoiceFlowTest}.php`, `README.md`, `docs/{MANUAL_E2E_NO_DEMO,MIDTRANS_SANDBOX_LOCAL,TEAM_HANDOFF}.md`.
- Pengujian: tes HTTP membuktikan H-6 ditolak tanpa menulis booking dan H-7 diterima; revisi H-6 ditolak; expiry mengubah booking/payment/invoice, melepaskan slot, idempoten, dan tidak membatalkan booking dengan payment yang sudah `paid`. `php artisan schedule:list` menampilkan perintah expiry setiap menit. `php artisan test --compact` pada SQLite `:memory:`: **139 total, 107 passed, 32 skipped, 1069 assertions**. Belum diuji dengan checkout Midtrans Sandbox sungguhan karena kunci Sandbox lokal belum dikonfigurasi.

### 2026-11-14 - Invoice Mailpit tertahan di antrean

- Kasus: pengajuan lokal `EXT-20261114-GX54DK` sudah `awaiting_payment`, BAU dan leadership sudah menyetujui, serta email PIC sudah terverifikasi; Mailpit hanya menampilkan email kode lacak. Audit dibatasi pada `APP_ENV=local`, PostgreSQL `127.0.0.1/sifora_dev`.
- Penyebab: invoice `issued` dan payment `pending` sudah ada, tetapi satu job `SendGuestInvoiceEmail` masih menunggu di tabel `jobs` (`QUEUE_CONNECTION=database`). Karena job ini juga membuat PDF, `email_status=pending` dan PDF belum tersedia. Mailpit SMTP/UI pada port 1025/8025 aktif.
- Tindakan lokal: `php artisan queue:work --once --tries=3 --timeout=30` memproses job tersebut. Setelah itu invoice `email_status=sent`, PDF tersedia, job hilang dari antrean, dan pesan tagihan terlihat pada Mailpit pukul 13.55 WIB. Worker queue lokal dijalankan tersembunyi untuk job berikutnya (PID saat mulai 23168); setelah restart komputer, jalankan kembali `php artisan queue:work` dari root proyek. Tidak ada status pembayaran yang diubah.
- Checkout: invoice masih `issued`, payment `pending`, tenggat **15 November 2026 pukul 13.50 WIB**. Pengguna dapat membuka email tagihan Mailpit atau tautan lacak pribadi untuk PDF dan tombol **Bayar Sekarang**. Saat audit `MIDTRANS_PRODUCTION=false` tetapi Server Key bertipe Production; ganti dengan **Server Key Sandbox** milik merchant di `.env` lokal dan jalankan `php artisan config:clear` sebelum checkout. Jangan menyalin kunci ke handoff, chat, atau Git. Gunakan tunnel HTTPS untuk webhook Midtrans Sandbox ke `/midtrans/webhook`; kembali dari halaman pembayaran tidak otomatis menandai lunas.
- Perubahan berkas: dokumentasi `docs/{TEAM_HANDOFF,MAILPIT_LOCAL,MIDTRANS_SANDBOX_LOCAL}.md`; selain PDF invoice privat yang dihasilkan job, tidak ada perubahan kode, migrasi, seeder, status pembayaran, Supabase production, commit, atau push. Uji terarah: status invoice/email/payment dibaca ulang dari database dan pesan invoice dikonfirmasi lewat API Mailpit. Pembayaran Sandbox nyata belum dijalankan karena kunci Sandbox belum tersedia.

### 2026-11-14 - Verifikasi ulang kunci Midtrans setelah konfigurasi pengguna

- Pemeriksaan baca saja pukul 14.11 WIB pada `APP_ENV=local`, PostgreSQL `127.0.0.1/sifora_dev`: invoice pengajuan `EXT-20261114-GX54DK` tetap `issued`, email `sent`, payment `pending`, tenggat 15 November pukul 13.50 WIB. CA bundle dapat dibaca, aplikasi dan Mailpit merespons, dan konfigurasi Laravel tidak sedang di-cache.
- Nilai rahasia tidak dicetak. Klasifikasi prefix pada `.env` dan pada konfigurasi Laravel sama-sama menunjukkan `MIDTRANS_SERVER_KEY` bertipe **Production**; `MIDTRANS_CLIENT_KEY` juga bertipe Production, sedangkan `MIDTRANS_PRODUCTION=false`. Pemeriksaan `MidtransEnvironment::assertServerKeyMatchesEnvironment` gagal sesuai desain. Menjalankan `config:clear` saja tidak memperbaiki kunci yang masih bertipe Production di file `.env`.
- Langkah pengguna: pada dashboard merchant Midtrans pilih lingkungan **Sandbox**, buka **Settings → Access Keys**, salin **Sandbox Server Key** ke `MIDTRANS_SERVER_KEY` lokal (prefix `SB-Mid-server-`), simpan `.env`, jalankan `php artisan config:clear`, lalu ulangi checkout dari email tagihan sebelum tenggat. Jangan kirim kunci melalui chat atau commit. Tidak ada transaksi Midtrans, perubahan data pembayaran, perubahan `.env` oleh agen, atau push pada pemeriksaan ini.

### 2026-11-14 - Audit webhook Midtrans Sandbox dan tunnel terbatas

- Route aktual dari `php artisan route:list --path=midtrans -v`: `POST midtrans/webhook` menuju `PaymentWebhookController@handle`, middleware `web` tanpa `auth`; `bootstrap/app.php` mengecualikan path ini dari CSRF. HTTP POST JSON `{}` ke `127.0.0.1:8000/midtrans/webhook` mendapat 400 tanpa redirect, bukan halaman login. Laragon Apache juga berjalan, namun `APP_URL=http://localhost:8000` dan health check aplikasi pada port 8000 mengembalikan 200.
- Audit validasi: signature SHA-512 `order_id + status_code + gross_amount + Server Key` dibandingkan dengan `hash_equals`; order ID dicari pada payment, nominal harus sama persis setelah normalisasi dua desimal, invoice dan approval guest diverifikasi. Webhook idempoten menurut event hash. Perbaikan ini menolak bentuk payload dan status yang tidak dikenal, mensyaratkan `status_code=200` serta `fraud_status=accept` bila ada sebelum `capture`/`settlement` dianggap lunas, dan memasukkan status code dalam event hash. Status `failure` diproses sebagai kegagalan. Status refund/chargeback tetap terekam untuk penanganan manual, tanpa mengubah booking menjadi lunas.
- Tunnel langsung ke port aplikasi 8000 ditolak oleh peninjauan otomatis karena akan membuka login/dashboard. Dibuat `scripts/midtrans-webhook-proxy.php` yang hanya meneruskan POST JSON `/midtrans/webhook` (maksimal 64 KiB) dari port 8765 ke aplikasi. Proxy lokal dan Cloudflare Quick Tunnel sementara aktif. URL publik pada 14 November pukul 14.37 WIB: `https://connections-nest-challenges-possible.trycloudflare.com/midtrans/webhook`. Uji dari HTTPS publik: `GET /` = 404, `GET /midtrans/webhook` = 404, `POST /midtrans/webhook` dengan `{}` = 400, semuanya tanpa redirect. Cloudflared 2026.11.0 diunduh dari rilis resmi ke `storage/app/tunnel` (diabaikan Git); SHA-256 cocok dengan checksum rilis resmi. Proses tunnel/proxy harus tetap berjalan; Quick Tunnel tidak menjamin alamat tetap setelah restart.
- Batas: konfigurasi Laravel masih `MIDTRANS_PRODUCTION=false` namun `MIDTRANS_SERVER_KEY` bertipe Production. Tidak ada callback pembayaran sah yang dapat diverifikasi sampai pengguna mengganti dengan Server Key Sandbox. Tidak ada transaksi Sandbox nyata, perubahan status pembayaran manual, perubahan Supabase production, commit, atau push. Jangan memasang URL webhook di dashboard Production.
- Berkas: `app/Http/Controllers/PaymentWebhookController.php`, `tests/Feature/PaymentWebhookTest.php`, `scripts/midtrans-webhook-proxy.php`, `docs/{MIDTRANS_SANDBOX_LOCAL,TEAM_HANDOFF}.md`. Tes terarah PaymentWebhook + GuestBooking lulus 10 tes / 196 assertion pada SQLite `:memory:`. Tes penuh `php artisan test --compact`: **139 total, 107 passed, 32 skipped, 1078 assertions**. Uji terhadap PostgreSQL lokal hanya baca konfigurasi; HTTP probe tidak menulis pembayaran.

### 2026-11-14 - Perbaikan URL notifikasi Sandbox yang kedaluwarsa

- Keluhan: tombol **Test notification URL** pada dashboard Midtrans Sandbox menolak `https://connections-nest-challenges-possible.trycloudflare.com/midtrans/webhook`. Audit proses menunjukkan `cloudflared` lama sudah berhenti, sedangkan aplikasi `127.0.0.1:8000` dan proxy terbatas `127.0.0.1:8765` masih hidup. Jadi URL Quick Tunnel lama tidak dapat dipakai lagi.
- Tunnel baru dijalankan sebagai proses latar (PID awal 29208) menuju proxy webhook saja. URL aktif pada pukul 14.50 WIB: `https://exceptional-edward-exp-thanksgiving.trycloudflare.com/midtrans/webhook`. Probe HTTPS eksternal menghasilkan 404 untuk GET halaman lain dan GET webhook, serta 400 tanpa redirect untuk POST JSON kosong. Ini membuktikan URL baru terhubung, tetapi bukan tes pembayaran sah.
- Proxy menulis hanya waktu UTC, metode, kategori path, dan status HTTP ke `storage/app/tunnel/requests.log` (diabaikan Git), tanpa body, email, token, atau kunci. Tombol **Test notification URL** di dashboard Sandbox dicoba pukul 14.58 WIB: request mencapai proxy dan aplikasi mengembalikan **503**, tanpa redirect. Log Laravel mencatat penolakan Server Key Production pada mode Sandbox. Jadi URL baru dan jaringan tunnel berfungsi; kegagalan tombol uji saat ini berasal dari konfigurasi kunci. Midtrans mengharapkan respons 2xx untuk menganggap notifikasi diterima, tetapi handler tetap harus menolak signature/order tidak sah. Jangan memaksa respons 200 untuk payload palsu demi tombol uji.
- `.env` tidak diubah. Pemeriksaan ulang menunjukkan satu `MIDTRANS_SERVER_KEY` yang masih berprefix Production (`Mid-server-`) walau `MIDTRANS_PRODUCTION=false`; perlu diganti dengan Server Key Sandbox berprefix `SB-Mid-server-` sebelum checkout atau webhook nyata. Tidak ada data pembayaran, database production, commit, atau push yang diubah. URL tunnel akan berubah bila proses dihentikan atau restart.
- Berkas: `scripts/midtrans-webhook-proxy.php`, `docs/{MIDTRANS_SANDBOX_LOCAL,TEAM_HANDOFF}.md`. Uji terarah: PHP lint proxy lulus, POST kosong pada proxy lokal dan URL publik menghasilkan 400, tidak ada redirect; tombol dashboard menghasilkan 503 yang terdiagnosis dari log. Tidak ada perubahan status pembayaran.
- Setelah pengguna melaporkan kunci Sandbox telah diganti, pemeriksaan baca saja masih menunjukkan `C:\PBL-Sifora\.env` terakhir tersimpan pukul 14.46 WIB dengan tepat satu `MIDTRANS_SERVER_KEY` berprefix `Mid-server-` dan satu `MIDTRANS_CLIENT_KEY` berprefix `Mid-client-`. Konfigurasi Laravel tidak di-cache dan tetap membaca key Production. Pengguna diminta memastikan lingkungan Sandbox di dashboard, prefix `SB-Mid-server-` / `SB-Mid-client-`, serta menyimpan file `.env` yang tepat; nilai rahasia tidak pernah dicetak. Uji dashboard ulang hanya setelah konfigurasi benar.
- Setelah pengguna menyimpan ulang `.env` pukul 15.02 WIB, pemeriksaan berikutnya tetap menunjukkan prefix `Mid-server-` dan `Mid-client-` (Production) di file serta konfigurasi Laravel, walau `MIDTRANS_PRODUCTION=false`. Masalah bukan cache atau file belum tersimpan; kunci yang disalin masih dari lingkungan Production. Pengguna perlu memilih Sandbox di dashboard Midtrans dan menyalin ulang nilai asli secara penuh; jangan menambah `SB-` secara manual. Belum ada pengujian ulang tombol dashboard karena hasilnya akan tetap 503 dengan konfigurasi ini.

### 2026-11-14 - Audit key Midtrans Sandbox hasil regenerasi

- Tujuan: memastikan Server/Client Key baru dibaca Laravel, membedakan Signature Secret Key, dan memeriksa kendala checkout/webhook tanpa membuat transaksi.
- Pemeriksaan lokal: `APP_ENV=local`, PostgreSQL `127.0.0.1/sifora_dev`, `MIDTRANS_PRODUCTION=false`; `.env` punya Server Key `SB-Mid-server-` dan Client Key `SB-Mid-client-`; Server Key sama dengan konfigurasi runtime, config tidak di-cache, CA bundle dapat dibaca. Nilai key tidak dicetak atau dicatat oleh agen. Guard environment lolos, sehingga penyebab HTTP 503 sebelumnya sudah hilang. Alur Snap Redirect memakai Server Key backend; Client Key tidak dipakai; webhook Snap memakai signature SHA-512 berbasis Server Key. **Koreksi dari dashboard baru:** nilai Server Key berprefix ini diberi label **Signature Secret Key** pada **General Credentials**, bukan key tambahan yang terpisah.
- Uji: `php artisan route:list --path=midtrans -v` menampilkan POST webhook dengan middleware `web` tanpa login; CSRF dikecualikan. POST ke route lokal dengan signature invalid menghasilkan HTTP 403 sebelum akses pembayaran. Cloudflare Quick Tunnel dan proxy port 8765 masih hidup; POST JSON kosong dari URL HTTPS publik di `docs/MIDTRANS_SANDBOX_LOCAL.md` menghasilkan HTTP 400 tanpa redirect. GET status baca saja ke Midtrans Sandbox dengan Basic Auth Server Key mendapat HTTP 401 JSON `Unauthorized` untuk order lokal dan ID yang tidak ada; GET tanpa transaksi ke host Snap Sandbox juga 401. Koneksi TLS berhasil, tetapi autentikasi API belum berhasil; prefix saja tidak membuktikan key valid. Tidak ada Snap transaction atau perubahan status pembayaran.
- Tindak lanjut: pemilik mencocokkan nilai **Signature Secret Key** berprefix Server Key pada merchant yang sama di mode Sandbox → Settings → Access Keys → General Credentials; jangan gunakan menu BI Snap Credentials atau menambahkan prefix manual. Setelah key diterima Midtrans, lanjutkan dari invoice pengguna sendiri melalui tombol **Bayar Sekarang**, lalu cek webhook dan email. Tidak ada akses tulis production, commit, atau push. Detail dan rujukan resmi ada di `docs/MIDTRANS_SANDBOX_LOCAL.md`.

### 2026-11-14 - Perjelas kegagalan checkout invoice Sandbox

- Keluhan: email invoice dan halaman tagihan ada, tetapi tombol **Bayar Sekarang** hanya menampilkan “Tautan pembayaran belum tersedia”. Log klik pengguna pukul 15.25 WIB menunjukkan POST Snap Sandbox ditolak HTTP 401 `Unauthorized` pada `MidtransSnapService`, sebelum URL checkout disimpan. Audit baca saja `127.0.0.1/sifora_dev` untuk pengajuan `EXT-20261114-GX54DK`: booking `awaiting_payment`, invoice `issued` belum kedaluwarsa, payment `pending`, approval BAU/leadership lengkap, `redirect_url` kosong. Tidak ada status yang diubah manual.
- Perubahan: `GuestInvoiceController` kini menampilkan pesan khusus jika Midtrans menolak autentikasi, tanpa membocorkan key. Tes baru memastikan invoice/payment tetap menunggu dan URL Snap kosong pada 401. `docs/MIDTRANS_SANDBOX_LOCAL.md` bagian 6 memakai nama menu dashboard baru **General Credentials** dan membedakannya dari **BI Snap Credentials**, lalu menjelaskan alur bayar dari invoice pengguna sendiri dan simulator Sandbox.
- Hasil: `php artisan test --compact tests/Feature/GrahaInvoiceFlowTest.php` lulus **14 tes, 147 assertion**. Tidak ada transaksi baru dari tes nyata, perubahan database production, commit, atau push. Penyelesaian checkout memerlukan key yang diterima Midtrans dari General Credentials merchant Sandbox yang tepat; prefix `SB-Mid-server-` saja belum cukup.

### 2026-11-14 - Koreksi menu kredensial Midtrans baru

- Pengguna menunjukkan dashboard Sandbox terbaru: **General Credentials** berisi **Signature Secret Key** dengan prefix Server Key Sandbox dan **Client Key**; **BI Snap Credentials** adalah menu terpisah. Instruksi sebelumnya yang melarang penggunaan nilai berlabel Signature Secret Key dari General Credentials salah dan telah dikoreksi di panduan. Jangan salin nilai key dari tangkapan layar ke dokumentasi atau chat.
- Verifikasi tanpa mencetak key: `.env` memiliki tepat satu entri Server Key, prefix Sandbox, sama dengan konfigurasi runtime, tanpa spasi luar; config tidak di-cache. GET baca saja memakai cURL PHP bawaan dengan Basic Auth dan CA bundle tetap HTTP 401, tanpa redirect atau error TLS. Percobaan checkout pengguna juga 401. Kesimpulan terbatas: otorisasi key pada merchant/endpoint Sandbox ditolak; penyebab di sisi Midtrans belum diketahui, bukan karena cache Laravel atau format Basic Auth yang tampak di kode.
- Karena nilai key terlihat pada tangkapan layar, pemilik harus merotasi key di dashboard dan memperbarui `.env` lokal sebelum tes berikutnya. Jika key baru tetap 401, hubungi Midtrans dengan Merchant ID, mode, endpoint, waktu, dan kode HTTP tanpa menyertakan key. Tidak ada transaksi, perubahan status pembayaran, akses tulis production, commit, atau push dalam audit ini.

### 2026-11-14 - Diagnosis 429 pada tombol Bayar Sekarang

- Setelah pengguna merotasi key yang sempat tampil dalam tangkapan layar dan menjalankan `config:clear`, klik pembayaran menghasilkan halaman HTTP 429. `php artisan route:list --path=lacak/tagihan -v` menunjukkan route signed `guest.invoice.pay` dibatasi `throttle:3,1`; log lokal pukul 15.44 menunjukkan route ini dengan `query_count=0`, jadi Midtrans belum dipanggil pada klik tersebut. `.env` lokal tersimpan ulang, prefix Sandbox benar, cocok dengan runtime, dan config tidak di-cache.
- Route pembayaran invoice bertanda tangan di `routes/public.php` dinaikkan menjadi **10 percobaan per menit** agar retry saat uji lokal tidak cepat menjadi 429. Batas tetap berlaku. Tidak ada perubahan status pembayaran. Uji GET read-only ke Midtrans Sandbox dengan key baru tetap HTTP 401 `Unauthorized`; masalah autentikasi API belum selesai, dan 429 tidak membuktikan key diterima.
- Pengguna perlu memastikan dengan dukungan Midtrans apakah **General Credentials → Signature Secret Key** pada UI baru memiliki hak Server Key untuk Snap Redirect pada merchant Sandbox tersebut. Berikan Merchant ID, endpoint, waktu, dan status 401 tanpa key. Panduan `docs/MIDTRANS_SANDBOX_LOCAL.md` bagian 7 diperbarui. Tidak ada transaksi buatan, akses tulis production, commit, atau push.

### 2026-11-14 - Audit terarah autentikasi Snap Sandbox

- Atas arahan pengguna, kenaikan throttle invoice dari 3 menjadi 10 per menit **dikembalikan ke `throttle:3,1`**. HTTP 429 sebelumnya berasal dari middleware Laravel; tidak dipakai sebagai bukti autentikasi Midtrans. Route signed dan validasi webhook tetap ketat.
- Jalur pembayaran: `GuestInvoiceController::pay` memanggil `MidtransSnapService::initiate`, memakai HTTP client Laravel (tidak ada SDK Midtrans) dan `withBasicAuth(ServerKey, '')`. `Http::fake` memverifikasi format `Basic base64(ServerKey + ':')` sekali tanpa mencetak header. `MIDTRANS_PRODUCTION=false` mengarah ke `POST https://app.sandbox.midtrans.com/snap/v1/transactions`. `.env` mempunyai satu Server Key Sandbox yang sama dengan config runtime, trimmed, ASCII, tanpa cache. `MIDTRANS_MERCHANT_ID` tidak dikonfigurasi, sehingga kesamaan merchant dan asal key pada daftar Server Keys dashboard belum dapat dibuktikan dari repo.
- Invoice existing `EXT-20261114-GX54DK` diverifikasi baca saja pada PostgreSQL lokal `127.0.0.1/sifora_dev`: booking menunggu pembayaran, invoice `issued` belum lewat tenggat, payment `pending`, nominal dan approval cocok, belum ada Snap Token/redirect. **Satu** percobaan nyata melalui service yang sama ke endpoint Snap Sandbox menghasilkan HTTP **401**, JSON `error: Unauthorized` (tanpa menampilkan key/order/token). Tidak ada Snap Token yang dibuat atau disimpan; status database tetap. Ini mengonfirmasi 401 pada API Snap langsung, terpisah dari GET status order invalid.
- Kesimpulan terbatas: key yang sedang dipakai ditolak oleh autentikasi Snap Sandbox. Format Basic, endpoint, config lama/whitespace, dan invoice bukan penyebab yang ditemukan. Perlu mencocokkan merchant Sandbox, identitas key aktif pada daftar **Server Keys**, dan kredensial yang dipakai; jangan mengasumsikan akun salah terdaftar. Detail di `docs/MIDTRANS_SANDBOX_LOCAL.md` bagian 8. Tidak ada data dummy, transaksi Production, perubahan status manual, commit, atau push.

### 2026-11-14 - Snap Token Sandbox berhasil dengan key Server Keys

- Pengguna mengganti `.env` lokal dengan Server Key dari daftar **Server Keys** pada dashboard Midtrans Sandbox. Satu entri Server Key berprefix Sandbox, sama dengan runtime Laravel, tanpa whitespace/karakter non-ASCII, config tidak di-cache; `MIDTRANS_PRODUCTION=false` menghitung endpoint Snap Sandbox. Tidak ada key/token/URL privat yang dicetak atau dicatat.
- Invoice existing `EXT-20261114-GX54DK` pada `127.0.0.1/sifora_dev` memenuhi guard status, tenggat, nominal, approval, dan sebelumnya belum ada token. **Satu** POST melalui `MidtransSnapService::initiate` mendapat **HTTP 201**, lalu menyimpan token dan redirect URL dengan host `app.sandbox.midtrans.com`. Ini mengatasi kegagalan 401 yang tercatat sebelum key Server Keys. Tidak ada booking atau payment dummy.
- Server lokal port 8000 dijalankan kembali. Uji HTTP dengan URL invoice signed dan sesi CSRF valid: halaman invoice **200**, POST Bayar Sekarang **302** ke host Snap Sandbox. Token/redirect tetap sama setelah klik, membuktikan route memakai hasil 201 tanpa permintaan Snap kedua. Quick Tunnel webhook masih merespons POST JSON kosong dengan **400** tanpa redirect. Booking tetap `awaiting_payment`, invoice `issued`, payment `pending`; pelunasan hanya melalui simulator Sandbox + webhook sah. Rate limit tetap `throttle:3,1`, validasi webhook tidak dilonggarkan. Tidak ada transaksi Production, perubahan status manual, commit, atau push.
- Detail dan langkah pengguna di `docs/MIDTRANS_SANDBOX_LOCAL.md` bagian 9. Merchant ID tidak dikonfigurasi di repository, tetapi key baru diterima oleh Snap API Sandbox untuk membuat token; sumber key dari daftar Server Keys dinyatakan oleh pengguna.

### 2026-11-14 - Rekonsiliasi pembayaran Sandbox dan pemisahan secret webhook

- Pengguna membayar invoice existing melalui simulator. GET Status Midtrans Sandbox resmi untuk order payment lokal mengembalikan `settlement`, `status_code=200`, `fraud_status=accept`, order/nominal cocok; SIFORA masih pending dan tidak punya event webhook. Pengguna mengonfirmasi **Payment notification URL belum tersimpan** saat pembayaran. Inilah penyebab halaman Lacak masih “Menunggu Pembayaran”.
- Audit signature menunjukkan API Server Key dari daftar Server Keys berhasil autentikasi Snap/GET Status, tetapi **tidak cocok** dengan `signature_key` pada status Midtrans. Secret terpisah dari **General Credentials → Signature Secret Key** cocok. Ditambahkan `MIDTRANS_SIGNATURE_SECRET_KEY` ke `config/services.php` dan `.env.example` (tanpa nilai), dan `PaymentWebhookController` memakainya untuk verifikasi; fallback Server Key mendukung konfigurasi lama. Tes webhook memastikan signature yang dihitung dari API key yang salah tetap 403, secret benar dapat memproses payment. Tes `PaymentWebhookTest` + `GuestBookingFlowTest`: **10 passed, 197 assertions**.
- Setelah pengguna menyimpan secret di `.env` lokal, status order diambil kembali lewat API Sandbox dan diverifikasi TLS, Basic Auth, signature, order ID, nominal, status, serta fraud. Payload asli ini dikirim ke webhook lokal untuk rekonsiliasi. Respons 200; booking berubah `approved`, invoice/payment `paid`, satu event settlement, Surat Izin terbit. Halaman `/lacak?kode=...` 200 dan menampilkan **Disetujui**. Tidak ada SQL manual, data dummy, atau akses Production.
- Pengguna mengonfirmasi **Payment notification URL berhasil disimpan** pada dashboard Sandbox. Tombol Test tetap menampilkan kegagalan karena Midtrans mengirim order sintetis yang tidak ada di database: tunnel log berubah dari 403 (secret lama) ke 404 (signature valid, order uji tak dikenal). Validasi order tidak diubah. Replay payload settlement asli yang sudah diproses melalui Quick Tunnel mendapat 200 idempoten; event tetap satu. Tunnel Quick bersifat sementara; alamat dashboard perlu diperbarui bila berubah. Rincian di `docs/MIDTRANS_SANDBOX_LOCAL.md` bagian 10. Tidak ada commit/push.

### 2026-11-14 - Akses Surat Izin setelah pembayaran guest

- Pengajuan lokal `EXT-20261114-GX54DK` pada PostgreSQL `127.0.0.1/sifora_dev` sudah `approved`; satu record `surat_izin` dan file PDF privat ada, serta tautan lacak pribadi belum kedaluwarsa. Tidak ada perubahan data pembayaran. Hasil `/lacak?kode=...` memang hanya status umum; PDF berada di `/lacak/{token}` dari email pengajuan.
- Hasil pelacakan kode kini menyebut Surat Izin sudah terbit hanya bila record dan file tersedia, lalu memberi tombol ke formulir permintaan tautan pribadi. Halaman lacak pribadi menonjolkan tombol **Unduh Surat Izin PDF**. Email konfirmasi pembayaran berikutnya menjelaskan perbedaan tautan dan mengarah ke bagian permintaan tautan; email yang sudah terkirim tidak berubah.
- Akses PDF tetap membutuhkan token pribadi; pencarian dengan kode tidak membuka file. Pemilik pengajuan dapat memakai tautan lacak dari email awal di Mailpit, atau mengisi kode dan email PIC pada formulir **Minta tautan lacak pribadi** bila tautan hilang. Permintaan tautan baru mengganti tautan lama.
- Berkas: `GuestBookingController`, `GuestPaymentConfirmed`, kedua view `guest-track`, `guest.css`, dan `GuestBookingFlowTest`. Pengujian terarah: **1 passed, 44 assertions**; Blade berhasil dikompilasi. Tidak ada email nyata atau transaksi Production yang dipicu oleh perubahan ini.

### 2026-11-14 - Redesain PDF Invoice dan Surat Izin Graha eksternal

- Tujuan: mengganti keluaran PDF teks sederhana menjadi dokumen A4 formal sesuai referensi kampus, tanpa mengubah workflow approval, Midtrans, tarif, atau data production.
- Keputusan/alasan: generator internal `SimplePdf` dipertahankan dan diperluas melalui `OfficialPdf`; dokumen lama tidak ditimpa agar snapshot historis tidak berubah diam-diam. Data dokumen dipetakan oleh `OfficialDocumentDataFactory` dari invoice/booking/payment existing. Logo resmi yang diberikan pemilik proyek disimpan di `resources/pdf/logo-polinema.png`.
- Pengamanan: invoice tetap memakai URL signed dan Surat Izin memakai token privat. URL/QR verifikasi hanya dibuat dari origin HTTPS publik yang dikonfigurasi; localhost/127.0.0.1 ditolak. Nama/NIP pejabat hanya dari konfigurasi resmi; kondisi kosong diberi peringatan dan tidak diklaim sebagai tanda tangan elektronik.
- File/area terdampak: `app/Support/{SimplePdf,OfficialPdf,PublicDocumentUrl}.php`, `app/Services/Booking/{OfficialDocumentDataFactory,PermitService}.php`, `app/Jobs/SendGuestInvoiceEmail.php`, `config/sifora.php`, `.env.example`, `resources/pdf/logo-polinema.png`, `scripts/render_official_pdf_preview.php`, `tests/Unit/OfficialPdfTest.php`, `docs/PDF_GRAHA_REDESIGN.md`, serta dua contoh di `output/pdf/`.
- Contoh render: dibuat secara baca saja dari data PostgreSQL lokal existing `EXT-20261114-GX54DK` yang sudah lunas. Preview tidak mengganti record/file dokumen operasional. Invoice dan Surat Izin dirender menjadi PNG dan diperiksa visual; keduanya A4, tidak terpotong, tidak bertabrakan, dan tidak memiliki halaman kosong.
- Pengujian: `OfficialPdfTest`, `GrahaInvoiceFlowTest`, `GuestBookingFlowTest`, dan `GeneratedDocumentTest` lulus **29 tes / 358 assertion**. PHP lint seluruh file baru/diubah lulus dan `git diff --check` bersih untuk perubahan ini.
- Database/auth/otorisasi/workflow: tidak ada migration, seeder, data dummy, perubahan status manual, atau akses production. Syarat approval dan pembayaran untuk penerbitan Surat Izin tetap berada di `PermitService`; download privat tetap mengikuti mekanisme existing.
- Risiko/batasan: nama/NIP pejabat, mekanisme pengesahan resmi, serta domain HTTPS publik belum tersedia. Sampai dikonfigurasi, Surat Izin mencantumkan keterangan transparan dan tidak mencetak QR/URL palsu. Dokumen lama tidak otomatis memakai desain baru; bila institusi menghendaki penerbitan ulang, perlu prosedur/versioning eksplisit.
- Tindak lanjut: institusi mengisi `SIFORA_PUBLIC_DOCUMENT_BASE_URL`, `SIFORA_PERMIT_SIGNATORY_TITLE`, `SIFORA_PERMIT_SIGNATORY_NAME`, dan `SIFORA_PERMIT_SIGNATORY_NIP` setelah verifikasi; putuskan mekanisme tanda tangan/pengesahan yang sah; lalu uji ulang di domain staging HTTPS resmi.

### 2026-11-16 - Audit pengajuan mahasiswa berbasis organisasi (fase 1)

- Tujuan: memetakan permintaan form, mandat, approval organisasi, dan PDF otomatis terhadap arsitektur SIFORA yang ada.
- Keputusan: pakai `organizations`, `organization_members`, `bookings`, `booking_sessions`, `approval_workflows`, `booking_approvals`, `SimplePdf`, dan route dokumen privat yang sudah ada. Rancang penugasan jabatan berperiode dan mandat terverifikasi; tidak membuat login khusus BEM/UKM.
- Temuan: organisasi saat ini hanya Dosen Pembina → BAU → pimpinan; hanya ketua/PJ dapat mengajukan; belum ada riwayat jabatan, mandat, draf khusus kegiatan, Wadir III/Presiden BEM berpenugasan, dan PDF permohonan internal. `leadership` belum membedakan Wadir II/III.
- File: `docs/STUDENT_ORGANIZATION_BOOKING_PLAN.md`, `docs/TEAM_HANDOFF.md`. Tidak ada perubahan database atau migrasi yang dijalankan.
- Risiko/keputusan: sumber NIM resmi, identitas pejabat, pengganti untuk self approval, syarat Wadir II, format surat, dan proposal wajib membutuhkan SOP kampus. Desain menahan approval yang tidak memiliki pejabat sah alih-alih menganggapnya selesai.

### 2026-11-16 - Fondasi data kewenangan organisasi (fase 2, parsial)

- Perubahan: migration baru `2026_11_16_000001_create_organization_authorities.php` menambah `organization_terms`, `organization_positions`, `organization_mandates`, referensi mandat/versi/snapshot pada booking, serta snapshot jabatan/organisasi/versi pada approval. Model dan `OrganizationAuthorityService` memvalidasi periode, cakupan organisasi, keanggotaan aktif, verifikasi, dan pencabutan.
- File: migration di atas, `app/Models/{OrganizationTerm,OrganizationPosition,OrganizationMandate}.php`, `app/Services/Booking/OrganizationAuthorityService.php`, `tests/Feature/Booking/OrganizationAuthorityTest.php`, dan dokumen ini.
- Database: migration **belum dijalankan** pada PostgreSQL lokal atau production. Tes memakai SQLite `:memory:` dan berhasil menjalankan migration dalam lingkungan testing terisolasi.
- Pengujian: `php artisan test tests/Feature/Booking/OrganizationAuthorityTest.php` lulus **2 tes / 5 assertion**. PHP lint migration/service lulus. Belum ada UI admin, endpoint mandat, atau perubahan alur booking operasional; fase 2 belum selesai.
- Risiko/tindak lanjut: admin harus bisa mencatat/mencabut penugasan dan mandat dengan audit log; mandat kegiatan harus terikat ke draf. Hubungkan validasi pada submit hanya setelah admin UI dan alur draf siap. Pertanyaan NIM dan pengganti self approval sudah diajukan kepada pemilik proyek.

### 2026-11-16 - Pengelolaan kewenangan organisasi BAU (lanjutan fase 2)

- Keputusan pengguna: `users.login_id` mahasiswa adalah NIM resmi terverifikasi; jika pengaju juga Ketua Umum/Presiden BEM, wakil dengan penugasan aktif mengambil keputusan eksplisit. Tidak ada auto-approval.
- Perubahan: halaman BAU `/admin/organisasi/kewenangan` mencatat periode, jabatan, mandat periode/kegiatan dan pencabutannya. Backend memvalidasi role akun, organisasi/keanggotaan aktif, rentang tanggal dalam periode, serta draf yang sama untuk mandat kegiatan. Seluruh tindakan dicatat di `activity_logs`. Perubahan jabatan anggota existing sekarang menonaktifkan baris lama dan membuat baris baru sehingga riwayatnya tidak hilang.
- File: `app/Http/Controllers/Admin/{OrganizationAuthorityController,OrganizationController}.php`, `routes/dashboard.php`, `resources/views/admin/organizations/{index,authorities}.blade.php`, `tests/Feature/Booking/OrganizationAuthorityTest.php`, `docs/{STUDENT_ORGANIZATION_BOOKING_PLAN,TEAM_HANDOFF}.md`.
- Database: migration kewenangan tetap belum dijalankan pada PostgreSQL lokal maupun production. Halaman admin menampilkan instruksi deployment bila tabel belum ada. Tidak ada akun/data demo operasional.
- Pengujian: OrganizationAuthorityTest **3 tes / 10 assertion**; BookingApplicationTest + OrganizationAuthorityTest **16 tes / 72 assertion**; AdminMasterDataTest **4 tes / 27 assertion**; lint PHP, kompilasi Blade, dan `git diff --check` lulus.
- Batas: fase 2 belum menambahkan UI pembuatan draf kegiatan dan belum mengaitkan mandat dengan submit. Alur approval organisasi dan PDF tetap pekerjaan fase berikutnya; aturan Wadir II dan format surat masih menunggu SOP.

### 2026-11-16 - Penyelesaian implementasi kode fase 2 organisasi

- Cakupan: draf mahasiswa untuk mandat satu kegiatan, pengikatan draf di UI BAU, tanggal mulai/akhir anggota, periode kepengurusan yang dapat ditutup, pencabutan jabatan/mandat, serta relasi model. Draf berstatus `draft` tidak menahan jadwal atau membuat approval.
- File utama: `app/Http/Controllers/StudentOrganizationDraftController.php`, `resources/views/dashboard/student-organization-drafts.blade.php`, `resources/views/dashboard/mahasiswa.blade.php`, `app/Http/Controllers/Admin/OrganizationAuthorityController.php`, `resources/views/admin/organizations/authorities.blade.php`, `routes/dashboard.php`, migration `2026_11_16_000001_create_organization_authorities.php`, model `Booking`, `Organization`, `OrganizationMember`, `User`, dan tes `OrganizationAuthorityTest.php`. Laporan lengkap: `docs/STUDENT_ORGANIZATION_PHASE2.md`.
- Tes terisolasi: **22 passed / 119 assertions** setelah tambahan uji privasi draf; suite penuh sebelumnya **147 total, 115 passed, 32 skipped, 1139 assertions**. Draf hanya terlihat oleh pemilik dan BAU. Tidak ada akun/organisasi dummy di database operasional. Tidak ada migration pada PostgreSQL lokal maupun production.
- Risiko sebelum deployment lokal: FK dan kolom baru memerlukan DDL lock sementara; data keanggotaan historis tidak memiliki tanggal masuk yang dapat dibuktikan; belum ada data jabatan/mandat resmi sampai BAU mengisinya. Pengguna harus meninjau migration dan risiko dalam laporan fase 2 sebelum `php artisan migrate` pada `127.0.0.1/sifora_dev`.
- Fase 3: sambungkan draf/mandat ke submission dan validasi jadwal, tanpa mengubah alur eksternal, Midtrans, invoice, atau maintenance.

### 2026-11-16 - Pemeriksaan dan aktivasi aman Fase 2 pada PostgreSQL lokal

- Target diverifikasi lewat konfigurasi Laravel dan query server: `APP_ENV=local`, `pgsql`, `127.0.0.1:5432`, `sifora_dev`, tanpa `DB_URL`. Hanya migration Fase 2 yang pending. Preview `--pretend` diperiksa sebelum DDL.
- Desain relasi mandat disederhanakan menjadi satu FK unik `organization_mandates.booking_id`; FK balik pada `bookings` dihapus sebelum migration. Relasi model `Booking` disesuaikan menjadi `hasOne`. Tidak ada data existing yang dihapus atau di-backfill.
- Backup custom PostgreSQL dibuat sebelum migration di `storage/app/private/backups/sifora_dev_before_phase2_20261116_090036.dump` (143382 byte; SHA-256 `05844d4527d595e7e8365f768bb711b9d74042674c0ad787916bee8c9c1ecff3`), dan listing `pg_restore` lulus. Direktori backup diabaikan Git. Restore penuh belum diuji.
- Migration tunggal `2026_11_16_000001_create_organization_authorities` diterapkan dengan `--path` pada `sifora_dev`, batch 7. Skema, FK, indeks, dan kolom baru diverifikasi melalui `db:table`. Baris existing organisasi 1, anggota 4, booking 5, approval 7 tetap sama sebelum/sesudah. Tidak ada migration lain, seeder, data dummy, cloud/production, commit, atau push.
- Tes UI terisolasi untuk halaman BAU dan mahasiswa merespons 200; role BAU/mahasiswa dibatasi middleware. Tes terarah 22 lulus/123 assertion; suite penuh 147 total, 115 lulus, 32 dilewati/1144 assertion. Draf tidak menahan slot fasilitas. Tes browser manual pada akun existing masih opsional; Fase 3 belum dikerjakan.
- File aktivasi: `scripts/phase2_local_check.php`, `scripts/phase2_local_backup.php`, `docs/STUDENT_ORGANIZATION_PHASE2_LOCAL_ACTIVATION.md`; pembaruan migration, model `Booking`, tes `OrganizationAuthorityTest`, dan dokumen fase 1/2. Entri terdahulu yang menyatakan migration lokal belum dijalankan adalah catatan historis sebelum aktivasi ini. Laporan rinci dan batas pemulihan ada di dokumen aktivasi.

### 2026-11-16 - Fase 3 form mahasiswa lima langkah dan mandat

- Form mahasiswa `/peminjaman/buat` memakai `StudentBookingWizard` dengan langkah identitas, kegiatan, jadwal multi-tanggal/berulang, persyaratan, dan pratinjau draf surat. Jalur eksternal dan role lain tetap memakai komponen lama. Submit organisasi dari komponen lama ditolak agar mandat tidak dilewati.
- Draf pribadi/organisasi disimpan pada booking dan sesi existing tanpa approval atau penahanan jadwal. Draf dapat dilanjutkan melalui tautan pemilik, berkas draf tersimpan privat, dan halaman Draf Mandat Organisasi mengarah ke wizard. Pratinjau bukan surat resmi.
- Submit memeriksa ulang keanggotaan, cakupan dan masa berlaku mandat, kepemilikan draf, konflik seluruh sesi, serta duplikasi di bawah transaksi dan lock fasilitas/draf. Mandat kegiatan tidak dapat dipakai untuk booking lain atau untuk mengubah kegiatan/fasilitas/jadwal setelah dikaitkan. Snapshot mahasiswa/organisasi/mandat dicatat pada booking.
- File baru: `app/Livewire/Bookings/StudentBookingWizard.php`, `resources/views/livewire/bookings/student-booking-wizard.blade.php`, `tests/Feature/Booking/StudentBookingWizardTest.php`, `docs/STUDENT_ORGANIZATION_PHASE3.md`. File diubah: `app/Livewire/Bookings/BookingCreate.php`, `app/Services/Booking/BookingValidationService.php`, `resources/views/sifora/form-peminjaman.blade.php`, `resources/views/dashboard/student-organization-drafts.blade.php`, `tests/Feature/Booking/BookingApplicationTest.php`, dokumen ini.
- Pengujian: tes terarah wizard + booking existing + kewenangan **24 lulus, 160 assertion**; suite penuh pada kode stabil **153 total, 121 lulus, 32 dilewati, 1212 assertion**. Render kelima langkah dan pratinjau diverifikasi melalui tes HTTP/Livewire terisolasi. Tampilan browser desktop/mobile dengan akun nyata belum diuji manual.
- Database: tidak ada migration Fase 3, seeder, data dummy operasional, atau perubahan pada cloud/production. Tes otomatis memakai SQLite `:memory:`. Tidak ada perubahan workflow organisasi Fase 4, PDF final Fase 5, eksternal, Midtrans, invoice, webhook, atau maintenance. Rincian dan kelanjutan Fase 4: `docs/STUDENT_ORGANIZATION_PHASE3.md`.

## Template entri berikutnya

### 2026-11-16 - Audit akhir integrasi Fase 2–5 (Fase 6)

- Tujuan: audit alur organisasi, keamanan, versi dokumen, PDF, form browser, dan regresi sistem tanpa data dummy operasional.
- Perbaikan: nomor surat dapat dikonfigurasi dan divalidasi; tujuan Surat Permohonan dibiarkan kosong sampai SOP Wadir II/III diputuskan; PDF contoh ditandai bukan dokumen resmi; Lampiran Jadwal membungkus rincian tanpa elipsis; dokumen awal dan snapshot setiap keputusan tidak lagi ditimpa; hash isi dan identitas reviewer dibekukan per versi; penerbitan izin organisasi production ditahan sampai konfigurasi resmi lengkap.
- Pengujian: suite penuh final **176 total / 144 lulus / 32 skipped / 1394 assertion / 0 gagal**; tes terarah PDF+approval 14 lulus / 129 assertion; tes nomor 1 lulus / 2 assertion. Browser Chrome dengan SQLite testing terisolasi melewati lima langkah dan upload, tetapi screenshot mobile menunjukkan CSS dashboard tidak tersedia ketika Tailwind CDN terblokir. Rincian ada di `docs/STUDENT_ORGANIZATION_PHASE6.md`.
- Database: `127.0.0.1/sifora_dev` hanya dibaca untuk verifikasi target dan hitungan existing; tidak ada migration, seed, transaksi, atau perubahan pada cloud/production. Uji otomatis memakai SQLite testing; uji runtime PostgreSQL terpisah belum dilakukan.
- Celah yang harus ditangani sebelum uji pengguna menyeluruh: dashboard memerlukan CSS lokal ketika CDN tidak tersedia; organisasi berbayar belum memiliki invoice/payment/tenggat walau izin sudah ditahan; SOP, nomor/kop, identitas pejabat, dan domain resmi belum ditetapkan. Foto acuan surat organisasi belum tersedia untuk pembandingan 1:1. Alur eksternal, invoice Graha, Midtrans, webhook, dan maintenance tidak diubah dalam Fase 6.
- File dan bukti: lihat `docs/STUDENT_ORGANIZATION_PHASE6.md`, `output/pdf/` untuk empat PDF/pratinjau dan `output/phase6/` untuk screenshot browser. Jangan menyebut sistem siap production sebelum semua celah dan keputusan kampus ditutup.

### 2026-11-17 - Koreksi final peminjaman mahasiswa gratis dan penyewaan eksternal berbayar

- Keputusan pemilik proyek: semua peminjaman mahasiswa Polinema, pribadi dan UKM/Ormawa, gratis. Kegiatan komersial/pihak luar tetap melalui validasi dan approval tetapi tidak membayar sewa. Pembayaran hanya untuk tamu eksternal Graha. Tujuan Surat Permohonan Organisasi adalah **Wadir II**; tahap approval Wadir III tetap ada dan Wadir II tambahan mengikuti konfigurasi fasilitas.
- Akar masalah: form mahasiswa menyalin tarif fasilitas dan final approval menggunakan `price_amount > 0` untuk memilih `awaiting_payment`; izin kemudian menunggu payment yang tidak pernah dibuat. Status kini ditentukan oleh jalur pemohon backend. Form mahasiswa menulis Rp0; approval akhir mahasiswa menjadi `approved` setelah seluruh tahap; izin internal tidak meminta invoice/payment. Snap, webhook, dan kedaluwarsa pembayaran dibatasi pada tamu eksternal Graha, yang tetap memerlukan invoice serta pelunasan terverifikasi untuk izin.
- Keamanan: tipe pemohon dan `user_id` pada booking terkirim tidak dapat diubah melalui model; form eksternal memaksa tipe menurut role server; webhook internal yang memiliki payment lama ditolak. Tidak ada perubahan endpoint/key Midtrans, data operasional, migration, atau cloud/production.
- Audit lokal baca saja `127.0.0.1/sifora_dev`: **0 booking internal** pada `awaiting_payment`/`waiting_payment`. Jika lingkungan lain mempunyai kasus, tinjau satu per satu dengan mandat dan approval versi aktif; jangan koreksi status secara massal.
- Pengujian terisolasi: suite penuh **179 total / 147 lulus / 32 skipped / 1426 assertion / 0 gagal**. PDF contoh Surat Permohonan dirender ulang dengan tujuan Wadir II; dokumen historis tidak ditimpa.
- File, hasil per jalur, dan masalah Fase 6 yang masih terbuka: `docs/INTERNAL_FREE_EXTERNAL_PAID_2026-11-17.md`.
- Batas akun eksternal lama: form `BookingCreate` belum memiliki invoice Graha; keputusan final ditolak dan di-rollback agar tidak memberi izin gratis. Jalur tamu eksternal Graha tetap berfungsi. Perlu keputusan produk tersendiri sebelum akun eksternal lama dipakai lagi.



```md
### YYYY-MM-DD - Judul perubahan

- Tujuan:
- Keputusan/alasan:
- Branch:
- Commit/PR:
- File/area terdampak:
- Pengujian dan hasil:
- Database/auth/otorisasi/workflow:
- Risiko atau batasan:
- Tindak lanjut:
```

### 2026-11-18 - Rekonsiliasi payment Sandbox saat tunnel mati

- Order existing `PAY-EXT-20261118-9TBMUE-9KNSLH` diperiksa read-only pada PostgreSQL lokal `sifora_dev`: booking `awaiting_payment`, payment `pending`, invoice `issued`, nominal Rp1.000.000 cocok, approval BAU dan Wadir II lengkap, belum ada event/Surat Izin, tenggat 19 November 2026 14.17 WIB. Get Status resmi Sandbox memberi HTTP 200, `settlement`, `status_code=200`, fraud `accept`, signature/order/nominal valid, dan waktu settlement 18 November 2026 14.18 WIB. Tidak ada key atau data pemohon yang dicetak.
- Penyebab webhook: aplikasi 8000, proxy 8765, dan `cloudflared` tidak aktif. Log tunnel lama berhenti 14 November 2026 pukul 19.46 WIB dan `requests.log` tidak mempunyai request transaksi 18 November. Riwayat 403 berasal dari signature salah, 404 dari order tes sintetis, dan 200 dari payload sah; route tetap mengecualikan CSRF hanya untuk webhook serta menolak input tidak sah.
- Ditambahkan `MidtransPaymentProcessor` bersama untuk webhook/Get Status, `MidtransReconciliationService`, command `midtrans:reconcile`, scheduler lima menit, recovery aman untuk settlement sebelum tenggat setelah expiry otomatis tanpa konflik, dan larangan revive otomatis untuk booking cancelled/invoice void. Snap baru mengirim Finish URL ke halaman Lacak generik dan menolak `example.com`; status browser tidak dipercaya.
- Command pada order existing sukses secara atomik: payment/invoice `paid`, booking `approved`, satu event settlement, satu Surat Izin, dan maintenance terjadwal. Replay Get Status idempoten. Tes pembayaran/invoice: 27 tes, 399 assertion lulus pada SQLite `:memory:`. Suite penuh: 174 lulus, 32 dilewati, 3 kegagalan assertion teks UI maintenance yang tidak terkait perubahan pembayaran.

### 2026-11-18 - Desain email eksternal SIFORA dan unduhan langsung Surat Izin

- Template email verifikasi, tautan pribadi, pembaruan, invoice, dan pembayaran memakai layout SIFORA dan fallback teks berbahasa Indonesia. Email pembayaran dipisah menjadi tombol PDF langsung dan lacak pribadi.
- PDF email memakai signed URL 7 hari dan hanya dapat diunduh jika invoice/payment sah, approval lengkap, dokumen aktif tersimpan, dan booking sesuai. Replay webhook/Get Status tidak mengirim email sukses dua kali. Halaman lacak publik tidak membocorkan URL unduhan.
- Preview desktop/mobile serta daftar file dan uji manual: `docs/SIFORA_EMAIL_PERMIT_2026-11-18.md` dan `output/email/`. Tes terarah 26 lulus, 410 assertion; suite penuh 180 lulus, 32 skipped, 3 gagal pada assertion teks UI maintenance yang sudah ada. Tidak ada perubahan database atau migration.

### 2026-11-18 - Verifikasi SMTP, retry email pembayaran, dan regresi maintenance

- Empat email sintetis diterima Mailpit lokal melalui SMTP, dengan HTML dan plain text; tidak ada pengajuan atau transaksi operasional dibuat. Tombol PDF teruji HTTP 200, `application/pdf`, attachment; lacak pribadi, expiry, dan signature teruji di SQLite `:memory:`.
- Pembayaran baru menandai email pending pada audit log saat settlement sah; `payments.last_notified_at` dicatat setelah pengiriman. Retry terjadwal 10 menit memulihkan PDF tertunda atau SMTP gagal dan memakai lock agar callback/retry tidak mengirim bersamaan. Pembayaran historis tanpa penanda tidak dikirim ulang otomatis. Tidak ada migration.
- Dua tes maintenance mengungkap kontrol pemulihan blokir historis hilang dari kalender; UI dipulihkan. Tes dashboard ketiga memakai assertion ringkasan lama; diselaraskan dengan KPI sekarang. Tes maintenance 15/15 lulus. Tes terarah keseluruhan 42 lulus / 640 assertion. Suite penuh 216 total / 184 lulus / 32 skipped / 1711 assertion / 0 gagal.
- Rincian file dan risiko: `docs/SIFORA_EMAIL_PERMIT_2026-11-18.md`. Tidak ada screenshot baru, perubahan database operasional, migrasi, seeder, commit, atau push.

### 2026-11-19 - Perbaikan scroll halaman publik

- Masalah: `overflow-x: hidden` pada `html` dan `body` membuat roda mouse tidak menggerakkan halaman publik di Chrome, walaupun `window.scrollTo()` masih bisa. Scrollbar juga disembunyikan secara global.
- Perbaikan: layout `resources/views/layouts/sifora.blade.php` memakai `overflow-x: clip` agar konten horizontal tetap terpotong tanpa mengunci scroll vertikal; aturan penyembunyi scrollbar dihapus. Tidak ada perubahan database atau workflow.
- Verifikasi browser lokal: Beranda, Panduan, Fasilitas, dan Lacak merespons roda mouse pada viewport 1440×800 dan 390×844; masing-masing bergulir 500 px atau sampai batas bawah. Tes halaman publik dijalankan pada SQLite testing terisolasi.

### 2026-11-19 - Footer publik dan hasil verifikasi Surat Izin

- Tujuan halaman `/verifikasi`: pengunjung memasukkan kode dari Surat Izin untuk memeriksa apakah dokumen tercatat dan masih berlaku, tanpa membuka data pribadi pemohon. Endpoint `/dokumen/verifikasi/{token}` tetap menyediakan JSON bagi integrasi.
- Masalah footer: `.sf-footer-brand` berbentuk baris sehingga label di sebelah paragraf menyusut menjadi sekitar 87–106 px dan teks menumpuk. Identitas footer sekarang disusun vertikal; label “Lingkungan Evaluasi” yang membingungkan diganti menjadi “Layanan Peminjaman Fasilitas Kampus”.
- Form verifikasi dan URL pada PDF sekarang meminta tampilan HTML. Tampilan hasil memperlihatkan status dicabut secara jelas, bukan menyebutnya dokumen sah. Respons JSON yang sudah dipakai integrasi tetap tersedia tanpa `?view=html`.
- Verifikasi browser Beranda/Panduan pada 1440×800 dan 390×844: label footer selebar 228 px, satu baris, berada di dalam kolom merek; tidak ada overflow horizontal. Tes terarah `GeneratedDocumentTest`, `OfficialPdfTest`, dan `PublicPagesRedesignTest`: 18 lulus, 175 assertion.
- Tidak ada migration, seeder, perubahan data operasional, atau perubahan alur approval/pembayaran. Belum ada commit/push.

### 2026-11-20 - Perbaikan empat test deployment dan hak akses Dashboard Wadir

- Akar masalah: subtitle Wadir II dan URL maskot berversi membuat dua assertion lama gagal. Panel Pengesahan Tarif Graha hilang dari view meski otorisasi keputusan masih ada. Daftar Pengajuan Terkini memakai delapan booking terbaru tanpa cakupan kewenangan sehingga pengajuan sebelum tahap pimpinan terlihat.
- Dashboard pimpinan kini membatasi daftar, tautan review, grafik, jumlah, dan kegiatan relevan ke booking yang sedang berada pada tahap yang boleh ditinjau atau memiliki keputusan historis pejabat itu. Panel tarif dan tombol Sahkan/Tolak tampil hanya bagi Wadir II aktif, termasuk akun dengan penugasan Wadir II dan III.
- Backend: `BookingPolicy` menuntut penugasan Wadir II aktif dan persetujuan BAU untuk akses tahap eksternal yang sedang berjalan; keputusan historis tetap bisa dibaca oleh pemutusnya. `ApprovalController` menolak keputusan leadership tanpa penugasan Wadir II. Antrean gabungan tidak lagi menawarkan pengajuan eksternal kepada leadership tanpa penugasan. Route detail admin tetap dibatasi BAU; route review memakai policy/mandat dan route keputusan memeriksa ulang tahap aktif di backend.
- Fixture test leadership yang benar-benar berperan Wadir II diberi penugasan aktif; test akun tanpa penugasan tetap membuktikan dashboard, antrean, review, dan keputusan tertolak. Test jalur akun eksternal lama tetap membuktikan larangan penerbitan izin tanpa workflow pembayaran yang tersedia. Assertion maskot menerima query versi aman dan tetap memeriksa file aset.
- File kode: `app/Http/Controllers/{ApprovalController,DashboardController,OrganizationApprovalQueueController}.php`, `app/Policies/BookingPolicy.php`, `app/Services/Dashboard/BauDashboardMetricsService.php`, `resources/views/dashboard/leadership.blade.php`. File test: `tests/Feature/{ApprovalTest,GuestBookingFlowTest,PublicPagesRedesignTest}.php`, `tests/Feature/Booking/BookingApplicationTest.php`, `tests/Feature/Dashboard/DashboardRoleSeparationTest.php`.
- Tiga file test yang diminta: **33 lulus / 461 assertion**. Suite penuh: **225 total / 193 lulus / 32 skipped / 1849 assertion / 0 gagal** pada SQLite `:memory:`. Skipped lama tidak diubah. Tidak ada screenshot/render, perubahan database operasional, migration/seeder manual, perubahan Midtrans/invoice/webhook, commit, atau push.
- Tindak lanjut: tinjau 32 test skipped secara terpisah sebelum klaim siap deployment; uji penerapan role/penugasan dengan akun nyata di staging.

### 2026-11-20 - Tailwind lokal melalui Vite untuk deployment VPS

- Akar masalah: enam Blade mandiri/layout memuat Tailwind Play CDN dan token desain SIFORA hanya didefinisikan oleh `public/js/sifora/theme-config.js` saat runtime. Ketika CDN gagal, utility dashboard/auth tidak tersedia dan script tema juga gagal karena objek `tailwind` tidak ada.
- Perbaikan: seluruh warna semantik Indigo Aurora, radius, shadow, spacing, keluarga font, dan skala tipografi dipindahkan ke konfigurasi CSS-first Tailwind v4 dalam `resources/css/app.css`. Pemindaian eksplisit mencakup Blade, JavaScript, serta class literal dari `app/**/*.php`; dark mode tetap class-based. Layout dashboard, layout publik, dan lima halaman auth mandiri sekarang memuat `resources/css/app.css` serta `resources/js/app.js` melalui `@vite`. Tidak ada Blade yang memuat Play CDN atau `theme-config.js` lagi.
- Build produksi: `npm.cmd run build` lulus dengan Vite 8.3.4; manifest menghasilkan CSS `app-pmRN0ybA.css` sebesar 146.870 byte (gzip 23,19 kB) dan JS lokal. Artefak `public/build` tetap diabaikan Git sehingga deployment wajib menjalankan `npm ci && npm run build` (atau membawa artefak build dari CI).
- Verifikasi CSS/HTML tanpa CDN: CSS build memuat token warna/radius/font dan selector penting seperti `bg-background`, `bg-surface-container`, `font-body-md`, `text-on-surface`, `sm:grid-cols-2`, `md:grid-cols-2`, dan `focus:ring-secondary`. Regresi baru `tests/Feature/Frontend/LocalTailwindAssetsTest.php` melarang Play CDN/config runtime kembali, mewajibkan Vite pada tujuh entry Blade, dan memeriksa token/sumber Tailwind v4.
- Pengujian: tes frontend baru + publik + dashboard + auth **37 lulus / 448 assertion**. Suite penuh **228 total / 196 lulus / 32 skipped / 2.045 assertion / 0 gagal** pada SQLite `:memory:`. `git diff --check` dan PHP lint test baru lulus. Skipped lama tidak diubah.
- Batas: Google Fonts dan Material Symbols masih dimuat dari Google; styling utama/layout/warna tetap lokal, tetapi font/icon dapat memakai fallback atau tidak tampil bila jaringan eksternal sepenuhnya diblokir. File legacy `public/js/sifora/theme-config.js` tidak lagi direferensikan dan dibiarkan sementara agar tidak menghapus aset tanpa keputusan cleanup terpisah.
- Tidak ada perubahan workflow, database, migration/seeder, autentikasi, PDF, Midtrans, invoice, webhook, notifikasi, commit, merge, atau push.
