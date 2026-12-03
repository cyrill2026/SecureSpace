# SecureSpace IT 107 — integration build, 29 October 2026

**Status: UNVERIFIED DEVELOPMENT BUILD — not certified ready for the live defense.**

Student seed: student number ending 46: D1=4, D2=6. Username 7–17, password 10–64 (minimum 10), names max 26, lockout 19/38/76 seconds, OTP 3 minutes, idle 9 minutes, IP threshold 14 attempts per 10 minutes, block 10 minutes, recovery questions Q7/Q2/Q4.

## Installation
1. Install PHP 8.1+ with extensions `pdo_mysql`, `openssl`, `gd`, and `mbstring`; start Apache/MySQL through XAMPP.
2. Back up your old `SecureSpace` folder and existing database. Extract the ZIP to `C:\xampp\htdocs\SecureSpace`.
3. Import `database/securespace.sql` into MySQL if this is a new installation. Then run `database/security_monitoring_migration.sql`, followed by `database/final_security.sql` **exactly once**. The latter uses ALTER TABLE and cannot be rerun without modification.
4. Copy `config.sample.php` to a **private path outside the Apache web root**, for example `C:\secure-private\config.php`. Fill in database and SMTP settings. Generate a 32-byte encryption key via `php -r "echo base64_encode(random_bytes(32)),PHP_EOL;"` and place its output in the private configuration.
5. Set the `SECURESPACE_CONFIG` Apache process environment variable to the absolute location of the private file; restart Apache. For CLI set the same variable before invoking any script (in Windows CMD: `set SECURESPACE_CONFIG=C:\secure-private\config.php`). Do not put the real config inside `htdocs` or Git.
6. Run `composer install` in the SecureSpace directory. PHPMailer is required; SMTP mail is **not** simulated and no hard-coded live password is provided.
7. With a functioning SMTP inbox, create a unique admin through `php tools/create_admin.php` and register two member accounts via the browser. Only test using fictitious registration data and email inboxes you control.
8. Run `php scripts/monitor.php` from your project folder. It scans recent security events and inserts flags.

## Security and functional testing before defense
- Test registration with browser JavaScript disabled and invalid field values.
- Check that OTPs arrive for registration, login and reset; verify expiry, resends and three failed attempts.
- Verify that no session is granted before OTP, and protected pages cannot be opened by URL.
- Confirm temporary lockouts and account alerts using two test IPs; check errors do not reveal whether a user exists.
- Check GDPR/RA10173 consent timestamp, encryption at rest of mobile number, SQL injection, XSS, CSRF, honeypot and blocked IPs.
- Test password history after three changes, and session expiration after nine minutes.
- Check admin-only monitoring, no log modifications, script patterns, and network security headers.
- Complete your real four-week Git journal and at least 30 chronological commits; do **not** fabricate Git history.

## Known limitations and required refinements
This is a development adaptation, **not a full rubric-compliant submission** yet. Dynamic test evidence is absent: SMTP authentication, MySQL migrations and all live flows must be exercised in XAMPP. The monitoring dashboard currently displays key counts, event tables, IP tables, flags and hourly data, but lacks the specified Chart.js bar chart and all filtering controls. Several per-field registration errors are still reported as form-level messages rather than directly beneath their own fields. The username availability check while typing, live CAPTCHA refresh without reloading the page, visible seeded lockout and idle countdowns, and visible resend countdown are incomplete. Recovery answer failure still needs to be bound to the same progressive lockout enforcement as login. Forgot-password unknown-username response needs equivalent indistinguishable flow timing/screens. The strict prohibition on direct browsing of `.js` assets is technically incompatible with web delivery as the handout itself explains. The old `update_profile` endpoint needs review against newer legal-name validation; all administrator pages, advanced audit filters and IP login failure invariants require adversarial testing. The demo must use the instructor-approved proposal and actual signed papers. Do not claim a full score based on this package alone.

## Presenting your own work
Learn and explain `app/final_auth.php`, `app/security.php`, `database/final_security.sql`, and `scripts/monitor.php`. During the instructor's live task you must modify code independently without AI.
