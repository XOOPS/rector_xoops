<?php

/** @return bool in the comment only: it returns 1 */
function isActive()
{
    return $GLOBALS['active'];
}

function untyped($helper, $object, int $count, ?string $name, array $rows)
{
    if ($helper->getConfig('use_paypal') == true) {
    }
    if (true == $object->getVar('enabled') || $object->getVar('active') != false) {
    }
    if ($count == false || $name == null || $rows == null || $rows == false) {
    }
    if (isActive() == true || $GLOBALS['xoopsModuleConfig']['show'] == true) {
    }
    if (strpos('abc', $name) == false) {
    }
}

?>
