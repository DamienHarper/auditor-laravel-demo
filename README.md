# auditor-laravel Demo

A demo application showcasing **[damienharper/auditor-laravel](https://github.com/DamienHarper/auditor-laravel)**
with Laravel 13: a small blog whose every change is recorded in an audit trail. It is the Laravel counterpart of
[auditor-bundle-demo](https://github.com/DamienHarper/auditor-bundle-demo).

## Stack

- PHP 8.4+ (with `ext-intl`) / Laravel 13
- auditor `^5.4`, auditor-eloquent-provider `^1.4`, auditor-laravel `^1.4`, auditor-mcp `^1.2`
- SQLite (single file, `database/database.sqlite`)

## Quick Start

```bash
composer setup     # install, .env, application and integrity keys, database, demo data, viewer assets
composer dev       # php artisan serve: http://localhost:8000
```

Sign in with one of the demo users (password: `password`) to read the audit trail:

| User | Email | Sees |
|------|-------|------|
| Admin | `admin@blog.com` | histories, last changes, `/history` and the viewer, with the technical details of the actions; reverts an action; acts as another user; MCP |
| Editor | `editor@blog.com` | histories, last changes, `/history` and the viewer; MCP |
| Viewer | `viewer@blog.com` | histories, last changes, `/history` and the viewer |

The blog itself is open to guests, whose changes are recorded without a user.

`composer setup` runs `php artisan migrate:fresh --seed`: the audit tables (and the `audit_root` index of the audit
roots) are created by auditor-laravel right after the migrations, then `DatabaseSeeder` loads the demo data. Run it
again to start over.

If a change does not show up in the audit trail, `php artisan audit:doctor` checks the setup and says what is wrong.

To see how the viewer reads large audit tables, add comments by batches (one action per batch):

```bash
php artisan app:audit:volume 100000
```

## Audited Models

- `Author`: name, email (`#[Mask(field: 'email')]`), bio
- `Post`: title, body, excerpt, status (`PostStatus` enum), author and co-author (`belongsTo`), tags
  (`belongsToMany` through the `PostTag` pivot model); root: `author`
- `Comment`: body, author_name, post (`belongsTo`); roots: `post`, `post.author`
- `Tag`: name, color (`#[DiffLabel]`)

The models are marked `#[Auditable]` and found by the discovery of auditor-laravel (`app/Models`).
`created_at` and `updated_at` are ignored by the global `ignored_columns` option of `config/auditor.php` (Eloquent sets
them after the events that record inserts and updates, but the last values of a deleted model would hold them).
A single model ignores a field with `#[Ignore(field: 'views')]` on its class: the attributes of a model are not PHP
properties, so `#[Ignore]` and `#[Mask]` name their field on the class.

`User` is **not audited** (no `#[Auditable]` attribute).

Deleting a post deletes its comments and untags it, deleting an author unlinks their posts, deleting a tag untags its
posts: the models do it with Eloquent (`deleting` events), not with `ON DELETE` actions of the database, which fire no
model event and would leave the audit trail incomplete.

## What the demo shows

| Feature | Where |
|---|---|
| **Audit roots**: `#[AuditRoot('author')]` on `Post`, `#[AuditRoot('post')]` and `#[AuditRoot('post.author')]` on `Comment` | The history of a post includes its comments; the history of an author includes their posts and the comments on them |
| **`<x-auditor::history>`**: the history of a model in the pages of the application, told as phrases (wrapped in `<x-audit-history>`) | `/posts/{id}`, `/authors/{id}` |
| **Last change of a field**: `ViewerHelpers::lastChanges()`, `fieldLabel()` (wrapped in `<x-last-changes>`) | "Last changes" card of `/posts/{id}` and `/authors/{id}` |
| **Phrases and labels**: `lang/vendor/auditor/en/history.php`, `lang/vendor/auditor/en/fields.php` | "moved “…” from Published to Archived", "tagged “…” with php and laravel", "assigned Maria Santos as author", "Summary" for `excerpt` |
| **Enum values**: `Post::$status` is cast to a `PostStatus` enum implementing `TranslatableInterface` | Its label in the phrases ("Draft → Published") |
| **`#[DiffLabel]`**: `TagColorLabelResolver` on `Tag::$color`, `AuthorNameLabelResolver` on `Post::$author_id` and `$coauthor_id` | "changed Colour: Violet → Purple" instead of hex codes, author names instead of keys |
| **`entity_label_resolver`**: `App\Audit\EntityLabelResolver` | A comment is labelled "Jane Doe’s comment" in the diffs |
| **Blame**: the signed-in user in the pages, the Artisan command in the console, a `BlameContext('import', …)` in the seeder | "via import · Import batch #1" / "via console · migrate:fresh" badges |
| **Snapshot**: tags created with auditing disabled, then `php artisan audit:snapshot` | "recorded the initial state of 15 tags" in the viewer |
| **Anonymized IPs**: `anonymize_ip` in `config/auditor.php` | `127.0.0.0` in the technical details of an action |
| **Buffered writes**: `batch_size` `'auto'` (the default), the entries of a transaction written with multi-row `INSERT`s | Each lot of the seeder, each form submission |
| **One action per transaction**: the forms and the seeder lots run in `DB::transaction()`, deletions cascade with Eloquent in the same transaction | A post saved with its tags, a post deleted with its comments: one line each |
| **Custom journal**: the audit tables merged into a `RootQuery` (`fetchTransactions()`), `HistoryGrouper::byTransaction()` and the `HistoryRows` of the viewer | `/history`: one line per transaction across the four audit tables, filtered by model, with export links |
| **Filters on what an entry records** (auditor 5.2): origin, made by a guest or while acting as another user, value set, route (`App\Audit\JournalFilters`: filters of the Eloquent reader) | `/history?origin=console`, `?who=anonymous`, `?who=impersonated`, `?field=status&value=archived`, `?route=posts.update` |
| **Counts** (auditor 5.2): `AuditStatisticsInterface::count()` and `countActionsByDay()` on the same filters, as `EntryCriteria` | "Activity of the last 30 days" card of `/history` |
| **Impersonation**: the admin acts as another user ("Act as Editor", `App\Auth\Impersonation` in the session), handed to auditor by `impersonator_resolver` | "Acting as Editor User" in the navigation bar, the impersonator in the technical details |
| **Extra data**: `extra_data_provider` = `DH\AuditorLaravel\ExtraData\ExtraDataProvider`: the route of the request | `{"route": "posts.update"}` in the technical details of an action |
| **`#[Mask]`**: `Author` email: the change is recorded, not the addresses | "changed Email" with `***` in the diffs |
| **MCP server** (auditor-laravel 1.1, auditor-mcp): `mcp` in `config/auditor.php`: `audit:mcp` (stdio) and `/audit/mcp` (HTTP, Sanctum tokens of `app:mcp-token`) | An AI assistant answers "who archived this post?" from the audit trail, see [AI assistants](#ai-assistants-mcp) |
| **Verifiable integrity** (auditor 5.3): `integrity` in `config/auditor.php`: every audit table is a hash chain, sealed by signed checkpoints copied to `storage/app/private/audit-checkpoints.ndjson`; the seeder seals and verifies the tables, `app:audit:tamper` changes an entry | The "Integrity" section of `/audit`, the panel of `/audit/App-Models-Post`, the "Sealed" mark of the actions; see [Verifiable integrity](#verifiable-integrity) |
| **Read access**: `roles.view` (gate `viewAudit`) on every model in `config/auditor.php`, `ViewerHelpers::isViewable()` in the views; gate `viewAuditDetails` for the technical details | The post and author pages are public; their history and last changes are shown to signed-in users only, the details to the admin |
| **Access log**: `viewer.access_log`, channel `auditor` of `config/logging.php`, also on `/history` (`LogViewerAccess`) | Who read or exported the audit trail, in `storage/logs/auditor-*.log` |
| **Testing**: the `InteractsWithAudits` trait (`assertAuditCount()`, `assertAuditFieldChanged()`, `getAuditEntries()`) with `RefreshDatabase` | `tests/Feature` |
| **AI agents** (auditor 5.4): `BlameContext::agent()` in `App\Assistant\EditorialAssistant`, a fake agent: a script that calls no AI model | "Ask the assistant to publish" on a draft post, `/history?origin=agent`; see [AI agents and reverts](#ai-agents-and-reverts) |
| **Revert of an action** (auditor-laravel 1.4): `viewer.revert_ability` (gate `revertAudit`) | "Revert…" on `/audit/transaction/{id}`, as the admin; `audit:revert` |
| **Direct queries** (auditor-laravel 1.4): `'direct_queries' => 'audit'` on `Post`; `Author::archivePublishedPosts()` is one `UPDATE` of the query builder, which fires no model event | "Archive the published posts" on `/authors/{id}`: one entry per post, with the `SQL` badge |
| **Diagnostic** (auditor-laravel 1.4): `audit:doctor`, and the "Auditor" tab of Laravel Debugbar | `php artisan audit:doctor User` tells why `User` is not audited; the tab lists the writes of a request and why some are not audited |

## AI agents and reverts

> **The assistant of this demo is fake.** `App\Assistant\EditorialAssistant` is a plain PHP script: it calls no AI model
> and needs no API key. The summary it writes is the beginning of the post. Only the way its changes are recorded is
> real, and it is what an actual agent leaves in the audit trail.

It finishes draft posts with two tools, `write_summaries` and `publish_posts`. Each tool call is one action of the audit
trail, attributed to the agent on behalf of the signed-in user, and both carry the same run identifier. An application
that uses Laravel AI needs no such code: auditor-laravel opens the same context around the tools of its agents.

As the admin, open one of these actions in the viewer and press "Revert…": the page shows what would be put back, and
writes nothing until you confirm. The demo data holds a run on five posts, which one command reverts as a whole:

```bash
php artisan audit:revert --agent-run=0197c1f0-6f0e-7b1c-9a52-3f1f7f0f4a11 --dry-run   # what would be done
php artisan audit:revert --agent-run=0197c1f0-6f0e-7b1c-9a52-3f1f7f0f4a11
```

A revert is audited as any other change, so it can be reverted too. When a value was changed since the action, the
revert is refused, unless you choose to skip that value or to overwrite it (`--conflict`).

## Verifiable integrity

Every audit table of the demo is chained: each entry carries the hash of the one before it, written in the
transaction of the change. `DatabaseSeeder` then seals each table (`audit:checkpoint`: a checkpoint of its last entry,
signed with the `AUDITOR_INTEGRITY_SIGNING_KEY` that `composer setup` writes to `.env`, and appended to
`storage/app/private/audit-checkpoints.ndjson`) and verifies it against that file
(`audit:verify --anchor=storage/app/private/audit-checkpoints.ndjson`), which records the result. The viewer shows
that record: the "Integrity" section of `/audit`, the panel above the actions of each model, and the
"Sealed" mark of the actions the seal covers. Nothing is verified when a page loads.

To see a change found:

```bash
php artisan app:audit:tamper        # rewrites the author of an entry of posts_audit in SQL
php artisan audit:verify --anchor=storage/app/private/audit-checkpoints.ndjson   # "modified_entry", exit code 1, recorded
php artisan migrate:fresh --seed    # starts over
```

An existing `.env` gets its key from `composer integrity-key` (without it, the seeder leaves the tables unsealed);
`php artisan audit:integrity:keygen` prints a key pair, with the verify key to give to whoever verifies the tables.
`config/auditor.php` reads the scheduled seals and verifications and the RFC 3161 timestamps from the environment
(`AUDITOR_INTEGRITY_SCHEDULE`, `AUDITOR_INTEGRITY_VERIFY_SCHEDULE`, `AUDITOR_INTEGRITY_TIMESTAMP_AUTHORITIES`). See
[Integrity](https://damienharper.github.io/auditor-docs/auditor-laravel/maintenance/integrity).

## URLs

| URL | Description |
|-----|-------------|
| `/` | Blog homepage: published posts |
| `/posts` | All posts with CRUD |
| `/posts/{id}` | Post, its comments, its history (post + comments) and the last change of its fields |
| `/authors` | Authors with CRUD |
| `/authors/{id}` | Author, their posts, their history (author + posts + comments) and the last change of their fields |
| `/tags` | Tags with CRUD |
| `/login` | Login (`admin@blog.com` / `password`) |
| `/history` | **Custom audit journal**: one action per transaction, told as a phrase (login required) |
| `/audit` | **Audit viewer** of auditor-laravel (login required) |
| `/audit/App-Models-Post/{id}` | History of a post in the viewer |
| `/audit/transaction/{id}` | One action (ULID transaction) |
| `/audit/transaction/{id}/revert` | What reverting the action would write, then its confirmation (admin) |
| `/audit/user/{id}` | Per-user audit timeline |
| `/audit/App-Models-Post/{id}/revisions` | Pick two revisions to compare |
| `/audit/export?format=csv\|json\|ndjson` | Audit export (`entity`, `id`, `blame_id`, `from`, `to`, `anonymize`) |
| `/audit/mcp` | **MCP endpoint** (Streamable HTTP, Sanctum token of `app:mcp-token`) |

## AI assistants (MCP)

The read-only MCP server of auditor-mcp lets an AI assistant (Claude Code, Claude Desktop, an IDE…) read the audit
trail, as a user of the demo: the `view` roles of the models apply, `email` is never sent (`redacted_fields`), and it
cannot write anything.

**Locally (stdio).** `.mcp.json` declares the server for Claude Code, reading as the admin:

```bash
php artisan audit:mcp --user=admin@blog.com
```

**Over HTTP.** Give a user a Sanctum token, then point the client at `/audit/mcp`:

```bash
php artisan app:mcp-token editor@blog.com
```

```json
{
    "mcpServers": {
        "auditor-demo": {
            "type": "http",
            "url": "http://localhost:8000/audit/mcp",
            "headers": { "Authorization": "Bearer <token>" }
        }
    }
}
```

The `sanctum` guard authenticates the token (`mcp.http.guard`). Without a token the endpoint answers `401`, with the
token of the viewer `403` (`required_ability`: the `readAuditWithMcp` gate of `AppServiceProvider`).

Questions to try: "Who archived posts last?", "What did the import batch add?", "Which changes were made by guests?",
"What did the editorial assistant change?", "How many actions per day on the posts this month?", "What changed on author 3
between its creation and now?".

## Demo Data

`DatabaseSeeder` loads 19 lots, each in its own `DB::transaction()`, so each gets its own transaction (and action) in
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
| **16–17** | 5 drafts summarized, then published, by the editorial assistant (a script) for the editor | `update ×5` each, `via: agent` |
| **18** | The published posts of an author archived by one `UPDATE` of the query builder | `update ×3`, marked direct |

The changes are blamed on the Artisan command that runs the seeder (`migrate:fresh`, and `audit:snapshot` for the
snapshot of lot 0), with the `console` blame context; the users of the demo all have the password `password`.

Last, the seeder seals and verifies the audit tables (see [Verifiable integrity](#verifiable-integrity)).

## Styling note

The pages need no front-end build (no Vite, no npm): they use a plain stylesheet (`public/css/demo.css`, the styles of
auditor-bundle-demo) and script (`public/js/demo.js`). The history component and the rows of `/history` are styled with
the Tailwind classes of the viewer: the pages that show them load `vendor/auditor/app.css` (published to `public/` by
`composer setup`), the demo stylesheet declares the Tailwind layer order, and the theme switch also sets the `dark`
class the auditor views follow and the theme of the viewer (same `dh_auditor_theme` key).

## Limits

- Changes made without Eloquent model events (query builder, `saveQuietly()`) are audited on `Post` only, the model that
  sets `direct_queries`.
- The `ON DELETE` actions of the database are never audited.

## Tests

```bash
composer test          # php artisan test
vendor/bin/pint        # code style
```

The tests assert what the audit trail records with the `InteractsWithAudits` trait of auditor-laravel.
