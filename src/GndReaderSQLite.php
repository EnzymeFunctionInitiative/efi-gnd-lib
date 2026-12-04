<?php

namespace Efi\Gnd;

use Efi\Gnd\Interface\GndReaderInterface;
use Psr\Log\LoggerInterface;
use \PDO;

class GndReaderSQLite extends GndReader implements GndReaderInterface
{
    /**
     * @param callable(string, array, float): void|null $onQuery Optional callback invoked on each SQL query (sql, params, durationMs)
     * @param callable(int, array): void|null $onQueryRow Optional verbose callback invoked for each fetched query row (index, queryRow)
     */
    public function __construct(
        PDO $pdo,
        ?LoggerInterface $logger = null,
        ?callable $onQuery = null,
        ?callable $onQueryRow = null,
    )
    {
        parent::__construct($pdo, $logger, $onQuery, $onQueryRow);
    }
}
