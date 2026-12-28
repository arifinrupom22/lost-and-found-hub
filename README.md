<div align="center">
  <img src="assets/img/logo.png" alt="Lost & Found Hub logo" width="150" />
  <h1>Lost &amp; Found Hub</h1>

  <p><strong>Lost something on campus? Report it. Find it. Bring it back.</strong></p>

  <p>
    <a href="DEPLOY.md"><img src="https://img.shields.io/badge/deploy-ready-brightgreen" alt="Deploy ready" /></a>
    <a href="#tech-stack"><img src="https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&amp;logoColor=white" alt="PHP 8.3" /></a>
    <a href="#database-schema"><img src="https://img.shields.io/badge/database-MySQL%208-4479A1?logo=mysql&amp;logoColor=white" alt="MySQL 8" /></a>
    <a href="#authentication"><img src="https://img.shields.io/badge/auth-Clerk-6C47FF" alt="Clerk auth" /></a>
    <a href="Dockerfile"><img src="https://img.shields.io/badge/docker-ready-2496ED?logo=docker&amp;logoColor=white" alt="Docker ready" /></a>
    <a href="#features"><img src="https://img.shields.io/badge/responsive-yes-0f9d8a" alt="Responsive yes" /></a>
    <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-blue" alt="License MIT" /></a>
  </p>

  <p>NITER Campus Community Project &middot; Team: <strong>Arifin Rupom</strong> &middot; <strong>Biprojit Saha</strong> &middot; <strong>Protiva Datta</strong></p>
</div>

<hr />

## Live demo

| What | URL |
|---|---|
| Web app | *Not deployed yet — publish it with [DEPLOY.md](DEPLOY.md), then put your live URL here* |
| Local app (XAMPP) | `http://localhost/lost-found-hub/` |
| Store health check | `/inspect.php` — shows store mode (MySQL or JSON) and live totals |
| Deploy guide | [DEPLOY.md](DEPLOY.md) — Railway and Render, step by step |

> A hosted demo link will be added after the first cloud deploy.

## Overview

**Lost &amp; Found Hub** is a community web app for the NITER campus. Students can report lost or found belongings, browse the live board, and submit an ownership claim for a found item. Campus admins review every claim, and the community gets its things back safely.

The project is built with plain **PHP + MySQL** and uses **Clerk** for student authentication. It includes a complete **Lost & Found Hub** identity — logo, dark campus-map hero art, animated popup carousel, responsive layout, and a separate admin review panel.

## Authentication

- **Students use Clerk** to sign up and log in. The Clerk **username is the student's Student ID** (for example `CS2405006`), and Clerk's **Username** label is shown as **Student ID** in the app's sign-in, sign-up, and settings screens.
- **Settings page** (`settings.php`) embeds Clerk's `<UserProfile />` so a student can change their full name, Student ID (username), email address, and password after login. Changes are synced into the local `users` table automatically.
- **Campus admins** keep their local password login at `login.php?admin=1`; admin accounts are stored in the `admins` table.
- Clerk profile fields are synced into `users` via `clerk_user_id`. Existing seeded student accounts are linked by campus email, so their earlier reports and claims stay with them.

**Clerk dashboard settings:** enable **Username** and mark it required; usernames do not allow spaces by default, so use `CS2405006` (not `CS 2405006`). Enable **First and last name** if you want students to enter their full name during sign-up. If Student IDs must never change, turn on **Restrict changes** for usernames in the Clerk dashboard.

## Features

### For students
- **Sign up and log in securely with Clerk** — the username is the Student ID.
- **Edit personal info from Settings** — name, Student ID, email address, and password.
- **Report a lost or found item** with title, category, location, date, and an optional photo (JPG, PNG, WEBP, GIF up to 4 MB).
- **Browse and search** all listings, with filters for category and item status.
- **View full item details** — photo, place, time, and reporter-safe contact flow.
- **Claim a found item** by describing the item and where it was last seen. Claims are accepted only on found-item listings.
- **Mark your own listing as reunited** once the item is back.
- **My Items** page shows your reports and their current status.

### For admins
- Separate **admin login** (admins cannot post items or claims from a student account).
- **Admin panel** lists every claim as **Pending**, **Approved**, or **Rejected**.
- **One-click approve or reject** with admin ID and decision stored in MySQL.
- Filter claims by review status.

### Design and experience
- Custom **dark navy + teal + coral** theme built over a multi-layer CSS system.
- **Neon campus-map hero** with glowing routes, pins, and dark glass cards.
- **"Just reported lost" popup carousel** with slides, dots, and keyboard/close controls.
- Motion and reveal animations through `assets/css/motion.css`, with a fixed dark gradient header on scroll.
- Fully **responsive** layout for desktop, tablet, and mobile.
- Uploaded **logo** used in the header, footer, and favicon.

