const http = require('http');
const { spawn } = require('child_process');
const fs = require('fs');
const path = require('path');

async function convertImage(ws, send, srcPath, outPath) {
    const imgData = fs.readFileSync(srcPath).toString('base64');
    const mime = 'image/jpeg';
    const dataUri = `data:${mime};base64,${imgData}`;

    console.log(`Processing ${path.basename(srcPath)} via headless canvas...`);
    const res = await send('Runtime.evaluate', {
        expression: `
            new Promise((resolve, reject) => {
                const img = new Image();
                img.onload = () => {
                    const canvas = document.createElement('canvas');
                    canvas.width = img.width;
                    canvas.height = img.height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0);

                    const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                    const data = imgData.data;

                    for (let i = 0; i < data.length; i += 4) {
                        const r = data[i];
                        const g = data[i+1];
                        const b = data[i+2];
                        const maxVal = Math.max(r, g, b);

                        // Black background chroma key with soft edge anti-aliasing
                        if (maxVal <= 14) {
                            data[i+3] = 0; // Fully transparent
                        } else if (maxVal < 42) {
                            // Smooth gradient alpha for soft glowing edges
                            const factor = (maxVal - 14) / (42 - 14);
                            data[i+3] = Math.round(factor * 255);
                        }
                    }

                    ctx.putImageData(imgData, 0, 0);
                    resolve(canvas.toDataURL('image/png'));
                };
                img.onerror = reject;
                img.src = '${dataUri}';
            })
        `,
        awaitPromise: true,
        returnByValue: true
    });

    if (!res.result || !res.result.value) {
        throw new Error('Canvas conversion failed: ' + JSON.stringify(res));
    }

    const base64Png = res.result.value.replace(/^data:image\/png;base64,/, '');
    fs.writeFileSync(outPath, Buffer.from(base64Png, 'base64'));
    console.log(`Saved transparent PNG -> ${outPath} (${fs.statSync(outPath).size} bytes)`);
}

async function main() {
    const chromePath = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
    const edgePath = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
    const browserBin = fs.existsSync(chromePath) ? chromePath : edgePath;

    const userDataDir = path.join(process.env.TEMP || 'C:\\Temp', 'cdp_convert_' + Date.now());
    fs.mkdirSync(userDataDir, { recursive: true });

    const port = 9532;
    const proc = spawn(browserBin, [
        '--remote-debugging-port=' + port,
        '--user-data-dir=' + userDataDir,
        '--headless=new',
        '--disable-gpu',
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

    const target = listRes.find(t => t.type === 'page') || listRes[0];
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
    await send('Runtime.enable');

    await convertImage(
        ws,
        send,
        'public/assets/img/precision/hero_solar_stage.jpg',
        'public/assets/img/precision/hero_solar_stage.png'
    );

    await convertImage(
        ws,
        send,
        'public/assets/img/precision/hero_battery_stage.jpg',
        'public/assets/img/precision/hero_battery_stage.png'
    );

    console.log('All transparent PNGs generated successfully!');
    ws.close();
    proc.kill();
    process.exit(0);
}

main().catch(err => {
    console.error('Conversion error:', err);
    process.exit(1);
});
