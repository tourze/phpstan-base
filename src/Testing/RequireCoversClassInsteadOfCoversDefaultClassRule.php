<?php

namespace Tourze\PHPStanBase\Testing;

use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPUnit\Framework\TestCase;

/**
 * PHPStan 规则：禁止使用 @coversDefaultClass 注解，要求改用 CoversClass 注解
 *
 * @implements Rule<Class_>
 */
readonly class RequireCoversClassInsteadOfCoversDefaultClassRule implements Rule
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

        // 检查是否使用了 @coversDefaultClass 注解
        $docComment = $node->getDocComment();
        if (null === $docComment) {
            return [];
        }

        if (!$this->hasCoversDefaultClassAnnotation($docComment)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                '测试类 %s 使用了过时的 @coversDefaultClass 注解，应改用 #[CoversClass(...)] 注解',
                $fullClassName
            ))
                ->line($node->getStartLine())
                ->tip('@coversDefaultClass 注解已过时。请使用 #[CoversClass(ClassName::class)] 注解来明确指定测试覆盖的类。')
                ->identifier('tourze.requireCoversClassInsteadOfCoversDefaultClass')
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

    private function hasCoversDefaultClassAnnotation(Doc $docComment): bool
    {
        $text = $docComment->getText();

        // 检查是否包含 @coversDefaultClass 注解
        return 1 === preg_match('/@coversDefaultClass\s+/', $text);
    }
}
