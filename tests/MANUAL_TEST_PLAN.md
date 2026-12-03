# SecureSpace — Manual Acceptance & Security Test Plan

Perform these on **your own local XAMPP installation** after importing the SQL schema. Do not mark any test as passed until you have executed it and observed the expected outcome.

| ID | Test case | Expected result |
|---|---|---|
| F01 | Register using full name, valid email, username and strong password | Member account is created; username/email is unique |
| F02 | Login using username; log out; login again using email | Both supported identities authenticate with the correct password |
| F03 | Browse the list and filter by category/search | Only available matching facilities appear |
| F04 | Create a request for a future time within operating hours | Reservation is saved as Pending, displayed in My Reservations |
| F05 | Reviewer approves a pending request | Status changes to Approved; member receives a notification |
| F06 | Reviewer rejects a different request with a reason | Status changes to Rejected; note visible to requester |
| F07 | Member cancels a future approved reservation | Status becomes Cancelled and slot opens to new approvals |
| F08 | Add/edit a facility as administrator | Changes appear correctly on the facility list |
| F09 | Disable a facility with future approved bookings | Operation is blocked until conflicting bookings are resolved |
| F10 | Change member account to approver | Previous session is invalidated; after sign-in approver sees review page |
| F11 | Export reports in CSV format | CSV downloads with rows constrained to selected date range |
| F12 | Edit display name and change account password | Profile updates and old sessions become invalid |
| S01 | Enter `admin' OR '1'='1` as login username with an incorrect password | Login denied; no SQL execution/bypass |
| S02 | Submit `<script>alert(1)</script>` in permitted text fields | String rendered as safe text; no script executes |
| S03 | Omit or falsify POST CSRF token using developer tools | Request rejected with 419; no server change |
| S04 | Change `id` in member's reservation-details URL to another account's record | 403 Access denied |
| S05 | Try `?page=manage_users` while logged in as member | 403 Access denied |
| S06 | Try an approval POST while logged in as member | Approval denied; status unchanged |
| S07 | Attempt more than seven failed sign-ins for the same username in 15 minutes | Throttling message shown; future sign-in temporarily refused |
| S08 | Submit a booking outside hours, in the past or above room capacity | Booking rejected with a validation error |
| S09 | Create overlapping Pending requests and approve both | Only one can become Approved; the second is denied due to conflict |
| S10 | In two staff browsers, attempt to approve overlapping Pending requests concurrently | Only one is Approved after the database locks serialize changes |
| S11 | Enter formula-like data such as `=1+1` in event title and export | CSV marks the value as text rather than interpreting a formula |
| S12 | Visit `/app/config.php`, `/database/securespace.sql` and `/tools/create_admin.php` in browser | Apache denies access (403) |
| S13 | Wait for more than 30 minutes with no activity, then request dashboard | Session expires; sign-in is required |

**Performance/usability tests (optional):** check mobile layout at 390px, validate accessible labels, time to load listings with 100 facilities, and the user flow for a first-time registrant.

**Note:** Security demonstrations must be conducted only on a local/test environment you control, using dummy credentials and records. The bundled automated test suite focuses on date, password, encoding, routing and code-level defensive checks. A live MySQL/XAMPP acceptance run is still required.
