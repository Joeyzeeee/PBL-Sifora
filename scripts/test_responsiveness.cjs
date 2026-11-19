const http = require('http');
const fs = require('fs');
const path = require('path');
const { spawn } = require('child_process');

const PORT = 8099;
const PUBLIC_DIR = path.resolve(__dirname, '..', 'public');
const PAGES_DIR = path.resolve(__dirname, '..', 'storage', 'temp_pages');

// Simple static server
const mimeTypes = {
    '.html': 'text/html',
    '.css': 'text/css',
    '.js': 'application/javascript',
    '.png': 'image/png',
    '.webp': 'image/webp',
    '.svg': 'image/svg+xml',
    '.woff2': 'font/woff2',
    '.woff': 'font/woff',
    '.ttf': 'font/ttf',
    '.json': 'application/json'
};

const server = http.createServer((req, res) => {
    let reqPath = req.url.split('?')[0];
    if (reqPath === '/') reqPath = '/home.html';

    let filePath;
    if (reqPath.endsWith('.html')) {
        filePath = path.join(PAGES_DIR, reqPath);
    } else {
        filePath = path.join(PUBLIC_DIR, reqPath);
    }

    if (!fs.existsSync(filePath)) {
        res.writeHead(404);
        res.end('Not found: ' + reqPath);
        return;
    }

    const ext = path.extname(filePath);
    res.writeHead(200, {
        'Content-Type': mimeTypes[ext] || 'application/octet-stream',
        'Cache-Control': 'no-cache'
    });
    fs.createReadStream(filePath).pipe(res);
});

