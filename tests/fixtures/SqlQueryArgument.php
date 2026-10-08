<?php

namespace RolfsTravelGroup\PhpStanRules\Tests\Fixtures;

class FakeDb
{
    public function query(string $sql): void
    {
    }

    public function other(string $text): void
    {
    }
}

class FakeDbChild extends FakeDb
{
}

class SqlQueryArgument
{
    private const BASE = 'SELECT id FROM trips';

    public function run(FakeDb $db, FakeDbChild $child, int $id): void
    {
        $db->query('SELECT id FROM trips');
        $db->query('select id from trips');
        $db->Query('SELECT id FROM trips WHERE a = 1 && b = 2');
        $db->query(self::BASE . ' where id = 1');
        $db->query('SELECT id
            FROM trips');
        $db->query("SELECT id
            FROM trips WHERE id = {$id}");
        $db->query(<<<SQL
            select id from hotels
            SQL);
        $db->other('select id from trips');
        $child->query('select 1');
        $db->query(
            'SELECT id FROM trips'
            . ' WHERE id = 1',
        );
    }
}
