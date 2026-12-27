<?php

declare(strict_types=1);

namespace CeliaCity\Community\Domain;

final readonly class CommentView
{
    public function __construct(
        public Comment $comment,
        public CommentAuthor $author,
    ) {}
}
