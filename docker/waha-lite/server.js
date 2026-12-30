const http = require('http');
const fs = require('fs');
const path = require('path');
const pino = require('pino');
const QRCode = require('qrcode');
const {
    default: makeWASocket,
    useMultiFileAuthState,
    DisconnectReason,
    fetchLatestBaileysVersion,
} = require('@whiskeysockets/baileys');

const PORT = Number(process.env.PORT || 3000);
const SESSION_DIR = '/app/.sessions/default';
const DASH_USER = process.env.WAHA_DASHBOARD_USERNAME || 'admin';
const DASH_PASS = process.env.WAHA_DASHBOARD_PASSWORD || 'waha_secret';
const API_KEY = process.env.WAHA_API_KEY || '';

let sock = null;
let status = 'STARTING';
let qrDataUrl = null;
let phoneNumber = null;
let lastError = null;
let reconnecting = false;

fs.mkdirSync(SESSION_DIR, { recursive: true });

async function startWA() {
    if (reconnecting) return;
    reconnecting = true;
    try {
        status = 'CONNECTING';
        lastError = null;
        const { state, saveCreds } = await useMultiFileAuthState(SESSION_DIR);
        const { version } = await fetchLatestBaileysVersion().catch(() => ({ version: [2, 3000, 1015901307] }));

        sock = makeWASocket({
            version,
            auth: state,
            logger: pino({ level: 'silent' }),
            browser: ['SISEMA USS', 'Chrome', '1.0.0'],
            printQRInTerminal: false,
        });

        sock.ev.on('creds.update', saveCreds);

        sock.ev.on('connection.update', async (update) => {
            const { connection, lastDisconnect, qr } = update;

            if (qr) {
                status = 'SCAN_QR';
                qrDataUrl = await QRCode.toDataURL(qr, { width: 280, margin: 2 });
                phoneNumber = null;
            }

            if (connection === 'open') {
                status = 'WORKING';
                qrDataUrl = null;
                lastError = null;
                phoneNumber = sock?.user?.id ? sock.user.id.split(':')[0] : 'Terhubung';
                console.log('[WAHA-Lite] Connected as', phoneNumber);
            }

            if (connection === 'close') {
                const code = lastDisconnect?.error?.output?.statusCode;
                const msg = lastDisconnect?.error?.message || 'Koneksi terputus';
                console.log('[WAHA-Lite] Connection closed:', code, msg);

                if (code === DisconnectReason.loggedOut) {
                    status = 'LOGGED_OUT';
                    qrDataUrl = null;
                    phoneNumber = null;
                    fs.rmSync(SESSION_DIR, { recursive: true, force: true });
                    fs.mkdirSync(SESSION_DIR, { recursive: true });
                    setTimeout(() => { reconnecting = false; startWA(); }, 1500);
                } else {
                    status = 'RECONNECTING';
                    lastError = msg;
                    setTimeout(() => { reconnecting = false; startWA(); }, 3000);
                }
            }
        });
    } catch (err) {
        status = 'ERROR';
        lastError = err.message;
        console.error('[WAHA-Lite] Start error:', err);
        setTimeout(() => { reconnecting = false; startWA(); }, 5000);
        return;
    }
    reconnecting = false;
}

function parseCookies(req) {
    const out = {};
    const raw = req.headers.cookie || '';
    raw.split(';').forEach((part) => {
        const idx = part.indexOf('=');
        if (idx > 0) {
            out[part.slice(0, idx).trim()] = decodeURIComponent(part.slice(idx + 1).trim());
        }
    });
    return out;
}

function expectedDashToken() {
    return Buffer.from(`${DASH_USER}:${DASH_PASS}`).toString('base64');
}

function isDashboardAuthed(req) {
    if (!DASH_USER && !DASH_PASS) return true;
    const cookies = parseCookies(req);
    if (cookies.waha_dash === expectedDashToken()) return true;
    const auth = req.headers.authorization || '';
    if (auth.startsWith('Basic ') && auth.slice(6).trim() === expectedDashToken()) return true;
    return false;
}

function checkDashboardAuth(req, res) {
    if (isDashboardAuthed(req)) return true;
    res.writeHead(401, { 'Content-Type': 'application/json' });
    res.end(JSON.stringify({ error: 'Unauthorized' }));
    return false;
}

