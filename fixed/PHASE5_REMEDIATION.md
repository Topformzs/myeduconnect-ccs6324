# Phase 5 — Defence, Hardening & Re-test Evidence Guide
## MyEduConnect Sdn Bhd | CCS6324 Final Assignment

---

## How to run the hardened build

```bash
cp .env.example .env            # set a strong DB_PASS in .env
docker compose up --build -d
```

Web portal: https://localhost (self-signed cert — accept the browser warning)  
REST API:   http://localhost:3000  
MySQL:      NOT exposed to host (removed from docker-compose)  
SSH:        localhost:2222 only if you temporarily re-enable it for re-test

---

## Finding 1 — SQL Injection (CWE-89)

### Root cause
`login.php` and `courses.php` concatenated raw `$_GET`/`$_POST` values directly
into SQL query strings. MySQL executed attacker-controlled SQL fragments.

### Fix applied
**File:** `web-php/src/login.php`, `web-php/src/courses.php`  
Switched to `mysqli_prepare()` + `mysqli_stmt_bind_param()`. User input is
passed as a bound parameter — it is never interpreted as SQL syntax.

```php
// BEFORE (vulnerable)
$query = "SELECT * FROM users WHERE username = '$username' AND password = '$password'";

// AFTER (fixed)
$stmt = mysqli_prepare($conn, "SELECT id, username, role, password FROM users WHERE username = ?");
mysqli_stmt_bind_param($stmt, "s", $username);
```

### Re-test procedure
```bash
# 1. SQLi login bypass — should now fail with HTTP 200 + error message, NOT redirect
curl -c /tmp/jar -X POST https://localhost/login.php -k \
  --data "username=' OR '1'='1' -- &password=anything"
# Expected: page contains "Invalid username or password." — no session cookie set

# 2. sqlmap against the search box — should return "not injectable"
sqlmap -u "https://localhost/courses.php?q=test" --batch --level=3 --risk=2 \
  --dbms=mysql --ssl-cert-validation=false 2>&1 | grep -i "not injectable\|no parameter"
```

**Expected failure:** sqlmap reports "all tested parameters do not appear to be injectable".  
**Screenshot:** terminal showing sqlmap output + curl response body.

---

## Finding 2 — Weak Password Hashing / MD5 (CWE-916)

### Root cause
Passwords were hashed with MD5 (no salt). MD5 hashes for common passwords appear
in rainbow tables — any MD5 hash can be cracked offline in seconds.

### Fix applied
**Files:** `web-php/src/login.php`, `web-php/src/register.php`  
`password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12])` for storage;  
`password_verify($input, $stored_hash)` for verification.

**DB migration:** run `db-init/migrate_passwords.sql` to rehash existing accounts.

```php
// BEFORE
$password = md5($_POST['password']);

// AFTER
$hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
// On login:
if ($user && password_verify($password, $user['password'])) { ... }
```

### Re-test procedure
```bash
# 1. Dump the password column and verify hashes start with $2y$ (bcrypt), not MD5
mysql -h 127.0.0.1 -P 3306 -u root -p"$DB_PASS" myeduconnect \
  -e "SELECT username, LEFT(password,7) AS prefix FROM users;"
# Expected: prefix = '$2y$12$' for ALL rows

# 2. Try cracking with hashcat mode 0 (MD5) — should fail because hashes are now bcrypt
# hashcat -m 0 <hash> /usr/share/wordlists/rockyou.txt
# Expected: hashcat exits "Exhausted" (wrong mode) or "Not cracked"
```

**Screenshot:** MySQL SELECT output showing `$2y$12$` prefix; hashcat exhausted output.

---

## Finding 3 — Exposed MySQL Port / Weak Root Password (CWE-1391)

### Root cause
`docker-compose.yml` mapped host port `3306:3306` and used `root123` as root password,
allowing any host-reachable attacker to connect directly to the database.

### Fix applied
**File:** `docker-compose.yml`  
- Removed `ports: ["3306:3306"]` from the `db` service — port no longer bound to host.
- Moved `db` to `db-internal` network only — web and API containers connect via internal DNS.
- DB password injected via `.env` environment variable (no longer `root123`).

### Re-test procedure
```bash
# From your Kali host — connection must be refused
mysql -h 127.0.0.1 -P 3306 -u root -proot123 2>&1
# Expected: "ERROR 2003 (HY000): Can't connect to MySQL server on '127.0.0.1:3306'"

# Also confirm with nmap
nmap -p 3306 127.0.0.1
# Expected: 3306/tcp  closed  mysql
```

**Screenshot:** mysql error output + nmap showing port closed.

