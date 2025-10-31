<?php

declare(strict_types=1);

namespace Tourze\PHPStanBase\Tests\CodeStyle;

use PhpParser\Node;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tourze\PHPStanBase\CodeStyle\DocCommentBeforeAttributeRule;

/**
 * @extends RuleTestCase<DocCommentBeforeAttributeRule>
 *
 * @internal
 */
#[CoversClass(DocCommentBeforeAttributeRule::class)]
final class DocCommentBeforeAttributeRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new DocCommentBeforeAttributeRule();
    }

    public function testGetNodeTypeShouldReturnNode(): void
    {
        $rule = new DocCommentBeforeAttributeRule();

        $this->assertSame(Node::class, $rule->getNodeType());
    }

    public function testRuleDetectsDocCommentAfterAttribute(): void
    {
        $this->analyse([__DIR__ . '/../Fixtures/CodeStyle/DocCommentAfterAttribute.php'], [
            [
                '类 的 DocBlock 必须位于所有 Attributes 之前。',
                8,
            ],
        ]);

        // 确保测试确实检测到了错误 - 无需断言，analyse方法会自动验证
    }

    public function testProcessNode(): void
    {
        $rule = new DocCommentBeforeAttributeRule();

        // 测试 processNode 方法存在且可调用
        $reflection = new \ReflectionMethod($rule, 'processNode');
        $this->assertTrue($reflection->isPublic());
        $this->assertSame(2, $reflection->getNumberOfParameters());
    }

    public function testRuleAllowsDocCommentBeforeAttribute(): void
    {
        $this->analyse([__DIR__ . '/../Fixtures/CodeStyle/DocCommentBeforeAttribute.php'], []);

        // 确保测试通过（没有检测到错误） - 无需断言，analyse方法会自动验证
    }
}
