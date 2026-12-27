<?php

declare(strict_types=1);

namespace Xoops\Rector\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\BooleanOr;
use PhpParser\Node\Expr\ErrorSuppress;
use PhpParser\Node\Expr\Exit_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Stmt\Expression;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Repairs `$result = $db->query($sql) || exit('Error');`.
 *
 * `||` binds tighter than `=`, so `$result` holds only true and never the query result: the loop that reads
 * it stays empty and no message appears. It usually comes from an automatic change of `or` into `||`. The
 * assignment gets its own parentheses: `($result = $db->query($sql)) || exit('Error');`.
 *
 * Only a whole statement is rewritten whose left side is a function or method call that is not known to return
 * a boolean, and whose right side leaves the page or reports the fault: `exit`/`die`, `throw`,
 * `trigger_error()`, `redirect_header()`. An ordinary `$allowed = $a || $b;` stays as it is.
 *
 * NOTE: this repairs a mistake, so the behaviour changes: code that never got data gets it now.
 *
 * @license GPL-2.0-or-later
 */
final class AssignmentBeforeOrExitRector extends AbstractRector
{
    private const FAILURE_FUNCTIONS = ['trigger_error', 'redirect_header'];

    public function getNodeTypes(): array
    {
        return [Expression::class];
    }

    public function refactor(Node $node): ?Node
    {
        if (!$node instanceof Expression || !$node->expr instanceof Assign) {
            return null;
        }
        $assign = $node->expr;
        $or = $assign->expr;
        if (!$or instanceof BooleanOr || !$this->isValueCall($or->left) || !$this->isFailure($or->right)) {
            return null;
        }
        $node->expr = new BooleanOr(new Assign($assign->var, $or->left), $or->right);

        return $node;
    }

    private function isValueCall(Expr $expr): bool
    {
        $call = $expr instanceof ErrorSuppress ? $expr->expr : $expr;
        if (!$call instanceof FuncCall
            && !$call instanceof MethodCall
            && !$call instanceof NullsafeMethodCall
            && !$call instanceof StaticCall
        ) {
            return false;
        }

        // is_file() || exit(): true is the value that was wanted.
        return !$this->getType($call)->isBoolean()->yes();
    }

    private function isFailure(Expr $expr): bool
    {
        return $expr instanceof Exit_
            || $expr instanceof Throw_
            || ($expr instanceof FuncCall && $this->isNames($expr, self::FAILURE_FUNCTIONS));
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Puts the assignment of `$result = call() || exit()` in parentheses, so that $result holds the result and not true.',
            [new CodeSample(
                "\$result = \$xoopsDB->query(\$sql) || exit('Error');",
                "(\$result = \$xoopsDB->query(\$sql)) || exit('Error');"
            )]
        );
    }
}
