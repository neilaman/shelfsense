# ShelfSense: Library Book Damage & Request System (plain layout)

## Setup (needs PHP 7.4 or higher, PHP 8 recommended, and MySQL/MariaDB)
1. Copy this folder to `htdocs/shelfsense`.
2. Import `database/schema.sql` (on shared hosting use `database/schema-hosting.sql` into your existing database instead) (phpMyAdmin > Import, or `mysql -u root -p < database/schema.sql`). It creates `shelfsense_db`, all tables, and seed data.
3. Copy `config.sample.php` to `config.php` and fill in your DB host, name, user, password, and `BASE_URL` (must match the folder name). `config.php` is git-ignored; never commit it.
4. Open `http://localhost/shelfsense/`. Make sure `uploads/` is writable.

## Demo accounts (password for all: ShelfSense123!)
- admin@shelfsense.local (admin)
- librarian@shelfsense.local (librarian)
- student@shelfsense.local (member)
Change these before any real use.

## Structure
- Public: index, catalog, book, about, faq, contact, track, policy, login, register, forgot/reset password
- Signed in: dashboard, report-new, request-new, tickets (list), ticket (detail), notifications, profile
- staff/: books, book-edit, manage (categories, departments, damage types, shelves, FAQs, announcements), messages; admin only: users, settings, logs
- includes/: bootstrap (DB, helpers, auth), header, footer
- assets/css/style.css is empty on purpose. Put the logo at assets/img/logo.png.

## Table names
Every table starts with `SS_` (for example `SS_users`, `SS_damage_reports`) so it will not collide with other tables in the same database. Keep the exact capitalization: MySQL on Linux is case-sensitive.

## Fees, charges and discussion (added)
- Fee format: base fee (by damage type) x severity multiplier x repeat-offense factor. Lost/unrecoverable = book replacement cost + processing fee.
- Public page: fees.php. Staff edit the schedule at staff/penalties.php (admins edit, librarians view). Staff apply or waive charges on each damage ticket; students see theirs under My Charges.
- Every ticket has a discussion thread between the student(s) and librarians/admins, with notifications both ways and staff-only internal notes.
- Existing database: run database/migration-fees-threads.sql once. Fresh install: schema-hosting.sql already includes it.

## Notices, dashboard, popup (added)
- Entry skeleton: shown once per browser session for a random 1 to 5 seconds (inline script in includes/header.php). Add ?skeleton to any address to see it again.
- Red badges: bell (unread), My Charges (unpaid), and for staff Damage Reports / Book Requests (unassigned), Messages (new), Charges (pending, gold).
- Dashboard is built from cards (stat cards, status bars, recent lists, charges).
- Notification popup: click the bell. Data comes from notifications-api.php, behavior from assets/js/app.js. notifications.php remains as the full list.

## Version 3 (professor feedback)
- Login only: everything except login, registration, password reset, and the policies redirects to the login page. Photos are served through file.php with a ticket access check.
- Roles: student, faculty, librarian, admin. Faculty can also file "course material" requests with a course/subject.
- Damage report: account ID (automatic), book chosen by title, date borrowed. The librarian confirms the exact copy (accession no.), rates the severity, and computes the fee. The charge appears to the student only after the librarian releases it.
- Book request: estimated price instead of copies needed.
- Existing database: run database/migration-v3-roles-review.sql once (after migration-fees-threads.sql). Fresh install: schema-hosting.sql.

## Version 3.1
- Front page: a long announcement scrolls inside its own card.
- Librarian review: custom amounts are gone. The fee always comes from the type of damage (shown beside each type) and the severity, with a live "Total to be charged" (assets/js/fee-preview.js, staff/fee-preview.php).
- Staff Charges page rebuilt: totals cards, status tabs with counts, search, and a cleaner ledger.

## Version 3.2
- Navbar redesign merged from a teammate: Services dropdown (Report Damage, Request a Book, Track Ticket) and an account menu (Dashboard, My Tickets, My Charges, Notifications, Profile, Log out).
- The account icon shows a red number (unread notifications + unpaid charges) so nothing is hidden inside the menu. The notification popup opens under the icon.
