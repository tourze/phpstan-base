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
 * PHPStan 规则：非抽象的 TestCase 子类必须有 CoversClass 注解
 *
 * @implements Rule<Class_>
 */
readonly class RequireCoversClassForNonAbstractTestCaseRule implements Rule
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

        // 如果是抽象类，不需要 CoversClass 注解
        if ($node->isAbstract()) {
            return [];
        }

        // 检查是否有 CoversClass 注解
        if ($this->hasCoversClassAttribute($node)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                '非抽象测试类 %s 必须使用 #[CoversClass(...)] 注解指定测试覆盖的类',
                $fullClassName
            ))
                ->line($node->getStartLine())
                ->tip('每个具体的测试类都应该明确指定它测试的目标类。请添加 #[CoversClass(ClassName::class)] 注解。')
                ->identifier('tourze.requireCoversClassForNonAbstractTestCase')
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

    private function hasCoversClassAttribute(Class_ $node): bool
    {
        foreach ($node->attrGroups as $attrGroup) {
            foreach ($attrGroup->attrs as $attr) {
                $attrName = $attr->name->toString();

                if ('CoversClass' === $attrName
                    || 'PHPUnit\Framework\Attributes\CoversClass' === $attrName
                    || str_ends_with($attrName, '\CoversClass')) {
                    return true;
                }
            }
        }

        return false;
    }
}
