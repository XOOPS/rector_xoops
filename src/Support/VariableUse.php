<?php

declare(strict_types=1);

namespace Xoops\Rector\Support;

use Closure as Test;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Eval_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Include_;
use PhpParser\Node\Expr\Isset_;
use PhpParser\Node\Expr\List_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\UnaryMinus;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Global_;
use PhpParser\Node\Stmt\Static_;
use PhpParser\Node\Stmt\Unset_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitorAbstract;

/**
 * Which variables one function body or script reads and writes, and where. Used to find the names that a statement
 * such as `extract($_POST)` has to deliver.
 *
 * @license GPL-2.0-or-later
 */
final class VariableUse extends NodeVisitorAbstract
{
    private const ARRAY_FUNCTIONS = ['implode', 'count', 'sizeof', 'is_array', 'each', 'reset', 'current', 'key', 'next', 'end'];
    private const SEARCH_FUNCTIONS = ['in_array', 'array_search', 'array_key_exists', 'key_exists'];
    private const TEXT_METHODS = ['escape', 'quote', 'quotestring', 'htmlspecialchars', 'displaytarea', 'addslashes', 'stripslashesgpc', 'censorstring'];
    private const HARMLESS_INCLUDE = '~(^|/)(header|footer|cp_header|cp_functions|admin_header|admin_footer|mainfile|pagenav|xoopsformloader|xoopslists|xoopstree|xoopsmailer|uploader|template|comment_view)\.php$|/class/|/language/|vendor/~i';

    /** Set by the header file of nearly every module, and never meant to come from the request. */
    private const FROM_HEADER = '~^(GLOBALS|this|myts|_.*|xoops.*|adminObject|helper|utility|utilities|configurator|db|moduleDirName(Upper)?|path(Mod)?Icon\d+|.*Handler)$~i';

    /** @var list<Node> the statements that the test found */
    public array $marked = [];
    /** @var array<string, true> variables used as an array */
    public array $arrays = [];
    /** @var array<string, true> variables given to a function or method whose parameters are not known here */
    public array $handedOn = [];
    /** @var array<string, true> variables that stand in an isset() */
    public array $asked = [];

    /** @var array<string, true> variables used as an object, which no request value can be */
    private array $objects = [];
    /** @var array<string, list<int>> */
    private array $reads = [];
    /** @var array<string, list<array{int, bool, int}>> position, a plain default?, valid up to which position? */
    private array $writes = [];
    /** @var array<int, true> variable nodes that are written, by object id */
    private array $targets = [];
    /** @var list<int> end of each block around the current node: a value set in a block counts only up to its end */
    private array $blockEnds = [];
    /** A function that fills a global variable hands the value to code that cannot be seen here. */
    private bool $hasGlobals = false;
    /** Position of the last statement that may use variables that cannot be seen here. */
    private int $lastUnknown = -1;

    /**
     * @param Stmt[] $stmts
     * @param list<string> $given names that have a value from the start: parameters
     * @param Test(Node): bool $isMarked
     */
    public function __construct(array $stmts, array $given, private readonly bool $isScript, private readonly Test $isMarked)
    {
        foreach ($given as $name) {
            $this->writes[$name][] = [-1, false, PHP_INT_MAX];
        }
        (new NodeTraverser($this))->traverse($stmts);
    }

    /**
     * Names that get their value from a statement at this position, or null when they cannot all be known.
     *
     * @return list<string>|null
     */
    public function namesFilledAt(int $position): ?array
    {
        if ($this->lastUnknown > $position || $this->hasGlobals) {
            return null;
        }

        return array_values(array_filter(array_keys($this->reads), fn (string $name): bool => $this->isFilledAt($name, $position)));
    }

    /** Is the value that the variable has at this position read later? Also true when that cannot be seen. */
    public function isReadAfter(string $name, int $position): bool
    {
        return $this->lastUnknown > $position || $this->readsOfValueAt($name, $position) !== [];
    }

    /** @return array<int> reads after the position that no later write covers */
    private function readsOfValueAt(string $name, int $position): array
    {
        $reads = array_filter($this->reads[$name] ?? [], static fn (int $read): bool => $read > $position);
        foreach ($this->writes[$name] ?? [] as [$written, , $until]) {
            if ($written > $position) {
                $reads = array_filter($reads, static fn (int $read): bool => $read <= $written || $read > $until);
            }
        }

        return $reads;
    }

