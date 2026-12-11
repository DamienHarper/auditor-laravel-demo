<?php

namespace App\Models;

use Database\Factories\AuthorFactory;
use DH\Auditor\Attribute\Auditable;
use DH\AuditorLaravel\Concerns\HasAuditHistory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An author of the blog. Its history (HasAuditHistory) also holds the entries of its posts (#[AuditRoot('author')]
 * on Post) and of the comments on them (#[AuditRoot('post.author')] on Comment).
 */
#[Auditable]
#[Fillable(['name', 'email', 'bio'])]
class Author extends Model
{
    /** @use HasFactory<AuthorFactory> */
    use HasAuditHistory, HasFactory;

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function coauthoredPosts(): HasMany
    {
        return $this->hasMany(Post::class, 'coauthor_id');
    }

    protected static function booted(): void
    {
        // Unlink the posts through Eloquent rather than an ON DELETE action of the database: each post records the
        // change of its author in the audit trail.
        static::deleting(function (Author $author): void {
            $author->posts->each->update(['author_id' => null]);
            $author->coauthoredPosts->each->update(['coauthor_id' => null]);
        });
    }
}
