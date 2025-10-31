<?php

declare(strict_types=1);

namespace Tourze\PHPStanBase\Tests\Testing;

use PhpParser\Node\Stmt\Class_;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tourze\PHPStanBase\Testing\RequireCoversClassInsteadOfCoversDefaultClassRule;

/**
 * @extends RuleTestCase<RequireCoversClassInsteadOfCoversDefaultClassRule>
 *
 * @internal
 */
#[CoversClass(RequireCoversClassInsteadOfCoversDefaultClassRule::class)]
final class RequireCoversClassInsteadOfCoversDefaultClassRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RequireCoversClassInsteadOfCoversDefaultClassRule(
            $this->createReflectionProvider()
        );
    }

    public function testGetNodeTypeShouldReturnClass(): void
    {
        $rule = new RequireCoversClassInsteadOfCoversDefaultClassRule(
            $this->createMock(ReflectionProvider::class)
        );

        $this->assertSame(Class_::class, $rule->getNodeType());
    }

    public function testProcessNode(): void
    {
        $rule = new RequireCoversClassInsteadOfCoversDefaultClassRule(
            $this->createReflectionProvider()
        );

        // 测试 processNode 方法存在且可调用
        $reflection = new \ReflectionMethod($rule, 'processNode');
        $this->assertTrue($reflection->isPublic());
        $this->assertSame(2, $reflection->getNumberOfParameters());
    }
}
