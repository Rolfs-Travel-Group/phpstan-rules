<?php

declare(strict_types=1);

namespace RolfsTravelGroup\PhpStanRules\Tests\Rules;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use RolfsTravelGroup\PhpStanRules\Rules\NoMatchOnBooleanLiteralRule;

/**
 * @extends RuleTestCase<NoMatchOnBooleanLiteralRule>
 */
final class NoMatchOnBooleanLiteralRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoMatchOnBooleanLiteralRule();
    }

    public function testMatchOnTrueOrFalseIsReportedAndMatchOnAValueIsNot(): void
    {
        $this->analyse(
            [
                __DIR__ . '/../fixtures/NoMatchOnBooleanLiteral.php',
            ],
            [
                ['match (true) is an if/elseif ladder in disguise; write it as if/elseif.', 7],
                ['match (false) is an if/elseif ladder in disguise; write it as if/elseif.', 11],
                ['match (true) is an if/elseif ladder in disguise; write it as if/elseif.', 19],
            ],
        );
    }
}
