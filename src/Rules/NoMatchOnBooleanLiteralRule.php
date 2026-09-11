<?php

namespace RolfsTravelGroup\PhpStanRules\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Match_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports `match (true)` and `match (false)`.
 *
 * A match on a boolean literal is an if/elseif ladder in disguise: the arms are
 * unrelated conditions evaluated top to bottom, first hit wins, while the
 * `match` shape promises "one subject compared against candidates". Same
 * pattern as `switch (true)`, same objection. Write the ladder as if/elseif.
 *
 * @implements Rule<Match_>
 */
final class NoMatchOnBooleanLiteralRule implements Rule
{
    public const IDENTIFIER = 'rolfsbuss.matchOnBooleanLiteral';

    public function getNodeType(): string
    {
        return Match_::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $subject = $node->cond;
        if (!$subject instanceof ConstFetch) {
            return [];
        }
        $literal = $subject->name->toLowerString();
        if ($literal !== 'true' && $literal !== 'false') {
            return [];
        }
        return [
            RuleErrorBuilder::message("match ({$literal}) is an if/elseif ladder in disguise; write it as if/elseif.")
                ->identifier(self::IDENTIFIER)
                ->build(),
        ];
    }
}
