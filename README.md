# SabziCart — Laravel 12 demo project

This ZIP contains the SabziCart application scaffold and the deployment/backup examples described in the accompanying PDF guide. It is intended for learning and controlled deployment practice, not as a finished commercial grocery platform.

## Included

- Laravel 12 project scaffold (`composer.json`, `artisan`, `bootstrap/`, `config/`, `public/`, `routes/`).
- Products, orders and order-items models, migrations, controller logic and Blade views.
- Supporting Laravel tables for users, database sessions, database cache and database queues.
- Sample products via `DatabaseSeeder`.
- GitHub Actions CI/CD workflow in `.github/workflows/deploy.yml`.
- Nginx site example and release-based deployment script in `deploy/`.
- Database dump script, credential template, cron example and queue-worker systemd unit.

## Version baseline

- Laravel `^12.0`
- PHP `^8.2` (the PDF deployment example uses PHP 8.3)
- MySQL 8.0 deployment target
- Node.js 20 for the Vite asset build

Laravel 12 is intentionally selected instead of the newest major version, as requested. It is not a long-term choice without an upgrade plan: check Laravel's official release/support table and upgrade before its security-fix window ends.

## Run locally

Requirements: PHP 8.2+, Composer 2, a PDO driver (SQLite for local/testing or MySQL), Node.js 20/npm.

```bash
composer install
cp .env.example .env
php artisan key:generate
```

For a quick local SQLite setup, create the database file and temporarily set these values in `.env`:

```dotenv
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/sabzicart/database/database.sqlite
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

Then run:

```bash
mkdir -p database
 touch database/database.sqlite
php artisan migrate
php artisan db:seed
npm install
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000/products`.

For MySQL, create the `sabzicart` database and update `DB_HOST`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in `.env` before migrating.

## Demo database model

- `products`: product catalogue and available stock.
- `orders`: customer and delivery details plus order total/status.
- `order_items`: purchased item snapshot, quantity and line total.
- `users`, `sessions`, `cache`, `jobs` and supporting tables: Laravel infrastructure tables required by the selected `.env` drivers.

The `POST /orders` endpoint expects validated fields:

```json
{
  "customer_name": "Ayesha Khan",
  "customer_email": "ayesha@example.com",
  "delivery_address": "House 12, Example Street",
  "items": [
    { "product_id": 1, "quantity": 2 }
  ]
}
```

Use a form or API client that includes Laravel's CSRF token when submitting through the web middleware. This minimal demo does not include authentication, admin screens, checkout UI, payment integration, shipping, tax, or production-grade order workflows.

## Tests

```bash
php artisan test
```

The CI workflow uses an in-memory SQLite database for tests. Ensure your PHP installation/CI runner has `pdo_sqlite` enabled.

## GitHub Actions setup

1. Push this project to a private or public GitHub repository.
2. Commit `composer.lock` and `package-lock.json` generated from your chosen dependency install process. The first CI run in this starter uses `composer install` and `npm install`; after lock files are committed, change the workflow to `composer install` and `npm ci` for repeatable builds.
3. In GitHub, create an environment named `production`.
4. Add environment secrets: `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_SSH_PRIVATE_KEY`, and `DEPLOY_KNOWN_HOSTS`.
5. Install the matching public SSH key for the `deploy` user on the APP VM. Verify and pin the server host key; do not disable SSH host-key checking.
6. Pin third-party GitHub Actions to reviewed full commit SHAs before production use. The workflow uses version tags for readability in this learning scaffold.
7. Configure branch protection and environment approvals.

`DEPLOY_HOST` is the APP VM SSH-reachable host; it is not the database VM. The app VM must already have access to the private MySQL address.

## VM deployment notes

Read the PDF guide for full commands and explanation. Replace every example value before running anything:

- `sabzicart.example.com` -> your real DNS name.
- `10.20.0.10` -> APP VM private IP.
- `10.20.0.20` -> DB VM private IP.
- `deploy` -> deployment Linux account (or consistently change it).
- MySQL usernames/passwords -> newly generated secrets.

Copy `deploy/nginx/sabzicart` to `/etc/nginx/sites-available/sabzicart`, after replacing domain and verifying the PHP-FPM socket path. Link it into `sites-enabled` and run `sudo nginx -t`.

Install `deploy/deploy-release.sh` as `/var/www/sabzicart/deploy-release.sh`, owned/executable by the deployment operator. Create `/var/www/sabzicart/releases`, `/var/www/sabzicart/shared/storage` and `/var/www/sabzicart/shared/.env`; the environment file must never be committed to Git. The deployment script assumes Composer is installed on the APP VM and the deploy user has only the required narrow service-reload sudo permissions.

The deployment script runs migrations before switching the `current` symlink. Use backward-compatible expand-and-contract migrations and take a verified backup before schema changes. A symlink rollback cannot reverse a destructive database migration.

## Database backup files

- `deploy/backup/backup-sabzicart.sh`: run from APP VM; SSH to the DB VM and stream a compressed logical dump back to APP VM.
- `deploy/backup/backup.cnf.example`: template for `/etc/mysql/backup.cnf` on DB VM. Set owner root and mode `0600`.
- `deploy/backup/crontab.example`: daily 02:15 UTC schedule example.

The backup SSH account on the DB VM must be restricted to the approved dump command (forced command/wrapper) and must not have an unrestricted shell. The project includes `deploy/backup/run-sabzicart-dump` for this purpose. On DB VM, create a `dbbackup` Linux account, install that script root-owned as `/usr/local/sbin/run-sabzicart-dump`, and add the APP VM backup public key to `/home/dbbackup/.ssh/authorized_keys` with an entry like:

```text
restrict,command="/usr/local/sbin/run-sabzicart-dump" ssh-ed25519 AAAA... app-vm-backup-key
```

The wrapper ignores the requested SSH command and always runs the fixed SabziCart dump. Configure SSH known-host verification. Do not open MySQL port 3306 to the public Internet. Allow it only from the APP VM private IP. For a second copy, configure `deploy/backup/replicate-to-backup-vm.example.sh`: install `age` and `rsync`, replace the backup VM address and age recipient, and give the backup writer account append-only/incoming-only permissions with server-side retention or immutable snapshots. Keep the age decryption identity separately protected. The APP VM copy alone is not disaster recovery.

Restore only into a test database during validation. Check the checksum, run `gzip -t`, restore, and verify row counts and application behavior. Schedule and record regular restore drills.

## Important security limitations

- This is a demo scaffold, not a hardened production commerce app.
- Monetary calculations in the simple controller are illustrative; production financial calculations should use integer minor units or a decimal-safe approach.
- Add authentication and authorization, rate limiting, anti-abuse controls, audit logging, privacy controls and proper error handling before exposing order creation publicly.
- Never store raw payment card details. Integrate a compliant payment provider if payments are needed.
- Keep `APP_DEBUG=false` in production, protect `.env`, use HTTPS, least-privilege database accounts and private networking.
- Keep backups encrypted and off-host; a successful dump command is not proof that a restore will work.

## Official documentation

- Laravel 12: https://laravel.com/docs/12.x
- Laravel 12 release/support information: https://laravel.com/docs/12.x/releases
- Laravel deployment: https://laravel.com/docs/12.x/deployment
- GitHub Actions: https://docs.github.com/en/actions
- Ubuntu Server: https://ubuntu.com/server/docs
- MySQL 8.0: https://dev.mysql.com/doc/refman/8.0/en/
- Nginx: https://nginx.org/en/docs/
- Certbot: https://certbot.eff.org/
