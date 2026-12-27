<?php

declare(strict_types=1);

namespace Xoops\Rector\Rules;

use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\PostDec;
use PhpParser\Node\Expr\PostInc;
use PhpParser\Node\Expr\PreDec;
use PhpParser\Node\Expr\PreInc;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\PropertyItem;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\NodeVisitor;
use PHPStan\Reflection\ClassReflection;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Declares a property that the class writes (`$this->name = …`) but declares nowhere: `public $name;`.
 *
 * PHP 8.2 reports such a write as deprecated, and PHP 9 will stop there. Public and without a type is what the
 * property was so far.
 *
 * A class is left alone when its parent or a trait cannot be found (the property may be declared there), when it
 * has `__get()` or `__set()`, or when it carries `#[AllowDynamicProperties]`. Make the XOOPS core known to
 * Rector with `withAutoloadPaths()`, or classes that extend `XoopsObject` are all skipped.
 *
 * OPT-IN: a child class that declares the same property as protected, private or with a type stops with a fatal
 * error once the parent has it as public. The rule sees only one class at a time, so load all classes afterwards.
 *
 * @license GPL-2.0-or-later
 */
final class DeclareWrittenPropertyRector extends AbstractRector
{
    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    public function refactor(Node $node): ?Node
    {
        if (!$node instanceof Class_ || $node->isReadonly() || $this->allowsDynamicProperties($node)) {
            return null;
        }
        $written = $this->writtenProperties($node);
        if ($written === []) {
            return null;
        }
        $reflection = $this->fetchClassLikeReflection($node);
        if (!$reflection instanceof ClassReflection || !$this->isFullyKnown($node, $reflection)) {
            return null;
        }

        $new = [];
        foreach ($written as $name) {
            if ($node->getProperty($name) === null && !$reflection->hasNativeProperty($name)) {
                $new[] = new Property(Modifiers::PUBLIC, [new PropertyItem($name)]);
            }
        }
        if ($new === []) {
            return null;
        }

        $position = 0;
        foreach ($node->stmts as $index => $stmt) {
            if ($stmt instanceof TraitUse || $stmt instanceof ClassConst || $stmt instanceof Property) {
                $position = $index + 1;
            }
        }
        array_splice($node->stmts, $position, 0, $new);

        return $node;
    }

    /** @return list<string> */
    private function writtenProperties(Class_ $class): array
    {
        $names = [];
        $this->traverseNodesWithCallable($class->getMethods(), function (Node $inner) use (&$names): ?int {
            if ($inner instanceof ClassLike || $inner instanceof Function_) {
                return NodeVisitor::DONT_TRAVERSE_CHILDREN; // another $this
            }
            if ($inner instanceof Assign || $inner instanceof AssignOp || $inner instanceof AssignRef
                || $inner instanceof PreInc || $inner instanceof PostInc || $inner instanceof PreDec || $inner instanceof PostDec
            ) {
                $name = $this->ownPropertyName($inner->var);
                if ($name !== null) {
                    $names[$name] = $name;
                }
            }

            return null;
        });

        return array_values($names);
    }

    /** The name in `$this->name`, `$this->name[]` and `$this->name['a']['b']`. */
    private function ownPropertyName(Expr $expr): ?string
    {
        while ($expr instanceof ArrayDimFetch) {
            $expr = $expr->var;
        }

        return $expr instanceof PropertyFetch
            && $expr->var instanceof Variable
            && $expr->var->name === 'this'
            && $expr->name instanceof Identifier ? $expr->name->name : null;
    }

    private function allowsDynamicProperties(Class_ $class): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (strtolower($attribute->name->getLast()) === 'allowdynamicproperties') {
                    return true;
                }
            }
        }

        return false;
    }

    private function isFullyKnown(Class_ $class, ClassReflection $reflection): bool
    {
        if ($class->extends instanceof Name && $reflection->getParentClass() === null) {
            return false;
        }
        $traits = 0;
        foreach ($class->getTraitUses() as $use) {
            $traits += count($use->traits);
        }
        if (count($reflection->getTraits()) < $traits) {
            return false;
        }
        for ($current = $reflection; $current !== null; $current = $current->getParentClass()) {
            if ($current->hasNativeMethod('__set') || $current->hasNativeMethod('__get') || $current->allowsDynamicProperties()) {
                return false;
            }
        }

        return true;
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Declares properties that a class writes through $this but declares nowhere.',
            [new CodeSample(
                "final class Counter\n{\n    public function reset(): void\n    {\n        \$this->total = 0;\n    }\n}",
                "final class Counter\n{\n    public \$total;\n    public function reset(): void\n    {\n        \$this->total = 0;\n    }\n}"
            )]
        );
    }
}
