<?php

function save($id)
{
    extract($_GET);

    return $id . $name;
}

function unused()
{
    extract($_POST, EXTR_OVERWRITE);

    while ($row = first()) {
        echo $row;
    }

    return strlen('x');
}

function keepsNull()
{
    $style = null;
    extract($_POST);

    return $style === null;
}

function branches($id)
{
    extract($_POST);
    if ($id) {
        $style = 'a';
        echo $style;
    } else {
        echo $style;
    }
    $color = 'red';

    return $color;
}

?>
-----
<?php

function save($id)
{
    $name = \Xmf\Request::getText('name', $name ?? '', 'GET');

    return $id . $name;
}

function unused()
{
    while ($row = first()) {
        echo $row;
    }

    return strlen('x');
}

function keepsNull()
{
    $style = null;
    if (\Xmf\Request::hasVar('style', 'POST')) {
        $style = \Xmf\Request::getText('style', '', 'POST');
    }

    return $style === null;
}

function branches($id)
{
    $style = \Xmf\Request::getText('style', $style ?? '', 'POST');
    if ($id) {
        $style = 'a';
        echo $style;
    } else {
        echo $style;
    }
    $color = 'red';

    return $color;
}

?>
