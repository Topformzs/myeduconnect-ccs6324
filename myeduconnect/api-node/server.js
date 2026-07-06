// MyEduConnect REST API - serves the (hypothetical) mobile app.
// Satisfies the "additional component beyond the website" requirement (1.1).
//
// Intentional vulnerabilities in this file:
//   1. IDOR on GET /api/users/:id        (CWE-639)
//   2. SSRF on POST /api/admin/fetch-thumbnail (CWE-918)
//   3. Cleartext HTTP only, no TLS       (network-layer weakness)
//   4. Hardcoded DB credentials          (CWE-798)

const express = require('express');
const mysql = require('mysql2');
const fetch = require('node-fetch');

const app = express();
app.use(express.json());

const db = mysql.createConnection({
  host: 'db',
  user: 'root',
  password: 'root123', // intentional hardcoded weak credential, matches web app
  database: 'myeduconnect'
});

db.connect(err => {
  if (err) {
    console.error('DB connection failed, retrying in 5s:', err.message);
    setTimeout(() => process.exit(1), 5000);
  } else {
    console.log('Connected to MySQL');
  }
});

app.get('/', (req, res) => {
  res.json({ service: 'MyEduConnect API', status: 'ok' });
});

app.get('/api/courses', (req, res) => {
  db.query('SELECT * FROM courses', (err, results) => {
    if (err) return res.status(500).json({ error: err.message });
    res.json(results);
  });
});

// VULNERABLE: IDOR - returns ANY user record by ID, no auth/ownership check at all (CWE-639)
// Try: GET /api/users/1, /api/users/2, /api/users/3 ...
app.get('/api/users/:id', (req, res) => {
  const id = parseInt(req.params.id, 10);
  db.query('SELECT id, name, email, username, role FROM users WHERE id = ?', [id], (err, results) => {
    if (err) return res.status(500).json({ error: err.message });
    if (!results.length) return res.status(404).json({ error: 'not found' });
    res.json(results[0]);
  });
});

// VULNERABLE: SSRF - "admin" feature to fetch a course thumbnail from an arbitrary URL,
// no allow-list / no blocking of internal addresses (CWE-918).
// Try: POST { "url": "http://adminserver:22" } or http://169.254.169.254/ style targets
// against your own lab network to demonstrate internal service reachability.
app.post('/api/admin/fetch-thumbnail', async (req, res) => {
  const { url } = req.body;
  if (!url) return res.status(400).json({ error: 'url required' });
  try {
    const r = await fetch(url, { timeout: 5000 });
    const body = await r.text();
    res.json({ status: r.status, preview: body.substring(0, 500) });
  } catch (e) {
    res.status(500).json({ error: e.message });
  }
});

const PORT = 3000;
app.listen(PORT, () => console.log(`MyEduConnect API listening on http://0.0.0.0:${PORT} (HTTP only - no TLS, intentional)`));
