# SabziCart — Laravel 12 grocery storefront

A server-rendered Laravel 12 grocery e-commerce starter for a two-EC2 AWS deployment: the Laravel application runs on an Ubuntu Application EC2 instance and MySQL runs on a separate, private Ubuntu Database EC2 instance.

The frontend uses Blade templates, CSS and small vanilla JavaScript files served directly from `public/`. **Node.js and npm are not required** for this project. The backend is PHP/Laravel.

> **Upgrade existing deployment carefully:** this project preserves the original core migrations and adds new migrations for categories, product image/catalogue fields, customer fields and checkout/order fields. Back up the MySQL database and uploaded files before deployment. Do not run `migrate:fresh` against an existing database.

## Features

### Storefront
- Responsive green-and-white homepage with category navigation and featured products.
- Product catalogue with search, category filtering, sorting and pagination.
- Product detail pages, original SVG demo product illustrations and uploaded image support.
- Session-based shopping cart with quantity and stock validation.
- Checkout for guests or signed-in customers, with cash on delivery.
- Order confirmation/receipt page and signed-in customer order history.

### Admin
- Admin-only dashboard with product, order, customer, pending order and revenue summaries.
- Product create/edit/delete, category assignment, SKU, stock, price, unit, visibility and featured controls.
- Product image upload (JPEG/PNG/WebP, max 3 MB); images are stored on Laravel's public disk.
- Category create/edit/delete.
- Order list, order detail and status updates.
- Admin promotion command: `php artisan sabzicart:make-admin email@example.com`.

### Important business-flow boundaries
- Payment method is **cash on delivery only**. No online payment gateway or card data is collected.
- Delivery/shipping charges, taxes, coupons, customer email verification, password reset workflow, notifications, multi-warehouse inventory and returns are not implemented.
- Cancelling an order does not automatically restock inventory. Add an audited restock policy before operating a real store.
- This is a starter application. Review security, privacy, consumer, tax and operational requirements before accepting real orders.

## Technology baseline

| Component | Version / choice |
|---|---|
| Laravel | 12.x |
| PHP | 8.3 recommended for the supplied deployment scripts |
| Ubuntu | 24.04 LTS recommended |
| MySQL | 8.0 baseline for the separate DB VM |
| Web server | Nginx + PHP-FPM |
| Frontend | Blade + static CSS/vanilla JS; no Node build |
| CI/CD | GitHub Actions SSH/SCP release deployment |

The workflow runner (`runs-on: ubuntu-24.04`) is separate from the Ubuntu version on EC2. Keep the PHP version in the runner aligned with the PHP runtime installed on the Application VM.

## Project structure

```text
.
├── app/
│   ├── Console/Commands/MakeAdmin.php
│   ├── Http/Controllers/          # storefront, auth, cart, checkout, account
│   │   └── Admin/                 # admin dashboard and CRUD
│   ├── Http/Middleware/           # admin authorization
│   └── Models/                    # User, Product, Category, Order, OrderItem
├── database/
│   ├── migrations/                # original + additive e-commerce migrations
│   └── seeders/                   # safe demo category/product upserts + SVGs
├── deploy/
│   ├── deploy-release.sh
│   ├── nginx/sabzicart
│   ├── mysql/                     # separate DB VM examples
│   ├── backup/                    # backup examples from the deployment guide
│   └── systemd/
├── public/css/app.css             # storefront and admin styles
├── public/js/app.js               # mobile navigation and small interactions
├── resources/views/               # Blade storefront, auth, account and admin UI
├── routes/web.php
└── .github/workflows/deploy.yml
```

## Local setup

Requirements: PHP 8.2+ (PHP 8.3 recommended), Composer 2, and either SQLite or MySQL. Node.js/npm are not needed.

```bash
# 1. Install PHP dependencies (this creates composer.lock on first run).
composer install

# 2. Create your local environment file and key.
cp .env.example .env
php artisan key:generate

# 3. For a simple local setup, create SQLite database and set DB_CONNECTION=sqlite
#    and DB_DATABASE=/absolute/path/to/database/database.sqlite in .env.
touch database/database.sqlite

# 4. Run migrations and load demo categories/products.
php artisan migrate --seed

# 5. Start Laravel.
php artisan serve
```

Open `http://127.0.0.1:8000`.

For local MySQL, set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in `.env`, then run `php artisan migrate --seed`.

### Create an administrator

Register a normal customer through `/register`, then promote that account from a trusted terminal:

```bash
php artisan sabzicart:make-admin admin@example.com
```

The command asks for confirmation before promoting an existing user. If the email does not exist, it asks for a name and password and creates the first admin. Do not make a public registration form automatically assign `is_admin=true`.

Sign in at `/login`; an admin sees the Admin link in the site header and can open `/admin`.

## Main routes

