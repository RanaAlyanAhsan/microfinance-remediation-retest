# Task 4 — Vulnerability Remediation and Retest Report

**Project:** Microfinance Platform Security Recon and OWASP Top 10 Assessment  
**Client scenario:** Ezitech (simulated training application; no real customer environment)  
**Assessor:** Alyan Ahsan — Cybersecurity Intern  
**Date of retest:** 14 December 2026  
**Lab:** Ubuntu virtual machine, Docker Compose, DVWA configured at Low, MariaDB, Burp Suite Community Edition  
**Authorized target:** `http://127.0.0.1:4280` (localhost only)  
**Baseline:** [Task 3 findings report](https://github.com/RanaAlyanAhsan/microfinance-task3-security-assessment/blob/main/findings-report.md)

## 1. Executive summary

Three vulnerabilities found in the local DVWA training app were addressed in the low-security PHP modules: SQL injection (SQLi), reflected cross-site scripting (XSS), and broken access control / insecure direct object reference (IDOR). The code changes were kept as host-side PHP files mounted into the web container using Docker Compose so they survive container recreation.

The observed retest outcomes match the intended mitigations for the tested cases: SQLi input is rejected without expanding the result set (reported), reflected script is rendered as text without an alert (browser screenshot verified), and a modified identity cookie no longer permits access to another sample profile (Burp request and response screenshot verified). **This is a limited regression retest, not a claim that the application is free of all vulnerabilities.**

### Summary of tested cases

| ID | Finding | Fix implemented in the lab | Retest result | Evidence status |
|---|---|---|---|---|
| F-01 | SQL injection | Input type validation + parameterized SQL statements | **Passed for tested inputs**: modified `id` rejected; normal ID works | Two redacted Task 4 screenshots now attached |
| F-02 | Reflected XSS | HTML output encoding via `htmlspecialchars()` | **Passed, observed**: input displayed as text, no JavaScript alert | Browser screenshot and redacted Burp response attached |
| F-03 | IDOR / broken access control | Authorization against session-derived `dvwaCurrentUser()` ID instead of mutable cookie | **Passed, observed**: cookie `user_id=2` did not grant access | Authorized-profile and redacted cookie-tampering screenshots included |

**Evidence integrity:** Redacted Task 4 screenshots are now supplied for all three tested categories. The screenshots were extracted from the intern-provided `Task 7.docx`. These support the specific documented tests, not a comprehensive guarantee of application security.

## 2. Environment and deployment

The affected code is in the local DVWA **Low** vulnerability modules. The host-side fixes were developed under `~/microfinance-security-lab/task4-fixes/` and configured as read-only bind mounts in the DVWA service:

```yaml
volumes:
  - ./task4-fixes/sqli/low.php:/var/www/html/vulnerabilities/sqli/source/low.php:ro
  - ./task4-fixes/xss/low.php:/var/www/html/vulnerabilities/xss_r/source/low.php:ro
  - ./task4-fixes/idor/low.php:/var/www/html/vulnerabilities/bac/source/low.php:ro
```

Following changes to `compose.yaml`, the web container was recreated with `docker compose up -d --no-deps --force-recreate dvwa`. The database service and its named volume were retained. The intern reported successful PHP syntax and bind-mount checks, but raw command output is not attached here; see the README for reproducible verification commands. Changes to only these three DVWA Low modules **do not remediate all DVWA modules or higher security modes**.

## 3. F-01 — SQL injection remediation and retest

**Affected endpoint:** `GET /vulnerabilities/sqli/`  
**Parameter:** `id`  
**Prior finding:** A single quote generated a database syntax error, and a boolean-true expression returned multiple records when only one record was expected.

### Root cause and fix

The original MySQL code inserted an untrusted `id` directly into the SQL string:

```php
$query = "SELECT first_name, last_name FROM users WHERE user_id = '$id';";
```

The replacement validates a positive numeric ID and uses a bound parameter:

```php
$stmt = mysqli_prepare($db,
    "SELECT first_name, last_name FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
```

The SQLite branch similarly uses `:id` with `SQLITE3_INTEGER`; returned text is HTML-encoded and database errors are handled without displaying raw SQL error details.

### Retest requests and observed responses

**S01 — Normal functionality**

```http
GET /vulnerabilities/sqli/?id=1&Submit=Submit HTTP/1.1
Host: 127.0.0.1:4280
Cookie: PHPSESSID=[REDACTED]; security=low
```

**Observed/reported response:** `ID: 1`, `First name: admin`, `Surname: admin` (one result). See [redacted normal-response capture](evidence/sql-injection/02-sqli-retest-normal.png).

**S02 — Original injection attempt repeated against fixed code**

```http
GET /vulnerabilities/sqli/?id=1%27%20OR%20%271%27%3D%271&Submit=Submit HTTP/1.1
Host: 127.0.0.1:4280
Cookie: PHPSESSID=[REDACTED]; security=low
```

**Observed/reported response:** `Invalid user ID.` The previous multi-record behavior was not observed in this retest. See [redacted injection-blocked capture](evidence/sql-injection/01-sqli-retest-blocked.png).

**Result:** Pass for the documented test cases. Evidence: [S02 blocked](evidence/sql-injection/01-sqli-retest-blocked.png) and [S01 valid](evidence/sql-injection/02-sqli-retest-normal.png).

## 4. F-02 — Reflected XSS remediation and retest

**Affected endpoint:** `GET /vulnerabilities/xss_r/`  
**Parameter:** `name`  
**Prior finding:** `<script>alert(1)</script>` was reflected into the HTML response and executed in a browser alert.

### Root cause and fix

The original code appended raw `$_GET['name']` into an HTML `<pre>` element. It was replaced with encoding appropriate for an HTML text context:

```php
$name = htmlspecialchars($_GET['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$html .= '<pre>Hello ' . $name . '</pre>';
```

### Retest request and observed response

```http
GET /vulnerabilities/xss_r/?name=%3Cscript%3Ealert%281%29%3C%2Fscript%3E HTTP/1.1
Host: 127.0.0.1:4280
Cookie: PHPSESSID=[REDACTED]; security=low
```

**Expected encoded HTML source (consistent with observed rendering):**

```html
<pre>Hello &lt;script&gt;alert(1)&lt;/script&gt;</pre>
```

**Observed browser behavior:** The page visibly displayed `Hello <script>alert(1)</script>` as plain text, and no alert appeared in the provided screenshot.

- [X01 — browser showing harmless text](evidence/xss/03-xss-retest-blocked.webp)
- [X01a — additional redacted browser evidence](evidence/xss/03-xss-rendered-as-text.png)
- [X02 — redacted Burp request/response](evidence/xss/04-xss-retest-burp.png)

**Result:** Pass for the observed reflected-script payload, with browser and Burp evidence. This does not prove other output contexts or DVWA XSS modules are safe.

## 5. F-03 — IDOR / broken access control remediation and retest

**Affected endpoint:** `GET /vulnerabilities/bac/`  
**Input:** `user_id` query parameter and `user_id` cookie  
**Prior finding:** A previous regular-user session retrieved user 2's sample profile by changing both the URL ID and the client-controlled `user_id` cookie to `2`.

### Root cause and fix

Previously the authorization check compared the request target to a client-editable cookie (`$id == intval($_COOKIE['user_id'])`). The replacement obtains the current username from `dvwaCurrentUser()`, looks up its account ID in the database using a prepared statement and compares the requested ID against that **server-derived principal**. The display role is read from the database rather than the user-editable `user_role` cookie. Unauthorized requests are denied by default.

### Retest cases

**B01 — Normal authorized request**

```http
GET /vulnerabilities/bac/?user_id=1&action=View+Profile HTTP/1.1
Host: 127.0.0.1:4280
Cookie: PHPSESSID=[REDACTED]; security=low
```

**Observed response:** Authenticated user 1's profile (`User ID: 1`, `Name: admin admin`, `Current Role: admin`) displayed.

[View authorized browser evidence](evidence/idor/06-idor-retest-authorized.webp)

**B02 — Repeat original cookie-tampering scenario**

```http
GET /vulnerabilities/bac/?user_id=2&action=View+Profile HTTP/1.1
Host: 127.0.0.1:4280
Cookie: PHPSESSID=[REDACTED]; security=low; user_id=2
```

**Observed HTTP response (Burp Repeater):**

```text
Access denied. You can only view your own profile.
Current Role: admin
```

[View redacted Burp request and response](evidence/idor/05-idor-retest-blocked.png)

**Result:** Pass for the tested cookie-manipulation scenario using the same authenticated session. The role shown in this retest is `admin`, unlike the earlier Task 3 regular-user session; the same session principal was nevertheless prevented from switching to user 2. A further low-privilege-account regression test would improve assurance.

## 6. Risk evaluation and limitations

- The previously assigned **provisional Task 3 CVSS v3.1 scores** were SQLi 8.1 (High), XSS 5.4 (Medium), IDOR 4.3 (Medium). These characterize the prior issues in the simulated scenario; they are **not post-fix scores**.
- The tests validate selected payloads and the three modified DVWA Low endpoints only. Other endpoints, stored/DOM XSS, other SQL inputs, business processes and production authentication are outside this retest.
- The IDOR reference implementation assumes `bac_log` already exists. If it does not, the access decision remains deny-by-default but the audit insert can fail; initialize and verify logging separately before relying on it.
- The code files in `patches/` are reconstructed from commands supplied during the conversation. They are **reference copies**, not independent byte-for-byte exports of the running Ubuntu VM. Compare them to the deployed host files prior to committing them as actual fixed code.
- The screenshots show controlled sample data, not real borrower records. No real Ezitech service, staging server, third-party site or financial system was tested.

## 7. Final review checklist

- [x] Evidence of browser-rendered XSS payload being harmless (provided screenshot).
- [x] Evidence of authorized BAC access and denied cookie-tampering request (provided screenshots).
- [x] Attach redacted SQLi blocked and normal response screenshots from the actual retest.
- [x] Attach redacted XSS Burp request/response screenshot from the actual retest.
- [ ] Confirm repository `patches/` matches the actual `~/microfinance-security-lab/task4-fixes/` files.
- [ ] Commit this report, verified fixes, evidence and README; check every Markdown image link after upload.

**Overall:** The three targeted mitigations behaved as intended in the documented local retests. Screenshots are included for all three findings. **Before the final submission, compare the reference PHP patches in this package with the actual fixed host files** and verify the Markdown links on GitHub.
