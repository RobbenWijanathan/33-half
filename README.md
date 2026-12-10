# 33½ Records

A Laravel vinyl store and trade-in platform with 90 records, branded merchandise, customer accounts, pickup/delivery checkout, store credit, and an admin dashboard.

Built with PHP 8.2+, Laravel 12, MySQL, Blade, local Bootstrap 5.3.9, and small vanilla JavaScript modules compiled with Vite.

[Project presentation](docs/presentation.pptx)

## Run locally

Start MySQL, create a database named `33-half`, and configure its credentials in `.env`. For a new installation:

```sh
composer install
npm ci
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan user:admin
php artisan serve
```

On Windows PowerShell, use `Copy-Item .env.example .env` instead of `cp` if needed. Use PHP 8.2+ on your PATH, or XAMPP's `C:\xampp\php\php.exe`. Open [the website](http://127.0.0.1:8000) with `APP_URL=http://127.0.0.1:8000`. For live CSS/JavaScript editing, run `npm run dev` in another terminal.

For an existing installation, keep your `.env` and database. Run `composer install`, `npm ci`, `php artisan migrate`, and `npm run build`. `php artisan db:seed` adds missing catalog items without resetting existing stock, prices, account passwords, or catalog edits. Use `migrate:fresh --seed` only for a disposable database: it drops existing tables.

### XAMPP Apache

