# SecureSpace V4 — original-login recovery / easy registration

This is based on the original project and the V2 animated UI, **not** the V3 fail-closed registration guard. Existing database names, tables, user IDs, password hashes, session permissions, and booking records are not changed. No SQL migration is bundled or required for an existing database that already uses `final_security.sql`.

## Install without losing accounts
1. Back up both `C:\xampp\htdocs\SecureSpace` and the existing MySQL database.
2. Stop Apache, replace the project PHP/CSS/JS files with V4, retaining your existing `C:\secure-private\config.php` and `SECURESPACE_CONFIG` environment variable. Do not re-import SQL and do not run any `CREATE ADMIN` script.
3. Restart Apache and MySQL. In a browser on the same PC, visit `http://localhost/SecureSpace/index.php?page=login`.
4. Sign in with an existing account using **username or email** and its unchanged password. On `localhost` from the same PC, the app finishes sign-in directly after password + CAPTCHA, without needing SMTP; remote/deployed traffic still requires OTP.
5. Create a new account on `http://localhost/SecureSpace/index.php?page=register`. Name, email, username, password (8+), recovery answers, consent, and CAPTCHA are needed. Student ID, date of birth, postal address, mobile and use details are optional.

## Important
- Localhost password-only mode is an explicit development convenience. **Do not put this project on a public server until email SMTP/OTP, rate limits and encryption are reviewed and verified.** For non-local users, the application retains OTP requirements.
- If the app has no valid mobile encryption key, it tries to create `securespace-mobile.key` beside the `SECURESPACE_CONFIG` private configuration file (outside htdocs). Never delete or rotate that file casually: it is needed to decrypt later mobile data. If the key cannot be created, signup still succeeds but **the phone number is omitted** rather than stored in plaintext.
- A previous account created by V3 but left unverified can sign in from localhost after entering its correct password, and will be marked verified. You do not have to register a duplicate.
- The original login lockouts, CSRF, CAPTCHA, password hashing, reservation roles/permissions, and production email OTP have not been removed.
- Database, SMTP, and live account behavior must still be verified against the user's own XAMPP system. This build cannot access the user's real database or SMTP configuration.
- The login page uses username OR email. The compact register layout and Aurora background motion remain in place.
