import { chromium } from 'playwright';
import fs from 'node:fs';
import path from 'node:path';

const baseURL = process.env.E2E_BASE_URL || 'http://127.0.0.1:8012';
const evidenceDir = path.resolve('output/e2e/playwright');
fs.mkdirSync(evidenceDir, { recursive: true });

const browser = await chromium.launch({
    headless: true,
    executablePath: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
});
const context = await browser.newContext({ viewport: { width: 1366, height: 900 } });
const page = await context.newPage();
const results = [];

async function scenario(id, feature, expected, test) {
    const evidence = path.join(evidenceDir, `${id}.png`);
    try {
        const actual = await test();
        await page.screenshot({ path: evidence, fullPage: true });
        results.push({ id, feature, expected, actual, status: 'LULUS', evidence });
    } catch (error) {
        await page.screenshot({ path: evidence, fullPage: true }).catch(() => {});
        results.push({ id, feature, expected, actual: error.message, status: 'GAGAL', evidence });
    }
}

const bodyContains = async (pattern) => {
    const content = await page.locator('body').innerText();
    if (!pattern.test(content)) throw new Error(`Teks tidak ditemukan: ${pattern}`);
    return content;
};

await scenario('PW-01', 'Beranda publik', 'Beranda tampil dan navigasi Fasilitas tersedia.', async () => {
    const response = await page.goto(baseURL, { waitUntil: 'domcontentloaded' });
    if (response?.status() !== 200) throw new Error(`HTTP ${response?.status()}`);
    await page.locator('a[href$="/fasilitas"]').first().waitFor({ state: 'attached' });
    return 'HTTP 200; navigasi Fasilitas tampil.';
});

await scenario('PW-02', 'Katalog dan detail fasilitas', 'Fasilitas aktif tampil dan halaman detail dapat dibuka.', async () => {
    await page.goto(`${baseURL}/fasilitas`, { waitUntil: 'domcontentloaded' });
    await bodyContains(/Ruang Integrasi Browser/i);
    await page.goto(`${baseURL}/fasilitas/E2E-RUANG-01`, { waitUntil: 'domcontentloaded' });
    await bodyContains(/Maintenance setelah peminjaman/i);
    return 'Fasilitas sintetis tampil; detail dan informasi maintenance terbaca.';
});

await scenario('PW-03', 'Pelacakan pengajuan', 'Kode yang tidak terdaftar ditolak tanpa membocorkan data.', async () => {
    await page.goto(`${baseURL}/lacak`, { waitUntil: 'domcontentloaded' });
    await page.locator('#tracking-code').fill('EXT-20990101-ABC123');
    await page.getByRole('button', { name: 'Lacak Pengajuan' }).click();
    await page.waitForLoadState('domcontentloaded');
    await bodyContains(/tidak ditemukan|belum dapat ditemukan/i);
    return 'Kode tidak dikenal ditampilkan sebagai tidak ditemukan.';
});

await scenario('PW-04', 'Validasi login', 'Kredensial salah menampilkan pesan dan tetap di halaman login.', async () => {
    await page.goto(`${baseURL}/login`, { waitUntil: 'domcontentloaded' });
    await page.locator('#identifier').fill('E2E-BAU-01');
    await page.locator('#password').fill('salah-password');
    await page.locator('[data-login-form] button[type=submit]').click();
    await page.locator('[role=alert]').waitFor();
    await bodyContains(/tidak sesuai/i);
    if (!page.url().endsWith('/login')) throw new Error(`URL tidak tetap di login: ${page.url()}`);
    return 'Pesan kredensial tidak sesuai tampil; login ditolak.';
});

await scenario('PW-05', 'Login dan dashboard BAU', 'BAU berhasil login dan diarahkan ke dashboard admin.', async () => {
    await page.locator('#identifier').fill('E2E-BAU-01');
    await page.locator('#password').fill('BrowserTest123!');
    await page.locator('[data-login-form] button[type=submit]').click();
    await page.waitForURL(/\/admin\/dashboard/);
    await bodyContains(/Pengajuan Aktif/i);
    return 'Login berhasil; dashboard BAU dan ringkasan pengajuan tampil.';
});

await scenario('PW-06', 'Kelola akun', 'BAU dapat membuat akun internal melalui antarmuka.', async () => {
    await page.goto(`${baseURL}/admin/akun`, { waitUntil: 'domcontentloaded' });
    await page.getByText('Tambah akun internal', { exact: false }).click();
    const form = page.locator('form[action$="/admin/akun"]').first();
    await form.locator('[name=name]').fill('Akun Dibuat Playwright');
    await form.locator('[name=login_id]').fill('PW-STUDENT-NEW');
    await form.locator('[name=email]').fill('pw.new@example.test');
    await form.locator('[name=role]').selectOption('student');
    await form.locator('[name=password]').fill('BrowserTest123!');
    await form.locator('[name=password_confirmation]').fill('BrowserTest123!');
    await form.getByRole('button').click();
    await bodyContains(/PW-STUDENT-NEW/i);
    return 'Akun PW-STUDENT-NEW tersimpan dan tampil pada daftar.';
});

