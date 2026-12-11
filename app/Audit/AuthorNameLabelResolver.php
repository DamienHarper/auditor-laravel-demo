<?php

namespace App\Audit;

use App\Models\Author;
use DH\Auditor\Contract\DiffLabelResolverInterface;

/**
 * #[DiffLabel] example for a foreign key: Eloquent records Post::$author_id as the key of the author, this resolver
 * stores the name of the author with it, {"value": 3, "label": "Carol Smith"}, so the history reads "assigned Carol
 * Smith as author" rather than "set Author: 3".
 *
 * It runs while the change is recorded, once per changed value: it reads the name with one small query (the author is
 * usually loaded already, but the resolver only receives the key).
 */
final class AuthorNameLabelResolver implements DiffLabelResolverInterface
{
    public function __invoke(mixed $value): ?string
    {
        if (! \is_int($value) && ! \is_string($value)) {
            return null;
        }

        $name = Author::query()->whereKey($value)->value('name');

        return \is_string($name) ? $name : null;
    }
}
