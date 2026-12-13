<?php

// Phrases of the histories, keyed FQCN.kind (created, snapshot, deleted) or FQCN.attribute.kind (set, changed,
// cleared, added, removed, json); ".bulk" for the summary of several objects. ICU MessageFormat.
// Anything not listed here keeps the neutral phrase of auditor-laravel.
return [
    'App\Models\Post.created' => 'drafted the post “{label}”',
    'App\Models\Post.status.changed' => 'moved “{label}” from {old} to {new}',
    'App\Models\Post.tags.added' => 'tagged “{label}” with {names}',
    'App\Models\Post.tags.removed' => 'untagged {names} from “{label}”',
    'App\Models\Post.author_id.set' => 'assigned {new} as author',
    'App\Models\Post.coauthor_id.set' => 'invited {new} as co-author',
    'App\Models\Comment.created' => 'posted {label}',
    'App\Models\Comment.deleted' => 'deleted {label}',
    'App\Models\Comment.deleted.bulk' => 'deleted {count} {entity}',
    'App\Models\Tag.snapshot' => 'recorded the existing tag “{label}”',
];
