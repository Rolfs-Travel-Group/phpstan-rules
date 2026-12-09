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

## Develop

```sh
composer install
vendor/bin/phpunit           # each rule against its fixture in tests/fixtures/
vendor/bin/phpstan analyse   # this package's own code, at level max, with these rules
vendor/bin/phpcs             # PSR-12 plus the Rolfsbuss phpcs standard
```

## License

[MIT](LICENSE)
