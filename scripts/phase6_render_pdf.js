import { chromium } from 'playwright';
import { pathToFileURL } from 'node:url';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
const __dirname = path.dirname(fileURLToPath(import.meta.url));

(async () => {
  const browser = await chromium.launch({
    headless: true,
    executablePath: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    args: ['--no-sandbox', '--disable-gpu'],
  });
  try {
    for (const filename of [
      'SIFORA-Fase5-Surat-Permohonan-Ormawa',
      'SIFORA-Fase5-Surat-Pernyataan',
      'SIFORA-Fase5-Lampiran-Jadwal',
      'SIFORA-Fase5-Surat-Izin-Ormawa',
    ]) {
      const page = await browser.newPage({ viewport: { width: 1300, height: 1800 }, deviceScaleFactor: 1 });
      const source = path.resolve(__dirname, '../output/pdf', `${filename}.pdf`);
      const target = path.resolve(__dirname, '../output/pdf', `${filename}_phase6.png`);
      await page.goto(pathToFileURL(source).href);
      await page.waitForTimeout(4000);
      await page.screenshot({ path: target });
      console.log(target);
      await page.close();
    }
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
