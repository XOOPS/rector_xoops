<?php

declare(strict_types=1);

namespace Xoops\Rector\Tests\Support;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Xoops\Rector\Support\GroupByInspector;

final class GroupByInspectorTest extends TestCase
{
    /**
     * @param list<string> $refused
     */
    #[DataProvider('queries')]
    public function testNamesTheColumns(string $sql, array $refused): void
    {
        self::assertSame($refused, GroupByInspector::refusedColumns($sql));
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function queries(): array
    {
        return [
            'no group' => ['SELECT * FROM a ORDER BY b', []],
            'all columns' => ['SELECT * FROM a GROUP BY b', ['*']],
            'all columns of a table' => ['select a.*, count(*) from a group by b', ['a.*']],
            'one column' => ['SELECT a, b, COUNT(c) n FROM t GROUP BY a', ['b']],
            'with and without table' => ['SELECT t.a, b FROM t GROUP BY a, t.b', []],
            'same name in two tables' => ['SELECT t.id, u.id FROM t, u GROUP BY t.id', ['u.id']],
            'alias' => ['SELECT DATE(created) AS day_of_year, SUM(n) FROM t GROUP BY day_of_year', []],
            'number of the column' => ['SELECT type, age, COUNT(*) FROM t GROUP BY type, 2', []],
            'function of a grouped column' => ['SELECT UPPER(name), IF(age > 1, 1, 0) FROM t GROUP BY name', ['age']],
            'backticks and line breaks' => ["SELECT `a`,\n `b`\nFROM `t`\nGROUP  BY `a`\nHAVING COUNT(*) > 1", ['b']],
            'subquery' => ['SELECT x.a FROM (SELECT a, b FROM t GROUP BY a) x', ['b']],
            'union' => ['SELECT a FROM t GROUP BY a UNION ALL SELECT b FROM u GROUP BY c', ['b']],
            'fixed values' => ["SELECT a, 'x, y (', 5, NULL FROM t GROUP BY a", []],
            'unknown group' => ['SELECT a, b FROM t GROUP BY ' . GroupByInspector::UNKNOWN, []],
            'unknown column of one table in the group' => ['SELECT o.a, l.b, c FROM t GROUP BY o.' . GroupByInspector::UNKNOWN, ['l.b']],
            'unknown column' => ['SELECT ' . GroupByInspector::UNKNOWN . '.a, b FROM t GROUP BY c', ['b']],
            'aggregate and column' => ['SELECT a, SUM(b) + c FROM t GROUP BY a', ['c']],
            'brackets inside an aggregate' => ['SELECT a, SUM(IF(b > (1 + c), 1, 0)) FROM t GROUP BY a', []],
            'keyword in backticks' => ['SELECT `limit`, `from`, a FROM t GROUP BY `limit`', ['from', 'a']],
            'name with select in it' => ['SELECT selected, a FROM t GROUP BY a', ['selected']],
            'subquery in a column' => ['SELECT a, (SELECT MAX(b) FROM u) FROM t GROUP BY a', []],
            'comments' => ["/* from (a */ SELECT a, b -- group by b\n FROM t GROUP BY a # , b", ['b']],
            'order by another column' => ['SELECT a, COUNT(*) AS n FROM t GROUP BY a ORDER BY n DESC, a, c LIMIT 5', ['c']],
            'having' => ['SELECT a, COUNT(*) AS n FROM t GROUP BY a HAVING n > 1 ORDER BY a', []],
            'comment with a keyword before the query' => ['/* select it */ SELECT a, b FROM t GROUP BY a', ['b']],
            'column with the name of a word' => ['SELECT `year`, a FROM t GROUP BY a', ['year']],
            'operator is no alias' => ['SELECT a DIV b, a c FROM t GROUP BY a', ['b']],
            'apostrophe in a comment' => ["SELECT a, b /* user's note */ FROM t WHERE c = 'x' GROUP BY a", ['b']],
            'order by the column behind an alias' => ['SELECT a AS label FROM t GROUP BY label ORDER BY a', []],
            'grouped sum does not group its parts' => ['SELECT t.a + t.b AS label, b FROM t GROUP BY label', ['b']],
            'column beside a subquery' => ['SELECT (SELECT MAX(b) FROM u WHERE x IN (1, 2)) + c FROM t GROUP BY a', ['c']],
            'as inside a function' => ['SELECT CAST(a AS SIGNED) FROM t GROUP BY CAST(a AS SIGNED)', []],
            'case' => ["SELECT CASE WHEN a = 1 THEN 'x' ELSE 'y' END AS kind FROM t GROUP BY a", []],
        ];
    }
}
