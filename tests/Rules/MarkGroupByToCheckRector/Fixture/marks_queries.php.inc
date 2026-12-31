<?php

$sql = 'SELECT * FROM ' . $xoopsDB->prefix('links_broken') . ' GROUP BY lid ORDER BY reportid DESC';
$result = $xoopsDB->query('SELECT t.title, COUNT(*) AS total FROM ' . $xoopsDB->prefix('topic') . ' t GROUP BY t.topic_id'.' LIMIT 5');
$sql = 'SELECT o.tag_id, o.tag_term, l.tag_modid, COUNT(l.tl_id) AS count';
$sql .= " FROM {$table} AS o";
$sql .= ' GROUP BY o.tag_id, o.tag_term';
$sql .= ' ORDER BY count DESC';
$rows = $db->query(sprintf('SELECT * FROM %s GROUP BY %s', $db->prefix('x'), $column));
if ($result = $db->query('SELECT a.* FROM a INNER JOIN b ON a.id = b.id GROUP BY b.lid')) {
    echo 'yes';
}

function counts($db)
{
    return $db->query('SELECT uid, uname FROM users GROUP BY uid');
}

$outer = function ($db) {
    $sql = 'SELECT a, b FROM t';
    $all = 'SELECT c, d FROM t';
    $inner = function () use ($sql, $db) {
        $sql .= ' GROUP BY a';
        $all .= ' GROUP BY c';

        return [$db->query($sql), $all];
    };

    return $inner;
};

?>
-----
<?php

// TODO GROUP BY: MySQL can refuse all columns (*) here (error 1055). See https://xoops.github.io/xoops-docs/2.7/module-guide/database/group-by/
$sql = 'SELECT * FROM ' . $xoopsDB->prefix('links_broken') . ' GROUP BY lid ORDER BY reportid DESC';
// TODO GROUP BY: MySQL can refuse t.title here (error 1055). See https://xoops.github.io/xoops-docs/2.7/module-guide/database/group-by/
$result = $xoopsDB->query('SELECT t.title, COUNT(*) AS total FROM ' . $xoopsDB->prefix('topic') . ' t GROUP BY t.topic_id'.' LIMIT 5');
$sql = 'SELECT o.tag_id, o.tag_term, l.tag_modid, COUNT(l.tl_id) AS count';
$sql .= " FROM {$table} AS o";
// TODO GROUP BY: MySQL can refuse l.tag_modid here (error 1055). See https://xoops.github.io/xoops-docs/2.7/module-guide/database/group-by/
$sql .= ' GROUP BY o.tag_id, o.tag_term';
$sql .= ' ORDER BY count DESC';
// TODO GROUP BY: MySQL can refuse all columns (*) here (error 1055). See https://xoops.github.io/xoops-docs/2.7/module-guide/database/group-by/
$rows = $db->query(sprintf('SELECT * FROM %s GROUP BY %s', $db->prefix('x'), $column));
// TODO GROUP BY: MySQL can refuse all columns (*) here (error 1055). See https://xoops.github.io/xoops-docs/2.7/module-guide/database/group-by/
if ($result = $db->query('SELECT a.* FROM a INNER JOIN b ON a.id = b.id GROUP BY b.lid')) {
    echo 'yes';
}

function counts($db)
{
    // TODO GROUP BY: MySQL can refuse uname here (error 1055). See https://xoops.github.io/xoops-docs/2.7/module-guide/database/group-by/
    return $db->query('SELECT uid, uname FROM users GROUP BY uid');
}

$outer = function ($db) {
    $sql = 'SELECT a, b FROM t';
    $all = 'SELECT c, d FROM t';
    $inner = function () use ($sql, $db) {
        // TODO GROUP BY: MySQL can refuse b here (error 1055). See https://xoops.github.io/xoops-docs/2.7/module-guide/database/group-by/
        $sql .= ' GROUP BY a';
        $all .= ' GROUP BY c';

        return [$db->query($sql), $all];
    };

    return $inner;
};

?>
