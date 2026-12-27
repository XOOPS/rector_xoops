<?php

declare(strict_types=1);

namespace Xoops\Rector\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\List_;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Stmt\Expression;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;
use Xoops\Rector\Support\FetchCallDetector;

/**
 * Gives `[$a, $b] = $db->fetchRow($result);` a row of nulls for the case that the query found nothing.
 *
 * The fetch method returns false then. Every variable became null without a message up to PHP 8.4; PHP 8.5 warns
 * "Cannot use bool as array". With `?: [null, null]` the variables get the same null and there is no warning.
 *
 * Only a whole statement is changed. Nested lists and references are left alone.
 *
 * @license GPL-2.0-or-later
 */
final class ListFetchWithNullRowRector extends AbstractRector
{
    use FetchCallDetector;

    private const LONG_ROW = 6;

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
        if (!($assign->var instanceof List_ || $assign->var instanceof Array_) || !$this->isFetchCall($assign->expr)) {
            return null;
        }
        $nullRow = $this->nullRow($assign->var->items);
        if ($nullRow === null) {
            return null;
        }
        $assign->expr = new Ternary($assign->expr, null, $nullRow);

        return $node;
    }

    /** @param array<ArrayItem|null> $items */
    private function nullRow(array $items): ?Expr
    {
        $row = [];
        $keyed = false;
        foreach ($items as $item) {
            if ($item === null) { // a gap: [, $b]
                $row[] = new ArrayItem($this->null());
                continue;
            }
            if ($item->byRef || $item->unpack || $item->value instanceof List_ || $item->value instanceof Array_) {
                return null;
            }
            $keyed = $keyed || $item->key !== null;
            $row[] = new ArrayItem($this->null(), $item->key === null ? null : clone $item->key);
        }
        if ($row === []) {
            return null;
        }
        if (!$keyed && count($row) > self::LONG_ROW) {
            return new FuncCall(new FullyQualified('array_fill'), [
                new Arg(new Int_(0)),
                new Arg(new Int_(count($row))),
                new Arg($this->null()),
            ]);
        }

        return new Array_($row, ['kind' => Array_::KIND_SHORT]);
    }

    private function null(): ConstFetch
    {
        return new ConstFetch(new Name('null'));
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Adds a row of nulls to the destructuring of a fetched row, for a query that found nothing.',
            [new CodeSample(
                '[$id, $title] = $xoopsDB->fetchRow($result);',
                '[$id, $title] = $xoopsDB->fetchRow($result) ?: [null, null];'
            )]
        );
    }
}
