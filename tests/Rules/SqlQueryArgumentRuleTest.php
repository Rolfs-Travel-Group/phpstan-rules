<?php

declare(strict_types=1);

namespace RolfsTravelGroup\PhpStanRules\Tests\Rules;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use RolfsTravelGroup\PhpStanRules\Collectors\MultilineStringCollector;
use RolfsTravelGroup\PhpStanRules\Collectors\SqlHeredocCollector;
use RolfsTravelGroup\PhpStanRules\Collectors\SqlQueryArgumentCollector;
use RolfsTravelGroup\PhpStanRules\Rules\SqlQueryArgumentRule;
use RolfsTravelGroup\PhpStanRules\Tests\Fixtures\FakeDb;

/**
 * @extends RuleTestCase<SqlQueryArgumentRule>
 */
final class SqlQueryArgumentRuleTest extends RuleTestCase
{
    private const MULTILINE = 'Multiline SQL in a quoted string; write it as a <<<SQL_BLOCK heredoc.';

    protected function getRule(): Rule
    {
        return new SqlQueryArgumentRule();
    }

    protected function getCollectors(): array
    {
        return [
            new MultilineStringCollector(),
            new SqlHeredocCollector(),
            new SqlQueryArgumentCollector(
                [
                    FakeDb::class => ['query'],
                ],
            ),
        ];
    }

    public function testSqlPassedToAQueryMethodIsLinted(): void
    {
        $this->analyse(
            [
                __DIR__ . '/../fixtures/SqlQueryArgument.php',
            ],
            [
                ['SQL keywords must be uppercase: select, from.', 27],
                ['SQL uses C-style operators: && (use AND).', 28],
                ['SQL keywords must be uppercase: where.', 29],
                [self::MULTILINE, 30],
                [self::MULTILINE, 32],
                ['SQL keywords must be uppercase: select.', 38],
            ],
        );
    }
}