await scenario('PW-07', 'Daftar fasilitas BAU', 'Fasilitas aktif dapat dilihat oleh BAU.', async () => {
    const response = await page.goto(`${baseURL}/admin/fasilitas`, { waitUntil: 'domcontentloaded' });
    if (response?.status() !== 200) throw new Error(`HTTP ${response?.status()}`);
    await bodyContains(/Ruang Integrasi Browser/i);
    return 'HTTP 200; fasilitas sintetis tampil di pengelolaan BAU.';
});

await scenario('PW-08', 'Antrean pengajuan BAU', 'Halaman antrean pengajuan dapat diakses.', async () => {
    const response = await page.goto(`${baseURL}/admin/pengajuan`, { waitUntil: 'domcontentloaded' });
    if (response?.status() !== 200) throw new Error(`HTTP ${response?.status()}`);
    await bodyContains(/Pengajuan|antrean/i);
    return 'HTTP 200; antrean pengajuan BAU berhasil dirender.';
});

await scenario('PW-09', 'Maintenance dan kalender', 'Maintenance otomatis dan kalender fasilitas dapat dibuka.', async () => {
    let response = await page.goto(`${baseURL}/admin/operasional-maintenance/otomatis`, { waitUntil: 'domcontentloaded' });
    if (response?.status() !== 200) throw new Error(`Maintenance HTTP ${response?.status()}`);
    await bodyContains(/Maintenance Otomatis/i);
    response = await page.goto(`${baseURL}/admin/operasional-maintenance/kalender`, { waitUntil: 'domcontentloaded' });
    if (response?.status() !== 200) throw new Error(`Kalender HTTP ${response?.status()}`);
    return 'Kedua halaman merespons HTTP 200.';
});

await scenario('PW-10', 'Kontrol akses berbasis role', 'Mahasiswa tidak dapat membuka halaman admin BAU.', async () => {
    await context.clearCookies();
    await page.goto(`${baseURL}/login`, { waitUntil: 'domcontentloaded' });
    await page.locator('#identifier').fill('E2E-STUDENT-01');
    await page.locator('#password').fill('BrowserTest123!');
    await page.locator('[data-login-form] button[type=submit]').click();
    await page.waitForURL(/\/mahasiswa\/dashboard/);
    const response = await page.goto(`${baseURL}/admin/akun`, { waitUntil: 'domcontentloaded' });
    if (response?.status() !== 403) throw new Error(`Diharapkan HTTP 403, aktual ${response?.status()}`);
    return 'Akses langsung mahasiswa ke /admin/akun menghasilkan HTTP 403.';
});

await scenario('PW-11', 'Form pengajuan mahasiswa', 'Form lima langkah dapat dibuka oleh mahasiswa.', async () => {
    const response = await page.goto(`${baseURL}/peminjaman/buat`, { waitUntil: 'domcontentloaded' });
    if (response?.status() !== 200) throw new Error(`HTTP ${response?.status()}`);
    await bodyContains(/1\. Identitas Pengajuan/i);
    return 'HTTP 200; langkah pertama form pengajuan tampil.';
});

await scenario('PW-12', 'Responsivitas mobile', 'Halaman pengajuan tidak memiliki overflow horizontal pada 390px.', async () => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(`${baseURL}/peminjaman/buat`, { waitUntil: 'domcontentloaded' });
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
    if (overflow) throw new Error('Ditemukan overflow horizontal pada viewport 390px.');
    return 'Viewport 390x844 tanpa overflow horizontal.';
});

await scenario('PW-13', 'Panduan peminjaman', 'Panduan menampilkan persyaratan dan alur peminjaman.', async () => {
    await page.setViewportSize({ width: 1366, height: 900 });
    const response = await page.goto(`${baseURL}/panduan`, { waitUntil: 'domcontentloaded' });
    if (response?.status() !== 200) throw new Error(`HTTP ${response?.status()}`);
    await bodyContains(/Persyaratan peminjaman/i);
    await bodyContains(/Alur peminjaman/i);
    return 'Panduan HTTP 200; persyaratan dan alur peminjaman tampil.';
});

