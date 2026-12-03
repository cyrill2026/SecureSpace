# SecureSpace IT 107 implementation status

This package is **source-complete for the major workflows**, NOT certified defense-ready.

Implemented in source: multi-field registration; privacy consent; hashed security answers; registration/login/reset OTP; email SMTP delivery; image CAPTCHA; seeded lockout; IP blocking; alert emails; password history; AES-256-GCM mobile encryption; security event logs; admin dashboard with summary, chart, top IPs, flags, event filters; four-pattern CLI monitor. Existing reservation features retained.

**Testing not possible here:** MySQL-backed integration test, Gmail SMTP delivery, browser CAPTCHA visuals, and Windows/XAMPP environment. Set config outside webroot, import schema, run Composer and PHP GD, and run the handout's entire page-26 checklist. This build must be validated against your approved proposal.

**Known remaining handout deviations:** ID Number is a UNIQUE alternate key rather than the physical database PRIMARY KEY because original reservations reference the numeric users.id; OTP resend lacks a visible live countdown; lockout page lacks a live countdown/disabled registration link; some registration server-side errors still display as top-level messages rather than below each field; name-extension special choices and header links need instructor-specific review; existing Git history and 4-week process cannot be manufactured. Do not claim full compliance until corrected and tested.

**Important:** No secrets are bundled. Never place live SMTP/database credentials under htdocs or commit them to Git. See FINAL_DEMO_SETUP.md.
