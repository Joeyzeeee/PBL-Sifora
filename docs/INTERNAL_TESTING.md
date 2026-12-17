# Pengujian alur internal SIFORA

Jalankan perintah berikut dari root repository.

```powershell
php artisan test --compact --group=internal
php artisan test --compact
```

Kelompok `internal` menguji mahasiswa, Ormawa, dosen, BAU, dan Wadir. Suite penuh juga menjalankan tes regresi modul eksternal dengan respons HTTP palsu. PHPUnit memakai SQLite in-memory, mailer `array`, dan antrean `sync`. Permintaan HTTP keluar melalui Laravel harus mempunyai respons yang dipalsukan oleh tes.

## Menyiapkan uji browser lokal

Jalankan blok ini di PowerShell baru dari root repository. Basis data, session, dan penyimpanan dokumen berada di direktori uji terpisah.

```powershell
$siforaTestRelative = 'storage/app/internal-testing-' + [guid]::NewGuid().ToString('N')
$siforaTestPath = Join-Path (Get-Location).Path $siforaTestRelative
New-Item -ItemType Directory -Path $siforaTestPath | Out-Null
New-Item -ItemType Directory -Path (Join-Path $siforaTestPath 'framework/views'), (Join-Path $siforaTestPath 'framework/sessions') | Out-Null
$siforaTestDb = (New-Item -ItemType File -Path (Join-Path $siforaTestPath 'testing.sqlite')).FullName

$env:APP_ENV = 'testing'
$env:APP_CONFIG_CACHE = "$siforaTestRelative/config.php"
$env:APP_URL = 'http://127.0.0.1:8011'
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = $siforaTestDb
$env:DB_URL = '(null)'
$env:LARAVEL_STORAGE_PATH = $siforaTestPath
$env:SESSION_DRIVER = 'file'
$env:SESSION_COOKIE = 'sifora_internal_testing_session'
$env:SESSION_DOMAIN = '(null)'
$env:SESSION_SECURE_COOKIE = 'false'
$env:CACHE_STORE = 'array'
$env:MAIL_MAILER = 'array'
$env:QUEUE_CONNECTION = 'sync'
$env:BROADCAST_CONNECTION = 'null'
$env:SIFORA_STAGING_DEMO_ENABLED = 'false'
$env:MIDTRANS_PRODUCTION = 'false'
$env:MIDTRANS_SERVER_KEY = '(null)'
$env:MIDTRANS_CLIENT_KEY = '(null)'
$env:MIDTRANS_SIGNATURE_SECRET_KEY = '(null)'
$env:SIFORA_DOCUMENTS_OFFICIALLY_APPROVED = 'false'
$env:SIFORA_PUBLIC_DOCUMENT_BASE_URL = '(null)'
$env:SIFORA_PERMIT_SIGNATORY_NAME = '(null)'
$env:SIFORA_PERMIT_SIGNATORY_NIP = '(null)'
$env:APP_KEY = (php artisan key:generate --show).Trim()
```

Jalankan blok berikut sekali di PowerShell yang sama. Pemeriksaan menghentikan setup jika koneksi efektif atau lokasi berkas berbeda dari nilai proses yang baru disiapkan. Seeder menginisialisasi empat role `web`, kemudian skrip membuat satu akun BAU fiktif.

```powershell
@'
<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$connection = DB::connection();
throw_unless(
    $app->environment('testing') && $connection->getName() === 'sqlite' && $connection->getDriverName() === 'sqlite'
    && $connection->getDatabaseName() === getenv('DB_DATABASE') && is_file($connection->getDatabaseName()),
    RuntimeException::class, 'Koneksi uji tidak sesuai.'
);
throw_unless(Artisan::call('migrate', ['--database' => 'sqlite']) === 0, RuntimeException::class, 'Migrasi SQLite uji gagal.');
throw_unless(Artisan::call('db:seed', ['--class' => Database\Seeders\InternalTestingRoleSeeder::class]) === 0, RuntimeException::class, 'Inisialisasi role gagal.');

$bau = App\Models\User::factory()->create([
    'name' => 'Akun BAU Pengujian', 'login_id' => 'UJI-BAU-01',
    'email' => 'bau@example.test', 'account_status' => 'active', 'must_change_password' => true,
]);
$bau->assignRole('bau');
echo "SQLite pengujian dan akun BAU fiktif siap.\n";
'@ | php
```