    private function isFilledAt(string $name, int $position): bool
    {
        if (isset($this->objects[$name]) || preg_match(self::FROM_HEADER, $name) === 1) {
            return false;
        }
        foreach ($this->writes[$name] ?? [] as [$written, $plain]) {
            if ($written < $position && !$plain) {
                return false; // the page computed it; the request must not replace it
            }
        }

        return $this->readsOfValueAt($name, $position) !== [];
    }

    public function enterNode(Node $node): ?int
    {
        if ($node instanceof ClassLike || $node instanceof Function_) {
            foreach ($this->isScript ? (new NodeFinder())->findInstanceOf($node, Global_::class) : [] as $global) {
                foreach ($global->vars as $var) {
                    $this->read($var, PHP_INT_MAX);
                }
            }

            return NodeVisitor::DONT_TRAVERSE_CHILDREN;
        }
        if ($node instanceof Closure) {
            foreach ($node->uses as $use) {
                $this->read($use->var, $node->getStartFilePos());
            }

            return NodeVisitor::DONT_TRAVERSE_CHILDREN;
        }
        if (($this->isMarked)($node)) {
            $this->marked[] = $node;

            return NodeVisitor::DONT_TRAVERSE_CHILDREN;
        }

        $body = $this->blockBody($node);
        if ($body !== null) {
            $last = end($body); // not the end of the node: `else` and `catch` come after the body
            $this->blockEnds[] = $last instanceof Node ? $last->getEndFilePos() : $node->getStartFilePos();
        }
        match (true) {
            $node instanceof Assign => $this->assign($node),
            $node instanceof Foreach_ => $this->loop($node),
            $node instanceof AssignRef => $this->write([$node->var], $node->getEndFilePos()),
            $node instanceof Global_, $node instanceof Static_ => $this->declare($node),
            $node instanceof Unset_ => $this->write($node->vars, -1, true),
            $node instanceof Isset_ => $this->mark($node->vars, $this->asked),
            $node instanceof ArrayDimFetch => $this->mark([$node->var], $this->arrays),
            $node instanceof MethodCall, $node instanceof NullsafeMethodCall => $this->method($node),
            $node instanceof PropertyFetch, $node instanceof NullsafePropertyFetch => $this->mark([$node->var], $this->objects),
            $node instanceof StaticCall, $node instanceof New_ => $this->handOn($node),
            $node instanceof FuncCall => $this->call($node),
            $node instanceof Eval_ => $this->lastUnknown = PHP_INT_MAX,
            $node instanceof Include_ => $this->include($node),
            $node instanceof Variable => $this->variable($node),
            default => null,
        };

        return null;
    }

    public function leaveNode(Node $node): null
    {
        if ($this->blockBody($node) !== null && !in_array($node, $this->marked, true)) {
            array_pop($this->blockEnds);
        }

        return null;
    }

    /**
     * The statements of `if`, `else`, a loop, `case`, `try` and so on.
     *
     * @return array<Node>|null
     */
    private function blockBody(Node $node): ?array
    {
        if (!$node instanceof Stmt || $node instanceof ClassLike || $node instanceof Function_) {
            return null;
        }

        return get_object_vars($node)['stmts'] ?? null;
    }

    private function declare(Global_|Static_ $node): void
    {
        $variables = (new NodeFinder())->findInstanceOf($node->vars, Variable::class);
        $this->write($variables, $node->getEndFilePos());
        if ($node instanceof Global_ && !$this->isScript) {
            foreach ($variables as $variable) {
                if (!is_string($variable->name) || preg_match(self::FROM_HEADER, $variable->name) !== 1) {
                    $this->hasGlobals = true;
                }
                $this->read($variable, PHP_INT_MAX);
            }
        }
    }

