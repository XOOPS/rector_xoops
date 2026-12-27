<?php

declare(strict_types=1);

namespace Xoops\Rector\Support;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;

/**
 * Detects a call that returns one row of a query result, or false after the last one. Methods are matched by
 * name only, because `$xoopsDB` and `$this->db` usually have no type hint in modules.
 *
 * @license GPL-2.0-or-later
 */
trait FetchCallDetector
{
    private function isFetchCall(Expr $expr): bool
    {
        if ($expr instanceof MethodCall || $expr instanceof NullsafeMethodCall) {
            return $expr->name instanceof Identifier
                && in_array(strtolower($expr->name->name), ['fetchrow', 'fetcharray', 'fetchboth'], true);
        }

        return $expr instanceof FuncCall
            && $expr->name instanceof Name
            && in_array($expr->name->toLowerString(), ['mysqli_fetch_row', 'mysqli_fetch_array', 'mysqli_fetch_assoc'], true);
    }
}
