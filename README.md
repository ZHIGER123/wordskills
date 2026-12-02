# WorldSkills Event Platform

A Laravel 12 event platform for organizer-managed, multi-tenant conferences and a public attendee API. Each organizer's event queries are scoped through the authenticated organizer; public event and schedule endpoints return only published event data.

## Requirements and setup

- PHP 8.2+, Composer, Node.js, and MySQL 8+ (SQLite is supported for local automated tests).
- Create a clean MySQL database, copy `.env.example` to `.env`, set the database credentials, then run:

```bash
composer install
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

The migration decodes and imports the supplied SQL dump from `database/sql/db-dump.sql.gz.b64` on MySQL, then adds normalized event/session rating tables. The packed text asset is the exact original dump compressed for safe repository transport. On SQLite it creates the compatible schema for tests. `php artisan db:seed` provisions the two assignment demo accounts; obtain their initial login details from the assignment brief and replace them before using a real deployment. Never commit `.env` or production secrets.

## Features

- Organizer sign-in/out with cache-safe private pages.
- Tenant-scoped event listing, event create/edit, and CRUD forms for tickets, sessions, channels, and rooms.
- Event slug validation, dynamic ticket validity by date or quantity, and room-overlap checks for sessions.
- Room-capacity chart. Talk attendance is not counted; workshop attendance comes from session registrations and over-capacity bars are red.
- Attendee login/logout, event discovery/detail, event registration, registration listing, and ratings for attended events/sessions.
- Event and session ratings are one-per-attendee, timestamped, constrained to 1–5, and stored separately from the supplied source tables.

## Attendee API

All endpoints are under `/api/v1`:

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/events` | Upcoming events, ascending by date |
| GET | `/organizers/{organizer}/events/{event}` | Full event, schedule and ticket detail |
| POST | `/login` | Attendee login using `lastname` and `registration_code` |
| POST | `/logout?token={token}` | Revoke attendee token |
| POST | `/organizers/{organizer}/events/{event}/registration?token={token}` | Register with `ticket_id` and optional `session_ids` |
| GET | `/registrations?token={token}` | Current attendee registrations |
| POST | `/organizers/{organizer}/events/{event}/ratings?token={token}` | Rate a registered event (`rating`, optional `comment`) |
| POST | `/sessions/{session}/ratings?token={token}` | Rate a registered session (`rating`) |

The assignment specifies MD5(username) as an attendee token. This is implemented for compatibility; replace it with expiring, cryptographically random tokens for production.

## Tests

```bash
php artisan test
```

The organizer interface adapts the supplied admin templates and custom stylesheet, with a responsive in-page capacity chart.
