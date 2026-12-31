<?php

declare(strict_types=1);

namespace Xoops\Rector\Rules;

use PhpParser\Comment;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp\Concat as AppendText;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Do_;
use PhpParser\Node\Stmt\Echo_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\For_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\Switch_;
use PhpParser\Node\Stmt\While_;
use PhpParser\NodeVisitor;
use Rector\PHPStan\ScopeFetcher;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;
use Xoops\Rector\Support\GroupByInspector;

/**
 * Finds queries that MySQL refuses in its standard settings (error 1055, ONLY_FULL_GROUP_BY), and writes a comment
 * above them. The query itself stays as it is: only a person knows which row of a group the page needs.
 *
 * Run it with --dry-run to get a list of the places. It follows a query that is put together in one variable
 * (`$sql = 'SELECT ...'; $sql .= ' GROUP BY ...';`), but not across functions or classes.
 * When the branches of an if give the variable different texts, the last one counts.
 *
 * @license GPL-2.0-or-later
 */
final class MarkGroupByToCheckRector extends AbstractRector
{
    private const MARK = 'TODO GROUP BY:';
    private const CLOSURE = 'xoops_closure';
    private const GUIDE = 'https://xoops.github.io/xoops-docs/2.7/module-guide/database/group-by/';

    /** @var array<string, string> what is known about the text in each variable */
    private array $texts = [];

    /** The function that $texts belongs to; a closure has variables of its own. */
    private string $place = '';

    /** @var array<string, array<string, string>> */
    private array $outer = [];

    /** @var array<int, array<string, string>> texts that a closure takes along with use (...) */
    private array $captured = [];

    public function getNodeTypes(): array
    {
        return [Closure::class, Expression::class, Return_::class, Echo_::class, If_::class, While_::class, Do_::class, For_::class, Foreach_::class, Switch_::class];
    }

    public function refactor(Node $node): ?Node
    {
        if ($node instanceof Closure) {
            $this->enter($node);
            $names = [];
            foreach ($node->uses as $use) {
                if (!$use->byRef && is_string($use->var->name)) {
                    $names[$use->var->name] = true;
                }
            }
            $this->captured[$node->getStartFilePos()] = array_intersect_key($this->texts, $names);
            // An inner closure comes later and replaces the number.
            $this->traverseNodesWithCallable($node->stmts, static function (Node $inner) use ($node): ?int {
                $inner->setAttribute(self::CLOSURE, $node->getStartFilePos());

                return null;
            });

            return null;
        }
        $this->enter($node);

        $refused = match (true) {
            $node instanceof Expression => $this->inExpression($node->expr),
            $node instanceof If_ => $this->inside([$node->cond, ...array_column($node->elseifs, 'cond')]),
            $node instanceof While_, $node instanceof Do_, $node instanceof Switch_ => $this->inside($node->cond),
            $node instanceof For_ => $this->inside([...$node->init, ...$node->cond, ...$node->loop]),
            $node instanceof Foreach_ => $this->inside($node->expr),
            $node instanceof Echo_ => $this->inside($node->exprs),
            $node instanceof Return_ => $node->expr instanceof Expr ? $this->inside($node->expr) : [],
            default => [],
        };
        if ($refused === [] || $this->isMarked($node)) {
            return null;
        }

        $columns = in_array('*', array_map(static fn (string $column): string => substr($column, -1), $refused), true)
            ? 'all columns (*)'
            : implode(', ', $refused);
        $node->setAttribute('comments', [
            ...$node->getComments(),
            new Comment('// ' . self::MARK . " MySQL can refuse {$columns} here (error 1055). See " . self::GUIDE),
        ]);

        return $node;
    }

    /**
     * Keeps the variables of files, functions and closures apart.
     */
    private function enter(Node $node): void
    {
        $scope = ScopeFetcher::fetch($node);
        $file = $scope->getFile();
        $closure = $node->getAttribute(self::CLOSURE);
        $place = $file . '|' . $scope->getClassReflection()?->getName() . '|' . $scope->getFunctionName() . '|' . $closure;
        if ($place === $this->place) {
            return;
        }
        $this->outer = str_starts_with($this->place, $file . '|') ? [...$this->outer, $this->place => $this->texts] : [];
        $this->texts = $this->captured[$closure] ?? $this->outer[$place] ?? [];
        unset($this->captured[$closure]);
        $this->place = $place;
    }

