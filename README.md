# Real Estate CRM

A real-estate agency CRM built with Laravel and Filament.

The CRM runs the day-to-day agency workflow: properties, sellers and buyers, leads, tasks, viewings, offers, marketing documents, agent performance and internal training.

## Features

### CRM

- **Properties**: listings with statuses, categories, pricing, location, galleries, attachments and legal data; draft, publish, reserve and sold workflow; stale-listing reminders; public links and marketing assets.
- **Clients**: sellers and buyers, lead and client statuses, person types, contact and legal details, linked properties, tasks, viewings and greeting history.
- **Tasks, viewings and calendar**: shared calendar, quick add, task assignment, email notifications and a subscribable `.ics` feed.
- **Leads and applications**: public valuation/contact submissions, buyer enquiries and historical WPForms entries in one inbox.
- **Saved searches**: `ss.lv` and `city24.lv` searches run on a schedule, with scraped listings collected in a review inbox.
- **Offers and email**: send property offers, attachment bundles and client emails from the CRM with logged delivery.
- **Marketing documents**: printable property flyers and AI-assisted listing descriptions (Gemini or OpenAI).
- **Lawyer documents**: pre-filled document packages sent to a selected executor.
- **Knowledge base**: courses, articles, assignments, progress tracking and recaps for agents and students.
- **Dashboard**: agency stats, annual sales overview with year-over-year comparison, agent weekly activity and average activity level, top agents, category leaders, commission trends, sold properties, activity feed and today's priorities.
- **Weekly agent reports and points**: agents submit a Friday-Sunday report with an auto-filled new-partnership and deal count, 20 lead activities with automatic points, Klienti/Pārdošana/Mārketings category results, monthly commission tiers, personal records, streaks and celebrations. Admins can review, edit and reject activity rows with an audit trail, and manage activities and point values.
- **Administration**: users and roles, executors, email settings, audit log, soft deletes, GDPR export/erase and automated backups.

### Public frontend API

The public website itself is a separate frontend application. This CRM exposes the endpoints it uses:

- `GET /api/public/properties` and `GET /api/public/property-statuses`: published and reserved listings with their statuses.
- `POST /api/public/leads` and `POST /api/public/enquiries`: valuation/contact forms and buyer enquiries, protected with Google reCAPTCHA v3.

## Tech stack

| Layer | Technology |
| --- | --- |
| Backend | PHP 8.3+, Laravel 13 |
| Admin UI | Filament 4 |
| Frontend | Blade, Tailwind CSS 4, Vite 8 |
| Database | SQLite by default |
| Queue, cache, sessions | Database drivers |
| Email | SMTP |
| Integrations | Google Maps, reCAPTCHA v3, Gemini/OpenAI, `ss.lv`, `city24.lv` |

## Roles

| Role | Access |
| --- | --- |
| `admin` | Full access, including users, settings, audit log and backups |
| `aģents` (agent) | Properties, clients, tasks, viewings, calendar, saved searches, knowledge base and own performance |
| `student` | Knowledge base only |
| `photo` (photographer) | Create properties and manage their names and galleries only |

## Requirements

- PHP 8.3 or newer with `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo` and `gd`
- Composer 2
- Node.js 20.19+ or 22.12+ and npm
- SQLite (the supported production setup)

## Getting started

```bash
git clone https://github.com/klavsveg99/real-estate-crm.git
cd real-estate-crm

composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate
php artisan storage:link

npm install
npm run build

php artisan pdc:create-admin "Admin Name" admin@example.com "a-strong-password"
php artisan serve
```

Open `http://localhost:8000` and sign in with the admin account. The CRM is served from the domain root, not `/admin`.

For local development with asset watching and a queue listener:

```bash
composer dev
```

### Credentials

Local secrets belong in `.env`, which is ignored by Git. The application also supports `private/config.php` for credentials that must stay outside the deploy folder, such as on shared hosting. Any key defined there takes precedence over `.env`.

```bash
cp private/config.php.example private/config.php
```

Never commit `.env`, `private/config.php`, the SQLite database or backups.

## Configuration

The most relevant environment variables:

