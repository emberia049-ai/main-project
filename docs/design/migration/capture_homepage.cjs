const http = require('http');
const { spawn } = require('child_process');
const fs = require('fs');
const path = require('path');

async function main() {
    const chromePath = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
    const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
    const browserBin = fs.existsSync(chromePath) ? chromePath : edgePath;

    const userDataDir = path.join(process.env.TEMP || 'C:\\Temp', 'cdp_homepage_' + Date.now());
    fs.mkdirSync(userDataDir, { recursive: true });

    const port = 9530;
    const proc = spawn(browserBin, [
        '--remote-debugging-port=' + port,
        '--user-data-dir=' + userDataDir,
        '--headless=new',
        '--disable-gpu',
        '--disable-extensions',
        '--window-size=1440,900',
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
    await send('Runtime.enable');
    await send('Log.enable');
    await send('Network.enable');

    await send('Network.enable');

    const prevOnMessage = ws.onmessage;
    ws.onmessage = (event) => {
        if (prevOnMessage) prevOnMessage(event);
        try {
            const msg = JSON.parse(event.data);
            if (msg.method === 'Network.loadingFailed') {
                console.log('[NET FAIL]:', msg.params.requestId, msg.params.errorText, msg.params.type);
            }
            if (msg.method === 'Network.requestWillBeSent' && msg.params.request.url.includes('font')) {
                console.log('[NET REQ]:', msg.params.request.url);
            }
            if (msg.method === 'Runtime.consoleAPICalled') {
                console.log('[BROWSER CONSOLE]', msg.params.type, msg.params.args.map(a => a.value || a.description).join(' '));
            }
            if (msg.method === 'Runtime.exceptionThrown') {
                console.error('[BROWSER EXCEPTION]', msg.params.exceptionDetails?.text, msg.params.exceptionDetails?.exception?.description);
            }
        } catch(e) {}
    };

    console.log('Navigating to homepage...');
    await send('Page.navigate', { url: 'http://127.0.0.1:8000/' });
    await new Promise(r => setTimeout(r, 3000));

    // Wait for FontAwesome font files to fully decode
    console.log('Waiting for FontAwesome to load...');
    await send('Runtime.evaluate', { 
        expression: `
            new Promise(resolve => {
                const start = Date.now();
                const interval = setInterval(() => {
                    const ok = document.fonts.check('900 16px "Font Awesome 6 Free"') || document.fonts.check('16px "Font Awesome 6 Free"');
                    if (ok || Date.now() - start > 6000) {
                        clearInterval(interval);
                        resolve(ok);
                    }
                }, 150);
            })
        `,
        awaitPromise: true 
    });
    await new Promise(r => setTimeout(r, 1200));

    const checkRes = await send('Runtime.evaluate', { 
        expression: 'JSON.stringify({ url: window.location.href, title: document.title, fontsLoaded: document.fonts.status })',
        returnByValue: true
    });
    console.log('[FONT CHECK]:', checkRes.result ? checkRes.result.value : checkRes);

    const artifactDir = 'C:\\Users\\NAJAM\\.gemini\\antigravity\\brain\\8c57fc59-9a56-4679-b046-86b56831f88d';

    console.log('Capturing Homepage Viewport...');
    const shot = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync(path.join(artifactDir, 'storefront_current_homepage.png'), Buffer.from(shot.data, 'base64'));

    console.log('Screenshot saved to storefront_current_homepage.png');
    ws.close();
    proc.kill();
    process.exit(0);
}

main().catch(err => {
    console.error('Error during capture:', err);
    process.exit(1);
});
