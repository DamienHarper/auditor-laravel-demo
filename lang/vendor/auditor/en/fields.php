<?php

// Labels of the models and attributes in the histories (<x-auditor::history>, the phrases of the viewer).
// ICU MessageFormat, flat keys: FQCN for a model, FQCN.attribute for an attribute. An attribute without a label
// is humanized ("author_name" gives "Author name").
return [
    'App\Models\Post' => '{count, plural, one {post} other {posts}}',
    'App\Models\Post.author_id' => 'Author',
    'App\Models\Post.coauthor_id' => 'Co-author',
    'App\Models\Post.excerpt' => 'Summary',
    'App\Models\Author' => '{count, plural, one {author} other {authors}}',
    'App\Models\Comment' => '{count, plural, one {comment} other {comments}}',
    'App\Models\Comment.author_name' => 'Commenter',
    'App\Models\Tag' => '{count, plural, one {tag} other {tags}}',
    'App\Models\Tag.color' => 'Colour',
];
