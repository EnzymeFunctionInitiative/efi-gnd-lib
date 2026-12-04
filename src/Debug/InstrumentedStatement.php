<?php

namespace Efi\Gnd\Debug;

/**
 * Wraps a PDOStatement to measure execution time and report executed SQL and parameters.
 */
class InstrumentedStatement
{
    /** @var array<int|string, mixed> */
    private array $boundParams = [];

    public function __construct(
        private readonly \PDOStatement $statement,
        private readonly string $sql,
        private readonly \Closure $onExecute,
    )
    {
    }

    public function bindValue(string|int $param, mixed $value, int $type = \PDO::PARAM_STR): bool
    {
        $this->boundParams[$param] = $value;
        return $this->statement->bindValue($param, $value, $type);
    }

    public function execute(?array $params = null): bool
    {
        $effectiveParams = $params ?? $this->boundParams;
        $start = hrtime(true);

        try {
            return $this->statement->execute($params);
        } finally {
            $durationMs = (hrtime(true) - $start) / 1_000_000;
            ($this->onExecute)($this->sql, $effectiveParams, $durationMs);
        }
    }

    public function fetch(
        int $mode = \PDO::FETCH_DEFAULT,
        int $cursorOrientation = \PDO::FETCH_ORI_NEXT,
        int $cursorOffset = 0,
    ): mixed
    {
        return $this->statement->fetch($mode, $cursorOrientation, $cursorOffset);
    }

    public function fetchAll(int $mode = \PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        return $this->statement->fetchAll($mode, ...$args);
    }

    public function __call(string $name, array $arguments): mixed
    {
        return $this->statement->$name(...$arguments);
    }
}
