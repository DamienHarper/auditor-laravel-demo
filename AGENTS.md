# AGENTS.md

This is a Laravel 13 application (PHP 8.4+) that demonstrates `damienharper/auditor-laravel`: every change of the
blog models is recorded in an audit trail. Check `composer.json` before you assume that a package is installed.

## Commands

```bash
composer setup                           # install, .env, keys, migrate:fresh --seed, viewer assets
composer dev                             # php artisan serve: http://localhost:8000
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
- `Post` alone also audits the statements that fire no model event (`'direct_queries' => 'audit'` in
  `config/auditor.php`), for `Author::archivePublishedPosts()`: keep the rule above for the other models.
- `App\Assistant\EditorialAssistant` stands in for an AI agent: each of its tools runs in a `BlameContext::agent()`
  context and in its own transaction. The gate `revertAudit` opens the revert of an action in the viewer.
- Many-to-many changes are audited only through a custom pivot model (`->using(PostTag::class)`), whose model events
  `attach()`, `detach()` and `sync()` then fire.
- One database transaction is one action of the audit trail: group the changes of one user action in
  `DB::transaction()`.
- Line breaks are stored as `\n`: the `NormalizeLineEndings` middleware (`web` group, `bootstrap/app.php`) rewrites
  the `\r\n` that browsers submit for a `<textarea>`, so that saving a form without editing its text does not record
  a line-break-only change (passwords are left as submitted).
- The audit tables are created after `php artisan migrate` (option `update_schema_on_migrate`), not by migrations.
- The audit tables are hash chains (`integrity` in `config/auditor.php`): a write to them in SQL is reported by
  `audit:verify` as a violation (a modified, inserted, deleted or reordered entry; `app:audit:tamper` shows a modified
  one). `DatabaseSeeder` seals and verifies them
  with `AUDITOR_INTEGRITY_SIGNING_KEY`, written to `.env` by `composer integrity-key`.
- In tests, use `RefreshDatabase` and the `InteractsWithAudits` trait (`assertAuditCount()`,
  `assertAuditFieldChanged()`, `getAuditEntries()`); reading histories (`auditHistory()`) needs a signed-in user,
  as the models set a `view` role (gate `viewAudit`).

## Pages

- No front-end build (no Vite, no npm): Blade views in `resources/views`, a plain stylesheet `public/css/demo.css`
  and script `public/js/demo.js` (no inline script). A page that shows audits passes `audit-styles` to the layout
  (`<x-layouts.app audit-styles>`), which loads the stylesheet of the viewer (`public/vendor/auditor/app.css`).
- Histories: `<x-audit-history :model="…" title="…" />` wraps `<x-auditor::history>` (details for the
  `viewAuditDetails` gate) and invites guests to sign in; `<x-last-changes :model="…" :fields="[…]" />` reads
  `ViewerHelpers::lastChanges()`.
- Phrases and labels of the histories: `lang/vendor/auditor/en/history.php` and `fields.php` (ICU MessageFormat,
  flat keys `FQCN.kind`, `FQCN.attribute.kind`, `FQCN.attribute`).
- A form that changes several models runs them in one `DB::transaction()` (see `PostController`).
- `/history` (`AuditHistoryController`, `routes/audit.php`, loaded by `bootstrap/app.php` with the access log
  before the `web` group so that refused requests are logged too): the audit tables merged into a `RootQuery` read by whole transactions with a
  cursor, rows rendered with the `auditor::history.row` view of auditor-laravel inside a `data-dh-auditor-history`
  element (the scope of the viewer stylesheet).
- The filters of `/history` (`App\Audit\JournalFilters`, query string; a value is searched as typed, so `TrimStrings`
  skips `/history` in `bootstrap/app.php`) narrow the journal with the filters of the Eloquent reader and its counts
  (first page only) with the same filters as an `EntryCriteria`.
- The access log of the viewer and of the export goes to the `auditor` log channel (`config/logging.php`).
- "Act as" (`App\Auth\Impersonation`, gate `impersonate`): the session keeps the administrator, whom the
  `impersonator_resolver` of `config/auditor.php` hands to auditor; no impersonation while one is running.
- MCP server (`mcp` in `config/auditor.php`): `audit:mcp` over stdio (`.mcp.json`) and `/audit/mcp` behind the
  `sanctum` guard (tokens of `php artisan app:mcp-token`, gate `readAuditWithMcp`).
