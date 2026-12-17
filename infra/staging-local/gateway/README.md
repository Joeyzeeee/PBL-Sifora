# Gateway notifikasi Midtrans untuk staging lokal

Gateway ini adalah service Nginx **opsional** pada project Compose `sifora-stage6b2p`. Profil `gateway` mengikat port host hanya pada `127.0.0.1:18480`. Tidak ada tunnel atau endpoint HTTPS publik yang diaktifkan oleh konfigurasi ini.

## Rute lokal

| Metode dan path | Perlakuan |
| --- | --- |
| `POST /midtrans/webhook` dengan `Content-Type: application/json` | Body JSON diteruskan tanpa transformasi ke `http://app:8080/midtrans/webhook`. Laravel tetap memverifikasi signature, order ID, nominal, status, dan relasi pembayaran. |
| `GET /finish` | Halaman HTML statis berisi informasi umum. Tidak memuat token, identitas, status paid, atau panggilan ke aplikasi. |
| Metode/path lain | Ditolak dengan 404 atau 405. Query string pada dua path yang diizinkan ditolak dengan 400. |

Body request dibatasi 64 KB; tipe selain JSON ditolak dengan 415. Tidak ada Basic Auth atau header kustom yang diwajibkan untuk webhook. Access log gateway dimatikan agar payload dan URL tidak tersimpan di sana. File konfigurasi dan halaman finish dipasang read-only; gateway tidak mendapat mount `.env`, database, Mailpit, atau storage. Service berada pada network Compose yang sama hanya untuk meneruskan webhook ke `app:8080`; tidak ada proxy dinamis berdasarkan input pengguna.

## Gerbang HTTPS publik yang belum diaktifkan

Rancangan: **Midtrans Sandbox → hostname HTTPS sementara dengan sertifikat valid dan TLS 1.2 → tunnel yang disetujui operator → `127.0.0.1:18480` → gateway → app staging khusus webhook**. Halaman `/finish` berhenti di gateway dan tidak diteruskan ke Laravel. Tunnel harus meneruskan method, path, dan body webhook tanpa mengubah JSON. Jangan arahkan tunnel ke `127.0.0.1:18080`, PostgreSQL, Mailpit, Docker API, atau VPS aktif. Jangan mengubah URL notifikasi pada dashboard merchant bersama; gunakan `X-Override-Notification` per transaksi demo. Pastikan penyedia tunnel mendukung TLS 1.2 pada endpoint publik, sertifikat valid, dan hostname tunggal yang disetujui. Pengujian TLS publik belum mungkin dilakukan sebelum operator memilih penyedia dan hostname.

Sebelum tunnel dibuka, operator perlu meninjau penyedia, hostname, routing, masa hidup tunnel, dan rencana penutupan. Persetujuan operator adalah syarat eksplisit Tahap 6B.2-P6. Pemeriksaan lokal berikut telah dilakukan tanpa tunnel: `/finish` 200, POST JSON webhook tidak valid diteruskan dan dijawab aplikasi 400, body respons sama dengan akses langsung, metode lain 405, path privat 404, query 400, tipe salah 415, body >64 KB 413. Header `X-Forwarded-Proto` dari gateway ditetapkan `https` untuk rancangan tunnel HTTPS; jangan memperlakukan header klien sebagai bukti pembayaran.

## Konfigurasi privat setelah hostname disetujui

Gunakan hanya `output/stage6b2p/local.env` yang diabaikan Git. Operator berwenang memasang **Server Key** dan **Signature Secret Key** dari merchant Sandbox yang sama, tanpa mengirim nilainya ke chat atau repository. Kunci Server memerlukan izin yang sesuai untuk Snap Checkout Write dan pembacaan Status API; keberadaan kunci belum membuktikan izin atau masa berlakunya. Jangan memakai kunci Production.

Variabel file privat yang perlu diisi pada tahap terotorisasi berikutnya:

```text
STAGE6B2P_MIDTRANS_SERVER_KEY=<diisi privat>
STAGE6B2P_MIDTRANS_SIGNATURE_SECRET_KEY=<diisi privat>
STAGE6B2P_MIDTRANS_OVERRIDE_ENABLED=true
STAGE6B2P_MIDTRANS_OVERRIDE_URL=https://<hostname-disetujui>/midtrans/webhook
STAGE6B2P_MIDTRANS_OVERRIDE_HOST=<hostname-disetujui>
STAGE6B2P_MIDTRANS_OVERRIDE_PATH=/midtrans/webhook
STAGE6B2P_MIDTRANS_FINISH_URL=https://<hostname-disetujui>/finish
STAGE6B2P_MIDTRANS_FINISH_HOST=<hostname-disetujui>
STAGE6B2P_MIDTRANS_FINISH_PATH=/finish
```

`STAGE6B2P_APP_URL` tetap localhost; `callbacks.finish` demo staging memakai URL HTTPS statis di atas. Setelah konfigurasi disetujui, app, queue, dan scheduler perlu dibuat ulang **tanpa rebuild source dan tanpa menghapus volume** agar environment baru terbaca; lakukan hanya pada tahap terotorisasi. Mode demo tetap nonaktif sampai seluruh prasyarat diverifikasi.

## Pemeriksaan lokal

Aktifkan hanya gateway lokal pada project yang sudah terverifikasi:

```powershell
$env:DOCKER_CONFIG = Join-Path (Get-Location).Path 'output/stage6b2p/docker-config'
docker compose --profile gateway --env-file output/stage6b2p/local.env -f infra/staging-local/compose.yaml up -d --no-deps --no-build gateway
docker compose --profile gateway --env-file output/stage6b2p/local.env -f infra/staging-local/compose.yaml exec -T gateway nginx -t
```

Tidak ada instruksi pembukaan tunnel pada dokumen ini. Hentikan gateway lokal saja bila tidak dibutuhkan dengan `docker compose --profile gateway --env-file output/stage6b2p/local.env -f infra/staging-local/compose.yaml stop gateway`; perintah tersebut tidak menghapus volume.
