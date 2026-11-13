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

## Template entri berikutnya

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
