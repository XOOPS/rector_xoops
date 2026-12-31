<?php

declare(strict_types=1);

namespace Xoops\Rector\Support;

/**
 * Names the columns of a query that MySQL refuses with ONLY_FULL_GROUP_BY (error 1055).
 *
 * It reads the text of the query only. UNKNOWN stands for a part that is not known before the page runs, such as
 * a table name or a variable. A column with such a part is not reported.
 *
 * MySQL accepts more than this class: when a query groups by the primary key, all columns of that table are fine.
 * The text does not say which column is the key, so a person has to look.
 *
 * @license GPL-2.0-or-later
 */
final class GroupByInspector
{
    public const UNKNOWN = '@@unknown';

    private const AGGREGATES = '~\b(?:any_value|avg|bit_and|bit_or|bit_xor|count|group_concat|json_arrayagg|json_objectagg|max|min|std|stddev|stddev_pop|stddev_samp|sum|var_pop|var_samp|variance)\s*(\((?:[^()]++|(?1))*\))~';

    private const WORDS = [
        'and', 'as', 'asc', 'between', 'binary', 'case', 'day', 'desc', 'distinct', 'div', 'else', 'end', 'false', 'hour',
        'in', 'interval', 'is', 'like', 'minute', 'mod', 'month', 'not', 'null', 'or', 'second', 'separator', 'then', 'true',
        'week', 'when', 'year',
    ];

    /**
     * @return list<string> the columns as they are written, "*" for all of them
     */
    public static function refusedColumns(string $sql): array
    {
        // Quoted text and comments can contain brackets and keywords.
        $sql = (string) preg_replace('~\'(?:[^\'\\\\]|\\\\.|\'\')*\'|"(?:[^"\\\\]|\\\\.|"")*"~s', "''", $sql);
        $sql = (string) preg_replace('~/\*.*?\*/|(?:--\s|#)[^\n]*~s', ' ', $sql);
        // An ordinary sentence can contain the same words.
        if (preg_match('~^[\s(]*(?:select|with|insert|replace|create|explain)\b~i', $sql) !== 1) {
            return [];
        }
        if (preg_match_all('~\(|\)|(?<!`)\b(?:select|from|group\s+by|having|order\s+by|limit|union|with\s+rollup|for\s+update)\b(?!`)~i', $sql, $tokens, PREG_OFFSET_CAPTURE) === false) {
            return [];
        }

        $refused = [];
        $select = null;
        $outer = [];
        $close = static function (?array $select, int $end) use ($sql, &$refused): void {
            if (isset($select['columns'], $select['group by'])) {
                $select[$select['part']][1] ??= $end;
                $texts = [];
                foreach (['group by', 'order by'] as $part) {
                    [$from, $to] = $select[$part] ?? [0, 0];
                    $texts[] = substr($sql, $from, $to - $from);
                }
                $refused = [...$refused, ...self::compare($select['columns'], ...$texts)];
            }
        };
        foreach ($tokens[0] as [$token, $offset]) {
            $word = strtolower((string) preg_replace('~\s+~', ' ', $token));
            if ($word === '(') {
                $outer[] = $select;
                $select = null;
            } elseif ($word === ')') {
                $close($select, $offset);
                $select = array_pop($outer);
            } elseif ($word === 'select') {
                $select = ['start' => $offset + strlen($token)];
            } elseif ($select === null) {
                continue;
            } elseif ($word === 'union') {
                $close($select, $offset);
                $select = null;
            } elseif ($word === 'from') {
                $select['columns'] ??= substr($sql, $select['start'], $offset - $select['start']);
            } else {
                // The next part begins, so the one before it ends.
                if (isset($select['part'])) {
                    $select[$select['part']][1] ??= $offset;
                }
                $select['part'] = $word;
                $select[$word] = [$offset + strlen($token)];
            }
        }
        $close($select, strlen($sql));

        return array_values(array_unique($refused));
    }