await scenario('PW-14', 'Keamanan portal maintenance publik', 'Kode tugas dan token palsu ditolak.', async () => {
    await page.goto(`${baseURL}/laporan-maintenance`, { waitUntil: 'domcontentloaded' });
    await page.locator('#task_code').fill('MNT-20990101-FAKE1');
    await page.locator('#access_token').fill('token-palsu-e2e');
    await page.locator('#staff_code').fill('PTG-FAKE');
    await page.getByRole('button', { name: /Verifikasi|Lanjutkan/i }).click();
    await page.locator('[role=alert]').waitFor();
    await bodyContains(/tidak valid|dicabut|kedaluwarsa/i);
    return 'Kredensial maintenance palsu ditolak tanpa membuka detail tugas.';
});

await scenario('PW-15', 'Kontrol visibilitas kata sandi', 'Tombol mata mengubah password menjadi teks dan kembali.', async () => {
    await context.clearCookies();
    await page.goto(`${baseURL}/login`, { waitUntil: 'domcontentloaded' });
    const password = page.locator('#password');
    await password.fill('BrowserTest123!');
    await page.locator('[data-password-toggle]').click();
    if (await password.getAttribute('type') !== 'text') throw new Error('Kata sandi tidak ditampilkan.');
    await page.locator('[data-password-toggle]').click();
    if (await password.getAttribute('type') !== 'password') throw new Error('Kata sandi tidak disembunyikan kembali.');
    return 'Kontrol tampil/sembunyikan kata sandi bekerja dua arah.';
});

await scenario('PW-16', 'Pencarian akun internal', 'BAU mencari akun berdasarkan ID login.', async () => {
    await context.clearCookies();
    await page.goto(`${baseURL}/login`, { waitUntil: 'domcontentloaded' });
    await page.locator('#identifier').fill('E2E-BAU-01');
    await page.locator('#password').fill('BrowserTest123!');
    await page.locator('[data-login-form] button[type=submit]').click();
    await page.waitForURL(/\/admin\/dashboard/);
    await page.goto(`${baseURL}/admin/akun`, { waitUntil: 'domcontentloaded' });
    await page.getByLabel('Cari akun').fill('PW-STUDENT-NEW');
    await page.getByRole('button', { name: 'Cari' }).click();
    await bodyContains(/PW-STUDENT-NEW/i);
    return 'Pencarian menemukan akun PW-STUDENT-NEW dan menyaring daftar.';
});

await scenario('PW-17', 'Perlindungan akun BAU sendiri', 'BAU tidak dapat menonaktifkan aksesnya sendiri.', async () => {
    await page.goto(`${baseURL}/admin/akun`, { waitUntil: 'domcontentloaded' });
    const card = page.locator('details').filter({ hasText: 'E2E-BAU-01' }).first();
    await card.locator('summary').click();
    await card.locator('select[name=account_status]').selectOption('inactive');
    await card.getByRole('button', { name: 'Simpan perubahan' }).click();
    await page.locator('[role=alert]').waitFor();
    await bodyContains(/tidak dapat mencabut akses BAU akun sendiri/i);
    return 'Upaya menonaktifkan akun sendiri ditolak dengan pesan proteksi.';
});

await scenario('PW-18', 'Pembuatan organisasi', 'BAU membuat organisasi mahasiswa melalui UI.', async () => {
    await page.goto(`${baseURL}/admin/organisasi`, { waitUntil: 'domcontentloaded' });
    await page.getByText('Tambah organisasi', { exact: true }).click();
    const form = page.locator('form[action$="/admin/organisasi"]').first();
    await form.locator('[name=name]').fill('Organisasi Playwright E2E');
    await form.locator('[name=abbreviation]').fill('OPW');
    await form.locator('[name=type]').selectOption('student_activity_unit');
    await form.getByRole('button', { name: 'Simpan organisasi' }).click();
    await bodyContains(/Organisasi Playwright E2E/i);
    return 'Organisasi OPW berhasil dibuat dan tampil pada daftar.';
});

await scenario('PW-19', 'Keanggotaan organisasi', 'BAU menambahkan mahasiswa aktif sebagai anggota organisasi.', async () => {
    const section = page.locator('section').filter({ hasText: 'Organisasi Playwright E2E' }).first();
    const form = section.locator('form').filter({ has: page.locator('select[name=user_id]') });
    await form.locator('select[name=user_id]').selectOption({ label: 'Mahasiswa Uji Browser (E2E-STUDENT-01)' });
    await form.locator('[name=position]').fill('Ketua Pelaksana E2E');
    await form.getByRole('button', { name: 'Simpan anggota' }).click();
    await page.locator('section').filter({ hasText: 'Organisasi Playwright E2E' }).getByText(/Mahasiswa Uji Browser.*Ketua Pelaksana E2E/s).waitFor();
    return 'Mahasiswa berhasil ditambahkan dengan posisi Ketua Pelaksana E2E.';
});

