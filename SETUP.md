# MyEduConnect — Lab Setup Guide

## Requirements
- Docker + Docker Compose installed
- Ports 8080, 3000, 3306, 2222 free on the host

## Run it
```bash
docker compose up --build
```

- Web portal: http://localhost:8080
- REST API:   http://localhost:3000
- MySQL:      localhost:3306 (intentionally exposed)
- Admin server SSH: localhost:2222

## Demo accounts
All seeded accounts use the password: **Password123**

| Username | Role |
|---|---|
| admin | admin |
| tan_teacher | teacher |
| aiman | student |
| meiling | student |
| razak_parent | parent |

## Admin server SSH (weak credential, intentional)
```bash
ssh -p 2222 admin@localhost   # password: admin123
```

## Reset the lab to a clean state
```bash
docker compose down -v
docker compose up --build
```
(`-v` wipes the MySQL volume so seed data reloads from `db-init/init.sql`.)

---

## Vulnerability Matrix

| # | Vulnerability | Class | Location | How to trigger |
|---|---|---|---|---|
| 1 | SQL Injection (login bypass) | OWASP A03:2021 – Injection / CWE-89 | `web-php/src/login.php` | POST `username` + `password` field with `' OR '1'='1' -- ` |
| 2 | SQL Injection (search) | OWASP A03:2021 – Injection / CWE-89 | `web-php/src/courses.php` | `GET /courses.php?q=' UNION SELECT id,username,password,role,1 FROM users -- ` |
| 3 | Stored XSS | OWASP A03:2021 – Injection / CWE-79 | `web-php/src/add_review.php` (sink in `course.php`) | Post a review containing `<script>alert(document.cookie)</script>` |
| 4 | IDOR (web) | OWASP A01:2021 – Broken Access Control / CWE-639 | `web-php/src/profile.php` | While logged in as any user, browse `?id=1`, `?id=2`, etc. |
| 5 | IDOR (API) | OWASP A01:2021 – Broken Access Control / CWE-639 | `api-node/server.js` `GET /api/users/:id` | `curl http://localhost:3000/api/users/1` with no auth header at all |
| 6 | Unrestricted File Upload | OWASP A04:2021 – Insecure Design / CWE-434 | `web-php/src/upload.php` | Upload a `.php` file containing a webshell |
| 7 | SSRF | OWASP A10:2021 – SSRF / CWE-918 | `api-node/server.js` `POST /api/admin/fetch-thumbnail` | `{"url":"http://adminserver:22"}` to prove internal-service reachability |
| 8 | Weak SSH credential | Server misconfiguration / CWE-521 | `admin-server` container | `ssh -p 2222 admin@localhost`, password `admin123` |
| 9 | Exposed DB port + weak root password | Server misconfiguration / CWE-1391 | `db` container, host port 3306 | `mysql -h 127.0.0.1 -P 3306 -u root -proot123` |
| 10 | World-writable uploads dir | Server misconfiguration / CWE-732 | `web-php/src/uploads/` | `ls -la` inside the `web` container shows `777` |
| 11 | Privilege escalation via writable cron script | Server misconfiguration / CWE-732 | `admin-server` `/opt/healthcheck.sh`, run by root every minute via `/etc/crontab` | As `admin`, edit `/opt/healthcheck.sh` to add a reverse shell or `chmod u+s /bin/bash`, wait for the next cron tick |
| 12 | Weak password hashing (MD5, no salt) | Cryptographic failure / CWE-916 | `web-php/src/login.php`, `register.php`, `db-init/init.sql` | Dump `users.password` via SQLi (#1/#2) and crack with a rainbow table / hashcat mode 0 |
| 13 | Cleartext network traffic | Cryptographic failure / network-layer | All HTTP traffic between browser↔web, web↔api, web↔db | Capture with Wireshark, observe plaintext login POST body and DB query traffic |
| 14 | Hardcoded credentials in source | Cryptographic failure / CWE-798 | `web-php/src/config.php`, `api-node/server.js` | Visible directly in the (private) git repo |
| 15 | Planted flag for post-exploitation demo | — | `admin-server` `/root/flag.txt` | Reachable only after privesc (#11) |

Use this table directly as the basis for your Phase 1 vulnerability matrix deliverable — extend the "Severity" and "CVSS" columns once you reach Phase 4.
