<?php

namespace RolfsTravelGroup\PhpStanRules\Sql;

final class SqlLintError
{
    public function __construct(
        public readonly string $identifier,
        public readonly string $message,
    ) {
    }
}
