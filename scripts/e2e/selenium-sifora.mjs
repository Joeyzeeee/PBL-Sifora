import { Builder, By, Key, Select, until } from 'selenium-webdriver';
import chrome from 'selenium-webdriver/chrome.js';
import fs from 'node:fs';
import path from 'node:path';

const baseURL = process.env.E2E_BASE_URL || 'http://127.0.0.1:8012';
const evidenceDir = path.resolve('output/e2e/selenium');
fs.mkdirSync(evidenceDir, { recursive: true });

const options = new chrome.Options()
    .addArguments('--headless=new', '--no-sandbox', '--disable-gpu', '--window-size=1366,900')
    .setChromeBinaryPath('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe');
let builder = new Builder().forBrowser('chrome').setChromeOptions(options);
if (process.env.CHROMEDRIVER_PATH) {
    builder = builder.setChromeService(new chrome.ServiceBuilder(process.env.CHROMEDRIVER_PATH));
}
const driver = await builder.build();
const results = [];

async function screenshot(file) {
    fs.writeFileSync(file, await driver.takeScreenshot(), 'base64');
}

async function bodyContains(pattern) {
    const source = await driver.getPageSource();
    if (!pattern.test(source)) throw new Error(`Teks tidak ditemukan: ${pattern}`);
    return source;
}

async function scenario(id, feature, expected, test) {
    const evidence = path.join(evidenceDir, `${id}.png`);
    try {
        const actual = await test();
        await screenshot(evidence);
        results.push({ id, feature, expected, actual, status: 'LULUS', evidence });
    } catch (error) {
        await screenshot(evidence).catch(() => {});
        results.push({ id, feature, expected, actual: error.message, status: 'GAGAL', evidence });
    }
}

async function statusCode() {
    return driver.executeScript('return Number(document.querySelector("meta[name=\'e2e-status\']")?.content || 0)');
}

await scenario('SE-01', 'Beranda publik', 'Beranda dan navigasi utama dapat digunakan.', async () => {
    await driver.get(baseURL);
    await driver.findElement(By.css('a[href$="/fasilitas"]'));
    return 'Beranda tampil; tautan Fasilitas ditemukan.';
});

await scenario('SE-02', 'Katalog dan detail fasilitas', 'Fasilitas aktif dan informasi detail tampil.', async () => {
    await driver.get(`${baseURL}/fasilitas`);
    await bodyContains(/Ruang Integrasi Browser/i);
    await driver.get(`${baseURL}/fasilitas/E2E-RUANG-01`);
    await bodyContains(/Maintenance setelah peminjaman/i);
    return 'Katalog dan detail fasilitas berhasil dirender.';
});

await scenario('SE-03', 'Pelacakan pengajuan', 'Kode tidak terdaftar ditangani dengan aman.', async () => {
    await driver.get(`${baseURL}/lacak`);
    const input = await driver.findElement(By.id('tracking-code'));
    await input.sendKeys('EXT-20990101-ABC123', Key.ENTER);
    await driver.wait(until.urlContains('kode='), 10000);
    await bodyContains(/tidak ditemukan|belum dapat ditemukan/i);
    return 'Kode tidak dikenal ditampilkan sebagai tidak ditemukan.';
});

await scenario('SE-04', 'Validasi login', 'Kredensial salah ditolak dengan pesan.', async () => {
    await driver.get(`${baseURL}/login`);
    await driver.findElement(By.id('identifier')).sendKeys('E2E-BAU-01');
    await driver.findElement(By.id('password')).sendKeys('salah-password', Key.ENTER);
    await driver.wait(until.elementLocated(By.css('[role=alert]')), 10000);
    await bodyContains(/tidak sesuai/i);
    return 'Login ditolak dan pesan kesalahan tampil.';
});

await scenario('SE-05', 'Login dan dashboard BAU', 'BAU berhasil membuka dashboard admin.', async () => {
    await driver.findElement(By.id('identifier')).clear();
    await driver.findElement(By.id('identifier')).sendKeys('E2E-BAU-01');
    await driver.findElement(By.id('password')).sendKeys('BrowserTest123!', Key.ENTER);
    await driver.wait(until.urlContains('/admin/dashboard'), 10000);
    await bodyContains(/Pengajuan Aktif/i);
    return 'Login BAU berhasil dan dashboard tampil.';
});

