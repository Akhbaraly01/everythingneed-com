/* Resumable full-platform smoke. Usage: node tmp_smoke_all.cjs <mode> <listFile> <outFile> [start] [limit] */
const { chromium } = require('playwright');
const fs = require('fs');
const BASE = 'http://127.0.0.1:8000';

const mode = process.argv[2] || 'guest';
const listFile = process.argv[3] || 'tmp_public_static.txt';
const outFile = process.argv[4] || `tmp_smoke_${mode}.jsonl`;
const start = parseInt(process.argv[5] || '0', 10);
const limit = parseInt(process.argv[6] || '9999', 10);
const readyMs = parseInt(process.env.SMOKE_READY_MS || '12000', 10);

const skip = new Set(['//', '/api', '/signed-storage/stream']);
const all = fs.readFileSync(listFile, 'utf8').split(/\r?\n/).map((s) => s.trim()).filter(Boolean).filter((u) => !skip.has(u));
const done = new Set();
if (fs.existsSync(outFile)) {
    for (const line of fs.readFileSync(outFile, 'utf8').split(/\r?\n/)) {
        if (!line.trim()) continue;
        try { done.add(JSON.parse(line).uri); } catch (e) { /* ignore torn line */ }
    }
}
const todo = all.slice(start, start + limit).filter((u) => !done.has(u));

const loginFor = {
    superadmin: 'superadmin@everythingneed.com',
    administrator: 'admin@everythingneed.com',
    healthcare: 'healthcare@everythingneed.com',
    vendor: 'vendor@everythingneed.com',
    user: 'user@everythingneed.com',
    support: 'support@everythingneed.com',
};

function isNoise(text) {
    return /Download the React DevTools|favicon|net::ERR_(ABORTED|BLOCKED_BY_CLIENT)|bunny\.net|fonts\.(googleapis|bunny)|youtube|ytimg|google|Analytics|adsbygoogle/i.test(text);
}

async function login(ctx, email) {
    const page = await ctx.newPage();
    try {
        await page.goto(BASE + '/login', { waitUntil: 'load', timeout: 30000 });
        await page.waitForSelector('input[type="email"], input[name="email"], #login-email', { timeout: 20000 });
        const emailSel = (await page.$('#login-email')) ? '#login-email' : 'input[type="email"], input[name="email"]';
        const passSel = (await page.$('#login-password')) ? '#login-password' : 'input[type="password"]';
        await page.fill(emailSel, email);
        await page.fill(passSel, 'Password1');
        await Promise.all([
            page.waitForURL((u) => !u.pathname.includes('/login'), { timeout: 45000 }),
            page.click('button[type="submit"]'),
        ]);
        await page.waitForTimeout(800);
        if (page.url().includes('/login')) {
            const body = await page.evaluate(() => document.body.innerText.slice(0, 300));
            throw new Error('LOGIN FAILED ' + email + ' :: ' + body.replace(/\s+/g, ' '));
        }
        return page.url();
    } finally {
        await page.close();
    }
}