| Route | Purpose | Access |
|---|---|---|
| `/` | Homepage | Public |
| `/products` | Searchable/filterable catalogue | Public |
| `/products/{slug}` | Product detail | Public |
| `/cart` | Session cart | Public |
| `/checkout` | COD checkout | Public / signed-in |
| `/orders/{order_number}` | Receipt | Owning session, customer or admin |
| `/register`, `/login` | Customer auth | Guest |
| `/account`, `/account/orders` | Customer account and order history | Signed-in |
| `/admin` | Dashboard | Admin only |
| `/admin/products` | Product CRUD and images | Admin only |
| `/admin/categories` | Category management | Admin only |
| `/admin/orders` | Order management | Admin only |

## Database and AWS two-EC2 deployment

Recommended layout:

```text
Internet
  |
  +--> Application EC2 (public subnet)
  |      Ubuntu 24.04 / Nginx / PHP 8.3-FPM / Laravel
  |      /var/www/sabzicart/current
  |      /var/www/sabzicart/shared/.env
  |      /var/www/sabzicart/shared/storage
  |
  +---- private VPC network, TCP 3306 ----> Database EC2 (private subnet)
                                            Ubuntu / MySQL 8.0
                                            database: sabzicart
```

The database EC2 should have no public IPv4 address. Allow inbound TCP 3306 only from the Application EC2 security group. Use the DB VM's private IP in `DB_HOST`. Do not expose MySQL to `0.0.0.0/0`.

### Production `.env` on the Application EC2

Create `/var/www/sabzicart/shared/.env` on the application host. Do not commit it to Git.

```dotenv
APP_NAME=SabziCart
APP_ENV=production
APP_KEY=base64:GENERATE_A_PERSISTENT_KEY
APP_DEBUG=false
APP_URL=https://your-domain.example

LOG_CHANNEL=stack
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=DB_PRIVATE_IP
DB_PORT=3306
DB_DATABASE=sabzicart
DB_USERNAME=sabzicart_app
DB_PASSWORD=YOUR_DATABASE_PASSWORD

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=public
```

Generate `APP_KEY` once in a controlled environment with `php artisan key:generate --show` and keep the same key across releases. Do not regenerate it on each deploy. Set `.env` ownership to `deploy:www-data` and mode `640`.

### Prepare the Application EC2 once

Install Nginx, PHP 8.3-FPM and Laravel's required extensions, Composer 2, `curl`, `git`, `unzip`, `rsync` and `openssh-server`. Create the dedicated `deploy` Linux user and directories:

```bash
sudo adduser deploy
sudo mkdir -p /var/www/sabzicart/{releases,shared/storage}
sudo chown -R deploy:www-data /var/www/sabzicart
sudo chmod 2775 /var/www/sabzicart /var/www/sabzicart/releases /var/www/sabzicart/shared
sudo mkdir -p /var/www/sabzicart/shared/storage/{app,framework/cache/data,framework/sessions,framework/views,logs}
sudo chown -R deploy:www-data /var/www/sabzicart/shared/storage
sudo chmod -R ug+rwX /var/www/sabzicart/shared/storage
```

The workflow uploads each release archive to `/var/www/sabzicart/releases/RELEASE_ID` and executes that release's own `deploy/deploy-release.sh` with `bash`. You do not need to copy a separate deployment script to a fixed path on the server. Ensure the `deploy` user can write under `/var/www/sabzicart/releases` and `/var/www/sabzicart/shared`.

Configure `/etc/nginx/sites-available/sabzicart` from `deploy/nginx/sabzicart`, replacing the example domain with the domain you have pointed to the APP EC2. If you are testing by public IP before setting up DNS, configure the Nginx `server_name` to match that IP (or configure this site as the default server) and set GitHub's `APP_HOST` secret to the same host header. The Nginx root must be `/var/www/sabzicart/current/public`. Enable the site and validate with `sudo nginx -t`. Obtain and configure HTTPS separately with Certbot after DNS points to the server.

The deployment script reloads Nginx and PHP-FPM using sudo. Create `/etc/sudoers.d/sabzicart-deploy` via `visudo` with narrowly scoped permission:

```text
deploy ALL=(root) NOPASSWD: /usr/bin/systemctl reload php8.3-fpm, /usr/bin/systemctl reload nginx
```

Validate with `sudo visudo -cf /etc/sudoers.d/sabzicart-deploy`. Do not grant unrestricted passwordless sudo.

### Prepare the separate Database EC2

Install MySQL 8.0, configure `bind-address` to the DB VM private IP, create database/user using the SQL examples under `deploy/mysql/`, and allow TCP 3306 only from the APP VM's security group/private IP. Test from the APP EC2:

```bash
mysql -h DB_PRIVATE_IP -P 3306 -u sabzicart_app -p sabzicart
```

The application DB account needs DML privileges; migrations also need DDL privileges. For a hardened production system, use a separate migration identity with DDL grants and keep the runtime account restricted to required DML.

## GitHub Actions deployment

