# ArenaDesk CRM

A small PHP + SQLite project for running the front desk of a gaming lounge. Built around the usual flow: register a member, assign a free station, start a session, and close it with an automatically calculated bill.

## Dashboard preview

![ArenaDesk CRM dashboard with fictional members and sessions](docs/arena-desk-dashboard.png)

Screenshot captured from the running PHP + SQLite application using demo data.

## Features

- Register members with email validation and duplicate detection.
- View station availability and current hourly rates.
- Start and end gaming sessions. A station or member cannot be double-booked.
- Calculate costs per started minute using integer fils (100 fils = AED 1).
- View completed sessions, member directory and revenue summary.
- JSON REST API and a basic responsive dashboard.

## Stack

PHP 8.1+, PDO SQLite, SQL, JavaScript and CSS. No framework or Composer dependencies.

## Run locally

Enable the PDO SQLite extension in PHP, then run these commands from the project root:

```bash
php -S 127.0.0.1:8000 -t public public/router.php
```

Open http://127.0.0.1:8000. The database and six demo stations are created automatically. Start by registering a fictional member.

For a pre-filled demo, run `php tools/seed-demo.php` on a fresh checkout before starting the server.

## API

| Method | Endpoint | Body |
| --- | --- | --- |
| GET | /api/dashboard | - |
| GET | /api/members | - |
| GET | /api/stations | - |
| GET | /api/sessions | - |
| POST | /api/members | {"name":"Demo Player","email":"player@example.com"} |
| POST | /api/sessions | {"member_id":1,"station_id":1} |
| POST | /api/sessions/1/end | {} |

POST requests require `Content-Type: application/json`. Errors return a JSON error message and an appropriate HTTP status.

## Tests

```bash
php tests/run.php
```

The tests use an in-memory SQLite database and cover validation, duplicate members, booking conflicts, session checkout, rounding and revenue.

## Design notes

- The schema links members, stations and sessions through foreign keys.
- A partial unique index prevents active-session conflicts. A write transaction checks availability before inserting the session.
- The session stores its starting hourly rate, so later price changes cannot alter an existing session's bill.
- Prepared SQL statements handle data values rather than concatenating input into SQL.
- The database stays outside the public directory; the local database file is ignored by Git.

## TODO

- Edit and delete members.
- Manage station rates from the UI.
- Add search to the member directory.

## Limitations

This is a local learning and portfolio demo with fictional data, not a production CRM. It does not include authentication, role-based access, real payments, workstation control, or deployment security. It is unrelated to any employer's proprietary software and uses no employer code or customer data.
