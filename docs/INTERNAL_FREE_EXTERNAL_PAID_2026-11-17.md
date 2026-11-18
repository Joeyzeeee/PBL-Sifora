# Koreksi bisnis: peminjaman internal gratis, penyewaan eksternal berbayar

Tanggal: 17 November 2026. Keputusan pemilik proyek: mahasiswa Politeknik Negeri Malang, pribadi maupun UKM/Ormawa, tidak membayar sewa fasilitas. Pihak luar dan kegiatan komersial pada acara mahasiswa tetap memicu validasi proposal/approval, tetapi tidak mengubahnya menjadi sewa eksternal. Penyewaan berbayar hanya melalui jalur tamu eksternal Graha.

## Akar masalah

`StudentBookingWizard` dan form `BookingCreate` lama menyalin `facilities.rental_price` ke `bookings.price_amount` untuk mahasiswa. `OrganizationApprovalService` dan `ApprovalController` kemudian memilih `awaiting_payment` hanya berdasarkan nominal lebih dari nol. `PermitService` memakai nominal itu untuk mewajibkan payment `paid`, walau tidak ada invoice/checkout mahasiswa. Webhook dan job kedaluwarsa juga masih dapat menyentuh booking internal lama yang memiliki payment record. Ini adalah ketidaksesuaian ketentuan bisnis, bukan kebutuhan membangun pembayaran mahasiswa.

## Perbaikan

- Pembuatan draf/submit mahasiswa selalu menyimpan `price_amount=0`, tanpa `payment_due_at` atau `pricing_snapshot` sewa. Form lama juga menetapkan nol untuk mahasiswa. Flag pihak luar dan komersial tetap tersimpan dan proposal tetap wajib sesuai aturan formulir.
- Setelah semua approval organisasi kanonik lengkap, termasuk Wadir II jika konfigurasi fasilitas mewajibkan, booking menjadi `approved` dan Surat Izin terbit tanpa invoice/payment. Approval mahasiswa pribadi juga selesai sebagai `approved` tanpa pembayaran. Nominal lama pada booking yang **baru selesai melalui approval** dinormalkan menjadi nol saat keputusan final; tidak ada pembaruan massal booking historis.
- `BookingWorkflowService` menolak perubahan booking mahasiswa ke `awaiting_payment`/`waiting_payment`. `Booking` menolak perubahan `applicant_type` atau `user_id` pada booking yang sudah diajukan melalui Eloquent. Form eksternal berakun tetap memaksa tipe `external` berdasarkan role server; wizard mahasiswa hanya mengizinkan `student`/`organization` dan mandat sah untuk organisasi.
- `PermitService` memisahkan aturan berdasarkan jenis pemohon: mahasiswa internal memerlukan approval, bukan payment; tamu eksternal memerlukan invoice **dan** payment berstatus `paid` dengan nominal/booking yang konsisten; akun eksternal lama tetap memerlukan payment backend. Nominal nol pada tamu tidak membuka izin.
- Checkout Snap, webhook, dan job kedaluwarsa pembayaran dibatasi pada booking tamu eksternal Graha. Signature, nominal, status transaksi, endpoint, dan kredensial Midtrans tidak diubah. `GrahaInvoiceService` tetap memakai tarif harian resmi dan menerbitkan invoice setelah BAU serta pimpinan menyetujui.
- Tujuan Surat Permohonan Organisasi ditetapkan **Wakil Direktur II Politeknik Negeri Malang** sesuai jawaban pemilik proyek. Konfigurasi dan contoh PDF baru diperbarui. Snapshot PDF lama tidak ditulis ulang.

## Pengajuan existing dan database

Audit baca saja terhadap koneksi terverifikasi `127.0.0.1:5432/sifora_dev` pada 17 November menemukan **0 booking** bertipe `student`/`organization` yang berstatus `awaiting_payment` atau `waiting_payment`. Tidak ada status, pembayaran, invoice, atau booking existing yang diubah. Tidak ada migration, seeder, atau akses cloud/production.

Jika lingkungan lain memiliki booking internal tertahan, jangan jalankan pembaruan massal. BAU perlu meninjau tiap booking: identitas mahasiswa, mandat dan organisasi, approval versi aktif, konflik jadwal, riwayat pembayaran/invoice, lalu membuat keputusan koreksi per booking dengan backup dan audit log. Jangan mengubah booking yang masih kurang approval menjadi `approved`.

