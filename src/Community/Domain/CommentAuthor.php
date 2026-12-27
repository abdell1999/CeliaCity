<?php

declare(strict_types=1);

namespace CeliaCity\Community\Domain;

use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;

final readonly class CommentAuthor
{
    public string $name;

    public ?string $avatarPath;

    public function __construct(
        public UserId $id,
        string $name,
        ?string $avatarPath = null,
    ) {
        $trimmedName = trim($name);

        if ($trimmedName === '') {
            throw InvalidValueObjectException::because('Comment author name cannot be empty.');
        }

        $this->name = $trimmedName;
        $this->avatarPath = $avatarPath !== null && trim($avatarPath) !== ''
            ? trim($avatarPath)
            : null;
    }
}