    /**
     * @return list<string>
     */
    private function inExpression(Expr $expr): array
    {
        if (($expr instanceof Assign || $expr instanceof AppendText) && $expr->var instanceof Variable && is_string($expr->var->name)) {
            $name = $expr->var->name;
            $text = $this->textOf($expr->expr);
            if ($expr instanceof AppendText) {
                $before = $this->texts[$name] ?? '';
                $this->texts[$name] = $before . ($text ?? GroupByInspector::UNKNOWN);

                // What was wrong before this line has its mark already.
                $new = array_diff(GroupByInspector::refusedColumns($this->texts[$name]), GroupByInspector::refusedColumns($before));

                return array_values(array_unique([...$new, ...$this->inside($expr->expr)]));
            }
            unset($this->texts[$name]);
            if ($text !== null) {
                $this->texts[$name] = $text;
            }
        }

        return $this->inside($expr);
    }

    /**
     * @param Node|Node[] $nodes
     *
     * @return list<string>
     */
    private function inside(Node|array $nodes): array
    {
        $refused = [];
        $this->traverseNodesWithCallable($nodes, function (Node $node) use (&$refused): ?int {
            if ($node instanceof FunctionLike) {
                return NodeVisitor::DONT_TRAVERSE_CURRENT_AND_CHILDREN;
            }
            // A variable alone was checked where it got its text.
            $text = $node instanceof Expr && !$node instanceof Variable ? $this->textOf($node) : null;
            // In '<p>' . $db->getOne('SELECT ...') . '</p>', the query is further inside.
            if ($text === null || !GroupByInspector::isQuery($text)) {
                return null;
            }
            $refused = [...$refused, ...GroupByInspector::refusedColumns($text)];

            return NodeVisitor::DONT_TRAVERSE_CURRENT_AND_CHILDREN;
        });

        return array_values(array_unique($refused));
    }

    /**
     * The text of an expression as far as it is known, or null when it is no text.
     */
    private function textOf(Expr $expr): ?string
    {
        if ($expr instanceof String_) {
            return $expr->value;
        }
        if ($expr instanceof InterpolatedString) {
            $text = '';
            foreach ($expr->parts as $part) {
                $text .= $part instanceof InterpolatedStringPart ? $part->value : ($this->textOf($part) ?? GroupByInspector::UNKNOWN);
            }

            return $text;
        }
        if ($expr instanceof Concat) {
            return ($this->textOf($expr->left) ?? GroupByInspector::UNKNOWN) . ($this->textOf($expr->right) ?? GroupByInspector::UNKNOWN);
        }
        if ($expr instanceof Variable && is_string($expr->name)) {
            return $this->texts[$expr->name] ?? null;
        }
        if ($expr instanceof FuncCall && $this->isName($expr, 'sprintf') && ($expr->args[0] ?? null) instanceof Arg) {
            $format = $this->textOf($expr->args[0]->value);

            return $format === null ? null : preg_replace_callback(
                '~%%|%(?:\d+\$)?[-+0]*\d*(?:\.\d+)?[a-zA-Z]~',
                static fn (array $match): string => $match[0] === '%%' ? '%' : GroupByInspector::UNKNOWN,
                $format,
            );
        }

        return null;
    }

    private function isMarked(Node $node): bool
    {
        foreach ($node->getComments() as $comment) {
            if (str_contains($comment->getText(), self::MARK)) {
                return true;
            }
        }

        return false;
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Marks queries whose columns are not all in GROUP BY, because MySQL refuses them in its standard settings',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                        $sql = 'SELECT * FROM ' . $xoopsDB->prefix('links_broken') . ' GROUP BY lid';
                        CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                        // TODO GROUP BY: MySQL can refuse all columns (*) here (error 1055). See https://xoops.github.io/xoops-docs/2.7/module-guide/database/group-by/
                        $sql = 'SELECT * FROM ' . $xoopsDB->prefix('links_broken') . ' GROUP BY lid';
                        CODE_SAMPLE
                ),
            ]
        );
    }
}
