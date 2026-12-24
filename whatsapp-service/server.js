const http = require('http');
const fs = require('fs');
const path = require('path');
const QRCode = require('qrcode');
const { Client, LocalAuth, MessageMedia } = require('whatsapp-web.js');

const PORT = 3001;
const HOST = process.env.HOST || '0.0.0.0';
const AUTH_DIR = path.join(__dirname, '.wwebjs_auth');
const HTTP_CACHE_DIR = path.join(__dirname, '.http_cache');
const ACTIVE_SESSION_FILE = path.join(__dirname, 'active-session.txt');
const DATA_DIR = path.join(__dirname, '..', 'data');
const LOG_FILE = path.join(__dirname, 'service.log');
const FEEDBACK_FILE = path.join(DATA_DIR, 'feedback.json');
const PENDING_FEEDBACK_FILE = path.join(DATA_DIR, 'feedback-pending.json');
const GOOGLE_SETTINGS_FILE = path.join(DATA_DIR, 'google-reviews-settings.json');
const GOOGLE_CACHE_FILE = path.join(DATA_DIR, 'google-reviews-cache.json');

function getGoogleMapsWriteReviewUrl() {
  try {
    let placeId = '';
    let mapsUrl = '';
    if (fs.existsSync(GOOGLE_CACHE_FILE)) {
      const cache = JSON.parse(fs.readFileSync(GOOGLE_CACHE_FILE, 'utf8'));
      placeId = String(cache.place_id || '').trim();
      mapsUrl = String(cache.maps_url || '').trim();
    }
    if ((!placeId || !mapsUrl) && fs.existsSync(GOOGLE_SETTINGS_FILE)) {
      const cfg = JSON.parse(fs.readFileSync(GOOGLE_SETTINGS_FILE, 'utf8'));
      if (!placeId) placeId = String(cfg.place_id || '').trim();
      if (!mapsUrl) mapsUrl = String(cfg.maps_url || '').trim();
    }
    if (placeId) {
      return `https://search.google.com/local/writereview?placeid=${encodeURIComponent(placeId)}`;
    }
    if (mapsUrl) {
      return mapsUrl;
    }
  } catch (_) {}
  const fallbackQuery = "Dr. Ketan's Advanced Dental Clinic, Shop no 13, 3rd floor, Aatman, Madhuram-2, Dindoli, Surat, Gujarat 394210";
  return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(fallbackQuery)}`;
}

function appendServiceLog(level, args) {
  try {
    const line = `[${formatNowYmdHis()}] [${level}] ${args.map((a) => (typeof a === 'string' ? a : JSON.stringify(a))).join(' ')}\n`;
    if (fs.existsSync(LOG_FILE) && fs.statSync(LOG_FILE).size > 512 * 1024) {
      fs.writeFileSync(LOG_FILE, '', 'utf8');
    }
    fs.appendFileSync(LOG_FILE, line, 'utf8');
  } catch (_) {}
}

const origLog = console.log.bind(console);
const origWarn = console.warn.bind(console);
const origErr = console.error.bind(console);
console.log = (...args) => { origLog(...args); appendServiceLog('INFO', args); };
console.warn = (...args) => { origWarn(...args); appendServiceLog('WARN', args); };
console.error = (...args) => { origErr(...args); appendServiceLog('ERR', args); };

function readJsonArraySafe(filePath) {
  try {
    if (!fs.existsSync(filePath)) return [];
    const raw = fs.readFileSync(filePath, 'utf8').trim();
    if (!raw) return [];
    const parsed = JSON.parse(raw);
    return Array.isArray(parsed) ? parsed : [];
  } catch (_) {
    return [];
  }
}

function writeJsonArraySafe(filePath, arr) {
  try {
    if (!fs.existsSync(DATA_DIR)) {
      fs.mkdirSync(DATA_DIR, { recursive: true });
    }
    fs.writeFileSync(filePath, JSON.stringify(arr, null, 4), 'utf8');
  } catch (err) {
    console.warn('[WhatsApp] Could not write JSON:', err.message);
  }
}

function registerPendingFeedback(entry) {
  const list = readJsonArraySafe(PENDING_FEEDBACK_FILE).filter(
    (item) => item.last10 !== entry.last10 && item.chatId !== entry.chatId
  );
  list.unshift({ ...entry, sentAt: Date.now() });
  writeJsonArraySafe(PENDING_FEEDBACK_FILE, list.slice(0, 100));
}

function formatNowYmdHis() {
  const d = new Date();
  const pad = (n) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
}

function parseFeedbackReply(text) {
  const clean = String(text || '').trim();
  if (!clean || clean.length > 250) return null;

  const digitMatch = clean.match(/^\s*([1-5])(?:\s*\/\s*5|\s*(?:stars?|[*]))?(?:\s*[-:.,]?\s*(.*))?$/is);
  if (digitMatch) {
    return {
      rating: Number(digitMatch[1]),
      comment: (digitMatch[2] || '').trim(),
    };
  }

  const labelMatch = clean.match(/^\s*(?:rating|rate|star)\s*[:=-]?\s*([1-5])(?:\s*[-:.,]?\s*(.*))?$/is);
  if (labelMatch) {
    return {
      rating: Number(labelMatch[1]),
      comment: (labelMatch[2] || '').trim(),
    };
  }

  const stars = (clean.match(/[⭐★]/g) || []).length;
  if (stars >= 1 && stars <= 5) {
    const comment = clean.replace(/[⭐★]/g, '').trim();
    return { rating: stars, comment };
  }

  return null;
}

function findBrowserExecutable() {
  const candidates = [
    process.env.PUPPETEER_EXECUTABLE_PATH || '',
    '/usr/bin/chromium',
    '/usr/bin/chromium-browser',
    '/usr/bin/google-chrome',
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
    process.env.LOCALAPPDATA ? path.join(process.env.LOCALAPPDATA, 'Google\\Chrome\\Application\\chrome.exe') : '',
    'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
    'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
  ].filter(Boolean);
  return candidates.find((p) => fs.existsSync(p));
}

function getActiveClientId() {
  try {
    if (fs.existsSync(ACTIVE_SESSION_FILE)) {
      const val = fs.readFileSync(ACTIVE_SESSION_FILE, 'utf8').trim();
      if (/^[-_\w]+$/.test(val)) return val;
    }
  } catch (_) {}
  if (fs.existsSync(path.join(AUTH_DIR, 'session'))) {
    return null; // preserve legacy default session folder if already logged in
  }
  const fresh = `s${Date.now()}`;
  try { fs.writeFileSync(ACTIVE_SESSION_FILE, fresh, 'utf8'); } catch (_) {}
  return fresh;
}

let activeClientId = getActiveClientId();

function cleanupOldSessionsAsync(keepClientId) {
  setTimeout(async () => {
    try {
      if (!fs.existsSync(AUTH_DIR)) return;
      const keepDir = keepClientId ? `session-${keepClientId}` : 'session';
      const entries = fs.readdirSync(AUTH_DIR);
      for (const name of entries) {
        if (name === keepDir) continue;
        await fs.promises.rm(path.join(AUTH_DIR, name), { recursive: true, force: true, maxRetries: 2 }).catch(() => {});
      }
    } catch (_) {}
  }, 3000);
}

function rotateClientId() {
  const nextId = `s${Date.now()}`;
  activeClientId = nextId;
  try { fs.writeFileSync(ACTIVE_SESSION_FILE, nextId, 'utf8'); } catch (_) {}
  cleanupOldSessionsAsync(nextId);
  return nextId;
}

function clearAuthSession() {
  rotateClientId();
}

const state = {
  status: 'initializing', // initializing | qr | ready | disconnected | error
  detail: 'Starting WhatsApp service...',
  qrDataUrl: '',
  qrUpdatedAt: 0,
  initializingSince: Date.now(),
  lastError: '',
  phone: '',
  supportsPdf: true,
  version: 8,
};

let client = null;
let isRestarting = false;
let hasAuthenticated = false;
let initWatchdogTimer = null;
const readyWaiters = [];
const processedFeedbackMsgIds = new Set();

function clearInitWatchdog() {
  if (initWatchdogTimer) {
    clearTimeout(initWatchdogTimer);
    initWatchdogTimer = null;
  }
}

async function destroyClientFast(targetClient, timeoutMs = 2500) {
  if (!targetClient) return;
  const browserProc = (() => {
    try {
      return targetClient.pupBrowser && typeof targetClient.pupBrowser.process === 'function'
        ? targetClient.pupBrowser.process()
        : null;
    } catch (_) {
      return null;
    }
  })();

  await Promise.race([
    targetClient.destroy().catch(() => {}),
    new Promise((resolve) => setTimeout(resolve, timeoutMs)),
  ]);

  if (browserProc && !browserProc.killed) {
    try {
      browserProc.kill('SIGKILL');
    } catch (_) {}
  }
}

function notifyReadyWaiters(ok, reason = '') {
  while (readyWaiters.length > 0) {
    const fn = readyWaiters.shift();
    try {
      fn(ok, reason);
    } catch (_) {}
  }
}

function isDetachedError(err) {
  const msg = String((err && err.message) || err || '');
  return /detached frame|execution context|target closed|session closed|protocol error|page has been closed/i.test(msg);
}

function cleanProfileLocks() {
  const sessionFolder = activeClientId ? `session-${activeClientId}` : 'session';
  const sessionDir = path.join(AUTH_DIR, sessionFolder);
  for (const lockName of ['SingletonLock', 'SingletonCookie', 'SingletonSocket']) {
    const lockPath = path.join(sessionDir, lockName);
    try {
      if (fs.existsSync(lockPath)) {
        fs.rmSync(lockPath, { force: true });
      }
    } catch (_) {}
  }
}

function createAndStartClient() {
  clearInitWatchdog();
  cleanProfileLocks();
  try {
    if (!fs.existsSync(HTTP_CACHE_DIR)) fs.mkdirSync(HTTP_CACHE_DIR, { recursive: true });
  } catch (_) {}
  const executablePath = findBrowserExecutable();
  const puppeteerOpts = {
    headless: true,
    timeout: 45000,
    protocolTimeout: 60000,
    args: [
      '--no-sandbox',
      '--disable-setuid-sandbox',
      '--disable-dev-shm-usage',
      '--disable-gpu',
      '--disable-software-rasterizer',
      '--disable-extensions',
      '--disable-component-extensions-with-background-pages',
      '--disable-default-apps',
      '--no-first-run',
      '--no-default-browser-check',
      '--disable-background-networking',
      '--disable-background-timer-throttling',
      '--disable-renderer-backgrounding',
      '--disable-backgrounding-occluded-windows',
      '--disable-component-update',
      '--disable-domain-reliability',
      '--disable-client-side-phishing-detection',
      '--disable-hang-monitor',
      '--disable-breakpad',
      '--no-pings',
      '--password-store=basic',
      '--use-mock-keychain',
      '--disable-sync',
      '--mute-audio',
      '--disable-features=TranslateUI',
      `--disk-cache-dir=${HTTP_CACHE_DIR}`,
    ],
  };
  if (executablePath) {
    puppeteerOpts.executablePath = executablePath;
  }

  state.status = 'initializing';
  state.detail = 'Launching headless browser...';
  state.qrDataUrl = '';
  state.qrUpdatedAt = 0;
  state.initializingSince = Date.now();
  state.lastError = '';

  const c = new Client({
    authStrategy: new LocalAuth({
      ...(activeClientId ? { clientId: activeClientId } : {}),
      dataPath: AUTH_DIR,
    }),
    puppeteer: puppeteerOpts,
    userAgent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
    qrMaxRetries: 0,
    takeoverOnConflict: true,
    authTimeoutMs: 45000,
  });

  client = c;

  initWatchdogTimer = setTimeout(async () => {
    if (client !== c || (state.status !== 'initializing')) return;
    console.warn('[WhatsApp] QR/session initialization timed out after 50s.');
    state.status = 'error';
    state.detail = 'Timed out connecting to WhatsApp Web.';
    state.lastError = 'WhatsApp Web blocked or timed out on this cloud server. Click Generate Fresh QR to retry, or switch to Manual WhatsApp Web Tab / Meta Cloud API above.';
    client = null;
    await destroyClientFast(c, 2000);
    notifyReadyWaiters(false, state.lastError);
  }, 50000);

  c.on('loading_screen', (percent) => {
    if (client !== c) return;
    if (state.status === 'initializing') {
      state.detail = `Loading WhatsApp Web (${percent}%)...`;
    }
  });

  c.on('qr', async (qr) => {
    if (client !== c) return;
    clearInitWatchdog();
    state.status = 'qr';
    state.detail = 'QR code ready — scan with WhatsApp';
    state.lastError = '';
    try {
      state.qrDataUrl = await QRCode.toDataURL(qr, {
        width: 240,
        margin: 2,
        errorCorrectionLevel: 'L',
        color: {
          dark: '#000000',
          light: '#FFFFFF',
        },
      });
      state.qrUpdatedAt = Date.now();
    } catch (err) {
      state.lastError = err.message;
    }
    console.log('[WhatsApp] Fresh QR code generated.');
  });

  c.on('authenticated', () => {
    if (client !== c) return;
    clearInitWatchdog();
    hasAuthenticated = true;
    state.qrDataUrl = '';
    state.detail = 'Authenticated. Loading chats...';
    console.log('[WhatsApp] Authenticated. Loading chats...');
  });

  c.on('ready', () => {
    if (client !== c) return;
    clearInitWatchdog();
    hasAuthenticated = true;
    state.status = 'ready';
    state.detail = 'Connected and ready';
    state.qrDataUrl = '';
    state.qrUpdatedAt = 0;
    state.lastError = '';
    state.phone = c.info && c.info.wid ? c.info.wid.user : '';
    console.log(`[WhatsApp] Ready! Connected as +${state.phone}`);

    if (c.pupPage) {
      c.pupPage.on('close', () => {
        if (client !== c) return;
        console.warn('[WhatsApp] Browser page closed.');
        if (state.status === 'ready') {
          state.status = 'disconnected';
          state.lastError = 'Browser page closed; reconnecting...';
        }
      });
      c.pupPage.on('crash', () => {
        if (client !== c) return;
        console.warn('[WhatsApp] Browser page crashed.');
        state.status = 'disconnected';
        state.lastError = 'Browser page crashed; reconnecting...';
      });
    }

    notifyReadyWaiters(true);
  });

  c.on('auth_failure', async (msg) => {
    if (client !== c) return;
    clearInitWatchdog();
    hasAuthenticated = false;
    state.status = 'error';
    state.detail = 'Authentication failed';
    state.phone = '';
    state.lastError = `Session expired (${msg}). Click Generate Fresh QR to link again.`;
    console.error('[WhatsApp] Auth failure:', msg);
    client = null;
    await destroyClientFast(c, 2000);
    clearAuthSession();
    notifyReadyWaiters(false, state.lastError);
  });

  c.on('disconnected', (reason) => {
    if (client !== c) return;
    clearInitWatchdog();
    state.status = 'disconnected';
    state.detail = String(reason || 'Disconnected');
    state.qrDataUrl = '';
    state.phone = '';
    state.lastError = String(reason || 'Disconnected');
    console.warn('[WhatsApp] Disconnected:', reason);
    if (String(reason).toUpperCase() === 'LOGOUT') {
      hasAuthenticated = false;
      clearAuthSession();
    }
    notifyReadyWaiters(false, state.lastError);
  });

  c.on('message_create', async (msg) => {
    if (client !== c) return;
    try {
      const peerChatId = msg && msg.fromMe ? msg.to : (msg ? msg.from : '');
      if (!msg || !peerChatId || peerChatId.endsWith('@g.us') || peerChatId === 'status@broadcast') {
        return;
      }

      const msgId = msg.id && msg.id._serialized ? msg.id._serialized : '';
      if (msgId && processedFeedbackMsgIds.has(msgId)) {
        return;
      }

      const parsed = parseFeedbackReply(msg.body);
      if (!parsed) return;

      const pending = readJsonArraySafe(PENDING_FEEDBACK_FILE);
      if (pending.length === 0) return;

      let peerDigits = String(peerChatId).replace(/\D+/g, '');
      try {
        const chat = await msg.getChat();
        if (chat && chat.id && chat.id.user) {
          peerDigits = String(chat.id.user).replace(/\D+/g, '');
        }
      } catch (_) {}
      if (!msg.fromMe) {
        try {
          const contact = await msg.getContact();
          if (contact && contact.number) {
            peerDigits = String(contact.number).replace(/\D+/g, '');
          }
        } catch (_) {}
      }
      const peerLast10 = peerDigits.slice(-10);

      const matchIdx = pending.findIndex(
        (item) =>
          item.chatId === peerChatId ||
          item.chatId === msg.from ||
          item.chatId === msg.to ||
          (peerLast10.length >= 8 && item.last10 === peerLast10)
      );
      if (matchIdx === -1) return;

      if (msgId) {
        processedFeedbackMsgIds.add(msgId);
      }

      const target = pending[matchIdx];
      const feedbackList = readJsonArraySafe(FEEDBACK_FILE);
      feedbackList.unshift({
        id: String(Date.now()),
        reference_code: target.reference_code || '',
        patient_name: target.patient_name || 'Patient',
        phone: target.phone || peerDigits,
        doctor: target.doctor || 'Dr.Ketan Chudhari',
        category_name: target.category_name || '',
        rating: parsed.rating,
        comment: parsed.comment,
        source: 'whatsapp',
        created_at: formatNowYmdHis(),
      });
      writeJsonArraySafe(FEEDBACK_FILE, feedbackList);

      pending.splice(matchIdx, 1);
      writeJsonArraySafe(PENDING_FEEDBACK_FILE, pending);

      const googleReviewUrl = getGoogleMapsWriteReviewUrl();
      const thanksMsg = `Thank you, ${target.patient_name || 'Patient'}! We received your *${parsed.rating}/5* rating at *Dr. Ketan's Advanced Dental Clinic*.\n\nPlease tap below to post your rating directly on *Google Maps* as well (takes 10 seconds):\n${googleReviewUrl}\n\nWishing you a healthy smile!`;
      await c.sendMessage(peerChatId, thanksMsg, { sendSeen: false });
      console.log(`[WhatsApp] Saved ${parsed.rating}/5 feedback from ${target.patient_name || peerDigits}`);
    } catch (err) {
      console.warn('[WhatsApp] Feedback reply handler error:', err.message);
    }
  });

  c.initialize().catch((err) => {
    if (client !== c) return;
    clearInitWatchdog();
    const msg = String((err && err.message) || err || '');
    if (/already running for/i.test(msg)) {
      clearAuthSession();
      state.status = 'error';
      state.detail = 'Cleared stale browser lock';
      state.lastError = 'Cleared stale browser lock. Click Generate Fresh QR.';
    } else {
      state.status = 'error';
      state.detail = 'Initialization failed';
      state.lastError = msg || 'Could not load WhatsApp Web. Click Generate Fresh QR.';
    }
    state.qrDataUrl = '';
    console.warn('[WhatsApp] Session paused:', state.lastError);
    notifyReadyWaiters(false, state.lastError);
  });
}

