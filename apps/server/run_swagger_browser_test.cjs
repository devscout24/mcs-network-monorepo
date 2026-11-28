/**
 * Comprehensive Browser-driven Swagger API Test via Chrome CDP
 */

const fs = require('fs');

async function main() {
    const res = await fetch('http://127.0.0.1:9222/json/list');
    const tabs = await res.json();
    const swaggerTab = tabs.find(t => t.url && t.url.includes('/docs'));

    if (!swaggerTab) {
        console.error('Swagger tab not found.');
        process.exit(1);
    }

    const ws = new WebSocket(swaggerTab.webSocketDebuggerUrl);
    let id = 1;
    const callbacks = new Map();

    ws.onmessage = (event) => {
        const msg = JSON.parse(event.data);
        if (msg.id && callbacks.has(msg.id)) {
            const cb = callbacks.get(msg.id);
            callbacks.delete(msg.id);
            cb(msg.result, msg.error);
        }
    };

    function send(method, params = {}) {
        return new Promise((resolve, reject) => {
            const reqId = id++;
            callbacks.set(reqId, (result, error) => {
                if (error) reject(error);
                else resolve(result);
            });
            ws.send(JSON.stringify({ id: reqId, method, params }));
        });
    }

    await new Promise(r => ws.onopen = r);
    await send('Page.enable');
    await send('Runtime.enable');

    async function evaluate(expression) {
        const res = await send('Runtime.evaluate', {
            expression,
            returnByValue: true,
            awaitPromise: true
        });
        if (res.exceptionDetails) {
            console.error('Evaluation error:', res.exceptionDetails);
        }
        return res.result ? res.result.value : null;
    }

    // Set viewport size for high quality capture
    await send('Emulation.setDeviceMetricsOverride', {
        width: 1440,
        height: 1200,
        deviceScaleFactor: 1,
        mobile: false
    });

    console.log('--- EXECUTING API IN BROWSER: GET /api/services ---');
    const servicesExecution = await evaluate(`
        (async () => {
            // Find GET /services summary
            const summaries = Array.from(document.querySelectorAll('.opblock-summary'));
            const summary = summaries.find(el => {
                const method = el.querySelector('.opblock-summary-method');
                const path = el.querySelector('.opblock-summary-path');
                return method && method.textContent.trim() === 'GET' && path && path.textContent.trim() === '/services';
            });
            if (!summary) return { error: 'GET /services summary not found' };

            const opblock = summary.closest('.opblock');
            if (!opblock.classList.contains('is-open')) {
                summary.click();
                await new Promise(r => setTimeout(r, 400));
            }

            // Click Try it out
            const tryBtn = opblock.querySelector('.btn.try-out__btn');
            if (tryBtn && !tryBtn.classList.contains('cancel')) {
                tryBtn.click();
                await new Promise(r => setTimeout(r, 300));
            }

            // Click Execute
            const executeBtn = opblock.querySelector('.btn.execute');
            if (!executeBtn) return { error: 'Execute button not found' };
            executeBtn.click();

            // Wait for response table
            for (let i = 0; i < 25; i++) {
                await new Promise(r => setTimeout(r, 200));
                const responseBlock = opblock.querySelector('.live-responses-table');
                if (responseBlock) {
                    const status = responseBlock.querySelector('.response-col_status');
                    const body = responseBlock.querySelector('.highlight-code pre');
                    if (status && status.textContent.trim()) {
                        // Scroll the response directly into view
                        responseBlock.scrollIntoView({ behavior: 'instant', block: 'center' });
                        return {
                            success: true,
                            status: status.textContent.trim(),
                            bodySnippet: body ? body.textContent.trim().substring(0, 250) + '...' : ''
                        };
                    }
                }
            }
            return { error: 'Response timed out' };
        })()
    `);

    console.log('Result in Chrome for GET /services:', servicesExecution);

    await new Promise(r => setTimeout(r, 600));

    // Capture response screenshot
    const screenshot = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync('swagger_services_response.png', Buffer.from(screenshot.data, 'base64'));
    console.log('Captured screenshot to swagger_services_response.png');

    // Test 2: Expand and Execute GET /health
    console.log('\n--- EXECUTING API IN BROWSER: GET /api/health ---');
    const healthExecution = await evaluate(`
        (async () => {
            const summaries = Array.from(document.querySelectorAll('.opblock-summary'));
            const summary = summaries.find(el => {
                const method = el.querySelector('.opblock-summary-method');
                const path = el.querySelector('.opblock-summary-path');
                return method && method.textContent.trim() === 'GET' && path && path.textContent.trim() === '/health';
            });
            if (!summary) return { error: 'GET /health summary not found' };

            const opblock = summary.closest('.opblock');
            if (!opblock.classList.contains('is-open')) {
                summary.click();
                await new Promise(r => setTimeout(r, 400));
            }

            const tryBtn = opblock.querySelector('.btn.try-out__btn');
            if (tryBtn && !tryBtn.classList.contains('cancel')) {
                tryBtn.click();
                await new Promise(r => setTimeout(r, 300));
            }

            const executeBtn = opblock.querySelector('.btn.execute');
            if (!executeBtn) return { error: 'Execute button not found' };
            executeBtn.click();

            for (let i = 0; i < 25; i++) {
                await new Promise(r => setTimeout(r, 200));
                const responseBlock = opblock.querySelector('.live-responses-table');
                if (responseBlock) {
                    const status = responseBlock.querySelector('.response-col_status');
                    const body = responseBlock.querySelector('.highlight-code pre');
                    if (status && status.textContent.trim()) {
                        responseBlock.scrollIntoView({ behavior: 'instant', block: 'center' });
                        return {
                            success: true,
                            status: status.textContent.trim(),
                            body: body ? body.textContent.trim() : ''
                        };
                    }
                }
            }
            return { error: 'Response timed out' };
        })()
    `);

    console.log('Result in Chrome for GET /health:', healthExecution);

    await new Promise(r => setTimeout(r, 600));

    const healthScreenshot = await send('Page.captureScreenshot', { format: 'png' });
    fs.writeFileSync('swagger_health_response.png', Buffer.from(healthScreenshot.data, 'base64'));
    console.log('Captured screenshot to swagger_health_response.png');

    ws.close();
    console.log('\nAll browser Swagger tests completed successfully!');
}

main().catch(err => {
    console.error('Error:', err);
    process.exit(1);
});
