# AGENTS.md

This is a Laravel 13 application (PHP 8.4+) that demonstrates `damienharper/auditor-laravel`: every change of the
blog models is recorded in an audit trail. Check `composer.json` before you assume that a package is installed.

## Commands

```bash
composer setup                           # install, .env, key, migrate:fresh --seed, viewer assets
php artisan serve                        # http://localhost:8000
php artisan test                         # PHPUnit feature and unit tests
php artisan test --filter=AuditTrailTest # one test class
vendor/bin/pint                          # code style (Laravel preset); CI runs pint --test
```

## Auditing rules of this application

- Audited models carry `#[DH\Auditor\Attribute\Auditable]` and live in `app/Models` (discovered by auditor-laravel);
  options (roles, roots…) go in `config/auditor.php`.
- Auditing relies on Eloquent model events: never seed or write with `WithoutModelEvents`, `saveQuietly()`, query
  builder updates/deletes or `ON DELETE` database actions on audited tables. Delete dependent models with Eloquent
  (see the `deleting` events of `Post`, `Author` and `Tag`).
- Many-to-many changes are audited only through a custom pivot model (`->using(PostTag::class)`), whose model events
  `attach()`, `detach()` and `sync()` then fire.
- One database transaction is one action of the audit trail: group the changes of one user action in
  `DB::transaction()`.
- The audit tables are created after `php artisan migrate` (option `update_schema_on_migrate`), not by migrations.
- In tests, use `RefreshDatabase` and the `InteractsWithAudits` trait (`assertAuditCount()`,
  `assertAuditFieldChanged()`, `getAuditEntries()`); reading histories (`auditHistory()`) needs a signed-in user,
  as the models set a `view` role (gate `view-audits`).