async function restartClient({ resetAuth = false } = {}) {
  if (isRestarting) return;
  isRestarting = true;
  clearInitWatchdog();
  state.status = 'initializing';
  state.detail = resetAuth ? 'Resetting session & launching browser...' : 'Restarting browser...';
  state.qrDataUrl = '';
  state.qrUpdatedAt = 0;
  state.initializingSince = Date.now();
  state.lastError = '';
  try {
    const oldClient = client;
    client = null;
    if (oldClient) {
      await destroyClientFast(oldClient, 2500);
    }
    if (resetAuth) {
      hasAuthenticated = false;
      clearAuthSession();
    }
    createAndStartClient();
  } finally {
    isRestarting = false;
  }
}

async function restartAndWaitReady(timeoutMs = 25000) {
  console.warn('[WhatsApp] Recovering detached browser session...');
  const waitPromise = new Promise((resolve) => {
    const timer = setTimeout(() => resolve({ ok: false, reason: 'Timed out waiting for WhatsApp session to reconnect.' }), timeoutMs);
    readyWaiters.push((ok, reason) => {
      clearTimeout(timer);
      resolve({ ok, reason });
    });
  });
  await restartClient();
  return waitPromise;
}

async function ensureHealthyClient() {
  if (state.status === 'qr') {
    // Waiting for user to scan the QR code on screen; do not destroy/restart it
    return false;
  }
  if (!client || state.status !== 'ready') {
    if (hasAuthenticated && fs.existsSync(AUTH_DIR)) {
      const res = await restartAndWaitReady();
      return res.ok;
    }
    if (state.status === 'expired' || state.status === 'disconnected' || state.status === 'error') {
      restartClient();
    }
    return false;
  }
  try {
    if (!client.pupPage || client.pupPage.isClosed()) {
      const res = await restartAndWaitReady();
      return res.ok;
    }
    await client.pupPage.evaluate(() => true);
    return true;
  } catch (err) {
    if (isDetachedError(err)) {
      const res = await restartAndWaitReady();
      return res.ok;
    }
    return false;
  }
}

