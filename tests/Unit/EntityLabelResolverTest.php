<?php

namespace Tests\Unit;

use App\Audit\EntityLabelResolver;
use App\Models\Author;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use PHPUnit\Framework\TestCase;

class EntityLabelResolverTest extends TestCase
{
    public function test_it_labels_the_models_of_the_blog(): void
    {
        $resolver = new EntityLabelResolver;

        $this->assertSame('Alice Martin', $resolver(new Author(['name' => 'Alice Martin'])));
        $this->assertSame('Why audit?', $resolver(new Post(['title' => 'Why audit?'])));
        $this->assertSame('php', $resolver(new Tag(['name' => 'php'])));
        $this->assertSame('Jane Doe’s comment', $resolver(new Comment(['author_name' => 'Jane Doe'])));
        $this->assertSame('Anonymous’s comment', $resolver(new Comment));
    }

    public function test_it_keeps_the_default_label_of_the_other_models(): void
    {
        $resolver = new EntityLabelResolver;

        $this->assertNull($resolver(new User));
    }
}
