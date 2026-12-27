<?php

declare(strict_types=1);

namespace Xoops\Rector\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Equal;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotEqual;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\ConstFetch;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\UnionType;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Forces strict comparison with true, false and null, but only where the result stays the same:
 *
 *   $x == true   →  $x === true    when $x is a boolean
 *   $x == false  →  $x === false   when $x is a boolean or an object
 *   $x == null   →  $x === null    when $x is null or an object
 *
 * ...and the forms with != and with the literal on the left side.
 *
 * Any other comparison stays as it is. A yes/no setting (`$helper->getConfig('x') == true`) and a value from the
 * database are the number 1 or the text '1', never true: with `===` the condition is never met, and the feature is
 * switched off without a message. Only types that PHP itself enforces count here, not the ones in doc comments.
 *
 * @license GPL-2.0-or-later
 */
final class BooleanLiteralStrictComparisonRector extends AbstractRector
{
    public function getNodeTypes(): array
    {
        return [Equal::class, NotEqual::class];
    }

    public function refactor(Node $node): ?Node
    {
        if (!$node instanceof Equal && !$node instanceof NotEqual) {
            return null;
        }

        $literal = $this->literalName($node->right);
        $other = $node->left;
        if ($literal === null) {
            $literal = $this->literalName($node->left);
            $other = $node->right;
        }
        if ($literal === null || !$this->isSafe($this->getNativeType($other), $literal)) {
            return null;
        }

        // Do NOT copy attributes — origNode would still point to Equal/NotEqual
        // and PhpParser's format-preserving pretty printer would assert mismatch.
        return $node instanceof Equal
            ? new Identical($node->left, $node->right)
            : new NotIdentical($node->left, $node->right);
    }

    private function literalName(Expr $expr): ?string
    {
        $name = $expr instanceof ConstFetch ? strtolower((string) $expr->name) : '';

        return in_array($name, ['true', 'false', 'null'], true) ? $name : null;
    }

    private function isSafe(Type $type, string $literal): bool
    {
        foreach ($type instanceof UnionType ? $type->getTypes() : [$type] as $part) {
            $safe = match ($literal) {
                'true' => $part->isBoolean()->yes(),
                'false' => $part->isBoolean()->yes() || $this->isPlainObject($part),
                default => $part->isNull()->yes() || $this->isPlainObject($part),
            };
            if (!$safe) {
                return false;
            }
        }

        return true;
    }

    /** An empty SimpleXMLElement is the one object that is loosely equal to false and null. */
    private function isPlainObject(Type $type): bool
    {
        return $type->getObjectClassNames() !== [] && (new ObjectType('SimpleXMLElement'))->isSuperTypeOf($type)->no();
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Forces strict comparison (===, !==) with true, false and null where the type of the other side is known to allow it.',
            [new CodeSample(
                <<<'CODE'
if (is_file($file) == true) {}
if ($helper->getConfig('active') == true) {}
CODE,
                <<<'CODE'
if (is_file($file) === true) {}
if ($helper->getConfig('active') == true) {}
CODE
            )]
        );
    }
}
