<?php

declare(strict_types=1);

namespace RolfsTravelGroup\PhpStanRules\Tests\Fixtures\TestOnlyParameter;

use RolfsTravelGroup\PhpStanRules\Attributes\TestOnly;

/** TestOnlyParameterRuleTest's callee: a constructor, a method and a static method with a #[TestOnly] $now. */
final class Clocked
{
    public function __construct(
        public int $id,
        #[TestOnly]
        public ?\DateTimeImmutable $now = null,
    ) {
    }

    public function at(
        int $id,
        #[TestOnly]
        ?\DateTimeImmutable $now = null,
    ): int {
        return $id;
    }

    public static function make(
        int $id,
        #[TestOnly]
        ?\DateTimeImmutable $now = null,
    ): self {
        return new self($id, $now);
    }
}
