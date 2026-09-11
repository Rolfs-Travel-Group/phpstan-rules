<?php

namespace RolfsTravelGroup\PhpStanRules\Tests\Fixtures;

function noMatchOnBooleanLiteral(int $age, string $kind): string
{
    $a = match (true) {
        $age < 18 => 'child',
        default => 'adult',
    };
    $b = match (FALSE) {
        $age > 0 => 'none',
        default => 'some',
    };
    $c = match ($kind) {
        'a' => 'A',
        default => 'B',
    };
    $d = match (\true) {
        default => 'x',
    };

    return $a . $b . $c . $d;
}
