# SecureSpace IT 107 adaptation — implementation status

This is a **partial source-code adaptation**, not a completed, tested final project.

## Changed in this ZIP
- Preserved existing booking, role, styling and interface source files.
- Personalized constants for D1=4 and D2=6 in `config.sample.php`, including the nine-minute idle session timeout.
- Moved secret configuration to a private, external file selected with `SECURESPACE_CONFIG`.
- Added `.gitignore` before committing and blocked `/scripts/` through Apache configuration.
- Added SQL migration for security events and flags and a functional CLI monitoring analyzer (once events exist).

## Setup
1. Import `database/securespace.sql` and `database/security_monitoring_migration.sql` in phpMyAdmin.
2. Copy `config.sample.php` to a private config.php OUTSIDE Apache htdocs and update DB credentials. Do not place actual secrets in the repository.
3. Configure environment variable `SECURESPACE_CONFIG` with its absolute path; restart Apache / terminal.
4. Open SecureSpace normally and confirm database connectivity.
5. Run `php scripts/monitor.php` from the project directory. Initially it shows zero because existing operations do not yet populate `security_events`.
6. Run `php -l` to check PHP files. Do not publish publicly until authentication is rebuilt and validated.

## Remaining after signed proposal (NOT IMPLEMENTED)
- Required registration fields and system-specific fields; validation mapping and privacy consent.
- Email-based registration/login/reset OTP; no authenticated session before login OTP.
- CAPTCHA on three forms, progressive tier lockout, resend controls, failed OTP rules, and security alert email.
- Account/IP lockout integration, password history, security event instrumentation, encryption of mobile number.
- Read-only admin security dashboard/JSON endpoint, complete 13-protection assessment and live testing.

**Important:** old login still signs users in after password-only authentication. Existing throttling is NOT the handout's required tiered lockout. Seed constants do not by themselves implement the protection. Do not demo this version as compliant.
