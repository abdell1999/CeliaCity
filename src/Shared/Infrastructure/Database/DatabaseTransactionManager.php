<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Infrastructure\Database;

use CeliaCity\Shared\Application\TransactionManager;
use Illuminate\Support\Facades\DB;

final readonly class DatabaseTransactionManager implements TransactionManager
{
    /**
     * @template TReturn
     *
     * @param  callable(): TReturn  $operation
     * @return TReturn
     */
    public function run(callable $operation): mixed
    {
        return DB::transaction(static fn (): mixed => $operation());
    }
}
