<?php

echo '<p>' . $db->getOne('SELECT a, b FROM t GROUP BY a') . '</p>';
$html = '<p>' . $db->getOne('SELECT a, c FROM t GROUP BY a') . '</p>';
$rows = $db->query(sprintf('SELECT a%%d AS rest FROM %s GROUP BY c', $table));
if ($isReady) {
    echo 1;
} elseif ($db->query('SELECT a, e FROM t GROUP BY a')) {
    echo 2;
}

?>
-----
<?php

// TODO GROUP BY: MySQL can refuse b here (error 1055). See https://xoops.github.io/xoops-docs/2.7/module-guide/database/group-by/
echo '<p>' . $db->getOne('SELECT a, b FROM t GROUP BY a') . '</p>';
// TODO GROUP BY: MySQL can refuse c here (error 1055). See https://xoops.github.io/xoops-docs/2.7/module-guide/database/group-by/
$html = '<p>' . $db->getOne('SELECT a, c FROM t GROUP BY a') . '</p>';
// TODO GROUP BY: MySQL can refuse a, d here (error 1055). See https://xoops.github.io/xoops-docs/2.7/module-guide/database/group-by/
$rows = $db->query(sprintf('SELECT a%%d AS rest FROM %s GROUP BY c', $table));
// TODO GROUP BY: MySQL can refuse e here (error 1055). See https://xoops.github.io/xoops-docs/2.7/module-guide/database/group-by/
if ($isReady) {
    echo 1;
} elseif ($db->query('SELECT a, e FROM t GROUP BY a')) {
    echo 2;
}

?>
