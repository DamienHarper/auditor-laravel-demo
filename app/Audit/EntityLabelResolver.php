<?php

namespace App\Audit;

use App\Models\Author;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use DH\Auditor\Contract\EntityLabelResolverInterface;

/**
 * entity_label_resolver example: the label of a model written in the "source" and "target" blocks of the diffs, read
 * by the history phrases ("drafted the post “Why audit?”").
 *
 * Without it, a model is labelled by its own __toString() method, or "App\Models\Post#12": the one of Eloquent returns
 * its JSON. A comment has no title: it is labelled "Jane Doe’s comment". Returning null keeps the default label.
 */
final class EntityLabelResolver implements EntityLabelResolverInterface
{
    public function __invoke(object $entity): ?string
    {
        return match (true) {
            $entity instanceof Author => $entity->name,
            $entity instanceof Post => $entity->title,
            $entity instanceof Tag => $entity->name,
            $entity instanceof Comment => \sprintf('%s’s comment', $entity->author_name ?? 'Anonymous'),
            default => null,
        };
    }
}
