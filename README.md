# RoomBooking

RoomBooking is a Symfony 7.4 application for browsing shared spaces, requesting room bookings, reviewing requests, and monitoring activity. The interface is responsive and uses Bootstrap 5 with a custom visual theme.

## What it includes

- Public room catalogue with name search, type filters, room details, and approved booking times.
- Registration and sign-in with server-side roles: `ROLE_USER`, `ROLE_EMPLOYEE`, and `ROLE_ADMIN`.
- Employee room management and reservation review.
- Booking validation for required fields, dates, time order, and approved-slot overlaps. Approvals recheck availability while holding a room lock.
- Personal reservation history, status badges, and a monthly calendar.
- Admin dashboard with room and booking counts, employee decisions, popular rooms, and estimated current-month occupancy.
- Admin account and reservation management, including corrections to booking decisions.
- Email notification attempts after a request is approved or rejected. Configure `MAILER_DSN` to deliver email; the default transport safely discards messages.
- Doctrine migration plus explicit commands to create the first admin account or local demo data.

## Requirements

- PHP 8.2 or newer with PDO MySQL, OpenSSL, and iconv enabled.
- Composer 2.
- MySQL 8 or MariaDB 10.4 or newer.
- Symfony CLI is optional.

## Local setup with XAMPP

1. Create an empty database named `roombooking` in phpMyAdmin, or update `DATABASE_URL` in `.env.local` with your database host and credentials. The committed `.env` default expects the XAMPP MariaDB service on `127.0.0.1:3306` and an empty `root` password.
   For a local SQLite run, set `DATABASE_URL="sqlite:///%kernel.project_dir%/var/roombooking.sqlite"` in `.env.local`; the same migration supports SQLite.
2. Install PHP dependencies from the repository root:

   ```sh
   composer install
   ```

3. Apply the schema:

   ```sh
   php bin/console doctrine:migrations:migrate
   ```

4. Create the first administrator. The command prompts for a password without echoing it and requires at least 12 characters:

   ```sh
   php bin/console app:create-admin
   ```

5. Start the app with Symfony CLI (`symfony server:start`) or configure the `public/` directory as the web root in Apache.

After signing in as an administrator, create employee and user accounts under **Accounts**. Employees can add rooms and process reservation requests.

## Demo data

For a local demonstration, load three sample accounts, three rooms, and example bookings:

```sh
php bin/console app:load-demo-data
```

The command asks for one shared demo password and prints the sample email addresses. Use it only in a local database and choose a password of at least 12 characters.

## Mail configuration

Set `MAILER_DSN` in `.env.local` to a development mailbox transport, for example a Mailpit or SMTP DSN. With `null://null`, decisions are recorded normally and email is discarded.

## Role summary

| Role | Access |
| --- | --- |
| User | Browse rooms, submit requests, view own bookings, and use the calendar. |
| Employee | User access plus room management and request decisions. |
| Admin | Employee access plus system overview, account management, and reservation corrections. |

Roles are checked by Symfony Security on the server. Hiding a link in a template is not used as an access control.