    /**
     * @return list<string>
     */
    private static function compare(string $columns, string $group, string $order): array
    {
        $columns = self::split((string) preg_replace('~^\s*(?:distinctrow|distinct|all|sql_calc_found_rows)\b~i', '', $columns));
        $terms = [];
        foreach (self::split(rtrim($group, "; \t\n\r")) as $term) {
            $term = self::normalize((string) preg_replace('~\s+(?:asc|desc)$~i', '', $term));
            // GROUP BY 1 is the first column
            $terms[] = ctype_digit($term) ? self::normalize(self::withoutAlias($columns[(int) $term - 1] ?? '')[0]) : $term;
        }

        $refused = [];
        $aliases = [];
        foreach ($columns as $column) {
            if (preg_match('~^(?:.+\.)?\*$~s', $column) === 1) {
                $refused[] = str_contains($column, self::UNKNOWN) ? '*' : $column;
                continue;
            }
            [$expression, $alias] = self::withoutAlias($column);
            if ($alias !== '') {
                $aliases[] = $alias = self::normalize($alias);
            }
            if ($alias === '' || !in_array($alias, $terms, true)) {
                $refused = [...$refused, ...self::refusedNames($expression, $terms)];
            }
        }
        // ORDER BY can also use the names that SELECT gives.
        foreach (self::split(rtrim($order, "; \t\n\r")) as $expression) {
            $refused = [...$refused, ...array_diff(self::refusedNames($expression, $terms), $aliases)];
        }

        return array_values(array_unique($refused));
    }

    /**
     * @param list<string> $terms
     *
     * @return list<string>
     */
    private static function refusedNames(string $expression, array $terms): array
    {
        // What is inside COUNT() or MAX() is fine.
        $expression = (string) preg_replace(self::AGGREGATES, '0', self::normalize($expression));
        if (str_contains($expression, self::UNKNOWN) || preg_match('~\(\s*select\b~', $expression) === 1 || in_array($expression, $terms, true)) {
            return [];
        }
        // UPPER(name) is fine when name is in the group
        preg_match_all('~(?<![\w.])[a-z_][\w$]*(?:\.[a-z_][\w$]*)*(?!\s*\(|[\w.])~', $expression, $names);

        return array_values(array_filter(
            array_diff($names[0], self::WORDS),
            static fn (string $name): bool => !self::isGrouped($name, $terms),
        ));
    }

    /**
     * @param list<string> $terms
     */
    private static function isGrouped(string $name, array $terms): bool
    {
        foreach ($terms as $term) {
            if (str_contains($term, self::UNKNOWN)) {
                // o.{$key} can be any column of o, but none of l
                $isOther = str_contains($name, '.') && preg_match('~^\w+\.' . self::UNKNOWN . '$~', $term) === 1
                    && strstr($term, '.', true) !== strstr($name, '.', true);
                if (!$isOther) {
                    return true;
                }
                continue;
            }
            $sameColumn = self::lastPart($term) === self::lastPart($name);
            if ($term === $name || ($sameColumn && (!str_contains($term, '.') || !str_contains($name, '.')))) {
                return true;
            }
        }

        return false;
    }

    private static function lastPart(string $name): string
    {
        return substr((string) strrchr('.' . $name, '.'), 1);
    }

    /**
     * @return array{string, string} expression and alias
     */
    private static function withoutAlias(string $column): array
    {
        $pattern = '~^(.*[\w`)\'])\s+(?:as\s+)?(`[^`]+`|\'\'|[a-z_]\w*)$~is';
        if (preg_match($pattern, $column, $match) === 1 && strtolower($match[2]) !== 'end') {
            return [$match[1], $match[2]];
        }

        return [$column, ''];
    }

    private static function normalize(string $text): string
    {
        return strtolower(trim((string) preg_replace('~\s+~', ' ', str_replace('`', '', $text))));
    }

    /**
     * Splits at the commas that are not inside brackets.
     *
     * @return list<string>
     */
    private static function split(string $list): array
    {
        $parts = [''];
        $depth = 0;
        foreach (str_split($list) as $character) {
            $depth += ['(' => 1, ')' => -1][$character] ?? 0;
            if ($character === ',' && $depth === 0) {
                $parts[] = '';
            } else {
                $parts[count($parts) - 1] .= $character;
            }
        }

        return array_values(array_filter(array_map(trim(...), $parts), static fn (string $part): bool => $part !== ''));
    }
}
