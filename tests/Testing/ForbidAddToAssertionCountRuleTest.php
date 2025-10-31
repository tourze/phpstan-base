<?php

declare(strict_types=1);

namespace Tourze\PHPStanBase\Tests\Testing;

use PhpParser\Node\Expr\MethodCall;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tourze\PHPStanBase\Testing\ForbidAddToAssertionCountRule;

/**
 * @extends RuleTestCase<ForbidAddToAssertionCountRule>
 *
 * @internal
 */
#[CoversClass(ForbidAddToAssertionCountRule::class)]
final class ForbidAddToAssertionCountRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new ForbidAddToAssertionCountRule(
            $this->createReflectionProvider()
        );
    }

    public function testGetNodeTypeShouldReturnMethodCall(): void
    {
        $rule = new ForbidAddToAssertionCountRule(
            $this->createMock(ReflectionProvider::class)
        );

        $this->assertSame(MethodCall::class, $rule->getNodeType());
    }

    public function testProcessNode(): void
    {
        $rule = new ForbidAddToAssertionCountRule(
            $this->createReflectionProvider()
        );

        // 测试 processNode 方法存在且可调用
        $reflection = new \ReflectionMethod($rule, 'processNode');
        $this->assertTrue($reflection->isPublic());
        $this->assertSame(2, $reflection->getNumberOfParameters());
    }
}
