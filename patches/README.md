# Reference code for Task 4

These files recreate the patched PHP snippets provided in the conversation. **They were not pulled directly from the user's Ubuntu VM** and cannot independently prove that the deployed container uses identical bytes. Compare them to the actual files in `~/microfinance-security-lab/task4-fixes/` before committing.

`patches/sqli/low.php` -> DVWA `/var/www/html/vulnerabilities/sqli/source/low.php`  
`patches/xss/low.php` -> DVWA `/var/www/html/vulnerabilities/xss_r/source/low.php`  
`patches/idor/low.php` -> DVWA `/var/www/html/vulnerabilities/bac/source/low.php`

The BAC reference patch logs to an existing `bac_log` table; set up that table explicitly in a deployment that needs audit logging. Failed logging does not allow unauthorized access but is a monitoring gap.

A code file passing `php -l` verifies syntax only: it does not prove authorization, security or functionality. Retest actual mounted code in the local lab.