await scenario('SE-06', 'Kelola akun', 'BAU dapat membuat akun melalui UI.', async () => {
    await driver.get(`${baseURL}/admin/akun`);
    await driver.findElement(By.xpath("//*[contains(text(),'Tambah akun internal')]")).click();
    const form = await driver.findElement(By.css('form[action$="/admin/akun"]'));
    await form.findElement(By.name('name')).sendKeys('Akun Dibuat Selenium');
    await form.findElement(By.name('login_id')).sendKeys('SE-STUDENT-NEW');
    await form.findElement(By.name('email')).sendKeys('se.new@example.test');
    await new Select(await form.findElement(By.name('role'))).selectByValue('student');
    await form.findElement(By.name('password')).sendKeys('BrowserTest123!');
    await form.findElement(By.name('password_confirmation')).sendKeys('BrowserTest123!', Key.ENTER);
    await driver.wait(until.elementLocated(By.xpath("//*[contains(text(),'SE-STUDENT-NEW')]")), 10000);
    return 'Akun SE-STUDENT-NEW tersimpan dan tampil.';
});

await scenario('SE-07', 'Daftar fasilitas BAU', 'Fasilitas aktif tampil dalam pengelolaan BAU.', async () => {
    await driver.get(`${baseURL}/admin/fasilitas`);
    await bodyContains(/Ruang Integrasi Browser/i);
    return 'Fasilitas sintetis tampil pada halaman BAU.';
});

await scenario('SE-08', 'Antrean pengajuan BAU', 'Antrean pengajuan berhasil dirender.', async () => {
    await driver.get(`${baseURL}/admin/pengajuan`);
    await bodyContains(/Pengajuan|antrean/i);
    return 'Halaman antrean pengajuan tampil.';
});

await scenario('SE-09', 'Maintenance dan kalender', 'Halaman maintenance otomatis dan kalender tersedia.', async () => {
    await driver.get(`${baseURL}/admin/operasional-maintenance/otomatis`);
    await bodyContains(/Maintenance Otomatis/i);
    await driver.get(`${baseURL}/admin/operasional-maintenance/kalender`);
    await bodyContains(/Kalender/i);
    return 'Maintenance otomatis dan kalender berhasil dibuka.';
});

await scenario('SE-10', 'Kontrol akses berbasis role', 'Mahasiswa ditolak dari halaman BAU.', async () => {
    await driver.manage().deleteAllCookies();
    await driver.get(`${baseURL}/login`);
    await driver.findElement(By.id('identifier')).sendKeys('E2E-STUDENT-01');
    await driver.findElement(By.id('password')).sendKeys('BrowserTest123!', Key.ENTER);
    await driver.wait(until.urlContains('/mahasiswa/dashboard'), 10000);
    await driver.get(`${baseURL}/admin/akun`);
    await bodyContains(/403|Forbidden/i);
    return 'Halaman BAU menghasilkan respons Forbidden bagi mahasiswa.';
});

await scenario('SE-11', 'Form pengajuan mahasiswa', 'Mahasiswa dapat membuka form pengajuan lima langkah.', async () => {
    await driver.get(`${baseURL}/peminjaman/buat`);
    await bodyContains(/1\. Identitas Pengajuan/i);
    return 'Langkah pertama form pengajuan tampil.';
});

await scenario('SE-12', 'Responsivitas mobile', 'Tidak ada overflow horizontal pada lebar 390px.', async () => {
    await driver.manage().window().setRect({ width: 390, height: 844 });
    await driver.get(`${baseURL}/peminjaman/buat`);
    const overflow = await driver.executeScript('return document.documentElement.scrollWidth > window.innerWidth');
    if (overflow) throw new Error('Ditemukan overflow horizontal pada viewport 390px.');
    return 'Viewport 390x844 tanpa overflow horizontal.';
});

await scenario('SE-13', 'Panduan peminjaman', 'Panduan menampilkan persyaratan dan alur layanan.', async () => {
    await driver.manage().window().setRect({ width: 1366, height: 900 });
    await driver.get(`${baseURL}/panduan`);
    await bodyContains(/Persyaratan peminjaman/i);
    await bodyContains(/Alur peminjaman/i);
    return 'Persyaratan dan alur peminjaman tampil pada panduan.';
});

await scenario('SE-14', 'Keamanan portal maintenance publik', 'Kode tugas dan token palsu ditolak.', async () => {
    await driver.get(`${baseURL}/laporan-maintenance`);
    await driver.findElement(By.id('task_code')).sendKeys('MNT-20990101-FAKE1');
    await driver.findElement(By.id('access_token')).sendKeys('token-palsu-e2e');
    await driver.findElement(By.id('staff_code')).sendKeys('PTG-FAKE', Key.ENTER);
    await driver.wait(until.elementLocated(By.css('[role=alert]')), 10000);
    await bodyContains(/tidak valid|dicabut|kedaluwarsa/i);
    return 'Kredensial maintenance palsu ditolak tanpa membuka detail.';
});