---

## Finding 4 — Weak SSH Credentials (CWE-521)

### Root cause
`admin-server/Dockerfile` set `admin:admin123` — trivially brute-forced with Hydra
in the Phase 4 exploit.

### Fix applied
**File:** `admin-server/Dockerfile`  
1. Password changed to a strong value (`T!m3Stamp_L@b_2026#`).  
2. `PasswordAuthentication no` in sshd_config — only SSH key auth accepted.  
3. `PermitRootLogin no` — root login disabled.  
4. `MaxAuthTries 3` — limits brute-force attempts.  
5. `AllowUsers admin` — only the `admin` account may authenticate via SSH.

### Re-test procedure
```bash
# Temporarily re-enable port 2222 in docker-compose.yml, then:

# 1. Hydra brute force with rockyou — must fail
hydra -l admin -P /usr/share/wordlists/rockyou.txt ssh://127.0.0.1:2222 -t 4 -s 2222
# Expected: "0 valid passwords found" (PasswordAuthentication disabled rejects ALL password attempts)

# 2. Try the old credential manually
ssh -p 2222 admin@127.0.0.1      # enter "admin123"
# Expected: "Permission denied (publickey)" — password auth refused

# 3. Try root login
ssh -p 2222 root@127.0.0.1
# Expected: "Permission denied" or "root login prohibited"
```

**Screenshot:** Hydra output showing 0 valid passwords; SSH permission denied for admin/root.

---

## Finding 5 — Privilege Escalation via World-Writable Cron Script (CWE-732)

### Root cause
`/opt/healthcheck.sh` was `chmod 777` — any low-privilege user could overwrite it.
The root crontab ran it every minute, so editing it achieved command execution as root.

### Fix applied
**File:** `admin-server/Dockerfile`  
```dockerfile
# BEFORE
RUN chmod 777 /opt/healthcheck.sh

# AFTER
RUN chown root:root /opt/healthcheck.sh && chmod 700 /opt/healthcheck.sh
```
Mode `700` = only root can read, write, or execute. The `admin` user cannot access it at all.

### Re-test procedure (from an SSH session as admin)
```bash
# Check the new permissions
ls -la /opt/healthcheck.sh
# Expected: -rwx------ 1 root root ... /opt/healthcheck.sh

# Try to overwrite the script
echo "chmod u+s /bin/bash" > /opt/healthcheck.sh
# Expected: -bash: /opt/healthcheck.sh: Permission denied

# Confirm /bin/bash has NOT gained SUID even if you wait 2 minutes
ls -la /bin/bash
# Expected: -rwxr-xr-x (no 's' bit)
```

**Screenshot:** `ls -la /opt/healthcheck.sh` showing `700 root root`; permission denied on write attempt.

---

## Finding 6 — Cleartext HTTP Traffic (Network-Layer)

### Root cause
All HTTP traffic (including login POST bodies with credentials) was sent in plaintext.
Wireshark could capture and read username/password from TCP stream in Phase 4.

### Fix applied
**Files:** `web-php/Dockerfile`, `web-php/apache-vhost.conf`  
- Self-signed TLS certificate generated with openssl in the Dockerfile.  
- HTTP vhost (port 80) redirects 301 → HTTPS (port 443).  
- TLS 1.2 + 1.3 only; SSLv3/TLS1.0/1.1 disabled.  
- HSTS header set: `Strict-Transport-Security: max-age=63072000`.

### Re-test procedure
```bash
# 1. Confirm HTTP redirects to HTTPS
curl -I http://localhost/ -k
# Expected: HTTP/1.1 301 Moved Permanently, Location: https://localhost/

# 2. Open Wireshark, filter: tcp.port == 443
# Log into the app at https://localhost/login.php
# Inspect the captured packets
# Expected: all TCP payload is TLS Application Data (encrypted) — no readable text

# 3. Confirm old plaintext capture no longer works
# Try: tcp.port == 80 && http
# Expected: only the initial 301 redirect visible; no POST body in plaintext
```

**Screenshot:** Wireshark capture showing TLS Application Data records (no readable credentials); 
curl showing `301 Moved Permanently` on port 80.

---

## Finding 7 — Stored XSS (CWE-79) [additional finding]

### Fix applied
**File:** `web-php/src/course.php`  
Added `htmlspecialchars($r['comment'], ENT_QUOTES, 'UTF-8')` on output.  
Added `Content-Security-Policy` header blocking inline script execution.

### Re-test
Post a review containing `<script>alert(document.cookie)</script>`.  
**Expected:** the text appears literally on screen — no alert box fires.

---

