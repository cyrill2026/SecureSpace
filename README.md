# SecureSpace — Facility Reservation & Access Management System

A **functional PHP 8.1+ and MySQL/MariaDB** application for a one-subject Information Security / Cybersecurity project. Designed with a self-contained, responsive **glassmorphism interface** and intended to run in **XAMPP on Windows**.

> **Important:** This is a classroom/demo project, not a penetration-tested production service. It implements defense-in-depth controls, but no software can be guaranteed vulnerability-free. Use synthetic/sample user data during demonstrations. Do not expose a default XAMPP installation directly to the internet.

## Quick installation (Windows / XAMPP)

1. Download and unzip the release. Place the whole folder `SecureSpace_XAMPP` inside `C:\xampp\htdocs\`.
2. Open the **XAMPP Control Panel**. Start **Apache** and **MySQL**.
3. Visit `http://localhost/phpmyadmin`.
4. Click the **Import** tab from the phpMyAdmin home page. Choose `C:\xampp\htdocs\SecureSpace_XAMPP\database\securespace.sql` and click **Import/Go**. The file automatically creates the `securespace_it107_db` database and all six tables (users, facilities, reservations, notifications, audit_logs, login_attempts). It also adds six sample campus facilities. You do **not** need to create these tables by hand.
5. In `app/config.php`, check your database settings. The defaults are `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_NAME=securespace_it107_db`, `DB_USER=root`, `DB_PASSWORD=''` (blank, local XAMPP only). Change if your local MySQL setup differs.
6. Run the secure administrator setup in Windows Command Prompt:

   ```cmd
   C:\xampp\php\php.exe C:\xampp\htdocs\SecureSpace_XAMPP\tools\create_admin.php
   ```

   Enter **name, email, username, password**, and confirmation when prompted. **No default administrator password** is supplied. Only the first administrator can be created this way. User registration creates standard **member** accounts; the administrator can promote them to approvers.
7. Open **http://localhost/SecureSpace_XAMPP/** in Chrome, Edge, or Firefox.
8. Register a member account and sign in with your **username or email and password**.

If Apache uses another port (for example 8080), change the URL to `http://localhost:8080/SecureSpace_XAMPP/`. If your extracted folder is renamed, the web URLs adapt automatically. The command-line path above must match the actual folder name.

### Common errors

- **Database unavailable**: MySQL is not running; SQL has not been imported; DB name/credentials are wrong; or your PHP lacks the `pdo_mysql` extension. Enable `extension=pdo_mysql` in XAMPP `php.ini` and restart Apache when needed.
- **Unknown database**: Import `database/securespace.sql` from the phpMyAdmin main/home page. The SQL includes `CREATE DATABASE` and `USE`.
- **Access denied for user 'root'**: Configure the correct password in `app/config.php`.
- **Apache page not found**: Confirm `C:\xampp\htdocs\SecureSpace_XAMPP\index.php` exists, and verify the URL and Apache port.
- **Form security check failed**: Refresh the form, log back in if necessary, and submit again; CSRF tokens are bound to sessions.
- **Reservation conflict**: An approved booking overlaps. Try another time. Multiple pending requests can overlap, but staff can only approve a conflict-free slot.
- **Approver cannot review**: Account role is `member`. Ask the administrator to change it to `approver` under **User access**.
- **Styles do not load**: Verify `assets/css/styles.css` exists and the project directory is under XAMPP `htdocs`.

## Functional modules

| Role | Capabilities |
|---|---|
| Guest | View homepage, browse available facilities, see public busy time blocks, register, sign in |
| Member | All public capabilities + dashboard, request reservation, view own history/status, cancel eligible requests, see notifications, update profile/password |
| Approver | Member capabilities + review all pending requests, approve/reject, inspect reservations, mark finished bookings completed |
| Administrator | All approver capabilities + facility management, user role/status administration, reservation CSV reporting, security audit log, administrator cancellation |

### Reservation lifecycle

1. Member selects an available facility and submits an event title, purpose, start/end time, and attendees.
2. Backend validates time range, opening hours, capacity, future date, and conflict with approved bookings.
3. Request enters `pending`. Staff receives in-app notifications.
4. An approver or administrator reviews the request, optionally adds a note, and chooses **Approve** or **Reject**.
5. Approvals happen within an InnoDB transaction with a facility row lock and **a second overlapping-booking check**, preventing simultaneous reviewers from double-booking.
6. Requester receives an in-app decision notification and can cancel a pending/approved future booking.
7. Staff can mark finished approved bookings as **Completed**.

