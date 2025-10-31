<?php

declare(strict_types=1);

namespace Tourze\PHPStanBase\Testing;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use Tourze\PHPUnitBase\AbstractExceptionTestCase;
use Tourze\PHPUnitBase\TestCaseHelper;

/**
 * 检查测试Exception的测试用例必须直接继承 \Tourze\PHPUnitBase\AbstractExceptionTestCase
 *
 * @implements Rule<InClassNode>
 */
class ExceptionTestMustInheritPHPUnitTestCaseRule implements Rule
{
    private ReflectionProvider $reflectionProvider;

    public function __construct(ReflectionProvider $reflectionProvider)
    {
        $this->reflectionProvider = $reflectionProvider;
    }

    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $scope->getClassReflection();
        if (null === $classReflection) {
            return [];
        }

        // 1. 检查是否是测试类
        if (!TestCaseHelper::isTestClass($classReflection->getName())) {
            return [];
        }

        // 2. 获取CoversClass注解
        $coversClass = TestCaseHelper::extractCoverClass($classReflection->getNativeReflection());
        if (null === $coversClass) {
            return [];
        }

        if (!$this->reflectionProvider->hasClass($coversClass)) {
            return [];
        }
        $coveredClassReflection = $this->reflectionProvider->getClass($coversClass);

        // 3. 检查被覆盖的类是否是Exception
        $throwableType = new ObjectType(\Throwable::class);
        if (!$throwableType->isSuperTypeOf(new ObjectType($coveredClassReflection->getName()))->yes()) {
            return [];
        }

        // 4. 检查测试类是否直接继承 \Tourze\PHPUnitBase\AbstractExceptionTestCase
        $parentClass = $classReflection->getParentClass();
        if (null === $parentClass || AbstractExceptionTestCase::class !== $parentClass->getName()) {
            return [
                RuleErrorBuilder::message(sprintf(
                    '测试类 %s 测试的是Exception类 %s，但没有直接继承 %s。',
                    $classReflection->getName(),
                    $coversClass,
                    AbstractExceptionTestCase::class
                ))
                    ->identifier('exceptionTest.mustInheritPHPUnitTestCase')
                    ->tip('Exception的测试应该专注于单元测试，请直接继承 ' . AbstractExceptionTestCase::class . '。')
                    ->build(),
            ];
        }

        return [];
    }
}
