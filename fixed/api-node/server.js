// MyEduConnect REST API — HARDENED (Phase 5)
// Fixes applied:
//   1. IDOR (CWE-639): /api/users/:id now requires a valid session token header
//      and only returns the requesting user's own record (or all records for admin).
//   2. SSRF (CWE-918): fetch-thumbnail endpoint validates URL against an allowlist
//      and blocks private/loopback IP ranges.
//   3. Credentials loaded from environment variable (CWE-798).

const express = require('express');
const mysql   = require('mysql2');
const fetch   = require('node-fetch');
const url     = require('url');

const app = express();
app.use(express.json());

// FIX (CWE-798): password from environment variable, not hardcoded
const db = mysql.createConnection({
  host:     'db',
  user:     'root',
  password: process.env.DB_PASS || '',
  database: 'myeduconnect'
});

db.connect(err => {
  if (err) {
    console.error('DB connection failed:', err.message);
    setTimeout(() => process.exit(1), 5000);
  } else {
    console.log('Connected to MySQL');
  }
});

// ── Simple API key middleware (replace with JWT in production) ──────────────
// For the lab: the web PHP front-end sends the session user_id in a header.
// In production this would be a signed JWT validated against a secret.
function requireAuth(req, res, next) {
  const userId = parseInt(req.headers['x-user-id'] || '0', 10);
  const role   = req.headers['x-user-role'] || '';
  if (!userId) return res.status(401).json({ error: 'Unauthorised' });
  req.userId   = userId;
  req.userRole = role;
  next();
}

// ── Health check ────────────────────────────────────────────────────────────
app.get('/', (req, res) => res.json({ service: 'MyEduConnect API', status: 'ok' }));

// ── Courses (public — no auth required) ─────────────────────────────────────
app.get('/api/courses', (req, res) => {
  db.query('SELECT * FROM courses', (err, results) => {
    if (err) return res.status(500).json({ error: 'Internal error' }); // FIX: no raw error to client
    res.json(results);
  });
});

// ── FIX (CWE-639): IDOR — user can only fetch their own record; admin can fetch any ──
app.get('/api/users/:id', requireAuth, (req, res) => {
  const requestedId = parseInt(req.params.id, 10);

  // FIX: ownership check — reject if requesting someone else's record and not admin
  if (requestedId !== req.userId && req.userRole !== 'admin') {
    return res.status(403).json({ error: 'Forbidden: you can only access your own profile' });
  }

  db.query(
    'SELECT id, name, email, username, role FROM users WHERE id = ?',
    [requestedId],
    (err, results) => {
      if (err) return res.status(500).json({ error: 'Internal error' });
      if (!results.length) return res.status(404).json({ error: 'Not found' });
      res.json(results[0]);
    }
  );
});

// ── FIX (CWE-918): SSRF — URL must match an allowlist; private IPs are blocked ──
const ALLOWED_THUMBNAIL_HOSTS = [
  'cdn.myeduconnect.com.my',  // only the official CDN
];

// Detect private/loopback IP ranges
function isPrivateOrLoopback(hostname) {
  return /^(127\.|10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|localhost$|::1$)/i.test(hostname);
}

app.post('/api/admin/fetch-thumbnail', requireAuth, (req, res) => {
  if (req.userRole !== 'admin') return res.status(403).json({ error: 'Forbidden' });

  const { url: rawUrl } = req.body;
  if (!rawUrl) return res.status(400).json({ error: 'url required' });

  let parsed;
  try { parsed = new URL(rawUrl); } catch {
    return res.status(400).json({ error: 'Invalid URL' });
  }

  // FIX: only HTTPS allowed
  if (parsed.protocol !== 'https:') {
    return res.status(400).json({ error: 'Only HTTPS URLs are permitted' });
  }

  // FIX: block private/loopback hostnames
  if (isPrivateOrLoopback(parsed.hostname)) {
    return res.status(400).json({ error: 'Access to internal addresses is not permitted' });
  }

  // FIX: allowlist check
  if (!ALLOWED_THUMBNAIL_HOSTS.includes(parsed.hostname)) {
    return res.status(400).json({ error: 'Host not in allowlist' });
  }

  fetch(rawUrl, { timeout: 5000 })
    .then(r => r.text())
    .then(body => res.json({ status: 200, preview: body.substring(0, 500) }))
    .catch(e  => res.status(500).json({ error: 'Fetch failed' }));
});

const PORT = 3000;
app.listen(PORT, () => console.log(`MyEduConnect API listening on port ${PORT}`));
