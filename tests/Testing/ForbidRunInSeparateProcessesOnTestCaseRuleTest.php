<?php

declare(strict_types=1);

namespace Tourze\PHPStanBase\Tests\Testing;

use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tourze\PHPStanBase\Testing\ForbidRunInSeparateProcessesOnTestCaseRule;

/**
 * @extends RuleTestCase<ForbidRunInSeparateProcessesOnTestCaseRule>
 *
 * @internal
 */
#[CoversClass(ForbidRunInSeparateProcessesOnTestCaseRule::class)]
final class ForbidRunInSeparateProcessesOnTestCaseRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new ForbidRunInSeparateProcessesOnTestCaseRule();
    }

    public function testGetNodeTypeShouldReturnInClassNode(): void
    {
        $rule = new ForbidRunInSeparateProcessesOnTestCaseRule();

        $this->assertSame(InClassNode::class, $rule->getNodeType());
    }

    public function testProcessNode(): void
    {
        $rule = new ForbidRunInSeparateProcessesOnTestCaseRule();

        // 测试 processNode 方法存在且可调用
        $reflection = new \ReflectionMethod($rule, 'processNode');
        $this->assertTrue($reflection->isPublic());
        $this->assertSame(2, $reflection->getNumberOfParameters());
    }
}
