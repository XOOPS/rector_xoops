<?php

[$id] = $xoopsDB->fetchRow($result) ?: [0];
[$a, $b] = explode('|', $text);
$row = $xoopsDB->fetchRow($result);
[$a, [$b]] = $xoopsDB->fetchRow($result);

?>
