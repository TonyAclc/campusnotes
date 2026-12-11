# CampusNotes

CampusNotes is a Laravel 13 + Blade application where students share, find and discuss lecture notes, reviewers and study guides, organised by subject and course. Administrators review reports, moderate notes and comments, manage the course catalogue and control account access.

## Features

- **Accounts** — registration (with program and year level), login, logout, "remember me", password reset by email, profile and password changes. Suspended accounts are signed out immediately and cannot log in.
- **Notes** — upload (title, description, kind, course, file), browse with search by title or course code, subject filter, sorting (newest, oldest, most saved, highest rated) and pagination that keeps every filter.
- **Detail page** — uploader information, inline preview for PDF, PNG/JPG and TXT, download, save for later, 1–5 star rating, comments and a report form.
- **My Uploads** — edit details, replace the file, or delete; ownership enforced by `ResourcePolicy`.
- **Saved Notes** — bookmarks, one per student per note.
- **Settings** — profile, theme (dark/light, saved on the account), preferred subjects (quick filters on Browse) and default sort.
- **Administration** (`/admin`) — overview, reports (resolve/dismiss, optionally hiding the note), all notes with status changes and deletion, comment hiding/deletion, subjects and courses, users (suspend/reactivate, grant/revoke admin).

### Moderation statuses

| Status | Browse & search | Detail / preview / download | Uploader |
| --- | --- | --- | --- |
| `published` | Listed | Any signed-in user | Can edit, replace, delete |
| `under_review` | Hidden | Uploader and administrators only | Can still edit and delete |
| `removed` | Hidden | Uploader and administrators only | Can delete, cannot edit |

Hidden notes also disappear from other students' Saved Notes, and cannot be saved, rated, commented on or reported.

## Requirements

- PHP 8.3+ with `pdo_sqlite` (or `pdo_mysql`), `fileinfo`, `mbstring`, `openssl`
- Composer 2
- Node.js 20+ and npm (only for `npm run build`; the pages themselves use the plain CSS/JS in `public/`)

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

### Database

SQLite is the default. Create the file and run the migrations:

```bash
touch database/database.sqlite
php artisan migrate
```

To use MySQL/MariaDB (e.g. XAMPP) instead, set in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=campusnotes
DB_USERNAME=root
DB_PASSWORD=
```

then create the `campusnotes` database and run `php artisan migrate`.

All migrations are additive: running `php artisan migrate` on an existing installation keeps its accounts, notes and uploaded files (existing accounts become students, existing notes become `published`).

### Seed subjects and courses

```bash
php artisan db:seed
```

This only loads the subjects (from `config/campusnotes.php`) and courses. It is safe to run repeatedly; nothing is duplicated and no accounts are created.

Optional **demonstration data** (never loaded automatically):

```bash
php artisan db:seed --class=DemoDataSeeder
```

It creates two demo students (`maya@demo.campusnotes.test`, `tomas@demo.campusnotes.test`, names start with "Demo") with randomly generated passwords printed once in the console, and three short `.txt` notes titled `[Demo] …`. Delete them from the admin area when you no longer need them.

### Create the first administrator

No administrator credentials exist in the code. Either register normally on the site and then promote that account:

```bash
php artisan campusnotes:admin you@example.edu
```

or run the same command for an email that has no account yet: it asks for a name and a password (hidden input) and creates the administrator. Later administrators can be promoted from **Admin → Users**. To demote: `php artisan campusnotes:admin you@example.edu --revoke` (the last administrator cannot be removed).

### File storage

Uploads are stored privately in `storage/app/private/resources` (the `local` disk) and are only served through the authenticated preview/download routes; `php artisan storage:link` is **not** needed. Make sure `storage/` is writable by the web server.

Allowed types and the size limit live in `config/campusnotes.php` (`pdf, doc, docx, ppt, pptx, txt, png, jpg, jpeg`, 10 MB). PHP must accept files that large — set in `php.ini` (for XAMPP: `C:\xampp\php\php.ini`) and restart Apache:

```ini
upload_max_filesize = 12M
post_max_size = 16M
```

Larger files are rejected with a clear validation message either way.

### Password reset email

With the default `MAIL_MAILER=log`, reset emails (including the link) are written to `storage/logs/laravel.log`. For real delivery configure SMTP in `.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.your-provider.com
MAIL_PORT=587
MAIL_USERNAME=your-username
MAIL_PASSWORD=your-app-password
MAIL_FROM_ADDRESS="no-reply@your-domain"
MAIL_FROM_NAME="CampusNotes"
```

Set `APP_URL` to the address students use, so links in emails point to the right place.

### Run

```bash
php artisan serve
```

Open http://localhost:8000. Under XAMPP you can instead point Apache at the `public/` folder.

### Build and test

```bash
npm install
npm run build
php artisan test
```

## Demonstration guide

Use two browsers (or a normal and a private window) so two people can be signed in at once.

**Student workflow**

1. **Register** Student A at `/register` with a program and year level. You land on Browse Notes, signed in.
2. **Upload**: *Upload* → title, course (e.g. CS 2100), kind, description, a PDF/PNG/TXT → *Upload Note*. The detail page shows the preview.
3. **Register** Student B in the second browser. On **Browse Notes**, search `CS 2100`, pick *Computer Science*, sort by *Highest rated*.
4. Open the note: the **preview** renders, **Download** fetches the original file.
5. **Save for Later** → it appears under *Saved*. **Rate** it (stars → *Save Rating*; change it any time). **Comment**, then edit or delete your own comment. **Report this note** with a reason.
6. As Student B, there is no Edit/Delete on Student A's note; visiting `/notes/{id}/edit` returns 403.
7. As Student A, open **My Uploads**: the note shows its rating, saves and "1 open report". **Edit** it and choose a new file to replace the old one, or **Delete** it.
8. **Settings**: change your profile, choose the Light theme, preferred subjects and default sort → *Save Preferences*; Browse Notes now uses them. Change the password (requires the current one).
9. **Forgot password?** on the login page sends a reset link (check `storage/logs/laravel.log` with the log mailer).

**Administrator workflow**

1. Register an account, then run `php artisan campusnotes:admin that@email` and sign in — you land on **Admin → Overview**.
2. **Reports**: read Student B's report, set the note's status to *Removed* (or *Under review*), add a note for the uploader, *Resolve*. Or *Dismiss* it.
3. The note disappears from Browse for everyone else; Student A still sees it with the administrator's note.
4. **Notes**: change any note's status or delete it. **Comments**: hide, restore or delete. **Subjects & Courses**: add, rename or delete (in-use items are protected). **Users**: suspend/reactivate accounts or grant admin access.
