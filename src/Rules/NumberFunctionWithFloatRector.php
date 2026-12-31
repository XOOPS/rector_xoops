<?php

declare(strict_types=1);

namespace Xoops\Rector\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Div;
use PhpParser\Node\Expr\BinaryOp\Minus;
use PhpParser\Node\Expr\BinaryOp\Mul;
use PhpParser\Node\Expr\BinaryOp\Plus;
use PhpParser\Node\Expr\Cast\Double;
use PhpParser\Node\Expr\FuncCall;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\UnionType;
use Rector\PHPStan\ScopeFetcher;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Gives number_format(), round(), floor() and ceil() a number: `number_format((float) $rating, 2)`.
 *
 * The database returns numbers as text. In a file with strict types, these functions stop with a TypeError then.
 * All four return the same type as before. A value that is known to be a number stays as it is, and so do files
 * without strict types: PHP converts the text there.
 *
 * @license GPL-2.0-or-later
 */
final class NumberFunctionWithFloatRector extends AbstractRector
{
    private const FUNCTIONS = ['number_format', 'round', 'floor', 'ceil'];

    public function getNodeTypes(): array
    {
        return [FuncCall::class];
    }

    public function refactor(Node $node): ?Node
    {
        if (!$node instanceof FuncCall || !$this->isNames($node, self::FUNCTIONS)) {
            return null;
        }
        $argument = $this->numberOf($node);
        if ($argument === null || $this->isNumber($argument->value)) {
            return null;
        }
        if (!ScopeFetcher::fetch($node)->isDeclareStrictTypes()) {
            return null;
        }
        $argument->value = new Double($argument->value, ['kind' => Double::KIND_FLOAT]);

        return $node;
    }

    private function numberOf(FuncCall $call): ?Arg
    {
        foreach ($call->args as $position => $argument) {
            if (!$argument instanceof Arg || $argument->unpack) {
                return null;
            }
            if ($argument->name?->name === 'num' || ($position === 0 && $argument->name === null)) {
                return $argument;
            }
        }

        return null;
    }

    private function isNumber(Expr $expr): bool
    {
        // $sum / $count is a number, whatever the two are
        return $expr instanceof Div
            || $expr instanceof Minus
            || $expr instanceof Mul
            || $expr instanceof Plus
            || (new UnionType([new IntegerType(), new FloatType()]))->isSuperTypeOf($this->getType($expr))->yes();
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Casts the first argument of number_format(), round(), floor() and ceil() to float in files with strict types',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                        declare(strict_types=1);

                        [$rating] = $xoopsDB->fetchRow($result);
                        echo number_format($rating, 2);
                        CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                        declare(strict_types=1);

                        [$rating] = $xoopsDB->fetchRow($result);
                        echo number_format((float) $rating, 2);
                        CODE_SAMPLE
                ),
            ]
        );
    }
}
