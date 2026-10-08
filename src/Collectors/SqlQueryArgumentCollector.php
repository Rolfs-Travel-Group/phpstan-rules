<?php

namespace RolfsTravelGroup\PhpStanRules\Collectors;

use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Type\ObjectType;
use RolfsTravelGroup\PhpStanRules\Sql\SourceFile;
use RolfsTravelGroup\PhpStanRules\Sql\SqlHeredoc;

/**
 * Collects the SQL passed as first argument to a query method: Laravel's `DB::`/connection query methods, the
 * query builder's `*Raw()` methods, `new Expression()`, and the methods of the configured extra query classes.
 * Laravel is only named, never loaded: without it, only the extra query classes are seen.
 *
 * The value is every constant string PhpStan resolves the argument to (so concatenations and constants count),
 * plus whether the argument is a multiline `"…"` string with interpolations (never a constant string).
 * A `<<<SQL` heredoc argument is skipped: {@see \RolfsTravelGroup\PhpStanRules\Rules\SqlHeredocRule} lints it.
 *
 * @phpstan-type SqlQueryArgument array{file: string, line: int, values: list<string>, multilineInterpolated: bool}
 * @implements Collector<CallLike, SqlQueryArgument>
 */
final class SqlQueryArgumentCollector implements Collector
{
    // Laravel is only named, never loaded, so the package does not depend on it.
    private const CONNECTION = 'Illuminate\Database\ConnectionInterface';
    private const ELOQUENT_BUILDER = 'Illuminate\Database\Eloquent\Builder';
    private const MODEL = 'Illuminate\Database\Eloquent\Model';
    private const RELATION = 'Illuminate\Database\Eloquent\Relations\Relation';
    private const QUERY_BUILDER = 'Illuminate\Database\Query\Builder';
    private const EXPRESSION = 'Illuminate\Database\Query\Expression';
    private const DB_FACADE = 'Illuminate\Support\Facades\DB';

    private const CONNECTION_METHODS = [
        'affectingstatement',
        'cursor',
        'delete',
        'insert',
        'raw',
        'scalar',
        'select',
        'selectfromwriteconnection',
        'selectone',
        'selectresultsets',
        'statement',
        'unprepared',
        'update',
    ];

    private const BUILDER_METHODS = [
        'fromraw',
        'groupbyraw',
        'havingraw',
        'orderbyraw',
        'orhavingraw',
        'orwhereraw',
        'selectraw',
        'whereraw',
    ];

    /** @var array<class-string, list<string>> lowercased method names per class */
    private readonly array $extraQueryMethods;

    /**
     * @param array<class-string, list<string>> $extraQueryMethods more methods that take SQL as their first
     *     argument, per class (an object of the class or a subclass)
     */
    public function __construct(array $extraQueryMethods)
    {
        $lowercased = [];
        foreach ($extraQueryMethods as $class => $methods) {
            $lowercased[$class] = array_map('strtolower', $methods);
        }
        $this->extraQueryMethods = $lowercased;
    }

    public function getNodeType(): string
    {
        return CallLike::class;
    }

    /**
     * @return ?SqlQueryArgument
     */
    public function processNode(Node $node, Scope $scope): ?array
    {
        if ($node->isFirstClassCallable() || !$this->isQueryCall($node, $scope)) {
            return null;
        }
        $argument = $node->getArgs()[0] ?? null;
        if ($argument === null || $argument->unpack || $argument->name !== null) {
            return null;
        }
        if (SqlHeredoc::text($argument->value) !== null) {
            return null;
        }
        $values = [];
        foreach ($scope->getType($argument->value)->getConstantStrings() as $constantString) {
            $values[] = $constantString->getValue();
        }
        $multilineInterpolated = SqlHeredoc::isMultilineInterpolated($argument->value);
        if (!$values && !$multilineInterpolated) {
            return null;
        }
        return [
            'file' => SourceFile::of($scope),
            'line' => $argument->value->getStartLine(),
            'values' => $values,
            'multilineInterpolated' => $multilineInterpolated,
        ];
    }

    private function isQueryCall(CallLike $node, Scope $scope): bool
    {
        if ($node instanceof New_) {
            return $node->class instanceof Name && $scope->resolveName($node->class) === self::EXPRESSION;
        }
        if ($node instanceof StaticCall) {
            if (!$node->class instanceof Name || !$node->name instanceof Identifier) {
                return false;
            }
            $class = $scope->resolveName($node->class);
            $method = $node->name->toLowerString();
            if ($class === self::DB_FACADE || $class === 'DB') {
                return in_array($method, self::CONNECTION_METHODS, true);
            }
            return in_array($method, self::BUILDER_METHODS, true)
                && (new ObjectType(self::MODEL))->isSuperTypeOf(
                    new ObjectType($class),
                )->yes();
        }
        if (!$node instanceof MethodCall && !$node instanceof NullsafeMethodCall) {
            return false;
        }
        if (!$node->name instanceof Identifier) {
            return false;
        }
        $method = $node->name->toLowerString();
        $type = $scope->getType($node->var);
        if (in_array($method, self::CONNECTION_METHODS, true)) {
            return (new ObjectType(self::CONNECTION))->isSuperTypeOf($type)->yes();
        }
        if (in_array($method, self::BUILDER_METHODS, true)) {
            foreach ([self::QUERY_BUILDER, self::ELOQUENT_BUILDER, self::RELATION] as $class) {
                if ((new ObjectType($class))->isSuperTypeOf($type)->yes()) {
                    return true;
                }
            }
            return false;
        }
        foreach ($this->extraQueryMethods as $class => $methods) {
            if (in_array($method, $methods, true) && (new ObjectType($class))->isSuperTypeOf($type)->yes()) {
                return true;
            }
        }
        return false;
    }
}
