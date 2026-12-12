<?php

namespace App\Models;

use App\Audit\AuthorNameLabelResolver;
use App\Enums\PostStatus;
use App\Models\Concerns\DeletesInTransaction;
use Database\Factories\PostFactory;
use DH\Auditor\Attribute\Auditable;
use DH\Auditor\Attribute\AuditRoot;
use DH\Auditor\Attribute\DiffLabel;
use DH\AuditorLaravel\Concerns\HasAuditHistory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A post of the blog.
 */
#[Auditable]
// The entries of a post also belong to the history of its main author.
#[AuditRoot('author')]
// The keys of the authors are recorded with their name: "assigned Carol Smith as author".
#[DiffLabel(resolver: AuthorNameLabelResolver::class, field: 'author_id')]
#[DiffLabel(resolver: AuthorNameLabelResolver::class, field: 'coauthor_id')]
#[Fillable(['title', 'body', 'excerpt', 'status', 'author_id', 'coauthor_id'])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use DeletesInTransaction, HasAuditHistory, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => PostStatus::Draft->value,
    ];

    public function isPublished(): bool
    {
        return $this->status === PostStatus::Published;
    }

    /**
     * @return BelongsTo<Author, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    /**
     * @return BelongsTo<Author, $this>
     */
    public function coauthor(): BelongsTo
    {
        return $this->belongsTo(Author::class, 'coauthor_id');
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * The tags of the post. A many-to-many relation is audited (associate / dissociate entries) only through a
     * custom pivot model: attach(), detach() and sync() then save or delete pivot models, which fire model events.
     *
     * @return BelongsToMany<Tag, $this, PostTag>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->using(PostTag::class);
    }

    protected static function booted(): void
    {
        // Delete the comments and untag the post through Eloquent rather than ON DELETE actions of the database,
        // so that the audit trail records them: detach() deletes each pivot model of the relation.
        static::deleting(function (Post $post): void {
            $post->comments()->get()->each->delete();
            $post->tags()->detach();
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PostStatus::class,
        ];
    }
}