await scenario('PW-20', 'Laporan dan filter periode', 'BAU menerapkan rentang tanggal laporan.', async () => {
    await page.goto(`${baseURL}/admin/laporan`, { waitUntil: 'domcontentloaded' });
    await page.locator('[name=from]').fill('2026-01-01');
    await page.locator('[name=to]').fill('2026-12-31');
    await page.getByRole('button', { name: 'Terapkan' }).click();
    if (!page.url().includes('from=2026-01-01') || !page.url().includes('to=2026-12-31')) throw new Error(`Filter URL tidak lengkap: ${page.url()}`);
    await bodyContains(/Pengajuan|Fasilitas terdaftar/i);
    return 'Filter periode diterapkan dan ringkasan laporan tetap tampil.';
});

await scenario('PW-21', 'Pengelolaan tarif sewa', 'BAU dapat membuka halaman tarif harian.', async () => {
    const response = await page.goto(`${baseURL}/admin/tarif-sewa`, { waitUntil: 'domcontentloaded' });
    if (response?.status() !== 200) throw new Error(`HTTP ${response?.status()}`);
    await bodyContains(/Tarif|tarif harian/i);
    return 'Halaman tarif sewa merespons HTTP 200 dan informasi tarif tampil.';
});

await scenario('PW-22', 'Validasi wizard mahasiswa', 'Wizard menolak langkah kegiatan yang belum diisi.', async () => {
    await context.clearCookies();
    await page.goto(`${baseURL}/login`, { waitUntil: 'domcontentloaded' });
    await page.locator('#identifier').fill('E2E-STUDENT-01');
    await page.locator('#password').fill('BrowserTest123!');
    await page.locator('[data-login-form] button[type=submit]').click();
    await page.waitForURL(/\/mahasiswa\/dashboard/);
    await page.goto(`${baseURL}/peminjaman/buat`, { waitUntil: 'domcontentloaded' });
    await page.getByRole('button', { name: 'Lanjut' }).click();
    await page.getByText('2. Informasi Kegiatan').waitFor();
    await page.getByRole('button', { name: 'Lanjut' }).click();
    await page.locator('[role=alert]').waitFor();
    return 'Wizard tetap di langkah 2 dan menampilkan validasi isian wajib.';
});

await scenario('PW-23', 'Wizard multi-langkah dan cek jadwal', 'Data kegiatan diterima, langkah jadwal tampil, dan jadwal dapat diperiksa.', async () => {
    await page.getByLabel('Nama kegiatan').fill('Seminar Integrasi Browser Kompleks');
    await page.getByLabel('Perkiraan peserta').fill('40');
    await page.getByLabel('Tujuan kegiatan').fill('Memvalidasi alur wizard Playwright secara menyeluruh.');
    await page.getByRole('button', { name: 'Lanjut' }).click();
    await page.getByText('3. Fasilitas dan Jadwal').waitFor();
    await page.getByLabel('Fasilitas').selectOption({ index: 1 });
    const future = new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10);
    await page.getByLabel('Tanggal pertama').fill(future);
    await page.getByLabel('Jam mulai').fill('09:00');
    await page.getByLabel('Jam selesai').fill('11:00');
    await page.getByRole('button', { name: 'Periksa jadwal' }).click();
    await page.locator('[role=status]').waitFor();
    return `Langkah 3 tampil; fasilitas dipilih dan jadwal ${future} 09:00–11:00 dinyatakan dapat diperiksa.`;
});

await scenario('PW-24', 'Navigasi mundur wizard', 'Tombol Kembali mempertahankan data kegiatan.', async () => {
    await page.getByRole('button', { name: 'Kembali' }).click();
    await page.getByText('2. Informasi Kegiatan').waitFor();
    const value = await page.getByLabel('Nama kegiatan').inputValue();
    if (value !== 'Seminar Integrasi Browser Kompleks') throw new Error(`Data berubah: ${value}`);
    return 'Kembali ke langkah 2 berhasil dan data nama kegiatan tetap tersimpan.';
});

await scenario('PW-25', 'Logout dan proteksi sesi', 'Logout mengakhiri sesi dan route privat kembali meminta login.', async () => {
    await page.goto(`${baseURL}/mahasiswa/dashboard`, { waitUntil: 'domcontentloaded' });
    await page.locator('form[action$="/logout"] button').first().click();
    await page.waitForURL(/\/login/);
    await page.goto(`${baseURL}/admin/dashboard`, { waitUntil: 'domcontentloaded' });
    if (!page.url().includes('/login')) throw new Error(`Route privat tidak mengarah ke login: ${page.url()}`);
    return 'Logout berhasil; akses route privat setelah logout diarahkan ke login.';
});

await browser.close();
fs.writeFileSync(path.resolve('output/e2e/playwright-results.json'), JSON.stringify(results, null, 2));
console.log(JSON.stringify(results, null, 2));
if (results.some((result) => result.status === 'GAGAL')) process.exitCode = 1;

