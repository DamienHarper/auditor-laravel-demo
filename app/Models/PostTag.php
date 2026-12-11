<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Pivot model of Post::tags(): its model events let the provider audit the tags added to and removed from a post.
 */
class PostTag extends Pivot
{
    //
}
