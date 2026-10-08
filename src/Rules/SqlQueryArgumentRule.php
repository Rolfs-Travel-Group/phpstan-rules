<?php

namespace RolfsTravelGroup\PhpStanRules\Rules;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use RolfsTravelGroup\PhpStanRules\Collectors\MultilineStringCollector;
use RolfsTravelGroup\PhpStanRules\Collectors\SqlHeredocCollector;
use RolfsTravelGroup\PhpStanRules\Collectors\SqlQueryArgumentCollector;
use RolfsTravelGroup\PhpStanRules\Sql\SqlLinter;

/**
 * Lints the SQL that reaches a query method ({@see SqlQueryArgumentCollector}) with {@see SqlLinter}, and
 * reports the multiline `'…'` / `"…"` strings in it: multiline SQL belongs in a `<<<SQL_BLOCK` heredoc.
 * A single-line string is fine, also when concatenated over several lines.
 *
 * The parts of the SQL that come from a `<<<SQL` heredoc in the same file are left out, since
 * {@see SqlHeredocRule} already reports them at the heredoc.
 *
 * Everything is grouped by the file the node is written in, not the analysed file: trait code is collected
 * once per class using the trait, and reported once, in the trait.
 *
 * @phpstan-import-type SqlQueryArgument from SqlQueryArgumentCollector
 * @implements Rule<CollectedDataNode>
 */
final class SqlQueryArgumentRule implements Rule
{
    private const MULTILINE_MESSAGE = 'Multiline SQL in a quoted string; write it as a <<<SQL_BLOCK heredoc.';

    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $heredocsPerFile = [];
        foreach ($node->get(SqlHeredocCollector::class) as $heredocs) {
            foreach ($heredocs as $heredoc) {
                $heredocsPerFile[$heredoc['file']] = [
                    ...$heredocsPerFile[$heredoc['file']] ?? [],
                    ...$heredoc['values'],
                ];
            }
        }
        $multilineStringsPerFile = [];
        foreach ($node->get(MultilineStringCollector::class) as $strings) {
            foreach ($strings as $string) {
                $multilineStringsPerFile[$string[0]]["{$string[1]}:{$string[2]}"] = $string;
            }
        }
        $argumentsPerFile = [];
        foreach ($node->get(SqlQueryArgumentCollector::class) as $arguments) {
            foreach ($arguments as $argument) {
                $key = $argument['line'] . ':' . implode("\0", $argument['values']);
                $argumentsPerFile[$argument['file']][$key] = $argument;
            }
        }

        /** @var array<string, IdentifierRuleError> $errors */
        $errors = [];
        foreach ($argumentsPerFile as $file => $arguments) {
            $heredocs = array_unique(
                $heredocsPerFile[$file] ?? [],
            );
            usort(
                $heredocs,
                static fn (string $a, string $b): int => strlen($b) <=> strlen($a),
            );
            $multilineStrings = $multilineStringsPerFile[$file] ?? [];
            foreach ($arguments as $argument) {
                $line = $argument['line'];
                if ($argument['multilineInterpolated']) {
                    $errors["{$file}:{$line}:multiline"] = $this->error(
                        $file,
                        $line,
                        SqlLinter::IDENTIFIER_MULTILINE,
                        self::MULTILINE_MESSAGE,
                    );
                }
                foreach ($argument['values'] as $sql) {
                    $ownSql = $heredocs ? str_replace($heredocs, SqlLinter::PLACEHOLDER, $sql) : $sql;
                    foreach (SqlLinter::lint($ownSql) as $error) {
                        $errors["{$file}:{$line}:{$error->message}"] = $this->error(
                            $file,
                            $line,
                            $error->identifier,
                            $error->message,
                        );
                    }
                    foreach ($multilineStrings as [, $stringLine, $string]) {
                        if (str_contains($ownSql, $string)) {
                            $errors["{$file}:{$stringLine}:multiline"] = $this->error(
                                $file,
                                $stringLine,
                                SqlLinter::IDENTIFIER_MULTILINE,
                                self::MULTILINE_MESSAGE,
                            );
                        }
                    }
                }
            }
        }
        return array_values($errors);
    }

    private function error(string $file, int $line, string $identifier, string $message): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)
            ->identifier($identifier)
            ->file($file)
            ->line($line)
            ->build();
    }
}
