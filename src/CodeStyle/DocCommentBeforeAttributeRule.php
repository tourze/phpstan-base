<?php

declare(strict_types=1);

namespace Tourze\PHPStanBase\CodeStyle;

use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Trait_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Node>
 */
final class DocCommentBeforeAttributeRule implements Rule
{
    /** @var array<string, true> */
    private array $processed = [];

    /** @var array<string, string|null> */
    private array $fileContentCache = [];

    public function getNodeType(): string
    {
        return Node::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->supportsNode($node)) {
            return [];
        }

        // 检查节点是否支持attrGroups属性
        if (!$this->hasAttributeGroups($node)) {
            return [];
        }

        // 检查是否有属性组
        $attrGroups = $this->getAttributeGroups($node);
        if ([] === $attrGroups) {
            return [];
        }

        $docComment = $node->getDocComment();
        if ($docComment instanceof Doc) {
            $commentKey = $docComment->getStartLine() . ':' . $docComment->getEndLine();
            if (isset($this->processed[$commentKey])) {
                return [];
            }
            $this->processed[$commentKey] = true;
        }

        $violationLine = $this->docCommentLineAfterAttributes($node, $scope);
        if (null === $violationLine) {
            return [];
        }

        return [
            RuleErrorBuilder::message(\sprintf(
                '%s 的 DocBlock 必须位于所有 Attributes 之前。',
                $this->describeNode($node)
            ))
                ->identifier('docComment.beforeAttribute')
                ->line($violationLine)
                ->build(),
        ];
    }

    private function supportsNode(Node $node): bool
    {
        return $node instanceof Class_
            || $node instanceof Interface_
            || $node instanceof Trait_
            || $node instanceof Enum_
            || $node instanceof ClassMethod
            || $node instanceof Function_
            || $node instanceof Property
            || $node instanceof ClassConst;
    }

    /**
     * 检查节点是否支持attrGroups属性
     */
    private function hasAttributeGroups(Node $node): bool
    {
        // 对于支持的节点类型,直接返回true
        return $node instanceof Class_
            || $node instanceof ClassMethod
            || $node instanceof Property
            || $node instanceof ClassConst
            || $node instanceof Function_
            || $node instanceof Interface_
            || $node instanceof Trait_
            || $node instanceof Enum_;
    }

    /**
     * 安全地获取节点的属性组
     * @return array<AttributeGroup>
     */
    private function getAttributeGroups(Node $node): array
    {
        if (!$this->hasAttributeGroups($node)) {
            return [];
        }

        /** @var Class_|ClassMethod|Property|ClassConst|Function_|Interface_|Trait_|Enum_ $node */
        return $node->attrGroups;
    }

    private function docCommentLineAfterAttributes(Node $node, Scope $scope): ?int
    {
        $file = $this->resolveNodeFile($node, $scope);
        if (null === $file) {
            return null;
        }

        $content = $this->getFileContent($file);
        if (null === $content) {
            return null;
        }

        $firstAttrStart = $this->firstAttributeFilePos($node);
        $declarationStart = $this->declarationStartFilePos($node);

        if (null === $firstAttrStart) {
            return null;
        }

        if ($declarationStart <= $firstAttrStart) {
            return null;
        }

        $length = $declarationStart - $firstAttrStart;

        // 确保参数有效
        if ($length <= 0 || $firstAttrStart < 0 || $firstAttrStart >= strlen($content)) {
            return null;
        }

        $snippet = substr($content, $firstAttrStart, $length);

        $position = strpos($snippet, '/**');
        if (false === $position) {
            return null;
        }

        $prefixStart = $firstAttrStart + $position;
        if ($prefixStart >= strlen($content)) {
            return $this->firstAttributeStartLine($node) ?? $node->getStartLine();
        }

        $prefix = substr($content, 0, $prefixStart);

        return substr_count($prefix, "\n") + 1;
    }

    private function resolveNodeFile(Node $node, Scope $scope): ?string
    {
        $traitReflection = $scope->getTraitReflection();
        if (null !== $traitReflection) {
            $traitFile = $traitReflection->getFileName();
            if (is_string($traitFile) && '' !== $traitFile) {
                return $traitFile;
            }
        }

        $nodeFile = $node->getAttribute('fileName');
        if (is_string($nodeFile) && '' !== $nodeFile) {
            return $nodeFile;
        }

        $originalNodeFile = $node->getAttribute('originalFileName');
        if (is_string($originalNodeFile) && '' !== $originalNodeFile) {
            return $originalNodeFile;
        }

        $scopeFile = $scope->getFile();
        if ('' !== $scopeFile) {
            return $scopeFile;
        }

        return null;
    }

    private function getFileContent(string $file): ?string
    {
        if (!array_key_exists($file, $this->fileContentCache)) {
            $content = is_file($file) ? file_get_contents($file) : false;
            $this->fileContentCache[$file] = false !== $content ? $content : null;
        }

        return $this->fileContentCache[$file];
    }

    private function firstAttributeFilePos(Node $node): ?int
    {
        $attrGroups = $this->getAttributeGroups($node);
        if ([] === $attrGroups) {
            return null;
        }

        $pos = null;
        foreach ($attrGroups as $attrGroup) {
            $start = $attrGroup->getStartFilePos();
            // getStartFilePos() 返回 int,不会返回 null
            if (null === $pos || $start < $pos) {
                $pos = $start;
            }
        }

        return $pos;
    }

    private function declarationStartFilePos(Node $node): int
    {
        if ($node instanceof Class_ || $node instanceof Interface_ || $node instanceof Trait_ || $node instanceof Enum_) {
            if (null !== $node->name) {
                return $node->name->getStartFilePos();
            }

            return $node->getStartFilePos();
        }

        if ($node instanceof ClassMethod || $node instanceof Function_) {
            return $node->name->getStartFilePos();
        }

        if ($node instanceof Property) {
            return $this->getPropertyDeclarationPos($node);
        }

        if ($node instanceof ClassConst) {
            return $this->getConstDeclarationPos($node);
        }

        return $node->getStartFilePos();
    }

    private function getPropertyDeclarationPos(Property $node): int
    {
        $firstProperty = $node->props[0] ?? null;
        if (null !== $firstProperty) {
            return $firstProperty->name->getStartFilePos();
        }

        return $node->getStartFilePos();
    }

    private function getConstDeclarationPos(ClassConst $node): int
    {
        $firstConst = $node->consts[0] ?? null;
        if (null !== $firstConst) {
            return $firstConst->name->getStartFilePos();
        }

        return $node->getStartFilePos();
    }

    private function firstAttributeStartLine(Node $node): ?int
    {
        $attrGroups = $this->getAttributeGroups($node);
        if ([] === $attrGroups) {
            return null;
        }

        $line = null;
        foreach ($attrGroups as $attrGroup) {
            $attrLine = $attrGroup->getStartLine();
            if (null === $line || $attrLine < $line) {
                $line = $attrLine;
            }
        }

        return $line;
    }

    private function describeNode(Node $node): string
    {
        if ($node instanceof Class_) {
            return '类';
        }

        if ($node instanceof Interface_) {
            return '接口';
        }

        if ($node instanceof Trait_) {
            return 'Trait';
        }

        if ($node instanceof Enum_) {
            return '枚举';
        }

        if ($node instanceof ClassMethod) {
            return '类方法';
        }

        if ($node instanceof Function_) {
            return '函数';
        }

        if ($node instanceof Property) {
            return '属性';
        }

        if ($node instanceof ClassConst) {
            return '类常量';
        }

        return '结构';
    }
}
