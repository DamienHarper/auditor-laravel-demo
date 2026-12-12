# auditor-laravel Demo

A demo application showcasing **[damienharper/auditor-laravel](https://github.com/DamienHarper/auditor-laravel)**
with Laravel 13: a small blog whose every change is recorded in an audit trail. It is the Laravel counterpart of
[auditor-bundle-demo](https://github.com/DamienHarper/auditor-bundle-demo).

## Stack

- PHP 8.4+ (with `ext-intl`) / Laravel 13
- auditor `^5.1`, auditor-eloquent-provider `^1.0`, auditor-laravel `^1.0`
- SQLite (single file, `database/database.sqlite`)

## Quick Start

```bash
composer setup     # install, .env, application key, database, demo data, viewer assets
php artisan serve
```

`composer setup` runs `php artisan migrate:fresh --seed`: the audit tables (and the `audit_root` index of the audit
roots) are created by auditor-laravel right after the migrations, then `DatabaseSeeder` loads the demo data. Run it
again to start over.

## Audited Models

- `Author`: name, email, bio
- `Post`: title, body, excerpt, status (`PostStatus` enum), author and co-author (`belongsTo`), tags
  (`belongsToMany` through the `PostTag` pivot model); root: `author`
- `Comment`: body, author_name, post (`belongsTo`); roots: `post`, `post.author`
- `Tag`: name, color (`#[DiffLabel]`)

The models are marked `#[Auditable]` and found by the discovery of auditor-laravel (`app/Models`).
`created_at` and `updated_at` are ignored by the global `ignored_columns` option of `config/auditor.php` (Eloquent sets
them after the events that record inserts and updates, but the last values of a deleted model would hold them).

`User` is **not audited** (no `#[Auditable]` attribute).

Deleting a post deletes its comments and untags it, deleting an author unlinks their posts, deleting a tag untags its
posts: the models do it with Eloquent (`deleting` events), not with `ON DELETE` actions of the database, which fire no
model event and would leave the audit trail incomplete.

## Demo Data

`DatabaseSeeder` loads 16 lots, each in its own `DB::transaction()`, so each gets its own transaction (and action) in
the audit trail:

| Lot | Content | Audit Events |
|-----|---------|--------------|
| **0** | 15 tags created with auditing disabled, then snapshotted (`audit:snapshot`) | `insert ×15` flagged as snapshot |
| **1** | 3 users (not audited), 15 authors | `insert ×15` |
| **2–3** | 60 draft posts | `insert ×60` |
| **4** | Main author on every post | `update ×60` |
| **5–6** | 2–4 tags per post | `associate` |
| **7–8** | ~200 comments | `insert` |
| **9** | ~100 comments imported in an `import` blame context | `insert`, `via: import` |
| **10** | 40 posts published, with a summary | `update ×40` |
| **11** | Author bios | `update ×15` |
| **12** | Co-authors, body revisions | `update ×30` |
| **13** | Title revisions | `update ×15` |
| **14** | Tags removed, comments deleted | `dissociate`, `remove` |
| **15** | 5 posts archived, a tag colour changed | `update ×6` |

The changes are blamed on the Artisan command that runs the seeder (`migrate:fresh`), with the `console` blame
context; the users of the demo all have the password `password`.

## Tests

```bash
composer test          # php artisan test
vendor/bin/pint        # code style
```

The tests assert what the audit trail records with the `InteractsWithAudits` trait of auditor-laravel.
