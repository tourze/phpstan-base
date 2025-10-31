<?php

namespace Tourze\PHPStanBase\Testing;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPUnit\Framework\TestCase;

/**
 * PHPStan 规则：使用 CoversNothing 注解的具体测试类必须改用 CoversClass
 *
 * @implements Rule<Class_>
 */
readonly class RequireCoversClassForConcreteTestCaseRule implements Rule
{
    public function __construct(
        private readonly ReflectionProvider $reflectionProvider,
    ) {
    }

    public function getNodeType(): string
    {
        return Class_::class;
    }

    /**
     * @param Class_ $node
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (null === $node->name) {
            return [];
        }

        $className = $node->name->toString();
        $namespace = $scope->getNamespace();
        $fullClassName = null !== $namespace ? $namespace . '\\' . $className : $className;

        if (!$this->reflectionProvider->hasClass($fullClassName)) {
            return [];
        }

        $classReflection = $this->reflectionProvider->getClass($fullClassName);

        // 只检查继承自 TestCase 的类
        if (!$this->isTestCase($classReflection)) {
            return [];
        }

        // 如果是抽象类，允许使用 CoversNothing
        if ($node->isAbstract()) {
            return [];
        }

        // 检查是否使用了 CoversNothing 注解
        if (!$this->hasCoversNothingAttribute($node)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                '具体测试类 %s 不应使用 #[CoversNothing] 注解，应改用 #[CoversClass(...)] 指定测试目标',
                $fullClassName
            ))
                ->line($node->getStartLine())
                ->tip('CoversNothing 注解仅适用于抽象测试类。具体测试类应明确指定测试覆盖的类。')
                ->identifier('tourze.requireCoversClassForConcreteTestCase')
                ->build(),
        ];
    }

    private function isTestCase(ClassReflection $classReflection): bool
    {
        if (!$this->reflectionProvider->hasClass(TestCase::class)) {
            return false;
        }

        $testCaseReflection = $this->reflectionProvider->getClass(TestCase::class);

        return $classReflection->isSubclassOfClass($testCaseReflection);
    }

    private function hasCoversNothingAttribute(Class_ $node): bool
    {
        foreach ($node->attrGroups as $attrGroup) {
            foreach ($attrGroup->attrs as $attr) {
                $attrName = $attr->name->toString();

                if ('CoversNothing' === $attrName
                    || 'PHPUnit\Framework\Attributes\CoversNothing' === $attrName
                    || str_ends_with($attrName, '\CoversNothing')) {
                    return true;
                }
            }
        }

        return false;
    }
}
