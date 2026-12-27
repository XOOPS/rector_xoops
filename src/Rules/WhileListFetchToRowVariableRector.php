<?php

declare(strict_types=1);

namespace Xoops\Rector\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\List_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\While_;
use PhpParser\NodeVisitor;
use Rector\PhpParser\Node\FileNode;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;
use Xoops\Rector\Support\FetchCallDetector;

/**
 * Takes a row apart inside the loop and not in its condition:
 * `while (list($a, $b) = $db->fetchRow($result))`.
 *
 * After the last row the fetch method returns false, and PHP 8.5 warns "Cannot use bool as array" when false is
 * taken apart, so each such loop gives a warning at its end. The row goes into a variable first. The loop ends
 * under the same condition as before.
 *
 * The variable is `$row`, or `$dbRow`, `$dbRow2`, … when the function or script uses that name already.
 *
 * @license GPL-2.0-or-later
 */
final class WhileListFetchToRowVariableRector extends AbstractRector
{
    use FetchCallDetector;

    public function getNodeTypes(): array
    {
        // One scope at a time, because the new variable needs a free name.
        return [FileNode::class, ClassMethod::class, Function_::class, Closure::class];
    }

    public function refactor(Node $node): ?Node
    {
        $stmts = $node instanceof FileNode || $node instanceof ClassMethod
            || $node instanceof Function_ || $node instanceof Closure ? $node->stmts : null;
        if ($stmts === null) {
            return null;
        }

        /** @var list<While_> $loops */
        $loops = [];
        /** @var array<string, true> $used names in this scope */
        $used = [];
        foreach ($node instanceof FileNode ? [] : [...$node->params, ...($node instanceof Closure ? $node->uses : [])] as $given) {
            if ($given->var instanceof Variable && is_string($given->var->name)) {
                $used[$given->var->name] = true;
            }
        }
        $this->traverseNodesWithCallable($stmts, function (Node $inner) use (&$loops, &$used): ?int {
            if ($inner instanceof ClassLike || $inner instanceof Function_ || $inner instanceof Closure) {
                return NodeVisitor::DONT_TRAVERSE_CHILDREN; // its own scope
            }
            if ($inner instanceof Variable && is_string($inner->name)) {
                $used[$inner->name] = true;
            }
            if ($inner instanceof While_ && $this->matchAssign($inner->cond) !== null) {
                $loops[] = $inner;
            }

            return null;
        });
        if ($loops === []) {
            return null;
        }

        $name = $this->freeName($used);
        foreach ($loops as $loop) {
            /** @var Assign $assign */
            $assign = $this->matchAssign($loop->cond);
            $list = $assign->var;
            $assign->var = new Variable($name); // in place: keeps the parentheses around it
            array_unshift($loop->stmts, new Expression(new Assign($list, new Variable($name))));
        }

        return $node;
    }

    /** `list(…) = fetch()`, also as `false !== (list(…) = fetch())` and the mirrored form. */
    private function matchAssign(Expr $cond): ?Assign
    {
        foreach ($cond instanceof NotIdentical ? [$cond->left, $cond->right] : [$cond] as $expr) {
            if ($expr instanceof Assign
                && ($expr->var instanceof List_ || $expr->var instanceof Array_)
                && $this->isFetchCall($expr->expr)
            ) {
                return $expr;
            }
        }

        return null;
    }

    /** @param array<string, true> $used */
    private function freeName(array $used): string
    {
        $name = 'row';
        for ($i = 1; isset($used[$name]); ++$i) {
            $name = 'dbRow' . ($i > 1 ? $i : '');
        }

        return $name;
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Moves the destructuring of a fetched row from the condition of a while loop into its body.',
            [new CodeSample(
                "while (list(\$id, \$title) = \$xoopsDB->fetchRow(\$result)) {\n    echo \$title;\n}",
                "while (\$row = \$xoopsDB->fetchRow(\$result)) {\n    list(\$id, \$title) = \$row;\n    echo \$title;\n}"
            )]
        );
    }
}
