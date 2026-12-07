# Secretary System

> العربية: [README.ar.md](README.ar.md)

A web system for a company's secretariat, built with **Laravel 12 / PHP 8.2**. It runs on **one local server inside the company network**; employees use it from any browser. It needs **no Internet connection** and no external service (no Firebase, no CDN).

## Features

| Area | What it does |
|---|---|
| **Appointments & calendar** | Create/edit appointments, overlap protection per person, reminders, day-grouped "upcoming" list, month/list calendar |
| **Documents** | Upload, edit metadata, categories, version history, access levels (public / restricted / private), view the document in the browser without downloading (Excel sheets, Word files, PDF, images and text — rendered locally with vendored SheetJS/Mammoth, no internet needed), search inside file content |
| **Tasks** | Priorities, assignees, sub-tasks, comments, attachments, recurring tasks, templates, Kanban board |
| **Chat** | Private chat per department: a group + one-to-one chats between colleagues of the same department, unread counters, sound/toast |
| **Shifts** | Work shifts per employee |
| **Reports** | Performance per employee, charts, Excel export, print / save as PDF |
| **Excel** | Export (respects filters) and import (with template, dry-run and per-row errors) for users, appointments, tasks, shifts, departments, categories, templates |
| **Backup** | Manual & daily automatic backup (database + files), download, restore from the command line |
| **WhatsApp share** | Share an appointment / task / document through WhatsApp (a document share includes the file download link and the site address), or open a chat with a colleague |
| **Users & access** | Login with employee number **or** e-mail **or** mobile number; 8 ready roles, granular permissions, per-user extra / revoked permissions; audit log; every user can change his own password |
| **Departments** | Name, sector, building (A/B/C), floor, room. Every department sees only its own data; the list shows the total number of departments |
| **Sectors** | Group departments into sectors; a sector page lists the departments linked to it |
| **Visitors** | Visitor register for interviews and other visits: internal (from inside the company) or external (from outside), host employee, purpose, visit date, check-in/out and status, filterable by visitor type |
| **UI** | Arabic RTL, responsive (phone/tablet/PC), dark mode, accessibility basics |

## Requirements

- PHP **8.2+** with `mbstring, xml, zip, curl, fileinfo, openssl, pdo_mysql` (or `pdo_sqlite`)
- MySQL 8 / MariaDB 10.6+ (SQLite works for small tests)
- Composer (only to install the PHP packages)
- Optional: `pdftotext` (search inside PDFs), `tesseract` + Arabic data (search inside images)

## Quick start (development / first test)

```bash
composer install
cp .env.example .env            # edit DB_* (or use SQLite)
php artisan key:generate
php artisan migrate --seed
php artisan serve               # http://127.0.0.1:8000
```

Sign in with employee number **`10000`** and password **`admin`** — change it immediately.

For the real company server (fixed IP/name, web server, firewall, scheduler, backups) follow **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)**.

## Upgrading an existing installation

1. Take a backup (menu *Backups*, or `php artisan secretary:backup`).
2. Replace the project files with the new version — **keep** `.env`, `storage/`, `vendor/`, and **delete the leftovers listed in [docs/OBSOLETE_FILES.txt](docs/OBSOLETE_FILES.txt)** (attendance/QR, leaves, Firebase, old scripts). Do not just copy the new version over the old one.
3. `composer install --no-dev --optimize-autoloader`
4. `php artisan migrate --force` then `php artisan db:seed --force`
5. `php artisan optimize:clear`

Migrations convert old data: logins become employee numbers (`10000 + user id` for existing users), old role permissions are expanded to the new granular ones, phone numbers are normalised, and the removed modules' tables/columns are dropped.

## Daily operation

- **Scheduler** — one job must run every minute (`php artisan schedule:run`): it sends appointment/task reminders and creates the daily backup. See the deployment guide.
- **Queue worker** — not needed.
- **Health check** — `GET /up`.

## Sign in

One box, any of the three:

| You type | Example |
|---|---|
| Employee number (any positive integer, starts from 1) | `1`, `11584` |
| E-mail | `ali@company.com` |
| Mobile number | `01012345678`, `+201012345678` |

E-mails and mobile numbers are optional and unique. Mobile numbers start with `0` or `+`, employee numbers never start with `0`, so they cannot be confused.

## Roles & permissions

Permissions are `module.action` (for example `tasks.create`). Ready roles: **admin** (everything), **secretary** (department secretary), **manager**, **supervisor**, **hr**, **archivist**, **viewer** (read-only), **employee**. The admin can edit roles or create new ones (*Roles & permissions* → permission matrix).

A user can also get **extra** permissions on top of his role, or have some **revoked**: *Users → edit → special permissions* (needs `users.permissions`). Rules: you cannot grant a permission you do not hold, cannot grant the admin role, and cannot grant a role with system-level permissions (roles/departments/audit log) that you do not hold.

