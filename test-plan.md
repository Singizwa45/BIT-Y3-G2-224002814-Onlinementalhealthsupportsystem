# MindWell Test Plan

Run these checks locally after importing `database/schema.sql` and `database/seed.sql` and starting Apache/MySQL. For an existing database, run `database/migrations/2026_11_24_session_decisions.sql` once first.

| # | Test | Steps | Expected result |
|---|---|---|---|
| 1 | Landing and responsive layout | Open the home page at desktop width, then a narrow mobile viewport. | Brand, mission, navigation, and calls to action render; menu and sections adapt to the viewport. |
| 2 | Client registration | Register with a new name, username, email, phone, and 10+ character password. | A client account and linked client profile are created; user is signed in; both rows appear in the database. |
| 3 | Registration validation | Submit a missing name, malformed email, short username, or password under 10 characters. | Registration is rejected with a helpful message; no account/profile is created. |
| 4 | Duplicate registration | Register again using an existing email or username. | Duplicate account is rejected; no partial client row is left behind. |
| 5 | Successful login/logout | Sign in with a seeded account, then sign out. | Correct role dashboard appears; logout clears the signed-in state and returns to Home. |
| 6 | Failed login | Try an unknown email or incorrect password. | Generic sign-in error appears; no session is created. |
| 7 | Admin record CRUD | As admin, add, view, edit, and delete a counsellor; repeat with a client and user. | Each change persists; the signed-in admin cannot delete their own account. |
| 8 | Admin session decisions | As admin, open a requested booking and confirm it; then deny another with a reason. | Confirmed/denied status persists; denied bookings require a reason and the client can see it. |
| 9 | Client booking and privacy | Sign in as `sam@mindwell.local`; request a video session and check its status/reason after staff review. | Booking is created as requested for the signed-in client; client cannot set notes or choose a different client; any denial reason is visible. |
| 10 | Counsellor booking dashboard | Sign in as each seeded counsellor and open **Bookings** from the navigation or dashboard. | Each counsellor sees only bookings assigned to their profile and can confirm or deny with a reason. |
| 11 | Role restrictions | As client, try `index.php?page=users`; as counsellor, try posting a session deletion. | Access is denied; no restricted record changes. |
| 12 | CSRF protection | Remove or alter the hidden CSRF token from a write form and submit it. | Request is rejected with HTTP 403; no record is changed. |
| 13 | JSON counsellor search and escaping | As admin, search for `Anxiety`; also try a search containing quote/markup characters. | `api.php` returns JSON results without executing markup; client-side results are inserted as text, not HTML. |

Capture screenshots of the dashboard and one successful and one rejected operation, and note the browser URL and result for submission evidence.
