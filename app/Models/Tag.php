<?php

namespace App\Models;

use App\Audit\TagColorLabelResolver;
use App\Models\Concerns\DeletesInTransaction;
use Database\Factories\TagFactory;
use DH\Auditor\Attribute\Auditable;
use DH\Auditor\Attribute\DiffLabel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A tag of the posts.
 */
#[Auditable]
// The diffs of the colour store the hex code with a readable name: "changed Colour: Violet → Purple".
#[DiffLabel(resolver: TagColorLabelResolver::class, field: 'color')]
#[Fillable(['name', 'color'])]
class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use DeletesInTransaction, HasFactory;

    /**
     * @return BelongsToMany<Post, $this, PostTag>
     */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class)->using(PostTag::class);
    }

    protected static function booted(): void
    {
        // Untag the posts through the pivot model, so that each post records it in the audit trail.
        static::deleting(function (Tag $tag): void {
            $tag->posts()->get()->each(fn (Post $post) => $post->tags()->detach($tag->getKey()));
        });
    }
}
