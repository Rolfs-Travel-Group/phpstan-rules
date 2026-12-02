<?php

declare(strict_types=1);

namespace RolfsTravelGroup\PhpStanRules\Attributes;

/**
 * Marks a parameter that only tests may pass, such as a `$now` override that pins the clock.
 *
 * Production code calls the method without it and gets the default. The testOnlyParameter rule reports any call
 * outside the test directories that passes the parameter. PHP never loads an attribute class it is not asked to
 * instantiate, so code that uses this attribute runs fine where the package is only a dev dependency.
 */
#[\Attribute(\Attribute::TARGET_PARAMETER)]
final class TestOnly
{
}
