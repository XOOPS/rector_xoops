<?php

foreach ($_POST as $k => $v) {
    ${$k} = $v;
}
include __DIR__ . '/include/form.php';
echo $title;

function a()
{
    extract($_POST, EXTR_PREFIX_ALL, 'p');
    echo $p_title;
}

function b()
{
    extract($_POST);

    return compact('title');
}

function c()
{
    foreach ($_POST as $k => $v) {
        ${$k} = trim($v);
        $all[] = $v;
    }
    echo $title;
}

function d($settings)
{
    extract($settings);
    echo $title;
}

function e()
{
    global $title;
    extract($_POST);
}

function f()
{
    foreach ($_POST as $k => $v) {
        ${$k} = $v;
    }

    return $k . $title;
}

?>