## Pengujian

- Tes terarah internal, organisasi, eksternal, invoice Graha, webhook, dan maintenance berjalan di database testing terisolasi. **64 tes lulus, 639 assertion** pada kelompok internal/eksternal sebelum penyesuaian satu tes maintenance historis. Tes maintenance setelah penyesuaian: **15 lulus, 204 assertion**.
- Kasus internal: pribadi dan organisasi pada fasilitas dengan tarif sewa tetap Rp0; acara komersial dan peserta luar tetap gratis; Wadir II tambahan tetap wajib bila dikonfigurasi; izin tidak terbit sebelum approval lengkap, lalu terbit tanpa payment. Manipulasi tipe pemohon lewat Livewire dan perubahan tipe pada booking terkirim ditolak.
- Kasus eksternal: invoice Graha tetap dibuat setelah approval, checkout memakai URL Snap Sandbox, webhook bertanda tangan sah dan nominal cocok baru mencatat pelunasan, izin tertahan sebelum pelunasan, dan notifikasi webhook untuk payment internal ditolak. Ini memakai HTTP/SDK yang di-fake di pengujian; tidak melakukan transaksi Midtrans nyata.
- Suite penuh final: **179 total, 147 lulus, 32 dilewati, 1426 assertion, 0 gagal** (`php artisan test --compact`).
- Setelah suite penuh, satu asersi tambahan membuktikan approval akhir akun eksternal lama dikembalikan HTTP 409 tanpa menyimpan keputusan setengah jalan; `BookingApplicationTest` terarah **13 lulus, 73 assertion**. Tidak ada perubahan kode aplikasi setelah suite penuh tersebut.

## File terdampak

- Model dan service: `app/Models/Booking.php`, `app/Services/Booking/{OrganizationApprovalService,BookingWorkflowService,PermitService,BookingPaymentExpiryService,MidtransSnapService}.php`.
- Form/controller: `app/Livewire/Bookings/{StudentBookingWizard,BookingCreate}.php`, `app/Http/Controllers/{ApprovalController,PaymentWebhookController}.php`, `resources/views/livewire/bookings/student-booking-wizard.blade.php`.
- Konfigurasi/dokumen: `config/sifora.php`, `.env.example`, `scripts/render_phase5_previews.php`, `output/pdf/SIFORA-Fase5-Surat-Permohonan-Ormawa.pdf`, `docs/{STUDENT_ORGANIZATION_PHASE5,STUDENT_ORGANIZATION_PHASE6,TEAM_HANDOFF}.md`, dan laporan ini.
- Tes/audit: `tests/Feature/{ApprovalTest,PaymentWebhookTest,GuestBookingFlowTest}.php`, `tests/Feature/Booking/{BookingApplicationTest,StudentBookingWizardTest,OrganizationApprovalWorkflowTest}.php`, `tests/Feature/Maintenance/MaintenanceModuleTest.php`, `scripts/audit_internal_payment_local.php`.

## Batas yang tersisa dari Fase 6

Dashboard masih bergantung pada Tailwind CDN; browser uji tanpa akses CDN menunjukkan layout mobile rusak. Uji end-to-end dengan aktor nyata dan PostgreSQL testing terpisah belum dilakukan. Nama/NIP penanda tangan, domain verifikasi publik, kop/nomor resmi dan flag pengesahan dokumen masih perlu ditetapkan kampus. Penetapan Wadir II sebagai tujuan surat tidak otomatis menetapkan semua hal tersebut. Sistem belum dinyatakan siap production.

Form akun eksternal lama (`BookingCreate`) masih dapat membuat pengajuan, tetapi jalur itu tidak memiliki penerbitan invoice Graha. Keputusan approval akhirnya kini ditolak dengan HTTP 409 dan di-rollback agar tidak memberikan izin gratis atau meninggalkan keputusan setengah tersimpan. Jalur tamu eksternal Graha adalah jalur sewa yang telah diuji. Booking akun eksternal lama perlu ditinjau terpisah sebelum alur itu digunakan lagi; tidak ada data existing yang diubah otomatis.