function loginHtml(errMsg = '') {
    return `<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login WAHA Dashboard · SISEMA</title>
<style>
  body{font-family:system-ui,-apple-system,sans-serif;background:#f1f5f9;color:#0f172a;margin:0;padding:24px}
  .card{max-width:380px;margin:48px auto;background:#fff;border-radius:14px;padding:24px;box-shadow:0 10px 25px rgba(15,23,42,.08)}
  label{display:block;font-size:13px;font-weight:600;margin:12px 0 4px}
  input{width:100%;box-sizing:border-box;padding:9px 11px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px}
  button{width:100%;margin-top:16px;background:#0b5a8a;color:#fff;border:0;border-radius:8px;padding:10px;font-weight:700;cursor:pointer}
  .err{background:#fee2e2;color:#991b1b;padding:8px 10px;border-radius:8px;font-size:13px;margin-top:10px}
</style>
</head>
<body>
<div class="card">
  <h2 style="margin:0 0 4px">WAHA Dashboard · SISEMA</h2>
  <div style="color:#64748b;font-size:13px">Masuk untuk scan QR WhatsApp</div>
  ${errMsg ? `<div class="err">${errMsg}</div>` : ''}
  <form method="POST" action="/dashboard/login">
    <label>Username</label>
    <input name="username" required autofocus>
    <label>Password</label>
    <input name="password" type="password" required>
    <button type="submit">Masuk</button>
  </form>
</div>
</body>
</html>`;
}

function checkApiAuth(req, res) {
    if (!API_KEY) return true;
    if (req.headers['x-api-key'] === API_KEY) return true;
    res.writeHead(401, { 'Content-Type': 'application/json' });
    res.end(JSON.stringify({ error: 'Invalid API key' }));
    return false;
}

function readJsonBody(req) {
    return new Promise((resolve, reject) => {
        let body = '';
        req.on('data', (chunk) => {
            body += chunk;
            if (body.length > 1024 * 1024) reject(new Error('Payload too large'));
        });
        req.on('end', () => {
            try { resolve(body ? JSON.parse(body) : {}); } catch (e) { reject(e); }
        });
        req.on('error', reject);
    });
}

function dashboardHtml() {
    return `<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>WAHA Dashboard · SISEMA</title>
<style>
  body{font-family:system-ui,-apple-system,sans-serif;background:#f1f5f9;color:#0f172a;margin:0;padding:24px}
  .card{max-width:460px;margin:24px auto;background:#fff;border-radius:14px;padding:24px;box-shadow:0 10px 25px rgba(15,23,42,.08);text-align:center}
  .badge{display:inline-block;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:700;margin:8px 0}
  .ok{background:#dcfce7;color:#166534}.warn{background:#fef3c7;color:#92400e}.err{background:#fee2e2;color:#991b1b}
  img.qr{width:260px;height:260px;border:1px solid #e2e8f0;border-radius:10px;margin:12px auto;display:block}
  button{background:#0b5a8a;color:#fff;border:0;border-radius:8px;padding:9px 14px;font-weight:600;cursor:pointer;margin:4px}
  button.merah{background:#dc2626}
  .muted{color:#64748b;font-size:13px}
</style>
</head>
<body>
<div class="card">
  <h2 style="margin:0 0 6px">SISEMA WhatsApp Gateway (WAHA)</h2>
  <div class="muted">Session: <b>default</b></div>
  <div id="status-box" style="margin-top:12px">Memuat status...</div>
  <div style="margin-top:16px">
    <button onclick="aksi('/api/restart')">Restart Session</button>
    <button class="merah" onclick="if(confirm('Putuskan & hapus sesi WhatsApp saat ini?')) aksi('/api/logout')">Logout WA</button>
  </div>
</div>
<script>
async function muat() {
  try {
    const r = await fetch('/api/status');
    const d = await r.json();
    const box = document.getElementById('status-box');
    if (d.status === 'WORKING') {
      box.innerHTML = '<span class="badge ok">TERHUBUNG (WORKING)</span><div style="margin-top:6px">Nomor: <b>+' + (d.phoneNumber || '-') + '</b></div><p class="muted">WhatsApp siap mengirim notifikasi SISEMA.</p>';
    } else if (d.status === 'SCAN_QR' && d.qr) {
      box.innerHTML = '<span class="badge warn">MENUNGGU SCAN QR</span><img class="qr" src="' + d.qr + '" alt="QR WhatsApp"><p class="muted">Buka WhatsApp di HP → Perangkat Tertaut → Tautkan Perangkat, lalu scan QR ini.</p>';
    } else {
      box.innerHTML = '<span class="badge warn">' + d.status + '</span>' + (d.lastError ? '<p class="muted">' + d.lastError + '</p>' : '<p class="muted">Menghubungkan ke WhatsApp...</p>');
    }
  } catch (e) {}
}
async function aksi(url) {
  await fetch(url, { method: 'POST' });
  setTimeout(muat, 1000);
}
muat();
setInterval(muat, 3000);
</script>
</body>
</html>`;
}

