<h1 align="center">🍽️ Food Paradise</h1>

<p align="center"><b>A modern food-blogging and recipe-sharing platform.</b><br>
Browse tested recipes, watch video tutorials, explore the food gallery and manage everything from a clean admin dashboard.</p>

---

## Project Summary

**Food Paradise** is a complete food-blogging platform: recipes with ingredients and step-by-step instructions, a filterable food gallery, a services page with member booking, a working contact form, user accounts with a "loved recipes" collection, and a full admin dashboard with CRUD for recipes, gallery, services, bookings, messages and users.

The interface is fully responsive (320 px phones through large desktops), uses responsive WebP image derivatives, and ships with hardened sessions, persistent sign-in throttling, a strict script CSP and cache-busted assets — all without a build step.

Built with plain **PHP + MySQL** (no framework) on the front end with hand-crafted modern HTML/CSS/JS — no build step required.

## Tech Stack

| Layer | Technology |
|---|---|
| Frontend | HTML5, CSS3 (custom design system), Vanilla JavaScript |
| Backend | PHP 7.4+ (works on PHP 8.x) |
| Database | MySQL / MariaDB |
| PDF export | TCPDF (bundled) |
| Fonts & icons | Self-hosted Playfair Display, Poppins and Font Awesome 6 (no third-party requests) |

## Features

### Public site
- 🏠 **Homepage** — video hero, most-loved recipes, category browser, about, linked service highlights and a contact form that preserves your input after validation errors
- 📖 **All Recipes** — live search (title / description / ingredients), category filter, sorting (newest, most viewed, most loved, A–Z) and pagination
- 🍳 **Recipe pages** — ingredients list, numbered steps, prep/cook time, servings, difficulty, view counter, video and article links
- ❤️ **Likes** — signed-in users can love recipes and keep them in **My Kitchen** (their dashboard)
- 📸 **Gallery** — database-driven, category-filterable, paginated and keyboard-accessible lightbox
- 🛎️ **Services & booking** — a public **Services** page listing what we offer (description, provider, price, duration, payment method); signed-in members pick a date and time slot to book. Every booking starts as **Pending** and only becomes **Confirmed** once an administrator approves it. Members can change a booking's date/time — which sends it back to Pending for approval again — or cancel it. Guests are sent to sign in first and returned straight to the booking form
- 👤 **Profile dashboard** — members can view their account summary and service bookings (with approval status), update their username/email, change their password, reschedule bookings and cancel pending or confirmed bookings
- 🔐 **Accounts** — sign in / sign up with modern password hashing, CSRF protection, session hardening and a sliding two-hour idle timeout
- 🧾 **PDF receipt** — admins can export the services list to PDF

### Admin dashboard (`admin/`)
- 📊 Statistics overview (recipes, views, likes, members, services, bookings, unread messages)
- 🍽️ **Recipes CRUD** — create, edit, delete, with validated image upload
- 📷 **Gallery CRUD** — upload and manage gallery photos
- 🔔 **Services CRUD** — create and edit services (name, description, provider, price, duration, payment method, icon or photo), show/hide them on the public page, or delete them
- 📅 **Bookings** — approve pending requests, see every booking with customer details (and whether the member rescheduled it), set status to confirmed / completed / cancelled, search and filter by status
- ✉️ **Messages inbox** — read/unread, delete
- 👥 **Users** — promote/demote admins, delete accounts (self-lockout prevented)

### Security
- Prepared statements everywhere (no SQL injection)
- Output escaping on every dynamic value (no XSS)
- CSRF tokens on all forms + same-origin check on the AJAX endpoint
- `password_hash()` / `password_verify()`; **legacy MD5 hashes are auto-upgraded on first sign-in**
- Admin-only areas enforced server-side on every request
- Upload validation: extension + real-MIME whitelist, size cap, image re-encoding through GD, random filenames, script execution blocked in `uploads/`
- Hardened session cookies (HttpOnly, SameSite, strict mode, custom name), session-ID and CSRF-token rotation on login/password change, and idle expiry
- Persistent sign-in throttling stored in `login_attempts` (SHA-256 identity/IP digests, 15-minute window) so clearing cookies does not reset the counter
- Strict CSP (`script-src 'self'`; no inline scripts or style attributes), nosniff, frame protection, referrer policy and COOP headers on every response
- Self-hosted fonts and icons with local license files — no external CDN dependency at runtime
- Contact-form honeypot, per-session submission cooldown and server-side validation with escaped input restoration
- Credentials are read from `FP_DB_*` environment variables or the git-ignored `includes/config.local.php` — never commit real database passwords
- Root `.htaccess` blocks direct web access to `includes/`, `source/`, `tcpdf/`, `tools/`, SQL dumps, docs and logs

### Performance
- Responsive WebP derivatives (`480w` / `960w`) for bundled and uploaded images, served with `srcset` + `sizes` and original fallbacks
- Hero and recipe-detail LCP images are preloaded; above-the-fold recipe cards load eagerly, everything else is lazy-loaded with dimensions set to avoid layout shift
- Hero video only loads on capable desktop connections, respects Save-Data and reduced-motion preferences, and never blocks first paint
- Pagination for recipes, gallery, admin recipes/services/gallery, bookings, messages and users
- `filemtime()`-based cache busting for CSS/JS, plus Apache compression/expiry rules when `mod_deflate` / `mod_expires` are available
- Vanilla JS only (no frontend framework or build tooling) and query indexes for category, likes, booking duplicate checks and inbox ordering
- CSRF token on the AJAX like endpoint plus a same-origin check

## Setup

