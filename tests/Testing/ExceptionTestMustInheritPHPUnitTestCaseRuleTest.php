<?php

declare(strict_types=1);

namespace Tourze\PHPStanBase\Tests\Testing;

use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tourze\PHPStanBase\Testing\ExceptionTestMustInheritPHPUnitTestCaseRule;

/**
 * @extends RuleTestCase<ExceptionTestMustInheritPHPUnitTestCaseRule>
 *
 * @internal
 */
#[CoversClass(ExceptionTestMustInheritPHPUnitTestCaseRule::class)]
final class ExceptionTestMustInheritPHPUnitTestCaseRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new ExceptionTestMustInheritPHPUnitTestCaseRule(
            $this->createReflectionProvider()
        );
    }

    public function testGetNodeTypeShouldReturnInClassNode(): void
    {
        $rule = new ExceptionTestMustInheritPHPUnitTestCaseRule(
            $this->createMock(ReflectionProvider::class)
        );

        $this->assertSame(InClassNode::class, $rule->getNodeType());
    }

    public function testProcessNode(): void
    {
        $rule = new ExceptionTestMustInheritPHPUnitTestCaseRule(
            $this->createReflectionProvider()
        );

        // 测试 processNode 方法存在且可调用
        $reflection = new \ReflectionMethod($rule, 'processNode');
        $this->assertTrue($reflection->isPublic());
        $this->assertSame(2, $reflection->getNumberOfParameters());
    }
}
