<?php

namespace App\Models;

use Database\Factories\CommentFactory;
use DH\Auditor\Attribute\Auditable;
use DH\Auditor\Attribute\AuditRoot;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A comment on a post.
 */
#[Auditable]
// The entries of a comment belong to the history of its post, and of the author of that post.
#[AuditRoot('post')]
#[AuditRoot('post.author')]
#[Fillable(['body', 'author_name'])]
class Comment extends Model
{
    /** @use HasFactory<CommentFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Post, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
