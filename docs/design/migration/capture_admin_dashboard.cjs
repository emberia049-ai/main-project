const http = require('http');
const { spawn } = require('child_process');
const fs = require('fs');
const path = require('path');

async function main() {
    const chromePath = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
    const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
    const browserBin = fs.existsSync(chromePath) ? chromePath : edgePath;

    const userDataDir = path.join(process.env.TEMP || 'C:\\Temp', 'cdp_admin_dash_' + Date.now());
    fs.mkdirSync(userDataDir, { recursive: true });

    const port = 9529;
    const proc = spawn(browserBin, [
        '--remote-debugging-port=' + port,
        '--user-data-dir=' + userDataDir,
        '--headless=new',
        '--disable-gpu',
        '--disable-extensions',
        '--window-size=1440,1080',
        'about:blank'
    ]);

    await new Promise(r => setTimeout(r, 1500));

    const listRes = await new Promise((resolve, reject) => {
        http.get('http://127.0.0.1:' + port + '/json/list', res => {
            let data = '';
            res.on('data', chunk => data += chunk);
            res.on('end', () => resolve(JSON.parse(data)));
        }).on('error', reject);
    });

    const target = listRes.find(t => t.type === 'page' && !t.url.startsWith('chrome-extension')) || listRes[0];
    const ws = new WebSocket(target.webSocketDebuggerUrl);

    let msgId = 1;
    const pending = new Map();
    ws.onmessage = (event) => {
        const json = JSON.parse(event.data);
        if (json.id && pending.has(json.id)) {
            const { resolve, reject } = pending.get(json.id);
            pending.delete(json.id);
            if (json.error) reject(json.error);
            else resolve(json.result);
        }
    };

    function send(method, params = {}) {
        return new Promise((resolve, reject) => {
            const id = msgId++;
            pending.set(id, { resolve, reject });
            ws.send(JSON.stringify({ id, method, params }));
        });
    }

    await new Promise(r => ws.onopen = r);

    await send('Page.enable');
    await send('DOM.enable');
    await send('Network.enable');

    console.log('Navigating to login page...');
    await send('Page.navigate', { url: 'http://127.0.0.1:8000/login' });
    await new Promise(r => setTimeout(r, 2000));

    // Fill credentials
    console.log('Entering credentials...');
    await send('Runtime.evaluate', {
        expression: `
            (function() {
                const inputs = Array.from(document.querySelectorAll('input'));
                const userIn = inputs.find(i => i.placeholder && i.placeholder.includes('admin') || i.type === 'text') || inputs[0];
                const passIn = inputs.find(i => i.type === 'password');
                if (userIn) {
                    userIn.value = 'admin';
                    userIn.dispatchEvent(new Event('input', { bubbles: true }));
                }
                if (passIn) {
                    passIn.value = '123456';
                    passIn.dispatchEvent(new Event('input', { bubbles: true }));
                }
            })()
        `
    });

    await new Promise(r => setTimeout(r, 500));

    console.log('Submitting login form...');
    await send('Runtime.evaluate', {
        expression: `
            (function() {
                const btn = document.querySelector('.bh-form button[type="submit"]') || document.querySelector('button[type="submit"]');
                if (btn) btn.click();
            })()
        `
    });

    // Wait for redirect to admin
    console.log('Waiting for admin dashboard navigation...');
    await new Promise(r => setTimeout(r, 3500));

    const evalUrl = await send('Runtime.evaluate', { expression: 'window.location.href' });
    console.log('Current URL after submit:', evalUrl.result.value);

    // If not on /admin, force navigate to /admin since session is authenticated
    if (!evalUrl.result.value.includes('/admin')) {
        await send('Page.navigate', { url: 'http://127.0.0.1:8000/admin' });
        await new Promise(r => setTimeout(r, 3000));
    }

    // Wait for Chart.js animations and AJAX calls to settle
    await new Promise(r => setTimeout(r, 3000));

    const artifactDir = 'C:\\Users\\NAJAM\\.gemini\\antigravity\\brain\\8c57fc59-9a56-4679-b046-86b56831f88d';

    // Capture Fold 1: Topbar + Sidenav + Executive KPI Ribbon
    console.log('Capturing Executive Cockpit Fold 1...');
    const shot1 = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync(path.join(artifactDir, 'admin_dashboard_refactored_fold1.png'), Buffer.from(shot1.data, 'base64'));

    // Scroll down to view the lower widgets (Empty states for Top Categories, Top Brands, Top Sellers)
    console.log('Scrolling to Fold 2 (Empty States & Pulse)...');
    await send('Runtime.evaluate', { expression: 'window.scrollBy(0, 680)' });
    await new Promise(r => setTimeout(r, 1000));

    const shot2 = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync(path.join(artifactDir, 'admin_dashboard_refactored_fold2.png'), Buffer.from(shot2.data, 'base64'));

    console.log('Screenshots successfully saved to artifacts directory!');
    ws.close();
    proc.kill();
    process.exit(0);
}

main().catch(err => {
    console.error('Error during dashboard capture:', err);
    process.exit(1);
});

