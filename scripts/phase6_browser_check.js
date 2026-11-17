import { chromium } from 'playwright';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import fs from 'node:fs';

const dirname = path.dirname(fileURLToPath(import.meta.url));
const output = path.resolve(dirname, '../output/phase6');
fs.mkdirSync(output, { recursive: true });

const browser = await chromium.launch({ headless: true,
  executablePath: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
  args: ['--no-sandbox', '--disable-gpu'] });
try {
  const context = await browser.newContext({ viewport: { width: 1366, height: 900 } });
  const page = await context.newPage();
  const failures = [];
  page.on('pageerror', error => failures.push(error.message));
  await page.goto('http://127.0.0.1:8096/login', { waitUntil: 'domcontentloaded' });
  await page.locator('#identifier').fill('PHASE6-STUDENT-TEST');
  await page.locator('#password').fill('Phase6BrowserOnly!');
  await page.locator('form[data-login-form] button[type=submit]').click();
  await page.waitForURL(url => !url.pathname.endsWith('/login'), { timeout: 15000 });
  await page.goto('http://127.0.0.1:8096/peminjaman/buat', { waitUntil: 'domcontentloaded' });
  await page.getByText('1. Identitas Pengajuan').waitFor();
  await page.screenshot({ path: path.join(output, 'form-desktop-step1.png'), fullPage: true });
  await page.setViewportSize({ width: 390, height: 844 });
  await page.screenshot({ path: path.join(output, 'form-mobile-step1.png'), fullPage: true });
  const mobileOverflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
  await page.setViewportSize({ width: 1366, height: 900 });

  await page.locator('input[type=radio][value=organization]').check();
  await page.locator('select').first().selectOption({ index: 1 });
  await page.getByPlaceholder('Contoh: Ketua pelaksana').fill('Ketua Pelaksana Uji');
  await page.getByRole('button', { name: 'Lanjut' }).click();
  await page.getByText('2. Informasi Kegiatan').waitFor();
  await page.getByLabel('Nama kegiatan').fill('Seminar Pengujian Browser');
  await page.getByLabel('Tujuan kegiatan').fill('Audit tampilan formulir organisasi');
  await page.getByLabel('Perkiraan peserta').fill('20');
  await page.getByRole('button', { name: 'Lanjut' }).click();
  await page.getByText('3. Fasilitas dan Jadwal').waitFor();
  await page.locator('select').first().selectOption({ index: 1 });
  await page.getByLabel('Tanggal pertama').fill('2026-12-10');
  await page.getByLabel('Jam mulai').fill('09:00');
  await page.getByLabel('Jam selesai').fill('11:00');
  await page.getByRole('button', { name: 'Lanjut' }).click();
  await page.getByText('4. Persyaratan').waitFor();
  const uploadCompleted = page.waitForResponse(response => response.url().includes('/upload-file') && response.status() === 200);
  await page.locator('input[type=file]').first().setInputFiles(
    path.resolve(dirname, '../output/pdf/SIFORA-Fase5-Surat-Pernyataan.pdf'));
  await uploadCompleted;
  await page.waitForLoadState('networkidle');
  await page.locator('input[type=checkbox]').last().check();
  await page.getByRole('button', { name: 'Lanjut' }).click();
  try {
    await page.getByText('5. Pratinjau dan Kirim').waitFor({ timeout: 10000 });
  } catch (error) {
    await page.screenshot({ path: path.join(output, 'form-step4-debug.png'), fullPage: true });
    console.log((await page.locator('main').innerText()).slice(-5000));
    throw error;
  }
  await page.screenshot({ path: path.join(output, 'form-desktop-step5.png'), fullPage: true });
  await page.setViewportSize({ width: 390, height: 844 });
  await page.screenshot({ path: path.join(output, 'form-mobile-step5.png'), fullPage: true });
  const previewOverflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
  console.log(JSON.stringify({ login: 'ok', stepsVisible: 5, desktop: 'ok',
    mobileOverflow, previewOverflow, pageErrors: failures, output }, null, 2));
  if (mobileOverflow || previewOverflow || failures.length) process.exitCode = 1;
} finally {
  await browser.close();
}