Dari terminal yang sama jalankan `php artisan serve --host=127.0.0.1 --port=8011`. Buka `http://127.0.0.1:8011`, masuk dengan ID BAU uji dan kata sandi awal factory `password`, lalu ganti kata sandi. Jika manifest Vite belum tersedia, siapkan aset lokal dengan `npm run build`. Gunakan hanya akun, nama, identitas, dan data fasilitas fiktif. Jalankan uji ini di loopback. Antarmuka uji yang dibuka ke publik memerlukan penanda **PENGUJIAN — BUKAN LAYANAN RESMI** sebelum ditayangkan.

## Skenario uji

1. **BAU.** Buat akun mahasiswa, dosen pembina, dan pimpinan melalui Kelola Akun. Buat fasilitas aktif dengan jam operasional, kapasitas, dan durasi maintenance minimal 15 menit. Buat organisasi dan anggota. Catat mandat dan jabatan aktif untuk Ketua, Pembina, Presiden BEM, Wadir III, serta Wadir II melalui Kelola Periode, Jabatan & Mandat. Gunakan akun terpisah untuk pemohon dan pemberi persetujuan.
2. **Mahasiswa pribadi.** Masuk, pilih fasilitas dan slot, lalu kirim formulir lima langkah. Coba slot yang sama dengan akun mahasiswa lain dan periksa pesan bentrok. Setujui sebagai BAU, lalu sebagai Wadir II. Periksa status `approved`, riwayat keputusan, dan unduhan izin pada akun pemohon. Periksa bahwa akun mahasiswa lain tidak dapat membuka dokumen tersebut.
3. **Mahasiswa/Ormawa.** Coba kirim sebelum mandat aktif. Setelah BAU mencatat mandat, kirim dengan data yang sama dan lampirkan proposal sesuai aturan formulir. Ikuti urutan Ketua, Pembina, BEM, Wadir III, BAU, lalu Wadir II jika diwajibkan untuk kode fasilitas. Coba memproses langkah BAU lebih awal dan pastikan ditolak. Kegiatan komersial dan kegiatan yang melibatkan pihak luar tetap gratis. Ulangi dengan mandat dicabut dan pastikan pengiriman ditolak.
4. **Dosen.** Masuk sebagai Pembina dan tinjau antrean organisasi binaan. Setujui atau tolak pengajuan terpisah dan periksa riwayatnya. Ulangi dengan akun Pembina dari organisasi lain untuk memastikan penolakan akses dan keputusan. Alur pribadi dosen yang sudah ada dapat dibuka melalui `/peminjaman/buat`.
5. **Wadir.** Bandingkan antrean Wadir III dan Wadir II. Coba membuka dan memproses tahap milik jabatan lainnya. Ulangi dengan akun `leadership` tanpa jabatan aktif. Periksa aktor, jabatan, waktu, dan hasil keputusan pada riwayat.
6. **Maintenance.** Setelah pengajuan disetujui, periksa blok pascapakai pada Operasional & Maintenance. Jika serah terima dikonfigurasi, periksa juga jadwal serah terima. Sesudah waktu yang ditetapkan, konfirmasikan fasilitas siap melalui BAU dan periksa pelepasan blok serta riwayat tindakan.

Surat permohonan dapat tersedia sebelum keputusan. Surat Izin mengikuti persetujuan terakhir yang diwajibkan. Alur internal ini tidak memerlukan invoice, webhook, signed link, atau transaksi Midtrans.
