<?php

namespace Tests\Unit;

use App\Audit\TagColorLabelResolver;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class TagColorLabelResolverTest extends TestCase
{
    #[TestWith(['#8b5cf6', 'Violet'])]
    #[TestWith(['#9333EA', 'Purple'])]
    #[TestWith(['#123456', null])]
    #[TestWith([42, null])]
    #[TestWith([null, null])]
    #[TestWith([['#8b5cf6'], null])]
    public function test_it_names_the_colours_of_the_tag_form(mixed $value, ?string $name): void
    {
        $resolver = new TagColorLabelResolver;

        $this->assertSame($name, $resolver($value));
    }
}
