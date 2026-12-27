<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Application;

interface HtmlSanitizer
{
    public function sanitize(string $html): string;
}