To use [localhost/33-half](http://localhost/33-half/), start Apache and MySQL. Set `APP_URL=http://localhost/33-half`, add these directives to `apache/conf/extra/httpd-vhosts.conf`, replace both paths with your project's absolute `public` directory, and restart Apache:

```apache
Alias /33-half "C:/path/to/33-half/public"
<Directory "C:/path/to/33-half/public">
    Options FollowSymLinks
    AllowOverride All
    Require local
</Directory>
```

## Accounts

Guests can browse the store. Cart, checkout, quotes, orders, and account pages require sign-in. Create or promote an admin with `php artisan user:admin`; the command requests credentials and confirms promotion. Admins can open `/admin` from the profile menu.

Local seeding can also create development accounts using these `.env` settings:

```dotenv
DEV_ADMIN_NAME="Store Admin"
DEV_ADMIN_EMAIL=your-local-admin@example.test
DEV_ADMIN_PASSWORD=
SEED_DEMO_DATA=true
DEMO_USER_PASSWORD=
```

Choose passwords with at least eight characters, letters, and numbers. The configured admin is created only in `APP_ENV=local`; existing accounts are never silently promoted or given a new password. With `SEED_DEMO_DATA=true` and a demo password, local seeding creates `maya@33half.test`, `adi@33half.test`, and `nadia@33half.test`, plus sample orders, trade-ins, addresses, credits, and tote variants. Repeat seeding does not duplicate transactions. Development accounts and transactions are excluded from production seeding.

## Features and workflows

- Browse, search, and instantly filter/sort records and merchandise. Filter choices stay in the URL. Record details explain record/sleeve grades and include an image gallery and available audio previews.
- Explore genre, artist, and curated crates with a horizontal carousel. Use swipe, mouse wheel, cover selection, buttons, or arrow keys. The active cover controls the caption, details, and record link.
- Switch between IDR/USD display and light/dark themes. Currency is saved in the session; the theme follows the system until a preference is saved in `localStorage`.
- Signed-in carts persist across sessions. Checkout rechecks prices, variants, stock, and available credit, then reserves stock and applies credit in one database transaction.
- Admins manage products, variants, crates, users, orders, trade-ins, and the audit log. Archiving preserves historical records and artwork.

Payments use a manual workflow. Customers cannot mark orders paid; an admin verifies payment before fulfillment. Credit-only orders are marked paid by the server.

| Workflow | Status sequence |
| --- | --- |
| Pickup | Pending → Confirmed → Ready for Pickup → Picked Up |
| Delivery | Pending → Confirmed → Processing → Shipped → Out for Delivery → Delivered |
| Trade-in | Pending Review → Offer Sent → Accepted/Declined → Waiting for Delivery → Delivered → Inspection → Completed |

Trade-in customers choose an available cash/credit offer and delivery/drop-off. Store credit is issued only after completed inspection. Cash payouts are manual and require a completion note. Cancellation/refund before dispatch or pickup restores stock and applied credit once; refunds also require the admin's manual payment return reference. Returns after dispatch are outside this workflow.

Configure `STOREFRONT_DELIVERY_FEE`, `STOREFRONT_PICKUP_LOCATION`, `STOREFRONT_PICKUP_INSTRUCTIONS`, and `STOREFRONT_PAYMENT_INSTRUCTIONS` for the store. Delivery is flat-rate and tracking is entered by an admin. `STOREFRONT_IDR_PER_USD` sets the display conversion rate (default: 16,000); financial calculations use whole IDR integers. There is no payment gateway or carrier API.

Quote photos are private and accessible only to their owner or an admin. Catalog uploads use `storage/app/public`. Password resets use expiring, single-use tokens. `MAIL_MAILER=log` writes reset links to `storage/logs/laravel.log`; configure SMTP and a correct `APP_URL` for real email. Quote uploads allow six photos of up to 10 MB each. Apache limits are configured in `public/.htaccess`; for `artisan serve`, set `upload_max_filesize=10M` and `post_max_size=64M` in PHP.

## Project structure

| Folder | Contents |
| --- | --- |
| `app/Http` | Controllers, validation requests, and middleware |
| `app/Models`, `app/Policies`, `app/Support` | Eloquent relationships, permissions, grades, currency, and genre normalization |
| `database` | Migrations, seeders, factories, and the 90-record dataset |
| `resources/views` | Storefront, account, authentication, admin, and shared Blade templates |
| `resources/css`, `resources/js` | Theme, responsive styles, and browser interactions |
| `public/assets/bootstrap` | Bootstrap stylesheet and JavaScript bundle |
| `public/images` | Album covers, brand icon, merchandise photos, store photos, and fallback artwork |
| `routes`, `config` | Web/console routes and Laravel settings |
| `storage` | Runtime cache, logs, and public/private uploads |
| `tests` | Feature tests and the upload fixture |
| `docs` | Final presentation and screenshots |

Keep `.env`, `vendor`, `node_modules`, generated builds, caches, logs, and uploads out of Git; `.gitignore` covers them. Keep both dependency lockfiles. Dependencies and frontend builds are recreated with the commands above.

## Data

Products share a table using `product_type`; artists and genres are many-to-many, and labels are one-to-many. Merchandise variants have independent prices and stock. Orders preserve item, address, and price snapshots, payments, and status histories. Quotes store offers, photos, and progress history. Credit history is append-only. Transactions, row locks, checkout tokens, and unique credit references prevent duplicate orders and credit changes. The last active admin cannot be deactivated or demoted.

`database/data/albums.json` follows a [May 2026 Rate Your Music chart snapshot](https://www.jetpunk.com/user-quizzes/2747014/100-best-albums-of-all-time). It retains artwork/source links, short paraphrased Wikipedia descriptions, genres, and available Apple audio previews. Covers and alternate sleeves are cached locally. Prices, stock, grades, and preorder flags are sample store data. Merchandise photos are in `public/images/merchandise`.

## Production updates

Use HTTPS, `APP_ENV=production`, `APP_DEBUG=false`, and production database/mail credentials. Deploying code does not automatically rerun seeders against an existing database. On Railway, keep this in the application service's pre-deploy command alongside other required setup:

```sh
php artisan migrate --force && php artisan db:seed --class=CatalogSeeder --force
```

Run it inside the deployed application environment; local seeding only changes the local database. The merchandise-image migration and `CatalogSeeder` upgrade the original mockup references while preserving custom images, archived products, prices, stock, orders, users, and credits. Never run `migrate:fresh` on production.

## Verification

```sh
php artisan test
npm run build
php artisan view:cache
```

The tests use SQLite in memory and cover authentication, permissions, admin CRUD/uploads, merchandise variants, carts, checkout, stock limits, order snapshots, pickup/delivery tracking, trade-in transitions, and one-time credit changes. Run `php artisan optimize:clear` after changing local configuration or clearing compiled views.

## Screenshots

These existing screenshots show the main layouts; some storefront images predate the account and checkout update.

| Admin overview | Customer account |
| --- | --- |
| [![Admin overview](docs/screenshots/12-admin-overview.jpg)](docs/screenshots/12-admin-overview.jpg) | [![Customer account](docs/screenshots/13-customer-account.jpg)](docs/screenshots/13-customer-account.jpg) |

| Home | About |
| --- | --- |
| [![Homepage](docs/screenshots/01-home.jpg)](docs/screenshots/01-home.jpg) | [![About page](docs/screenshots/10-about.jpg)](docs/screenshots/10-about.jpg) |

| Vinyl catalog | Crates |
| --- | --- |
| [![Filtered vinyl catalog](docs/screenshots/02-vinyl-catalog.jpg)](docs/screenshots/02-vinyl-catalog.jpg) | [![Crate directory](docs/screenshots/03-crates.jpg)](docs/screenshots/03-crates.jpg) |

| Crate Digging in dark mode | Record detail |
| --- | --- |
| [![Dark mode carousel](docs/screenshots/04-crate-digging-dark.jpg)](docs/screenshots/04-crate-digging-dark.jpg) | [![Record detail and gallery](docs/screenshots/05-record-detail.jpg)](docs/screenshots/05-record-detail.jpg) |

<a href="docs/screenshots/11-mobile-home.jpg"><img src="docs/screenshots/11-mobile-home.jpg" alt="Mobile storefront" width="280"></a>
