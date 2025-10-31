<?php

namespace Tourze\PHPStanBase\Testing;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPUnit\Framework\TestCase;

/**
 * PHPStan 规则：禁止在测试中使用 addToAssertionCount() 方法
 *
 * @implements Rule<MethodCall>
 */
readonly class ForbidAddToAssertionCountRule implements Rule
{
    public function __construct(
        private ReflectionProvider $reflectionProvider,
    ) {
    }

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    /**
     * @param MethodCall $node
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Node\Identifier || 'addToAssertionCount' !== $node->name->toString()) {
            return [];
        }

        $callerType = $scope->getType($node->var);
        $methodReflection = $scope->getMethodReflection($callerType, $node->name->toString());

        if (null === $methodReflection) {
            return [];
        }

        $declaringClass = $methodReflection->getDeclaringClass();

        if (TestCase::class === $declaringClass->getName() || $declaringClass->isSubclassOfClass($this->reflectionProvider->getClass(TestCase::class))) {
            return [
                RuleErrorBuilder::message('禁止使用 addToAssertionCount() 方法，因为它会隐藏测试意图并可能导致 "risky" 测试。')
                    ->line($node->getStartLine())
                    ->tip('请用具体的断言（如 assertSame(), assertCount() 等）代替，以确保测试的明确性和可靠性。')
                    ->identifier('tourze.forbidAddToAssertionCount')
                    ->build(),
            ];
        }

        return [];
    }
}