## Finding 8 — IDOR on Profile (CWE-639) [additional finding]

### Fix applied
**File:** `web-php/src/profile.php`  
Added ownership check: if `$requested_id !== $_SESSION['user_id']` AND role is not `admin`,
return HTTP 403.

### Re-test
Log in as `aiman` (student), browse to `https://localhost/profile.php?id=1` (admin's profile).  
**Expected:** HTTP 403, "Access denied" message — admin's data is not returned.

---

## Finding 9 — Unrestricted File Upload (CWE-434) [additional finding]

### Fix applied
**File:** `web-php/src/upload.php`  
- Extension whitelist: jpg, jpeg, png, gif, webp only.  
- MIME check via `finfo` (reads actual file bytes, not browser-supplied type).  
- Files stored at `/var/uploads/` (outside web root) — not directly accessible via URL.  
- Filename randomised with `uniqid()`.

### Re-test
```bash
# Try uploading a PHP webshell
curl -k -b "PHPSESSID=<valid_session>" \
  -F "avatar=@shell.php;type=image/jpeg" \
  https://localhost/upload.php
# Expected: "File type not allowed" or "File content does not match an allowed image type"

# Even if somehow uploaded, try to access it
curl -k https://localhost/uploads/shell.php
# Expected: 403 Forbidden (path is blocked in apache-vhost.conf) or 404
```

---

## Finding 10 — SSRF (CWE-918) [additional finding]

### Fix applied
**File:** `api-node/server.js`  
- URL must match `ALLOWED_THUMBNAIL_HOSTS` allowlist.  
- Private/loopback IP ranges blocked (`isPrivateOrLoopback()`).  
- Only HTTPS URLs accepted.

### Re-test
```bash
# Try the original SSRF probe targeting internal admin server
curl -X POST http://localhost:3000/api/admin/fetch-thumbnail \
  -H "Content-Type: application/json" \
  -H "x-user-id: 1" -H "x-user-role: admin" \
  -d '{"url":"http://adminserver:22"}'
# Expected: {"error":"Only HTTPS URLs are permitted"}

curl -X POST http://localhost:3000/api/admin/fetch-thumbnail \
  -H "Content-Type: application/json" \
  -H "x-user-id: 1" -H "x-user-role: admin" \
  -d '{"url":"http://169.254.169.254/"}'
# Expected: {"error":"Only HTTPS URLs are permitted"} or "Access to internal addresses..."
```

---

## 5.4 Social Engineering Risk Analysis (1 page)

**Scenario 1 — Phishing email to teachers**  
An attacker registers a lookalike domain (`myeduconnect-portal.com.my`) and sends teachers
a fake "system upgrade" email requesting they re-enter credentials. Since DMARC/SPF were
absent (Phase 2, Finding 2), spoofed emails from `@myeduconnect.com.my` were also possible.  
*Controls:* DMARC + SPF + DKIM enforcement; staff phishing-awareness training; MFA on all staff accounts.

**Scenario 2 — Vishing / IT impersonation**  
An attacker calls the admin helpdesk claiming to be a teacher locked out of the system, and
requests a password reset. No verification procedure exists.  
*Controls:* mandatory call-back verification procedure; manager-authorised resets only; log all
helpdesk password resets.

**Scenario 3 — Pretexting targeting parents**  
Attacker poses as a school administrator to extract guardian contact details or payment info,
exploiting trust in the school brand.  
*Controls:* PDPA 2010 data-minimisation awareness training; staff trained to never disclose
student data over phone/email without written authorisation; student data classified as sensitive
under the PDPA Security Principle (Section 9).

**PDPA 2010 Linkage**  
MyEduConnect processes personal data of minors — a heightened obligation under the PDPA
Security Principle and the forthcoming PDPA amendment (2024 Bill) which introduces mandatory
breach notification. The vulnerabilities in Phases 2–4 (especially the exposed DB with student
records and the IDOR allowing cross-user data access) would each constitute a "personal data
breach" requiring notification to the Commissioner within the proposed 72-hour window.

---

## Evidence Pack Checklist

For your submission ZIP, ensure you have:
- [ ] Before screenshots: sqlmap injectable, mysql login success, SSH login success, Wireshark plaintext
- [ ] After screenshots: each re-test above showing the attack FAILING
- [ ] `docker ps` output showing hardened containers running
- [ ] `nmap -p 3306 127.0.0.1` showing port closed
- [ ] `ls -la /opt/healthcheck.sh` showing `700 root root`
- [ ] Wireshark capture showing TLS Application Data (encrypted)
- [ ] MySQL SELECT showing `$2y$12$` bcrypt prefix
