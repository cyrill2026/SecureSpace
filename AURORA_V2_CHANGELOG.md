# SecureSpace — Aurora Motion + Easier Registration (v2)

This builds on the previous Premium UI Upgrade. It is the new/current version.

## Animated Login and Register screens
- Auth-only full-screen kinetic background with moving aurora gradients, constellation particles and connecting lines, orbital rings, light streaks, perspective grid and subtle HUD details.
- Stronger login shield rings, moving headline gradient, animated button sheen, glowing input focus and glass card treatment.
- Registration panels get staggered entrances, flowing accent highlights, soft scanning effects and gentle pointer-responsive 3D tilt on desktops.
- Canvas animation is capped to a moderate frame rate; animation stops on hidden tabs and honors `prefers-reduced-motion`. No external image/font CDN, analytics, WebGL or new package dependencies.
- Responsive layouts remain compact on desktops and stack naturally on phones.

## Registration rules intentionally made more forgiving
- Names accept normal case (including lowercase), Unicode letters, apostrophes, hyphens, spaces and initials. First/middle/family names stay within the existing database limit.
- Street, barangay, city, province and country fields accept real-world multiword text, digits, punctuation and common location formats such as `Purok 5, Mabini St.` and `Brgy. 17-A`.
- ZIP/postal code is optional; entered codes may contain letters, digits, spaces or hyphens.
- Philippine mobile numbers accept `09171234567`, `0917 123 4567`, `+63 917 123 4567`, `639171234567`, `917-123-4567` and similar punctuation. The stored encrypted value is normalized to an 11-digit `09...` number.
- Eight-digit ID numbers can be typed with or without a hyphen/spaces; the stored value is normalized to `xxxx-xxxx`.
- Usernames allow 3–32 characters, starting with a letter; dots, hyphens and underscores are permitted, consistently across server validation, browser checks and username availability lookup.
- Facility-use purpose is 3–150 characters, rather than a strict 10-character minimum.
- Recovery question answers allow punctuation, numbers, repeated spaces and capitalizations; matching uses the same whitespace normalization during account recovery. Answers are still hashed.
- Existing password complexity, confirmation, minimum age (18), CAPTCHA, CSRF, privacy consent, email OTP and uniqueness requirements are **still enforced**.

## Fewer re-entry loops
- Invalid submissions return a helpful error tied to the affected field and restore non-secret form details (address, email, username, selections, etc.).
- Passwords, CAPTCHA codes and security question answers are **not** saved in session for safety; those sensitive entries must be re-entered after a server-side error.
- Client-side validation and specific prompts catch common mistakes before POST, without replacing server validation.
- The CAPTCHA refresh link requests a new image without reloading or clearing the registration form when JavaScript is available (and retains its original fallback link).
- Username availability checks are debounced instead of firing on every keystroke.
- Duplicate-account feedback points to the affected ID, email or username where possible.

## Code touched
- `app/final_auth.php`: registration normalization/validation and common CAPTCHA refresh markup; recovery-answer normalization and username availability rules.
- `app/actions.php`: safe form details preservation after validation errors.
- `app/pages.php`: accessible register error message, restored field values and forgiving browser input attributes; login authentication untouched.
- `app/layout.php`: loads kinetic CSS and JS only for Login and Register.
- `assets/css/kinetic.css` and `assets/js/kinetic.js`: new animated backgrounds, responsive effects and client feedback.
- `assets/js/it107.js`: debounced username availability checks.
- `tests/registration_friendly_tests.php`: new CLI checks for mobile number, names, answer normalization and field errors.

## Testing and deployment
- All existing CLI security checks: **27/27 pass**.
- New registration helper checks: **20/20 pass**.
- PHP lint passes for all project PHP files and both updated browser scripts parse successfully.
- Browser-based static visual tests at 1440×900 and 390×844: no JavaScript page errors or horizontal overflow; normal location formats have no inline errors.
- Browser form flow: valid registration details pass client checks; an invalid phone number prevents submitting and shows a specific error.
- CLI test of the error page confirms it repopulates normal details and retains consent without exposing passwords and recovery answers.

**Integration limitation:** A configured MySQL database, PHP GD for CAPTCHA, and real SMTP delivery were not available to complete a real account signup and delivered OTP end to end. Confirm these in your XAMPP environment before production use. Your existing private `SECURESPACE_CONFIG` file is not included or changed; configure it exactly as before. In typical XAMPP, make sure the PHP GD extension is enabled.

Run CLI checks after configuring `SECURESPACE_CONFIG`:

```bash
php tests/security_tests.php
php tests/registration_friendly_tests.php
```
