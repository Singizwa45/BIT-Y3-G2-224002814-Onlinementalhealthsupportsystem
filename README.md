# MindWell — Online Mental Health Support System

MindWell is a responsive, vanilla PHP/JavaScript/MySQL learning project for clients booking therapy sessions and counsellors managing session status and private notes.

## What is included

- Landing page with the MindWell name, mission, responsive illustration, and client-focused signup.
- PHP sessions, role-aware dashboards, registration/login with `password_hash()` and `password_verify()`.
- Four primary tables: `users`, `counsellors`, `clients`, and `sessions`. Admins manage the records; counsellors see bookings assigned to them; clients request and track their own sessions.
- Admins and assigned counsellors can confirm or deny booking requests. A denial requires a reason, which is shown to the client; counsellor notes remain private.
- PDO prepared statements, server-side validation, CSRF tokens, escaped HTML output, and a small authenticated JSON counsellor search.
- No PHP framework, JS framework, or CSS framework.

## Folder layout

```text
public/
  index.php      Main web entry point
  api.php        JSON API entry point
database/
  schema.sql     Database and table definitions
  seed.sql       Demo accounts and sample records
app/
  controllers/
  views/
  config/
assets/
  css/
  js/
```

Use `public/index.php` and `public/api.php` as the web entry points. The application code and assets stay outside `public/` and are loaded by those entry points.

## Requirements

- XAMPP with Apache, MySQL, PHP 8.1+ and the PDO MySQL extension enabled.
- A modern browser.

## Setup (Windows / XAMPP)

1. Copy this project folder to `C:\xampp\htdocs\mindwell` (or keep its current folder under `htdocs`).
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, select **Import**, and import `database/schema.sql`.
4. Import `database/seed.sql` in phpMyAdmin to add sample counsellors, clients, sessions, and demo logins.
5. If your local MySQL settings differ from XAMPP defaults, set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` for Apache/PHP, or update `app/config/database.php`.
6. Visit `http://localhost/mindwell/public/`. Replace `mindwell` with the folder name under `htdocs`.

If you already have a MindWell database, apply `database/migrations/2026_11_24_session_decisions.sql` once before using the updated session pages. It adds the denial status and reason column. Apply `database/migrations/2026_11_28_demo_password.sql` once to update the existing sample accounts' passwords.

You can import the database from **Command Prompt** instead of phpMyAdmin:

```bat
cd /d "C:\Users\user\Desktop\XAMP\htdocs\mental health support system10"
"C:\Users\user\Desktop\XAMP\mysql\bin\mysql.exe" -u root < database\schema.sql
"C:\Users\user\Desktop\XAMP\mysql\bin\mysql.exe" -u root < database\seed.sql
```

Adjust the folder paths if XAMPP is installed elsewhere. If the project folder is renamed to `mindwell`, use `http://localhost/mindwell/public/`.

Default local database values are host `127.0.0.1`, port `3306`, database `mindwell`, user `root`, and an empty password. The starter schema creates and selects the database itself.

## Demo logins

The seed file uses the same local-only sample password for all demo accounts:

| Role | Email |
|---|---|
| Administrator | `admin@mindwell.local` |
| Counsellor — Eminent Sindikubwabo | `alex@mindwell.local` |
| Counsellor — Nabintu fortune | `jamie@mindwell.local` |
| Counsellor — Agatesi Aimeline | `taylor@mindwell.local` |
| Client | `sam@mindwell.local` |

The sample password for these accounts is `@na12di34ne`. Each counsellor account is linked to that counsellor's profile, so the **Bookings** page only shows their assigned sessions. Change demo passwords and credentials before deployment; these accounts are for local classroom use only.

## Pages and actions

- `index.php?page=home` — public landing page and mission.
- `index.php?page=register` and `index.php?page=login` — client signup and login.
- `index.php?page=dashboard` — role-aware dashboard.
- Staff dashboards link directly to **Bookings**; assigned counsellors see their own booking requests, and admins see all requests.
- `index.php?page=users`, `counsellors`, `clients`, `sessions` — record lists, forms, and admin CRUD.
- `api.php?action=counsellor-search&q=...` — authenticated JSON search, used on the counsellor page by staff.

## Security and privacy notes

- All write forms use a session-bound CSRF token; all application-generated HTML text is escaped.
- Input is validated server-side; DB operations use PDO prepared statements; account passwords are hashed.
- Session notes are not returned to clients. Clients only see their own bookings; counsellors only see their assigned sessions.
- Use HTTPS, strong unique passwords, secure DB credentials, backups, and appropriate privacy/retention policies before a real deployment. This educational sample is not a substitute for clinical or legal security review.

## Test evidence and demo

All PHP files pass `php -l`. The schema and seed were imported into local XAMPP, and browser checks covered role dashboards, counsellor booking review, confirmation/denial with a required reason, client visibility of the denial reason, private-note visibility, JSON search, and admin user/booking access. Follow [test-plan.md](test-plan.md) for manual happy/failure-path checks and capture screenshots for your submission. A short walkthrough script is in [demo-guide.md](demo-guide.md).

## Class submission

Create/push this folder as `BIT-Y3-G1-224002814-MentalHealthSupport`, add `bemmy2005` as a GitHub collaborator, then submit the repository URL and a short project summary on the LMS.

## Day 1–10 skills used

Semantic HTML5, responsive CSS3, JavaScript DOM/events and Fetch, client/server validation, PHP includes and sessions, PDO prepared statements, MySQL keys/relationships and normalized tables, JSON API, password hashing, CSRF tokens, and output escaping.