async function visit(ctx, uri) {
    let last = null;
    for (let attempt = 1; attempt <= 2; attempt++) {
        const page = await ctx.newPage();
        const consoleErrors = [];
        const pageErrors = [];
        const netFails = [];
        const apiFails = [];
        const slowApis = [];
        const reqTimes = new Map();
        const onConsole = (m) => { if (m.type() === 'error' && !isNoise(m.text())) consoleErrors.push(m.text().slice(0, 200)); };
        const onPageError = (e) => pageErrors.push(String(e && e.message ? e.message : e).slice(0, 200));
        const onFailed = (r) => {
            const u = r.url();
            if (u.startsWith(BASE) && !/\.(css|js|map|png|jpe?g|webp|svg|woff2?|ico)(\?|$)/i.test(u)) {
                netFails.push((r.failure() ? r.failure().errorText : '?') + ' ' + u.slice(0, 120));
            }
        };
        const onResponse = (r) => {
            const u = r.url();
            const t = reqTimes.get(r.request());
            reqTimes.delete(r.request());
            if (t && u.startsWith(BASE + '/api/')) {
                const ms = Date.now() - t;
                if (ms > 3000) slowApis.push(ms + 'ms ' + u.replace(BASE, '').slice(0, 140));
            }
            if (r.status() >= 400 && u.startsWith(BASE + '/api/')) {
                apiFails.push(r.status() + ' ' + u.replace(BASE, '').slice(0, 140));
            }
        };
        page.on('request', (r) => reqTimes.set(r, Date.now()));
        page.on('console', onConsole);
        page.on('pageerror', onPageError);
        page.on('requestfailed', onFailed);
        page.on('response', onResponse);

        let status = 0;
        let gotoErr = '';
        const t0 = Date.now();
        try {
            const resp = await page.goto(BASE + uri, { waitUntil: 'domcontentloaded', timeout: 45000 });
            status = resp ? resp.status() : 0;
            await page.waitForFunction(
                () => ((document.body && document.body.innerText) || '').trim().length > 40,
                null,
                { timeout: readyMs, polling: 250 },
            ).catch(() => {});
            await page.waitForTimeout(400);
        } catch (e) {
            gotoErr = String(e.message || e).slice(0, 180);
        }

        let info = { title: '', textLen: 0, hasMain: false, hasH1: false, errorText: false, snippet: '' };
        let finalUrl = '';
        try {
            finalUrl = page.url().replace(BASE, '');
            info = await page.evaluate(() => {
                const text = document.body ? document.body.innerText : '';
                return {
                    title: document.title || '',
                    textLen: text.length,
                    hasMain: !!document.querySelector('main, [data-testid="landing-page"], #app'),
                    hasH1: !!document.querySelector('h1'),
                    errorText: /something went wrong|server error|whoops|stack trace|exception|internal server error|page not found|404 not found/i.test(text.slice(0, 2000)),
                    snippet: text.replace(/\s+/g, ' ').slice(0, 140),
                };
            });
        } catch (e) { /* page crashed */ }

        await page.close().catch(() => {});
        last = { uri, mode, status, finalUrl, gotoErr, attempt, ms: Date.now() - t0, ...info, consoleErrors: consoleErrors.slice(0, 3), pageErrors: pageErrors.slice(0, 2), netFails: netFails.slice(0, 2), apiFails: apiFails.slice(0, 4), slowApis: slowApis.slice(0, 3) };

        const apiServerFail = apiFails.some((f) => f.startsWith('5'));
        const hardFail = status >= 500 || apiServerFail || gotoErr !== '' || pageErrors.length > 0 || consoleErrors.length > 0 || info.errorText;
        last.hardFail = hardFail;
        if (!gotoErr || attempt === 2) return last;
        await new Promise((r) => setTimeout(r, 1000));
    }
    return last;
}

(async () => {
    console.log(`mode=${mode} total=${all.length} already=${done.size} todo=${todo.length} range=[${start},${start + limit})`);
    if (!todo.length) { console.log('NOTHING TODO'); return; }
    const browser = await chromium.launch();
    const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    if (mode !== 'guest') {
        const landed = await login(ctx, loginFor[mode] || loginFor.superadmin);
        console.log('LOGIN OK ->', landed);
    }
    let fails = 0;
    let n = 0;
    for (const uri of todo) {
        n++;
        const row = await visit(ctx, uri);
        if (row.hardFail) fails++;
        fs.appendFileSync(outFile, JSON.stringify(row) + '\n');
        const flag = row.hardFail ? 'FAIL' : 'ok';
        console.log(`[${start + n}/${all.length}] ${flag} ${row.status} ${uri} -> ${row.finalUrl} len=${row.textLen} c=${row.consoleErrors.length} pe=${row.pageErrors.length}${row.apiFails.length ? ' api=' + row.apiFails.length : ''}${row.gotoErr ? ' ERR:' + row.gotoErr.split('\n')[0].slice(0, 90) : ''}${row.errorText ? ' ERRTEXT' : ''}${row.attempt > 1 ? ' retry' : ''}`);
        if (row.consoleErrors[0]) console.log('   con:', row.consoleErrors[0].slice(0, 140));
        if (row.pageErrors[0]) console.log('   pe:', row.pageErrors[0].slice(0, 140));
        if (row.apiFails[0]) console.log('   api:', row.apiFails[0].slice(0, 140));
    }
    console.log(`\nBATCH DONE mode=${mode} ran=${n} fails=${fails} out=${outFile}`);
    await browser.close();
})().catch((e) => { console.error('FATAL', e); process.exit(2); });
