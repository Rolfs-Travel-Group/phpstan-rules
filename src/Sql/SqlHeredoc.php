<?php

namespace RolfsTravelGroup\PhpStanRules\Sql;

use PhpParser\Node;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;

final class SqlHeredoc
{
    private const LABELS = ['SQL', 'SQL_BLOCK'];

    /**
     * The SQL of a `<<<SQL` / `<<<SQL_BLOCK` heredoc (or nowdoc), with each interpolation replaced by
     * {@see SqlLinter::PLACEHOLDER}; null for any other node.
     */
    public static function text(Node $node): ?string
    {
        if (!$node instanceof String_ && !$node instanceof InterpolatedString) {
            return null;
        }
        $kind = $node->getAttribute('kind');
        if ($kind !== String_::KIND_HEREDOC && $kind !== String_::KIND_NOWDOC) {
            return null;
        }
        if (
            !in_array(
                $node->getAttribute('docLabel'),
                self::LABELS,
                true,
            )
        ) {
            return null;
        }
        if ($node instanceof String_) {
            return $node->value;
        }
        return self::literalText($node);
    }

    /**
     * The literal parts of an interpolated string, with each interpolation replaced by {@see SqlLinter::PLACEHOLDER}.
     */
    public static function literalText(InterpolatedString $node): string
    {
        $text = '';
        foreach ($node->parts as $part) {
            $text .= $part instanceof InterpolatedStringPart ? $part->value : SqlLinter::PLACEHOLDER;
        }
        return $text;
    }

    /**
     * True for a `"…"` string with interpolations that spans several source lines.
     */
    public static function isMultilineInterpolated(Node $node): bool
    {
        return $node instanceof InterpolatedString
            && $node->getAttribute('kind') === String_::KIND_DOUBLE_QUOTED
            && $node->getEndLine() > $node->getStartLine();
    }
}
