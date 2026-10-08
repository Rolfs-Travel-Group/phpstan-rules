<?php

declare(strict_types=1);

namespace RolfsTravelGroup\PhpStanRules\Tests\Rules;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use RolfsTravelGroup\PhpStanRules\Rules\SqlHeredocRule;

/**
 * @extends RuleTestCase<SqlHeredocRule>
 */
final class SqlHeredocRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new SqlHeredocRule();
    }

    public function testSqlHeredocsAreLinted(): void
    {
        $this->analyse(
            [
                __DIR__ . '/../fixtures/SqlHeredoc.php',
            ],
            [
                ['SQL uses C-style operators: && (use AND), != (use <>).', 11],
                ['SQL keywords must be uppercase: select, from, where.', 14],
                ['SQL keywords must be uppercase: or.', 20],
                ['SQL keywords must be uppercase: select.', 23],
            ],
        );
    }
}
