<?php

namespace Efi\Gnd\Debug;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Wraps an existing PDO connection to log and/or observe all executed SQL queries and timings.
 */
class InstrumentedPdo
{
    private readonly LoggerInterface $logger;
    private readonly ?\Closure $onQuery;

    public function __construct(
        private readonly \PDO $pdo,
        ?LoggerInterface $logger = null,
        ?callable $onQuery = null,
    )
    {
        $this->logger = $logger ?? new NullLogger();
        $this->onQuery = $onQuery !== null ? $onQuery(...) : null;
    }

    public function prepare(string $query, array $options = []): InstrumentedStatement|false
    {
        $stmt = $this->pdo->prepare($query, $options);
        if ($stmt === false) {
            return false;
        }

        return new InstrumentedStatement($stmt, $query, $this->recordQuery(...));
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): \PDOStatement|false
    {
        $start = hrtime(true);

        try {
            return $fetchMode === null
                ? $this->pdo->query($query)
                : $this->pdo->query($query, $fetchMode, ...$fetchModeArgs);
        } finally {
            $durationMs = (hrtime(true) - $start) / 1_000_000;
            $this->recordQuery($query, [], $durationMs);
        }
    }

    public function exec(string $statement): int|false
    {
        $start = hrtime(true);

        try {
            return $this->pdo->exec($statement);
        } finally {
            $durationMs = (hrtime(true) - $start) / 1_000_000;
            $this->recordQuery($statement, [], $durationMs);
        }
    }

    public function getAttribute(int $attribute): mixed
    {
        return $this->pdo->getAttribute($attribute);
    }

    public function getUnwrapped(): \PDO
    {
        return $this->pdo;
    }

    public function __call(string $name, array $arguments): mixed
    {
        return $this->pdo->$name(...$arguments);
    }

    private function recordQuery(string $sql, array $params, float $durationMs): void
    {
        $roundedMs = round($durationMs, 3);
        $this->logger->debug('GND SQL ({duration_ms} ms): {sql}', [
            'sql' => $sql,
            'params' => $params,
            'duration_ms' => $roundedMs,
        ]);

        if ($this->onQuery !== null) {
            ($this->onQuery)($sql, $params, $roundedMs);
        }
    }
}
