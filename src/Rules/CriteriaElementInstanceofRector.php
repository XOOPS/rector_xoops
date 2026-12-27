<?php

declare(strict_types=1);

namespace Xoops\Rector\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\String_;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * `is_subclass_of($criteria, 'criteriaelement')` → `$criteria instanceof \CriteriaElement`, also for `is_a()`.
 *
 * The class name in quotes is invisible to tools and is often written with wrong letters. `instanceof` is false
 * for null and for any other value that is no object. It is also true for a plain `CriteriaElement`, which nobody
 * creates: it is the empty base class of `Criteria` and `CriteriaCompo`.
 *
 * @license GPL-2.0-or-later
 */
final class CriteriaElementInstanceofRector extends AbstractRector
{
    public function getNodeTypes(): array
    {
        return [FuncCall::class];
    }

    public function refactor(Node $node): ?Node
    {
        if (!$node instanceof FuncCall || $node->isFirstClassCallable() || !$this->isNames($node, ['is_subclass_of', 'is_a'])) {
            return null;
        }
        $args = $node->getArgs();
        if (count($args) !== 2 || $args[0]->unpack || $args[0]->name !== null || $args[1]->name !== null) {
            return null; // a third argument allows a class name in place of an object
        }
        $class = $args[1]->value;
        if (!$class instanceof String_ || strtolower(ltrim($class->value, '\\')) !== 'criteriaelement') {
            return null;
        }

        return new Instanceof_($args[0]->value, new FullyQualified('CriteriaElement'));
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            "Replaces is_subclass_of() and is_a() with the class name 'criteriaelement' in quotes by instanceof.",
            [new CodeSample(
                "if (isset(\$criteria) && is_subclass_of(\$criteria, 'criteriaelement')) {}",
                'if (isset($criteria) && $criteria instanceof \CriteriaElement) {}'
            )]
        );
    }
}