    private function assign(Assign $assign): void
    {
        $end = $assign->getEndFilePos();
        if ($assign->expr instanceof ConstFetch && $assign->expr->name->toLowerString() === 'null') {
            $this->mark([$assign->var], $this->asked); // null means "not sent" to this page
        }
        if ($assign->var instanceof List_ || $assign->var instanceof Array_) {
            $this->write((new NodeFinder())->findInstanceOf($assign->var, Variable::class), $end);
        } elseif ($assign->var instanceof Variable) {
            $this->write([$assign->var], $end, $this->isPlainValue($assign->expr));
        }
    }

    private function loop(Foreach_ $loop): void
    {
        $this->write(array_filter([$loop->keyVar, $loop->valueVar]), $loop->valueVar->getEndFilePos());
        $this->mark([$loop->expr], $this->arrays);
    }

    private function method(MethodCall|NullsafeMethodCall $call): void
    {
        $this->mark([$call->var], $this->objects);
        $this->handOn($call);
    }

    private function call(FuncCall $call): void
    {
        $function = $call->name instanceof Name ? $call->name->toLowerString() : '';
        if (in_array($function, ['compact', 'get_defined_vars', 'extract', 'parse_str'], true)) {
            $this->lastUnknown = PHP_INT_MAX;
        }
        if ($call->isFirstClassCallable()) {
            return;
        }
        $values = array_map(static fn (Node\Arg $arg): Expr => $arg->value, $call->getArgs());
        if (in_array($function, self::SEARCH_FUNCTIONS, true)) {
            $this->mark(array_slice($values, 1, 1), $this->arrays); // the first argument is the value to look for
        } elseif (in_array($function, self::ARRAY_FUNCTIONS, true) || str_starts_with($function, 'array_')) {
            $this->mark($values, $this->arrays);
        } elseif (!function_exists($function)) {
            $this->mark($values, $this->handedOn);
        }
    }

    /** What a function or method of a module expects cannot be seen here: it may be an array. */
    private function handOn(CallLike $call): void
    {
        $method = $call instanceof MethodCall && $call->name instanceof Identifier ? strtolower($call->name->name) : '';
        if (!$call->isFirstClassCallable() && !in_array($method, self::TEXT_METHODS, true)) {
            $this->mark(array_map(static fn (Node\Arg $arg): Expr => $arg->value, $call->getArgs()), $this->handedOn);
        }
    }

    /** A file of the core, or a page frame, does not read the variables of this page; any other file may. */
    private function include(Include_ $include): void
    {
        $strings = (new NodeFinder())->findInstanceOf($include->expr, String_::class);
        $last = end($strings);
        if (!$last instanceof String_ || preg_match(self::HARMLESS_INCLUDE, str_replace('\\', '/', $last->value)) !== 1) {
            $this->lastUnknown = max($this->lastUnknown, $include->getStartFilePos());
        }
    }

    private function variable(Variable $variable): void
    {
        if (!is_string($variable->name)) {
            $this->lastUnknown = PHP_INT_MAX;
        } elseif (!isset($this->targets[spl_object_id($variable)])) {
            $this->read($variable, $variable->getStartFilePos());
        }
    }

    private function read(Node $variable, int $position): void
    {
        if ($variable instanceof Variable && is_string($variable->name)) {
            $this->reads[$variable->name][] = $position;
        }
    }

    /** @param array<Node> $variables */
    private function write(array $variables, int $position, bool $plain = false): void
    {
        $until = end($this->blockEnds);
        foreach ($variables as $variable) {
            if ($variable instanceof Variable && is_string($variable->name)) {
                $this->targets[spl_object_id($variable)] = true;
                $this->writes[$variable->name][] = [$position, $plain, $until === false ? PHP_INT_MAX : $until];
            }
        }
    }

    /**
     * @param array<Node> $variables
     * @param array<string, true> $list
     */
    private function mark(array $variables, array &$list): void
    {
        foreach ($variables as $variable) {
            if ($variable instanceof Variable && is_string($variable->name)) {
                $list[$variable->name] = true;
            }
        }
    }

    /** A default such as '', 0, null or an empty array, which the request was meant to replace. */
    private function isPlainValue(Expr $expr): bool
    {
        return ($expr instanceof Scalar && !$expr instanceof InterpolatedString)
            || $expr instanceof ConstFetch
            || ($expr instanceof UnaryMinus && $expr->expr instanceof Scalar)
            || ($expr instanceof Array_ && $expr->items === []);
    }
}
