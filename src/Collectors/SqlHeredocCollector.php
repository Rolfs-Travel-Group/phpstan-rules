<?php

namespace RolfsTravelGroup\PhpStanRules\Collectors;

use PhpParser\Node;
use PhpParser\Node\Scalar;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use RolfsTravelGroup\PhpStanRules\Sql\SourceFile;
use RolfsTravelGroup\PhpStanRules\Sql\SqlHeredoc;

/**
 * Collects the values of the SQL heredocs, so {@see \RolfsTravelGroup\PhpStanRules\Rules\SqlQueryArgumentRule} can leave
 * out what {@see \RolfsTravelGroup\PhpStanRules\Rules\SqlHeredocRule} already reports.
 *
 * @implements Collector<Scalar, array{file: string, values: list<string>}>
 */
final class SqlHeredocCollector implements Collector
{
    public function getNodeType(): string
    {
        return Scalar::class;
    }

    /**
     * @return ?array{file: string, values: list<string>}
     */
    public function processNode(Node $node, Scope $scope): ?array
    {
        if (SqlHeredoc::text($node) === null) {
            return null;
        }
        $values = [];
        foreach ($scope->getType($node)->getConstantStrings() as $constantString) {
            if ($constantString->getValue() !== '') {
                $values[] = $constantString->getValue();
            }
        }
        if (!$values) {
            return null;
        }
        return [
            'file' => SourceFile::of($scope),
            'values' => $values,
        ];
    }
}