createAndStartClient();

function readJsonBody(req) {
  return new Promise((resolve, reject) => {
    let data = '';
    req.on('data', (chunk) => {
      data += chunk;
      if (data.length > 10 * 1024 * 1024) {
        reject(new Error('Payload too large'));
      }
    });
    req.on('end', () => {
      try {
        resolve(data ? JSON.parse(data) : {});
      } catch (e) {
        reject(new Error('Invalid JSON'));
      }
    });
    req.on('error', reject);
  });
}

function sendJson(res, code, payload) {
  res.writeHead(code, { 'Content-Type': 'application/json' });
  res.end(JSON.stringify(payload));
}

const server = http.createServer(async (req, res) => {
  if (req.method === 'GET' && req.url === '/status') {
    const qrAgeSeconds = state.qrUpdatedAt ? Math.floor((Date.now() - state.qrUpdatedAt) / 1000) : 0;
    const initializingSeconds = state.status === 'initializing' && state.initializingSince
      ? Math.floor((Date.now() - state.initializingSince) / 1000)
      : 0;
    return sendJson(res, 200, {
      ...state,
      qrAgeSeconds,
      initializingSeconds,
    });
  }

  if (req.method === 'POST' && req.url === '/refresh-qr') {
    if (state.status === 'ready') {
      return sendJson(res, 200, { ok: true, status: 'ready', phone: state.phone });
    }
    if (state.status === 'qr' && client && client.pupPage && !client.pupPage.isClosed()) {
      try {
        await client.pupPage.evaluate(() => {
          window.require('WAWebCmd').Cmd.refreshQR();
        });
        return sendJson(res, 200, { ok: true, status: 'qr', instant: true });
      } catch (_) {}
    }
    let body = {};
    try {
      body = await readJsonBody(req);
    } catch (_) {}
    const shouldResetAuth = Boolean(body.resetAuth) && state.status !== 'ready';
    restartClient({ resetAuth: shouldResetAuth });
    return sendJson(res, 200, { ok: true, status: 'initializing' });
  }

  if (req.method === 'POST' && req.url === '/logout') {
    clearInitWatchdog();
    state.status = 'initializing';
    state.detail = 'Disconnecting & launching fresh QR session...';
    state.qrDataUrl = '';
    state.qrUpdatedAt = 0;
    state.initializingSince = Date.now();
    state.phone = '';
    state.lastError = '';
    hasAuthenticated = false;

    const oldClient = client;
    client = null;
    rotateClientId();

    (async () => {
      if (oldClient) {
        try {
          if (oldClient.pupPage && !oldClient.pupPage.isClosed()) {
            await Promise.race([
              oldClient.pupPage.evaluate(() => {
                try { window.require('WAWebSocketModel').Socket.logout(); } catch (_) {}
              }).catch(() => {}),
              new Promise((resolve) => setTimeout(resolve, 450)),
            ]);
          }
        } catch (_) {}
        await destroyClientFast(oldClient, 700);
      }
      createAndStartClient();
    })();
    return sendJson(res, 200, { ok: true, status: 'initializing' });
  }

  if (req.method === 'POST' && req.url === '/shutdown') {
    sendJson(res, 200, { ok: true });
    setTimeout(async () => {
      try {
        if (client) await client.destroy().catch(() => {});
      } finally {
        process.exit(0);
      }
    }, 100);
    return;
  }

  if (req.method === 'POST' && req.url === '/send') {
    try {
      const body = await readJsonBody(req);
      const rawPhone = String(body.phone || '').replace(/\D+/g, '');
      const message = String(body.message || '').trim();
      const pdfBase64 = typeof body.pdfBase64 === 'string' ? body.pdfBase64.trim() : '';
      const filename = String(body.filename || 'Dental_Prescription.pdf').trim() || 'Dental_Prescription.pdf';

      if (!rawPhone || (!message && !pdfBase64)) {
        return sendJson(res, 400, { ok: false, detail: 'Phone and message or PDF attachment are required.' });
      }
      if (rawPhone.length < 7 || rawPhone.length > 15) {
        return sendJson(res, 400, {
          ok: false,
          detail: `Invalid phone number (+${rawPhone}). Check patient phone and Default Country Code (e.g. 91).`,
        });
      }

      const healthy = await ensureHealthyClient();
      if (!healthy || state.status !== 'ready' || !client) {
        return sendJson(res, 503, {
          ok: false,
          detail: `WhatsApp is not connected yet (status: ${state.status}). Scan a fresh QR code in Staff Portal first.`,
        });
      }

      const executeSend = async () => {
        const numberId = await client.getNumberId(rawPhone);
        if (!numberId) {
          return {
            notRegistered: true,
            detail: `The number +${rawPhone} is not registered on WhatsApp.`,
          };
        }

        if (pdfBase64) {
          const media = new MessageMedia('application/pdf', pdfBase64, filename);
          const sent = await client.sendMessage(numberId._serialized, media, {
            sendMediaAsDocument: true,
            sendSeen: false,
            caption: message || 'Your digital dental prescription is attached.',
          });
          console.log(`[WhatsApp] Sent PDF "${filename}" to +${rawPhone} (id: ${sent.id._serialized})`);

          let feedbackScheduled = false;
          if (body.sendFeedback && body.feedbackMessage) {
            const delayMs = Math.max(500, Math.min(30000, Number(body.feedbackDelayMs) || 2000));
            const feedbackText = String(body.feedbackMessage);
            const meta = (body.feedbackMeta && typeof body.feedbackMeta === 'object') ? body.feedbackMeta : {};
            const targetSerialized = numberId._serialized;
            const sentRemote = (sent && sent.id && sent.id.remote) ? sent.id.remote : targetSerialized;
            feedbackScheduled = true;

            setTimeout(async () => {
              try {
                if (!client || state.status !== 'ready') return;
                const fbSent = await client.sendMessage(targetSerialized, feedbackText, { sendSeen: false });
                const fbRemote = (fbSent && fbSent.id && fbSent.id.remote) ? fbSent.id.remote : sentRemote;
                registerPendingFeedback({
                  chatId: fbRemote,
                  phone: rawPhone,
                  last10: rawPhone.slice(-10),
                  reference_code: String(meta.reference_code || ''),
                  patient_name: String(meta.patient_name || 'Patient'),
                  doctor: String(meta.doctor || 'Dr.Ketan Chudhari'),
                  category_name: String(meta.category_name || ''),
                });
                console.log(`[WhatsApp] Sent feedback request (${delayMs}ms after Rx PDF) to +${rawPhone}`);
              } catch (fbErr) {
                console.error(`[WhatsApp] Failed to send delayed feedback to +${rawPhone}:`, fbErr.message);
              }
            }, delayMs);
          }

          return {
            ok: true,
            id: sent.id._serialized,
            feedbackScheduled,
            detail: feedbackScheduled
              ? `Prescription PDF (${filename}) sent to +${rawPhone} on WhatsApp, and feedback request will follow in 2 seconds.`
              : `Prescription PDF (${filename}) sent automatically to +${rawPhone} on WhatsApp.`,
          };
        }

        const sent = await client.sendMessage(numberId._serialized, message, { sendSeen: false });
        console.log(`[WhatsApp] Sent confirmation to +${rawPhone} (id: ${sent.id._serialized})`);
        return {
          ok: true,
          id: sent.id._serialized,
          detail: `Message sent automatically to +${rawPhone}.`,
        };
      };

      let result;
      try {
        result = await executeSend();
      } catch (sendErr) {
        if (isDetachedError(sendErr)) {
          const rec = await restartAndWaitReady();
          if (!rec.ok) {
            throw sendErr;
          }
          result = await executeSend();
        } else {
          throw sendErr;
        }
      }

      if (result && result.notRegistered) {
        return sendJson(res, 404, { ok: false, detail: result.detail });
      }

      return sendJson(res, 200, result);
    } catch (err) {
      console.error('[WhatsApp] Send error:', err);
      const rawMsg = String((err && err.message) || err || '').trim();
      const friendly = rawMsg.length <= 3
        ? 'Could not verify or send to that WhatsApp number. Check the phone number and Default Country Code (e.g. 91).'
        : rawMsg;
      return sendJson(res, 500, { ok: false, detail: friendly });
    }
  }

  sendJson(res, 404, { ok: false, detail: 'Not found' });
});

server.on('error', (err) => {
  if (err && err.code === 'EADDRINUSE') {
    console.log(`[WhatsApp] Service already running on http://${HOST}:${PORT}`);
    process.exit(0);
  }
  console.error('[WhatsApp] Server error:', err);
  process.exit(1);
});

server.listen(PORT, HOST, () => {
  console.log(`[WhatsApp] Local background bridge listening on http://${HOST}:${PORT}`);
});
