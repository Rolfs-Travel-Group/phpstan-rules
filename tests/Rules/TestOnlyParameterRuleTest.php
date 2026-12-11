<?php

declare(strict_types=1);

namespace RolfsTravelGroup\PhpStanRules\Tests\Rules;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use RolfsTravelGroup\PhpStanRules\Attributes\TestOnly;
use RolfsTravelGroup\PhpStanRules\Rules\TestOnlyParameterRule;

/**
 * @extends RuleTestCase<TestOnlyParameterRule>
 */
final class TestOnlyParameterRuleTest extends RuleTestCase
{
    private const CLASS_NAME = 'RolfsTravelGroup\PhpStanRules\Tests\Fixtures\TestOnlyParameter\Clocked';

    /** @var list<string> */
    private array $testPaths = [];

    protected function getRule(): Rule
    {
        return new TestOnlyParameterRule(
            TestOnly::class,
            $this->testPaths,
        );
    }

    public function testPassingATestOnlyParameterOutsideTestsIsReportedAndLeavingItOutOrForwardingOneIsNot(): void
    {
        $at = 'Parameter $now of ' . self::CLASS_NAME . '::at() is #[TestOnly]; only tests may pass it.';
        $make = 'Parameter $now of ' . self::CLASS_NAME . '::make() is #[TestOnly]; only tests may pass it.';
        $construct = 'Parameter $now of ' . self::CLASS_NAME . '::__construct() is #[TestOnly]; only tests may pass it.';

        $this->analyse(
            [
                __DIR__ . '/../fixtures/TestOnlyParameter/Callers.php',
            ],
            [
                [$at, 16],
                [$at, 17],
                [$at, 18],
                [$at, 19],
                [$make, 21],
                [$construct, 23],
                [$at, 35],
                [$at, 36],
            ],
        );
    }

    public function testCodeInATestPathMayPassIt(): void
    {
        $this->testPaths = [
            dirname(__DIR__) . '/fixtures/TestOnlyParameter',
        ];

        $this->analyse(
            [
                __DIR__ . '/../fixtures/TestOnlyParameter/Callers.php',
            ],
            [],
        );
    }

    public function testARelativeTestPathIsReadFromTheConfigFileThatSetsIt(): void
    {
        /** @var array{testPaths: list<string>} $settings */
        $settings = self::getContainer()->getParameter('rolfsbuss');

        self::assertContains(
            dirname(__DIR__) . '/fixtures/TestOnlyParameter',
            $settings['testPaths'],
        );
    }

    /** @return list<string> */
    public static function getAdditionalConfigFiles(): array
    {
        return [
            dirname(__DIR__) . '/fixtures/TestOnlyParameter/config/relative-test-path.neon',
        ];
    }
}