await scenario('SE-15', 'Kontrol visibilitas kata sandi', 'Tombol mata menampilkan lalu menyembunyikan kata sandi.', async () => {
    await driver.manage().deleteAllCookies();
    await driver.get(`${baseURL}/login`);
    const password = await driver.findElement(By.id('password'));
    await password.sendKeys('BrowserTest123!');
    const toggle = await driver.findElement(By.css('[data-password-toggle]'));
    await toggle.click();
    if (await password.getAttribute('type') !== 'text') throw new Error('Kata sandi tidak ditampilkan.');
    await toggle.click();
    if (await password.getAttribute('type') !== 'password') throw new Error('Kata sandi tidak disembunyikan.');
    return 'Kontrol tampil/sembunyikan kata sandi bekerja dua arah.';
});

await scenario('SE-16', 'Pencarian akun internal', 'BAU dapat mencari akun berdasarkan ID login.', async () => {
    await driver.manage().deleteAllCookies();
    await driver.get(`${baseURL}/login`);
    await driver.findElement(By.id('identifier')).sendKeys('E2E-BAU-01');
    await driver.findElement(By.id('password')).sendKeys('BrowserTest123!', Key.ENTER);
    await driver.wait(until.urlContains('/admin/dashboard'), 10000);
    await driver.get(`${baseURL}/admin/akun`);
    await driver.findElement(By.css('[aria-label="Cari akun"]')).sendKeys('SE-STUDENT-NEW', Key.ENTER);
    await bodyContains(/SE-STUDENT-NEW/i);
    return 'Pencarian menemukan akun SE-STUDENT-NEW.';
});

await scenario('SE-17', 'Perlindungan akun BAU sendiri', 'BAU tidak dapat menonaktifkan akunnya sendiri.', async () => {
    await driver.get(`${baseURL}/admin/akun`);
    const card = await driver.findElement(By.xpath("//details[contains(.,'E2E-BAU-01')]"));
    await card.findElement(By.css('summary')).click();
    await new Select(await card.findElement(By.css('select[name=account_status]'))).selectByValue('inactive');
    await card.findElement(By.xpath(".//button[normalize-space()='Simpan perubahan']")).click();
    await driver.wait(until.elementLocated(By.css('[role=alert]')), 10000);
    await bodyContains(/tidak dapat mencabut akses BAU akun sendiri/i);
    return 'Penonaktifan akun BAU sendiri ditolak oleh sistem.';
});

await scenario('SE-18', 'Pembuatan organisasi', 'BAU membuat organisasi mahasiswa melalui UI.', async () => {
    await driver.get(`${baseURL}/admin/organisasi`);
    await driver.findElement(By.xpath("//summary[normalize-space()='Tambah organisasi']")).click();
    const form = await driver.findElement(By.css('form[action$="/admin/organisasi"]'));
    await form.findElement(By.name('name')).sendKeys('Organisasi Selenium E2E');
    await form.findElement(By.name('abbreviation')).sendKeys('OSE');
    await new Select(await form.findElement(By.name('type'))).selectByValue('student_activity_unit');
    await form.findElement(By.xpath(".//button[normalize-space()='Simpan organisasi']")).click();
    await driver.wait(async () => /Organisasi Selenium E2E/i.test(await driver.getPageSource()), 10000);
    await bodyContains(/Organisasi Selenium E2E/i);
    return 'Organisasi OSE berhasil dibuat dan tampil.';
});

await scenario('SE-19', 'Keanggotaan organisasi', 'BAU menambahkan mahasiswa aktif sebagai anggota.', async () => {
    const section = await driver.findElement(By.xpath("//section[contains(.,'Organisasi Selenium E2E')]"));
    const memberForm = await section.findElement(By.xpath(".//form[.//select[@name='user_id']]"));
    await new Select(await memberForm.findElement(By.name('user_id'))).selectByVisibleText('Mahasiswa Uji Browser (E2E-STUDENT-01)');
    await memberForm.findElement(By.name('position')).sendKeys('Ketua Pelaksana E2E');
    await memberForm.findElement(By.xpath(".//button[normalize-space()='Simpan anggota']")).click();
    await bodyContains(/Mahasiswa Uji Browser[\s\S]*Ketua Pelaksana E2E/i);
    return 'Mahasiswa ditambahkan sebagai Ketua Pelaksana E2E.';
});

await scenario('SE-20', 'Laporan dan filter periode', 'BAU menerapkan rentang tanggal laporan.', async () => {
    await driver.get(`${baseURL}/admin/laporan`);
    await driver.executeScript("const e=arguments[0];e.value='2026-01-01';e.dispatchEvent(new Event('input',{bubbles:true}));", await driver.findElement(By.name('from')));
    await driver.executeScript("const e=arguments[0];e.value='2026-12-31';e.dispatchEvent(new Event('input',{bubbles:true}));", await driver.findElement(By.name('to')));
    await driver.findElement(By.xpath("//button[normalize-space()='Terapkan']")).click();
    await driver.wait(until.urlContains('from=2026-01-01'), 10000);
    await bodyContains(/Fasilitas terdaftar|Pengajuan/i);
    return 'Filter periode diterapkan dan ringkasan laporan tampil.';
});

