<?php

declare(strict_types=1);

namespace Tourze\PHPStanBase\Tests\Testing;

use PhpParser\Node\Stmt\Class_;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tourze\PHPStanBase\Testing\RequireCoversClassForNonAbstractTestCaseRule;

/**
 * @extends RuleTestCase<RequireCoversClassForNonAbstractTestCaseRule>
 *
 * @internal
 */
#[CoversClass(RequireCoversClassForNonAbstractTestCaseRule::class)]
final class RequireCoversClassForNonAbstractTestCaseRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RequireCoversClassForNonAbstractTestCaseRule(
            $this->createReflectionProvider()
        );
    }

    public function testGetNodeTypeShouldReturnClass(): void
    {
        $rule = new RequireCoversClassForNonAbstractTestCaseRule(
            $this->createMock(ReflectionProvider::class)
        );

        $this->assertSame(Class_::class, $rule->getNodeType());
    }

    public function testProcessNode(): void
    {
        $rule = new RequireCoversClassForNonAbstractTestCaseRule(
            $this->createReflectionProvider()
        );

        // 测试 processNode 方法存在且可调用
        $reflection = new \ReflectionMethod($rule, 'processNode');
        $this->assertTrue($reflection->isPublic());
        $this->assertSame(2, $reflection->getNumberOfParameters());
    }
}