const server = http.createServer(async (req, res) => {
    const urlPath = ((req.url || '/').split('?')[0].replace(/\/+$/, '')) || '/';

    if (req.method === 'POST' && urlPath === '/dashboard/login') {
        let raw = '';
        req.on('data', (c) => { raw += c; });
        req.on('end', () => {
            const params = new URLSearchParams(raw);
            const u = params.get('username') || '';
            const p = params.get('password') || '';
            if (u === DASH_USER && p === DASH_PASS) {
                res.writeHead(302, {
                    'Set-Cookie': `waha_dash=${encodeURIComponent(expectedDashToken())}; Path=/; HttpOnly; SameSite=Lax`,
                    'Location': '/dashboard',
                });
                res.end();
            } else {
                res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
                res.end(loginHtml('Username atau password salah.'));
            }
        });
        return;
    }

    if (req.method === 'GET' && (urlPath === '/' || urlPath === '/dashboard')) {
        if (!isDashboardAuthed(req)) {
            res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
            res.end(loginHtml());
            return;
        }
        res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
        res.end(dashboardHtml());
        return;
    }

    if (req.method === 'GET' && urlPath === '/api/status') {
        if (!checkDashboardAuth(req, res)) return;
        res.writeHead(200, { 'Content-Type': 'application/json' });
        res.end(JSON.stringify({ status, phoneNumber, qr: qrDataUrl, lastError }));
        return;
    }

    if (req.method === 'POST' && urlPath === '/api/restart') {
        if (!checkDashboardAuth(req, res)) return;
        try { sock?.end(); } catch (_) {}
        reconnecting = false;
        startWA();
        res.writeHead(200, { 'Content-Type': 'application/json' });
        res.end(JSON.stringify({ ok: true }));
        return;
    }

    if (req.method === 'POST' && urlPath === '/api/logout') {
        if (!checkDashboardAuth(req, res)) return;
        try { await sock?.logout(); } catch (_) {}
        fs.rmSync(SESSION_DIR, { recursive: true, force: true });
        fs.mkdirSync(SESSION_DIR, { recursive: true });
        qrDataUrl = null;
        phoneNumber = null;
        reconnecting = false;
        startWA();
        res.writeHead(200, { 'Content-Type': 'application/json' });
        res.end(JSON.stringify({ ok: true }));
        return;
    }

    if (req.method === 'POST' && urlPath === '/api/sendText') {
        if (!checkApiAuth(req, res)) return;
        try {
            const data = await readJsonBody(req);
            if (!sock || status !== 'WORKING') {
                res.writeHead(503, { 'Content-Type': 'application/json' });
                res.end(JSON.stringify({ error: 'WhatsApp belum terhubung (' + status + '). Scan QR di /dashboard terlebih dahulu.' }));
                return;
            }
            const rawChat = String(data.chatId || '');
            const digits = rawChat.replace(/@.*/, '').replace(/\D+/g, '');
            const text = String(data.text || '').trim();
            if (!digits || !text) {
                res.writeHead(422, { 'Content-Type': 'application/json' });
                res.end(JSON.stringify({ error: 'chatId dan text wajib diisi.' }));
                return;
            }
            const jid = `${digits}@s.whatsapp.net`;
            const sent = await sock.sendMessage(jid, { text });
            res.writeHead(200, { 'Content-Type': 'application/json' });
            res.end(JSON.stringify({ id: sent?.key?.id || null, status: 'sent', jid }));
        } catch (err) {
            res.writeHead(500, { 'Content-Type': 'application/json' });
            res.end(JSON.stringify({ error: err.message }));
        }
        return;
    }

    res.writeHead(404, { 'Content-Type': 'application/json' });
    res.end(JSON.stringify({ error: 'Not found' }));
});

server.listen(PORT, '0.0.0.0', () => {
    console.log(`[WAHA-Lite] Listening on port ${PORT}`);
    startWA();
});