await scenario('SE-21', 'Pengelolaan tarif sewa', 'BAU dapat membuka halaman tarif sewa.', async () => {
    await driver.get(`${baseURL}/admin/tarif-sewa`);
    await bodyContains(/Tarif|tarif harian/i);
    return 'Halaman tarif sewa dan informasi tarif tampil.';
});

await scenario('SE-22', 'Validasi wizard mahasiswa', 'Wizard menolak langkah kegiatan yang kosong.', async () => {
    await driver.manage().deleteAllCookies();
    await driver.get(`${baseURL}/login`);
    await driver.findElement(By.id('identifier')).sendKeys('E2E-STUDENT-01');
    await driver.findElement(By.id('password')).sendKeys('BrowserTest123!', Key.ENTER);
    await driver.wait(until.urlContains('/mahasiswa/dashboard'), 10000);
    await driver.get(`${baseURL}/peminjaman/buat`);
    await driver.findElement(By.xpath("//button[normalize-space()='Lanjut']")).click();
    await driver.wait(until.elementLocated(By.xpath("//*[contains(text(),'2. Informasi Kegiatan')]")), 10000);
    await driver.findElement(By.xpath("//button[normalize-space()='Lanjut']")).click();
    await driver.wait(until.elementLocated(By.css('[role=alert]')), 10000);
    return 'Wizard tetap pada langkah 2 dan menampilkan validasi.';
});

await scenario('SE-23', 'Wizard multi-langkah dan cek jadwal', 'Data kegiatan diterima dan jadwal dapat diperiksa.', async () => {
    await driver.findElement(By.css('[wire\\:model="event_name"]')).sendKeys('Seminar Integrasi Selenium Kompleks');
    await driver.findElement(By.css('[wire\\:model="participant_count"]')).sendKeys('40');
    await driver.findElement(By.css('[wire\\:model="purpose"]')).sendKeys('Memvalidasi alur wizard Selenium secara menyeluruh.');
    await driver.findElement(By.xpath("//button[normalize-space()='Lanjut']")).click();
    await driver.wait(until.elementLocated(By.xpath("//*[contains(text(),'3. Fasilitas dan Jadwal')]")), 10000);
    await new Select(await driver.findElement(By.css('[wire\\:model\\.live="facility_id"]'))).selectByVisibleText('Ruang Integrasi Browser · Kapasitas 80');
    const future = new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10);
    for (const [model, value] of [['booking_date', future], ['start_time', '09:00'], ['end_time', '11:00']]) {
        const element = await driver.findElement(By.css(`[wire\\:model="${model}"]`));
        await driver.executeScript("const e=arguments[0];e.value=arguments[1];e.dispatchEvent(new Event('input',{bubbles:true}));e.dispatchEvent(new Event('change',{bubbles:true}));", element, value);
    }
    await driver.findElement(By.xpath("//button[normalize-space()='Periksa jadwal']")).click();
    await driver.wait(until.elementLocated(By.css('[role=status]')), 10000);
    return `Langkah jadwal tampil dan slot ${future} 09:00–11:00 berhasil diperiksa.`;
});

await scenario('SE-24', 'Navigasi mundur wizard', 'Tombol Kembali mempertahankan data kegiatan.', async () => {
    await driver.findElement(By.xpath("//button[normalize-space()='Kembali']")).click();
    await driver.wait(until.elementLocated(By.xpath("//*[contains(text(),'2. Informasi Kegiatan')]")), 10000);
    const value = await driver.findElement(By.css('[wire\\:model="event_name"]')).getAttribute('value');
    if (value !== 'Seminar Integrasi Selenium Kompleks') throw new Error(`Data berubah: ${value}`);
    return 'Navigasi kembali berhasil dan data kegiatan tetap tersimpan.';
});

await scenario('SE-25', 'Logout dan proteksi sesi', 'Logout mengakhiri sesi dan route privat meminta login.', async () => {
    await driver.get(`${baseURL}/mahasiswa/dashboard`);
    const logoutForm = await driver.findElement(By.css('form[action$="/logout"]'));
    await driver.executeScript('arguments[0].requestSubmit()', logoutForm);
    await driver.wait(until.urlContains('/login'), 10000);
    await driver.get(`${baseURL}/admin/dashboard`);
    await driver.wait(until.urlContains('/login'), 10000);
    return 'Logout berhasil; route privat kembali mengarahkan ke login.';
});

await driver.quit();
fs.writeFileSync(path.resolve('output/e2e/selenium-results.json'), JSON.stringify(results, null, 2));
console.log(JSON.stringify(results, null, 2));
if (results.some((result) => result.status === 'GAGAL')) process.exitCode = 1;

