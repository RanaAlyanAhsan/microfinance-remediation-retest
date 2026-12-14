# Microfinance Security Assessment — Task 4: Fixes and Retesting

**Assessor:** Alyan Ahsan | **Client scenario:** Ezitech internship simulation | **Retest date:** 14 December 2026

This repository package documents repairs and retests for three vulnerabilities observed in a **self-controlled, Docker-hosted DVWA lab**. It does **not** represent a security review of a real banking/microfinance deployment.

## Read the retest report

[Task 4 retest report](retest-report.md) — SQL injection, reflected XSS, IDOR, fix descriptions, tested HTTP requests and responses, evidence links, limitations and follow-up steps.

## Contents

```text
README.md
retest-report.md
evidence/
  sql-injection/  # Redacted blocked and normal response screenshots
  xss/            # Browser and Burp retest evidence
  idor/           # Authorized and denied access screenshots
patches/
  sqli/low.php
  xss/low.php
  idor/low.php
  README.md       # Source-provenance warning
```

**Important:** `patches/` are reconstructions of snippets used in the guided lab workflow, not direct copies of your host's fixed code. Before committing as deployed-code evidence, compare each against `~/microfinance-security-lab/task4-fixes/{sqli,xss,idor}/low.php` on Ubuntu or replace it with an actual copy.

## How to apply the fixes in the existing local lab

From Ubuntu, in your existing project directory:

```bash
cd ~/microfinance-security-lab
sudo docker compose config --quiet
sudo docker compose up -d
sudo docker compose up -d --no-deps --force-recreate dvwa
sudo docker compose ps
```

For reproducibility, the `dvwa` service of `compose.yaml` should have these **read-only bind mounts** (do not remove the MariaDB named volume):

```yaml
    volumes:
      - ./task4-fixes/sqli/low.php:/var/www/html/vulnerabilities/sqli/source/low.php:ro
      - ./task4-fixes/xss/low.php:/var/www/html/vulnerabilities/xss_r/source/low.php:ro
      - ./task4-fixes/idor/low.php:/var/www/html/vulnerabilities/bac/source/low.php:ro
```

Verify source mounts and PHP syntax:

```bash
sudo docker inspect microfinance-web --format '{{range .Mounts}}{{println .Source "->" .Destination}}{{end}}'
sudo docker exec microfinance-web php -l /var/www/html/vulnerabilities/sqli/source/low.php
sudo docker exec microfinance-web php -l /var/www/html/vulnerabilities/xss_r/source/low.php
sudo docker exec microfinance-web php -l /var/www/html/vulnerabilities/bac/source/low.php
```

Do not use `docker compose down -v`: this deletes persistent database volumes. Never upload real `.env` secrets, private keys, unredacted session cookies or credentials to a public repository.

## How to retest in Burp Suite

Log into DVWA in the browser; set **DVWA Security → Low**; capture a fresh request and send it to Repeater. Keep the same authenticated session for the normal and modified request in each test.

| Finding | Normal/control | Attack replay | Passing observation |
|---|---|---|---|
| SQLi | `/vulnerabilities/sqli/?id=1&Submit=Submit` | `id=1%27%20OR%20%271%27%3D%271` | One normal profile; injected ID rejected |
| Reflected XSS | `name=Test123` | `name=%3Cscript%3Ealert%281%29%3C%2Fscript%3E` | Script shown as text, not executed |
| IDOR | `/vulnerabilities/bac/?user_id=1&action=View+Profile` | URL `user_id=2` and cookie `user_id=2` with same session | Access denied, without exposing another profile |

Capture the *actual Burp request and response* for both original and modified cases. Save screenshots under `evidence/`, redact PHPSESSID before publishing, and verify the screenshots still show the key parameter and response.

## Evidence checklist

This package includes redacted SQLi, XSS, and IDOR retest screenshots extracted from `Task 7.docx` plus the previous authenticated-IDOR comparison screenshot. All visible session-cookie secrets in exported screenshots should be rechecked before public publication. Verify that the report links open after committing files to GitHub.

## Known limits

- The fixes apply to only three DVWA Low modules in a simulation.
- Syntax checks and three simple regression tests are not a comprehensive secure-code review.
- The BAC patch assumes an existing `bac_log` table for audit inserts. Set up/verify database audit logging separately.
- Historical CVSS base scores describe the issues before remediation. They do not imply the residual risk of the full application is zero.
