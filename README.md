# Rolfsbuss PHPStan rules

Rules for [PHPStan](https://phpstan.org) 2: no `match (true)`, parameters only tests may pass, and a lint for the SQL
in your strings (uppercase keywords, SQL operators instead of C-style ones, heredocs for multiline SQL).

The rules grew in Rolfs' internal codebase, where they run on every pull request.

## Install

```sh
composer require --dev rolfs-travel-group/phpstan-rules
```

With [`phpstan/extension-installer`](https://github.com/phpstan/extension-installer) the rules load by themselves.
Without it, include them in your `phpstan.neon`:

```neon
includes:
    - vendor/rolfs-travel-group/phpstan-rules/rules.neon
```

## Configure

Every rule is on by default. Turn one off, or configure it, under `parameters`:

```neon
parameters:
    rolfsbuss:
        noMatchOnBooleanLiteral: true
        testOnlyParameter: true
        testOnlyAttribute: RolfsTravelGroup\PhpStanRules\Attributes\TestOnly
        testPaths:
            - %currentWorkingDirectory%/tests
        sqlHeredoc: true
        sqlQueryArgument: true
        sqlQueryMethods: []
```

Each rule's errors carry an identifier (`rolfsbuss.…`), so you can ignore or baseline them one rule at a time.

## Rules

### noMatchOnBooleanLiteral

*Added 2026-09-11.* Identifier: `rolfsbuss.matchOnBooleanLiteral`.

Reports `match (true)` and `match (false)`. A `match` reads as one value compared against a list of candidates; on a
boolean literal its arms are unrelated conditions checked top to bottom, where the first true one wins. That is an
if/elseif ladder written as a `match`, the same objection as `switch (true)`.

```php
// reported
$label = match (true) {
    $age < 18 => 'child',
    $age >= 65 => 'senior',
    default => 'adult',
};

// instead
if ($age < 18) {
    $label = 'child';
} elseif ($age >= 65) {
    $label = 'senior';
} else {
    $label = 'adult';
}
```

### sqlHeredoc and sqlQueryArgument

*Added 2026-10-08.* Identifiers: `rolfsbuss.sqlCStyleOperator`, `rolfsbuss.sqlKeywordCase`,
`rolfsbuss.sqlMultilineString`.

A lint for MySQL in PHP strings. It reports:

- **C-style operators:** `&&` should be `AND`, `||` should be `OR`, `!=` should be `<>`, and `!` should be `NOT`.
- **Lowercase keywords:** a MySQL reserved word (`select`, `where`, `and`) must be uppercase. Non-reserved keywords
  that double as column names, such as `date` or `status`, are left alone.
- **Multiline quoted SQL:** a `'…'` or `"…"` string that spans several source lines should be a `<<<SQL_BLOCK` heredoc.
  A one-line string is fine, also when concatenated over several lines.

It is a small tokenizer, not a parser: quoted values, backticked names and comments are skipped, and a word after
`.`, `@` or `:` (`t.select`, `@var`, `:limit`) is a name, not a keyword.

**sqlHeredoc** lints every heredoc or nowdoc labelled `SQL` or `SQL_BLOCK`, wherever it is.

**sqlQueryArgument** lints the SQL that reaches a query method as its first argument, using every constant string
PHPStan can work out for it, so concatenations and class constants count. The query methods are Laravel's
`DB::`/connection methods (`select`, `statement`, …), the query builder's `*Raw()` methods and `new Expression()`.
Laravel is only named, never loaded, so the rule works without it. Add your own query classes with
`sqlQueryMethods`; a subclass counts too:

```neon
parameters:
    rolfsbuss:
        sqlQueryMethods:
            App\Database\Connection: [query, selectAll]
```

```php
// reported
$db->query('select id from trips where a = 1 && b = 2');

// fine
$db->query(<<<SQL_BLOCK
    SELECT id
    FROM trips
    WHERE a = 1 AND b = 2
    SQL_BLOCK);
```

### testOnlyParameter

*Added 2026-12-02.* Identifier: `rolfsbuss.testOnlyParameter`.

Reports a call outside the test directories that passes an argument to a parameter marked `#[TestOnly]`, by position,
by name or through an unpacked `...$args`. Use it for an override that only tests should set, such as a `$now` that
pins the clock: production code leaves it out and gets the default.

```php
use RolfsTravelGroup\PhpStanRules\Attributes\TestOnly;

final class Invoice
{
    public function isOverdue(#[TestOnly] ?DateTimeImmutable $now = null): bool
    {
        // ...
    }
}

$invoice->isOverdue();                         // fine
$invoice->isOverdue(new DateTimeImmutable());  // reported outside tests/
```

A method may pass its own `#[TestOnly]` parameter on, as a plain variable, to another one: only a test can have set
it. Method calls, static calls and `new` are covered.

`testPaths` lists the directories whose code may pass the parameter (default: `tests/` in the directory PHPStan runs
from). A relative entry is read from the directory of the config file that sets it, like PHPStan's own `paths`. To
use an attribute of your own instead of the package's, set `testOnlyAttribute`. PHP never loads an attribute class it
isn't asked to instantiate, so production code that uses the package's attribute runs fine where the package is only a
dev dependency.

## Develop

```sh
composer install
vendor/bin/phpunit           # each rule against its fixture in tests/fixtures/
vendor/bin/phpstan analyse   # this package's own code, at level max, with these rules
vendor/bin/phpcs             # PSR-12 plus the Rolfsbuss phpcs standard
```

## License

[MIT](LICENSE)
