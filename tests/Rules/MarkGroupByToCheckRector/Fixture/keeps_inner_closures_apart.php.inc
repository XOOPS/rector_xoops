<?php

$outer = static function () {
    $sql = 'SELECT a, b FROM t';
    $inner = static function () {
        $sql = 'SELECT COUNT(*) FROM u';
    };
    $sql .= ' GROUP BY a';
};
$html .= '<p>' . $db->getOne('SELECT a, c FROM t GROUP BY a') . '</p>';

?>
-----
<?php

$outer = static function () {
    $sql = 'SELECT a, b FROM t';
    $inner = static function () {
        $sql = 'SELECT COUNT(*) FROM u';
    };
    // TODO GROUP BY: MySQL can refuse b here (error 1055). See https://xoops.github.io/xoops-docs/2.7/module-guide/database/group-by/
    $sql .= ' GROUP BY a';
};
// TODO GROUP BY: MySQL can refuse c here (error 1055). See https://xoops.github.io/xoops-docs/2.7/module-guide/database/group-by/
$html .= '<p>' . $db->getOne('SELECT a, c FROM t GROUP BY a') . '</p>';

?>