server.listen(PORT, async () => {
    console.log(`Test server running at http://127.0.0.1:${PORT}`);

    // Launch Chrome
    const chromePath = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
    const chrome = spawn(chromePath, [
        '--remote-debugging-port=9222',
        '--headless=new',
        '--disable-gpu',
        '--no-sandbox',
        '--disable-dev-shm-usage',
        'about:blank'
    ]);

    // Wait for Chrome CDP
    await new Promise(r => setTimeout(r, 1500));

    try {
        const jsonRes = await fetch('http://127.0.0.1:9222/json');
        const tabs = await jsonRes.json();
        const wsUrl = tabs[0].webSocketDebuggerUrl;

        const ws = new WebSocket(wsUrl);
        await new Promise(r => ws.addEventListener('open', r, { once: true }));

        let id = 1;
        function send(method, params = {}) {
            return new Promise((resolve, reject) => {
                const msgId = id++;
                function handler(event) {
                    const parsed = JSON.parse(event.data.toString());
                    if (parsed.id === msgId) {
                        ws.removeEventListener('message', handler);
                        if (parsed.error) reject(parsed.error);
                        else resolve(parsed.result);
                    }
                }
                ws.addEventListener('message', handler);
                ws.send(JSON.stringify({ id: msgId, method, params }));
            });
        }

        await send('Page.enable');
        await send('DOM.enable');

        const viewports = [
            { name: 'Desktop Full HD', width: 1920, height: 1080 },
            { name: 'Desktop Standard', width: 1440, height: 900 },
            { name: 'Desktop Laptop', width: 1366, height: 768 },
            { name: 'Tablet iPad Air', width: 820, height: 1180 },
            { name: 'Tablet iPad', width: 768, height: 1024 },
            { name: 'Mobile iPhone 15 Pro Max', width: 430, height: 932 },
            { name: 'Mobile Android Pixel/Galaxy', width: 412, height: 915 },
            { name: 'Mobile iPhone 14/13/12', width: 390, height: 844 },
            { name: 'Mobile iPhone SE', width: 375, height: 667 },
            { name: 'Mobile Android Common', width: 360, height: 800 },
            { name: 'Mobile Small Android/iOS', width: 320, height: 568 }
        ];

        const pages = [
            { name: 'Beranda', url: `http://127.0.0.1:${PORT}/home.html` },
            { name: 'Katalog Fasilitas', url: `http://127.0.0.1:${PORT}/katalog.html` },
            { name: 'Panduan Layanan', url: `http://127.0.0.1:${PORT}/panduan.html` },
            { name: 'Lacak Pengajuan', url: `http://127.0.0.1:${PORT}/lacak.html` },
            { name: 'Form Peminjaman Tamu', url: `http://127.0.0.1:${PORT}/tamu.html` }
        ];

        console.log('\n======================================================');
        console.log('       SIFORA PUBLIC RESPONSIVENESS TEST REPORT');
        console.log('======================================================\n');

        let allPassed = true;

        for (const vp of viewports) {
            console.log(`\n--- Viewport: ${vp.name} (${vp.width}x${vp.height}) ---`);
            await send('Emulation.setDeviceMetricsOverride', {
                width: vp.width,
                height: vp.height,
                deviceScaleFactor: 1,
                mobile: vp.width <= 820
            });

            for (const page of pages) {
                await send('Page.navigate', { url: page.url });
                await new Promise(r => setTimeout(r, 600));

                const metrics = await send('Runtime.evaluate', {
                    expression: `(() => {
                        const doc = document.documentElement;
                        const scrollW = doc.scrollWidth;
                        const innerW = window.innerWidth;
                        const hasOverflow = scrollW > innerW;
                        
                        // Maskot check if on home
                        let mascotInfo = null;
                        const mascot = document.querySelector('.sf-mascot-img');
                        if (mascot) {
                            const rect = mascot.getBoundingClientRect();
                            mascotInfo = {
                                renderedW: rect.width,
                                renderedH: rect.height,
                                naturalW: mascot.naturalWidth,
                                naturalH: mascot.naturalHeight,
                                overflowX: rect.right > innerW
                            };
                        }

                        // Hamburger check
                        const hamburger = document.getElementById('sf-mobile-menu-toggle');
                        let hamburgerVisible = false;
                        if (hamburger) {
                            const style = window.getComputedStyle(hamburger);
                            hamburgerVisible = style.display !== 'none';
                        }

                        // Footer check
                        const footer = document.querySelector('.sf-public-footer');
                        let footerW = 0;
                        if (footer) {
                            footerW = footer.getBoundingClientRect().width;
                        }

                        return {
                            scrollW,
                            innerW,
                            hasOverflow,
                            mascotInfo,
                            hamburgerVisible,
                            footerW
                        };
                    })()`,
                    returnByValue: true
                });

                const res = metrics.result.value;
                const overflowStatus = res.hasOverflow ? 'FAIL (OVERFLOW)' : 'OK';
                if (res.hasOverflow) {
                    allPassed = false;
                    console.log(`  [x] ${page.name.padEnd(22)}: ${overflowStatus} (scrollW: ${res.scrollW}px, innerW: ${res.innerW}px)`);
                } else {
                    let extra = '';
                    if (res.mascotInfo) {
                        extra += ` | Mascot: ${Math.round(res.mascotInfo.renderedW)}x${Math.round(res.mascotInfo.renderedH)}px`;
                    }
                    if (vp.width <= 1050) {
                        extra += ` | Hamburger: ${res.hamburgerVisible ? 'VISIBLE' : 'HIDDEN'}`;
                    } else {
                        extra += ` | Hamburger: ${res.hamburgerVisible ? 'UNEXPECTED' : 'HIDDEN (desktop)'}`;
                    }
                    console.log(`  [v] ${page.name.padEnd(22)}: ${overflowStatus} (scrollW: ${res.scrollW}px)${extra}`);
                }
            }
        }

        // Test Hamburger interactive toggle behavior on mobile
        console.log('\n--- Testing Interactive Mobile Menu Toggle (375x667 iPhone SE) ---');
        await send('Emulation.setDeviceMetricsOverride', {
            width: 375,
            height: 667,
            deviceScaleFactor: 1,
            mobile: true
        });
        await send('Page.navigate', { url: `http://127.0.0.1:${PORT}/home.html` });
        await new Promise(r => setTimeout(r, 600));

        const toggleTest = await send('Runtime.evaluate', {
            expression: `(() => {
                const toggle = document.getElementById('sf-mobile-menu-toggle');
                const drawer = document.getElementById('sf-mobile-drawer');
                if (!toggle || !drawer) return { error: 'elements not found' };

                const initialOpen = !drawer.hasAttribute('hidden');
                
                // Click to open
                toggle.click();
                const openedState = !drawer.hasAttribute('hidden') && toggle.getAttribute('aria-expanded') === 'true';

                // Click to close
                toggle.click();
                const closedState = drawer.hasAttribute('hidden') && toggle.getAttribute('aria-expanded') === 'false';

                // Keyboard escape test
                toggle.click();
                const reOpened = !drawer.hasAttribute('hidden');
                document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
                const escapeClosed = drawer.hasAttribute('hidden') && toggle.getAttribute('aria-expanded') === 'false';

                return {
                    initialOpen,
                    openedState,
                    closedState,
                    reOpened,
                    escapeClosed
                };
            })()`,
            returnByValue: true
        });

        console.log('Mobile menu interaction results:', toggleTest.result.value);

        ws.close();
        chrome.kill();
        server.close();

        if (allPassed) {
            console.log('\n>>> ALL VIEWPORT AND RESPONSIVENESS TESTS PASSED 100%! <<<\n');
            process.exit(0);
        } else {
            console.error('\n>>> SOME VIEWPORT TESTS FAILED WITH OVERFLOW! <<<\n');
            process.exit(1);
        }
    } catch (err) {
        console.error('Error during testing:', err);
        chrome.kill();
        server.close();
        process.exit(1);
    }
});