| Variable | Purpose |
| --- | --- |
| `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL` | Standard Laravel application settings |
| `APP_TIMEZONE` | Application timezone, `Europe/Riga` in production |
| `APP_LOCALE` | UI locale, `lv` by default |
| `APP_HOST` | CRM host the panel is served from |
| `DB_CONNECTION`, `DB_DATABASE` | Database connection and path |
| `SESSION_DRIVER`, `QUEUE_CONNECTION`, `CACHE_STORE` | Use `database` on shared hosting |
| `MAIL_*` | SMTP credentials and sender identity |
| `PUBLIC_SITE_URL` | Public frontend base URL (property links, email footer) |
| `GOOGLE_MAPS_KEY` | Google Maps on property pages |
| `RECAPTCHA_SITE_KEY`, `RECAPTCHA_SECRET`, `RECAPTCHA_THRESHOLD` | Public form protection |
| `GEMINI_API_KEY` / `OPENAI_API_KEY` | Optional AI description generator |
| `WP_SITE_URL`, `WP_CRM_API_KEY` | Legacy WordPress feed credentials |
| `BACKUP_DIR`, `BACKUP_KEEP` | Backup location and retention |
| `ATTACHMENT_MAX_SIZE_KB` | Upload limit, 25 MB by default |

## Commands

| Command | Purpose |
| --- | --- |
| `php artisan pdc:cron` | Scheduler and queue entry point for the hosting cron |
| `php artisan pdc:create-admin` | Create an admin or agent account |
| `php artisan pdc:backup-database` | Consistent database backup |
| `php artisan pdc:backup-files` | Zip uploaded files |
| `php artisan pdc:optimize-images` | Downscale images and rebuild preview variants |
| `php artisan pdc:scrape-property-searches` | Queue due saved searches |
| `php artisan pdc:send-greetings` | Send birthday, name-day and holiday greetings |
| `php artisan pdc:weekly-report-missed-email` | Email agents who missed the previous weekly report deadline |
| `php artisan pdc:sync-client-statuses` | Recalculate client statuses and missing birth dates |
| `php artisan pdc:gdpr-purge` | Hard-delete clients erased more than 30 days ago |
| `php artisan pdc:sync-wpforms` | Import historical WPForms entries (legacy) |

Scheduled work is defined in `routes/console.php`:

| Schedule | Task |
| --- | --- |
| Every minute | Due property searches |
| Daily 00:00 | Database backup |
| Daily 00:05 | Uploaded-files backup |
| Daily 03:30 | Client status sync |
| Daily 09:00 | Automated client greetings |
| Monday 10:00 | Missed weekly report email to agents |

On shared hosting there is no long-running worker. Point the hosting cron at `php artisan pdc:cron` every minute; it runs the scheduler and drains the queue with a time limit.

## Project structure

```text
app/
  Console/Commands/      Scheduled and maintenance commands
  Filament/Admin/        Filament panel, resources, pages and widgets
  Http/Controllers/      Leads, feeds, attachments and email
  Jobs/                  Queued work (searches, imports, GDPR purges)
  Models/                Domain models
  Services/              AI, scraping, calendar, email, backups, knowledge
config/                  Application configuration
database/migrations/      Schema history
resources/views/          Blade templates (CRM and public site)
routes/                   Web, API and console routes
storage/app/public/       Uploaded files and image variants
```

## Public frontend

The public website is a separate frontend application; it is not part of this repository. The frontend reads listings from `GET /api/public/properties` (and the slug -> status map at `/api/public/property-statuses`) and posts forms to `/api/public/leads` and `/api/public/enquiries`. Set `PUBLIC_SITE_URL` to the frontend's base URL so property links generated by the CRM (for example in buyer enquiries and the "view listing" buttons) point there.

## Backups and data safety

- Database and uploaded files are backed up separately, daily, with configurable retention.
- Backups are written outside the web root on production via `BACKUP_DIR`.
- Uploaded images are optimized on upload and can be rebuilt with `pdc:optimize-images`.
- The audit log records changes across the CRM.
- Client erasure is soft for 30 days and then hard-deleted by `pdc:gdpr-purge`.

## Deployment

The production setup is Hostinger shared hosting. The document root is the project root; `index.php` and `.htaccess` forward requests into `public/`, so URLs stay clean without `/public/`.

A release typically looks like this:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

Keep production credentials in `~/private/config.php` outside `public_html`, make sure `database/database.sqlite` and `storage/` are writable, and add the every-minute cron entry for `php artisan pdc:cron`.

## Notes

- The CRM UI is in Latvian.
- WPForms synchronization is retained for historical entries but is no longer scheduled; frontend forms post to the lead intake API.
- There is no CI pipeline. Run the relevant checks locally before deploying:

```bash
php artisan about
vendor/bin/pint --test
```