### Security
- **Prepared statements (PDO)** for every database query.
- **`password_hash` / `password_verify`** for student and admin passwords (no plain-text passwords).
- **CSRF tokens** on report, claim, reunite, and admin decision forms.
- **Output escaping** with the `e()` helper.
- **MIME-type validation and random file names** for uploaded photos.
- Private folders (`/database`, `/data`, `/app`, `/docker`) and SQL files are blocked by Apache config in Docker.

## How it works

| Step | What happens |
|---|---|
| **01 · Report** | A student tells the community about something lost or found. |
| **02 · Discover** | Others browse the board and spot a possible match. |
| **03 · Verify** | A student submits an ownership claim on a found item; an admin reviews it. |
| **04 · Reunite** | Once verified, the item goes back to its owner and the listing is marked reunited. |

## Tech stack

| Layer | Tools |
|---|---|
| Language | PHP 8.3 (procedural pages + small OOP store layer) |
| Database | MySQL 8 / MariaDB (InnoDB, foreign keys, CHECK constraint) |
| Data access | PDO with prepared statements; JSON fallback for local development only |
| Authentication | Clerk (student sign-in/sign-up/profile UI + Clerk PHP Backend SDK) |
| Frontend | HTML5, custom CSS layers (`style.css`, `readability.css`, `pages.css`, `motion.css`, `theme.css`, `clerk.css`), vanilla JavaScript — no framework |
| Server | Apache (XAMPP locally, `php:8.3-apache` in Docker) |
| Container | `Dockerfile` + `docker/entrypoint.sh` (works with platform `PORT`) |
| Integrations | None required — no external API keys |

## Database schema

The MySQL database follows the project ER diagram with **9 tables**:

| Table | Purpose |
|---|---|
| `users` | Student accounts (`user_id`, `full_name`, `email`, `student_id`, `password_hash`, `clerk_user_id`) |
| `admins` | Campus admin accounts (`admin_id`, `full_name`, `email`, `password_hash`) |
| `notifications` | Per-user messages table from the ER design |
| `categories` | Item categories (8 seeded values) |
| `locations` | Campus locations (6 seeded values) |
| `lost_items` | Lost item reports linked to a user, category, and location |
| `found_items` | Found item reports linked to a user, category, and location |
| `item_images` | Uploaded photo paths; a `CHECK` constraint allows **exactly one** parent (`lost_id` or `found_id`) |
| `claims` | Ownership claims on `found_items` only, with proof text, review status, and admin link |

- `password_hash` is added to `users` and `admins` so the app can log users in securely; everything else follows the ER diagram.
- Claims are linked to found items only, and reference both the claimant (`user_id`) and the reviewing admin (`admin_id`).
- Schema file: [`database/lost_and_found_db.sql`](database/lost_and_found_db.sql) · Demo seed: [`database/seed_data.sql`](database/seed_data.sql)

## Demo accounts

Demo data comes from `database/seed_data.sql`.

| Role | Name | Email | Password |
|---|---|---|---|
| Student | Arifin Rupom | `arifin.cs2405006@niter.edu.bd` | Clerk sign-in (Student ID `CS2405006`) |
| Student | Biprojit Saha | `biprojit.cs2405007@niter.edu.bd` | Clerk sign-in (Student ID `CS2405007`) |
| Student | Protiva Datta | `protiva.cs2405025@niter.edu.bd` | Clerk sign-in (Student ID `CS2405025`) |
| Admin | Campus Admin Officer | `admin.lostfound@niter.edu.bd` | `admin123` |
| Admin | Lab Instructor CSE | `instructor.cse@niter.edu.bd` | `admin123` |

> Students sign in through **Clerk** using their campus email and Student ID as the username. Seeded demo students are linked by email, so use the same email when signing up in Clerk. Local student passwords (`student123`) work only while Clerk keys are not configured. Admin login: open `login.php?admin=1`. Change demo admin passwords before real use.

## Getting started (local — XAMPP)

**Requirements:** PHP 8.2+ with `pdo_mysql`, `curl`, `openssl`, `mbstring`, and `fileinfo`; MySQL 8 or MariaDB; Apache (XAMPP is enough); Composer dependencies.

1. Clone or copy this folder into `XAMPP/htdocs/` as `lost-found-hub`, then install PHP dependencies.

   ```bash
   git clone https://github.com/YOUR-USERNAME/lost-found-hub.git
   cd lost-found-hub
   composer install
   ```

2. Start **Apache** and **MySQL** from the XAMPP Control Panel.

3. Create your local environment file and add Clerk keys.

   ```bash
   cp .env.example .env
   ```

   Open `.env` and paste `CLERK_PUBLISHABLE_KEY` and `CLERK_SECRET_KEY` from the Clerk Dashboard (**API Keys**). Never commit `.env`.

4. Create the database and import the schema, then the demo data.

   **phpMyAdmin:** create database `lost_and_found_db` (collation `utf8mb4_unicode_ci`), open **Import**, and run `database/lost_and_found_db.sql`, then `database/seed_data.sql`.

   **Command line:**

   ```bash
   mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS lost_and_found_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root -p lost_and_found_db < database/lost_and_found_db.sql
   mysql -u root -p lost_and_found_db < database/seed_data.sql
   ```

