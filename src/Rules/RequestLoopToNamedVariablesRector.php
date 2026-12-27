<?php

declare(strict_types=1);

namespace Xoops\Rector\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ClosureUse;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\Coalesce;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\If_;
use PhpParser\NodeVisitor;
use Rector\PhpParser\Node\FileNode;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;
use WeakMap;
use Xoops\Rector\Support\VariableUse;

/**
 * Replaces a loop that turns every request value into a variable by one line for each variable that is used:
 *
 *   foreach ($_POST as $k => $v) { ${$k} = $v; }     extract($_POST);
 *   →  $title = \Xmf\Request::getText('title', $title ?? '', 'POST');
 *
 * The value is the raw text, trimmed, so nothing that the page stored so far is cut. Where the variable is used as
 * an array, or is given to a function of the module that may expect one, it is `getVar()` with the raw mask. Where the page asks `isset($name)` or has set `$name = null`, the line stands inside
 * `if (\Xmf\Request::hasVar('name', 'POST'))`, so that the question keeps its meaning.
 *
 * Which names count: variables that the same function or script reads after the loop, also through `global` in its
 * functions. Left out are superglobals, `$xoops…`, the usual variables of a header file (`$helper`, `$adminObject`,
 * `$…Handler`), variables used as an object, parameters, and variables that had a computed value before the loop: the
 * request could replace those so far, which nobody wants.
 *
 * The loop stays when the rule cannot see all names: an include of an own file after it, `eval()`, `compact()` or
 * `get_defined_vars()`, another variable variable, or a body that does more than the assignment.
 *
 * OPT-IN: read every diff, and choose `getInt()`, `getCmd()` or `getString()` where the value is no free text.
 *
 * @license GPL-2.0-or-later
 */
final class RequestLoopToNamedVariablesRector extends AbstractRector
{
    private const SOURCES = ['_GET' => 'GET', '_POST' => 'POST', '_REQUEST' => 'REQUEST'];

    /** @var WeakMap<Stmt, list<Stmt>> */
    private WeakMap $replacements;

    public function __construct()
    {
        $this->replacements = new WeakMap();
    }

    public function getNodeTypes(): array
    {
        // The scopes come first in the traversal; the loops inside are replaced when their turn comes.
        return [FileNode::class, ClassMethod::class, Function_::class, Closure::class, Foreach_::class, Expression::class];
    }

    /** @return Node[]|int|null */
    public function refactor(Node $node): array|int|null
    {
        if ($node instanceof Foreach_ || $node instanceof Expression) {
            $new = $this->replacements[$node] ?? null;

            return $new === [] ? NodeVisitor::REMOVE_NODE : $new;
        }
        if ($node instanceof FileNode || $node instanceof ClassMethod || $node instanceof Function_ || $node instanceof Closure) {
            $given = $node instanceof FileNode ? [] : [...$node->params, ...($node instanceof Closure ? $node->uses : [])];
            $names = array_map(static fn (Param|ClosureUse $item): string => $item->var instanceof Variable && is_string($item->var->name) ? $item->var->name : '', $given);
            $this->planScope((array) $node->stmts, $names, $node instanceof FileNode);
        }

        return null;
    }

    /**
     * @param Stmt[] $stmts
     * @param list<string> $given
     */
    private function planScope(array $stmts, array $given, bool $isScript): void
    {
        $use = new VariableUse($stmts, $given, $isScript, fn (Node $node): bool => $this->source($node) !== null);
        foreach ($use->marked as $loop) {
            $names = $use->namesFilledAt($loop->getStartFilePos());
            if ($names !== null && ($loop instanceof Foreach_ || $loop instanceof Expression) && !$this->isLoopVariableRead($loop, $use)) {
                $source = (string) $this->source($loop);
                $this->replacements[$loop] = array_map(
                    fn (string $name): Stmt => $this->line($name, $source, isset($use->arrays[$name]), isset($use->arrays[$name]) || isset($use->handedOn[$name]), isset($use->asked[$name])),
                    $names,
                );
            }
        }
    }

    /** After the loop its own variables hold the last key and value; code that reads them needs the loop. */
    private function isLoopVariableRead(Foreach_|Expression $loop, VariableUse $use): bool
    {
        foreach ($loop instanceof Foreach_ ? [$loop->keyVar, $loop->valueVar] : [] as $variable) {
            if ($variable instanceof Variable && is_string($variable->name) && $use->isReadAfter($variable->name, $loop->getEndFilePos())) {
                return true;
            }
        }

        return false;
    }

    private function line(string $name, string $source, bool $array, bool $raw, bool $asked): Stmt
    {
        $request = new FullyQualified('Xmf\Request');
        $empty = $array ? new Array_([], ['kind' => Array_::KIND_SHORT]) : new String_('');
        $args = [
            new Arg(new String_($name)),
            new Arg($asked ? $empty : new Coalesce(new Variable($name), $empty)),
            new Arg(new String_($source)),
        ];
        if ($raw) {
            $args[] = new Arg(new String_('none'));
            $args[] = new Arg(new ClassConstFetch($request, 'MASK_ALLOW_RAW'));
        }
        $assign = new Expression(new Assign(new Variable($name), new StaticCall($request, $raw ? 'getVar' : 'getText', $args)));
        if (!$asked) {
            return $assign;
        }

        return new If_(
            new StaticCall(new FullyQualified('Xmf\Request'), 'hasVar', [new Arg(new String_($name)), new Arg(new String_($source))]),
            ['stmts' => [$assign]]
        );
    }

    /** GET, POST or REQUEST when the statement copies all values of it into variables. */
    private function source(Node $stmt): ?string
    {
        if ($stmt instanceof Expression) {
            $call = $stmt->expr;
            if (!$call instanceof FuncCall || $call->isFirstClassCallable() || !$this->isName($call, 'extract')) {
                return null;
            }
            $args = $call->getArgs();
            $flag = $args[1]->value ?? null;
            if (count($args) < 1 || count($args) > 2
                || ($flag !== null && (!$flag instanceof ConstFetch || !$this->isName($flag, 'EXTR_OVERWRITE')))
            ) {
                return null;
            }

            return $this->sourceName($args[0]->value);
        }

        $body = $stmt instanceof Foreach_ && count($stmt->stmts) === 1 && !$stmt->byRef ? $stmt->stmts[0] : null;
        if (!$stmt instanceof Foreach_ || !$body instanceof Expression || !$body->expr instanceof Assign
            || !$stmt->keyVar instanceof Variable || !$stmt->valueVar instanceof Variable
        ) {
            return null;
        }
        $assign = $body->expr;
        $copies = $assign->var instanceof Variable
            && $assign->var->name instanceof Variable
            && $assign->var->name->name === $stmt->keyVar->name
            && $assign->expr instanceof Variable
            && $assign->expr->name === $stmt->valueVar->name;

        return $copies ? $this->sourceName($stmt->expr) : null;
    }

    private function sourceName(Expr $expr): ?string
    {
        return $expr instanceof Variable && is_string($expr->name) ? self::SOURCES[$expr->name] ?? null : null;
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replaces a loop over the request that sets variable variables, and extract(), by one \Xmf\Request call for each variable in use.',
            [new CodeSample(
                "foreach (\$_POST as \$k => \$v) {\n    \${\$k} = \$v;\n}\necho \$title;",
                "\$title = \\Xmf\\Request::getText('title', \$title ?? '', 'POST');\necho \$title;"
            )]
        );
    }
}
