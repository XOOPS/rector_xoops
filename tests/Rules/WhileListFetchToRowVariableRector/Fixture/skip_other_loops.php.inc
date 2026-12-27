<?php

while ($row = $xoopsDB->fetchRow($result)) {
    [$id] = $row;
}
while (list($key, $value) = $queue->next()) {
    echo $key;
}
if (list($id) = $xoopsDB->fetchRow($result)) {
    echo $id;
}

?>
