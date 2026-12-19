# Public Grievance Tracker

A PHP and MySQL learning project for submitting and tracking civic complaints. Citizens can create grievances, view their own cases and attach evidence; administrators can review cases and post status updates.

![Original project screenshot](https://github.com/user-attachments/assets/7e732bb3-0a05-4891-ad58-4667e7b37c18)

> **Status:** Release candidate for review. Do not deploy with real citizen data until the security and deployment checklist is complete. This is not an official government service.

## Features

- Username/password registration and login using PHP password hashing and sessions.
- Role-based citizen and administrator dashboards with server-side access checks.
- Grievance categories, status filters, search and administrative responses.
- Optional JPEG, PNG or GIF evidence, served only to the owner or administrator.
- CSRF protection on state-changing requests, session renewal and login throttling.

## Requirements

PHP 8.2+ with mysqli/mysqlnd, fileinfo and sessions; MySQL 8 (or a compatible MariaDB installation); Git. Python 3 is required for the HTTP smoke tests. A network connection is needed for the Tailwind CSS CDN used by the existing UI.

## Quick start (Docker Desktop or Docker Engine with Compose v2)

Try the application without installing PHP or MySQL on your host. You need Git, Docker Compose v2 and Python 3.

```sh
git clone https://github.com/Javi7512/Public-Grievance-Tracker.git
cd Public-Grievance-Tracker
python scripts/init-dev-env.py
docker compose up --build -d --wait
```

On systems where Python is named `python3`, use that in place of `python`. The helper generates unique local database passwords in the ignored `.env` file and never overwrites an existing one. MySQL initializes its schema in a named volume on the first run. Only the web application is published, on 127.0.0.1:8000; the database has no host port.

Open http://127.0.0.1:8000, register a citizen account, and follow the [synthetic-data demo walkthrough](docs/demo.md). For an administrator test, run the CLI provisioning command in the container using a private password supplied via standard input (see the walkthrough).

Stop the local stack without deleting records: `docker compose down`. Change `PG_LOCAL_PORT` in the local .env if port 8000 is occupied. Only when you intentionally want to discard **all** demo records and evidence, run `docker compose down --volumes`. The Compose stack uses HTTP and PHP's development server; never expose it on a public network.

## Manual local setup (without Docker)

1. Clone the repository.

   ```sh
   git clone https://github.com/Javi7512/Public-Grievance-Tracker.git
   cd Public-Grievance-Tracker
   ```

2. As a database administrator, create an empty database and a dedicated application account. Choose a unique strong password locally; replace the placeholder and never commit the resulting credentials.

   ```sql
   CREATE DATABASE grievance_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'grievance_app'@'localhost' IDENTIFIED BY 'REPLACE_WITH_UNIQUE_PASSWORD';
   GRANT SELECT, INSERT, UPDATE, DELETE ON grievance_tracker.* TO 'grievance_app'@'localhost';
   ```

3. Import the schema once with a database account authorized to create tables:

   ```sh
   mysql -u root -p grievance_tracker < grievance_tracker.sql
   ```

4. Export configuration in your terminal. The example file documents the variables; the application does not automatically load .env files.

   ```sh
   export PG_DB_HOST=127.0.0.1
   export PG_DB_NAME=grievance_tracker
   export PG_DB_USER=grievance_app
   read -rs -p "Database password: " PG_DB_PASSWORD; echo
   export PG_DB_PASSWORD
   export PG_ALLOW_HTTP=1
   ```

   PowerShell users can set equivalent environment variables with `$env:PG_DB_HOST = "127.0.0.1"`, etc. Avoid storing your password in shell history.

5. Create an administrator explicitly (optional). Supply a unique 12–72 byte password via standard input, not as a command-line argument.

   ```sh
   read -rs -p "New administrator password: " ADMIN_PASSWORD; echo
   printf '%s\n' "$ADMIN_PASSWORD" | php scripts/create-admin.php localadmin admin@example.invalid
   unset ADMIN_PASSWORD
   ```

6. Run locally from the repository root:

   ```sh
   php -d upload_max_filesize=5M -d post_max_size=8M -S 127.0.0.1:8000 -t public
   ```

   Open http://127.0.0.1:8000 and register a citizen account. Use synthetic data only. For XAMPP/WAMP, configure a virtual host with **public/** as DocumentRoot and the same environment variables. Never expose the repository root or private storage.

## Authentication and data flow

```mermaid
flowchart LR
    B[Browser] --> L[Register or login]
    L --> A[auth.php]
    A --> D[(MySQL users)]
    A --> S[Server-side session]
    B --> P[Dashboard or grievance]
    P --> S
    P --> R[Role and ownership checks]
    R --> G[(Grievances and responses)]
    R --> E[Private evidence]
```

The browser submits credentials over HTTPS in production; only a password hash is stored in the database. PHP holds identity in server-side sessions and sends an opaque session cookie. No JWT or OAuth token is issued. CSRF tokens are distinct from authentication cookies. Session IDs rotate after successful authentication; idle and absolute limits are 30 minutes and 8 hours.

## Project layout

- `public/` — web entry points, stylesheet, scripts and authenticated evidence endpoint
- `auth.php`, `security.php`, `config.php`, `db.php` — authentication, validation and DB setup
- `functions.php` — grievance logic and evidence storage
- `grievance_tracker.sql` — clean database schema (no seeded administrator)
- `scripts/create-admin.php` — CLI-only administrator provisioning
- `Dockerfile`, `compose.yaml`, `scripts/init-dev-env.py` — repeatable local development environment
- `tests/` — security unit checks and application smoke tests
- `.github/` — CI and contribution templates

## Tests

```sh
find . -name '*.php' -not -path './.git/*' -print0 | xargs -0 -n1 php -l
php tests/security_test.php
```

For the HTTP tests, use a **disposable, freshly imported** test database and a dedicated local server. The tests create test citizen accounts, grievances, and an admin user. See the CI workflow for the exact setup. Do not run them against a production database.

```sh
PG_TEST_DISPOSABLE=1 python3 tests/http_smoke.py
```

## Upgrading earlier installations

Back up the database and uploads. Run `migrations/001-login-attempts.sql` once against the existing database. Align the database environment with the actual database name. Immediately rotate/remove old default administrator accounts and revoke existing sessions; removing the old seed does not remove accounts already created, and old credentials remain in Git history.

The new evidence endpoint does not serve legacy `uploads/...` paths automatically. Move old files to private storage, verify their real MIME and ownership, assign new random filenames, and update the matching database records before enabling access. Never re-expose the old upload directory.

## Try it and give feedback

New testers can follow [docs/demo.md](docs/demo.md) and report reproducible issues or accessibility problems through the repository issue templates. Please use only fictional data and say which OS/browser and setup method you used. Help wanted: Windows/macOS setup validation, mobile keyboard navigation, and clearer translated labels.

## Contributing and security

See [CONTRIBUTING.md](CONTRIBUTING.md), [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md) and [SECURITY.md](SECURITY.md). See [release notes](CHANGELOG.md) and the [deployment checklist](docs/deployment.md).

## License

MIT — see [LICENSE](LICENSE).
