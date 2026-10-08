<?php

namespace RolfsTravelGroup\PhpStanRules\Sql;

/**
 * House-style lint of a piece of MySQL: SQL operators instead of the C-style ones, and uppercase keywords.
 *
 * A small tokenizer, not a parser: quoted values, backticked identifiers and comments are skipped, and words
 * after `.` (qualified names), `@` (variables) and `:` (named bindings) are identifiers, not keywords.
 */
final class SqlLinter
{
    public const IDENTIFIER_OPERATOR = 'rolfsbuss.sqlCStyleOperator';
    public const IDENTIFIER_KEYWORD_CASE = 'rolfsbuss.sqlKeywordCase';
    public const IDENTIFIER_MULTILINE = 'rolfsbuss.sqlMultilineString';

    /** Stands in for a PHP interpolation (`{$x}`), or for an SQL heredoc that is linted on its own. */
    public const PLACEHOLDER = "\0";

    private const C_STYLE_OPERATORS = [
        '&&' => 'AND',
        '||' => 'OR',
        '!=' => '<>',
        '!' => 'NOT',
    ];

    private const WORD_CHARACTERS = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789_$';

    private const NUMBER_CHARACTERS = 'abcdefABCDEFxX0123456789.';

    /**
     * @return list<SqlLintError>
     */
    public static function lint(string $sql): array
    {
        /** @var array<string, true> $operators */
        $operators = [];
        /** @var array<string, true> $keywords */
        $keywords = [];
        $length = strlen($sql);
        $previous = '';
        $index = 0;
        while ($index < $length) {
            $char = $sql[$index];
            $next = $sql[$index + 1] ?? '';
            if ($char === "'" || $char === '"' || $char === '`') {
                $index = self::skipQuoted($sql, $index, $char);
                $previous = $char;
                continue;
            }
            if (ctype_space($char)) {
                $index++;
                continue;
            }
            if (
                $char === '#' || ($char === '-' && $next === '-' && ctype_space(
                    $sql[$index + 2] ?? ' ',
                ))
            ) {
                $end = strpos($sql, "\n", $index);
                $index = $end === false ? $length : $end;
                continue;
            }
            if ($char === '/' && $next === '*') {
                $end = strpos(
                    $sql,
                    '*/',
                    $index + 2,
                );
                $index = $end === false ? $length : $end + 2;
                continue;
            }
            if (ctype_alpha($char) || $char === '_') {
                $wordLength = strspn($sql, self::WORD_CHARACTERS, $index);
                $word = substr($sql, $index, $wordLength);
                $upperCaseWord = strtoupper($word);
                if (
                    $word !== $upperCaseWord
                    && $previous !== '.'
                    && $previous !== '@'
                    && $previous !== ':'
                    && MysqlReservedWords::isReserved($upperCaseWord)
                ) {
                    $keywords[$word] = true;
                }
                $index += $wordLength;
                $previous = 'a';
                continue;
            }
            if (ctype_digit($char)) {
                $index += strspn($sql, self::NUMBER_CHARACTERS, $index);
                $previous = '0';
                continue;
            }
            $pair = $char . $next;
            if ($pair === '&&' || $pair === '||' || $pair === '!=') {
                $operators[$pair] = true;
                $index += 2;
                $previous = $next;
                continue;
            }
            if ($char === '!') {
                $operators[$char] = true;
            }
            $previous = $char;
            $index++;
        }

        $errors = [];
        if ($operators) {
            $replacements = [];
            foreach (array_keys($operators) as $operator) {
                $replacement = self::C_STYLE_OPERATORS[$operator];
                $replacements[] = "{$operator} (use {$replacement})";
            }
            $list = implode(', ', $replacements);
            $errors[] = new SqlLintError(self::IDENTIFIER_OPERATOR, "SQL uses C-style operators: {$list}.");
        }
        if ($keywords) {
            $list = implode(
                ', ',
                array_keys($keywords),
            );
            $errors[] = new SqlLintError(self::IDENTIFIER_KEYWORD_CASE, "SQL keywords must be uppercase: {$list}.");
        }
        return $errors;
    }

    /**
     * @return int the index just after the closing quote
     */
    private static function skipQuoted(string $sql, int $start, string $quote): int
    {
        $length = strlen($sql);
        $index = $start + 1;
        while ($index < $length) {
            $char = $sql[$index];
            if ($char === '\\' && $quote !== '`') {
                $index += 2;
                continue;
            }
            if ($char === $quote) {
                if (($sql[$index + 1] ?? '') !== $quote) {
                    return $index + 1;
                }
                $index += 2;
                continue;
            }
            $index++;
        }
        return $length;
    }
}
