<?php

declare(strict_types=1);

namespace CeliaCity\Contact\Application;

final readonly class SendContactMessageInput
{
    public function __construct(
        public string $name,
        public string $email,
        public string $subject,
        public string $body,
    ) {}
}
