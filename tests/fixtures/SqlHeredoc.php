<?php

namespace RolfsTravelGroup\PhpStanRules\Tests\Fixtures;

/** @return list<string> */
function sqlHeredoc(int $id): array
{
    $ok = <<<SQL
        SELECT id FROM trips WHERE id = 1 AND status <> 'x' -- and a comment && more
        SQL;
    $operators = <<<SQL
        SELECT id FROM trips WHERE a = 1 && b != 2
        SQL;
    $keywords = <<<SQL_BLOCK
        select id from trips where `order` = 1 AND t.select = 2 AND name = 'and' AND x = :limit
        SQL_BLOCK;
    $notSql = <<<TXT
        select && this
        TXT;
    $interpolated = <<<SQL
        SELECT id FROM trips WHERE id = {$id} or x = 1
        SQL;
    $nowdoc = <<<'SQL'
        select 1
        SQL;

    return [$ok, $operators, $keywords, $notSql, $interpolated, $nowdoc];
}