5. Check database settings in `app/config.php`. Defaults match XAMPP (`127.0.0.1`, port `3306`, database `lost_and_found_db`, user `root`). Update `DB_PASS` to your local MySQL password in `.env` or `app/config.php`.

6. Open **`http://localhost/lost-found-hub/`** in your browser.

7. Confirm the store is connected: open **`http://localhost/lost-found-hub/inspect.php`**. You should see `STORE MODE: mysql`, `CLERK AUTH: enabled`, and `TOTAL ITEMS: 6`. If Clerk keys are missing, student login falls back to the old local form and `CLERK AUTH: disabled` shows.

If the app cannot reach MySQL, it temporarily falls back to local JSON storage (`STORE MODE: json`). Always check `inspect.php` after setup or deploy.

## Docker and cloud deploy

A production-ready `Dockerfile` is included. It runs PHP 8.3 + Apache, installs `pdo_mysql`, reads the platform `PORT`, and blocks private folders.

**Deploy in 3 steps (Railway — recommended):**

1. Push this project to a GitHub repository.
2. On [Railway](https://railway.com), create a project from the repo, add **MySQL**, and set these web-service variables:

   ```env
   DB_HOST=${{MySQL.MYSQLHOST}}
   DB_PORT=${{MySQL.MYSQLPORT}}
   DB_NAME=${{MySQL.MYSQLDATABASE}}
   DB_USER=${{MySQL.MYSQLUSER}}
   DB_PASS=${{MySQL.MYSQLPASSWORD}}
   CLERK_PUBLISHABLE_KEY=pk_test_your_key
   CLERK_SECRET_KEY=sk_test_your_key
   ```

   Optionally set `CLERK_AUTHORIZED_PARTIES=https://your-domain.up.railway.app` if Clerk reports an origin (`azp`) mismatch. On Render, add the same Clerk variables to the web service Environment Variables.

3. Generate a public domain, then import `database/lost_and_found_db.sql` and `database/seed_data.sql` into MySQL. Add a volume at `/var/www/html/assets/uploads` so uploaded photos persist.

Render also works with the same Dockerfile and external MySQL. Full commands, Render steps, volume setup, verification checklist, and troubleshooting are in **[DEPLOY.md](DEPLOY.md)**.

## Project structure

```text
lost-found-hub/
├── index.php              # Landing page: popup carousel, campus-map hero, live stats, categories
├── browse.php             # Search + category/status filters
├── item.php               # Item details, claim form, reunite action
├── report.php             # Report lost/found item with optional photo
├── my-items.php           # Student's own listings
├── admin.php              # Admin claim review panel
├── login.php              # Clerk student login/signup + local admin login (?admin=1)
├── logout.php             # Clears PHP session and Clerk session
├── signup.php             # Redirects to signup mode
├── settings.php           # Clerk UserProfile: edit name, Student ID, email, password
├── inspect.php            # Store mode, Clerk auth status, and totals diagnostic
├── app/
│   ├── config.php         # App settings, .env loader and DB/Clerk defaults
│   └── lib/               # Store, helpers, auth, layout, seed, clerk.php
├── api/                   # JSON endpoints (auth, report, claim, clerk-session)
├── assets/
│   ├── css/               # theme.css (main theme), style.css, motion.css, clerk.css, etc.
│   ├── js/                # Popup carousel, interactions, toast, clerk-auth.js
│   ├── img/logo.png       # Project logo
│   └── uploads/           # Uploaded item photos (writable)
├── database/
│   ├── lost_and_found_db.sql   # ER schema (9 tables)
│   ├── seed_data.sql           # Demo data
│   └── backup_before_er_migration.sql
├── docker/                # Apache config, PHP ini, entrypoint
├── composer.json / .lock  # Clerk PHP Backend SDK dependency
├── .env.example           # Copy to .env and add Clerk keys
├── Dockerfile
├── DEPLOY.md              # Railway + Render deployment guide
├── LICENSE
└── README.md
```

## Verification

Before shipping, check these flows on your deployment:

- [ ] Home page loads with hero map, popup carousel, stats, and recent listings.
- [ ] `/inspect.php` shows `STORE MODE: mysql` and `CLERK AUTH: enabled`.
- [ ] Student Clerk sign-up/sign-in works; the username field is labelled **Student ID**.
- [ ] After login, **Settings** lets the student change name, Student ID, email, and password; local DB row updates.
- [ ] Admin login works at `login.php?admin=1`.
- [ ] Report a lost item with a photo → listing, image row, and file are saved.
- [ ] Report a found item → another student submits a claim → admin approves it.
- [ ] Browse search, category filter, and **My Items** show the correct data.
- [ ] Admin panel shows the claim as **Approved** after review.
- [ ] Uploaded photo URL returns `200`.

## License

This project is licensed under the **MIT License** — see [LICENSE](LICENSE).

<div align="center">
  <sub>Built for the NITER campus community.</sub>
</div>
