<?php

namespace RolfsTravelGroup\PhpStanRules\Collectors;

use PhpParser\Node;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use RolfsTravelGroup\PhpStanRules\Sql\SourceFile;

/**
 * Collects the `'…'` / `"…"` strings that span several lines. Those that end up in a query are reported by
 * {@see \RolfsTravelGroup\PhpStanRules\Rules\SqlQueryArgumentRule}: multiline SQL belongs in a `<<<SQL_BLOCK` heredoc.
 *
 * @implements Collector<String_, array{string, int, string}>
 */
final class MultilineStringCollector implements Collector
{
    public function getNodeType(): string
    {
        return String_::class;
    }

    /**
     * @return ?array{string, int, string}
     */
    public function processNode(Node $node, Scope $scope): ?array
    {
        $kind = $node->getAttribute('kind');
        if ($kind !== String_::KIND_SINGLE_QUOTED && $kind !== String_::KIND_DOUBLE_QUOTED) {
            return null;
        }
        // A line break in the source, not a "\n" escape: `implode("\n", …)` is a one-line string.
        if ($node->getEndLine() === $node->getStartLine()) {
            return null;
        }
        return [
            SourceFile::of($scope),
            $node->getStartLine(),
            $node->value,
        ];
    }
}
