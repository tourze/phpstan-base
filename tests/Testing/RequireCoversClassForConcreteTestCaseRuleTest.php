<?php

declare(strict_types=1);

namespace Tourze\PHPStanBase\Tests\Testing;

use PhpParser\Node\Stmt\Class_;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tourze\PHPStanBase\Testing\RequireCoversClassForConcreteTestCaseRule;

/**
 * @extends RuleTestCase<RequireCoversClassForConcreteTestCaseRule>
 *
 * @internal
 */
#[CoversClass(RequireCoversClassForConcreteTestCaseRule::class)]
final class RequireCoversClassForConcreteTestCaseRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RequireCoversClassForConcreteTestCaseRule(
            $this->createReflectionProvider()
        );
    }

    public function testGetNodeTypeShouldReturnClass(): void
    {
        $rule = new RequireCoversClassForConcreteTestCaseRule(
            $this->createMock(ReflectionProvider::class)
        );

        $this->assertSame(Class_::class, $rule->getNodeType());
    }

    public function testProcessNode(): void
    {
        $rule = new RequireCoversClassForConcreteTestCaseRule(
            $this->createReflectionProvider()
        );

        // 测试 processNode 方法存在且可调用
        $reflection = new \ReflectionMethod($rule, 'processNode');
        $this->assertTrue($reflection->isPublic());
        $this->assertSame(2, $reflection->getNumberOfParameters());
    }
}
