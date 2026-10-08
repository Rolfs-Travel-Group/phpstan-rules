<?php

namespace RolfsTravelGroup\PhpStanRules\Rules;

use PhpParser\Node;
use PhpParser\Node\Scalar;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use RolfsTravelGroup\PhpStanRules\Sql\SqlHeredoc;
use RolfsTravelGroup\PhpStanRules\Sql\SqlLinter;

/**
 * Lints every `<<<SQL` / `<<<SQL_BLOCK` heredoc with {@see SqlLinter}, wherever it is.
 *
 * SQL in other strings is linted where it reaches a query method, by {@see SqlQueryArgumentRule}.
 *
 * @implements Rule<Scalar>
 */
final class SqlHeredocRule implements Rule
{
    public function getNodeType(): string
    {
        return Scalar::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $sql = SqlHeredoc::text($node);
        if ($sql === null) {
            return [];
        }
        $errors = [];
        foreach (SqlLinter::lint($sql) as $error) {
            $errors[] = RuleErrorBuilder::message($error->message)
                ->identifier($error->identifier)
                ->build();
        }
        return $errors;
    }
}
