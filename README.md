# Restaurant Management Web

Laravel 12 application with a MySQL schema, Blade screens and transactional posting services. The WinForms application and its SQL Server database remain separate.

## Local setup

Requirements are PHP 8.2 or later, Composer 2 and MySQL 8. Enable PHP PDO MySQL, mbstring, OpenSSL, XML and the extensions required by Composer.

1. Create an empty MySQL database named `restaurant_web`.
2. Copy `.env.example` to `.env` if an environment file does not already exist. Set DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD for your MySQL instance.
3. Run the commands below from this directory.

```powershell
composer install
php artisan key:generate
php artisan migrate
php artisan restaurant:user
php artisan serve
```

Open http://127.0.0.1:8000. The user command prompts for a name, email and password. No demonstration login is preconfigured.

## Implemented workflows

- Dashboard and responsive navigation
- Products, categories, units, brands, locations, customers and suppliers
- Purchase and sales entry with line items, discounts, VAT, payments and printable invoices
- Stock movements, opening balances, damage, production and bill of materials
- Kitchen tickets and status updates
- Customer and supplier statements and collections
- Income, expense, bank and asset entries
- Employees, departments, designations and employee ledger
- Reservations, reservation settings, company information and set menus
- Date-filtered reports and CSV export

Posting uses database transactions and a locked number counter. Document forms include a request identifier to reduce duplicate submissions. Quantities use three decimal places and monetary database fields use two.

## Scope and migration

The application has passed the included automated suite on SQLite and an isolated MySQL 8.4.13 instance. Full WinForms feature parity has not been established. In particular, existing Crystal Reports layouts, the detailed profit reports, desktop permission matrix, payment instrument details, bank reconciliation rules, historical edits and all specialized production and asset workflows need further mapping and acceptance testing.

A staging migration has been completed. The private bundle at `storage/app/private/restaurant-migration-bundle.zip` contains a MySQL dump and product images. See [the migration report](docs/migration-report.md) for counts, mapping decisions and open exceptions. The desktop database remains unchanged and the two databases are independent.

Review posting conventions, VAT rounding, recipe units and cash sales with restaurant staff. The web application currently requires a customer for unpaid sales. Product stock balances are aggregated across locations. Production on a sale consumes its recipe immediately.

## Testing

```powershell
php artisan test
```

The default test configuration uses in-memory SQLite. The suite was also run against an isolated MySQL 8.4.13 database. The included concurrent MySQL sales test passed. Before rollout, also test ingredient consumption, counter locking and decimal rounding under your workload. Validate real printer output and compare representative transactions with the desktop application.

## Deployment

Use a PHP web server configured with the Laravel `public` directory as its document root. Install production dependencies with `composer install --no-dev --optimize-autoloader`. Configure environment-specific MySQL settings and an application key. Set APP_ENV to production and APP_DEBUG to false. Back up the database before running `php artisan migrate --force`. Ensure the PHP process can write to storage and bootstrap/cache. Run `php artisan config:cache` and `php artisan view:cache` after configuration.

Use a staging database first. Arrange scheduled database backups and test restoration. Rollback of a release should include a compatible code version and a tested database recovery plan. Keep the desktop system in service until reconciliation and staff acceptance are complete.

## Master data import

Export CSV files using the web field names. Include a stable `legacy_id` column. For reference fields, supply the source ID of the referenced record. Import referenced modules first.

For example, a categories file can contain

    legacy_id,name,sales_category
    12,Drinks,1

Run a validation pass before applying the import.

    php artisan restaurant:import categories categories.csv
    php artisan restaurant:import categories categories.csv --apply

The default mode rolls back all inserts. Applied imports keep a legacy ID map and skip previously imported IDs. Referenced module names and fields are defined in config/modules.json. The importer supports master data only. Historical transactions require a separate, reviewed mapping.

For the full desktop snapshot, run `tools/export-legacy.ps1` from the workspace, then migrate an empty MySQL database named `restaurant_migration`. Run `php artisan restaurant:legacy-import storage/app/private/legacy-snapshot` for a rollback-only preview. Add `--apply` to commit to the empty staging database, then run `php artisan restaurant:legacy-enrich`. The export includes business records and images. Keep the snapshot and bundle private.

The staging snapshot contains no migrated login accounts. Create workspace users separately with `php artisan restaurant:user`. The archive and migration-review screens are available in the web navigation.

## Reconciliation

    php artisan restaurant:check

This read-only command reports negative balances and selected missing references or postings. A nonzero exit code indicates exceptions. It does not establish full accounting reconciliation.

## Release gate

Before live use, complete a staging import, reconcile opening stock and party balances, compare representative desktop transactions and confirm report totals with staff. Exercise concurrent sales and purchases on MySQL, receipt printing, returns and failure recovery. Historical data has been staged with open reconciliation exceptions. Desktop permission mapping, specialized workflows and Crystal Reports parity remain open. Do not switch production operations until these are resolved.
## Concurrent MySQL test

The isolated MySQL concurrency script requires a migrated MySQL database named exactly `restaurant_test`. Configure the connection with environment variables, then run `php tests/mysql_concurrency.php`. It inserts test fixtures and launches 12 simultaneous sales against 10 units of stock. Never point it at a production database.

The isolated MySQL test produced 10 committed sales, 2 insufficient-stock rejections and zero remaining units. Opening balances can be posted from each party ledger. Entertainment entries follow the observed desktop path without stock or ledger posting.