Employees see only their own appointments and tasks; secretaries and managers see their whole department; the admin (no department) sees everything.

## Departments

*Name, sector, building (A/B/C), floor, room.* At most one user with the *manager* role can be assigned to a department. Data of one department is never visible to another. The departments list shows the total number of departments next to the title. Departments can be grouped into **sectors** (*Sectors* menu): a sector page lists the departments linked to it.

## Visitors

The visitor register (*Visitors* menu) records visits and interviews: name, mobile, national ID, company, internal (from inside the company) or external (from outside), host employee, purpose (interview / meeting / business / other), visit date, check-in/out and status. The list can be filtered by visitor type.

## Excel import / export

On lists that support it (users, appointments, tasks, shifts, departments, sectors, visitors, document categories, task templates):

- **Export** — respects the current filters/search.
- **Import** — download the template (it has a help sheet), fill it, upload. Use *check only* first to see the errors. Rows with errors are skipped and listed with their Excel row number. When the module has a key column (employee number, name…) an existing row is **updated** (empty cells keep the old value).

Mobile numbers and long numbers must be formatted as **text** in Excel. Needs only the PHP `zip` extension.

## Backup & restore

- Menu **Backups** (admin) or `php artisan secretary:backup`. A backup is one `.zip`: `database.sql` + uploaded files + `manifest.json`. No `mysqldump` needed.
- Daily at `SECRETARY_BACKUP_TIMES` (default `08:00,16:00` — two runs a day); old backups are deleted after `SECRETARY_BACKUP_DAYS`.
- Change the times in `.env` (`SECRETARY_BACKUP_TIMES=08:00,16:00`, comma-separated 24h times) or the `backup_times` key in `config/secretary.php`; the schedule itself is in `routes/console.php`.
- `SECRETARY_BACKUP_PATH` can point to another disk or a network share.
- Restore (replaces everything): `php artisan secretary:restore backup-20261205-020000.zip`

## Offline assets (no CDN)

Everything the pages need is inside `public/`: Bootstrap 5.3 (RTL build), icons (Material Design Icons as CSS), and the project's own `css/app.css` and `js/*.js` (calendar and charts are written without libraries). Licenses: [public/vendor-licenses/README.txt](public/vendor-licenses/README.txt). The only external links are the WhatsApp share buttons (`wa.me`), which open on the user's device.

## Project structure

```
app/
  Console/Commands/   secretary:reminders, secretary:backup, secretary:restore
  Http/Controllers/   one controller per screen group (ModuleController = generic CRUD)
  Http/Middleware/    ModuleAccess (permission check)
  Jobs/               IndexDocumentVersion (text extraction for search)
  Models/             Eloquent models (+ Scopes/DepartmentScope)
  Services/           Backup, FileStore, ModuleExcel, Notifier, TextExtractor
  Support/            Cell, ModuleConfig, ModuleSchema, Permissions, Phone, Share, Chat, ArDate, Xlsx
  Traits/             Auditable, BelongsToDepartment
config/
  modules.php         the screens (fields, filters, Excel, share…)  ← add a new screen here
  permissions.php     the permission catalog
  secretary.php       project settings (backup, limits…)
database/             migrations + seeder (roles, default department, admin)
deploy/               nginx / apache / windows / linux files for the company server
docs/                 DEPLOYMENT.md (+ .ar.md), PLAN.md
public/css, public/js own styles/scripts;  public/css/vendor, public/js/vendor  third-party files
resources/views/      Blade views (layout, crud, tasks, documents, chat, reports, backups…)
routes/               web.php, console.php (schedule)
tests/Feature/        automated tests (run: php artisan test)
```

Add a new generic screen: define it in `config/modules.php`, its permissions in `config/permissions.php`, a migration and a model (use the `Auditable` and `BelongsToDepartment` traits). It then gets list, form, filters, permissions, export/import (`'excel' => true`) automatically.

## Configuration (`.env`)

| Key | Meaning |
|---|---|
| `APP_URL` | The address employees type (used in scheduled-job links) |
| `APP_TIMEZONE` | Default `Africa/Cairo` |
| `DB_*` | Database connection |
| `SECRETARY_COUNTRY_CODE` | Country code for local mobile numbers in WhatsApp links (default `20`) |
| `SECRETARY_BACKUP_PATH / _DAYS / _TIMES` | Backup folder, retention days, daily times (comma-separated) |
| `SECRETARY_OCR`, `SECRETARY_OCR_LANG` | OCR for images (needs `tesseract`) |

## Tests

```bash
php artisan test
```

Covers login methods, roles/permissions, department isolation, appointments, documents, tasks, chat, notifications, Excel, backup/restore and the offline assets.

## Troubleshooting

See the last section of [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).