### Requirements
- PHP 7.4+ with `mysqli`, `fileinfo` and `gd` enabled (all standard in XAMPP/WAMP — if admin image uploads report that GD is missing, uncomment `extension=gd` in `php.ini`)
- MySQL 5.7+ / MariaDB 10.3+
- Apache or any web server (PHP's built-in server also works)

### Fresh install
1. Copy the project into your web root (e.g. `htdocs/food-paradise`).
2. Create the database by importing **`food_paradise.sql`** in phpMyAdmin (or `mysql -u root < food_paradise.sql`).
3. If your DB credentials differ from `root` / empty password, or the site lives in a sub-folder, set environment variables (`FP_DB_HOST`, `FP_DB_USER`, `FP_DB_PASS`, `FP_DB_NAME`, `FP_BASE_URL`) or copy `includes/config.local.example.php` to the git-ignored `includes/config.local.php`:
   ```php
   <?php
   define('DB_USER', 'your_user');
   define('DB_PASS', 'your_password');
   define('BASE_URL', '/food-paradise'); // omit if the site is at the web root
   ```
4. Open **`http://localhost/food-paradise/upgrade.php`** once (or run `php upgrade.php` from the server command line) — this seeds the recipes and gallery and sets up the administrator account (see below). Delete the file afterwards if the site is public.
5. Sign in with the administrator account you were given.

Fresh installs no longer seed demo accounts with known passwords — `upgrade.php` creates a dedicated administrator with a random one-time password.

### Upgrading an existing installation
**Do not** re-import the SQL file. Just replace the code and run `upgrade.php` once (from localhost or the CLI). It:
- adds the new tables without touching your data (`recipes`, `recipe_likes`, `gallery_items`, `contact_messages`, `services`, `service_bookings`),
- adds the `login_attempts` throttle table and composite indexes for bookings and the inbox,
- carries the original services list from the legacy `members` table into `services` (only when `services` is empty — existing services are never overwritten),
- adds `role` / `created_at` columns to `users`,
- sets up an administrator account (see below),
- seeds recipes/gallery only if those tables are empty.

### Admin access
- By default, `upgrade.php` creates a dedicated **`admin`** account with a **random password shown once** on the upgrade page. Write it down and change it after signing in.
- To make an **existing** member an administrator instead, run the upgrade with that account named explicitly: `upgrade.php?promote=their_username` (or `php upgrade.php promote=their_username`). Promotion is never automatic — no account someone else may have logged into before you ran the upgrade (e.g. the public demo logins) can be promoted silently.
- For safety, admin creation/promotion only runs from **localhost or the command line**, and once an admin exists, re-running `upgrade.php` requires being signed in as that admin. After that you can manage roles from **Admin → Users**.

> ⚠️ Change the passwords of any account created before this overhaul — they used weak unsalted MD5 hashing. Signing in once upgrades the stored hash automatically, but the old passwords themselves should still be replaced.

### Troubleshooting: "Database connection failed"
- Locally, make sure MySQL is running in XAMPP/WAMP and that `food_paradise` exists.
- On InfinityFree, copy the exact **MySQL Hostname**, username, password and full database name from the client area into `includes/config.local.php` (or the `FP_DB_*` environment variables). The database host is not your website domain.
- Use the MySQL Hostname exactly as shown in the control panel. InfinityFree database hosts can be internal-only names that do not resolve from a local machine, so test the connection from the hosting environment rather than replacing the hostname with a guessed alias.
- Never upload `Food-Paradise.zip` or any deployment archive into the public web root — it can contain `includes/config.local.php`. The root `.htaccess` blocks archive extensions as a safety net, and `*.zip` is git-ignored.

## Project Structure

```
├── index.php              Homepage (hero, featured recipes, about, services, contact)
├── recipes.php            Browse / search / filter / sort recipes
├── recipe.php             Recipe detail page
├── gallery.php            Filterable gallery + lightbox
├── services.php           Public services list + member booking
├── sign.php               Sign in / create account
├── login.php              Sign-in handler
├── signup.php             Registration handler
├── welcome.php            Member dashboard ("My Kitchen")
├── profile.php            Member profile dashboard (details, password, bookings)
├── contact.php            Contact form handler
├── like.php               AJAX like toggle
├── logout.php             Sign out
├── print_pdf.php          Services PDF receipt (admin only)
├── upgrade.php            One-time DB migration — delete after running
├── food_paradise.sql      Fresh-install schema
├── .htaccess              Production security, compression and cache defaults
├── admin/                 Admin dashboard (recipes, gallery, services, bookings, messages, users)
├── includes/              Config, DB layer, auth/CSRF, helpers, templates, seed data
├── css/                   style.css (public), auth.css, admin.css, nojs.css
├── js/                    main.js (public) and admin.js (dashboard), vanilla JS
├── img/                   Static images and video
├── img/opt/               Generated 480w/960w WebP derivatives
├── assets/                Self-hosted webfonts, Font Awesome and license files
├── tools/                 CLI maintenance scripts (image-variant generator)
├── uploads/               Admin-uploaded images (script execution blocked)
└── tcpdf/                 PDF library
```

## Rebuilding image derivatives

Uploaded images get their `480w` / `960w` WebP variants automatically. If you replace or add bundled images in `img/`, regenerate the static derivatives once:

```bash
php tools/generate-image-variants.php
```

The original JPG/PNG files remain the universal fallback.

## Credits

Originally built by two CSE undergrads who love food; overhauled with a modern UI, database-driven content, and hardened security.

Bundled third-party assets: Playfair Display and Poppins (SIL Open Font License — see `assets/fonts/`) and Font Awesome Free 6.5.1 (see `assets/vendor/fontawesome/LICENSE.txt`).