The workflow is `.github/workflows/deploy.yml`. It:
1. Runs on push to `main` or manual dispatch.
2. Uses a GitHub-hosted Ubuntu 24.04 runner and PHP 8.3.
3. Installs locked Composer dependencies and runs tests against SQLite.
4. Creates a release archive without `.env`, `.git`, `vendor`, and runtime storage.
5. Uploads the archive to the APP EC2 over SSH/SCP.
6. Calls `deploy/deploy-release.sh` from the newly uploaded release to install dependencies, cache Laravel config/routes/views, migrate, activate the release and perform an HTTP health check.

### Before the first workflow run

Run `composer install` on your development machine and commit the generated `composer.lock`. CI deliberately fails if the lock file is missing. `composer.lock` records the exact dependency versions; do not commit `.env` or server credentials.

Create a GitHub Environment named `production` and add these secrets:

| Secret | Value |
|---|---|
| `DEPLOY_HOST` | Public IP / DNS name of the APP EC2 reachable by the runner |
| `DEPLOY_USER` | `deploy` |
| `DEPLOY_SSH_PRIVATE_KEY` | Dedicated private key whose public half is in deploy's `authorized_keys` |
| `DEPLOY_KNOWN_HOSTS` | Verified SSH host-key line for APP EC2 |
| `APP_HOST` | Domain in Nginx `server_name`; use `_` only if Nginx is configured as default server |

Verify the EC2 host fingerprint out-of-band before adding `DEPLOY_KNOWN_HOSTS`. Do not use `StrictHostKeyChecking=no`. GitHub-hosted runner IP ranges can change; do not permanently open SSH to `0.0.0.0/0`. For stronger AWS production deployment, migrate the transport to GitHub OIDC + S3 + Systems Manager (SSM), or use a self-hosted runner inside the VPC. The included workflow preserves the existing SSH/SCP approach.

Pin third-party GitHub Actions to reviewed full commit SHAs before using this pipeline for production.

## Deploying this upgrade to an already-running SabziCart

1. Take and verify a MySQL backup. Also back up `/var/www/sabzicart/shared/storage` because it contains uploaded product photos.
2. Merge/push this project to your repository's `main` branch after adding `composer.lock`.
3. Confirm the APP EC2 `shared/.env` has the correct `DB_HOST` (the DB EC2 private IP), credentials, fixed `APP_KEY`, `FILESYSTEM_DISK=public`, `APP_URL`, and `APP_DEBUG=false`.
4. Confirm the deployment script, Nginx config, deploy SSH key and GitHub `production` secrets are configured.
5. Run the GitHub Actions workflow. It executes additive `php artisan migrate --force`; it does not drop tables or delete existing rows.
6. After successful deployment, run the demo seeder once from the active release:

```bash
cd /var/www/sabzicart/current
php artisan db:seed --force
```

The seeder uses `updateOrCreate` with stable slugs and only creates/updates the six supplied demo products and three categories. Review its effects before running on a live catalogue. It will update those demo slugs to the sample seed values, so do not run it if you have customized the products using those same slugs.

7. Create/promote the first administrator using the APP EC2 terminal (SSM or SSH):

```bash
cd /var/www/sabzicart/current
php artisan sabzicart:make-admin admin@your-domain.example
```

Use a real mailbox you control. The command prompts for a name/password if the user does not exist, or asks for confirmation if the account already exists.
8. Sign in at `/login`, open `/admin`, create/update categories and products, and upload real JPEG/PNG/WebP product images. Uploaded images persist in shared storage across releases.

**Never run `php artisan migrate:fresh` or `db:wipe` on the deployed database.** The included deploy process uses `migrate --force` only.

## Image storage

- Bundled product artwork is original local SVG under `database/seeders/product-images/` and `public/images/`; the seeder copies SVGs into `storage/app/public/products/`.
- Admin uploads accept JPEG/PNG/WebP up to 3 MB and save to the Laravel public disk.
- The deploy script symlinks each release's `storage` folder to `/var/www/sabzicart/shared/storage`, then runs `storage:link`. This keeps uploaded images persistent when release directories are rotated.
- Back up shared storage in addition to MySQL. Database backups do not include uploaded image files.

## Security and production checklist

- `APP_DEBUG=false` and a persistent random `APP_KEY` on production.
- HTTPS enabled; cookies secure; correct `APP_URL` and trusted proxy handling if behind a load balancer.
- Admin account uses a unique strong password; public registration cannot assign admin privileges.
- DB private subnet; SG inbound MySQL only from APP SG; no public DB IP.
- SSH restricted; use GitHub Environment protection rules and verified host keys; prefer OIDC/SSM for hardened AWS deployments.
- Back up MySQL and uploaded storage to a separate failure domain; encrypt, monitor and test restores.
- Review order retention/privacy, delivery fees, inventory restoration on cancellation, email notifications, payment processing and local legal requirements before accepting real customer orders.

## Validation notes

This source package is syntax-checked and includes automated feature tests. The full PHPUnit suite must be run after dependencies are installed (`composer install && php artisan test`). This build environment does not bundle `vendor/` or a generated `composer.lock`; create and commit `composer.lock` from a trusted local Composer 2 installation before CI deployment.
