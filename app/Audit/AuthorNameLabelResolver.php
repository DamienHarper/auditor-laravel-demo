<?php

namespace App\Audit;

use App\Models\Author;
use DH\Auditor\Contract\DiffLabelResolverInterface;

/**
 * #[DiffLabel] example for a foreign key: Eloquent records Post::$author_id as the key of the author, this resolver
 * stores the name of the author with it, {"value": 3, "label": "Carol Smith"}, so the history reads "assigned Carol
 * Smith as author" rather than "set Author: 3".
 *
 * It runs when the changes are written, right before the COMMIT of their transaction, and reads the name with one small
 * query. By then, an author deleted in the same transaction is gone: Author remembers its name here before it is
 * deleted (scoped binding of AppServiceProvider, one instance per request or job).
 */
final class AuthorNameLabelResolver implements DiffLabelResolverInterface
{
    /**
     * @var array<int|string, string> names of the authors deleted in the current request
     */
    private array $deleted = [];

    public function remember(Author $author): void
    {
        $this->deleted[$author->getKey()] = $author->name;
    }

    public function __invoke(mixed $value): ?string
    {
        if (! \is_int($value) && ! \is_string($value)) {
            return null;
        }

        $name = $this->deleted[$value] ?? Author::query()->whereKey($value)->value('name');

        return \is_string($name) ? $name : null;
    }
}
