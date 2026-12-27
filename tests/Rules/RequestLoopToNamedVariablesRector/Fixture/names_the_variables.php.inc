<?php

require_once __DIR__ . '/header.php';

$op = '';
$path = dirname(__DIR__);
foreach ($_POST as $k => $v) {
    ${$k} = $v;
}
require_once XOOPS_ROOT_PATH . '/class/xoopsformloader.php';

$sum = 0;
if (isset($submit)) {
    echo $op, $path, $title, $sum, $xoopsConfig['language'];
    foreach ($tags as $tag) {
        echo $tag;
    }
}

$adminObject->displayNavigation(basename(__FILE__));
echo $page->title, $pathIcon16, $xoopsDB->escape($name);
if (in_array($act, ['a', 'b'], true)) {
    saveBlock($modules);
}

function show()
{
    global $style;
    echo $style;
}

?>
-----
<?php

require_once __DIR__ . '/header.php';

$op = '';
$path = dirname(__DIR__);
if (\Xmf\Request::hasVar('submit', 'POST')) {
    $submit = \Xmf\Request::getText('submit', '', 'POST');
}
$op = \Xmf\Request::getText('op', $op ?? '', 'POST');
$title = \Xmf\Request::getText('title', $title ?? '', 'POST');
$tags = \Xmf\Request::getVar('tags', $tags ?? [], 'POST', 'none', \Xmf\Request::MASK_ALLOW_RAW);
$name = \Xmf\Request::getText('name', $name ?? '', 'POST');
$act = \Xmf\Request::getText('act', $act ?? '', 'POST');
$modules = \Xmf\Request::getVar('modules', $modules ?? '', 'POST', 'none', \Xmf\Request::MASK_ALLOW_RAW);
$style = \Xmf\Request::getText('style', $style ?? '', 'POST');
require_once XOOPS_ROOT_PATH . '/class/xoopsformloader.php';

$sum = 0;
if (isset($submit)) {
    echo $op, $path, $title, $sum, $xoopsConfig['language'];
    foreach ($tags as $tag) {
        echo $tag;
    }
}

$adminObject->displayNavigation(basename(__FILE__));
echo $page->title, $pathIcon16, $xoopsDB->escape($name);
if (in_array($act, ['a', 'b'], true)) {
    saveBlock($modules);
}

function show()
{
    global $style;
    echo $style;
}

?>
