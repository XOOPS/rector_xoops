<?php

$sql = 'SELECT * FROM a';
$other = static function ($db) {
    $sql = 'SELECT COUNT(*) FROM b';

    return $db->query($sql);
};
$sql .= ' GROUP BY lid';

foreach ($db->getRows('SELECT a, b FROM t GROUP BY a') as $row) {
    echo $row;
}

?>
-----
<?php

$sql = 'SELECT * FROM a';
$other = static function ($db) {
    $sql = 'SELECT COUNT(*) FROM b';

    return $db->query($sql);
};
// TODO GROUP BY: MySQL can refuse all columns (*) here (error 1055). See https://xoops.github.io/xoops-docs/2.7/module-guide/database/group-by/
$sql .= ' GROUP BY lid';

// TODO GROUP BY: MySQL can refuse b here (error 1055). See https://xoops.github.io/xoops-docs/2.7/module-guide/database/group-by/
foreach ($db->getRows('SELECT a, b FROM t GROUP BY a') as $row) {
    echo $row;
}

?>
