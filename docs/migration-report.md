# Desktop migration report

## Result

A read-only SQL Server export was imported into a separate MySQL 8.4 staging database named `restaurant_migration`. The SQL Server database and WinForms files were not changed. The temporary MySQL server has been stopped.

The private [migration bundle](../storage/app/private/restaurant-migration-bundle.zip) contains `restaurant_migration.sql` and `legacy-media/`. It contains business and personal data. Store it privately.

## Counts

| Dataset | Source | Staging |
|---|---:|---:|
| Archived business rows | 2,434 | 2,434 |
| Sales headers | 208 | 208 |
| Purchase headers | 66 | 66 |
| Stock movements | 863 | 863 |
| Customer ledger | 346 | 342 |
| Supplier ledger | 156 | 156 |
| Kitchen order rows | 276 | 276 |
| Bank reconciliation rows | 22 | 22 |
| Production cost rows | 38 | 38 |

The export includes 49 business tables. Login and permission tables were excluded. Create web accounts separately.

Stock quantity totals 21,276.530 in both systems. Row-level comparison found no changed mapped stock quantities. Ten products have negative balances in the source. Of 863 stock rows, 613 were assigned a location. Location-level balances still need staff verification.

## Mapping decisions

- Original rows are preserved in `legacy_archive`, including fields and images without a web equivalent.
- Master records retain source IDs in `legacy_id_maps`.
- Historical documents use `LEG-S-<SalesID>` or `LEG-P-<PurchaseID>` because source invoice numbers contain duplicates and blanks. The source invoice number is retained as a reference.
- Stock rows are imported individually. A document link and line are created only when the source invoice number identifies one document of the expected type. Review links against parties and dates.
- A unique invoice and party match linked 302 ledger entries to documents.
- 102 readable product images were restored. Other binary fields remain in the archive.
- Bank book entries and production costs have dedicated screens.

## Open exceptions

The import recorded 162 review items.

| Reason | Count |
|---|---:|
| No matching document for a stock movement | 140 |
| Ambiguous duplicate invoice for a stock movement | 17 |
| Missing party or date on a ledger row | 4 |
| Missing document party mapping | 1 |

The four unmapped customer ledger rows remain in the archive and are excluded from operational totals. Source customer debits and credits total 198,526.75 and 196,027.75 respectively. Mapped totals are 196,790.25 and 194,291.25. Supplier totals are 314,675.50 and 295,126.20 in both systems.

Use **Migration review** to inspect the source and record notes. Where supported, explicitly link a historical movement or supply the original party and date. Saving a note alone does not change postings. Use **Desktop archive** to inspect original fields. Some historical documents have no linked lines. Do not invent missing lines.

## Restore to staging

1. Create an empty MySQL database and import `restaurant_migration.sql` from the bundle.
2. Extract `legacy-media/` under `storage/app/private/`.
3. Configure the Laravel database connection for the restored database.
4. Run `php artisan migrate` to apply any subsequent migrations.
5. Create a workspace user with `php artisan restaurant:user`.
6. Run `php artisan restaurant:check` and `php artisan restaurant:reconcile-legacy --strict`, then review the migration screen.

Restore only into an empty staging database. The original SQL Server system is unaffected.

## Verification and acceptance

The application test suite passed on MySQL 8.4 and SQLite. A concurrent MySQL test committed ten sales and rejected two for insufficient stock against ten available units.

Purchase returns use proportional discount allocation. Verify this convention with staff. Bank CSV imports support statement matching and unmatching. Matching does not automatically post financial entries.

Exact Crystal Reports layouts, desktop account and permission migration, some specialized edits and legacy fields remain outside verified parity. Compare representative invoices, stock by location, ledgers, bank books and profit reports with staff before live use. No production deployment or ongoing synchronization has been enabled.