### Booking rules

- Minimum 30 minutes, maximum 8 hours; same calendar date.
- Must start in the future, no more than 90 days ahead.
- Must be within facility operating hours and within capacity.
- Approved reservations may not overlap (back-to-back slots are permitted).
- Maintenance/inactive facilities cannot accept new requests or approvals.
- An administrator cannot change facility hours/capacity/status in ways that invalidate upcoming approved bookings.

## Security highlights

- PDO with MySQL **native prepared statements** (emulation disabled) to protect SQL queries.
- Server-side input validation, parameterized filters, and context-safe HTML encoding (`htmlspecialchars`) to reduce injection and XSS risk.
- Passwords stored using PHP `password_hash` and verified with `password_verify`, never stored or logged as plaintext.
- CSRF tokens on every state-changing form, including login, logout, admin actions and profile updates.
- HTTP-only session cookies; `SameSite=Lax`; `Secure` flag is enabled automatically when the site uses HTTPS; strict session mode; session ID regenerated on login/password change.
- 30-minute idle-session timeout and a per-user session version that invalidates old sessions when credentials or access change.
- Server-enforced roles on every privileged action; reservation ownership checks on detail/cancel endpoints.
- Failed-login throttling by account and IP over 15 minutes to resist rapid guessing.
- Restrictive Content Security Policy and other standard response headers.
- A database audit trail for important security, account, request, and administrator events.
- Exported CSV cells that begin with spreadsheet formula metacharacters are prefixed to reduce CSV injection risk.
- `.htaccess` rules block direct web access to `app/`, `database/`, `tools/`, `tests/` and server configuration / SQL files on Apache.
- Generic public error messages (details go to the PHP error log rather than the browser).

**Production considerations:** Install HTTPS/TLS, use a dedicated least-privileged database account instead of local root, configure encrypted backups, rate-limit at the web-server/network layer, set `display_errors=Off`, restrict administrator access, configure monitoring, and carry out third-party testing. If reverse-proxied, configure HTTPS detection securely. No email password-recovery workflow is included because that requires verified mail delivery; students can use the authenticated **Change password** feature.

## Project files

```
SecureSpace_XAMPP/
├── index.php                 # Single entry point & page router
├── .htaccess                 # Apache folder and sensitive file protection
├── app/
│   ├── config.php            # DB / app settings (edit this for XAMPP)
│   ├── bootstrap.php         # Sessions and security headers
│   ├── security.php          # PDO, CSRF, roles, audit, time validation
│   ├── helpers.php           # HTML escaping, URL, query, icon helpers
│   ├── data.php              # Reserved for extension-specific data helpers
│   ├── actions.php           # Registration/login, CRUD, review, profile handlers
│   ├── layout.php            # Navbar/sidebar/shared glassmorphism components
│   └── pages.php             # All functional pages
├── assets/
│   ├── css/styles.css        # Responsive standalone glassmorphism styling
│   └── js/app.js             # Mobile menu, password visibility, confirmations
├── database/securespace.sql  # Schema, indices, constraints, sample facilities
├── tools/create_admin.php   # CLI-only first administrator setup
├── tests/security_tests.php # DB-independent validation/security smoke checks
└── SECURITY.md              # Security controls and limitations
```

## Verification checklist for your presentation

1. Register a member (name, email, username, password); confirm login succeeds for both username and email.
2. Try a wrong password several times and observe throttling (use sample accounts).
3. Select a facility; create a valid reservation for tomorrow; view pending status.
4. Sign in as administrator; approve it. Sign back in as member and check notifications.
5. Submit overlapping requests and try to approve both; only the first can be approved.
6. Attempt to access another member's reservation through a manually changed `id` URL; it must be denied.
7. Try an invalid CSRF token on a POST; it must be rejected.
8. Change an account role from member to approver and verify old sessions require sign-in again.
9. Edit a facility, change its capacity/status, and verify existing approved reservations remain protected.
10. Generate a CSV report; review audit log and change your password.

To run DB-independent tests from Command Prompt:

```cmd
C:\xampp\php\php.exe C:\xampp\htdocs\SecureSpace_XAMPP\tests\security_tests.php
```

This package contains no external libraries, CDN dependencies or paid APIs. Educational use only; sample buildings are fictional examples and can be edited.
