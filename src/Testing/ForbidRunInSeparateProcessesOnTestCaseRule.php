<?php

declare(strict_types=1);

namespace Tourze\PHPStanBase\Testing;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/**
 * @implements Rule<InClassNode>
 */
class ForbidRunInSeparateProcessesOnTestCaseRule implements Rule
{
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $node->getClassReflection();

        // 1. Check if it's a direct child of PHPUnit\Framework\TestCase
        $parentClass = $classReflection->getParentClass();
        if (null === $parentClass || TestCase::class !== $parentClass->getName()) {
            return [];
        }

        // 2. Check for the attribute
        $nativeReflection = $classReflection->getNativeReflection();
        $attributes = $nativeReflection->getAttributes(RunTestsInSeparateProcesses::class);
        if ([] === $attributes) {
            return [];
        }

        // 3. If both are true, it's an error.
        return [
            RuleErrorBuilder::message(sprintf(
                '直接继承自 %s 的测试用例 %s 不应使用 #[RunTestsInSeparateProcesses] 注解。',
                TestCase::class,
                $classReflection->getName()
            ))
                ->identifier('runInSeparateProcesses.forbidden')
                ->tip('此注解会显著降低测试速度，通常仅在需要隔离文件系统、数据库或外部依赖的集成测试（如继承 AbstractIntegrationTestCase 或 AbstractWebTestCase）中才需要。对于单元测试，请移除此注解。')
                ->build(),
        ];
    }
}
