<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Application;

interface TransactionManager
{
    /**
     * @template TReturn
     *
     * @param  callable(): TReturn  $operation
     * @return TReturn
     */
    public function run(callable $operation): mixed;
}
