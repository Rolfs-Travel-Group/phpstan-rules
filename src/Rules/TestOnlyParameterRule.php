<?php

declare(strict_types=1);

namespace RolfsTravelGroup\PhpStanRules\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\ExtendedParameterReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports a call outside the test directories that passes an argument to a parameter marked with the
 * test-only attribute ({@see \RolfsTravelGroup\PhpStanRules\Attributes\TestOnly} unless configured otherwise),
 * by position, by name or through an unpacked `...$args`.
 *
 * Forwarding is allowed: a method may pass its own #[TestOnly] parameter on, as a plain variable, to another
 * #[TestOnly] parameter, since only a test can have set it.
 *
 * Covers method calls, static calls and `new`. A nullsafe call is judged once, as the MethodCall
 * PhpStan rewrites it to.
 *
 * @implements Rule<CallLike>
 */
final class TestOnlyParameterRule implements Rule
{
    public const IDENTIFIER = 'rolfsbuss.testOnlyParameter';

    /**
     * @param class-string $attribute the attribute that marks a test-only parameter
     * @param list<string> $testPaths directories whose code may pass test-only parameters
     */
    public function __construct(
        private readonly string $attribute,
        private readonly array $testPaths,
    ) {
    }

    public function getNodeType(): string
    {
        return CallLike::class;
    }

    /** @return list<IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        foreach ($this->testPaths as $testPath) {
            if (
                str_starts_with(
                    $scope->getFile(),
                    rtrim($testPath, '/') . '/',
                )
            ) {
                return [];
            }
        }
        $method = self::methodOf($node, $scope);
        if ($method === null) {
            return [];
        }

        $errors = [];
        $parameters = $method->getVariants()[0]->getParameters();
        foreach ($parameters as $position => $parameter) {
            if (!$this->isTestOnly($parameter)) {
                continue;
            }
            $arg = self::argFor($node->getArgs(), $position, $parameter->getName());
            if ($arg === null || $this->forwardsOwnTestOnly($arg, $scope)) {
                continue;
            }
            $message = sprintf(
                'Parameter $%s of %s::%s() is #[TestOnly]; only tests may pass it.',
                $parameter->getName(),
                $method->getDeclaringClass()->getDisplayName(),
                $method->getName(),
            );
            $errors[] = RuleErrorBuilder::message($message)
                ->identifier(self::IDENTIFIER)
                ->build();
        }

        return $errors;
    }

    private static function methodOf(CallLike $node, Scope $scope): ?ExtendedMethodReflection
    {
        if ($node instanceof MethodCall && $node->name instanceof Identifier) {
            return $scope->getMethodReflection(
                $scope->getType($node->var),
                $node->name->toString(),
            );
        }
        if ($node instanceof StaticCall && $node->class instanceof Name && $node->name instanceof Identifier) {
            return $scope->getMethodReflection(
                $scope->resolveTypeByName($node->class),
                $node->name->toString(),
            );
        }
        if ($node instanceof New_ && $node->class instanceof Name) {
            return $scope->getMethodReflection(
                $scope->resolveTypeByName($node->class),
                '__construct',
            );
        }

        return null;
    }

    private function isTestOnly(ExtendedParameterReflection $parameter): bool
    {
        foreach ($parameter->getAttributes() as $attribute) {
            if ($attribute->getName() === $this->attribute) {
                return true;
            }
        }

        return false;
    }

    /**
     * The argument that fills the parameter: by name, by position, or an unpacked `...$args` at or before it.
     *
     * @param array<Arg> $args
     */
    private static function argFor(array $args, int $position, string $name): ?Arg
    {
        foreach (array_values($args) as $index => $arg) {
            if ($arg->name !== null) {
                if ($arg->name->toString() === $name) {
                    return $arg;
                }
                continue;
            }
            if ($index === $position || ($arg->unpack && $index <= $position)) {
                return $arg;
            }
        }

        return null;
    }

    /** The argument is a #[TestOnly] parameter of the calling function, passed on as it is: only a test can have set it. */
    private function forwardsOwnTestOnly(Arg $arg, Scope $scope): bool
    {
        if ($arg->unpack || !$arg->value instanceof Variable || !is_string($arg->value->name)) {
            return false;
        }
        $variable = $arg->value->name;
        $caller = $scope->getFunction();
        if ($caller === null) {
            return false;
        }

        foreach ($caller->getVariants()[0]->getParameters() as $parameter) {
            if ($parameter->getName() === $variable && $this->isTestOnly($parameter)) {
                return true;
            }
        }

        return false;
    }
}
