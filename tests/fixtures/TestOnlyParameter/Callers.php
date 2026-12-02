<?php

declare(strict_types=1);

namespace RolfsTravelGroup\PhpStanRules\Tests\Fixtures\TestOnlyParameter;

use RolfsTravelGroup\PhpStanRules\Attributes\TestOnly;

/** TestOnlyParameterRuleTest's input: calls that pass Clocked's #[TestOnly] $now, and calls that leave it out. */
final class Callers
{
    /** @param list<mixed> $args */
    public static function calls(Clocked $clocked, \DateTimeImmutable $now, array $args): void
    {
        $clocked->at(1);
        $clocked->at(1, $now);
        $clocked->at(id: 1, now: $now);
        $clocked->at(...$args);
        $clocked?->at(1, $now);
        Clocked::make(1);
        Clocked::make(1, $now);
        new Clocked(1);
        new Clocked(1, now: $now);
    }

    /** Forwards its own #[TestOnly] $now: allowed. Anything else in its place is not. */
    public static function forwards(
        Clocked $clocked,
        #[TestOnly]
        ?\DateTimeImmutable $now = null,
    ): void {
        $clocked->at(1, $now);
        Clocked::make(1, now: $now);
        new Clocked(1, $now);
        $clocked->at(1, $now ?? new \DateTimeImmutable());
        $clocked->at(1, new \DateTimeImmutable());
    }
}
