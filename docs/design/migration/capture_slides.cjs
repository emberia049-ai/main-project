const http = require('http');
const { spawn } = require('child_process');
const fs = require('fs');
const path = require('path');

async function main() {
    const chromePath = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
    const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
    const browserBin = fs.existsSync(chromePath) ? chromePath : edgePath;

    const userDataDir = path.join(process.env.TEMP || 'C:\\Temp', 'cdp_slides_' + Date.now());
    fs.mkdirSync(userDataDir, { recursive: true });

    const port = 9542;
    const proc = spawn(browserBin, [
        '--remote-debugging-port=' + port,
        '--user-data-dir=' + userDataDir,
        '--headless=new',
        '--disable-gpu',
        '--window-size=1440,900',
        'about:blank'
    ]);

    await new Promise(r => setTimeout(r, 1200));

    const listRes = await new Promise((res, rej) => {
        http.get('http://127.0.0.1:' + port + '/json/list', r => {
            let d = ''; r.on('data', c => d += c); r.on('end', () => res(JSON.parse(d)));
        }).on('error', rej);
    });

    const target = listRes.find(t => t.type === 'page' && !t.url.startsWith('chrome-extension://')) || listRes.find(t => t.url === 'about:blank') || listRes[0];
    console.log('Selected target:', target.url);
    const ws = new WebSocket(target.webSocketDebuggerUrl);

    let id = 1;
    const pending = new Map();
    ws.onmessage = e => {
        const j = JSON.parse(e.data);
        if (j.id && pending.has(j.id)) pending.get(j.id)(j.result);
    };
    const send = (method, params = {}) => new Promise(res => {
        const mid = id++;
        pending.set(mid, res);
        ws.send(JSON.stringify({ id: mid, method, params }));
    });

    await new Promise(r => ws.onopen = r);
    await send('Page.enable');
    await send('Runtime.enable');

    // Desktop 1440x900
    await send('Emulation.setDeviceMetricsOverride', {
        width: 1440,
        height: 900,
        deviceScaleFactor: 1,
        mobile: false
    });

    console.log('Navigating to http://127.0.0.1:8000/ ...');
    await send('Page.navigate', { url: 'http://127.0.0.1:8000/' });
    await new Promise(r => setTimeout(r, 2500));

    // Wait for fonts & halt auto-play
    await send('Runtime.evaluate', {
        expression: `
            (async () => {
                await document.fonts.ready;
                const hero = document.querySelector('.bh-hero-showcase');
                if (hero) hero.dispatchEvent(new MouseEvent('mouseenter'));
            })()
        `,
        awaitPromise: true
    });
    await new Promise(r => setTimeout(r, 600));

    const artifactDir = 'C:\\Users\\NAJAM\\.gemini\\antigravity\\brain\\8c57fc59-9a56-4679-b046-86b56831f88d';

    // Slide 1 Desktop
    console.log('Capturing Slide 1 (Inverter & Power Hub)...');
    await send('Runtime.evaluate', {
        expression: `
            (async () => {
                const dots = document.querySelectorAll('.bh-hero-dot');
                if (dots[0]) dots[0].click();
                await new Promise(r => setTimeout(r, 600));
            })()
        `,
        awaitPromise: true
    });
    let shot = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync(path.join(artifactDir, 'storefront_hero_slide1.png'), Buffer.from(shot.data, 'base64'));

    // Slide 2 Desktop
    console.log('Capturing Slide 2 (Solar TOPCon)...');
    await send('Runtime.evaluate', {
        expression: `
            (async () => {
                const dots = document.querySelectorAll('.bh-hero-dot');
                if (dots[1]) dots[1].click();
                await new Promise(r => setTimeout(r, 600));
            })()
        `,
        awaitPromise: true
    });
    shot = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync(path.join(artifactDir, 'storefront_hero_slide2.png'), Buffer.from(shot.data, 'base64'));

    // Slide 3 Desktop
    console.log('Capturing Slide 3 (LiFePO4 ESS Storage)...');
    await send('Runtime.evaluate', {
        expression: `
            (async () => {
                const dots = document.querySelectorAll('.bh-hero-dot');
                if (dots[2]) dots[2].click();
                await new Promise(r => setTimeout(r, 600));
            })()
        `,
        awaitPromise: true
    });
    shot = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync(path.join(artifactDir, 'storefront_hero_slide3.png'), Buffer.from(shot.data, 'base64'));

    // Switch to Mobile 390x844
    console.log('Switching to Mobile Viewport (390x844)...');
    await send('Emulation.setDeviceMetricsOverride', {
        width: 390,
        height: 844,
        deviceScaleFactor: 2,
        mobile: true
    });
    await new Promise(r => setTimeout(r, 800));

    // Mobile Slide 1
    console.log('Capturing Mobile Slide 1...');
    await send('Runtime.evaluate', {
        expression: `
            (async () => {
                const dots = document.querySelectorAll('.bh-hero-dot');
                if (dots[0]) dots[0].click();
                await new Promise(r => setTimeout(r, 600));
            })()
        `,
        awaitPromise: true
    });
    shot = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync(path.join(artifactDir, 'storefront_hero_mobile_slide1.png'), Buffer.from(shot.data, 'base64'));

    // Mobile Slide 2
    console.log('Capturing Mobile Slide 2...');
    await send('Runtime.evaluate', {
        expression: `
            (async () => {
                const dots = document.querySelectorAll('.bh-hero-dot');
                if (dots[1]) dots[1].click();
                await new Promise(r => setTimeout(r, 600));
            })()
        `,
        awaitPromise: true
    });
    shot = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync(path.join(artifactDir, 'storefront_hero_mobile_slide2.png'), Buffer.from(shot.data, 'base64'));

    // Mobile Slide 3
    console.log('Capturing Mobile Slide 3...');
    await send('Runtime.evaluate', {
        expression: `
            (async () => {
                const dots = document.querySelectorAll('.bh-hero-dot');
                if (dots[2]) dots[2].click();
                await new Promise(r => setTimeout(r, 600));
            })()
        `,
        awaitPromise: true
    });
    shot = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync(path.join(artifactDir, 'storefront_hero_mobile_slide3.png'), Buffer.from(shot.data, 'base64'));

    console.log('All 6 desktop and mobile screenshots captured cleanly!');
    ws.close();
    proc.kill();
    process.exit(0);
}

main().catch(err => {
    console.error(err);
    process.exit(1);
});
