<?php

namespace App\Models;

use App\Audit\AuthorNameLabelResolver;
use App\Enums\PostStatus;
use App\Models\Concerns\DeletesInTransaction;
use Database\Factories\AuthorFactory;
use DH\Auditor\Attribute\Auditable;
use DH\Auditor\Attribute\Mask;
use DH\AuditorLaravel\Concerns\HasAuditHistory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An author of the blog. Its history (HasAuditHistory) also holds the entries of its posts (#[AuditRoot('author')]
 * on Post) and of the comments on them (#[AuditRoot('post.author')] on Comment).
 *
 * #[Mask]: a change of the email address is recorded, its values are not ("***"). On the class, with the field: the
 * attributes of an Eloquent model are not properties.
 */
#[Auditable]
#[Mask(field: 'email')]
#[Fillable(['name', 'email', 'bio'])]
class Author extends Model
{
    /** @use HasFactory<AuthorFactory> */
    use DeletesInTransaction, HasAuditHistory, HasFactory;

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

    /**
     * Archives the published posts with one UPDATE statement, which fires no model event: the entries of the audit
     * trail come from the "direct_queries" option of Post (config/auditor.php).
     *
     * @return int the number of posts archived
     */
    public function archivePublishedPosts(): int
    {
        return $this->posts()->where('status', PostStatus::Published)->update(['status' => PostStatus::Archived]);
    }

    protected static function booted(): void
    {
        // Unlink the posts through Eloquent rather than an ON DELETE action of the database: each post records the
        // change of its author in the audit trail.
        static::deleting(function (Author $author): void {
            // the unlinked posts record the key of the author with its name, read when the transaction commits
            app(AuthorNameLabelResolver::class)->remember($author);
            $author->posts()->get()->each->update(['author_id' => null]);
            $author->coauthoredPosts()->get()->each->update(['coauthor_id' => null]);
        });
    }
}
